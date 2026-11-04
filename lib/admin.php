<?php
// Outils du tableau de bord : stockage, authentification, médias et rendu des formulaires.

require_once __DIR__ . '/render.php';
date_default_timezone_set('Africa/Abidjan');

define('ROOT', dirname(__DIR__));
define('DATA', ROOT . '/data');
define('CONTENT', DATA . '/content.json');
define('MEDIA', ROOT . '/img/p');
define('BACKUPS', DATA . '/backups');
const MAX_UPLOAD = 10 * 1024 * 1024;
const IMG_KEYS = ['image', 'logo', 'pastille_image'];
const IMG_LIST_KEYS = ['images', 'galerie', 'bande_photos'];
const ICON_KEYS = ['icone', 'pastille_icone'];
const LONG_KEYS = ['seo_description', 'texte', 'reponse', 'intro', 'sous_titre', 'pied_texte', 'adresse', 'adresse_courte', 'newsletter'];

const SECTIONS = [
    'site' => ['Infos générales', 'Nom, coordonnées, logo, pied de page'],
    'hero' => ['Slider d\'accueil', 'Les slides qui défilent en haut de l\'accueil'],
    'accueil' => ['Accueil', 'Qui sommes-nous, formations, RST, ambassades'],
    'a_propos' => ['À propos', 'Vision, forces, ambassades, galerie, témoignages'],
    'ebir' => ['EBIR', 'École, formations, partenaires, FAQ, galerie'],
    'rst' => ['RST', 'Retraite, transformation, FAQ, galerie'],
    'enseignements' => ['Enseignements', 'Vidéos YouTube et direct'],
    'evenements' => ['Événements', 'Ajouter, modifier ou retirer un événement'],
    'contact' => ['Contact', 'Page contact et sujets du formulaire'],
    'contact_bandeau' => ['Bandeau « Parlons de votre appel »', 'Bloc en bas de chaque page'],
];

const LABELS = [
    'nom' => 'Nom', 'slogan' => 'Slogan', 'email' => 'E-mail (newsletter)', 'email_contact' => 'E-mail de contact',
    'telephone' => 'Téléphone', 'telephone2' => 'Téléphone 2', 'adresse' => 'Adresse complète', 'adresse_courte' => 'Adresse (pied de page)',
    'carte' => 'Lieu affiché sur la carte Google', 'logo' => 'Logo', 'pied_texte' => 'Texte du pied de page', 'newsletter' => 'Texte de la newsletter',
    'bouton_nav' => 'Bouton du menu', 'seo_titre' => 'Titre Google (page de l’accueil)', 'seo_description' => 'Description Google (page de l’accueil)',
    'facebook' => 'Lien de la page Facebook', 'youtube' => 'Lien de la chaîne YouTube', 'google_verification' => 'Code de vérification Google Search Console',
    'etiquette' => 'Petite étiquette', 'titre' => 'Titre', 'texte' => 'Texte', 'image' => 'Image',
    'bouton' => 'Texte du bouton', 'points' => 'Points', 'cartes' => 'Cartes', 'icone' => 'Icône', 'slides' => 'Slides',
    'ligne1' => 'Titre – ligne 1', 'ligne2' => 'Titre – ligne 2 (en or)', 'sous_titre' => 'Sous-titre', 'bouton1' => 'Bouton principal',
    'lien1' => 'Lien du bouton principal', 'bouton2' => 'Bouton secondaire (vide = masqué)', 'lien2' => 'Lien du bouton secondaire',
    'onglet' => 'Nom de l\'onglet', 'onglet_sous' => 'Sous-titre de l\'onglet', 'pastille_titre' => 'Pastille – titre (vide = pas de pastille)',
    'pastille_sous' => 'Pastille – sous-titre', 'pastille_image' => 'Pastille – photo', 'pastille_icone' => 'Pastille – icône (si pas de photo)',
    'qui' => 'Qui sommes-nous', 'formations' => 'Nos formations', 'rst' => 'RST', 'evenements' => 'Événements', 'ambassades' => 'Ambassades',
    'onglets' => 'Onglets', 'ancre' => 'Ancre (identifiant du lien)', 'intro' => 'Texte du bandeau', 'vision' => 'Notre vision',
    'chiffre' => 'Grand chiffre', 'chiffre_texte' => 'Texte du chiffre', 'forces' => 'Nos forces', 'barres' => 'Barres de progression',
    'libelle' => 'Libellé', 'pourcentage' => 'Pourcentage', 'liste' => 'Liste', 'bande_photos' => 'Bande de photos',
    'galerie' => 'Galerie', 'images' => 'Images', 'temoignages' => 'Témoignages', 'role' => 'Rôle', 'ecole' => 'L\'école',
    'partenaires' => 'Partenaires', 'apprentissage' => 'Apprentissage', 'faq' => 'FAQ', 'questions' => 'Questions',
    'question' => 'Question', 'reponse' => 'Réponse', 'defilant' => 'Texte défilant', 'retraite' => 'La retraite',
    'retraites' => 'Nos retraites', 'transformation' => 'Transformation', 'presentation' => 'Présentation',
    'videos_titre' => 'Titre de la liste de vidéos', 'videos' => 'Vidéos', 'lien_youtube' => 'Lien YouTube', 'direct' => 'En direct',
    'categories' => 'Catégories (filtres)', 'categorie' => 'Catégorie', 'date' => 'Date', 'page' => 'Créer une page détail',
    'slug' => 'Adresse de la page (vide = automatique)', 'infos' => 'Infos pratiques', 'valeur' => 'Valeur',
    'formulaire_etiquette' => 'Étiquette du formulaire', 'formulaire_titre' => 'Titre du formulaire', 'sujets' => 'Sujets du formulaire',
];

