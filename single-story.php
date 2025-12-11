<?php
/**
 * Single Story — Cover first, Start button, paginated reader with flip
 * Autonom (Tailwind + Alpine). Toate clasele sunt prefixate: bsr-*
 */
if (!defined('ABSPATH')) exit;

$pid = get_the_ID();
$rest_root  = rest_url();
$rest_nonce = wp_create_nonce('wp_rest');

/** === Cover image (folosește meta sau thumb) === */
$cover_url = (string) get_post_meta($pid, 'cover_image', true);
if (!$cover_url) { $cover_url = get_the_post_thumbnail_url($pid, 'large'); }

/** === Font pairs (fallback: Shippori Mincho / Figtree) === */
$font_display = get_post_meta($pid, '_bs_font_display', true) ?: 'Shippori Mincho';
$font_text    = get_post_meta($pid, '_bs_font_text',    true) ?: 'Figtree';

/** === Context === */
$child_name  = get_post_meta($pid, '_bs_child_name',  true);
$parent_name = get_post_meta($pid, '_bs_parent_name', true);
if (!$parent_name) {
  $author = get_userdata(get_post_field('post_author', $pid));
  $parent_name = $author ? $author->first_name . ' ' . $author->last_name : '';
}
$lang     = get_post_meta($pid, 'story_lang', true) ?: 'en';
$wc       = (int) get_post_meta($pid, 'word_count', true);
$moral    = get_post_meta($pid, 'moral', true);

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

