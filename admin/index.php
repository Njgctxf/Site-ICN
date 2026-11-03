<?php
require __DIR__ . '/../lib/admin.php';
start_session();
header('X-Frame-Options: SAMEORIGIN');
header("Content-Security-Policy: frame-ancestors 'self'");
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');

$p = $_GET['p'] ?? 'home';
$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

const PAGE_OF = ['site' => 'index', 'hero' => 'index', 'accueil' => 'index', 'a_propos' => 'a-propos', 'ebir' => 'ebir', 'rst' => 'rst',
    'enseignements' => 'enseignements', 'evenements' => 'evenements', 'contact' => 'contact', 'contact_bandeau' => 'index'];

function go(string $to, string $msg = '', string $type = 'ok'): never {
    if ($msg !== '') $_SESSION['flash'] = [$type, $msg];
    header('Location: ' . $to);
    exit;
}

function json_out(array $d, int $code = 200): never {
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($d, JSON_UNESCAPED_UNICODE);
    exit;
}

function csrf_field(): string { return '<input type="hidden" name="csrf" value="' . e($_SESSION['csrf']) . '">'; }

function fr_date(int $t): string {
    $j = ['dimanche', 'lundi', 'mardi', 'mercredi', 'jeudi', 'vendredi', 'samedi'][(int)date('w', $t)];
    $m = ['janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre'][(int)date('n', $t) - 1];
    return "$j " . date('j', $t) . " $m " . date('Y', $t);
}

function alert_box(string $type, string $msg): string {
    return '<div class="flash ' . e($type) . '">' . ui_icon($type === 'err' ? 'alert' : 'check') . '<span>' . e($msg) . '</span></div>';
}

// ---------- première installation ----------
if (!config()) {
    $code = setup_code();
    $err = '';
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        check_csrf();
        $user = trim((string)($_POST['user'] ?? ''));
        $pw = (string)($_POST['pw'] ?? '');
        if (!hash_equals($code, strtoupper(trim((string)($_POST['code'] ?? ''))))) $err = 'Code d\'installation incorrect.';
        elseif (!preg_match('/^[\w.@-]{3,40}$/u', $user)) $err = 'L\'identifiant doit faire 3 à 40 caractères (lettres, chiffres, . - _ @).';
        elseif (mb_strlen($pw) < 10) $err = 'Le mot de passe doit faire au moins 10 caractères.';
        elseif ($pw !== ($_POST['pw2'] ?? '')) $err = 'Les deux mots de passe ne correspondent pas.';
        else {
            write_config($user, $pw);
            unlink(DATA . '/setup-code.txt');
            session_regenerate_id(true);
            $_SESSION['ok'] = true;
            go('./', 'Identifiants créés. Bienvenue dans le tableau de bord.');
        }
    }
    auth_page('Créer vos identifiants', 'Première connexion : choisissez l\'identifiant et le mot de passe du tableau de bord. Le code d\'installation se trouve dans le fichier data/setup-code.txt sur le serveur.',
        ($err ? alert_box('err', $err) : '')
        . '<label>Code d\'installation<input name="code" required autocomplete="off"></label>
<label>Identifiant<input name="user" required autocomplete="username" value="' . e($_POST['user'] ?? '') . '"></label>
<label>Mot de passe <small>10 caractères minimum</small><input type="password" name="pw" required minlength="10" autocomplete="new-password"></label>
<label>Confirmer le mot de passe<input type="password" name="pw2" required minlength="10" autocomplete="new-password"></label>
<button class="b big">Créer et entrer</button>');
}

// ---------- connexion ----------
if ($p === 'logout') {
    $_SESSION = [];
    session_destroy();
    go('./');
}
if (!logged_in()) {
    $err = '';
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        check_csrf();
        if (too_many_attempts()) $err = 'Trop d\'essais. Réessayez dans 10 minutes.';
        elseif (check_login((string)($_POST['user'] ?? ''), (string)($_POST['pw'] ?? ''))) {
            record_attempt(true);
            session_regenerate_id(true);
            $_SESSION['ok'] = true;
            go('./');
        } else {
            record_attempt(false);
            sleep(1);
            $err = 'Identifiant ou mot de passe incorrect.';
        }
    }
    auth_page('Connexion', 'Connectez-vous pour gérer le contenu du site.',
        ($err ? alert_box('err', $err) : '')
        . '<label>Identifiant<input name="user" required autofocus autocomplete="username" value="' . e($_POST['user'] ?? '') . '"></label>
<label>Mot de passe<input type="password" name="pw" required autocomplete="current-password"></label>
<button class="b big">Se connecter</button>');
}

