<?php
// Ίσκιωμα — Άμυνες στο κυνήγι: θυμίαμα, αγιασμός, σταυρός, συσκευή παρεμβολών. Ένα εργαλείο ανά άμυνα (?d=…).
declare(strict_types=1);
require __DIR__ . '/lib/bootstrap.php';
[$game, $player] = isk_require_player();
$item = (string)($_GET['d'] ?? '');
if (!isset(ISK_DEFENSE_ITEMS[$item])) { header('Location: game.php?g=' . urlencode($game['code'])); exit; }
[$itemName, , $consumable] = ISK_DEFENSE_ITEMS[$item];
$def = isk_player_defense($player);
$lock = isk_paused($game) && !$game['ended_at'] ? 'Η παρτίδα είναι σε παύση. Όταν συνεχίσει από την οθόνη τραπεζιού, ανανέωσε τη σελίδα.'
    : ($player['role'] !== 'investigator' ? 'Παίζεις το φάντασμα. Οι άμυνες είναι των ερευνητών.'
    : ($def[$item] < 1 ? 'Δεν κουβαλάς ' . mb_strtolower($itemName) . '. Πάρε από το φορτηγό, στην Είσοδο, με το «Αλλαγή εξοπλισμού».' : null));

$icons = [
    'incense' => '<path d="M8 21h8M10 21l-1-6h6l-1 6"/><path d="M12 15V9"/><path d="M12 7c-1.5-1.5 1.5-2.5 0-4M15 8c-1-1 1-2 0-3"/>',
    'holy'    => '<path d="M12 3c3 4 5 7 5 10a5 5 0 0 1-10 0c0-3 2-6 5-10z"/><path d="M12 11v5M9.5 13.5h5"/>',
    'cross'   => '<path d="M12 3v18M7 8h10"/>',
    'jammer'  => '<rect x="5" y="9" width="14" height="11" rx="2"/><path d="M9 9V5M15 9l2-4"/><path d="M9 14h6M9 17h3"/>',
];

