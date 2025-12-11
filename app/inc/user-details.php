<?php
$user_id  = get_current_user_id();
$user     = wp_get_current_user();
$avatar_id = get_user_meta($user_id, 'profile_avatar_id', true);
$avatar   = get_avatar($user_id, 40, '', '', ['class'=>'rounded-full']);
$user_fname = get_user_meta($user_id, 'first_name', true);
$user_lname = get_user_meta($user_id, 'last_name', true);
$user_email = $user->user_email;
$user_name  = $user->user_login;
$language = get_user_meta($user_id, 'language', true);
$stats     = dreamsapp_get_user_stats($user_id);
$isAdmin   = current_user_can('manage_options');
$dreams_count = (int) get_user_meta($user_id, 'dreams_count', true);

$is_author = $is_logged_in && ( (int) get_post_field('post_author', $post_id) === (int) $user_id );


// MUST data
$current_plan = get_user_meta($user_id, 'current_plan', true);
$email_verified = get_user_meta($user_id, 'da_email_verified', true);

// usability data
$last_login = get_user_meta($user_id, '_last_login', true);
$last_update = get_user_meta($user_id, 'last_update', true);

//layout preferences
$layout_dream = get_user_meta($user_id, 'screen_layout_dream', true);
$layout_page = get_user_meta($user_id, 'screen_layout_page', true);

// privacy settings
$interpretation_privacy = get_user_meta($user_id, 'interpretation_privacy', true);
$learn_from_dream = get_user_meta($user_id, 'learn_from_dream', true);
$store_notable_names = get_user_meta($user_id, 'store_notable_names', true);

// dream settings
$method = get_user_meta($user_id, 'method', true);
$assistant_type = get_user_meta($user_id, 'assistant_type', true);

// user different data
$children_count = (int) get_user_meta($user_id, 'children_count', true);
$age = (int) get_user_meta($user_id, 'age', true);
$relationship = get_user_meta($user_id, 'relationship', true);
$gender = get_user_meta($user_id, 'gender', true);
$sexual_orientation = get_user_meta($user_id, 'sexual_orientation', true);

// zodiac data
$zodiac_sign = get_user_meta($user_id, 'zodiac_sign', true);
$ascendent_sign = get_user_meta($user_id, 'ascendent_sign', true);
$moon_sign = get_user_meta($user_id, 'moon_sign', true);
$neptune_sign = get_user_meta($user_id, 'neptune_sign', true);
$birthdate = get_user_meta($user_id, 'birthdate', true);
$birthdate = DateTime::createFromFormat('Y-m-d', $birthdate);
$birthdate = $birthdate ? $birthdate->format('d/m/Y') : '';
$birthtime = get_user_meta($user_id, 'birth_time', true);
$birthplace = get_user_meta($user_id, 'birth_place', true);
$birth_lat = get_user_meta($user_id, 'birth_lat', true);
$birth_lng = get_user_meta($user_id, 'birth_lng', true);

// archetype data
$dominant_archetype = get_user_meta($user_id, 'dominant_archetype', true);

// edits
$dreams_per_page = (int) get_user_meta($user_id, 'edit_dream_per_page', true);
$posts_per_page = (int) get_user_meta($user_id, 'edit_post_per_page', true);

?>