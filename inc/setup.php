<?php
/**
 * Enqueue assets & register shortcodes
 */

if ( ! defined( 'ABSPATH' ) ) { exit; }

add_action( 'wp_enqueue_scripts', function() {

    wp_enqueue_script('alpine','https://unpkg.com/alpinejs@3.x.x/dist/cdn.min.js',[],null,true);
    // defer Alpine
    wp_script_add_data('alpine','defer',true);
    //if (function_exists('wp_script_add_data')) wp_script_add_data('alpine','defer',true);

    $asset_uri  = get_stylesheet_directory_uri() . '/resources/js/main-app.js';
    $asset_path = get_stylesheet_directory()     . '/resources/js/main-app.js';
    $version    = file_exists($asset_path) ? filemtime($asset_path) : null;

    wp_enqueue_script('bs-app', $asset_uri, ['alpine'], $version, true);
    if (function_exists('wp_script_add_data')) wp_script_add_data('bs-app','defer',true);

    // 3) Config REST (înainte de bs-app)
    wp_localize_script('bs-app','bsRest',[
        'root'  => esc_url_raw( rest_url('bedtimestories/v1/') ),
        'nonce' => wp_create_nonce('wp_rest'),
    ]);

}, 1 );


/** Shortcodes **/
add_shortcode( 'bs_story_new', function() {
	if ( ! is_user_logged_in() ) {
		return '<div class="p-6 bg-yellow-50 rounded-xl text-gray-800">' . esc_html__('Please log in to continue.', 'bedtimestories') . '</div>';
	}
	ob_start(); ?>
	<div x-data="storyNewComponent()" x-init="init()" class="max-w-3xl mx-auto p-6 space-y-6 relative text-white text-center">
		<h1 class="text-3xl font-bold font-seuss text-white"><?php esc_html_e('Generate your custom story', 'bedtimestories'); ?></h1>

		<section class="bg-night-950 p-5 rounded-2xl shadow space-y-5">
			<!-- Copil -->
			<div>
				<!-- 1 singur copil -> text -->
				<template x-if="children.length === 1">
					<p class="mb-3">
						<?php esc_html_e('The story will be generated for', 'bedtimestories'); ?>
						<b x-text="children[0].name"></b>.
						<button type="button" class="underline text-sm opacity-80 text-brand-gold mb-1 hover:opacity-100" @click="children.push({__tmp:true});">
							<?php esc_html_e('Change', 'bedtimestories'); ?>
						</button>
					</p>
				</template>

				<!-- Mai mulți / a cerut Schimbă -> select -->
				<div x-show="children.length !== 1 || children.some(c => c.__tmp)">
					<label class="block mb-2 text-xl text-brand-gold font-seuss"><?php esc_html_e('Select child', 'bedtimestories'); ?></label>
					<select class="input w-full border rounded-lg p-2 bg-night-950 border-slate-700 text-slate-400" x-model="form.child_id">
						<option value=""><?php esc_html_e('Choose...', 'bedtimestories'); ?></option>
						<template x-for="c in children" :key="c.id">
							<option :value="c.id" x-text="c.name"></option>
						</template>
					</select>
				</div>

				<!-- Hidden: age_band calculată din meta age -->
				<input type="hidden" x-model="form.age_band">
			</div>

			<!-- Limba (doar dacă nu există în prefs) + lungimea (doar dacă nu există în prefs) -->
			<div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
				<label class="block" x-show="!prefs.language">
					<span class="text-sm"><?php esc_html_e('Language', 'bedtimestories'); ?></span>
					<select x-model="form.language" class="mt-1 w-full border rounded-lg p-2">
						<option value="ro">Română</option>
						<option value="en">English</option>
						<option value="es">Español</option>
						<option value="fr">Français</option>
						<option value="de">Deutsch</option>
						<option value="it">Italiano</option>
						<option value="pt">Português</option>
					</select>
				</label>

				<label class="block" x-show="!prefs.default_story_length">
					<span class="text-sm"><?php esc_html_e('Length (words)', 'bedtimestories'); ?></span>
					<input type="range" min="600" max="3000" step="100" x-model.number="form.words" class="w-full" />
					<div class="text-sm text-gray-600" x-text="form.words + ' <?php echo esc_js(__('words', 'bedtimestories')); ?>'"></div>
				</label>
			</div>

			<!-- Morală (picker) — FIX: @click.outside pe WRAPPER, nu pe dropdown -->
			<div class="relative" @click.outside="moralOpen=false">
				<label class="block text-sm mb-1 text-brand-gold"><?php esc_html_e('What moral should the story have', 'bedtimestories'); ?></label>
				<div class="relative mt-1">
					<input
						x-model="moralQuery"
						@focus="moralOpen=true; filterMoralsNow()"
						@mousedown.stop
						@input="filterMoralsNow()"
						@keydown.arrow-down.prevent="move(1)"
						@keydown.arrow-up.prevent="move(-1)"
						@keydown.enter.prevent="chooseActive()"
						@keydown.escape="moralOpen=false"
						type="text"
						class="w-full border rounded-lg p-2 pl-4 pr-9 bg-night-950 border-slate-700 focus:border-slate-700"
                        :class="{'rounded-b-none': moralOpen}"
						placeholder="<?php echo esc_attr__('Pick a moral or type your own', 'bedtimestories'); ?>" />
					<button type="button" class="absolute right-2 top-2 opacity-60 hover:opacity-100" @click="clearMoral(); $nextTick(()=>{ moralOpen=true; })">✕</button>
				</div>

				<div x-show="moralOpen" x-transition.opacity
					 class="absolute z-30 w-full bg-night-950 rounded-xl rounded-t-none shadow-lg border border-slate-700 max-h-64 overflow-auto no-scrollbar">
					<template x-if="moralFiltered.length">
						<ul>
							<template x-for="(m,idx) in moralFiltered" :key="m.id ?? (m.label + idx)">
								<li
									@mousedown.prevent
									@click="chooseMoral(m)"
									@mouseenter="activeIndex=idx"
									class="px-3 py-2 cursor-pointer"
									:class="{'bg-slate-700': idx===activeIndex}">
									<div class="text-sm" x-text="m.label"></div>
									<div class="text-xs opacity-60" x-text="m.tags"></div>
                                </li>
							</template>
						</ul>
					</template>
					<template x-if="!moralFiltered.length">
						<div class="px-3 py-2 text-sm opacity-70"><?php esc_html_e('No matches. You can use your typed text.', 'bedtimestories'); ?></div>
					</template>
				</div>

				<!-- Hidden: moral_text (curge în payload) -->
				<input type="hidden" x-model="form.moral_text">
			</div>

			<!-- Acțiune -->
			<div class="mt-2">
				<button @click="generate()" class="px-4 py-2 bg-brand-gold text-night-950 font-seuss text-2xl font-bold rounded-lg disabled:opacity-50"
						:disabled="loading || (children.length !== 1 && !form.child_id)">
					<span x-show="!loading"><?php esc_html_e('Generate story','bedtimestories'); ?></span>
					<span x-show="loading"><?php esc_html_e('Generating…','bedtimestories'); ?></span>
				</button>
				<p class="text-sm text-red-600 mt-3" x-text="error"></p>
			</div>
		</section>

		<!-- Overlay -->
		<div x-show="overlay" x-transition.opacity class="fixed inset-0 z-50 bg-black/40 backdrop-blur-sm flex items-center justify-center">
			<div class="bg-white rounded-2xl shadow p-6 text-center space-y-3 w-[320px] text-night-950">
				<svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6 mx-auto animate-spin" fill="none" viewBox="0 0 24 24" stroke="currentColor">
					<circle cx="12" cy="12" r="10" stroke-width="4" class="opacity-20"></circle>
					<path d="M4 12a8 8 0 018-8" stroke-width="4" stroke-linecap="round"></path>
				</svg>
				<p class="text-gray-70 font-seuss text-2xl font-bold "><?php esc_html_e('We’re crafting your bedtime story…','bedtimestories'); ?></p>
				<p class="text-base text-gray-500"><?php esc_html_e('Please wait','bedtimestories'); ?></p>
			</div>
		</div>
	</div>
	<?php
	return ob_get_clean();
} );

