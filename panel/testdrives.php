<?php
/* Admin — Test drives: approve / reject / complete / cancel (the customer is told on their
   dashboard), add a booking for a walk-in guest, edit, delete, and a month calendar. */
$mode = $_GET['mode'] ?? '';
$listUrl = admin_url(['tab' => 'testdrives']);
$errors = [];
$SLOTS = drive_slots();

/* The message the customer receives when the status changes */
function td_message($t, $to, $note, $carLabel){
    $tail = $note !== '' ? ' Note from the showroom: ' . $note : '';
    switch ($to){
        case 'Approved':  return 'Good news! Your test drive ' . $t['ref'] . ' for the ' . $carLabel . ' on ' . fmt_date($t['drive_date']) . ' (' . $t['time_slot'] . ') is Approved. Please bring your driving licence.' . $tail;
        case 'Rejected':  return 'Sorry, your test drive ' . $t['ref'] . ' for the ' . $carLabel . ' could not be arranged for that time.' . $tail;
        case 'Completed': return 'Thank you for visiting! Your test drive ' . $t['ref'] . ' for the ' . $carLabel . ' is marked Completed.' . $tail;
        case 'Cancelled': return 'Your test drive ' . $t['ref'] . ' for the ' . $carLabel . ' was cancelled by the showroom.' . $tail;
    }
    return '';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST'){
    $form = $_POST['form'] ?? '';
    $id = (int)($_POST['id'] ?? 0);

    /* change the status (and tell the customer) */
    if ($form === 'td_status'){
        $t = db_row("SELECT t.*, c.model, b.name AS brand FROM test_drives t JOIN cars c ON c.id = t.car_id JOIN brands b ON b.id = c.brand_id WHERE t.id = ?", 'i', [$id]);
        $to = $_POST['to'] ?? ''; $note = trim($_POST['note'] ?? '');
        if ($t && in_array($to, td_statuses(), true)){
            $clash = $to === 'Approved' && (int)db_value("SELECT COUNT(*) FROM test_drives WHERE car_id = ? AND drive_date = ? AND time_slot = ? AND status = 'Approved' AND id <> ?", 'issi', [$t['car_id'], $t['drive_date'], $t['time_slot'], $id]) > 0;
            if ($clash){
                flash_set('admin_err', 'Another approved test drive already uses this car at that date and time. Edit the booking to choose another slot.');
            } else {
                db_exec("UPDATE test_drives SET status = ?, admin_note = ? WHERE id = ?", 'ssi', [$to, $note !== '' ? $note : $t['admin_note'], $id]);
                $label = $t['brand'] . ' ' . $t['model'];
                if ($to !== $t['status'] && td_message($t, $to, $note, $label) !== '') notify($t['user_id'], td_message($t, $to, $note, $label));
                log_activity($to . ' test drive ' . $t['ref']);
                flash_set('admin', 'Test drive ' . $t['ref'] . ' is now ' . $to . '.' . ($t['user_id'] ? ' The customer has been notified.' : ''));
            }
        }
        go(strpos($_POST['back'] ?? '', base('admin')) === 0 ? $_POST['back'] : $listUrl);
    }

    /* add or edit a booking */
    if ($form === 'td_save'){
        $userId = (int)($_POST['user_id'] ?? 0);
        $u = $userId ? user_by_id($userId) : null;
        $name = $u ? $u['name'] : trim($_POST['name'] ?? '');
        $email = $u ? $u['email'] : trim($_POST['email'] ?? '');
        $contact = $u ? ($u['contact'] ?: trim($_POST['contact'] ?? '')) : trim($_POST['contact'] ?? '');
        $carRow = (int)($_POST['car_id'] ?? 0);
        $date = trim($_POST['drive_date'] ?? ''); $slot = trim($_POST['time_slot'] ?? '');
        $status = $_POST['status'] ?? 'Approved'; $note = trim($_POST['admin_note'] ?? ''); $msg = trim($_POST['message'] ?? '');
        if (strlen($name) < 2) $errors[] = 'Please choose a customer or type the guest name.';
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Please enter a valid email address.';
        if ($contact === '' || !preg_match('/^[0-9+\-\s]{8,16}$/', $contact)) $errors[] = 'Please enter a valid contact number.';
        $currentCar = $id ? (int)db_value("SELECT car_id FROM test_drives WHERE id = ?", 'i', [$id]) : 0;
        if (!car_usable($carRow, $currentCar)) $errors[] = 'Please choose a car from the current collection.';
        if (!$date || !strtotime($date)) $errors[] = 'Please choose a date.';
        if (!in_array($slot, $SLOTS, true)) $errors[] = 'Please choose a time slot.';
        if (!in_array($status, td_statuses(), true)) $errors[] = 'Please choose a status.';
        if (!$errors && in_array($status, ['Pending', 'Approved'], true) && slot_taken($carRow, $date, $slot, $id)) $errors[] = 'That car is already booked at that date and time. Please choose another slot.';
        if (!$errors){
            if ($id){
                $ok = db_exec("UPDATE test_drives SET user_id = ?, name = ?, email = ?, contact = ?, car_id = ?, drive_date = ?, time_slot = ?, status = ?, admin_note = ?, message = ? WHERE id = ?",
                              'isssisssssi', [$userId ?: null, $name, $email, $contact, $carRow, $date, $slot, $status, $note !== '' ? $note : null, $msg, $id]);
                $ref = db_value("SELECT ref FROM test_drives WHERE id = ?", 'i', [$id], '');
            } else {
                $ref = new_drive_ref();
                $ok = db_exec("INSERT INTO test_drives (user_id, ref, name, email, contact, car_id, drive_date, time_slot, message, status, admin_note) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)",
                              'issssisssss', [$userId ?: null, $ref, $name, $email, $contact, $carRow, $date, $slot, $msg, $status, $note !== '' ? $note : null]);
                if ($ok && $userId){
                    $cc = car_by_row($carRow);
                    notify($userId, 'A test drive ' . $ref . ' for the ' . car_name($cc) . ' on ' . fmt_date($date) . ' (' . $slot . ') was booked for you. Status: ' . $status . '.');
                }
            }
            if ($ok){ log_activity(($id ? 'Edited' : 'Booked') . ' test drive ' . $ref . ' for ' . $name); flash_set('admin', 'Test drive saved.'); go($listUrl); }
            $errors[] = 'The booking could not be saved: ' . $DB_ERROR;
        }
        $mode = $id ? 'edit' : 'new';
        $_GET['id'] = $id;
    }

    if ($form === 'td_delete'){
        $t = db_row("SELECT ref FROM test_drives WHERE id = ?", 'i', [$id]);
        if ($t){ db_exec("DELETE FROM test_drives WHERE id = ?", 'i', [$id]); log_activity('Deleted test drive ' . $t['ref']); flash_set('admin', 'Test drive ' . $t['ref'] . ' deleted.'); }
        go($listUrl);
    }
}

