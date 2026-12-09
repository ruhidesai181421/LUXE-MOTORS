<?php
/* Admin — Customers: list, search, view everything a customer did,
   add, edit, reset password, block / unblock, delete, and download as CSV. */
$mode = $_GET['mode'] ?? '';
$listUrl = admin_url(['tab' => 'customers']);
$errors = [];

/* ---------- download all customers as a spreadsheet ---------- */
if (isset($_GET['export'])){
    $rows = [];
    foreach (db_all("SELECT * FROM users ORDER BY id") as $u) $rows[] = [$u['id'], $u['name'], $u['email'], $u['contact'], $u['city'], $u['status'], $u['created_at']];
    csv_download('luxe-motors-customers.csv', ['ID', 'Name', 'Email', 'Contact', 'City', 'Status', 'Joined'], $rows);
}

/* ---------- forms ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST'){
    $form = $_POST['form'] ?? '';
    $id = (int)($_POST['id'] ?? 0);

    /* add a new customer or save changes to one */
    if ($form === 'customer_save'){
        $name = trim($_POST['name'] ?? ''); $email = strtolower(trim($_POST['email'] ?? ''));
        $contact = trim($_POST['contact'] ?? ''); $city = trim($_POST['city'] ?? '');
        $status = ($_POST['status'] ?? 'Active') === 'Blocked' ? 'Blocked' : 'Active';
        $pass = (string)($_POST['password'] ?? '');
        if (strlen($name) < 2) $errors[] = 'Please enter the customer name.';
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Please enter a valid email address.';
        elseif (db_value("SELECT COUNT(*) FROM users WHERE email = ? AND id <> ?", 'si', [$email, $id]) > 0) $errors[] = 'This email already belongs to another customer.';
        if ($contact !== '' && !preg_match('/^[0-9+\-\s]{8,16}$/', $contact)) $errors[] = 'Please enter a valid contact number.';
        if (!$id && strlen($pass) < 6) $errors[] = 'A new customer needs a password of at least 6 characters.';
        if ($id && $pass !== '' && strlen($pass) < 6) $errors[] = 'A new password must be at least 6 characters (or leave it empty).';
        if (!$errors){
            if ($id){
                db_exec("UPDATE users SET name = ?, email = ?, contact = ?, city = ?, status = ? WHERE id = ?", 'sssssi', [$name, $email, $contact, $city, $status, $id]);
                if ($pass !== '') db_exec("UPDATE users SET password = ? WHERE id = ?", 'si', [password_hash($pass, PASSWORD_DEFAULT), $id]);
                log_activity('Updated customer ' . $name);
                flash_set('admin', 'Customer updated.');
                go(admin_url(['tab' => 'customers', 'mode' => 'view', 'id' => $id]));
            }
            if (db_exec("INSERT INTO users (name, email, contact, city, password, status) VALUES (?, ?, ?, ?, ?, ?)", 'ssssss', [$name, $email, $contact, $city, password_hash($pass, PASSWORD_DEFAULT), $status])){
                $newId = db_last_id();
                log_activity('Added customer ' . $name);
                flash_set('admin', 'Customer added.');
                go(admin_url(['tab' => 'customers', 'mode' => 'view', 'id' => $newId]));
            }
            $errors[] = 'The customer could not be saved: ' . $DB_ERROR;
        }
        $mode = $id ? 'edit' : 'new';
        $_GET['id'] = $id;
    }

    /* block or unblock */
    if ($form === 'customer_status'){
        $u = user_by_id($id);
        $to = ($_POST['to'] ?? '') === 'Blocked' ? 'Blocked' : 'Active';
        if ($u){
            db_exec("UPDATE users SET status = ? WHERE id = ?", 'si', [$to, $id]);
            log_activity(($to === 'Blocked' ? 'Blocked' : 'Unblocked') . ' customer ' . $u['name']);
            flash_set('admin', $u['name'] . ' is now ' . $to . '.');
        }
        go(strpos($_POST['back'] ?? '', base('admin')) === 0 ? $_POST['back'] : $listUrl);
    }

    /* delete */
    if ($form === 'customer_delete'){
        $u = user_by_id($id);
        if ($u && (int)db_value("SELECT COUNT(*) FROM sales WHERE user_id = ?", 'i', [$id]) > 0){
            flash_set('admin_err', $u['name'] . ' has purchase records, so the account cannot be deleted. Use Block instead — nothing is lost.');
        } elseif ($u){
            db_exec("DELETE FROM users WHERE id = ?", 'i', [$id]);
            log_activity('Deleted customer ' . $u['name']);
            flash_set('admin', 'Customer ' . $u['name'] . ' was deleted.');
        }
        go($listUrl);
    }
}

