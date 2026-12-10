# Olivier le plombier — site web

Site vitrine d'Olivier le plombier (Marseille), accessible par QR code.
Conçu et développé par Cété Studio. Hébergé chez OVH, domaine **www.olivierleplombier.fr**.

## Contenu du dépôt

| Fichier | Rôle |
|---|---|
| `index.html` | Page d'accueil : loader, logo animé, contact, prestations, tarifs, formulaire, FAQ |
| `mentions-legales.html`, `confidentialite.html`, `404.html` | Pages légales et page d'erreur |
| `send.php` | Traitement du formulaire : e-mail HTML + texte, photo en pièce jointe (via `mail()` d'OVH) |
| `assets/js/config.js` | **Verrou du site** (voir plus bas) |
| `assets/js/logo.js` | Logo animé validé (généré par `_src/build_logo.py`, ne pas éditer à la main) |
| `assets/js/main.js` | Loader, menu burger, formulaire |
| `assets/css/style.css` | Styles (mobile d'abord, desktop à partir de 1024 px) |
| `assets/fonts/` | Police Geist, hébergée sur le site (licence OFL) |
| `olivier-le-plombier.vcf` | Fiche contact du bouton « Enregistrer dans mes contacts » |
| `.htaccess`, `.ovhconfig`, `robots.txt` | Configuration du serveur OVH |
| `_src/` | Scripts de génération (non servis par le site) |

## Verrou « cadeau » (avant l'ouverture)

Tant que `LOCKED: true` (`assets/js/config.js`) et `PRIVE = True` (`_src/build_pages.py`), le site
affiche une page neutre, hors charte, « Ce nom de domaine a été réservé » : titre d'onglet, favicon
et aperçus de lien ne révèlent rien.
**Pour entrer : rester appuyé 6 secondes sur l'icône globe** (un fin cercle se remplit). Ensuite
l'écran « Joyeux Noël mon plombier Marseillais préféré. » (fond rouge, logo au bonnet) reste affiché, sans défilement possible, jusqu'à un toucher ou un clic, l'écran part vers le haut et découvre le loader beige, puis le site apparaît. Le déverrouillage dure le temps de l'onglet. Au clavier :
maintenir Espace ou Entrée sur l'icône.

> Ce verrou est visuel : le contenu reste dans le code source de la page. Il suffit pour garder
> la surprise, pas pour protéger des données confidentielles.

## Le jour de l'ouverture

> Branche `ouverture` : les étapes 1 à 4 sont faites (page leurre retirée, moteurs de recherche autorisés).
> L'écran « Joyeux Noël » est conservé : il s'affiche à la première visite, une fois par onglet, puis le loader se joue
> (`NOEL: true` dans `assets/js/config.js` et `ECRAN_NOEL = True` dans `_src/build_pages.py` ; passer les deux à faux pour le retirer).
> Reste l'étape 5 (destinataire du formulaire).

1. `assets/js/config.js` : passer `LOCKED` à `false`.
2. `_src/build_pages.py` : passer `PRIVE` à `False`, supprimer la ligne `<meta name="robots" content="noindex, nofollow">`, puis relancer `python3 _src/build_pages.py`.
3. `.htaccess` : supprimer la ligne `Header set X-Robots-Tag "noindex, nofollow"`.
4. `robots.txt` : remplacer par
   ```
   User-agent: *
   Allow: /
   ```
5. `send.php` : remplacer `MAIL_TO` par `olivierleplombier.contact@gmail.com`.
6. Compléter les mentions encore entre crochets (assurance décennale, médiateur, moyens de paiement) dans `_src/build_pages.py`, puis régénérer les pages.
7. Pousser sur `main` : OVH redéploie automatiquement.

## Modifier les textes

Les pages HTML sont générées à partir de `_src/build_pages.py` (header, menu, loader et footer
communs). Modifier les textes dans ce fichier, puis :

```bash
python3 _src/build_pages.py
```

## Déploiement

L'offre gratuite d'OVH ne propose pas le déploiement Git natif : chaque push sur `main` déclenche
la GitHub Action `.github/workflows/deploy.yml`, qui envoie le site en SFTP dans le dossier `www/`
de l'hébergement (`ftp.cluster129.hosting.ovh.net`, utilisateur `olividl`).

**Prérequis (une seule fois)** : dans GitHub → *Settings → Secrets and variables → Actions*, créer le
secret `OVH_SFTP_PASSWORD` avec le mot de passe FTP de l'hébergement (modifiable dans l'espace
client OVH → Hébergements → olivierleplombier.fr → FTP - SSH).

Les e-mails du formulaire partent de `no-reply@olivierleplombier.fr`.

## Tester en local

```bash
php -S 127.0.0.1:8080
```

## Cache des navigateurs

Les fichiers CSS, JS et images sont appelés avec un numéro de version (`?v=…`, empreinte du
contenu) calculé par `_src/build_pages.py`. Après toute modification d'un de ces fichiers,
relancer le script pour que les visiteurs reçoivent la nouvelle version.
