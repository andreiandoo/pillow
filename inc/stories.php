<?php
/**
 * Story helpers: formatting + draft/publish + per-story font pairs (Google Fonts)
 */
if ( ! defined('ABSPATH') ) exit;

/** Keep your previous formatter name if you already use it elsewhere. */
if ( ! function_exists('bs_format_story_text') ) {
  function bs_format_story_text(string $raw): string {
    $raw   = trim($raw);
    $raw   = preg_replace("/\r\n|\r/", "\n", $raw);
    $blocks= preg_split("/\n{2,}/", $raw);
    $out   = [];
    foreach ($blocks as $i=>$b){
      $b = trim($b);
      if ($b==='') continue;
      if (preg_match('/^(\xE2\x80\x94|—|-|„|")/u', $b)) { $out[] = '<p class="dialogue">'.esc_html($b).'</p>'; continue; }
      if (preg_match('/^\*{3,}$|^\*\s\*\s\*$/', $b))   { $out[] = '<hr class="scene-break" />'; continue; }
      $cls = $i===0 ? ' class="lead"' : '';
      $out[] = "<p{$cls}>".esc_html($b)."</p>";
    }
    return implode("\n", $out);
  }
}

function bs_story_create_draft(int $user_id, array $meta): array {
  $post_id = wp_insert_post([
    'post_type'   => post_type_exists('story')? 'story':'post',
    'post_status' => 'draft',
    'post_title'  => wp_strip_all_tags($meta['title'] ?? 'New Story'),
    'post_author' => $user_id,
  ], true);
  if (is_wp_error($post_id)) return ['error'=>$post_id->get_error_message()];
  foreach ($meta as $k=>$v) update_post_meta($post_id, '_bs_'.$k, $v);
  if (!empty($meta['parent_name'])) update_post_meta($post_id,'pp_author_display', sanitize_text_field($meta['parent_name']));
  // choose fonts now (deterministic by id)
  bs_story_assign_fonts($post_id);
  return ['ok'=>true,'id'=>$post_id];
}

function bs_story_publish_with_content(int $post_id, string $html): array {
  $u = wp_update_post(['ID'=>$post_id,'post_content'=>$html,'post_status'=>'publish'], true);
  if (is_wp_error($u)) return ['error'=>$u->get_error_message()];
  return ['ok'=>true,'link'=>get_permalink($post_id)];
}

/** ──────────────────────────────────────────────────────────────────────
 *  Font pairs (Google Fonts) – per story. Deterministic selection by ID.
 *  ─────────────────────────────────────────────────────────────────── */
function bs_font_pairs(): array {
  return [
    ['Playfair Display','Source Serif 4'],
    ['Fraunces','Literata'],
    ['Cormorant Garamond','EB Garamond'],
    ['Lora','Merriweather'],
    ['Alegreya','Alegreya Sans'],
    ['Crimson Pro','Work Sans'],
    ['Spectral','Noto Serif'],
    ['Bitter','Inter'],
    ['Libre Baskerville','Montserrat'],
    ['Zilla Slab','Nunito'],
  ];
}

function bs_story_assign_fonts(int $post_id): void {
  $pairs = bs_font_pairs();
  $idx = $post_id % count($pairs);
  $pair = $pairs[$idx];
  update_post_meta($post_id,'_bs_font_display',$pair[0]);
  update_post_meta($post_id,'_bs_font_text',$pair[1]);
}

/** Output <link> for Google Fonts + CSS vars, when viewing this story (live or final). */
function bs_output_story_fonts(int $post_id): void {
  $display = get_post_meta($post_id,'_bs_font_display',true) ?: 'Playfair Display';
  $text    = get_post_meta($post_id,'_bs_font_text',true)    ?: 'Literata';
  $q = function($s){ return str_replace(' ','+',$s).':ital,wght@0,400;0,600;1,400;1,600'; };
  $href = 'https://fonts.googleapis.com/css2?family='.$q($display).'&family='.$q($text).'&display=swap';
  echo '<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>';
  echo '<link rel="stylesheet" href="'.esc_url($href).'">'."\n";
  echo '<style>:root{--font-display:"'.esc_attr($display).'",serif;--font-text:"'.esc_attr($text).'",serif;}</style>'."\n";
}
