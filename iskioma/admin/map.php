<?php
// Ίσκιωμα — διαχείριση: προβολή ενός χάρτη (σχέδιο, χώροι, αντικείμενα) και λήψη του JSON.
declare(strict_types=1);
require __DIR__ . '/../lib/admin.php';
$admin = isk_admin_require();
$row = isk_map_row((int)($_GET['id'] ?? 0));
if (!$row) { isk_flash('Ο χάρτης δεν υπάρχει.', 'err'); header('Location: maps.php'); exit; }
$d = json_decode($row['data'], true);

if (isset($_GET['download'])) {
    header('Content-Type: application/json; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $row['slug'] . '.json"');
    echo json_encode($d, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    exit;
}

const OBJ_LABELS = ['breaker' => ['Πίνακας ρεύματος', 'ΓΕ', '#E9C46A'], 'stairs' => ['Σκάλα', 'ΣΚ', '#B9C4CC'], 'hide' => ['Κρυψώνα', 'ΚΡ', '#8CC9B6'],
    'truck' => ['Φορτηγό', 'ΦΟ', '#A9CBDC'], 'start' => ['Αφετηρία', 'ΑΦ', '#DCE6EA'], 'obstacle' => ['Εμπόδιο', 'ΧΧ', '#5C6870'], 'grave' => ['Τάφος', 'ΤΑ', '#C7B9A0'],
    'mirror' => ['Καθρέφτης', 'ΚΑ', '#CFE3F0'], 'altar' => ['Εικονοστάσι', 'ΕΙ', '#E3786F'],
    'item' => ['Αντικείμενο μεθόδου', 'ΑΝ', '#F0A35E'], 'marker' => ['Σημείο', '••', '#9AA3A8']];
const KIND_LABELS = ['room' => 'Δωμάτιο', 'outdoor' => 'Υπαίθριος', 'entry' => 'Είσοδος'];

// ---------- σχέδιο σε SVG ----------
$S = 18; $P = 22; $W = $P + $d['cols'] * $S + 4; $H = $P + $d['rows'] * $S + 4;
$X = fn($c) => $P + $c * $S; $Y = fn($r) => $P + ($r - 1) * $S;
$floorOf = function (int $r) use ($d): int { foreach ($d['floors'] as $i => $f) if ($r >= $f['r0'] && $r <= $f['r1']) return $i; return -1; };
$areas = array_column($d['areas'], null, 'id');
$doors = []; foreach ($d['doors'] as $dr) { $k = [implode(',', $dr['a']), implode(',', $dr['b'])]; sort($k); $doors[implode('|', $k)] = 1; }
$svg = [];
foreach ($d['cells'] as $k => $aid) {
    [$c, $r] = array_map('intval', explode(',', $k)); $a = $areas[$aid] ?? null; if (!$a) continue;
    $svg[] = sprintf('<rect x="%d" y="%d" width="%d" height="%d" fill="%s" fill-opacity="%s"/>', $X($c), $Y($r), $S, $S, $a['color'], $a['kind'] === 'room' ? '.45' : '.28');
}
for ($c = 0; $c <= $d['cols']; $c++) $svg[] = sprintf('<line x1="%d" y1="%d" x2="%d" y2="%d" class="g%s"/>', $X($c), $P, $X($c), $P + $d['rows'] * $S, $c % 5 ? '' : ' b');
for ($r = 0; $r <= $d['rows']; $r++) $svg[] = sprintf('<line x1="%d" y1="%d" x2="%d" y2="%d" class="g%s"/>', $P, $P + $r * $S, $P + $d['cols'] * $S, $P + $r * $S, $r % 5 ? '' : ' b');
foreach (array_slice($d['floors'], 1) as $f) $svg[] = sprintf('<line x1="%d" y1="%d" x2="%d" y2="%d" class="floor"/>', $P - 4, $Y($f['r0']), $P + $d['cols'] * $S + 4, $Y($f['r0']));
// τοίχοι: όρια ανάμεσα σε διαφορετικούς χώρους· πόρτες: κενό με γραμμή
foreach ($d['cells'] as $k => $aid) {
    [$c, $r] = array_map('intval', explode(',', $k)); $A = $areas[$aid] ?? null; if (!$A) continue;
    foreach ([[1, 0], [-1, 0], [0, 1], [0, -1]] as [$dc, $dr]) {
        $n = [$c + $dc, $r + $dr];
        $nb = ($floorOf($n[1]) === $floorOf($r)) ? ($d['cells'][implode(',', $n)] ?? null) : null;
        if ($nb === $aid) continue;
        if ($nb !== null && ($dc < 0 || $dr < 0)) continue;   // κάθε κοινό όριο μία φορά
        $kk = [implode(',', [$c, $r]), implode(',', $n)]; sort($kk);
        $B = $nb ? $areas[$nb] : null;
        $fence = $A['kind'] !== 'room' && (!$B || $B['kind'] !== 'room');
        $cls = isset($doors[implode('|', $kk)]) ? 'door' : ($fence ? 'fence' : 'wall');
        if ($dc) { $x = $X($c + ($dc > 0 ? 1 : 0)); $svg[] = sprintf('<line x1="%d" y1="%d" x2="%d" y2="%d" class="%s"/>', $x, $Y($r) + ($cls === 'door' ? 3 : 0), $x, $Y($r) + $S - ($cls === 'door' ? 3 : 0), $cls); }
        else { $y = $Y($r + ($dr > 0 ? 1 : 0)); $svg[] = sprintf('<line x1="%d" y1="%d" x2="%d" y2="%d" class="%s"/>', $X($c) + ($cls === 'door' ? 3 : 0), $y, $X($c) + $S - ($cls === 'door' ? 3 : 0), $y, $cls); }
    }
}
foreach ($d['objects'] as $o) {
    [$nm, $ab, $col] = OBJ_LABELS[$o['type']];
    $x = $X($o['c0']) + 2; $y = $Y($o['r0']) + 2; $w = ($o['c1'] - $o['c0'] + 1) * $S - 4; $h = ($o['r1'] - $o['r0'] + 1) * $S - 4;
    $svg[] = sprintf('<g><title>%s</title><rect x="%d" y="%d" width="%d" height="%d" rx="2" fill="%s" fill-opacity="%s" stroke="%s"/><text x="%d" y="%d" class="ob">%s</text></g>',
        isk_h(($o['name'] ?: $nm) . ' · ' . ISK_COLS[$o['c0']] . $o['r0']), $x, $y, $w, $h, $col, $o['type'] === 'obstacle' ? '.3' : ($w > $S ? '.35' : '.95'), $col, $x + $w / 2, $y + $h / 2 + 3, $ab);
}
foreach ($d['areas'] as $a) {
    $cs = array_keys($d['cells'], $a['id'], true); if (!$cs) continue;
    $pts = array_map(fn($k) => array_map('intval', explode(',', $k)), $cs);
    $c0 = min(array_column($pts, 0)); $r0 = min(array_column($pts, 1));
    $svg[] = sprintf('<text x="%d" y="%d" class="an">%s</text>', $X($c0) + 4, $Y($r0) + 11, isk_h(mb_strtoupper(strtr($a['name'], ['ά' => 'α', 'έ' => 'ε', 'ή' => 'η', 'ί' => 'ι', 'ό' => 'ο', 'ύ' => 'υ', 'ώ' => 'ω']))));
}
for ($c = 0; $c < $d['cols']; $c++) $svg[] = sprintf('<text x="%d" y="%d" class="ax">%s</text>', $X($c) + $S / 2, 14, ISK_COLS[$c]);
for ($r = 1; $r <= $d['rows']; $r++) $svg[] = sprintf('<text x="%d" y="%d" class="ax r">%d</text>', $P - 4, $Y($r) + $S / 2 + 3, $r);

// ---------- στοιχεία ----------
$cellsBy = []; foreach ($d['cells'] as $k => $aid) $cellsBy[$aid][] = array_map('intval', explode(',', $k));
$counts = isk_map_game_counts()[(int)$row['id']] ?? ['active' => 0, 'total' => 0];
$byType = []; foreach ($d['objects'] as $o) $byType[$o['type']][] = $o;

isk_admin_head($row['name'], $admin, 'maps.php'); ?>
<div class="head-row">
  <h1><?= isk_h($row['name']) ?></h1>
  <div class="actions">
    <span class="toggle" aria-pressed="<?= $row['active'] ? 'true' : 'false' ?>"><?= $row['active'] ? 'Διαθέσιμος σε νέες παρτίδες' : 'Κρυμμένος' ?></span>
    <a class="btn" href="map.php?id=<?= (int)$row['id'] ?>&download=1">Λήψη JSON</a>
    <a class="btn" href="maps.php">‹ Όλοι οι χάρτες</a>
  </div>
</div>
<p class="muted"><?= $d['cols'] ?> × <?= $d['rows'] ?> κουτάκια · <?= implode(' · ', array_map(fn($f) => "{$f['name']} σειρές {$f['r0']}–{$f['r1']}", $d['floors'])) ?> ·
  <?= count($d['areas']) ?> χώροι · <?= count($d['doors']) ?> πόρτες · <?= count($d['objects']) ?> αντικείμενα ·
  <a href="games.php?f=active&map=<?= (int)$row['id'] ?>"><?= $counts['active'] ?> ενεργές παρτίδες</a> από <?= $counts['total'] ?></p>

<div class="mapview">
  <svg viewBox="0 0 <?= $W ?> <?= $H ?>" width="<?= $W ?>" height="<?= $H ?>" class="plan" role="img" aria-label="Σχέδιο του χάρτη"><?= implode('', $svg) ?></svg>
  <div class="side">
    <h2>Χώροι</h2>
    <table class="tbl small">
      <thead><tr><th>Χώρος</th><th>Είδος</th><th>Όροφος</th><th>Εμβαδόν</th></tr></thead>
      <tbody><?php foreach ($d['areas'] as $a): $pts = $cellsBy[$a['id']] ?? []; if (!$pts) continue; $fi = $floorOf($pts[0][1]); ?>
        <tr><td><span class="sw" style="background:<?= isk_h($a['color']) ?>"></span><?= isk_h($a['name']) ?></td><td><?= KIND_LABELS[$a['kind']] ?></td><td><?= isk_h($d['floors'][$fi]['name'] ?? '') ?></td><td class="num"><?= str_replace('.', ',', number_format(count($pts) * .25, 2)) ?> m²</td></tr>
      <?php endforeach; ?></tbody>
    </table>
    <h2>Αντικείμενα</h2>
    <table class="tbl small">
      <tbody><?php foreach ($byType as $t => $list): ?>
        <tr><td><?= OBJ_LABELS[$t][0] ?></td><td><?= implode(', ', array_map(fn($o) => ISK_COLS[$o['c0']] . $o['r0'] . ($o['name'] && $o['name'] !== OBJ_LABELS[$t][0] ? ' «' . isk_h($o['name']) . '»' : ''), $list)) ?></td></tr>
      <?php endforeach; ?></tbody>
    </table>
  </div>
</div>
<?php isk_admin_foot();
