/* Test Series â€” service worker (PWA)
 *
 * IMPORTANT: jab bhi assets/css/style.css ya koi static file change ho,
 * neeche CACHE_VERSION barha do (v1 -> v2 ...), warna purani cached file
 * users ko milti rahegi.
 *
 * Strategy:
 *  - PHP pages / navigation: network-first, offline ho to offline.html
 *  - Static assets (css/js/icons/images): cache-first
 *  - POST, login/logout, admin/, support-poll, payment/upload: kabhi cache nahi
 */
var CACHE_VERSION = 'v54';
var CACHE_NAME = 'test-series-' + CACHE_VERSION;

// sw.js jis folder mein hai wahi app root hai (localhost/my_futre/ ya hosting root).
var BASE = self.registration.scope;

var PRECACHE = [
  'offline.html',
  'manifest.webmanifest',
  'assets/css/style.css',
  'assets/fonts/mona-sans-latin-wdth.woff2',
  'assets/fonts/mona-sans-latin-wdth-italic.woff2',
  'assets/fonts/kalam-latin-400.woff2',
  'assets/fonts/noto-nastaliq-urdu-arabic-400.woff2',
  'assets/js/pwa.js',
  'assets/js/nav.js',
  'assets/js/sheet.js',
  'assets/js/print-flow.js',
  'assets/js/paper-fit.js',
  'assets/js/dashboard.js',
  'assets/icons/icon.php?size=192',
  'assets/icons/icon.php?size=512',
  'assets/icons/icon.php?size=512&maskable=1',
  'assets/icons/icon.php?size=180'
];

self.addEventListener('install', function (event) {
  event.waitUntil(
    caches.open(CACHE_NAME)
      .then(function (cache) {
        return cache.addAll(PRECACHE.map(function (p) { return BASE + p; }));
      })
      .then(function () { return self.skipWaiting(); })
  );
});

self.addEventListener('activate', function (event) {
  event.waitUntil(
    caches.keys()
      .then(function (keys) {
        return Promise.all(keys.map(function (key) {
          if (key !== CACHE_NAME) return caches.delete(key);
        }));
      })
      .then(function () { return self.clients.claim(); })
  );
});

// In paths ko kabhi cache / intercept nahi karna.
function isNeverCache(url) {
  var path = url.pathname;
  return (
    path.indexOf('/admin/') !== -1 ||
    /(^|\/)(login|logout|register|forgot-password|create-admin|checkout|download-word|past-paper-download|past-paper-preview|past-paper-print|past-paper-word|support-poll|support-image|google-auth)\.php$/.test(path) ||
    path.indexOf('/uploads/') !== -1
  );
}

function isStaticAsset(url) {
  // icon.php PNG generate karta hai â€” page nahi, static asset samjho.
  if (/\/assets\/icons\/icon\.php$/i.test(url.pathname)) return true;
  return /\.(css|js|png|jpg|jpeg|gif|webp|svg|ico|woff2?|ttf|webmanifest)$/i.test(url.pathname);
}

self.addEventListener('fetch', function (event) {
  var request = event.request;

  // Sirf GET, sirf apni origin. POST (forms, payment, upload) seedha network.
  if (request.method !== 'GET') return;
  var url = new URL(request.url);
  if (url.origin !== self.location.origin) return;
  if (isNeverCache(url)) return;

  // Page navigation / PHP: network-first, offline par offline.html.
  if (request.mode === 'navigate' || (/\.php$/i.test(url.pathname) && !isStaticAsset(url))) {
    event.respondWith(
      fetch(request).catch(function () {
        return caches.match(BASE + 'offline.html');
      })
    );
    return;
  }

  // Static assets: cache-first, miss par network se la kar cache kar do.
  if (isStaticAsset(url)) {
    event.respondWith(
      // icon.php?size=... mein query size decide karti hai, ignore nahi karni.
      caches.match(request, { ignoreSearch: !/\/assets\/icons\/icon\.php$/i.test(url.pathname) }).then(function (cached) {
        if (cached) return cached;
        return fetch(request).then(function (response) {
          if (response && response.ok) {
            var copy = response.clone();
            caches.open(CACHE_NAME).then(function (cache) {
              cache.put(request, copy);
            });
          }
          return response;
        });
      })
    );
    return;
  }

  // Baqi sab: network, fail ho to cache mein jo mile.
  event.respondWith(
    fetch(request).catch(function () { return caches.match(request); })
  );
});
