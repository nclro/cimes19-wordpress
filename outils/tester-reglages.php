<?php
/**
 * Test de cimes-19-extension/inc/reglages.php, sans WordPress : ce que la page Réglages > Cimes 19 accepte
 * (cimes_19_reglages_verifier), et l'inscription des tâches planifiées (cimes_19_planifier), qui ne doit pas changer
 * l'intervalle d'une tâche à chaque visite (deux visites en même temps l'inscriraient en double).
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
function add_settings_error() {
	++$GLOBALS['erreurs'];
}
function wp_get_schedule( $tache ) {
	return $GLOBALS['taches'][ $tache ] ?? false;
}
function wp_clear_scheduled_hook( $tache ) {
	unset( $GLOBALS['taches'][ $tache ] );
}
function wp_schedule_event( $debut, $intervalle, $tache ) {
	$GLOBALS['taches'][ $tache ] = $intervalle;
}

require __DIR__ . '/../cimes-19-extension/inc/reglages.php';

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
foreach ( $page as $nom => list( $saisie, $attendu, $nb_erreurs ) ) {
	$GLOBALS['reglages'] = array( 'forum_intervalle' => 'daily', 'forum_categories' => array( 53 ), 'sorties_mois' => 3 );
	$GLOBALS['erreurs']  = 0;
	$obtenu              = array_intersect_key( cimes_19_reglages_verifier( $saisie ), $attendu );
	ksort( $obtenu );
	ksort( $attendu );
	verifier( $nom, $attendu, $obtenu );
	verifier( "$nom (messages)", $nb_erreurs, $GLOBALS['erreurs'] );
}

echo 'réglages : ' . ( $cas - $echecs ) . " cas bons, $echecs en échec\n";
exit( $echecs ? 1 : 0 );
