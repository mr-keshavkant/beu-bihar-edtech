<?php
// /organizers.php — 4-Step BEU PYQs & Solved Organizers Repository (Branch Grid -> Semesters -> Subject Cards & PDFs)
require_once __DIR__ . '/common/config.php';
require_once __DIR__ . '/common/beu_data.php';
require_once __DIR__ . '/common/beu_drilldown_ui.php';

ensure_beu_library_schema($db);

$page_title = 'PYQs & Organizers';
require_once __DIR__ . '/common/header.php';

$grid_branches = get_beu_grid_branches();
$syllabus_catalog = get_beu_syllabus_catalog();

$doc_type = strtolower(trim($_GET['doc_type'] ?? 'all'));
if (!in_array($doc_type, ['all', 'pyq', 'organizer', 'syllabus'], true)) $doc_type = 'all';

$user_branch = beu_resolve_grid_branch((string)($user_branch_hdr ?: 'CSE'));
$raw_branch = trim((string)($_GET['branch'] ?? ''));
$selected_branch = ($raw_branch === 'ALL') ? 'ALL' : ($raw_branch !== '' ? beu_resolve_grid_branch($raw_branch) : '');
$selected_sem = isset($_GET['sem']) ? max(0, min(8, intval($_GET['sem']))) : 0;
$selected_subj_idx = isset($_GET['subj']) && $_GET['subj'] !== '' ? max(0, intval($_GET['subj'])) : -1;
$search_q = trim((string)($_GET['q'] ?? ''));

$pyq_total = 0; $org_total = 0; $syl_total = 0;
$counts_by_branch = [];
try {
    $pyq_total = (int)$db->query("SELECT COUNT(*) FROM organizers_db WHERE doc_category = 'pyq'")->fetchColumn();
    $org_total = (int)$db->query("SELECT COUNT(*) FROM organizers_db WHERE doc_category = 'organizer'")->fetchColumn();
    $syl_total = (int)$db->query("SELECT COUNT(*) FROM organizers_db WHERE doc_category = 'syllabus'")->fetchColumn();
    $catCond = in_array($doc_type, ['pyq', 'organizer', 'syllabus'], true)
        ? ("doc_category = " . $db->quote($doc_type))
        : "doc_category IN ('pyq', 'organizer', 'syllabus')";
    foreach ($db->query("SELECT UPPER(branch) AS br, COUNT(*) AS cnt FROM organizers_db WHERE $catCond GROUP BY UPPER(branch)")->fetchAll() as $bc) {
        $counts_by_branch[$bc['br']] = (int)$bc['cnt'];
    }
} catch (Exception $e) {}
?>

