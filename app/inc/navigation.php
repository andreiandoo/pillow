<?php
// set the back link and title through span#thispagename
if(is_page()) {
  $page = get_queried_object();
  $page_title = $page->post_title;
} else {
  $page_title = '';
}

$is_logged_in = is_user_logged_in();
$is_author = $is_logged_in && ( (int) get_post_field('post_author', $post_id) === (int) $user_id );

$show_logo = false;
$show_bread = false;
$show_user = false;
$show_link = false;
$special_url = '';
$special_title = '';
$special_icon = '';

// Blank pages
if (
    is_page('app') ||
    is_page('checkout') ||
    is_page('login') ||
    is_page('register')
) {
    $show_logo = false;
    $show_bread = false;
    $show_user = false;
}

// Just logo
// if (
//     is_page('frequent-questions') ||
//     is_page('pricing') ||
//     is_page('contact') ||
//     is_page('login') ||
//     is_page('register') ||
//     is_page('start')
// ) {
//   $show_logo = true;
// }

// Pages to show logo and breadcrumb
if (
    is_singular('archetype') ||
    is_singular('zodiac')
) {
  $show_logo = true;
  $show_bread = true;
}

// Pages to show breadcrumb/inner navigation
// if (
//     is_singular('post')
// ) {
//   $show_bread = true;
// }

// Special case for account pages
if (
    is_page('account/archetype') ||
    is_page('account/report') ||
    is_page('account/my-plan') ||
    is_page('account') ||
    is_page('account/questions') || 
    is_page('account/history') ||
    is_page('account/my-dreams') || 
    is_page('account/my-dreams/by-person') ||
    is_page('account/settings') || 
    is_page('account/analytics') ||
    is_page('account/info') ||
    is_page('dreams/by-person') ||
    is_page('dream-interpretation') ||
    is_page('lucid-dreaming') ||
    is_page('nightmares') ||
    is_page('dreams') || 
    is_page('dreams/zodiac-interpretation') ||
    is_page('dictionary') ||
    is_page('insights')
) {
    $show_user = true;
}

// Knwowledge base link
if (
    is_page('dreams/psychology/freud-dream-theory') ||
    is_page('dreams/psychology/jung-archetypes') ||
    is_page('archetypes') ||
    is_page('dreams/psychology/modern-neuroscience') ||
    is_page('dreams/spiritual/biblical-meanings') ||
    is_page('dreams/spiritual/islamic-interpretation') ||
    is_page('dreams/spiritual/mythology-traditions') ||
    is_page('dreams/spiritual/new-age-energy') ||
    is_page('dreams/psychology') ||
    is_page('dreams/spiritual')
) {
    $show_link = true;
    $special_url = 'knowledge-base';
    $special_title = 'Knowledge Base';
    $special_icon = '<svg xmlns="http://www.w3.org/2000/svg" version="1.1" xmlns:xlink="http://www.w3.org/1999/xlink" viewBox="0 0 64 64" style="enable-background:new 0 0 512 512" xml:space="preserve" class="w-6 h-6"><g><path d="M22.5 4.968c-4.241-1.262-4.644-2.67-6.106-2.725-1.683-.055-2.926 4.992-1.098 10.313a20.587 20.587 0 0 1 2.377-.293 24.534 24.534 0 0 1 1.61-.054c1.664 0 3.273.164 4.79.512a31.2 31.2 0 0 0-1.627-1.08c-.896-.566-1.829-1.151-2.816-2.029a.923.923 0 0 1-.073-1.298.922.922 0 0 1 1.298-.055c.86.768 1.682 1.28 2.578 1.847.842.53 1.72 1.079 2.688 1.902.366.31.695.621 1.006.969a35.69 35.69 0 0 1 1.81-5.431C26.962 5.9 24.512 5.57 22.501 4.968zm17.536.438a27.867 27.867 0 0 0-4.315 8.778c-1.335.603-2.578 1.407-3.73 2.358a16.544 16.544 0 0 0-3.328-2.176A34.854 34.854 0 0 1 34.587 1.33c1.17-1.59 3.511-1.774 4.974-.439.018.018.037.037.037.055 1.28 1.152 1.444 3.09.438 4.461zm6.18 8.686c-6.308-.402-11.044 1.719-14.225 4.937-3.163-3.218-7.9-5.34-14.208-4.937-8.612.53-17.462 7.15-16.786 19.766.951 17.81 11.995 32.439 26.166 29.842.732-.128 1.427-.31 2.067-.548.896-.311 1.828-.476 2.76-.476s1.866.165 2.762.476c.658.237 1.353.42 2.084.548 14.172 2.597 25.216-12.032 26.167-29.842.676-12.616-8.174-19.236-16.786-19.766zm2.177 13.092c-1.006-2.523-.146-5.23 1.901-6.052s4.535.548 5.54 3.072c1.025 2.523.165 5.248-1.882 6.07-2.067.823-4.553-.566-5.56-3.09zm7.277 10.734c-1.17.11-2.249-1.024-2.395-2.524s.695-2.797 1.883-2.907c1.189-.128 2.268 1.006 2.414 2.505.128 1.5-.713 2.816-1.902 2.926z" fill="currentColor" opacity="1" data-original="#000000" class=""></path></g></svg>';
}

