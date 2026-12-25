<?php
// Ίσκιωμα — Μετρητής EMF.
declare(strict_types=1);
require __DIR__ . '/lib/bootstrap.php';
[$game, $player] = isk_require_player();
$lock = isk_tool_lock($game, $player, 'emf');

isk_head('Μετρητής EMF', <<<'CSS'
  /* instrument */
  .inst{position:relative;background:var(--surface);border:1px solid var(--line);border-radius:var(--r-sm);padding:18px 18px 16px;display:grid;grid-template-columns:72px 1fr;gap:18px;align-items:center;overflow:hidden;min-height:250px}
  .readout{display:flex;flex-direction:column;gap:6px;min-width:0}
  /* EMF meter */
  .inst{grid-template-columns:1fr;min-height:0;gap:16px}
  .meter{background:#0E161C;border:1px solid var(--line);border-radius:14px;padding:16px 14px 12px}
  .leds{display:grid;grid-template-columns:repeat(5,1fr);gap:8px}
  .led{height:38px;border-radius:6px;background:#1E1B23;border:1px solid var(--line);transition:background .12s, box-shadow .12s, border-color .12s}
  .led.on{border-color:transparent}
  .led[data-l="1"].on{background:#8CC9B6;box-shadow:0 0 14px rgba(140,201,182,.45)}
  .led[data-l="2"].on{background:#8FB08A;box-shadow:0 0 14px rgba(143,176,138,.45)}
  .led[data-l="3"].on{background:#A9CBDC;box-shadow:0 0 16px rgba(169,203,220,.5)}
  .led[data-l="4"].on{background:#C9783C;box-shadow:0 0 18px rgba(201,120,60,.55)}
  .led[data-l="5"].on{background:#C23A3A;box-shadow:0 0 24px rgba(194,58,58,.75)}
  .scale{display:grid;grid-template-columns:repeat(5,1fr);gap:8px;margin-top:6px;text-align:center;font-size:12px;color:var(--ink-muted);font-variant-numeric:tabular-nums}
  .grill{display:flex;gap:5px;justify-content:center;margin-top:12px}
  .grill i{width:22px;height:3px;border-radius:2px;background:var(--line)}
  .readout{display:flex;flex-direction:row;align-items:center;gap:16px}
  .lvl{font-family:var(--sans);font-weight:500;font-size:56px;line-height:1;font-variant-numeric:tabular-nums;display:flex;flex-direction:column;align-items:flex-start;min-width:92px}
  .lvl small{font-size:11px;color:var(--ink-muted);font-weight:600;letter-spacing:.08em;text-transform:uppercase;margin-bottom:4px}
  .lvl.idle{color:var(--line)}
  .lvl.hot{color:#E3786F}
  .txt{display:flex;flex-direction:column;gap:4px;min-width:0;flex:1}
  .state{font-size:15px;color:var(--ink-muted)}
  .state.hot{color:#E3786F}
  .meta{font-size:12px;color:var(--ink-muted);letter-spacing:.04em}
  .inst.five{border-color:rgba(194,58,58,.6);animation:pulse 1.4s ease-in-out 3}
  @keyframes pulse{50%{box-shadow:inset 0 0 40px rgba(194,58,58,.25)}}
  .hist .t.hot{color:#E3786F}
  .scan .lvl{animation:flick .12s steps(2) infinite}
  @keyframes flick{50%{opacity:.55}}
  .dots::after{content:"";animation:dots 1.2s steps(4) infinite}
  @keyframes dots{0%{content:""}25%{content:"."}50%{content:".."}75%{content:"..."}}
CSS, false);
isk_tool_header($game, 'Μετρητής EMF', $player, $lock);
isk_position('Πού στέκεσαι');
?>
  <button class="measure" id="measure" disabled>Μέτρηση πεδίου</button>

  <section class="inst" id="inst" aria-live="polite">
    <div class="meter" aria-hidden="true">
      <div class="leds" id="leds"><div class="led" data-l="1"></div><div class="led" data-l="2"></div><div class="led" data-l="3"></div><div class="led" data-l="4"></div><div class="led" data-l="5"></div></div>
      <div class="scale"><span>1</span><span>2</span><span>3</span><span>4</span><span>5</span></div>
      <div class="grill"><i></i><i></i><i></i><i></i><i></i></div>
    </div>
    <div class="readout">
      <div class="lvl idle" id="num"><small>Επίπεδο</small>–</div>
      <div class="txt">
        <div class="state" id="state">Έτοιμο για μέτρηση</div>
        <div class="meta" id="meta"></div>
      </div>
    </div>
  </section>

<?php
isk_history('Προηγούμενες μετρήσεις', 'Καμία μέτρηση ακόμα.');
isk_foot($game, <<<'JS'
(() => {
  const $ = ISK.$, btn = $("measure"), num = $("num"), state = $("state"), meta = $("meta"), inst = $("inst");
  let busy = false;
  const P = ISK.position({onChange: () => { resetReadout(); update(); }});
  const H = ISK.history(h => `<li><span class="c">${h.code}</span><span class="r">${h.room}</span><span class="t ${h.L === 5 ? "hot" : ""}">EMF ${h.L}</span></li>`);
  function update() { btn.disabled = ISK.cfg.ended || busy || !P.valid(); }

  const leds = [...document.querySelectorAll(".led")];
  function setLeds(n) { leds.forEach((l, i) => l.classList.toggle("on", i < n)); }
  let ctx = null;
  function blip(level) {
    try {
      ctx = ctx || new (window.AudioContext || window.webkitAudioContext)();
      const o = ctx.createOscillator(), g = ctx.createGain();
      o.type = "square"; o.frequency.value = 320 + level * 140;
      g.gain.setValueAtTime(0.0001, ctx.currentTime); g.gain.exponentialRampToValueAtTime(0.03 + level * 0.012, ctx.currentTime + 0.01);
      g.gain.exponentialRampToValueAtTime(0.0001, ctx.currentTime + 0.09);
      o.connect(g).connect(ctx.destination); o.start(); o.stop(ctx.currentTime + 0.1);
    } catch (e) {}
  }
  const TEXT = {1: "Ηρεμία. Μόνο ο θόρυβος του σπιτιού.", 2: "Μια αδύναμη διαταραχή.", 3: "Κάτι κινήθηκε εδώ πρόσφατα.", 4: "Έντονη δραστηριότητα. Είναι κοντά.", 5: "Επίπεδο 5. Είναι εδώ, μέσα στο δωμάτιο."};

  btn.onclick = async () => {
    if (busy) return;
    busy = true; update();
    try { ctx = ctx || new (window.AudioContext || window.webkitAudioContext)(); ctx.resume?.(); } catch (e) {}
    const code = P.cell(), a = P.area();
    inst.classList.remove("five"); inst.classList.add("scan");
    num.className = "lvl"; state.className = "state";
    state.innerHTML = '<span class="dots">Σάρωση πεδίου</span>'; meta.textContent = code + " · " + a.name;
    let L;
    try { L = (await ISK.api("measure", {tool: "emf", cell: code})).level; }
    catch (e) { inst.classList.remove("scan"); resetReadout(); busy = false; update(); return; }
    const start = performance.now(), dur = 2600; let last = 0;
    (function tick(now) {
      const p = Math.min(1, (now - start) / dur);
      if (now - last > 110) {
        last = now;
        const n = Math.max(1, Math.min(5, Math.round(L * p + (1 - p) * (1 + Math.random() * 3.5) + (Math.random() - .5) * (1 - p) * 2)));
        setLeds(n); num.innerHTML = "<small>Επίπεδο</small>" + n; blip(n);
      }
      if (p < 1) return requestAnimationFrame(tick);
      inst.classList.remove("scan");
      setLeds(L); num.innerHTML = "<small>Επίπεδο</small>" + L;
      const hot = L === 5;
      num.classList.toggle("hot", hot); state.classList.toggle("hot", hot);
      state.textContent = TEXT[L];
      if (hot) { inst.classList.add("five"); navigator.vibrate?.([80, 50, 80, 50, 160]); [0, 140, 280].forEach(t => setTimeout(() => blip(5), t)); }
      H.add({code, room: a.name, L});
      busy = false; update();
    })(start);
  };

  function resetReadout() {
    if (busy) return;
    inst.classList.remove("five");
    num.className = "lvl idle"; num.innerHTML = "<small>Επίπεδο</small>–";
    state.className = "state"; state.textContent = P.valid() ? "Πάτησε «Μέτρηση»." : "Έτοιμο για μέτρηση";
    meta.textContent = ""; setLeds(0);
  }
  setLeds(0);
  update();
})();
JS, ['locked' => (bool)$lock]);
