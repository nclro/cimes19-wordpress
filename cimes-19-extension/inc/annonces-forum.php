<?php
/**
 * Annonces du forum FSGT : à l'intervalle choisi (toutes les heures au départ), le site lit les catégories du forum
 * choisies (au départ Cimes 19 > Sorties > Annonces
 * (https://forum.montagne-escalade-fsgt.org/c/cimes-19/sorties/annonces/35) et Interclubs > Sorties ouvertes à tous
 * les clubs (https://forum.montagne-escalade-fsgt.org/c/interclubs/sorties-interclubs/53)) et fait de chaque
 * nouvelle annonce (le 1er message du sujet) un article BROUILLON de la catégorie « Sorties » (adresse « sortie »), à
 * relire puis publier à la main (Articles > Brouillons ; « Annonce du forum (pseudo) » est écrit à côté du titre dans
 * la liste).
 *
 * Le brouillon contient :
 * - le titre du sujet (avec l'année si le titre donne des dates sans elle, comme le fait l'équipe) et le texte de
 *   l'annonce, mis en blocs (paragraphes, intertitres, listes, citations, images, tableaux, vidéos YouTube) ; les
 *   pièces jointes (PDF…) sont copiées dans la Médiathèque ; les ancres vides des intertitres, les mentions (@pseudo)
 *   et les aperçus de liens sont simplifiés ; les émojis du forum et les icônes (48 px au plus, comme celle
 *   d'un lien Google Docs) restent de petites images du forum dans le texte (comme dans un copier-coller), un émoji
 *   ordinaire collé en image (« 🎿 » dessiné par Google) redevient du texte ; une lettre
 *   d'information collée dans le forum (mise en page en tableaux d'une colonne) redevient du texte et des images ;
 * - les images de l'annonce, copiées dans la Médiathèque (25 Mo au plus par fichier, CIMES_19_FORUM_TAILLE_MAX ; au-delà
 *   ou en cas d'échec, l'image reste sur le forum) ; la première devient l'image mise en avant. Sans image dans
 *   l'annonce : une photo du lieu déjà utilisée pour une sortie (« Calanques.jpeg »…), voir
 *   cimes_19_forum_photo_du_lieu ;
 * - les dates de la sortie dans l'agenda (encadré d'Event Post) : celles de l'évènement du forum (jusqu'à la fin donnée
 *   par le titre si l'évènement n'a été saisi que sur le premier jour de la sortie), sinon celles du titre
 *   (« du 6 au 13 février 2027 », « 22-24 janvier », « 09/04 - 12/04 »…), sinon la 1re plage de dates du texte :
 *   À VÉRIFIER avant de publier (sans année, c'est la prochaine fois que tombe la date) ;
 * - pas d'auteur (le thème ne l'affiche pas ; on peut en choisir un avant de publier) : le pseudo du forum de la
 *   personne qui a posté l'annonce est gardé dans le champ caché « _c19_forum_pseudo » et écrit dans la liste ;
 * - à la fin, un lien « Inscriptions et questions sur le forum FSGT → » vers le sujet (pour les membres connectés).
 * Une annonce modifiée ensuite sur le forum n'est pas mise à jour dans le brouillon.
 *
 * Chaque annonce n'est importée qu'une fois : le numéro du sujet est gardé dans l'article (champ caché
 * « _c19_forum_sujet ») et dans la liste des sujets déjà vus (réglage « c19_annonces_forum ») : un brouillon supprimé
 * ne revient pas. Une annonce qui a déjà son article n'est pas importée : article recopié à la main (il donne le lien
 * du sujet, et d'aucun autre : un récapitulatif qui cite plusieurs annonces n'en bloque aucune), ou sortie envoyée sur
 * le forum par le site lui-même avec WP Discourse, de la 1.5.3 à la 1.5.8 du thème (champ « discourse_topic_id » de
 * l'article). Une reprise d'une annonce déjà importée n'est pas importée non plus : même auteur et mêmes dates dans le
 * titre (« … - 1 place restante », sortie du club reprise dans les sorties interclubs ; voir cimes_19_forum_reprise).
 * Au tout premier passage réussi, seules les annonces des 30 derniers jours sont prises
 * (CIMES_19_FORUM_PREMIER_PASSAGE) ; au plus 5 par passage, les suivantes viennent au passage d'après. Tant que son
 * brouillon n'est pas complet, l'article reste au statut interne « auto-draft », invisible dans l'administration : un
 * passage coupé net (copie d'images trop longue pour l'hébergeur) le laisse ainsi, il est effacé et l'annonce refaite
 * au passage suivant. Une annonce ratée à 5 passages (CIMES_19_FORUM_ESSAIS) est laissée de côté et signalée aux
 * administrateurs pendant 14 jours, pour ne pas bloquer les suivantes.
 *
 * Connexion : le forum est réservé aux membres. Le site s'y connecte avec les réglages de l'extension WP Discourse
 * (menu Discourse > Connection : adresse du forum, clé d'API, nom d'utilisateur). La clé doit avoir le droit de lire
 * les listes de sujets et les sujets (clé « lecture seule », ou portées « topics : read_lists » et « topics : read »).
 * Elle n'est envoyée qu'au forum, à son adresse exacte en https (jamais en suivant une redirection vers un autre site).
 *
 * En cas de problème (clé refusée ou expirée, forum en panne, catégorie introuvable…), rien n'est perdu : les annonces
 * seront prises au premier passage réussi ; une catégorie illisible n'empêche pas d'importer celles des autres. Le
 * problème est affiché aux administrateurs en haut de l'administration (tout de suite, ou si le forum ne répond
 * simplement pas, 2 heures après le 1er échec), avec un lien « Réessayer maintenant » ; s'il dure plus d'un jour, un courriel part une fois à l'adresse d'administration (Réglages > Général),
 * seulement depuis le vrai site (adresse cimes19.fr, CIMES_19_FORUM_VRAI_SITE : pas depuis une copie de test).
 *
 * Journal (Réglages > Cimes 19 > « Voir le journal », inc/journal.php) : chaque brouillon créé, chaque passage raté dès
 * le premier avec sa cause, les annonces sautées ou laissées de côté, les images pas copiées.
 *
 * Récupération activée ou non, intervalle et catégories du forum : Réglages > Cimes 19 (inc/reglages.php). Désactivée,
 * elle n'a plus de tâche planifiée ni d'avertissement dans l'administration ; réactivée, elle reprend aux annonces des
 * 30 derniers jours, pas à toutes celles publiées pendant la pause.
 *
 * Tâche planifiée WP-Cron « cimes_19_annonces_forum » (visible et lançable à la main avec l'extension WP Crontrol).
 * Elle part à la première visite qui fait travailler WordPress après l'heure prévue.
 */

defined( 'ABSPATH' ) || exit;

const CIMES_19_FORUM_PREMIER_PASSAGE = '30 days';   // annonces lues au tout premier passage réussi ; ensuite, la date de
                                                    // départ ne dépasse jamais « il y a 30 jours » (écrit en anglais)
const CIMES_19_FORUM_PAR_PASSAGE     = 5;           // annonces importées au plus à chaque passage
const CIMES_19_FORUM_ESSAIS          = 5;           // passages ratés sur une même annonce avant de la laisser de côté
const CIMES_19_FORUM_SIGNALEE        = 14 * DAY_IN_SECONDS;   // durée du signalement d'une annonce laissée de côté
const CIMES_19_FORUM_VERROU          = 'c19_annonces_forum_en_cours';   // verrou : un seul passage à la fois (réglage « ….lock »)
const CIMES_19_FORUM_TAILLE_MAX      = 25 * MB_IN_BYTES;   // image ou pièce jointe plus grosse : laissée sur le forum
const CIMES_19_FORUM_VRAI_SITE       = 'cimes19.fr';        // courriel d'alerte envoyé seulement depuis ce site
const CIMES_19_FORUM_ETAT            = 'c19_annonces_forum';   // réglage où le site note ce qu'il a fait

/**
 * Connexion au forum, lue dans les réglages de WP Discourse : adresse, clé d'API, nom d'utilisateur.
 */
function cimes_19_forum_connexion() {
	$reglages = (array) get_option( 'discourse_connect', array() );
	if ( empty( $reglages['url'] ) || empty( $reglages['api-key'] ) || empty( $reglages['publish-username'] ) ) {
		return new WP_Error( 'reglages', "la connexion au forum n'est pas réglée." );
	}
	if ( 'https' !== wp_parse_url( $reglages['url'], PHP_URL_SCHEME ) ) {
		return new WP_Error( 'reglages', "l'adresse du forum doit commencer par https:// (sinon la clé d'API partirait en clair)." );
	}
	return array(
		'url'     => untrailingslashit( $reglages['url'] ),
		'entetes' => array(
			'Api-Key'      => $reglages['api-key'],
			'Api-Username' => $reglages['publish-username'],
		),
	);
}

/**
 * Lit une page de l'API du forum (ex. « /t/5889.json ») : renvoie ses données, ou une erreur dont le code dit la cause
 * (reglages, cle, introuvable ; injoignable : panne passagère du forum ; reponse : erreur du forum, qui peut venir de
 * la page demandée elle-même).
 */
function cimes_19_forum_lire( $chemin ) {
	$connexion = cimes_19_forum_connexion();
	if ( is_wp_error( $connexion ) ) {
		return $connexion;
	}
	$adresse = $connexion['url'] . $chemin;
	for ( $sauts = 0; $sauts <= 3; $sauts++ ) {
		$reponse = wp_remote_get(
			$adresse,
			array(
				'timeout'     => 20,
				'redirection' => 0,   // redirections suivies ci-dessous, et seulement sur le forum : la clé ne part pas ailleurs
				'headers'     => $connexion['entetes'] + array( 'Accept' => 'application/json' ),
			)
		);
		if ( is_wp_error( $reponse ) ) {
			return new WP_Error( 'injoignable', 'le forum ne répond pas (' . $reponse->get_error_message() . ').' );
		}
		$code  = (int) wp_remote_retrieve_response_code( $reponse );
		$suite = cimes_19_forum_adresse( wp_remote_retrieve_header( $reponse, 'location' ), $connexion['url'] );
		// « /c/35.json » renvoie vers l'adresse complète de la catégorie (« /c/cimes-19/sorties/annonces/35.json »)
		if ( $code < 300 || $code >= 400 || ! cimes_19_forum_sur_le_forum( $suite, $connexion['url'] ) ) {
			break;
		}
		$adresse = $suite;
	}
	if ( 401 === $code || 403 === $code ) {
		return new WP_Error( 'cle', "le forum refuse la clé d'API (erreur $code) : clé expirée ou supprimée, ou qui n'a pas le droit de lire les annonces." );
	}
	if ( 404 === $code ) {
		return new WP_Error( 'introuvable', "le forum ne trouve pas la page $chemin (erreur 404)." );
	}
	if ( 429 === $code ) {
		return new WP_Error( 'injoignable', 'le forum demande de patienter (erreur 429, trop de demandes).' );
	}
	if ( in_array( $code, array( 502, 503, 504 ), true ) ) {   // forum en redémarrage ou surchargé
		return new WP_Error( 'injoignable', "le forum ne répond pas pour l'instant (erreur $code)." );
	}
	if ( 200 !== $code ) {   // erreur 500 ou autre : peut venir de la page demandée elle-même
		return new WP_Error( 'reponse', "le forum ne répond pas normalement (erreur $code)." );
	}
	$donnees = json_decode( wp_remote_retrieve_body( $reponse ), true );
	if ( ! is_array( $donnees ) ) {
		return new WP_Error( 'reponse', 'le forum a renvoyé une réponse illisible.' );
	}
	return $donnees;
}

