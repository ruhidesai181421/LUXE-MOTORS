<?php
/* Admin — Cars: list with search and filters, quick status change, delete.
   Adding and editing a car is in panel/car_form.php */
$mode = $_GET['mode'] ?? '';
$brandsDb = db_all("SELECT * FROM brands ORDER BY id");
$listUrl = admin_url(['tab' => 'cars']);

/* ---------- forms posted from the list ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST'){
    $form = $_POST['form'] ?? '';
    $id = (int)($_POST['id'] ?? 0);

    /* change the status of one car (In Stock / Limited / On Order / Sold) */
    if ($form === 'car_avail'){
        $st = $_POST['availability'] ?? '';
        $c = db_row("SELECT c.model, b.name AS brand FROM cars c JOIN brands b ON b.id = c.brand_id WHERE c.id = ?", 'i', [$id]);
        if ($c && in_array($st, avail_choices(), true)){
            db_exec("UPDATE cars SET availability = ? WHERE id = ?", 'si', [$st, $id]);
            log_activity('Set ' . $c['brand'] . ' ' . $c['model'] . ' to ' . $st);
            flash_set('admin', $c['brand'] . ' ' . $c['model'] . ' is now ' . $st . '.');
        }
        go(strpos($_POST['back'] ?? '', base('admin')) === 0 ? $_POST['back'] : $listUrl);
    }

    /* delete a car = hide it from the website. Its photos, sales, test drives and reviews are kept. */
    if ($form === 'car_delete'){
        $c = db_row("SELECT c.*, b.name AS brand FROM cars c JOIN brands b ON b.id = c.brand_id WHERE c.id = ?", 'i', [$id]);
        if ($c){
            if (db_exec("UPDATE cars SET deleted_at = NOW(), featured = 0 WHERE id = ?", 'i', [$id])){
                log_activity('Deleted car ' . $c['brand'] . ' ' . $c['model'] . ' (kept in the records)');
                flash_set('admin', $c['brand'] . ' ' . $c['model'] . ' was removed from the website. Its sales, test drives and reviews are kept, and you can restore it from the Deleted cars list.');
            } else {
                flash_set('admin_err', 'The car could not be deleted: ' . $DB_ERROR);
            }
        }
        go($listUrl);
    }

    /* bring a deleted car back */
    if ($form === 'car_restore'){
        $c = db_row("SELECT c.model, b.name AS brand FROM cars c JOIN brands b ON b.id = c.brand_id WHERE c.id = ?", 'i', [$id]);
        if ($c && db_exec("UPDATE cars SET deleted_at = NULL WHERE id = ?", 'i', [$id])){
            log_activity('Restored car ' . $c['brand'] . ' ' . $c['model']);
            flash_set('admin', $c['brand'] . ' ' . $c['model'] . ' is back on the website.');
        }
        go($listUrl);
    }
}

/* ---------- add / edit page ---------- */
if ($mode === 'new' || $mode === 'edit'){
    include __DIR__ . '/car_form.php';
    return;
}

/* ---------- confirm delete ---------- */
if (isset($_GET['delete'])){
    $c = db_row("SELECT c.model, b.name AS brand FROM cars c JOIN brands b ON b.id = c.brand_id WHERE c.id = ?", 'i', [(int)$_GET['delete']]);
    if ($c){
        confirm_box('Delete this car?', '<b>' . e($c['brand'] . ' ' . $c['model']) . '</b> will be removed from the website. Its sales records, test drives and reviews are <b>kept</b> for your accounts, and you can restore the car later from the Deleted cars list.',
                    'car_delete', (int)$_GET['delete'], $listUrl);
        return;
    }
}

/* ---------- the list: search + filters + page numbers ---------- */
$q       = trim($_GET['q'] ?? '');
$fBrand  = (int)($_GET['brand'] ?? 0);
$fAvail  = $_GET['avail'] ?? '';
$sort    = $_GET['sort'] ?? 'new';
$orders  = ['new' => 'c.id DESC', 'price_low' => 'c.price ASC', 'price_high' => 'c.price DESC', 'name' => 'b.name, c.model'];
if (!isset($orders[$sort])) $sort = 'new';

$showDeleted = ($_GET['show'] ?? '') === 'deleted';
$where = [$showDeleted ? 'c.deleted_at IS NOT NULL' : 'c.deleted_at IS NULL']; $types = ''; $params = [];
if ($q !== ''){ $where[] = '(c.model LIKE ? OR c.variant LIKE ? OR b.name LIKE ?)'; $types .= 'sss'; $like = '%' . $q . '%'; array_push($params, $like, $like, $like); }
if ($fBrand){ $where[] = 'c.brand_id = ?'; $types .= 'i'; $params[] = $fBrand; }
if (in_array($fAvail, avail_choices(), true)){ $where[] = 'c.availability = ?'; $types .= 's'; $params[] = $fAvail; }
$whereSql = implode(' AND ', $where);

$perPage = 10;
$total = (int)db_value("SELECT COUNT(*) FROM cars c JOIN brands b ON b.id = c.brand_id WHERE $whereSql", $types, $params);
$offset = (page_number() - 1) * $perPage;
$rows = db_all("SELECT c.*, b.name AS brand_name FROM cars c JOIN brands b ON b.id = c.brand_id WHERE $whereSql ORDER BY {$orders[$sort]} LIMIT $perPage OFFSET ?",
               $types . 'i', array_merge($params, [$offset]));
