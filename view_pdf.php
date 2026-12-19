<?php
// /view_pdf.php — Lightning-Fast Lazy PDF.js Reader + In-PDF Text Search + AES-256 Vault + Zero Drive Redirects
require_once __DIR__ . '/common/config.php';

$note_id = intval($_GET['note_id'] ?? 0);
$public_file = basename(trim($_GET['file'] ?? ''));
$drive_url = trim($_GET['drive'] ?? '');

if (!isset($_SESSION['user_id']) && !is_admin_logged_in()) {
    header('Location: login.php?redirect=' . urlencode(basename($_SERVER['PHP_SELF']) . (!empty($_SERVER['QUERY_STRING']) ? '?' . $_SERVER['QUERY_STRING'] : '')));
    exit;
}

$user_id = intval($_SESSION['user_id'] ?? 0);
$user_name = (string)($_SESSION['user_name'] ?? 'BEU Student');
$note_title = trim($_GET['title'] ?? '') ?: 'BEU Study PDF Reader';
$pdf_stream_url = '';
$vault_item_id = '';
$folder_embed_url = '';
$drive_fallback_id = '';
$authorized = false;
$is_protected_note = ($note_id > 0);
$course_id = intval($_GET['course_id'] ?? 0);

function extract_drive_target(string $url): ?array {
    if (preg_match('/drive\.google\.com\/file\/d\/([a-zA-Z0-9_-]+)/i', $url, $m)) {
        return ['type' => 'file', 'id' => $m[1]];
    }
    if (preg_match('/drive\.google\.com\/(?:open|uc)\?(?:.*&)?id=([a-zA-Z0-9_-]+)/i', $url, $m)) {
        return ['type' => 'file', 'id' => $m[1]];
    }
    if (preg_match('/drive\.google\.com\/(?:drive\/(?:u\/\d+\/)?folders\/|folderview\?id=)([a-zA-Z0-9_-]{12,})/i', $url, $m)) {
        return ['type' => 'folder', 'id' => $m[1]];
    }
    return null;
}

