<?php
// Ίσκιωμα — σελίδα παρτίδας: κωδικός, ποιος είσαι, εξοπλισμός, εργαλεία, ομάδα, ημερολόγιο, αποκάλυψη.
declare(strict_types=1);
require __DIR__ . '/lib/bootstrap.php';
$game = isk_require_game();
$code = $game['code'];
$me = isk_current_player($game);
// Ο παίκτης-φάντασμα έχει τη δική του σελίδα.
if ($me && $me['role'] === 'ghost') { header('Location: ghost.php?g=' . urlencode($code)); exit; }
$players = isk_public_players($code);

$icons = [
  'thermo' => '<path d="M10 3a2 2 0 0 1 4 0v10.5a4 4 0 1 1-4 0z"/><path d="M12 9v7"/>',
  'emf'    => '<rect x="5" y="3" width="14" height="18" rx="2"/><path d="M8 8h1.5M11.25 8h1.5M14.5 8H16M8 13l2.5-2 2 3 3-4"/>',
  'uv'     => '<path d="M6 10h8l4-4v12l-4-4H6z"/><path d="M20 9.5c.8.7.8 4.3 0 5"/>',
  'orb'    => '<rect x="3" y="6" width="14" height="12" rx="2"/><path d="M17 10l4-2v8l-4-2"/><circle cx="9" cy="12" r="2"/>',
  'radio'  => '<rect x="4" y="8" width="16" height="12" rx="2"/><path d="M8 8l9-5"/><circle cx="9" cy="14" r="2.5"/><path d="M14 12.5h3M14 15.5h3"/>',
  'mirror' => '<ellipse cx="12" cy="9" rx="5.5" ry="6.5"/><path d="M12 15.5V21M9.5 21h5"/>',
  'notebook' => '<path d="M6 3h11a1 1 0 0 1 1 1v16a1 1 0 0 1-1 1H6z"/><path d="M6 3v18M9 8h6M9 11.5h6M9 15h4"/>',
];
$entryRange = isk_area_range(isk_areas()[isk_map()['entry']]);
$breaker = isk_breaker_info();

