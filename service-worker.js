// BEU Bihar EdTech - Service Worker (Static Cache + Graceful Offline Page Fallback)
const CACHE_NAME = 'beubihar-v4';
const STATIC_URLS = [
    '/manifest.json',
    '/assets/icon-192.png'
];

const OFFLINE_HTML = `<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Offline - BEU Bihar</title>
<style>
  body{margin:0;min-height:100vh;display:flex;align-items:center;justify-content:center;font-family:system-ui,-apple-system,sans-serif;background:linear-gradient(135deg,#0f172a,#312e81);color:#f8fafc;padding:24px;text-align:center}
  .card{max-width:360px;background:rgba(255,255,255,.08);border:1px solid rgba(255,255,255,.15);border-radius:24px;padding:28px;backdrop-filter:blur(12px)}
  h1{font-size:20px;margin:0 0 8px}p{font-size:13px;color:#cbd5e1;line-height:1.5;margin:0 0 18px}
  button{background:linear-gradient(135deg,#0ea5e9,#4f46e5);color:#fff;border:0;border-radius:14px;padding:12px 24px;font-weight:700;font-size:13px;cursor:pointer}
</style>
</head>
<body><div class="card"><h1>No Internet Connection</h1><p>Please check your mobile data or Wi-Fi connection to continue using BEU Bihar.</p><button onclick="location.reload()">Retry Now</button></div></body>
</html>`;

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

    // Network-first for full-page navigations with clean offline fallback (never cache PHP responses)
    if (req.mode === 'navigate') {
        event.respondWith(
            fetch(req).catch(() => new Response(OFFLINE_HTML, {
                status: 503,
                headers: { 'Content-Type': 'text/html; charset=utf-8' }
            }))
        );
        return;
    }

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
