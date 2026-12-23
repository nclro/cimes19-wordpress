<?php
/**
 * Test du journal (cimes-19-extension/inc/journal.php) sans WordPress : lignes regroupées, ordre, nombre de lignes
 * gardées ; et de ce que le site accepte de noter pour le calendrier (cimes_19_calendrier_message et
 * cimes_19_calendrier_signaler de inc/calendrier.php : raisons connues, robots, 10 minutes), dont la liste doit
 * contenir toutes les raisons de assets/js/calendrier.js.
 * Usage : php outils/tester-journal.php (outils/verifier.sh le lance sous PHP 7.4 et la dernière version).
 */

define( 'ABSPATH', __DIR__ );

// Ce que les fichiers demandent à WordPress. Réglage enregistré : $GLOBALS['journal'] ; transients : $GLOBALS['verrous'].
const MINUTE_IN_SECONDS = 60;
function add_action() {}
function add_filter() {}
function wp_cache_delete() {}
function wp_die() {}
function wp_unslash( $valeur ) {
	return $valeur;
}
function sanitize_text_field( $texte ) {
	return $texte;
}
function absint( $nombre ) {
	return abs( (int) $nombre );
}
function get_transient( $nom ) {
	return $GLOBALS['verrous'][ $nom ] ?? false;
}
function set_transient( $nom, $valeur ) {
	$GLOBALS['verrous'][ $nom ] = $valeur;
}
function get_option( $nom, $defaut = false ) {
	return $GLOBALS['journal'] ?? $defaut;
}
function update_option( $nom, $valeur ) {
	$GLOBALS['journal'] = $valeur;
}
if ( ! function_exists( 'mb_substr' ) ) {   // PHP sans mbstring : WordPress fournit la sienne
	function mb_substr( $texte, $debut, $longueur ) {
		return substr( $texte, $debut, $longueur );
	}
}

require __DIR__ . '/../cimes-19-extension/inc/journal.php';
require __DIR__ . '/../cimes-19-extension/inc/calendrier.php';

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
function lignes( $champ ) {
	return array_column( $GLOBALS['journal'], $champ );
}

cimes_19_extension_noter( 'erreur', 'Forum', 'cURL error 28: timed out after 20001 milliseconds with 0 bytes received' );
cimes_19_extension_noter( 'info', 'Sorties', 'Sortie 🎿 passée', 12 );
cimes_19_extension_noter( 'erreur', 'Forum', 'cURL error 28: timed out after 20013 milliseconds with 0 bytes received' );
verifier( 'même panne, durée différente : une ligne, remise en tête', array( 2, 1 ), lignes( 'fois' ) );
verifier( 'niveaux', array( 'erreur', 'info' ), lignes( 'niveau' ) );
verifier( 'émoji enlevé', 'Sortie  passée', lignes( 'message' )[1] );
cimes_19_extension_noter( 'erreur', 'Forum', 'erreur 403' );
cimes_19_extension_noter( 'erreur', 'Forum', 'erreur 404' );
cimes_19_extension_noter( 'info', 'Sorties', 'Sortie 🎿 passée', 13 );
verifier( 'autre erreur ou autre article : autre ligne', 5, count( $journal ) );
for ( $i = 0; $i < 250; $i++ ) {
	cimes_19_extension_noter( 'info', 'Sorties', "sortie n° $i" );
}
verifier( 'nombre de lignes gardées', CIMES_19_EXTENSION_JOURNAL_MAX, count( $journal ) );
verifier( 'la plus récente en tête', 'sortie n° 249', lignes( 'message' )[0] );

verifier( 'code connu', 'Lecture impossible chez Google (erreur 429).', cimes_19_calendrier_message( 'Lecture impossible chez Google', 429 ) );
verifier( 'code inconnu', 'Lecture impossible chez Google.', cimes_19_calendrier_message( 'Lecture impossible chez Google', 1234 ) );
verifier( 'raison inconnue', '', cimes_19_calendrier_message( 'Achetez mes cordes', 429 ) );
$script = file_get_contents( __DIR__ . '/../cimes-19-extension/assets/js/calendrier.js' );
preg_match_all( "/(?<=repli\( |signaler\( |aborted \? |google \? |Google' : )'((?:[^'\\\\]|\\\\.)+)'/", $script, $trouvees );
$raisons = array_unique( array_map( 'stripslashes', $trouvees[1] ) );
sort( $raisons );
$liste = CIMES_19_CALENDRIER_RAISONS;
sort( $liste );
verifier( 'raisons de calendrier.js et du site', $liste, $raisons );

$journal = array();
$_POST   = array( 'raison' => "Google n'a pas répondu à temps", 'code' => '0' );
$_SERVER['HTTP_USER_AGENT'] = 'Mozilla/5.0 (compatible; Googlebot/2.1)';
cimes_19_calendrier_signaler();
verifier( 'robot : rien de noté', array(), $journal );
$_SERVER['HTTP_USER_AGENT'] = 'Mozilla/5.0 Firefox/140.0';
cimes_19_calendrier_signaler();
cimes_19_calendrier_signaler();
verifier( 'deux signalements en 10 minutes : notés une fois', array( 1 ), lignes( 'fois' ) );

echo 'journal : ' . ( $cas - $echecs ) . " cas bons, $echecs en échec\n";
exit( $echecs ? 1 : 0 );
