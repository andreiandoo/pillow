<?php
$story_id = (int) get_query_var('pp_story_id');
if(!$story_id){ wp_die('Missing story_id'); }

// token SSE
$token    = (string) get_post_meta($story_id, '_bs_stream_token', true);
$tokenExp = (int)    get_post_meta($story_id, '_bs_stream_token_exp', true);
if (!$token || time() > $tokenExp) {
  $token = wp_generate_password(24, false, false);
  update_post_meta($story_id, '_bs_stream_token', $token);
  update_post_meta($story_id, '_bs_stream_token_exp', time() + 30*60);
}
$stream_url  = rest_url('bedtimestories/v1/stories/stream');
$stream_full = add_query_arg(['story_id'=>$story_id,'token'=>$token], $stream_url);

// numele copilului pentru header
$child_name = get_post_meta($story_id, '_bs_child_name', true);
if (!$child_name) { $child_name = get_post_meta($story_id, 'child_name', true); }
$child_name = $child_name ?: __('your child','bedtimestories');

// paleta
$C_BG = '#fffbf6'; $C_SKY='#d6e7fa'; $C_LAV='#e6e4ff'; $C_PEACH='#ffd9d6'; $C_LIME='#e7f3b6';
?>
<!doctype html><html <?php language_attributes(); ?>><head>
<meta charset="<?php bloginfo('charset'); ?>">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title><?php echo esc_html__('The Story of Who — Live Story','bedtimestories'); ?></title>
<style>
:root{
  --c-bg: <?php echo $C_BG ?>;
  --c-sky: <?php echo $C_SKY ?>;
  --c-lav: <?php echo $C_LAV ?>;
  --c-peach: <?php echo $C_PEACH ?>;
  --c-lime: <?php echo $C_LIME ?>;
}
*{box-sizing:border-box}
body{margin:0; background:#0b0b10; color:#fed9d5; font:16px/1.6 ui-sans-serif, system-ui, -apple-system, Segoe UI, Roboto, Inter, "SF Pro Text", sans-serif;}
a{color:inherit}

/* ===== TOP STICKY BAR ===== */
.topbar{
  position:sticky; top:0; z-index:50;background: #0b0b10;
}
/* ===== Decor cer/noapte (parallax) ===== */
#layers{
  height:200px; left:0; overflow:hidden; position:absolute; top:0; width:100vw; z-index:20;
}
#layers .layer{
  background-size:auto 100%; background-position:50% 0; background-repeat:repeat-x;
  height:200px; left:0; position:absolute; top:0; transform:translate3d(0,0,0); width:200vw;
}
@keyframes twinkle { from{opacity:.3} to{opacity:1} }
@keyframes layer-1 { from{transform:translate3d(0,0,0)} to{transform:translate3d(-689px,0,0)} }
@keyframes layer-2 { from{transform:translate3d(0,0,0)} to{transform:translate3d(-699px,0,0)} }
@keyframes layer-3 { from{transform:translate3d(0,0,0)} to{transform:translate3d(-699px,0,0)} }
@keyframes layer-4 { from{transform:translate3d(0,0,0)} to{transform:translate3d(-480px,0,0)} }
@keyframes layer-5 { from{transform:translate3d(0,0,0)} to{transform:translate3d(-486px,0,0)} }

#layers .layer:nth-child(1){
  animation: twinkle 10s ease-in -5s infinite alternate, layer-1 344s linear infinite;
  background-image: url('https://i.imgur.com/9beLKl9.png');
}
#layers .layer:nth-child(2){
  animation: twinkle 3s ease-in -3s infinite alternate, layer-2 349s linear infinite;
  background-image: url('https://i.imgur.com/46MRYFa.png');
}
#layers .layer:nth-child(3){
  animation: twinkle 3.5s ease-in infinite alternate, layer-3 349s linear infinite;
  background-image: url('https://i.imgur.com/46MRYFa.png');
}
#layers .layer:nth-child(4){
  animation: twinkle 4s ease-in -2s infinite alternate, layer-4 240s linear infinite;
  background-image: url('https://i.imgur.com/BqkETyl.png');
}
#layers .layer:nth-child(5){
  animation: twinkle 5.5s ease-in infinite alternate, layer-5 243s linear infinite;
  background-image: url('https://i.imgur.com/x1GB77K.png');
}
#layers:before{
  animation: 500ms linear 3s shooting-star;
  background-image: url('https://i.imgur.com/ilhrli3.png');
  background-size:72px 50px; content:' '; height:50px; left:80%; position:absolute; top:-50px; width:72px; z-index:100;
}
@keyframes shooting-star {
  0% { opacity:1; transform:translate3d(0,0,0) }
  25%{ opacity:1 }
  100%{ opacity:0; transform:translate3d(-270px,180px,0) }
}

