<?php
/* LUXE MOTORS — Car Details */
$id = preg_replace('/[^a-z0-9\-]/', '', $_GET['id'] ?? '');
$car = car_by_id($id);

$user = current_user();

/* -------- enquiry form: saved in the `enquiries` table -------- */
if ($car && ($_POST['form'] ?? '') === 'enquiry'){
    $name  = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $msg   = trim($_POST['message'] ?? '');
    $errs = [];
    if (strlen($name) < 2) $errs[] = 'Please share your full name.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errs[] = 'Please enter a valid email address.';
    if (strlen($msg) < 5) $errs[] = 'Please write a short message (at least 5 characters).';
    if ($errs){
        $ENG_ERRS = $errs; $ENG_OLD = ['name' => $name, 'email' => $email, 'message' => $msg];
    } else {
        enquiry_add($user['id'] ?? null, $name, $email, 'Car enquiry — ' . car_name($car), $msg);
        flash_set('enquiry', 'Thank you, ' . $name . '. Your enquiry for the ' . car_name($car) . ' has been received — our concierge will write to you within one working day.');
        header('Location: ' . app_url(['page' => 'car', 'id' => $car['id']]) . '#enquiry'); exit;
    }
}

/* -------- review form: rating + comment (customers only, shown after the admin approves) -------- */
if ($car && ($_POST['form'] ?? '') === 'review'){
    $rating  = (int)($_POST['rating'] ?? 0);
    $comment = trim($_POST['comment'] ?? '');
    if (!$user){
        flash_set('review', 'Please sign in to write a review.');
    } elseif ($rating < 1 || $rating > 5 || strlen($comment) < 5 || strlen($comment) > 600){
        flash_set('review', 'Please choose a rating and write a comment of 5 to 600 characters.');
    } else {
        review_save($user['id'], $car['row_id'], $rating, $comment);
        flash_set('review', 'Thank you! Your review will appear once the showroom has approved it.');
    }
    header('Location: ' . app_url(['page' => 'car', 'id' => $car['id']]) . '#reviews'); exit;
}

if (!$car):
  $TITLE = 'Not Found';
  ?>
  <section class="section"><div class="wrap">
    <div class="empty">
      <div class="heart-big"><?php echo ico('car'); ?></div>
      <h2 class="h2">This motorcar has <em class="it">driven away.</em></h2>
      <p class="lede mt-m" style="margin-inline:auto">The vehicle you were looking for is not in our current collection.</p>
      <div class="mt-l"><a class="btn" href="<?php echo e(app_url(['page' => 'collection'])); ?>">Return to the Collection <?php echo ico('arrow'); ?></a></div>
    </div>
  </div></section>
  <?php
  return;
endif;

$TITLE = $car['brand'] . ' ' . $car['model'];
$isM = $car['div'] === 'M';
$brandLine = $isM ? 'BMW · M Performance' : $car['brand'];
$fav = is_fav($car['id']);
$avail = avail_of($car);

$techMap = [
  'BMW'          => 'BMW iDrive 8.5 on the Curved Display, gesture control, wireless Apple CarPlay and Driving Assistant Professional work silently in the background, keeping focus where it belongs — the drive.',
  'Mercedes-Benz'=> 'MBUX with “Hey Mercedes” natural voice control, augmented-reality navigation, ambient light choreography and the full suite of Mercedes-Benz driver assistance systems.',
  'Defender'     => 'Pivi Pro infotainment, a 3D Surround Camera with ClearSight Ground View, and Terrain Response 2 that electronically reads the surface beneath you and adapts everything.',
  'Rolls-Royce'  => 'Bespoke Audio tuned to the cabin, the Spirit of Ecstasy rotary controller and satellite-aided transmission that shifts according to the road ahead — technology in service of serenity.',
  'Porsche'      => 'Porsche Communication Management with connected navigation, Sport Chrono with mode switch, and Porsche Active Suspension Management reading the road a thousand times a second.',
];
if ($isM) $tech = 'M Drive Professional with M Laptimer, configurable M1/M2 shortcut keys, M traction control in ten stages and a head-up display that shifts with your drive modes.';
else $tech = $techMap[$car['brand']];

