<?php
// Ίσκιωμα — διαχείριση: σύνδεση, προστασία φορμών, κοινή εμφάνιση των σελίδων του /admin.
declare(strict_types=1);
require_once __DIR__ . '/bootstrap.php';

const ISK_ADMIN_MAX_FAILS = 5;        // αποτυχημένες συνδέσεις ανά IP…
const ISK_ADMIN_FAIL_WINDOW = 900;    // …μέσα σε 15 λεπτά
const ISK_ADMIN_IDLE = 7200;          // αποσύνδεση μετά από 2 ώρες αδράνειας
const ISK_ADMIN_MIN_PASSWORD = 10;

function isk_admin_session(): void {
    if (session_status() === PHP_SESSION_ACTIVE) return;
    $path = rtrim(dirname($_SERVER['SCRIPT_NAME'] ?? '/admin/x.php'), '/') . '/';
    session_name('isk_admin');
    session_set_cookie_params(['lifetime' => 0, 'path' => $path, 'httponly' => true, 'samesite' => 'Strict',
                               'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off']);
    session_start();
    if (isset($_SESSION['admin_id']) && time() - ($_SESSION['seen'] ?? 0) > ISK_ADMIN_IDLE) { $_SESSION = []; session_regenerate_id(true); }
    if (isset($_SESSION['admin_id'])) $_SESSION['seen'] = time();
}

/**
 * Ο πρώτος διαχειριστής δημιουργείται από τις μεταβλητές ISKIOMA_ADMIN_USER και ISKIOMA_ADMIN_PASSWORD
 * (π.χ. στο docker-compose.yml), μόνο όταν δεν υπάρχει ακόμα κανένας. Δεν υπάρχει προεπιλεγμένος κωδικός.
 * Επιστρέφει μήνυμα για τη σελίδα σύνδεσης, ή null.
 */
function isk_admin_bootstrap(): ?string {
    $db = isk_db();
    if ((int)$db->query('SELECT COUNT(*) FROM admins')->fetchColumn() > 0) return null;
    $u = trim((string)getenv('ISKIOMA_ADMIN_USER')); $p = (string)getenv('ISKIOMA_ADMIN_PASSWORD');
    if ($u === '' || $p === '') return 'Δεν έχει οριστεί διαχειριστής. Βάλτε ISKIOMA_ADMIN_USER και ISKIOMA_ADMIN_PASSWORD στο docker-compose.yml και τρέξτε docker compose up -d.';
    if (mb_strlen($p) < ISK_ADMIN_MIN_PASSWORD) return 'Ο κωδικός στο ISKIOMA_ADMIN_PASSWORD πρέπει να έχει τουλάχιστον ' . ISK_ADMIN_MIN_PASSWORD . ' χαρακτήρες.';
    $db->prepare('INSERT INTO admins (username, pass_hash, created_at) VALUES (?,?,?)')->execute([$u, password_hash($p, PASSWORD_DEFAULT), time()]);
    return null;
}

function isk_admin_ip(): string { return (string)($_SERVER['REMOTE_ADDR'] ?? '?'); }

function isk_admin_locked(): bool {
    $st = isk_db()->prepare('SELECT COUNT(*) FROM admin_attempts WHERE ip = ? AND at > ?');
    $st->execute([isk_admin_ip(), time() - ISK_ADMIN_FAIL_WINDOW]);
    return (int)$st->fetchColumn() >= ISK_ADMIN_MAX_FAILS;
}

/** Επιστρέφει μήνυμα λάθους, ή null αν η σύνδεση πέτυχε. */
function isk_admin_login(string $user, string $pass): ?string {
    if (isk_admin_locked()) return 'Πολλές αποτυχημένες προσπάθειες. Δοκίμασε ξανά σε 15 λεπτά.';
    $db = isk_db();
    $st = $db->prepare('SELECT * FROM admins WHERE username = ?'); $st->execute([$user]);
    $a = $st->fetch();
    if (!$a || !password_verify($pass, $a['pass_hash'])) {
        $db->prepare('INSERT INTO admin_attempts (ip, at) VALUES (?, ?)')->execute([isk_admin_ip(), time()]);
        $db->prepare('DELETE FROM admin_attempts WHERE at < ?')->execute([time() - 86400]);
        return 'Λάθος όνομα ή κωδικός.';
    }
    if (password_needs_rehash($a['pass_hash'], PASSWORD_DEFAULT))
        $db->prepare('UPDATE admins SET pass_hash = ? WHERE id = ?')->execute([password_hash($pass, PASSWORD_DEFAULT), $a['id']]);
    $db->prepare('UPDATE admins SET last_login = ? WHERE id = ?')->execute([time(), $a['id']]);
    $db->prepare('DELETE FROM admin_attempts WHERE ip = ?')->execute([isk_admin_ip()]);
    session_regenerate_id(true);
    $_SESSION = ['admin_id' => (int)$a['id'], 'admin_name' => $a['username'], 'csrf' => bin2hex(random_bytes(32)), 'seen' => time()];
    return null;
}

