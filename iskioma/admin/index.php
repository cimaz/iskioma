<?php
// Ίσκιωμα — διαχείριση: η αρχική στέλνει στις παρτίδες (ή στη σύνδεση).
declare(strict_types=1);
require __DIR__ . '/../lib/admin.php';
header('Location: ' . (isk_admin() ? 'games.php' : 'login.php'));
