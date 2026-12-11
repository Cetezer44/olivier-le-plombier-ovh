<?php
/**
 * /admin — espace de gestion du contenu du site (réservé aux comptes connectés).
 * Tout enregistrement est validé côté serveur, protégé par un jeton anti-CSRF, et garde l'ancienne version.
 */
declare(strict_types=1);

require dirname(__DIR__) . '/_app/view.php';

$uid = olp_user();
if ($uid === null) olp_redirect('/login/');
$me = olp_accounts()[$uid];

$content = olp_content();
$err = [];
$pwdErr = '';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    olp_csrf_check();
    $action = is_string($_POST['action'] ?? null) ? $_POST['action'] : '';

    if ($action === 'enregistrer') {
        $in = is_array($_POST['c'] ?? null) ? $_POST['c'] : [];
        $content = olp_validate($in, $err);
        if (!$err) {
            olp_save_content($content, $uid);
            olp_log('contenu enregistré : ' . $uid);
            olp_flash('Modifications enregistrées. Elles sont en ligne.');
            olp_redirect('/admin/');
        }
    }

    if ($action === 'restaurer') {
        $id = is_string($_POST['version'] ?? null) ? $_POST['version'] : '';
        $file = olp_data_dir() . '/historique/' . $id . '.json';
        $data = preg_match('/^\d{8}-\d{6}-[0-9a-f]{4}-[a-z0-9]+$/', $id) && is_file($file) ? json_decode((string)file_get_contents($file), true) : null;
        $e = [];
        $restored = is_array($data) ? olp_validate($data, $e) : null;
        if ($restored !== null && !$e) {
            olp_save_content($restored, $uid);
            olp_log('version restaurée (' . $id . ') : ' . $uid);
            olp_flash('Version précédente restaurée. Elle est en ligne.');
        } else {
            olp_flash('Cette version n’a pas pu être restaurée.');
        }
        olp_redirect('/admin/');
    }

    if ($action === 'mdp') {
        $cur = is_string($_POST['actuel'] ?? null) ? $_POST['actuel'] : '';
        $p1  = is_string($_POST['mdp'] ?? null) ? $_POST['mdp'] : '';
        $p2  = is_string($_POST['mdp2'] ?? null) ? $_POST['mdp2'] : '';
        $key = 'mdp:' . $uid;
        if (olp_throttle_wait($key) > 0) {
            $pwdErr = 'Trop de tentatives. Réessayez dans quelques minutes.';
        } elseif (strlen($cur) > 1000 || olp_check_login($me['email'], $cur) !== $uid) {
            olp_throttle_hit($key, 5, 900, 900);
            $pwdErr = 'Le mot de passe actuel est incorrect.';
        } elseif ($p1 !== $p2) {
            $pwdErr = 'Les deux nouveaux mots de passe ne sont pas identiques.';
        } elseif (($problem = olp_pwd_problem($p1, $uid)) !== null) {
            $pwdErr = $problem;
        } else {
            olp_set_password($uid, $p1);
            olp_login($uid);   // nouvelle session ; les autres appareils connectés sont déconnectés
            olp_mail($me['email'], 'Votre mot de passe a été modifié', "Bonjour " . $me['nom'] . ",\n\nLe mot de passe de votre accès à l'espace admin du site Olivier le plombier vient d'être modifié.\n\nSi ce n'est pas vous, demandez tout de suite un nouveau lien sur " . olp_site_url() . "/login/ et prévenez Cété Studio.\n\n— Le site Olivier le plombier");
            olp_flash('Mot de passe modifié.');
            olp_redirect('/admin/');
        }
    }
}

$flash = olp_flash();
$c = $content;
$F = fn(string $key, string $label, array $o = []) => olp_field($key, $label, (string)(array_reduce(explode('.', $key), fn($a, $k) => is_array($a) ? ($a[$k] ?? '') : '', $c)), $o, $err);

/* ---------- Listes répétables ---------- */

$prestaItem = function (string $name, array $it): string {
    $sel = '<label class="fld fld--icone"><span>Icône</span><select data-f="icone"' . ($name !== '' ? ' name="' . h($name . '[icone]') . '"' : '') . '>';
    foreach (OLP_ICONES as $k => $lab) $sel .= '<option value="' . h($k) . '"' . (($it['icone'] ?? 'check') === $k ? ' selected' : '') . '>' . h($lab) . '</option>';
    $sel .= '</select></label>';
    return '<div class="rep__item" data-item>' . olp_rep_bar('Prestation') . '<div class="row row--icon">' . $sel . olp_rep_input($name, 'texte', 'Texte', (string)($it['texte'] ?? ''), 90, 'textarea', 2) . '</div></div>';
};
$ligneItem = fn(string $name, array $l): string =>
    '<div class="rep__item rep__item--line" data-item><div class="row row--prix">' . olp_rep_input($name, 'nom', 'Intitulé', (string)($l['nom'] ?? ''), 60, 'text', 1, true) . olp_rep_input($name, 'prix', 'Prix', (string)($l['prix'] ?? ''), 30, 'text', 1, true)
    . '<button type="button" class="ib ib--del" data-del aria-label="Supprimer la ligne"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M18 6 6 18M6 6l12 12"/></svg></button></div></div>';
