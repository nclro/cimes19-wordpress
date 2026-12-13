# À faire

## Cache vidé par l'extension

Depuis la branche `vider-cache-mises-a-jour` (13/12/2026), c'est l'extension qui vide le cache de WP Fastest Cache
après l'installation d'un thème et quand Quickdrawn le demande (`quickdrawn_updated`). Sur le site, installer cette
version de l'extension **avant** celle du thème qui ne vide plus le cache (branche `cache-par-l-extension` de
`../cimes19-wordpress-theme/`) et celle de Quickdrawn qui ne le vide plus (branche `cache-par-le-site` de
`../wp-quickdrawn/`) : sinon, plus rien ne le vide après une mise à jour du thème ou l'envoi d'un mur. Si cette
version est installée en téléversant son zip par-dessus la 1.0.0, le cache n'est pas vidé cette fois-là (pendant
l'installation, c'est le code de la 1.0.0 qui tourne) : le vider à la main, une fois (WP Fastest Cache : « Vider le
cache et les CSS/JS minifiés ») ; une mise à jour automatique ou d'un clic le vide.

## Publier sur GitHub et finir la migration

Fait le 11/12/2026 : le dépôt `nclro/cimes19-wordpress` a été supprimé (ses anciens commits contenaient des
documents confidentiels) et recréé public, sans pull requests ni wiki, avec `migration` (un seul commit, `chore(init)`)
pour branche par défaut (renommée `main` le 11/12/2026) ; la CI passe, et la release `v1.0.0` de l'extension est publiée. Reste :

- installer l'extension sur le site (à la main, une seule fois : le zip de la dernière release, la 1.2.0 depuis le
  13/12/2026, https://github.com/nclro/cimes19-wordpress/releases/tag/v1.2.0 ; vérifier avant la connexion de WP
  Discourse, voir « Annonces du forum » ; les versions suivantes y seront proposées dans Extensions), y cliquer « Activer les mises à jour auto » en face de l'extension si on le veut, puis y coller
  `docs/readme-site.html` : voir « Séparer le thème et l'extension », ci-dessous ;
- `migration` renommée `main` le 11/12/2026, sur GitHub (les liens web vers l'ancien nom y sont redirigés, pas les
  commandes git) et sur le poste Linux ; reste le poste Windows : si l'ancien `main` y est encore, le renommer
  `ancien-main`, puis `git branch -m migration main`, `git fetch --prune`, `git branch -u origin/main`,
  `git remote set-head origin -a`. D'ici là, ne rien envoyer sur `migration` depuis ce poste : la branche serait
  recréée sur GitHub ;
- poste Linux, fait le 11/12/2026 : `migration` prise de GitHub, hooks activés en chemin complet (`CLAUDE.md`,
  « Hooks git »), dépôt du thème cloné à côté. Le 12/12/2026, les anciennes branches (`ancien-main`,
  `ancien-migration` et `annonces-forum`, ancien historique) ont été sauvegardées dans
  `../cimes19-wordpress-anciennes-branches.bundle`, puis supprimées : il ne reste plus rien de confidentiel à
  envoyer par erreur. Le commit d'`annonces-forum` (`906ee20`, « commit tmp ») avait été rejoué sur la branche
  `annonces` (voir « Annonces du forum », ci-dessous), sur laquelle est passé le worktree
  `../cimes19-wordpress-annonces` : le supprimer une fois `annonces` fusionnée.

## Séparer le thème et l'extension

Fait le 11/12/2026 sur la branche `extension`, fusionnée dans `migration` : le thème est parti dans son dépôt,
`../cimes19-wordpress-theme` (public sur GitHub, `nclro/cimes19-wordpress-theme`, branche `main`, étiquette
`v1.0.0`, cloné sur les deux postes) ; ce dépôt-ci garde le site et l'extension Cimes 19 (`cimes-19-extension/`,
étiquette `v1.0.0`). Thème 1.0.0 (sans les fonctions) et extension 1.0.0. Reste à faire :

- tester dans la copie locale : installer l'extension puis le thème, vérifier agenda, pastilles, calendrier, sorties
  terminées (`docker compose run --rm wpcli cron event run cimes_19_sorties_terminees`) et les avertissements de
  l'administration (extension seule avec l'ancien thème, thème seul sans l'extension) ;
- installer sur le site : l'extension d'abord (elle ne fait que ses mises à jour avec l'ancien thème), puis le
  thème ; vider le cache (WP Fastest Cache : « Vider le cache et les CSS/JS minifiés ») ; coller
  `docs/readme-site.html`.

## Annonces du forum

Import des annonces du forum FSGT en brouillons (`cimes-19-extension/inc/annonces-forum.php`), rejoué le
11/12/2026 sur la branche `annonces` depuis le commit `906ee20` (« commit tmp ») de l'ancienne branche
`annonces-forum`, où il était dans le thème : passé dans l'extension (chargé par `cimes-19-extension.php`, tâche
retirée à la désactivation de l'extension et non plus au changement de thème) ; l'outil `comparer-annonces.php`
dans `outils/`. Vérifié (`sh outils/verifier.sh`) et essayé dans la copie locale le 13/12/2026 : connexion de
WP Discourse (Discourse > Connection), passages d'import sur les annonces du forum (forum ajouté à
`WP_ACCESSIBLE_HOSTS` le temps de l'essai), 5 brouillons créés, puis refaits à l'identique après la relecture du
code. Publié le 13/12/2026 dans la version 1.2.0 de l'extension (branche `annonces` fusionnée dans `main`, release
`v1.2.0`). Reste :

- relire les brouillons dans l'éditeur (ordinateur et téléphone) et l'aspect des avertissements de
  l'administration (pas fait avant la publication) ;
- mettre à jour `docs/readme-site.html` (section « Forum FSGT ») ;
- supprimer le worktree `../cimes19-wordpress-annonces` et la branche `annonces`, sur le poste Linux et sur GitHub ;
- sur le site, avant d'installer l'extension : vérifier la clé d'API et le nom d'utilisateur de WP Discourse (droit
  de lire les listes de sujets et les sujets). Dès l'installation, la tâche horaire importe en brouillons les
  annonces des 30 derniers jours : les relire, et supprimer celles qui ne sont pas des sorties (« Agenda des
  sorties »…).