// ---------- actions ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $act = $_POST['act'] ?? '';
    try {
        if ($act === 'save') {
            $sec = (string)($_POST['section'] ?? '');
            if (!isset(SECTIONS[$sec])) throw new RuntimeException('Section inconnue.');
            $c = load_content();
            $data = json_decode((string)($_POST['data'] ?? ''), true);
            if (!is_array($data)) throw new RuntimeException('Données illisibles.');
            $c[$sec] = clean($data, $c[$sec], $sec, '');
            save_content($c);
            go('?p=' . $sec, 'Modifications enregistrées et publiées sur le site.');
        }
        if ($act === 'upload') {
            $names = [];
            $files = $_FILES['files'] ?? null;
            if (!$files) throw new RuntimeException('Aucun fichier reçu.');
            foreach ((array)$files['name'] as $i => $n) {
                $names[] = store_upload(['name' => $n, 'tmp_name' => $files['tmp_name'][$i], 'error' => $files['error'][$i], 'size' => $files['size'][$i]]);
            }
            if (!empty($_POST['ajax'])) json_out(['files' => $names]);
            go('?p=media', count($names) . ' image(s) ajoutée(s).');
        }
        if ($act === 'delete_media') {
            $f = basename((string)($_POST['file'] ?? ''));
            $use = media_usage(load_content());
            if (!isset($use[$f])) throw new RuntimeException('Fichier introuvable.');
            if ($use[$f] > 0 || $f === load_content()['site']['logo']) throw new RuntimeException('Cette image est utilisée sur le site : retirez-la d\'abord des pages.');
            unlink(MEDIA . '/' . $f);
            go('?p=media', 'Image supprimée.');
        }
        if ($act === 'restore') {
            $f = basename((string)($_POST['file'] ?? ''));
            $path = BACKUPS . '/' . $f;
            if (!preg_match('/^content-\d{8}-\d{6}\.json$/', $f) || !is_file($path)) throw new RuntimeException('Sauvegarde introuvable.');
            save_content(json_decode(file_get_contents($path), true, 512, JSON_THROW_ON_ERROR));
            go('?p=backups', 'Version restaurée et publiée.');
        }
        if ($act === 'password') {
            if (!password_verify((string)($_POST['old'] ?? ''), config()['hash'])) throw new RuntimeException('Mot de passe actuel incorrect.');
            $user = trim((string)($_POST['user'] ?? ''));
            if (!preg_match('/^[\w.@-]{3,40}$/u', $user)) throw new RuntimeException('L\'identifiant doit faire 3 à 40 caractères (lettres, chiffres, . - _ @).');
            $pw = (string)($_POST['pw'] ?? '');
            if ($pw === '') $pw = (string)$_POST['old'];
            elseif (mb_strlen($pw) < 10) throw new RuntimeException('Le nouveau mot de passe doit faire au moins 10 caractères.');
            elseif ($pw !== ($_POST['pw2'] ?? '')) throw new RuntimeException('Les deux mots de passe ne correspondent pas.');
            write_config($user, $pw);
            go('?p=password', 'Identifiants mis à jour.');
        }
        throw new RuntimeException('Action inconnue.');
    } catch (Throwable $ex) {
        if (!empty($_POST['ajax'])) json_out(['error' => $ex->getMessage()], 400);
        go($_SERVER['REQUEST_URI'], $ex->getMessage(), 'err');
    }
}

if ($p === 'media' && isset($_GET['json'])) json_out(['files' => media_files()]);

// ---------- pages ----------
$c = load_content();
$user = config()['user'] ?? 'admin';
$title = 'Tableau de bord';
$crumb = 'Vue d\'ensemble';
$pageLink = '../index.html';
ob_start();

