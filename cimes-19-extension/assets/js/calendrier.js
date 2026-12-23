/**
 * Calendrier de la grimpe (page « Calendrier de la grimpe », adresse calendrier-des-referents ; style : style.css du
 * thème Cimes 19, section 9).
 *
 * Le calendrier reste le tableur Google du club : un onglet par semaine, où chacun s'inscrit. Ce script est chargé
 * seulement sur une page qui contient un groupe de classe « c19-calendrier » (inc/calendrier.php) ; il part du tableur
 * intégré dans ce groupe (bloc « HTML personnalisé » avec l'<iframe> du tableur) et le lit directement chez Google,
 * à chaque visite : c'est toujours à jour, sans passer par le cache du site.
 *
 * 1. Le bon onglet : dans la liste des onglets, celui de la semaine en cours, d'après son nom (« 30 nov. au 5 déc. »,
 *    « 7 au 12 déc. », « 28 déc. au 2 janv. », « 30/11 au 5/12 »), où qu'il soit dans la liste ; le dimanche, c'est
 *    la semaine suivante. Les onglets dont le nom n'est pas une semaine (« Jours fériés », « Objets perdus »…) sont
 *    ignorés ; si aucun nom n'est une semaine, c'est le premier onglet, comme avant. Le tableur intégré et les liens
 *    vers le tableur placés dans le groupe (bouton d'inscription) s'ouvrent sur cet onglet.
 * 2. Les créneaux de la semaine jour par jour, lisibles sur téléphone, et dans chaque jour un mur puis l'autre
 *    (Ladoumègue puis Les Lilas, dans l'ordre du tableur), si la disposition de l'onglet est reconnue :
 *    - une ligne des jours (« lundi 30 », « mercredi 2 »… : une case, souvent fusionnée, au-dessus des créneaux du jour) ;
 *    - juste en dessous, la ligne des créneaux (« C19 - Voisins » et, à la ligne, l'horaire « 12h-13h30 ») ;
 *    - dans la 1re colonne, des lignes « Référent.e … » et « Grimpeur.euse … » ;
 *    - dans la 1re ligne, au-dessus de chaque partie, un titre qui donne le lieu (voir LIEUX ci-dessous).
 *    Les lignes sans étiquette entre les créneaux et les référents (en bleu ciel dans le tableur) sont des notes :
 *    « Fermé », « Fermé pour travaux », « Démontage du mur… ». Une note qui dit que la salle est fermée (FERME) fait
 *    une carte grise « fermé », sans référent, inscrits ni lien « S'inscrire » ; une autre note est écrite sous
 *    l'horaire. Sur la ligne juste au-dessus des jours, seules les fermetures comptent (« FERMÉ À LA GRIMPE JUSQU'AU
 *    31 JUILLET ») ; les lignes plus haut, consignes générales et titres, sont ignorées. Une fermeture datée ne ferme
 *    que les jours qu'elle couvre. Une note fusionnée sur plusieurs créneaux (une journée, un mur, toute la semaine)
 *    vaut pour chacun d'eux : les cases fusionnées sont lues dans la vue « htmlview » de l'onglet (le CSV n'a le
 *    texte que dans la première).
 *    Les colonnes et lignes masquées dans le tableur sont ignorées (l'export CSV de Google les contient, la vue
 *    « htmlview » de l'onglet dit lesquelles sont visibles). Le tableur passe alors en bas, dans « Voir le calendrier
 *    complet ».
 * 3. Sinon, le tableur reste affiché (ouvert sur le bon onglet quand la liste des onglets a pu être lue), avec une
 *    ligne qui dit pourquoi (« Google n'a pas répondu à temps : voici le tableur. ») ; la raison est aussi écrite
 *    dans la console du navigateur, et signalée au site, dans le journal de l'extension. C'est le cas pour une autre
 *    disposition (à la rentrée par exemple), une semaine qui ne peut pas être datée (ni d'après le nom de l'onglet,
 *    ni d'après les titres) ou plus ancienne que la précédente, et quand Google ne répond pas à temps (ATTENTE) ou
 *    que la liste des onglets ou la vue des colonnes visibles ne peut pas être lue : sans elle, des créneaux masqués
 *    seraient affichés comme s'ils existaient.
 *    Chaque lecture chez Google qui échoue est refaite une fois, une seconde plus tard.
 * Sans JavaScript, la page reste telle qu'elle est dans l'éditeur.
 *
 * Pour essayer une autre date : ajouter ?c19-date=2026-12-06 (ou 2026-12-02T21:00) à l'adresse de la page ; cela ne
 * change l'affichage que pour soi.
 */
