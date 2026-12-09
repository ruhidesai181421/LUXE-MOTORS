<?php
/* LUXE MOTORS — Central clean-URL router.
   Admin remains a separate protected entry point in admin.php. */
$route = trim((string)($_GET['route'] ?? 'home'), '/');
$routes = [
    '' => ['page'=>'home', 'view'=>'home'],
    'home' => ['page'=>'home', 'view'=>'home'],
    'collection' => ['page'=>'collection', 'view'=>'collection'],
    'test-drive' => ['page'=>'testdrive', 'view'=>'testdrive'],
    'about' => ['page'=>'about', 'view'=>'about'],
    'login' => ['page'=>'login', 'view'=>'login'],
    'register' => ['page'=>'register', 'view'=>'register'],
    'dashboard' => ['page'=>'dashboard', 'view'=>'dashboard'],
    'luxe-match' => ['page'=>'match', 'view'=>'match'],
    'garage' => ['page'=>'garage', 'view'=>'garage'],
    'colour-studio' => ['page'=>'colour', 'view'=>'colour'],
    'showroom' => ['page'=>'showroom', 'view'=>'showroom'],
    'logout' => ['page'=>'logout', 'view'=>null],
    'missing' => ['page'=>'missing', 'view'=>'missing'],
    'car' => ['page'=>'car', 'view'=>'car'],
    'story' => ['page'=>'story', 'view'=>'story'],
];
if (!isset($routes[$route])) {
    $route = 'missing';
    http_response_code(404);
}
$PAGE = $routes[$route]['page'];
$_GET['page'] = $PAGE;
if ($route === 'logout') $_GET['action'] = 'logout';
require __DIR__ . '/includes/boot.php';
if ($PAGE === 'dashboard') require_login('dashboard');
if ($PAGE === 'logout') exit;
$view = $routes[$route]['view'] ?: 'missing';
ob_start();
include __DIR__ . '/pages/' . $view . '.php';
$HTML = ob_get_clean();
render_page($TITLE ?? 'LUXE MOTORS', $PAGE, $HTML);
