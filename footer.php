<?php
/* ================================================================
   LUXE MOTORS — footer.php
   Shared detailed dark footer for every page.
   ================================================================ */

function render_footer(){
    $quick = [
        'Home' => ['page' => 'home'], 'Collection' => ['page' => 'collection'],
        'Luxe Match' => ['page' => 'match'], 'Colour Studio' => ['page' => 'colour'],
        'Test Drive' => ['page' => 'testdrive'], 'About' => ['page' => 'about'],
        'Garage' => ['page' => 'garage'],
    ];
    $brands = ['BMW', 'Mercedes-Benz', 'Defender', 'Rolls-Royce', 'Porsche'];
    echo '<footer class="site-foot"><div class="wrap">';
    echo '<div class="foot-main">';
    echo '<div class="foot-brand">';
    echo '<a class="logo" href="' . e(app_url(['page' => 'home'])) . '"><span class="logo-mark logo-mark--light"><span>LM</span></span><span class="logo-text logo-text--light" style="color:#F4F1EA"><b>LUXE MOTORS</b><i>LUXURY AUTOMOTIVE</i></span></a>';
    echo '<p>' . e(site('footer_about')) . '</p>';
    echo '<div class="socials" style="margin-top:22px">';
    foreach (['instagram' => 'Instagram', 'facebook' => 'Facebook', 'youtube' => 'YouTube', 'linkedin' => 'LinkedIn'] as $k => $label){
        echo '<a href="' . e(site_link('social_' . $k)) . '" aria-label="' . $label . '" target="_blank" rel="noopener">' . ico_social($k) . '</a>';
    }
    echo '</div>';
    echo '<p class="foot-note">' . e(site('footer_address')) . '<br>' . e(site('footer_phone')) . ' · ' . e(site('footer_email')) . '</p>';
    echo '</div>';
    echo '<div class="foot-col"><h4 class="foot-h">Quick Links</h4>';
    foreach ($quick as $label => $p) echo '<a href="' . e(app_url($p)) . '">' . e($label) . '</a>';
    echo '</div>';
    echo '<div class="foot-col"><h4 class="foot-h">Brands</h4>';
    foreach ($brands as $b) echo '<a href="' . e(app_url(['page' => 'collection', 'brand' => $b])) . '">' . e($b) . '</a>';
    echo '</div>';
    echo '<div class="foot-col"><h4 class="foot-h">Customer Services</h4>';
    echo '<a href="' . e(app_url(['page' => 'testdrive'])) . '">Test Drive</a>';
    echo '<a href="' . e(app_url(['page' => 'about'])) . '#enquiry">Enquiry</a>';
    echo '<a href="' . e(app_url(['page' => 'login'])) . '">Login</a>';
    echo '<a href="' . e(app_url(['page' => 'admin'])) . '">Admin</a>';
    echo '</div>';
    echo '<div class="foot-col"><h4 class="foot-h">Connect</h4>';
    foreach (['instagram' => 'Instagram', 'facebook' => 'Facebook', 'youtube' => 'YouTube', 'linkedin' => 'LinkedIn'] as $k => $label){
        echo '<a href="' . e(site_link('social_' . $k)) . '" target="_blank" rel="noopener">' . $label . '</a>';
    }
    echo '<p class="foot-note">' . e(site('footer_hours')) . '</p>';
    echo '</div>';
    echo '</div>';
    echo '<div class="foot-bar">';
    echo '<span>© ' . date('Y') . ' <b>LUXE MOTORS</b> · Luxury Automotive · ' . e(site('footer_address')) . '</span>';
    echo '<span class="foot-credit">Designed &amp; Developed by <i>Desai Ruhi &amp; Parmar Karishma</i></span>';
    echo '</div>';
    echo '</div></footer>' . "\n";
}
