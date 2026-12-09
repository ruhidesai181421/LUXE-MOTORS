<?php
/* LUXE MOTORS — Car Story (cinematic storytelling) */
$id = preg_replace('/[^a-z0-9\-]/', '', $_GET['id'] ?? '');
$car = car_by_id($id);
if (!$car){
    header('Location: ' . app_url(['page' => 'collection'])); exit;
}
$TITLE = 'The ' . $car['model'] . ' Story';
$isM = $car['div'] === 'M';
$brandLine = $isM ? 'BMW M Performance' : $car['brand'];

$intGen  = px(15264154, 1300, 950);
$intSeat = px(18198200, 1300, 950);

$techMap = [
  'BMW'          => 'The Curved Display runs BMW iDrive 8.5 — a single pane of glass that thinks ahead, with gesture control and a voice assistant that genuinely listens.',
  'Mercedes-Benz'=> 'MBUX learns your habits, lights your mood and navigates with augmented reality over live video — “Hey Mercedes” is all it takes.',
  'Defender'     => 'Terrain Response 2 reads the surface a hundred times a second, while ClearSight Ground View lets you see through the bonnet itself.',
  'Rolls-Royce'  => 'A satellite-aided transmission consults GPS to pre-select gears for the road ahead. Technology here is invisible — you only feel the result.',
  'Porsche'      => 'Porsche Active Suspension Management and PCM connectivity operate at the speed of thought, leaving the driver with a single job: enjoy.',
];
if ($isM) $techCopy = 'M Drive Professional logs every lap, the M Setup holds two full personalities behind the M1/M2 keys, and ten-stage traction control lets you choreograph the rear axle.';
else $techCopy = $techMap[$car['brand']];

$rows = [
    ['idx'=>'01','tag'=>'Exterior','img'=>$car['img'],'theme'=>'light','flip'=>false,
     'head'=>'Drawn by <em class="it">presence.</em>',
     'copy'=>'Every surface of the ' . $car['model'] . ' is resolved in daylight before a single panel is signed off — proportion first, ornament never. As a ' . strtolower($car['type']) . ', it owns its silhouette completely, and every reflection behaves exactly where the designers intended.'],
    ['idx'=>'02','tag'=>'Interior','img'=>$car['g'][2],'theme'=>'dark','flip'=>true,
     'head'=>'A cabin composed,<br><em class="it">not assembled.</em>',
     'copy'=>'Open the door and the streets disappear: ' . $car['seats'] . ' seats in extended hide, switchgear with deliberate weight, and lighting that follows the architecture rather than decorating it. The ' . $car['model'] . ' is measured in decibels of silence.'],
    ['idx'=>'03','tag'=>'Performance','img'=>$car['g'][0],'theme'=>'light','flip'=>true,
     'head'=>'The discipline<br>of <em class="it">power.</em>',
     'copy'=>'A ' . $car['engine'] . ' delivers ' . $car['power'] . ' and ' . $car['torque'] . ' through a ' . $car['gear'] . '. One hundred kilometres arrives in ' . $car['accel'] . '; composure never leaves. Top speed: ' . $car['top'] . ', achieved like an afterthought.'],
    ['idx'=>'04','tag'=>'Technology','img'=>$car['g'][1],'theme'=>'dark','flip'=>false,
     'head'=>'Intelligence that<br><em class="it">disappears.</em>',
     'copy'=>$techCopy],
    ['idx'=>'05','tag'=>'Comfort','img'=>$intSeat,'theme'=>'light','flip'=>false,
     'head'=>'Travel,<br><em class="it">transmuted.</em>',
     'copy'=>'Laminated glass, adaptive suspension and climate zoned per passenger turn distance into rest. Our showroom comfort rating for the ' . $car['model'] . ': ' . $car['c'] . ' out of 10 — long journeys end before you are ready for them to.'],
    ['idx'=>'06','tag'=>'Luxury Experience','img'=>$car['img'],'theme'=>'dark','flip'=>true,
     'head'=>'Arrive <em class="it">changed.</em>',
     'copy'=>'This is not transport; it is ritual. ' . $car['why']],
];
?>

<section class="hero story-hero">
  <div class="hero__media"><img src="<?php echo e($car['img']); ?>" alt="<?php echo e($brandLine . ' ' . $car['model']); ?> — opening frame"></div>
  <div class="hero__scrim"></div>
  <div class="wrap hero__in">
    <p class="crumbs"><a href="<?php echo e(app_url(['page' => 'home'])); ?>">Home</a> &nbsp;/&nbsp; <a href="<?php echo e(app_url(['page' => 'car', 'id' => $car['id']])); ?>"><?php echo e($car['model']); ?></a> &nbsp;/&nbsp; <b>Story</b></p>
    <p class="eyebrow eyebrow--light"><?php echo e($brandLine); ?> presents</p>
    <h1 class="h1 mt-s">The <?php echo e($car['model']); ?> <em class="it">Story</em></h1>
    <p class="lede lede--light mt-s">Six chapters of craftsmanship — told across <?php echo e($car['type'] === 'Electric' ? 'silent voltage' : 'steel, leather and light'); ?>.</p>
  </div>
  <div class="hero__cue">Begin</div>
</section>

<div class="story-strip">
  <div><b><?php echo e($car['power']); ?></b><i>Power</i></div>
  <div><b><?php echo e($car['torque']); ?></b><i>Torque</i></div>
  <div><b><?php echo e($car['accel']); ?></b><i>0–100 km/h</i></div>
  <div><b><?php echo e($car['top']); ?></b><i>Top Speed</i></div>
  <div><b><?php echo e($car['seats']); ?></b><i>Seats</i></div>
  <div><b><?php echo e(fmt_price($car['price'])); ?></b><i>Ex-Showroom</i></div>
</div>

<?php foreach ($rows as $r): ?>
<section class="story-row story-row--<?php echo $r['theme']; ?> <?php echo $r['flip'] ? 'story-row--flip' : ''; ?>">
  <div class="story-row__img"><img src="<?php echo e($r['img']); ?>" alt="<?php echo e($car['model'] . ' — ' . $r['tag']); ?>" loading="lazy"></div>
  <div class="story-row__tx rise">
    <span class="story-row__idx"><?php echo $r['idx']; ?> — <?php echo e($r['tag']); ?></span>
    <h2 class="h2"><?php echo $r['head']; ?></h2>
    <p class="lede <?php echo $r['theme'] === 'dark' ? 'lede--light' : ''; ?>" style="max-width:56ch"><?php echo e($r['copy']); ?></p>
  </div>
</section>
<?php endforeach; ?>

<section class="section dark">
  <div class="wrap center" style="padding-block:60px">
    <p class="eyebrow eyebrow--light eyebrow--c">Epilogue</p>
    <h2 class="h2 mt-s">Ready to write your own <?php echo e($car['model']); ?> <em class="it">chapter?</em></h2>
    <p class="lede lede--light mt-m" style="max-width:56ch;margin-inline:auto"><?php echo e(fmt_price($car['price'])); ?> ex-showroom · <?php echo e(avail_of($car)); ?> · <?php echo count($car['col']); ?> curated finishes in the Colour Studio.</p>
    <div class="mt-l" style="display:flex;gap:16px;justify-content:center;flex-wrap:wrap">
      <a class="btn btn--w" href="<?php echo e(app_url(['page' => 'testdrive', 'car' => $car['id']])); ?>">Request Test Drive <?php echo ico('arrow'); ?></a>
      <a class="btn btn--wo" href="<?php echo e(app_url(['page' => 'car', 'id' => $car['id']])); ?>">Full Specifications</a>
    </div>
  </div>
</section>
