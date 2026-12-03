<?php
/**
 * Modulo "Striscia Pride" (era il plugin Staipa LGBTQ+ Banner 3.3).
 * Stesse opzioni (staipa_lgbtq_banner_start_date / _end_date) e stesso
 * shortcode [staipa_lgbtq_banner].
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Staipa_Vis_Pride {

	const GROUP = 'staipa_lgbtq_banner_settings';

	public static function avvia() {
		add_shortcode( 'staipa_lgbtq_banner', array( __CLASS__, 'shortcode' ) );
	}

	public static function registra() {
		register_setting( self::GROUP, 'staipa_lgbtq_banner_start_date', array( 'sanitize_callback' => array( __CLASS__, 'pulisci_data' ) ) );
		register_setting( self::GROUP, 'staipa_lgbtq_banner_end_date', array( 'sanitize_callback' => array( __CLASS__, 'pulisci_data' ) ) );
	}

	/** Accetta solo date nel formato MM-GG (es. 06-01); altrimenti campo vuoto e vale il predefinito. */
	public static function pulisci_data( $value ) {
		$value = trim( (string) $value );
		if ( ! preg_match( '/^(\d{2})-(\d{2})$/', $value, $m ) || ! checkdate( (int) $m[1], (int) $m[2], 2024 ) ) {
			return '';
		}
		return $value;
	}

	/** True se oggi (fuso del sito) cade nel periodo impostato, anche a cavallo di Capodanno. */
	public static function nel_periodo() {
		$inizio = get_option( 'staipa_lgbtq_banner_start_date', '' );
		$fine   = get_option( 'staipa_lgbtq_banner_end_date', '' );
		$inizio = $inizio ? $inizio : '06-01';
		$fine   = $fine ? $fine : '06-30';
		$oggi   = current_time( 'm-d' );
		return ( $inizio <= $fine )
			? ( $oggi >= $inizio && $oggi <= $fine )
			: ( $oggi >= $inizio || $oggi <= $fine );
	}

	public static function shortcode( $atts ) {
		$atts = shortcode_atts( array( 'height' => '100px' ), $atts, 'staipa_lgbtq_banner' );
		if ( ! self::nel_periodo() ) {
			return '';
		}

		$h_val = (int) filter_var( $atts['height'], FILTER_SANITIZE_NUMBER_INT );
		if ( $h_val < 10 ) {
			$h_val = 100;
		}
		$h_css = esc_attr( $atts['height'] );
		$half  = (int) round( $h_val / 2 );

		// Chevron della Progress Pride: triangoli concentrici, dal più esterno (nero) al più interno (bianco).
		$step   = max( 1, (int) round( $h_val * 0.10 ) );
		$colors = array( '#000000', '#9D5521', '#55CDFC', '#F5A9B8', '#FFFFFF' );

		$o  = '<div style="position:relative;width:100%;height:' . $h_css . ';overflow:hidden;" role="img" aria-label="Bandiera Progress Pride">';
		$o .= '<div style="position:absolute;top:0;left:0;right:0;bottom:0;display:flex;flex-direction:column;">'
			. '<div style="flex:1;background:#FF0000;"></div>'
			. '<div style="flex:1;background:#FF8D00;"></div>'
			. '<div style="flex:1;background:#FFEE00;"></div>'
			. '<div style="flex:1;background:#028121;"></div>'
			. '<div style="flex:1;background:#004CFF;"></div>'
			. '<div style="flex:1;background:#770088;"></div>'
			. '</div>';
		foreach ( $colors as $i => $color ) {
			$tri_half = $half - ( $i * $step );
			$tri_tip  = $h_val - ( $i * $step * 2 );
			$top      = $i * $step;
			if ( $tri_half <= 0 || $tri_tip <= 0 ) {
				continue;
			}
			$o .= '<div style="position:absolute;top:' . $top . 'px;left:0;width:0;height:0;'
				. 'border-top:' . $tri_half . 'px solid transparent;'
				. 'border-bottom:' . $tri_half . 'px solid transparent;'
				. 'border-left:' . $tri_tip . 'px solid ' . esc_attr( $color ) . ';"></div>';
		}
		return $o . '</div>';
	}

	public static function impostazioni() {
		?>
		<h2>Striscia Pride</h2>
		<form method="post" action="options.php">
			<?php settings_fields( self::GROUP ); ?>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="spr-inizio">Dal (MM-GG)</label></th>
					<td><input id="spr-inizio" type="text" name="staipa_lgbtq_banner_start_date" value="<?php echo esc_attr( get_option( 'staipa_lgbtq_banner_start_date' ) ); ?>" placeholder="06-01"></td>
				</tr>
				<tr>
					<th scope="row"><label for="spr-fine">Al (MM-GG)</label></th>
					<td><input id="spr-fine" type="text" name="staipa_lgbtq_banner_end_date" value="<?php echo esc_attr( get_option( 'staipa_lgbtq_banner_end_date' ) ); ?>" placeholder="06-30">
					<p class="description">Oggi la striscia è <?php echo self::nel_periodo() ? '<strong>visibile</strong>' : 'nascosta'; ?>.</p></td>
				</tr>
			</table>
			<?php submit_button( 'Salva' ); ?>
		</form>
		<?php
	}

	public static function guida() {
		return '<ul style="list-style:disc;padding-left:20px;max-width:900px">'
			. '<li><code>[staipa_lgbtq_banner]</code> mostra la striscia, alta 100px; <code>[staipa_lgbtq_banner height="60px"]</code> per cambiare l&#039;altezza.</li>'
			. '<li>Compare ogni anno solo tra le due date (formato MM-GG, es. 06-01 e 06-30). Se lasci i campi vuoti vale giugno. Funziona anche a cavallo di Capodanno, es. dal 12-20 al 01-10.</li>'
			. '<li>Con la cache delle pagine attiva, la striscia compare o sparisce quando la pagina viene rigenerata: svuota la cache il primo e l&#039;ultimo giorno del periodo.</li>'
			. '</ul>';
	}
}
