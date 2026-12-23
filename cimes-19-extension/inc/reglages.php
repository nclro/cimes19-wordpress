<?php
/**
 * Réglages > Cimes 19 : ce qui se change sans nouvelle version de l'extension.
 * - Annonces du forum FSGT (inc/annonces-forum.php) : les récupérer ou non, à quel intervalle, et dans quelles
 *   catégories du forum (numéro à la fin de l'adresse de la catégorie).
 * - Sorties terminées (inc/sorties-terminees.php) : les passer ou non dans « On y était », et le délai pour une sortie
 *   sans date dans l'agenda.
 * - Bandeau d'information (inc/bandeau.php) : message en haut de toutes les pages, lien facultatif, dates d'affichage.
 * En haut de la page, « Voir le journal » : ce que l'extension a fait et ses erreurs (inc/journal.php).
 *
 * Tout est gardé dans le réglage « c19_reglages ». Avant le premier enregistrement de la page, ce sont les valeurs de
 * CIMES_19_REGLAGES, celles d'avant cette page. Une tâche planifiée désactivée est retirée à la visite suivante du site,
 * et un intervalle changé est pris dès l'enregistrement de la page (cimes_19_planifier).
 */

defined( 'ABSPATH' ) || exit;

const CIMES_19_REGLAGES    = array(
	'forum_actif'      => true,
	'forum_intervalle' => 'hourly',
	'forum_categories' => array( 35, 53 ),   // Cimes 19 > Sorties > Annonces, Interclubs > Sorties ouvertes à tous les clubs
	'sorties_actif'    => true,
	'sorties_mois'     => 6,
	'bandeau'          => array( 'message' => '', 'lien' => '', 'debut' => '', 'fin' => '' ),   // dates AAAA-MM-JJ
);
const CIMES_19_INTERVALLES = array( 'hourly', 'twicedaily', 'daily' );   // intervalles de WordPress proposés

function cimes_19_reglage( $cle ) {
	return wp_parse_args( (array) get_option( 'c19_reglages', array() ), CIMES_19_REGLAGES )[ $cle ];
}

// Tâche planifiée $tache inscrite à l'intervalle $intervalle (false : retirée), à partir de $debut. Une tâche déjà
// inscrite à un autre intervalle n'est réinscrite que si $remplacer : seulement à l'enregistrement de la page, car à
// chaque visite, deux visites en même temps l'inscriraient chacune (tâche en double).
function cimes_19_planifier( $tache, $intervalle, $debut, $remplacer = false ) {
	$actuel = wp_get_schedule( $tache );
	if ( $actuel === $intervalle || ( $actuel && $intervalle && ! $remplacer ) ) {
		return;
	}
	wp_clear_scheduled_hook( $tache );
	if ( $intervalle ) {
		wp_schedule_event( $debut, $intervalle, $tache );
	}
}

