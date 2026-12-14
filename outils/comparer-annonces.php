<?php
/**
 * Comparer les annonces du forum aux articles du site, pour améliorer l'import (extension Cimes 19,
 * cimes-19-extension/inc/annonces-forum.php).
 *
 * Pour chaque sujet des catégories lues par l'import (Réglages > Cimes 19, toutes les pages), l'outil (si la clé n'a pas le droit de lire
 * les listes de sujets : pour chaque sujet du forum dont un article du site donne le lien) :
 * - retrouve l'article du site qui lui correspond, s'il existe (n° du sujet noté par WP Discourse, lien vers ce seul
 *   sujet dans le texte, ou même titre ; jamais un brouillon fait par l'import) ;
 * - simule le brouillon que ferait l'import (rien n'est enregistré ni téléchargé) ;
 * - compare : titre, dates de l'agenda, image (ou photo du lieu devinée), ressemblance du texte (et montre les catégories
 *   et l'auteur choisis à la main).
 * Il recense aussi les éléments HTML du forum (balise.classe) et les rubriques des annonces (intertitres, débuts de
 * ligne en gras : « Lieu », « Prix »…), pour voir ce qui pourrait encore être repris automatiquement.
 *
 * À lancer sur une copie de test, extension Cimes 19 active et connexion au forum réglée (Discourse > Connection) :
 *   wp eval-file - < comparer-annonces.php                  tableau de toutes les annonces + bilan
 *   wp eval-file - 5889 < comparer-annonces.php             détail d'une annonce (n° du sujet) : texte du brouillon
 *                                                            et de l'article, l'un sous l'autre
 * Les réponses du forum sont gardées un jour en cache (transients « c19_comparer_… ») : relancer ne le sollicite pas.
 * Pour les relire : wp transient delete --all
 */

if ( ! function_exists( 'cimes_19_forum_preparer' ) ) {
	WP_CLI::error( "L'extension Cimes 19 (avec inc/annonces-forum.php) n'est pas active." );
}
$connexion = cimes_19_forum_connexion();
if ( is_wp_error( $connexion ) ) {
	WP_CLI::error( $connexion->get_error_message() );
}

// Réponse du forum (ou erreur), gardée un jour en cache.
function c19_comparer_lire( $chemin ) {
	$cle    = 'c19_comparer_' . md5( $chemin );
	$valeur = get_transient( $cle );   // gardé en JSON échappé : la base du site (utf8 à 3 octets) refuse les émojis
	$valeur = false === $valeur ? false : json_decode( $valeur, true );
	if ( false === $valeur ) {
		$valeur = cimes_19_forum_lire( $chemin );
		if ( is_wp_error( $valeur ) ) {
			return $valeur;
		}
		set_transient( $cle, wp_json_encode( $valeur ), DAY_IN_SECONDS );
		usleep( 300000 );   // ne pas presser le forum
	}
	return $valeur;
}

function c19_comparer_texte( $html ) {   // texte seul, espaces réduits
	return trim( preg_replace( '/\s+/u', ' ', html_entity_decode( wp_strip_all_tags( str_replace( array( '<br>', '</p>', '</li>', '</h' ), array( "\n", "\n", "\n", "\n</h" ), $html ) ), ENT_QUOTES, 'UTF-8' ) ) );
}

// 1. Sujets des catégories, toutes pages
$sujets = array();
foreach ( cimes_19_reglage( 'forum_categories' ) as $categorie ) {
	for ( $page = 0; $page < 30; $page++ ) {
		$liste = c19_comparer_lire( '/c/' . $categorie . '.json?page=' . $page );
		if ( is_wp_error( $liste ) ) {
			WP_CLI::warning( 'liste des annonces refusée (' . $liste->get_error_message() . ') : sujets pris dans les liens des articles du site.' );
			$sujets = null;
			break 2;
		}
		foreach ( $liste['topic_list']['topics'] ?? array() as $s ) {
			if ( (int) ( $s['category_id'] ?? 0 ) === $categorie ) {
				$sujets[ (int) $s['id'] ] = $s;
			}
		}
		if ( empty( $liste['topic_list']['more_topics_url'] ) || empty( $liste['topic_list']['topics'] ) ) {
			break;
		}
	}
}
// 2. Articles du site (sauf les brouillons faits par l'import lui-même : rien à comparer) : titre → article ; sans
// liste, les sujets dont un article donne le lien ou le n° (quelle que soit leur catégorie)
$statuts   = array( 'publish', 'draft', 'pending', 'future', 'private' );
$importe   = fn( $article ) => (bool) get_post_meta( $article, '_c19_forum_sujet', true );
$motif     = cimes_19_forum_motif_sujet( $connexion['url'] );
$par_titre = array();
$lies      = array();
foreach ( get_posts( array( 'post_type' => 'post', 'post_status' => $statuts, 'numberposts' => -1 ) ) as $p ) {
	if ( $importe( $p->ID ) ) {
		continue;
	}
	$par_titre[ cimes_19_forum_titre_simple( $p->post_title ) ] = $p->ID;
	preg_match_all( $motif, $p->post_content, $r );
	$lies += array_fill_keys( array_map( 'intval', array_merge( $r[1], array( get_post_meta( $p->ID, 'discourse_topic_id', true ) ) ) ), array() );
}
unset( $lies[0] );
$sujets = $sujets ?? $lies;
krsort( $sujets );

