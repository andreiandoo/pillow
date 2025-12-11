<?php

/**
 * Theme setup.
 */
function tailpress_setup() {
	add_theme_support( 'title-tag' );

	register_nav_menus(
		array(
			'primary' => __( 'Primary Menu', 'tailpress' ),
            'mobile' => __( 'Mobile Menu', 'tailpress' ),
            'app' => __( 'App menu', 'tailpress' ),
		)
	);

	add_theme_support(
		'html5',
		array(
			//'search-form',
			'comment-form',
			'comment-list',
			'gallery',
			'caption',
		)
	);

    add_theme_support( 'custom-logo' );
	add_theme_support( 'post-thumbnails' );

	add_theme_support( 'align-wide' );
	add_theme_support( 'wp-block-styles' );

	add_theme_support( 'editor-styles' );
	add_editor_style( 'css/editor-style.css' );
}

add_action( 'after_setup_theme', 'tailpress_setup' );

add_action('after_setup_theme', function () {
  register_nav_menus([
    'footer_primary'   => __('Footer – Explore', 'dreams'),
    'footer_secondary' => __('Footer – Resources', 'dreams'),
    'legal'            => __('Footer – Legal', 'dreams'),
    'social'           => __('Footer – Social', 'dreams'),
  ]);
});


/**
 * Enqueue theme assets.
 */
function tailpress_enqueue_scripts() {
	$theme = wp_get_theme();

	wp_enqueue_style( 'tailpress', tailpress_asset( 'css/app.css' ), array(), $theme->get( 'Version' ) );
	wp_enqueue_script( 'tailpress', tailpress_asset( 'js/app.js' ), array(), $theme->get( 'Version' ) );
}

add_action( 'wp_enqueue_scripts', 'tailpress_enqueue_scripts' );

/**
 * Get asset path.
 *
 * @param string  $path Path to asset.
 *
 * @return string
 */
function tailpress_asset( $path ) {
	if ( wp_get_environment_type() === 'production' ) {
		return get_stylesheet_directory_uri() . '/' . $path;
	}

	return add_query_arg( 'time', time(),  get_stylesheet_directory_uri() . '/' . $path );
}

/**
 * Adds option 'li_class' to 'wp_nav_menu'.
 *
 * @param string  $classes String of classes.
 * @param mixed   $item The current item.
 * @param WP_Term $args Holds the nav menu arguments.
 *
 * @return array
 */
function tailpress_nav_menu_add_li_class( $classes, $item, $args, $depth ) {
	if ( isset( $args->li_class ) ) {
		$classes[] = $args->li_class;
	}

	if ( isset( $args->{"li_class_$depth"} ) ) {
		$classes[] = $args->{"li_class_$depth"};
	}

	return $classes;
}

add_filter( 'nav_menu_css_class', 'tailpress_nav_menu_add_li_class', 10, 4 );

/**
 * Adds option 'submenu_class' to 'wp_nav_menu'.
 *
 * @param string  $classes String of classes.
 * @param mixed   $item The current item.
 * @param WP_Term $args Holds the nav menu arguments.
 *
 * @return array
 */
function tailpress_nav_menu_add_submenu_class( $classes, $args, $depth ) {
	if ( isset( $args->submenu_class ) ) {
		$classes[] = $args->submenu_class;
	}

	if ( isset( $args->{"submenu_class_$depth"} ) ) {
		$classes[] = $args->{"submenu_class_$depth"};
	}

	return $classes;
}

add_filter( 'nav_menu_submenu_css_class', 'tailpress_nav_menu_add_submenu_class', 10, 3 );


//#####################################################
// START CUSTOM DEVELOPMENT //
//#####################################################

