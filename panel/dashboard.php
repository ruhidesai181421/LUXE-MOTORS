<?php
/* Admin dashboard: totals, small charts, and the latest happenings. */
$totalCars   = (int)db_value("SELECT COUNT(*) FROM cars WHERE deleted_at IS NULL");
$customers   = (int)db_value("SELECT COUNT(*) FROM users");
$newCustomers = (int)db_value("SELECT COUNT(*) FROM users WHERE created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)");
$pendingTD   = (int)db_value("SELECT COUNT(*) FROM test_drives WHERE status = 'Pending'");
$newEnq      = (int)db_value("SELECT COUNT(*) FROM enquiries WHERE status = 'New'");
$pendingRev  = (int)db_value("SELECT COUNT(*) FROM reviews WHERE status = 'Pending'");
$salesCount  = (int)db_value("SELECT COUNT(*) FROM sales");
$revenue     = (int)db_value("SELECT COALESCE(SUM(price), 0) FROM sales");

/* cars by availability */
$byAvail = ['In Stock' => 0, 'Limited' => 0, 'On Order' => 0, 'Sold' => 0];
foreach (db_all("SELECT availability, COUNT(*) AS n FROM cars WHERE deleted_at IS NULL GROUP BY availability") as $r) $byAvail[$r['availability']] = (int)$r['n'];

/* test drives by status */
$byTD = [];
foreach (td_statuses() as $s) $byTD[$s] = 0;
foreach (db_all("SELECT status, COUNT(*) AS n FROM test_drives GROUP BY status") as $r) $byTD[$r['status']] = (int)$r['n'];

