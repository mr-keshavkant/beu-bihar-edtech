<?php
// /notes.php — 4-Step BEU Handwritten Notes & Reference Books Explorer (Branch -> Sem -> Subject -> Units & PDFs)
require_once __DIR__ . '/common/config.php';
require_once __DIR__ . '/common/beu_data.php';
require_once __DIR__ . '/common/beu_drilldown_ui.php';

ensure_beu_library_schema($db);

$page_title = 'Handwritten Notes & Books';
require_once __DIR__ . '/common/header.php';

$grid_branches = get_beu_grid_branches();
$syllabus_catalog = get_beu_syllabus_catalog();

$doc_type = strtolower(trim($_GET['doc_type'] ?? 'notes'));
if (!in_array($doc_type, ['notes', 'book'], true)) $doc_type = 'notes';

$user_branch = beu_resolve_grid_branch((string)($user_branch_hdr ?: 'CSE'));
$raw_branch = trim((string)($_GET['branch'] ?? ''));
$selected_branch = $raw_branch !== '' ? beu_resolve_grid_branch($raw_branch) : '';
$selected_sem = isset($_GET['sem']) ? max(0, min(8, intval($_GET['sem']))) : 0;
$selected_subj_idx = isset($_GET['subj']) && $_GET['subj'] !== '' ? max(0, intval($_GET['subj'])) : -1;
$search_q = trim((string)($_GET['q'] ?? ''));

$notes_count = 0; $books_count = 0;
$counts_by_branch = [];
try {
    $notes_count = (int)$db->query("SELECT COUNT(*) FROM organizers_db WHERE doc_category = 'notes'")->fetchColumn();
    $books_count = (int)$db->query("SELECT COUNT(*) FROM organizers_db WHERE doc_category = 'book'")->fetchColumn();
    foreach ($db->query("SELECT UPPER(branch) AS br, COUNT(*) AS cnt FROM organizers_db WHERE doc_category IN ('notes','book') GROUP BY UPPER(branch)")->fetchAll() as $bc) {
        $counts_by_branch[$bc['br']] = (int)$bc['cnt'];
    }
} catch (Exception $e) {}
?>

