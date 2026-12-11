# Site du club Cimes 19

Le dépôt du site WordPress du club d'escalade Cimes 19 ([cimes19.fr](https://www.cimes19.fr)), sauf son thème
(dépôt `cimes19-wordpress-theme`) :

- `cimes-19-extension/` : l'extension **Cimes 19**, ce que fait le site à côté du thème (correctifs de l'agenda
  Event Post, pastilles de filtre d'Actus & sorties, sorties terminées, Calendrier de la grimpe). Elle est faite pour
  ce site seul ; `readme.txt` dit où modifier quoi ;
- `outils/` : du topo PDF des voies au fichier des voies de QuickDrawn (`docs/outils.md`), et les contrôles du dépôt ;
- `compose.yaml` et `local/` : une copie locale du site (Docker), pour essayer une version avant de l'installer ;
- `docs/` : la documentation, dont les notes techniques du site (`docs/readme-site.html`).

## Installer l'extension

Télécharger `cimes-19-extension.zip` depuis la [release](https://github.com/nclro/cimes19-wordpress/releases) de la
version, puis, dans WordPress : Extensions > Ajouter une extension > Téléverser une extension.

## Contribuer

La façon de travailler (versions, commits, releases) est dans `CLAUDE.md`. Avant un commit : `sh outils/verifier.sh`.

## Licence

Le code est sous licence [GPL-3.0 ou ultérieure](LICENSE). Elle ne couvre pas les documents et les données du club :
le topo (`outils/*.pdf`, `outils/routes.json`) et la documentation du site.