const HINTS = [
    'lien1' => 'Exemples : ebir.html · rst.html#inscription · contact.html · enseignements.html#videos',
    'lien2' => 'Exemples : ebir.html · rst.html#inscription · contact.html',
    'lien_youtube' => 'Collez le lien de la vidéo, par exemple https://youtu.be/XXXXXXXXXXX',
    'page' => 'Cochez pour que la carte ouvre une page avec le texte complet (le texte doit être rempli).',
    'carte' => 'Ce qu\'on taperait dans Google Maps, par exemple : Bingerville, Côte d\'Ivoire',
    'ancre' => 'Sans espace ni accent. Sert aux liens « Voir nos programmes ».',
    'pourcentage' => 'Entre 0 et 100',
];

/** Modèles pour ajouter un élément à une liste vide. */
const BLANKS = [
    'slides' => ['etiquette' => '', 'ligne1' => '', 'ligne2' => '', 'icone' => 'calendrier', 'sous_titre' => '', 'bouton1' => 'En savoir plus', 'lien1' => 'index.html', 'bouton2' => '', 'lien2' => '', 'image' => '', 'onglet' => '', 'onglet_sous' => '', 'pastille_titre' => '', 'pastille_sous' => '', 'pastille_image' => '', 'pastille_icone' => 'flame'],
    'cartes' => ['icone' => 'book', 'image' => '', 'titre' => '', 'texte' => ''],
    'questions' => ['question' => '', 'reponse' => ''],
    'videos' => ['lien_youtube' => '', 'titre' => ''],
    'infos' => ['libelle' => '', 'valeur' => ''],
    'barres' => ['libelle' => '', 'pourcentage' => 50],
    'temoignages' => ['texte' => '', 'nom' => '', 'role' => '', 'image' => ''],
    'partenaires' => ['etiquette' => '', 'titre' => '', 'texte' => '', 'image' => ''],
    'onglets' => ['onglet' => '', 'image' => '', 'titre' => '', 'texte' => '', 'points' => [], 'ancre' => ''],
    'evenements/liste' => ['titre' => '', 'categorie' => '', 'date' => '', 'image' => '', 'page' => false, 'slug' => '', 'texte' => '', 'infos' => []],
    'temoignages/liste' => ['texte' => '', 'nom' => '', 'role' => '', 'image' => ''],
    'ambassades/liste' => ['ancre' => '', 'etiquette' => '', 'titre' => '', 'texte' => '', 'image' => '', 'points' => []],
];

