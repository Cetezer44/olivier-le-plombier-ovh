<?php
/** Olivier le plombier — gabarit et champs de formulaire des pages privées (/login, /admin). */
declare(strict_types=1);

require_once __DIR__ . '/auth.php';

function h(?string $s): string { return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML5, 'UTF-8'); }

function olp_asset(string $path): string {
    $f = dirname(__DIR__) . $path;
    return h($path . '?v=' . (is_file($f) ? substr(md5((string)filemtime($f) . filesize($f)), 0, 8) : '0'));
}

function olp_redirect(string $path): void {
    header('Location: ' . $path, true, 303);
    exit;
}

function olp_flash(?string $msg = null): ?string {
    olp_session();
    if ($msg !== null) { $_SESSION['flash'] = $msg; return null; }
    $m = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return is_string($m) ? $m : null;
}

function olp_layout(string $title, string $body, string $bodyClass = ''): void {
    olp_private_headers();
    echo '<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="robots" content="noindex, nofollow">
<meta name="theme-color" content="#FAE8D7">
<title>' . h($title) . ' — Olivier le plombier</title>
<link rel="icon" href="/favicon.svg" type="image/svg+xml">
<link rel="preload" href="/assets/fonts/Geist-Variable.woff2" as="font" type="font/woff2" crossorigin>
<link rel="stylesheet" href="' . olp_asset('/assets/css/admin.css') . '">
</head>
<body class="' . h($bodyClass) . '">
' . $body . '
<script src="' . olp_asset('/assets/js/admin.js') . '" defer></script>
</body>
</html>';
}

/* ---------- Champs ---------- */

/** « contact.telephone » → name="c[contact][telephone]" et id="f-contact-telephone". */
function olp_name(string $key): string { return 'c[' . str_replace('.', '][', $key) . ']'; }
function olp_id(string $key): string { return 'f-' . str_replace('.', '-', $key); }

function olp_field(string $key, string $label, string $value, array $o = [], array $err = []): string {
    $id = olp_id($key);
    $type = $o['type'] ?? 'text';
    $max = isset($o['max']) ? ' maxlength="' . (int)$o['max'] . '"' : '';
    $attrs = $max . (!empty($o['required']) ? ' required' : '')
           . (isset($o['autocomplete']) ? ' autocomplete="' . h($o['autocomplete']) . '"' : '')
           . (isset($o['inputmode']) ? ' inputmode="' . h($o['inputmode']) . '"' : '')
           . (isset($o['placeholder']) ? ' placeholder="' . h($o['placeholder']) . '"' : '');
    $help = isset($o['help']) ? '<p class="help" id="' . $id . '-h">' . h($o['help']) . '</p>' : '';
    $describedby = isset($o['help']) ? ' aria-describedby="' . $id . '-h"' : '';
    $bad = isset($err[$key]);
    $control = $type === 'textarea'
        ? '<textarea id="' . $id . '" name="' . h(olp_name($key)) . '" rows="' . (int)($o['rows'] ?? 3) . '"' . $attrs . $describedby . ($bad ? ' aria-invalid="true"' : '') . '>' . h($value) . '</textarea>'
        : '<input id="' . $id . '" type="' . h($type) . '" name="' . h(olp_name($key)) . '" value="' . h($value) . '"' . $attrs . $describedby . ($bad ? ' aria-invalid="true"' : '') . '>';
    return '<div class="fld' . ($bad ? ' fld--bad' : '') . '"><label for="' . $id . '">' . h($label) . '</label>' . $control . $help
         . ($bad ? '<p class="fld__err">' . h($err[$key]) . '</p>' : '') . '</div>';
}

/** Champ d'une liste répétable (le nom définitif est posé par le serveur et réindexé par admin.js). */
function olp_rep_input(string $name, string $f, string $label, string $value, int $max, string $type = 'text', int $rows = 3, bool $hideLabel = false): string {
    $n = $name !== '' ? ' name="' . h($name . '[' . $f . ']') . '"' : '';
    $control = $type === 'textarea'
        ? '<textarea data-f="' . h($f) . '"' . $n . ' rows="' . $rows . '" maxlength="' . $max . '">' . h($value) . '</textarea>'
        : '<input type="text" data-f="' . h($f) . '"' . $n . ' value="' . h($value) . '" maxlength="' . $max . '"' . ($hideLabel ? ' placeholder="' . h($label) . '"' : '') . '>';
    return '<label class="fld fld--' . h($f) . '"><span' . ($hideLabel ? ' class="sr"' : '') . '>' . h($label) . '</span>' . $control . '</label>';
}

function olp_rep_bar(string $what): string {
    return '<div class="rep__bar"><span class="rep__what">' . h($what) . '</span>'
         . '<button type="button" class="ib" data-up aria-label="Monter"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="m6 15 6-6 6 6"/></svg></button>'
         . '<button type="button" class="ib" data-down aria-label="Descendre"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg></button>'
         . '<button type="button" class="ib ib--del" data-del aria-label="Supprimer"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M18 6 6 18M6 6l12 12"/></svg></button></div>';
}
