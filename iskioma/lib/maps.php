<?php
// Ίσκιωμα — χάρτες. Κάθε χάρτης είναι το JSON του Σχεδιαστή χαρτών (mapbuilder).
// Στη βάση: ο πίνακας maps. Κάθε παρτίδα κρατά δικό της αντίγραφο του χάρτη τη στιγμή που ξεκινά,
// ώστε μια αλλαγή χάρτη να μην επηρεάζει παρτίδες που ήδη παίζονται.
declare(strict_types=1);

const ISK_MAP_KINDS = ['room', 'outdoor', 'entry'];
const ISK_MAP_OBJECTS = ['breaker', 'stairs', 'hide', 'truck', 'start', 'obstacle', 'grave', 'mirror', 'altar', 'item', 'marker'];
const ISK_MAP_MAX_BYTES = 1048576;
const ISK_DEFAULT_MAP_FILE = __DIR__ . '/maps/archontiko.json';

// ---------- έλεγχος και καθαρισμός ----------

/**
 * Ελέγχει ένα χάρτη από τον Σχεδιαστή και κρατά μόνο τα πεδία που ξέρουμε.
 * Επιστρέφει [λάθη, καθαρός χάρτης]. Με λάθη, ο χάρτης δεν μπαίνει στο παιχνίδι.
 */