isk_head($itemName, <<<'CSS'
  .chips{display:flex;gap:6px;flex-wrap:wrap}
  .chip{display:flex;align-items:center;gap:6px;padding:7px 10px;border:1px solid var(--line);border-radius:var(--r-sm);background:var(--surface);font-size:13px;color:var(--ink-muted);text-decoration:none}
  .chip svg{width:18px;height:18px;fill:none;stroke:currentColor;stroke-width:1.6;stroke-linecap:round;stroke-linejoin:round}
  .chip[aria-current="page"]{border-color:var(--moon);color:var(--ink);box-shadow:inset 0 0 0 1px var(--moon)}

  .inst{position:relative;background:var(--surface);border:1px solid var(--line);border-radius:var(--r-sm);padding:22px 18px 18px;display:flex;flex-direction:column;align-items:center;gap:12px;overflow:hidden;min-height:300px;transition:border-color .4s, box-shadow .4s}
  .relic{position:relative;width:150px;height:150px;display:flex;align-items:center;justify-content:center}
  .relic::before{content:"";position:absolute;inset:0;border-radius:50%;border:1px solid var(--line);background:radial-gradient(circle at 50% 45%, rgba(46,74,90,.55), transparent 70%)}
  .relic svg{position:relative;width:84px;height:84px;fill:none;stroke:var(--moon);stroke-width:1.3;stroke-linecap:round;stroke-linejoin:round;transition:stroke .4s, opacity .4s, filter .4s}
  .relic.dim svg{stroke:var(--line)}
  .count{font:400 15px var(--sans);color:var(--ink-muted);text-align:center}
  .count b{color:var(--ink);font-weight:500}
  .count .off{color:var(--danger)}
  .hunt{font:600 12px var(--sans);letter-spacing:.1em;text-transform:uppercase;padding:6px 10px;border-radius:var(--r-round);border:1px solid var(--line);color:var(--ink-muted)}
  .hunt.on{border-color:var(--danger);color:var(--danger);box-shadow:var(--glow-danger)}
  .result{font:400 20px/1.3 var(--serif);text-align:center;min-height:52px;color:var(--ink)}
  .result small{display:block;font:400 13px var(--sans);color:var(--ink-muted);margin-top:4px}
  .note{font-size:13px;color:var(--ink-muted);line-height:1.5}

  /* αποτελέσματα */
  .inst.works{border-color:var(--moon);box-shadow:0 0 30px rgba(169,203,220,.3)}
  .inst.works .relic svg{filter:drop-shadow(0 0 10px rgba(228,241,248,.9));stroke:var(--halo)}
  .inst.enrage{border-color:var(--danger);box-shadow:var(--glow-hunt)}
  .inst.enrage .relic svg{stroke:var(--danger)}
  .inst.enrage .relic{animation:shake .45s ease 2}
  .inst.none .relic svg{opacity:.35}
  @keyframes shake{0%,100%{transform:none}25%{transform:translateX(-6px) rotate(-3deg)}75%{transform:translateX(6px) rotate(3deg)}}

  /* η χρήση: καπνός, σταγόνες, φλόγα, παράσιτα */
  .fx{position:absolute;inset:0;pointer-events:none}
  .fx i{position:absolute;left:50%;top:50%;border-radius:50%;opacity:0}
  .using.incense .fx i{width:26px;height:26px;background:radial-gradient(circle, rgba(220,230,234,.35), transparent 70%);animation:smoke 1.8s ease-out forwards}
  .using.holy .fx i{width:6px;height:9px;border-radius:50% 50% 50% 50%/60% 60% 40% 40%;background:var(--moon);animation:drop 1.2s ease-in forwards}
  .using.cross .fx i{width:120px;height:120px;margin:-60px 0 0 -60px;background:radial-gradient(circle, rgba(227,120,111,.45), rgba(233,196,106,.15) 45%, transparent 70%);animation:burn 1.6s ease-out forwards}
  .using.jammer .fx i{width:150px;height:150px;margin:-75px 0 0 -75px;border:1px solid var(--moon);animation:wave 1.2s ease-out forwards}
  @keyframes smoke{0%{opacity:.9;transform:translate(-50%,-10px) scale(.6)}100%{opacity:0;transform:translate(calc(-50% + var(--x)),-110px) scale(2.6)}}
  @keyframes drop{0%{opacity:1;transform:translate(var(--x),-70px)}100%{opacity:0;transform:translate(calc(var(--x) * 2),60px)}}
  @keyframes burn{0%{opacity:0;transform:scale(.4)}40%{opacity:1}100%{opacity:0;transform:scale(1.4)}}
  @keyframes wave{0%{opacity:.9;transform:scale(.3)}100%{opacity:0;transform:scale(1.5)}}
  @media (prefers-reduced-motion: reduce){ .fx{display:none} .inst.enrage .relic{animation:none} }
CSS, false);
isk_tool_header($game, $itemName, $player, $game['ended_at'] ? null : $lock);
?>
  <nav class="chips" aria-label="Οι άμυνές σου">
  <?php foreach (ISK_DEFENSE_ITEMS as $k => [$n]): if ($def[$k] < 1 && $k !== $item) continue; ?>
    <a class="chip" href="amyna.php?g=<?= isk_h($game['code']) ?>&amp;d=<?= isk_h($k) ?>" <?= $k === $item ? 'aria-current="page"' : '' ?>><svg viewBox="0 0 24 24" aria-hidden="true"><?= $icons[$k] ?></svg><?= isk_h($n) ?></a>
  <?php endforeach; ?>
  </nav>

  <?php isk_position('Πού στέκεσαι'); ?>

  <section class="inst <?= isk_h($item) ?>" id="inst" aria-live="polite">
    <div class="hunt" id="hunt">Δεν γίνεται κυνήγι</div>
    <div class="relic" id="relic"><svg viewBox="0 0 24 24" aria-hidden="true"><?= $icons[$item] ?></svg><div class="fx" id="fx"></div></div>
    <div class="count" id="count"></div>
    <div class="result" id="result"></div>
  </section>

  <button class="measure" id="use" disabled>Χρήση: <?= isk_h(mb_strtolower($itemName)) ?></button>
  <p class="note">Μόνο στο κυνήγι και μόνο αν το φάντασμα είναι <b>στο ίδιο δωμάτιο</b> με σένα: ως η ενέργεια του γύρου σου, ή τη στιγμή που σε πιάνει. Αν το διώχνει, τελειώνει το κυνήγι, αλλά δεν πιάνει πάντα. <?= $consumable ? 'Μετά τη χρήση ' . mb_strtolower(ISK_DEFENSE_ITEMS[$item][1]) . '.' : 'Μετά τη χρήση ξεφορτίζει· φορτίζει μόλις δηλώσεις θέση στην Είσοδο, στο φορτηγό.' ?></p>

