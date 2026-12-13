<?php
// /view_pdf.php
require_once __DIR__ . '/common/config.php';

$note_id = intval($_GET['note_id'] ?? 0);
$public_file = basename(trim($_GET['file'] ?? ''));

if (!isset($_SESSION['user_id']) && !is_admin_logged_in()) {
    header('Location: login.php?redirect=' . urlencode(basename($_SERVER['PHP_SELF']) . (!empty($_SERVER['QUERY_STRING']) ? '?' . $_SERVER['QUERY_STRING'] : '')));
    exit;
}

$note_title = 'PDF Resource';
$pdf_stream_url = '';
$authorized = false;
$course_id = 0;

if ($public_file !== '') {
    // Public library PDF from /uploads/notes/ (accessible to guests & students)
    $base_dir = realpath(__DIR__ . '/uploads/notes');
    $target = $base_dir ? realpath($base_dir . DIRECTORY_SEPARATOR . $public_file) : false;
    if ($target && $base_dir && strpos($target, $base_dir) === 0 && is_file($target) && strtolower(pathinfo($target, PATHINFO_EXTENSION)) === 'pdf') {
        $note_title = str_replace(['_', '.pdf'], [' ', ''], $public_file);
        $pdf_stream_url = 'uploads/notes/' . rawurlencode($public_file);
        $authorized = true;
    } else {
        die("Invalid PDF file requested.");
    }
} elseif ($note_id > 0) {
    try {
        $stmt = $db->prepare("SELECT n.*, c.course_id FROM notes n JOIN chapters c ON n.chapter_id = c.id WHERE n.id = ?");
        $stmt->execute([$note_id]);
        $note = $stmt->fetch();
        if (!$note) {
            die("PDF note not found.");
        }
        $note_title = $note['title'];
        $course_id = (int)$note['course_id'];
        $user_id = intval($_SESSION['user_id'] ?? 0);
        $authorized = !empty($note['is_free_preview']) || is_admin_logged_in() || ($user_id > 0 && has_course_access($db, $user_id, $course_id));
        if (!$authorized && $user_id === 0) {
            header("Location: login.php?redirect=" . urlencode("view_pdf.php?note_id=$note_id"));
            exit;
        }
        $pdf_stream_url = "pdf_stream.php?note_id=" . $note_id;
    } catch (Exception $e) {
        die("Unable to load PDF.");
    }
} else {
    die("Invalid PDF Note requested.");
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($note_title); ?> | PDF Reader</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/pdf.js/2.16.105/pdf.min.js"></script>
    <script>
        pdfjsLib.GlobalWorkerOptions.workerSrc = 'https://cdnjs.cloudflare.com/ajax/libs/pdf.js/2.16.105/pdf.worker.min.js';
    </script>
    <style>
        body { font-family: 'Inter', system-ui, sans-serif; background-color: #0f172a; }
        @media print { body { display: none !important; } }
    </style>
</head>
<body class="min-h-screen flex flex-col overflow-hidden text-slate-100">

    <header class="bg-slate-950/90 backdrop-blur-md border-b border-slate-800 px-4 py-3 flex items-center justify-between sticky top-0 z-50">
        <div class="flex items-center space-x-3 min-w-0">
            <button type="button" onclick="if (history.length > 1) { history.back(); } else { window.location.href='<?php echo $course_id ? "watch.php?course_id=$course_id" : "notes.php"; ?>'; }" class="w-8 h-8 rounded-lg bg-slate-800 text-slate-300 hover:text-white flex items-center justify-center flex-shrink-0" title="Go Back">
                <i class="fas fa-arrow-left text-sm"></i>
            </button>
            <div class="min-w-0">
                <h1 class="font-black text-xs uppercase tracking-wider text-slate-100 truncate max-w-[170px] sm:max-w-md">
                    <?php echo htmlspecialchars($note_title); ?>
                </h1>
                <p class="text-[9px] font-bold text-sky-400 uppercase tracking-widest mt-0.5">BEU Study Reader</p>
            </div>
        </div>

        <div class="flex items-center space-x-1.5 flex-shrink-0">
            <button id="zoom_out" class="w-8 h-8 bg-slate-800 hover:bg-slate-700 text-slate-300 rounded-lg flex items-center justify-center" title="Zoom Out">
                <i class="fas fa-search-minus text-xs"></i>
            </button>
            <span id="zoom_percentage" class="text-[10px] font-mono text-slate-400 w-10 text-center">100%</span>
            <button id="zoom_in" class="w-8 h-8 bg-slate-800 hover:bg-slate-700 text-slate-300 rounded-lg flex items-center justify-center" title="Zoom In">
                <i class="fas fa-search-plus text-xs"></i>
            </button>
            <button id="zoom_fit" class="w-8 h-8 bg-slate-800 hover:bg-slate-700 text-slate-300 rounded-lg flex items-center justify-center" title="Fit Width">
                <i class="fas fa-arrows-left-right text-xs"></i>
            </button>
            <?php if ($public_file !== ''): ?>
                <a href="<?php echo htmlspecialchars($pdf_stream_url); ?>" download class="w-8 h-8 bg-indigo-600 hover:bg-indigo-700 text-white rounded-lg flex items-center justify-center" title="Download PDF">
                    <i class="fas fa-download text-xs"></i>
                </a>
            <?php endif; ?>
        </div>
    </header>

    <div id="loading_overlay" class="absolute inset-0 bg-slate-900 z-40 flex flex-col items-center justify-center space-y-4">
        <div class="w-10 h-10 border-4 border-slate-700 border-t-sky-500 rounded-full animate-spin"></div>
        <p class="text-xs font-black uppercase tracking-widest text-slate-400">Loading PDF pages...</p>
    </div>

    <main id="pdf_viewport" class="flex-grow overflow-y-auto px-3 py-6 flex flex-col items-center space-y-5"></main>

    <script>
        const authorized = <?php echo $authorized ? 'true' : 'false'; ?>;
        const pdfUrl = <?php echo json_encode($pdf_stream_url); ?>;
        const viewport = document.getElementById('pdf_viewport');
        const loadingOverlay = document.getElementById('loading_overlay');
        const zoomPercentage = document.getElementById('zoom_percentage');

        let pdfDoc = null;
        let currentScale = 1.15;

        if (!authorized) {
            loadingOverlay.classList.add('hidden');
            viewport.innerHTML = `
                <div class="text-center py-12 px-5 bg-slate-950/60 border border-slate-800 rounded-2xl max-w-sm mt-10 space-y-3">
                    <div class="w-12 h-12 bg-red-950/40 text-red-400 rounded-full flex items-center justify-center text-lg mx-auto">
                        <i class="fas fa-lock"></i>
                    </div>
                    <h3 class="font-black uppercase tracking-wider text-xs text-slate-200">Course Enrollment Required</h3>
                    <p class="text-[11px] text-slate-400 leading-relaxed">Enroll in this course to unlock full PDF notes and offline study material.</p>
                    <a href="buy.php?course_id=<?php echo $course_id; ?>" class="inline-block px-5 py-2.5 bg-indigo-600 text-white text-xs font-black uppercase rounded-xl">Unlock Course</a>
                </div>
            `;
        } else {
            pdfjsLib.getDocument(pdfUrl).promise.then(pdf => {
                pdfDoc = pdf;
                loadingOverlay.classList.add('hidden');
                fitToWidth();
            }).catch(error => {
                console.error("PDF loading error:", error);
                loadingOverlay.classList.add('hidden');
                viewport.innerHTML = `<div class="text-center p-8 text-xs text-red-400">Unable to render PDF document.</div>`;
            });
        }

        function fitToWidth() {
            if (!pdfDoc) return;
            const viewportWidth = Math.max(280, viewport.clientWidth - 24);
            pdfDoc.getPage(1).then(page => {
                const nativeWidth = page.getViewport({ scale: 1.0 }).width;
                currentScale = Math.min(2.2, Math.max(0.6, viewportWidth / nativeWidth));
                zoomPercentage.textContent = `${Math.round(currentScale * 100)}%`;
                renderAllPages();
            });
        }

        async function renderAllPages() {
            viewport.innerHTML = '';
            for (let pageNum = 1; pageNum <= pdfDoc.numPages; pageNum++) {
                const pageContainer = document.createElement('div');
                pageContainer.className = 'relative bg-white shadow-2xl rounded-lg overflow-hidden max-w-full';
                const canvas = document.createElement('canvas');
                canvas.className = 'block';
                pageContainer.appendChild(canvas);
                viewport.appendChild(pageContainer);
                const page = await pdfDoc.getPage(pageNum);
                const vp = page.getViewport({ scale: currentScale });
                canvas.height = vp.height;
                canvas.width = vp.width;
                await page.render({ canvasContext: canvas.getContext('2d'), viewport: vp }).promise;
            }
        }

        document.getElementById('zoom_in').addEventListener('click', () => {
            if (!pdfDoc || currentScale >= 3.0) return;
            currentScale = Math.min(3.0, currentScale + 0.25);
            zoomPercentage.textContent = `${Math.round(currentScale * 100)}%`;
            renderAllPages();
        });
        document.getElementById('zoom_out').addEventListener('click', () => {
            if (!pdfDoc || currentScale <= 0.5) return;
            currentScale = Math.max(0.5, currentScale - 0.25);
            zoomPercentage.textContent = `${Math.round(currentScale * 100)}%`;
            renderAllPages();
        });
        document.getElementById('zoom_fit').addEventListener('click', fitToWidth);
    </script>
</body>
</html>
