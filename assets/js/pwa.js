/* PaperSetter.pk — PWA install + service worker registration.
 * Paths is script ki apni location se nikalte hain, is liye subfolder
 * (localhost/my_futre/) aur admin pages (../) dono par sahi chalta hai.
 */
(function () {
  'use strict';

  // assets/js/pwa.js -> app root (do level upar)
  var scriptUrl = (document.currentScript && document.currentScript.src) || '';
  var appRoot = scriptUrl.replace(/assets\/js\/pwa\.js(\?.*)?$/, '');

  if ('serviceWorker' in navigator) {
    window.addEventListener('load', function () {
      navigator.serviceWorker.register(appRoot + 'sw.js', { scope: appRoot })
        .catch(function () { /* PWA na chale to site normal chalti rahe */ });
    });
  }

  // IP-6.10: logout ke baad phone mein rakhe offline pages mita do (logout.php ye cookie lagata hai).
  try {
    if (/(^|;\s*)ts_clear_pages=1/.test(document.cookie)) {
      if (window.caches) caches.delete('test-series-pages');
      document.cookie = 'ts_clear_pages=; Max-Age=0; path=/; SameSite=Lax';
    }
  } catch (e) { /* ignore */ }

  // IP-6.10: internet band ho to neeche chhoti patti (wapas aate hi hat jati hai).
  function netPill() {
    var el = document.getElementById('ts-offline');
    if (navigator.onLine === false) {
      if (el || !document.body) return;
      el = document.createElement('div');
      el.id = 'ts-offline';
      el.className = 'ts-offline no-print';
      el.setAttribute('role', 'status');
      el.textContent = 'Offline — sirf pehle khule pages';
      document.body.appendChild(el);
    } else if (el) {
      el.parentNode.removeChild(el);
    }
  }
  window.addEventListener('online', netPill);
  window.addEventListener('offline', netPill);
  netPill();

  var DISMISS_KEY = 'ts-pwa-install-dismissed';
  var IOS_HINT_KEY = 'ts-pwa-ios-hint-shown';
  // Install banner pehli visit par nahi: jab user ek dafa paper print/PDF kar le
  // (asal faida dekh le), tab hi poocho.
  var PRINTED_KEY = 'ts-printed-once';
  var deferredPrompt = null;

  function isInstalled() {
    return window.matchMedia('(display-mode: standalone)').matches ||
      window.navigator.standalone === true;
  }
  function dismissed(key) {
    try { return localStorage.getItem(key) === '1'; } catch (e) { return false; }
  }
  function remember(key) {
    try { localStorage.setItem(key, '1'); } catch (e) { /* ignore */ }
  }

  function banner() { return document.getElementById('pwa-install'); }
  function showBanner() {
    var el = banner();
    if (el) el.hidden = false;
  }
  function hideBanner() {
    var el = banner();
    if (el) el.hidden = true;
  }

  // Android / desktop Chrome: browser khud batata hai install ho sakta hai.
  window.addEventListener('beforeinstallprompt', function (event) {
    event.preventDefault();
    deferredPrompt = event;
    if (!isInstalled() && !dismissed(DISMISS_KEY) && dismissed(PRINTED_KEY)) showBanner();
  });

  window.addEventListener('afterprint', function () {
    remember(PRINTED_KEY);
    if (isInstalled()) return;
    if (deferredPrompt && !dismissed(DISMISS_KEY)) showBanner();
    else maybeIosHint();
  });

  // iOS Safari mein beforeinstallprompt nahi hota — pehle print ke baad ek dafa hint dikhao.
  function maybeIosHint() {
    var hint = document.getElementById('pwa-install-hint');
    var installBtn = document.getElementById('pwa-install-btn');
    var isIos = /iphone|ipad|ipod/i.test(navigator.userAgent);
    var isSafari = /safari/i.test(navigator.userAgent) &&
      !/crios|fxios|edgios/i.test(navigator.userAgent);
    if (isIos && isSafari && !isInstalled() && !dismissed(IOS_HINT_KEY) && dismissed(PRINTED_KEY)) {
      if (hint) {
        hint.textContent = 'iPhone par: neeche Share button dabayein, phir "Add to Home Screen" chunein.';
      }
      if (installBtn) installBtn.hidden = true;
      showBanner();
      remember(IOS_HINT_KEY);
    }
  }

  window.addEventListener('appinstalled', function () {
    deferredPrompt = null;
    hideBanner();
  });

  document.addEventListener('DOMContentLoaded', function () {
    var installBtn = document.getElementById('pwa-install-btn');
    var closeBtn = document.getElementById('pwa-install-close');

    if (installBtn) {
      installBtn.addEventListener('click', function () {
        if (!deferredPrompt) return;
        deferredPrompt.prompt();
        deferredPrompt.userChoice.then(function (choice) {
          if (choice.outcome !== 'accepted') remember(DISMISS_KEY);
          deferredPrompt = null;
          hideBanner();
        });
      });
    }
    if (closeBtn) {
      closeBtn.addEventListener('click', function () {
        remember(DISMISS_KEY);
        remember(IOS_HINT_KEY);
        hideBanner();
      });
    }

    maybeIosHint();
  });
})();
