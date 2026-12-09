<?php
send_security_headers(true);   /* personal page: the browser must not keep a copy */
/* LUXE MOTORS — Customer dashboard.
   Shows everything that belongs to the logged-in customer:
   test drives (with the admin's decision), enquiries (with the admin's reply),
   reviews, notifications and the garage. It also lets the customer
   edit their details and cancel a test drive. */
$TITLE = 'My Dashboard';
$user  = current_user();                 /* index.php already checked that someone is logged in */
$uid   = (int)$user['id'];
$first = explode(' ', trim($user['name']))[0];
$formErr = [];

/* ---------- forms on this page ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST'){
    $form = $_POST['form'] ?? '';

    /* change name / contact / city */
    if ($form === 'profile'){
        $name = trim($_POST['name'] ?? ''); $contact = trim($_POST['contact'] ?? ''); $city = trim($_POST['city'] ?? '');
        if (strlen($name) < 2) $formErr[] = 'Please enter your full name.';
        if ($contact !== '' && !preg_match('/^[0-9+\-\s]{8,16}$/', $contact)) $formErr[] = 'Please enter a valid contact number.';
        if (!$formErr){
            db_exec("UPDATE users SET name = ?, contact = ?, city = ? WHERE id = ?", 'sssi', [$name, $contact, $city, $uid]);
            flash_set('auth', 'Your details were updated.');
            header('Location: ' . app_url(['page' => 'dashboard'])); exit;
        }
    }

    /* change password */
    if ($form === 'password'){
        $old = (string)($_POST['old'] ?? ''); $new = (string)($_POST['new'] ?? ''); $new2 = (string)($_POST['new2'] ?? '');
        if (!password_verify($old, $user['password'])) $formErr[] = 'Your current password is not correct.';
        if (strlen($new) < 6) $formErr[] = 'The new password must be at least 6 characters.';
        if ($new !== $new2) $formErr[] = 'The two new passwords do not match.';
        if (!$formErr){
            db_exec("UPDATE users SET password = ? WHERE id = ?", 'si', [password_hash($new, PASSWORD_DEFAULT), $uid]);
            flash_set('auth', 'Your password was changed.');
            header('Location: ' . app_url(['page' => 'dashboard'])); exit;
        }
    }

    /* cancel one of my own test drives */
    if ($form === 'td_cancel'){
        $tid = (int)($_POST['id'] ?? 0);
        $ok = db_exec("UPDATE test_drives SET status = 'Cancelled' WHERE id = ? AND user_id = ? AND status IN ('Pending','Approved')", 'ii', [$tid, $uid]);
        flash_set('auth', $ok ? 'Your test drive request was cancelled.' : 'That request could not be cancelled.');
        header('Location: ' . app_url(['page' => 'dashboard'])); exit;
    }

    /* mark notifications as read */
    if ($form === 'notif_read'){
        db_exec("UPDATE notifications SET is_read = 1 WHERE user_id = ?", 'i', [$uid]);
        header('Location: ' . app_url(['page' => 'dashboard'])); exit;
    }

    /* delete one of my reviews */
    if ($form === 'review_delete'){
        db_exec("DELETE FROM reviews WHERE id = ? AND user_id = ?", 'ii', [(int)($_POST['id'] ?? 0), $uid]);
        flash_set('auth', 'Your review was deleted.');
        header('Location: ' . app_url(['page' => 'dashboard'])); exit;
    }
}