// Adresse complète : le forum donne parfois « /t/… » ou « //forum… » ; en-tête « Location » en double : le dernier.
function cimes_19_forum_adresse( $adresse, $forum ) {
	$adresse = trim( is_array( $adresse ) ? (string) end( $adresse ) : (string) $adresse );
	return str_starts_with( $adresse, '/' ) ? WP_Http::make_absolute_url( $adresse, $forum . '/' ) : $adresse;
}

// Nom d'un site, sans « www. » (« cimes19.fr »).
function cimes_19_forum_hote( $adresse ) {
	return preg_replace( '/^www\./', '', strtolower( (string) wp_parse_url( $adresse, PHP_URL_HOST ) ) );
}

// Titre réduit à ses lettres et chiffres, sans accents ni majuscules : pour comparer deux titres.
function cimes_19_forum_titre_simple( $titre ) {
	return preg_replace( '/[^a-z0-9]+/', '', strtolower( remove_accents( html_entity_decode( wp_strip_all_tags( $titre ), ENT_QUOTES, 'UTF-8' ) ) ) );
}

// L'adresse est-elle sur le forum (même protocole, même nom, même port) ? Seules ces adresses reçoivent la clé d'API.
function cimes_19_forum_sur_le_forum( $adresse, $forum ) {
	$a = wp_parse_url( $adresse );
	$f = wp_parse_url( $forum );
	if ( ! is_array( $a ) || ! is_array( $f ) || empty( $a['host'] ) ) {
		return false;
	}
	foreach ( array( 'scheme', 'host', 'port' ) as $partie ) {
		if ( strtolower( (string) ( $a[ $partie ] ?? '' ) ) !== strtolower( (string) ( $f[ $partie ] ?? '' ) ) ) {
			return false;
		}
	}
	return true;
}

// Ce que le site a déjà fait : date de départ (annonces plus anciennes ignorées ; 0 tant qu'aucun passage n'a lu la
// liste des annonces), sujets déjà vus (n° => date de création), essais ratés par annonce, annonces laissées de côté,
// problème en cours.
function cimes_19_forum_etat() {
	$etat = get_option( CIMES_19_FORUM_ETAT );
	if ( ! is_array( $etat ) ) {   // tout premier passage
		$etat = array(
			'depuis' => 0,
			'vus'    => array(),
		);
		add_option( CIMES_19_FORUM_ETAT, $etat, '', false );   // pas chargé à chaque page
	}
	return $etat;
}
// Sujet traité (importé, déjà sur le site, supprimé du forum…) : plus jamais repris. $cree : sa date de création ;
// $laisse : titre d'une annonce laissée de côté après CIMES_19_FORUM_ESSAIS passages ratés, signalée aux
// administrateurs (CIMES_19_FORUM_SIGNALEE).
function cimes_19_forum_noter_vu( $sujet, $cree, $laisse = null ) {
	$etat                        = cimes_19_forum_etat();
	$etat['vus'][ (int) $sujet ] = (int) $cree;
	unset( $etat['essais'][ $sujet ] );
	if ( null !== $laisse ) {
		$etat['laisses'][] = array( 'sujet' => (int) $sujet, 'titre' => $laisse, 'quand' => time() );
	}
	$etat['laisses'] = cimes_19_forum_laisses( $etat );
	update_option( CIMES_19_FORUM_ETAT, $etat, false );
}
// Annonces laissées de côté encore signalées.
function cimes_19_forum_laisses( $etat ) {
	return array_values( array_filter( $etat['laisses'] ?? array(), fn( $l ) => $l['quand'] > time() - CIMES_19_FORUM_SIGNALEE ) );
}
// Passage réussi : la date de départ avance, sans dépasser ni la plus ancienne annonce encore en attente ($en_attente :
// n° => date de création), ni « il y a 30 jours » (marge : annonce déplacée dans la catégorie ou rendue visible après
// coup), et les sujets plus anciens sont oubliés : chaque passage ne relit que la 1re page de la liste, ou deux.
function cimes_19_forum_avancer( $en_attente ) {
	$etat           = cimes_19_forum_etat();
	$marge          = strtotime( '-' . CIMES_19_FORUM_PREMIER_PASSAGE );
	$etat['depuis'] = max( $etat['depuis'], min( array_merge( array( $marge ), $en_attente ) ) );
	$etat['vus']    = array_filter( $etat['vus'], fn( $cree ) => $cree >= $etat['depuis'] );
	update_option( CIMES_19_FORUM_ETAT, $etat, false );
}
// Un essai de plus (ou de moins, $pas = -1) sur une annonce ; noté AVANT de la traiter, pour compter aussi un passage
// coupé net en pleine copie d'images. Renvoie le nombre d'essais.
function cimes_19_forum_noter_essai( $sujet, $pas = 1 ) {
	$etat                     = cimes_19_forum_etat();
	$essais                   = ( $etat['essais'][ $sujet ] ?? 0 ) + $pas;
	$etat['essais'][ $sujet ] = $essais;
	if ( $essais <= 0 ) {
		unset( $etat['essais'][ $sujet ] );
	}
	update_option( CIMES_19_FORUM_ETAT, $etat, false );
	return $essais;
}

/**
 * Un passage : lit la liste des sujets des catégories et importe les nouveaux. Renvoie le nombre de brouillons créés,
 * ou une erreur. Lancé par la tâche planifiée et par « Réessayer maintenant ».
 */
function cimes_19_forum_recuperer() {
	require_once ABSPATH . 'wp-admin/includes/class-wp-upgrader.php';   // verrou de WordPress, celui de ses mises à jour
	if ( ! WP_Upgrader::create_lock( CIMES_19_FORUM_VERROU, 30 * MINUTE_IN_SECONDS ) ) {   // pris d'un coup : pas de course
		return new WP_Error( 'en_cours', 'un passage est déjà en cours.' );   // pas un problème : non noté
	}
	$en_panne = isset( cimes_19_forum_etat()['erreur'] );
	$resultat = cimes_19_forum_importer();
	WP_Upgrader::release_lock( CIMES_19_FORUM_VERROU );
	cimes_19_forum_noter_resultat( $resultat );
	if ( $en_panne && ! is_wp_error( $resultat ) ) {
		cimes_19_forum_journal( 'info', 'Les annonces du forum sont de nouveau récupérées.' );
	}
	return $resultat;
}
add_action( 'cimes_19_annonces_forum', 'cimes_19_forum_recuperer' );

function cimes_19_forum_journal( $niveau, $message, $article = 0 ) {
	cimes_19_extension_noter( $niveau, 'Annonces du forum', ucfirst( $message ), $article );   // inc/journal.php
}

// Prolonge le verrou : 30 minutes à partir de maintenant (à chaque annonce et à chaque copie de fichier).
function cimes_19_forum_verrouiller() {
	update_option( CIMES_19_FORUM_VERROU . '.lock', time(), false );
}

function cimes_19_forum_importer() {
	$sorties = get_category_by_slug( 'sortie' );
	if ( ! $sorties ) {
		return new WP_Error( 'site', "la catégorie « Sorties » (adresse « sortie ») n'existe plus sur le site." );
	}
	$connexion = cimes_19_forum_connexion();
	if ( is_wp_error( $connexion ) ) {
		return $connexion;
	}
	if ( function_exists( 'set_time_limit' ) ) {
		set_time_limit( 600 );   // copies d'images : plus que les 30 s habituelles d'une page
	}
	cimes_19_forum_effacer_inacheves();
	$etat           = cimes_19_forum_etat();
	$etat['depuis'] = $etat['depuis'] ?: strtotime( '-' . CIMES_19_FORUM_PREMIER_PASSAGE );   // aucun passage réussi encore
	$nouveaux = array();
	$titres   = array();
	// sujets de chaque catégorie du plus récent au plus ancien, page par page (30 par page), jusqu'aux sujets plus
	// anciens que la date de départ : rien n'est manqué, même après une longue panne. Date de départ et sujets vus sont
	// communs aux catégories : un n° de sujet est unique sur tout le forum. Une catégorie illisible (supprimée, réservée
	// à un groupe…) n'empêche pas de lire les autres.
	$categories = cimes_19_reglage( 'forum_categories' );   // numéros du forum, pas du site
	$illisibles = array();   // n° de catégorie => erreur
	foreach ( $categories as $categorie ) {
		for ( $page = 0; $page < 20; $page++ ) {
			$liste = cimes_19_forum_lire( '/c/' . $categorie . '.json?order=created&ascending=false&page=' . $page );
			if ( is_wp_error( $liste ) ) {
				$illisibles[ $categorie ] = $liste;
				break;
			}
			$sujets = $liste['topic_list']['topics'] ?? array();
			foreach ( $sujets as $sujet ) {
				$id   = (int) ( $sujet['id'] ?? 0 );
				$cree = strtotime( $sujet['created_at'] ?? '' );
				if ( ! $id || ! $cree || $cree < $etat['depuis'] || isset( $etat['vus'][ $id ] )
					|| (int) ( $sujet['category_id'] ?? 0 ) !== $categorie || empty( $sujet['visible'] ) ) {
					continue;   // trop ancien, déjà vu, d'une sous-catégorie ou masqué sur le forum
				}
				$nouveaux[ $id ] = $cree;
				$titres[ $id ]   = cimes_19_forum_sans_4_octets( (string) ( $sujet['title'] ?? '' ) );
			}
			if ( ! $sujets || empty( $liste['topic_list']['more_topics_url'] ) || strtotime( end( $sujets )['created_at'] ?? '' ) < $etat['depuis'] ) {
				break;
			}
		}
	}
	if ( count( $illisibles ) === count( $categories ) ) {
		return reset( $illisibles );   // rien n'a pu être lu : clé refusée, forum en panne…
	}
	asort( $nouveaux );   // les plus anciens d'abord
	$crees = 0;
	foreach ( array_slice( array_keys( $nouveaux ), 0, CIMES_19_FORUM_PAR_PASSAGE ) as $id ) {
		cimes_19_forum_verrouiller();
		$annonce = "annonce « $titres[$id] » (sujet n° $id)";   // pour le journal et les messages d'erreur
		$deja = cimes_19_forum_articles_du_sujet( $id, $connexion );
		if ( $deja ) {
			cimes_19_forum_noter_vu( $id, $nouveaux[ $id ] );
			cimes_19_forum_journal( 'info', "$annonce pas importée : déjà sur le site.", array_key_first( $deja ) );
			continue;
		}
		if ( cimes_19_forum_noter_essai( $id ) > CIMES_19_FORUM_ESSAIS ) {
			cimes_19_forum_noter_vu( $id, $nouveaux[ $id ], $titres[ $id ] );   // ratée à chaque passage : laissée de côté, signalée
			cimes_19_forum_journal( 'erreur', $annonce . ' laissée de côté après ' . CIMES_19_FORUM_ESSAIS . ' passages ratés : à recopier à la main si besoin.' );
			continue;
		}
		$sujet = cimes_19_forum_lire( '/t/' . $id . '.json' );
		if ( is_wp_error( $sujet ) && 'introuvable' === $sujet->get_error_code() ) {
			cimes_19_forum_noter_vu( $id, $nouveaux[ $id ] );   // supprimé entre-temps sur le forum
			cimes_19_forum_journal( 'info', "$annonce pas importée : le forum ne la trouve plus." );
			continue;
		}
		if ( is_wp_error( $sujet ) ) {   // passage arrêté : les annonces restantes seront prises au suivant
			if ( in_array( $sujet->get_error_code(), array( 'cle', 'injoignable' ), true ) ) {
				cimes_19_forum_noter_essai( $id, -1 );   // la clé ou une panne passagère du forum, pas l'annonce : essai non compté
				return $sujet;
			}
			return new WP_Error( $sujet->get_error_code(), "$annonce : " . $sujet->get_error_message() );
		}
		$reprise = cimes_19_forum_reprise( $sujet );   // reprise d'une annonce déjà sur le site : rien à créer
		$article = $reprise ? 0 : cimes_19_forum_brouillon( $sujet, $sorties->term_id, $connexion );
		if ( is_wp_error( $article ) ) {
			return new WP_Error( $article->get_error_code(), "$annonce : " . $article->get_error_message() );
		}
		cimes_19_forum_noter_vu( $id, $nouveaux[ $id ] );
		if ( $reprise ) {
			cimes_19_forum_journal( 'info', "$annonce pas importée : reprise d'une annonce déjà sur le site (même auteur, mêmes dates).", $reprise );
		} elseif ( $article ) {
			cimes_19_forum_journal( 'info', "$annonce importée en brouillon.", $article );
			++$crees;
		} else {
			cimes_19_forum_journal( 'erreur', "$annonce pas importée : le forum n'en donne plus le titre ou le 1er message." );
		}
	}
	if ( $illisibles ) {   // date de départ gardée : rien ne sera perdu de la catégorie illisible
		$categorie = array_key_first( $illisibles );
		return new WP_Error( $illisibles[ $categorie ]->get_error_code(), "catégorie $categorie du forum illisible, les autres sont lues : " . $illisibles[ $categorie ]->get_error_message() );
	}
	cimes_19_forum_avancer( array_slice( $nouveaux, CIMES_19_FORUM_PAR_PASSAGE, null, true ) );
	return $crees;
}