isk_head('Παρτίδα ' . $code, <<<CSS
  .gamehead{display:flex;flex-direction:column;align-items:center;gap:6px;padding:10px 0 4px;text-align:center}
  .bigcode{font:500 46px var(--sans);letter-spacing:.18em;font-variant-numeric:tabular-nums;padding-left:.18em}
  .share{display:flex;gap:8px;justify-content:center}
  .chip{border:1px solid var(--line);background:var(--surface);border-radius:var(--r-round);padding:8px 14px;font-size:14px}
  .setupline{font-family:var(--serif);font-size:17px;color:var(--ink)}
  .hint{font-size:13px;color:var(--ink-muted);text-align:center;line-height:1.5}
  .card{background:var(--surface);border:1px solid var(--line);border-radius:var(--r-sm);padding:16px;display:flex;flex-direction:column;gap:12px}
  .card h2{margin:0;font-family:var(--serif);font-weight:400;font-size:22px}
  .card p{margin:0;font-size:14px;color:var(--ink-muted);line-height:1.5}
  .who{display:flex;flex-direction:column;gap:8px}
  .who button{display:flex;justify-content:space-between;align-items:center;gap:10px;text-align:left;padding:12px 14px;border:1px solid var(--line);border-radius:var(--r-sm);background:var(--surface-raised)}
  .who b{font-weight:500;font-size:17px}
  .who span{font-size:12px;color:var(--ink-muted)}
  .me{display:flex;justify-content:space-between;align-items:center;gap:10px;padding:12px 14px;border:1px solid var(--line);border-radius:var(--r-sm);background:var(--surface)}
  .me b{font-family:var(--serif);font-size:20px;font-weight:400}
  .me .role{font-size:12px;color:var(--ink-muted);letter-spacing:.06em;text-transform:uppercase;display:block;margin-top:2px}
  .role-ghost{color:#E3786F !important}
  .slots{display:grid;grid-template-columns:repeat(3,1fr);gap:8px}
  .slots .slot{flex-direction:column;justify-content:center;text-align:center;gap:6px;padding:10px 6px;font-size:12.5px;line-height:1.25}
  .slot{display:flex;align-items:center;gap:10px;padding:12px;border:1px dashed var(--line);border-radius:var(--r-sm);min-height:58px;font-size:14px;color:var(--ink-muted)}
  .slot.full{border-style:solid;color:var(--ink);background:var(--surface-raised)}
  .slot svg,.tool svg,.eqopt svg{width:24px;height:24px;flex:none;stroke:var(--moon);fill:none;stroke-width:1.5;stroke-linecap:round;stroke-linejoin:round}
  .eqhint{font-size:13px;color:var(--ink-muted)}
  .eqhint.ok{color:#9FDCC8}
  .tools{display:grid;grid-template-columns:1fr 1fr;gap:10px}
  .tool{display:flex;flex-direction:column;gap:8px;padding:14px;background:var(--surface);border:1px solid var(--line);border-radius:var(--r-sm);text-decoration:none;color:var(--ink);min-height:108px}
  a.tool:hover,a.tool:focus-visible{border-color:var(--moon);outline:none}
  .tool.mine{border-color:rgba(169,203,220,.6)}
  .tool.off{opacity:.45}
  .tool b{font-weight:500;font-size:15px;line-height:1.25}
  .tool span{font-size:12px;color:var(--ink-muted)}
  .tool .own{color:var(--moon)}
  .team ol{list-style:none;margin:0;padding:0;border-top:1px solid var(--line)}
  .team li{display:flex;justify-content:space-between;gap:10px;padding:10px 2px;border-bottom:1px solid var(--line);font-size:14px}
  .team .nm{font-weight:500}
  .team .nm small{display:block;font-weight:400;font-size:12px;color:var(--ink-muted);margin-top:2px}
  .team .eq{color:var(--ink-muted);text-align:right;font-size:13px}
  .feed ol{list-style:none;margin:0;padding:0;border-top:1px solid var(--line)}
  .feed li{display:grid;grid-template-columns:42px 1fr auto;gap:10px;align-items:baseline;padding:10px 2px;border-bottom:1px solid var(--line);font-size:14px}
  .feed .tm{color:var(--ink-muted);font-variant-numeric:tabular-nums;font-size:12px}
  .feed .w{min-width:0}
  .feed .w small{display:block;color:var(--ink-muted);font-size:12px;margin-top:2px}
  .feed .r{font-weight:500;text-align:right}
  .feed .r.found{color:#9FDCC8}
  .feed .empty{display:block;color:var(--ink-muted);font-style:italic;font-family:var(--serif);padding:8px 2px}
  .guess{display:grid;grid-template-columns:1fr 1fr;gap:6px}
  .guess button{height:44px;border:1px solid var(--line);background:var(--surface-raised);border-radius:var(--r-sm);font-family:var(--serif);font-size:16px}
  .guess button[aria-pressed="true"]{background:var(--moon);color:var(--on-moon);border-color:var(--moon)}
  .reveal{background:var(--blood);color:var(--on-blood)}
  .result{text-align:center;display:flex;flex-direction:column;gap:8px;padding:8px 0}
  .result .verdict{font-family:var(--serif);font-size:26px}
  .result .verdict.win{color:#9FDCC8}
  .result .verdict.lose{color:#E3786F}
  .result .ghost{font-family:var(--serif);font-size:40px;line-height:1.1}
  .result .meta{font-size:14px;color:var(--ink-muted)}
  .result .ev{display:flex;flex-wrap:wrap;gap:6px;justify-content:center;margin-top:4px}
  .result .ev span{border:1px solid rgba(140,201,182,.5);color:#9FDCC8;border-radius:var(--r-round);padding:5px 10px;font-size:13px}
  .home{text-align:center;font-size:14px}
  .home a{color:var(--ink-muted)}
  /* equipment sheet */
  .eqscrim{position:fixed;inset:0;background:rgba(3,6,10,.6);opacity:0;pointer-events:none;transition:opacity .2s;z-index:10}
  .eqsheet{position:fixed;left:50%;bottom:0;width:100%;max-width:440px;transform:translate(-50%,105%);transition:transform .25s ease;background:var(--surface-raised);border-top:1px solid var(--line);border-radius:12px 12px 0 0;padding:14px 16px calc(18px + env(safe-area-inset-bottom));z-index:11;display:flex;flex-direction:column;gap:12px;max-height:92dvh;overflow:auto}
  .eqopen .eqscrim{opacity:1;pointer-events:auto}
  .eqopen .eqsheet{transform:translate(-50%,0)}
  .insopen #insScrim{opacity:1;pointer-events:auto}
  .insopen #insSheet{transform:translate(-50%,0)}
  .exopen #exScrim{opacity:1;pointer-events:auto}
  .exopen #exSheet{transform:translate(-50%,0)}
  .expage{font-family:var(--serif);font-size:19px;line-height:1.45;text-align:center;display:flex;flex-direction:column;gap:4px;padding:6px 0}
  .expage p{margin:0}
  .inslist{margin:0;padding:0 0 0 30px;display:flex;flex-direction:column;gap:6px;font-family:var(--serif);font-size:18px}
  .insheard{font-size:14px;color:var(--ink-muted);line-height:1.5;min-height:1.5em}
  .insheard.bad{color:var(--danger,#E3786F)}
  .insmic svg{width:22px;height:22px;stroke:currentColor;fill:none;stroke-width:1.8;stroke-linecap:round}
  .insmic.on{filter:brightness(1.15);animation:inspulse 1s ease-in-out infinite}
  @keyframes inspulse{50%{opacity:.7}}
  .instype{display:flex;gap:8px}
  .instype[hidden]{display:none}
  .instype input{flex:1;min-width:0;height:48px;border-radius:var(--r-sm);border:1px solid var(--line);background:var(--surface);color:var(--ink);padding:0 12px;font-size:16px}
  .instype button{height:48px;padding:0 14px;border-radius:var(--r-sm);border:1px solid var(--line);background:var(--surface-raised);color:var(--ink);font-weight:600}
  .eqlist{display:flex;flex-direction:column;gap:6px}
  .eqopt{display:flex;align-items:center;gap:12px;text-align:left;padding:11px 12px;border:1px solid var(--line);border-radius:var(--r-sm);background:var(--surface)}
  .eqopt[aria-pressed="true"]{border-color:var(--moon);box-shadow:inset 0 0 0 1px var(--moon)}
  .eqopt:disabled{opacity:.45;cursor:not-allowed}
  .eqopt div{flex:1;min-width:0}
  .eqopt b{display:block;font-weight:500;font-size:15px}
  .eqopt span{display:block;font-size:12px;color:var(--ink-muted);margin-top:2px}
  .eqcount{font-size:13px;color:var(--ink-muted);text-align:center}
  /* ηρεμιστικά */
  .pillrow{display:flex;align-items:center;gap:10px;padding:10px 12px;border:1px solid var(--line);border-radius:var(--r-sm);background:var(--surface-raised)}
  .pillrow svg,.pillpick svg{width:24px;height:24px;flex:none;stroke:var(--moon);fill:none;stroke-width:1.5;stroke-linecap:round;stroke-linejoin:round}
  .pillrow .txt{flex:1;min-width:0;font-size:14px}
  .pillrow .txt small{display:block;font-size:12px;color:var(--ink-muted);margin-top:2px}
  .pillbtn{flex:none;height:40px;padding:0 12px;border:1px solid var(--moon);border-radius:var(--r-sm);background:transparent;color:var(--moon);font-weight:600;font-size:14px}
  .pillbtn:disabled{opacity:.35;cursor:not-allowed}
  .pillpick{display:flex;align-items:center;gap:12px;padding:11px 12px;border:1px solid var(--line);border-radius:var(--r-sm);background:var(--surface)}
  .pillpick div.t{flex:1;min-width:0}
  .pillpick b{display:block;font-weight:500;font-size:15px}
  .pillpick span{display:block;font-size:12px;color:var(--ink-muted);margin-top:2px}
  .stepper{display:flex;align-items:center;gap:6px;flex:none}
  .stepper button{width:40px;height:40px;border:1px solid var(--line);border-radius:var(--r-sm);background:var(--surface-raised);color:var(--ink);font-size:20px;line-height:1}
  .stepper button:disabled{opacity:.35;cursor:not-allowed}
  .stepper output{min-width:28px;text-align:center;font:400 22px var(--serif);font-variant-numeric:tabular-nums}
  .truckpills{font-size:13px;color:var(--ink-muted);margin-top:-4px;line-height:1.5}
  .defrows{display:flex;flex-direction:column;gap:6px}
  .defrows:empty{display:none}
  .pillrow .txt .off{color:var(--danger)}
  .pillbtn.def{display:inline-flex;align-items:center;text-decoration:none}
  .pillbtn.dis{opacity:.45}
  .hunting .pillbtn.def:not(.dis){border-color:var(--danger);color:var(--danger);box-shadow:var(--glow-danger)}
  /* sanity */
  .san{display:flex;flex-direction:column;gap:10px}
  .san-top{display:flex;justify-content:space-between;align-items:flex-end;gap:10px}
  .san-val{font:400 52px/1 var(--serif);font-variant-numeric:tabular-nums}
  .san-val small{font-size:20px;color:var(--ink-muted)}
  .san-side{text-align:right;font-size:13px;color:var(--ink-muted);line-height:1.5;font-variant-numeric:tabular-nums}
  .san-bar{height:8px;border-radius:4px;background:var(--surface-raised);overflow:hidden;border:1px solid var(--line)}
  .san-bar i{display:block;height:100%;background:var(--moon);transition:width .8s linear}
  .san.low .san-bar i{background:#E3786F}
  .san.low .san-val{color:#E3786F}
  .san-note{font-size:13px;color:var(--ink-muted)}
  .san.panic .san-note{color:#E3786F;font-weight:500}
  .teamline{display:flex;justify-content:space-between;font-size:13px;color:var(--ink-muted);padding:8px 2px 0;font-variant-numeric:tabular-nums}
  .team .sv{font-variant-numeric:tabular-nums;color:var(--ink);font-weight:500}
  .team .sv.low{color:#E3786F}
  .evs{display:flex;flex-direction:column;gap:6px}
  .evs button{display:flex;justify-content:space-between;align-items:center;gap:10px;text-align:left;padding:11px 12px;border:1px solid var(--line);border-radius:var(--r-sm);background:var(--surface-raised);font-size:14px}
  .evs button[aria-pressed="true"]{border-color:var(--moon);box-shadow:inset 0 0 0 1px var(--moon)}
  .evs button:disabled{opacity:.45}
  .evs .d{font-variant-numeric:tabular-nums;font-weight:500;color:#E3786F;flex:none}
  .evs .d.plus{color:#9FDCC8}
  .targets{display:flex;flex-wrap:wrap;gap:6px}
  .targets button{border:1px solid var(--line);background:var(--surface);border-radius:var(--r-round);padding:8px 14px;font-size:14px}
  .targets button[aria-pressed="true"]{background:var(--moon);color:var(--on-moon);border-color:var(--moon)}
  .evrow{display:flex;justify-content:space-between;align-items:center;gap:10px}
  .feed .r.minus{color:#E3786F}
  /* blackout */
  .card[hidden]{display:none}
  .pausecard{border-color:var(--moon);text-align:center;align-items:center}
  .pausecard h2{color:var(--moon)}
  body.paused .measure,body.paused .evs button,body.paused .scares button,body.paused #eqBtn{opacity:.35;pointer-events:none}
  .power{border-color:#E3786F;background:linear-gradient(180deg,rgba(227,120,111,.10),transparent)}
  .power h2{color:#E3786F}
  .power .eqhint.ok{color:#9FDCC8}
  body.blackout{--surface:#04080c}
  /* ghost screen */
  .gh{border-color:rgba(227,120,111,.45)}
  .gh .team-avg{display:flex;justify-content:space-between;align-items:baseline}
  .gh .team-avg b{font:400 34px var(--serif);font-variant-numeric:tabular-nums}
  .gh .turnline{font-size:13px;color:var(--ink-muted)}
  .scares{display:flex;flex-direction:column;gap:6px}
  .scares button{display:grid;grid-template-columns:1fr auto;gap:2px 10px;text-align:left;padding:11px 12px;border:1px solid var(--line);border-radius:var(--r-sm);background:var(--surface-raised)}
  .scares button[aria-pressed="true"]{border-color:#E3786F;box-shadow:inset 0 0 0 1px #E3786F}
  .scares button:disabled{opacity:.45}
  .scares b{font-weight:500;font-size:15px}
  .scares .pc{font-variant-numeric:tabular-nums;font-weight:500;text-align:right}
  .scares small{grid-column:1/-1;font-size:12px;color:var(--ink-muted);line-height:1.4}
  .scares .ls{color:#E3786F}
  .doscare{background:var(--blood);color:var(--on-blood)}
  .scare-res{text-align:center;font-family:var(--serif);font-size:22px;padding:6px 0;min-height:1em}
  .scare-res.hit{color:#E3786F}
  .scare-res.miss{color:var(--ink-muted)}
  .scare-res small{display:block;font-family:var(--sans);font-size:13px;color:var(--ink-muted);margin-top:4px}
  .feed .w .gx{color:#E3786F}
  .pv{display:flex;flex-wrap:wrap;gap:6px}
  .turncard{border-color:var(--line)}
  .turncard.mine{border-color:var(--moon);box-shadow:var(--glow-moon)}
  .turncard .who{font-family:var(--serif);font-size:24px}
  .turncard .st{font-size:13px;color:var(--ink-muted);line-height:1.5}
  .turncard .st b{color:var(--ink);font-weight:500}
  .turncard .st.warn{color:var(--danger,#E3786F)}
  .tool.mine.dis{opacity:.45}
  #nextBtn[hidden]{display:none}
  .toyline{font-size:14px;color:var(--ink-muted);line-height:1.5;padding:10px 12px;border:1px dashed var(--line);border-radius:var(--r-sm)}
  .toyline b{color:var(--ink);font-weight:500}
  .pv button{border:1px solid var(--line);background:var(--surface-raised);border-radius:var(--r-round);padding:8px 13px;font-size:14px}
  .pv button:disabled{opacity:.4}
  body.paused .pv button{opacity:.35;pointer-events:none}
  .feed .r.plus{color:#9FDCC8}
CSS);
?>
  <header class="top">
    <div class="id"><?= ISK_MARK_SVG ?><div><h1>Ίσκιωμα</h1><div class="sub">Χάρτης · <?= isk_h(isk_map()['name']) ?></div></div></div>
    <a class="back" href="index.php">Αρχική</a>
  </header>

  <section class="gamehead">
    <div class="label">Κωδικός παρτίδας</div>
    <div class="bigcode"><?= isk_h($code) ?></div>
    <div class="share"><button class="chip" id="copy">Αντιγραφή συνδέσμου</button><button class="chip" id="share" hidden>Κοινοποίηση</button><a class="chip" href="board.php?g=<?= isk_h($code) ?>" style="text-decoration:none;color:var(--ink)">Οθόνη τραπεζιού</a></div>
    <?= ISK_ORNAMENT_SVG ?>
    <div class="setupline"><?= isk_h(isk_setup_text($game)) ?></div>
    <div class="hint">Οι άλλοι παίκτες μπαίνουν από την αρχική σελίδα με αυτόν τον κωδικό.<br>Όλα τα κινητά βλέπουν το ίδιο φάντασμα.</div>
  </section>

  <section class="card pausecard" id="pauseCard" hidden aria-live="polite">
    <h2>Παύση</h2>
    <p>Ο χρόνος του παιχνιδιού έχει σταματήσει και οι ενέργειες είναι κλειδωμένες. Η παρτίδα συνεχίζει από την οθόνη τραπεζιού.</p>
  </section>

<?php if (!$me): ?>
  <section class="card" aria-labelledby="whoTitle">
    <h2 id="whoTitle">Ποιος είσαι;</h2>
    <p>Διάλεξε το όνομά σου. Αυτό το κινητό θα είναι το δικό σου σε όλη την παρτίδα.</p>
    <div class="who" id="who">
    <?php foreach ($players as $p): ?>
      <button data-id="<?= (int)$p['id'] ?>" data-claimed="<?= $p['claimed'] ? '1' : '0' ?>" data-name="<?= isk_h($p['name']) ?>">
        <b><?= isk_h($p['name']) ?></b>
        <span class="<?= $p['role'] === 'ghost' ? 'role-ghost' : '' ?>"><?= $p['role'] === 'ghost' ? 'Παίζει το φάντασμα' : 'Ερευνητής' ?><?= $p['claimed'] ? ' · σε άλλο κινητό' : '' ?></span>
      </button>
    <?php endforeach; ?>
    <?php if (!$players): ?><p>Αυτή η παρτίδα φτιάχτηκε με παλιότερη έκδοση και δεν έχει παίκτες. Ξεκινήστε νέο παιχνίδι.</p><?php endif; ?>
    </div>
  </section>
<?php else: ?>
  <div class="me">
    <div><b><?= isk_h($me['name']) ?></b><span class="role <?= $me['role'] === 'ghost' ? 'role-ghost' : '' ?>"><?= $me['role'] === 'ghost' ? 'Παίζεις το φάντασμα' : 'Ερευνητής' ?></span></div>
    <button class="linkbtn" id="forget">Δεν είμαι εγώ</button>
  </div>

  <section class="card turncard" id="turnCard" aria-live="polite">
    <div class="label" id="turnLabel">Σειρά</div>
    <div class="who" id="turnWho">–</div>
    <div class="st" id="turnSt"></div>
    <button class="measure" id="nextBtn" hidden>Επόμενος</button>
  </section>

  <section class="card power" id="power" hidden aria-live="polite">
    <h2>Έπεσε ο γενικός</h2>
    <p>Όλο το σπίτι είναι σκοτεινό και η λογική όλων των ερευνητών πέφτει <b>διπλάσια</b>, μέχρι κάποιος να σηκώσει τον γενικό στον πίνακα ρεύματος (<?= isk_h($breaker['cell']) ?>, <?= isk_h($breaker['area']) ?>).</p>
    <?php if ($me['role'] === 'investigator'): ?>
    <button class="measure" id="powerOn" disabled>Σήκωσε τον γενικό</button>
    <div class="eqhint" id="powerHint"></div>
    <?php endif; ?>
  </section>

  <?php if ($me['role'] === 'investigator'): ?>
  <section class="card san" id="san" aria-labelledby="sanTitle">
    <div class="label" id="sanTitle">Η λογική σου</div>
    <div class="san-top">
      <div class="san-val" id="sanVal">10,00<small> / 10</small></div>
      <div class="san-side"><span id="sanClock">0:00</span> από την έναρξη<br><span id="sanRate"></span></div>
    </div>
    <div class="san-bar"><i id="sanBar" style="width:100%"></i></div>
    <div class="san-note" id="sanNote"></div>
  </section>
  <?php isk_position(); ?>
  <section class="card" aria-labelledby="eqTitle">
    <div class="label" id="eqTitle">Ο εξοπλισμός σου</div>
    <div class="slots" id="slots"></div>
    <div class="pillrow" id="pillRow"><svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="8.5" width="18" height="7" rx="3.5" transform="rotate(-35 12 12)"/><path d="M9.7 8.7l4.6 6.6" /></svg><div class="txt" id="pillHave"></div><button class="pillbtn" id="pillBtn" disabled>Πάρε ένα · +3</button></div>
    <div class="defrows" id="defRows"></div>
    <button class="measure" id="eqBtn" disabled>Αλλαγή εξοπλισμού</button>
    <div class="eqhint" id="eqhint"></div>
  </section>
  <?php endif; ?>
<?php endif; ?>

  <div class="label">Εργαλεία στο φορτηγό</div>
  <nav class="tools" id="tools"></nav>
  <div class="truckpills" id="truckPills"></div>

  <section class="hist team" aria-labelledby="teamLabel">
    <div class="hist-head"><div class="label" id="teamLabel">Ομάδα</div></div>
    <ol id="team"></ol>
    <div class="teamline"><span>Λογική ομάδας (μέσος όρος)</span><b id="teamSan">–</b></div>
  </section>

<?php if ($me): ?>
  <section class="card ghostpanel" id="autoGhost" aria-live="polite" hidden></section>

  <section class="card" id="ghostAct" aria-labelledby="gaTitle">
    <h2 id="gaTitle">Τι έκανε το φάντασμα;</h2>
    <p>Ό,τι έγινε στο ταμπλό και ρίχνει τη λογική. Το orb στην κάμερα και η σκιά στον καθρέφτη μετράνε αυτόματα.</p>
    <div class="evs" id="evs"></div>
    <div id="evPick" hidden>
      <div class="label" id="evWho" style="margin-bottom:8px">Ποιον αφορά;</div>
      <div class="targets" id="targets"></div>
    </div>
    <button class="measure" id="evSave" disabled>Καταγραφή</button>
    <div class="evrow"><span class="eqhint"></span><button class="linkbtn" id="undo">Αναίρεση τελευταίου</button></div>
  </section>
<?php endif; ?>

<?php if ($me && $me['role'] === 'investigator'): ?>
  <section class="card" id="provoke" aria-labelledby="pvTitle">
    <h2 id="pvTitle">Μέθοδοι εξόντωσης</h2>
    <p>Κάθε μέθοδος γίνεται από «Ο εξοπλισμός σου», στη σειρά σου, μέσα στο δωμάτιο που πιστεύετε ότι είναι του φαντάσματος. Αν είναι η σωστή, το φάντασμα εξολοθρεύεται και η παρτίδα τελειώνει για όλους. Αν όχι, θυμώνει πολύ.</p>
    <div class="toyline" id="toyLine"></div>
  </section>
<?php endif; ?>

  <section class="hist feed" aria-labelledby="feedLabel">
    <div class="hist-head"><div class="label" id="feedLabel">Ημερολόγιο ομάδας</div><span class="tm">ζωντανά</span></div>
    <ol id="feed"><li class="empty">Κανείς δεν έχει χρησιμοποιήσει εργαλείο ακόμα.</li></ol>
  </section>

  <section class="card" id="end">
    <h2>Τέλος παρτίδας</h2>
    <p>Η παρτίδα τελειώνει με δύο τρόπους. <b>Νίκη των ερευνητών:</b> μόλις ολοκληρώσετε τη σωστή μέθοδο εξόντωσης στο δωμάτιο του φαντάσματος, η εφαρμογή κλείνει μόνη της την παρτίδα για όλους. <b>Νίκη του φαντάσματος:</b> όταν γίνουν πνεύματα όλοι οι ερευνητές, την κλείνει πάλι μόνη της. Αν κάτι πήγε στραβά στην καταγραφή, υπάρχει και το κουμπί από κάτω.</p>
    <button class="linkbtn" id="lost" style="align-self:center">Νίκησε το φάντασμα · έγιναν όλοι πνεύματα</button>
  </section>

  <div class="home"><a href="index.php">Νέο παιχνίδι</a></div>

  <div class="eqscrim" id="exScrim"></div>
  <div class="eqsheet" id="exSheet" role="dialog" aria-modal="true" aria-labelledby="exTitle">
    <div class="sheet-head"><div class="t" id="exTitle">Εξορκισμός</div><button class="linkbtn" id="exClose">Άκυρο</button></div>
    <p class="insheard" style="margin:0" id="exNote"></p>
    <div class="expage" id="exPage"></div>
    <button class="measure" id="exGo">Τη διάβασα δυνατά</button>
  </div>

  <div class="eqscrim" id="insScrim"></div>
  <div class="eqsheet" id="insSheet" role="dialog" aria-modal="true" aria-labelledby="insTitle">
    <div class="sheet-head"><div class="t" id="insTitle">Βρίσε το φάντασμα</div><button class="linkbtn" id="insClose">Άκυρο</button></div>
    <p class="insheard" style="margin:0">Πες δυνατά στο κινητό <b>μία από αυτές</b>. Μόνο αυτές μετράνε. Αν το κινητό την αναγνωρίσει, είναι η ενέργεια του γύρου σου.</p>
    <ol class="inslist" id="insList"></ol>
    <button class="measure insmic" id="insMic"><svg viewBox="0 0 24 24" aria-hidden="true"><rect x="9" y="3" width="6" height="11" rx="3"/><path d="M5.5 11a6.5 6.5 0 0 0 13 0M12 17.5V21M9 21h6"/></svg><span>Πες τη βρισιά</span></button>
    <div class="insheard" id="insHeard" aria-live="polite"></div>
    <div class="instype" id="insType" hidden><input id="insText" placeholder="Γράψε τη βρισιά" autocomplete="off"><button id="insSend">Στείλε</button></div>
  </div>

  <div class="eqscrim" id="eqscrim"></div>
  <div class="eqsheet" id="eqsheet" role="dialog" aria-modal="true" aria-labelledby="eqSheetTitle">
    <div class="sheet-head"><div class="t" id="eqSheetTitle">Εξοπλισμός από το φορτηγό</div><button class="linkbtn" id="eqClose">Άκυρο</button></div>
    <div class="eqlist" id="eqlist"></div>
    <div class="eqcount" id="eqcount"></div>
    <div class="pillpick"><svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="8.5" width="18" height="7" rx="3.5" transform="rotate(-35 12 12)"/><path d="M9.7 8.7l4.6 6.6" /></svg><div class="t"><b>Ηρεμιστικά χάπια</b><span id="ppNote"></span></div>
      <div class="stepper"><button type="button" id="ppMinus" aria-label="Ένα λιγότερο">−</button><output id="ppN" aria-live="polite">0</output><button type="button" id="ppPlus" aria-label="Ένα ακόμα">+</button></div></div>
    <div class="defrows" id="defPick"></div>
    <button class="measure" id="eqSave">Πάρε αυτά</button>
  </div>
<?php
$toolsMeta = [];
foreach (ISK_TOOLS as $id => [$name, $file, $ev]) $toolsMeta[$id] = ['name' => $name, 'file' => $file, 'ev' => ISK_EVIDENCE[$ev], 'icon' => $icons[$id]];
isk_foot($game, <<<'JS'
(() => {
  const C = ISK.cfg, $ = ISK.$, CODE = C.code, TOOLS = C.tools, TRUCK = C.truck, MAX = C.perPlayer;
  const me = C.me;
  let players = C.players, ended = C.ended;
  try { localStorage.setItem("isk:last", CODE); } catch (e) {}
  const esc = s => String(s).replace(/[&<>"]/g, c => ({"&":"&amp;","<":"&lt;",">":"&gt;",'"':"&quot;"}[c]));
  const icon = id => `<svg viewBox="0 0 24 24" aria-hidden="true">${TOOLS[id].icon}</svg>`;
  const holder = id => players.find(p => p.tools.includes(id));
  const mine = () => (me && players.find(p => p.id === me.id)?.tools) || [];
  const myPills = () => (me && players.find(p => p.id === me.id)?.pills) || 0;
  const pillWord = n => n === 1 ? "ηρεμιστικό" : "ηρεμιστικά";
  const DEF = C.defense;   // id => [όνομα, μετά τη χρήση, αναλώσιμο]
  const STOCK = Object.assign({}, C.defense, C.supplies);   // άμυνες και υλικά μεθόδων (κεριά)
  const PLURAL = {candle: "Κεριά", torch: "Φακοί"};
  let grave = C.grave, spr = C.sprinkles, salt = C.salt, insult = C.insult, kerchief = C.kerchief, reading = C.read, circle = C.circle, lie = C.lie, T = C.turn;
  // ---------- σειρές: ποιος παίζει, μία ενέργεια ανά σειρά ----------
  const canAct = () => !!(T && T.mine && !T.acted && !T.panic && !T.spirit && !ended);
  function lockActs() {
    const ok = canAct();
    document.querySelectorAll("#defRows button.pillbtn").forEach(b => { if (!ok) b.disabled = true; });
    if ($("powerOn") && !ok) $("powerOn").disabled = true;
    document.querySelectorAll("#tools a.tool.mine:not(.def)").forEach(a => {
      a.classList.toggle("dis", !ok);
      a.onclick = ok ? null : e => { e.preventDefault(); ISK.toast(T && T.mine ? (T.panic ? "Είσαι σε πανικό: καμία ενέργεια." : "Έκανες ήδη την ενέργειά σου. Πάτα «Επόμενος».") : "Δεν είναι η σειρά σου."); };
    });
  }
  function renderTurn() {
    if (!$("turnCard") || !T) return;
    const me_ = me && me.role === "investigator";
    $("turnCard").classList.toggle("mine", !!T.mine);
    $("turnLabel").textContent = `Γύρος ${T.round}`;
    $("turnWho").textContent = T.mine ? "Η σειρά σου" : (T.ghost ? T.name + " παίζει" : "Παίζει: " + T.name);
    const st = $("turnSt"); st.classList.remove("warn");
    if (!me_) st.textContent = "";
    else if (T.spirit) st.innerHTML = "Είσαι <b>πνεύμα</b>. Δεν παίζεις σειρά· μία φορά σε κάθε γύρο δείχνεις ένα δωμάτιο στους συμπαίκτες σου.";
    else if (T.mine && T.panic) { st.innerHTML = "<b>Πανικός:</b> κινείσαι έως 2 κουτάκια, χωρίς ζάρι, και δεν κάνεις καμία ενέργεια. Μπορείς να πάρεις ηρεμιστικό."; st.classList.add("warn"); }
    else if (T.mine) st.innerHTML = T.acted ? "Έκανες την ενέργειά σου. Κινήσου αν δεν το έκανες και πάτα <b>«Επόμενος»</b>." : "Ρίξε το ζάρι, κινήσου και κάνε <b>μία ενέργεια</b>: μέτρηση, άμυνα, βήμα μεθόδου ή αλλαγή εξοπλισμού. Μετά πάτα «Επόμενος».";
    else st.innerHTML = `Μετά: ${esc(T.next)}. Εκτός σειράς σου παίρνεις μόνο ηρεμιστικό, και άμυνα τη στιγμή που σε πιάνει το φάντασμα.${T.ghostMsg && !C.ghostPlayer ? "<br>Το φάντασμα: " + esc(T.ghostMsg) : ""}`;
    $("nextBtn").hidden = !T.mine || !me_ || ended;
  }
  async function nextTurn() {
    try {
      const j = await ISK.api("next"); T = j.turn; players = j.players; setSanity(j.sanity);
      if (j.ghost && j.ghost.text) ISK.toast("Το φάντασμα: " + j.ghost.text);
      renderTurn(); renderAll(); feed();
    } catch (e) {}
  }
  // ---------- εξορκισμός: μία σελίδα ανά γύρο ----------
  function openExorcism() {
    const R = reading, page = (R.canNow && R.room === P.area().id ? R.page : 0) + 1, n = R.pages.length;
    $("exTitle").textContent = `Εξορκισμός · σελίδα ${page} από ${n}`;
    $("exNote").innerHTML = page === 1 ? `Διάβασε <b>δυνατά</b> την πρώτη σελίδα. Συνεχίζεις στους επόμενους ${n - 1} γύρους, χωρίς να βγεις από το δωμάτιο· αν διακόψεις, ξεκινάς από την αρχή.` : "Διάβασε <b>δυνατά</b> την επόμενη σελίδα.";
    $("exPage").innerHTML = R.pages[page - 1].map(l => `<p>${esc(l)}</p>`).join("");
    document.body.classList.add("exopen");
  }
  const closeExorcism = () => document.body.classList.remove("exopen");
  $("exClose").onclick = closeExorcism; $("exScrim").onclick = closeExorcism;
  $("exGo").onclick = async () => {
    try {
      const j = await ISK.api("read", {cell: P.cell()}); players = j.players; reading = j.read; closeExorcism();
      if (j.ended) { ended = true; showResult(); renderProvoke(); if (navigator.vibrate) navigator.vibrate([100, 80, 100, 80, 300]); }
      else ISK.toast(j.done ? "Ο εξορκισμός τελείωσε… δεν έπιασε." : j.restart ? `Η ανάγνωση ξεκίνησε από την αρχή (σελίδα 1 από ${reading.pages.length}).` : `Σελίδα ${j.page} από ${reading.pages.length}. Συνέχισε στον επόμενο γύρο.`);
      renderAll(); feed();
    } catch (e) {}
  };
  // ---------- βρισιές: φωνή στο κινητό (Web Speech API), αλλιώς γραπτά ----------
  const SR = window.SpeechRecognition || window.webkitSpeechRecognition;
  let rec = null;
  function insType(why) { $("insType").hidden = false; if (why) { $("insHeard").textContent = why; $("insHeard").classList.add("bad"); } }
  function openInsult() {
    $("insList").innerHTML = ((insult && insult.list) || []).map(t => `<li>${esc(t)}</li>`).join("");
    $("insHeard").textContent = ""; $("insHeard").classList.remove("bad"); $("insText").value = "";
    $("insType").hidden = !!SR; $("insMic").hidden = !SR;
    if (!SR) insType("Αυτός ο browser δεν αναγνωρίζει φωνή. Γράψε τη βρισιά όπως θα την έλεγες.");
    document.body.classList.add("insopen");
  }
  function closeInsult() { document.body.classList.remove("insopen"); try { rec && rec.abort(); } catch (e) {} }
  async function sendInsult(heard) {
    try {
      const j = await ISK.api("insult", {cell: P.cell(), heard});
      if (!j.matched) { $("insHeard").textContent = `Άκουσα: «${j.heard}». Δεν είναι καμία από τις βρισιές της λίστας. Ξαναδοκίμασε.`; $("insHeard").classList.add("bad"); return; }
      players = j.players; insult = j.insult; closeInsult();
      if (j.ended) { ended = true; showResult(); renderProvoke(); if (navigator.vibrate) navigator.vibrate([100, 80, 100, 80, 300]); }
      else ISK.toast(j.hit ? `«${j.phrase}» Η βρισιά βρήκε στόχο… αλλά δεν έπιασε.` : `«${j.phrase}» Το φάντασμα δεν πτοήθηκε.`);
      renderAll(); feed();
    } catch (e) {}
  }
  $("insClose").onclick = closeInsult; $("insScrim").onclick = closeInsult;
  $("insSend").onclick = () => { const t = $("insText").value.trim(); if (t) sendInsult([t]); };
  $("insMic").onclick = () => {
    if (!SR) return;
    if (rec) { try { rec.stop(); } catch (e) {} return; }
    rec = new SR(); rec.lang = "el-GR"; rec.interimResults = false; rec.maxAlternatives = 5;
    $("insMic").classList.add("on"); $("insMic").querySelector("span").textContent = "Ακούω…";
    $("insHeard").textContent = ""; $("insHeard").classList.remove("bad");
    rec.onresult = e => { const alts = Array.from(e.results[0]).map(r => r.transcript); $("insHeard").textContent = `Άκουσα: «${alts[0]}»`; sendInsult(alts); };
    rec.onerror = e => {
      if (e.error === "not-allowed" || e.error === "service-not-allowed") insType("Το κινητό δεν άφησε το μικρόφωνο (θέλει άδεια ή σύνδεση https). Γράψε τη βρισιά.");
      else if (e.error === "no-speech") { $("insHeard").textContent = "Δεν ακούστηκε τίποτα. Πάτα ξανά και μίλα δυνατά."; $("insHeard").classList.add("bad"); }
      else if (e.error !== "aborted") insType("Η αναγνώριση φωνής δεν δούλεψε (" + e.error + "). Γράψε τη βρισιά.");
    };
    rec.onend = () => { rec = null; $("insMic").classList.remove("on"); $("insMic").querySelector("span").textContent = "Πες τη βρισιά"; };
    try { rec.start(); } catch (e) { rec = null; insType("Η αναγνώριση φωνής δεν ξεκίνησε. Γράψε τη βρισιά."); }
  };   // ο τάφος: ανοιχτός, καμένος, το δικό μου σκάψιμο
  const DEF_ICON = {
    incense: '<path d="M8 21h8M10 21l-1-6h6l-1 6"/><path d="M12 15V9"/><path d="M12 7c-1.5-1.5 1.5-2.5 0-4M15 8c-1-1 1-2 0-3"/>',
    holy: '<path d="M12 3c3 4 5 7 5 10a5 5 0 0 1-10 0c0-3 2-6 5-10z"/><path d="M12 11v5M9.5 13.5h5"/>',
    cross: '<path d="M12 3v18M7 8h10"/>',
    jammer: '<rect x="5" y="9" width="14" height="11" rx="2"/><path d="M9 9V5M15 9l2-4"/><path d="M9 14h6M9 17h3"/>',
    candle: '<path d="M12 3c1.6 2 2 3.4 2 4.3a2 2 0 0 1-4 0c0-.9.4-2.3 2-4.3z"/><path d="M12 9.5v2"/><rect x="9" y="11.5" width="6" height="9.5" rx="1"/>',
    salt: '<path d="M8 9h8l-1 11H9z"/><path d="M9 9V6.5a3 3 0 0 1 6 0V9"/><path d="M11 4.5h.01M13 4.5h.01M12 3h.01"/>',
    torch: '<path d="M4 9.5h6l2-2.5h3v10h-3l-2-2.5H4z"/><path d="M18 9l2.5-1.5M18 12h3M18 15l2.5 1.5"/>',
    knife: '<path d="M14.5 3.5l-9 9 2 2 9-9c1-1 1-3 0-4s-1-1-2 2z"/><path d="M7.5 14.5l-3 3 2 2 3-3"/>',
    kerchief: '<path d="M4 6h16l-3 13-5-4-5 4z"/><path d="M8 10h8M9.5 13h5"/>',
    book: '<path d="M5 4h11a3 3 0 0 1 3 3v13H8a3 3 0 0 1-3-3z"/><path d="M5 17a3 3 0 0 1 3-3h11"/><path d="M12 6.5v5M9.8 8.5h4.4"/>',
    spade: '<path d="M12 3v10"/><path d="M9.5 3h5"/><path d="M8 13h8v3.5a4 4 0 0 1-8 0z"/>',
    matches: '<rect x="4" y="12" width="16" height="8" rx="1"/><path d="M9 12V5"/><circle cx="9" cy="4.2" r="1.4"/><path d="M14 12V7"/><circle cx="14" cy="6.2" r="1.4"/>',
  };
  const defIcon = k => `<svg viewBox="0 0 24 24" aria-hidden="true">${DEF_ICON[k]}</svg>`;
  const myDef = () => (me && players.find(p => p.id === me.id)?.defense) || {};
  let hunting = false;

  // ---------- share ----------
  const link = location.origin + location.pathname + "?g=" + CODE;
  $("copy").onclick = async () => { try { await navigator.clipboard.writeText(link); $("copy").textContent = "Αντιγράφηκε"; } catch (e) { prompt("Σύνδεσμος παρτίδας:", link); } };
  if (navigator.share) { $("share").hidden = false; $("share").onclick = () => navigator.share({title: "Ίσκιωμα", text: "Παρτίδα " + CODE, url: link}).catch(() => {}); }

  // ---------- who am I ----------
  $("who")?.querySelectorAll("button").forEach(b => b.onclick = async () => {
    if (b.dataset.claimed === "1" && !confirm(`Ο/Η ${b.dataset.name} είναι ήδη συνδεδεμένος/η σε άλλο κινητό. Να γίνει αυτό το κινητό δικό του/της;`)) return;
    try { await ISK.api("claim", {player: +b.dataset.id}); location.reload(); } catch (e) {}
  });
  if ($("forget")) $("forget").onclick = async () => { try { await ISK.api("forget"); location.reload(); } catch (e) {} };

  // ---------- position & equipment (investigators) ----------
  // Η θέση στέλνεται και στον server: από αυτήν διαλέγει στόχους το φάντασμα της εφαρμογής.
  const sendPos = () => { if (P && P.cell() && !ended) ISK.api("pos", {cell: P.cell()}).then(j => { if (j.players && JSON.stringify(j.players) !== JSON.stringify(players)) { players = j.players; renderAll(); } }).catch(() => {}); };
  const P = $("segCol") ? ISK.position({onChange: () => { renderEquip(); renderPower(); sendPos(); }}) : null;
  sendPos();
  const GP = ISK.ghostPanel($("autoGhost"), {onAction: () => feed()});
  const inEntry = () => P && P.area()?.id === C.map.entry;
  function renderEquip() {
    if (!P) return;
    const t = mine();
    // Οι θέσεις: πρώτα τα εργαλεία, μετά κάθε αντικείμενο χωριστά (κάθε τεμάχιο πιάνει μία θέση).
    const dd = myDef(), items = [];
    Object.keys(STOCK).forEach(k => { for (let i = 0; i < (dd[k] || 0); i++) items.push(k); });
    if (kerchief && kerchief.mine) items.push("kerchief");
    $("slots").innerHTML = Array.from({length: MAX}, (_, i) => i < t.length
      ? `<div class="slot full">${icon(t[i])}<span>${esc(TOOLS[t[i]].name)}</span></div>`
      : items[i - t.length]
        ? `<div class="slot full">${defIcon(items[i - t.length])}<span>${esc(items[i - t.length] === "kerchief" ? "Μαντήλι" : STOCK[items[i - t.length]][0])}</span></div>`
        : `<div class="slot">Κενή θέση</div>`).join("");
    const n = myPills();
    $("pillHave").innerHTML = `${n ? `Κουβαλάς <b>${n}</b> ${n === 1 ? "ηρεμιστικό" : "ηρεμιστικά"}` : "Δεν κουβαλάς ηρεμιστικά"}<small>Ένα χάπι δίνει +3 λογική. Δεν είναι ενέργεια: το παίρνεις όποτε θέλεις, και εκτός σειράς σου. Κουβαλάς έως ${C.pillCarry}, χωρίς να πιάνουν θέση.</small>`;
    $("pillBtn").disabled = ended || !n;
    const d = myDef();
    $("defRows").innerHTML = Object.keys(DEF).filter(k => d[k] > 0).map(k => {
      const empty = k === "jammer" ? d.jam_empty : 0, ready = d[k] - empty;
      const what = k === "jammer"
        ? `${d[k] === 1 ? "Μία συσκευή" : d[k] + " συσκευές"}${empty ? ` · <span class="off">${empty === d[k] ? "ξεφόρτιστη" : empty + " ξεφόρτιστες"}</span>` : ""}`
        : `${d[k]} ${d[k] === 1 ? "τεμάχιο" : "τεμάχια"}`;
      return `<div class="pillrow">${defIcon(k)}<div class="txt">${esc(DEF[k][0])}<small>${what}</small></div><a class="pillbtn def ${ended || ready < 1 ? "dis" : ""}" href="amyna.php?g=${CODE}&d=${k}">${hunting && ready > 0 ? "Χρήση" : "Άνοιγμα"}</a></div>`;
    }).join("");
    // Λείψανα: σκάψιμο (2 γύροι στη σειρά) και κάψιμο (σε επόμενο γύρο), στον τάφο.
    const G = grave || {cells: [], open: false, burned: false, canBurn: false, dig: null};
    const gw = G.cells.length ? G.cells.join(", ") : "–";
    if (d.spade > 0) {
      const st = G.open ? "Ο τάφος είναι ανοιχτός." : G.dig ? (G.dig.ready ? "Σκάψιμο 1 από 2 · συνέχισε τώρα, αλλιώς ξεκινά από την αρχή." : "Σκάψιμο 1 από 2 · συνεχίζεις στον επόμενο γύρο, χωρίς να φύγεις από τον τάφο.") : `Τάφος στο ${gw}. Το σκάψιμο κρατά 2 γύρους στη σειρά.`;
      $("defRows").insertAdjacentHTML("beforeend", `<div class="pillrow">${defIcon("spade")}<div class="txt">Φτυάρι<small>${st}</small></div><button class="pillbtn" id="digBtn" ${ended || G.open || (G.dig && !G.dig.ready) ? "disabled" : ""}>${G.dig ? "Συνέχισε" : "Σκάψε"}</button></div>`);
    }
    if (d.holy > 0) {
      const here = P && P.cell() ? P.area() : null, inRoom = here && !here.outdoor && here.id !== C.map.entry;
      const S2 = spr || {rooms: {}, need: 3, canNow: true}, n = inRoom ? (S2.rooms[here.id] || 0) : 0;
      const st = !inRoom ? `Στάσου μέσα σε δωμάτιο για να το ραντίσεις. Χρειάζονται ${S2.need} ραντίσματα στο δωμάτιο του φαντάσματος.`
        : `${esc(here.name)}: ${n} από ${S2.need} ραντίσματα.${S2.canNow ? "" : " Ράντισες σε αυτόν τον γύρο· συνεχίζεις στον επόμενο."}`;
      $("defRows").insertAdjacentHTML("beforeend", `<div class="pillrow">${defIcon("holy")}<div class="txt">Ράντισμα με αγιασμό<small>${st}</small></div><button class="pillbtn" id="sprBtn" ${ended || !inRoom || !S2.canNow ? "disabled" : ""}>Ράντισε</button></div>`);
    }
    if (d.salt > 0) {
      const here = P && P.cell() ? P.area() : null, inRoom = here && !here.outdoor && here.id !== C.map.entry;
      const SL = salt || {chance: 0.7, canNow: true};
      const st = `Κουβαλάς ${d.salt}. ` + (!inRoom ? "Στάσου μέσα σε δωμάτιο για να στήσεις την παγίδα." : SL.canNow ? `${esc(here.name)}: στήνεται στο ${Math.round(SL.chance * 100)}% των φορών· κάθε προσπάθεια ξοδεύει ένα αλάτι.` : "Δοκίμασες σε αυτόν τον γύρο· ξαναδοκιμάζεις στον επόμενο.");
      $("defRows").insertAdjacentHTML("beforeend", `<div class="pillrow">${defIcon("salt")}<div class="txt">Παγίδα αλατιού<small>${st}</small></div><button class="pillbtn" id="saltBtn" ${ended || !inRoom || !SL.canNow ? "disabled" : ""}>Στήσε</button></div>`);
    }
    // Εξορκισμός: με το βιβλίο, μέσα σε δωμάτιο.
    if (d.book > 0) {
      const here = P && P.cell() ? P.area() : null, inRoom = here && !here.outdoor && here.id !== C.map.entry;
      const R = reading || {pages: [[]], page: 0, room: null, canNow: true}, n = R.pages.length;
      const mine = inRoom && R.room === here.id && R.page > 0;
      const st = !inRoom ? `Μέσα σε δωμάτιο, διάβασε τον εξορκισμό: μία σελίδα σε κάθε γύρο, ${n} γύρους στη σειρά.`
        : mine ? (R.canNow ? `${esc(here.name)}: διάβασες ${R.page} από ${n}. Συνέχισε τώρα, αλλιώς ξεκινάς από την αρχή.` : `${esc(here.name)}: διάβασες ${R.page} από ${n}. Συνεχίζεις στον επόμενο γύρο, χωρίς να βγεις.`)
        : `${esc(here.name)}: ${n} σελίδες, μία σε κάθε γύρο. Αν σε πιάσει το φάντασμα, το βιβλίο χάνεται.`;
      $("defRows").insertAdjacentHTML("beforeend", `<div class="pillrow">${defIcon("book")}<div class="txt">Βιβλίο εξορκισμού<small>${st}</small></div><button class="pillbtn" id="exBtn" ${ended || !inRoom || (mine && !R.canNow) ? "disabled" : ""}>${mine ? "Συνέχισε" : "Διάβασε"}</button></div>`);
    }
    // Το μαντήλι: ψάξιμο σε κρυψώνα, κάψιμο με σπίρτα.
    {
      const K = kerchief || {hides: [], dropped: null, mine: false, burned: true, canSearch: true}, cell = P && P.cell();
      if (K.mine) {
        $("defRows").insertAdjacentHTML("beforeend", `<div class="pillrow">${defIcon("kerchief")}<div class="txt">Μαντήλι<small>Το κρατάς. ${d.matches > 0 ? "Κάψ' το με τα σπίρτα σου: αν το φάντασμα είναι η Νεράιδα, εξολοθρεύεται." : "Χρειάζεσαι σπίρτα για να το κάψεις."} <a href="#" id="kDrop">Άφησέ το εδώ</a></small></div><button class="pillbtn" id="kBurn" ${ended || !(d.matches > 0) ? "disabled" : ""}>Κάψε</button></div>`);
      } else if (!K.burned && cell && (K.hides.includes(cell) || K.dropped === cell)) {
        const st = K.dropped === cell ? "Εδώ έπεσε το μαντήλι." : "Στέκεσαι σε κρυψώνα.";
        $("defRows").insertAdjacentHTML("beforeend", `<div class="pillrow">${defIcon("kerchief")}<div class="txt">Ψάξιμο<small>${st} ${K.canSearch ? "Ψάξε εδώ: είναι η ενέργεια του γύρου σου." : "Έψαξες σε αυτόν τον γύρο· ξαναψάχνεις στον επόμενο."}</small></div><button class="pillbtn" id="kSearch" ${ended || !K.canSearch ? "disabled" : ""}>Ψάξε</button></div>`);
      }
    }
    // Βρισιές: δεν θέλουν αντικείμενο· τις έχει κάθε ερευνητής.
    {
      const here = P && P.cell() ? P.area() : null, inRoom = here && !here.outdoor && here.id !== C.map.entry;
      const IN = insult || {canNow: true, chance: 0.4};
      const st = !inRoom ? "Μέσα σε δωμάτιο, πες στο κινητό μία βρισιά από τη λίστα." : IN.canNow ? `${esc(here.name)}: πες μία βρισιά από τη λίστα. Πιάνει στο ${Math.round(IN.chance * 100)}% των φορών.` : "Το έβρισες σε αυτόν τον γύρο· ξαναδοκιμάζεις στον επόμενο.";
      $("defRows").insertAdjacentHTML("beforeend", `<div class="pillrow"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 5h16v10H9l-5 4z"/><path d="M8.5 9.5l2 1.5M15.5 9.5l-2 1.5M9 12.5h6"/></svg><div class="txt">Βρισιές<small>${st}</small></div><button class="pillbtn" id="insBtn" ${ended || !inRoom || !IN.canNow ? "disabled" : ""}>Βρίσε το</button></div>`);
    }
    // Μέθοδοι μέσα σε δωμάτιο: ανεκπλήρωτη υπόθεση, αληθινό όνομα, σίδερο στο προσκέφαλο, κύκλος εξορκισμού.
    {
      const here = P && P.cell() ? P.area() : null, inRoom = here && !here.outdoor && here.id !== C.map.entry;
      const row = (ic, title, st, id, label, dis) => `<div class="pillrow">${ic}<div class="txt">${title}<small>${st}</small></div>${id ? `<button class="pillbtn act" id="${id}" ${ended || dis ? "disabled" : ""}>${label}</button>` : ""}</div>`;
      const icToy = '<svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="9" r="4"/><path d="M8 20c0-3 1.8-5 4-5s4 2 4 5M8.5 6.5L7 4.5M15.5 6.5L17 4.5"/></svg>';
      const icName = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 19l2.5-.6L18 7.9a1.8 1.8 0 0 0-2.5-2.5L5 15.9z"/><path d="M14 7l3 3"/></svg>';
      if (toy && inRoom) $("defRows").insertAdjacentHTML("beforeend", row(icToy, "Ανεκπλήρωτη υπόθεση", `Άφησε το χαμένο παιχνίδι εδώ, στο ${esc(here.name)}. Αν είναι το δωμάτιο της Γελλώς, εξολοθρεύεται.`, "questBtn", "Άφησέ το"));
      if (inRoom) $("defRows").insertAdjacentHTML("beforeend", row(icName, "Αληθινό όνομα", `Πες δυνατά ένα όνομα στο ${esc(here.name)} και γράψ' το. Αν είναι το αληθινό όνομα του Στοιχειού, στο δωμάτιό του, εξολοθρεύεται.`, "nameBtn", "Πες το"));
      if (d.knife > 0) {
        const L = lie, cont = L && inRoom && P.cell() === L.cell;
        const st = !inRoom ? "Ξάπλωσε σε κουτάκι δωματίου, με το μαχαίρι στο προσκέφαλο: 2 γύρους στη σειρά, −1 λογική κάθε γύρο."
          : cont ? (L.ready ? "Ξαπλωμένος 1 από 2 γύρους. Μείνε κι αυτόν τον γύρο." : "Ξαπλωμένος 1 από 2 γύρους. Συνεχίζεις στον επόμενο, χωρίς να κουνηθείς.")
          : `${esc(here.name)} · ${P.cell()}: ξάπλωσε 2 γύρους στη σειρά χωρίς να κουνηθείς. Κάθε γύρος −1 λογική.`;
        $("defRows").insertAdjacentHTML("beforeend", row(defIcon("knife"), "Σίδερο στο προσκέφαλο", st, "lieBtn", cont ? "Μείνε" : "Ξάπλωσε", !inRoom || (cont && !L.ready)));
      }
      const CI = circle || {lit: [], alive: [], mine: null, turn: 0};
      if (d.candle > 0 || CI.mine) {
        const lit = CI.lit.map(x => x.name), missing = CI.alive.filter(n => !lit.includes(n));
        const st = CI.mine ? `Το κερί σου καίει. ${missing.length ? "Λείπουν: " + esc(missing.join(", ")) + "." : "Όλοι έχουν ανάψει· πείτε το ξόρκι στον επόμενο γύρο από το τελευταίο κερί."} Μη βγεις από το δωμάτιο.`
          : `Κουβαλάς ${d.candle} · για τον κύκλο εξορκισμού: όλοι οι ζωντανοί στο ίδιο δωμάτιο, ένα κερί ο καθένας.`;
        $("defRows").insertAdjacentHTML("beforeend", CI.mine
          ? row(defIcon("candle"), "Κύκλος εξορκισμού", st, "spellBtn", "Πείτε το ξόρκι", !inRoom)
          : row(defIcon("candle"), "Κεριά", st, "candleBtn", "Άναψε", !inRoom));
      }
    }
    if (d.matches > 0) {
      const st = G.burned ? "Τα λείψανα έχουν καεί." : !G.open ? `Κουβαλάς ${d.matches} ${d.matches === 1 ? "κουτί" : "κουτιά"} · για τα λείψανα (όταν ανοίξει ο τάφος) ή για το μαντήλι.` : G.canBurn ? "Ο τάφος είναι ανοιχτός: κάψε τα λείψανα." : "Ο τάφος μόλις άνοιξε· τα λείψανα καίγονται από τον επόμενο γύρο.";
      $("defRows").insertAdjacentHTML("beforeend", `<div class="pillrow">${defIcon("matches")}<div class="txt">Σπίρτα<small>${st}</small></div><button class="pillbtn" id="burnBtn" ${ended || !G.canBurn || G.burned ? "disabled" : ""}>Κάψε</button></div>`);
    }
    const graveAct = async (act) => {
      if (!P || !P.cell()) { ISK.toast("Διάλεξε πρώτα πού στέκεσαι."); return; }
      if (act === "burn" && !confirm("Καις τα λείψανα; Είναι η μέθοδος «Λείψανα»: αν το φάντασμα είναι ο Βρυκόλακας, εξολοθρεύεται. Αλλιώς θυμώνει πολύ.")) return;
      if (act === "dig" && !confirm(G.dig ? "Συνεχίζεις το σκάψιμο; Είναι η ενέργεια του γύρου σου." : "Σκάβεις τον τάφο; Είναι η ενέργεια του γύρου σου και κρατά 2 γύρους στη σειρά.")) return;
      try {
        const j = await ISK.api(act, {cell: P.cell()}); players = j.players; grave = j.grave;
        if (j.ended) { ended = true; showResult(); renderProvoke(); if (navigator.vibrate) navigator.vibrate([100, 80, 100, 80, 300]); }
        else ISK.toast(act === "burn" ? "Τα λείψανα καίγονται… δεν έπιασε." : j.step === 2 ? "Ο τάφος άνοιξε. Τα λείψανα καίγονται από τον επόμενο γύρο." : j.restart ? "Το σκάψιμο ξεκίνησε από την αρχή (1 από 2)." : "Σκάβεις (1 από 2). Συνέχισε στον επόμενο γύρο.");
        renderAll(); feed();
      } catch (e) {}
    };
    if ($("digBtn")) $("digBtn").onclick = () => graveAct("dig");
    if ($("insBtn")) $("insBtn").onclick = openInsult;
    if ($("exBtn")) $("exBtn").onclick = openExorcism;
    const kAct = async (act, ask) => {
      if (!P || !P.cell()) { ISK.toast("Διάλεξε πρώτα πού στέκεσαι."); return; }
      if (ask && !confirm(ask)) return;
      try {
        const j = await ISK.api(act, {cell: P.cell()}); players = j.players; kerchief = j.kerchief;
        if (j.ended) { ended = true; showResult(); renderProvoke(); if (navigator.vibrate) navigator.vibrate([100, 80, 100, 80, 300]); }
        else if (act === "search") ISK.toast(!j.found ? "Τίποτα εδώ." : j.taken ? "Βρήκες ένα μαντήλι! Το κρατάς." : "Βρήκες ένα μαντήλι, αλλά δεν έχεις ελεύθερη θέση να το πάρεις.");
        else if (act === "kerchief_burn") ISK.toast("Το μαντήλι καίγεται… δεν έπιασε.");
        else ISK.toast("Άφησες το μαντήλι εδώ.");
        renderAll(); feed();
      } catch (e) {}
    };
    if ($("kSearch")) $("kSearch").onclick = () => kAct("search", "Ψάχνεις εδώ; Είναι η ενέργεια του γύρου σου.");
    if ($("kBurn")) $("kBurn").onclick = () => kAct("kerchief_burn", "Καις το μαντήλι; Ξοδεύεται ένα κουτί σπίρτα. Αν το φάντασμα είναι η Νεράιδα, εξολοθρεύεται· αλλιώς θυμώνει πολύ.");
    if ($("kDrop")) $("kDrop").onclick = e => { e.preventDefault(); kAct("kerchief_drop", "Αφήνεις το μαντήλι εδώ; Όποιος ψάξει σε αυτό το κουτάκι θα το βρει."); };
    if ($("saltBtn")) $("saltBtn").onclick = async () => {
      if (!confirm(`Στήνεις παγίδα αλατιού στο ${P.area().name}; Είναι η ενέργεια του γύρου σου και το αλάτι ξοδεύεται, ό,τι κι αν γίνει.`)) return;
      try {
        const j = await ISK.api("salt", {cell: P.cell()}); players = j.players; salt = j.salt;
        if (j.ended) { ended = true; showResult(); renderProvoke(); if (navigator.vibrate) navigator.vibrate([100, 80, 100, 80, 300]); }
        else ISK.toast(j.set ? `Η παγίδα στήθηκε στο ${j.room}… δεν έπιασε.` : `Το αλάτι σκόρπισε· η παγίδα δεν στήθηκε. ${j.left ? "Ξαναδοκίμασε στον επόμενο γύρο." : "Πάρε κι άλλο αλάτι από το φορτηγό."}`);
        renderAll(); feed();
      } catch (e) {}
    };
    if ($("sprBtn")) $("sprBtn").onclick = async () => {
      if (!confirm(`Ραντίζεις το ${P.area().name} με έναν αγιασμό; Είναι η ενέργεια του γύρου σου και ο αγιασμός ξοδεύεται.`)) return;
      try {
        const j = await ISK.api("sprinkle", {cell: P.cell()}); players = j.players; spr = j.sprinkles;
        if (j.ended) { ended = true; showResult(); renderProvoke(); if (navigator.vibrate) navigator.vibrate([100, 80, 100, 80, 300]); }
        else ISK.toast(j.done ? `Τρίτο ράντισμα στο ${j.room}… δεν έπιασε.` : `Ράντισες το ${j.room} (${j.n} από ${spr.need}).`);
        renderAll(); feed();
      } catch (e) {}
    };
    if ($("burnBtn")) $("burnBtn").onclick = () => graveAct("burn");
    if ($("candleBtn")) $("candleBtn").onclick = async () => {
      if (!confirm(`Ανάβεις ένα κερί στο ${P.area().name}; Είναι η ενέργεια της σειράς σου και το κερί λιώνει, ό,τι κι αν γίνει μετά.`)) return;
      try { const j = await ISK.api("candle", {cell: P.cell()}); players = j.players; renderAll(); feed(); ISK.toast(j.left ? `Το κερί ανάβει. Σου μένουν ${j.left}.` : "Το κερί ανάβει. Δεν σου μένουν άλλα."); } catch (e) {}
    };
    const doMethod = async (act, ask, extra = {}) => {
      if (!P || !P.cell()) { ISK.toast("Διάλεξε πρώτα πού στέκεσαι."); return; }
      if (ask && !confirm(ask)) return;
      try {
        const j = await ISK.api(act, Object.assign({cell: P.cell()}, extra)); if (j.players) players = j.players;
        if (j.ended) { ended = true; showResult(); if (navigator.vibrate) navigator.vibrate([100, 80, 100, 80, 300]); }
        else ISK.toast(act === "lie" && j.step === 1 ? "Ξάπλωσες (γύρος 1 από 2). −1 λογική. Μείνε εκεί και στον επόμενο γύρο." : "Η μέθοδος ολοκληρώθηκε… δεν έπιασε.");
        renderAll(); feed();
      } catch (e) {}
    };
    if ($("questBtn")) $("questBtn").onclick = () => doMethod("quest", `Αφήνεις το χαμένο παιχνίδι εδώ, στο ${P.area().name}; Είναι η ενέργεια της σειράς σου.`);
    if ($("nameBtn")) $("nameBtn").onclick = () => { const n = prompt(`Πες δυνατά το όνομα στο ${P.area().name} και γράψ' το εδώ:`); if (n && n.trim()) doMethod("name", "", {text: n.trim()}); };
    if ($("lieBtn")) $("lieBtn").onclick = () => doMethod("lie", lie ? "Μένεις ξαπλωμένος και αυτόν τον γύρο; −1 λογική." : `Ξαπλώνεις στο ${P.cell()} με το μαχαίρι στο προσκέφαλο; Είναι η ενέργεια της σειράς σου, −1 λογική, και πρέπει να μείνεις εκεί και στον επόμενο γύρο.`);
    if ($("spellBtn")) $("spellBtn").onclick = () => doMethod("spell", "Είστε όλοι στο δωμάτιο με τα κεριά αναμμένα και λέτε μαζί το ξόρκι; Είναι η ενέργεια της σειράς σου.");
    lockActs();
    const ok = inEntry() && !ended && (canAct() || (T && T.mine && T.acted === "equip"));
    $("eqBtn").disabled = !ok;
    $("eqhint").className = "eqhint" + (ok ? " ok" : "");
    $("eqhint").textContent = ended ? "Η παρτίδα έχει τελειώσει."
      : ok ? "Είσαι στην Είσοδο, δίπλα στο φορτηγό. Μπορείς να αλλάξεις εργαλεία."
      : `Εργαλεία αλλάζεις μόνο στην Είσοδο (${C.entryRange}), δίπλα στο φορτηγό.`;
  }

  // ---------- equipment sheet ----------
  let pick = [], pPick = 0, dPick = {};
  function renderDefPick() {
    const have = myDef(), truck = S.defense.truck;
    $("defPick").innerHTML = Object.keys(STOCK).filter(k => (have[k] || 0) + (truck[k] || 0) > 0).map(k => {
      const most = (have[k] || 0) + (truck[k] || 0), left = most - dPick[k], full = usedSlots() >= MAX;
      return `<div class="pillpick">${defIcon(k)}<div class="t"><b>${esc(PLURAL[k] || STOCK[k][0])}</b><span>Στο φορτηγό ${left === 1 ? "μένει 1" : "μένουν " + left}${k === "jammer" ? " · φορτίζει εδώ" : ""}</span></div>
        <div class="stepper"><button type="button" data-d="${k}" data-s="-1" ${dPick[k] <= 0 ? "disabled" : ""} aria-label="Ένα λιγότερο">−</button><output>${dPick[k]}</output><button type="button" data-d="${k}" data-s="1" ${dPick[k] >= most || full ? "disabled" : ""} aria-label="Ένα ακόμα">+</button></div></div>`;
    }).join("");
    $("defPick").querySelectorAll("button").forEach(b => b.onclick = () => { dPick[b.dataset.d] += +b.dataset.s; renderSheet(); });
  }
  function renderPills() {
    const truck = S.pills.truck, have = myPills(), most = Math.min(have + truck, C.pillCarry);
    $("ppN").textContent = pPick;
    $("ppMinus").disabled = pPick <= 0;
    $("ppPlus").disabled = pPick >= most;
    const lt = have + truck - pPick;
    $("ppNote").textContent = `Στο φορτηγό ${lt === 1 ? "μένει 1" : "μένουν " + lt}. Κουβαλάς έως ${C.pillCarry}· δεν πιάνουν θέση.`;
  }
  $("ppMinus").onclick = () => { if (pPick > 0) { pPick--; renderPills(); } };
  $("ppPlus").onclick = () => { if (pPick < Math.min(myPills() + S.pills.truck, C.pillCarry)) { pPick++; renderPills(); } };
  const usedSlots = () => pick.length + Object.values(dPick).reduce((a, b) => a + b, 0) + (kerchief && kerchief.mine ? 1 : 0);
  function renderSheet() {
    $("eqlist").innerHTML = TRUCK.map(id => {
      const h = holder(id), other = h && (!me || h.id !== me.id), on = pick.includes(id);
      const full = !on && usedSlots() >= MAX;
      return `<button class="eqopt" data-t="${id}" aria-pressed="${on}" ${other ? "disabled" : ""}>${icon(id)}<div><b>${esc(TOOLS[id].name)}</b><span>${other ? "Το έχει " + esc(h.name) : esc(TOOLS[id].ev) + (full ? " · οι θέσεις είναι γεμάτες" : "")}</span></div></button>`;
    }).join("");
    $("eqlist").querySelectorAll(".eqopt").forEach(b => b.onclick = () => {
      const id = b.dataset.t;
      if (pick.includes(id)) pick = pick.filter(x => x !== id);
      else if (usedSlots() < MAX) pick.push(id);
      else { ISK.toast(`Έχεις ${MAX} θέσεις και είναι γεμάτες. Άφησε κάτι για να πάρεις άλλο.`); return; }
      renderSheet();
    });
    $("eqcount").textContent = `Θέσεις: ${usedSlots()} από ${MAX} · κάθε εργαλείο και κάθε αντικείμενο πιάνει μία`;
    renderPills(); renderDefPick();
  }
  const openEq = () => { pick = [...mine()]; pPick = myPills(); const d = myDef(); dPick = Object.fromEntries(Object.keys(STOCK).map(k => [k, d[k] || 0])); renderSheet(); document.body.classList.add("eqopen"); };
  const closeEq = () => document.body.classList.remove("eqopen");
  if ($("eqBtn")) $("eqBtn").onclick = openEq;
  $("eqClose").onclick = closeEq; $("eqscrim").onclick = closeEq;
  $("eqSave").onclick = async () => {
    try {
      const j = await ISK.api("equip", {cell: P.cell(), tools: pick, pills: pPick, defense: dPick});
      players = j.players; S.pills = j.pills; S.defense = j.defense; closeEq(); renderAll(); feed();
    } catch (e) {}
  };

  if ($("pillBtn")) $("pillBtn").onclick = async () => {
    try {
      const j = await ISK.api("pill");
      players = j.players; setSanity(j.sanity); renderAll(); feed();
      ISK.toast("Πήρες ένα ηρεμιστικό · +3 λογική");
    } catch (e) {}
  };

  // ---------- tools grid & team ----------
  function renderTools() {
    const isInv = me && me.role === "investigator";
    $("tools").innerHTML = TRUCK.map(id => {
      const h = holder(id), my = isInv && h && h.id === me.id;
      const who = my ? '<span class="own">Το κουβαλάς</span>' : h ? `<span>Το έχει ${esc(h.name)}</span>` : "<span>Στο φορτηγό</span>";
      return my
        ? `<a class="tool mine" href="${TOOLS[id].file}?g=${CODE}">${icon(id)}<b>${esc(TOOLS[id].name)}</b>${who}</a>`
        : `<div class="tool off">${icon(id)}<b>${esc(TOOLS[id].name)}</b>${who}</div>`;
    }).join("") + (isInv ? Object.keys(DEF).filter(k => (myDef()[k] || 0) > 0).map(k => {
      const d = myDef(), empty = k === "jammer" && d.jam_empty >= d[k];
      return `<a class="tool mine def" href="amyna.php?g=${CODE}&d=${k}">${defIcon(k)}<b>${esc(DEF[k][0])}</b><span class="own">${empty ? "Ξεφόρτιστη" : k === "jammer" ? "Άμυνα · φορτισμένη" : "Άμυνα · " + d[k] + " τεμ."}</span></a>`;
    }).join("") : "");
    renderTruckPills();
  }
  function renderTruckPills() {
    const {loaded, truck} = S.pills;
    const dl = S.defense.loaded, dt = S.defense.truck;
    const defs = Object.keys(STOCK).filter(k => dl[k] > 0).map(k => `${PLURAL[k] || STOCK[k][0]} ${dt[k]}/${dl[k]}`);
    $("truckPills").innerHTML = (loaded === 0 ? "Δεν φορτώθηκαν ηρεμιστικά σε αυτή την παρτίδα."
      : `Ηρεμιστικά στο φορτηγό: ${truck} από τα ${loaded} που φορτώθηκαν.`)
      + `<br>${defs.length ? "Άμυνες και υλικά στο φορτηγό: " + esc(defs.join(" · ")) + "." : "Δεν φορτώθηκαν άμυνες ούτε υλικά."} Άλλα δεν προστίθενται.`;
  }
  function renderTeam() {
    $("team").innerHTML = players.map(p => `<li><span class="nm">${esc(p.name)}${p.role === "ghost" ? "" : ` · <span class="sv" data-san="${p.id}"></span>`}<small class="${p.role === "ghost" ? "role-ghost" : ""}">${p.role === "ghost" ? "Φάντασμα" : "Ερευνητής"}${p.claimed ? "" : " · δεν έχει μπει ακόμα"}</small></span>
      <span class="eq">${p.role === "ghost" ? "" : (p.tools.length ? p.tools.map(t => esc(TOOLS[t].name)).join("<br>") : "Χωρίς εργαλεία") + (p.pills ? `<br>${p.pills} ${pillWord(p.pills)}` : "") + Object.keys(STOCK).filter(k => p.defense && p.defense[k] > 0).map(k => `<br>${esc(STOCK[k][0])}${p.defense[k] > 1 ? " ×" + p.defense[k] : ""}`).join("")}</span></li>`).join("");
    if (typeof tick === "function") tick();
  }
  function renderAll() { renderTools(); renderTeam(); renderEquip(); renderEvents(); renderGhost(); }

  // ---------- λογική ----------
  // Ο server στέλνει τη λογική όπως ήταν τη στιγμή «now». Το κινητό συνεχίζει να αφαιρεί τη φθορά του χρόνου
  // με τον ίδιο τύπο, ώστε ο αριθμός να κατεβαίνει ζωντανά ανάμεσα στις ενημερώσεις.
  const D = sec => { const m = Math.max(0, sec) / 60; return C.drain[0] * m + C.drain[1] / 2 * m * m; };
  let S = C.sanity, skew = S.now - Date.now() / 1000;
  const fmt = v => v.toFixed(2).replace(".", ",");
  const nowT = () => S.frozen ? S.now : Date.now() / 1000 + skew;
  // Χρόνος παιχνιδιού: ό,τι έστειλε ο server (χωρίς τις παύσεις) και ό,τι πέρασε από τότε, αν δεν είναι σε παύση.
  const gameEl = () => S.frozen ? S.elapsed : S.elapsed + (nowT() - S.now);
  const hasTorch = id => (S.torch || []).includes(+id);
  const multOf = id => S.powerOff && !S.frozen ? (hasTorch(id) ? C.torchMult : C.mult) : 1;
  const sanOf = id => {
    const v = S.values[id]; if (v === undefined) return null;
    return Math.max(0, v - multOf(id) * (D(gameEl()) - D(S.elapsed)));
  };
  function setSanity(s) { S = s; skew = S.now - Date.now() / 1000; tick(); renderTeam(); renderEvents(); renderPower(); renderTruckPills(); if (typeof renderGhost === "function") renderGhost(); }

  // ---------- γενικός ----------
  const atBreaker = () => {
    if (!P || !P.cell()) return false;
    const c = P.cell(), ci = s => ISK.COLS.indexOf(s[0]), ri = s => +s.slice(1), here = P.area()?.id;
    // σε οποιονδήποτε πίνακα ρεύματος του χάρτη, ή ακριβώς δίπλα του μέσα στον ίδιο χώρο
    return (C.breakers || []).some(b => Math.abs(ci(c) - ci(b)) + Math.abs(ri(c) - ri(b)) <= 1 && ISK.areaAt(ci(b), ri(b))?.id === here);
  };
  function renderPower() {
    if (!$("power")) return;
    const off = S.powerOff && !ended;
    $("power").hidden = !off;
    document.body.classList.toggle("blackout", off);
    if (!$("powerOn")) return;
    const ok = off && atBreaker();
    $("powerOn").disabled = !ok || !canAct();
    $("powerHint").className = "eqhint" + (ok ? " ok" : "");
    $("powerHint").textContent = ok ? "Είσαι στον πίνακα ρεύματος. Αυτή είναι η ενέργεια του γύρου σου."
      : `Πήγαινε στο ${C.breaker} ή ακριβώς δίπλα του, μέσα στην ${C.breakerName}.`;
  }
  if ($("powerOn")) $("powerOn").onclick = async () => {
    try { const j = await ISK.api("power_on", {cell: P.cell()}); ISK.toast("Ο γενικός σηκώθηκε. Τα φώτα άναψαν."); setSanity(j.sanity); feed(); } catch (e) {}
  };
  function tick() {
    const el = gameEl();
    document.body.classList.toggle("paused", !!S.paused);
    if ($("pauseCard")) $("pauseCard").hidden = !S.paused;
    if ($("san") && me) {
      const v = sanOf(me.id) ?? 0;
      $("sanVal").innerHTML = fmt(v) + "<small> / 10</small>";
      $("sanBar").style.width = (v * 10) + "%";
      $("san").classList.toggle("low", v <= 3);
      $("san").classList.toggle("panic", v <= 0);
      const mm = Math.floor(el / 60), h = Math.floor(mm / 60);
      $("sanClock").textContent = (h ? h + ":" + String(mm % 60).padStart(2, "0") : mm) + ":" + String(Math.floor(el % 60)).padStart(2, "0");
      const rate = (C.drain[0] + C.drain[1] * el / 60) * (S.powerOff ? multOf(me.id) : 1);
      $("sanRate").textContent = S.paused ? "σε παύση" : S.frozen ? "η παρτίδα έκλεισε" : "−" + fmt(rate) + " ανά λεπτό";
      $("sanNote").textContent = v <= 0 ? "Πανικός: κινείσαι μόνο 2 κουτάκια και δεν χρησιμοποιείς εξοπλισμό, εκτός από ηρεμιστικό."
        : S.powerOff && !S.frozen ? (hasTorch(me.id) ? "Ο γενικός είναι πεσμένος, αλλά έχεις φακό: η λογική σου πέφτει πιο αργά από των άλλων." : "Ο γενικός είναι πεσμένος: η λογική πέφτει διπλάσια. Ένας φακός από το φορτηγό τη φρενάρει.")
        : v <= 3 ? "Αν σε πιάσει τώρα το φάντασμα, γίνεσαι πνεύμα."
        : "Ο χρόνος τρώει τη λογική όλο και πιο γρήγορα.";
    }
    document.querySelectorAll("[data-san]").forEach(e => {
      const v = sanOf(+e.dataset.san); if (v === null) return;
      e.textContent = fmt(v); e.classList.toggle("low", v <= 3);
    });
    const inv = Object.keys(S.values);
    if (inv.length) $("teamSan").textContent = fmt(inv.reduce((a, id) => a + sanOf(id), 0) / inv.length);
  }
  setInterval(tick, 1000);

  // ---------- ενέργειες του φαντάσματος ----------
  let evKind = null, evTargets = [];
  const investigators = () => players.filter(p => p.role === "investigator");
  function renderEvents() {
    if (!$("evs")) return;
    const dis = ended ? "disabled" : "";
    $("evs").innerHTML = Object.entries(C.events).filter(([k]) => k !== "iron").map(([k, [label, d, scope]]) => {
      const off = ended;
      return `<button data-k="${k}" aria-pressed="${evKind === k}" ${off ? "disabled" : ""}><span>${esc(label)}${scope === "all" ? " · όλοι" : ""}</span><span class="d ${d > 0 ? "plus" : ""}">${d > 0 ? "+" : "−"}${Math.abs(d)}</span></button>`;
    }).join("");
    $("evs").querySelectorAll("button").forEach(b => b.onclick = () => { evKind = b.dataset.k; evTargets = []; renderEvents(); });
    const scope = evKind ? C.events[evKind][2] : null;
    $("evPick").hidden = !evKind || scope === "all";
    $("evWho").textContent = scope === "many" ? "Ποιους αφορά; (όσους ήταν στο δωμάτιο)" : "Ποιον αφορά;";
    $("targets").innerHTML = investigators().map(p => `<button data-id="${p.id}" aria-pressed="${evTargets.includes(p.id)}">${esc(p.name)}</button>`).join("");
    $("targets").querySelectorAll("button").forEach(b => b.onclick = () => {
      const id = +b.dataset.id;
      if (scope === "one") evTargets = [id];
      else evTargets = evTargets.includes(id) ? evTargets.filter(x => x !== id) : [...evTargets, id];
      renderEvents();
    });
    $("evSave").disabled = ended || !evKind || (scope !== "all" && !evTargets.length);
    $("undo").disabled = ended;
  }
  if ($("evSave")) {
    $("evSave").onclick = async () => {
      try {
        const j = await ISK.api("sanity", {kind: evKind, players: evTargets});
        ISK.toast(C.events[evKind][0] + " · καταγράφηκε"); evKind = null; evTargets = []; players = j.players; setSanity(j.sanity); renderAll(); feed();
      } catch (e) {}
    };
    $("undo").onclick = async () => {
      if (!confirm("Να αναιρεθεί η τελευταία καταγραφή που έγινε με το χέρι;")) return;
      try { const j = await ISK.api("undo"); players = j.players; setSanity(j.sanity); renderAll(); feed(); } catch (e) {}
    };
  }

  function renderGhost() {}   // ο παίκτης-φάντασμα έχει δική του σελίδα (ghost.php)

  // ---------- ό,τι κάνουν οι ερευνητές στο φάντασμα (θυμός, κρυφός) ----------
  function renderProvoke() {}   // οι μέθοδοι γίνονται πλέον από τον εξοπλισμό
  renderProvoke();
  let toy = C.toy;
  function renderToy() {
    if (!$("toyLine")) return;
    $("toyLine").innerHTML = toy
      ? `<b>Το χαμένο παιχνίδι</b> είναι στο ${esc(toy.name)} · ${esc(toy.floor)}${C.autoGhost ? ". Βάλτε το πιόνι του εκεί στο ταμπλό" : ""}. Για την ανεκπλήρωτη υπόθεση, πάρτε το και αφήστε το στο δωμάτιο του φαντάσματος: σταθείτε εκεί και πατήστε «Ανεκπλήρωτη υπόθεση».`
      : `<b>Το χαμένο παιχνίδι:</b> το φάντασμα δεν το έχει βάλει ακόμα στο ταμπλό.`;
    $("toyLine").innerHTML += `<br><b>Ανάγνωση εξορκισμού</b>: στο δωμάτιο του φαντάσματος, με το βιβλίο από το φορτηγό· μία σελίδα σε κάθε γύρο, 3 γύρους στη σειρά.`;
    $("toyLine").innerHTML += `<br><b>Μαντήλι</b>: είναι κρυμμένο σε μια κρυψώνα. Ψάξτε στεκόμενοι πάνω σε κρυψώνες και κάψτε το με σπίρτα.${kerchief && kerchief.holder ? " Το κρατά: " + esc(kerchief.holder) + "." : kerchief && kerchief.dropped ? " Έπεσε στο " + esc(kerchief.dropped) + "." : ""}`;
    $("toyLine").innerHTML += `<br><b>Βρισιές</b>: στο δωμάτιο του φαντάσματος, πες στο κινητό μία βρισιά από τη λίστα, με «Βρίσε το» στο «Ο εξοπλισμός σου». Πιάνει στο ${Math.round(((insult && insult.chance) || 0.4) * 100)}% των φορών.`;
    $("toyLine").innerHTML += `<br><b>Παγίδα αλατιού</b>: στο δωμάτιο του φαντάσματος, με «Στήσε» στο «Ο εξοπλισμός σου». Στήνεται στο ${Math.round(((salt && salt.chance) || 0.7) * 100)}% των φορών· κάθε προσπάθεια ξοδεύει ένα αλάτι.`;
    $("toyLine").innerHTML += `<br><b>Αγιασμός</b>: ${(spr && spr.need) || 3} ραντίσματα στο δωμάτιο του φαντάσματος, ένα ανά ενέργεια, με «Ράντισε» στο «Ο εξοπλισμός σου».`;
    $("toyLine").innerHTML += `<br><b>Λείψανα</b> (τάφος στο ${esc((grave && grave.cells.join(", ")) || "–")}): σκάψτε με το φτυάρι 2 γύρους στη σειρά και κάψτε τα με τα σπίρτα σε επόμενο γύρο, από «Ο εξοπλισμός σου».`;
  }
  renderToy();
  if ($("nextBtn")) $("nextBtn").onclick = nextTurn;
  renderTurn();

  // ---------- team log (live) ----------
  let lastSig = "", lastScare = 0;
  async function feed() {
    let j; try { j = await ISK.api("feed"); } catch (e) { return; }
    if (j.ended && !ended) { ended = true; showResult(); renderEquip(); renderProvoke(); }
    if (JSON.stringify(j.toy || null) !== JSON.stringify(toy || null)) { toy = j.toy; renderToy(); }
    if (j.grave && JSON.stringify(j.grave) !== JSON.stringify(grave)) { grave = j.grave; renderEquip(); }
    if (j.sprinkles && JSON.stringify(j.sprinkles) !== JSON.stringify(spr)) { spr = j.sprinkles; renderEquip(); }
    if (j.salt && JSON.stringify(j.salt) !== JSON.stringify(salt)) { salt = j.salt; renderEquip(); }
    if (j.insult && JSON.stringify(j.insult) !== JSON.stringify(insult)) { insult = j.insult; renderEquip(); }
    if (j.kerchief && JSON.stringify(j.kerchief) !== JSON.stringify(kerchief)) { kerchief = j.kerchief; renderEquip(); renderToy(); }
    if (j.read && JSON.stringify(j.read) !== JSON.stringify(reading)) { reading = j.read; renderEquip(); }
    if (JSON.stringify(j.circle || null) !== JSON.stringify(circle || null)) { circle = j.circle; renderEquip(); }
    if (JSON.stringify(j.lie || null) !== JSON.stringify(lie || null)) { lie = j.lie; renderEquip(); }
    if (j.turn && JSON.stringify(j.turn) !== JSON.stringify(T)) {
      const was = T && T.mine; T = j.turn; renderTurn(); renderEquip();
      if (T.mine && !was && me && me.role === "investigator") { ISK.toast("Η σειρά σου"); if (navigator.vibrate) navigator.vibrate([120, 60, 120]); }
    }
    const sig = JSON.stringify(j.players);
    if (sig !== lastSig) { lastSig = sig; players = j.players; renderAll(); }
    setSanity(j.sanity);
    GP.update(j);
    document.body.classList.toggle("hunting", !!j.hunt);
    if (hunting !== !!j.hunt) { hunting = !!j.hunt; renderEquip(); }
    // Ένα τρόμαγμα που μόλις έπεσε πάνω σου: μήνυμα και δόνηση.
    if (me && me.role === "investigator") {
      const fresh = j.events.filter(e => e.scare && e.at > lastScare && e.who.includes(me.name));
      if (lastScare && fresh.length) { ISK.toast(fresh[0].reason + " · −" + fmt(Math.abs(fresh[0].delta)) + " λογική"); if (navigator.vibrate) navigator.vibrate([80, 60, 160]); }
      lastScare = Math.max(lastScare || 1, ...j.events.filter(e => e.scare).map(e => e.at));
    }
    const items = [
      ...j.readings.map(r => ({t: r.id, html: `<li><span class="tm">${r.time}</span><span class="w">${esc(r.tool)}<small>${r.player ? esc(r.player) + " · " : ""}${esc(r.cell)} · ${esc(r.room)}</small></span><span class="r ${r.found ? "found" : ""}">${esc(r.result)}</span></li>`, at: r.at})),
      ...j.events.filter(e => e.power).map(e => ({at: e.at, html: `<li><span class="tm">${e.time}</span><span class="w">Ο γενικός σηκώθηκε<small>${esc(e.by)} · έμεινε πεσμένος ${String(e.minutes).replace(".", ",")} λεπτά</small></span><span class="r found">Φως</span></li>`})),
      ...j.events.filter(e => e.glog).map(e => ({at: e.at, html: `<li><span class="tm">${e.time}</span><span class="w">${e.kind === "act" ? "" : '<span class="gx">Φάντασμα · </span>'}${esc(e.title)}<small>${esc(e.detail)}</small></span><span class="r">${e.kind === "hunt" ? '<span class="gx">Κυνήγι</span>' : ""}</span></li>`})),
      ...j.events.filter(e => !e.power && !e.glog).map(e => ({at: e.at, html: `<li><span class="tm">${e.time}</span><span class="w">${e.scare ? '<span class="gx">Φάντασμα · </span>' : ""}${esc(e.reason)}<small>${esc(e.who.join(", "))}${e.by ? " · κατέγραψε " + esc(e.by) : ""}</small></span><span class="r ${e.delta > 0 ? "plus" : "minus"}">${e.delta > 0 ? "+" : "−"}${fmt(Math.abs(e.delta))}</span></li>`})),
    ].sort((a, b) => b.at - a.at);
    $("feed").innerHTML = items.length ? items.map(i => i.html).join("") : '<li class="empty">Κανείς δεν έχει χρησιμοποιήσει εργαλείο ακόμα.</li>';
  }

  // ---------- end & reveal ----------
  $("lost").onclick = async () => {
    if (!confirm("Έγιναν όλοι οι ερευνητές πνεύματα; Η παρτίδα θα κλείσει για όλους με νίκη του φαντάσματος.")) return;
    try { const j = await ISK.api("reveal", {lost: true}); ended = true; render(j); renderEquip(); feed(); } catch (e) {}
  };
  async function showResult() { try { render(await ISK.api("reveal")); $("end").scrollIntoView({behavior: matchMedia("(prefers-reduced-motion: reduce)").matches ? "auto" : "smooth", block: "center"}); } catch (e) {} }
  function render(j) {
    const head = j.how === "method" ? "Το φάντασμα εξολοθρεύτηκε." : j.how === "lost" ? "Το φάντασμα νίκησε." : j.correct ? "Το βρήκατε." : "Λάθος.";
    const sub = j.how === "method" ? `${esc(j.method)}${j.by ? " · " + esc(j.by) : ""}` : j.how === "lost" ? "Όλοι οι ερευνητές έγιναν πνεύματα." : (j.guess ? "Η ομάδα διάλεξε: " + esc(j.guess) : "");
    $("end").innerHTML = `<div class="result">
      <div class="verdict ${j.won ? "win" : "lose"}">${head}</div>
      ${sub ? `<div class="meta">${sub}</div>` : ""}
      <div class="meta">${j.minutes} λεπτά παιχνιδιού · ${j.hunts === 1 ? "1 κυνήγι" : j.hunts + " κυνήγια"}</div>
      <div class="meta" style="margin-top:8px">Το φάντασμα ήταν</div>
      <div class="ghost">${esc(j.ghost)}</div>
      <div class="meta">${esc(j.room)}</div>
      <div class="ev">${j.evidence.map(e => `<span>${esc(e)}</span>`).join("")}</div></div>`;
  }

  renderAll(); feed();
  setInterval(() => { if (!document.hidden) feed(); }, 5000);
  if (ended) showResult();
})();
JS, [
    'me' => $me ? ['id' => (int)$me['id'], 'name' => $me['name'], 'role' => $me['role']] : null,
    'players' => $players, 'tools' => $toolsMeta, 'truck' => isk_truck($game),
    'perPlayer' => isk_slots($game), 'pillCarry' => ISK_PILLS_CARRY, 'entryRange' => $entryRange,
    'sanity' => isk_sanity_state($game), 'events' => ISK_SANITY_EVENTS, 'defense' => ISK_DEFENSE_ITEMS, 'supplies' => ISK_SUPPLIES,
    'scares' => ISK_SCARES, 'provoke' => ISK_PROVOKE, 'toy' => isk_toy_view($game), 'grave' => isk_grave_view($game, $me), 'sprinkles' => isk_sprinkle_view($game, $me), 'salt' => isk_salt_view($game, $me), 'insult' => isk_insult_view($game, $me), 'kerchief' => isk_kerchief_view($game, $me), 'read' => isk_read_view($game, $me), 'circle' => isk_circle_view($game, $me), 'lie' => isk_lie_view($game, $me), 'turn' => isk_turn_view($game, $me), 'ghostPlayer' => (bool)(int)$game['ghost_player'], 'autoGhost' => !(int)$game['ghost_player'],
    'breakers' => isk_map()['breakers'], 'breaker' => $breaker['cell'], 'breakerName' => $breaker['area'], 'mult' => ISK_BLACKOUT_MULT, 'torchMult' => ISK_TORCH_MULT, 'drain' => [ISK_SANITY_RATE, ISK_SANITY_ACCEL],
]);
