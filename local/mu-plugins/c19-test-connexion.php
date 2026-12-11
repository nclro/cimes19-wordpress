<?php
/**
 * Copie de test seulement : connexion sans mot de passe par ?c19_connexion=/chemin&c19_qui=ID.
 * Ne jamais mettre sur le vrai site : il est sans effet ailleurs que dans la copie locale (WP_ENVIRONMENT_TYPE
 * « local », réglé par compose.yaml).
 */
add_action( 'init', function () {
	if ( 'local' === wp_get_environment_type() && isset( $_GET['c19_connexion'] ) ) {
		$qui = (int) ( $_GET['c19_qui'] ?? 1 );
		wp_set_current_user( $qui );
		wp_set_auth_cookie( $qui );
		wp_safe_redirect( home_url( $_GET['c19_connexion'] ) );
		exit;
	}
} );