// Valeurs envoyées par la page : une valeur refusée garde l'ancienne (encore enregistrée à ce moment), avec un message.
function cimes_19_reglages_verifier( $saisie ) {
	$saisie   = (array) $saisie;
	$reglages = array(
		'forum_actif'      => ! empty( $saisie['forum_actif'] ),
		'forum_intervalle' => in_array( $saisie['forum_intervalle'] ?? '', CIMES_19_INTERVALLES, true ) ? $saisie['forum_intervalle'] : cimes_19_reglage( 'forum_intervalle' ),
		'sorties_actif'    => ! empty( $saisie['sorties_actif'] ),
	);
	// « 35, 53 » depuis la page ; déjà un tableau quand WordPress vérifie une 2e fois au premier enregistrement
	$texte      = implode( ',', (array) ( $saisie['forum_categories'] ?? '' ) );
	$categories = array_values( array_unique( array_map( 'intval', preg_split( '/[\s,;]+/', $texte, -1, PREG_SPLIT_NO_EMPTY ) ) ) );
	if ( preg_match( '/^[\d\s,;]+$/', $texte ) && $categories && ! in_array( 0, $categories, true ) ) {
		$reglages['forum_categories'] = $categories;
	} else {
		$reglages['forum_categories'] = cimes_19_reglage( 'forum_categories' );
		add_settings_error( 'c19_reglages', 'forum_categories', 'Catégories du forum : écrire un ou plusieurs numéros séparés par des virgules (ex. « 35, 53 »). Les anciennes sont gardées.' );
	}
	$mois = filter_var( $saisie['sorties_mois'] ?? '', FILTER_VALIDATE_INT, array( 'options' => array( 'min_range' => 1, 'max_range' => 24 ) ) );
	if ( false !== $mois ) {
		$reglages['sorties_mois'] = $mois;
	} else {
		$reglages['sorties_mois'] = cimes_19_reglage( 'sorties_mois' );
		add_settings_error( 'c19_reglages', 'sorties_mois', 'Sorties sans date : écrire un nombre de mois entre 1 et 24. Le délai précédent est gardé.' );
	}
	// Bandeau refusé en entier, l'ancien gardé : un nouveau message ne doit jamais s'afficher aux dates de l'ancien.
	$champ       = function ( $cle ) use ( $saisie ) {
		$valeur = $saisie['bandeau'][ $cle ] ?? '';
		return is_string( $valeur ) ? trim( $valeur ) : '';
	};
	$bandeau     = array(
		'message' => sanitize_text_field( $champ( 'message' ) ),
		// lettres accentuées encodées (%C3%A0…), comme le navigateur les envoie : sinon l'adresse serait refusée
		'lien'    => preg_replace_callback(
			'/[^\x21-\x7e]+/',
			function ( $m ) {
				return rawurlencode( $m[0] );
			},
			$champ( 'lien' )
		),
		'debut'   => $champ( 'debut' ),
		'fin'     => $champ( 'fin' ),
	);
	$date_valide = function ( $date ) {   // vide, ou AAAA-MM-JJ qui existe au calendrier
		return '' === $date || ( preg_match( '/^(\d{4})-(\d{2})-(\d{2})$/', $date, $p ) && checkdate( $p[2], $p[3], $p[1] ) );
	};
	$probleme    = '';
	if ( '' !== $bandeau['lien'] && ! ( preg_match( '#^https?://#', $bandeau['lien'] ) && filter_var( $bandeau['lien'], FILTER_VALIDATE_URL ) ) ) {
		$probleme = 'le lien doit être une adresse complète, commençant par https://';
	} elseif ( ! $date_valide( $bandeau['debut'] ) || ! $date_valide( $bandeau['fin'] ) ) {
		$probleme = 'écrire les dates sous la forme AAAA-MM-JJ';
	} elseif ( '' !== $bandeau['fin'] && $bandeau['fin'] < $bandeau['debut'] ) {
		$probleme = 'la date de fin est avant la date de début';
	} elseif ( '' !== $bandeau['message'] && '' === $bandeau['fin'] ) {
		$probleme = "donner une date de fin, pour que le bandeau s'enlève tout seul";
	} elseif ( '' !== $bandeau['message'] && $bandeau['fin'] < wp_date( 'Y-m-d' ) && cimes_19_reglage( 'bandeau' ) !== $bandeau ) {
		// un bandeau terminé, enregistré de nouveau sans changement avec le reste de la page, n'est pas refusé
		$probleme = 'la date de fin est déjà passée : le bandeau ne s\'afficherait pas';
	}
	if ( $probleme ) {
		$reglages['bandeau'] = cimes_19_reglage( 'bandeau' );
		add_settings_error( 'c19_reglages', 'bandeau', "Bandeau d'information : $probleme. L'ancien bandeau est gardé." );
	} else {
		$reglages['bandeau'] = $bandeau;
	}
	return $reglages;
}

add_action(
	'admin_init',
	function () {
		register_setting( 'cimes-19', 'c19_reglages', array( 'type' => 'array', 'sanitize_callback' => 'cimes_19_reglages_verifier' ) );
	}
);

add_action(
	'admin_menu',
	function () {
		add_options_page( 'Cimes 19', 'Cimes 19', 'manage_options', 'cimes-19', 'cimes_19_reglages_page' );
	}
);

