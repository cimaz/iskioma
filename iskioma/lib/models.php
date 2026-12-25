<?php
// Ίσκιωμα — τι «δείχνει» κάθε εργαλείο. Όλη η τύχη και όλη η γνώση για το φάντασμα μένουν στον server,
// ώστε κάθε κινητό της παρτίδας να βλέπει το ίδιο φάντασμα και να μη φαίνεται τίποτα στον browser.

function isk_rand(): float { return random_int(0, 1000000) / 1000000; }

function isk_has(array $game, string $evidence): bool {
    return in_array($evidence, ISK_GHOSTS[$game['ghost']][1], true);
}

/** Distance in squares from a cell to the centre of the ghost's room; another floor counts as far away. */
function isk_distance(array $game, string $cell, array $area): float {
    [$c, $r] = isk_parse_cell($cell);
    $g = isk_areas()[$game['room']];
    return hypot($c - $g['cx'], $r - $g['cy']) + ($area['floor'] === $g['floor'] ? 0 : 14);
}

function isk_model_thermo(array $game, string $cell, array $area): array {
    $noise = (isk_rand() - .5) * .8;
    if ($area['id'] === $game['room']) {
        // Με «Παγωνιά»: ΠΑΝΤΑ κάτω από 0 (−1,5 έως −4,5 °C), σε κάθε μέτρηση.
        $t = isk_has($game, 'freeze') ? -1.5 - isk_rand() * 3 : 9 + $noise;
    } elseif ($area['outdoor']) {
        $t = 6.5 + $noise;
    } else {
        $d = isk_distance($game, $cell, $area);
        $t = max(9.5, 17.5 - 7.5 * exp(-$d / 9) + $noise);   // έξω από το δωμάτιο του φαντάσματος: ποτέ κάτω από 0
    }
    $t = round($t, 1);
    return ['temp' => $t, 'log' => str_replace('.', ',', number_format($t, 1)) . ' °C', 'found' => $t < 0];
}

function isk_model_emf(array $game, string $cell, array $area): array {
    $roll = isk_rand();
    if ($area['id'] === $game['room']) {
        if (isk_has($game, 'emf') && $roll < .5) $l = 5;
        else $l = $roll < .75 ? 3 : ($roll < .92 ? 4 : 2);
    } elseif ($area['outdoor']) {
        $l = 1;
    } else {
        $d = isk_distance($game, $cell, $area);
        $l = $d < 9 ? ($roll < .55 ? 2 : ($roll < .85 ? 1 : 3)) : ($d < 16 ? ($roll < .3 ? 2 : 1) : 1);
    }
    return ['level' => $l, 'log' => 'EMF ' . $l, 'found' => $l === 5];
}

function isk_model_uv(array $game, string $cell, array $area, string $surface): array {
    $prints = $area['id'] === $game['room'] && isk_has($game, 'prints') && $surface === $game['surface'];
    return ['prints' => $prints];          // το αποτέλεσμα καταγράφεται όταν τελειώσει ο έλεγχος (action=log)
}

function isk_model_orb(array $game, string $cell, array $area): array {
    $n = 0;
    if ($area['id'] === $game['room'] && isk_has($game, 'orb')) {
        if (isk_rand() < .85) $n++;
        if (isk_rand() < .35) $n++;
    }
    return ['orbs' => $n];                 // καταγράφεται όταν τελειώσει η παρακολούθηση (action=log)
}

function isk_model_radio(array $game, string $cell, array $area, bool $dark, int $q): array {
    $q = max(0, min(count(ISK_QUESTIONS) - 1, $q));
    $answers = ISK_QUESTIONS[$q][1];
    $reply = null;
    if ($dark && $area['id'] === $game['room'] && isk_has($game, 'radio') && isk_rand() < .6) {
        $reply = $answers[random_int(0, count($answers) - 1)];
    }
    $log = $reply ? '«' . $reply . '»' : ($dark ? 'Παράσιτα' : 'Παράσιτα (φώτα αναμμένα)');
    return ['reply' => $reply, 'log' => $log, 'found' => (bool)$reply];
}

function isk_model_mirror(array $game, string $cell, array $area): array {
    $shadow = $area['id'] === $game['room'] && isk_has($game, 'mirror') && isk_rand() < .7;
    return ['shadow' => $shadow, 'log' => $shadow ? 'Σκιά' : 'Τίποτα', 'found' => $shadow];
}
