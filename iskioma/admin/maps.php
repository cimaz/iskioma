<?php
// Ίσκιωμα — διαχείριση: χάρτες. Ανέβασμα JSON από τον Σχεδιαστή, διαθεσιμότητα, διαγραφή.
declare(strict_types=1);
require __DIR__ . '/../lib/admin.php';
$admin = isk_admin_require();
$db = isk_db();
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    isk_csrf_check();
    $act = (string)($_POST['act'] ?? '');
    $id = (int)($_POST['id'] ?? 0);
    if ($act === 'toggle' && ($m = isk_map_row($id))) {
        $db->prepare('UPDATE maps SET active = ? WHERE id = ?')->execute([$m['active'] ? 0 : 1, $id]);
        isk_flash($m['active'] ? "Ο χάρτης «{$m['name']}» δεν προσφέρεται πια σε νέες παρτίδες. Όσες παίζονται συνεχίζουν κανονικά." : "Ο χάρτης «{$m['name']}» είναι διαθέσιμος για νέες παρτίδες.");
        header('Location: maps.php'); exit;
    }
    if ($act === 'delete' && ($m = isk_map_row($id))) {
        $n = isk_map_delete($id);
        isk_flash("Ο χάρτης «{$m['name']}» διαγράφηκε μαζί με " . ($n === 1 ? '1 παρτίδα.' : "$n παρτίδες."));
        header('Location: maps.php'); exit;
    }
    if ($act === 'upload') {
        $f = $_FILES['file'] ?? null;
        if (!$f || $f['error'] !== UPLOAD_ERR_OK) $errors[] = 'Διάλεξε ένα αρχείο JSON από τον Σχεδιαστή χαρτών.';
        elseif ($f['size'] > ISK_MAP_MAX_BYTES) $errors[] = 'Το αρχείο είναι πάνω από 1 MB.';
        else {
            $data = json_decode((string)file_get_contents($f['tmp_name']), true);
            [$errors, $clean] = isk_map_validate($data);
            $replace = (int)($_POST['replace'] ?? 0);
            if (!$errors) {
                if ($replace && !isk_map_row($replace)) $replace = 0;
                $newId = isk_map_save($clean, $replace ?: null);
                isk_flash($replace ? "Ο χάρτης «{$clean['name']}» ενημερώθηκε. Οι παρτίδες που παίζονται κρατούν την παλιά εκδοχή." : "Ο χάρτης «{$clean['name']}» ανέβηκε και είναι διαθέσιμος για νέες παρτίδες.");
                header('Location: map.php?id=' . $newId); exit;
            }
        }
    }
}

$maps = isk_maps();
$counts = isk_map_game_counts();
isk_admin_head('Χάρτες', $admin, 'maps.php'); ?>
<div class="head-row"><h1>Χάρτες</h1></div>

<table class="tbl">
  <thead><tr><th>Χάρτης</th><th>Χώροι</th><th>Ενεργές παρτίδες</th><th>Όλες οι παρτίδες</th><th>Ενημερώθηκε</th><th>Σε νέες παρτίδες</th><th></th></tr></thead>
  <tbody>
  <?php foreach ($maps as $m):
      $d = json_decode(isk_map_row((int)$m['id'])['data'], true);
      $rooms = count(array_filter($d['areas'], fn($a) => $a['kind'] === 'room'));
      $c = $counts[(int)$m['id']] ?? ['active' => 0, 'total' => 0]; ?>
    <tr>
      <td><a href="map.php?id=<?= (int)$m['id'] ?>"><b><?= isk_h($m['name']) ?></b></a></td>
      <td class="num"><?= count($d['areas']) ?> <span class="muted">(<?= $rooms ?> δωμάτια)</span></td>
      <td class="num"><?php if ($c['active']): ?><a href="games.php?f=active&map=<?= (int)$m['id'] ?>"><b><?= $c['active'] ?></b></a><?php else: ?>0<?php endif; ?></td>
      <td class="num"><?= $c['total'] ?></td>
      <td class="num"><?= isk_dt((float)$m['updated_at']) ?></td>
      <td>
        <form method="post"><?= isk_csrf_field() ?><input type="hidden" name="act" value="toggle"><input type="hidden" name="id" value="<?= (int)$m['id'] ?>">
          <button class="toggle" aria-pressed="<?= $m['active'] ? 'true' : 'false' ?>"><?= $m['active'] ? 'Διαθέσιμος' : 'Κρυμμένος' ?></button></form>
      </td>
      <td class="actions">
        <a href="map.php?id=<?= (int)$m['id'] ?>">Προβολή</a>
        <a href="map.php?id=<?= (int)$m['id'] ?>&download=1">JSON</a>
        <form method="post" onsubmit="return confirm(<?= isk_h(json_encode("Διαγραφή του χάρτη «{$m['name']}»;\n\nΘα διαγραφούν και όλες οι παρτίδες του: {$c['total']} συνολικά, από τις οποίες {$c['active']} ενεργές. Δεν αναιρείται.", JSON_UNESCAPED_UNICODE)) ?>)">
          <?= isk_csrf_field() ?><input type="hidden" name="act" value="delete"><input type="hidden" name="id" value="<?= (int)$m['id'] ?>">
          <button class="link danger">Διαγραφή</button></form>
      </td>
    </tr>
  <?php endforeach; ?>
  <?php if (!$maps): ?><tr><td colspan="7" class="empty">Δεν υπάρχει κανένας χάρτης. Ανέβασε έναν για να μπορούν να ξεκινήσουν παρτίδες.</td></tr><?php endif; ?>
  </tbody>
</table>
<p class="muted">Ενεργή είναι μια παρτίδα που δεν έχει φτάσει στην αποκάλυψη. Η διαγραφή ενός χάρτη σβήνει και όλες τις παρτίδες του, ενεργές και τελειωμένες.</p>

<form class="card" method="post" enctype="multipart/form-data">
  <h2>Ανέβασμα χάρτη</h2>
  <p class="muted">Αρχείο JSON από τον <a href="../mapbuilder/" target="_blank" rel="noopener">Σχεδιαστή χαρτών</a> (Αρχείο → Αποθήκευση ως JSON). Πριν μπει στο παιχνίδι, ο χάρτης ελέγχεται: μία Είσοδος, τουλάχιστον ένα δωμάτιο και ένας πίνακας ρεύματος, όλοι οι χώροι να φτάνονται από την Είσοδο, σκάλες συνδεδεμένες.</p>
  <?php if ($errors): ?><div class="flash err"><b>Ο χάρτης δεν ανέβηκε:</b><ul><?php foreach ($errors as $e): ?><li><?= isk_h($e) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
  <?= isk_csrf_field() ?><input type="hidden" name="act" value="upload">
  <div class="row">
    <label>Αρχείο<input type="file" name="file" accept=".json,application/json" required></label>
    <label>Πού μπαίνει
      <select name="replace">
        <option value="0">Νέος χάρτης</option>
        <?php foreach ($maps as $m): ?><option value="<?= (int)$m['id'] ?>">Αντικατάσταση του «<?= isk_h($m['name']) ?>»</option><?php endforeach; ?>
      </select>
    </label>
    <button class="primary">Ανέβασμα</button>
  </div>
  <p class="muted">Η αντικατάσταση αλλάζει μόνο τις νέες παρτίδες· όσες παίζονται κρατούν τον χάρτη με τον οποίο ξεκίνησαν.</p>
</form>
<?php isk_admin_foot();
