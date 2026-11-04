<?php
// Génère les pages HTML du site à partir de data/content.json.

const IMG = 'img/p/';
const SITE_URL = 'https://instrumentdechrist.org/';

const NAV = [
    'index.html' => 'Accueil', 'a-propos.html' => 'À propos', 'ebir.html' => 'EBIR', 'rst.html' => 'RST',
    'enseignements.html' => 'Enseignements', 'evenements.html' => 'Événements', 'contact.html' => 'Contact',
];

const ICONS = [
    'book' => '<svg viewBox="0 0 24 24"><path d="M4 5.5A2.5 2.5 0 0 1 6.5 3H20v16H6.5A2.5 2.5 0 0 0 4 21.5z"/><path d="M4 21.5V5.5M8 7h8"/></svg>',
    'flame' => '<svg viewBox="0 0 24 24"><path d="M12 3c1 3.5 5 5.5 5 10a5 5 0 0 1-10 0c0-2 1-3 2-4 .3 1.5 1 2 2 2 0-3-.5-5 1-8z"/></svg>',
    'globe' => '<svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3c3 3 3 15 0 18M12 3c-3 3-3 15 0 18"/></svg>',
    'church' => '<svg viewBox="0 0 24 24"><path d="M12 2v5M10 4.5h4M12 7l-6 4v10h12V11zM10 21v-5h4v5"/></svg>',
    'cap' => '<svg viewBox="0 0 24 24"><path d="M2 9l10-5 10 5-10 5zM6 11.5V16c0 1.5 3 3 6 3s6-1.5 6-3v-4.5"/></svg>',
    'heart' => '<svg viewBox="0 0 24 24"><path d="M12 20s-8-5-8-11a4.5 4.5 0 0 1 8-2.8A4.5 4.5 0 0 1 20 9c0 6-8 11-8 11z"/></svg>',
    'calendrier' => '<svg viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18M8 3v4M16 3v4"/></svg>',
    'mail' => '<svg viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 7l9 6 9-6"/></svg>',
    'pin' => '<svg viewBox="0 0 24 24"><path d="M12 21s7-6 7-11.5A7 7 0 0 0 5 9.5C5 15 12 21 12 21z"/><circle cx="12" cy="9.5" r="2.5"/></svg>',
    'phone' => '<svg viewBox="0 0 24 24"><path d="M5 4h4l2 5-2.5 1.5a11 11 0 0 0 5 5L15 13l5 2v4a2 2 0 0 1-2 2A16 16 0 0 1 3 6a2 2 0 0 1 2-2z"/></svg>',
];

