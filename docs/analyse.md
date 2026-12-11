# Analyse du thème Cimes 19 et du site (22 novembre 2026)

Source : le thème `cimes-19.zip` (version 1.5.1) et la base de la sauvegarde UpdraftPlus du 22/11/2026
(`_backup updraft/backup_2026-11-22-1819_Cimes19_*-db.gz`). Rien n'a été consulté en ligne : les constats
portent sur le contenu enregistré, pas sur les pages affichées. Un point marqué « à vérifier » doit être
contrôlé sur le site.

Priorités : **[À faire]** défaut visible ou lien cassé ; **[Conseillé]** amélioration utile ; **[Info]** à savoir.

Les versions citées (1.5.x) sont celles de l'ancienne numérotation du thème, repartie à 1.0.0 le 10/12/2026.

---

## 1. Ce qu'il faut retenir

- Le site utilise bien le thème `cimes-19` (« Cimes 19 » 1.5.1), sans aucun modèle modifié dans
  Apparence > Éditeur : les fichiers du thème s'appliquent tels quels. Les styles globaux sont vides et il n'y a
  pas de CSS additionnel pour ce thème.
- Les 13 pages principales du menu suivent toutes le même gabarit (bannière photo `c19-entete` en premier bloc,
  même photo, voile 55, 350 px) : c'est homogène.
- Défauts visibles à corriger dans le contenu : **titres vides** qui laissent un trait orange seul,
  **images externes hellowip.fr**, quelques **liens cassés**. Moins urgent : **deux titres H1** sur deux pages.
- Le pied de page affichait « Copyright Cimes19 **2026** » en dur : corrigé dans la version 1.5.2 du thème, installée le 22/11.
- Suggestions d'organisation (logo dans le menu, formation regroupée, catégories de sorties, pages oubliées,
  mentions légales, newsletter) : section 6.
- La page privée du site « README : notes techniques » décrivait encore « Cimes 2026 » : mise à jour le 25/11 pour la 1.5.4
  (source : `readme-site.html`).

---

## 2. Le thème (code)

Déplacée le 11/12/2026 dans le dépôt du thème : `../cimes19-wordpress-theme/docs/analyse.md`.

---

## 3. Pages accessibles depuis l'accueil

Le menu (« Primary navigation ») mène à 17 pages et 11 catégories. L'accueil et les compositions du thème
(« En quelques mots », « On grimpe ici ») ne pointent que vers des pages du menu.

