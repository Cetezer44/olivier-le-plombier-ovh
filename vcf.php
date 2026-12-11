<?php
/** Fiche contact (adresse /olivier-le-plombier.vcf) : toujours à jour avec les coordonnées du site. */
declare(strict_types=1);
require __DIR__ . '/_app/render.php';
$c = olp_content();
$v = olp_vars($c);
$esc = fn(string $s): string => str_replace(["\\", ',', ';', "\r", "\n"], ["\\\\", '\\,', '\;', '', ' '], $s);
$s = $c['societe'];
$note = implode(', ', array_map(fn($p) => $p['texte'], $c['prestations']['liste'])) . '. ' . $v['horaires'] . '.';
$lines = [
    'BEGIN:VCARD', 'VERSION:3.0',
    'N:;Olivier le plombier;;;', 'FN:Olivier le plombier', 'ORG:' . $esc($s['raison_sociale']), 'TITLE:Plombier',
    'TEL;TYPE=CELL,VOICE:' . $esc($v['tel']),
    'EMAIL;TYPE=INTERNET:' . $esc($v['mail']),
    'URL:' . OLP_SITE_URL,
    'ADR;TYPE=WORK:;;' . $esc($s['adresse']) . ';' . $esc($s['ville']) . ';;' . $esc($s['code_postal']) . ';France',
    'NOTE:' . $esc($note),
    'END:VCARD',
];
header('Content-Type: text/vcard; charset=utf-8');
header('Content-Disposition: attachment; filename="olivier-le-plombier.vcf"');
header('Cache-Control: no-cache');
echo implode("\r\n", $lines) . "\r\n";