// Insights articles
if (
    is_singular('post')
) {
    $show_link = true;
    $show_bread = true;
    $special_url = 'insights';
    $special_title = 'Insights';
    $special_icon = '<svg xmlns="http://www.w3.org/2000/svg" version="1.1" xmlns:xlink="http://www.w3.org/1999/xlink" viewBox="0 0 24 24" style="enable-background:new 0 0 512 512" xml:space="preserve" class="w-6 h-6"><g><path d="M18 23H6a1 1 0 0 1 0-2h12a1 1 0 0 1 0 2zm5-17v8a5 5 0 0 1-5 5H6a5 5 0 0 1-5-5V6a5 5 0 0 1 5-5h12a5 5 0 0 1 5 5zM5 8a1 1 0 0 0 1 1h6a1 1 0 0 0 0-2H6a1 1 0 0 0-1 1zm14 4a1 1 0 0 0-1-1H6a1 1 0 0 0 0 2h12a1 1 0 0 0 1-1z" fill="currentColor" opacity="1" data-original="#000000" class=""></path></g></svg>';
}

// Lucid Dreaming link
if (
    is_page('lucid-dreaming/what-is-lucid-dreaming') ||
    is_page('lucid-dreaming/lucid-vs-normal') ||
    is_page('lucid-dreaming/benefits-risks') ||
    is_page('lucid-dreaming/techniques')
) {
    $show_link = true;
    $special_url = 'lucid-dreaming';
    $special_title = 'Dream Control';
    $special_icon = '<svg xmlns="http://www.w3.org/2000/svg" version="1.1" xmlns:xlink="http://www.w3.org/1999/xlink" viewBox="0 0 24 24" style="enable-background:new 0 0 512 512" xml:space="preserve" class="w-7 h-7"><g><path d="M14 9.24h-4c-.73 0-1.42.29-1.94.81s-.81 1.21-.81 1.94v5c0 1.25.51 2.47 1.39 3.36.89.88 2.11 1.39 3.36 1.39s2.46-.49 3.36-1.39 1.39-2.09 1.39-3.36v-5c0-.73-.29-1.42-.81-1.94s-1.21-.81-1.94-.81zm-2.71 7.04c.39-.39 1.03-.39 1.42 0s.39 1.03 0 1.42-1.03.39-1.42 0-.39-1.03 0-1.42zm1.42-1.86c-.39.39-1.03.39-1.42 0s-.39-1.03 0-1.42 1.03-.39 1.42 0 .39 1.03 0 1.42zM9.42 7.46c1.4-.95 3.76-.95 5.16 0a.751.751 0 0 0 .84-1.24c-1.92-1.3-4.92-1.3-6.84 0-.34.23-.43.7-.2 1.04s.7.43 1.04.2z" fill="currentColor" opacity="1" data-original="#000000" class=""></path><path d="M17.42 3.78c-2.99-2.03-7.85-2.03-10.84 0a.751.751 0 0 0 .84 1.24c2.53-1.71 6.63-1.71 9.16 0 .34.23.81.14 1.04-.2s.14-.81-.2-1.04z" fill="currentColor" opacity="1" data-original="#000000" class=""></path></g></svg>';
}

