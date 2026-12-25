<?php
// Ίσκιωμα — JSON API. Όλα τα αιτήματα είναι POST με σώμα JSON: {"action": "...", ...}
// Ο παίκτης κάθε κινητού αναγνωρίζεται από cookie (δίνεται με action=claim).
declare(strict_types=1);
require __DIR__ . '/lib/bootstrap.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function out(array $data, int $status = 200): never {
    global $ISK_MARK;
    // Πέτυχε ενέργεια του ερευνητή: μετρά ως η ενέργεια της σειράς του (εκτός από βρισιά που δεν αναγνωρίστηκε).
    if ($ISK_MARK && $status === 200 && !empty($data['ok']) && ($data['matched'] ?? true) !== false) isk_action_mark($ISK_MARK[0], $ISK_MARK[1]);
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}
function fail(string $msg, int $status = 400): never { out(['ok' => false, 'error' => $msg], $status); }

// Μία ενέργεια σε κάθε σειρά: οι ενέργειες του ερευνητή περνούν από έλεγχο σειράς, και όταν πετύχουν «σημειώνονται».
const ISK_ACTIONS = ['measure', 'notebook', 'equip', 'candle', 'power_on', 'read', 'search', 'kerchief_burn', 'insult', 'salt',
                     'sprinkle', 'dig', 'burn', 'lie', 'name', 'spell', 'quest', 'defend'];
$ISK_MARK = null;   // [game, action] όταν η ενέργεια πρέπει να σημειωθεί αν πετύχει

if ($_SERVER['REQUEST_METHOD'] !== 'POST') fail('Μόνο POST.', 405);
$in = json_decode(file_get_contents('php://input') ?: '{}', true);
if (!is_array($in)) fail('Μη έγκυρο αίτημα.');
$action = (string)($in['action'] ?? '');

