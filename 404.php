<!DOCTYPE html>
<html <?php language_attributes(); ?> class="no-js">
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width">
	<link rel="profile" href="http://gmpg.org/xfn/11">

	<?php wp_head(); ?>
</head>
<body class="antialiased">
	<div class="md:flex min-h-screen items-center justify-center">
		<div class="error-404 not-found text-center flex flex-col justify-center items-center">
			<div class="page-content bg-center bg-no-repeat text-center bg-contain min-h-[500px] pt-[125px]" style="background-image: url('<?php echo get_template_directory_uri(); ?>/resources/images/404.png');">
				<header class="page-header">
					<h1 class="title font-semibold text-[160px] m-0 leading-[1]">404</h1>
					<h3 class="sub-title text-[48px] uppercase leading-tight mb-[30px]">OOPS! THAT PAGE CAN'T BE FOUND.</h3>
				</header>
				<div class="error-text max-w-xl mx-auto text-center">
					<span>It looks like nothing was found at this location. You can either go back to the last page or go to homepage.</span>
				</div>
				<div class="error-btn max-w-3xl mx-auto text-center pt-6">
					<a href="<?php echo get_site_url(); ?>" class="group button-404 flex items-center justify-center">
						<?php include get_template_directory() . '/bits/book-shelf.php'; ?>
						<span class="button-text py-2 px-6 bg-night-950 text-white rounded-md">Homepage<i class="bookory-icon-angle-right"></i></span>
					</a>
				</div>
			</div><!-- .page-content -->
		</div>
	</div>
</body>
</html>
