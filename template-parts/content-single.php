<?php
/**
 * Single Post — Dreams Atlas (premium + SEO)
 */
defined('ABSPATH') || exit;

$is_app = function_exists('da_is_app_mode') && da_is_app_mode();
 
$post_id = get_the_ID();
setup_postdata(get_post($post_id));

// ---------- SEO: Title/Description/Canonical (fallback la plugin) ----------
$site_name   = get_bloginfo('name');
$post_title  = get_the_title($post_id);
$raw_excerpt = get_the_excerpt($post_id);
$raw_content = get_post_field('post_content', $post_id);

$canonical = get_permalink($post_id);

// ---------- Intro (custom field 'introduction') ----------
$intro_html = get_post_meta($post_id, 'introduction', true);

// ---------- Dates, author, cats, tags ----------
$author_id   = get_post_field('post_author', $post_id);
$author_name = get_the_author_meta('display_name', $author_id);
$published   = get_the_date('c', $post_id);
$modified    = get_the_modified_date('c', $post_id);
$cats        = get_the_category($post_id);
$tags        = wp_get_post_tags($post_id, ['fields' => 'names']);
$cat_names   = $cats ? wp_list_pluck($cats, 'name') : [];
$cat_first   = $cats ? $cats[0] : null;
if($is_app) {
  $cat_link    = $cat_first ? get_category_link($cat_first->term_id) . '?app=1' : '';
} else {
  $cat_link    = $cat_first ? get_category_link($cat_first->term_id) : '';
}
$time_read   = max(1, (int) ceil(str_word_count( wp_strip_all_tags($raw_content) ) / 220)); // ~220 wpm

// ---------- Featured image ----------
$img_url  = get_the_post_thumbnail_url($post_id, 'full');
$img_id   = get_post_thumbnail_id($post_id);
$img_alt  = $img_id ? get_post_meta($img_id, '_wp_attachment_image_alt', true) : '';
$img_data = $img_url ? [
  '@type' => 'ImageObject',
  'url'   => $img_url,
] : null;

