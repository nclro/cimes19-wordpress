<?php
/**
 * Mises à jour de l'extension, depuis les releases de son dépôt GitHub (l'« Update URI » de son en-tête) : WordPress
 * les montre dans Extensions et dans Tableau de bord > Mises à jour, et les installe comme les autres, toutes seules si
 * « Activer les mises à jour auto » est cliqué en face de l'extension. La dernière release est demandée à GitHub quand
 * WordPress cherche des mises à jour (deux fois par jour, et à l'ouverture de ces pages). Si GitHub ne répond pas,
 * aucune mise à jour n'est proposée, et le journal le dit (inc/journal.php). Chargé même avec un ancien thème
 * Cimes 19, pour que l'extension se mette à jour.
 * Repris de l'extension Quickdrawn (dépôt nclro/wp-quickdrawn, quickdrawn/inc/updates.php).
 */

defined( 'ABSPATH' ) || exit;

const CIMES_19_EXTENSION_DEPOT = 'https://github.com/nclro/cimes19-wordpress';
const CIMES_19_EXTENSION_DERNIERE_RELEASE = 'https://api.github.com/repos/nclro/cimes19-wordpress/releases/latest';

/**
 * La mise à jour qu'offre une release de GitHub, d'après son JSON décodé en tableaux : la version de son étiquette
 * (v1.2.0 donne 1.2.0), le cimes-19-extension.zip qu'elle porte, et les versions de WordPress et de PHP qu'il faut,
 * écrites dans ses notes par la CI. Null pour tout le reste : pas de réponse, autre étiquette, pas de zip.
 */
function cimes_19_extension_mise_a_jour( $release ) {
	if ( ! is_array( $release ) || ! preg_match( '/^v(\d+\.\d+\.\d+)$/', $release['tag_name'] ?? '', $version ) ) {
		return null;
	}
	$notes = (string) ( $release['body'] ?? '' );
	preg_match( '/^Requires at least: *([\d.]+)/m', $notes, $wordpress );
	preg_match( '/^Requires PHP: *([\d.]+)/m', $notes, $php );
	foreach ( $release['assets'] ?? array() as $fichier ) {
		if ( 'cimes-19-extension.zip' === ( $fichier['name'] ?? '' ) ) {
			return array(
				// Le dossier de l'extension : WordPress en a besoin pour remettre l'ancienne version après un échec.
				'slug'         => 'cimes-19-extension',
				'version'      => $version[1],
				'url'          => $release['html_url'] ?? CIMES_19_EXTENSION_DEPOT,
				'package'      => $fichier['browser_download_url'] ?? '',
				'requires'     => $wordpress[1] ?? '',
				'requires_php' => $php[1] ?? '',
			);
		}
	}
	return null;
}

/** La dernière release de l'extension, telle que GitHub la donne ; un tableau vide si GitHub ne répond pas. */
function cimes_19_extension_derniere_release() {
	// Un user-agent à elle : celui de WordPress donnerait à GitHub l'adresse du site.
	$reponse = wp_remote_get( CIMES_19_EXTENSION_DERNIERE_RELEASE, array( 'user-agent' => 'Cimes 19' ) );
	$code    = wp_remote_retrieve_response_code( $reponse );
	if ( 200 !== $code ) {
		cimes_19_extension_noter( 'erreur', 'Mises à jour', "GitHub n'a pas donné la dernière version de l'extension (" . ( is_wp_error( $reponse ) ? $reponse->get_error_message() : "erreur $code" ) . ').' );
		return array();
	}
	return json_decode( wp_remote_retrieve_body( $reponse ), true );
}

add_filter(
	'update_plugins_github.com',
	function ( $mise_a_jour, $extension ) {
		if ( CIMES_19_EXTENSION_DEPOT !== $extension['UpdateURI'] ) {
			return $mise_a_jour;
		}
		return cimes_19_extension_mise_a_jour( cimes_19_extension_derniere_release() ) ?? $mise_a_jour;
	},
	10,
	2
);

// Les « Détails » de l'extension, depuis Extensions ou Tableau de bord > Mises à jour : ceux de sa dernière release,
// et non de WordPress.org, où elle n'est pas.
add_filter(
	'plugins_api',
	function ( $resultat, $action, $demande ) {
		if ( 'plugin_information' !== $action || 'cimes-19-extension' !== ( $demande->slug ?? '' ) ) {
			return $resultat;
		}
		$release     = cimes_19_extension_derniere_release();
		$mise_a_jour = cimes_19_extension_mise_a_jour( $release );
		if ( ! $mise_a_jour ) {
			return $resultat;
		}
		return (object) array(
			'name'          => 'Cimes 19',
			'slug'          => 'cimes-19-extension',
			'external'      => true, // Pas de lien vers une page de WordPress.org.
			'version'       => $mise_a_jour['version'],
			'homepage'      => CIMES_19_EXTENSION_DEPOT,
			'download_link' => $mise_a_jour['package'],
			'requires'      => $mise_a_jour['requires'],
			'requires_php'  => $mise_a_jour['requires_php'],
			'sections'      => array( 'changelog' => nl2br( esc_html( $release['body'] ?? '' ) ) ),
		);
	},
	10,
	3
);

// Après l'installation ou la mise à jour d'un thème, quel qu'il soit (Cimes 19 dépend aussi de Twenty Twenty-Five, son
// parent), ou de cette extension, automatique, d'un clic ou par téléversement d'un zip, WP Fastest Cache vide ses pages et ses CSS/JS
// minifiés (true), comme son bouton « Vider le cache et les CSS/JS minifiés » : leurs styles et scripts ont pu changer.
// Quickdrawn, elle, prévient par son action quickdrawn_updated (inc/cache.php).
add_action(
	'upgrader_process_complete',
	function ( $installateur, $details ) {
		$type       = $details['type'] ?? '';
		// La liste de WordPress pour une mise à jour ; pour un zip téléversé, l'extension qu'il a installée (false si échec).
		$extensions = 'plugin' === $type ? (array) ( $details['plugins'] ?? $details['plugin'] ?? $installateur->plugin_info() ) : array();
		if ( 'theme' === $type || in_array( plugin_basename( CIMES_19_EXTENSION ), $extensions, true ) ) {
			do_action( 'wpfc_clear_all_cache', true );
		}
	},
	10,
	2
);
