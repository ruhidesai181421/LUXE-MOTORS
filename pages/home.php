<?php
/* LUXE MOTORS — Home · refined cinematic journey (fewer, better scenes) */
$TITLE = 'Luxury Car Showroom';
$featuredIds = ['bmw-m5', 'def-110', 'po-taycan'];
$mcars = array_values(array_filter($CARS, function($c){ return $c['div'] === 'M'; }));
$gc = fav_count();
$carsById = []; foreach ($CARS as $c) $carsById[$c['id']] = $c;

$frames = [
  ['cls' => 'f1', 'word' => 'BMW',        'img' => px(9460614, 1500, 860), 'brand' => 'BMW',          'say' => 'Sheer Driving Pleasure'],
  ['cls' => 'f2', 'word' => 'MERCEDES',   'img' => px(10638649, 1500, 860),'brand' => 'Mercedes-Benz', 'say' => 'The Best or Nothing'],
  ['cls' => 'f3', 'word' => 'PORSCHE',    'img' => $W['p911_b'],           'brand' => 'Porsche',       'say' => 'There Is No Substitute'],
  ['cls' => 'f4', 'word' => 'DEFENDER',   'img' => px(19721324, 1200, 800),'brand' => 'Defender',      'say' => 'Above & Beyond'],
  ['cls' => 'f5', 'word' => 'ROLLS ROYCE','img' => $W['ghost'],            'brand' => 'Rolls-Royce',   'say' => 'Strive for Perfection'],
];

$suite = [
  ['cls' => 'fcard--a', 'img' => px(15264154, 800, 470), 'live' => '97% <i>avg fit</i>',   'eyebrow' => 'Signature 01', 'name' => 'Luxe Match',
   'copy' => 'Seven considered questions, one considered recommendation — the three motorcars most aligned with your life, each with its reasons.',
   'cta' => ['Begin Luxe Match', ['page' => 'match']]],
  ['cls' => 'fcard--b', 'img' => px(11139416, 800, 470), 'live' => $gc . ' <i>saved</i>',   'eyebrow' => 'Signature 02', 'name' => 'My Luxe Garage',
   'copy' => 'Tap the heart on any motorcar and it waits for you here — your private dream garage, saved to your account.',
   'cta' => ['Open My Garage', ['page' => 'garage']]],
  ['cls' => 'fcard--c', 'img' => px(30448948, 800, 470), 'live' => '5+ <i>finishes each</i>', 'eyebrow' => 'Signature 03', 'name' => 'Colour Studio',
   'copy' => 'Curated factory finishes with live availability — pearl, midnight, royal, ice and sage.',
   'cta' => ['Enter Colour Studio', ['page' => 'colour']]],
];

$house = [
  ['Five Marques', 'BMW, Mercedes-Benz, Defender, Rolls-Royce and Porsche — twenty-seven curated motorcars.', 'car'],
  ['M Division', 'A dedicated performance hall for the M3, M4, M5, M8 and XM.', 'gauge'],
  ['Luxe Match', 'A recommendation engine that explains every match.', 'route'],
  ['My Luxe Garage', 'Favourites saved to your account, with a private garage page.', 'heart'],
  ['Colour Studio', 'Real finishes, real availability, real photographs.', 'swatch'],
  ['Concierge & Test Drives', 'Private test drives and booking enquiries, answered personally.', 'calendar'],
];
?>

<?php if ($authFlash = flash_get('auth')): ?>
<div class="wrap" style="margin-top:22px"><div class="form-ok" style="margin-bottom:0"><?php echo e($authFlash); ?></div></div>
<?php endif; ?>

