# Partagé par les hooks de ce dossier, qui le lisent ; git ne le lance jamais (aucun hook n'a ce nom).
# Les hooks s'activent une fois par clone, à la racine du dépôt (chemin complet : voir CLAUDE.md, « Hooks git ») :
# git config --local core.hooksPath "$PWD/outils/git-hooks"

HOOK=${0##*/}

NATURE='(extension|outils|doc|site|init)'
# Avant les deux-points, une espace simple ou insécable (U+00A0, U+202F), comme les tape un clavier français.
ESPACE="( |$(printf '\302\240')|$(printf '\342\200\257'))"

adresse_noreply() {
  case "$1" in *@users.noreply.github.com) return 0 ;; *) return 1 ;; esac
}

# Vérifie un message de commit, donné en texte : la première ligne est « [nature] Partie : ce qui change », et
# aucune ligne ne nomme l'outil qui a aidé à écrire le code.
verifier_message() {
  premiere=$(printf '%s\n' "$1" | sed -n '/./{p;q;}')
  case "$premiere" in
    # Messages que git écrit lui-même.
    'Merge '* | 'Revert '* | 'fixup! '* | 'squash! '* | 'amend! '*) ;;
    *)
      if ! printf '%s\n' "$premiere" | grep -q -E "^\[$NATURE(\+$NATURE)*\] [^ ].*$ESPACE: [^ ]"; then
        echo "$HOOK : la première ligne doit être « [nature] Partie : ce qui change »," >&2
        echo "  natures : $NATURE, reliées par +. Elle est :" >&2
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