if (isset($_GET['delete'])){
    $u = user_by_id((int)$_GET['delete']);
    if ($u){ confirm_box('Delete this customer?', 'This removes <b>' . e($u['name']) . '</b> (' . e($u['email']) . ') together with their garage, reviews and notifications. Their test drives and enquiries stay in the records. A customer who has bought a car can only be blocked, not deleted.', 'customer_delete', $u['id'], $listUrl); return; }
}

/* ---------- add / edit form ---------- */
if ($mode === 'new' || $mode === 'edit'){
    $uid = (int)($_GET['id'] ?? 0);
    $u = $mode === 'edit' ? user_by_id($uid) : null;
    if ($mode === 'edit' && !$u){ echo '<div class="empty"><p>Customer not found.</p></div>'; return; }
    if ($errors) $u = ['name' => $_POST['name'] ?? '', 'email' => $_POST['email'] ?? '', 'contact' => $_POST['contact'] ?? '', 'city' => $_POST['city'] ?? '', 'status' => $_POST['status'] ?? 'Active'];
    ?>
    <div class="adm-bar"><h2 class="h3"><?php echo $mode === 'edit' ? 'Edit <em class="it">customer</em>' : 'Add a <em class="it">customer</em>'; ?></h2>
      <a class="link-arrow" href="<?php echo e($mode === 'edit' ? admin_url(['tab' => 'customers', 'mode' => 'view', 'id' => $uid]) : $listUrl); ?>">← Back</a></div>
    <?php if ($errors): ?><div class="form-err"><?php echo implode('<br>', array_map('e', $errors)); ?></div><?php endif; ?>
    <form class="panel adm-form" method="post" action="<?php echo e(admin_url(['tab' => 'customers', 'mode' => $mode, 'id' => $uid])); ?>"><?php echo csrf_field(); ?>
      <input type="hidden" name="form" value="customer_save"><input type="hidden" name="id" value="<?php echo $mode === 'edit' ? $uid : 0; ?>">
      <div class="field"><label for="cu-name">Full name</label><input id="cu-name" name="name" required maxlength="80" value="<?php echo e($u['name'] ?? ''); ?>"></div>
      <div class="field"><label for="cu-email">Email</label><input id="cu-email" name="email" type="email" required maxlength="120" value="<?php echo e($u['email'] ?? ''); ?>"></div>
      <div class="field"><label for="cu-contact">Contact number</label><input id="cu-contact" name="contact" maxlength="20" value="<?php echo e($u['contact'] ?? ''); ?>"></div>
      <div class="field"><label for="cu-city">City</label><input id="cu-city" name="city" maxlength="60" value="<?php echo e($u['city'] ?? ''); ?>"></div>
      <div class="field"><label for="cu-status">Account status</label>
        <select id="cu-status" name="status"><option<?php echo ($u['status'] ?? 'Active') === 'Active' ? ' selected' : ''; ?>>Active</option><option<?php echo ($u['status'] ?? '') === 'Blocked' ? ' selected' : ''; ?>>Blocked</option></select></div>
      <div class="field"><label for="cu-pass"><?php echo $mode === 'edit' ? 'Reset password <span class="hint">(leave empty to keep the current one)</span>' : 'Password'; ?></label><input id="cu-pass" name="password" type="text" minlength="6" maxlength="60" <?php echo $mode === 'new' ? 'required' : ''; ?> autocomplete="off"></div>
      <div class="wide"><button class="btn" type="submit">Save customer <?php echo ico('arrow'); ?></button></div>
    </form>
    <?php
    return;
}

