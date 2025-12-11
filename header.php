<?php
if (function_exists('da_is_app_mode') && da_is_app_mode()) {
  // Folosește antetul special pentru app și oprește execuția restului de header.php
  locate_template('header-app.php', true);
  return;
}
?>

<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width">
	<link rel="profile" href="http://gmpg.org/xfn/11">
	<link rel="pingback" href="<?php bloginfo( 'pingback_url' ); ?>">
	<?php wp_head(); ?>
</head>

<body <?php body_class( 'bg-night-950 text-gray-900 antialiased' ); ?>>

<?php do_action( 'tailpress_site_before' ); ?>

<div id="page" class="flex flex-col min-h-screen overflow-x-hidden">

	<?php do_action( 'tailpress_header' ); ?>

	<?php get_template_part('template-parts/site-header'); ?>

	<div id="content" class="flex-grow site-content bg-transparent overflow-x-hidden z-[15] -mt-[100px]">

		<?php do_action( 'tailpress_content_start' ); ?>

		<main>