// Procesează add-to-cart + switch-subscription devreme, ca să nu ne lovească redirect-urile
add_action('init', function () {
    if (is_admin()) return;

    // verificăm doar pentru front-end
    if (!function_exists('is_checkout') || !is_checkout()) return;

    // parametri așteptați
    $pid = isset($_GET['add-to-cart']) ? absint($_GET['add-to-cart']) : 0;
    $switch_sub_id = isset($_GET['switch-subscription']) ? absint($_GET['switch-subscription']) : 0;
    $item_id = isset($_GET['item']) ? absint($_GET['item']) : 0;
    $nonce   = isset($_GET['_wcsnonce']) ? $_GET['_wcsnonce'] : '';

    if (!$pid) return; // fără produs, nimic de făcut

    // dacă există nonce pentru switch, validează-l (altfel lăsăm Woo să trateze normal add-to-cart)
    if ($switch_sub_id && $item_id) {
        if (!wp_verify_nonce($nonce, 'wcs_switch_request')) {
            return; // nonce invalid → nu procesăm aici
        }
    }

    if (!function_exists('WC')) return;
    $wc = WC();

    // dacă produsul e deja în coș și e checkout, nu mai adăugăm
    if ($wc->cart && !$wc->cart->is_empty()) {
        return;
    }

    // IMPORTANT: dacă e switch, trebuie să marcăm item-ul ca switch pentru WCS
    if ($switch_sub_id && $item_id && class_exists('WC_Subscriptions_Switcher')) {
        // injectăm meta specifică WCS înainte de add_to_cart
        add_filter('woocommerce_add_cart_item_data', function($cart_item_data) use ($switch_sub_id, $item_id) {
            // formatul folosit de WCS pentru a identifica switch-ul în coș
            $cart_item_data['subscription_switch'] = array(
                'subscription_id' => $switch_sub_id,
                'item_id'         => $item_id,
            );
            return $cart_item_data;
        }, 10, 1);
    }

    // adăugăm produsul în coș
    if ($wc->cart) {
        $wc->cart->add_to_cart($pid, 1);
        $wc->cart->calculate_totals();
    }

    // curățăm URL-ul (fără parametri), dar rămânem pe checkout
    $clean = remove_query_arg(array('add-to-cart','switch-subscription','item','_wcsnonce','redirect_to'));
    wp_safe_redirect($clean ?: wc_get_checkout_url());
    exit;
}, 1); // PRIORITATE MICĂ (devreme)



// =========================================================================
// Disable the emoji's
// =========================================================================
function disable_emojis() {
    remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
    remove_action( 'admin_print_scripts', 'print_emoji_detection_script' );
    remove_action( 'wp_print_styles', 'print_emoji_styles' );
    remove_action( 'admin_print_styles', 'print_emoji_styles' );    
    remove_filter( 'the_content_feed', 'wp_staticize_emoji' );
    remove_filter( 'comment_text_rss', 'wp_staticize_emoji' );  
    remove_filter( 'wp_mail', 'wp_staticize_emoji_for_email' );
    
    // Remove from TinyMCE
    add_filter( 'tiny_mce_plugins', 'disable_emojis_tinymce' );
}
add_action( 'init', 'disable_emojis' );

function disable_emojis_tinymce( $plugins ) {
    if ( is_array( $plugins ) ) {
        return array_diff( $plugins, array( 'wpemoji' ) );
    } else {
        return array();
    }
}
// =========================================================================
// REMOVE USELESS FROM BACKEND
// =========================================================================
function remove_screenoptions() {
    echo '<style type="text/css">
    #screen-meta-links,.notice.is-dismissible, .notice.notice-warning, .wcpdf-extensions-ad{ display: none; }
    #wpcontent { background:#fff;}
    </style>';
}
//add_action('admin_head', 'remove_screenoptions');
function no_update_notification() {
    remove_action('admin_notices', 'update_nag', 3);
}
add_action('admin_notices', 'no_update_notification', 1);


function remove_dashboard_widgets() {
  global $wp_meta_boxes;
  unset($wp_meta_boxes['dashboard']['normal']['core']['dashboard_right_now']);  //remove at-a-glance
  unset($wp_meta_boxes['dashboard']['side']['core']['dashboard_secondary']);    //remove WordPress-newsfeed
  unset($wp_meta_boxes['dashboard']['side']['core']['dashboard_quick_press']);  //remove quick-draft
}
add_action('wp_dashboard_setup', 'remove_dashboard_widgets');

// =========================================================================
// REMOVE USELESS FROM FRONTEND
// =========================================================================
function wpbeginner_remove_version() {
    return '';
}
add_filter('the_generator', 'wpbeginner_remove_version');

