<?php
/**
 * /login — connexion à l'espace admin.
 * Connexion par e-mail + mot de passe ; première connexion et mot de passe oublié par lien à usage unique.
 */
declare(strict_types=1);

require dirname(__DIR__) . '/_app/view.php';

olp_session();
$ip    = olp_ip();
$view  = 'login';
$err   = '';
$info  = '';
$email = '';
$token = '';

/** Message unique, que l'adresse corresponde ou non à un compte : ne révèle pas qui a un accès. */
const MSG_LIEN = 'Si cette adresse correspond à un compte, un lien vient de lui être envoyé. Il est valable 1 heure. Pensez à regarder dans les courriers indésirables.';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    olp_csrf_check();
    $action = is_string($_POST['action'] ?? null) ? $_POST['action'] : '';

    if ($action === 'deconnexion') {
        olp_logout();
        olp_redirect('/login/?au-revoir=1');
    }

    if ($action === 'login') {
        $email = olp_txt($_POST['email'] ?? '', 120);
        $pwd   = is_string($_POST['mdp'] ?? null) ? $_POST['mdp'] : '';
        $id    = olp_account_by_email($email);
        $wait  = olp_throttle_wait('ip:' . $ip);
        if ($id !== null) $wait = max($wait, olp_throttle_wait('ai:' . $id . ':' . $ip), olp_throttle_wait('acct:' . $id));
        if ($wait > 0) {
            $err = 'Trop de tentatives. Réessayez dans ' . max(1, (int)ceil($wait / 60)) . ' min.';
        } else {
            $ok = strlen($pwd) <= 1000 ? olp_check_login($email, $pwd) : null;
            if ($ok !== null) {
                olp_throttle_clear('ai:' . $ok . ':' . $ip);
                olp_login($ok);
                olp_redirect('/admin/');
            }
            olp_throttle_hit('ip:' . $ip, 20, 900, 900);                              // par adresse IP
            if ($id !== null) {
                olp_throttle_hit('ai:' . $id . ':' . $ip, 5, 900, 900);               // par compte et par IP
                olp_throttle_hit('acct:' . $id, 30, 3600, 1800);                      // par compte, toutes IP confondues
            }
            olp_log('échec de connexion (' . $ip . ')');
            usleep(random_int(250000, 600000));
            $err = 'E-mail ou mot de passe incorrect.';
        }
    }

    if ($action === 'lien') {
        $email = olp_txt($_POST['email'] ?? '', 120);
        if (olp_throttle_wait('lien:' . $ip) === 0) {
            olp_throttle_hit('lien:' . $ip, 6, 3600, 3600);
            $id = olp_account_by_email($email);
            if ($id !== null) olp_send_reset($id);
        }
        usleep(random_int(250000, 600000));
        $view = 'lien-envoye';
        $info = MSG_LIEN;
    }

    if ($action === 'definir') {
        $token = is_string($_POST['jeton'] ?? null) ? $_POST['jeton'] : '';
        $id = olp_throttle_wait('jeton:' . $ip) === 0 ? olp_account_by_token($token) : null;
        if ($id === null) {
            olp_throttle_hit('jeton:' . $ip, 10, 900, 900);
            $view = 'oubli';
            $err = 'Ce lien n’est plus valable. Demandez-en un nouveau ci-dessous.';
        } else {
            $p1 = is_string($_POST['mdp'] ?? null) ? $_POST['mdp'] : '';
            $p2 = is_string($_POST['mdp2'] ?? null) ? $_POST['mdp2'] : '';
            $problem = $p1 !== $p2 ? 'Les deux mots de passe ne sont pas identiques.' : olp_pwd_problem($p1, $id);
            if ($problem !== null) {
                $view = 'definir';
                $err = $problem;
            } else {
                olp_set_password($id, $p1);                       // efface aussi le jeton : le lien ne resservira pas
                olp_throttle_clear('ai:' . $id . ':' . $ip);
                olp_throttle_clear('acct:' . $id);
                $acc = olp_accounts()[$id];
                olp_mail($acc['email'], 'Votre mot de passe a été modifié', "Bonjour " . $acc['nom'] . ",\n\nLe mot de passe de votre accès à l'espace admin du site Olivier le plombier vient d'être modifié.\n\nSi ce n'est pas vous, demandez tout de suite un nouveau lien sur " . olp_site_url() . "/login/ et prévenez Cété Studio.\n\n— Le site Olivier le plombier");
                $_SESSION = [];                                    // toute session ouverte dans ce navigateur repart de zéro
                session_regenerate_id(true);
                olp_flash('Mot de passe enregistré. Vous pouvez vous connecter.');
                olp_redirect('/login/');
            }
        }
    }
} else {
    if (isset($_GET['jeton'])) {
        $token = is_string($_GET['jeton']) ? $_GET['jeton'] : '';
        $id = olp_throttle_wait('jeton:' . $ip) === 0 ? olp_account_by_token($token) : null;
        if ($id !== null) {
            $view = 'definir';
        } else {
            olp_throttle_hit('jeton:' . $ip, 10, 900, 900);
            $view = 'oubli';
            $err = 'Ce lien n’est plus valable (il a expiré ou a déjà servi). Demandez-en un nouveau ci-dessous.';
        }
    } elseif (isset($_GET['oubli'])) {
        $view = 'oubli';
    } elseif (olp_user() !== null) {
        olp_redirect('/admin/');
    } elseif (isset($_GET['au-revoir'])) {
        $info = 'Vous êtes déconnecté.';
    }
    $flash = olp_flash();
    if ($flash !== null) $info = $flash;
}

