// resources/js/header.js

(function () {
  const DA = window.DA_SEARCH || {
    ajax_url: '/wp-admin/admin-ajax.php',
    nonce: '',
    min_len: 2,
    limit: 5,
  };

  // --- Helpers
  const $ = (sel, ctx = document) => ctx.querySelector(sel);
  const $$ = (sel, ctx = document) => Array.from(ctx.querySelectorAll(sel));
  const on = (el, ev, fn, opts) => el && el.addEventListener(ev, fn, opts);
  const debounce = (fn, wait = 250) => {
    let t; return (...args) => { clearTimeout(t); t = setTimeout(() => fn.apply(null, args), wait); };
  };
  const show = (el) => el && el.classList.remove('hidden');
  const hide = (el) => el && el.classList.add('hidden');
  const toggle = (el, cond) => el && (cond ? show(el) : hide(el));
  const clickOutside = (target, cb) => {
    const h = (e) => {
      if (!target.contains(e.target)) { cb(); document.removeEventListener('mousedown', h); }
    };
    document.addEventListener('mousedown', h);
  };

  // --- Account dropdown
  function initAccountMenu() {
    const btn = $('#account-btn');
    const menu = $('#account-menu');
    if (!btn || !menu) return;

    on(btn, 'click', () => {
      const expanded = btn.getAttribute('aria-expanded') === 'true';
      btn.setAttribute('aria-expanded', expanded ? 'false' : 'true');
      toggle(menu, !expanded);
      if (!expanded) clickOutside(menu, () => { btn.setAttribute('aria-expanded','false'); hide(menu); });
    });

    on(document, 'keydown', (e) => {
      if (e.key === 'Escape') { hide(menu); btn.setAttribute('aria-expanded','false'); }
    });
  }

  // --- Mobile drawer
  function initMobile() {
    const btn = $('#mobile-menu-btn');
    const drawer = $('#mobile-drawer');
    if (!btn || !drawer) return;

    on(btn, 'click', () => {
      const open = !drawer.classList.contains('hidden');
      toggle(drawer, !open);
      btn.setAttribute('aria-expanded', (!open).toString());
      if (!open) clickOutside(drawer, () => { hide(drawer); btn.setAttribute('aria-expanded','false'); });
      if (open) { hide(drawer); btn.setAttribute('aria-expanded','false'); }
    });
  }

  function initMobileSearch() {
    const btnSearch = $('#mobile-search-btn');
    const drawerSearch = $('#mobile-search');
    if (!btnSearch || !drawerSearch) return;

    on(btnSearch, 'click', () => {
      const open = !drawerSearch.classList.contains('hidden');
      toggle(drawerSearch, !open);
      btnSearch.setAttribute('aria-expanded', (!open).toString());
      if (!open) clickOutside(drawerSearch, () => { hide(drawerSearch); btnSearch.setAttribute('aria-expanded','false'); });
      if (open) { hide(drawerSearch); btnSearch.setAttribute('aria-expanded','false'); }
    });
  }

  // --- Login modal
  function initLoginModal() {
    const openBtns = [$('#btn-login'), $('#btn-login-mobile')].filter(Boolean);
    const modal = $('#login-modal');
    const closeBtn = $('#login-close');
    if (!modal) return;

    const open = () => show(modal);
    const close = () => hide(modal);

    openBtns.forEach(b => on(b, 'click', open));
    on(closeBtn, 'click', close);
    on(modal, 'mousedown', (e) => { if (e.target === modal) close(); });
    on(document, 'keydown', (e) => { if (e.key === 'Escape') close(); });
  }

  // --- Search rendering
  function renderSection(title, items, type) {
    if (!items || !items.length) return '';
    const sub = (type === 'zodiac') 
      ? (it) => `<p class="mt-1 line-clamp-1 text-xs text-brand-gold">${it.meta || ''}</p>`
      : (it) => `<p class="mt-1 line-clamp-1 text-xs text-brand-gold">${it.snippet || ''}</p>`;
    const label = type === 'posts' ? 'Articles' : (type === 'keyword' ? 'Keywords' : 'Zodiac');

    return `
      <div class="${type !== 'zodiac' ? 'border-b border-white/10' : ''}">
        <p class="px-4 pt-3 text-xs uppercase tracking-[.18em] text-brand-gold">${label}</p>
        <ul class="divide-y divide-white/10">
          ${items.map(it => `
            <li>
              <a href="${it.url}" class="block px-4 py-3 hover:bg-white/5">
                <p class="text-sm text-white">${escapeHtml(it.title)}</p>
                ${sub(it)}
              </a>
            </li>
          `).join('')}
        </ul>
      </div>
    `;
  }

  function escapeHtml(s) {
    return String(s).replace(/[&<>"']/g, m => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[m]));
  }

  // --- Search core (desktop + mobile)
  function initSearch(inputSel, panelSel, resultsSel) {
    const input = $(inputSel);
    const panel = $(panelSel);
    const resultsBox = $(resultsSel);
    if (!input || !panel || !resultsBox) return;

    let highlightedIndex = -1;
    let flatItems = []; // pentru navigare cu săgeți

    const openPanel = () => show(panel);
    const closePanel = () => { hide(panel); highlightedIndex = -1; flatItems = []; };
    const clear = () => { input.value=''; hide($('#site-search-clear')); resultsBox.innerHTML=''; closePanel(); };

    const doSearch = debounce(() => {
      const q = input.value.trim();
      if (q.length < (DA.min_len || 2)) { resultsBox.innerHTML=''; closePanel(); return; }

      const url = new URL(DA.ajax_url);
      url.searchParams.set('action', 'da_global_search');
      url.searchParams.set('nonce', DA.nonce || '');
      url.searchParams.set('q', q);
      url.searchParams.set('limit', DA.limit || 5);

      resultsBox.innerHTML = `<div class="p-4 text-sm text-slate-400">Searching…</div>`;
      openPanel();

      fetch(url.toString(), { credentials: 'same-origin' })
        .then(r => r.json())
        .then(data => {
          if (!data || !data.success) throw new Error('Search failed');
          const d = data.data || { posts:[], keyword:[], zodiac:[] };
          const html = [
            renderSection('Articles', d.posts, 'posts'),
            renderSection('Keywords', d.keyword, 'keyword'),
            renderSection('Zodiac', d.zodiac, 'zodiac'),
          ].join('');

          if (!html.trim()) {
            resultsBox.innerHTML = `<div class="p-4 text-sm text-slate-400">No results.</div>`;
            flatItems = [];
            return;
          }

          resultsBox.innerHTML = html;
          flatItems = $$('#' + resultsBox.id + ' a');
          highlightedIndex = -1;
        })
        .catch(() => {
          resultsBox.innerHTML = `<div class="p-4 text-sm text-slate-400">No results.</div>`;
          flatItems = [];
        });
    }, 300);

    // events
    on(input, 'input', () => {
      const has = input.value.length > 0;
      toggle($('#site-search-clear'), has);
      doSearch();
    });
    on(input, 'focus', () => { if (input.value.trim().length >= (DA.min_len||2)) openPanel(); });

    // click outside
    on(document, 'mousedown', (e) => {
      if (!panel.contains(e.target) && e.target !== input) closePanel();
    });

    // clear button (doar desktop)
    if (input.id === 'site-search') {
      on($('#site-search-clear'), 'click', clear);
    }

    // keyboard navigation
    on(input, 'keydown', (e) => {
      if (panel.classList.contains('hidden')) return;
      if (!flatItems.length) return;

      if (e.key === 'ArrowDown') {
        e.preventDefault();
        highlightedIndex = Math.min(highlightedIndex + 1, flatItems.length - 1);
        updateHighlight();
      } else if (e.key === 'ArrowUp') {
        e.preventDefault();
        highlightedIndex = Math.max(highlightedIndex - 1, 0);
        updateHighlight();
      } else if (e.key === 'Enter') {
        if (highlightedIndex >= 0) {
          e.preventDefault();
          flatItems[highlightedIndex].click();
        }
      } else if (e.key === 'Escape') {
        closePanel();
      }
    });

    function updateHighlight() {
      flatItems.forEach((a, i) => {
        if (i === highlightedIndex) {
          a.classList.add('bg-white/5');
          a.scrollIntoView({ block: 'nearest' });
        } else {
          a.classList.remove('bg-white/5');
        }
      });
    }
  }

  // init all
  document.addEventListener('DOMContentLoaded', () => {
    initAccountMenu();
    initMobile();
    initMobileSearch();
    initLoginModal();
    initSearch('#site-search', '#search-panel', '#search-results');               // desktop
    initSearch('#site-search-mobile', '#search-panel-mobile', '#search-results-mobile'); // mobile
  });

  const urlParams = new URLSearchParams(window.location.search);

  document.addEventListener("DOMContentLoaded", () => {
    const header = document.getElementById("site-header");
    const accountNav = document.getElementById("accountNav");
    const stickyClass = [
      "bg-night-950/90",
      "backdrop-blur-md"
    ];
    const mobileStickyClass = [
      "bg-night-900"
    ];

    const mobileAccountNavDown = [
      "opacity-0",
      "height-0",
      "bg-transparent",
    ];
    const mobileAccountNavUp = [
      // "sticky",
      // "top-[79px]",
      "bg-night-900"
    ];

    if (urlParams.get('app') === '1') {
      window.addEventListener("scroll", () => {
        if (window.scrollY) {
          header.classList.add(...mobileStickyClass);
        } else {
          header.classList.remove(...mobileStickyClass);
          accountNav.classList.remove(...mobileAccountNavUp);
        }
        
        if (typeof window._prevScrollY === 'undefined') window._prevScrollY = window.scrollY;

        // if (window.scrollY > window._prevScrollY) {
        //   // Scrolling down: hide menu with animation
        //   accountNav.classList.add(...mobileAccountNavDown);
        //   accountNav.classList.remove(...mobileAccountNavUp);
        //   accountNav.style.transition = 'transform 0.3s cubic-bezier(0.4,0,0.2,1), opacity 0.52s';
        //   accountNav.style.transform = 'translateY(-100%)';
        //   accountNav.style.opacity = '0';
        // } else if (window.scrollY < (window._prevScrollY + 80)) {
        //   // Scrolling up: show menu with animation
        //   accountNav.style.transition = 'transform 0.3s cubic-bezier(0.4,0,0.2,1), opacity 0.52s';
        //   accountNav.style.transform = 'translateY(0)';
        //   accountNav.style.opacity = '1';
        //   accountNav.classList.remove(...mobileAccountNavDown);
        //   accountNav.classList.add(...mobileAccountNavUp);
        // }
        // window._prevScrollY = window.scrollY;
        if (window.scrollY) {
          accountNav.classList.add(...mobileAccountNavUp);
        }
      });
    } else {
      window.addEventListener("scroll", () => {
        if (window.scrollY > 50) {
          header.classList.add(...stickyClass);
        } else {
          header.classList.remove(...stickyClass);
        }
      });
    }

    if (urlParams.get('app') === '1') {
      const thisPageName = document.getElementById('thispagename').textContent;
      window.addEventListener('beforeunload', () => {
        sessionStorage.setItem('da_prev_title', thisPageName);
      });

      // write a condition that sessionStorage.getItem('da_prev_title') is not null
      if (sessionStorage.getItem('da_prev_title') !== null) {
        const prevTitle = sessionStorage.getItem('da_prev_title');
        if (prevTitle) {
          document.getElementById('prev-page-title').textContent = prevTitle;
        }
      } else {
        prevTitle = 'Back';
      }    
    }
    
  });

})();
