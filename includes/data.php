<?php
/* ================================================================
   data.php — fixed content that is not stored in the database:
   photo links used by the pages, the brand cards, the showroom zones
   and the opening animation. (Cars, customers, bookings, etc. live
   in MySQL — see database/luxe_motors.sql)
   To change a photo, change its link here.
   ================================================================ */

/* ---- verified Wikimedia Commons imagery (model-accurate) ---- */
$W = [
    /* Rolls-Royce Cullinan */
    'cullinan'      => 'https://thumb.wikimedia.org/wikipedia/commons/thumb/7/79/2019_Rolls-Royce_Cullinan_in_Arctic_White%2C_front_left.jpg/1920px-2019_Rolls-Royce_Cullinan_in_Arctic_White%2C_front_left.jpg',
    'cullinan_fr'   => 'https://thumb.wikimedia.org/wikipedia/commons/thumb/0/0d/2019_Rolls-Royce_Cullinan_V12_Automatic_6.75_Front.jpg/1920px-2019_Rolls-Royce_Cullinan_V12_Automatic_6.75_Front.jpg',
    'cullinan_re'   => 'https://thumb.wikimedia.org/wikipedia/commons/thumb/1/17/2019_Rolls-Royce_Cullinan_in_Arctic_White%2C_rear_right.jpg/1920px-2019_Rolls-Royce_Cullinan_in_Arctic_White%2C_rear_right.jpg',
    'cullinan_dash' => 'https://thumb.wikimedia.org/wikipedia/commons/thumb/4/40/2019_Rolls-Royce_Cullinan_dashboard%2C_Greenwich_2019.jpg/1920px-2019_Rolls-Royce_Cullinan_dashboard%2C_Greenwich_2019.jpg',
    /* Rolls-Royce Ghost */
    'ghost'         => 'https://thumb.wikimedia.org/wikipedia/commons/thumb/5/5c/Rolls-Royce_Ghost_II_deep_blue_%281%29.jpg/1920px-Rolls-Royce_Ghost_II_deep_blue_%281%29.jpg',
    'ghost_b'       => 'https://thumb.wikimedia.org/wikipedia/commons/thumb/c/c7/Rolls-Royce_Ghost_II_deep_blue_%282%29.jpg/1920px-Rolls-Royce_Ghost_II_deep_blue_%282%29.jpg',
    'ghost_black'   => 'https://thumb.wikimedia.org/wikipedia/commons/thumb/b/b7/Rolls-Royce_Ghost_I_Series_II_black.jpg/1920px-Rolls-Royce_Ghost_I_Series_II_black.jpg',
    /* Rolls-Royce Phantom VIII */
    'phantom'       => 'https://thumb.wikimedia.org/wikipedia/commons/thumb/8/86/Rolls-Royce_Phantom_VIII_EWB_Genf_2018.jpg/1920px-Rolls-Royce_Phantom_VIII_EWB_Genf_2018.jpg',
    'phantom_fr'    => 'https://commons.wikimedia.org/wiki/Special:Redirect/file/Rolls-Royce_Phantom%2C_Geneva_International_Motor_Show_2018%2C_Le_Grand-Saconnex_%281X7A1220%29.jpg?width=1600',
    'phantom_001'   => 'https://upload.wikimedia.org/wikipedia/commons/7/75/Rolls-Royce_Phantom_VIII_001.jpg',
    /* Rolls-Royce Spectre */
    'spectre'       => 'https://thumb.wikimedia.org/wikipedia/commons/thumb/8/87/2023_Rolls-Royce_Spectre.jpg/1920px-2023_Rolls-Royce_Spectre.jpg',
    'spectre_b'     => 'https://thumb.wikimedia.org/wikipedia/commons/thumb/f/fb/Rolls_Royce_Spectre_001.jpg/1920px-Rolls_Royce_Spectre_001.jpg',
    'spectre_side'  => 'https://thumb.wikimedia.org/wikipedia/commons/thumb/a/a2/Rolls-Royce_Spectre_Anthracite_%2815%29.jpg/1920px-Rolls-Royce_Spectre_Anthracite_%2815%29.jpg',
    /* Porsche */
    'p911'          => 'https://thumb.wikimedia.org/wikipedia/commons/thumb/4/47/Porsche_992%2C_GIMS_2019%2C_Le_Grand-Saconnex_%28GIMS9990%29.jpg/1920px-Porsche_992%2C_GIMS_2019%2C_Le_Grand-Saconnex_%28GIMS9990%29.jpg',
    'p911_b'        => 'https://thumb.wikimedia.org/wikipedia/commons/thumb/3/38/Porsche_992_Carrera_S_coupe_IMG_5832.jpg/1920px-Porsche_992_Carrera_S_coupe_IMG_5832.jpg',
    'p911_c'        => 'https://thumb.wikimedia.org/wikipedia/commons/thumb/b/b8/Porsche_992_Carrera_S_coupe_IMG_5838.jpg/1920px-Porsche_992_Carrera_S_coupe_IMG_5838.jpg',
    'taycan'        => 'https://thumb.wikimedia.org/wikipedia/commons/thumb/1/18/Porsche_Taycan_IAA_2019_JM_0787.jpg/1920px-Porsche_Taycan_IAA_2019_JM_0787.jpg',
    'taycan_side'   => 'https://thumb.wikimedia.org/wikipedia/commons/thumb/f/f5/Porsche_Taycan_4S_1X7A0337.jpg/1920px-Porsche_Taycan_4S_1X7A0337.jpg',
    'cayenne'       => 'https://thumb.wikimedia.org/wikipedia/commons/thumb/4/49/Porsche_Cayenne%2C_IAA_2017_%281Y7A2256%29.jpg/1920px-Porsche_Cayenne%2C_IAA_2017_%281Y7A2256%29.jpg',
    'cayenne_fr'    => 'https://thumb.wikimedia.org/wikipedia/commons/thumb/f/fd/2019_Porsche_Cayenne_V6_Tiptronic_3.0_Front.jpg/1920px-2019_Porsche_Cayenne_V6_Tiptronic_3.0_Front.jpg',
    'panamera'      => 'https://commons.wikimedia.org/wiki/Special:Redirect/file/Porsche_Panamera_Turbo_S_Sport_Turismo_e-hybrid%2C_70_Years_Porsche_Sports_Car%2C_Berlin_%281X7A3892%29.jpg?width=1600',
    'panamera_b'    => 'https://thumb.wikimedia.org/wikipedia/commons/thumb/a/a0/Porsche_Panamera_Sport_Turismo_e-Hybrid_IMG_0621_%282%29.jpg/1920px-Porsche_Panamera_Sport_Turismo_e-Hybrid_IMG_0621_%282%29.jpg',
    'macan'         => 'https://thumb.wikimedia.org/wikipedia/commons/thumb/9/9c/2022_Porsche_Macan_1X7A6048.jpg/1920px-2022_Porsche_Macan_1X7A6048.jpg',
    'macan_b'       => 'https://thumb.wikimedia.org/wikipedia/commons/thumb/3/3b/Porsche_Macan_T_1X7A6049.jpg/1920px-Porsche_Macan_T_1X7A6049.jpg',
    /* BMW M */
    'm5'            => 'https://thumb.wikimedia.org/wikipedia/commons/thumb/3/31/2018_BMW_M5_Automatic_4.4.jpg/1920px-2018_BMW_M5_Automatic_4.4.jpg',
    'm5_b'          => 'https://thumb.wikimedia.org/wikipedia/commons/thumb/e/e1/BMW_M5_%28F90%29_1X7A6242.jpg/1920px-BMW_M5_%28F90%29_1X7A6242.jpg',
    'm5_c'          => 'https://thumb.wikimedia.org/wikipedia/commons/thumb/a/aa/BMW_M5_%28F90%29_Washington_DC_Metro_Area%2C_USA_%281%29.jpg/1920px-BMW_M5_%28F90%29_Washington_DC_Metro_Area%2C_USA_%281%29.jpg',
];

