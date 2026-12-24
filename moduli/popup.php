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
			'unita'       => 'giorni', // giorni | ore | domani (= una volta al giorno)
			'dal'         => '', // AAAA-MM-GG, fuso orario del sito
			'al'          => '', // AAAA-MM-GG, compreso
			'solo'        => 0, // 1 = nel suo periodo sospende gli altri popup
			'formato'     => 'icona', // icona | grande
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

	/** Data AAAA-MM-GG valida, oppure stringa vuota. */
	private static function data( $s ) {
		$s = trim( (string) $s );
		return preg_match( '/^(\d{4})-(\d{2})-(\d{2})$/', $s, $m ) && checkdate( (int) $m[2], (int) $m[3], (int) $m[1] ) ? $s : '';
	}

	/** Mezzanotte (fuso del sito) della data indicata, più $piu giorni, in millisecondi; 0 se la data è vuota. */
	private static function istante( $data, $piu = 0 ) {
		if ( '' === self::data( $data ) ) {
			return 0;
		}
		$d = new DateTimeImmutable( $data . ' 00:00:00', wp_timezone() );
		return $d->modify( '+' . (int) $piu . ' days' )->getTimestamp() * 1000;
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
				'unita'    => in_array( $p['unita'] ?? '', array( 'giorni', 'ore', 'domani' ), true ) ? $p['unita'] : 'giorni',
				'dal'      => self::data( $p['dal'] ?? '' ),
				'al'       => self::data( $p['al'] ?? '' ),
				'solo'     => empty( $p['solo'] ) ? 0 : 1,
				'formato'  => 'grande' === ( $p['formato'] ?? '' ) ? 'grande' : 'icona',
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
			// Scaduto: non serve più stamparlo. Quelli non ancora iniziati invece vanno
			// stampati, perché la pagina può restare in cache: le date le controlla il browser.
			$fine = self::istante( $p['al'], 1 );
			if ( $fine && $fine <= time() * 1000 ) {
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
				'num'   => (int) $p['giorni'],
				'unit'  => $p['unita'],
				'from'  => self::istante( $p['dal'] ),
				'to'    => self::istante( $p['al'], 1 ),
				'solo'  => ! empty( $p['solo'] ),
				'img'   => esc_url_raw( $p['immagine'] ),
				'alt'   => '' !== $p['immagine_alt'] ? $p['immagine_alt'] : ( '' !== $p['titolo'] ? $p['titolo'] : 'Icona' ),
				'force' => ! empty( $p['anteprima'] ),
			);
			$grande = 'grande' === $p['formato'];
			?>
<div id="<?php echo esc_attr( $dom ); ?>" class="svp" role="dialog" aria-modal="true" aria-labelledby="<?php echo esc_attr( $dom ); ?>-t" hidden>
	<div class="svp__box<?php echo $grande ? ' svp__box--g' : ''; ?>"<?php echo '' !== $p['colore'] ? ' style="--svp-c:' . esc_attr( $p['colore'] ) . '"' : ''; ?>>
		<button type="button" class="svp__x" aria-label="Chiudi">&times;</button>
		<?php if ( '' !== $p['immagine'] ) : ?>
			<?php // L'immagine la crea lo script: scritta qui, il lazy load di WP Fastest Cache la sostituirebbe con una vuota fino al primo scorrimento. ?>
			<span class="svp__img" hidden></span>
		<?php endif; ?>
		<?php echo $grande ? '<div class="svp__c">' : ''; ?>
		<?php if ( '' !== $p['titolo'] ) : ?>
			<p id="<?php echo esc_attr( $dom ); ?>-t" class="svp__t"><?php echo esc_html( $p['titolo'] ); ?></p>
		<?php endif; ?>
		<?php if ( '' !== trim( wp_strip_all_tags( $p['testo'] ) ) ) : ?>
			<div class="svp__testo"><?php echo wp_kses_post( wpautop( $p['testo'] ) ); ?></div>
		<?php endif; ?>
		<?php if ( '' !== $p['pulsante'] && '' !== $p['link'] ) : ?>
			<a class="svp__b" href="<?php echo esc_url( $p['link'] ); ?>"<?php echo $p['nuova'] ? ' target="_blank" rel="noopener"' : ''; ?>><?php echo esc_html( $p['pulsante'] ); ?></a>
		<?php elseif ( '' !== $p['pulsante'] ) : ?>
			<button type="button" class="svp__b"><?php echo esc_html( $p['pulsante'] ); ?></button>
		<?php endif; ?>
		<?php echo $grande ? '</div>' : ''; ?>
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
.svp__b{display:inline-block;border:0;font:inherit;cursor:pointer;background:var(--svp-c,var(--sv-pieno,#13689d));color:#fff!important;text-decoration:none;padding:10px 22px;border-radius:999px;font-weight:600}
.svp__b:hover,.svp__b:focus-visible{filter:brightness(.88)}
.svp__x{position:absolute;top:6px;right:10px;background:none;border:0;font-size:28px;line-height:1;cursor:pointer;color:#666;padding:4px}
.svp__box--g{display:flex;flex-direction:column;padding:0;max-height:100%;overflow:auto;border-radius:16px;border-top:8px solid var(--svp-c,var(--sv-pieno,#13689d))}
.svp__box--g img{width:100%;max-width:none;flex:0 1 auto;min-height:110px;height:clamp(110px,calc(100vh - 330px),340px);height:clamp(110px,calc(100svh - 330px),340px);margin:0;background:#e9e9ec;object-fit:cover;object-position:50% 40%}
.svp__c{flex:none;padding:18px 20px 22px}
.svp__box--g .svp__t{font-size:28px;line-height:1.2;color:var(--svp-c,var(--sv-pieno,#13689d))}
.svp__box--g .svp__testo{font-size:18px}
.svp__box--g .svp__x{top:10px;right:10px;width:40px;height:40px;padding:0;border-radius:50%;background:#fff;color:#222;font-size:26px;z-index:1}
</style>
<script>
(function () {
	var L = <?php echo wp_json_encode( $conf ); ?>;
	function nascosto(p) {
		if (p.force) { return false; }
		try { return parseInt(localStorage.getItem(p.key) || "0", 10) > Date.now(); } catch (e) { return false; }
	}
	function scadenza(p) {
		if (p.unit === "domani") { return new Date().setHours(24, 0, 0, 0); }
		return Date.now() + p.num * (p.unit === "ore" ? 36e5 : 864e5);
	}
	// Le date si controllano qui, così valgono anche per le pagine in cache.
	var ora = Date.now();
	L = L.filter(function (p) { return p.force || ((!p.from || ora >= p.from) && (!p.to || ora < p.to)); });
	// Un popup "da solo", nel suo periodo, sospende gli altri anche dopo che è stato chiuso.
	if (L.some(function (p) { return p.solo; })) { L = L.filter(function (p) { return p.solo; }); }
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
		if (!p.force) { try { localStorage.setItem(p.key, String(scadenza(p))); } catch (e) {} }
	}
	function mostra() {
		if (aperto) { return; }
		aperto = true;
		d.hidden = false;
		document.addEventListener("keydown", esc);
		var x = d.querySelector(".svp__x");
		if (x) { try { x.focus({ preventScroll: true }); } catch (e) {} }
	}
	// Il popup si apre passato il ritardo e con l'immagine pronta; se la rete è lenta si aspettano al massimo altri 5 secondi.
	var aperto = false, tempo = false, pronta = true, posto = d.querySelector(".svp__img");
	function prova() { if (tempo && pronta) { mostra(); } }
	if (p.img && posto) {
		pronta = false;
		var im = new Image();
		im.alt = p.alt;
		im.onload = function () { pronta = true; prova(); };
		im.onerror = function () { if (im.parentNode) { im.parentNode.removeChild(im); } pronta = true; prova(); };
		im.src = p.img;
		posto.parentNode.replaceChild(im, posto);
	}
	setTimeout(function () { tempo = true; prova(); setTimeout(mostra, 5000); }, p.delay);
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
						<tr><th scope="row">Immagine</th><td><input type="url" class="large-text" name="<?php echo $f; ?>[immagine]" value="<?php echo esc_attr( $p['immagine'] ); ?>" placeholder="https://…"><p class="description">Indirizzo dell'immagine. Facoltativa.</p>
							<p><label>Formato <select name="<?php echo $f; ?>[formato]">
								<option value="icona" <?php selected( $p['formato'], 'icona' ); ?>>Piccola (icona o logo, 56×56)</option>
								<option value="grande" <?php selected( $p['formato'], 'grande' ); ?>>Grande (foto a tutta larghezza)</option>
							</select></label></p>
							<p><label>Descrizione dell'immagine <input type="text" class="regular-text" name="<?php echo $f; ?>[immagine_alt]" value="<?php echo esc_attr( $p['immagine_alt'] ?? '' ); ?>" placeholder="es. Logo di Telegram"></label></p><p class="description">Testo alternativo per chi non vede l'immagine. Se vuoto, si usa il titolo del popup.</p></td></tr>
						<tr><th scope="row">Pulsante</th><td><input type="text" name="<?php echo $f; ?>[pulsante]" value="<?php echo esc_attr( $p['pulsante'] ); ?>" placeholder="Testo del pulsante"> <input type="url" class="regular-text" name="<?php echo $f; ?>[link]" value="<?php echo esc_attr( $p['link'] ); ?>" placeholder="https://… (vuoto = chiude e basta)"> <input type="text" size="9" name="<?php echo $f; ?>[colore]" value="<?php echo esc_attr( $p['colore'] ); ?>" placeholder="colore del sito" title="Vuoto = colore del sito; oppure un colore come #13689d">
						<br><label><input type="checkbox" name="<?php echo $f; ?>[nuova]" value="1" <?php checked( $p['nuova'], 1 ); ?>> Apri il link in una nuova scheda</label></td></tr>
						<tr><th scope="row">Tempi</th><td>Compare dopo <input type="number" min="0" max="600" style="width:5em" name="<?php echo $f; ?>[ritardo]" value="<?php echo esc_attr( $p['ritardo'] ); ?>"> secondi; chiuso o cliccato, non torna per <input type="number" min="0" max="3650" style="width:5em" name="<?php echo $f; ?>[giorni]" value="<?php echo esc_attr( $p['giorni'] ); ?>"> <select name="<?php echo $f; ?>[unita]" aria-label="Durata della scomparsa">
							<option value="giorni" <?php selected( $p['unita'], 'giorni' ); ?>>giorni</option>
							<option value="ore" <?php selected( $p['unita'], 'ore' ); ?>>ore</option>
							<option value="domani" <?php selected( $p['unita'], 'domani' ); ?>>fino al giorno dopo (il numero non conta)</option>
						</select></td></tr>
						<tr><th scope="row">Periodo</th><td>Dal <input type="date" name="<?php echo $f; ?>[dal]" value="<?php echo esc_attr( $p['dal'] ); ?>" aria-label="Dal"> al <input type="date" name="<?php echo $f; ?>[al]" value="<?php echo esc_attr( $p['al'] ); ?>" aria-label="Al"> compreso<p class="description">Vuoto = nessun limite.</p>
						<p><label><input type="checkbox" name="<?php echo $f; ?>[solo]" value="1" <?php checked( $p['solo'], 1 ); ?>> Finché è attivo, sospendi gli altri popup</label></p></td></tr>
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
			. '<li>Chiuso (con la X, con Esc, cliccando fuori) o cliccato il pulsante, il popup non torna per il tempo indicato: giorni, ore, oppure "fino al giorno dopo", cioè al massimo una volta al giorno (ricompare dopo la mezzanotte del visitatore). Lo ricorda il browser del visitatore, senza cookie.</li>'
			. '<li>Con "Periodo" il popup compare e sparisce da solo alle date indicate (fuso orario del sito), anche nelle pagine in cache.</li>'
			. '<li>"Sospendi gli altri popup" vale nelle pagine in cui questo popup è previsto e per tutto il suo periodo, anche per chi l&#039;ha già chiuso; finito il periodo, gli altri tornano da soli.</li>'
			. '<li>Il pulsante senza link chiude il popup e basta.</li>'
			. '<li>"Anteprima sul sito" apre la home con il popup subito visibile, anche se spento o già chiuso: funziona solo per gli amministratori.</li>'
			. '<li>L&#039;ID di un articolo o di una pagina si legge nell&#039;indirizzo quando lo modifichi (<code>post=123</code>).</li>'
			. '<li>Con la cache delle pagine attiva, le modifiche compaiono quando la cache viene rigenerata.</li>'
			. '</ul>';
	}
}
