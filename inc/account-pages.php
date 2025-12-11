<?php
// inc/account-pages.php
if (!defined('ABSPATH')) exit;

add_shortcode('bs_onboarding', function(){
    ob_start(); ?>
    <div class="max-w-3xl mx-auto p-6" x-data="{ step: 1 }">
        <h1 class="text-2xl font-semibold mb-4">Welcome to PillowPages</h1>
        <template x-if="step===1">
            <div class="space-y-3">
                <p>Tell us about your child to personalize stories.</p>
                <?php echo do_shortcode('[bs_my_child embed=1]'); ?>
                <div class="mt-4">
                    <button class="btn btn-primary" @click="step=2">Next</button>
                </div>
            </div>
        </template>
        <template x-if="step===2">
            <div class="space-y-3">
                <p>Pick your default language and preferred length.</p>
                <?php echo do_shortcode('[bs_settings embed=1]'); ?>
                <div class="mt-4 flex gap-3">
                    <button class="btn" @click="step=1">Back</button>
                    <a class="btn btn-primary" href="/stories/new/">Start your first story</a>
                </div>
            </div>
        </template>
    </div>
    <?php return ob_get_clean();
});

add_shortcode('bs_my_stories', function($atts){
    ob_start(); ?>
    <div x-data="storiesListComponent()" x-init="init()" class="max-w-4xl mx-auto p-6">
        <h2 class="text-xl font-semibold mb-4">My Stories</h2>
        <template x-if="error"><p class="text-red-600" x-text="error"></p></template>
        <template x-if="!stories.length">
            <p class="opacity-70">No stories yet.</p>
        </template>
        <ul class="space-y-3" x-show="stories.length">
            <template x-for="s in stories" :key="s.id">
                <li class="p-4 rounded border">
                    <a :href="s.link" class="font-medium" x-text="s.title"></a>
                    <div class="text-sm opacity-70" x-text="s.excerpt"></div>
                </li>
            </template>
        </ul>
    </div>
    <?php return ob_get_clean();
});

add_shortcode('bs_my_child', function($atts){
    $embed = !empty($atts['embed']);
    ob_start(); ?>
    <div x-data="{
            children: [],
            form: { name:'', age: '', sex:'unknown' },
            error:'', ok:'',
            async init(){ try{ this.children = await (window.storyNewComponent? (async()=>{ const a=storyNewComponent(); const o=a(); await o.init?.(); return o.children; })() : []); }catch(e){} },
            async add(){
                this.error=''; this.ok='';
                try{
                    const res = await fetch('/wp-json/bedtimestories/v1/children', {
                        method:'POST', credentials:'same-origin',
                        headers:{ 'Content-Type':'application/json', 'X-WP-Nonce': (window.bsRest && window.bsRest.nonce) || '' },
                        body: JSON.stringify(this.form)
                    });
                    if(!res.ok){ const t=await res.text(); throw new Error(t); }
                    const c = await res.json();
                    this.children.push(c);
                    this.ok = 'Child saved';
                    this.form = { name:'', age:'', sex:'unknown' };
                }catch(e){ this.error = e.message || 'Failed to save'; }
            }
        }"
        x-init="init()"
        class="<?php echo $embed ? '' : 'max-w-2xl mx-auto p-6'; ?>">
        <?php if(!$embed): ?><h2 class="text-xl font-semibold mb-4">My Child</h2><?php endif; ?>
        <template x-if="error"><p class="text-red-600" x-text="error"></p></template>
        <template x-if="ok"><p class="text-green-700" x-text="ok"></p></template>

        <div class="grid gap-3 mb-4">
            <input class="input" placeholder="Name" x-model="form.name">
            <div class="grid grid-cols-3 gap-3">
                <input class="input" placeholder="Age" x-model="form.age" type="number" min="1" max="12">
                <select class="input" x-model="form.sex">
                    <option value="unknown">Unknown</option>
                    <option value="boy">Boy</option>
                    <option value="girl">Girl</option>
                </select>
                <button class="btn btn-primary" @click="add">Save</button>
            </div>
        </div>

        <h3 class="font-medium mb-2">Your children</h3>
        <ul class="space-y-2">
            <template x-for="c in children" :key="c.id"><li class="p-2 rounded border">
                <span x-text="c.name"></span>
                <span class="opacity-70"> • </span>
                <span x-text="(c.age||'') + ' y'"></span>
                <span class="opacity-70"> • </span>
                <span x-text="c.sex"></span>
            </li></template>
        </ul>
    </div>
    <?php return ob_get_clean();
});