if ($p === 'home') {
    $evs = $c['evenements']['liste'];
    $withPage = count(array_filter($evs, fn($x) => !empty($x['page'])));
    $stats = [
        ['hero', count($c['hero']['slides']), 'Slides dans le hero', '?p=hero'],
        ['evenements', count($evs), "Événements · $withPage avec page", '?p=evenements'],
        ['enseignements', count($c['enseignements']['videos']), 'Vidéos YouTube', '?p=enseignements'],
        ['media', count(media_files()), 'Images dans la bibliothèque', '?p=media'],
    ];
    echo '<section class="welcome">
  <div><span class="eyebrow">' . e(ucfirst(fr_date(time()))) . '</span><h1>Bonjour, ' . e($user) . '</h1><p>Modifiez les textes, les images et les événements du site. Chaque enregistrement est publié immédiatement.</p>
  <div class="welcome-acts"><a class="b gold" href="?p=evenements">' . ui_icon('plus') . 'Gérer les événements</a><a class="b glass" href="../index.html" target="_blank" rel="noopener">' . ui_icon('external') . 'Voir le site</a></div></div>
  <img src="../' . img($c['site']['logo']) . '" alt="">
</section>
<div class="stats">';
    foreach ($stats as [$ic, $n, $l, $h]) echo '<a class="stat" href="' . $h . '"><span class="sico">' . ui_icon($ic) . '</span><b>' . $n . '</b><span>' . e($l) . '</span></a>';
    echo '</div>
<div class="cols">
  <section class="panel"><div class="ph"><h2>Pages du site</h2><span>Cliquez pour modifier</span></div><div class="pages">';
    foreach (SECTIONS as $k => [$t, $d]) echo '<a class="pg" href="?p=' . $k . '"><span class="pico">' . ui_icon($k) . '</span><span class="pt"><b>' . e($t) . '</b><small>' . e($d) . '</small></span>' . ui_icon('chevron') . '</a>';
    echo '</div></section>
  <div class="aside">
    <section class="panel"><div class="ph"><h2>Événements récents</h2><a href="?p=evenements">Tout voir</a></div><div class="evlist">';
    foreach (array_slice($evs, 0, 5) as $ev) {
        echo '<a href="?p=evenements" class="evrow"><img src="../' . img($ev['image']) . '" alt=""><span><b>' . e($ev['titre']) . '</b><small>' . e($ev['date'] !== '' ? $ev['date'] : $ev['categorie']) . '</small></span></a>';
    }
    echo '</div></section>
    <section class="panel"><div class="ph"><h2>Raccourcis</h2></div><div class="quick">
      <a href="?p=media">' . ui_icon('media') . 'Ajouter des images</a>
      <a href="?p=hero">' . ui_icon('hero') . 'Changer les slides</a>
      <a href="?p=backups">' . ui_icon('backups') . 'Revenir à une version</a>
    </div><p class="last">Dernière publication : ' . e(fr_date(filemtime(CONTENT)) . ' à ' . date('H\hi', filemtime(CONTENT))) . '</p></section>
  </div>
</div>';
} elseif (isset(SECTIONS[$p])) {
    [$title, $desc] = SECTIONS[$p];
    $crumb = 'Pages du site';
    $pageLink = '../' . PAGE_OF[$p] . '.html';
    $ctx = ['categories' => $c['evenements']['categories'], 'parent' => $p];
    $inner = '';
    foreach ($c[$p] as $k => $v) $inner .= field($k, $v, $ctx);
    echo '<div class="head"><span class="hico">' . ui_icon($p) . '</span><div><h1>' . e($title) . '</h1><p>' . e($desc) . '</p></div></div>
<nav class="jump" aria-label="Aller à"></nav>
<form method="post" id="editor" data-section="' . e($p) . '">
  ' . csrf_field() . '<input type="hidden" name="act" value="save"><input type="hidden" name="section" value="' . e($p) . '"><input type="hidden" name="data">
  <div class="root" data-t="obj">' . $inner . '</div>
  <div class="savebar"><span class="dirty">' . ui_icon('alert') . 'Modifications non enregistrées</span><a class="b ghost" href="' . $pageLink . '" target="_blank" rel="noopener">' . ui_icon('external') . 'Voir la page</a><button class="b">' . ui_icon('check') . 'Enregistrer et publier</button></div>
</form>';
} elseif ($p === 'media') {
    $title = 'Images';
    $crumb = 'Outils';
    $use = media_usage($c);
    $files = media_files();
    echo '<div class="head"><span class="hico">' . ui_icon('media') . '</span><div><h1>Images</h1><p>' . count($files) . ' images. Ajoutez-en ici, puis choisissez-les dans les pages.</p></div></div>
<form method="post" enctype="multipart/form-data" class="upload">
  ' . csrf_field() . '<input type="hidden" name="act" value="upload">
  <label class="drop"><input type="file" name="files[]" accept="image/jpeg,image/png,image/webp,image/gif" multiple required><span class="dico">' . ui_icon('upload') . '</span><b>Glissez vos images ici</b><span>ou cliquez pour les choisir · JPG, PNG, WEBP · 10 Mo max · les grandes photos sont réduites automatiquement</span></label>
  <button class="b">' . ui_icon('upload') . 'Envoyer</button>
</form>
<div class="toolbar"><label class="search">' . ui_icon('search') . '<input type="search" id="mfilter" placeholder="Rechercher une image…"></label></div>
<div class="mgrid">';
    foreach ($files as $f) {
        $n = $use[$f] ?? 0;
        echo '<div class="m" data-name="' . e($f) . '"><div class="mimg"><img src="../' . img($f) . '" alt="" loading="lazy"><span class="tag ' . ($n ? 'on' : '') . '">' . ($n ? 'Utilisée' : 'Libre') . '</span></div><div class="mi"><span title="' . e($f) . '">' . e($f) . '</span><small>' . ($n ? 'Utilisée ' . $n . ' fois' : 'Non utilisée') . '</small>'
            . ($n || $f === $c['site']['logo'] ? '' : '<form method="post" onsubmit="return confirm(\'Supprimer définitivement cette image ?\')">' . csrf_field() . '<input type="hidden" name="act" value="delete_media"><input type="hidden" name="file" value="' . e($f) . '"><button class="b link danger">' . ui_icon('trash') . 'Supprimer</button></form>')
            . '</div></div>';
    }
    echo '</div>';
} elseif ($p === 'backups') {
    $title = 'Historique';
    $crumb = 'Outils';
    $b = backups();
    echo '<div class="head"><span class="hico">' . ui_icon('backups') . '</span><div><h1>Historique des versions</h1><p>Une copie est gardée avant chaque enregistrement (les 30 dernières). Restaurer remet le site dans l\'état choisi.</p></div></div>';
    if (!$b) echo '<div class="empty">' . ui_icon('backups') . '<b>Aucune version pour l\'instant</b><span>Elles apparaîtront après votre premier enregistrement.</span></div>';
    echo '<div class="timeline">';
    foreach ($b as $i => $f) {
        $n = basename($f);
        preg_match('/(\d{4})(\d{2})(\d{2})-(\d{2})(\d{2})/', $n, $m);
        $t = mktime((int)$m[4], (int)$m[5], 0, (int)$m[2], (int)$m[3], (int)$m[1]);
        echo '<div class="tl"><span class="dot"></span><div class="tlc"><b>' . e(ucfirst(fr_date($t))) . '</b><small>à ' . "$m[4]h$m[5]" . ($i === 0 ? ' · version précédant la dernière modification' : '') . '</small></div><form method="post" onsubmit="return confirm(\'Restaurer cette version ? Le site sera remplacé.\')">' . csrf_field() . '<input type="hidden" name="act" value="restore"><input type="hidden" name="file" value="' . e($n) . '"><button class="b ghost">' . ui_icon('backups') . 'Restaurer</button></form></div>';
    }
    echo '</div>';
} elseif ($p === 'password') {
    $title = 'Identifiants';
    $crumb = 'Outils';
    echo '<div class="head"><span class="hico">' . ui_icon('password') . '</span><div><h1>Identifiants de connexion</h1><p>Modifiez l\'identifiant ou le mot de passe du tableau de bord.</p></div></div>
<form method="post" class="panel narrow">' . csrf_field() . '<input type="hidden" name="act" value="password">
<label>Identifiant<input name="user" required value="' . e($user) . '" autocomplete="username"></label>
<label>Nouveau mot de passe <small>laisser vide pour le garder · 10 caractères minimum</small><input type="password" name="pw" minlength="10" autocomplete="new-password"></label>
<label>Confirmer le nouveau mot de passe<input type="password" name="pw2" minlength="10" autocomplete="new-password"></label>
<hr>
<label>Mot de passe actuel <small>pour confirmer</small><input type="password" name="old" required autocomplete="current-password"></label>
<button class="b">' . ui_icon('check') . 'Enregistrer</button></form>';
} else {
    http_response_code(404);
    echo '<div class="empty">' . ui_icon('alert') . '<b>Page introuvable</b><a class="b" href="./">Retour au tableau de bord</a></div>';
}
$body = ob_get_clean();

