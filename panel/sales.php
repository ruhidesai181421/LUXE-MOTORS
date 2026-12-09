<?php
/* Admin — Sales: record, edit and delete sales. Recording a sale marks the car as Sold. */
$mode = $_GET['mode'] ?? '';
$listUrl = admin_url(['tab' => 'sales']);
$errors = [];
$payments = ['Pending', 'Partial', 'Paid'];

/* download as a spreadsheet */
if (isset($_GET['export'])){
    $rows = [];
    foreach (db_all("SELECT s.*, c.model, b.name AS brand FROM sales s JOIN cars c ON c.id = s.car_id JOIN brands b ON b.id = c.brand_id ORDER BY s.sold_at DESC") as $s)
        $rows[] = [$s['id'], $s['sold_at'], $s['brand'] . ' ' . $s['model'], $s['customer_name'], $s['customer_email'], $s['price'], $s['payment'], $s['recorded_by']];
    csv_download('luxe-motors-sales.csv', ['ID', 'Date', 'Car', 'Customer', 'Email', 'Price (INR)', 'Payment', 'Recorded by'], $rows);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST'){
    $form = $_POST['form'] ?? '';
    $id = (int)($_POST['id'] ?? 0);

    if ($form === 'sale_save'){
        $carRow = (int)($_POST['car_id'] ?? 0); $userId = (int)($_POST['user_id'] ?? 0);
        $u = $userId ? user_by_id($userId) : null;
        $name = $u ? $u['name'] : trim($_POST['customer_name'] ?? '');
        $email = $u ? $u['email'] : trim($_POST['customer_email'] ?? '');
        $lakh = (float)($_POST['lakh'] ?? 0); $pay = $_POST['payment'] ?? 'Pending'; $date = trim($_POST['sold_at'] ?? '');
        $c = car_by_row($carRow);
        $currentCar = $id ? (int)db_value("SELECT car_id FROM sales WHERE id = ?", 'i', [$id]) : 0;
        if (!car_usable($carRow, $currentCar)) $errors[] = 'Please choose a car from the current collection.';
        if (strlen($name) < 2) $errors[] = 'Please choose a customer or type the buyer name.';
        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Please enter a valid email address.';
        if ($lakh <= 0) $errors[] = 'Please enter the sale price in ₹ Lakh.';
        if (!in_array($pay, $payments, true)) $errors[] = 'Please choose a payment status.';
        if (!$date || !strtotime($date)) $errors[] = 'Please choose the sale date.';
        if (!$errors){
            $price = (int)round($lakh * 100000);
            $admin = current_admin();
            if ($id){
                $ok = db_exec("UPDATE sales SET car_id = ?, user_id = ?, customer_name = ?, customer_email = ?, price = ?, payment = ?, sold_at = ? WHERE id = ?",
                              'iississi', [$carRow, $userId ?: null, $name, $email !== '' ? $email : null, $price, $pay, $date, $id]);
            } else {
                $ok = db_exec("INSERT INTO sales (car_id, user_id, customer_name, customer_email, price, payment, sold_at, recorded_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?)",
                              'iississs', [$carRow, $userId ?: null, $name, $email !== '' ? $email : null, $price, $pay, $date, $admin['name']]);
            }
            if ($ok){
                if (isset($_POST['mark_sold'])) db_exec("UPDATE cars SET availability = 'Sold' WHERE id = ?", 'i', [$carRow]);
                log_activity(($id ? 'Edited' : 'Recorded') . ' sale: ' . car_name($c) . ' to ' . $name);
                flash_set('admin', 'Sale saved.');
                go($listUrl);
            }
            $errors[] = 'The sale could not be saved: ' . $DB_ERROR;
        }
        $mode = $id ? 'edit' : 'new';
        $_GET['id'] = $id;
    }

    /* change only the payment status (Pending / Partial / Paid) from the list */
    if ($form === 'sale_payment'){
        $s = db_row("SELECT s.*, c.model FROM sales s JOIN cars c ON c.id = s.car_id WHERE s.id = ?", 'i', [$id]);
        $pay = $_POST['payment'] ?? '';
        if ($s && in_array($pay, $payments, true)){
            db_exec("UPDATE sales SET payment = ? WHERE id = ?", 'si', [$pay, $id]);
            log_activity('Payment for ' . $s['model'] . ' sold to ' . $s['customer_name'] . ' set to ' . $pay);
            flash_set('admin', 'Payment status updated to ' . $pay . '.');
        }
        go(strpos($_POST['back'] ?? '', base('admin')) === 0 ? $_POST['back'] : $listUrl);
    }

    if ($form === 'sale_delete'){
        $s = db_row("SELECT * FROM sales WHERE id = ?", 'i', [$id]);
        if ($s){
            db_exec("DELETE FROM sales WHERE id = ?", 'i', [$id]);
            /* if the car has no other sale, put it back on the showroom floor */
            if ((int)db_value("SELECT COUNT(*) FROM sales WHERE car_id = ?", 'i', [$s['car_id']]) === 0){
                db_exec("UPDATE cars SET availability = 'In Stock' WHERE id = ? AND availability = 'Sold'", 'i', [$s['car_id']]);
            }
            log_activity('Deleted a sale record of ' . $s['customer_name']);
            flash_set('admin', 'Sale deleted.');
        }
        go($listUrl);
    }
}