// ---------- Build TOC (H2/H3) + inject IDs & CLASE (fără Typography) ----------
function da_slugify($str){
  $s = strtolower(wp_strip_all_tags($str));
  $s = preg_replace('/[^a-z0-9\-_\s]/', '', $s);
  $s = preg_replace('/\s+/', '-', trim($s));
  return trim($s, '-');
}
function da_add_class_to_attrs($attrs, $class_to_add){
  if (preg_match('/\sclass=("|\')(.*?)\1/i', $attrs, $m)) {
    $combined = trim($m[2].' '.$class_to_add);
    return preg_replace('/\sclass=("|\')(.*?)\1/i', ' class="$2 '.$class_to_add.'"', $attrs);
  }
  return $attrs.' class="'. esc_attr($class_to_add) .'"';
}
function da_build_toc_and_content($content){
  if (empty($content)) return [[], $content];

  // ——— TOC + H2/H3 ids & stiluri
  $toc = [];
  $i   = 1;
  $content = preg_replace_callback(
    '/<h(2|3)([^>]*)>(.*?)<\/h\1>/i',
    function($m) use (&$toc, &$i){
      $level = (int)$m[1];
      $attrs = $m[2];
      $text  = wp_strip_all_tags($m[3]);
      $id    = da_slugify($text);
      if (!$id) { $id = 'section-'.$level.'-'.$i; }

      // unicități
      $base = $id; $k=2;
      $ids = wp_list_pluck($toc, 'id');
      while (in_array($id, $ids, true)) { $id = $base.'-'.$k++; }

      $toc[] = ['id'=>$id, 'text'=>$text, 'level'=>$level];

      // inject id dacă lipsește
      if (strpos($attrs, 'id=') === false) {
        $attrs .= ' id="'. esc_attr($id) .'"';
      }

      // H styles (fără Typography plugin)
      $class_to_add = ($level === 2)
        ? 'mt-10 mb-3 text-2xl md:text-3xl font-semibold tracking-tight text-white'
        : 'mt-8 mb-2 text-xl md:text-2xl font-semibold text-white/90';
      $attrs = da_add_class_to_attrs($attrs, $class_to_add);

      return '<h'.$level.$attrs.'>'.$m[3].'</h'.$level.'>';
    },
    $content
  );

  // ——— IMG styling
  $content = preg_replace_callback(
    '/<img([^>]*)>/i',
    function($m){
      $attrs = $m[1];
      $class_to_add = 'my-6 rounded-2xl ring-1 ring-white/10 bg-neutral-900/60';
      $attrs = da_add_class_to_attrs($attrs, $class_to_add);
      return '<img'.$attrs.'>';
    },
    $content
  );

  // ——— OL/UL styling (mică ajustare: decimal pentru OL, disc pentru UL)
  $content = preg_replace_callback(
    '/<(ol|ul)([^>]*)>/i',
    function($m){
      $tag   = strtolower($m[1]);
      $attrs = $m[2];
      $list  = ($tag === 'ol') ? 'list-decimal' : 'list-disc';
      $class_to_add = 'my-4 flex flex-col gap-y-2 pl-4 marker:text-amber-300 '.$list;
      $attrs = da_add_class_to_attrs($attrs, $class_to_add);
      return '<'.$tag.$attrs.'>';
    },
    $content
  );

  // ——— P styling
  $content = preg_replace_callback(
    '/<p([^>]*)>/i',
    function($m){
      $attrs = $m[1];
      $class_to_add = 'mb-4 text-base leading-7 text-neutral-200';
      $attrs = da_add_class_to_attrs($attrs, $class_to_add);
      return '<p'.$attrs.'>';
    },
    $content
  );

  // ——— A styling (PASTILĂ premium) + hover elegant
  // Notă: dacă vrei să excluzi un link, adaugă clasa "no-pill" pe acel <a>.
  $content = preg_replace_callback(
    '/<a\b([^>]*)>/i',
    function($m){
      $attrs = $m[1];

      // Dacă are clasa no-pill / btn / button / tag, nu aplicăm pastila
      if (preg_match('/\sclass=("|\')(.*?)\1/i', $attrs, $cm)) {
        $classes = $cm[2];
        if (preg_match('/\b(no-pill|btn|button|tag)\b/i', $classes)) {
          return '<a'.$attrs.'>';
        }
      }

      // Pastila: bg #efbd1c, px 6px, py 3px, text negru, radius 10px, font 0.95rem
      // Hover: nuanță mai deschisă + ușor highlight (ring) + tranziție lină
      $class_to_add = 'inline-block align-baseline border-b border-[#f1c27d] '.
                      'hover:bg-[#f1c27d] hover:text-brand-dark hover:border-transparent px-[6px] py-[2px] hover:rounded-[10px] hover:scale-105 transition-all duration-150 ease-in-out';
      $attrs = da_add_class_to_attrs($attrs, $class_to_add);
      return '<a'.$attrs.'>';
    },
    $content
  );

  return [$toc, $content];
}

list($toc_items, $content_with_ids) = da_build_toc_and_content( apply_filters('the_content', $raw_content) );

// ---------- Breadcrumb (intern + JSON-LD) ----------
function da_breadcrumb_html($post_id, $page_title){
  $is_app   = function_exists('da_is_app_mode') && da_is_app_mode();
  if($is_app) {
    $home_url = home_url('/?app=1');
  } else {
    $home_url = home_url('/');
  }
  $cat      = get_the_category($post_id);
  $crumbs   = [];
  $crumbs[] = '<a href="'. esc_url($home_url) .'" class="text-neutral-300 hover:text-white">Home</a>';
  if($is_app) {
    if ($cat) {
      $primary = $cat[0];
      $crumbs[] = '<a href="'. esc_url(get_category_link($primary->term_id)) . '?app=1" class="text-neutral-300 hover:text-white">'. esc_html($primary->name) .'</a>';
    } else {
      $crumbs[] = '<span class="text-neutral-400">Blog</span>';
    }
    $crumbs[] = '<span class="text-neutral-500">'. esc_html($page_title) .'</span>';
  } else {
    if ($cat) {
      $primary = $cat[0];
      $crumbs[] = '<a href="'. esc_url(get_category_link($primary->term_id)) .'" class="text-neutral-300 hover:text-white">'. esc_html($primary->name) .'</a>';
    } else {
      $crumbs[] = '<span class="text-neutral-400">Blog</span>';
    }
    $crumbs[] = '<span class="text-neutral-500">'. esc_html($page_title) .'</span>';
  }
  return implode('<span class="mx-2 text-neutral-600">/</span>', $crumbs);
}

