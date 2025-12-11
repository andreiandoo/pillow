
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

<footer id="site-footer" class="relative bg-[#0b0e14] border-t border-white/10 selection:bg-indigo-600/30 selection:text-white" role="contentinfo">
	<?php do_action( 'tailpress_footer' ); ?>

  <!-- Main footer content -->
  <div class="px-4 mx-auto max-w-7xl sm:px-6 lg:px-8 lg:py-6 mobile:pt-6 mobile:pb-8">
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

  <a id="qodef-back-to-top" href="#" class="qodef--on">
    <span class="qodef-back-to-top-icon">
    <svg class="qodef-back-to-top-svg" xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink" x="0px" y="0px" width="103.25px" height="72.125px" viewBox="0 0 103.25 72.125" enable-background="new 0 0 103.25 72.125" xml:space="preserve"><g><polygon fill="#FFFFFF" points="56.486,28.886 61.611,24.741 64.045,34.75 	"></polygon><path fill="#FFFFFF" d="M18.617,2.628c0,0-28.809,4.953-13.674,22.856c15.14,17.9,36.5,3.168,44.676,4.683c14.893,2.752,20.186-14.302,16.117-18.453C60.607,6.48,57.92-3.158,18.617,2.628z"></path></g><g class="upper-right-leg"><line fill="none" stroke="#161616" stroke-miterlimit="10" x1="81.332" y1="44.458" x2="92.63" y2="36.823"></line><line fill="none" stroke="#161616" stroke-miterlimit="10" x1="92.676" y1="37.545" x2="87.746" y2="28.043"></line><ellipse transform="matrix(0.5555 0.8315 -0.8315 0.5555 61.7243 -61.8084)" fill="#161616" cx="88.676" cy="26.831" rx="1.089" ry="2.064"></ellipse></g><g class="upper-left-leg"><line fill="none" stroke="#161616" stroke-miterlimit="10" x1="67.115" y1="46.672" x2="56.589" y2="38.005"></line><line fill="none" stroke="#161616" stroke-miterlimit="10" x1="55.919" y1="38.354" x2="60.375" y2="28.622"></line><ellipse transform="matrix(0.5982 -0.8013 0.8013 0.5982 2.0942 58.7666)" fill="#161616" cx="59.649" cy="27.295" rx="1.089" ry="2.063"></ellipse></g><g class="bottom-legs"><line fill="none" stroke="#161616" stroke-miterlimit="10" x1="63.542" y1="50.811" x2="52.618" y2="58.971"></line><line fill="none" stroke="#161616" stroke-miterlimit="10" x1="52.629" y1="58.238" x2="57.322" y2="67.857"></line><ellipse transform="matrix(-0.7389 -0.6739 0.6739 -0.7389 52.2275 158.9084)" fill="#161616" cx="56.904" cy="69.334" rx="1.089" ry="2.064"></ellipse><line fill="none" stroke="#161616" stroke-miterlimit="10" x1="63.768" y1="49.895" x2="50.169" y2="50.893"></line><line fill="none" stroke="#161616" stroke-miterlimit="10" x1="50.571" y1="50.281" x2="49.35" y2="60.915"></line><ellipse transform="matrix(-0.0569 -0.9984 0.9984 -0.0569 -10.6124 113.3027)" fill="#161616" cx="48.207" cy="61.664" rx="1.089" ry="2.064"></ellipse></g><g class="bottom-legs alter"><line fill="none" stroke="#161616" stroke-miterlimit="10" x1="85.826" y1="51.083" x2="96.75" y2="59.243"></line><line fill="none" stroke="#161616" stroke-miterlimit="10" x1="96.74" y1="58.51" x2="92.047" y2="68.13"></line><ellipse transform="matrix(-0.7393 0.6734 -0.6734 -0.7393 207.7037 58.7902)" fill="#161616" cx="92.471" cy="69.603" rx="1.089" ry="2.065"></ellipse><line fill="none" stroke="#161616" stroke-miterlimit="10" x1="85.668" y1="48.434" x2="99.145" y2="50.51"></line><line fill="none" stroke="#161616" stroke-miterlimit="10" x1="98.791" y1="49.868" x2="99.163" y2="60.564"></line><ellipse transform="matrix(0.0171 0.9999 -0.9999 0.0171 159.6318 -40.6706)" fill="#161616" cx="100.501" cy="60.854" rx="1.088" ry="2.064"></ellipse></g><g><ellipse fill="#161616" cx="74.361" cy="38.629" rx="8.779" ry="7.825"></ellipse><ellipse fill="#161616" cx="74.363" cy="49.518" rx="12.453" ry="11.102"></ellipse><polygon fill="#FFFFFF" points="70.273,43.223 72.104,43.452 70.781,46.585 	"></polygon><polygon fill="#FFFFFF" points="77.852,41.914 79.282,40.859 80.436,43.927 	"></polygon><path fill="none" stroke="#EA703E" stroke-width="0.75" stroke-miterlimit="10" d="M69.439,42.684c0,0,3.414,2.041,6.533,0.444c3.118-1.597,4.344-3.601,4.418-4.158"></path><ellipse transform="matrix(-0.1053 -0.9944 0.9944 -0.1053 51.524 117.9213)" fill="#FFFFFF" stroke="#EA703E" stroke-width="0.75" stroke-miterlimit="10" cx="78.809" cy="35.783" rx="2.856" ry="3.187"></ellipse><ellipse transform="matrix(-0.5517 -0.834 0.834 -0.5517 76.9059 115.233)" fill="#FFFFFF" stroke="#EA703E" stroke-width="0.75" stroke-miterlimit="10" cx="69.422" cy="36.948" rx="3.048" ry="3.779"></ellipse><ellipse transform="matrix(-0.1055 -0.9944 0.9944 -0.1055 51.9875 118.1499)" fill="#2E2A2C" cx="79.134" cy="35.693" rx="0.861" ry="0.875"></ellipse><ellipse transform="matrix(-0.1056 -0.9944 0.9944 -0.1056 39.6994 109.6864)" fill="#2E2A2C" cx="69.179" cy="36.989" rx="0.86" ry="0.875"></ellipse></g></svg>    </span>
    <span class="qodef-back-to-top-text"> Back To Top</span>
  </a>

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