/**
 * Articles du site qui correspondent déjà à un sujet du forum, même à la corbeille : article importé (champ
 * « _c19_forum_sujet »), envoyé depuis le site par WP Discourse (champ « discourse_topic_id »), ou recopié à la main :
 * il donne alors le lien du sujet (« …/t/sortie-thaurac/5162 »), et d'aucun autre (un récapitulatif, fait à la main ou
 * importé, en cite plusieurs : il ne bloque aucune annonce). Renvoie n° de l'article => « champ » ou « lien ».
 */
function cimes_19_forum_articles_du_sujet( $sujet, $connexion ) {
	global $wpdb;
	$par_champ = get_posts(
		array(
			'post_type'   => 'post',
			'post_status' => array_diff( array_keys( get_post_stati() ), array( 'auto-draft' ) ),   // sauf inachevé
			'fields'      => 'ids',
			'numberposts' => -1,
			'meta_query'  => array(
				'relation' => 'OR',
				array( 'key' => '_c19_forum_sujet', 'value' => (string) $sujet ),
				array( 'key' => 'discourse_topic_id', 'value' => (string) $sujet ),
			),
		)
	);
	$articles = array_fill_keys( $par_champ, 'champ' );
	$motif    = cimes_19_forum_motif_sujet( $connexion['url'] );
	$avec     = $wpdb->get_results( $wpdb->prepare( "SELECT ID, post_content FROM $wpdb->posts WHERE post_type = 'post' AND post_status <> 'auto-draft' AND post_content LIKE %s", '%' . $wpdb->esc_like( '/' . (int) $sujet ) . '%' ) );
	foreach ( $avec as $article ) {
		preg_match_all( $motif, $article->post_content, $liens );
		if ( ! isset( $articles[ $article->ID ] ) && array_unique( $liens[1] ) === array( (string) $sujet ) ) {   // ce seul sujet
			$articles[ (int) $article->ID ] = 'lien';
		}
	}
	return $articles;
}

// Pseudo de l'auteur de l'annonce : celui gardé dans « _c19_forum_pseudo », et cherché là par cimes_19_forum_reprise.
function cimes_19_forum_pseudo( $sujet ) {
	return sanitize_user( $sujet['post_stream']['posts'][0]['username'] ?? '' );
}

/**
 * Reprise d'une annonce déjà importée (« 1 place restante », sortie du club reprise dans les sorties interclubs) : un
 * article importé du forum a le même auteur, et son titre donne les mêmes dates que celui du sujet. Les dates seules ne
 * suffisent pas (plusieurs sorties partent souvent le même week-end), ni celles du texte (un récapitulatif des sorties
 * en donne qui ne sont pas les siennes). Renvoie le n° de l'article, ou 0. Test : outils/tester-reprises.php.
 * shortcut: une annonce recopiée à la main (sans « _c19_forum_pseudo ») n'est pas reconnue, et sa reprise devient un
 * brouillon ; sans effet une fois passées les reprises des sorties recopiées avant la 1.2.0.
 */
function cimes_19_forum_reprise( $sujet ) {
	$pseudo = cimes_19_forum_pseudo( $sujet );
	$dates  = cimes_19_forum_dates( (string) ( $sujet['title'] ?? '' ), strtotime( $sujet['created_at'] ?? 'now' ) );
	if ( '' === $pseudo || ! $dates ) {
		return 0;
	}
	$articles = get_posts(
		array(
			'post_type'   => 'post',
			'post_status' => array_diff( array_keys( get_post_stati() ), array( 'auto-draft' ) ),   // même à la corbeille
			'numberposts' => -1,
			'meta_key'    => '_c19_forum_pseudo',
			'meta_value'  => $pseudo,
		)
	);
	foreach ( $articles as $article ) {
		if ( cimes_19_forum_dates( $article->post_title, strtotime( $article->post_date ) ) === $dates ) {
			return $article->ID;
		}
	}
	return 0;
}

// Motif d'un lien vers un sujet du forum (« …/t/sortie-thaurac/5162 » ou « …/t/5162 »), n° du sujet entre parenthèses.
// Le nom du sujet a au moins une lettre : « …/t/5162/3 » est le 3e message du sujet 5162.
function cimes_19_forum_motif_sujet( $forum ) {
	$nom = '[0-9]*[^0-9/"\'\s<>?\#][^/"\'\s<>?\#]*/';
	return '#' . preg_quote( (string) wp_parse_url( $forum, PHP_URL_HOST ), '#' ) . '/t/(?:' . $nom . ')?(\d+)(?![0-9])#i';
}

// Annonces restées à moitié faites (passage coupé net en pleine copie d'images : l'article est encore au statut
// « auto-draft ») : effacées en début de passage, avec les fichiers copiés pour elles ; l'annonce est refaite.
function cimes_19_forum_effacer_inacheves() {
	$restes = get_posts(
		array(
			'post_type'   => 'post',
			'post_status' => 'auto-draft',
			'numberposts' => -1,
			'fields'      => 'ids',
			'meta_key'    => '_c19_forum_sujet',
		)
	);
	foreach ( $restes as $article ) {
		cimes_19_forum_journal( 'erreur', '« ' . get_post_field( 'post_title', $article ) . ' » : brouillon resté inachevé (passage interrompu ou enregistrement refusé), effacé.' );
		foreach ( get_attached_media( '', $article ) as $media ) {
			wp_delete_attachment( $media->ID, true );
		}
		wp_delete_post( $article, true );
	}
}

/**
 * Crée le brouillon d'une annonce à partir du sujet lu sur le forum. Renvoie son numéro (0 si le sujet n'a plus son
 * 1er message), ou une erreur.
 */
function cimes_19_forum_brouillon( $sujet, $categorie, $connexion ) {
	$message = $sujet['post_stream']['posts'][0] ?? array();
	if ( 1 !== (int) ( $message['post_number'] ?? 0 ) || empty( $sujet['title'] ) ) {
		return 0;
	}
	$article = wp_insert_post(
		wp_slash(
			array(
				'post_type'     => 'post',
				'post_status'   => 'auto-draft',   // inachevé, invisible : devient un brouillon une fois complet
				'post_title'    => cimes_19_forum_sans_4_octets( $sujet['title'] ),
				'post_author'   => 0,   // aucun auteur : on en choisit un avant de publier, si besoin
				'post_category' => array( $categorie ),   // « Sorties » seulement : les autres catégories sont choisies à la main
				'meta_input'    => array( '_c19_forum_sujet' => (int) $sujet['id'] ),
			)
		),
		true
	);
	if ( is_wp_error( $article ) ) {
		return new WP_Error( 'site', "le brouillon n'a pas pu être créé (" . $article->get_error_message() . ').' );
	}
	$annonce = cimes_19_forum_preparer( $sujet, $connexion, $article );   // texte, images copiées, dates
	if ( $annonce['ratees'] ) {   // une seule ligne, la raison avant l'adresse, parfois très longue
		cimes_19_forum_journal( 'erreur', "« $annonce[titre] » : " . count( $annonce['ratees'] ) . ' image(s) ou pièce(s) jointe(s) pas copiée(s). La première (' . reset( $annonce['ratees'] ) . ') : ' . array_key_first( $annonce['ratees'] ), $article );
	}
	$photo   = $annonce['images'][0] ?? $annonce['photo'];   // 1re image de l'annonce, sinon photo du lieu
	if ( $photo ) {
		set_post_thumbnail( $article, $photo );
	}
	if ( $annonce['dates'] ) {
		update_post_meta( $article, 'event_begin', $annonce['dates'][0] );   // champs d'Event Post
		update_post_meta( $article, 'event_end', $annonce['dates'][1] );
	}
	// en dernier : un brouillon est toujours complet
	$enregistre = wp_update_post(
		wp_slash(
			array(
				'ID'           => $article,
				'post_status'  => 'draft',
				'post_title'   => cimes_19_forum_sans_4_octets( $annonce['titre'] ),
				'post_content' => cimes_19_forum_sans_4_octets( $annonce['contenu'] ),
				'meta_input'   => array( '_c19_forum_pseudo' => $annonce['pseudo'] ),
			)
		),
		true
	);
	if ( is_wp_error( $enregistre ) ) {   // reste inachevé : effacé et refait au passage suivant
		return new WP_Error( 'site', "le texte du brouillon n'a pas pu être enregistré (" . $enregistre->get_error_message() . ').' );
	}
	return $article;
}

