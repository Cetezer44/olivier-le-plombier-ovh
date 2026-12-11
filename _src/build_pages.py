#!/usr/bin/env python3
"""Génère les gabarits des pages (header, menu, loader, footer communs) dans _app/tpl/.
Usage : python3 _src/build_pages.py   (depuis la racine du dépôt)

Les pages sont rendues à chaque visite par PHP (_app/render.php) : les jetons {{nom}} sont remplacés
par le contenu que le client modifie dans /admin (valeurs par défaut : _app/content.default.json),
les jetons {{{nom}}} par des blocs HTML construits par PHP (tarifs, FAQ, mentions…).
Ce script ne contient donc plus de textes modifiables : seulement la structure des pages."""
import json, os, hashlib

ROOT = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
def V(path):
    """Ajoute ?v=<empreinte> pour forcer le navigateur à recharger un fichier modifié."""
    with open(os.path.join(ROOT, path.lstrip('/')), 'rb') as f:
        return path + '?v=' + hashlib.md5(f.read()).hexdigest()[:8]
TEL, TEL_H = '{{tel}}', '{{tel_h}}'
MAIL = '{{mail}}'
HORAIRES, ZONE = '{{horaires}}', '{{zone}}'
SITE = 'https://www.olivierleplombier.fr'

# PRIVE = True : en-têtes neutres (titre, favicon, aperçus de lien) + page leurre « domaine réservé ».
# Le jour de l'ouverture : passer à False, relancer ce script (et LOCKED: false dans assets/js/config.js).
PRIVE = False
# ECRAN_NOEL = True : l'écran « Joyeux Noël » s'affiche à la première visite (une fois par onglet), avant le loader.
# Pour le retirer après les fêtes : passer à False ici et NOEL: false dans assets/js/config.js, puis relancer ce script.
ECRAN_NOEL = False
NEUTRAL_ICON = "data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='%2364748b' stroke-width='2'%3E%3Ccircle cx='12' cy='12' r='10'/%3E%3Cpath d='M2 12h20M12 2a15 15 0 0 1 0 20M12 2a15 15 0 0 0 0 20'/%3E%3C/svg%3E"

def ic(d, cls=''):
    return f'<svg class="{cls}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{d}</svg>'
I = {
 'phone': '<path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72c.13.96.36 1.9.7 2.81a2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45c.91.34 1.85.57 2.81.7A2 2 0 0 1 22 16.92z"/>',
 'mail': '<rect x="2" y="4" width="20" height="16" rx="2"/><path d="m22 7-10 6L2 7"/>',
 'sms': '<path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>',
 'pin': '<path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"/><circle cx="12" cy="10" r="3"/>',
 'clock': '<circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/>',
 'alert': '<path d="M10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><path d="M12 9v4M12 17h.01"/>',
 'drop': '<path d="M12 22a7 7 0 0 0 7-7c0-2-1-3.9-3-5.5s-3.5-4-4-6.5c-.5 2.5-2 4.9-4 6.5C6 11.1 5 13 5 15a7 7 0 0 0 7 7z"/>',
 'flame': '<path d="M8.5 14.5A2.5 2.5 0 0 0 11 12c0-1.38-.5-2-1-3-1.07-2.14-.22-4.05 2-6 .5 2.5 2 4.9 4 6.5 2 1.6 3 3.5 3 5.5a7 7 0 1 1-14 0c0-1.15.43-2.29 1-3a2.5 2.5 0 0 0 2.5 2.5z"/>',
 'home': '<path d="m3 9 9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><path d="M9 22V12h6v10"/>',
 'camera': '<path d="M14.5 4h-5L7 7H4a2 2 0 0 0-2 2v9a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2V9a2 2 0 0 0-2-2h-3l-2.5-3z"/><circle cx="12" cy="13" r="3"/>',
 'arrow': '<path d="M5 12h14M12 5l7 7-7 7"/>', 'plus': '<path d="M5 12h14M12 5v14"/>',
 'check': '<path d="M20 6 9 17l-5-5"/>', 'burger': '<path d="M4 7h16M4 12h16M4 17h16"/>', 'close': '<path d="M18 6 6 18M6 6l12 12"/>',
 'devis': '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6M16 13H8M16 17H8M10 9H8"/>',
 'userplus': '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M19 8v6M22 11h-6"/>',
}
def icon(k, cls=''): return ic(I[k], cls)

