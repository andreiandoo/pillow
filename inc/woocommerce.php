<?php
/**
 * WooCommerce Subscriptions Integration for Bedtime Stories
 *
 * @package Bedtime_Stories
 */

if (!defined('ABSPATH')) {
    exit;
}

// Product IDs for subscription plans (FIXED - do not change)
define('BS_PRODUCT_FREE', 68);
define('BS_PRODUCT_STORYTELLER', 69);
define('BS_PRODUCT_DREAMER', 70);
define('BS_PRODUCT_COLLECTOR', 71);

/**
 * Get the active subscription product ID for a user
 *
 * @param int $user_id User ID
 * @return int|null Product ID (69, 70, or 71) or null if no active subscription
 */
function bs_get_active_subscription_product_id($user_id) {
    if (!function_exists('wcs_get_users_subscriptions')) {
        return null;
    }

    $subscriptions = wcs_get_users_subscriptions($user_id);

    foreach ($subscriptions as $subscription) {
        // Only check active subscriptions
        if (!$subscription->has_status('active')) {
            continue;
        }

        foreach ($subscription->get_items() as $item) {
            $product_id = $item->get_product_id();

            // Check if it's one of our bedtime stories plans
            if (in_array($product_id, [BS_PRODUCT_STORYTELLER, BS_PRODUCT_DREAMER, BS_PRODUCT_COLLECTOR], true)) {
                return $product_id;
            }
        }
    }

    return null;
}

/**
 * Get user's plan based on active subscriptions
 *
 * @param int $user_id User ID
 * @return string Plan name: 'free', 'storyteller', 'dreamer', or 'collector'
 */
function bs_get_user_plan($user_id) {
    $product_id = bs_get_active_subscription_product_id($user_id);

    switch ($product_id) {
        case BS_PRODUCT_STORYTELLER:
            return 'storyteller';
        case BS_PRODUCT_DREAMER:
            return 'dreamer';
        case BS_PRODUCT_COLLECTOR:
            return 'collector';
        default:
            return 'free';
    }
}

/**
 * Get plan display name
 *
 * @param string $plan Plan slug
 * @return string Translated plan name
 */
function bs_get_plan_name($plan) {
    $names = [
        'free'        => __('Free', 'tailpress'),
        'storyteller' => __('Storyteller', 'tailpress'),
        'dreamer'     => __('Dreamer', 'tailpress'),
        'collector'   => __('Collector', 'tailpress'),
    ];

    return $names[$plan] ?? $plan;
}

/**
 * Check if user has access to print module (Collector plan only)
 *
 * @param int $user_id User ID
 * @return bool True if user has Collector plan
 */
function bs_has_print_access($user_id) {
    return bs_get_user_plan($user_id) === 'collector';
}

/**
 * Get subscription renewal date for a user
 *
 * @param int $user_id User ID
 * @return string|null Renewal date in Y-m-d format, or null if no active subscription
 */
function bs_get_subscription_renewal_date($user_id) {
    if (!function_exists('wcs_get_users_subscriptions')) {
        return null;
    }

    $subscriptions = wcs_get_users_subscriptions($user_id);

    foreach ($subscriptions as $subscription) {
        if ($subscription->has_status('active')) {
            $next_payment = $subscription->get_time('next_payment');
            if ($next_payment) {
                return date('Y-m-d', $next_payment);
            }
        }
    }

    return null;
}

/**
 * Reset monthly quota on subscription renewal
 * Hooked to subscription renewal events
 *
 * @param WC_Subscription $subscription Subscription object
 */
function bs_reset_monthly_quota_on_renewal($subscription) {
    $user_id = $subscription->get_user_id();

    if (!$user_id) {
        return;
    }

    // Check if this is a bedtime stories subscription
    $is_bs_subscription = false;
    foreach ($subscription->get_items() as $item) {
        $product_id = $item->get_product_id();
        if (in_array($product_id, [BS_PRODUCT_STORYTELLER, BS_PRODUCT_DREAMER, BS_PRODUCT_COLLECTOR], true)) {
            $is_bs_subscription = true;
            break;
        }
    }

    if (!$is_bs_subscription) {
        return;
    }

    // Reset monthly quota
    update_user_meta($user_id, 'bs_quota_used_monthly', 0);
    update_user_meta($user_id, 'bs_quota_reset_date', current_time('mysql'));

    $plan = bs_get_user_plan($user_id);
    bs_log_quota_event($user_id, 'monthly_reset', ['plan' => $plan]);
}
add_action('woocommerce_subscription_renewal_payment_complete', 'bs_reset_monthly_quota_on_renewal', 10, 1);

