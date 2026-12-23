=== Cimes 19 ===
Contributors: nclro
Requires at least: 6.7
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 1.5.0
License: GPL-3.0-or-later
License URI: https://www.gnu.org/licenses/gpl-3.0.html

Ce que fait le site du club Cimes 19 (cimes19.fr), à côté du thème Cimes 19 qui porte son apparence.

== Description ==

Extension du site du club Cimes 19 (cimes19.fr), faite pour lui seul : correctifs de l'agenda Event Post, pastilles
de filtre d'Actus & sorties, sorties terminées, Calendrier de la grimpe, annonces du forum FSGT importées en
brouillons, bandeau d'information. Le thème Cimes 19 (dépôt cimes19-wordpress-theme) porte l'apparence du site.
Code source et versions : https://github.com/nclro/cimes19-wordpress

== Où modifier quoi ==

Chaque fonction est dans son fichier de inc/, avec son mode d'emploi en tête. Tout le style (pastilles, agenda,
calendrier) est dans le style.css du thème Cimes 19 : l'extension ne fait que le contenu.

* Agenda (extension Event Post) : inc/event-post.php. jQuery chargé pour les scripts d'Event Post (Twenty
  Twenty-Five ne le charge pas) ; évènements gardés dans les listes « à venir » jusqu'au soir de leur dernier jour
  (un évènement saisi sans heure disparaissait dès minuit) ; pages 2, 3… de la liste de l'agenda ; flèches « et »
  autour des numéros de page. Style : thème, section 8.
* Pastilles de filtre d'Actus & sorties (« Tout », Vie du club, FSGT… Récits) : inc/pastilles.php. Menu « Pastilles
  Actus & sorties », dans Apparence > Éditeur > Navigation (un lien = une pastille, un sous-menu = un groupe séparé par
  un trait, l'ordre du menu = l'ordre des pastilles). L'extension crée ce menu une seule fois, à la première visite de
  l'administration. Une catégorie supprimée puis recréée doit être remise dans le menu. Chaque pastille mène à la page
  de sa catégorie, qui affiche la même barre avec sa pastille en évidence. Les pastilles remplissent le groupe de
  classe c19-filtres-actu que le thème place sur la page Actus & sorties et les pages de catégorie
  (patterns/filtres-actu.php). Style : thème, section 7.
* Sorties terminées (chaque nuit, les sorties passées vont de « Sorties » à « On y était ») : inc/sorties-terminees.php,
  mode d'emploi en tête. Activer ou non, délai pour une sortie sans date dans l'agenda : Réglages > Cimes 19. Tâche
  planifiée « cimes_19_sorties_terminees », visible et lançable à la main avec l'extension WP Crontrol.
* Calendrier de la grimpe (page calendrier-des-referents : un bloc Groupe de classe « c19-calendrier » y contient le
  tableur Google intégré et le bouton vers le tableur) : inc/calendrier.php et assets/js/calendrier.js, mode d'emploi
  en tête du script, avec ses réglages : LIEUX (lieux et clé de couleur de chacun), EN_GRAS (« Voisins »), ATTENTE
  (délai de Google). Couleur de chaque mur : style.css du thème, section 9.
* Annonces du forum FSGT (toutes les heures, les nouvelles annonces des catégories Cimes 19 > Sorties > Annonces et
  Interclubs > Sorties ouvertes à tous les clubs du forum deviennent des articles brouillons de « Sorties », à relire
  puis publier) : inc/annonces-forum.php, mode d'emploi en tête, avec ses réglages techniques (CIMES_19_FORUM_…).
  Activer ou non, intervalle, catégories du forum : Réglages > Cimes 19. Connexion au forum : réglages de WP
  Discourse (Discourse > Connection). Tâche planifiée « cimes_19_annonces_forum », visible et lançable à la main avec
  WP Crontrol ; en cas de problème, l'administration le signale, avec un lien « Réessayer maintenant ».
* Bandeau d'information (message « dernière minute » en haut de toutes les pages, juste sous le menu, par exemple
  pour une fermeture exceptionnelle du mur) : inc/bandeau.php, mode d'emploi en tête. Message, lien « En savoir plus »
  facultatif, date de début facultative et date de fin, obligatoire avec un message : Réglages > Cimes 19. Affiché
  jusqu'au soir du jour de fin, puis enlevé tout seul. Style : thème, classe c19-alerte (style.css section 11).
* Réglages > Cimes 19 : inc/reglages.php. Bandeau d'information, annonces du forum (activer ou non, intervalle,
  catégories du forum) et sorties terminées (activer ou non, délai pour une sortie sans date), gardés dans le réglage
  c19_reglages. Une tâche désactivée est retirée ; un intervalle changé est pris dès l'enregistrement de la page.
  Annonces réactivées : reprise aux annonces des 30 derniers jours, pas à toutes celles publiées pendant la pause.
