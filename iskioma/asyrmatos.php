<?php
// Ίσκιωμα — Ασύρματος.
declare(strict_types=1);
require __DIR__ . '/lib/bootstrap.php';
[$game, $player] = isk_require_player();
$lock = isk_tool_lock($game, $player, 'radio');

isk_head('Ασύρματος', <<<'CSS'

  .card{background:var(--surface);border:1px solid var(--line);border-radius:var(--r-sm);padding:16px;display:flex;flex-direction:column;gap:12px}
  .lights{display:grid;grid-template-columns:1fr 1fr;gap:6px;background:var(--surface-raised);border:1px solid var(--line);border-radius:var(--r-sm);padding:4px}
  .lights button{height:40px;border:0;border-radius:2px;background:transparent;color:var(--ink-muted);font-weight:500;font-size:15px;display:flex;align-items:center;justify-content:center;gap:8px}
  .lights button[aria-pressed="true"]{background:var(--surface);color:var(--ink);box-shadow:inset 0 0 0 1px var(--line)}
  .lights svg{width:16px;height:16px}
  .qs{display:flex;flex-wrap:wrap;gap:8px}
  .q{border:1px solid var(--line);background:var(--surface-raised);border-radius:var(--r-round);padding:9px 14px;font-size:15px;font-family:var(--serif)}
  .q[aria-pressed="true"]{background:var(--moon);color:var(--on-moon);border-color:var(--moon)}
  .measure{width:100%;border:0;border-radius:var(--r-sm);background:var(--moon);color:var(--on-moon);font-weight:600;font-size:17px;letter-spacing:.02em;height:56px}
  .measure:disabled{opacity:.35;cursor:not-allowed}

  /* radio */
  .radio{background:#0E161C;border:1px solid var(--line);border-radius:14px;padding:16px;display:flex;flex-direction:column;gap:14px;position:relative;overflow:hidden}
  .radio.answered{border-color:rgba(140,201,182,.6)}
  .lcd{background:#0B1412;border:1px solid #1E2B28;border-radius:6px;padding:10px 12px;display:flex;justify-content:space-between;align-items:baseline;font-family:"Fira Mono",ui-monospace,monospace;color:#8CC9B6}
  .lcd .f{font-size:34px;letter-spacing:.02em;font-variant-numeric:tabular-nums;text-shadow:0 0 8px rgba(140,201,182,.45)}
  .lcd .u{font-size:12px;opacity:.8;letter-spacing:.08em}
  .lcd.idle{color:#2C3B38} .lcd.idle .f{text-shadow:none}
  .dial{position:relative;height:26px;border-top:1px solid var(--line);border-bottom:1px solid var(--line);background:repeating-linear-gradient(90deg,var(--line) 0 1px,transparent 1px 10px)}
  .dial i{position:absolute;top:-4px;bottom:-4px;width:2px;background:#C23A3A;left:30%;box-shadow:0 0 6px rgba(194,58,58,.7)}
  canvas#wave{width:100%;height:70px;display:block}
  .sig{display:flex;gap:4px;align-items:flex-end;height:22px}
  .sig b{width:8px;background:var(--line);border-radius:1px}
  .sig b.on{background:#8CC9B6}
  .row2{display:flex;justify-content:space-between;align-items:center}
  .answer{min-height:64px;display:flex;align-items:center;justify-content:center;text-align:center;font-family:var(--serif);font-size:40px;letter-spacing:.14em;color:#9FDCC8;text-shadow:0 0 14px rgba(140,201,182,.6)}
  .answer.glitch{animation:glitch .9s steps(6) 1}
  @keyframes glitch{0%{opacity:0;transform:translateX(-4px) skewX(8deg)}30%{opacity:1;transform:translateX(3px)}60%{opacity:.5;transform:translateX(-2px) skewX(-5deg)}100%{opacity:1;transform:none}}
  .answer.static{font-family:var(--sans);font-size:15px;letter-spacing:0;color:var(--ink-muted);text-shadow:none;font-style:normal}
  .snd{display:flex;align-items:center;gap:8px;font-size:13px;color:var(--ink-muted)}
  .voice{display:flex;justify-content:space-between;align-items:center;gap:12px;font-size:12px;color:var(--ink-muted)}
  .status{font-size:15px;color:var(--ink-muted);min-height:22px}
  .status.found{color:#9FDCC8}
  .hist .t.found{color:#9FDCC8}
  .hist li{grid-template-columns:44px 1fr auto}
CSS, true);
isk_tool_header($game, 'Ασύρματος', $player, $lock);
isk_position('Πού στέκεσαι');
?>
  <section class="card" aria-label="Συνθήκες και ερώτηση">
    <div class="label">Φώτα στο δωμάτιο</div>
    <div class="lights">
      <button id="lOn" aria-pressed="true"><svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.4"><circle cx="8" cy="7" r="4"/><path d="M6 12h4M6.5 14h3M8 1v1M2 7H1M15 7h-1M3 2.5l.7.7M13 2.5l-.7.7"/></svg>Αναμμένα</button>
      <button id="lOff" aria-pressed="false"><svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.4"><circle cx="8" cy="7" r="4"/><path d="M6 12h4M6.5 14h3M2 2l12 12"/></svg>Σβηστά</button>
    </div>
    <div class="label">Ερώτηση</div>
    <div class="qs" id="qs"></div>
  </section>

  <button class="measure" id="measure" disabled>Ρώτα στον ασύρματο</button>

  <section class="radio" id="radio" aria-live="polite">
    <div class="lcd idle" id="lcd"><span class="f" id="freq">--,-</span><span class="u">MHz · FM</span></div>
    <div class="dial"><i id="needle"></i></div>
    <canvas id="wave"></canvas>
    <div class="row2">
      <div class="sig" id="sig"><b style="height:5px"></b><b style="height:9px"></b><b style="height:13px"></b><b style="height:17px"></b><b style="height:21px"></b></div>
      <label class="snd"><input type="checkbox" id="sound" checked> Ήχος και φωνή</label>
    </div>
    <div class="answer static" id="answer">Ο ασύρματος είναι κλειστός.</div>
  </section>
  <div class="status" id="status"></div>
  <div class="voice"><span id="voiceInfo">Έλεγχος φωνής...</span><button class="linkbtn" id="sample">Δοκιμή φωνής</button></div>

<?php
isk_history('Προηγούμενες ερωτήσεις', 'Καμία ερώτηση ακόμα.');
isk_foot($game, <<<'JS'
(() => {
  const $ = ISK.$;
  const measureBtn=$("measure"), radio=$("radio"), lcd=$("lcd"), freqEl=$("freq"), needle=$("needle"), answerEl=$("answer"), status=$("status");
  let busy = false, dark = false, q = null;
  const P = ISK.position({onChange: () => { resetReadout(); refreshBtn(); }});
  const HIST = ISK.history(h => `<li><span class="c">${h.code}</span><span class="r">${h.room} · ${h.q}</span><span class="t ${h.reply?'found':''}">${h.reply ? '«'+h.reply+'»' : 'Παράσιτα'}</span></li>`);
  function refreshBtn(){ measureBtn.disabled = ISK.cfg.ended || busy || q === null || !P.valid(); }

  // ---------- questions ----------
  const QUESTIONS = ISK.cfg.questions.map(t => ({t}));
  const qs=$("qs");
  QUESTIONS.forEach((Q,i)=>{
    const b=document.createElement("button"); b.className="q"; b.textContent=Q.t; b.setAttribute("aria-pressed","false");
    b.onclick=()=>{ q=i; [...qs.children].forEach((c,j)=>c.setAttribute("aria-pressed",String(j===i))); refreshBtn(); };
    qs.appendChild(b);
  });
  function setDark(v){ dark=v; $("lOn").setAttribute("aria-pressed",String(!v)); $("lOff").setAttribute("aria-pressed",String(v)); }
  $("lOn").onclick=()=>setDark(false); $("lOff").onclick=()=>setDark(true);

  // ---------- spirit-box model (demo; settings come later) ----------
  // ---------- audio ----------
  let ac=null, noiseSrc=null, noiseGain=null, bp=null;
  function audioStart(){
    if (!$("sound").checked) return;
    try{
      ac = ac || new (window.AudioContext||window.webkitAudioContext)();
      const len=ac.sampleRate*2, buf=ac.createBuffer(1,len,ac.sampleRate), d=buf.getChannelData(0);
      for(let i=0;i<len;i++) d[i]=Math.random()*2-1;
      noiseSrc=ac.createBufferSource(); noiseSrc.buffer=buf; noiseSrc.loop=true;
      bp=ac.createBiquadFilter(); bp.type="bandpass"; bp.frequency.value=1800; bp.Q.value=.8;
      noiseGain=ac.createGain(); noiseGain.gain.value=0;
      noiseSrc.connect(bp).connect(noiseGain).connect(ac.destination); noiseSrc.start();
    }catch(e){ noiseSrc=null; }
  }
  function audioChop(){ if(!noiseGain) return; noiseGain.gain.setTargetAtTime(Math.random()<.35?0.01:0.09+Math.random()*.06, ac.currentTime, .01); bp.frequency.setTargetAtTime(900+Math.random()*2600, ac.currentTime, .02); }
  function audioStop(){ try{ if(noiseGain) noiseGain.gain.setTargetAtTime(0, ac.currentTime, .05); const s=noiseSrc; setTimeout(()=>{ try{s&&s.stop();}catch(e){} },300); }catch(e){} noiseSrc=null; noiseGain=null; }
  // ---------- ghost voice ----------
  // Uses the phone's own Greek text-to-speech, chopped word by word over radio static and a low drone.
  let greekVoice=null;
  function pickVoice(){
    const vs = ("speechSynthesis" in window) ? speechSynthesis.getVoices() : [];
    const el = vs.filter(v => v.lang && v.lang.toLowerCase().startsWith("el"));
    greekVoice = el.find(v=>/google/i.test(v.name)) || el.find(v=>/melina|ελλην/i.test(v.name)) || el[0] || null;
    const info=$("voiceInfo");
    if (!("speechSynthesis" in window)) info.textContent="Η συσκευή δεν υποστηρίζει φωνή· οι απαντήσεις φαίνονται μόνο ως κείμενο.";
    else if (greekVoice) info.textContent="Φωνή φαντάσματος: "+greekVoice.name;
    else info.textContent="Δεν βρέθηκε ελληνική φωνή στη συσκευή· οι απαντήσεις φαίνονται μόνο ως κείμενο.";
  }
  if ("speechSynthesis" in window){ pickVoice(); speechSynthesis.onvoiceschanged = pickVoice; }
  function unlockSpeech(){            // iOS: sound and speech must start inside a tap
    try{ ac = ac || new (window.AudioContext||window.webkitAudioContext)(); if (ac.state==="suspended") ac.resume();
      if ("speechSynthesis" in window){ const u=new SpeechSynthesisUtterance(" "); u.volume=0; speechSynthesis.speak(u); } }catch(e){}
  }
  let drone=null;
  function droneStart(){
    if (!$("sound").checked) return;
    try{
      ac = ac || new (window.AudioContext||window.webkitAudioContext)();
      const o=ac.createOscillator(), o2=ac.createOscillator(), g=ac.createGain(), lfo=ac.createOscillator(), lg=ac.createGain();
      o.type="sawtooth"; o.frequency.value=55; o2.type="sine"; o2.frequency.value=82.4;
      lfo.frequency.value=5.5; lg.gain.value=.025; lfo.connect(lg).connect(g.gain);
      const lp=ac.createBiquadFilter(); lp.type="lowpass"; lp.frequency.value=320;
      g.gain.value=0; g.gain.setTargetAtTime(.05, ac.currentTime, .3);
      o.connect(lp); o2.connect(lp); lp.connect(g).connect(ac.destination); o.start(); o2.start(); lfo.start();
      drone={o,o2,lfo,g};
    }catch(e){ drone=null; }
  }
  function droneStop(){ if(!drone) return; const d=drone; drone=null; try{ d.g.gain.setTargetAtTime(0, ac.currentTime, .4); setTimeout(()=>{ try{ d.o.stop(); d.o2.stop(); d.lfo.stop(); }catch(e){} }, 1500); }catch(e){} }
  function burst(ms){            // short crackle between words
    if (!$("sound").checked || !ac) return;
    try{
      const len=Math.floor(ac.sampleRate*ms/1000), buf=ac.createBuffer(1,len,ac.sampleRate), d=buf.getChannelData(0);
      for(let i=0;i<len;i++) d[i]=(Math.random()*2-1)*(Math.random()<.3?1:.3);
      const src=ac.createBufferSource(), f=ac.createBiquadFilter(), g=ac.createGain();
      src.buffer=buf; f.type="bandpass"; f.frequency.value=1400+Math.random()*1500; g.gain.value=.12;
      src.connect(f).connect(g).connect(ac.destination); src.start();
    }catch(e){}
  }
  function sayWord(w){
    return new Promise(res=>{
      try{
        const u=new SpeechSynthesisUtterance(w.toLowerCase());
        u.lang="el-GR"; if (greekVoice) u.voice=greekVoice;
        u.pitch=.05+Math.random()*.2; u.rate=.5+Math.random()*.15; u.volume=1;
        u.onend=res; u.onerror=res; speechSynthesis.speak(u);
        setTimeout(res, 2600);   // never hang if the engine stays silent
      }catch(e){ res(); }
    });
  }
  async function speak(text){
    if (!$("sound").checked || !("speechSynthesis" in window) || !greekVoice) return;
    speechSynthesis.cancel(); droneStart();
    const words=text.split(/\s+/);
    for (let i=0;i<words.length;i++){
      burst(120+Math.random()*120);
      await new Promise(r=>setTimeout(r,140));
      // sometimes the first syllable breaks through before the word: "ΚΟ... ΚΟΝΤΑ"
      if (i===0 && words[i].length>3 && Math.random()<.5){ await sayWord(words[i].slice(0,2)); burst(160); await new Promise(r=>setTimeout(r,180)); }
      await sayWord(words[i]);
    }
    burst(200); setTimeout(droneStop, 300);
  }

  // ---------- visuals ----------
  const cv=$("wave"), wctx=cv.getContext("2d"); let WW=300, WH=70;
  function wsize(){ const r=cv.getBoundingClientRect(), d=Math.min(2,devicePixelRatio||1); WW=r.width; WH=r.height; cv.width=WW*d; cv.height=WH*d; wctx.setTransform(d,0,0,d,0,0); }
  function drawWave(amp, voice){
    wctx.clearRect(0,0,WW,WH); wctx.strokeStyle= voice ? "#9FDCC8" : "#8CC9B6"; wctx.lineWidth=1.4; wctx.beginPath();
    for(let x=0;x<=WW;x+=3){
      const n=(Math.random()*2-1)*amp*(voice?0.35:1);
      const s= voice ? Math.sin(x/9+performance.now()/60)*amp*Math.sin(Math.PI*x/WW) : 0;
      const y=WH/2+n*WH*.42+s*WH*.42; x?wctx.lineTo(x,y):wctx.moveTo(x,y);
    }
    wctx.stroke();
  }
  function sig(n){ [...$("sig").children].forEach((b,i)=>b.classList.toggle("on", i<n)); }
  window.addEventListener("resize", wsize);

  // ---------- asking ----------
  const DUR=4200;
  measureBtn.onclick = async () => {
    if (busy) return;
    busy=true; refreshBtn(); wsize(); unlockSpeech();
    radio.scrollIntoView({behavior:'smooth', block:'center'});
    const a=P.area(), code=P.cell(), Q=QUESTIONS[q], wasDark=dark;
    let reply;
    try { reply = (await ISK.api("measure", {tool:"radio", cell:code, dark:wasDark, q})).reply; }
    catch(e){ busy=false; refreshBtn(); return; }
    radio.classList.remove("answered"); lcd.classList.remove("idle");
    answerEl.className="answer static"; answerEl.textContent="«"+Q.t+"»";
    status.className="status"; status.textContent="Σάρωση συχνοτήτων...";
    audioStart();
    const t0=performance.now(); let f=87.5, last=0;
    (function tick(now){
      const el=now-t0;
      if (now-last>70){
        last=now; f+= .3 + Math.random()*.6; if (f>108) f=87.5;
        freqEl.textContent=f.toFixed(1).replace(".",","); needle.style.left=((f-87.5)/20.5*96+2)+"%";
        sig(Math.floor(Math.random()*3)); audioChop();
      }
      drawWave(.25+Math.random()*.5, false);
      if (el<DUR) return requestAnimationFrame(tick);
      audioStop();
      if (reply){
        radio.classList.add("answered"); sig(5);
        answerEl.className="answer glitch"; answerEl.textContent=reply;
        status.className="status found"; status.textContent="Μια φωνή μέσα από τα παράσιτα.";
        navigator.vibrate?.([30,40,30,40,140]); speak(reply);
        let k=0; (function vo(){ drawWave(.7,true); if(++k<70) requestAnimationFrame(vo); else drawWave(.08,false); })();
      } else {
        sig(0); drawWave(.12,false);
        answerEl.className="answer static";
        answerEl.textContent = wasDark ? "Μόνο παράσιτα." : "Μόνο παράσιτα. Με αναμμένα φώτα ο ασύρματος δεν πιάνει τίποτα.";
        status.textContent="";
      }
      HIST.add({code, room:a.name, q:Q.t, reply});
      busy=false; refreshBtn();
    })(t0);
  };

  function resetReadout(){
    if (busy) return;
    radio.classList.remove("answered"); lcd.classList.add("idle"); freqEl.textContent="--,-"; sig(0);
    answerEl.className="answer static"; answerEl.textContent="Ο ασύρματος είναι κλειστός."; status.textContent="";
    wctx.clearRect(0,0,cv.width,cv.height);
  }


  $("sample").onclick = () => { unlockSpeech(); if (!greekVoice) pickVoice(); speak("ΠΙΣΩ ΣΟΥ"); };
  wsize(); refreshBtn();
})();
JS, ['questions' => array_map(fn($q) => $q[0], ISK_QUESTIONS), 'locked' => (bool)$lock]);
