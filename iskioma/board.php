<?php
// Ίσκιωμα — οθόνη τραπεζιού: γενική εικόνα της παρτίδας για ένα tablet στο τραπέζι.
// Δεν χρειάζεται παίκτη· μόνο διαβάζει. Ιδανικά σε landscape, αλλά προσαρμόζεται σε κάθε οθόνη.
declare(strict_types=1);
require __DIR__ . '/lib/bootstrap.php';
$game = isk_require_game();
$code = $game['code'];
$breaker = isk_breaker_info();

isk_head('Τραπέζι ' . $code, <<<CSS
  .app{max-width:none;padding:max(14px,env(safe-area-inset-top)) max(18px,env(safe-area-inset-right)) calc(14px + env(safe-area-inset-bottom)) max(18px,env(safe-area-inset-left));gap:14px;min-height:100dvh}
  .bar{display:flex;align-items:center;gap:14px;flex-wrap:wrap;border-bottom:1px solid var(--line);padding-bottom:10px}
  .bar svg{width:24px;height:34px;flex:none}
  .bar h1{margin:0;font:400 22px/1 var(--serif);letter-spacing:.16em;text-transform:uppercase}
  .bar .code{font-variant-numeric:tabular-nums;letter-spacing:.14em;color:var(--ink-muted);font-size:14px}
  .bar .sp{flex:1}
  .bar button,.bar a{border:1px solid var(--line);background:var(--surface);border-radius:var(--r-round);padding:7px 14px;font-size:13px;color:var(--ink);text-decoration:none}
  .layout{display:grid;gap:14px;grid-template-columns:1fr;flex:1;min-height:0}
  @media (min-width:900px){ .layout{grid-template-columns:minmax(260px,1fr) minmax(340px,1.6fr) minmax(260px,1.1fr)} }
  @media (min-width:640px) and (max-width:899px){ .layout{grid-template-columns:1fr 1fr} .log{grid-column:1/-1} }
  .col{display:flex;flex-direction:column;gap:14px;min-width:0}
  .panel{background:var(--surface);border:1px solid var(--line);border-radius:var(--r-sm);padding:16px 18px;display:flex;flex-direction:column;gap:8px}
  .panel .label{margin-bottom:2px}
  .big{font:400 clamp(46px,6.4vw,84px)/1 var(--serif);font-variant-numeric:tabular-nums;letter-spacing:.01em}
  .big small{font-size:.38em;color:var(--ink-muted)}
  .muted{font-size:14px;color:var(--ink-muted);line-height:1.45}
  .meter{height:10px;border-radius:5px;background:var(--surface-raised);border:1px solid var(--line);overflow:hidden}
  .meter i{display:block;height:100%;background:var(--moon);transition:width .9s linear}
  .low .meter i{background:#E3786F}
  .low .big,.low .sv{color:#E3786F}
  /* power */
  .power .state{display:flex;align-items:center;gap:12px;font:400 clamp(26px,3vw,36px)/1.1 var(--serif)}
  .power .dot{width:16px;height:16px;border-radius:50%;background:#9FDCC8;box-shadow:0 0 14px rgba(159,220,200,.6);flex:none}
  .power.off{border-color:#E3786F;background:linear-gradient(180deg,rgba(227,120,111,.16),var(--surface))}
  .power.off .dot{background:#E3786F;box-shadow:0 0 16px rgba(227,120,111,.8);animation:blink 1.2s steps(2) infinite}
  .power.off .state{color:#E3786F}
  @keyframes blink{50%{opacity:.25}}
  body.blackout{background:#03060a}
  body.blackout .panel:not(.power){filter:brightness(.72)}
  /* hunt */
  .hunt .roll{font:400 clamp(28px,3.4vw,40px)/1 var(--serif)}
  .hunt.warn{border-color:rgba(169,203,220,.7)}
  .hunt.warn .roll{color:var(--moon)}
  /* turn */
  .turn .who{font:400 clamp(34px,4.4vw,58px)/1.05 var(--serif)}
  .turn.ghostt{border-color:rgba(227,120,111,.6)}
  .turn.ghostt .who{color:#E3786F}
  .turn .force{align-self:flex-start;font-size:13px;padding:6px 12px;border:1px solid var(--line);border-radius:var(--r-sm);background:transparent;color:var(--ink-muted)}
  .pl.cur{border-color:var(--moon);box-shadow:var(--glow-moon)}
  .pl.spirit{opacity:.55}
  /* players */
  .players{display:grid;gap:12px;grid-template-columns:repeat(auto-fill,minmax(220px,1fr))}
  .pl{background:var(--surface);border:1px solid var(--line);border-radius:var(--r-sm);padding:14px 16px;display:flex;flex-direction:column;gap:8px}
  .pl .top2{display:flex;justify-content:space-between;align-items:baseline;gap:8px}
  .pl .nm{font:400 22px/1.1 var(--serif);overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
  .pl .sv{font:400 34px/1 var(--serif);font-variant-numeric:tabular-nums}
  .pl .tools{font-size:13px;color:var(--ink-muted)}
  .pl .flag{font-size:12px;font-weight:600;letter-spacing:.06em;text-transform:uppercase;color:var(--ink-muted)}
  .pl.panic{border-color:#E3786F}
  .pl.panic .flag{color:#E3786F}
  .pl.ghost{border-color:rgba(227,120,111,.45)}
  .pl.ghost .nm{color:#E3786F}
  .pl.hit{animation:hit .9s ease-out}
  @keyframes hit{0%{box-shadow:0 0 0 0 rgba(227,120,111,.9);background:rgba(227,120,111,.25)}100%{box-shadow:0 0 0 18px rgba(227,120,111,0)}}
  /* log */
  .log{min-height:0}
  .log ol{list-style:none;margin:0;padding:0;overflow:auto;max-height:calc(100dvh - 170px)}
  .log li{display:grid;grid-template-columns:44px 1fr auto;gap:10px;align-items:baseline;padding:9px 0;border-bottom:1px solid var(--line);font-size:14px}
  .log .tm{color:var(--ink-muted);font-size:12px;font-variant-numeric:tabular-nums}
  .log small{display:block;color:var(--ink-muted);font-size:12px;margin-top:2px}
  .log .r{font-weight:500;text-align:right;font-variant-numeric:tabular-nums}
  .log .found,.log .plus{color:#9FDCC8}
  .log .minus,.log .gx{color:#E3786F}
  .log .empty{display:block;color:var(--ink-muted);font-style:italic;font-family:var(--serif)}
  .result{border-color:var(--moon);text-align:center;padding:clamp(24px,4vw,48px) 24px;display:flex;flex-direction:column;align-items:center;gap:10px;
    background:radial-gradient(ellipse 70% 90% at 50% 0%, rgba(46,74,90,.6), transparent 70%), var(--surface)}
  .result.win{border-color:var(--ecto);box-shadow:0 0 40px rgba(140,201,182,.18)}
  .result.lose{border-color:var(--danger);box-shadow:var(--glow-hunt)}
  .result .verdict{font:400 clamp(40px,6vw,84px)/1 var(--serif);letter-spacing:.04em}
  .result.win .verdict{color:#9FDCC8}.result.lose .verdict{color:var(--danger)}
  .result .why{font:400 clamp(18px,2vw,26px)/1.3 var(--serif);color:var(--ink)}
  .result .ghostname{font:400 clamp(28px,3.4vw,44px)/1.1 var(--serif);margin-top:8px}
  .result .stats{display:flex;gap:clamp(18px,4vw,56px);justify-content:center;margin-top:10px}
  .result .stats b{display:block;font:400 clamp(28px,3vw,40px)/1 var(--serif);font-variant-numeric:tabular-nums}
  .result .stats span{font-size:12px;letter-spacing:.1em;text-transform:uppercase;color:var(--ink-muted)}
  .result .ev{display:flex;gap:8px;flex-wrap:wrap;justify-content:center}
  .result .ev span{border:1px solid var(--line);border-radius:var(--r-round);padding:5px 12px;font-size:14px;color:var(--ink-muted)}
  .result .orn{width:min(260px,60%);color:var(--stone);opacity:.85}
  [hidden]{display:none !important}
  .bar .pausebtn{background:var(--moon);color:var(--on-moon);border-color:var(--moon);font-weight:600;padding:9px 22px;font-size:15px;box-shadow:var(--glow-moon)}
  .bar #snd[aria-pressed="true"],.bar #mus[aria-pressed="true"]{border-color:var(--moon);color:var(--moon)}
  .bar #snd.ask{border-color:var(--moon);animation:sndask 1.6s ease-in-out infinite}
  @keyframes sndask{50%{box-shadow:0 0 0 4px rgba(169,203,220,.18)}}
  .bar .pausebtn[aria-pressed="true"]{background:var(--danger);border-color:var(--danger);color:#1a0b0a;box-shadow:var(--glow-danger)}
  body.paused #clock{color:var(--moon);animation:blink 1.6s steps(2) infinite}
  body.paused .pl,body.paused .log{opacity:.55}
  .sheet,.scrim{display:none}
CSS);
?>
  <header class="bar">
    <?= ISK_MARK_SVG ?>
    <h1>Ίσκιωμα</h1>
    <span class="code">ΠΑΡΤΙΔΑ <?= isk_h($code) ?> · <?= isk_h(isk_setup_text($game)) ?></span>
    <span class="sp"></span>
    <button id="pause" class="pausebtn" aria-pressed="false">Παύση</button>
    <button id="snd" class="ask" aria-pressed="false">Ενεργοποίηση ήχων</button>
    <button id="mus" aria-pressed="false" hidden>Μουσική</button>
    <button id="fs">Πλήρης οθόνη</button>
    <a href="game.php?g=<?= isk_h($code) ?>">Σελίδα παρτίδας</a>
  </header>

  <section class="panel result" id="result" hidden></section>

  <div class="layout">
    <div class="col">
      <section class="panel turn" id="turnPanel" aria-live="polite">
        <div class="label" id="turnRound">Γύρος 1</div>
        <div class="who" id="turnWho">–</div>
        <div class="muted" id="turnNote"></div>
        <button class="force" id="turnForce">Επόμενος (αν κάποιος ξέχασε)</button>
      </section>
      <section class="panel">
        <div class="label" id="clockLabel">Χρόνος παιχνιδιού</div>
        <div class="big" id="clock">0:00</div>
        <div class="muted" id="rate"></div>
      </section>
      <section class="panel power" id="power">
        <div class="label">Γενικός</div>
        <div class="state"><span class="dot"></span><span id="powerState">Ανοιχτός</span></div>
        <div class="muted" id="powerNote">Τα φώτα του σπιτιού δουλεύουν.</div>
      </section>
      <section class="panel" id="teamPanel">
        <div class="label">Λογική ομάδας</div>
        <div class="big" id="team">–<small> / 10</small></div>
        <div class="meter"><i id="teamBar" style="width:100%"></i></div>
        <div class="muted">Μέσος όρος των ερευνητών.</div>
      </section>
    </div>

    <div class="col">
      <div class="label">Παίκτες</div>
      <div class="players" id="players"></div>
      <section class="panel ghostpanel" id="autoGhost" aria-live="polite" hidden style="margin-top:14px"></section>
    </div>

    <section class="panel log">
      <div class="label">Ημερολόγιο</div>
      <ol id="log"><li class="empty">Τίποτα ακόμα.</li></ol>
    </section>
  </div>
<?php
$toolNames = array_map(fn($t) => $t[0], ISK_TOOLS);
isk_foot($game, <<<'JS'
(() => {
  const C = ISK.cfg, $ = ISK.$, CODE = C.code;
  const esc = s => String(s).replace(/[&<>"]/g, c => ({"&":"&amp;","<":"&lt;",">":"&gt;",'"':"&quot;"}[c]));
  const fmt = v => v.toFixed(2).replace(".", ",");
  const D = sec => { const m = Math.max(0, sec) / 60; return C.drain[0] * m + C.drain[1] / 2 * m * m; };
  let S = C.sanity, skew = S.now - Date.now() / 1000, players = C.players, ended = C.ended, lastScare = 0;

  const nowT = () => S.frozen ? S.now : Date.now() / 1000 + skew;
  const gameEl = () => S.frozen ? S.elapsed : S.elapsed + (nowT() - S.now);  // χωρίς τις παύσεις
  const mult = () => S.powerOff && !S.frozen ? C.mult : 1;
  const multOf = id => S.powerOff && !S.frozen ? ((S.torch || []).includes(+id) ? C.torchMult : C.mult) : 1;
  const sanOf = id => {
    const v = S.values[id]; if (v === undefined) return null;
    return Math.max(0, v - multOf(id) * (D(gameEl()) - D(S.elapsed)));
  };
  const clock = s => { s = Math.max(0, Math.floor(s)); const h = Math.floor(s / 3600), m = Math.floor(s / 60) % 60, x = s % 60;
    return (h ? h + ":" + String(m).padStart(2, "0") : m) + ":" + String(x).padStart(2, "0"); };

  function renderPlayers() {
    $("players").innerHTML = players.map(p => p.role === "ghost"
      ? `<div class="pl ghost" data-seat="${p.seat}"><div class="top2"><span class="nm">${esc(p.name)}</span></div><div class="flag">Παίζει το φάντασμα</div><div class="tools">Τρομάζει τους ερευνητές στη σειρά του.</div></div>`
      : `<div class="pl${p.spirit ? " spirit" : ""}" data-p="${p.id}" data-seat="${p.seat}"><div class="top2"><span class="nm">${esc(p.name)}</span><span class="sv" data-san="${p.id}">–</span></div>
          <div class="meter"><i data-bar="${p.id}" style="width:100%"></i></div>
          <div class="flag" data-flag="${p.id}">${p.spirit ? "Πνεύμα" : p.claimed ? "Ερευνητής" : "Δεν έχει μπει ακόμα"}</div>
          <div class="tools">${p.tools.length ? p.tools.map(t => esc(C.toolNames[t])).join(" · ") : "Χωρίς εργαλεία"}</div></div>`).join("");
    tick();
  }

  function tick() {
    const el = gameEl();
    $("clock").textContent = clock(el);
    renderPause();
    const rate = (C.drain[0] + C.drain[1] * el / 60) * mult();
    $("rate").textContent = S.paused ? "Σε παύση: ο χρόνος έχει σταματήσει και οι ενέργειες των παικτών είναι κλειδωμένες." : S.frozen ? "Η παρτίδα έκλεισε." : `Ο χρόνος τρώει ${fmt(rate)} λογική ανά λεπτό${mult() > 1 ? " (διπλάσια χωρίς ρεύμα, λιγότερο με φακό)" : ""}.`;
    const ids = Object.keys(S.values);
    ids.forEach(id => {
      const v = sanOf(id), card = document.querySelector(`[data-p="${id}"]`); if (!card) return;
      card.querySelector("[data-san]").textContent = fmt(v);
      card.querySelector("[data-bar]").style.width = (v * 10) + "%";
      card.classList.toggle("low", v <= 3); card.classList.toggle("panic", v <= 0);
      const p = players.find(x => String(x.id) === id);
      card.querySelector("[data-flag]").textContent = p?.spirit ? "Πνεύμα" : v <= 0 ? "Πανικός" : !p?.claimed ? "Δεν έχει μπει ακόμα" : v <= 3 ? "Κινδυνεύει" : "Ερευνητής";
    });
    const alive = ids.filter(id => !players.find(x => String(x.id) === id)?.spirit);
    if (alive.length) {
      const t = alive.reduce((a, id) => a + sanOf(id), 0) / alive.length;
      $("team").innerHTML = fmt(t) + "<small> / 10</small>";
      $("teamBar").style.width = (t * 10) + "%";
      $("teamPanel").classList.toggle("low", t <= 3);
    }
  }

  function renderPause() {
    const p = !!S.paused;
    document.body.classList.toggle("paused", p);
    $("clockLabel").textContent = p ? "Παύση" : "Χρόνος παιχνιδιού";
    $("pause").textContent = p ? "Συνέχεια" : "Παύση";
    $("pause").setAttribute("aria-pressed", String(p));
    $("pause").hidden = ended;
  }
  let pausing = false;
  $("pause").onclick = async () => {
    if (pausing) return; pausing = true;
    try { const j = await ISK.api("pause", {paused: !S.paused}); S = j.sanity; skew = S.now - Date.now() / 1000; renderPower(); tick(); } catch (e) {}
    pausing = false;
  };

  function renderPower() {
    const off = S.powerOff && !ended;
    $("power").classList.toggle("off", off);
    document.body.classList.toggle("blackout", off);
    $("powerState").textContent = off ? "Πεσμένος" : "Ανοιχτός";
    $("powerNote").textContent = off ? `Όλο το σπίτι είναι σκοτεινό. Σηκώστε τον στο ${C.breaker} (${C.breakerName}) για να σταματήσει η διπλάσια φθορά.` : "Τα φώτα του σπιτιού δουλεύουν.";
  }

  // ---------- ήχοι των τρομαγμάτων: παίζουν εδώ, στην οθόνη τραπεζιού, όταν ένα τρόμαγμα πετύχει ----------
  // Ο browser δεν αφήνει ήχο πριν πατήσει κάποιος κάτι στη σελίδα: γι' αυτό το κουμπί «Ενεργοποίηση ήχων».
  const SOUNDS = {scare_whisper: "whisper", scare_knock: "knock", scare_door: "door", scare_breath: "breath", scare_scream: "scream"};
  const AUD = Object.fromEntries(Object.entries(SOUNDS).map(([k, f]) => { const a = new Audio(`assets/sounds/${f}.mp3`); a.preload = "auto"; return [k, a]; }));
  let soundOn = false;
  function renderSnd() { $("snd").textContent = soundOn ? "Ήχοι: ανοιχτοί" : "Ενεργοποίηση ήχων"; $("snd").setAttribute("aria-pressed", String(soundOn)); $("snd").classList.toggle("ask", !soundOn); }
  $("snd").onclick = () => {
    soundOn = !soundOn;
    if (soundOn) Object.values(AUD).forEach(a => { a.muted = true; a.play().then(() => { a.pause(); a.currentTime = 0; a.muted = false; }).catch(() => { a.muted = false; }); });
    if (soundOn && musicWanted()) musicStart(); else musicStop();
    renderSnd(); renderMus();
  };
  renderSnd();
  function playScare(kind) {
    const a = AUD[kind]; if (!soundOn || !a) return;
    try { a.currentTime = 0; a.play().catch(() => {}); } catch (e) {}
    duck((isFinite(a.duration) && a.duration > 0 ? a.duration : 4) + 0.6);
  }

  // ---------- μουσική: παίζει συνέχεια, σε loop χωρίς κενό (Web Audio), και χαμηλώνει κάτω από τα εφέ ----------
  const MUSIC_BASE = 1, MUSIC_DUCK = 0.2, MUSIC_PAUSED = 0.4;
  let actx = null, mGain = null, mSrc = null, mBuf = null, duckUntil = 0, duckTimer = null;
  const musicWanted = () => { try { return localStorage.getItem("isk:music") !== "off"; } catch (e) { return true; } };
  const musicSave = on => { try { localStorage.setItem("isk:music", on ? "on" : "off"); } catch (e) {} };
  async function musicLoad() {
    if (mBuf) return mBuf;
    const probe = document.createElement("audio");
    const files = [probe.canPlayType('audio/ogg; codecs="vorbis"') ? "music.ogg" : null, probe.canPlayType("audio/flac") ? "music.flac" : null, "music.mp3"].filter(Boolean);
    for (const f of files) {
      try { const r = await fetch("assets/sounds/" + f); if (!r.ok) continue; mBuf = await actx.decodeAudioData(await r.arrayBuffer()); return mBuf; } catch (e) {}
    }
    return null;
  }
  const level = () => !soundOn ? 0 : ended ? 0 : performance.now() < duckUntil ? MUSIC_DUCK : S.paused ? MUSIC_PAUSED : MUSIC_BASE;
  function setLevel(sec = 0.6) {
    if (!mGain) return;
    const t = actx.currentTime; mGain.gain.cancelScheduledValues(t); mGain.gain.setValueAtTime(mGain.gain.value, t);
    mGain.gain.linearRampToValueAtTime(level(), t + sec);
  }
  async function musicStart() {
    try {
      actx = actx || new (window.AudioContext || window.webkitAudioContext)();
      if (actx.state === "suspended") await actx.resume();
      if (mSrc) return;
      const buf = await musicLoad(); if (!buf || mSrc || !soundOn) return;
      mGain = mGain || actx.createGain(); mGain.gain.value = 0; mGain.connect(actx.destination);
      mSrc = actx.createBufferSource(); mSrc.buffer = buf; mSrc.loop = true; mSrc.connect(mGain); mSrc.start();
      setLevel(3);   // απαλό ξεκίνημα
    } catch (e) {}
  }
  function musicStop() {
    if (!mSrc) return;
    const s = mSrc; mSrc = null;
    try { const t = actx.currentTime; mGain.gain.cancelScheduledValues(t); mGain.gain.setValueAtTime(mGain.gain.value, t); mGain.gain.linearRampToValueAtTime(0, t + 1); s.stop(t + 1.1); } catch (e) {}
  }
  function duck(sec) {
    duckUntil = Math.max(duckUntil, performance.now() + sec * 1000);
    setLevel(0.3);
    clearTimeout(duckTimer); duckTimer = setTimeout(() => setLevel(2), duckUntil - performance.now());
  }
  function renderMus() {
    $("mus").hidden = !soundOn;
    const on = !!mSrc || (soundOn && musicWanted());
    $("mus").textContent = on ? "Μουσική: ανοιχτή" : "Μουσική: κλειστή";
    $("mus").setAttribute("aria-pressed", String(on));
  }
  $("mus").onclick = () => { const on = !musicWanted(); musicSave(on); if (on) musicStart(); else musicStop(); renderMus(); };

  const GP = ISK.ghostPanel($("autoGhost"), {onAction: () => poll()});
  let T = C.turn;
  function renderTurn(t) {
    T = t;
    $("turnRound").textContent = `Γύρος ${t.round}`;
    $("turnWho").textContent = t.ghost ? t.name : "Σειρά: " + t.name;
    $("turnPanel").classList.toggle("ghostt", !!t.ghost);
    $("turnNote").textContent = ended ? "Η παρτίδα έκλεισε." : t.ghost ? "Το φάντασμα παίζει από το κινητό του. Μετά ο γύρος ξαναρχίζει." : `Μία ενέργεια και «Επόμενος» από το κινητό. Μετά: ${t.next}.`;
    $("turnForce").hidden = !!ended;
    document.querySelectorAll(".pl[data-seat]").forEach(c => c.classList.toggle("cur", +c.dataset.seat === t.seat));
  }
  $("turnForce").onclick = async () => {
    if (!T || !confirm(`Τελειώνει η σειρά του/της ${T.name} χωρίς να πατήσει «Επόμενος» από το κινητό;`)) return;
    try { const j = await ISK.api("next", {force: true}); if (j.ghost && j.ghost.text) ISK.toast("Το φάντασμα: " + j.ghost.text); poll(); } catch (e) {}
  };
  async function poll() {
    let j; try { j = await ISK.api("feed"); } catch (e) { return; }
    S = j.sanity; skew = S.now - Date.now() / 1000;
    if (JSON.stringify(j.players) !== JSON.stringify(players)) { players = j.players; renderPlayers(); }
    renderPower(); tick(); GP.update(j); if (j.turn) renderTurn(j.turn);
    const lv = level(); if (mGain && Math.abs(mGain.gain.value - lv) > 0.01 && performance.now() >= duckUntil) setLevel(ended ? 4 : 1);
    // Λάμψη στις κάρτες όσων μόλις τρόμαξε το φάντασμα.
    const fresh = j.events.filter(e => e.scare && e.at > lastScare);
    if (lastScare && fresh.length) playScare(fresh[0].kind);
    if (lastScare) fresh.forEach(e => players.filter(p => e.who.includes(p.name)).forEach(p => {
      const c = document.querySelector(`[data-p="${p.id}"]`); if (c) { c.classList.remove("hit"); void c.offsetWidth; c.classList.add("hit"); }
    }));
    lastScare = Math.max(lastScare || 1, ...j.events.filter(e => e.scare).map(e => e.at));
    const items = [
      ...j.readings.map(r => ({at: r.at, h: `<li><span class="tm">${r.time}</span><span>${esc(r.tool)}<small>${r.player ? esc(r.player) + " · " : ""}${esc(r.cell)} · ${esc(r.room)}</small></span><span class="r ${r.found ? "found" : ""}">${esc(r.result)}</span></li>`})),
      ...j.events.filter(e => e.power).map(e => ({at: e.at, h: `<li><span class="tm">${e.time}</span><span>Ο γενικός σηκώθηκε<small>${esc(e.by)} · πεσμένος ${String(e.minutes).replace(".", ",")} λεπτά</small></span><span class="r found">Φως</span></li>`})),
      ...j.events.filter(e => e.glog).map(e => ({at: e.at, h: `<li><span class="tm">${e.time}</span><span>${e.kind === "act" ? "" : '<span class="gx">Φάντασμα · </span>'}${esc(e.title)}<small>${esc(e.detail)}</small></span><span class="r"></span></li>`})),
      ...j.events.filter(e => !e.power && !e.glog).map(e => ({at: e.at, h: `<li><span class="tm">${e.time}</span><span>${e.scare ? '<span class="gx">Φάντασμα · </span>' : ""}${esc(e.reason)}<small>${esc(e.who.join(", "))}</small></span><span class="r ${e.delta > 0 ? "plus" : "minus"}">${e.delta > 0 ? "+" : "−"}${fmt(Math.abs(e.delta))}</span></li>`})),
    ].sort((a, b) => b.at - a.at);
    $("log").innerHTML = items.length ? items.map(i => i.h).join("") : '<li class="empty">Τίποτα ακόμα.</li>';
    if (j.ended && !ended) { ended = true; showResult(); }
  }

  async function showResult() {
    let r; try { r = await ISK.api("reveal"); } catch (e) { return; }
    $("result").hidden = false;
    $("result").className = "panel result " + (r.won ? "win" : "lose");
    const verdict = r.won ? "Νίκησαν οι ερευνητές" : "Νίκησε το φάντασμα";
    const why = r.how === "method" ? `Εξολόθρευση με «${esc(r.method)}»${r.by ? " · " + esc(r.by) : ""}`
      : r.how === "lost" ? "Όλοι οι ερευνητές έγιναν πνεύματα."
      : r.correct ? "Η ομάδα το βρήκε." : "Η ομάδα είπε " + esc(r.guess || "–") + ".";
    $("result").innerHTML = `<div class="label">Τέλος παρτίδας</div>
      <div class="verdict">${verdict}</div>
      <div class="why">${why}</div>
      ${C.orn}
      <div class="label" style="margin-top:6px">Το φάντασμα ήταν</div>
      <div class="ghostname">${esc(r.ghost)}</div>
      <div class="muted">${esc(r.room)}</div>
      <div class="ev">${r.evidence.map(e => `<span>${esc(e)}</span>`).join("")}</div>
      <div class="stats"><div><b>${r.minutes}′</b><span>Χρόνος</span></div><div><b>${r.hunts}</b><span>${r.hunts === 1 ? "Κυνήγι" : "Κυνήγια"}</span></div></div>`;
    $("pause").hidden = true;
    window.scrollTo({top: 0});
  }

  // Πλήρης οθόνη και οθόνη που δεν σβήνει, όσο είναι ανοιχτή η σελίδα.
  $("fs").onclick = () => (document.fullscreenElement ? document.exitFullscreen() : document.documentElement.requestFullscreen?.())?.catch?.(() => {});
  let lock = null;
  const wake = async () => { try { if ("wakeLock" in navigator && !document.hidden) lock = await navigator.wakeLock.request("screen"); } catch (e) {} };
  document.addEventListener("visibilitychange", wake); wake();

  renderPlayers(); renderPower(); poll();
  if (ended) showResult();
  setInterval(tick, 1000);
  setInterval(() => { if (!document.hidden) poll(); }, 3000);
})();
JS, [
    'players' => isk_public_players($code), 'sanity' => isk_sanity_state($game), 'orn' => ISK_ORNAMENT_SVG, 'turn' => isk_turn_view($game, null), 'ghostPlayer' => (bool)(int)$game['ghost_player'],
    'drain' => [ISK_SANITY_RATE, ISK_SANITY_ACCEL], 'mult' => ISK_BLACKOUT_MULT, 'torchMult' => ISK_TORCH_MULT,
    'breaker' => $breaker['cell'], 'breakerName' => $breaker['area'], 'toolNames' => $toolNames,
]);