if (isset($_GET['delete'])){
    $t = db_row("SELECT ref, name FROM test_drives WHERE id = ?", 'i', [(int)$_GET['delete']]);
    if ($t){ confirm_box('Delete this test drive?', 'Booking <b>' . e($t['ref']) . '</b> by ' . e($t['name']) . ' will be removed.', 'td_delete', (int)$_GET['delete'], $listUrl); return; }
}

/* ---------- add / edit form ---------- */
if ($mode === 'new' || $mode === 'edit'){
    $tid = (int)($_GET['id'] ?? 0);
    $t = $mode === 'edit' ? db_row("SELECT * FROM test_drives WHERE id = ?", 'i', [$tid]) : null;
    if ($mode === 'edit' && !$t){ echo '<div class="empty"><p>Booking not found.</p></div>'; return; }
    if ($errors) $t = ['user_id' => $_POST['user_id'] ?? 0, 'name' => $_POST['name'] ?? '', 'email' => $_POST['email'] ?? '', 'contact' => $_POST['contact'] ?? '', 'car_id' => $_POST['car_id'] ?? 0,
                       'drive_date' => $_POST['drive_date'] ?? '', 'time_slot' => $_POST['time_slot'] ?? '', 'status' => $_POST['status'] ?? 'Approved', 'admin_note' => $_POST['admin_note'] ?? '', 'message' => $_POST['message'] ?? ''];
    $users = db_all("SELECT id, name, email FROM users WHERE status = 'Active' ORDER BY name");
    $allCars = db_all("SELECT c.id, c.model, c.variant, b.name AS brand FROM cars c JOIN brands b ON b.id = c.brand_id WHERE c.deleted_at IS NULL OR c.id = ? ORDER BY b.id, c.model", 'i', [(int)($t['car_id'] ?? 0)]);
    ?>
    <div class="adm-bar"><h2 class="h3"><?php echo $mode === 'edit' ? 'Edit <em class="it">test drive</em>' : 'Book a <em class="it">test drive</em>'; ?></h2><a class="link-arrow" href="<?php echo e($listUrl); ?>">← Back</a></div>
    <?php if ($errors): ?><div class="form-err"><?php echo implode('<br>', array_map('e', $errors)); ?></div><?php endif; ?>
    <form class="panel adm-form" method="post" action="<?php echo e(admin_url(['tab' => 'testdrives', 'mode' => $mode, 'id' => $tid])); ?>"><?php echo csrf_field(); ?>
      <input type="hidden" name="form" value="td_save"><input type="hidden" name="id" value="<?php echo $mode === 'edit' ? $tid : 0; ?>">
      <div class="field wide"><label for="td-user">Customer</label>
        <select id="td-user" name="user_id"><option value="0">— Walk-in guest (type the details below) —</option>
          <?php foreach ($users as $u): ?><option value="<?php echo (int)$u['id']; ?>"<?php echo (int)($t['user_id'] ?? 0) === (int)$u['id'] ? ' selected' : ''; ?>><?php echo e($u['name'] . ' — ' . $u['email']); ?></option><?php endforeach; ?>
        </select></div>
      <div class="field"><label for="td-name">Guest name</label><input id="td-name" name="name" maxlength="80" value="<?php echo e($t['name'] ?? ''); ?>"></div>
      <div class="field"><label for="td-email">Guest email</label><input id="td-email" name="email" type="email" maxlength="120" value="<?php echo e($t['email'] ?? ''); ?>"></div>
      <div class="field"><label for="td-contact">Contact number</label><input id="td-contact" name="contact" maxlength="20" value="<?php echo e($t['contact'] ?? ''); ?>"></div>
      <div class="field"><label for="td-car">Car</label>
        <select id="td-car" name="car_id"><?php foreach ($allCars as $c): ?><option value="<?php echo (int)$c['id']; ?>"<?php echo (int)($t['car_id'] ?? 0) === (int)$c['id'] ? ' selected' : ''; ?>><?php echo e($c['brand'] . ' ' . $c['model'] . ' ' . $c['variant']); ?></option><?php endforeach; ?></select></div>
      <div class="field"><label for="td-date">Date</label><input id="td-date" name="drive_date" type="date" required value="<?php echo e($t['drive_date'] ?? date('Y-m-d')); ?>"></div>
      <div class="field"><label for="td-slot">Time slot</label>
        <select id="td-slot" name="time_slot"><?php foreach ($SLOTS as $s): ?><option<?php echo ($t['time_slot'] ?? '') === $s ? ' selected' : ''; ?>><?php echo e($s); ?></option><?php endforeach; ?></select></div>
      <div class="field"><label for="td-status">Status</label>
        <select id="td-status" name="status"><?php foreach (td_statuses() as $s): ?><option<?php echo ($t['status'] ?? 'Approved') === $s ? ' selected' : ''; ?>><?php echo e($s); ?></option><?php endforeach; ?></select></div>
      <div class="field wide"><label for="td-note">Note for the customer</label><input id="td-note" name="admin_note" maxlength="255" value="<?php echo e($t['admin_note'] ?? ''); ?>"></div>
      <div class="field wide"><label for="td-msg">Customer's message</label><textarea id="td-msg" name="message"><?php echo e($t['message'] ?? ''); ?></textarea></div>
      <div class="wide"><button class="btn" type="submit">Save booking <?php echo ico('arrow'); ?></button></div>
    </form>
    <?php
    return;
}

