<?php
/* Admin — add or edit one car, with its main photo, gallery photos and paint colours.
   Opened from panel/cars.php  (?tab=cars&mode=new   or   ?tab=cars&mode=edit&id=5) */
$isNew = ($mode === 'new');
$carId = $isNew ? 0 : (int)($_GET['id'] ?? 0);
$car = $isNew ? null : db_row("SELECT * FROM cars WHERE id = ?", 'i', [$carId]);
if (!$isNew && !$car){ echo '<div class="empty"><p>That car could not be found.</p></div>'; return; }
$formUrl = $isNew ? admin_url(['tab' => 'cars', 'mode' => 'new']) : admin_url(['tab' => 'cars', 'mode' => 'edit', 'id' => $carId]);
$errors = [];

/* ---------- save the main form ---------- */
if (($_POST['form'] ?? '') === 'car_save'){
    $v = [
        'brand_id' => (int)($_POST['brand_id'] ?? 0), 'division' => trim($_POST['division'] ?? ''),
        'model' => trim($_POST['model'] ?? ''), 'variant' => trim($_POST['variant'] ?? ''),
        'lakh' => (float)($_POST['lakh'] ?? 0), 'body_type' => $_POST['body_type'] ?? 'Sedan',
        'availability' => $_POST['availability'] ?? 'In Stock',
        'engine' => trim($_POST['engine'] ?? ''), 'power' => trim($_POST['power'] ?? ''), 'torque' => trim($_POST['torque'] ?? ''),
        'accel' => trim($_POST['accel'] ?? ''), 'top_speed' => trim($_POST['top_speed'] ?? ''), 'gearbox' => trim($_POST['gearbox'] ?? ''),
        'drivetrain' => trim($_POST['drivetrain'] ?? ''), 'seats' => (int)($_POST['seats'] ?? 5), 'fuel' => trim($_POST['fuel'] ?? ''),
        'score_p' => (int)($_POST['score_p'] ?? 7), 'score_c' => (int)($_POST['score_c'] ?? 7), 'score_l' => (int)($_POST['score_l'] ?? 7),
        'tags' => trim($_POST['tags'] ?? ''), 'blurb' => trim($_POST['blurb'] ?? ''), 'why_text' => trim($_POST['why_text'] ?? ''),
        'featured' => isset($_POST['featured']) ? 1 : 0,
    ];
    $brandRow = db_row("SELECT * FROM brands WHERE id = ?", 'i', [$v['brand_id']]);
    if (!$brandRow) $errors[] = 'Please choose a brand.';
    if ($v['model'] === '') $errors[] = 'Please enter the model name.';
    if ($v['lakh'] <= 0) $errors[] = 'Please enter the price in ₹ Lakh (for example 52.5, or 185 for ₹ 1.85 Crore).';
    if (!in_array($v['body_type'], body_types(), true)) $errors[] = 'Please choose a body type.';
    if (!in_array($v['availability'], avail_choices(), true)) $errors[] = 'Please choose a status.';
    $oldImage = $car['image'] ?? '';
    $photo = photo_from_form('photo_file', 'photo_link', $oldImage, 'car');
    if (isset($photo['error'])) $errors[] = $photo['error'];
    elseif ($photo['path'] === '') $errors[] = 'Please upload a main photo or paste a photo link.';

    if (!$errors){
        $v['seats'] = max(1, min(9, $v['seats']));
        foreach (['score_p', 'score_c', 'score_l'] as $k) $v[$k] = max(1, min(10, $v[$k]));
        $tags = implode(',', array_filter(array_map('trim', explode(',', strtolower($v['tags'])))));
        $zone = $v['division'] === 'M' ? 'm' : ($brandRow['zone'] ?: 'bmw');
        $price = (int)round($v['lakh'] * 100000);

        /* column, type, value — the INSERT / UPDATE query is built from this list */
        $cols = [
            ['brand_id', 'i', $v['brand_id']], ['division', 's', $v['division']], ['model', 's', $v['model']], ['variant', 's', $v['variant']],
            ['price', 'i', $price], ['body_type', 's', $v['body_type']], ['availability', 's', $v['availability']], ['zone', 's', $zone],
            ['image', 's', $photo['path']], ['engine', 's', $v['engine']], ['power', 's', $v['power']], ['torque', 's', $v['torque']],
            ['accel', 's', $v['accel']], ['top_speed', 's', $v['top_speed']], ['gearbox', 's', $v['gearbox']], ['drivetrain', 's', $v['drivetrain']],
            ['seats', 'i', $v['seats']], ['fuel', 's', $v['fuel']], ['score_p', 'i', $v['score_p']], ['score_c', 'i', $v['score_c']],
            ['score_l', 'i', $v['score_l']], ['tags', 's', $tags], ['blurb', 's', $v['blurb']], ['why_text', 's', $v['why_text']], ['featured', 'i', $v['featured']],
        ];
        $types = ''; $params = []; $names = [];
        foreach ($cols as $c){ $names[] = $c[0]; $types .= $c[1]; $params[] = $c[2]; }

        if ($isNew){
            $slug = make_slug($brandRow['name'] . ' ' . $v['model'] . ' ' . $v['variant']); $base = $slug; $n = 2;
            while (db_value("SELECT COUNT(*) FROM cars WHERE slug = ?", 's', [$slug]) > 0){ $slug = $base . '-' . $n; $n++; }
            $sql = "INSERT INTO cars (slug, " . implode(', ', $names) . ") VALUES (?, " . implode(', ', array_fill(0, count($names), '?')) . ")";
            $ok = db_exec($sql, 's' . $types, array_merge([$slug], $params));
            $newId = db_last_id();
        } else {
            $sql = "UPDATE cars SET " . implode(' = ?, ', $names) . " = ? WHERE id = ?";
            $ok = db_exec($sql, $types . 'i', array_merge($params, [$carId]));
            $newId = $carId;
        }
        if ($ok){
            if (!$isNew && !empty($oldImage) && $oldImage !== $photo['path']) delete_upload($oldImage);   /* a replaced upload is removed */
            log_activity(($isNew ? 'Added car ' : 'Updated car ') . $brandRow['name'] . ' ' . $v['model']);
            flash_set('admin', $isNew ? 'The car was added. You can now add gallery photos and colours below.' : 'The car was updated.');
            go(admin_url(['tab' => 'cars', 'mode' => 'edit', 'id' => $newId]));
        }
        $errors[] = 'The car could not be saved: ' . $DB_ERROR;
    }
    /* keep what the admin typed */
    $car = ['brand_id' => $v['brand_id'], 'division' => $v['division'], 'model' => $v['model'], 'variant' => $v['variant'], 'price' => (int)round($v['lakh'] * 100000),
            'body_type' => $v['body_type'], 'availability' => $v['availability'], 'engine' => $v['engine'], 'power' => $v['power'], 'torque' => $v['torque'],
            'accel' => $v['accel'], 'top_speed' => $v['top_speed'], 'gearbox' => $v['gearbox'], 'drivetrain' => $v['drivetrain'], 'seats' => $v['seats'],
            'fuel' => $v['fuel'], 'score_p' => $v['score_p'], 'score_c' => $v['score_c'], 'score_l' => $v['score_l'], 'tags' => $v['tags'], 'blurb' => $v['blurb'],
            'why_text' => $v['why_text'], 'featured' => $v['featured'], 'image' => $car['image'] ?? ''];
}