// Caractères de 4 octets (texte en « gras Unicode » 𝗜𝗻𝗳𝗼𝘀 copié de Facebook, émojis récents…) écrits en entités : la
// base du site (utf8 à 3 octets) les refuse, et l'enregistrement échouerait.
function cimes_19_forum_sans_4_octets( $texte ) {
	return mb_encode_numericentity( $texte, array( 0x10000, 0x10FFFF, 0, 0x1FFFFF ), 'UTF-8' );   // « 😎 » => « &#128526; »
}

/**
 * Ce que devient une annonce sur le site : titre, pseudo du forum, texte en blocs (« texte » : sans le lien final vers
 * le forum, « contenu » : avec), images, dates de l'agenda. $article : n° du brouillon, auquel les images copiées sont
 * rattachées ; avec 0, simple simulation : rien n'est enregistré ni téléchargé, les images restent les adresses du forum
 * (outil de comparaison outils/comparer-annonces.php).
 */
function cimes_19_forum_preparer( $sujet, $connexion, $article = 0 ) {
	$message = $sujet['post_stream']['posts'][0] ?? array();
	$blocs   = new Cimes_19_Forum_Blocs( $connexion, $article );
	$contenu = $blocs->convertir( $message['cooked'] ?? '' );
	$adresse = $connexion['url'] . '/t/' . rawurlencode( $sujet['slug'] ?? 'sujet' ) . '/' . (int) $sujet['id'];
	$cree    = strtotime( $sujet['created_at'] ?? 'now' );
	$du_titre = cimes_19_forum_dates( $sujet['title'], $cree );
	$dates    = $blocs->evenement ?: ( $du_titre ?? cimes_19_forum_dates( html_entity_decode( wp_strip_all_tags( $message['cooked'] ?? '' ), ENT_QUOTES, 'UTF-8' ), $cree, false ) );
	// évènement saisi sur un seul jour, titre qui annonce plusieurs jours à partir du même (« du 4 au 9 juin ») :
	// la fin est celle du titre
	if ( $blocs->evenement && $du_titre && substr( $dates[0], 0, 10 ) === substr( $dates[1], 0, 10 )
		&& substr( $dates[0], 0, 10 ) === substr( $du_titre[0], 0, 10 ) && $du_titre[1] > $dates[1] ) {
		$dates[1] = $du_titre[1];
	}
	return array(
		'titre'      => cimes_19_forum_titre_avec_annee( $sujet['title'], $dates ),
		'pseudo'     => cimes_19_forum_pseudo( $sujet ),
		'texte'      => $contenu,
		'contenu'    => $contenu . "\n\n" . get_comment_delimited_block_content( 'core/paragraph', array(), "\n<p><a href=\"" . esc_url( $adresse ) . "\">Inscriptions et questions sur le forum FSGT →</a></p>\n" ),
		'images'     => $blocs->images,
		'ratees'     => $blocs->ratees,
		'photo'      => $blocs->images ? 0 : cimes_19_forum_photo_du_lieu( $sujet['title'] ),   // annonce sans image : photo du lieu
		'dates'      => $dates,
	);
}

/**
 * Dates d'une sortie lues dans un texte (le titre de l'annonce, sinon son texte) : « du 13 au 20 février 2027 »,
 * « 22-24 janvier 2027 », « du 26 décembre 2026 au 2 janvier 2027 », « 26 février-1er mars », « 10-11 et 17-18
 * octobre », « du 4 au 8 ou 9 juin » (du premier au dernier jour), « du 26 octobre (soir) au 2 novembre » ; dans le
 * titre seulement : « 09/04 - 12/04 », « 21/01 au 25/01/2026 », « 26 septembre 2026 », « 22/03/2026 ». Dans le texte
 * ($titre = false), seules les plages de dates écrites en lettres comptent (une date seule y est souvent une date
 * limite d'inscription). Les noms des jours (« du jeudi 10 au dimanche 13 ») sont ignorés. Sans année, c'est la
 * prochaine fois que tombe la date après la création du sujet ($reference). Renvoie le début et la fin au format
 * d'Event Post (« 2027-02-13 00:00:00 », sans heure), ou null si aucune date sûre.
 * Essayé sur les 485 sorties du site (11/2026) : mêmes dates que celles saisies à la main pour 65 sur 71 ; les autres
 * titres disaient « Toussaint », « Juillet et Août » ou annonçaient un report.
 */
function cimes_19_forum_dates( $texte, $reference, $titre = true ) {
	$noms = cimes_19_forum_mois();
	$t    = mb_strtolower( $texte );
	$t = preg_replace( '/\b(?:lundi|mardi|mercredi|jeudi|vendredi|samedi|dimanche)\s+/u', '', $t );
	$t = preg_replace( '/\b1er\b/u', '1', $t );
	$t = preg_replace( '/\s+/u', ' ', str_replace( '&', ' et ', $t ) );   // « les 22 & 23 septembre »
	$m   = cimes_19_forum_motif_mois();
	$an  = '(?: (\d{4}))?';
	$sep = '\s*(?:au|à|-|–|—|\/)\s*';
	$par = '(?: ?\([^)]*\)| soir| matin)?';   // précision : « du 26 octobre (soir) au 2 novembre », « du 10 soir au 12 »
	$formes = array(
		// 26 février au 1 mars 2027, 26 décembre 2 janvier
		array( "/\b(\d{1,2}) $m$an$par(?:$sep| )(\d{1,2}) $m$an/u", fn( $r ) => array( $r[1], $noms[ $r[2] ], $r[3], $r[4], $noms[ $r[5] ], $r[6] ) ),
		// 13 au 20 février 2027, 10-11 et 17-18 octobre, 4 au 8 ou 9 juin
		array( "/\b(\d{1,2})$par(?:(?:$sep|\s*(?:et|ou|,)\s*)\d{1,2})*(?:$sep|\s*(?:et|ou)\s*)(\d{1,2}) $m$an/u", fn( $r ) => array( $r[1], $noms[ $r[3] ], '', $r[2], $noms[ $r[3] ], $r[4] ) ),
	);
	if ( $titre ) {
		// 09/04 - 12/04, 21/01 au 25/01/2026, 21/02 au 28/02 2026
		$formes[] = array( "/\b(\d{1,2})\/(\d{1,2})(?:\/(\d{4}|\d{2}))?$sep(\d{1,2})\/(\d{1,2})(?:\/(\d{4}|\d{2})| (\d{4}))?(?!\d)/u", fn( $r ) => array( $r[1], (int) $r[2], $r[3], $r[4], (int) $r[5], $r[6] . $r[7] ) );
		// 26 septembre 2026
		$formes[] = array( "/\b(\d{1,2}) $m$an/u", fn( $r ) => array( $r[1], $noms[ $r[2] ], '', $r[1], $noms[ $r[2] ], $r[3] ) );
		// 22/03/2026
		$formes[] = array( "/\b(\d{1,2})\/(\d{1,2})\/(\d{4})\b/u", fn( $r ) => array( $r[1], (int) $r[2], '', $r[1], (int) $r[2], $r[3] ) );
	}
	foreach ( $formes as $forme ) {
		$depart = 0;
		while ( preg_match( $forme[0], $t, $r, PREG_OFFSET_CAPTURE, $depart ) ) {
			$depart = $r[0][1] + 1;   // si ces dates ne vont pas (« Roc 14 - 12 juin »), on cherche plus loin
			$r      = array_map( fn( $x ) => $x[0] ?? '', $r ) + array_fill( 0, 8, '' );
			list( $j1, $m1, $a1, $j2, $m2, $a2 ) = $forme[1]( $r );
			$a1 = '' !== $a1 && $a1 < 100 ? $a1 + 2000 : $a1;   // « 25/01/26 »
			$a2 = '' !== $a2 && $a2 < 100 ? $a2 + 2000 : $a2;
			// années manquantes : celle de l'autre date, sinon la prochaine fois que tombe le début (un mois de marge)
			if ( '' === $a1 && '' !== $a2 ) {
				$a1 = $m1 > $m2 ? $a2 - 1 : $a2;
			} elseif ( '' === $a1 ) {
				$a1 = (int) wp_date( 'Y', $reference );
				if ( sprintf( '%04d-%02d-%02d', $a1, $m1, $j1 ) < wp_date( 'Y-m-d', $reference - MONTH_IN_SECONDS ) ) {
					++$a1;
				}
			}
			if ( '' === $a2 ) {
				$a2 = $m2 < $m1 ? $a1 + 1 : $a1;
			}
			if ( ! checkdate( (int) $m1, (int) $j1, (int) $a1 ) || ! checkdate( (int) $m2, (int) $j2, (int) $a2 ) ) {
				continue;
			}
			$debut = sprintf( '%04d-%02d-%02d', $a1, $m1, $j1 );
			$fin   = sprintf( '%04d-%02d-%02d', $a2, $m2, $j2 );
			$jours = ( strtotime( $fin ) - strtotime( $debut ) ) / DAY_IN_SECONDS;
			if ( $jours >= 0 && $jours <= 62 ) {   // une sortie dure au plus deux mois
				return array( "$debut 00:00:00", "$fin 00:00:00" );
			}
		}
	}
	return null;
}

// Noms des mois (en minuscules, complets et abrégés, avec et sans accents ; le nom complet d'abord) => n° du mois.
function cimes_19_forum_mois() {
	return array(
		'janvier' => 1, 'janv' => 1, 'février' => 2, 'fevrier' => 2, 'févr' => 2, 'fevr' => 2, 'fév' => 2, 'fev' => 2,
		'mars' => 3, 'avril' => 4, 'avr' => 4, 'mai' => 5, 'juin' => 6, 'juillet' => 7, 'juil' => 7, 'août' => 8,
		'aout' => 8, 'septembre' => 9, 'sept' => 9, 'octobre' => 10, 'oct' => 10, 'novembre' => 11, 'nov' => 11,
		'décembre' => 12, 'decembre' => 12, 'déc' => 12, 'dec' => 12,
	);
}

// Motif d'un nom de mois dans une recherche de dates (« février », « fév. »…), le nom entre parenthèses.
function cimes_19_forum_motif_mois() {
	return '(' . implode( '|', array_keys( cimes_19_forum_mois() ) ) . ')(?!\p{L})\.?';
}

/**
 * Titre avec l'année : « Sortie couenne à Seynes du 10 au 13 décembre » devient « … 13 décembre 2026 », comme le fait
 * l'équipe à la main. L'année est ajoutée après la dernière date écrite en lettres du titre, seulement si le titre n'a
 * aucune année et que ce mois est celui du début ou de la fin de la sortie ($dates).
 */
function cimes_19_forum_titre_avec_annee( $titre, $dates ) {
	if ( ! $dates || preg_match( '/\b(?:19|20)\d{2}\b/', $titre ) ) {
		return $titre;
	}
	$noms = cimes_19_forum_mois();
	if ( ! preg_match_all( '/\b\d{1,2}(?:er)? ' . cimes_19_forum_motif_mois() . '/iu', $titre, $r, PREG_OFFSET_CAPTURE | PREG_SET_ORDER ) ) {
		return $titre;
	}
	$derniere = end( $r );
	$numero   = $noms[ mb_strtolower( $derniere[1][0] ) ];
	foreach ( array( $dates[1], $dates[0] ) as $date ) {   // la fin d'abord : « 26 décembre 2 janvier » → 2027
		if ( (int) substr( $date, 5, 2 ) === $numero ) {
			$fin = $derniere[0][1] + strlen( $derniere[0][0] );   // après le mois, son point compris (« sept. »)
			return substr( $titre, 0, $fin ) . ' ' . substr( $date, 0, 4 ) . substr( $titre, $fin );
		}
	}
	return $titre;
}

