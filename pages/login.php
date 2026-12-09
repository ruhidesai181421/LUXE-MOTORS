<?php
/* LUXE MOTORS — Customer login.
   Checks the email and password against the `users` table.
   Where to go afterwards is kept in the session ($_SESSION['after_login']), never in the web address. */
$TITLE = 'Login';
send_security_headers(true);

/* a "Sign in" button on another page posts here: remember that page, then show a clean /login */
if (($_POST['form'] ?? '') === 'go_login'){
    remember_target($_POST['return'] ?? '');
    redirect_to(app_url(['page' => 'login']));
}

$ERR = null;
$OLD_EMAIL = trim($_POST['email'] ?? '');
if (($_POST['form'] ?? '') === 'login'){
    if (!throttle_ok('user')){
        $ERR = 'Too many wrong attempts. Please wait 10 minutes and try again.';
    } else {
        $result = customer_login(strtolower(trim($_POST['email'] ?? '')), (string)($_POST['password'] ?? ''));
        if ($result === 'ok'){
            throttle_reset('user');
            flash_set('auth', 'Welcome back, ' . current_user()['name'] . '.');
            redirect_to(take_target(app_url(['page' => 'dashboard'])));
        }
        throttle_fail('user');
        $ERR = ($result === 'blocked')
            ? 'This account has been blocked. Please contact the showroom.'
            : 'Those credentials do not match our records. Please try again or register.';
    }
}
?>

<section class="auth">
  <div class="auth__side">
    <img src="<?php echo e(px(35417660, 1000, 1300)); ?>" alt="Mercedes-Benz luxury sedan inside a dim private garage">
    <div class="in">
      <p class="eyebrow eyebrow--light">Members</p>
      <h1 class="h1 mt-s" style="font-size:clamp(34px,4.6vw,56px)">Welcome<br><em class="it">back.</em></h1>
      <p class="lede lede--light mt-m">Sign in to open your garage, review your test drives and pick up exactly where you left your shortlist.</p>
    </div>
  </div>
  <div class="auth__form">
    <div class="box">
      <p class="eyebrow">Sign In</p>
      <h2 class="h2 mt-s">Your Luxe <em class="it">account.</em></h2>
      <div class="mt-l">
        <?php $f = flash_get('auth'); if ($f): ?><div class="form-ok"><?php echo e($f); ?></div><?php endif; ?>
        <?php if ($ERR): ?><div class="form-err"><?php echo e($ERR); ?></div><?php endif; ?>
        <form method="post" action="<?php echo e(app_url(['page' => 'login'])); ?>"><?php echo csrf_field(); ?>
          <input type="hidden" name="form" value="login">
          <div class="field"><label for="li-email">Email Address</label><input id="li-email" name="email" type="email" required maxlength="80" value="<?php echo e($OLD_EMAIL); ?>" autocomplete="username"></div>
          <div class="field"><label for="li-pass">Password</label><input id="li-pass" name="password" type="password" required maxlength="60" autocomplete="current-password"></div>
          <button class="btn btn--block" type="submit">Sign In <?php echo ico('arrow'); ?></button>
        </form>
        <p class="small mt-m">New to LUXE MOTORS? <a href="<?php echo e(app_url(['page' => 'register'])); ?>" class="link-plum">Create an account →</a></p>
        <p class="small mt-s">Showroom staff? <a href="<?php echo e(app_url(['page' => 'admin'])); ?>" class="link-plum">Admin sign-in →</a></p>
      </div>
    </div>
  </div>
</section>