$perf = 'Beneath the sculpted bonnet lies a ' . $car['engine'] . ' producing ' . $car['power'] . ' and ' . $car['torque'] . '. Through the ' . $car['gear'] . ' to the ' . $car['drive'] . ' drivetrain, sprinting to 100 km/h takes just ' . $car['accel'] . ', on to a top speed of ' . $car['top'] . '.';
$comfort = 'With ' . $car['seats'] . ' seats trimmed in extended leather, multi-zone climate control and laminated acoustic glass, the ' . $car['model'] . ' treats every kilometre as a first-class journey. Comfort rating by our house: ' . $car['c'] . '/10.';
$luxuryMap = [
 'BMW'          => 'Crafted in Munich with fine Vernasca leather, open-pore wood and aluminium detailing — understated, technical, unmistakably German luxury.',
 'Mercedes-Benz'=> 'Manufaktur-grade materials, Nappa leather and the warm glow of 64-colour ambient lighting — luxury that soothes rather than shouts.',
 'Defender'     => 'Luxury with intent: durable Resist fabrics or Windsor leather, rubberised finishes and exposed structural details — elegance built to be used.',
 'Rolls-Royce'  => 'Hand-built at Goodwood over months, the finest hides and book-matched veneers on Earth, with a spiritual home of quietude. This is luxury as art.',
 'Porsche'      => 'Leather, Race-Tex and brushed aluminium arranged around the driver like a perfectly cut suit — Porsche luxury is precision you can touch.',
];
if ($isM) $lux = 'Merino leather, carbon-fibre trim and M-specific displays fuse race paddock focus with executive richness — the duality at the heart of every M car.';
else $lux = $luxuryMap[$car['brand']];

$related = array_values(array_filter($CARS, function($c) use ($car){ return $c['brand'] === $car['brand'] && $c['div'] === $car['div'] && $c['id'] !== $car['id']; }));
$related = array_slice($related, 0, 3);
$galleryCaps = ['Alternate Profile', 'Signature Detail', 'The Cabin'];
$flash = flash_get('enquiry');
?>

