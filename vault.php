<?php
// /vault.php — BEU Secure Encrypted Offline Vault (In-App AES-256-GCM Videos & PDFs)
require_once __DIR__ . '/common/config.php';
require_student_login();

$page_title = 'Offline Vault (Encrypted)';
require_once __DIR__ . '/common/header.php';
?>
<script src="assets/beu_vault.js?v=1"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/pdf.js/2.16.105/pdf.min.js"></script>
<script>
    if (window.pdfjsLib) {
        pdfjsLib.GlobalWorkerOptions.workerSrc = 'https://cdnjs.cloudflare.com/ajax/libs/pdf.js/2.16.105/pdf.worker.min.js';
    }
</script>

<div class="w-full max-w-5xl mx-auto px-3 sm:px-5 pt-4 pb-24 space-y-5 min-w-0">
    <!-- Security Banner Header -->
    <div class="glass-panel-strong rounded-3xl p-5 relative overflow-hidden">
        <div class="absolute -right-12 -top-12 w-40 h-40 bg-emerald-500/20 blur-3xl rounded-full pointer-events-none"></div>
        <div class="relative z-10 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div class="space-y-1">
                <span class="px-3 py-1 rounded-full bg-emerald-500/20 border border-emerald-400/35 text-emerald-300 text-[10px] font-black uppercase tracking-widest inline-flex items-center gap-1.5">
                    <i class="fas fa-shield-alt"></i> AES-256-GCM Hardware-Locked Sandbox
                </span>
                <h1 class="text-lg sm:text-xl font-extrabold text-white">My Offline Encrypted Vault</h1>
                <p class="text-xs text-slate-300">Saved lectures &amp; PDFs stay encrypted inside the BEU app only. Zero files saved in phone Downloads.</p>
            </div>
            <div class="flex flex-wrap gap-2 shrink-0">
                <a href="course.php" class="glass-pill px-3.5 py-2 rounded-xl text-[11px] font-extrabold uppercase"><i class="fas fa-graduation-cap mr-1"></i> Courses</a>
                <button type="button" onclick="wipeAllVault()" class="px-3.5 py-2 rounded-xl bg-rose-500/15 hover:bg-rose-500/25 border border-rose-400/30 text-rose-300 text-[11px] font-extrabold uppercase">
                    <i class="fas fa-trash-alt mr-1"></i> Wipe Vault
                </button>
            </div>
        </div>
    </div>

    <!-- Vault Telemetry Cards -->
    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
        <div class="glass-panel rounded-2xl p-4">
            <p class="text-[10px] font-black uppercase tracking-widest text-slate-400">Encrypted Files</p>
            <p id="v_stat_total" class="text-xl font-black text-white mt-1">0</p>
        </div>
        <div class="glass-panel rounded-2xl p-4">
            <p class="text-[10px] font-black uppercase tracking-widest text-slate-400">Offline Videos</p>
            <p id="v_stat_videos" class="text-xl font-black text-cyan-300 mt-1">0</p>
        </div>
        <div class="glass-panel rounded-2xl p-4">
            <p class="text-[10px] font-black uppercase tracking-widest text-slate-400">Offline PDFs</p>
            <p id="v_stat_pdfs" class="text-xl font-black text-emerald-300 mt-1">0</p>
        </div>
        <div class="glass-panel rounded-2xl p-4">
            <p class="text-[10px] font-black uppercase tracking-widest text-slate-400">Vault Storage</p>
            <p id="v_stat_mb" class="text-xl font-black text-amber-300 mt-1">0 MB</p>
        </div>
    </div>

    <!-- Filter & Search -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div class="flex gap-2 overflow-x-auto no-scrollbar">
            <button type="button" onclick="setVaultFilter('all', this)" class="vf-btn btn-glow px-4 py-2 rounded-xl text-xs font-extrabold uppercase shrink-0">All Saved</button>
            <button type="button" onclick="setVaultFilter('video', this)" class="vf-btn glass-pill px-4 py-2 rounded-xl text-xs font-extrabold uppercase shrink-0">Videos</button>
            <button type="button" onclick="setVaultFilter('pdf', this)" class="vf-btn glass-pill px-4 py-2 rounded-xl text-xs font-extrabold uppercase shrink-0">PDFs &amp; Notes</button>
        </div>
        <input id="vault_search_inp" type="search" oninput="renderVaultGrid()" placeholder="Search saved lectures or PDFs..." class="glass-input rounded-xl px-3.5 py-2 text-xs sm:w-64">
    </div>

    <!-- Encrypted Items List -->
    <div id="vault_grid" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3.5">
        <div class="col-span-full glass-panel rounded-3xl p-10 text-center text-xs text-slate-400">
            <i class="fas fa-circle-notch animate-spin text-xl text-cyan-400 mb-2 block"></i>
            Unlocking encrypted vault...
        </div>
    </div>
</div>

