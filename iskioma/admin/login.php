<?php
// Ίσκιωμα — σύνδεση διαχειριστή.
declare(strict_types=1);
require __DIR__ . '/../lib/admin.php';
header('X-Frame-Options: DENY');
if (isk_admin()) { header('Location: games.php'); exit; }
$setup = isk_admin_bootstrap();
$error = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    isk_csrf_check();
    $error = isk_admin_login(trim((string)($_POST['user'] ?? '')), (string)($_POST['pass'] ?? ''));
    if (!$error) { header('Location: ' . (preg_match('/^[a-z]+\.php(\?[\w=&%-]*)?$/', (string)($_GET['next'] ?? '')) ? $_GET['next'] : 'games.php')); exit; }
}
isk_admin_head('Σύνδεση', null); ?>
<form class="card login" method="post">
  <h1>Σύνδεση διαχειριστή</h1>
  <?php if ($setup): ?><div class="flash err"><?= isk_h($setup) ?></div><?php endif; ?>
  <?php if ($error): ?><div class="flash err"><?= isk_h($error) ?></div><?php endif; ?>
  <?= isk_csrf_field() ?>
  <label>Όνομα χρήστη<input name="user" autocomplete="username" required autofocus value="<?= isk_h((string)($_POST['user'] ?? '')) ?>"></label>
  <label>Κωδικός<input name="pass" type="password" autocomplete="current-password" required></label>
  <button class="primary">Σύνδεση</button>
</form>
<?php isk_admin_foot();
