# Outils : du topo PDF au fichier des voies

Le dossier `outils/` sert à passer du topo des cercles de voies (le PDF fait par le club à chaque ouverture) au
fichier des voies de QuickDrawn (`routes.json`, format décrit dans `../quickdrawn/docs/format-voies.md`), à charger à
l'étape « Voies » de QuickDrawn. Les chemins de cette page se lisent depuis la racine du dépôt.

| Fichier | Rôle |
|---|---|
| `C19_Topo_CerclesVoies_2026-10_IMPA4.pdf` | le topo d'octobre 2026 (26 cercles = 26 lignes, 77 voies) ; remplacé à chaque nouveau topo |
| `topo-vers-routes.py` | lit le topo et écrit le fichier des voies |
| `routes.json` | le fichier écrit à partir du topo d'octobre 2026, tel que le script le sort |
| `quickdrawn-ladoumegue.zip` | l'archive exportée par QuickDrawn le 11/12/2026 (`plan.webp`, `plan.json`, `routes.json`) : le mur de Ladoumègue avec ses lignes et ses voies, à envoyer dans le menu Quickdrawn de WordPress. Son `routes.json` est corrigé à la main (couleurs grises, voie violette de la ligne 15, ligne 24b) : il n'est pas celui d'à côté |

Il faut Python 3, Pillow (`python3-pil`) et poppler-utils (`pdftohtml`, `pdftoppm`).

## Nouveau topo

```sh
cd outils
python3 topo-vers-routes.py C19_Topo_CerclesVoies_2026-10_IMPA4.pdf -o routes.json --mur "Ladoumègue"
```

Pour chaque cercle (n° du cercle = n° de la ligne), le script lit :
- la cotation (très gros texte) ;
- le nom de la voie (italique) ;
- l'ouvreur et le mois d'ouverture (texte normal) ;
- les consignes (gras) ;
- la consigne de toute la ligne (texte au-dessus du cercle) ;
- la couleur (teinte de la barre).

Il prévient (« attention, … ») dans trois cas, et écrit quand même le fichier :
- les cotations d'un cercle ne montent pas de haut en bas ;
- une consigne est écrite sur plusieurs lignes du topo : soit une seule consigne coupée (rien à faire), soit
  plusieurs consignes, à séparer dans « instructions » du fichier ;
- un cercle n'a pas de cotation.

Il n'écrit rien (« Rien écrit : … ») quand le fichier serait faux :
- aucune cotation trouvée (ce n'est pas un topo, ou sa mise en page a changé) ;
- une cotation sans n° de cercle en dessous, ou un n° de cercle manquant dans la suite 1, 2, 3… : des voies seraient
  perdues ou rangées sur la mauvaise ligne ;
- pas de barre de couleur unie à sa place : la mise en page a bougé ;
- deux voies de même couleur sur une ligne : une voie se reconnaît à sa ligne et à sa couleur.

Après une modification du script, le topo d'octobre doit redonner exactement le même fichier :

```sh
cd outils
python3 topo-vers-routes.py C19_Topo_CerclesVoies_2026-10_IMPA4.pdf -o /tmp/essai.json --mur "Ladoumègue"
cmp /tmp/essai.json routes.json && echo identique
```

## Couleurs

Le PDF ne nomme pas ses couleurs : le script les nomme comme elles l'ont été à la main pour le site.

- Chaque teinte de barre prend le nom courant de sa famille : rouge, orange, jaune, vert, bleu, violet, rose ;
  « gris » si elle est terne, « noir » si elle est sombre.
- Si deux teintes ont le même nom, la plus fréquente le garde, l'autre devient « clair » ou « foncé » (topo d'octobre
  2026 : violet clair, gris foncé). Une troisième serait « violet clair 2 », à renommer à la main dans le fichier.
- La teinte écrite est celle du PDF. Pour le gris et le gris foncé, elle est plus claire que celle du site
  (foncée à la main le 30/11/2026, pour mieux se voir sur le plan).

Le script affiche les couleurs trouvées, avec leur nombre de voies : un coup d'œil suffit pour vérifier les noms.

## Ce que le topo ne dit pas

À refaire dans QuickDrawn après chargement du fichier :

- **Les profils du mur.**
- **Les corrections faites pour le site** : le site (menu Voies) a 78 voies au 08/12/2026. En plus du topo, il a la
  voie violette de la ligne 15 (pas encore au topo, pas encore cotée), et la 5a orange et la 5c grise de la ligne 24
  finissent au relais de droite (« 24b »).

Le fichier des voies avec ces corrections existe hors du dépôt (voir `CLAUDE.local.md`). On le retrouve aussi par le
CSV du site (menu Voies, « Télécharger ces voies (CSV) »).

L'ancienne conversion par le CSV (topo PDF → `voies.csv` → `routes.json`), retirée le 08/12/2026, reste dans
les sauvegardes de l'ancien historique git (`CLAUDE.md`, section « Git »), dans `developpements-futurs/outils` et
`developpements-futurs/voies` (`topo-vers-csv.py`, `voies.csv`…). Son deuxième outil, `csv_to_routes.py`, est
celui de QuickDrawn (`../quickdrawn/tools/`).

## Contrôles du dépôt

Les autres fichiers de `outils/` servent à publier l'extension : `verifier.sh` (à lancer avant un commit),
`version.sh`, les hooks git de `git-hooks/` et leur test `tester-git-hooks.sh`. Mode d'emploi : `CLAUDE.md`,
sections « Travailler sur l'extension » et « Git ». `comparer-annonces.php` sert à mettre au point l'import des
annonces du forum par l'extension (mode d'emploi en tête).
