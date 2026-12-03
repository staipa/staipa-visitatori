<?php
/**
 * Funzioni del modulo "Shortlink YOURLS" (erano nel plugin Staipa YOURLS
 * Shortlink, con nomi diversi per non scontrarsi con il vecchio plugin).
 * Il file si carica solo quando il modulo è acceso.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Impostazioni salvate (stessi nomi delle versioni precedenti). */
function staipa_vis_yourls_settings() {
    return array(
        'api_url'        => (string) get_option('yourls_api_url', ''),
        'api_token'      => (string) get_option('yourls_api_token', ''),
        'cache_duration' => (int) get_option('cache_duration', 0),
    );
}

/** True se URL e token sono stati compilati davvero. */
function staipa_vis_yourls_configured($api_url, $api_token) {
    return $api_url !== ''
        && $api_token !== ''
        && strpos($api_url, 'your-yourls-url.com') === false
        && $api_token !== 'your-api-token';
}

/**
 * Chiede a YOURLS lo shortlink di un URL.
 * Restituisce l'URL breve oppure '' se non è stato possibile ottenerlo.
 */
function staipa_vis_yourls_request($long_url, $api_url, $api_token) {
    if (!staipa_vis_yourls_configured($api_url, $api_token)) {
        return '';
    }

    // wp_safe_remote_post: niente richieste verso indirizzi interni del server.
    $response = wp_safe_remote_post(esc_url_raw($api_url), array(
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

/**
 * Shortlink di un articolo o pagina.
 * Una volta ottenuto viene conservato: YOURLS non cambia uno shortlink già creato.
 * Si richiede di nuovo solo se è impostata una durata di cache e la copia è scaduta.
 */
function staipa_vis_yourls_shortlink($post_id, $api_url, $api_token, $cache_duration) {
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

    $fresh = staipa_vis_yourls_request(get_permalink($post_id), $api_url, $api_token);

    delete_transient($lock_key);

    if ($fresh === '') {
        set_transient($retry_key, 1, HOUR_IN_SECONDS);
        return $has_saved ? $shortlink : '';
    }

    update_post_meta($post_id, '_staipa_yourls_shortlink', $fresh);
    update_post_meta($post_id, '_staipa_yourls_cache_time', time());
    return $fresh;
}

/** Shortlink della home, conservato in un'opzione. */
function staipa_vis_yourls_home_shortlink($api_url, $api_token) {
    $saved = (string) get_option('staipa_yourls_home_shortlink', '');
    if ($saved !== '') {
        return $saved;
    }
    if (get_transient('staipa_yourls_retry_home')) {
        return '';
    }
    $fresh = staipa_vis_yourls_request(home_url('/'), $api_url, $api_token);
    if ($fresh === '') {
        set_transient('staipa_yourls_retry_home', 1, HOUR_IN_SECONDS);
        return '';
    }
    update_option('staipa_yourls_home_shortlink', $fresh, false);
    return $fresh;
}

/* ------------------------------------------------------------------
 * Shortcode
 * ------------------------------------------------------------------ */

function staipa_vis_yourls_shortcode($atts) {
    $s = staipa_vis_yourls_settings();

    // Indirizzo e token dell'API vengono SOLO dalle impostazioni: se si potessero scrivere nello
    // shortcode, chi scrive un articolo potrebbe far mandare il token salvato a un suo server.
    $atts = shortcode_atts(array(
        'id'               => 0,
        'cache_duration'   => $s['cache_duration'],
        'copy'             => 'false', // "true" aggiunge il pulsante Copia
    ), $atts, 'staipa_yourls_shortlink');

    $api_url   = (string) $s['api_url'];
    $api_token = (string) $s['api_token'];

    // Quale contenuto: quello indicato, oppure la pagina che si sta guardando.
    $post_id = (int) $atts['id'];
    if (!$post_id && is_singular()) {
        $post_id = (int) get_queried_object_id();
    }

    if ($post_id) {
        $shortlink = staipa_vis_yourls_shortlink($post_id, $api_url, $api_token, (int) $atts['cache_duration']);
        if ($shortlink === '') {
            // YOURLS non disponibile: il link breve di WordPress funziona comunque.
            $shortlink = (string) wp_get_shortlink($post_id);
        }
    } else {
        // Home, categorie, tag, ricerche: lo shortlink della home.
        $shortlink = staipa_vis_yourls_home_shortlink($api_url, $api_token);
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
        $html = staipa_vis_yourls_box_css() . '<span class="staipa-yl-box">' . $html . '</span>';
    }
    return $html;
}

function staipa_vis_yourls_box_css() {
    static $done = false;
    if ($done) { return ''; }
    $done = true;
    return '<style>.staipa-yl-box{display:inline-flex;align-items:stretch;max-width:100%;border:1.5px solid var(--sv-bordo);border-radius:10px;overflow:hidden;background:#fff;vertical-align:middle}.staipa-yl-box a{padding:.45em .8em;color:var(--sv-pieno)!important;font-weight:600;text-decoration:none;align-self:center;word-break:break-all}.staipa-yl-box .staipa-yl-copy{margin:0;padding:.45em 1em;font:inherit;font-size:1em;font-weight:600;line-height:inherit;color:#fff;background:var(--sv-pieno);border:0;border-radius:0;cursor:pointer}.staipa-yl-box .staipa-yl-copy:hover,.staipa-yl-box .staipa-yl-copy:focus-visible{background:var(--sv-scuro);color:#fff!important}</style>';
}
