<?php
/**
 * Template Name: App – Register
 * Description: Înregistrare + selectare plan/billing fără refresh; prețuri curate (promo/trial/fee), meta user (birthdate, da_email_verified, da_plan, zodiac_sign), email verify, redirect spre /check-email.
 */
if (!defined('ABSPATH')) exit;

get_header(); // dacă folosești header-blank.php

// ---------- Config ----------
$redirect_after_payment = home_url('/check-email');
$redirect_after_free    = home_url('/check-email');
$redirect_if_verified   = home_url('/dream-interpretation');

// ID-urile de produs (din brief)
$product_ids = [
  'free'              => 61,
  'dreamer_monthly'   => 62,
  'dreamer_yearly'    => 63,
  'morpheus_monthly'  => 64,
  'morpheus_yearly'   => 2393,
];

// Query params inițiale (pentru prima încărcare / link direct)
$plan_q    = isset($_GET['plan'])    ? sanitize_key($_GET['plan'])    : 'dreamer';
$billing_q = isset($_GET['billing']) ? sanitize_key($_GET['billing']) : 'monthly';
$plan_q    = in_array($plan_q, ['free','dreamer','morpheus'], true) ? $plan_q : 'dreamer';
$billing_q = in_array($billing_q, ['monthly','yearly'], true) ? $billing_q : 'monthly';

function da_key_for($plan, $billing) {
  return ($plan === 'free') ? 'free' : "{$plan}_{$billing}";
}
function da_get_product_price_block($product) {
  if (!$product) return '';
  if (!class_exists('WC_Subscriptions_Product') || !WC_Subscriptions_Product::is_subscription($product)) {
    return wp_kses_post($product->get_price_html());
  }

  $regular      = (float) $product->get_regular_price();
  $sale         = (float) $product->get_sale_price();
  $has_sale     = $sale && $sale < $regular;
  $display_now  = wc_get_price_to_display($product);

  $interval     = WC_Subscriptions_Product::get_interval($product);
  $period       = WC_Subscriptions_Product::get_period($product); // day|week|month|year
  $signup_fee   = (float) WC_Subscriptions_Product::get_sign_up_fee($product);
  $trial_length = (int) WC_Subscriptions_Product::get_trial_length($product);
  $trial_period = WC_Subscriptions_Product::get_trial_period($product);

  $unit = $period;
  if ($interval > 1) { $unit = $period . 's'; } // simple plural

  ob_start(); ?>
  <div class="space-y-1">
    <div class="text-3xl font-bold leading-tight">
      <?php if ($has_sale): ?>
        <del class="mr-2 text-xl align-middle text-ink-700"><?php echo wc_price($regular); ?></del>
        <strong class="align-middle"><?php echo wc_price($sale); ?></strong>
      <?php else: ?>
        <strong><?php echo wc_price($display_now); ?></strong>
      <?php endif; ?>
      <span class="text-base font-normal text-ink-600">/ <?php echo esc_html($interval > 1 ? "{$interval} {$unit}" : $unit); ?></span>
    </div>
    <div class="text-sm text-ink-600">
      <?php if ($trial_length > 0): ?>
        <span>Includes a <?php echo esc_html($trial_length . ' ' . ($trial_length > 1 ? $trial_period . 's' : $trial_period)); ?> free trial.</span>
      <?php endif; ?>
      <?php if ($signup_fee > 0): ?>
        <span><?php echo ($trial_length>0 ? ' +' : ''); ?> One-time sign-up fee of <?php echo wc_price($signup_fee); ?>.</span>
      <?php endif; ?>
    </div>
  </div>
  <?php
  return ob_get_clean();
}

// Preluăm produsele și construim blocurile HTML de preț (pentru switch instant în JS)
$products = [];
$ui_prices = [];
foreach ($product_ids as $key => $pid) {
  $product         = function_exists('wc_get_product') ? wc_get_product($pid) : null;
  $products[$key]  = $product;
  $ui_prices[$key] = ($key === 'free')
    ? ($product ? wp_kses_post($product->get_price_html()) : 'Free')
    : da_get_product_price_block($product);
}

