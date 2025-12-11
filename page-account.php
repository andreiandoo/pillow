<?php
/**
 * Template Name: Account (Bedtime Stories)
 */
if (!defined('ABSPATH')) exit;

if (!is_user_logged_in()){
  get_header(); ?>
  <main class="container mx-auto my-16">
    <div class="max-w-xl mx-auto bg-yellow-50 border border-yellow-200 rounded-2xl p-6 text-center">
      <h1 class="text-2xl font-bold mb-2"><?php esc_html_e('Please log in to continue.','bedtimestories'); ?></h1>
      <p class="text-gray-700"><?php esc_html_e('You need an account to view this page.','bedtimestories'); ?></p>
    </div>
  </main>
  <?php get_footer(); exit;
}

global $wp;
$req = isset($wp->request) ? trim($wp->request, '/') : '';
// expected paths: me/{section}/
$parts   = explode('/', $req);
$section = isset($parts[1]) ? $parts[1] : 'stories';
$allowed = ['stories','children','books','settings','usage','subscription','orders'];
$section = in_array($section, $allowed, true) ? $section : 'stories';

// REST config
$rest_root = esc_url( rest_url('bedtimestories/v1/') );
$nonce     = esc_js( wp_create_nonce('wp_rest') );

// base pentru link-uri story în subdirectorul cerut
$stories_base = trailingslashit( home_url('/web/pillowpages/') );

