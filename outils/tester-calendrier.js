/**
 * Test de la règle des fermetures du Calendrier de la grimpe (fermeLe de cimes-19-extension/assets/js/calendrier.js,
 * avec FERME, PARTIEL et dateLue), sans navigateur : une note du tableur ferme-t-elle le créneau, et ce jour-là ?
 * Notes réelles du tableur, et d'autres plausibles. Puis la lecture d'un petit onglet (lireCreneaux) : où sont lues
 * les notes et les fermetures.
 * Usage : node outils/tester-calendrier.js (outils/verifier.sh le lance par Docker).
 */
var calendrier = require( '../cimes-19-extension/assets/js/calendrier.js' );
var fermeLe = calendrier.fermeLe;

var fermees = [
	'Fermé',
	'FERMÉ',
	'Fermé pour travaux',
	'Pas de grimpe',
	'Salle fermée suite aux inondations',
	'Fermé aux vacances de Noël',
	'Fermé les 24 et 25 hors samedi',
	'Annulé',
	'Mur indisponible',
	'Pas de créneau cette semaine',
	'fermé 8h-18h',
	'Fermé (AG du club)',
	'Fermé au public',
	'Indisponibilité du mur le samedi 15/05/2026 8h-18h',
	'FERMÉ À LA GRIMPE JUSQU\'AU 31 JUILLET 2026',
	'Salle innondée la semaine dernière, fermé jusqu\'au 20/4',
	'Fermé. Si vous voulez grimper, allez aux Lilas',
	'Fermé pour travaux, réouverture au plus tôt en mars',
	'Fermé · Réunion à 19h',
	'Fermé, AG du club',
];
var notes = [
	'Fermeture à 21h',
	'Fermé à 21h',
	'ferme à 21 h',
	'fermé dès 21h',
	'Fermé à partir de 21 heures',
	'Fermé jusqu\'à 20h',
	'Le gymnase ferme tôt ce soir',
	'La salle ferme exceptionnellement plus tôt (20h)',
	'se renseigner si le gymnase ferme plus tôt',
	'fermé aux voisins',
	'Le mur reste fermé sans référent',
	'fermé s\'il n\'y a pas de référent',
	'la salle doit fermer s\'il n\'y a pas de référents',
	'Fermeture de la salle du 19/10/2026 au 01/11/2026',
	'Démontage du mur',
	'Ouverture exceptionnellement à 18h30',
	'Jour férié : ouvert de 10h à 18h',
	'Grimpe solidaire annulée',
	'Pas de grimpe solidaire ce soir',
	'Tapis indisponibles',
	'Douches fermées, venir en tenue',
	'Réunion annulée',
	'Fermé à 18:30',
	'Fermé à 18.30',
	'Fermé après 20:00',
	'S\'il n\'y a pas de référent, la salle est fermée',
	'Fermé, réouverture à 20h',
	'Fermé, ouverture à 19h30',
	'Fermé, sauf si un référent est présent',
	'Fermé, si besoin allez aux Lilas',
];
// [ note, jour du créneau, la note le ferme-t-elle ? ]
var datees = [
	[ 'Salle fermée du 19/10 au 01/11', '2026-10-12', false ],
	[ 'Salle fermée du 19/10 au 01/11', '2026-10-19', true ],
	[ 'Salle fermée du 19/10 au 01/11', '2026-11-01', true ],
	[ 'Salle fermée du 19/10 au 01/11', '2026-11-02', false ],
	[ 'fermé jusqu\'au 20/4', '2026-04-18', true ],
	[ 'fermé jusqu\'au 20/4', '2026-04-21', false ],
	[ 'SALLE FERMEE JUSQU\'AU 1er NOVEMBRE : TRAVAUX ECLAIRAGE', '2026-10-24', true ],
	[ 'SALLE FERMEE JUSQU\'AU 1er NOVEMBRE : TRAVAUX ECLAIRAGE', '2026-11-02', false ],
	[ 'FERMÉ À LA GRIMPE JUSQU\'AU 31 JUILLET 2026', '2026-07-04', true ],
	[ 'FERMÉ À LA GRIMPE JUSQU\'AU 31 JUILLET 2026', '2026-08-03', false ],
	[ 'Fermé du lundi 21 au mercredi 23', '2026-12-22', true ],
	[ 'Fermé du lundi 21 au mercredi 23', '2026-12-24', false ],
	[ 'Fermé du 30 au 2', '2026-11-30', true ],
	[ 'Fermé du 30 au 2', '2026-12-02', true ],
	[ 'Fermé du 30 au 2', '2026-12-03', false ],
	[ 'Fermé jusqu\'au 2/1', '2026-12-28', true ],
	[ 'Fermé jusqu\'au 2/1', '2027-01-04', false ],
	[ 'Fermé du 24 au 26 déc.', '2026-12-23', false ],
	[ 'Fermé du 24 au 26 déc.', '2026-12-25', true ],
	[ 'Fermé', '2026-12-25', true ],
	[ 'Fermé, AG au 1er étage', '2026-12-10', true ],
	[ 'Fermé, AG au 1er étage', '2026-12-22', true ],
	[ 'Fermé jusqu\'au 5/13', '2026-12-22', true ],
	[ 'Fermé le jeudi 24', '2026-12-24', true ],
	[ 'Fermé le jeudi 24', '2026-12-22', false ],
	[ 'Fermé les 24 et 25 hors samedi', '2026-12-25', true ],
	[ 'Fermé les 24 et 25 hors samedi', '2026-12-26', false ],
	[ 'Fermé le 24/12', '2026-12-23', false ],
	[ 'Mur fermé le dimanche', '2026-12-27', true ],
	[ 'Mur fermé le dimanche', '2026-12-21', false ],
	[ 'Fermé les samedis et dimanches', '2026-12-26', true ],
	[ 'Fermé les samedis et dimanches', '2026-12-24', false ],
	[ 'Indisponibilité du mur le samedi 15/05/2026 8h-18h', '2026-05-15', true ],
	[ 'Indisponibilité du mur le samedi 15/05/2026 8h-18h', '2026-05-11', false ],
	[ 'Fermé lundi et mardi', '2026-12-24', true ],
	[ 'Fermé le soir', '2026-12-22', true ],
	[ 'Fermé les 2 prochaines semaines', '2026-12-22', true ],
	[ 'Fermé pendant les 2 semaines de vacances', '2026-12-22', true ],
	[ 'Fermé jusqu\'au 23 inclus', '2026-12-23', true ],
	[ 'Fermé jusqu\'au 23 inclus', '2026-12-24', false ],
	[ 'Fermé du 22 au 24 inclus', '2026-12-25', false ],
];