( function () {
	'use strict';

	// Lieux, reconnus dans le titre de chaque partie de l'onglet (1re ligne du tableur). cle : la couleur du mur est
	// donnée par la classe c19-cal__lieu--<cle> (style.css section 9). Un titre non reconnu sert tel quel de nom de
	// lieu (jusqu'au premier tiret), en gris foncé.
	var LIEUX = [
		{ motif: /ladoum/i, nom: 'Ladoumègue', cle: 'ladoumegue' },
		{ motif: /lilas/i, nom: 'Les Lilas', cle: 'les-lilas' },
	];
	// Mots mis en avant dans le type du créneau (« C19 · Voisins »), majuscules ou non : [ 'voisins', 'caf' ]…
	// (en gras, dans une pastille cerclée : style.css section 9)
	var EN_GRAS = [ 'voisins' ];
	// Note qui ferme le créneau : une de ses phrases, lue sans accents ni majuscules, a un mot de FERME et aucun de
	// PARTIEL (fermeture partielle ou sous condition, ou qui ne parle pas de la salle). « Fermeture… » n'est pas dans
	// FERME : il annonce souvent une fermeture à venir, écrite la semaine d'avant. Exemples de notes qui ferment et qui
	// ne ferment pas : outils/tester-calendrier.js.
	var FERME = /\bferme(e|es|s)?\b|\bannule(e|es|s)?\b|indisponib|pas de (grimpe|creneau|seance)|pas d.escalade/;
	var FERME_EN_TETE = new RegExp( '^\\W*(?:' + FERME.source + ')' );   // la note commence par la fermeture
	var PARTIEL = /ferme\w*( \w+)? (plus )?tot\b|en avance|(\ba|\bdes|avant|apres|vers|partir de|jusqu.a)\s+\d{1,2}\s*(h|[:.]\d)|\bferme(e|es|s)? aux\b(?! vacances)|\bsi\b|\bs.il\b|sans (de )?referent|(solidaire|reunion|vestiaire|douche|tapis)\w* (est |sont )?(ferme|annule|indisponib)|pas de grimpe solidaire/;
	// en millisecondes, pour toute la lecture (la liste des onglets, puis les deux autres adresses ensemble ; Google
	// met parfois 5 s à répondre à une seule) : au-delà, Google est considéré comme muet (le tableur reste affiché)
	var ATTENTE = 20000;
	var UN_JOUR = 864e5;   // en millisecondes
	var JOURS = [ 'dimanche', 'lundi', 'mardi', 'mercredi', 'jeudi', 'vendredi', 'samedi' ];   // dans l'ordre de getDay()
	var JOUR = new RegExp( '^\\s*(' + JOURS.join( '|' ) + ')\\b\\D*(\\d{1,2})?', 'i' );
	var MOIS = [ 'jan', 'fev', 'mar', 'avr', 'mai', 'juin', 'juil', 'aou', 'sep', 'oct', 'nov', 'dec' ];

	// ---------- Petits outils ----------

	function el( balise, classe, texte ) {
		var e = document.createElement( balise );
		if ( classe ) {
			e.className = classe;
		}
		if ( texte ) {
			e.textContent = texte;
		}
		return e;
	}
	function sansAccents( texte ) {
		return String( texte ).normalize( 'NFD' ).replace( /[\u0300-\u036f]/g, '' ).toLowerCase();
	}
	// La note ferme-t-elle le créneau de ce jour ? Une note datée (« jusqu'au 20/4 », « jusqu'au 1er novembre »,
	// « du 19/10 au 01/11 », « du lundi 21 au mercredi 23 ») ne vaut que pour les jours qu'elle couvre, bornes
	// comprises ; de même pour les jours cités après « le » ou « les » (« le jeudi 24 », « les 24 et 25 »,
	// « le dimanche », « les samedis et dimanches »). Une note sans date, ou un créneau sans date (jour null), vaut
	// pour tout l'onglet. Une réserve n'importe où dans la phrase (« Fermé, réouverture à 20h ») en fait une simple
	// note. Un point entre deux chiffres (« 18.30 ») ne coupe pas la phrase.
	function fermeLe( note, jour ) {
		var t = sansAccents( note );
		var ferme = t.split( /[!?;·\n]|\.(?!\d)/ ).some( function ( phrase ) {
			return FERME.test( phrase ) && ! PARTIEL.test( phrase );
		} );
		if ( ! ferme || ! jour ) {
			return ferme;
		}
		var nomsJours = JOURS.join( '|' );
		// jour, puis mois en chiffres ou en lettres ; « hors », « inclus » et « compris » ne sont pas pris pour un mois
		var nombre = '\\s+(\\d{1,2})(?:er)?\\b(?:\\s*/\\s*(\\d{1,2})|\\s+(?!(?:hors|inclus|compris)\\b)([a-z]{3,}))?';
		var date = '(?:\\s+(?:' + nomsJours + '))?' + nombre;
		var debut = dateLue( t.match( new RegExp( '\\bdu' + date ) ), jour );
		var fin = dateLue( t.match( new RegExp( '\\b(?:jusqu.)?au' + date ) ), jour );
		if ( debut || fin ) {
			return ! ( debut && jour < debut ) && ! ( fin && jour > fin );
		}
		// jours cités : une date (pas si le nombre est suivi d'un autre mot qu'un mois : « les 2 prochaines semaines »),
		// ou un jour de la semaine ; « et » ne compte qu'après un premier jour cité (« les 24 et 25 », pas « fermé lundi
		// et mardi »)
		var cites = [];
		var motif = new RegExp( '\\b(les?|et)(?:\\s+(' + nomsJours + ')s?\\b)?(?:' + nombre + ')?', 'g' );
		var r;
		while ( ( r = motif.exec( t ) ) ) {
			if ( 'et' === r[ 1 ] && ! cites.length ) {
				continue;
			}
			var d = r[ 3 ] && dateLue( r.slice( 2 ), jour );   // jour, mois en chiffres, mois en lettres : comme pour « du »
			if ( d ) {
				cites.push( d.toDateString() );
			} else if ( r[ 2 ] ) {
				cites.push( r[ 2 ] );
			}
		}
		if ( ! cites.length ) {
			return true;
		}
		return cites.indexOf( jour.toDateString() ) >= 0 || cites.indexOf( JOURS[ jour.getDay() ] ) >= 0;
	}
	// Date trouvée par fermeLe : le jour, et le mois écrit en chiffres ou en lettres ; sans mois écrit, celui qui
	// met la date au plus près du créneau (« du 30 au 2 » sur la semaine du 30 novembre), et l'année de même
	// (« jusqu'au 2/1 » écrit fin décembre). Pas de date si le mot qui suit n'est pas un mois (« au 1er étage »), ni
	// pour un mois impossible (« 19/13 »).
	function dateLue( r, jour ) {
		if ( ! r ) {
			return null;
		}
		var m = r[ 2 ] ? r[ 2 ] - 1 : r[ 3 ] ? mois( r[ 3 ] ) : jour.getMonth();
		if ( m < 0 || m > 11 ) {
			return null;
		}
		var pas = r[ 2 ] || r[ 3 ] ? 12 : 1;
		return [ -pas, 0, pas ].map( function ( e ) {
			return new Date( jour.getFullYear(), m + e, +r[ 1 ] );
		} ).sort( function ( a, b ) {
			return Math.abs( a - jour ) - Math.abs( b - jour );
		} )[ 0 ];
	}
	function plusJours( date, n ) {
		return new Date( date.getFullYear(), date.getMonth(), date.getDate() + n );
	}
	// « mercredi 2 décembre », « mardi 1er décembre »
	function jourLong( date ) {
		var texte = new Intl.DateTimeFormat( 'fr-FR', { weekday: 'long', day: 'numeric', month: 'long' } ).format( date );
		return 1 === date.getDate() ? texte.replace( /\b1\b/, '1er' ) : texte;
	}
	// numéro du mois (0 = janvier) d'après son nom, entier ou abrégé (« déc. », « décembre ») ; -1 sinon
	function mois( mot ) {
		var m = sansAccents( mot ).replace( /[^a-z]/g, '' );
		for ( var k = 0; k < 12 && m.length >= 3; k++ ) {
			if ( m.indexOf( MOIS[ k ] ) === 0 ) {
				return k;
			}
		}
		return -1;
	}
	// lettre de colonne du tableur : 0 → A, 25 → Z, 26 → AA
	function colonne( j ) {
		var s = '';
		for ( j++; j > 0; j = Math.floor( ( j - 1 ) / 26 ) ) {
			s = String.fromCharCode( 65 + ( ( j - 1 ) % 26 ) ) + s;
		}
		return s;
	}
	// date et heure du moment ; ?c19-date=AAAA-MM-JJ ou AAAA-MM-JJTHH:MM dans l'adresse pour essayer une autre date
	function maintenant() {
		var essai = new URLSearchParams( location.search ).get( 'c19-date' ) || '';
		var r = essai.match( /^(\d{4})-(\d{2})-(\d{2})(?:T(\d{2}):(\d{2}))?$/ );
		var ici = new Date();
		return r ? new Date( +r[ 1 ], r[ 2 ] - 1, +r[ 3 ], r[ 4 ] ? +r[ 4 ] : ici.getHours(), r[ 5 ] ? +r[ 5 ] : ici.getMinutes() ) : ici;
	}
	// Texte lu à une adresse chez Google. Une lecture qui échoue (panne passagère de Google ou du réseau) est refaite
	// une fois, une seconde plus tard, sauf si le délai commun est dépassé. signal : le délai commun à toutes les
	// lectures d'un calendrier (ATTENTE), s'il est connu du navigateur ; deuxieme : c'est déjà la seconde tentative.
	function lire( adresse, signal, deuxieme ) {
		return fetch( adresse, signal ? { signal: signal } : {} ).then( function ( reponse ) {
			if ( ! reponse.ok ) {
				var refus = new Error( 'Réponse ' + reponse.status + ' de Google pour ' + adresse );
				refus.code = reponse.status;
				throw refus;
			}
			return reponse.text();
		} ).catch( function ( erreur ) {
			if ( deuxieme || ( signal && signal.aborted ) ) {
				erreur.google = true;   // Google ou le réseau, pas une erreur de ce script
				throw erreur;
			}
			return new Promise( function ( suite ) {
				setTimeout( suite, 1000 );
			} ).then( function () {
				return lire( adresse, signal, true );
			} );
		} );
	}
	// Erreur qui fait afficher le tableur, avec la raison donnée aux visiteurs.
	function repli( raison ) {
		var erreur = new Error( raison );
		erreur.raison = raison;
		return erreur;
	}

	// Problème signalé au site, qui le note dans le journal de l'extension (inc/calendrier.php, où toute nouvelle raison
	// est à ajouter). Rien pendant un essai (?c19-date).
	function signaler( raison, code ) {
		if ( ! window.c19Journal || ! navigator.sendBeacon || new URLSearchParams( location.search ).has( 'c19-date' ) ) {
			return;
		}
		navigator.sendBeacon( window.c19Journal, new URLSearchParams( { action: 'cimes_19_calendrier', raison: raison, code: code || 0 } ) );
	}

	// ---------- Les semaines (noms des onglets) ----------

	// Semaine décrite par un texte (nom d'onglet ou titre) : { debut, fin } à minuit, ou null.
	// Sans année écrite, on prend l'année où la semaine commence un lundi (un vieil onglet « 1 au 6 déc. » de l'an
	// dernier n'est pas lu comme du mardi 1er au dimanche 6 de cette année), et parmi elles la plus proche d'aujourd'hui.
	function semaineDe( texte, aujourdhui ) {
		var t = sansAccents( texte );
		var d1, m1, d2, m2, an, r;
		r = t.match( /(\d{1,2})\s*\/\s*(\d{1,2})(?:\/\d{2,4})?\s*(?:au|a|-|–)\s*(\d{1,2})\s*\/\s*(\d{1,2})(?:\/(\d{2,4}))?/ );
		if ( r ) {   // « 30/11 au 5/12 »
			d1 = +r[ 1 ];
			m1 = r[ 2 ] - 1;
			d2 = +r[ 3 ];
			m2 = r[ 4 ] - 1;
			an = r[ 5 ];
		} else {     // « 30 nov. au 5 déc. », « 7 au 12 déc. », « 30 novembre au 5 décembre 2026 »
			r = t.match( /(\d{1,2})(?:er)?\s*([a-z]{3,}\.?)?\s*(?:\d{4}\s*)?(?:au|a|-|–)\s*(\d{1,2})(?:er)?\s*([a-z]{3,})\.?\s*(\d{4})?/ );
			if ( ! r ) {
				return null;
			}
			d1 = +r[ 1 ];
			d2 = +r[ 3 ];
			m2 = mois( r[ 4 ] );
			m1 = r[ 2 ] ? mois( r[ 2 ] ) : ( d1 <= d2 ? m2 : m2 - 1 );   // « 28 au 2 janv. » : 28 décembre
			if ( r[ 2 ] && m1 < 0 ) {
				return null;   // le mot avant « au » n'est pas un mois
			}
			an = r[ 5 ];
		}
		if ( m2 < 0 || m2 > 11 || m1 > 11 ) {
			return null;
		}
		var annees = an ? [ an.length === 2 ? 2000 + +an : +an ] : [ aujourdhui.getFullYear() - 1, aujourdhui.getFullYear(), aujourdhui.getFullYear() + 1 ];
		var meilleure = null;
		annees.forEach( function ( a ) {
			var fin = new Date( a, m2, d2 );
			var debut = new Date( a, m1, d1 );
			if ( debut > fin ) {
				debut = new Date( a - 1, m1, d1 );   // « 28 déc. au 2 janv. »
			}
			var ecart = Math.abs( fin - aujourdhui );
			var lundi = 1 === debut.getDay();
			if ( fin.getDate() === d2 && debut.getDate() === d1 && ( fin - debut ) / UN_JOUR < 14 &&
				( ! meilleure || lundi > meilleure.lundi || ( lundi === meilleure.lundi && ecart < meilleure.ecart ) ) ) {
				meilleure = { debut: debut, fin: fin, ecart: ecart, lundi: lundi };
			}
		} );
		return meilleure;
	}

	// Onglets du tableur ({ nom, gid }), lus dans la page « htmlview » de Google (vide si elle a changé de forme).
	function lireOnglets( html ) {
		var onglets = [];
		var motif = /items\.push\(\{name:\s*"((?:[^"\\]|\\.)*)"[^}]*?gid:\s*"(\d+)"/g;
		var r;
		while ( ( r = motif.exec( html ) ) ) {
			var nom = r[ 1 ];
			try {
				nom = JSON.parse( '"' + nom.replace( /\\x([0-9a-f]{2})/gi, '\\u00$1' ) + '"' );
			} catch ( e ) {}
			onglets.push( { nom: nom, gid: r[ 2 ] } );
		}
		return onglets;
	}

	// Semaine à afficher : celle en cours (le dimanche, la suivante), sinon la prochaine prête, sinon la plus récente ;
	// null si aucun nom d'onglet n'est une semaine. Deux onglets pour la même semaine : le premier de la liste.
	function semaineEnCours( onglets, aujourdhui ) {
		var semaines = onglets.map( function ( o, k ) {
			var s = semaineDe( o.nom, aujourdhui );
			return s && { gid: o.gid, debut: s.debut, fin: s.fin, rang: k };
		} ).filter( Boolean ).sort( function ( a, b ) {
			return a.debut - b.debut || a.rang - b.rang;
		} );
		return semaines.filter( function ( s ) {
			return s.fin >= aujourdhui;
		} )[ 0 ] || semaines[ semaines.length - 1 ] || null;
	}

	// ---------- Le contenu d'un onglet ----------

	// Colonnes et lignes visibles d'un onglet, d'après sa vue « htmlview » (les masquées n'y sont pas) :
	// { colonnes, lignes }, chacune un ensemble de numéros (0 = A ou 1re ligne) ; null si la vue ne dit rien des
	// colonnes (page d'erreur de Google, par exemple) : on ne sait pas alors lesquelles sont masquées.
	function lireVisibles( html, gid ) {
		var visibles = { colonnes: null, lignes: null };
		var motif = new RegExp( 'id="' + gid + '([CR])(\\d+)"', 'g' );
		var r;
		while ( ( r = motif.exec( html ) ) ) {
			var cle = 'C' === r[ 1 ] ? 'colonnes' : 'lignes';
			visibles[ cle ] = visibles[ cle ] || {};
			visibles[ cle ][ r[ 2 ] ] = true;
		}
		return visibles.colonnes ? visibles : null;
	}
	// les cases des colonnes et lignes masquées sont vidées, comme si elles n'existaient pas
	function sansMasquees( lignes, visibles ) {
		return lignes.map( function ( ligne, i ) {
			return visibles.lignes && ! visibles.lignes[ i ] ? [] : ligne.map( function ( c, j ) {
				return visibles.colonnes && ! visibles.colonnes[ j ] ? '' : c;
			} );
		} );
	}
	// Cases fusionnées d'un onglet, d'après sa vue « htmlview » : fusions[ i ][ j ] = { col, texte } de la case qui
	// couvre la colonne j de la ligne i (col : sa première colonne visible ; texte : le sien dans la vue, pour une case
	// qui commence dans une colonne masquée, vide dans le CSV). Cette vue n'a pas les colonnes et lignes masquées :
	// ses cases sont rangées sur les colonnes visibles, et une case fusionnée sur plusieurs lignes (rowspan) est
	// absente des lignes du dessous, où son texte n'est pas répété. Si une ligne ne couvre pas exactement les colonnes
	// visibles (vue changée par Google), aucune fusion n'est lue : mieux vaut une note sur un seul créneau que des noms
	// sous le mauvais.
	function lireFusions( html, gid, visibles ) {
		var cols = Object.keys( visibles.colonnes ).map( Number ).sort( function ( a, b ) {
			return a - b;
		} );
		var fusions = {};
		var prises = [];   // prises[ k ][ p ] : case venue d'au-dessus à la place p de la k-ième ligne visible
		var juste = true;
		var doc = new DOMParser().parseFromString( html, 'text/html' );
		doc.querySelectorAll( 'th[id^="' + gid + 'R"]' ).forEach( function ( th, k ) {
			var ligne = [];
			fusions[ th.id.slice( gid.length + 1 ) ] = ligne;
			var dessus = prises[ k ] || [];
			var p = 0;
			function venuesDuDessus() {
				for ( ; p in dessus; p++ ) {
					ligne[ cols[ p ] ] = dessus[ p ];
				}
			}
			th.parentNode.querySelectorAll( 'td:not([class*="freezebar"])' ).forEach( function ( td ) {
				venuesDuDessus();
				var fusion = { col: cols[ p ], texte: td.textContent };
				var dessous = { col: cols[ p ], texte: '' };
				for ( var n = 0; n < td.colSpan; n++ ) {
					ligne[ cols[ p + n ] ] = fusion;
					for ( var m = 1; m < td.rowSpan; m++ ) {
						prises[ k + m ] = prises[ k + m ] || [];
						prises[ k + m ][ p + n ] = dessous;
					}
				}
				p += td.colSpan;
			} );
			venuesDuDessus();
			juste = juste && p === cols.length;
		} );
		if ( ! juste ) {
			console.warn( 'Calendrier de la grimpe : cases fusionnées non lues (vue du tableur inattendue).' );
			signaler( 'Cases fusionnées non lues' );
		}
		return juste ? fusions : {};
	}

	// Tableau de lignes de cases, d'après le CSV donné par Google (cases entre guillemets, retours à la ligne permis).
	function lireCsv( texte ) {
		var lignes = [];
		var ligne = [];
		var cas = '';
		var guillemets = false;
		for ( var i = 0; i < texte.length; i++ ) {
			var c = texte[ i ];
			if ( guillemets ) {
				if ( '"' === c && '"' === texte[ i + 1 ] ) {
					cas += '"';
					i++;
				} else if ( '"' === c ) {
					guillemets = false;
				} else {
					cas += c;
				}
			} else if ( '"' === c ) {
				guillemets = true;
			} else if ( ',' === c ) {
				ligne.push( cas );
				cas = '';
			} else if ( '\n' === c || '\r' === c ) {
				if ( '\r' === c && '\n' === texte[ i + 1 ] ) {
					i++;
				}
				ligne.push( cas );
				lignes.push( ligne );
				ligne = [];
				cas = '';
			} else {
				cas += c;
			}
		}
		if ( cas || ligne.length ) {
			ligne.push( cas );
			lignes.push( ligne );
		}
		return lignes;
	}

	// Dernière case remplie d'une ligne, à gauche de la colonne j (comprise), sans aller avant la colonne min.
	function aGauche( ligne, j, min ) {
		for ( ; j >= min; j-- ) {
			if ( ligne[ j ] && ligne[ j ].trim() ) {
				return ligne[ j ].trim();
			}
		}
		return '';
	}

	// Créneaux de l'onglet, ou null si sa disposition n'est pas reconnue. fusions : voir lireFusions.
	function lireCreneaux( lignes, fusions, semaine, aujourdhui ) {
		var iJours = -1;
		var premiere = -1;
		for ( var i = 0; i < Math.min( lignes.length, 20 ) && iJours < 0; i++ ) {
			var avecJour = [];
			lignes[ i ].forEach( function ( c, j ) {
				if ( JOUR.test( c ) ) {
					avecJour.push( j );
				}
			} );
			if ( avecJour.length >= 2 ) {
				iJours = i;
				premiere = avecJour[ 0 ];
			}
		}
		if ( iJours < 0 || premiere < 1 || ! lignes[ iJours + 1 ] ) {
			return null;
		}
		var jours = lignes[ iJours ];
		var titres = lignes[ 0 ];
		var cols = [];
		lignes[ iJours + 1 ].forEach( function ( c, j ) {
			if ( j >= premiere && c.trim() ) {
				cols.push( j );
			}
		} );
		// rôle de chaque ligne, d'après son étiquette (les colonnes avant celle du premier jour)
		var referents = [];
		var grimpeurs = [];
		var lignesNotes = [];
		for ( i = iJours + 2; i < lignes.length; i++ ) {
			var etiquette = sansAccents( lignes[ i ].slice( 0, premiere ).join( ' ' ) ).trim();
			// note fusionnée depuis la 1re colonne sur les jours : son texte est à la place de l'étiquette
			var fusionDepuisEtiquette = fusions[ i ] && fusions[ i ][ premiere ] && fusions[ i ][ premiere ].col < premiere;
			if ( /^referent/.test( etiquette ) ) {
				referents.push( i );
			} else if ( /^grimpeu/.test( etiquette ) ) {
				grimpeurs.push( i );
			} else if ( ( ! etiquette || fusionDepuisEtiquette ) && ! referents.length && ! grimpeurs.length ) {
				lignesNotes.push( i );
			}
		}
		if ( ! cols.length || ! grimpeurs.length ) {
			return null;
		}
		// sans semaine d'après le nom de l'onglet : celle écrite dans les titres de la 1re ligne
		semaine = semaine || semaineDe( titres.join( ' ' ), aujourdhui );

		return cols.map( function ( j, k ) {
			// un créneau occupe ses colonnes jusqu'au créneau suivant (2 colonnes fusionnées en général)
			var finCol = k + 1 < cols.length ? cols[ k + 1 ] : j + ( k ? j - cols[ k - 1 ] : 2 );
			// textes de la ligne i dans les colonnes du créneau, dont celui d'une case fusionnée venue de plus à gauche
			function cases( i ) {
				var textes = [];
				for ( var c = j; c < finCol; c++ ) {
					var fusion = fusions[ i ] && fusions[ i ][ c ];
					var texte = ( fusion ? lignes[ i ][ fusion.col ] || fusion.texte : lignes[ i ][ c ] || '' ).trim();
					if ( texte && textes.indexOf( texte ) < 0 ) {
						textes.push( texte );
					}
				}
				return textes.join( ' · ' );
			}
			// en-tête du créneau : l'horaire (la ligne avec « 12h ») et le reste (« C19 - Voisins »)
			var heure = '';
			var type = [];
			lignes[ iJours + 1 ][ j ].split( '\n' ).forEach( function ( l ) {
				l = l.trim();
				if ( ! heure && /\d{1,2}\s*h/i.test( l ) ) {
					heure = l;
				} else if ( l ) {
					type.push( l );
				}
			} );
			var h = heure.match( /(\d{1,2})\s*h\s*(\d{2})?\s*[-–à]+\s*(\d{1,2})\s*h\s*(\d{2})?/i );
			var debut = h ? h[ 1 ] * 60 + ( +h[ 2 ] || 0 ) : -1;   // en minutes depuis minuit
			var fin = h ? h[ 3 ] * 60 + ( +h[ 4 ] || 0 ) : -1;
			if ( h && fin <= debut ) {
				fin += 24 * 60;   // « 20h-0h » : finit à minuit (ou après)
			}
			// jour : « mercredi 2 » placé au-dessus ; sa date, d'après le début de la semaine
			var jour = aGauche( jours, j, premiere );
			var r = jour.match( JOUR );
			var date = null;
			for ( var n = -1; r && r[ 2 ] && semaine && n < 14 && ! date; n++ ) {
				var d = plusJours( semaine.debut, n );
				date = d.getDate() === +r[ 2 ] ? d : null;
			}
			function fermeCeJour( note ) {
				return fermeLe( note, date );
			}
			var auDessus = iJours > 1 ? cases( iJours - 1 ) : '';
			// « Fermé » écrit à la place du référent (cases du créneau fusionnées, par exemple) : une note, pas un nom ;
			// seulement si la case commence par la fermeture (« Julie, annulé » reste un référent)
			var nomsReferents = referents.map( cases ).filter( Boolean );
			var fermetures = nomsReferents.filter( function ( texte ) {
				return FERME_EN_TETE.test( sansAccents( texte ) );
			} );
			var notes = ( fermeCeJour( auDessus ) ? [ auDessus ] : [] ).concat( lignesNotes.map( cases ).filter( Boolean ), fermetures );
			var titre = aGauche( titres, j, premiere );
			var lieu = LIEUX.filter( function ( l ) {
				return l.motif.test( titre );
			} )[ 0 ] || { nom: titre.split( /\s[-–]\s|\n/ )[ 0 ].slice( 0, 40 ), cle: '' };
			// la plage seule est remise en forme (« 18h00-22h30 » → « 18h – 22h30 ») ; une ligne qui dit autre chose
			// (« 18h00 ou 18h30-22h30 », « 8h-18h (jour férié) ») est affichée telle qu'elle est écrite
			var horaire = h && h[ 0 ] === heure ? h[ 1 ] + 'h' + ( +h[ 2 ] ? h[ 2 ] : '' ) + ' – ' + h[ 3 ] + 'h' + ( +h[ 4 ] ? h[ 4 ] : '' ) : heure;
			// tiret avec un espace d'au moins un côté (« C19 - Voisins », « C19 -CAF ») ; pas dans « Saint-Denis »
			var texteType = type.join( ' ' ).replace( /\s+[-–]\s*|\s*[-–]\s+/g, ' · ' ).replace( /\s+/g, ' ' );
			return {
				col: j,
				jour: jour,
				date: date,
				cle: date ? +date : sansAccents( jour ),   // pour regrouper les créneaux d'un même jour
				lieu: lieu,
				heure: horaire || texteType,   // sans horaire, le type (« C19 · Voisins ») prend sa place
				type: horaire ? texteType : '',
				debut: debut,
				fin: fin,
				referents: nomsReferents.filter( function ( texte ) {
					return fermetures.indexOf( texte ) < 0;
				} ),
				inscrits: grimpeurs.map( cases ).filter( Boolean ),
				notes: notes,
				ferme: notes.some( fermeCeJour ),
				// lien « S'inscrire » : la case du jour, au-dessus du créneau ; le tableur s'ouvre en montrant, à partir
				// de cette ligne, le jour, les créneaux, les référents et les inscrits (une case plus bas mettrait la case
				// en haut à gauche de l'écran, sans ces en-têtes)
				cellule: colonne( j ) + ( iJours + 1 ),
			};
		} );
	}

	// ---------- Montage sur la page ----------

	// mots de EN_GRAS en une seule expression (caractères spéciaux, comme + ou ., pris tels quels) ; null si la liste
	// est vide
	var motsEnGras = EN_GRAS.filter( Boolean ).map( function ( mot ) {
		return mot.replace( /[.*+?^${}()|[\]\\]/g, '\\$&' );
	} ).join( '|' );
	var enGras = motsEnGras ? new RegExp( '(' + motsEnGras + ')', 'i' ) : null;

	// type du créneau, avec les mots de EN_GRAS en gras (split, avec les parenthèses de enGras, garde les mots
	// trouvés, aux places impaires)
	function typeDuCreneau( texte ) {
		var span = el( 'span', 'c19-cal__type' );
		( enGras ? texte.split( enGras ) : [ texte ] ).forEach( function ( morceau, i ) {
			span.append( i % 2 ? el( 'strong', '', morceau ) : morceau );
		} );
		return span;
	}

	// sous Node, sans page : seulement les fonctions essayées par outils/tester-calendrier.js
	if ( typeof document === 'undefined' ) {
		module.exports = { fermeLe: fermeLe, lireCreneaux: lireCreneaux };
		return;
	}

	document.querySelectorAll( '.c19-calendrier' ).forEach( function ( groupe ) {
		var cadre = groupe.querySelector( 'iframe[src*="docs.google.com/spreadsheets/d/"]' );
		var liens = groupe.querySelectorAll( 'a[href*="docs.google.com/spreadsheets/d/"]' );
		var source = ( cadre && cadre.src ) || ( liens[ 0 ] && liens[ 0 ].href ) || '';
		var id = ( source.match( /\/spreadsheets\/d\/([\w-]+)/ ) || [] )[ 1 ];
		if ( ! id ) {
			return;
		}
		var base = 'https://docs.google.com/spreadsheets/d/' + id;
		var ici = maintenant();
		var aujourdhui = plusJours( ici, 0 );
		var minutes = ici.getHours() * 60 + ici.getMinutes();
		// délai commun à toutes les lectures (AbortController : connu aussi des téléphones un peu anciens)
		var signal = null;
		if ( typeof AbortController !== 'undefined' ) {
			var controle = new AbortController();
			setTimeout( function () {
				controle.abort();
			}, ATTENTE );
			signal = controle.signal;
		}

		// la vue, juste avant le tableur intégré (ou à la fin du groupe s'il n'y a qu'un lien) ; le tableur est rangé
		// dans « Voir le calendrier complet », et ressorti si les créneaux ne peuvent pas être affichés
		var vue = el( 'div', 'c19-cal' );
		var semaineTexte = el( 'p', 'c19-cal__semaine' );
		var statut = el( 'p', 'c19-cal__statut', 'Lecture du calendrier…' );
		statut.setAttribute( 'role', 'status' );
		var jours = el( 'div', 'c19-cal__jours' );
		vue.append( semaineTexte, statut, jours );
		var tiroir = el( 'details', 'c19-cal__tableur' );
		tiroir.append( el( 'summary', '', 'Voir le calendrier complet' ) );
		if ( cadre ) {   // le tableur peut être plus bas dans le groupe (dans un bloc Colonnes, par exemple)
			cadre.before( vue );
			cadre.after( tiroir );
			tiroir.append( cadre );
		} else {
			groupe.append( vue );
		}

		lire( base + '/htmlview', signal ).then( function ( html ) {
			var onglets = lireOnglets( html );
			if ( ! onglets.length ) {
				throw repli( 'Les onglets n\'ont pas pu être lus chez Google' );
			}
			// aucun nom d'onglet n'est une semaine : le premier onglet, comme avant
			var s = semaineEnCours( onglets, aujourdhui ) || { gid: onglets[ 0 ].gid };
			// tableur intégré et liens du groupe : sur l'onglet de la semaine
			if ( cadre ) {
				var u = new URL( cadre.src );
				u.searchParams.set( 'gid', s.gid );
				u.hash = 'gid=' + s.gid;
				cadre.src = u.href;
			}
			liens.forEach( function ( a ) {
				var v = new URL( a.href );
				v.hash = 'gid=' + s.gid;
				a.href = v.href;
			} );
			// les cases (masquées comprises) et la vue qui dit lesquelles sont visibles, les deux indispensables
			return Promise.all( [
				lire( base + '/export?format=csv&gid=' + s.gid, signal ),
				lire( base + '/htmlview/sheet?headers=true&gid=' + s.gid, signal ),
			] ).then( function ( lu ) {
				var visibles = lireVisibles( lu[ 1 ], s.gid );
				if ( ! visibles ) {
					throw repli( 'Les colonnes masquées n\'ont pas pu être lues chez Google' );
				}
				var creneaux = lireCreneaux( sansMasquees( lireCsv( lu[ 0 ] ), visibles ), lireFusions( lu[ 1 ], s.gid, visibles ), s.debut ? s : null, aujourdhui );
				if ( ! creneaux ) {
					throw repli( 'Présentation de l\'onglet non reconnue' );
				}
				// fin de la semaine : d'après le nom de l'onglet, sinon le dernier jour daté ; sans aucun jour daté,
				// ou plus ancienne que la semaine précédente, ses créneaux ne sont pas présentés comme ceux de la semaine
				var dates = creneaux.map( function ( c ) {
					return +c.date;
				} ).filter( Boolean );
				var fin = s.fin || new Date( Math.max.apply( null, dates ) );
				if ( ! dates.length ) {
					throw repli( 'Les jours de l\'onglet n\'ont pas pu être datés' );
				}
				if ( fin < plusJours( aujourdhui, -7 ) ) {
					throw repli( 'Pas encore d\'onglet pour cette semaine' );
				}
				if ( fin < aujourdhui ) {
					semaineTexte.textContent = 'La semaine en cours n\'est pas encore dans le tableur : voici la précédente.';
				}
				afficher( creneaux, s );
			} );
		} ).then( function () {
			statut.textContent = '';
		}, function ( erreur ) {   // le tableur, comme avant, avec la raison au-dessus (et dans la console)
			var raison = erreur.raison || ( signal && signal.aborted ? 'Google n\'a pas répondu à temps' : erreur.google ? 'Lecture impossible chez Google' : 'Erreur du script' );
			if ( window.console ) {
				console.warn( 'Calendrier de la grimpe, tableur affiché : ' + raison + ( erreur.raison ? '' : ' (' + erreur + ')' ) );
			}
			signaler( raison, erreur.code );
			jours.textContent = '';
			semaineTexte.textContent = '';
			statut.textContent = raison + ( cadre ? ' : voici le tableur.' : '.' );
			if ( cadre ) {
				tiroir.replaceWith( cadre );
			}
		} );

		// créneaux jour par jour, et dans chaque jour mur par mur ; les jours passés de la semaine sont repliés en tête
		function afficher( creneaux, s ) {
			// lieux de la semaine, dans l'ordre du tableur ; leur nom n'est affiché que s'il y en a plusieurs
			var murs = creneaux.map( function ( c ) {
				return c.lieu.nom;
			} ).filter( function ( nom, i, tous ) {
				return tous.indexOf( nom ) === i;
			} );
			var parJour = [];
			var ordre = {};   // sans date : les jours dans l'ordre du tableur
			creneaux.forEach( function ( c, i ) {
				if ( ! ( c.cle in ordre ) ) {
					ordre[ c.cle ] = i;
				}
			} );
			creneaux.slice().sort( function ( a, b ) {
				return ( a.date && b.date ? a.date - b.date : ordre[ a.cle ] - ordre[ b.cle ] ) || a.debut - b.debut || a.col - b.col;
			} ).forEach( function ( c ) {
				var dernier = parJour[ parJour.length - 1 ];
				if ( dernier && dernier.cle === c.cle ) {
					dernier.creneaux.push( c );
				} else {
					parJour.push( { cle: c.cle, date: c.date, jour: c.jour, creneaux: [ c ] } );
				}
			} );
			function estPasse( j ) {
				return j.date && j.date < aujourdhui;
			}
			var passes = parJour.filter( estPasse );
			if ( passes.length ) {
				var replis = el( 'details', 'c19-cal__passes' );
				replis.append( el( 'summary', '', passes.length > 1 ? 'Jours passés (' + passes.length + ')' : 'Jour passé' ) );
				passes.forEach( function ( j ) {
					replis.append( blocJour( j, s, murs ) );
				} );
				jours.append( replis );
			}
			parJour.filter( function ( j ) {
				return ! estPasse( j );
			} ).forEach( function ( j ) {
				jours.append( blocJour( j, s, murs ) );
			} );
			if ( ! parJour.length ) {
				jours.append( el( 'p', 'c19-cal__vide', 'Aucun créneau cette semaine.' ) );
			}
		}

		function blocJour( j, s, murs ) {
			var bloc = el( 'section', 'c19-cal__jour' );
			var titre = el( 'h2', 'c19-cal__titre-jour' );
			var ecart = j.date ? Math.round( ( j.date - aujourdhui ) / UN_JOUR ) : NaN;
			if ( 0 === ecart || 1 === ecart ) {
				titre.append( el( 'span', 'c19-cal__quand', 0 === ecart ? 'Aujourd\'hui' : 'Demain' ), ' ' );
			}
			if ( 0 === ecart ) {
				bloc.classList.add( 'c19-cal__jour--aujourdhui' );
			}
			titre.append( j.date ? jourLong( j.date ) : j.jour );
			bloc.append( titre );
			// les créneaux de chaque mur, sous son nom s'il y a plusieurs lieux dans la semaine
			murs.forEach( function ( mur ) {
				var siens = j.creneaux.filter( function ( c ) {
					return c.lieu.nom === mur;
				} );
				if ( ! siens.length ) {
					return;
				}
				if ( murs.length > 1 ) {
					var lieu = siens[ 0 ].lieu;
					bloc.append( el( 'h3', 'c19-cal__titre-mur' + ( lieu.cle ? ' c19-cal__lieu--' + lieu.cle : '' ), lieu.nom ) );
				}
				var liste = el( 'ul', 'c19-cal__creneaux' );
				siens.forEach( function ( c ) {
					liste.append( carte( c, s, 0 === ecart && c.fin >= 0 && c.fin <= minutes, ecart < 0 ) );
				} );
				bloc.append( liste );
			} );
			return bloc;
		}

		// fini : créneau d'aujourd'hui déjà terminé ; passe : créneau d'un jour passé. Ni l'un ni l'autre n'a de lien
		// « S'inscrire » ; un jour passé dit « Pas de référent » et « Pas d'inscrits » (sans « encore » ni « pour l'instant »).
		// Un créneau fermé n'a que sa note, en gris (la couleur d'une carte sans état : style.css du thème, section 9).
		function carte( c, s, fini, passe ) {
			var ouvert = c.referents.length > 0;
			var li = el( 'li', 'c19-cal__creneau c19-cal__creneau--' + ( c.ferme ? 'ferme' : ouvert ? 'ouvert' : 'attente' ) );
			li.classList.toggle( 'c19-cal__creneau--fini', fini );
			var haut = el( 'p', 'c19-cal__haut' );
			haut.append( el( 'span', 'c19-cal__heure', c.heure ) );
			if ( c.type ) {
				haut.append( ' ', typeDuCreneau( c.type ) );
			}
			if ( fini ) {
				haut.append( ' ', el( 'span', 'c19-cal__type', '(terminé)' ) );
			}
			li.append( haut );
			if ( c.ferme ) {
				var raison = el( 'p', 'c19-cal__referent' );
				raison.append( el( 'strong', '', c.notes.join( ' · ' ) ) );
				li.append( raison );
				return li;
			}
			if ( c.notes.length ) {
				var note = el( 'p', 'c19-cal__note' );
				note.append( el( 'span', 'c19-cal__type', c.notes.join( ' · ' ) ) );
				li.append( note );
			}
			var referent = el( 'p', 'c19-cal__referent' );
			if ( ouvert ) {
				referent.append( c.referents.length > 1 ? 'Référents : ' : 'Référent : ', el( 'strong', '', c.referents.join( ', ' ) ) );
			} else {
				referent.textContent = passe ? 'Pas de référent' : 'Pas encore de référent';
			}
			var inscrits = el( 'p', 'c19-cal__inscrits' );
			var n = c.inscrits.length;
			if ( n ) {
				inscrits.append( el( 'strong', '', n + ( n > 1 ? ' inscrits' : ' inscrit' ) ), ' : ' + c.inscrits.join( ', ' ) );
			} else {
				inscrits.append( el( 'strong', '', passe ? 'Pas d\'inscrits' : 'Pas d\'inscrits pour l\'instant' ) );
			}
			li.append( referent, inscrits );
			if ( ! fini && ! passe && s.gid ) {
				var a = el( 'a', 'c19-cal__inscrire', 'S\'inscrire' );
				a.href = base + '/edit#gid=' + s.gid + '&range=' + c.cellule;
				a.target = '_blank';
				a.rel = 'noopener';
				a.setAttribute( 'aria-label', 'S\'inscrire le ' + ( c.date ? jourLong( c.date ) : c.jour ) + ( c.heure ? ', ' + c.heure : '' ) + ( c.lieu.nom ? ', ' + c.lieu.nom : '' ) + ' (tableur Google, nouvel onglet)' );
				li.append( a );
			}
			return li;
		}
	} );
}() );
