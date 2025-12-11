<?php
/**
 * Print cost estimation and orders
 */

if ( ! defined( 'ABSPATH' ) ) { exit; }

/**
 * Get default/filtered print costs.
 */
function bs_get_print_costs(): array {
	$defaults = array(
		'base_print'        => 4.00,
		'page_cost'         => 0.08,
		'illustration_cost' => 1.50,
		'cover_cost'        => 2.50,
	);
	/**
	 * Allow overrides from theme/options:
	 * add_filter('bs_print_costs', function($c){ $c['page_cost']=0.1; return $c; });
	 */
	return apply_filters( 'bs_print_costs', $defaults );
}

/**
 * Suggest page count from word count (~300 words per text page).
 */
function bs_suggest_pages_from_words( int $word_count ): int {
	$pages = (int) ceil( max(1,$word_count) / 300 );
	return max( 8, $pages ); // minimum 8 pages
}

/**
 * Estimate print cost.
 */
function bs_print_cost_estimate( int $pages, int $illustrations, bool $cover_included = true ): array {
	$c = bs_get_print_costs();
	$total = $c['base_print']
	       + ($c['page_cost'] * max(0,$pages))
	       + ($c['illustration_cost'] * max(0,$illustrations))
	       + ($cover_included ? $c['cover_cost'] : 0.0);

	return array(
		'breakdown' => array(
			'base_print'        => round($c['base_print'],2),
			'page_cost'         => round($c['page_cost'] * $pages,2),
			'illustration_cost' => round($c['illustration_cost'] * $illustrations,2),
			'cover_cost'        => $cover_included ? round($c['cover_cost'],2) : 0.0,
		),
		'total' => round($total, 2),
	);
}

/**
 * Create print order.
 * If CPT `print_order` exists, create a post; otherwise attach JSON meta to the story.
 */
function bs_print_create_order( int $user_id, int $story_id, array $data ): array {
	$allowed_status = array('draft','submitted','approved','in_print','shipped','canceled');
	$status = in_array( $data['status'] ?? 'submitted', $allowed_status, true ) ? $data['status'] : 'submitted';

	$order_data = array(
		'story_id'     => $story_id,
		'illustrator'  => sanitize_text_field( $data['illustrator'] ?? '' ),
		'book_format'  => sanitize_text_field( $data['book_format'] ?? '' ),
		'pages'        => absint( $data['pages'] ?? 0 ),
		'illustrations'=> absint( $data['illustrations'] ?? 0 ),
		'cover'        => (bool) ( $data['cover'] ?? true ),
		'estimate'     => $data['estimate'] ?? array(),
		'status'       => $status,
		'created_at'   => current_time('mysql'),
	);

	if ( post_type_exists('print_order') ) {
		$post_id = wp_insert_post( array(
			'post_type'   => 'print_order',
			'post_status' => 'publish',
			'post_title'  => 'Print for story #' . $story_id,
			'post_author' => $user_id,
		) );
		if ( is_wp_error( $post_id ) ) {
			return array( 'error' => $post_id->get_error_message() );
		}
		if ( function_exists('update_field') ) {
			update_field( 'story_id', $story_id, $post_id );
			update_field( 'book_format', $order_data['book_format'], $post_id );
			update_field( 'pages', $order_data['pages'], $post_id );
			update_field( 'illustrations', $order_data['illustrations'], $post_id );
			update_field( 'cover', $order_data['cover'], $post_id );
			update_field( 'status', $order_data['status'], $post_id );
			update_field( 'estimate', wp_json_encode($order_data['estimate']), $post_id );
			update_field( 'illustrator', $order_data['illustrator'], $post_id );
		} else {
			update_post_meta( $post_id, 'bs_print_order', $order_data );
		}
		return array( 'id' => $post_id, 'type' => 'print_order' );
	}

	// Fallback: save on story
	$key = 'print_order_' . uniqid();
	if ( function_exists('update_field') ) {
		update_field( $key, wp_json_encode($order_data), $story_id );
	} else {
		add_post_meta( $story_id, $key, wp_json_encode($order_data) );
	}
	return array( 'id' => $key, 'type' => 'story_meta' );
}

