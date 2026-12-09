<?php
/* ================================================================
   db.php — connects to MySQL and gives us four small helpers.

   If your MySQL has a password, change the settings below.
   (XAMPP's default is user "root" with an empty password.)

   The helpers use prepared statements: the "?" marks in a query are
   filled in safely, so what a visitor types can never break the SQL.
     db_all()  -> many rows        db_row()   -> one row
     db_value()-> one single value db_exec()  -> INSERT / UPDATE / DELETE
   ================================================================ */

$DB_HOST = '127.0.0.1';
$DB_USER = 'root';
$DB_PASS = '';
$DB_NAME = 'luxe_motors';

$DB_ERROR = '';          /* the last error message (shown to the admin if a save fails) */

mysqli_report(MYSQLI_REPORT_OFF);
$conn = @new mysqli($DB_HOST, $DB_USER, $DB_PASS, $DB_NAME);

/* Could not connect: show a clear message instead of a blank page */
if ($conn->connect_errno){
    http_response_code(500);
    echo '<!DOCTYPE html><html><head><meta charset="UTF-8"><title>LUXE MOTORS — database</title>'
       . '<style>body{font-family:Georgia,serif;background:#F4F1EA;color:#10131B;margin:0;padding:8vh 8vw;line-height:1.7}'
       . 'code{background:#fff;padding:2px 8px;border-radius:4px}h1{font-weight:500}</style></head><body>'
       . '<h1>LUXE MOTORS</h1><p>The website cannot reach its database yet.</p><ol>'
       . '<li>Open the XAMPP control panel and start <b>Apache</b> and <b>MySQL</b>.</li>'
       . '<li>Open <code>http://localhost/phpmyadmin</code> → <b>Import</b> → choose <code>database/luxe_motors.sql</code> → <b>Go</b>.</li>'
       . '<li>If your MySQL has a password, type it in <code>includes/db.php</code>.</li></ol>'
       . '<p><small>MySQL said: ' . htmlspecialchars($conn->connect_error) . '</small></p></body></html>';
    exit;
}
$conn->set_charset('utf8mb4');

/* Run a query with its "?" values. Returns the statement, or false if it failed. */
function db_run($sql, $types = '', $params = []){
    global $conn, $DB_ERROR;
    $st = $conn->prepare($sql);
    if (!$st){ $DB_ERROR = $conn->error; return false; }
    if ($types !== '') $st->bind_param($types, ...$params);
    if (!$st->execute()){ $DB_ERROR = $st->error; $st->close(); return false; }
    return $st;
}

/* Many rows, each row is an array like ['id' => 1, 'name' => '...'] */
function db_all($sql, $types = '', $params = []){
    $st = db_run($sql, $types, $params);
    if (!$st) return [];
    $rs = $st->get_result();
    $rows = $rs ? $rs->fetch_all(MYSQLI_ASSOC) : [];
    $st->close();
    return $rows;
}

/* The first row only (or null when nothing matches) */
function db_row($sql, $types = '', $params = []){
    $rows = db_all($sql, $types, $params);
    return $rows ? $rows[0] : null;
}

/* The first column of the first row, for example a COUNT(*) */
function db_value($sql, $types = '', $params = [], $default = 0){
    $row = db_row($sql, $types, $params);
    if (!$row) return $default;
    return reset($row);
}

/* INSERT / UPDATE / DELETE. Returns true when it worked. */
function db_exec($sql, $types = '', $params = []){
    $st = db_run($sql, $types, $params);
    if (!$st) return false;
    $st->close();
    return true;
}

/* The id given to the row that was just inserted */
function db_last_id(){
    global $conn;
    return (int)$conn->insert_id;
}
