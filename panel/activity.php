<?php
/* Admin — Activity log: who did what, newest first. */
$perPage = 20;
$total = (int)db_value("SELECT COUNT(*) FROM activity_log");
$rows = db_all("SELECT * FROM activity_log ORDER BY id DESC LIMIT $perPage OFFSET ?", 'i', [(page_number() - 1) * $perPage]);
?>
<p class="small adm-count-line"><?php echo $total; ?> entr<?php echo $total === 1 ? 'y' : 'ies'; ?></p>
<div class="tbl-wrap"><table class="tbl">
  <thead><tr><th>When</th><th>Admin</th><th>What happened</th></tr></thead>
  <tbody>
  <?php if (!$rows): ?><tr><td colspan="3" class="center small">Nothing has happened yet.</td></tr><?php endif; ?>
  <?php foreach ($rows as $r): ?>
  <tr><td class="small nowrap"><?php echo e(fmt_datetime($r['created_at'])); ?></td><td><?php echo e($r['admin_name']); ?></td><td><?php echo e($r['action']); ?></td></tr>
  <?php endforeach; ?>
  </tbody>
</table></div>
<?php pager($total, $perPage, ['tab' => 'activity']); ?>