<!-- ============ 01 · EDITORIAL HERO ============ -->
<section class="hero2">
  <span class="phero__ghost" aria-hidden="true">LUXE</span>
  <div class="wrap">
    <div class="hero2__grid">
      <div class="hero2__txt">
        <p class="eyebrow"><?php echo e(site('hero_eyebrow')); ?></p>
        <h1 class="h1"><?php echo site_html('hero_title'); ?></h1>
        <p class="lede mt-m" style="max-width:46ch"><?php echo e(site('hero_text')); ?></p>
        <div class="mt-l" style="display:flex;gap:14px;flex-wrap:wrap">
          <a class="btn" href="<?php echo e(app_url(['page' => 'collection'])); ?>"><?php echo e(site('hero_btn1')); ?> <?php echo ico('arrow'); ?></a>
          <a class="btn btn--o" href="<?php echo e(app_url(['page' => 'testdrive'])); ?>"><?php echo e(site('hero_btn2')); ?></a>
        </div>
        <div class="hero2__marques">
          <span>BMW</span><i></i><span>Mercedes-Benz</span><i></i><span>Porsche</span><i></i><span>Defender</span><i></i><span>Rolls-Royce</span>
        </div>
      </div>
      <div class="hpl">
        <figure class="hpl__fig hpl-slides">
          <img class="hs hs1" src="<?php echo e($W['spectre']); ?>" alt="Rolls-Royce Spectre in the LUXE MOTORS showroom">
          <img class="hs hs2" src="<?php echo e(px(30166138, 1500, 1012)); ?>" alt="BMW M4 Competition on a rainy London street" loading="lazy">
          <img class="hs hs3" src="<?php echo e(px(20123634, 1500, 1012)); ?>" alt="Mercedes-Benz S-Class presented in the showroom" loading="lazy">
        </figure>
        <span class="hpl__tag">Rolls-Royce · BMW · Mercedes-Benz</span>
        <div class="hpl__card">
          <span>The Collection</span>
          <b><?php echo count($CARS); ?> motorcars · 5 marques</b>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- ============ 02 · FEATURED COLLECTION ============ -->
<section class="section" style="padding-top:clamp(64px,8vw,110px)">
  <div class="wrap">
    <div class="head-row rise">
      <div>
        <p class="eyebrow"><span class="sec-index">02&nbsp;·&nbsp;</span>Featured Collection</p>
        <h2 class="h2 mt-s"><?php echo site_html('featured_title'); ?></h2>
      </div>
      <a class="link-arrow" href="<?php echo e(app_url(['page' => 'collection'])); ?>">View all <?php echo count($CARS); ?> motorcars <?php echo ico('arrow'); ?></a>
    </div>
    <div class="grid grid-3">
      <?php foreach ($featuredIds as $fid): $fc = $carsById[$fid]; if ($fc) car_card($fc); endforeach; ?>
    </div>
  </div>
</section>

<!-- ============ 03 · THE FIVE MARQUES — STATIC, RESPONSIVE SHOWCASE ============ -->
<section class="section marque-showcase">
  <div class="wrap">
    <div class="head-row rise">
      <div>
        <p class="eyebrow"><span class="sec-index">03 · </span>The Five Marques</p>
        <h2 class="h2 mt-s"><?php echo site_html('marque_title'); ?></h2>
      </div>
      <p class="small" style="max-width:34ch"><?php echo e(site('marque_text')); ?></p>
    </div>
    <div class="marque-grid">
      <?php foreach ($frames as $fi => $f): ?>
      <a class="marque-tile rise" href="<?php echo e(app_url(['page' => 'collection', 'brand' => $f['brand']])); ?>">
        <span class="marque-tile__number"><?php echo sprintf('%02d', $fi + 1); ?></span>
        <img decoding="async" src="<?php echo e($f['img']); ?>" alt="<?php echo e($f['brand']); ?> collection" loading="lazy">
        <span class="marque-tile__shade"></span>
        <span class="marque-tile__copy"><b><?php echo e($f['brand']); ?></b><small><?php echo e($f['say']); ?></small></span>
      </a>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- ============ 04 · BMW M DIVISION — HORIZONTAL GLIDE ============ -->
