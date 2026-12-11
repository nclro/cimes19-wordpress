<?php
/**
 * Test de cimes_19_extension_mise_a_jour() (cimes-19-extension/inc/mises-a-jour.php), sans WordPress : la mise à jour qu'offre
 * une release de GitHub. Les releases sont écrites comme l'API de GitHub les donne, réduites à ce qui est lu :
 * https://docs.github.com/rest/releases/releases#get-the-latest-release
 * Usage : php outils/tester-mises-a-jour.php (outils/verifier.sh le lance sous PHP 7.4 et la dernière version).
 */

define( 'ABSPATH', __DIR__ );

// Ce que mises-a-jour.php demande à WordPress, ici pour ne rien faire : ses hooks s'essaient dans un WordPress.
function add_filter() {}
function add_action() {}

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
echo 'mises à jour : ' . ( count( $cas ) - $echecs ) . " cas bons, $echecs en échec\n";
exit( $echecs ? 1 : 0 );