def head(title, desc, page, canonical, extra=''):
    if PRIVE:
        meta = f'''<title>olivierleplombier.fr</title>
<meta name="description" content="Ce nom de domaine a été réservé.">
<meta name="robots" content="noindex, nofollow">
<meta name="theme-color" content="#f4f5f7" data-real-content="#F04047">
<meta property="og:title" content="olivierleplombier.fr">
<meta property="og:description" content="Ce nom de domaine a été réservé.">
<link rel="icon" href="{NEUTRAL_ICON}" data-real-href="/favicon.svg" type="image/svg+xml">
<link rel="apple-touch-icon" href="{NEUTRAL_ICON}">
'''
        extra = ''
        real = f' data-real-title="{title}"'
    else:
        meta = f'''<title>{title}</title>
<meta name="description" content="{desc}">
<link rel="canonical" href="{SITE}{canonical}">
<meta name="theme-color" content="#F04047">
<meta property="og:type" content="website">
<meta property="og:locale" content="fr_FR">
<meta property="og:site_name" content="Olivier le plombier">
<meta property="og:title" content="{title}">
<meta property="og:description" content="{desc}">
<meta property="og:url" content="{SITE}{canonical}">
<meta property="og:image" content="{SITE}/assets/img/og-image.png">
<link rel="icon" href="/favicon.svg" type="image/svg+xml">
<link rel="icon" href="/favicon-32.png" sizes="32x32" type="image/png">
<link rel="apple-touch-icon" href="/apple-touch-icon.png">
'''
        real = ''
    return f'''<!DOCTYPE html>
<html lang="fr" data-page="{page}"{real}>
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
{meta}<link rel="preload" href="/assets/fonts/Geist-Variable.woff2" as="font" type="font/woff2" crossorigin>
<script src="{V('/assets/js/config.js')}"></script>
<link rel="stylesheet" href="{V('/assets/css/style.css')}">
{extra}</head>
<body>
''' + (PARKING + NOEL if PRIVE else (NOEL if ECRAN_NOEL else ''))

NOEL = f'''<div class="noel" id="noel" role="dialog" aria-label="Joyeux Noël" hidden>
  <div class="noel__snow" aria-hidden="true"></div>
  <img class="noel__logo" src="{V('/assets/img/logo-noel.webp')}" alt="Olivier sur son triporteur, coiffé d’un bonnet de Noël" width="782" height="800">
  <p class="noel__title"><strong>Joyeux Noël</strong><span>mon plombier Marseillais préféré.</span></p>
  <p class="noel__sign">Charles</p>
</div>
'''

PARKING = '''<div class="parking" id="parking">
  <div class="parking__card">
    <div class="parking__icon" id="parkingIcon" role="img" aria-label="Nom de domaine">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="M2 12h20M12 2a15 15 0 0 1 0 20M12 2a15 15 0 0 0 0 20"/></svg>
      <svg class="parking__ring" viewBox="0 0 80 80" aria-hidden="true"><circle cx="40" cy="40" r="38"/></svg>
    </div>
    <p class="parking__domain">olivierleplombier.fr</p>
    <h1>Ce nom de domaine a été réservé</h1>
  </div>
</div>
'''

LOADER = f'''<div class="loader" id="loader" role="dialog" aria-label="Olivier le plombier">
  <div class="loader__logo" id="loaderLogo" aria-label="Logo Olivier le plombier"></div>
</div>
'''