/**
 * Handle subscription status change (cancellation, expiry, etc.)
 *
 * @param WC_Subscription $subscription Subscription object
 * @param string $new_status New subscription status
 * @param string $old_status Old subscription status
 */
function bs_handle_subscription_status_change($subscription, $new_status, $old_status) {
    $user_id = $subscription->get_user_id();

    if (!$user_id) {
        return;
    }

    // Check if this is a bedtime stories subscription
    $is_bs_subscription = false;
    foreach ($subscription->get_items() as $item) {
        $product_id = $item->get_product_id();
        if (in_array($product_id, [BS_PRODUCT_STORYTELLER, BS_PRODUCT_DREAMER, BS_PRODUCT_COLLECTOR], true)) {
            $is_bs_subscription = true;
            break;
        }
    }

    if (!$is_bs_subscription) {
        return;
    }

    // If subscription is no longer active, log the event
    if (!in_array($new_status, ['active', 'pending'], true)) {
        $plan = bs_get_user_plan($user_id);
        bs_log_quota_event($user_id, 'subscription_status_change', [
            'old_status' => $old_status,
            'new_status' => $new_status,
            'plan'       => $plan,
        ]);
    }
}
add_action('woocommerce_subscription_status_updated', 'bs_handle_subscription_status_change', 10, 3);

/**
 * Get all available plans for display (for plan selection UI)
 *
 * @return array Array of plan data
 */
function bs_get_available_plans() {
    $plans = [
        [
            'id'          => BS_PRODUCT_FREE,
            'slug'        => 'free',
            'name'        => __('Free', 'tailpress'),
            'quota'       => 5,
            'quota_type'  => __('stories total', 'tailpress'),
            'price'       => __('Free', 'tailpress'),
            'features'    => [
                __('5 personalized stories', 'tailpress'),
                __('Multiple children', 'tailpress'),
                __('All languages', 'tailpress'),
            ],
        ],
        [
            'id'          => BS_PRODUCT_STORYTELLER,
            'slug'        => 'storyteller',
            'name'        => __('Storyteller', 'tailpress'),
            'quota'       => 30,
            'quota_type'  => __('stories per month', 'tailpress'),
            'price'       => get_woocommerce_currency_symbol() . '9.99',
            'features'    => [
                __('30 stories per month', 'tailpress'),
                __('Multiple children', 'tailpress'),
                __('All languages', 'tailpress'),
                __('Priority support', 'tailpress'),
            ],
        ],
        [
            'id'          => BS_PRODUCT_DREAMER,
            'slug'        => 'dreamer',
            'name'        => __('Dreamer', 'tailpress'),
            'quota'       => 60,
            'quota_type'  => __('stories per month', 'tailpress'),
            'price'       => get_woocommerce_currency_symbol() . '17.99',
            'features'    => [
                __('60 stories per month', 'tailpress'),
                __('Multiple children', 'tailpress'),
                __('All languages', 'tailpress'),
                __('Priority support', 'tailpress'),
                __('Extended story length', 'tailpress'),
            ],
        ],
        [
            'id'          => BS_PRODUCT_COLLECTOR,
            'slug'        => 'collector',
            'name'        => __('Collector', 'tailpress'),
            'quota'       => 120,
            'quota_type'  => __('stories per month', 'tailpress'),
            'price'       => get_woocommerce_currency_symbol() . '29.99',
            'features'    => [
                __('120 stories per month', 'tailpress'),
                __('Multiple children', 'tailpress'),
                __('All languages', 'tailpress'),
                __('Priority support', 'tailpress'),
                __('Extended story length', 'tailpress'),
                __('Print book module', 'tailpress'),
            ],
        ],
    ];

    return $plans;
}

/**
 * Get product URL for a plan
 *
 * @param int $product_id Product ID
 * @return string Product URL
 */
function bs_get_plan_url($product_id) {
    if ($product_id === BS_PRODUCT_FREE) {
        return '#'; // Free plan doesn't need checkout
    }

    return add_query_arg('add-to-cart', $product_id, wc_get_checkout_url());
}
