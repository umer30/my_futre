// Bina refresh navigation (Phase A, Dec 2026).
// Andar ke links (allowlist pages, IP-6.2 se zyada tar public pages) par poora reload karne ki bajaye server se wahi PHP page
// fetch karta hai aur sirf <main> + header nav badalta hai. History/back button, scroll,
// prefetch aur animated transition ke saath. Kuch bhi ghalat ho to normal navigation (fallback).
// Server/PHP logic, entitlement checks waghaira bilkul waise hi rehte hain.
(function () {
  'use strict';
  if (!window.fetch || !window.DOMParser || !history.pushState) return;
  var main = document.querySelector('main.wrap');
  if (!main) return;

  // Yeh pages bina refresh khulte hain. Jin ke <main> mein script hai, woh swap ke baad tarteeb se
  // chalte hain (IP-6.2). Login/register/checkout/support/downloads hamesha normal reload.
  var NAV_PAGES = ['index.php', 'class.php', 'subject.php', 'ready-tests.php', 'ready-test.php', 'syllabus.php', 'policy.php',
    'schedule.php', 'e-sheet.php', 'bundles.php', 'institute.php', 'make-test.php', 'mcq-bank.php', 'past-papers.php',
    'past-paper-view.php', 'pairing-scheme.php', 'plans.php', 'referral.php', 'dashboard.php', 'my-schedule.php',
    'smart-syllabus.php', 'model-papers.php', 'passing-tips.php'];
  // Prefetch sirf side-effect free GET pages ka (ready-test.php paper record banata hai, is liye nahi).
  var PREFETCH_PAGES = ['index.php', 'class.php', 'subject.php', 'ready-tests.php', 'syllabus.php', 'policy.php',
    'schedule.php', 'e-sheet.php', 'bundles.php', 'institute.php', 'make-test.php', 'mcq-bank.php', 'past-papers.php', 'pairing-scheme.php',
    'smart-syllabus.php', 'model-papers.php', 'passing-tips.php'];
  var reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  var cache = new Map(); // url -> {t, p}
  var CACHE_MS = 20000;
  var active = null;
  // Slide ka rukh (IP-6.6): har entry par waqt ka nishan `i` — Back/Forward par chhota = peeche.
  var curI = (history.state && history.state.i) || Date.now();
  var navDir = 'fade'; // forward | back | fade

  function pageOf(url) {
    var seg = url.pathname.split('/').pop();
    return seg === '' ? 'index.php' : seg;
  }
  function eligible(url, list) {
    return url.origin === location.origin && list.indexOf(pageOf(url)) !== -1 &&
      url.pathname.indexOf('/admin/') === -1;
  }
  function sameDocHash(url) {
    return url.hash && url.pathname === location.pathname && url.search === location.search;
  }
  function hard(url) { location.assign(url); }

  function request(href) {
    return fetch(href, { credentials: 'same-origin', headers: { 'X-TS-Nav': '1' } }).then(function (res) {
      var type = res.headers.get('content-type') || '';
      if (!res.ok || type.indexOf('text/html') === -1) throw new Error('bad response');
      return res.text().then(function (html) { return { html: html, url: res.url, redirected: res.redirected }; });
    });
  }
  function getPage(href) {
    var hit = cache.get(href);
    if (hit && Date.now() - hit.t < CACHE_MS) { cache.delete(href); return hit.p; }
    return request(href);
  }
  function prefetch(href) {
    var hit = cache.get(href);
    if (hit && Date.now() - hit.t < CACHE_MS) return;
    var p = request(href);
    p.catch(function () { cache.delete(href); });
    cache.set(href, { t: Date.now(), p: p });
    if (cache.size > 12) cache.delete(cache.keys().next().value);
  }

  // Patli progress line (sirf tab jab load 120ms se zyada le).
  var bar = document.createElement('div');
  bar.className = 'ts-progress';
  bar.setAttribute('aria-hidden', 'true');
  document.body.appendChild(bar);
  var barTimer = 0;
  function barStart() { clearTimeout(barTimer); barTimer = setTimeout(function () { bar.classList.add('on'); }, 120); }
  function barDone() { clearTimeout(barTimer); bar.classList.remove('on'); }

  // Skeleton (IP-6.3): load 200ms se lamba ho to purana page hata kar agle page ki shakal ka
  // khaaka (cards / paper / text) dikhao — tap ke baad kabhi khaali ya jama hua screen nahi.
  var SKEL_PAPER = ['ready-test.php', 'past-paper-view.php', 'mcq-bank.php'];
  var SKEL_TEXT = ['policy.php', 'syllabus.php', 'schedule.php', 'e-sheet.php'];
  var skelTimer = 0, skelShownAt = 0;
  function skelKind(url) {
    var p = pageOf(url);
    return SKEL_PAPER.indexOf(p) !== -1 ? 'paper' : SKEL_TEXT.indexOf(p) !== -1 ? 'text' : 'cards';
  }
  function skelHTML(kind) {
    var i, h = '<div class="sk-head"><i class="sk sk-eyebrow"></i><i class="sk sk-title"></i><i class="sk sk-line"></i><i class="sk sk-line sk-short"></i></div>';
    if (kind === 'cards') {
      h += '<div class="sk-grid">';
      for (i = 0; i < 6; i++) h += '<div class="sk-card"><i class="sk sk-icon"></i><i class="sk sk-line"></i><i class="sk sk-line sk-short"></i></div>';
      h += '</div>';
    } else if (kind === 'paper') {
      h += '<div class="sk-paper"><i class="sk sk-line sk-center"></i><i class="sk sk-line sk-center sk-short"></i><div class="sk-rule"></div>';
      for (i = 0; i < 7; i++) h += '<i class="sk sk-line' + (i % 3 === 2 ? ' sk-short' : '') + '"></i>';
      h += '</div>';
    } else {
      h += '<div class="sk-text">';
      for (i = 0; i < 8; i++) h += '<i class="sk sk-line' + (i % 4 === 3 ? ' sk-short' : '') + '"></i>';
      h += '</div>';
    }
    return h;
  }
  function skelStart(url, keepScroll) {
    clearTimeout(skelTimer);
    skelTimer = setTimeout(function () {
      if (main.classList.contains('ts-loading')) return;
      var s = document.createElement('div');
      s.className = 'ts-skel ts-skel-' + skelKind(url);
      s.setAttribute('aria-hidden', 'true');
      s.innerHTML = skelHTML(skelKind(url));
      main.appendChild(s);
      main.classList.add('ts-loading');
      main.setAttribute('aria-busy', 'true');
      skelShownAt = Date.now();
      if (!keepScroll) window.scrollTo(0, 0);
    }, 200);
  }
  function skelStop() {
    clearTimeout(skelTimer);
    var s = main.querySelector(':scope > .ts-skel');
    if (s) s.remove();
    main.classList.remove('ts-loading');
    main.removeAttribute('aria-busy');
  }
  // Skeleton dikh gaya ho to kam az kam 250ms rehne do (warna jhapak).
  function skelHold() {
    var wait = main.classList.contains('ts-loading') ? 250 - (Date.now() - skelShownAt) : 0;
    return wait > 0 ? new Promise(function (r) { setTimeout(r, wait); }) : Promise.resolve();
  }

  function clearName() { if (main) main.style.viewTransitionName = ''; }

  // Page scripts (IP-6.2): DOMParser wale <script> chalte nahi, is liye naye bana kar tarteeb se
  // chalao (bahar wali file load hone ke baad agla). Unke document/window listeners record hote
  // hain aur agle page par hata diye jate hain, taake dobara aane par double na lagen.
  var pageListeners = [], tracking = 0, protoAdd = EventTarget.prototype.addEventListener;
  function trackedAdd(target) {
    return function (type, fn, opts) { pageListeners.push([target, type, fn, opts]); return protoAdd.call(target, type, fn, opts); };
  }
  function startTrack() { if (tracking++) return; document.addEventListener = trackedAdd(document); window.addEventListener = trackedAdd(window); }
  function stopTrack() { if (--tracking) return; delete document.addEventListener; delete window.addEventListener; }
  function cleanupPage() {
    pageListeners.forEach(function (l) { l[0].removeEventListener(l[1], l[2], l[3]); });
    pageListeners = [];
  }
  function runScripts(root) {
    var list = Array.prototype.slice.call(root.querySelectorAll('script'));
    (function next() {
      var old = list.shift();
      if (!old) return;
      var s = document.createElement('script');
      for (var i = 0; i < old.attributes.length; i++) {
        var at = old.attributes[i];
        if (at.name !== 'defer' && at.name !== 'async') s.setAttribute(at.name, at.value);
      }
      if (old.src) {
        s.async = false;
        var done = function () { stopTrack(); next(); };
        s.onload = done; s.onerror = done;
        startTrack(); old.replaceWith(s);
      } else {
        s.textContent = old.textContent;
        startTrack();
        try { old.replaceWith(s); } finally { stopTrack(); }
        next();
      }
    })();
  }

  function swap(doc, url, push, scrollY) {
    var nextMain = doc.querySelector('main.wrap');
    if (!nextMain) return false;
    var nextNav = doc.getElementById('site-nav');
    var curNav = document.getElementById('site-nav');
    var nextAnn = doc.querySelector('.announce');
    var curAnn = document.querySelector('.announce');

    var apply = function () {
      cleanupPage();
      document.body.style.overflow = ''; // pichle page ka khula popup body scroll band chhor sakta hai
      main.replaceWith(nextMain);
      main = nextMain;
      if (nextNav && curNav) { curNav.innerHTML = nextNav.innerHTML; curNav.classList.remove('open'); }
      var nextTab = doc.getElementById('tabbar'), curTab = document.getElementById('tabbar');
      if (nextTab && curTab) curTab.innerHTML = nextTab.innerHTML; // phone tab bar ka active tab
      var toggle = document.querySelector('.nav-toggle');
      if (toggle) toggle.setAttribute('aria-expanded', 'false');
      if (curAnn && !nextAnn) curAnn.remove();
      else if (!curAnn && nextAnn) { var top = document.querySelector('header.top'); if (top) top.after(document.importNode(nextAnn, true)); }
      else if (curAnn && nextAnn) curAnn.replaceWith(document.importNode(nextAnn, true));
      document.title = doc.title || document.title;
      if (push) curI = Date.now();
      if (push === 'replace') history.replaceState({ tsNav: 1, i: curI, y: 0 }, '', url); // popup ki entry ki jagah (IP-6.5)
      else if (push) history.pushState({ tsNav: 1, i: curI, y: 0 }, '', url);
      var target = url.hash && document.getElementById(decodeURIComponent(url.hash.slice(1)));
      if (typeof scrollY === 'number') window.scrollTo(0, scrollY);
      else if (target) target.scrollIntoView();
      else window.scrollTo(0, 0);
      var h = main.querySelector('h1');
      if (h && !target && typeof scrollY !== 'number') { h.setAttribute('tabindex', '-1'); h.focus({ preventScroll: true }); }
      runScripts(main);
      document.dispatchEvent(new CustomEvent('ts:page', { detail: { url: url.href } }));
    };

    // Waqax jaisa (20 Dec 2026): koi slide / View Transition nahi. Naya content foran aata hai,
    // header/patti apni jagah, aur sirf <main> 0.22s mein halka sa fade + 6px upar (main.ts-enter).
    apply();
    if (!reduceMotion) {
      main.classList.remove('ts-enter');
      void main.offsetWidth; // animation dobara shuru karne ke liye
      main.classList.add('ts-enter');
      main.addEventListener('animationend', function () { main.classList.remove('ts-enter'); }, { once: true });
    }
    return true;
  }

  function go(url, push, scrollY) {
    if (active) active.cancelled = true;
    var ticket = { cancelled: false };
    active = ticket;
    // Popup/menu khula tha (sheet entry): naya page usi entry ki jagah, taake Back do dafa na dabana pade.
    if (push && history.state && history.state.tsSheet) push = 'replace';
    else if (push) history.replaceState({ tsNav: 1, i: curI, y: window.scrollY }, '');
    barStart();
    skelStart(url, typeof scrollY === 'number');
    getPage(url.href).then(function (r) {
      if (ticket.cancelled) return;
      return skelHold().then(function () { return r; });
    }).then(function (r) {
      if (!r || ticket.cancelled) return;
      var finalUrl = new URL(r.url || url.href);
      // Redirect (login, ijazat nahi, waghaira) ya allowlist se bahar: normal navigation.
      if (r.redirected && !eligible(finalUrl, NAV_PAGES)) { hard(finalUrl.href); return; }
      if (r.redirected) finalUrl.hash = url.hash;
      var doc = new DOMParser().parseFromString(r.html, 'text/html');
      if (!swap(doc, r.redirected ? finalUrl : url, push, scrollY)) hard(url.href);
    }).catch(function () {
      if (!ticket.cancelled) hard(url.href);
    }).then(function () {
      if (active === ticket) { active = null; barDone(); clearTimeout(skelTimer); }
    });
  }

  document.addEventListener('click', function (e) {
    if (e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
    var a = e.target.closest && e.target.closest('a[href]');
    if (!a || a.target && a.target !== '_self' || a.hasAttribute('download') || a.hasAttribute('data-no-nav')) return;
    var url = new URL(a.href, location.href);
    if (sameDocHash(url) || !eligible(url, NAV_PAGES)) return;
    e.preventDefault();
    navDir = a.closest('#tabbar') ? 'fade' : 'forward'; // tab badalna = fade, andar jana = slide
    go(url, true);
  });

  // GET filter forms (ready-tests / syllabus) bhi bina refresh.
  document.addEventListener('submit', function (e) {
    var f = e.target;
    if (e.defaultPrevented || !(f instanceof HTMLFormElement) || (f.getAttribute('method') || 'get').toLowerCase() !== 'get' || f.hasAttribute('data-no-nav')) return;
    var url = new URL(f.getAttribute('action') || location.href, location.href);
    if (!eligible(url, NAV_PAGES)) return;
    url.search = new URLSearchParams(new FormData(f)).toString();
    e.preventDefault();
    navDir = 'fade'; // filter/subject badalna: wahi page
    go(url, true);
  });

  // Ungli/mouse rakhte hi agla page pehle se mangwa lo.
  var hoverTimer = 0;
  function intent(e) {
    var a = e.target.closest && e.target.closest('a[href]');
    if (!a || a.target && a.target !== '_self' || a.hasAttribute('data-no-nav')) return;
    var url = new URL(a.href, location.href);
    if (sameDocHash(url) || !eligible(url, PREFETCH_PAGES)) return;
    if (navigator.connection && navigator.connection.saveData) return;
    clearTimeout(hoverTimer);
    hoverTimer = setTimeout(function () { prefetch(url.href); }, e.type === 'touchstart' ? 0 : 70);
  }
  document.addEventListener('mouseover', intent, { passive: true });
  document.addEventListener('touchstart', intent, { passive: true });
  document.addEventListener('focusin', intent);

  if ('scrollRestoration' in history) history.scrollRestoration = 'manual';
  // Waqax jaisa (20 Dec 2026): Back/Forward par page hamesha top par. Purani scroll jagah sirf
  // refresh (F5) par wapas aati hai.
  var savedY = history.state && history.state.tsNav ? history.state.y : 0;
  var navEntry = performance.getEntriesByType ? performance.getEntriesByType('navigation')[0] : null;
  if (savedY && navEntry && navEntry.type === 'reload') window.addEventListener('load', function () { window.scrollTo(0, savedY); }, { once: true });
  var sheetFlag = history.state && history.state.tsSheet ? 1 : undefined; // sheet.js (IP-6.5) ke liye rakho
  // y: load ke waqt scrollY mat padho (browser ko layout jaldi karna parta hai — Lighthouse forced reflow);
  // asli jagah pagehide aur navigation se pehle save hoti hai (IP-6.11).
  history.replaceState({ tsNav: 1, i: curI, tsSheet: sheetFlag, y: savedY || 0 }, '');
  window.addEventListener('popstate', function (e) {
    if (window.TSSheet && window.TSSheet.onPop(e)) return; // pehle khula popup/menu band (IP-6.5)
    if (!e.state || !e.state.tsNav) return;
    var url = new URL(location.href);
    if (!eligible(url, NAV_PAGES)) { location.reload(); return; }
    navDir = e.state.i && e.state.i > curI ? 'forward' : 'back';
    if (e.state.i) curI = e.state.i;
    go(url, false); // scrollY nahi diya = naye page jaisa: top par + h1 par focus
  });
  // Back-forward cache se wapas aaya page skeleton/progress line ke saath na reh jaye.
  window.addEventListener('pageshow', function (e) { if (e.persisted) { skelStop(); barDone(); window.scrollTo(0, 0); } });
  window.addEventListener('pagehide', function () {
    try { history.replaceState({ tsNav: 1, i: (history.state && history.state.i) || curI, tsSheet: history.state && history.state.tsSheet ? 1 : undefined, y: window.scrollY }, ''); } catch (err) {}
  });
})();