get_header();
?>
<style>
  :root{
    --bsr-display: "<?php echo esc_attr($font_display); ?>", ui-serif, Georgia, serif;
    --bsr-text:    "<?php echo esc_attr($font_text); ?>", system-ui, -apple-system, Segoe UI, Roboto, "Helvetica Neue", Arial, sans-serif;
  }

  /* ====== Reader namespace ====== */
  .bsr-root{ max-width: 980px; margin: 0 auto; padding: 2rem 1rem 4rem; }
  .bsr-cover{
    position:relative;
    width: min(827px, 70vw);
    aspect-ratio: 3 / 4;
    border-radius: 1.25rem;
    overflow: hidden;
    background: #111 center/cover no-repeat;
  }
  .bsr-cover::after{ /* overlay pentru lizibilitate + “zone safe” top/bottom */
    content:""; position:absolute; inset:0;
    background:
      linear-gradient(to bottom, rgba(0,0,0,.55) 0, rgba(0,0,0,.25) 25%, rgba(0,0,0,0) 45%),
      linear-gradient(to top, rgba(0,0,0,.55) 0, rgba(0,0,0,.25) 23%, rgba(0,0,0,0) 45%);
    pointer-events:none;
  }
  .bsr-titleStack{
    position:absolute; inset: 3rem 0 0 0; display:flex; flex-direction:column; justify-content:flex-start; align-items:center; padding: 5% 6% 0;
    color:#fff; text-align:center; z-index: 10;
  }
  .bsr-pret{ font-family: var(--bsr-display); font-weight:800; letter-spacing:.3px; opacity:.95;
    font-size: clamp(1rem, .8rem + .9vw, 1.4rem);
    display: flex; align-items: center; gap: .6rem;
  }
  .bsr-title{ font-family: var(--bsr-display); font-weight:800; margin-top:.35rem;
    font-size: clamp(1.8rem, 1.2rem + 2.6vw, 4rem);
    text-shadow: 0 4px 18px rgba(0,0,0,.35);
  }
  .bsr-preface{ font-family: var(--bsr-text); margin-bottom: 4rem;
    max-width: 38ch;
    color: #ffffff;
    font-size: clamp(2rem, .85rem + .3vw, 2rem);
    border-radius: 1rem;
    padding: .9rem 1.2rem;
    text-shadow: 1px 2px 5px #000;
    line-height: 1.25;
    text-align: center;
  }
  .bsr-byline{ position:absolute; bottom: 4%; left:0; right:0; display:flex; justify-content:center; z-index: 10;
    flex-direction: column;
    align-items: center;}
  .bsr-byline span{ font-family: var(--bsr-text); color:#e2e8f0; font-size:.95rem; }
  .bsr-byline span.for{ font-size:1.5rem; font-weight:600; }
  .bsr-byline span.parent{ font-style:italic;}

  .bsr-start{
    padding: .6rem .9rem; border-radius: 999px; font-weight: 700; font-family: var(--bsr-text);
    background: linear-gradient(90deg,#e6e4ff,#d6e7fa); color:#0b1026; box-shadow:0 8px 22px rgba(0,0,0,.18);
    cursor:pointer; user-select:none;
  }
  .bsr-start:active{ transform: translateY(1px); }

  /* ====== Meta row ====== */
  .bsr-meta{ font-family: var(--bsr-text); }
  .bsr-chip{ background:#f8fafc; border:1px solid #e5e7eb; border-radius:999px; padding:.35rem .6rem; font-size:.9rem; }

  /* ====== Reader viewport ====== */
  .bsr-book{
    position:relative; width: min(920px, 70vw); aspect-ratio: 3 / 4;
    margin: 0 auto; perspective: 1600px;
    /* --bsr-bottom-gap: 5rem; */
  }
  .bsr-sheet{
    position:absolute; inset:0;
    transform-style: preserve-3d;
    z-index: 11;
  }
  .bsr-page{
    position:absolute; inset:0;
    background:#fff; border-radius: 1rem;
    box-shadow: 0 20px 60px rgba(0,0,0,.16);
    overflow: hidden;
    backface-visibility: hidden;
    height: 100%;
  }
  .bsr-page-inner{
    height: 100%; overflow: hidden; /* conținutul e “mascat” și paginat */
    padding: 2.2rem 2.2rem 2.6rem;
    /* padding-bottom: calc(2.2rem + var(--bsr-bottom-gap)); */
    display:flex; flex-direction:column;
    font-family: var(--bsr-text); color:#0b0b10;
    font-size: clamp(1.02rem, 1rem + .25vw, 1.15rem); line-height:1.7;
  }
  .bsr-page h3{ font-family: var(--bsr-display); font-weight:800; color:#111827; margin: .6rem 0 .3rem; }
  .bsr-page p{ margin: .55rem 0; }
  .bsr-page p.lead{ font-weight:700; }

  /* ====== Flip animation ====== */
  .bsr-flip-right{ animation: bsrFlipRight .55s ease both; }
  .bsr-flip-left{ animation: bsrFlipLeft .55s ease both; }
  @keyframes bsrFlipRight{
    0%{ transform: rotateY(0deg); }
    49%{ transform: rotateY(-85deg); }
    50%{ transform: rotateY(85deg); }
    100%{ transform: rotateY(0deg); }
  }
  @keyframes bsrFlipLeft{
    0%{ transform: rotateY(0deg); }
    49%{ transform: rotateY(85deg); }
    50%{ transform: rotateY(-85deg); }
    100%{ transform: rotateY(0deg); }
  }

  /* ====== Click zones ====== */
  .bsr-hit{
    position:absolute; top:0; bottom:0; width: 26%;
    cursor: pointer; z-index: 20; outline:none; z-index: 11;
  }
  .bsr-hit-left{ left:0; }
  .bsr-hit-right{ right:0; }

  /* ====== Progress bar & HUD ====== */
  .bsr-hud{
    position:absolute; bottom:.6rem; left:0; right:0; display:flex; justify-content:center; pointer-events:none;
    font-family: var(--bsr-text);
  }
  .bsr-hud .bsr-pill{ background: rgba(17,24,39,.75); color:#fff; border-radius:999px; font-size:.85rem; padding:.2rem .6rem; }

  /* ====== Spinner overlay în timpul paginării ====== */
  .bsr-overlay{
    position:absolute; inset:0; display:flex; align-items:center; justify-content:center; background: rgba(255,255,255,.82); z-index:30;
  }
  .bsr-spinner{
    width:34px; height:34px; border:3px solid #e5e7eb; border-top-color:#111827; border-radius:50%;
    animation: bsrSpin .9s linear infinite;
  }
  @keyframes bsrSpin { to { transform: rotate(360deg); } }

  /* ====== Hidden raw content for pagination ====== */
  .bsr-raw{ display:none; }

  .bs-feedback .feedback {
    --normal: #ECEAF3;
    --normal-shadow: #D9D8E3;
    --normal-mouth: #9795A4;
    --normal-eye: #595861;
    --active: #F8DA69;
    --active-shadow: #F4B555;
    --active-mouth: #F05136;
    --active-eye: #313036;
    --active-tear: #76b5e7;
    --active-shadow-angry: #e94f1d;
    margin: 0; padding: 0; list-style: none; display: flex;
    }
    .bs-feedback .feedback li {
    position: relative; border-radius: 50%;
    background: var(--sb, var(--normal));
    box-shadow: inset 3px -3px 4px var(--sh, var(--normal-shadow));
    transition: background .4s, box-shadow .4s, transform .3s;
    -webkit-tap-highlight-color: transparent; width: 54px; height: 54px; display:flex; align-items:center; justify-content:center;
    }
    .bs-feedback .feedback li:not(:last-child){ margin-right: 16px }
    .bs-feedback .feedback li div { width: 40px; height: 40px; position: relative; transform: perspective(240px) translateZ(4px) }
    .bs-feedback .feedback li div svg, .bs-feedback .feedback li div:before, .bs-feedback .feedback li div:after {
    display:block; position:absolute; left: var(--l, 9px); top: var(--t, 9px); width: var(--w, 8px); height: var(--h, 2px);
    transform: rotate(var(--r, 0deg)) scale(var(--sc, 1)) translateZ(0);
    }
    .bs-feedback .feedback li div svg { fill:none; stroke: var(--s); stroke-width:2px; stroke-linecap:round; stroke-linejoin:round; transition: stroke .4s }
    .bs-feedback .feedback li div svg.eye { --s: var(--e, var(--normal-eye)); --t: 17px; --w: 7px; --h: 4px }
    .bs-feedback .feedback li div svg.eye.right { --l: 23px }
    .bs-feedback .feedback li div svg.mouth { --s: var(--m, var(--normal-mouth)); --l: 11px; --t: 23px; --w: 18px; --h: 7px }
    .bs-feedback .feedback li div:before, .bs-feedback .feedback li div:after { content:""; z-index: var(--zi, 1); border-radius: var(--br, 1px); background: var(--b, var(--e, var(--normal-eye))); transition: background .4s }

    /* angry */
    .bs-feedback .feedback li.angry { --step-1-rx: -24deg; --step-1-ry:20deg; --step-2-rx:-24deg; --step-2-ry:-20deg }
    .bs-feedback .feedback li.angry div:before { --r: 20deg }
    .bs-feedback .feedback li.angry div:after { --l:23px; --r:-20deg }
    .bs-feedback .feedback li.angry div svg.eye { stroke-dasharray:4.55; stroke-dashoffset:8.15 }

    /* sad */
    .bs-feedback .feedback li.sad { --step-1-rx:20deg; --step-1-ry:-12deg; --step-2-rx:-18deg; --step-2-ry:14deg }
    .bs-feedback .feedback li.sad div:before, .bs-feedback .feedback li.sad div:after { --b: var(--active-tear); --sc:0; --w:5px; --h:5px; --t:15px; --br:50% }
    .bs-feedback .feedback li.sad div:after { --l: 25px }
    .bs-feedback .feedback li.sad div svg.eye { --t:16px }
    .bs-feedback .feedback li.sad div svg.mouth { --t:24px; stroke-dasharray:9.5; stroke-dashoffset:33.25 }

    /* ok */
    .bs-feedback .feedback li.ok { --step-1-rx:4deg; --step-1-ry:-22deg; --step-1-rz:6deg; --step-2-rx:4deg; --step-2-ry:22deg; --step-2-rz:-6deg }
    .bs-feedback .feedback li.ok div:before { --l:12px; --t:17px; --h:4px; --w:4px; --br:50%; box-shadow:12px 0 0 var(--e, var(--normal-eye)) }
    .bs-feedback .feedback li.ok div:after { --l:13px; --t:26px; --w:14px; --h:2px; --br:1px; --b: var(--m, var(--normal-mouth)) }

    /* good */
    .bs-feedback .feedback li.good { --step-1-rx:-14deg; --step-1-rz:10deg; --step-2-rx:10deg; --step-2-rz:-8deg }
    .bs-feedback .feedback li.good div:before { --b: var(--m, var(--normal-mouth)); --w:5px; --h:5px; --br:50%; --t:22px; --zi:0; opacity:.5; box-shadow:16px 0 0 var(--b); filter: blur(2px) }
    .bs-feedback .feedback li.good div svg.eye { --t:15px; --sc:-1; stroke-dasharray:4.55; stroke-dashoffset:8.15 }
    .bs-feedback .feedback li.good div svg.mouth { --t:22px; --sc:-1; stroke-dasharray:13.3; stroke-dashoffset:23.75 }

    /* happy */
    .bs-feedback .feedback li.happy div { --step-1-rx:18deg; --step-1-ry:24deg; --step-2-rx:18deg; --step-2-ry:-24deg }
    .bs-feedback .feedback li.happy div:after { --b: var(--m, var(--normal-mouth)); --l:11px; --t:23px; --w:18px; --h:8px; --br:0 0 8px 8px }
    .bs-feedback .feedback li.happy div svg.eye { --t:14px; --sc:-1 }

    /* states */
    .bs-feedback .feedback li:not(.active){ cursor: pointer }
    .bs-feedback .feedback li:not(.active):active { transform: scale(.925) }
    .bs-feedback .feedback li.active { --sb: var(--active); --sh: var(--active-shadow); --m: var(--active-mouth); --e: var(--active-eye) }

    /* micro anims */
    @keyframes shake{30%{transform:perspective(240px) rotateX(var(--step-1-rx,0)) rotateY(var(--step-1-ry,0)) rotateZ(var(--step-1-rz,0)) translateZ(10px)}60%{transform:perspective(240px) rotateX(var(--step-2-rx,0)) rotateY(var(--step-2-ry,0)) rotateZ(var(--step-2-rz,0)) translateZ(10px)}100%{transform:perspective(240px) translateZ(4px)}}
    .bs-feedback .feedback li.active div{ animation: shake .8s linear forwards }
    @keyframes tear{0%{opacity:0;transform:translateY(-2px) scale(0)}50%{transform:translateY(12px) scale(.6,1.2)}20%,80%{opacity:1}100%{opacity:0;transform:translateY(24px) translateX(4px) rotateZ(-30deg) scale(.7,1.1)}}
    .bs-feedback .feedback li.sad.active div:before,
    .bs-feedback .feedback li.sad.active div:after{ animation: tear .6s linear forwards }
    @keyframes toggle{50%{transform:translateY(var(--middle-y,0)) scale(var(--middle-s-x,var(--middle-s,1)),var(--middle-s-y,var(--middle-s,1))) rotate(var(--middle-r,0))}}
    .bs-feedback .feedback li.angry.active div:before{ --middle-y:-2px; --middle-r:22deg; animation: toggle .8s linear forwards }
    .bs-feedback .feedback li.angry.active div:after{ --middle-y:1px; --middle-r:-18deg; animation: toggle .8s linear forwards }
    .bs-feedback .feedback li.ok.active div:before{ --middle-s-y:.35; animation: toggle .2s linear forwards }
    .bs-feedback .feedback li.ok.active div:after{ --middle-s-x:.5; animation: toggle .7s linear forwards }
    .bs-feedback .feedback li.good.active div svg.mouth{ --middle-y:1px; --middle-s:-1; animation: toggle .8s linear forwards }
    .bs-feedback .feedback li.happy.active div:after{ --middle-s-x:.95; --middle-s-y:.75; animation: toggle .8s linear forwards }
</style>

<div class="maincont" x-init="init()"
x-data="bsrReader({
    cover:'<?php echo esc_js($cover_url ?: ''); ?>',
    lang:'<?php echo esc_js(strtoupper($lang)); ?>',
    words: <?php echo (int) $wc; ?>,
    bottomGapRem: 5,
  })">

<!-- Straturi cer/stele -->
<div id="layers" class="">
  <div class="layer"></div>
  <div class="layer"></div>
  <div class="layer"></div>
  <div class="layer"></div>
  <div class="layer"></div>
  <div class="" x-show="mode==='reader'">
    <span class="py-8 text-2xl flex flex-col items-center text-white">
        <small class="text-base text-slate-500"><?php echo esc_html($wc ?: 0); ?> <?php esc_html_e('words','bedtimestories'); ?></small>
        <?php echo esc_html($title); ?>
    </span>
  </div>
</div>


<article
  class="bsr-root z-[5] relative"
  
  @keydown.window.prevent.arrow-right="goNext()"
  @keydown.window.prevent.arrow-left="goPrev()"
>
  <!-- COVER -->
  <section class="bsr-cover relative mx-auto"
           :style="coverStyle"
           x-show="mode==='cover'"
           x-transition.opacity
           role="img"
           aria-label="Story cover">
    <div class="bsr-titleStack">
      <?php if ($pretitle): ?>
        <div class="bsr-pret">
            <img src="<?php echo get_stylesheet_directory_uri() . '/resources/images/subtitle-left-arrow.svg'; ?>" alt="">
            <?php echo esc_html($pretitle); ?>
            <img src="<?php echo get_stylesheet_directory_uri() . '/resources/images/subtitle-right-arrow.svg'; ?>" alt="">
        </div>
      <?php endif; ?>
      <h1 class="bsr-title"><?php echo esc_html($title); ?></h1>
    </div>
    <div class="bsr-byline">
      <?php if ($preface): ?>
        <p class="bsr-preface"><?php echo nl2br(esc_html($preface)); ?></p>
      <?php endif; ?>
      <div class="relative z-[12] my-6 mx-auto text-center" x-show="mode !=='reader'">
        <button class="bsr-start" @click="start()">Start story</button>
      </div>
      <span class="for"><?php
        echo esc_html( sprintf(
          __('For %s','bedtimestories'),
          $child_name ?: __('your kid','bedtimestories')
        ));
      ?>
      </span>
      <span class="parent">
        <?php
        echo esc_html( sprintf(
          __('by %s','bedtimestories'),
          $parent_name ?: __('parent','bedtimestories')
        ));
      ?>
      </span>
    </div>
  </section>

  <!-- META -->
  <div class="bsr-meta flex flex-wrap gap-2 justify-between items-end mt-2 mb-6 mx-6" x-show="mode==='reader'">
    <?php if ($moral): ?>
      <span class="text-slate-300" x-show="mode==='reader'">“<?php echo esc_html($moral); ?>”</span>
    <?php endif; ?>

    <button
        class="z-20 rounded-full bg-white/90 px-4 py-2 text-sm font-semibold shadow"
        @click="backToCover()"
        x-show="mode==='reader'"
        >
        ← Înapoi la copertă
    </button>
  </div>

  <!-- READER -->
  <section class="bsr-book" x-show="mode==='reader'" x-transition>
    <div class="bsr-sheet" :class="flipAnimClass" @animationend="flipAnimClass=''">
      <div class="bsr-page">
        <div class="bsr-page-inner" x-html="currentPageHtml"></div>
        <div class="bsr-hud">
          <div class="bsr-pill" x-text="`Page ${page+1} / ${pages.length}`"></div>
        </div>
      </div>
    </div>

    <!-- click zones -->
    <div class="bsr-hit bsr-hit-left"  @click="goPrev()" aria-label="Previous page"></div>
    <div class="bsr-hit bsr-hit-right" @click="goNext()" aria-label="Next page"></div>

    <!-- overlay pagination -->
    <div class="bsr-overlay" x-show="paginating" x-transition.opacity>
      <div class="bsr-spinner" aria-hidden="true"></div>
      <span class="sr-only">Paginating…</span>
    </div>
  </section>

  <!-- RAW STORY (hidden) -->
  <div id="bsr-raw" class="bsr-raw">
    <?php echo apply_filters('the_content', get_post_field('post_content', $pid)); ?>
  </div>
</article>

<div class="actions relative z-[2] flex items-center justify-center">
    <?php echo do_shortcode('[bs_generate_cover story_id="'.$pid.'" button="Generate Cover" class="btn" title_zone="top" byline_zone="bottom" title_pad_pct="22" byline_pad_pct="14"]'); ?>
</div>

<section class=" z-[2] relative bs-feedback my-10 flex flex-col items-center text-center">
  <h3 class="text-lg text-slate-300 font-semibold mb-2">Cum ți s-a părut povestea?</h3>

  <!-- widget -->
  <div
    x-data='bsFeedback({
      postId: <?php echo (int)$pid; ?>,
      root: <?php echo json_encode($rest_root); ?>,
      nonce: <?php echo json_encode($rest_nonce); ?>,
    })'
    x-init="load()"
    class="max-w-4xl min-w-xl flex flex-col"
  >
    <ul class="feedback justify-center" @click.prevent>
      <li :class="{'active': selected==='angry'}" class="angry"  @click="select('angry')"  title="Foarte nemulțumit">
        <div>
          <svg class="eye left"><use xlink:href="#eye"></use></svg>
          <svg class="eye right"><use xlink:href="#eye"></use></svg>
          <svg class="mouth"><use xlink:href="#mouth"></use></svg>
        </div>
      </li>
      <li :class="{'active': selected==='sad'}" class="sad"    @click="select('sad')"    title="Nemulțumit">
        <div>
          <svg class="eye left"><use xlink:href="#eye"></use></svg>
          <svg class="eye right"><use xlink:href="#eye"></use></svg>
          <svg class="mouth"><use xlink:href="#mouth"></use></svg>
        </div>
      </li>
      <li :class="{'active': selected==='ok'}" class="ok"     @click="select('ok')"     title="OK">
        <div></div>
      </li>
      <li :class="{'active': selected==='good'}" class="good"  @click="select('good')"   title="Bună">
        <div>
          <svg class="eye left"><use xlink:href="#eye"></use></svg>
          <svg class="eye right"><use xlink:href="#eye"></use></svg>
          <svg class="mouth"><use xlink:href="#mouth"></use></svg>
        </div>
      </li>
      <li :class="{'active': selected==='happy'}" class="happy" @click="select('happy')"  title="Excelentă">
        <div>
          <svg class="eye left"><use xlink:href="#eye"></use></svg>
          <svg class="eye right"><use xlink:href="#eye"></use></svg>
        </div>
      </li>
    </ul>

    <!-- defs pentru ochi/gură -->
    <svg xmlns="http://www.w3.org/2000/svg" style="display:none">
      <symbol viewBox="0 0 7 4" id="eye"><path d="M1,1 C1.83333333,2.16666667 2.66666667,2.75 3.5,2.75 C4.33333333,2.75 5.16666667,2.16666667 6,1"></path></symbol>
      <symbol viewBox="0 0 18 7" id="mouth"><path d="M1,5.5 C3.66666667,2.5 6.33333333,1 9,1 C11.6666667,1 14.3333333,2.5 17,5.5"></path></symbol>
    </svg>

    <!-- textarea + submit -->
    <div x-show="selected" x-transition.opacity class="mt-4">
      <label class="block text-sm text-slate-600 mb-1">Feedback (opțional)</label>
      <textarea
        x-model="message"
        class="w-full rounded-lg border border-slate-200 p-3 focus:outline-none focus:ring-2 focus:ring-indigo-400"
        rows="4" maxlength="1000"
        placeholder="Spune-ne ce ți-a plăcut sau ce am putea îmbunătăți…"
      ></textarea>
      <div class="mt-2 flex items-center justify-center gap-3 flex-col">
        <button
          class="px-8 py-2 rounded-md font-semibold text-white bg-indigo-600 hover:bg-indigo-700 disabled:opacity-60"
          :disabled="saving"
          @click="save()"
        >
          <span x-show="!saving">Trimite</span>
          <span x-show="saving">Se salvează…</span>
        </button>
        <p class="text-sm text-slate-600" x-text="metaText"></p>
      </div>
      <p class="text-xs text-slate-400 mt-1" x-text="countText"></p>
      <template x-if="error">
        <p class="text-sm text-red-600 mt-2" x-text="error"></p>
      </template>
      <template x-if="ok">
        <p class="text-sm text-green-600 mt-2">Mulțumim! Feedbackul tău a fost salvat.</p>
      </template>
    </div>
  </div>
</section>

<div class="absolute top-40 z-[1]">
    <?php include get_template_directory() . '/bits/library.php'; ?>
</div>

</div> <!-- .maincont -->

<script>
(function(){
  'use strict';

  function stripTags(s){ return (s||'').replace(/<[^>]*>/g, ' '); }
  function countWords(s){
    const t = stripTags(s).trim();
    return t ? t.split(/\s+/).filter(Boolean).length : 0;
  }
  function splitSentences(text){
    const out=[]; const re=/[^.!?…]+[.!?…]?/g; let m;
    while((m=re.exec(text))!==null){ const s=(m[0]||'').trim(); if(s) out.push(s); }
    return out.length? out : [text];
  }
  function extractBlocks(html){
    const root = document.createElement('div');
    root.innerHTML = html;
    const blocks = [];
    const push = (tag, inner) => {
      if (!inner) return;
      const clean = inner.replace(/\s+/g,' ').trim();
      if (!clean) return;
      const el = (tag === 'h3') ? `<h3>${clean}</h3>` : `<p>${clean}</p>`;
      blocks.push({ html: el, words: countWords(el) });
    };
    const walk = (node) => {
      if (node.nodeType === 1) {
        const tag = node.tagName.toLowerCase();
        if (['h1','h2','h3'].includes(tag)) { push('h3', node.textContent); return; }
        if (tag === 'p') { push('p', node.innerHTML); return; }
        if (tag === 'li') { push('p', node.textContent); return; }
        if (tag === 'ul' || tag === 'ol') {
          node.querySelectorAll('li').forEach(li => push('p', li.textContent));
          return;
        }
        node.childNodes.forEach(walk);
      } else if (node.nodeType === 3) {
        push('p', node.nodeValue);
      }
    };
    root.childNodes.forEach(walk);
    return blocks;
  }

  window.bsrReader = function(opts){
    const SOFT_MAX_PAGES = Number.isFinite(opts?.maxPages) ? Math.max(1, opts.maxPages) : null;
    const BIG_BLOCK_FACTOR = 1.6;
    const DEBUG = false; // pune true dacă vrei console.log

    return {
      mode: 'cover',
      cover: opts?.cover || '',
      coverStyle: '',
      rawHtml: '',
      pages: [],
      page: 0,
      paginating: false,
      flipAnimClass: '',
      currentPageHtml: '',
      _sizer: null,
      _resizeTimer: null,

      init(){
        this.coverStyle = this.cover ? `background-image:url('${this.cover}');` : '';
        const raw = document.getElementById('bsr-raw');
        this.rawHtml = raw ? raw.innerHTML : '';
        window.addEventListener('keydown', (e)=>{
          if (this.mode!=='reader') return;
          if (e.key === 'ArrowRight') this.goNext();
          else if (e.key === 'ArrowLeft') this.goPrev();
          else if (e.key === 'Escape') this.backToCover();
        });
        window.addEventListener('resize', ()=>{
          clearTimeout(this._resizeTimer);
          this._resizeTimer = setTimeout(()=>{
            if (this.mode==='reader') { this.paginateByMeasure(); this.goto(Math.min(this.page, this.pages.length-1)||0,null); }
          }, 120);
        });
      },

      async start(){
        this.mode = 'reader';
        // așteaptă până când secțiunea reader devine vizibilă în DOM
        if (this.$nextTick) { await this.$nextTick(); }
        else { await new Promise(r=>setTimeout(r,0)); }
        // încă un frame pentru layout stabil (fonturi, calc de stil)
        await new Promise(r=>requestAnimationFrame(()=>r()));
        this.paginateByMeasure();
        this.goto(0,null);
      },
      backToCover(){ this.mode = 'cover'; },

      paginateByMeasure(){
        this.paginating = true;
        this.pages = [];
        this.page = 0;
        this.currentPageHtml = '';

        // 1) identifică containerul VIZIBIL
        const pageInner = this.$refs?.pageInner || document.querySelector('.bsr-page-inner');
        if (!pageInner) { this.pages=['<p>(No layout container)</p>']; this.paginating=false; return; }

        // 2) măsurare inițială
        let rect = pageInner.getBoundingClientRect();
        let width  = Math.floor(rect.width);
        let height = Math.floor(rect.height);

        // 3) fallback dacă e ascuns sau mic (<200px)
        if (!width || !height || width < 200 || height < 200) {
          const vw = Math.max(320, window.innerWidth  || 800);
          const vh = Math.max(320, window.innerHeight || 600);
          width  = Math.min(900, Math.floor(vw * 0.90));
          height = Math.min(Math.floor(width * 4/3), Math.floor(vh * 0.82)); // respectă proporția 3:4, dar nu depășește 82% din viewport
          if (DEBUG) console.log('[Reader] Fallback size', {width,height,vw,vh});
        }

        // ——— NOU: rezervă gap-ul de jos din înălțime, dacă l-ai cerut în opțiuni
        const cs = getComputedStyle(pageInner);
        const baseFontPx = parseFloat(cs.fontSize || '16') || 16;
        const desiredGapRem = Number.isFinite(this.bottomGapRem) ? this.bottomGapRem : 0;
        const gapPx = Math.max(0, Math.round(desiredGapRem * baseFontPx));

        // dacă CSS-ul tău NU are deja padding-bottom suficient, scădem diferența din înălțime
        const cssPadBottom = parseFloat(cs.paddingBottom || '0') || 0;
        const extraToReserve = Math.max(0, gapPx - cssPadBottom);
        height = Math.max(100, height - extraToReserve);

        // 4) sizer off-DOM cu stiluri reale
        const sizer = this._ensureSizer(pageInner, width, height);

        // 5) verifică că încape MINIM un rând
        sizer.innerHTML = '<p style="margin:0">M</p>';
        if (sizer.scrollHeight > sizer.clientHeight) {
          // crește înălțimea până încape un rând sau până la 0.9*viewport
          const vh = Math.max(320, window.innerHeight || 600);
          const maxH = Math.floor(vh * 0.90);
          let h = sizer.clientHeight;
          while (sizer.scrollHeight > sizer.clientHeight && h < maxH) {
            h += 20;
            sizer.style.height = h + 'px';
          }
          if (DEBUG) console.log('[Reader] Adjusted height to fit a line', {from: height, to: sizer.clientHeight});
        }
        sizer.innerHTML = '';

        // 6) calculează blocurile și începe umplerea
        const blocks = extractBlocks(this.rawHtml);
        if (!blocks.length) { this.pages=['<p>(Empty)</p>']; this.paginating=false; return; }

        const tryAppend = (fragHtml) => {
          const prev = sizer.innerHTML;
          sizer.innerHTML = prev + fragHtml;
          const overflow = sizer.scrollHeight > sizer.clientHeight + 0.5;
          if (overflow) { sizer.innerHTML = prev; return false; }
          return true;
        };
        const flushPage = () => {
          const html = sizer.innerHTML.trim();
          if (html) this.pages.push(html);
          sizer.innerHTML = '';
        };

        const totalWords = blocks.reduce((a,b)=>a+b.words,0);
        const approxWpp = Math.max(60, Math.ceil(totalWords / 8));

        const splitToFit = (blockHtml) => {
          const text = stripTags(blockHtml);
          const sentences = splitSentences(text);
          let placed = false;

          for (let i=0;i<sentences.length;i++){
            const piece = `<p>${sentences[i]}</p>`;
            if (tryAppend(piece)) { placed = true; continue; }

            // sparge pe cuvinte
            const words = sentences[i].split(/\s+/).filter(Boolean);
            let buf=[];
            const placeBuf = () => {
              if (!buf.length) return true;
              const part = `<p>${buf.join(' ')}</p>`;
              if (tryAppend(part)) { buf=[]; return true; }
              return false;
            };

            for (const w of words){
              const test = [...buf, w].join(' ');
              const testPart = `<p>${test}</p>`;
              if (!tryAppend(testPart)) {
                // nu încăpeau „buf + w”
                if (!placeBuf()) {
                  // nici buf nu încape -> încearcă pagină nouă
                  flushPage();
                  if (!tryAppend(`<p>${w}</p>`)) {
                    // în caz extrem (cuvânt foarte lung), forțează-l
                    sizer.innerHTML += `<p>${w}</p>`;
                  }
                } else {
                  // buf a fost împins pe pagina curentă; deschide una nouă pt w
                  flushPage();
                  if (!tryAppend(`<p>${w}</p>`)) {
                    sizer.innerHTML += `<p>${w}</p>`;
                  }
                }
                buf=[];
              } else {
                // a încăput testPart, actualizează buf
                buf.push(w);
              }
            }
            // ce-a rămas în buf
            if (buf.length){
              if (!tryAppend(`<p>${buf.join(' ')}</p>`)) { flushPage(); tryAppend(`<p>${buf.join(' ')}</p>`); }
            }
            placed = true;
          }
          return placed;
        };

        for (const b of blocks){
          if (SOFT_MAX_PAGES && this.pages.length >= SOFT_MAX_PAGES + 8) break;

          if (tryAppend(b.html)) continue;

          if (b.words > approxWpp * BIG_BLOCK_FACTOR) {
            if (!splitToFit(b.html)) {
              flushPage();
              tryAppend(b.html) || (sizer.innerHTML += b.html);
            }
          } else {
            flushPage();
            if (!tryAppend(b.html)) {
              if (!splitToFit(b.html)) {
                sizer.innerHTML += b.html;
              }
            }
          }
        }
        flushPage();

        // dacă (din greșeală de layout) am mai mult de 50 pagini pentru 500 de cuvinte, compactează grosier
        if (this.pages.length > 30) {
          const compact = [];
          let acc = '';
          for (const p of this.pages) {
            if ((stripTags(acc).length + stripTags(p).length) < 1200) { acc += (acc?'<br><br>':'') + p; }
            else { compact.push(acc); acc = p; }
          }
          if (acc) compact.push(acc);
          if (compact.length < this.pages.length) this.pages = compact;
        }

        if (DEBUG) console.log('[Reader] Pages:', this.pages.length);
        this.paginating = false;
      },

      _ensureSizer(sampleEl, width, height){
        if (!this._sizer) {
          const s = document.createElement('div');
          s.style.position = 'fixed';
          s.style.left = '-99999px';
          s.style.top = '0';
          s.style.visibility = 'hidden';
          s.style.pointerEvents = 'none';
          s.style.overflowY = 'auto';
          s.style.boxSizing = 'border-box';
          s.setAttribute('aria-hidden','true');
          document.body.appendChild(s);
          this._sizer = s;
        }
        const s = this._sizer;
        const cs = getComputedStyle(sampleEl);
        s.style.fontFamily = cs.fontFamily;
        s.style.fontSize   = cs.fontSize;
        s.style.lineHeight = cs.lineHeight;
        s.style.letterSpacing = cs.letterSpacing;
        s.style.wordBreak  = cs.wordBreak;
        s.style.whiteSpace = 'normal';
        s.style.padding    = cs.padding;
        s.style.border     = cs.border;
        s.style.width      = width + 'px';
        s.style.height     = height + 'px';
        s.innerHTML = '';
        return s;
      },

      goto(i, dir){
        i = Math.max(0, Math.min(i, this.pages.length-1));
        this.flipAnimClass = dir==='right' ? 'bsr-flip-right' : (dir==='left' ? 'bsr-flip-left' : '');
        this.page = i;
        this.currentPageHtml = this.pages[i] || '';
      },
      goNext(){ if (!this.paginating && this.page < this.pages.length-1) this.goto(this.page+1, 'right'); },
      goPrev(){ if (!this.paginating && this.page > 0) this.goto(this.page-1, 'left'); }
    };
  };
})();
</script>


<script>
(function () {
  // disponibil imediat, fără 'alpine:init'
  window.bsFeedback = function (opts) {
    var postId = (opts && opts.postId) ? opts.postId : 0;
    var root   = (opts && opts.root)   ? opts.root   : '/';
    var nonce  = (opts && opts.nonce)  ? opts.nonce  : '';

    return {
      postId: postId,
      api: root + 'bedtimestories/v1/story/' + postId + '/feedback',
      headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': nonce },

      // state
      selected: null,     // 'angry' | 'sad' | 'ok' | 'good' | 'happy'
      message: '',
      saving: false,
      ok: false,
      error: '',
      avg: 0,
      count: 0,

      // computed
      get metaText()  { return this.count ? ('Scor mediu: ' + this.avg + ' / 5 • ' + this.count + ' feedback') : ''; },
      get countText() { return (this.message ? this.message.length : 0) + '/1000 caractere'; },

      // lifecycle
      async load() {
        try {
          const r = await fetch(this.api, { headers: this.headers, credentials: 'same-origin' });
          if (!r.ok) return;
          const j = await r.json();
          if (j && j.ok) {
            this.avg = j.avg || 0;
            this.count = j.count || 0;
            if (j.mine) {
              this.selected = j.mine.mood || this.fromRating(j.mine.rating);
              this.message  = j.mine.message || '';
            }
          }
        } catch (e) { /* noop */ }
      },

      // helpers
      select(mood) { this.selected = mood; },
      ratingOf(mood) {
        if (mood === 'angry') return 1;
        if (mood === 'sad')   return 2;
        if (mood === 'ok')    return 3;
        if (mood === 'good')  return 4;
        if (mood === 'happy') return 5;
        return 3;
      },
      fromRating(n) {
        if (n === 1) return 'angry';
        if (n === 2) return 'sad';
        if (n === 3) return 'ok';
        if (n === 4) return 'good';
        if (n === 5) return 'happy';
        return 'ok';
      },

      // save
      async save() {
        this.error = '';
        this.ok = false;
        if (!this.selected) {
          this.error = 'Alege o iconiță.';
          return;
        }
        this.saving = true;
        try {
          const r = await fetch(this.api, {
            method: 'POST',
            headers: this.headers,
            credentials: 'same-origin',
            body: JSON.stringify({
              mood: this.selected,
              rating: this.ratingOf(this.selected),
              message: this.message || ''
            })
          });
          const j = await r.json();
          if (!r.ok || !j || !j.ok) {
            throw new Error((j && j.message) ? j.message : 'Nu am putut salva feedbackul.');
          }
          this.ok = true;
          this.avg = j.avg || 0;
          this.count = j.count || 0;
        } catch (e) {
          this.error = e && e.message ? e.message : 'Eroare la salvare.';
        } finally {
          this.saving = false;
        }
      }
    };
  };
})();
</script>




<?php get_footer('blank'); ?>