/* sales by brand and by month */
$byBrand = db_all("SELECT b.name, COUNT(*) AS n, SUM(s.price) AS total FROM sales s
                   JOIN cars c ON c.id = s.car_id JOIN brands b ON b.id = c.brand_id GROUP BY b.name ORDER BY total DESC");
$byMonth = db_all("SELECT DATE_FORMAT(sold_at, '%b %Y') AS label, SUM(price) AS total FROM sales
                   WHERE sold_at >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
                   GROUP BY YEAR(sold_at), MONTH(sold_at), DATE_FORMAT(sold_at, '%b %Y') ORDER BY YEAR(sold_at), MONTH(sold_at)");

/* latest items */
$latestTD  = db_all("SELECT t.*, c.model, c.variant, b.name AS brand FROM test_drives t JOIN cars c ON c.id = t.car_id JOIN brands b ON b.id = c.brand_id ORDER BY t.created_at DESC LIMIT 5");
$latestEnq = db_all("SELECT * FROM enquiries ORDER BY created_at DESC LIMIT 5");
$latestRev = db_all("SELECT r.*, u.name AS customer, c.model FROM reviews r JOIN users u ON u.id = r.user_id JOIN cars c ON c.id = r.car_id ORDER BY r.created_at DESC LIMIT 5");
$latestLog = db_all("SELECT * FROM activity_log ORDER BY created_at DESC LIMIT 6");
?>
<div class="dash-grid dash-grid--adm">
  <a class="dash-card" href="<?php echo e(admin_url(['tab' => 'cars'])); ?>"><b class="big"><?php echo $totalCars; ?></b><span>Cars in showroom</span></a>
  <a class="dash-card" href="<?php echo e(admin_url(['tab' => 'customers'])); ?>"><b class="big"><?php echo $customers; ?></b><span>Customers (<?php echo $newCustomers; ?> new this month)</span></a>
  <a class="dash-card" href="<?php echo e(admin_url(['tab' => 'testdrives', 'status' => 'Pending'])); ?>"><b class="big"><?php echo $pendingTD; ?></b><span>Test drives to approve</span></a>
  <a class="dash-card" href="<?php echo e(admin_url(['tab' => 'enquiries', 'status' => 'New'])); ?>"><b class="big"><?php echo $newEnq; ?></b><span>New enquiries</span></a>
  <a class="dash-card" href="<?php echo e(admin_url(['tab' => 'reviews', 'status' => 'Pending'])); ?>"><b class="big"><?php echo $pendingRev; ?></b><span>Reviews to approve</span></a>
  <a class="dash-card" href="<?php echo e(admin_url(['tab' => 'sales'])); ?>"><b class="big"><?php echo $salesCount; ?></b><span>Sales recorded</span></a>
  <a class="dash-card dash-card--wide" href="<?php echo e(admin_url(['tab' => 'sales'])); ?>"><b class="big big--money"><?php echo e(fmt_price($revenue)); ?></b><span>Total sales value</span></a>
</div>

<div class="adm-quick">
  <a class="btn btn--sm" href="<?php echo e(admin_url(['tab' => 'cars', 'mode' => 'new'])); ?>">+ Add a car</a>
  <a class="btn btn--o btn--sm" href="<?php echo e(admin_url(['tab' => 'customers', 'mode' => 'new'])); ?>">+ Add a customer</a>
  <a class="btn btn--o btn--sm" href="<?php echo e(admin_url(['tab' => 'testdrives', 'mode' => 'new'])); ?>">+ Book a test drive</a>
  <a class="btn btn--o btn--sm" href="<?php echo e(admin_url(['tab' => 'sales', 'mode' => 'new'])); ?>">+ Record a sale</a>
</div>

<div class="adm-cols">
  <section class="panel">
    <h3 class="h3">Cars by <em class="it">status</em></h3>
    <div class="bars">
      <?php foreach ($byAvail as $k => $v) bar_row($k, $v, max($byAvail)); ?>
    </div>
  </section>
  <section class="panel">
    <h3 class="h3">Test drives by <em class="it">status</em></h3>
    <div class="bars">
      <?php foreach ($byTD as $k => $v) bar_row($k, $v, max($byTD)); ?>
    </div>
  </section>
  <section class="panel">
    <h3 class="h3">Sales by <em class="it">marque</em></h3>
    <?php if (!$byBrand): ?><p class="small mt-s">No sales yet.</p><?php else: ?>
    <div class="bars">
      <?php $mx = (int)$byBrand[0]['total']; foreach ($byBrand as $r) bar_row($r['name'], (int)$r['total'], $mx, fmt_price((int)$r['total'])); ?>
    </div>
    <?php endif; ?>
  </section>
  <section class="panel">
    <h3 class="h3">Sales, last <em class="it">six months</em></h3>
    <?php if (!$byMonth): ?><p class="small mt-s">No sales in the last six months.</p><?php else: ?>
    <div class="bars">
      <?php $mx = 0; foreach ($byMonth as $r) $mx = max($mx, (int)$r['total']); foreach ($byMonth as $r) bar_row($r['label'], (int)$r['total'], $mx, fmt_price((int)$r['total'])); ?>
    </div>
    <?php endif; ?>
  </section>
</div>

<div class="adm-cols">
  <section class="panel">
    <div class="head-row"><h3 class="h3">Latest <em class="it">test drives</em></h3><a class="link-arrow" href="<?php echo e(admin_url(['tab' => 'testdrives'])); ?>">All →</a></div>
    <?php if (!$latestTD): ?><p class="small mt-s">Nothing yet.</p><?php else: foreach ($latestTD as $t): ?>
    <div class="line-item"><div class="tx"><b><?php echo e($t['name']); ?></b><small><?php echo e($t['brand'] . ' ' . $t['model']); ?> · <?php echo e(fmt_date($t['drive_date'])); ?> · <?php echo e($t['time_slot']); ?></small></div>
      <span class="<?php echo e(badge_class($t['status'])); ?>"><?php echo e($t['status']); ?></span></div>
    <?php endforeach; endif; ?>
  </section>
  <section class="panel">
    <div class="head-row"><h3 class="h3">Latest <em class="it">enquiries</em></h3><a class="link-arrow" href="<?php echo e(admin_url(['tab' => 'enquiries'])); ?>">All →</a></div>
    <?php if (!$latestEnq): ?><p class="small mt-s">Nothing yet.</p><?php else: foreach ($latestEnq as $en): ?>
    <div class="line-item"><div class="tx"><b><?php echo e($en['name']); ?></b><small><?php echo e($en['subject']); ?></small></div>
      <span class="<?php echo e(badge_class($en['status'])); ?>"><?php echo e($en['status']); ?></span></div>
    <?php endforeach; endif; ?>
  </section>
  <section class="panel">
    <div class="head-row"><h3 class="h3">Latest <em class="it">reviews</em></h3><a class="link-arrow" href="<?php echo e(admin_url(['tab' => 'reviews'])); ?>">All →</a></div>
    <?php if (!$latestRev): ?><p class="small mt-s">Nothing yet.</p><?php else: foreach ($latestRev as $rv): ?>
    <div class="line-item"><div class="tx"><b><?php echo e($rv['model']); ?> <span class="stars"><?php echo stars($rv['rating']); ?></span></b><small><?php echo e($rv['customer']); ?> — <?php echo e(short_text($rv['comment'], 50)); ?></small></div>
      <span class="<?php echo e(badge_class($rv['status'])); ?>"><?php echo e($rv['status']); ?></span></div>
    <?php endforeach; endif; ?>
  </section>
  <section class="panel">
    <div class="head-row"><h3 class="h3">Recent <em class="it">activity</em></h3><a class="link-arrow" href="<?php echo e(admin_url(['tab' => 'activity'])); ?>">All →</a></div>
    <?php if (!$latestLog): ?><p class="small mt-s">Nothing yet.</p><?php else: foreach ($latestLog as $lg): ?>
    <div class="line-item"><div class="tx"><b class="b-sans"><?php echo e($lg['action']); ?></b><small><?php echo e($lg['admin_name']); ?> · <?php echo e(fmt_datetime($lg['created_at'])); ?></small></div></div>
    <?php endforeach; endif; ?>
  </section>
</div>
