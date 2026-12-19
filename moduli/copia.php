<?php
/**
 * Modulo "Firma sul testo copiato" (era il plugin Staipa CopyCopyright 1.1.1).
 * Quando un visitatore copia un brano, aggiunge in fondo il nome del sito,
 * il titolo e il link (shortlink YOURLS se c'è, poi quello di WordPress).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Staipa_Vis_Copia {

	const OPTION = 'staipa_visitatori_copia';
	const GROUP  = 'staipa_visitatori_copia';

	public static function defaults() {
		return array(
			// La vecchia costante STAIPA_COPY_MIN_CHARS, se definita, resta il valore di partenza.
			'minimo'   => defined( 'STAIPA_COPY_MIN_CHARS' ) ? (int) STAIPA_COPY_MIN_CHARS : 40,
			'testo'    => 'Leggi tutto su',
			'loggati'  => 0,
		);
	}

	public static function opzioni() {
		$o = get_option( self::OPTION, array() );
		return wp_parse_args( is_array( $o ) ? $o : array(), self::defaults() );
	}

	public static function avvia() {
		add_action( 'wp_footer', array( __CLASS__, 'script' ), 99 );
	}

	public static function registra() {
		register_setting( self::GROUP, self::OPTION, array( 'sanitize_callback' => array( __CLASS__, 'pulisci' ) ) );
	}

	public static function pulisci( $in ) {
		$in = is_array( $in ) ? $in : array();
		return array(
			'minimo'  => max( 0, min( 2000, (int) ( $in['minimo'] ?? 40 ) ) ),
			'testo'   => sanitize_text_field( $in['testo'] ?? '' ),
			'loggati' => empty( $in['loggati'] ) ? 0 : 1,
		);
	}

	/** Link da mettere nella firma: shortlink YOURLS, poi shortlink WordPress, poi permalink. */
	public static function link( $post_id ) {
		$yourls = (string) get_post_meta( $post_id, '_staipa_yourls_shortlink', true );
		if ( 0 === strpos( $yourls, 'http' ) ) {
			return $yourls;
		}
		$short = (string) wp_get_shortlink( $post_id );
		return '' !== $short ? $short : (string) get_permalink( $post_id );
	}

	public static function script() {
		$o = self::opzioni();
		if ( is_admin() || ( is_user_logged_in() && empty( $o['loggati'] ) ) ) {
			return;
		}
		if ( is_singular() ) {
			$post_id = (int) get_queried_object_id();
			$title   = wp_strip_all_tags( html_entity_decode( get_the_title( $post_id ), ENT_QUOTES, 'UTF-8' ) );
			$link    = self::link( $post_id );
		} else {
			// Home, categorie, tag: niente titolo, il link è la pagina stessa (letto dal browser).
			$title = '';
			$link  = '';
		}
		$data = array(
			'site'  => wp_strip_all_tags( html_entity_decode( get_bloginfo( 'name' ), ENT_QUOTES, 'UTF-8' ) ),
			'title' => $title,
			'link'  => $link,
			'min'   => (int) $o['minimo'],
			'label' => '' !== $o['testo'] ? $o['testo'] : 'Leggi tutto su',
		);
		?>
<script>
(function(){
var d = <?php echo wp_json_encode( $data ); ?>;
document.addEventListener('copy', function(e){
  var el = document.activeElement;
  if (el && (el.tagName === 'INPUT' || el.tagName === 'TEXTAREA' || el.isContentEditable)) return;
  var sel = window.getSelection();
  if (!sel || !sel.rangeCount || !e.clipboardData) return;
  var text = sel.toString();
  if (text.trim().length < d.min) return;
  var link = d.link || location.href.split('#')[0];
  var label = d.label + ' ' + d.site + (d.title ? ': ' + d.title : '');
  var box = document.createElement('div');
  for (var i = 0; i < sel.rangeCount; i++) box.appendChild(sel.getRangeAt(i).cloneContents());
  e.clipboardData.setData('text/plain', text + '\n\n' + label + ' ' + link);
  // Firma costruita con il DOM: nel sorgente non resta un finto link che i crawler provano ad aprire.
  var sign = document.createElement('div');
  sign.appendChild(document.createElement('br'));
  sign.appendChild(document.createElement('br'));
  sign.appendChild(document.createTextNode(label + ' '));
  var a = document.createElement('a');
  a.setAttribute('href', link);
  a.textContent = link;
  sign.appendChild(a);
  e.clipboardData.setData('text/html', box.innerHTML + sign.innerHTML);
  e.preventDefault();
});
})();
</script>
		<?php
	}

	public static function impostazioni() {
		$o    = self::opzioni();
		$name = esc_attr( self::OPTION );
		?>
		<h2>Firma sul testo copiato</h2>
		<form method="post" action="options.php">
			<?php settings_fields( self::GROUP ); ?>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="svc-min">Lunghezza minima</label></th>
					<td><input id="svc-min" type="number" min="0" max="2000" name="<?php echo $name; ?>[minimo]" value="<?php echo esc_attr( $o['minimo'] ); ?>"> caratteri
					<p class="description">Sotto questa lunghezza non si aggiunge nulla: chi copia una parola non vuole la firma.</p></td>
				</tr>
				<tr>
					<th scope="row"><label for="svc-testo">Testo della firma</label></th>
					<td><input id="svc-testo" type="text" class="regular-text" name="<?php echo $name; ?>[testo]" value="<?php echo esc_attr( $o['testo'] ); ?>">
					<p class="description">Esempio del risultato: <em><?php echo esc_html( ( '' !== $o['testo'] ? $o['testo'] : 'Leggi tutto su' ) . ' ' . wp_strip_all_tags( get_bloginfo( 'name' ) ) . ': Titolo dell’articolo https://…' ); ?></em></p></td>
				</tr>
				<tr>
					<th scope="row">Chi ha fatto l'accesso</th>
					<td><label><input type="checkbox" name="<?php echo $name; ?>[loggati]" value="1" <?php checked( $o['loggati'], 1 ); ?>> Aggiungi la firma anche quando copia chi ha fatto l'accesso</label>
					<p class="description">Di solito no: quando copi i tuoi testi non vuoi la firma.</p></td>
				</tr>
			</table>
			<?php submit_button( 'Salva' ); ?>
		</form>
		<?php
	}

	public static function guida() {
		return '<ul style="list-style:disc;padding-left:20px;max-width:900px">'
			. '<li>Quando un visitatore copia un brano più lungo della lunghezza minima, negli appunti finisce il brano seguito da una riga con il nome del sito, il titolo e il link.</li>'
			. '<li>Il link è lo shortlink YOURLS dell&#039;articolo se esiste, altrimenti il link breve di WordPress.</li>'
			. '<li>Non interviene quando si copia da un campo di testo (moduli, commenti).</li>'
			. '</ul>';
	}
}