function bs_generate_cover_for_story( int $post_id ): array {
  if ( ! $post_id || get_post_type($post_id) !== 'story' ) {
    return ['error'=>'Invalid story ID'];
  }

  // —— META & text
  $title    = get_the_title($post_id) ?: 'Bedtime Story';
  $pretitle = get_post_meta($post_id,'_bs_pretitle',true) ?: '';
  $preface  = get_post_meta($post_id,'_bs_preface',true) ?: '';
  $child    = get_post_meta($post_id,'_bs_child_name',true) ?: '';
  $parent   = get_post_meta($post_id,'_bs_parent_name',true);
  if (!$parent) { $u = get_userdata( get_post_field('post_author', $post_id) ); $parent = $u? $u->display_name : ''; }

  // —— Dimensiuni (3:4) mari pentru print decent
  $W = 2048; $H = 2730; // ~A4 @ ~180dpi, bunicel pentru copertă digitală

  // —— Culori (paleta ta)
  $C_BG   = [0xff,0xfb,0xf6];
  $C_SKY  = [0xd6,0xe7,0xfa];
  $C_PECH = [0xff,0xd9,0xd6];

  // —— Fonts: încercăm să găsim Playfair/Literata sau fallback DejaVu Sans (diacritice)
  $fonts = bs_cover_font_paths(); // vezi helper mai jos
  $fontTitle = $fonts['display'];
  $fontText  = $fonts['text'];

  if ( ! extension_loaded('gd') ) {
    return ['error'=>'GD extension not available'];
  }

  $im = imagecreatetruecolor($W,$H);
  imagesavealpha($im, true);
  $alpha = imagecolorallocatealpha($im, 0,0,0,127);
  imagefill($im, 0,0, $alpha);

  // —— Fundal gradient top->bottom între SKY și PEACH peste un albastru închis
  $dark = imagecolorallocate($im, 11, 16, 38);
  imagefilledrectangle($im, 0,0, $W,$H, $dark);

  for($y=0;$y<$H;$y++){
    $t = $y / ($H-1);
    $r = (int) round( (1-$t)*$C_SKY[0] + $t*$C_PECH[0] );
    $g = (int) round( (1-$t)*$C_SKY[1] + $t*$C_PECH[1] );
    $b = (int) round( (1-$t)*$C_SKY[2] + $t*$C_PECH[2] );
    $col = imagecolorallocatealpha($im, $r,$g,$b, 110); // translucid
    imageline($im, 0,$y, $W,$y, $col);
  }

  // —— „Lună”
  $moonCol = imagecolorallocatealpha($im, 255,255,255, 90);
  $mx = (int)($W*0.82); $my = (int)($H*0.09); $mr = 120;
  imagefilledellipse($im, $mx,$my, $mr,$mr, $moonCol);

  // —— Stele simple
  $star = imagecolorallocatealpha($im, 255,255,255, 60);
  srand($post_id);
  for($i=0;$i<120;$i++){
    $x = rand(40, $W-40); $y = rand(40, (int)($H*0.35));
    imagefilledellipse($im, $x,$y, 2,2, $star);
  }

  // —— Text (centrat)
  $white = imagecolorallocate($im, 255,255,255);
  $shadow= imagecolorallocatealpha($im, 0,0,0,80);

  $center = function($text, $y, $size, $font) use ($im,$W,$white,$shadow){
    if (!$text) return;
    $box = imagettfbbox($size, 0, $font, $text);
    $tw = $box[2]-$box[0];
    $x = (int)(($W - $tw)/2);
    // mică umbră
    imagettftext($im, $size, 0, $x+2, $y+2, $shadow, $font, $text);
    imagettftext($im, $size, 0, $x,   $y,   $white,  $font, $text);
  };

  // Pretitle
  if ($pretitle) $center($pretitle, (int)($H*0.68), 48, $fontTitle);
  // Title (mai mare)
  $titleSize = 72; // scalare dacă e foarte lung
  if (mb_strlen($title) > 28) $titleSize = 64;
  if (mb_strlen($title) > 42) $titleSize = 56;
  $center($title, (int)($H*0.76), $titleSize, $fontTitle);

  // Preface (2 rânduri max)
  if ($preface){
    $lines = bs_gd_wrap_text($preface, $fontText, 32, (int)($W*0.8));
    $y = (int)($H*0.82);
    foreach($lines as $ln){ $center($ln, $y, 32, $fontText); $y += 40; }
  }

  // Byline
  $by = '';
  if ($child || $parent) {
    $by = sprintf( __('For %s • by %s','bedtimestories'), $child ?: __('your kid','bedtimestories'), $parent ?: __('parent','bedtimestories') );
  }
  if ($by) $center($by, (int)($H*0.92), 28, $fontText);

  // —— Salvare în uploads + atașare
  $upl = wp_upload_dir();
  $dir = trailingslashit($upl['basedir']) . 'bedtimestories/covers';
  if ( ! file_exists($dir) ) wp_mkdir_p($dir);
  $file = $dir . "/story-{$post_id}.png";
  imagepng($im, $file, 6);
  imagedestroy($im);

  $url = trailingslashit($upl['baseurl']) . 'bedtimestories/covers/story-' . $post_id . '.png';

  // atașează ca media
  $att_id = bs_attach_image_to_post($file, "story-{$post_id}-cover.png", $post_id, 'Cover');
  if ($att_id && ! has_post_thumbnail($post_id)) set_post_thumbnail($post_id, $att_id);

  update_post_meta($post_id, '_bs_cover_id', $att_id);
  update_post_meta($post_id, '_bs_cover_url', $url);

  return ['ok'=>true,'id'=>$att_id,'url'=>$url,'path'=>$file];
}

