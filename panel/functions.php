<?php
/* ================================================================
   panel/functions.php — helpers used by every admin module.
   ================================================================ */

/* Link to an admin page:  admin_url(['tab' => 'cars', 'q' => 'bmw'])  ->  /admin/cars?q=bmw */
function admin_url($params = []){
    $tab = $params['tab'] ?? '';
    unset($params['tab']);
    $path = 'admin' . (($tab !== '' && $tab !== 'dashboard') ? '/' . $tab : '');
    $url = base($path);
    if ($params) $url .= '?' . http_build_query($params);
    return $url;
}

/* Go to another page and stop */
function go($url){
    redirect_to($url);
}

/* Save a line in the activity log: "Ruhi Desai — Approved test drive LM-1234" */
function log_activity($text){
    $a = current_admin();
    db_exec("INSERT INTO activity_log (admin_name, action) VALUES (?, ?)", 'ss', [$a ? $a['name'] : 'Admin', $text]);
}

/* ---------- confirm before deleting (no JavaScript, so this is a small page) ---------- */
function confirm_box($title, $text, $formName, $id, $backUrl, $extra = []){
    echo '<div class="panel confirm-box">';
    echo '<h3 class="h3">' . e($title) . '</h3>';
    echo '<p class="mt-s">' . $text . '</p>';
    echo '<form method="post" action="' . e($backUrl) . '" class="confirm-box__btns">' . csrf_field();
    echo '<input type="hidden" name="form" value="' . e($formName) . '">';
    echo '<input type="hidden" name="id" value="' . e($id) . '">';
    foreach ($extra as $k => $v) echo '<input type="hidden" name="' . e($k) . '" value="' . e($v) . '">';
    echo '<button class="btn btn--danger" type="submit">Yes, delete it</button>';
    echo '<a class="btn btn--o" href="' . e($backUrl) . '">No, go back</a>';
    echo '</form></div>';
}

/* ---------- photo upload ----------
   Saves a picture from a form <input type="file"> into the uploads folder.
   Returns ['path' => 'uploads/xxx.jpg'] or ['error' => 'message'].
   Returns ['path' => ''] if no file was chosen. */
function save_upload($field, $prefix = 'photo'){
    if (empty($_FILES[$field]) || $_FILES[$field]['error'] === UPLOAD_ERR_NO_FILE) return ['path' => ''];
    $f = $_FILES[$field];
    if ($f['error'] !== UPLOAD_ERR_OK) return ['error' => 'The photo could not be uploaded (error ' . (int)$f['error'] . '). Try a smaller file.'];
    if ($f['size'] > 3 * 1024 * 1024) return ['error' => 'The photo is larger than 3 MB. Please choose a smaller one.'];
    $info = @getimagesize($f['tmp_name']);
    $types = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png'];
    if (defined('IMAGETYPE_WEBP')) $types[IMAGETYPE_WEBP] = 'webp';
    if (!$info || !isset($types[$info[2]])) return ['error' => 'Please upload a JPG, PNG or WEBP picture.'];
    $dir = dirname(__DIR__) . '/uploads';
    if (!is_dir($dir)) @mkdir($dir, 0775, true);
    $name = $prefix . '-' . substr(md5(uniqid('', true)), 0, 10) . '.' . $types[$info[2]];
    if (!@move_uploaded_file($f['tmp_name'], $dir . '/' . $name)) return ['error' => 'The server could not save the photo. Is the uploads folder writable?'];
    return ['path' => 'uploads/' . $name];
}

/* Delete an uploaded file from the uploads folder (internet links are left alone) */
function delete_upload($path){
    if (!$path || strpos($path, 'uploads/') !== 0) return;
    /* keep the file if any car, gallery photo, colour or brand still uses it */
    $uses = (int)db_value("SELECT (SELECT COUNT(*) FROM cars WHERE image = ?) + (SELECT COUNT(*) FROM car_images WHERE url = ?)
                           + (SELECT COUNT(*) FROM car_colours WHERE photo = ?) + (SELECT COUNT(*) FROM brands WHERE image = ?)", 'ssss', [$path, $path, $path, $path]);
    if ($uses > 0) return;
    $file = dirname(__DIR__) . '/' . $path;
    if (is_file($file)) @unlink($file);
}

/* The photo for a form: a file the admin chose, or else a link they pasted, or else the old value */
function photo_from_form($fileField, $linkField, $old = '', $prefix = 'photo'){
    $up = save_upload($fileField, $prefix);
    if (isset($up['error'])) return ['error' => $up['error']];
    if ($up['path'] !== ''){
        return ['path' => $up['path']];
    }
    $link = trim($_POST[$linkField] ?? '');
    if ($link !== ''){
        if (!preg_match('#^(https?://|uploads/|images/)#i', $link)) return ['error' => 'A photo link must start with http:// or https://'];
        return ['path' => $link];
    }
    return ['path' => $old];
}

/* ---------- page numbers ---------- */
function page_number(){ return max(1, (int)($_GET['p'] ?? 1)); }
function pager($total, $perPage, $params){
    $pages = (int)ceil($total / $perPage);
    if ($pages <= 1) return;
    $cur = page_number();
    echo '<nav class="pager" aria-label="Pages">';
    for ($i = 1; $i <= $pages; $i++){
        $params['p'] = $i;
        echo '<a' . ($i === $cur ? ' class="on"' : '') . ' href="' . e(admin_url($params)) . '">' . $i . '</a>';
    }
    echo '</nav>';
}

/* ---------- CSV download ---------- */
function csv_download($filename, $headers, $rows){
    while (ob_get_level() > 0) ob_end_clean();
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF");   /* so Excel shows ₹ and accents correctly */
    fputcsv($out, $headers);
    foreach ($rows as $r) fputcsv($out, $r);
    fclose($out);
    exit;
}

/* A short url-friendly name: "BMW M5 Competition" -> "bmw-m5-competition" */
function make_slug($text){
    $s = strtolower(trim(preg_replace('/[^a-z0-9]+/i', '-', $text), '-'));
    return $s === '' ? 'car' : $s;
}

/* Choices used in several forms */
function body_types(){ return ['Sedan', 'SUV', 'Coupé', 'Sports Car', 'Convertible', 'Electric']; }
function avail_choices(){ return ['In Stock', 'Limited', 'On Order', 'Sold']; }
function td_statuses(){ return ['Pending', 'Approved', 'Rejected', 'Completed', 'Cancelled']; }

/* A small bar for charts: bar_row('BMW', 6, 10) */
function bar_row($label, $value, $max, $text = ''){
    $w = $max > 0 ? max(2, round($value / $max * 100)) : 0;
    echo '<div class="bar"><span class="bar__l">' . e($label) . '</span><span class="bar__t"><i style="width:' . $w . '%"></i></span><b class="bar__v">' . e($text !== '' ? $text : $value) . '</b></div>';
}

/* Numbers shown next to the sidebar links */
function sidebar_counts(){
    return [
        'testdrives' => (int)db_value("SELECT COUNT(*) FROM test_drives WHERE status = 'Pending'"),
        'enquiries'  => (int)db_value("SELECT COUNT(*) FROM enquiries WHERE status = 'New'"),
        'reviews'    => (int)db_value("SELECT COUNT(*) FROM reviews WHERE status = 'Pending'"),
    ];
}

/* Can this car be chosen in a form? A deleted car can only stay on a record that already uses it. */
function car_usable($carRow, $currentCarRow = 0){
    $c = car_by_row($carRow);
    if (!$c) return false;
    return !$c['deleted'] || (int)$carRow === (int)$currentCarRow;
}
