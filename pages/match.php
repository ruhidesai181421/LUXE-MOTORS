<?php
/* LUXE MOTORS — Luxe Match: seven questions, three matches (scoring is in includes/match.php) */
$TITLE = 'Luxe Match';

/* ---------- handle submission (Post/Redirect/Get) ---------- */
if (($_POST['form'] ?? '') === 'match'){
    $wmap = ['high' => 2.0, 'med' => 1.0, 'low' => 0.3];
    $colours = ['any','white','black','silver','blue','red','green'];
    $answers = [
        'budget' => max(1, min(4, (int)($_POST['budget'] ?? 2))),
        'brand'  => $_POST['brand'] ?? 'Any',
        'type'   => $_POST['type'] ?? 'Any',
        'life'   => $_POST['life'] ?? 'executive',
        'usage'  => $_POST['usage'] ?? 'both',
        'colour' => in_array($_POST['colour'] ?? 'any', $colours, true) ? $_POST['colour'] : 'any',
        'w_perf' => $wmap[$_POST['p_perf'] ?? 'med'] ?? 1.0,
        'w_comf' => $wmap[$_POST['p_comf'] ?? 'med'] ?? 1.0,
        'w_lux'  => $wmap[$_POST['p_lux'] ?? 'med'] ?? 1.0,
    ];
    $_SESSION['prefs'] = $answers;
    $res = luxe_match($answers);
    $_SESSION['match_result'] = array_map(function($r){ return ['id' => $r['car']['id'], 'pct' => $r['pct']]; }, $res);
    header('Location: ' . app_url(['page' => 'match']) . '#results'); exit;
}

$A = $_SESSION['prefs'] ?? [
    'budget' => 2, 'brand' => 'Any', 'type' => 'Any', 'life' => 'executive',
    'usage' => 'both', 'w_perf' => 1.0, 'w_comf' => 1.0, 'w_lux' => 1.0,
];
$hasResults = isset($_SESSION['prefs']);
$results = $hasResults ? luxe_match($A) : [];

function sel($a, $b){ return $a === $b ? ' selected' : ''; }
function wsel($cur, $tag){
    $name = $cur >= 2 ? 'high' : ($cur >= 1 ? 'med' : 'low');
    return $name === $tag ? ' selected' : '';
}
?>

<section class="page-hero">
  <img src="<?php echo e(px(29240317, 1900, 900)); ?>" alt="Blue luxury BMW sedan in an autumn setting">
  <div class="wrap">
    <p class="crumbs"><a href="<?php echo e(app_url(['page' => 'home'])); ?>">Home</a> &nbsp;/&nbsp; <b>Luxe Match</b></p>
    <h1 class="h1">Luxe <em class="it">Match</em></h1>
    <p class="lede lede--light mt-s">A considered recommendation based on your answers — every match comes with its reasons.</p>
  </div>
</section>