// ---------- Handle submit ----------
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['da_reg_action']) && $_POST['da_reg_action']==='register') {
  check_admin_referer('da_register_nonce', 'da_register_token');

  $sel_plan    = sanitize_key($_POST['selected_plan'] ?? 'dreamer');
  $sel_billing = sanitize_key($_POST['selected_billing'] ?? 'monthly');
  $sel_key     = da_key_for($sel_plan, $sel_billing);
  $sel_pid     = (int) ($product_ids[$sel_key] ?? 0);

  $first_name  = sanitize_text_field($_POST['first_name'] ?? '');
  $last_name   = sanitize_text_field($_POST['last_name'] ?? '');
  $email       = sanitize_email($_POST['email'] ?? '');
  $birthdate   = sanitize_text_field($_POST['birthdate'] ?? '');
  $password    = trim($_POST['password'] ?? '');

  if ($first_name==='') $errors[] = 'Please enter your first name.';
  if ($email==='' || !is_email($email)) $errors[] = 'Please enter a valid email address.';
  if ($birthdate!=='' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $birthdate)) $errors[] = 'Birthdate must be in YYYY-MM-DD format.';

  if (empty($errors)) {
    $user = get_user_by('email', $email);

    // helper comun pt. setări meta + email verify + login
    $after_user_created = function($uid) use ($birthdate, $sel_plan, $first_name, $last_name) {
      if ($birthdate) {
        update_user_meta($uid, 'birthdate', $birthdate);
        if (function_exists('dreams_calc_zodiac_sign')) {
          update_user_meta($uid, 'zodiac_sign', dreams_calc_zodiac_sign($birthdate));
        }
      }
      update_user_meta($uid, 'da_email_verified', 0);
      update_user_meta($uid, 'da_plan', $sel_plan);

      // nume
      if ($first_name || $last_name) {
        $display = trim($first_name . ' ' . $last_name);
        wp_update_user([
          'ID'          => $uid,
          'first_name'  => $first_name,
          'last_name'   => $last_name,
          'display_name'=> $display ?: $first_name ?: $last_name,
        ]);
      }

      if (function_exists('da_send_verification_email')) {
        da_send_verification_email((int)$uid);
      }

      wp_set_current_user($uid);
      wp_set_auth_cookie($uid, true);
    };

    if ($user) {
      $after_user_created($user->ID);
    } else {
      $username = sanitize_user(current(explode('@', $email)));
      if (username_exists($username)) {
        $username .= '_' . wp_generate_password(4, false);
      }
      if ($password==='') $password = wp_generate_password(14, true, false);

      $display_name = trim($first_name . ' ' . $last_name) ?: $first_name ?: $last_name;

      $user_id = wp_insert_user([
        'user_login'   => $username,
        'user_email'   => $email,
        'user_pass'    => $password,
        'display_name' => $display_name,
        'first_name'   => $first_name,
        'last_name'    => $last_name,
        'role'         => 'customer',
      ]);

      if (is_wp_error($user_id)) {
        $errors[] = $user_id->get_error_message();
      } else {
        $after_user_created($user_id);
      }
    }

    if (empty($errors)) {
      if ($sel_plan === 'free') {
        wp_safe_redirect($redirect_after_free);
        exit;
      } else {
        if (function_exists('WC') && $sel_pid) {
          WC()->cart->empty_cart();
          WC()->cart->add_to_cart($sel_pid, 1);
          WC()->session->set('da_after_payment_redirect', $redirect_after_payment);
          wp_safe_redirect(wc_get_checkout_url());
          exit;
        } else {
          $errors[] = 'Checkout is temporarily unavailable.';
        }
      }
    }
  }
}

$card = 'plan-card relative p-8 rounded-3xl ring-1 ring-white/10 bg-glass-8 backdrop-blur-xl shadow-dream-xl transition will-change-transform';
?>
<style>
@keyframes daShimmer {0%{background-position:-200% 0}100%{background-position:200% 0}}
.da-shimmer{background-image:linear-gradient(110deg,rgba(255,255,255,0) 30%,rgba(255,255,255,0.3) 50%,rgba(255,255,255,0) 70%);background-size:200% 100%;animation:daShimmer 1.8s linear infinite}
.gold-pill-selected{
  position:relative;
  background-color:rgb(233 196 106);
  color:#0F0F14;
  box-shadow:0 0 0 1px rgba(233,196,106,.45), 0 8px 30px rgba(233,196,106,.25), inset 0 0 0 1px rgba(0,0,0,.05);
}
.gold-pill-selected ._shimmer{position:absolute;inset:0;opacity:.35}
.plan-selected{
  outline: none;
  box-shadow: 0 0 0 2px rgba(233,196,106,.55), 0 18px 60px rgba(233,196,106,.20);
}
/* Sticky CTA (mobile) */
#da-mobile-cta{position:sticky;top:64px;z-index:30;margin-bottom:2rem;}

