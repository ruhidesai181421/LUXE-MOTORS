<?php
/* LUXE MOTORS — About */
$TITLE = 'About';

$ERRS = []; $me0 = current_user();
$OLD = ['name' => $me0['name'] ?? '', 'email' => $me0['email'] ?? '', 'subject' => 'General Enquiry', 'message' => ''];
if (($_POST['form'] ?? '') === 'about_enquiry'){
    $OLD['name'] = trim($_POST['name'] ?? '');
    $OLD['email'] = trim($_POST['email'] ?? '');
    $OLD['subject'] = trim($_POST['subject'] ?? 'General Enquiry');
    $OLD['message'] = trim($_POST['message'] ?? '');
    if (strlen($OLD['name']) < 2) $ERRS[] = 'Please share your full name.';
    if (!filter_var($OLD['email'], FILTER_VALIDATE_EMAIL)) $ERRS[] = 'Please enter a valid email address.';
    if (strlen($OLD['message']) < 5) $ERRS[] = 'Please write a short message.';
    if (!$ERRS){
        $me = current_user();
        enquiry_add($me['id'] ?? null, $OLD['name'], $OLD['email'], $OLD['subject'], $OLD['message']);
        flash_set('about', 'Thank you, ' . $OLD['name'] . '. Your enquiry has been received — our concierge replies within one working day.');
        header('Location: ' . app_url(['page' => 'about']) . '#enquiry'); exit;
    }
}
$flashA = flash_get('about');
?>

<section class="page-hero">
  <img src="<?php echo e(px(20123634, 1900, 900)); ?>" alt="Mercedes-Benz S-Class inside the LUXE MOTORS showroom">
  <div class="wrap">
    <p class="crumbs"><a href="<?php echo e(app_url(['page' => 'home'])); ?>">Home</a> &nbsp;/&nbsp; <b>About</b></p>
    <h1 class="h1">The House of <em class="it">Luxe.</em></h1>
    <p class="lede lede--light mt-s">A showroom built on a simple belief: extraordinary motorcars deserve an extraordinary presentation.</p>
  </div>
</section>

