<?php
/**
 * Olivier le plombier — rendu des pages publiques à partir des gabarits (_app/tpl) et du contenu.
 * Tout texte saisi dans /admin est échappé ici : aucun HTML saisi n'est jamais interprété.
 */
declare(strict_types=1);

require_once __DIR__ . '/lib.php';

function olp_e(string $s): string { return htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML5, 'UTF-8'); }

/** Typographie française sur un texte déjà échappé : espaces insécables avant ? ! : ; » € et après «. */
function olp_typo(string $s): string {
    $s = preg_replace('/ ([?!:;»€])/u', "\u{00A0}$1", $s) ?? $s;
    return preg_replace('/« /u', "«\u{00A0}", $s) ?? $s;
}

/** Texte saisi → HTML sûr. */
function olp_t(string $s): string { return olp_typo(olp_e($s)); }

function olp_icon(string $k, string $cls = ''): string {
    static $icons = null;
    if ($icons === null) $icons = json_decode((string)file_get_contents(__DIR__ . '/icons.json'), true) ?: [];
    return '<svg class="' . olp_e($cls) . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . ($icons[$k] ?? '') . '</svg>';
}

/** Valeurs simples insérées (échappées) à la place des jetons {{nom}}. */
function olp_vars(array $c): array {
    $tel = olp_tel($c['contact']['telephone']) ?? [$c['contact']['telephone'], ''];
    return [
        'tel'               => $tel[1],
        'tel_h'             => $tel[0],
        'mail'              => $c['contact']['email'],
        'zone'              => $c['contact']['zone'],
        'horaires'          => olp_horaires_texte($c['contact']['jours'], $c['contact']['ouverture'], $c['contact']['fermeture']),
        'urgence_texte'     => $c['contact']['urgence'],
        'accueil_surtitre'  => $c['accueil']['surtitre'],
        'accueil_titre'     => $c['accueil']['titre'],
        'accueil_texte'     => $c['accueil']['texte'],
        'prestations_titre' => $c['prestations']['titre'],
        'tarifs_note'       => $c['tarifs']['note'],
        'tarifs_pastille'   => $c['tarifs']['pastille'],
        'devis_titre'       => $c['devis']['titre'],
        'devis_texte'       => $c['devis']['texte'],
        'faq_texte'         => $c['faq']['texte'],
        'meta_title'        => $c['seo']['titre'],
        'meta_desc'         => $c['seo']['description'],
        'raison_sociale'    => $c['societe']['raison_sociale'],
        'siret'             => $c['societe']['siret'],
    ];
}

function olp_frag_services(array $c): string {
    $out = [];
    foreach ($c['prestations']['liste'] as $it) {
        $out[] = '        <li><span class="ico">' . olp_icon($it['icone']) . '</span>' . olp_t($it['texte']) . '</li>';
    }
    return implode("\n", $out);
}

function olp_frag_carte(array $c): string {
    $out = [];
    foreach ($c['tarifs']['groupes'] as $g) {
        $lines = '';
        foreach ($g['lignes'] as $l) $lines .= '<div class="line"><dt>' . olp_t($l['nom']) . '</dt><dd>' . olp_t($l['prix']) . '</dd></div>';
        $out[] = '      <div><h3>' . olp_t($g['titre']) . '</h3><dl>' . $lines . '</dl></div>';
    }
    return implode("\n", $out);
}

function olp_frag_faq(array $c): string {
    $out = [];
    foreach ($c['faq']['questions'] as $i => $q) {
        $out[] = '      <details' . ($i === 0 ? ' open' : '') . '><summary>' . olp_t($q['q']) . '<i>' . olp_icon('plus') . '</i></summary><p>' . olp_t($q['r']) . '</p></details>';
    }
    return implode("\n", $out);
}

function olp_frag_jsonld(array $c, array $v): string {
    $s = $c['societe'];
    $ld = [
        '@context' => 'https://schema.org', '@type' => 'Plumber', 'name' => 'Olivier le plombier',
        'legalName' => $s['raison_sociale'], 'url' => OLP_SITE_URL . '/', 'telephone' => $v['tel'], 'email' => $v['mail'],
        'image' => OLP_SITE_URL . '/assets/img/og-image.png', 'logo' => OLP_SITE_URL . '/assets/img/logo-rouge.svg',
        'address' => ['@type' => 'PostalAddress', 'streetAddress' => $s['adresse'], 'postalCode' => $s['code_postal'], 'addressLocality' => $s['ville'], 'addressCountry' => 'FR'],
        'areaServed' => ['@type' => 'City', 'name' => $s['ville']],
    ];
    if ($c['contact']['jours']) {
        $ld['openingHoursSpecification'] = [[
            '@type' => 'OpeningHoursSpecification',
            'dayOfWeek' => array_map(fn($j) => OLP_JOURS_EN[$j], $c['contact']['jours']),
            'opens' => $c['contact']['ouverture'], 'closes' => $c['contact']['fermeture'],
        ]];
    }
    if ($s['tva'] !== '') $ld['vatID'] = $s['tva'];
    $ld['founder'] = ['@type' => 'Person', 'name' => $s['gerant']];
    $ld['knowsAbout'] = ['Dépannage de plomberie', 'Recherche de fuite', 'Robinetterie', 'Chauffe-eau', 'Rénovation de salle de bain'];
    // JSON_HEX_* : aucun « < », « > » ou « & » brut, donc impossible de sortir de la balise <script>
    return '<script type="application/ld+json">' . json_encode($ld, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) . "</script>\n";
}

function olp_legal_cards(array $cards): string {
    $out = [];
    foreach ($cards as [$h, $ps]) {
        $out[] = '    <section class="legal-card"><h2>' . $h . '</h2>' . implode('', array_map(fn($p) => '<p>' . $p . '</p>', $ps)) . '</section>';
    }
    return implode("\n", $out);
}

