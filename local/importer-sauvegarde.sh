#!/bin/sh
# Remet la copie locale à zéro à partir d'une sauvegarde UpdraftPlus du site (fichiers -db.gz, -plugins.zip,
# -themes.zip, -uploads*.zip, -others.zip, tous dans le même dossier).
# Usage, depuis la racine du dépôt :
#   local/importer-sauvegarde.sh                         la plus récente de « _backup updraft/ »
#   local/importer-sauvegarde.sh "_backup updraft/backup_2026-11-22-1819_Cimes19_5a7bfa13d3e2"
# ATTENTION : efface d'abord la copie locale (base et fichiers), jamais le vrai site ni la sauvegarde.
set -e
export MSYS_NO_PATHCONV=1  # Git Bash sous Windows : ne pas réécrire les chemins passés à Docker
cd "$(dirname "$0")/.."

SAUVEGARDE="${1:-$(ls _backup\ updraft/backup_*-db.gz | sort | tail -1 | sed 's/-db\.gz$//')}"
[ -f "$SAUVEGARDE-db.gz" ] || { echo "pas de base $SAUVEGARDE-db.gz"; exit 1; }
DOSSIER=$(cd "$(dirname "$SAUVEGARDE")" && pwd)
NOM=$(basename "$SAUVEGARDE")
echo "Sauvegarde : $NOM"

docker compose down -v
docker compose up -d --wait
# Au premier lancement, l'image recopie WordPress dans le volume : attendre wp-config.php.
until docker compose exec wordpress test -f wp-config.php; do sleep 1; done

echo "Base…"
gunzip -c "$SAUVEGARDE-db.gz" | docker compose exec -T db mysql -uwordpress -pwordpress wordpress

echo "Fichiers (extensions, thèmes, photos, traductions)…"
docker compose run --rm -T -v "$DOSSIER":/sauvegarde:ro -w /var/www/html/wp-content --entrypoint sh wpcli -c '
  set -e
  for z in /sauvegarde/"$1"-plugins.zip /sauvegarde/"$1"-themes.zip /sauvegarde/"$1"-uploads*.zip; do
    echo "  $(basename "$z")"
    unzip -oq "$z"
  done
  echo "  $1-others.zip"
  unzip -oq /sauvegarde/"$1"-others.zip -x "jetpack-waf/*" "cache/*" "upgrade/*" "updraft/*" "debug.log*"
' sh "$NOM"

echo "Adresses du site → http://localhost:8088…"
remplacer() {
  docker compose run --rm -T wpcli search-replace "$1" "$2" --all-tables --skip-columns=guid --report-changed-only
}
remplacer 'https://www.cimes19.fr' 'http://localhost:8088'
remplacer 'https://cimes19.fr' 'http://localhost:8088'
# Même adresse écrite dans les blocs (JSON, « / » précédés de « \ »).
remplacer 'https:\/\/www.cimes19.fr' 'http:\/\/localhost:8088'
remplacer 'https:\/\/cimes19.fr' 'http:\/\/localhost:8088'

# Extensions qui écrivent ou envoient au-dehors (courriels, sauvegardes, forum, Jetpack) ou qui cachent les
# changements du thème (cache) : désactivées dans la copie seulement.
docker compose run --rm -T wpcli plugin deactivate updraftplus wp-mail-smtp jetpack wp-discourse wp-fastest-cache || true
docker compose run --rm -T wpcli core update-db
docker compose run --rm -T wpcli cache flush
echo "Prêt : http://localhost:8088 (identifiants du vrai site, ou ?c19_connexion=/wp-admin/&c19_qui=1)"
