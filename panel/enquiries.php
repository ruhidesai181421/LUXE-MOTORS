<?php
/* Admin — Enquiries: read a message, write a reply (the customer sees it on their dashboard),
   change the status, delete. */
$mode = $_GET['mode'] ?? '';
$listUrl = admin_url(['tab' => 'enquiries']);
$statuses = ['New', 'Replied', 'Closed'];

if ($_SERVER['REQUEST_METHOD'] === 'POST'){
    $form = $_POST['form'] ?? '';
    $id = (int)($_POST['id'] ?? 0);
    $en = db_row("SELECT * FROM enquiries WHERE id = ?", 'i', [$id]);

    /* write a reply and set the status */
    if ($form === 'enq_reply' && $en){
        $reply = trim($_POST['admin_reply'] ?? ''); $st = $_POST['status'] ?? 'Replied';
        if (!in_array($st, $statuses, true)) $st = 'Replied';
        if ($reply !== '' && $st === 'New') $st = 'Replied';
        db_exec("UPDATE enquiries SET admin_reply = ?, status = ?, replied_at = IF(? <> '', NOW(), replied_at) WHERE id = ?", 'sssi', [$reply !== '' ? $reply : null, $st, $reply, $id]);
        if ($reply !== '' && $reply !== (string)$en['admin_reply']) notify($en['user_id'], 'We replied to your enquiry “' . short_text($en['subject'], 60) . '”. Please see the enquiries on your dashboard.');
        log_activity('Replied to enquiry from ' . $en['name']);
        flash_set('admin', 'Reply saved.' . ($en['user_id'] ? ' The customer has been notified.' : ''));
        go($listUrl);
    }
    /* quick status change from the list */
    if ($form === 'enq_status' && $en){
        $st = $_POST['status'] ?? '';
        if (in_array($st, $statuses, true)){ db_exec("UPDATE enquiries SET status = ? WHERE id = ?", 'si', [$st, $id]); log_activity('Marked enquiry from ' . $en['name'] . ' as ' . $st); flash_set('admin', 'Enquiry marked as ' . $st . '.'); }
        go(strpos($_POST['back'] ?? '', base('admin')) === 0 ? $_POST['back'] : $listUrl);
    }
    if ($form === 'enq_delete' && $en){
        db_exec("DELETE FROM enquiries WHERE id = ?", 'i', [$id]);
        log_activity('Deleted enquiry from ' . $en['name']);
        flash_set('admin', 'Enquiry deleted.');
        go($listUrl);
    }
}

if (isset($_GET['delete'])){
    $en = db_row("SELECT * FROM enquiries WHERE id = ?", 'i', [(int)$_GET['delete']]);
    if ($en){ confirm_box('Delete this enquiry?', 'The message from <b>' . e($en['name']) . '</b> will be removed.', 'enq_delete', $en['id'], $listUrl); return; }
}

/* ---------- read and reply ---------- */
if ($mode === 'view'){
    $en = db_row("SELECT * FROM enquiries WHERE id = ?", 'i', [(int)($_GET['id'] ?? 0)]);
    if (!$en){ echo '<div class="empty"><p>Enquiry not found.</p></div>'; return; }
    ?>
    <div class="adm-bar"><h2 class="h3"><?php echo e($en['subject']); ?></h2><a class="link-arrow" href="<?php echo e($listUrl); ?>">← All enquiries</a></div>
    <div class="adm-cols">
      <section class="panel">
        <p class="tiny">From</p>
        <p><b><?php echo e($en['name']); ?></b> · <?php echo e($en['email']); ?><?php echo $en['user_id'] ? ' · <a class="link-plum" href="' . e(admin_url(['tab' => 'customers', 'mode' => 'view', 'id' => $en['user_id']])) . '">customer profile</a>' : ' · guest'; ?></p>
        <p class="tiny mt-m">Received</p><p><?php echo e(fmt_datetime($en['created_at'])); ?></p>
        <p class="tiny mt-m">Message</p><p class="msg-box"><?php echo nl2br(e($en['message'])); ?></p>
      </section>
      <section class="panel">
        <h3 class="h3">Your <em class="it">reply</em></h3>
        <form method="post" action="<?php echo e(admin_url(['tab' => 'enquiries', 'mode' => 'view', 'id' => $en['id']])); ?>"><?php echo csrf_field(); ?>
          <input type="hidden" name="form" value="enq_reply"><input type="hidden" name="id" value="<?php echo (int)$en['id']; ?>">
          <div class="field"><label for="er-reply">Reply to the customer</label><textarea id="er-reply" name="admin_reply" maxlength="1500"><?php echo e($en['admin_reply'] ?? ''); ?></textarea></div>
          <div class="field"><label for="er-status">Status</label><select id="er-status" name="status"><?php foreach ($statuses as $s): ?><option<?php echo $en['status'] === $s ? ' selected' : ''; ?>><?php echo e($s); ?></option><?php endforeach; ?></select></div>
          <button class="btn" type="submit">Save reply <?php echo ico('arrow'); ?></button>
        </form>
        <?php if ($en['replied_at']): ?><p class="small mt-m">Last replied <?php echo e(fmt_datetime($en['replied_at'])); ?></p><?php endif; ?>
      </section>
    </div>
    <?php
    return;
}