// Nightmares pages
if (
    is_page('nightmares/common') ||
    is_page('nightmares/coping-strategies') ||
    is_page('nightmares/night-terror-paralysis') ||
    is_page('nightmares/trauma-ptsd') ||
    is_page('nightmares/when-to-seek-help')
) {
    $show_link = true;
    $special_url = 'nightmares';
    $special_title = 'Nightmares';
    $special_icon = '<svg xmlns="http://www.w3.org/2000/svg" version="1.1" xmlns:xlink="http://www.w3.org/1999/xlink" viewBox="0 0 512 512" style="enable-background:new 0 0 512 512" xml:space="preserve" class="w-6 h-6"><g><circle cx="196" cy="180" r="15" fill="currentColor" opacity="1" data-original="#000000" class=""></circle><circle cx="316" cy="180" r="15" fill="currentColor" opacity="1" data-original="#000000" class=""></circle><path d="M413.956 131.191C399.761 55.174 333.332 0 256 0S112.24 55.174 98.046 131.191L30.01 495.556l17.562.478c12.59.342 18.678 3.112 26.386 6.619 9.629 4.381 20.544 9.347 41.38 9.347s31.75-4.965 41.38-9.347c8.171-3.717 14.625-6.653 28.958-6.653 14.332 0 20.785 2.936 28.955 6.653 9.629 4.381 20.543 9.347 41.379 9.347 20.835 0 31.749-4.966 41.378-9.347 8.17-3.717 14.623-6.653 28.954-6.653 14.33 0 20.782 2.936 28.952 6.653 9.628 4.381 20.542 9.347 41.376 9.347s31.748-4.966 41.377-9.347c7.707-3.506 13.795-6.276 26.382-6.619l17.562-.478zM271 180c0-24.813 20.186-45 45-45 24.813 0 45 20.187 45 45s-20.187 45-45 45-45-20.187-45-45zm-30 0c0 24.813-20.187 45-45 45s-45-20.187-45-45 20.187-45 45-45 45 20.187 45 45z" fill="currentColor" opacity="1" data-original="#000000" class=""></path></g></svg>';
}

