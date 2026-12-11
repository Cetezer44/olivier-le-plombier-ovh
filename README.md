# Olivier le plombier — site web

Site vitrine d'Olivier le plombier (Marseille), accessible par QR code.
Conçu et développé par Cété Studio. Hébergé chez OVH, domaine **www.olivierleplombier.fr**.

## Contenu du dépôt

| Fichier | Rôle |
|---|---|
| `index.php`, `page.php`, `404.php` | Pages du site, rendues par PHP à partir des gabarits et du contenu (voir plus bas) |
| `login/`, `admin/`, `_app/` | Espace admin du client (voir plus bas) |
| `send.php` | Traitement du formulaire : e-mail HTML + texte, photo en pièce jointe (via `mail()` d'OVH) |
| `assets/js/config.js` | **Verrou du site** (voir plus bas) |
| `assets/js/logo.js` | Logo animé validé (généré par `_src/build_logo.py`, ne pas éditer à la main) |
| `assets/js/main.js` | Loader, menu burger, formulaire |
| `assets/css/style.css` | Styles (mobile d'abord, desktop à partir de 1024 px) |
| `assets/fonts/` | Police Geist, hébergée sur le site (licence OFL) |
| `vcf.php` | Fiche contact du bouton « Enregistrer dans mes contacts », à jour avec les coordonnées |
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

> Site ouvert le 10 décembre 2026, écran « Joyeux Noël » retiré le 11 décembre (`NOEL: false` dans `assets/js/config.js`,
> `ECRAN_NOEL = False` dans `_src/build_pages.py`). Les étapes 1 à 5 ci-dessous sont faites.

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

## Espace admin : `/login` et `/admin`

Le client modifie lui-même le contenu du site dans **/admin** (coordonnées, horaires, accueil, prestations,
tarifs, formulaire de devis, FAQ, titre et description Google, mentions légales). L'enregistrement met le site
à jour tout de suite ; les 30 versions précédentes restent restaurables (rubrique « Historique »).

**Comptes** : listés dans `_app/accounts.php` (identifiant, prénom, adresse e-mail), sans mot de passe.
Chacun choisit le sien : sur **/login**, « Première connexion ou mot de passe oublié » envoie à l'adresse du
compte un lien valable 1 heure, à usage unique.

**Sécurité**
- Mots de passe hachés (Argon2id, à défaut bcrypt), 12 caractères minimum. Seule l'empreinte des liens est stockée.
- Session : cookie `__Host-`, `Secure`, `HttpOnly`, `SameSite=Lax` ; fermeture après 1 h sans activité, 12 h au plus ;
  changer de mot de passe déconnecte les autres appareils.
- Jeton anti-CSRF sur tous les formulaires ; tentatives limitées (5 échecs par compte et par IP → 15 min d'attente,
  20 par IP, 30 par heure et par compte ; 3 liens par heure et par compte).
- Tout texte saisi est validé côté serveur et échappé à l'affichage : aucun HTML saisi n'est interprété.
- Pages privées : `Content-Security-Policy` stricte, jamais en cache, jamais indexées (`robots.txt` + en-tête).
- Journal des connexions et des enregistrements : `journal.log` dans le dossier de données.

**Données** (contenu, comptes, historique, journal) : fichiers JSON dans `olp-data/`, à côté du dossier `www/`
de l'hébergement, donc hors du web et hors du déploiement. Si ce dossier n'est pas accessible en écriture, repli
sur `www/_data/` (interdit par `.htaccess`, exclu du déploiement). Rien de tout cela n'est dans le dépôt.

## Comment les pages sont produites

| Fichier | Rôle |
|---|---|
| `_src/build_pages.py` | Structure des pages → gabarits `_app/tpl/*.html` et `_app/icons.json` |
| `_app/content.default.json` | Contenu par défaut (utilisé tant que rien n'a été enregistré dans /admin) |
| `_app/lib.php` | Stockage, validation du contenu, historique |
| `_app/render.php` | Rendu des pages : gabarit + contenu |
| `_app/auth.php`, `_app/view.php` | Connexion, sessions, formulaires des pages privées |
| `index.php`, `page.php`, `404.php`, `vcf.php` | Accueil, pages légales, erreur 404, fiche contact |
| `login/index.php`, `admin/index.php` | Connexion et espace admin |

Les adresses publiques ne changent pas (`/`, `/mentions-legales.html`, `/confidentialite.html`,
`/olivier-le-plombier.vcf`) : `.htaccess` les dirige vers PHP.

- Changer un **texte** : dans /admin (ou `_app/content.default.json` pour la valeur par défaut).
- Changer la **structure** d'une page : `_src/build_pages.py`, puis `python3 _src/build_pages.py`.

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
