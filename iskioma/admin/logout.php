<?php
// Ίσκιωμα — αποσύνδεση (μόνο με POST και διακριτικό φόρμας).
declare(strict_types=1);
require __DIR__ . '/../lib/admin.php';
isk_admin_session();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    isk_csrf_check();
    $_SESSION = [];
    session_regenerate_id(true);
}
header('Location: login.php');