/**
 * Image mise en avant d'une annonce qui n'a pas d'image : une photo déjà utilisée pour une sortie (catégories Sorties,
 * On y était, Récits de sortie) dont le nom désigne un lieu cité dans le titre (« Calanques.jpeg » pour « Sortie
 * Calanques du 18 au 25 octobre », « Destel.jpeg », « Verdon.jpg »…), comme le fait l'équipe à la main. Chaque photo
 * a une note : la part des mots de son nom (titre et nom de fichier ; mois, chiffres et mots qui ne disent pas le lieu,
 * comme « falaise », « neige » ou « fsgt », ignorés) qu'on retrouve dans le titre ; il en faut au moins la moitié.
 * À égalité, la photo la plus souvent utilisée.
 * Essayé sur les 94 sorties de 2025-2026 dont la photo avait été reprise de la Médiathèque (12/2026) : même photo ou
 * photo du même lieu 69 fois, autre photo 11 fois (« Ski-rando.jpeg » pour une sortie de ski de rando…), rien de
 * proposé 14 fois. Renvoie le n° de la photo, ou 0.
 */
function cimes_19_forum_photo_du_lieu( $titre ) {
	static $photos = null;   // n° de la photo => nombre d'utilisations, mots de son nom (lus une fois par passage)
	if ( null === $photos ) {
		$lettres    = fn( $texte ) => preg_replace( '/[^a-z]+/', ' ', strtolower( remove_accents( $texte ) ) );
		$generiques = array_merge(
			array( 'sortie', 'sorties', 'escalade', 'grimpe', 'falaise', 'falaises', 'couenne', 'couennes', 'montagne', 'sejour', 'grande', 'grandes', 'voie', 'voies', 'neige', 'sports', 'formation', 'fsgt', 'week', 'weekend', 'jpeg', 'scaled', 'copie', 'image', 'photo', 'sans', 'titre' ),
			array_map( 'remove_accents', array_keys( cimes_19_forum_mois() ) )
		);
		$articles   = get_posts( array( 'category_name' => 'sortie,on-y-etait,recit-de-sortie', 'numberposts' => -1, 'post_status' => 'publish', 'meta_key' => '_thumbnail_id', 'fields' => 'ids' ) );
		update_meta_cache( 'post', $articles );
		$usages = array();
		foreach ( $articles as $article ) {
			$photo            = (int) get_post_meta( $article, '_thumbnail_id', true );
			$usages[ $photo ] = ( $usages[ $photo ] ?? 0 ) + 1;
		}
		_prime_post_caches( array_keys( $usages ), false, true );
		$photos = array();
		foreach ( $usages as $photo => $nombre ) {
			$fichier = get_attached_file( $photo );
			$mots    = $fichier ? array_unique( array_filter( explode( ' ', $lettres( get_post_field( 'post_title', $photo ) . ' ' . pathinfo( $fichier, PATHINFO_FILENAME ) ) ), fn( $mot ) => strlen( $mot ) >= 4 && ! in_array( $mot, $generiques, true ) ) ) : array();
			if ( $mots ) {
				$photos[ $photo ] = array( $nombre, $mots );
			}
		}
	}
	$titre  = cimes_19_forum_titre_simple( $titre );
	$choix  = 0;
	$note         = 0.0;   // part des mots de la photo retrouvés dans le titre
	$utilisations = 0;
	foreach ( $photos as $photo => list( $nombre, $mots ) ) {
		$part = count( array_filter( $mots, fn( $mot ) => str_contains( $titre, $mot ) ) ) / count( $mots );
		// au moins la moitié des mots ; la meilleure part, et à égalité la photo la plus souvent utilisée
		if ( $part >= 0.5 && ( $part > $note || ( $part === $note && $nombre > $utilisations ) ) ) {
			$note         = $part;
			$utilisations = $nombre;
			$choix        = $photo;
		}
	}
	return $choix;
}

/**
 * Mise en blocs du texte d'une annonce (HTML du forum, déjà mis en forme) : chaque élément devient le bloc qui lui
 * correspond, avec un balisage propre (seuls gras, italique, barré, code, exposants et liens sont gardés dans le texte).
 * Les images (sauf émojis et icônes) sont copiées dans la Médiathèque (rattachées au brouillon).
 */
class Cimes_19_Forum_Blocs {
	// mise en forme gardée dans le texte : balise du forum => balise du site
	private const MISE_EN_FORME = array( 'strong' => 'strong', 'b' => 'strong', 'em' => 'em', 'i' => 'em', 's' => 's', 'del' => 's', 'strike' => 's', 'code' => 'code', 'sup' => 'sup', 'sub' => 'sub', 'mark' => 'mark' );
	// autres balises qui restent dans le texte (lien, image, retour à la ligne…)
	private const AUTRES_EN_LIGNE = array( 'a', 'abbr', 'br', 'img', 'kbd', 'small', 'span', 'u' );
	// repère d'une image dans le texte (« \x1A3\x1A » : 4e image repérée), remplacé ensuite par un bloc image
	private const REPERE = "/\x1A(\d+)\x1A/";
	// image de 48 px au plus (largeur et hauteur) : icône (devant un lien Google Docs, symbole Font Awesome…), pas une photo
	private const ICONE = 48;

	public $images    = array();   // n° des images copiées, dans l'ordre (la 1re devient l'image mise en avant) ; en simulation, leurs adresses
	public $ratees    = array();   // images et pièces jointes pas copiées : adresse => raison
	public $evenement = null;      // dates de l'évènement du forum, s'il y en a un (format d'Event Post)
	private $forum;                // adresse du forum
	private $entetes;              // en-têtes de connexion au forum (clé d'API) : envoyés seulement au forum
	private $article;              // n° du brouillon (0 : simulation, aucune image copiée)
	private $reperees   = array(); // images repérées dans le texte : adresse, texte alternatif, nom de fichier, lien
	private $en_attente = array(); // images d'un intertitre ou d'une liste, placées après le bloc
	private $copiees    = array(); // adresse => n° dans la Médiathèque (une image en double n'est copiée qu'une fois)

	public function __construct( $connexion, $article ) {
		$this->forum   = $connexion['url'];
		$this->entetes = $connexion['entetes'];
		$this->article = $article;
	}

	public function convertir( $html ) {
		if ( '' === trim( $html ) ) {
			return '';
		}
		if ( ! class_exists( 'DOMDocument' ) ) {   // PHP sans l'extension DOM : l'annonce reste telle quelle, dans un bloc HTML
			return $this->bloc( 'core/html', array(), wp_kses_post( $html ) );
		}
		$racine = self::charger( $html );
		return $racine ? implode( "\n\n", $this->blocs( $racine ) ) : '';
	}

	// Texte HTML du forum chargé dans un document : renvoie l'élément qui l'entoure (aussi pour l'outil de comparaison).
	public static function charger( $html ) {
		$html   = str_ireplace( '[image]', '', $html );   // image perdue au copier-coller : le forum n'affiche que « [image] »
		$doc    = new DOMDocument();
		$erreur = libxml_use_internal_errors( true );   // balises HTML5 (aside, details) inconnues de l'analyseur : sans gravité
		$doc->loadHTML( '<?xml encoding="utf-8"?><div id="c19-annonce">' . $html . '</div>', LIBXML_NONET );
		libxml_clear_errors();
		libxml_use_internal_errors( $erreur );
		return ( new DOMXPath( $doc ) )->query( '//div[@id="c19-annonce"]' )->item( 0 );
	}

	// Un bloc tel que l'enregistre l'éditeur : son HTML (blocs intérieurs compris) entre <!-- wp:… --> et <!-- /wp:… -->.
	// Les blocs intérieurs sont séparés par une ligne vide, comme dans l'éditeur.
	private function bloc( $nom, $attributs, $html ) {
		return get_comment_delimited_block_content( $nom, $attributs, $html );
	}

	// Les blocs d'un élément : ses enfants de type bloc, et le texte entre eux regroupé en paragraphes.
	private function blocs( $parent ) {
		$blocs = array();
		$texte = '';
		foreach ( $parent->childNodes as $noeud ) {
			if ( XML_ELEMENT_NODE === $noeud->nodeType && ! $this->est_en_ligne( $noeud ) ) {
				$blocs = array_merge( $blocs, $this->paragraphes( $texte ), $this->bloc_de( $noeud ), $this->images_en_attente() );
				$texte = '';
			} else {
				$texte .= $this->noeud_en_ligne( $noeud );   // texte ou mise en forme (un commentaire HTML ne donne rien)
			}
		}
		return array_merge( $blocs, $this->paragraphes( $texte ), $this->images_en_attente() );
	}

	private function est_en_ligne( $noeud ) {
		$balise = strtolower( $noeud->nodeName );
		return isset( self::MISE_EN_FORME[ $balise ] ) || in_array( $balise, self::AUTRES_EN_LIGNE, true );
	}

	// L'élément a-t-il une de ces classes ?
	private function classe( $noeud, ...$noms ) {
		return (bool) array_intersect( $noms, preg_split( '/\s+/', $noeud->getAttribute( 'class' ) ) );
	}

	private function bloc_de( $el ) {
		$balise = strtolower( $el->nodeName );
		if ( 'p' === $balise ) {
			return $this->paragraphes( $this->en_ligne( $el ) );
		}
		if ( preg_match( '/^h([1-6])$/', $balise, $r ) ) {
			$texte = $this->sans_images( $this->en_ligne( $el ) );
			if ( preg_match( '#^<strong>((?:(?!</?strong>).)*)</strong>$#s', $texte, $gras ) ) {
				$texte = $gras[1];   // intertitre tout en gras : il l'est déjà
			}
			$niveau = max( 2, (int) $r[1] );   // pas de titre de niveau 1 dans un article (c'est son titre)
			return '' === $texte ? array() : array( $this->bloc( 'core/heading', 2 === $niveau ? array() : array( 'level' => $niveau ), "\n<h$niveau class=\"wp-block-heading\">$texte</h$niveau>\n" ) );
		}
		if ( 'ul' === $balise || 'ol' === $balise ) {
			return array( $this->liste( $el ) );
		}
		if ( 'blockquote' === $balise || ( 'aside' === $balise && $this->classe( $el, 'quote' ) ) ) {
			$citation = 'aside' === $balise ? $el->getElementsByTagName( 'blockquote' )->item( 0 ) : $el;   // citation d'un autre message
			$blocs    = $citation ? $this->blocs( $citation ) : array();
			return $blocs ? array( $this->bloc( 'core/quote', array(), '<blockquote class="wp-block-quote">' . implode( "\n\n", $blocs ) . '</blockquote>' ) ) : array();
		}
		if ( $this->classe( $el, 'lazy-video-container', 'lazyYT' ) ) {   // vidéo (avant l'aperçu : elle en a parfois la classe)
			return $this->video( $el );
		}
		if ( $this->classe( $el, 'onebox' ) ) {   // aperçu d'un lien : juste le lien, avec son titre
			return $this->lien_seul( $el );
		}
		if ( $this->classe( $el, 'discourse-post-event' ) ) {
			$this->evenement = $this->dates_evenement( $el );
			return array();
		}
		if ( 'hr' === $balise ) {
			return array( $this->bloc( 'core/separator', array(), "\n<hr class=\"wp-block-separator has-alpha-channel-opacity\"/>\n" ) );
		}
		if ( 'pre' === $balise ) {
			return array( $this->bloc( 'core/code', array(), "\n<pre class=\"wp-block-code\"><code>" . htmlspecialchars( $el->textContent, ENT_NOQUOTES, 'UTF-8' ) . "</code></pre>\n" ) );
		}
		if ( 'table' === $balise ) {
			return $this->tableau( $el );
		}
		if ( 'details' === $balise ) {   // texte à déplier
			$resume = $el->getElementsByTagName( 'summary' )->item( 0 );
			$resume = $resume ? $this->sans_images( $this->en_ligne( $resume ) ) : '';
			return array( $this->bloc( 'core/details', array(), "\n<details class=\"wp-block-details\"><summary>$resume</summary>" . implode( "\n\n", $this->blocs( $el ) ) . "</details>\n" ) );
		}
		if ( in_array( $balise, array( 'summary', 'script', 'style', 'iframe', 'video', 'audio' ), true ) || $this->classe( $el, 'poll' ) ) {
			return array();   // résumé (déjà repris par details), contenus intégrés et sondages : non repris
		}
		return $this->blocs( $el );   // autre conteneur (div…) : on regarde dedans
	}

