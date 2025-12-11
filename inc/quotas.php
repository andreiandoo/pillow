<?php
/**
 * Quota Management for Bedtime Stories
 *
 * @package Bedtime_Stories
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Get quota limit for a plan
 *
 * @param string $plan Plan slug (free, storyteller, dreamer, collector)
 * @return int Quota limit
 */
function bs_plan_quota($plan) {
    $quotas = [
        'free'        => 5,   // All-time limit
        'storyteller' => 30,  // Monthly limit
        'dreamer'     => 60,  // Monthly limit
        'collector'   => 120, // Monthly limit
    ];

    return $quotas[$plan] ?? 0;
}

/**
 * Initialize quota tracking for a user
 *
 * @param int $user_id User ID
 */
function bs_init_user_quota($user_id) {
    $plan = bs_get_user_plan($user_id);
    $quota = bs_plan_quota($plan);

    // Initialize if not set
    if (get_user_meta($user_id, 'bs_quota_monthly', true) === '') {
        update_user_meta($user_id, 'bs_quota_monthly', $quota);
    }
    if (get_user_meta($user_id, 'bs_quota_used_monthly', true) === '') {
        update_user_meta($user_id, 'bs_quota_used_monthly', 0);
    }
    if (get_user_meta($user_id, 'bs_quota_alltime', true) === '') {
        update_user_meta($user_id, 'bs_quota_alltime', 0);
    }
    if (get_user_meta($user_id, 'bs_quota_reset_date', true) === '') {
        update_user_meta($user_id, 'bs_quota_reset_date', current_time('mysql'));
    }
}

/**
 * Get user's quota information
 *
 * @param int $user_id User ID
 * @return array Quota data
 */
function bs_get_user_quota($user_id) {
    bs_init_user_quota($user_id);

    $plan = bs_get_user_plan($user_id);
    $quota_limit = bs_plan_quota($plan);

    $quota_used_monthly = (int) get_user_meta($user_id, 'bs_quota_used_monthly', true);
    $quota_alltime = (int) get_user_meta($user_id, 'bs_quota_alltime', true);
    $quota_reset_date = get_user_meta($user_id, 'bs_quota_reset_date', true);

    // For free plan, use all-time quota
    if ($plan === 'free') {
        $used = $quota_alltime;
        $remaining = max(0, $quota_limit - $used);
        $is_monthly = false;
    } else {
        $used = $quota_used_monthly;
        $remaining = max(0, $quota_limit - $used);
        $is_monthly = true;
    }

    return [
        'plan'              => $plan,
        'plan_name'         => bs_get_plan_name($plan),
        'quota_limit'       => $quota_limit,
        'quota_used'        => $used,
        'quota_remaining'   => $remaining,
        'quota_percentage'  => $quota_limit > 0 ? round(($used / $quota_limit) * 100) : 0,
        'is_monthly'        => $is_monthly,
        'reset_date'        => $quota_reset_date,
        'next_renewal'      => bs_get_subscription_renewal_date($user_id),
    ];
}

/**
 * Check if user can generate another story
 *
 * @param int $user_id User ID
 * @return bool True if user can generate, false otherwise
 */
function bs_can_generate($user_id) {
    $quota = bs_get_user_quota($user_id);
    return $quota['quota_remaining'] > 0;
}

/**
 * Get quota status message for user
 *
 * @param int $user_id User ID
 * @return string Status message
 */
function bs_get_quota_message($user_id) {
    $quota = bs_get_user_quota($user_id);

    if ($quota['quota_remaining'] <= 0) {
        if ($quota['plan'] === 'free') {
            return sprintf(
                __('You have used all %d free stories. Upgrade to continue generating stories.', 'tailpress'),
                $quota['quota_limit']
            );
        } else {
            return sprintf(
                __('You have used all %d stories for this month. Your quota resets on %s.', 'tailpress'),
                $quota['quota_limit'],
                $quota['next_renewal'] ? date_i18n(get_option('date_format'), strtotime($quota['next_renewal'])) : __('your next billing date', 'tailpress')
            );
        }
    }

    if ($quota['quota_remaining'] <= 3 && $quota['quota_remaining'] > 0) {
        return sprintf(
            _n(
                'You have %d story remaining.',
                'You have %d stories remaining.',
                $quota['quota_remaining'],
                'tailpress'
            ),
            $quota['quota_remaining']
        );
    }

    return '';
}