function e($s): string { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function br($s): string { return nl2br(e($s), false); }
function img($f): string { return IMG . rawurlencode((string)$f); }
function icon($k): string { return ICONS[$k] ?? ICONS['book']; }
function tel($t): string { return preg_replace('/[^0-9+]/', '', (string)$t); }

function slugify(string $s): string {
    $s = strtr($s, [
        'à' => 'a', 'â' => 'a', 'ä' => 'a', 'á' => 'a', 'ç' => 'c', 'é' => 'e', 'è' => 'e', 'ê' => 'e', 'ë' => 'e',
        'î' => 'i', 'ï' => 'i', 'í' => 'i', 'ô' => 'o', 'ö' => 'o', 'ó' => 'o', 'ù' => 'u', 'û' => 'u', 'ü' => 'u', 'ú' => 'u',
        'ÿ' => 'y', 'ñ' => 'n', 'œ' => 'oe', 'æ' => 'ae', 'À' => 'A', 'Â' => 'A', 'Ç' => 'C', 'É' => 'E', 'È' => 'E',
        'Ê' => 'E', 'Ë' => 'E', 'Î' => 'I', 'Ï' => 'I', 'Ô' => 'O', 'Ù' => 'U', 'Û' => 'U', 'Ü' => 'U', 'Œ' => 'OE',
    ]);
    $s = strtolower(preg_replace('/[^A-Za-z0-9]+/', '-', $s));
    return trim($s, '-') ?: 'evenement';
}

function youtube_id(string $url): string {
    if (preg_match('~(?:youtu\.be/|v=|embed/|live/|shorts/)([A-Za-z0-9_-]{11})~', $url, $m)) return $m[1];
    return preg_match('~^[A-Za-z0-9_-]{11}$~', $url) ? $url : '';
}

function yt_img(string $url): string {
    return '<img src="https://i.ytimg.com/vi/' . e(youtube_id($url)) . '/hqdefault.jpg" alt="" loading="lazy">';
}

function ico_box(array $card): string {
    if (!empty($card['image'])) return '<div class="ico"><img src="' . img($card['image']) . '" alt=""></div>';
    return '<div class="ico">' . icon($card['icone'] ?? 'book') . '</div>';
}

function ticks(array $items, bool $bold = false): string {
    $o = '';
    foreach ($items as $t) $o .= '<li>' . ($bold ? '<b>' . e($t) . '</b>' : e($t)) . '</li>';
    return '<ul class="ticks">' . $o . '</ul>';
}

function bars(array $bars): string {
    $o = '';
    foreach ($bars as $b) {
        $p = max(0, min(100, (int)$b['pourcentage']));
        $o .= '<div class="bar" style="--w:' . $p . '%"><b><span>' . e($b['libelle']) . '</span><span>' . $p . '%</span></b><i></i></div>';
    }
    return '<div class="bars">' . $o . '</div>';
}

function gal(array $imgs): string {
    $o = '';
    foreach ($imgs as $i) $o .= '<div><img src="' . img($i) . '" alt="" loading="lazy"></div>';
    return '<div class="gal">' . $o . '</div>';
}

function faq(array $items): string {
    $o = '';
    foreach ($items as $q) $o .= '<details><summary>' . e($q['question']) . '</summary><p>' . br($q['reponse']) . '</p></details>';
    return '<div class="faq">' . $o . '</div>';
}

function marq(string $word): string {
    return '<div class="marq" aria-hidden="true"><span>' . str_repeat(e($word) . '<em>•</em>', 8) . '</span></div>';
}

function cards(array $cards): string {
    $o = '';
    foreach ($cards as $c) $o .= '<div class="card rv">' . ico_box($c) . '<h3>' . e($c['titre']) . '</h3><p>' . br($c['texte']) . '</p></div>';
    return '<div class="grid g3">' . $o . '</div>';
}

function head_block(string $badge, string $title, string $text = ''): string {
    return '<div class="head rv"><span class="badge">' . e($badge) . '</span><h2>' . e($title) . '</h2>' . ($text !== '' ? '<p>' . br($text) . '</p>' : '') . '</div>';
}

function center_btn(string $label, string $href, string $cls = 'btn'): string {
    return '<div style="text-align:center;margin-top:44px"><a class="' . $cls . '" href="' . e($href) . '">' . e($label) . '</a></div>';
}

/** Section image + texte. $rev place l'image à droite. */
function split(array $s, string $inner, bool $rev = false, string $sec = '', bool $contain = false): string {
    return '<section' . $sec . '><div class="wrap split' . ($rev ? ' rev' : '') . '">
  <div class="media' . ($contain ? ' contain' : '') . ' rv"><img src="' . img($s['image']) . '" alt="' . e($s['titre']) . '" loading="lazy"></div>
  <div class="txt rv">
    <span class="badge">' . e($s['etiquette']) . '</span>
    <h2>' . e($s['titre']) . '</h2>
    <p>' . br($s['texte']) . '</p>
    ' . $inner . '
  </div>
</div></section>';
}

function page_url(string $page): string { return SITE_URL . ($page === 'index.html' ? '' : $page); }

/** Fiche d'identité pour Google : le site s'appelle « ICN », c'est une église à Bingerville. */
function json_ld(array $c): string {
    $s = $c['site'];
    $same = array_values(array_filter([$s['facebook'] ?? '', $s['youtube'] ?? '']));
    $data = [
        '@context' => 'https://schema.org',
        '@graph' => [
            ['@type' => 'WebSite', '@id' => SITE_URL . '#site', 'url' => SITE_URL, 'name' => $s['nom'],
             'alternateName' => [$s['slogan'], $s['nom'] . ' – ' . $s['slogan']], 'inLanguage' => 'fr'],
            ['@type' => ['Church', 'Organization'], '@id' => SITE_URL . '#icn', 'name' => $s['nom'] . ' – ' . $s['slogan'],
             'alternateName' => [$s['nom'], $s['slogan'], 'Église ICN'], 'url' => SITE_URL,
             'logo' => SITE_URL . img($s['logo']), 'image' => SITE_URL . img($s['logo']),
             'description' => $s['seo_description'] ?? $s['pied_texte'], 'foundingDate' => '1997',
             'email' => $s['email'], 'telephone' => tel($s['telephone']),
             'address' => ['@type' => 'PostalAddress', 'streetAddress' => $s['adresse'], 'addressLocality' => 'Bingerville', 'addressCountry' => 'CI'],
             'sameAs' => $same],
        ],
    ];
    if (!$same) unset($data['@graph'][1]['sameAs']);
    return '<script type="application/ld+json">' . json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) . '</script>';
}

