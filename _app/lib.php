<?php
/**
 * Olivier le plombier — socle commun : stockage, contenu modifiable, validation.
 * Ce dossier (_app) n'est jamais servi directement (voir .htaccess) : il est seulement inclus par PHP.
 */
declare(strict_types=1);

const OLP_SITE_URL  = 'https://www.olivierleplombier.fr';
const OLP_MAIL_FROM = 'no-reply@olivierleplombier.fr';
const OLP_FROM_NAME = 'Site Olivier le plombier';
const OLP_JOURS     = ['lun' => 'lundi', 'mar' => 'mardi', 'mer' => 'mercredi', 'jeu' => 'jeudi', 'ven' => 'vendredi', 'sam' => 'samedi', 'dim' => 'dimanche'];
const OLP_JOURS_EN  = ['lun' => 'Monday', 'mar' => 'Tuesday', 'mer' => 'Wednesday', 'jeu' => 'Thursday', 'ven' => 'Friday', 'sam' => 'Saturday', 'dim' => 'Sunday'];
const OLP_ICONES    = ['drop' => 'Goutte', 'flame' => 'Flamme', 'home' => 'Maison', 'check' => 'Coche', 'alert' => 'Urgence', 'clock' => 'Horloge', 'pin' => 'Repère'];

mb_internal_encoding('UTF-8');
date_default_timezone_set('Europe/Paris');

/** Serveur de test local (php -S) : jamais vrai sur l'hébergement. */
function olp_dev(): bool { return PHP_SAPI === 'cli-server'; }

function olp_site_url(): string {
    if (olp_dev()) return 'http://' . preg_replace('/[^A-Za-z0-9.:\-]/', '', (string)($_SERVER['HTTP_HOST'] ?? 'localhost'));
    return OLP_SITE_URL;
}

/* ---------- Stockage : fichiers JSON hors du dossier public ---------- */

/**
 * Dossier des données (contenu, comptes, historique).
 * De préférence à côté du dossier public (jamais accessible par le web, jamais touché par le déploiement) ;
 * à défaut dans _data/, interdit d'accès par .htaccess et exclu du déploiement.
 */
function olp_data_dir(): string {
    static $dir = null;
    if ($dir !== null) return $dir;
    $root = dirname(__DIR__);
    $env  = olp_dev() ? (string)getenv('OLP_DATA') : '';
    $candidates = $env !== '' ? [$env] : [dirname($root) . '/olp-data', $root . '/_data'];
    foreach ($candidates as $c) {
        if (!is_dir($c)) @mkdir($c, 0700, true);
        if (is_dir($c) && is_writable($c)) {
            if (!is_file($c . '/.htaccess')) @file_put_contents($c . '/.htaccess', "Require all denied\n");
            if (!is_file($c . '/index.html')) @file_put_contents($c . '/index.html', '');
            return $dir = $c;
        }
    }
    throw new RuntimeException('Dossier de données indisponible.');
}

function olp_read(string $name): ?array {
    $f = olp_data_dir() . '/' . $name . '.json';
    if (!is_file($f)) return null;
    $raw = @file_get_contents($f);
    $data = is_string($raw) ? json_decode($raw, true) : null;
    return is_array($data) ? $data : null;
}

/** Écriture atomique : fichier temporaire puis renommage. */
function olp_write(string $name, array $data): void {
    $f   = olp_data_dir() . '/' . $name . '.json';
    $tmp = $f . '.' . bin2hex(random_bytes(6)) . '.tmp';
    $json = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
    if ($json === false || file_put_contents($tmp, $json, LOCK_EX) === false) throw new RuntimeException('Écriture impossible.');
    @chmod($tmp, 0600);
    if (!rename($tmp, $f)) { @unlink($tmp); throw new RuntimeException('Écriture impossible.'); }
}

/** Lecture + modification + écriture sous verrou (évite les écritures concurrentes). */
function olp_update(string $name, callable $fn) {
    $lock = fopen(olp_data_dir() . '/' . $name . '.lock', 'c');
    if ($lock === false) throw new RuntimeException('Verrou impossible.');
    try {
        flock($lock, LOCK_EX);
        $data = olp_read($name) ?? [];
        $result = $fn($data);
        olp_write($name, $data);
        return $result;
    } finally {
        flock($lock, LOCK_UN);
        fclose($lock);
    }
}