// Dreams Atlas pages
if (
    is_page('about-us') ||
    is_page('frequent-questions') ||
    is_page('contact') ||
    is_page('pricing') ||
    is_page('login') ||
    is_page('register') ||
    is_page('start') ||
    is_page('upgrade')
) {
    $show_link = true;
    $special_url = '';
    $special_title = 'Dreams Atlas';
    $special_icon = '<svg xmlns="http://www.w3.org/2000/svg" version="1.1" xmlns:xlink="http://www.w3.org/1999/xlink" viewBox="0 0 64 64" style="enable-background:new 0 0 512 512" xml:space="preserve" class="w-6 h-6"><g><path d="M32 38.016c-.845 0-1.69.026-2.534.077V31.59h5.068v6.503A41.22 41.22 0 0 0 32 38.016zm14.438-11.29c.282 0 .512-.179.666-.46.205-.41.051-.922-.333-1.127l-14.745-7.808-14.797 7.808a.81.81 0 0 0-.384.487.803.803 0 0 0 .05.64c.18.358.564.665 1.127.332l13.39-7.09c.178-.078.383-.129.588-.129.205 0 .41.051.614.128l13.364 7.091a.9.9 0 0 0 .46.128zM8.883 46.925c.487.665 1.05 1.28 1.639 1.894h43.033c.563-.614 1.1-1.254 1.562-1.92-6.093-4.07-14.285-6.323-23.117-6.323-8.73 0-17.152 2.304-23.117 6.349zm52.275-17.741c0 5.734-1.664 11.11-4.556 15.616h-.026c-3.328-2.227-7.22-3.942-11.494-5.094V28.979c.41.18.819.282 1.28.282 1.28 0 2.432-.691 2.995-1.818a3.314 3.314 0 0 0 .256-2.56 3.395 3.395 0 0 0-1.639-2.022L33.23 15.053c-.717-.384-1.741-.384-2.432 0L16.05 22.86a3.347 3.347 0 0 0-1.664 2.022 3.425 3.425 0 0 0 .23 2.56c.794 1.51 2.817 2.176 4.301 1.536v10.727c-4.3 1.151-8.192 2.867-11.52 5.094-2.892-4.506-4.556-9.856-4.556-15.616C2.842 13.082 15.872 0 31.974 0c16.128 0 29.184 13.082 29.184 29.184zM9.83 24.217a1.3 1.3 0 0 0 1.28-1.28c0-.716-.588-1.28-1.28-1.28-.716 0-1.28.564-1.28 1.28 0 .692.564 1.28 1.28 1.28zm3.2 11.034c0-.717-.563-1.28-1.28-1.28-.716 0-1.28.563-1.28 1.28 0 .691.564 1.28 1.28 1.28.717 0 1.28-.589 1.28-1.28zm7.168-22.733c0-.716-.563-1.28-1.28-1.28-.69 0-1.28.564-1.28 1.28a1.3 1.3 0 0 0 1.28 1.28c.717 0 1.28-.588 1.28-1.28zm13.517-5.145c0-.717-.563-1.28-1.28-1.28-.691 0-1.28.563-1.28 1.28a1.3 1.3 0 0 0 1.28 1.28c.717 0 1.28-.59 1.28-1.28zm19.482 28.953c0-.69-.563-1.28-1.28-1.28a1.3 1.3 0 0 0-1.28 1.28c0 .717.589 1.28 1.28 1.28.717 0 1.28-.563 1.28-1.28zm.896-19.532c-2.535-4.48-6.272-8.039-10.88-10.317a1.256 1.256 0 0 0-1.716.563 1.28 1.28 0 0 0 .59 1.715 22.781 22.781 0 0 1 9.753 9.293c.256.41.691.64 1.126.64.205 0 .436-.051.64-.154.615-.358.82-1.126.487-1.74zm3.072 9.702c0-.691-.563-1.28-1.28-1.28a1.3 1.3 0 0 0-1.28 1.28c0 .717.589 1.28 1.28 1.28.717 0 1.28-.563 1.28-1.28zM32 22.093l10.522 5.58v11.418c-1.767-.384-3.585-.64-5.428-.82v-7.167c0-1.127-.921-2.074-2.048-2.074H28.98a2.081 2.081 0 0 0-2.073 2.074v7.168c-1.844.18-3.661.435-5.428.82V27.673zm25.216 39.603-4.352-10.317H11.136L6.784 61.696C6.297 62.822 7.424 64 9.01 64H54.99c1.587 0 2.713-1.178 2.227-2.304z" fill="currentColor" opacity="1" data-original="#000000" class=""></path></g></svg>';
}

