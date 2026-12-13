<?php
/**
 * Test de cimes_19_extension_mise_a_jour() (cimes-19-extension/inc/mises-a-jour.php), sans WordPress : la mise à jour qu'offre
 * une release de GitHub ; puis du cache vidé après l'installation d'un thème ou de l'extension. Les releases sont
 * écrites comme l'API de GitHub les donne, réduites à ce qui est lu :
 * https://docs.github.com/rest/releases/releases#get-the-latest-release
 * Usage : php outils/tester-mises-a-jour.php (outils/verifier.sh le lance sous PHP 7.4 et la dernière version).
 */

define( 'ABSPATH', __DIR__ );

// Ce que mises-a-jour.php demande à WordPress et au fichier principal de l'extension : ses filtres ne font rien ici ;
// ses actions sont gardées pour être essayées, et do_action note ce qui est demandé à WP Fastest Cache.
const CIMES_19_EXTENSION = __DIR__ . '/../cimes-19-extension/cimes-19-extension.php';
function plugin_basename( $fichier ) {
	return basename( dirname( $fichier ) ) . '/' . basename( $fichier );
}
function add_filter() {}
function add_action( $nom, $fonction ) {
	$GLOBALS['actions'][ $nom ] = $fonction;
}
function do_action( ...$arguments ) {
	$GLOBALS['demandes'][] = $arguments;
}

// Un Plugin_Upgrader de WordPress, réduit à plugin_info() : l'extension que le zip a installée, ou false si échec.
function installateur_d_extension( $installee ) {
	return new class( $installee ) {
		private $installee;
		public function __construct( $installee ) {
			$this->installee = $installee;
		}
		public function plugin_info() {
			return $this->installee;
		}
	};
}

require __DIR__ . '/../cimes-19-extension/inc/mises-a-jour.php';

$zip = array(
	'name' => 'cimes-19-extension.zip',
	'browser_download_url' => 'https://github.com/nclro/cimes19-wordpress/releases/download/v1.1.0/cimes-19-extension.zip',
);
$release = array(
	'tag_name' => 'v1.1.0',
	'html_url' => 'https://github.com/nclro/cimes19-wordpress/releases/tag/v1.1.0',
	'body' => "* Un changement.\r\n\r\nRequires at least: 6.7\r\nRequires PHP: 8.1\r\n",
	'assets' => array( array( 'name' => 'notes.txt' ), $zip ),
);
$mise_a_jour = array(
	'slug' => 'cimes-19-extension',
	'version' => '1.1.0',
	'url' => $release['html_url'],
	'package' => $zip['browser_download_url'],
	'requires' => '6.7',
	'requires_php' => '8.1',
);
$sans_exigences = array_merge( $mise_a_jour, array( 'requires' => '', 'requires_php' => '' ) );
$cas = array(
	'une release avec son zip' => array( $release, $mise_a_jour ),
	'des notes sans exigences' => array( array( 'body' => '* Un changement.' ) + $release, $sans_exigences ),
	'des exigences qui ne sont pas des numéros' => array( array( 'body' => "Requires at least: next\nRequires PHP: >=8.1" ) + $release, $sans_exigences ),
	'une release sans son zip' => array( array( 'assets' => array( array( 'name' => 'notes.txt' ) ) ) + $release, null ),
	"une étiquette qui n'est pas une version" => array( array( 'tag_name' => 'v1.1' ) + $release, null ),
	'pas de réponse de GitHub' => array( array(), null ),
	"une réponse qui n'est pas du JSON" => array( null, null ),
);

$echecs = 0;
foreach ( $cas as $nom => list( $release_donnee, $attendu ) ) {
	$obtenu = cimes_19_extension_mise_a_jour( $release_donnee );
	if ( $attendu !== $obtenu ) {
		++$echecs;
		echo "ÉCHEC : $nom : " . json_encode( $obtenu ) . "\n";
	}
}

// Le cache après une installation : ce que WordPress passe à upgrader_process_complete. Un Theme_Upgrader n'a pas de
// plugin_info() : un stdClass, qui arrête le test si le hook l'appelle.
$elle      = 'cimes-19-extension/cimes-19-extension.php';
$vide      = array( array( 'wpfc_clear_all_cache', true ) );
$cas_cache = array(
	"mises à jour auto de l'extension et d'Akismet" => array( array( 'type' => 'plugin', 'plugins' => array( 'akismet/akismet.php', $elle ) ), installateur_d_extension( false ), $vide ),
	"mise à jour de l'extension d'un clic" => array( array( 'type' => 'plugin', 'plugin' => $elle ), installateur_d_extension( $elle ), $vide ),
	"téléversement de l'extension" => array( array( 'type' => 'plugin', 'action' => 'install' ), installateur_d_extension( $elle ), $vide ),
	"téléversement d'une extension échoué" => array( array( 'type' => 'plugin', 'action' => 'install' ), installateur_d_extension( false ), array() ),
	'mise à jour du thème' => array( array( 'type' => 'theme', 'themes' => array( 'cimes-19' ) ), new stdClass(), $vide ),
	'téléversement du thème' => array( array( 'type' => 'theme', 'action' => 'install' ), new stdClass(), $vide ),
	'mise à jour de Twenty Twenty-Five (le parent)' => array( array( 'type' => 'theme', 'theme' => 'twentytwentyfive' ), new stdClass(), $vide ),
	"mise à jour d'Event Post" => array( array( 'type' => 'plugin', 'plugin' => 'event-post/eventpost.php' ), installateur_d_extension( 'event-post/eventpost.php' ), array() ),
	'mise à jour de Quickdrawn (qui prévient elle-même)' => array( array( 'type' => 'plugin', 'plugins' => array( 'quickdrawn/quickdrawn.php' ) ), installateur_d_extension( false ), array() ),
	'mise à jour des traductions' => array( array( 'type' => 'translation', 'translations' => array() ), new stdClass(), array() ),
);
foreach ( $cas_cache as $nom => list( $details, $installateur, $attendu ) ) {
	$GLOBALS['demandes'] = array();
	$GLOBALS['actions']['upgrader_process_complete']( $installateur, $details );
	if ( $attendu !== $GLOBALS['demandes'] ) {
		++$echecs;
		echo "ÉCHEC : $nom : " . json_encode( $GLOBALS['demandes'] ) . "\n";
	}
}
echo 'mises à jour et cache : ' . ( count( $cas ) + count( $cas_cache ) - $echecs ) . " cas bons, $echecs en échec\n";
exit( $echecs ? 1 : 0 );
