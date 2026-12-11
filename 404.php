<?php
/** Page d'erreur 404 (ErrorDocument, voir .htaccess). */
declare(strict_types=1);
require __DIR__ . '/_app/render.php';
olp_send_page('404', 404);