// ===================== HERO =====================
?>
<section class="relative z-20">
  <?php if($is_app) :
      include get_stylesheet_directory() . '/inc/mobile-stars-bg.php';
  else : 
      include get_stylesheet_directory() . '/inc/stars-bg.php';?>
      <div class="absolute inset-0 -z-10 bg-[radial-gradient(ellipse_at_top,rgba(255,196,0,0.06),transparent_60%)]"></div>
  <?php endif; ?>
  <div class="max-w-4xl px-4 pt-20 pb-6 mx-auto md:pt-28 md:pb-8">
    <nav class="mb-3 text-sm mobile:hidden"><?php echo da_breadcrumb_html($post_id, $post_title); ?></nav>
    <div class="flex items-center gap-2 text-[11px] uppercase tracking-widest text-amber-300/90">
      <span class="inline-flex h-1.5 w-1.5 rounded-full bg-amber-300"></span>
      <?php if ($cat_first): ?>
        <a href="<?php echo esc_url($cat_link); ?>" class="hover:underline"><?php echo esc_html($cat_first->name); ?></a>
      <?php else: ?>
        <span>Insights</span>
      <?php endif; ?>
    </div>
    <h1 class="mt-3 text-4xl font-semibold tracking-tight text-transparent md:text-5xl bg-clip-text bg-gradient-to-b from-brand-gold to-yellow-500 <?php if($is_app) : echo 'text-center'; else : ''; endif;?>">
      <?php echo esc_html($post_title); ?>
    </h1>
    <div class="flex flex-wrap items-center gap-3 mt-3 text-sm text-neutral-400">
      <span>By <span class="text-neutral-200"><?php echo esc_html($author_name); ?></span></span>
      <span class="opacity-40">•</span>
      <?php if($is_app) : 
      else : ?>
        <time datetime="<?php echo esc_attr($published); ?>"><?php echo esc_html( get_the_date('F j, Y', $post_id) ); ?></time>
        <span class="opacity-40">•</span>
      <?php endif; ?>      
      <span><?php echo esc_html($time_read); ?> min read</span>
      <?php if(!$is_app) : ?>
        <?php if ( get_the_modified_time('U', $post_id) > get_the_time('U', $post_id) ): ?>
          <span class="opacity-40">•</span>
          <span>Updated <?php echo esc_html( get_the_modified_date('M j, Y', $post_id) ); ?></span>
        <?php endif; ?>
      <?php endif; ?>
    </div>

    <?php if (!empty($intro_html)) : ?>
      <div class="p-5 mt-6 leading-relaxed md:p-6 rounded-2xl ring-1 ring-white/10 bg-neutral-900/60 text-neutral-200">
        <?php echo wp_kses_post($intro_html); ?>
      </div>
    <?php endif; ?>
  </div>
</section>

<?php if ($img_url): ?>
<section class="relative z-20 max-w-5xl px-4 mx-auto">
  <figure class="overflow-hidden rounded-3xl ring-1 ring-white/10 bg-neutral-900/60">
    <img src="<?php echo esc_url($img_url); ?>" alt="<?php echo esc_attr($img_alt ?: $post_title); ?>" class="object-cover w-full h-auto" loading="eager" fetchpriority="high">
  </figure>
</section>
<?php endif; ?>

