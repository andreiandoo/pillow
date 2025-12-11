<?php
/**
 * Template Name: New Story (Bedtime Stories)
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }
get_header(); ?>
<main class="container mx-auto my-10">
	<?php echo do_shortcode('[bs_story_new]'); ?>
</main>

<script>
// 1) Config REST global (root + nonce)
window.bsRest = window.bsRest || {
  root: "<?php echo esc_url( rest_url('bedtimestories/v1/') ); ?>",
  nonce: "<?php echo esc_js( wp_create_nonce('wp_rest') ); ?>"
};

// 2) Fallback complet pentru storyNewComponent (dacă nu e deja definit în main-app.js)
(function(){
  if (window.storyNewComponent) return; // dacă e definit extern, nu suprascriem

  function restBase(){
    const base =
      (window.bsRest && window.bsRest.root) ||
      (window.wpApiSettings && (window.wpApiSettings.root + 'bedtimestories/v1/')) ||
      '/wp-json/bedtimestories/v1/';
    return String(base).replace(/\/+$/,'') + '/';
  }
  async function api(path, method='GET', body){
    const url = restBase() + String(path).replace(/^\/+/, '');
    const res = await fetch(url, {
      method,
      headers: {
        'Content-Type': 'application/json',
        'X-WP-Nonce': (window.bsRest && window.bsRest.nonce) || ''
      },
      body: body ? JSON.stringify(body) : undefined,
      credentials: 'same-origin'
    });
    if (!res.ok) {
      let txt = await res.text();
      try { const j = JSON.parse(txt); throw new Error(j.message || txt); }
      catch(e) { throw new Error(txt); }
    }
    return res.json();
  }

  function bandFromAge(age){
    const a = parseInt(age,10) || 0;
    if (a > 0 && a <= 4) return '3-4';
    if (a >= 5 && a <= 7) return '5-7';
    if (a >= 8) return '8-10';
    // fallback: dacă nu știm vârsta, mergem pe 5-7
    return '5-7';
  }

  function normalizeMorals(list){
    if (!Array.isArray(list)) return [];
    return list.map(it => {
      const label = String(it.label || it.title || it.excerpt || '').trim();
      const tags  = String(it.tags  || it.category || '').trim();
      return {
        id: it.id || it.ID || it.slug || null,
        label,
        tags
      };
    });
  }

  window.storyNewComponent = function(){
    return {
      // --- state
      children: [], // [{id, name, age, sex}]
      prefs: { language:'', default_story_length:0 }, // din /me/prefs (user meta language + length)
      morals: [],
      form:  { child_id:'', parent_name:'', language:'en', words:900, age_band:'5-7', moral_id:0, moral_text:'' },

      // --- ui
      loading:false,
      overlay:false,    // IMPORTANT: nume folosit în markup
      error:'',
      result: { link:'', excerpt:'', title:'' },

      // --- moral picker (nume sigure; evităm `open` generic)
      moralOpen:false,
      moralQuery:'',
      moralFiltered:[],
      activeIndex:-1,

      // --- moral helpers
      filterMorals(q){
        const s = String(q||'').toLowerCase().trim();
        if (!s) return this.morals.slice(0, 20);
        return this.morals
          .filter(m => (m.label||'').toLowerCase().includes(s) || (m.tags||'').toLowerCase().includes(s))
          .slice(0, 20);
      },
      filterMoralsNow(){
        this.moralFiltered = this.filterMorals(this.moralQuery);
        this.activeIndex = this.moralFiltered.length ? 0 : -1;
      },
      move(dir){
        if (!this.moralOpen) this.moralOpen = true;
        const len = this.moralFiltered.length;
        if (!len) return;
        this.activeIndex = (this.activeIndex + dir + len) % len;
      },
      chooseActive(){
        if (this.activeIndex >= 0 && this.activeIndex < this.moralFiltered.length) {
          this.chooseMoral(this.moralFiltered[this.activeIndex]);
        }
      },
      chooseMoral(m){
        this.form.moral_id   = m?.id || 0;
        this.form.moral_text = m?.label || '';
        this.moralQuery      = this.form.moral_text;
        this.moralOpen       = false;
      },
      clearMoral(){
        this.form.moral_id = 0;
        this.form.moral_text = '';
        this.moralQuery = '';
        this.filterMoralsNow();
      },

      // --- child helpers
      setAgeBandFromChild(id){
        const kid = this.children.find(c => String(c.id) === String(id));
        if (!kid) return;
        this.form.age_band = bandFromAge(kid.age);
      },

      async init(){
        try{
          // 1) children (backend trebuie să trimită DOAR copiii userului; meta = parent_user_id)
          this.children = await api('children','GET').catch(()=>[]);
          if (Array.isArray(this.children) && this.children.length === 1) {
            this.form.child_id = this.children[0]?.id || '';
            this.setAgeBandFromChild(this.form.child_id);
          }

          // watch: când se schimbă copilul, recalculăm age_band
          this.$watch('form.child_id', (id) => { if (id) this.setAgeBandFromChild(id); });

          // 2) user prefs (language + default length) — dacă există, ascundem selectorul de limbă / lungime
          const prefs = await api('me/prefs','GET').catch(()=>({}));
          if (prefs && typeof prefs === 'object') {
            this.prefs.language = prefs.language || '';
            this.prefs.default_story_length = parseInt(prefs.default_story_length || 0,10) || 0;
            if (this.prefs.language) this.form.language = this.prefs.language;
            if (this.prefs.default_story_length) this.form.words = this.prefs.default_story_length;
          }

          // 3) morals
          const rawMorals = await api('morals','GET').catch(()=>[]);
          this.morals = normalizeMorals(rawMorals);
          this.moralFiltered = this.morals.slice(0, 20);

          // 4) sincron moral_text când tastezi liber (numai dacă nu ai selectat un id)
          this.$watch('moralQuery', v => { if (!this.form.moral_id) this.form.moral_text = v || ''; });

        } catch(e){
          console.error(e);
          this.error = e.message || 'Failed to load.';
        }
      },

      async generate(){
        this.error=''; this.loading=true; this.overlay=true;
        try{
          const payload = {
            child_id:    this.form.child_id,
            parent_name: this.form.parent_name || '',
            language:    this.prefs.language || this.form.language || 'en',
            words:       this.prefs.default_story_length || this.form.words || 900,
            age_band:    this.form.age_band || '5-7', // calculat din age
            moral_id:    this.form.moral_id || 0,
            moral_text:  this.form.moral_text || this.moralQuery || ''
          };

          document.documentElement.style.overflow = 'hidden';

          const data = await api('stories/generate','POST', payload);
          if (!data.live_url) throw new Error('Missing live_url in response');
          window.location.href = data.live_url;
          return;
        }catch(e){
          console.error(e);
          this.error = e.message || 'Generation failed';
          document.documentElement.style.overflow = '';
          this.overlay=false;
        }finally{
          this.loading=false;
        }
      }
    };
  };
})();
</script>

<?php get_footer('blank'); ?>