// remove wp version number from scripts and styles
function remove_css_js_version( $src ) {
    if( strpos( $src, '?ver=' ) )
        $src = remove_query_arg( 'ver', $src );
    return $src;
}
add_filter( 'style_loader_src', 'remove_css_js_version', 9999 );
add_filter( 'script_loader_src', 'remove_css_js_version', 9999 );

remove_action('wp_head', 'wlwmanifest_link');
remove_action('wp_head', 'wp_generator');
remove_action ('wp_head', 'rsd_link');
remove_action('wp_head', 'wp_shortlink_wp_head');
remove_action('wp_head', 'feed_links_extra', 3); // Remove Every Extra Links to Rss Feeds.
remove_action('wp_head', 'feed_links', 2);
remove_action('wp_head', 'wc_products_rss_feed');
remove_action('wp_head', 'adjacent_posts_rel_link_wp_head'); // Remove pagination Previous Next Articles
// Remove API & JSON Embed
remove_action( 'wp_head','rest_output_link_wp_head');
remove_action( 'wp_head','wp_oembed_add_discovery_links');
remove_action( 'wp_head','rest_output_link_header', 11);
// Remove useless styles
add_action( 'wp_print_styles', 'remove_styles', 100 );
function remove_styles(){
    //wp_deregister_style('dashicons');
}
// Remove useless scripts
add_action('wp_enqueue_scripts', 'remove_scripts', 100);
function remove_scripts(){
    wp_dequeue_style( 'wp-block-library' );
    wp_dequeue_style( 'wp-block-library-theme' );
    wp_dequeue_style( 'wc-blocks-style' );
}
// Remove global-styles-inline-css completely
add_action( 'after_setup_theme', function() {
    remove_action( 'wp_enqueue_scripts', 'wp_enqueue_global_styles' );
    remove_action( 'wp_footer', 'wp_enqueue_global_styles', 1 );
}, 10 );

// =========================================================================
// REMOVE USELESS FROM WOOCOMMERCE
// =========================================================================
add_filter( 'woocommerce_marketing_menu_items', '__return_empty_array' );

add_filter( 'woocommerce_admin_features', 'disable_features' );
function disable_features( $features ) {
    $marketing = array_search('marketing', $features);
    unset( $features[$marketing] );
    return $features;
}

add_filter( 'woocommerce_admin_disabled', '__return_true' );

/* Disable extensions menu WooCommerce */
add_action( 'admin_menu', 'wcbloat_remove_admin_addon_submenu', 999 );
function wcbloat_remove_admin_addon_submenu() {
    remove_submenu_page( 'woocommerce', 'wc-addons');
}

add_filter( 'woocommerce_allow_marketplace_suggestions', '__return_false', 999 ); //Extension suggestions
add_filter( 'woocommerce_helper_suppress_admin_notices', '__return_true' ); //Connect to woocommerce.com

/* Disable WooCommerce dashboard status widget */
add_action('wp_dashboard_setup', 'wcbloat_disable_woocommerce_status');
function wcbloat_disable_woocommerce_status() {
    remove_meta_box('woocommerce_dashboard_status', 'dashboard', 'normal');
}

/* Disable WooCommerce widgets */
add_action('widgets_init', 'wphelp_disable_widgets_woo', 99);
function wphelp_disable_widgets_woo() {
    unregister_widget('WC_Widget_Products');
    unregister_widget('WC_Widget_Product_Categories');
    unregister_widget('WC_Widget_Product_Tag_Cloud');
    unregister_widget('WC_Widget_Cart');
    unregister_widget('WC_Widget_Layered_Nav');
    unregister_widget('WC_Widget_Layered_Nav_Filters');
    unregister_widget('WC_Widget_Price_Filter');
    unregister_widget('WC_Widget_Product_Search');
    unregister_widget('WC_Widget_Recently_Viewed');
    unregister_widget('WC_Widget_Recent_Reviews');
    unregister_widget('WC_Widget_Top_Rated_Products');
    unregister_widget('WC_Widget_Rating_Filter');
}