add_shortcode( 'bs_stories', function() {
	if ( ! is_user_logged_in() ) {
		return '<div class="p-6 bg-yellow-50 rounded-xl text-gray-800">'. esc_html__('Please log in to continue.', 'bedtimestories') .'</div>';
	}
	ob_start(); ?>
	<div x-data="storiesListComponent()" class="max-w-4xl mx-auto p-6">
		<h1 class="text-2xl font-bold mb-4"><?php esc_html_e('My stories', 'bedtimestories'); ?></h1>
		<div class="grid gap-4" >
			<template x-for="s in stories" :key="s.id">
				<a :href="s.link" class="block p-4 bg-white rounded-xl shadow hover:shadow-md transition">
					<div class="flex items-center justify-between">
						<h3 class="font-semibold" x-text="s.title"></h3>
						<span class="text-sm text-gray-500" x-text="s.date"></span>
					</div>
				</a>
			</template>
		</div>
	</div>
	<?php
	return ob_get_clean();
} );

add_shortcode( 'bs_print_config', function( $atts ) {
	if ( ! is_user_logged_in() ) {
		return '<div class="p-6 bg-yellow-50 rounded-xl text-gray-800">'. esc_html__('Please log in to continue.', 'bedtimestories') .'</div>';
	}
	$story_id = isset($atts['story_id']) ? absint($atts['story_id']) : 0;
	ob_start(); ?>
	<div x-data="printConfigComponent(<?php echo (int) $story_id; ?>)" class="max-w-3xl mx-auto p-6 space-y-6">
		<h1 class="text-2xl font-bold"><?php esc_html_e('Print configuration','bedtimestories'); ?></h1>
		<div class="bg-white p-5 rounded-2xl shadow grid gap-4">
			<label class="block">
				<span class="text-sm"><?php esc_html_e('Illustrator style','bedtimestories'); ?></span>
				<input class="w-full border rounded-lg p-2" placeholder="e.g. watercolor_dreamy" x-model="form.illustrator" />
			</label>
			<label class="block">
				<span class="text-sm"><?php esc_html_e('Book format','bedtimestories'); ?></span>
				<select x-model="form.book_format" class="w-full border rounded-lg p-2">
					<option value="a5_portrait">A5 Portrait</option>
					<option value="square_150">Square 150</option>
					<option value="square_210">Square 210</option>
				</select>
			</label>
			<div class="grid grid-cols-3 gap-4">
				<label class="block">
					<span class="text-sm"><?php esc_html_e('Pages','bedtimestories'); ?></span>
					<input type="number" min="8" class="w-full border rounded-lg p-2" x-model.number="form.pages" />
				</label>
				<label class="block">
					<span class="text-sm"><?php esc_html_e('Illustrations','bedtimestories'); ?></span>
					<input type="number" min="6" class="w-full border rounded-lg p-2" x-model.number="form.illustrations" />
				</label>
				<label class="block flex items-end gap-2">
					<input type="checkbox" class="h-5 w-5" x-model="form.cover" />
					<span class="text-sm"><?php esc_html_e('Include cover','bedtimestories'); ?></span>
				</label>
			</div>
			<div class="flex items-center gap-3">
				<button @click="estimate" class="px-4 py-2 bg-gray-900 text-white rounded-lg"><?php esc_html_e('Estimate cost','bedtimestories'); ?></button>
				<div x-show="estimateResult">
					<span class="text-sm"><?php esc_html_e('Total:','bedtimestories'); ?></span>
					<strong x-text="estimateResult.total"></strong>
				</div>
			</div>
			<div>
				<button @click="placeOrder" class="px-4 py-2 bg-emerald-600 text-white rounded-lg" :disabled="!estimateResult">
					<?php esc_html_e('Place print order','bedtimestories'); ?>
				</button>
				<p class="text-sm text-red-600 mt-2" x-text="error"></p>
				<p class="text-sm text-emerald-700 mt-2" x-text="okMsg"></p>
			</div>
		</div>
	</div>
	<?php
	return ob_get_clean();
} );

