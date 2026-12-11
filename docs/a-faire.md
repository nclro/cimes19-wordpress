# À faire

## Publier sur GitHub et finir la migration

La branche `migration` réunit tout le dépôt en un seul commit, `[init]` (11/12/2026), prêt à être public. Reste :

- supprimer sur GitHub le dépôt privé `nclro/cimes19-wordpress` (ses anciens commits contiennent des documents
  confidentiels, lisibles par leur identifiant même une fois remplacés), le recréer public et vide, sans pull
  requests ni wiki (Settings > General > Features : décocher « Pull requests » et « Wikis »), y envoyer `migration`
  (`git push -u origin migration`, sans forcer), qui devient sa branche par défaut ;
- vérifier que la CI passe, poser l'étiquette `v1.0.0` (procédure : `CLAUDE.md`, « Travailler sur l'extension »),
  installer la 1.0.0 sur le site (à la main, une seule fois : les versions suivantes y seront proposées dans
  Extensions), y cliquer « Activer les mises à jour auto » en face de l'extension si on le veut, puis y coller
  `docs/readme-site.html` : voir « Séparer le thème et l'extension », ci-dessous ;
- plus tard, renommer `migration` en `main` sur GitHub (Settings > Branches, qui redirige l'ancien nom), puis sur
  le poste Windows : `git branch -m migration main`, `git fetch --prune`, `git branch -u origin/main`. Sur le poste
  Linux, `main` et `migration` sont d'avant le commit `[init]` (ancien historique) : y prendre la branche de GitHub,
  `git fetch --prune`, `git branch -m main ancien-main`, `git switch -c main origin/main` ;
- sur le poste Linux, ne jamais envoyer les anciennes branches (`ancien-main`, `migration` et `annonces-forum`). Le
  hook `pre-push` ne les arrête que s'il est activé en chemin complet (`CLAUDE.md`, « Hooks git ») : un chemin
  relatif ne trouve aucun hook sur une branche de l'ancien historique, ni dans le worktree
  `../cimes19-wordpress-annonces`. Rejouer sur `main` le commit d'`annonces-forum` (`git cherry-pick 906ee20` : une
  fusion ne marche pas, les deux historiques n'ayant pas de commit commun) et les modifications pas encore commitées
  du worktree ; puis sauvegarder les anciennes branches
  (`git bundle create ../cimes19-wordpress-anciennes-branches.bundle ancien-main migration annonces-forum`) et les
  supprimer, avec le worktree : il ne reste alors plus rien de confidentiel à envoyer par erreur.

## Séparer le thème et l'extension

Fait le 11/12/2026 sur la branche `extension`, fusionnée dans `migration` : le thème est parti dans le dépôt local `../cimes19-wordpress-theme` (branche
`main`, sans dépôt GitHub pour l'instant) ; ce dépôt-ci garde le site et l'extension Cimes 19
(`cimes-19-extension/`). Thème 1.0.0 (sans les fonctions) et extension 1.0.0. Reste à faire :

- tester dans la copie locale : installer l'extension puis le thème, vérifier agenda, pastilles, calendrier, sorties
  terminées (`docker compose run --rm wpcli cron event run cimes_19_sorties_terminees`) et les avertissements de
  l'administration (extension seule avec l'ancien thème, thème seul sans l'extension) ;
- finir d'abord la migration (ci-dessus) : si le commit d'`annonces-forum` touche `cimes-19/`, il se rejoue dans le
  dépôt du thème ;
- créer sur GitHub `nclro/cimes19-wordpress-theme` (privé, au moins le temps de vérifier qu'aucun fichier n'est
  confidentiel), y envoyer `main`, le cloner à côté de ce dépôt sur le poste Linux ;
- installer sur le site : l'extension d'abord (elle ne fait que ses mises à jour avec l'ancien thème), puis le thème ; vider le cache
  (WP Fastest Cache : « Vider le cache et les CSS/JS minifiés ») ; coller `docs/readme-site.html` ;
- poser l'étiquette `v1.0.0` dans chaque dépôt.
