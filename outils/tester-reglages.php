<?php
/**
 * Test de cimes-19-extension/inc/reglages.php, sans WordPress : ce que la page Réglages > Cimes 19 accepte
 * (cimes_19_reglages_verifier), et l'inscription des tâches planifiées (cimes_19_planifier), qui ne doit pas changer
 * l'intervalle d'une tâche à chaque visite (deux visites en même temps l'inscriraient en double) ; et, pour le bandeau
 * d'information de cimes-19-extension/inc/bandeau.php, la règle d'affichage (cimes_19_bandeau_visible) et les tâches
 * qui vident le cache (cimes_19_bandeau_enregistre, cimes_19_bandeau_remettre_taches).
 * Usage : php outils/tester-reglages.php (outils/verifier.sh le lance sous PHP 7.4 et la dernière version).
 */

define( 'ABSPATH', __DIR__ );
const CIMES_19_EXTENSION = __FILE__;

// Ce que le fichier demande à WordPress. Tâches planifiées : $GLOBALS['taches'] (tâche => intervalle) ; réglage
// enregistré : $GLOBALS['reglages'] ; messages d'erreur de la page : $GLOBALS['erreurs'].
function add_action() {}
function add_filter() {}
function plugin_basename( $fichier ) {
	return basename( $fichier );
}
function wp_parse_args( $valeurs, $defauts ) {
	return array_merge( $defauts, $valeurs );
}
function get_option( $nom, $defaut = false ) {
	return $GLOBALS['reglages'] ?? $defaut;
}
function sanitize_text_field( $texte ) {
	return trim( preg_replace( '/\s+/', ' ', strip_tags( $texte ) ) );
}
function add_settings_error() {
	++$GLOBALS['erreurs'];
}
function wp_get_schedule( $tache ) {
	return $GLOBALS['taches'][ $tache ] ?? false;
}
function wp_clear_scheduled_hook( $tache ) {
	unset( $GLOBALS['taches'][ $tache ], $GLOBALS['uniques'][ $tache ] );
}
function wp_schedule_event( $debut, $intervalle, $tache ) {
	$GLOBALS['taches'][ $tache ] = $intervalle;
}
// Tâches uniques (bandeau) : $GLOBALS['uniques'] (tâche => heures) ; cache vidé : $GLOBALS['vidages'] fois.
function wp_schedule_single_event( $heure, $tache ) {
	$GLOBALS['uniques'][ $tache ][] = $heure;
}
function wp_next_scheduled( $tache ) {
	return $GLOBALS['uniques'][ $tache ][0] ?? false;
}
function wp_timezone() {
	return new DateTimeZone( 'Europe/Paris' );
}
function wp_date( $format ) {   // aujourd'hui, pour la page : le 17/12/2026
	return date( $format, strtotime( '2026-12-17 12:00' ) );
}
function cimes_19_vider_cache() {
	++$GLOBALS['vidages'];
}

require __DIR__ . '/../cimes-19-extension/inc/reglages.php';
require __DIR__ . '/../cimes-19-extension/inc/bandeau.php';

$echecs = 0;
$cas    = 0;
function verifier( $nom, $attendu, $obtenu ) {
	global $echecs, $cas;
	++$cas;
	if ( $attendu !== $obtenu ) {
		++$echecs;
		echo "ÉCHEC : $nom : " . var_export( $obtenu, true ) . ' au lieu de ' . var_export( $attendu, true ) . "\n";
	}
}
// Bandeau complet : les champs donnés, les autres vides.
function bandeau( $champs ) {
	return array_merge( CIMES_19_REGLAGES['bandeau'], $champs );
}

// Tâches : état avant, intervalle voulu, $remplacer, état attendu après.
$taches = array(
	'absente, voulue : inscrite'                          => array( false, 'hourly', false, 'hourly' ),
	'inscrite, désactivée : retirée'                      => array( 'hourly', false, false, false ),
	'absente, désactivée : rien'                          => array( false, false, false, false ),
	'autre intervalle, à une visite : gardée telle quelle' => array( 'hourly', 'daily', false, 'hourly' ),
	"autre intervalle, à l'enregistrement : réinscrite"   => array( 'hourly', 'daily', true, 'daily' ),
);
foreach ( $taches as $nom => list( $avant, $voulu, $remplacer, $attendu ) ) {
	$GLOBALS['taches'] = $avant ? array( 'tache' => $avant ) : array();
	cimes_19_planifier( 'tache', $voulu, 0, $remplacer );
	verifier( $nom, $attendu, wp_get_schedule( 'tache' ) );
}