add_shortcode('bs_generate_cover', function($atts){
  if (!is_user_logged_in()) return '';
  $a = shortcode_atts([
    'story_id'       => 0,
    'title_zone'     => 'top',     // top|bottom
    'byline_zone'    => 'bottom',  // top|bottom
    'title_pad_pct'  => 22,        // 8..30
    'byline_pad_pct' => 14,        // 6..25
    'size'           => '1024x1536',
    'quality'        => 'high',    // high|hd
  ], $atts);

  $story_id = (int)$a['story_id'];
  if (!$story_id) $story_id = get_the_ID();
  if (get_post_type($story_id)!=='story') return '';

  ob_start(); ?>
  <div x-data="{
      working:false, ok:false, error:'', url:'', layout:null, blocks:null,
      async go(){
        this.working=true; this.error=''; this.ok=false;
        try{
          const body = {
            story_id: <?php echo (int)$story_id; ?>,
            title_zone: '<?php echo esc_js($a['title_zone']); ?>',
            byline_zone: '<?php echo esc_js($a['byline_zone']); ?>',
            title_pad_pct: <?php echo (int)$a['title_pad_pct']; ?>,
            byline_pad_pct: <?php echo (int)$a['byline_pad_pct']; ?>,
            size: '<?php echo esc_js($a['size']); ?>',
            quality: '<?php echo esc_js($a['quality']); ?>'
          };
          const res = await fetch('<?php echo esc_url( rest_url('bedtimestories/v1/covers/generate') ); ?>', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': '<?php echo esc_js( wp_create_nonce('wp_rest') ); ?>' },
            body: JSON.stringify(body)
          });
          const j = await res.json();
          if (!res.ok || !j.ok) throw new Error(j.message || 'Generation failed');
          this.ok = true; this.url = j.cover_url;
          this.layout = j.layout || null;
          this.blocks = j.blocks || null;
          setTimeout(()=>location.reload(), 1000);
        }catch(e){ this.error = e.message || 'Error'; }
        finally{ this.working=false; }
      }
    }" class="my-4">
    <button @click="go()" class="px-4 py-2 rounded-lg bg-black text-white disabled:opacity-50" :disabled="working">
      <span x-show="!working">Generate cover</span>
      <span x-show="working">Generating…</span>
    </button>
    <span class="text-green-700 ml-3" x-show="ok">Done!</span>
    <span class="text-red-600 ml-3" x-text="error"></span>
    <template x-if="url">
      <p class="mt-2 text-sm"><a class="underline" :href="url" target="_blank">Open cover</a></p>
    </template>
  </div>
  <?php
  return ob_get_clean();
});
