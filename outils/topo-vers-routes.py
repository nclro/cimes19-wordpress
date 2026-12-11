#!/usr/bin/env python3
"""Convertit le topo PDF des cercles de voies en fichier des voies de QuickDrawn (routes.json).

    python3 topo-vers-routes.py topo.pdf -o routes.json --mur "Ladoumègue"

Suppose la mise en page du topo d'octobre 2026 (InDesign, 2 cercles par page A4) : n° du cercle en gros
chiffres gris sous le cercle, cotations en très gros, barre de couleur entre la cotation et le texte.
Nécessite Python 3, Pillow (python3-pil) et poppler-utils (pdftohtml, pdftoppm).
Mode d'emploi (ce qui est lu, noms des couleurs, alertes, ce que le topo ne dit pas) : docs/outils.md.
"""
import argparse
import collections
import colorsys
import json
import os
import re
import statistics
import subprocess
import sys
import tempfile
import xml.etree.ElementTree as ET

from PIL import Image

LARGEUR_PAGE, HAUTEUR_PAGE = 892, 1262     # taille de page utilisée par pdftohtml (A4 au zoom 1,5)
COTATION = re.compile(r'^(\d)([abc])(\+*)$')
# familles de couleurs : limite haute de la teinte, en degrés sur le cercle des couleurs
FAMILLES = [(15, 'rouge'), (45, 'orange'), (70, 'jaune'), (170, 'vert'), (260, 'bleu'), (295, 'violet'),
            (345, 'rose'), (360, 'rouge')]
ORDRE = list(dict.fromkeys(nom for _, nom in FAMILLES)) + ['gris', 'noir']   # ordre d'affichage
BLANC = (255, 255, 255)


def joindre(morceaux):
    """Recolle des lignes de texte ; « Bap- » + « tiste » -> « Baptiste » (césure du topo)."""
    s = ''
    for m in morceaux:
        s = s[:-1] + m if s.endswith('-') and not s.endswith(' -') else (s + ' ' + m).strip()
    return s


def valeur(cotation):
    """4c < 5a < 5a+ < 5b …"""
    m = COTATION.match(cotation)
    return int(m[1]) * 6 + 'abc'.index(m[2]) * 2 + (1 if m[3] else 0) if m else 0


def lire_pages(pdf):
    """Textes de chaque page (position, taille, style, couleur) et image de la page."""
    xml = subprocess.run(['pdftohtml', '-xml', '-i', '-stdout', pdf], capture_output=True, text=True, check=True).stdout
    racine = ET.fromstring(xml)
    polices = {f.get('id'): (int(f.get('size')), f.get('color', '#000000').lower()) for f in racine.iter('fontspec')}
    with tempfile.TemporaryDirectory() as dossier:   # images des pages, effacées à la fin
        # format PPM (sans compression) : bien plus rapide à écrire que le PNG, pour des images relues aussitôt
        subprocess.run(['pdftoppm', '-scale-to-x', str(LARGEUR_PAGE), '-scale-to-y', str(HAUTEUR_PAGE),
                        pdf, os.path.join(dossier, 'p')], check=True)
        images = sorted(f for f in os.listdir(dossier) if f.endswith('.ppm'))
        for page, image in zip(racine.findall('page'), images):
            textes = []
            for t in page.findall('text'):
                txt = ''.join(t.itertext()).strip()
                if not txt:
                    continue
                taille, teinte = polices[t.get('font')]
                style = 'italique' if t.find('i') is not None else 'gras' if t.find('b') is not None else 'normal'
                textes.append(dict(haut=int(t.get('top')), gauche=int(t.get('left')), h=int(t.get('height')),
                                   taille=taille, teinte=teinte, style=style, txt=txt))
            yield int(page.get('number')), textes, Image.open(os.path.join(dossier, image)).convert('RGB')


