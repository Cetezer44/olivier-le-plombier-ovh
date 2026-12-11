<?php
/**
 * Olivier le plombier — connexion à l'espace admin.
 * Sessions, jetons anti-CSRF, limitation des tentatives, mots de passe hachés, liens à usage unique.
 */
declare(strict_types=1);

require_once __DIR__ . '/lib.php';

const OLP_SESSION_IDLE = 3600;        // déconnexion après 1 h sans activité
const OLP_SESSION_MAX  = 43200;       // et dans tous les cas après 12 h
const OLP_TOKEN_TTL    = 3600;        // lien de mot de passe valable 1 h
const OLP_PWD_MIN      = 12;

function olp_accounts(): array {
    static $a = null;
    return $a ??= require __DIR__ . '/accounts.php';
}

/** En-têtes des pages privées : jamais en cache, jamais indexées, aucun script ni style externe. */
function olp_private_headers(): void {
    header('Content-Type: text/html; charset=utf-8');
    header('Cache-Control: no-store, max-age=0');
    header('Pragma: no-cache');
    header('X-Robots-Tag: noindex, nofollow, noarchive');
    header('Referrer-Policy: no-referrer');
    header('X-Frame-Options: DENY');
    header('X-Content-Type-Options: nosniff');
    header("Content-Security-Policy: default-src 'none'; script-src 'self'; style-src 'self'; img-src 'self' data:; font-src 'self'; connect-src 'self'; form-action 'self'; base-uri 'none'; frame-ancestors 'none'");
    if (!olp_dev()) header('Strict-Transport-Security: max-age=31536000');
}

function olp_session(): void {
    if (session_status() === PHP_SESSION_ACTIVE) return;
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.use_trans_sid', '0');
    ini_set('session.gc_maxlifetime', (string)OLP_SESSION_MAX);
    // Préfixe __Host- : le navigateur n'accepte ce cookie qu'en HTTPS, pour ce domaine exact
    session_name(olp_dev() ? 'olp_admin' : '__Host-olp_admin');
    session_set_cookie_params(['lifetime' => 0, 'path' => '/', 'secure' => !olp_dev(), 'httponly' => true, 'samesite' => 'Lax']);
    session_start();
}

function olp_csrf(): string {
    olp_session();
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}

function olp_csrf_field(): string {
    return '<input type="hidden" name="csrf" value="' . htmlspecialchars(olp_csrf(), ENT_QUOTES) . '">';
}

/** À appeler avant tout traitement d'un formulaire : arrête la requête si le jeton est absent ou faux. */
function olp_csrf_check(): void {
    olp_session();
    $sent = $_POST['csrf'] ?? '';
    if (!is_string($sent) || empty($_SESSION['csrf']) || !hash_equals($_SESSION['csrf'], $sent)) {
        http_response_code(400);
        olp_private_headers();
        exit('Session expirée. Revenez en arrière, rechargez la page et recommencez.');
    }
}

