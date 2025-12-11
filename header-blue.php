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

<body <?php body_class( 'antialiased bluebg font-quicksand text-white overflow-x-hidden' ); ?> x-data="horizontalScroll()" x-init="init()">

<?php do_action( 'tailpress_site_before' ); ?>

<div id="page" class="flex flex-col min-h-screen overflow-x-hidden">

    <!-- Clouds Container (Fixed Background) -->
    <div class="fixed inset-0 overflow-hidden pointer-events-none z-0">
        <img src="<?php echo get_template_directory_uri(); ?>/resources/images/home/cloud-1.png" alt="" class="cloud cloud-1 cloud-delay-1 top-[5%] opacity-60 w-48 md:w-64 lg:w-80">
        <img src="<?php echo get_template_directory_uri(); ?>/resources/images/home/cloud-2.png" alt="" class="cloud cloud-2 cloud-delay-2 top-[15%] opacity-50 w-32 md:w-48 lg:w-56">
        <img src="<?php echo get_template_directory_uri(); ?>/resources/images/home/cloud-3.png" alt="" class="cloud cloud-3 cloud-delay-3 top-[25%] opacity-40 w-24 md:w-32 lg:w-40">
        <img src="<?php echo get_template_directory_uri(); ?>/resources/images/home/cloud-4.png" alt="" class="cloud cloud-4 cloud-delay-4 top-[8%] opacity-55 w-40 md:w-56 lg:w-72">
        <img src="<?php echo get_template_directory_uri(); ?>/resources/images/home/cloud-5.png" alt="" class="cloud cloud-5 cloud-delay-5 top-[20%] opacity-45 w-28 md:w-40 lg:w-48">
        <img src="<?php echo get_template_directory_uri(); ?>/resources/images/home/cloud-6.png" alt="" class="cloud cloud-6 cloud-delay-6 top-[30%] opacity-35 w-20 md:w-28 lg:w-36">
        <img src="<?php echo get_template_directory_uri(); ?>/resources/images/home/cloud-7.png" alt="" class="cloud cloud-7 cloud-delay-7 top-[12%] opacity-50 w-36 md:w-48 lg:w-60">
        <img src="<?php echo get_template_directory_uri(); ?>/resources/images/home/cloud-8.png" alt="" class="cloud cloud-8 cloud-delay-8 top-[22%] opacity-30 w-44 md:w-60 lg:w-72">
    </div>
    
    <!-- Sparkles/Stars (Fixed) -->
    <div class="fixed inset-0 pointer-events-none z-0">
        <div class="sparkle absolute top-[10%] left-[20%] w-1 h-1 bg-white rounded-full" style="animation-delay: 0s;"></div>
        <div class="sparkle absolute top-[15%] left-[80%] w-1.5 h-1.5 bg-cyan-light rounded-full" style="animation-delay: 0.5s;"></div>
        <div class="sparkle absolute top-[30%] left-[10%] w-1 h-1 bg-white rounded-full" style="animation-delay: 1s;"></div>
        <div class="sparkle absolute top-[5%] left-[60%] w-1 h-1 bg-white rounded-full" style="animation-delay: 1.5s;"></div>
        <div class="sparkle absolute top-[25%] left-[45%] w-1.5 h-1.5 bg-cyan-light rounded-full" style="animation-delay: 0.3s;"></div>
        <div class="sparkle absolute top-[8%] left-[35%] w-1 h-1 bg-white rounded-full" style="animation-delay: 0.8s;"></div>
        <div class="sparkle absolute top-[18%] left-[90%] w-1 h-1 bg-white rounded-full" style="animation-delay: 1.2s;"></div>
        <div class="sparkle absolute top-[35%] left-[75%] w-1 h-1 bg-cyan-light rounded-full" style="animation-delay: 0.7s;"></div>
    </div>

	<?php do_action( 'tailpress_header' ); ?>

	<?php get_template_part('template-parts/blue-header'); ?>

	<div id="content" class="flex-grow site-content bg-transparent overflow-x-hidden z-[15]">

		<?php do_action( 'tailpress_content_start' ); ?>

		<main>