<?php
// /certificate.php
require_once __DIR__ . '/common/config.php';

$code = trim($_GET['code'] ?? '');

if (empty($code)) {
    die("Error: No certificate verification code provided.");
}

try {
    // Fetch certificate and link to user, course, and template
    $stmt = $db->prepare("
        SELECT cert.*, u.name as user_name, c.title as course_title, c.id as course_id
        FROM certificates cert
        JOIN users u ON cert.user_id = u.id
        JOIN courses c ON cert.course_id = c.id
        WHERE cert.certificate_code = ?
    ");
    $stmt->execute([$code]);
    $certificate = $stmt->fetch();

    if (!$certificate) {
        die("Error: Invalid or verified certificate code.");
    }

    // Fetch the customized template for this course
    $stmt_tpl = $db->prepare("SELECT * FROM certificate_templates WHERE course_id = ?");
    $stmt_tpl->execute([$certificate['course_id']]);
    $template = $stmt_tpl->fetch();

    $cert_title = $template['title'] ?? 'Certificate of Completion';
    $cert_signatory = $template['signatory'] ?? 'B.U. Bihar Academic Board';

} catch (Exception $e) {
    die("Error: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <script>
        // Polyfill window.fetch to make it writable and avoid "Cannot set property fetch of #<Window> which has only a getter" errors
        (function() {
            try {
                var originalFetch = window.fetch;
                var customFetch = originalFetch;
                Object.defineProperty(window, 'fetch', {
                    get: function() { return customFetch; },
                    set: function(val) { customFetch = val; },
                    configurable: true,
                    enumerable: true
                });
            } catch (e) {
                console.warn("Unable to redefine window.fetch:", e);
            }
        })();
    </script>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Certificate of Achievement - <?php echo htmlspecialchars($certificate['user_name']); ?></title>
    <!-- Google Fonts for Elegant Typography -->
    <link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@600;700;800&family=Great+Vibes&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        body {
            font-family: 'Inter', sans-serif;
            background-color: #f1f5f9;
        }
        .cert-title {
            font-family: 'Cinzel', serif;
        }
        .cert-cursive {
            font-family: 'Great Vibes', cursive;
        }
        @media print {
            body {
                background: none;
                margin: 0;
                padding: 0;
            }
            .no-print {
                display: none !important;
            }
            .cert-card {
                box-shadow: none !important;
                border: none !important;
                margin: 0 !important;
                width: 100% !important;
                height: 100vh !important;
                page-break-after: avoid;
            }
            @page {
                size: landscape;
                margin: 0;
            }
        }
    </style>
</head>
<body class="min-h-screen flex flex-col justify-center items-center p-4">

    <!-- Top Action Banner (Hidden during print) -->
    <div class="no-print mb-6 flex flex-col sm:flex-row items-center gap-4 bg-white p-4 rounded-2xl shadow-sm border border-slate-150 w-full max-w-4xl">
        <div class="flex items-center space-x-3 flex-grow">
            <div class="w-10 h-10 bg-amber-50 text-amber-500 flex items-center justify-center rounded-xl text-xl">
                <i class="fas fa-medal"></i>
            </div>
            <div>
                <h1 class="text-xs font-black uppercase tracking-widest text-slate-800">Verified Professional Certificate</h1>
                <p class="text-[10px] text-slate-400 mt-0.5">ID: <?php echo htmlspecialchars($certificate['certificate_code']); ?></p>
            </div>
        </div>
        <div class="flex gap-2 w-full sm:w-auto">
            <button onclick="window.print()" class="flex items-center justify-center gap-1.5 bg-[#0284C7] hover:bg-[#026c9c] text-white text-xs font-black uppercase tracking-widest px-5 py-3 rounded-xl shadow-md transition-all w-full sm:w-auto">
                <i class="fas fa-print"></i> <span>Print or Save PDF</span>
            </button>
            <a href="index.php" class="flex items-center justify-center bg-slate-100 hover:bg-slate-200 text-slate-600 text-xs font-bold uppercase tracking-widest px-4 py-3 rounded-xl transition-all w-full sm:w-auto">
                Back Home
            </a>
        </div>
    </div>

    <!-- Elegant Certificate Canvas (Landscape aspect ratio) -->
    <div class="cert-card bg-white w-full max-w-4xl aspect-[1.414/1] border-[16px] border-double border-amber-600 p-8 md:p-12 relative flex flex-col justify-between shadow-2xl rounded-sm">
        
        <!-- Corner Decorative Borders -->
        <div class="absolute top-4 left-4 border-t-2 border-l-2 border-amber-500 w-12 h-12"></div>
        <div class="absolute top-4 right-4 border-t-2 border-r-2 border-amber-500 w-12 h-12"></div>
        <div class="absolute bottom-4 left-4 border-b-2 border-l-2 border-amber-500 w-12 h-12"></div>
        <div class="absolute bottom-4 right-4 border-b-2 border-r-2 border-amber-500 w-12 h-12"></div>

        <!-- Certificate Header -->
        <div class="text-center space-y-2 mt-4">
            <span class="block text-xs font-black uppercase tracking-widest text-amber-600">Verification ID: <?php echo htmlspecialchars($certificate['certificate_code']); ?></span>
            <h2 class="cert-title text-2xl md:text-3xl font-black text-slate-800 tracking-wide uppercase leading-tight">
                <?php echo htmlspecialchars($cert_title); ?>
            </h2>
            <div class="h-[1px] w-48 bg-gradient-to-r from-transparent via-amber-500 to-transparent mx-auto"></div>
            <p class="text-[10px] uppercase tracking-widest text-slate-400 font-bold mt-2">This is proudly presented to</p>
        </div>

        <!-- Student Name -->
        <div class="text-center my-6">
            <h3 class="cert-cursive text-4xl md:text-5xl text-amber-600 select-none">
                <?php echo htmlspecialchars($certificate['user_name']); ?>
            </h3>
            <div class="h-[1px] w-64 bg-slate-200 mx-auto mt-2"></div>
        </div>

        <!-- Course details description -->
        <div class="text-center max-w-2xl mx-auto space-y-2">
            <p class="text-xs text-slate-500 leading-relaxed font-medium">
                for successfully completing the curriculum and all certified mock examinations for the premium professional course:
            </p>
            <h4 class="font-black text-sm md:text-base text-slate-800 uppercase tracking-wider select-none leading-snug">
                <?php echo htmlspecialchars($certificate['course_title']); ?>
            </h4>
        </div>

        <!-- Certificate Footer (Signatures, Seal) -->
        <div class="grid grid-cols-3 items-end text-center mt-8 pb-4">
            
            <!-- Issue Date -->
            <div class="flex flex-col justify-end h-full">
                <span class="block font-bold text-xs text-slate-700 select-none border-b border-slate-200 pb-1.5 max-w-[120px] mx-auto w-full">
                    <?php echo date('F d, Y', strtotime($certificate['issued_at'])); ?>
                </span>
                <span class="block text-[8px] font-black uppercase tracking-widest text-slate-400 mt-2">Date of Issue</span>
            </div>

            <!-- Certified Emblem/Seal -->
            <div class="flex justify-center items-center">
                <!-- Golden Badge SVG -->
                <svg class="w-16 h-16 text-amber-500 drop-shadow-md" viewBox="0 0 24 24" fill="currentColor">
                    <path d="M12 2l2.4 4.9 5.4.8-3.9 3.8.9 5.4-4.8-2.5-4.8 2.5.9-5.4-3.9-3.8 5.4-.8z"/>
                    <circle cx="12" cy="12" r="10" fill="none" stroke="currentColor" stroke-width="1.5" stroke-dasharray="4,2"/>
                </svg>
            </div>

            <!-- Signatory -->
            <div class="flex flex-col justify-end h-full">
                <span class="block font-bold text-xs text-slate-700 select-none border-b border-slate-200 pb-1.5 max-w-[120px] mx-auto w-full">
                    <?php echo htmlspecialchars($cert_signatory); ?>
                </span>
                <span class="block text-[8px] font-black uppercase tracking-widest text-slate-400 mt-2">Authorized Signatory</span>
            </div>
        </div>

    </div>

    <!-- Font Awesome Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</body>
</html>