/* ---------- gallery and colours (only when editing an existing car) ---------- */
if (!$isNew && $_SERVER['REQUEST_METHOD'] === 'POST'){
    $form = $_POST['form'] ?? '';
    $back = admin_url(['tab' => 'cars', 'mode' => 'edit', 'id' => $carId]);

    if ($form === 'img_add'){
        $p = photo_from_form('img_file', 'img_link', '', 'gallery');
        if (isset($p['error'])) flash_set('admin_err', $p['error']);
        elseif ($p['path'] === '') flash_set('admin_err', 'Please choose a photo to upload or paste a link.');
        else {
            $next = (int)db_value("SELECT COALESCE(MAX(sort), 0) + 1 FROM car_images WHERE car_id = ?", 'i', [$carId]);
            db_exec("INSERT INTO car_images (car_id, url, caption, sort) VALUES (?, ?, ?, ?)", 'issi', [$carId, $p['path'], trim($_POST['caption'] ?? ''), $next]);
            log_activity('Added a gallery photo to ' . $car['model']);
            flash_set('admin', 'Gallery photo added.');
        }
        go($back);
    }
    if ($form === 'img_delete'){
        $im = db_row("SELECT * FROM car_images WHERE id = ? AND car_id = ?", 'ii', [(int)$_POST['id'], $carId]);
        if ($im && $im['url'] === $car['image']){
            flash_set('admin_err', 'This is the main photo. Make another photo the main photo first, then remove this one.');
        } elseif ($im){
            db_exec("DELETE FROM car_images WHERE id = ?", 'i', [$im['id']]);
            delete_upload($im['url']);              /* the file is removed only if nothing else uses it */
            flash_set('admin', 'Gallery photo removed.');
        }
        go($back);
    }
    if ($form === 'img_main'){
        $im = db_row("SELECT * FROM car_images WHERE id = ? AND car_id = ?", 'ii', [(int)$_POST['id'], $carId]);
        if ($im){ db_exec("UPDATE cars SET image = ? WHERE id = ?", 'si', [$im['url'], $carId]); flash_set('admin', 'That photo is now the main photo.'); }
        go($back);
    }
    if ($form === 'col_add' || $form === 'col_save'){
        $name = trim($_POST['name'] ?? ''); $hex = trim($_POST['hex'] ?? ''); $st = trim($_POST['status'] ?? 'In Stock');
        $colId = (int)($_POST['id'] ?? 0);
        $old = $form === 'col_save' ? db_row("SELECT * FROM car_colours WHERE id = ? AND car_id = ?", 'ii', [$colId, $carId]) : null;
        $p = photo_from_form('col_file', 'col_link', $old['photo'] ?? '', 'colour');
        if ($name === '' || !preg_match('/^#[0-9a-fA-F]{6}$/', $hex)) flash_set('admin_err', 'Please enter a colour name and choose a colour.');
        elseif (isset($p['error'])) flash_set('admin_err', $p['error']);
        else {
            if ($form === 'col_add'){
                db_exec("INSERT INTO car_colours (car_id, name, hex_value, status, photo) VALUES (?, ?, ?, ?, ?)", 'issss', [$carId, $name, $hex, $st, $p['path'] ?: null]);
                flash_set('admin', 'Colour added.');
            } elseif ($old){
                db_exec("UPDATE car_colours SET name = ?, hex_value = ?, status = ?, photo = ? WHERE id = ?", 'ssssi', [$name, $hex, $st, $p['path'] ?: null, $colId]);
                if (!empty($old['photo']) && $old['photo'] !== $p['path']) delete_upload($old['photo']);
                flash_set('admin', 'Colour saved.');
            }
        }
        go($back . '#colours');
    }
    if ($form === 'col_delete'){
        $co = db_row("SELECT * FROM car_colours WHERE id = ? AND car_id = ?", 'ii', [(int)$_POST['id'], $carId]);
        if ($co){ db_exec("DELETE FROM car_colours WHERE id = ?", 'i', [$co['id']]); delete_upload($co['photo']); flash_set('admin', 'Colour removed.'); }
        go($back . '#colours');
    }
}