function isk_map_validate($d): array {
    $E = [];
    if (!is_array($d)) return [['Το αρχείο δεν είναι χάρτης του Ίσκιωμα.'], null];
    $name = trim((string)($d['name'] ?? ''));
    if ($name === '' || mb_strlen($name) > 60) $E[] = 'Ο χάρτης χρειάζεται όνομα έως 60 χαρακτήρες.';
    $cols = $d['cols'] ?? null; $rows = $d['rows'] ?? null;
    if (!is_int($cols) || $cols < 4 || $cols > 26) $E[] = 'Οι στήλες πρέπει να είναι από 4 έως 26.';
    if (!is_int($rows) || $rows < 4 || $rows > 99) $E[] = 'Οι σειρές πρέπει να είναι από 4 έως 99.';
    if ($E) return [$E, null];

    // όροφοι
    $floors = [];
    foreach ((array)($d['floors'] ?? []) as $f) {
        $fn = trim((string)($f['name'] ?? '')); $r0 = $f['r0'] ?? null; $r1 = $f['r1'] ?? null;
        if ($fn === '' || !is_int($r0) || !is_int($r1) || $r0 < 1 || $r1 > $rows || $r0 > $r1) { $E[] = 'Ένας όροφος δεν έχει σωστό όνομα ή σειρές.'; continue; }
        if ($floors && $r0 <= end($floors)['r1']) $E[] = "Ο όροφος «{$fn}» επικαλύπτει τον προηγούμενο.";
        $floors[] = ['name' => mb_substr($fn, 0, 30), 'r0' => $r0, 'r1' => $r1];
    }
    if (!$floors || count($floors) > 4) $E[] = 'Ο χάρτης χρειάζεται 1 έως 4 ορόφους.';
    $floorOf = function (int $r) use ($floors): int { foreach ($floors as $i => $f) if ($r >= $f['r0'] && $r <= $f['r1']) return $i; return -1; };

    // χώροι
    $areas = [];
    foreach ((array)($d['areas'] ?? []) as $a) {
        $id = (string)($a['id'] ?? ''); $an = trim((string)($a['name'] ?? '')); $kind = (string)($a['kind'] ?? '');
        if (!preg_match('/^[A-Za-z0-9_-]{1,40}$/', $id) || isset($areas[$id])) { $E[] = 'Ένας χώρος έχει άκυρο ή διπλό αναγνωριστικό.'; continue; }
        if ($an === '' || mb_strlen($an) > 40) $E[] = 'Κάθε χώρος χρειάζεται όνομα έως 40 χαρακτήρες.';
        if (!in_array($kind, ISK_MAP_KINDS, true)) { $E[] = "Ο χώρος «{$an}» έχει άγνωστο είδος."; continue; }
        $color = preg_match('/^#[0-9A-Fa-f]{6}$/', (string)($a['color'] ?? '')) ? $a['color'] : '#5E6F8F';
        $areas[$id] = ['id' => $id, 'name' => mb_substr($an, 0, 40), 'kind' => $kind, 'color' => $color];
    }
    if (count($areas) > 200) $E[] = 'Ο χάρτης έχει πάρα πολλούς χώρους (έως 200).';

    // κουτάκια
    $cells = []; $areaCells = [];
    foreach ((array)($d['cells'] ?? []) as $k => $aid) {
        if (!preg_match('/^(\d{1,2}),(\d{1,2})$/', (string)$k, $m)) { $E[] = 'Ένα κουτάκι έχει άκυρη θέση.'; break; }
        $c = (int)$m[1]; $r = (int)$m[2];
        if ($c >= $cols || $r < 1 || $r > $rows || $floorOf($r) < 0) { $E[] = 'Ένα κουτάκι είναι έξω από το πλέγμα ή τους ορόφους.'; break; }
        if (!isset($areas[(string)$aid])) continue;   // κουτάκι χωρίς χώρο: αγνοείται
        $cells["$c,$r"] = (string)$aid; $areaCells[(string)$aid][] = [$c, $r];
    }
    $areas = array_filter($areas, fn($a) => isset($areaCells[$a['id']]));   // χώροι χωρίς κουτάκια φεύγουν
    foreach ($areaCells as $aid => $list) {
        $fl = array_unique(array_map(fn($p) => $floorOf($p[1]), $list));
        if (count($fl) > 1) $E[] = "Ο χώρος «{$areas[$aid]['name']}» απλώνεται σε δύο ορόφους.";
    }
    $entries = array_values(array_filter($areas, fn($a) => $a['kind'] === 'entry'));
    if (count($entries) !== 1) $E[] = count($entries) ? 'Ο χάρτης έχει περισσότερες από μία Εισόδους.' : 'Ο χάρτης δεν έχει Είσοδο.';
    if (!array_filter($areas, fn($a) => $a['kind'] === 'room')) $E[] = 'Ο χάρτης δεν έχει κανένα δωμάτιο για το φάντασμα.';
    $areaAt = fn(int $c, int $r) => $cells["$c,$r"] ?? null;
    $adj = fn(array $a, array $b) => abs($a[0] - $b[0]) + abs($a[1] - $b[1]) === 1 && $floorOf($a[1]) === $floorOf($b[1]);

    // πόρτες
    $doors = []; $seen = [];
    foreach ((array)($d['doors'] ?? []) as $dr) {
        $a = $dr['a'] ?? null; $b = $dr['b'] ?? null;
        if (!is_array($a) || !is_array($b) || count($a) !== 2 || count($b) !== 2) continue;
        $a = array_map('intval', array_values($a)); $b = array_map('intval', array_values($b));
        $A = $areaAt(...$a); $B = $areaAt(...$b);
        if (!$adj($a, $b) || !$A || !$B || $A === $B) continue;   // πόρτα που δεν χωρίζει δύο χώρους: αγνοείται
        $k = implode('|', [implode(',', min($a, $b)), implode(',', max($a, $b))]);
        if (isset($seen[$k])) continue; $seen[$k] = 1;
        $doors[] = ['a' => $a, 'b' => $b];
    }

    // αντικείμενα
    $objects = []; $ids = [];
    foreach ((array)($d['objects'] ?? []) as $o) {
        $type = (string)($o['type'] ?? ''); $id = (string)($o['id'] ?? '');
        if ($type === 'musicbox') continue;   // καταργήθηκε· παλιοί χάρτες εισάγονται χωρίς αυτό
        if (!in_array($type, ISK_MAP_OBJECTS, true) || !preg_match('/^[A-Za-z0-9_-]{1,40}$/', $id) || isset($ids[$id])) { $E[] = 'Ένα αντικείμενο έχει άγνωστο τύπο ή διπλό αναγνωριστικό.'; continue; }
        $c0 = $o['c0'] ?? null; $c1 = $o['c1'] ?? null; $r0 = $o['r0'] ?? null; $r1 = $o['r1'] ?? null;
        if (!is_int($c0) || !is_int($c1) || !is_int($r0) || !is_int($r1) || $c0 < 0 || $c1 >= $cols || $r0 < 1 || $r1 > $rows || $c0 > $c1 || $r0 > $r1 || $floorOf($r0) !== $floorOf($r1)) {
            $E[] = 'Ένα αντικείμενο είναι έξω από το πλέγμα ή σε δύο ορόφους.'; continue;
        }
        $ids[$id] = 1;
        $obj = ['id' => $id, 'type' => $type, 'name' => mb_substr(trim((string)($o['name'] ?? '')), 0, 60),
                'note' => mb_substr(trim((string)($o['note'] ?? '')), 0, 200), 'c0' => $c0, 'r0' => $r0, 'c1' => $c1, 'r1' => $r1];
        if ($type === 'stairs' && isset($o['link'])) $obj['link'] = (string)$o['link'];
        $objects[] = $obj;
    }
    $byId = array_column($objects, null, 'id');
    $inside = function (array $o) use ($areaAt): array { $s = []; for ($c = $o['c0']; $c <= $o['c1']; $c++) for ($r = $o['r0']; $r <= $o['r1']; $r++) $s[] = $areaAt($c, $r); return array_unique($s); };
    $breakers = array_filter($objects, fn($o) => $o['type'] === 'breaker');
    if (!$breakers) $E[] = 'Ο χάρτης δεν έχει πίνακα ρεύματος.';
    // Ο τάφος χρειάζεται σε κάθε χάρτη: χωρίς αυτόν ο Βρυκόλακας δεν εξολοθρεύεται (λείψανα).
    // Κρυψώνες: εκεί κρύβει η εφαρμογή το μαντήλι της Νεράιδας.
    if (!array_filter($objects, fn($o) => $o['type'] === 'hide')) $E[] = 'Ο χάρτης δεν έχει κρυψώνα. Χρειάζεται για το μαντήλι (Νεράιδα).';
    if (!array_filter($objects, fn($o) => $o['type'] === 'grave')) $E[] = 'Ο χάρτης δεν έχει τάφο. Χρειάζεται για τη μέθοδο «Λείψανα» (Βρυκόλακας).';
    foreach ($breakers as $o) { $in = $inside($o); if (in_array(null, $in, true) || ($areas[$in[0]]['kind'] ?? '') !== 'room') $E[] = 'Ο πίνακας ρεύματος πρέπει να είναι μέσα σε δωμάτιο.'; }
    foreach ($objects as $o) {
        if (in_array(null, $inside($o), true)) $E[] = 'Ένα αντικείμενο (' . ISK_COLS[$o['c0']] . $o['r0'] . ') είναι έξω από κάθε χώρο.';
        if ($o['type'] === 'stairs') {
            $t = $byId[$o['link'] ?? ''] ?? null;
            if (!$t || $t['type'] !== 'stairs' || $floorOf($t['r0']) === $floorOf($o['r0'])) $E[] = 'Η σκάλα στο ' . ISK_COLS[$o['c0']] . $o['r0'] . ' δεν οδηγεί σε σκάλα άλλου ορόφου.';
        }
    }

    // προσβασιμότητα από την Είσοδο
    if (count($entries) === 1) {
        $g = [];
        $link = function ($x, $y) use (&$g) { if ($x && $y) { $g[$x][$y] = 1; $g[$y][$x] = 1; } };
        foreach ($doors as $dr) $link($areaAt(...$dr['a']), $areaAt(...$dr['b']));
        foreach ($objects as $o) if ($o['type'] === 'stairs' && isset($byId[$o['link'] ?? ''])) { $t = $byId[$o['link']]; $link($areaAt($o['c0'], $o['r0']), $areaAt($t['c0'], $t['r0'])); }
        $seenA = [$entries[0]['id'] => 1]; $q = [$entries[0]['id']];
        while ($q) foreach (array_keys($g[array_pop($q)] ?? []) as $n) if (!isset($seenA[$n])) { $seenA[$n] = 1; $q[] = $n; }
        foreach ($areas as $a) if (!isset($seenA[$a['id']])) $E[] = "Ο χώρος «{$a['name']}» δεν φτάνεται από την Είσοδο.";
    }

    $clean = ['version' => 1, 'name' => mb_substr($name, 0, 60), 'cols' => $cols, 'rows' => $rows, 'floors' => $floors,
              'areas' => array_values($areas), 'cells' => $cells, 'doors' => $doors, 'objects' => $objects];
    return [array_values(array_unique($E)), $E ? null : $clean];
}