$msg = ($err !== '' ? '<p class="msg msg--err" role="alert">' . h($err) . '</p>' : '')
     . ($info !== '' ? '<p class="msg msg--ok" role="status">' . h($info) . '</p>' : '');
$eye = '<button type="button" class="eye" data-eye aria-label="Afficher le mot de passe" aria-pressed="false"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg></button>';

if ($view === 'login') {
    $title = 'Connexion';
    $form = '<h1>Espace admin</h1><p class="lead">Connectez-vous pour modifier le contenu du site.</p>' . $msg . '
<form method="post" action="/login/" class="stack" autocomplete="on">' . olp_csrf_field() . '<input type="hidden" name="action" value="login">
  <div class="fld"><label for="email">E-mail</label><input id="email" name="email" type="email" inputmode="email" autocomplete="username" required maxlength="120" value="' . h($email) . '"></div>
  <div class="fld"><label for="mdp">Mot de passe</label><div class="pw"><input id="mdp" name="mdp" type="password" autocomplete="current-password" required maxlength="400">' . $eye . '</div></div>
  <button class="btn btn--red" type="submit">Se connecter</button>
</form>
<p class="alt"><a href="/login/?oubli=1">Première connexion ou mot de passe oublié ?</a></p>';
} elseif ($view === 'oubli') {
    $title = 'Recevoir un lien';
    $form = '<h1>Choisir un mot de passe</h1><p class="lead">Indiquez votre adresse e-mail : vous recevrez un lien pour choisir votre mot de passe.</p>' . $msg . '
<form method="post" action="/login/" class="stack">' . olp_csrf_field() . '<input type="hidden" name="action" value="lien">
  <div class="fld"><label for="email">E-mail</label><input id="email" name="email" type="email" inputmode="email" autocomplete="username" required maxlength="120"></div>
  <button class="btn btn--red" type="submit">Recevoir le lien</button>
</form>
<p class="alt"><a href="/login/">Retour à la connexion</a></p>';
} elseif ($view === 'lien-envoye') {
    $title = 'Lien envoyé';
    $form = '<h1>Regardez vos e-mails</h1>' . $msg . '<p class="alt"><a href="/login/">Retour à la connexion</a></p>';
} else {
    $title = 'Choisir un mot de passe';
    $form = '<h1>Choisir un mot de passe</h1><p class="lead">Au moins ' . OLP_PWD_MIN . ' caractères. Une phrase de quelques mots est facile à retenir et difficile à deviner.</p>' . $msg . '
<form method="post" action="/login/" class="stack">' . olp_csrf_field() . '<input type="hidden" name="action" value="definir"><input type="hidden" name="jeton" value="' . h($token) . '">
  <div class="fld"><label for="mdp">Nouveau mot de passe</label><div class="pw"><input id="mdp" name="mdp" type="password" autocomplete="new-password" required minlength="' . OLP_PWD_MIN . '" maxlength="400">' . $eye . '</div></div>
  <div class="fld"><label for="mdp2">Le même, une seconde fois</label><div class="pw"><input id="mdp2" name="mdp2" type="password" autocomplete="new-password" required minlength="' . OLP_PWD_MIN . '" maxlength="400">' . $eye . '</div></div>
  <button class="btn btn--red" type="submit">Enregistrer le mot de passe</button>
</form>';
}

olp_layout($title, '<main class="auth"><a class="auth__logo" href="/" aria-label="Retour au site"><img src="/assets/img/logo-rouge.svg" alt="Olivier le plombier" width="120" height="120"></a><div class="auth__card">' . $form . '</div></main>', 'is-auth');