add_shortcode('bs_my_books', function(){
    ob_start(); ?>
    <div class="max-w-4xl mx-auto p-6">
        <h2 class="text-xl font-semibold mb-4">My Books</h2>
        <p class="opacity-70">Aici listezi PDF-urile generate + comenzile de print (dacă ai CPT/metadata). (skeleton)</p>
    </div>
    <?php return ob_get_clean();
});

add_shortcode('bs_settings', function($atts){
    $embed = !empty($atts['embed']);
    ob_start(); ?>
    <div x-data="{
            prefs:{ language:'', default_story_length:900 }, msg:'', err:'',
            async init(){ try{
                const r = await fetch('/wp-json/bedtimestories/v1/me/prefs',{credentials:'same-origin'}); if(r.ok){ this.prefs = await r.json(); }
            }catch(e){} },
            async save(){ this.err=''; this.msg='';
                try{
                    const r = await fetch('/wp-json/bedtimestories/v1/me/prefs',{method:'POST',credentials:'same-origin',
                        headers:{'Content-Type':'application/json','X-WP-Nonce': (window.bsRest && window.bsRest.nonce) || ''},
                        body: JSON.stringify(this.prefs)
                    });
                    if(!r.ok){ const t=await r.text(); throw new Error(t); }
                    this.msg = 'Saved';
                }catch(e){ this.err = e.message || 'Save failed'; }
            }
        }"
        x-init="init()"
        class="<?php echo $embed ? '' : 'max-w-2xl mx-auto p-6'; ?>">
        <?php if(!$embed): ?><h2 class="text-xl font-semibold mb-4">Settings</h2><?php endif; ?>

        <div class="grid gap-3">
            <label class="block">
                <span class="text-sm opacity-70">Language</span>
                <select class="input" x-model="prefs.language">
                    <option value="">(choose)</option>
                    <option value="en">English</option>
                    <option value="ro">Română</option>
                </select>
            </label>
            <label class="block">
                <span class="text-sm opacity-70">Default story length (words)</span>
                <input class="input" type="number" min="300" step="100" x-model="prefs.default_story_length">
            </label>
            <div class="flex gap-3">
                <button class="btn btn-primary" @click="save">Save</button>
                <p class="text-green-700" x-text="msg"></p>
                <p class="text-red-600" x-text="err"></p>
            </div>
        </div>
    </div>
    <?php return ob_get_clean();
});

add_shortcode('bs_usage', function(){
    ob_start(); ?>
    <div x-data="{
            usage:null, error:'',
            async init(){ try{
                const r = await fetch('/wp-json/bedtimestories/v1/me/usage',{credentials:'same-origin'});
                if(!r.ok){ const t=await r.text(); throw new Error(t); }
                this.usage = await r.json();
            }catch(e){ this.error = e.message || 'Failed to load'; } }
        }"
        x-init="init()" class="max-w-2xl mx-auto p-6">
        <h2 class="text-xl font-semibold mb-4">Usage</h2>
        <template x-if="error"><p class="text-red-600" x-text="error"></p></template>
        <template x-if="usage">
            <div class="space-y-2">
                <p><b>Plan:</b> <span x-text="usage.plan"></span></p>
                <p><b>This month:</b> <span x-text="usage.monthly.count"></span> / <span x-text="usage.monthly.limit"></span> stories</p>
                <div class="w-full bg-gray-200 rounded h-2">
                    <div class="bg-blue-600 h-2 rounded" :style="{ width: Math.min(100, Math.round((usage.monthly.count / Math.max(1,usage.monthly.limit))*100)) + '%' }"></div>
                </div>
            </div>
        </template>
    </div>
    <?php return ob_get_clean();
});