// Page : valeurs envoyées, puis ce qui doit être enregistré (clé => valeur) et le nombre de messages d'erreur. Réglage
// enregistré avant : catégories 53 seule, 3 mois, une fois par jour.
$page = array(
	'valeurs correctes'                               => array( array( 'forum_actif' => '1', 'forum_intervalle' => 'twicedaily', 'forum_categories' => '35, 53', 'sorties_mois' => '12' ), array( 'forum_actif' => true, 'forum_intervalle' => 'twicedaily', 'forum_categories' => array( 35, 53 ), 'sorties_actif' => false, 'sorties_mois' => 12 ), 0 ),
	'catégories : autres séparateurs et doublon'      => array( array( 'forum_categories' => '53;35 35', 'sorties_mois' => '3' ), array( 'forum_categories' => array( 53, 35 ) ), 0 ),
	'catégories : du texte'                           => array( array( 'forum_categories' => 'abc', 'sorties_mois' => '3' ), array( 'forum_categories' => array( 53 ) ), 1 ),
	'catégories : vide'                               => array( array( 'forum_categories' => '', 'sorties_mois' => '3' ), array( 'forum_categories' => array( 53 ) ), 1 ),
	'catégories : zéro'                               => array( array( 'forum_categories' => '0, 35', 'sorties_mois' => '3' ), array( 'forum_categories' => array( 53 ) ), 1 ),
	'catégories : tableau (2e vérification de WordPress)' => array( array( 'forum_categories' => array( 35, 53 ), 'sorties_mois' => 6 ), array( 'forum_categories' => array( 35, 53 ), 'sorties_mois' => 6 ), 0 ),
	'mois : 0'                                        => array( array( 'forum_categories' => '53', 'sorties_mois' => '0' ), array( 'sorties_mois' => 3 ), 1 ),
	'mois : 25'                                       => array( array( 'forum_categories' => '53', 'sorties_mois' => '25' ), array( 'sorties_mois' => 3 ), 1 ),
	'intervalle inconnu'                              => array( array( 'forum_intervalle' => 'weekly', 'forum_categories' => '53', 'sorties_mois' => '3' ), array( 'forum_intervalle' => 'daily' ), 0 ),
	'cases décochées'                                 => array( array( 'forum_categories' => '53', 'sorties_mois' => '3' ), array( 'forum_actif' => false, 'sorties_actif' => false ), 0 ),
);
// Bandeau : valeurs envoyées, puis bandeau enregistré (false : l'ancien, gardé) et nombre de messages d'erreur.
$ancien   = bandeau( array( 'message' => 'Ancien', 'fin' => '2026-12-28' ) );
$bandeaux = array(
	'bandeau correct (balises et espaces retirés)' => array( array( 'message' => ' Ladoumègue <b>fermé</b>  le 22 ', 'lien' => 'https://cimes19.fr/le-mur/', 'debut' => '2026-12-22', 'fin' => '2026-12-28' ), array( 'message' => 'Ladoumègue fermé le 22', 'lien' => 'https://cimes19.fr/le-mur/', 'debut' => '2026-12-22', 'fin' => '2026-12-28' ), 0 ),
	'bandeau sans date de début'                   => array( array( 'message' => 'Fermé', 'fin' => '2026-12-28' ), bandeau( array( 'message' => 'Fermé', 'fin' => '2026-12-28' ) ), 0 ),
	'bandeau sur un seul jour'                     => array( array( 'message' => 'Fermé', 'debut' => '2026-12-22', 'fin' => '2026-12-22' ), bandeau( array( 'message' => 'Fermé', 'debut' => '2026-12-22', 'fin' => '2026-12-22' ) ), 0 ),
	'bandeau vidé'                                 => array( array(), bandeau( array() ), 0 ),
	'bandeau : message vide, début seul'           => array( array( 'debut' => '2026-12-22' ), bandeau( array( 'debut' => '2026-12-22' ) ), 0 ),
	'bandeau : fin avant début'                    => array( array( 'message' => 'Fermé', 'debut' => '2026-12-28', 'fin' => '2026-12-22' ), false, 1 ),
	'bandeau : sans date de fin'                   => array( array( 'message' => 'Fermé', 'debut' => '2026-12-22' ), false, 1 ),
	'bandeau : date mal écrite'                    => array( array( 'message' => 'Fermé', 'fin' => '28/12/2026' ), false, 1 ),
	"bandeau : date qui n'existe pas"              => array( array( 'message' => 'Fermé', 'debut' => '2026-02-30', 'fin' => '2026-13-01' ), false, 1 ),
	'bandeau : lien sans https://'                 => array( array( 'message' => 'Fermé', 'lien' => 'cimes19.fr', 'fin' => '2026-12-28' ), false, 1 ),
	'bandeau : lien javascript:'                   => array( array( 'message' => 'Fermé', 'lien' => 'javascript:alert(1)', 'fin' => '2026-12-28' ), false, 1 ),
	'bandeau : lien avec accents (encodés)'        => array( array( 'message' => 'Fermé', 'lien' => 'https://cimes19.fr/sortie-à-fontainebleau/', 'fin' => '2026-12-28' ), bandeau( array( 'message' => 'Fermé', 'lien' => 'https://cimes19.fr/sortie-%C3%A0-fontainebleau/', 'fin' => '2026-12-28' ) ), 0 ),
	'bandeau : champ envoyé en tableau'            => array( array( 'message' => 'Fermé', 'lien' => array( 'x' ), 'fin' => '2026-12-28' ), bandeau( array( 'message' => 'Fermé', 'fin' => '2026-12-28' ) ), 0 ),
	'bandeau : fin déjà passée'                    => array( array( 'message' => 'Fermé', 'fin' => '2026-12-10' ), false, 1 ),
	'bandeau : fin aujourd\'hui'                   => array( array( 'message' => 'Fermé', 'fin' => '2026-12-17' ), bandeau( array( 'message' => 'Fermé', 'fin' => '2026-12-17' ) ), 0 ),
);
foreach ( $bandeaux as $nom => list( $saisi, $attendu, $nb_erreurs ) ) {
	$page[ $nom ] = array( array( 'forum_categories' => '53', 'sorties_mois' => '3', 'bandeau' => $saisi ), array( 'bandeau' => $attendu ?: $ancien ), $nb_erreurs );
}
foreach ( $page as $nom => list( $saisie, $attendu, $nb_erreurs ) ) {
	$GLOBALS['reglages'] = array( 'forum_intervalle' => 'daily', 'forum_categories' => array( 53 ), 'sorties_mois' => 3, 'bandeau' => $ancien );
	$GLOBALS['erreurs']  = 0;
	$obtenu              = array_intersect_key( cimes_19_reglages_verifier( $saisie ), $attendu );
	ksort( $obtenu );
	ksort( $attendu );
	verifier( $nom, $attendu, $obtenu );
	verifier( "$nom (messages)", $nb_erreurs, $GLOBALS['erreurs'] );
}