function olp_ip(): string { return (string)($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0'); }

/* ---------- Limitation des tentatives ---------- */

/** Secondes de blocage restantes pour cette clé (0 = pas bloqué). */
function olp_throttle_wait(string $key): int {
    $t = olp_read('throttle') ?? [];
    $k = hash('sha256', $key);
    return max(0, (int)($t[$k]['until'] ?? 0) - time());
}

/** Compte un essai ; au-delà de $max essais en $window secondes, bloque pendant $lock secondes. */
function olp_throttle_hit(string $key, int $max, int $window, int $lock): void {
    olp_update('throttle', function (array &$t) use ($key, $max, $window, $lock) {
        $now = time();
        foreach ($t as $k => $e) {
            if (($e['until'] ?? 0) < $now && ($e['first'] ?? 0) + 86400 < $now) unset($t[$k]);
        }
        $k = hash('sha256', $key);
        $e = $t[$k] ?? ['n' => 0, 'first' => $now, 'until' => 0];
        if ($e['first'] + $window < $now) $e = ['n' => 0, 'first' => $now, 'until' => 0];
        $e['n']++;
        if ($e['n'] >= $max) { $e['until'] = $now + $lock; $e['n'] = 0; $e['first'] = $now; }
        $t[$k] = $e;
    });
}

function olp_throttle_clear(string $key): void {
    olp_update('throttle', function (array &$t) use ($key) { unset($t[hash('sha256', $key)]); });
}

/* ---------- Comptes et mots de passe ---------- */

function olp_account_by_email(string $email): ?string {
    $email = mb_strtolower(trim($email));
    if ($email === '') return null;
    foreach (olp_accounts() as $id => $a) {
        if (hash_equals(mb_strtolower($a['email']), $email)) return (string)$id;
    }
    return null;
}

function olp_pwd_algo() { return defined('PASSWORD_ARGON2ID') ? PASSWORD_ARGON2ID : PASSWORD_BCRYPT; }

/** Renvoie un message d'erreur si le mot de passe ne convient pas, sinon null. */
function olp_pwd_problem(string $pwd, string $id): ?string {
    if (mb_strlen($pwd) < OLP_PWD_MIN) return 'Le mot de passe doit faire au moins ' . OLP_PWD_MIN . ' caractères.';
    if (strlen($pwd) > (olp_pwd_algo() === PASSWORD_BCRYPT ? 72 : 400)) return 'Ce mot de passe est trop long.';
    if (count(array_unique(mb_str_split($pwd))) < 5) return 'Ce mot de passe est trop simple.';
    $low = mb_strtolower($pwd);
    $acc = olp_accounts()[$id] ?? null;
    $bad = ['motdepasse', 'password', 'azertyuiop', 'qwertyuiop', '123456789', 'olivierleplombier', 'plombier'];
    if ($acc) { $bad[] = mb_strtolower($acc['email']); $bad[] = mb_strtolower(strstr($acc['email'], '@', true) ?: $acc['email']); }
    foreach ($bad as $b) {
        if ($low === $b || (mb_strlen($b) >= 8 && str_contains($low, $b) && mb_strlen($low) - mb_strlen($b) < 5)) return 'Ce mot de passe est trop facile à deviner.';
    }
    return null;
}

/** Empreinte courte du mot de passe actuel : changer de mot de passe déconnecte toutes les sessions ouvertes. */
function olp_pwd_version(string $hash): string { return substr(hash('sha256', $hash), 0, 20); }

function olp_set_password(string $id, string $pwd): void {
    $hash = password_hash($pwd, olp_pwd_algo());
    olp_update('users', function (array &$u) use ($id, $hash) {
        $u[$id]['hash'] = $hash;
        $u[$id]['changed'] = time();
        unset($u[$id]['reset']);                                  // le lien utilisé ne peut plus servir
    });
    olp_log('mot de passe défini : ' . $id . ' (' . olp_ip() . ')');
}

/**
 * Vérifie e-mail + mot de passe. Même durée et même réponse que le compte existe ou non.
 * Renvoie l'identifiant du compte, ou null.
 */
function olp_check_login(string $email, string $pwd): ?string {
    static $dummy = null;
    $id = olp_account_by_email($email);
    $users = olp_read('users') ?? [];
    $hash = $id !== null ? ($users[$id]['hash'] ?? null) : null;
    if (!is_string($hash) || $hash === '') {
        $dummy ??= password_hash('compte-inexistant-' . bin2hex(random_bytes(8)), olp_pwd_algo());
        password_verify($pwd, $dummy);
        return null;
    }
    if (!password_verify($pwd, $hash)) return null;
    if (password_needs_rehash($hash, olp_pwd_algo())) {
        $new = password_hash($pwd, olp_pwd_algo());
        olp_update('users', function (array &$u) use ($id, $new) { $u[$id]['hash'] = $new; });
    }
    return $id;
}

function olp_login(string $id): void {
    olp_session();
    session_regenerate_id(true);
    $users = olp_read('users') ?? [];
    $_SESSION = ['uid' => $id, 'start' => time(), 'seen' => time(), 'pv' => olp_pwd_version((string)($users[$id]['hash'] ?? '')), 'csrf' => bin2hex(random_bytes(32))];
    olp_update('users', function (array &$u) use ($id) { $u[$id]['last_login'] = time(); });
    olp_log('connexion : ' . $id . ' (' . olp_ip() . ')');
}

function olp_logout(): void {
    olp_session();
    $_SESSION = [];
    $p = session_get_cookie_params();
    setcookie(session_name(), '', ['expires' => time() - 86400, 'path' => $p['path'], 'secure' => $p['secure'], 'httponly' => true, 'samesite' => 'Lax']);
    session_destroy();
}

/** Identifiant du compte connecté, ou null (session absente, expirée, ou mot de passe changé depuis). */
function olp_user(): ?string {
    olp_session();
    $id = $_SESSION['uid'] ?? null;
    if (!is_string($id) || !isset(olp_accounts()[$id])) return null;
    $now = time();
    $users = olp_read('users') ?? [];
    $hash = (string)($users[$id]['hash'] ?? '');
    $ok = $hash !== ''
        && hash_equals(olp_pwd_version($hash), (string)($_SESSION['pv'] ?? ''))
        && $now - (int)($_SESSION['seen'] ?? 0) <= OLP_SESSION_IDLE
        && $now - (int)($_SESSION['start'] ?? 0) <= OLP_SESSION_MAX;
    if (!$ok) { olp_logout(); return null; }
    $_SESSION['seen'] = $now;
    return $id;
}

/* ---------- Liens à usage unique (première connexion, mot de passe oublié) ---------- */

/** Crée un lien pour ce compte et l'envoie à son adresse. Au plus 3 liens par heure et par compte. */
function olp_send_reset(string $id): void {
    $acc = olp_accounts()[$id];
    $token = bin2hex(random_bytes(32));
    $allowed = olp_update('users', function (array &$u) use ($id, $token) {
        $now = time();
        $sent = array_values(array_filter($u[$id]['reset_sent'] ?? [], fn($t) => $t > $now - 3600));
        if (count($sent) >= 3) return false;
        $sent[] = $now;
        $u[$id]['reset_sent'] = $sent;
        // Seule l'empreinte du jeton est stockée : lire le fichier ne permet pas de fabriquer le lien
        $u[$id]['reset'] = ['h' => hash('sha256', $token), 'exp' => $now + OLP_TOKEN_TTL];
        return true;
    });
    if (!$allowed) { olp_log('lien refusé (trop de demandes) : ' . $id); return; }
    $link = olp_site_url() . '/login/?jeton=' . $token;
    $text = "Bonjour " . $acc['nom'] . ",\n\n"
          . "Voici le lien pour choisir votre mot de passe de l'espace admin du site Olivier le plombier :\n\n"
          . $link . "\n\n"
          . "Ce lien est valable 1 heure et ne fonctionne qu'une seule fois.\n"
          . "Si vous n'êtes pas à l'origine de cette demande, ignorez ce message : rien ne change.\n\n"
          . "— Le site Olivier le plombier";
    olp_mail($acc['email'], 'Votre accès à l’espace admin', $text);
    olp_log('lien envoyé : ' . $id . ' (' . olp_ip() . ')');
}

/** Compte correspondant à un jeton valide et non expiré, sinon null. */
function olp_account_by_token(string $token): ?string {
    if (!preg_match('/^[0-9a-f]{64}$/', $token)) return null;
    $h = hash('sha256', $token);
    foreach (olp_read('users') ?? [] as $id => $u) {
        $r = $u['reset'] ?? null;
        if (is_array($r) && is_string($r['h'] ?? null) && hash_equals($r['h'], $h) && (int)($r['exp'] ?? 0) >= time() && isset(olp_accounts()[$id])) return (string)$id;
    }
    return null;
}

function olp_mail(string $to, string $subject, string $text): bool {
    if (olp_dev()) {
        $log = (string)getenv('OLP_MAIL_LOG');
        if ($log !== '') file_put_contents($log, "TO: $to\nSUBJECT: $subject\n\n$text\n-----\n", FILE_APPEND);
        return true;
    }
    $headers = 'From: =?UTF-8?B?' . base64_encode(OLP_FROM_NAME) . '?= <' . OLP_MAIL_FROM . ">\r\n"
             . "MIME-Version: 1.0\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n"
             . "Auto-Submitted: auto-generated";
    $ok = @mail($to, '=?UTF-8?B?' . base64_encode($subject) . '?=', chunk_split(base64_encode($text)), $headers, '-f' . OLP_MAIL_FROM);
    if (!$ok) error_log('[olp] échec mail() (admin)');
    return $ok;
}