/* Disable styles and scripts WooCommerce */
add_action('wp_enqueue_scripts', 'wphelp_disable_scripts_woocommerce', 99);
function wphelp_disable_scripts_woocommerce() {
    if(function_exists('is_woocommerce')) {
        if(!is_woocommerce() && !is_cart() && !is_checkout() && !is_account_page() && !is_product() && !is_product_category() && !is_shop()) {
            //Styles
            wp_dequeue_style('woocommerce-general');
            wp_dequeue_style('woocommerce-layout');
            wp_dequeue_style('woocommerce-smallscreen');
            wp_dequeue_style('woocommerce_frontend_styles');
            wp_dequeue_style('woocommerce_fancybox_styles');
            wp_dequeue_style('woocommerce_chosen_styles');
            wp_dequeue_style('woocommerce_prettyPhoto_css');
            //Scripts
            wp_dequeue_script('wc_price_slider');
            wp_dequeue_script('wc-single-product');
            wp_dequeue_script('wc-add-to-cart');
            wp_dequeue_script('wc-checkout');
            wp_dequeue_script('wc-add-to-cart-variation');
            wp_dequeue_script('wc-single-product');
            wp_dequeue_script('wc-cart');
            wp_dequeue_script('wc-chosen');
            wp_dequeue_script('woocommerce');
            wp_dequeue_script('prettyPhoto');
            wp_dequeue_script('prettyPhoto-init');
            wp_dequeue_script('jquery-blockui');
            wp_dequeue_script('jquery-placeholder');
            wp_dequeue_script('fancybox');
            wp_dequeue_script('jqueryui');
        }
    }
}
// =========================================================================
// ADD SVG SUPPORT
// =========================================================================
/**
 * Allow SVG uploads for administrator users.
 */
add_filter(
	'upload_mimes',
	function ( $upload_mimes ) {
		// By default, only administrator users are allowed to add SVGs.
		// To enable more user types edit or comment the lines below but beware of
		// the security risks if you allow any user to upload SVG files.
		if ( ! current_user_can( 'administrator' ) ) {
			return $upload_mimes;
		}

		$upload_mimes['svg']  = 'image/svg+xml';
		$upload_mimes['svgz'] = 'image/svg+xml';

		return $upload_mimes;
	}
);

/**
 * Add SVG files mime check.
 */
add_filter(
	'wp_check_filetype_and_ext',
	function ( $wp_check_filetype_and_ext, $file, $filename, $mimes, $real_mime ) {

		if ( ! $wp_check_filetype_and_ext['type'] ) {

			$check_filetype  = wp_check_filetype( $filename, $mimes );
			$ext             = $check_filetype['ext'];
			$type            = $check_filetype['type'];
			$proper_filename = $filename;

			if ( $type && 0 === strpos( $type, 'image/' ) && 'svg' !== $ext ) {
				$ext  = false;
				$type = false;
			}

			$wp_check_filetype_and_ext = compact( 'ext', 'type', 'proper_filename' );
		}

		return $wp_check_filetype_and_ext;

	},
	10,
	5
);
//#####################################################


add_action('wp_head', function () {
  $base = get_template_directory_uri() . '/resources/fonts/doctorsoos/';
  echo '<link rel="preload" href="'.$base.'DoctorSoos-Light.woff2" as="font" type="font/woff2" crossorigin>'."\n";
  echo '<link rel="preload" href="'.$base.'DoctorSoos-Bold.woff2"  as="font" type="font/woff2" crossorigin>'."\n";
}, 1);

// MAIN APP DEVELOPMENT BELOW
//#####################################################


$inc = get_stylesheet_directory() . '/inc';
$files = array(
	'logger.php',
	'woocommerce.php',
	'quotas.php',
	'openai.php',
	'stories.php',
	'print.php',
	'rest.php',
	'setup.php',
  'account-pages.php',
);

foreach ( $files as $f ) {
	$path = $inc . '/' . $f;
	if ( file_exists( $path ) ) {
		require_once $path;
	}
}


// === Route for LIVE page (/story/live/{ID}) ===
add_action('init', function(){
  add_rewrite_tag('%pp_story_live%','1');
  add_rewrite_tag('%pp_story_id%','([0-9]+)');
  add_rewrite_rule('^story/live/([0-9]+)/?$', 'index.php?pp_story_live=1&pp_story_id=$matches[1]', 'top');
});
add_filter('template_include', function($tpl){
  if ( get_query_var('pp_story_live') ) {
    return get_theme_file_path('story-live.php');
  }
  return $tpl;
});

