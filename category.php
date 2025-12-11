<?php
/**
 * Template Name: Category Archive (Dreams Atlas Style)
 * Description: Afișare articole pe categorii în stilul Insights/Dreams Atlas, cu hero, grid și JSON-LD.
 */

defined('ABSPATH') || exit;
get_header();

// ===== Background stars (cum ai pe site) =====
if ( locate_template('inc/stars-bg.php') ) {
  get_template_part('inc/stars-bg');
}

/* ===================== SEO META ===================== */
$term       = get_queried_object();
$cat_name   = single_cat_title('', false);
$cat_desc   = category_description($term->term_id);
$site_name  = get_bloginfo('name');

$seo_title  = $cat_name .' — '. $site_name;
$meta_desc  = $cat_desc ? wp_strip_all_tags($cat_desc) : 'Latest articles about '.$cat_name.' from Dreams Atlas.';

echo '<meta name="title" content="'. esc_attr($seo_title) .'">';
echo '<meta name="description" content="'. esc_attr($meta_desc) .'">';
echo '<link rel="canonical" href="'. esc_url(get_category_link($term)) .'">';

/* ===================== UI HELPERS ===================== */
function da_post_chip($pid){
  $cats = get_the_category($pid);
  if (!$cats) return '';
  $c = $cats[0];
  return '<a href="'. esc_url(get_category_link($c->term_id)) .'" class="inline-flex items-center px-2.5 py-1 rounded-full text-[11px] font-medium bg-night-950/50 ring-1 text-white ring-white/10 hover:ring-amber-300/30 transition">'. esc_html($c->name) .'</a>';
}

function da_post_card($pid){
  $title   = get_the_title($pid);
  $link    = get_permalink($pid);
  $thumb   = get_the_post_thumbnail_url($pid, 'large');
  $date    = get_the_date('M j, Y', $pid);
  $chip    = da_post_chip($pid);
  $excerpt = get_the_excerpt($pid);

  echo '<article class="relative overflow-hidden transition group rounded-2xl ring-1 ring-white/10 bg-neutral-900/60 hover:ring-amber-300/30">
    <a class="absolute inset-0" href="'. esc_url($link) .'" aria-label="'. esc_attr($title) .'"></a>
    <div class="aspect-[16/10] overflow-hidden">
      '. ($thumb
          ? '<img src="'. esc_url($thumb) .'" alt="'. esc_attr($title) .'" loading="lazy" class="h-full w-full object-cover transition-transform duration-500 group-hover:scale-[1.04]"/>'
          : '<div class="w-full h-full bg-neutral-800"></div>') .'
    </div>
    <div class="p-5">
      <div class="flex items-center gap-3">'. $chip .'<span class="text-[11px] text-neutral-400">'. esc_html($date) .'</span></div>
      <h3 class="mt-2 text-lg font-semibold leading-snug text-white">'. esc_html($title) .'</h3>
      '. ($excerpt ? '<p class="mt-2 text-sm text-neutral-300 line-clamp-2">'. esc_html($excerpt) .'</p>' : '') .'
    </div>
  </article>';
}
?>

<!-- ===================== HERO ===================== -->
<header class="relative">
  <div class="absolute inset-0 -z-10 bg-[radial-gradient(ellipse_at_top,rgba(255,196,0,0.06),transparent_60%)]"></div>
  <div class="max-w-6xl px-4 pt-20 pb-6 mx-auto md:pt-28 md:pb-8">
    <div class="flex items-center gap-2 text-[11px] uppercase tracking-widest text-amber-300/90">
      <span class="inline-flex h-1.5 w-1.5 rounded-full bg-amber-300"></span> Category
    </div>
    <h1 class="mt-3 text-4xl font-semibold tracking-tight text-transparent md:text-6xl bg-clip-text bg-gradient-to-r from-amber-300 to-yellow-500">
      <?php echo esc_html($cat_name); ?>
    </h1>
    <?php if ($cat_desc): ?>
      <p class="max-w-2xl mt-3 text-neutral-300"><?php echo esc_html(wp_strip_all_tags($cat_desc)); ?></p>
    <?php endif; ?>
  </div>
