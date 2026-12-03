<?php
/**
 * Modulo "Sottotitolo casuale" (era il plugin Staipa Random Tagline 1.1).
 * Stessa opzione (staipa_random_tagline_options).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Staipa_Vis_Sottotitolo {

    const OPTION = 'staipa_random_tagline_options';
    const GROUP  = 'staipa_random_tagline_group';

    public static function defaults() {
        return array(
            'search_text' => '',
            'taglines'    => '',
            'mode'        => 'daily',
            'match_mode'  => 'contains',
            'selector'    => 'h6.wp-block-heading',
        );
    }

    public static function opzioni() {
        $o = get_option(self::OPTION, array());
        return wp_parse_args(is_array($o) ? $o : array(), self::defaults());
    }

    public static function avvia() {
        add_action('wp_enqueue_scripts', array(__CLASS__, 'script'));
    }

    public static function registra() {
        register_setting(self::GROUP, self::OPTION, array('sanitize_callback' => array(__CLASS__, 'pulisci')));
    }

    public static function pulisci($in) {
        $in = is_array($in) ? $in : array();
        $d  = self::defaults();
        return array(
            'search_text' => sanitize_text_field($in['search_text'] ?? ''),
            'taglines'    => sanitize_textarea_field($in['taglines'] ?? ''),
            'mode'        => in_array($in['mode'] ?? '', array('daily', 'session', 'always', 'slide'), true) ? $in['mode'] : $d['mode'],
            'match_mode'  => in_array($in['match_mode'] ?? '', array('contains', 'exact'), true) ? $in['match_mode'] : $d['match_mode'],
            'selector'    => trim(preg_replace('/[^A-Za-z0-9_.#\-\s,>:\[\]="]/', '', (string) ($in['selector'] ?? ''))) ?: $d['selector'],
        );
    }

    public static function script() {
        if (is_admin()) return;

        $opt = self::opzioni();
        $taglines = array_values(array_filter(array_map('trim', explode("\n", $opt['taglines']))));
        if (!$taglines || '' === trim($opt['search_text'])) return;

        $config = [
            'searchText' => $opt['search_text'],
            'taglines'   => $taglines,
            'mode'       => $opt['mode'],
            'matchMode'  => $opt['match_mode'],
            'selector'   => $opt['selector'],
        ];

        wp_register_script('staipa-random-tagline','',[],null,true);
        wp_enqueue_script('staipa-random-tagline');

    $js = 'window.STAIPA = '.wp_json_encode($config).';

(function(){

function norm(t){return (t||"").replace(/\\s+/g," ").trim();}

function pick(arr){
  return arr[Math.floor(Math.random()*arr.length)];
}

let last="";

function pickDifferent(arr){
  if(arr.length===1) return arr[0];
  let n;
  do{ n = pick(arr); } while(n===last);
  last = n;
  return n;
}

function findTarget(){
  const nodes = document.querySelectorAll(STAIPA.selector||"h6.wp-block-heading");
  const search = norm(STAIPA.searchText);

  for(let el of nodes){
    let t = norm(el.textContent);

    if(STAIPA.matchMode==="exact" && t===search) return el;
    if(STAIPA.matchMode==="contains" && t.includes(search)) return el;
  }
  return null;
}

function apply(el, forceRandom=false){
  if(!el) return;
  // È un sottotitolo, non un titolo di sezione: lo togliamo dalla gerarchia dei titoli (accessibilità).
  el.setAttribute("role","none");

  if(STAIPA.mode==="slide" || forceRandom){
    el.textContent = pickDifferent(STAIPA.taglines);
    return;
  }

  if(STAIPA.mode==="always"){
    el.textContent = pick(STAIPA.taglines);
    return;
  }

  if(STAIPA.mode==="daily"){
    let k="staipa_daily_"+new Date().toISOString().slice(0,10);
    let v=localStorage.getItem(k);
    if(!v){
      v=pick(STAIPA.taglines);
      localStorage.setItem(k,v);
    }
    el.textContent=v;
    return;
  }

  if(STAIPA.mode==="session"){
    let k="staipa_session";
    let v=sessionStorage.getItem(k);
    if(!v){
      v=pick(STAIPA.taglines);
      sessionStorage.setItem(k,v);
    }
    el.textContent=v;
    return;
  }
}

function init(){

  const target = findTarget();
  if(!target) return;

  apply(target);

  if(STAIPA.mode==="slide"){

    const slide = target.closest(".swiper-slide");
    if(!slide) return;

    const observer = new MutationObserver(function(muts){
      muts.forEach(function(m){
        if(m.attributeName==="class"){
          if(slide.classList.contains("swiper-slide-active")){
            apply(target,true);
          }
        }
      });
    });

    observer.observe(slide,{attributes:true});

  }

}

if(document.readyState==="loading"){
  document.addEventListener("DOMContentLoaded",init);
}else{
  init();
}

})();';

        wp_add_inline_script('staipa-random-tagline',$js);
    }

    public static function impostazioni() {
        $opt  = self::opzioni();
        $name = esc_attr(self::OPTION);
        ?>
        <h2>Sottotitolo casuale</h2>
        <form method="post" action="options.php">
            <?php settings_fields(self::GROUP); ?>
            <table class="form-table" role="presentation">
                <tr>
                    <th scope="row"><label for="sst-sel">Dove cercarlo</label></th>
                    <td><input id="sst-sel" type="text" class="regular-text code" name="<?php echo $name; ?>[selector]" value="<?php echo esc_attr($opt['selector']); ?>">
                    <p class="description">Selettore CSS degli elementi tra cui cercare il sottotitolo. Predefinito: <code>h6.wp-block-heading</code> (titoli H6 dei blocchi).</p></td>
                </tr>
                <tr>
                    <th scope="row"><label for="sst-txt">Testo da cercare</label></th>
                    <td><input id="sst-txt" type="text" class="large-text" name="<?php echo $name; ?>[search_text]" value="<?php echo esc_attr($opt['search_text']); ?>">
                    <p class="description">Il sottotitolo attuale, o una sua parte: serve a trovare l'elemento da sostituire.</p></td>
                </tr>
                <tr>
                    <th scope="row"><label for="sst-match">Tipo ricerca</label></th>
                    <td><select id="sst-match" name="<?php echo $name; ?>[match_mode]">
                        <option value="contains" <?php selected($opt['match_mode'],'contains'); ?>>Contiene</option>
                        <option value="exact" <?php selected($opt['match_mode'],'exact'); ?>>Esatto</option>
                    </select></td>
                </tr>
                <tr>
                    <th scope="row"><label for="sst-list">Sottotitoli</label></th>
                    <td><textarea id="sst-list" name="<?php echo $name; ?>[taglines]" rows="10" class="large-text"><?php echo esc_textarea($opt['taglines']); ?></textarea>
                    <p class="description">Uno per riga.</p></td>
                </tr>
                <tr>
                    <th scope="row"><label for="sst-mode">Quando cambia</label></th>
                    <td><select id="sst-mode" name="<?php echo $name; ?>[mode]">
                        <option value="daily" <?php selected($opt['mode'],'daily'); ?>>Una volta al giorno</option>
                        <option value="session" <?php selected($opt['mode'],'session'); ?>>A ogni visita (sessione)</option>
                        <option value="always" <?php selected($opt['mode'],'always'); ?>>A ogni pagina</option>
                        <option value="slide" <?php selected($opt['mode'],'slide'); ?>>Ogni volta che compare nello slider</option>
                    </select></td>
                </tr>
            </table>
            <?php submit_button('Salva'); ?>
        </form>
        <?php
    }

    public static function guida() {
        return '<ul style="list-style:disc;padding-left:20px;max-width:900px">'
            . '<li>Il sottotitolo viene cambiato nel browser del visitatore: la pagina in cache resta la stessa e i motori di ricerca vedono il sottotitolo originale.</li>'
            . '<li>Il plugin cerca, tra gli elementi indicati in "Dove cercarlo", quello che contiene (o è uguale a) "Testo da cercare" e ne sostituisce il testo con una frase presa a caso dall&#039;elenco.</li>'
            . '<li>"Ogni volta che compare nello slider" funziona se il sottotitolo sta in uno slider Swiper: cambia frase ogni volta che la sua slide torna visibile.</li>'
            . '<li>Se il testo da cercare o l&#039;elenco sono vuoti, il modulo non fa nulla.</li>'
            . '</ul>';
    }
}