/** $path : adresse réelle de la page quand elle diffère de l'entrée de menu (pages d'événements). */
function page_head(array $c, string $title, string $desc, string $page, string $path = ''): string {
    $s = $c['site'];
    $menu = '';
    foreach (NAV as $h => $t) $menu .= '<li><a href="' . ($h === 'index.html' ? './' : $h) . '"' . ($h === $page ? ' class="on"' : '') . '>' . $t . '</a></li>';
    $logo = img($s['logo']);
    $url = page_url($path ?: $page);
    $home = $url === SITE_URL;
    $verif = trim($s['google_verification'] ?? '');
    // on accepte aussi la balise entière collée depuis Search Console
    if (preg_match('/content="([^"]+)"/', $verif, $m)) $verif = $m[1];
    return '<!doctype html>
<html lang="fr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>' . e($title) . '</title>
<meta name="description" content="' . e($desc) . '">
<link rel="canonical" href="' . e($url) . '">
<meta property="og:type" content="website">
<meta property="og:site_name" content="' . e($s['nom']) . '">
<meta property="og:locale" content="fr_FR">
<meta property="og:url" content="' . e($url) . '">
<meta property="og:title" content="' . e($title) . '">
<meta property="og:description" content="' . e($desc) . '">
<meta property="og:image" content="' . SITE_URL . $logo . '">
<meta name="twitter:card" content="summary">
' . ($verif !== '' ? '<meta name="google-site-verification" content="' . e($verif) . '">' . "\n" : '')
. ($home ? json_ld($c) . "\n" : '') . '<link rel="icon" href="' . $logo . '">
<link rel="apple-touch-icon" href="' . $logo . '">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Geist:wght@400;500;600&family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="css/style.css">
<link rel="stylesheet" href="css/v2.css">
<link rel="stylesheet" href="css/hero.css">
<link rel="stylesheet" href="css/anim.css">
</head>
<body>
<header class="nav">
  <a class="brand" href="./" aria-label="' . e($s['nom']) . ', accueil"><img src="' . $logo . '" alt=""><span>' . e($s['nom']) . '<small>' . e($s['slogan']) . '</small></span></a>
  <ul class="menu">
    ' . $menu . '
  </ul>
  <a class="btn sm" href="ebir.html#inscription">' . e($s['bouton_nav']) . '</a>
  <button class="burger" aria-label="Menu" aria-expanded="false"><span></span></button>
</header>
<main>
';
}

function page_foot(array $c): string {
    $s = $c['site'];
    return '</main>
<footer>
  <div class="wrap">
    <div class="fgrid">
      <div>
        <a class="brand" href="./"><img src="' . img($s['logo']) . '" alt=""><span>' . e($s['nom']) . '</span></a>
        <p>' . br($s['pied_texte']) . '</p>
      </div>
      <div>
        <h4>Lien</h4>
        <ul><li><a href="./">Accueil</a></li><li><a href="a-propos.html#ambassades">Programmes</a></li><li><a href="contact.html">Contact</a></li><li><a href="a-propos.html">À propos</a></li><li><a href="enseignements.html">Enseignements</a></li><li><a href="ebir.html#inscription">S\'engager</a></li></ul>
      </div>
      <div>
        <h4>Contact</h4>
        <ul>
          <li>' . br($s['adresse_courte']) . '</li>
          <li><a href="mailto:' . e($s['email_contact']) . '">' . e($s['email_contact']) . '</a></li>
          <li><a href="tel:' . tel($s['telephone']) . '">' . e($s['telephone']) . '</a></li>
        </ul>
      </div>
      <div>
        <h4>Newsletter</h4>
        <p>' . br($s['newsletter']) . '</p>
        <form class="nl" data-mailto="' . e($s['email']) . '">
          <input type="email" name="Email" placeholder="Votre e-mail" aria-label="Votre e-mail" required>
          <input type="hidden" name="sujet" value="Inscription à la newsletter ICN">
          <button class="btn gold sm" type="submit">OK</button>
        </form>
      </div>
    </div>
    <div class="copy"><span>© ' . date('Y') . ' ' . e($s['nom']) . ' – ' . e($s['slogan']) . '. Tous droits réservés.</span><span><a href="evenements.html">Événements</a> · <a href="contact.html">Contact</a></span></div>
  </div>
</footer>
<script src="js/main.js"></script>
<script src="js/extra.js"></script>
<script src="js/anim.js"></script>
</body>
</html>
';
}

function cta(array $c): string {
    $b = $c['contact_bandeau'];
    return '<section class="cta"><div class="wrap"><div class="cta-box rv" style="background-image:linear-gradient(135deg,rgba(7,7,46,.92),rgba(16,16,122,.86)),url(\'' . img($b['image']) . '\')">
  <span class="badge">' . e($b['etiquette']) . '</span>
  <h2>' . e($b['titre']) . '</h2><p>' . br($b['texte']) . '</p>
  <a class="btn gold" href="contact.html">' . e($b['bouton']) . '</a>
</div></div></section>
';
}