.topbar-inner{
  max-width: 1200px;
  margin: 0 auto;
  padding: 14px 18px;
  display: flex;
  align-items: center;
  justify-content: center;
  flex-direction: column;
  text-align: center;
  gap:1rem;
  position:relative; z-index:30;
}

#topTitle{
  font-weight:800; letter-spacing:.2px; line-height:1.2;
  font-size: clamp(1.1rem, 1rem + 1.2vw, 1.6rem);
}
.progress-wrap{
  min-width: 320px; max-width: 420px; width:40%;
}
.pbar{
  height:8px; background:rgba(148,163,184,.25); border-radius:999px; overflow:hidden;
  box-shadow: inset 0 0 0 1px rgba(148,163,184,.12);
}
#stepsBar{
  height:100%; width:0%;
  background:linear-gradient(90deg, #6366f1, #22d3ee);
  transition:width .5s ease;
}
#stepsProgress{
  font-size:.8rem; opacity:.9; margin-bottom:6px; text-align:right;
}

/* ===== LAYOUT ===== */
.wrap{display:flex; flex-direction:column; gap:18px; padding:22px; max-width:900px; margin:0 auto;}
.left{ display:flex }
.stage{
  display:inline-flex; gap:10px; align-items:center; background:#0f172a; color:#fff; border-radius:12px; padding:10px 12px;
  border:1px solid rgba(148,163,184,.18);
  justify-content:center; margin:0 auto;
}
.stage > div {
  display:flex; align-items:center; gap:8px;
}
.dot{ width:12px; height:12px; border-radius:50%; background:linear-gradient(135deg,#6366f1,#22d3ee); animation:pulse 1.2s ease-in-out infinite alternate; }
@keyframes pulse{ from{transform:scale(.9)} to{transform:scale(1.15)} }

/* ===== WAIT ROTATOR ===== */
.wait{
  display:flex; gap:14px; align-items:center;
  padding:14px 16px; border-radius:14px; color:#0b1026;
  background: radial-gradient(1200px 200px at -10% 0%, var(--c-lime), transparent 60%),
              radial-gradient(1200px 220px at 110% 10%, var(--c-peach), transparent 55%),
              #ffffff;
  border:1px solid #e5e7eb;
}
.wait-icon{
  width:44px; height:44px; border-radius:12px;
  background: linear-gradient(135deg,#6366f1,#22d3ee); display:grid; place-items:center; color:white; font-weight:800;
  box-shadow: 0 6px 20px rgba(34,211,238,.25);
}
.wait-body{flex:1; min-width:0;}
.wait-title{font-weight:700; font-size:.95rem; color:#0b1026;}
.wait-desc{font-size:.9rem; opacity:.8; margin-top:2px;}
.wait-cta{
  display:flex; gap:8px; flex-wrap:wrap;
}
.wait-cta a{
  display:inline-block; padding:6px 10px; border-radius:10px; font-size:.85rem; text-decoration:none;
  border:1px solid rgba(2,6,23,.08); background:#0f172a; color:#fff;
}
.wait-ghost{ background:#fff; color:#0f172a; }

/* ===== STORY PANEL ===== */
.right{
  background:#fff; border:1px solid #e5e7eb; border-radius:16px; padding:18px 20px; min-height:60vh; max-height:50vh;overflow-y:scroll;color:#0b1026;
}
h1#title{ font-family: 'Playfair Display', ui-serif, Georgia, 'Literata', serif; font-weight:800; letter-spacing:.2px; margin:.3rem 0 1rem; font-size: clamp(1.6rem, 1.2rem + 2vw, 2.2rem); color:#0b1026; }
#plan{ color:#334155; background:linear-gradient(90deg, #f8fafc, #fff); border:1px dashed #cbd5e1; border-radius:12px; padding:12px 14px; }
.story-plan h2 { margin: 0; }
.story-stream p{
  margin: .6rem 0; font-size: clamp(1.03rem, 1rem + .3vw, 1.15rem);
  opacity:0; transform: translateY(8px);
}
.revealed{ opacity:1 !important; transform: translateY(0) !important; transition: all .5s ease; }

/* typewriter effect */
.typer { position:relative; display:inline; background: linear-gradient(90deg, #0f172a 0 0) left/0% 100% no-repeat; color: #000; }
.typer.show { color: inherit; background-size: 0 100%; }
.typer.cursor::after{
  content:''; display:inline-block; width:1px; height:1.1em; background:#0f172a; margin-left:1px; animation: caret 1s steps(1) infinite;
}
@keyframes caret { 50% { opacity: 0; } }

/* scene subtitles (dacă apar) */
.story-stream h3{
  font-family: 'Playfair Display', ui-serif, Georgia, serif;
  font-weight:700; font-size:1.1rem; margin:1.1rem 0 .5rem; color:#334155; position:relative; display:inline-block;
}
.story-stream h3:after{ content:''; position:absolute; left:0; right:0; bottom:-4px; height:3px; border-radius:3px; background: linear-gradient(90deg, #6366f1, #22d3ee); }

/* overlay */
#bs-finish-overlay .h-6{ color:#0f172a; }
</style>
</head>
<body>

  <!-- ===== TOP STICKY BAR (brand + title + progress) ===== -->
  <div class="topbar">
    <div id="layers">
      <div class="layer"></div>
      <div class="layer"></div>
      <div class="layer"></div>
      <div class="layer"></div>
      <div class="layer"></div>
    </div>
    
    <div class="topbar-inner">
      <div>
        <div id="topTitle" class="font-seuss text-2xl mt-1">
          <span class="">The story of</span>
          <span class="text-brand-gold"><?php echo $child_name; ?></span>
        </div>
      </div>
      <div class="progress-wrap">
        <div class="pbar"><div id="stepsBar"></div></div>
      </div>
    </div>
  </div>

  <div class="wrap">
    <!-- LEFT: doar .stage -->
    <aside class="left">
      <div class="stage">
        <span class="dot"></span>
        <div>
          <div id="stage" style="font-weight:600;">Planning…</div>
          <div id="next" style="opacity:.8; font-size:.85rem;">We’ll write the opening in a moment.</div>
        </div>
      </div>
    </aside>

    <!-- WAIT ROTATOR (separat, mai elegant) -->
    <section id="wait-rotator" class="wait" aria-live="polite">
      <div class="wait-icon">★</div>
      <div class="wait-body">
        <div class="wait-title" id="wait-title">Upgrade: Story + Images</div>
        <div class="wait-desc" id="wait-desc">
          Turn your story into a fully illustrated book, image per scene.
        </div>
      </div>
      <div class="wait-cta">
        <a href="/pricing" target="_blank" rel="noopener">See plans</a>
        <a class="wait-ghost" href="/covers" target="_blank" rel="noopener">Custom cover</a>
      </div>
    </section>

    <!-- RIGHT: story -->
    <main class="right">
      <h1 id="title"></h1>
      <div id="plan"></div>
      <div id="content" class="story-stream prose max-w-none" id="js-live-text"></div>

      <section id="reflect" hidden class="mt-6">
        <h3><?php echo esc_html__('Reflective questions','bedtimestories'); ?></h3>
        <ul id="reflect-list" style="padding-left:1.3rem; margin:.3rem 0;"></ul>
      </section>
    </main>
  </div>

<script>
(function(){
  // ====== OVERLAY + DONE ======
  function showOverlay(){
    if (document.getElementById('bs-finish-overlay')) return;
    const wrap = document.createElement('div');
    wrap.id = 'bs-finish-overlay';
    wrap.className = 'fixed inset-0 z-50 bg-black/40 backdrop-blur-sm flex items-center justify-center';
    wrap.innerHTML = `
      <div class="bg-white rounded-2xl shadow p-6 text-center space-y-3" style="width:320px;">
        <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6 mx-auto animate-spin" fill="none" viewBox="0 0 24 24" stroke="currentColor">
          <circle cx="12" cy="12" r="10" stroke-width="4" class="opacity-20"></circle>
          <path d="M4 12a 8 8 0 018-8" stroke-width="4" stroke-linecap="round"></path>
        </svg>
        <p class="text-sm" style="color:#0f172a;"><?php echo esc_js(__('We’re crafting your bedtime story…','bedtimestories')); ?></p>
        <p class="text-xs" style="color:#334155;"><?php echo esc_js(__('Please wait','bedtimestories')); ?></p>
      </div>`;
    document.body.appendChild(wrap);
  }
  window.BS_LIVE_DONE = function(nextUrl){
    try { showOverlay(); } catch(_){}
  };

  // ====== SELECTORI ======
  const $ = (s) => document.querySelector(s);
  const content = $('#content');
  const planBox = $('#plan');
  const titleEl = $('#title');
  const stageEl = $('#stage');
  const nextEl  = $('#next');
  const topTitle= $('#topTitle');

  // ====== WAIT ROTATOR (îmbunătățit) ======
  (function initWait(){
    const titleEl = document.getElementById('wait-title');
    const descEl  = document.getElementById('wait-desc');
    const variants = [
      { t: "<?php echo esc_js(__('Upgrade: Story + Images','bedtimestories')); ?>", d: "<?php echo esc_js(__('Turn your story into a fully illustrated book, image per scene.','bedtimestories')); ?>" },
      { t: "<?php echo esc_js(__('Custom Cover','bedtimestories')); ?>", d: "<?php echo esc_js(__('Get a personalized cover featuring your child as the hero.','bedtimestories')); ?>" },
      { t: "<?php echo esc_js(__('Print & Ship','bedtimestories')); ?>", d: "<?php echo esc_js(__('Order a beautifully printed keepsake for your child.','bedtimestories')); ?>" }
    ];
    let i=0;
    const render = () => { if(titleEl&&descEl){ titleEl.textContent = variants[i].t; descEl.textContent = variants[i].d; } i=(i+1)%variants.length; };
    render();
    setInterval(render, 6000);
  })();

  // ====== PROGRESS (în header) ======
  const stepsBar = document.getElementById('stepsBar');
  const stepsPct = document.getElementById('stepsProgress'); // poate lipsi în DOM; e ok
  let steps = []; // [{label, state:'pending'|'active'|'done'}]

  // nou: progres fracțional în pasul activ
  const progress = { activeIndex: 0, activePartial: 0, lastSeq: -1 };

  function renderProgress(){
    const total = steps.length || 1;
    const doneCount = steps.filter(s => s.state === 'done').length;

    // dacă e finalul, forțează 100%
    if (doneCount >= total){
      if (stepsBar) stepsBar.style.width = '100%';
      if (stepsPct) stepsPct.textContent = '100%';
      return;
    }

    // contribuția pasului activ (0..0.95 dintr-un pas)
    const partial = Math.max(0, Math.min(0.95, progress.activePartial || 0));

    const pct = Math.round(((doneCount + partial) / total) * 100);
    if (stepsBar) stepsBar.style.width = pct + '%';
    if (stepsPct) stepsPct.textContent = pct + '%';
  }

  function buildSteps(sceneTitles){
    steps = [];
    steps.push({label: "<?php echo esc_js(__('Writing the opening…','bedtimestories')); ?>", state:'active'});
    (sceneTitles || []).forEach((t)=>{ steps.push({ label: t || 'Scene', state:'pending'}); });
    progress.activeIndex = 0;
    progress.activePartial = 0.05; // debutează cu un mic avans vizual
    progress.lastSeq = -1;
    renderProgress();
  }

  function setStepActive(index){
    steps.forEach((s,i)=>{
      if (i < index) s.state='done';
      else if (i === index) s.state='active';
      else s.state='pending';
    });
    progress.activeIndex = Math.max(0, Math.min(index, steps.length-1));
    progress.activePartial = 0.05; // reset pe pasul curent
    renderProgress();
  }

  // ====== TYPEWRITER ======
  async function typeParagraph(pEl, plain){
    pEl.classList.remove('revealed');
    pEl.innerHTML = '';
    const span = document.createElement('span');
    span.className = 'typer cursor';
    pEl.appendChild(span);

    const delay = (ms)=> new Promise(r=>setTimeout(r, ms));
    const speed = 16 + Math.random()*10;
    for (let i=0;i<plain.length;i++){
      span.textContent = plain.slice(0,i+1);
      if (i===0) pEl.classList.add('revealed');
      await delay(speed);
    }
    span.classList.remove('cursor');
  }

  // ====== SSE ======
  const streamUrl = <?php echo json_encode($stream_full); ?>;
  const es = new EventSource(streamUrl);
  const seen = new Set();
  const H = s => { let h=0,i=0; for(;i<s.length;i++) h=((h<<5)-h + s.charCodeAt(i))|0; return 'h'+h; };

  es.onmessage = async (e) => {
    try{
      const msg = JSON.parse(e.data);

      if (msg.type === 'plan'){
        if (msg.title){ if (titleEl) titleEl.textContent = msg.title; }
        if (planBox) planBox.innerHTML = msg.html || '';
        if (stageEl && nextEl){
          stageEl.textContent = '<?php echo esc_js(__('Writing the opening…','bedtimestories')); ?>';
          nextEl.textContent  = '<?php echo esc_js(__('We will reveal paragraphs as they arrive.','bedtimestories')); ?>';
        }
        const titles = Array.isArray(msg.scenes) ? msg.scenes.map(s=>s.title||'') : [];
        buildSteps(titles);
        return;
      }

      if (msg.type === 'status'){
        if (stageEl) stageEl.textContent = msg.message || 'Working…';
        if (nextEl)  nextEl.textContent  = msg.next || '';
        // mic impuls de progres pe status (opțional)
        progress.activePartial = Math.min(0.2, (progress.activePartial||0) + 0.03);
        renderProgress();
        return;
      }

      if (msg.type === 'para'){
        const html = String(msg.html||'');
        const key = H(html);
        if (seen.has(key)) return;
        seen.add(key);

        // heading-uri
        const wrap = document.createElement('div');
        wrap.innerHTML = html;
        wrap.querySelectorAll('h3').forEach(h=>{
          const el = document.createElement('h3');
          el.textContent = h.textContent || '';
          content.appendChild(el);
        });

        // paragrafe cu mașina de scris
        const ps = Array.from(wrap.querySelectorAll('p'));
        for (const p of ps){
          const pEl = document.createElement('p');
          content.appendChild(pEl);
          const plain = p.textContent || '';
          await typeParagraph(pEl, plain);

          // crește progresul în timpul scenei curente, pe fiecare paragraf
          if (typeof msg.seq === 'number'){
            const currentIndex = Math.min((msg.seq||0)+1, steps.length-1); // +1 fiindcă 0 = opening
            if (progress.lastSeq !== msg.seq){
              // schimbare scenă: setăm pasul activ și resetăm fracția
              setStepActive(currentIndex);
              progress.lastSeq = msg.seq;
              progress.activePartial = 0.12;
            } else {
              // aceeași scenă: urcăm gradual până aproape de 1 pas
              progress.activePartial = Math.min(0.92, (progress.activePartial||0) + 0.07);
              renderProgress();
            }
          } else {
            // fără seq: tot împingem puțin
            progress.activePartial = Math.min(0.92, (progress.activePartial||0) + 0.05);
            renderProgress();
          }
        }

        if (typeof msg.seq==='number' && typeof msg.total==='number'){
          if (stageEl) stageEl.textContent = `<?php echo esc_js(__('Writing scene','bedtimestories')); ?> ${msg.seq+1}/${msg.total}…`;
          if (nextEl)  nextEl.textContent  = msg.subtitle ? `Now: ${msg.subtitle}` : '';
        }
        window.scrollTo({ top: document.body.scrollHeight, behavior:'smooth' });
        return;
      }

      if (msg.type === 'reflectie'){
        const list = document.getElementById('reflect-list'), wrap = document.getElementById('reflect');
        if (list) list.innerHTML = (msg.items||[]).map(q=>`<li>${q}</li>`).join('');
        if (wrap) wrap.hidden = !(msg.items||[]).length;
        if (stageEl) stageEl.textContent = '<?php echo esc_js(__('Polishing & adding reflection…','bedtimestories')); ?>';
        if (nextEl)  nextEl.textContent  = '<?php echo esc_js(__('Almost done.','bedtimestories')); ?>';
        // marchează toate done
        steps.forEach(s=>s.state='done');
        renderProgress();
        return;
      }

      if (msg.type === 'done'){
        if (stageEl) stageEl.textContent = '<?php echo esc_js(__('Publishing…','bedtimestories')); ?>';
        if (nextEl)  nextEl.textContent  = '<?php echo esc_js(__('We will send you to the final page.','bedtimestories')); ?>';
        // 100%
        steps.forEach(s=>s.state='done');
        renderProgress();

        if (typeof window.BS_LIVE_DONE === 'function') window.BS_LIVE_DONE(msg.final_url); else { try{ showOverlay(); }catch(_){} }
        es.close();
        setTimeout(()=>{ window.location.href = msg.final_url; }, 700);
        return;
      }

      if (msg.type === 'error'){
        es.close();
        alert('Generation error: ' + (msg.message||'')); // toast nice-to-have
      }
    }catch(err){
      console.error('SSE parse', err, e.data);
    }
  };

  es.onerror = () => { es.close(); };
})();
</script>

</body></html>