?>
<?php get_header(); ?>
<main class="container mx-auto my-8">
  <div
    x-data="meApp('<?php echo esc_js($section); ?>')"
    x-init="init()"
    class="md:grid md:grid-cols-12 md:gap-6">

    <!-- Left Menu -->
    <aside class="md:col-span-3 lg:col-span-3 mb-6 md:mb-0">
      <div class="sticky top-6 bg-white/70 backdrop-blur border rounded-2xl shadow-sm overflow-hidden">
        <div class="p-4 border-b">
          <div class="flex items-center justify-between">
            <div>
              <div class="text-xs uppercase tracking-wide text-gray-500"><?php esc_html_e('Your plan','bedtimestories'); ?></div>
              <div class="mt-1 font-semibold" x-text="(summary.tier||'free').toUpperCase()"></div>
            </div>
            <a href="/pricing" class="text-xs px-2 py-1 rounded-lg bg-black text-white"><?php esc_html_e('Upgrade','bedtimestories'); ?></a>
          </div>
          <div class="mt-3 text-xs text-gray-600">
            <span class="mr-3"><?php esc_html_e('Stories','bedtimestories'); ?>: <b x-text="summary.stats?.stories||0"></b></span>
            <span class="mr-3"><?php esc_html_e('Books','bedtimestories'); ?>: <b x-text="summary.stats?.books||0"></b></span>
            <span><?php esc_html_e('Children','bedtimestories'); ?>: <b x-text="summary.stats?.children||0"></b></span>
          </div>
        </div>

        <nav class="p-2">
          <?php
          $items = [
            'stories'      => __('My Stories','bedtimestories'),
            'children'     => __('My child','bedtimestories'),
            'books'        => __('My books','bedtimestories'),
            'subscription' => __('Subscription','bedtimestories'),
            'orders'       => __('Orders','bedtimestories'),
            'settings'     => __('Settings','bedtimestories'),
            'usage'        => __('Usage','bedtimestories'),
          ];
          foreach($items as $slug=>$label){
            $href = esc_url( home_url( '/me/'.$slug.'/' ) );
            $active = $slug === $section ? 'bg-gray-900 text-white' : 'hover:bg-gray-100';
            echo '<a href="'.$href.'" class="flex items-center gap-2 px-3 py-2 rounded-lg '.$active.'">';
            echo '<span class="text-sm">'.$label.'</span>';
            echo '</a>';
          }
          ?>
        </nav>
      </div>
    </aside>

    <!-- Right Content -->
    <section class="md:col-span-9 lg:col-span-9 space-y-6">
      <!-- Header -->
      <div class="flex items-center justify-between">
        <h1 class="text-2xl font-bold" x-text="pageTitle"></h1>
        <div class="flex items-center gap-2">
          <template x-if="section==='stories'">
            <a href="<?php echo esc_url( $stories_base . 'stories/new/' ); ?>" class="px-3 py-2 rounded-lg bg-black text-white text-sm">
              <?php esc_html_e('New story','bedtimestories'); ?>
            </a>
          </template>
          <template x-if="section==='children'">
            <button @click="child.openNew()" class="px-3 py-2 rounded-lg bg-black text-white text-sm"><?php esc_html_e('Add child','bedtimestories'); ?></button>
          </template>
        </div>
      </div>

      <!-- STORIES -->
      <template x-if="section==='stories'">
        <div class="bg-white rounded-2xl shadow-sm border">
          <div class="p-4 border-b">
            <!-- input with icon -->
            <div class="relative">
              <svg class="absolute left-3 top-1/2 -translate-y-1/2 w-5 h-5 pointer-events-none" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-width="1.5" d="M21 21l-4.35-4.35m1.1-5.4a6.5 6.5 0 11-13 0 6.5 6.5 0 0113 0z"/>
              </svg>
              <input
                type="search"
                class="w-full border rounded-xl pl-10 pr-3 py-2 focus:ring-2 focus:ring-black/10 focus:border-black/20"
                placeholder="<?php echo esc_attr__('Search your stories…','bedtimestories'); ?>"
                x-model="stories.query"
                @input.debounce.250ms="stories.filter()">
            </div>
          </div>

          <div class="p-4">
            <!-- skeletons while loading -->
            <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-4" x-show="stories.loading">
              <template x-for="i in 6" :key="i">
                <div class="border rounded-xl p-3 animate-pulse">
                  <div class="w-full aspect-[16/10] bg-gray-200 rounded-md mb-2"></div>
                  <div class="h-4 bg-gray-200 rounded w-3/4 mb-2"></div>
                  <div class="h-3 bg-gray-200 rounded w-1/2"></div>
                </div>
              </template>
            </div>

            <template x-if="!stories.loading && !stories.items.length && stories.hydrated">
              <p class="text-sm text-gray-600"><?php esc_html_e('No stories yet. Start by creating a new one!','bedtimestories'); ?></p>
            </template>

            <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-4" x-show="!stories.loading">
              <template x-for="s in stories.filtered" :key="s.id">
                <a :href="s.link" class="block border rounded-xl p-3 hover:shadow overflow-hidden">
                  <img :src="s.thumb || 'https://placehold.co/640x400?text=Story+Cover'" alt="" class="w-full aspect-[16/10] object-cover rounded-md mb-2">
                  <div class="text-sm font-semibold line-clamp-2" x-text="s.title"></div>
                  <div class="text-xs text-gray-500 mt-1" x-text="s.date + ' • ' + (s.status)"></div>
                </a>
              </template>
            </div>

            <div class="mt-4 flex items-center justify-between" x-show="stories.pages>1 && !stories.loading">
              <button class="px-3 py-1 rounded border" :disabled="stories.page<=1" @click="stories.load(stories.page-1)">&larr; <?php esc_html_e('Prev','bedtimestories'); ?></button>
              <div class="text-sm"><?php esc_html_e('Page','bedtimestories'); ?> <b x-text="stories.page"></b> / <span x-text="stories.pages"></span></div>
              <button class="px-3 py-1 rounded border" :disabled="stories.page>=stories.pages" @click="stories.load(stories.page+1)"><?php esc_html_e('Next','bedtimestories'); ?> &rarr;</button>
            </div>
          </div>
        </div>
      </template>

      <!-- CHILDREN -->
      <template x-if="section==='children'">
        <div class="bg-white rounded-2xl shadow-sm border">
          <div class="p-4">
            <!-- skeletons -->
            <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-4" x-show="child.loading">
              <template x-for="i in 6" :key="i">
                <div class="border rounded-xl p-3 animate-pulse">
                  <div class="h-4 bg-gray-200 rounded w-2/3 mb-2"></div>
                  <div class="h-3 bg-gray-200 rounded w-1/2"></div>
                </div>
              </template>
            </div>

            <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-4" x-show="!child.loading">
              <template x-for="c in child.items" :key="c.id">
                <div class="border rounded-xl p-3">
                  <div class="flex items-start justify-between">
                    <div class="min-w-0">
                      <div class="font-semibold truncate" x-text="c.name"></div>
                      <div class="text-xs text-gray-500 mt-1">
                        <?php esc_html_e('Age','bedtimestories'); ?>:
                        <span x-text="c.age ?? '—'"></span> •
                        <?php esc_html_e('Sex','bedtimestories'); ?>:
                        <span x-text="c.sex || 'unknown'"></span>
                      </div>
                      <div class="mt-1 text-xs">
                        <template x-if="(c.interests||[]).length">
                          <div class="flex flex-wrap gap-1">
                            <template x-for="tag in c.interests">
                              <span class="px-2 py-0.5 rounded-full bg-gray-100 border text-gray-700" x-text="tag"></span>
                            </template>
                          </div>
                        </template>
                      </div>
                    </div>
                    <div class="flex gap-2 shrink-0">
                      <button class="text-xs px-2 py-1 rounded bg-gray-100" @click="child.openEdit(c)"><?php esc_html_e('Edit','bedtimestories'); ?></button>
                      <button class="text-xs px-2 py-1 rounded bg-red-600 text-white" @click="child.remove(c)"><?php esc_html_e('Delete','bedtimestories'); ?></button>
                    </div>
                  </div>
                </div>
              </template>
            </div>

            <template x-if="!child.loading && !child.items.length && child.hydrated">
              <p class="text-sm text-gray-600"><?php esc_html_e('No children added yet. Use “Add child”.','bedtimestories'); ?></p>
            </template>
          </div>
        </div>
      </template>

      <!-- BOOKS -->
      <template x-if="section==='books'">
        <div class="bg-white rounded-2xl shadow-sm border p-4">
          <template x-if="!caps.includes('books.view') && !caps.includes('books.view-lite')">
            <div class="p-6 bg-yellow-50 border rounded-xl">
              <p class="font-medium"><?php esc_html_e('This feature is not available on your plan.','bedtimestories'); ?></p>
              <p class="text-sm mt-1"><?php esc_html_e('Upgrade to Dreamer or Collector to access books, custom covers and printing.','bedtimestories'); ?></p>
              <a href="/pricing" class="inline-block mt-3 px-3 py-2 rounded-lg bg-black text-white text-sm"><?php esc_html_e('See plans','bedtimestories'); ?></a>
            </div>
          </template>

          <template x-if="caps.includes('books.view') || caps.includes('books.view-lite')">
            <div>
              <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-4" x-show="!books.loading">
                <template x-for="b in books.items" :key="b.id">
                  <a :href="b.link" class="block border rounded-xl p-3 hover:shadow">
                    <img :src="b.cover||'https://placehold.co/400x560?text=Cover'" class="w-full rounded-lg mb-2" alt="">
                    <div class="font-semibold line-clamp-2" x-text="b.title"></div>
                    <div class="text-xs text-gray-500 mt-1" x-text="b.date + ' • ' + b.status"></div>
                  </a>
                </template>
              </div>
              <template x-if="!books.loading && !books.items.length">
                <p class="text-sm text-gray-600"><?php esc_html_e('No books yet. Generate a story, then add a cover to create a book.','bedtimestories'); ?></p>
              </template>
              <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-4" x-show="books.loading">
                <template x-for="i in 6" :key="i">
                  <div class="border rounded-xl p-3 animate-pulse">
                    <div class="w-full aspect-[4/5] bg-gray-200 rounded-lg mb-2"></div>
                    <div class="h-4 bg-gray-200 rounded w-3/4 mb-2"></div>
                    <div class="h-3 bg-gray-200 rounded w-1/2"></div>
                  </div>
                </template>
              </div>
            </div>
          </template>
        </div>
      </template>

      <!-- SUBSCRIPTION -->
      <template x-if="section==='subscription'">
        <div class="bg-white rounded-2xl shadow-sm border p-4 space-y-6">
          <div class="flex items-center justify-between">
            <div>
              <div class="text-xs uppercase tracking-wide text-gray-500"><?php esc_html_e('Current plan','bedtimestories'); ?></div>
              <div class="text-xl font-bold mt-1" x-text="subscription.current.name || (summary.tier||'free').toUpperCase()"></div>
              <div class="text-xs text-gray-500 mt-1" x-text="subscription.current.renews ? ('Renews on ' + subscription.current.renews) : ''"></div>
            </div>
            <div class="flex gap-2">
              <button class="px-3 py-2 rounded-lg border" @click="subscription.managePortal()"><?php esc_html_e('Manage billing','bedtimestories'); ?></button>
              <a href="/pricing" class="px-3 py-2 rounded-lg bg-black text-white"><?php esc_html_e('Change plan','bedtimestories'); ?></a>
            </div>
          </div>

          <div>
            <h3 class="text-sm font-semibold mb-2"><?php esc_html_e('Invoices & Charges','bedtimestories'); ?></h3>
            <div class="overflow-x-auto">
              <table class="min-w-full text-sm border rounded-xl overflow-hidden">
                <thead class="bg-gray-50">
                  <tr class="text-left">
                    <th class="p-2 border-b"><?php esc_html_e('Date','bedtimestories'); ?></th>
                    <th class="p-2 border-b"><?php esc_html_e('Description','bedtimestories'); ?></th>
                    <th class="p-2 border-b"><?php esc_html_e('Amount','bedtimestories'); ?></th>
                    <th class="p-2 border-b"><?php esc_html_e('Status','bedtimestories'); ?></th>
                    <th class="p-2 border-b"><?php esc_html_e('Receipt','bedtimestories'); ?></th>
                  </tr>
                </thead>
                <tbody>
                  <template x-for="inv in subscription.invoices" :key="inv.id">
                    <tr class="border-b last:border-0">
                      <td class="p-2" x-text="inv.date"></td>
                      <td class="p-2" x-text="inv.desc || 'Subscription charge' "></td>
                      <td class="p-2" x-text="inv.amount"></td>
                      <td class="p-2">
                        <span class="px-2 py-0.5 rounded text-xs"
                              :class="{'bg-emerald-100 text-emerald-800':inv.status==='paid','bg-yellow-100 text-yellow-800':inv.status==='pending','bg-red-100 text-red-800':inv.status==='failed'}"
                              x-text="inv.status"></span>
                      </td>
                      <td class="p-2">
                        <a class="underline" target="_blank" :href="inv.receipt_url || '#'"><?php esc_html_e('View','bedtimestories'); ?></a>
                      </td>
                    </tr>
                  </template>
                  <tr x-show="!subscription.invoices.length">
                    <td class="p-2 text-gray-500" colspan="5"><?php esc_html_e('No invoices yet.','bedtimestories'); ?></td>
                  </tr>
                </tbody>
              </table>
            </div>
          </div>

        </div>
      </template>

      <!-- ORDERS -->
      <template x-if="section==='orders'">
        <div class="bg-white rounded-2xl shadow-sm border p-4 space-y-4">
          <div class="flex items-center justify-between">
            <h3 class="text-lg font-semibold"><?php esc_html_e('Your orders','bedtimestories'); ?></h3>
            <a href="/books" class="text-sm underline"><?php esc_html_e('Create a book','bedtimestories'); ?></a>
          </div>
          <div class="overflow-x-auto">
            <table class="min-w-full text-sm border rounded-xl overflow-hidden">
              <thead class="bg-gray-50">
                <tr class="text-left">
                  <th class="p-2 border-b"><?php esc_html_e('Order','bedtimestories'); ?></th>
                  <th class="p-2 border-b"><?php esc_html_e('Item','bedtimestories'); ?></th>
                  <th class="p-2 border-b"><?php esc_html_e('Date','bedtimestories'); ?></th>
                  <th class="p-2 border-b"><?php esc_html_e('Status','bedtimestories'); ?></th>
                  <th class="p-2 border-b"><?php esc_html_e('Total','bedtimestories'); ?></th>
                  <th class="p-2 border-b"><?php esc_html_e('Actions','bedtimestories'); ?></th>
                </tr>
              </thead>
              <tbody>
                <template x-for="o in orders.items" :key="o.id">
                  <tr class="border-b last:border-0">
                    <td class="p-2 font-medium" x-text="'#'+o.number"></td>
                    <td class="p-2">
                      <div class="flex items-center gap-2">
                        <img :src="o.thumb || 'https://placehold.co/80x110?text=Book'" class="h-14 w-auto rounded border">
                        <div>
                          <div class="font-medium line-clamp-1" x-text="o.title || 'Custom book'"></div>
                          <div class="text-xs text-gray-500" x-text="o.subtitle || ''"></div>
                        </div>
                      </div>
                    </td>
                    <td class="p-2" x-text="o.date"></td>
                    <td class="p-2">
                      <span class="px-2 py-0.5 rounded text-xs"
                            :class="{'bg-sky-100 text-sky-800':o.status==='processing','bg-emerald-100 text-emerald-800':o.status==='completed','bg-yellow-100 text-yellow-800':o.status==='pending','bg-red-100 text-red-800':o.status==='cancelled'}"
                            x-text="o.status"></span>
                    </td>
                    <td class="p-2" x-text="o.total"></td>
                    <td class="p-2">
                      <a class="underline" :href="o.link || '#'" target="_blank"><?php esc_html_e('View','bedtimestories'); ?></a>
                    </td>
                  </tr>
                </template>
                <tr x-show="!orders.items.length">
                  <td class="p-2 text-gray-500" colspan="6"><?php esc_html_e('No orders yet.','bedtimestories'); ?></td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>
      </template>

      <!-- SETTINGS -->
      <template x-if="section==='settings'">
        <div class="bg-white rounded-2xl shadow-sm border p-4 max-w-2xl">
          <div class="grid md:grid-cols-2 gap-4">
            <div>
              <label class="block text-sm mb-1"><?php esc_html_e('First name','bedtimestories'); ?></label>
              <input class="w-full border rounded-lg p-2" x-model="profile.first_name">
            </div>
            <div>
              <label class="block text-sm mb-1"><?php esc_html_e('Last name','bedtimestories'); ?></label>
              <input class="w-full border rounded-lg p-2" x-model="profile.last_name">
            </div>
            <div class="md:col-span-2">
              <label class="block text-sm mb-1"><?php esc_html_e('Email','bedtimestories'); ?></label>
              <input class="w-full border rounded-lg p-2" type="email" x-model="profile.email">
            </div>
            <div>
              <label class="block text-sm mb-1"><?php esc_html_e('Phone','bedtimestories'); ?></label>
              <input class="w-full border rounded-lg p-2" x-model="profile.phone">
            </div>
            <div>
              <label class="block text-sm mb-1"><?php esc_html_e('Country','bedtimestories'); ?></label>
              <input class="w-full border rounded-lg p-2" x-model="profile.country">
            </div>
            <div>
              <label class="block text-sm mb-1"><?php esc_html_e('County/State','bedtimestories'); ?></label>
              <input class="w-full border rounded-lg p-2" x-model="profile.region">
            </div>
            <div>
              <label class="block text-sm mb-1"><?php esc_html_e('City','bedtimestories'); ?></label>
              <input class="w-full border rounded-lg p-2" x-model="profile.city">
            </div>
            <div class="md:col-span-2">
              <label class="block text-sm mb-1"><?php esc_html_e('Address','bedtimestories'); ?></label>
              <input class="w-full border rounded-lg p-2" x-model="profile.address">
            </div>
            <div>
              <label class="block text-sm mb-1"><?php esc_html_e('Preferred language','bedtimestories'); ?></label>
              <select class="w-full border rounded-lg p-2" x-model="profile.language">
                <option value=""><?php esc_html_e('System default','bedtimestories'); ?></option>
                <option value="ro">Română</option>
                <option value="en">English</option>
                <option value="es">Español</option>
                <option value="fr">Français</option>
                <option value="de">Deutsch</option>
                <option value="it">Italiano</option>
                <option value="pt">Português</option>
              </select>
            </div>
            <div>
              <label class="block text-sm mb-1"><?php esc_html_e('Default story length (words)','bedtimestories'); ?></label>
              <input type="range" min="600" max="3000" step="100" x-model.number="profile.default_story_length" class="w-full">
              <div class="text-xs text-gray-600 mt-1"><span x-text="profile.default_story_length||900"></span> <?php esc_html_e('words','bedtimestories'); ?></div>
            </div>
          </div>

          <div class="mt-6">
            <button @click="saveProfile" class="px-4 py-2 rounded-lg bg-black text-white" :disabled="savingProfile">
              <span x-show="!savingProfile"><?php esc_html_e('Save profile','bedtimestories'); ?></span>
              <span x-show="savingProfile"><?php esc_html_e('Saving…','bedtimestories'); ?></span>
            </button>
            <span class="text-green-700 text-sm ml-2" x-show="savedProfile"><?php esc_html_e('Saved','bedtimestories'); ?></span>
          </div>

          <hr class="my-6">

          <!-- Password -->
          <div class="grid md:grid-cols-2 gap-4">
            <div>
              <label class="block text-sm mb-1"><?php esc_html_e('New password','bedtimestories'); ?></label>
              <input class="w-full border rounded-lg p-2" type="password" x-model="password.new" @input="password.check()">
              <div class="mt-1 h-1.5 bg-gray-200 rounded-full overflow-hidden">
                <div class="h-full transition-all"
                     :class="password.meter.cls"
                     :style="{width: password.meter.pct + '%'}"></div>
              </div>
              <div class="text-xs mt-1" :class="password.meter.textCls" x-text="password.meter.label"></div>
            </div>
            <div>
              <label class="block text-sm mb-1"><?php esc_html_e('Confirm new password','bedtimestories'); ?></label>
              <input class="w-full border rounded-lg p-2" type="password" x-model="password.confirm">
              <div class="text-xs mt-1" :class="{'text-red-600': !password.match(), 'text-emerald-700': password.match()}">
                <span x-text="password.match() ? '<?php echo esc_js(__('Passwords match','bedtimestories')); ?>' : '<?php echo esc_js(__('Passwords do not match','bedtimestories')); ?>'"></span>
              </div>
            </div>
          </div>
          <div class="mt-3">
            <button class="px-4 py-2 rounded-lg border" @click="password.change()" :disabled="password.busy || !password.valid()">
              <span x-show="!password.busy"><?php esc_html_e('Change password','bedtimestories'); ?></span>
              <span x-show="password.busy"><?php esc_html_e('Working…','bedtimestories'); ?></span>
            </button>
            <span class="text-green-700 text-sm ml-2" x-show="password.ok"><?php esc_html_e('Password updated','bedtimestories'); ?></span>
            <span class="text-red-600 text-sm ml-2" x-text="password.err"></span>
          </div>

          <hr class="my-6">

          <!-- Danger zone -->
          <div class="bg-red-50 border border-red-200 rounded-xl p-4">
            <h3 class="font-semibold text-red-800"><?php esc_html_e('Delete account','bedtimestories'); ?></h3>
            <p class="text-sm text-red-700 mt-1"><?php esc_html_e('This action is irreversible. Type DELETE to confirm.','bedtimestories'); ?></p>
            <div class="mt-3 flex items-center gap-2">
              <input class="border rounded-lg p-2" placeholder="DELETE" x-model="danger.confirm">
              <button class="px-3 py-2 rounded-lg bg-red-600 text-white disabled:opacity-50"
                      :disabled="danger.confirm!=='DELETE' || danger.busy"
                      @click="danger.remove()">
                <span x-show="!danger.busy"><?php esc_html_e('Delete my account','bedtimestories'); ?></span>
                <span x-show="danger.busy"><?php esc_html_e('Deleting…','bedtimestories'); ?></span>
              </button>
              <span class="text-red-700 text-sm ml-2" x-text="danger.err"></span>
            </div>
          </div>
        </div>
      </template>

      <!-- USAGE -->
      <template x-if="section==='usage'">
        <div class="bg-white rounded-2xl shadow-sm border p-4">
          <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="border rounded-xl p-4">
              <div class="text-xs uppercase tracking-wide text-gray-500"><?php esc_html_e('Plan allowance','bedtimestories'); ?></div>
              <div class="mt-1 text-2xl font-bold" x-text="(usage.plan?.stories_allowed||0) + ' <?php echo esc_js(__('stories','bedtimestories')); ?>'"></div>
            </div>
            <div class="border rounded-xl p-4">
              <div class="text-xs uppercase tracking-wide text-gray-500"><?php esc_html_e('Stories used','bedtimestories'); ?></div>
              <div class="mt-1 text-2xl font-bold" x-text="usage.plan?.stories_used||0"></div>
            </div>
            <div class="border rounded-xl p-4">
              <div class="text-xs uppercase tracking-wide text-gray-500"><?php esc_html_e('With covers','bedtimestories'); ?></div>
              <div class="mt-1 text-2xl font-bold" x-text="usage.plan?.covers_count||0"></div>
            </div>
            <div class="border rounded-xl p-4">
              <div class="text-xs uppercase tracking-wide text-gray-500"><?php esc_html_e('Illustrated','bedtimestories'); ?></div>
              <div class="mt-1 text-2xl font-bold" x-text="usage.plan?.illustrated_count||0"></div>
            </div>
          </div>

          <div class="mt-6">
            <h3 class="text-sm font-semibold mb-2"><?php esc_html_e('Daily usage','bedtimestories'); ?></h3>
            <!-- container cu înălțime fixă -->
            <div class="w-full" style="height:320px;">
              <canvas id="usageChart" class="w-full h-full"></canvas>
            </div>
            <p class="text-xs text-gray-500 mt-2"><?php esc_html_e('Chart shows stories generated per day (last 30 days).','bedtimestories'); ?></p>
          </div>
        </div>
      </template>

      <!-- Modal Add/Edit Child -->
      <div x-show="child.modalOpen" x-transition.opacity class="fixed inset-0 z-50 bg-black/40 backdrop-blur-sm flex items-center justify-center">
        <div class="bg-white rounded-2xl shadow p-6 w-[560px]" @keydown.escape.window="child.close()">
          <h3 class="text-lg font-semibold" x-text="child.editId ? '<?php echo esc_js(__('Edit child','bedtimestories')); ?>' : '<?php echo esc_js(__('Add child','bedtimestories')); ?>'"></h3>
          <div class="mt-3 space-y-3">
            <div>
              <label class="text-sm"><?php esc_html_e('Name','bedtimestories'); ?></label>
              <input class="w-full border rounded-lg p-2" x-model="child.form.name">
            </div>
            <div class="grid grid-cols-3 gap-3">
              <div>
                <label class="text-sm"><?php esc_html_e('Age','bedtimestories'); ?></label>
                <input type="number" min="1" max="12" class="w-full border rounded-lg p-2" x-model.number="child.form.age">
              </div>
              <div>
                <label class="text-sm"><?php esc_html_e('Sex','bedtimestories'); ?></label>
                <select class="w-full border rounded-lg p-2" x-model="child.form.sex">
                  <option value="unknown"><?php esc_html_e('Unknown','bedtimestories'); ?></option>
                  <option value="boy"><?php esc_html_e('Boy','bedtimestories'); ?></option>
                  <option value="girl"><?php esc_html_e('Girl','bedtimestories'); ?></option>
                </select>
              </div>
              <div>
                <label class="text-sm"><?php esc_html_e('Favorite color','bedtimestories'); ?></label>
                <input class="w-full border rounded-lg p-2" x-model="child.form.favorite_color">
              </div>
            </div>

            <!-- Multiselect elegant (chips + sugestii) -->
            <div>
              <label class="text-sm"><?php esc_html_e('Interests','bedtimestories'); ?></label>
              <div class="border rounded-lg p-2">
                <!-- chips selectate -->
                <div class="flex flex-wrap gap-2 mb-2" x-show="(child.form.interests||[]).length">
                  <template x-for="(tag, i) in child.form.interests" :key="tag">
                    <span class="inline-flex items-center gap-1 px-2 py-1 rounded-full border bg-gray-50">
                      <span x-text="tag"></span>
                      <button type="button" class="text-gray-500 hover:text-black" @click="child.removeInterest(i)">
                        &times;
                      </button>
                    </span>
                  </template>
                </div>
                <!-- input pentru adăugare rapidă -->
                <input
                  x-model="child.interestInput"
                  @keydown.enter.prevent="child.addInterestFromInput()"
                  @blur="child.addInterestFromInput()"
                  placeholder="<?php echo esc_attr__('Type and press Enter…','bedtimestories'); ?>"
                  class="w-full border rounded-md p-2">
                <!-- sugestii rapide -->
                <div class="mt-2 flex flex-wrap gap-2">
                  <template x-for="s in child.interestOptions" :key="s">
                    <button type="button"
                            class="text-xs px-2 py-1 rounded-full border hover:bg-gray-100"
                            @click="child.toggleInterest(s)">
                      <span x-text="s"></span>
                    </button>
                  </template>
                </div>
              </div>
            </div>

            <div>
              <label class="text-sm"><?php esc_html_e('Notes','bedtimestories'); ?></label>
              <textarea class="w-full border rounded-lg p-2" rows="3" x-model="child.form.notes"></textarea>
            </div>
          </div>
          <div class="mt-4 flex items-center justify-end gap-2">
            <button class="px-3 py-2 rounded-lg border" @click="child.close()"><?php esc_html_e('Cancel','bedtimestories'); ?></button>
            <button class="px-3 py-2 rounded-lg bg-black text-white" @click="child.save()" :disabled="child.saving">
              <span x-show="!child.saving"><?php esc_html_e('Save','bedtimestories'); ?></span>
              <span x-show="child.saving"><?php esc_html_e('Saving…','bedtimestories'); ?></span>
            </button>
          </div>
        </div>
      </div>
    </section>
  </div>