<!-- Secure In-App Offline Player / PDF Reader Modal -->
<div id="vault_player_modal" class="hidden fixed inset-0 z-[80] bg-slate-950/95 backdrop-blur-xl flex flex-col" oncontextmenu="return false">
    <div class="h-14 px-4 border-b border-white/10 flex items-center justify-between gap-3 shrink-0">
        <div class="min-w-0">
            <span class="text-[9px] font-black uppercase tracking-widest text-emerald-400"><i class="fas fa-lock mr-1"></i> Decrypted In RAM Only</span>
            <h2 id="vp_title" class="text-xs sm:text-sm font-extrabold text-white truncate">Offline Viewer</h2>
        </div>
        <button type="button" onclick="closeVaultPlayer()" class="px-3.5 py-1.5 rounded-xl bg-rose-600 text-white text-xs font-black uppercase shrink-0">
            <i class="fas fa-times mr-1"></i> Close
        </button>
    </div>
    <div id="vp_stage" class="flex-1 overflow-auto flex flex-col items-center justify-center p-3 relative select-none">
        <!-- Dynamic Anti-Piracy Watermark -->
        <div class="pointer-events-none fixed bottom-6 right-6 z-50 px-3 py-1 rounded-full bg-black/40 border border-white/10 text-[10px] font-mono text-white/45">
            <?php echo htmlspecialchars($user_name . ' • #' . intval($user_id)); ?> • BEU Secure Vault
        </div>
    </div>
</div>

<script>
const VAULT_UID = <?php echo intval($user_id ?? 0); ?>;
let vaultItemsCache = [];
let vaultFilter = 'all';
let activeRevokeFn = null;