// Affichage du bandeau « Fermé » : début, fin, jour, affiché ou non ; puis un bandeau sans message.
$affichage = array(
	'avant le début'               => array( '2026-12-22', '2026-12-28', '2026-12-21', false ),
	'le jour du début'             => array( '2026-12-22', '2026-12-28', '2026-12-22', true ),
	'le jour de la fin (comprise)' => array( '2026-12-22', '2026-12-28', '2026-12-28', true ),
	'le lendemain de la fin'       => array( '2026-12-22', '2026-12-28', '2026-12-29', false ),
	'sans début : dès maintenant'  => array( '', '2026-12-28', '2026-12-17', true ),
	'sans fin : jamais'            => array( '', '', '2026-12-17', false ),
	'fin le 1er du mois suivant'   => array( '2026-12-30', '2027-01-01', '2026-12-31', true ),
);
foreach ( $affichage as $nom => list( $debut, $fin, $jour, $attendu ) ) {
	verifier( "affichage : $nom", $attendu, cimes_19_bandeau_visible( bandeau( array( 'message' => 'Fermé', 'debut' => $debut, 'fin' => $fin ) ), $jour ) );
}
verifier( 'affichage : message vide', false, cimes_19_bandeau_visible( bandeau( array( 'fin' => '2026-12-28' ) ), '2026-12-17' ) );