def header(home):
    h = '' if home else '/'
    return f'''<div class="site">
<a class="sr-only" href="#main">Aller au contenu</a>
<header class="header">
  <div class="header__in">
    <a class="brand" href="/" aria-label="Olivier le plombier — accueil"><img src="{V('/assets/img/totem-header.png')}" alt="" width="48" height="48"><span>Olivier le plombier</span></a>
    <nav class="nav" aria-label="Navigation principale">
      <a href="{h}#prestations">Prestations</a><a href="{h}#tarifs">Tarifs</a><a href="{h}#devis">Devis</a><a href="{h}#faq">FAQ</a>
    </nav>
    <div class="header__actions">
      <a class="btn btn--red btn--sm" href="tel:{TEL}">{icon('phone')}<span class="mob">Appeler</span><span class="desk">{TEL_H}</span></a>
      <button class="burger" id="burger" type="button" aria-label="Ouvrir le menu" aria-expanded="false" aria-controls="menu">{icon('burger')}</button>
    </div>
  </div>
</header>
<div class="menu" id="menu" role="dialog" aria-modal="true" aria-label="Menu" inert>
  <div class="menu__top">
    <img src="{V('/assets/img/totem-menu.png')}" alt="" width="48" height="48">
    <button class="menu__close" id="menuClose" type="button" aria-label="Fermer le menu">{icon('close')}</button>
  </div>
  <div class="menu__body">
    <ul class="menu__links">
      <li><a href="{h}#contact">Contact <small>01</small></a></li>
      <li><a href="{h}#prestations">Prestations <small>02</small></a></li>
      <li><a href="{h}#tarifs">Tarifs <small>03</small></a></li>
      <li><a href="{h}#devis">Demande de devis <small>04</small></a></li>
      <li><a href="{h}#faq">FAQ <small>05</small></a></li>
    </ul>
    <div class="menu__bottom">
      <a class="menu__call" href="tel:{TEL}"><span><strong>Appeler Olivier</strong><span>{TEL_H}</span></span><i>{icon('phone')}</i></a>
      <a class="menu__mail" href="mailto:{MAIL}">{icon('mail')}{MAIL}</a>
      <p class="menu__legal"><a href="/mentions-legales.html">Mentions légales</a> · <a href="/confidentialite.html">Confidentialité</a></p>
    </div>
  </div>
</div>
'''

FOOTER = f'''<footer class="footer">
  <div class="footer__top">
    <img class="footer__logo" src="{V('/assets/img/logo-creme.svg')}" alt="Olivier le plombier" width="160" height="160" loading="lazy">
    <div class="footer__contact">
      <a class="footer__num" href="tel:{TEL}">{TEL_H}</a>
      <a class="footer__mail" href="mailto:{MAIL}">{MAIL}</a>
      <p class="desk" style="opacity:.8;font-size:15px">{ZONE} · {HORAIRES}</p>
    </div>
    <nav class="footer__nav" aria-label="Pied de page"><a href="/#prestations">Prestations</a><a href="/#tarifs">Tarifs</a><a href="/#devis">Devis</a><a href="/#faq">FAQ</a></nav>
  </div>
  <hr class="footer__sep">
  <div class="footer__bottom">
    <p class="footer__legal">{{{{raison_sociale}}}} · SIRET {{{{siret}}}}</p>
    <p class="footer__links"><a href="/mentions-legales.html">Mentions légales</a> · <a href="/confidentialite.html">Confidentialité</a></p>
  </div>
</footer>
</div>
<script src="{V('/assets/js/logo.js')}" defer></script>
<script src="{V('/assets/js/main.js')}" defer></script>
</body>
</html>
'''