/* ---------- one customer: everything they did ---------- */
if ($mode === 'view'){
    $uid = (int)($_GET['id'] ?? 0);
    $u = user_by_id($uid);
    if (!$u){ echo '<div class="empty"><p>Customer not found.</p></div>'; return; }
    $tds  = db_all("SELECT t.*, c.model, b.name AS brand FROM test_drives t JOIN cars c ON c.id = t.car_id JOIN brands b ON b.id = c.brand_id WHERE t.user_id = ? ORDER BY t.created_at DESC", 'i', [$uid]);
    $enqs = db_all("SELECT * FROM enquiries WHERE user_id = ? ORDER BY created_at DESC", 'i', [$uid]);
    $revs = db_all("SELECT r.*, c.model FROM reviews r JOIN cars c ON c.id = r.car_id WHERE r.user_id = ? ORDER BY r.created_at DESC", 'i', [$uid]);
    $favs = db_all("SELECT c.model, b.name AS brand FROM favourites f JOIN cars c ON c.id = f.car_id JOIN brands b ON b.id = c.brand_id WHERE f.user_id = ?", 'i', [$uid]);
    $buys = db_all("SELECT s.*, c.model, b.name AS brand FROM sales s JOIN cars c ON c.id = s.car_id JOIN brands b ON b.id = c.brand_id WHERE s.user_id = ? ORDER BY s.sold_at DESC", 'i', [$uid]);
    $toStatus = $u['status'] === 'Active' ? 'Blocked' : 'Active';
    ?>
    <div class="adm-bar"><h2 class="h3"><?php echo e($u['name']); ?> <span class="<?php echo e(badge_class($u['status'])); ?>"><?php echo e($u['status']); ?></span></h2><a class="link-arrow" href="<?php echo e($listUrl); ?>">← All customers</a></div>
    <div class="adm-cols">
      <section class="panel">
        <h3 class="h3">Profile</h3>
        <dl class="kv">
          <dt>Email</dt><dd><?php echo e($u['email']); ?></dd>
          <dt>Contact</dt><dd><?php echo e($u['contact'] ?: '—'); ?></dd>
          <dt>City</dt><dd><?php echo e($u['city'] ?: '—'); ?></dd>
          <dt>Joined</dt><dd><?php echo e(fmt_date($u['created_at'])); ?></dd>
        </dl>
        <div class="adm-quick">
          <a class="btn btn--sm" href="<?php echo e(admin_url(['tab' => 'customers', 'mode' => 'edit', 'id' => $uid])); ?>">Edit / reset password</a>
          <form method="post" action="<?php echo e(admin_url(['tab' => 'customers', 'mode' => 'view', 'id' => $uid])); ?>"><?php echo csrf_field(); ?>
            <input type="hidden" name="form" value="customer_status"><input type="hidden" name="id" value="<?php echo $uid; ?>"><input type="hidden" name="to" value="<?php echo e($toStatus); ?>">
            <input type="hidden" name="back" value="<?php echo e(admin_url(['tab' => 'customers', 'mode' => 'view', 'id' => $uid])); ?>">
            <button class="btn btn--o btn--sm" type="submit"><?php echo $toStatus === 'Blocked' ? 'Block this customer' : 'Unblock'; ?></button>
          </form>
          <a class="btn btn--o btn--sm btn--danger-o" href="<?php echo e(admin_url(['tab' => 'customers', 'delete' => $uid])); ?>">Delete</a>
        </div>
      </section>
      <section class="panel">
        <h3 class="h3">Test <em class="it">drives</em> (<?php echo count($tds); ?>)</h3>
        <?php if (!$tds): ?><p class="small mt-s">None yet.</p><?php endif; foreach ($tds as $t): ?>
        <div class="line-item"><div class="tx"><b><?php echo e($t['brand'] . ' ' . $t['model']); ?></b><small><?php echo e($t['ref']); ?> · <?php echo e(fmt_date($t['drive_date'])); ?> · <?php echo e($t['time_slot']); ?></small></div><span class="<?php echo e(badge_class($t['status'])); ?>"><?php echo e($t['status']); ?></span></div>
        <?php endforeach; ?>
      </section>
      <section class="panel">
        <h3 class="h3">Enquiries (<?php echo count($enqs); ?>)</h3>
        <?php if (!$enqs): ?><p class="small mt-s">None yet.</p><?php endif; foreach ($enqs as $en): ?>
        <div class="line-item"><div class="tx"><b class="b-sans"><?php echo e($en['subject']); ?></b><small><?php echo e(short_text($en['message'], 70)); ?></small></div><span class="<?php echo e(badge_class($en['status'])); ?>"><?php echo e($en['status']); ?></span></div>
        <?php endforeach; ?>
      </section>
      <section class="panel">
        <h3 class="h3">Reviews (<?php echo count($revs); ?>)</h3>
        <?php if (!$revs): ?><p class="small mt-s">None yet.</p><?php endif; foreach ($revs as $rv): ?>
        <div class="line-item"><div class="tx"><b><?php echo e($rv['model']); ?> <span class="stars"><?php echo stars($rv['rating']); ?></span></b><small><?php echo e(short_text($rv['comment'], 70)); ?></small></div><span class="<?php echo e(badge_class($rv['status'])); ?>"><?php echo e($rv['status']); ?></span></div>
        <?php endforeach; ?>
      </section>
      <section class="panel">
        <h3 class="h3">Garage (<?php echo count($favs); ?>)</h3>
        <?php if (!$favs): ?><p class="small mt-s">Empty.</p><?php else: ?><div class="chiprow mt-s"><?php foreach ($favs as $f): ?><span class="chip"><?php echo e($f['brand'] . ' ' . $f['model']); ?></span><?php endforeach; ?></div><?php endif; ?>
      </section>
      <section class="panel">
        <h3 class="h3">Purchases (<?php echo count($buys); ?>)</h3>
        <?php if (!$buys): ?><p class="small mt-s">None yet.</p><?php endif; foreach ($buys as $s): ?>
        <div class="line-item"><div class="tx"><b><?php echo e($s['brand'] . ' ' . $s['model']); ?></b><small><?php echo e(fmt_date($s['sold_at'])); ?> · <?php echo e(fmt_price((int)$s['price'])); ?></small></div><span class="<?php echo e(badge_class($s['payment'])); ?>"><?php echo e($s['payment']); ?></span></div>
        <?php endforeach; ?>
      </section>
    </div>
    <?php
    return;
}