def extraire(pdf, alertes, problemes):
    """Voies du topo, dans l'ordre du PDF ; la couleur est la teinte (r, v, b) de la barre.
    alertes : à vérifier ; problemes : le fichier serait faux, rien ne sera écrit."""
    voies, cercles, nb_cotes, rattachees = [], set(), 0, 0
    for num_page, textes, img in lire_pages(pdf):
        # n° des cercles : gros chiffres gris ; cotations : très gros texte « 6a+ » ; le reste : petit texte
        numeros = [t for t in textes if t['taille'] >= 60 and t['txt'].isdigit() and t['teinte'] != '#231f20']
        textes.sort(key=lambda t: t['haut'])   # de haut en bas (après les n° : leur ordre reste celui du PDF)
        cotes = [dict(t, txt=t['txt'].replace('++', '+')) for t in textes if t['taille'] >= 60 and COTATION.match(t['txt'])]
        petits = [t for t in textes if t['taille'] < 40]
        nb_cotes += len(cotes)
        cercles.update(int(n['txt']) for n in numeros)

        def cercle(t):   # chaque texte appartient au cercle dont le n° est juste en dessous de lui
            return min((n for n in numeros if n['haut'] > t['haut']), key=lambda n: n['haut'], default=None)

        # la barre de couleur est juste à gauche de la colonne de texte des voies
        colonne = statistics.median(t['gauche'] for t in petits) if petits else 473
        x0, x1 = int(colonne - 78), int(colonne - 48)

        for num in numeros:
            n = int(num['txt'])
            cs = [t for t in cotes if cercle(t) is num]
            ps = [t for t in petits if cercle(t) is num]
            rattachees += len(cs)
            if not cs:
                alertes.append(f'page {num_page} : cercle {n} sans cotation')
                continue
            valeurs = [valeur(c['txt']) for c in cs]
            if valeurs != sorted(set(valeurs)):
                alertes.append(f'ligne {n} : cotations qui ne montent pas de haut en bas dans le cercle')
            # au-dessus de la première voie : consigne de toute la ligne
            dessus = [t for t in ps if t['haut'] < cs[0]['haut'] - 10]
            consigne_ligne = ' '.join(t['txt'] for t in dessus).capitalize()
            for c in cs:
                yc = c['haut'] + c['h'] / 2
                lignes = [t for t in ps if t not in dessus and abs(t['haut'] + t['h'] / 2 - yc) < 70]
                # couleur : petit carré en haut de la barre (évite le « + » et le petit rond du milieu), tout uni
                carre = {img.getpixel((x, y)) for x in range(x0, x1, 3) for y in range(int(yc) - 45, int(yc) - 30, 3)}
                if len(carre) != 1 or carre == {BLANC}:
                    problemes.append(f"ligne {n}, {c['txt']} : pas de barre de couleur unie à sa place "
                                     "(mise en page du topo changée ?)")
                    continue
                nom, ouvreur, date, consignes = [], [], '', []
                # un mot en texte normal AVANT le nom en italique est une note (ex. « gris ») : ignoré
                premier_nom = next((i for i, t in enumerate(lignes) if t['style'] == 'italique'), 0)
                for i, t in enumerate(lignes):
                    if t['style'] == 'italique':
                        nom.append(t['txt'])
                    elif t['style'] == 'gras':
                        consignes.append(t['txt'])
                    else:
                        reste = t['txt']
                        m = re.search(r'(\d{2})/(\d{4})$', reste)
                        if m:
                            date, reste = f'{m[2]}-{m[1]}', reste[:m.start()].strip()   # 10/2026 -> 2026-10
                        if reste and i >= premier_nom:
                            ouvreur.append(reste)
                consigne = joindre(consignes).capitalize()   # « SANS COLO » -> « Sans colo »
                if len(consignes) > 1:
                    alertes.append(f"ligne {n}, {c['txt']} : consigne sur plusieurs lignes, lue « {consigne} » ; "
                                   "s'il y en a plusieurs, les séparer dans « instructions » du fichier écrit")
                voies.append(dict(ligne=n, cotation=c['txt'], teinte=carre.pop(), nom=joindre(nom),
                                  ouvreur=joindre(ouvreur), date=date, consigne=consigne, consigne_ligne=consigne_ligne))
    # contrôle d'ensemble : aucune voie perdue en route
    if not nb_cotes:
        problemes.append("aucune cotation trouvée : ce PDF a-t-il la mise en page du topo d'octobre 2026 ?")
    elif rattachees < nb_cotes:
        problemes.append(f'{nb_cotes - rattachees} cotation(s) sans n° de cercle en dessous : voies perdues')
    manquants = sorted(set(range(1, max(cercles, default=0) + 1)) - cercles)
    if manquants:
        problemes.append('n° de cercle introuvables : ' + ', '.join(map(str, manquants)))
    return voies


def clarte(rgb):
    return 0.299 * rgb[0] + 0.587 * rgb[1] + 0.114 * rgb[2]