/** Helper: găsește fonturi TTF potrivite (în tema ta / fallback DejaVu) */
function bs_cover_font_paths(): array {
  $base = get_stylesheet_directory() . '/resources/fonts/';
  $cands = [
    'display' => [
      $base.'PlayfairDisplay-Bold.ttf',
      $base.'PlayfairDisplay-ExtraBold.ttf',
      '/usr/share/fonts/truetype/dejavu/DejaVuSerif-Bold.ttf',
    ],
    'text' => [
      $base.'Literata-Regular.ttf',
      $base.'Inter-Regular.ttf',
      '/usr/share/fonts/truetype/dejavu/DejaVuSans.ttf',
    ],
  ];
  $pick = function($arr){
    foreach($arr as $p){ if (is_readable($p)) return $p; }
    return false;
  };
  return [
    'display' => $pick($cands['display']) ?: $pick($cands['text']),
    'text'    => $pick($cands['text']) ?: $pick($cands['display']),
  ];
}

/** Helper: împachetare text pentru GD (returnează array de linii) */
function bs_gd_wrap_text(string $text, string $font, int $size, int $maxWidth): array {
  $words = preg_split('/\s+/u', trim($text));
  $lines = []; $line='';
  foreach($words as $w){
    $try = trim($line === '' ? $w : $line.' '.$w);
    $box = imagettfbbox($size, 0, $font, $try);
    $wpx = $box[2]-$box[0];
    if ($wpx > $maxWidth && $line!==''){
      $lines[] = $line; $line = $w;
    } else {
      $line = $try;
    }
  }
  if ($line!=='') $lines[] = $line;
  return array_slice($lines,0,3);
}

/** Helper: atașare fișier imagine la media + generare metadata */
function bs_attach_image_to_post(string $path, string $filename, int $post_id, string $title='Image'){
  $filetype = wp_check_filetype( basename($filename), null );
  $attachment = array(
    'post_mime_type' => $filetype['type'] ?: 'image/png',
    'post_title'     => $title,
    'post_content'   => '',
    'post_status'    => 'inherit'
  );
  $attach_id = wp_insert_attachment( $attachment, $path, $post_id );
  if ( ! function_exists('wp_generate_attachment_metadata') ) require_once ABSPATH . 'wp-admin/includes/image.php';
  $attach_data = wp_generate_attachment_metadata( $attach_id, $path );
  wp_update_attachment_metadata( $attach_id, $attach_data );
  return $attach_id;
}


