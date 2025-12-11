<?php
/**
 * Site Header Template Part
 */

$user_id   = get_current_user_id();  

?>

<header id="site-header" class="sticky top-0 z-50 transition-colors duration-300 ease-in-out -mb-[100px] h-[100px] flex items-center justify-center <?php echo esc_attr($header_class); ?>">
    <div class="container mx-auto mobile:px-0">
        <div class="flex items-center justify-between h-16 gap-4 px-4 mx-auto md:h-20 md:px-6 mobile:px-4">
            <!-- Auth buttons / Account -->
            <div class="flex items-center gap-3">
                
                <?php if ( is_user_logged_in() ) : ?>
                    
                    <a href="<?php echo get_site_url();?>/stories/new" class=" font-seuss text-2xl inline-flex items-center px-4 py-2 font-extrabold rounded-xl text-white hover:opacity-90 mobile:hidden">
                        <svg class="book-shelf" xmlns="http://www.w3.org/2000/svg" preserveAspectRatio="xMidYMid" viewBox="0 0 84 94" height="94" width="84">
                            <path fill="none" d="M37.612 92.805L4.487 73.71c-2.75-1.587-4.45-4.52-4.45-7.687L.008 27.877c-.003-3.154 1.676-6.063 4.405-7.634L37.558 1.167c2.73-1.57 6.096-1.566 8.835.013l33.124 19.096c2.75 1.586 4.45 4.518 4.45 7.686l.028 38.146c.002 3.154-1.677 6.063-4.406 7.634L46.445 92.818c-2.73 1.57-6.096 1.566-8.834-.013z"/>
                            <g class="book-shelf__book book-shelf__book--one" fill-rule="evenodd">
                                <path fill="#5199fc" d="M31 29h4c1.105 0 2 .895 2 2v29c0 1.105-.895 2-2 2h-4c-1.105 0-2-.895-2-2V31c0-1.105.895-2 2-2z"/>
                                <path fill="#afd7fb" d="M34 36h-2c-.552 0-1-.448-1-1s.448-1 1-1h2c.552 0 1 .448 1 1s-.448 1-1 1zm-2 1h2c.552 0 1 .448 1 1s-.448 1-1 1h-2c-.552 0-1-.448-1-1s.448-1 1-1z"/>
                            </g>
                            <g class="book-shelf__book book-shelf__book--two" fill-rule="evenodd">
                                <path fill="#ff9868" d="M39 34h6c1.105 0 2 .895 2 2v24c0 1.105-.895 2-2 2h-6c-1.105 0-2-.895-2-2V36c0-1.105.895-2 2-2z"/>
                                <path fill="#d06061" d="M42 38c1.105 0 2 .895 2 2s-.895 2-2 2-2-.895-2-2 .895-2 2-2z"/>
                            </g>
                            <g class="book-shelf__book book-shelf__book--three" fill-rule="evenodd">
                                <path fill="#ff5068" d="M49 32h2c1.105 0 2 .86 2 1.92v25.906c0 1.06-.895 1.92-2 1.92h-2c-1.105 0-2-.86-2-1.92V33.92c0-1.06.895-1.92 2-1.92z"/>
                                <path fill="#d93368" d="M50 35c.552 0 1 .448 1 1v2c0 .552-.448 1-1 1s-1-.448-1-1v-2c0-.552.448-1 1-1z"/>
                            </g>
                            <g fill-rule="evenodd">
                                <path class="book-shelf__shelf" fill="#ae8280" d="M21 60h40c1.105 0 2 .895 2 2s-.895 2-2 2H21c-1.105 0-2-.895-2-2s.895-2 2-2z"/>
                                <path fill="#855f6d" d="M51.5 67c-.828 0-1.5-.672-1.5-1.5V64h3v1.5c0 .828-.672 1.5-1.5 1.5zm-21 0c-.828 0-1.5-.672-1.5-1.5V64h3v1.5c0 .828-.672 1.5-1.5 1.5z"/>
                            </g>
                        </svg>
                        New Story
                    </a>

                <?php else : ?>
                    <a href="<?php echo get_site_url();?>/start" class="hidden px-4 py-2 text-sm text-white border md:inline-flex rounded-xl border-white/10 bg-white/5 hover:bg-white/10">Sign in</a>
                    <a href="<?php echo get_site_url();?>/stories/new" class="hidden px-4 py-2 text-sm font-semibold shadow-lg md:inline-flex rounded-xl bg-brand-gold text-brand-dark shadow-brand-gold/10 hover:opacity-90">Write a story</a>
                <?php endif; ?>
            </div>

            <div class="flex items-center gap-6">
                <div class="flex items-end text-white ">
                    <span class="text-5xl font-seuss font-bold text-brand-gold">The<span class="text-white">Story</span></span>
                    <a href="<?php echo esc_url(home_url('/')); ?>" class="group flex items-center gap-2 w-12 h-10" aria-label="<?php bloginfo('name'); ?>" title="<?php bloginfo('name'); ?>">
                        <span class="absolute w-12 h-10 transition-opacity duration-0 group-hover:opacity-0"><?php include get_template_directory() . '/resources/images/who-anim.svg'; ?></span>
                        <span class="absolute w-12 h-10 opacity-0 transition-opacity duration-0 group-hover:opacity-100"><?php include get_template_directory() . '/resources/images/who-jump.svg'; ?></span>
                    </a>
                    <span class="text-5xl font-seuss font-bold">of<span class="text-brand-gold">Who</span></span>
                </div>

                <nav class="items-center hidden md:flex" aria-label="Primary">
                    <?php
                        wp_nav_menu([
                        'theme_location' => 'primary',
                        'container'      => false,
                        'menu_class'     => 'flex items-center gap-6 text-sm text-slate-200',
                        'fallback_cb'    => '__return_empty_string',
                        'depth'          => 2,
                        ]);
                    ?>
                </nav>
            </div>

            <!-- Auth buttons / Account -->
            <div class="flex items-center gap-3">

                <!-- Mobile toggle -->
                <button id="mobile-menu-btn" class="mobilemenu inline-flex items-center justify-center w-10 h-10 border rounded-lg border-white/10 bg-white/5 text-slate-200 md:hidden" aria-controls="mobile-drawer" aria-expanded="false" aria-label="Open menu">
                    <svg viewBox="0 0 64 48">
                        <path d="M19,15 L45,15 C70,15 58,-2 49.0177126,7 L19,37"></path>
                        <path d="M19,24 L45,24 C61.2371586,24 57,49 41,33 L32,24"></path>
                        <path d="M45,33 L19,33 C-8,33 6,-2 22,14 L45,37"></path>
                    </svg>
                </button>
                
                <?php if ( is_user_logged_in() ) : ?>

                    <!-- Account menu -->
                    <a href="<?php echo get_site_url();?>/me" class="inline-flex items-center gap-2 px-4 py-2 text-sm text-white border rounded-xl border-white/10 bg-white/5 hover:bg-white/10 superxs:text-xs superxs:font-bold">
                        My account
                        <svg viewBox="0 0 511 512" xmlns="http://www.w3.org/2000/svg" class="size-4 text-white"><path d="m262.5 472h-201.308594c-8.539062 0-13.6875-4.765625-16-7.605469-3.988281-4.90625-5.53125-11.289062-4.234375-17.519531 20.769531-99.765625 108.8125-172.617188 210.453125-174.980469 1.6875.0625 3.382813.105469 5.089844.105469 74.988281 0 136-61.007812 136-136s-61.011719-136-136-136c-74.992188 0-136 61.007812-136 136 0 44.507812 21.492188 84.09375 54.644531 108.917969-30.371093 9.996093-58.875 25.546875-83.816406 46.0625-45.730469 37.617187-77.527344 90.085937-89.53125 147.742187-3.761719 18.066406.746094 36.621094 12.363281 50.910156 11.558594 14.214844 28.703125 22.367188 47.03125 22.367188h201.308594c11.042969 0 20-8.953125 20-20s-8.957031-20-20-20zm-102-336c0-52.933594 43.0625-96 96-96 52.933594 0 96 43.066406 96 96 0 52.175781-41.839844 94.761719-93.730469 95.972656-.746093-.085937-1.5-.140625-2.269531-.140625-1.5625 0-3.121094.023438-4.679688.050781-50.769531-2.445312-91.320312-44.515624-91.320312-95.882812zm352 275.980469c0 11.046875-8.957031 20-20 20h-150c-11.046875 0-20-8.953125-20-20 0-11.042969 8.953125-20 20-20h150c11.042969 0 20 8.957031 20 20zm-170-99.980469h150c11.042969 0 20 8.953125 20 20s-8.957031 20-20 20h-150c-11.046875 0-20-8.953125-20-20s8.953125-20 20-20zm170 180c0 11.046875-8.957031 20-20 20h-150c-11.046875 0-20-8.953125-20-20s8.953125-20 20-20h150c11.042969 0 20 8.953125 20 20zm0 0"></path></svg>
                    </a>

                <?php else : ?>
                    <a href="<?php echo get_site_url();?>/start" class="hidden px-4 py-2 text-sm text-white border md:inline-flex rounded-xl border-white/10 bg-white/5 hover:bg-white/10">Sign in</a>
                    <a href="<?php echo get_site_url();?>/stories/new" class="hidden px-4 py-2 text-sm font-semibold shadow-lg md:inline-flex rounded-xl bg-brand-gold text-brand-dark shadow-brand-gold/10 hover:opacity-90">Write a story</a>
                <?php endif; ?>
            </div>
        </div>

        <!-- Mobile drawer -->
        <div id="mobile-drawer" class="hidden py-4 border-t md:hidden border-white/10 bg-night-950/95">
            <?php if( is_user_logged_in() ): ?>
                <div class="flex items-center gap-3 px-6 pb-4 my-4 border-b border-glass-20">
                    <a href="<?php echo get_site_url();?>/stories/new" class="flex items-center justify-center flex-1 px-6 py-3 text-sm font-semibold text-center shadow-lg rounded-xl bg-brand-gold text-brand-dark shadow-brand-gold/10 hover:opacity-90 gap-x-4">
                        <span class="w-6 h-6 zodiac-icon">
                            <?php include get_stylesheet_directory() . '/resources/icons/dream.svg'; ?>
                        </span>
                        Write a story
                    </a>
                </div>
            <?php endif; ?>

            <?php
            wp_nav_menu([
            'theme_location' => 'mobile',
            'container'      => false,
            'menu_class'     => 'grid grid-cols-2 gap-3 text-sm text-slate-200 px-6',
            'fallback_cb'    => '__return_empty_string',
            ]);
            ?>

            <?php if ( !is_user_logged_in() ) : ?>
                <div class="flex items-center gap-3 px-6 pt-4 mt-6 border-t border-glass-20">
                    <a href="<?php echo get_site_url();?>/start" class="flex-1 px-4 py-2 text-sm text-white border rounded-xl border-white/10 bg-white/5 hover:bg-white/10">Sign in</a>
                    <a href="<?php echo get_site_url();?>/stories/new" class="flex-1 px-4 py-2 text-sm font-semibold text-center shadow-lg rounded-xl bg-gradient-to-r from-cyan-300 to-emerald-300 text-slate-900 shadow-cyan-500/10 hover:opacity-90">Write a story</a>
                </div>
            <?php endif; ?>
        </div>
    </div>
</header>
<div id="layers" class="z-10">
  <div class="layer"></div>
  <div class="layer"></div>
  <div class="layer"></div>
  <div class="layer"></div>
  <div class="layer"></div>
</div>
