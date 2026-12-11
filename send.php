<?php
/**
 * Formulaire « Demander un devis ou un rappel » — Olivier le plombier
 * Envoie la demande par e-mail (HTML + texte brut, photo en pièce jointe) via mail() d'OVH.
 *
 * Destinataire : l'adresse réglée dans /admin (« Adresse de réception des demandes »), à défaut MAIL_TO.
 */
declare(strict_types=1);

require __DIR__ . '/_app/lib.php';

const MAIL_TO     = 'olivierleplombier.contact@gmail.com';
const MAIL_FROM   = 'no-reply@olivierleplombier.fr';   // adresse du domaine : indispensable pour la délivrabilité
const FROM_NAME   = 'Site Olivier le plombier';
const SITE_URL    = 'https://www.olivierleplombier.fr';
const MAX_PHOTO   = 8 * 1024 * 1024;                  // 8 Mo
const BESOINS     = ['Fuite', 'Débouchage', 'Robinetterie', 'Chauffe-eau', 'Rénovation', 'Autre'];
const PHOTO_TYPES = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/heic' => 'heic', 'image/heif' => 'heif'];

$wantsJson = stripos($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json') !== false;

function respond(bool $ok, string $error = '', int $code = 200): void {
    global $wantsJson;
    if ($wantsJson) {
        http_response_code($ok ? 200 : $code);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['ok' => $ok, 'error' => $error], JSON_UNESCAPED_UNICODE);
    } else {
        header('Location: /' . ($ok ? '?envoye=1' : '?erreur=1') . '#devis', true, 303);
    }
    exit;
}
function clean(string $s, int $max): string {
    $s = trim(preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $s) ?? '');
    return mb_substr($s, 0, $max);
}
function oneLine(string $s): string { return trim(preg_replace('/[\r\n\t]+/', ' ', $s) ?? ''); }
function h(string $s): string { return htmlspecialchars($s, ENT_QUOTES | ENT_HTML5, 'UTF-8'); }
function encHeader(string $s): string { return '=?UTF-8?B?' . base64_encode($s) . '?='; }

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') respond(false, 'Méthode non autorisée.', 405);

// Anti-spam : champ piège + délai minimal de remplissage (sans cookie ni reCAPTCHA)
if (!empty($_POST['website'])) respond(true);
$t = (int)($_POST['t'] ?? 0);
if ($t > 0 && (microtime(true) * 1000 - $t) < 3000) respond(true);

$nom       = oneLine(clean((string)($_POST['nom'] ?? ''), 80));
$telephone = oneLine(clean((string)($_POST['telephone'] ?? ''), 20));
$ville     = oneLine(clean((string)($_POST['ville'] ?? ''), 80));
$besoin    = (string)($_POST['besoin'] ?? 'Autre');
$message   = clean((string)($_POST['message'] ?? ''), 3000);
$consent   = !empty($_POST['consentement']);

if (!in_array($besoin, BESOINS, true)) $besoin = 'Autre';
$telDigits = preg_replace('/[\s.\-()]/', '', $telephone) ?? '';
if (mb_strlen($nom) < 2)                                   respond(false, 'Indiquez votre nom.', 422);
if (!preg_match('/^(\+33|0033|0)[1-9]\d{8}$/', $telDigits)) respond(false, 'Le numéro de téléphone semble incorrect.', 422);
if (mb_strlen($message) < 5)                               respond(false, 'Décrivez votre besoin en quelques mots.', 422);
if (!$consent)                                             respond(false, 'Merci d’accepter d’être recontacté·e.', 422);

// Numéro au format international pour les liens tel: / sms:
$telIntl = preg_replace('/^(0033|0)/', '+33', $telDigits);
$telAff  = preg_replace('/^\+33(\d)(\d{2})(\d{2})(\d{2})(\d{2})$/', '0$1 $2 $3 $4 $5', $telIntl) ?: $telephone;

