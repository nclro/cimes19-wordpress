<?php
/**
 * Journal : ce que l'extension a fait toute seule (« Info » : sortie passée dans « On y était », annonce du forum
 * importée…) et ce qui n'a pas marché (« Erreur » : connexion au forum, image pas copiée, calendrier Google illisible
 * chez un visiteur…). Il se lit dans Réglages > Cimes 19 > « Voir le journal ».
 *
 * Il est gardé dans le réglage « c19_journal » : les CIMES_19_EXTENSION_JOURNAL_MAX dernières lignes, les plus récentes
 * d'abord. Un message qui se répète reste sur une seule ligne, avec le nombre de fois. N'y mettre ni clé d'API, ni
 * donnée sur les visiteurs. Chargé même avec un ancien thème Cimes 19, comme les mises à jour, qui y notent leurs
 * erreurs.
 *
 * Pour noter une ligne : cimes_19_extension_noter( 'erreur', 'Annonces du forum', 'le message', n° d'article ).
 */

defined( 'ABSPATH' ) || exit;

const CIMES_19_EXTENSION_JOURNAL     = 'c19_journal';
const CIMES_19_EXTENSION_JOURNAL_MAX = 200;

/**
 * Note une ligne : $niveau « info » ou « erreur », $partie de l'extension, $message, et l'article concerné s'il y en a un.
 * shortcut: deux passages qui notent au même instant peuvent perdre une ligne ; une table à part si cela gêne un jour.
 */
function cimes_19_extension_noter( $niveau, $partie, $message, $article = 0 ) {
	// caractères de 4 octets (émojis…) enlevés : la base du site les refuse, et tout le journal ne serait plus enregistré
	$message = mb_substr( (string) preg_replace( '/[\x{10000}-\x{10FFFF}]/u', '', $message ), 0, 500 );
	// durées et tailles des erreurs de connexion (« after 20001 milliseconds ») : différentes à chaque fois, même problème
	$cle     = md5( $partie . '|' . $article . '|' . preg_replace( '/\d+ (milliseconds|ms|bytes|out of)\b/', '$1', $message ) );
	wp_cache_delete( CIMES_19_EXTENSION_JOURNAL, 'options' );   // relu en base : un passage du forum dure des minutes
	$journal = (array) get_option( CIMES_19_EXTENSION_JOURNAL, array() );
	$avant   = $journal[ $cle ] ?? array( 'fois' => 0, 'premiere' => time() );
	$ligne   = array(
		'niveau'   => $niveau,
		'partie'   => $partie,
		'message'  => $message,
		'article'  => (int) $article,
		'fois'     => $avant['fois'] + 1,
		'premiere' => $avant['premiere'],
		'derniere' => time(),
	);
	update_option( CIMES_19_EXTENSION_JOURNAL, array_slice( array( $cle => $ligne ) + $journal, 0, CIMES_19_EXTENSION_JOURNAL_MAX, true ), false );
}

function cimes_19_extension_journal_adresse() {
	return admin_url( 'options-general.php?page=cimes-19&journal=1' );
}

// La page du journal, affichée par cimes_19_reglages_page (inc/reglages.php), donc aux seuls administrateurs.
function cimes_19_extension_journal_page() {
	$journal = (array) get_option( CIMES_19_EXTENSION_JOURNAL, array() );
	_prime_post_caches( array_filter( array_column( $journal, 'article' ) ), false, false );   // articles lus en une requête, pour leurs liens
	?>
	<div class="wrap">
		<h1>Journal de Cimes 19</h1>
		<p><a href="<?php menu_page_url( 'cimes-19' ); ?>">← Réglages</a></p>
		<p>Ce que l'extension a fait toute seule (Info) et ce qui n'a pas marché (Erreur), le plus récent d'abord. Un message qui se répète reste sur une seule ligne. Les <?php echo (int) CIMES_19_EXTENSION_JOURNAL_MAX; ?> dernières lignes sont gardées.</p>
		<p>Calendrier de la grimpe : l'erreur est signalée par le navigateur d'un visiteur, et comptée une fois par tranche de 10 minutes au plus. Une erreur isolée peut venir de sa connexion ; si elle se répète, regarder le tableur.</p>
		<?php if ( ! $journal ) : ?>
			<p>Rien de noté pour l'instant.</p>
		<?php else : ?>
			<div style="overflow-x: auto">
				<table class="widefat striped">
					<thead>
						<tr><th scope="col">Dernière fois</th><th scope="col">Niveau</th><th scope="col">Partie</th><th scope="col">Message</th><th scope="col">Fois</th><th scope="col">Première fois</th></tr>
					</thead>
					<tbody>
						<?php foreach ( $journal as $ligne ) : ?>
							<?php $lien = $ligne['article'] && 'trash' !== get_post_status( $ligne['article'] ) ? get_edit_post_link( $ligne['article'] ) : ''; ?>
							<tr>
								<td><?php echo esc_html( wp_date( 'd/m/Y H:i', $ligne['derniere'] ) ); ?></td>
								<td><?php echo 'erreur' === $ligne['niveau'] ? '<strong>Erreur</strong>' : 'Info'; ?></td>
								<td><?php echo esc_html( $ligne['partie'] ); ?></td>
								<td>
									<?php echo esc_html( $ligne['message'] ); ?>
									<?php if ( $lien ) : ?>
										<a href="<?php echo esc_url( $lien ); ?>">Ouvrir l'article</a>
									<?php endif; ?>
								</td>
								<td><?php echo (int) $ligne['fois']; ?></td>
								<td><?php echo esc_html( wp_date( 'd/m/Y H:i', $ligne['premiere'] ) ); ?></td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			</div>
		<?php endif; ?>
	</div>
	<?php
}