if (isset($_GET['delete'])){
    $s = db_row("SELECT * FROM sales WHERE id = ?", 'i', [(int)$_GET['delete']]);
    if ($s){ confirm_box('Delete this sale?', 'The sale to <b>' . e($s['customer_name']) . '</b> (' . e(fmt_price((int)$s['price'])) . ') will be removed. If the car has no other sale it goes back to In Stock.', 'sale_delete', $s['id'], $listUrl); return; }
}

if ($mode === 'new' || $mode === 'edit'){
    $sid = (int)($_GET['id'] ?? 0);
    $s = $mode === 'edit' ? db_row("SELECT * FROM sales WHERE id = ?", 'i', [$sid]) : null;
    if ($mode === 'edit' && !$s){ echo '<div class="empty"><p>Sale not found.</p></div>'; return; }
    if ($errors) $s = ['car_id' => $_POST['car_id'] ?? 0, 'user_id' => $_POST['user_id'] ?? 0, 'customer_name' => $_POST['customer_name'] ?? '', 'customer_email' => $_POST['customer_email'] ?? '', 'price' => (int)round(((float)($_POST['lakh'] ?? 0)) * 100000), 'payment' => $_POST['payment'] ?? 'Pending', 'sold_at' => $_POST['sold_at'] ?? ''];
    $users = db_all("SELECT id, name, email FROM users ORDER BY name");
    $allCars = db_all("SELECT c.id, c.model, c.variant, c.price, c.availability, b.name AS brand FROM cars c JOIN brands b ON b.id = c.brand_id WHERE c.deleted_at IS NULL OR c.id = ? ORDER BY b.id, c.model", 'i', [(int)($s['car_id'] ?? 0)]);
    $lakh = $s ? rtrim(rtrim(number_format($s['price'] / 100000, 2, '.', ''), '0'), '.') : '';
    ?>
    <div class="adm-bar"><h2 class="h3"><?php echo $mode === 'edit' ? 'Edit <em class="it">sale</em>' : 'Record a <em class="it">sale</em>'; ?></h2><a class="link-arrow" href="<?php echo e($listUrl); ?>">← Back</a></div>
    <?php if ($errors): ?><div class="form-err"><?php echo implode('<br>', array_map('e', $errors)); ?></div><?php endif; ?>
    <form class="panel adm-form" method="post" action="<?php echo e(admin_url(['tab' => 'sales', 'mode' => $mode, 'id' => $sid])); ?>"><?php echo csrf_field(); ?>
      <input type="hidden" name="form" value="sale_save"><input type="hidden" name="id" value="<?php echo $mode === 'edit' ? $sid : 0; ?>">
      <div class="field wide"><label for="sl-car">Car</label>
        <select id="sl-car" name="car_id"><?php foreach ($allCars as $c): ?><option value="<?php echo (int)$c['id']; ?>"<?php echo (int)($s['car_id'] ?? 0) === (int)$c['id'] ? ' selected' : ''; ?>><?php echo e($c['brand'] . ' ' . $c['model'] . ' ' . $c['variant'] . ' — ' . fmt_price((int)$c['price']) . ' (' . $c['availability'] . ')'); ?></option><?php endforeach; ?></select></div>
      <div class="field wide"><label for="sl-user">Customer</label>
        <select id="sl-user" name="user_id"><option value="0">— Buyer without an account (type the details below) —</option>
          <?php foreach ($users as $u): ?><option value="<?php echo (int)$u['id']; ?>"<?php echo (int)($s['user_id'] ?? 0) === (int)$u['id'] ? ' selected' : ''; ?>><?php echo e($u['name'] . ' — ' . $u['email']); ?></option><?php endforeach; ?></select></div>
      <div class="field"><label for="sl-name">Buyer name</label><input id="sl-name" name="customer_name" maxlength="80" value="<?php echo e($s['customer_name'] ?? ''); ?>"></div>
      <div class="field"><label for="sl-email">Buyer email</label><input id="sl-email" name="customer_email" type="email" maxlength="120" value="<?php echo e($s['customer_email'] ?? ''); ?>"></div>
      <div class="field"><label for="sl-lakh">Sale price (₹ Lakh)</label><input id="sl-lakh" name="lakh" type="number" step="0.01" min="1" required value="<?php echo e($lakh); ?>"></div>
      <div class="field"><label for="sl-pay">Payment</label><select id="sl-pay" name="payment"><?php foreach ($payments as $p): ?><option<?php echo ($s['payment'] ?? 'Pending') === $p ? ' selected' : ''; ?>><?php echo e($p); ?></option><?php endforeach; ?></select></div>
      <div class="field"><label for="sl-date">Sale date</label><input id="sl-date" name="sold_at" type="date" required value="<?php echo e($s['sold_at'] ?? date('Y-m-d')); ?>"></div>
      <div class="field adm-check"><label><input type="checkbox" name="mark_sold" value="1" checked> Mark this car as Sold</label></div>
      <div class="wide"><button class="btn" type="submit">Save sale <?php echo ico('arrow'); ?></button></div>
    </form>
    <?php
    return;
}

