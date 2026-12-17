#!/bin/sh
# Contrôles à lancer avant un commit, que la CI de GitHub fait aussi : la syntaxe de chaque fichier PHP sous PHP 7.4
# (la plus ancienne qu'accepte l'extension) et sous la dernière, par Docker, avec les tests outils/tester-*.php ; la
# syntaxe de calendrier.js et sa règle des fermetures (outils/tester-calendrier.js), par Docker aussi ; la même
# version aux deux endroits où elle est écrite (outils/version.sh) ; les hooks git (outils/tester-git-hooks.sh) ;
# aucun fichier de cimes-19-extension/ ajouté ou supprimé sans git.
# Usage : sh outils/verifier.sh
cd "$(dirname "$0")/.." || exit 1
echec=0
echo "== fichiers dans git"
hors_git=$(git ls-files --others --deleted --exclude-standard cimes-19-extension)
if [ -z "$hors_git" ]; then
  echo "git a les mêmes fichiers que cimes-19-extension/"
else
  echo "Ajoutés ou supprimés sans git, le zip publié ne suivrait pas (git add, ou git rm) :"
  echo "$hors_git"
  echec=1
fi
docker info >/dev/null 2>&1 || { echo "Docker ne répond pas : démarrer Docker Desktop d'abord." >&2; exit 1; }
for image in php:7.4-cli php:cli; do
  echo "== $image"
  # MSYS_NO_PATHCONV : Git Bash sous Windows ne doit pas réécrire les chemins passés à Docker.
  MSYS_NO_PATHCONV=1 docker run --rm -v "$PWD":/depot:ro -w /depot "$image" sh -c '
    for f in $(find cimes-19-extension local outils -name "*.php"); do resultat=$(php -l "$f") || { echo "$resultat"; exit 1; }; done
    for t in outils/tester-*.php; do php "$t" || exit 1; done' ||
    echec=1
done
echo "== node"
MSYS_NO_PATHCONV=1 docker run --rm -v "$PWD":/depot:ro -w /depot node:lts-alpine sh -c '
  node --check cimes-19-extension/assets/js/calendrier.js && node outils/tester-calendrier.js' ||
  echec=1
echo "== version"
sh outils/version.sh || echec=1
echo "== hooks git"
sh outils/tester-git-hooks.sh || echec=1
exit $echec