// ---------- ο χάρτης σε χρήση ----------

/**
 * Μετατρέπει τον χάρτη σε μορφή που διαβάζει γρήγορα το παιχνίδι:
 * χώροι με όροφο και κέντρο, κουτάκια ανά ετικέτα (π.χ. «H13»), εμπόδια, πίνακες ρεύματος, Είσοδος.
 */
function isk_map_compile(array $m): array {
    $floorName = function (int $r) use ($m): string { foreach ($m['floors'] as $f) if ($r >= $f['r0'] && $r <= $f['r1']) return $f['name']; return ''; };
    $areas = []; $cells = []; $acc = [];
    foreach ($m['areas'] as $a) $areas[$a['id']] = $a + ['outdoor' => $a['kind'] !== 'room', 'floor' => '', 'cx' => 0, 'cy' => 0, 'n' => 0, 'c0' => 99, 'c1' => -1, 'r0' => 999, 'r1' => -1];
    foreach ($m['cells'] as $k => $aid) {
        if (!isset($areas[$aid])) continue;
        [$c, $r] = array_map('intval', explode(',', $k));
        $cells[ISK_COLS[$c] . $r] = $aid;
        $A = &$areas[$aid];
        $A['cx'] += $c; $A['cy'] += $r; $A['n']++; $A['floor'] = $floorName($r);
        $A['c0'] = min($A['c0'], $c); $A['c1'] = max($A['c1'], $c); $A['r0'] = min($A['r0'], $r); $A['r1'] = max($A['r1'], $r);
        unset($A);
    }
    foreach ($areas as &$A) if ($A['n']) { $A['cx'] /= $A['n']; $A['cy'] /= $A['n']; }
    unset($A);
    $blocked = []; $breakers = []; $graves = []; $hides = [];
    foreach ($m['objects'] as $o) {
        for ($c = $o['c0']; $c <= $o['c1']; $c++) for ($r = $o['r0']; $r <= $o['r1']; $r++) {
            if ($o['type'] === 'obstacle') $blocked[] = ISK_COLS[$c] . $r;
            if ($o['type'] === 'breaker') $breakers[] = ISK_COLS[$c] . $r;
            if ($o['type'] === 'grave')   $graves[] = ISK_COLS[$c] . $r;
            if ($o['type'] === 'hide')    $hides[] = ISK_COLS[$c] . $r;
        }
    }
    $entry = ''; foreach ($areas as $a) if ($a['kind'] === 'entry') $entry = $a['id'];
    // Γειτονικοί χώροι: όσοι ενώνονται με πόρτα.
    $adj = []; $doors = [];
    foreach ($m['doors'] as $d) {
        $A = $m['cells'][implode(',', $d['a'])] ?? null; $B = $m['cells'][implode(',', $d['b'])] ?? null;
        if ($A && $B) { $adj[$A][$B] = true; $adj[$B][$A] = true; }
        // Οι πόρτες με ετικέτες, για το Στοιχειό της εφαρμογής που κλειδώνει πόρτες στο κυνήγι.
        if ($A && $B && $A !== $B) $doors[] = ['cells' => ISK_COLS[$d['a'][0]] . $d['a'][1] . '–' . ISK_COLS[$d['b'][0]] . $d['b'][1],
                                              'between' => ($areas[$A]['name'] ?? '') . ' / ' . ($areas[$B]['name'] ?? ''), 'areas' => [$A, $B]];
    }
    return ['name' => $m['name'], 'cols' => $m['cols'], 'rows' => $m['rows'], 'floors' => $m['floors'],
            'areas' => $areas, 'cells' => $cells, 'blocked' => $blocked, 'breakers' => $breakers, 'graves' => $graves, 'hides' => $hides, 'entry' => $entry,
            'adj' => array_map('array_keys', $adj), 'doors' => $doors];
}

