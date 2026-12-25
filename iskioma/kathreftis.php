<?php
// Ίσκιωμα — Καθρέφτης.
declare(strict_types=1);
require __DIR__ . '/lib/bootstrap.php';
[$game, $player] = isk_require_player();
$lock = isk_tool_lock($game, $player, 'mirror');

isk_head('Καθρέφτης', <<<'CSS'

  .measure{width:100%;border:0;border-radius:var(--r-sm);background:var(--moon);color:var(--on-moon);font-weight:600;font-size:17px;letter-spacing:.02em;height:56px;display:flex;align-items:center;justify-content:center;gap:10px}
  .measure:disabled{opacity:.35;cursor:not-allowed}
  .cost{font-size:12px;font-weight:600;background:rgba(13,12,16,.25);border-radius:var(--r-round);padding:3px 8px}

  /* mirror */
  .stage{display:flex;flex-direction:column;align-items:center;padding:8px 0 0}
  .frame{position:relative;width:min(78vw,300px);aspect-ratio:3/4;border-radius:50%;padding:14px;
      background:radial-gradient(circle at 30% 25%,#D5DEE3,#8A979F 45%,#4E5A62 100%);
      box-shadow:0 0 0 2px #2A343B, inset 0 0 0 3px #5C6870, 0 18px 40px rgba(0,0,0,.6)}
  .frame::before{content:"";position:absolute;inset:6px;border-radius:50%;border:2px dotted rgba(60,40,15,.6)}
  .glass{position:relative;width:100%;height:100%;border-radius:50%;overflow:hidden;background:#0A0A0D;box-shadow:inset 0 0 30px rgba(0,0,0,.9)}
  .glass video,.glass canvas.room{position:absolute;inset:0;width:100%;height:100%;object-fit:cover}
  .glass video{transform:scaleX(-1);filter:grayscale(.7) sepia(.35) brightness(.5) contrast(1.25)}
  .shadow{position:absolute;left:50%;top:8%;width:62%;height:92%;transform:translateX(-50%);opacity:0;filter:blur(3px);pointer-events:none}
  .shadow.show{animation:appear var(--d,1500ms) ease-in-out forwards}
  @keyframes appear{0%{opacity:0;transform:translateX(calc(-50% + var(--sx,0px))) scale(.96)}35%{opacity:.9}70%{opacity:.8}100%{opacity:0;transform:translateX(calc(-50% + var(--ex,0px))) scale(1.03)}}
  .fog{position:absolute;inset:0;background:radial-gradient(ellipse at 50% 55%,rgba(220,225,230,.55),rgba(200,205,210,.25) 55%,rgba(0,0,0,0) 80%);opacity:0;pointer-events:none}
  .fog.on{animation:fog 2.2s ease-out forwards}
  @keyframes fog{0%{opacity:.95}100%{opacity:0}}
  .vig{position:absolute;inset:0;border-radius:50%;background:radial-gradient(ellipse at 50% 45%,rgba(0,0,0,0) 45%,rgba(0,0,0,.75) 100%);pointer-events:none}
  .shine{position:absolute;inset:0;border-radius:50%;background:linear-gradient(125deg,rgba(255,255,255,.10) 0 18%,transparent 19% 60%,rgba(255,255,255,.05) 61% 66%,transparent 67%);pointer-events:none}
  canvas.grain{position:absolute;inset:0;width:100%;height:100%;opacity:.12;mix-blend-mode:screen;pointer-events:none}
  .closed{position:absolute;inset:0;display:flex;align-items:center;justify-content:center;text-align:center;padding:30px;color:var(--ink-muted);font-family:var(--serif);font-style:italic;font-size:16px}
  .handle{width:34px;height:70px;margin-top:-6px;border-radius:0 0 16px 16px;background:linear-gradient(90deg,#4E5A62,#A9CBDC 45%,#4E5A62)}
  .seen .frame{box-shadow:0 0 0 2px #2A343B, inset 0 0 0 3px #5C6870, 0 0 40px rgba(140,201,182,.35)}
  .opts{display:flex;justify-content:space-between;align-items:center;gap:10px;font-size:13px;color:var(--ink-muted)}
  .status{font-size:15px;color:var(--ink-muted);min-height:22px;text-align:center}
  .status.found{color:#9FDCC8}
  .sanity{font-size:13px;color:var(--ink-muted);text-align:center}
  .sanity b{color:#E3786F;font-weight:600}
  .hist .t.found{color:#9FDCC8}
CSS, false);
isk_tool_header($game, 'Καθρέφτης', $player, $lock);
isk_position('Πού στέκεσαι');
?>
  <button class="measure" id="measure" disabled>Κοίτα στον καθρέφτη <span class="cost">−1 λογική</span></button>

  <section class="stage" aria-live="polite">
    <div class="frame">
      <div class="glass" id="glass">
        <canvas class="room" id="room"></canvas>
        <video id="video" playsinline muted hidden></video>
        <svg class="shadow" id="shadow" viewBox="30 48 40 92" preserveAspectRatio="xMidYMax meet" aria-hidden="true"><path fill="#020203" stroke="rgba(159,220,200,.22)" stroke-width="1.2" d="M50 52 A8.5 8.5 0 1 0 50 69 A8.5 8.5 0 1 0 50 52 Z M50 71 C44 71 39.5 74 39 81 L36 136 H64 L61 81 C60.5 74 56 71 50 71 Z"/></svg>
        <canvas class="grain" id="grain"></canvas>
        <div class="fog" id="fog"></div>
        <div class="vig"></div><div class="shine"></div>
        <div class="closed" id="closed">Ο καθρέφτης είναι σκεπασμένος.</div>
      </div>
    </div>
    <div class="handle" aria-hidden="true"></div>
  </section>
  <div class="status" id="status"></div>
  <div class="sanity" id="sanity"></div>
  <div class="opts"><label><input type="checkbox" id="useCam" checked> Χρήση μπροστινής κάμερας</label><span id="camInfo"></span></div>

<?php
isk_history('Προηγούμενες ματιές', 'Καμία ματιά ακόμα.');
isk_foot($game, <<<'JS'
(() => {
  const $ = ISK.$, app = document.body, btn = $("measure");
  const video=$("video"), room=$("room"), rctx=room.getContext("2d"), grain=$("grain"), gctx=grain.getContext("2d");
  const shadow=$("shadow"), fog=$("fog"), closed=$("closed"), status=$("status");
  let busy = false, spent = 0;
  const P = ISK.position({onChange: () => { resetReadout(); update(); }});
  const HIST = ISK.history(h => `<li><span class="c">${h.code}</span><span class="r">${h.room}</span><span class="t ${h.saw?'found':''}">${h.saw?'Σκιά':'Τίποτα'}</span></li>`);
  function update(){ btn.disabled = ISK.cfg.ended || busy || !P.valid(); }

  // ---------- fallback reflection: a dark room behind you ----------
  function drawRoom(){
    const r=room.getBoundingClientRect(), d=Math.min(2,devicePixelRatio||1); const W=r.width, H=r.height;
    room.width=W*d; room.height=H*d; rctx.setTransform(d,0,0,d,0,0);
    let g=rctx.createLinearGradient(0,0,0,H); g.addColorStop(0,"#26222A"); g.addColorStop(1,"#2E261E"); rctx.fillStyle=g; rctx.fillRect(0,0,W,H);
    rctx.fillStyle="#0A090B"; rctx.fillRect(W*.58,H*.28,W*.24,H*.5);                 // doorway
    rctx.strokeStyle="rgba(169,203,220,.15)"; rctx.lineWidth=2; rctx.strokeRect(W*.58,H*.28,W*.24,H*.5);
    rctx.fillStyle="#221C16"; rctx.fillRect(0,H*.78,W,H*.22);                         // floor
    const c=rctx.createRadialGradient(W*.22,H*.62,0,W*.22,H*.62,W*.45);               // candle glow
    c.addColorStop(0,"rgba(169,203,220,.35)"); c.addColorStop(1,"rgba(169,203,220,0)"); rctx.fillStyle=c; rctx.fillRect(0,0,W,H);
    rctx.fillStyle="#A9CBDC"; rctx.beginPath(); rctx.ellipse(W*.22,H*.6,2.5,5,0,0,7); rctx.fill();
    rctx.fillStyle="#3A3226"; rctx.fillRect(W*.21,H*.61,W*.02,H*.06);
  }
  let grainRaf=0;
  function grainLoop(){
    const w=90,h=120; grain.width=w; grain.height=h; const img=gctx.createImageData(w,h);
    (function f(){ for(let i=0;i<img.data.length;i+=4){ const v=Math.random()*255; img.data[i]=img.data[i+1]=img.data[i+2]=v; img.data[i+3]=255; } gctx.putImageData(img,0,0); grainRaf=requestAnimationFrame(f); })();
  }

  // ---------- camera (used only while looking; nothing is stored) ----------
  let stream=null;
  async function camOn(){
    if (!$("useCam").checked || !navigator.mediaDevices?.getUserMedia) return false;
    try{
      stream = await navigator.mediaDevices.getUserMedia({video:{facingMode:"user"}, audio:false});
      video.srcObject=stream; video.hidden=false; await video.play(); $("camInfo").textContent=""; return true;
    }catch(e){ $("camInfo").textContent="Η κάμερα δεν είναι διαθέσιμη· βλέπεις την αντανάκλαση του δωματίου."; return false; }
  }
  function camOff(){ if (stream){ stream.getTracks().forEach(t=>t.stop()); stream=null; } video.hidden=true; video.srcObject=null; }

  // ---------- sound ----------
  let ac=null;
  function whoosh(){
    try{
      ac = ac || new (window.AudioContext||window.webkitAudioContext)();
      const len=ac.sampleRate*1.6, buf=ac.createBuffer(1,len,ac.sampleRate), d=buf.getChannelData(0);
      for(let i=0;i<len;i++) d[i]=(Math.random()*2-1);
      const s=ac.createBufferSource(), f=ac.createBiquadFilter(), g=ac.createGain();
      s.buffer=buf; f.type="lowpass"; f.frequency.setValueAtTime(200,ac.currentTime); f.frequency.linearRampToValueAtTime(900,ac.currentTime+.6); f.frequency.linearRampToValueAtTime(150,ac.currentTime+1.5);
      g.gain.setValueAtTime(0,ac.currentTime); g.gain.linearRampToValueAtTime(.18,ac.currentTime+.5); g.gain.linearRampToValueAtTime(0,ac.currentTime+1.5);
      s.connect(f).connect(g).connect(ac.destination); s.start();
    }catch(e){}
  }

  // ---------- looking ----------
  const LOOK=6000;
  btn.onclick = async () => {
    if (busy) return;
    busy=true; update();
    try{ ac = ac || new (window.AudioContext||window.webkitAudioContext)(); ac.resume?.(); }catch(e){}
    const a=P.area(), code=P.cell();
    const camP = camOn();                       // ask for the camera inside the tap
    let appears;
    try { appears = (await ISK.api("measure", {tool:"mirror", cell:code})).shadow; }
    catch(e){ await camP; camOff(); busy=false; update(); return; }
    spent++; $("sanity").innerHTML = `Λογική που ξόδεψες στον καθρέφτη: <b>−${spent}</b>`;
    app.classList.remove("seen"); status.className="status"; status.textContent="Κοιτάς στο θαμπό γυαλί...";
    closed.style.display="none"; drawRoom();
    await camP;
    fog.classList.remove("on"); void fog.offsetWidth; fog.classList.add("on");
    if (!grainRaf) grainLoop();
    let saw=false;
    if (appears){
      const at = 1800 + Math.random()*2400, dur = 1300 + Math.random()*500, side = Math.random()<.5 ? -1 : 1;
      shadow.style.left = (50 + side*(14+Math.random()*10)) + "%";
      shadow.style.setProperty("--d", dur+"ms");
      shadow.style.setProperty("--sx", (side*-8)+"px"); shadow.style.setProperty("--ex", (side*10)+"px");
      setTimeout(()=>{ shadow.classList.remove("show"); void shadow.getBoundingClientRect(); shadow.classList.add("show"); whoosh(); navigator.vibrate?.([30,60,140]); saw=true; }, at);
    }
    setTimeout(()=>{
      camOff(); shadow.classList.remove("show");
      if (saw){ app.classList.add("seen"); status.className="status found"; status.textContent="Μια σκιά στάθηκε πίσω σου στον καθρέφτη."; }
      else { status.className="status"; status.textContent="Μόνο το δικό σου είδωλο. Τίποτα άλλο."; }
      closed.style.display="flex"; closed.textContent = saw ? "Δεν θέλεις να ξανακοιτάξεις." : "Ο καθρέφτης είναι σκεπασμένος.";
      HIST.add({code, room:a.name, saw});
      busy=false; update();
    }, LOOK);
  };

  function resetReadout(){
    if (busy) return;
    app.classList.remove("seen"); status.className="status"; status.textContent="";
    closed.style.display="flex"; closed.textContent="Ο καθρέφτης είναι σκεπασμένος.";
  }
  if (!navigator.mediaDevices?.getUserMedia) $("camInfo").textContent = "Χωρίς κάμερα: θα βλέπεις την αντανάκλαση του δωματίου.";
  update();
})();
JS, ['locked' => (bool)$lock]);