def index():
    chips = ''.join(f'<label class="chip"><input type="radio" name="besoin" value="{b}"{" checked" if i == 0 else ""}><span>{b}</span></label>' for i, b in enumerate(['Fuite', 'Débouchage', 'Robinetterie', 'Chauffe-eau', 'Rénovation', 'Autre']))
    return head('{{meta_title}}', '{{meta_desc}}', 'home', '/', '{{{jsonld}}}') + LOADER + header(True) + f'''<main id="main">
  <div class="hero-wrap" id="contact">
    <div class="hero__logo logo-host desk" id="heroLogoDesk" aria-hidden="true"></div>
    <section class="hero" aria-labelledby="h1">
      <div class="hero__logo logo-host mob" id="heroLogo"></div>
      <p class="kicker">{{{{accueil_surtitre}}}}</p>
      <h1 id="h1">{{{{accueil_titre}}}}</h1>
      <p class="hero__lead">{{{{accueil_texte}}}}</p>
    </section>
    <section class="contact" aria-label="Contact direct">
      <p class="contact__label">Contact direct</p>
      <a class="contact__num" href="tel:{TEL}">{TEL_H}</a>
      <div class="contact__btns">
        <a class="btn btn--cream" href="tel:{TEL}">{icon('phone')}Appeler Olivier</a>
        <div class="contact__row">
          <a class="btn btn--ghost-cream" href="sms:{TEL}">{icon('sms')}SMS</a>
          <a class="btn btn--ghost-cream" href="#devis">{icon('devis')}Devis</a>
        </div>
      </div>
      <div class="contact__meta">
        <a class="contact__mail" href="mailto:{MAIL}">{MAIL}</a>
        <a class="vcard" href="/olivier-le-plombier.vcf" download>{icon('userplus')}Enregistrer dans mes contacts</a>
      </div>
    </section>
  </div>

  <section class="section duo" id="prestations" aria-labelledby="h-prest">
    <div>
      <div class="section__head"><p class="kicker">Prestations</p><h2 id="h-prest">{{{{prestations_titre}}}}</h2></div>
      <ul class="services">
{{{{{{services}}}}}}
      </ul>
    </div>
    <div class="infos">
      <div class="info">{icon('pin')}<div><strong>Zone d’intervention</strong><p>{ZONE}</p></div></div>
      <div class="info">{icon('clock')}<div><strong>Horaires</strong><p>{HORAIRES}</p></div></div>
      <div class="info">{icon('alert')}<div><strong>Urgence <em style="font-weight:400">(fuite, dégât des eaux)</em></strong><p>{{{{urgence_texte}}}}</p></div></div>
    </div>
  </section>

  <section class="tarifs" id="tarifs" aria-labelledby="h-tarifs">
    <div class="tarifs__head">
      <p class="kicker">— La carte —</p>
      <h2 id="h-tarifs">Tarifs</h2>
      <p class="tarifs__note">{{{{tarifs_note}}}}</p>
    </div>
    <div class="carte">
{{{{{{carte}}}}}}
    </div>
    <p class="pill-note">{{{{tarifs_pastille}}}}</p>
  </section>

  <section class="devis" id="devis" aria-labelledby="h-devis">
    <div class="devis__in">
      <div class="devis__intro">
        <p class="kicker">Formulaire</p>
        <h2 id="h-devis">{{{{devis_titre}}}}</h2>
        <p>{{{{devis_texte}}}}<span class="desk"> Pour une urgence, appelez directement.</span></p>
        <div class="devis__recap">
          <a href="tel:{TEL}">{icon('phone')}{TEL_H}</a>
          <a href="mailto:{MAIL}">{icon('mail')}{MAIL}</a>
          <span>{icon('clock')}{HORAIRES}</span>
        </div>
      </div>
      <div>
        <form class="form" id="form" action="/send.php" method="post" enctype="multipart/form-data" novalidate>
          <div class="row2">
            <div class="field" data-field="nom"><label for="f-nom">Nom</label><input id="f-nom" name="nom" autocomplete="name" placeholder="Votre nom" required maxlength="80"><p class="err">Indiquez votre nom.</p></div>
            <div class="field" data-field="telephone"><label for="f-tel">Téléphone</label><input id="f-tel" name="telephone" type="tel" inputmode="tel" autocomplete="tel" placeholder="06 00 00 00 00" required maxlength="20"><p class="err">Indiquez un numéro de téléphone valide.</p></div>
          </div>
          <div class="field"><label for="f-ville">Ville / code postal</label><input id="f-ville" name="ville" autocomplete="address-level2" placeholder="Ex. : 13007 Marseille" maxlength="80"></div>
          <fieldset><legend class="legend">Votre besoin</legend><div class="chips">{chips}</div></fieldset>
          <div class="field" data-field="message"><label for="f-msg">Message</label><textarea id="f-msg" name="message" placeholder="Décrivez le problème en quelques mots…" required maxlength="3000"></textarea><p class="err">Décrivez votre besoin en quelques mots.</p></div>
          <div class="row-end">
            <label class="upload">{icon('camera')}<span>Ajouter une photo (facultatif)</span><input type="file" name="photo" accept="image/jpeg,image/png,image/webp,image/heic,image/heif"></label>
            <div class="field" data-field="consentement" style="flex:1"><label class="consent"><input type="checkbox" name="consentement" value="1" required><span>J’accepte que mes données soient utilisées pour être recontacté·e. <a href="/confidentialite.html">En savoir plus</a></span></label><p class="err">Merci de cocher cette case.</p></div>
          </div>
          <div class="hp" aria-hidden="true"><label>Ne pas remplir <input name="website" tabindex="-1" autocomplete="off"></label></div>
          <input type="hidden" name="t" value="">
          <button class="btn btn--cream" type="submit">{icon('arrow')}<span>Envoyer ma demande</span></button>
          <div class="form__msg" id="formMsg" role="alert"></div>
        </form>
        <div class="sent" id="sent" role="status">
          <div class="sent__ico">{icon('check')}</div>
          <h3>Demande envoyée</h3>
          <p>Merci&nbsp;! Olivier vous rappelle rapidement. Pour une urgence, appelez le <a href="tel:{TEL}">{TEL_H}</a>.</p>
        </div>
      </div>
    </div>
  </section>

  <section class="section faq" id="faq" aria-labelledby="h-faq">
    <div class="section__head">
      <p class="kicker">FAQ</p><h2 id="h-faq">Questions fréquentes</h2>
      <div class="faq__aside"><p>{{{{faq_texte}}}}</p><a class="btn btn--red" href="tel:{TEL}">{icon('phone')}{TEL_H}</a></div>
    </div>
    <div class="faq__list">
{{{{{{faq}}}}}}
    </div>
  </section>
</main>
''' + FOOTER

