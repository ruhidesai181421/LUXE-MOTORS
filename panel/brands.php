<?php
/* Admin — Brands: add, edit and delete the marques (a brand can only be deleted when it has no cars). */
$mode = $_GET['mode'] ?? '';
$listUrl = admin_url(['tab' => 'brands']);
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST'){
    $form = $_POST['form'] ?? '';
    $id = (int)($_POST['id'] ?? 0);

    if ($form === 'brand_save'){
        $name = trim($_POST['name'] ?? ''); $blurb = trim($_POST['blurb'] ?? ''); $zone = make_slug($_POST['zone'] ?? $name);
        $old = $id ? db_row("SELECT * FROM brands WHERE id = ?", 'i', [$id]) : null;
        if ($name === '') $errors[] = 'Please enter the brand name.';
        elseif (db_value("SELECT COUNT(*) FROM brands WHERE name = ? AND id <> ?", 'si', [$name, $id]) > 0) $errors[] = 'A brand with this name already exists.';
        $p = photo_from_form('photo_file', 'photo_link', $old['image'] ?? '', 'brand');
        if (isset($p['error'])) $errors[] = $p['error'];
        if (!$errors){
            if ($old){
                $ok = db_exec("UPDATE brands SET name = ?, blurb = ?, image = ?, zone = ? WHERE id = ?", 'ssssi', [$name, $blurb, $p['path'] ?: null, $zone, $id]);
            } else {
                $ok = db_exec("INSERT INTO brands (name, blurb, image, zone) VALUES (?, ?, ?, ?)", 'ssss', [$name, $blurb, $p['path'] ?: null, $zone]);
            }
            if ($ok && $old && !empty($old['image']) && $old['image'] !== $p['path']) delete_upload($old['image']);
            if ($ok){ log_activity(($old ? 'Updated' : 'Added') . ' brand ' . $name); flash_set('admin', 'Brand saved.'); go($listUrl); }
            $errors[] = 'The brand could not be saved: ' . $DB_ERROR;
        }
        $mode = $old ? 'edit' : 'new';
        $_GET['id'] = $id;
    }

    if ($form === 'brand_delete'){
        $b = db_row("SELECT * FROM brands WHERE id = ?", 'i', [$id]);
        if ($b && db_value("SELECT COUNT(*) FROM cars WHERE brand_id = ?", 'i', [$id]) > 0){      /* counts deleted cars too */
            flash_set('admin_err', 'This brand still has cars. Delete or move its cars first.');
        } elseif ($b){
            db_exec("DELETE FROM brands WHERE id = ?", 'i', [$id]);
            delete_upload($b['image']);
            log_activity('Deleted brand ' . $b['name']);
            flash_set('admin', 'Brand deleted.');
        }
        go($listUrl);
    }
}

if (isset($_GET['delete'])){
    $b = db_row("SELECT * FROM brands WHERE id = ?", 'i', [(int)$_GET['delete']]);
    if ($b){ confirm_box('Delete this brand?', 'This will remove <b>' . e($b['name']) . '</b> from the website.', 'brand_delete', $b['id'], $listUrl); return; }
}

if ($mode === 'new' || $mode === 'edit'){
    $bid = (int)($_GET['id'] ?? 0);
    $b = $mode === 'edit' ? db_row("SELECT * FROM brands WHERE id = ?", 'i', [$bid]) : null;
    if ($mode === 'edit' && !$b){ echo '<div class="empty"><p>Brand not found.</p></div>'; return; }
    if ($errors && $_POST) $b = ['name' => $_POST['name'] ?? '', 'blurb' => $_POST['blurb'] ?? '', 'zone' => $_POST['zone'] ?? '', 'image' => $b['image'] ?? ''];
    ?>
    <div class="adm-bar"><h2 class="h3"><?php echo $b && $mode === 'edit' ? 'Edit <em class="it">' . e($b['name']) . '</em>' : 'Add a <em class="it">brand</em>'; ?></h2><a class="link-arrow" href="<?php echo e($listUrl); ?>">← Back</a></div>
    <?php if ($errors): ?><div class="form-err"><?php echo implode('<br>', array_map('e', $errors)); ?></div><?php endif; ?>
    <form class="panel adm-form" method="post" enctype="multipart/form-data" action="<?php echo e(admin_url(['tab' => 'brands', 'mode' => $mode, 'id' => $bid])); ?>"><?php echo csrf_field(); ?>
      <input type="hidden" name="form" value="brand_save"><input type="hidden" name="id" value="<?php echo $mode === 'edit' ? $bid : 0; ?>">
      <div class="field"><label for="br-name">Brand name</label><input id="br-name" name="name" required maxlength="60" value="<?php echo e($b['name'] ?? ''); ?>"></div>
      <div class="field"><label for="br-zone">Showroom zone <span class="hint">(a short word, e.g. bmw)</span></label><input id="br-zone" name="zone" maxlength="30" value="<?php echo e($b['zone'] ?? ''); ?>"></div>
      <div class="field wide"><label for="br-blurb">Description</label><textarea id="br-blurb" name="blurb"><?php echo e($b['blurb'] ?? ''); ?></textarea></div>
      <?php if (!empty($b['image'])): ?><div class="wide"><img class="adm-preview" src="<?php echo e(img_url($b['image'])); ?>" alt="Current brand photo"></div><?php endif; ?>
      <div class="field"><label for="br-file">Upload a photo</label><input id="br-file" name="photo_file" type="file" accept="image/jpeg,image/png,image/webp"></div>
      <div class="field"><label for="br-link">…or photo link</label><input id="br-link" name="photo_link" placeholder="https://…"></div>
      <div class="wide"><button class="btn" type="submit">Save brand <?php echo ico('arrow'); ?></button></div>
    </form>
    <?php
    return;
}

$brands = db_all("SELECT b.*, (SELECT COUNT(*) FROM cars c WHERE c.brand_id = b.id AND c.deleted_at IS NULL) AS cars FROM brands b ORDER BY b.id");
?>
<div class="adm-bar"><p class="small"><?php echo count($brands); ?> brands</p><a class="btn btn--sm" href="<?php echo e(admin_url(['tab' => 'brands', 'mode' => 'new'])); ?>">+ Add a brand</a></div>
<div class="tbl-wrap"><table class="tbl">
  <thead><tr><th>Photo</th><th>Brand</th><th>Description</th><th>Cars</th><th class="tr">Actions</th></tr></thead>
  <tbody>
  <?php foreach ($brands as $b): ?>
  <tr>
    <td><span class="thumb"><img class="tthumb" src="<?php echo e(img_url($b['image'])); ?>" alt="" loading="lazy"></span></td>
    <td><b><?php echo e($b['name']); ?></b><br><span class="small">zone: <?php echo e($b['zone']); ?></span></td>
    <td class="small adm-msg"><?php echo e(short_text($b['blurb'], 110)); ?></td>
    <td><?php echo (int)$b['cars']; ?></td>
    <td class="tr nowrap">
      <a class="tact" href="<?php echo e(admin_url(['tab' => 'brands', 'mode' => 'edit', 'id' => $b['id']])); ?>">Edit</a>
      <a class="tact tact--danger" href="<?php echo e(admin_url(['tab' => 'brands', 'delete' => $b['id']])); ?>">Delete</a>
    </td>
  </tr>
  <?php endforeach; ?>
  </tbody>
</table></div>
