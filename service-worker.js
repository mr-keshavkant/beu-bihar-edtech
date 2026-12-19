// BEU Bihar EdTech - Service Worker (Static + Encrypted Offline Vault Shell)
const CACHE_NAME = 'beubihar-v7';
const STATIC_URLS = [
    '/manifest.json',
    '/assets/icon-192.png',
    '/assets/beu_vault.js',
    '/assets/anti_capture.js'
];

const OFFLINE_VAULT_HTML = `<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Offline Vault - BEU Bihar</title>
<style>
  body{margin:0;min-height:100vh;font-family:system-ui,-apple-system,sans-serif;background:#06091A;color:#f8fafc;padding:16px}
  .top{max-width:900px;margin:0 auto 16px;display:flex;justify-content:space-between;align-items:center;gap:10px;background:rgba(15,23,42,.85);border:1px solid rgba(255,255,255,.14);border-radius:18px;padding:14px 18px}
  .btn{background:linear-gradient(135deg,#06b6d4,#4f46e5);color:#fff;border:0;border-radius:12px;padding:9px 14px;font-weight:800;font-size:12px;cursor:pointer}
  .grid{max-width:900px;margin:0 auto;display:grid;grid-template-columns:repeat(auto-fill,minmax(260px,1fr));gap:12px}
  .card{background:rgba(15,23,42,.75);border:1px solid rgba(255,255,255,.14);border-radius:18px;padding:16px;display:flex;flex-direction:column;justify-content:space-between;gap:10px}
  .modal{position:fixed;inset:0;background:rgba(2,6,23,.96);display:none;flex-direction:column;z-index:99}
  .modal.open{display:flex}
</style>
<script src="/assets/beu_vault.js"></script>
</head>
<body>
  <div class="top">
    <div><strong style="font-size:15px;">BEU Encrypted Offline Vault</strong><div style="font-size:11px;color:#34d399;">Airplane Mode Active &bull; AES-256-GCM In-App Sandbox</div></div>
    <button class="btn" onclick="location.reload()">Reconnect</button>
  </div>
  <div id="ov_grid" class="grid">Loading saved offline files...</div>
  <div id="ov_modal" class="modal" oncontextmenu="return false">
    <div class="top" style="margin:10px auto 0;width:calc(100% - 20px);">
      <strong id="ov_title" style="font-size:13px;">Player</strong>
      <button class="btn" style="background:#e11d48;" onclick="closeOv()">Close</button>
    </div>
    <div id="ov_stage" style="flex:1;display:flex;align-items:center;justify-content:center;padding:12px;overflow:auto;"></div>
  </div>
<script>
let ovRevoke = null;
function closeOv(){document.getElementById('ov_modal').classList.remove('open');document.getElementById('ov_stage').innerHTML='';if(ovRevoke){ovRevoke();ovRevoke=null;}}
async function openOv(id){
  closeOv();
  const res = await BeuVault.openDecryptedBlobUrl(id);
  ovRevoke = res.revoke;
  document.getElementById('ov_title').textContent = res.meta.title;
  const st = document.getElementById('ov_stage');
  st.innerHTML = res.meta.kind === 'video'
    ? '<video src="'+res.url+'" controls controlsList="nodownload" autoplay playsinline style="max-width:100%;max-height:82vh;border-radius:14px;"></video>'
    : '<iframe src="'+res.url+'#toolbar=0" style="width:100%;max-width:860px;height:82vh;border:0;border-radius:14px;background:#fff;"></iframe>';
  document.getElementById('ov_modal').classList.add('open');
}
(async function(){
  const g = document.getElementById('ov_grid');
  if (!window.BeuVault) { g.textContent = 'Offline Vault unavailable.'; return; }
  const items = await BeuVault.listItems();
  if (!items.length) { g.innerHTML = '<div class="card">No offline encrypted files saved yet. Go online and tap Save Offline on a video or PDF.</div>'; return; }
  g.innerHTML = items.map(it => '<div class="card"><div><div style="font-size:10px;color:#22d3ee;font-weight:800;text-transform:uppercase;">'+it.kind+'</div><strong style="display:block;margin-top:4px;font-size:14px;">'+it.title.replace(/</g,'&lt;')+'</strong><div style="font-size:11px;color:#94a3b8;margin-top:4px;">'+((it.size_bytes||0)/1048576).toFixed(1)+' MB Encrypted</div></div><button class="btn" onclick="openOv(\\''+it.id+'\\')">Open Offline</button></div>').join('');
})();
</script>
</body></html>`;

const OFFLINE_HTML = `<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Offline - BEU Bihar</title>
<style>
  body{margin:0;min-height:100vh;display:flex;align-items:center;justify-content:center;font-family:system-ui,-apple-system,sans-serif;background:linear-gradient(135deg,#0f172a,#312e81);color:#f8fafc;padding:24px;text-align:center}
  .card{max-width:360px;background:rgba(255,255,255,.08);border:1px solid rgba(255,255,255,.15);border-radius:24px;padding:28px;backdrop-filter:blur(12px)}
  h1{font-size:20px;margin:0 0 8px}p{font-size:13px;color:#cbd5e1;line-height:1.5;margin:0 0 18px}
  .btn{display:block;width:100%;box-sizing:border-box;background:linear-gradient(135deg,#0ea5e9,#4f46e5);color:#fff;border:0;border-radius:14px;padding:12px 20px;font-weight:700;font-size:13px;cursor:pointer;text-decoration:none;margin-bottom:10px}
  .btn2{background:rgba(16,185,129,.22);border:1px solid rgba(52,211,153,.4);color:#6ee7b7}
</style>
</head>
<body><div class="card"><h1>You Are Offline</h1><p>Internet is disconnected. Retry or open your Encrypted Offline Vault to watch saved lectures &amp; PDFs.</p><a class="btn btn2" href="/vault.php">Open Encrypted Offline Vault</a><button class="btn" onclick="location.reload()">Retry Connection</button></div></body>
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

    if (req.mode === 'navigate') {
        let navUrl = '';
        try { navUrl = new URL(req.url).pathname; } catch (e) {}
        event.respondWith(
            fetch(req).catch(() => new Response(navUrl.endsWith('/vault.php') ? OFFLINE_VAULT_HTML : OFFLINE_HTML, {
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