/* ---------- information shown on the page ---------- */
$myCars = array_values(array_filter(array_map('car_by_id', favs())));
/* only the logged-in customer's own records (matched by the account id, never by email) */
$myTD = db_all("SELECT t.*, c.slug, c.model, b.name AS brand FROM test_drives t JOIN cars c ON c.id = t.car_id JOIN brands b ON b.id = c.brand_id
                WHERE t.user_id = ? ORDER BY t.created_at DESC", 'i', [$uid]);
$myEN = db_all("SELECT * FROM enquiries WHERE user_id = ? ORDER BY created_at DESC", 'i', [$uid]);
$myRV = db_all("SELECT r.*, c.slug, c.model, b.name AS brand FROM reviews r JOIN cars c ON c.id = r.car_id JOIN brands b ON b.id = c.brand_id WHERE r.user_id = ? ORDER BY r.created_at DESC", 'i', [$uid]);
$notes = db_all("SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT 8", 'i', [$uid]);
$unread = 0;
foreach ($notes as $n) if (!$n['is_read']) $unread++;

$prefs = $_SESSION['prefs'] ?? null;
$matchIds = $_SESSION['match_result'] ?? [];
$flash = flash_get('auth');
?>

<section class="section dash-section">
  <div class="wrap">

    <div class="panel panel--dark rise dash-head">
      <div class="dash-head__id">
        <span class="av av--big"><?php echo e(strtoupper(substr($first, 0, 1))); ?></span>
        <div>
          <p class="eyebrow eyebrow--light">Member Dashboard</p>
          <h1 class="h2 mt-s">Good day, <em class="it"><?php echo e($first); ?>.</em></h1>
          <p class="small mt-s dash-head__meta"><?php echo e($user['email']); ?><?php echo $user['contact'] ? ' · ' . e($user['contact']) : ''; ?><?php echo $user['city'] ? ' · ' . e($user['city']) : ''; ?> · member since <?php echo e(fmt_date($user['created_at'])); ?></p>
        </div>
      </div>
      <?php echo logout_form('btn btn--wo btn--sm'); ?>
    </div>

    <?php if ($flash): ?><div class="form-ok dash-flash"><?php echo e($flash); ?></div><?php endif; ?>
    <?php if ($formErr): ?><div class="form-err dash-flash"><?php echo implode('<br>', array_map('e', $formErr)); ?></div><?php endif; ?>

    <div class="dash-grid dash-grid--4 rise">
      <a class="dash-card" href="<?php echo e(app_url(['page' => 'garage'])); ?>"><b class="big"><?php echo count($myCars); ?></b><span>In My Luxe Garage</span></a>
      <a class="dash-card" href="<?php echo e(app_url(['page' => 'testdrive'])); ?>"><b class="big"><?php echo count($myTD); ?></b><span>Test Drives</span></a>
      <div class="dash-card"><b class="big"><?php echo count($myEN); ?></b><span>Enquiries</span></div>
      <div class="dash-card"><b class="big"><?php echo count($myRV); ?></b><span>My Reviews</span></div>
    </div>

    <!-- notifications -->
    <div class="panel rise dash-block">
      <div class="head-row">
        <h3 class="h3">Notifications <?php if ($unread): ?><span class="gpill__n gpill__n--inline"><?php echo $unread; ?> new</span><?php endif; ?></h3>
        <?php if ($unread): ?>
        <form method="post" action="<?php echo e(app_url(['page' => 'dashboard'])); ?>"><?php echo csrf_field(); ?><input type="hidden" name="form" value="notif_read"><button class="tact" type="submit">Mark all as read</button></form>
        <?php endif; ?>
      </div>
      <hr class="hr">
      <?php if (!$notes): ?>
        <p class="small">No notifications yet. When the showroom approves a test drive or replies to an enquiry, it appears here.</p>
      <?php else: foreach ($notes as $n): ?>
        <div class="line-item<?php echo $n['is_read'] ? '' : ' line-item--new'; ?>">
          <div class="tx"><b><?php echo e($n['message']); ?></b><small><?php echo e(fmt_datetime($n['created_at'])); ?></small></div>
          <?php if (!$n['is_read']): ?><span class="badge badge--p">New</span><?php endif; ?>
        </div>
      <?php endforeach; endif; ?>
    </div>

    <div class="duo dash-block">
      <!-- test drives -->
      <div class="panel rise">
        <div class="head-row">
          <h3 class="h3">Test Drive <em class="it">requests</em></h3>
          <a class="link-arrow" href="<?php echo e(app_url(['page' => 'testdrive'])); ?>">Book <?php echo ico('arrow'); ?></a>
        </div>
        <hr class="hr">
        <?php if (!$myTD): ?>
          <p class="small">No test drives yet. Book one and its status will show here.</p>
        <?php else: foreach ($myTD as $t): $tc = car_by_id($t['slug']); ?>
          <div class="line-item line-item--stack">
            <div class="line-item__row">
              <?php if ($tc): ?><img src="<?php echo e($tc['img']); ?>" alt="" loading="lazy"><?php endif; ?>
              <div class="tx"><b><?php echo e($t['brand'] . ' ' . $t['model']); ?></b>
                <small><?php echo e($t['ref']); ?> · <?php echo e(fmt_date($t['drive_date'])); ?> · <?php echo e($t['time_slot']); ?></small></div>
              <span class="<?php echo e(badge_class($t['status'])); ?>"><?php echo e($t['status']); ?></span>
            </div>
            <?php if ($t['admin_note']): ?><p class="reply-box"><b>Showroom:</b> <?php echo e($t['admin_note']); ?></p><?php endif; ?>
            <?php if (in_array($t['status'], ['Pending', 'Approved'], true)): ?>
            <form method="post" action="<?php echo e(app_url(['page' => 'dashboard'])); ?>" class="inline-form"><?php echo csrf_field(); ?>
              <input type="hidden" name="form" value="td_cancel"><input type="hidden" name="id" value="<?php echo (int)$t['id']; ?>">
              <button class="tact" type="submit">Cancel this request</button>
            </form>
            <?php endif; ?>
          </div>
        <?php endforeach; endif; ?>
      </div>

      <!-- enquiries -->
      <div class="panel rise-late">
        <div class="head-row">
          <h3 class="h3">My <em class="it">enquiries</em></h3>
          <a class="link-arrow" href="<?php echo e(app_url(['page' => 'about'])); ?>#enquiry">Ask <?php echo ico('arrow'); ?></a>
        </div>
        <hr class="hr">
        <?php if (!$myEN): ?>
          <p class="small">No enquiries yet. Each car page has an enquiry form — our concierge replies personally.</p>
        <?php else: foreach ($myEN as $en): ?>
          <div class="line-item line-item--stack">
            <div class="line-item__row">
              <div class="tx"><b><?php echo e($en['subject']); ?></b><small><?php echo e(fmt_datetime($en['created_at'])); ?> — “<?php echo e(short_text($en['message'], 90)); ?>”</small></div>
              <span class="<?php echo e(badge_class($en['status'])); ?>"><?php echo e($en['status']); ?></span>
            </div>
            <?php if ($en['admin_reply']): ?><p class="reply-box"><b>Reply:</b> <?php echo e($en['admin_reply']); ?></p><?php endif; ?>
          </div>
        <?php endforeach; endif; ?>
      </div>
    </div>

    <div class="duo dash-block">
      <!-- garage -->
      <div class="panel rise">
        <div class="head-row">
          <h3 class="h3">My Luxe <em class="it">Garage</em></h3>
          <a class="link-arrow" href="<?php echo e(app_url(['page' => 'garage'])); ?>">Manage <?php echo ico('arrow'); ?></a>
        </div>
        <hr class="hr">
        <?php if (!$myCars): ?>
          <p class="small">No motorcars saved yet. Tap the heart on any car to keep it here.</p>
          <a class="btn btn--o btn--sm mt-m" href="<?php echo e(app_url(['page' => 'collection'])); ?>">Explore Collection</a>
        <?php else: foreach (array_slice($myCars, 0, 4) as $c): ?>
          <div class="line-item">
            <img src="<?php echo e($c['img']); ?>" alt="<?php echo e(car_name($c)); ?>" loading="lazy">
            <div class="tx"><b><?php echo e(car_name($c)); ?></b><small><?php echo e(fmt_price($c['price'])); ?> · <?php echo e($c['avail']); ?></small></div>
            <a class="tact" href="<?php echo e(app_url(['page' => 'car', 'id' => $c['id']])); ?>">View</a>
          </div>
        <?php endforeach; if (count($myCars) > 4): ?><p class="small mt-m">+ <?php echo count($myCars) - 4; ?> more in your garage.</p><?php endif; endif; ?>
      </div>

      <!-- reviews -->
      <div class="panel panel--ivory rise-late">
        <div class="head-row"><h3 class="h3">My <em class="it">reviews</em></h3></div>
        <hr class="hr">
        <?php if (!$myRV): ?>
          <p class="small">You have not reviewed a car yet. Open any car page to rate it and share your thoughts.</p>
        <?php else: foreach ($myRV as $rv): $rc = car_by_id($rv['slug']); ?>
          <div class="line-item line-item--stack">
            <div class="line-item__row">
              <div class="tx"><b><?php echo e($rv['brand'] . ' ' . $rv['model']); ?> <span class="stars"><?php echo stars($rv['rating']); ?></span></b>
                <small>“<?php echo e(short_text($rv['comment'], 80)); ?>”</small></div>
              <span class="<?php echo e(badge_class($rv['status'])); ?>"><?php echo e($rv['status']); ?></span>
            </div>
            <?php if ($rv['admin_reply']): ?><p class="reply-box"><b>Showroom:</b> <?php echo e($rv['admin_reply']); ?></p><?php endif; ?>
            <form method="post" action="<?php echo e(app_url(['page' => 'dashboard'])); ?>" class="inline-form"><?php echo csrf_field(); ?>
              <input type="hidden" name="form" value="review_delete"><input type="hidden" name="id" value="<?php echo (int)$rv['id']; ?>">
              <button class="tact" type="submit">Delete review</button>
            </form>
          </div>
        <?php endforeach; endif; ?>
      </div>
    </div>

    <div class="duo dash-block">
      <!-- luxe match -->
      <div class="panel panel--ivory rise">
        <div class="head-row">
          <h3 class="h3">My Luxe Match <em class="it">profile</em></h3>
          <a class="link-arrow" href="<?php echo e(app_url(['page' => 'match'])); ?>"><?php echo $prefs ? 'Retune' : 'Begin'; ?> <?php echo ico('arrow'); ?></a>
        </div>
        <hr class="hr">
        <?php if (!$prefs): ?>
          <p class="small">You have not run Luxe Match yet. Answer seven questions and Luxe Match curates your top three.</p>
        <?php else: ?>
          <div class="chiprow">
            <span class="chip"><?php echo e(budget_label($prefs['budget'])); ?></span>
            <span class="chip"><?php echo e($prefs['brand']); ?></span>
            <span class="chip"><?php echo e($prefs['type']); ?></span>
            <span class="chip"><?php echo e(ucfirst($prefs['life'])); ?></span>
          </div>
          <?php foreach ($matchIds as $m): $mc = car_by_id($m['id']); if (!$mc) continue; ?>
          <div class="line-item">
            <div class="tx"><b><?php echo e(car_name($mc)); ?></b><small><?php echo (int)$m['pct']; ?>% match · <?php echo e(fmt_price($mc['price'])); ?></small></div>
            <a class="tact" href="<?php echo e(app_url(['page' => 'car', 'id' => $mc['id']])); ?>">View</a>
          </div>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>

      <!-- my details -->
      <div class="panel rise-late">
        <div class="head-row"><h3 class="h3">My <em class="it">details</em></h3></div>
        <hr class="hr">
        <form method="post" action="<?php echo e(app_url(['page' => 'dashboard'])); ?>"><?php echo csrf_field(); ?>
          <input type="hidden" name="form" value="profile">
          <div class="field"><label for="pf-name">Full name</label><input id="pf-name" name="name" type="text" required maxlength="60" value="<?php echo e($user['name']); ?>"></div>
          <div class="form-row">
            <div class="field"><label for="pf-contact">Contact</label><input id="pf-contact" name="contact" type="tel" maxlength="16" value="<?php echo e($user['contact']); ?>"></div>
            <div class="field"><label for="pf-city">City</label><input id="pf-city" name="city" type="text" maxlength="40" value="<?php echo e($user['city']); ?>"></div>
          </div>
          <button class="btn btn--sm" type="submit">Save details</button>
        </form>
        <hr class="hr">
        <form method="post" action="<?php echo e(app_url(['page' => 'dashboard'])); ?>"><?php echo csrf_field(); ?>
          <input type="hidden" name="form" value="password">
          <div class="field"><label for="pw-old">Current password</label><input id="pw-old" name="old" type="password" required></div>
          <div class="form-row">
            <div class="field"><label for="pw-new">New password</label><input id="pw-new" name="new" type="password" required minlength="6"></div>
            <div class="field"><label for="pw-new2">Repeat new password</label><input id="pw-new2" name="new2" type="password" required minlength="6"></div>
          </div>
          <button class="btn btn--o btn--sm" type="submit">Change password</button>
        </form>
      </div>
    </div>

  </div>
</section>
