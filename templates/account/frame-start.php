<?php
// templates/account/frame-start.php
if (!defined('ABSPATH')) exit;

dreamsapp_user_must_be_logged_in();

$is_app = function_exists('da_is_app_mode') && da_is_app_mode();

$user_id   = get_current_user_id();
$stats     = dreamsapp_get_user_stats($user_id);
$userType  = $stats['user_type'] ?: 'free';
$isAdmin   = current_user_can('manage_options');        // ← ADMIN bypass
$isFree    = (!$isAdmin && $userType === 'free');   // dacă e admin, NU e considerat freemium

$user_plan = get_user_meta($user_id, 'da_plan', true) ?: 'free';

// $section trebuie setat în fiecare pagină (ex: 'dashboard', 'my-dreams', 'questions', 'history', 'settings'):
$section   = isset($section) ? $section : 'dashboard';

// helper classes
$grad_bg = 'bg-atlas-gradient';
$card    = 'rounded-2xl bg-night-950/90 backdrop-blur-xl shadow-dream-xl';
$chip    = 'px-3 py-1 rounded-full bg-glass-20 text-glass-60 text-xs';
$link    = 'text-glass-60 hover:text-white underline underline-offset-4';

// Birth / astro data
$birthdate   = get_user_meta($user_id, 'birthdate', true) ?: '';
$birth_time  = get_user_meta($user_id, 'birth_time', true) ?: '';   // HH:MM (local)
$birth_place = get_user_meta($user_id, 'birth_place', true) ?: '';  // City, Country
$birth_lat   = get_user_meta($user_id, 'birth_lat', true) ?: '';
$birth_lng   = get_user_meta($user_id, 'birth_lng', true) ?: '';
$birth_tz    = get_user_meta($user_id, 'birth_tz',  true) ?: (get_option('timezone_string') ?: '');

// Astro readiness
$missing = [];
if (!$birthdate) $missing[] = 'Birth date';
if (!$birth_time) $missing[] = 'Birth time';
if ($birth_lat === '') $missing[] = 'Latitude';
if ($birth_lng === '') $missing[] = 'Longitude';
if (!$birth_tz) $missing[] = 'Timezone';
$astro_ready = empty($missing);

$zodiac  = (!$isFree && !empty($stats['zodiac_sign'])) ? ucfirst($stats['zodiac_sign']) : '';
function dreams_caps($s){ return $s ? esc_html(ucfirst($s)) : '—'; }

if (!function_exists('da_count_dreams_since')) {
  function da_count_dreams_since($user_id, $since_ts) {
    $since = date('Y-m-d H:i:s', (int)$since_ts);
    $q = new WP_Query([
      'post_type'      => 'dream',
      'author'         => (int)$user_id,
      'posts_per_page' => 1,         // doar pentru found_posts
      'fields'         => 'ids',
      'orderby'        => 'date',
      'order'          => 'DESC',
      'date_query'     => [[ 'after' => $since, 'inclusive' => true ]],
    ]);
    return (int) $q->found_posts;
  }
}

// --- context user/plan ---
$uid        = get_current_user_id();
$now        = current_time('timestamp');
$user_plan  = isset($user_plan) ? $user_plan : ($stats['user_type'] ?? 'free'); // 'free' | 'dreamer' | 'morpheus'
$isAdmin    = isset($isAdmin) ? $isAdmin : current_user_can('manage_options');
$isFree     = ($user_plan === 'free' && !$isAdmin);
$isMorpheus = ($user_plan === 'morpheus' || $isAdmin);

// --- usage în ferestrele relevante ---
$used_30   = da_count_dreams_since($uid, $now - 30 * DAY_IN_SECONDS); // “per month” = ultimele 30 zile
$used_day  = da_count_dreams_since($uid, $now - DAY_IN_SECONDS);
$used_week = da_count_dreams_since($uid, $now - WEEK_IN_SECONDS);

// --- limite pe plan ---
$plan_label = [
  'free'     => 'Free User',
  'dreamer'  => 'Dreamer',
  'morpheus' => 'Morpheus',
][$user_plan] ?? 'Subscription';

$limits = [
  'free'     => ['month' => 10,   'day' => 1, 'week' => null],  // 10/lună, 1/zi
  'dreamer'  => ['month' => 30,  'day' => null,    'week' => null], // 30/lună, nelimitat pe zi
  'morpheus' => ['month' => 100, 'day' => null, 'week' => null], // 100/lună, nelimitat pe zi
];

