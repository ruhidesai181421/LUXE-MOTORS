<?php
/* LUXE MOTORS — Register: creates a customer in the `users` table. */
$TITLE = 'Register';
$ERRS = [];
$OLD = ['name' => '', 'email' => '', 'contact' => '', 'city' => ''];

if (($_POST['form'] ?? '') === 'register'){
    $OLD['name']    = trim($_POST['name'] ?? '');
    $OLD['email']   = strtolower(trim($_POST['email'] ?? ''));
    $OLD['contact'] = trim($_POST['contact'] ?? '');
    $OLD['city']    = trim($_POST['city'] ?? '');
    $pass  = (string)($_POST['password'] ?? '');
    $pass2 = (string)($_POST['confirm'] ?? '');

    if (strlen($OLD['name']) < 2) $ERRS[] = 'Please share your full name.';
    if (!filter_var($OLD['email'], FILTER_VALIDATE_EMAIL)) $ERRS[] = 'Please enter a valid email address.';
    elseif (user_by_email($OLD['email'])) $ERRS[] = 'This email is already registered — please sign in instead.';
    if ($OLD['contact'] !== '' && !preg_match('/^[0-9+\-\s]{8,16}$/', $OLD['contact'])) $ERRS[] = 'Please enter a valid contact number.';
    if (strlen($pass) < 6) $ERRS[] = 'Password must be at least 6 characters.';
    if ($pass !== $pass2) $ERRS[] = 'Passwords do not match.';

    if (!$ERRS){
        $newId = customer_register($OLD['name'], $OLD['email'], $OLD['contact'], $OLD['city'], $pass);
        if ($newId > 0){
            session_regenerate_id(true);
            $_SESSION['user_id'] = $newId;
            $_SESSION['user_seen'] = time();
            sync_favs($newId);
            flash_set('auth', 'Welcome to LUXE MOTORS, ' . explode(' ', $OLD['name'])[0] . ' — your account is ready.');
            redirect_to(take_target(app_url(['page' => 'dashboard'])));
        }
        $ERRS[] = 'Could not create the account right now. Please try again.';
    }
}
?>

<section class="auth">
  <div class="auth__side">
    <img src="<?php echo e(px(30166138, 1000, 1300)); ?>" alt="Black BMW M4 on a rainy London street">
    <div class="in">
      <p class="eyebrow eyebrow--light">Membership</p>
      <h1 class="h1 mt-s" style="font-size:clamp(34px,4.6vw,56px)">Join the<br><em class="it">house.</em></h1>
      <p class="lede lede--light mt-m">One account for your garage, your test drives, your enquiries and your Luxe Match profile.</p>
    </div>
  </div>
  <div class="auth__form">
    <div class="box">
      <p class="eyebrow">Create Account</p>
      <h2 class="h2 mt-s">Your Luxe <em class="it">membership.</em></h2>
      <div class="mt-l">
        <?php if ($ERRS): ?><div class="form-err"><?php echo implode('<br>', array_map('e', $ERRS)); ?></div><?php endif; ?>
        <form method="post" action="<?php echo e(app_url(['page' => 'register'])); ?>"><?php echo csrf_field(); ?>
          <input type="hidden" name="form" value="register">
          <div class="field"><label for="rg-name">Full Name</label><input id="rg-name" name="name" type="text" required maxlength="60" value="<?php echo e($OLD['name']); ?>"></div>
          <div class="field"><label for="rg-email">Email Address</label><input id="rg-email" name="email" type="email" required maxlength="80" value="<?php echo e($OLD['email']); ?>" autocomplete="username"></div>
          <div class="field"><label for="rg-contact">Contact Number</label><input id="rg-contact" name="contact" type="tel" maxlength="16" placeholder="+91 98XXX XXXXX" value="<?php echo e($OLD['contact']); ?>" autocomplete="tel"></div>
          <div class="field"><label for="rg-city">City</label><input id="rg-city" name="city" type="text" maxlength="40" placeholder="e.g. Ahmedabad" value="<?php echo e($OLD['city']); ?>"></div>
          <div class="form-row">
            <div class="field"><label for="rg-pass">Password <span class="hint">(min 6)</span></label><input id="rg-pass" name="password" type="password" required minlength="6" maxlength="60" autocomplete="new-password"></div>
            <div class="field"><label for="rg-conf">Confirm Password</label><input id="rg-conf" name="confirm" type="password" required minlength="6" maxlength="60" autocomplete="new-password"></div>
          </div>
          <button class="btn btn--block" type="submit">Create My Account <?php echo ico('arrow'); ?></button>
        </form>
        <p class="note-line">Your details are used only to personalise your LUXE MOTORS experience.</p>
        <p class="small mt-m">Already a member? <a href="<?php echo e(app_url(['page' => 'login'])); ?>" class="link-plum">Sign in →</a></p>
      </div>
    </div>
  </div>
</section>
