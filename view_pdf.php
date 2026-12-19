<?php
// /view_pdf.php - Secure PDF Reader + Encrypted In-App Vault Saver + Night Study Mode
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
$vault_fetch_url = '';
$vault_item_id = '';
$iframe_preview_url = '';
$authorized = false;
$is_protected_note = false;
$course_id = intval($_GET['course_id'] ?? 0);

function extract_drive_id_and_preview(string $url): ?array {
    if (preg_match('/drive\.google\.com\/file\/d\/([a-zA-Z0-9_-]+)/', $url, $m)) {
        return ['id' => $m[1], 'preview' => 'https://drive.google.com/file/d/' . $m[1] . '/preview'];
    }
    if (preg_match('/drive\.google\.com\/(?:open|uc)\?(?:.*&)?id=([a-zA-Z0-9_-]+)/', $url, $m)) {
        return ['id' => $m[1], 'preview' => 'https://drive.google.com/file/d/' . $m[1] . '/preview'];
    }
    if (preg_match('/drive\.google\.com\/(?:drive\/(?:u\/\d+\/)?folders\/|folderview\?id=)([a-zA-Z0-9_-]{12,})/', $url, $m)) {
        return ['id' => '', 'preview' => 'https://drive.google.com/embeddedfolderview?id=' . $m[1] . '#list'];
    }
    return null;
}