// Photo facultative
$photo = null;
if (!empty($_FILES['photo']) && ($_FILES['photo']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
    $f = $_FILES['photo'];
    if ($f['error'] !== UPLOAD_ERR_OK)  respond(false, 'La photo n’a pas pu être envoyée.', 422);
    if ($f['size'] > MAX_PHOTO)         respond(false, 'La photo dépasse 8 Mo.', 422);
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']) ?: '';
    if (!isset(PHOTO_TYPES[$mime]))     respond(false, 'Format de photo non accepté (JPG, PNG, WebP ou HEIC).', 422);
    $base = preg_replace('/[^a-z0-9\-]+/i', '-', pathinfo((string)$f['name'], PATHINFO_FILENAME)) ?: 'photo';
    $photo = [
        'name' => trim(mb_substr($base, 0, 40), '-') . '.' . PHOTO_TYPES[$mime],
        'mime' => $mime,
        'data' => file_get_contents($f['tmp_name']),
        'size' => $f['size'],
    ];
}

$tz   = new DateTimeZone('Europe/Paris');
$now  = new DateTime('now', $tz);
$jours = ['Dim.', 'Lun.', 'Mar.', 'Mer.', 'Jeu.', 'Ven.', 'Sam.'];
$mois  = ['janv.', 'févr.', 'mars', 'avr.', 'mai', 'juin', 'juil.', 'août', 'sept.', 'oct.', 'nov.', 'déc.'];
$dateAff = $jours[(int)$now->format('w')] . ' ' . $now->format('j') . ' ' . $mois[(int)$now->format('n') - 1] . ' ' . $now->format('Y') . ' · ' . $now->format('G') . ' h ' . $now->format('i');
$prenom  = explode(' ', $nom)[0];

$subject = 'Nouvelle demande · ' . $besoin . ($ville !== '' ? ' · ' . $ville : '') . ' — ' . $nom;

// ---------- E-mail HTML (tables + styles en ligne, compatible messageries) ----------
$red = '#F04047'; $cream = '#FAE8D7'; $ink = '#4A1E1B';
$font = "font-family:Helvetica,Arial,sans-serif;";
$pill = function (string $label, bool $fill) use ($red, $cream, $font): string {
    $st = $fill ? "background:$red;color:$cream;border:1.5px solid $red;" : "background:transparent;color:$red;border:1.5px solid $red;";
    return "<td style=\"padding:0 8px 8px 0\"><span style=\"display:inline-block;{$st}border-radius:99px;padding:6px 14px;font-size:13px;font-weight:bold;white-space:nowrap;$font\">" . h($label) . "</span></td>";
};
$row = function (string $k, string $v) use ($ink, $font): string {
    return "<tr><td style=\"padding:10px 0;border-top:1px solid #ecdccc;width:96px;font-size:14px;color:$ink;opacity:.6;$font\">" . h($k) . "</td><td style=\"padding:10px 0;border-top:1px solid #ecdccc;font-size:14px;font-weight:bold;color:$ink;$font\">" . h($v) . "</td></tr>";
};
$btn = function (string $href, string $label, bool $fill) use ($red, $cream, $font): string {
    $st = $fill ? "background:$red;color:$cream;" : "background:#ffffff;color:$red;";
    return "<td style=\"padding:0 10px 10px 0\"><a href=\"" . h($href) . "\" style=\"display:inline-block;{$st}border:2px solid $red;border-radius:99px;padding:14px 22px;font-size:15px;font-weight:bold;text-decoration:none;$font\">" . h($label) . "</a></td>";
};

$h = fn(string $s): string => h($s);
$site = SITE_URL;
$tags = '<table role="presentation" cellpadding="0" cellspacing="0"><tr>' . $pill($besoin, true) . ($ville !== '' ? $pill($ville, false) : '') . ($photo ? $pill('Photo jointe', false) : '') . '</tr></table>';
$photoBlock = $photo ? "<tr><td style=\"padding:0 0 20px\"><table role=\"presentation\" width=\"100%\" cellpadding=\"0\" cellspacing=\"0\" class=\"olp-card\" bgcolor=\"#ffffff\" style=\"background:#ffffff;background-image:linear-gradient(#ffffff,#ffffff);border-radius:14px\"><tr><td style=\"padding:14px 16px;font-size:14px;color:$ink;$font\"><b>📎 " . h($photo['name']) . "</b><br><span style=\"opacity:.6;font-size:12px\">Photo envoyée par le client · " . ($photo['size'] >= 1048576 ? number_format($photo['size'] / 1048576, 1, ',', ' ') . ' Mo' : max(1, (int)round($photo['size'] / 1024)) . ' Ko') . " — en pièce jointe</span></td></tr></table></td></tr>" : '';

$html = <<<HTML
<!DOCTYPE html>
<html lang="fr" style="color-scheme:light only;background:$cream"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="color-scheme" content="light only"><meta name="supported-color-schemes" content="light only"><meta name="format-detection" content="telephone=no">
<title>{$h($subject)}</title>
<style>:root{color-scheme:light only;supported-color-schemes:light only}
body,.olp-bg{background:$cream!important;background-image:linear-gradient($cream,$cream)!important}
.olp-card{background:#ffffff!important;background-image:linear-gradient(#ffffff,#ffffff)!important}
.olp-red{background:$red!important;background-image:linear-gradient($red,$red)!important}
a[x-apple-data-detectors],u+#body a,#MessageViewBody a{color:inherit!important;text-decoration:none!important}
@media (prefers-color-scheme:dark){body,.olp-bg{background:$cream!important}.olp-card{background:#ffffff!important}.olp-red{background:$red!important}}
[data-ogsc] .olp-bg,[data-ogsb] .olp-bg{background:$cream!important}</style></head>
<body id="body" class="olp-bg" bgcolor="$cream" style="margin:0;padding:0;background:$cream;background-image:linear-gradient($cream,$cream)">
<div style="display:none;max-height:0;overflow:hidden">{$h($telAff)} · {$h(mb_substr($message, 0, 90))}</div>
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" class="olp-bg" bgcolor="$cream" style="background:$cream;background-image:linear-gradient($cream,$cream)"><tr><td align="center" class="olp-bg" bgcolor="$cream" style="padding:24px 12px;background:$cream">
<table role="presentation" width="600" cellpadding="0" cellspacing="0" class="olp-bg" bgcolor="$cream" style="width:100%;max-width:600px;background:$cream;background-image:linear-gradient($cream,$cream);border-radius:20px;overflow:hidden">
  <tr><td class="olp-red" bgcolor="$red" style="background:$red;background-image:linear-gradient($red,$red);padding:24px 32px">
    <table role="presentation" cellpadding="0" cellspacing="0"><tr>
      <td style="padding-right:14px"><img src="cid:totem@olivierleplombier" width="48" height="48" alt="Olivier le plombier" style="display:block;width:48px;height:48px;border:0"></td>
      <td style="$font color:$cream"><div style="font-size:24px;font-weight:bold;letter-spacing:-.5px;line-height:1.15">Nouvelle demande</div><div style="font-size:14px;opacity:.85">depuis le formulaire du site</div></td>
    </tr></table>
  </td></tr>
  <tr><td style="padding:28px 32px 8px">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0">
      <tr><td style="padding:0 0 12px">$tags</td></tr>
      <tr><td style="padding:0 0 20px">
        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" class="olp-card" bgcolor="#ffffff" style="background:#ffffff;background-image:linear-gradient(#ffffff,#ffffff);border-radius:18px"><tr><td style="padding:20px">
          <div style="$font font-size:12px;font-weight:bold;letter-spacing:1px;text-transform:uppercase;color:$red">Client</div>
          <div style="$font font-size:22px;font-weight:bold;color:$ink;padding:6px 0 4px">{$h($nom)}</div>
          <a href="tel:{$h($telIntl)}" style="$font font-size:30px;font-weight:bold;color:$red;letter-spacing:-.5px;text-decoration:none"><span style="color:$red;text-decoration:none">📞 {$h($telAff)}</span></a>
          <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin-top:14px">
            {$row('Ville', $ville !== '' ? $ville : '—')}
            {$row('Besoin', $besoin)}
            {$row('Reçu le', $dateAff)}
          </table>
        </td></tr></table>
      </td></tr>
      <tr><td style="padding:0 0 20px">
        <table role="presentation" width="100%" cellpadding="0" cellspacing="0"><tr><td style="border-left:3px solid $red;padding:0 0 0 16px">
          <div style="$font font-size:12px;font-weight:bold;letter-spacing:1px;text-transform:uppercase;color:$red;padding-bottom:6px">Message</div>
          <div style="$font font-size:16px;line-height:1.55;color:$ink">« {$h($message)} »</div>
        </td></tr></table>
      </td></tr>
      $photoBlock
      <tr><td style="padding:0 0 18px"><table role="presentation" cellpadding="0" cellspacing="0"><tr>
        {$btn('tel:' . $telIntl, 'Rappeler ' . $prenom, true)}
        {$btn('sms:' . $telIntl, 'SMS', false)}
      </tr></table></td></tr>
    </table>
  </td></tr>
  <tr><td style="border-top:1px solid #f3c9c3;padding:18px 32px 22px;$font font-size:11px;line-height:1.6;color:$ink;opacity:.65">
    Envoyé automatiquement depuis olivierleplombier.fr · Formulaire « Demander un devis ou un rappel »<br>
    Le client a accepté d’être recontacté (case cochée le {$h($now->format('d/m/Y'))} à {$h($now->format('H:i'))}).
  </td></tr>
</table>
</td></tr></table>
</body></html>
HTML;

$text = "NOUVELLE DEMANDE DEPUIS LE SITE\n\n"
      . "Client : $nom\nTéléphone : $telAff\nVille : " . ($ville !== '' ? $ville : '—') . "\nBesoin : $besoin\nReçu le : $dateAff\n\n"
      . "Message :\n$message\n\n"
      . ($photo ? "Photo jointe : {$photo['name']}\n\n" : '')
      . "Le client a accepté d’être recontacté (case cochée le " . $now->format('d/m/Y à H:i') . ").\n";

// ---------- Assemblage MIME ----------
$mixed = 'olp-m-' . bin2hex(random_bytes(8));
$alt   = 'olp-a-' . bin2hex(random_bytes(8));
$eol   = "\r\n";

$headers  = 'From: ' . encHeader(FROM_NAME) . ' <' . MAIL_FROM . '>' . $eol;
$headers .= 'Reply-To: ' . MAIL_FROM . $eol;
$headers .= 'MIME-Version: 1.0' . $eol;
$headers .= 'X-Mailer: olivierleplombier.fr' . $eol;
$headers .= 'Content-Type: multipart/mixed; boundary="' . $mixed . '"';

// Logo intégré au message (image en ligne « cid: ») : s'affiche sans charger d'image externe,
// y compris dans Gmail qui ne lit pas les SVG.
$related = 'olp-r-' . bin2hex(random_bytes(8));
$logo    = @file_get_contents(__DIR__ . '/assets/img/totem-menu.png');

$body  = '--' . $mixed . $eol . 'Content-Type: multipart/related; boundary="' . $related . '"' . $eol . $eol;
$body .= '--' . $related . $eol . 'Content-Type: multipart/alternative; boundary="' . $alt . '"' . $eol . $eol;
$body .= '--' . $alt . $eol . 'Content-Type: text/plain; charset=UTF-8' . $eol . 'Content-Transfer-Encoding: base64' . $eol . $eol . chunk_split(base64_encode($text)) . $eol;
$body .= '--' . $alt . $eol . 'Content-Type: text/html; charset=UTF-8' . $eol . 'Content-Transfer-Encoding: base64' . $eol . $eol . chunk_split(base64_encode($html)) . $eol;
$body .= '--' . $alt . '--' . $eol;
if ($logo !== false) {
    $body .= '--' . $related . $eol . 'Content-Type: image/png; name="olivier-le-plombier.png"' . $eol
           . 'Content-Transfer-Encoding: base64' . $eol . 'Content-ID: <totem@olivierleplombier>' . $eol
           . 'Content-Disposition: inline; filename="olivier-le-plombier.png"' . $eol . $eol
           . chunk_split(base64_encode($logo)) . $eol;
}
$body .= '--' . $related . '--' . $eol;
if ($photo) {
    $body .= '--' . $mixed . $eol . 'Content-Type: ' . $photo['mime'] . '; name="' . $photo['name'] . '"' . $eol
           . 'Content-Transfer-Encoding: base64' . $eol . 'Content-Disposition: attachment; filename="' . $photo['name'] . '"' . $eol . $eol
           . chunk_split(base64_encode($photo['data'])) . $eol;
}
$body .= '--' . $mixed . '--';

$to = (string)(olp_content()['devis']['destinataire'] ?? '');
if (!filter_var($to, FILTER_VALIDATE_EMAIL)) $to = MAIL_TO;
$ok = @mail($to, encHeader($subject), $body, $headers, '-f' . MAIL_FROM);
if (!$ok) {
    error_log('[olp] échec mail() pour ' . $to);
    respond(false, 'L’envoi n’a pas fonctionné.', 500);
}
respond(true);
