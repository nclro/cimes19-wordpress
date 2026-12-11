<?php
/**
 * Correctifs de l'extension Event Post (agenda) : jQuery, évènements du jour gardés jusqu'au soir dans les listes
 * « à venir », pages 2, 3… de la liste, flèches autour des numéros de page à la place de « Prochains évènements : ».
 * Style de l'agenda : style.css du thème Cimes 19, section 8.
 */

defined( 'ABSPATH' ) || exit;

/**
 * Les scripts d'Event Post (front.js, et event-calendar.js pour les boutons mois précédent / suivant)
 * utilisent jQuery sans le déclarer. L'ancien thème chargeait jQuery partout, Twenty Twenty-Five non.
 * On ajoute jQuery à leurs dépendances : WordPress le charge alors avant eux, seulement là où ils sont.
 */
function cimes_19_event_post_jquery() {
	foreach ( wp_scripts()->registered as $script ) {
		if ( is_string( $script->src ) && str_contains( $script->src, '/plugins/event-post/' ) && ! in_array( 'jquery', $script->deps, true ) ) {
			$script->deps[] = 'jquery';
		}
	}
}
add_action( 'wp_enqueue_scripts', 'cimes_19_event_post_jquery', 100 );
// filet de sécurité pour un script de l'extension enregistré pendant l'affichage de la page
add_action( 'wp_print_footer_scripts', 'cimes_19_event_post_jquery', 1 );

/**
 * Listes « à venir » d'Event Post (page Agenda…) : l'extension n'y garde que les évènements dont la fin
 * est après l'heure actuelle. Un évènement saisi sans heure finit à 00:00 : il disparaissait de la liste
 * dès minuit le jour même (ex. une réunion à 19 h, ou le dernier jour d'une sortie).
 * On compare plutôt la fin au début de la journée : l'évènement reste affiché jusqu'au soir de son dernier jour,
 * comme dans le calendrier. Les évènements avec une heure de fin restent eux aussi jusqu'à la fin de la journée.
 * L'extension ne permet pas de changer sa requête : juste avant de la lancer (filtre « eventpost_get »), on branche
 * une retouche qui ne s'applique qu'à cette requête-là, puis se débranche aussitôt.
 */
function cimes_19_agenda_jusquau_soir( $query ) {
	remove_action( 'pre_get_posts', 'cimes_19_agenda_jusquau_soir' );   // une seule requête, celle d'Event Post
	$conditions = $query->get( 'meta_query' );
	if ( ! is_array( $conditions ) ) {
		return;
	}
	foreach ( $conditions as $i => $condition ) {
		// la condition d'Event Post « fin (event_end) >= maintenant » devient « >= aujourd'hui à 00:00 »
		if ( isset( $condition['key'], $condition['compare'], $condition['value'] ) && 'event_end' === $condition['key'] && '>=' === $condition['compare'] ) {
			$conditions[ $i ]['value'] = substr( $condition['value'], 0, 10 ) . ' 00:00:00';
		}
	}
	$query->set( 'meta_query', $conditions );
}
add_filter(
	'eventpost_get',
	function ( $evenements ) {
		add_action( 'pre_get_posts', 'cimes_19_agenda_jusquau_soir' );
		return $evenements;   // inchangé : Event Post lance ensuite sa requête, retouchée au passage
	}
);

/**
 * Pages de la liste d'Event Post (liens « 1 2 … » sous la liste de l'agenda) : les liens mènent à /agenda/page/2/,
 * mais l'extension lit le numéro de page dans un autre réglage (« page » au lieu de « paged ») : la page 2
 * affichait donc toujours la page 1. On recopie le numéro là où l'extension le cherche. Après la redirection
 * d'adresse de WordPress (priorité 10), sinon celle-ci renverrait vers /agenda/.
 */
add_action(
	'template_redirect',
	function () {
		if ( is_page() && get_query_var( 'paged' ) > 1 && ! get_query_var( 'page' ) ) {
			set_query_var( 'page', get_query_var( 'paged' ) );
		}
	},
	20
);

// Liens « page précédente / suivante » sous la liste d'Event Post : juste « et », de part et d'autre des numéros
// (la traduction française de l'extension disait « Prochains évènements : », qu'on prenait pour un titre).
add_filter(
	'gettext_event-post',
	function ( $traduction, $texte ) {
		if ( '« Previous Events' === $texte ) {
			return '«';
		}
		if ( 'Next Events »' === $texte ) {
			return '»';
		}
		return $traduction;
	},
	10,
	2
);