/**
 * Consume one quota unit for story generation
 *
 * @param int $user_id User ID
 * @return bool True on success, false if quota exceeded
 */
function bs_consume_quota($user_id) {
    if (!bs_can_generate($user_id)) {
        return false;
    }

    $plan = bs_get_user_plan($user_id);

    // Increment all-time counter for all plans
    $quota_alltime = (int) get_user_meta($user_id, 'bs_quota_alltime', true);
    update_user_meta($user_id, 'bs_quota_alltime', $quota_alltime + 1);

    // For paid plans, also increment monthly counter
    if ($plan !== 'free') {
        $quota_used_monthly = (int) get_user_meta($user_id, 'bs_quota_used_monthly', true);
        update_user_meta($user_id, 'bs_quota_used_monthly', $quota_used_monthly + 1);
    }

    $quota = bs_get_user_quota($user_id);
    bs_log_quota_event($user_id, 'quota_consumed', [
        'plan'      => $plan,
        'used'      => $quota['quota_used'],
        'remaining' => $quota['quota_remaining'],
    ]);

    return true;
}

/**
 * Reset monthly quota (called on subscription renewal)
 *
 * @param int $user_id User ID
 */
function bs_reset_monthly_quota($user_id) {
    update_user_meta($user_id, 'bs_quota_used_monthly', 0);
    update_user_meta($user_id, 'bs_quota_reset_date', current_time('mysql'));

    $plan = bs_get_user_plan($user_id);
    bs_log_quota_event($user_id, 'quota_reset', ['plan' => $plan]);
}

/**
 * Update user quota when plan changes
 *
 * @param int $user_id User ID
 */
function bs_update_quota_on_plan_change($user_id) {
    $plan = bs_get_user_plan($user_id);
    $new_quota = bs_plan_quota($plan);

    update_user_meta($user_id, 'bs_quota_monthly', $new_quota);

    // If upgrading from free to paid, reset monthly counter
    $old_plan = get_user_meta($user_id, 'bs_last_plan', true);
    if ($old_plan === 'free' && $plan !== 'free') {
        update_user_meta($user_id, 'bs_quota_used_monthly', 0);
        update_user_meta($user_id, 'bs_quota_reset_date', current_time('mysql'));
    }

    update_user_meta($user_id, 'bs_last_plan', $plan);

    bs_log_quota_event($user_id, 'plan_changed', [
        'old_plan' => $old_plan,
        'new_plan' => $plan,
        'new_quota' => $new_quota,
    ]);
}

/**
 * Get quota statistics for admin/debugging
 *
 * @param int $user_id User ID
 * @return array Statistics
 */
function bs_get_quota_stats($user_id) {
    $quota = bs_get_user_quota($user_id);

    // Count total stories generated by user
    $story_count = wp_count_posts('story');
    $user_stories = get_posts([
        'post_type'      => 'story',
        'post_status'    => 'any',
        'posts_per_page' => -1,
        'fields'         => 'ids',
        'meta_query'     => [
            [
                'key'     => 'connected_user',
                'value'   => $user_id,
                'compare' => '=',
            ],
        ],
    ]);

    return [
        'quota'        => $quota,
        'total_stories' => count($user_stories),
        'story_ids'    => $user_stories,
    ];
}

/**
 * AJAX handler to get current user's quota
 */
function bs_ajax_get_quota() {
    check_ajax_referer('bs_nonce', 'nonce');

    if (!is_user_logged_in()) {
        wp_send_json_error(['message' => __('You must be logged in.', 'tailpress')]);
    }

    $user_id = get_current_user_id();
    $quota = bs_get_user_quota($user_id);
    $message = bs_get_quota_message($user_id);

    wp_send_json_success([
        'quota'   => $quota,
        'message' => $message,
        'can_generate' => bs_can_generate($user_id),
    ]);
}
add_action('wp_ajax_bs_get_quota', 'bs_ajax_get_quota');
