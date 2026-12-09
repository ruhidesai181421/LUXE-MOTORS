<?php
/* ================================================================
   settings.php — the website texts that the admin can change
   (Admin → Website Content). They live in the `settings` table.
   If a text was never changed, the default written below is used.

   Writing titles in the admin form:
     |        starts a new line
     *word*   shows the word in italics
   Writing {cars} shows the number of cars in the collection.
   ================================================================ */

$SETTINGS = [];   /* values saved by the admin: ['hero_title' => '...'] */

function site_defaults(){
    /* key => [group, label, default text, kind] */
    return [
        'hero_eyebrow'   => ['Home page — top banner', 'Small line above the title', 'Luxe Motors · Multi-Marque Showroom', 'line'],
        'hero_title'     => ['Home page — top banner', 'Main title', 'The art of|the *drive.*', 'line'],
        'hero_text'      => ['Home page — top banner', 'Text under the title', 'Five marques, {cars} motorcars, one cinematic showroom — curated, coloured and matched to the way you live.', 'text'],
        'hero_btn1'      => ['Home page — top banner', 'First button', 'Explore the Collection', 'line'],
        'hero_btn2'      => ['Home page — top banner', 'Second button', 'Request a Test Drive', 'line'],

        'featured_title' => ['Home page — sections', 'Featured cars: title', 'Handpicked for the|*connoisseur.*', 'line'],
        'marque_title'   => ['Home page — sections', 'Five marques: title', 'Five marques.|*One considered collection.*', 'line'],
        'marque_text'    => ['Home page — sections', 'Five marques: text', 'Explore the character of every marque in the LUXE MOTORS collection.', 'line'],
        'm_title'        => ['Home page — sections', 'BMW M: title', 'BMW M *Performance.*', 'line'],
        'm_text'         => ['Home page — sections', 'BMW M: text', 'Born on the Nürburgring, finished by hand in München. Keep scrolling — the hall glides.', 'text'],
        'suite_title'    => ['Home page — sections', 'Signature tools: title', 'Three tools,|made only for *you.*', 'line'],
        'story_title'    => ['Home page — sections', 'Car Story: title', 'Every motorcar|has a *story.*', 'line'],
        'story_text'     => ['Home page — sections', 'Car Story: text', 'Six cinematic chapters per vehicle — exterior, interior, performance, technology, comfort and the luxury experience — told in full-screen editorial scenes.', 'text'],
        'showroom_title' => ['Home page — sections', 'Virtual showroom: title', 'Walk the glass hall *tonight.*', 'line'],
        'why_title'      => ['Home page — sections', 'Why choose us: title', 'Why guests choose|*Luxe Motors.*', 'line'],
        'why_text'       => ['Home page — sections', 'Why choose us: text', 'A small, deliberate showroom: five marques, honest specifications, and concierge care from first scroll to first drive.', 'text'],
        'voices_title'   => ['Home page — sections', 'Owner reviews: title', 'What our owners *say.*', 'line'],
        'cta_title'      => ['Home page — closing banner', 'Title', 'Your next drive|starts *here.*', 'line'],
        'cta_text'       => ['Home page — closing banner', 'Text', '{cars} motorcars are waiting in the hall. Choose yours, colour it, match it — then come and feel it.', 'text'],

        'footer_about'   => ['Footer and contact', 'Short description', 'A curated luxury car showroom — where BMW, Mercedes-Benz, Defender, Rolls-Royce and Porsche are presented the way they deserve to be.', 'text'],
        'footer_address' => ['Footer and contact', 'Address', 'Showroom Boulevard 27, Ahmedabad', 'line'],
        'footer_phone'   => ['Footer and contact', 'Phone', '+91 98765 42000', 'line'],
        'footer_email'   => ['Footer and contact', 'Email', 'concierge@luxemotors.in', 'line'],
        'footer_hours'   => ['Footer and contact', 'Opening hours', 'Mon – Sat · 10:00 – 20:00 IST', 'line'],
        'social_instagram' => ['Footer and contact', 'Instagram link (https://…)', '', 'url'],
        'social_facebook'  => ['Footer and contact', 'Facebook link (https://…)', '', 'url'],
        'social_youtube'   => ['Footer and contact', 'YouTube link (https://…)', '', 'url'],
        'social_linkedin'  => ['Footer and contact', 'LinkedIn link (https://…)', '', 'url'],
    ];
}

/* Read what the admin saved (called once from boot.php / admin.php) */
function load_settings(){
    global $SETTINGS;
    $SETTINGS = [];
    foreach (db_all("SELECT skey, svalue FROM settings") as $r) $SETTINGS[$r['skey']] = (string)$r['svalue'];
}

/* The text for one setting: saved value, or the default */
function site($key){
    global $SETTINGS, $CARS;
    $d = site_defaults();
    $v = (isset($SETTINGS[$key]) && $SETTINGS[$key] !== '') ? $SETTINGS[$key] : ($d[$key][2] ?? '');
    return str_replace('{cars}', (string)count($CARS), $v);
}

/* A title as safe HTML: | = new line, *word* = italics */
function site_html($key){
    $t = e(site($key));
    $t = preg_replace('/\*(.+?)\*/', '<em class="it">$1</em>', $t);
    return str_replace('|', '<br>', $t);
}

/* A link from the settings: only real web addresses are used */
function site_link($key){
    $u = site($key);
    return preg_match('~^https?://~i', $u) ? $u : '#';
}
