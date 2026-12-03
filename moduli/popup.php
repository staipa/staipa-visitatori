<?php
/**
 * Modulo "PopUp": uno o più popup leggeri, senza librerie esterne.
 * Ogni popup ha testo, immagine, pulsante, ritardo, pagine in cui compare e
 * giorni prima di essere riproposto a chi l'ha chiuso. Ne compare uno alla volta.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Staipa_Vis_Popup {

	const OPTION   = 'staipa_visitatori_popup';
	const GROUP    = 'staipa_visitatori_popup';
	const ANTEPRIMA = 'staipa_popup_anteprima';

	public static function vuoto() {
		return array(
			'id'          => '',
			'attivo'      => 0,
			'nome'        => '',
			'titolo'      => '',
			'testo'       => '',
			'immagine'    => '',
			'immagine_alt' => '',
			'pulsante'    => '',
			'link'        => '',
			'nuova'       => 1,
			'ritardo'     => 3,
			'giorni'      => 30,
			'dove'        => 'tutto',
			'includi'     => '',
			'escludi'     => '',
			'utenti'      => 'tutti',
			'colore'      => '', // vuoto = colore del sito
			'memoria'     => '',
		);
	}

	/** @return array<int,array> */
	public static function elenco() {
		$o = get_option( self::OPTION, array() );
		$l = is_array( $o ) && isset( $o['popup'] ) && is_array( $o['popup'] ) ? $o['popup'] : array();
		$out = array();
		foreach ( $l as $p ) {
			if ( is_array( $p ) && ! empty( $p['id'] ) ) {
				$out[] = wp_parse_args( $p, self::vuoto() );
			}
		}
		return $out;
	}

	public static function avvia() {
		add_action( 'wp_footer', array( __CLASS__, 'stampa' ), 50 );
	}

	public static function registra() {
		register_setting( self::GROUP, self::OPTION, array( 'sanitize_callback' => array( __CLASS__, 'pulisci' ) ) );
	}

	private static function ids( $s ) {
		return implode( ',', array_filter( array_map( 'absint', preg_split( '/[\s,;]+/', (string) $s ) ) ) );
	}

	public static function pulisci( $in ) {
		$out  = array();
		$lista = is_array( $in ) && isset( $in['popup'] ) && is_array( $in['popup'] ) ? $in['popup'] : array();
		$usati = array();
		foreach ( $lista as $p ) {
			if ( ! is_array( $p ) || ! empty( $p['elimina'] ) ) {
				continue;
			}
			$titolo = sanitize_text_field( $p['titolo'] ?? '' );
			$testo  = wp_kses_post( $p['testo'] ?? '' );
			$nome   = sanitize_text_field( $p['nome'] ?? '' );
			// Il blocco "nuovo popup" lasciato vuoto non va salvato.
			if ( '' === $titolo && '' === trim( wp_strip_all_tags( $testo ) ) && '' === $nome ) {
				continue;
			}
			$id = sanitize_key( $p['id'] ?? '' );
			if ( '' === $id ) {
				$id = sanitize_title( '' !== $nome ? $nome : $titolo );
				$id = '' !== $id ? trim( substr( $id, 0, 30 ), '-' ) : 'popup';
			}
			$base = $id;
			$n    = 2;
			while ( isset( $usati[ $id ] ) ) {
				$id = $base . '-' . $n++;
			}
			$usati[ $id ] = true;
			$colore       = sanitize_hex_color( $p['colore'] ?? '' );
			$out[]        = array(
				'id'       => $id,
				'attivo'   => empty( $p['attivo'] ) ? 0 : 1,
				'nome'     => $nome,
				'titolo'   => $titolo,
				'testo'    => $testo,
				'immagine' => esc_url_raw( $p['immagine'] ?? '' ),
				'immagine_alt' => sanitize_text_field( $p['immagine_alt'] ?? '' ),
				'pulsante' => sanitize_text_field( $p['pulsante'] ?? '' ),
				'link'     => esc_url_raw( $p['link'] ?? '' ),
				'nuova'    => empty( $p['nuova'] ) ? 0 : 1,
				'ritardo'  => max( 0, min( 600, (int) ( $p['ritardo'] ?? 3 ) ) ),
				'giorni'   => max( 0, min( 3650, (int) ( $p['giorni'] ?? 30 ) ) ),
				'dove'     => in_array( $p['dove'] ?? '', array( 'tutto', 'articoli', 'pagine', 'home' ), true ) ? $p['dove'] : 'tutto',
				'includi'  => self::ids( $p['includi'] ?? '' ),
				'escludi'  => self::ids( $p['escludi'] ?? '' ),
				'utenti'   => in_array( $p['utenti'] ?? '', array( 'tutti', 'ospiti' ), true ) ? $p['utenti'] : 'tutti',
				'colore'   => $colore ? $colore : '',
				'memoria'  => preg_replace( '/[^A-Za-z0-9_-]/', '', (string) ( $p['memoria'] ?? '' ) ),
			);
		}
		return array( 'popup' => $out );
	}

	/** True se il popup va mostrato nella pagina che si sta guardando. */
	private static function qui( $p ) {
		if ( 'ospiti' === $p['utenti'] && is_user_logged_in() ) {
			return false;
		}
		$id = (int) get_queried_object_id();
		if ( '' !== $p['escludi'] && $id && in_array( $id, array_map( 'intval', explode( ',', $p['escludi'] ) ), true ) ) {
			return false;
		}
		if ( '' !== $p['includi'] ) {
			return $id && in_array( $id, array_map( 'intval', explode( ',', $p['includi'] ) ), true );
		}
		switch ( $p['dove'] ) {
			case 'articoli':
				return is_singular( 'post' );
			case 'pagine':
				return is_page();
			case 'home':
				return is_front_page() || is_home();
		}
		return true;
	}

	public static function stampa() {
		if ( is_admin() || is_feed() || wp_doing_ajax() ) {
			return;
		}
		$anteprima = '';
		if ( isset( $_GET[ self::ANTEPRIMA ] ) && current_user_can( 'manage_options' ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			$anteprima = sanitize_key( wp_unslash( $_GET[ self::ANTEPRIMA ] ) ); // phpcs:ignore WordPress.Security.NonceVerification
		}
		$da_mostrare = array();
		foreach ( self::elenco() as $p ) {
			if ( '' !== $anteprima ) {
				if ( $p['id'] === $anteprima ) {
					$p['ritardo']   = 0;
					$p['anteprima'] = 1;
					$da_mostrare[]  = $p;
				}
				continue;
			}
			if ( $p['attivo'] && self::qui( $p ) ) {
				$da_mostrare[] = $p;
			}
		}
		if ( ! $da_mostrare ) {
			return;
		}
		$conf = array();
		foreach ( $da_mostrare as $p ) {
			$dom = 'svp-' . $p['id'];
			$conf[] = array(
				'el'    => $dom,
				'key'   => '' !== $p['memoria'] ? $p['memoria'] : 'staipaPopup_' . $p['id'],
				'delay' => (int) $p['ritardo'] * 1000,
				'days'  => (int) $p['giorni'],
				'force' => ! empty( $p['anteprima'] ),
			);
			?>
<div id="<?php echo esc_attr( $dom ); ?>" class="svp" role="dialog" aria-modal="true" aria-labelledby="<?php echo esc_attr( $dom ); ?>-t" hidden>
	<div class="svp__box">
		<button type="button" class="svp__x" aria-label="Chiudi">&times;</button>
		<?php if ( '' !== $p['immagine'] ) : ?>
			<?php // Alt mai vuoto: il lazy load di WP Fastest Cache toglie del tutto un alt="" e l'immagine risulta senza descrizione. ?>
			<img src="<?php echo esc_url( $p['immagine'] ); ?>" alt="<?php echo esc_attr( '' !== ( $p['immagine_alt'] ?? '' ) ? $p['immagine_alt'] : ( '' !== $p['titolo'] ? $p['titolo'] : 'Icona' ) ); ?>" width="56" height="56" loading="lazy" decoding="async">
		<?php endif; ?>
		<?php if ( '' !== $p['titolo'] ) : ?>
			<p id="<?php echo esc_attr( $dom ); ?>-t" class="svp__t"><?php echo esc_html( $p['titolo'] ); ?></p>
		<?php endif; ?>
		<?php if ( '' !== trim( wp_strip_all_tags( $p['testo'] ) ) ) : ?>
			<div class="svp__testo"><?php echo wp_kses_post( wpautop( $p['testo'] ) ); ?></div>
		<?php endif; ?>
		<?php if ( '' !== $p['pulsante'] && '' !== $p['link'] ) : ?>
			<a class="svp__b"<?php echo '' !== $p['colore'] ? ' style="background:' . esc_attr( $p['colore'] ) . '"' : ''; ?> href="<?php echo esc_url( $p['link'] ); ?>"<?php echo $p['nuova'] ? ' target="_blank" rel="noopener"' : ''; ?>><?php echo esc_html( $p['pulsante'] ); ?></a>
		<?php endif; ?>
	</div>
</div>
			<?php
		}
		?>
<style>
.svp{position:fixed;inset:0;background:rgba(0,0,0,.45);display:flex;align-items:center;justify-content:center;z-index:99999;padding:16px}
.svp[hidden]{display:none}
.svp__box{position:relative;background:#fff;color:#1d1d1f;max-width:360px;width:100%;border-radius:12px;padding:28px 24px 24px;text-align:center;box-shadow:0 10px 40px rgba(0,0,0,.3)}
.svp__box img{width:56px;height:56px;margin:0 auto 8px;display:block;object-fit:contain}
.svp__t{font-size:1.3rem;font-weight:700;margin:0 0 8px}
.svp__testo p{margin:0 0 16px;line-height:1.45}
.svp__b{display:inline-block;background:var(--sv-pieno,#13689d);color:#fff!important;text-decoration:none;padding:10px 22px;border-radius:999px;font-weight:600}
.svp__b:hover,.svp__b:focus-visible{filter:brightness(.88)}
.svp__x{position:absolute;top:6px;right:10px;background:none;border:0;font-size:28px;line-height:1;cursor:pointer;color:#666;padding:4px}
</style>
<script>
(function () {
	var L = <?php echo wp_json_encode( $conf ); ?>;
	function nascosto(p) {
		if (p.force) { return false; }
		try { return parseInt(localStorage.getItem(p.key) || "0", 10) > Date.now(); } catch (e) { return false; }
	}
	// Ne compare uno solo: il primo che il visitatore non ha già chiuso.
	var p = null;
	for (var i = 0; i < L.length; i++) { if (!nascosto(L[i])) { p = L[i]; break; } }
	if (!p) { return; }
	var d = document.getElementById(p.el);
	if (!d) { return; }
	function esc(e) { if (e.key === "Escape") { hide(); } }
	function hide() {
		d.hidden = true;
		document.removeEventListener("keydown", esc);
		if (!p.force) { try { localStorage.setItem(p.key, String(Date.now() + p.days * 864e5)); } catch (e) {} }
	}
	setTimeout(function () {
		d.hidden = false;
		document.addEventListener("keydown", esc);
		var x = d.querySelector(".svp__x");
		if (x) { try { x.focus({ preventScroll: true }); } catch (e) {} }
	}, p.delay);
	d.addEventListener("click", function (e) {
		if (e.target === d || e.target.closest(".svp__x") || e.target.closest(".svp__b")) { hide(); }
	});
})();
</script>
		<?php
	}

	public static function impostazioni() {
		$lista   = self::elenco();
		$lista[] = self::vuoto(); // blocco per aggiungerne uno nuovo
		$name    = esc_attr( self::OPTION );
		?>
		<h2>PopUp</h2>
		<form method="post" action="options.php">
			<?php settings_fields( self::GROUP ); ?>
			<?php foreach ( $lista as $i => $p ) : ?>
				<?php
				$nuovo = '' === $p['id'];
				$f     = $name . '[popup][' . (int) $i . ']';
				?>
				<fieldset style="background:#fff;border:1px solid #dcdcde;border-radius:6px;padding:4px 16px 12px;margin:0 0 18px;max-width:900px">
					<h3><?php echo $nuovo ? 'Nuovo popup' : esc_html( '' !== $p['nome'] ? $p['nome'] : ( '' !== $p['titolo'] ? $p['titolo'] : $p['id'] ) ); ?>
					<?php if ( ! $nuovo ) : ?>
						<small style="font-weight:400"> · <a href="<?php echo esc_url( add_query_arg( self::ANTEPRIMA, $p['id'], home_url( '/' ) ) ); ?>" target="_blank" rel="noopener">Anteprima sul sito</a></small>
					<?php endif; ?></h3>
					<input type="hidden" name="<?php echo $f; ?>[id]" value="<?php echo esc_attr( $p['id'] ); ?>">
					<input type="hidden" name="<?php echo $f; ?>[memoria]" value="<?php echo esc_attr( $p['memoria'] ); ?>">
					<table class="form-table" role="presentation">
						<tr><th scope="row">Attivo</th><td><label><input type="checkbox" name="<?php echo $f; ?>[attivo]" value="1" <?php checked( $p['attivo'], 1 ); ?>> Mostra questo popup sul sito</label>
						<?php if ( ! $nuovo ) : ?> &nbsp; <label style="color:#b32d2e"><input type="checkbox" name="<?php echo $f; ?>[elimina]" value="1"> Elimina</label><?php endif; ?></td></tr>
						<tr><th scope="row">Nome interno</th><td><input type="text" class="regular-text" name="<?php echo $f; ?>[nome]" value="<?php echo esc_attr( $p['nome'] ); ?>" placeholder="Es. Iscrizione Telegram"><p class="description">Solo per riconoscerlo qui; non compare sul sito.</p></td></tr>
						<tr><th scope="row">Titolo</th><td><input type="text" class="regular-text" name="<?php echo $f; ?>[titolo]" value="<?php echo esc_attr( $p['titolo'] ); ?>"></td></tr>
						<tr><th scope="row">Testo</th><td><textarea class="large-text" rows="3" name="<?php echo $f; ?>[testo]"><?php echo esc_textarea( $p['testo'] ); ?></textarea><p class="description">Puoi usare grassetto, corsivo e link in HTML.</p></td></tr>
						<tr><th scope="row">Immagine</th><td><input type="url" class="large-text" name="<?php echo $f; ?>[immagine]" value="<?php echo esc_attr( $p['immagine'] ); ?>" placeholder="https://…"><p class="description">Indirizzo di un'immagine piccola (icona o logo), mostrata 56×56. Facoltativa.</p>
							<p><label>Descrizione dell'immagine <input type="text" class="regular-text" name="<?php echo $f; ?>[immagine_alt]" value="<?php echo esc_attr( $p['immagine_alt'] ?? '' ); ?>" placeholder="es. Logo di Telegram"></label></p><p class="description">Testo alternativo per chi non vede l'immagine. Se vuoto, si usa il titolo del popup.</p></td></tr>
						<tr><th scope="row">Pulsante</th><td><input type="text" name="<?php echo $f; ?>[pulsante]" value="<?php echo esc_attr( $p['pulsante'] ); ?>" placeholder="Testo del pulsante"> <input type="url" class="regular-text" name="<?php echo $f; ?>[link]" value="<?php echo esc_attr( $p['link'] ); ?>" placeholder="https://… (dove porta)"> <input type="text" size="9" name="<?php echo $f; ?>[colore]" value="<?php echo esc_attr( $p['colore'] ); ?>" placeholder="colore del sito" title="Vuoto = colore del sito; oppure un colore come #13689d">
						<br><label><input type="checkbox" name="<?php echo $f; ?>[nuova]" value="1" <?php checked( $p['nuova'], 1 ); ?>> Apri il link in una nuova scheda</label></td></tr>
						<tr><th scope="row">Tempi</th><td>Compare dopo <input type="number" min="0" max="600" style="width:5em" name="<?php echo $f; ?>[ritardo]" value="<?php echo esc_attr( $p['ritardo'] ); ?>"> secondi; chiuso o cliccato, non torna per <input type="number" min="0" max="3650" style="width:5em" name="<?php echo $f; ?>[giorni]" value="<?php echo esc_attr( $p['giorni'] ); ?>"> giorni.</td></tr>
						<tr><th scope="row">Dove</th><td><select name="<?php echo $f; ?>[dove]">
							<option value="tutto" <?php selected( $p['dove'], 'tutto' ); ?>>In tutte le pagine</option>
							<option value="articoli" <?php selected( $p['dove'], 'articoli' ); ?>>Solo negli articoli</option>
							<option value="pagine" <?php selected( $p['dove'], 'pagine' ); ?>>Solo nelle pagine</option>
							<option value="home" <?php selected( $p['dove'], 'home' ); ?>>Solo in home</option>
						</select>
						<p>Solo in questi contenuti (ID separati da virgola): <input type="text" class="regular-text" name="<?php echo $f; ?>[includi]" value="<?php echo esc_attr( $p['includi'] ); ?>"></p>
						<p>Mai in questi contenuti (ID separati da virgola): <input type="text" class="regular-text" name="<?php echo $f; ?>[escludi]" value="<?php echo esc_attr( $p['escludi'] ); ?>"></p></td></tr>
						<tr><th scope="row">A chi</th><td><select name="<?php echo $f; ?>[utenti]">
							<option value="tutti" <?php selected( $p['utenti'], 'tutti' ); ?>>A tutti</option>
							<option value="ospiti" <?php selected( $p['utenti'], 'ospiti' ); ?>>Solo a chi non ha fatto l'accesso</option>
						</select></td></tr>
					</table>
				</fieldset>
			<?php endforeach; ?>
			<?php submit_button( 'Salva' ); ?>
		</form>
		<?php
	}

	public static function guida() {
		return '<ul style="list-style:disc;padding-left:20px;max-width:900px">'
			. '<li>Per aggiungere un popup compila il blocco "Nuovo popup" e salva: comparirà un nuovo blocco vuoto per il successivo.</li>'
			. '<li>Se in una pagina valgono più popup, ne compare uno solo: il primo dell&#039;elenco che il visitatore non ha già chiuso.</li>'
			. '<li>Chiuso (con la X, con Esc, cliccando fuori) o cliccato il pulsante, il popup non torna per il numero di giorni indicato. Lo ricorda il browser del visitatore, senza cookie.</li>'
			. '<li>"Anteprima sul sito" apre la home con il popup subito visibile, anche se spento o già chiuso: funziona solo per gli amministratori.</li>'
			. '<li>L&#039;ID di un articolo o di una pagina si legge nell&#039;indirizzo quando lo modifichi (<code>post=123</code>).</li>'
			. '<li>Con la cache delle pagine attiva, le modifiche compaiono quando la cache viene rigenerata.</li>'
			. '</ul>';
	}
}
