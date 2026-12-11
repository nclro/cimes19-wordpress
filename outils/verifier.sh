#!/bin/sh
# Contrôles à lancer avant un commit, que la CI de GitHub fait aussi : la syntaxe de chaque fichier PHP sous PHP 7.4
# (la plus ancienne qu'accepte l'extension) et sous la dernière, par Docker, avec le test des mises à jour
# (outils/tester-mises-a-jour.php) ; la même version aux deux endroits où elle est écrite (outils/version.sh) ; les
# hooks git (outils/tester-git-hooks.sh).
# Usage : sh outils/verifier.sh
cd "$(dirname "$0")/.." || exit 1
docker info >/dev/null 2>&1 || { echo "Docker ne répond pas : démarrer Docker Desktop d'abord." >&2; exit 1; }
echec=0
for image in php:7.4-cli php:cli; do
  echo "== $image"
  # MSYS_NO_PATHCONV : Git Bash sous Windows ne doit pas réécrire les chemins passés à Docker.
  MSYS_NO_PATHCONV=1 docker run --rm -v "$PWD":/depot:ro -w /depot "$image" sh -c '
    for f in $(find cimes-19-extension local outils -name "*.php"); do resultat=$(php -l "$f") || { echo "$resultat"; exit 1; }; done
    php outils/tester-mises-a-jour.php' ||
    echec=1
done
echo "== version"
sh outils/version.sh || echec=1
echo "== hooks git"
sh outils/tester-git-hooks.sh || echec=1
exit $echec
