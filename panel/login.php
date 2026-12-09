<?php
/* Admin login page. Checks the `admins` table.
   Five wrong passwords lock this browser for 10 minutes. */
$err = '';
$email = '';
if (($_POST['form'] ?? '') === 'admin_login'){
    $email = strtolower(trim($_POST['email'] ?? ''));
    if (!throttle_ok('admin')){
        $err = 'Too many wrong attempts. Please wait 10 minutes and try again.';
    } else {
        $row = db_row("SELECT * FROM admins WHERE email = ?", 's', [$email]);
        if ($row && password_verify((string)($_POST['password'] ?? ''), $row['password'])){
            throttle_reset('admin');
            session_regenerate_id(true);                       /* new session id after login */
            $_SESSION['admin_id'] = (int)$row['id'];
            $_SESSION['admin_seen'] = time();
            db_exec("INSERT INTO activity_log (admin_name, action) VALUES (?, ?)", 'ss', [$row['name'], 'Signed in to the admin panel']);
            $after = $_SESSION['admin_after'] ?? '';
            unset($_SESSION['admin_after']);
            redirect_to($after !== '' ? $after : admin_url());
        }
        throttle_fail('admin');
        $err = 'The email or password is not correct.';
    }
}
$flashErr = flash_get('admin_err');
?><!DOCTYPE html>
<html lang="en"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin Sign-in · LUXE MOTORS</title>
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,500;0,600;1,500&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?php echo e(asset('style.css')); ?>">
<link rel="stylesheet" href="<?php echo e(asset('admin.css')); ?>">
</head><body class="adm-login">
  <main class="adm-login__card">
    <div class="logo-mark logo-mark--center"><span>LM</span></div>
    <p class="eyebrow eyebrow--c">Showroom Staff</p>
    <h1 class="h2 mt-s center">Admin <em class="it">sign-in</em></h1>
    <?php if ($flashErr): ?><div class="form-err mt-m"><?php echo e($flashErr); ?></div><?php endif; ?>
    <?php if ($err): ?><div class="form-err mt-m"><?php echo e($err); ?></div><?php endif; ?>
    <form method="post" action="<?php echo e(admin_url(['tab' => 'login'])); ?>" class="mt-l"><?php echo csrf_field(); ?>
      <input type="hidden" name="form" value="admin_login">
      <div class="field"><label for="ad-email">Email</label><input id="ad-email" name="email" type="email" required value="<?php echo e($email); ?>" autocomplete="username"></div>
      <div class="field"><label for="ad-pass">Password</label><input id="ad-pass" name="password" type="password" required autocomplete="current-password"></div>
      <button class="btn btn--block" type="submit">Sign in <?php echo ico('arrow'); ?></button>
    </form>
    <p class="small mt-m center"><a href="<?php echo e(app_url(['page' => 'home'])); ?>" class="link-plum">← Back to the website</a></p>
  </main>
</body></html>
