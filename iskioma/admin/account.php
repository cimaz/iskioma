<?php
// Ίσκιωμα — αλλαγή κωδικού του διαχειριστή.
declare(strict_types=1);
require __DIR__ . '/../lib/admin.php';
$admin = isk_admin_require();
$error = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    isk_csrf_check();
    $st = isk_db()->prepare('SELECT pass_hash FROM admins WHERE id = ?'); $st->execute([$admin['id']]);
    $new = (string)($_POST['new'] ?? '');
    if (!password_verify((string)($_POST['old'] ?? ''), (string)$st->fetchColumn())) $error = 'Ο τρέχων κωδικός δεν είναι σωστός.';
    elseif (mb_strlen($new) < ISK_ADMIN_MIN_PASSWORD) $error = 'Ο νέος κωδικός θέλει τουλάχιστον ' . ISK_ADMIN_MIN_PASSWORD . ' χαρακτήρες.';
    elseif ($new !== (string)($_POST['new2'] ?? '')) $error = 'Οι δύο νέοι κωδικοί δεν είναι ίδιοι.';
    else {
        isk_db()->prepare('UPDATE admins SET pass_hash = ? WHERE id = ?')->execute([password_hash($new, PASSWORD_DEFAULT), $admin['id']]);
        isk_flash('Ο κωδικός άλλαξε.'); header('Location: account.php'); exit;
    }
}
isk_admin_head('Λογαριασμός', $admin, 'account.php'); ?>
<h1>Λογαριασμός</h1>
<form class="card narrow" method="post">
  <h2>Αλλαγή κωδικού</h2>
  <?php if ($error): ?><div class="flash err"><?= isk_h($error) ?></div><?php endif; ?>
  <?= isk_csrf_field() ?>
  <label>Τρέχων κωδικός<input name="old" type="password" autocomplete="current-password" required></label>
  <label>Νέος κωδικός (τουλάχιστον <?= ISK_ADMIN_MIN_PASSWORD ?> χαρακτήρες)<input name="new" type="password" autocomplete="new-password" required minlength="<?= ISK_ADMIN_MIN_PASSWORD ?>"></label>
  <label>Ξανά ο νέος κωδικός<input name="new2" type="password" autocomplete="new-password" required></label>
  <button class="primary">Αλλαγή</button>
  <p class="muted">Ο κωδικός στο docker-compose.yml χρησιμοποιείται μόνο την πρώτη φορά, για να φτιαχτεί ο λογαριασμός. Μετά μπορείς να τον σβήσεις από εκεί.</p>
</form>
<?php isk_admin_foot();