/* ---------- the list ---------- */
$q = trim($_GET['q'] ?? '');
$fStatus = $_GET['status'] ?? '';
$where = ['1 = 1']; $types = ''; $params = [];
if ($q !== ''){ $where[] = '(u.name LIKE ? OR u.email LIKE ? OR u.city LIKE ? OR u.contact LIKE ?)'; $types .= 'ssss'; $like = '%' . $q . '%'; array_push($params, $like, $like, $like, $like); }
if (in_array($fStatus, ['Active', 'Blocked'], true)){ $where[] = 'u.status = ?'; $types .= 's'; $params[] = $fStatus; }
$whereSql = implode(' AND ', $where);
$perPage = 10;
$total = (int)db_value("SELECT COUNT(*) FROM users u WHERE $whereSql", $types, $params);
$rows = db_all("SELECT u.*, (SELECT COUNT(*) FROM test_drives t WHERE t.user_id = u.id) AS drives
                FROM users u WHERE $whereSql ORDER BY u.id DESC LIMIT $perPage OFFSET ?", $types . 'i', array_merge($params, [(page_number() - 1) * $perPage]));
$keep = array_filter(['tab' => 'customers', 'q' => $q, 'status' => $fStatus]);
$backUrl = admin_url($keep + ['p' => page_number()]);
?>
<div class="adm-bar">
  <form method="get" action="<?php echo e(admin_url(['tab' => 'customers'])); ?>" class="filters">
    <input type="search" name="q" value="<?php echo e($q); ?>" placeholder="Search name, email, city or phone">
    <select name="status"><option value="">Any status</option><option<?php echo $fStatus === 'Active' ? ' selected' : ''; ?>>Active</option><option<?php echo $fStatus === 'Blocked' ? ' selected' : ''; ?>>Blocked</option></select>
    <button class="btn btn--o btn--sm" type="submit">Filter</button>
  </form>
  <div class="adm-quick">
    <a class="btn btn--o btn--sm" href="<?php echo e(admin_url(['tab' => 'customers', 'export' => 1])); ?>"><?php echo ico('download'); ?> CSV</a>
    <a class="btn btn--sm" href="<?php echo e(admin_url(['tab' => 'customers', 'mode' => 'new'])); ?>">+ Add a customer</a>
  </div>
</div>
<p class="small adm-count-line"><?php echo $total; ?> customer<?php echo $total === 1 ? '' : 's'; ?></p>
<div class="tbl-wrap"><table class="tbl">
  <thead><tr><th>Customer</th><th>Contact</th><th>City</th><th>Joined</th><th>Drives</th><th>Status</th><th class="tr">Actions</th></tr></thead>
  <tbody>
  <?php if (!$rows): ?><tr><td colspan="7" class="center small">No customers found.</td></tr><?php endif; ?>
  <?php foreach ($rows as $u): $to = $u['status'] === 'Active' ? 'Blocked' : 'Active'; ?>
  <tr>
    <td><b><?php echo e($u['name']); ?></b><br><span class="small"><?php echo e($u['email']); ?></span></td>
    <td class="small"><?php echo e($u['contact'] ?: '—'); ?></td>
    <td class="small"><?php echo e($u['city'] ?: '—'); ?></td>
    <td class="small"><?php echo e(fmt_date($u['created_at'])); ?></td>
    <td><?php echo (int)$u['drives']; ?></td>
    <td><span class="<?php echo e(badge_class($u['status'])); ?>"><?php echo e($u['status']); ?></span></td>
    <td class="tr nowrap">
      <a class="tact" href="<?php echo e(admin_url(['tab' => 'customers', 'mode' => 'view', 'id' => $u['id']])); ?>">View</a>
      <a class="tact" href="<?php echo e(admin_url(['tab' => 'customers', 'mode' => 'edit', 'id' => $u['id']])); ?>">Edit</a>
      <form method="post" action="<?php echo e($backUrl); ?>" class="inline-form"><?php echo csrf_field(); ?><input type="hidden" name="form" value="customer_status"><input type="hidden" name="id" value="<?php echo (int)$u['id']; ?>"><input type="hidden" name="to" value="<?php echo e($to); ?>"><input type="hidden" name="back" value="<?php echo e($backUrl); ?>"><button class="tact" type="submit"><?php echo $to === 'Blocked' ? 'Block' : 'Unblock'; ?></button></form>
      <a class="tact tact--danger" href="<?php echo e(admin_url(['tab' => 'customers', 'delete' => $u['id']])); ?>">Delete</a>
    </td>
  </tr>
  <?php endforeach; ?>
  </tbody>
</table></div>
<?php pager($total, $perPage, $keep); ?>
