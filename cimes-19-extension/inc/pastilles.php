<?php
/**
 * Pastilles de filtre d'Actus & sorties : au-dessus des cartes de la page d'adresse « news » et des pages de catégorie
 * (et d'étiquette).
 *
 * Les pastilles sont un menu, « Pastilles Actus & sorties », à modifier dans Apparence > Éditeur > Navigation,
 * comme le menu principal :
 * - un lien (vers une catégorie, ou vers la page Actus & sorties pour « Tout ») = une pastille, avec le texte du lien ;
 * - un sous-menu = un groupe de pastilles (ex. « Le club », « Les sorties ») : un trait le sépare de ce qui précède ;
 *   son nom n'est pas affiché, il est transmis aux lecteurs d'écran (sauf par d'anciennes versions de Safari) ;
 *   si le sous-menu a lui-même un lien, ou contient un autre sous-menu, toutes ces pastilles restent dans le groupe ;
 * - l'ordre du menu est l'ordre des pastilles.
 * Le cache est vidé tout seul quand on enregistre un menu (inc/cache.php). Le menu retient le numéro de chaque
 * catégorie : une catégorie supprimée perd sa pastille, et une catégorie recréée doit être ajoutée de nouveau au menu.
 *
 * Ce menu est créé une seule fois, à la première visite de l'administration (réglage « c19_pastilles_creees ») :
 * s'il est supprimé, il n'est pas recréé et la barre disparaît. Il est retrouvé par son adresse interne
 * « pastilles-actus-sorties », qui ne change pas quand on renomme le menu.
 *
 * Affichage : la composition patterns/filtres-actu.php du thème place un groupe vide (classe c19-filtres-actu) dans
 * page-news.html et archive.html ; au moment d'afficher la page, le filtre en bas de ce fichier le remplit. La pastille
 * de la page affichée est marquée aria-current="page" : le style.css du thème (section 7) la met en évidence, un
 * lecteur d'écran l'annonce « page actuelle ».
 */

defined( 'ABSPATH' ) || exit;

const CIMES_19_PASTILLES = 'pastilles-actus-sorties';

// Le menu des pastilles, ou null s'il n'existe pas ou n'est pas publié. WordPress garde la réponse en mémoire, et
// l'oublie dès qu'un contenu est enregistré.
function cimes_19_pastilles_menu() {
	$menu = get_page_by_path( CIMES_19_PASTILLES, OBJECT, array( 'wp_navigation' ) );
	return ( $menu && 'publish' === $menu->post_status ) ? $menu : null;
}

// Contenu de départ du menu : « Tout », puis deux groupes. Une catégorie introuvable est sautée.
function cimes_19_pastilles_depart() {
	$lien   = function ( $adresse, $texte ) {
		$categorie = get_category_by_slug( $adresse );
		return $categorie ? get_comment_delimited_block_content(
			'core/navigation-link',
			array( 'label' => $texte, 'type' => 'category', 'id' => $categorie->term_id, 'url' => get_category_link( $categorie ), 'kind' => 'taxonomy' ),
			''
		) : '';
	};
	$groupe = fn( $titre, ...$liens ) => get_comment_delimited_block_content( 'core/navigation-submenu', array( 'label' => $titre ), implode( '', $liens ) );
	$actu   = get_page_by_path( 'news' );
	$tout   = $actu ? get_comment_delimited_block_content(
		'core/navigation-link',
		array( 'label' => 'Tout', 'type' => 'page', 'id' => $actu->ID, 'url' => get_permalink( $actu ), 'kind' => 'post-type' ),
		''
	) : '';
	return implode(
		"\n",
		array_filter(
			array(
				$tout,
				$groupe( 'Le club', $lien( 'vie-du-club', 'Vie du club' ), $lien( 'fsgt', 'FSGT' ), $lien( 'formation', 'Formation' ), $lien( 'fontainebleau', 'Bleau' ), $lien( 'divers', 'Divers' ) ),
				$groupe( 'Les sorties', $lien( 'sortie', 'Sorties' ), $lien( 'on-y-etait', 'On y était' ), $lien( 'recit-de-sortie', 'Récits' ) ),
			)
		)
	);
}

