<?php
/**
 * Single Story — child-friendly + cover + pretitle/title/preface + Start Story
 */
if ( ! defined('ABSPATH') ) exit;

$pid = get_the_ID();

$cover_url = (string) get_post_meta($pid, 'cover_image', true);
if (!$cover_url) { $cover_url = get_the_post_thumbnail_url($pid, 'large'); }

/** === Font pairs din meta (fallback: Shippori Mincho / Figtree) === */
$font_display = get_post_meta($pid, '_bs_font_display', true) ?: 'Shippori Mincho';
$font_text    = get_post_meta($pid, '_bs_font_text',    true) ?: 'Figtree';

/** === Context poveste === */
$child_name  = get_post_meta($pid, '_bs_child_name',  true);
$parent_name = get_post_meta($pid, '_bs_parent_name', true);
if ( ! $parent_name ) {
  $author = get_userdata( get_post_field('post_author', $pid) );
  $parent_name = $author ? $author->display_name : '';
}
$lang      = get_post_meta($pid, 'story_lang', true) ?: 'en';
$wc        = (int) get_post_meta($pid, 'word_count', true);
$moral_txt = get_post_meta($pid, 'moral', true);
$moral_id  = (int) get_post_meta($pid, '_bs_moral_id', true);

/** === Taxonomy pentru morală (moral_cat) === */
$moral_cats = [];
if ($moral_id) {
  $terms = get_the_terms($moral_id, 'moral_cat');
  if ( ! is_wp_error($terms) && $terms ) {
    $moral_cats = wp_list_pluck($terms, 'name');
  }
}

/** === Pretitle / Preface / Title === */
$pretitle = get_post_meta($pid, '_bs_pretitle', true);
$preface  = get_post_meta($pid, '_bs_preface',  true);
$title    = get_the_title($pid);

/** === Google Fonts pentru perechea aleasă === */
wp_enqueue_style(
  'bs-story-fonts',
  'https://fonts.googleapis.com/css2?family=' . rawurlencode($font_display) . ':wght@700;800&family=' . rawurlencode($font_text) . ':wght@400;500;600&display=swap',
  [],
  null
);

/** === Nonce + REST root pentru fetch (fără 401) === */
$rest_root  = rest_url();
$rest_nonce = wp_create_nonce('wp_rest');

get_header();
?>
<style>
:root{
  --c-bg:   #fffbf6;
  --c-sky:  #d6e7fa;
  --c-lav:  #e6e4ff;
  --c-peach:#ffd9d6;
  --c-lime: #e7f3b6;

  --story-display: "<?php echo esc_attr($font_display); ?>", ui-serif, Georgia, serif;
  --story-text:    "<?php echo esc_attr($font_text); ?>", system-ui, -apple-system, Segoe UI, Roboto, "Helvetica Neue", Arial, sans-serif;
}

*{ box-sizing:border-box }
body.single-story{ background: var(--c-bg); }



/* ===== Card principal ===== */
.story-card{
  max-width:980px; margin: 0 auto; position:relative; z-index:10;
}

