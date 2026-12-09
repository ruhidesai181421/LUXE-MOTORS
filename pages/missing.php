<?php
$TITLE = 'Page Not Found';
?>
<section class="section" style="min-height:65vh;display:grid;place-items:center;text-align:center">
  <div class="wrap">
    <p class="eyebrow">LUXE MOTORS · 404</p>
    <h1 class="h1 mt-s">This road <em class="it">ends here.</em></h1>
    <p class="lede mt-m">The page may have moved. Return to the showroom and continue exploring.</p>
    <a class="btn mt-l" href="<?php echo e(app_url(['page'=>'home'])); ?>">Return Home <?php echo ico('arrow'); ?></a>
  </div>
</section>