// Création du menu, une seule fois, par un administrateur (première visite de l'administration).
// add_option sert de verrou : il échoue si le réglage existe déjà, même quand deux pages de l'administration
// s'ouvrent en même temps. Si la création échoue, le réglage est retiré : nouvel essai à la visite suivante.
function cimes_19_pastilles_creer() {
	if ( ! current_user_can( 'edit_theme_options' ) || ! add_option( 'c19_pastilles_creees', 1 ) ) {
		return;
	}
	if ( cimes_19_pastilles_menu() ) {
		return;
	}
	$id = wp_insert_post(
		wp_slash(   // wp_insert_post retire une barre oblique : le contenu (&…) doit en avoir une de plus
			array(
				'post_type'    => 'wp_navigation',
				'post_status'  => 'publish',
				'post_title'   => 'Pastilles Actus & sorties',
				'post_name'    => CIMES_19_PASTILLES,
				'post_content' => cimes_19_pastilles_depart(),
			)
		)
	);
	if ( ! $id ) {
		delete_option( 'c19_pastilles_creees' );
	}
}
add_action( 'admin_init', 'cimes_19_pastilles_creer' );

// Une pastille : lien vers une catégorie, une étiquette ou une page, à l'adresse actuelle (même si celle-ci a changé
// depuis l'ajout au menu), marqué s'il mène à la page affichée ; un autre lien est repris tel quel.
// Catégorie ou page supprimée, ou lien sans adresse (sous-menu simple) : pas de pastille.
function cimes_19_pastille( $reglages ) {
	$texte = trim( wp_strip_all_tags( $reglages['label'] ?? '' ) );
	$id    = (int) ( $reglages['id'] ?? 0 );
	$type  = $reglages['kind'] ?? '';
	$url   = $reglages['url'] ?? '';
	$ici   = false;
	if ( $id && 'taxonomy' === $type ) {
		$terme = get_term( $id );
		if ( ! $terme instanceof WP_Term ) {
			return '';
		}
		$url = get_term_link( $terme );
		$ici = ( is_category() || is_tag() || is_tax() ) && get_queried_object_id() === $id;
	} elseif ( $id && 'post-type' === $type ) {
		if ( 'publish' !== get_post_status( $id ) ) {
			return '';
		}
		$url = get_permalink( $id );
		$ici = is_singular() && get_queried_object_id() === $id;
	}
	if ( '' === $texte || ! $url || is_wp_error( $url ) ) {
		return '';
	}
	return sprintf(
		'<a href="%s"%s%s>%s</a>',
		esc_url( $url ),
		$ici ? ' aria-current="page"' : '',
		empty( $reglages['opensInNewTab'] ) ? '' : ' target="_blank" rel="noopener"',   // case « Ouvrir dans un nouvel onglet »
		esc_html( $texte )
	);
}

// Pastilles d'un bloc du menu : un lien donne sa pastille ; un sous-menu donne celle de son propre lien s'il en a un,
// puis celles de tout ce qu'il contient, y compris un sous-menu placé dedans (par exemple après « Ajouter un lien de
// sous-menu » sur une pastille d'un groupe). Les autres blocs ne donnent rien.
function cimes_19_pastilles_de( $bloc ) {
	if ( ! in_array( $bloc['blockName'], array( 'core/navigation-link', 'core/navigation-submenu' ), true ) ) {
		return '';
	}
	return cimes_19_pastille( $bloc['attrs'] ) . implode( '', array_map( 'cimes_19_pastilles_de', $bloc['innerBlocks'] ) );
}

// La barre entière : les pastilles du menu, chaque sous-menu de premier niveau formant un groupe.
function cimes_19_pastilles_html() {
	$menu = cimes_19_pastilles_menu();
	$html = '';
	foreach ( $menu ? parse_blocks( $menu->post_content ) : array() as $bloc ) {
		$liens = cimes_19_pastilles_de( $bloc );
		if ( $liens && 'core/navigation-submenu' === $bloc['blockName'] ) {
			$titre = trim( wp_strip_all_tags( $bloc['attrs']['label'] ?? '' ) );
			$liens = sprintf( '<div class="c19-filtres__groupe" role="group"%s>%s</div>', $titre ? ' aria-label="' . esc_attr( $titre ) . '"' : '', $liens );
		}
		$html .= $liens;
	}
	return $html ? '<nav class="c19-filtres" aria-label="Rubriques">' . $html . '</nav>' : '';
}

// Remplissage du groupe c19-filtres-actu, seulement sur la page « news » et les pages de catégorie ou d'étiquette
// (pas sur les archives par mois ou par auteur).
add_filter(
	'render_block_core/group',
	function ( $html, $block ) {
		if ( ! str_contains( $block['attrs']['className'] ?? '', 'c19-filtres-actu' ) ) {
			return $html;
		}
		$pastilles = ( is_page( 'news' ) || is_category() || is_tag() || is_tax() ) ? cimes_19_pastilles_html() : '';
		// les pastilles juste après la balise d'ouverture du groupe
		return $pastilles ? preg_replace_callback( '/^\s*<div[^>]*>/', fn( $m ) => $m[0] . $pastilles, $html, 1 ) : '';
	},
	10,
	2
);
