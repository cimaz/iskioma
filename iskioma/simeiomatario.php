<?php
// Ίσκιωμα — Σημειωματάριο. Το αφήνεις σε ένα κουτάκι και γυρνάς αργότερα να δεις αν έγραψε κάτι το φάντασμα.
declare(strict_types=1);
require __DIR__ . '/lib/bootstrap.php';
[$game, $player] = isk_require_player();
$lock = isk_tool_lock($game, $player, 'notebook');

isk_head('Σημειωματάριο', <<<'CSS'

  .measure{width:100%;border:0;border-radius:var(--r-sm);background:var(--moon);color:var(--on-moon);font-weight:600;font-size:17px;letter-spacing:.02em;height:56px;display:flex;align-items:center;justify-content:center;gap:10px}
  .measure:disabled{opacity:.35;cursor:not-allowed}
  .measure.alt{background:transparent;color:var(--ink);border:1px solid var(--line)}
  .acts{display:flex;flex-direction:column;gap:8px}

  .state{background:var(--surface);border:1px solid var(--line);border-radius:var(--r-sm);padding:12px 14px;font-size:14px;color:var(--ink-muted);line-height:1.5}
  .state b{color:var(--ink);font-weight:500}

  /* the notebook */
  .book{position:relative;margin:4px auto 0;width:min(84vw,320px);aspect-ratio:3/4;border-radius:4px 10px 10px 4px;
      background:repeating-linear-gradient(180deg,transparent 0 27px,rgba(90,110,140,.35) 27px 28px),linear-gradient(180deg,#E9E1CE,#D9CFB6);
      box-shadow:inset 22px 0 0 -18px rgba(150,60,50,.55), 0 16px 34px rgba(0,0,0,.55), 6px 6px 0 -2px #BFB399;
      overflow:hidden;transition:filter .6s}
  .book::before{content:"";position:absolute;left:30px;top:0;bottom:0;width:1px;background:rgba(170,70,60,.45)}
  .book.away{filter:brightness(.35) grayscale(.6)}
  .ink{position:absolute;left:44px;right:16px;top:70px;font-family:"Brush Script MT","Segoe Script",cursive,var(--serif);font-size:30px;line-height:1.2;color:#2A1C14;
      transform:rotate(-4deg);opacity:0;filter:blur(.3px);letter-spacing:.04em;word-break:break-word}
  .ink.show{animation:ink 2.4s ease-out forwards}
  .ink.name{font-size:38px;color:#4A1410}
  @keyframes ink{0%{opacity:0;clip-path:inset(0 100% 0 0)}100%{opacity:.92;clip-path:inset(0 0 0 0)}}
  .blank{position:absolute;inset:0;display:flex;align-items:center;justify-content:center;text-align:center;padding:30px 30px 30px 50px;
      color:rgba(60,50,40,.55);font-family:var(--serif);font-style:italic;font-size:16px}
  .status{font-size:15px;color:var(--ink-muted);min-height:22px;text-align:center}
  .status.found{color:#9FDCC8}
  .hist .t.found{color:#9FDCC8}
  [hidden]{display:none !important}
CSS, false);
isk_tool_header($game, 'Σημειωματάριο', $player, $lock);
isk_position('Πού στέκεσαι');
?>
  <div class="state" id="state"></div>
  <div class="acts">
    <button class="measure" id="place" disabled>Άφησέ το εδώ</button>
    <button class="measure" id="read" disabled>Άνοιξέ το</button>
    <button class="measure alt" id="take" disabled>Μάζεψέ το</button>
  </div>

  <section aria-live="polite">
    <div class="book" id="book">
      <div class="ink" id="ink"></div>
      <div class="blank" id="blank">Το σημειωματάριο είναι κλειστό.</div>
    </div>
  </section>
  <div class="status" id="status"></div>

<?php
isk_history('Προηγούμενες φορές', 'Δεν το έχεις ανοίξει ακόμα.');
isk_foot($game, <<<'JS'
(() => {
  const $ = ISK.$, C = ISK.cfg;
  let nb = C.nb, busy = false;
  const P = ISK.position({onChange: () => { reset(); update(); }});
  const HIST = ISK.history(h => `<li><span class="c">${h.code}</span><span class="r">${h.room}</span><span class="t ${h.text ? 'found' : ''}">${h.text ? '«' + h.text + '»' : 'Λευκές σελίδες'}</span></li>`);
  const esc = s => String(s).replace(/[&<>"]/g, c => ({"&":"&amp;","<":"&lt;",">":"&gt;",'"':"&quot;"}[c]));

  // Το ίδιο δωμάτιο με το σημειωματάριο;
  const sameRoom = () => { if (!nb.cell || !P.valid()) return false; const m = nb.cell.match(/^([A-Z])(\d+)$/), a = ISK.areaAt(ISK.COLS.indexOf(m[1]), +m[2]); return a && P.area() && a.name === P.area().name; };

  function update() {
    const off = C.ended || C.locked || busy;
    $("place").hidden = !!nb.cell; $("read").hidden = $("take").hidden = !nb.cell;
    $("place").disabled = off || !P.valid();
    $("read").disabled = $("take").disabled = off || !sameRoom();
    $("state").innerHTML = nb.cell
      ? `Το άφησες στο <b>${esc(nb.cell)}</b> · ${esc(nb.room)}. ${sameRoom() ? "Είσαι στο ίδιο δωμάτιο: μπορείς να το ανοίξεις ή να το μαζέψεις." : "Για να το ανοίξεις, πήγαινε στο ίδιο δωμάτιο."}`
      : `Το σημειωματάριο είναι μαζί σου. Άφησέ το σε ένα κουτάκι και βάλε εκεί το πούλι του. Αν το φάντασμα βρίσκεται σε εκείνο το δωμάτιο, στην επόμενη σειρά του μπορεί να γράψει κάτι.`;
    $("book").classList.toggle("away", !!nb.cell && !sameRoom());
  }
  function reset() { if (busy) return; $("ink").className = "ink"; $("ink").textContent = ""; $("blank").hidden = false; $("blank").textContent = nb.cell ? "Το σημειωματάριο είναι κλειστό." : "Το σημειωματάριο είναι μαζί σου."; $("status").textContent = ""; $("status").className = "status"; }

  async function act(op) {
    if (busy) return; busy = true; update();
    let j; try { j = await ISK.api("notebook", {op, cell: P.cell()}); } catch (e) { busy = false; update(); return; }
    nb = j.state;
    if (op === "place") { reset(); ISK.toast("Το σημειωματάριο έμεινε στο " + nb.cell + ". Βάλε εκεί το πούλι του."); }
    if (op === "take") { reset(); ISK.toast("Το μάζεψες."); }
    if (op === "read") {
      $("blank").hidden = true; $("ink").className = "ink"; void $("ink").offsetWidth;
      if (j.text) {
        $("ink").textContent = j.text; $("ink").classList.add("show");
        if (/^[Α-ΩΆ-Ώ][α-ωά-ώ]+$/.test(j.text)) $("ink").classList.add("name");
        $("status").className = "status found"; $("status").textContent = "Κάποιος έγραψε στις σελίδες.";
        navigator.vibrate?.([40, 80, 160]);
      } else {
        $("blank").hidden = false; $("blank").textContent = "Λευκές σελίδες.";
        $("status").textContent = "Τίποτα. Ίσως δεν πέρασε ακόμα η σειρά του φαντάσματος, ή δεν είναι εδώ.";
      }
      HIST.add({code: nb.cell, room: nb.room, text: j.text});
    }
    busy = false; update();
  }
  $("place").onclick = () => act("place");
  $("read").onclick = () => act("read");
  $("take").onclick = () => { if (confirm("Να μαζέψεις το σημειωματάριο; Ό,τι γράφτηκε σβήνεται.")) act("take"); };
  reset(); update();
})();
JS, ['locked' => (bool)$lock, 'nb' => isk_notebook_state($player)]);
