<?php
/**
 * Calendrier de la grimpe : sur une page qui contient un groupe de classe « c19-calendrier » (avec dedans le tableur
 * Google des créneaux intégré), assets/js/calendrier.js ouvre le tableur sur la semaine en cours et affiche les créneaux
 * jour par jour. Mode d'emploi en tête du script ; style : style.css du thème Cimes 19, section 9.
 *
 * Le tableur est lu par le navigateur du visiteur : quand les créneaux ne peuvent pas être affichés, le script le signale
 * au site (admin-ajax.php, action « cimes_19_calendrier »), qui le note dans le journal (inc/journal.php). N'importe qui
 * peut appeler cette adresse : seules les raisons ci-dessous sont notées, chacune une fois toutes les 10 minutes au plus.
 */

defined( 'ABSPATH' ) || exit;

const CIMES_19_CALENDRIER_ILLISIBLE = 'Lecture impossible chez Google';
// Les raisons, écrites comme dans calendrier.js (outils/tester-journal.php vérifie qu'aucune ne manque).
const CIMES_19_CALENDRIER_RAISONS   = array(
	CIMES_19_CALENDRIER_ILLISIBLE,
	"Google n'a pas répondu à temps",
	"Les onglets n'ont pas pu être lus chez Google",
	"Les colonnes masquées n'ont pas pu être lues chez Google",
	"Présentation de l'onglet non reconnue",
	"Les jours de l'onglet n'ont pas pu être datés",
	"Pas encore d'onglet pour cette semaine",
	'Cases fusionnées non lues',
	'Erreur du script',
);

// Message du journal pour une raison signalée, ou '' si elle n'est pas dans la liste. $code : erreur donnée par Google.
function cimes_19_calendrier_message( $raison, $code ) {
	if ( ! in_array( $raison, CIMES_19_CALENDRIER_RAISONS, true ) ) {
		return '';
	}
	$connu = CIMES_19_CALENDRIER_ILLISIBLE === $raison && in_array( $code, array( 400, 401, 403, 404, 410, 429, 500, 502, 503 ), true );
	return $raison . ( $connu ? " (erreur $code)." : '.' );
}

function cimes_19_calendrier_signaler() {
	// pas de nonce : la page est en cache, il serait périmé ; rien d'autre n'est fait que noter une raison connue
	// phpcs:disable WordPress.Security.NonceVerification.Missing
	$message = cimes_19_calendrier_message( sanitize_text_field( wp_unslash( $_POST['raison'] ?? '' ) ), absint( $_POST['code'] ?? 0 ) );
	// phpcs:enable
	// les robots (Googlebot…) n'ont pas le droit de lire le tableur : leur échec n'en est pas un
	$robot  = preg_match( '/bot|crawl|spider/i', sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ?? '' ) ) );
	$verrou = 'c19_calendrier_' . md5( $message );
	if ( $message && ! $robot && ! get_transient( $verrou ) ) {
		set_transient( $verrou, 1, 10 * MINUTE_IN_SECONDS );
		cimes_19_extension_noter( 'erreur', 'Calendrier de la grimpe', $message );
	}
	wp_die();
}
add_action( 'wp_ajax_cimes_19_calendrier', 'cimes_19_calendrier_signaler' );
add_action( 'wp_ajax_nopriv_cimes_19_calendrier', 'cimes_19_calendrier_signaler' );

add_filter(
	'render_block_core/group',
	function ( $html, $block ) {
		if ( str_contains( $block['attrs']['className'] ?? '', 'c19-calendrier' ) ) {
			$version = get_file_data( CIMES_19_EXTENSION, array( 'Version' => 'Version' ) )['Version'];
			wp_enqueue_script( 'cimes-19-calendrier', plugins_url( 'assets/js/calendrier.js', CIMES_19_EXTENSION ), array(), $version, array( 'strategy' => 'defer', 'in_footer' => true ) );
			wp_add_inline_script( 'cimes-19-calendrier', 'var c19Journal = ' . wp_json_encode( admin_url( 'admin-ajax.php' ) ) . ';', 'before' );
		}
		return $html;
	},
	10,
	2
);
