# Anomalies

Anomalies connues, pas encore corrigées (relevées par les revues de code du 08/12/2026). Une anomalie corrigée
est retirée de cette liste. Sur le topo d'octobre 2026, le script redonne exactement `outils/routes.json` :
elles concernent les prochains topos ou des cas rares.

## `outils/topo-vers-routes.py` : prochains topos

Correction recommandée pour 2, 3 et 4 : une **table fixe des 11 couleurs connues** dans le script (teinte du PDF →
nom, ceux du site).
- Une barre proche d'une teinte connue, à quelques unités près, prend son nom.
- Une teinte inconnue donne une alerte avec ses voies, et un nom par famille, avec « blanc » et « marron » en plus.
- Le script ne s'arrête que si le carré mesuré n'est pas d'une seule couleur.

1. **N° de cercle en double, fusionné sans alerte.**
   - Cause : les n° sont rangés dans un ensemble (`cercles`, dans `extraire`), où un doublon disparaît.
   - Exemple : le 26e cercle imprimé « 25 » envoie ses voies sur la ligne 25, et le fichier est écrit.
   - Correction : compter les n° et s'arrêter sur « n° de cercle en double ».
2. **Deux teintes presque identiques deviennent deux couleurs.**
   - Cause : les teintes sont regroupées au pixel près (`nommer`).
   - Exemple : `#d32027` à côté de `#d22027` donne « rouge foncé » et « rouge ».
   - Correction : la table fixe.
3. **Une voie blanche bloque la conversion.**
   - Cause : une barre blanche est prise pour une barre absente (« pas de barre de couleur unie à sa place »). De
     plus, `famille` n'a ni « blanc » ni « marron » : un marron devient « orange foncé ».
   - Correction : la table fixe, et les familles « blanc » et « marron ».
4. **Le nom d'une teinte change d'un topo à l'autre.**
   - Cause : dans une famille, la teinte la plus fréquente prend le nom simple.
   - Exemple : si les voies violet clair deviennent plus nombreuses que les violettes, `#9557b1` devient « violet »
     et `#73339c` « violet foncé ».
   - Correction : la table fixe.
5. **Une page sans cercle (couverture, légende) bloque le script.**
   - Cause : les cotations d'une telle page comptent comme perdues, et un grand chiffre gris (« 2026 ») est pris pour
     un n° de cercle.
   - Exemple : « n° de cercle introuvables : 27… 2025 ».
   - Correction : sauter une page sans cercle, avec une alerte, et refuser un n° invraisemblable.
6. **Message illisible quand le PDF n'existe pas.**
   - Cause : le script laisse passer l'erreur de `pdftohtml`, d'où une trace d'erreur Python de plusieurs lignes.
   - Correction : `if not os.path.isfile(a.pdf): sys.exit(…)` au début de `main`.

## `outils/topo-vers-routes.py` : défauts qui existaient déjà dans l'ancien outil

7. **Une cotation mal formée disparaît sans alerte** (« ? », « 6A+ », « 6a/b »).
   - Cause : le gros texte est ignoré, et le contrôle d'ensemble ne compte que les cotations reconnues.
   - Correction : signaler tout gros texte qui n'est ni un n° ni une cotation.
8. **Fausse alerte pour deux voies de même cotation dans un cercle.**
   - Exemple : `[5c, 5c]` donne « cotations qui ne montent pas ».
   - Correction : comparer à `sorted(valeurs)` au lieu de `sorted(set(valeurs))`.
9. **Trait d'union perdu en fin de ligne.**
   - Cause : `joindre` prend tout tiret final pour une coupure de mot (« Jean- » + « Pierre » donne « JeanPierre »).
     La consigne de ligne est recollée par `' '.join`, d'où « mou- linette ».
   - Correction : garder le trait d'union quand le morceau suivant commence par une majuscule, et utiliser `joindre`
     pour la consigne de ligne.

## Documentation

10. **`docs/outils.md`, « Ce que le topo ne dit pas » :** ajouter « remettre les teintes du site pour le gris et le
    gris foncé » (`#86846f`, `#6b6e74`).
11. **`docs/outils.md`, piste du CSV du site :** pour convertir ce CSV, `csv_to_routes.py` demande aussi
    `couleurs.json`. Dire de le reprendre dans l'ancien historique git (`cimes-19-voies/donnees/couleurs.json` ;
    `CLAUDE.md`, section « Git »).
12. **`docs/outils.md`, « violet clair 2 » :** ce n'est vrai que si la 3e teinte est aussi plus claire ; plus
    foncée, elle devient « violet foncé ». Même correction dans le commentaire `shortcut:` de `nommer`.
13. **`CLAUDE.md`, sorties terminées :** « `wp cron event run …` » ne marche que dans le WordPress local (Docker).
    Sur le site, il faut l'extension WP Crontrol (`cimes-19-extension/readme.txt`). Le préciser.
14. **`CLAUDE.md`, section « Conventions » :** remettre « Deux exigences pour tout ce qu'on fait : lisible sur
    téléphone et réutilisable (données séparées du code, outils gardés dans le dépôt) », retirée par erreur le
    08/12/2026.

## À décider

15. **Deuxième dossier de travail (branche `annonces-forum`) sans `CLAUDE.local.md` :** y mettre un lien vers
    celui-ci, mais seulement quand le commit d'`annonces-forum` aura été rejoué sur le nouveau `main`, qui ajoute
    `CLAUDE.local.md` au `.gitignore`. Avant, le lien risquerait d'être commité.