function escV(s) {
    return String(s || '').replace(/[&<>"']/g, m => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m]));
}

function setVaultFilter(f, btn) {
    vaultFilter = f;
    document.querySelectorAll('.vf-btn').forEach(b => {
        b.classList.remove('btn-glow');
        b.classList.add('glass-pill');
    });
    if (btn) {
        btn.classList.remove('glass-pill');
        btn.classList.add('btn-glow');
    }
    renderVaultGrid();
}

async function loadVault() {
    if (!window.BeuVault || !window.BeuVault.isSupported()) {
        document.getElementById('vault_grid').innerHTML = `<div class="col-span-full glass-panel rounded-3xl p-8 text-center text-xs text-rose-300 font-bold">Encrypted Vault requires HTTPS / WebCrypto support.</div>`;
        return;
    }
    try {
        const [items, st] = await Promise.all([
            window.BeuVault.listItems(VAULT_UID),
            window.BeuVault.getVaultStats(VAULT_UID)
        ]);
        vaultItemsCache = items || [];
        document.getElementById('v_stat_total').textContent = String(st.count);
        document.getElementById('v_stat_videos').textContent = String(st.videos);
        document.getElementById('v_stat_pdfs').textContent = String(st.pdfs);
        document.getElementById('v_stat_mb').textContent = st.vault_mb + ' MB';
        renderVaultGrid();
    } catch (e) {
        document.getElementById('vault_grid').innerHTML = `<div class="col-span-full glass-panel rounded-3xl p-8 text-center text-xs text-rose-300">Error reading vault: ${escV(e.message)}</div>`;
    }
}

function renderVaultGrid() {
    const q = (document.getElementById('vault_search_inp')?.value || '').trim().toLowerCase();
    const filtered = vaultItemsCache.filter(it => {
        if (vaultFilter !== 'all' && it.kind !== vaultFilter) return false;
        if (q && (it.title + ' ' + it.subtitle).toLowerCase().indexOf(q) === -1) return false;
        return true;
    });
    const grid = document.getElementById('vault_grid');
    if (!filtered.length) {
        grid.innerHTML = `
            <div class="col-span-full glass-panel rounded-3xl p-10 text-center space-y-3">
                <div class="w-12 h-12 rounded-2xl bg-cyan-500/15 text-cyan-300 flex items-center justify-center mx-auto text-xl"><i class="fas fa-vault fa-lock"></i></div>
                <h3 class="text-sm font-extrabold text-white">No Encrypted Offline Files Yet</h3>
                <p class="text-xs text-slate-400 max-w-md mx-auto">Open any video lecture or PDF inside a course and tap <strong>Save Offline</strong> to encrypt &amp; store it inside this in-app vault.</p>
                <a href="course.php" class="btn-glow px-5 py-2.5 rounded-xl text-xs font-extrabold uppercase inline-block">Explore Courses</a>
            </div>`;
        return;
    }
    grid.innerHTML = filtered.map(it => {
        const mb = (Math.max(0.1, (it.size_bytes || 0) / (1024 * 1024))).toFixed(1);
        const dt = new Date(it.saved_at || Date.now()).toLocaleDateString();
        const isVid = it.kind === 'video';
        return `
            <div class="glass-panel rounded-2xl p-4 flex flex-col justify-between gap-3">
                <div class="space-y-1.5 min-w-0">
                    <div class="flex items-center justify-between gap-2">
                        <span class="px-2 py-0.5 rounded-full text-[9px] font-black uppercase ${isVid ? 'bg-cyan-500/20 text-cyan-300' : 'bg-emerald-500/20 text-emerald-300'}">
                            <i class="fas ${isVid ? 'fa-video' : 'fa-file-pdf'} mr-1"></i>${isVid ? 'Encrypted Video' : 'Encrypted PDF'}
                        </span>
                        <span class="text-[10px] font-mono text-slate-400">${mb} MB</span>
                    </div>
                    <h3 class="text-xs sm:text-sm font-extrabold text-white line-clamp-2">${escV(it.title)}</h3>
                    <p class="text-[11px] text-slate-400 truncate">${escV(it.subtitle)} &bull; ${escV(dt)}</p>
                </div>
                <div class="flex gap-2 pt-2 border-t border-white/10">
                    <button type="button" onclick="openEncryptedItem('${escV(it.id)}')" class="flex-1 btn-glow py-2 rounded-xl text-[10px] font-extrabold uppercase">
                        <i class="fas ${isVid ? 'fa-play' : 'fa-book-open'} mr-1"></i> Open Offline
                    </button>
                    <button type="button" onclick="deleteVaultItem('${escV(it.id)}')" class="px-3 py-2 rounded-xl bg-rose-500/15 hover:bg-rose-500/25 text-rose-300 text-[10px] font-black uppercase" title="Remove">
                        <i class="fas fa-trash"></i>
                    </button>
                </div>
            </div>`;
    }).join('');
}

async function openEncryptedItem(id) {
    closeVaultPlayer();
    const modal = document.getElementById('vault_player_modal');
    const stage = document.getElementById('vp_stage');
    const titleEl = document.getElementById('vp_title');
    modal.classList.remove('hidden');
    stage.innerHTML = `<div class="text-center text-xs text-cyan-300"><i class="fas fa-circle-notch animate-spin text-2xl mb-2 block"></i>Decrypting in memory...</div>`;
    try {
        const res = await window.BeuVault.openDecryptedBlobUrl(id, VAULT_UID);
        activeRevokeFn = res.revoke;
        titleEl.textContent = res.meta.title;
        if (res.meta.kind === 'video') {
            stage.innerHTML = `
                <video id="vp_video" src="${res.url}" controls controlsList="nodownload" autoplay playsinline class="max-w-4xl w-full max-h-[82vh] rounded-2xl bg-black shadow-2xl" oncontextmenu="return false"></video>`;
        } else if (window.pdfjsLib) {
            stage.innerHTML = `<div id="vp_pdf_pages" class="w-full max-w-4xl space-y-4 py-4 flex flex-col items-center"></div>`;
            const container = document.getElementById('vp_pdf_pages');
            const pdf = await pdfjsLib.getDocument(res.url).promise;
            const targetW = Math.min(820, Math.max(280, window.innerWidth - 36));
            for (let p = 1; p <= pdf.numPages; p++) {
                const page = await pdf.getPage(p);
                const native = page.getViewport({ scale: 1.0 });
                const scale = targetW / native.width;
                const vp = page.getViewport({ scale });
                const wrap = document.createElement('div');
                wrap.className = 'bg-white rounded-xl overflow-hidden shadow-2xl relative';
                const canvas = document.createElement('canvas');
                canvas.width = vp.width; canvas.height = vp.height;
                canvas.className = 'block max-w-full h-auto';
                wrap.appendChild(canvas);
                container.appendChild(wrap);
                await page.render({ canvasContext: canvas.getContext('2d'), viewport: vp }).promise;
            }
        } else {
            stage.innerHTML = `<iframe src="${res.url}#toolbar=0" class="w-full max-w-4xl h-[82vh] rounded-2xl bg-white border-0"></iframe>`;
        }
    } catch (e) {
        stage.innerHTML = `<div class="p-6 glass-panel rounded-2xl text-xs text-rose-300 font-bold">${escV(e.message)}</div>`;
    }
}

function closeVaultPlayer() {
    const modal = document.getElementById('vault_player_modal');
    const stage = document.getElementById('vp_stage');
    if (modal) modal.classList.add('hidden');
    if (stage) stage.innerHTML = '';
    if (typeof activeRevokeFn === 'function') {
        activeRevokeFn();
        activeRevokeFn = null;
    }
}

async function deleteVaultItem(id) {
    if (!confirm('Remove this offline file from your encrypted vault?')) return;
    await window.BeuVault.removeItem(id);
    if (window.showToast) showToast('Removed from offline vault.');
    loadVault();
}

async function wipeAllVault() {
    if (!confirm('Delete ALL encrypted offline videos & PDFs and regenerate your vault key?')) return;
    await window.BeuVault.clearOwnerVault(VAULT_UID);
    if (window.showToast) showToast('Offline vault wiped securely.');
    loadVault();
}

window.addEventListener('pagehide', closeVaultPlayer);
document.addEventListener('DOMContentLoaded', loadVault);
</script>

<?php require_once __DIR__ . '/common/bottom.php'; ?>