/* use a saved copy of each photo when one exists (see photo() in helpers.php) */
foreach ($W as $k => $v) $W[$k] = photo($v);

/* ---- shared luxury cabin photography ---- */
$INT_BMW = px(15822324, 1200, 760);   /* modern cabin & tech   */
$INT_M   = px(36742939, 1200, 760);   /* driver dashboard      */
$INT_MB  = px(11139413, 1200, 760);   /* beige leather, pano   */
$INT_DEF = px(15223424, 1200, 760);   /* cream leather lounge  */
$INT_RR  = px(14973527, 1200, 760);   /* wood & leather craft  */
$INT_POR = px(36742939, 1200, 760);   /* cockpit controls      */
$INT_GEN = px(15264154, 1200, 760);   /* open door, warm light */
$INT_SEAT= px(18198200, 1200, 760);   /* leather close-up      */
$INT_VIO = px(12043278, 1200, 760);   /* violet craft interior */

/* ---- brand showcase ---- */
$BRANDS = [
    ['name'=>'BMW','img'=>px(33419739,1400,900),'zone'=>'bmw','blurb'=>'Sheer driving pleasure — executive sedans and SUVs from Munich, defined by balance and precision.','filter'=>['page'=>'collection','brand'=>'BMW']],
    ['name'=>'Mercedes-Benz','img'=>px(20123634,1400,1000),'zone'=>'mercedes','blurb'=>'The inventor of the automobile, still writing its future. Comfort, safety and quiet authority.','filter'=>['page'=>'collection','brand'=>'Mercedes-Benz']],
    ['name'=>'Defender','img'=>px(19721321,1400,1000),'zone'=>'defender','blurb'=>'Capability made iconic. The shape of adventure since 1948, refined for the modern explorer.','filter'=>['page'=>'collection','brand'=>'Defender']],
    ['name'=>'Rolls-Royce','img'=>$W['cullinan_fr'],'zone'=>'rolls','blurb'=>'Strive for perfection. Hand-built motor cars from Goodwood, commissioned by the world’s few.','filter'=>['page'=>'collection','brand'=>'Rolls-Royce']],
    ['name'=>'Porsche','img'=>$W['p911'],'zone'=>'porsche','blurb'=>'There is no substitute. Sports cars and GTs engineered around the driver, from Zuffenhausen.','filter'=>['page'=>'collection','brand'=>'Porsche']],
];