<section class="cine-track track-m">
  <div class="cine-stage m-stage2">
    <div class="m-head">
      <div class="mstripe"><i></i><i></i><i></i></div>
      <p class="eyebrow eyebrow--light"><span class="sec-index">04&nbsp;·&nbsp;</span>The Fastest Letter</p>
      <h2 class="h2 mt-s"><?php echo site_html('m_title'); ?></h2>
      <p class="lede lede--light mt-s" style="max-width:46ch"><?php echo e(site('m_text')); ?></p>
    </div>
    <div class="m-railwrap"><div class="m-rail">
      <?php foreach ($mcars as $mc): ?>
      <a class="m-item" href="<?php echo e(app_url(['page' => 'car', 'id' => $mc['id']])); ?>">
        <span class="im"><img src="<?php echo e($mc['img']); ?>" alt="BMW <?php echo e($mc['model']); ?> — M Performance hall" loading="lazy"></span>
        <span class="tx">
          <b><?php echo e($mc['model']); ?></b>
          <small><?php echo e($mc['variant']); ?></small>
          <span class="meta"><b><?php echo e($mc['power']); ?></b><span><?php echo e($mc['accel']); ?> · 0–100</span><span style="color:var(--lav);font-family:var(--serif);font-size:14px"><?php echo e(fmt_price($mc['price'])); ?></span></span>
        </span>
      </a>
      <?php endforeach; ?>
    </div></div>
    <span class="ghost-word" aria-hidden="true" style="bottom:-6%;top:auto;left:auto;right:2%">M</span>
  </div>
</section>

<!-- ============ 05 · IN FOCUS — ONE CINEMATIC SCENE ============ -->
<?php $sc = $carsById['rr-cullinan']; ?>
<section class="cine-track cinecar tint-blush" style="z-index:5">
  <div class="cine-stage cc-stage">
    <span class="cc-word" aria-hidden="true">CULLINAN</span>
    <div class="cc-grid">
      <div class="cc-body">
        <span class="cc-kicker">05 · In Focus — Rolls-Royce · Cullinan Black Badge</span>
        <h2 class="cc-title">
          <span class="tline"><span style="animation-range:41% 51%">Effortless,</span></span>
          <span class="tline"><span style="animation-range:45% 55%"><em class="it">everywhere.</em></span></span>
        </h2>
        <p class="cc-sub">A 6.75-litre twin-turbo V12 that never raises its voice. The magic-carpet ride leaves the tarmac — estates, alpine passes and monsoon avenues, crossed in cathedral silence.</p>
        <div class="cc-stats">
          <div class="cc-stat" style="animation-range:52% 62%"><b>591 hp</b><span>Power</span></div>
          <div class="cc-stat" style="animation-range:56% 66%"><b>6.75 L</b><span>Twin-Turbo V12</span></div>
          <div class="cc-stat" style="animation-range:60% 70%"><b>AWD</b><span>Satellite-Aided</span></div>
        </div>
        <div class="cc-cta">
          <a class="btn" href="<?php echo e(app_url(['page' => 'car', 'id' => 'rr-cullinan'])); ?>">Meet Cullinan <?php echo ico('arrow'); ?></a>
          <span class="small"><?php echo e(fmt_price($sc['price'])); ?> ex-showroom</span>
        </div>
      </div>
      <div class="cc-pwrap">
        <figure class="cc-fig"><span class="cc-tilt" style="display:block"><img src="<?php echo e($W['cullinan']); ?>" alt="Rolls-Royce Cullinan in Arctic White" loading="lazy"></span></figure>
      </div>
    </div>
  </div>
</section>

