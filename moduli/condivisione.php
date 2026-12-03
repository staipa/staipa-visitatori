<?php
/**
 * Modulo "Pulsanti di condivisione" (era il plugin Staipa Share Buttons 1.1).
 * Stessa opzione (staipa_share_buttons) e stesso shortcode [staipa_share].
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Staipa_Vis_Condivisione {

    const OPTION = 'staipa_share_buttons';
    const GROUP  = 'staipa_share_buttons';

    /** Servizi disponibili: chiave => [etichetta, modello di URL]. */
    private static function icon($key) {
        $p = array(
            'whatsapp' => 'M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413Z',
            'telegram' => 'M11.944 0A12 12 0 0 0 0 12a12 12 0 0 0 12 12 12 12 0 0 0 12-12A12 12 0 0 0 12 0a12 12 0 0 0-.056 0zm4.962 7.224c.1-.002.321.023.465.14a.506.506 0 0 1 .171.325c.016.093.036.306.02.472-.18 1.898-.962 6.502-1.36 8.627-.168.9-.499 1.201-.82 1.23-.696.065-1.225-.46-1.9-.902-1.056-.693-1.653-1.124-2.678-1.8-1.185-.78-.417-1.21.258-1.91.177-.184 3.247-2.977 3.307-3.23.007-.032.014-.15-.056-.212s-.174-.041-.249-.024c-.106.024-1.793 1.14-5.061 3.345-.48.33-.913.49-1.302.48-.428-.008-1.252-.241-1.865-.44-.752-.245-1.349-.374-1.297-.789.027-.216.325-.437.893-.663 3.498-1.524 5.830-2.529 6.998-3.014 3.332-1.386 4.025-1.627 4.476-1.635z',
            'facebook' => 'M9.101 23.691v-7.98H6.627v-3.667h2.474v-1.58c0-4.085 1.848-5.978 5.858-5.978.401 0 .955.042 1.468.103a8.68 8.68 0 0 1 1.141.195v3.325a8.623 8.623 0 0 0-.653-.036 26.805 26.805 0 0 0-.733-.009c-.707 0-1.259.096-1.675.309a1.686 1.686 0 0 0-.679.622c-.258.42-.374.995-.374 1.752v1.297h3.919l-.386 2.103-.287 1.564h-3.246v8.245C19.396 23.238 24 18.179 24 12.044c0-6.627-5.373-12-12-12s-12 5.373-12 12c0 5.628 3.874 10.350 9.101 11.647Z',
            'linkedin' => 'M20.447 20.452h-3.554v-5.569c0-1.328-.027-3.037-1.852-3.037-1.853 0-2.136 1.445-2.136 2.939v5.667H9.351V9h3.414v1.561h.046c.477-.9 1.637-1.85 3.37-1.85 3.601 0 4.267 2.37 4.267 5.455v6.286zM5.337 7.433c-1.144 0-2.063-.926-2.063-2.065 0-1.138.92-2.063 2.063-2.063 1.14 0 2.064.925 2.064 2.063 0 1.139-.925 2.065-2.064 2.065zm1.782 13.019H3.555V9h3.564v11.452zM22.225 0H1.771C.792 0 0 .774 0 1.729v20.542C0 23.227.792 24 1.771 24h20.451C23.2 24 24 23.227 24 22.271V1.729C24 .774 23.2 0 22.222 0h.003z',
            'bluesky' => 'M12 10.8c-1.087-2.114-4.046-6.053-6.798-7.995C2.566.944 1.561 1.266.902 1.565.139 1.908 0 3.080 0 3.768c0 .69.378 5.65.624 6.479.815 2.736 3.713 3.66 6.383 3.364.136-.02.275-.039.415-.056-.138.022-.276.04-.415.056-3.912.58-7.387 2.005-2.830 7.078 5.013 5.190 6.870-1.113 7.823-4.308.953 3.195 2.050 9.271 7.733 4.308 4.267-4.308 1.172-6.498-2.740-7.078a8.741 8.741 0 0 1-.415-.056c.14.017.279.036.415.056 2.67.297 5.568-.628 6.383-3.364.246-.828.624-5.790.624-6.478 0-.69-.139-1.861-.902-2.206-.659-.298-1.664-.62-4.3 1.24C16.046 4.748 13.087 8.687 12 10.8Z',
            'x' => 'M18.901 1.153h3.68l-8.04 9.19L24 22.846h-7.406l-5.8-7.584-6.638 7.584H.474l8.6-9.83L0 1.154h7.594l5.243 6.932ZM17.61 20.644h2.039L6.486 3.24H4.298Z',
            'mastodon' => 'M23.268 5.313c-.35-2.578-2.617-4.61-5.304-5.004C17.51.242 15.792 0 11.813 0h-.03c-3.98 0-4.835.242-5.288.309C3.882.692 1.496 2.518.917 5.127.64 6.412.61 7.837.661 9.143c.074 1.874.088 3.745.26 5.611.118 1.24.325 2.47.62 3.68.55 2.237 2.777 4.098 4.96 4.857 2.336.792 4.849.923 7.256.38.265-.061.527-.132.786-.213.585-.184 1.27-.39 1.774-.753a.057.057 0 0 0 .023-.043v-1.809a.052.052 0 0 0-.02-.041.053.053 0 0 0-.046-.01 20.282 20.282 0 0 1-4.709.545c-2.73 0-3.463-1.284-3.674-1.818a5.593 5.593 0 0 1-.319-1.433.053.053 0 0 1 .066-.054c1.517.363 3.072.546 4.632.546.376 0 .75 0 1.125-.01 1.57-.044 3.224-.124 4.768-.422.038-.008.077-.015.11-.024 2.435-.464 4.753-1.920 4.989-5.604.008-.145.03-1.52.03-1.67.002-.512.167-3.630-.024-5.545zm-3.748 9.195h-2.561V8.29c0-1.309-.55-1.976-1.67-1.976-1.23 0-1.846.79-1.846 2.35v3.403h-2.546V8.663c0-1.56-.617-2.350-1.848-2.350-1.112 0-1.668.668-1.67 1.977v6.218H4.822V8.102c0-1.310.337-2.350 1.011-3.120.696-.77 1.608-1.164 2.740-1.164 1.311 0 2.302.5 2.962 1.498l.638 1.060.638-1.060c.66-.999 1.65-1.498 2.960-1.498 1.130 0 2.043.395 2.740 1.164.675.77 1.012 1.810 1.012 3.120z',
            'threads' => 'M12.186 24h-.007c-3.581-.024-6.334-1.205-8.184-3.509C2.350 18.440 1.500 15.586 1.472 12.010v-.017c.030-3.579.879-6.430 2.525-8.482C5.845 1.205 8.600.024 12.180 0h.014c2.746.020 5.043.725 6.826 2.098 1.677 1.290 2.858 3.130 3.509 5.467l-2.040.569c-1.104-3.960-3.898-5.984-8.304-6.015-2.910.022-5.110.936-6.540 2.717C4.307 6.504 3.616 8.914 3.589 12c.027 3.086.718 5.496 2.057 7.164 1.430 1.783 3.631 2.698 6.540 2.717 2.623-.020 4.358-.631 5.800-2.045 1.647-1.613 1.618-3.593 1.090-4.798-.310-.710-.873-1.300-1.634-1.750-.192 1.352-.622 2.446-1.284 3.272-.886 1.102-2.140 1.704-3.730 1.790-1.202.065-2.361-.218-3.259-.801-1.063-.689-1.685-1.740-1.752-2.964-.065-1.190.408-2.285 1.330-3.082.880-.760 2.119-1.207 3.583-1.291a13.853 13.853 0 0 1 3.020.142c-.126-.742-.375-1.332-.750-1.757-.513-.586-1.308-.883-2.359-.890h-.029c-.844 0-1.992.232-2.721 1.320L7.734 7.847c.980-1.454 2.568-2.256 4.478-2.256h.044c3.194.020 5.097 1.975 5.287 5.388.108.046.216.094.321.142 1.490.700 2.580 1.761 3.154 3.070.797 1.820.871 4.790-1.548 7.158-1.850 1.810-4.094 2.628-7.277 2.650Zm1.003-11.690c-.242 0-.487.007-.739.021-1.836.103-2.980.946-2.916 2.143.067 1.256 1.452 1.839 2.784 1.767 1.224-.065 2.818-.543 3.086-3.710a10.500 10.500 0 0 0-2.215-.221z',
            'reddit' => 'M12 0C5.373 0 0 5.373 0 12c0 3.314 1.343 6.314 3.515 8.485l-2.286 2.286C.775 23.225 1.097 24 1.738 24H12c6.627 0 12-5.373 12-12S18.627 0 12 0Zm4.388 3.199c1.104 0 1.999.895 1.999 1.999 0 1.105-.895 2-1.999 2-.946 0-1.739-.657-1.947-1.539v.002c-1.147.162-2.032 1.150-2.032 2.341v.007c1.776.067 3.400.567 4.686 1.363.473-.363 1.064-.580 1.707-.580 1.547 0 2.802 1.254 2.802 2.802 0 1.117-.655 2.081-1.601 2.531-.088 3.256-3.637 5.876-7.997 5.876-4.361 0-7.905-2.617-7.998-5.870-.954-.447-1.614-1.415-1.614-2.538 0-1.548 1.255-2.802 2.803-2.802.645 0 1.239.218 1.712.585 1.275-.790 2.881-1.291 4.640-1.365v-.010c0-1.663 1.263-3.034 2.880-3.207.188-.911.993-1.595 1.959-1.595Zm-8.085 8.376c-.784 0-1.459.780-1.506 1.797-.047 1.016.640 1.429 1.426 1.429.786 0 1.371-.369 1.418-1.385.047-1.017-.553-1.841-1.338-1.841Zm7.406 0c-.786 0-1.385.824-1.338 1.841.047 1.017.634 1.385 1.418 1.385.785 0 1.473-.413 1.426-1.429-.046-1.017-.721-1.797-1.506-1.797Zm-3.703 4.013c-.974 0-1.907.048-2.770.135-.147.015-.241.168-.183.305.483 1.154 1.622 1.964 2.953 1.964 1.330 0 2.470-.810 2.953-1.964.057-.137-.037-.290-.184-.305-.863-.087-1.795-.135-2.769-.135Z',
            'tumblr' => 'M14.563 24c-5.093 0-7.031-3.756-7.031-6.411V9.747H5.116V6.648c3.630-1.313 4.512-4.596 4.710-6.469C9.840.051 9.941 0 9.999 0h3.517v6.114h4.801v3.633h-4.820v7.470c.016 1.001.375 2.371 2.207 2.371h.090c.631-.020 1.486-.205 1.936-.419l1.156 3.425c-.436.636-2.400 1.374-4.156 1.404h-.178l.011.002z',
            'pinterest' => 'M12.017 0C5.396 0 .029 5.367.029 11.987c0 5.079 3.158 9.417 7.618 11.162-.105-.949-.199-2.403.041-3.439.219-.937 1.406-5.957 1.406-5.957s-.359-.720-.359-1.781c0-1.663.967-2.911 2.168-2.911 1.024 0 1.518.769 1.518 1.688 0 1.029-.653 2.567-.992 3.992-.285 1.193.600 2.165 1.775 2.165 2.128 0 3.768-2.245 3.768-5.487 0-2.861-2.063-4.869-5.008-4.869-3.410 0-5.409 2.562-5.409 5.199 0 1.033.394 2.143.889 2.741.099.120.112.225.085.345-.090.375-.293 1.199-.334 1.363-.053.225-.172.271-.401.165-1.495-.690-2.433-2.878-2.433-4.646 0-3.776 2.748-7.252 7.920-7.252 4.158 0 7.392 2.967 7.392 6.923 0 4.135-2.607 7.462-6.233 7.462-1.214 0-2.354-.629-2.758-1.379l-.749 2.848c-.269 1.045-1.004 2.352-1.498 3.146 1.123.345 2.306.535 3.550.535 6.607 0 11.985-5.365 11.985-11.987C23.970 5.390 18.592.026 11.985.026L12.017 0z',
            'email' => 'M20 4H4c-1.1 0-1.99.9-1.99 2L2 18c0 1.1.9 2 2 2h16c1.1 0 2-.9 2-2V6c0-1.1-.9-2-2-2zm0 4l-8 5-8-5V6l8 5 8-5v2z',
            'print' => 'M6 2h12v5H6zM4 8h16a2 2 0 0 1 2 2v7h-4v5H6v-5H2v-7a2 2 0 0 1 2-2zm4 9v3h8v-3zm10-6a1 1 0 1 0 0 2 1 1 0 0 0 0-2z',
            'more' => 'M5 10a2 2 0 1 0 0 4 2 2 0 0 0 0-4zm7 0a2 2 0 1 0 0 4 2 2 0 0 0 0-4zm7 0a2 2 0 1 0 0 4 2 2 0 0 0 0-4z'
        );
        if (!isset($p[$key])) { return ''; }
        return '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="' . $p[$key] . '"/></svg>';
    }

    private static function services() {
        return [
            'facebook'  => ['Facebook',  'https://www.facebook.com/sharer/sharer.php?u={url}'],
            'x'         => ['X',         'https://x.com/intent/post?url={url}&text={title}'],
            'linkedin'  => ['LinkedIn',  'https://www.linkedin.com/sharing/share-offsite/?url={url}'],
            'whatsapp'  => ['WhatsApp',  'https://api.whatsapp.com/send?text={title}%20{url}'],
            'telegram'  => ['Telegram',  'https://t.me/share/url?url={url}&text={title}'],
            'mastodon'  => ['Mastodon',  'https://toot.kytta.dev/?text={title}%20{url}'],
            'bluesky'   => ['Bluesky',   'https://bsky.app/intent/compose?text={title}%20{url}'],
            'threads'   => ['Threads',   'https://www.threads.net/intent/post?text={title}%20{url}'],
            'reddit'    => ['Reddit',    'https://www.reddit.com/submit?url={url}&title={title}'],
            'tumblr'    => ['Tumblr',    'https://www.tumblr.com/widgets/share/tool?canonicalUrl={url}&title={title}'],
            'pinterest' => ['Pinterest', 'https://pinterest.com/pin/create/button/?url={url}&media={image}&description={title}'],
            'email'     => ['Email',     'mailto:?subject={title}&body={url}'],
            'print'     => ['Stampa',    ''],
        ];
    }

    private static function defaults() {
        return [
            'enabled'    => 0,
            'title'      => 'Condividi:',
            'services'   => ['mastodon', 'whatsapp', 'telegram', 'linkedin', 'facebook', 'tumblr', 'print', 'email', 'x', 'reddit', 'pinterest'],
            'post_types' => ['post'],
        ];
    }

    private static function settings() {
        $saved = get_option(self::OPTION, []);
        return wp_parse_args(is_array($saved) ? $saved : [], self::defaults());
    }

    public static function avvia() {
        add_filter('the_content', [__CLASS__, 'append_buttons'], 30);
        add_action('wp_enqueue_scripts', [__CLASS__, 'styles']);
        add_shortcode('staipa_share', [__CLASS__, 'render']);
    }

    public static function registra() {
        register_setting(self::GROUP, self::OPTION, [
            'type'              => 'array',
            'sanitize_callback' => [__CLASS__, 'sanitize'],
            'default'           => self::defaults(),
        ]);
    }

    public static function append_buttons($content) {
        $s = self::settings();
        if (empty($s['enabled']) || is_admin() || is_feed()) {
            return $content;
        }
        if (!is_singular($s['post_types']) || !in_the_loop() || !is_main_query()) {
            return $content;
        }
        // Solo nel contenuto principale della pagina: non dentro elenchi di altri
        // contenuti (eventi, pagine figlie...) che passano dallo stesso filtro.
        if ((int) get_the_ID() !== (int) get_queried_object_id()) {
            return $content;
        }
        return $content . self::render();
    }

    public static function render() {
        $post = get_post();
        if (!$post) {
            return '';
        }
        $s     = self::settings();
        $all   = self::services();
        $url   = rawurlencode(get_permalink($post));
        $title = rawurlencode(wp_strip_all_tags(get_the_title($post)));
        $image = rawurlencode((string) get_the_post_thumbnail_url($post, 'large'));

        $items = '';
        // Pulsanti sempre visibili; gli altri stanno dietro "Altri".
        $primary   = array('whatsapp', 'telegram', 'facebook', 'linkedin', 'email', 'bluesky');
        $has_extra = false;
        foreach ($s['services'] as $key) {
            if (!isset($all[$key])) {
                continue;
            }
            [$label, $pattern] = $all[$key];
            $is_extra = !in_array($key, $primary, true);
            if ($is_extra) {
                $has_extra = true;
            }

            if ($key === 'print') {
                $items .= ($is_extra ? '<li class="ssb-extra">' : '<li>') . sprintf(
                    '<button type="button" class="ssb-btn ssb-print" onclick="window.print()">%s</button></li>',
                    self::icon('print') . '<span>' . esc_html($label) . '</span>'
                );
                continue;
            }

            $href   = str_replace(['{url}', '{title}', '{image}'], [$url, $title, $image], $pattern);
            $target = ($key === 'email') ? '' : ' target="_blank" rel="noopener nofollow"';
            $items .= ($is_extra ? '<li class="ssb-extra">' : '<li>') . sprintf(
                '<a class="ssb-btn ssb-%1$s%6$s" href="%2$s"%3$s aria-label="%4$s">%5$s</a></li>',
                esc_attr($key),
                esc_url($href, ['https', 'mailto']),
                $target,
                esc_attr($key === 'email' ? 'Invia per email' : sprintf('Condividi su %s', $label)),
                self::icon($key) . '<span>' . esc_html($label) . '</span>',
                in_array($key, array('whatsapp', 'telegram'), true) ? ' ssb-main' : ''
            );
        }

        if ($has_extra) {
            $items .= '<li class="ssb-more-li"><button type="button" class="ssb-btn ssb-more" aria-expanded="false" onclick="var w=this.closest(\'.staipa-share\');var o=w.classList.toggle(\'ssb-open\');this.setAttribute(\'aria-expanded\',o?\'true\':\'false\');this.querySelector(\'span\').textContent=o?\'Meno\':\'Altri\';">' . self::icon('more') . '<span>Altri</span></button></li>';
        }

        if ($items === '') {
            return '';
        }

        $heading = $s['title'] !== '' ? '<p class="ssb-title">' . esc_html($s['title']) . '</p>' : '';
        // Link breve dal modulo Shortlink YOURLS: riusa quello salvato nell'articolo.
        $short = '';
        // Modulo Shortlink YOURLS acceso (o, in alternativa, il vecchio plugin).
        $fn_cfg = function_exists('staipa_vis_yourls_settings') ? 'staipa_vis_yourls_settings' : (function_exists('staipa_yourls_settings') ? 'staipa_yourls_settings' : '');
        $fn_sl  = function_exists('staipa_vis_yourls_shortlink') ? 'staipa_vis_yourls_shortlink' : (function_exists('staipa_get_yourls_shortlink') ? 'staipa_get_yourls_shortlink' : '');
        if ($post->post_status === 'publish' && $fn_cfg && $fn_sl) {
            $cfg = $fn_cfg();
            $sl  = $fn_sl($post->ID, $cfg['api_url'], $cfg['api_token'], $cfg['cache_duration']);
            if ($sl !== '') {
                $short = '<p class="ssb-short"><span class="ssb-sl-lab">Link breve</span><a href="' . esc_url($sl) . '">' . esc_html(preg_replace('#^https?://#', '', $sl)) . '</a>'
                    . '<button type="button" class="ssb-copy" data-link="' . esc_attr($sl) . '" onclick="var b=this;if(navigator.clipboard){navigator.clipboard.writeText(b.dataset.link).then(function(){b.textContent=\'Copiato\';setTimeout(function(){b.textContent=\'Copia\';},2000);});}">Copia</button></p>';
            }
        }

        return '<div class="staipa-share">' . $heading . '<ul class="ssb-list">' . $items . '</ul>' . $short . '</div>';
    }

    public static function styles() {
        $s = self::settings();
        if (empty($s['enabled']) || !is_singular($s['post_types'])) {
            return;
        }
        wp_register_style('staipa-share-buttons', false, [], '1.0');
        wp_enqueue_style('staipa-share-buttons');
        wp_add_inline_style('staipa-share-buttons', '
.staipa-share{margin:2em 0 1em}
.staipa-share .ssb-title{font-weight:600;margin:0 0 .6em}
.staipa-share .ssb-list{list-style:none;margin:0;padding:0;display:flex;flex-wrap:wrap;gap:.45em}
.staipa-share .ssb-list li{margin:0;padding:0}
.staipa-share .ssb-extra{display:none}.staipa-share.ssb-open .ssb-extra{display:block}
.staipa-share .ssb-btn{display:inline-flex;align-items:center;gap:.45em;padding:.5em .9em;border:0;border-radius:8px;font-size:.88em;font-weight:600;line-height:1.2;text-decoration:none!important;background:var(--sv-chiaro);color:var(--sv-scuro)!important;cursor:pointer;font-family:inherit;transition:background-color .15s,color .15s}
.staipa-share .ssb-btn svg{width:1.15em;height:1.15em;fill:currentColor;flex:none}
.staipa-share .ssb-main{background:var(--sv-pieno);color:#fff!important}
.staipa-share .ssb-btn:hover,.staipa-share .ssb-btn:focus-visible{background:var(--sv-pieno);color:#fff!important}
.staipa-share .ssb-main:hover,.staipa-share .ssb-main:focus-visible{background:var(--sv-scuro)}
.staipa-share .ssb-short{display:inline-flex;align-items:stretch;flex-wrap:wrap;max-width:100%;margin:.9em 0 1.4em;border:1.5px solid var(--sv-bordo);border-radius:10px;overflow:hidden;font-size:.9em;background:#fff}
.staipa-share .ssb-sl-lab{padding:.5em .8em;color:#666;background:#fafafa;border-right:1px solid var(--sv-bordo)}
.staipa-share .ssb-short a{padding:.5em .8em;color:var(--sv-pieno);font-weight:600;word-break:break-all;align-self:center;text-decoration:none}
.staipa-share .ssb-copy{padding:.5em 1em;font:inherit;font-weight:600;color:#fff;background:var(--sv-pieno);border:0;border-radius:0;cursor:pointer}
.staipa-share .ssb-copy:hover{background:var(--sv-scuro)}
@media print{.staipa-share{display:none}}
');
    }

    public static function sanitize($input) {
        $input    = is_array($input) ? $input : [];
        $services = array_keys(self::services());
        $types    = get_post_types(['public' => true]);

        // L'ordine dei servizi segue il campo "ordine", poi la selezione.
        $chosen = array_values(array_intersect((array) ($input['services'] ?? []), $services));
        $order  = array_filter(array_map('sanitize_key', explode(',', (string) ($input['order'] ?? ''))));
        $sorted = array_values(array_unique(array_merge(array_intersect($order, $chosen), $chosen)));

        return [
            'enabled'    => empty($input['enabled']) ? 0 : 1,
            'title'      => sanitize_text_field($input['title'] ?? ''),
            'services'   => $sorted,
            'post_types' => array_values(array_intersect((array) ($input['post_types'] ?? []), $types)),
        ];
    }

    public static function impostazioni() {
        $s    = self::settings();
        $name = esc_attr(self::OPTION);
        ?>
        <div class="wrap">
            <h2>Pulsanti di condivisione</h2>
            <form method="post" action="options.php">
                <?php settings_fields(self::GROUP); ?>
                <table class="form-table" role="presentation">
                    <tr>
                        <th scope="row">Attiva</th>
                        <td><label><input type="checkbox" name="<?php echo $name; ?>[enabled]" value="1" <?php checked($s['enabled'], 1); ?>> Mostra i pulsanti in fondo ai contenuti</label></td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="ssb-title">Titolo</label></th>
                        <td><input id="ssb-title" type="text" class="regular-text" name="<?php echo $name; ?>[title]" value="<?php echo esc_attr($s['title']); ?>"></td>
                    </tr>
                    <tr>
                        <th scope="row">Servizi</th>
                        <td>
                            <?php foreach (self::services() as $key => $def): ?>
                                <label style="display:inline-block;min-width:9em"><input type="checkbox" name="<?php echo $name; ?>[services][]" value="<?php echo esc_attr($key); ?>" <?php checked(in_array($key, $s['services'], true)); ?>> <?php echo esc_html($def[0]); ?></label>
                            <?php endforeach; ?>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="ssb-order">Ordine</label></th>
                        <td>
                            <input id="ssb-order" type="text" class="large-text" name="<?php echo $name; ?>[order]" value="<?php echo esc_attr(implode(',', $s['services'])); ?>">
                            <p class="description">Chiavi separate da virgola, nell'ordine in cui vuoi i pulsanti.</p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">Dove</th>
                        <td>
                            <?php foreach (get_post_types(['public' => true], 'objects') as $type): if ($type->name === 'attachment') continue; ?>
                                <label style="display:inline-block;min-width:9em"><input type="checkbox" name="<?php echo $name; ?>[post_types][]" value="<?php echo esc_attr($type->name); ?>" <?php checked(in_array($type->name, $s['post_types'], true)); ?>> <?php echo esc_html($type->labels->name); ?></label>
                            <?php endforeach; ?>
                        </td>
                    </tr>
                </table>
                <?php submit_button(); ?>
            </form>
        </div>
        <?php
    }

    public static function guida() {
        return '<ul style="list-style:disc;padding-left:20px;max-width:900px">'
            . '<li>Con "Mostra i pulsanti in fondo ai contenuti" i pulsanti compaiono da soli sotto i contenuti dei tipi scelti in "Dove".</li>'
            . '<li>Per metterli in un punto preciso usa lo shortcode <code>[staipa_share]</code>.</li>'
            . '<li>WhatsApp, Telegram, Facebook, LinkedIn, Email e Bluesky sono sempre visibili; gli altri servizi scelti stanno dietro il pulsante "Altri".</li>'
            . '<li>Se è acceso anche il modulo Shortlink YOURLS, sotto i pulsanti compare il link breve con il pulsante Copia.</li>'
            . '<li>Nessuno script esterno: i pulsanti sono semplici link, quindi non tracciano i visitatori.</li>'
            . '<li>Se usi anche Jetpack, spegni la sua condivisione per non avere due file di pulsanti.</li>'
            . '</ul>';
    }
}