$L = $limits[$user_plan] ?? ['month' => 0, 'day' => null, 'week' => null];

// calc pentru progress bar lunar
$month_limit = (int) ($L['month'] ?? 0);
$month_used  = (int) $used_30;
$month_left  = max(0, $month_limit > 0 ? ($month_limit - $month_used) : 0);
$month_pct   = $month_limit > 0 ? min(100, ($month_used / $month_limit) * 100) : 0;

// text pentru sub-limite (zi/săptămână)
$sub_limit_label = '';
$sub_limit_value = '';
if (!is_null($L['day'])) {
  $sub_limit_label = 'Today';
  $sub_limit_value = $L['day'] > 0 ? "{$used_day}/{$L['day']}" : 'No limit';
} elseif (!is_null($L['week'])) {
  $sub_limit_label = 'This week';
  $sub_limit_value = $L['week'] > 0 ? "{$used_week}/{$L['week']}" : 'No limit';
}

$dreams_count = (int) get_user_meta($user_id, 'dreams_count', true) ?: 0;

get_header('blank'); ?>

<div class="min-h-screen text-white ">
  <?php if($is_app) :
      include get_stylesheet_directory() . '/inc/mobile-stars-bg.php';
  else : 
      include get_stylesheet_directory() . '/inc/stars-bg.php';
  endif; ?>
  
  <div class="container relative z-10 px-6 pb-10 mx-auto mobile:px-0 mobile:w-full mobile:max-w-full">
    <!-- Layout -->
    <div class="grid grid-cols-1 lg:grid-cols-12 <?php if($is_app) : echo ''; else : echo 'gap-6 mt-10 mobile:mt-0'; endif; ?>">
      <!-- Sidebar -->
      <aside id="accountNav" class="z-20 self-start lg:col-span-3 <?php if($is_app) : echo 'top-[79px] sticky'; else : echo 'top-24 mobile:bg-night-950 mobile:top-16 sticky'; endif; ?>">

        <?php
        if($is_app) :
          $items = [
            'dashboard' => ['label' => 'Dashboard',     'url' => home_url('/account/?app=1')],
            'my-dreams' => ['label' => 'My Dreams',     'url' => home_url('/account/my-dreams/?app=1')],
            'questions'  => ['label' => 'Questions',     'url' => home_url('/account/questions/?app=1')],
          ];
          if (!$isFree) {
            $items['history']   = ['label' => 'History Usage', 'url' => home_url('/account/history/?app=1')];
            $items['my-plan']   = ['label' => 'My Plan', 'url' => home_url('/account/my-plan/?app=1')];
          }
          if ($isMorpheus) {
            if($dreams_count > 5) {
              $items['archetype'] = ['label' => 'My Archetype',         'url' => home_url('/account/archetype/?app=1')];
            };
            $items['info'] = ['label' => 'Collected infos',         'url' => home_url('/account/info/?app=1')];
            
          }
          $items['settings'] = ['label' => 'Settings',         'url' => home_url('/account/settings/?app=1')];
          
          if ($isAdmin) {
            $items['analytics'] = ['label' => 'Analytics',     'url' => home_url('/account/analytics/?app=1')];
            $items['report'] = ['label' => 'Report',     'url' => home_url('/account/report/?app=1')];
          }
          
          $items['logout'] = ['label' => 'Sign out',      'url' => wp_logout_url( home_url('/?app=1') )];
        else : 
          $items = [
            'dashboard' => ['label' => 'Dashboard',     'url' => home_url('/account/')],
            'my-dreams' => ['label' => 'My Dreams',     'url' => home_url('/account/my-dreams/')],
            'questions'  => ['label' => 'Questions',     'url' => home_url('/account/questions/')],
          ];
          if (!$isFree) {
            $items['history']   = ['label' => 'History Usage', 'url' => home_url('/account/history/')];
            $items['my-plan']   = ['label' => 'My Plan', 'url' => home_url('/account/my-plan/')];
          }
          if ($isMorpheus) {
            if($dreams_count > 5) {
              $items['archetype'] = ['label' => 'My Archetype',         'url' => home_url('/account/archetype/')];
            };
            $items['info'] = ['label' => 'Collected infos',         'url' => home_url('/account/info/')];
            
          }
          $items['settings'] = ['label' => 'Settings',         'url' => home_url('/account/settings/')];
          
          if ($isAdmin) {
            $items['analytics'] = ['label' => 'Analytics',     'url' => home_url('/account/analytics/')];
            $items['report'] = ['label' => 'Report',     'url' => home_url('/account/report/')];
          }
          
          $items['logout'] = ['label' => 'Sign out',      'url' => wp_logout_url( home_url('/') )];
        endif; 
        ?>

        <!-- Mobile: horizontal pills scroller -->
        <nav class="relative lg:hidden" aria-label="Account sections">
          <?php if($is_app) :

          else : ?>
            <!-- left / right fade hints -->
            <div class="absolute inset-y-0 left-0 w-6 pointer-events-none bg-gradient-to-r from-neutral-950 to-transparent"></div>
            <div class="absolute inset-y-0 right-0 w-6 pointer-events-none bg-gradient-to-l from-neutral-950 to-transparent"></div>
          <?php endif; ?>

          <ul id="account-tabs" class="flex gap-2 py-4 overflow-x-auto text-sm snap-x snap-mandatory no-scrollbar overscroll-x-contain scroll-smooth <?php if($is_app) : echo 'px-4'; else : echo 'px-8'; endif; ?>">
            <?php foreach ($items as $slug => $cfg):
              $active = ($section === $slug);
              $liSnap = $active ? 'snap-center' : 'snap-start';
              $base   = 'min-w-max px-4 py-2 rounded-xl ring-1 transition';
              $state  = $active
                ? 'bg-brand-gold text-brand-dark ring-amber-300 font-semibold'
                : 'bg-neutral-900/60 text-neutral-200 ring-white/10 hover:ring-amber-300/30';
              $aria   = $active ? 'aria-current="page"' : '';
            ?>
              <li class="<?php echo esc_attr($liSnap); ?>">
                <a href="<?php echo esc_url($cfg['url']); ?>"
                  class="<?php echo esc_attr("$base $state"); ?> inline-flex whitespace-nowrap shrink-0"
                  <?php echo $aria; ?>>
                  <?php echo esc_html($cfg['label']); ?>
                </a>
              </li>
            <?php endforeach; ?>
          </ul>
        </nav>

        <style>
          /* dezactivează snap temporar în timpul animației */
          #account-tabs.no-snap { scroll-snap-type: none; }
        </style>

        <script>
          (function () {
            const scroller = document.getElementById('account-tabs');
            if (!scroller) return;
            if (getComputedStyle(scroller).display === 'none') return;

            const activeLink = scroller.querySelector('[aria-current="page"]') || scroller.querySelector('[data-active="1"]');
            if (!activeLink) return;
            const item = activeLink.closest('li') || activeLink;

            const prefersReduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

            function centerActive({ smooth = true } = {}) {
              const left = item.offsetLeft - (scroller.clientWidth - item.offsetWidth) / 2;
              const target = Math.max(0, left);
              if (prefersReduced || !smooth) {
                scroller.scrollTo({ left: target, behavior: 'auto' });
                return;
              }
              scroller.classList.add('no-snap');
              scroller.scrollTo({ left: target, behavior: 'smooth' });
              let done = false;
              const finish = () => {
                if (done) return;
                done = true;
                scroller.classList.remove('no-snap');
                scroller.removeEventListener('scrollend', finish);
              };
              scroller.addEventListener('scrollend', finish, { once: true });
              setTimeout(finish, 500);
            }
            const run = () => requestAnimationFrame(() => requestAnimationFrame(() => centerActive({ smooth: true })));

            if (document.readyState === 'complete') run();
            else window.addEventListener('load', run, { once: true });

            window.addEventListener('resize', () => centerActive({ smooth: true }));
            window.addEventListener('orientationchange', () => setTimeout(() => centerActive({ smooth: true }), 120));
          })();
        </script>
        
        <!-- Desktop: vertical sidebar -->
        <nav class="hidden lg:block" aria-label="Account sections">
          <ul class="space-y-2">
            <?php foreach ($items as $slug => $cfg):
              $active = ($section === $slug);
              $base   = 'flex items-center justify-between w-full px-4 py-3 rounded-xl ring-1 transition';
              $state  = $active
                ? 'bg-amber-300 text-neutral-900 ring-amber-300 font-semibold'
                : 'bg-neutral-900/60 text-neutral-200 ring-white/10 hover:ring-amber-300/30';
              $aria   = $active ? 'aria-current="page"' : '';
            ?>
              <li>
                <a href="<?php echo esc_url($cfg['url']); ?>"
                  class="<?php echo esc_attr("$base $state"); ?>" <?php echo $aria; ?>>
                  <span><?php echo esc_html($cfg['label']); ?></span>
                  <svg class="w-4 h-4 opacity-70" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                    <path d="M9 6l6 6-6 6" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                  </svg>
                </a>
              </li>
            <?php endforeach; ?>
          </ul>
        </nav>

        <!-- Plan card -->
        <div class="<?php echo esc_attr($card); ?> p-5 mt-6 mobile:hidden">
          <?php if ($isAdmin): ?>
            <div class="flex items-center justify-between">
              <div>
                <div class="text-sm text-ink-600">Current plan</div>
                <div class="text-xl font-semibold">Administrator</div>
              </div>
              <span class="px-3 py-1 text-xs rounded-full bg-neutral-900/60 ring-1 ring-white/10 text-neutral-300">Full access</span>
            </div>
            <p class="mt-3 text-xs text-ink-600">Full history, zodiac-enhanced tone, and deeper insights enabled.</p>

          <?php else: ?>
            <div class="flex items-center justify-between">
              <div>
                <div class="text-sm text-ink-600">Current plan</div>
                <div class="text-xl font-semibold"><?php echo esc_html($plan_label); ?></div>
              </div>

              <?php if ($isFree): ?>
                <a href="<?php echo esc_url(home_url('/upgrade/')); ?>"
                  class="px-4 py-2 font-medium text-black transition rounded-xl bg-amber-300 hover:opacity-90">
                  Upgrade
                </a>
              <?php else: ?>
                <span class="px-3 py-1 text-xs rounded-full bg-neutral-900/60 ring-1 ring-white/10 text-neutral-300">Active subscription</span>
              <?php endif; ?>
            </div>

            <div class="mt-4 space-y-3">
              <!-- lunar -->
              <?php if ($month_limit > 0): ?>
                <div class="flex justify-between text-sm text-ink-600">
                  <span>Last 30 days</span>
                  <span><?php echo esc_html($month_used); ?>/<?php echo esc_html($month_limit); ?></span>
                </div>
                <div class="h-2 overflow-hidden rounded-full bg-neutral-800/60">
                  <div class="h-full bg-amber-300" style="width: <?php echo esc_attr($month_pct); ?>%"></div>
                </div>
                <p class="text-xs text-ink-600">
                  You have <strong><?php echo esc_html($month_left); ?></strong> interpretation<?php echo ($month_left==1?'':'s'); ?> left in this 30-day window.
                </p>
              <?php else: ?>
                <div class="text-sm text-ink-600">Monthly usage: <span class="font-medium text-ink-300">No limit</span></div>
              <?php endif; ?>

              <!-- zilnic / săptămânal (doar unde se aplică) -->
              <?php if ($sub_limit_label): ?>
                <div class="flex items-center justify-between text-sm">
                  <span class="text-ink-600"><?php echo esc_html($sub_limit_label); ?></span>
                  <span class="text-ink-300"><?php echo esc_html($sub_limit_value); ?></span>
                </div>
              <?php elseif ($user_plan === 'morpheus'): ?>
                <div class="text-sm text-ink-600">Daily limit: <span class="font-medium text-ink-300">No limit</span></div>
              <?php endif; ?>
            </div>

            <?php if ($isFree): ?>
              <p class="mt-2 text-xs text-ink-600">
                Free plan includes <strong>4/month</strong> and <strong>1/week</strong>. Upgrade for more.
              </p>
            <?php elseif ($user_plan === 'dreamer'): ?>
              <p class="mt-2 text-xs text-ink-600">
                Dreamer includes <strong>30/month</strong> and <strong>1/day</strong>.
              </p>
            <?php elseif ($user_plan === 'morpheus'): ?>
              <p class="mt-2 text-xs text-ink-600">
                Morpheus includes <strong>100/month</strong> with <strong>no daily cap</strong>.
              </p>
            <?php endif; ?>
          <?php endif; ?>
        </div>
      </aside>


      <!-- Content area -->
      <main class="relative z-10 lg:col-span-9 <?php if($is_app) : echo 'pb-32 px-0'; else : echo 'pb-4 mobile:px-6'; endif; ?>">
        <?php include(get_stylesheet_directory() . '/inc/account-checks.php'); ?>
