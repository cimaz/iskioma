<?php
// Ίσκιωμα — Κάμερα νυχτερινής όρασης.
declare(strict_types=1);
require __DIR__ . '/lib/bootstrap.php';
[$game, $player] = isk_require_player();
$lock = isk_tool_lock($game, $player, 'orb');

isk_head('Κάμερα νυχτερινής όρασης', <<<'CSS'

  .measure{width:100%;border:0;border-radius:var(--r-sm);background:var(--moon);color:var(--on-moon);font-weight:600;font-size:17px;letter-spacing:.02em;height:56px}
  .measure:disabled{opacity:.35;cursor:not-allowed}
  .screen{position:relative;aspect-ratio:3/4;border-radius:var(--r-sm);overflow:hidden;border:1px solid var(--line);background:#050806;touch-action:manipulation;user-select:none;-webkit-user-select:none}
  .screen canvas{position:absolute;inset:0;width:100%;height:100%;display:block}
  .screen.live{cursor:crosshair}
  .screen.captured{border-color:rgba(159,220,200,.6)}
  .off{position:absolute;inset:0;display:flex;align-items:center;justify-content:center;text-align:center;padding:24px;color:var(--ink-muted);font-size:14px;line-height:1.5}
  .flash{position:absolute;inset:0;background:#E8FFF4;opacity:0;pointer-events:none}
  .flash.go{animation:flash .45s ease-out}
  @keyframes flash{0%{opacity:.75}100%{opacity:0}}
  .ring{position:absolute;width:64px;height:64px;margin:-32px 0 0 -32px;border:2px solid #9FDCC8;border-radius:50%;pointer-events:none;opacity:0}
  .ring.go{animation:ring .7s ease-out forwards}
  @keyframes ring{0%{opacity:1;transform:scale(.4)}100%{opacity:0;transform:scale(1.4)}}
  .progress{height:4px;background:var(--surface-raised);border-radius:2px;overflow:hidden}
  .progress b{display:block;height:100%;width:0;background:#8CC9B6}
  .status{font-size:15px;color:var(--ink-muted);min-height:22px}
  .status.found{color:#9FDCC8}
  .hist .t.found{color:#9FDCC8}
CSS, true);
isk_tool_header($game, 'Κάμερα νυχτερινής όρασης', $player, $lock);
isk_position('Πού στήνεις την κάμερα');
?>
  <button class="measure" id="measure" disabled>Στήσε την κάμερα</button>

  <div class="screen" id="screen" aria-label="Ζωντανή εικόνα της κάμερας. Πάτησε πάνω σε ό,τι κινείται για να το καταγράψεις.">
    <canvas id="cv"></canvas>
    <div class="off" id="off">Η κάμερα είναι κλειστή.<br>Διάλεξε θέση και στήσε την.</div>
    <div class="flash" id="flash"></div>
    <div class="ring" id="ring"></div>
  </div>
  <div class="progress" aria-hidden="true"><b id="prog"></b></div>
  <div class="status" id="status" aria-live="polite"></div>

<?php
isk_history('Προηγούμενες καταγραφές', 'Καμία καταγραφή ακόμα.');
isk_foot($game, <<<'JS'
(() => {
  const $ = ISK.$, app = document.body, btn = $("measure");
  const screen=$("screen"), cv=$("cv"), off=$("off"), status=$("status"), prog=$("prog");
  const ctx = cv.getContext("2d");
  const COLS = ISK.COLS;
  let busy = false;
  const P = ISK.position({onChange: () => { resetReadout(); update(); }});
  const HIST = ISK.history(h => `<li><span class="c">${h.code}</span><span class="r">${h.room}</span><span class="t ${h.ok?'found':''}">${h.ok?'Orb':'Τίποτα'}</span></li>`);
  function update(){ btn.disabled = ISK.cfg.ended || busy || !P.valid(); }

  // ---------- canvas sizing ----------
  let W=360, H=480, DPR=1;
  function size(){ const r=screen.getBoundingClientRect(); DPR=Math.min(2,window.devicePixelRatio||1); W=r.width; H=r.height; cv.width=W*DPR; cv.height=H*DPR; ctx.setTransform(DPR,0,0,DPR,0,0); }
  window.addEventListener("resize", size);

  // ---------- scene: a simple night-vision room, varied by room ----------
  let seed=1; const rnd=()=> (seed = (seed*16807) % 2147483647) / 2147483647;
  const FURN = {
    salon:["sofa","table","chair","rug"], dining:["longtable","chair","chair","cabinet"], hall:["clock","rug","bench"],
    corr0:["stairs","chest"], corr1:["stairs","plant"], kitchen:["counter","table","barrel"], store:["crate","crate","barrel","shelf"],
    chapel:["pew","pew","pew","altar"], servant:["bed","bed","table"], bed:["bigbed","wardrobe","rug"], nursery:["crib","rug","horse"],
    library:["shelf","shelf","desk","chair"], guest:["bed","desk","wardrobe"], bath:["tub","basin"], wardrobe:["rack","trunk","mirror"],
    granny:["bed","rocker","table"], music:["piano","chair","chair","gramophone"]
  };
  let scene=null;
  function buildScene(a){
    seed = (a.id.split("").reduce((s,c)=>s+c.charCodeAt(0),0) * 97) % 2147483647 || 7;
    const items = (FURN[a.id]||["chair"]).map(k => ({k, x:.18+rnd()*.64, y:.58+rnd()*.3, s:.8+rnd()*.5}));
    items.sort((p,q)=>p.y-q.y);
    const motes = Array.from({length:7},()=>({x:rnd(),y:.2+rnd()*.7,vx:(rnd()-.5)*.01,vy:(rnd()-.5)*.006,r:.6+rnd()*1.2,a:.15+rnd()*.25}));
    const doorX = .2+rnd()*.5;
    scene = {items, motes, doorX, name:a.name};
  }
  const G = a => `rgba(140,255,170,${a})`;
  function drawRoom(){
    const bw=W*.62, bh=H*.42, bx=(W-bw)/2, by=H*.16;   // back wall
    ctx.fillStyle="#061008"; ctx.fillRect(0,0,W,H);
    // floor & walls in perspective
    ctx.fillStyle="#0B1F10"; ctx.beginPath(); ctx.moveTo(0,H); ctx.lineTo(bx,by+bh); ctx.lineTo(bx+bw,by+bh); ctx.lineTo(W,H); ctx.fill();
    ctx.fillStyle="#0A1A0D"; ctx.fillRect(bx,by,bw,bh);
    ctx.fillStyle="#08150B"; ctx.beginPath(); ctx.moveTo(0,0); ctx.lineTo(bx,by); ctx.lineTo(bx,by+bh); ctx.lineTo(0,H); ctx.fill();
    ctx.beginPath(); ctx.moveTo(W,0); ctx.lineTo(bx+bw,by); ctx.lineTo(bx+bw,by+bh); ctx.lineTo(W,H); ctx.fill();
    ctx.strokeStyle=G(.12); ctx.lineWidth=1;
    for(let i=1;i<8;i++){ const t=i/8; ctx.beginPath(); ctx.moveTo(bx+bw*t,by+bh); ctx.lineTo(W*t,H); ctx.stroke(); }
    // door on back wall
    const dx=bx+bw*scene.doorX, dw=bw*.16, dh=bh*.72;
    ctx.fillStyle="#040A05"; ctx.fillRect(dx,by+bh-dh,dw,dh); ctx.strokeStyle=G(.25); ctx.strokeRect(dx,by+bh-dh,dw,dh);
    // window
    ctx.fillStyle="#0E2A16"; const wx=bx+bw*(scene.doorX>.45?.12:.68), wy=by+bh*.18; ctx.fillRect(wx,wy,bw*.18,bh*.34);
    ctx.strokeStyle=G(.3); ctx.strokeRect(wx,wy,bw*.18,bh*.34); ctx.beginPath(); ctx.moveTo(wx+bw*.09,wy); ctx.lineTo(wx+bw*.09,wy+bh*.34); ctx.stroke();
    // furniture silhouettes
    for(const it of scene.items){
      const x=it.x*W, y=it.y*H, s=it.s*(.55+it.y*.6)*W/360;
      ctx.fillStyle="#123A1C"; ctx.strokeStyle=G(.28); ctx.lineWidth=1.2;
      const box=(w,h,ox=0,oy=0)=>{ ctx.fillRect(x-w*s/2+ox*s,y-h*s+oy*s,w*s,h*s); ctx.strokeRect(x-w*s/2+ox*s,y-h*s+oy*s,w*s,h*s); };
      switch(it.k){
        case "rug": ctx.fillStyle="#0F2D17"; ctx.beginPath(); ctx.ellipse(x,y,70*s,18*s,0,0,7); ctx.fill(); ctx.stroke(); break;
        case "sofa": box(110,34); box(110,14,0,-30); break;
        case "table": case "desk": box(60,26); break;
        case "longtable": box(150,24); break;
        case "chair": box(22,36); break;
        case "bench": case "pew": box(100,20); break;
        case "clock": box(20,110); break;
        case "cabinet": case "wardrobe": case "shelf": case "rack": box(50,110); break;
        case "counter": box(130,48); break;
        case "barrel": ctx.beginPath(); ctx.ellipse(x,y-20*s,16*s,22*s,0,0,7); ctx.fill(); ctx.stroke(); break;
        case "crate": case "chest": case "trunk": box(42,34); break;
        case "stairs": for(let i=0;i<6;i++) box(70-i*6,8,0,-i*10); break;
        case "altar": box(60,30); box(6,30,0,-30); box(26,6,0,-50); break;
        case "bed": box(60,30); break;
        case "bigbed": box(100,38); break;
        case "crib": box(50,40); break;
        case "horse": box(40,18); box(10,14,14,-16); break;
        case "tub": ctx.beginPath(); ctx.ellipse(x,y-16*s,60*s,20*s,0,0,7); ctx.fill(); ctx.stroke(); break;
        case "basin": box(30,40); break;
        case "mirror": ctx.beginPath(); ctx.ellipse(x,y-50*s,16*s,30*s,0,0,7); ctx.fill(); ctx.stroke(); break;
        case "rocker": box(26,40); break;
        case "piano": box(90,40); break;
        case "gramophone": box(20,20); ctx.beginPath(); ctx.ellipse(x+8*s,y-34*s,16*s,10*s,-.5,0,7); ctx.stroke(); break;
        default: box(40,40);
      }
    }
  }
  // grain
  const noise = document.createElement("canvas"); noise.width=90; noise.height=120; const nctx=noise.getContext("2d");
  const nimg = nctx.createImageData(90,120);
  function grain(){
    for(let i=0;i<nimg.data.length;i+=4){ const v=Math.random()*255; nimg.data[i]=v*.55; nimg.data[i+1]=v; nimg.data[i+2]=v*.6; nimg.data[i+3]=255; }
    nctx.putImageData(nimg,0,0);
    ctx.save(); ctx.globalAlpha=.1; ctx.imageSmoothingEnabled=false; ctx.drawImage(noise,0,0,W,H); ctx.restore();
  }
  function overlay(t, elapsed){
    // scanlines
    ctx.fillStyle="rgba(0,0,0,.18)"; for(let y=0;y<H;y+=3) ctx.fillRect(0,y,W,1);
    // vignette
    const g=ctx.createRadialGradient(W/2,H/2,H*.25,W/2,H/2,H*.75); g.addColorStop(0,"rgba(0,0,0,0)"); g.addColorStop(1,"rgba(0,0,0,.7)");
    ctx.fillStyle=g; ctx.fillRect(0,0,W,H);
    // HUD
    ctx.font="500 12px 'Fira Mono', ui-monospace, monospace"; ctx.textBaseline="top";
    if (Math.floor(t/500)%2===0){ ctx.fillStyle="#E3786F"; ctx.beginPath(); ctx.arc(18,20,5,0,7); ctx.fill(); }
    ctx.fillStyle=G(.85); ctx.fillText("REC", 28, 14);
    ctx.textAlign="right"; ctx.fillText("CAM 1", W-14, 14);
    const s = Math.floor(elapsed/1000), cs=Math.floor((elapsed%1000)/10);
    ctx.fillText(`03:1${7+Math.floor(s/60)}:${String(s%60).padStart(2,"0")}.${String(cs).padStart(2,"0")}`, W-14, H-26);
    ctx.textAlign="left"; ctx.fillText(`${cur.code} · ${scene.name.toUpperCase()}`, 14, H-26);
    // corner brackets
    ctx.strokeStyle=G(.5); ctx.lineWidth=1.5; const m=10,l=18;
    [[m,m+30,1,1],[W-m,m+30,-1,1],[m,H-m-34,1,-1],[W-m,H-m-34,-1,-1]].forEach(([x,y,sx,sy])=>{ ctx.beginPath(); ctx.moveTo(x,y+sy*l); ctx.lineTo(x,y); ctx.lineTo(x+sx*l,y); ctx.stroke(); });
  }

  // ---------- orb model (demo; settings come later) ----------
  const DUR = 15000;
  let live=false, t0=0, raf=0, orbs=[], captured=false, sawOrb=false;
  function planOrbs(n){
    orbs=[];
    if (n >= 1) orbs.push(mkOrb(2500+Math.random()*7000));
    if (n >= 2) orbs.push(mkOrb(10000+Math.random()*3000));
  }
  function mkOrb(start){
    const x0=.2+Math.random()*.6, y0=.25+Math.random()*.45;
    return {start, dur:1700+Math.random()*700, x0, y0, dx:(Math.random()-.5)*.35, dy:(Math.random()-.4)*.25, r:5+Math.random()*4, ph:Math.random()*6};
  }
  function orbPos(o, el){
    const p=(el-o.start)/o.dur; if (p<0||p>1) return null;
    const x=(o.x0+o.dx*p+Math.sin(p*5+o.ph)*.03)*W, y=(o.y0+o.dy*p+Math.cos(p*4+o.ph)*.025)*H;
    const a=Math.sin(Math.PI*p)*(.75+Math.random()*.25);
    return {x,y,a,r:o.r};
  }
  function drawOrb(o){
    const g=ctx.createRadialGradient(o.x,o.y,0,o.x,o.y,o.r*3.2);
    g.addColorStop(0,`rgba(235,255,240,${o.a})`); g.addColorStop(.25,`rgba(170,255,200,${o.a*.8})`); g.addColorStop(1,"rgba(120,255,160,0)");
    ctx.fillStyle=g; ctx.beginPath(); ctx.arc(o.x,o.y,o.r*3.2,0,7); ctx.fill();
  }
  function frame(now){
    const el=now-t0;
    drawRoom();
    // dust motes: dim, slow — not evidence
    for(const m of scene.motes){ m.x=(m.x+m.vx*.1+1)%1; m.y=Math.min(.95,Math.max(.15,m.y+m.vy*.1)); ctx.fillStyle=G(m.a); ctx.beginPath(); ctx.arc(m.x*W,m.y*H,m.r,0,7); ctx.fill(); }
    for(const o of orbs){ const p=orbPos(o,el); if(p){ sawOrb=true; drawOrb(p); } }
    grain(); overlay(now, el);
    prog.style.width = Math.min(100, el/DUR*100) + "%";
    if (el >= DUR) return stop();
    raf=requestAnimationFrame(frame);
  }
  let cur=null;
  async function start(){
    busy=true; update();
    let n;
    try { n = (await ISK.api("measure", {tool:"orb", cell:P.cell()})).orbs; }
    catch(e){ busy=false; update(); return; }
    const a=P.area(); cur={code:P.cell(), room:a.name};
    buildScene(a); size(); planOrbs(n);
    live=true; captured=false; sawOrb=false; off.style.display="none";
    screen.classList.add("live"); screen.classList.remove("captured");
    status.className="status"; status.textContent="Ζωντανή εικόνα. Αν δεις κάτι να κινείται, πάτησέ το.";
    screen.scrollIntoView({behavior:"smooth", block:"center"});
    t0=performance.now(); raf=requestAnimationFrame(frame);
  }
  function stop(){
    cancelAnimationFrame(raf); live=false; busy=false; screen.classList.remove("live");
    if (!captured){
      status.className="status";
      status.textContent = sawOrb ? "Κάτι πέρασε μπροστά από τον φακό, αλλά δεν το κατέγραψες." : "Η κάμερα δεν κατέγραψε τίποτα.";
      log(false, sawOrb);
    }
    btn.textContent="Παρακολούθησε ξανά"; update();
  }
  screen.addEventListener("pointerdown", e => {
    if (!live || captured) return;
    const r=screen.getBoundingClientRect(), x=e.clientX-r.left, y=e.clientY-r.top, el=performance.now()-t0;
    const ring=$("ring"); ring.style.left=x+"px"; ring.style.top=y+"px"; ring.classList.remove("go"); void ring.offsetWidth; ring.classList.add("go");
    const hit = orbs.map(o=>orbPos(o,el)).find(p => p && p.a>.15 && Math.hypot(p.x-x,p.y-y) < 60);
    if (hit){
      captured=true; screen.classList.add("captured");
      const f=$("flash"); f.classList.remove("go"); void f.offsetWidth; f.classList.add("go");
      status.className="status found"; status.textContent="Orb καταγράφηκε.";
      navigator.vibrate?.([40,30,120]); log(true, false);
    } else {
      status.className="status"; status.textContent="Τίποτα εκεί. Μόνο σκόνη στον αέρα.";
    }
  });
  btn.onclick = () => { if(!busy) start(); };
  function log(ok, missed){
    HIST.add({code:cur.code, room:cur.room, ok});
    ISK.api("log", {tool:"orb", cell:cur.code, found:ok, missed}).catch(()=>{});
  }

  function resetReadout(){
    if (live) { cancelAnimationFrame(raf); live=false; busy=false; }
    off.style.display="flex"; screen.classList.remove("captured","live"); prog.style.width="0";
    status.className="status"; status.textContent=""; btn.textContent="Στήσε την κάμερα";
    ctx.clearRect(0,0,cv.width,cv.height);
  }
  update();
})();
JS, ['locked' => (bool)$lock]);
