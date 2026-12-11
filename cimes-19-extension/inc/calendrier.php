<?php
/**
 * Calendrier de la grimpe : sur une page qui contient un groupe de classe « c19-calendrier » (avec dedans le tableur
 * Google des créneaux intégré), assets/js/calendrier.js ouvre le tableur sur la semaine en cours et affiche les créneaux
 * jour par jour. Mode d'emploi en tête du script ; style : style.css du thème Cimes 19, section 9.
 */

defined( 'ABSPATH' ) || exit;

add_filter(
	'render_block_core/group',
	function ( $html, $block ) {
		if ( str_contains( $block['attrs']['className'] ?? '', 'c19-calendrier' ) ) {
			$version = get_file_data( CIMES_19_EXTENSION, array( 'Version' => 'Version' ) )['Version'];
			wp_enqueue_script( 'cimes-19-calendrier', plugins_url( 'assets/js/calendrier.js', CIMES_19_EXTENSION ), array(), $version, array( 'strategy' => 'defer', 'in_footer' => true ) );
		}
		return $html;
	},
	10,
	2
);