// Bandeau terminé, enregistré de nouveau sans changement avec le reste de la page : gardé, sans message.
$termine             = bandeau( array( 'message' => 'Fermé', 'fin' => '2026-12-10' ) );
$GLOBALS['reglages'] = array( 'forum_categories' => array( 53 ), 'sorties_mois' => 3, 'bandeau' => $termine );
$GLOBALS['erreurs']  = 0;
verifier( 'bandeau terminé, inchangé : gardé', $termine, cimes_19_reglages_verifier( array( 'forum_categories' => '53', 'sorties_mois' => '3', 'bandeau' => $termine ) )['bandeau'] );
verifier( 'bandeau terminé, inchangé : pas de message', 0, $GLOBALS['erreurs'] );

// Tâches du bandeau, avec des dates à partir d'aujourd'hui (le vrai jour) : heures prévues (« AAAA-MM-JJ HH:MM »,
// heure de Paris) et nombre de vidages du cache.
function jour_dans( $jours ) {
	return date( 'Y-m-d', strtotime( "+$jours days" ) );
}
function taches_bandeau() {
	return array_map(
		function ( $heure ) {
			return ( new DateTimeImmutable( "@$heure" ) )->setTimezone( wp_timezone() )->format( 'Y-m-d H:i' );
		},
		$GLOBALS['uniques']['cimes_19_bandeau_cache'] ?? array()
	);
}
$a_venir             = bandeau( array( 'message' => 'Fermé', 'debut' => jour_dans( 3 ), 'fin' => jour_dans( 5 ) ) );
$GLOBALS['uniques']  = array();
$GLOBALS['vidages']  = 0;
$GLOBALS['reglages'] = array( 'bandeau' => $a_venir );
cimes_19_bandeau_enregistre( 'c19_reglages' );   // tout premier enregistrement : WordPress passe le nom du réglage
verifier( 'tâches : début et lendemain de la fin', array( jour_dans( 6 ) . ' 00:00', jour_dans( 3 ) . ' 00:00' ), taches_bandeau() );
verifier( 'tâches : cache vidé (bandeau nouveau)', 1, $GLOBALS['vidages'] );
cimes_19_bandeau_enregistre( array( 'bandeau' => $a_venir ) );
verifier( 'tâches : bandeau inchangé, cache gardé', 1, $GLOBALS['vidages'] );
verifier( 'tâches : bandeau inchangé, mêmes tâches', array( jour_dans( 6 ) . ' 00:00', jour_dans( 3 ) . ' 00:00' ), taches_bandeau() );
$GLOBALS['reglages'] = array( 'bandeau' => bandeau( array( 'message' => 'Fermé', 'fin' => jour_dans( 5 ) ) ) );
cimes_19_bandeau_enregistre( array( 'bandeau' => $a_venir ) );
verifier( 'tâches : sans début, seulement la fin', array( jour_dans( 6 ) . ' 00:00' ), taches_bandeau() );
verifier( 'tâches : bandeau changé, cache vidé', 2, $GLOBALS['vidages'] );
$GLOBALS['reglages'] = array( 'bandeau' => CIMES_19_REGLAGES['bandeau'] );
cimes_19_bandeau_enregistre( array( 'bandeau' => $a_venir ) );
verifier( 'tâches : message vidé, plus de tâche', array(), taches_bandeau() );

// Tâches remises à la visite suivante si elles ont disparu (extension réactivée), pas autrement.
$GLOBALS['reglages'] = array( 'bandeau' => $a_venir );
$GLOBALS['uniques']  = array();
cimes_19_bandeau_remettre_taches();
verifier( 'remises : tâches disparues', array( jour_dans( 6 ) . ' 00:00', jour_dans( 3 ) . ' 00:00' ), taches_bandeau() );
$GLOBALS['uniques'] = array( 'cimes_19_bandeau_cache' => array( 1 ) );
cimes_19_bandeau_remettre_taches();
verifier( 'remises : tâche déjà là, rien de changé', array( 1 ), $GLOBALS['uniques']['cimes_19_bandeau_cache'] );
$GLOBALS['uniques']  = array();
$GLOBALS['reglages'] = array( 'bandeau' => $termine );
cimes_19_bandeau_remettre_taches();
verifier( 'remises : bandeau terminé, rien', array(), taches_bandeau() );

echo 'réglages : ' . ( $cas - $echecs ) . " cas bons, $echecs en échec\n";
exit( $echecs ? 1 : 0 );
