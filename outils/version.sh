#!/bin/sh
# Version de l'extension, écrite à deux endroits qui doivent concorder : « Version: » en tête de
# cimes-19-extension.php (qui sert aussi à recharger calendrier.js) et « Stable tag: » de readme.txt.
# Usage : sh outils/version.sh          l'affiche ; échoue si les deux endroits diffèrent
#         sh outils/version.sh X.Y.Z    écrit X.Y.Z aux deux endroits
set -e
cd "$(dirname "$0")/../cimes-19-extension"
verifier_forme() {
  echo "$1" | grep -qE '^[0-9]+\.[0-9]+\.[0-9]+$' || { echo "version : X.Y.Z attendu, pas « $1 »" >&2; exit 1; }
}
if [ -n "$1" ]; then
  verifier_forme "$1"
  sed -i -E "s/^( \* Version: *).*/\1$1/" cimes-19-extension.php
  sed -i -E "s/^(Stable tag: *).*/\1$1/" readme.txt
  echo "version : $1 écrite ; noter ses changements sous « == Changelog == » dans cimes-19-extension/readme.txt" >&2
fi
entete=$(sed -n -E 's/^ \* Version: *//p' cimes-19-extension.php)
readme=$(sed -n -E 's/^Stable tag: *//p' readme.txt)
if [ "$entete" != "$readme" ]; then
  echo "version : « $entete » dans cimes-19-extension.php, « $readme » dans readme.txt" >&2
  exit 1
fi
verifier_forme "$entete"
echo "$entete"
