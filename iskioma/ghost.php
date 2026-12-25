<?php
// Ίσκιωμα — σελίδα του παίκτη που παίζει το φάντασμα: ποιο φάντασμα είσαι, οι ερευνητές, τα τρομάγματα, το κυνήγι.
declare(strict_types=1);
require __DIR__ . '/lib/bootstrap.php';
$game = isk_require_game();
$code = $game['code'];
$me = isk_current_player($game);
// Μόνο το κινητό του παίκτη-φαντάσματος βλέπει αυτή τη σελίδα· όλοι οι άλλοι πάνε στη σελίδα της παρτίδας.
if (!$me || $me['role'] !== 'ghost') { header('Location: game.php?g=' . urlencode($code)); exit; }

[$ghostName, $ghostEv] = ISK_GHOSTS[$game['ghost']];
[$weakness] = ISK_GHOST_INFO[$game['ghost']];
$def = ISK_GHOST_DEFENSE[$game['ghost']];
$dn = fn(string $k) => ISK_DEFENSE_ITEMS[$k][0];
$huntSpeed = ISK_HUNT_SPEED[$game['ghost']];
$room = isk_areas()[$game['room']];
$breaker = isk_breaker_info();

isk_head('Φάντασμα · ' . $code, <<<CSS
  .gamehead{display:flex;flex-direction:column;align-items:center;gap:6px;padding:10px 0 4px;text-align:center}
  .bigcode{font:500 34px var(--sans);letter-spacing:.18em;font-variant-numeric:tabular-nums;padding-left:.18em}
  .setupline{font-family:var(--serif);font-size:17px}
  .card{background:var(--surface);border:1px solid var(--line);border-radius:var(--r-sm);padding:16px;display:flex;flex-direction:column;gap:12px}
  .card h2{margin:0;font-family:var(--serif);font-weight:400;font-size:22px}
  .card p{margin:0;font-size:14px;color:var(--ink-muted);line-height:1.5}
  .me{display:flex;justify-content:space-between;align-items:center;gap:10px;padding:12px 14px;border:1px solid rgba(227,120,111,.45);border-radius:var(--r-sm);background:var(--surface)}
  .me b{font-family:var(--serif);font-size:20px;font-weight:400}
  .me .role{font-size:12px;color:#E3786F;letter-spacing:.06em;text-transform:uppercase;display:block;margin-top:2px}
  .gh{border-color:rgba(227,120,111,.45)}
  .toyrooms{display:flex;flex-wrap:wrap;gap:6px}
  .toyrooms button{border:1px solid var(--line);background:var(--surface-raised);border-radius:var(--r-round);padding:8px 13px;font-size:14px;color:var(--ink)}
  .toyrooms button small{color:var(--ink-muted);font-size:12px;margin-left:4px}
  .toyrooms button.on{border-color:var(--moon);background:rgba(169,203,220,.16)}
  .toyplaced{font-family:var(--serif);font-size:19px}
  #toyGo{margin-top:4px}
  /* το μυστικό: κρυμμένο μέχρι να το κρατήσεις πατημένο */
  .secret{position:relative;overflow:hidden}
  .secret .body{display:flex;flex-direction:column;gap:12px;filter:blur(14px);opacity:.25;transition:filter .15s,opacity .15s;user-select:none}
  .secret.show .body{filter:none;opacity:1}
  .secret .hold{position:absolute;inset:0;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:6px;text-align:center;padding:16px;background:transparent;border:0;color:var(--ink);font-family:var(--serif);font-size:20px;touch-action:none;-webkit-user-select:none;user-select:none;-webkit-touch-callout:none}
  .secret .hold small{font-family:var(--sans);font-size:13px;color:var(--ink-muted)}
  .secret.show .hold{opacity:0}
  .gname{font:400 40px/1.05 var(--serif);color:#E3786F}
  .facts{display:grid;grid-template-columns:auto 1fr;gap:8px 14px;font-size:14px;margin:0}
  .facts dt{color:var(--ink-muted);font-size:12px;letter-spacing:.06em;text-transform:uppercase;padding-top:2px}
  .facts dd{margin:0;line-height:1.45}
  .evs{display:flex;flex-wrap:wrap;gap:6px}
  .evs span{border:1px solid var(--line);border-radius:var(--r-round);padding:4px 10px;font-size:13px}
  .team-avg{display:flex;justify-content:space-between;align-items:baseline}
  .team-avg b{font:400 34px var(--serif);font-variant-numeric:tabular-nums}
  .inv{list-style:none;margin:0;padding:0;border-top:1px solid var(--line)}
  .inv li{display:grid;grid-template-columns:1fr auto;gap:2px 10px;padding:10px 2px;border-bottom:1px solid var(--line);font-size:14px}
  .inv .nm{font-weight:500}
  .inv .sv{font-variant-numeric:tabular-nums;font-weight:500;text-align:right}
  .inv .sv.low{color:#E3786F}
  .inv small{grid-column:1/-1;font-size:12px;color:var(--ink-muted)}
  .rollline{font-size:14px;color:var(--ink-muted)}
  .abar{height:8px;border-radius:4px;background:var(--surface-raised);overflow:hidden;border:1px solid var(--line)}
  .abar i{display:block;height:100%;background:#E3786F;transition:width .8s linear}
  .anger .team-avg b small{font-size:18px;color:var(--ink-muted)}
  .anger.hot{box-shadow:0 0 24px rgba(227,120,111,.3)}
  .anger.hot #angerVal{color:#E3786F}
  .feed .anger-l{color:#E3786F}
  .rollline b{color:var(--ink);font-weight:500}
  .rollline.warn b{color:#E3786F}
  .turnline{font-size:13px;color:var(--ink-muted)}
  .scares{display:flex;flex-direction:column;gap:6px}
  .scares button{display:grid;grid-template-columns:1fr auto;gap:2px 10px;text-align:left;padding:11px 12px;border:1px solid var(--line);border-radius:var(--r-sm);background:var(--surface-raised)}
  .scares button[aria-pressed="true"]{border-color:#E3786F;box-shadow:inset 0 0 0 1px #E3786F}
  .scares button:disabled{opacity:.45}
  .scares b{font-weight:500;font-size:15px}
  .scares .pc{font-variant-numeric:tabular-nums;font-weight:500;text-align:right}
  .scares small{grid-column:1/-1;font-size:12px;color:var(--ink-muted);line-height:1.4}
  .scares .ls{color:#E3786F}
  .targets{display:flex;flex-wrap:wrap;gap:6px}
  .targets button{border:1px solid var(--line);background:var(--surface);border-radius:var(--r-round);padding:8px 14px;font-size:14px}
  .targets button:disabled{opacity:.4}
  .targets button[aria-pressed="true"]{background:var(--moon);color:var(--on-moon);border-color:var(--moon)}
  .evrow{display:flex;justify-content:space-between;align-items:center;gap:10px}
  #ghNext[hidden]{display:none}
  .doscare{background:var(--blood);color:var(--on-blood)}
  .scare-res{text-align:center;font-family:var(--serif);font-size:22px;padding:6px 0;min-height:1em}
  .scare-res.hit{color:#E3786F}
  .scare-res.miss{color:var(--ink-muted)}
  .scare-res small{display:block;font-family:var(--sans);font-size:13px;color:var(--ink-muted);margin-top:4px}
  .feed ol{list-style:none;margin:0;padding:0;border-top:1px solid var(--line)}
  .feed li{display:grid;grid-template-columns:42px 1fr auto;gap:10px;align-items:baseline;padding:10px 2px;border-bottom:1px solid var(--line);font-size:14px}
  .feed .tm{color:var(--ink-muted);font-variant-numeric:tabular-nums;font-size:12px}
  .feed small{display:block;color:var(--ink-muted);font-size:12px;margin-top:2px}
  .feed .r{font-weight:500;text-align:right}
  .feed .found,.feed .plus{color:#9FDCC8}
  .feed .minus,.feed .gx{color:#E3786F}
  .feed .empty{display:block;color:var(--ink-muted);font-style:italic;font-family:var(--serif)}
  .pausecard{border-color:var(--moon);text-align:center;align-items:center}
  .pausecard h2{color:var(--moon)}
  body.paused .scares button,body.paused #ghNext,body.paused #scGo{opacity:.35;pointer-events:none}
  .result .verdict{font-family:var(--serif);font-size:28px}
  .result .verdict.win{color:#9FDCC8}.result .verdict.lose{color:#E3786F}
  [hidden]{display:none !important}
CSS);
?>
  <header class="top">
    <div class="id"><?= ISK_MARK_SVG ?><div><h1>Ίσκιωμα</h1><div class="sub">Χάρτης · <?= isk_h(isk_map()['name']) ?></div></div></div>
    <a class="back" href="index.php">Αρχική</a>
  </header>

  <section class="gamehead">
    <div class="label">Κωδικός παρτίδας</div>
    <div class="bigcode"><?= isk_h($code) ?></div>
    <div class="setupline"><?= isk_h(isk_setup_text($game)) ?></div>
  </section>

  <div class="me">
    <div><b><?= isk_h($me['name']) ?></b><span class="role">Παίζεις το φάντασμα</span></div>
    <button class="linkbtn" id="forget">Δεν είμαι εγώ</button>
  </div>

  <section class="card pausecard" id="pauseCard" hidden aria-live="polite">
    <h2>Παύση</h2>
    <p>Ο χρόνος έχει σταματήσει και οι ενέργειες είναι κλειδωμένες. Η παρτίδα συνεχίζει από την οθόνη τραπεζιού.</p>
  </section>

  <section class="card gh result" id="result" hidden aria-live="polite"></section>

  <section class="card gh secret" id="secret" aria-labelledby="secTitle">
    <div class="body" aria-hidden="true" id="secBody">
      <div class="label" id="secTitle">Είσαι</div>
      <div class="gname"><?= isk_h($ghostName) ?></div>
      <dl class="facts">
        <dt>Δωμάτιο</dt><dd><?= isk_h($room['name']) ?> · <?= isk_h($room['floor']) ?> (<?= isk_h(isk_area_range($room)) ?>)</dd>
        <?php if ($game['ghost'] === 'stoicheio'): ?><dt>Αληθινό όνομα</dt><dd><?= isk_h(isk_true_name($game)) ?> · το γράφεις στο σημειωματάριο</dd><?php endif; ?>
        <dt>Στο κυνήγι</dt><dd>Κινείσαι έως <?= $huntSpeed ?> κουτάκια ανά γύρο</dd>
        <dt>Σε νικά</dt><dd><?= isk_h($weakness) ?></dd>
        <dt>Σε διώχνουν</dt><dd><?= isk_h($dn($def['works'][0]) . ', ' . mb_strtolower($dn($def['works'][1]))) ?> · τελειώνουν το κυνήγι, στο <?= (int)round(ISK_DEFENSE_SUCCESS * 100) ?>% των φορών</dd>
        <dt>Σε εξαγριώνει</dt><dd><?= isk_h($dn($def['enrage'])) ?></dd>
        <dt>Δεν σου κάνει τίποτα</dt><dd><?= isk_h($dn($def['none'])) ?></dd>
      </dl>
      <div class="label">Τα στοιχεία που αφήνεις</div>
      <div class="evs"><?php foreach ($ghostEv as $e): ?><span><?= isk_h(ISK_EVIDENCE[$e]) ?></span><?php endforeach; ?></div>
    </div>
    <button class="hold" id="hold" aria-label="Κράτα πατημένο για να δεις ποιο φάντασμα είσαι">
      Κράτα πατημένο για να δεις ποιο φάντασμα είσαι
      <small>Κρύψε την οθόνη από τους ερευνητές.</small>
    </button>
  </section>

  <section class="card" id="toy" aria-labelledby="toyTitle">
    <h2 id="toyTitle">Το χαμένο παιχνίδι</h2>
    <div id="toyBody"></div>
  </section>

  <section class="card gh anger" id="anger" aria-labelledby="angerTitle">
    <div class="team-avg"><span class="label" id="angerTitle">Ο θυμός σου</span><b id="angerVal">–</b></div>
    <div class="abar"><i id="angerBar" style="width:0"></i></div>
    <p>Τον βλέπεις μόνο εσύ. Ανεβαίνει με τον χρόνο και όταν οι ερευνητές μετρούν στο δωμάτιό σου, δοκιμάζουν λάθος μέθοδο ή χρησιμοποιούν ό,τι σε εξαγριώνει. Πέφτει όταν ξεσπάς σε κυνήγι. Όσο πιο θυμωμένος, τόσο πιο πιθανό το κυνήγι.</p>
  </section>

  <section class="card" aria-labelledby="invTitle">
    <div class="team-avg"><span class="label" id="invTitle">Μέση λογική ερευνητών</span><b id="ghTeam">–</b></div>
    <div class="rollline" id="roll"></div>
    <ol class="inv" id="inv"></ol>
  </section>

  <section class="card gh" id="gh" aria-labelledby="ghTitle">
    <h2 id="ghTitle">Η σειρά σου</h2>
    <p>Παίζεις τελευταίος σε κάθε γύρο, μετά από όλους τους ερευνητές. Εκτός κυνηγιού δεν κινείσαι: μένεις αόρατος στο δωμάτιό σου, χωρίς πιόνι στο ταμπλό. Στη σειρά σου δοκιμάζεις ένα τρόμαγμα από εκεί και, πιο κάτω, μία φορά κυνήγι. Μετά πατάς «Επόμενος» και ο γύρος ξαναρχίζει από τον πρώτο ερευνητή. Στην Είσοδο δεν μπαίνεις ποτέ, και όποιος στέκεται εκεί δεν τρομάζει. Όσο πέφτει η λογική τους, τόσο πιο εύκολα πιάνουν τα τρομάγματα. Μπορείς να τρομάξεις όποιον ερευνητή θέλεις στο ταμπλό, εκτός από όσους είναι στην Είσοδο, στο φορτηγό.</p>
    <div class="turnline" id="ghTurnLine"></div>
    <div class="scares" id="scares"></div>
    <div id="scPick" hidden>
      <div class="evrow" style="margin-bottom:8px"><span class="label" id="scWho">Ποιον στοχεύεις;</span><button class="linkbtn" id="scAll" hidden>Όλους</button></div>
      <div class="targets" id="scTargets"></div>
    </div>
    <button class="measure doscare" id="scGo" disabled>Τρόμαξέ τους</button>
    <div class="scare-res" id="scRes" aria-live="polite"></div>
    <button class="measure" id="ghNext" hidden>Επόμενος</button>
  </section>

  <section class="card ghostpanel" id="huntCard" aria-live="polite"></section>

  <section class="hist feed" aria-labelledby="feedLabel">
    <div class="hist-head"><div class="label" id="feedLabel">Τι βρίσκουν οι ερευνητές</div><span class="tm">ζωντανά</span></div>
    <ol id="feed"><li class="empty">Κανείς δεν έχει χρησιμοποιήσει εργαλείο ακόμα.</li></ol>
  </section>
<?php
isk_foot($game, <<<'JS'
(() => {
  const C = ISK.cfg, $ = ISK.$;
  let players = C.players, ended = C.ended, G = C.ghost, S = C.sanity, T = C.turn, skew = S.now - Date.now() / 1000;
  const esc = s => String(s).replace(/[&<>"]/g, c => ({"&":"&amp;","<":"&lt;",">":"&gt;",'"':"&quot;"}[c]));
  const fmt = v => v.toFixed(2).replace(".", ",");
  const pct = p => Math.round(p * 100) + "%";
  const investigators = () => players.filter(p => p.role === "investigator");

  $("forget").onclick = async () => { try { await ISK.api("forget"); location.href = "game.php?g=" + C.code; } catch (e) {} };

  // ---------- το μυστικό: φαίνεται μόνο όσο το κρατάς πατημένο ----------
  const sec = $("secret"), show = on => { sec.classList.toggle("show", on); $("secBody").setAttribute("aria-hidden", String(!on)); };
  const hold = $("hold");
  hold.addEventListener("pointerdown", e => { e.preventDefault(); show(true); });
  ["pointerup", "pointerleave", "pointercancel", "blur"].forEach(ev => hold.addEventListener(ev, () => show(false)));
  hold.addEventListener("keydown", e => { if (e.key === " " || e.key === "Enter") show(true); });
  hold.addEventListener("keyup", () => show(false));
  hold.addEventListener("contextmenu", e => e.preventDefault());

  // ---------- λογική των ερευνητών, ζωντανά ----------
  const D = sec_ => { const m = Math.max(0, sec_) / 60; return C.drain[0] * m + C.drain[1] / 2 * m * m; };
  const nowT = () => S.frozen ? S.now : Date.now() / 1000 + skew;
  const gameEl = () => S.frozen ? S.elapsed : S.elapsed + (nowT() - S.now);
  const sanOf = id => { const v = S.values[id]; if (v === undefined) return null;
    return Math.max(0, v - (S.powerOff && !S.frozen ? ((S.torch || []).includes(+id) ? C.torchMult : C.mult) : 1) * (D(gameEl()) - D(S.elapsed))); };
  function renderInv() {
    $("inv").innerHTML = investigators().map(p => `<li><span class="nm">${esc(p.name)}</span><span class="sv" data-san="${p.id}"></span>
      <small>${p.safe ? "Στην Είσοδο, ασφαλής · " : ""}${p.tools.length ? p.tools.map(t => esc(C.toolNames[t] || t)).join(" · ") : "Χωρίς εργαλεία"}${p.claimed ? "" : " · δεν έχει μπει ακόμα"}</small></li>`).join("");
    tick();
  }
  function tick() {
    document.body.classList.toggle("paused", !!S.paused);
    $("pauseCard").hidden = !S.paused;
    const ids = Object.keys(S.values);
    document.querySelectorAll("[data-san]").forEach(e => { const v = sanOf(+e.dataset.san); if (v === null) return; e.textContent = fmt(v); e.classList.toggle("low", v <= 3); });
    if (!ids.length) return;
    const t = ids.reduce((a, id) => a + sanOf(id), 0) / ids.length;
    $("ghTeam").textContent = fmt(t);
    const hc = G.huntChance || 0;
    $("roll").className = "rollline" + (hc >= 0.3 ? " warn" : "");
    $("roll").innerHTML = `Πιθανότητα κυνηγιού τώρα: <b>${Math.round(hc * 100)}%</b>` + (S.powerOff && !S.frozen ? " · ο γενικός είναι πεσμένος" : "");
    const a = G.anger || 0;
    $("angerVal").innerHTML = fmt(a) + "<small> / 10</small>";
    $("angerBar").style.width = (a * 10) + "%";
    $("anger").classList.toggle("hot", a >= 6);
  }
  setInterval(tick, 1000);

  // ---------- η σειρά σου & τα τρομάγματα ----------
  let scId = null, scT = [];
  function renderGhost() {
    const mineT = !!(T && T.mine);
    $("ghNext").hidden = ended || !mineT;
    $("ghTitle").textContent = mineT ? "Η σειρά σου" : "Τα τρομάγματά σου";
    $("ghTurnLine").textContent = ended ? "Η παρτίδα έκλεισε."
      : !mineT ? `Γύρος ${T ? T.round : 1}: παίζει ${T ? T.name : "–"}. Περίμενε τη σειρά σου.`
      : huntOn ? `Γύρος ${G.turn}: κυνηγάς. Κινήσου στο ταμπλό και πάτα «Επόμενος».`
      : G.canScare ? `Γύρος ${G.turn}: διάλεξε ένα τρόμαγμα, δοκίμασε κυνήγι αν θες, και πάτα «Επόμενος».` : `Γύρος ${G.turn}: τρόμαξες. Δοκίμασε κυνήγι αν θες και πάτα «Επόμενος».`;
    const off = !G.canScare || ended || !!huntOn;
    $("scares").innerHTML = Object.entries(C.scares).map(([id, [name, desc, loss]]) =>
      `<button data-s="${id}" aria-pressed="${scId === id}" ${off || (id === "lights" && G.powerOff) ? "disabled" : ""}><b>${esc(name)}</b><span class="pc">${id === "lights" && G.powerOff ? "ήδη πεσμένος" : pct(G.chances[id])}</span><small>${esc(desc)} <span class="ls">−${fmt(loss)} λογική</span></small></button>`).join("");
    $("scares").querySelectorAll("button").forEach(b => b.onclick = () => { scId = b.dataset.s; scT = []; renderGhost(); });
    const scope = scId ? C.scares[scId][3] : null;
    $("scPick").hidden = !scId || off || scope === "all";
    $("scWho").textContent = scope === "one" ? "Ποιον στοχεύεις;" : "Ποιους στοχεύεις;";
    $("scAll").hidden = scope !== "many";
    // Όποιος στέκεται στην Είσοδο είναι ασφαλής: δεν μπορείς να τον στοχεύσεις.
    const reach = (G.reach && scId) ? G.reach[scId] : null;
    const why = p => p.safe || (reach && !reach.includes(p.id)) ? " · στην Είσοδο" : "";
    $("scTargets").innerHTML = investigators().map(p => `<button data-id="${p.id}" aria-pressed="${scT.includes(p.id)}" ${why(p) ? "disabled" : ""}>${esc(p.name)}${why(p)}</button>`).join("");
    $("scTargets").querySelectorAll("button").forEach(b => b.onclick = () => {
      const id = +b.dataset.id;
      scT = scope === "one" ? [id] : scT.includes(id) ? scT.filter(x => x !== id) : [...scT, id];
      renderGhost();
    });
    $("scGo").disabled = off || !scId || (scope !== "all" && !scT.length);
  }
  $("scAll").onclick = () => { const R = G.reach?.[scId]; scT = investigators().filter(p => !p.safe && (!R || R.includes(p.id))).map(p => p.id); renderGhost(); };
  $("ghNext").onclick = async () => {
    try { const j = await ISK.api("next"); T = j.turn; scId = null; scT = []; $("scRes").innerHTML = ""; S = j.sanity; skew = S.now - Date.now() / 1000; renderGhost(); tick(); feed(); } catch (e) {}
  };
  $("scGo").onclick = async () => {
    try {
      const j = await ISK.api("scare", {scare: scId, players: scT}), r = j.result;
      const names = C.scares[scId][3] === "all" ? "όλους τους ερευνητές" : investigators().filter(p => scT.includes(p.id)).map(p => esc(p.name)).join(", ");
      $("scRes").className = "scare-res " + (r.hit ? "hit" : "miss");
      $("scRes").innerHTML = r.hit ? `${esc(r.label)}: πέτυχε.<small>−${fmt(r.loss)} λογική σε ${names} · πιθανότητα ${pct(r.chance)}</small>`
        : `Δεν τους άγγιξε.<small>${esc(r.label)} · πιθανότητα ήταν ${pct(r.chance)}. Οι ερευνητές δεν βλέπουν τίποτα.</small>`;
      if (r.hit && navigator.vibrate) navigator.vibrate(120);
      G = j.ghost; scId = null; scT = []; S = j.sanity; skew = S.now - Date.now() / 1000; renderGhost(); tick(); feed();
    } catch (e) {}
  };

  // ---------- κυνήγι ----------
  let huntOn = null;
  const HP = ISK.ghostPanel($("huntCard"), {ghost: true, onAction: () => feed()});
  HP.update({autoGhost: false, hunt: null, ended, sanity: S, ghost: G, turn: T});

  // ---------- ημερολόγιο ----------
  let lastSig = "";
  async function feed() {
    let j; try { j = await ISK.api("feed"); } catch (e) { return; }
    S = j.sanity; skew = S.now - Date.now() / 1000;
    if (j.ghost) G = j.ghost;
    if (j.toy && !toy) { toy = j.toy; renderToy(); }
    huntOn = j.hunt;
    if (j.turn) { if (j.turn.mine && T && !T.mine && navigator.vibrate) navigator.vibrate([120, 60, 120]); T = j.turn; }
    HP.update({autoGhost: false, hunt: j.hunt, ended: j.ended, sanity: j.sanity, ghost: j.ghost, turn: T});
    const sig = JSON.stringify(j.players);
    if (sig !== lastSig) { lastSig = sig; players = j.players; renderInv(); }
    renderGhost(); tick();
    const items = [
      ...j.readings.map(r => ({at: r.at, h: `<li><span class="tm">${r.time}</span><span>${esc(r.tool)}<small>${r.player ? esc(r.player) + " · " : ""}${esc(r.cell)} · ${esc(r.room)}</small></span><span class="r ${r.found ? "found" : ""}">${esc(r.result)}</span></li>`})),
      ...j.events.filter(e => e.power).map(e => ({at: e.at, h: `<li><span class="tm">${e.time}</span><span>Ο γενικός σηκώθηκε<small>${esc(e.by)}</small></span><span class="r found">Φως</span></li>`})),
      ...j.events.filter(e => e.glog && e.kind === "anger").map(e => ({at: e.at, h: `<li><span class="tm">${e.time}</span><span>${esc(e.title)}<small>μόνο εσύ το βλέπεις</small></span><span class="r anger-l">${esc(e.detail.replace("Θυμός ", ""))}</span></li>`})),
      ...j.events.filter(e => e.glog && e.kind === "act").map(e => ({at: e.at, h: `<li><span class="tm">${e.time}</span><span>${esc(e.title)}<small>${esc(e.detail)}</small></span><span class="r"></span></li>`})),
      ...j.events.filter(e => e.glog && e.kind !== "anger" && e.kind !== "act").map(e => ({at: e.at, h: `<li><span class="tm">${e.time}</span><span><span class="gx">Εσύ · </span>${esc(e.title)}<small>${esc(e.detail)}</small></span><span class="r"></span></li>`})),
      ...j.events.filter(e => !e.power && !e.glog).map(e => ({at: e.at, h: `<li><span class="tm">${e.time}</span><span>${e.scare ? '<span class="gx">Εσύ · </span>' : ""}${esc(e.reason)}<small>${esc(e.who.join(", "))}</small></span><span class="r ${e.delta > 0 ? "plus" : "minus"}">${e.delta > 0 ? "+" : "−"}${fmt(Math.abs(e.delta))}</span></li>`})),
    ].sort((a, b) => b.at - a.at);
    $("feed").innerHTML = items.length ? items.map(i => i.h).join("") : '<li class="empty">Κανείς δεν έχει χρησιμοποιήσει εργαλείο ακόμα.</li>';
    if (j.ended && !ended) { ended = true; showResult(); renderGhost(); }
  }

  // ---------- τέλος ----------
  async function showResult() {
    let r; try { r = await ISK.api("reveal"); } catch (e) { return; }
    $("result").hidden = false;
    const won = !r.won;
    $("result").innerHTML = `<div class="label">Τέλος παρτίδας</div>
      <div class="verdict ${won ? "win" : "lose"}">${r.how === "lost" ? "Νίκησες. Έγιναν όλοι πνεύματα." : r.how === "method" ? "Σε εξολόθρευσαν." : r.correct ? "Σε βρήκαν και σε έδιωξαν." : "Δεν σε βρήκαν."}</div>
      ${r.how === "method" ? `<p>${esc(r.method)}${r.by ? " · " + esc(r.by) : ""}</p>` : r.guess ? `<p>Οι ερευνητές είπαν: ${esc(r.guess)}</p>` : ""}
      <p>${r.minutes} λεπτά παιχνιδιού · ${r.hunts === 1 ? "1 κυνήγι" : r.hunts + " κυνήγια"}</p>`;
  }

  // ---------- το χαμένο παιχνίδι: το φάντασμα το βάζει σε ένα δωμάτιο στην αρχή ----------
  let toy = C.toy, toyPick = null;
  function renderToy() {
    const b = $("toyBody");
    if (toy) { b.innerHTML = `<p>Το έβαλες στο ταμπλό, στο:</p><div class="toyplaced">${esc(toy.name)} · ${esc(toy.floor)}</div><p>Το πιόνι του παιχνιδιού μένει εκεί μέχρι να το πάρει κάποιος ερευνητής.</p>`; return; }
    b.innerHTML = `<p>Πριν ξεκινήσετε, βάλε το πιόνι του παιχνιδιού σε ένα δωμάτιο του σπιτιού και δήλωσέ το εδώ. Οι ερευνητές το βλέπουν στο ταμπλό.${C.isGello ? " <b>Ως Γελλώ, δεν το βάζεις στο δικό σου δωμάτιο.</b>" : " Μπορείς να το βάλεις σε όποιο δωμάτιο θέλεις, και στο δικό σου."}</p>
      <div class="toyrooms">${C.toyRooms.map(r => `<button data-r="${r.id}" class="${toyPick === r.id ? "on" : ""}">${esc(r.name)}<small>${esc(r.floor)}</small></button>`).join("")}</div>
      <button class="measure" id="toyGo" ${toyPick && !ended ? "" : "disabled"}>Το έβαλα εδώ</button>`;
    b.querySelectorAll(".toyrooms button").forEach(x => x.onclick = () => { toyPick = x.dataset.r; renderToy(); });
    $("toyGo").onclick = async () => {
      try { const j = await ISK.api("toy", {room: toyPick}); toy = j.toy; renderToy(); feed(); } catch (e) {}
    };
  }
  renderToy();

  renderInv(); renderGhost(); feed();
  if (ended) showResult();
  setInterval(() => { if (!document.hidden) feed(); }, 4000);
})();
JS, [
    'players' => isk_public_players($code), 'sanity' => isk_sanity_state($game), 'ghost' => isk_ghost_state($game), 'turn' => isk_turn_view($game, $me),
    'scares' => ISK_SCARES, 'drain' => [ISK_SANITY_RATE, ISK_SANITY_ACCEL], 'mult' => ISK_BLACKOUT_MULT, 'torchMult' => ISK_TORCH_MULT,
    'toolNames' => array_map(fn($t) => $t[0], ISK_TOOLS),
    'toy' => isk_toy_view($game), 'isGello' => $game['ghost'] === 'gello',
    'toyRooms' => array_map(fn($id) => ['id' => $id, 'name' => isk_areas()[$id]['name'], 'floor' => isk_areas()[$id]['floor']], isk_toy_rooms($game)),

]);