</main>

<script>
(function loadChartJs(){
  if (window.Chart) return;
  var s=document.createElement('script'); s.src='https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js'; s.defer=true;
  document.head.appendChild(s);
})();

window.bsRest = window.bsRest || {
  root: "<?php echo esc_url( rtrim(rest_url('bedtimestories/v1/'),'/') . '/' ); ?>",
  nonce: "<?php echo esc_js( wp_create_nonce('wp_rest') ); ?>"
};

function meApp(initialSection){
  const rest = async (path, method='GET', body) => {
    const res = await fetch((window.bsRest.root + path).replace(/\/+$/,'/'), {
      method, credentials:'same-origin',
      headers: {'Content-Type':'application/json','X-WP-Nonce':window.bsRest.nonce},
      body: body ? JSON.stringify(body) : undefined
    });
    if (!res.ok){ const t = await res.text(); throw new Error(t||('HTTP '+res.status)); }
    return res.json();
  };

  const coerceArray = (v) => Array.isArray(v) ? v : (v ? String(v).split(',').map(s=>s.trim()).filter(Boolean) : []);

  return {
    section: initialSection || 'stories',
    pageTitle: '',
    caps: [],
    summary: { tier:'free', stats:{stories:0,books:0,children:0} },

    // STORIES
    stories: {
      items:[], filtered:[], query:'', page:1, pages:1, loading:false, hydrated:false,
      async load(p=1){
        this.loading = true;
        try{
          const data = await rest('me/stories?page='+p);
          this.items = (data.items||[]).map(s=>({ ...s, thumb: s.thumb || s.cover || '' }));
          this.page  = data.page||1; this.pages = data.pages||1;
          this.filter();
        } finally { this.loading=false; this.hydrated=true; }
      },
      filter(){
        const q = (this.query||'').toLowerCase();
        this.filtered = !q ? this.items : this.items.filter(i => (i.title||'').toLowerCase().includes(q));
      }
    },

    // CHILDREN
    child: {
      items:[], loading:false, hydrated:false,
      modalOpen:false, editId:0, saving:false,
      interestOptions:['dinosaurs','trains','robots','unicorns','dragons','pirates','princesses','space','cars','animals','mermaids','superheroes','fairies','knights','music','art','sports'],
      interestInput:'',
      form:{ name:'', age:5, sex:'unknown', favorite_color:'', interests:[], notes:'' },

      async refresh(){
        this.loading=true;
        try{
          const rows = await rest('children');
          // mapare la schema UI
          this.items = (rows||[]).map(r => ({
            id:   r.id,
            name: r.child_name || r.name || '',
            age:  (r.child_age !== undefined ? parseInt(r.child_age,10) : (r.age ?? null)),
            sex:  r.child_sex || r.sex || 'unknown',
            favorite_color: r.favorite_color || r.meta?.favorite_color || '',
            interests: coerceArray(r.child_interests || r.interests || []),
            notes: r.notes || r.meta?.notes || ''
          }));
        } finally { this.loading=false; this.hydrated=true; }
      },

      openNew(){
        this.editId=0;
        this.form={name:'',age:5,sex:'unknown',favorite_color:'',interests:[],notes:''};
        this.interestInput='';
        this.modalOpen=true;
      },

      openEdit(c){
        this.editId = c.id;
        this.form = {
          name: c.name||'',
          age:  (c.age ?? 5),
          sex:  c.sex || 'unknown',
          favorite_color: c.favorite_color || '',
          interests: Array.isArray(c.interests) ? [...c.interests] : coerceArray(c.interests),
          notes: c.notes || ''
        };
        this.interestInput='';
        this.modalOpen=true;
      },

      close(){ this.modalOpen=false; },

      addInterestFromInput(){
        const raw = (this.interestInput||'').trim();
        if (!raw) return;
        const parts = raw.split(',').map(s=>s.trim()).filter(Boolean);
        parts.forEach(p => { if (!this.form.interests.includes(p)) this.form.interests.push(p); });
        this.interestInput='';
      },
      toggleInterest(tag){
        const i = this.form.interests.indexOf(tag);
        if (i===-1) this.form.interests.push(tag); else this.form.interests.splice(i,1);
      },
      removeInterest(i){ this.form.interests.splice(i,1); },

      async save(){
        // validare minimă
        if (!this.form.name){ alert('Please enter a name'); return; }
        if (!this.form.age || this.form.age<1) { alert('Please set age'); return; }

        this.saving=true;
        try{
          const payload = {
            child_name: this.form.name,
            child_age:  parseInt(this.form.age,10),
            child_sex:  this.form.sex,
            child_interests: this.form.interests, // array
            meta: {
              favorite_color: this.form.favorite_color,
              notes: this.form.notes
            }
          };
          if (this.editId){
            await rest('children/'+this.editId,'POST', payload);
          } else {
            await rest('children','POST', payload);
          }
          this.modalOpen=false;
          await this.refresh();
        } finally { this.saving=false; }
      },

      async remove(c){
        if (!confirm('Delete this child?')) return;
        await rest('children/'+c.id,'DELETE');
        await this.refresh();
      }
    },

    // BOOKS
    books: { items:[], loading:false, async load(){ this.loading=true; try{ const d=await rest('me/books'); this.items=d.items||[]; } finally{ this.loading=false; } } },

    // SUBSCRIPTION
    subscription: {
      current:{ name:'', renews:'' },
      invoices:[],
      async load(){
        try{
          const d = await rest('me/subscription');
          this.current = d.current || {};
          this.invoices = d.invoices || [];
        }catch(e){
          this.current = { name: (this.summary.tier||'free').toUpperCase(), renews: '' };
          this.invoices = [];
        }
      },
      managePortal(){
        rest('me/subscription/portal','POST',{}).then(d=>{
          if (d && d.url) window.location.href = d.url;
        }).catch(()=>{ window.location.href = '/pricing'; });
      }
    },

    // ORDERS
    orders: {
      items:[], loading:false,
      async load(){
        this.loading=true;
        try{
          const d = await rest('me/orders');
          this.items = d.items || [];
        } finally { this.loading=false; }
      }
    },

    // USAGE + chart
    usage: { month:{}, lifetime:{}, plan:{}, daily:[] },
    chart:null,
    async loadUsage(){
      const d = await rest('me/usage');
      this.usage.month = d.month || {};
      this.usage.lifetime = d.lifetime || {};
      this.usage.plan = d.plan || this.usage.plan || { stories_allowed:  (this.summary.tier==='free'?4: (this.summary.tier==='storyteller'?30: (this.summary.tier==='dreamer'?60:120))),
                                                       stories_used:      d.month?.stories_used || 0,
                                                       covers_count:      d.month?.covers_count || 0,
                                                       illustrated_count: d.month?.illustrated_count || 0 };
      this.usage.daily = Array.isArray(d.daily) ? d.daily : [];

      // redă graficul după ce se încarcă Chart.js
      const waitChart = () => new Promise(res=>{
        const i = setInterval(()=>{ if(window.Chart){ clearInterval(i); res(); } }, 30);
        setTimeout(()=>{ clearInterval(i); res(); }, 1500);
      });
      await waitChart();
      this.drawChart();
    },
    drawChart(){
      const el = document.getElementById('usageChart');
      if (!el || !window.Chart) return;

      // sortăm după dată și păstrăm ultimele 30
      const sorted = [...this.usage.daily].sort((a,b)=> (a.date<b.date?-1: a.date>b.date?1:0));
      const last30 = sorted.slice(-30);
      const labels = last30.map(i=>i.date);
      const data   = last30.map(i=>i.count||0);

      if (this.chart) { this.chart.destroy(); this.chart=null; }
      const ctx = el.getContext('2d');
      this.chart = new Chart(ctx, {
        type:'bar',
        data:{ labels, datasets:[{ label:'Stories', data }] },
        options:{
          responsive:true,
          maintainAspectRatio:false, // containerul are height fix
          scales:{ y:{ beginAtZero:true, ticks:{ precision:0 } } },
          plugins:{ legend:{ display:false } }
        }
      });
    },

    // PROFILE + PREFS
    profile: { first_name:'', last_name:'', email:'', phone:'', country:'', region:'', city:'', address:'', language:'', default_story_length:900 },
    savingProfile:false, savedProfile:false,
    async saveProfile(){
      this.savingProfile=true; this.savedProfile=false;
      try{
        await rest('me/profile','POST', this.profile);
        await rest('me/prefs','POST',{ language:this.profile.language, default_story_length:this.profile.default_story_length });
        this.savedProfile=true; setTimeout(()=>{ this.savedProfile=false; }, 1500);
      } finally { this.savingProfile=false; }
    },

    // PASSWORD
    password: {
      new:'', confirm:'', busy:false, ok:false, err:'',
      meter:{ pct:0, label:'', cls:'bg-gray-300', textCls:'text-gray-600' },
      match(){ return this.new && this.confirm && this.new===this.confirm; },
      valid(){ return this.match() && this.meter.pct>=60; },
      check(){
        const v=this.new||''; let score=0;
        if (v.length>=8) score+=25;
        if (/[A-Z]/.test(v)) score+=15;
        if (/[a-z]/.test(v)) score+=10;
        if (/\d/.test(v)) score+=15;
        if (/[^A-Za-z0-9]/.test(v)) score+=20;
        if (v.length>=12) score+=15;
        this.meter.pct = Math.min(100, score);
        if (score<40){ this.meter.label='<?php echo esc_js(__('Weak','bedtimestories')); ?>'; this.meter.cls='bg-red-500'; this.meter.textCls='text-red-600'; }
        else if (score<70){ this.meter.label='<?php echo esc_js(__('Medium','bedtimestories')); ?>'; this.meter.cls='bg-yellow-500'; this.meter.textCls='text-yellow-700'; }
        else { this.meter.label='<?php echo esc_js(__('Strong','bedtimestories')); ?>'; this.meter.cls='bg-emerald-600'; this.meter.textCls='text-emerald-700'; }
      },
      async change(){
        if (!this.valid()) return;
        this.busy=true; this.err=''; this.ok=false;
        try{
          await rest('me/password','POST',{ password:this.new });
          this.ok=true; this.new=''; this.confirm=''; this.check();
          setTimeout(()=>{ this.ok=false; }, 2000);
        } catch(e){ this.err = 'Error: ' + (e.message||''); }
        finally { this.busy=false; }
      }
    },

    // DANGER
    danger: {
      confirm:'', busy:false, err:'',
      async remove(){
        if (this.confirm!=='DELETE') return;
        this.busy=true; this.err='';
        try{
          await rest('me/delete','POST',{ confirm:'DELETE' });
          window.location.href = '/';
        }catch(e){ this.err = 'Error: ' + (e.message||''); }
        finally{ this.busy=false; }
      }
    },

    // INIT
    async init(){
      const titles = {
        stories:  '<?php echo esc_js(__('My Stories','bedtimestories')); ?>',
        children: '<?php echo esc_js(__('My child','bedtimestories')); ?>',
        books:    '<?php echo esc_js(__('My books','bedtimestories')); ?>',
        subscription:'<?php echo esc_js(__('Subscription','bedtimestories')); ?>',
        orders:   '<?php echo esc_js(__('Orders','bedtimestories')); ?>',
        settings: '<?php echo esc_js(__('Settings','bedtimestories')); ?>',
        usage:    '<?php echo esc_js(__('Usage','bedtimestories')); ?>',
      };
      this.pageTitle = titles[this.section] || 'Account';

      const sum = await rest('me/summary');
      this.summary = sum;
      this.caps = sum.caps || [];

      // profile (fallback dacă endpoint lipsește)
      try{
        const prof = await rest('me/profile');
        this.profile = Object.assign({
          first_name:'', last_name:'', email:'', phone:'', country:'', region:'', city:'', address:'',
          language: sum.prefs?.language || '', default_story_length: sum.prefs?.default_story_length || 900
        }, prof || {});
      }catch(e){
        this.profile.language = sum.prefs?.language || '';
        this.profile.default_story_length = sum.prefs?.default_story_length || 900;
      }

      // load per section
      if (this.section==='stories')   await this.stories.load(1);
      if (this.section==='children')  await this.child.refresh();
      if (this.section==='books'   && (this.caps.includes('books.view') || this.caps.includes('books.view-lite'))) await this.books.load();
      if (this.section==='subscription') await this.subscription.load();
      if (this.section==='orders')    await this.orders.load();
      if (this.section==='usage')     await this.loadUsage();
    }
  };
}
</script>

<?php get_footer('blank'); ?>
