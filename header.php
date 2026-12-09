<?php
/* ================================================================
   LUXE MOTORS — header.php
   Page shell head, cinematic intro, compact premium header,
   and the reusable car card component.
   ================================================================ */

function render_page($title, $page, $content){
    echo '<!DOCTYPE html>' . "\n";
    echo '<html lang="en"><head><meta charset="UTF-8">';
    echo '<meta name="viewport" content="width=device-width, initial-scale=1.0">';
    echo '<title>' . e($title) . ' · LUXE MOTORS — Luxury Automotive</title>';
    echo '<meta name="description" content="LUXE MOTORS — a luxury car showroom. BMW, BMW M, Mercedes-Benz, Defender, Rolls-Royce and Porsche.">';
    echo '<link rel="icon" href="data:image/svg+xml,%3Csvg xmlns=\'http://www.w3.org/2000/svg\' viewBox=\'0 0 64 64\'%3E%3Crect width=\'64\' height=\'64\' rx=\'8\' fill=\'%230E1730\'/%3E%3Ctext x=\'32\' y=\'42\' font-family=\'Georgia\' font-size=\'26\' fill=\'%23EDE8F8\' text-anchor=\'middle\' font-style=\'italic\'%3ELM%3C/text%3E%3C/svg%3E">';
    echo '<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>';
    echo '<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,400;0,500;0,600;0,700;1,400;1,500&family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">';
    echo '<link rel="stylesheet" href="' . e(asset('style.css')) . '">';
    echo '<link rel="stylesheet" href="' . e(asset('cinematic.css')) . '">';
    echo '</head><body>' . "\n";
    render_intro();
    render_header($page);
    echo '<main id="top">' . $content . '</main>' . "\n";
    render_footer();
    echo '</body></html>';
}

/* ---------- cinematic opening (CSS-only, ~3s, once per session) ---------- */
function render_intro(){
    global $INTRO_CARS;
    if (isset($_SESSION['intro_seen'])) return;
    $_SESSION['intro_seen'] = true;
    $skip = app_url(array_merge($_GET, ['nointro' => 1]));
    echo '<div class="intro" role="presentation">';
    echo '<div class="intro-cars">';
    foreach ($INTRO_CARS as $fr){
        echo '<figure class="intro-car ' . e($fr['cls']) . '"><img src="' . e($fr['img']) . '" alt=""><figcaption>' . e($fr['cap']) . '</figcaption></figure>';
    }
    echo '</div><div class="intro-in">';
    echo '<div class="logo-mark"><span>LM</span></div>';
    $word = 'LUXE MOTORS'; $i = 0; echo '<div class="intro-word">';
    foreach (str_split($word) as $ch){
        $i++;
        if ($ch === ' '){ echo '<span class="sp"></span>'; continue; }
        echo '<span style="animation-delay:' . (0.42 + $i * 0.05) . 's">' . e($ch) . '</span>';
    }
    echo '</div>';
    echo '<div class="intro-rule"></div>';
    echo '<p class="intro-tag">Luxury Automotive</p>';
    echo '</div><div class="intro-veil"></div>';
    echo '<a class="intro-skip" href="' . e($skip) . '">Skip Intro</a>';
    echo '</div>';
}