function olp_log(string $line): void {
    try {
        $line = preg_replace('/[\r\n]+/', ' ', $line) ?? '';
        $f = olp_data_dir() . '/journal.log';
        // Le journal ne grossit pas indéfiniment : au-delà de 512 Ko, seule la fin est gardée
        if (is_file($f) && filesize($f) > 524288) @file_put_contents($f, substr((string)file_get_contents($f), -262144), LOCK_EX);
        @file_put_contents(olp_data_dir() . '/journal.log', date('Y-m-d H:i:s') . ' ' . $line . "\n", FILE_APPEND | LOCK_EX);
    } catch (Throwable $e) { /* le journal ne doit jamais bloquer */ }
}

/* ---------- Nettoyage des saisies ---------- */

/** Texte sur une ligne : sans caractères de contrôle, espaces normalisés, longueur bornée. */
function olp_txt($v, int $max): string {
    if (!is_string($v) && !is_numeric($v)) return '';
    $s = (string)$v;
    if (!mb_check_encoding($s, 'UTF-8')) return '';
    $s = preg_replace('/[\x00-\x1F\x7F\x{2028}\x{2029}\x{00A0}\x{202F}]+/u', ' ', $s) ?? '';
    $s = trim(preg_replace('/ {2,}/', ' ', $s) ?? '');
    return mb_substr($s, 0, $max);
}

/** Numéro français : renvoie [affiché « 06 23 47 67 08 », international « +33623476708 »] ou null. */
function olp_tel(string $s): ?array {
    $d = preg_replace('/[\s.\-()]/', '', $s) ?? '';
    if (!preg_match('/^(?:\+33|0033|0)([1-9]\d{8})$/', $d, $m)) return null;
    $nat = '0' . $m[1];
    return [implode(' ', str_split($nat, 2)), '+33' . $m[1]];
}

function olp_heure(string $s): ?string {
    return preg_match('/^([01]\d|2[0-3]):([0-5]\d)$/', $s) ? $s : null;
}

/** « Du lundi au samedi, 8 h à 19 h » à partir des jours cochés et des heures. */
function olp_horaires_texte(array $jours, string $ouv, string $fer): string {
    $keys = array_keys(OLP_JOURS);
    $idx = [];
    foreach ($keys as $i => $k) if (in_array($k, $jours, true)) $idx[] = $i;
    if (!$idx) return 'Sur rendez-vous';
    $nom = fn(int $i): string => OLP_JOURS[$keys[$i]];
    $n = count($idx);
    $contigu = ($idx[$n - 1] - $idx[0]) === $n - 1;
    if ($n === 7)                 $j = 'Tous les jours';
    elseif ($n === 1)             $j = 'Le ' . $nom($idx[0]);
    elseif ($contigu && $n >= 3)  $j = 'Du ' . $nom($idx[0]) . ' au ' . $nom($idx[$n - 1]);
    else {
        $noms = array_map($nom, $idx);
        $last = array_pop($noms);
        $j = ucfirst(implode(', ', $noms) . ' et ' . $last);
    }
    $h = function (string $t): string {
        [$hh, $mm] = array_map('intval', explode(':', $t));
        return $hh . ' h' . ($mm ? ' ' . str_pad((string)$mm, 2, '0', STR_PAD_LEFT) : '');
    };
    return $j . ', ' . $h($ouv) . ' à ' . $h($fer);
}

/* ---------- Contenu du site ---------- */

function olp_defaults(): array {
    static $d = null;
    if ($d === null) $d = json_decode((string)file_get_contents(__DIR__ . '/content.default.json'), true);
    return $d;
}

/**
 * Valide et nettoie un contenu (saisi dans /admin ou relu depuis le disque).
 * Ne garde que les champs connus ; les erreurs bloquantes sont ajoutées à $err (clé = champ).
 */