try {
    if ($action === 'create') {
        $players = is_array($in['players'] ?? null) ? array_values($in['players']) : [];
        $ghostPlayer = (bool)($in['ghost_player'] ?? false);
        $truck = is_array($in['truck'] ?? null) ? array_map('strval', $in['truck']) : [];
        $pills = (int)($in['pills'] ?? ISK_PILLS_DEFAULT);
        $defense = is_array($in['defense'] ?? null) ? array_map('intval', $in['defense']) : ISK_DEFENSE_DEFAULT;
        if ($err = isk_setup_error($players, $ghostPlayer, $truck, $pills, $defense)) fail($err);
        $g = isk_create_game($players, $ghostPlayer, $truck, (int)($in['map'] ?? 0) ?: null, $pills, $defense);
        out(['ok' => true, 'code' => $g['code']]);
    }

    $code = (string)($in['code'] ?? '');
    $game = isk_game($code);
    if (!$game) fail('Δεν υπάρχει παρτίδα με αυτόν τον κωδικό.', 404);
    $me = isk_current_player($game);

    /** The investigator using a tool must be this phone's player and must carry it. */
    $requireTool = function (string $tool) use ($game, $me): array {
        if (!$me) fail('Διάλεξε πρώτα ποιος παίκτης είσαι, από τη σελίδα της παρτίδας.', 403);
        if ($me['role'] !== 'investigator') fail('Το φάντασμα δεν χρησιμοποιεί τα εργαλεία των ερευνητών.', 403);
        if (!in_array($tool, isk_tools_of($me), true)) fail('Δεν κουβαλάς αυτό το εργαλείο. Πάρ\' το από το φορτηγό, στην Είσοδο.', 403);
        if ($game['ended_at']) fail('Η παρτίδα έχει τελειώσει.', 409);
        return $me;
    };

    /** Όσο η παρτίδα είναι σε παύση, οι παίκτες δεν κάνουν ενέργειες. */
    $requireRunning = function () use ($game): void {
        if (isk_paused($game) && !$game['ended_at']) fail('Η παρτίδα είναι σε παύση. Συνεχίζει από την οθόνη τραπεζιού.', 409);
    };

    if (in_array($action, ISK_ACTIONS, true)) {
        $gate = isk_action_gate($game, $me, $action);
        if (isset($gate['error'])) fail($gate['error'], 409);
        if ($gate['mark']) $ISK_MARK = [$game, $action];
    }

    switch ($action) {
        case 'next': {   // «Επόμενος»: τελειώνει η σειρά αυτού που παίζει (ή, από την οθόνη τραπεζιού, παρακάμπτεται)
            $requireRunning();
            $res = isk_next_turn($game, $me, !empty($in['force']));
            if (isset($res['error'])) fail($res['error'], 409);
            $g = isk_game($game['code']);
            out($res + ['turn' => isk_turn_view($g, $me ? isk_current_player($g) : null), 'sanity' => isk_sanity_state($g), 'players' => isk_public_players($g['code'])]);
        }

        case 'lie':      // σίδερο στο προσκέφαλο (Μόρα)
        case 'name':     // αληθινό όνομα (Στοιχειό)
        case 'spell':    // το ξόρκι του κύκλου (Λάμια)
        case 'quest': {  // ανεκπλήρωτη υπόθεση (Γελλώ)
            $requireRunning();
            $cell = strtoupper((string)($in['cell'] ?? ''));
            if ($action === 'quest') { if ($err = isk_provoke($game, $me, 'quest', $cell)) fail($err, 409); $res = ['ok' => true, 'ended' => (bool)isk_game($game['code'])['ended_at']]; }
            else $res = $action === 'lie' ? isk_lie($game, $me, $cell) : ($action === 'name' ? isk_say_name($game, $me, $cell, (string)($in['text'] ?? '')) : isk_spell($game, $me, $cell));
            if (isset($res['error'])) fail($res['error'], 409);
            out($res + ['players' => isk_public_players($game['code'])]);
        }

        case 'pause': {   // από την οθόνη τραπεζιού: παύση ή συνέχεια
            if ($err = isk_set_pause($game, (bool)($in['paused'] ?? true))) fail($err, 409);
            $game = isk_game($game['code']);
            out(['ok' => true, 'sanity' => isk_sanity_state($game)]);
        }

        case 'pos': {   // ο ερευνητής δηλώνει πού στέκεται (από τον επιλογέα θέσης)
            if (!$me) fail('Διάλεξε πρώτα ποιος παίκτης είσαι.', 403);
            if ($err = isk_set_pos($game, $me, strtoupper((string)($in['cell'] ?? '')))) fail($err);
            out(['ok' => true, 'players' => isk_public_players($game['code'])]);
        }


        case 'provoke': {   // οι ερευνητές δοκίμασαν μέθοδο εξόντωσης ή χρησιμοποίησαν αντικείμενο
            $requireRunning();
            if (!$me) fail('Διάλεξε πρώτα ποιος παίκτης είσαι.', 403);
            if ($game['ended_at']) fail('Η παρτίδα έχει τελειώσει.', 409);
            if ($err = isk_provoke($game, $me, (string)($in['item'] ?? ''), strtoupper((string)($in['cell'] ?? '')))) fail($err);
            out(['ok' => true, 'ended' => (bool)isk_game($game['code'])['ended_at']]);
        }

        case 'read': {   // μία σελίδα του εξορκισμού (Δαιμόνιο)
            $requireRunning();
            if (!$me) fail('Διάλεξε πρώτα ποιος παίκτης είσαι.', 403);
            $res = isk_read($game, $me, strtoupper((string)($in['cell'] ?? '')));
            if (isset($res['error'])) fail($res['error'], 409);
            $g = isk_game($game['code']);
            out($res + ['players' => isk_public_players($game['code']), 'read' => isk_read_view($g, isk_current_player($g))]);
        }

        case 'search':        // ψάξιμο σε κρυψώνα (μαντήλι)
        case 'kerchief_drop': // αφήνει το μαντήλι κάτω
        case 'kerchief_burn': {  // καίει το μαντήλι
            $requireRunning();
            if (!$me) fail('Διάλεξε πρώτα ποιος παίκτης είσαι.', 403);
            $cell = strtoupper((string)($in['cell'] ?? ''));
            $res = $action === 'search' ? isk_search($game, $me, $cell) : ($action === 'kerchief_drop' ? isk_kerchief_drop($game, $me, $cell) : isk_kerchief_burn($game, $me));
            if (isset($res['error'])) fail($res['error'], 409);
            $g = isk_game($game['code']);
            out($res + ['players' => isk_public_players($game['code']), 'kerchief' => isk_kerchief_view($g, isk_current_player($g))]);
        }

        case 'insult': {   // βρισιά στο φάντασμα, όπως την άκουσε το κινητό (μέθοδος της Έμπουσας)
            $requireRunning();
            if (!$me) fail('Διάλεξε πρώτα ποιος παίκτης είσαι.', 403);
            $heard = array_slice(array_map('strval', is_array($in['heard'] ?? null) ? $in['heard'] : [(string)($in['heard'] ?? '')]), 0, 10);
            $res = isk_insult($game, $me, strtoupper((string)($in['cell'] ?? '')), $heard);
            if (isset($res['error'])) fail($res['error'], 409);
            $g = isk_game($game['code']);
            out($res + ['players' => isk_public_players($game['code']), 'insult' => isk_insult_view($g, isk_current_player($g))]);
        }

        case 'salt': {   // παγίδα αλατιού (μέθοδος του Αερικού)
            $requireRunning();
            if (!$me) fail('Διάλεξε πρώτα ποιος παίκτης είσαι.', 403);
            $res = isk_salt($game, $me, strtoupper((string)($in['cell'] ?? '')));
            if (isset($res['error'])) fail($res['error'], 409);
            $g = isk_game($game['code']);
            out($res + ['players' => isk_public_players($game['code']), 'salt' => isk_salt_view($g, isk_current_player($g))]);
        }

        case 'sprinkle': {   // ράντισμα του δωματίου με αγιασμό (μέθοδος του Καλικάντζαρου)
            $requireRunning();
            if (!$me) fail('Διάλεξε πρώτα ποιος παίκτης είσαι.', 403);
            $res = isk_sprinkle($game, $me, strtoupper((string)($in['cell'] ?? '')));
            if (isset($res['error'])) fail($res['error'], 409);
            $g = isk_game($game['code']);
            out($res + ['players' => isk_public_players($game['code']), 'sprinkles' => isk_sprinkle_view($g, isk_current_player($g))]);
        }

        case 'dig':     // σκάψιμο του τάφου με το φτυάρι (λείψανα)
        case 'burn': {  // κάψιμο των λειψάνων με τα σπίρτα
            $requireRunning();
            if (!$me) fail('Διάλεξε πρώτα ποιος παίκτης είσαι.', 403);
            $cell = strtoupper((string)($in['cell'] ?? ''));
            $res = $action === 'dig' ? isk_dig($game, $me, $cell) : isk_burn($game, $me, $cell);
            if (isset($res['error'])) fail($res['error'], 409);
            $g = isk_game($game['code']);
            out($res + ['players' => isk_public_players($game['code']), 'grave' => isk_grave_view($g, isk_current_player($g))]);
        }

        case 'toy': {   // ο παίκτης-φάντασμα βάζει το χαμένο παιχνίδι σε δωμάτιο
            $requireRunning();
            if (!$me) fail('Διάλεξε πρώτα ποιος παίκτης είσαι.', 403);
            if ($err = isk_set_toy($game, $me, (string)($in['room'] ?? ''))) fail($err);
            out(['ok' => true, 'toy' => isk_toy_view(isk_game($game['code']))]);
        }

        case 'hunt_try': {   // ο παίκτης-φάντασμα δοκιμάζει να ξεκινήσει κυνήγι· η εφαρμογή ρίχνει
            $requireRunning();
            if (!$me || $me['role'] !== 'ghost') fail('Μόνο ο παίκτης που παίζει το φάντασμα το κάνει αυτό.', 403);
            $res = isk_hunt_try($game);
            if (isset($res['error'])) fail($res['error'], 409);
            $game = isk_game($game['code']);
            out($res + ['ghost' => isk_ghost_state($game), 'sanity' => isk_sanity_state($game)]);
        }

        case 'hunt_end': {
            if ((int)$game['ghost_player'] && (!$me || $me['role'] !== 'ghost')) fail('Το κυνήγι το τελειώνει ο παίκτης που παίζει το φάντασμα.', 403);
            if ($err = isk_hunt_end($game)) fail($err, 409);
            out(['ok' => true]);
        }

        case 'check':
            out(['ok' => true, 'code' => $game['code'], 'ended' => (bool)$game['ended_at'], 'players' => isk_public_players($game['code'])]);

        case 'claim': {   // «Ποιος είσαι;» — αυτό το κινητό γίνεται αυτός ο παίκτης
            $p = isk_claim_player($game, (int)($in['player'] ?? 0));
            if (!$p) fail('Δεν βρέθηκε αυτός ο παίκτης.');
            out(['ok' => true, 'player' => ['id' => (int)$p['id'], 'name' => $p['name'], 'role' => $p['role']]]);
        }

        case 'forget':
            isk_forget_player($game);
            out(['ok' => true]);

        case 'equip': {
            $requireRunning();
            if (!$me) fail('Διάλεξε πρώτα ποιος παίκτης είσαι.', 403);
            if ($game['ended_at']) fail('Η παρτίδα έχει τελειώσει.', 409);
            $err = isk_equip($game, $me, strtoupper((string)($in['cell'] ?? '')), is_array($in['tools'] ?? null) ? $in['tools'] : [],
                             isset($in['pills']) ? (int)$in['pills'] : null,
                             is_array($in['defense'] ?? null) ? $in['defense'] : null);
            if ($err) fail($err);
            out(['ok' => true, 'players' => isk_public_players($game['code']), 'pills' => isk_pills($game), 'defense' => isk_defense_game($game)]);
        }

        case 'candle': {   // ανάβει ένα κερί (κύκλος εξορκισμού)
            $requireRunning();
            if (!$me) fail('Διάλεξε πρώτα ποιος παίκτης είσαι.', 403);
            $res = isk_light_candle($game, $me, strtoupper((string)($in['cell'] ?? '')));
            if (isset($res['error'])) fail($res['error'], 409);
            out($res + ['players' => isk_public_players($game['code'])]);
        }

        case 'defend': {   // αντικείμενο άμυνας στο κυνήγι
            $requireRunning();
            if (!$me) fail('Διάλεξε πρώτα ποιος παίκτης είσαι.', 403);
            $res = isk_use_defense($game, $me, (string)($in['item'] ?? ''));
            if (isset($res['error'])) fail($res['error'], 409);
            out($res + ['players' => isk_public_players($game['code'])]);
        }

        case 'pill': {   // ο ερευνητής παίρνει ένα ηρεμιστικό από αυτά που κουβαλά
            $requireRunning();
            if (!$me) fail('Διάλεξε πρώτα ποιος παίκτης είσαι.', 403);
            if ($err = isk_take_pill($game, $me)) fail($err);
            out(['ok' => true, 'players' => isk_public_players($game['code']), 'sanity' => isk_sanity_state($game)]);
        }

        case 'measure': {
            $tool = (string)($in['tool'] ?? '');
            if (!isset(ISK_TOOLS[$tool])) fail('Άγνωστο εργαλείο.');
            $requireRunning();
            $me = $requireTool($tool);
            $cell = strtoupper((string)($in['cell'] ?? ''));
            $area = isk_area_at($cell);
            if (!$area) fail('Δεν μπορείς να σταθείς σε αυτή τη θέση.');
            isk_set_pos($game, $me, $cell);
            // Όποιος μετρά μέσα στο δωμάτιό του, το θυμώνει.
            if ($area['id'] === $game['room'])
                isk_anger_add($game, ISK_ANGER_ROOM, 'Ο/Η ' . $me['name'] . ' μέτρησε μέσα στο δωμάτιό σου');
            switch ($tool) {
                case 'thermo': $r = isk_model_thermo($game, $cell, $area); break;
                case 'emf':    $r = isk_model_emf($game, $cell, $area); break;
                // Με πεσμένο γενικό όλο το σπίτι είναι σκοτεινό.
                case 'radio':  $r = isk_model_radio($game, $cell, $area, (bool)($in['dark'] ?? false) || isk_power_off($game), (int)($in['q'] ?? 0)); break;
                case 'mirror': $r = isk_model_mirror($game, $cell, $area); break;
                case 'uv':     out(['ok' => true] + isk_model_uv($game, $cell, $area, ($in['surface'] ?? '') === 'win' ? 'win' : 'door'));
                case 'orb':    out(['ok' => true] + isk_model_orb($game, $cell, $area));
            }
            isk_log($game['code'], $tool, $cell, $area['name'], $r['log'], $r['found'], $me['name']);
            // Η σκιά στον καθρέφτη είναι ενέργεια του φαντάσματος: −1 λογική σε όποιον την είδε.
            if ($tool === 'mirror' && $r['found']) isk_sanity_add($game, 'seen', [(int)$me['id']], '', 'Σκιά στον καθρέφτη');
            unset($r['log'], $r['found']);
            out(['ok' => true] + $r);
        }

        case 'notebook': {   // σημειωματάριο: το αφήνω εδώ, το διαβάζω, το μαζεύω
            $requireRunning();
            $me = $requireTool('notebook');
            $res = isk_notebook($game, $me, (string)($in['op'] ?? ''), strtoupper((string)($in['cell'] ?? '')));
            if (isset($res['error'])) fail($res['error'], 409);
            out($res);
        }

        case 'log': {   // αποτέλεσμα του φακού UV και της κάμερας, όταν τελειώσει ο έλεγχος
            $tool = (string)($in['tool'] ?? '');
            if (!in_array($tool, ['uv', 'orb'], true)) fail('Μη έγκυρη καταγραφή.');
            $me = $requireTool($tool);
            $cell = strtoupper((string)($in['cell'] ?? ''));
            $area = isk_area_at($cell);
            if (!$area) fail('Μη έγκυρη καταγραφή.');
            $found = (bool)($in['found'] ?? false);
            if ($tool === 'uv') {
                $where = ($in['surface'] ?? '') === 'win' ? 'στο παράθυρο' : 'στην πόρτα';
                $text = ($found ? 'Αποτυπώματα ' : 'Τίποτα ') . $where;
            } else {
                $text = $found ? 'Orb καταγράφηκε' : (($in['missed'] ?? false) ? 'Κάτι πέρασε, δεν καταγράφηκε' : 'Τίποτα');
            }
            isk_log($game['code'], $tool, $cell, $area['name'], $text, $found, $me['name']);
            // Orb στην κάμερα: ο ερευνητής είδε το φάντασμα στο δωμάτιό του, −1 λογική.
            if ($tool === 'orb' && $found) isk_sanity_add($game, 'seen', [(int)$me['id']], '', 'Orb στην κάμερα');
            out(['ok' => true]);
        }

        case 'feed': {
            $st = isk_db()->prepare('SELECT id, tool, cell, room, result, found, created_at, player FROM readings WHERE code = ? ORDER BY id DESC LIMIT 40');
            $st->execute([$game['code']]);
            $rows = array_map(fn($r) => [
                'id' => (int)$r['id'], 'tool' => ISK_TOOLS[$r['tool']][0] ?? $r['tool'], 'cell' => $r['cell'], 'room' => $r['room'],
                'result' => $r['result'], 'found' => (bool)$r['found'], 'time' => date('H:i', (int)$r['created_at']), 'at' => (int)$r['created_at'], 'player' => $r['player'],
            ], $st->fetchAll());
            $events = array_map(fn($e) => $e + ['time' => date('H:i', (int)$e['at'])], isk_sanity_feed($game));
            foreach (isk_outages($game['code']) as $o) if ($o['on_at'] !== null) {
                $events[] = ['at' => (float)$o['on_at'], 'time' => date('H:i', (int)$o['on_at']), 'power' => true, 'by' => $o['on_by'],
                             'minutes' => round(((float)$o['on_at'] - (float)$o['off_at']) / 60, 1)];
            }
            $isGhost = $me && $me['role'] === 'ghost';
            if ($isGhost && !$game['ended_at']) isk_anger($game, true);   // κρατά τον θυμό ενήμερο (π.χ. Μόρα στο σκοτάδι)
            foreach (isk_glog_feed($game['code'], 40, $isGhost) as $e) $events[] = $e + ['glog' => true];
            out(['ok' => true, 'ended' => (bool)$game['ended_at'], 'readings' => $rows, 'players' => isk_public_players($game['code']),
                 'sanity' => isk_sanity_state($game), 'events' => $events,
                 'autoGhost' => !(int)$game['ghost_player'], 'toy' => isk_toy_view($game), 'grave' => isk_grave_view($game, $me), 'sprinkles' => isk_sprinkle_view($game, $me), 'salt' => isk_salt_view($game, $me), 'insult' => isk_insult_view($game, $me), 'kerchief' => isk_kerchief_view($game, $me), 'read' => isk_read_view($game, $me),
                 'turn' => isk_turn_view($game, $me), 'circle' => isk_circle_view($game, $me), 'lie' => isk_lie_view($game, $me),
                 'hunt' => isk_hunt_view($game, $me),
                 'ghost' => ($me && $me['role'] === 'ghost') ? isk_ghost_state($game) : null]);
        }

        case 'sanity': {
            $requireRunning();   // ενέργεια του φαντάσματος που έγινε στο ταμπλό (ή ηρεμιστικό)
            if (!$me) fail('Διάλεξε πρώτα ποιος παίκτης είσαι.', 403);
            $ids = is_array($in['players'] ?? null) ? $in['players'] : [];
            if ($err = isk_sanity_add($game, (string)($in['kind'] ?? ''), $ids, $me['name'])) fail($err);
            out(['ok' => true, 'sanity' => isk_sanity_state($game), 'players' => isk_public_players($game['code'])]);
        }

        case 'scare': {
            $requireRunning();      // ο παίκτης-φάντασμα δοκιμάζει ένα τρόμαγμα, στη σειρά του
            if (!$me || $me['role'] !== 'ghost') fail('Μόνο ο παίκτης που παίζει το φάντασμα το κάνει αυτό.', 403);
            if ($game['ended_at']) fail('Η παρτίδα έχει τελειώσει.', 409);
            $res = isk_ghost_scare($game, (string)($in['scare'] ?? ''), is_array($in['players'] ?? null) ? $in['players'] : []);
            if (isset($res['error'])) fail($res['error']);
            $game = isk_game($game['code']);
            out(['ok' => true, 'result' => $res ?: null, 'ghost' => isk_ghost_state($game), 'sanity' => isk_sanity_state($game)]);
        }

        case 'power_on': {
            $requireRunning();   // «Σήκωσε τον γενικό» στον πίνακα ρεύματος
            if (!$me) fail('Διάλεξε πρώτα ποιος παίκτης είσαι.', 403);
            if ($err = isk_power_on($game, $me, strtoupper((string)($in['cell'] ?? '')))) fail($err);
            out(['ok' => true, 'sanity' => isk_sanity_state($game)]);
        }

        case 'undo': {
            $requireRunning();
            if (!$me) fail('Διάλεξε πρώτα ποιος παίκτης είσαι.', 403);
            if ($err = isk_sanity_undo($game)) fail($err);
            out(['ok' => true, 'sanity' => isk_sanity_state($game), 'players' => isk_public_players($game['code'])]);
        }

        case 'reveal': {
            // Το αποτέλεσμα. Η παρτίδα κλείνει μόνη της με τη σωστή μέθοδο (provoke)· με «lost» την κλείνει η ομάδα,
            // όταν όλοι οι ερευνητές έγιναν πνεύματα. Το «guess» μένει για παλιές οθόνες.
            if (!$game['ended_at']) {
                $requireRunning();
                $lost = !empty($in['lost']); $guess = (string)($in['guess'] ?? '');
                if (!$lost && !isset(ISK_GHOSTS[$guess])) fail('Η παρτίδα δεν έχει τελειώσει ακόμα.', 409);
                isk_end_game($game, $lost ? 'lost' : 'guess', '', $me['name'] ?? '', $lost ? null : $guess);
                $game = isk_game($game['code']);
            }
            out(['ok' => true] + isk_result($game));
        }
    }
    fail('Άγνωστη ενέργεια.');
} catch (InvalidArgumentException $e) {
    fail($e->getMessage());
} catch (Throwable $e) {
    error_log('[iskioma] ' . $e->getMessage());
    fail('Σφάλμα στον server. Δοκίμασε ξανά.', 500);
}