function blank_for(string $key, string $parent) { return BLANKS["$parent/$key"] ?? BLANKS[$key] ?? ''; }

// ---------- stockage ----------
function load_content(): array { return json_decode(file_get_contents(CONTENT), true, 512, JSON_THROW_ON_ERROR); }

function save_content(array $c): void {
    if (!is_dir(BACKUPS)) mkdir(BACKUPS, 0755, true);
    copy(CONTENT, BACKUPS . '/content-' . date('Ymd-His') . '.json');
    $old = glob(BACKUPS . '/content-*.json');
    rsort($old);
    foreach (array_slice($old, 30) as $f) unlink($f);
    $tmp = CONTENT . '.tmp';
    file_put_contents($tmp, json_encode($c, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), LOCK_EX);
    rename($tmp, CONTENT);
    build_site(ROOT, $c);
}

function backups(): array {
    $f = glob(BACKUPS . '/content-*.json') ?: [];
    rsort($f);
    return $f;
}

// ---------- authentification ----------
function start_session(): void {
    session_name('icn_admin');
    session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax', 'secure' => !empty($_SERVER['HTTPS']), 'path' => '/']);
    session_start();
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
}

function config(): ?array { return is_file(DATA . '/config.php') ? include DATA . '/config.php' : null; }

function write_config(string $user, string $password): void {
    $cfg = ['user' => $user, 'hash' => password_hash($password, PASSWORD_DEFAULT)];
    file_put_contents(DATA . '/config.php', '<?php return ' . var_export($cfg, true) . ";\n", LOCK_EX);
}

function setup_code(): string {
    $f = DATA . '/setup-code.txt';
    if (!is_file($f)) file_put_contents($f, strtoupper(bin2hex(random_bytes(4))));
    return trim(file_get_contents($f));
}

function logged_in(): bool { return !empty($_SESSION['ok']); }

/** Vérifie identifiant + mot de passe (comparaison de l'identifiant sans tenir compte de la casse). */
function check_login(string $user, string $pw): bool {
    $cfg = config();
    $okUser = hash_equals(mb_strtolower($cfg['user'] ?? ''), mb_strtolower(trim($user)));
    return password_verify($pw, $cfg['hash']) && $okUser;
}

