(function(){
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

    // ==== New Story component
    window.storyNewComponent = function(){
        return {
        // data
        children: [],
        prefs: { language: '', default_story_length: 0 },
        morals: [],
        form: { child_id:'', parent_name:'', language:'en', words:900, age_band:'5-7', moral_id:0, moral_text:'' },

        // UI flags
        loading:false,
        isOverlay:false,
        error:'',

        // Moral picker (nume noi, ca să nu lovească window.open)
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
        filter(){ // pe input
            this.moralFiltered = this.filterMorals(this.moralQuery);
            this.activeIndex = this.moralFiltered.length ? 0 : -1;
        },
        move(dir){ // săgeți
            if (!this.moralOpen) this.moralOpen = true;
            const len = this.moralFiltered.length;
            if (!len) return;
            this.activeIndex = (this.activeIndex + dir + len) % len;
        },
        chooseActive(){ // Enter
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
            this.filter();
        },

        async init(){
            try{
            // copii (doar ai userului; backend fix mai jos)
            this.children = await api('children','GET').catch(()=>[]);
            if (Array.isArray(this.children) && this.children.length === 1) {
                this.form.child_id = this.children[0]?.id || '';
            }

            // preferințe
            const prefs = await api('me/prefs','GET').catch(()=>({}));
            if (prefs && typeof prefs === 'object') {
                this.prefs.language = prefs.language || '';
                this.prefs.default_story_length = parseInt(prefs.default_story_length || 0,10) || 0;
                if (this.prefs.language) this.form.language = this.prefs.language;
                if (this.prefs.default_story_length) this.form.words = this.prefs.default_story_length;
            }

            // morals
            this.morals   = await api('morals','GET').catch(()=>[]);
            this.moralFiltered = this.morals.slice(0, 20);

            // watch: ține în sincru moral_text când tastezi liber
            this.$watch('moralQuery', v => {
                if (!this.form.moral_id) this.form.moral_text = v || '';
            });
            } catch(e){
            console.error(e); this.error = e.message || 'Failed to load.';
            }
        },

        async generate(){
            this.error=''; this.loading=true; this.isOverlay=true;
            try{
            const payload = {
                child_id: this.form.child_id,
                parent_name: this.form.parent_name || '',
                language: this.prefs.language || this.form.language || 'en',
                words: this.prefs.default_story_length || this.form.words || 900,
                age_band: this.form.age_band || ((this.form.words||900) <= 900 ? '5-7' : '8-10'),
                moral_id: this.form.moral_id || 0,
                moral_text: this.form.moral_text || this.moralQuery || ''
            };
            document.documentElement.style.overflow = 'hidden';

            const data = await api('stories/generate','POST', payload);
            if (!data.live_url) throw new Error('Missing live_url in response');
            window.location.href = data.live_url;
            return;
            }catch(e){
            console.error(e); this.error = e.message || 'Generation failed';
            this.overlay=false;
            document.documentElement.style.overflow = '';
            }finally{
            this.loading=false;
            }
        }
        };
    };

    // ==== Stories list (folosită în My Stories)
    window.storiesListComponent = function() {
        return {
            stories: [],
            error:'',
            async init(){
                try { this.stories = await api('stories','GET'); }
                catch(e){ this.error = e.message || 'Failed to load stories'; }
            }
        };
    };

    // ==== Print config
    window.printConfigComponent = function(storyId = 0) {
        return {
            form: { story_id: storyId, illustrator:'', book_format:'a5_portrait', pages:16, illustrations:8, cover:true },
            estimateResult: null,
            error:'', okMsg:'',
            async estimate(){
                this.error=''; this.okMsg='';
                try{
                    this.estimateResult = await api('print/estimate','POST',{
                        pages: this.form.pages, illustrations: this.form.illustrations, cover: this.form.cover
                    });
                }catch(e){ this.error = e.message || 'Estimate failed'; }
            },
            async placeOrder(){
                if(!this.estimateResult) return;
                this.error=''; this.okMsg='';
                try{
                    const r = await api('print/order','POST',{
                        story_id: this.form.story_id,
                        illustrator: this.form.illustrator,
                        book_format: this.form.book_format,
                        pages: this.form.pages,
                        illustrations: this.form.illustrations,
                        cover: this.form.cover,
                        estimate: this.estimateResult
                    });
                    this.okMsg = 'Order placed (' + r.type + ' / ' + (r.id || '') + ')';
                }catch(e){ this.error = e.message || 'Order failed'; }
            }
        };
    };
})();