<!-- ============ 06 · THE SIGNATURE SUITE ============ -->
<section class="section after-cine">
  <div class="wrap">
    <div class="head-row rise">
      <div>
        <p class="eyebrow"><span class="sec-index">06&nbsp;·&nbsp;</span>The Signature Suite</p>
        <h2 class="h2 mt-s"><?php echo site_html('suite_title'); ?></h2>
      </div>
    </div>
    <div class="suite3">
      <?php foreach ($suite as $si => $s): ?>
      <a class="fcard <?php echo $s['cls']; ?> rise" href="<?php echo e(app_url($s['cta'][1])); ?>">
        <span class="im"><img src="<?php echo e($s['img']); ?>" alt="<?php echo e($s['name']); ?> preview" loading="lazy"><span class="live"><?php echo $s['live']; ?></span></span>
        <span class="tx">
          <span class="tag" style="font-size:10px;font-weight:700;letter-spacing:.36em;text-transform:uppercase;color:var(--plum)"><?php echo e($s['eyebrow']); ?></span>
          <b class="h3" style="font-size:26px"><?php echo e($s['name']); ?></b>
          <span class="c"><?php echo e($s['copy']); ?></span>
          <span class="mini"><span class="link-arrow"><?php echo e($s['cta'][0]); ?> <?php echo ico('arrow'); ?></span>
          <?php if ($si === 2): ?><span class="suite-dots"><span class="swatch" style="--c:#F4F3EE;width:22px;height:22px"></span><span class="swatch" style="--c:#101014;width:22px;height:22px"></span><span class="swatch" style="--c:#2743A8;width:22px;height:22px"></span><span class="swatch" style="--c:#9FBFB4;width:22px;height:22px"></span></span><?php endif; ?>
          </span>
        </span>
      </a>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- ============ 07 · CAR STORY ============ -->
<section class="section--tight" style="background:linear-gradient(135deg,var(--lavsoft),var(--powder))">
  <div class="wrap">
    <div class="split">
      <div class="split__media rise">
        <img class="img-reveal" src="<?php echo e($W['p911_b']); ?>" alt="Porsche 911 Carrera S — car story editorial photograph" loading="lazy">
      </div>
      <div class="rise-late">
        <p class="eyebrow"><span class="sec-index">07&nbsp;·&nbsp;</span>Car Story</p>
        <h2 class="h2 mt-s"><?php echo site_html('story_title'); ?></h2>
        <p class="lede mt-m"><?php echo e(site('story_text')); ?></p>
        <div class="mt-l"><a class="link-arrow" href="<?php echo e(app_url(['page' => 'story', 'id' => 'po-911'])); ?>">Read the 911 story <?php echo ico('arrow'); ?></a></div>
        <p class="small mt-m">Also unfolding — <a href="<?php echo e(app_url(['page' => 'story', 'id' => 'bmw-m5'])); ?>" style="color:var(--plum);font-weight:600">BMW M5</a> · <a href="<?php echo e(app_url(['page' => 'story', 'id' => 'rr-spectre'])); ?>" style="color:var(--plum);font-weight:600">Rolls-Royce Spectre</a> · <a href="<?php echo e(app_url(['page' => 'story', 'id' => 'def-110'])); ?>" style="color:var(--plum);font-weight:600">Defender 110</a></p>
      </div>
    </div>
  </div>
</section>

<!-- ============ 08 · VIRTUAL SHOWROOM ============ -->
<section class="section section--tight zone3d" style="padding-bottom:clamp(70px,8vw,120px)">
  <div class="wrap">
    <a class="zone rise" style="min-height:58vh" href="<?php echo e(app_url(['page' => 'showroom'])); ?>">
      <img src="<?php echo e(px(7387470, 1600, 900)); ?>" alt="Performance car displayed in a glass showroom hall" loading="lazy">
      <span class="zone__chip">Five zones inside</span>
      <div class="zone__in">
        <div style="max-width:640px">
          <p class="eyebrow eyebrow--light"><span class="sec-index" style="color:var(--lav)">08&nbsp;·&nbsp;</span>Virtual Luxury Showroom</p>
          <h2 class="h2 mt-s"><?php echo site_html('showroom_title'); ?></h2>
          <div class="zone__models" style="margin-top:18px"><span>BMW Wing</span><span>M Hall</span><span>Mercedes Gallery</span><span>Luxury Lounge</span><span>Performance Bay</span></div>
        </div>
        <span class="btile__go" style="width:56px;height:56px"><?php echo ico('arrow'); ?></span>
      </div>
    </a>
  </div>
</section>

