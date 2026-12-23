<?php
/**
 * Bandeau d'information « dernière minute » (une fermeture exceptionnelle du mur…), en haut de toutes les pages du
 * site, juste sous le menu. Il se règle dans Réglages > Cimes 19 (inc/reglages.php) : message, lien « En savoir plus »
 * facultatif, date de début facultative, date de fin obligatoire avec un message.
 *
 * Il s'affiche du jour de début (sans date de début : tout de suite) jusqu'au soir du jour de fin, heure de Paris
 * (Réglages > Général), puis plus jamais : sans date de fin, il ne s'afficherait pas, et la page de réglages en
 * demande une, pour qu'un bandeau oublié ne reste jamais en ligne. Style : classe c19-alerte, style.css du thème.
 *
 * Les pages en cache (WP Fastest Cache) gardent le bandeau tel qu'il était : le cache est vidé quand on enregistre un
 * bandeau changé, et la nuit où il apparaît et celle où il s'enlève (tâches planifiées « cimes_19_bandeau_cache »,
 * remises à la visite suivante si elles ont disparu).
 * Comme les sorties terminées, ces tâches partent à la première visite qui fait travailler WordPress (administration,
 * page pas encore en cache…) : le bandeau peut donc apparaître ou s'enlever quelques heures après minuit.
 */

defined( 'ABSPATH' ) || exit;

// Bandeau affiché ce jour-là ($jour : AAAA-MM-JJ) ? Les dates AAAA-MM-JJ se comparent comme du texte.
function cimes_19_bandeau_visible( $bandeau, $jour ) {
	return '' !== $bandeau['message'] && $bandeau['debut'] <= $jour && $jour <= $bandeau['fin'];
}

// Juste après l'en-tête du thème (parts/header.html, la barre du menu), sur toutes les pages.
add_filter(
	'render_block_core/template-part',
	function ( $html, $bloc ) {
		if ( 'header' !== ( $bloc['attrs']['slug'] ?? '' ) ) {
			return $html;
		}
		$bandeau = cimes_19_reglage( 'bandeau' );
		if ( ! cimes_19_bandeau_visible( $bandeau, wp_date( 'Y-m-d' ) ) ) {
			return $html;
		}
		$lien = $bandeau['lien'] ? ' <a href="' . esc_url( $bandeau['lien'] ) . '">En savoir plus</a>' : '';
		return $html . '<aside class="c19-alerte" aria-label="Information"><p>' . esc_html( $bandeau['message'] ) . $lien . '</p></aside>';
	},
	10,
	2
);

// Tâches refaites pour minuit du jour de début et du lendemain du jour de fin (celles qui ne sont pas déjà passées).
function cimes_19_bandeau_planifier() {
	$bandeau = cimes_19_reglage( 'bandeau' );
	wp_clear_scheduled_hook( 'cimes_19_bandeau_cache' );
	if ( '' === $bandeau['message'] ) {
		return;
	}
	$minuits = array( $bandeau['fin'] . ' +1 day' );   // la date de fin est obligatoire avec un message
	if ( $bandeau['debut'] ) {
		$minuits[] = $bandeau['debut'];
	}
	foreach ( $minuits as $minuit ) {
		$heure = ( new DateTimeImmutable( $minuit, wp_timezone() ) )->getTimestamp();
		if ( $heure > time() ) {
			wp_schedule_single_event( $heure, 'cimes_19_bandeau_cache' );
		}
	}
}

// Réglages enregistrés ($avant : les réglages d'avant ; au tout premier enregistrement, WordPress passe le nom du
// réglage) : cache vidé si le bandeau a changé, et tâches refaites.
function cimes_19_bandeau_enregistre( $avant ) {
	$avant = is_array( $avant ) ? wp_parse_args( $avant, CIMES_19_REGLAGES ) : CIMES_19_REGLAGES;
	if ( $avant['bandeau'] !== cimes_19_reglage( 'bandeau' ) ) {
		cimes_19_vider_cache();   // inc/cache.php
	}
	cimes_19_bandeau_planifier();
}

// À chaque visite : tâches remises si un bandeau pas encore terminé n'en a plus (extension désactivée puis réactivée,
// tâches perdues).
function cimes_19_bandeau_remettre_taches() {
	$bandeau = cimes_19_reglage( 'bandeau' );
	if ( '' !== $bandeau['message'] && wp_date( 'Y-m-d' ) <= $bandeau['fin'] && ! wp_next_scheduled( 'cimes_19_bandeau_cache' ) ) {
		cimes_19_bandeau_planifier();
	}
}
add_action( 'update_option_c19_reglages', 'cimes_19_bandeau_enregistre' );
add_action( 'add_option_c19_reglages', 'cimes_19_bandeau_enregistre' );
add_action( 'init', 'cimes_19_bandeau_remettre_taches' );
add_action(
	'cimes_19_bandeau_cache',
	function () {
		cimes_19_vider_cache();   // inc/cache.php
		$bandeau = cimes_19_reglage( 'bandeau' );
		$etat    = cimes_19_bandeau_visible( $bandeau, wp_date( 'Y-m-d' ) ) ? 'est maintenant affiché' : "n'est plus affiché";
		cimes_19_extension_noter( 'info', "Bandeau d'information", "Le bandeau « $bandeau[message] » $etat (cache vidé)." );
	}
);