$brandsDb = db_all("SELECT * FROM brands ORDER BY id");
$images  = $isNew ? [] : db_all("SELECT * FROM car_images WHERE car_id = ? ORDER BY sort, id", 'i', [$carId]);
$colours = $isNew ? [] : db_all("SELECT * FROM car_colours WHERE car_id = ? ORDER BY id", 'i', [$carId]);
$val = function($k, $d = '') use ($car){ return e($car[$k] ?? $d); };
$priceLakh = $car ? rtrim(rtrim(number_format($car['price'] / 100000, 2, '.', ''), '0'), '.') : '';
?>
<div class="adm-bar">
  <h2 class="h3"><?php echo $isNew ? 'Add a <em class="it">new car</em>' : 'Edit <em class="it">' . e($car['model']) . '</em>'; ?></h2>
  <a class="link-arrow" href="<?php echo e(admin_url(['tab' => 'cars'])); ?>">← Back to all cars</a>
</div>
<?php if ($errors): ?><div class="form-err"><?php echo implode('<br>', array_map('e', $errors)); ?></div><?php endif; ?>

<form class="panel adm-form" method="post" enctype="multipart/form-data" action="<?php echo e($formUrl); ?>"><?php echo csrf_field(); ?>
  <input type="hidden" name="form" value="car_save">
  <h4 class="adm-form__h">Basic details</h4>
  <div class="field"><label for="cf-brand">Brand</label>
    <select id="cf-brand" name="brand_id"><?php foreach ($brandsDb as $b): ?><option value="<?php echo (int)$b['id']; ?>"<?php echo (int)($car['brand_id'] ?? 0) === (int)$b['id'] ? ' selected' : ''; ?>><?php echo e($b['name']); ?></option><?php endforeach; ?></select></div>
  <div class="field"><label for="cf-div">Division <span class="hint">(type M for BMW M cars)</span></label><input id="cf-div" name="division" maxlength="10" value="<?php echo $val('division'); ?>"></div>
  <div class="field"><label for="cf-model">Model</label><input id="cf-model" name="model" required maxlength="60" value="<?php echo $val('model'); ?>" placeholder="e.g. 5 Series"></div>
  <div class="field"><label for="cf-variant">Variant</label><input id="cf-variant" name="variant" maxlength="80" value="<?php echo $val('variant'); ?>" placeholder="e.g. 530i M Sport"></div>
  <div class="field"><label for="cf-lakh">Price (₹ Lakh)</label><input id="cf-lakh" name="lakh" type="number" step="0.01" min="1" required value="<?php echo e($_POST['lakh'] ?? $priceLakh); ?>" placeholder="e.g. 68.5"></div>
  <div class="field"><label for="cf-body">Body type</label>
    <select id="cf-body" name="body_type"><?php foreach (body_types() as $t): ?><option<?php echo ($car['body_type'] ?? 'Sedan') === $t ? ' selected' : ''; ?>><?php echo e($t); ?></option><?php endforeach; ?></select></div>
  <div class="field"><label for="cf-avail">Status</label>
    <select id="cf-avail" name="availability"><?php foreach (avail_choices() as $a): ?><option<?php echo ($car['availability'] ?? 'In Stock') === $a ? ' selected' : ''; ?>><?php echo e($a); ?></option><?php endforeach; ?></select></div>
  <div class="field adm-check"><label><input type="checkbox" name="featured" value="1"<?php echo !empty($car['featured']) ? ' checked' : ''; ?>> Show as a featured car</label></div>

  <h4 class="adm-form__h">Main photo</h4>
  <?php if (!empty($car['image'])): ?><div class="wide"><img class="adm-preview" src="<?php echo e(img_url($car['image'])); ?>" alt="Current main photo"></div><?php endif; ?>
  <div class="field"><label for="cf-file">Upload a photo <span class="hint">(JPG, PNG or WEBP, up to 3 MB)</span></label><input id="cf-file" name="photo_file" type="file" accept="image/jpeg,image/png,image/webp"></div>
  <div class="field"><label for="cf-link">…or paste a photo link</label><input id="cf-link" name="photo_link" maxlength="400" placeholder="https://…"></div>

  <h4 class="adm-form__h">Performance</h4>
  <div class="field"><label for="cf-engine">Engine</label><input id="cf-engine" name="engine" maxlength="80" value="<?php echo $val('engine'); ?>" placeholder="3.0L Twin-Turbo I6"></div>
  <div class="field"><label for="cf-power">Power</label><input id="cf-power" name="power" maxlength="40" value="<?php echo $val('power'); ?>" placeholder="380 hp"></div>
  <div class="field"><label for="cf-torque">Torque</label><input id="cf-torque" name="torque" maxlength="40" value="<?php echo $val('torque'); ?>" placeholder="520 Nm"></div>
  <div class="field"><label for="cf-accel">0–100 km/h</label><input id="cf-accel" name="accel" maxlength="20" value="<?php echo $val('accel'); ?>" placeholder="4.9 s"></div>
  <div class="field"><label for="cf-top">Top speed</label><input id="cf-top" name="top_speed" maxlength="20" value="<?php echo $val('top_speed'); ?>" placeholder="250 km/h"></div>
  <div class="field"><label for="cf-gear">Gearbox</label><input id="cf-gear" name="gearbox" maxlength="60" value="<?php echo $val('gearbox'); ?>" placeholder="8-speed automatic"></div>
  <div class="field"><label for="cf-drive">Drivetrain</label><input id="cf-drive" name="drivetrain" maxlength="20" value="<?php echo $val('drivetrain'); ?>" placeholder="AWD"></div>
  <div class="field"><label for="cf-seats">Seats</label><input id="cf-seats" name="seats" type="number" min="1" max="9" value="<?php echo $val('seats', '5'); ?>"></div>
  <div class="field"><label for="cf-fuel">Fuel</label><input id="cf-fuel" name="fuel" maxlength="30" value="<?php echo $val('fuel'); ?>" placeholder="Petrol"></div>

  <h4 class="adm-form__h">Luxe Match scores <span class="hint">(1 – 10)</span></h4>
  <div class="field"><label for="cf-sp">Performance</label><input id="cf-sp" name="score_p" type="number" min="1" max="10" value="<?php echo $val('score_p', '7'); ?>"></div>
  <div class="field"><label for="cf-sc">Comfort</label><input id="cf-sc" name="score_c" type="number" min="1" max="10" value="<?php echo $val('score_c', '7'); ?>"></div>
  <div class="field"><label for="cf-sl">Luxury</label><input id="cf-sl" name="score_l" type="number" min="1" max="10" value="<?php echo $val('score_l', '7'); ?>"></div>
  <div class="field wide"><label for="cf-tags">Tags <span class="hint">(comma separated, e.g. executive, family, weekend)</span></label><input id="cf-tags" name="tags" maxlength="160" value="<?php echo $val('tags'); ?>"></div>

  <h4 class="adm-form__h">Description</h4>
  <div class="field wide"><label for="cf-blurb">Short description</label><textarea id="cf-blurb" name="blurb"><?php echo $val('blurb'); ?></textarea></div>
  <div class="field wide"><label for="cf-why">Why this car</label><textarea id="cf-why" name="why_text"><?php echo $val('why_text'); ?></textarea></div>

  <div class="wide"><button class="btn" type="submit"><?php echo $isNew ? 'Add this car' : 'Save changes'; ?> <?php echo ico('arrow'); ?></button></div>
