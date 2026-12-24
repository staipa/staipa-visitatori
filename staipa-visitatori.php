<?php
/**
 * Plugin Name: Staipa Visitatori
 * Description: Funzioni per chi visita il sito, ognuna con il suo interruttore: pulsanti di condivisione, shortlink YOURLS, striscia Pride, sottotitolo casuale, firma sul testo copiato e popup. Impostazioni e guida in Staipa → Visitatori.
 * Version: 1.4.2
 * Author: Stefano Giolo
 * Author URI: https://www.stefanogiolo.it
 * License: GPLv2 or later
 * Requires at least: 6.0
 * Requires PHP: 7.4
 * Text Domain: staipa-visitatori
 * GitHub Plugin URI: staipa/staipa-visitatori
 * Primary Branch: main
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/staipa-menu.php';

define( 'STAIPA_VISITATORI_DIR', __DIR__ . '/moduli/' );

final class Staipa_Visitatori {

	const SLUG   = 'visitatori';
	const OPTION = 'staipa_visitatori';
	const PAGE   = 'staipa-visitatori';

	/** @var array<string,string> Moduli accesi ma bloccati perché è ancora attivo il vecchio plugin. */
	private static $conflitti = array();

	/**
	 * Elenco dei moduli. "vecchio" è il plugin separato che il modulo sostituisce:
	 * finché quello è attivo, il modulo resta fermo per non fare doppioni.
	 */
	public static function moduli() {
		return array(
			'condivisione' => array(
				'nome'        => 'Pulsanti di condivisione',
				'descrizione' => 'Pulsanti per condividere articoli e pagine, senza script esterni né tracciamento.',
				'classe'      => 'Staipa_Vis_Condivisione',
				'vecchio'     => 'staipa-share-buttons/staipa-share-buttons.php',
			),
			'shortlink'    => array(
				'nome'        => 'Shortlink YOURLS',
				'descrizione' => 'Crea con YOURLS un link breve per ogni articolo e pagina e lo mostra con uno shortcode.',
				'classe'      => 'Staipa_Vis_Shortlink',
				'vecchio'     => 'staipa-yourls-shortlink/staipa-yourls-shortlink.php',
			),
			'pride'        => array(
				'nome'        => 'Striscia Pride',
				'descrizione' => 'Striscia con i colori della bandiera Progress Pride, visibile ogni anno tra due date.',
				'classe'      => 'Staipa_Vis_Pride',
				'vecchio'     => 'staipa-lgbtq-banner/staipa_lgbtq_banner.php',
			),
			'sottotitolo'  => array(
				'nome'        => 'Sottotitolo casuale',
				'descrizione' => 'Sostituisce nel browser un sottotitolo del sito con una frase presa a caso da un elenco.',
				'classe'      => 'Staipa_Vis_Sottotitolo',
				'vecchio'     => 'staipa-random-tagline/staipa-random-tagline.php',
			),
			'copia'        => array(
				'nome'        => 'Firma sul testo copiato',
				'descrizione' => 'Quando un visitatore copia un brano, aggiunge in fondo il nome del sito, il titolo e il link.',
				'classe'      => 'Staipa_Vis_Copia',
				'vecchio'     => 'staipa-copy-copyright/staipa-copy-copyright.php',
			),
			'popup'        => array(
				'nome'        => 'PopUp',
				'descrizione' => 'Uno o più popup (iscrizioni, avvisi, inviti) con ritardo, periodo, pagine in cui compaiono e tempo prima di riproporli.',
				'classe'      => 'Staipa_Vis_Popup',
				'vecchio'     => '',
			),
		);
	}

	public static function init() {
		// I moduli si caricano dopo tutti i plugin, così si può controllare se i vecchi sono ancora attivi.
		add_action( 'plugins_loaded', array( __CLASS__, 'carica' ), 20 );
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_init', array( __CLASS__, 'registra' ) );
		add_action( 'admin_notices', array( __CLASS__, 'avviso_conflitti' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( __FILE__ ), array( __CLASS__, 'link_azioni' ) );
		add_filter( 'plugin_row_meta', array( __CLASS__, 'link_meta' ), 10, 2 );
		add_action( 'wp_head', array( __CLASS__, 'variabili_colore' ), 5 );
	}

	/**
	 * Colori comuni a tutti i moduli, come variabili CSS. Di base vengono dal
	 * tema (il colore dei link), così ogni sito ha i suoi senza configurare
	 * nulla; si possono forzare con "Colore principale" nelle impostazioni.
	 */
	public static function variabili_colore() {
		if ( self::spento() || ! self::accesi() ) {
			return;
		}
		$o      = get_option( self::OPTION, array() );
		$colore = is_array( $o ) && ! empty( $o['colore'] ) ? sanitize_hex_color( $o['colore'] ) : '';
		$base   = $colore ? $colore : 'var(--wp--preset--color--text-link, #1982c4)';
		echo '<style id="staipa-visitatori-colori">:root{--sv-accento:' . esc_html( $base ) . ';'
			. '--sv-pieno:color-mix(in srgb,var(--sv-accento) 82%,#000);'
			. '--sv-scuro:color-mix(in srgb,var(--sv-accento) 62%,#000);'
			. '--sv-chiaro:color-mix(in srgb,var(--sv-accento) 11%,#fff);'
			. '--sv-bordo:color-mix(in srgb,var(--sv-accento) 25%,#fff)}</style>' . "\n";
	}

	/**
	 * Interruttore di emergenza in wp-config.php:
	 * define( 'STAIPA_SPEGNI', 'visitatori' );          spegne tutto il plugin
	 * define( 'STAIPA_SPEGNI', 'visitatori/popup' );    spegne solo un modulo
	 * Più voci separate da virgola; "tutti" spegne tutti i plugin Staipa.
	 */
	public static function spento( $modulo = '' ) {
		if ( ! defined( 'STAIPA_SPEGNI' ) ) {
			return false;
		}
		$lista = array_map( 'trim', explode( ',', (string) STAIPA_SPEGNI ) );
		if ( in_array( 'tutti', $lista, true ) || in_array( self::SLUG, $lista, true ) ) {
			return true;
		}
		return '' !== $modulo && in_array( self::SLUG . '/' . $modulo, $lista, true );
	}

	/** Moduli accesi nelle impostazioni. */
	public static function accesi() {
		$o = get_option( self::OPTION, array() );
		$o = is_array( $o ) && isset( $o['moduli'] ) && is_array( $o['moduli'] ) ? $o['moduli'] : array();
		return array_values( array_intersect( $o, array_keys( self::moduli() ) ) );
	}

	public static function vecchio_attivo( $file ) {
		if ( '' === $file ) {
			return false;
		}
		$attivi = (array) get_option( 'active_plugins', array() );
		if ( is_multisite() ) {
			$attivi = array_merge( $attivi, array_keys( (array) get_site_option( 'active_sitewide_plugins', array() ) ) );
		}
		return in_array( $file, $attivi, true );
	}

	public static function carica() {
		// I file dei moduli si caricano sempre (servono anche alle impostazioni),
		// ma un modulo aggancia le sue funzioni al sito solo se è acceso.
		foreach ( self::moduli() as $slug => $m ) {
			require_once STAIPA_VISITATORI_DIR . $slug . '.php';
		}
		if ( self::spento() ) {
			return;
		}
		$accesi = self::accesi();
		foreach ( self::moduli() as $slug => $m ) {
			if ( ! in_array( $slug, $accesi, true ) || self::spento( $slug ) ) {
				continue;
			}
			if ( self::vecchio_attivo( $m['vecchio'] ) ) {
				self::$conflitti[ $slug ] = $m['vecchio'];
				continue;
			}
			call_user_func( array( $m['classe'], 'avvia' ) );
		}
	}

	public static function avviso_conflitti() {
		if ( ! self::$conflitti || ! current_user_can( 'activate_plugins' ) ) {
			return;
		}
		$nomi = array();
		foreach ( self::$conflitti as $slug => $file ) {
			$nomi[] = self::moduli()[ $slug ]['nome'] . ' (disattiva <code>' . esc_html( dirname( $file ) ) . '</code>)';
		}
		echo '<div class="notice notice-warning"><p><strong>Staipa Visitatori:</strong> questi moduli sono accesi ma restano fermi finché è attivo il vecchio plugin che sostituiscono: ' . wp_kses( implode( '; ', $nomi ), array( 'code' => array() ) ) . '.</p></div>';
	}

	/* ------------------------------------------------------------------ */
	/* Impostazioni                                                        */
	/* ------------------------------------------------------------------ */

	public static function menu() {
		Staipa_Menu::pagina( 'Staipa Visitatori', 'Visitatori', 'manage_options', self::PAGE, array( __CLASS__, 'pagina' ), 40 );
	}

	public static function registra() {
		register_setting(
			self::PAGE,
			self::OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( __CLASS__, 'pulisci' ),
				'default'           => array(),
			)
		);
		foreach ( self::moduli() as $m ) {
			if ( class_exists( $m['classe'] ) ) {
				call_user_func( array( $m['classe'], 'registra' ) );
			}
		}
	}

	public static function pulisci( $valore ) {
		$moduli = array();
		if ( is_array( $valore ) && isset( $valore['moduli'] ) && is_array( $valore['moduli'] ) ) {
			$moduli = array_values( array_intersect( array_map( 'sanitize_key', $valore['moduli'] ), array_keys( self::moduli() ) ) );
		}
		$colore = is_array( $valore ) && isset( $valore['colore'] ) ? sanitize_hex_color( trim( (string) $valore['colore'] ) ) : '';
		return array(
			'moduli' => $moduli,
			'colore' => $colore ? $colore : '',
		);
	}

	public static function url( $tab = '' ) {
		return admin_url( 'admin.php?page=' . self::PAGE . ( '' !== $tab ? '&tab=' . $tab : '' ) );
	}

	public static function pagina() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$moduli = self::moduli();
		$tab    = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		if ( '' !== $tab && ! isset( $moduli[ $tab ] ) ) {
			$tab = '';
		}
		echo '<div class="wrap"><h1>Staipa Visitatori</h1>';
		if ( self::spento() ) {
			echo '<div class="notice notice-warning"><p>Il plugin è spento da <code>wp-config.php</code> (costante <code>STAIPA_SPEGNI</code>): le impostazioni si salvano ma non vengono applicate.</p></div>';
		}
		echo '<nav class="nav-tab-wrapper">';
		echo '<a class="nav-tab' . ( '' === $tab ? ' nav-tab-active' : '' ) . '" href="' . esc_url( self::url() ) . '">Moduli e guida</a>';
		foreach ( $moduli as $slug => $m ) {
			echo '<a class="nav-tab' . ( $tab === $slug ? ' nav-tab-active' : '' ) . '" href="' . esc_url( self::url( $slug ) ) . '">' . esc_html( $m['nome'] ) . '</a>';
		}
		echo '</nav>';

		if ( '' !== $tab ) {
			$acceso = in_array( $tab, self::accesi(), true );
			if ( ! $acceso ) {
				echo '<div class="notice notice-info inline"><p>Questo modulo è spento: puoi già configurarlo, ma sul sito non fa nulla finché non lo accendi nella scheda <a href="' . esc_url( self::url() ) . '">Moduli e guida</a>.</p></div>';
			}
			call_user_func( array( $moduli[ $tab ]['classe'], 'impostazioni' ) );
			echo '<hr><h2>Guida</h2>' . wp_kses_post( call_user_func( array( $moduli[ $tab ]['classe'], 'guida' ) ) );
			echo '</div>';
			return;
		}

		$accesi = self::accesi();
		?>
		<form method="post" action="options.php">
			<?php settings_fields( self::PAGE ); ?>
			<p>Accendi solo le funzioni che ti servono: quelle spente non vengono nemmeno caricate. Ogni modulo ha la sua scheda con impostazioni e guida.</p>
			<table class="widefat striped" style="max-width:900px">
				<thead><tr><th style="width:70px">Acceso</th><th>Modulo</th><th>Stato</th></tr></thead>
				<tbody>
				<?php foreach ( $moduli as $slug => $m ) : ?>
					<?php
					$on    = in_array( $slug, $accesi, true );
					$stato = $on ? 'Acceso' : 'Spento';
					if ( $on && self::vecchio_attivo( $m['vecchio'] ) ) {
						$stato = 'Fermo: disattiva prima il vecchio plugin <code>' . esc_html( dirname( $m['vecchio'] ) ) . '</code>';
					} elseif ( $on && self::spento( $slug ) ) {
						$stato = 'Spento da wp-config';
					}
					?>
					<tr>
						<td><input type="checkbox" id="sv-<?php echo esc_attr( $slug ); ?>" name="<?php echo esc_attr( self::OPTION ); ?>[moduli][]" value="<?php echo esc_attr( $slug ); ?>" <?php checked( $on ); ?>></td>
						<td><label for="sv-<?php echo esc_attr( $slug ); ?>"><strong><?php echo esc_html( $m['nome'] ); ?></strong></label><br><?php echo esc_html( $m['descrizione'] ); ?> <a href="<?php echo esc_url( self::url( $slug ) ); ?>">Impostazioni e guida</a></td>
						<td><?php echo wp_kses( $stato, array( 'code' => array() ) ); ?></td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
			<?php
			$o_col = get_option( self::OPTION, array() );
			$o_col = is_array( $o_col ) && ! empty( $o_col['colore'] ) ? $o_col['colore'] : '';
			?>
			<h2>Colore</h2>
			<p><label>Colore principale: <input type="text" size="9" name="<?php echo esc_attr( self::OPTION ); ?>[colore]" value="<?php echo esc_attr( $o_col ); ?>" placeholder="#rrggbb"></label></p>
			<p class="description">Lascialo vuoto per usare il colore dei link del tema (consigliato: cambia da solo con il sito). Pulsanti, link breve e popup ne usano una versione più scura per il testo bianco e una più chiara per gli sfondi.</p>
			<?php submit_button( 'Salva' ); ?>
		</form>
		<h2 id="guida">Guida rapida</h2>
		<ul style="list-style:disc;padding-left:20px;max-width:900px">
			<li><strong>Shortcode</strong>: <code>[staipa_share]</code> (pulsanti di condivisione), <code>[staipa_yourls_shortlink]</code> e <code>[staipa_yourls_shortlink id="123" copy="true"]</code> (link breve), <code>[staipa_lgbtq_banner height="60px"]</code> (striscia Pride). Funzionano solo con il modulo acceso.</li>
			<li>I moduli usano le stesse impostazioni dei vecchi plugin separati che sostituiscono: passando dal vecchio al nuovo non si perde nulla. Finché un vecchio plugin è attivo, il modulo corrispondente resta fermo.</li>
			<li><strong>Emergenza:</strong> in <code>wp-config.php</code>, <code>define( 'STAIPA_SPEGNI', 'visitatori' );</code> spegne tutto il plugin; <code>define( 'STAIPA_SPEGNI', 'visitatori/popup' );</code> spegne un solo modulo. Più voci separate da virgola; <code>tutti</code> spegne tutti i plugin Staipa.</li>
			<li>Con la cache delle pagine attiva, le modifiche compaiono sul sito quando la cache viene rigenerata.</li>
		</ul>
		</div>
		<?php
	}

	public static function link_azioni( $links ) {
		array_unshift( $links, '<a href="' . esc_url( self::url() ) . '">Impostazioni</a>' );
		return $links;
	}

	public static function link_meta( $meta, $file ) {
		if ( plugin_basename( __FILE__ ) === $file ) {
			$meta[] = '<a href="' . esc_url( self::url() ) . '#guida">Guida</a>';
		}
		return $meta;
	}
}

Staipa_Visitatori::init();