<section class="section">
  <div class="wrap">
    <div class="duo" style="align-items:start">
      <div class="rise">
        <p class="eyebrow">The Questionnaire</p>
        <h2 class="h2 mt-s">Tell us how <em class="it">you live.</em></h2>
        <p class="lede mt-m">Seven brief questions. The engine then scores each of our <?php echo count($CARS); ?> motorcars on budget fit, marque, body style, lifestyle tags and your stated priorities — and explains every recommendation it makes.</p>
        <div class="panel panel--ivory mt-l">
          <p class="tiny" style="margin-bottom:10px">How scoring works</p>
          <ul class="why-list" style="margin-top:0">
            <li><?php echo ico('check'); ?><span><b>Budget band</b> — the closest band wins 22 points.</span></li>
            <li><?php echo ico('check'); ?><span><b>Marque &amp; body style</b> — exact matches win up to 32 points.</span></li>
            <li><?php echo ico('check'); ?><span><b>Performance · Comfort · Luxury</b> — weighted by your priorities.</span></li>
            <li><?php echo ico('check'); ?><span><b>Top three</b> — returned with a percentage and written reasons.</span></li>
          </ul>
        </div>
        <div class="mt-l" style="display:flex;align-items:center;gap:24px">
          <div class="ringwrap"><div class="ring" style="--p:97"><b>97<span style="font-size:.5em">%</span></b><i>Peak Fit</i></div></div>
          <p class="small" style="max-width:26ch">Every score is computed from the same rules — reproducible and viva-friendly.</p>
        </div>
      </div>

      <div class="form-card rise-late">
        <form method="post" action="<?php echo e(app_url(['page' => 'match'])); ?>"><?php echo csrf_field(); ?>
          <input type="hidden" name="form" value="match">
          <div class="form-row">
            <div class="field">
              <label for="q-budget">Budget <i>*</i></label>
              <select id="q-budget" name="budget">
                <?php for ($b = 1; $b <= 4; $b++): ?>
                <option value="<?php echo $b; ?>"<?php echo ($A['budget'] == $b) ? ' selected' : ''; ?>><?php echo e(budget_label($b)); ?></option>
                <?php endfor; ?>
              </select>
            </div>
            <div class="field">
              <label for="q-brand">Preferred Marque</label>
              <select id="q-brand" name="brand">
                <?php foreach (['Any','BMW','BMW M','Mercedes-Benz','Defender','Rolls-Royce','Porsche'] as $b): ?>
                <option<?php echo sel($A['brand'], $b); ?>><?php echo e($b); ?></option>
                <?php endforeach; ?>
              </select>
            </div>
          </div>
          <div class="match-q">
            <div class="field">
              <label for="q-type">Vehicle Type</label>
              <select id="q-type" name="type">
                <?php foreach (['Any','Sedan','SUV','Coupé','Sports Car','Electric'] as $t): ?>
                <option<?php echo sel($A['type'], $t); ?>><?php echo e($t); ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="field">
              <label for="q-life">Lifestyle</label>
              <select id="q-life" name="life">
                <?php foreach (['executive'=>'Executive commuting','family'=>'Family journeys','performance'=>'Performance driving','adventure'=>'Adventure & all-terrain','chauffeur'=>'Chauffeured luxury','weekend'=>'Weekend grand touring','eco'=>'Eco-conscious motoring'] as $k => $v): ?>
                <option value="<?php echo e($k); ?>"<?php echo sel($A['life'], $k); ?>><?php echo e($v); ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="field">
              <label for="q-colour">Colour Preference</label>
              <select id="q-colour" name="colour">
                <option value="any"<?php echo sel($A['colour'] ?? 'any', 'any'); ?>>No preference</option>
                <option value="white"<?php echo sel($A['colour'] ?? 'any', 'white'); ?>>Pearl &amp; white</option>
                <option value="black"<?php echo sel($A['colour'] ?? 'any', 'black'); ?>>Black &amp; midnight</option>
                <option value="silver"<?php echo sel($A['colour'] ?? 'any', 'silver'); ?>>Silver &amp; grey</option>
                <option value="blue"<?php echo sel($A['colour'] ?? 'any', 'blue'); ?>>Blue hues</option>
                <option value="red"<?php echo sel($A['colour'] ?? 'any', 'red'); ?>>Red &amp; burgundy</option>
                <option value="green"<?php echo sel($A['colour'] ?? 'any', 'green'); ?>>Green &amp; sage</option>
              </select>
            </div>
          </div>
          <div class="field">
            <label for="q-usage">How will you use it?</label>
            <select id="q-usage" name="usage">
              <option value="daily"<?php echo sel($A['usage'], 'daily'); ?>>Mostly daily driving</option>
              <option value="weekend"<?php echo sel($A['usage'], 'weekend'); ?>>Mostly weekend escapes</option>
              <option value="both"<?php echo sel($A['usage'], 'both'); ?>>A balance of both</option>
            </select>
          </div>
          <div class="match-q">
            <div class="field">
              <label for="p-perf">Performance</label>
              <select id="p-perf" name="p_perf">
                <option value="high"<?php echo wsel($A['w_perf'], 'high'); ?>>Top priority</option>
                <option value="med"<?php echo wsel($A['w_perf'], 'med'); ?>>Important</option>
                <option value="low"<?php echo wsel($A['w_perf'], 'low'); ?>>Secondary</option>
              </select>
            </div>
            <div class="field">
              <label for="p-comf">Comfort</label>
              <select id="p-comf" name="p_comf">
                <option value="high"<?php echo wsel($A['w_comf'], 'high'); ?>>Top priority</option>
                <option value="med"<?php echo wsel($A['w_comf'], 'med'); ?>>Important</option>
                <option value="low"<?php echo wsel($A['w_comf'], 'low'); ?>>Secondary</option>
              </select>
            </div>
            <div class="field">
              <label for="p-lux">Luxury</label>
              <select id="p-lux" name="p_lux">
                <option value="high"<?php echo wsel($A['w_lux'], 'high'); ?>>Top priority</option>
                <option value="med"<?php echo wsel($A['w_lux'], 'med'); ?>>Important</option>
                <option value="low"<?php echo wsel($A['w_lux'], 'low'); ?>>Secondary</option>
              </select>
            </div>
          </div>
          <button class="btn" type="submit" style="width:100%;justify-content:center">Reveal My Matches <?php echo ico('arrow'); ?></button>
          <p class="note-line"><?php echo $A && $hasResults ? 'Showing your last submitted preferences — adjust and resubmit anytime.' : 'Your latest preferences are available during this visit.'; ?></p>
        </form>
      </div>
    </div>

    <?php if ($hasResults): ?>
    <div id="results" style="margin-top:clamp(56px,8vw,110px)">
      <div class="head-row rise">
        <div>
          <p class="eyebrow">The Verdict</p>
          <h2 class="h2 mt-s">Your curated <em class="it">trio.</em></h2>
          <p class="lede mt-s">Budget: <?php echo e(budget_label($A['budget'])); ?> · Marque: <?php echo e($A['brand']); ?> · Type: <?php echo e($A['type']); ?> · Lifestyle: <?php echo e(ucfirst(str_replace(['eco'],['Eco-conscious'],$A['life']))); ?></p>
        </div>
        <a class="link-arrow" href="<?php echo e(app_url(['page' => 'collection'])); ?>">Browse the full collection <?php echo ico('arrow'); ?></a>
      </div>
      <div class="grid grid-3">
        <?php foreach ($results as $ri => $r):
          $car = $r['car'];
          $brandLine = $car['div'] === 'M' ? 'BMW · M Performance' : $car['brand'];
        ?>
        <article class="result-card rise">
          <div class="im">
            <img src="<?php echo e($car['img']); ?>" alt="<?php echo e($brandLine . ' ' . $car['model']); ?> recommended by Luxe Match" loading="lazy">
            <span class="rank">Match Nº <?php echo $ri + 1; ?></span>
            <span class="pct"><?php echo $r['pct']; ?>% <i>match</i></span>
          </div>
          <div class="tx">
            <span class="car-card__brand"><?php echo e($brandLine); ?></span>
            <h3 class="car-card__name" style="font-size:26px"><?php echo e($car['model']); ?> <span class="it" style="color:var(--mut);font-size:.66em"><?php echo e($car['variant']); ?></span></h3>
            <p class="car-card__spec"><?php echo fmt_price($car['price']); ?> · <?php echo e($car['engine']); ?> · <?php echo e($car['power']); ?> · 0–100 in <?php echo e($car['accel']); ?></p>
            <div style="display:flex;flex-direction:column;gap:8px;margin-top:4px">
              <?php foreach ($r['reasons'] as $reason): ?>
              <div class="reason"><?php echo ico('check'); ?><span><?php echo e($reason); ?></span></div>
              <?php endforeach; ?>
            </div>
            <p class="small" style="margin-top:8px"><b style="color:var(--ink)">Why this car?</b> <?php echo e($car['why']); ?></p>
            <div class="car-card__foot" style="margin-top:auto;padding-top:16px">
              <a class="link-arrow" href="<?php echo e(app_url(['page' => 'car', 'id' => $car['id']])); ?>">View Details <?php echo ico('arrow'); ?></a>
              <?php echo heart_form($car['id'], 'heart heart--inline ' . (is_fav($car['id']) ? 'is-fav' : ''), 'Save to My Luxe Garage', ico('heart')); ?>
            </div>
          </div>
        </article>
        <?php endforeach; ?>
      </div>
    </div>
    <?php endif; ?>
  </div>
</section>
