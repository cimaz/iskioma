<?php
// Ίσκιωμα — κοινή εκκίνηση: ρυθμίσεις, βάση, παρτίδες, παίκτες, εξοπλισμός.
declare(strict_types=1);

require_once __DIR__ . '/data.php';
require_once __DIR__ . '/maps.php';
require_once __DIR__ . '/models.php';
require_once __DIR__ . '/partials.php';

function isk_config(): array {
    static $cfg = null;
    return $cfg ??= require __DIR__ . '/config.php';
}

date_default_timezone_set(isk_config()['timezone'] ?? 'UTC');

const ISK_MIN_PLAYERS = 1;   // με 1 παίκτη το φάντασμα το παίζει πάντα η εφαρμογή
const ISK_MAX_PLAYERS = 8;
const ISK_NAME_MAX = 24;

function isk_db(): PDO {
    static $pdo = null;
    if ($pdo) return $pdo;
    $path = isk_config()['db_path'];
    $dir = dirname($path);
    if (!is_dir($dir)) @mkdir($dir, 0775, true);
    $pdo = new PDO('sqlite:' . $path, null, null, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    $pdo->exec('PRAGMA journal_mode = WAL');
    $pdo->exec('PRAGMA busy_timeout = 3000');
    $pdo->exec('CREATE TABLE IF NOT EXISTS games (
        code TEXT PRIMARY KEY,
        map TEXT NOT NULL,
        ghost TEXT NOT NULL,
        room TEXT NOT NULL,
        surface TEXT NOT NULL,
        created_at INTEGER NOT NULL,
        ended_at INTEGER,
        guess TEXT
    )');
    $pdo->exec('CREATE TABLE IF NOT EXISTS readings (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        code TEXT NOT NULL,
        tool TEXT NOT NULL,
        cell TEXT NOT NULL,
        room TEXT NOT NULL,
        result TEXT NOT NULL,
        found INTEGER NOT NULL DEFAULT 0,
        created_at INTEGER NOT NULL
    )');
    $pdo->exec('CREATE INDEX IF NOT EXISTS readings_code ON readings(code, id)');
    // Ο ρόλος 'ghost' είναι ο παίκτης που παίζει το φάντασμα· το όνομά του είναι το δικό του,
    // δεν έχει σχέση με το φάντασμα του παιχνιδιού. tools: έως 3 εργαλεία (μαζί με τα αντικείμενα, 3 θέσεις), χωρισμένα με κόμμα.
    $pdo->exec('CREATE TABLE IF NOT EXISTS players (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        code TEXT NOT NULL,
        seat INTEGER NOT NULL,
        name TEXT NOT NULL,
        role TEXT NOT NULL,
        token TEXT,
        tools TEXT NOT NULL DEFAULT \'\'
    )');
    $pdo->exec('CREATE INDEX IF NOT EXISTS players_code ON players(code, seat)');
    // Στήλες που προστέθηκαν αργότερα: προσθήκη σε παλιές βάσεις χωρίς να χαθεί τίποτα.
    $cols = array_column($pdo->query('PRAGMA table_info(games)')->fetchAll(), 'name');
    if (!in_array('players', $cols, true))      $pdo->exec('ALTER TABLE games ADD COLUMN players INTEGER NOT NULL DEFAULT 4');
    if (!in_array('ghost_player', $cols, true)) $pdo->exec('ALTER TABLE games ADD COLUMN ghost_player INTEGER NOT NULL DEFAULT 0');
    // Το δωμάτιο όπου μπήκε στο ταμπλό το χαμένο παιχνίδι (ανεκπλήρωτη υπόθεση). Κενό: δεν έχει μπει ακόμα.
    // Ο τάφος (λείψανα): ο γύρος του φαντάσματος όταν άνοιξε (0: κλειστός) και αν κάηκαν τα λείψανα.
    // Ραντίσματα με αγιασμό ανά δωμάτιο: {"salon": 2, …}.
    // Το μαντήλι (Νεράιδα): πού είναι (κουτάκι), ποιος το κρατά (id παίκτη), αν κάηκε.
    if (!in_array('kerchief_cell', $cols, true))   $pdo->exec("ALTER TABLE games ADD COLUMN kerchief_cell TEXT NOT NULL DEFAULT ''");
    if (!in_array('kerchief_holder', $cols, true)) $pdo->exec('ALTER TABLE games ADD COLUMN kerchief_holder INTEGER NOT NULL DEFAULT 0');
    if (!in_array('kerchief_dropped', $cols, true)) $pdo->exec('ALTER TABLE games ADD COLUMN kerchief_dropped INTEGER NOT NULL DEFAULT 0');
    if (!in_array('kerchief_home', $cols, true))   $pdo->exec("ALTER TABLE games ADD COLUMN kerchief_home TEXT NOT NULL DEFAULT ''");
    if (!in_array('kerchief_burned', $cols, true)) $pdo->exec('ALTER TABLE games ADD COLUMN kerchief_burned INTEGER NOT NULL DEFAULT 0');
    if (!in_array('sprinkles', $cols, true))    $pdo->exec("ALTER TABLE games ADD COLUMN sprinkles TEXT NOT NULL DEFAULT '{}'");
    if (!in_array('grave_open', $cols, true))   $pdo->exec('ALTER TABLE games ADD COLUMN grave_open INTEGER NOT NULL DEFAULT 0');
    if (!in_array('grave_burned', $cols, true)) $pdo->exec('ALTER TABLE games ADD COLUMN grave_burned INTEGER NOT NULL DEFAULT 0');
    // Σειρές: ποιος παίζει τώρα (θέση του παίκτη· 0 = το φάντασμα της εφαρμογής) και αν έκανε ήδη την ενέργειά του.
    if (!in_array('turn_seat', $cols, true))    $pdo->exec('ALTER TABLE games ADD COLUMN turn_seat INTEGER NOT NULL DEFAULT -1');
    if (!in_array('acted', $cols, true))        $pdo->exec("ALTER TABLE games ADD COLUMN acted TEXT NOT NULL DEFAULT ''");
    if (!in_array('ghost_msg', $cols, true))    $pdo->exec("ALTER TABLE games ADD COLUMN ghost_msg TEXT NOT NULL DEFAULT ''");
    if (!in_array('toy_room', $cols, true))     $pdo->exec("ALTER TABLE games ADD COLUMN toy_room TEXT NOT NULL DEFAULT ''");
    // Τα εργαλεία που φόρτωσαν στο φορτηγό στην αρχή της παρτίδας· μόνο αυτά μπορούν να πάρουν οι ερευνητές.
    if (!in_array('truck', $cols, true))        $pdo->exec("ALTER TABLE games ADD COLUMN truck TEXT NOT NULL DEFAULT '" . implode(',', array_keys(ISK_TOOLS)) . "'");
    // Η ακριβής στιγμή έναρξης (δευτερόλεπτα με δεκαδικά): από αυτήν μετρά η φθορά της λογικής.
    if (!in_array('started_at', $cols, true))   $pdo->exec('ALTER TABLE games ADD COLUMN started_at REAL');
    // Γύροι του παίκτη-φαντάσματος: ένα τρόμαγμα ανά γύρο.
    if (!in_array('ghost_turn', $cols, true))   $pdo->exec('ALTER TABLE games ADD COLUMN ghost_turn INTEGER NOT NULL DEFAULT 0');
    if (!in_array('ghost_scared', $cols, true)) $pdo->exec('ALTER TABLE games ADD COLUMN ghost_scared INTEGER NOT NULL DEFAULT 0');
    $pdo->exec('CREATE TABLE IF NOT EXISTS sanity_events (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        code TEXT NOT NULL,
        player_id INTEGER NOT NULL,
        kind TEXT NOT NULL,
        delta REAL NOT NULL,
        reason TEXT NOT NULL,
        at REAL NOT NULL,
        by_name TEXT NOT NULL DEFAULT \'\'
    )');
    $pdo->exec('CREATE INDEX IF NOT EXISTS sanity_code ON sanity_events(code, at)');
    // Παύσεις από την οθόνη τραπεζιού: όσο κρατούν, ο χρόνος του παιχνιδιού σταματά.
    if (!in_array('paused_at', $cols, true)) $pdo->exec('ALTER TABLE games ADD COLUMN paused_at REAL');
    $pdo->exec('CREATE TABLE IF NOT EXISTS pauses (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        code TEXT NOT NULL,
        from_at REAL NOT NULL,
        to_at REAL
    )');
    // Διακοπές ρεύματος: πότε έπεσε ο γενικός και πότε (και ποιος) τον σήκωσε.
    // Πότε κουβαλούσε φακό κάθε ερευνητής (για τη φθορά της λογικής στο σκοτάδι).
    $pdo->exec('CREATE TABLE IF NOT EXISTS torch_log (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        code TEXT NOT NULL,
        player_id INTEGER NOT NULL,
        on_at REAL NOT NULL,
        off_at REAL
    )');
    $pdo->exec('CREATE TABLE IF NOT EXISTS outages (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        code TEXT NOT NULL,
        off_at REAL NOT NULL,
        on_at REAL,
        on_by TEXT NOT NULL DEFAULT \'\'
    )');
    // Χάρτες: το JSON του Σχεδιαστή. Κάθε παρτίδα κρατά τον χάρτη της (map_id) και αντίγραφό του (map_data).
    $pdo->exec('CREATE TABLE IF NOT EXISTS maps (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        slug TEXT NOT NULL UNIQUE,
        name TEXT NOT NULL,
        data TEXT NOT NULL,
        active INTEGER NOT NULL DEFAULT 1,
        created_at INTEGER NOT NULL,
        updated_at INTEGER NOT NULL
    )');
    if (!in_array('map_id', $cols, true))   $pdo->exec('ALTER TABLE games ADD COLUMN map_id INTEGER');
    if (!in_array('map_data', $cols, true)) $pdo->exec('ALTER TABLE games ADD COLUMN map_data TEXT');
    $pdo->exec('CREATE INDEX IF NOT EXISTS games_map ON games(map_id)');
    // Διαχειριστές και αποτυχημένες συνδέσεις (για όριο προσπαθειών).
    $pdo->exec('CREATE TABLE IF NOT EXISTS admins (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        username TEXT NOT NULL UNIQUE,
        pass_hash TEXT NOT NULL,
        created_at INTEGER NOT NULL,
        last_login INTEGER
    )');
    $pdo->exec('CREATE TABLE IF NOT EXISTS admin_attempts (ip TEXT NOT NULL, at INTEGER NOT NULL)');
    // Κυνήγι και φάντασμα της εφαρμογής.
    // Ήττα: όλοι οι ερευνητές έγιναν πνεύματα (η παρτίδα κλείνει χωρίς απάντηση).
    if (!in_array('lost', $cols, true))       $pdo->exec('ALTER TABLE games ADD COLUMN lost INTEGER NOT NULL DEFAULT 0');
    if (!in_array('hunt_try', $cols, true))   $pdo->exec('ALTER TABLE games ADD COLUMN hunt_try INTEGER NOT NULL DEFAULT 0');    // σειρά της τελευταίας απόπειρας
    if (!in_array('calm_until', $cols, true)) $pdo->exec('ALTER TABLE games ADD COLUMN calm_until INTEGER NOT NULL DEFAULT 0');  // ηρεμία έως αυτή τη σειρά
    if (!in_array('anger', $cols, true))      $pdo->exec('ALTER TABLE games ADD COLUMN anger REAL NOT NULL DEFAULT 0');
    if (!in_array('anger_at', $cols, true))   $pdo->exec('ALTER TABLE games ADD COLUMN anger_at REAL NOT NULL DEFAULT 0');   // σε δευτερόλεπτα παιχνιδιού
    if (!in_array('true_name', $cols, true))  $pdo->exec('ALTER TABLE games ADD COLUMN true_name TEXT');
    if (!in_array('hunts', $cols, true))      $pdo->exec('ALTER TABLE games ADD COLUMN hunts INTEGER NOT NULL DEFAULT 0');
    if (!in_array('hunt_card', $cols, true))  $pdo->exec('ALTER TABLE games ADD COLUMN hunt_card TEXT');   // JSON όσο κρατά κυνήγι
    if (!in_array('ghost_last', $cols, true)) $pdo->exec('ALTER TABLE games ADD COLUMN ghost_last REAL');
    // Γεγονότα για το ημερολόγιο που δεν είναι μετρήσεις ή λογική (κυνήγια, ήσυχες σειρές του φαντάσματος).
    $pdo->exec('CREATE TABLE IF NOT EXISTS glog (id INTEGER PRIMARY KEY AUTOINCREMENT, code TEXT NOT NULL, at REAL NOT NULL, kind TEXT NOT NULL, title TEXT NOT NULL, detail TEXT NOT NULL DEFAULT \'\')');
    // Μυστικές γραμμές (ο θυμός και γιατί άλλαξε) που βλέπει μόνο το φάντασμα.
    if (!in_array('secret', array_column($pdo->query('PRAGMA table_info(glog)')->fetchAll(), 'name'), true))
        $pdo->exec('ALTER TABLE glog ADD COLUMN secret INTEGER NOT NULL DEFAULT 0');
    $pc = array_column($pdo->query('PRAGMA table_info(players)')->fetchAll(), 'name');
    // Πού στέκεται κάθε ερευνητής (το δηλώνει από το κινητό του)· το χρειάζεται το φάντασμα της εφαρμογής.
    if (!in_array('cell', $pc, true)) $pdo->exec('ALTER TABLE players ADD COLUMN cell TEXT NOT NULL DEFAULT \'\'');
    // Σκάψιμο σε εξέλιξη: πού και σε ποιον γύρο του φαντάσματος έγινε το πρώτο μισό.
    // Ο γύρος του φαντάσματος όπου ο ερευνητής ράντισε τελευταία φορά (ένα ράντισμα ανά γύρο).
    if (!in_array('sprinkle_turn', $pc, true)) $pdo->exec('ALTER TABLE players ADD COLUMN sprinkle_turn INTEGER NOT NULL DEFAULT -1');
    // Ανάγνωση εξορκισμού σε εξέλιξη: δωμάτιο, σελίδα (1–3) και γύρος της τελευταίας σελίδας.
    // Πνεύμα: ερευνητής που πιάστηκε με λογική 3 ή λιγότερο. Δεν παίζει σειρά και δεν τρομάζει.
    if (!in_array('spirit', $pc, true)) $pdo->exec('ALTER TABLE players ADD COLUMN spirit INTEGER NOT NULL DEFAULT 0');
    // Σίδερο στο προσκέφαλο: κουτάκι, βήμα (1–2) και γύρος. Κύκλος: δωμάτιο και γύρος του αναμμένου κεριού.
    foreach (['lie_cell TEXT NOT NULL DEFAULT \'\'', 'lie_step INTEGER NOT NULL DEFAULT 0', 'lie_turn INTEGER NOT NULL DEFAULT 0', 'candle_room TEXT NOT NULL DEFAULT \'\'', 'candle_turn INTEGER NOT NULL DEFAULT 0'] as $col)
        if (!in_array(explode(' ', $col)[0], $pc, true)) $pdo->exec('ALTER TABLE players ADD COLUMN ' . $col);
    if (!in_array('read_room', $pc, true)) $pdo->exec("ALTER TABLE players ADD COLUMN read_room TEXT NOT NULL DEFAULT ''");
    if (!in_array('read_page', $pc, true)) $pdo->exec('ALTER TABLE players ADD COLUMN read_page INTEGER NOT NULL DEFAULT 0');
    if (!in_array('read_turn', $pc, true)) $pdo->exec('ALTER TABLE players ADD COLUMN read_turn INTEGER NOT NULL DEFAULT 0');
    if (!in_array('search_turn', $pc, true)) $pdo->exec('ALTER TABLE players ADD COLUMN search_turn INTEGER NOT NULL DEFAULT -1');
    if (!in_array('insult_turn', $pc, true)) $pdo->exec('ALTER TABLE players ADD COLUMN insult_turn INTEGER NOT NULL DEFAULT -1');
    if (!in_array('salt_turn', $pc, true)) $pdo->exec('ALTER TABLE players ADD COLUMN salt_turn INTEGER NOT NULL DEFAULT -1');
    if (!in_array('dig_cell', $pc, true)) $pdo->exec('ALTER TABLE players ADD COLUMN dig_cell TEXT NOT NULL DEFAULT \'\'');
    if (!in_array('dig_turn', $pc, true)) $pdo->exec('ALTER TABLE players ADD COLUMN dig_turn INTEGER NOT NULL DEFAULT 0');
    // Σημειωματάριο: πού το άφησε ο ερευνητής, σε ποια σειρά του φαντάσματος, αν πέρασε ήδη μια σειρά, τι γράφτηκε.
    foreach (['nb_cell TEXT NOT NULL DEFAULT \'\'', 'nb_turn INTEGER NOT NULL DEFAULT 0', 'nb_done INTEGER NOT NULL DEFAULT 0', 'nb_text TEXT NOT NULL DEFAULT \'\''] as $col)
        if (!in_array(strtok($col, ' '), $pc, true)) $pdo->exec('ALTER TABLE players ADD COLUMN ' . $col);
    // Ηρεμιστικά χάπια: πόσα φόρτωσαν στο στήσιμο, πόσα μένουν στο φορτηγό, πόσα κουβαλά κάθε ερευνητής.
    // Το μουσικό κουτί καταργήθηκε: βγαίνει από τους αποθηκευμένους χάρτες και από τα αντίγραφα των παρτίδων.
    foreach (['maps' => 'data', 'games' => 'map_data'] as $t => $c) {
        $rows = $pdo->query("SELECT rowid AS rid, $c FROM $t WHERE $c LIKE '%\"musicbox\"%'")->fetchAll();
        foreach ($rows as $r) {
            $d = json_decode((string)$r[$c], true);
            if (!is_array($d)) continue;
            $d['objects'] = array_values(array_filter((array)($d['objects'] ?? []), fn($o) => ($o['type'] ?? '') !== 'musicbox'));
            $pdo->prepare("UPDATE $t SET $c = ? WHERE rowid = ?")->execute([json_encode($d, JSON_UNESCAPED_UNICODE), $r["rid"]]);
        }
    }
    if (!in_array('pills_loaded', $cols, true)) $pdo->exec('ALTER TABLE games ADD COLUMN pills_loaded INTEGER NOT NULL DEFAULT ' . ISK_PILLS_DEFAULT);
    if (!in_array('pills_truck', $cols, true))  $pdo->exec('ALTER TABLE games ADD COLUMN pills_truck INTEGER NOT NULL DEFAULT ' . ISK_PILLS_DEFAULT);
    if (!in_array('pills', $pc, true)) $pdo->exec('ALTER TABLE players ADD COLUMN pills INTEGER NOT NULL DEFAULT 0');
    // Άμυνες στο κυνήγι (JSON): στο φορτηγό {loaded:{…}, truck:{…}}, στον ερευνητή {incense, holy, cross, jammer, jam_empty}.
    if (!in_array('defense', $cols, true)) $pdo->exec("ALTER TABLE games ADD COLUMN defense TEXT NOT NULL DEFAULT ''");
    // Πώς τελείωσε η παρτίδα: 'method' (σωστή μέθοδος εξόντωσης), 'lost' (όλοι πνεύματα) ή 'guess' (παλιές παρτίδες).
    foreach (['ended_by', 'end_method', 'end_player'] as $c)
        if (!in_array($c, $cols, true)) $pdo->exec("ALTER TABLE games ADD COLUMN $c TEXT NOT NULL DEFAULT ''");
    if (!in_array('defense', $pc, true)) $pdo->exec("ALTER TABLE players ADD COLUMN defense TEXT NOT NULL DEFAULT ''");
    // Πόσα χάπια αφαίρεσε από τον ερευνητή μια καταγραφή λογικής (για να τα επιστρέψει η αναίρεση).
    if (!in_array('pills', array_column($pdo->query('PRAGMA table_info(sanity_events)')->fetchAll(), 'name'), true))
        $pdo->exec('ALTER TABLE sanity_events ADD COLUMN pills INTEGER NOT NULL DEFAULT 0');
    // Τα αναλώσιμα άμυνας που έχασε ο ερευνητής όταν τον έπιασαν (JSON), για να τα επιστρέψει η αναίρεση.
    if (!in_array('lost', array_column($pdo->query('PRAGMA table_info(sanity_events)')->fetchAll(), 'name'), true))
        $pdo->exec("ALTER TABLE sanity_events ADD COLUMN lost TEXT NOT NULL DEFAULT ''");
    isk_maps_seed($pdo);
    $cols = array_column($pdo->query('PRAGMA table_info(readings)')->fetchAll(), 'name');
    if (!in_array('player', $cols, true))       $pdo->exec('ALTER TABLE readings ADD COLUMN player TEXT NOT NULL DEFAULT \'\'');
    return $pdo;
}

/** A game by its 6-digit code, or null. */
function isk_game(string $code): ?array {
    if (!preg_match('/^\d{6}$/', $code)) return null;
    $st = isk_db()->prepare('SELECT * FROM games WHERE code = ?');
    $st->execute([$code]);
    $game = $st->fetch() ?: null;
    // Από εδώ και πέρα το αίτημα δουλεύει με τον χάρτη αυτής της παρτίδας.
    if ($game) isk_use_map($game['map_data'] ? (json_decode($game['map_data'], true) ?: isk_default_map_data()) : isk_default_map_data());
    return $game;
}

/** Σβήνει παρτίδες μαζί με όλα τα δεδομένα τους (μετρήσεις, παίκτες, λογική, ρεύμα, παύσεις). */
function isk_delete_games(array $codes): void {
    if (!$codes) return;
    $db = isk_db();
    foreach (array_chunk(array_values($codes), 400) as $chunk) {
        $in = implode(',', array_fill(0, count($chunk), '?'));
        foreach (['readings', 'players', 'sanity_events', 'outages', 'torch_log', 'pauses', 'glog', 'games'] as $t)
            $db->prepare("DELETE FROM $t WHERE code IN ($in)")->execute($chunk);
    }
}

/**
 * Check the table setup. $players is a list of ['name' => …, 'ghost' => bool].
 * 1–8 players (solo: the app plays the ghost), names filled in and different, at most one ghost player; with 8 players exactly one.
 * Returns an error message, or null when the setup is valid.
 */
function isk_setup_error(array $players, bool $ghostPlayer, array $truck = ['thermo'], int $pills = ISK_PILLS_DEFAULT, array $defense = ISK_DEFENSE_DEFAULT): ?string {
    if (!$truck) return 'Βάλε τουλάχιστον ένα εργαλείο στο φορτηγό.';
    if ($pills < 0 || $pills > ISK_PILLS_MAX) return 'Στο φορτηγό χωρούν από 0 έως ' . ISK_PILLS_MAX . ' ηρεμιστικά.';
    foreach ($defense as $k => $n) {
        if (isset(ISK_FIXED_STOCK[$k])) continue;   // πάντα στο φορτηγό, δεν το διαλέγει η ομάδα
        if (!isset(isk_stock_items()[$k])) return 'Άγνωστο αντικείμενο.';
        if (!is_int($n) || $n < 0 || $n > isk_stock_max($k)) return isk_stock_items()[$k][0] . ': στο φορτηγό χωρούν από 0 έως ' . isk_stock_max($k) . '.';
    }
    foreach ($truck as $t) if (!isset(ISK_TOOLS[$t])) return 'Άγνωστο εργαλείο.';
    $n = count($players);
    if ($n < ISK_MIN_PLAYERS || $n > ISK_MAX_PLAYERS) return 'Το παιχνίδι παίζεται από 1 έως 8 παίκτες.';
    if ($n === 1 && $ghostPlayer) return 'Με 1 παίκτη το φάντασμα το παίζει η εφαρμογή.';
    if ($n === ISK_MAX_PLAYERS && !$ghostPlayer) return 'Με 8 παίκτες, ένας πρέπει να παίζει το φάντασμα.';
    $names = [];
    $ghosts = 0;
    foreach ($players as $p) {
        $name = isk_clean_name((string)($p['name'] ?? ''));
        if ($name === '') return 'Γράψε το όνομα κάθε παίκτη.';
        if (mb_strlen($name) > ISK_NAME_MAX) return 'Τα ονόματα έχουν έως ' . ISK_NAME_MAX . ' χαρακτήρες.';
        $key = mb_strtolower($name);
        if (isset($names[$key])) return 'Δύο παίκτες έχουν το ίδιο όνομα: ' . $name . '.';
        $names[$key] = true;
        if (!empty($p['ghost'])) $ghosts++;
    }
    if ($ghostPlayer && $ghosts !== 1) return 'Διάλεξε ποιος παίκτης θα παίζει το φάντασμα.';
    if (!$ghostPlayer && $ghosts !== 0) return 'Δεν έχει επιλεγεί ρόλος φαντάσματος σε αυτή την παρτίδα.';
    return null;
}

function isk_clean_name(string $s): string {
    return trim(preg_replace('/\s+/u', ' ', strip_tags($s)) ?? '');
}

/** Create a new game with a random ghost, room and touched surface, and its players. */
function isk_create_game(array $players, bool $ghostPlayer, array $truck, ?int $mapId = null, int $pills = ISK_PILLS_DEFAULT, array $defense = ISK_DEFENSE_DEFAULT): array {
    // Το φορτηγό κρατά τη σειρά του καταλόγου εργαλείων, χωρίς διπλά.
    $truck = array_values(array_intersect(array_keys(ISK_TOOLS), array_map('strval', $truck)));
    if ($err = isk_setup_error($players, $ghostPlayer, $truck, $pills, $defense)) throw new InvalidArgumentException($err);
    $defense = array_merge(isk_defense_norm($defense), ISK_FIXED_STOCK);
    $db = isk_db();
    $days = (int)(isk_config()['purge_after_days'] ?? 0);
    if ($days > 0) {
        $st = $db->prepare('SELECT code FROM games WHERE created_at < ?');
        $st->execute([time() - $days * 86400]);
        isk_delete_games($st->fetchAll(PDO::FETCH_COLUMN));
    }
    // Ο χάρτης: αυτός που διάλεξαν, αλλιώς ο πρώτος διαθέσιμος. Η παρτίδα κρατά δικό της αντίγραφο.
    $maps = isk_maps(true);
    if (!$maps) throw new InvalidArgumentException('Δεν υπάρχει διαθέσιμος χάρτης. Ο διαχειριστής πρέπει να ενεργοποιήσει έναν.');
    $mapId = $mapId ?: (int)$maps[0]['id'];
    if (!in_array($mapId, array_map('intval', array_column($maps, 'id')), true)) throw new InvalidArgumentException('Αυτός ο χάρτης δεν είναι διαθέσιμος.');
    $mapRow = isk_map_row($mapId);
    isk_use_map(json_decode($mapRow['data'], true));
    $ghosts = array_keys(ISK_GHOSTS);
    // Το φάντασμα δεν είναι ποτέ σε εξωτερικό χώρο, άρα ούτε στην Είσοδο.
    $rooms = array_values(array_filter(isk_areas(), fn($a) => $a['kind'] === 'room'));
    for ($i = 0; $i < 20; $i++) {
        $code = (string)random_int(100000, 999999);
        if (isk_game($code)) continue;
        $game = [
            'code' => $code, 'map' => $mapRow['slug'],
            'ghost' => $ghosts[random_int(0, count($ghosts) - 1)],
            'room' => $rooms[random_int(0, count($rooms) - 1)]['id'],
            'surface' => random_int(0, 1) ? 'door' : 'win',
            'created_at' => time(),
            'players' => count($players),
            'ghost_player' => $ghostPlayer ? 1 : 0,
            'truck' => implode(',', $truck),
            'started_at' => microtime(true),
            'map_id' => $mapId,
            'map_data' => $mapRow['data'],
            'pills_loaded' => $pills,
            'pills_truck' => $pills,
            'defense' => json_encode(['loaded' => $defense, 'truck' => $defense]),
        ];
        $db->beginTransaction();
        $db->prepare('INSERT INTO games (code, map, ghost, room, surface, created_at, players, ghost_player, truck, started_at, map_id, map_data, pills_loaded, pills_truck, defense) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)')
           ->execute(array_values($game));
        // Η παρτίδα ξεκινά στα σκοτεινά: ο γενικός είναι πεσμένος από τη στιγμή της έναρξης.
        $db->prepare('INSERT INTO outages (code, off_at) VALUES (?, ?)')->execute([$code, $game['started_at']]);
        // Το μαντήλι: η εφαρμογή το κρύβει σε κρυψώνα, σε κάθε παρτίδα. Με τη Νεράιδα, στο δωμάτιό της ή σε γειτονικό.
        if ($kc = isk_kerchief_spot($game)) $db->prepare('UPDATE games SET kerchief_cell = ?, kerchief_home = ? WHERE code = ?')->execute([$kc, $kc, $code]);
        // Το χαμένο παιχνίδι: όταν το φάντασμα το παίζει η εφαρμογή, διαλέγει εκείνη το δωμάτιο· αλλιώς ο παίκτης-φάντασμα.
        $game['toy_room'] = '';
        if (!$ghostPlayer) {
            $toy = isk_toy_rooms($game);
            $game['toy_room'] = $toy[random_int(0, count($toy) - 1)];
            $db->prepare('UPDATE games SET toy_room = ? WHERE code = ?')->execute([$game['toy_room'], $code]);
        }
        $ins = $db->prepare('INSERT INTO players (code, seat, name, role) VALUES (?,?,?,?)');
        foreach (array_values($players) as $seat => $p) {
            $ins->execute([$code, $seat + 1, isk_clean_name((string)$p['name']), !empty($p['ghost']) ? 'ghost' : 'investigator']);
        }
        $db->commit();
        return $game + ['ended_at' => null, 'guess' => null];
    }
    throw new RuntimeException('Δεν βρέθηκε ελεύθερος κωδικός.');
}

// ---------- players ----------

function isk_players(string $code): array {
    $st = isk_db()->prepare('SELECT * FROM players WHERE code = ? ORDER BY seat');
    $st->execute([$code]);
    return $st->fetchAll();
}

/** Θέσεις εξοπλισμού ανά ερευνητή: 3, ή 4 όταν υπάρχει μόνο ένας ερευνητής (σόλο). */
function isk_slots(array $game): int {
    $n = count(array_filter(isk_players($game['code']), fn($p) => $p['role'] === 'investigator'));
    return $n === 1 ? ISK_SOLO_SLOTS : ISK_TOOLS_PER_PLAYER;
}

/**
 * Πνεύμα: ό,τι κουβαλά ακόμα (εργαλεία, σημειωματάριο, μη αναλώσιμα όπως συσκευή, φτυάρι, μαχαίρι) γυρνά μόνο του στο φορτηγό.
 * Επιστρέφει τι γύρισε, για την αναίρεση.
 */
function isk_spirit_return(array $game, int $id): array {
    $db = isk_db();
    $st = $db->prepare('SELECT tools, defense, nb_cell, nb_turn, nb_text, nb_done FROM players WHERE id = ?'); $st->execute([$id]); $p = $st->fetch();
    $out = ['_tools' => (string)$p['tools'], '_nb' => [$p['nb_cell'], (int)$p['nb_turn'], $p['nb_text'], (int)$p['nb_done']], '_ret' => []];
    $def = isk_player_defense($p);
    $out['_jam'] = (int)$def['jam_empty'];
    $st = $db->prepare('SELECT defense FROM games WHERE code = ?'); $st->execute([$game['code']]);
    $g = json_decode((string)$st->fetchColumn(), true) ?: [];
    $truck = isk_defense_norm($g['truck'] ?? []);
    foreach (isk_stock_items() as $k => $_) if ($def[$k] > 0) { $out['_ret'][$k] = $def[$k]; $truck[$k] += $def[$k]; $def[$k] = 0; }
    $g['truck'] = $truck;
    $db->prepare('UPDATE games SET defense = ? WHERE code = ?')->execute([json_encode($g), $game['code']]);
    $db->prepare("UPDATE players SET tools = '', defense = ?, nb_cell = '', nb_turn = 0, nb_text = '', nb_done = 0 WHERE id = ?")
       ->execute([json_encode($def + ['jam_empty' => 0]), $id]);
    isk_torch_sync($game['code'], $id);
    return $out;
}

/** The tools loaded in this game's truck. */
/** Μετρητές αντικειμένων άμυνας: όλα τα κλειδιά, ακέραιοι ≥ 0. */
function isk_defense_norm(array $d): array {
    $out = [];
    foreach (isk_stock_items() as $k => $_) $out[$k] = max(0, (int)($d[$k] ?? 0));
    return $out;
}

/** Οι άμυνες της παρτίδας: όσες φόρτωσαν στο στήσιμο και όσες μένουν στο φορτηγό. Παλιές παρτίδες: καμία. */
function isk_defense_game(array $game): array {
    $st = isk_db()->prepare('SELECT defense FROM games WHERE code = ?');
    $st->execute([$game['code']]);
    $d = json_decode((string)$st->fetchColumn(), true) ?: [];
    return ['loaded' => isk_defense_norm($d['loaded'] ?? []), 'truck' => isk_defense_norm($d['truck'] ?? [])];
}

/** Οι άμυνες που κουβαλά ένας ερευνητής. jam_empty: πόσες από τις συσκευές του είναι ξεφόρτιστες. */
function isk_player_defense(array $p): array {
    $d = json_decode((string)($p['defense'] ?? ''), true) ?: [];
    $out = isk_defense_norm($d);
    $out['jam_empty'] = min($out['jammer'], max(0, (int)($d['jam_empty'] ?? 0)));
    return $out;
}

/** Τα ηρεμιστικά της παρτίδας: όσα φόρτωσαν στο στήσιμο και όσα μένουν ακόμα στο φορτηγό. */
function isk_pills(array $game): array {
    $st = isk_db()->prepare('SELECT pills_loaded, pills_truck FROM games WHERE code = ?');
    $st->execute([$game['code']]);
    $r = $st->fetch() ?: ['pills_loaded' => 0, 'pills_truck' => 0];
    return ['loaded' => (int)$r['pills_loaded'], 'truck' => (int)$r['pills_truck']];
}

function isk_truck(array $game): array {
    return $game['truck'] === '' ? [] : explode(',', $game['truck']);
}

function isk_tools_of(array $player): array {
    return $player['tools'] === '' ? [] : explode(',', $player['tools']);
}

/** Who holds each tool in this game: ['thermo' => 'Μαρία', …]. */
function isk_tool_holders(string $code): array {
    $out = [];
    foreach (isk_players($code) as $p) foreach (isk_tools_of($p) as $t) $out[$t] = $p['name'];
    return $out;
}

/** Players without secrets, for the browser. */
function isk_public_players(string $code): array {
    return array_map(fn($p) => [
        'id' => (int)$p['id'], 'name' => $p['name'], 'role' => $p['role'],
        'claimed' => $p['token'] !== null, 'tools' => isk_tools_of($p),
        'pills' => (int)($p['pills'] ?? 0),
        'defense' => isk_player_defense($p),
        'safe' => isk_in_entry($p),
        'spirit' => (bool)(int)($p['spirit'] ?? 0), 'seat' => (int)$p['seat'],
    ], isk_players($code));
}

/** Δεν τον φτάνει το φάντασμα: στέκεται στην Είσοδο ή έχει γίνει πνεύμα. */
function isk_untouchable(array $p): bool { return isk_in_entry($p) || (int)($p['spirit'] ?? 0); }

/** Ο ερευνητής στέκεται στην Είσοδο, όπου το φάντασμα δεν μπαίνει ποτέ (ούτε τα τρομάγματά του φτάνουν). */
function isk_in_entry(array $p): bool {
    if ($p['role'] !== 'investigator' || ($p['cell'] ?? '') === '') return false;
    $a = isk_area_at($p['cell']);
    return $a !== null && $a['kind'] === 'entry';
}

function isk_cookie_name(string $code): string { return 'isk_' . $code; }

function isk_cookie_path(): string {
    $dir = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/');
    return $dir . '/';
}

/** The player this phone has said it is, from its cookie; null if none or the token is stale. */
function isk_current_player(array $game): ?array {
    $raw = (string)($_COOKIE[isk_cookie_name($game['code'])] ?? '');
    if (!preg_match('/^(\d+):([a-f0-9]{32})$/', $raw, $m)) return null;
    $st = isk_db()->prepare('SELECT * FROM players WHERE id = ? AND code = ? AND token = ?');
    $st->execute([(int)$m[1], $game['code'], $m[2]]);
    return $st->fetch() ?: null;
}

/** This phone becomes this player. Any phone that was this player before loses the link. */
function isk_claim_player(array $game, int $playerId): ?array {
    $token = bin2hex(random_bytes(16));
    $st = isk_db()->prepare('UPDATE players SET token = ? WHERE id = ? AND code = ?');
    $st->execute([$token, $playerId, $game['code']]);
    if ($st->rowCount() !== 1) return null;
    setcookie(isk_cookie_name($game['code']), $playerId . ':' . $token, [
        'expires' => time() + 60 * 86400, 'path' => isk_cookie_path(),
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off', 'httponly' => true, 'samesite' => 'Lax',
    ]);
    $p = isk_db()->prepare('SELECT * FROM players WHERE id = ?'); $p->execute([$playerId]);
    return $p->fetch() ?: null;
}

function isk_forget_player(array $game): void {
    setcookie(isk_cookie_name($game['code']), '', ['expires' => time() - 3600, 'path' => isk_cookie_path()]);
}

/**
 * Change an investigator's equipment. Rules: up to 2 tools, one of each tool for the whole team,
 * and only while standing in the Entrance, where the truck is.
 * $pills: how many sedative pills to carry from now on (null = keep as is). They come from, or go back to,
 * the truck; they do not count towards the 2 tools. Returns an error message, or null on success.
 */
function isk_equip(array $game, array $player, string $cell, array $tools, ?int $pills = null, ?array $defense = null): ?string {
    if ($player['role'] !== 'investigator') return 'Μόνο οι ερευνητές κουβαλούν εργαλεία.';
    $area = isk_area_at($cell);
    if (!$area || $area['id'] !== isk_map()['entry']) return 'Εργαλεία αλλάζεις μόνο στην Είσοδο, δίπλα στο φορτηγό.';
    $tools = array_values(array_unique(array_map('strval', $tools)));
    if (($player['nb_cell'] ?? '') !== '' && !in_array('notebook', $tools, true))
        return 'Το σημειωματάριο είναι ακόμα στο ' . $player['nb_cell'] . '. Μάζεψέ το πρώτα από τη σελίδα του.';
    // Κάθε εργαλείο και κάθε αντικείμενο πιάνει μία θέση.
    $units = array_sum(array_intersect_key(isk_defense_norm($defense ?? isk_player_defense($player)), isk_stock_items())) + isk_kerchief_slots($game, $player);
    if (count($tools) + $units > isk_slots($game))
        return 'Κάθε ερευνητής έχει ' . isk_slots($game) . ' θέσεις: κάθε εργαλείο και κάθε αντικείμενο πιάνει μία. Διάλεξες ' . (count($tools) + $units) . '.';
    if ($pills !== null && $pills > ISK_PILLS_CARRY) return 'Κουβαλάς έως ' . ISK_PILLS_CARRY . ' ηρεμιστικά.';
    foreach ($tools as $t) {
        if (!isset(ISK_TOOLS[$t])) return 'Άγνωστο εργαλείο.';
        if (!in_array($t, isk_truck($game), true)) return ISK_TOOLS[$t][0] . ': δεν είναι στο φορτηγό σε αυτή την παρτίδα.';
    }
    $db = isk_db();
    $db->exec('BEGIN IMMEDIATE');
    try {
        foreach (isk_players($game['code']) as $p) {
            if ((int)$p['id'] === (int)$player['id']) continue;
            $taken = array_intersect($tools, isk_tools_of($p));
            if ($taken) {
                $db->exec('ROLLBACK');
                return ISK_TOOLS[reset($taken)][0] . ': το έχει ήδη ' . $p['name'] . '.';
            }
        }
        if ($pills !== null) {
            // Διαβάζονται ξανά μέσα στη συναλλαγή: δύο κινητά μπορεί να παίρνουν χάπια την ίδια στιγμή.
            $st = $db->prepare('SELECT pills_truck FROM games WHERE code = ?'); $st->execute([$game['code']]);
            $truck = (int)$st->fetchColumn();
            $st = $db->prepare('SELECT pills FROM players WHERE id = ?'); $st->execute([$player['id']]);
            $have = (int)$st->fetchColumn();
            if ($pills < 0) $pills = 0;
            if ($pills - $have > $truck) {
                $db->exec('ROLLBACK');
                return $truck === 0 ? 'Δεν έχουν μείνει ηρεμιστικά στο φορτηγό.' : ($truck === 1 ? 'Στο φορτηγό έχει μείνει μόνο 1 ηρεμιστικό.' : 'Στο φορτηγό έχουν μείνει μόνο ' . $truck . ' ηρεμιστικά.');
            }
            $db->prepare('UPDATE games SET pills_truck = pills_truck - ? WHERE code = ?')->execute([$pills - $have, $game['code']]);
            $db->prepare('UPDATE players SET pills = ? WHERE id = ?')->execute([$pills, $player['id']]);
        }
        if ($defense !== null) {
            // Ό,τι παίρνει έρχεται από το φορτηγό, ό,τι αφήνει γυρνά εκεί. Στο φορτηγό οι συσκευές φορτίζουν.
            $want = isk_defense_norm($defense);
            $st = $db->prepare('SELECT defense FROM games WHERE code = ?'); $st->execute([$game['code']]);
            $g = json_decode((string)$st->fetchColumn(), true) ?: [];
            $truck = isk_defense_norm($g['truck'] ?? []);
            $st = $db->prepare('SELECT defense FROM players WHERE id = ?'); $st->execute([$player['id']]);
            $have = isk_player_defense(['defense' => (string)$st->fetchColumn()]);
            foreach (isk_stock_items() as $k => [$name]) {
                if ($want[$k] - $have[$k] > $truck[$k]) {
                    $db->exec('ROLLBACK');
                    return $name . ': ' . ($truck[$k] === 0 ? 'δεν έχει μείνει άλλο στο φορτηγό.' : 'στο φορτηγό έχουν μείνει μόνο ' . $truck[$k] . '.');
                }
                $truck[$k] -= $want[$k] - $have[$k];
            }
            $g['truck'] = $truck;
            $db->prepare('UPDATE games SET defense = ? WHERE code = ?')->execute([json_encode($g), $game['code']]);
            $db->prepare('UPDATE players SET defense = ? WHERE id = ?')->execute([json_encode($want + ['jam_empty' => 0]), $player['id']]);
        }
        $db->prepare('UPDATE players SET tools = ? WHERE id = ?')->execute([implode(',', $tools), $player['id']]);
        isk_torch_sync($game['code'], (int)$player['id']);
        $db->exec('COMMIT');
    } catch (Throwable $e) {
        $db->exec('ROLLBACK');
        throw $e;
    }
    return null;
}

function isk_log(string $code, string $tool, string $cell, string $room, string $result, bool $found, string $player = ''): void {
    isk_db()->prepare('INSERT INTO readings (code, tool, cell, room, result, found, created_at, player) VALUES (?,?,?,?,?,?,?,?)')
        ->execute([$code, $tool, $cell, $room, $result, $found ? 1 : 0, time(), $player]);
}

// ---------- λογική ----------

/** Η στιγμή έναρξης της παρτίδας (παλιές παρτίδες: η στιγμή δημιουργίας). */
function isk_started(array $game): float {
    return (float)($game['started_at'] ?? 0) ?: (float)$game['created_at'];
}

/** Μέχρι πότε μετρά ο χρόνος: τώρα, ή η στιγμή που έκλεισε η παρτίδα. */
function isk_sanity_clock(array $game): float {
    return $game['ended_at'] ? (float)$game['ended_at'] : microtime(true);
}

function isk_pauses(string $code): array {
    $st = isk_db()->prepare('SELECT from_at, to_at FROM pauses WHERE code = ? ORDER BY from_at');
    $st->execute([$code]);
    return $st->fetchAll();
}

function isk_paused(array $game): bool {
    return !empty($game['paused_at']);
}

/** Χρόνος παιχνιδιού (δευτερόλεπτα) τη στιγμή $t: ό,τι πέρασε από την έναρξη, χωρίς τις παύσεις. */
function isk_game_seconds(float $start, float $t, array $pauses): float {
    $g = $t - $start;
    foreach ($pauses as $p) {
        $a = max($start, (float)$p['from_at']);
        $b = min($t, $p['to_at'] === null ? INF : (float)$p['to_at']);
        if ($b > $a) $g -= $b - $a;
    }
    return max(0.0, $g);
}

/** Παύση ή συνέχεια της παρτίδας. Επιστρέφει μήνυμα λάθους, ή null. */
function isk_set_pause(array $game, bool $pause): ?string {
    if ($game['ended_at']) return 'Η παρτίδα έχει τελειώσει.';
    $db = isk_db(); $now = microtime(true);
    if ($pause && !isk_paused($game)) {
        $db->prepare('INSERT INTO pauses (code, from_at) VALUES (?, ?)')->execute([$game['code'], $now]);
        $db->prepare('UPDATE games SET paused_at = ? WHERE code = ?')->execute([$now, $game['code']]);
    } elseif (!$pause && isk_paused($game)) {
        $db->prepare('UPDATE pauses SET to_at = ? WHERE code = ? AND to_at IS NULL')->execute([$now, $game['code']]);
        $db->prepare('UPDATE games SET paused_at = NULL WHERE code = ?')->execute([$game['code']]);
    }
    return null;
}

function isk_outages(string $code): array {
    $st = isk_db()->prepare('SELECT * FROM outages WHERE code = ? ORDER BY off_at');
    $st->execute([$code]);
    return $st->fetchAll();
}

/** Είναι πεσμένος ο γενικός αυτή τη στιγμή; */
function isk_power_off(array $game): bool {
    $st = isk_db()->prepare('SELECT 1 FROM outages WHERE code = ? AND on_at IS NULL');
    $st->execute([$game['code']]);
    return (bool)$st->fetchColumn();
}

/**
 * Πόση λογική τρώει ο χρόνος από τη στιγμή $a ως τη $b. Όσο ο γενικός είναι πεσμένος,
 * η φθορά σε εκείνο το διάστημα πολλαπλασιάζεται επί ISK_BLACKOUT_MULT.
 */
function isk_drain_span(float $start, float $a, float $b, array $outages, array $pauses = [], array $torch = []): float {
    if ($b <= $a) return 0.0;
    $g = fn(float $t) => isk_time_drain(isk_game_seconds($start, $t, $pauses));  // οι παύσεις δεν μετράνε
    $d = $g($b) - $g($a);
    foreach ($outages as $o) {
        $o0 = max($a, (float)$o['off_at']);
        $o1 = min($b, $o['on_at'] === null ? INF : (float)$o['on_at']);
        if ($o1 <= $o0) continue;
        $d += (ISK_BLACKOUT_MULT - 1) * ($g($o1) - $g($o0));
        // Όσο κουβαλούσε φακό μέσα στο σκοτάδι, η φθορά είναι ISK_TORCH_MULT αντί για ISK_BLACKOUT_MULT.
        foreach ($torch as $t) {
            $t0 = max($o0, (float)$t['on_at']);
            $t1 = min($o1, $t['off_at'] === null ? INF : (float)$t['off_at']);
            if ($t1 > $t0) $d -= (ISK_BLACKOUT_MULT - ISK_TORCH_MULT) * ($g($t1) - $g($t0));
        }
    }
    return $d;
}

/** Τα διαστήματα όπου ο καθένας κουβαλούσε φακό: [player_id => [[on_at, off_at], …]]. */
function isk_torch_log(string $code): array {
    $st = isk_db()->prepare('SELECT player_id, on_at, off_at FROM torch_log WHERE code = ? ORDER BY on_at'); $st->execute([$code]);
    $out = [];
    foreach ($st->fetchAll() as $r) $out[(int)$r['player_id']][] = $r;
    return $out;
}

/** Μετά από κάθε αλλαγή εξοπλισμού: ανοίγει ή κλείνει το διάστημα «κουβαλά φακό», ανάλογα με το τι κουβαλά τώρα. */
function isk_torch_sync(string $code, int $playerId): void {
    $db = isk_db();
    $st = $db->prepare('SELECT defense FROM players WHERE id = ?'); $st->execute([$playerId]);
    $has = (isk_player_defense(['defense' => (string)$st->fetchColumn()])['torch'] ?? 0) > 0;
    $st = $db->prepare('SELECT id FROM torch_log WHERE code = ? AND player_id = ? AND off_at IS NULL'); $st->execute([$code, $playerId]);
    $open = $st->fetchColumn();
    if ($has && !$open) $db->prepare('INSERT INTO torch_log (code, player_id, on_at) VALUES (?, ?, ?)')->execute([$code, $playerId, microtime(true)]);
    if (!$has && $open) $db->prepare('UPDATE torch_log SET off_at = ? WHERE id = ?')->execute([microtime(true), $open]);
}

/** Ποιοι κουβαλούν φακό αυτή τη στιγμή (για τον ζωντανό υπολογισμό της λογικής στα κινητά). */
function isk_torch_now(string $code): array {
    $st = isk_db()->prepare('SELECT DISTINCT player_id FROM torch_log WHERE code = ? AND off_at IS NULL'); $st->execute([$code]);
    return array_map('intval', $st->fetchAll(PDO::FETCH_COLUMN));
}

/** Ο ερευνητής σηκώνει τον γενικό. Πρέπει να στέκεται στον πίνακα ρεύματος. */
function isk_power_on(array $game, array $player, string $cell): ?string {
    if ($game['ended_at']) return 'Η παρτίδα έχει τελειώσει.';
    if ($player['role'] !== 'investigator') return 'Μόνο οι ερευνητές σηκώνουν τον γενικό.';
    if (!isk_power_off($game)) return 'Ο γενικός είναι ήδη πάνω.';
    if (!isk_at_breaker($cell)) return 'Πρέπει να σταθείς στον πίνακα ρεύματος (' . isk_breaker_info()['cell'] . ') ή ακριβώς δίπλα του.';
    isk_db()->prepare('UPDATE outages SET on_at = ?, on_by = ? WHERE code = ? AND on_at IS NULL')
        ->execute([microtime(true), $player['name'], $game['code']]);
    return null;
}

function isk_sanity_events(string $code): array {
    $st = isk_db()->prepare('SELECT * FROM sanity_events WHERE code = ? ORDER BY at, id');
    $st->execute([$code]);
    return $st->fetchAll();
}

/**
 * Η λογική κάθε ερευνητή τη στιγμή $at: [player_id => 7.43, …].
 * Ξεκινά από 10, ο χρόνος τη ρίχνει συνεχώς (όλο και πιο γρήγορα), και κάθε ενέργεια του φαντάσματος
 * αφαιρεί ή προσθέτει τη στιγμή που έγινε. Μένει πάντα μέσα στο 0–10.
 */
function isk_sanity(array $game, ?float $at = null): array {
    $start = isk_started($game);
    $at ??= isk_sanity_clock($game);
    $outs = isk_outages($game['code']);
    $pauses = isk_pauses($game['code']);
    $torch = isk_torch_log($game['code']);
    $byPlayer = [];
    foreach (isk_sanity_events($game['code']) as $e) $byPlayer[(int)$e['player_id']][] = $e;
    $out = [];
    foreach (isk_players($game['code']) as $p) {
        if ($p['role'] !== 'investigator') continue;
        $s = ISK_SANITY_MAX; $prev = $start;
        foreach ($byPlayer[(int)$p['id']] ?? [] as $e) {
            $t = min((float)$e['at'], $at);
            $s = max(0.0, $s - isk_drain_span($start, $prev, $t, $outs, $pauses, $torch[(int)$p['id']] ?? []));
            $s = min(ISK_SANITY_MAX, max(0.0, $s + (float)$e['delta']));
            $prev = $t;
        }
        $s = max(0.0, $s - isk_drain_span($start, $prev, $at, $outs, $pauses, $torch[(int)$p['id']] ?? []));
        $out[(int)$p['id']] = round($s, 2);
    }
    return $out;
}

/** Λογική της ομάδας: μέσος όρος των ερευνητών, με 2 δεκαδικά. */
function isk_team_sanity(array $sanity, ?array $game = null): ?float {
    // Τα πνεύματα δεν μετρούν πια στη λογική της ομάδας.
    if ($game) foreach (isk_players($game['code']) as $p) if ((int)($p['spirit'] ?? 0)) unset($sanity[(int)$p['id']]);
    return $sanity ? round(array_sum($sanity) / count($sanity), 2) : null;
}

/**
 * Καταγραφή μιας ενέργειας του φαντάσματος (ή ηρεμιστικού). $kind από ISK_SANITY_EVENTS.
 * Επιστρέφει μήνυμα λάθους, ή null.
 */
function isk_sanity_add(array $game, string $kind, array $playerIds, string $byName, ?string $reason = null, ?float $delta = null): ?string {
    if ($game['ended_at']) return 'Η παρτίδα έχει τελειώσει.';
    if (str_starts_with($kind, 'scare_') && isset(ISK_SCARES[substr($kind, 6)])) {
        [$label, , $loss, $scope] = ISK_SCARES[substr($kind, 6)];
        $d = -$loss;
    } elseif (isset(ISK_SANITY_EVENTS[$kind])) {
        [$label, $d, $scope] = ISK_SANITY_EVENTS[$kind];
    } elseif ($kind === 'calm') {
        return 'Το ηρεμιστικό το παίρνει ο ίδιος ο ερευνητής, από τον εξοπλισμό του.';
    } else return 'Άγνωστη ενέργεια.';
    $inv = array_map('intval', array_column(array_filter(isk_players($game['code']), fn($p) => $p['role'] === 'investigator'), 'id'));
    // Τα τρομάγματα «όλων» έρχονται με τους στόχους ήδη διαλεγμένους (χωρίς όσους είναι στην Είσοδο).
    $ids = ($scope === 'all' && !str_starts_with($kind, 'scare_')) ? $inv : array_values(array_unique(array_map('intval', $playerIds)));
    if (!$ids) return 'Διάλεξε ποιον αφορά.';
    if ($scope === 'one' && count($ids) !== 1) return 'Αυτό αφορά έναν μόνο ερευνητή.';
    foreach ($ids as $id) if (!in_array($id, $inv, true)) return 'Η λογική αφορά μόνο τους ερευνητές.';
    $db = isk_db();
    $now = microtime(true);
    $lose = in_array($kind, ISK_PILL_LOSS_EVENTS, true);
    // Χωρίς δική της συναλλαγή: την καλούν και μέσα από άλλες (τρομάγματα του φαντάσματος).
    $ins = $db->prepare('INSERT INTO sanity_events (code, player_id, kind, delta, reason, at, by_name, pills, lost) VALUES (?,?,?,?,?,?,?,?,?)');
    $get = $db->prepare('SELECT pills, defense FROM players WHERE id = ?');
    $before = $lose ? isk_sanity($game) : [];
    $spirits = []; $rows = []; $snapG = null;
    if ($lose) {   // στιγμιότυπο για την αναίρεση: μαντήλι, κεριά του κύκλου, κυνήγι
        $g0 = isk_game($game['code']);
        $snapG = ['kh' => (int)$g0['kerchief_holder'], 'kc' => $g0['kerchief_cell'], 'kd' => (int)$g0['kerchief_dropped'],
                  'hunt' => $g0['hunt_card'], 'calm' => (int)$g0['calm_until'], 'candles' => []];
        foreach (isk_players($game['code']) as $q) if ($q['candle_room'] !== '') $snapG['candles'][(int)$q['id']] = [$q['candle_room'], (int)$q['candle_turn']];
    }
    foreach ($ids as $id) {
        // Κλεμμένα ή πεσμένα: τα ηρεμιστικά που κουβαλούσε χάνονται (δεν γυρνούν στο φορτηγό).
        // Το ίδιο και τα αναλώσιμα άμυνας (θυμίαμα, αγιασμός, σταυρός)· η συσκευή παρεμβολών μένει.
        $lost = 0; $lostDef = [];
        if ($lose) {
            $get->execute([$id]); $row = $get->fetch();
            $lost = (int)$row['pills'];
            $def = isk_player_defense($row);
            $ps = $db->prepare('SELECT dig_cell, dig_turn, read_room, read_page, read_turn, lie_cell, lie_step, lie_turn FROM players WHERE id = ?'); $ps->execute([$id]);
            $lostDef['_p'] = $ps->fetch(PDO::FETCH_ASSOC);   // ό,τι διακόπτεται, για την αναίρεση
            foreach (isk_stock_items() as $k => [, , $consumable]) if ($consumable && $def[$k] > 0) { $lostDef[$k] = $def[$k]; $def[$k] = 0; }
            if ($lost || $lostDef) $db->prepare('UPDATE players SET pills = 0, defense = ? WHERE id = ?')->execute([json_encode($def), $id]);
            // Αν κρατούσε το μαντήλι, πέφτει εκεί που πιάστηκε.
            $kst = $db->prepare('SELECT g.kerchief_holder, p.cell FROM games g JOIN players p ON p.id = ? WHERE g.code = ?'); $kst->execute([$id, $game['code']]); $kr = $kst->fetch();
            if ($kr && (int)$kr['kerchief_holder'] === (int)$id) {
                if ($kr['cell'] !== '') {
                    $db->prepare('UPDATE games SET kerchief_holder = 0, kerchief_cell = ?, kerchief_dropped = 1 WHERE code = ?')->execute([$kr['cell'], $game['code']]);
                    isk_glog($game['code'], 'act', 'Το μαντήλι έπεσε', 'στο ' . $kr['cell'] . ' · όποιος ψάξει εκεί το βρίσκει');
                } else {   // καμία γνωστή θέση: γυρνά στην κρυψώνα όπου ήταν αρχικά, για να μη χαθεί
                    $gk = isk_game($game['code']); $home = $gk['kerchief_home'] !== '' ? $gk['kerchief_home'] : isk_kerchief_spot($gk);
                    $db->prepare('UPDATE games SET kerchief_holder = 0, kerchief_cell = ?, kerchief_dropped = 0 WHERE code = ?')->execute([$home, $game['code']]);
                    isk_glog($game['code'], 'act', 'Το μαντήλι χάθηκε στο σκοτάδι', 'είναι ξανά κρυμμένο σε μια κρυψώνα');
                }
            }
            // Όποιον πιάνει το φάντασμα, το σκάψιμο, η ανάγνωση και το σίδερο διακόπτονται: ξεκινούν από την αρχή.
            $db->prepare("UPDATE players SET dig_cell = '', dig_turn = 0, read_room = '', read_page = 0, read_turn = 0, lie_cell = '', lie_step = 0, lie_turn = 0 WHERE id = ?")->execute([$id]);
            // Ο κύκλος εξορκισμού σπάει: όλα τα κεριά σβήνουν.
            isk_circle_break($game, 'τον/την έπιασε το φάντασμα');
            // Με λογική 3 ή λιγότερο γίνεται πνεύμα.
            if (($before[$id] ?? 10) <= ISK_SPIRIT_AT) {
                $db->prepare('UPDATE players SET spirit = 1 WHERE id = ?')->execute([$id]);
                $lostDef['_spirit'] = 1; $spirits[] = $id;
                $lostDef += isk_spirit_return($game, (int)$id);   // ό,τι κουβαλά γυρνά στο φορτηγό
            }
        }
        $rows[] = [$game['code'], $id, $kind, $delta ?? (float)$d, $reason ?? $label, $now, $byName, $lost, $lostDef];
    }
    if ($lose) {
        $names = array_column(isk_players($game['code']), 'name', 'id');
        foreach ($spirits as $sid) isk_glog($game['code'], 'act', 'Ο/Η ' . ($names[$sid] ?? '?') . ' έγινε πνεύμα', 'Πιάστηκε με λογική 3 ή λιγότερο· δεν παίζει πια σειρά, αλλά μία φορά σε κάθε γύρο δείχνει ένα δωμάτιο.');
        $g = isk_game($game['code']);
        // Το πιάσιμο τελειώνει το κυνήγι.
        if ($g['hunt_card']) { $a0 = isk_anger($g, true); isk_hunt_end($g, null, false, 'Το φάντασμα έπιασε ερευνητή.'); $snapG['anger'] = isk_anger(isk_game($game['code']), true) - $a0; }
        if ($rows) $rows[0][8]['_g'] = $snapG;
    }
    foreach ($rows as $r) { $r[8] = $r[8] ? json_encode($r[8]) : ''; $ins->execute($r); }
    if ($lose) {
        // Όλοι πνεύματα: νικά το φάντασμα.
        $alive = array_filter(isk_players($game['code']), fn($p) => $p['role'] === 'investigator' && !(int)$p['spirit']);
        if (!$alive) isk_end_game(isk_game($game['code']), 'lost', '', 'το φάντασμα');
    }
    return null;
}

/**
 * Ο ερευνητής παίρνει ένα ηρεμιστικό από αυτά που κουβαλά: +3 λογική. Είναι η ενέργεια του γύρου του,
 * επιτρέπεται όπου κι αν βρίσκεται, μέσα στο κυνήγι και σε πανικό. Επιστρέφει μήνυμα λάθους, ή null.
 */
function isk_take_pill(array $game, array $player): ?string {
    if ($game['ended_at']) return 'Η παρτίδα έχει τελειώσει.';
    if ($player['role'] !== 'investigator') return 'Τα ηρεμιστικά είναι για τους ερευνητές.';
    $db = isk_db();
    $db->exec('BEGIN IMMEDIATE');
    $st = $db->prepare('SELECT pills FROM players WHERE id = ?'); $st->execute([$player['id']]);
    if ((int)$st->fetchColumn() < 1) {
        $db->exec('ROLLBACK');
        return 'Δεν κουβαλάς ηρεμιστικό. Πάρε από το φορτηγό, στην Είσοδο.';
    }
    $db->prepare('UPDATE players SET pills = pills - 1 WHERE id = ?')->execute([$player['id']]);
    $db->prepare('INSERT INTO sanity_events (code, player_id, kind, delta, reason, at, by_name, pills) VALUES (?,?,?,?,?,?,?,1)')
       ->execute([$game['code'], $player['id'], 'calm', (float)ISK_PILL_GAIN, 'Ηρεμιστικό', microtime(true), $player['name']]);
    $db->exec('COMMIT');
    return null;
}

/** Αναίρεση της τελευταίας καταγραφής που έγινε με το χέρι (όχι των αυτόματων από τα εργαλεία). */
function isk_sanity_undo(array $game): ?string {
    if ($game['ended_at']) return 'Η παρτίδα έχει τελειώσει.';
    $db = isk_db();
    $st = $db->prepare("SELECT at FROM sanity_events WHERE code = ? AND by_name <> '' ORDER BY at DESC, id DESC LIMIT 1");
    $st->execute([$game['code']]);
    $at = $st->fetchColumn();
    if ($at === false) return 'Δεν υπάρχει κάτι για αναίρεση.';
    // Ό,τι χάπια είχε αφαιρέσει η καταγραφή (ηρεμιστικό, κλοπή, πιάσιμο) επιστρέφουν στον ερευνητή.
    $st = $db->prepare("SELECT player_id, pills, lost FROM sanity_events WHERE code = ? AND at = ? AND by_name <> '' AND (pills > 0 OR lost <> '')");
    $st->execute([$game['code'], $at]);
    $back = $db->prepare('UPDATE players SET pills = pills + ? WHERE id = ?');
    foreach ($st->fetchAll() as $r) {
        $back->execute([(int)$r['pills'], (int)$r['player_id']]);
        if ($r['lost'] !== '') {   // και τα αναλώσιμα άμυνας που είχαν πέσει
            $p = isk_db()->prepare('SELECT defense FROM players WHERE id = ?'); $p->execute([(int)$r['player_id']]);
            $def = isk_player_defense(['defense' => (string)$p->fetchColumn()]);
            $lostAll = (array)json_decode($r['lost'], true);
            if (!empty($lostAll['_spirit'])) $db->prepare('UPDATE players SET spirit = 0 WHERE id = ?')->execute([(int)$r['player_id']]);
            if (!empty($lostAll['_p'])) {   // σκάψιμο, ανάγνωση, ξάπλωμα με το σίδερο: όπως ήταν
                $pp = $lostAll['_p'];
                $db->prepare('UPDATE players SET dig_cell = ?, dig_turn = ?, read_room = ?, read_page = ?, read_turn = ?, lie_cell = ?, lie_step = ?, lie_turn = ? WHERE id = ?')
                   ->execute([$pp['dig_cell'], $pp['dig_turn'], $pp['read_room'], $pp['read_page'], $pp['read_turn'], $pp['lie_cell'], $pp['lie_step'], $pp['lie_turn'], (int)$r['player_id']]);
            }
            if (!empty($lostAll['_g'])) {   // μαντήλι, κεριά του κύκλου, κυνήγι
                $sg = $lostAll['_g'];
                $gk = isk_game($game['code']);
                if (!(int)$gk['kerchief_burned'])
                    $db->prepare('UPDATE games SET kerchief_holder = ?, kerchief_cell = ?, kerchief_dropped = ? WHERE code = ?')->execute([$sg['kh'], $sg['kc'], $sg['kd'], $game['code']]);
                $cd = $db->prepare('UPDATE players SET candle_room = ?, candle_turn = ? WHERE id = ?');
                foreach ((array)$sg['candles'] as $pid => [$room, $turn]) $cd->execute([$room, $turn, (int)$pid]);
                if (!empty($sg['hunt']) && !$gk['hunt_card']) {
                    $db->prepare('UPDATE games SET hunt_card = ?, calm_until = ? WHERE code = ?')->execute([$sg['hunt'], $sg['calm'], $game['code']]);
                    if (!empty($sg['anger'])) isk_anger_add($gk, -(float)$sg['anger'], 'Αναίρεση: το πιάσιμο δεν έγινε');
                    isk_glog($game['code'], 'act', 'Το κυνήγι συνεχίζεται', 'Το πιάσιμο αναιρέθηκε.');
                }
            }
            foreach ($lostAll as $k => $n) if (isset($def[$k])) $def[$k] += (int)$n;
            if (isset($lostAll['_tools'])) {   // ό,τι είχε γυρίσει στο φορτηγό όταν έγινε πνεύμα
                $gs = $db->prepare('SELECT defense FROM games WHERE code = ?'); $gs->execute([$game['code']]);
                $g = json_decode((string)$gs->fetchColumn(), true) ?: []; $truck = isk_defense_norm($g['truck'] ?? []);
                foreach ((array)$lostAll['_ret'] as $k => $n) { $n = min((int)$n, $truck[$k] ?? 0); if ($n > 0) { $truck[$k] -= $n; $def[$k] += $n; } }
                $g['truck'] = $truck; $def['jam_empty'] = (int)($lostAll['_jam'] ?? 0);
                $db->prepare('UPDATE games SET defense = ? WHERE code = ?')->execute([json_encode($g), $game['code']]);
                $held = array_merge(...array_map('isk_tools_of', array_filter(isk_players($game['code']), fn($q) => (int)$q['id'] !== (int)$r['player_id'])));
                $tools = array_values(array_diff(array_filter(explode(',', (string)$lostAll['_tools'])), $held));
                [$nc, $nt, $nx, $nd] = $lostAll['_nb'] + ['', 0, '', 0];
                $db->prepare('UPDATE players SET tools = ?, nb_cell = ?, nb_turn = ?, nb_text = ?, nb_done = ? WHERE id = ?')
                   ->execute([implode(',', $tools), in_array('notebook', $tools, true) ? $nc : '', $nt, $nx, $nd, (int)$r['player_id']]);
            }
            $db->prepare('UPDATE players SET defense = ? WHERE id = ?')->execute([json_encode($def), (int)$r['player_id']]);
            isk_torch_sync($game['code'], (int)$r['player_id']);
        }
    }
    $db->prepare("DELETE FROM sanity_events WHERE code = ? AND at = ? AND by_name <> ''")->execute([$game['code'], $at]);
    return null;
}

/** Τα πρόσφατα γεγονότα λογικής για το ημερολόγιο, ομαδοποιημένα ανά καταγραφή. */
function isk_sanity_feed(array $game, int $limit = 30): array {
    $names = array_column(isk_players($game['code']), 'name', 'id');
    $groups = [];
    foreach (array_reverse(isk_sanity_events($game['code'])) as $e) {
        $k = $e['at'] . '|' . $e['kind'] . '|' . $e['reason'];
        $groups[$k] ??= ['at' => (float)$e['at'], 'kind' => $e['kind'], 'reason' => $e['reason'], 'delta' => (float)$e['delta'],
                         'by' => $e['by_name'], 'auto' => $e['by_name'] === '', 'scare' => str_starts_with($e['kind'], 'scare_'), 'who' => []];
        $groups[$k]['who'][] = $names[$e['player_id']] ?? '?';
        if (count($groups) > $limit) { array_pop($groups); break; }
    }
    return array_values($groups);
}

/** Τα δεδομένα λογικής που χρειάζεται η σελίδα για να «τρέχει» το ρολόι στο κινητό. */
function isk_sanity_state(array $game): array {
    $now = isk_sanity_clock($game);
    $s = isk_sanity($game, $now);
    return [
        'start' => isk_started($game), 'now' => $now,
        'elapsed' => isk_game_seconds(isk_started($game), $now, isk_pauses($game['code'])),
        'paused' => isk_paused($game) && !$game['ended_at'],
        'frozen' => (bool)$game['ended_at'] || isk_paused($game),
        'powerOff' => isk_power_off($game),
        'torch' => isk_torch_now($game['code']),
        'values' => (object)$s, 'team' => isk_team_sanity($s, $game),
        'pills' => isk_pills($game),
        'defense' => isk_defense_game($game),
    ];
}

// ---------- ο παίκτης-φάντασμα ----------

/** Τι βλέπει η οθόνη του φαντάσματος: γύρος, αν έχει ήδη τρομάξει, και η πιθανότητα κάθε τρομάγματος τώρα. */
function isk_ghost_state(array $game): array {
    $team = isk_team_sanity(isk_sanity($game), $game);
    $chances = [];
    foreach (ISK_SCARES as $id => $_) $chances[$id] = round(isk_scare_chance($id, $team), 2);
    return [
        'powerOff' => isk_power_off($game),
        'turn' => (int)$game['ghost_turn'],
        'canScare' => isk_is_ghost_turn($game) && !$game['hunt_card'] && (int)$game['ghost_scared'] < (int)$game['ghost_turn'],
        'reach' => isk_scare_reach($game, true),
        'team' => $team, 'chances' => $chances,
        'anger' => round(isk_anger($game), 2),
        'huntChance' => round(isk_hunt_chance($team, isk_anger($game)), 2),
        'canHunt' => isk_hunt_block($game) === null,
        'huntBlock' => isk_hunt_block($game),
        'hunting' => (bool)$game['hunt_card'],
    ];
}

/** Γιατί δεν γίνεται απόπειρα κυνηγιού τώρα (null = γίνεται). Μία απόπειρα σε κάθε σειρά του φαντάσματος, όχι στις σειρές ηρεμίας. */
function isk_hunt_block(array $game): ?string {
    if ($game['ended_at']) return 'Η παρτίδα έχει τελειώσει.';
    if ($game['hunt_card']) return 'Ήδη κυνηγάς.';
    $turn = (int)$game['ghost_turn'];
    if (!isk_is_ghost_turn($game)) return 'Δεν είναι η σειρά σου.';
    if ($turn <= (int)$game['calm_until']) {
        $n = (int)$game['calm_until'] + 1 - $turn;
        return 'Ηρεμία μετά το κυνήγι: ξαναδοκιμάζεις ' . ($n === 1 ? 'στην επόμενη σειρά σου.' : "σε $n σειρές.");
    }
    if ((int)$game['hunt_try'] >= $turn) return 'Δοκίμασες ήδη κυνήγι σε αυτή τη σειρά.';
    return null;
}

/** Απόπειρα κυνηγιού: η εφαρμογή ρίχνει με πιθανότητα από τη μέση λογική. Αν πετύχει, ξεκινά κυνήγι. */
function isk_hunt_try(array $game): array {
    $db = isk_db();
    $db->exec('BEGIN IMMEDIATE');
    try {
        $g = isk_game($game['code']);
        if ($why = isk_hunt_block($g)) { $db->exec('ROLLBACK'); return ['error' => $why]; }
        $chance = isk_hunt_chance(isk_team_sanity(isk_sanity($g), $g), isk_anger($g));
        $hit = random_int(1, 10000) <= (int)round($chance * 10000);
        $db->prepare('UPDATE games SET hunt_try = ghost_turn WHERE code = ?')->execute([$g['code']]);
        $db->exec('COMMIT');
    } catch (Throwable $e) { $db->exec('ROLLBACK'); throw $e; }
    $res = ['ok' => true, 'hit' => $hit, 'chance' => round($chance, 2)];
    if ($hit) $res += isk_hunt_start(isk_game($game['code']));
    return $res;
}

function isk_ghost_turn(array $game): array {
    isk_db()->prepare('UPDATE games SET ghost_turn = ghost_turn + 1 WHERE code = ?')->execute([$game['code']]);
    $game = isk_game($game['code']);
    isk_notebook_write($game);
    return $game;
}

// ---------- σημειωματάριο ----------

/** Το αληθινό όνομα του φαντάσματος σε αυτή την παρτίδα (το γράφει το Στοιχειό). Διαλέγεται την πρώτη φορά που χρειάζεται. */
function isk_true_name(array $game): string {
    if (!empty($game['true_name'])) return $game['true_name'];
    $n = ISK_TRUE_NAMES[random_int(0, count(ISK_TRUE_NAMES) - 1)];
    isk_db()->prepare('UPDATE games SET true_name = ? WHERE code = ? AND true_name IS NULL')->execute([$n, $game['code']]);
    return isk_game($game['code'])['true_name'] ?: $n;
}

function isk_scribble(): string {
    $chars = preg_split('//u', ISK_SCRIBBLE, -1, PREG_SPLIT_NO_EMPTY); $w = [];
    for ($i = random_int(2, 4); $i > 0; $i--) {
        $s = ''; for ($j = random_int(3, 6); $j > 0; $j--) $s .= $chars[random_int(0, count($chars) - 1)];
        $w[] = $s;
    }
    return implode(random_int(0, 1) ? ' ' : '… ', $w);
}

/** Στη σειρά του φαντάσματος: κάθε σημειωματάριο που περίμενε αυτή τη σειρά «περνά» από το φάντασμα, μία φορά. */
function isk_notebook_write(array $game): void {
    $db = isk_db();
    foreach (isk_players($game['code']) as $p) {
        if (($p['nb_cell'] ?? '') === '' || (int)$p['nb_done'] || (int)$p['nb_turn'] >= (int)$game['ghost_turn']) continue;
        $a = isk_area_at($p['nb_cell']);
        $text = '';
        if ($a && $a['id'] === $game['room'] && isk_has($game, 'writing'))
            $text = $game['ghost'] === 'stoicheio' ? isk_true_name($game) : isk_scribble();
        $db->prepare('UPDATE players SET nb_done = 1, nb_text = ? WHERE id = ?')->execute([$text, $p['id']]);
        if ($text !== '') isk_glog($game['code'], 'write', 'Έγραψες στο σημειωματάριο στο ' . $p['nb_cell'], '«' . $text . '»', true);
    }
}

/** Ενέργειες του σημειωματαρίου: place (το αφήνω εδώ), read (το διαβάζω), take (το μαζεύω). */
function isk_notebook(array $game, array $me, string $op, string $cell): array {
    $a = isk_area_at($cell);
    if (!$a) return ['error' => 'Δεν μπορείς να σταθείς σε αυτή τη θέση.'];
    isk_set_pos($game, $me, $cell);
    $db = isk_db(); $nb = $me['nb_cell'] ?? '';
    if ($op === 'place') {
        if ($nb !== '') return ['error' => 'Το σημειωματάριο είναι ήδη στο ' . $nb . '.'];
        $db->prepare('UPDATE players SET nb_cell = ?, nb_turn = ?, nb_done = 0, nb_text = \'\' WHERE id = ?')->execute([$cell, (int)$game['ghost_turn'], $me['id']]);
        isk_log($game['code'], 'notebook', $cell, $a['name'], 'Το άφησε εδώ', false, $me['name']);
        return ['ok' => true, 'state' => isk_notebook_state(isk_player($me['id']))];
    }
    if ($nb === '') return ['error' => 'Το σημειωματάριο είναι μαζί σου. Άφησέ το πρώτα κάπου.'];
    $na = isk_area_at($nb);
    if (!$na || $na['id'] !== $a['id']) return ['error' => 'Το σημειωματάριο είναι στο ' . $nb . ' (' . ($na['name'] ?? '') . '). Πήγαινε στο ίδιο δωμάτιο.'];
    $text = (string)$me['nb_text'];
    if ($op === 'read') {
        isk_log($game['code'], 'notebook', $nb, $na['name'], $text !== '' ? '«' . $text . '»' : 'Λευκές σελίδες', $text !== '', $me['name']);
        return ['ok' => true, 'text' => $text, 'state' => isk_notebook_state($me)];
    }
    if ($op === 'take') {
        $db->prepare('UPDATE players SET nb_cell = \'\', nb_turn = 0, nb_done = 0, nb_text = \'\' WHERE id = ?')->execute([$me['id']]);
        return ['ok' => true, 'state' => isk_notebook_state(isk_player($me['id']))];
    }
    return ['error' => 'Άγνωστη ενέργεια.'];
}

function isk_player(int $id): array {
    $st = isk_db()->prepare('SELECT * FROM players WHERE id = ?'); $st->execute([$id]);
    return $st->fetch() ?: [];
}

function isk_notebook_state(array $p): array {
    $c = $p['nb_cell'] ?? '';
    return ['cell' => $c, 'room' => $c !== '' ? (isk_area_at($c)['name'] ?? '') : ''];
}

/**
 * Το φάντασμα δοκιμάζει ένα τρόμαγμα. Ένα ανά γύρο φαντάσματος.
 * Η ζαριά γίνεται εδώ, στον server: πετυχαίνει με πιθανότητα που μεγαλώνει όσο πέφτει η μέση λογική.
 * Επιστρέφει ['ok' => true, 'hit' => bool, 'chance' => …] ή ['error' => …].
 */
function isk_ghost_scare(array $game, string $id, array $targets, bool $auto = false): array {
    if ($game['ended_at']) return ['error' => 'Η παρτίδα έχει τελειώσει.'];
    if (!isset(ISK_SCARES[$id])) return ['error' => 'Άγνωστο τρόμαγμα.'];
    $db = isk_db();
    $db->exec('BEGIN IMMEDIATE');
    try {
        $g = isk_game($game['code']);
        if ($g['hunt_card']) { $db->exec('ROLLBACK'); return ['error' => 'Στη διάρκεια του κυνηγιού δεν γίνονται τρομάγματα.']; }
        if (!$auto && !isk_is_ghost_turn($g)) { $db->exec('ROLLBACK'); return ['error' => 'Δεν είναι η σειρά σου. Τρομάζεις στη σειρά του φαντάσματος, μετά τους ερευνητές.']; }
        if (!$auto && (int)$g['ghost_scared'] >= (int)$g['ghost_turn']) { $db->exec('ROLLBACK'); return ['error' => 'Έχεις ήδη τρομάξει σε αυτόν τον γύρο.']; }
        [$label, , $loss, $scope] = ISK_SCARES[$id];
        $invP = array_filter(isk_players($g['code']), fn($p) => $p['role'] === 'investigator');
        $inv = array_map('intval', array_column($invP, 'id'));
        // Η Είσοδος είναι ασφαλής: όποιος στέκεται εκεί δεν τρομάζει.
        $safe = array_map('intval', array_column(array_filter($invP, 'isk_untouchable'), 'id'));
        $safeNames = array_column(array_filter($invP, fn($p) => in_array((int)$p['id'], $safe, true) && in_array((int)$p['id'], array_map('intval', $targets), true)), 'name');
        if ($scope !== 'all' && $safeNames) { $db->exec('ROLLBACK'); return ['error' => implode(', ', $safeNames) . ': στην Είσοδο το φάντασμα δεν φτάνει.']; }
        $targets = $scope === 'all' ? array_values(array_diff($inv, $safe)) : array_values(array_unique(array_map('intval', $targets)));
        // Ο παίκτης-φάντασμα στοχεύει όποιον ερευνητή θέλει στο ταμπλό, εκτός από όσους είναι στην Είσοδο (ελέγχεται πιο πάνω).
        if (!$auto && $scope !== 'all') {
            $far = array_diff($targets, isk_scare_reach($g, true)[$id]);
            if ($far) {
                $nm = array_column(array_filter($invP, fn($p) => in_array((int)$p['id'], $far, true)), 'name');
                $db->exec('ROLLBACK'); return ['error' => implode(', ', $nm) . ': δεν μπορείς να τον/τη στοχεύσεις.'];
            }
        }
        if ($scope === 'all' && !$targets) { $db->exec('ROLLBACK'); return ['error' => 'Όλοι οι ερευνητές είναι στην Είσοδο, όπου το φάντασμα δεν φτάνει.']; }
        if ($id === 'lights' && isk_power_off($g)) { $db->exec('ROLLBACK'); return ['error' => 'Ο γενικός είναι ήδη πεσμένος.']; }
        $bad = !$targets ? 'Διάλεξε ποιους στοχεύεις.'
             : ($scope === 'one' && count($targets) !== 1 ? 'Αυτό το τρόμαγμα πιάνει έναν μόνο ερευνητή.'
             : (array_diff($targets, $inv) ? 'Στοχεύεις μόνο ερευνητές.' : null));
        if ($bad) { $db->exec('ROLLBACK'); return ['error' => $bad]; }
        $chance = isk_scare_chance($id, isk_team_sanity(isk_sanity($g), $g));
        $hit = random_int(1, 10000) <= (int)round($chance * 10000);
        if ($hit) {
            if ($err = isk_sanity_add($g, 'scare_' . $id, $targets, '')) { $db->exec('ROLLBACK'); return ['error' => $err]; }
            if ($id === 'lights') $db->prepare('INSERT INTO outages (code, off_at) VALUES (?, ?)')->execute([$g['code'], microtime(true)]);
        }
        if (!$auto) $db->prepare('UPDATE games SET ghost_scared = ghost_turn WHERE code = ?')->execute([$g['code']]);
        $db->exec('COMMIT');
    } catch (Throwable $e) {
        $db->exec('ROLLBACK');
        throw $e;
    }
    return ['ok' => true, 'hit' => $hit, 'chance' => round($chance, 2), 'label' => $label, 'loss' => $loss];
}

// ---------- θέσεις, φάντασμα της εφαρμογής, κυνήγι ----------

function isk_set_pos(array $game, array $player, string $cell): ?string {
    if ($player['role'] !== 'investigator') return 'Μόνο οι ερευνητές έχουν θέση στο ταμπλό.';
    if (!isk_area_at($cell)) return 'Δεν μπορείς να σταθείς σε αυτή τη θέση.';
    isk_db()->prepare('UPDATE players SET cell = ? WHERE id = ?')->execute([$cell, $player['id']]);
    // Όποιος σηκωθεί από το κουτάκι όπου ξαπλώνει με το σίδερο, ξεκινά από την αρχή.
    if (($player['lie_cell'] ?? '') !== '' && $cell !== $player['lie_cell'])
        isk_db()->prepare("UPDATE players SET lie_cell = '', lie_step = 0, lie_turn = 0 WHERE id = ?")->execute([$player['id']]);
    // Όποιος βγει από το δωμάτιο του κύκλου πριν από το ξόρκι, σβήνει όλα τα κεριά.
    if (($player['candle_room'] ?? '') !== '' && (isk_area_at($cell)['id'] ?? '') !== $player['candle_room'])
        isk_circle_break($game, 'ο/η ' . $player['name'] . ' βγήκε από το δωμάτιο');
    // Όποιος βγει από το δωμάτιο όπου διαβάζει διακόπτει την ανάγνωση.
    if (($player['read_room'] ?? '') !== '' && (isk_area_at($cell)['id'] ?? '') !== $player['read_room'])
        isk_db()->prepare("UPDATE players SET read_room = '', read_page = 0, read_turn = 0 WHERE id = ?")->execute([$player['id']]);
    // Όποιος φύγει από τον τάφο διακόπτει το σκάψιμο.
    if (($player['dig_cell'] ?? '') !== '' && !isk_at_grave($cell))
        isk_db()->prepare("UPDATE players SET dig_cell = '', dig_turn = 0 WHERE id = ?")->execute([$player['id']]);
    // Μια επίσκεψη στο φορτηγό φορτίζει τις συσκευές παρεμβολών του.
    if (isk_area_at($cell)['kind'] === 'entry') {
        $d = isk_player_defense($player);
        if ($d['jam_empty'] > 0) {
            $d['jam_empty'] = 0;
            isk_db()->prepare('UPDATE players SET defense = ? WHERE id = ?')->execute([json_encode($d), $player['id']]);
        }
    }
    return null;
}

function isk_glog(string $code, string $kind, string $title, string $detail = '', bool $secret = false): void {
    isk_db()->prepare('INSERT INTO glog (code, at, kind, title, detail, secret) VALUES (?,?,?,?,?,?)')->execute([$code, microtime(true), $kind, $title, $detail, $secret ? 1 : 0]);
}

function isk_glog_feed(string $code, int $limit = 30, bool $secret = false): array {
    $st = isk_db()->prepare('SELECT at, kind, title, detail FROM glog WHERE code = ?' . ($secret ? '' : ' AND secret = 0') . ' ORDER BY id DESC LIMIT ' . $limit);
    $st->execute([$code]);
    return array_map(fn($r) => ['at' => (float)$r['at'], 'time' => date('H:i', (int)$r['at']), 'kind' => $r['kind'], 'title' => $r['title'], 'detail' => $r['detail']], $st->fetchAll());
}

/**
 * Η σειρά του φαντάσματος όταν το παίζει η εφαρμογή. Το φάντασμα «βρίσκεται» στο δωμάτιό του:
 * διαλέγει ένα τρόμαγμα που φτάνει σε κάποιον ερευνητή (από τις θέσεις που έχουν δηλώσει) και ρίχνει τη ζαριά του.
 */
/**
 * Ποιους μπορεί να τρομάξει το φάντασμα: οποιονδήποτε ερευνητή στο ταμπλό, εκτός από όσους είναι στην Είσοδο (στο φορτηγό).
 * Ο γενικός πέφτει μόνο αν είναι σηκωμένος. Το $unknownOk μένει για συμβατότητα: όλοι οι ερευνητές μετρούν, με ή χωρίς δηλωμένη θέση.
 */
function isk_scare_reach(array $game, bool $unknownOk): array {
    $ids = [];
    foreach (isk_players($game['code']) as $p) if ($p['role'] === 'investigator' && !isk_untouchable($p)) $ids[] = (int)$p['id'];
    $out = [];
    foreach (ISK_SCARES as $id => $_) $out[$id] = $ids;
    if (isk_power_off($game)) $out['lights'] = [];
    return $out;
}

/** Η σειρά του φαντάσματος της εφαρμογής (ο γύρος έχει ήδη ξεκινήσει με isk_round_begin): απόπειρα κυνηγιού, αλλιώς τρόμαγμα. */
function isk_ghost_auto(array $game): array {
    if ($game['ended_at']) return ['error' => 'Η παρτίδα έχει τελειώσει.'];
    if ((int)$game['ghost_player']) return ['error' => 'Σε αυτή την παρτίδα το φάντασμα το παίζει παίκτης.'];
    if ($game['hunt_card']) {
        $c = isk_hunt_view($game, null);
        return ['ok' => true, 'hit' => false, 'text' => 'Κυνήγι, γύρος ' . $c['round'] . ' από ' . $c['rounds'] . ': κινήστε το φάντασμα έως ' . $c['speed'] . ' κουτάκια προς τον στόχο του.'];
    }
    if (isk_hunt_block($game) === null) {
        $h = isk_hunt_try($game);
        if (!empty($h['hit'])) return ['ok' => true, 'hit' => false, 'hunt' => true, 'text' => 'Κυνήγι! Το φάντασμα επιτίθεται.'];
    }
    $inv = array_filter(isk_players($game['code']), fn($p) => $p['role'] === 'investigator');
    $pick1 = fn(array $ids) => $ids ? [$ids[array_rand($ids)]] : [];
    // Το φάντασμα της εφαρμογής διαλέγει στόχους στην τύχη: έναν για τα τρομάγματα ενός, 1–2 για τα υπόλοιπα.
    $pickSome = function (array $ids): array { shuffle($ids); return array_slice($ids, 0, random_int(1, 2)); };
    $cand = isk_scare_reach($game, false);
    foreach ($cand as $id => $ids) if ($ids && ISK_SCARES[$id][3] !== 'all') $cand[$id] = ISK_SCARES[$id][3] === 'one' ? $pick1($ids) : $pickSome($ids);
    $cand = array_filter($cand);
    if (!$cand) { isk_glog($game['code'], 'quiet', 'Ησυχία στο σπίτι', 'Το φάντασμα δεν βρήκε κανέναν να τρομάξει.'); return ['ok' => true, 'hit' => false, 'quiet' => true, 'text' => 'Ησυχία. Το φάντασμα δεν βρήκε κανέναν να τρομάξει.']; }
    $total = 0; foreach ($cand as $id => $_) $total += ISK_AUTO_SCARE_WEIGHT[$id];
    $roll = random_int(1, 1000) / 1000 * $total; $chosen = array_key_first($cand);
    foreach ($cand as $id => $_) { $roll -= ISK_AUTO_SCARE_WEIGHT[$id]; if ($roll <= 0) { $chosen = $id; break; } }
    $r = isk_ghost_scare($game, $chosen, $cand[$chosen], true);
    if (isset($r['error'])) return $r;
    $names = array_column(array_filter($inv, fn($p) => in_array((int)$p['id'], $cand[$chosen], true)), 'name');
    if (!$r['hit']) {
        isk_glog($game['code'], 'quiet', 'Κάτι κινήθηκε στο σπίτι', 'Το φάντασμα έπαιξε, αλλά κανείς δεν τρόμαξε.');
        return ['ok' => true, 'hit' => false, 'text' => 'Κάτι κινήθηκε στο σπίτι, αλλά κανείς δεν τρόμαξε.'];
    }
    return ['ok' => true, 'hit' => true, 'text' => ISK_SCARES[$chosen][0] . ': ' . implode(', ', $names) . ' −' . str_replace('.', ',', number_format($r['loss'], 2)) . ' λογική.'];
}

// ---------- σειρές ----------
// Οι ερευνητές παίζουν με τη σειρά των θέσεων τους (όσοι δεν έγιναν πνεύματα) και στο τέλος παίζει το φάντασμα.
// Κάθε κύκλος είναι ένας γύρος· ο μετρητής ghost_turn ανεβαίνει όταν ξεκινά η σειρά του φαντάσματος.

/** Οι θέσεις με τη σειρά που παίζουν: ερευνητές, μετά το φάντασμα (θέση του παίκτη-φαντάσματος, ή 0 για την εφαρμογή). */
function isk_turn_order(array $game): array {
    $inv = []; $ghost = 0;
    foreach (isk_players($game['code']) as $p) {
        if ($p['role'] === 'ghost') $ghost = (int)$p['seat'];
        elseif (!(int)($p['spirit'] ?? 0)) $inv[] = (int)$p['seat'];
    }
    sort($inv);
    return array_merge($inv, [$ghost]);
}

/** Ποιος παίζει τώρα. Παλιές παρτίδες χωρίς σειρά ξεκινούν από τον πρώτο ερευνητή. */
function isk_turn_seat(array $game): int {
    $seat = (int)($game['turn_seat'] ?? -1);
    if ($seat < 0) {
        $seat = isk_turn_order($game)[0];
        isk_db()->prepare('UPDATE games SET turn_seat = ?, acted = \'\' WHERE code = ?')->execute([$seat, $game['code']]);
    }
    return $seat;
}

function isk_ghost_seat(array $game): int {
    foreach (isk_players($game['code']) as $p) if ($p['role'] === 'ghost') return (int)$p['seat'];
    return 0;
}

function isk_is_ghost_turn(array $game): bool { return isk_turn_seat($game) === isk_ghost_seat($game); }

/** Η σειρά για τις οθόνες: ποιος παίζει, αν έκανε την ενέργειά του, ποιος ακολουθεί. */
function isk_turn_view(array $game, ?array $me = null): array {
    $seat = isk_turn_seat($game); $by = [];
    foreach (isk_players($game['code']) as $p) $by[(int)$p['seat']] = $p;
    $order = isk_turn_order($game);
    $i = array_search($seat, $order, true); $next = $order[$i === false ? 0 : ($i + 1) % count($order)];
    $nm = fn(int $s) => $s === 0 ? 'Το φάντασμα' : ($by[$s]['role'] === 'ghost' ? 'Το φάντασμα (' . $by[$s]['name'] . ')' : $by[$s]['name']);
    $ghostTurn = $seat === isk_ghost_seat($game);
    $panic = false;
    if ($me && $me['role'] === 'investigator') $panic = (isk_sanity($game)[(int)$me['id']] ?? 10) <= 0;
    return ['seat' => $seat, 'name' => $nm($seat), 'ghost' => $ghostTurn, 'acted' => $game['acted'] ?? '', 'round' => (int)$game['ghost_turn'] + ($ghostTurn ? 0 : 1),
            'next' => $nm($next), 'mine' => $me && (int)$me['seat'] === $seat, 'panic' => $panic,
            'spirit' => $me ? (bool)(int)($me['spirit'] ?? 0) : false, 'ghostMsg' => $game['ghost_msg'] ?? ''];
}

/**
 * Έλεγχος πριν από μια ενέργεια του ερευνητή: πρέπει να είναι η σειρά του, να μην έχει κάνει ήδη ενέργεια, να μην είναι σε πανικό
 * ή πνεύμα. Η άμυνα στο κυνήγι επιτρέπεται και εκτός σειράς, ως αντίδραση τη στιγμή που τον πιάνει το φάντασμα (χωρίς να μετρά).
 * Επιστρέφει ['error' => …] ή ['mark' => true|false].
 */
function isk_action_gate(array $game, ?array $me, string $action): array {
    if (!$me) return ['error' => 'Διάλεξε πρώτα ποιος παίκτης είσαι.'];
    if ($game['ended_at']) return ['error' => 'Η παρτίδα έχει τελειώσει.'];
    if ($me['role'] !== 'investigator') return ['error' => 'Αυτό το κάνουν οι ερευνητές.'];
    if ((int)($me['spirit'] ?? 0)) return ['error' => 'Είσαι πνεύμα: δεν κάνεις πια ενέργειες. Μία φορά σε κάθε γύρο δείχνεις ένα δωμάτιο στους συμπαίκτες σου.'];
    $mine = isk_turn_seat($game) === (int)$me['seat'];
    $acted = (string)($game['acted'] ?? '');
    if ($action === 'defend' && $game['hunt_card'] && (!$mine || $acted !== '')) return ['mark' => false];   // αντίδραση
    if (!$mine) return ['error' => 'Δεν είναι η σειρά σου. Παίζει: ' . isk_turn_view($game)['name'] . '.'];
    if ((isk_sanity($game)[(int)$me['id']] ?? 10) <= 0) return ['error' => 'Είσαι σε πανικό: κινείσαι έως 2 κουτάκια και δεν κάνεις καμία ενέργεια. Μόνο ένα ηρεμιστικό, αν έχεις.'];
    if ($acted !== '' && !($action === 'equip' && $acted === 'equip')) return ['error' => 'Έκανες ήδη την ενέργειά σου σε αυτή τη σειρά. Πάτα «Επόμενος».'];
    return ['mark' => true];
}

function isk_action_mark(array $game, string $action): void {
    isk_db()->prepare('UPDATE games SET acted = ? WHERE code = ?')->execute([$action, $game['code']]);
}

/** Ξεκινά η σειρά του φαντάσματος: νέος γύρος. Γράφει τα σημειωματάρια και προχωρά (ή τελειώνει) το κυνήγι. */
function isk_round_begin(array $game): array {
    isk_db()->prepare('UPDATE games SET ghost_turn = ghost_turn + 1 WHERE code = ?')->execute([$game['code']]);
    $game = isk_game($game['code']);
    isk_notebook_write($game);
    if ($game['hunt_card']) {
        $c = json_decode($game['hunt_card'], true);
        if ((int)$game['ghost_turn'] - (int)($c['turn'] ?? $game['ghost_turn']) >= (int)$c['rounds']) {
            isk_hunt_end($game, null, true, 'Τελείωσαν οι ' . (int)$c['rounds'] . ' γύροι του κυνηγιού.');
            $game = isk_game($game['code']);
        }
    }
    return $game;
}

/**
 * «Επόμενος»: τελειώνει η σειρά αυτού που παίζει και περνά στον επόμενο. Όταν έρχεται η σειρά του φαντάσματος ξεκινά νέος γύρος·
 * αν το φάντασμα το παίζει η εφαρμογή, παίζει αμέσως μόνο του και η σειρά γυρνά στον πρώτο ερευνητή.
 * $force: από την οθόνη τραπεζιού, για να προχωρήσει το παιχνίδι αν κάποιος λείπει.
 */
function isk_next_turn(array $game, ?array $me, bool $force = false): array {
    if ($game['ended_at']) return ['error' => 'Η παρτίδα έχει τελειώσει.'];
    $seat = isk_turn_seat($game);
    if (!$force && (!$me || (int)$me['seat'] !== $seat)) return ['error' => 'Δεν είναι η σειρά σου.'];
    $order = isk_turn_order($game);
    $i = array_search($seat, $order, true);
    if ($i === false) {   // π.χ. έγινε πνεύμα στη σειρά του: ο επόμενος με μεγαλύτερη θέση
        $after = array_values(array_filter($order, fn($s) => $s > $seat && $s !== $order[count($order) - 1]));
        $next = $after[0] ?? end($order);
    } else $next = $order[($i + 1) % count($order)];
    $db = isk_db();
    $db->prepare("UPDATE games SET turn_seat = ?, acted = '' WHERE code = ?")->execute([$next, $game['code']]);
    $game = isk_game($game['code']);
    $res = ['ok' => true];
    if ($next === end($order)) {   // η σειρά του φαντάσματος: νέος γύρος
        $game = isk_round_begin($game);
        if (!(int)$game['ghost_player'] && !$game['ended_at']) {
            $r = isk_ghost_auto($game);
            $msg = $r['text'] ?? ($r['error'] ?? '');
            $game = isk_game($game['code']);
            $first = isk_turn_order($game)[0];
            $db->prepare("UPDATE games SET turn_seat = ?, acted = '', ghost_msg = ? WHERE code = ?")->execute([$first, $msg, $game['code']]);
            $res['ghost'] = $r;
        }
    }
    return $res;
}

/** Η κάρτα του κυνηγιού: πού εμφανίζεται το φάντασμα, πόσο κινείται, πόσους γύρους, τι κάνει διαφορετικά. */
function isk_hunt_start(array $game): array {
    if ($game['ended_at']) return ['error' => 'Η παρτίδα έχει τελειώσει.'];
    if ($game['hunt_card']) return ['ok' => true, 'card' => json_decode($game['hunt_card'], true)];
    $speed = ISK_HUNT_SPEED[$game['ghost']] ?? ISK_HUNT_BASE_SPEED;
    $rounds = ISK_HUNT_ROUNDS;
    $prev = (int)$game['hunts'];
    $m = isk_map(); $cells = array_keys(array_filter($m['cells'], fn($a) => $a === $game['room']));
    $cells = array_values(array_diff($cells, $m['blocked']));
    // Το φάντασμα δεν έχει πιόνι στο ταμπλό εκτός κυνηγιού: εμφανίζεται σε τυχαίο κουτάκι του δωματίου του.
    $start = $cells ? $cells[array_rand($cells)] : '';
    // Ο στόχος: ο παίκτης-φάντασμα κυνηγά όποιον θέλει. Το φάντασμα της εφαρμογής διαλέγει στην τύχη έναν ερευνητή εκτός Εισόδου.
    if ((int)$game['ghost_player']) $target = ISK_HUNT_TARGET_PLAYER;
    else {
        $pool = array_values(array_filter(isk_players($game['code']), fn($p) => $p['role'] === 'investigator' && !isk_untouchable($p)));
        $target = $pool
            ? 'Κυνηγά τον/την ' . $pool[array_rand($pool)]['name'] . '. Αν φτάσει στην Είσοδο, στρέφεται στον πιο κοντινό ερευνητή που δεν είναι εκεί.'
            : 'Όλοι είναι στην Είσοδο. Το φάντασμα κυνηγά όποιον βγει πρώτος.';
    }
    $card = ['n' => $prev + 1, 'start' => $start, 'area' => $m['areas'][$game['room']]['name'] ?? '', 'speed' => $speed, 'rounds' => $rounds,
             'walls' => in_array($game['ghost'], ISK_WALLWALK, true), 'target' => $target, 'at' => microtime(true), 'turn' => (int)$game['ghost_turn']];
    isk_db()->prepare('UPDATE games SET hunts = hunts + 1, hunt_card = ? WHERE code = ?')->execute([json_encode($card, JSON_UNESCAPED_UNICODE), $game['code']]);
    isk_glog($game['code'], 'hunt', $start ? 'Κυνήγι · το φάντασμα εμφανίζεται στο ' . $start : 'Κυνήγι · το φάντασμα επιτίθεται',
             $start ? $card['area'] : 'Το φάντασμα κυνηγά.');
    return ['ok' => true, 'card' => $card];
}

/** Η κάρτα κυνηγιού όπως τη βλέπει αυτό το κινητό: με παίκτη-φάντασμα οι ερευνητές δεν βλέπουν τη συμπεριφορά του. */
function isk_hunt_view(array $game, ?array $me): ?array {
    if (!$game['hunt_card']) return null;
    $c = json_decode($game['hunt_card'], true);
    $c['round'] = min($c['rounds'], max(1, (int)$game['ghost_turn'] - (int)($c['turn'] ?? $game['ghost_turn']) + 1));
    if ((int)$game['ghost_player'] && (!$me || $me['role'] !== 'ghost')) $c = ['n' => $c['n'], 'rounds' => $c['rounds'], 'round' => $c['round'], 'limited' => true];
    return $c;
}

// ---------- ο θυμός του φαντάσματος ----------

/** Ο θυμός τώρα: ό,τι είχε αποθηκευτεί + ό,τι πρόσθεσε ο χρόνος από τότε. Με $save τον αποθηκεύει. */
function isk_anger(array $game, bool $save = false): float {
    $t = isk_game_seconds(isk_started($game), isk_sanity_clock($game), isk_pauses($game['code']));
    $dt = max(0.0, $t - (float)$game['anger_at']);
    $rate = ISK_ANGER_RATE;
    $a = min(10.0, (float)$game['anger'] + $rate * $dt / 60);
    if ($save) isk_db()->prepare('UPDATE games SET anger = ?, anger_at = ? WHERE code = ?')->execute([$a, $t, $game['code']]);
    return $a;
}

/** Αλλάζει τον θυμό και γράφει στο μυστικό ημερολόγιο του φαντάσματος γιατί. */
function isk_anger_add(array $game, float $delta, string $why): float {
    $a = isk_anger($game, true);
    $n = max(0.0, min(10.0, $a + $delta));
    isk_db()->prepare('UPDATE games SET anger = ? WHERE code = ?')->execute([$n, $game['code']]);
    isk_glog($game['code'], 'anger', $why, ($delta >= 0 ? 'Θυμός +' : 'Θυμός −') . str_replace('.', ',', (string)round(abs($delta), 2)), true);
    return $n;
}

/** Οι ερευνητές δοκίμασαν μέθοδο εξόντωσης ή χρησιμοποίησαν αντικείμενο. Θυμώνει ανάλογα με τον τύπο του. */
function isk_provoke(array $game, array $me, string $id, string $cell = '', bool $viaBurn = false): ?string {
    if (!isset(ISK_PROVOKE[$id])) return 'Άγνωστη ενέργεια.';
    if ($me['role'] !== 'investigator') return 'Αυτό το καταγράφουν οι ερευνητές.';
    [$label, $kind] = ISK_PROVOKE[$id];
    [$weak] = ISK_GHOST_INFO[$game['ghost']];
    $wrong = $kind === 'method' && $label !== $weak;
    // Λείψανα: δεν δηλώνονται με κουμπί· γίνονται με το φτυάρι και τα σπίρτα (isk_burn).
    if ($id === 'exorcism' && !$viaBurn) return 'Ο εξορκισμός διαβάζεται από «Ο εξοπλισμός σου», με το βιβλίο: μία σελίδα σε κάθε γύρο, 3 γύρους στη σειρά.';
    if ($id === 'bound' && !$viaBurn) return 'Το μαντήλι καταστρέφεται με κάψιμο, από «Ο εξοπλισμός σου»: βρείτε το σε μια κρυψώνα και κάψτε το με σπίρτα.';
    if (in_array($id, ['name', 'iron', 'circle'], true) && !$viaBurn) return 'Αυτή η μέθοδος γίνεται από «Ο εξοπλισμός σου».';
    if ($id === 'insult' && !$viaBurn) return 'Οι βρισιές λέγονται στο κινητό, με «Βρίσε το» στο «Ο εξοπλισμός σου».';
    if ($id === 'salt' && !$viaBurn) return 'Η παγίδα αλατιού στήνεται με «Στήσε» (Παγίδα αλατιού), στο «Ο εξοπλισμός σου», μέσα στο δωμάτιο.';
    if ($id === 'holy' && !$viaBurn) return 'Ο αγιασμός ως μέθοδος γίνεται με «Ράντισε», στο «Ο εξοπλισμός σου»: ' . ISK_SPRINKLE_NEED . ' ραντίσματα στο δωμάτιο του φαντάσματος.';
    if ($id === 'bones' && !$viaBurn) return 'Τα λείψανα καίγονται από «Ο εξοπλισμός σου»: σκάψτε τον τάφο με το φτυάρι και κάψτε τα με τα σπίρτα.';
    // Ανεκπλήρωτη υπόθεση: το χαμένο παιχνίδι αφήνεται εκεί όπου στέκεται αυτός που το δηλώνει.
    // Πιάνει μόνο στη Γελλώ και μόνο αν εκεί είναι το δωμάτιο του φαντάσματος.
    if ($id === 'quest') {
        if (($game['toy_room'] ?? '') === '') return 'Το χαμένο παιχνίδι δεν έχει μπει ακόμα στο ταμπλό.';
        $a = $cell !== '' ? isk_area_at($cell) : null;
        if (!$a) return 'Πες πρώτα πού στέκεσαι: εκεί αφήνεις το παιχνίδι.';
        if ($a['kind'] !== 'room') return 'Το παιχνίδι αφήνεται μέσα σε δωμάτιο του σπιτιού.';
        if (!$wrong && $a['id'] !== $game['room']) $wrong = true;
        $label .= ' (' . $a['name'] . ')';
    }
    // Η σωστή μέθοδος εξολοθρεύει το φάντασμα: η παρτίδα τελειώνει με νίκη των ερευνητών.
    if ($kind === 'method' && !$wrong) {
        isk_glog($game['code'], 'act', 'Η μέθοδος πέτυχε: ' . $label, $me['name'] . ' · το φάντασμα εξολοθρεύτηκε');
        isk_end_game($game, 'method', $label, $me['name']);
        return null;
    }
    $d = $wrong ? ISK_ANGER_WRONG : ($kind === 'item' ? ISK_ANGER_ITEM : 0.0);
    $why = ($kind === 'method' ? 'Μέθοδος: ' : 'Αντικείμενο: ') . $label
         . ($wrong ? ' · λάθος μέθοδος' : ($kind === 'method' ? ' · η αδυναμία σου!' : ''));
    isk_anger_add($game, $d, $why);
    isk_glog($game['code'], 'act', ($kind === 'method' ? 'Η ομάδα δοκίμασε: ' : 'Η ομάδα χρησιμοποίησε: ') . $label, $me['name']);
    return null;
}

// ---------- κύκλος εξορκισμού, σίδερο, αληθινό όνομα ----------

/** Ο κύκλος σπάει (κάποιος βγήκε ή πιάστηκε πριν από το ξόρκι): όλα τα αναμμένα κεριά σβήνουν, και όσα άναψαν έχουν χαθεί. */
function isk_circle_break(array $game, string $why): void {
    $st = isk_db()->prepare("SELECT COUNT(*) FROM players WHERE code = ? AND candle_room <> ''"); $st->execute([$game['code']]);
    if (!(int)$st->fetchColumn()) return;
    isk_db()->prepare("UPDATE players SET candle_room = '', candle_turn = 0 WHERE code = ?")->execute([$game['code']]);
    isk_glog($game['code'], 'act', 'Τα κεριά έσβησαν', 'Ο κύκλος έσπασε: ' . $why . '. Ξεκινάτε από την αρχή, με καινούρια κεριά.');
}

/** Ο κύκλος για τη σελίδα: ποιοι έχουν ανάψει κερί και πού. */
function isk_circle_view(array $game, ?array $me = null): array {
    $lit = []; $alive = [];
    foreach (isk_players($game['code']) as $p) {
        if ($p['role'] !== 'investigator' || (int)$p['spirit']) continue;
        $alive[] = $p['name'];
        if ($p['candle_room'] !== '') $lit[] = ['name' => $p['name'], 'room' => $p['candle_room'], 'turn' => (int)$p['candle_turn']];
    }
    return ['lit' => $lit, 'alive' => $alive, 'mine' => ($me && ($me['candle_room'] ?? '') !== '') ? $me['candle_room'] : null, 'turn' => (int)$game['ghost_turn']];
}

/**
 * «Πείτε το ξόρκι»: όλοι οι ζωντανοί ερευνητές μέσα στο ίδιο δωμάτιο, ο καθένας με κερί αναμμένο εκεί σε προηγούμενο γύρο.
 * Η μέθοδος «Κύκλος εξορκισμού»: εξολοθρεύει μόνο τη Λάμια, στο δωμάτιό της. Τα κεριά σβήνουν σε κάθε περίπτωση.
 */
function isk_spell(array $game, array $me, string $cell): array {
    $a = $cell !== '' ? isk_area_at($cell) : null;
    if (!$a || $a['kind'] !== 'room') return ['error' => 'Το ξόρκι λέγεται μέσα σε δωμάτιο του σπιτιού, εκεί όπου καίνε τα κεριά.'];
    isk_set_pos($game, $me, $cell);
    $missing = []; $early = [];
    foreach (isk_players($game['code']) as $p) {
        if ($p['role'] !== 'investigator' || (int)$p['spirit']) continue;
        $in = ($p['cell'] !== '' && (isk_area_at($p['cell'])['id'] ?? '') === $a['id']);
        if (!$in || $p['candle_room'] !== $a['id']) $missing[] = $p['name'];
        elseif ((int)$p['candle_turn'] >= (int)$game['ghost_turn']) $early[] = $p['name'];
    }
    if ($missing) return ['error' => 'Ο κύκλος δεν έχει κλείσει: λείπει κερί ή θέση στο ' . $a['name'] . ' για: ' . implode(', ', $missing) . '.'];
    if ($early) return ['error' => 'Το ξόρκι λέγεται στον επόμενο γύρο από το τελευταίο κερί (' . implode(', ', $early) . ').'];
    isk_db()->prepare("UPDATE players SET candle_room = '', candle_turn = 0 WHERE code = ?")->execute([$game['code']]);
    isk_glog($game['code'], 'act', 'Η ομάδα είπε το ξόρκι', $a['name'] . ' · τα κεριά έσβησαν');
    return isk_method_done($game, $me, 'circle', $a, 'lamia', $cell);
}

/** Κοινό τέλος μιας μεθόδου που ολοκληρώθηκε σε δωμάτιο: σωστό φάντασμα και δωμάτιο → νίκη· αλλιώς λάθος μέθοδος (+3). */
function isk_method_done(array $game, array $me, string $id, array $area, string $ghost, string $cell): array {
    $g = isk_game($game['code']);
    $label = ISK_PROVOKE[$id][0];
    if ($g['ghost'] === $ghost && $area['id'] !== $g['room']) {
        isk_anger_add($g, ISK_ANGER_WRONG, 'Μέθοδος: ' . $label . ' (' . $area['name'] . ') · λάθος δωμάτιο');
        isk_glog($game['code'], 'act', 'Η ομάδα δοκίμασε: ' . $label . ' (' . $area['name'] . ')', $me['name']);
    } elseif ($err = isk_provoke($g, $me, $id, $cell, true)) return ['error' => $err];
    return ['ok' => true, 'done' => true, 'room' => $area['name'], 'ended' => (bool)isk_game($game['code'])['ended_at']];
}

/**
 * Σίδερο στο προσκέφαλο (Μόρα): ξαπλώνεις με το σιδερένιο μαχαίρι σε ένα κουτάκι δωματίου, 2 διαδοχικούς γύρους, χωρίς να κινηθείς.
 * Κάθε γύρος −1 λογική. Αν διακοπεί (σηκώθηκε, πιάστηκε, έχασε γύρο), ξεκινά από την αρχή. Στον δεύτερο: η μέθοδος.
 */
function isk_lie(array $game, array $me, string $cell): array {
    if ((isk_player_defense($me)['knife'] ?? 0) < 1) return ['error' => "Δεν κουβαλάς σιδερένιο μαχαίρι. Πάρ' το από το φορτηγό, στην Είσοδο."];
    $a = $cell !== '' ? isk_area_at($cell) : null;
    if (!$a || $a['kind'] !== 'room') return ['error' => 'Ξαπλώνεις μέσα σε δωμάτιο του σπιτιού.'];
    isk_set_pos($game, $me, $cell);
    $me = array_values(array_filter(isk_players($game['code']), fn($p) => (int)$p['id'] === (int)$me['id']))[0];
    $turn = (int)$game['ghost_turn'];
    $going = $me['lie_cell'] === $cell && (int)$me['lie_step'] > 0 && $turn === (int)$me['lie_turn'] + 1;
    $step = $going ? (int)$me['lie_step'] + 1 : 1;
    isk_sanity_add($game, 'iron', [(int)$me['id']], '', 'Γύρος ξαπλωμένος με το σίδερο');
    if ($step < 2) {
        isk_db()->prepare('UPDATE players SET lie_cell = ?, lie_step = 1, lie_turn = ? WHERE id = ?')->execute([$cell, $turn, $me['id']]);
        isk_glog($game['code'], 'act', 'Ο/Η ' . $me['name'] . ' ξάπλωσε με το σίδερο στο προσκέφαλο', $a['name'] . ' · ' . $cell . ' · γύρος 1 από 2');
        return ['ok' => true, 'step' => 1, 'room' => $a['name']];
    }
    isk_db()->prepare("UPDATE players SET lie_cell = '', lie_step = 0, lie_turn = 0 WHERE id = ?")->execute([$me['id']]);
    isk_glog($game['code'], 'act', 'Ο/Η ' . $me['name'] . ' άντεξε 2 γύρους με το σίδερο', $a['name'] . ' · ' . $cell);
    return ['step' => 2] + isk_method_done($game, $me, 'iron', $a, 'mora', $cell);
}

function isk_lie_view(array $game, ?array $me): ?array {
    if (!$me || ($me['lie_cell'] ?? '') === '') return null;
    $turn = (int)$game['ghost_turn'];
    if ($turn > (int)$me['lie_turn'] + 1) return null;   // έχασε γύρο: ξεκινά από την αρχή
    return ['cell' => $me['lie_cell'], 'step' => (int)$me['lie_step'], 'ready' => $turn === (int)$me['lie_turn'] + 1];
}

/** Αληθινό όνομα (Στοιχειό): ο ερευνητής το λέει (και το γράφει) μέσα σε δωμάτιο. Σωστό όνομα και δωμάτιο → νίκη· αλλιώς +3. */
function isk_say_name(array $game, array $me, string $cell, string $name): array {
    $name = trim(mb_substr($name, 0, 40));
    if ($name === '') return ['error' => 'Γράψε το όνομα που λες.'];
    $a = $cell !== '' ? isk_area_at($cell) : null;
    if (!$a || $a['kind'] !== 'room') return ['error' => 'Το όνομα το λες μέσα σε δωμάτιο του σπιτιού.'];
    isk_set_pos($game, $me, $cell);
    $g = isk_game($game['code']);
    $right = $g['ghost'] === 'stoicheio' && isk_insult_norm($name) === isk_insult_norm(isk_true_name($g));
    isk_glog($game['code'], 'act', 'Ο/Η ' . $me['name'] . ' είπε ένα όνομα', $a['name'] . ' · «' . $name . '»');
    if (!$right) {
        isk_anger_add($g, ISK_ANGER_WRONG, 'Μέθοδος: Αληθινό όνομα «' . $name . '» (' . $a['name'] . ') · λάθος');
        isk_glog($game['code'], 'act', 'Η ομάδα δοκίμασε: Αληθινό όνομα (' . $a['name'] . ')', $me['name']);
        return ['ok' => true, 'done' => true, 'room' => $a['name'], 'ended' => false];
    }
    return isk_method_done($game, $me, 'name', $a, 'stoicheio', $cell);
}

// ---------- ανάγνωση εξορκισμού (Δαιμόνιο) ----------

/** Η ανάγνωση του ερευνητή: σελίδα που ακολουθεί και αν μπορεί να διαβάσει τώρα. Αν έχασε γύρο, η ανάγνωση έχει χαθεί. */
function isk_read_view(array $game, ?array $me = null): array {
    $g = isk_game($game['code']); $out = ['pages' => ISK_EXORCISM, 'room' => null, 'page' => 0, 'canNow' => true];
    if (!$me) return $out;
    $st = isk_db()->prepare('SELECT read_room, read_page, read_turn FROM players WHERE id = ?'); $st->execute([$me['id']]); $r = $st->fetch();
    $turn = (int)$g['ghost_turn'];
    if ($r && $r['read_room'] !== '' && $turn <= (int)$r['read_turn'] + 1) {
        $out['room'] = $r['read_room']; $out['page'] = (int)$r['read_page']; $out['canNow'] = $turn === (int)$r['read_turn'] + 1;
    }
    return $out;
}

/**
 * Μία σελίδα του εξορκισμού, ως η ενέργεια του γύρου. Τρεις σελίδες σε 3 διαδοχικούς γύρους, στο ίδιο δωμάτιο, με το βιβλίο.
 * Αν διακοπεί (βγήκε από το δωμάτιο, πιάστηκε, έχασε γύρο), ξεκινά από την πρώτη σελίδα. Στην τρίτη: η μέθοδος «Ανάγνωση εξορκισμού»,
 * που εξολοθρεύει μόνο το Δαιμόνιο, στο δωμάτιό του.
 */
function isk_read(array $game, array $me, string $cell): array {
    if ($game['ended_at']) return ['error' => 'Η παρτίδα έχει τελειώσει.'];
    if ($me['role'] !== 'investigator') return ['error' => 'Τον εξορκισμό τον διαβάζουν οι ερευνητές.'];
    if ((isk_player_defense($me)['book'] ?? 0) < 1) return ['error' => 'Δεν κουβαλάς βιβλίο εξορκισμού. Πάρ\' το από το φορτηγό, στην Είσοδο.'];
    $a = $cell !== '' ? isk_area_at($cell) : null;
    if (!$a) return ['error' => 'Διάλεξε πρώτα πού στέκεσαι.'];
    if ($a['kind'] !== 'room') return ['error' => 'Ο εξορκισμός διαβάζεται μέσα σε δωμάτιο του σπιτιού.'];
    isk_set_pos($game, $me, $cell);
    $me = isk_players($game['code']) ? (array_values(array_filter(isk_players($game['code']), fn($p) => (int)$p['id'] === (int)$me['id']))[0] ?? $me) : $me;
    $turn = (int)$game['ghost_turn']; $db = isk_db();
    $going = $me['read_room'] === $a['id'] && (int)$me['read_page'] > 0;
    if ($going && $turn === (int)$me['read_turn']) return ['error' => 'Διάβασες ήδη σελίδα σε αυτόν τον γύρο. Συνεχίζεις στον επόμενο, μετά τη σειρά του φαντάσματος.'];
    $page = ($going && $turn === (int)$me['read_turn'] + 1) ? (int)$me['read_page'] + 1 : 1;
    $restart = $going && $page === 1;
    $n = count(ISK_EXORCISM);
    if ($page < $n) {
        $db->prepare('UPDATE players SET read_room = ?, read_page = ?, read_turn = ? WHERE id = ?')->execute([$a['id'], $page, $turn, $me['id']]);
        isk_glog($game['code'], 'act', 'Ο/Η ' . $me['name'] . ' διαβάζει τον εξορκισμό', $a['name'] . ' · σελίδα ' . $page . ' από ' . $n . ($restart ? ' (από την αρχή)' : ''));
        return ['ok' => true, 'page' => $page, 'restart' => $restart, 'room' => $a['name']];
    }
    $db->prepare("UPDATE players SET read_room = '', read_page = 0, read_turn = 0 WHERE id = ?")->execute([$me['id']]);
    isk_glog($game['code'], 'act', 'Ο/Η ' . $me['name'] . ' τελείωσε τον εξορκισμό', $a['name'] . ' · σελίδα ' . $n . ' από ' . $n);
    $g = isk_game($game['code']);
    if ($g['ghost'] === 'daimonio' && $a['id'] !== $g['room']) {
        isk_anger_add($g, ISK_ANGER_WRONG, 'Μέθοδος: Ανάγνωση εξορκισμού (' . $a['name'] . ') · λάθος δωμάτιο');
        isk_glog($game['code'], 'act', 'Η ομάδα δοκίμασε: Ανάγνωση εξορκισμού (' . $a['name'] . ')', $me['name']);
    } elseif ($err = isk_provoke($g, $me, 'exorcism', $cell, true)) return ['error' => $err];
    return ['ok' => true, 'page' => $n, 'done' => true, 'room' => $a['name'], 'ended' => (bool)isk_game($game['code'])['ended_at']];
}

// ---------- το μαντήλι (Νεράιδα) ----------

/** Πού κρύβεται το μαντήλι στην αρχή: σε κρυψώνα· με τη Νεράιδα, στο δωμάτιό της ή σε γειτονικό (αν υπάρχει εκεί κρυψώνα). */
function isk_kerchief_spot(array $game): string {
    $m = isk_map(); $hides = array_values(array_diff($m['hides'] ?? [], $m['blocked']));
    if (!$hides) return '';
    if ($game['ghost'] === 'neraida') {
        $near = array_merge([$game['room']], $m['adj'][$game['room']] ?? []);
        $close = array_values(array_filter($hides, fn($c) => in_array($m['cells'][$c] ?? '', $near, true)));
        if ($close) $hides = $close;
    }
    return $hides[random_int(0, count($hides) - 1)];
}

/** Ό,τι βλέπουν οι ερευνητές: πού είναι οι κρυψώνες, αν το μαντήλι έπεσε κάπου, ποιος το κρατά (όχι πού είναι κρυμμένο). */
function isk_kerchief_view(array $game, ?array $me = null): array {
    $g = isk_game($game['code']); $holder = (int)$g['kerchief_holder']; $name = null; $can = true;
    foreach (isk_players($g['code']) as $p) if ((int)$p['id'] === $holder) $name = $p['name'];
    if ($me) { $st = isk_db()->prepare('SELECT search_turn FROM players WHERE id = ?'); $st->execute([$me['id']]); $can = (int)$g['ghost_turn'] > (int)$st->fetchColumn(); }
    return ['hides' => isk_map()['hides'] ?? [], 'dropped' => (int)$g['kerchief_dropped'] && !$holder ? $g['kerchief_cell'] : null,
            'holder' => $name, 'mine' => $me && $holder === (int)$me['id'], 'burned' => (bool)(int)$g['kerchief_burned'], 'canSearch' => $can];
}

/** Θέσεις εξοπλισμού που πιάνει το μαντήλι για αυτόν τον παίκτη (0 ή 1). */
function isk_kerchief_slots(array $game, array $player): int {
    $st = isk_db()->prepare('SELECT kerchief_holder FROM games WHERE code = ?'); $st->execute([$game['code']]);
    return (int)$st->fetchColumn() === (int)$player['id'] ? 1 : 0;
}

/** Ψάξιμο σε κρυψώνα (ή εκεί όπου έπεσε το μαντήλι). Ενέργεια του γύρου: ένα ψάξιμο ανά γύρο. */
function isk_search(array $game, array $me, string $cell): array {
    if ($game['ended_at']) return ['error' => 'Η παρτίδα έχει τελειώσει.'];
    if ($me['role'] !== 'investigator') return ['error' => 'Ψάχνουν οι ερευνητές.'];
    if (!isk_area_at($cell)) return ['error' => 'Διάλεξε πρώτα πού στέκεσαι.'];
    $g = isk_game($game['code']);
    $dropAt = (int)$g['kerchief_dropped'] && !(int)$g['kerchief_holder'] ? $g['kerchief_cell'] : '';
    if (!in_array($cell, isk_map()['hides'] ?? [], true) && $cell !== $dropAt) return ['error' => 'Ψάχνεις στεκόμενος πάνω σε κρυψώνα' . ($dropAt ? ' ή εκεί όπου έπεσε το μαντήλι (' . $dropAt . ')' : '') . '.'];
    $db = isk_db();
    $st = $db->prepare('SELECT search_turn FROM players WHERE id = ?'); $st->execute([$me['id']]);
    if ((int)$g['ghost_turn'] <= (int)$st->fetchColumn()) return ['error' => 'Έψαξες ήδη σε αυτόν τον γύρο. Ξαναψάχνεις στον επόμενο, μετά τη σειρά του φαντάσματος.'];
    isk_set_pos($g, $me, $cell);
    $db->prepare('UPDATE players SET search_turn = ? WHERE id = ?')->execute([(int)$g['ghost_turn'], $me['id']]);
    $here = !(int)$g['kerchief_burned'] && !(int)$g['kerchief_holder'] && $g['kerchief_cell'] === $cell;
    $a = isk_area_at($cell);
    if (!$here) {
        isk_glog($game['code'], 'act', 'Ο/Η ' . $me['name'] . ' έψαξε', $a['name'] . ' · ' . $cell . ' · τίποτα');
        return ['ok' => true, 'found' => false];
    }
    // Βρέθηκε: θέλει ελεύθερη θέση εξοπλισμού.
    $used = count(isk_tools_of($me)) + array_sum(array_intersect_key(isk_player_defense($me), isk_stock_items()));
    if ($used >= isk_slots($g)) {
        isk_glog($game['code'], 'act', 'Ο/Η ' . $me['name'] . ' βρήκε ένα μαντήλι', $a['name'] . ' · ' . $cell . ' · δεν είχε θέση να το πάρει');
        return ['ok' => true, 'found' => true, 'taken' => false];
    }
    $db->prepare('UPDATE games SET kerchief_holder = ?, kerchief_dropped = 0 WHERE code = ?')->execute([$me['id'], $game['code']]);
    isk_glog($game['code'], 'act', 'Ο/Η ' . $me['name'] . ' βρήκε ένα μαντήλι', $a['name'] . ' · ' . $cell);
    return ['ok' => true, 'found' => true, 'taken' => true];
}

/** Αφήνει το μαντήλι εκεί όπου στέκεται (για να ελευθερώσει θέση). Δεν είναι ενέργεια. */
function isk_kerchief_drop(array $game, array $me, string $cell): array {
    if (!isk_kerchief_slots($game, $me)) return ['error' => 'Δεν κρατάς το μαντήλι.'];
    if (!isk_area_at($cell)) return ['error' => 'Διάλεξε πρώτα πού στέκεσαι.'];
    isk_db()->prepare('UPDATE games SET kerchief_holder = 0, kerchief_cell = ?, kerchief_dropped = 1 WHERE code = ?')->execute([$cell, $game['code']]);
    isk_glog($game['code'], 'act', 'Ο/Η ' . $me['name'] . ' άφησε το μαντήλι', 'στο ' . $cell);
    return ['ok' => true];
}

/** Κάψιμο του μαντηλιού με σπίρτα, όπου κι αν βρίσκεται ο ερευνητής. Είναι η μέθοδος «Μαντήλι»: σίγουρη νίκη με τη Νεράιδα. */
function isk_kerchief_burn(array $game, array $me): array {
    if ($game['ended_at']) return ['error' => 'Η παρτίδα έχει τελειώσει.'];
    if (!isk_kerchief_slots($game, $me)) return ['error' => 'Δεν κρατάς το μαντήλι.'];
    $d = isk_player_defense($me);
    if (($d['matches'] ?? 0) < 1) return ['error' => 'Δεν κουβαλάς σπίρτα. Πάρ\' τα από το φορτηγό, στην Είσοδο.'];
    $d['matches']--;
    $db = isk_db();
    $db->prepare('UPDATE players SET defense = ? WHERE id = ?')->execute([json_encode($d), $me['id']]);
    $db->prepare("UPDATE games SET kerchief_holder = 0, kerchief_cell = '', kerchief_dropped = 0, kerchief_burned = 1 WHERE code = ?")->execute([$game['code']]);
    isk_glog($game['code'], 'act', 'Ο/Η ' . $me['name'] . ' έκαψε το μαντήλι', $me['cell'] ?? '');
    if ($err = isk_provoke(isk_game($game['code']), $me, 'bound', '', true)) return ['error' => $err];
    return ['ok' => true, 'ended' => (bool)isk_game($game['code'])['ended_at']];
}

// ---------- βρισιές (Έμπουσα) ----------

/** Πεζά, χωρίς τόνους, χωρίς κενά και σημεία στίξης: για να ταιριάξει ό,τι άκουσε το κινητό με τη λίστα. */
function isk_insult_norm(string $s): string {
    $s = mb_strtolower($s, 'UTF-8');
    $s = strtr($s, ['ά' => 'α', 'έ' => 'ε', 'ή' => 'η', 'ί' => 'ι', 'ό' => 'ο', 'ύ' => 'υ', 'ώ' => 'ω', 'ϊ' => 'ι', 'ΐ' => 'ι', 'ϋ' => 'υ', 'ΰ' => 'υ', 'ς' => 'σ']);
    return preg_replace('/[^\p{L}]+/u', '', $s);
}

/** Ποια βρισιά της λίστας ακούστηκε (δείκτης), ή null. $heard: ό,τι κατάλαβε το κινητό (μία ή περισσότερες εκδοχές). */
function isk_insult_match(array $heard): ?int {
    foreach ($heard as $h) {
        $t = isk_insult_norm((string)$h);
        if ($t === '') continue;
        foreach (ISK_INSULTS as $i => [, $keys]) {
            $all = true;
            foreach ($keys as $k) {
                $any = false;
                foreach (explode('|', $k) as $alt) if (str_contains($t, $alt)) { $any = true; break; }
                if (!$any) { $all = false; break; }
            }
            if ($all) return $i;
        }
    }
    return null;
}

function isk_insult_view(array $game, ?array $me = null): array {
    $g = isk_game($game['code']); $can = true;
    if ($me) { $st = isk_db()->prepare('SELECT insult_turn FROM players WHERE id = ?'); $st->execute([$me['id']]); $can = (int)$g['ghost_turn'] > (int)$st->fetchColumn(); }
    return ['chance' => ISK_INSULT_CHANCE, 'canNow' => $can, 'list' => array_column(ISK_INSULTS, 0)];
}

/**
 * Ο ερευνητής βρίζει το φάντασμα, μέσα σε δωμάτιο. Πρέπει να ειπωθεί μία από τις βρισιές της λίστας· αν όχι, δεν μετρά.
 * Είναι η ενέργεια του γύρου του (μία ανά γύρο). Πιάνει με πιθανότητα ISK_INSULT_CHANCE: τότε είναι η μέθοδος «Βρισιές»,
 * που εξολοθρεύει μόνο την Έμπουσα στο δωμάτιό της. Στο δωμάτιο του φαντάσματος κάθε βρισιά το θυμώνει +1.
 */
function isk_insult(array $game, array $me, string $cell, array $heard): array {
    if ($game['ended_at']) return ['error' => 'Η παρτίδα έχει τελειώσει.'];
    if ($me['role'] !== 'investigator') return ['error' => 'Αυτό το κάνουν οι ερευνητές.'];
    $a = $cell !== '' ? isk_area_at($cell) : null;
    if (!$a) return ['error' => 'Διάλεξε πρώτα πού στέκεσαι: βρίζεις το φάντασμα στο δωμάτιο όπου βρίσκεσαι.'];
    if ($a['kind'] !== 'room') return ['error' => 'Το φάντασμα το βρίζεις μέσα σε δωμάτιο του σπιτιού.'];
    $db = isk_db();
    $st = $db->prepare('SELECT insult_turn FROM players WHERE id = ?'); $st->execute([$me['id']]);
    if ((int)$game['ghost_turn'] <= (int)$st->fetchColumn()) return ['error' => 'Το έβρισες ήδη σε αυτόν τον γύρο. Ξαναδοκιμάζεις στον επόμενο, μετά τη σειρά του φαντάσματος.'];
    $i = isk_insult_match($heard);
    if ($i === null) return ['ok' => true, 'matched' => false, 'heard' => (string)($heard[0] ?? '')];
    isk_set_pos($game, $me, $cell);
    $db->prepare('UPDATE players SET insult_turn = ? WHERE id = ?')->execute([(int)$game['ghost_turn'], $me['id']]);
    $phrase = ISK_INSULTS[$i][0];
    $g = isk_game($game['code']);
    if ($a['id'] === $g['room']) isk_anger_add($g, ISK_INSULT_ANGER, 'Σε έβρισαν μέσα στο δωμάτιό σου');
    $ok = mt_rand() / mt_getrandmax() < ISK_INSULT_CHANCE;
    if (!$ok) {
        isk_glog($game['code'], 'act', 'Ο/Η ' . $me['name'] . ' έβρισε το φάντασμα', $a['name'] . ' · «' . $phrase . '» · δεν έπιασε');
        return ['ok' => true, 'matched' => true, 'phrase' => $phrase, 'hit' => false, 'room' => $a['name']];
    }
    isk_glog($game['code'], 'act', 'Ο/Η ' . $me['name'] . ' έβρισε το φάντασμα', $a['name'] . ' · «' . $phrase . '» · η βρισιά βρήκε στόχο');
    $g = isk_game($game['code']);
    if ($g['ghost'] === 'empousa' && $a['id'] !== $g['room']) {
        isk_anger_add($g, ISK_ANGER_WRONG, 'Μέθοδος: Βρισιές (' . $a['name'] . ') · λάθος δωμάτιο');
        isk_glog($game['code'], 'act', 'Η ομάδα δοκίμασε: Βρισιές (' . $a['name'] . ')', $me['name']);
    } elseif ($err = isk_provoke($g, $me, 'insult', $cell, true)) return ['error' => $err];
    return ['ok' => true, 'matched' => true, 'phrase' => $phrase, 'hit' => true, 'room' => $a['name'], 'ended' => (bool)isk_game($game['code'])['ended_at']];
}

// ---------- παγίδα αλατιού ----------

/** Αν ο ερευνητής μπορεί να δοκιμάσει παγίδα σε αυτόν τον γύρο. */
function isk_salt_view(array $game, ?array $me = null): array {
    $g = isk_game($game['code']); $can = true;
    if ($me) { $st = isk_db()->prepare('SELECT salt_turn FROM players WHERE id = ?'); $st->execute([$me['id']]); $can = (int)$g['ghost_turn'] > (int)$st->fetchColumn(); }
    return ['chance' => ISK_SALT_CHANCE, 'canNow' => $can];
}

/**
 * Παγίδα αλατιού στο δωμάτιο όπου στέκεται ο ερευνητής. Ξοδεύει ένα αλάτι και στήνεται με πιθανότητα ISK_SALT_CHANCE·
 * αλλιώς το αλάτι σκορπίζει και ξαναδοκιμάζει (μία προσπάθεια ανά γύρο). Μόλις στηθεί, είναι η μέθοδος «Παγίδα αλατιού»:
 * πιάνει μόνο στο Αερικό, στο δωμάτιό του· αλλιώς λάθος μέθοδος.
 */
function isk_salt(array $game, array $me, string $cell): array {
    if ($game['ended_at']) return ['error' => 'Η παρτίδα έχει τελειώσει.'];
    if ($me['role'] !== 'investigator') return ['error' => 'Αυτό το κάνουν οι ερευνητές.'];
    $d = isk_player_defense($me);
    if (($d['salt'] ?? 0) < 1) return ['error' => 'Δεν κουβαλάς αλάτι. Πάρ\' το από το φορτηγό, στην Είσοδο.'];
    $a = $cell !== '' ? isk_area_at($cell) : null;
    if (!$a) return ['error' => 'Διάλεξε πρώτα πού στέκεσαι: η παγίδα στήνεται στο δωμάτιο όπου βρίσκεσαι.'];
    if ($a['kind'] !== 'room') return ['error' => 'Η παγίδα στήνεται μόνο σε δωμάτιο του σπιτιού.'];
    $db = isk_db();
    $st = $db->prepare('SELECT salt_turn FROM players WHERE id = ?'); $st->execute([$me['id']]);
    if ((int)$game['ghost_turn'] <= (int)$st->fetchColumn()) return ['error' => 'Δοκίμασες ήδη σε αυτόν τον γύρο. Ξαναδοκιμάζεις στον επόμενο, μετά τη σειρά του φαντάσματος.'];
    isk_set_pos($game, $me, $cell);
    $d['salt']--;
    $db->prepare('UPDATE players SET defense = ?, salt_turn = ? WHERE id = ?')->execute([json_encode($d), (int)$game['ghost_turn'], $me['id']]);
    $ok = mt_rand() / mt_getrandmax() < ISK_SALT_CHANCE;
    if (!$ok) {
        isk_glog($game['code'], 'act', 'Ο/Η ' . $me['name'] . ' έριξε αλάτι', $a['name'] . ' · σκόρπισε, η παγίδα δεν στήθηκε');
        return ['ok' => true, 'set' => false, 'room' => $a['name'], 'left' => $d['salt']];
    }
    isk_glog($game['code'], 'act', 'Ο/Η ' . $me['name'] . ' έστησε παγίδα αλατιού', $a['name']);
    $g = isk_game($game['code']);
    if ($g['ghost'] === 'aeriko' && $a['id'] !== $g['room']) {
        isk_anger_add($g, ISK_ANGER_WRONG, 'Μέθοδος: Παγίδα αλατιού (' . $a['name'] . ') · λάθος δωμάτιο');
        isk_glog($game['code'], 'act', 'Η ομάδα δοκίμασε: Παγίδα αλατιού (' . $a['name'] . ')', $me['name']);
    } elseif ($err = isk_provoke($g, $me, 'salt', $cell, true)) return ['error' => $err];
    return ['ok' => true, 'set' => true, 'room' => $a['name'], 'left' => $d['salt'], 'ended' => (bool)isk_game($game['code'])['ended_at']];
}

// ---------- αγιασμός: ράντισμα δωματίου ----------

function isk_sprinkles(array $game): array {
    $st = isk_db()->prepare('SELECT sprinkles FROM games WHERE code = ?'); $st->execute([$game['code']]);
    return array_map('intval', json_decode((string)$st->fetchColumn(), true) ?: []);
}

/** Τα ραντίσματα ανά δωμάτιο και αν ο ερευνητής μπορεί να ραντίσει σε αυτόν τον γύρο. */
function isk_sprinkle_view(array $game, ?array $me = null): array {
    $g = isk_game($game['code']); $can = true;
    if ($me) { $st = isk_db()->prepare('SELECT sprinkle_turn FROM players WHERE id = ?'); $st->execute([$me['id']]); $can = (int)$g['ghost_turn'] > (int)$st->fetchColumn(); }
    return ['rooms' => isk_sprinkles($g), 'need' => ISK_SPRINKLE_NEED, 'canNow' => $can];
}

/**
 * Ο ερευνητής ραντίζει με έναν αγιασμό το δωμάτιο όπου στέκεται. Είναι η ενέργεια του γύρου του: ένα ράντισμα ανά γύρο.
 * Στο τρίτο ράντισμα του ίδιου δωματίου η μέθοδος «Αγιασμός» ολοκληρώνεται: πιάνει μόνο στον Καλικάντζαρο, στο δωμάτιό του.
 * Αλλιώς μετρά ως λάθος μέθοδος και τα ραντίσματα του δωματίου μηδενίζονται.
 */
function isk_sprinkle(array $game, array $me, string $cell): array {
    if ($game['ended_at']) return ['error' => 'Η παρτίδα έχει τελειώσει.'];
    if ($me['role'] !== 'investigator') return ['error' => 'Ραντίζουν οι ερευνητές.'];
    $d = isk_player_defense($me);
    if (($d['holy'] ?? 0) < 1) return ['error' => 'Δεν κουβαλάς αγιασμό.'];
    $a = $cell !== '' ? isk_area_at($cell) : null;
    if (!$a) return ['error' => 'Διάλεξε πρώτα πού στέκεσαι: ραντίζεις το δωμάτιο όπου βρίσκεσαι.'];
    if ($a['kind'] !== 'room') return ['error' => 'Ραντίζεται μόνο δωμάτιο του σπιτιού.'];
    $db = isk_db();
    $st = $db->prepare('SELECT sprinkle_turn FROM players WHERE id = ?'); $st->execute([$me['id']]);
    if ((int)$game['ghost_turn'] <= (int)$st->fetchColumn()) return ['error' => 'Ράντισες ήδη σε αυτόν τον γύρο. Κάθε ράντισμα είναι ξεχωριστή ενέργεια: συνεχίζεις στον επόμενο γύρο, μετά τη σειρά του φαντάσματος.'];
    isk_set_pos($game, $me, $cell);
    $d['holy']--;
    $rooms = isk_sprinkles($game);
    $n = ($rooms[$a['id']] ?? 0) + 1;
    $done = $n >= ISK_SPRINKLE_NEED;
    if ($done) unset($rooms[$a['id']]); else $rooms[$a['id']] = $n;
    $db->prepare('UPDATE players SET defense = ?, sprinkle_turn = ? WHERE id = ?')->execute([json_encode($d), (int)$game['ghost_turn'], $me['id']]);
    $db->prepare('UPDATE games SET sprinkles = ? WHERE code = ?')->execute([json_encode((object)$rooms), $game['code']]);
    isk_glog($game['code'], 'act', 'Ο/Η ' . $me['name'] . ' ράντισε με αγιασμό', $a['name'] . ' · ' . $n . ' από ' . ISK_SPRINKLE_NEED);
    if (!$done) return ['ok' => true, 'n' => $n, 'room' => $a['name']];
    // Το τρίτο ράντισμα: η μέθοδος ολοκληρώθηκε. Πιάνει μόνο στο δωμάτιο του Καλικάντζαρου.
    $g = isk_game($game['code']);
    if ($g['ghost'] === 'kalikantzaros' && $a['id'] !== $g['room']) {
        isk_anger_add($g, ISK_ANGER_WRONG, 'Μέθοδος: Αγιασμός (' . $a['name'] . ') · λάθος δωμάτιο');
        isk_glog($game['code'], 'act', 'Η ομάδα δοκίμασε: Αγιασμός (' . $a['name'] . ')', $me['name']);
    } elseif ($err = isk_provoke($g, $me, 'holy', $cell, true)) return ['error' => $err];
    return ['ok' => true, 'n' => $n, 'room' => $a['name'], 'done' => true, 'ended' => (bool)isk_game($game['code'])['ended_at']];
}

// ---------- λείψανα: σκάψιμο και κάψιμο ----------

/** Η κατάσταση του τάφου για τη σελίδα του ερευνητή. */
function isk_grave_view(array $game, ?array $me = null): array {
    $g = isk_game($game['code']);
    $mine = null;
    if ($me) {
        $st = isk_db()->prepare('SELECT dig_cell, dig_turn FROM players WHERE id = ?'); $st->execute([$me['id']]); $r = $st->fetch();
        // Αν πέρασε γύρος χωρίς σκάψιμο, το μισό σκάψιμο έχει χαθεί: φαίνεται σαν να μην ξεκίνησε.
        if ($r && $r['dig_cell'] !== '' && (int)$g['ghost_turn'] <= (int)$r['dig_turn'] + 1) $mine = ['cell' => $r['dig_cell'], 'turn' => (int)$r['dig_turn'], 'ready' => (int)$g['ghost_turn'] === (int)$r['dig_turn'] + 1];
    }
    return ['cells' => isk_map()['graves'] ?? [], 'open' => (int)$g['grave_open'] > 0, 'burned' => (bool)(int)$g['grave_burned'],
            'canBurn' => (int)$g['grave_open'] > 0 && (int)$g['ghost_turn'] > (int)$g['grave_open'], 'turn' => (int)$g['ghost_turn'], 'dig' => $mine];
}

/**
 * Σκάψιμο του τάφου: 2 γύροι στη σειρά, ο καθένας η ενέργεια του γύρου του ερευνητή. Ο γύρος μετρά από τη σειρά του φαντάσματος.
 * Αν διακοπεί (έφυγε από τον τάφο, τον έπιασε το φάντασμα, πέρασε γύρος χωρίς σκάψιμο), ξεκινά από την αρχή.
 */
function isk_dig(array $game, array $me, string $cell): array {
    if ($game['ended_at']) return ['error' => 'Η παρτίδα έχει τελειώσει.'];
    if ($me['role'] !== 'investigator') return ['error' => 'Σκάβουν μόνο οι ερευνητές.'];
    if ((isk_player_defense($me)['spade'] ?? 0) < 1) return ['error' => 'Δεν κουβαλάς φτυάρι. Πάρ\' το από το φορτηγό, στην Είσοδο.'];
    if (!isk_at_grave($cell)) return ['error' => 'Πρέπει να σταθείς στον τάφο (' . implode(', ', isk_map()['graves'] ?? []) . ') ή ακριβώς δίπλα του.'];
    if ((int)$game['grave_open']) return ['error' => 'Ο τάφος είναι ήδη ανοιχτός.'];
    isk_set_pos($game, $me, $cell);
    $db = isk_db(); $turn = (int)$game['ghost_turn'];
    $st = $db->prepare('SELECT dig_cell, dig_turn FROM players WHERE id = ?'); $st->execute([$me['id']]); $r = $st->fetch();
    $going = $r['dig_cell'] !== '';
    if ($going && $turn === (int)$r['dig_turn']) return ['error' => 'Έσκαψες ήδη σε αυτόν τον γύρο. Συνεχίζεις στον επόμενο, μετά τη σειρά του φαντάσματος.'];
    if ($going && $turn === (int)$r['dig_turn'] + 1) {
        $db->prepare("UPDATE players SET dig_cell = '', dig_turn = 0 WHERE id = ?")->execute([$me['id']]);
        $db->prepare('UPDATE games SET grave_open = ? WHERE code = ?')->execute([max(1, $turn), $game['code']]);
        isk_glog($game['code'], 'act', 'Ο τάφος άνοιξε', $me['name'] . ' · ' . $cell . ' · τα λείψανα φαίνονται');
        return ['ok' => true, 'step' => 2];
    }
    // Πρώτο μισό, ή ξανά από την αρχή αν διακόπηκε.
    $db->prepare('UPDATE players SET dig_cell = ?, dig_turn = ? WHERE id = ?')->execute([$cell, $turn, $me['id']]);
    isk_glog($game['code'], 'act', 'Ο/Η ' . $me['name'] . ' σκάβει τον τάφο', $cell . ' · 1 από 2 γύρους' . ($going ? ' (από την αρχή)' : ''));
    return ['ok' => true, 'step' => 1, 'restart' => $going];
}

/** Κάψιμο των λειψάνων: ξεχωριστή ενέργεια, σε επόμενο γύρο από το άνοιγμα. Καίει ένα κουτί σπίρτα. Είναι η μέθοδος «Λείψανα». */
function isk_burn(array $game, array $me, string $cell): array {
    if ($game['ended_at']) return ['error' => 'Η παρτίδα έχει τελειώσει.'];
    if ($me['role'] !== 'investigator') return ['error' => 'Αυτό το κάνουν οι ερευνητές.'];
    $d = isk_player_defense($me);
    if (($d['matches'] ?? 0) < 1) return ['error' => 'Δεν κουβαλάς σπίρτα. Πάρ\' τα από το φορτηγό, στην Είσοδο.'];
    if (!isk_at_grave($cell)) return ['error' => 'Πρέπει να σταθείς στον τάφο (' . implode(', ', isk_map()['graves'] ?? []) . ') ή ακριβώς δίπλα του.'];
    if (!(int)$game['grave_open']) return ['error' => 'Ο τάφος δεν έχει ανοίξει ακόμα. Σκάψτε πρώτα 2 γύρους με το φτυάρι.'];
    if ((int)$game['grave_burned']) return ['error' => 'Τα λείψανα έχουν ήδη καεί.'];
    if ((int)$game['ghost_turn'] <= (int)$game['grave_open']) return ['error' => 'Ο τάφος άνοιξε σε αυτόν τον γύρο. Τα λείψανα καίγονται στον επόμενο.'];
    isk_set_pos($game, $me, $cell);
    $d['matches']--;
    $db = isk_db();
    $db->prepare('UPDATE players SET defense = ? WHERE id = ?')->execute([json_encode($d), $me['id']]);
    $db->prepare('UPDATE games SET grave_burned = 1 WHERE code = ?')->execute([$game['code']]);
    isk_glog($game['code'], 'act', 'Ο/Η ' . $me['name'] . ' έκαψε τα λείψανα', $cell);
    if ($err = isk_provoke(isk_game($game['code']), $me, 'bones', $cell, true)) return ['error' => $err];
    return ['ok' => true, 'ended' => (bool)isk_game($game['code'])['ended_at']];
}

/** Τα δωμάτια όπου μπορεί να μπει το χαμένο παιχνίδι: όλα του σπιτιού· στη Γελλώ όχι το δικό της. */
function isk_toy_rooms(array $game): array {
    $ids = array_keys(array_filter(isk_areas(), fn($a) => $a['kind'] === 'room'));
    if ($game['ghost'] === 'gello') $ids = array_values(array_diff($ids, [$game['room']]));
    return array_values($ids);
}

/** Ο παίκτης-φάντασμα βάζει το χαμένο παιχνίδι σε ένα δωμάτιο, μία φορά, στην αρχή. */
function isk_set_toy(array $game, array $me, string $room): ?string {
    if ($me['role'] !== 'ghost') return 'Το παιχνίδι το βάζει το φάντασμα.';
    if ($game['ended_at']) return 'Η παρτίδα έχει τελειώσει.';
    if (($game['toy_room'] ?? '') !== '') return 'Το παιχνίδι είναι ήδη στο ταμπλό.';
    if (!in_array($room, isk_toy_rooms($game), true))
        return $room === $game['room'] ? 'Η Γελλώ δεν βάζει το παιχνίδι στο δικό της δωμάτιο.' : 'Διάλεξε ένα δωμάτιο του σπιτιού.';
    isk_db()->prepare("UPDATE games SET toy_room = ? WHERE code = ? AND toy_room = ''")->execute([$room, $game['code']]);
    $a = isk_areas()[$room];
    isk_glog($game['code'], 'act', 'Το χαμένο παιχνίδι μπήκε στο ταμπλό', $a['name'] . ' · ' . $a['floor']);
    return null;
}

/** Πού είναι το χαμένο παιχνίδι (το βλέπουν όλοι: είναι πάνω στο ταμπλό). */
function isk_toy_view(array $game): ?array {
    $r = $game['toy_room'] ?? '';
    if ($r === '' || !isset(isk_areas()[$r])) return null;
    $a = isk_areas()[$r];
    return ['id' => $r, 'name' => $a['name'], 'floor' => $a['floor'], 'range' => isk_area_range($a)];
}

/** Κλείνει την παρτίδα για όλους. $how: 'method' (νίκη ερευνητών), 'lost' (νίκη φαντάσματος) ή 'guess' (παλιό). */
function isk_end_game(array $game, string $how, string $method = '', string $by = '', ?string $guess = null): void {
    if ($game['ended_at']) return;
    isk_db()->prepare('UPDATE games SET ended_at = ?, guess = ?, lost = ?, hunt_card = NULL, ended_by = ?, end_method = ?, end_player = ? WHERE code = ? AND ended_at IS NULL')
        ->execute([time(), $how === 'method' ? $game['ghost'] : $guess, $how === 'lost' ? 1 : 0, $how, $method, $by, $game['code']]);
}

/** Το αποτέλεσμα της παρτίδας για όλες τις οθόνες. */
function isk_result(array $game): array {
    [$name, $ev] = ISK_GHOSTS[$game['ghost']];
    $how = $game['ended_by'] ?: ((int)$game['lost'] ? 'lost' : 'guess');
    $a = isk_areas()[$game['room']];
    $st = isk_db()->prepare("SELECT COUNT(*) FROM glog WHERE code = ? AND kind = 'hunt'"); $st->execute([$game['code']]);
    return [
        'how' => $how,
        'won' => $how === 'method' || ($how === 'guess' && $game['guess'] === $game['ghost']),
        'ghost' => $name, 'room' => $a['name'] . ' · ' . $a['floor'],
        'evidence' => array_map(fn($e) => ISK_EVIDENCE[$e], $ev),
        'method' => $game['end_method'] ?: ISK_GHOST_INFO[$game['ghost']][0], 'by' => $game['end_player'],
        'guess' => ISK_GHOSTS[$game['guess']][0] ?? null, 'correct' => $game['guess'] === $game['ghost'], 'lost' => (bool)$game['lost'],
        'minutes' => (int)round(isk_game_seconds(isk_started($game), (float)$game['ended_at'], isk_pauses($game['code'])) / 60),
        'hunts' => (int)$st->fetchColumn(),
    ];
}

/** Τέλος κυνηγιού. $by: το αντικείμενο άμυνας που το έδιωξε (τότε δεν ξεσπά: ο θυμός ανεβαίνει λίγο αντί να πέσει). */
function isk_hunt_end(array $game, ?string $by = null, bool $atRoundStart = false, string $why = ''): ?string {
    if (!$game['hunt_card']) return 'Δεν υπάρχει κυνήγι σε εξέλιξη.';
    // Ηρεμία: οι επόμενες ISK_HUNT_CALM σειρές του φαντάσματος χωρίς απόπειρα. Αν τελειώνει στην αρχή μιας σειράς του, μετρά και αυτή.
    $calm = $atRoundStart ? ISK_HUNT_CALM - 1 : ISK_HUNT_CALM;
    if ($by === null) isk_anger_add($game, ISK_ANGER_HUNT, 'Ξέσπασες στο κυνήγι');
    else isk_anger_add($game, ISK_ANGER_DEFENSE_OK, 'Σε έδιωξε ' . mb_strtolower(ISK_DEFENSE_ITEMS[$by][0]) . ' πριν ξεσπάσεις');
    isk_db()->prepare('UPDATE games SET hunt_card = NULL, calm_until = ghost_turn + ? WHERE code = ?')->execute([$calm, $game['code']]);
    isk_glog($game['code'], 'hunt_end', 'Τέλος κυνηγιού', ($why !== '' ? $why . ' ' : '') . 'Το φάντασμα γύρισε στο δωμάτιό του· ακολουθούν ' . ISK_HUNT_CALM . ' σειρές ηρεμίας χωρίς κυνήγι.');
    return null;
}

/**
 * Ο ερευνητής ανάβει ένα κερί από όσα κουβαλά (κύκλος εξορκισμού): το κερί λιώνει, ό,τι κι αν γίνει μετά.
 * Επιστρέφει ['ok' => true, 'left' => n] ή ['error' => …].
 */
function isk_light_candle(array $game, array $player, string $cell = ''): array {
    if ($game['ended_at']) return ['error' => 'Η παρτίδα έχει τελειώσει.'];
    if ($player['role'] !== 'investigator') return ['error' => 'Τα κεριά τα ανάβουν οι ερευνητές.'];
    $area = $cell !== '' ? isk_area_at($cell) : null;
    if (!$area) return ['error' => 'Διάλεξε πρώτα πού στέκεσαι.'];
    if ($area['kind'] !== 'room') return ['error' => 'Ο κύκλος γίνεται μέσα σε δωμάτιο του σπιτιού.'];
    if (($player['candle_room'] ?? '') !== '') return ['error' => 'Έχεις ήδη αναμμένο κερί.'];
    isk_set_pos($game, $player, $cell);
    $db = isk_db();
    $db->exec('BEGIN IMMEDIATE');
    $st = $db->prepare('SELECT defense FROM players WHERE id = ?'); $st->execute([$player['id']]);
    $def = isk_player_defense($st->fetch());
    if ($def['candle'] < 1) { $db->exec('ROLLBACK'); return ['error' => 'Δεν κουβαλάς κερί. Πάρε από το φορτηγό, στην Είσοδο.']; }
    $def['candle']--;
    $db->prepare('UPDATE players SET defense = ?, candle_room = ?, candle_turn = ? WHERE id = ?')->execute([json_encode($def), $area['id'], (int)$game['ghost_turn'], $player['id']]);
    $db->exec('COMMIT');
    isk_glog($game['code'], 'act', 'Ο/Η ' . $player['name'] . ' άναψε κερί', $area['name'] . ' · ' . $cell);
    return ['ok' => true, 'left' => $def['candle']];
}

/**
 * Ο ερευνητής χρησιμοποιεί ένα αντικείμενο άμυνας στο κυνήγι (στο ίδιο δωμάτιο με το φάντασμα: αυτό το ελέγχει το τραπέζι).
 * Αν το διώχνει, το κυνήγι τελειώνει (και ένα πιάσιμο εκείνη τη στιγμή ακυρώνεται). Αν το εξαγριώνει, θυμός +4.
 * Αν δεν του κάνει τίποτα, χάνεται χωρίς αποτέλεσμα. Τα αναλώσιμα τελειώνουν· η συσκευή ξεφορτίζει.
 * Επιστρέφει ['effect' => works|enrage|none, 'text' => …] ή ['error' => …].
 */
function isk_use_defense(array $game, array $player, string $item): array {
    if (!isset(ISK_DEFENSE_ITEMS[$item])) return ['error' => 'Άγνωστο αντικείμενο.'];
    if ($game['ended_at']) return ['error' => 'Η παρτίδα έχει τελειώσει.'];
    if ($player['role'] !== 'investigator') return ['error' => 'Τις άμυνες τις χρησιμοποιούν οι ερευνητές.'];
    if (!$game['hunt_card']) return ['error' => 'Οι άμυνες δουλεύουν μόνο στο κυνήγι.'];
    [$name, $after, $consumable] = ISK_DEFENSE_ITEMS[$item];
    $db = isk_db();
    $db->exec('BEGIN IMMEDIATE');
    $st = $db->prepare('SELECT defense FROM players WHERE id = ?'); $st->execute([$player['id']]);
    $def = isk_player_defense(['defense' => (string)$st->fetchColumn()]);
    $ready = $consumable ? $def[$item] : $def['jammer'] - $def['jam_empty'];
    if ($ready < 1) {
        $db->exec('ROLLBACK');
        return ['error' => $consumable || !$def['jammer'] ? 'Δεν κουβαλάς ' . mb_strtolower($name) . '.' : 'Η συσκευή σου είναι ξεφόρτιστη. Φορτίζει στο φορτηγό, στην Είσοδο.'];
    }
    if ($consumable) $def[$item]--; else $def['jam_empty']++;
    $db->prepare('UPDATE players SET defense = ? WHERE id = ?')->execute([json_encode($def), $player['id']]);
    $db->exec('COMMIT');
    $effect = isk_defense_effect($game['ghost'], $item);
    // Ακόμα και η σωστή άμυνα δεν πιάνει πάντα. Για τους ερευνητές η αποτυχία μοιάζει με «δεν έγινε τίποτα».
    if ($effect === 'works' && random_int(1, 1000) > (int)round(ISK_DEFENSE_SUCCESS * 1000)) $effect = 'fail';
    $res = ['works' => 'Το φάντασμα υποχώρησε. Το κυνήγι τελείωσε.',
            'enrage' => 'Το φάντασμα εξαγριώθηκε. Το κυνήγι συνεχίζεται.',
            'none' => 'Δεν έγινε τίποτα. Το κυνήγι συνεχίζεται.',
            'fail' => 'Δεν έγινε τίποτα. Το κυνήγι συνεχίζεται.'][$effect];
    if ($effect === 'fail') isk_glog($game['code'], 'anger', $name . ': θα σε έδιωχνε, αλλά δεν έπιασε', 'Θυμός ±0', true);
    isk_glog($game['code'], 'act', 'Ο/Η ' . $player['name'] . ' χρησιμοποίησε: ' . $name, $res . ' (' . $name . ': ' . $after . '.)');
    if ($effect === 'works') isk_hunt_end(isk_game($game['code']), $item);
    elseif ($effect === 'enrage') isk_anger_add($game, ISK_ANGER_ENRAGE, $name . ': σε εξαγριώνει');
    // Προς τα έξω η αποτυχία φαίνεται ίδια με το «τίποτα».
    return ['ok' => true, 'effect' => $effect === 'fail' ? 'none' : $effect, 'text' => $res, 'after' => $name . ': ' . $after . '.'];
}

function isk_h(?string $s): string { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

/** "5 παίκτες · 4 ερευνητές και 1 φάντασμα" */
function isk_setup_text(array $game): string {
    $p = (int)$game['players']; $g = (int)$game['ghost_player'];
    $inv = $p - $g;
    $invText = $inv === 1 ? '1 ερευνητής' : $inv . ' ερευνητές';
    if ($p === 1) return '1 παίκτης · το φάντασμα το παίζει η εφαρμογή';
    return $p . ' παίκτες · ' . ($g ? $invText . ' και 1 φάντασμα' : 'όλοι ερευνητές · το φάντασμα το παίζει η εφαρμογή');
}

/** For pages: load the game from ?g=… or send the player back to the start page. */
function isk_require_game(): array {
    $code = (string)($_GET['g'] ?? '');
    $game = isk_game($code);
    if (!$game) { header('Location: index.php?missing=' . urlencode($code)); exit; }
    return $game;
}

/** For tool pages: the game and this phone's player; without a player, back to the game page to choose. */
function isk_require_player(): array {
    $game = isk_require_game();
    $player = isk_current_player($game);
    if (!$player) { header('Location: game.php?g=' . urlencode($game['code'])); exit; }
    return [$game, $player];
}
