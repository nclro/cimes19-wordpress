# Partagé par les hooks de ce dossier, qui le lisent ; git ne le lance jamais (aucun hook n'a ce nom).
# Les hooks s'activent une fois par clone, à la racine du dépôt (chemin complet : voir CLAUDE.md, « Hooks git ») :
# git config --local core.hooksPath "$PWD/outils/git-hooks"

HOOK=${0##*/}

TYPE='(feat|fix|refactor|docs|test|ci|chore)'
LONGUEUR_MAX=72

adresse_noreply() {
  case "$1" in *@users.noreply.github.com) return 0 ;; *) return 1 ;; esac
}

# Vérifie un message de commit, donné en texte : la première ligne est « type(partie): description » (Conventional
# Commits), en 72 caractères au plus, et aucune ligne ne nomme l'outil qui a aidé à écrire le code.
verifier_message() {
  premiere=$(printf '%s\n' "$1" | sed -n '/./{p;q;}')
  case "$premiere" in
    # Messages que git écrit lui-même.
    'Merge '* | 'Revert '* | 'fixup! '* | 'squash! '* | 'amend! '*) ;;
    *)
      if ! printf '%s\n' "$premiere" | grep -q -E "^$TYPE(\([^()[:space:]]+\))?!?: [^ ]"; then
        echo "$HOOK : la première ligne doit être « type(partie): description »," >&2
        echo "  types : $TYPE, partie facultative. Elle est :" >&2
        echo "  $premiere" >&2
        return 1
      fi
      # Des caractères, pas des octets : les octets de suite de l'UTF-8 ne comptent pas.
      longueur=$(($(printf '%s' "$premiere" | LC_ALL=C tr -d '\200-\277' | wc -c)))
      if [ "$longueur" -gt "$LONGUEUR_MAX" ]; then
        echo "$HOOK : la première ligne a $longueur caractères, plus de $LONGUEUR_MAX :" >&2
        echo "  $premiere" >&2
        return 1
      fi
      ;;
  esac
  # « Generated with » peut suivre des symboles (« 🤖 Generated with… »), pas des mots.
  if printf '%s\n' "$1" | grep -i -E '^co-authored-by:|^[^a-z]*generated with' >&2; then
    echo "$HOOK : pas de ligne « Co-Authored-By » ni « Generated with » (ci-dessus)." >&2
    return 1
  fi
}