if ($drive_url !== '') {
    $parsed = extract_drive_target($drive_url);
    if ($parsed && $parsed['type'] === 'file') {
        // Stream via same-origin php proxy so Drive pop-out button NEVER appears!
        $pdf_stream_url = 'pdf_stream.php?drive_id=' . urlencode($parsed['id']);
        $vault_item_id = 'drv_' . $parsed['id'];
        $drive_fallback_id = $parsed['id'];
        $authorized = true;
    } elseif ($parsed && $parsed['type'] === 'folder') {
        $folder_embed_url = 'https://drive.google.com/embeddedfolderview?id=' . $parsed['id'] . '#list';
        $authorized = true;
    } elseif (validate_remote_media_url($drive_url)) {
        $pdf_stream_url = $drive_url;
        $vault_item_id = 'url_' . substr(md5($drive_url), 0, 12);
        $authorized = true;
    } else {
        die('Invalid external PDF link.');
    }
} elseif ($public_file !== '') {
    $base_dir = realpath(__DIR__ . '/uploads/notes');
    $target = $base_dir ? realpath($base_dir . DIRECTORY_SEPARATOR . $public_file) : false;
    if ($target && $base_dir && strpos($target, $base_dir) === 0 && is_file($target) && strtolower(pathinfo($target, PATHINFO_EXTENSION)) === 'pdf') {
        $note_title = str_replace(['_', '.pdf'], [' ', ''], $public_file);
        $pdf_stream_url = 'uploads/notes/' . rawurlencode($public_file);
        $vault_item_id = 'pub_' . substr(md5($public_file), 0, 12);
        $authorized = true;
    } else {
        die('Invalid PDF file requested.');
    }
} elseif ($note_id > 0) {
    try {
        $stmt = $db->prepare("SELECT n.*, c.course_id FROM notes n JOIN chapters c ON n.chapter_id = c.id WHERE n.id = ?");
        $stmt->execute([$note_id]);
        $note = $stmt->fetch();
        if (!$note) die('PDF note not found.');

        $note_title = $note['title'];
        $course_id = (int)$note['course_id'];
        $authorized = !empty($note['is_free_preview']) || is_admin_logged_in() || ($user_id > 0 && has_course_access($db, $user_id, $course_id));
        if (!$authorized && $user_id === 0) {
            header("Location: login.php?redirect=" . urlencode("view_pdf.php?note_id=$note_id"));
            exit;
        }
        $pdf_stream_url = "pdf_stream.php?note_id=" . $note_id;
        $vault_item_id = 'note_' . $note_id;
    } catch (Exception $e) {
        die('Unable to load PDF.');
    }
} else {
    die('Invalid PDF Note requested.');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <script>(function(){if(localStorage.getItem('dark_mode')==='enabled'){document.documentElement.classList.add('dark');}})();</script>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($note_title); ?> | Pro PDF Reader</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="assets/beu_vault.js?v=2"></script>
    <script src="assets/anti_capture.js?v=1" defer></script>
    <?php if ($folder_embed_url === ''): ?>
        <script src="https://cdnjs.cloudflare.com/ajax/libs/pdf.js/2.16.105/pdf.min.js"></script>
        <script>
            if (window.pdfjsLib) {
                pdfjsLib.GlobalWorkerOptions.workerSrc = 'https://cdnjs.cloudflare.com/ajax/libs/pdf.js/2.16.105/pdf.worker.min.js';
            }
        </script>
    <?php endif; ?>
    <style>
        html, body { height: 100%; margin: 0; font-family: 'Plus Jakarta Sans', system-ui, sans-serif; background: #F1F5FD; color: #0F172A; overflow-x: clip; user-select: none; }
        html.dark, html.dark body { background: #06091A; color: #f8fafc; }
        .pdf-mode-sepia canvas { filter: sepia(0.32) contrast(0.96) brightness(0.97); }
        .pdf-mode-night canvas { filter: invert(0.92) hue-rotate(180deg); }
        .pdf-page-box { position: relative; background: #fff; border-radius: 14px; overflow: hidden; box-shadow: 0 12px 30px -10px rgba(0,0,0,0.32); max-width: 100%; }
        .pdf-hl-layer { position: absolute; inset: 0; pointer-events: none; z-index: 5; }
        .pdf-hl-rect { position: absolute; background: rgba(250, 204, 21, 0.45); border: 1.5px solid #eab308; border-radius: 3px; }
        .pdf-hl-rect.active { background: rgba(249, 115, 22, 0.52); border-color: #ea580c; box-shadow: 0 0 8px rgba(249,115,22,0.7); }
        @media print { body.protected-pdf { display: none !important; } }
    </style>
</head>
<body class="flex flex-col h-screen protected-pdf beu-no-select" oncontextmenu="return false">

    <!-- Clean Pro Top Reader Toolbar -->
    <header class="bg-white/95 dark:bg-slate-950/95 backdrop-blur-xl border-b border-slate-200 dark:border-white/10 px-3 sm:px-5 h-14 flex items-center justify-between gap-2 shrink-0 z-40">
        <div class="flex items-center gap-2.5 min-w-0">
            <button type="button" onclick="if (history.length > 1) { history.back(); } else { window.location.href='<?php echo $course_id ? "watch.php?course_id=$course_id" : "organizers.php"; ?>'; }" class="w-9 h-9 rounded-xl bg-slate-100 dark:bg-white/10 text-slate-700 dark:text-slate-200 flex items-center justify-center shrink-0">
                <i class="fas fa-arrow-left text-sm"></i>
            </button>
            <div class="min-w-0">
                <h1 class="font-extrabold text-xs sm:text-sm text-slate-900 dark:text-white truncate max-w-[130px] sm:max-w-sm"><?php echo htmlspecialchars($note_title); ?></h1>
                <div class="flex items-center gap-1.5 text-[10px] font-bold text-indigo-600 dark:text-cyan-300">
                    <span>In-App Reader</span>
                    <span id="pdf_page_counter" class="hidden font-mono text-slate-500 dark:text-slate-400"></span>
                </div>
            </div>
        </div>

        <div class="flex items-center gap-1.5 shrink-0">
            <?php if ($folder_embed_url === ''): ?>
                <button type="button" onclick="toggleSearchBar()" class="w-9 h-9 rounded-xl bg-indigo-50 dark:bg-indigo-500/20 text-indigo-600 dark:text-cyan-300 flex items-center justify-center" title="Search in PDF (Ctrl+F)">
                    <i class="fas fa-search text-xs"></i>
                </button>
                <button type="button" id="zoom_out" class="hidden sm:flex w-8 h-9 rounded-xl bg-slate-100 dark:bg-white/10 text-slate-700 dark:text-slate-200 items-center justify-center" title="Zoom Out"><i class="fas fa-minus text-xs"></i></button>
                <span id="zoom_percentage" class="text-[11px] font-mono text-slate-600 dark:text-slate-300 w-10 text-center hidden md:inline">100%</span>
                <button type="button" id="zoom_in" class="hidden sm:flex w-8 h-9 rounded-xl bg-slate-100 dark:bg-white/10 text-slate-700 dark:text-slate-200 items-center justify-center" title="Zoom In"><i class="fas fa-plus text-xs"></i></button>
                <button type="button" id="eye_mode_btn" onclick="cycleReadingMode()" class="w-9 h-9 rounded-xl bg-slate-100 dark:bg-white/10 text-amber-500 flex items-center justify-center" title="Day / Sepia / Night Mode"><i class="fas fa-adjust text-xs"></i></button>
                <button type="button" id="bm_page_btn" onclick="togglePageBookmark()" class="w-9 h-9 rounded-xl bg-slate-100 dark:bg-white/10 text-slate-500 dark:text-slate-300 flex items-center justify-center" title="Bookmark Current Page"><i class="far fa-bookmark text-xs"></i></button>
            <?php endif; ?>
            <button type="button" onclick="toggleReaderFullscreen()" class="hidden sm:flex w-9 h-9 rounded-xl bg-slate-100 dark:bg-white/10 text-slate-700 dark:text-slate-200 items-center justify-center" title="Fullscreen"><i class="fas fa-expand text-xs"></i></button>
            <?php if ($authorized && $pdf_stream_url !== ''): ?>
                <button type="button" id="pdf_vault_btn" onclick="savePdfToEncryptedVault()" class="px-3 h-9 bg-gradient-to-r from-emerald-600 to-cyan-600 text-white rounded-xl text-[11px] font-extrabold uppercase flex items-center gap-1.5 shadow">
                    <i class="fas fa-shield-alt"></i><span class="hidden sm:inline">Save Offline</span>
                </button>
            <?php endif; ?>
        </div>
    </header>

    <?php if ($authorized && $folder_embed_url === ''): ?>
    <!-- In-PDF Full-Text Search Bar + Page Jumper -->
    <div id="pdf_search_bar" class="hidden bg-white dark:bg-slate-900 border-b border-slate-200 dark:border-white/10 px-3 sm:px-5 py-2 flex flex-wrap items-center justify-between gap-2 z-30 shadow-sm">
        <form onsubmit="runPdfSearch(event)" class="flex items-center gap-1.5 flex-1 min-w-[220px]">
            <input id="pdf_find_inp" type="search" placeholder="Search word or topic inside PDF..." class="flex-1 bg-slate-100 dark:bg-slate-800 border border-slate-200 dark:border-white/10 rounded-xl px-3 py-1.5 text-xs font-bold text-slate-900 dark:text-white focus:outline-none">
            <button type="submit" class="px-3 py-1.5 rounded-xl bg-indigo-600 text-white text-[11px] font-extrabold uppercase">Find</button>
        </form>
        <div class="flex items-center gap-1.5 text-xs">
            <span id="pdf_search_status" class="text-[11px] font-bold text-slate-500 dark:text-slate-300 px-1"></span>
            <button type="button" onclick="stepSearchMatch(-1)" class="w-8 h-8 rounded-lg bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-200 flex items-center justify-center"><i class="fas fa-chevron-up text-xs"></i></button>
            <button type="button" onclick="stepSearchMatch(1)" class="w-8 h-8 rounded-lg bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-200 flex items-center justify-center"><i class="fas fa-chevron-down text-xs"></i></button>
            <button type="button" onclick="toggleSearchBar(false)" class="w-8 h-8 rounded-lg text-slate-400 hover:text-rose-500 flex items-center justify-center"><i class="fas fa-times text-xs"></i></button>
        </div>
    </div>

    <!-- Bottom Quick Controls Bar (Mobile Zoom + Page Jump + Saved Bookmarks) -->
    <div id="pdf_bottom_dock" class="hidden bg-white/95 dark:bg-slate-950/95 border-t border-slate-200 dark:border-white/10 px-3 py-1.5 flex items-center justify-between gap-2 text-xs shrink-0 z-30">
        <div class="flex items-center gap-1.5">
            <button type="button" onclick="jumpRelative(-1)" class="px-2.5 py-1 rounded-lg bg-slate-100 dark:bg-white/10 font-bold"><i class="fas fa-chevron-left"></i></button>
            <input id="jump_page_inp" type="number" min="1" value="1" onchange="jumpToPage(this.value)" class="w-12 text-center bg-slate-100 dark:bg-white/10 rounded-lg py-1 font-mono text-xs font-bold">
            <span id="jump_total_lbl" class="text-[11px] font-mono text-slate-500">/ 1</span>
            <button type="button" onclick="jumpRelative(1)" class="px-2.5 py-1 rounded-lg bg-slate-100 dark:bg-white/10 font-bold"><i class="fas fa-chevron-right"></i></button>
        </div>
        <div id="bm_pills_row" class="flex items-center gap-1 overflow-x-auto max-w-[180px] sm:max-w-xs"></div>
        <div class="flex items-center gap-1 sm:hidden">
            <button type="button" onclick="document.getElementById('zoom_out').click()" class="w-8 h-7 rounded-lg bg-slate-100 dark:bg-white/10 text-[11px]"><i class="fas fa-search-minus"></i></button>
            <button type="button" onclick="document.getElementById('zoom_in').click()" class="w-8 h-7 rounded-lg bg-slate-100 dark:bg-white/10 text-[11px]"><i class="fas fa-search-plus"></i></button>
        </div>
    </div>
    <?php endif; ?>

    <?php if (!$authorized): ?>
        <div class="flex-1 flex items-center justify-center p-6">
            <div class="text-center p-6 bg-slate-900/90 border border-white/15 rounded-3xl max-w-sm space-y-3">
                <div class="w-12 h-12 bg-amber-500/20 text-amber-300 rounded-2xl flex items-center justify-center text-lg mx-auto"><i class="fas fa-lock"></i></div>
                <h2 class="font-extrabold text-sm text-white">Course Enrollment Required</h2>
                <p class="text-xs text-slate-300">Unlock this course to read full PDF notes and save them into your encrypted offline vault.</p>
                <a href="buy.php?course_id=<?php echo $course_id; ?>" class="inline-block px-5 py-2.5 bg-gradient-to-r from-cyan-500 to-indigo-600 text-white text-xs font-extrabold uppercase rounded-xl">Unlock Course</a>
            </div>
        </div>
    <?php elseif ($folder_embed_url !== ''): ?>
        <div class="flex-1 w-full bg-slate-900 relative overflow-hidden">
            <iframe src="<?php echo htmlspecialchars($folder_embed_url); ?>" class="w-full h-full border-0" allow="autoplay"></iframe>
        </div>
    <?php else: ?>
        <div id="loading_overlay" class="flex-1 flex flex-col items-center justify-center space-y-3 p-6 text-center">
            <div class="w-11 h-11 border-4 border-indigo-200 dark:border-white/10 border-t-indigo-600 dark:border-t-cyan-400 rounded-full animate-spin"></div>
            <p id="load_status_txt" class="text-xs font-extrabold uppercase tracking-widest text-slate-500 dark:text-slate-300">Loading PDF Stream...</p>
        </div>

        <main id="pdf_viewport" class="hidden flex-1 overflow-y-auto px-2.5 sm:px-6 py-4 flex flex-col items-center space-y-4 relative order-2"></main>

        <div class="pointer-events-none fixed bottom-12 right-3 z-30 px-2.5 py-1 rounded-full bg-black/45 text-[10px] font-mono text-white/55">
            <?php echo htmlspecialchars($user_name . ' • #' . $user_id); ?>
        </div>

        <script>
            const pdfStreamUrl = <?php echo json_encode($pdf_stream_url); ?>;
            const PDF_VAULT_ID = <?php echo json_encode($vault_item_id); ?>;
            const PDF_VAULT_TITLE = <?php echo json_encode($note_title); ?>;
            const PDF_DRIVE_FALLBACK_ID = <?php echo json_encode($drive_fallback_id); ?>;
            const PDF_WATERMARK_LABEL = <?php echo json_encode($user_name . ' • #' . $user_id . ' • BEU'); ?>;
            const PDF_VAULT_UID = <?php echo intval($user_id); ?>;
            const PDF_COURSE_ID = <?php echo intval($course_id); ?>;

            const viewport = document.getElementById('pdf_viewport');
            const loadingOverlay = document.getElementById('loading_overlay');
            const loadStatusTxt = document.getElementById('load_status_txt');
            const zoomPercentage = document.getElementById('zoom_percentage');
            const pageCounter = document.getElementById('pdf_page_counter');
            const jumpInp = document.getElementById('jump_page_inp');
            const jumpTotalLbl = document.getElementById('jump_total_lbl');

            let pdfDoc = null;
            let currentScale = 1.1;
            let currentPage = 1;
            let readingMode = localStorage.getItem('beu_pdf_eye_mode') || 'day';
            let pageContainers = [];
            let renderedPages = new Set();
            let renderingPages = new Set();
            let pageObserver = null;
            let activeVaultRevoke = null;

            // Search state
            let searchMatches = []; // [{pageNum, rects:[{left,top,width,height}], snippet}]
            let activeMatchIdx = -1;
            let activeSearchQuery = '';

            document.addEventListener('keydown', function(e) {
                if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'f') {
                    e.preventDefault();
                    toggleSearchBar(true);
                }
                if ((e.ctrlKey || e.metaKey) && ['s', 'p', 'u'].includes(e.key.toLowerCase())) {
                    e.preventDefault();
                }
            });

            function toggleReaderFullscreen() {
                if (!document.fullscreenElement) {
                    document.documentElement.requestFullscreen?.().catch(() => {});
                } else {
                    document.exitFullscreen?.().catch(() => {});
                }
            }

            function applyReadingMode() {
                viewport.classList.remove('pdf-mode-sepia', 'pdf-mode-night');
                if (readingMode === 'sepia') viewport.classList.add('pdf-mode-sepia');
                else if (readingMode === 'night') viewport.classList.add('pdf-mode-night');
            }
            function cycleReadingMode() {
                const modes = ['day', 'sepia', 'night'];
                readingMode = modes[(modes.indexOf(readingMode) + 1) % modes.length];
                localStorage.setItem('beu_pdf_eye_mode', readingMode);
                applyReadingMode();
            }

            function toggleSearchBar(force) {
                const bar = document.getElementById('pdf_search_bar');
                if (!bar) return;
                const show = typeof force === 'boolean' ? force : bar.classList.contains('hidden');
                bar.classList.toggle('hidden', !show);
                if (show) setTimeout(() => document.getElementById('pdf_find_inp')?.focus(), 40);
                else clearSearchHighlights();
            }

            function clearSearchHighlights() {
                document.querySelectorAll('.pdf-hl-layer').forEach(el => { el.innerHTML = ''; });
            }

            async function runPdfSearch(e) {
                if (e) e.preventDefault();
                if (!pdfDoc) return;
                const q = (document.getElementById('pdf_find_inp')?.value || '').trim().toLowerCase();
                const statusEl = document.getElementById('pdf_search_status');
                searchMatches = [];
                activeMatchIdx = -1;
                clearSearchHighlights();
                if (!q) { statusEl.textContent = ''; return; }
                activeSearchQuery = q;

                statusEl.textContent = 'Scanning 1/' + pdfDoc.numPages + '...';
                for (let p = 1; p <= pdfDoc.numPages; p++) {
                    if (p % 5 === 0) statusEl.textContent = 'Scanning ' + p + '/' + pdfDoc.numPages + '...';
                    const page = await pdfDoc.getPage(p);
                    const tc = await page.getTextContent();
                    const vp = page.getViewport({ scale: currentScale });
                    (tc.items || []).forEach(item => {
                        const str = String(item.str || '');
                        if (str.toLowerCase().includes(q)) {
                            const tx = pdfjsLib.Util.transform(vp.transform, item.transform);
                            const x = tx[4];
                            const h = Math.max(12, Math.hypot(tx[2], tx[3]) || (item.height * currentScale));
                            const y = tx[5] - h;
                            const w = Math.max(20, (item.width || 40) * currentScale);
                            searchMatches.push({ pageNum: p, rect: { left: x, top: y, width: w, height: h }, text: str });
                        }
                    });
                }

                if (!searchMatches.length) {
                    statusEl.textContent = '0 matches';
                } else {
                    activeMatchIdx = 0;
                    await renderHighlightsAndJump();
                }
            }

            async function stepSearchMatch(delta) {
                if (!searchMatches.length) return;
                activeMatchIdx = (activeMatchIdx + delta + searchMatches.length) % searchMatches.length;
                await renderHighlightsAndJump();
            }

            async function renderHighlightsAndJump() {
                const statusEl = document.getElementById('pdf_search_status');
                statusEl.textContent = (activeMatchIdx + 1) + ' / ' + searchMatches.length;
                clearSearchHighlights();
                const active = searchMatches[activeMatchIdx];
                await ensurePageRendered(active.pageNum);

                searchMatches.forEach((m, idx) => {
                    const box = pageContainers[m.pageNum - 1];
                    if (!box) return;
                    const layer = box.querySelector('.pdf-hl-layer');
                    if (!layer) return;
                    const div = document.createElement('div');
                    div.className = 'pdf-hl-rect' + (idx === activeMatchIdx ? ' active' : '');
                    div.style.left = m.rect.left + 'px';
                    div.style.top = m.rect.top + 'px';
                    div.style.width = m.rect.width + 'px';
                    div.style.height = m.rect.height + 'px';
                    layer.appendChild(div);
                });
                jumpToPage(active.pageNum);
            }

            function getBmKey() { return 'beu_pdf_bm_u' + PDF_VAULT_UID + '_' + PDF_VAULT_ID; }
            function getSavedPages() { try { return JSON.parse(localStorage.getItem(getBmKey()) || '[]'); } catch { return []; } }
            function renderBookmarksBar() {
                const row = document.getElementById('bm_pills_row');
                const btn = document.getElementById('bm_page_btn');
                const list = getSavedPages();
                if (btn) {
                    const marked = list.includes(currentPage);
                    btn.innerHTML = marked ? '<i class="fas fa-bookmark text-amber-400 text-xs"></i>' : '<i class="far fa-bookmark text-xs"></i>';
                }
                if (row) {
                    row.innerHTML = list.map(p => `<button type="button" onclick="jumpToPage(${p})" class="px-2 py-0.5 rounded bg-amber-500/20 text-amber-600 dark:text-amber-300 text-[10px] font-black shrink-0">P${p}</button>`).join('');
                }
            }
            function togglePageBookmark() {
                let list = getSavedPages();
                if (list.includes(currentPage)) list = list.filter(x => x !== currentPage);
                else list.push(currentPage);
                list.sort((a, b) => a - b);
                localStorage.setItem(getBmKey(), JSON.stringify(list));
                renderBookmarksBar();
            }

            function updateCurrentPageUI(p) {
                currentPage = p;
                if (pageCounter) {
                    pageCounter.textContent = '• P' + p + '/' + (pdfDoc ? pdfDoc.numPages : 1);
                    pageCounter.classList.remove('hidden');
                }
                if (jumpInp && document.activeElement !== jumpInp) jumpInp.value = p;
                renderBookmarksBar();
            }

            function jumpToPage(num) {
                if (!pdfDoc) return;
                const p = Math.max(1, Math.min(pdfDoc.numPages, parseInt(num, 10) || 1));
                const el = pageContainers[p - 1];
                if (el) {
                    el.scrollIntoView({ behavior: 'smooth', block: 'start' });
                    ensurePageRendered(p);
                    updateCurrentPageUI(p);
                }
            }
            function jumpRelative(delta) { jumpToPage(currentPage + delta); }

            async function ensurePageRendered(pNum) {
                if (!pdfDoc || renderedPages.has(pNum) || renderingPages.has(pNum)) return;
                const box = pageContainers[pNum - 1];
                if (!box) return;
                renderingPages.add(pNum);
                try {
                    const page = await pdfDoc.getPage(pNum);
                    const vp = page.getViewport({ scale: currentScale });
                    const dpr = Math.min(3, Math.max(2, window.devicePixelRatio || 1));
                    const wCss = Math.floor(vp.width);
                    const hCss = Math.floor(vp.height);
                    const canvas = box.querySelector('canvas');
                    canvas.width = Math.floor(vp.width * dpr);
                    canvas.height = Math.floor(vp.height * dpr);
                    canvas.style.width = wCss + 'px';
                    canvas.style.height = hCss + 'px';
                    box.style.width = wCss + 'px';
                    box.style.minHeight = hCss + 'px';
                    const ctx = canvas.getContext('2d', { alpha: false });
                    await page.render({
                        canvasContext: ctx,
                        viewport: vp,
                        transform: [dpr, 0, 0, dpr, 0, 0]
                    }).promise;
                    renderedPages.add(pNum);
                } catch (e) {}
                renderingPages.delete(pNum);
            }

            async function buildLazyPages() {
                if (!pdfDoc) return;
                if (pageObserver) pageObserver.disconnect();
                renderedPages.clear();
                renderingPages.clear();
                viewport.innerHTML = '';
                pageContainers = [];

                const p1 = await pdfDoc.getPage(1);
                const vp1 = p1.getViewport({ scale: currentScale });
                const p1W = Math.floor(vp1.width);
                const p1H = Math.floor(vp1.height);

                for (let n = 1; n <= pdfDoc.numPages; n++) {
                    const box = document.createElement('div');
                    box.className = 'pdf-page-box shrink-0';
                    box.dataset.pageNum = String(n);
                    box.style.width = p1W + 'px';
                    box.style.minHeight = p1H + 'px';

                    const canvas = document.createElement('canvas');
                    canvas.className = 'block max-w-full h-auto';
                    const hl = document.createElement('div');
                    hl.className = 'pdf-hl-layer';
                    const tag = document.createElement('span');
                    tag.className = 'absolute top-2 left-2 px-2 py-0.5 rounded bg-black/45 text-[10px] font-mono text-white pointer-events-none z-10';
                    tag.textContent = 'P' + n;

                    box.appendChild(canvas);
                    box.appendChild(hl);
                    box.appendChild(tag);
                    viewport.appendChild(box);
                    pageContainers.push(box);
                }

                pageObserver = new IntersectionObserver((entries) => {
                    entries.forEach(ent => {
                        if (ent.isIntersecting) {
                            const pn = parseInt(ent.target.dataset.pageNum, 10);
                            ensurePageRendered(pn);
                            ensurePageRendered(pn + 1);
                            updateCurrentPageUI(pn);
                        }
                    });
                }, { root: viewport, rootMargin: '450px 0px' });

                pageContainers.forEach(b => pageObserver.observe(b));
                await ensurePageRendered(1);
                if (pdfDoc.numPages > 1) ensurePageRendered(2);
                updateCurrentPageUI(1);
                if (activeSearchQuery && searchMatches.length) renderHighlightsAndJump();
            }

            async function fitToWidthAndInit() {
                if (!pdfDoc) return;
                const w = Math.max(260, viewport.clientWidth - 28);
                const page = await pdfDoc.getPage(1);
                const nativeW = page.getViewport({ scale: 1.0 }).width;
                currentScale = Math.min(2.2, Math.max(0.55, w / nativeW));
                if (zoomPercentage) zoomPercentage.textContent = Math.round(currentScale * 100) + '%';
                if (jumpTotalLbl) jumpTotalLbl.textContent = '/ ' + pdfDoc.numPages;
                document.getElementById('pdf_bottom_dock')?.classList.remove('hidden');
                applyReadingMode();
                await buildLazyPages();
            }

            function b64ToUint8(b64) {
                const bin = atob(b64);
                const arr = new Uint8Array(bin.length);
                for (let i = 0; i < bin.length; i++) arr[i] = bin.charCodeAt(i);
                return arr;
            }

            async function initPdfReader() {
                if (!window.pdfjsLib) {
                    loadingOverlay.innerHTML = '<p class="text-xs text-rose-400 font-bold">PDF engine failed to load. Check internet connection.</p>';
                    return;
                }
                let srcUrl = pdfStreamUrl;
                let fromVault = false;
                if (window.BeuVault && PDF_VAULT_ID && window.BeuVault.isSupported()) {
                    try {
                        if (await window.BeuVault.hasItem(PDF_VAULT_ID, PDF_VAULT_UID)) {
                            loadStatusTxt.textContent = 'Opening Instantly From Encrypted Vault...';
                            const dec = await window.BeuVault.openDecryptedBlobUrl(PDF_VAULT_ID, PDF_VAULT_UID);
                            activeVaultRevoke = dec.revoke;
                            srcUrl = dec.url;
                            fromVault = true;
                        }
                    } catch (e) {}
                }

                try {
                    let docOpts = { url: srcUrl, withCredentials: true };
                    // If streaming via pdf_stream.php, probe size first so huge 5-50MB PDFs stream via <=1.2MB Range chunks!
                    if (!fromVault && srcUrl.indexOf('pdf_stream.php') !== -1) {
                        const sep = srcUrl.indexOf('?') !== -1 ? '&' : '?';
                        const metaResp = await fetch(srcUrl + sep + 'meta=1', { credentials: 'same-origin' });
                        const meta = await metaResp.json();
                        if (!meta || !meta.ok) {
                            throw new Error((meta && meta.message) || 'PDF could not be loaded or is missing.');
                        }
                        const totalLen = Number(meta.length || 0);
                        if (totalLen > 2400000 && window.pdfjsLib.PDFDataRangeTransport) {
                            loadStatusTxt.textContent = 'Streaming Large PDF (' + (totalLen / 1048576).toFixed(1) + ' MB)...';
                            const initBytes = b64ToUint8(meta.head_b64 || '');
                            const transport = new pdfjsLib.PDFDataRangeTransport(totalLen, initBytes);
                            transport.requestDataRange = async function(begin, end) {
                                // 3.0 MB slice keeps well below Vercel 4.5MB response cap while slashing Drive round trips!
                                const MAX_SLICE = 3145728;
                                try {
                                    let pos = begin;
                                    while (pos < end) {
                                        const sliceEnd = Math.min(end - 1, pos + MAX_SLICE - 1);
                                        let buf = null;
                                        let lastErr = null;
                                        for (let attempt = 0; attempt < 3; attempt++) {
                                            try {
                                                const cr = await fetch(srcUrl + sep + 'r=' + pos + '-' + sliceEnd, { credentials: 'same-origin' });
                                                if (!cr.ok) throw new Error('HTTP ' + cr.status);
                                                buf = new Uint8Array(await cr.arrayBuffer());
                                                break;
                                            } catch (ae) {
                                                lastErr = ae;
                                                await new Promise(res => setTimeout(res, 400 * (attempt + 1)));
                                            }
                                        }
                                        if (!buf) throw (lastErr || new Error('Chunk load failed'));
                                        this.onDataRange(pos, buf);
                                        pos += buf.byteLength;
                                        if (buf.byteLength === 0) break;
                                    }
                                } catch (re) {
                                    this.abort();
                                }
                            };
                            docOpts = { length: totalLen, range: transport, rangeChunkSize: 2097152, disableStream: true };
                        }
                    }

                    const pdf = await pdfjsLib.getDocument(docOpts).promise;
                    pdfDoc = pdf;
                    loadingOverlay.classList.add('hidden');
                    viewport.classList.remove('hidden');
                    if (window.BeuAntiCapture) window.BeuAntiCapture.mountWatermark(PDF_WATERMARK_LABEL);
                    await fitToWidthAndInit();
                } catch (err) {
                    // Seamless in-app fallback for oversized 30-100MB+ PDFs where cloud byte-range proxy times out:
                    // Sandboxed iframe WITHOUT allow-popups so Drive cannot open a new window + opaque top-right corner guard!
                    if (PDF_DRIVE_FALLBACK_ID && !fromVault) {
                        loadingOverlay.classList.add('hidden');
                        viewport.classList.remove('hidden');
                        viewport.className = 'flex-1 w-full bg-slate-950 relative overflow-hidden p-0';
                        viewport.innerHTML = `
                            <div class="relative w-full h-full">
                                <iframe src="https://drive.google.com/file/d/${encodeURIComponent(PDF_DRIVE_FALLBACK_ID)}/preview"
                                    sandbox="allow-scripts allow-same-origin"
                                    class="w-full h-full border-0"
                                    allow="autoplay"></iframe>
                                <div class="absolute top-0 right-0 w-24 h-16 bg-slate-950/95 flex items-center justify-center border-b border-l border-white/10 rounded-bl-2xl pointer-events-auto select-none z-20" title="In-App Protected Reader">
                                    <span class="text-[10px] font-black uppercase tracking-wider text-cyan-300"><i class="fas fa-shield-alt mr-1"></i>BEU</span>
                                </div>
                            </div>`;
                        if (window.BeuAntiCapture) window.BeuAntiCapture.mountWatermark(PDF_WATERMARK_LABEL);
                        return;
                    }
                    loadingOverlay.innerHTML = `
                        <div class="max-w-sm space-y-3">
                            <div class="w-12 h-12 rounded-2xl bg-rose-500/20 text-rose-400 flex items-center justify-center mx-auto text-xl"><i class="fas fa-file-excel"></i></div>
                            <p class="text-sm font-extrabold text-white">Could Not Open PDF</p>
                            <p class="text-xs text-slate-400">${String(err?.message || 'The file may be damaged or temporarily unreachable.')}</p>
                            <div class="flex gap-2 justify-center">
                                <button onclick="location.reload()" class="px-4 py-2 bg-indigo-600 text-white rounded-xl text-xs font-extrabold uppercase">Retry</button>
                                <button onclick="history.back()" class="px-4 py-2 bg-slate-800 text-slate-200 rounded-xl text-xs font-extrabold uppercase">Go Back</button>
                            </div>
                        </div>`;
                }
            }

            document.getElementById('zoom_in')?.addEventListener('click', () => {
                if (!pdfDoc || currentScale >= 2.8) return;
                currentScale = Math.min(2.8, currentScale + 0.2);
                if (zoomPercentage) zoomPercentage.textContent = Math.round(currentScale * 100) + '%';
                buildLazyPages();
            });
            document.getElementById('zoom_out')?.addEventListener('click', () => {
                if (!pdfDoc || currentScale <= 0.45) return;
                currentScale = Math.max(0.45, currentScale - 0.2);
                if (zoomPercentage) zoomPercentage.textContent = Math.round(currentScale * 100) + '%';
                buildLazyPages();
            });

            window.addEventListener('pagehide', () => { if (activeVaultRevoke) activeVaultRevoke(); });
            document.addEventListener('DOMContentLoaded', initPdfReader);
        </script>
    <?php endif; ?>

    <script>
        async function syncPdfVaultBtn() {
            const btn = document.getElementById('pdf_vault_btn');
            const id = <?php echo json_encode($vault_item_id); ?>;
            const uid = <?php echo intval($user_id); ?>;
            if (!btn || !id || !window.BeuVault) return;
            if (await window.BeuVault.hasItem(id, uid)) {
                btn.innerHTML = '<i class="fas fa-check-circle"></i><span class="hidden sm:inline ml-1">In Vault</span>';
                btn.className = 'px-3 h-9 bg-emerald-600 text-white rounded-xl text-[11px] font-extrabold uppercase flex items-center gap-1.5 shadow';
            }
        }

        async function savePdfToEncryptedVault() {
            const btn = document.getElementById('pdf_vault_btn');
            const id = <?php echo json_encode($vault_item_id); ?>;
            const url = <?php echo json_encode($pdf_stream_url); ?>;
            const title = <?php echo json_encode($note_title); ?>;
            const uid = <?php echo intval($user_id); ?>;
            const cid = <?php echo intval($course_id); ?>;
            if (!btn || !window.BeuVault || !window.BeuVault.isSupported()) {
                alert('Encrypted Offline Vault requires HTTPS.');
                return;
            }
            if (await window.BeuVault.hasItem(id, uid)) {
                window.location.href = 'vault.php';
                return;
            }
            btn.disabled = true;
            try {
                await window.BeuVault.saveEncryptedItem({
                    id: id, ownerId: uid, kind: 'pdf', courseId: cid,
                    title: title, subtitle: 'BEU Encrypted Study PDF', url: url, mimeType: 'application/pdf'
                }, (pct) => {
                    btn.innerHTML = '<i class="fas fa-circle-notch animate-spin"></i><span class="ml-1">' + pct + '%</span>';
                });
                syncPdfVaultBtn();
            } catch (e) {
                alert(e.message || 'Could not encrypt PDF offline.');
                btn.innerHTML = '<i class="fas fa-shield-alt"></i><span class="hidden sm:inline ml-1">Save Offline</span>';
            }
            btn.disabled = false;
        }
        document.addEventListener('DOMContentLoaded', syncPdfVaultBtn);
    </script>
</body>
</html>