<?php
isk_history('Προηγούμενες χρήσεις', 'Δεν την έχεις χρησιμοποιήσει ακόμα.');
isk_foot($game, <<<'JS'
(() => {
  const C = ISK.cfg, $ = ISK.$, ITEM = C.item, NAME = C.itemName, CONS = C.consumable;
  let me = C.me, hunting = !!C.hunting, busy = false, def = C.def;
  const H = ISK.history(h => `<li><span class="c">${h.time}</span><span class="r">${h.where}</span><span class="t">${h.text}</span></li>`);
  const P = ISK.position({onChange: () => { if (P.cell() && !C.ended) ISK.api("pos", {cell: P.cell()}).then(j => { setMe(j.players); }).catch(() => {}); }});
  const ready = () => CONS ? def[ITEM] : def.jammer - def.jam_empty;
  function setMe(players) { const p = players && players.find(x => x.id === me); if (p) { def = p.defense; render(); } }
  function render() {
    const n = def[ITEM] || 0, r = ready();
    $("count").innerHTML = n < 1 ? "Δεν κουβαλάς πια."
      : CONS ? `Κουβαλάς <b>${n}</b>`
      : `${n === 1 ? "Μία συσκευή" : n + " συσκευές"} · ${r > 0 ? `<b>${r === n ? "φορτισμέν" + (n === 1 ? "η" : "ες") : r + " φορτισμένες"}</b>` : '<span class="off">ξεφόρτιστη · πήγαινε στο φορτηγό</span>'}`;
    $("relic").classList.toggle("dim", r < 1);
    $("hunt").textContent = hunting ? "Κυνήγι σε εξέλιξη" : "Δεν γίνεται κυνήγι · οι άμυνες δουλεύουν μόνο στο κυνήγι";
    $("hunt").classList.toggle("on", hunting);
    $("use").disabled = C.ended || C.locked || busy || !hunting || r < 1;
  }
  function fx() {
    const box = $("fx"); box.innerHTML = "";
    const k = ITEM === "incense" ? 6 : ITEM === "holy" ? 9 : 1;
    for (let i = 0; i < k; i++) { const e = document.createElement("i"); e.style.setProperty("--x", (Math.random() * 60 - 30) + "px"); e.style.animationDelay = (i * .12) + "s"; box.appendChild(e); }
    $("inst").classList.add("using"); setTimeout(() => $("inst").classList.remove("using"), 2200);
  }
  $("use").onclick = async () => {
    if (busy) return; busy = true; render();
    $("inst").classList.remove("works", "enrage", "none"); $("result").innerHTML = "";
    fx();
    try {
      const j = await ISK.api("defend", {item: ITEM});
      setMe(j.players);
      setTimeout(() => {
        $("inst").classList.add(j.effect);
        $("result").innerHTML = `${j.text}<small>${j.after}</small>`;
        if (navigator.vibrate) navigator.vibrate(j.effect === "works" ? [60] : j.effect === "enrage" ? [200, 80, 200] : [40]);
        const a = P.area(); H.add({time: new Date().toTimeString().slice(0, 5), where: a ? a.name : "–", text: j.effect === "works" ? "Υποχώρησε" : j.effect === "enrage" ? "Εξαγριώθηκε" : "Τίποτα"});
        if (j.effect === "works") hunting = false;
        busy = false; render();
      }, 900);
    } catch (e) { busy = false; render(); }
  };
  async function poll() {
    try { const j = await ISK.api("feed"); hunting = !!j.hunt; if (j.ended) C.ended = true; setMe(j.players); } catch (e) {}
  }
  render(); poll();
  setInterval(() => { if (!document.hidden && !busy) poll(); }, 4000);
})();
JS, [
    'me' => (int)$player['id'], 'item' => $item, 'itemName' => $itemName, 'consumable' => $consumable,
    'def' => $def, 'hunting' => (bool)$game['hunt_card'], 'locked' => (bool)$lock,
]);
