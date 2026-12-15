# À faire

Chaque entrée porte sa priorité : **P1** bientôt, **P2** utile, **P3** un jour.

## Sur le site

En service le 15/12/2026 : l'extension Cimes 19 1.3.0, le thème 1.1.1 et Quickdrawn 1.2.0 ; c'est l'extension qui
vide le cache après une mise à jour du thème ou l'envoi d'un mur. Reste :

- **P1** coller `docs/readme-site.html` dans la page « README : notes techniques » ;
- **P1** annonces du forum : la tâche horaire importe en brouillons les annonces des 30 derniers jours. Les relire
  dans l'éditeur (ordinateur et téléphone), supprimer celles qui ne sont pas des sorties (« Agenda des
  sorties »…), et regarder l'aspect des avertissements de l'administration (pas fait avant la publication) ;
- **P2** décider d'activer ou non les mises à jour automatiques de l'extension (Extensions > « Activer les mises
  à jour auto »).

## Annonces du forum

- **P1** mettre à jour `docs/readme-site.html` (section « 6. Forum FSGT ») : elle ne dit rien de l'import des
  annonces en brouillons (`cimes-19-extension/inc/annonces-forum.php`, depuis la 1.2.0).

## Poste Linux

- **P3** supprimer le worktree `../cimes19-wordpress-annonces` et la branche `annonces`, fusionnée dans `main` le
  13/12/2026 (déjà supprimée sur GitHub). Les anciennes branches (`ancien-main`, `ancien-migration`,
  `annonces-forum`) y sont sauvegardées dans `../cimes19-wordpress-anciennes-branches.bundle`.