* Journal : inc/journal.php. Ce que l'extension a fait toute seule (Info : sorties passées dans « On y était »,
  annonces importées, bandeau affiché ou enlevé) et ce qui n'a pas marché (Erreur : connexion au forum, annonce ou
  image pas importée, calendrier Google illisible chez un visiteur, catégorie des sorties disparue, GitHub muet). Il
  se lit dans Réglages > Cimes 19 > « Voir le journal » (ou Extensions > « Journal ») ; les 200 dernières lignes sont
  gardées dans le réglage c19_journal, un message répété sur une seule ligne.
* Cache : inc/cache.php. Le cache de WP Fastest Cache est vidé tout seul à l'enregistrement d'un menu (menu
  principal, pastilles) ou d'une composition (« Bandeau »…), et, CSS/JS minifiés compris, quand Quickdrawn le
  demande (envoi ou suppression d'un mur, mise à jour de Quickdrawn). Bandeau d'information : vidé quand on
  l'enregistre changé, et la nuit où il apparaît et celle où il s'enlève (tâches « cimes_19_bandeau_cache »,
  inc/bandeau.php).
* Mises à jour : inc/mises-a-jour.php. Chaque release du dépôt GitHub (« Update URI » de l'en-tête) est proposée
  dans Extensions, comme une mise à jour de WordPress.org ; le cache et les CSS/JS minifiés de WP Fastest Cache
  sont vidés après l'installation ou la mise à jour d'un thème ou de l'extension, même par téléversement.

== Avec le thème ==

L'extension et le thème ne s'appellent pas l'un l'autre : ils se retrouvent par des noms de classes (c19-filtres-actu,
c19-filtres, c19-calendrier, c19-cal__…, c19-alerte), que le thème place dans ses modèles et met en forme.
* Sans le thème Cimes 19, les correctifs d'Event Post, les sorties terminées, le calendrier et les annonces du forum
  marchent, sans mise en forme ; les pastilles n'apparaissent pas (pas de groupe c19-filtres-actu où les mettre) ; le
  bandeau d'information n'apparaît qu'avec un thème à blocs dont l'en-tête est la partie « header » (Twenty
  Twenty-Five, par exemple), sans mise en forme.
* Sans l'extension, le thème affiche le site sans pastilles ni calendrier, avec les défauts d'Event Post, les
  sorties ne passent plus dans « On y était », et le cache n'est plus vidé à l'enregistrement d'un menu ou d'une
  composition (le vider à la main dans WP Fastest Cache) ; l'administration le signale.
* Avec un thème d'avant l'extension (jusqu'à la 1.5.10), qui faisait déjà tout ou partie de cela, l'extension ne fait
  que ses mises à jour et l'administration le signale.

== Services extérieurs ==

Le Calendrier de la grimpe lit, dans le navigateur de chaque visiteur de la page, le tableur Google public du club
intégré à la page (docs.google.com) : rien n'est envoyé au-dehors depuis le serveur du site. S'il ne peut pas le lire,
il le signale au site lui-même, sans rien sur le visiteur, pour le journal.

Toutes les heures (intervalle réglable, ou jamais, dans Réglages > Cimes 19), le serveur du site lit les annonces de
sorties du forum FSGT (forum.montagne-escalade-fsgt.org), avec la clé d'API réglée dans WP Discourse, envoyée
seulement à ce forum, en https ; les images et pièces jointes des annonces importées sont copiées dans la Médiathèque. Si les annonces ne peuvent plus être lues depuis plus d'un jour,
un courriel part une fois à l'adresse d'administration du site (seulement depuis cimes19.fr).

Pour ses mises à jour, le site demande à GitHub (api.github.com) la dernière release du dépôt de l'extension, quand
WordPress cherche des mises à jour : deux fois par jour, et à l'ouverture d'Extensions ou de Tableau de bord > Mises
à jour. La demande ne donne pas l'adresse du site.

== Installer une nouvelle version ==

Chaque nouvelle version publiée (release du dépôt https://github.com/nclro/cimes19-wordpress) est proposée dans
Extensions : « Mettre à jour maintenant », ou rien à faire si « Activer les mises à jour auto » a été cliqué en face de
l'extension. Le cache et les CSS/JS minifiés de WP Fastest Cache sont vidés après la mise à jour.
À la main : télécharger cimes-19-extension.zip depuis la release de la version, puis Extensions > Ajouter une
extension > Téléverser une extension > choisir ce fichier (qui contient le dossier cimes-19-extension) > « Remplacer
l'actuelle par la version téléversée », puis l'activer si besoin. Le cache est vidé de la même façon.
Première installation, avec le thème d'avant l'extension : installer et activer d'abord l'extension (elle ne fait
que ses mises à jour tant que ce thème est là), puis la nouvelle version du thème. Le site n'est ainsi jamais sans ces fonctions.

== Changelog ==

= 1.5.0 =
* Journal : Réglages > Cimes 19 > « Voir le journal » (lien « Journal » dans Extensions) montre ce que l'extension a
  fait toute seule (sorties passées dans « On y était », annonces du forum importées ou sautées, bandeau affiché ou
  enlevé) et ce qui a échoué : connexion au forum, images pas copiées, calendrier de la grimpe illisible chez un
  visiteur, mises à jour introuvables sur GitHub. Les 200 dernières lignes sont gardées, sans rien sur les visiteurs.
* Annonces du forum : l'avertissement et le courriel d'alerte disent quelle annonce pose problème.
* Sorties terminées : une sortie que la base refuse d'ajouter à « On y était » reste dans « Sorties » et est retentée
  la nuit suivante, au lieu de perdre sa catégorie.

= 1.4.0 =
* Bandeau d'information : un message « dernière minute » (fermeture exceptionnelle du mur…), réglé dans Réglages >
  Cimes 19, avec un lien « En savoir plus » facultatif, une date de début facultative et une date de fin. Il s'affiche
  sous le menu de toutes les pages jusqu'au soir du jour de fin, puis s'enlève tout seul. Le thème Cimes 19 1.2.0 le
  met en forme.
* Calendrier de la grimpe : les notes du tableur sont lues. Une note qui dit la salle fermée (« Fermé », « Annulé »,
  « Mur indisponible »…) grise le créneau, sans référent ni lien « S'inscrire » ; une autre note s'affiche sous
  l'horaire. Une fermeture datée, ou qui cite des jours, ne ferme que ces jours-là.
* Calendrier : un horaire qui n'est pas une simple plage (« 18h00 ou 18h30-22h30 ») s'affiche tel qu'il est écrit.

= 1.3.0 =
* Annonces du forum : la catégorie Interclubs > Sorties ouvertes à tous les clubs est lue aussi. Une reprise d'une
  annonce déjà importée (même auteur, mêmes dates dans le titre, par exemple « … - 1 place restante ») n'est pas
  importée une 2e fois ; une catégorie illisible n'empêche pas d'importer les autres.
* Nouvelle page Réglages > Cimes 19 (lien « Réglages » dans Extensions) : récupérer ou non les annonces du forum, à
  quel intervalle (toutes les heures, deux fois par jour, une fois par jour) et dans quelles catégories ; passer ou
  non les sorties terminées dans « On y était », et le délai pour une sortie sans date dans l'agenda. Sans réglage
  enregistré, rien ne change.
* Annonces réactivées après une pause : seules celles des 30 derniers jours sont importées, pas toutes celles de la
  pause. Un forum injoignable est signalé dans l'administration 2 heures après le premier échec.

= 1.2.0 =
* Annonces de sorties du forum FSGT importées en brouillons : toutes les heures, chaque nouvelle annonce de la
  catégorie Cimes 19 > Sorties > Annonces devient un brouillon de « Sorties », avec son texte, ses images et pièces
  jointes (copiées dans la Médiathèque), les dates de l'agenda (à vérifier avant de publier), une photo du lieu si
  l'annonce n'a pas d'image et le pseudo de son auteur dans la liste des articles. Rien n'est publié, ni envoyé sur
  le forum.
* Le site lit le forum avec la connexion de WP Discourse (menu Discourse > Connection) : la clé d'API doit avoir le
  droit de lire les listes de sujets et les sujets.
* Au premier passage, seules les annonces des 30 derniers jours sont prises, au plus 5 par passage ; une annonce déjà
  recopiée à la main sur le site n'est pas importée.
* Un problème (clé refusée, forum en panne…) est signalé en haut de l'administration, avec un lien « Réessayer
  maintenant », et par courriel s'il dure plus d'un jour.

= 1.1.0 =
* Le cache et les CSS/JS minifiés de WP Fastest Cache sont vidés après l'installation ou la mise à jour de n'importe
  quel thème (le thème Cimes 19 ne le fait plus lui-même), et aussi après un téléversement de l'extension.
* Ils le sont aussi quand l'extension Quickdrawn le demande (action quickdrawn_updated) : envoi ou suppression d'un
  mur, mise à jour de Quickdrawn.

= 1.0.0 =
* Première version : les fonctions du site sorties du thème Cimes 19 1.5.10, sans changement (correctifs de l'agenda
  Event Post, pastilles de filtre d'Actus & sorties, sorties terminées, Calendrier de la grimpe, cache vidé à
  l'enregistrement d'un menu ou d'une composition).
* Avec un thème Cimes 19 d'avant l'extension (jusqu'à la 1.5.10), elle ne fait que ses mises à jour et l'administration
  le signale.
* Mises à jour depuis les releases du dépôt GitHub, proposées dans Extensions, automatiques si on le choisit.