$total = (int)db_value("SELECT COUNT(*) FROM sales");
$revenue = (int)db_value("SELECT COALESCE(SUM(price), 0) FROM sales");
$paid = (int)db_value("SELECT COALESCE(SUM(price), 0) FROM sales WHERE payment = 'Paid'");
$perPage = 10;
$backUrl = admin_url(['tab' => 'sales', 'p' => page_number()]);
$rows = db_all("SELECT s.*, c.model, c.variant, b.name AS brand FROM sales s JOIN cars c ON c.id = s.car_id JOIN brands b ON b.id = c.brand_id ORDER BY s.sold_at DESC, s.id DESC LIMIT $perPage OFFSET ?", 'i', [(page_number() - 1) * $perPage]);
?>
<div class="dash-grid dash-grid--adm">
  <div class="dash-card"><b class="big"><?php echo $total; ?></b><span>Sales recorded</span></div>
  <div class="dash-card"><b class="big big--money"><?php echo e(fmt_price($revenue)); ?></b><span>Total sales value</span></div>
  <div class="dash-card"><b class="big big--money"><?php echo e(fmt_price($paid)); ?></b><span>Fully paid</span></div>
</div>
<div class="adm-bar">
  <p class="small"><?php echo $total; ?> sale<?php echo $total === 1 ? '' : 's'; ?></p>
  <div class="adm-quick">
    <a class="btn btn--o btn--sm" href="<?php echo e(admin_url(['tab' => 'sales', 'export' => 1])); ?>"><?php echo ico('download'); ?> CSV</a>
    <a class="btn btn--sm" href="<?php echo e(admin_url(['tab' => 'sales', 'mode' => 'new'])); ?>">+ Record a sale</a>
  </div>
</div>
<div class="tbl-wrap"><table class="tbl">
  <thead><tr><th>Date</th><th>Car</th><th>Buyer</th><th>Price</th><th>Payment</th><th>By</th><th class="tr">Actions</th></tr></thead>
  <tbody>
  <?php if (!$rows): ?><tr><td colspan="7" class="center small">No sales recorded yet.</td></tr><?php endif; ?>
  <?php foreach ($rows as $s): ?>
  <tr>
    <td><?php echo e(fmt_date($s['sold_at'])); ?></td>
    <td><b><?php echo e($s['brand'] . ' ' . $s['model']); ?></b><br><span class="small"><?php echo e($s['variant']); ?></span></td>
    <td><?php echo e($s['customer_name']); ?><br><span class="small"><?php echo e($s['customer_email'] ?: '—'); ?></span></td>
    <td><?php echo e(fmt_price((int)$s['price'])); ?></td>
    <td>
      <form method="post" action="<?php echo e($backUrl); ?>" class="mini-form"><?php echo csrf_field(); ?>
        <input type="hidden" name="form" value="sale_payment"><input type="hidden" name="id" value="<?php echo (int)$s['id']; ?>"><input type="hidden" name="back" value="<?php echo e($backUrl); ?>">
        <select name="payment"><?php foreach ($payments as $p): ?><option<?php echo $s['payment'] === $p ? ' selected' : ''; ?>><?php echo e($p); ?></option><?php endforeach; ?></select>
        <button class="tact" type="submit">Set</button>
      </form>
    </td>
    <td class="small"><?php echo e($s['recorded_by']); ?></td>
    <td class="tr nowrap">
      <a class="tact" href="<?php echo e(admin_url(['tab' => 'sales', 'mode' => 'edit', 'id' => $s['id']])); ?>">Edit</a>
      <a class="tact tact--danger" href="<?php echo e(admin_url(['tab' => 'sales', 'delete' => $s['id']])); ?>">Delete</a>
    </td>
  </tr>
  <?php endforeach; ?>
  </tbody>
</table></div>
<?php pager($total, $perPage, ['tab' => 'sales']); ?>
