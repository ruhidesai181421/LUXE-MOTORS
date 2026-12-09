<?php
/* ================================================================
   users.php — customers, login, garage, test drives, enquiries,
   reviews and notifications (everything a customer can do).
   The admin side has its own functions in panel/functions.php.
   ================================================================ */

/* ---------- customers ---------- */
function user_by_id($id){ return db_row("SELECT * FROM users WHERE id = ?", 'i', [(int)$id]); }
function user_by_email($email){ return db_row("SELECT * FROM users WHERE email = ?", 's', [strtolower(trim($email))]); }

/* The customer who is logged in now (a row from the users table), or null */
function current_user(){
    global $CUR_USER;
    if (empty($_SESSION['user_id'])) return null;
    if ($CUR_USER === null){
        $CUR_USER = user_by_id((int)$_SESSION['user_id']) ?: false;
        if ($CUR_USER && $CUR_USER['status'] === 'Blocked'){   /* blocked while logged in */
            unset($_SESSION['user_id']);
            $CUR_USER = false;
        }
    }
    return $CUR_USER ?: null;
}
function is_logged_in(){ return current_user() !== null; }

/* Send visitors who are not logged in to the login page */
function require_login($page = 'dashboard'){
    if (!is_logged_in()){
        remember_target(str_replace(base(''), '', app_url(['page' => $page])));   /* kept in the session, not in the address bar */
        flash_set('auth', 'Please sign in to continue.');
        redirect_to(app_url(['page' => 'login']));
    }
}

/* Try to log a customer in. Returns 'ok', 'bad' or 'blocked'. */
function customer_login($email, $password){
    $u = user_by_email($email);
    if (!$u || !password_verify($password, $u['password'])) return 'bad';
    if ($u['status'] === 'Blocked') return 'blocked';
    session_regenerate_id(true);               /* a fresh session id after login (stops session fixation) */
    $_SESSION['user_id'] = (int)$u['id'];
    $_SESSION['user_seen'] = time();
    sync_favs((int)$u['id']);
    return 'ok';
}

/* Create a new customer. Returns the new id. */
function customer_register($name, $email, $contact, $city, $password){
    db_exec("INSERT INTO users (name, email, contact, city, password) VALUES (?, ?, ?, ?, ?)",
            'sssss', [$name, strtolower(trim($email)), $contact, $city, password_hash($password, PASSWORD_DEFAULT)]);
    return db_last_id();
}

/* ---------- garage (favourites) ----------
   Guests keep favourites in the session. Logged-in customers also have
   them saved in the database, so they are still there next time. */
function sync_favs($userId){
    $mine = favs();
    $saved = db_all("SELECT c.slug FROM favourites f JOIN cars c ON c.id = f.car_id WHERE f.user_id = ?", 'i', [$userId]);
    $have = [];
    foreach ($saved as $r) $have[] = $r['slug'];
    foreach ($mine as $slug){          /* guest favourites are saved to the account */
        if (!in_array($slug, $have, true)){
            $car = car_by_id($slug);
            if ($car) db_exec("INSERT IGNORE INTO favourites (user_id, car_id) VALUES (?, ?)", 'ii', [$userId, $car['row_id']]);
        }
    }
    $_SESSION['favs'] = array_values(array_unique(array_merge($mine, $have)));
}

/* Heart / un-heart a car. Returns true if it is now in the garage. */
function fav_toggle($slug){
    $car = car_by_id($slug);
    if (!$car) return false;
    $list = favs();
    $user = current_user();
    if (in_array($slug, $list, true)){
        $_SESSION['favs'] = array_values(array_diff($list, [$slug]));
        if ($user) db_exec("DELETE FROM favourites WHERE user_id = ? AND car_id = ?", 'ii', [$user['id'], $car['row_id']]);
        return false;
    }
    $_SESSION['favs'][] = $slug;
    if ($user) db_exec("INSERT IGNORE INTO favourites (user_id, car_id) VALUES (?, ?)", 'ii', [$user['id'], $car['row_id']]);
    return true;
}

/* ---------- notifications ---------- */
function notify($userId, $message){
    if (!$userId) return;
    db_exec("INSERT INTO notifications (user_id, message) VALUES (?, ?)", 'is', [(int)$userId, $message]);
}
function notif_count(){
    $u = current_user();
    if (!$u) return 0;
    return (int)db_value("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0", 'i', [$u['id']]);
}

/* ---------- test drives ---------- */
function drive_slots(){
    return ['10:00 – 11:30 AM', '12:00 – 01:30 PM', '02:30 – 04:00 PM', '05:00 – 06:30 PM'];
}
/* Is this car already booked for that day and slot? (rejected / cancelled ones do not count) */
function slot_taken($carRowId, $date, $slot, $exceptId = 0){
    return (int)db_value("SELECT COUNT(*) FROM test_drives WHERE car_id = ? AND drive_date = ? AND time_slot = ?
                          AND status IN ('Pending','Approved') AND id <> ?", 'issi', [(int)$carRowId, $date, $slot, (int)$exceptId]) > 0;
}
/* A short unique booking reference, e.g. LM-7K2Q9A */
function new_drive_ref(){
    do {
        $ref = 'LM-' . strtoupper(substr(md5(uniqid('', true)), 0, 6));
    } while (db_value("SELECT COUNT(*) FROM test_drives WHERE ref = ?", 's', [$ref]) > 0);
    return $ref;
}

/* ---------- enquiries ---------- */
function enquiry_add($userId, $name, $email, $subject, $message){
    return db_exec("INSERT INTO enquiries (user_id, name, email, subject, message) VALUES (?, ?, ?, ?, ?)",
                   'issss', [$userId ?: null, $name, $email, $subject, $message]);
}

/* ---------- reviews ---------- */
/* One review per customer per car. Writing again replaces the old one (and needs approval again). */
function review_save($userId, $carRowId, $rating, $comment){
    $rating = max(1, min(5, (int)$rating));
    return db_exec("INSERT INTO reviews (user_id, car_id, rating, comment, status) VALUES (?, ?, ?, ?, 'Pending')
                    ON DUPLICATE KEY UPDATE rating = VALUES(rating), comment = VALUES(comment), status = 'Pending', admin_reply = NULL, created_at = NOW()",
                   'iiis', [(int)$userId, (int)$carRowId, $rating, $comment]);
}
function my_review($userId, $carRowId){
    return db_row("SELECT * FROM reviews WHERE user_id = ? AND car_id = ?", 'ii', [(int)$userId, (int)$carRowId]);
}

/* ---------- admin login (the admin has a separate table and a separate session key) ---------- */
function current_admin(){
    global $CUR_ADMIN;
    if (empty($_SESSION['admin_id'])) return null;
    if ($CUR_ADMIN === null){
        $CUR_ADMIN = db_row("SELECT * FROM admins WHERE id = ?", 'i', [(int)$_SESSION['admin_id']]) ?: false;
        if (!$CUR_ADMIN) unset($_SESSION['admin_id']);
    }
    return $CUR_ADMIN ?: null;
}
function is_admin(){ return current_admin() !== null; }