$keep = ['tab' => 'cars', 'q' => $q, 'brand' => $fBrand, 'avail' => $fAvail, 'sort' => $sort, 'show' => $showDeleted ? 'deleted' : ''];
$backUrl = admin_url(array_filter($keep, function($v){ return $v !== '' && $v !== 0; }) + ['p' => page_number()]);
?>
<div class="adm-bar">
  <form method="get" action="<?php echo e(admin_url(['tab' => 'cars'])); ?>" class="filters">
    <input type="search" name="q" value="<?php echo e($q); ?>" placeholder="Search model, variant or brand">
    <select name="brand"><option value="0">All brands</option>
      <?php foreach ($brandsDb as $b): ?><option value="<?php echo (int)$b['id']; ?>"<?php echo $fBrand === (int)$b['id'] ? ' selected' : ''; ?>><?php echo e($b['name']); ?></option><?php endforeach; ?>
    </select>
    <select name="avail"><option value="">Any status</option>
      <?php foreach (avail_choices() as $a): ?><option<?php echo $fAvail === $a ? ' selected' : ''; ?>><?php echo e($a); ?></option><?php endforeach; ?>
    </select>
    <select name="sort">
      <option value="new"<?php echo $sort === 'new' ? ' selected' : ''; ?>>Newest first</option>
      <option value="name"<?php echo $sort === 'name' ? ' selected' : ''; ?>>Brand A–Z</option>
      <option value="price_low"<?php echo $sort === 'price_low' ? ' selected' : ''; ?>>Price: low to high</option>
      <option value="price_high"<?php echo $sort === 'price_high' ? ' selected' : ''; ?>>Price: high to low</option>
    </select>
    <select name="show"><option value="">Active cars</option><option value="deleted"<?php echo $showDeleted ? ' selected' : ''; ?>>Deleted cars</option></select>
    <button class="btn btn--o btn--sm" type="submit">Filter</button>
  </form>
  <a class="btn btn--sm" href="<?php echo e(admin_url(['tab' => 'cars', 'mode' => 'new'])); ?>">+ Add a car</a>
</div>

<p class="small adm-count-line"><?php echo $total; ?> car<?php echo $total === 1 ? '' : 's'; ?> found</p>

<div class="tbl-wrap">
<table class="tbl">
  <thead><tr><th>Photo</th><th>Car</th><th>Price</th><th>Body</th><th>Status</th><th>Rating</th><th class="tr">Actions</th></tr></thead>
  <tbody>
  <?php if (!$rows): ?><tr><td colspan="7" class="center small">No cars match your search.</td></tr><?php endif; ?>
  <?php foreach ($rows as $c): $label = ($c['division'] === 'M' ? 'BMW ' : $c['brand_name'] . ' ') . $c['model']; ?>
    <tr>
      <td><span class="thumb"><img class="tthumb" src="<?php echo e(img_url($c['image'])); ?>" alt="" loading="lazy"></span></td>
      <td><b><?php echo e($label); ?></b><?php echo $c['featured'] ? ' <span class="badge badge--b">Featured</span>' : ''; ?><br><span class="small"><?php echo e($c['variant']); ?></span></td>
      <td><?php echo e(fmt_price((int)$c['price'])); ?></td>
      <td><?php echo e($c['body_type']); ?></td>
      <td>
        <form method="post" action="<?php echo e($backUrl); ?>" class="mini-form"><?php echo csrf_field(); ?>
          <input type="hidden" name="form" value="car_avail"><input type="hidden" name="id" value="<?php echo (int)$c['id']; ?>"><input type="hidden" name="back" value="<?php echo e($backUrl); ?>">
          <select name="availability"><?php foreach (avail_choices() as $a): ?><option<?php echo $c['availability'] === $a ? ' selected' : ''; ?>><?php echo e($a); ?></option><?php endforeach; ?></select>
          <button class="tact" type="submit">Set</button>
        </form>
      </td>
      <td><?php $rc = car_by_row($c['id']); echo $rc && $rc['rcount'] ? '<span class="stars">★</span> ' . e(number_format($rc['rating'], 1)) . ' <span class="small">(' . (int)$rc['rcount'] . ')</span>' : '<span class="small">—</span>'; ?></td>
      <td class="tr nowrap">
        <?php if ($showDeleted): ?>
        <form method="post" action="<?php echo e($backUrl); ?>" class="inline-form"><?php echo csrf_field(); ?><input type="hidden" name="form" value="car_restore"><input type="hidden" name="id" value="<?php echo (int)$c['id']; ?>"><button class="tact" type="submit">Restore</button></form>
        <?php else: ?>
        <a class="tact" href="<?php echo e(app_url(['page' => 'car', 'id' => $c['slug']])); ?>" target="_blank" rel="noopener">View</a>
        <a class="tact" href="<?php echo e(admin_url(['tab' => 'cars', 'mode' => 'edit', 'id' => $c['id']])); ?>">Edit</a>
        <a class="tact tact--danger" href="<?php echo e(admin_url(['tab' => 'cars', 'delete' => $c['id']])); ?>">Delete</a>
        <?php endif; ?>
      </td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table>
</div>
<?php pager($total, $perPage, array_filter($keep, function($v){ return $v !== '' && $v !== 0; })); ?>