	// Texte d'un élément, avec seulement le balisage gardé ; les images (hors émojis et icônes) y sont remplacées par un repère.
	private function en_ligne( $el ) {
		$html = '';
		foreach ( $el->childNodes as $noeud ) {
			$html .= $this->noeud_en_ligne( $noeud );
		}
		return $html;
	}

	private function noeud_en_ligne( $noeud ) {
		if ( XML_TEXT_NODE === $noeud->nodeType ) {
			return htmlspecialchars( preg_replace( '/[ \t\r\n]+/', ' ', $noeud->nodeValue ), ENT_NOQUOTES, 'UTF-8' );
		}
		if ( XML_ELEMENT_NODE !== $noeud->nodeType ) {
			return '';
		}
		$balise = strtolower( $noeud->nodeName );
		if ( 'br' === $balise ) {
			return '<br>';
		}
		if ( isset( self::MISE_EN_FORME[ $balise ] ) ) {
			$forme = self::MISE_EN_FORME[ $balise ];
			return $this->autour( "<$forme>", "</$forme>", $this->en_ligne( $noeud ) );
		}
		if ( 'img' === $balise ) {
			return $this->image_en_ligne( $noeud, $noeud->getAttribute( 'src' ) );
		}
		if ( 'a' === $balise ) {
			if ( $this->classe( $noeud, 'lightbox' ) ) {   // image agrandissable : l'adresse du lien est l'image en taille d'origine
				$img = $noeud->getElementsByTagName( 'img' )->item( 0 );
				return $img ? $this->image_en_ligne( $img, $noeud->getAttribute( 'href' ), $noeud->getAttribute( 'title' ) ) : '';
			}
			if ( $this->classe( $noeud, 'anchor' ) ) {
				return '';   // ancre vide des intertitres du forum
			}
			$texte   = $this->en_ligne( $noeud );
			$adresse = $this->adresse( $noeud->getAttribute( 'href' ) );
			if ( '' !== $adresse && $this->article && $this->classe( $noeud, 'attachment' ) ) {   // pièce jointe (PDF…) : copiée dans la Médiathèque
				$copie   = $this->copier( $adresse, trim( $noeud->textContent ), '' );
				$adresse = $copie ? wp_get_attachment_url( $copie ) : $adresse;
			}
			if ( '' === $adresse || '#' === $adresse[0] || $this->classe( $noeud, 'mention', 'mention-group', 'hashtag-cooked' ) ) {
				return $texte;   // mention, étiquette ou lien interne à la page : texte seul
			}
			return $this->autour( '<a href="' . esc_url( $adresse ) . '">', '</a>', $texte, $adresse );
		}
		if ( $this->classe( $noeud, 'discourse-local-date' ) ) {
			return esc_html( $this->date_locale( $noeud ) );
		}
		if ( $this->classe( $noeud, 'meta' ) ) {
			return '';   // nom et taille du fichier sous une image agrandissable
		}
		return $this->en_ligne( $noeud );   // autre balise (span, u, div…) : son texte seulement
	}

	// Balise (gras, lien…) autour d'un texte qui peut contenir des repères d'image : elle est refermée autour de chaque
	// morceau de texte, pour que le texte coupé à l'image reste correct ; une image dans un lien ($lien) garde ce lien.
	private function autour( $ouvrante, $fermante, $texte, $lien = '' ) {
		$html = '';
		foreach ( preg_split( self::REPERE, $texte, -1, PREG_SPLIT_DELIM_CAPTURE ) as $i => $morceau ) {
			if ( $i % 2 ) {
				if ( '' !== $lien && '' === $this->reperees[ (int) $morceau ][3] ) {
					$this->reperees[ (int) $morceau ][3] = $lien;
				}
				$html .= $this->repere( $morceau );
			} else {
				// espaces du début et de la fin laissés hors de la balise (« <strong>texte</strong> suite »)
				preg_match( '/^(\s*)(.*?)(\s*)$/su', $morceau, $m );
				$html .= '' === $m[2] ? $morceau : $m[1] . $ouvrante . $m[2] . $fermante . $m[3];
			}
		}
		return $html;
	}

	private function adresse( $adresse ) {
		return cimes_19_forum_adresse( $adresse, $this->forum );
	}

	private function repere( $n ) {
		return "\x1A$n\x1A";
	}

	// Émoji : petite image du forum, gardée dans le texte. Autre image : repère, remplacé ensuite par un bloc image.
	private function image_en_ligne( $img, $adresse, $nom = '' ) {
		$adresse = $this->adresse( $adresse );
		if ( '' === $adresse || $this->classe( $img, 'avatar', 'site-icon' ) ) {
			return '';
		}
		$alt = trim( $img->getAttribute( 'alt' ) );
		// émoji ordinaire collé en image (« 🎿 » dessiné par Google, 72 × 72) : le caractère lui-même, pas une photo
		$largeur = (int) $img->getAttribute( 'width' );
		$hauteur = (int) $img->getAttribute( 'height' );
		if ( preg_match( '/^[\p{So}\p{Sk}\p{M}\x{200D}\s]+$/u', $alt ) && preg_match( '/\p{So}/u', $alt )
			&& ( ( $largeur > 0 && $largeur <= 160 ) || false !== stripos( $adresse, 'emoji' ) ) ) {
			return htmlspecialchars( preg_replace( '/\s+/u', '', $alt ), ENT_NOQUOTES, 'UTF-8' );
		}
		// émoji du forum (« :ski: ») ou icône : petite image dans le texte, laissée sur le forum (ni bloc image, ni image
		// mise en avant)
		$emoji = $this->classe( $img, 'emoji' );
		if ( $emoji || ( $largeur > 0 && $largeur <= self::ICONE && $hauteur <= self::ICONE ) ) {
			$taille = $emoji ? 'width="20" height="20"' : 'width="' . $largeur . '" height="' . ( $hauteur ?: $largeur ) . '"';
			return '<img src="' . esc_url( $adresse ) . '" alt="' . esc_attr( $alt ) . '" ' . $taille . '>';
		}
		// texte alternatif mis d'office par le forum (nom du fichier, « image », « IMG_2024… ») : vide
		if ( ( '' !== $nom && pathinfo( $nom, PATHINFO_FILENAME ) === $alt ) || preg_match( '/^(?:image|img|dsc|pxl|photo|screenshot|capture|whatsapp)\b|^[\w-]*\d{4,}[\w-]*$/i', $alt ) ) {
			$alt = '';
		}
		$this->reperees[] = array( $adresse, $alt, $nom, '' );   // adresse, texte alternatif, nom, lien autour
		return $this->repere( count( $this->reperees ) - 1 );
	}

	// Paragraphes d'un texte, coupé aux images : texte → paragraphe, image → bloc image.
	private function paragraphes( $html ) {
		$blocs = array();
		foreach ( preg_split( self::REPERE, $html, -1, PREG_SPLIT_DELIM_CAPTURE ) as $i => $morceau ) {
			if ( $i % 2 ) {
				$blocs[] = $this->bloc_image( (int) $morceau );
				continue;
			}
			$morceau = $this->nettoyer( $morceau );
			if ( '' !== $morceau ) {
				$blocs[] = $this->bloc( 'core/paragraph', array(), "\n<p>$morceau</p>\n" );
			}
		}
		return $blocs;
	}

	// Espaces et retours à la ligne en trop au début et à la fin.
	private function nettoyer( $html ) {
		$html = preg_replace( '#\s*<br>\s*#u', '<br>', $html );
		return preg_replace( '#^(?:\s|<br>)+|(?:\s|<br>)+$#u', '', $html );
	}

	// Texte d'un intertitre ou d'un élément de liste : les images en sont retirées et placées après le bloc.
	private function sans_images( $html ) {
		return $this->nettoyer(
			preg_replace_callback(
				self::REPERE,
				function ( $r ) {
					$this->en_attente[] = (int) $r[1];
					return '';
				},
				$html
			)
		);
	}
	private function images_en_attente() {
		$blocs            = array_map( array( $this, 'bloc_image' ), $this->en_attente );
		$this->en_attente = array();
		return $blocs;
	}

	private function liste( $el ) {
		$elements = array();
		foreach ( $el->childNodes as $li ) {
			if ( 'li' !== strtolower( $li->nodeName ) ) {
				continue;
			}
			$texte  = '';
			$listes = array();
			foreach ( $li->childNodes as $noeud ) {
				$balise = strtolower( $noeud->nodeName );
				if ( 'ul' === $balise || 'ol' === $balise ) {
					$listes[] = $this->liste( $noeud );   // sous-liste
				} elseif ( 'p' === $balise ) {
					$texte .= ( '' === trim( $texte ) ? '' : '<br>' ) . $this->en_ligne( $noeud );
				} else {
					$texte .= $this->noeud_en_ligne( $noeud );
				}
			}
			$elements[] = $this->bloc( 'core/list-item', array(), "\n<li>" . $this->sans_images( $texte ) . implode( '', $listes ) . "</li>\n" );
		}
		$ordonnee  = 'ol' === strtolower( $el->nodeName );
		$attributs = $ordonnee ? array( 'ordered' => true ) : array();
		$debut     = (int) $el->getAttribute( 'start' );
		if ( $ordonnee && $debut > 1 ) {
			$attributs['start'] = $debut;
		}
		$ouverture = $ordonnee ? '<ol' . ( $debut > 1 ? " start=\"$debut\"" : '' ) . ' class="wp-block-list">' : '<ul class="wp-block-list">';
		return $this->bloc( 'core/list', $attributs, $ouverture . implode( "\n\n", $elements ) . ( $ordonnee ? '</ol>' : '</ul>' ) );
	}