// Dreams Atlas pages
if($is_author) {
    if (
        is_singular('dream')
    ) {
        $show_link = true;
        $special_url = 'account/my-dreams';
        $special_title = 'My Dreams';
        $special_icon = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" class="size-4"><path fill-rule="evenodd" d="M7.72 12.53a.75.75 0 0 1 0-1.06l7.5-7.5a.75.75 0 1 1 1.06 1.06L9.31 12l6.97 6.97a.75.75 0 1 1-1.06 1.06l-7.5-7.5Z" clip-rule="evenodd" /></svg>';
    }
} elseif (
    is_page('dreams') ||
    is_singular('dream')
) {
    $show_link = true;
    $special_url = 'dreams';
    $special_title = 'Dreams Pool';
    $special_icon = '<svg xmlns="http://www.w3.org/2000/svg" version="1.1" xmlns:xlink="http://www.w3.org/1999/xlink" viewBox="0 0 64 64" style="enable-background:new 0 0 512 512" xml:space="preserve" class="w-6 h-6"><g><path d="M50.145 51.116a1.146 1.146 0 0 1-.293-.493l-.384-1.244c-.256-.86-1.042-1.426-1.938-1.426s-1.683.567-1.957 1.426l-.384 1.244a1.35 1.35 0 0 1-.914.914l-1.225.384a2.019 2.019 0 0 0-1.445 1.957c0 .896.567 1.682 1.426 1.938l.768.238c-3.035 1.718-6.4 2.852-9.91 3.236C21.71 61.283 9.185 52.598 6.862 40.401c-2.249-9.362 2.652-19.584 11.904-22.766 5.87-2.084 13.075-1.48 17.317 3.62 2.048 2.58 2.87 6.017 2.066 9.217-.713 3.035-3.876 5.906-7.058 5.12-.512-.11-.622-.841-.165-1.097 2.725-1.628 3.493-4.736 2.579-7.589-1.646-4.663-7.845-4.992-12.124-2.926-7.753 3.676-8.265 13.623-3.822 20.005 7.424 11.465 24.942 8.832 32.714-1.207 2.925-3.529 4.882-7.972 5.668-12.873.092-.786 1.317-.768 1.408 0 1.28 7.845-1.774 15.616-7.204 21.211zm1.39-28.27C49.211 10.65 36.685 1.965 24.507 3.959c-4.242.457-8.247 2.011-11.74 4.37l.385.128c.877.256 1.462 1.06 1.462 1.975s-.585 1.7-1.462 1.975l-1.427.438c-.603.202-1.079.659-1.261 1.262l-.44 1.445a2.063 2.063 0 0 1-1.992 1.463c-.896 0-1.7-.586-1.975-1.463l-.183-.622C1.962 20.177-.031 26.723 1.047 33.343c.092.768 1.317.768 1.409 0 .786-4.9 2.742-9.344 5.668-12.873 7.771-10.04 25.29-12.672 32.713-1.226 4.444 6.382 3.932 16.33-3.822 20.005-4.278 2.085-10.477 1.737-12.123-2.907-.914-2.853-.146-5.962 2.578-7.589.457-.256.348-1.006-.164-1.115-3.182-.768-6.345 2.102-7.059 5.138-.804 3.2.019 6.62 2.067 9.216 4.242 5.102 11.447 5.705 17.316 3.62 9.253-3.2 14.153-13.403 11.904-22.765zm-46.6 27.291L4.453 51.7a4.089 4.089 0 0 1-2.702 2.702l-1.563.482a.266.266 0 0 0 0 .509l1.563.482a4.089 4.089 0 0 1 2.702 2.702l.482 1.563c.077.25.43.25.508 0l.482-1.563a4.089 4.089 0 0 1 2.702-2.702l1.563-.482a.266.266 0 0 0 0-.509l-1.563-.482A4.089 4.089 0 0 1 5.925 51.7l-.482-1.563a.266.266 0 0 0-.508 0zm42.389-.212-.38 1.234a3.227 3.227 0 0 1-2.134 2.133l-1.233.38a.21.21 0 0 0 0 .401l1.233.381a3.227 3.227 0 0 1 2.133 2.133l.38 1.234a.21.21 0 0 0 .402 0l.38-1.234a3.227 3.227 0 0 1 2.133-2.133l1.234-.38a.21.21 0 0 0 0-.402l-1.234-.38a3.227 3.227 0 0 1-2.133-2.133l-.38-1.234a.21.21 0 0 0-.401 0zm11.749-33.711-.437 1.415a3.701 3.701 0 0 1-2.446 2.446l-1.415.436a.24.24 0 0 0 0 .46l1.415.437a3.701 3.701 0 0 1 2.446 2.446l.437 1.415a.24.24 0 0 0 .46 0l.436-1.415a3.701 3.701 0 0 1 2.446-2.446l1.415-.437a.24.24 0 0 0 0-.46l-1.415-.436a3.701 3.701 0 0 1-2.446-2.446l-.436-1.415a.24.24 0 0 0-.46 0zM7.809 5.85l-.441 1.43a3.743 3.743 0 0 1-2.474 2.474l-1.43.441a.243.243 0 0 0 0 .465l1.43.442a3.743 3.743 0 0 1 2.474 2.473l.441 1.43c.07.23.395.23.465 0l.442-1.43a3.743 3.743 0 0 1 2.473-2.473l1.43-.442a.243.243 0 0 0 0-.465l-1.43-.441A3.743 3.743 0 0 1 8.716 7.28l-.442-1.43a.243.243 0 0 0-.465 0z" fill="currentColor" opacity="1" data-original="#000000" class=""></path></g></svg>';
}

if($is_logged_in) {
    if (
        is_page_template('page-account-question.php') ||
        is_page('account/question')
    ) {
        $show_link = true;
        $special_url = 'account/questions';
        $special_title = 'My Questions';
        $special_icon = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" class="size-4"><path fill-rule="evenodd" d="M7.72 12.53a.75.75 0 0 1 0-1.06l7.5-7.5a.75.75 0 1 1 1.06 1.06L9.31 12l6.97 6.97a.75.75 0 1 1-1.06 1.06l-7.5-7.5Z" clip-rule="evenodd" /></svg>';
    }
}