function sub(string $title, string $text, string $name): string {
    return '<section class="hero sub"><div class="wrap"><div class="subbox">
  <span class="crumb"><a href="./">Accueil</a> / ' . e($name) . '</span><h1>' . e($title) . '</h1><p class="lead">' . br($text) . '</p>
</div></div></section>
';
}

function ev_href(array $ev): string { return 'evenement-' . $ev['slug'] . '.html'; }

function ev_card(array $ev): string {
    $inner = '<div class="im poster"><img src="' . img($ev['image']) . '" alt="' . e($ev['titre']) . '" loading="lazy"></div>'
        . '<div class="bd"><span class="tag">' . e($ev['categorie']) . '</span><h3>' . e($ev['titre']) . '</h3>'
        . ($ev['date'] !== '' ? '<span class="date">' . e($ev['date']) . '</span>' : '') . '</div>';
    if ($ev['page']) return '<a class="ev rv" data-cat="' . e($ev['categorie']) . '" href="' . ev_href($ev) . '">' . $inner . '</a>';
    return '<div class="ev rv nolink" data-cat="' . e($ev['categorie']) . '">' . $inner . '</div>';
}

function hero(array $c): string {
    $sl = $c['hero']['slides'];
    $bg = $texts = $cards = $chips = $tabs = '';
    foreach ($sl as $i => $s) {
        $n = '0' . ($i + 1);
        $bg .= '<div class="hx-bgi" style="background-image:url(' . img($s['image']) . ')"></div>';
        $texts .= '<div class="hx-t"><span class="hx-num" aria-hidden="true">' . $n . '</span><span class="tagline">' . e($s['etiquette']) . '</span>
<h2><span class="ln"><span>' . e($s['ligne1']) . '</span></span><span class="ln"><span>' . e($s['ligne2']) . '</span></span></h2>
<p class="hx-sub">' . icon($s['icone']) . '<span>' . e($s['sous_titre']) . '</span></p>
<div class="hx-cta"><a class="btn gold" href="' . e($s['lien1']) . '">' . e($s['bouton1']) . '</a>'
            . ($s['bouton2'] !== '' ? '<a class="btn glass" href="' . e($s['lien2']) . '">' . e($s['bouton2']) . '</a>' : '') . '</div></div>';
        $cards .= '<img class="hx-card" data-pos="' . $i . '" src="' . img($s['image']) . '" alt="' . e($s['onglet']) . '">';
        $media = $s['pastille_image'] !== ''
            ? '<img class="av" src="' . img($s['pastille_image']) . '" alt="">'
            : '<span class="dot">' . icon($s['pastille_icone']) . '</span>';
        if ($s['pastille_titre'] !== '') {
            $chips .= '<div class="hx-chip ' . ($i % 2 ? 'b' : 'a') . '">' . $media . '<span><b>' . e($s['pastille_titre']) . '</b><small>' . e($s['pastille_sous']) . '</small></span></div>';
        } else {
            $chips .= '<div class="hx-chip" hidden></div>';
        }
        $tabs .= '<button class="hx-tab" aria-label="' . e($s['onglet']) . '"><span class="n">' . $n . '</span><span class="t">' . e($s['onglet']) . '<small>' . e($s['onglet_sous']) . '</small></span><i class="bar"><b></b></i></button>';
    }
    $cols = count($sl);
    return '<section class="hx"><div class="hx-box" style="--dur:7s">
  ' . $bg . '
  <div class="hx-main">
    <div class="hx-texts">' . $texts . '</div>
    <div class="hx-deck">
      ' . $cards . '
      ' . $chips . '
    </div>
  </div>
  <div class="hx-nav" style="--n:' . $cols . '">
    ' . $tabs . '
    <div class="hx-arrows"><button class="hx-prev" aria-label="Précédent">‹</button><button class="hx-next" aria-label="Suivant">›</button></div>
  </div>
</div></section>';
}

/** Prépare les événements : slugs uniques pour ceux qui ont une page. */
function prepare_events(array &$c): void {
    $used = [];
    foreach ($c['evenements']['liste'] as &$ev) {
        $ev['page'] = !empty($ev['page']) && trim($ev['texte'] ?? '') !== '';
        if (!$ev['page']) { $ev['slug'] = $ev['slug'] ?? ''; continue; }
        $slug = slugify($ev['slug'] !== '' ? $ev['slug'] : $ev['titre']);
        $base = $slug; $k = 2;
        while (isset($used[$slug])) $slug = $base . '-' . $k++;
        $used[$slug] = true;
        $ev['slug'] = $slug;
    }
}

