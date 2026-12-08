const CACHE_NAME = 'mazooq-partner-v2';
const STATIC_ASSETS = ['/mazooq/partner/offline.html', '/mazooq/assets/css/style.css', '/mazooq/assets/images/icon-192.svg'];

self.addEventListener('install', (e) => {
  e.waitUntil(caches.open(CACHE_NAME).then((c) => c.addAll(STATIC_ASSETS)).catch(() => {}));
  self.skipWaiting();
});
self.addEventListener('activate', (e) => {
  e.waitUntil(self.clients.claim());
});
self.addEventListener('fetch', (e) => {
  if (e.request.mode === 'navigate') {
    e.respondWith(fetch(e.request).catch(() => caches.match('/mazooq/partner/offline.html')));
  }
});
