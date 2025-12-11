<?php
/**
 * Template Name: App - Home
 * Description: Primul ecran din aplicația mobilă – versiune super-compactă pentru WebView.
 *
 * Note:
 * - Folosește header & footer „blank” (fără meniuri grele).
 * - Ascunde bannerele de cookies doar când este în WebView (class .is-app pe <body>).
 */
get_header();

// mici utilitare
$keywords_count = (int) (wp_count_posts('keyword')->publish ?? 0);
$is_logged      = is_user_logged_in();

// linkuri utile
$url_start      = home_url('/dream/new'); // sau #dream-form dacă preferi anchor
$url_login      = wp_login_url();
$url_register   = wp_registration_url() ?: home_url('/register');

?>
<style>
  /* ===== App-only adjustments ===== */
  body.is-app #wpadminbar { display:none !important; }
  body.is-app #cookie-notice,
  body.is-app .cky-consent-container,
  body.is-app .cmplz-cookiebanner,
  body.is-app .cnx-cookie,
  body.is-app [id*="cookie"], 
  body.is-app [class*="cookie"] { display:none !important; }

  /* Smooth safe area padding pe device-uri cu notch */
  .safe-app { padding-top: max(env(safe-area-inset-top), 12px); padding-bottom: max(env(safe-area-inset-bottom), 12px); }
</style>

<div id="app-welcome" class="relative flex flex-col min-h-screen overflow-hidden">
  <!-- HERO -->
  <section class="px-12 py-8 safe-app">
    <div class="max-w-xl mx-auto">
      <p class="inline-flex items-center gap-2 text-[10px] uppercase tracking-[.22em] text-ink-600">
        <span class="w-1.5 h-1.5 rounded-full bg-aura-500"></span> Luxury Dream Decoder
      </p>
      <h1 class="mt-2 text-[28px] leading-[1.1] font-black font-display">
        Decode your night. <span class="text-aura-500">Own your story.</span>
      </h1>
      <p class="mt-3 text-ink-500">
        AI + symbolism + your Sun · Moon · Asc · Neptune. Each reading ends with <strong class="text-ink-300">5 guiding questions</strong>.
      </p>

      <!-- Trust chips -->
      <div class="flex flex-wrap gap-2 mt-4">
        <span class="px-3 py-1 rounded-full bg-glass-8 text-xxs">Private by design</span>
        <span class="px-3 py-1 rounded-full bg-glass-8 text-xxs">Astrology-aware</span>
        <span class="px-3 py-1 rounded-full bg-glass-8 text-xxs">Actionable guidance</span>
      </div>
    </div>
  </section>

  <!-- CTA ZONE -->
  <section class="px-12 py-8">
    <div class="flex flex-col max-w-xl gap-3 mx-auto">
      <?php if ($is_logged): ?>
        <a href="<?php echo esc_url($url_start); ?>"
           class="w-full inline-flex items-center justify-center gap-2 rounded-2xl px-5 py-3 bg-accent-500 text-night-950 font-semibold shadow-dream-xl active:scale-[.99]">
          Start a dream
          <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
        </a>
        <a href="<?php echo esc_url( home_url('/panou') ); ?>"
           class="w-full inline-flex items-center justify-center gap-2 rounded-2xl px-5 py-3 bg-glass-10 ring-1 ring-white/10 text-ink-200 font-semibold active:scale-[.99]">
          My dreams
        </a>
      <?php else: ?>
        <a href="<?php echo esc_url($url_register); ?>"
           class="w-full inline-flex items-center justify-center gap-2 rounded-2xl px-5 py-3 bg-accent-500 text-night-950 font-semibold shadow-dream-xl active:scale-[.99]">
          Create free account
        </a>
        <div class="grid grid-cols-2 gap-3">
          <a href="<?php echo esc_url($url_login); ?>"
             class="inline-flex items-center justify-center rounded-2xl px-5 py-3 bg-glass-10 ring-1 ring-white/10 text-ink-200 font-semibold active:scale-[.99]">
            Sign in
          </a>
          <a href="<?php echo esc_url($url_start); ?>"
             class="inline-flex items-center justify-center rounded-2xl px-5 py-3 bg-glass-10 ring-1 ring-white/10 text-ink-200 font-semibold active:scale-[.99]">
            Try as guest
          </a>
        </div>
      <?php endif; ?>

      <!-- meta mică -->
      <p class="mt-1 text-center text-xxs text-ink-600">
        Tracking <strong class="text-ink-400"><?php echo $keywords_count; ?></strong> dream keywords.
      </p>
    </div>
  </section>

  <!-- (OPȚIONAL) Formular ultra-compact – îl poți păstra sau elimina pentru versiunea „cea mai light” -->
  <section id="dream-form" class="hidden px-5 pb-3 mt-6">
    <div class="max-w-xl p-4 mx-auto rounded-2xl bg-night-900 ring-1 ring-white/10">
      <div class="mb-2 text-sm font-semibold text-ink-300">Start your dream now</div>
      <?php
        // Mode "ultra" – dacă ai suport în shortcode; altfel folosește "compact" și limitează max chars în UI
        echo do_shortcode('[da_dream_form mode="compact" plans_modal="auto" max_chars="1000" placeholder="Write the dream in a few lines…"]');
      ?>
      <p class="mt-2 text-xxs text-ink-600">Free: 5 interpretation/week · 10/lifetime.</p>
    </div>
  </section>

  <!-- Mini footer in-app -->
  <footer class="hidden px-5 pb-4 mt-auto safe-app">
    <div class="max-w-xl mx-auto text-center text-xxs text-ink-600">
      <span class="opacity-80">© <?php echo date('Y'); ?> Dreams Atlas</span>
      <span class="mx-2 opacity-20">•</span>
      <a href="<?php echo esc_url( home_url('/privacy-policy') ); ?>" class="underline decoration-dotted">Privacy</a>
      <span class="mx-2 opacity-20">•</span>
      <a href="<?php echo esc_url( home_url('/terms') ); ?>" class="underline decoration-dotted">Terms</a>
    </div>
  </footer>
</div>

<script>
  (function(){
    try {
      // Heuristics pentru a marca „is-app” (WebView Android/iOS + parametru ?app=1)
      var ua = navigator.userAgent || '';
      var isAndroidWV = /\bVersion\/\d+\.\d+.*Chrome\/\d+\.\d+.*\bwv\b/i.test(ua) || /Android.*(wv|AndroidWebView)/i.test(ua);
      var isiOSWV     = /(iPhone|iPad).*(WKWebView|; wv)/i.test(ua);
      var urlHasApp   = /[?&]app=1\b/.test(location.search);
      if (isAndroidWV || isiOSWV || urlHasApp || window.ReactNativeWebView) {
        document.documentElement.classList.add('is-app');
        document.body.classList.add('is-app');
      }
    } catch(e){}
  })();
</script>

<?php get_footer(); ?>