| Page | Adresse | Bannière c19 | Remarques |
|---|---|---|---|
| Accueil | `/` | — | un tableau d'intro (mis en forme par `style.css` section 6) |
| Qui sommes nous ? | `/lassociation/` | oui | RAS |
| Le réseau FSGT | `/lassociation/le-reseau-fsgt-idf/` | oui | tableau et carte uMap en HTML ; 24 liens en `http://` (sites externes, plus un vers `http://www.cimes19.fr/`) |
| Inscription | `/lassociation/inscription/` | oui | lien vers `/2024/09/04/liste-des-clubs-…` alors que l'article est daté du 06/09/2026 |
| S'impliquer | `/lassociation/simpliquer/` | oui | **titre vide** ; lien `/lassociation/simplique` (faute de frappe) |
| Le Règlement intérieur | `/lassociation/le-reglement-interieur/` | oui | **2 titres H1** (bannière + « Règlement intérieur de l'association… ») |
| Le Mur | `/le-mur/` | oui | carte Google Maps ; image sans texte alternatif ; texte forcé en noir (21 fois) |
| Calendrier de la grimpe | `/le-mur/calendrier-des-referents/` | oui | tableur Google intégré ; en 1.5.9, créneaux de la semaine lus jour par jour (`assets/js/calendrier.js`) |
| Les règles | `/le-mur/les-regles/` | oui | texte forcé en noir (10 fois) |
| Grimper chez les voisins | `/le-mur/grimper-chez-les-voisins/` | oui | RAS |
| La carte CIP | `/le-mur/la-carte-cip/` | oui | texte forcé en noir (11 fois) |
| Séances parents/enfants | `/le-mur/seances-parentsenfants/` | oui | image sans texte alternatif |
| L'actu | `/news/` | oui | sa photo sert aussi aux catégories, archives et recherche |
| Agenda | `/agenda/` | oui | blocs Event Post (calendrier, liste, carte) et filtres `c19-filtres` |
| Prêt de matériel | `/sorties/pret-de-materiel-2/` | **non** | contenu en partie en blocs « Classique » ; **titre vide** |
| Guide du grimpeur | `/sorties/guide-galactique/` | **non** | page entièrement classique (33 000 caractères, sommaire Easy TOC, disparu depuis la désactivation de l'extension le 01/12) ; **2 titres H1** ; **titres vides** ; **images de hellowip.fr** ; galeries `[gallery]` |
| Tutos : les bases | `/formation-tutos-les-bases/` | **non** | titres en paragraphes gras (gérés par `style.css`) ; vidéos en ancien bloc `core-embed/youtube` |
| Tutos : la couenne | `/formation-tutos-la-couenne/` | **non** | idem |

Détail des constats :

- **[À faire] Titres vides** (`<h2>&nbsp;</h2>`) dans S'impliquer, Prêt de matériel et Guide du grimpeur.
  Le thème masque les titres réellement vides, mais une espace insécable le trompe : il reste un trait
  orange et gris isolé (à vérifier). Correction : supprimer ces blocs Titre dans l'éditeur.
- **[Conseillé] Deux H1 sur une même page** : Règlement intérieur (titre de la bannière + H1 dans le texte) et
  Guide du grimpeur (titre de la page + « … galactique ! »). Ce n'est pas une erreur : le HTML l'autorise et
  Google dit que cela ne pénalise pas le référencement. Mais un seul H1 (le titre de la page) donne un plan plus
  clair, surtout pour les personnes qui naviguent au lecteur d'écran, de titre en titre. Passer le second en H2
  à l'occasion. Le thème, lui, ne produit qu'un H1 par page.
- **[À faire] Images chargées depuis hellowip.fr** (Verdon, Finale) dans le Guide du grimpeur, et dans 3 articles
  (`fsgt-canal-historique-au-maroc`, `1ere-sortie-ski-de-rando-de-c19`, article n° 176). Si ce site disparaît,
  les images disparaissent aussi : les importer dans la Médiathèque.
- **[Conseillé] Liens à corriger** : sur Inscription, l'ancienne date de l'article ; sur S'impliquer,
  `simplique`. WordPress redirige probablement ces deux liens vers la bonne page (à vérifier), mais mieux vaut
  mettre la bonne adresse.
- **[Conseillé] Quatre pages sans bannière** (Prêt de matériel, Guide, les deux Tutos) : elles gardent le titre
  simple du modèle et détonnent à côté des autres pages du menu. Pour harmoniser, ajouter une bannière
  `c19-entete` en premier bloc.
- **[Conseillé] Textes alternatifs** manquants sur les images de Le Mur et Séances parents/enfants.
- **[Info] Texte forcé en noir** (#000000) sur Le Mur, Les règles et La carte CIP, hérité d'anciens copier-coller.
  L'écart avec le gris foncé du thème (#2a2a2a) est presque invisible. À nettoyer seulement à l'occasion.
- **[Info] Vidéos des Tutos** : l'ancien bloc `core-embed/youtube` s'affiche encore. L'éditeur proposera de le
  convertir à la prochaine modification : accepter.

---

## 4. Articles affichés sur l'accueil

Logique du thème reproduite sur la base du 22/11 :

| Bande | Articles | Image mise en avant |
|---|---|---|
| A la une | Réunion Sorties 25/11 · AG et Collectif d'animation 18/11 · -15 % au Vieux Campeur | 1984 px · **320 px** · **200 px** |
| Dernières actus | Entretien Coop Alpi Nord · Sortie DESTEL grande voie · Visio égalité F/H · Grimpe en mixité choisie | 1246 · 1500 · 1512 · 174 px |
| Les sorties | Ski de rando Freissinières · Sortie bi-club Chamonix · Séjour neige Villar-d'Arène · Sortie C19 et V12 Chamonix | 1000 · 862 · 1060 · 538 px |

Six articles examinés en détail (3 de « A la une », 2 de « Dernières actus », 1 sortie) : tous en blocs simples
(paragraphes, quelques titres), sans couleur forcée ni lien interne cassé. Remarques :

- **[Conseillé] Doublon dans « Les sorties »** : « Sortie bi club pour skieurs autonomes… Chamonix 22-24 janvier
  2027 » (n° 14430) et « Sortie C19 et V12 pour skieurs autonomes… » (n° 14422) annoncent la même sortie et
  apparaissent toutes deux sur l'accueil. Le n° 14422 contient en plus un H1 dans son texte.
- **[Conseillé] « A la une » périmée** : l'AG du 18 novembre est passée mais reste à la une. Retirer la catégorie
  « A la une » des articles une fois l'événement passé.
- **[Info] Petites images** : 2 des 3 articles à la une ont une image de 200 à 320 px. Le carrousel les affiche
  sur fond flou (comportement prévu), mais une image d'au moins 600 px rendrait mieux.
- **[Info] Bandeau noir majoritaire** : sur 1189 articles publiés, 753 ont une image mise en avant de moins de
  1000 px (bandeau noir sans photo) et 43 n'en ont pas. Parmi les 100 plus récents : 54 sous 1000 px, 2 sans image.
  394 articles sont encore en éditeur classique (sans blocs).
- **[Info] Héritage des anciens articles** : 84 articles pointent vers l'ancien forum (`/forums/topic/…`),
  2 vers `/lasso/…`, et un article est daté de l'an 0202 (`magnesie-inhalation-particules`).

---

## 5. Divers

- **[Réglé le 25/11, texte de `readme-site.html`] Page privée « README : notes techniques »** (n° 14774, modifiée le 18/11) : elle parlait encore de
  « Cimes 2026 » et de `cimes-2026.zip`, dit que « A la une » et les pages Tutos sont repérées par leur numéro
  (c'est désormais par l'adresse) et annonce « Toute l'actu : les 6 derniers articles » (ce sont 4 « Dernières
  actus »). Elle ne mentionne ni le carrousel, ni « On grimpe ici », ni « En quelques mots », ni « Les sorties ».
  Remplacée par le texte de `readme-site.html` (thème 1.5.4), collé sur le site le 25/11.
- **[Info] Restes de l'ancien thème** : le CSS additionnel de 40 Ko (rattaché au thème `cimes`) et les styles
  globaux de `cimes` et `cimes-2026` ne sont plus chargés. Ils disparaîtront avec la suppression de l'ancien
  thème `cimes`, toujours installé au 22/11.
- **[Info] Extensions actives** au 22/11 : ACF, Easy Table of Contents, Event Post, Jetpack, Newsletter
  (+ Extensions, Import, WP Users), UpdraftPlus, User Switching, WP Fastest Cache, WP Mail SMTP,
  Modify Profile Fields. WP API SwaggerUI installée mais inactive. Ajoutées depuis : WP Discourse (23/11),
  Cimes 19 – Voies (26/11).
- **[En partie réglé le 01/12] Extensions qui ne servent plus** (bilan du 01/12, fait sur la sauvegarde du 22/11) :
  - **désactivées le 01/12** (gardées installées) : **ACF**, dont les 3 groupes de champs (diaporama de l'accueil,
    image de fond, « Dates sortie » des articles À la une) n'étaient lus que par l'ancien thème `cimes` (dates plus
    remplies depuis novembre 2024, valeurs gardées dans la base) ; **Easy Table of Contents**, dont seul le Guide
    du grimpeur avait un sommaire. Si on les supprime : retirer aussi, à la version suivante du thème, le style
    `#ez-toc-container` (section 4 de `style.css`) et le paragraphe Easy TOC de `readme.txt` (noté dans
    `../cimes19-wordpress-theme/docs/a-faire.md`).
  - **désactivables sans effet sur le site** : WP API SwaggerUI (déjà inactive), Newsletter – Import/Export
    (à réactiver pour importer un fichier d'abonnés), User Switching (outil des administrateurs).
  - **à décider** : Newsletter – WP Users (inscrit d'office à la newsletter chaque compte créé sur le site),
    Newsletter – Addons Manager (installe et met à jour les modules de Newsletter : à garder tant que WP Users
    ou Import est actif), Profile & Dashboard fields (empêche les comptes non administrateurs de changer
    eux-mêmes e-mail, prénom et nom), WP Discourse (plus utilisée par le thème depuis la 1.5.9 : vérifier dans
    ses réglages qu'elle ne sert ni à la connexion ni aux commentaires).
  - **à garder** : Event Post, Cimes 19 – Voies, WP Fastest Cache, UpdraftPlus, WP Mail SMTP, Newsletter
    (371 abonnés, une lettre environ toutes les deux semaines), Jetpack (23 galeries en mosaïque et 4 diaporamas
    dans les articles, statistiques, protection de la connexion).
  - Une extension désactivée reste sur le serveur : continuer à la mettre à jour, ou la supprimer après
    quelques mois sans manque.
- **[Info] Réglages** : page d'accueil statique (« Accueil », n° 4), permaliens `/%year%/%monthnum%/%day%/%postname%/`,
  préfixe de catégorie `/category/` par défaut.

---

## 6. Suggestions sur le contenu et l'organisation des pages

Propositions du 22/11/2026, à discuter avec le club : ce ne sont pas des défauts. Ordre conseillé : logo dans la
barre de menu, mentions légales, Tutothèque, puis les nettoyages (quelques minutes chacun dans l'éditeur).

### Organisation et menu
- **[Réglé en 1.5.6] L'actu et Sorties regroupées** : les 5 sous-entrées de « L'actu » et les 3 catégories de
  « Sorties » deviennent des pastilles de filtre sur une seule page, « Actus & sorties » (`/news/`), lien simple
  dans le menu ; les pastilles se modifient dans Navigation (menu « Pastilles Actus & sorties ») ; le menu « Sorties », qui ne garde que Prêt de matériel, Guide du grimpeur et les Tutos, devient
  « Ressources ».
- **[Conseillé] Logo dans la barre de menu, à la place du lien « Accueil »** : la barre noire ne contient que le
  menu, et sur les pages intérieures seul « Accueil » ramène à l'accueil. Un petit logo cliquable à gauche est la
  convention attendue et libère une place dans le menu. Modification du thème : `parts/header.html`.
- **[Conseillé] Regrouper la formation**, aujourd'hui en quatre endroits : Tutos « Les bases » et « La couenne »
  rangés sous Sorties, catégorie Formation (172 articles) sous L'actu, catégorie « Formation et Tutos »
  (2 articles), et page **« Formation & Tutothèque » publiée mais liée nulle part**. Proposition : faire de la
  Tutothèque la page d'entrée (liens vers les deux Tutos et la catégorie Formation), la mettre dans le menu,
  et fusionner « Formation et Tutos » dans « Formation ».
- **[Conseillé] Simplifier les catégories de sorties** : « Sorties » (17), « On y était… » (458) et « Récit de
  sortie » (60) se chevauchent. Règle proposée : *Sorties* pour les annonces à venir, *On y était* pour les
  comptes rendus, en y fusionnant « Récit de sortie ». Penser alors à mettre à jour
  le menu « Pastilles Actus & sorties » (Navigation). **[En partie réglé en 1.5.9]** : les sorties terminées
  (date de fin dans l'agenda, ou 6 mois après publication sans date) passent chaque nuit de « Sorties » à
  « On y était » (`inc/sorties-terminees.php`) ; reste à décider de la fusion de « Récit de sortie ».
- **[Conseillé] Un seul nom pour le calendrier des référents** : « Calendrier de la grimpe » (menu),
  « Calendrier des référents » (accueil), adresse `calendrier-des-referents`. Un seul nom évite la confusion
  avec l'Agenda. **[Réglé en 1.5.9]** : le lien de l'accueil devient « Calendrier de la grimpe → » et mène à la
  page (avant : directement au tableur) ; à refaire dans l'éditeur du site, où la partie « On grimpe ici » a été
  modifiée. L'adresse `calendrier-des-referents` est gardée (page très visitée, adresse déjà partagée).
- **[Info] Deux pages de règles** : « Les règles » (Venir grimper) et « Le Règlement intérieur » (L'asso).
  Renommer la première en « Règles du mur » lèverait l'ambiguïté.

### Pages publiées hors menu (trouvables par la recherche)
- **« On y était… » (`/sorties/annees-precedentes/`) et « Récap Saisons précédentes »** : pages de 2018 au
  contenu identique (saison 2016-2017), aucun lien entrant. Garder la seconde, ou passer les deux en brouillon.
- **« Sorties » (`/sorties/`)** : trois lignes de 2018 ; page parente de Prêt de matériel et du Guide, donc à
  garder pour leurs adresses, mais à compléter (liens vers Futures sorties, On y était, Prêt de matériel, Guide).
- **« Chantier d'ouverture à Pierrefitte »** : annonce de mars 2026 créée comme page au lieu d'un article,
  événement passé. À passer en brouillon (2 contenus pointent vers elle).
- **« Newsletter » (`/newsletter/`)** : formulaire d'inscription (`[newsletter]`) vers lequel rien ne mène
  (voir « Ce qui manque »).
- **« Guide du grimpeur »** (dans le menu, mais daté 2017-2019) : à relire et mettre à jour, ou à découper en
  un article par destination (voir aussi section 3).

### Contenu et habitudes
- **Horaires du mur à un seul endroit** : ils sont à la fois dans « On grimpe ici » (accueil) et sur la page
  Le Mur, formulés différemment ; chaque changement doit être fait deux fois. Faire renvoyer l'une à l'autre.
- **Faire vivre « A la une »** : retirer la catégorie une fois l'événement passé ; éviter les annonces en
  double (voir section 4).
- **[Réglé avec la 1.5.6] Titre de la bannière de L'actu** : « L'actu / tous les articles » devient « Actus & sorties /
  Tous les articles », cohérent avec le menu et avec les pages de catégorie (« Actus & sorties / FSGT »).
- **Image mise en avant d'au moins 1000 px** : sinon le bandeau de l'article est noir (54 des 100 derniers articles).

### Ce qui manque
- **[À faire] Mentions légales** : obligatoires pour le site d'une association (éditeur, responsable de la
  publication, hébergeur). Créer la page et ajouter le lien dans le pied de page (`patterns/pied.php`).
- **[Conseillé] Inscription à la newsletter** : l'extension est active et la page existe, mais rien n'y mène.
  Ajouter un lien dans le pied de page ou un encadré « Recevoir les nouvelles » sur l'accueil.
