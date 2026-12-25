<?php
// Ίσκιωμα — διαχείριση: σημείο για τον Σχεδιαστή χαρτών, όταν ανοίγει από τον ίδιο server (/mapbuilder/).
//   GET  ?action=me      → αν υπάρχει σύνδεση: όνομα, διακριτικό φόρμας, λίστα χαρτών
//   POST action=upload   → {map, replace?} με κεφαλίδα X-CSRF
declare(strict_types=1);
require __DIR__ . '/../lib/admin.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
$out = function (array $d, int $code = 200) { http_response_code($code); echo json_encode($d, JSON_UNESCAPED_UNICODE); exit; };

$admin = isk_admin();
if (!$admin) $out(['ok' => false, 'login' => true, 'error' => 'Χρειάζεται σύνδεση στη διαχείριση.'], 401);

if ($_SERVER['REQUEST_METHOD'] === 'GET' && ($_GET['action'] ?? '') === 'me') {
    $out(['ok' => true, 'name' => $admin['name'], 'csrf' => isk_csrf(),
          'maps' => array_map(fn($m) => ['id' => (int)$m['id'], 'name' => $m['name']], isk_maps())]);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') $out(['ok' => false, 'error' => 'Άγνωστο αίτημα.'], 405);
isk_csrf_check();
$raw = (string)file_get_contents('php://input');
if (strlen($raw) > ISK_MAP_MAX_BYTES + 1024) $out(['ok' => false, 'error' => 'Ο χάρτης είναι πάνω από 1 MB.'], 413);
$in = json_decode($raw, true);
if (($in['action'] ?? '') !== 'upload') $out(['ok' => false, 'error' => 'Άγνωστη ενέργεια.'], 400);

[$errors, $clean] = isk_map_validate($in['map'] ?? null);
if ($errors) $out(['ok' => false, 'error' => 'Ο χάρτης δεν ανέβηκε.', 'errors' => $errors], 422);
$replace = (int)($in['replace'] ?? 0);
if (!$replace) {
    // ίδιο όνομα με υπάρχοντα χάρτη: ρωτάμε πρώτα αν θέλει αντικατάσταση
    foreach (isk_maps() as $m) if (mb_strtolower($m['name']) === mb_strtolower($clean['name']) && empty($in['as_new']))
        $out(['ok' => false, 'exists' => ['id' => (int)$m['id'], 'name' => $m['name']], 'error' => 'Υπάρχει ήδη χάρτης με αυτό το όνομα.'], 409);
} elseif (!isk_map_row($replace)) $replace = 0;
$id = isk_map_save($clean, $replace ?: null);
$out(['ok' => true, 'id' => $id, 'replaced' => (bool)$replace, 'name' => $clean['name']]);