/* Progress indicator (mobile) */
#da-steps .da-step{font-size:.75rem;line-height:1rem;color:#a3acc4}
#da-steps .da-step.active{color:#e9c46a;font-weight:600}
#da-steps .da-line{height:4px;border-radius:9999px;background:rgba(255,255,255,.12);position:relative;overflow:hidden}
#da-steps .da-line > span{position:absolute;left:0;top:0;bottom:0;width:0;border-radius:9999px;background:#e9c46a;transition:width .3s ease}
</style>

<main class="min-h-screen pt-16 bg-atlas-gradient text-ink-100">
  <!-- Premium header -->
  <section class="container px-4 pb-10 mx-auto md:px-8 pt-[80px] relative z-20">
    <?php include(get_stylesheet_directory() . '/inc/stars-bg.php'); ?>
    <div class="relative z-20 max-w-3xl mx-auto text-center animate-fade-in-up">
      <span class="inline-flex items-center gap-2 px-3 py-1 tracking-widest uppercase rounded-full text-xxs ring-1 ring-aura-500/30 bg-glass-5 text-aura-500">
        <svg width="14" height="14" viewBox="0 0 24 24" class="-mt-[1px]"><path fill="currentColor" d="M12 2l2.09 6.26L20 9l-5 3.64L16.18 20L12 16.9L7.82 20L9 12.64L4 9l5.91-.74L12 2z"/></svg>
        Premium Experience
      </span>
      <h1 class="mt-4 font-bold tracking-tight text-transparent md:text-6xl text-5xl mobile:text-3xl bg-clip-text bg-gradient-to-b from-ink-100 to-aura-500/90 font-display leading-[1.05]">
        Create Your Account · Choose Your Plan
      </h1>
      <p class="mt-4 text-ink-600 md:text-lg">
        Seamless sign-up. Premium feel. Privacy-first dream interpretations.
      </p>

      <?php if (!empty($errors)): ?>
        <div class="p-4 mt-6 text-left border rounded-2xl border-borderc-strong bg-glass-10 text-ink-300">
          <ul class="space-y-1 list-disc list-inside">
            <?php foreach ($errors as $e): ?><li><?php echo esc_html($e); ?></li><?php endforeach; ?>
          </ul>
        </div>
      <?php endif; ?>
    </div>
  </section>

  <!-- Sticky mobile CTA (shows current plan + jump to form) -->
  <section id="da-mobile-cta" class="container hidden px-4 py-3 mx-auto md:hidden ring-1 ring-borderc-soft bg-glass-10 backdrop-blur">
      <div class="flex flex-col w-full gap-y-4">
        <div class="flex items-center justify-between px-4">
          <div class="text-sm">
            <div class="text-ink-600">You’re choosing</div>
            <div id="da-mobile-choice" class="font-semibold text-ink-100">—</div>
          </div>
          <button type="button" id="da-mobile-continue"
            class="px-4 py-2 font-semibold rounded-xl bg-aura-500 text-night-900">
            Continue
          </button>
        </div>
        <div class="px-4" id="da-steps">
          <div class="flex justify-between mb-1">
            <span class="da-step" data-step="1">Choose plan</span>
            <span class="da-step" data-step="2">Account</span>
            <span class="da-step" data-step="3" id="da-step3-label">Checkout</span>
          </div>
          <div class="da-line"><span id="da-line-fill"></span></div>
        </div>
    </div>
  </section>

  <!-- Trust bar -->
  <section class="container relative z-20 px-4 pb-12 mx-auto md:px-8 mobile:hidden">
    <div class="flex flex-col items-center justify-center gap-4 text-sm md:flex-row text-ink-600 animate-fade-in">
      <div class="px-4 py-2 border rounded-full border-borderc-soft bg-glass-5">Privacy-first</div>
      <div class="px-4 py-2 border rounded-full border-borderc-soft bg-glass-5">Cancel anytime</div>
      <div class="px-4 py-2 border rounded-full border-borderc-soft bg-glass-5">Secure payments by Stripe</div>
    </div>
  </section>

  <!-- Pricing grid (no switcher bar) -->
  <section class="container relative z-20 px-4 pb-6 mx-auto mb-8 md:px-8">
    <div class="grid items-start gap-6 md:grid-cols-3"
         id="da-pricing-grid"
         data-prices='<?php echo wp_json_encode($ui_prices); ?>'
         data-pids='<?php echo wp_json_encode($product_ids); ?>'>

      <!-- Free -->
      <div class="<?php echo esc_attr($card); ?> hover:opacity-100 transition-all ease-in-out duration-150" data-card="free">
        <div class="flex items-center gap-3">
          <div class="grid w-10 h-10 place-items-center">
            <?php include get_template_directory() . '/resources/icons/freemium.svg'; ?>
          </div>
          <h3 class="text-xl font-bold">Free User</h3>
          <span class="hidden px-2 py-1 ml-auto border rounded-full text-xxs bg-glass-10 border-borderc-soft" data-selected-badge>Selected</span>
        </div>
        <p class="mt-2 text-ink-600">Taste the magic.</p>

        <div class="mt-4 text-3xl font-bold" data-price-slot="free"><?php echo $ui_prices['free']; ?></div>
          <?php
          $free_benefits = get_field('free_benefits', 'option');
          echo '<div class="flex flex-col mt-6 text-sm gap-y-2 text-ink-600">';
          echo $free_benefits ? wp_kses_post($free_benefits) : '';
          echo '</div>';
          ?>
        <button data-plan="free" data-billing="monthly"
                class="inline-flex items-center justify-center w-full px-5 py-3 mt-6 font-semibold rounded-2xl ring-1 ring-borderc-soft text-ink-200 hover:text-white bg-glass-10">
          Choose Free
        </button>
      </div>

      <!-- Dreamer -->
      <div class="<?php echo esc_attr($card); ?> !overflow-visible ring-yellow-200/30 hover:opacity-100 transition-all ease-in-out duration-150" style="background:linear-gradient(180deg, rgba(199,167,108,.14), rgba(11,14,20,.6));" data-card="dreamer">
        <!-- Promo ribbon -->
        <div class="absolute -top-3 right-4">
          <span class="px-3 py-1 text-base font-semibold rounded-full shadow text-brand-dark bg-brand-pink">
            First month €1.99
          </span>
        </div>

        <div class="flex items-center gap-3">
          <div class="grid w-10 h-10 place-items-center">
            <?php include get_template_directory() . '/resources/icons/dreamer.svg'; ?>
          </div>
        <h3 class="text-xl font-bold text-aura-500">Dreamer</h3>
        <span class="hidden px-2 py-1 ml-auto border rounded-full text-xxs bg-glass-10 border-borderc-soft" data-selected-badge>Selected</span>
        </div>
        <p class="mt-2 text-yellow-100/90">Your personal dream tracker with rich insights.</p>

        <div class="mt-4">
          <div class="flex flex-col gap-3">
            <div class="" data-price-slot="dreamer_monthly"><?php echo $ui_prices['dreamer_monthly']; ?></div>
            <div class="hidden" data-price-slot="dreamer_yearly"><?php echo $ui_prices['dreamer_yearly']; ?></div>
          </div>
        </div>

        <?php
        $dreamer_benefits = get_field('dreamer_benefits', 'option');
        echo '<div class="flex flex-col mt-6 text-sm gap-y-2 text-ink-600">';
        echo $dreamer_benefits ? wp_kses_post($dreamer_benefits) : '';
        echo '</div>';
        ?>

        <!-- Timing selector -->
        <div class="flex gap-2 mt-6">
          <button data-plan="dreamer" data-billing="monthly"
                  class="relative flex-1 px-4 py-2 overflow-hidden text-center timing-btn rounded-xl ring-1 ring-borderc-soft text-ink-200 hover:text-white bg-glass-10">
            <span class="pointer-events-none _shimmer da-shimmer"></span>
            Monthly
          </button>
          <button data-plan="dreamer" data-billing="yearly"
                  class="relative flex-1 px-4 py-2 overflow-hidden text-center timing-btn rounded-xl ring-1 ring-borderc-soft text-ink-200 hover:text-white bg-glass-10">
            <span class="pointer-events-none _shimmer da-shimmer"></span>
            Yearly
          </button>
        </div>
      </div>

      <!-- Morpheus -->
      <div class="<?php echo esc_attr($card); ?> ring-yellow-200/30 hover:opacity-100 transition-all ease-in-out duration-150" style="background:linear-gradient(180deg, rgba(199,167,108,.22), rgba(11,14,20,.6)); box-shadow: 0 20px 60px rgba(199,167,108,.18)" data-card="morpheus">
        <div class="flex items-center gap-3">
          <div class="grid w-10 h-10 place-items-center">
            <?php include get_template_directory() . '/resources/icons/morpheus.svg'; ?>
          </div>
          <h3 class="text-xl font-bold text-aura-500">Morpheus</h3>
          <span class="hidden px-2 py-1 ml-auto border rounded-full text-xxs bg-glass-10 border-borderc-soft" data-selected-badge>Selected</span>
        </div>
        <p class="mt-2 text-yellow-100/90">For devoted explorers — deep analytics & exclusive resources.</p>

        <div class="mt-4">
          <div class="flex flex-col gap-3">
            <div class="" data-price-slot="morpheus_monthly"><?php echo $ui_prices['morpheus_monthly']; ?></div>
            <div class="hidden" data-price-slot="morpheus_yearly"><?php echo $ui_prices['morpheus_yearly']; ?></div>
          </div>
        </div>

        <?php
        $morpheus_benefits = get_field('morpheus_benefits', 'option');
        echo '<div class="flex flex-col mt-6 text-sm gap-y-2 text-ink-600">';
        echo $morpheus_benefits ? wp_kses_post($morpheus_benefits) : '';
        echo '</div>';
        ?>

        <!-- Timing selector -->
        <div class="flex gap-2 mt-6">
          <button data-plan="morpheus" data-billing="monthly"
                  class="relative flex-1 px-4 py-2 overflow-hidden text-center timing-btn rounded-xl ring-1 ring-borderc-soft text-ink-200 hover:text-white bg-glass-10">
            <span class="pointer-events-none _shimmer da-shimmer"></span>
            Monthly
          </button>
          <button data-plan="morpheus" data-billing="yearly"
                  class="relative flex-1 px-4 py-2 overflow-hidden text-center timing-btn rounded-xl ring-1 ring-borderc-soft text-ink-200 hover:text-white bg-glass-10">
            <span class="pointer-events-none _shimmer da-shimmer"></span>
            Yearly
          </button>
        </div>
      </div>
    </div>
  </section>

  <!-- Sign-up form (upgraded) -->
  <section id="signup" class="container relative z-20 px-4 mx-auto pb-14 md:px-8">
    <div class="relative p-6 md:p-8 rounded-3xl ring-1 ring-white/10 bg-night-900/60 backdrop-blur-xl shadow-dream-xl animate-fade-in-up">
      <div class="grid items-center gap-8 md:grid-cols-5">
        <div class="md:col-span-2">
          <h2 class="text-2xl font-semibold tracking-wide font-display">Create your account</h2>
          <p class="mt-2 text-ink-600">You’re choosing: <span class="font-medium text-white" id="da-current-choice"></span></p>

          <div class="flex flex-col items-start mt-6 text-sm gap-y-4 text-ink-600">
            <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full ring-1 ring-borderc-soft bg-glass-10">
              <span class="w-1.5 h-1.5 rounded-full bg-aura-500"></span> Cancel anytime
            </div>
            <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full ring-1 ring-borderc-soft bg-glass-10">
              <span class="w-1.5 h-1.5 rounded-full bg-aura-500"></span> Secure payments by Stripe
            </div>
            <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full ring-1 ring-borderc-soft bg-glass-10">
              <span class="w-1.5 h-1.5 rounded-full bg-aura-500"></span> Privacy-first
            </div>
          </div>
        </div>

        <form method="post" class="grid grid-cols-1 gap-4 md:col-span-3 sm:grid-cols-2" id="da-register-form">
          <?php wp_nonce_field('da_register_nonce', 'da_register_token'); ?>
          <input type="hidden" name="da_reg_action" value="register">
          <input type="hidden" name="selected_plan" value="<?php echo esc_attr($plan_q); ?>" id="da-selected-plan">
          <input type="hidden" name="selected_billing" value="<?php echo esc_attr($billing_q); ?>" id="da-selected-billing">

          <div class="col-span-1">
            <label class="block mb-1 text-sm text-ink-500">First name</label>
            <input name="first_name" type="text" required class="w-full px-4 py-3 text-white border rounded-xl bg-night-900 border-borderc-soft focus:outline-none focus:ring-2 focus:ring-aura-500" placeholder="Your first name">
          </div>
          <div class="col-span-1">
            <label class="block mb-1 text-sm text-ink-500">Last name</label>
            <input name="last_name" type="text" class="w-full px-4 py-3 text-white border rounded-xl bg-night-900 border-borderc-soft focus:outline-none focus:ring-2 focus:ring-aura-500" placeholder="Your last name">
          </div>
          <div class="col-span-1">
            <label class="block mb-1 text-sm text-ink-500">Email</label>
            <input name="email" type="email" required class="w-full px-4 py-3 text-white border rounded-xl bg-night-900 border-borderc-soft focus:outline-none focus:ring-2 focus:ring-aura-500" placeholder="name@example.com">
          </div>

          <!-- Birthdate: Desktop (text) -->
          <div class="col-span-1 mobile:hidden">
            <label class="block mb-1 text-sm text-ink-500">Birthdate (YYYY-MM-DD)</label>
            <input name="birthdate" type="text" class="w-full px-4 py-3 text-white border rounded-xl bg-night-900 border-borderc-soft focus:outline-none focus:ring-2 focus:ring-aura-500" placeholder="1992-06-10">
          </div>

          <!-- Birthdate: Mobile (Year -> Month -> Day) -->
          <div class="col-span-1 md:hidden">
            <label class="block mb-1 text-sm text-ink-500">Birthdate</label>
            <div class="grid grid-cols-3 gap-2">
              <select id="bd-year" class="w-full px-3 py-3 text-white border rounded-xl bg-night-900 border-borderc-soft focus:outline-none focus:ring-2 focus:ring-aura-500">
                <option value="">Year</option>
              </select>
              <select id="bd-month" class="w-full px-3 py-3 text-white border rounded-xl bg-night-900 border-borderc-soft focus:outline-none focus:ring-2 focus:ring-aura-500">
                <option value="">Month</option>
              </select>
              <select id="bd-day" class="w-full px-3 py-3 text-white border rounded-xl bg-night-900 border-borderc-soft focus:outline-none focus:ring-2 focus:ring-aura-500">
                <option value="">Day</option>
              </select>
            </div>
            <input type="hidden" name="birthdate" id="bd-hidden" value="">
            <p class="mt-1 text-xxs text-ink-600">First pick year, then month, then day.</p>
          </div>

          <div class="col-span-1">
            <label class="block mb-1 text-sm text-ink-500">Password (optional)</label>
            <input name="password" type="password" class="w-full px-4 py-3 text-white border rounded-xl bg-night-900 border-borderc-soft focus:outline-none focus:ring-2 focus:ring-aura-500" placeholder="Leave empty for auto-generate">
          </div>

          <div class="col-span-1 mt-2 sm:col-span-2">
            <button type="submit" id="da-submit"
                    class="relative w-full py-3 overflow-hidden font-semibold tracking-wide transition mobile:tracking-normal mobile:px-4 rounded-2xl bg-aura-500 text-night-900 hover:brightness-110">
              <span class="absolute inset-0 da-shimmer opacity-30"></span>
              <span class="relative" id="da-submit-text">Create account &amp; Continue to Checkout</span>
            </button>
            <p class="mt-2 text-center text-xxs text-ink-600" id="da-subnote-paid">
              You’ll be redirected to our secure Stripe checkout to complete your subscription.
            </p>
            <p class="hidden mt-2 text-center text-xxs text-ink-600" id="da-subnote-free">
              Your Free plan will be activated instantly after sign-up.
            </p>
          </div>
        </form>
      </div>
    </div>
  </section>