function render_pages(array $c): array {
    prepare_events($c);
    $P = [];
    $a = $c['accueil'];
    $evs = $c['evenements']['liste'];
    $linked = array_values(array_filter($evs, fn($x) => $x['page']));

    // ---------- Accueil ----------
    $tabs = $panes = '';
    foreach ($a['ambassades']['onglets'] as $i => $t) {
        $tabs .= '<button' . ($i === 0 ? ' class="on"' : '') . '><img src="' . img($t['image']) . '" alt="">' . e($t['onglet']) . '</button>';
        $panes .= '<div class="tabp' . ($i === 0 ? ' on' : '') . '"><div class="media"><img src="' . img($t['image']) . '" alt="' . e($t['titre']) . '"></div><div class="txt"><h3>' . e($t['titre']) . '</h3><p>' . br($t['texte']) . '</p>' . ticks($t['points']) . '<a class="btn gold" href="a-propos.html#' . e($t['ancre']) . '">' . e($a['ambassades']['bouton']) . '</a></div></div>';
    }
    $home5 = '';
    foreach (array_slice($evs, 0, 5) as $ev) $home5 .= ev_card($ev);
    $q = $a['qui'];
    $s = $c['site'];
    $P['index.html'] = page_head($c, ($s['seo_titre'] ?? '') ?: $s['nom'] . ' – ' . $s['slogan'], ($s['seo_description'] ?? '') ?: $s['pied_texte'], 'index.html')
        . "\n" . '<h1 class="sr-only">' . e($s['nom'] . ' – ' . $s['slogan']) . ', église à Bingerville (Côte d’Ivoire)</h1>'
        . "\n" . hero($c) . "\n\n"
        . split($q, ticks($q['points']) . '<a class="btn" href="a-propos.html">' . e($q['bouton']) . '</a>') . "\n\n"
        . '<section class="cream"><div class="wrap">' . head_block($a['formations']['etiquette'], $a['formations']['titre'], $a['formations']['texte']) . cards($a['formations']['cartes']) . center_btn($a['formations']['bouton'], 'ebir.html#inscription') . "</div></section>\n\n"
        . '<section><div class="wrap">' . head_block($a['rst']['etiquette'], $a['rst']['titre'], $a['rst']['texte']) . cards($a['rst']['cartes']) . center_btn($a['rst']['bouton'], 'rst.html#inscription') . "</div></section>\n\n"
        . '<section class="cream"><div class="wrap">' . head_block($a['evenements']['etiquette'], $a['evenements']['titre']) . '<div class="events five">' . $home5 . '</div>' . center_btn($a['evenements']['bouton'], 'evenements.html', 'btn ghost') . "</div></section>\n\n"
        . '<section class="dark"><div class="wrap" data-tabs>' . head_block($a['ambassades']['etiquette'], $a['ambassades']['titre'], $a['ambassades']['texte']) . '<div class="tabs">' . $tabs . '</div>' . $panes . "</div></section>\n\n"
        . cta($c) . page_foot($c);

    // ---------- À propos ----------
    $ap = $c['a_propos'];
    $qc = '';
    foreach ($ap['qui']['cartes'] as $k) $qc .= '<div class="card" style="padding:24px">' . ico_box($k) . '<h3 style="font-size:20px">' . e($k['titre']) . '</h3><p style="font-size:15px">' . br($k['texte']) . '</p></div>';
    $amb = '';
    $list = $ap['ambassades']['liste'];
    foreach ($list as $i => $m) {
        $last = $i === count($list) - 1;
        $amb .= '<div id="' . e($m['ancre']) . '" class="split' . ($i % 2 ? ' rev' : '') . '"' . ($last ? '' : ' style="margin-bottom:90px"') . '>
    <div class="media rv"><img src="' . img($m['image']) . '" alt="' . e($m['etiquette']) . '" loading="lazy"></div>
    <div class="txt rv"><span class="badge">' . e($m['etiquette']) . '</span><h2 style="font-size:clamp(28px,3.4vw,44px)">' . e($m['titre']) . '</h2>
      <p>' . br($m['texte']) . '</p>' . ticks($m['points']) . '</div>
  </div>';
        if ($i === 0 && $ap['ambassades']['bande_photos']) {
            $amb .= '<div class="strip rv" style="margin-bottom:90px">';
            foreach ($ap['ambassades']['bande_photos'] as $ph) $amb .= '<div><img src="' . img($ph) . '" alt="" loading="lazy"></div>';
            $amb .= '</div>';
        }
    }
    $quotes = '';
    foreach ($ap['temoignages']['liste'] as $t) {
        $av = $t['image'] !== '' ? '<img class="avatar" src="' . img($t['image']) . '" alt="" style="object-fit:cover">'
            : '<span class="avatar">' . e(mb_strtoupper(mb_substr($t['nom'], 0, 1))) . '</span>';
        $quotes .= '<div class="quote rv"><p>« ' . e($t['texte']) . ' »</p><div class="who">' . $av . '<div><b>' . e($t['nom']) . '</b><small>' . e($t['role']) . '</small></div></div></div>';
    }
    $v = $ap['vision'];
    $f = $ap['forces'];
    $P['a-propos.html'] = page_head($c, $ap['titre'] . ' – ' . $c['site']['nom'], $ap['intro'], 'a-propos.html')
        . "\n" . sub($ap['titre'], $ap['intro'], $ap['titre']) . "\n"
        . split($ap['qui'], '<div class="grid g2" style="width:100%;gap:16px">' . $qc . '</div>') . "\n\n"
        . split($v, '<div class="big">' . e($v['chiffre']) . '<small>' . e($v['chiffre_texte']) . '</small></div>', true, ' class="cream"') . "\n\n"
        . '<section><div class="wrap split">
  <div class="txt rv"><span class="badge">' . e($f['etiquette']) . '</span><h2>' . e($f['titre']) . '</h2><p>' . br($f['texte']) . '</p>' . bars($f['barres']) . '</div>
  <div class="media rv"><img src="' . img($f['image']) . '" alt="' . e($f['titre']) . '" loading="lazy"></div>
</div></section>' . "\n\n"
        . '<section class="cream" id="ambassades"><div class="wrap">' . head_block($ap['ambassades']['etiquette'], $ap['ambassades']['titre']) . $amb . "</div></section>\n\n"
        . '<section><div class="wrap">' . head_block($ap['galerie']['etiquette'], $ap['galerie']['titre']) . gal($ap['galerie']['images']) . "</div></section>\n\n"
        . '<section class="cream"><div class="wrap">' . head_block($ap['temoignages']['etiquette'], $ap['temoignages']['titre']) . '<div class="grid g2">' . $quotes . "</div></div></section>\n\n"
        . cta($c) . page_foot($c);

    // ---------- EBIR ----------
    $eb = $c['ebir'];
    $partners = '';
    foreach ($eb['partenaires'] as $i => $pt) $partners .= split($pt, '', $i % 2 === 1, $i % 2 ? ' class="cream"' : '', true) . "\n\n";
    $P['ebir.html'] = page_head($c, 'EBIR – ' . $eb['titre'] . ' – ' . $c['site']['nom'], $eb['intro'], 'ebir.html')
        . "\n" . sub($eb['titre'], $eb['intro'], 'EBIR') . "\n"
        . split($eb['ecole'], bars($eb['ecole']['barres']) . '<a class="btn" href="#inscription">' . e($eb['ecole']['bouton']) . '</a>', false, '', true) . "\n\n"
        . '<section class="cream"><div class="wrap">' . head_block($eb['formations']['etiquette'], $eb['formations']['titre'], $eb['formations']['texte']) . cards($eb['formations']['cartes']) . center_btn($eb['formations']['bouton'], '#inscription') . "</div></section>\n\n"
        . $partners
        . split($eb['apprentissage'], ticks($eb['apprentissage']['points'], true)) . "\n\n"
        . '<section class="cream" id="inscription"><div class="wrap">' . head_block($eb['faq']['etiquette'], $eb['faq']['titre'], $eb['faq']['texte']) . faq($eb['faq']['questions']) . center_btn($eb['faq']['bouton'], 'contact.html') . "</div></section>\n\n"
        . '<section style="padding-bottom:0"><div class="wrap">' . marq($eb['defilant']) . '</div></section>
<section><div class="wrap">' . gal($eb['galerie']) . "</div></section>\n\n"
        . cta($c) . page_foot($c);

    // ---------- RST ----------
    $r = $c['rst'];
    $P['rst.html'] = page_head($c, 'RST – ' . $r['titre'] . ' – ' . $c['site']['nom'], $r['intro'], 'rst.html')
        . "\n" . sub($r['titre'], $r['intro'], 'RST') . "\n"
        . split($r['retraite'], '<a class="btn" href="#inscription">' . e($r['retraite']['bouton']) . '</a>', false, '', true) . "\n\n"
        . '<section class="cream"><div class="wrap">' . head_block($r['retraites']['etiquette'], $r['retraites']['titre'], $r['retraites']['texte']) . cards($r['retraites']['cartes']) . center_btn($r['retraites']['bouton'], '#inscription') . "</div></section>\n\n"
        . split($r['transformation'], ticks($r['transformation']['points'], true), true) . "\n\n"
        . '<section class="cream" id="inscription"><div class="wrap">' . head_block($r['faq']['etiquette'], $r['faq']['titre'], $r['faq']['texte']) . faq($r['faq']['questions']) . center_btn($r['faq']['bouton'], 'contact.html') . "</div></section>\n\n"
        . '<section style="padding-bottom:0"><div class="wrap">' . marq($r['defilant']) . '</div></section>
<section><div class="wrap">' . gal($r['galerie']) . "</div></section>\n\n"
        . cta($c) . page_foot($c);

    // ---------- Enseignements ----------
    $en = $c['enseignements'];
    $vids = '';
    foreach ($en['videos'] as $vd) {
        if (youtube_id($vd['lien_youtube']) === '') continue;
        $vids .= '<a class="vid rv" href="' . e($vd['lien_youtube']) . '" target="_blank" rel="noopener"><div class="th">' . yt_img($vd['lien_youtube']) . '</div><h3>' . e($vd['titre']) . '</h3></a>';
    }
    $pr = $en['presentation'];
    $live = $en['direct'];
    $P['enseignements.html'] = page_head($c, 'Enseignements – ' . $c['site']['nom'], $en['intro'], 'enseignements.html')
        . "\n" . sub($en['titre'], $en['intro'], 'Enseignements') . "\n"
        . '<section><div class="wrap split">
  <div class="txt rv"><span class="badge">' . e($pr['etiquette']) . '</span><h2>' . e($pr['titre']) . '</h2><p>' . br($pr['texte']) . '</p><a class="btn" href="#videos">' . e($pr['bouton']) . '</a></div>
  <div class="media rv"><img src="' . img($pr['image']) . '" alt="' . e($pr['titre']) . '" loading="lazy"></div>
</div></section>' . "\n\n"
        . '<section class="cream" id="videos"><div class="wrap">' . head_block($pr['etiquette'], $en['videos_titre']) . '<div class="vids">' . $vids . "</div></div></section>\n\n"
        . (youtube_id($live['lien_youtube']) !== '' ? '<section><div class="wrap">
  <div class="live rv">
    <div class="txt"><span class="pill-live">En direct</span><h2>' . e($live['titre']) . '</h2><p>' . br($live['texte']) . '</p>
      <a class="btn gold" href="' . e($live['lien_youtube']) . '" target="_blank" rel="noopener">' . e($live['bouton']) . '</a></div>
    <div class="th">' . yt_img($live['lien_youtube']) . '</div>
  </div>
</div></section>' . "\n\n" : '')
        . cta($c) . page_foot($c);

    // ---------- Événements ----------
    $ev = $c['evenements'];
    $filters = '<button class="on" data-f="all">Tous</button>';
    foreach ($ev['categories'] as $cat) $filters .= '<button data-f="' . e($cat) . '">' . e($cat) . '</button>';
    $all = '';
    foreach ($evs as $x) $all .= ev_card($x);
    $P['evenements.html'] = page_head($c, $ev['titre'] . ' – ' . $c['site']['nom'], $ev['intro'], 'evenements.html')
        . "\n" . sub($ev['titre'], $ev['intro'], $ev['titre'])
        . '<section><div class="wrap"><div class="filters">' . $filters . '</div><div class="events">' . $all . "</div></div></section>\n"
        . cta($c) . page_foot($c);

    // ---------- Pages détail ----------
    $n = count($linked);
    foreach ($linked as $i => $x) {
        $prev = $linked[($i - 1 + $n) % $n];
        $next = $linked[($i + 1) % $n];
        $others = '';
        foreach (array_slice(array_values(array_filter($linked, fn($o) => $o['slug'] !== $x['slug'])), 0, 3) as $o) $others .= ev_card($o);
        $facts = '';
        foreach ($x['infos'] as $fct) $facts .= '<li><b>' . e($fct['libelle']) . '</b>' . e($fct['valeur']) . '</li>';
        $pn = $n > 1 ? '<div class="pn"><a href="' . ev_href($prev) . '"><small>← Précédent</small>' . e($prev['titre']) . '</a><a href="' . ev_href($next) . '"><small>Suivant →</small>' . e($next['titre']) . '</a></div>' : '';
        $P[ev_href($x)] = page_head($c, $x['titre'] . ' – ' . $c['site']['nom'], mb_substr($x['texte'], 0, 150) . '…', 'evenements.html', ev_href($x))
            . "\n" . sub($x['titre'], $x['date'], $ev['titre'])
            . '<section><div class="wrap"><div class="detail">
    <div class="media rv"><img src="' . img($x['image']) . '" alt="' . e($x['titre']) . '"></div>
    <div class="txt rv"><span class="tag">' . e($x['categorie']) . '</span><h2 style="font-size:clamp(28px,3.4vw,44px)">' . e($x['titre']) . '</h2><p>' . br($x['texte']) . '</p>'
            . ($facts !== '' ? '<h3>Infos pratiques</h3><ul class="facts">' . $facts . '</ul>' : '')
            . '<a class="btn" href="contact.html">' . e($c['contact_bandeau']['bouton']) . '</a>' . $pn . '</div>
  </div></div></section>'
            . ($others !== '' ? '<section class="cream"><div class="wrap">' . head_block('Galerie', 'À découvrir aussi') . '<div class="events">' . $others . '</div></div></section>' : '')
            . "\n" . cta($c) . page_foot($c);
    }

    // ---------- Contact ----------
    $ct = $c['contact'];
    $s = $c['site'];
    $opts = '';
    foreach ($ct['sujets'] as $o) $opts .= '<option>' . e($o) . '</option>';
    $P['contact.html'] = page_head($c, 'Contact – ' . $s['nom'], $ct['intro'], 'contact.html')
        . "\n" . sub($ct['titre'], $ct['intro'], 'Contact') . "\n"
        . '<section><div class="wrap contact">
  <div class="info rv">
    <div class="it">' . ICONS['pin'] . '<div><b>Adresse</b>' . br($s['adresse']) . '</div></div>
    <div class="it">' . ICONS['phone'] . '<div><b>Téléphone</b><a href="tel:' . tel($s['telephone']) . '">' . e($s['telephone']) . '</a>' . ($s['telephone2'] !== '' ? '<br><a href="tel:' . tel($s['telephone2']) . '">' . e($s['telephone2']) . '</a>' : '') . '</div></div>
    <div class="it">' . ICONS['mail'] . '<div><b>E-mail</b><a href="mailto:' . e($s['email_contact']) . '">' . e($s['email_contact']) . '</a><br><a href="mailto:' . e($s['email']) . '">' . e($s['email']) . '</a></div></div>
    <div class="map"><iframe title="Carte" loading="lazy" src="https://www.google.com/maps?q=' . rawurlencode($s['carte']) . '&amp;output=embed"></iframe></div>
  </div>
  <form class="f rv" data-mailto="' . e($s['email_contact']) . '">
    <span class="badge" style="align-self:flex-start">' . e($ct['formulaire_etiquette']) . '</span>
    <h2 style="font-size:34px;margin-bottom:6px">' . e($ct['formulaire_titre']) . '</h2>
    <div class="two"><label>Nom<input name="Nom" required></label><label>Téléphone<input name="Téléphone" type="tel"></label></div>
    <label>E-mail<input name="E-mail" type="email" required></label>
    <label>Sujet<select name="sujet">' . $opts . '</select></label>
    <label>Message<textarea name="Message" required></textarea></label>
    <button class="btn" type="submit">Envoyer le message</button>
  </form>
</div></section>
' . page_foot($c);

    return $P;
}

/** Écrit toutes les pages dans $root et supprime les pages d'événements devenues orphelines. */
function build_site(string $root, array $c): array {
    $pages = render_pages($c);
    foreach (glob($root . '/evenement-*.html') as $old) {
        if (!isset($pages[basename($old)])) unlink($old);
    }
    foreach ($pages as $name => $html) {
        $dst = $root . '/' . $name;
        $tmp = $dst . '.tmp';
        file_put_contents($tmp, $html);
        // Sous Windows, rename échoue si le fichier est ouvert ailleurs : on écrit alors directement.
        if (!@rename($tmp, $dst)) {
            @unlink($tmp);
            if (file_put_contents($dst, $html, LOCK_EX) === false) {
                throw new RuntimeException("Impossible d'écrire la page $name. Vérifiez les droits du dossier.");
            }
        }
    }
    // plan du site pour les moteurs de recherche
    $urls = '';
    foreach (array_keys($pages) as $name) {
        $urls .= '<url><loc>' . e(page_url($name)) . '</loc><lastmod>' . date('Y-m-d') . '</lastmod>'
            . '<priority>' . ($name === 'index.html' ? '1.0' : (str_starts_with($name, 'evenement-') ? '0.6' : '0.8')) . "</priority></url>\n";
    }
    file_put_contents($root . '/sitemap.xml', '<?xml version="1.0" encoding="UTF-8"?>' . "\n"
        . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n" . $urls . "</urlset>\n");
    file_put_contents($root . '/robots.txt', "User-agent: *\nDisallow: /admin/\nDisallow: /data/\nDisallow: /lib/\n\nSitemap: " . SITE_URL . "sitemap.xml\n");
    return array_keys($pages);
}
