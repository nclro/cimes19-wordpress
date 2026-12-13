<?php
/**
 * Enregistrer un menu (menu principal ou pastilles) ou une composition (« Bandeau »…) change des pages déjà en cache :
 * tout le cache de WP Fastest Cache est vidé (sans effet si cette extension de cache n'est pas là). Aussi après le
 * déplacement des sorties terminées (inc/sorties-terminees.php), et quand Quickdrawn (le topo) le demande. Après
 * l'installation d'un thème ou de cette extension : inc/mises-a-jour.php.
 */

defined( 'ABSPATH' ) || exit;

function cimes_19_vider_cache() {
	do_action( 'wpfc_clear_all_cache' );
}
add_action( 'save_post_wp_navigation', 'cimes_19_vider_cache' );
add_action( 'save_post_wp_block', 'cimes_19_vider_cache' );

// Quickdrawn lance quickdrawn_updated après l'envoi ou la suppression d'un mur, et une fois après sa propre mise à
// jour : ses styles et scripts ont alors pu changer, les CSS/JS minifiés sont donc vidés aussi (true).
add_action(
	'quickdrawn_updated',
	function () {
		do_action( 'wpfc_clear_all_cache', true );
	}
);