$groupeItem = function (string $name, array $g) use ($ligneItem): string {
    $lignes = '';
    foreach (($g['lignes'] ?? []) as $j => $l) $lignes .= $ligneItem($name !== '' ? $name . '[lignes][' . $j . ']' : '', $l);
    return '<div class="rep__item" data-item>' . olp_rep_bar('Catégorie') . olp_rep_input($name, 'titre', 'Titre de la catégorie', (string)($g['titre'] ?? ''), 60)
         . '<div class="rep rep--sub" data-rep-sub="lignes">' . $lignes
         . '<button type="button" class="btn btn--ghost btn--sm" data-add>+ Ajouter une ligne</button><template>' . $ligneItem('', []) . '</template></div></div>';
};
$faqItem = fn(string $name, array $q): string =>
    '<div class="rep__item" data-item>' . olp_rep_bar('Question') . olp_rep_input($name, 'q', 'Question', (string)($q['q'] ?? ''), 140, 'textarea', 2) . olp_rep_input($name, 'r', 'Réponse', (string)($q['r'] ?? ''), 700, 'textarea', 4) . '</div>';

$rep = function (string $name, array $items, callable $item, string $addLabel, array $empty = []): string {
    $html = '<div class="rep" data-rep="' . h($name) . '">';
    foreach (array_values($items) as $i => $it) $html .= $item($name . '[' . $i . ']', $it);
    return $html . '<button type="button" class="btn btn--ghost" data-add>+ ' . h($addLabel) . '</button><template>' . $item('', $empty) . '</template></div>';
};
$listErr = fn(string $key): string => isset($err[$key]) ? '<p class="fld__err" id="' . olp_id($key) . '">' . h($err[$key]) . '</p>' : '';

/* ---------- Page ---------- */

$jours = '';
foreach (OLP_JOURS as $k => $nom) {
    $jours .= '<label class="day"><input type="checkbox" name="c[contact][jours][]" value="' . $k . '"' . (in_array($k, $c['contact']['jours'], true) ? ' checked' : '') . '><span>' . h(ucfirst(mb_substr($nom, 0, 3))) . '</span></label>';
}

$sections = [
    'coordonnees' => 'Coordonnées', 'accueil' => 'Accueil', 'prestations' => 'Prestations', 'tarifs' => 'Tarifs',
    'devis' => 'Devis', 'faq' => 'FAQ', 'google' => 'Google', 'societe' => 'Mentions légales',
];
$nav = '';
foreach ($sections as $id => $lab) $nav .= '<a href="#' . $id . '">' . h($lab) . '</a>';
$nav .= '<a href="#historique">Historique</a><a href="#compte">Mot de passe</a>';

$errors = '';
if ($err) {
    $errors = '<div class="msg msg--err" role="alert"><strong>Rien n’a été enregistré.</strong> Corrigez ces points puis enregistrez de nouveau :<ul>';
    foreach ($err as $key => $m) $errors .= '<li><a href="#' . olp_id($key) . '">' . h($m) . '</a></li>';
    $errors .= '</ul></div>';
}

$history = '';
foreach (olp_history() as $v) {
    $par = olp_accounts()[$v['par']]['nom'] ?? $v['par'];
    $history .= '<li><span>Contenu d’avant la modification du <strong>' . h($v['date']) . '</strong> (par ' . h($par) . ')</span>'
              . '<form method="post" action="/admin/">' . olp_csrf_field() . '<input type="hidden" name="action" value="restaurer"><input type="hidden" name="version" value="' . h($v['id']) . '"><button class="btn btn--ghost btn--sm" type="submit">Restaurer</button></form></li>';
}
if ($history === '') $history = '<li class="empty">Aucune modification pour l’instant.</li>';

$eye = '<button type="button" class="eye" data-eye aria-label="Afficher le mot de passe" aria-pressed="false"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg></button>';