/* ---- virtual showroom zones ---- */
$ZONES = [
    ['name'=>'BMW Zone','img'=>px(9460614,1600,900),'zone'=>'bmw','copy'=>'Executive sedans and luxury SAVs — the 3, 5 and 7 Series alongside the X family, presented under soft gallery light.',
     'filter'=>['page'=>'collection','brand'=>'BMW'],'models'=>['3 Series','5 Series','7 Series','X5','X7']],
    ['name'=>'M Performance Zone','img'=>px(30166138,1600,900),'zone'=>'m','copy'=>'The fastest letter in the alphabet. M3, M4, M5, M8 and XM — engineering sharpened on the Nürburgring.',
     'filter'=>['page'=>'collection','brand'=>'BMW M'],'models'=>['M3','M4','M5','M8','XM']],
    ['name'=>'Mercedes Zone','img'=>px(35417660,1600,900),'zone'=>'mercedes','copy'=>'From the athletic C-Class to the flagship S-Class — the three-pointed star in all its serenity.',
     'filter'=>['page'=>'collection','brand'=>'Mercedes-Benz'],'models'=>['C-Class','E-Class','S-Class','GLC','GLE']],
    ['name'=>'Luxury Lounge','img'=>$W['phantom'],'zone'=>'rolls','copy'=>'Ghost, Phantom, Cullinan and Spectre — Rolls-Royce motor cars presented as commissioned art.',
     'filter'=>['page'=>'collection','brand'=>'Rolls-Royce'],'models'=>['Ghost','Phantom','Cullinan','Spectre']],
    ['name'=>'Performance Zone','img'=>$W['p911_b'],'zone'=>'porsche','copy'=>'The 911 shrine and its siblings — Taycan, Panamera, Cayenne and Macan for every flavour of Porsche.',
     'filter'=>['page'=>'collection','brand'=>'Porsche'],'models'=>['911','Cayenne','Panamera','Macan','Taycan']],
];

/* ---- cinematic intro frames (real photographs) ---- */
$INTRO_CARS = [
    ['img'=>px(30166138,1100,700), 'cap'=>'BMW · M4 Competition', 'cls'=>'ic1'],
    ['img'=>$W['spectre'],          'cap'=>'Rolls-Royce · Spectre','cls'=>'ic2'],
    ['img'=>px(20123634,1100,700), 'cap'=>'Mercedes-Benz · S-Class','cls'=>'ic3'],
];
