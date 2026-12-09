<?php
/* ================================================================
   security.php — session settings, CSRF protection, login limits
   and safe "go back after login" handling.
   ================================================================ */

/* Start the session with safer settings.
   The cookie is private to this project folder, so another project
   on localhost (or an old copy of this one) can never share the login. */
function start_secure_session(){
    if (session_status() === PHP_SESSION_ACTIVE) return;
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    $https = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    $params = ['lifetime' => 0, 'path' => base(''), 'secure' => $https, 'httponly' => true, 'samesite' => 'Lax'];
    if (PHP_VERSION_ID >= 70300){
        session_set_cookie_params($params);
    } else {
        session_set_cookie_params(0, base(''), '', $https, true);
    }
    session_name('LMSESSID');
    session_start();
    enforce_timeouts();
}

/* Log people out after a period of no activity */
function enforce_timeouts(){
    $now = time();
    if (!empty($_SESSION['admin_id'])){
        if ($now - ($_SESSION['admin_seen'] ?? $now) > 30 * 60){          /* admin: 30 minutes */
            unset($_SESSION['admin_id'], $_SESSION['admin_seen']);
            $_SESSION['flash']['admin_err'] = 'You were signed out after 30 minutes without activity. Please sign in again.';
        } else {
            $_SESSION['admin_seen'] = $now;
        }
    }
    if (!empty($_SESSION['user_id'])){
        if ($now - ($_SESSION['user_seen'] ?? $now) > 3 * 3600){           /* customer: 3 hours */
            unset($_SESSION['user_id'], $_SESSION['user_seen']);
        } else {
            $_SESSION['user_seen'] = $now;
        }
    }
}

/* Headers sent on every page */
function send_security_headers($private = false){
    header('X-Frame-Options: SAMEORIGIN');
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: same-origin');
    if ($private){      /* pages with personal data must not be kept by the browser (Back button after logout) */
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
        header('Pragma: no-cache');
    }
}

/* ---------- CSRF: every form carries a secret token that only our own pages know ---------- */
function csrf_token(){
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}
function csrf_field(){
    return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') . '">';
}
/* Stop any POST request that does not carry the right token */
function csrf_guard(){
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') return;
    $sent = $_POST['csrf_token'] ?? '';
    if (is_string($sent) && hash_equals(csrf_token(), $sent)) return;
    http_response_code(419);
    echo '<!DOCTYPE html><html><head><meta charset="UTF-8"><title>Please try again</title>'
       . '<style>body{font-family:Georgia,serif;background:#F4F1EA;color:#10131B;padding:10vh 8vw;line-height:1.7}a{color:#4A3160}</style></head><body>'
       . '<h1>Please try again</h1><p>Your form could not be checked (the page was open for too long, or the request did not come from this website).</p>'
       . '<p><a href="' . htmlspecialchars(base(''), ENT_QUOTES, 'UTF-8') . '">← Back to LUXE MOTORS</a></p></body></html>';
    exit;
}

/* ---------- limit wrong passwords: 5 tries, then wait 10 minutes ---------- */
function throttle_ok($scope){
    $a = $_SESSION['throttle'][$scope] ?? ['n' => 0, 't' => 0];
    if (time() - $a['t'] > 600) return true;
    return $a['n'] < 5;
}
function throttle_fail($scope){
    $a = $_SESSION['throttle'][$scope] ?? ['n' => 0, 't' => 0];
    if (time() - $a['t'] > 600) $a = ['n' => 0, 't' => 0];
    $a['n']++; $a['t'] = time();
    $_SESSION['throttle'][$scope] = $a;
}
function throttle_reset($scope){ unset($_SESSION['throttle'][$scope]); }

/* ---------- after login, go back to where the visitor wanted to be ----------
   The wish is kept in the session (never in the web address). Only our own
   page names are accepted, so it can not be used to send someone elsewhere. */
function remember_target($path){
    $path = trim((string)$path, '/');
    if (preg_match('~^(collection|car/[a-z0-9-]+|test-drive|dashboard|garage|luxe-match|colour-studio|about|story/[a-z0-9-]+|showroom)$~', $path)){
        $_SESSION['after_login'] = $path;
    }
}
function take_target($default){
    $t = $_SESSION['after_login'] ?? '';
    unset($_SESSION['after_login']);
    return $t !== '' ? base($t) : $default;
}

/* Go to another page and stop */
function redirect_to($url){
    header('Location: ' . $url);
    exit;
}
