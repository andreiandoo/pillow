<?php
/**
 * Template Name: My Stories (Bedtime Stories)
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }
get_header(); ?>
<main class="container mx-auto my-10">
	<?php echo do_shortcode('[bs_stories]'); ?>
</main>
<?php get_footer(); ?>