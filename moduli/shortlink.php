<?php
/**
 * Modulo "Shortlink YOURLS" (era il plugin Staipa YOURLS Shortlink 1.6).
 * Stesse opzioni (yourls_api_url, yourls_api_token, cache_duration), stessi
 * campi degli articoli e stesso shortcode [staipa_yourls_shortlink].
 * Le funzioni mantengono il vecchio nome perché altri moduli (pulsanti di
 * condivisione) le usano; se il vecchio plugin è ancora attivo valgono le sue.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Impostazioni salvate (stessi nomi delle versioni precedenti). */
if ( ! function_exists( 'staipa_yourls_settings' ) ) {
	function staipa_yourls_settings() {
	    return array(
	        'api_url'        => (string) get_option('yourls_api_url', ''),
	        'api_token'      => (string) get_option('yourls_api_token', ''),
	        'cache_duration' => (int) get_option('cache_duration', 0),
	    );
	}
}

/** True se URL e token sono stati compilati davvero. */
if ( ! function_exists( 'staipa_yourls_configured' ) ) {
	function staipa_yourls_configured($api_url, $api_token) {
	    return $api_url !== ''
	        && $api_token !== ''
	        && strpos($api_url, 'your-yourls-url.com') === false
	        && $api_token !== 'your-api-token';
	}
}

/**
 * Chiede a YOURLS lo shortlink di un URL.
 * Restituisce l'URL breve oppure '' se non è stato possibile ottenerlo.
 */
if ( ! function_exists( 'staipa_yourls_request' ) ) {
	function staipa_yourls_request($long_url, $api_url, $api_token) {
	    if (!staipa_yourls_configured($api_url, $api_token)) {
	        return '';
	    }

	    $response = wp_remote_post(esc_url_raw($api_url), array(
	        'timeout' => 4,
	        'body'    => array(
	            'signature' => $api_token,
	            'action'    => 'shorturl',
	            'url'       => esc_url_raw($long_url),
	            'format'    => 'json',
	        ),
	    ));

	    if (is_wp_error($response)) {
	        return '';
	    }

	    $code = (int) wp_remote_retrieve_response_code($response);
	    $body = json_decode(wp_remote_retrieve_body($response), true);
	    if (!is_array($body)) {
	        return '';
	    }
	    // URL già presente: YOURLS fino alla 1.9 rispondeva 400, dalla 1.10 risponde 409.
	    $existed = in_array($code, array(400, 409), true) && ($body['code'] ?? '') === 'error:url';
	    if (empty($body['shorturl']) && $existed && !empty($body['url']['keyword'])) {
	        $body['shorturl'] = trailingslashit(dirname($api_url)) . $body['url']['keyword'];
	    }
	    if (empty($body['shorturl'])) {
	        return '';
	    }

	    // 200 = creato adesso; 400 con error:url = esisteva già, YOURLS lo restituisce comunque.
	    $ok      = ($code === 200 && ($body['status'] ?? '') === 'success');
    

	    return ($ok || $existed) ? esc_url_raw($body['shorturl']) : '';
	}
}

/**
 * Shortlink di un articolo o pagina.
 * Una volta ottenuto viene conservato: YOURLS non cambia uno shortlink già creato.
 * Si richiede di nuovo solo se è impostata una durata di cache e la copia è scaduta.
 */
if ( ! function_exists( 'staipa_get_yourls_shortlink' ) ) {
	function staipa_get_yourls_shortlink($post_id, $api_url, $api_token, $cache_duration) {
	    $post_id    = (int) $post_id;
	    $shortlink  = (string) get_post_meta($post_id, '_staipa_yourls_shortlink', true);
	    $cache_time = (int) get_post_meta($post_id, '_staipa_yourls_cache_time', true);

	    // Shortlink valido già salvato (le vecchie versioni potevano salvare solo URL).
	    $has_saved = ($shortlink !== '' && strpos($shortlink, 'http') === 0);
	    $expired   = ($cache_duration > 0 && (time() - $cache_time) >= $cache_duration);

	    if ($has_saved && !$expired) {
	        return $shortlink;
	    }

	    // Dopo un tentativo fallito aspettiamo un'ora prima di riprovare:
	    // così un YOURLS irraggiungibile non rallenta ogni pagina.
	    $retry_key = 'staipa_yourls_retry_' . $post_id;
	    if (get_transient($retry_key)) {
	        return $has_saved ? $shortlink : '';
	    }

	    // Evita due richieste contemporanee per lo stesso articolo.
	    $lock_key = 'staipa_yourls_lock_' . $post_id;
	    if (get_transient($lock_key)) {
	        return $has_saved ? $shortlink : '';
	    }
	    set_transient($lock_key, 1, 30);

	    $fresh = staipa_yourls_request(get_permalink($post_id), $api_url, $api_token);

	    delete_transient($lock_key);

	    if ($fresh === '') {
	        set_transient($retry_key, 1, HOUR_IN_SECONDS);
	        return $has_saved ? $shortlink : '';
	    }

	    update_post_meta($post_id, '_staipa_yourls_shortlink', $fresh);
	    update_post_meta($post_id, '_staipa_yourls_cache_time', time());
	    return $fresh;
	}
}