/* ---------- month calendar ---------- */
if ($mode === 'calendar'){
    $m = preg_match('/^\d{4}-\d{2}$/', $_GET['m'] ?? '') ? $_GET['m'] : date('Y-m');
    $first = strtotime($m . '-01');
    $days = (int)date('t', $first);
    $startCol = (int)date('N', $first) - 1;          /* Monday = 0 */
    $prev = date('Y-m', strtotime('-1 month', $first)); $next = date('Y-m', strtotime('+1 month', $first));
    $byDay = [];
    foreach (db_all("SELECT t.*, c.model FROM test_drives t JOIN cars c ON c.id = t.car_id WHERE t.drive_date BETWEEN ? AND ? AND t.status IN ('Pending','Approved','Completed') ORDER BY t.time_slot",
                    'ss', [$m . '-01', $m . '-' . $days]) as $r){
        $byDay[(int)date('j', strtotime($r['drive_date']))][] = $r;
    }
    ?>
    <div class="adm-bar">
      <h2 class="h3"><?php echo e(date('F Y', $first)); ?></h2>
      <div class="adm-quick">
        <a class="btn btn--o btn--sm" href="<?php echo e(admin_url(['tab' => 'testdrives', 'mode' => 'calendar', 'm' => $prev])); ?>">← Previous</a>
        <a class="btn btn--o btn--sm" href="<?php echo e(admin_url(['tab' => 'testdrives', 'mode' => 'calendar'])); ?>">This month</a>
        <a class="btn btn--o btn--sm" href="<?php echo e(admin_url(['tab' => 'testdrives', 'mode' => 'calendar', 'm' => $next])); ?>">Next →</a>
        <a class="btn btn--sm" href="<?php echo e($listUrl); ?>">List view</a>
      </div>
    </div>
    <div class="cal">
      <?php foreach (['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'] as $d): ?><div class="cal__h"><?php echo $d; ?></div><?php endforeach; ?>
      <?php for ($i = 0; $i < $startCol; $i++): ?><div class="cal__d cal__d--empty"></div><?php endfor; ?>
      <?php for ($d = 1; $d <= $days; $d++): $isToday = ($m . '-' . str_pad($d, 2, '0', STR_PAD_LEFT)) === date('Y-m-d'); ?>
        <div class="cal__d<?php echo $isToday ? ' cal__d--today' : ''; ?>">
          <b><?php echo $d; ?></b>
          <?php foreach (($byDay[$d] ?? []) as $r): ?>
            <a class="cal__e cal__e--<?php echo strtolower($r['status']); ?>" href="<?php echo e(admin_url(['tab' => 'testdrives', 'mode' => 'edit', 'id' => $r['id']])); ?>" title="<?php echo e($r['name'] . ' · ' . $r['time_slot'] . ' · ' . $r['status']); ?>"><?php echo e(substr($r['time_slot'], 0, 5)); ?> <?php echo e($r['model']); ?></a>
          <?php endforeach; ?>
        </div>
      <?php endfor; ?>
    </div>
    <p class="small mt-m">Pending, approved and completed test drives are shown. Click one to edit it.</p>
    <?php
    return;
}