</main>

<script>
(function(){
  const grid     = document.getElementById('da-pricing-grid');
  const prices   = JSON.parse(grid?.dataset?.prices || '{}');
  const pids     = JSON.parse(grid?.dataset?.pids || '{}');

  const hPlan    = document.getElementById('da-selected-plan');
  const hBilling = document.getElementById('da-selected-billing');
  const choice   = document.getElementById('da-current-choice');
  const btnText  = document.getElementById('da-submit-text');
  const notePaid = document.getElementById('da-subnote-paid');
  const noteFree = document.getElementById('da-subnote-free');

  const mobileCTA   = document.getElementById('da-mobile-cta');
  const mobileChoice= document.getElementById('da-mobile-choice');
  const mobileContinue = document.getElementById('da-mobile-continue');

  const isMobile = () => window.matchMedia('(max-width: 767px)').matches;

  const cards = {
    free:     grid?.querySelector('[data-card="free"]'),
    dreamer:  grid?.querySelector('[data-card="dreamer"]'),
    morpheus: grid?.querySelector('[data-card="morpheus"]')
  };

  function setChoiceLabel(plan, billing) {
    const label = plan==='free'
      ? 'Free'
      : (plan.charAt(0).toUpperCase()+plan.slice(1)) + ' • ' + (billing.charAt(0).toUpperCase()+billing.slice(1));
    if (choice) choice.textContent = label;
    if (mobileChoice) mobileChoice.textContent = label;
  }

  function setSubmitFor(plan) {
    if (plan==='free') {
      btnText.textContent = 'Create account';
      notePaid.classList.add('hidden');
      noteFree.classList.remove('hidden');
    } else {
      btnText.textContent = 'Create account & Continue to Checkout';
      notePaid.classList.remove('hidden');
      noteFree.classList.add('hidden');
    }
  }

  // plan highlight + dim the others
  function markSelectedPlan(plan) {
    Object.entries(cards).forEach(([key, el])=>{
      if (!el) return;
      const badge = el.querySelector('[data-selected-badge]');
      if (key === plan) {
        el.classList.add('plan-selected');
        el.classList.remove('opacity-45');
        if (badge) badge.classList.remove('hidden');
      } else {
        el.classList.remove('plan-selected');
        el.classList.add('opacity-45');
        if (badge) badge.classList.add('hidden');
      }
    });
  }

  // price slots visibility
  function togglePriceSlots(plan, billing) {
    const dm = grid.querySelector('[data-price-slot="dreamer_monthly"]');
    const dy = grid.querySelector('[data-price-slot="dreamer_yearly"]');
    if (dm && dy) {
      dm.classList.toggle('hidden', !(plan==='dreamer' && billing==='monthly'));
      dy.classList.toggle('hidden', !(plan==='dreamer' && billing==='yearly'));
    }
    const mm = grid.querySelector('[data-price-slot="morpheus_monthly"]');
    const my = grid.querySelector('[data-price-slot="morpheus_yearly"]');
    if (mm && my) {
      mm.classList.toggle('hidden', !(plan==='morpheus' && billing==='monthly'));
      my.classList.toggle('hidden', !(plan==='morpheus' && billing==='yearly'));
    }
  }

  // billing pill highlight
  function markSelectedBilling(plan, billing) {
    grid.querySelectorAll('.timing-btn').forEach(b=> b.classList.remove('gold-pill-selected'));
    const sel = cards[plan];
    if (!sel) return;
    sel.querySelectorAll('.timing-btn').forEach(b=>{
      const bplan    = b.getAttribute('data-plan');
      const bbilling = b.getAttribute('data-billing');
      if (bplan===plan && bbilling===billing) b.classList.add('gold-pill-selected');
    });
  }

  function syncURL(plan, billing) {
    const url = new URL(window.location.href);
    url.searchParams.set('plan', plan);
    if (plan!=='free') url.searchParams.set('billing', billing);
    else url.searchParams.delete('billing');
    // pe mobil adaug și ancora #signup pentru awareness că există formular
    if (isMobile()) {
      history.replaceState(null, '', url.toString() + '#signup');
    } else {
      history.replaceState(null, '', url.toString());
    }
  }

  // Reordonează cardul selectat pe primul loc (mobile)
  function reorderSelectedFirst(plan) {
    if (!isMobile()) return;
    const el = cards[plan];
    if (el && grid.firstElementChild !== el) {
      grid.prepend(el);
    }
  }

  // Scroll pe cardul selectat (mobile)
  function scrollCardIntoView(plan) {
    if (!isMobile()) return;
    const el = cards[plan];
    if (el) el.scrollIntoView({ behavior: 'smooth', block: 'start' });
  }

  function toggleMobileCTA(show) {
    if (!mobileCTA) return;
    mobileCTA.classList.toggle('hidden', !show);
  }

  function applySelection(plan, billing) {
    if (plan==='free') billing = 'monthly';
    hPlan.value    = plan;
    hBilling.value = billing;
    setChoiceLabel(plan, billing);
    setSubmitFor(plan);
    markSelectedPlan(plan);
    markSelectedBilling(plan, billing);
    togglePriceSlots(plan, billing);
    syncURL(plan, billing);

    // mobile niceties
    if (isMobile()) {
      reorderSelectedFirst(plan);
      toggleMobileCTA(true);
      // după reordonare, adu-l în viewport (prima vizită)
      scrollCardIntoView(plan);
    }
  }

  // wire buttons inside cards (both "Choose" and timing pills)
  function wireButtons(root) {
    root.querySelectorAll('button[data-plan]').forEach(btn=>{
      btn.addEventListener('click', (e)=>{
        e.preventDefault();
        const plan = btn.getAttribute('data-plan');
        const billing = btn.getAttribute('data-billing') || 'monthly';
        applySelection(plan, billing);
      });
    });
  }

  // Init from server-side query params
  applySelection('<?php echo esc_js($plan_q); ?>', '<?php echo esc_js($billing_q); ?>');
  wireButtons(grid);

  // Sticky CTA → scroll to form
  mobileContinue?.addEventListener('click', (e)=>{
    e.preventDefault();
    document.getElementById('signup')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
  });

  // ---------- Birthdate (mobile): Year -> Month -> Day ----------
  const by = document.getElementById('bd-year');
  const bm = document.getElementById('bd-month');
  const bd = document.getElementById('bd-day');
  const bh = document.getElementById('bd-hidden');

  function pad(n){ return String(n).padStart(2, '0'); }
  function isLeap(y){ return (y%4===0 && y%100!==0) || (y%400===0); }
  function daysInMonth(y,m){
    if (!y || !m) return 31;
    const mm = Number(m);
    return [31,(isLeap(y)?29:28),31,30,31,30,31,31,30,31,30,31][mm-1] || 31;
  }

  function populateYears() {
    if (!by) return;
    const now = new Date().getFullYear();
    const min = 1920;
    for (let y = now; y >= min; y--) {
      const opt = document.createElement('option');
      opt.value = y; opt.textContent = y;
      by.appendChild(opt);
    }
  }

  function populateMonths() {
    if (!bm) return;
    const months = ['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'];
    months.forEach((label, idx)=>{
      const v = pad(idx+1);
      const opt = document.createElement('option');
      opt.value = v; opt.textContent = label;
      bm.appendChild(opt);
    });
  }

  function populateDays(y,m) {
    if (!bd) return;
    bd.innerHTML = '<option value="">Day</option>';
    const n = daysInMonth(Number(y), Number(m));
    for (let d=1; d<=n; d++) {
      const opt = document.createElement('option');
      opt.value = pad(d); opt.textContent = d;
      bd.appendChild(opt);
    }
  }

  function syncHidden() {
    if (!bh) return;
    const y = by?.value || '';
    const m = bm?.value || '';
    const d = bd?.value || '';
    bh.value = (y && m && d) ? `${y}-${m}-${d}` : '';
  }

  // Only set up the mobile selects if they exist (i.e., on mobile)
  if (by && bm && bd && bh) {
    populateYears();
    populateMonths();
    by.addEventListener('change', ()=>{
      if (by.value && bm.value) populateDays(by.value, bm.value);
      syncHidden();
    });
    bm.addEventListener('change', ()=>{
      if (by.value && bm.value) populateDays(by.value, bm.value);
      syncHidden();
    });
    bd.addEventListener('change', syncHidden);
  }
})();
</script>

