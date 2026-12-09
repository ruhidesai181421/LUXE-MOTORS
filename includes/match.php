<?php
/* match.php — LUXE MATCH: scores every car against the visitor's answers
   and returns the three best matches with a percentage and reasons. */

/* ---------- budget bands ---------- */
function budget_band($price){
    if ($price < 7500000)  return 1;
    if ($price < 15000000) return 2;
    if ($price < 30000000) return 3;
    return 4;
}
function budget_label($b){
    return [1 => 'Under ₹ 75 Lakh', '₹ 75 Lakh – ₹ 1.5 Crore', '₹ 1.5 – ₹ 3 Crore', 'Above ₹ 3 Crore'][$b] ?? '';
}

/* ================================================================
   LUXE MATCH — PHP rule-based recommendation engine.
   Scores every car against the guest's answers and returns the
   three best matches with a percentage and human reasons.
   ================================================================ */
function luxe_match($a){
    global $CARS;

    $wantBudget = (int)($a['budget'] ?? 0);          // 1..4
    $wantBrand  = $a['brand']  ?? 'Any';
    $wantType   = $a['type']   ?? 'Any';
    $wantLife   = $a['life']   ?? 'executive';
    $wantUse    = $a['usage']  ?? 'both';
    $wantColour = $a['colour'] ?? 'any';
    $wP = (float)($a['w_perf'] ?? 1);                // 2 / 1 / .3
    $wC = (float)($a['w_comf'] ?? 1);
    $wL = (float)($a['w_lux']  ?? 1);

    /* colour family keywords for the colour-preference rule */
    $colourFamilies = [
        'white'  => ['white','pearl','fuji','english','mineral','carrara','arctic','alpine','polar'],
        'black'  => ['black','obsidian','santorini','diamond','midnight'],
        'silver' => ['silver','grey','gray','skyscraper','selenite','carpathian','frozen','titanium'],
        'blue'   => ['blue','sapphire','royal','gentian','portimao','spectral','tasman','tanzanite'],
        'red'    => ['red','burgundy','toronto','belladonna'],
        'green'  => ['green','emerald','isle of man','pangea','aventurine','sage','turchese'],
    ];

    $lifeNames = [
        'executive'  => 'executive commuting',
        'family'     => 'family journeys',
        'performance'=> 'performance driving',
        'adventure'  => 'adventure & all-terrain',
        'chauffeur'  => 'chauffeured comfort',
        'weekend'    => 'weekend grand touring',
        'eco'        => 'eco-conscious motoring',
    ];

    /* theoretical best score for a "perfect" car under these answers */
    $ideal = 40 + 22 + 18 + 14 + 12 + 5 + (10 * ($wP + $wC + $wL));

    $out = [];
    foreach ($CARS as $c){
        $score = 40; $reasons = [];

        /* budget */
        $band = budget_band($c['price']);
        if ($band === $wantBudget){ $score += 22; $reasons[] = 'Sits precisely inside your ' . budget_label($band) . ' budget.'; }
        elseif (abs($band - $wantBudget) === 1){ $score += 8; $reasons[] = 'Sits just one step from your preferred budget.'; }
        elseif ($band > $wantBudget){ $score -= 14; }
        else { $score -= 4; }

        /* brand */
        $brandHit = ($wantBrand === 'Any');
        if ($wantBrand === 'BMW M' && $c['brand'] === 'BMW' && $c['div'] === 'M') $brandHit = true;
        if ($wantBrand === 'BMW' && $c['brand'] === 'BMW') $brandHit = true;
        if ($wantBrand === $c['brand']) $brandHit = true;
        if ($brandHit && $wantBrand !== 'Any'){ $score += 18; $reasons[] = 'Matches your preferred marque — ' . $wantBrand . '.'; }
        elseif ($wantBrand === 'Any'){ $score += 6; }

        /* vehicle type */
        if ($wantType === 'Any'){ $score += 7; }
        elseif ($c['type'] === $wantType){ $score += 14; $reasons[] = 'Exactly the ' . strtolower($wantType) . ' format you asked for.'; }
        elseif (($wantType === 'Coupé' && $c['type'] === 'Sports Car') || ($wantType === 'Sports Car' && $c['type'] === 'Coupé')){ $score += 8; }
        elseif ($wantType === 'Electric' && $c['fuel'] === 'Electric'){ $score += 12; $reasons[] = 'A pure-electric drivetrain, as requested.'; }

        /* lifestyle tags */
        if (in_array($wantLife, $c['tags'], true)){ $score += 12; $reasons[] = 'Purpose-built for ' . ($lifeNames[$wantLife] ?? $wantLife) . '.'; }
        if ($wantLife === 'weekend' && $c['type'] === 'Sports Car') $score += 4;
        if ($wantLife === 'eco' && $c['fuel'] === 'Electric'){ $score += 8; $reasons[] = 'Zero-emission electric motoring suits your eco focus.'; }

        /* colour preference */
        if ($wantColour !== 'any' && isset($colourFamilies[$wantColour])){
            foreach ($c['col'] as $cc){
                $lc = strtolower($cc[0]); $hit = false;
                foreach ($colourFamilies[$wantColour] as $kw){
                    if (strpos($lc, $kw) !== false){ $hit = true; break; }
                }
                if ($hit){ $score += 6; $reasons[] = 'Offered in ' . $cc[0] . ' — a ' . $wantColour . ' finish, as you prefer.'; break; }
            }
        }

        /* usage */
        if ($wantUse === 'daily'){ $score += $c['c'] / 2; }
        elseif ($wantUse === 'weekend'){ $score += $c['p'] / 2; }
        else { $score += ($c['c'] + $c['p']) / 4; }

        /* priorities */
        $score += $c['p'] * $wP + $c['c'] * $wC + $c['l'] * $wL;
        if ($wP >= 2 && $c['p'] >= 8) $reasons[] = 'Performance is your top priority and this delivers (' . $c['power'] . ').';
        if ($wL >= 2 && $c['l'] >= 9) $reasons[] = 'Crafted for the highest tier of luxury you prioritised.';
        if ($wC >= 2 && $c['c'] >= 8) $reasons[] = 'Ride comfort scores superbly against your priorities.';

        $pct = (int)round(($score / $ideal) * 100);
        $pct = max(68, min(99, $pct));
        $out[] = ['car' => $c, 'score' => $score, 'pct' => $pct, 'reasons' => array_slice($reasons, 0, 4)];
    }

    usort($out, function($x, $y){ return $y['score'] <=> $x['score']; });
    return array_slice($out, 0, 3);
}