/* ---------- the list ---------- */
$q = trim($_GET['q'] ?? ''); $fStatus = $_GET['status'] ?? '';
$where = ['1 = 1']; $types = ''; $params = [];
if ($q !== ''){ $where[] = '(t.name LIKE ? OR t.ref LIKE ? OR t.email LIKE ? OR c.model LIKE ?)'; $types .= 'ssss'; $like = '%' . $q . '%'; array_push($params, $like, $like, $like, $like); }
if (in_array($fStatus, td_statuses(), true)){ $where[] = 't.status = ?'; $types .= 's'; $params[] = $fStatus; }
$whereSql = implode(' AND ', $where);
$perPage = 10;
$total = (int)db_value("SELECT COUNT(*) FROM test_drives t JOIN cars c ON c.id = t.car_id WHERE $whereSql", $types, $params);
$rows = db_all("SELECT t.*, c.model, c.variant, b.name AS brand FROM test_drives t JOIN cars c ON c.id = t.car_id JOIN brands b ON b.id = c.brand_id
                WHERE $whereSql ORDER BY FIELD(t.status, 'Pending', 'Approved', 'Completed', 'Rejected', 'Cancelled'), t.drive_date DESC LIMIT $perPage OFFSET ?",
               $types . 'i', array_merge($params, [(page_number() - 1) * $perPage]));
