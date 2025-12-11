
</main>

<?php
if (function_exists('da_is_app_mode') && da_is_app_mode()) {
  // Folosește footer-ul special pentru app și oprește execuția restului de footer.php
  locate_template('footer-app.php', true);
  return;
}
?>

<?php do_action( 'tailpress_content_end' ); ?>

</div>

<?php do_action( 'tailpress_content_after' ); ?>

<?php
/**
 * Theme Footer
 * Dreams Atlas – clean, fast, Tailwind-based footer
 */

defined('ABSPATH') || exit;
?>

<footer id="site-footer" class="relative bg-night-950 selection:text-white" role="contentinfo">
	<?php do_action( 'tailpress_footer' ); ?>

  <!-- Main footer content -->
  <div class="px-4 mx-auto max-w-7xl sm:px-6 lg:px-8 lg:py-6 mobile:pt-6 mobile:pb-8">

    <!-- Divider -->
    <div class="mt-10 border-t lg:mt-14 border-white/10"></div>

    <!-- Legal row -->
    <div class="flex flex-col gap-4 py-6 md:flex-row md:items-center md:justify-between mobile:items-center">
      <p class="text-sm text-center text-slate-400">
        <span class="text-brand-gold"><?php bloginfo('name'); ?></span> &copy; <span id="footer-year"><?php echo esc_html(date('Y')); ?></span>. All rights reserved.
      </p>

      <ul class="flex flex-wrap items-center text-sm gap-x-6 gap-y-2">
        <?php
        if (has_nav_menu('legal')) {
          wp_nav_menu([
            'theme_location' => 'legal',
            'container'      => false,
            'items_wrap'     => '%3$s',
            'depth'          => 1,
            'walker'         => new class extends Walker_Nav_Menu {
              function start_el(&$output, $item, $depth = 0, $args = null, $id = 0) {
                $output .= '<li><a class="transition text-slate-400 hover:text-white" href="' . esc_url($item->url) . '">' . esc_html($item->title) . '</a></li>';
              }
            }
          ]);
        }
        ?>
      </ul>
    </div>
  </div>

  <!-- Back to top -->
  <button type="button" id="backToTop" class="group fixed bottom-5 right-5 hidden rounded-2xl border border-white/10 bg-white/5 p-2.5 text-slate-200 backdrop-blur-sm shadow-lg hover:bg-white/10 focus:outline-none focus-visible:ring-2 focus-visible:ring-slate-300 transition" aria-label="Back to top">
    <svg class="h-5 w-5 group-hover:-translate-y-0.5 transition" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
      <path d="M12 4l7 8h-4v8H9v-8H5l7-8z"/>
    </svg>
  </button>

  <!-- JSON-LD Organization -->
  <?php
  $site_name = get_bloginfo('name');
  $site_desc = get_bloginfo('description');
  $logo_id   = get_theme_mod('custom_logo');
  $logo_src  = $logo_id ? wp_get_attachment_image_url($logo_id, 'full') : '';
  ?>
  <script type="application/ld+json">
  {
    "@context": "https://schema.org",
    "@type": "Organization",
    "name": <?php echo wp_json_encode($site_name); ?>,
    "url": <?php echo wp_json_encode(home_url('/')); ?>,
    "logo": <?php echo wp_json_encode($logo_src); ?>,
    "description": <?php echo wp_json_encode($site_desc); ?>
  }
  </script>
</footer>

<script>
  // Back-to-top show/hide + smooth scroll (no external libs)
  (function () {
    const btn = document.getElementById('backToTop');
    if (!btn) return;

    const onScroll = () => {
      const y = window.scrollY || document.documentElement.scrollTop;
      if (y > 600) {
        btn.classList.remove('hidden');
      } else {
        btn.classList.add('hidden');
      }
    };
    window.addEventListener('scroll', onScroll, { passive: true });

    btn.addEventListener('click', () => {
      window.scrollTo({ top: 0, behavior: 'smooth' });
    });
  })();
</script>

</div>

<script defer src="https://unpkg.com/alpinejs@3.x.x/dist/cdn.min.js" id="alpine-js"></script>
<?php wp_footer(); ?>

</body>
</html>
