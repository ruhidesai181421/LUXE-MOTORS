<?php
/* LUXE MOTORS — Collection (editorial lead + grid) */
$TITLE = 'The Collection';
$brand = $_GET['brand'] ?? 'All';
$tabs = ['All', 'BMW', 'BMW M', 'Mercedes-Benz', 'Defender', 'Rolls-Royce', 'Porsche'];
if (!in_array($brand, $tabs, true)) $brand = 'All';

function passes_filter($car, $brand){
    if ($brand === 'All') return true;
    if ($brand === 'BMW') return $car['brand'] === 'BMW' && $car['div'] === '';
    if ($brand === 'BMW M') return $car['brand'] === 'BMW' && $car['div'] === 'M';
    return $car['brand'] === $brand;
}
$list = array_values(array_filter($CARS, function($c) use ($brand){ return passes_filter($c, $brand); }));
$lead = $list[0]; $rest = array_slice($list, 1);
$flash = flash_get('garage');
$leadBrandLine = $lead['div'] === 'M' ? 'BMW · M Performance' : $lead['brand'];
$leadFav = is_fav($lead['id']);
$heroImg = $brand === 'BMW M' ? px(30166138, 1900, 900) : ($brand === 'Rolls-Royce' ? $W['cullinan_fr'] : ($brand === 'Porsche' ? $W['p911'] : ($brand === 'Defender' ? px(19721324, 1200, 800) : ($brand === 'Mercedes-Benz' ? px(35417660, 1900, 900) : px(9460614, 1900, 900)))));
?>

<section class="page-hero">
  <img src="<?php echo e($heroImg); ?>" alt="<?php echo e($brand === 'All' ? 'Luxe Motors collection' : $brand . ' collection'); ?>">
  <div class="wrap">
    <p class="crumbs"><a href="<?php echo e(app_url(['page' => 'home'])); ?>">Home</a> &nbsp;/&nbsp; <b>Collection</b></p>
    <h1 class="h1"><?php echo $brand === 'All' ? 'The <em class="it">Collection</em>' : '<em class="it">' . e($brand) . '</em>'; ?></h1>
    <p class="lede lede--light mt-s"><?php echo $brand === 'All' ? 'Twenty-seven motorcars across five marques — each selected for presence, provenance and poise.' : count($list) . ' motorcars from ' . e($brand) . ', curated by house specialists.'; ?></p>
  </div>
</section>

<section class="section">
  <div class="wrap">
    <?php if ($flash): ?><div class="form-ok"><?php echo e($flash); ?></div><?php endif; ?>
    <div class="filterbar rise">
      <?php foreach ($tabs as $t):
        $n = count(array_filter($CARS, function($c) use ($t){ return passes_filter($c, $t); })); ?>
        <a class="fchip <?php echo $brand === $t ? 'on' : ''; ?>" href="<?php echo e(app_url($t === 'All' ? ['page' => 'collection'] : ['page' => 'collection', 'brand' => $t])); ?>"><?php echo e($t); ?> · <?php echo $n; ?></a>
      <?php endforeach; ?>
    </div>

    <!-- featured lead (editorial) -->
    <article class="lead-feature rise">
      <a class="lf-media" href="<?php echo e(app_url(['page' => 'car', 'id' => $lead['id']])); ?>">
        <img src="<?php echo e($lead['img']); ?>" alt="<?php echo e($leadBrandLine . ' ' . $lead['model']); ?> — featured lead" loading="lazy">
        <span class="car-card__tag"><?php echo $brand === 'All' ? 'Collection Lead' : e($brand) . ' Lead'; ?></span>
        <span class="heart <?php echo $leadFav ? 'is-fav' : ''; ?>" style="pointer-events:none"><?php echo ico('heart'); ?></span>
      </a>
      <div class="lf-body">
        <p class="eyebrow"><?php echo e($leadBrandLine); ?></p>
        <h2 class="h2" style="font-size:clamp(30px,3.4vw,44px)"><?php echo e($lead['model']); ?> <em class="it" style="font-size:.6em;color:var(--mut)"><?php echo e($lead['variant']); ?></em></h2>
        <p class="lede" style="font-size:14.5px"><?php echo e($lead['blurb']); ?></p>
        <div class="chiprow">
          <span class="chip"><?php echo ico('gauge'); ?><?php echo e($lead['power']); ?></span>
          <span class="chip"><?php echo ico('zap'); ?><?php echo e($lead['accel']); ?></span>
          <span class="chip"><?php echo ico('users'); ?><?php echo e($lead['seats']); ?> Seats</span>
          <span class="chip"><?php echo ico('fuel'); ?><?php echo e($lead['fuel']); ?></span>
        </div>
        <div class="lf-colours">
          <?php foreach ($lead['col'] as $cc): ?><span class="swatch" style="--c:<?php echo e($cc[1]); ?>" title="<?php echo e($cc[0] . ' · ' . $cc[2]); ?>"></span><?php endforeach; ?>
          <span class="tiny"><?php echo count($lead['col']); ?> finishes</span>
        </div>
        <div style="display:flex;align-items:center;justify-content:space-between;gap:16px;flex-wrap:wrap;margin-top:auto;padding-top:18px;border-top:1px solid var(--line)">
          <span class="price" style="font-size:24px"><?php echo e(fmt_price($lead['price'])); ?><i>ex-showroom</i></span>
          <span class="<?php echo e(avail_class(avail_of($lead))); ?> pill--box"><?php echo e(avail_of($lead)); ?></span>
        </div>
        <div style="display:flex;gap:12px;align-items:center;flex-wrap:wrap">
          <a class="btn" href="<?php echo e(app_url(['page' => 'car', 'id' => $lead['id']])); ?>">View Details <?php echo ico('arrow'); ?></a>
          <?php echo heart_form($lead['id'], 'heart heart--inline ' . ($leadFav ? 'is-fav' : ''), $leadFav ? 'Saved in My Luxe Garage' : 'Save to My Luxe Garage', ico('heart')); ?>
        </div>
      </div>
    </article>

    <!-- the grid -->
    <div class="grid grid-cars">
      <?php foreach ($rest as $car) car_card($car); ?>
    </div>

    <div class="panel panel--dark mt-l rise" style="display:flex;flex-wrap:wrap;gap:26px;align-items:center;justify-content:space-between;margin-top:clamp(44px,6vw,80px)">
      <div>
        <h3 class="h3">Cannot decide between <em class="it">masterpieces?</em></h3>
        <p class="lede lede--light mt-s" style="max-width:52ch">Let Luxe Match shortlist the two or three motorcars most aligned with your life — no guesswork, only reasoning.</p>
      </div>
      <a class="btn btn--w" href="<?php echo e(app_url(['page' => 'match'])); ?>">Try Luxe Match <?php echo ico('arrow'); ?></a>
    </div>
  </div>
</section>
