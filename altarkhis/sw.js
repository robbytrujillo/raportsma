const CACHE_NAME = 'altarkhis-cache-v1';
const urlsToCache = [
  '/altarkhis/',
  '/altarkhis/index.php',
  '/altarkhis/manifest.json'
];

self.addEventListener('install', event => {
  event.waitUntil(
    caches.open(CACHE_NAME)
      .then(cache => cache.addAll(urlsToCache))
  );
});

self.addEventListener('fetch', event => {
  event.respondWith(
    caches.match(event.request)
      .then(response => response || fetch(event.request))
  );
});
