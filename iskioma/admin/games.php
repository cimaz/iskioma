<?php
// Ίσκιωμα — διαχείριση: όλες οι παρτίδες.
declare(strict_types=1);
require __DIR__ . '/../lib/admin.php';
$admin = isk_admin_require();
$db = isk_db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    isk_csrf_check();
    $code = (string)($_POST['delete'] ?? '');
    if (preg_match('/^\d{6}$/', $code)) { isk_delete_games([$code]); isk_flash("Η παρτίδα $code διαγράφηκε."); }
    header('Location: games.php?' . http_build_query(['f' => $_GET['f'] ?? 'active', 'map' => $_GET['map'] ?? ''])); exit;
}

$filter = in_array($_GET['f'] ?? '', ['active', 'ended', 'all'], true) ? $_GET['f'] : 'active';
$mapId = (int)($_GET['map'] ?? 0);
$where = ['1=1']; $args = [];
if ($filter === 'active') $where[] = 'g.ended_at IS NULL';
if ($filter === 'ended') $where[] = 'g.ended_at IS NOT NULL';
if ($mapId) { $where[] = 'g.map_id = ?'; $args[] = $mapId; }
$st = $db->prepare('SELECT g.*, m.name AS map_name,
        (SELECT COUNT(*) FROM readings r WHERE r.code = g.code) AS n_readings
    FROM games g LEFT JOIN maps m ON m.id = g.map_id
    WHERE ' . implode(' AND ', $where) . ' ORDER BY g.created_at DESC LIMIT 300');
$st->execute($args);
$games = $st->fetchAll();
$counts = $db->query('SELECT SUM(ended_at IS NULL) AS a, SUM(ended_at IS NOT NULL) AS e, COUNT(*) AS t FROM games')->fetch();
$maps = isk_maps();
$pl = $db->prepare('SELECT name, role FROM players WHERE code = ? ORDER BY seat');

isk_admin_head('Παρτίδες', $admin, 'games.php'); ?>
<div class="head-row">
  <h1>Παρτίδες</h1>
  <form class="filters" method="get">
    <input type="hidden" name="f" value="<?= isk_h($filter) ?>">
    <div class="seg">
      <?php foreach (['active' => 'Ενεργές · ' . (int)$counts['a'], 'ended' => 'Τελειωμένες · ' . (int)$counts['e'], 'all' => 'Όλες · ' . (int)$counts['t']] as $k => $l): ?>
      <button name="f" value="<?= $k ?>"<?= $filter === $k ? ' aria-pressed="true"' : '' ?>><?= isk_h($l) ?></button>
      <?php endforeach; ?>
    </div>
    <select name="map" onchange="this.form.submit()">
      <option value="">Όλοι οι χάρτες</option>
      <?php foreach ($maps as $m): ?><option value="<?= (int)$m['id'] ?>"<?= $mapId === (int)$m['id'] ? ' selected' : '' ?>><?= isk_h($m['name']) ?></option><?php endforeach; ?>
    </select>
  </form>
</div>

<?php if (!$games): ?>
<p class="empty">Δεν υπάρχουν παρτίδες εδώ.</p>
<?php else: ?>
<table class="tbl">
  <thead><tr><th>Κωδικός</th><th>Χάρτης</th><th>Ξεκίνησε</th><th>Χρόνος παιχνιδιού</th><th>Παίκτες</th><th>Μετρήσεις</th><th>Κατάσταση</th><th>Αποτέλεσμα</th><th></th></tr></thead>
  <tbody>
  <?php foreach ($games as $g):
      $pl->execute([$g['code']]); $players = $pl->fetchAll();
      $end = $g['ended_at'] ? (float)$g['ended_at'] : ($g['paused_at'] ? (float)$g['paused_at'] : microtime(true));
      $secs = isk_game_seconds(isk_started($g), $end, isk_pauses($g['code']));
      $state = $g['ended_at'] ? ['Τέλος', 'ended'] : ($g['paused_at'] ? ['Παύση', 'paused'] : ['Σε εξέλιξη', 'live']); ?>
    <tr>
      <td class="mono"><a href="../board.php?g=<?= isk_h($g['code']) ?>" target="_blank" rel="noopener" title="Οθόνη τραπεζιού"><?= isk_h($g['code']) ?></a></td>
      <td><?= isk_h($g['map_name'] ?? '—') ?></td>
      <td class="num"><?= isk_dt((float)$g['created_at']) ?></td>
      <td class="num"><?= isk_dur($secs) ?></td>
      <td><?= $players ? implode(', ', array_map(fn($p) => isk_h($p['name']) . ($p['role'] === 'ghost' ? ' <span class="tag ghost">φάντασμα</span>' : ''), $players)) : '<span class="muted">—</span>' ?></td>
      <td class="num"><?= (int)$g['n_readings'] ?></td>
      <td><span class="state <?= $state[1] ?>"><?= $state[0] ?></span></td>
      <td><?php if ($g['ended_at']): $ok = $g['guess'] === $g['ghost']; ?>
        <?= isk_h(ISK_GHOSTS[$g['ghost']][0] ?? $g['ghost']) ?> <span class="tag <?= $ok ? 'ok' : 'bad' ?>"><?= !empty($g['lost']) ? 'νίκησε το φάντασμα' : ($ok ? 'βρέθηκε' : 'λάθος') ?></span>
      <?php else: ?><span class="muted">κρυφό μέχρι το τέλος</span><?php endif; ?></td>
      <td><form method="post" onsubmit="return confirm('Διαγραφή της παρτίδας <?= isk_h($g['code']) ?> με όλα τα δεδομένα της;')">
        <?= isk_csrf_field() ?><button class="link danger" name="delete" value="<?= isk_h($g['code']) ?>">Διαγραφή</button></form></td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table>
<p class="muted">Εμφανίζονται έως 300 παρτίδες, οι πιο πρόσφατες πρώτες. Παρτίδες παλιότερες από <?= (int)(isk_config()['purge_after_days'] ?? 0) ?> μέρες σβήνονται αυτόματα.</p>
<?php endif;
isk_admin_foot();