<section class="section" style="padding-top:clamp(36px,4vw,56px)">
  <div class="wrap">
    <p class="crumbs" style="color:var(--mut)"><a href="<?php echo e(app_url(['page' => 'home'])); ?>" style="color:var(--plum)">Home</a> / <a href="<?php echo e(app_url(['page' => 'collection'])); ?>" style="color:var(--plum)">Collection</a> / <b style="color:var(--ink)"><?php echo e($car['brand'] . ' ' . $car['model']); ?></b></p>

    <div class="car-hero mt-m">
      <div class="car-hero__media rise">
        <img src="<?php echo e($car['img']); ?>" alt="<?php echo e($brandLine . ' ' . $car['model']); ?> — hero photograph">
      </div>
      <div class="car-hero__panel rise-late">
        <p class="eyebrow"><?php echo e($brandLine); ?></p>
        <h1 class="h1" style="font-size:clamp(38px,4.2vw,58px)"><?php echo e($car['model']); ?><?php echo $car['variant'] ? ' <em class="it" style="font-size:.55em;color:var(--mut)">' . e($car['variant']) . '</em>' : ''; ?></h1>
        <?php if ($car['rcount']): ?>
        <p class="rating-line"><span class="stars"><?php echo stars($car['rating']); ?></span> <b><?php echo e(number_format($car['rating'], 1)); ?></b> · <a href="#reviews"><?php echo (int)$car['rcount']; ?> review<?php echo $car['rcount'] > 1 ? 's' : ''; ?></a></p>
        <?php endif; ?>
        <div style="display:flex;align-items:baseline;gap:18px;flex-wrap:wrap">
          <span class="price" style="font-size:26px"><?php echo e(fmt_price($car['price'])); ?></span>
          <span class="<?php echo e(avail_class($avail)); ?> pill--box"><?php echo e($avail); ?></span>
        </div>
        <p class="lede" style="font-size:14.5px"><?php echo e($car['blurb']); ?></p>
        <div class="chiprow">
          <span class="chip"><?php echo ico('gauge'); ?><?php echo e($car['power']); ?></span>
          <span class="chip"><?php echo ico('zap'); ?>0–100 · <?php echo e($car['accel']); ?></span>
          <span class="chip"><?php echo ico('clock'); ?><?php echo e($car['top']); ?></span>
          <span class="chip"><?php echo ico('users'); ?><?php echo e($car['seats']); ?> Seats</span>
          <span class="chip"><?php echo ico('fuel'); ?><?php echo e($car['fuel']); ?></span>
        </div>
        <div style="display:flex;gap:12px;flex-wrap:wrap;margin-top:6px;align-items:center">
          <a class="btn" href="<?php echo e(app_url(['page' => 'testdrive', 'car' => $car['id']])); ?>">Request Test Drive <?php echo ico('arrow'); ?></a>
          <a class="btn btn--o" href="#enquiry">Enquiry</a>
          <?php echo heart_form($car['id'], 'heart heart--inline ' . ($fav ? 'is-fav' : ''), $fav ? 'Saved in My Luxe Garage' : 'Save to My Luxe Garage', ico('heart')); ?>
        </div>
        <a class="link-arrow" href="<?php echo e(app_url(['page' => 'story', 'id' => $car['id']])); ?>">Explore the <?php echo e($car['model']); ?> Story <?php echo ico('arrow'); ?></a>
      </div>
    </div>

    <!-- specifications -->
    <div class="mt-l rise" style="margin-top:clamp(40px,5vw,64px)">
      <p class="eyebrow">Specifications</p>
      <div class="spec-grid mt-m">
        <div class="spec-cell"><i>Engine</i><b><?php echo e($car['engine']); ?></b></div>
        <div class="spec-cell"><i>Power</i><b><?php echo e($car['power']); ?></b></div>
        <div class="spec-cell"><i>Torque</i><b><?php echo e($car['torque']); ?></b></div>
        <div class="spec-cell"><i>0–100 km/h</i><b><?php echo e($car['accel']); ?></b></div>
        <div class="spec-cell"><i>Top Speed</i><b><?php echo e($car['top']); ?></b></div>
        <div class="spec-cell"><i>Transmission</i><b><?php echo e($car['gear']); ?></b></div>
        <div class="spec-cell"><i>Drivetrain</i><b><?php echo e($car['drive']); ?></b></div>
        <div class="spec-cell"><i>Fuel</i><b><?php echo e($car['fuel']); ?></b></div>
      </div>
    </div>

    <!-- character -->
    <div class="feat-grid" style="margin-top:clamp(44px,6vw,72px)">
      <div class="feat rise"><h4><?php echo ico('gauge'); ?> Performance</h4><p><?php echo e($perf); ?></p></div>
      <div class="feat rise"><h4><?php echo ico('gear'); ?> Technology</h4><p><?php echo e($tech); ?></p></div>
      <div class="feat rise"><h4><?php echo ico('users'); ?> Comfort</h4><p><?php echo e($comfort); ?></p></div>
      <div class="feat rise"><h4><?php echo ico('gem'); ?> Luxury</h4><p><?php echo e($lux); ?></p></div>
    </div>

    <!-- gallery -->
    <div class="gallery mt-l" style="margin-top:clamp(44px,6vw,72px)">
      <?php foreach ($car['g'] as $gi => $gimg): ?>
      <figure class="rise"><img src="<?php echo e($gimg); ?>" alt="<?php echo e($car['brand'] . ' ' . $car['model'] . ' — ' . ($galleryCaps[$gi] ?? 'Gallery')); ?>" loading="lazy"><figcaption><?php echo e(($galleryCaps[$gi] ?? 'Gallery')); ?></figcaption></figure>
      <?php endforeach; ?>
    </div>

    <!-- colours -->
    <div class="panel mt-l rise" style="margin-top:clamp(44px,6vw,72px)">
      <div class="head-row" style="margin-bottom:22px">
        <div><p class="eyebrow"><?php echo ico('swatch'); ?> &nbsp;Colour Availability</p><h3 class="h3 mt-s">Finishes for the <?php echo e($car['model']); ?></h3></div>
        <a class="link-arrow" href="<?php echo e(app_url(['page' => 'colour', 'car' => $car['id']])); ?>">Open in Colour Studio <?php echo ico('arrow'); ?></a>
      </div>
      <div class="swatches" style="gap:18px">
        <?php foreach ($car['col'] as $ci => $cc): ?>
        <a class="color-row" style="border:1px solid var(--line);padding:10px 18px 10px 10px;border-radius:60px;flex:0 1 auto" href="<?php echo e(app_url(['page' => 'colour', 'car' => $car['id'], 'c' => $ci])); ?>">
          <span class="swatch" style="--c:<?php echo e($cc[1]); ?>"></span>
          <span class="nm"><b><?php echo e($cc[0]); ?></b></span>
          <span class="<?php echo e(avail_class($cc[2])); ?>"></span>
        </a>
        <?php endforeach; ?>
      </div>
    </div>

    <!-- why this car -->
    <div class="why-panel rise" style="margin-top:clamp(44px,6vw,72px)">
      <div class="grid-why">
        <div>
          <p class="eyebrow">Why this car?</p>
          <h3 class="h3 mt-s">Made for the way <em class="it">you</em> move.</h3>
          <p class="lede mt-m" style="max-width:64ch"><?php echo e($car['why']); ?></p>
        </div>
        <ul class="why-list">
          <li><?php echo ico('check'); ?><span>Best suited to <b>&nbsp;<?php echo e(implode(' & ', array_slice($car['tags'], 0, 2))); ?>&nbsp;</b> lifestyles.</span></li>
          <li><?php echo ico('check'); ?><span>Performance <?php echo $car['p']; ?>/10 · Comfort <?php echo $car['c']; ?>/10 · Luxury <?php echo $car['l']; ?>/10, rated by our showroom specialists.</span></li>
          <li><?php echo ico('check'); ?><span>Currently <b>&nbsp;<?php echo e(strtolower($avail)); ?>&nbsp;</b> at LUXE MOTORS — reservation possible today.</span></li>
          <li><?php echo ico('check'); ?><span>Available in <?php echo count($car['col']); ?> curated finishes, shown in the Colour Studio.</span></li>
        </ul>
      </div>
    </div>

    <!-- EMI calculator (a plain GET form, calculated in PHP) -->
    <?php
    $down  = isset($_GET['down'])  ? max(0, (float)$_GET['down'])  : round($car['price'] * 0.2 / 100000, 1);
    $years = isset($_GET['years']) ? max(1, min(7, (int)$_GET['years'])) : 5;
    $rate  = isset($_GET['rate'])  ? max(1, min(20, (float)$_GET['rate'])) : 9.5;
    $loan  = max(0, $car['price'] - $down * 100000);
    $months = $years * 12;
    $r = $rate / 12 / 100;
    $emi = $loan > 0 ? $loan * $r * pow(1 + $r, $months) / (pow(1 + $r, $months) - 1) : 0;
    $payable = $emi * $months;
    ?>
    <div class="duo emi-block" id="emi">
      <div class="rise">
        <p class="eyebrow">Plan Your Purchase</p>
        <h3 class="h3 mt-s">EMI <em class="it">calculator</em></h3>
        <p class="lede mt-m">An indicative monthly instalment for the <?php echo e($car['model']); ?>. Final finance terms are confirmed by your bank.</p>
        <form method="get" action="<?php echo e(app_url(['page' => 'car', 'id' => $car['id']]) . '#emi'); ?>" class="emi-form">
          <div class="field"><label for="emi-down">Down payment (₹ Lakh)</label><input id="emi-down" name="down" type="number" step="0.1" min="0" value="<?php echo e($down); ?>"></div>
          <div class="form-row">
            <div class="field"><label for="emi-years">Tenure</label>
              <select id="emi-years" name="years"><?php for ($y = 1; $y <= 7; $y++): ?><option value="<?php echo $y; ?>"<?php echo $y === $years ? ' selected' : ''; ?>><?php echo $y; ?> year<?php echo $y > 1 ? 's' : ''; ?></option><?php endfor; ?></select></div>
            <div class="field"><label for="emi-rate">Interest (% a year)</label><input id="emi-rate" name="rate" type="number" step="0.1" min="1" max="20" value="<?php echo e($rate); ?>"></div>
          </div>
          <button class="btn btn--o btn--sm" type="submit">Calculate</button>
        </form>
      </div>
      <div class="panel panel--ivory rise-late emi-result">
        <p class="tiny">Monthly EMI</p>
        <p class="emi-big">₹ <?php echo number_format(round($emi)); ?></p>
        <div class="spec-grid emi-grid">
          <div class="spec-cell"><i>Loan amount</i><b><?php echo e(fmt_price($loan)); ?></b></div>
          <div class="spec-cell"><i>Total interest</i><b><?php echo e(fmt_price(max(0, $payable - $loan))); ?></b></div>
          <div class="spec-cell"><i>Total payable</i><b><?php echo e(fmt_price($payable)); ?></b></div>
          <div class="spec-cell"><i>Instalments</i><b><?php echo (int)$months; ?> months</b></div>
        </div>
      </div>
    </div>

    <!-- reviews -->
    <?php
    $reviews = car_reviews($car['row_id']);
    $mine = $user ? my_review($user['id'], $car['row_id']) : null;
    $flashR = flash_get('review');
    ?>
    <div class="reviews" id="reviews">
      <div class="head-row">
        <div><p class="eyebrow">Owner Voices</p><h3 class="h3 mt-s">Ratings &amp; <em class="it">reviews</em></h3></div>
        <?php if ($car['rcount']): ?><p class="rating-big"><span class="stars"><?php echo stars($car['rating']); ?></span> <b><?php echo e(number_format($car['rating'], 1)); ?></b> <i>from <?php echo (int)$car['rcount']; ?></i></p><?php endif; ?>
      </div>
      <?php if ($flashR): ?><div class="form-ok"><?php echo e($flashR); ?></div><?php endif; ?>
      <div class="duo reviews-grid">
        <div>
          <?php if (!$reviews): ?>
            <p class="small">No reviews yet. Be the first to share your experience of the <?php echo e($car['model']); ?>.</p>
          <?php else: foreach ($reviews as $rv): ?>
            <article class="review-card">
              <p class="stars"><?php echo stars($rv['rating']); ?></p>
              <p class="review-card__text">“<?php echo e($rv['comment']); ?>”</p>
              <p class="tiny"><?php echo e($rv['customer']); ?> · <?php echo e(fmt_date($rv['created_at'])); ?></p>
              <?php if ($rv['admin_reply']): ?><p class="reply-box"><b>LUXE MOTORS:</b> <?php echo e($rv['admin_reply']); ?></p><?php endif; ?>
            </article>
          <?php endforeach; endif; ?>
        </div>
        <div class="form-card">
          <?php if (!$user): ?>
            <h4 class="h3">Share your experience</h4>
            <p class="small mt-s">Please sign in to rate this motorcar.</p>
            <form method="post" action="<?php echo e(app_url(['page' => 'login'])); ?>" class="mt-m"><?php echo csrf_field(); ?><input type="hidden" name="form" value="go_login"><input type="hidden" name="return" value="car/<?php echo e($car['id']); ?>"><button class="btn btn--sm" type="submit">Sign in to review</button></form>
          <?php else: ?>
            <h4 class="h3"><?php echo $mine ? 'Update your review' : 'Write a review'; ?></h4>
            <?php if ($mine): ?><p class="small mt-s">Your review is currently <b><?php echo e($mine['status']); ?></b>. Saving again sends it for approval.</p><?php endif; ?>
            <form method="post" action="<?php echo e(app_url(['page' => 'car', 'id' => $car['id']]) . '#reviews'); ?>"><?php echo csrf_field(); ?>
              <input type="hidden" name="form" value="review">
              <div class="field"><label for="rv-rating">Your rating</label>
                <select id="rv-rating" name="rating">
                  <?php for ($n = 5; $n >= 1; $n--): ?><option value="<?php echo $n; ?>"<?php echo ($mine && (int)$mine['rating'] === $n) ? ' selected' : ''; ?>><?php echo stars($n) . ' — ' . ['', 'Poor', 'Fair', 'Good', 'Very good', 'Excellent'][$n]; ?></option><?php endfor; ?>
                </select></div>
              <div class="field"><label for="rv-comment">Your comment</label><textarea id="rv-comment" name="comment" required maxlength="600" placeholder="What did you like? How was the drive?"><?php echo e($mine['comment'] ?? ''); ?></textarea></div>
              <button class="btn btn--block" type="submit">Submit review</button>
            </form>
          <?php endif; ?>
        </div>
      </div>
    </div>

    <!-- enquiry -->
    <div class="duo mt-l" style="margin-top:clamp(44px,6vw,72px)" id="enquiry">
      <div class="rise">
        <p class="eyebrow">Booking Enquiry</p>
        <h3 class="h3 mt-s">Enquire about the <?php echo e($car['model']); ?></h3>
        <p class="lede mt-m">Pricing guidance, financing, trade-in valuation or a private viewing — our concierge replies personally within one working day.</p>
        <div class="panel panel--ivory mt-l">
          <p style="font-size:13.5px;line-height:2"><b><?php echo e($brandLine . ' ' . $car['model'] . ' ' . $car['variant']); ?></b><br><?php echo e(fmt_price($car['price'])); ?> ex-showroom · <?php echo e($avail); ?></p>
          <hr class="hr" style="margin-block:16px">
          <p class="tiny">Concierge · +91 98765 42000 · concierge@luxemotors.in</p>
        </div>
      </div>
      <div class="form-card rise-late">
        <?php if ($flash): ?><div class="form-ok"><?php echo e($flash); ?></div><?php endif; ?>
        <?php if (!empty($ENG_ERRS)): ?><div class="form-err"><?php echo implode('<br>', array_map('e', $ENG_ERRS)); ?></div><?php endif; ?>
        <form method="post" action="<?php echo e(app_url(['page' => 'car', 'id' => $car['id']]) . '#enquiry'); ?>"><?php echo csrf_field(); ?>
          <input type="hidden" name="form" value="enquiry">
          <div class="field"><label for="en-name">Full Name <i>*</i></label><input id="en-name" name="name" type="text" required maxlength="60" value="<?php echo e($ENG_OLD['name'] ?? ($user['name'] ?? '')); ?>"></div>
          <div class="field"><label for="en-email">Email Address <i>*</i></label><input id="en-email" name="email" type="email" required maxlength="80" value="<?php echo e($ENG_OLD['email'] ?? ($user['email'] ?? '')); ?>"></div>
          <div class="field"><label for="en-msg">Your Message <i>*</i></label><textarea id="en-msg" name="message" required maxlength="600" placeholder="I would like to know more about the <?php echo e($car['brand'] . ' ' . $car['model']); ?>…"><?php echo e($ENG_OLD['message'] ?? ''); ?></textarea></div>
          <button class="btn btn--block" type="submit">Send Enquiry <?php echo ico('arrow'); ?></button>
          <p class="note-line">Our concierge replies within one working day — you can follow the reply on your dashboard.</p>
        </form>
      </div>
    </div>

    <?php if ($related): ?>
    <div class="head-row" style="margin-top:clamp(56px,7vw,96px)">
      <div><p class="eyebrow">Continue Exploring</p><h2 class="h2 mt-s">More from <em class="it"><?php echo e($brandLine); ?></em></h2></div>
    </div>
    <div class="grid grid-3">
      <?php foreach ($related as $rc) car_card($rc); ?>
    </div>
    <?php endif; ?>
  </div>
</section>
