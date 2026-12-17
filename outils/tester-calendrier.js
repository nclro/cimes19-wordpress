/**
 * Test de la règle des fermetures du Calendrier de la grimpe (fermeLe de cimes-19-extension/assets/js/calendrier.js,
 * avec FERME, PARTIEL et dateLue), sans navigateur : une note du tableur ferme-t-elle le créneau, et ce jour-là ?
 * Notes réelles du tableur, et d'autres plausibles.
 * Usage : node outils/tester-calendrier.js (outils/verifier.sh le lance par Docker).
 */
var fermeLe = require( '../cimes-19-extension/assets/js/calendrier.js' ).fermeLe;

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
];

var cas = fermees.map( function ( note ) {
	return [ note, null, true ];
} ).concat( notes.map( function ( note ) {
	return [ note, null, false ];
} ), datees );
var echecs = 0;
cas.forEach( function ( c ) {
	var obtenu = fermeLe( c[ 0 ], c[ 1 ] && new Date( c[ 1 ] + 'T00:00' ) );
	if ( obtenu !== c[ 2 ] ) {
		echecs++;
		console.log( 'ÉCHEC : « ' + c[ 0 ] + ' »' + ( c[ 1 ] ? ' le ' + c[ 1 ] : '' ) + ( c[ 2 ] ? ' devrait fermer' : ' ne devrait pas fermer' ) );
	}
} );
console.log( 'calendrier : ' + ( cas.length - echecs ) + ' cas bons, ' + echecs + ' en échec' );
process.exit( echecs ? 1 : 0 );
