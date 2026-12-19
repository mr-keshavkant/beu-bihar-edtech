<?php
// /syllabus.php — 4-Step BEU Syllabus Explorer: Branch Grid -> Semesters -> Subjects -> Detailed Units (Ask AI / YouTube / Progress)
require_once __DIR__ . '/common/config.php';
require_once __DIR__ . '/common/beu_data.php';
require_once __DIR__ . '/common/beu_drilldown_ui.php';

ensure_beu_library_schema($db);

$page_title = 'BEU Official Syllabus';
require_once __DIR__ . '/common/header.php';

$grid_branches = get_beu_grid_branches();
$syllabus_data = get_beu_syllabus_catalog();
$all_branches_34 = get_beu_all_branches_directory();
$drive_syllabus_links = get_beu_drive_syllabus_links();

$user_branch = beu_resolve_grid_branch((string)($user_branch_hdr ?: 'CSE'));
$view_mode = (($_GET['mode'] ?? '') === 'official_pdfs') ? 'official_pdfs' : 'units';

$raw_branch = trim((string)($_GET['branch'] ?? ''));
$selected_branch = $raw_branch !== '' ? beu_resolve_grid_branch($raw_branch) : '';
$selected_sem = isset($_GET['sem']) ? max(0, min(8, intval($_GET['sem']))) : 0;
$selected_subj_idx = isset($_GET['subj']) && $_GET['subj'] !== '' ? max(0, intval($_GET['subj'])) : -1;
$search_q = trim((string)($_GET['q'] ?? ''));

$eras = function_exists('get_beu_regulation_eras') ? get_beu_regulation_eras() : [
    'ALL' => 'All Regulations (2018–2030)',
    'Old AKU (2018–2023)' => 'Old Regulation (AKU 2018–2023)',
    'Revised Mid/Latest BEU (2024–2028)' => 'Mid / Revised BEU (2022–2028)',
    'Latest BEU NEP (2025–2030)' => 'Latest BEU NEP (2025–2030)'
];
$selected_era = trim((string)($_GET['era'] ?? 'ALL'));
if (!isset($eras[$selected_era])) $selected_era = 'ALL';

$sem_ords = [1 => '1st', 2 => '2nd', 3 => '3rd', 4 => '4th', 5 => '5th', 6 => '6th', 7 => '7th', 8 => '8th'];
$pdf_sem_key = $_GET['pdf_sem'] ?? ($sem_ords[$selected_sem ?: 1] ?? '1st');
if (!isset($drive_syllabus_links[$pdf_sem_key])) $pdf_sem_key = '1st';
$avail_sessions = array_keys($drive_syllabus_links[$pdf_sem_key] ?? []);
$pdf_session = $_GET['session'] ?? ($avail_sessions[count($avail_sessions) - 1] ?? '2024-2028');
if (!isset($drive_syllabus_links[$pdf_sem_key][$pdf_session])) $pdf_session = $avail_sessions[0] ?? '2024-2028';
$session_pdfs = $drive_syllabus_links[$pdf_sem_key][$pdf_session] ?? [];
$pdf_branch_filter = strtoupper(trim((string)($_GET['pdf_branch'] ?? 'ALL')));

// Precompute branch counts for grid view
$counts_by_branch = [];
foreach ($grid_branches as $gk => $gm) {
    $parent = $gm['parent'];
    $tot = 0;
    foreach (($syllabus_data[$parent] ?? []) as $semSubs) $tot += count($semSubs);
    $counts_by_branch[$gk] = $tot;
}
?>

