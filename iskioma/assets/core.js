// Ίσκιωμα — κοινός κώδικας για όλα τα εργαλεία: χάρτης, κλήσεις στον server, επιλογή θέσης, ιστορικό.
window.ISK = (() => {
  const cfg = window.ISK_CFG || {};
  if (cfg.locked) cfg.ended = true;   // ο παίκτης δεν κουβαλά αυτό το εργαλείο: όλα μένουν ανενεργά
  const map = cfg.map || {cols: "", rows: 0, areas: [], blocked: [], cells: {}};
  const COLS = map.cols.split("");
  const AREAS = map.areas;
  const CELLS = map.cells || {};          // «H13» → θέση του χώρου στη λίστα AREAS
  const BLOCKED = new Set(map.blocked);
  const $ = id => document.getElementById(id);

  function areaAt(c, r) {
    if (c === null || r === null) return null;
    if (BLOCKED.has(COLS[c] + r)) return null;
    const i = CELLS[COLS[c] + r];
    return i === undefined ? null : AREAS[i];
  }

  // ---------- server ----------
  async function api(action, data = {}) {
    let j;
    try {
      const res = await fetch("api.php", {method: "POST", headers: {"Content-Type": "application/json"},
        body: JSON.stringify(Object.assign({action, code: cfg.code}, data))});
      j = await res.json();
    } catch (e) {
      j = {ok: false, error: "Δεν υπάρχει σύνδεση με τον server. Έλεγξε το ίντερνετ και δοκίμασε ξανά."};
    }
    if (!j.ok) { toast(j.error || "Κάτι πήγε στραβά."); throw new Error(j.error); }
    return j;
  }
  let toastT = 0;
  function toast(msg) {
    const t = $("toast"); if (!t) return;
    t.textContent = msg; t.classList.add("show");
    clearTimeout(toastT); toastT = setTimeout(() => t.classList.remove("show"), 4200);
  }

  // ---------- position (shared between tools of the same game) ----------
  const POS_KEY = "isk:pos:" + cfg.code;
  function position({onChange = () => {}} = {}) {
    let col = null, row = null;
    try { const p = JSON.parse(localStorage.getItem(POS_KEY) || "null"); if (p) { col = p.col; row = p.row; } } catch (e) {}
    const app = document.body, vCol = $("vCol"), vRow = $("vRow"), where = $("where");

    function save() { try { localStorage.setItem(POS_KEY, JSON.stringify({col, row})); } catch (e) {} }
    function render() {
      vCol.textContent = col === null ? "–" : COLS[col]; vCol.classList.toggle("empty", col === null);
      vRow.textContent = row === null ? "–" : row;     vRow.classList.toggle("empty", row === null);
      where.classList.remove("bad");
      if (col === null || row === null) { where.textContent = "Διάλεξε στήλη και σειρά από το ταμπλό."; return; }
      const code = COLS[col] + row, a = areaAt(col, row);
      if (BLOCKED.has(code)) { where.textContent = `Στο ${code} υπάρχει εμπόδιο. Εκεί δεν μπορείς να σταθείς.`; where.classList.add("bad"); }
      else if (!a) { where.textContent = `Το ${code} είναι εκτός χάρτη. Εκεί δεν μπορείς να σταθείς.`; where.classList.add("bad"); }
      else where.innerHTML = `<b>${a.name}</b> · ${a.floor}`;
    }
    function openSheet(m) {
      const keys = $("keys"); keys.innerHTML = "";
      $("sheetTitle").textContent = m === "col" ? "Στήλη" : "Σειρά";
      keys.className = "grid " + (m === "col" ? "cols" : "rows");
      const items = m === "col" ? COLS.map((L, i) => [i, L]) : Array.from({length: map.rows}, (_, i) => [i + 1, String(i + 1)]);
      items.forEach(([val, lab]) => {
        const b = document.createElement("button"); b.className = "key"; b.textContent = lab;
        b.setAttribute("aria-pressed", String((m === "col" ? col : row) === val));
        const other = m === "col" ? row : col;
        if (other !== null && !(m === "col" ? areaAt(val, row) : areaAt(col, val))) b.classList.add("dim");
        b.onclick = () => {
          if (m === "col") col = val; else row = val;
          save(); closeSheet(); render(); onChange();
          if (m === "col" && row === null) setTimeout(() => openSheet("row"), 220);
        };
        keys.appendChild(b);
      });
      $("segCol").setAttribute("aria-expanded", String(m === "col"));
      $("segRow").setAttribute("aria-expanded", String(m === "row"));
      app.classList.add("open");
      setTimeout(() => (keys.querySelector('[aria-pressed="true"]') || keys.firstChild).focus(), 260);
    }
    function closeSheet() {
      app.classList.remove("open");
      $("segCol").setAttribute("aria-expanded", "false"); $("segRow").setAttribute("aria-expanded", "false");
    }
    $("segCol").onclick = () => openSheet("col");
    $("segRow").onclick = () => openSheet("row");
    $("scrim").onclick = closeSheet; $("sheetClose").onclick = closeSheet;
    document.addEventListener("keydown", e => { if (e.key === "Escape") closeSheet(); });
    render();
    return {
      get col() { return col; }, get row() { return row; },
      cell: () => (col === null || row === null) ? null : COLS[col] + row,
      area: () => areaAt(col, row),
      valid: () => !!areaAt(col, row),
    };
  }

  // ---------- per-tool history on this phone ----------
  function history(render) {
    const list = $("histList"), empty = list.dataset.empty, items = [];
    function draw() { list.innerHTML = items.length ? items.map(render).join("") : `<li class="empty">${empty}</li>`; }
    $("clear").onclick = () => { items.length = 0; draw(); };
    return { add(item) { items.unshift(item); if (items.length > 8) items.pop(); draw(); } };
  }

  // ---------- το φάντασμα της εφαρμογής και η κάρτα του κυνηγιού ----------
  // Ίδια κάρτα στη σελίδα της παρτίδας και στην οθόνη τραπεζιού. update(feed) με την απάντηση του «feed».
  function ghostPanel(el, {onAction = () => {}, ghost = false} = {}) {
    if (!el) return {update() {}};
    const esc = s => String(s).replace(/[&<>"]/g, c => ({"&":"&amp;","<":"&lt;",">":"&gt;",'"':"&quot;"}[c]));
    let st = null, last = "", busy = false;   // null: το πρώτο update σχεδιάζει πάντα
    const run = async (action, msg) => {
      if (busy) return; busy = true;
      try {
        const j = await api(action);
        if (j.hunt === true || j.card) { last = ""; if (navigator.vibrate) navigator.vibrate([200, 100, 200, 100, 400]); }
        if (action === "hunt_try") last = j.hit ? "" : `Το κυνήγι δεν ξεκίνησε (πιθανότητα ${Math.round(j.chance * 100)}%). Οι ερευνητές δεν βλέπουν τίποτα.`;
        if (msg) toast(msg);
        onAction(j);
      } catch (e) {}
      busy = false; render();
    };
    const roundLine = h => `<p class="hn"><b>Γύρος ${Math.min(h.round || 1, h.rounds)} από ${h.rounds}.</b> Η εφαρμογή μετρά τους γύρους και κλείνει το κυνήγι μόνη της. Αν πιάσει κάποιον, το κυνήγι τελειώνει αμέσως.</p>`;
    function render() {
      const h = st.hunt;
      el.hidden = !st.auto && !h && !ghost;
      if (el.hidden) return;
      const off = st.ended || st.paused || !st.myTurn;
      el.classList.toggle("hunting", !!h);
      // Με παίκτη-φάντασμα οι ερευνητές βλέπουν μόνο ότι γίνεται κυνήγι· τα υπόλοιπα τα ξέρει εκείνος.
      if (h && h.limited) {
        el.innerHTML = `<h2>Κυνήγι ${h.n}</h2><p>Το φάντασμα επιτίθεται. Κινείστε και κάνετε μία ενέργεια όπως πάντα· τα εργαλεία λειτουργούν κανονικά. Όποιον πιάσει, ρίχνει τη λογική του και πάει το πιόνι του στην Είσοδο.</p>
          ${roundLine(h)}<p class="hn">Στην Είσοδο το φάντασμα δεν μπαίνει: όποιος φτάσει εκεί είναι ασφαλής.</p>`;
        return;
      }
      if (ghost && !h) {   // σελίδα του παίκτη-φαντάσματος, εκτός κυνηγιού
        const g = st.g || {}, pc = Math.round((g.huntChance || 0) * 100);
        el.innerHTML = `<h2>Κυνήγι</h2>
          <div class="hc"><div><span class="label">Πιθανότητα</span><b>${pc}%</b><small>από τη λογική τους και τον θυμό σου</small></div></div>
          <p>Μία απόπειρα σε κάθε σειρά σου. Η εφαρμογή ρίχνει: όσο πέφτει η λογική των ερευνητών και όσο θυμώνεις, τόσο πιο πιθανό να ξεκινήσει. Αν δεν ξεκινήσει, οι ερευνητές δεν το μαθαίνουν.</p>
          <button class="measure doscare" data-a="hunt_try" ${off || !g.canHunt ? "disabled" : ""}>Δοκίμασε κυνήγι</button>
          <div class="gres" aria-live="polite">${esc(last || (!st.myTurn ? "Περίμενε τη σειρά σου." : g.canHunt ? "" : g.huntBlock || ""))}</div>`;
        el.querySelector('[data-a="hunt_try"]').onclick = () => run("hunt_try");
        return;
      }
      el.innerHTML = h
        ? `<h2>Κυνήγι ${h.n}</h2>
           <div class="hc"><div><span class="label">Εμφανίζεται</span><b>${esc(h.start)}</b><small>${esc(h.area)}</small></div>
           <div><span class="label">Κίνηση</span><b>${h.speed === null ? "–" : "έως " + h.speed}</b><small>${h.speed === null ? "δεν βγαίνει" : "κουτάκια ανά γύρο, χωρίς ζάρι"}</small></div>
           <div><span class="label">Διαρκεί</span><b>${h.rounds}</b><small>γύρους</small></div></div>
           <p><b>${h.walls ? "Περνά μέσα από τοίχους." : "Κινείται μόνο από πόρτες."}</b> ${h.walls ? "Πηγαίνει στον στόχο με τη συντομότερη διαδρομή, ακόμη και μέσα από τοίχους." : "Οι τοίχοι το σταματούν: η διαδρομή του περνά από πόρτες και ανοίγματα."} Πιάνει μόνο όποιον φτάσει στο ίδιο κουτάκι.</p>
           <p><b>Στόχος.</b> ${esc(h.target)}</p>
           ${roundLine(h)}
           <p class="hn">${ghost ? "Βάλε το πιόνι σου στο κουτάκι εμφάνισης και κινήσου στη σειρά σου, στο τέλος κάθε γύρου· μπορείς να σταματήσεις πριν εξαντλήσεις την ταχύτητα." : "Βάλτε το πιόνι του φαντάσματος στο κουτάκι εμφάνισης και κινήστε το στη σειρά του, όλη την ταχύτητα ή μέχρι να φτάσει τον στόχο."} Στο τέλος του κυνηγιού το πιόνι βγαίνει από το ταμπλό. Στην Είσοδο δεν μπαίνει ποτέ: όποιος φτάσει εκεί είναι ασφαλής.</p>`
        : `<h2>Το φάντασμα</h2>
           <p>Σε αυτή την παρτίδα το φάντασμα το παίζει η εφαρμογή. Παίζει μόνο του, μόλις ο τελευταίος ερευνητής πατήσει «Επόμενος»: δοκιμάζει να ξεκινήσει κυνήγι (πιο πιθανό όσο πέφτει η λογική σας και όσο θυμώνει) και, αν δεν ξεκινήσει, διαλέγει τρόμαγμα από το δωμάτιό του και τις θέσεις σας.</p>
           <div class="gres" aria-live="polite">${st.msg ? "<b>Τελευταία φορά:</b> " + esc(st.msg) : "Δεν έχει παίξει ακόμα."}</div>`;
    }
    return {update(j) {
      const n = {auto: !!j.autoGhost, hunt: j.hunt || null, ended: !!j.ended, paused: !!j.sanity?.paused, g: j.ghost || null,
        myTurn: ghost ? !!(j.turn && j.turn.mine) : true, msg: (j.turn && j.turn.ghostMsg) || ""};
      if (ghost && n.g?.canHunt && st && !st.g?.canHunt) last = "";   // νέα σειρά: καθαρό αποτέλεσμα
      if (JSON.stringify(n) !== JSON.stringify(st)) { st = n; render(); }
    }};
  }

  return {cfg, COLS, AREAS, areaAt, api, toast, position, history, ghostPanel, $};
})();