<section class="section">
  <div class="wrap">
    <div class="split">
      <div class="rise">
        <p class="eyebrow">Our Story</p>
        <h2 class="h2 mt-s">Founded on taste,<br>run on <em class="it">trust.</em></h2>
        <p class="lede mt-m">LUXE MOTORS began as a study in taste — five marques, twenty-seven motorcars, and an insistence that a buying journey should feel as considered as the machines themselves. Today the house pairs a physical gallery with this digital showroom: a place to wander the collection, match yourself to the right car, paint it in your colour, and park it in a garage that is entirely your own.</p>
        <p class="lede mt-m">Everything you see is deliberately transparent — real photographs, real specifications, honest availability, and a recommendation that always comes with its reasons.</p>
        <div class="stats-inline">
          <div><b><?php echo count($CARS); ?></b><span>Motorcars</span></div>
          <div><b>5</b><span>Marques</span></div>
          <div><b>5</b><span>Showroom Zones</span></div>
          <div><b>0</b><span>Lines of JavaScript</span></div>
        </div>
      </div>
      <div class="split__media rise-late">
        <img class="img-reveal" src="<?php echo e(px(34214700, 1000, 780)); ?>" alt="A Rolls-Royce admired by visitors at an outdoor luxury event" loading="lazy">
      </div>
    </div>

    <div class="grid grid-3" style="margin-top:clamp(56px,7vw,90px)">
      <div class="panel rise"><p class="eyebrow">I · Curation</p><h3 class="h3 mt-s" style="font-size:24px">Fewer, better <em class="it">cars.</em></h3><p class="lede mt-m" style="font-size:14px">We do not list hundreds of vehicles. We list the right twenty-seven — each with its own story page, gallery, finishes and reasoning.</p></div>
      <div class="panel rise"><p class="eyebrow">II · Service</p><h3 class="h3 mt-s" style="font-size:24px">Quietly <em class="it">attentive.</em></h3><p class="lede mt-m" style="font-size:14px">Unhurried private viewings, test drives arranged around your day, and a concierge who stays with you long after the keys change hands.</p></div>
      <div class="panel rise"><p class="eyebrow">III · Experience</p><h3 class="h3 mt-s" style="font-size:24px">Cinema, not <em class="it">clutter.</em></h3><p class="lede mt-m" style="font-size:14px">Whitespace, editorial type and slow considered motion. The interface stays quiet so the motorcars can speak.</p></div>
    </div>

    <div class="duo mt-l" style="margin-top:clamp(56px,7vw,90px);align-items:stretch">
      <div class="panel panel--dark rise" style="display:flex;flex-direction:column;gap:18px">
        <p class="eyebrow eyebrow--light">Visit the Gallery</p>
        <h3 class="h3">Showroom Boulevard <em class="it">27.</em></h3>
        <p class="lede lede--light">Showroom Boulevard 27, SG Highway,<br>Ahmedabad, Gujarat 380015</p>
        <div style="display:grid;gap:12px;margin-top:8px">
          <span style="display:flex;gap:12px;align-items:center;color:var(--ice);font-size:14px"><?php echo ico('clock'); ?> Monday – Saturday · 10:00 – 20:00 IST</span>
          <span style="display:flex;gap:12px;align-items:center;color:var(--ice);font-size:14px"><?php echo ico('phone'); ?> +91 98765 42000</span>
          <span style="display:flex;gap:12px;align-items:center;color:var(--ice);font-size:14px"><?php echo ico('mail'); ?> concierge@luxemotors.in</span>
          <span style="display:flex;gap:12px;align-items:center;color:var(--ice);font-size:14px"><?php echo ico('pin'); ?> Valet parking · private viewing lounge</span>
        </div>
        <a class="btn btn--w btn--sm" href="<?php echo e(app_url(['page' => 'testdrive'])); ?>" style="margin-top:auto;align-self:flex-start">Book a Visit <?php echo ico('arrow'); ?></a>
      </div>

      <div class="form-card rise-late" id="enquiry">
        <p class="eyebrow">Enquiry</p>
        <h3 class="h3 mt-s">Write to the <em class="it">concierge.</em></h3>
        <div class="mt-m">
          <?php if ($flashA): ?><div class="form-ok"><?php echo e($flashA); ?></div><?php endif; ?>
          <?php if ($ERRS): ?><div class="form-err"><?php echo implode('<br>', array_map('e', $ERRS)); ?></div><?php endif; ?>
          <form method="post" action="<?php echo e(app_url(['page' => 'about']) . '#enquiry'); ?>"><?php echo csrf_field(); ?>
            <input type="hidden" name="form" value="about_enquiry">
            <div class="form-row">
              <div class="field"><label for="ab-name">Full Name <i>*</i></label><input id="ab-name" name="name" type="text" required maxlength="60" value="<?php echo e($OLD['name']); ?>"></div>
              <div class="field"><label for="ab-email">Email <i>*</i></label><input id="ab-email" name="email" type="email" required maxlength="80" value="<?php echo e($OLD['email']); ?>"></div>
            </div>
            <div class="field">
              <label for="ab-sub">Subject</label>
              <select id="ab-sub" name="subject">
                <?php foreach (['General Enquiry','Valuation & Trade-In','Financing & Insurance','Corporate & Fleet','After-Sales Care'] as $s): ?>
                <option<?php echo $OLD['subject'] === $s ? ' selected' : ''; ?>><?php echo e($s); ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="field"><label for="ab-msg">Message <i>*</i></label><textarea id="ab-msg" name="message" required maxlength="600"><?php echo e($OLD['message']); ?></textarea></div>
            <button class="btn" type="submit" style="width:100%;justify-content:center">Send Enquiry <?php echo ico('arrow'); ?></button>
          </form>
        </div>
      </div>
    </div>

    <!-- developer credit -->
    <div class="panel panel--ivory rise" style="margin-top:clamp(50px,7vw,84px);text-align:center">
      <div class="logo-mark" style="margin:0 auto 22px"><span>LM</span></div>
      <p class="eyebrow eyebrow--c">Luxury Automotive</p>
      <h3 class="h3 mt-s" style="font-family:var(--serif)">Designed &amp; Developed by <em class="it" style="color:var(--plum)">Desai Ruhi &amp; Parmar Karishma</em></h3>
      <p class="small mt-m" style="max-width:62ch;margin-inline:auto;line-height:2">LUXE MOTORS — five marques, one showroom. BMW, Mercedes-Benz, Defender, Rolls-Royce and Porsche, presented the way they deserve to be.</p>
    </div>
  </div>
</section>