<main class="relative z-20 mx-auto mt-8 mb-14">
	<div class="max-w-5xl mx-auto px-4 grid grid-cols-1 lg:grid-cols-[1fr_300px] gap-8">
		<!-- Content -->
		<article class="min-w-0">
			<?php if (!empty($toc_items)): ?>
			<div class="hidden p-5 mb-6 rounded-2xl ring-1 ring-white/10 bg-neutral-900/60 mobile:block">
				<div class="text-[11px] uppercase tracking-widest text-amber-300/90 mb-2">Contents</div>
				<ul class="space-y-2 text-sm">
				<?php foreach ($toc_items as $it): ?>
					<li class="<?php echo $it['level'] === 3 ? 'pl-4' : ''; ?>">
					<a href="#<?php echo esc_attr($it['id']); ?>" class="transition text-neutral-300 hover:text-white"><?php echo esc_html($it['text']); ?></a>
					</li>
				<?php endforeach; ?>
				</ul>
			</div>
			<?php endif; ?>

			<!-- Conținut (fără Typography plugin) -->
			<div class="space-y-5 leading-relaxed text-neutral-200">
			<?php echo $content_with_ids; ?>
			</div>
		</article>

		<!-- Sidebar -->
		<aside class="space-y-6 mobile:hidden">
			<?php if (!empty($toc_items)): ?>
			<div class="sticky p-5 top-28 rounded-2xl ring-1 ring-white/10 bg-neutral-900/60">
			<div class="text-[11px] uppercase tracking-widest text-amber-300/90 mb-2">On this page</div>
			<ul class="space-y-2 text-sm">
				<?php foreach ($toc_items as $it): ?>
				<li class="<?php echo $it['level'] === 3 ? 'pl-4' : ''; ?>">
					<a href="#<?php echo esc_attr($it['id']); ?>" class="transition text-neutral-300 hover:text-white"><?php echo esc_html($it['text']); ?></a>
				</li>
				<?php endforeach; ?>
			</ul>
			</div>
			<?php endif; ?>

			<?php if (!empty($tags)): ?>
			<div class="p-5 rounded-2xl ring-1 ring-white/10 bg-neutral-900/60">
			<div class="text-[11px] uppercase tracking-widest text-amber-300/90 mb-3">Tags</div>
			<div class="flex flex-wrap gap-2">
				<?php foreach ($tags as $tg): ?>
				<span class="px-2.5 py-1 rounded-full bg-neutral-900 ring-1 ring-white/10 text-xs text-neutral-300"><?php echo esc_html($tg); ?></span>
				<?php endforeach; ?>
			</div>
			</div>
			<?php endif; ?>
		</aside>
	</div>

	<div class="container hidden mx-auto">
		<nav class="grid items-center grid-cols-1 gap-3 mt-12 md:grid-cols-3">

			<!-- Previous -->
			<div>
				<?php $prev = get_previous_post(); if ($prev): ?>
					<a href="<?php echo esc_url(get_permalink($prev)); ?>"
						class="block p-4 transition rounded-2xl ring-1 ring-white/10 bg-neutral-900/60 hover:ring-amber-300/30">
						<div class="text-[11px] uppercase tracking-widest text-neutral-400 mb-1">Previous</div>
						<div class="text-neutral-100 line-clamp-2"><?php echo esc_html(get_the_title($prev)); ?></div>
					</a>
				<?php endif; ?>
			</div>

			<!-- CTA (center column) -->
			<div class="order-2 md:order-none">
				<a href="<?php echo esc_url( home_url('/dream-interpretation/') ); ?>"
					class="block h-full p-4 transition rounded-2xl ring-1 ring-white/10 bg-brand-gold text-brand-dark hover:opacity-95 group">
					<div class="flex items-center justify-center gap-x-4">
						<span class="w-6 h-6 zodiac-icon">
                <?php include get_stylesheet_directory() . '/resources/icons/dream.svg'; ?>
            </span>
						<div class="text-center">
							<div class="text-xl font-semibold tracking-wide uppercase">Decode your dreams</div>
							<div class="text-base leading-tight">Free access • Start now</div>
						</div>
					</div>
				</a>
			</div>

			<!-- Next -->
			<div class="md:text-right">
				<?php $next = get_next_post(); if ($next): ?>
					<a href="<?php echo esc_url(get_permalink($next)); ?>"
						class="block p-4 transition rounded-2xl ring-1 ring-white/10 bg-neutral-900/60 hover:ring-amber-300/30">
						<div class="text-[11px] uppercase tracking-widest text-neutral-400 mb-1">Next</div>
						<div class="text-neutral-100 line-clamp-2"><?php echo esc_html(get_the_title($next)); ?></div>
					</a>
				<?php endif; ?>
			</div>

		</nav>
	</div>

</main>

<?php
// ===================== Related posts (same categories) =====================
$rel_args = [
  'post_type'           => 'post',
  'posts_per_page'      => 6,
  'post__not_in'        => [$post_id],
  'ignore_sticky_posts' => true,
  'no_found_rows'       => true,
];
if ($cats) {
  $rel_args['category__in'] = wp_list_pluck($cats, 'term_id');
}
$rel = new WP_Query($rel_args);

