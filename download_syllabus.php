<?php
require_once __DIR__ . '/common/config.php';
require_once __DIR__ . '/common/beu_data.php';

require_student_login('syllabus.php');

$branches = get_beu_branches();
$syllabus_data = get_beu_syllabus_catalog();

$selected_branch = isset($_GET['branch']) ? trim($_GET['branch']) : 'CSE';
if (!isset($branches[$selected_branch])) {
    $selected_branch = 'CSE';
}

$selected_sem = isset($_GET['sem']) ? (int)$_GET['sem'] : 1;
if ($selected_sem < 1 || $selected_sem > 8) {
    $selected_sem = 1;
}

$subject_code = isset($_GET['subject_code']) ? trim($_GET['subject_code']) : '';
$active_syllabus = $syllabus_data[$selected_branch][$selected_sem] ?? [];

if ($subject_code !== '') {
    $filtered = array_values(array_filter($active_syllabus, fn($s) => ($s['code'] ?? '') === $subject_code));
    if (!empty($filtered)) {
        $active_syllabus = $filtered;
    }
}

$branch_meta = $branches[$selected_branch];
$total_credits = array_sum(array_map(fn($s) => (int)($s['credits'] ?? 0), $active_syllabus));
$doc_title = 'BEU_' . preg_replace('/[^A-Za-z0-9]/', '', $selected_branch) . '_Sem' . $selected_sem . ($subject_code ? '_' . $subject_code : '') . '_Syllabus';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($doc_title); ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Plus Jakarta Sans', system-ui, sans-serif;
            background: radial-gradient(circle at top left, #0e1b3d, #06091a 55%, #110a2d 100%);
            color: #f8fafc;
            min-height: 100vh;
        }
        .glass-sheet {
            background: rgba(15, 23, 42, 0.72);
            backdrop-filter: blur(22px);
            -webkit-backdrop-filter: blur(22px);
            border: 1px solid rgba(255, 255, 255, 0.12);
        }
        .glass-subcard {
            background: rgba(255, 255, 255, 0.04);
            border: 1px solid rgba(255, 255, 255, 0.09);
        }
        @media print {
            body {
                background: #ffffff !important;
                color: #0f172a !important;
                padding: 0 !important;
            }
            .no-print { display: none !important; }
            .glass-sheet, .glass-subcard {
                background: #ffffff !important;
                backdrop-filter: none !important;
                border: 1px solid #cbd5e1 !important;
                box-shadow: none !important;
                color: #0f172a !important;
            }
            .print-dark { color: #0f172a !important; }
            .print-muted { color: #475569 !important; }
            .print-card { page-break-inside: avoid; }
        }
    </style>
</head>
<body class="p-4 sm:p-8">

    <div class="max-w-3xl mx-auto mb-5 glass-sheet rounded-2xl p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3 no-print">
        <div>
            <h2 class="font-extrabold text-sm text-white flex items-center gap-2">
                <i class="fas fa-file-pdf text-cyan-400"></i> BEU Official Syllabus PDF Export
            </h2>
            <p class="text-xs text-slate-300 mt-0.5">Click Print / Save PDF and select "Save as PDF" to keep offline on your phone.</p>
        </div>
        <div class="flex items-center gap-2">
            <button onclick="window.print()" class="bg-gradient-to-r from-cyan-500 to-indigo-600 hover:opacity-95 text-white font-extrabold text-xs uppercase tracking-wider py-2.5 px-5 rounded-xl shadow-lg flex items-center gap-2">
                <i class="fas fa-print"></i> <span>Print / Save PDF</span>
            </button>
            <a href="syllabus.php?branch=<?php echo urlencode($selected_branch); ?>&sem=<?php echo $selected_sem; ?>" class="bg-white/10 hover:bg-white/20 text-slate-200 font-bold text-xs uppercase tracking-wider py-2.5 px-4 rounded-xl transition">
                Back
            </a>
        </div>
    </div>

    <div class="max-w-3xl mx-auto glass-sheet rounded-3xl p-6 sm:p-10 shadow-2xl space-y-6">
        <div class="border-b border-white/15 pb-6 text-center space-y-2">
            <div class="inline-flex items-center justify-center w-12 h-12 rounded-2xl bg-gradient-to-br <?php echo htmlspecialchars($branch_meta['color']); ?> text-white text-xl shadow-lg">
                <i class="fas fa-university"></i>
            </div>
            <h1 class="text-lg sm:text-xl font-extrabold tracking-wide text-white print-dark uppercase">
                Bihar Engineering University, Patna
            </h1>
            <p class="text-[11px] text-cyan-300 print-muted font-bold uppercase tracking-widest">
                B.Tech Official Curriculum • Regulation 2025-26
            </p>
        </div>

        <div class="glass-subcard rounded-2xl p-4 grid grid-cols-2 sm:grid-cols-3 gap-4">
            <div>
                <span class="block text-[9px] font-extrabold uppercase text-slate-400 print-muted tracking-wider">Branch</span>
                <span class="text-xs font-bold text-white print-dark"><?php echo htmlspecialchars($branch_meta['name']); ?> (<?php echo htmlspecialchars($selected_branch); ?>)</span>
            </div>
            <div>
                <span class="block text-[9px] font-extrabold uppercase text-slate-400 print-muted tracking-wider">Semester</span>
                <span class="text-xs font-bold text-white print-dark">Semester <?php echo $selected_sem; ?> (<?php echo $total_credits; ?> Credits)</span>
            </div>
            <div class="col-span-2 sm:col-span-1">
                <span class="block text-[9px] font-extrabold uppercase text-slate-400 print-muted tracking-wider">Status</span>
                <span class="text-xs font-bold text-emerald-400 print-dark flex items-center gap-1">
                    <i class="fas fa-check-circle"></i> Verified BEU Syllabus
                </span>
            </div>
        </div>

        <div class="space-y-4">
            <?php if (!empty($active_syllabus)): ?>
                <?php foreach ($active_syllabus as $subj): ?>
                    <div class="glass-subcard rounded-2xl p-5 space-y-3 print-card">
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between border-b border-white/10 pb-3 gap-2">
                            <div>
                                <div class="flex items-center gap-2">
                                    <span class="px-2 py-0.5 rounded bg-cyan-500/20 text-cyan-300 print-dark text-[10px] font-black uppercase"><?php echo htmlspecialchars($subj['code']); ?></span>
                                    <span class="text-[10px] font-extrabold uppercase tracking-widest text-indigo-300 print-muted"><?php echo htmlspecialchars($subj['type']); ?></span>
                                </div>
                                <h3 class="font-bold text-sm text-white print-dark mt-1"><?php echo htmlspecialchars($subj['name']); ?></h3>
                            </div>
                            <span class="text-xs font-extrabold text-amber-300 print-dark"><?php echo (int)$subj['credits']; ?> Credits</span>
                        </div>

                        <div class="space-y-2.5">
                            <?php foreach (($subj['units'] ?? []) as $uTitle => $uDesc): ?>
                                <div>
                                    <h4 class="text-xs font-bold text-white print-dark"><?php echo htmlspecialchars($uTitle); ?></h4>
                                    <p class="text-[11px] text-slate-300 print-muted leading-relaxed"><?php echo htmlspecialchars($uDesc); ?></p>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <p class="text-xs text-slate-400 text-center py-6">No subjects available for the selected branch and semester.</p>
            <?php endif; ?>
        </div>

        <div class="border-t border-white/15 pt-5 flex flex-col sm:flex-row justify-between items-center text-[10px] text-slate-400 print-muted font-bold uppercase tracking-widest gap-2">
            <span>Generated via BEU Bihar EdTech Platform</span>
            <span>Bihar Engineering University Curriculum Portal</span>
        </div>
    </div>

    <script>
        window.addEventListener('DOMContentLoaded', () => {
            setTimeout(() => { window.print(); }, 500);
        });
    </script>
</body>
</html>
