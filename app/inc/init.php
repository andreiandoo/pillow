<?php
if (!function_exists('da_is_app_mode')) { function da_is_app_mode(){ return false; } }
if (!function_exists('da_app_platform')) { function da_app_platform(){ return 'web'; } }

$platform = da_app_platform();

$is_app = function_exists('da_is_app_mode') && da_is_app_mode();

if($is_app) {
    include('user-details.php');
    include('navigation.php');
}


?>