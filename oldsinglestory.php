<?php
/**
 * Single template for CPT: story
 */
$pid = get_the_ID();
// fonts (dacă vrei să legi perechi din meta)
if (function_exists('bs_enqueue_story_fonts')) bs_enqueue_story_fonts($pid);

get_header();

while ( have_posts() ) : the_post(); ?>
	<style>
		.story-hero{
        background: radial-gradient(1400px 600px at 80% -10%, #d6e7fa, transparent 60%),
                    radial-gradient(1200px 600px at 0% -20%, #e6e4ff, transparent 55%),
                    #0b1026;
        color:#fff; padding: 28px 20px 40px; position:relative; overflow:hidden;
        }
        .story-hero .moon{ position:absolute; right:24px; top:18px; width:88px; height:88px; border-radius:50%; background:#fff2;
        box-shadow: inset 0 0 0 8px #fff1, 0 0 60px 10px #fff2; }
        .story-hero .stars i{ position:absolute; width:2px;height:2px; background:#fff;border-radius:50%; animation: tw 2s ease-in-out infinite alternate; opacity:.9;}
        .story-hero .stars .s1{ top:22px; left:20% } .s2{ top:40px; left:46% } .s3{ top:12px; left:68% } .s4{ top:60px; left:80% }
        @keyframes tw { from{opacity:.4; transform:scale(.8)} to{opacity:1; transform:scale(1)} }
        .story-card{ max-width:900px; margin:-28px auto 24px; background:#fff; border:1px solid #e5e7eb; border-radius:18px; padding:20px; box-shadow:0 8px 30px rgba(2,6,23,.12); }
        .story-actions{ display:flex; gap:10px; flex-wrap:wrap; }
        .btn{
        appearance:none; border:0; border-radius:14px; padding:10px 14px; font-weight:700; cursor:pointer;
        color:#0b1026; background:linear-gradient(90deg,#e7f3b6,#ffd9d6);
        box-shadow: 0 8px 20px rgba(0,0,0,.08);
        }
        .btn:hover{ filter:brightness(1.03) }
        .story-content{ font-size:clamp(1.02rem, 1rem + .3vw, 1.18rem); line-height:1.7; }
        .story-content h3{ font-family:'Playfair Display', ui-serif, Georgia, serif; font-weight:800; letter-spacing:.2px; color:#0f172a; display:inline-block; position:relative; margin: 1.1rem 0 .5rem; }
        .story-content h3:after{ content:''; position:absolute; left:0; right:0; bottom:-6px; height:4px; border-radius:6px; background:linear-gradient(90deg,#6366f1,#22d3ee); }
        .story-meta{ display:flex; gap:12px; color:#334155; font-size:.9rem; opacity:.9; flex-wrap:wrap; }
        .meta-chip{ background:#f8fafc; border:1px solid #e5e7eb; border-radius:999px; padding:6px 10px; }
        .single-story .story-content h3{
            font-family: var(--story-display, "Playfair Display"), ui-serif, Georgia, serif;
            font-weight: 700;
            font-size: clamp(1.15rem, 1rem + .8vw, 1.55rem);
            color: #0f172a;
            margin: 1.25rem 0 .5rem;
            position: relative; display:inline-block; letter-spacing: .3px;
        }
        .single-story .story-content h3:after{
            content:''; position:absolute; left:0; right:0; bottom:-6px; height:4px; border-radius:6px;
            background: linear-gradient(90deg,#6366f1,#22d3ee);
        }
	</style>

    <header class="story-hero">
        <div class="moon"></div>
        <div class="stars"><i class="s1"></i><i class="s2"></i><i class="s3"></i><i class="s4"></i></div>
        <div style="max-width:900px;margin:0 auto;">
            <div class="text-sm opacity-80">Bedtime Story</div>
            <h1 class="text-3xl font-extrabold tracking-tight" style="margin:.25rem 0 0;"><?php the_title(); ?></h1>
        </div>
    </header>
	<article class="story-card">
        <div class="story-meta">
            <span class="meta-chip"><?php echo esc_html( get_post_meta($pid,'story_lang',true) ?: '—' ); ?></span>
            <span class="meta-chip"><?php echo esc_html( (int) get_post_meta($pid,'word_count',true) ); ?> words</span>
            <span class="meta-chip">Model: <?php echo esc_html( get_post_meta($pid,'model',true) ?: '—' ); ?></span>
        </div>

        <div class="story-actions" style="margin:14px 0 12px;">
            <button id="btnCover" class="btn">Generate Cover</button>
            <button id="btnPDF" class="btn">Export PDF</button>
        </div>

        <div class="story-content"><?php echo apply_filters('the_content', get_post_field('post_content', $pid)); ?></div>
    </article>

    <script>
        (function(){
            const pid = <?php echo (int)$pid; ?>;
            const rootCover = <?php echo json_encode( rest_url('bedtimestories/v1/cover/') ); ?>;
            const rootPDF   = <?php echo json_encode( rest_url('bedtimestories/v1/print/pdf/') ); ?>;
            const headers = {};
            if (window.bsRest?.nonce) headers['X-WP-Nonce'] = window.bsRest.nonce;

            document.getElementById('btnCover')?.addEventListener('click', async ()=>{
                try{
                const r = await fetch(rootCover + pid, { method:'POST', credentials:'same-origin', headers });
                if(!r.ok) throw new Error('Cover failed: '+r.status);
                const data = await r.json();
                alert('Cover generated' + (data.url ? ' → ' + data.url : ''));
                }catch(e){ alert(e.message); }
            });

            document.getElementById('btnPDF')?.addEventListener('click', async ()=>{
                try{
                const url = rootPDF + pid + '?size=a4&bleed=3&dpi=300';
                const r = await fetch(url, { method:'POST', credentials:'same-origin', headers });
                if(!r.ok) throw new Error('PDF failed: '+r.status);
                const data = await r.json();
                if (data.url) window.location.href = data.url; else alert('PDF generated.');
                }catch(e){ alert(e.message); }
            });
        })();
    </script>

<?php endwhile;

get_footer();
