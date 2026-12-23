<?php
/**
 * Sorties terminées : chaque nuit, les articles de la catégorie « Sorties » (adresse « sortie ») dont la sortie est
 * terminée passent dans « On y était » (adresse « on-y-etait »). La catégorie Sorties est remplacée, les autres
 * catégories de l'article (Vie du club, FSGT, A la une…) restent. « Sorties » ne garde ainsi que les sorties à venir :
 * bande « Les sorties » de l'accueil, pastille « Sorties », bouton « Toutes les sorties → ».
 *
 * Quand une sortie est-elle terminée ?
 * - avec une date de fin dans l'agenda (encadré des dates d'Event Post) : le lendemain de son dernier jour, que la date
 *   ait une heure ou non (seule la date compte) : une sortie qui finit le 25 reste dans « Sorties » toute la journée
 *   du 25, comme dans la liste de l'agenda, et passe dans « On y était » la nuit suivante ;
 * - sans date dans l'agenda : 6 mois après la date de publication de l'article (délai réglable dans Réglages >
 *   Cimes 19). Les sorties sont souvent annoncées 3 ou 4 mois à l'avance : un délai plus court les ferait basculer trop
 *   tôt.
 *
 * Chaque article n'est déplacé qu'une fois (champ caché « _c19_sortie_terminee », qui garde la date du déplacement) :
 * si on lui remet la catégorie « Sorties » à la main, il la garde. Le cache de WP Fastest Cache est vidé après
 * un déplacement. La date de modification de l'article ne change pas. Chaque déplacement est noté dans le journal
 * (Réglages > Cimes 19 > « Voir le journal »).
 *
 * La vérification est une tâche planifiée de WordPress (WP-Cron), « cimes_19_sorties_terminees », chaque jour vers
 * 0 h 05. Elle part à la première visite qui fait travailler WordPress (administration, page pas encore en cache…) :
 * le déplacement peut donc avoir lieu quelques heures plus tard. L'extension WP Crontrol permet de voir la tâche et
 * de la lancer à la main. Si une des deux catégories change d'adresse, la tâche ne fait plus rien, et le journal le
 * dit. Elle est retirée quand l'extension est désactivée (cimes-19-extension.php), ou quand le passage est désactivé
 * dans Réglages > Cimes 19.
 */

defined( 'ABSPATH' ) || exit;

function cimes_19_deplacer_sorties_terminees() {
	$sorties    = get_category_by_slug( 'sortie' );
	$on_y_etait = get_category_by_slug( 'on-y-etait' );
	if ( ! $sorties || ! $on_y_etait ) {
		cimes_19_extension_noter( 'erreur', 'Sorties terminées', 'La catégorie d\'adresse « ' . ( $sorties ? 'on-y-etait' : 'sortie' ) . ' » n\'existe plus : les sorties terminées ne sont plus déplacées.' );
		return;
	}
	$maintenant = new DateTimeImmutable( 'now', wp_timezone() );   // heure de Paris (Réglages > Général)
	$aujourdhui = $maintenant->format( 'Y-m-d' );
	$mois       = (int) cimes_19_reglage( 'sorties_mois' );
	$limite     = $maintenant->modify( "-$mois months" )->format( 'Y-m-d H:i:s' );
	$articles   = get_posts(
		array(
			'post_type'    => 'post',
			'post_status'  => 'publish',
			'category__in' => array( $sorties->term_id ),
			'meta_query'   => array( array( 'key' => '_c19_sortie_terminee', 'compare' => 'NOT EXISTS' ) ),   // jamais déplacé
			'numberposts'  => -1,
		)
	);
	$deplaces   = 0;
	foreach ( $articles as $article ) {
		// date de fin saisie dans l'agenda : « 2026-11-25 00:00:00 » sans heure, « 2026-11-25 19:30:00 » avec
		$fin = (string) get_post_meta( $article->ID, 'event_end', true );
		if ( preg_match( '/^[1-9]\d{3}-\d{2}-\d{2}/', $fin ) ) {   // une vraie date (pas vide, pas « 0000-00-00 »)
			$terminee = substr( $fin, 0, 10 ) < $aujourdhui;   // date seule : « 2026-11-25 » < « 2026-11-26 »
			$raison   = 'finie le ' . mysql2date( 'd/m/Y', $fin );
		} else {
			$terminee = $article->post_date < $limite;          // pas de date : délai depuis la publication
			$raison   = "sans date dans l'agenda, publiée il y a plus de $mois mois";
		}
		if ( ! $terminee ) {
			continue;
		}
		wp_add_object_terms( $article->ID, $on_y_etait->term_id, 'category' );   // ajouter d'abord : l'article n'est jamais sans catégorie
		if ( ! has_category( $on_y_etait->term_id, $article ) ) {   // WordPress ne dit pas si la base a refusé l'ajout ; refait la nuit suivante
			cimes_19_extension_noter( 'erreur', 'Sorties terminées', "« $article->post_title » pas déplacée : l'ajout à « On y était » n'a pas été enregistré.", $article->ID );
			continue;
		}
		wp_remove_object_terms( $article->ID, $sorties->term_id, 'category' );
		update_post_meta( $article->ID, '_c19_sortie_terminee', $aujourdhui );
		cimes_19_extension_noter( 'info', 'Sorties terminées', "« $article->post_title » passée dans « On y était » ($raison).", $article->ID );
		++$deplaces;
	}
	if ( $deplaces ) {
		cimes_19_vider_cache();   // inc/cache.php
	}
}
add_action( 'cimes_19_sorties_terminees', 'cimes_19_deplacer_sorties_terminees' );

// Inscription de la tâche quotidienne, ou retrait si le passage est désactivé (Réglages > Cimes 19). Première
// échéance : aujourd'hui à 0 h 05, en général déjà passée, donc la tâche part dès la visite suivante (les sorties déjà
// terminées sont déplacées tout de suite), puis chaque jour.
add_action(
	'init',
	function () {
		$debut = ( new DateTimeImmutable( 'today 00:05', wp_timezone() ) )->getTimestamp();
		cimes_19_planifier( 'cimes_19_sorties_terminees', cimes_19_reglage( 'sorties_actif' ) ? 'daily' : false, $debut );
	}
);