// (A) înregistrăm regula de rewrite
add_action('init', 'pp_register_live_route');
function pp_register_live_route(){
  // exemplu: /story/live/96/
  add_rewrite_rule(
    '^story/live/([0-9]+)/?$',
    'index.php?pp_story_live=1&pp_story_id=$matches[1]',
    'top'
  );
}

// (B) declarăm query vars ca să le putem citi cu get_query_var()
add_filter('query_vars', 'pp_register_query_vars');
function pp_register_query_vars($vars){
  $vars[] = 'pp_story_live';
  $vars[] = 'pp_story_id';
  return $vars;
}

// (C) încărcăm șablonul story-live.php când ruta e activă
add_filter('template_include', 'pp_live_template_loader');
function pp_live_template_loader($tpl){
  if ( get_query_var('pp_story_live') ) {
    $file = get_theme_file_path('story-live.php');
    if ( file_exists($file) ) return $file;
  }
  return $tpl;
}

// (D) flush automat la schimbarea temei (opțional, util pe local)
add_action('after_switch_theme', function(){
  pp_register_live_route();
  flush_rewrite_rules();
});


function bs_enqueue_story_fonts( $post_id ){
  $display = get_post_meta($post_id,'_bs_font_display',true) ?: 'Playfair Display:700';
  $text    = get_post_meta($post_id,'_bs_font_text',true)    ?: 'Literata:400,500';

  // Normalize → family query
  $fam = function($s){
    $s = trim($s);
    // acceptăm formate „Playfair Display:700” sau „Inter:400,700”
    return str_replace(' ', '+', $s);
  };
  $q = 'https://fonts.googleapis.com/css2?family=' . $fam($display) . '&family=' . $fam($text) . '&display=swap';
  wp_enqueue_style('bs-story-fonts', $q, [], null);
}


// Optional: minimal story CSS (you can move it to your stylesheet)
add_action('wp_head', function(){
  if ( get_query_var('pp_story_live') || is_singular('story') || is_single() ) : ?>
    <style>
      .story{font-family:var(--font-text);font-kerning:normal;font-variant-ligatures:common-ligatures contextual;-webkit-font-smoothing:antialiased;text-rendering:optimizeLegibility;hyphens:auto}
      .story h1{font-family:var(--font-display);font-weight:700;letter-spacing:.2px;margin:0 0 1rem}
      .story p{line-height:1.6;font-size:1.125rem;text-wrap:pretty;margin:0 0 1rem}
      .story p.lead::first-letter{float:left;font-family:var(--font-display);font-size:3.2rem;line-height:.9;padding:.2rem .4rem 0 0}
      .story .dialogue{padding-left:.6rem;border-left:3px solid rgba(0,0,0,.08)}
      .story .scene-break{display:block;text-align:center;opacity:.35;border:none;height:1px;background:linear-gradient(to right,transparent,rgba(0,0,0,.25),transparent);margin:1.25rem 0}
      .story-plan{background:#faf7ff;border:1px solid #e9e0ff;border-radius:12px;padding:1rem 1.25rem;margin-bottom:1rem}
      .byline{color:#666;margin:.5rem 0 1rem}
      .reflectie{background:#f7fff7;border:1px solid #d8f5d8;border-radius:12px;padding:1rem 1.25rem;margin-top:1rem}
      
      /* ===== Age presets ===== */
    .story.age-3-4 p{ font-size:1.25rem; line-height:1.8; letter-spacing:.005em; }
    .story.age-3-4 .dialogue{ border-left-width:4px; }
    .story.age-3-4 h1{ font-size:2.2rem; }
    .story.age-3-4 p.lead::first-letter{ font-size:3.6rem; }
    
    .story.age-5-7 p{ font-size:1.125rem; line-height:1.7; }
    .story.age-5-7 h1{ font-size:2rem; }
    .story.age-5-7 p.lead::first-letter{ font-size:3.2rem; }
    
    .story.age-8-10 p{ font-size:1.0625rem; line-height:1.65; }
    .story.age-8-10 h1{ font-size:1.9rem; }
    .story.age-8-10 p.lead::first-letter{ font-size:3rem; }
    
    /* Micro-helpers: slightly wider word spacing for younger readers */
    .story.age-3-4 p, .story.age-5-7 p { word-spacing: .02em; }
    </style>
  <?php endif;
});