<script>
(function(){
  // Elemente
  const stepsWrap   = document.getElementById('da-steps');
  if (!stepsWrap) return; // iese pe desktop
  const stepEls     = stepsWrap.querySelectorAll('.da-step');
  const lineFill    = document.getElementById('da-line-fill');
  const step3Label  = document.getElementById('da-step3-label');
  const hPlan       = document.getElementById('da-selected-plan');
  const submitBtn   = document.getElementById('da-submit');

  // Totalul e 3 pași. Pentru Free schimb doar eticheta pasului 3.
  function syncLabels(){
    if (step3Label) step3Label.textContent = (hPlan?.value === 'free') ? 'Activate' : 'Checkout';
  }

  // Setează care pas e activ (1..3)
  function setActiveStep(n){
    stepEls.forEach(el => {
      const s = Number(el.dataset.step || '0');
      el.classList.toggle('active', s <= n);
    });
    const pct = ((n - 1) / (3 - 1)) * 100; // 0%, 50%, 100%
    if (lineFill) lineFill.style.width = pct + '%';
  }

  // Calculează pasul bazat pe poziția formularului în viewport
  function computeStep(){
    const form = document.getElementById('signup');
    if (!form) return 1;
    const r = form.getBoundingClientRect();
    const topEntered    = r.top <= window.innerHeight * 0.35;
    const bottomPassed  = r.bottom <= window.innerHeight * 0.35;
    if (bottomPassed) return 3;   // a trecut de formular -> ultimul pas
    if (topEntered)   return 2;   // formularul a intrat în viewport -> pasul 2
    return 1;                     // altfel: pasul 1
  }

  function tick(){
    syncLabels();
    setActiveStep(computeStep());
  }

  // Actualizări pe scroll/resize
  window.addEventListener('scroll', tick, { passive:true });
  window.addEventListener('resize', tick);

  // Dacă se schimbă planul/billing (click pe butoane din pricing), așteptăm repaint și refacem
  document.addEventListener('click', function(e){
    if (e.target && (e.target.matches('button[data-plan]') || e.target.closest('button[data-plan]') || e.target.classList.contains('timing-btn'))) {
      setTimeout(tick, 0);
    }
  });

  // Când apasă Submit → treci vizual în pasul 3
  submitBtn?.addEventListener('click', function(){ setActiveStep(3); });

  // Init
  tick();
})();
</script>


<?php get_footer('blank'); ?>