// La page : chaque champ s'appelle c19_reglages[…], que WordPress enregistre (options.php) après
// cimes_19_reglages_verifier.
function cimes_19_reglages_page() {
	if ( isset( $_GET['journal'] ) ) {
		cimes_19_extension_journal_page();   // inc/journal.php
		return;
	}
	$horaires = wp_get_schedules();
	$bandeau  = cimes_19_reglage( 'bandeau' );
	?>
	<div class="wrap">
		<h1>Cimes 19</h1>
		<p><a href="<?php echo esc_url( cimes_19_extension_journal_adresse() ); ?>">Voir le journal</a> : ce que l'extension a fait toute seule, et ce qui n'a pas marché.</p>
		<form method="post" action="options.php">
			<?php settings_fields( 'cimes-19' ); ?>

			<h2>Bandeau d'information</h2>
			<p>Un message en haut de toutes les pages du site, par exemple pour une fermeture exceptionnelle du mur. Il s'affiche du jour de début jusqu'au soir du jour de fin, puis s'enlève tout seul. Pour l'enlever plus tôt : vider le message.</p>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="c19-bandeau-message">Message</label></th>
					<td>
						<input type="text" id="c19-bandeau-message" class="large-text" name="c19_reglages[bandeau][message]" value="<?php echo esc_attr( $bandeau['message'] ); ?>">
						<p class="description">Une ligne de texte, par exemple « Ladoumègue fermé du 22 au 28 décembre ». Vide : pas de bandeau.</p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="c19-bandeau-lien">Lien « En savoir plus »</label></th>
					<td>
						<input type="url" id="c19-bandeau-lien" class="large-text" name="c19_reglages[bandeau][lien]" value="<?php echo esc_attr( $bandeau['lien'] ); ?>" placeholder="https://">
						<p class="description">Facultatif : adresse complète d'une page qui en dit plus (copiée de la barre d'adresse du navigateur).</p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="c19-bandeau-debut">Date de début</label></th>
					<td>
						<input type="date" id="c19-bandeau-debut" name="c19_reglages[bandeau][debut]" value="<?php echo esc_attr( $bandeau['debut'] ); ?>">
						<p class="description">Facultative : premier jour d'affichage. Sans date, le bandeau s'affiche dès l'enregistrement ; avec une date, il apparaît dans la nuit, parfois quelques heures après minuit (les pages gardées en cache sont renouvelées à la première visite qui suit).</p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="c19-bandeau-fin">Date de fin</label></th>
					<td>
						<input type="date" id="c19-bandeau-fin" name="c19_reglages[bandeau][fin]" value="<?php echo esc_attr( $bandeau['fin'] ); ?>">
						<p class="description">Obligatoire avec un message : dernier jour d'affichage. Le bandeau s'enlève dans la nuit qui suit, parfois quelques heures après minuit.</p>
					</td>
				</tr>
			</table>

			<h2>Annonces du forum FSGT</h2>
			<p>Les nouvelles annonces de sorties du forum deviennent des articles brouillons de « Sorties », à relire puis publier. Connexion au forum : menu Discourse &gt; Connection.</p>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row">Récupération</th>
					<td><label><input type="checkbox" name="c19_reglages[forum_actif]" value="1" <?php checked( cimes_19_reglage( 'forum_actif' ) ); ?>> Récupérer les nouvelles annonces</label></td>
				</tr>
				<tr>
					<th scope="row"><label for="c19-forum-intervalle">Intervalle</label></th>
					<td>
						<select id="c19-forum-intervalle" name="c19_reglages[forum_intervalle]">
							<?php foreach ( CIMES_19_INTERVALLES as $intervalle ) : ?>
								<option value="<?php echo esc_attr( $intervalle ); ?>" <?php selected( cimes_19_reglage( 'forum_intervalle' ), $intervalle ); ?>><?php echo esc_html( $horaires[ $intervalle ]['display'] ); ?></option>
							<?php endforeach; ?>
						</select>
						<p class="description">Le passage part à la première visite du site qui suit l'heure prévue.</p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="c19-forum-categories">Catégories du forum</label></th>
					<td>
						<input type="text" id="c19-forum-categories" class="regular-text" name="c19_reglages[forum_categories]" value="<?php echo esc_attr( implode( ', ', cimes_19_reglage( 'forum_categories' ) ) ); ?>">
						<p class="description">Numéros des catégories lues, séparés par des virgules. Le numéro est à la fin de l'adresse de la catégorie sur le forum (…/annonces/<strong>35</strong>). 35 : Cimes 19 &gt; Sorties &gt; Annonces ; 53 : Interclubs &gt; Sorties ouvertes à tous les clubs.</p>
					</td>
				</tr>
			</table>

			<h2>Sorties terminées</h2>
			<p>Chaque nuit, les sorties passées vont de la catégorie « Sorties » à « On y était ». Une sortie bascule le lendemain de la date de fin saisie dans l'agenda.</p>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row">Passage</th>
					<td><label><input type="checkbox" name="c19_reglages[sorties_actif]" value="1" <?php checked( cimes_19_reglage( 'sorties_actif' ) ); ?>> Passer les sorties terminées dans « On y était »</label></td>
				</tr>
				<tr>
					<th scope="row"><label for="c19-sorties-mois">Sorties sans date</label></th>
					<td>
						<input type="number" id="c19-sorties-mois" class="small-text" min="1" max="24" step="1" name="c19_reglages[sorties_mois]" value="<?php echo esc_attr( cimes_19_reglage( 'sorties_mois' ) ); ?>"> mois
						<p class="description">Une sortie sans date dans l'agenda passe dans « On y était » ce nombre de mois après sa publication.</p>
					</td>
				</tr>
			</table>

			<?php submit_button(); ?>
		</form>
	</div>
	<?php
}

// Liens « Réglages » et « Journal » sous le nom de l'extension, dans Extensions.
add_filter(
	'plugin_action_links_' . plugin_basename( CIMES_19_EXTENSION ),
	function ( $liens ) {
		return array_merge( array( '<a href="' . menu_page_url( 'cimes-19', false ) . '">Réglages</a>', '<a href="' . esc_url( cimes_19_extension_journal_adresse() ) . '">Journal</a>' ), $liens );
	}
);
