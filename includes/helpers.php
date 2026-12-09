<?php
/* ================================================================
   helpers.php — small everyday functions used on every page.
   ================================================================ */

/* Make text safe to print inside HTML (stops <script> tricks) */
function e($s){ return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

/* Build a Pexels photo link with a chosen crop size */
function px($id, $w = 1200, $h = 627){
    return photo("https://images.pexels.com/photos/{$id}/pexels-photo-{$id}.jpeg?auto=compress&cs=tinysrgb&fit=crop&w={$w}&h={$h}");
}

/* ---------- photographs ----------
   If a saved copy of an internet photo exists in the images/cache folder it is used,
   so the site keeps showing it even without internet. Otherwise the internet link is used. */
function photo($url){
    if (!is_string($url) || strpos($url, 'http') !== 0) return $url;
    $name = md5($url);
    foreach (['jpg', 'png', 'webp'] as $ext){
        if (file_exists(dirname(__DIR__) . '/images/cache/' . $name . '.' . $ext)){
            return base('images/cache/' . $name . '.' . $ext);
        }
    }
    return $url;
}

/* Any photo link from the database: internet link, or a file we uploaded */
function img_url($u){
    if (!$u) return '';
    if (strpos($u, 'http') === 0) return photo($u);
    return base($u);
}

/* ---------- base path + assets (works from /LM-FINAL/ or any folder) ---------- */
function base($p = ''){
    static $base = null;
    if ($base === null){
        /* Find the real project folder (not the pretty URL in the address bar) */
        $base = '/';
        $scriptFile = realpath($_SERVER['SCRIPT_FILENAME'] ?? '');
        $docRoot = realpath($_SERVER['DOCUMENT_ROOT'] ?? '');
        if ($scriptFile && $docRoot){
            $prefix = rtrim(str_replace('\\', '/', $docRoot), '/') . '/';
            $file = str_replace('\\', '/', $scriptFile);
            if (strpos($file, $prefix) === 0){
                $relativeDir = dirname(substr($file, strlen($prefix)));
                $relativeDir = trim(str_replace('\\', '/', $relativeDir), '/');
                $base = $relativeDir === '' || $relativeDir === '.' ? '/' : '/' . $relativeDir . '/';
            }
        }
        /* Fallback for unusual server set-ups */
        if ($base === '/'){
            $dir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/'));
            if ($dir !== '/' && $dir !== '.' && $dir !== '') $base = rtrim($dir, '/') . '/';
        }
    }
    return $base . ltrim($p, '/');
}
function asset($p){ return base('assets/' . ltrim($p, '/')); }

/* Clean page links: app_url(['page' => 'collection', 'brand' => 'BMW']) */
function app_url($params = []){
    static $slugs = [
        'home' => '', 'collection' => 'collection', 'story' => 'story', 'testdrive' => 'test-drive',
        'about' => 'about', 'login' => 'login', 'register' => 'register', 'dashboard' => 'dashboard',
        'admin' => 'admin', 'match' => 'luxe-match', 'garage' => 'garage', 'colour' => 'colour-studio',
        'showroom' => 'showroom', 'missing' => 'missing',
    ];
    if (($params['action'] ?? '') === 'logout'){
        unset($params['action']);
        return base('logout') . (count($params) > 1 ? '?' . http_build_query(array_diff_key($params, ['page' => 1])) : '');
    }
    $page = $params['page'] ?? 'home';
    unset($params['page']);
    if ($page === 'car' || $page === 'story'){
        $id = preg_replace('/[^a-z0-9-]/i', '', (string)($params['id'] ?? ''));
        unset($params['id']);
        $path = $page . '/' . $id;
    } else {
        $path = $slugs[$page] ?? 'missing';
    }
    $url = base($path);
    if ($params) $url .= '?' . http_build_query($params);
    return $url;
}

/* ---------- cars ---------- */
/* Find one car by its slug (e.g. 'bmw-m5') */
function car_by_id($id){
    global $CARS;
    foreach ($CARS as $c) if ($c['id'] === $id) return $c;
    return null;
}
/* Find one car by its database number */
function car_by_row($rowId){
    global $CARS;
    foreach ($CARS as $c) if ((int)$c['row_id'] === (int)$rowId) return $c;
    return null;
}
/* "BMW M5" / "Mercedes-Benz S-Class" — a short readable name */
function car_name($c){
    return ($c['div'] === 'M' ? 'BMW ' : $c['brand'] . ' ') . $c['model'];
}
function brand_count($brand, $div = null){
    global $CARS; $n = 0;
    foreach ($CARS as $c){
        if ($c['brand'] !== $brand) continue;
        if ($div !== null && $c['div'] !== $div) continue;
        $n++;
    }
    return $n;
}
/* Real per-colour photographs for a car, if there are any */
function col_imgs($carId){
    global $COLIMGS;
    return $COLIMGS[$carId] ?? [];
}
function avail_of($car){ return $car['avail']; }
function avail_class($a){
    switch ($a){
        case 'In Stock':  return 'pill pill--ok';
        case 'Limited':   return 'pill pill--ltd';
        case 'On Order':  return 'pill pill--ord';
        case 'Sold':      return 'pill pill--sold';
    }
    return 'pill';
}
function badge_class($a){
    switch ($a){
        case 'In Stock': case 'Active': case 'Approved': case 'Completed': case 'Replied': case 'Paid':
            return 'badge badge--g';
        case 'Limited': case 'Pending': case 'New': case 'Partial':
            return 'badge badge--p';
        case 'On Order':
            return 'badge badge--b';
        case 'Sold': case 'Blocked': case 'Rejected': case 'Cancelled': case 'Hidden': case 'Closed':
            return 'badge badge--k';
    }
    return 'badge';
}

/* Format INR prices elegantly: 52.5 Lakh / 1.45 Crore */
function fmt_price($p){
    if ($p >= 10000000){
        $v = $p / 10000000;
        return '₹ ' . rtrim(rtrim(number_format($v, 2), '0'), '.') . ' Crore';
    }
    $v = $p / 100000;
    return '₹ ' . rtrim(rtrim(number_format($v, 2), '0'), '.') . ' Lakh';
}
/* 5-star text: stars(4) gives ★★★★☆ */
function stars($n){
    $n = max(0, min(5, (int)round($n)));
    return str_repeat('★', $n) . str_repeat('☆', 5 - $n);
}
/* Cut long text for tables and previews: "Hello wor…" */
function short_text($s, $max = 110){
    $s = (string)$s;
    if (function_exists('mb_strlen')) return mb_strlen($s) > $max ? mb_substr($s, 0, $max) . '…' : $s;
    return strlen($s) > $max ? substr($s, 0, $max) . '…' : $s;
}
/* "Ananya Shah" -> "Ananya S." (reviews show first name and a last initial only) */
function public_name($name){
    $p = preg_split('/\s+/', trim((string)$name));
    return count($p) > 1 ? $p[0] . ' ' . strtoupper(substr(end($p), 0, 1)) . '.' : ($p[0] ?: 'Guest');
}
/* 12 Nov 2026 */
function fmt_date($d){ return $d ? date('d M Y', strtotime($d)) : '—'; }
function fmt_datetime($d){ return $d ? date('d M Y, h:i A', strtotime($d)) : '—'; }

/* ---------- flash messages (one-time notices shown after a redirect) ---------- */
function flash_set($key, $msg){ $_SESSION['flash'][$key] = $msg; }
function flash_get($key){
    if (isset($_SESSION['flash'][$key])){ $m = $_SESSION['flash'][$key]; unset($_SESSION['flash'][$key]); return $m; }
    return null;
}

/* ---------- favourites (My Luxe Garage), kept in the session ---------- */
function favs(){
    if (!isset($_SESSION['favs']) || !is_array($_SESSION['favs'])) $_SESSION['favs'] = [];
    return $_SESSION['favs'];
}
function is_fav($id){ return in_array($id, favs(), true); }
function fav_count(){ return count(favs()); }
/* The heart button: a tiny form that posts the car slug to the current page (boot.php does the rest) */
function heart_form($slug, $class, $title, $inner){
    return '<form method="post" action="' . e($_SERVER['REQUEST_URI'] ?? base('')) . '" class="heart-form">' . csrf_field()
         . '<input type="hidden" name="fav" value="' . e($slug) . '">'
         . '<button type="submit" class="' . e($class) . '" title="' . e($title) . '" aria-label="' . e($title) . '">' . $inner . '</button></form>';
}
/* A Logout button (a form, so it cannot be triggered by a link on another site) */
function logout_form($class = 'btn btn--o btn--sm', $label = 'Logout'){
    return '<form method="post" action="' . e(base('logout')) . '" class="inline-form">' . csrf_field()
         . '<button type="submit" class="' . e($class) . '">' . e($label) . '</button></form>';
}