$detail   = isset( $args[0] ) ? (int) $args[0] : 0;
$bilan    = array();
$compter  = function ( $cle, $nombre = 1 ) use ( &$bilan ) {
	$bilan[ $cle ] = ( $bilan[ $cle ] ?? 0 ) + $nombre;
};
$elements = array();
$rubriques = array();
$lignes   = array();
foreach ( array_keys( $sujets ) as $id ) {
	if ( $detail && $detail !== $id ) {
		continue;
	}
	$sujet = c19_comparer_lire( '/t/' . $id . '.json' );
	if ( is_wp_error( $sujet ) || empty( $sujet['category_id'] ) ) {
		continue;   // sujet supprimé ou inaccessible, ou message privé (sans catégorie) : ignoré
	}
	$message = $sujet['post_stream']['posts'][0] ?? array();
	if ( 1 !== (int) ( $message['post_number'] ?? 0 ) ) {
		continue;
	}
	// recensement du HTML du forum et des rubriques
	$racine = Cimes_19_Forum_Blocs::charger( $message['cooked'] ?? '' );
	foreach ( $racine->getElementsByTagName( '*' ) as $el ) {
		$signature = strtolower( $el->nodeName ) . ( $el->getAttribute( 'class' ) ? '.' . implode( '.', preg_split( '/\s+/', trim( $el->getAttribute( 'class' ) ) ) ) : '' );
		$elements[ $signature ] = ( $elements[ $signature ] ?? 0 ) + 1;
	}
	foreach ( ( new DOMXPath( $racine->ownerDocument ) )->query( '//h1|//h2|//h3|//h4|//h5|//h6|//p/strong[1][not(preceding-sibling::text()[normalize-space()])]|//li/strong[1][not(preceding-sibling::text()[normalize-space()])]' ) as $el ) {
		$r = trim( preg_replace( '/[\s:?!.]+$/u', '', mb_strtolower( trim( $el->textContent ) ) ) );
		if ( '' !== $r && mb_strlen( $r ) < 40 ) {
			$rubriques[ $r ] = ( $rubriques[ $r ] ?? 0 ) + 1;
		}
	}

	// article du site : n° du sujet noté par WP Discourse ou lien vers ce seul sujet, sinon même titre
	$annonce = cimes_19_forum_preparer( $sujet, $connexion, 0 );
	$titre   = cimes_19_forum_titre_simple( $annonce['titre'] );
	$trouves = array_filter(
		cimes_19_forum_articles_du_sujet( $id, $connexion ),
		fn( $article ) => ! $importe( $article ) && in_array( get_post_status( $article ), $statuts, true ),
		ARRAY_FILTER_USE_KEY
	);
	$par_nom = $par_titre[ cimes_19_forum_titre_simple( $sujet['title'] ) ] ?? 0;
	uksort( $trouves, fn( $x, $y ) => strcmp( get_post_field( 'post_date', $y ), get_post_field( 'post_date', $x ) ) );   // le plus récent
	$trouve  = $trouves ? array( array_key_first( $trouves ), reset( $trouves ) ) : ( $par_nom ? array( $par_nom, 'titre' ) : null );
	$ligne   = array(
		'sujet'  => $id,
		'forum'  => (int) $sujet['category_id'],
		'cree'   => substr( $sujet['created_at'] ?? '', 0, 10 ),
		'titre'  => mb_substr( $annonce['titre'], 0, 60 ),
		'dates'  => $annonce['dates'] ? substr( $annonce['dates'][0], 0, 10 ) . '>' . substr( $annonce['dates'][1], 5, 5 ) : '-',
		'images' => count( $annonce['images'] ) . ( $annonce['photo'] ? ' + ' . basename( get_attached_file( $annonce['photo'] ) ) : '' ),
		'cat'    => '',
		'pseudo' => $annonce['pseudo'],
		'auteur' => '',
	);
	if ( $trouve ) {
		$a      = get_post( $trouve[0] );
		$cats   = wp_get_post_categories( $a->ID, array( 'fields' => 'slugs' ) );
		$debut  = substr( (string) get_post_meta( $a->ID, 'event_begin', true ), 0, 10 );
		$dates  = $debut ? $debut . '>' . substr( (string) get_post_meta( $a->ID, 'event_end', true ), 5, 5 ) : '-';
		similar_text( c19_comparer_texte( $annonce['texte'] ), c19_comparer_texte( $a->post_content ), $pourcent );
		$ecarts = array();
		if ( cimes_19_forum_titre_simple( $a->post_title ) !== $titre ) {
			$ecarts[] = 'titre';
		}
		$ligne['cat'] = implode( ',', array_diff( $cats, array( 'sortie', 'on-y-etait' ) ) );   // catégories ajoutées à la main
		if ( $dates !== $ligne['dates'] ) {
			$ecarts[] = "dates ($dates)";
		}
		if ( ! $debut ) {
			$compter( $annonce['dates'] ? 'dates en plus' : 'sans dates des deux côtés' );
		} elseif ( ! $annonce['dates'] ) {
			$compter( 'dates manquantes' );
		} else {
			$compter( $dates === $ligne['dates'] ? 'dates identiques' : 'dates différentes' );
		}
		$photo = (int) get_post_thumbnail_id( $a );
		if ( $photo && ! $annonce['images'] ) {
			if ( $annonce['photo'] === $photo ) {
				$compter( 'photo devinée identique' );
			} else {
				$ecarts[] = 'photo (choisie ' . basename( get_attached_file( $photo ) ) . ')';
			}
		}
		$ligne['auteur'] = get_the_author_meta( 'user_login', $a->post_author );   // auteur choisi à la main
		$ligne['article'] = $a->ID . ' (' . $trouve[1] . ')';
		$ligne['texte']   = round( $pourcent ) . ' %';
		$ligne['écarts']  = $ecarts ? implode( ', ', $ecarts ) : 'aucun';
		foreach ( $ecarts as $e ) {
			$e = preg_replace( '/ \(.*$/', '', $e );
			$compter( 'photo' === $e && ! $annonce['photo'] ? 'photo non devinée' : $e );
		}
		$compter( 'articles trouvés' );
	} else {
		$ligne['article'] = '-';
		$ligne['texte']   = '';
		$ligne['écarts']  = '';
	}
	$compter( 'annonces' );
	$compter( 'annonces avec dates', $annonce['dates'] ? 1 : 0 );
	$compter( 'annonces avec image', $annonce['images'] ? 1 : 0 );
	$lignes[] = $ligne;

	if ( $detail ) {
		WP_CLI::line( "=== Brouillon simulé (sujet $id)\n" . $annonce['contenu'] );
		WP_CLI::line( "\nDates : " . json_encode( $annonce['dates'] ) . ' ; images : ' . implode( ' ', $annonce['images'] ) );
		if ( $trouve ) {
			WP_CLI::line( "\n=== Article {$trouve[0]} du site\n" . get_post( $trouve[0] )->post_content );
		}
	}
}

WP_CLI\Utils\format_items( 'table', $lignes, array( 'sujet', 'forum', 'cree', 'titre', 'dates', 'images', 'pseudo', 'article', 'cat', 'auteur', 'texte', 'écarts' ) );
if ( ! $detail ) {
	WP_CLI::line( "\nBilan : " . implode( ' ; ', array_map( fn( $k, $v ) => "$k $v", array_keys( $bilan ), $bilan ) ) );
	arsort( $elements );
	WP_CLI::line( "\nÉléments HTML du forum (nombre) : " . implode( '  ', array_map( fn( $k, $v ) => "$k=$v", array_keys( $elements ), $elements ) ) );
	arsort( $rubriques );
	WP_CLI::line( "\nRubriques les plus fréquentes : " . implode( '  ', array_map( fn( $k, $v ) => "« $k »=$v", array_keys( array_slice( $rubriques, 0, 60 ) ), array_slice( $rubriques, 0, 60 ) ) ) );
}
