#!/bin/sh
# Reconstruit cimes-19-extension.zip à partir du dossier cimes-19-extension/, puis l'installe et l'active dans la copie
# locale (http://localhost:8088), comme « Téléverser » sur le site : l'extension installée est remplacée. Démarre la
# copie si besoin ; elle doit avoir été créée une fois (local/importer-sauvegarde.sh).
# Usage : local/installer-extension.sh
set -e
export MSYS_NO_PATHCONV=1  # Git Bash sous Windows : ne pas réécrire les chemins passés à Docker
cd "$(dirname "$0")/.."
command -v zip >/dev/null || { echo "Commande zip introuvable : l'installer d'abord (Info-ZIP)."; exit 1; }
docker info >/dev/null 2>&1 || { echo "Docker ne répond pas : démarrer Docker Desktop d'abord."; exit 1; }
[ -n "$(docker compose ps -a -q wordpress)" ] || { echo "Copie locale introuvable : la créer d'abord (local/importer-sauvegarde.sh)."; exit 1; }

# Supprimer d'abord le zip, sinon zip garderait les fichiers retirés du dossier.
rm -f cimes-19-extension.zip
zip -qr cimes-19-extension.zip cimes-19-extension -x '*~'

docker compose up -d --wait
# Sans charger extensions ni thème : une version installée qui arrête le site ne doit pas empêcher de la remplacer.
docker compose run --rm -T -v "$PWD":/depot:ro wpcli plugin install /depot/cimes-19-extension.zip --force --activate --skip-plugins --skip-themes
# Puis tout charger, extensions et thème : une erreur fatale de la nouvelle version (un nom aussi déclaré par le thème…)
# se voit ici, et non à la première page.
docker compose run --rm -T wpcli eval 'echo 1;' >/dev/null ||
  { echo "Le site plante avec cette version (détails ci-dessus et dans wp-content/debug.log de la copie)."; exit 1; }
echo "Extension installée dans la copie locale : $(sh outils/version.sh)"