include get_stylesheet_directory() . '/app/inc/titles.php';

$left_nav_app = '';

if ($show_user == true && $user_id): 
    $left_nav_app = '<div class="flex items-center justify-start w-[60px]">';
    $left_nav_app .= '<a href="' . esc_url( home_url('/account')) . '/?app=1" class="rounded-full ring-4 ring-glass-10" aria-label="Your account">';
    $left_nav_app .= $avatar ?: '<div class="w-12 h-12 rounded-full bg-glass-20 "></div>';
    $left_nav_app .= '</a>';
    // $left_nav_app .= '<a href="' . esc_url( home_url('/account')) . '/?app=1" class="flex flex-col" aria-label="Your account">';
    // $left_nav_app .= '<span class="uppercase text-xxs text-slate-400">Welcome</span>';
    // $left_nav_app .= '<span class="text-base font-semibold leading-5 text-brand-gold">' . esc_html($user_fname) . '</span>';
    // $left_nav_app .= '</a>';
    $left_nav_app .= '</div>';
else :
    if ($show_logo == true): 
        $left_nav_app = '<div class="flex items-center gap-x-4">';
        $left_nav_app .= '<a href="' . esc_url( home_url('/app')) . '/?app=1" class="flex items-center" aria-label="' . get_bloginfo('name') . '">';
        $left_nav_app .= '<img src="' . get_stylesheet_directory_uri() . '/resources/images/dreams_atlas.webp" alt="' . get_bloginfo('name') . '" class="w-auto h-8">';
        $left_nav_app .= '</a>';
        if ($show_bread == true):
            $left_nav_app .= '<div class="flex items-center text-base font-semibold text-brand-gold gap-x-2">';
            $left_nav_app .= '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" class="size-4">';
            $left_nav_app .= '<path fill-rule="evenodd" d="M16.28 11.47a.75.75 0 0 1 0 1.06l-7.5 7.5a.75.75 0 0 1-1.06-1.06L14.69 12 7.72 5.03a.75.75 0 0 1 1.06-1.06l7.5 7.5Z" clip-rule="evenodd" />';
            $left_nav_app .= '</svg>';
            if (is_page()) $left_nav_app .= esc_html( get_the_title() );
            $left_nav_app .= '</div>';
        endif;
        $left_nav_app .= '</div>';
    elseif ($show_bread == true) :
        $left_nav_app = '<div class="text-lg font-semibold text-brand-gold">';
        $left_nav_app .= '<a href="javascript:history.back()" aria-label="Go back" class="flex items-center gap-x-2">';
        $left_nav_app .= '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" class="size-4">';
        $left_nav_app .= '<path fill-rule="evenodd" d="M7.72 12.53a.75.75 0 0 1 0-1.06l7.5-7.5a.75.75 0 1 1 1.06 1.06L9.31 12l6.97 6.97a.75.75 0 1 1-1.06 1.06l-7.5-7.5Z" clip-rule="evenodd" />';
        $left_nav_app .= '</svg>';
        $left_nav_app .= '<span id="prev-page-title"></span>';
        $left_nav_app .= '</a>';
        $left_nav_app .= '</div>';
    elseif ($show_link == true) :
        $left_nav_app = '<div class="flex items-center justify-start gap-x-2">';
        $left_nav_app .= '<a href="' . esc_url( home_url('/'))  . $special_url . '/?app=1" class="text-brand-gold" aria-label="Your account">';
        $left_nav_app .= $special_icon ?: '<div class="w-12 h-12 rounded-full bg-glass-20 "></div>';
        $left_nav_app .= '</a>';
        $left_nav_app .= '<a href="' . esc_url( home_url('/')) . $special_url . '/?app=1" class="">';
        $left_nav_app .= '<span class="text-lg font-semibold leading-5 text-brand-light">' . $special_title . '</span>';
        $left_nav_app .= '</a>';
        $left_nav_app .= '</div>';
    else :
        $left_nav_app = '<div>&nbsp;</div>';
    endif;
endif;
?>