/* ===== Butoane ===== */
.story-actions{ display:flex; gap:10px; flex-wrap:wrap; }
.btn{
  appearance:none; border:0; border-radius:14px; padding:10px 14px; font-weight:700; cursor:pointer;
  color:#0b1026; background:linear-gradient(90deg,var(--c-lime),var(--c-peach));
  box-shadow:0 8px 20px rgba(0,0,0,.08);
}
.btn:hover{ filter:brightness(1.03) }
.btn-primary{ background:linear-gradient(90deg,#e6e4ff,#d6e7fa); color:#0b1026; }

/* ===== Titluri/subtitluri ===== */
.story-hdr{ text-align:center; margin:10px 0 6px; }
.story-pret{
  font-family:var(--story-display); font-weight:800; color:#0f172a;
  font-size:clamp(1.1rem, 1rem + .7vw, 1.6rem);
  display:inline-flex; align-items:center; gap:10px;
}
.story-pret svg{ width:26px; height:26px; opacity:.85 }
.story-title{
  font-family:var(--story-display); font-weight:800; letter-spacing:.2px;
  margin:.25rem 0 .3rem; font-size:clamp(1.6rem, 1.2rem + 2vw, 2.3rem); color:#0f172a;
}
.story-sub{ font-family:var(--story-text); color:#334155; font-size:.95rem; opacity:.9; }

/* ===== Copertă (SVG-like, dar în CSS) ===== */
.cover-wrap{ display:flex; justify-content:center; margin:14px 0 16px; width: min(900px, 60vw);
    aspect-ratio: 3 / 4; position:relative; }
.cover{
  
}
.cover .title{ color:#fff; text-align:center; }
.cover .title .pret{
  font-family:var(--story-display); font-weight:800; letter-spacing:.4px;
  font-size:clamp(1rem, .9rem + .7vw, 1.3rem); opacity:.95;
  display:flex; align-items:center; justify-content:center; gap:10px;
}
.cover .title .titl{
  font-family:var(--story-display); font-weight:800; font-size:clamp(1.4rem, 1.2rem + 2vw, 2.2rem);
  margin-top:.3rem; text-shadow:0 4px 18px rgba(0,0,0,.35);
}
.cover .title .pref{ font-family:var(--story-text); font-size:.95rem; opacity:.9; margin-top:.4rem; line-height:1.5; color:#e2e8f0; }
.cover .by{ text-align:center; font-family:var(--story-text); font-size:.9rem; color:#e2e8f0; }

/* ===== Meta & conținut ===== */
.story-veil{ text-align:center; margin:10px 0 8px; }
.story-meta{
  display:flex; gap:12px; color:#334155; font-size:.9rem; opacity:.9; flex-wrap:wrap; margin-top:14px;
}
.meta-chip{ background:#f8fafc; border:1px solid #e5e7eb; border-radius:999px; padding:6px 10px; }

.story-content {
    font-size: clamp(1.02rem, 1rem + .3vw, 1.18rem);
    line-height: 1.7;
    font-family: var(--story-text);
    color: #0b0b10;
    margin: 0 auto;
}
.story-content h3{
  font-family:var(--story-display); font-weight:800; letter-spacing:.2px; color:#ffcc00;
  display:inline-block; position:relative; margin:1.1rem 0 .5rem;
}
.story-content h3:after{
  content:''; position:absolute; left:0; right:0; bottom:-6px; height:4px; border-radius:6px;
  background:linear-gradient(90deg,#6366f1,#22d3ee);
}
.story-content p{ margin-bottom:1rem; }
.story-content p.lead {
    font-weight: bold;
}
.story-content p.dialogue{ padding:20px 0 20px 40px; margin:0; font-style:oblique; }

/* ===== Reveal pentru trecerea cover -> story ===== */
#storyPanel{ max-height:0; overflow:hidden; transition:max-height .7s ease, opacity .5s ease; opacity:0; }
#storyPanel.open {
    max-height: 6500px;
    opacity: 1;
    width: min(900px, 60vw);
    aspect-ratio: 3 / 4;
    background: #fff;
    border-radius: 1.5rem;
    padding: 3rem;
    overflow-y: scroll;
    margin-bottom: 3rem;
}

/* ===== Norii de jos ===== */
.clouds{ position:sticky; width:100%; bottom:0; opacity:.2; }
.cloudsWrapper{ position:absolute; overflow:hidden; top:-149px; height:150px; width:100%; }
.cloudsWrapper:before,
.cloudsWrapper:after{
  position:absolute; content:""; display:block; height:100%; min-width:3500px; width:100%;
  background-size:auto 100%; animation:clouds linear infinite alternate;
}
.cloudsWrapper:after{
  background:url("https://i.imgur.com/GaR2ZvO.png") bottom repeat-x; animation-duration:210s;
}
.cloudsWrapper:before{
  background:url("https://i.imgur.com/zYklUEb.png") bottom repeat-x; animation-duration:120s;
}
@keyframes clouds { 0%{transform:translateX(0)} 100%{transform:translateX(-1000px)} }
</style>

<!-- Straturi cer/stele -->
<div id="layers" class="">
  <div class="layer"></div>
  <div class="layer"></div>
  <div class="layer"></div>
  <div class="layer"></div>
  <div class="layer"></div>
</div>

<article class="story-card">
  <div class="cover-wrap bg-cover bg-center rounded-xl" style="background-image: url('<?php echo esc_url($cover_url); ?>');">
    <div class="cover absolute bottom-48" id="coverCard" role="img" aria-label="Story cover">
      <div class="title">
        <?php
        $pretitle = get_post_meta(get_the_ID(), '_bs_pretitle', true);
        if (!$pretitle) {
        // dacă îl ții în plan, îl poți extrage la publicare și salva în meta _bs_pretitle
        $plan_json = get_post_meta(get_the_ID(), '_bs_plan', true);
        if ($plan_json) {
            $p = json_decode($plan_json, true);
            if (!empty($p['pretitle'])) $pretitle = $p['pretitle'];
        }
        }
        ?>
        <?php if ($pretitle): ?>
          <div class="story-pret">
            <!-- arrow left -->
            <svg viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M14.5 4l-1.4 1.4 5.2 5.2H2v2h16.3l-5.2 5.2 1.4 1.4L22 12z"/></svg>
            <span><?php echo esc_html($pretitle); ?></span>
            <!-- arrow right -->
            <svg viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M9.5 20l1.4-1.4-5.2-5.2H22v-2H5.7l5.2-5.2L9.5 4 2 12z"/></svg>
          </div>
        <?php endif; ?>
        <div class="titl"><?php echo esc_html($title); ?></div>
        <?php if ($preface): ?>
          <div class="pref"><?php echo nl2br(esc_html($preface)); ?></div>
        <?php endif; ?>
      </div>
      <div class="by">
        <?php
          echo esc_html( sprintf(
            __('For %s • by %s','bedtimestories'),
            $child_name ?: __('your kid','bedtimestories'),
            $parent_name ?: __('parent','bedtimestories')
          ));
        ?>
      </div>
    </div>
  </div>

  <!-- START STORY -->
  <div class="story-veil">
    <button id="btnStart" class="btn btn-primary"><?php esc_html_e('Start story', 'bedtimestories'); ?></button>
  </div>

  <!-- META -->
  <div class="story-meta">
    <span class="meta-chip"><?php echo esc_html( strtoupper($lang) ); ?></span>
    <span class="meta-chip"><?php echo esc_html( $wc ?: 0 ); ?> <?php esc_html_e('words','bedtimestories'); ?></span>
    <?php if ($moral_txt): ?>
      <span class="meta-chip"><?php echo esc_html__('Moral','bedtimestories'); ?>: “<?php echo esc_html($moral_txt); ?>”</span>
    <?php endif; ?>
    <?php if ($moral_cats): ?>
      <span class="meta-chip"><?php echo esc_html__('Categories','bedtimestories'); ?>: <?php echo esc_html( implode(', ', $moral_cats) ); ?></span>
    <?php endif; ?>
  </div>

  <!-- CONȚINUT POVESTE (ascuns până la Start) -->
  <div id="storyPanel" class="no-scrollbar">
    <div class="story-content">
      <?php echo apply_filters('the_content', get_post_field('post_content', $pid)); ?>
    </div>

    <div class="actions">
        <?php echo do_shortcode('[bs_generate_cover story_id="'.$pid.'" button="Generate Cover" class="btn" title_zone="top" byline_zone="bottom" title_pad_pct="22" byline_pad_pct="14"]'); ?>
        <?php echo do_shortcode('[bs_export_pdf story_id="'.$pid.'" button="Export PDF" class="btn"]'); ?>
    </div>
  </div>
</article>

<!-- Norii de jos -->
<div class="clouds">
  <div class="cloudsWrapper cloudImg"></div>
</div>

<script>
(function(){
  // REST nonce/root – folosit de butoane (fără 401)
  const BS = {
    root: <?php echo json_encode($rest_root); ?>,
    nonce: <?php echo json_encode($rest_nonce); ?>
  };
  const headers = { 'X-WP-Nonce': BS.nonce };

  const pid = <?php echo (int) $pid; ?>;
  const coverUrl = BS.root + 'bedtimestories/v1/cover/' + pid;
  const pdfUrl   = BS.root + 'bedtimestories/v1/print/pdf/' + pid + '?size=a4&bleed=3&dpi=300';

  // Generate Cover
  document.getElementById('btnCover')?.addEventListener('click', async () => {
    try{
      const r = await fetch(coverUrl, { method:'POST', credentials:'same-origin', headers });
      if(!r.ok) throw new Error('Cover failed: ' + r.status);
      const data = await r.json();
      alert(data.url ? ('Cover generated → ' + data.url) : 'Cover generated.');
    }catch(e){ alert(e.message); }
  });

  // Export PDF
  document.getElementById('btnPDF')?.addEventListener('click', async () => {
    try{
      const r = await fetch(pdfUrl, { method:'POST', credentials:'same-origin', headers });
      if(!r.ok) throw new Error('PDF failed: ' + r.status);
      const data = await r.json();
      if (data.url) window.location.href = data.url; else alert('PDF generated.');
    }catch(e){ alert(e.message); }
  });

  // Start Story (reveal)
  const panel = document.getElementById('storyPanel');
  document.getElementById('btnStart')?.addEventListener('click', () => {
    panel.classList.add('open');
    panel.scrollIntoView({ behavior:'smooth', block:'start' });
  });
})();
</script>

<?php get_footer('blank'); ?>