/** Ορίζει ποιον χάρτη χρησιμοποιεί αυτό το αίτημα (της παρτίδας που φορτώθηκε). */
function isk_use_map(array $data): void {
    static $cache = [];
    $k = md5(json_encode($data));
    $GLOBALS['ISK_MAP'] = $cache[$k] ??= isk_map_compile($data);
}

function isk_map(): array {
    if (!isset($GLOBALS['ISK_MAP'])) isk_use_map(isk_default_map_data());
    return $GLOBALS['ISK_MAP'];
}

function isk_default_map_data(): array {
    static $d = null;
    return $d ??= json_decode((string)file_get_contents(ISK_DEFAULT_MAP_FILE), true);
}

// ---------- ο πίνακας maps ----------

function isk_maps(bool $activeOnly = false): array {
    $sql = 'SELECT id, slug, name, active, created_at, updated_at, length(data) AS bytes FROM maps' . ($activeOnly ? ' WHERE active = 1' : '') . ' ORDER BY id';
    return isk_db()->query($sql)->fetchAll();
}

function isk_map_row(int $id): ?array {
    $st = isk_db()->prepare('SELECT * FROM maps WHERE id = ?');
    $st->execute([$id]);
    return $st->fetch() ?: null;
}

function isk_map_slug(string $name): string {
    $t = strtr(mb_strtolower($name), ['ά' => 'a', 'έ' => 'e', 'ή' => 'i', 'ί' => 'i', 'ό' => 'o', 'ύ' => 'y', 'ώ' => 'o', 'ϊ' => 'i', 'ΐ' => 'i', 'ϋ' => 'y', 'ΰ' => 'y',
        'α' => 'a', 'β' => 'v', 'γ' => 'g', 'δ' => 'd', 'ε' => 'e', 'ζ' => 'z', 'η' => 'i', 'θ' => 'th', 'ι' => 'i', 'κ' => 'k', 'λ' => 'l', 'μ' => 'm',
        'ν' => 'n', 'ξ' => 'x', 'ο' => 'o', 'π' => 'p', 'ρ' => 'r', 'σ' => 's', 'ς' => 's', 'τ' => 't', 'υ' => 'y', 'φ' => 'f', 'χ' => 'ch', 'ψ' => 'ps', 'ω' => 'o']);
    $t = trim(preg_replace('/[^a-z0-9]+/', '-', $t), '-');
    return $t ?: 'xartis';
}

