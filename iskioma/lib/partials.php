<?php
// Ίσκιωμα — κοινά κομμάτια HTML για όλες τις σελίδες.

const ISK_MARK_SVG = '<svg viewBox="0 0 100 140" aria-hidden="true"><path d="M12 136 V54 A38 38 0 0 1 88 54 V136" fill="none" stroke="#DCE6EA" stroke-width="5"/><path d="M22 136 V56 A28 28 0 0 1 78 56 V136 Z" fill="#A9CBDC"/><circle cx="50" cy="62" r="17" fill="#E4F1F8"/><path d="M50 52.5 A9.5 9.5 0 1 0 50 71.5 A9.5 9.5 0 1 0 50 52.5 Z M50 73.5 C42 73.5 38.5 80 36.5 92 L29 136 H71 L63.5 92 C61.5 80 58 73.5 50 73.5 Z" fill="#070D13"/></svg>';

function isk_head(string $title, string $css = '', bool $mono = false): void { ?>
<!DOCTYPE html>
<html lang="el">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="theme-color" content="#070D13">
<title><?= isk_h($title) ?> · Ίσκιωμα</title>
<link rel="icon" href="assets/mark.svg" type="image/svg+xml">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Cardo:ital,wght@0,400;0,700;1,400&family=Fira+Sans:wght@400;500;600<?= $mono ? '&family=Fira+Mono:wght@500' : '' ?>&display=swap">
<link rel="stylesheet" href="assets/core.css?v=4">
<?php if ($css): ?><style><?= $css ?></style><?php endif; ?>
</head>
<body>
<div class="app" id="app">
<?php }

/** Η διακοσμητική γραμμή του λογότυπου (γραμμή, ρόμβος, σταυρός σε κύκλο, ρόμβος, γραμμή). */
const ISK_ORNAMENT_SVG = '<svg class="ornament" viewBox="0 0 320 32" aria-hidden="true" fill="currentColor" stroke="currentColor"><path d="M4 16 H128 M192 16 H316" stroke-width="1.5" fill="none"/><path d="M134 16 l6 -6 l6 6 l-6 6 Z M174 16 l6 -6 l6 6 l-6 6 Z" stroke="none"/><circle cx="160" cy="16" r="13" fill="none" stroke-width="1.5"/><path d="M160 5 L163 13 L171 16 L163 19 L160 27 L157 19 L149 16 L157 13 Z" stroke="none"/></svg>';

/** Why this phone's player cannot use this tool right now, or null if they can. */
function isk_tool_lock(array $game, array $player, string $tool): ?string {
    if (isk_paused($game) && !$game['ended_at']) return 'Η παρτίδα είναι σε παύση. Όταν συνεχίσει από την οθόνη τραπεζιού, ανανέωσε τη σελίδα.';
    if (!in_array($tool, isk_truck($game), true)) return 'Αυτό το εργαλείο δεν είναι στο φορτηγό σε αυτή την παρτίδα.';
    if ($player['role'] !== 'investigator') return 'Παίζεις το φάντασμα. Τα εργαλεία είναι των ερευνητών.';
    if (!in_array($tool, isk_tools_of($player), true)) {
        $holder = isk_tool_holders($game['code'])[$tool] ?? null;
        return 'Δεν κουβαλάς αυτό το εργαλείο. ' . ($holder
            ? 'Το έχει ' . $holder . '.'
            : 'Είναι στο φορτηγό: πήγαινε στην Είσοδο και πάρ\' το από τη σελίδα της παρτίδας.');
    }
    return null;
}

/** Tool page header: mark, tool name, game code and player, link back to the game page. */
function isk_tool_header(array $game, string $title, ?array $player = null, ?string $lock = null): void { ?>
  <header class="top">
    <div class="id">
      <?= ISK_MARK_SVG ?>
      <div>
        <h1><?= isk_h($title) ?></h1>
        <div class="sub">Παρτίδα <span class="gcode"><?= isk_h($game['code']) ?></span><?= $player ? ' · ' . isk_h($player['name']) : ' · ' . isk_h(isk_map()['name']) ?></div>
      </div>
    </div>
    <a class="back" href="game.php?g=<?= isk_h($game['code']) ?>">‹ Εργαλεία</a>
  </header>
  <?php if ($game['ended_at']): ?>
  <div class="ended-banner">Η παρτίδα έχει τελειώσει. Τα εργαλεία δεν μετράνε πια.</div>
  <?php elseif ($lock): ?>
  <div class="ended-banner locked"><?= isk_h($lock) ?> <a href="game.php?g=<?= isk_h($game['code']) ?>">Στη σελίδα της παρτίδας</a></div>
  <?php endif;
}

function isk_position(string $label = 'Πού στέκεσαι'): void { ?>
  <section class="pos" aria-labelledby="posLabel">
    <div class="label" id="posLabel"><?= isk_h($label) ?></div>
    <div class="pos-row">
      <button class="seg" id="segCol" aria-haspopup="dialog" aria-expanded="false"><span class="k">Στήλη</span><span class="v empty" id="vCol">–</span></button>
      <button class="seg" id="segRow" aria-haspopup="dialog" aria-expanded="false"><span class="k">Σειρά</span><span class="v empty" id="vRow">–</span></button>
    </div>
    <div class="where" id="where">Διάλεξε στήλη και σειρά από το ταμπλό.</div>
  </section>
<?php }

function isk_history(string $label, string $empty): void { ?>
  <section class="hist" aria-labelledby="histLabel">
    <div class="hist-head"><div class="label" id="histLabel"><?= isk_h($label) ?></div><button class="linkbtn" id="clear">Καθαρισμός</button></div>
    <ol id="histList" data-empty="<?= isk_h($empty) ?>"><li class="empty"><?= isk_h($empty) ?></li></ol>
  </section>
<?php }

/** Closes the page: picker sheet, toast, config for core.js, then the page's own script. */
function isk_foot(array $game, string $script, array $extra = []): void {
    $cfg = ['code' => $game['code'], 'ended' => (bool)$game['ended_at'], 'map' => isk_public_map()] + $extra; ?>
</div>
<div class="scrim" id="scrim"></div>
<div class="sheet" id="sheet" role="dialog" aria-modal="true" aria-labelledby="sheetTitle">
  <div class="sheet-head"><div class="t" id="sheetTitle">Στήλη</div><button class="linkbtn" id="sheetClose">Κλείσιμο</button></div>
  <div class="grid" id="keys"></div>
</div>
<div class="toast" id="toast" role="alert"></div>
<script>window.ISK_CFG = <?= json_encode($cfg, JSON_UNESCAPED_UNICODE) ?>;</script>
<script src="assets/core.js?v=14"></script>
<script>
<?= $script ?>
</script>
</body>
</html>
<?php }
