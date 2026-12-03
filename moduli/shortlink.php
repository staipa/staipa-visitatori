<?php
/**
 * Modulo "Shortlink YOURLS" (era il plugin Staipa YOURLS Shortlink 1.6).
 * Stesse opzioni (yourls_api_url, yourls_api_token, cache_duration), stessi
 * campi degli articoli e stesso shortcode [staipa_yourls_shortlink].
 * Le funzioni stanno in shortlink-funzioni.php e si caricano solo quando
 * il modulo è acceso.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Staipa_Vis_Shortlink {

	const GROUP = 'staipa_yourls_settings_group';

	public static function avvia() {
		require_once __DIR__ . '/shortlink-funzioni.php';
		add_action( 'transition_post_status', array( __CLASS__, 'alla_pubblicazione' ), 10, 3 );
		add_shortcode( 'staipa_yourls_shortlink', 'staipa_vis_yourls_shortcode' );
	}

	/**
	 * Quando un articolo o una pagina viene pubblicato, prepara subito lo
	 * shortlink: così chi visita la pagina non aspetta mai YOURLS.
	 */
	public static function alla_pubblicazione( $new_status, $old_status, $post ) {
		if ( 'publish' !== $new_status || ! ( $post instanceof WP_Post ) ) {
			return;
		}
		if ( ! is_post_type_viewable( $post->post_type ) || wp_is_post_revision( $post ) || wp_is_post_autosave( $post ) ) {
			return;
		}
		$s = staipa_vis_yourls_settings();
		staipa_vis_yourls_shortlink( $post->ID, $s['api_url'], $s['api_token'], $s['cache_duration'] );
	}

	/** Token: campo vuoto = tieni quello salvato (il campo non mostra mai il valore). */
	public static function pulisci_token( $v ) {
		$v = sanitize_text_field( (string) $v );
		return '' === $v ? (string) get_option( 'yourls_api_token', '' ) : $v;
	}

	public static function registra() {
		register_setting( self::GROUP, 'yourls_api_url', array( 'sanitize_callback' => 'esc_url_raw' ) );
		register_setting( self::GROUP, 'yourls_api_token', array( 'sanitize_callback' => array( __CLASS__, 'pulisci_token' ) ) );
		register_setting( self::GROUP, 'cache_duration', array( 'sanitize_callback' => 'absint' ) );
	}

	public static function impostazioni() {
		?>
		<h2>Shortlink YOURLS</h2>
		<form method="post" action="options.php">
			<?php settings_fields( self::GROUP ); ?>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="yourls_api_url">URL delle API di YOURLS</label></th>
					<td><input id="yourls_api_url" type="url" class="regular-text" name="yourls_api_url" value="<?php echo esc_attr( get_option( 'yourls_api_url' ) ); ?>" placeholder="https://short.esempio.it/yourls-api.php" autocomplete="off"></td>
				</tr>
				<tr>
					<th scope="row"><label for="yourls_api_token">Token (signature)</label></th>
					<td><input id="yourls_api_token" type="password" class="regular-text" name="yourls_api_token" value="" placeholder="<?php echo '' !== (string) get_option( 'yourls_api_token' ) ? esc_attr( 'Token salvato: lascia vuoto per mantenerlo' ) : ''; ?>" autocomplete="new-password" spellcheck="false"><p class="description">Per sicurezza il token salvato non viene mai mostrato. Per cambiarlo scrivi quello nuovo e salva.</p></td>
				</tr>
				<tr>
					<th scope="row"><label for="cache_duration">Rinnovo (secondi)</label></th>
					<td>
						<input id="cache_duration" type="number" min="0" name="cache_duration" value="<?php echo esc_attr( get_option( 'cache_duration' ) ); ?>">
						<p class="description">0 = lo shortlink, una volta creato, non viene più richiesto a YOURLS (consigliato: non cambia mai).</p>
					</td>
				</tr>
			</table>
			<?php submit_button( 'Salva' ); ?>
		</form>
		<?php
	}

	public static function guida() {
		return '<ul style="list-style:disc;padding-left:20px;max-width:900px">'
			. '<li><code>[staipa_yourls_shortlink]</code> mostra lo shortlink della pagina che si sta guardando. Nelle pagine che non sono un singolo contenuto (categorie, tag, ricerche) mostra quello della home.</li>'
			. '<li><code>[staipa_yourls_shortlink id="123"]</code> mostra lo shortlink di un contenuto preciso; con <code>copy="true"</code> aggiunge il pulsante Copia.</li>'
			. '<li>Lo shortlink viene creato quando pubblichi e poi conservato nell&#039;articolo. Se YOURLS non risponde, al suo posto compare il link breve di WordPress (<code>?p=123</code>) e il plugin riprova dopo un&#039;ora.</li>'
			. '<li>Il token si trova nel pannello di YOURLS, in Tools → Secure passwordless API call.</li>'
			. '</ul>';
	}
}