def famille(rgb):
    """« rouge », « gris »… : le nom courant de la couleur."""
    h, s, v = colorsys.rgb_to_hsv(*(x / 255 for x in rgb))
    if v < 0.25:
        return 'noir'
    if s < 0.25:
        return 'gris'
    return next(nom for limite, nom in FAMILLES if h * 360 < limite)


def nommer(nombres):
    """nombres : teinte -> nombre de voies. Renvoie teinte -> nom, dans l'ordre d'affichage."""
    par_famille = collections.defaultdict(list)
    for rgb in sorted(nombres, key=lambda t: (-nombres[t], clarte(t))):   # la plus fréquente en premier
        par_famille[famille(rgb)].append(rgb)
    noms, vus = {}, collections.Counter()
    for base in ORDRE:
        teintes = par_famille[base]
        for rgb in teintes:
            nom = base if rgb == teintes[0] else base + (' clair' if clarte(rgb) > clarte(teintes[0]) else ' foncé')
            # shortcut: une 2e teinte plus claire (ou plus foncée) devient « violet clair 2 », à renommer à la main
            vus[nom] += 1
            noms[rgb] = nom if vus[nom] == 1 else f'{nom} {vus[nom]}'
    return noms


def ecrire(document, chemin):
    """Une couleur, une ligne, une voie par ligne de texte : facile à relire et à corriger à la main."""
    un = lambda v: json.dumps(v, ensure_ascii=False)

    def bloc(v):   # dictionnaire ou liste : un élément par ligne
        if isinstance(v, dict):
            return '{\n' + ',\n'.join(f'    {un(k)}: {un(x)}' for k, x in v.items()) + '\n  }'
        if isinstance(v, list):
            return '[\n' + ',\n'.join(f'    {un(x)}' for x in v) + '\n  ]'
        return un(v)

    texte = '{\n' + ',\n'.join(f'  {un(k)}: {bloc(v)}' for k, v in document.items()) + '\n}\n'
    if json.loads(texte) != document:   # vérifié avant d'écrire : jamais de fichier faux sur le disque
        sys.exit('Rien écrit : le texte mis en forme ne redonne pas les voies lues (erreur du script)')
    with open(chemin, 'w', encoding='utf-8') as f:
        f.write(texte)


def main():
    ap = argparse.ArgumentParser(description=__doc__.split('\n')[0])
    ap.add_argument('pdf', help='le topo PDF')
    ap.add_argument('-o', '--sortie', required=True, help='le fichier des voies à écrire (routes.json)')
    ap.add_argument('--mur', help='le nom du mur, écrit dans le fichier (« wall »)')
    a = ap.parse_args()

    alertes, problemes = [], []
    voies = extraire(a.pdf, alertes, problemes)
    nombres = collections.Counter(v['teinte'] for v in voies)
    noms = nommer(nombres)

    voies.sort(key=lambda v: (v['ligne'], valeur(v['cotation'])))
    lignes, routes = {}, []
    for v in voies:
        route = {'pitch': str(v['ligne']), 'grade': v['cotation'], 'color': noms[v['teinte']]}
        # une voie se reconnaît à sa ligne et à sa couleur : deux pareilles ne se distinguent plus
        if any(r['pitch'] == route['pitch'] and r['color'] == route['color'] for r in routes):
            problemes.append(f"ligne {v['ligne']} : deux voies {route['color']}")
        for cle, champ in (('nom', 'name'), ('ouvreur', 'setter'), ('date', 'date')):
            if v[cle]:
                route[champ] = v[cle]
        if v['consigne']:
            route['instructions'] = [v['consigne']]
        routes.append(route)
        if v['consigne_ligne']:
            lignes[str(v['ligne'])] = {'instructions': [v['consigne_ligne']]}
    for alerte in alertes:
        print('attention,', alerte)
    if problemes:
        sys.exit('Rien écrit :\n  ' + '\n  '.join(problemes))

    document = {'format': 'quickdrawn-routes', 'version': 1}
    if a.mur:
        document['wall'] = a.mur
    document.update(colors={nom: '#%02x%02x%02x' % rgb for rgb, nom in noms.items()}, lines=lignes, pitches=routes)
    ecrire(document, a.sortie)
    print(f"{len(routes)} voies sur {len({v['ligne'] for v in voies})} lignes -> {a.sortie}")
    print('couleurs :', ', '.join(f"{nom} {document['colors'][nom]} ({nombres[rgb]})" for rgb, nom in noms.items()))


if __name__ == '__main__':
    main()