<div class="w-full max-w-5xl mx-auto px-3 sm:px-5 pt-4 pb-28 space-y-5 min-w-0">

    <?php if ($search_q !== '' && $selected_branch === ''): ?>
        <?php
        $found = [];
        try {
            $like = '%' . $search_q . '%';
            $st = $db->prepare("SELECT * FROM organizers_db WHERE doc_category IN ('notes','book') AND (title LIKE ? OR subject LIKE ? OR branch LIKE ?) ORDER BY semester ASC, id DESC LIMIT 40");
            $st->execute([$like, $like, $like]);
            $found = $st->fetchAll();
        } catch (Exception $e) {}
        ?>
        <div class="glass-panel-strong rounded-3xl p-4 sm:p-5 flex items-center justify-between gap-3">
            <div>
                <h1 class="text-base sm:text-lg font-black text-white">Notes Search: &ldquo;<?php echo htmlspecialchars($search_q); ?>&rdquo;</h1>
                <p class="text-xs text-slate-400"><?php echo count($found); ?> matching notes/books</p>
            </div>
            <a href="notes.php" class="glass-pill px-3.5 py-2 rounded-xl text-xs font-extrabold">Browse Branches</a>
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
            <?php foreach ($found as $fn): ?>
                <div class="glass-panel rounded-2xl p-4 flex flex-col justify-between gap-3">
                    <div>
                        <span class="px-2 py-0.5 rounded-full bg-emerald-500/15 text-emerald-600 dark:text-emerald-300 text-[10px] font-black uppercase"><?php echo htmlspecialchars($fn['branch'] . ' • Sem ' . $fn['semester']); ?></span>
                        <h3 class="text-sm font-extrabold text-white mt-1.5"><?php echo htmlspecialchars($fn['title']); ?></h3>
                        <p class="text-xs text-slate-400 mt-1 line-clamp-2"><?php echo htmlspecialchars(beu_resource_description($fn)); ?></p>
                    </div>
                    <a href="view_pdf.php?drive=<?php echo urlencode($fn['file_url']); ?>&title=<?php echo urlencode($fn['title']); ?>" class="btn-glow py-2 rounded-xl text-xs font-extrabold uppercase text-center">Read PDF</a>
                </div>
            <?php endforeach; ?>
        </div>

    <?php elseif ($selected_branch === ''): ?>
        <!-- STEP 1: NOTES & BOOKS BRANCH GRID -->
        <?php
        $topTabs = '<div class="flex gap-1.5">'
            . '<a href="?doc_type=notes" class="px-3 py-1.5 rounded-xl text-[11px] font-extrabold ' . ($doc_type === 'notes' ? 'btn-glow' : 'glass-pill') . '">Notes (' . $notes_count . ')</a>'
            . '<a href="?doc_type=book" class="px-3 py-1.5 rounded-xl text-[11px] font-extrabold ' . ($doc_type === 'book' ? 'btn-glow' : 'glass-pill') . '">Books (' . $books_count . ')</a>'
            . '</div>';
        beu_render_branch_grid([
            'title' => $doc_type === 'book' ? 'REFERENCE BOOKS' : 'NOTES & MATERIALS',
            'subtitle' => 'HANDWRITTEN NOTES, UNIT PDFS & STANDARD TEXTBOOKS (SEM 1–8)',
            'icon' => $doc_type === 'book' ? 'fa-book' : 'fa-sticky-note',
            'accent' => 'bg-amber-600',
            'base_page' => 'notes.php',
            'extra_params' => ['doc_type' => $doc_type],
            'user_branch' => $user_branch,
            'counts_by_branch' => $counts_by_branch,
            'top_badges' => $topTabs
        ]);
        ?>

    <?php elseif ($selected_sem === 0): ?>
        <!-- STEP 2: PASTEL SEMESTER PILLS -->
        <?php
        $bMeta = $grid_branches[$selected_branch];
        $parentBr = $bMeta['parent'];
        $sem_subs = [];
        for ($s = 1; $s <= 8; $s++) {
            $subCnt = count($syllabus_catalog[$parentBr][$s] ?? []);
            $pdfCnt = 0;
            try {
                $st = $db->prepare("SELECT COUNT(*) FROM organizers_db WHERE doc_category IN ('notes','book') AND semester = ? AND (branch = ? OR branch = ? OR (semester <= 2 AND branch = 'CSE'))");
                $st->execute([$s, $selected_branch, $parentBr]);
                $pdfCnt = (int)$st->fetchColumn();
            } catch (Exception $e) {}
            $sem_subs[$s] = "$pdfCnt PDFs • $subCnt subjects";
        }
        $tabs = '<div class="flex flex-wrap gap-1.5">'
            . '<a href="syllabus.php?branch=' . urlencode($selected_branch) . '" class="glass-pill px-3 py-1.5 rounded-xl text-[11px] font-bold">Syllabus</a>'
            . '<a href="organizers.php?doc_type=pyq&branch=' . urlencode($selected_branch) . '" class="glass-pill px-3 py-1.5 rounded-xl text-[11px] font-bold">PYQs</a>'
            . '<a href="organizers.php?doc_type=organizer&branch=' . urlencode($selected_branch) . '" class="glass-pill px-3 py-1.5 rounded-xl text-[11px] font-bold">Organizers</a>'
            . '</div>';
        beu_render_semester_pills([
            'branch' => $selected_branch,
            'base_page' => 'notes.php',
            'extra_params' => ['doc_type' => $doc_type],
            'sem_subtitles' => $sem_subs,
            'mode_label' => $doc_type === 'book' ? 'BOOKS & SUBJECTS' : 'NOTES & LECTURES',
            'section_tabs' => $tabs
        ]);
        ?>

    <?php else: ?>
        <?php
        $bMeta = $grid_branches[$selected_branch];
        $parentBr = $bMeta['parent'];
        $subjects = $syllabus_catalog[$parentBr][$selected_sem] ?? [];

        // Fetch strictly separated Notes / Books for Branch x Sem
        $filtered_docs = [];
        $seen_urls = [];
        try {
            if ($selected_sem <= 2) {
                $lib_stmt = $db->prepare("SELECT * FROM organizers_db WHERE doc_category = ? AND semester = ? AND (branch = ? OR branch = ? OR branch = 'CSE') ORDER BY (branch = ?) DESC, id DESC");
                $lib_stmt->execute([$doc_type, $selected_sem, $selected_branch, $parentBr, $selected_branch]);
            } else {
                $lib_stmt = $db->prepare("SELECT * FROM organizers_db WHERE doc_category = ? AND semester = ? AND (branch = ? OR branch = ?) ORDER BY (branch = ?) DESC, id DESC");
                $lib_stmt->execute([$doc_type, $selected_sem, $selected_branch, $parentBr, $selected_branch]);
            }
            foreach ($lib_stmt->fetchAll() as $lr) {
                $u = trim((string)$lr['file_url']);
                if ($u === '' || isset($seen_urls[$u])) continue;
                $seen_urls[$u] = true;
                $lr['is_library'] = true;
                $lr['course_title'] = ($lr['branch'] !== $selected_branch && $selected_sem <= 2) ? '1st Year Common (BEU)' : ($lr['branch'] . ' • Sem ' . $lr['semester']);
                $filtered_docs[] = $lr;
            }
        } catch (Exception $e) {}
        ?>

        <?php if ($selected_subj_idx >= 0 && isset($subjects[$selected_subj_idx])): ?>
            <?php
            $curSubj = $subjects[$selected_subj_idx];
            $backUrl = 'notes.php?' . http_build_query(['doc_type' => $doc_type, 'branch' => $selected_branch, 'sem' => $selected_sem]);
            beu_render_subject_detail_card($curSubj, $selected_branch, $selected_sem, $backUrl, $filtered_docs);
            ?>
        <?php else: ?>
            <!-- STEP 3: NOTES / BOOKS LIST + RAINBOW SUBJECT PILLS -->
            <div class="glass-panel-strong rounded-3xl p-4 sm:p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div class="flex items-center gap-3 min-w-0">
                    <a href="notes.php?doc_type=<?php echo urlencode($doc_type); ?>&branch=<?php echo urlencode($selected_branch); ?>" class="w-10 h-10 rounded-2xl glass-pill flex items-center justify-center shrink-0" title="Semesters">
                        <i class="fas fa-chevron-left text-sm"></i>
                    </a>
                    <div class="min-w-0">
                        <h1 class="text-base sm:text-lg font-black text-white truncate">Semester <?php echo $selected_sem; ?> &bull; <?php echo htmlspecialchars($bMeta['short']); ?> <?php echo $doc_type === 'book' ? 'Books' : 'Notes'; ?></h1>
                        <p class="text-[11px] font-bold text-slate-400"><?php echo count($filtered_docs); ?> Ready PDFs &bull; <?php echo count($subjects); ?> Subject Study Guides</p>
                    </div>
                </div>
                <div class="flex flex-wrap gap-1.5">
                    <a href="?doc_type=notes&branch=<?php echo urlencode($selected_branch); ?>&sem=<?php echo $selected_sem; ?>" class="px-3 py-1.5 rounded-xl text-[11px] font-extrabold <?php echo $doc_type === 'notes' ? 'btn-glow' : 'glass-pill'; ?>">Notes</a>
                    <a href="?doc_type=book&branch=<?php echo urlencode($selected_branch); ?>&sem=<?php echo $selected_sem; ?>" class="px-3 py-1.5 rounded-xl text-[11px] font-extrabold <?php echo $doc_type === 'book' ? 'btn-glow' : 'glass-pill'; ?>">Books</a>
                    <a href="organizers.php?doc_type=pyq&branch=<?php echo urlencode($selected_branch); ?>&sem=<?php echo $selected_sem; ?>" class="glass-pill px-3 py-1.5 rounded-xl text-[11px] font-bold">PYQ</a>
                    <a href="organizers.php?doc_type=organizer&branch=<?php echo urlencode($selected_branch); ?>&sem=<?php echo $selected_sem; ?>" class="glass-pill px-3 py-1.5 rounded-xl text-[11px] font-bold">Organizer</a>
                </div>
            </div>

            <div class="relative">
                <i class="fas fa-search absolute left-4 top-1/2 -translate-y-1/2 text-slate-400 text-xs"></i>
                <input type="search" id="notes_filter_inp" oninput="filterNotesList(this.value)" placeholder="Filter notes, subject or topic..." class="w-full glass-input rounded-2xl pl-10 pr-4 py-3 text-xs sm:text-sm font-semibold">
            </div>

            <!-- Uploaded Notes / Reference Books Cards with Detailed Descriptions -->
            <div class="space-y-3">
                <div class="flex items-center justify-between px-1">
                    <h2 class="text-sm sm:text-base font-black text-white"><?php echo $doc_type === 'book' ? 'Reference Textbooks' : 'Handwritten Notes & Lecture PDFs'; ?></h2>
                    <span class="text-xs font-bold text-slate-400"><?php echo count($filtered_docs); ?> Files</span>
                </div>

                <?php if (!empty($filtered_docs)): ?>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                        <?php foreach ($filtered_docs as $fn):
                            $doc_href = 'view_pdf.php?drive=' . urlencode($fn['file_url']) . '&title=' . urlencode($fn['title']);
                            $desc = beu_resource_description($fn);
                        ?>
                            <div class="note-item-card glass-panel rounded-3xl p-4 sm:p-5 flex flex-col justify-between gap-3" data-q="<?php echo htmlspecialchars(strtolower($fn['title'] . ' ' . ($fn['subject'] ?? '') . ' ' . $desc)); ?>">
                                <div class="space-y-1.5">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <span class="px-2.5 py-0.5 rounded-full bg-emerald-500/15 text-emerald-600 dark:text-emerald-300 text-[10px] font-black uppercase"><?php echo htmlspecialchars($fn['course_title']); ?></span>
                                        <span class="px-2 py-0.5 rounded-full bg-amber-500/15 text-amber-600 dark:text-amber-300 text-[10px] font-black uppercase"><?php echo $doc_type === 'book' ? 'Book' : 'Notes'; ?></span>
                                    </div>
                                    <h3 class="text-sm font-extrabold text-white leading-snug"><?php echo htmlspecialchars($fn['title']); ?></h3>
                                    <p class="text-xs text-slate-400 leading-relaxed line-clamp-2"><?php echo htmlspecialchars($desc); ?></p>
                                </div>
                                <a href="<?php echo htmlspecialchars($doc_href); ?>" class="btn-glow w-full py-2.5 rounded-xl text-xs font-extrabold uppercase text-center">
                                    <i class="fas fa-book-open mr-1"></i> Read In-App PDF
                                </a>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="glass-panel rounded-3xl p-6 text-center space-y-2">
                        <p class="text-xs sm:text-sm font-bold text-slate-300">No PDF uploaded specifically for <?php echo htmlspecialchars($bMeta['short']); ?> Sem <?php echo $selected_sem; ?> yet — explore Subject Unit Notes &amp; Videos below!</p>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Subject-Wise Rainbow Pill Guides (Step 3 -> Step 4 Drill-Down) -->
            <div class="space-y-3 pt-1">
                <div class="flex items-center justify-between px-1">
                    <h2 class="text-sm sm:text-base font-black text-white">Subject Topic Guides</h2>
                    <span class="text-[10px] font-black uppercase tracking-wider text-slate-400">UNITS • YOUTUBE • AI</span>
                </div>
                <div class="space-y-2.5">
                    <?php foreach ($subjects as $idx => $subj):
                        $pal = beu_pastel_palette($idx);
                        $numStr = str_pad((string)($idx + 1), 2, '0', STR_PAD_LEFT);
                        $sUrl = 'notes.php?' . http_build_query(['doc_type' => $doc_type, 'branch' => $selected_branch, 'sem' => $selected_sem, 'subj' => $idx]);
                    ?>
                        <a href="<?php echo htmlspecialchars($sUrl); ?>" data-q="<?php echo htmlspecialchars(strtolower(($subj['code'] ?? '') . ' ' . ($subj['name'] ?? ''))); ?>"
                           class="note-item-card flex items-center justify-between gap-3 p-3.5 sm:p-4 rounded-3xl border <?php echo $pal['card']; ?> transition hover:scale-[1.01]">
                            <div class="flex items-center gap-3.5 min-w-0">
                                <div class="w-11 h-11 rounded-2xl bg-white dark:bg-slate-900/80 <?php echo $pal['icon']; ?> flex items-center justify-center shrink-0 shadow-sm"><i class="fas fa-book-reader"></i></div>
                                <div class="min-w-0">
                                    <h3 class="text-sm font-black text-slate-900 dark:text-white truncate"><?php echo htmlspecialchars($subj['name']); ?></h3>
                                    <p class="text-xs font-semibold text-slate-600 dark:text-slate-300 truncate">Unit-wise notes, YouTube lectures &amp; AI help &bull; <?php echo htmlspecialchars($subj['code']); ?></p>
                                </div>
                            </div>
                            <div class="flex items-center gap-2 shrink-0">
                                <span class="w-8 h-8 rounded-full bg-white dark:bg-slate-900/85 <?php echo $pal['pill']; ?> flex items-center justify-center text-xs font-black"><?php echo $numStr; ?></span>
                                <span class="w-8 h-8 rounded-full bg-white dark:bg-slate-900/85 flex items-center justify-center text-xs"><i class="fas fa-arrow-up rotate-45"></i></span>
                            </div>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>

            <script>
            function filterNotesList(val) {
                const q = String(val || '').trim().toLowerCase();
                document.querySelectorAll('.note-item-card').forEach(el => {
                    el.style.display = (!q || (el.dataset.q || '').includes(q)) ? '' : 'none';
                });
            }
            </script>
        <?php endif; ?>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/common/bottom.php'; ?>
