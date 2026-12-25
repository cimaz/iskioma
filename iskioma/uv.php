<?php
// Ίσκιωμα — Φακός UV.
declare(strict_types=1);
require __DIR__ . '/lib/bootstrap.php';
[$game, $player] = isk_require_player();
$lock = isk_tool_lock($game, $player, 'uv');

isk_head('Φακός UV', <<<'CSS'

  /* surface tabs */
  .tabs{display:grid;grid-template-columns:1fr 1fr;gap:6px;background:var(--surface);border:1px solid var(--line);border-radius:var(--r-sm);padding:4px}
  .tab{height:40px;border:0;border-radius:2px;background:transparent;color:var(--ink-muted);font-weight:500;font-size:15px}
  .tab[aria-selected="true"]{background:var(--surface-raised);color:var(--ink);box-shadow:inset 0 0 0 1px var(--line)}
  .tab:disabled{opacity:.4;cursor:not-allowed}

  /* viewport */
  .view{--x:50%;--y:50%;--r:90px;position:relative;aspect-ratio:3/4;border-radius:var(--r-sm);overflow:hidden;border:1px solid var(--line);background:#09080B;touch-action:none;user-select:none;-webkit-user-select:none;cursor:crosshair}
  .view.disabled{cursor:default}
  .surf{position:absolute;inset:0}
  /* door */
  .door{inset:6% 10%;border-radius:3px;background:
      repeating-linear-gradient(90deg, rgba(0,0,0,.18) 0 2px, transparent 2px 23px),
      linear-gradient(180deg,#3A2E25,#30261F);box-shadow:inset 0 0 0 6px #241C16}
  .door .panel{position:absolute;left:12%;right:12%;border:3px solid #121A20;box-shadow:inset 0 0 0 2px #33291F;border-radius:2px}
  .door .p1{top:7%;height:36%} .door .p2{top:53%;height:40%}
  .door .knob{position:absolute;right:9%;top:50%;width:22px;height:22px;border-radius:50%;background:radial-gradient(circle at 35% 35%,#6A7882,#3A3022);box-shadow:0 0 0 3px #121A20}
  .door .plate{position:absolute;right:7.5%;top:44%;width:30px;height:70px;border-radius:4px;background:#26323A;box-shadow:inset 0 0 0 1px #34424C}
  /* window */
  .win{inset:6% 8%;background:#2E261F;border-radius:3px;padding:14px;display:grid;grid-template-columns:1fr 1fr;grid-template-rows:1fr 1fr 1fr;gap:10px}
  .win i{display:block;border-radius:2px;background:
      linear-gradient(135deg, rgba(140,201,182,.07) 0 30%, transparent 31% 46%, rgba(140,201,182,.05) 47% 55%, transparent 56%),
      linear-gradient(180deg,#1C272B,#162024);box-shadow:inset 0 0 0 1px #3A3028}
  .win .sill{position:absolute;left:-4%;right:-4%;bottom:-3%;height:4%;background:#2A221C;border-radius:2px}

  .moon{position:absolute;inset:0;background:linear-gradient(160deg,rgba(140,201,182,.06),rgba(0,0,0,.35));pointer-events:none}
  .prints{position:absolute;inset:0;pointer-events:none;opacity:0;
      -webkit-mask-image:radial-gradient(circle var(--r) at var(--x) var(--y),#000 35%,transparent 100%);
              mask-image:radial-gradient(circle var(--r) at var(--x) var(--y),#000 35%,transparent 100%)}
  .prints svg{position:absolute;overflow:visible;filter:drop-shadow(0 0 4px rgba(159,220,200,.85)) drop-shadow(0 0 10px rgba(159,220,200,.35))}
  .uv .prints{opacity:1}
  .dark{position:absolute;inset:0;pointer-events:none;background:rgba(3,6,10,.45);transition:background .3s}
  .uv .dark{background:radial-gradient(circle calc(var(--r)*1.15) at var(--x) var(--y),transparent 0,rgba(3,6,10,.78) 100%)}
  .beam{position:absolute;inset:0;pointer-events:none;opacity:0;mix-blend-mode:screen;transition:opacity .2s;
      background:radial-gradient(circle var(--r) at var(--x) var(--y),rgba(140,95,255,.62),rgba(100,55,220,.28) 55%,transparent 100%)}
  .uv .beam{opacity:1;animation:hum 3s ease-in-out infinite}
  @keyframes hum{50%{filter:brightness(1.12)}}
  .hint{position:absolute;left:0;right:0;bottom:14px;text-align:center;font-size:13px;color:var(--ink-muted);pointer-events:none;text-shadow:0 1px 3px #000}
  .found .view{border-color:rgba(159,220,200,.55)}

  .bar{display:flex;gap:10px;align-items:center}
  .uvbtn{flex:1;height:56px;border:0;border-radius:var(--r-sm);background:#5B36B8;color:#F1ECFF;font-weight:600;font-size:17px;letter-spacing:.02em;display:flex;align-items:center;justify-content:center;gap:10px}
  .uvbtn:disabled{opacity:.35;cursor:not-allowed}
  .uvbtn.on{background:#1C2A36;color:#CBB8FF;box-shadow:inset 0 0 0 1px #5B36B8}
  .batt{width:64px;height:28px;border:2px solid var(--line);border-radius:4px;position:relative;padding:2px}
  .batt::after{content:"";position:absolute;right:-6px;top:8px;width:4px;height:8px;background:var(--line);border-radius:0 2px 2px 0}
  .batt b{display:block;height:100%;width:100%;background:#8CC9B6;border-radius:1px;transform-origin:left;transition:background .3s}
  .batt b.low{background:#C23A3A}
  .status{font-size:15px;color:var(--ink-muted);min-height:22px}
  .status.found{color:#9FDCC8}
  .hist .t.found{color:#9FDCC8}
CSS, false);
isk_tool_header($game, 'Φακός UV', $player, $lock);
isk_position('Πού στέκεσαι');
?>
  <div class="tabs" role="tablist" aria-label="Επιφάνεια">
    <button class="tab" role="tab" id="tabDoor" aria-selected="true">Πόρτα</button>
    <button class="tab" role="tab" id="tabWin" aria-selected="false">Παράθυρο</button>
  </div>

  <div id="viewWrap">
    <div class="view disabled" id="view" tabindex="0" aria-label="Επιφάνεια για έλεγχο με φως UV. Σύρε το δάχτυλο ή χρησιμοποίησε τα βελάκια.">
      <div class="surf" id="surf"></div>
      <div class="moon"></div>
      <div class="dark"></div>
      <div class="beam"></div>
      <div class="prints" id="prints"></div>
      <div class="hint" id="hint">Διάλεξε θέση για να ξεκινήσεις</div>
    </div>
  </div>

  <div class="bar">
    <button class="uvbtn" id="uvbtn" disabled>Άναψε τον φακό UV</button>
    <div class="batt" aria-label="Μπαταρία"><b id="batt"></b></div>
  </div>
  <div class="status" id="status" aria-live="polite"></div>

<?php
isk_history('Προηγούμενοι έλεγχοι', 'Κανένας έλεγχος ακόμα.');
isk_foot($game, <<<'JS'
(() => {
  const $ = ISK.$, app = document.body;
  const view = $("view"), printsEl = $("prints"), hint = $("hint"), uvbtn = $("uvbtn"), batt = $("batt"), status = $("status");
  let surface = "door", uvOn = false, found = false, checked = false, starting = false;
  const P = ISK.position({onChange: () => { resetReadout(); update(); }});
  const H = ISK.history(h => `<li><span class="c">${h.code}</span><span class="r">${h.room} · ${h.surf}</span><span class="t ${h.ok ? "found" : ""}">${h.ok ? "Αποτυπώματα" : "Τίποτα"}</span></li>`);
  function update() {
    const off = ISK.cfg.ended || !P.valid();
    uvbtn.disabled = off || starting; view.classList.toggle("disabled", off);
    if (!uvOn) hint.textContent = off ? "Διάλεξε θέση για να ξεκινήσεις" : "Άναψε τον φακό και σύρε το δάχτυλο πάνω στην επιφάνεια";
  }

  // ---------- surfaces ----------
  function drawSurface() {
    $("surf").innerHTML = surface === "door"
      ? '<div class="surf door"><div class="panel p1"></div><div class="panel p2"></div><div class="plate"></div><div class="knob"></div></div>'
      : '<div class="surf win"><i></i><i></i><i></i><i></i><i></i><i></i><div class="sill"></div></div>';
    $("tabDoor").setAttribute("aria-selected", String(surface === "door"));
    $("tabWin").setAttribute("aria-selected", String(surface === "win"));
  }

  // ---------- prints ----------
  let spots = [];
  const GLOW = "#9FDCC8";
  function hand(rot, s) {
    const f = [[-15, -30, 5, 11], [-6, -36, 5.5, 13], [3, -37, 5.5, 13.5], [12, -32, 5, 12], [20, -14, 4.5, 10]];
    return `<g transform="rotate(${rot}) scale(${s})" fill="${GLOW}" opacity=".85" filter="url(#smear)">
      <ellipse cx="0" cy="0" rx="16" ry="19"/>${f.map(([x, y, rx, ry], i) => `<ellipse cx="${x}" cy="${y}" rx="${rx}" ry="${ry}" transform="rotate(${[-14, -5, 3, 12, 38][i]} ${x} ${y})"/>`).join("")}</g>`;
  }
  function finger(rot, s = 1) {
    let g = `<g transform="rotate(${rot}) scale(${s})" fill="none" stroke="${GLOW}" stroke-width="1.1" opacity=".9">`;
    for (let i = 1; i <= 6; i++) g += `<ellipse cx="0" cy="0" rx="${i * 1.6}" ry="${i * 2.2}" stroke-dasharray="${4 + i} ${1.5 + i * .3}"/>`;
    return g + "</g>";
  }
  function placePrints(present) {
    printsEl.innerHTML = ""; spots = [];
    if (!present) return;
    const defs = '<defs><filter id="smear"><feGaussianBlur stdDeviation="0.8"/></filter></defs>';
    const add = (x, y, inner, size) => {
      const el = document.createElementNS("http://www.w3.org/2000/svg", "svg");
      el.setAttribute("width", size); el.setAttribute("height", size); el.setAttribute("viewBox", `${-size / 2} ${-size / 2} ${size} ${size}`);
      el.style.left = `calc(${x}% - ${size / 2}px)`; el.style.top = `calc(${y}% - ${size / 2}px)`;
      el.innerHTML = defs + inner; printsEl.appendChild(el); spots.push({x, y});
    };
    const R = (a, b) => a + Math.random() * (b - a);
    if (surface === "door") {
      add(R(68, 76), R(44, 54), hand(R(-20, 15), R(1.5, 1.8)), 170);
      add(R(80, 86), R(36, 44), finger(R(0, 40), 1.6), 60);
      add(R(25, 55), R(62, 80), hand(R(-30, 30), R(1.3, 1.6)), 170);
      add(R(30, 50), R(15, 35), finger(R(-30, 30), 1.6), 60);
    } else {
      add(R(25, 40), R(20, 35), hand(R(-25, 10), R(1.5, 1.8)), 170);
      add(R(60, 75), R(45, 60), hand(R(-10, 30), R(1.3, 1.6)), 170);
      add(R(55, 70), R(18, 28), finger(R(0, 60), 1.6), 60);
      add(R(30, 45), R(70, 82), finger(R(-40, 10), 1.6), 60);
    }
  }

  // ---------- light ----------
  let lx = 50, ly = 50;
  function setLight(x, y) {
    lx = Math.max(0, Math.min(100, x)); ly = Math.max(0, Math.min(100, y));
    view.style.setProperty("--x", lx + "%"); view.style.setProperty("--y", ly + "%");
    if (uvOn && !found) {
      const rect = view.getBoundingClientRect(), rr = 90;
      for (const s of spots) {
        if (Math.hypot((s.x - lx) / 100 * rect.width, (s.y - ly) / 100 * rect.height) < rr * .75) { onFound(); break; }
      }
    }
  }
  function fromEvent(e) { const r = view.getBoundingClientRect(); setLight((e.clientX - r.left) / r.width * 100, (e.clientY - r.top) / r.height * 100); }
  view.addEventListener("pointerdown", e => { if (!uvOn) return; view.setPointerCapture(e.pointerId); fromEvent(e); });
  view.addEventListener("pointermove", e => { if (!uvOn) return; if (e.pointerType === "mouse" || e.buttons) fromEvent(e); });
  view.addEventListener("keydown", e => {
    if (!uvOn) return; const k = {ArrowLeft: [-4, 0], ArrowRight: [4, 0], ArrowUp: [0, -4], ArrowDown: [0, 4]}[e.key];
    if (k) { e.preventDefault(); setLight(lx + k[0], ly + k[1]); }
  });

  // ---------- battery & UV ----------
  const DUR = 12000; let t0 = 0, raf = 0, cur = null;
  async function uvStart() {
    if (uvOn) return uvStop(false);
    starting = true; update();
    let present;
    try { present = (await ISK.api("measure", {tool: "uv", cell: P.cell(), surface})).prints; }
    catch (e) { starting = false; update(); return; }
    starting = false; cur = {code: P.cell(), room: P.area().name, surface};
    uvOn = true; found = false; checked = true;
    app.classList.remove("found"); view.classList.add("uv"); uvbtn.classList.add("on"); uvbtn.textContent = "Σβήσε τον φακό";
    hint.textContent = "Σύρε το φως πάνω στην επιφάνεια";
    status.className = "status"; status.textContent = "Ψάχνεις στο φως των υπεριωδών...";
    placePrints(present); setLight(lx, ly); navigator.vibrate?.(20); update();
    t0 = performance.now();
    (function tick(now) {
      const left = Math.max(0, 1 - (now - t0) / DUR);
      batt.style.transform = `scaleX(${left})`; batt.classList.toggle("low", left < .25);
      if (left <= 0) return uvStop(true);
      raf = requestAnimationFrame(tick);
    })(t0);
  }
  function uvStop(empty) {
    cancelAnimationFrame(raf);
    uvOn = false; view.classList.remove("uv"); uvbtn.classList.remove("on"); uvbtn.textContent = "Άναψε ξανά τον φακό";
    batt.style.transform = "scaleX(1)"; batt.classList.remove("low");
    hint.textContent = empty ? "Η μπαταρία άδειασε" : "Ο φακός είναι σβηστός";
    if (!found && checked) {
      status.className = "status"; status.textContent = `Δεν βρήκες αποτυπώματα ${cur.surface === "door" ? "στην πόρτα" : "στο παράθυρο"}.`;
      log(false);
    }
    checked = false;
  }
  function onFound() {
    found = true; app.classList.add("found");
    status.className = "status found"; status.textContent = `Αποτυπώματα. Κάτι άγγιξε ${cur.surface === "door" ? "την πόρτα" : "το παράθυρο"}.`;
    navigator.vibrate?.([60, 40, 120]); log(true);
  }
  function log(ok) {
    H.add({code: cur.code, room: cur.room, surf: cur.surface === "door" ? "Πόρτα" : "Παράθυρο", ok});
    ISK.api("log", {tool: "uv", cell: cur.code, surface: cur.surface, found: ok}).catch(() => {});
  }
  uvbtn.onclick = uvStart;

  function resetReadout() {
    if (uvOn) uvStop(false);
    app.classList.remove("found"); status.className = "status"; status.textContent = ""; printsEl.innerHTML = ""; uvbtn.textContent = "Άναψε τον φακό UV";
  }
  function setSurface(s) { if (uvOn) uvStop(false); surface = s; drawSurface(); resetReadout(); update(); }
  $("tabDoor").onclick = () => setSurface("door");
  $("tabWin").onclick = () => setSurface("win");

  drawSurface();
  update();
})();
JS, ['locked' => (bool)$lock]);
