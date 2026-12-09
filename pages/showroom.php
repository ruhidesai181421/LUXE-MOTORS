<?php
/* LUXE MOTORS — Virtual Luxury Showroom (CSS 3D depth zones) */
$TITLE = 'Virtual Showroom';
?>

<section class="page-hero">
  <img src="<?php echo e($W['phantom']); ?>" alt="Rolls-Royce Phantom extended wheelbase in the luxury lounge">
  <div class="wrap">
    <p class="crumbs"><a href="<?php echo e(app_url(['page' => 'home'])); ?>">Home</a> &nbsp;/&nbsp; <b>Virtual Showroom</b></p>
    <h1 class="h1">The Virtual <em class="it">Showroom</em></h1>
    <p class="lede lede--light mt-s">Five zones under one glass roof — scroll and the hall tilts open, zone by zone.</p>
  </div>
</section>

<section class="section">
  <div class="wrap zone3d">
    <?php foreach ($ZONES as $zi => $z): ?>
    <a class="zone rise" href="<?php echo e(app_url($z['filter'])); ?>">
      <img src="<?php echo e($z['img']); ?>" alt="<?php echo e($z['name']); ?> at LUXE MOTORS" loading="lazy">
      <span class="zone__chip">Zone 0<?php echo $zi + 1; ?></span>
      <div class="zone__in">
        <div style="max-width:640px">
          <p class="eyebrow eyebrow--light">Zone 0<?php echo $zi + 1; ?></p>
          <h2 class="h2 mt-s"><?php echo e($z['name']); ?></h2>
          <p class="lede mt-s"><?php echo e($z['copy']); ?></p>
          <div class="zone__models" style="margin-top:18px">
            <?php foreach ($z['models'] as $m): ?><span><?php echo e($m); ?></span><?php endforeach; ?>
          </div>
        </div>
        <span class="btile__go" style="width:56px;height:56px"><?php echo ico('arrow'); ?></span>
      </div>
    </a>
    <?php endforeach; ?>

    <div class="panel panel--ivory rise" style="margin-top:clamp(30px,4vw,48px);display:flex;flex-wrap:wrap;gap:22px;align-items:center;justify-content:space-between">
      <div>
        <p class="eyebrow">Beyond the glass</p>
        <h3 class="h3 mt-s">Prefer the full <em class="it">catalogue?</em></h3>
      </div>
      <a class="btn" href="<?php echo e(app_url(['page' => 'collection'])); ?>">Open the Collection <?php echo ico('arrow'); ?></a>
    </div>
  </div>
</section>
