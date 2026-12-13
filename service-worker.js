// /service-worker.js
const CACHE_NAME = 'beubihar-v2';
const STATIC_ASSETS = [
  'manifest.json',
  'assets/icon-192.png',
  'assets/icon-512.png'
];

self.addEventListener('install', (event) => {
  event.waitUntil(
    caches.open(CACHE_NAME).then((cache) => cache.addAll(STATIC_ASSETS)).then(() => self.skipWaiting())
  );
});

self.addEventListener('activate', (event) => {
  event.waitUntil(
    caches.keys().then((keys) =>
      Promise.all(keys.map((key) => (key !== CACHE_NAME ? caches.delete(key) : null)))
    ).then(() => self.clients.claim())
  );
});

self.addEventListener('fetch', (event) => {
  const requestUrl = new URL(event.request.url);

  if (
    event.request.method !== 'GET' ||
    requestUrl.origin !== self.location.origin ||
    requestUrl.pathname.includes('/admin/') ||
    requestUrl.pathname.includes('/api/') ||
    requestUrl.pathname.includes('video_stream.php') ||
    requestUrl.pathname.includes('pdf_stream.php') ||
    requestUrl.pathname.includes('buy.php') ||
    requestUrl.pathname.includes('login.php') ||
    event.request.headers.get('range')
  ) {
    return;
  }

  // Network-first for PHP pages so session/guest/purchased state is never stale
  if (requestUrl.pathname.endsWith('.php') || requestUrl.pathname.endsWith('/')) {
    event.respondWith(
      fetch(event.request)
        .then((res) => {
          if (res && res.status === 200) {
            const copy = res.clone();
            caches.open(CACHE_NAME).then((c) => c.put(event.request, copy));
          }
          return res;
        })
        .catch(() => caches.match(event.request))
    );
    return;
  }

  // Cache-first for static assets
  event.respondWith(
    caches.match(event.request).then((cached) => cached || fetch(event.request))
  );
});
