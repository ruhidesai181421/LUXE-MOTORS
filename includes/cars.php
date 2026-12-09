<?php
/* ================================================================
   cars.php — reads the cars and brands from MySQL into PHP arrays.
   Every page then uses $CARS and $BRANDS (no query inside pages).
   ================================================================ */

$CARS = [];       /* all cars */
$COLIMGS = [];    /* colour photographs:  $COLIMGS['bmw-m5']['Alpine White'] = link */
$CUR_USER = null;  /* the logged-in customer (loaded when first needed) */
$CUR_ADMIN = null; /* the logged-in admin */

/* $withDeleted is true only in the admin panel. The public website never sees deleted cars. */
function load_cars($withDeleted = false){
    global $CARS, $COLIMGS;
    $CARS = []; $COLIMGS = [];

    $cars = db_all("SELECT c.*, b.name AS brand_name FROM cars c JOIN brands b ON b.id = c.brand_id" . ($withDeleted ? '' : " WHERE c.deleted_at IS NULL") . " ORDER BY c.id");

    /* gallery photos, colours and review averages are fetched once for all cars */
    $gallery = [];
    foreach (db_all("SELECT car_id, url FROM car_images ORDER BY car_id, sort, id") as $r){
        $gallery[$r['car_id']][] = img_url($r['url']);
    }
    $colours = [];
    foreach (db_all("SELECT car_id, name, hex_value, status, photo FROM car_colours ORDER BY car_id, id") as $r){
        $colours[$r['car_id']][] = $r;
    }
    $ratings = [];
    foreach (db_all("SELECT car_id, ROUND(AVG(rating), 1) AS avg_rating, COUNT(*) AS n FROM reviews WHERE status = 'Approved' GROUP BY car_id") as $r){
        $ratings[$r['car_id']] = $r;
    }

    foreach ($cars as $r){
        $id = (int)$r['id'];
        $img = img_url($r['image']);
        $g = $gallery[$id] ?? [];
        if (!$g) $g = [$img];

        $col = []; $colPhotos = [];
        foreach (($colours[$id] ?? []) as $x){
            $col[] = [$x['name'], $x['hex_value'], $x['status']];
            if (!empty($x['photo'])) $colPhotos[$x['name']] = img_url($x['photo']);
        }
        if ($colPhotos) $COLIMGS[$r['slug']] = $colPhotos;

        $CARS[] = [
            'row_id' => $id, 'deleted' => !empty($r['deleted_at']), 'id' => $r['slug'], 'brand' => $r['brand_name'], 'div' => $r['division'],
            'model' => $r['model'], 'variant' => $r['variant'], 'price' => (int)$r['price'],
            'type' => $r['body_type'], 'avail' => $r['availability'], 'zone' => $r['zone'],
            'img' => $img, 'g' => $g,
            'engine' => $r['engine'], 'power' => $r['power'], 'torque' => $r['torque'],
            'accel' => $r['accel'], 'top' => $r['top_speed'], 'gear' => $r['gearbox'],
            'drive' => $r['drivetrain'], 'seats' => (int)$r['seats'], 'fuel' => $r['fuel'],
            'p' => (int)$r['score_p'], 'c' => (int)$r['score_c'], 'l' => (int)$r['score_l'],
            'tags' => (string)$r['tags'] === '' ? [] : explode(',', (string)$r['tags']),
            'blurb' => $r['blurb'], 'why' => $r['why_text'], 'feat' => (bool)$r['featured'],
            'col' => $col,
            'rating' => isset($ratings[$id]) ? (float)$ratings[$id]['avg_rating'] : 0,
            'rcount' => isset($ratings[$id]) ? (int)$ratings[$id]['n'] : 0,
        ];
    }
}

/* Brands: the text comes from MySQL, the photo falls back to the one in data.php */
function load_brands(){
    global $BRANDS;
    $fallback = [];
    foreach ($BRANDS as $b) $fallback[$b['name']] = $b;

    $rows = db_all("SELECT * FROM brands ORDER BY id");
    if (!$rows) return;
    $out = [];
    foreach ($rows as $r){
        $old = $fallback[$r['name']] ?? [];
        $img = img_url($r['image']);
        if ($img === '' && !empty($old['img'])) $img = $old['img'];
        $out[] = [
            'row_id' => (int)$r['id'], 'name' => $r['name'], 'blurb' => $r['blurb'] ?? '',
            'img' => $img, 'zone' => $r['zone'] ?: strtolower(str_replace(['-', ' '], '', $r['name'])),
            'filter' => ['page' => 'collection', 'brand' => $r['name']],
        ];
    }
    $BRANDS = $out;
}

/* Approved reviews of one car (newest first) */
function car_reviews($carRowId){
    return db_all("SELECT r.*, u.name AS customer FROM reviews r JOIN users u ON u.id = r.user_id
                   WHERE r.car_id = ? AND r.status = 'Approved' ORDER BY r.created_at DESC", 'i', [$carRowId]);
}
