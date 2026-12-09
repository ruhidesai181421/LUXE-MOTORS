<?php
/* ================================================================
   LUXE MOTORS — admin.php
   The Admin Panel. Only people in the `admins` table can enter.
     /admin             -> dashboard
     /admin/cars        -> panel/cars.php   (and so on for each tab)
     /admin/login       -> the sign-in page
   If someone who is not signed in opens ANY admin address, they are sent to /admin/login.
   ================================================================ */
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/security.php';
start_secure_session();
send_security_headers(true);          /* admin pages are never kept by the browser */
csrf_guard();

require_once __DIR__ . '/includes/data.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/cars.php';
require_once __DIR__ . '/includes/users.php';
require_once __DIR__ . '/includes/icons.php';
require_once __DIR__ . '/includes/settings.php';
require_once __DIR__ . '/panel/functions.php';

$tab = $_GET['tab'] ?? 'dashboard';

/* ---------- logout (a form with a secret token) ---------- */
if (($_POST['form'] ?? '') === 'admin_logout'){
    unset($_SESSION['admin_id'], $_SESSION['admin_seen'], $_SESSION['admin_after']);
    session_regenerate_id(true);
    redirect_to(admin_url(['tab' => 'login']));
}

/* ---------- not signed in: always go to the login page ---------- */
if (!is_admin()){
    if ($tab !== 'login'){
        $want = $_SERVER['REQUEST_URI'] ?? '';            /* come back here after signing in */
        if (strpos($want, base('admin')) === 0 && strlen($want) < 300 && !preg_match('/[\r\n]/', $want)) $_SESSION['admin_after'] = $want;
        redirect_to(admin_url(['tab' => 'login']));
    }
    load_brands();
    include __DIR__ . '/panel/login.php';
    exit;
}
if ($tab === 'login') redirect_to(admin_url());

/* ---------- signed in ---------- */
load_cars(true);          /* the admin sees deleted cars too, so old sales and bookings still show their car */
load_brands();
load_settings();
$ADMIN = current_admin();
$TABS = [
    'dashboard'  => ['Dashboard',       'gauge'],
    'cars'       => ['Cars',            'car'],
    'brands'     => ['Brands',          'star'],
    'testdrives' => ['Test Drives',     'calendar'],
    'enquiries'  => ['Enquiries',       'mail'],
    'reviews'    => ['Reviews',         'msg'],
    'customers'  => ['Customers',       'users'],
    'sales'      => ['Sales',           'gem'],
    'content'    => ['Website Content', 'edit'],
    'admins'     => ['Admin Team',      'lock'],
    'activity'   => ['Activity Log',    'chart'],
];
if (!isset($TABS[$tab])) $tab = 'dashboard';

ob_start();
include __DIR__ . '/panel/' . $tab . '.php';
$CONTENT = ob_get_clean();

include __DIR__ . '/panel/layout.php';
