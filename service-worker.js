// BEU Bihar EdTech - Service Worker (Static Assets Only; Never Hijack Dynamic PHP Routes)
const CACHE_NAME = 'beubihar-v3';
const STATIC_URLS = [
    '/manifest.json',
    '/assets/images/app-icon.svg'
];

self.addEventListener('install', event => {
    event.waitUntil(
        caches.open(CACHE_NAME).then(cache => cache.addAll(STATIC_URLS)).catch(() => {})
    );
    self.skipWaiting();
});

self.addEventListener('activate', event => {
    event.waitUntil(
        caches.keys().then(keys => Promise.all(
            keys.map(k => (k !== CACHE_NAME ? caches.delete(k) : Promise.resolve()))
        ))
    );
    self.clients.claim();
});

self.addEventListener('fetch', event => {
    const req = event.request;
    if (req.method !== 'GET') return;

    // Never intercept full page navigations, PHP endpoints, API calls, or cross-origin requests.
    if (req.mode === 'navigate') return;
    let url;
    try {
        url = new URL(req.url);
    } catch (e) {
        return;
    }
    if (url.origin !== self.location.origin) return;
    if (
        url.pathname === '/' ||
        url.pathname.endsWith('.php') ||
        url.pathname.startsWith('/api/') ||
        url.pathname.startsWith('/admin/')
    ) {
        return;
    }

    // Cache-first only for static images/css/js/icons
    event.respondWith(
        caches.match(req).then(cached => {
            if (cached) return cached;
            return fetch(req).then(res => {
                if (res && res.status === 200 && res.type === 'basic') {
                    const clone = res.clone();
                    caches.open(CACHE_NAME).then(c => c.put(req, clone)).catch(() => {});
                }
                return res;
            });
        })
    );
});