$link = fn($key, $label, $href) => '<a href="' . $href . '"' . ($p === $key ? ' class="on" aria-current="page"' : '') . '>' . ui_icon($key) . '<span>' . e($label) . '</span></a>';
$nav = $link('home', 'Vue d\'ensemble', './') . '<span class="grp">Pages du site</span>';
foreach (SECTIONS as $k => [$t]) $nav .= $link($k, $t, '?p=' . $k);
$nav .= '<span class="grp">Outils</span>' . $link('media', 'Images', '?p=media') . $link('backups', 'Historique', '?p=backups') . $link('password', 'Identifiants', '?p=password');
?><!doctype html>
<html lang="fr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="robots" content="noindex,nofollow">
<title><?= e($title) ?> – Admin ICN</title>
<link rel="icon" href="../<?= img($c['site']['logo']) ?>">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Geist:wght@400;500;600;700&family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="admin.css">
</head>
<body data-csrf="<?= e($_SESSION['csrf']) ?>">
<aside class="side">
  <a class="logo" href="./"><img src="../<?= img($c['site']['logo']) ?>" alt=""><span><?= e($c['site']['nom']) ?><small>Tableau de bord</small></span></a>
  <nav><?= $nav ?></nav>
  <div class="me"><span class="av"><?= e(mb_strtoupper(mb_substr($user, 0, 1))) ?></span><span class="mn"><b><?= e($user) ?></b><small>Administrateur</small></span><a href="?p=logout" class="ic" title="Déconnexion" aria-label="Déconnexion"><?= ui_icon('logout') ?></a></div>