</form>

<?php if (!$isNew): ?>
<section class="panel adm-block" id="gallery">
  <h3 class="h3">Gallery <em class="it">photos</em></h3>
  <p class="small mt-s">These appear on the car page. Use “Make main” to change the photo shown on cards.</p>
  <div class="photo-grid">
    <?php foreach ($images as $im): ?>
    <figure class="photo-card">
      <img src="<?php echo e(img_url($im['url'])); ?>" alt="" loading="lazy">
      <figcaption><?php echo e($im['caption'] ?: 'Photo'); ?><?php echo $im['url'] === $car['image'] ? ' · <b>main</b>' : ''; ?></figcaption>
      <div class="photo-card__btns">
        <form method="post" action="<?php echo e($formUrl); ?>"><?php echo csrf_field(); ?><input type="hidden" name="form" value="img_main"><input type="hidden" name="id" value="<?php echo (int)$im['id']; ?>"><button class="tact" type="submit">Make main</button></form>
        <form method="post" action="<?php echo e($formUrl); ?>"><?php echo csrf_field(); ?><input type="hidden" name="form" value="img_delete"><input type="hidden" name="id" value="<?php echo (int)$im['id']; ?>"><button class="tact tact--danger" type="submit">Remove</button></form>
      </div>
    </figure>
    <?php endforeach; ?>
    <?php if (!$images): ?><p class="small">No gallery photos yet.</p><?php endif; ?>
  </div>
  <form method="post" enctype="multipart/form-data" action="<?php echo e($formUrl); ?>" class="adm-inline-form"><?php echo csrf_field(); ?>
    <input type="hidden" name="form" value="img_add">
    <div class="field"><label for="ig-file">Upload photo</label><input id="ig-file" name="img_file" type="file" accept="image/jpeg,image/png,image/webp"></div>
    <div class="field"><label for="ig-link">…or photo link</label><input id="ig-link" name="img_link" placeholder="https://…"></div>
    <div class="field"><label for="ig-cap">Caption</label><input id="ig-cap" name="caption" maxlength="60" placeholder="e.g. Rear three-quarter"></div>
    <div class="field"><label>&nbsp;</label><button class="btn btn--sm" type="submit">Add photo</button></div>
  </form>