/** Shortlink della home, conservato in un'opzione. */
if ( ! function_exists( 'staipa_yourls_home_shortlink' ) ) {
	function staipa_yourls_home_shortlink($api_url, $api_token) {
	    $saved = (string) get_option('staipa_yourls_home_shortlink', '');
	    if ($saved !== '') {
	        return $saved;
	    }
	    if (get_transient('staipa_yourls_retry_home')) {
	        return '';
	    }
	    $fresh = staipa_yourls_request(home_url('/'), $api_url, $api_token);
	    if ($fresh === '') {
	        set_transient('staipa_yourls_retry_home', 1, HOUR_IN_SECONDS);
	        return '';
	    }
	    update_option('staipa_yourls_home_shortlink', $fresh, false);
	    return $fresh;
	}
}

/**
 * Quando un articolo o una pagina viene pubblicato, prepariamo subito lo shortlink.
 * Così chi visita la pagina non aspetta mai YOURLS.
 */
add_action('transition_post_status', function ($new_status, $old_status, $post) {
    if ($new_status !== 'publish' || !($post instanceof WP_Post)) {
        return;
    }
    if (!is_post_type_viewable($post->post_type) || wp_is_post_revision($post) || wp_is_post_autosave($post)) {
        return;
    }
    $s = staipa_yourls_settings();
    staipa_get_yourls_shortlink($post->ID, $s['api_url'], $s['api_token'], $s['cache_duration']);
}, 10, 3);

/* ------------------------------------------------------------------
 * Shortcode
 * ------------------------------------------------------------------ */

if ( ! function_exists( 'staipa_yourls_shortcode' ) ) {
	function staipa_yourls_shortcode($atts) {
	    $s = staipa_yourls_settings();

	    $atts = shortcode_atts(array(
	        'id'               => 0,
	        'yourls_api_url'   => $s['api_url'],
	        'yourls_api_token' => $s['api_token'],
	        'cache_duration'   => $s['cache_duration'],
	        'copy'             => 'false', // "true" aggiunge il pulsante Copia
	    ), $atts, 'staipa_yourls_shortlink');

	    $api_url   = (string) $atts['yourls_api_url'];
	    $api_token = (string) $atts['yourls_api_token'];

	    // Quale contenuto: quello indicato, oppure la pagina che si sta guardando.
	    $post_id = (int) $atts['id'];
	    if (!$post_id && is_singular()) {
	        $post_id = (int) get_queried_object_id();
	    }

	    if ($post_id) {
	        $shortlink = staipa_get_yourls_shortlink($post_id, $api_url, $api_token, (int) $atts['cache_duration']);
	        if ($shortlink === '') {
	            // YOURLS non disponibile: il link breve di WordPress funziona comunque.
	            $shortlink = (string) wp_get_shortlink($post_id);
	        }
	    } else {
	        // Home, categorie, tag, ricerche: lo shortlink della home.
	        $shortlink = staipa_yourls_home_shortlink($api_url, $api_token);
	        if ($shortlink === '') {
	            $shortlink = home_url('/');
	        }
	    }

	    if ($shortlink === '') {
	        return '';
	    }

	    $display = preg_replace('#^https?://#', '', $shortlink);
	    $html = '<a href="' . esc_url($shortlink) . '" target="_blank" rel="noopener">' . esc_html($display) . '</a>';
	    if (filter_var($atts['copy'], FILTER_VALIDATE_BOOLEAN)) {
	        $html .= '<button type="button" class="staipa-yl-copy" data-link="' . esc_attr($shortlink) . '" onclick="var b=this;if(navigator.clipboard){navigator.clipboard.writeText(b.dataset.link).then(function(){b.textContent=\'Copiato\';setTimeout(function(){b.textContent=\'Copia\';},2000);});}">Copia</button>';
	        $html = staipa_yourls_box_css() . '<span class="staipa-yl-box">' . $html . '</span>';
	    }
	    return $html;
	}
}

if ( ! function_exists( 'staipa_yourls_box_css' ) ) {
	function staipa_yourls_box_css() {
	    static $done = false;
	    if ($done) { return ''; }
	    $done = true;
	    return '<style>.staipa-yl-box{display:inline-flex;align-items:stretch;max-width:100%;border:1.5px solid #cfe0ec;border-radius:10px;overflow:hidden;background:#fff;vertical-align:middle}.staipa-yl-box a{padding:.45em .8em;color:#13689d!important;font-weight:600;text-decoration:none;align-self:center;word-break:break-all}.staipa-yl-box .staipa-yl-copy{margin:0;padding:.45em 1em;font:inherit;font-size:1em;font-weight:600;line-height:inherit;color:#fff;background:#13689d;border:0;border-radius:0;cursor:pointer}.staipa-yl-box .staipa-yl-copy:hover,.staipa-yl-box .staipa-yl-copy:focus-visible{background:#0f4f78;color:#fff!important}</style>';
	}
}

class Staipa_Vis_Shortlink {

	const GROUP = 'staipa_yourls_settings_group';

	public static function avvia() {
		add_action( 'transition_post_status', array( __CLASS__, 'alla_pubblicazione' ), 10, 3 );
		add_shortcode( 'staipa_yourls_shortlink', 'staipa_yourls_shortcode' );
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
		$s = staipa_yourls_settings();
		staipa_get_yourls_shortlink( $post->ID, $s['api_url'], $s['api_token'], $s['cache_duration'] );
	}

	public static function registra() {
		register_setting( self::GROUP, 'yourls_api_url', array( 'sanitize_callback' => 'esc_url_raw' ) );
		register_setting( self::GROUP, 'yourls_api_token', array( 'sanitize_callback' => 'sanitize_text_field' ) );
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
					<td><input id="yourls_api_token" type="text" class="regular-text" name="yourls_api_token" value="<?php echo esc_attr( get_option( 'yourls_api_token' ) ); ?>" autocomplete="off" spellcheck="false"></td>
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
