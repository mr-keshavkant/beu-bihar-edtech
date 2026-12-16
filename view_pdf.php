<?php
// /view_pdf.php - Universal Reliable PDF Reader (Local Binary PDFs + Google Drive /preview + Native Fallback)
require_once __DIR__ . '/common/config.php';

$note_id = intval($_GET['note_id'] ?? 0);
$public_file = basename(trim($_GET['file'] ?? ''));
$drive_url = trim($_GET['drive'] ?? '');

if (!isset($_SESSION['user_id']) && !is_admin_logged_in()) {
    header('Location: login.php?redirect=' . urlencode(basename($_SERVER['PHP_SELF']) . (!empty($_SERVER['QUERY_STRING']) ? '?' . $_SERVER['QUERY_STRING'] : '')));
    exit;
}

$note_title = trim($_GET['title'] ?? '') ?: 'BEU Study PDF Reader';
$pdf_stream_url = '';
$iframe_preview_url = '';
$authorized = false;
$course_id = 0;

function extract_drive_preview_url(string $url): ?string {
    if (preg_match('/drive\.google\.com\/file\/d\/([a-zA-Z0-9_-]+)/', $url, $m)) {
        return 'https://drive.google.com/file/d/' . $m[1] . '/preview';
    }
    if (preg_match('/drive\.google\.com\/(?:open|uc)\?(?:.*&)?id=([a-zA-Z0-9_-]+)/', $url, $m)) {
        return 'https://drive.google.com/file/d/' . $m[1] . '/preview';
    }
    if (preg_match('/drive\.google\.com\/(?:drive\/(?:u\/\d+\/)?folders\/|folderview\?id=)([a-zA-Z0-9_-]{12,})/', $url, $m)) {
        return 'https://drive.google.com/embeddedfolderview?id=' . $m[1] . '#list';
    }
    return null;
}

