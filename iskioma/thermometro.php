<?php
// Ίσκιωμα — Θερμόμετρο.
declare(strict_types=1);
require __DIR__ . '/lib/bootstrap.php';
[$game, $player] = isk_require_player();
$lock = isk_tool_lock($game, $player, 'thermo');

isk_head('Θερμόμετρο', <<<'CSS'
  /* instrument */
  .inst{position:relative;background:var(--surface);border:1px solid var(--line);border-radius:var(--r-sm);padding:18px 18px 16px;display:grid;grid-template-columns:72px 1fr;gap:18px;align-items:center;overflow:hidden;min-height:250px}
  .tube{width:72px;height:216px}
  .tube .glass{fill:#0E161C;stroke:var(--line);stroke-width:1.5}
  .tube .tick{stroke:var(--line);stroke-width:1}
  .tube .tick.major{stroke:var(--ink-muted)}
  .tube .tick.zero{stroke:var(--ecto);stroke-width:1.5}
  .tube text{fill:var(--ink-muted);font:500 9px var(--sans)}
  .tube .zero-t{fill:var(--ecto)}
  #merc,#bulb{transition:fill .6s}
  .readout{display:flex;flex-direction:column;gap:6px;min-width:0}
  .num{font-family:var(--sans);font-weight:500;font-size:64px;line-height:1;letter-spacing:-.02em;font-variant-numeric:tabular-nums;color:var(--ink);white-space:nowrap}
  .num small{font-size:26px;color:var(--ink-muted);margin-left:2px;font-weight:400}
  .num.idle{color:var(--line)}
  .num.cold{color:var(--ecto)}
  .state{font-size:14px;color:var(--ink-muted);min-height:20px}
  .state.cold{color:var(--ecto)}
  .meta{font-size:12px;color:var(--ink-muted);letter-spacing:.04em}

  /* scanning */
  .scan .num{animation:flick .12s steps(2) infinite}
  @keyframes flick{50%{opacity:.55}}
  .dots::after{content:"";animation:dots 1.2s steps(4) infinite}
  @keyframes dots{0%{content:""}25%{content:"."}50%{content:".."}75%{content:"..."}}

  /* frost */
  .frost{position:absolute;inset:0;pointer-events:none;opacity:0;transition:opacity 1.2s ease;
    background:radial-gradient(120% 90% at 50% 50%, transparent 55%, rgba(140,201,182,.18) 100%)}
  .frost svg{position:absolute;width:120px;height:120px;opacity:.55}
  .frost .tl{top:-14px;left:-14px}
  .frost .br{bottom:-14px;right:-14px;transform:rotate(180deg)}
  .inst.freezing{border-color:rgba(140,201,182,.55)}
  .inst.freezing .frost{opacity:1}

CSS, false);
isk_tool_header($game, 'Θερμόμετρο', $player, $lock);
isk_position('Πού στέκεσαι');
?>
  <button class="measure" id="measure" disabled>Μέτρηση θερμοκρασίας</button>

  <section class="inst" id="inst" aria-live="polite">
    <svg class="tube" id="tube" viewBox="0 0 72 216" aria-hidden="true"></svg>
    <div class="readout">
      <div class="num idle" id="num">--,-<small>°C</small></div>
      <div class="state" id="state">Έτοιμο για μέτρηση</div>
      <div class="meta" id="meta"></div>
    </div>
    <div class="frost" aria-hidden="true">
      <svg class="tl" viewBox="0 0 120 120"><g stroke="#8CC9B6" stroke-width="1.2" fill="none" stroke-linecap="round"><path d="M10 10 L70 70 M30 10 L38 32 M10 30 L32 38 M50 30 L56 50 M30 50 L50 56 M14 52 L30 46 M52 14 L46 30"/><circle cx="70" cy="70" r="2"/></g></svg>
      <svg class="br" viewBox="0 0 120 120"><g stroke="#8CC9B6" stroke-width="1.2" fill="none" stroke-linecap="round"><path d="M10 10 L70 70 M30 10 L38 32 M10 30 L32 38 M50 30 L56 50 M30 50 L50 56 M14 52 L30 46 M52 14 L46 30"/><circle cx="70" cy="70" r="2"/></g></svg>
    </div>
  </section>

<?php
isk_history('Προηγούμενες μετρήσεις', 'Καμία μέτρηση ακόμα.');
isk_foot($game, <<<'JS'
(() => {
  const $ = ISK.$, btn = $("measure"), num = $("num"), state = $("state"), meta = $("meta"), inst = $("inst");
  let busy = false;
  const P = ISK.position({onChange: () => { resetReadout(); update(); }});
  const H = ISK.history(h => `<li><span class="c">${h.code}</span><span class="r">${h.room}</span><span class="t ${h.t < 0 ? "cold" : ""}">${fmt(h.t)}°C</span></li>`);
  function update() { btn.disabled = ISK.cfg.ended || busy || !P.valid(); }

  // ---------- thermometer drawing ----------
  const TMIN = -10, TMAX = 30, TOP = 14, BOT = 170;
  const yOf = t => BOT - (Math.max(TMIN, Math.min(TMAX, t)) - TMIN) / (TMAX - TMIN) * (BOT - TOP);
  (function drawTube() {
    let h = `<rect class="glass" x="22" y="6" width="16" height="178" rx="8"/>
             <circle class="glass" cx="30" cy="194" r="16"/>
             <rect id="merc" x="26" y="${yOf(TMIN)}" width="8" height="${BOT - yOf(TMIN) + 14}" rx="4" fill="#2A3B48"/>
             <circle id="bulb" cx="30" cy="194" r="11" fill="#2A3B48"/>`;
    for (let t = TMIN; t <= TMAX; t += 2) {
      const y = yOf(t), major = t % 10 === 0;
      h += `<line class="tick ${t === 0 ? "zero" : major ? "major" : ""}" x1="42" x2="${major || t === 0 ? 52 : 47}" y1="${y}" y2="${y}"/>`;
      if (major) h += `<text x="56" y="${y + 3}" class="${t === 0 ? "zero-t" : ""}">${t}°</text>`;
    }
    $("tube").innerHTML = h;
  })();
  function setMercury(t, color) {
    const y = yOf(t), merc = $("merc"), bulb = $("bulb");
    merc.setAttribute("y", y); merc.setAttribute("height", BOT - y + 14);
    merc.setAttribute("fill", color); bulb.setAttribute("fill", color);
  }
  const colorFor = t => t < 0 ? "#8CC9B6" : t < 8 ? "#8FA3A0" : "#A9CBDC";
  const fmt = t => (Math.round(t * 10) / 10).toFixed(1).replace(".", ",").replace("-0,0", "0,0");

  // ---------- measuring ----------
  btn.onclick = async () => {
    if (busy) return;
    busy = true; update();
    const code = P.cell(), a = P.area();
    inst.classList.remove("freezing"); inst.classList.add("scan");
    num.className = "num"; state.className = "state";
    state.innerHTML = '<span class="dots">Μέτρηση</span>'; meta.textContent = code + " · " + a.name;
    let t;
    try { t = (await ISK.api("measure", {tool: "thermo", cell: code})).temp; }
    catch (e) { inst.classList.remove("scan"); resetReadout(); busy = false; update(); return; }
    const start = performance.now(), dur = 2400;
    (function tick(now) {
      const p = Math.min(1, (now - start) / dur);
      const shown = t + (1 - p) * Math.sin(now / 90) * 6 + (1 - p) * (Math.random() - .5) * 4;
      setMercury(shown, colorFor(shown));
      num.innerHTML = fmt(shown) + "<small>°C</small>";
      if (p < 1) return requestAnimationFrame(tick);
      inst.classList.remove("scan");
      setMercury(t, colorFor(t));
      num.innerHTML = fmt(t) + "<small>°C</small>";
      const cold = t < 0;
      num.classList.toggle("cold", cold); state.classList.toggle("cold", cold);
      state.textContent = cold ? "Κάτω από το μηδέν. Η ανάσα σου αχνίζει." : t < 10 ? "Κρύο ρεύμα." : "Τίποτα ασυνήθιστο.";
      if (cold) { inst.classList.add("freezing"); navigator.vibrate?.([60, 40, 60]); }
      H.add({code, room: a.name, t});
      busy = false; update();
    })(start);
  };

  function resetReadout() {
    if (busy) return;
    inst.classList.remove("freezing");
    num.className = "num idle"; num.innerHTML = "--,-<small>°C</small>";
    state.className = "state"; state.textContent = P.valid() ? "Πάτησε «Μέτρηση»." : "Έτοιμο για μέτρηση";
    meta.textContent = ""; setMercury(TMIN, "#2A3B48");
  }
  setMercury(TMIN, "#2A3B48");
  update();
})();
JS, ['locked' => (bool)$lock]);