/* ---------- the list ---------- */
$q = trim($_GET['q'] ?? ''); $fStatus = $_GET['status'] ?? '';
$where = ['1 = 1']; $types = ''; $params = [];
if ($q !== ''){ $where[] = '(name LIKE ? OR email LIKE ? OR subject LIKE ? OR message LIKE ?)'; $types .= 'ssss'; $like = '%' . $q . '%'; array_push($params, $like, $like, $like, $like); }
if (in_array($fStatus, $statuses, true)){ $where[] = 'status = ?'; $types .= 's'; $params[] = $fStatus; }
$whereSql = implode(' AND ', $where);
$perPage = 10;
$total = (int)db_value("SELECT COUNT(*) FROM enquiries WHERE $whereSql", $types, $params);
$rows = db_all("SELECT * FROM enquiries WHERE $whereSql ORDER BY FIELD(status, 'New', 'Replied', 'Closed'), created_at DESC LIMIT $perPage OFFSET ?", $types . 'i', array_merge($params, [(page_number() - 1) * $perPage]));
$keep = array_filter(['tab' => 'enquiries', 'q' => $q, 'status' => $fStatus]);
$backUrl = admin_url($keep + ['p' => page_number()]);
?>
<div class="adm-bar">
  <form method="get" action="<?php echo e(admin_url(['tab' => 'enquiries'])); ?>" class="filters">
    <input type="search" name="q" value="<?php echo e($q); ?>" placeholder="Search name, email or message">
    <select name="status"><option value="">Any status</option><?php foreach ($statuses as $s): ?><option<?php echo $fStatus === $s ? ' selected' : ''; ?>><?php echo e($s); ?></option><?php endforeach; ?></select>
    <button class="btn btn--o btn--sm" type="submit">Filter</button>
  </form>
</div>
<p class="small adm-count-line"><?php echo $total; ?> enquir<?php echo $total === 1 ? 'y' : 'ies'; ?></p>
<div class="tbl-wrap"><table class="tbl">
  <thead><tr><th>From</th><th>Subject</th><th>Message</th><th>Received</th><th>Status</th><th class="tr">Actions</th></tr></thead>
  <tbody>
  <?php if (!$rows): ?><tr><td colspan="6" class="center small">No enquiries found.</td></tr><?php endif; ?>
  <?php foreach ($rows as $en): ?>
  <tr>
    <td><b><?php echo e($en['name']); ?></b><br><span class="small"><?php echo e($en['email']); ?></span></td>
    <td><?php echo e($en['subject']); ?></td>
    <td class="small adm-msg"><?php echo e(short_text($en['message'], 90)); ?></td>
    <td class="small"><?php echo e(fmt_date($en['created_at'])); ?></td>
    <td><span class="<?php echo e(badge_class($en['status'])); ?>"><?php echo e($en['status']); ?></span></td>
    <td class="tr nowrap">
      <a class="tact" href="<?php echo e(admin_url(['tab' => 'enquiries', 'mode' => 'view', 'id' => $en['id']])); ?>"><?php echo $en['admin_reply'] ? 'View' : 'Reply'; ?></a>
      <?php if ($en['status'] !== 'Closed'): ?>
      <form method="post" action="<?php echo e($backUrl); ?>" class="inline-form"><?php echo csrf_field(); ?><input type="hidden" name="form" value="enq_status"><input type="hidden" name="id" value="<?php echo (int)$en['id']; ?>"><input type="hidden" name="status" value="Closed"><input type="hidden" name="back" value="<?php echo e($backUrl); ?>"><button class="tact" type="submit">Close</button></form>
      <?php endif; ?>
      <a class="tact tact--danger" href="<?php echo e(admin_url(['tab' => 'enquiries', 'delete' => $en['id']])); ?>">Delete</a>
    </td>
  </tr>
  <?php endforeach; ?>
  </tbody>
</table></div>
<?php pager($total, $perPage, $keep); ?>
