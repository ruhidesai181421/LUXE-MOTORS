<?php
send_security_headers(true);   /* personal page: the browser must not keep a copy */
/* LUXE MOTORS — Test Drive.
   The customer must be logged in, so the request belongs to their account
   and its status (Pending / Approved / ...) shows on their dashboard. */
$TITLE = 'Book a Test Drive';
require_login('testdrive');
$SLOTS = drive_slots();
$prefCar = preg_replace('/[^a-z0-9\-]/', '', $_GET['car'] ?? '');
$user = current_user();

/* ---------- confirmation view (after booking) ---------- */
if (isset($_GET['done'])){
    $ref = preg_replace('/[^A-Z0-9\-]/', '', $_GET['done']);
    $booking = db_row("SELECT t.*, c.slug FROM test_drives t JOIN cars c ON c.id = t.car_id WHERE t.ref = ? AND t.user_id = ?", 'si', [$ref, $user['id']]);
    $car = $booking ? car_by_id($booking['slug']) : null;
    ?>
    <section class="section" style="padding-top:clamp(70px,9vw,130px)">
      <div class="wrap" style="max-width:880px">
        <div class="form-card center rise" style="padding:clamp(40px,6vw,80px)">
          <div class="logo-mark logo-mark--center"><span>LM</span></div>
          <p class="eyebrow eyebrow--c">Test Drive Reserved</p>
          <h1 class="h2 mt-s">Consider it <em class="it">arranged.</em></h1>
          <p class="lede mt-m" style="margin-inline:auto">Your request has been recorded, <?php echo e($booking['name'] ?? 'guest'); ?>. Our concierge will call <?php echo e($booking['contact'] ?? 'you'); ?> shortly to confirm the finer details.</p>
          <?php if ($booking): ?>
          <div class="spec-grid mt-l" style="grid-template-columns:repeat(2,1fr);text-align:left">
            <div class="spec-cell"><i>Reference</i><b><?php echo e($booking['ref']); ?></b></div>
            <div class="spec-cell"><i>Motorcar</i><b><?php echo $car ? e($car['brand'] . ' ' . $car['model']) : '—'; ?></b></div>
            <div class="spec-cell"><i>Date</i><b><?php echo e(date('l, d M Y', strtotime($booking['drive_date']))); ?></b></div>
            <div class="spec-cell"><i>Preferred Time</i><b><?php echo e($booking['time_slot']); ?></b></div>
          </div>
          <?php endif; ?>
          <div class="mt-l" style="display:flex;gap:14px;justify-content:center;flex-wrap:wrap">
            <a class="btn" href="<?php echo e(app_url(['page' => 'collection'])); ?>">Continue Exploring <?php echo ico('arrow'); ?></a>
            <?php if (is_logged_in()): ?><a class="btn btn--o" href="<?php echo e(app_url(['page' => 'dashboard'])); ?>">View My Dashboard</a><?php endif; ?>
          </div>
          <p class="note-line">Booking reference <?php echo e($booking['ref'] ?? $ref); ?> · you can follow its status on your dashboard.</p>
        </div>
      </div>
    </section>
    <?php
    return;
}

/* ---------- handle the form ---------- */
$ERRS = [];
$OLD = ['name' => $user['name'], 'email' => $user['email'], 'contact' => $user['contact'], 'car' => $prefCar, 'date' => '', 'time' => $SLOTS[0], 'message' => ''];
if (($_POST['form'] ?? '') === 'testdrive'){
    $OLD = [
        'name'    => trim($_POST['name'] ?? ''),
        'email'   => trim($_POST['email'] ?? ''),
        'contact' => trim($_POST['contact'] ?? ''),
        'car'     => preg_replace('/[^a-z0-9\-]/', '', $_POST['car'] ?? ''),
        'date'    => trim($_POST['date'] ?? ''),
        'time'    => trim($_POST['time'] ?? ''),
        'message' => trim($_POST['message'] ?? ''),
    ];
    $chosen = car_by_id($OLD['car']);
    if (strlen($OLD['name']) < 2) $ERRS[] = 'Please share your full name.';
    if (!filter_var($OLD['email'], FILTER_VALIDATE_EMAIL)) $ERRS[] = 'Please enter a valid email address.';
    if (!preg_match('/^[0-9+\-\s]{8,16}$/', $OLD['contact'])) $ERRS[] = 'Please enter a valid contact number.';
    if (!$chosen) $ERRS[] = 'Please choose a motorcar from the collection.';
    $ts = strtotime($OLD['date']);
    if (!$ts || $ts < strtotime('today')) $ERRS[] = 'Please choose a date from today onwards.';
    if (!in_array($OLD['time'], $SLOTS, true)) $ERRS[] = 'Please choose a preferred time slot.';
    if ($chosen && $chosen['avail'] === 'Sold') $ERRS[] = 'Sorry, this motorcar has been sold. Please choose another.';
    if (!$ERRS && slot_taken($chosen['row_id'], $OLD['date'], $OLD['time'])){
        $ERRS[] = 'That motorcar already has a request for this date and time. Please choose another slot or day.';
    }
    if (!$ERRS){
        $ref = new_drive_ref();
        db_exec("INSERT INTO test_drives (user_id, ref, name, email, contact, car_id, drive_date, time_slot, message) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)",
                'issssisss', [$user['id'], $ref, $OLD['name'], $OLD['email'], $OLD['contact'], $chosen['row_id'], $OLD['date'], $OLD['time'], $OLD['message']]);
        notify($user['id'], 'Your test drive request ' . $ref . ' for the ' . car_name($chosen) . ' was received. We will confirm shortly.');
        header('Location: ' . app_url(['page' => 'testdrive', 'done' => $ref])); exit;
    }
}
?>