$keep = array_filter(['tab' => 'testdrives', 'q' => $q, 'status' => $fStatus]);
$backUrl = admin_url($keep + ['p' => page_number()]);
?>
<div class="adm-bar">
  <form method="get" action="<?php echo e(admin_url(['tab' => 'testdrives'])); ?>" class="filters">
    <input type="search" name="q" value="<?php echo e($q); ?>" placeholder="Search guest, reference, email or car">
    <select name="status"><option value="">Any status</option><?php foreach (td_statuses() as $s): ?><option<?php echo $fStatus === $s ? ' selected' : ''; ?>><?php echo e($s); ?></option><?php endforeach; ?></select>
    <button class="btn btn--o btn--sm" type="submit">Filter</button>
  </form>
  <div class="adm-quick">
    <a class="btn btn--o btn--sm" href="<?php echo e(admin_url(['tab' => 'testdrives', 'mode' => 'calendar'])); ?>">Calendar</a>
    <a class="btn btn--sm" href="<?php echo e(admin_url(['tab' => 'testdrives', 'mode' => 'new'])); ?>">+ Book a test drive</a>
  </div>
</div>
<p class="small adm-count-line"><?php echo $total; ?> booking<?php echo $total === 1 ? '' : 's'; ?></p>
<div class="tbl-wrap"><table class="tbl">
  <thead><tr><th>Reference</th><th>Guest</th><th>Car</th><th>When</th><th>Status</th><th>Reply &amp; update</th><th class="tr">Edit</th></tr></thead>
  <tbody>
  <?php if (!$rows): ?><tr><td colspan="7" class="center small">No test drives found.</td></tr><?php endif; ?>
  <?php foreach ($rows as $t): ?>
  <tr>
    <td><b><?php echo e($t['ref']); ?></b><br><span class="small"><?php echo e(fmt_date($t['created_at'])); ?></span></td>
    <td><?php echo e($t['name']); ?><br><span class="small"><?php echo e($t['contact']); ?><?php echo $t['user_id'] ? '' : ' · guest'; ?></span></td>
    <td><?php echo e($t['brand'] . ' ' . $t['model']); ?></td>
    <td><?php echo e(fmt_date($t['drive_date'])); ?><br><span class="small"><?php echo e($t['time_slot']); ?></span></td>
    <td><span class="<?php echo e(badge_class($t['status'])); ?>"><?php echo e($t['status']); ?></span><?php echo $t['admin_note'] ? '<br><span class="small">' . e(short_text($t['admin_note'], 40)) . '</span>' : ''; ?></td>
    <td>
      <form method="post" action="<?php echo e($backUrl); ?>" class="mini-form mini-form--wide"><?php echo csrf_field(); ?>
        <input type="hidden" name="form" value="td_status"><input type="hidden" name="id" value="<?php echo (int)$t['id']; ?>"><input type="hidden" name="back" value="<?php echo e($backUrl); ?>">
        <select name="to"><?php foreach (td_statuses() as $s): if ($s === 'Pending') continue; ?><option<?php echo $s === 'Approved' ? ' selected' : ''; ?>><?php echo e($s); ?></option><?php endforeach; ?></select>
        <input name="note" maxlength="255" placeholder="Note to customer (optional)">
        <button class="tact" type="submit">Update</button>
      </form>
    </td>
    <td class="tr nowrap">
      <a class="tact" href="<?php echo e(admin_url(['tab' => 'testdrives', 'mode' => 'edit', 'id' => $t['id']])); ?>">Edit</a>
      <a class="tact tact--danger" href="<?php echo e(admin_url(['tab' => 'testdrives', 'delete' => $t['id']])); ?>">Delete</a>
    </td>
  </tr>
  <?php endforeach; ?>
  </tbody>
</table></div>
<?php pager($total, $perPage, $keep); ?>
