<?php
/**
 * Cancellando il plugin dal pannello si cancellano le impostazioni di tutti i moduli.
 * Gli shortlink già salvati negli articoli restano (servono anche ad altri plugin).
 */
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}
foreach ( array(
	'staipa_visitatori',
	'staipa_visitatori_copia',
	'staipa_visitatori_popup',
	'staipa_share_buttons',
	'yourls_api_url',
	'yourls_api_token',
	'cache_duration',
	'staipa_yourls_home_shortlink',
	'staipa_lgbtq_banner_start_date',
	'staipa_lgbtq_banner_end_date',
	'staipa_random_tagline_options',
) as $opzione ) {
	delete_option( $opzione );
}
