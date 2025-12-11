<?php
/**
 * Header (App Mode) – Dreams Atlas
 * Minimal, fără mega-nav/cookie bar, cu top bar discret.
 */
defined('ABSPATH') || exit;

include get_stylesheet_directory() . '/app/inc/init.php';


$user_id  = get_current_user_id();
$user     = wp_get_current_user();
$large_avatar   = $user_id ? get_avatar($user_id, 128, '', '', ['class'=>'rounded-full']) : '';
?><!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
  <meta charset="<?php bloginfo('charset'); ?>">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no, viewport-fit=cover">

  <link rel="profile" href="http://gmpg.org/xfn/11">
  <?php wp_head(); ?>
  <?php if($is_app) :
    include get_stylesheet_directory() . '/app/inc/styles.php';
  endif;?>
  <script async src="https://www.googletagmanager.com/gtag/js?id=G-V04KCJN28H"></script>
</head>
<body <?php body_class('bg-night-950 text-white antialiased app-mode'); ?>>

<?php do_action('tailpress_site_before'); ?>

<div x-data="{ open:false }" @keydown.window.escape="open=false" class="relative">
  <?php include get_stylesheet_directory() . '/inc/mobile-stars-bg.php'; ?>
  <span id="thispagename" class="hidden"><?php echo is_page() ? esc_html($page_title) : ''; ?></span>

  <div class="pointer-events-none ease-in-out transition-all duration-650 will-change-transform absolute inset-0 -z-10 bg-[radial-gradient(ellipse_at_top,rgba(255,196,0,0.06),transparent_60%)]" :class="open ? 'opacity-0' : 'opacity-100'"></div>
  <header id="site-header" class="sticky top-0 z-50 transition-transform ease-in-out safe-top duration-650 will-change-transform"
  :class="open ? '' : ''">
    <div class="container mx-auto">
      <div class="flex items-center justify-between gap-4 da-logo da-ease will-change-transform"
      :class="open ? 'da-open' : ''">
        <?php if(!is_user_logged_in()) : ?>
          <div class=""><?php get_the_title();?></div>
        <?php else : ?>
          <?php
            if (!isset($left_nav_app)) {
              $left_nav_app = ''; 
            }
            echo $left_nav_app;
          ?>

          <?php
          if (is_singular('post') || is_singular('dream') || is_page('dreams/zodiac-interpretation') || is_page('dictionary') || is_page('insights')) {
            $titles = '';
            if (!isset($titles)) {
              $titles = '';
            }            
          } else {
            echo $titles;
          }
          ?>
          
          <div class="flex items-center gap-3">
            <button id="mobile-search-btn" class="inline-flex items-center justify-center text-slate-200 md:hidden" aria-controls="mobile-search" aria-expanded="false" aria-label="Open menu">
                <svg xmlns="http://www.w3.org/2000/svg" version="1.1" xmlns:xlink="http://www.w3.org/1999/xlink" viewBox="0 0 12 12" style="enable-background:new 0 0 512 512" xml:space="preserve" class="w-6 h-6"><g><path d="m11.766 9.235-1.64-1.64c.461-.578.749-1.3.749-2.095 0-1.86-1.514-3.375-3.375-3.375S4.125 3.639 4.125 5.5 5.639 8.875 7.5 8.875c.795 0 1.517-.288 2.095-.75l1.64 1.64a.375.375 0 0 0 .53-.53zM4.875 5.5c0-1.447 1.178-2.625 2.625-2.625s2.625 1.178 2.625 2.625S8.947 8.125 7.5 8.125 4.875 6.947 4.875 5.5zM3.5 2.125h-3a.375.375 0 0 0 0 .75h3a.375.375 0 0 0 0-.75zM.5 5.875h2a.375.375 0 0 0 0-.75h-2a.375.375 0 0 0 0 .75zM3.5 8.125h-3a.375.375 0 0 0 0 .75h3a.375.375 0 0 0 0-.75z" fill="currentColor" opacity="1" data-original="#000000"></path></g></svg>
            </button>
            <button
              @click="open=true"
              type="button"
              aria-controls="da-offcanvas"
              :aria-expanded="open.toString()"
              class="z-[101] inline-flex items-center text-sm font-semibold text-brand-gold">
                <svg xmlns="http://www.w3.org/2000/svg" version="1.1" xmlns:xlink="http://www.w3.org/1999/xlink" viewBox="0 0 32 32" style="enable-background:new 0 0 512 512" xml:space="preserve" class="w-6 h-6"><g><path d="M5.998 3C4.353 3 3.001 4.36 3.001 6.004v5.256a3.01 3.01 0 0 0 2.997 2.997h5.256c1.645 0 3.004-1.353 3.004-2.997V6.004A3.022 3.022 0 0 0 11.254 3zm0 2.001h5.256a.984.984 0 0 1 1.004 1.004v5.256a.978.978 0 0 1-1.004.997H5.998a.977.977 0 0 1-1.004-.997V6.005a.982.982 0 0 1 1.004-1.004zM24.549 3.881c-1.17-1.17-3.094-1.176-4.264-.004l-3.57 3.57a3.036 3.036 0 0 0 0 4.27l3.57 3.57c1.17 1.17 3.094 1.165 4.264-.004l3.57-3.57a3.023 3.023 0 0 0 0-4.259zm-1.414 1.414 3.57 3.57c.411.411.416 1.024.004 1.436l-3.57 3.57a.996.996 0 0 1-1.441 0l-3.57-3.57a.997.997 0 0 1 0-1.44l3.57-3.57c.412-.411 1.025-.406 1.436.004zM5.998 16.738a3.01 3.01 0 0 0-2.997 2.997v6.267A3.01 3.01 0 0 0 5.998 29h5.256c1.645 0 3.004-1.353 3.004-2.998v-6.267c0-1.645-1.359-2.997-3.004-2.997zm0 2h5.256a.978.978 0 0 1 1.004.997v6.267a.977.977 0 0 1-1.004.997H5.998a.977.977 0 0 1-1.004-.997v-6.267a.977.977 0 0 1 1.004-.997zM19.699 17.72a3.024 3.024 0 0 0-3.005 3.005v5.277c0 1.646 1.36 2.998 3.005 2.998h6.297c1.645 0 3.005-1.353 3.005-2.998v-5.277a3.024 3.024 0 0 0-3.005-3.005zm0 2.001h6.297A.984.984 0 0 1 27 20.725v5.277a.977.977 0 0 1-1.004.997h-6.297a.977.977 0 0 1-1.004-.997v-5.277a.982.982 0 0 1 1.004-1.004z" fill="currentColor" opacity="1" data-original="#000000" class=""></path></g></svg>
            </button>
          </div>
        <?php endif;?>
      </div>
    </div>
  </header>

  <!-- Mobile search (simplified) -->
  <div id="mobile-search" class="absolute z-20 hidden left-4 right-4">
    <form onsubmit="return false;" class="flex items-center gap-2 px-3 py-2 border rounded-xl border-white/10 bg-night-950/95">
        <svg class="w-4 h-4 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path d="M21 21l-4.35-4.35M11 19a8 8 0 1 1 0-16 8 8 0 0 1 0 16Z" stroke-width="1.5"/></svg>
        <input id="site-search-mobile" type="search" autocomplete="off" placeholder="Search…" class="w-full text-sm bg-transparent border-none text-slate-100 placeholder:text-slate-400 focus:outline-none focus:border-none">
    </form>
    <div id="search-panel-mobile" class="hidden mt-2 overflow-hidden border rounded-xl border-white/10 bg-slate-950/95">
        <div id="search-results-mobile" class="max-h-[60vh] overflow-auto"></div>
    </div>
  </div>

  <!-- === OVERLAY (click pentru închidere) === -->
  <div x-show="open"
     x-transition:enter="transition-opacity duration-250 ease-out"
     x-transition:leave="transition-opacity duration-250 ease-in"
     @click="open=false"
     class="fixed inset-0 z-[98] backdrop-blur-sm"
     style="display:none"></div>

  <!-- === MENIU (intră din dreapta) === -->
  <aside id="da-offcanvas"
         class="fixed inset-y-0 right-0 z-[100] w-[15rem] max-w-sm da-panel da-ease will-change-transform"
         :class="open ? 'da-open' : ''"
          x-bind:style="open ? 'transition-delay:80ms' : 'transition-delay:0ms'"
         style="padding-top: calc(1rem + var(--sat, 0px)); padding-bottom: calc(.75rem + var(--sab, 0px));">

    <div class="absolute right-4 top-4">
      <button @click="open=false" class="inline-flex items-center justify-center w-8 h-8 text-brand-light">
        <svg viewBox="0 0 24 24" class="w-5 h-5" fill="currentColor"><path d="M18.3 5.71 12 12l6.3 6.29-1.41 1.42L10.59 13.4 4.29 19.7 2.88 18.3 9.17 12 2.88 5.71 4.29 4.3l6.3 6.3 6.29-6.3z"/></svg>
      </button>
    </div>

    <!-- Header meniu: avatar + nume + close -->
    <div class="flex items-center justify-center">
      <div class="flex flex-col items-center justify-center gap-3 pt-16">
        <div class="rounded-full ring-8 ring-glass-10">
          <a href="<?php echo esc_url(home_url('/account/?app=1')); ?>"><?php echo $large_avatar ?: '<div class="w-32 h-32 rounded-full bg-glass-20 ring-4 ring-brand-gold"></div>'; ?></a>
        </div>
        <div class="flex flex-wrap items-center justify-center gap-2 mt-2 text-center">
          <?php if (!is_user_logged_in()): ?>
            <div class="text-base font-semibold text-ink-100">Hello friend</div>
          <?php else: ?>
            <div class="text-sm text-ink-500"><a href="<?php echo esc_url(home_url('/account/?app=1')); ?>">Welcome</a></div>
            <div class="text-base font-semibold text-ink-100"><a href="<?php echo esc_url(home_url('/account/?app=1')); ?>"><?php echo esc_html($user_fname); ?></a></div>
          <?php endif; ?>
        </div>
        <?php if( is_user_logged_in() ): ?>
          <div class="flex items-center gap-2 my-4">
              <a href="<?php echo get_site_url();?>/dream-interpretation/?app=1" class="flex items-center justify-center flex-1 px-4 py-3 text-sm font-semibold text-center shadow-lg rounded-xl bg-brand-gold text-brand-dark shadow-brand-gold/10 gap-x-2">
                  <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" class="w-5 h-5">
                    <path fill-rule="evenodd" d="M12 2.25c-5.385 0-9.75 4.365-9.75 9.75s4.365 9.75 9.75 9.75 9.75-4.365 9.75-9.75S17.385 2.25 12 2.25ZM12.75 9a.75.75 0 0 0-1.5 0v2.25H9a.75.75 0 0 0 0 1.5h2.25V15a.75.75 0 0 0 1.5 0v-2.25H15a.75.75 0 0 0 0-1.5h-2.25V9Z" clip-rule="evenodd" />
                  </svg>
                  Decode a dream
              </a>
          </div>
        <?php endif; ?>
      </div>
    </div>

    <!-- Scrollable area -->
    <div class="h-[calc(100%-355px)] overflow-y-auto px-2 pb-16 py-4">
      <div class="absolute inset-0 -z-10 bg-[radial-gradient(ellipse_at_top,rgba(255,196,0,0.06),transparent_60%)]"></div>   
      <nav class="">
        <a href="<?php echo esc_url(home_url('/dreams/?app=1')); ?>"
          class="flex flex-row-reverse items-center justify-between gap-3 py-3 pr-2 text-brand-gold">
          <svg xmlns="http://www.w3.org/2000/svg" version="1.1" xmlns:xlink="http://www.w3.org/1999/xlink" viewBox="0 0 64 64" style="enable-background:new 0 0 512 512" xml:space="preserve" class="w-6 h-6"><g><path d="M50.145 51.116a1.146 1.146 0 0 1-.293-.493l-.384-1.244c-.256-.86-1.042-1.426-1.938-1.426s-1.683.567-1.957 1.426l-.384 1.244a1.35 1.35 0 0 1-.914.914l-1.225.384a2.019 2.019 0 0 0-1.445 1.957c0 .896.567 1.682 1.426 1.938l.768.238c-3.035 1.718-6.4 2.852-9.91 3.236C21.71 61.283 9.185 52.598 6.862 40.401c-2.249-9.362 2.652-19.584 11.904-22.766 5.87-2.084 13.075-1.48 17.317 3.62 2.048 2.58 2.87 6.017 2.066 9.217-.713 3.035-3.876 5.906-7.058 5.12-.512-.11-.622-.841-.165-1.097 2.725-1.628 3.493-4.736 2.579-7.589-1.646-4.663-7.845-4.992-12.124-2.926-7.753 3.676-8.265 13.623-3.822 20.005 7.424 11.465 24.942 8.832 32.714-1.207 2.925-3.529 4.882-7.972 5.668-12.873.092-.786 1.317-.768 1.408 0 1.28 7.845-1.774 15.616-7.204 21.211zm1.39-28.27C49.211 10.65 36.685 1.965 24.507 3.959c-4.242.457-8.247 2.011-11.74 4.37l.385.128c.877.256 1.462 1.06 1.462 1.975s-.585 1.7-1.462 1.975l-1.427.438c-.603.202-1.079.659-1.261 1.262l-.44 1.445a2.063 2.063 0 0 1-1.992 1.463c-.896 0-1.7-.586-1.975-1.463l-.183-.622C1.962 20.177-.031 26.723 1.047 33.343c.092.768 1.317.768 1.409 0 .786-4.9 2.742-9.344 5.668-12.873 7.771-10.04 25.29-12.672 32.713-1.226 4.444 6.382 3.932 16.33-3.822 20.005-4.278 2.085-10.477 1.737-12.123-2.907-.914-2.853-.146-5.962 2.578-7.589.457-.256.348-1.006-.164-1.115-3.182-.768-6.345 2.102-7.059 5.138-.804 3.2.019 6.62 2.067 9.216 4.242 5.102 11.447 5.705 17.316 3.62 9.253-3.2 14.153-13.403 11.904-22.765zm-46.6 27.291L4.453 51.7a4.089 4.089 0 0 1-2.702 2.702l-1.563.482a.266.266 0 0 0 0 .509l1.563.482a4.089 4.089 0 0 1 2.702 2.702l.482 1.563c.077.25.43.25.508 0l.482-1.563a4.089 4.089 0 0 1 2.702-2.702l1.563-.482a.266.266 0 0 0 0-.509l-1.563-.482A4.089 4.089 0 0 1 5.925 51.7l-.482-1.563a.266.266 0 0 0-.508 0zm42.389-.212-.38 1.234a3.227 3.227 0 0 1-2.134 2.133l-1.233.38a.21.21 0 0 0 0 .401l1.233.381a3.227 3.227 0 0 1 2.133 2.133l.38 1.234a.21.21 0 0 0 .402 0l.38-1.234a3.227 3.227 0 0 1 2.133-2.133l1.234-.38a.21.21 0 0 0 0-.402l-1.234-.38a3.227 3.227 0 0 1-2.133-2.133l-.38-1.234a.21.21 0 0 0-.401 0zm11.749-33.711-.437 1.415a3.701 3.701 0 0 1-2.446 2.446l-1.415.436a.24.24 0 0 0 0 .46l1.415.437a3.701 3.701 0 0 1 2.446 2.446l.437 1.415a.24.24 0 0 0 .46 0l.436-1.415a3.701 3.701 0 0 1 2.446-2.446l1.415-.437a.24.24 0 0 0 0-.46l-1.415-.436a3.701 3.701 0 0 1-2.446-2.446l-.436-1.415a.24.24 0 0 0-.46 0zM7.809 5.85l-.441 1.43a3.743 3.743 0 0 1-2.474 2.474l-1.43.441a.243.243 0 0 0 0 .465l1.43.442a3.743 3.743 0 0 1 2.474 2.473l.441 1.43c.07.23.395.23.465 0l.442-1.43a3.743 3.743 0 0 1 2.473-2.473l1.43-.442a.243.243 0 0 0 0-.465l-1.43-.441A3.743 3.743 0 0 1 8.716 7.28l-.442-1.43a.243.243 0 0 0-.465 0z" fill="currentColor" opacity="1" data-original="#000000" class=""></path></g></svg>
          <span class="font-semibold text-brand-light">Dreams Pool</span>
        </a>
        <a href="<?php echo esc_url(home_url('/dreams/zodiac-interpretation/?app=1')); ?>"
          class="flex flex-row-reverse items-center justify-between gap-3 py-3 pr-2 text-brand-gold">
          <svg xmlns="http://www.w3.org/2000/svg" version="1.1" xmlns:xlink="http://www.w3.org/1999/xlink" viewBox="0 0 64 64" style="enable-background:new 0 0 512 512" xml:space="preserve" class="w-6 h-6"><g><path d="M32 .377a8.876 8.876 0 1 1 0 17.753A8.876 8.876 0 0 1 32 .377zM0 49.654a8.876 8.876 0 1 0 17.753 0 8.876 8.876 0 0 0-17.753 0zm46.247-.349a8.876 8.876 0 1 0 17.753 0 8.876 8.876 0 0 0-17.753 0zm.372 10.134a.916.916 0 0 0 .29-1.261.917.917 0 0 0-1.261-.29 25.67 25.67 0 0 1-13.643 3.906c-4.857 0-9.582-1.35-13.662-3.905a.915.915 0 1 0-.97 1.55 27.53 27.53 0 0 0 14.632 4.184c5.19 0 10.243-1.447 14.614-4.184zm13.007-22.545c.02-.303.02-.607.02-.912a27.593 27.593 0 0 0-14.632-24.379.914.914 0 1 0-.86 1.613 25.768 25.768 0 0 1 13.664 22.766c0 .266 0 .534-.016.798a.915.915 0 0 0 1.824.114zm-54.273.855a.915.915 0 0 0 .856-.97c-.017-.264-.016-.531-.016-.797 0-9.57 5.234-18.293 13.661-22.765a.915.915 0 0 0-.857-1.616c-9.026 4.79-14.633 14.132-14.633 24.38 0 .306 0 .61.02.913a.915.915 0 0 0 .97.855z" fill="currentColor" opacity="1" data-original="#000000"></path></g></svg>
          <span class="font-semibold text-brand-light">Zodiac Hub</span>
        </a>
        <a href="<?php echo esc_url(home_url('/dictionary/?app=1')); ?>"
          class="flex flex-row-reverse items-center justify-between gap-3 py-3 pr-2 text-brand-gold">
          <svg xmlns="http://www.w3.org/2000/svg" version="1.1" xmlns:xlink="http://www.w3.org/1999/xlink" viewBox="0 0 64 64" style="enable-background:new 0 0 512 512" xml:space="preserve" class="w-6 h-6"><g><path d="M58.47 44.31c0 1.28.231 2.56.666 3.763H27.497v-2.662c0-2.022-1.638-3.66-3.635-3.66h-8.089c-1.996 0-3.635 1.638-3.635 3.66v2.355c-1.28-.486-2.252-1.536-2.431-2.79-.205-1.152.102-2.253.844-3.098a3.711 3.711 0 0 1 2.842-1.33h45.743a11.21 11.21 0 0 0-.665 3.762zm-4.172-30c-.281-1.767-2.022-3.124-3.993-3.124H4.843c.46 1.203.666 2.483.666 3.763s-.205 2.56-.666 3.763h45.77a3.814 3.814 0 0 0 2.84-1.305 3.863 3.863 0 0 0 .845-3.098zM50.07 1.545H3.542a3.542 3.542 0 0 0 0 7.083h46.75c3.144 0 6.05 2.162 6.538 5.268.625 3.967-2.415 7.375-6.222 7.375H3.542a3.542 3.542 0 0 0 0 7.083h47.066c3.683 0 7.048-1.487 9.456-3.93 2.636-2.636 4.159-6.302 3.903-10.375-.447-7.133-6.75-12.504-13.897-12.504zm10.372 49.087H27.497v7.09h32.945c1.97 0 3.558-1.587 3.558-3.532a3.55 3.55 0 0 0-3.558-3.558zm-47.05-12.645h47.05c1.97 0 3.558-1.588 3.558-3.533s-1.587-3.533-3.558-3.533h-47.05c-3.685 0-7.064 1.485-9.47 3.917C1.284 37.476-.227 41.136.03 45.232c.41 6.502 5.733 11.57 12.107 12.364v-7.168c-2.508-.537-4.556-2.457-4.966-5.043-.64-3.967 2.407-7.397 6.22-7.397zm2.59 24.172 3.519-2.821 4.188 2.967a.793.793 0 0 0 1.251-.647V45.403c0-.598-.485-1.083-1.083-1.083h-8.08c-.598 0-1.083.485-1.083 1.083v16.138a.793.793 0 0 0 1.289.619z" fill="currentColor" opacity="1" data-original="#000000" class=""></path></g></svg>
          <span class="font-semibold text-brand-light">Dictionary</span>
        </a>
        <a href="<?php echo esc_url(home_url('/insights/?app=1')); ?>"
          class="flex flex-row-reverse items-center justify-between gap-3 py-3 pr-2 text-brand-gold">
          <svg xmlns="http://www.w3.org/2000/svg" version="1.1" xmlns:xlink="http://www.w3.org/1999/xlink" viewBox="0 0 24 24" style="enable-background:new 0 0 512 512" xml:space="preserve" class="w-6 h-6"><g><path d="M18 23H6a1 1 0 0 1 0-2h12a1 1 0 0 1 0 2zm5-17v8a5 5 0 0 1-5 5H6a5 5 0 0 1-5-5V6a5 5 0 0 1 5-5h12a5 5 0 0 1 5 5zM5 8a1 1 0 0 0 1 1h6a1 1 0 0 0 0-2H6a1 1 0 0 0-1 1zm14 4a1 1 0 0 0-1-1H6a1 1 0 0 0 0 2h12a1 1 0 0 0 1-1z" fill="currentColor" opacity="1" data-original="#000000" class=""></path></g></svg>
          <span class="font-semibold text-brand-light">Insights</span>
        </a>

        <div x-data="{ openSub:false }" class="rounded-xl">
          <button @click="openSub=!openSub"
              class="flex flex-row-reverse items-center justify-between w-full py-3 pr-2 text-brand-gold">
            <span class="">
              <svg xmlns="http://www.w3.org/2000/svg" version="1.1" xmlns:xlink="http://www.w3.org/1999/xlink" viewBox="0 0 64 64" style="enable-background:new 0 0 512 512" xml:space="preserve" class="w-6 h-6"><g><path d="M22.5 4.968c-4.241-1.262-4.644-2.67-6.106-2.725-1.683-.055-2.926 4.992-1.098 10.313a20.587 20.587 0 0 1 2.377-.293 24.534 24.534 0 0 1 1.61-.054c1.664 0 3.273.164 4.79.512a31.2 31.2 0 0 0-1.627-1.08c-.896-.566-1.829-1.151-2.816-2.029a.923.923 0 0 1-.073-1.298.922.922 0 0 1 1.298-.055c.86.768 1.682 1.28 2.578 1.847.842.53 1.72 1.079 2.688 1.902.366.31.695.621 1.006.969a35.69 35.69 0 0 1 1.81-5.431C26.962 5.9 24.512 5.57 22.501 4.968zm17.536.438a27.867 27.867 0 0 0-4.315 8.778c-1.335.603-2.578 1.407-3.73 2.358a16.544 16.544 0 0 0-3.328-2.176A34.854 34.854 0 0 1 34.587 1.33c1.17-1.59 3.511-1.774 4.974-.439.018.018.037.037.037.055 1.28 1.152 1.444 3.09.438 4.461zm6.18 8.686c-6.308-.402-11.044 1.719-14.225 4.937-3.163-3.218-7.9-5.34-14.208-4.937-8.612.53-17.462 7.15-16.786 19.766.951 17.81 11.995 32.439 26.166 29.842.732-.128 1.427-.31 2.067-.548.896-.311 1.828-.476 2.76-.476s1.866.165 2.762.476c.658.237 1.353.42 2.084.548 14.172 2.597 25.216-12.032 26.167-29.842.676-12.616-8.174-19.236-16.786-19.766zm2.177 13.092c-1.006-2.523-.146-5.23 1.901-6.052s4.535.548 5.54 3.072c1.025 2.523.165 5.248-1.882 6.07-2.067.823-4.553-.566-5.56-3.09zm7.277 10.734c-1.17.11-2.249-1.024-2.395-2.524s.695-2.797 1.883-2.907c1.189-.128 2.268 1.006 2.414 2.505.128 1.5-.713 2.816-1.902 2.926z" fill="currentColor" opacity="1" data-original="#000000" class=""></path></g></svg>
            </span>
            <span class="flex items-center gap-2">
              <span class="font-semibold text-brand-light">Knowledge</span>
              <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-4 h-4 transition-transform duration-200 size-4" :class="openSub ? 'rotate-180' : ''">
                <path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5" />
              </svg>
            </span>
          </button>
          <div x-show="openSub" x-collapse class="py-1 text-sm text-right text-ink-300" style="display:none">
            <a href="<?php echo esc_url(home_url('/dreams/psychology/freud-dream-theory/?app=1')); ?>" class="block px-3 py-2">Freud’s Dream Theory</a>
            <a href="<?php echo esc_url(home_url('/dreams/psychology/jung-archetypes/?app=1')); ?>" class="block px-3 py-2">Jung and Archetypes</a>
            <a href="<?php echo esc_url(home_url('/archetypes/?app=1')); ?>" class="block px-3 py-2">Archetypes</a>
            <a href="<?php echo esc_url(home_url('/dreams/psychology/modern-neuroscience/?app=1')); ?>" class="block px-3 py-2">Modern Neuroscience of Dreams</a>
            <a href="<?php echo esc_url(home_url('/dreams/spiritual/biblical-meanings/?app=1')); ?>" class="block px-3 py-2">Biblical Meanings</a>
            <a href="<?php echo esc_url(home_url('/dreams/spiritual/islamic-interpretation/?app=1')); ?>" class="block px-3 py-2">Islamic Dream Interpretation</a>
            <a href="<?php echo esc_url(home_url('/dreams/spiritual/mythology-traditions/?app=1')); ?>" class="block px-3 py-2">Mythology &amp; Ancient Traditions</a>
            <a href="<?php echo esc_url(home_url('/dreams/spiritual/new-age-energy/?app=1')); ?>" class="block px-3 py-2">New Age &amp; Energy-Based Interpretations</a>
          </div>
        </div>

        <div x-data="{ openSub:false }" class="rounded-xl">
          <button @click="openSub=!openSub"
              class="flex flex-row-reverse items-center justify-between w-full py-3 pr-2 text-brand-gold">
            <span class="">
              <svg xmlns="http://www.w3.org/2000/svg" version="1.1" xmlns:xlink="http://www.w3.org/1999/xlink" viewBox="0 0 24 24" style="enable-background:new 0 0 512 512" xml:space="preserve" class="w-7 h-7"><g><path d="M14 9.24h-4c-.73 0-1.42.29-1.94.81s-.81 1.21-.81 1.94v5c0 1.25.51 2.47 1.39 3.36.89.88 2.11 1.39 3.36 1.39s2.46-.49 3.36-1.39 1.39-2.09 1.39-3.36v-5c0-.73-.29-1.42-.81-1.94s-1.21-.81-1.94-.81zm-2.71 7.04c.39-.39 1.03-.39 1.42 0s.39 1.03 0 1.42-1.03.39-1.42 0-.39-1.03 0-1.42zm1.42-1.86c-.39.39-1.03.39-1.42 0s-.39-1.03 0-1.42 1.03-.39 1.42 0 .39 1.03 0 1.42zM9.42 7.46c1.4-.95 3.76-.95 5.16 0a.751.751 0 0 0 .84-1.24c-1.92-1.3-4.92-1.3-6.84 0-.34.23-.43.7-.2 1.04s.7.43 1.04.2z" fill="currentColor" opacity="1" data-original="#000000" class=""></path><path d="M17.42 3.78c-2.99-2.03-7.85-2.03-10.84 0a.751.751 0 0 0 .84 1.24c2.53-1.71 6.63-1.71 9.16 0 .34.23.81.14 1.04-.2s.14-.81-.2-1.04z" fill="currentColor" opacity="1" data-original="#000000" class=""></path></g></svg>
            </span>
            <span class="flex items-center gap-2">
              <span class="font-semibold text-brand-light">Dream Control</span>
              <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-4 h-4 transition-transform duration-200 size-4" :class="openSub ? 'rotate-180' : ''">
                <path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5" />
              </svg>
            </span>
          </button>
          <div x-show="openSub" x-collapse class="py-1 text-sm text-right text-slate-400" style="display:none">
            <a href="<?php echo esc_url(home_url('/lucid-dreaming/what-is-lucid-dreaming/?app=1')); ?>" class="block px-3 py-2">What Is Lucid Dreaming?</a>
            <a href="<?php echo esc_url(home_url('/lucid-dreaming/lucid-vs-normal/?app=1')); ?>" class="block px-3 py-2">Lucid vs Normal Dreaming</a>
            <a href="<?php echo esc_url(home_url('/lucid-dreaming/benefits-risks/?app=1')); ?>" class="block px-3 py-2">Benefits &amp; Risks</a>
            <a href="<?php echo esc_url(home_url('/lucid-dreaming/techniques/?app=1')); ?>" class="block px-3 py-2">Techniques &amp; How-Tos</a>
          </div>
        </div>

        <div x-data="{ openSub:false }" class="rounded-xl">
          <button @click="openSub=!openSub"
              class="flex flex-row-reverse items-center justify-between w-full py-3 pr-2 text-brand-gold">
            <span class="">
              <svg xmlns="http://www.w3.org/2000/svg" version="1.1" xmlns:xlink="http://www.w3.org/1999/xlink" viewBox="0 0 512 512" style="enable-background:new 0 0 512 512" xml:space="preserve" class="w-6 h-6"><g><circle cx="196" cy="180" r="15" fill="currentColor" opacity="1" data-original="#000000" class=""></circle><circle cx="316" cy="180" r="15" fill="currentColor" opacity="1" data-original="#000000" class=""></circle><path d="M413.956 131.191C399.761 55.174 333.332 0 256 0S112.24 55.174 98.046 131.191L30.01 495.556l17.562.478c12.59.342 18.678 3.112 26.386 6.619 9.629 4.381 20.544 9.347 41.38 9.347s31.75-4.965 41.38-9.347c8.171-3.717 14.625-6.653 28.958-6.653 14.332 0 20.785 2.936 28.955 6.653 9.629 4.381 20.543 9.347 41.379 9.347 20.835 0 31.749-4.966 41.378-9.347 8.17-3.717 14.623-6.653 28.954-6.653 14.33 0 20.782 2.936 28.952 6.653 9.628 4.381 20.542 9.347 41.376 9.347s31.748-4.966 41.377-9.347c7.707-3.506 13.795-6.276 26.382-6.619l17.562-.478zM271 180c0-24.813 20.186-45 45-45 24.813 0 45 20.187 45 45s-20.187 45-45 45-45-20.187-45-45zm-30 0c0 24.813-20.187 45-45 45s-45-20.187-45-45 20.187-45 45-45 45 20.187 45 45z" fill="currentColor" opacity="1" data-original="#000000" class=""></path></g></svg>
            </span>
            <span class="flex items-center gap-2">
              <span class="font-semibold text-brand-light">Nightmares</span>
              <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-4 h-4 transition-transform duration-200 size-4" :class="openSub ? 'rotate-180' : ''">
                <path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5" />
              </svg>
            </span>
          </button>
          <div x-show="openSub" x-collapse class="py-1 text-sm text-right text-slate-400" style="display:none">
            <a href="<?php echo esc_url(home_url('/nightmares/common/?app=1')); ?>" class="block px-3 py-2">Common Nightmares</a>
            <a href="<?php echo esc_url(home_url('/nightmares/coping-strategies/?app=1')); ?>" class="block px-3 py-2">Coping Strategies</a>
            <a href="<?php echo esc_url(home_url('/nightmares/night-terror-paralysis/?app=1')); ?>" class="block px-3 py-2">Night Terrors &amp; Sleep Paralysis</a>
            <a href="<?php echo esc_url(home_url('/nightmares/trauma-ptsd/?app=1')); ?>" class="block px-3 py-2">Trauma PTSD</a>
            <a href="<?php echo esc_url(home_url('/nightmares/when-to-seek-help/?app=1')); ?>" class="block px-3 py-2">When to Seek Help</a>
          </div>
        </div>

        <div x-data="{ openSub:false }" class="rounded-xl">
          <button @click="openSub=!openSub"
              class="flex flex-row-reverse items-center justify-between w-full py-3 pr-2 text-brand-gold">
            <span class="">
              <svg xmlns="http://www.w3.org/2000/svg" version="1.1" xmlns:xlink="http://www.w3.org/1999/xlink" viewBox="0 0 64 64" style="enable-background:new 0 0 512 512" xml:space="preserve" class="w-6 h-6"><g><path d="M32 38.016c-.845 0-1.69.026-2.534.077V31.59h5.068v6.503A41.22 41.22 0 0 0 32 38.016zm14.438-11.29c.282 0 .512-.179.666-.46.205-.41.051-.922-.333-1.127l-14.745-7.808-14.797 7.808a.81.81 0 0 0-.384.487.803.803 0 0 0 .05.64c.18.358.564.665 1.127.332l13.39-7.09c.178-.078.383-.129.588-.129.205 0 .41.051.614.128l13.364 7.091a.9.9 0 0 0 .46.128zM8.883 46.925c.487.665 1.05 1.28 1.639 1.894h43.033c.563-.614 1.1-1.254 1.562-1.92-6.093-4.07-14.285-6.323-23.117-6.323-8.73 0-17.152 2.304-23.117 6.349zm52.275-17.741c0 5.734-1.664 11.11-4.556 15.616h-.026c-3.328-2.227-7.22-3.942-11.494-5.094V28.979c.41.18.819.282 1.28.282 1.28 0 2.432-.691 2.995-1.818a3.314 3.314 0 0 0 .256-2.56 3.395 3.395 0 0 0-1.639-2.022L33.23 15.053c-.717-.384-1.741-.384-2.432 0L16.05 22.86a3.347 3.347 0 0 0-1.664 2.022 3.425 3.425 0 0 0 .23 2.56c.794 1.51 2.817 2.176 4.301 1.536v10.727c-4.3 1.151-8.192 2.867-11.52 5.094-2.892-4.506-4.556-9.856-4.556-15.616C2.842 13.082 15.872 0 31.974 0c16.128 0 29.184 13.082 29.184 29.184zM9.83 24.217a1.3 1.3 0 0 0 1.28-1.28c0-.716-.588-1.28-1.28-1.28-.716 0-1.28.564-1.28 1.28 0 .692.564 1.28 1.28 1.28zm3.2 11.034c0-.717-.563-1.28-1.28-1.28-.716 0-1.28.563-1.28 1.28 0 .691.564 1.28 1.28 1.28.717 0 1.28-.589 1.28-1.28zm7.168-22.733c0-.716-.563-1.28-1.28-1.28-.69 0-1.28.564-1.28 1.28a1.3 1.3 0 0 0 1.28 1.28c.717 0 1.28-.588 1.28-1.28zm13.517-5.145c0-.717-.563-1.28-1.28-1.28-.691 0-1.28.563-1.28 1.28a1.3 1.3 0 0 0 1.28 1.28c.717 0 1.28-.59 1.28-1.28zm19.482 28.953c0-.69-.563-1.28-1.28-1.28a1.3 1.3 0 0 0-1.28 1.28c0 .717.589 1.28 1.28 1.28.717 0 1.28-.563 1.28-1.28zm.896-19.532c-2.535-4.48-6.272-8.039-10.88-10.317a1.256 1.256 0 0 0-1.716.563 1.28 1.28 0 0 0 .59 1.715 22.781 22.781 0 0 1 9.753 9.293c.256.41.691.64 1.126.64.205 0 .436-.051.64-.154.615-.358.82-1.126.487-1.74zm3.072 9.702c0-.691-.563-1.28-1.28-1.28a1.3 1.3 0 0 0-1.28 1.28c0 .717.589 1.28 1.28 1.28.717 0 1.28-.563 1.28-1.28zM32 22.093l10.522 5.58v11.418c-1.767-.384-3.585-.64-5.428-.82v-7.167c0-1.127-.921-2.074-2.048-2.074H28.98a2.081 2.081 0 0 0-2.073 2.074v7.168c-1.844.18-3.661.435-5.428.82V27.673zm25.216 39.603-4.352-10.317H11.136L6.784 61.696C6.297 62.822 7.424 64 9.01 64H54.99c1.587 0 2.713-1.178 2.227-2.304z" fill="currentColor" opacity="1" data-original="#000000" class=""></path></g></svg>
            </span>
            <span class="flex items-center gap-2">
              <span class="font-semibold text-brand-light">Dreams Atlas</span>
              <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-4 h-4 transition-transform duration-200 size-4" :class="openSub ? 'rotate-180' : ''">
                <path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5" />
              </svg>
            </span>
          </button>
          <div x-show="openSub" x-collapse class="py-1 text-sm text-right text-ink-300" style="display:none">
            <a href="<?php echo esc_url(home_url('/about-us/?app=1')); ?>" class="block px-3 py-2">About us</a>
            <a href="<?php echo esc_url(home_url('/upgrade/?app=1')); ?>" class="block px-3 py-2">Upgrade account</a>
            <a href="<?php echo esc_url(home_url('/frequent-questions/?app=1')); ?>" class="block px-3 py-2">Frequent Questions</a>
            <a href="<?php echo esc_url(home_url('/contact/?app=1')); ?>" class="block px-3 py-2">Contact</a>

            <div x-data="{ openSubTwo:false }" class="rounded-xl">
              <button @click="openSubTwo=!openSubTwo"
                  class="flex items-center justify-end w-full p-2 text-sm text-ink-300">
                <span class="flex items-center gap-2">
                  Legal
                  <svg class="w-4 h-4 transition-transform" :class="openSubTwo ? 'rotate-90' : ''" viewBox="0 0 24 24" fill="currentColor"><path d="M8 5v14l11-7z"/></svg>
                </span>
              </button>
              <div x-show="openSubTwo" x-collapse class="py-1 text-sm text-right text-slate-400" style="display:none">
                <a href="<?php echo esc_url(home_url('/terms/?app=1')); ?>" class="block px-3 py-2">Terms of use</a>
                <a href="<?php echo esc_url(home_url('/privacy-policy/?app=1')); ?>" class="block px-3 py-2">Privacy Policy</a>
                <a href="<?php echo esc_url(home_url('/refund_returns/?app=1')); ?>" class="block px-3 py-2">Refund and Returns Policy</a>
                <a href="<?php echo esc_url(home_url('/disclaimer/?app=1')); ?>" class="block px-3 py-2">Disclaimer</a>
              </div>
            </div>
          </div>
        </div>
      </nav>
    </div>
  </aside>
  <!-- === CONTENT WRAPPER (ce vrei să fie împins) === -->
  <div id="da-app-content" class="relative z-0 flex-grow site-content will-change-transform da-content da-ease" :class="open ? 'da-open' : ''">
    <div :class="open ? '-translate-x-60 translate-y-24' : 'translate-x-0 translate-y-0 transition-delay:80ms'">
      <?php do_action('tailpress_content_start'); ?>
      <main class="min-h-[100svh] text-ink-200 relative flex flex-col">
