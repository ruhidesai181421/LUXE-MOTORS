<?php
/* LUXE MOTORS — Colour Studio
   Selecting a finish changes the ACTUAL car photograph (per-colour
   photos from the car_colours table) — never CSS filters. */
$TITLE = 'Colour Studio';

$carId = preg_replace('/[^a-z0-9\-]/', '', $_GET['car'] ?? 'bmw-m4');
$car = car_by_id($carId) ?: car_by_id('bmw-m4');
$colCount = count($car['col']);
$ci = (int)($_GET['c'] ?? -1);
if ($ci < 0 || $ci >= $colCount){
    $ci = 0;
    foreach ($car['col'] as $k => $cc){ if ($cc[2] === 'In Stock'){ $ci = $k; break; } }
}
$sel = $car['col'][$ci];
$brandLine = $car['div'] === 'M' ? 'BMW · M Performance' : $car['brand'];
$imgs = col_imgs($car['id']);
$hasPhoto = isset($imgs[$sel[0]]);
$stageImg = $hasPhoto ? $imgs[$sel[0]] : $car['img'];
$photoCount = count($imgs);
$flagships = ['bmw-m4','mb-s-class','po-911','rr-cullinan','rr-ghost','def-110'];
?>

<section class="page-hero">
  <img src="<?php echo e(px(30448948, 1900, 900)); ?>" alt="Rain droplets on a deep-blue luxury car paint finish">
  <div class="wrap">
    <p class="crumbs"><a href="<?php echo e(app_url(['page' => 'home'])); ?>">Home</a> &nbsp;/&nbsp; <b>Colour Studio</b></p>
    <h1 class="h1">Colour <em class="it">Studio</em></h1>
    <p class="lede lede--light mt-s">Select a finish and the photograph itself changes — real per-colour photography, straight from the studio floor.</p>
  </div>
</section>

<section class="section">
  <div class="wrap">
    <!-- selector -->
    <div class="panel rise" style="display:flex;flex-wrap:wrap;gap:22px;align-items:flex-end;justify-content:space-between">
      <form method="get" action="<?php echo e(app_url(['page' => 'colour'])); ?>" style="display:flex;flex-wrap:wrap;gap:16px;align-items:flex-end">
        <div class="field" style="margin-bottom:0;min-width:min(320px,72vw)">
          <label for="studio-car">Select Motorcar</label>
          <select id="studio-car" name="car">
            <?php foreach ($CARS as $c): $lbl = ($c['div'] === 'M' ? 'BMW ' : $c['brand'] . ' ') . $c['model'] . ($c['variant'] ? ' ' . $c['variant'] : ''); ?>
            <option value="<?php echo e($c['id']); ?>"<?php echo $c['id'] === $car['id'] ? ' selected' : ''; ?>><?php echo e($lbl); ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <button class="btn" type="submit">View Finishes</button>
      </form>
      <div class="stcar">
        <?php foreach ($flagships as $fid): $fc = car_by_id($fid); ?>
        <a href="<?php echo e(app_url(['page' => 'colour', 'car' => $fid])); ?>" class="<?php echo $fid === $car['id'] ? 'on' : ''; ?>"><?php echo e(($fc['div'] === 'M' ? 'BMW ' : '') . $fc['model']); ?></a>
        <?php endforeach; ?>
      </div>
    </div>

    <!-- studio -->
    <div class="studio mt-l rise" style="margin-top:clamp(28px,4vw,44px)">
      <div class="studio__stage">
        <img src="<?php echo e($stageImg); ?>" alt="<?php echo e($brandLine . ' ' . $car['model'] . ' in ' . $sel[0]); ?>" loading="lazy">
        <span class="cap"><?php echo $hasPhoto ? 'Photographed in <b>' . e($sel[0]) . '</b>' : e($brandLine . ' · ' . $car['model'] . ' ' . $car['variant']) . ' · reference shade'; ?></span>
        <span class="st-finishbadge"><?php echo e($sel[0]); ?></span>
      </div>
      <div style="display:flex;flex-direction:column;gap:18px">
        <div class="paint-panel" style="--c:<?php echo e($sel[1]); ?>">
          <div class="tx">
            <span>Selected Finish</span>
            <b><?php echo e($sel[0]); ?></b>
            <span style="margin-top:6px;display:inline-block" class="<?php echo e(badge_class($sel[2])); ?>"><?php echo e($sel[2]); ?></span>
          </div>
        </div>
        <div class="panel" style="padding:22px 24px">
          <p class="tiny" style="margin-bottom:8px">About this finish</p>
          <p class="small" style="line-height:1.9"><?php echo e($sel[0]); ?> — a curated factory shade for the <?php echo e($car['model']); ?>.
          <?php echo $sel[2] === 'In Stock'
              ? 'This exact shade is on our floor today and can be driven home within days.'
              : ($sel[2] === 'Limited'
                  ? 'A low-volume finish; our concierge can hold the single allocation on request.'
                  : 'A bespoke-order finish — please allow eight to twelve weeks for commissioning.'); ?></p>
          <p class="note-line"><?php echo $hasPhoto
              ? 'You are viewing this motorcar actually photographed in ' . e($sel[0]) . '.'
              : 'No dedicated ' . e($sel[0]) . ' photograph in our library yet — the motorcar is shown in its reference shade while the finish renders on the studio panel.'; ?>
          <?php echo $photoCount ? ' This motorcar has ' . $photoCount . ' photographed finish' . ($photoCount > 1 ? 'es' : '') . ' — look for the PHOTO tag.' : ''; ?></p>
        </div>
        <a class="btn" href="<?php echo e(app_url(['page' => 'testdrive', 'car' => $car['id']])); ?>" style="justify-content:center">Reserve in <?php echo e($sel[0]); ?> <?php echo ico('arrow'); ?></a>
      </div>
    </div>

    <!-- all finishes -->
    <div class="panel mt-l rise" style="margin-top:clamp(30px,4vw,48px)">
      <div class="head-row" style="margin-bottom:12px">
        <div><p class="eyebrow">All Finishes</p><h3 class="h3 mt-s"><?php echo $colCount; ?> shades for the <?php echo e($car['model']); ?></h3></div>
        <a class="link-arrow" href="<?php echo e(app_url(['page' => 'car', 'id' => $car['id']])); ?>">Full vehicle details <?php echo ico('arrow'); ?></a>
      </div>
      <?php foreach ($car['col'] as $k => $cc): ?>
      <a class="color-row <?php echo $k === $ci ? 'on' : ''; ?>" href="<?php echo e(app_url(['page' => 'colour', 'car' => $car['id'], 'c' => $k])); ?>">
        <span class="swatch" style="--c:<?php echo e($cc[1]); ?>"></span>
        <span class="nm"><b><?php echo e($cc[0]); ?></b><small><?php echo e($brandLine); ?></small></span>
        <?php if (isset($imgs[$cc[0]])): ?><span class="picbadge" title="Real photograph available in this finish">Photo</span><?php endif; ?>
        <span class="<?php echo e(avail_class($cc[2])); ?>"><?php echo e($cc[2]); ?></span>
      </a>
      <?php endforeach; ?>
    </div>
  </div>
</section>