</aside>
<div class="scrim"></div>
<div class="shell">
  <header class="topbar">
    <button class="ic menu-t" aria-label="Menu"><?= ui_icon('menu') ?></button>
    <div class="crumbs"><span><?= e($crumb) ?></span><?= ui_icon('chevron') ?><b><?= e($title) ?></b></div>
    <a class="b ghost sm" href="<?= e($pageLink) ?>" target="_blank" rel="noopener"><?= ui_icon('external') ?><span>Voir le site</span></a>
  </header>
  <main class="main">
<?php if ($flash) echo alert_box($flash[0], $flash[1]); ?>
<?= $body ?>
  </main>
</div>
<template id="tile-tools"><button type="button" class="ic left" title="Avant"><?= ui_icon('left') ?></button><button type="button" class="ic del" title="Retirer"><?= ui_icon('close') ?></button></template>
<div class="modal" id="media" hidden>
  <div class="mbox">
    <div class="mhead"><b>Choisir une image</b><label class="b ghost sm up"><?= ui_icon('upload') ?>Envoyer<input type="file" accept="image/jpeg,image/png,image/webp,image/gif" multiple hidden></label><button type="button" class="ic close" aria-label="Fermer"><?= ui_icon('close') ?></button></div>
    <label class="search msearchw"><?= ui_icon('search') ?><input type="search" class="msearch" placeholder="Rechercher par nom…"></label>
    <div class="mlist"></div>
    <div class="mfoot"><span class="msel"></span><button type="button" class="b ok" disabled>Utiliser</button></div>
  </div>
</div>
<script src="admin.js"></script>
</body>
</html>
<?php
function auth_page(string $title, string $intro, string $form): never {
    $c = load_content();
    $logo = '../' . img($c['site']['logo']);
    echo '<!doctype html><html lang="fr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow"><title>' . e($title) . ' – Admin ICN</title>
<link rel="icon" href="' . $logo . '"><link href="https://fonts.googleapis.com/css2?family=Geist:wght@400;500;600;700&family=Inter:wght@400;500;600&display=swap" rel="stylesheet"><link rel="stylesheet" href="admin.css"></head>
<body class="auth">
<section class="brandside"><div class="bs-in"><img src="' . $logo . '" alt=""><h2>' . e($c['site']['nom']) . '</h2><p>' . e($c['site']['slogan']) . '</p><ul><li>' . ui_icon('check') . 'Textes, images et événements</li><li>' . ui_icon('check') . 'Publication immédiate</li><li>' . ui_icon('check') . 'Historique des versions</li></ul></div></section>
<section class="formside"><form method="post" class="authbox"><span class="eyebrow">Tableau de bord</span><h1>' . e($title) . '</h1><p>' . e($intro) . '</p>' . csrf_field() . $form . '<a class="back" href="../index.html">' . ui_icon('left') . 'Retour au site</a></form></section>
</body></html>';
    exit;
}
