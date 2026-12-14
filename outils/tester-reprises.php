<?php
/**
 * Test de cimes_19_forum_reprise() (cimes-19-extension/inc/annonces-forum.php), sans WordPress : un nouveau sujet du
 * forum est-il la reprise d'une annonce déjà importée (même auteur, mêmes dates dans le titre) ? Titres réels du forum,
 * pseudos inventés.
 * Usage : php outils/tester-reprises.php (outils/verifier.sh le lance sous PHP 7.4 et la dernière version).
 */

define( 'ABSPATH', __DIR__ );
const DAY_IN_SECONDS   = 86400;
const MONTH_IN_SECONDS = 30 * DAY_IN_SECONDS;
const MB_IN_BYTES      = 1048576;

// Ce que la fonction demande à WordPress. get_posts : les articles de $GLOBALS['articles'] qui ont ce pseudo et l'un
// des statuts demandés.
function add_action() {}
function add_filter() {}
if ( ! function_exists( 'mb_strtolower' ) ) {
	// shortcut: l'image php:cli n'a plus mbstring (un hébergement WordPress l'a) ; minuscules ASCII seulement, assez
	// pour ces titres sans majuscule accentuée, à revoir si un cas en ajoute une
	function mb_strtolower( $texte ) {
		return strtolower( $texte );
	}
}
function sanitize_user( $pseudo ) {
	return trim( $pseudo );
}
function wp_date( $format, $horodatage ) {
	return ( new DateTimeImmutable( '@' . $horodatage ) )->setTimezone( new DateTimeZone( 'Europe/Paris' ) )->format( $format );
}
function get_post_stati() {
	return array_fill_keys( array( 'publish', 'future', 'draft', 'pending', 'private', 'trash', 'auto-draft', 'inherit' ), null );
}
function get_posts( $demande ) {
	return array_filter(
		$GLOBALS['articles'],
		fn( $a ) => $a->pseudo === $demande['meta_value'] && in_array( $a->post_status, $demande['post_status'], true )
	);
}

require __DIR__ . '/../cimes-19-extension/inc/annonces-forum.php';

// Article importé d'une annonce : titre avec l'année ajoutée, comme le fait l'import.
function article( $id, $titre, $cree, $pseudo, $statut = 'publish' ) {
	$dates = cimes_19_forum_dates( $titre, strtotime( $cree ) );
	return (object) array(
		'ID'          => $id,
		'post_title'  => cimes_19_forum_titre_avec_annee( $titre, $dates ),
		'post_date'   => "$cree 10:00:00",
		'post_status' => $statut,
		'pseudo'      => $pseudo,
	);
}
function sujet( $titre, $cree, $pseudo ) {
	return array( 'title' => $titre, 'created_at' => $cree . 'T10:00:00.000Z', 'post_stream' => array( 'posts' => array( array( 'username' => $pseudo ) ) ) );
}

$GLOBALS['articles'] = array(
	article( 1, 'Sortie vélo-grimpe dans le Verdon - du 12 au 20 septembre 2026', '2026-05-31', 'organisateur' ),
	article( 2, 'Sortie velo-escalade entre la Jonte et le Tarn - du 25 avril au 2 mai 2026', '2025-12-15', 'organisatrice' ),
	article( 3, 'Sortie Céüse du 05 au 11 juillet 2026 - Complet', '2026-02-25', 'organisateur' ),
	article( 4, 'Sortie interclubs FSGT à Cormot les 10/11 Juin 2023', '2023-05-18', 'organisatrice', 'draft' ),
	article( 5, 'Sortie vélogrimpe à Pen-Hir du mercredi 24 au dimanche 28 septembre 2025', '2025-07-20', 'organisateur', 'trash' ),
	article( 6, 'Sortie V12/C13 sur un weekend à Cormot 15/16 avril', '2023-04-13', 'grimpeur' ),
	article( 7, 'Agenda des sorties escalade - 1er semestre 2027', '2026-11-28', 'agenda', 'draft' ),
	article( 8, 'Sortie couenne à Seynes du 10 au 13 décembre', '2026-11-20', 'inacheve', 'auto-draft' ),
);
$cas = array(
	'place restante, reprise dans les sorties interclubs' => array( sujet( 'Sortie vélo-grimpe dans le Verdon - du 12 au 20 septembre 2026 - 1 PLACE RESTANTE', '2026-08-01', 'organisateur' ), 1 ),
	'autre titre, mêmes dates' => array( sujet( 'Sortie vélo-escalade dans la Jonte et le Tarn du 25 avril au 2 mai 2026 - 1 place dispo !', '2026-04-19', 'organisatrice' ), 2 ),
	"titre sans l'année" => array( sujet( 'Sortie Céüse du 05 au 11 juillet - 3 places restantes', '2026-03-15', 'organisateur' ), 3 ),
	'dates en chiffres, brouillon pas encore publié' => array( sujet( 'Sortie grimpe interclubs FSGT à Cormot les 10/11 Juin 2023', '2023-05-18', 'organisatrice' ), 4 ),
	'article à la corbeille' => array( sujet( 'RESTE 2 PLACES : Sortie Pen-Hir du 24 au 28 septembre 2025', '2025-09-04', 'organisateur' ), 5 ),
	'mêmes dates, autre auteur' => array( sujet( 'Sortie vélo-grimpe dans le Verdon - du 12 au 20 septembre 2026 - 1 PLACE RESTANTE', '2026-08-01', 'autre' ), 0 ),
	'même auteur, autres dates' => array( sujet( 'Sortie V12/C13 sur un weekend à Cormot 22/23 avril', '2023-04-13', 'grimpeur' ), 0 ),
	"même sortie l'année suivante" => array( sujet( 'Sortie Céüse du 05 au 11 juillet', '2027-03-01', 'organisateur' ), 0 ),
	'récapitulatif sans dates dans son titre' => array( sujet( 'Sortie à Presles du 26 février au 1er mars 2027', '2026-12-06', 'agenda' ), 0 ),
	'sujet sans dates dans son titre' => array( sujet( 'Sortie Grandes voies dans les Gorges du Destel ouverte aux débutants', '2026-03-08', 'organisateur' ), 0 ),
	'brouillon inachevé (auto-draft)' => array( sujet( 'Sortie couenne à Seynes du 10 au 13 décembre - complet', '2026-11-25', 'inacheve' ), 0 ),
);

$echecs = 0;
foreach ( $cas as $nom => list( $sujet, $attendu ) ) {
	$obtenu = cimes_19_forum_reprise( $sujet );
	if ( $attendu !== $obtenu ) {
		++$echecs;
		echo "ÉCHEC : $nom : article $obtenu au lieu de $attendu\n";
	}
}
echo 'reprises : ' . ( count( $cas ) - $echecs ) . " cas bons, $echecs en échec\n";
exit( $echecs ? 1 : 0 );