</header>

<!-- ===================== CATEGORY NAVIGATION ===================== -->
<section class="relative max-w-6xl px-4 mx-auto mt-8">
  <div class="p-4 rounded-2xl bg-night-900/60 ring-1 ring-white/10 shadow-dream-xl">
    <h2 class="mb-4 text-sm font-semibold tracking-widest uppercase text-amber-300/90">Browse Categories</h2>
    <nav class="grid gap-3 md:grid-cols-3 lg:grid-cols-4">
      <?php
      $args = [
        'taxonomy'   => 'category',
        'parent'     => 0,
        'hide_empty' => true,
        'orderby'    => 'name',
        'order'      => 'ASC',
      ];
      $categories = get_terms($args);
      $current_id = get_queried_object_id();

      foreach ($categories as $cat):
        $is_current = ($current_id === $cat->term_id || term_is_ancestor_of($cat->term_id, $current_id, 'category'));
        ?>
        <div>
          <a href="<?php echo esc_url(get_category_link($cat->term_id)); ?>"
             class="block px-3 py-2 rounded-lg transition <?php echo $is_current ? 'bg-amber-300/20 text-amber-200 font-semibold' : 'hover:bg-white/10 text-white'; ?>">
            <?php echo esc_html($cat->name); ?>
          </a>
          <?php
          $children = get_terms([
            'taxonomy'   => 'category',
            'parent'     => $cat->term_id,
            'hide_empty' => true,
            'orderby'    => 'name',
            'order'      => 'ASC',
          ]);
          if ($children):
            echo '<ul class="ml-3 mt-2 space-y-1 text-sm text-neutral-300">';
            foreach ($children as $child):
              $is_child_current = ($current_id === $child->term_id);
              ?>
              <li>
                <a href="<?php echo esc_url(get_category_link($child->term_id)); ?>"
                   class="transition <?php echo $is_child_current ? 'text-amber-300 font-medium underline' : 'hover:text-amber-200'; ?>">
                  <?php echo esc_html($child->name); ?>
                </a>
              </li>
            <?php endforeach;
            echo '</ul>';
          endif;
          ?>
        </div>
      <?php endforeach; ?>
    </nav>
  </div>
</section>


<!-- ===================== GRID LIST ===================== -->
<section class="relative max-w-6xl px-4 py-12 mx-auto">
  <div class="grid grid-cols-1 gap-6 sm:grid-cols-2 lg:grid-cols-3">
    <?php if (have_posts()): while (have_posts()): the_post(); da_post_card(get_the_ID()); endwhile; else: ?>
      <p class="col-span-full text-neutral-400">No posts available in this category.</p>
    <?php endif; ?>
  </div>

  <!-- Pagination -->
  <div class="flex justify-center mt-10">
    <?php the_posts_pagination([
      'mid_size'  => 2,
      'prev_text' => '← Prev',
      'next_text' => 'Next →',
      'class'     => 'flex gap-3 text-sm font-medium text-white'
    ]); ?>
  </div>
</section>

<?php
/* ===================== JSON-LD ===================== */
$items = []; $rank = 1;
if (have_posts()):
  rewind_posts();
  while (have_posts()): the_post();
    $items[] = [
      '@type'    => 'ListItem',
      'position' => $rank++,
      'url'      => get_permalink(),
      'name'     => get_the_title(),
    ];
  endwhile;
endif;

$breadcrumbs = [
  '@context' => 'https://schema.org',
  '@type'    => 'BreadcrumbList',
  'itemListElement' => [
    ['@type'=>'ListItem','position'=>1,'name'=>'Home','item'=>home_url('/')],
    ['@type'=>'ListItem','position'=>2,'name'=>$cat_name,'item'=>get_category_link($term)],
  ],
];

$itemList = [
  '@context' => 'https://schema.org',
  '@type'    => 'ItemList',
  'itemListElement' => $items,
];

echo '<script type="application/ld+json">'. wp_json_encode($breadcrumbs) .'</script>';
echo '<script type="application/ld+json">'. wp_json_encode($itemList) .'</script>';

get_footer();
?>
