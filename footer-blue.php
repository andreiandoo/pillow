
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

<!-- Footer (Fixed) -->
<footer id="site-footer" class="fixed bottom-0 left-0 right-0 z-50 px-6 md:px-12 lg:px-20 py-4">
    <?php do_action( 'tailpress_footer' ); ?>
    <div class="max-w-7xl mx-auto flex flex-col md:flex-row items-center justify-end gap-4">
        <div class="flex items-center gap-4 text-white/80">
            <span class="text-sm mr-2">Share on</span>
            <a href="#" class="hover:text-cyan transition-colors">fb</a>
            <a href="#" class="hover:text-cyan transition-colors">ig</a>
        </div>
        
        <div class="flex items-center gap-4">
            <img src="<?php echo get_template_directory_uri(); ?>/resources/images/trumpet.png" alt="" class="-mt-2 w-8 h-8 opacity-60 hover:opacity-100 transition-opacity cursor-pointer">
            <button class="text-white/60 hover:text-cyan transition-colors">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <polygon points="5 3 19 12 5 21 5 3"></polygon>
                </svg>
            </button>
        </div>
    </div>
</footer>

<!-- Alpine.js Horizontal Scroll Logic -->
<script>
    function horizontalScroll() {
        return {
            currentSection: 0,
            totalSections: 4,
            
            init() {
                // Listen to scroll events
                window.addEventListener('scroll', () => {
                    this.handleScroll();
                }, { passive: true });
            },
            
            handleScroll() {
                const scrollTop = window.pageYOffset || document.documentElement.scrollTop;
                const scrollHeight = document.documentElement.scrollHeight - window.innerHeight;
                
                // Calculate which section we should be on based on scroll position
                const progress = scrollTop / scrollHeight;
                const newSection = Math.min(
                    Math.floor(progress * this.totalSections), 
                    this.totalSections - 1
                );
                
                // Update section if changed
                if (newSection !== this.currentSection) {
                    this.currentSection = newSection;
                }
            }
        }
    }
</script>

<!-- Additional floating elements for depth -->
<div class="fixed bottom-10 right-10 opacity-20 pointer-events-none hidden lg:block">
    <img src="<?php echo get_template_directory_uri(); ?>/resources/images/decorative-branch.png" alt="" class="w-24">
</div>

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