/** Icônes de l'interface (trait, couleur héritée). */
function ui_icon(string $n): string {
    $p = [
        'grid' => '<rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/>',
        'site' => '<circle cx="12" cy="12" r="9"/><path d="M12 8h.01M11 12h1v4h1"/>',
        'hero' => '<rect x="3" y="5" width="18" height="12" rx="2"/><path d="M7 21h10M9 9l3 2-3 2z"/>',
        'accueil' => '<path d="M3 11l9-7 9 7v9a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1z"/>',
        'a_propos' => '<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20c.8-3.5 3.4-5.5 6.5-5.5s5.7 2 6.5 5.5M16 4.5a3.5 3.5 0 0 1 0 7M18.5 14.8c1.6.8 2.6 2.6 3 5.2"/>',
        'ebir' => '<path d="M2 9l10-5 10 5-10 5zM6 11.5V16c0 1.5 3 3 6 3s6-1.5 6-3v-4.5M22 9v6"/>',
        'rst' => '<path d="M12 3c1 3.5 5 5.5 5 10a5 5 0 0 1-10 0c0-2 1-3 2-4 .3 1.5 1 2 2 2 0-3-.5-5 1-8z"/>',
        'enseignements' => '<rect x="2" y="5" width="20" height="14" rx="3"/><path d="M10 9.5v5l4.5-2.5z"/>',
        'evenements' => '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18M8 3v4M16 3v4M8 14h3"/>',
        'contact' => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 7l9 6 9-6"/>',
        'contact_bandeau' => '<path d="M4 10v4a1 1 0 0 0 1 1h3l6 4V5L8 9H5a1 1 0 0 0-1 1zM18 9a4 4 0 0 1 0 6"/>',
        'media' => '<rect x="3" y="4" width="18" height="16" rx="2"/><circle cx="9" cy="10" r="2"/><path d="M21 16l-5-5-9 9"/>',
        'backups' => '<path d="M3 12a9 9 0 1 0 3-6.7L3 8M3 3v5h5M12 7v5l3 2"/>',
        'password' => '<circle cx="8" cy="15" r="4"/><path d="M11 12l9-9M16 7l3 3M14 9l2 2"/>',
        'logout' => '<path d="M15 4h4a1 1 0 0 1 1 1v14a1 1 0 0 1-1 1h-4M10 16l-4-4 4-4M6 12h11"/>',
        'external' => '<path d="M14 4h6v6M20 4l-9 9M18 14v5a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V7a1 1 0 0 1 1-1h5"/>',
        'arrow' => '<path d="M5 12h14M13 6l6 6-6 6"/>',
        'check' => '<path d="M5 12.5l4.5 4.5L19 7"/>',
        'alert' => '<circle cx="12" cy="12" r="9"/><path d="M12 7.5v5.5M12 16.5h.01"/>',
        'upload' => '<path d="M12 16V4M7 9l5-5 5 5M4 16v3a1 1 0 0 0 1 1h14a1 1 0 0 0 1-1v-3"/>',
        'menu' => '<path d="M4 7h16M4 12h16M4 17h16"/>',
        'close' => '<path d="M6 6l12 12M18 6L6 18"/>',
        'up' => '<path d="M12 19V5M6 11l6-6 6 6"/>',
        'down' => '<path d="M12 5v14M6 13l6 6 6-6"/>',
        'left' => '<path d="M19 12H5M11 6l-6 6 6 6"/>',
        'copy' => '<rect x="8" y="8" width="12" height="12" rx="2"/><path d="M16 8V5a1 1 0 0 0-1-1H5a1 1 0 0 0-1 1v10a1 1 0 0 0 1 1h3"/>',
        'trash' => '<path d="M4 7h16M10 11v6M14 11v6M6 7l1 13h10l1-13M9 7V4h6v3"/>',
        'plus' => '<path d="M12 5v14M5 12h14"/>',
        'search' => '<circle cx="11" cy="11" r="7"/><path d="M20 20l-3.5-3.5"/>',
        'user' => '<circle cx="12" cy="8" r="4"/><path d="M4 21c1-4 4-6 8-6s7 2 8 6"/>',
        'chevron' => '<path d="M9 6l6 6-6 6"/>',
    ][$n === 'home' ? 'grid' : $n] ?? '';
    return '<svg class="i" viewBox="0 0 24 24" aria-hidden="true">' . $p . '</svg>';
}

function check_csrf(): void {
    $t = $_POST['csrf'] ?? $_SERVER['HTTP_X_CSRF'] ?? '';
    if (!hash_equals($_SESSION['csrf'], (string)$t)) { http_response_code(400); exit('Jeton de sécurité invalide. Rechargez la page.'); }
}

function throttle_file(): string { return DATA . '/login-throttle.json'; }

function too_many_attempts(): bool {
    $d = is_file(throttle_file()) ? json_decode(file_get_contents(throttle_file()), true) : [];
    $ip = $_SERVER['REMOTE_ADDR'] ?? '?';
    return isset($d[$ip]) && $d[$ip]['n'] >= 5 && time() - $d[$ip]['t'] < 600;
}

function record_attempt(bool $ok): void {
    $d = is_file(throttle_file()) ? json_decode(file_get_contents(throttle_file()), true) : [];
    $ip = $_SERVER['REMOTE_ADDR'] ?? '?';
    if ($ok) unset($d[$ip]);
    else $d[$ip] = ['n' => (time() - ($d[$ip]['t'] ?? 0) < 600 ? ($d[$ip]['n'] ?? 0) : 0) + 1, 't' => time()];
    file_put_contents(throttle_file(), json_encode($d), LOCK_EX);
}