	// Tableau : bloc « Tableau » (texte des cases seulement, sans alignement). Un tableau d'une seule colonne n'est que
	// de la mise en page (lettre d'information collée dans le forum) : son contenu redevient des paragraphes et des
	// images, ses cases vides disparaissent.
	private function tableau( $el ) {
		// lignes de ce tableau seulement (pas celles d'un tableau placé dans une de ses cases), dans l'ordre, avec leur
		// partie (en-tête, corps, pied) et leurs cases
		$chercher = new DOMXPath( $el->ownerDocument );
		$lignes   = array();
		$colonnes = 0;
		foreach ( $chercher->query( './tr|./thead/tr|./tbody/tr|./tfoot/tr', $el ) as $tr ) {
			$partie   = strtolower( $tr->parentNode->nodeName );
			$cases    = iterator_to_array( $chercher->query( './th|./td', $tr ) );
			$lignes[] = array( 'table' === $partie ? 'tbody' : $partie, $cases );
			$colonnes = max( $colonnes, count( $cases ) );
		}
		if ( $colonnes <= 1 ) {
			$blocs = array();
			foreach ( $lignes as list( , $cases ) ) {
				foreach ( $cases as $case ) {
					$blocs = array_merge( $blocs, $this->blocs( $case ) );
				}
			}
			return $blocs;
		}
		$html = '';
		foreach ( array( 'thead', 'tbody', 'tfoot' ) as $partie ) {
			$rangees = '';
			foreach ( $lignes as list( $de, $cases ) ) {
				if ( $de !== $partie ) {
					continue;
				}
				$rangees .= '<tr>';
				foreach ( $cases as $case ) {
					$balise   = strtolower( $case->nodeName );
					$rangees .= "<$balise>" . $this->sans_images( $this->en_ligne( $case ) ) . "</$balise>";
				}
				$rangees .= '</tr>';
			}
			$html .= '' === $rangees ? '' : "<$partie>$rangees</$partie>";
		}
		return array( $this->bloc( 'core/table', array(), "\n<figure class=\"wp-block-table\"><table class=\"has-fixed-layout\">$html</table></figure>\n" ) );
	}

	// Image : copiée dans la Médiathèque, sinon laissée sur le forum (on voit dans le brouillon qu'elle manque).
	private function bloc_image( $n ) {
		list( $adresse, $alt, $nom, $lien ) = $this->reperees[ $n ];
		$media = $this->article ? $this->copier( $adresse, $nom, $alt ) : 0;
		if ( $media || ! $this->article ) {
			$this->images[] = $media ?: $adresse;   // la 1re image copiée deviendra l'image mise en avant
		}
		$attributs = $media ? array( 'id' => $media, 'sizeSlug' => 'large' ) : array();
		$attributs['linkDestination'] = '' !== $lien ? 'custom' : 'none';   // image cliquable si elle était dans un lien
		$img = '<img src="' . esc_url( $media ? wp_get_attachment_image_url( $media, 'large' ) : $adresse ) . '" alt="' . esc_attr( $alt ) . '"' . ( $media ? " class=\"wp-image-$media\"" : '' ) . '/>';
		$img = '' !== $lien ? '<a href="' . esc_url( $lien ) . '">' . $img . '</a>' : $img;
		return $this->bloc( 'core/image', $attributs, "\n<figure class=\"wp-block-image" . ( $media ? ' size-large' : '' ) . "\">$img</figure>\n" );
	}

	// Télécharge une image ou une pièce jointe et la range dans la Médiathèque, rattachée au brouillon. Renvoie son n°, ou 0.
	private function copier( $adresse, $nom, $alt ) {
		if ( isset( $this->copiees[ $adresse ] ) ) {
			return $this->copiees[ $adresse ];
		}
		cimes_19_forum_verrouiller();   // une copie peut être longue : le verrou ne doit pas expirer en plein passage
		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/media.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';
		$fichier  = wp_tempnam( 'c19-annonce' );
		$options  = array(
			'timeout'             => 60,
			'stream'              => true,
			'filename'            => $fichier,
			'limit_response_size' => CIMES_19_FORUM_TAILLE_MAX,
		);
		$du_forum = cimes_19_forum_sur_le_forum( $adresse, $this->forum );   // « http:// » au lieu de « https:// » : sans la clé
		// d'abord sans la clé : les fichiers du forum sont publics, et la clé n'a pas le droit de lire les adresses
		// « /uploads/short-url/… » des pièces jointes (refus 403). Avec la clé seulement si le forum refuse le fichier
		// (fichier réservé aux membres), sans suivre de redirection avec elle.
		$reponse = wp_safe_remote_get( $adresse, $options );
		if ( is_wp_error( $reponse ) ) {   // panne passagère (nom du serveur pas trouvé, délai dépassé…) : un second essai, court
			$reponse = wp_safe_remote_get( $adresse, array( 'timeout' => 15 ) + $options );
		}
		if ( $du_forum && in_array( (int) wp_remote_retrieve_response_code( $reponse ), array( 401, 403, 404 ), true ) ) {
			$reponse = wp_safe_remote_get( $adresse, $options + array( 'headers' => $this->entetes, 'redirection' => 0 ) );
			$suite   = $this->adresse( wp_remote_retrieve_header( $reponse, 'location' ) );
			if ( in_array( (int) wp_remote_retrieve_response_code( $reponse ), array( 301, 302, 303, 307, 308 ), true ) && '' !== $suite ) {
				$reponse = wp_safe_remote_get( $suite, $options );   // fichier servi ailleurs : sans la clé
			}
		}
		$chemin = (string) wp_parse_url( $adresse, PHP_URL_PATH );
		$type   = strtolower( pathinfo( $chemin, PATHINFO_EXTENSION ) );
		$nom    = pathinfo( '' !== $nom ? $nom : basename( $chemin ), PATHINFO_FILENAME );
		$nom    = sanitize_file_name( preg_replace( '/[\x{10000}-\x{10FFFF}]/u', '', $nom ) . '.' . $type );   // sans émoji : refusé par la base
		clearstatcache( true, $fichier );
		$code   = (int) wp_remote_retrieve_response_code( $reponse );
		if ( is_wp_error( $reponse ) ) {
			$media = $reponse;
		} elseif ( 200 !== $code ) {
			$media = new WP_Error( 'reponse', "erreur $code" );
		} elseif ( filesize( $fichier ) >= CIMES_19_FORUM_TAILLE_MAX ) {   // fichier coupé à la taille maximale : pas gardé
			$media = new WP_Error( 'taille', 'plus de ' . size_format( CIMES_19_FORUM_TAILLE_MAX ) );
		} else {
			$media = media_handle_sideload( array( 'name' => $nom, 'tmp_name' => $fichier ), $this->article );
		}
		if ( is_wp_error( $media ) ) {
			$this->ratees[ $adresse ] = $media->get_error_message();
			wp_delete_file( $fichier );
			return 0;
		}
		if ( '' !== $alt ) {
			update_post_meta( $media, '_wp_attachment_image_alt', cimes_19_forum_sans_4_octets( $alt ) );
		}
		$this->copiees[ $adresse ] = $media;
		return $media;
	}

	// Aperçu d'un lien (site, article…) : un paragraphe avec le lien et son titre.
	private function lien_seul( $el ) {
		$adresse = $el->getAttribute( 'data-onebox-src' );
		$titre   = '';
		foreach ( $el->getElementsByTagName( 'a' ) as $a ) {
			$adresse = '' !== $adresse ? $adresse : $a->getAttribute( 'href' );
			if ( '' !== trim( $a->textContent ) && ( '' === $titre || preg_match( '/^h[1-6]$/i', $a->parentNode->nodeName ) ) ) {
				$titre = trim( $a->textContent );   // de préférence le lien du titre de l'aperçu
			}
		}
		$adresse = $this->adresse( $adresse );
		if ( '' === $adresse ) {
			return array();
		}
		$texte = htmlspecialchars( '' !== $titre ? $titre : $adresse, ENT_NOQUOTES, 'UTF-8' );
		return array( $this->bloc( 'core/paragraph', array(), "\n<p><a href=\"" . esc_url( $adresse ) . "\">$texte</a></p>\n" ) );
	}

	// Vidéo YouTube : bloc « Contenu embarqué ».
	private function video( $el ) {
		$id = $el->getAttribute( 'data-video-id' ) ?: $el->getAttribute( 'data-youtube-id' );
		if ( ! preg_match( '/^[\w-]{6,20}$/', $id ) || ( $el->getAttribute( 'data-provider-name' ) && 'youtube' !== $el->getAttribute( 'data-provider-name' ) ) ) {
			return $this->lien_seul( $el );
		}
		$adresse = 'https://www.youtube.com/watch?v=' . $id;
		return array(
			$this->bloc(
				'core/embed',
				array(
					'url'              => $adresse,
					'type'             => 'video',
					'providerNameSlug' => 'youtube',
					'responsive'       => true,
					'className'        => 'wp-embed-aspect-16-9 wp-has-aspect-ratio',
				),
				"\n<figure class=\"wp-block-embed is-type-video is-provider-youtube wp-block-embed-youtube wp-embed-aspect-16-9 wp-has-aspect-ratio\"><div class=\"wp-block-embed__wrapper\">\n$adresse\n</div></figure>\n"
			),
		);
	}

	// Date écrite avec l'outil « date » du forum (le forum l'affiche à l'heure du lecteur) : « samedi 13 décembre 2026 à 9h00 ».
	private function date_locale( $el ) {
		$jour  = $el->getAttribute( 'data-date' );
		$heure = $el->getAttribute( 'data-time' );
		try {
			$date = new DateTimeImmutable( trim( "$jour $heure" ), new DateTimeZone( $el->getAttribute( 'data-timezone' ) ?: 'UTC' ) );
		} catch ( Exception $e ) {
			return trim( $el->textContent );
		}
		return cimes_19_forum_date( $date->getTimestamp(), (bool) $heure, true );
	}

	// Évènement du forum (extension Calendrier) : début et fin, à l'heure de Paris, au format d'Event Post.
	private function dates_evenement( $el ) {
		try {
			$fuseau = new DateTimeZone( $el->getAttribute( 'data-timezone' ) ?: 'UTC' );
			$debut  = new DateTimeImmutable( $el->getAttribute( 'data-start' ), $fuseau );
			$fin    = $el->getAttribute( 'data-end' ) ? new DateTimeImmutable( $el->getAttribute( 'data-end' ), $fuseau ) : $debut;
		} catch ( Exception $e ) {
			return null;
		}
		if ( ! $el->getAttribute( 'data-start' ) || $fin < $debut ) {
			return null;
		}
		return array( wp_date( 'Y-m-d H:i:s', $debut->getTimestamp() ), wp_date( 'Y-m-d H:i:s', $fin->getTimestamp() ) );
	}
}