$body = '<header class="top">
  <div class="top__in">
    <a class="top__brand" href="/admin/"><img src="/assets/img/totem-header.png" alt="" width="40" height="40"><span><strong>Espace admin</strong><small>Bonjour ' . h($me['nom']) . '</small></span></a>
    <div class="top__actions">
      <a class="btn btn--ghost btn--sm" href="/" target="_blank" rel="noopener">Voir le site</a>
      <form method="post" action="/login/">' . olp_csrf_field() . '<input type="hidden" name="action" value="deconnexion"><button class="btn btn--ghost btn--sm" type="submit">Déconnexion</button></form>
    </div>
  </div>
  <nav class="tabs" aria-label="Rubriques">' . $nav . '</nav>
</header>
<main class="wrap">
  ' . ($flash !== null ? '<p class="msg msg--ok" role="status">' . h($flash) . '</p>' : '') . $errors . '
  <p class="intro">Modifiez les rubriques ci-dessous, puis touchez <strong>Enregistrer</strong> en bas de l’écran : le site est mis à jour tout de suite. Chaque version précédente reste récupérable dans « Historique ».</p>

  <form method="post" action="/admin/" id="contenu" novalidate>' . olp_csrf_field() . '<input type="hidden" name="action" value="enregistrer">

    <section class="card" id="coordonnees"><h2>Coordonnées</h2>
      <div class="grid2">'
      . $F('contact.telephone', 'Téléphone', ['type' => 'tel', 'inputmode' => 'tel', 'max' => 30, 'required' => true, 'help' => 'Affiché partout sur le site et utilisé par les boutons « Appeler » et « SMS ».'])
      . $F('contact.email', 'E-mail affiché sur le site', ['type' => 'email', 'inputmode' => 'email', 'max' => 120, 'required' => true])
      . '</div>'
      . $F('contact.zone', 'Zone d’intervention', ['max' => 80, 'required' => true])
      . '<fieldset class="fld' . (isset($err['contact.ouverture']) ? ' fld--bad' : '') . '" id="' . olp_id('contact.ouverture') . '"><legend>Horaires</legend>
        <div class="days">' . $jours . '</div>
        <div class="hours"><label>De <input type="time" name="c[contact][ouverture]" value="' . h($c['contact']['ouverture']) . '" required></label><label>à <input type="time" name="c[contact][fermeture]" value="' . h($c['contact']['fermeture']) . '" required></label></div>
        <p class="help">Affiché sur le site sous la forme : « ' . h(olp_horaires_texte($c['contact']['jours'], $c['contact']['ouverture'], $c['contact']['fermeture'])) . ' ».</p>'
        . (isset($err['contact.ouverture']) ? '<p class="fld__err">' . h($err['contact.ouverture']) . '</p>' : '') . '
      </fieldset>'
      . $F('contact.urgence', 'Message « Urgence »', ['type' => 'textarea', 'rows' => 2, 'max' => 160]) . '
    </section>

    <section class="card" id="accueil"><h2>Accueil</h2>'
      . $F('accueil.surtitre', 'Petite ligne au-dessus du titre', ['max' => 80])
      . $F('accueil.titre', 'Grand titre', ['type' => 'textarea', 'rows' => 2, 'max' => 140, 'required' => true])
      . $F('accueil.texte', 'Texte sous le titre', ['type' => 'textarea', 'rows' => 3, 'max' => 300]) . '
    </section>

    <section class="card" id="prestations"><h2>Prestations</h2>'
      . $F('prestations.titre', 'Titre de la rubrique', ['max' => 80, 'required' => true])
      . $listErr('prestations.liste')
      . $rep('c[prestations][liste]', $c['prestations']['liste'], $prestaItem, 'Ajouter une prestation', ['icone' => 'check']) . '
    </section>

    <section class="card" id="tarifs"><h2>Tarifs</h2>'
      . $F('tarifs.note', 'Phrase sous le titre « Tarifs »', ['type' => 'textarea', 'rows' => 2, 'max' => 220])
      . $listErr('tarifs.groupes')
      . $rep('c[tarifs][groupes]', $c['tarifs']['groupes'], $groupeItem, 'Ajouter une catégorie', ['lignes' => [[]]])
      . $F('tarifs.pastille', 'Mention en bas de la carte', ['type' => 'textarea', 'rows' => 2, 'max' => 120]) . '
    </section>

    <section class="card" id="devis"><h2>Demande de devis</h2>'
      . $F('devis.titre', 'Titre du formulaire', ['max' => 90, 'required' => true])
      . $F('devis.texte', 'Texte d’introduction', ['type' => 'textarea', 'rows' => 2, 'max' => 220])
      . $F('devis.destinataire', 'Adresse de réception des demandes', ['type' => 'email', 'inputmode' => 'email', 'max' => 120, 'required' => true, 'help' => 'Les demandes envoyées depuis le formulaire du site arrivent à cette adresse.']) . '
    </section>

    <section class="card" id="faq"><h2>Questions fréquentes</h2>'
      . $F('faq.texte', 'Texte à côté des questions', ['type' => 'textarea', 'rows' => 2, 'max' => 160])
      . $listErr('faq.questions')
      . $rep('c[faq][questions]', $c['faq']['questions'], $faqItem, 'Ajouter une question') . '
    </section>

    <section class="card" id="google"><h2>Google</h2>
      <p class="help">Le titre et la description qui apparaissent dans les résultats de recherche et quand le lien du site est partagé.</p>'
      . $F('seo.titre', 'Titre', ['type' => 'textarea', 'rows' => 2, 'max' => 90, 'required' => true])
      . $F('seo.description', 'Description', ['type' => 'textarea', 'rows' => 3, 'max' => 220, 'required' => true]) . '
    </section>

    <section class="card" id="societe"><h2>Mentions légales</h2>
      <p class="help">Ces informations alimentent la page « Mentions légales », la page « Confidentialité » et le bas du site. Un champ d’assurance ou de médiateur laissé vide apparaît comme « à compléter » sur le site.</p>
      <div class="grid2">'
      . $F('societe.raison_sociale', 'Raison sociale', ['max' => 80, 'required' => true])
      . $F('societe.forme', 'Forme et capital', ['max' => 120])
      . '</div>'
      . $F('societe.adresse', 'Adresse du siège', ['max' => 120, 'required' => true, 'autocomplete' => 'off'])
      . '<div class="grid2">'
      . $F('societe.code_postal', 'Code postal', ['max' => 10, 'required' => true, 'inputmode' => 'numeric', 'autocomplete' => 'off'])
      . $F('societe.ville', 'Ville', ['max' => 60, 'required' => true, 'autocomplete' => 'off'])
      . $F('societe.rcs', 'RCS', ['max' => 60])
      . $F('societe.siret', 'SIRET', ['max' => 20, 'required' => true])
      . $F('societe.naf', 'Code NAF', ['max' => 100])
      . $F('societe.tva', 'N° de TVA', ['max' => 20])
      . '</div>'
      . $F('societe.gerant', 'Gérant (directeur de la publication)', ['max' => 80, 'required' => true])
      . '<div class="grid2">'
      . $F('societe.assureur', 'Assureur (décennale)', ['max' => 120])
      . $F('societe.assurance_contrat', 'N° de contrat', ['max' => 60])
      . '</div>'
      . $F('societe.assurance_zone', 'Couverture géographique de l’assurance', ['max' => 120])
      . $F('societe.mediateur', 'Médiateur de la consommation', ['type' => 'textarea', 'rows' => 2, 'max' => 300, 'help' => 'Nom, adresse et site internet du médiateur.']) . '
    </section>

    <div class="savebar"><div class="savebar__in"><span class="savebar__state" data-state>Aucune modification</span><button class="btn btn--red" type="submit">Enregistrer</button></div></div>
  </form>

  <section class="card" id="historique"><h2>Historique</h2>
    <p class="help">Les 30 dernières versions sont gardées. Restaurer une version la remet en ligne ; la version actuelle rejoint alors l’historique.</p>
    <ul class="history">' . $history . '</ul>
  </section>

  <section class="card" id="compte"><h2>Mot de passe</h2>
    ' . ($pwdErr !== '' ? '<p class="msg msg--err" role="alert">' . h($pwdErr) . '</p>' : '') . '
    <form method="post" action="/admin/#compte" class="stack">' . olp_csrf_field() . '<input type="hidden" name="action" value="mdp">
      <input type="text" name="email" value="' . h($me['email']) . '" autocomplete="username" hidden>
      <div class="fld"><label for="actuel">Mot de passe actuel</label><div class="pw"><input id="actuel" name="actuel" type="password" autocomplete="current-password" required maxlength="400">' . $eye . '</div></div>
      <div class="grid2">
        <div class="fld"><label for="mdp">Nouveau mot de passe</label><div class="pw"><input id="mdp" name="mdp" type="password" autocomplete="new-password" required minlength="' . OLP_PWD_MIN . '" maxlength="400">' . $eye . '</div><p class="help">Au moins ' . OLP_PWD_MIN . ' caractères.</p></div>
        <div class="fld"><label for="mdp2">Le même, une seconde fois</label><div class="pw"><input id="mdp2" name="mdp2" type="password" autocomplete="new-password" required minlength="' . OLP_PWD_MIN . '" maxlength="400">' . $eye . '</div></div>
      </div>
      <button class="btn btn--ghost" type="submit">Changer le mot de passe</button>
    </form>
    <p class="help">Compte : ' . h($me['email']) . '. La session se ferme toute seule après 1 heure sans activité.</p>
  </section>
</main>';

olp_layout('Espace admin', $body, 'is-admin');