// ---------- médias ----------
function media_files(): array {
    $f = [];
    foreach (glob(MEDIA . '/*') as $p) {
        if (preg_match('/\.(jpe?g|png|webp|gif)$/i', $p)) $f[] = basename($p);
    }
    usort($f, fn($a, $b) => filemtime(MEDIA . "/$b") <=> filemtime(MEDIA . "/$a"));
    return $f;
}

function media_usage(array $c): array {
    $json = json_encode($c, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    $u = [];
    foreach (media_files() as $f) $u[$f] = substr_count($json, '"' . $f . '"');
    return $u;
}

/** Enregistre une image envoyée ; renvoie le nom du fichier ou lève une exception. */
function store_upload(array $file): string {
    if ($file['error'] !== UPLOAD_ERR_OK) throw new RuntimeException('Envoi échoué (code ' . $file['error'] . ').');
    if ($file['size'] > MAX_UPLOAD) throw new RuntimeException('Image trop lourde (10 Mo maximum).');
    $info = @getimagesize($file['tmp_name']);
    $ext = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif'][$info['mime'] ?? ''] ?? null;
    if (!$ext) throw new RuntimeException('Format non accepté (JPG, PNG, WEBP ou GIF).');
    $base = slugify(pathinfo($file['name'], PATHINFO_FILENAME));
    $name = "$base.$ext";
    for ($k = 2; is_file(MEDIA . "/$name"); $k++) $name = "$base-$k.$ext";
    if (!move_uploaded_file($file['tmp_name'], MEDIA . "/$name")) throw new RuntimeException('Impossible d\'enregistrer le fichier.');
    shrink(MEDIA . "/$name", $info);
    return $name;
}

/** Réduit les très grandes photos à 2000 px de large pour garder le site léger. */
function shrink(string $path, array $info): void {
    [$w, $h] = $info;
    if ($w <= 2000 || !function_exists('imagecreatetruecolor')) return;
    $load = ['image/jpeg' => 'imagecreatefromjpeg', 'image/png' => 'imagecreatefrompng', 'image/webp' => 'imagecreatefromwebp'][$info['mime']] ?? null;
    if (!$load || !function_exists($load)) return;
    $src = $load($path);
    $nh = (int)round($h * 2000 / $w);
    $dst = imagecreatetruecolor(2000, $nh);
    imagealphablending($dst, false);
    imagesavealpha($dst, true);
    imagecopyresampled($dst, $src, 0, 0, 0, 0, 2000, $nh, $w, $h);
    match ($info['mime']) {
        'image/jpeg' => imagejpeg($dst, $path, 85),
        'image/png' => imagepng($dst, $path, 8),
        'image/webp' => imagewebp($dst, $path, 85),
    };
}

// ---------- nettoyage des données reçues ----------
/** Garde la forme de $model : chaînes nettoyées, images existantes, nombres bornés. */
function clean($value, $model, string $key, string $parent = '') {
    if (is_bool($model)) return (bool)$value;
    if (is_int($model)) return max(0, min(100, (int)$value));
    if (is_array($model)) {
        if (!is_array($value)) return $model;
        $isList = array_is_list($model) && ($model === [] || !is_string(array_key_first($model)));
        if ($isList) {
            $tpl = $model[0] ?? blank_for($key, $parent);
            $out = [];
            foreach (array_values($value) as $v) $out[] = clean($v, $tpl, in_array($key, IMG_LIST_KEYS, true) ? 'image' : $key, $parent);
            if (is_string($tpl)) $out = array_values(array_filter($out, fn($s) => $s !== ''));
            return $out;
        }
        $out = [];
        foreach ($model as $k => $m) $out[$k] = clean($value[$k] ?? $m, $m, $k, $key);
        return $out;
    }
    $s = trim(str_replace("\r\n", "\n", (string)$value));
    if (in_array($key, IMG_KEYS, true) || $key === 'image') {
        $s = basename($s);
        return $s !== '' && is_file(MEDIA . '/' . $s) ? $s : '';
    }
    return mb_substr($s, 0, 5000);
}

// ---------- rendu des formulaires ----------
function label($k, string $parent = ''): string {
    $ctx = ['evenements/liste' => 'Tous les événements', 'temoignages/liste' => 'Témoignages', 'ambassades/liste' => 'Les ambassades'];
    return $ctx["$parent/$k"] ?? LABELS[$k] ?? ucfirst(str_replace('_', ' ', (string)$k));
}

function item_title(array $item): string {
    foreach (['titre', 'question', 'onglet', 'nom', 'libelle', 'etiquette', 'ligne1', 'valeur'] as $k) {
        if (!empty($item[$k]) && is_string($item[$k])) return $item[$k];
    }
    return 'Élément';
}

function thumb(string $f): string {
    return $f !== '' ? '<img src="../' . img($f) . '" alt="">' : '<span class="noimg">Aucune image</span>';
}

function field($key, $val, array $ctx): string {
    $lab = '<label class="lab">' . e(label($key)) . '</label>' . (isset(HINTS[$key]) ? '<small class="hint">' . e(HINTS[$key]) . '</small>' : '');
    $k = ' data-k="' . e($key) . '"';

    if (is_bool($val)) {
        return '<div class="f chk" data-t="bool"' . $k . '><label><input type="checkbox"' . ($val ? ' checked' : '') . '> ' . e(label($key)) . '</label>' . (isset(HINTS[$key]) ? '<small class="hint">' . e(HINTS[$key]) . '</small>' : '') . '</div>';
    }
    if (is_int($val)) {
        return '<div class="f" data-t="num"' . $k . '>' . $lab . '<input type="number" min="0" max="100" value="' . $val . '"></div>';
    }
    if (is_array($val)) {
        $isList = array_is_list($val) && ($val === [] || !is_string(array_key_first($val)));
        if (!$isList) {
            $in = '';
            foreach ($val as $kk => $vv) $in .= field($kk, $vv, ['parent' => $key] + $ctx);
            return '<fieldset class="f obj" data-t="obj"' . $k . '><legend>' . e(label($key)) . '</legend><div class="kids">' . $in . '</div></fieldset>';
        }
        $imgList = in_array($key, IMG_LIST_KEYS, true);
        $parent = $ctx['parent'] ?? '';
        $first = $val[0] ?? blank_for($key, $parent);
        if ($imgList) {
            $items = '';
            foreach ($val as $v) $items .= img_tile($v);
            return '<div class="f imglist" data-t="imgs"' . $k . '>' . $lab . '<div class="tiles">' . $items . '</div><button type="button" class="b ghost add-imgs">' . ui_icon('plus') . 'Ajouter des images</button></div>';
        }
        if (is_string($first)) {
            $items = '';
            foreach ($val as $v) $items .= str_item($v);
            return '<div class="f strlist" data-t="strs"' . $k . '>' . $lab . '<div class="items">' . $items . '</div><template>' . str_item('') . '</template><button type="button" class="b ghost add-str">' . ui_icon('plus') . 'Ajouter</button></div>';
        }
        $items = '';
        foreach ($val as $i => $v) $items .= obj_item($key, $v, $ctx, $i === 0 && count($val) > 3);
        $blank = blank_like($first);
        return '<div class="f rep" data-t="list"' . $k . '><div class="rephead"><span class="lab">' . e(label($key, $parent)) . '</span><span class="count">' . count($val) . '</span></div><div class="items">' . $items . '</div><template>' . obj_item($key, $blank, $ctx, false, true) . '</template><button type="button" class="b soft add-obj">' . ui_icon('plus') . 'Ajouter ' . e(add_word($key, $parent)) . '</button></div>';
    }

    $val = (string)$val;
    if (in_array($key, IMG_KEYS, true)) {
        return '<div class="f img" data-t="img"' . $k . '>' . $lab . '<div class="pick"><div class="th">' . thumb($val) . '</div><input type="hidden" value="' . e($val) . '"><div class="acts"><button type="button" class="b ghost choose">' . ui_icon('media') . 'Choisir une image</button>' . '<button type="button" class="b link clear">Retirer</button></div></div></div>';
    }
    if (in_array($key, ICON_KEYS, true)) {
        $o = '<option value="">— aucune —</option>';
        foreach (['book' => 'Livre', 'flame' => 'Flamme', 'globe' => 'Globe', 'church' => 'Église', 'cap' => 'Diplôme', 'heart' => 'Cœur', 'calendrier' => 'Calendrier'] as $ik => $il) {
            $o .= '<option value="' . $ik . '"' . ($ik === $val ? ' selected' : '') . '>' . $il . '</option>';
        }
        return '<div class="f" data-t="str"' . $k . '>' . $lab . '<select>' . $o . '</select></div>';
    }
    if ($key === 'categorie' && !empty($ctx['categories'])) {
        $o = '';
        foreach ($ctx['categories'] as $cat) $o .= '<option' . ($cat === $val ? ' selected' : '') . '>' . e($cat) . '</option>';
        return '<div class="f" data-t="str"' . $k . '>' . $lab . '<select>' . $o . '</select></div>';
    }
    if (in_array($key, LONG_KEYS, true) || mb_strlen($val) > 90) {
        return '<div class="f" data-t="str"' . $k . '>' . $lab . '<textarea rows="' . max(3, min(10, (int)ceil(mb_strlen($val) / 80))) . '">' . e($val) . '</textarea></div>';
    }
    return '<div class="f" data-t="str"' . $k . '>' . $lab . '<input type="text" value="' . e($val) . '"></div>';
}

function add_word(string $key, string $parent = ''): string {
    $special = ['evenements/liste' => 'un événement', 'temoignages/liste' => 'un témoignage', 'ambassades/liste' => 'une ambassade'];
    if (isset($special["$parent/$key"])) return $special["$parent/$key"];
    return ['slides' => 'un slide', 'cartes' => 'une carte', 'questions' => 'une question', 'videos' => 'une vidéo', 'infos' => 'une info',
        'barres' => 'une barre', 'liste' => 'un élément', 'onglets' => 'un onglet', 'partenaires' => 'un partenaire'][$key] ?? 'un élément';
}

function blank_like($v) {
    if (is_bool($v)) return false;
    if (is_int($v)) return 50;
    if (is_string($v)) return '';
    if (array_is_list($v)) return [];
    return array_map('blank_like', $v);
}

function obj_item(string $key, array $v, array $ctx, bool $open, bool $isNew = false): string {
    $in = '';
    foreach ($v as $kk => $vv) $in .= field($kk, $vv, $ctx);
    $pic = '';
    foreach (['image', 'pastille_image'] as $ik) if (!empty($v[$ik])) { $pic = '<img src="../' . img($v[$ik]) . '" alt="">'; break; }
    return '<details class="item" data-t="obj"' . ($open || $isNew ? ' open' : '') . '><summary>' . $pic . '<span class="it-title">' . e($isNew ? 'Nouvel élément' : item_title($v)) . '</span>'
        . '<span class="it-acts"><button type="button" class="ic up" title="Monter">' . ui_icon('up') . '</button><button type="button" class="ic down" title="Descendre">' . ui_icon('down') . '</button><button type="button" class="ic dup" title="Dupliquer">' . ui_icon('copy') . '</button><button type="button" class="ic del" title="Supprimer">' . ui_icon('trash') . '</button></span><span class="chev">' . ui_icon('chevron') . '</span></summary><div class="kids">' . $in . '</div></details>';
}

function str_item(string $v): string {
    return '<div class="si"><input type="text" value="' . e($v) . '"><button type="button" class="ic up" title="Monter">' . ui_icon('up') . '</button><button type="button" class="ic del" title="Supprimer">' . ui_icon('trash') . '</button></div>';
}

function img_tile(string $v): string {
    return '<div class="tile" data-v="' . e($v) . '"><img src="../' . img($v) . '" alt=""><button type="button" class="ic left" title="Avant">' . ui_icon('left') . '</button><button type="button" class="ic del" title="Retirer">' . ui_icon('close') . '</button></div>';
}