if ($drive_url !== '') {
    $parsed_drive = extract_drive_preview_url($drive_url);
    if ($parsed_drive) {
        $iframe_preview_url = $parsed_drive;
        $authorized = true;
    } elseif (validate_remote_media_url($drive_url)) {
        $pdf_stream_url = $drive_url;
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
        $authorized = true;
    } else {
        die('Invalid PDF file requested.');
    }
} elseif ($note_id > 0) {
    try {
        $stmt = $db->prepare("SELECT n.*, c.course_id FROM notes n JOIN chapters c ON n.chapter_id = c.id WHERE n.id = ?");
        $stmt->execute([$note_id]);
        $note = $stmt->fetch();
        if (!$note) {
            die('PDF note not found.');
        }
        $note_title = $note['title'];
        $course_id = (int)$note['course_id'];
        $user_id = intval($_SESSION['user_id'] ?? 0);
        $authorized = !empty($note['is_free_preview']) || is_admin_logged_in() || ($user_id > 0 && has_course_access($db, $user_id, $course_id));
        if (!$authorized && $user_id === 0) {
            header("Location: login.php?redirect=" . urlencode("view_pdf.php?note_id=$note_id"));
            exit;
        }

        if ($note['filename'] === 'LINKED' && !empty($note['pdf_url'])) {
            $drive_preview = extract_drive_preview_url($note['pdf_url']);
            if ($drive_preview) {
                $iframe_preview_url = $drive_preview;
            } else {
                $pdf_stream_url = "pdf_stream.php?note_id=" . $note_id;
            }
        } else {
            $pdf_stream_url = "pdf_stream.php?note_id=" . $note_id;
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
    <?php if ($iframe_preview_url === ''): ?>
        <script src="https://cdnjs.cloudflare.com/ajax/libs/pdf.js/2.16.105/pdf.min.js"></script>
        <script>
            if (window.pdfjsLib) {
                pdfjsLib.GlobalWorkerOptions.workerSrc = 'https://cdnjs.cloudflare.com/ajax/libs/pdf.js/2.16.105/pdf.worker.min.js';
            }
        </script>
    <?php endif; ?>
    <style>
        html, body { height: 100%; margin: 0; font-family: 'Plus Jakarta Sans', system-ui, sans-serif; background: #F1F5FD; color: #0F172A; overflow-x: clip; }
        html.dark, html.dark body { background: #06091A; color: #f8fafc; }
    </style>
</head>
<body class="flex flex-col h-screen">

    <header class="bg-white/90 dark:bg-slate-950/90 backdrop-blur-xl border-b border-slate-200 dark:border-white/10 px-3 sm:px-5 py-3 flex items-center justify-between gap-2 shrink-0 z-40">
        <div class="flex items-center space-x-3 min-w-0">
            <button type="button" onclick="if (history.length > 1) { history.back(); } else { window.location.href='<?php echo $course_id ? "watch.php?course_id=$course_id" : "notes.php"; ?>'; }" class="w-9 h-9 rounded-xl bg-slate-100 dark:bg-white/10 text-slate-700 dark:text-slate-200 hover:text-indigo-600 dark:hover:text-cyan-300 flex items-center justify-center shrink-0">
                <i class="fas fa-arrow-left text-xs"></i>
            </button>
            <div class="min-w-0">
                <h1 class="font-extrabold text-xs sm:text-sm text-slate-900 dark:text-white truncate max-w-[170px] sm:max-w-md"><?php echo htmlspecialchars($note_title); ?></h1>
                <p class="text-[10px] font-bold text-indigo-600 dark:text-cyan-300 uppercase tracking-widest">BEU Study PDF Reader</p>
            </div>
        </div>

        <div class="flex items-center space-x-1.5 shrink-0">
            <?php if ($iframe_preview_url === ''): ?>
                <button id="zoom_out" class="w-8 h-8 bg-slate-100 dark:bg-white/10 hover:bg-slate-200 dark:hover:bg-white/20 text-slate-700 dark:text-slate-200 rounded-lg flex items-center justify-center" title="Zoom Out"><i class="fas fa-search-minus text-xs"></i></button>
                <span id="zoom_percentage" class="text-[10px] font-mono text-slate-600 dark:text-slate-300 w-9 text-center hidden sm:inline">100%</span>
                <button id="zoom_in" class="w-8 h-8 bg-slate-100 dark:bg-white/10 hover:bg-slate-200 dark:hover:bg-white/20 text-slate-700 dark:text-slate-200 rounded-lg flex items-center justify-center" title="Zoom In"><i class="fas fa-search-plus text-xs"></i></button>
            <?php else: ?>
                <a href="<?php echo htmlspecialchars($iframe_preview_url); ?>" target="_blank" rel="noopener" class="px-3 py-2 bg-sky-50 dark:bg-cyan-500/20 border border-sky-200 dark:border-cyan-400/40 text-sky-700 dark:text-cyan-200 rounded-xl text-[10px] font-extrabold uppercase">
                    Open Fullscreen <i class="fas fa-external-link-alt ml-1"></i>
                </a>
            <?php endif; ?>
            <?php if ($pdf_stream_url !== ''): ?>
                <a href="<?php echo htmlspecialchars($pdf_stream_url); ?>" target="_blank" download class="px-3 py-2 bg-gradient-to-r from-sky-600 to-indigo-600 text-white rounded-xl text-[10px] font-extrabold uppercase flex items-center gap-1">
                    <i class="fas fa-download"></i><span class="hidden sm:inline">Download</span>
                </a>
            <?php endif; ?>
        </div>
    </header>

    <?php if (!$authorized): ?>
        <div class="flex-1 flex items-center justify-center p-6">
            <div class="text-center p-6 bg-slate-900/90 border border-white/15 rounded-3xl max-w-sm space-y-3">
                <div class="w-12 h-12 bg-amber-500/20 text-amber-300 rounded-2xl flex items-center justify-center text-lg mx-auto"><i class="fas fa-lock"></i></div>
                <h2 class="font-extrabold text-sm text-white">Course Enrollment Required</h2>
                <p class="text-xs text-slate-300">Unlock this course to read full PDF notes and solutions.</p>
                <a href="buy.php?course_id=<?php echo $course_id; ?>" class="inline-block px-5 py-2.5 bg-gradient-to-r from-cyan-500 to-indigo-600 text-white text-xs font-extrabold uppercase rounded-xl">Unlock Course</a>
            </div>
        </div>
    <?php elseif ($iframe_preview_url !== ''): ?>
        <div class="flex-1 w-full bg-slate-900 relative">
            <iframe src="<?php echo htmlspecialchars($iframe_preview_url); ?>" class="w-full h-full border-0" allow="autoplay" allowfullscreen></iframe>
        </div>
    <?php else: ?>
        <div id="loading_overlay" class="flex-1 flex flex-col items-center justify-center space-y-3">
            <div class="w-10 h-10 border-4 border-white/10 border-t-cyan-400 rounded-full animate-spin"></div>
            <p class="text-xs font-extrabold uppercase tracking-widest text-slate-300">Rendering PDF...</p>
        </div>
        <main id="pdf_viewport" class="hidden flex-1 overflow-y-auto px-3 py-5 flex flex-col items-center space-y-4"></main>

        <script>
            const pdfUrl = <?php echo json_encode($pdf_stream_url); ?>;
            const viewport = document.getElementById('pdf_viewport');
            const loadingOverlay = document.getElementById('loading_overlay');
            const zoomPercentage = document.getElementById('zoom_percentage');
            let pdfDoc = null;
            let currentScale = 1.1;

            function showNativeFallback() {
                loadingOverlay.classList.add('hidden');
                viewport.classList.remove('hidden');
                viewport.innerHTML = `
                    <div class="w-full max-w-4xl h-[82vh] rounded-2xl overflow-hidden border border-white/15 bg-slate-900">
                        <iframe src="${pdfUrl}" class="w-full h-full border-0"></iframe>
                    </div>
                    <a href="${pdfUrl}" target="_blank" class="px-5 py-2.5 bg-cyan-600 text-white rounded-xl text-xs font-extrabold uppercase">Open / Download PDF Directly</a>
                `;
            }

            if (window.pdfjsLib) {
                pdfjsLib.getDocument(pdfUrl).promise.then(pdf => {
                    pdfDoc = pdf;
                    loadingOverlay.classList.add('hidden');
                    viewport.classList.remove('hidden');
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
                    box.className = 'bg-white shadow-2xl rounded-xl overflow-hidden max-w-full';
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
</body>
</html>
