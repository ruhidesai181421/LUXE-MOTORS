<?php
/* Admin — Reviews: approve or hide customer ratings, reply to them, delete them.
   Only Approved reviews are shown on the website. */
$listUrl = admin_url(['tab' => 'reviews']);
$statuses = ['Pending', 'Approved', 'Hidden'];

if ($_SERVER['REQUEST_METHOD'] === 'POST'){
    $form = $_POST['form'] ?? '';
    $id = (int)($_POST['id'] ?? 0);
    $rv = db_row("SELECT r.*, c.model, b.name AS brand FROM reviews r JOIN cars c ON c.id = r.car_id JOIN brands b ON b.id = c.brand_id WHERE r.id = ?", 'i', [$id]);
    $back = strpos($_POST['back'] ?? '', base('admin')) === 0 ? $_POST['back'] : $listUrl;

    if ($form === 'rev_status' && $rv){
        $st = $_POST['status'] ?? '';
        if (in_array($st, $statuses, true)){
            db_exec("UPDATE reviews SET status = ? WHERE id = ?", 'si', [$st, $id]);
            if ($st === 'Approved' && $rv['status'] !== 'Approved') notify($rv['user_id'], 'Your review of the ' . $rv['brand'] . ' ' . $rv['model'] . ' is now live on the website. Thank you!');
            log_activity($st . ' a review of the ' . $rv['model']);
            flash_set('admin', 'Review ' . strtolower($st) . '.');
        }
        go($back);
    }
    if ($form === 'rev_reply' && $rv){
        $reply = trim($_POST['admin_reply'] ?? '');
        db_exec("UPDATE reviews SET admin_reply = ? WHERE id = ?", 'si', [$reply !== '' ? $reply : null, $id]);
        log_activity('Replied to a review of the ' . $rv['model']);
        flash_set('admin', 'Reply saved.');
        go($back);
    }
    if ($form === 'rev_delete' && $rv){
        db_exec("DELETE FROM reviews WHERE id = ?", 'i', [$id]);
        log_activity('Deleted a review of the ' . $rv['model']);
        flash_set('admin', 'Review deleted.');
        go($listUrl);
    }
}

if (isset($_GET['delete'])){
    $rv = db_row("SELECT r.*, u.name AS customer FROM reviews r JOIN users u ON u.id = r.user_id WHERE r.id = ?", 'i', [(int)$_GET['delete']]);
    if ($rv){ confirm_box('Delete this review?', 'The review by <b>' . e($rv['customer']) . '</b> will be removed for good.', 'rev_delete', $rv['id'], $listUrl); return; }
}

$q = trim($_GET['q'] ?? ''); $fStatus = $_GET['status'] ?? '';
$where = ['1 = 1']; $types = ''; $params = [];
if ($q !== ''){ $where[] = '(u.name LIKE ? OR c.model LIKE ? OR r.comment LIKE ?)'; $types .= 'sss'; $like = '%' . $q . '%'; array_push($params, $like, $like, $like); }
if (in_array($fStatus, $statuses, true)){ $where[] = 'r.status = ?'; $types .= 's'; $params[] = $fStatus; }
$whereSql = implode(' AND ', $where);
$perPage = 8;
$total = (int)db_value("SELECT COUNT(*) FROM reviews r JOIN users u ON u.id = r.user_id JOIN cars c ON c.id = r.car_id WHERE $whereSql", $types, $params);
$rows = db_all("SELECT r.*, u.name AS customer, c.model, b.name AS brand FROM reviews r JOIN users u ON u.id = r.user_id JOIN cars c ON c.id = r.car_id JOIN brands b ON b.id = c.brand_id
                WHERE $whereSql ORDER BY FIELD(r.status, 'Pending', 'Approved', 'Hidden'), r.created_at DESC LIMIT $perPage OFFSET ?", $types . 'i', array_merge($params, [(page_number() - 1) * $perPage]));
$keep = array_filter(['tab' => 'reviews', 'q' => $q, 'status' => $fStatus]);
$backUrl = admin_url($keep + ['p' => page_number()]);
?>
<div class="adm-bar">
  <form method="get" action="<?php echo e(admin_url(['tab' => 'reviews'])); ?>" class="filters">
    <input type="search" name="q" value="<?php echo e($q); ?>" placeholder="Search customer, car or comment">
    <select name="status"><option value="">Any status</option><?php foreach ($statuses as $s): ?><option<?php echo $fStatus === $s ? ' selected' : ''; ?>><?php echo e($s); ?></option><?php endforeach; ?></select>
    <button class="btn btn--o btn--sm" type="submit">Filter</button>
  </form>
</div>
<p class="small adm-count-line"><?php echo $total; ?> review<?php echo $total === 1 ? '' : 's'; ?></p>

<?php if (!$rows): ?><div class="empty"><p>No reviews found.</p></div><?php endif; ?>
<?php foreach ($rows as $rv): ?>
<article class="panel review-admin">
  <div class="review-admin__head">
    <div><b><?php echo e($rv['brand'] . ' ' . $rv['model']); ?></b> <span class="stars"><?php echo stars($rv['rating']); ?></span><br>
      <span class="small">by <a class="link-plum" href="<?php echo e(admin_url(['tab' => 'customers', 'mode' => 'view', 'id' => $rv['user_id']])); ?>"><?php echo e($rv['customer']); ?></a> · <?php echo e(fmt_date($rv['created_at'])); ?></span></div>
    <span class="<?php echo e(badge_class($rv['status'])); ?>"><?php echo e($rv['status']); ?></span>
  </div>
  <p class="review-admin__text">“<?php echo e($rv['comment']); ?>”</p>
  <div class="review-admin__actions">
    <?php foreach (['Approved' => 'Approve', 'Hidden' => 'Hide'] as $to => $label): if ($rv['status'] === $to) continue; ?>
    <form method="post" action="<?php echo e($backUrl); ?>" class="inline-form"><?php echo csrf_field(); ?><input type="hidden" name="form" value="rev_status"><input type="hidden" name="id" value="<?php echo (int)$rv['id']; ?>"><input type="hidden" name="status" value="<?php echo $to; ?>"><input type="hidden" name="back" value="<?php echo e($backUrl); ?>"><button class="tact" type="submit"><?php echo $label; ?></button></form>
    <?php endforeach; ?>
    <a class="tact tact--danger" href="<?php echo e(admin_url(['tab' => 'reviews', 'delete' => $rv['id']])); ?>">Delete</a>
  </div>
  <form method="post" action="<?php echo e($backUrl); ?>" class="reply-form"><?php echo csrf_field(); ?>
    <input type="hidden" name="form" value="rev_reply"><input type="hidden" name="id" value="<?php echo (int)$rv['id']; ?>"><input type="hidden" name="back" value="<?php echo e($backUrl); ?>">
    <input name="admin_reply" maxlength="500" placeholder="Public reply from LUXE MOTORS (optional)" value="<?php echo e($rv['admin_reply'] ?? ''); ?>">
    <button class="tact" type="submit">Save reply</button>
  </form>
</article>
<?php endforeach; ?>
<?php pager($total, $perPage, $keep); ?>
