<?php
/* LUXE MOTORS — My Luxe Garage */
$TITLE = 'My Luxe Garage';
$favIds = favs();
$cars = array_values(array_filter(array_map('car_by_id', $favIds)));
$flash = flash_get('garage');
$total = 0; foreach ($cars as $c) $total += $c['price'];
?>

<section class="page-hero">
  <img src="<?php echo e(px(7387470, 1900, 900)); ?>" alt="White performance car inside a Munich showroom">
  <div class="wrap">
    <p class="crumbs"><a href="<?php echo e(app_url(['page' => 'home'])); ?>">Home</a> &nbsp;/&nbsp; <b>My Luxe Garage</b></p>
    <h1 class="h1">My Luxe <em class="it">Garage</em></h1>
    <p class="lede lede--light mt-s">Your personal dream garage — every motorcar you heart is kept here, ready whenever you are.</p>
  </div>
</section>

<section class="section">
  <div class="wrap">
    <?php if ($flash): ?><div class="form-ok"><?php echo e($flash); ?></div><?php endif; ?>

    <?php if (empty($cars)): ?>
    <div class="empty rise">
      <div class="heart-big"><?php echo ico('heart'); ?></div>
      <p class="eyebrow eyebrow--c">Empty Bay</p>
      <h2 class="h2 mt-s">Your luxury garage is <em class="it">waiting.</em></h2>
      <p class="lede mt-m" style="margin-inline:auto;max-width:52ch">Every masterpiece deserves an admirer. Wander the collection, tap the heart on the machines that move you, and they will be kept here — polished and ready.</p>
      <div class="mt-l" style="display:flex;gap:14px;justify-content:center;flex-wrap:wrap">
        <a class="btn" href="<?php echo e(app_url(['page' => 'collection'])); ?>">Explore the Collection <?php echo ico('arrow'); ?></a>
        <a class="btn btn--o" href="<?php echo e(app_url(['page' => 'match'])); ?>">Try Luxe Match</a>
      </div>
    </div>
    <?php else: ?>
    <div class="head-row rise">
      <div>
        <p class="eyebrow"><?php echo count($cars); ?> motorcar<?php echo count($cars) !== 1 ? 's' : ''; ?> saved</p>
        <h2 class="h2 mt-s">Collection value <em class="it"><?php echo e(fmt_price($total)); ?></em></h2>
      </div>
      <a class="link-arrow" href="<?php echo e(app_url(['page' => 'collection'])); ?>">Add more from the showroom <?php echo ico('arrow'); ?></a>
    </div>
    <div class="grid grid-cars">
      <?php foreach ($cars as $car):
        $brandLine = $car['div'] === 'M' ? 'BMW · M Performance' : $car['brand'];
        $link = app_url(['page' => 'car', 'id' => $car['id']]);
      ?>
      <article class="car-card rise">
        <a class="car-card__media" href="<?php echo e($link); ?>">
          <img src="<?php echo e($car['img']); ?>" alt="<?php echo e($brandLine . ' ' . $car['model']); ?> saved in My Luxe Garage" loading="lazy">
          <span class="car-card__tag">Saved</span>
        </a>
        <span class="heart is-fav" style="cursor:default"><?php echo ico('heart'); ?></span>
        <div class="car-card__body">
          <span class="car-card__brand"><?php echo e($brandLine); ?></span>
          <h3 class="car-card__name"><a href="<?php echo e($link); ?>"><?php echo e($car['model']); ?> <span class="it" style="color:var(--mut);font-size:.72em"><?php echo e($car['variant']); ?></span></a></h3>
          <p class="car-card__spec"><?php echo e($car['power']); ?> · <?php echo e($car['accel']); ?> to 100 · <?php echo e($car['seats']); ?> seats · <?php echo e($car['fuel']); ?></p>
          <div class="car-card__row"><span class="price"><?php echo e(fmt_price($car['price'])); ?><i>ex-showroom</i></span><span class="<?php echo e(avail_class(avail_of($car))); ?>"><?php echo e(avail_of($car)); ?></span></div>
          <div class="car-card__foot" style="gap:10px">
            <a class="link-arrow" href="<?php echo e($link); ?>">View Details <?php echo ico('arrow'); ?></a>
            <?php echo heart_form($car['id'], 'tact', 'Remove from My Luxe Garage', 'Remove from Garage'); ?>
          </div>
        </div>
      </article>
      <?php endforeach; ?>
    </div>
    <div class="panel panel--ivory mt-l rise" style="display:flex;flex-wrap:wrap;gap:22px;align-items:center;justify-content:space-between">
      <div>
        <h3 class="h3">Shall we make one of these <em class="it">real?</em></h3>
        <p class="lede mt-s" style="max-width:52ch">Book a private test drive on any saved motorcar — our concierge prepares it before you arrive.</p>
      </div>
      <a class="btn" href="<?php echo e(app_url(['page' => 'testdrive'])); ?>">Request a Test Drive <?php echo ico('arrow'); ?></a>
    </div>
    <?php endif; ?>
  </div>
</section>