<div class="w-full max-w-5xl mx-auto px-3 sm:px-5 pt-4 pb-28 space-y-5 min-w-0">

    <?php if ($selected_branch === '' && $search_q === ''): ?>
        <!-- STEP 1: PYQ / ORGANIZER BRANCH GRID -->
        <?php
        $topTabs = '<div class="flex flex-wrap gap-1.5">'
            . '<a href="?doc_type=pyq" class="px-3 py-1.5 rounded-xl text-[11px] font-extrabold ' . ($doc_type === 'pyq' ? 'btn-glow' : 'glass-pill') . '">PYQs (' . $pyq_total . ')</a>'
            . '<a href="?doc_type=organizer" class="px-3 py-1.5 rounded-xl text-[11px] font-extrabold ' . ($doc_type === 'organizer' ? 'btn-glow' : 'glass-pill') . '">Organizers (' . $org_total . ')</a>'
            . '<a href="?doc_type=all" class="px-3 py-1.5 rounded-xl text-[11px] font-extrabold ' . ($doc_type === 'all' ? 'btn-glow' : 'glass-pill') . '">All</a>'
            . '</div>';
        beu_render_branch_grid([
            'title' => $doc_type === 'pyq' ? 'BEU PYQ PAPERS' : ($doc_type === 'organizer' ? 'SOLVED ORGANIZERS' : 'PYQs & ORGANIZERS'),
            'subtitle' => 'PREVIOUS YEAR UNIVERSITY QUESTION PAPERS & SOLVED QUESTION BANKS (SEM 1–8)',
            'icon' => 'fa-file-invoice',
            'accent' => $doc_type === 'organizer' ? 'bg-emerald-600' : 'bg-amber-600',
            'base_page' => 'organizers.php',
            'extra_params' => ['doc_type' => $doc_type],
            'user_branch' => $user_branch,
            'counts_by_branch' => $counts_by_branch,
            'top_badges' => $topTabs
        ]);
        ?>

    <?php elseif ($selected_branch !== 'ALL' && $selected_sem === 0 && $search_q === ''): ?>
        <!-- STEP 2: PASTEL SEMESTER PILLS -->
        <?php
        $bMeta = $grid_branches[$selected_branch];
        $parentBr = $bMeta['parent'];
        $sem_subs = [];
        for ($s = 1; $s <= 8; $s++) {
            $subCnt = count($syllabus_catalog[$parentBr][$s] ?? []);
            $pdfCnt = 0;
            try {
                $catWhere = in_array($doc_type, ['pyq', 'organizer', 'syllabus'], true)
                    ? ("doc_category = " . $db->quote($doc_type))
                    : "doc_category IN ('pyq', 'organizer', 'syllabus')";
                $st = $db->prepare("SELECT COUNT(*) FROM organizers_db WHERE $catWhere AND semester = ? AND (branch = ? OR branch = ? OR (semester <= 2 AND branch IN ('CSE','EE')))");
                $st->execute([$s, $selected_branch, $parentBr]);
                $pdfCnt = (int)$st->fetchColumn();
            } catch (Exception $e) {}
            $lbl = $doc_type === 'pyq' ? 'PYQ Papers' : ($doc_type === 'organizer' ? 'Solved Organizers' : 'Papers & Organizers');
            $sem_subs[$s] = "$pdfCnt $lbl • $subCnt subjects";
        }
        $tabs = '<div class="flex flex-wrap gap-1.5">'
            . '<a href="?doc_type=pyq&branch=' . urlencode($selected_branch) . '" class="px-3 py-1.5 rounded-xl text-[11px] font-extrabold ' . ($doc_type === 'pyq' ? 'btn-glow' : 'glass-pill') . '">PYQs</a>'
            . '<a href="?doc_type=organizer&branch=' . urlencode($selected_branch) . '" class="px-3 py-1.5 rounded-xl text-[11px] font-extrabold ' . ($doc_type === 'organizer' ? 'btn-glow' : 'glass-pill') . '">Organizers</a>'
            . '<a href="syllabus.php?branch=' . urlencode($selected_branch) . '" class="glass-pill px-3 py-1.5 rounded-xl text-[11px] font-bold">Syllabus</a>'
            . '<a href="notes.php?branch=' . urlencode($selected_branch) . '" class="glass-pill px-3 py-1.5 rounded-xl text-[11px] font-bold">Notes</a>'
            . '</div>';
        beu_render_semester_pills([
            'branch' => $selected_branch,
            'base_page' => 'organizers.php',
            'extra_params' => ['doc_type' => $doc_type],
            'sem_subtitles' => $sem_subs,
            'mode_label' => $doc_type === 'organizer' ? 'SOLVED ORGANIZERS' : 'QUESTION PAPERS & SOLVED',
            'section_tabs' => $tabs
        ]);
        ?>

    <?php else: ?>
        <?php
        $bMeta = $selected_branch !== 'ALL' && isset($grid_branches[$selected_branch]) ? $grid_branches[$selected_branch] : null;
        $parentBr = $bMeta ? $bMeta['parent'] : 'ALL';
        $subjects = ($bMeta && $selected_sem > 0) ? ($syllabus_catalog[$parentBr][$selected_sem] ?? []) : [];

        $where = "WHERE doc_category IN ('pyq', 'organizer', 'syllabus')";
        $params = [];
        if (in_array($doc_type, ['pyq', 'organizer', 'syllabus'], true)) {
            $where = "WHERE doc_category = ?";
            $params[] = $doc_type;
        }
        if ($selected_branch !== '' && $selected_branch !== 'ALL') {
            if ($selected_sem > 0 && $selected_sem <= 2) {
                $where .= " AND (branch = ? OR branch = ? OR (semester <= 2 AND branch IN ('CSE', 'EE')))";
                array_push($params, $selected_branch, $parentBr);
            } else {
                $where .= " AND (branch = ? OR branch = ?)";
                array_push($params, $selected_branch, $parentBr);
            }
        }
        if ($selected_sem > 0) {
            $where .= " AND semester = ?";
            $params[] = $selected_sem;
        }
        if ($search_q !== '') {
            $where .= " AND (title LIKE ? OR subject LIKE ? OR paper_year LIKE ?)";
            $like = '%' . $search_q . '%';
            array_push($params, $like, $like, $like);
        }

        $organizers = [];
        try {
            $stmt = $db->prepare("SELECT * FROM organizers_db $where ORDER BY semester ASC, id DESC");
            $stmt->execute($params);
            $organizers = $stmt->fetchAll();
        } catch (Exception $e) {}
        ?>

        <?php if ($selected_subj_idx >= 0 && isset($subjects[$selected_subj_idx])): ?>
            <?php
            $curSubj = $subjects[$selected_subj_idx];
            $backUrl = 'organizers.php?' . http_build_query(['doc_type' => $doc_type, 'branch' => $selected_branch, 'sem' => $selected_sem]);
            beu_render_subject_detail_card($curSubj, $selected_branch, $selected_sem, $backUrl, $organizers);
            ?>
        <?php else: ?>
            <!-- STEP 3: PYQ & SOLVED ORGANIZER FILES + SUBJECT STUDY CARDS -->
            <div class="glass-panel-strong rounded-3xl p-4 sm:p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div class="flex items-center gap-3 min-w-0">
                    <a href="organizers.php?doc_type=<?php echo urlencode($doc_type); ?><?php echo ($bMeta && $selected_sem > 0) ? '&branch=' . urlencode($selected_branch) : ''; ?>" class="w-10 h-10 rounded-2xl glass-pill flex items-center justify-center shrink-0" title="Back">
                        <i class="fas fa-chevron-left text-sm"></i>
                    </a>
                    <div class="min-w-0">
                        <h1 class="text-base sm:text-lg font-black text-white truncate">
                            <?php echo $bMeta ? htmlspecialchars($bMeta['short']) . ($selected_sem > 0 ? " &bull; Sem $selected_sem" : '') : 'BEU Exam Bank Search'; ?>
                        </h1>
                        <p class="text-[11px] font-bold text-slate-400">
                            <?php echo count($organizers); ?> <?php echo $doc_type === 'pyq' ? 'PYQ Papers' : ($doc_type === 'organizer' ? 'Solved Organizers' : 'Exam Resources'); ?>
                            <?php if ($search_q !== ''): ?> matching &ldquo;<?php echo htmlspecialchars($search_q); ?>&rdquo;<?php endif; ?>
                        </p>
                    </div>
                </div>
                <div class="flex flex-wrap gap-1.5">
                    <a href="?doc_type=pyq&branch=<?php echo urlencode($selected_branch ?: 'ALL'); ?>&sem=<?php echo $selected_sem; ?>" class="px-3 py-1.5 rounded-xl text-[11px] font-extrabold <?php echo $doc_type === 'pyq' ? 'btn-glow' : 'glass-pill'; ?>">PYQs (<?php echo $pyq_total; ?>)</a>
                    <a href="?doc_type=organizer&branch=<?php echo urlencode($selected_branch ?: 'ALL'); ?>&sem=<?php echo $selected_sem; ?>" class="px-3 py-1.5 rounded-xl text-[11px] font-extrabold <?php echo $doc_type === 'organizer' ? 'btn-glow' : 'glass-pill'; ?>">Organizers (<?php echo $org_total; ?>)</a>
                    <a href="?doc_type=all&branch=<?php echo urlencode($selected_branch ?: 'ALL'); ?>&sem=<?php echo $selected_sem; ?>" class="px-3 py-1.5 rounded-xl text-[11px] font-extrabold <?php echo $doc_type === 'all' ? 'btn-glow' : 'glass-pill'; ?>">All</a>
                </div>
            </div>

            <form action="organizers.php" method="GET" class="glass-panel rounded-2xl p-3.5 grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                <input type="hidden" name="doc_type" value="<?php echo htmlspecialchars($doc_type); ?>">
                <select name="branch" onchange="this.form.submit()" class="w-full glass-input text-xs font-bold py-2.5 px-3 rounded-xl">
                    <option value="ALL" <?php echo ($selected_branch === 'ALL' || $selected_branch === '') ? 'selected' : ''; ?>>All Branches</option>
                    <?php foreach ($grid_branches as $gk => $gm): ?>
                        <option value="<?php echo htmlspecialchars($gk); ?>" <?php echo $selected_branch === $gk ? 'selected' : ''; ?>><?php echo htmlspecialchars($gm['short'] . ' — ' . $gm['name']); ?></option>
                    <?php endforeach; ?>
                </select>
                <select name="sem" onchange="this.form.submit()" class="w-full glass-input text-xs font-bold py-2.5 px-3 rounded-xl">
                    <option value="0" <?php echo $selected_sem === 0 ? 'selected' : ''; ?>>All 8 Semesters</option>
                    <?php for ($i = 1; $i <= 8; $i++): ?><option value="<?php echo $i; ?>" <?php echo $selected_sem === $i ? 'selected' : ''; ?>>Semester <?php echo $i; ?></option><?php endfor; ?>
                </select>
                <div class="flex gap-2">
                    <input type="text" name="q" value="<?php echo htmlspecialchars($search_q); ?>" placeholder="Search subject, year (2023)..." class="w-full glass-input text-xs py-2.5 px-3 rounded-xl min-w-0">
                    <button type="submit" class="btn-glow px-3.5 rounded-xl text-xs font-extrabold shrink-0"><i class="fas fa-search"></i></button>
                </div>
            </form>

            <?php if (!empty($organizers)): ?>
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3.5">
                    <?php foreach ($organizers as $org):
                        $raw_url = trim((string)$org['file_url']);
                        $href = (strpos($raw_url, 'http') === 0)
                            ? ('view_pdf.php?drive=' . urlencode($raw_url) . '&title=' . urlencode($org['title']))
                            : ('view_pdf.php?file=' . urlencode(basename($raw_url)));
                        $cat = $org['doc_category'] ?? 'organizer';
                        $desc = beu_resource_description($org);
                    ?>
                        <div class="glass-panel rounded-3xl p-4 flex flex-col justify-between gap-3 hover:border-indigo-400/50 transition min-w-0">
                            <div class="min-w-0 space-y-1.5">
                                <div class="flex flex-wrap items-center gap-1.5">
                                    <span class="px-2 py-0.5 rounded-full bg-indigo-500/15 text-indigo-600 dark:text-cyan-300 text-[10px] font-black uppercase">
                                        <?php echo htmlspecialchars($org['branch']); ?> &bull; Sem <?php echo (int)$org['semester']; ?>
                                    </span>
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-black uppercase <?php echo $cat === 'pyq' ? 'bg-amber-500/20 text-amber-600 dark:text-amber-300' : ($cat === 'syllabus' ? 'bg-sky-500/20 text-sky-600 dark:text-sky-300' : 'bg-emerald-500/20 text-emerald-600 dark:text-emerald-300'); ?>">
                                        <?php echo $cat === 'pyq' ? 'PYQ Paper' : ($cat === 'syllabus' ? 'Syllabus' : 'Solved Organizer'); ?>
                                    </span>
                                    <?php if (!empty($org['paper_year'])): ?>
                                        <span class="px-2 py-0.5 rounded-full bg-slate-500/15 text-slate-500 dark:text-slate-300 text-[10px] font-black"><?php echo htmlspecialchars($org['paper_year']); ?></span>
                                    <?php endif; ?>
                                </div>
                                <h3 class="text-sm font-extrabold text-white line-clamp-2 leading-snug"><?php echo htmlspecialchars($org['title']); ?></h3>
                                <p class="text-[11px] font-bold text-slate-400 truncate"><?php echo htmlspecialchars($org['subject']); ?></p>
                                <p class="text-xs text-slate-400 leading-relaxed line-clamp-2"><?php echo htmlspecialchars($desc); ?></p>
                            </div>
                            <a href="<?php echo htmlspecialchars($href); ?>" class="btn-glow w-full py-2.5 rounded-xl text-xs font-extrabold uppercase flex items-center justify-center gap-1.5">
                                <i class="fas fa-book-open"></i> Open In-App PDF
                            </a>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="glass-panel rounded-3xl p-8 text-center space-y-3">
                    <i class="fas fa-file-invoice text-slate-400 text-3xl"></i>
                    <h3 class="text-sm font-extrabold text-white">No Files Match This Filter</h3>
                    <div class="flex flex-wrap justify-center gap-2 pt-1">
                        <a href="organizers.php?doc_type=all&branch=ALL&sem=0" class="btn-glow px-4 py-2 rounded-xl text-xs font-extrabold uppercase">Show Full Exam Bank</a>
                        <a href="organizers.php?doc_type=<?php echo urlencode($doc_type); ?>" class="glass-pill px-4 py-2 rounded-xl text-xs font-bold">Browse Branches</a>
                    </div>
                </div>
            <?php endif; ?>

            <?php if (!empty($subjects)): ?>
                <div class="space-y-3 pt-2">
                    <div class="flex items-center justify-between px-1">
                        <h2 class="text-sm sm:text-base font-black text-white">Semester <?php echo $selected_sem; ?> Subjects</h2>
                        <span class="text-[10px] font-black uppercase tracking-wider text-slate-400">TOPICS &amp; STUDY GUIDES</span>
                    </div>
                    <div class="space-y-2.5">
                        <?php foreach ($subjects as $idx => $subj):
                            $pal = beu_pastel_palette($idx);
                            $numStr = str_pad((string)($idx + 1), 2, '0', STR_PAD_LEFT);
                            $sUrl = 'organizers.php?' . http_build_query(['doc_type' => $doc_type, 'branch' => $selected_branch, 'sem' => $selected_sem, 'subj' => $idx]);
                        ?>
                            <a href="<?php echo htmlspecialchars($sUrl); ?>" class="flex items-center justify-between gap-3 p-3.5 sm:p-4 rounded-3xl border <?php echo $pal['card']; ?> transition hover:scale-[1.01]">
                                <div class="flex items-center gap-3.5 min-w-0">
                                    <div class="w-11 h-11 rounded-2xl bg-white dark:bg-slate-900/80 <?php echo $pal['icon']; ?> flex items-center justify-center shrink-0 shadow-sm"><i class="fas fa-file-alt"></i></div>
                                    <div class="min-w-0">
                                        <h3 class="text-sm font-black text-slate-900 dark:text-white truncate"><?php echo htmlspecialchars($subj['name']); ?></h3>
                                        <p class="text-xs font-semibold text-slate-600 dark:text-slate-300 truncate">Topics, YouTube, AI Doubt &amp; Exam Prep &bull; <?php echo htmlspecialchars($subj['code']); ?></p>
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
            <?php endif; ?>
        <?php endif; ?>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/common/bottom.php'; ?>