</section>

<section class="panel adm-block" id="colours">
  <h3 class="h3">Paint <em class="it">colours</em></h3>
  <p class="small mt-s">Add a photo of the car in that colour, and the Colour Studio will show it when a customer picks the colour.</p>
  <?php foreach ($colours as $co): ?>
  <div class="colour-row">
    <form method="post" enctype="multipart/form-data" action="<?php echo e($formUrl . '#colours'); ?>" class="colour-row__form"><?php echo csrf_field(); ?>
      <input type="hidden" name="form" value="col_save"><input type="hidden" name="id" value="<?php echo (int)$co['id']; ?>">
      <?php if ($co['photo']): ?><img class="colour-row__img" src="<?php echo e(img_url($co['photo'])); ?>" alt="" loading="lazy"><?php else: ?><span class="colour-row__img colour-row__img--none">No photo</span><?php endif; ?>
      <div class="field"><label>Name</label><input name="name" value="<?php echo e($co['name']); ?>" required maxlength="60"></div>
      <div class="field field--color"><label>Colour</label><input name="hex" type="color" value="<?php echo preg_match('/^#[0-9a-fA-F]{6}$/', $co['hex_value']) ? e($co['hex_value']) : '#C2C7D2'; ?>"></div>
      <div class="field"><label>Status</label><select name="status"><?php foreach (['In Stock', 'Limited', 'On Order'] as $s): ?><option<?php echo $co['status'] === $s ? ' selected' : ''; ?>><?php echo e($s); ?></option><?php endforeach; ?></select></div>
      <div class="field"><label>New photo</label><input name="col_file" type="file" accept="image/jpeg,image/png,image/webp"></div>
      <div class="field"><label>…or link</label><input name="col_link" placeholder="https://…" value="<?php echo $co['photo'] && strpos($co['photo'], 'http') === 0 ? e($co['photo']) : ''; ?>"></div>
      <div class="field"><label>&nbsp;</label><button class="tact" type="submit">Save</button></div>
    </form>
    <form method="post" action="<?php echo e($formUrl . '#colours'); ?>" class="colour-row__del"><?php echo csrf_field(); ?><input type="hidden" name="form" value="col_delete"><input type="hidden" name="id" value="<?php echo (int)$co['id']; ?>"><button class="tact tact--danger" type="submit">Remove</button></form>
  </div>
  <?php endforeach; ?>
  <?php if (!$colours): ?><p class="small mt-m">No colours yet.</p><?php endif; ?>

  <form method="post" enctype="multipart/form-data" action="<?php echo e($formUrl . '#colours'); ?>" class="adm-inline-form adm-inline-form--add"><?php echo csrf_field(); ?>
    <input type="hidden" name="form" value="col_add">
    <div class="field"><label>New colour name</label><input name="name" required maxlength="60" placeholder="e.g. Tanzanite Blue"></div>
    <div class="field field--color"><label>Colour</label><input name="hex" type="color" value="#2B45C9"></div>
    <div class="field"><label>Status</label><select name="status"><option>In Stock</option><option>Limited</option><option>On Order</option></select></div>
    <div class="field"><label>Photo</label><input name="col_file" type="file" accept="image/jpeg,image/png,image/webp"></div>
    <div class="field"><label>…or link</label><input name="col_link" placeholder="https://…"></div>
    <div class="field"><label>&nbsp;</label><button class="btn btn--sm" type="submit">Add colour</button></div>
  </form>
</section>
<?php endif; ?>