<div class="w-full max-w-5xl mx-auto px-3 sm:px-5 pt-4 pb-28 space-y-5 min-w-0">

    <?php if ($view_mode === 'official_pdfs'): ?>
        <!-- OFFICIAL 34-BRANCH DRIVE SYLLABUS PDF EXPLORER -->
        <div class="glass-panel-strong rounded-3xl p-4 sm:p-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <span class="px-3 py-1 rounded-full glass-pill text-[10px] font-extrabold uppercase tracking-widest text-indigo-600 dark:text-cyan-300 inline-block mb-1.5">BEU Patna &bull; 34 Specializations</span>
                <h1 class="text-lg sm:text-2xl font-black text-white">Official BEU Syllabus PDFs</h1>
                <p class="text-xs text-slate-400">Official Google Drive PDF syllabi across all 34 B.Tech branches &amp; academic regulations.</p>
            </div>
            <a href="syllabus.php" class="btn-glow px-4 py-2.5 rounded-2xl text-xs font-extrabold uppercase shrink-0 text-center">
                <i class="fas fa-th-large mr-1"></i> Branch Explorer
            </a>
        </div>

        <form method="GET" class="glass-panel rounded-2xl p-4 grid grid-cols-1 sm:grid-cols-3 gap-3">
            <input type="hidden" name="mode" value="official_pdfs">
            <div>
                <label class="block text-[10px] font-extrabold uppercase tracking-widest text-slate-400 mb-1">Semester</label>
                <select name="pdf_sem" onchange="this.form.submit()" class="w-full glass-input rounded-xl px-3 py-2.5 text-xs font-bold">
                    <?php foreach ($sem_ords as $ord): ?>
                        <option value="<?php echo $ord; ?>" <?php echo $pdf_sem_key === $ord ? 'selected' : ''; ?>><?php echo $ord; ?> Semester</option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="block text-[10px] font-extrabold uppercase tracking-widest text-slate-400 mb-1">Batch / Session</label>
                <select name="session" onchange="this.form.submit()" class="w-full glass-input rounded-xl px-3 py-2.5 text-xs font-bold">
                    <?php foreach ($avail_sessions as $sess): ?>
                        <option value="<?php echo htmlspecialchars($sess); ?>" <?php echo $pdf_session === $sess ? 'selected' : ''; ?>>Batch <?php echo htmlspecialchars($sess); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="block text-[10px] font-extrabold uppercase tracking-widest text-slate-400 mb-1">Filter Branch</label>
                <select name="pdf_branch" onchange="this.form.submit()" class="w-full glass-input rounded-xl px-3 py-2.5 text-xs font-bold">
                    <option value="ALL">All <?php echo count($session_pdfs); ?> Branches in Batch</option>
                    <?php foreach (array_keys($session_pdfs) as $bc): ?>
                        <option value="<?php echo htmlspecialchars($bc); ?>" <?php echo $pdf_branch_filter === $bc ? 'selected' : ''; ?>><?php echo htmlspecialchars($bc . ' — ' . ($all_branches_34[$bc] ?? $bc)); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </form>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
            <?php foreach ($session_pdfs as $bCode => $pdfUrl):
                if ($pdf_branch_filter !== 'ALL' && $pdf_branch_filter !== $bCode) continue;
                $bFullName = $all_branches_34[$bCode] ?? $bCode;
                $hasPdf = trim((string)$pdfUrl) !== '';
            ?>
                <div class="glass-panel rounded-2xl p-4 flex flex-col justify-between gap-3 min-w-0">
                    <div class="space-y-1">
                        <div class="flex items-center justify-between gap-2">
                            <span class="px-2.5 py-0.5 rounded-lg bg-indigo-500/15 text-indigo-600 dark:text-cyan-300 text-[10px] font-black uppercase"><?php echo htmlspecialchars($bCode); ?></span>
                            <span class="text-[10px] font-bold text-slate-400"><?php echo htmlspecialchars($pdf_sem_key); ?> Sem &bull; <?php echo htmlspecialchars($pdf_session); ?></span>
                        </div>
                        <h3 class="text-xs sm:text-sm font-extrabold text-white leading-snug pt-1"><?php echo htmlspecialchars($bFullName); ?></h3>
                        <p class="text-[11px] text-slate-400">Official BEU Patna B.Tech curriculum &amp; credit structure PDF for <?php echo htmlspecialchars($bFullName); ?>.</p>
                    </div>
                    <?php if ($hasPdf): ?>
                        <a href="view_pdf.php?drive=<?php echo urlencode($pdfUrl); ?>&title=<?php echo urlencode($bCode . ' ' . $pdf_sem_key . ' Sem (' . $pdf_session . ') Official BEU Syllabus'); ?>"
                           class="w-full btn-glow py-2.5 rounded-xl text-[11px] font-extrabold uppercase text-center">
                            <i class="fas fa-file-pdf mr-1"></i> Open Syllabus PDF
                        </a>
                    <?php else: ?>
                        <a href="syllabus.php?branch=<?php echo urlencode(beu_resolve_grid_branch($bCode)); ?>&sem=<?php echo (int)array_search($pdf_sem_key, $sem_ords, true); ?>"
                           class="w-full glass-pill py-2.5 rounded-xl text-[11px] font-bold text-center">View Unit Syllabus</a>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>

    <?php elseif ($search_q !== '' && $selected_branch === ''): ?>
        <!-- Direct Global Syllabus Search -->
        <?php
        $matches = [];
        $ql = strtolower($search_q);
        foreach ($syllabus_data as $bKey => $sems) {
            foreach ($sems as $sNum => $subList) {
                foreach ($subList as $idx => $sb) {
                    $hay = strtolower(($sb['code'] ?? '') . ' ' . ($sb['name'] ?? '') . ' ' . json_encode($sb['units'] ?? []));
                    if (strpos($hay, $ql) !== false) {
                        $matches[] = ['branch' => $bKey, 'sem' => $sNum, 'idx' => $idx, 'subj' => $sb];
                    }
                }
            }
        }
        ?>
        <div class="glass-panel-strong rounded-3xl p-4 sm:p-5 flex items-center justify-between gap-3">
            <div>
                <h1 class="text-base sm:text-lg font-black text-white">Syllabus Results for &ldquo;<?php echo htmlspecialchars($search_q); ?>&rdquo;</h1>
                <p class="text-xs text-slate-400"><?php echo count($matches); ?> matching subjects found</p>
            </div>
            <a href="syllabus.php" class="glass-pill px-3.5 py-2 rounded-xl text-xs font-extrabold">All Branches</a>
        </div>
        <div class="space-y-3">
            <?php foreach (array_slice($matches, 0, 30) as $i => $m): $pal = beu_pastel_palette($i); ?>
                <a href="syllabus.php?branch=<?php echo urlencode($m['branch']); ?>&sem=<?php echo $m['sem']; ?>&subj=<?php echo $m['idx']; ?>"
                   class="flex items-center justify-between gap-3 p-4 rounded-3xl border <?php echo $pal['card']; ?> transition">
                    <div class="min-w-0">
                        <span class="text-[10px] font-black uppercase <?php echo $pal['pill']; ?>"><?php echo htmlspecialchars($m['branch']); ?> &bull; Sem <?php echo $m['sem']; ?> &bull; <?php echo htmlspecialchars($m['subj']['code'] ?? ''); ?></span>
                        <h3 class="text-sm font-black text-slate-900 dark:text-white truncate"><?php echo htmlspecialchars($m['subj']['name'] ?? ''); ?></h3>
                    </div>
                    <span class="w-9 h-9 rounded-full bg-white dark:bg-slate-900/80 flex items-center justify-center text-xs shrink-0"><i class="fas fa-arrow-up rotate-45"></i></span>
                </a>
            <?php endforeach; ?>
        </div>

    <?php elseif ($selected_branch === ''): ?>
        <!-- STEP 1: B.TECH BRANCH GRID -->
        <?php
        beu_render_branch_grid([
            'title' => 'B.TECH SYLLABUS',
            'subtitle' => 'OFFICIAL BEU PATNA CURRICULUM (SEM 1–8)',
            'icon' => 'fa-graduation-cap',
            'accent' => 'bg-blue-600',
            'base_page' => 'syllabus.php',
            'user_branch' => $user_branch,
            'counts_by_branch' => $counts_by_branch,
            'top_badges' => '<a href="syllabus.php?mode=official_pdfs" class="btn-glow px-4 py-2 rounded-xl text-xs font-extrabold uppercase shrink-0"><i class="fas fa-file-pdf mr-1"></i> 34 Branches PDFs</a>'
        ]);
        ?>

    <?php elseif ($selected_sem === 0): ?>
        <!-- STEP 2: PASTEL SEMESTER PILLS -->
        <?php
        $bMeta = $grid_branches[$selected_branch];
        $parentBr = $bMeta['parent'];
        $pdfBr = $bMeta['pdf_code'];
        $sem_subs = [];
        for ($s = 1; $s <= 8; $s++) {
            $subCount = count($syllabus_data[$parentBr][$s] ?? []);
            $pdfCnt = 0;
            try {
                $st = $db->prepare("SELECT COUNT(*) FROM organizers_db WHERE doc_category = 'syllabus' AND semester = ? AND (branch = ? OR branch = ?)");
                $st->execute([$s, $selected_branch, $parentBr]);
                $pdfCnt = (int)$st->fetchColumn();
            } catch (Exception $e) {}
            $sem_subs[$s] = $subCount . ' subjects' . ($pdfCnt > 0 ? " • $pdfCnt official PDFs" : ' • Units & Marking');
        }
        $tabs = '<div class="flex flex-wrap gap-1.5">'
            . '<a href="notes.php?doc_type=notes&branch=' . urlencode($selected_branch) . '" class="glass-pill px-3 py-1.5 rounded-xl text-[11px] font-bold">Notes</a>'
            . '<a href="organizers.php?doc_type=pyq&branch=' . urlencode($selected_branch) . '" class="glass-pill px-3 py-1.5 rounded-xl text-[11px] font-bold">PYQs</a>'
            . '<a href="organizers.php?doc_type=organizer&branch=' . urlencode($selected_branch) . '" class="glass-pill px-3 py-1.5 rounded-xl text-[11px] font-bold">Organizers</a>'
            . '</div>';
        beu_render_semester_pills([
            'branch' => $selected_branch,
            'base_page' => 'syllabus.php',
            'sem_subtitles' => $sem_subs,
            'mode_label' => 'SUBJECTS & TOPICS',
            'section_tabs' => $tabs
        ]);
        ?>

    <?php else: ?>
        <?php
        $bMeta = $grid_branches[$selected_branch];
        $parentBr = $bMeta['parent'];
        $pdfBr = $bMeta['pdf_code'];
        $raw_syllabus = $syllabus_data[$parentBr][$selected_sem] ?? [];
        $active_syllabus = [];
        foreach ($raw_syllabus as $subj) {
            $s_era = $subj['era'] ?? 'Revised Mid/Latest BEU (2024–2028)';
            if ($selected_era !== 'ALL' && stripos($s_era, substr($selected_era, 0, 8)) === false && $s_era !== $selected_era) continue;
            $active_syllabus[] = $subj;
        }
        if (empty($active_syllabus)) $active_syllabus = $raw_syllabus;

        $scraped_syllabus_pdfs = [];
        try {
            $st_sp = $db->prepare("SELECT *, 'syllabus' AS doc_category FROM organizers_db WHERE doc_category = 'syllabus' AND (branch = ? OR branch = ? OR (semester <= 2 AND branch = 'CSE')) AND semester = ? ORDER BY id DESC LIMIT 12");
            $st_sp->execute([$selected_branch, $parentBr, $selected_sem]);
            $scraped_syllabus_pdfs = $st_sp->fetchAll();
        } catch (Exception $e) {}
        // Append curated Drive PDF link for this branch/sem if available
        $ordKey = $sem_ords[$selected_sem] ?? '1st';
        foreach (['2026-2030', '2024-2028', '2018-2023'] as $sessK) {
            $dUrl = trim((string)($drive_syllabus_links[$ordKey][$sessK][$pdfBr] ?? ($drive_syllabus_links[$ordKey][$sessK][$parentBr] ?? '')));
            if ($dUrl !== '') {
                $scraped_syllabus_pdfs[] = [
                    'title' => "{$bMeta['short']} Sem-{$selected_sem} Official BEU Syllabus ({$sessK})",
                    'branch' => $selected_branch, 'semester' => $selected_sem, 'subject' => 'Full Semester Curriculum',
                    'paper_year' => $sessK, 'file_url' => $dUrl, 'doc_category' => 'syllabus',
                    'description' => "Official BEU Patna $sessK syllabus PDF for {$bMeta['name']} Semester $selected_sem."
                ];
            }
        }
        ?>

        <?php if ($selected_subj_idx >= 0 && isset($active_syllabus[$selected_subj_idx])): ?>
            <!-- STEP 4: DETAILED SUBJECT UNIT / LAB / TOPIC BREAKDOWN -->
            <?php
            $curSubj = $active_syllabus[$selected_subj_idx];
            $matched_pdfs = $scraped_syllabus_pdfs;
            try {
                $likeSub = '%' . substr(preg_replace('/\([^)]*\)/', '', trim($curSubj['name'])), 0, 12) . '%';
                $mStmt = $db->prepare("SELECT * FROM organizers_db WHERE semester = ? AND (branch = ? OR branch = ? OR semester <= 2) AND (subject LIKE ? OR title LIKE ?) ORDER BY doc_category ASC, id DESC LIMIT 8");
                $mStmt->execute([$selected_sem, $selected_branch, $parentBr, $likeSub, $likeSub]);
                foreach ($mStmt->fetchAll() as $mr) $matched_pdfs[] = $mr;
            } catch (Exception $e) {}
            $backUrl = 'syllabus.php?' . http_build_query(['branch' => $selected_branch, 'sem' => $selected_sem, 'era' => $selected_era]);
            beu_render_subject_detail_card($curSubj, $selected_branch, $selected_sem, $backUrl, $matched_pdfs);
            ?>

        <?php else: ?>
            <!-- STEP 3: SEMESTER SUBJECTS LIST (RAINBOW PILL CARDS LIKE SCREENSHOT 6) -->
            <div class="glass-panel-strong rounded-3xl p-4 sm:p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div class="flex items-center gap-3 min-w-0">
                    <a href="syllabus.php?branch=<?php echo urlencode($selected_branch); ?>" class="w-10 h-10 rounded-2xl glass-pill flex items-center justify-center shrink-0" title="Semesters">
                        <i class="fas fa-chevron-left text-sm"></i>
                    </a>
                    <div class="min-w-0">
                        <h1 class="text-base sm:text-lg font-black text-white truncate">Semester <?php echo $selected_sem; ?> &bull; <?php echo htmlspecialchars($bMeta['short']); ?></h1>
                        <p class="text-[11px] font-bold text-slate-400"><?php echo count($active_syllabus); ?> Subjects &bull; Tap any subject for Units, YouTube &amp; AI</p>
                    </div>
                </div>
                <div class="flex flex-wrap gap-1.5">
                    <a href="notes.php?doc_type=notes&branch=<?php echo urlencode($selected_branch); ?>&sem=<?php echo $selected_sem; ?>" class="glass-pill px-3 py-1.5 rounded-xl text-[11px] font-bold">Notes</a>
                    <a href="organizers.php?doc_type=pyq&branch=<?php echo urlencode($selected_branch); ?>&sem=<?php echo $selected_sem; ?>" class="glass-pill px-3 py-1.5 rounded-xl text-[11px] font-bold">PYQ</a>
                    <a href="organizers.php?doc_type=organizer&branch=<?php echo urlencode($selected_branch); ?>&sem=<?php echo $selected_sem; ?>" class="glass-pill px-3 py-1.5 rounded-xl text-[11px] font-bold">Organizer</a>
                    <a href="download_syllabus.php?branch=<?php echo urlencode($parentBr); ?>&sem=<?php echo $selected_sem; ?>" target="_blank" class="btn-glow px-3 py-1.5 rounded-xl text-[11px] font-extrabold"><i class="fas fa-download mr-1"></i>PDF</a>
                </div>
            </div>

            <!-- Search + Regulation Filter -->
            <div class="space-y-2.5">
                <div class="relative">
                    <i class="fas fa-search absolute left-4 top-1/2 -translate-y-1/2 text-slate-400 text-xs"></i>
                    <input type="search" id="subj_filter_inp" oninput="filterSemSubjects(this.value)" placeholder="Search units, topics or subjects..." class="w-full glass-input rounded-2xl pl-10 pr-4 py-3 text-xs sm:text-sm font-semibold">
                </div>
                <div class="flex flex-wrap items-center gap-1.5">
                    <?php foreach ($eras as $eraKey => $eraLabel): $eraAct = ($selected_era === $eraKey); ?>
                        <a href="?branch=<?php echo urlencode($selected_branch); ?>&sem=<?php echo $selected_sem; ?>&era=<?php echo urlencode($eraKey); ?>"
                           class="px-3 py-1.5 rounded-xl text-[11px] font-extrabold transition <?php echo $eraAct ? 'bg-indigo-600 text-white shadow' : 'glass-panel text-slate-400'; ?>">
                            <?php echo htmlspecialchars($eraLabel); ?>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="flex items-center justify-between px-1">
                <h2 class="text-sm sm:text-base font-black text-white">Subjects</h2>
                <span class="text-[10px] font-black uppercase tracking-wider text-slate-400">COURSE OUTLINE &amp; TOPICS</span>
            </div>

            <div id="sem_subject_pills" class="space-y-3">
                <?php foreach ($active_syllabus as $idx => $subj):
                    $pal = beu_pastel_palette($idx);
                    $numStr = str_pad((string)($idx + 1), 2, '0', STR_PAD_LEFT);
                    $sCode = $subj['code'] ?? '';
                    $sName = $subj['name'] ?? '';
                    $sType = $subj['type'] ?? 'Theory';
                    $sCredits = intval($subj['credits'] ?? 3);
                    $sUrl = 'syllabus.php?' . http_build_query(['branch' => $selected_branch, 'sem' => $selected_sem, 'era' => $selected_era, 'subj' => $idx]);
                ?>
                    <a href="<?php echo htmlspecialchars($sUrl); ?>"
                       data-subj-q="<?php echo htmlspecialchars(strtolower($sCode . ' ' . $sName . ' ' . $sType . ' ' . json_encode($subj['units'] ?? []))); ?>"
                       class="sem-subj-pill flex items-center justify-between gap-3 p-3.5 sm:p-4 rounded-3xl border <?php echo $pal['card']; ?> shadow-sm hover:scale-[1.01] transition">
                        <div class="flex items-center gap-3.5 min-w-0">
                            <div class="w-12 h-12 rounded-2xl bg-white dark:bg-slate-900/80 <?php echo $pal['icon']; ?> flex items-center justify-center text-lg shadow-sm shrink-0">
                                <i class="fas <?php echo stripos($sType, 'Lab') !== false || stripos($sType, 'Practical') !== false ? 'fa-flask' : 'fa-file-alt'; ?>"></i>
                            </div>
                            <div class="min-w-0">
                                <h3 class="text-sm sm:text-base font-black text-slate-900 dark:text-white leading-snug"><?php echo htmlspecialchars($sName); ?></h3>
                                <p class="text-xs font-semibold text-slate-600 dark:text-slate-300 mt-0.5 truncate">
                                    View subject syllabus &bull; <?php echo htmlspecialchars($sCode); ?> &bull; <?php echo $sCredits; ?> Cr (<?php echo htmlspecialchars($sType); ?>)
                                </p>
                            </div>
                        </div>
                        <div class="flex items-center gap-2 shrink-0">
                            <span class="w-9 h-9 rounded-full bg-white dark:bg-slate-900/85 <?php echo $pal['pill']; ?> flex items-center justify-center text-xs font-black shadow-sm"><?php echo $numStr; ?></span>
                            <span class="w-9 h-9 rounded-full bg-white dark:bg-slate-900/85 text-slate-700 dark:text-slate-200 flex items-center justify-center text-xs shadow-sm"><i class="fas fa-arrow-up rotate-45"></i></span>
                        </div>
                    </a>
                <?php endforeach; ?>
            </div>

            <?php if (!empty($scraped_syllabus_pdfs)): ?>
                <div class="glass-panel-strong rounded-3xl p-4 sm:p-5 space-y-3">
                    <h3 class="text-xs sm:text-sm font-black text-white uppercase tracking-wider flex items-center gap-2">
                        <i class="fas fa-file-pdf text-rose-400"></i> Official BEU Syllabus PDFs (<?php echo count($scraped_syllabus_pdfs); ?>)
                    </h3>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <?php foreach ($scraped_syllabus_pdfs as $spdf): ?>
                            <div class="glass-panel rounded-2xl p-3.5 flex flex-col justify-between gap-2.5">
                                <div>
                                    <h4 class="text-xs sm:text-sm font-extrabold text-white"><?php echo htmlspecialchars($spdf['title']); ?></h4>
                                    <p class="text-[11px] text-slate-400 mt-1 line-clamp-2"><?php echo htmlspecialchars(beu_resource_description($spdf)); ?></p>
                                </div>
                                <a href="view_pdf.php?drive=<?php echo urlencode($spdf['file_url']); ?>&title=<?php echo urlencode($spdf['title']); ?>" class="btn-glow py-2 rounded-xl text-[11px] font-extrabold uppercase text-center">Open In-App PDF</a>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>

            <script>
            function filterSemSubjects(val) {
                const q = String(val || '').trim().toLowerCase();
                document.querySelectorAll('.sem-subj-pill').forEach(el => {
                    el.style.display = (!q || (el.dataset.subjQ || '').includes(q)) ? '' : 'none';
                });
            }
            </script>
        <?php endif; ?>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/common/bottom.php'; ?>
