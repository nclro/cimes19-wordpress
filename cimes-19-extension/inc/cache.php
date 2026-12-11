<?php
/**
 * Enregistrer un menu (menu principal ou pastilles) ou une composition (« Bandeau »…) change des pages déjà en cache :
 * tout le cache de WP Fastest Cache est vidé (sans effet si cette extension de cache n'est pas là), comme le fait
 * l'extension Cimes 19 – Voies pour les voies. Aussi après le déplacement des sorties terminées (inc/sorties-terminees.php).
 */

defined( 'ABSPATH' ) || exit;

function cimes_19_vider_cache() {
	do_action( 'wpfc_clear_all_cache' );
}
add_action( 'save_post_wp_navigation', 'cimes_19_vider_cache' );
add_action( 'save_post_wp_block', 'cimes_19_vider_cache' );
