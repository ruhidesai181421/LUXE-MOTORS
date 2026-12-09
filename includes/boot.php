<?php
/* ================================================================
   boot.php — runs at the start of every page:
   starts the session, loads the functions, connects to MySQL,
   reads the cars, then handles the small link actions
   (skip intro, logout, heart a car).
   ================================================================ */
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/security.php';
start_secure_session();
send_security_headers();
csrf_guard();

require_once __DIR__ . '/data.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/cars.php';
require_once __DIR__ . '/users.php';
require_once __DIR__ . '/match.php';
require_once __DIR__ . '/icons.php';
require_once __DIR__ . '/settings.php';

load_cars();
load_brands();
load_settings();

require_once dirname(__DIR__) . '/header.php';
require_once dirname(__DIR__) . '/footer.php';

/* ---------- skip the opening animation ---------- */
if (isset($_GET['nointro'])){
    $_SESSION['intro_seen'] = true;
    $q = $_GET; unset($q['nointro'], $q['route']);
    header('Location: ' . app_url($q)); exit;
}

/* ---------- customer logout ---------- */
if (($_GET['action'] ?? '') === 'logout'){
    if ($_SERVER['REQUEST_METHOD'] === 'POST'){        /* only a form (with its secret token) can log out */
        unset($_SESSION['user_id'], $_SESSION['favs'], $_SESSION['user_seen']);
        session_regenerate_id(true);
        flash_set('auth', 'You have been signed out. See you soon.');
    }
    header('Location: ' . app_url(['page' => 'home'])); exit;
}

/* ---------- heart a car: add to / remove from My Luxe Garage ----------
   The heart is a small form (POST) that carries the car's slug.
   We toggle the car and send the visitor back to the same page. */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_POST['fav'])){
    $id = preg_replace('/[^a-z0-9\-]/', '', (string)$_POST['fav']);
    if (car_by_id($id)){
        flash_set('garage', fav_toggle($id) ? 'Saved to My Luxe Garage.' : 'Removed from My Luxe Garage.');
    }
    header('Location: ' . ($_SERVER['REQUEST_URI'] ?? base('')));
    exit;
}