function olp_validate(array $in, array &$err): array {
    $sec = fn(string $k): array => is_array($in[$k] ?? null) ? $in[$k] : [];
    $req = function (string $key, string $label, string $val) use (&$err): string {
        if ($val === '') $err[$key] = $label . ' : ce champ est obligatoire.';
        return $val;
    };
    $out = [];

    // Coordonnées
    $c = $sec('contact');
    $telRaw = olp_txt($c['telephone'] ?? '', 30);
    $tel = olp_tel($telRaw);
    if (!$tel) $err['contact.telephone'] = 'Téléphone : indiquez un numéro français valide, par exemple 06 23 47 67 08.';
    $mail = olp_txt($c['email'] ?? '', 120);
    if (!filter_var($mail, FILTER_VALIDATE_EMAIL)) $err['contact.email'] = 'E-mail : l’adresse semble incorrecte.';
    $jours = array_values(array_intersect(array_keys(OLP_JOURS), is_array($c['jours'] ?? null) ? array_map('strval', array_filter($c['jours'], 'is_scalar')) : []));
    $ouv = olp_heure(olp_txt($c['ouverture'] ?? '', 5));
    $fer = olp_heure(olp_txt($c['fermeture'] ?? '', 5));
    if (!$ouv || !$fer) $err['contact.ouverture'] = 'Horaires : indiquez les heures d’ouverture et de fermeture.';
    elseif ($fer <= $ouv) $err['contact.ouverture'] = 'Horaires : la fermeture doit être après l’ouverture.';
    $out['contact'] = [
        'telephone' => $tel ? $tel[0] : $telRaw,
        'email'     => $mail,
        'zone'      => $req('contact.zone', 'Zone d’intervention', olp_txt($c['zone'] ?? '', 80)),
        'jours'     => $jours,
        'ouverture' => $ouv ?? '08:00',
        'fermeture' => $fer ?? '19:00',
        'urgence'   => olp_txt($c['urgence'] ?? '', 160),
    ];

    // Accueil
    $a = $sec('accueil');
    $out['accueil'] = [
        'surtitre' => olp_txt($a['surtitre'] ?? '', 80),
        'titre'    => $req('accueil.titre', 'Titre de l’accueil', olp_txt($a['titre'] ?? '', 140)),
        'texte'    => olp_txt($a['texte'] ?? '', 300),
    ];

    // Prestations
    $p = $sec('prestations');
    $liste = [];
    foreach (array_slice(is_array($p['liste'] ?? null) ? array_values($p['liste']) : [], 0, 8) as $it) {
        if (!is_array($it)) continue;
        $t = olp_txt($it['texte'] ?? '', 90);
        if ($t === '') continue;
        $ic = olp_txt($it['icone'] ?? '', 12);
        $liste[] = ['icone' => isset(OLP_ICONES[$ic]) ? $ic : 'check', 'texte' => $t];
    }
    if (!$liste) $err['prestations.liste'] = 'Prestations : gardez au moins une prestation.';
    $out['prestations'] = ['titre' => $req('prestations.titre', 'Titre des prestations', olp_txt($p['titre'] ?? '', 80)), 'liste' => $liste];

    // Tarifs
    $t = $sec('tarifs');
    $groupes = [];
    foreach (array_slice(is_array($t['groupes'] ?? null) ? array_values($t['groupes']) : [], 0, 8) as $g) {
        if (!is_array($g)) continue;
        $lignes = [];
        foreach (array_slice(is_array($g['lignes'] ?? null) ? array_values($g['lignes']) : [], 0, 12) as $l) {
            if (!is_array($l)) continue;
            $nom = olp_txt($l['nom'] ?? '', 60);
            $prix = olp_txt($l['prix'] ?? '', 30);
            if ($nom === '' && $prix === '') continue;
            if ($nom === '' || $prix === '') $err['tarifs.groupes'] = 'Tarifs : chaque ligne doit avoir un intitulé et un prix.';
            $lignes[] = ['nom' => $nom, 'prix' => $prix];
        }
        $titre = olp_txt($g['titre'] ?? '', 60);
        if ($titre === '' && !$lignes) continue;
        if ($titre === '') $err['tarifs.groupes'] = 'Tarifs : chaque catégorie doit avoir un titre.';
        $groupes[] = ['titre' => $titre, 'lignes' => $lignes];
    }
    $out['tarifs'] = ['note' => olp_txt($t['note'] ?? '', 220), 'pastille' => olp_txt($t['pastille'] ?? '', 120), 'groupes' => $groupes];

    // Formulaire de devis
    $d = $sec('devis');
    $dest = olp_txt($d['destinataire'] ?? '', 120);
    if (!filter_var($dest, FILTER_VALIDATE_EMAIL)) $err['devis.destinataire'] = 'Adresse de réception des demandes : l’adresse semble incorrecte.';
    $out['devis'] = [
        'titre'        => $req('devis.titre', 'Titre du formulaire', olp_txt($d['titre'] ?? '', 90)),
        'texte'        => olp_txt($d['texte'] ?? '', 220),
        'destinataire' => $dest,
    ];

    // FAQ
    $f = $sec('faq');
    $qs = [];
    foreach (array_slice(is_array($f['questions'] ?? null) ? array_values($f['questions']) : [], 0, 20) as $q) {
        if (!is_array($q)) continue;
        $qq = olp_txt($q['q'] ?? '', 140);
        $rr = olp_txt($q['r'] ?? '', 700);
        if ($qq === '' && $rr === '') continue;
        if ($qq === '' || $rr === '') $err['faq.questions'] = 'FAQ : chaque question doit avoir une réponse.';
        $qs[] = ['q' => $qq, 'r' => $rr];
    }
    $out['faq'] = ['texte' => olp_txt($f['texte'] ?? '', 160), 'questions' => $qs];

    // Référencement
    $s = $sec('seo');
    $out['seo'] = [
        'titre'       => $req('seo.titre', 'Titre dans Google', olp_txt($s['titre'] ?? '', 90)),
        'description' => $req('seo.description', 'Description dans Google', olp_txt($s['description'] ?? '', 220)),
    ];

    // Société (mentions légales)
    $so = $sec('societe');
    $out['societe'] = [
        'raison_sociale'    => $req('societe.raison_sociale', 'Raison sociale', olp_txt($so['raison_sociale'] ?? '', 80)),
        'forme'             => olp_txt($so['forme'] ?? '', 120),
        'adresse'           => $req('societe.adresse', 'Adresse', olp_txt($so['adresse'] ?? '', 120)),
        'code_postal'       => $req('societe.code_postal', 'Code postal', olp_txt($so['code_postal'] ?? '', 10)),
        'ville'             => $req('societe.ville', 'Ville', olp_txt($so['ville'] ?? '', 60)),
        'rcs'               => olp_txt($so['rcs'] ?? '', 60),
        'siret'             => $req('societe.siret', 'SIRET', olp_txt($so['siret'] ?? '', 20)),
        'naf'               => olp_txt($so['naf'] ?? '', 100),
        'tva'               => olp_txt($so['tva'] ?? '', 20),
        'gerant'            => $req('societe.gerant', 'Gérant', olp_txt($so['gerant'] ?? '', 80)),
        'assureur'          => olp_txt($so['assureur'] ?? '', 120),
        'assurance_contrat' => olp_txt($so['assurance_contrat'] ?? '', 60),
        'assurance_zone'    => olp_txt($so['assurance_zone'] ?? '', 120),
        'mediateur'         => olp_txt($so['mediateur'] ?? '', 300),
    ];
    return $out;
}