/** Αποθηκεύει νέο χάρτη ή αντικαθιστά υπάρχοντα. $data πρέπει να έχει περάσει από isk_map_validate. */
function isk_map_save(array $data, ?int $replaceId = null): int {
    $db = isk_db(); $now = time(); $json = json_encode($data, JSON_UNESCAPED_UNICODE);
    if ($replaceId) {
        $db->prepare('UPDATE maps SET name = ?, data = ?, updated_at = ? WHERE id = ?')->execute([$data['name'], $json, $now, $replaceId]);
        return $replaceId;
    }
    $slug = $base = isk_map_slug($data['name']); $i = 2;
    $chk = $db->prepare('SELECT 1 FROM maps WHERE slug = ?');
    while (($chk->execute([$slug]) || true) && $chk->fetchColumn()) $slug = $base . '-' . $i++;
    $db->prepare('INSERT INTO maps (slug, name, data, active, created_at, updated_at) VALUES (?,?,?,1,?,?)')->execute([$slug, $data['name'], $json, $now, $now]);
    return (int)$db->lastInsertId();
}

/** Διαγράφει έναν χάρτη μαζί με όλες τις παρτίδες που παίχτηκαν ή παίζονται σε αυτόν. Επιστρέφει πόσες παρτίδες έσβησε. */
function isk_map_delete(int $id): int {
    $db = isk_db();
    $st = $db->prepare('SELECT code FROM games WHERE map_id = ?'); $st->execute([$id]);
    $codes = $st->fetchAll(PDO::FETCH_COLUMN);
    $db->beginTransaction();
    isk_delete_games($codes);
    $db->prepare('DELETE FROM maps WHERE id = ?')->execute([$id]);
    $db->commit();
    return count($codes);
}

/** Παρτίδες ανά χάρτη: [map_id => ['active' => …, 'total' => …]]. Ενεργή = δεν έχει γίνει αποκάλυψη. */
function isk_map_game_counts(): array {
    $out = [];
    foreach (isk_db()->query('SELECT map_id, COUNT(*) AS total, SUM(ended_at IS NULL) AS active FROM games GROUP BY map_id') as $r)
        $out[(int)$r['map_id']] = ['total' => (int)$r['total'], 'active' => (int)$r['active']];
    return $out;
}

/** Την πρώτη φορά: ο Χάρτης 1 μπαίνει στη βάση και οι παλιές παρτίδες δένονται με αυτόν. */
function isk_maps_seed(PDO $db): void {
    if ((int)$db->query('SELECT COUNT(*) FROM maps')->fetchColumn() > 0) return;
    $data = isk_default_map_data();
    $now = time();
    $db->prepare('INSERT INTO maps (slug, name, data, active, created_at, updated_at) VALUES (?,?,?,1,?,?)')
       ->execute(['archontiko', $data['name'], json_encode($data, JSON_UNESCAPED_UNICODE), $now, $now]);
    $id = (int)$db->lastInsertId();
    $db->prepare('UPDATE games SET map_id = ? WHERE map_id IS NULL')->execute([$id]);
}

/** Ο χάρτης για τον browser: χωρίς τίποτα κρυφό. Τα κουτάκια δείχνουν τη θέση του χώρου στη λίστα. */
function isk_public_map(): array {
    $m = isk_map(); $idx = array_flip(array_keys($m['areas']));
    return [
        'name' => $m['name'], 'cols' => substr(ISK_COLS, 0, $m['cols']), 'rows' => $m['rows'],
        'blocked' => $m['blocked'], 'entry' => $m['entry'],
        'areas' => array_values(array_map(fn($a) => ['id' => $a['id'], 'name' => $a['name'], 'floor' => $a['floor'], 'outdoor' => $a['outdoor']], $m['areas'])),
        'cells' => array_map(fn($aid) => $idx[$aid], $m['cells']),
    ];
}

/** Ετικέτα έκτασης ενός χώρου, π.χ. «B16–G18». */
function isk_area_range(array $a): string {
    return ISK_COLS[$a['c0']] . $a['r0'] . '–' . ISK_COLS[$a['c1']] . $a['r1'];
}