<section class="page-hero">
  <img src="<?php echo e(px(11921988, 1900, 820)); ?>" alt="Red BMW carving along a scenic mountain road">
  <div class="wrap">
    <p class="crumbs"><a href="<?php echo e(app_url(['page' => 'home'])); ?>">Home</a> &nbsp;/&nbsp; <b>Test Drive</b></p>
    <h1 class="h1">Reserve a <em class="it">Test Drive</em></h1>
    <p class="lede lede--light mt-s">The motorcar you choose, fuelled, detailed and waiting at your preferred hour.</p>
  </div>
</section>

<section class="section">
  <div class="wrap">
    <div class="duo" style="align-items:start">
      <div>
        <p class="eyebrow rise">The Experience</p>
        <h2 class="h2 mt-s rise">Twenty unrushed<br>kilometres of <em class="it">truth.</em></h2>
        <div class="mt-l">
          <div class="feat rise"><h4><?php echo ico('car'); ?> Your chosen motorcar</h4><p>Any of our <?php echo count($CARS); ?> vehicles — from the 911 to the Cullinan — prepared to showroom standard before your arrival.</p></div>
          <div class="feat rise" style="margin-top:26px"><h4><?php echo ico('shield'); ?> Documents to carry</h4><p>A valid driving licence and one photo ID. Insurance and route planning are handled entirely by us.</p></div>
          <div class="feat rise" style="margin-top:26px"><h4><?php echo ico('clock'); ?> Courtesy confirmation</h4><p>Our concierge calls within hours to confirm timing, route preferences and any trade-in valuation you wish to discuss.</p></div>
        </div>
      </div>
      <div class="form-card rise">
        <?php if ($ERRS): ?><div class="form-err"><?php echo implode('<br>', array_map('e', $ERRS)); ?></div><?php endif; ?>
        <form method="post" action="<?php echo e(app_url(['page' => 'testdrive'])); ?>"><?php echo csrf_field(); ?>
          <input type="hidden" name="form" value="testdrive">
          <div class="form-row">
            <div class="field"><label for="td-name">Full Name <i>*</i></label><input id="td-name" name="name" type="text" required maxlength="60" value="<?php echo e($OLD['name']); ?>"></div>
            <div class="field"><label for="td-email">Email <i>*</i></label><input id="td-email" name="email" type="email" required maxlength="80" value="<?php echo e($OLD['email']); ?>"></div>
          </div>
          <div class="form-row">
            <div class="field"><label for="td-contact">Contact Number <i>*</i></label><input id="td-contact" name="contact" type="tel" required maxlength="16" placeholder="+91 98XXX XXXXX" value="<?php echo e($OLD['contact']); ?>"></div>
            <div class="field">
              <label for="td-car">Choose Motorcar <i>*</i></label>
              <select id="td-car" name="car">
                <option value="">— Select from the collection —</option>
                <?php foreach ($CARS as $c): if ($c['avail'] === 'Sold') continue; $lbl = car_name($c) . ' ' . $c['variant'] . ' (' . fmt_price($c['price']) . ')'; ?>
                <option value="<?php echo e($c['id']); ?>"<?php echo $OLD['car'] === $c['id'] ? ' selected' : ''; ?>><?php echo e($lbl); ?></option>
                <?php endforeach; ?>
              </select>
            </div>
          </div>
          <div class="form-row">
            <div class="field"><label for="td-date">Preferred Date <i>*</i></label><input id="td-date" name="date" type="date" required min="<?php echo date('Y-m-d'); ?>" value="<?php echo e($OLD['date']); ?>"></div>
            <div class="field">
              <label for="td-time">Preferred Time <i>*</i></label>
              <select id="td-time" name="time">
                <?php foreach ($SLOTS as $s): ?>
                <option<?php echo $OLD['time'] === $s ? ' selected' : ''; ?>><?php echo e($s); ?></option>
                <?php endforeach; ?>
              </select>
            </div>
          </div>
          <div class="field"><label for="td-msg">Message <span class="hint">(optional)</span></label><textarea id="td-msg" name="message" maxlength="500" placeholder="Route preferences, trade-in questions, anything our concierge should know…"><?php echo e($OLD['message'] ?? ''); ?></textarea></div>
          <button class="btn btn--block" type="submit">Confirm My Test Drive <?php echo ico('arrow'); ?></button>
          <p class="note-line">No payment required · you can cancel anytime from your dashboard.</p>
        </form>
      </div>
    </div>
  </div>
</section>
