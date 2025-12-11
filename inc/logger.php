<?php
/**
 * Simple rotating logger for Bedtime Stories
 *
 * @package Bedtime_Stories
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Log a message to the bedtime stories log file
 *
 * @param string $message The message to log
 * @param string $level Log level: 'info', 'warning', 'error', 'debug'
 * @return bool True on success, false on failure
 */
function bs_log($message, $level = 'info') {
    $upload_dir = wp_upload_dir();
    $log_dir = $upload_dir['basedir'] . '/bedtime-stories-logs';

    // Create log directory if it doesn't exist
    if (!file_exists($log_dir)) {
        wp_mkdir_p($log_dir);
        // Add .htaccess to protect logs
        file_put_contents($log_dir . '/.htaccess', "Deny from all\n");
    }

    $log_file = $log_dir . '/bedtime-stories-' . date('Y-m-d') . '.log';

    // Rotate logs older than 30 days
    bs_rotate_logs($log_dir, 30);

    $timestamp = date('Y-m-d H:i:s');
    $log_entry = sprintf(
        "[%s] [%s] %s\n",
        $timestamp,
        strtoupper($level),
        $message
    );

    return error_log($log_entry, 3, $log_file);
}

/**
 * Rotate log files older than specified days
 *
 * @param string $log_dir Log directory path
 * @param int $max_days Maximum age of log files in days
 */
function bs_rotate_logs($log_dir, $max_days = 30) {
    if (!is_dir($log_dir)) {
        return;
    }

    $files = glob($log_dir . '/bedtime-stories-*.log');
    $cutoff_time = time() - ($max_days * 24 * 60 * 60);

    foreach ($files as $file) {
        if (filemtime($file) < $cutoff_time) {
            @unlink($file);
        }
    }
}

/**
 * Log OpenAI API errors
 *
 * @param string $message Error message
 * @param array $context Additional context
 */
function bs_log_openai_error($message, $context = []) {
    $log_message = $message;
    if (!empty($context)) {
        $log_message .= ' | Context: ' . wp_json_encode($context);
    }
    bs_log($log_message, 'error');
}

/**
 * Log quota events
 *
 * @param int $user_id User ID
 * @param string $action Action performed (generate, reset, upgrade)
 * @param array $data Additional data
 */
function bs_log_quota_event($user_id, $action, $data = []) {
    $user = get_user_by('ID', $user_id);
    $username = $user ? $user->user_login : 'unknown';

    $message = sprintf(
        'User %s (ID: %d) - %s',
        $username,
        $user_id,
        $action
    );

    if (!empty($data)) {
        $message .= ' | Data: ' . wp_json_encode($data);
    }

    bs_log($message, 'info');
}

/**
 * Log story generation events
 *
 * @param int $user_id User ID
 * @param int $story_id Story post ID
 * @param array $data Story data
 */
function bs_log_story_generation($user_id, $story_id, $data = []) {
    $message = sprintf(
        'Story generated - User: %d, Story ID: %d',
        $user_id,
        $story_id
    );

    if (isset($data['word_count'])) {
        $message .= sprintf(', Words: %d', $data['word_count']);
    }
    if (isset($data['tokens'])) {
        $message .= sprintf(', Tokens: %d', $data['tokens']);
    }
    if (isset($data['cost'])) {
        $message .= sprintf(', Cost: $%.4f', $data['cost']);
    }

    bs_log($message, 'info');
}