/** Contenu en ligne : la dernière version enregistrée, complétée par les valeurs par défaut. */
function olp_content(): array {
    static $c = null;
    if ($c !== null) return $c;
    $def = olp_defaults();
    try { $saved = olp_read('content'); } catch (Throwable $e) { $saved = null; }
    if (!$saved) return $c = $def;
    $merged = $def;
    foreach ($def as $section => $fields) {
        if (!is_array($saved[$section] ?? null)) continue;
        foreach ($fields as $k => $v) {
            if (array_key_exists($k, $saved[$section])) $merged[$section][$k] = $saved[$section][$k];
        }
    }
    $err = [];
    $clean = olp_validate($merged, $err);
    // Un contenu enregistré devenu invalide (fichier modifié à la main, par exemple) ne doit pas casser le site
    return $c = $err ? $def : $clean;
}

/** Enregistre un contenu validé et garde l'ancienne version dans l'historique (30 dernières). */
function olp_save_content(array $content, string $who): void {
    $dir = olp_data_dir();
    $hist = $dir . '/historique';
    if (!is_dir($hist)) @mkdir($hist, 0700, true);
    $current = is_file($dir . '/content.json') ? $dir . '/content.json' : null;
    $previous = $current ? (string)file_get_contents($current) : json_encode(olp_defaults(), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
    $who = preg_replace('/[^a-z0-9]/', '', strtolower($who)) ?: 'x';
    @file_put_contents($hist . '/' . date('Ymd-His') . '-' . bin2hex(random_bytes(2)) . '-' . $who . '.json', $previous, LOCK_EX);
    $files = glob($hist . '/*.json') ?: [];
    sort($files);
    foreach (array_slice($files, 0, max(0, count($files) - 30)) as $old) @unlink($old);
    olp_update('content', function (array &$data) use ($content) { $data = $content; });
}

/** Versions précédentes, de la plus récente à la plus ancienne : [fichier, date, auteur]. */
function olp_history(int $max = 8): array {
    try { $files = glob(olp_data_dir() . '/historique/*.json') ?: []; } catch (Throwable $e) { return []; }
    rsort($files);
    $out = [];
    foreach (array_slice($files, 0, $max) as $f) {
        $b = basename($f, '.json');
        if (!preg_match('/^(\d{8})-(\d{6})-[0-9a-f]{4}-([a-z0-9]+)$/', $b, $m)) continue;
        $dt = DateTime::createFromFormat('Ymd His', $m[1] . ' ' . $m[2]);
        $out[] = ['id' => $b, 'date' => $dt ? $dt->format('d/m/Y à H\hi') : $b, 'par' => $m[3]];
    }
    return $out;
}
