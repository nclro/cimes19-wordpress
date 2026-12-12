#!/bin/sh
# Essaie les hooks de outils/git-hooks dans un dépôt jetable : ce qu'ils doivent laisser passer et refuser.
# Usage : sh outils/tester-git-hooks.sh (outils/verifier.sh le lance aussi)
hooks=$(cd "$(dirname "$0")/git-hooks" && pwd) || exit 1
essai=$(mktemp -d) || exit 1
trap 'cd / && rm -rf "$essai"' EXIT
cd "$essai" && git init -q --bare distant.git && git init -q depot && cd depot || exit 1
git config core.hooksPath "$hooks"
git config user.name Essai
git config user.email 1+essai@users.noreply.github.com
# Le dépôt jetable ne doit rien hériter de la configuration globale qui change un commit (signature).
git config commit.gpgsign false
echec=0

# attendu passe|refus DESCRIPTION COMMANDE… : lance la commande et compare.
attendu() {
  prevu=$1 description=$2
  shift 2
  if "$@" >/dev/null 2>&1; then obtenu=passe; else obtenu=refus; fi
  [ "$obtenu" = "$prevu" ] || { echo "ÉCHEC : $description ($obtenu au lieu de $prevu)"; echec=1; }
}

attendu passe "message de la bonne forme" git commit -q --allow-empty -m "chore(init): réunir le dépôt"
attendu refus "message sans type" git commit -q --allow-empty -m "Essai"
attendu refus "type inconnu" git commit -q --allow-empty -m "ajout: essai"
attendu refus "ancienne forme, avec une nature" git commit -q --allow-empty -m "[doc] Essai : texte"
attendu refus "espace avant les deux-points" git commit -q --allow-empty -m "docs : essai"
attendu refus "partie avec une espace" git commit -q --allow-empty -m "docs(deux mots): essai"
attendu refus "première ligne de 73 caractères" git commit -q --allow-empty -m "docs: $(printf '%065d' 0)éx"
attendu refus "ligne Co-Authored-By" git commit -q --allow-empty -m "docs: essai" -m "Co-Authored-By: X <x@exemple.fr>"
attendu refus "auteur sans adresse noreply" git commit -q --allow-empty --author "X <x@exemple.fr>" -m "docs: essai"
attendu passe "partie accentuée, et ! pour une rupture" git commit -q --allow-empty -m "feat(à-faire)!: essai"
attendu passe "première ligne de 72 caractères, accents comptés une fois" git commit -q --allow-empty -m "docs: $(printf '%065d' 0)é"
attendu passe "envoi" git push -q ../distant.git HEAD:refs/heads/main
git commit -q --allow-empty --no-verify -m "mauvais message"
attendu refus "envoi d'un commit fait avec --no-verify" git push -q ../distant.git HEAD:refs/heads/main
git switch -q --orphan ancien && git commit -q --allow-empty --no-verify -m "docs: ancien historique"
attendu refus "envoi d'un autre historique" git push -q ../distant.git HEAD:refs/heads/ancien

[ $echec = 0 ] && echo "hooks : tout est bon"
exit $echec
