<?php
/** Pages légales (adresses /mentions-legales.html et /confidentialite.html, voir .htaccess). */
declare(strict_types=1);
require __DIR__ . '/_app/render.php';
$p = (string)($_GET['p'] ?? '');
if (in_array($p, ['mentions-legales', 'confidentialite'], true)) olp_send_page($p);
else olp_send_page('404', 404);