def legal(page, file, kicker, title, intro):
    return head(f'{title} — Olivier le plombier', intro, page, '/' + file) + LOADER + header(False) + f'''<main id="main" class="legal">
  <div class="legal-top">
    <a class="back" href="/">← Retour à l’accueil</a>
    <p class="kicker">{kicker}</p>
    <h1>{title}</h1>
    <p>{intro}</p>
  </div>
  <div class="legal-body">
{{{{{{legal_body}}}}}}
  </div>
</main>
''' + FOOTER

def notfound():
    return head('Page introuvable — Olivier le plombier', 'Cette page n’existe pas.', 'error', '/404.html') + LOADER + header(False) + f'''<main id="main" class="notfound">
  <p class="kicker">Erreur 404</p>
  <h1>Cette page a pris la fuite.</h1>
  <p>Elle n’existe pas ou plus. Revenez à l’accueil, ou appelez directement Olivier.</p>
  <p style="display:flex;gap:12px;flex-wrap:wrap;justify-content:center"><a class="btn btn--red" href="/">Retour à l’accueil</a><a class="btn btn--cream" style="border-color:var(--red)" href="tel:{TEL}">{icon('phone')}{TEL_H}</a></p>
</main>
''' + FOOTER

pages = {
 'index.html': index(),
 'mentions-legales.html': legal('legal', 'mentions-legales.html', 'Informations légales', 'Mentions légales', 'Conformément à la loi n° 2004-575 du 21 juin 2004 pour la confiance dans l’économie numérique (LCEN).'),
 'confidentialite.html': legal('legal', 'confidentialite.html', 'Vos données', 'Confidentialité', 'Comment vos données sont utilisées quand vous contactez Olivier via ce site.'),
 '404.html': notfound(),
}
TPL = os.path.join(ROOT, '_app', 'tpl')
os.makedirs(TPL, exist_ok=True)
# Icônes réutilisées par PHP (prestations, FAQ)
json.dump(I, open(os.path.join(ROOT, '_app', 'icons.json'), 'w', encoding='utf-8'), ensure_ascii=False, indent=0)
for name, html in pages.items():
    open(os.path.join(TPL, name), 'w', encoding='utf-8').write(html)
    print('gabarit', name, len(html))