if ($rel->have_posts()): ?>
<section class="relative z-20 px-12 mx-auto mb-16 mobile:px-4 <?php if($is_app) : echo 'pb-32'; else : ''; endif;?>">
  <div class="pt-8 border-t border-white/10">
    <div class="flex items-center gap-2 text-[11px] uppercase tracking-widest text-amber-300/90 mb-4">
      <span class="inline-flex h-1.5 w-1.5 rounded-full bg-amber-300"></span>
      Related insights
    </div>
    <div class="grid grid-cols-1 gap-6 sm:grid-cols-3 md:grid-cols-6">
      <?php while ($rel->have_posts()): $rel->the_post(); ?>
        <?php
          $pid   = get_the_ID();
          $title = get_the_title();
          $link  = get_permalink();
          $thumb = get_the_post_thumbnail_url($pid, 'large');
          $date  = get_the_date('M j, Y', $pid);
          $cchip = '';
          $scats = get_the_category($pid);
          if ($scats) {
            $c = $scats[0];
            $cchip = '<a href="'. esc_url(get_category_link($c->term_id)) .'" class="inline-flex items-center px-2.5 py-1 rounded-full text-[11px] text-white font-medium bg-neutral-900/70 ring-1 ring-white/10">'. esc_html($c->name) .'</a>';
          }
        ?>
        <article class="relative overflow-hidden transition group rounded-2xl ring-1 ring-white/10 bg-neutral-900/60 hover:ring-amber-300/30">
          <a class="absolute inset-0" href="<?php echo esc_url($link); ?>" aria-label="<?php echo esc_attr($title); ?>"></a>
          <div class="aspect-[16/10] overflow-hidden">
            <?php echo $thumb ? '<img src="'. esc_url($thumb) .'" alt="'. esc_attr($title) .'" loading="lazy" class="w-full h-full object-cover transition-transform duration-500 group-hover:scale-[1.04]"/>' : '<div class="w-full h-full bg-neutral-800"></div>'; ?>
          </div>
          <div class="p-5">
            <div class="flex items-center gap-3"><?php echo $cchip; ?><span class="text-[11px] text-neutral-400"><?php echo esc_html($date); ?></span></div>
            <h3 class="mt-2 text-lg font-semibold leading-snug text-white line-clamp-2"><?php echo esc_html($title); ?></h3>
          </div>
        </article>
      <?php endwhile; wp_reset_postdata(); ?>
    </div>
  </div>
</section>
<?php endif; ?>

<?php
// ===================== FAQPage JSON-LD =====================
// 1) ACF repeater 'faq' (question/answer)
$faq_items = [];
if (function_exists('have_rows') && have_rows('faq', $post_id)) {
  while (have_rows('faq', $post_id)) { the_row();
    $q = trim((string) get_sub_field('question'));
    $a = trim((string) get_sub_field('answer'));
    if ($q && $a) { $faq_items[] = ['q'=>$q,'a'=>$a]; }
  }
}
// 2) Meta JSON 'faq_items' — ex: [{"question":"...","answer":"..."}, ...]
if (empty($faq_items)) {
  $faq_json = get_post_meta($post_id, 'faq_items', true);
  if ($faq_json) {
    $parsed = json_decode($faq_json, true);
    if (is_array($parsed)) {
      foreach ($parsed as $row) {
        $q = trim((string) ($row['q'] ?? $row['question'] ?? ''));
        $a = trim((string) ($row['a'] ?? $row['answer'] ?? ''));
        if ($q && $a) { $faq_items[] = ['q'=>$q,'a'=>$a]; }
      }
    }
  }
}

// Emit JSON-LD dacă avem întrebări
if (!empty($faq_items)) {
  $faq_ld = [
    '@context'    => 'https://schema.org',
    '@type'       => 'FAQPage',
    'mainEntity'  => array_map(function($item){
      return [
        '@type' => 'Question',
        'name'  => wp_strip_all_tags($item['q']),
        'acceptedAnswer' => [
          '@type' => 'Answer',
          'text'  => wp_kses_post($item['a']),
        ],
      ];
    }, $faq_items),
  ];
  echo '<script type="application/ld+json">'. wp_json_encode($faq_ld) .'</script>';
}
?>
