<?php
/**
 * Plugin Name: Cimes 19
 * Plugin URI: https://github.com/nclro/cimes19-wordpress
 * Description: Ce que fait le site du club Cimes 19 (cimes19.fr), à côté du thème Cimes 19 qui porte son apparence : correctifs de l'agenda Event Post, pastilles de filtre d'Actus & sorties, sorties terminées, Calendrier de la grimpe, annonces du forum FSGT importées en brouillons, bandeau d'information.
 * Version: 1.5.0
 * Requires at least: 6.7
 * Requires PHP: 7.4
 * Author: nclro
 * Author URI: https://github.com/nclro
 * License: GPL-3.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-3.0.html
 * Text Domain: cimes-19-extension
 * Update URI: https://github.com/nclro/cimes19-wordpress
 *
 * Chaque fonction est dans son fichier de inc/ (mode d'emploi en tête de chacun) ; le style est dans le thème.
 */

defined( 'ABSPATH' ) || exit;

// Fichier principal de l'extension. Le thème Cimes 19 regarde si cette constante existe pour savoir si l'extension est là.
const CIMES_19_EXTENSION = __FILE__;

// Les mises à jour depuis GitHub, et le journal où elles notent leurs erreurs, chargés tout de suite : même avec un ancien
// thème, l'extension doit pouvoir se mettre à jour.
require __DIR__ . '/inc/journal.php';
require __DIR__ . '/inc/mises-a-jour.php';

// Les autres fichiers de inc/ sont chargés une fois le thème chargé. Les thèmes d'avant cette extension (jusqu'à la 1.5.10, sur
// le site au 04/12/2026) faisaient déjà tout ou partie de cela eux-mêmes : avec eux, l'extension ne fait que ses mises à jour
// et le signale, sinon les mêmes fonctions déclarées deux fois arrêteraient le site (erreur fatale). Ils sont reconnus à
// cimes_19_event_post_jquery, présente dans tous (de la 1.2.3 à la 1.5.10), alors que les sorties terminées, par
// exemple, manquent à la 1.5.6.
add_action(
	'after_setup_theme',
	function () {
		if ( function_exists( 'cimes_19_event_post_jquery' ) ) {
			add_action(
				'admin_notices',
				function () {
					if ( current_user_can( 'activate_plugins' ) ) {
						wp_admin_notice( "L'extension Cimes 19 ne fait que ses mises à jour : le thème Cimes 19 installé fait déjà tout le reste lui-même. Installer la version du thème faite pour aller avec cette extension (dépôt cimes19-wordpress-theme).", array( 'type' => 'warning' ) );
					}
				}
			);
			return;
		}
		require __DIR__ . '/inc/reglages.php';
		require __DIR__ . '/inc/cache.php';
		require __DIR__ . '/inc/event-post.php';
		require __DIR__ . '/inc/pastilles.php';
		require __DIR__ . '/inc/sorties-terminees.php';
		require __DIR__ . '/inc/calendrier.php';
		require __DIR__ . '/inc/annonces-forum.php';
		require __DIR__ . '/inc/bandeau.php';
	}
);

// Extension désactivée : ses tâches planifiées (sorties terminées, annonces du forum, cache vidé pour le bandeau) sont
// retirées (elles n'auraient plus rien à lancer).
register_deactivation_hook(
	__FILE__,
	function () {
		wp_clear_scheduled_hook( 'cimes_19_sorties_terminees' );
		wp_clear_scheduled_hook( 'cimes_19_annonces_forum' );
		wp_clear_scheduled_hook( 'cimes_19_bandeau_cache' );
	}
);