if ($drive_url !== '') {
    $parsed_drive = extract_drive_id_and_preview($drive_url);
    if ($parsed_drive) {
        $iframe_preview_url = $parsed_drive['preview'];
        if (!empty($parsed_drive['id'])) {
            $vault_fetch_url = 'pdf_stream.php?drive_id=' . urlencode($parsed_drive['id']);
            $vault_item_id = 'drv_' . $parsed_drive['id'];
        }
        $authorized = true;
    } elseif (validate_remote_media_url($drive_url)) {
        $pdf_stream_url = $drive_url;
        $vault_fetch_url = $drive_url;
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
        $vault_fetch_url = $pdf_stream_url;
        $vault_item_id = 'pub_' . substr(md5($public_file), 0, 12);
        $authorized = true;
    } else {
        die('Invalid PDF file requested.');
    }
} elseif ($note_id > 0) {
    $is_protected_note = true;
    try {
        $stmt = $db->prepare("SELECT n.*, c.course_id FROM notes n JOIN chapters c ON n.chapter_id = c.id WHERE n.id = ?");
        $stmt->execute([$note_id]);
        $note = $stmt->fetch();
        if (!$note) {
            die('PDF note not found.');
        }
        $note_title = $note['title'];
        $course_id = (int)$note['course_id'];
        $authorized = !empty($note['is_free_preview']) || is_admin_logged_in() || ($user_id > 0 && has_course_access($db, $user_id, $course_id));
        if (!$authorized && $user_id === 0) {
            header("Location: login.php?redirect=" . urlencode("view_pdf.php?note_id=$note_id"));
            exit;
        }

        if ($note['filename'] === 'LINKED' && !empty($note['pdf_url'])) {
            $drive_info = extract_drive_id_and_preview($note['pdf_url']);
            if ($drive_info) {
                $iframe_preview_url = $drive_info['preview'];
                if (!empty($drive_info['id'])) {
                    $vault_fetch_url = 'pdf_stream.php?note_id=' . $note_id;
                    $vault_item_id = 'note_' . $note_id;
                }
            } else {
                $pdf_stream_url = "pdf_stream.php?note_id=" . $note_id;
                $vault_fetch_url = $pdf_stream_url;
                $vault_item_id = 'note_' . $note_id;
            }
        } else {
            $pdf_stream_url = "pdf_stream.php?note_id=" . $note_id;
            $vault_fetch_url = $pdf_stream_url;
            $vault_item_id = 'note_' . $note_id;
        }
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
    <title><?php echo htmlspecialchars($note_title); ?> | PDF Reader</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="assets/beu_vault.js?v=1"></script>
    <?php if ($iframe_preview_url === ''): ?>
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
        .pdf-night canvas { filter: invert(0.92) hue-rotate(180deg); }
        @media print { body.protected-pdf { display: none !important; } }
    </style>
</head>
<body class="flex flex-col h-screen <?php echo $is_protected_note ? 'protected-pdf' : ''; ?>" oncontextmenu="return false">

    <header class="bg-white/95 dark:bg-slate-950/95 backdrop-blur-xl border-b border-slate-200 dark:border-white/10 px-3 sm:px-5 py-2.5 flex items-center justify-between gap-2 shrink-0 z-40">
        <div class="flex items-center space-x-2.5 min-w-0">
            <button type="button" onclick="if (history.length > 1) { history.back(); } else { window.location.href='<?php echo $course_id ? "watch.php?course_id=$course_id" : "notes.php"; ?>'; }" class="w-9 h-9 rounded-xl bg-slate-100 dark:bg-white/10 text-slate-700 dark:text-slate-200 flex items-center justify-center shrink-0">
                <i class="fas fa-arrow-left text-xs"></i>
            </button>
            <div class="min-w-0">
                <h1 class="font-extrabold text-xs sm:text-sm text-slate-900 dark:text-white truncate max-w-[140px] sm:max-w-md"><?php echo htmlspecialchars($note_title); ?></h1>
                <p class="text-[10px] font-bold text-indigo-600 dark:text-cyan-300 uppercase tracking-widest">
                    <?php echo $is_protected_note ? 'In-App Protected Reader' : 'BEU Study PDF Reader'; ?>
                    <span id="pdf_page_badge" class="hidden ml-1 text-slate-500 dark:text-slate-400"></span>
                </p>
            </div>
        </div>

        <div class="flex items-center space-x-1.5 shrink-0">
            <?php if ($iframe_preview_url === ''): ?>
                <button id="zoom_out" class="w-8 h-8 bg-slate-100 dark:bg-white/10 text-slate-700 dark:text-slate-200 rounded-lg flex items-center justify-center" title="Zoom Out"><i class="fas fa-search-minus text-xs"></i></button>
                <span id="zoom_percentage" class="text-[10px] font-mono text-slate-600 dark:text-slate-300 w-9 text-center hidden sm:inline">100%</span>
                <button id="zoom_in" class="w-8 h-8 bg-slate-100 dark:bg-white/10 text-slate-700 dark:text-slate-200 rounded-lg flex items-center justify-center" title="Zoom In"><i class="fas fa-search-plus text-xs"></i></button>
                <button id="night_pdf_btn" type="button" onclick="toggleNightPdf()" class="w-8 h-8 bg-slate-100 dark:bg-white/10 text-indigo-500 dark:text-amber-300 rounded-lg flex items-center justify-center" title="Hostel Night Reading Filter"><i class="fas fa-moon text-xs"></i></button>
            <?php else: ?>
                <a href="<?php echo htmlspecialchars($iframe_preview_url); ?>" target="_blank" rel="noopener" class="px-2.5 py-2 bg-sky-50 dark:bg-cyan-500/20 border border-sky-200 dark:border-cyan-400/40 text-sky-700 dark:text-cyan-200 rounded-xl text-[10px] font-extrabold uppercase">
                    <i class="fas fa-expand"></i><span class="hidden sm:inline ml-1">Fullscreen</span>
                </a>
            <?php endif; ?>

            <?php if ($authorized && $vault_fetch_url !== ''): ?>
                <button type="button" id="pdf_vault_btn" onclick="savePdfToEncryptedVault()" class="px-3 py-2 bg-gradient-to-r from-emerald-600 to-cyan-600 text-white rounded-xl text-[10px] font-extrabold uppercase flex items-center gap-1 shadow">
                    <i class="fas fa-shield-alt"></i><span class="hidden sm:inline">Save Offline</span>
                </button>
            <?php endif; ?>
        </div>
    </header>

    <?php if (!$authorized): ?>
        <div class="flex-1 flex items-center justify-center p-6">
            <div class="text-center p-6 bg-slate-900/90 border border-white/15 rounded-3xl max-w-sm space-y-3">
                <div class="w-12 h-12 bg-amber-500/20 text-amber-300 rounded-2xl flex items-center justify-center text-lg mx-auto"><i class="fas fa-lock"></i></div>
                <h2 class="font-extrabold text-sm text-white">Course Enrollment Required</h2>
                <p class="text-xs text-slate-300">Unlock this course to read full PDF notes and save them into your encrypted offline vault.</p>
                <a href="buy.php?course_id=<?php echo $course_id; ?>" class="inline-block px-5 py-2.5 bg-gradient-to-r from-cyan-500 to-indigo-600 text-white text-xs font-extrabold uppercase rounded-xl">Unlock Course</a>
            </div>
        </div>
    <?php elseif ($iframe_preview_url !== ''): ?>
        <div class="flex-1 w-full bg-slate-900 relative">
            <iframe src="<?php echo htmlspecialchars($iframe_preview_url); ?>" class="w-full h-full border-0" allow="autoplay" allowfullscreen></iframe>
            <div class="pointer-events-none fixed bottom-3 left-3 z-30 px-2.5 py-1 rounded-full bg-black/45 text-[10px] font-mono text-white/50">
                <?php echo htmlspecialchars($user_name . ' • #' . $user_id); ?>
            </div>
        </div>
    <?php else: ?>
        <div id="loading_overlay" class="flex-1 flex flex-col items-center justify-center space-y-3">
            <div class="w-10 h-10 border-4 border-white/10 border-t-cyan-400 rounded-full animate-spin"></div>
            <p class="text-xs font-extrabold uppercase tracking-widest text-slate-400">Rendering Protected PDF...</p>
        </div>
        <main id="pdf_viewport" class="hidden flex-1 overflow-y-auto px-3 py-5 flex flex-col items-center space-y-4 relative"></main>
        <div class="pointer-events-none fixed bottom-3 right-3 z-30 px-2.5 py-1 rounded-full bg-black/40 text-[10px] font-mono text-white/50">
            <?php echo htmlspecialchars($user_name . ' • #' . $user_id); ?> • Protected
        </div>

        <script>
            const pdfUrl = <?php echo json_encode($pdf_stream_url); ?>;
            const viewport = document.getElementById('pdf_viewport');
            const loadingOverlay = document.getElementById('loading_overlay');
            const zoomPercentage = document.getElementById('zoom_percentage');
            const pageBadge = document.getElementById('pdf_page_badge');
            let pdfDoc = null;
            let currentScale = 1.1;

            document.addEventListener('keydown', function(e) {
                if ((e.ctrlKey || e.metaKey) && ['s', 'p', 'u'].includes(e.key.toLowerCase())) {
                    e.preventDefault();
                }
            });

            function toggleNightPdf() {
                viewport.classList.toggle('pdf-night');
            }

            function showNativeFallback() {
                loadingOverlay.classList.add('hidden');
                viewport.classList.remove('hidden');
                viewport.innerHTML = `
                    <div class="w-full max-w-4xl h-[82vh] rounded-2xl overflow-hidden border border-white/15 bg-slate-900">
                        <iframe src="${pdfUrl}#toolbar=0" class="w-full h-full border-0"></iframe>
                    </div>`;
            }

            if (window.pdfjsLib) {
                pdfjsLib.getDocument(pdfUrl).promise.then(pdf => {
                    pdfDoc = pdf;
                    loadingOverlay.classList.add('hidden');
                    viewport.classList.remove('hidden');
                    if (pageBadge) {
                        pageBadge.textContent = '• ' + pdf.numPages + ' Pages';
                        pageBadge.classList.remove('hidden');
                    }
                    fitToWidth();
                }).catch(showNativeFallback);
            } else {
                showNativeFallback();
            }

            function fitToWidth() {
                if (!pdfDoc) return;
                const w = Math.max(260, viewport.clientWidth - 28);
                pdfDoc.getPage(1).then(page => {
                    const nativeW = page.getViewport({ scale: 1.0 }).width;
                    currentScale = Math.min(2.2, Math.max(0.5, w / nativeW));
                    if (zoomPercentage) zoomPercentage.textContent = Math.round(currentScale * 100) + '%';
                    renderAllPages();
                });
            }

            async function renderAllPages() {
                viewport.innerHTML = '';
                for (let n = 1; n <= pdfDoc.numPages; n++) {
                    const box = document.createElement('div');
                    box.className = 'bg-white shadow-2xl rounded-xl overflow-hidden max-w-full relative';
                    const canvas = document.createElement('canvas');
                    canvas.className = 'block max-w-full h-auto';
                    box.appendChild(canvas);
                    viewport.appendChild(box);
                    const page = await pdfDoc.getPage(n);
                    const vp = page.getViewport({ scale: currentScale });
                    canvas.height = vp.height;
                    canvas.width = vp.width;
                    await page.render({ canvasContext: canvas.getContext('2d'), viewport: vp }).promise;
                }
            }

            document.getElementById('zoom_in')?.addEventListener('click', () => {
                if (!pdfDoc || currentScale >= 3.0) return;
                currentScale = Math.min(3.0, currentScale + 0.2);
                if (zoomPercentage) zoomPercentage.textContent = Math.round(currentScale * 100) + '%';
                renderAllPages();
            });
            document.getElementById('zoom_out')?.addEventListener('click', () => {
                if (!pdfDoc || currentScale <= 0.4) return;
                currentScale = Math.max(0.4, currentScale - 0.2);
                if (zoomPercentage) zoomPercentage.textContent = Math.round(currentScale * 100) + '%';
                renderAllPages();
            });
        </script>
    <?php endif; ?>

    <script>
        const PDF_VAULT_ID = <?php echo json_encode($vault_item_id); ?>;
        const PDF_VAULT_URL = <?php echo json_encode($vault_fetch_url); ?>;
        const PDF_VAULT_TITLE = <?php echo json_encode($note_title); ?>;
        const PDF_VAULT_UID = <?php echo intval($user_id); ?>;
        const PDF_COURSE_ID = <?php echo intval($course_id); ?>;

        async function syncPdfVaultBtn() {
            const btn = document.getElementById('pdf_vault_btn');
            if (!btn || !PDF_VAULT_ID || !window.BeuVault) return;
            if (await window.BeuVault.hasItem(PDF_VAULT_ID, PDF_VAULT_UID)) {
                btn.innerHTML = '<i class="fas fa-check-circle"></i><span class="hidden sm:inline ml-1">In Vault</span>';
                btn.className = 'px-3 py-2 bg-emerald-600 text-white rounded-xl text-[10px] font-extrabold uppercase flex items-center gap-1 shadow';
            }
        }

        async function savePdfToEncryptedVault() {
            const btn = document.getElementById('pdf_vault_btn');
            if (!btn || !window.BeuVault || !window.BeuVault.isSupported()) {
                alert('Encrypted Offline Vault requires HTTPS browser context.');
                return;
            }
            if (await window.BeuVault.hasItem(PDF_VAULT_ID, PDF_VAULT_UID)) {
                window.location.href = 'vault.php';
                return;
            }
            btn.disabled = true;
            try {
                await window.BeuVault.saveEncryptedItem({
                    id: PDF_VAULT_ID,
                    ownerId: PDF_VAULT_UID,
                    kind: 'pdf',
                    courseId: PDF_COURSE_ID,
                    title: PDF_VAULT_TITLE,
                    subtitle: 'BEU Encrypted Study PDF',
                    url: PDF_VAULT_URL,
                    mimeType: 'application/pdf'
                }, (pct) => {
                    btn.innerHTML = '<i class="fas fa-circle-notch animate-spin"></i><span class="ml-1">' + pct + '%</span>';
                });
                syncPdfVaultBtn();
            } catch (e) {
                alert(e.message || 'Could not encrypt this PDF offline.');
                btn.innerHTML = '<i class="fas fa-shield-alt"></i><span class="hidden sm:inline ml-1">Save Offline</span>';
            }
            btn.disabled = false;
        }
        document.addEventListener('DOMContentLoaded', syncPdfVaultBtn);
    </script>
</body>
</html>
