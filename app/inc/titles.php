<?php
$titles = '';
$app_page_prefix = '';
$app_page_title = '';
$app_page_subtitle = '';
if (is_page('account')) : $app_page_title = __('Dashboard', 'dreams'); endif;
if (is_page('account/my-dreams')) : $app_page_title = __('Dreams Journal', 'dreams'); endif;
if (is_page('dreams/by-person')) : $app_page_title = __('Dreams about', 'dreams'); $app_page_subtitle = get_the_title(); endif;
if (is_page('account/questions')) : $app_page_title = __('Questions for you', 'dreams'); endif;
if (is_page('account/history')) : $app_page_title = __('Usage history', 'dreams'); endif;
if (is_page('account/my-plan')) : $app_page_title = __('My Plan', 'dreams'); endif;
if (is_page('account/info')) : $app_page_title = __('Collected infos', 'dreams'); endif;
if (is_page('account/settings')) : $app_page_title = __('Account settings', 'dreams'); endif;
if (is_page('account/analytics')) : $app_page_title = __('App analytics', 'dreams'); endif;
if (is_page('account/report')) : $app_page_title = __('Archetype report', 'dreams'); endif;
if (is_single('keyword')) : $app_page_prefix = __('Dreams about', 'dreams'); $app_page_title = get_the_title(); endif;

if ($app_page_title) {
  $titles = $app_page_prefix ? '<span class="text-xxs text-brand-light">' . $app_page_prefix . ' ' . $app_page_title . '</span>' : $app_page_title;
  if ($app_page_subtitle) {
    $titles .= '<span class="text-sm text-brand-gold">' . $app_page_subtitle . '</span>';
  }
  $titles = '<div class="flex flex-col items-center justify-center text-base font-semibold tracking-tight text-ink-100">' . esc_html($titles ?: 'Dreams Atlas') . '</div>';
} else {
  $titles = get_the_title();
}

?>