// Date en français, sans dépendre des fichiers de langue : « 25 février 2027 », « jeudi 25 février 2027 à 21h30 ».
function cimes_19_forum_date( $horodatage, $heure = true, $jour = false ) {
	$jours = array( 'dimanche', 'lundi', 'mardi', 'mercredi', 'jeudi', 'vendredi', 'samedi' );
	$mois  = array_flip( array_unique( cimes_19_forum_mois() ) );   // n° => nom complet
	$d     = ( new DateTimeImmutable( '@' . $horodatage ) )->setTimezone( wp_timezone() );
	$texte = $d->format( 'j' ) . ( '1' === $d->format( 'j' ) ? 'er' : '' ) . ' ' . $mois[ (int) $d->format( 'n' ) ] . ' ' . $d->format( 'Y' );
	return ( $jour ? $jours[ (int) $d->format( 'w' ) ] . ' ' : '' ) . $texte . ( $heure ? ' à ' . $d->format( 'G\hi' ) : '' );
}

/**
 * Problèmes : notés après chaque passage, affichés aux administrateurs, signalés par courriel s'ils durent.
 */
function cimes_19_forum_noter_resultat( $resultat ) {
	$etat = cimes_19_forum_etat();
	if ( ! is_wp_error( $resultat ) ) {
		unset( $etat['erreur'] );
		update_option( CIMES_19_FORUM_ETAT, $etat, false );
		return;
	}
	cimes_19_forum_journal( 'erreur', $resultat->get_error_message() );
	$avant          = $etat['erreur'] ?? array();
	$etat['erreur'] = array(
		'cause'    => $resultat->get_error_code(),
		'message'  => $resultat->get_error_message(),
		'depuis'   => $avant['depuis'] ?? time(),   // premier échec de la série
		'essais'   => ( $avant['essais'] ?? 0 ) + 1,
		'courriel' => $avant['courriel'] ?? false,
	);
	if ( ! $etat['erreur']['courriel'] && time() - $etat['erreur']['depuis'] >= DAY_IN_SECONDS && CIMES_19_FORUM_VRAI_SITE === cimes_19_forum_hote( home_url() ) ) {
		$etat['erreur']['courriel'] = wp_mail(
			get_option( 'admin_email' ),
			'[Cimes 19] Les annonces du forum ne sont plus récupérées',
			"Bonjour,\n\nDepuis le " . cimes_19_forum_date( $etat['erreur']['depuis'] ) . ', le site ' . home_url() . " n'arrive plus à lire les annonces de sorties du forum FSGT : " . html_entity_decode( $etat['erreur']['message'], ENT_QUOTES, 'UTF-8' )
			. "\n\nLes nouvelles annonces concernées ne deviennent plus des brouillons. Rien n'est perdu : elles seront récupérées dès que le problème sera réglé.\n\n"
			. 'Que faire : ' . cimes_19_forum_conseil( $etat['erreur']['cause'] ) . "\n\nCe message n'est envoyé qu'une fois. Tant que le problème dure, il est aussi affiché en haut de l'administration du site, avec un lien « Réessayer maintenant ».\n"
		);
		if ( ! $etat['erreur']['courriel'] ) {
			cimes_19_forum_journal( 'erreur', "Le courriel qui signale la panne n'a pas pu être envoyé." );
		}
	}
	update_option( CIMES_19_FORUM_ETAT, $etat, false );
}

function cimes_19_forum_conseil( $cause ) {
	$conseils = array(
		'reglages'    => "remplir la connexion au forum dans le menu Discourse > Connection (adresse du forum, clé d'API, nom d'utilisateur), puis réessayer.",
		'cle'         => "vérifier la clé dans le menu Discourse > Connection (« Connection Status »). Si elle a été supprimée ou a expiré sur le forum, en demander une nouvelle à un administrateur du forum et la recopier dans ce menu, puis réessayer.",
		'introuvable' => 'vérifier que la catégorie citée ci-dessus existe toujours sur le forum (son numéro est à la fin de son adresse) ; sinon changer son numéro dans Réglages > Cimes 19.',
		'injoignable' => "le forum est sans doute en panne ou en maintenance : rien à faire si cela ne dure pas. S'il marche dans le navigateur, vérifier la connexion dans le menu Discourse > Connection.",
		'site'        => 'voir le message ci-dessus ; si la catégorie Sorties a été supprimée, la recréer avec l\'adresse « sortie ».',
	);
	return $conseils[ $cause ] ?? $conseils['injoignable'];
}

// Avertissement en haut de l'administration, pour les administrateurs.
add_action(
	'admin_notices',
	function () {
		if ( ! current_user_can( 'manage_options' ) || ! cimes_19_reglage( 'forum_actif' ) ) {
			return;
		}
		$etat     = (array) get_option( CIMES_19_FORUM_ETAT, array() );
		$erreur   = $etat['erreur'] ?? null;
		$resultat = isset( $_GET['c19_annonces'] ) ? sanitize_key( wp_unslash( $_GET['c19_annonces'] ) ) : null;   // retour de « Réessayer maintenant »
		$laisses  = cimes_19_forum_laisses( $etat );
		$forum    = cimes_19_forum_connexion();
		// avertissement « Annonces du forum FSGT : … » (WordPress filtre son HTML) ; $suite : paragraphes ajoutés dessous ;
		// les messages qui donnent le résultat de « Réessayer maintenant » (info, success) peuvent être fermés
		$avertir = function ( $type, $texte, $suite = '' ) {
			wp_admin_notice(
				'<p><strong>Annonces du forum FSGT :</strong> ' . $texte . '</p>' . $suite,
				array( 'type' => $type, 'paragraph_wrap' => false, 'dismissible' => in_array( $type, array( 'info', 'success' ), true ) )
			);
		};
		if ( $laisses && ! is_wp_error( $forum ) ) {   // annonces ratées à chaque passage
			$liens = array_map( fn( $l ) => sprintf( '<a href="%s">%s</a>', esc_url( $forum['url'] . '/t/' . $l['sujet'] ), esc_html( '' !== $l['titre'] ? $l['titre'] : 'sujet n° ' . $l['sujet'] ) ), $laisses );
			$avertir( 'warning', sprintf( 'après %d passages ratés, ces annonces ont été laissées de côté (à recopier à la main si besoin) : %s.', (int) CIMES_19_FORUM_ESSAIS, implode( ', ', $liens ) ) );
		}
		if ( 'en_cours' === $resultat ) {
			$avertir( 'info', "un passage était déjà en cours (celui de la tâche planifiée) : les nouvelles annonces seront dans les brouillons d'ici quelques minutes." );
			return;
		}
		if ( null !== $resultat && ! $erreur ) {
			$brouillons = admin_url( 'edit.php?post_status=draft&post_type=post' );
			$avertir( 'success', '0' === $resultat ? 'connexion au forum rétablie, aucune nouvelle annonce.' : sprintf( '%s nouvelle(s) annonce(s) en brouillon : <a href="%s">voir les brouillons</a>.', (int) $resultat, esc_url( $brouillons ) ) );
			return;
		}
		// le forum qui ne répond pas une heure ou deux n'est pas un souci : averti 2 heures après le 1er échec de suite
		if ( ! $erreur || ( in_array( $erreur['cause'], array( 'injoignable', 'reponse' ), true ) && time() - $erreur['depuis'] < 2 * HOUR_IN_SECONDS && null === $resultat ) ) {
			return;
		}
		$lien = wp_nonce_url( admin_url( 'admin-post.php?action=c19_annonces_forum' ), 'c19_annonces_forum' );
		$avertir(
			'error',
			esc_html( ucfirst( $erreur['message'] ) ),
			sprintf(
				'<p>Depuis le %s (%d essai(s)), les nouvelles annonces concernées ne deviennent plus des brouillons ; elles seront récupérées dès que le problème sera réglé.</p><p>Que faire : %s</p><p><a class="button" href="%s">Réessayer maintenant</a></p>',
				esc_html( cimes_19_forum_date( $erreur['depuis'] ) ),
				(int) $erreur['essais'],
				esc_html( cimes_19_forum_conseil( $erreur['cause'] ) ),
				esc_url( $lien )
			)
		);
	}
);

// « Réessayer maintenant » : un passage tout de suite, puis retour à la page d'où l'on vient.
add_action(
	'admin_post_c19_annonces_forum',
	function () {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'Réservé aux administrateurs.' );
		}
		check_admin_referer( 'c19_annonces_forum' );
		if ( ! cimes_19_reglage( 'forum_actif' ) ) {
			wp_die( 'La récupération des annonces du forum est désactivée (Réglages > Cimes 19).' );
		}
		// passage fait comme par la tâche planifiée, sans utilisateur : les images copiées n'ont pas d'auteur, et le texte
		// des annonces est filtré comme pour un simple rédacteur (un administrateur pourrait enregistrer du HTML libre)
		$moi = get_current_user_id();
		wp_set_current_user( 0 );
		$resultat = cimes_19_forum_recuperer();
		wp_set_current_user( $moi );
		$retour   = remove_query_arg( 'c19_annonces', wp_get_referer() ?: admin_url( 'edit.php' ) );
		$code     = is_wp_error( $resultat ) ? ( 'en_cours' === $resultat->get_error_code() ? 'en_cours' : 'erreur' ) : (int) $resultat;
		wp_safe_redirect( add_query_arg( 'c19_annonces', $code, $retour ) );
		exit;
	}
);

// Liste des articles : « Annonce du forum (pseudo) » à côté du titre des articles importés.
add_filter(
	'display_post_states',
	function ( $etats, $post ) {
		if ( get_post_meta( $post->ID, '_c19_forum_sujet', true ) ) {
			$pseudo             = get_post_meta( $post->ID, '_c19_forum_pseudo', true );
			$etats['c19_forum'] = 'Annonce du forum' . ( $pseudo ? ' (' . esc_html( $pseudo ) . ')' : '' );
		}
		return $etats;
	},
	10,
	2
);

// Tâche inscrite à l'intervalle des réglages, ou retirée si la récupération est désactivée ; premier passage à la
// visite suivante. $remplacer : intervalle changé (cimes_19_planifier).
function cimes_19_forum_planifier( $remplacer = false ) {
	cimes_19_planifier( 'cimes_19_annonces_forum', cimes_19_reglage( 'forum_actif' ) ? cimes_19_reglage( 'forum_intervalle' ) : false, time(), $remplacer );
}
add_action( 'init', 'cimes_19_forum_planifier' );   // WordPress passe '' : $remplacer faux

// Réglages > Cimes 19 enregistré ($avant : les réglages d'avant ; au tout premier enregistrement, WordPress passe le
// nom du réglage : la récupération était alors active). Récupération réactivée : reprise aux annonces des 30 derniers
// jours, comme au tout premier passage, et non à toutes celles publiées pendant la pause ; ancien problème oublié.
function cimes_19_forum_reglages_enregistres( $avant ) {
	if ( cimes_19_reglage( 'forum_actif' ) && is_array( $avant ) && ! $avant['forum_actif'] ) {
		cimes_19_forum_avancer( array() );
		cimes_19_forum_noter_resultat( 0 );
	}
	cimes_19_forum_planifier( true );
}
add_action( 'update_option_c19_reglages', 'cimes_19_forum_reglages_enregistres' );
add_action( 'add_option_c19_reglages', 'cimes_19_forum_reglages_enregistres' );