function olp_frag_legal(string $page, array $c, array $v): string {
    $s = array_map('olp_t', $c['societe']);
    $telLink  = '<a href="tel:' . olp_e($v['tel']) . '">' . olp_e($v['tel_h']) . '</a>';
    $mailLink = '<a href="mailto:' . olp_e($v['mail']) . '">' . olp_e($v['mail']) . '</a>';
    $todo = fn(string $val, string $placeholder): string => $val !== '' ? $val : '<span class="todo">[' . $placeholder . ']</span>';
    $adresse = $s['adresse'] . ', ' . $s['code_postal'] . ' ' . $s['ville'];

    if ($page === 'mentions-legales') {
        $immat = array_filter([
            $s['siret'] !== '' ? 'SIRET : ' . $s['siret'] : '',
            $s['naf'] !== '' ? 'Code NAF : ' . $s['naf'] : '',
            $s['tva'] !== '' ? 'N° TVA intracommunautaire : ' . $s['tva'] : '',
        ]);
        return olp_legal_cards([
            ['Éditeur du site', [
                $s['raison_sociale'] . ($s['forme'] !== '' ? ' — ' . $s['forme'] : ''),
                'Siège social : ' . $adresse,
                'Téléphone : ' . $telLink . '<br>E-mail : ' . $mailLink,
            ]],
            ['Immatriculation', array_values(array_filter([
                $s['rcs'] !== '' ? $s['rcs'] . ' — inscrite au Registre national des entreprises (RNE)' : '',
                implode('<br>', $immat),
            ]))],
            ['Directeur de la publication', [$s['gerant'] . ', gérant']],
            ['Assurance professionnelle', ['Assurance responsabilité civile décennale : ' . $todo($s['assureur'], 'assureur') . ', contrat n° ' . $todo($s['assurance_contrat'], 'à compléter') . ', couverture géographique : ' . $todo($s['assurance_zone'], 'à compléter') . '.']],
            ['Médiation de la consommation', ['En cas de litige, vous pouvez recourir gratuitement au médiateur de la consommation : ' . $todo($s['mediateur'], 'nom du médiateur, adresse, site internet') . '.']],
            ['Hébergement', ['OVH SAS — 2 rue Kellermann, 59100 Roubaix, France — <a href="https://www.ovhcloud.com">ovhcloud.com</a>']],
            ['Conception et réalisation', ['Cété Studio — <a href="mailto:cetestudio.pro@gmail.com">cetestudio.pro@gmail.com</a>']],
            ['Propriété intellectuelle', ['Le logo, les illustrations et les contenus de ce site sont la propriété d’Olivier le plombier. Toute reproduction sans autorisation est interdite.']],
        ]);
    }
    return olp_legal_cards([
        ['Responsable du traitement', [$s['raison_sociale'] . ', représentée par ' . $s['gerant'] . ', gérant — ' . $adresse . ' — ' . $mailLink]],
        ['Données collectées', ['Via le formulaire : nom, téléphone, ville, type de besoin, message et, si vous le souhaitez, une photo. Aucune donnée n’est collectée si vous appelez ou écrivez directement.']],
        ['Pourquoi ?', ['Uniquement pour répondre à votre demande de devis ou de rappel. Base légale : mesures précontractuelles prises à votre demande.']],
        ['Qui y a accès ?', ['Olivier uniquement, ainsi que l’hébergeur du site (OVH) en tant que sous-traitant. Vos données ne sont jamais revendues.']],
        ['Combien de temps ?', ['3 ans à compter de votre dernier contact si aucune prestation n’est réalisée. Les factures sont conservées 10 ans (obligation légale).']],
        ['Vos droits', ['Vous pouvez accéder à vos données, les corriger, les supprimer, vous opposer à leur traitement ou en demander la portabilité en écrivant à ' . $mailLink . '. Vous pouvez aussi adresser une réclamation à la CNIL (<a href="https://www.cnil.fr">cnil.fr</a>).']],
        ['Cookies', ['Ce site ne dépose aucun cookie publicitaire ni de mesure d’audience. Seule une information technique est gardée dans votre navigateur le temps de la visite (pour ne pas rejouer l’animation d’accueil) ; elle ne contient aucune donnée personnelle et s’efface à la fermeture de l’onglet.']],
    ]);
}

/** Rend une page : index, mentions-legales, confidentialite ou 404. */
function olp_render(string $page, ?array $content = null): string {
    $pages = ['index', 'mentions-legales', 'confidentialite', '404'];
    if (!in_array($page, $pages, true)) $page = '404';
    $c = $content ?? olp_content();
    $v = olp_vars($c);
    $raw = [];
    if ($page === 'index') {
        $raw = ['services' => olp_frag_services($c), 'carte' => olp_frag_carte($c), 'faq' => olp_frag_faq($c), 'jsonld' => olp_frag_jsonld($c, $v)];
    } elseif ($page !== '404') {
        $raw = ['legal_body' => olp_typo(olp_frag_legal($page, $c, $v))];
    }
    $tpl = (string)file_get_contents(__DIR__ . '/tpl/' . $page . '.html');
    return preg_replace_callback('/\{\{\{(\w+)\}\}\}|\{\{(\w+)\}\}/', function (array $m) use ($raw, $v): string {
        if ($m[1] !== '') return $raw[$m[1]] ?? '';
        return olp_t($v[$m[2]] ?? '');
    }, $tpl) ?? $tpl;
}

function olp_send_page(string $page, int $status = 200): void {
    http_response_code($status);
    header('Content-Type: text/html; charset=utf-8');
    header('Cache-Control: no-cache');
    echo olp_render($page);
}
