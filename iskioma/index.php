<?php
// Ίσκιωμα — αρχική σελίδα: νέο παιχνίδι ή συμμετοχή με κωδικό.
declare(strict_types=1);
require __DIR__ . '/lib/bootstrap.php';

$missing = isset($_GET['missing']) ? (string)$_GET['missing'] : null;
// Οι χάρτες που έχει ενεργοποιήσει ο διαχειριστής, με λίγα στοιχεία για την επιλογή.
$maps = array_map(function ($m) {
    $d = json_decode(isk_map_row((int)$m['id'])['data'], true);
    $rooms = count(array_filter($d['areas'], fn($a) => $a['kind'] === 'room'));
    return ['id' => (int)$m['id'], 'name' => $m['name'], 'rooms' => $rooms, 'floors' => count($d['floors'])];
}, isk_maps(true));

isk_head('Αρχική', <<<CSS
  .hero{display:flex;flex-direction:column;align-items:center;text-align:center;gap:10px;padding:8px 0 12px}
  .hero img{width:min(100%,380px);height:auto;display:block;
    -webkit-mask-image:radial-gradient(ellipse 72% 70% at 50% 46%,#000 58%,transparent 100%);
            mask-image:radial-gradient(ellipse 72% 70% at 50% 46%,#000 58%,transparent 100%)}
  .hero h1{position:absolute;width:1px;height:1px;overflow:hidden;clip:rect(0 0 0 0)}
  .hero p{margin:0;font-family:var(--serif);font-style:italic;color:var(--ink-muted);font-size:17px}
  .card{background:var(--surface);border:1px solid var(--line);border-radius:var(--r-sm);padding:18px;display:flex;flex-direction:column;gap:12px}
  .card h2{margin:0;font-family:var(--serif);font-weight:400;font-size:22px}
  .card p{margin:0;font-size:14px;color:var(--ink-muted);line-height:1.5}
  .codein{display:flex;gap:8px}
  .codein input{flex:1;min-width:0;height:56px;background:var(--surface-raised);border:1px solid var(--line);border-radius:var(--r-sm);color:var(--ink);font:500 28px var(--sans);letter-spacing:.3em;text-align:center;font-variant-numeric:tabular-nums}
  .codein input:focus{outline:2px solid var(--moon);outline-offset:1px}
  .ghostbtn{height:56px;padding:0 18px;border:1px solid var(--line);border-radius:var(--r-sm);background:var(--surface-raised);font-weight:600;font-size:16px}
  .ghostbtn:disabled{opacity:.4}
  .err{color:#E3786F;font-size:14px;min-height:20px}
  .resume{display:none;text-align:center;font-size:14px;color:var(--ink-muted)}
  .resume a{color:var(--moon)}
  .or{text-align:center;color:var(--ink-muted);font-size:12px;letter-spacing:.1em;text-transform:uppercase}
  .setup{display:flex;flex-direction:column;gap:12px;max-height:calc(100dvh - 40px);overflow:auto}
  .counts{display:grid;grid-template-columns:repeat(4,1fr);gap:6px}
  .counts .key{height:52px;font-size:20px}
  .roles{display:flex;flex-direction:column;gap:8px}
  .role{display:flex;gap:12px;align-items:flex-start;text-align:left;padding:12px 14px;border:1px solid var(--line);border-radius:var(--r-sm);background:var(--surface)}
  .role[aria-checked="true"]{border-color:var(--moon);box-shadow:inset 0 0 0 1px var(--moon)}
  .role:disabled{opacity:.4;cursor:not-allowed}
  .role .dot{flex:none;width:18px;height:18px;margin-top:2px;border-radius:50%;border:2px solid var(--line)}
  .role[aria-checked="true"] .dot{border-color:var(--moon);background:radial-gradient(circle,var(--moon) 0 4px,transparent 5px)}
  .role b{display:block;font-weight:500;font-size:16px}
  .role span{display:block;font-size:13px;color:var(--ink-muted);margin-top:3px;line-height:1.4}
  .rule{font-size:13px;color:var(--moon);min-height:18px}
  .summary{font-family:var(--serif);font-size:18px;text-align:center;padding:4px 0}
  .names{display:flex;flex-direction:column;gap:8px}
  .nrow{display:flex;gap:8px;align-items:center}
  .nrow .n{width:22px;flex:none;text-align:center;color:var(--ink-muted);font-variant-numeric:tabular-nums}
  .nrow input{flex:1;min-width:0;height:46px;background:var(--surface-raised);border:1px solid var(--line);border-radius:var(--r-sm);color:var(--ink);font:400 16px var(--sans);padding:0 12px}
  .nrow input:focus{outline:2px solid var(--moon);outline-offset:1px}
  .gtog{flex:none;height:46px;padding:0 10px;border:1px solid var(--line);border-radius:var(--r-sm);background:var(--surface);font-size:13px;color:var(--ink-muted)}
  .gtog[aria-checked="true"]{background:var(--blood);border-color:var(--blood);color:var(--on-blood)}
  .note{font-size:13px;color:var(--ink-muted);line-height:1.45}
  .note.warn{color:var(--moon)}
  .truck{display:grid;grid-template-columns:1fr 1fr;gap:6px}
  .defs{display:flex;flex-direction:column;gap:6px}
  .pills{display:flex;align-items:center;gap:12px;padding:10px 12px;border:1px solid var(--line);border-radius:var(--r-sm);background:var(--surface)}
  .pills .t{flex:1;min-width:0}
  .pills b{display:block;font-weight:500;font-size:14px}
  .pills span{display:block;font-size:12px;color:var(--ink-muted);margin-top:2px;line-height:1.4}
  .stepper{display:flex;align-items:center;gap:6px;flex:none}
  .stepper button{width:40px;height:40px;border:1px solid var(--line);border-radius:var(--r-sm);background:var(--surface-raised);color:var(--ink);font-size:20px;line-height:1}
  .stepper button:disabled{opacity:.35;cursor:not-allowed}
  .stepper output{min-width:28px;text-align:center;font:400 22px var(--serif);font-variant-numeric:tabular-nums}
  .maps{display:flex;flex-direction:column;gap:6px}
  .mchip{text-align:left;padding:10px 12px;border:1px solid var(--line);border-radius:var(--r-sm);background:var(--surface)}
  .mchip b{display:block;font-family:var(--serif);font-weight:400;font-size:17px}
  .mchip span{display:block;font-size:12px;color:var(--ink-muted);margin-top:2px}
  .mchip[aria-checked="true"]{border-color:var(--moon);box-shadow:inset 0 0 0 1px var(--moon)}
  .tchip{text-align:left;padding:9px 11px;border:1px solid var(--line);border-radius:var(--r-sm);background:var(--surface);opacity:.55}
  .tchip b{display:block;font-weight:500;font-size:14px}
  .tchip span{display:block;font-size:12px;color:var(--ink-muted);margin-top:2px}
  .tchip[aria-pressed="true"]{opacity:1;border-color:var(--moon);box-shadow:inset 0 0 0 1px var(--moon)}
CSS);
?>
  <section class="hero">
    <img src="assets/logo.jpg" alt="Ίσκιωμα" width="602" height="611">
    <h1>Ίσκιωμα</h1>
    <p>Κάθε σπίτι έχει τον ίσκιο του.</p>
  </section>

  <section class="card">
    <h2>Νέο παιχνίδι</h2>
    <p>Ένας παίκτης ξεκινά την παρτίδα και λέει στους υπόλοιπους τον εξαψήφιο κωδικό. Ο server διαλέγει κρυφά το φάντασμα και το δωμάτιό του. Παίζουν από 1 έως 8 παίκτες· όταν κανείς δεν παίζει το φάντασμα, το παίζει η εφαρμογή.</p>
    <button class="measure" id="newGame">Ξεκίνα νέο παιχνίδι</button>
  </section>

  <div class="or">ή</div>

  <section class="card">
    <h2>Μπες σε παρτίδα</h2>
    <p>Γράψε τον κωδικό που σου έδωσε ο παίκτης που ξεκίνησε την παρτίδα.</p>
    <form class="codein" id="joinForm" autocomplete="off">
      <input id="code" inputmode="numeric" pattern="[0-9]*" maxlength="6" placeholder="000000" aria-label="Κωδικός παρτίδας" value="<?= isk_h($missing && preg_match('/^\d{1,6}$/', $missing) ? $missing : '') ?>">
      <button class="ghostbtn" id="joinBtn" disabled>Μπες</button>
    </form>
    <div class="err" id="err"><?= $missing !== null ? 'Δεν βρέθηκε παρτίδα με αυτόν τον κωδικό.' : '' ?></div>
  </section>

  <div class="resume" id="resume">Συνέχισε την τελευταία σου παρτίδα: <a id="resumeLink" href="#"></a></div>
</div>
<div class="scrim" id="scrim"></div>
<div class="sheet" id="sheet" role="dialog" aria-modal="true" aria-labelledby="setupTitle">
  <div class="setup">
    <div class="sheet-head"><div class="t" id="setupTitle">Νέα παρτίδα</div><button class="linkbtn" id="setupClose">Άκυρο</button></div>
    <div class="label" id="mapLabel">Χάρτης</div>
    <div class="maps" role="radiogroup" aria-labelledby="mapLabel" id="maps">
      <?php foreach ($maps as $i => $m): ?>
      <button type="button" class="mchip" role="radio" data-m="<?= $m['id'] ?>" aria-checked="<?= $i ? 'false' : 'true' ?>"><b><?= isk_h($m['name']) ?></b><span><?= $m['rooms'] ?> δωμάτια · <?= $m['floors'] === 1 ? '1 όροφος' : $m['floors'] . ' όροφοι' ?></span></button>
      <?php endforeach; ?>
      <?php if (!$maps): ?><div class="note">Δεν υπάρχει διαθέσιμος χάρτης. Ο διαχειριστής πρέπει να ενεργοποιήσει έναν.</div><?php endif; ?>
    </div>
    <div class="label" id="countLabel">Πόσοι παίζουν</div>
    <div class="counts" role="radiogroup" aria-labelledby="countLabel" id="counts">
      <?php for ($n = ISK_MIN_PLAYERS; $n <= ISK_MAX_PLAYERS; $n++): ?>
      <button class="key" role="radio" data-n="<?= $n ?>" aria-checked="false" aria-pressed="false"><?= $n ?></button>
      <?php endfor; ?>
    </div>
    <div class="label" id="roleLabel">Ρόλοι</div>
    <div class="roles" role="radiogroup" aria-labelledby="roleLabel">
      <button class="role" role="radio" id="roleAll" aria-checked="true"><i class="dot"></i><div><b>Όλοι ερευνητές</b><span>Το φάντασμα το παίζει η εφαρμογή. Όλοι ψάχνουν μαζί.</span></div></button>
      <button class="role" role="radio" id="roleGhost" aria-checked="false"><i class="dot"></i><div><b>Ένας παίζει το φάντασμα</b><span>Ένας παίκτης ελέγχει το φάντασμα. Οι υπόλοιποι είναι οι ερευνητές.</span></div></button>
    </div>
    <div class="label" id="truckLabel">Εργαλεία στο φορτηγό</div>
    <div class="truck" id="truck" role="group" aria-labelledby="truckLabel">
      <?php foreach (ISK_TOOLS as $tid => [$tname, , $tev]): ?>
      <button type="button" class="tchip" data-t="<?= isk_h($tid) ?>" aria-pressed="true"><b><?= isk_h($tname) ?></b><span><?= isk_h(ISK_EVIDENCE[$tev]) ?></span></button>
      <?php endforeach; ?>
    </div>
    <div class="note" id="truckNote">Μόνο αυτά τα εργαλεία θα υπάρχουν σε όλη την παρτίδα.</div>
    <div class="pills" role="group" aria-labelledby="pillsLabel">
      <div class="t"><b id="pillsLabel">Ηρεμιστικά χάπια στο φορτηγό</b><span>Όσα θέλετε, έως <?= ISK_PILLS_MAX ?>. Κάθε χάπι δίνει +<?= ISK_PILL_GAIN ?> λογική. Στη διάρκεια της παρτίδας δεν προστίθενται άλλα.</span></div>
      <div class="stepper"><button type="button" id="pillMinus" aria-label="Ένα λιγότερο">−</button><output id="pillN"><?= ISK_PILLS_DEFAULT ?></output><button type="button" id="pillPlus" aria-label="Ένα ακόμα">+</button></div>
    </div>
    <div class="label" id="defLabel">Άμυνες στο φορτηγό</div>
    <div class="defs" id="defs" role="group" aria-labelledby="defLabel">
      <?php foreach (ISK_DEFENSE_ITEMS as $did => [$dname, , $dcons]): ?>
      <div class="pills" data-d="<?= isk_h($did) ?>" data-max="<?= ISK_DEFENSE_MAX ?>">
        <div class="t"><b><?= isk_h($dname) ?></b><span><?= $dcons ? 'Μία χρήση.' : 'Ξεφορτίζει σε κάθε χρήση· φορτίζει στο φορτηγό.' ?></span></div>
        <div class="stepper"><button type="button" class="dm" aria-label="Ένα λιγότερο">−</button><output><?= ISK_DEFENSE_DEFAULT[$did] ?></output><button type="button" class="dp" aria-label="Ένα ακόμα">+</button></div>
      </div>
      <?php endforeach; ?>
    </div>
    <div class="note">Στο κυνήγι, στο ίδιο δωμάτιο με το φάντασμα: κάθε φάντασμα το διώχνουν 2 από αυτά, 1 το εξαγριώνει και 1 δεν του κάνει τίποτα. Έως <?= ISK_DEFENSE_MAX ?> από το καθένα· στη διάρκεια της παρτίδας δεν προστίθενται άλλα.</div>
    <div class="label" id="supLabel">Υλικά στο φορτηγό</div>
    <div class="defs" id="sups" role="group" aria-labelledby="supLabel">
      <?php foreach (array_diff_key(ISK_SUPPLIES, ISK_FIXED_STOCK) as $sid => [$sname, , , $smax]): ?>
      <div class="pills" data-d="<?= isk_h($sid) ?>" data-max="<?= $smax ?>">
        <?php $stxt = ['candle' => 'Για τον κύκλο εξορκισμού: ένα για κάθε ζωντανό ερευνητή. Όποιο ανάψει, λιώνει.',
          'matches' => 'Για τα λείψανα και το μαντήλι: κάθε κάψιμο καίει ένα κουτί.',
          'spade' => 'Για τα λείψανα: σκάψιμο του τάφου. Δεν φθείρεται.',
          'book' => 'Για την ανάγνωση εξορκισμού. Χάνεται αν πιαστεί όποιος το κρατά.',
          'knife' => 'Για το σίδερο στο προσκέφαλο: ξαπλώνεις μαζί του 2 γύρους σε ένα δωμάτιο. Δεν φθείρεται.',
          'torch' => 'Όσο ο γενικός είναι πεσμένος, όποιος κουβαλά φακό χάνει λογική πιο αργά. Δεν φθείρεται.',
          'salt' => 'Για την παγίδα αλατιού: κάθε προσπάθεια ξοδεύει ένα και πετυχαίνει στο ' . (int)round(ISK_SALT_CHANCE * 100) . '%.'];
          $snames = ['candle' => 'Κεριά', 'matches' => 'Σπίρτα (κουτιά)', 'torch' => 'Φακοί']; ?>
        <div class="t"><b><?= isk_h($snames[$sid] ?? $sname) ?></b><span><?= isk_h($stxt[$sid] ?? '') ?> Έως <?= $smax ?>.</span></div>
        <div class="stepper"><button type="button" class="dm" aria-label="Ένα λιγότερο">−</button><output><?= ISK_DEFENSE_DEFAULT[$sid] ?></output><button type="button" class="dp" aria-label="Ένα ακόμα">+</button></div>
      </div>
      <?php endforeach; ?>
    </div>
    <div class="label" id="namesLabel">Ονόματα παικτών</div>
    <div class="names" id="names" aria-labelledby="namesLabel"></div>
    <div class="note" id="ghostNote" hidden>Πάτησε «Φάντασμα» δίπλα στον παίκτη που θα παίξει το φάντασμα. Γράψε το δικό του όνομα· δεν έχει σχέση με το φάντασμα του παιχνιδιού.</div>
    <div class="rule" id="rule" aria-live="polite"></div>
    <div class="summary" id="summary"></div>
    <button class="measure" id="create">Δημιουργία παρτίδας</button>
  </div>
</div>
<div class="toast" id="toast" role="alert"></div>
<script>
(() => {
  const $ = id => document.getElementById(id);
  const go = code => { try { localStorage.setItem("isk:last", code); } catch (e) {} location.href = "game.php?g=" + code; };
  async function call(body) {
    try {
      const r = await fetch("api.php", {method: "POST", headers: {"Content-Type": "application/json"}, body: JSON.stringify(body)});
      return await r.json();
    } catch (e) { return {ok: false, error: "Δεν υπάρχει σύνδεση με τον server."}; }
  }
  // ---------- new game setup: 1–8 players; with 8, one player must be the ghost; with 1, the app plays it ----------
  const MAX = <?= ISK_MAX_PLAYERS ?>;
  let players = 4, ghostPlayer = false, ghostSeat = null;
  const names = Array(MAX).fill("");
  let mapId = +($("maps").querySelector('[aria-checked="true"]')?.dataset.m || 0);
  $("maps").querySelectorAll(".mchip").forEach(b => b.onclick = () => {
    mapId = +b.dataset.m; $("maps").querySelectorAll(".mchip").forEach(x => x.setAttribute("aria-checked", String(x === b)));
  });
  const ALL_TOOLS = [...$("truck").children].map(b => b.dataset.t);
  const truck = new Set(ALL_TOOLS);
  function renderTruck() {
    [...$("truck").children].forEach(b => b.setAttribute("aria-pressed", String(truck.has(b.dataset.t))));
    const n = truck.size, note = $("truckNote");
    note.className = "note" + (n < ALL_TOOLS.length ? " warn" : "");
    note.textContent = n === 0 ? "Διάλεξε τουλάχιστον ένα εργαλείο."
      : n < ALL_TOOLS.length ? `${n} από ${ALL_TOOLS.length} εργαλεία. Κάποια στοιχεία δεν θα μπορούν να ελεγχθούν σε αυτή την παρτίδα.`
      : "Μόνο αυτά τα εργαλεία θα υπάρχουν σε όλη την παρτίδα.";
  }
  [...$("truck").children].forEach(b => b.onclick = () => { truck.has(b.dataset.t) ? truck.delete(b.dataset.t) : truck.add(b.dataset.t); renderTruck(); $("rule").textContent = ""; });
  renderTruck();
  const PILLS_MAX = <?= ISK_PILLS_MAX ?>;
  let pills = <?= ISK_PILLS_DEFAULT ?>;
  function renderPills() {
    $("pillN").textContent = pills;
    $("pillMinus").disabled = pills <= 0;
    $("pillPlus").disabled = pills >= PILLS_MAX;
  }
  $("pillMinus").onclick = () => { if (pills > 0) { pills--; renderPills(); } };
  $("pillPlus").onclick = () => { if (pills < PILLS_MAX) { pills++; renderPills(); } };
  renderPills();
  const DEF_MAX = <?= ISK_DEFENSE_MAX ?>;
  const defense = <?= json_encode(ISK_DEFENSE_DEFAULT) ?>;
  document.querySelectorAll("#defs .pills, #sups .pills").forEach(row => {
    const k = row.dataset.d, max = +row.dataset.max || DEF_MAX, out = row.querySelector("output"), m = row.querySelector(".dm"), p = row.querySelector(".dp");
    const draw = () => { out.textContent = defense[k]; m.disabled = defense[k] <= 0; p.disabled = defense[k] >= max; };
    m.onclick = () => { if (defense[k] > 0) { defense[k]--; draw(); } };
    p.onclick = () => { if (defense[k] < max) { defense[k]++; draw(); } };
    draw();
  });
  function renderNames() {
    const box = $("names"); box.innerHTML = "";
    for (let i = 0; i < players; i++) {
      const row = document.createElement("div"); row.className = "nrow";
      row.innerHTML = `<span class="n">${i + 1}</span><input maxlength="24" autocomplete="off" aria-label="Όνομα παίκτη ${i + 1}" placeholder="Όνομα παίκτη ${i + 1}">`;
      const inp = row.querySelector("input"); inp.value = names[i];
      inp.oninput = () => { names[i] = inp.value; $("rule").textContent = ""; };
      if (ghostPlayer) {
        const g = document.createElement("button"); g.type = "button"; g.className = "gtog"; g.setAttribute("role", "radio");
        g.textContent = "Φάντασμα"; g.setAttribute("aria-checked", String(ghostSeat === i));
        g.setAttribute("aria-label", `Ο παίκτης ${i + 1} παίζει το φάντασμα`);
        g.onclick = () => { ghostSeat = i; renderNames(); $("rule").textContent = ""; };
        row.appendChild(g);
      }
      box.appendChild(row);
    }
    $("ghostNote").hidden = !ghostPlayer;
  }
  function renderSetup() {
    [...$("counts").children].forEach(b => { const on = +b.dataset.n === players; b.setAttribute("aria-checked", String(on)); b.setAttribute("aria-pressed", String(on)); });
    const forced = players === MAX, solo = players === 1;
    if (forced) ghostPlayer = true;
    if (solo) ghostPlayer = false;
    $("roleAll").disabled = forced;
    $("roleGhost").disabled = solo;
    $("roleAll").setAttribute("aria-checked", String(!ghostPlayer));
    $("roleGhost").setAttribute("aria-checked", String(ghostPlayer));
    $("rule").textContent = forced ? "Με 8 παίκτες, ένας παίζει υποχρεωτικά το φάντασμα."
      : solo ? "Με 1 παίκτη, το φάντασμα το παίζει η εφαρμογή." : "";
    const inv = players - (ghostPlayer ? 1 : 0);
    $("summary").textContent = solo ? "1 παίκτης · το φάντασμα το παίζει η εφαρμογή"
      : `${players} παίκτες · ` + (ghostPlayer ? `${inv === 1 ? "1 ερευνητής" : inv + " ερευνητές"} και 1 φάντασμα` : "όλοι ερευνητές · το φάντασμα το παίζει η εφαρμογή");
    if (!ghostPlayer || (ghostSeat !== null && ghostSeat >= players)) ghostSeat = null;
    renderNames();
  }
  [...$("counts").children].forEach(b => b.onclick = () => { players = +b.dataset.n; renderSetup(); });
  $("roleAll").onclick = () => { if (players < MAX) { ghostPlayer = false; renderSetup(); } };
  $("roleGhost").onclick = () => { if (players > 1) { ghostPlayer = true; renderSetup(); } };
  const openSetup = () => { renderSetup(); document.body.classList.add("open"); setTimeout(() => $("counts").querySelector('[aria-checked="true"]').focus(), 260); };
  const closeSetup = () => { document.body.classList.remove("open"); $("newGame").focus(); };
  $("newGame").onclick = openSetup;
  $("setupClose").onclick = closeSetup; $("scrim").onclick = closeSetup;
  document.addEventListener("keydown", e => { if (e.key === "Escape") closeSetup(); });
  $("create").onclick = async () => {
    const list = names.slice(0, players).map((n, i) => ({name: n.trim().replace(/\s+/g, " "), ghost: ghostPlayer && ghostSeat === i}));
    const empty = list.findIndex(p => !p.name);
    if (empty >= 0) { $("rule").textContent = "Γράψε το όνομα κάθε παίκτη."; $("names").children[empty].querySelector("input").focus(); return; }
    const seen = new Set(); for (const p of list) { const k = p.name.toLowerCase(); if (seen.has(k)) { $("rule").textContent = `Δύο παίκτες έχουν το ίδιο όνομα: ${p.name}.`; return; } seen.add(k); }
    if (ghostPlayer && ghostSeat === null) { $("rule").textContent = "Διάλεξε ποιος παίκτης θα παίζει το φάντασμα."; return; }
    if (!truck.size) { $("rule").textContent = "Βάλε τουλάχιστον ένα εργαλείο στο φορτηγό."; return; }
    $("create").disabled = true; $("create").textContent = "Το φάντασμα διαλέγει σπίτι...";
    if (!mapId) { $("rule").textContent = "Δεν υπάρχει διαθέσιμος χάρτης."; return; }
    const j = await call({action: "create", players: list, ghost_player: ghostPlayer, truck: [...truck], pills, defense, map: mapId});
    if (j.ok) go(j.code);
    else { $("rule").textContent = j.error; $("create").disabled = false; $("create").textContent = "Δημιουργία παρτίδας"; }
  };
  const input = $("code");
  const sync = () => { input.value = input.value.replace(/\D/g, "").slice(0, 6); $("joinBtn").disabled = input.value.length !== 6; };
  input.addEventListener("input", () => { sync(); $("err").textContent = ""; });
  sync();
  $("joinForm").onsubmit = async e => {
    e.preventDefault(); if (input.value.length !== 6) return;
    const j = await call({action: "check", code: input.value});
    if (j.ok) go(j.code); else $("err").textContent = j.error;
  };
  try {
    const last = localStorage.getItem("isk:last");
    if (last) { $("resumeLink").textContent = last; $("resumeLink").href = "game.php?g=" + last; $("resume").style.display = "block"; }
  } catch (e) {}
})();
</script>
</body>
</html>