function bs_render_pdf_for_story( int $post_id, array $opts = [] ): array {
  if ( ! $post_id || get_post_type($post_id) !== 'story' ) {
    return ['error'=>'Invalid story ID'];
  }

  // — include Dompdf (drop-in)
  $autoload = get_stylesheet_directory() . '/lib/dompdf/autoload.inc.php';
  if ( ! file_exists($autoload) ) return ['error'=>'DomPDF autoload not found at lib/dompdf/autoload.inc.php'];
  require_once $autoload;

  // — options
  $size  = strtolower($opts['size'] ?? 'a4');
  $bleed = (int)($opts['bleed'] ?? 3); // mm
  $dpi   = (int)($opts['dpi']   ?? 300);

  // — meta
  $title    = get_the_title($post_id);
  $pretitle = get_post_meta($post_id,'_bs_pretitle',true);
  $preface  = get_post_meta($post_id,'_bs_preface',true);
  $child    = get_post_meta($post_id,'_bs_child_name',true);
  $parent   = get_post_meta($post_id,'_bs_parent_name',true);
  if (!$parent) { $u = get_userdata( get_post_field('post_author', $post_id) ); $parent = $u? $u->display_name : ''; }
  $moral    = get_post_meta($post_id,'moral',true);

  // — conținut HTML al poveștii
  $content_html = apply_filters('the_content', get_post_field('post_content', $post_id));

  // — cover (folosește imagine generată sau o creezi on the fly)
  $cover_meta_url  = get_post_meta($post_id,'_bs_cover_url',true);
  if ( ! $cover_meta_url ) {
    $cov = bs_generate_cover_for_story($post_id);
    if (empty($cov['ok'])) return ['error'=>'Could not generate cover: '.($cov['error']??'')];
    $cover_meta_url = $cov['url'];
  }

  // — page size în puncte (1pt = 1/72 in; 1mm = 72/25.4 ~ 2.83465 pt)
  $mm_to_pt = function($mm){ return $mm * 72 / 25.4; };
  $bleed_pt = $mm_to_pt($bleed);

  $paper = $size==='a5' ? 'A5' : 'A4';

  // — HTML pentru PDF
  $fonts_url = 'https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700;800&family=Literata:wght@400;500;600&display=swap';

  $html = '
<!doctype html>
<html><head>
<meta charset="utf-8">
<link rel="stylesheet" href="'.$fonts_url.'">
<style>
  @page { margin: '.$bleed_pt.'pt; } /* bleed ca margine */
  body { font-family: "Literata", DejaVu Sans, sans-serif; color: #0f172a; }
  h1,h2,h3 { font-family: "Playfair Display", serif; color:#0f172a; }
  .cover {
    page-break-after: always;
    position: relative; width: 100%; height: 100%;
    display:flex; align-items:center; justify-content:center;
    background: radial-gradient(70% 40% at 80% 0%, #d6e7fa 0%, #fff 60%), radial-gradient(80% 50% at 0% -10%, #ffd9d6 0%, #fff 60%);
  }
  .cover-inner { text-align:center; padding: 30pt; }
  .pretitle { font-weight:800; font-size: 16pt; margin-bottom: 4pt; }
  .title { font-weight:800; font-size: 28pt; line-height: 1.15; }
  .preface { margin-top: 8pt; font-size: 11pt; color:#334155; }
  .byline { margin-top: 10pt; font-size: 10pt; color:#475569; }
  .story { font-size: 11.5pt; line-height: 1.6; }
  .story h3 { font-size: 13pt; margin: 10pt 0 6pt; position:relative; display:inline-block; }
  .story h3:after { content:""; position:absolute; left:0; right:0; bottom:-3pt; height:2pt; background: linear-gradient(90deg,#6366f1,#22d3ee); }
  .stats { margin-top: 12pt; font-size: 9.5pt; color:#334155; }
  img.cover-img { width:100%; height:auto; border-radius: 6pt; }
</style>
</head><body>

<div class="cover">
  <div class="cover-inner">
    '.($pretitle? '<div class="pretitle">'.esc_html($pretitle).'</div>':'').'
    <div class="title">'.esc_html($title).'</div>
    '.($preface? '<div class="preface">'.nl2br(esc_html($preface)).'</div>':'').'
    <div class="byline">'.esc_html(sprintf(__('For %s • by %s','bedtimestories'), $child?:__('your kid','bedtimestories'), $parent?:__('parent','bedtimestories'))).'</div>
    <div style="margin-top:14pt;">
      <img class="cover-img" src="'.esc_url($cover_meta_url).'" alt="cover">
    </div>
  </div>
</div>

<div class="story">
'.$content_html.'
</div>

</body></html>';

  // — Dompdf
  $opt = new Dompdf\Options();
  $opt->set('isRemoteEnabled', true);  // pentru Google Fonts + imagine cover
  $opt->set('defaultFont', 'DejaVu Sans');
  $opt->set('dpi', max(96, $dpi));
  $dompdf = new Dompdf\Dompdf($opt);

  $dompdf->setPaper($paper, 'portrait');
  $dompdf->loadHtml($html, 'UTF-8');
  $dompdf->render();

  // — salvare în uploads
  $upl = wp_upload_dir();
  $dir = trailingslashit($upl['basedir']) . 'bedtimestories/pdfs';
  if ( ! file_exists($dir) ) wp_mkdir_p($dir);

  $file = $dir . "/story-{$post_id}-{$paper}-{$dpi}dpi.pdf";
  $pdf  = $dompdf->output();
  file_put_contents($file, $pdf);

  $url = trailingslashit($upl['baseurl']) . 'bedtimestories/pdfs/' . basename($file);

  // (opțional) atașezi PDF la post ca media:
  // $att_id = bs_attach_pdf_to_post($file, "story-{$post_id}.pdf", $post_id, 'Story PDF');

  return ['ok'=>true,'url'=>$url,'path'=>$file];
}

/** (opțional) atașare PDF ca media */
function bs_attach_pdf_to_post(string $path, string $filename, int $post_id, string $title='PDF'){
  $filetype = wp_check_filetype( basename($filename), null );
  $attachment = array(
    'post_mime_type' => $filetype['type'] ?: 'application/pdf',
    'post_title'     => $title,
    'post_content'   => '',
    'post_status'    => 'inherit'
  );
  $attach_id = wp_insert_attachment( $attachment, $path, $post_id );
  require_once ABSPATH . 'wp-admin/includes/image.php';
  $attach_data = wp_generate_attachment_metadata( $attach_id, $path );
  wp_update_attachment_metadata( $attach_id, $attach_data );
  return $attach_id;
}