/* ---------- compact premium sticky header ---------- */
function render_header($page){
    $u = current_user();
    $nav = [
        'home'       => ['label' => 'Home',       'p' => ['page' => 'home']],
        'collection' => ['label' => 'Collection', 'p' => ['page' => 'collection']],
        'match'      => ['label' => 'Luxe Match', 'p' => ['page' => 'match']],
        'colour'     => ['label' => 'Colour Studio', 'p' => ['page' => 'colour']],
        'testdrive'  => ['label' => 'Test Drive', 'p' => ['page' => 'testdrive']],
        'about'      => ['label' => 'About',      'p' => ['page' => 'about']],
    ];
    $map = ['car' => 'collection', 'story' => 'collection', 'showroom' => 'collection', 'garage' => 'garage'];
    $active = $map[$page] ?? $page;
    $gc = fav_count();
    $mnav = [
        'home' => 'Home', 'collection' => 'Collection', 'showroom' => 'Virtual Showroom', 'match' => 'Luxe Match',
        'garage' => 'My Luxe Garage', 'colour' => 'Colour Studio', 'testdrive' => 'Test Drive', 'about' => 'About',
    ];

    echo '<header class="site-head">';
    echo '<input class="navchk" type="checkbox" id="navchk" aria-label="Toggle navigation">';
    echo '<div class="wrap head-in">';
    echo '<a class="logo" href="' . e(app_url(['page' => 'home'])) . '"><span class="logo-mark"><span>LM</span></span><span class="logo-text"><b>LUXE MOTORS</b><i>LUXURY AUTOMOTIVE</i></span></a>';
    echo '<nav class="dnav" aria-label="Primary">';
    foreach ($nav as $key => $n){
        $cls = ($active === $key) ? ' class="on"' : '';
        echo '<a' . $cls . ' href="' . e(app_url($n['p'])) . '">' . e($n['label']) . '</a>';
    }
    echo '</nav>';
    echo '<div class="hact">';
    echo '<a class="gpill' . ($gc ? ' has' : '') . '" href="' . e(app_url(['page' => 'garage'])) . '" title="My Luxe Garage">'
       . ico('heart') . '<span class="gpill__t">Garage</span>' . ($gc ? '<span class="gpill__n">' . $gc . '</span>' : '') . '</a>';
    $nn = $u ? notif_count() : 0;   /* unread notifications */
    if ($u){
        $first = explode(' ', trim($u['name']))[0];
        echo '<a class="u" href="' . e(app_url(['page' => 'dashboard'])) . '" title="My dashboard"><span class="av">' . e(strtoupper(substr($first, 0, 1))) . '</span><span class="uname">' . e($first) . '</span>' . ($nn ? '<span class="gpill__n gpill__n--dot">' . $nn . '</span>' : '') . '</a>';
        echo logout_form('btn btn--o btn--sm');
    } else {
        echo '<a class="btn btn--o btn--sm" href="' . e(app_url(['page' => 'login'])) . '">Login</a>';
    }
    echo '<label class="burger" for="navchk" aria-label="Menu"><span></span></label>';
    echo '</div></div>';
    echo '<nav class="mnav" aria-label="Mobile"><div class="wrap mnav-in">';
    foreach ($mnav as $key => $label){
        $cls = ($active === $key) ? ' class="on"' : '';
        $extra = ($key === 'garage' && $gc) ? '<span class="gpill__n" style="position:static">' . $gc . '</span>' : '<span>→</span>';
        echo '<a' . $cls . ' href="' . e(app_url(['page' => $key])) . '">' . e($label) . $extra . '</a>';
    }
    echo '<div class="row">';
    if ($u){
        echo '<a class="btn btn--sm" href="' . e(app_url(['page' => 'dashboard'])) . '">Dashboard</a>';
        echo logout_form('btn btn--o btn--sm');
    } else {
        echo '<a class="btn btn--sm" href="' . e(app_url(['page' => 'login'])) . '">Login</a>';
        echo '<a class="btn btn--o btn--sm" href="' . e(app_url(['page' => 'register'])) . '">Register</a>';
    }
    echo '</div></div></nav>';
    echo '</header>' . "\n";
}

/* ---------- reusable luxury car card ---------- */
function car_card($car, $delay = 0){
    $fav = is_fav($car['id']);
    $link = app_url(['page' => 'car', 'id' => $car['id']]);
    $brandLine = $car['div'] === 'M' ? 'BMW · M Performance' : $car['brand'];
    $st = ($car['div'] === 'M') ? '<span class="car-card__tag car-card__tag--m">M Performance</span>' : '<span class="car-card__tag">' . e($car['type']) . '</span>';
    $dots = '';
    foreach (array_slice($car['col'], 0, 4) as $cc){
        $dots .= '<span class="cdot" style="--c:' . e($cc[1]) . '" title="' . e($cc[0] . ' · ' . $cc[2]) . '"></span>';
    }
    if (count($car['col']) > 4) $dots .= '<span class="cdot-more">+' . (count($car['col']) - 4) . '</span>';
    echo '<article class="car-card rise">';
    echo '<a class="car-card__media" href="' . e($link) . '"><img src="' . e($car['img']) . '" alt="' . e($car['brand'] . ' ' . $car['model']) . ' — exterior photograph" loading="lazy">' . $st . '</a>';
    echo heart_form($car['id'], 'heart' . ($fav ? ' is-fav' : ''), $fav ? 'Saved in My Luxe Garage' : 'Save to My Luxe Garage', ico('heart'));
    echo '<div class="car-card__body">';
    echo '<span class="car-card__brand">' . e($brandLine) . '</span>';
    echo '<h3 class="car-card__name"><a href="' . e($link) . '">' . e($car['model']) . ($car['variant'] ? ' <span class="it car-card__variant">' . e($car['variant']) . '</span>' : '') . '</a></h3>';
    echo '<p class="car-card__spec">' . e($car['engine']) . ' · ' . e($car['power']) . ' · 0–100 in ' . e($car['accel']) . '</p>';
    echo '<div class="cdotrow">' . $dots . '</div>';
    if ($car['rcount']) echo '<p class="car-card__rate"><span class="stars">' . stars($car['rating']) . '</span> ' . e(number_format($car['rating'], 1)) . ' <i>(' . (int)$car['rcount'] . ')</i></p>';
    echo '<div class="car-card__row"><span class="price">' . e(fmt_price($car['price'])) . '<i>ex-showroom</i></span><span class="' . e(avail_class(avail_of($car))) . '">' . e(avail_of($car)) . '</span></div>';
    echo '<div class="car-card__foot"><a class="link-arrow" href="' . e($link) . '">View Details ' . ico('arrow') . '</a></div>';
    echo '</div></article>';
}
