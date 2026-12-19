// Bina refresh navigation (Phase A, Dec 2026).
// Andar ke links (allowlist pages) par poora page reload karne ki bajaye server se wahi PHP page
// fetch karta hai aur sirf <main> + header nav badalta hai. History/back button, scroll,
// prefetch aur animated transition ke saath. Kuch bhi ghalat ho to normal navigation (fallback).
// Server/PHP logic, entitlement checks waghaira bilkul waise hi rehte hain.
(function () {
  'use strict';
  if (!window.fetch || !window.DOMParser || !history.pushState) return;
  var main = document.querySelector('main.wrap');
  if (!main) return;

  // Sirf yeh pages bina refresh khulte hain (inke <main> mein koi script nahi).
  var NAV_PAGES = ['index.php', 'class.php', 'subject.php', 'ready-tests.php', 'ready-test.php', 'syllabus.php', 'policy.php'];
  // Prefetch sirf side-effect free pages ka (ready-test.php paper record banata hai, is liye nahi).
  var PREFETCH_PAGES = ['index.php', 'class.php', 'subject.php', 'ready-tests.php', 'syllabus.php', 'policy.php'];
  var reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  var cache = new Map(); // url -> {t, p}
  var CACHE_MS = 20000;
  var active = null;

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

  function clearName() { if (main) main.style.viewTransitionName = ''; }

  function swap(doc, url, push, scrollY) {
    var nextMain = doc.querySelector('main.wrap');
    if (!nextMain || nextMain.querySelector('script')) return false;
    var nextNav = doc.getElementById('site-nav');
    var curNav = document.getElementById('site-nav');
    var nextAnn = doc.querySelector('.announce');
    var curAnn = document.querySelector('.announce');

    var apply = function () {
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
      if (push) history.pushState({ tsNav: 1, y: 0 }, '', url);
      var target = url.hash && document.getElementById(decodeURIComponent(url.hash.slice(1)));
      if (typeof scrollY === 'number') window.scrollTo(0, scrollY);
      else if (target) target.scrollIntoView();
      else window.scrollTo(0, 0);
      var h = main.querySelector('h1');
      if (h && !target && typeof scrollY !== 'number') { h.setAttribute('tabindex', '-1'); h.focus({ preventScroll: true }); }
      document.dispatchEvent(new CustomEvent('ts:page', { detail: { url: url.href } }));
    };

    if (!reduceMotion && document.startViewTransition) {
      // Naam sirf transition ke dauran: hamesha laga rahe to <main> stacking context ban kar
      // andar ke modals ko header ke neeche daba sakta hai.
      main.style.viewTransitionName = 'ts-page';
      nextMain.style.viewTransitionName = 'ts-page';
      var vt = document.startViewTransition(apply);
      vt.finished.then(clearName, clearName);
    } else {
      apply();
      if (!reduceMotion) main.classList.add('ts-enter');
    }
    return true;
  }

  function go(url, push, scrollY) {
    if (active) active.cancelled = true;
    var ticket = { cancelled: false };
    active = ticket;
    if (push) history.replaceState({ tsNav: 1, y: window.scrollY }, '');
    barStart();
    getPage(url.href).then(function (r) {
      if (ticket.cancelled) return;
      var finalUrl = new URL(r.url || url.href);
      // Redirect (login, ijazat nahi, waghaira) ya allowlist se bahar: normal navigation.
      if (r.redirected && !eligible(finalUrl, NAV_PAGES)) { hard(finalUrl.href); return; }
      if (r.redirected) finalUrl.hash = url.hash;
      var doc = new DOMParser().parseFromString(r.html, 'text/html');
      if (!swap(doc, r.redirected ? finalUrl : url, push, scrollY)) hard(url.href);
    }).catch(function () {
      if (!ticket.cancelled) hard(url.href);
    }).then(function () {
      if (active === ticket) { active = null; barDone(); }
    });
  }

  document.addEventListener('click', function (e) {
    if (e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
    var a = e.target.closest && e.target.closest('a[href]');
    if (!a || a.target && a.target !== '_self' || a.hasAttribute('download') || a.hasAttribute('data-no-nav')) return;
    var url = new URL(a.href, location.href);
    if (sameDocHash(url) || !eligible(url, NAV_PAGES)) return;
    e.preventDefault();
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
  // Poore reload ke baad (jaise dashboard se Back) purani scroll jagah wapas.
  var savedY = history.state && history.state.tsNav ? history.state.y : 0;
  if (savedY) window.addEventListener('load', function () { window.scrollTo(0, savedY); }, { once: true });
  history.replaceState({ tsNav: 1, y: savedY || window.scrollY }, '');
  window.addEventListener('popstate', function (e) {
    if (!e.state || !e.state.tsNav) return;
    var url = new URL(location.href);
    if (!eligible(url, NAV_PAGES)) { location.reload(); return; }
    go(url, false, e.state.y || 0);
  });
  window.addEventListener('pagehide', function () {
    try { history.replaceState({ tsNav: 1, y: window.scrollY }, ''); } catch (err) {}
  });
})();