<!-- ============ 09 · ABOUT — THE HOUSE ============ -->
<section class="section--tight">
  <div class="wrap">
    <div class="split">
      <div class="rise">
        <p class="eyebrow"><span class="sec-index">09&nbsp;·&nbsp;</span>The House</p>
        <h2 class="h2 mt-s"><?php echo site_html('why_title'); ?></h2>
        <p class="lede mt-m"><?php echo e(site('why_text')); ?></p>
        <div class="duo mt-m" style="gap:14px 26px">
          <?php foreach ($house as $h): ?>
          <div style="display:flex;gap:13px;align-items:flex-start;padding-top:14px;border-top:1px solid var(--line)">
            <span style="width:17px;height:17px;color:var(--plum);flex:none;margin-top:3px"><?php echo ico($h[2]); ?></span>
            <span><b style="font-family:var(--serif);font-size:15.5px"><?php echo e($h[0]); ?></b><br><span class="small" style="line-height:1.7;display:inline-block;margin-top:2px"><?php echo e($h[1]); ?></span></span>
          </div>
          <?php endforeach; ?>
        </div>
        <div class="mt-l"><a class="link-arrow" href="<?php echo e(app_url(['page' => 'about'])); ?>">The full house story <?php echo ico('arrow'); ?></a></div>
      </div>
      <div class="split__media rise-late">
        <img class="img-reveal" src="<?php echo e(px(20123634, 1000, 780)); ?>" alt="Inside the LUXE MOTORS showroom with a Mercedes-Benz S-Class" loading="lazy">
        <span class="bw-sub" style="left:auto;right:24px;bottom:-30px"><img src="<?php echo e(px(15264154, 480, 380)); ?>" alt="Open cabin door in warm light" loading="lazy"></span>
      </div>
    </div>
  </div>
</section>

<!-- ============ OWNER VOICES — approved reviews, visible to everybody (no login needed) ============ -->
<?php
$voices = db_all("SELECT r.rating, r.comment, u.name AS customer, c.slug, c.model, b.name AS brand
                  FROM reviews r JOIN users u ON u.id = r.user_id JOIN cars c ON c.id = r.car_id JOIN brands b ON b.id = c.brand_id
                  WHERE r.status = 'Approved' AND c.deleted_at IS NULL ORDER BY r.created_at DESC LIMIT 3");
if ($voices): ?>
<section class="section">
  <div class="wrap">
    <p class="eyebrow">Owner Voices</p>
    <h2 class="h2 mt-s"><?php echo site_html('voices_title'); ?></h2>
    <div class="owner-voices">
      <?php foreach ($voices as $v): ?>
      <article class="owner-voice rise">
        <p class="stars"><?php echo stars($v['rating']); ?></p>
        <p class="owner-voice__text">“<?php echo e(short_text($v['comment'], 180)); ?>”</p>
        <p class="tiny"><?php echo e(public_name($v['customer'])); ?> · <a class="link-plum" href="<?php echo e(app_url(['page' => 'car', 'id' => $v['slug']])); ?>#reviews"><?php echo e($v['brand'] . ' ' . $v['model']); ?></a></p>
      </article>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<!-- ============ 10 · FINALE — YOUR NEXT DRIVE ============ -->
<section class="finale">
  <div class="finale__plate" aria-hidden="true"><img src="<?php echo e(px(11877375, 1900, 1100)); ?>" alt=""></div>
  <span class="finale__word" aria-hidden="true">DRIVE</span>
  <div class="wrap finale__in">
    <p class="eyebrow eyebrow--light eyebrow--c">10 · The Open Road</p>
    <h2 class="h2 mt-s"><?php echo site_html('cta_title'); ?></h2>
    <p class="lede lede--light mt-s" style="margin-inline:auto;max-width:46ch"><?php echo e(site('cta_text')); ?></p>
    <div class="mt-l" style="display:flex;gap:14px;justify-content:center;flex-wrap:wrap">
      <a class="btn btn--w" href="<?php echo e(app_url(['page' => 'collection'])); ?>">Explore Collection <?php echo ico('arrow'); ?></a>
      <a class="btn btn--wo" href="<?php echo e(app_url(['page' => 'testdrive'])); ?>">Request a Test Drive</a>
    </div>
  </div>
</section>
