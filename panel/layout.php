<?php
/* Admin layout: sidebar + top bar + the tab content.
   Variables: $ADMIN, $TABS, $tab, $CONTENT */
$counts = sidebar_counts();
$flash = flash_get('admin');
$flashErr = flash_get('admin_err');
?><!DOCTYPE html>
<html lang="en"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?php echo e($TABS[$tab][0]); ?> · Admin · LUXE MOTORS</title>
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,500;0,600;1,500&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?php echo e(asset('style.css')); ?>">
<link rel="stylesheet" href="<?php echo e(asset('admin.css')); ?>">
</head><body class="adm">
<div class="adm-shell">

  <aside class="adm-side">
    <a class="logo" href="<?php echo e(admin_url()); ?>">
      <span class="logo-mark logo-mark--light"><span>LM</span></span>
      <span class="logo-text logo-text--light"><b>LUXE MOTORS</b><i>ADMIN PANEL</i></span>
    </a>
    <nav class="adm-nav" aria-label="Admin menu">
      <?php foreach ($TABS as $key => $t): ?>
        <a<?php echo $tab === $key ? ' class="on"' : ''; ?> href="<?php echo e(admin_url(['tab' => $key])); ?>">
          <?php echo ico($t[1]); ?><span><?php echo e($t[0]); ?></span>
          <?php if (!empty($counts[$key])): ?><b class="adm-count"><?php echo (int)$counts[$key]; ?></b><?php endif; ?>
        </a>
      <?php endforeach; ?>
    </nav>
    <div class="adm-side__foot">
      <p class="tiny">Signed in as</p>
      <p><b><?php echo e($ADMIN['name']); ?></b></p>
      <p class="small"><?php echo e($ADMIN['email']); ?></p>
    </div>
  </aside>

  <div class="adm-main">
    <header class="adm-top">
      <h1 class="adm-top__title"><?php echo e($TABS[$tab][0]); ?></h1>
      <div class="adm-top__btns">
        <a class="btn btn--o btn--sm" href="<?php echo e(app_url(['page' => 'home'])); ?>" target="_blank" rel="noopener">View website</a>
        <form method="post" action="<?php echo e(admin_url()); ?>" class="inline-form"><?php echo csrf_field(); ?><input type="hidden" name="form" value="admin_logout"><button class="btn btn--sm" type="submit">Logout</button></form>
      </div>
    </header>
    <div class="adm-body">
      <?php if ($flash): ?><div class="form-ok"><?php echo e($flash); ?></div><?php endif; ?>
      <?php if ($flashErr): ?><div class="form-err"><?php echo e($flashErr); ?></div><?php endif; ?>
      <?php echo $CONTENT; ?>
    </div>
  </div>

</div>
</body></html>