function isk_admin(): ?array {
    isk_admin_session();
    return isset($_SESSION['admin_id']) ? ['id' => $_SESSION['admin_id'], 'name' => $_SESSION['admin_name']] : null;
}

/** Για σελίδες: χωρίς σύνδεση, στη σελίδα σύνδεσης. */
function isk_admin_require(): array {
    $a = isk_admin();
    if (!$a) { header('Location: login.php'); exit; }
    header('X-Frame-Options: DENY');
    header("Content-Security-Policy: frame-ancestors 'none'");
    return $a;
}

function isk_csrf(): string { return $_SESSION['csrf'] ??= bin2hex(random_bytes(32)); }
function isk_csrf_field(): string { return '<input type="hidden" name="csrf" value="' . isk_h(isk_csrf()) . '">'; }

/** Κάθε POST πρέπει να φέρνει το διακριτικό της συνεδρίας (φόρμα ή κεφαλίδα X-CSRF). */
function isk_csrf_check(): void {
    $t = (string)($_POST['csrf'] ?? $_SERVER['HTTP_X_CSRF'] ?? '');
    if (!hash_equals(isk_csrf(), $t)) { http_response_code(403); exit('Η φόρμα έληξε. Ανανέωσε τη σελίδα και δοκίμασε ξανά.'); }
}

/** Μήνυμα για την επόμενη σελίδα (μετά από ανακατεύθυνση). */
function isk_flash(?string $msg = null, string $kind = 'ok'): ?array {
    if ($msg !== null) { $_SESSION['flash'] = [$msg, $kind]; return null; }
    $f = $_SESSION['flash'] ?? null; unset($_SESSION['flash']);
    return $f;
}

function isk_dt(?float $t): string { return $t ? date('d/m H:i', (int)$t) : '—'; }
function isk_dur(float $sec): string { $m = (int)floor($sec / 60); return intdiv($m, 60) ? intdiv($m, 60) . ' ώ ' . ($m % 60) . ' λ' : $m . ' λ'; }

function isk_admin_head(string $title, ?array $admin, string $active = ''): void {
    $nav = ['games.php' => 'Παρτίδες', 'maps.php' => 'Χάρτες', 'account.php' => 'Λογαριασμός']; ?>
<!DOCTYPE html>
<html lang="el">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<title><?= isk_h($title) ?> · Διαχείριση · Ίσκιωμα</title>
<link rel="icon" href="../assets/mark.svg">
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Cardo:wght@400;700&family=Fira+Sans:wght@400;500;600&display=swap">
<link rel="stylesheet" href="admin.css?v=1">
</head>
<body>
<header class="top">
  <a class="brand" href="games.php"><?= ISK_MARK_SVG ?><span>Ίσκιωμα</span><small>Διαχείριση</small></a>
  <?php if ($admin): ?>
  <nav><?php foreach ($nav as $href => $label): ?><a href="<?= $href ?>"<?= $active === $href ? ' aria-current="page"' : '' ?>><?= $label ?></a><?php endforeach; ?></nav>
  <div class="sp"></div>
  <a class="ext" href="../mapbuilder/" target="_blank" rel="noopener">Σχεδιαστής χαρτών ↗</a>
  <form method="post" action="logout.php"><?= isk_csrf_field() ?><button class="link"><?= isk_h($admin['name']) ?> · Αποσύνδεση</button></form>
  <?php endif; ?>
</header>
<main>
<?php if ($f = ($admin ? isk_flash() : null)): ?><div class="flash <?= isk_h($f[1]) ?>"><?= isk_h($f[0]) ?></div><?php endif;
}

function isk_admin_foot(): void { ?>
</main>
</body>
</html>
<?php }