var nbCas = 0;
var echecs = 0;
function verifier( nom, attendu, obtenu ) {
	nbCas++;
	if ( JSON.stringify( obtenu ) !== JSON.stringify( attendu ) ) {
		echecs++;
		console.log( 'ÉCHEC : ' + nom + ' : ' + JSON.stringify( obtenu ) + ' au lieu de ' + JSON.stringify( attendu ) );
	}
}

fermees.map( function ( note ) {
	return [ note, null, true ];
} ).concat( notes.map( function ( note ) {
	return [ note, null, false ];
} ), datees ).forEach( function ( c ) {
	verifier( '« ' + c[ 0 ] + ' »' + ( c[ 1 ] ? ' le ' + c[ 1 ] : '' ), c[ 2 ], fermeLe( c[ 0 ], c[ 1 ] && new Date( c[ 1 ] + 'T00:00' ) ) );
} );

// Petit onglet de la semaine du lundi 21/12/2026 : créneaux du lundi (colonnes B-C) et du mardi (D-E), une ligne de
// notes (ligneNote), un référent par jour ; fusions : comme lireFusions les donne (ligne => colonne => case).
function onglet( ligneNote, referentMardi ) {
	return [
		[ '', 'Ladoumègue', '', '', '' ],
		[ '', 'lundi 21', '', 'mardi 22', '' ],
		[ '', 'C19\n18h-22h', '', 'C19\n18h-22h', '' ],
		ligneNote,
		[ 'Référent.e', 'Julie', '', referentMardi, '' ],
		[ 'Grimpeur.euse', 'Paul', '', '', '' ],
	];
}
var semaine = { debut: new Date( 2026, 11, 21 ) };
var depuisA = { col: 0, texte: 'Fermé pour travaux' };
// [ nom, lignes, fusions, attendu pour chaque créneau : [ fermé, notes, référents ] ]
var onglets = [
	[ 'note sous le lundi', onglet( [ '', 'Fermé', '', '', '' ], 'Marc' ), {}, [ [ true, [ 'Fermé' ], [ 'Julie' ] ], [ false, [], [ 'Marc' ] ] ] ],
	[ 'note fusionnée depuis la colonne A', onglet( [ 'Fermé pour travaux', '', '', '', '' ], 'Marc' ), { 3: [ depuisA, depuisA, depuisA, depuisA, depuisA ] }, [ [ true, [ 'Fermé pour travaux' ], [ 'Julie' ] ], [ true, [ 'Fermé pour travaux' ], [ 'Marc' ] ] ] ],
	[ 'ligne avec étiquette : pas une note', onglet( [ 'Clubs autorisés', 'Fermé', '', '', '' ], 'Marc' ), {}, [ [ false, [], [ 'Julie' ] ], [ false, [], [ 'Marc' ] ] ] ],
	[ 'FERMÉ à la place du référent', onglet( [ '', '', '', '', '' ], 'FERMÉ' ), {}, [ [ false, [], [ 'Julie' ] ], [ true, [ 'FERMÉ' ], [] ] ] ],
	[ 'référent qui annule : reste un référent', onglet( [ '', '', '', '', '' ], 'Marc, annulé' ), {}, [ [ false, [], [ 'Julie' ] ], [ false, [], [ 'Marc, annulé' ] ] ] ],
	[ 'Pas d\'escalade à la place du référent', onglet( [ '', '', '', '', '' ], 'Pas d\'escalade' ), {}, [ [ false, [], [ 'Julie' ] ], [ true, [ 'Pas d\'escalade' ], [] ] ] ],
	[ 'fermeture passée à la place du référent : note', onglet( [ '', '', '', '', '' ], 'FERMÉ jusqu\'au 20/12' ), {}, [ [ false, [], [ 'Julie' ] ], [ false, [ 'FERMÉ jusqu\'au 20/12' ], [] ] ] ],
];
onglets.forEach( function ( o ) {
	var creneaux = calendrier.lireCreneaux( o[ 1 ], o[ 2 ], semaine, new Date( 2026, 11, 21 ) );
	o[ 3 ].forEach( function ( attendu, k ) {
		var c = creneaux && creneaux[ k ];
		verifier( 'onglet « ' + o[ 0 ] + ' », créneau ' + ( k + 1 ), attendu, c ? [ c.ferme, c.notes, c.referents ] : null );
	} );
} );
console.log( 'calendrier : ' + ( nbCas - echecs ) + ' cas bons, ' + echecs + ' en échec' );
process.exit( echecs ? 1 : 0 );
