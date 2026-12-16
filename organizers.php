<?php
// /organizers.php - Separated BEU PYQ Question Papers & Solved Organizers (Branch x Semester)
require_once __DIR__ . '/common/config.php';
require_once __DIR__ . '/common/beu_data.php';

ensure_beu_library_schema($db);

$page_title = 'PYQs & Organizers';
require_once __DIR__ . '/common/header.php';

$beu_branches = get_beu_branches();
$branches = ['ALL' => 'All Branches'];
foreach ($beu_branches as $k => $meta) {
    $branches[$k] = $meta['name'];
}

$doc_type = strtolower(trim($_GET['doc_type'] ?? 'all'));
if (!in_array($doc_type, ['all', 'pyq', 'organizer', 'syllabus'], true)) $doc_type = 'all';

$default_br = (!empty($user_branch_hdr) && isset($beu_branches[$user_branch_hdr])) ? $user_branch_hdr : 'ALL';
$selected_branch = strtoupper(trim($_GET['branch'] ?? $default_br));
$selected_sem = intval($_GET['sem'] ?? 0);
$search_q = trim($_GET['q'] ?? '');

if (!array_key_exists($selected_branch, $branches)) $selected_branch = 'ALL';
if ($selected_sem < 0 || $selected_sem > 8) $selected_sem = 0;

$where = "WHERE doc_category IN ('pyq', 'organizer', 'syllabus')";
$params = [];
if (in_array($doc_type, ['pyq', 'organizer', 'syllabus'], true)) {
    $where = "WHERE doc_category = ?";
    $params[] = $doc_type;
}
if ($selected_branch !== 'ALL') {
    if ($selected_sem > 0 && $selected_sem <= 2) {
        $where .= " AND (branch = ? OR (semester <= 2 AND branch IN ('CSE', 'EE')))";
        $params[] = $selected_branch;
    } else {
        $where .= " AND branch = ?";
        $params[] = $selected_branch;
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
$pyq_total = 0;
$org_total = 0;
$syl_total = 0;
try {
    $pyq_total = (int)$db->query("SELECT COUNT(*) FROM organizers_db WHERE doc_category = 'pyq'")->fetchColumn();
    $org_total = (int)$db->query("SELECT COUNT(*) FROM organizers_db WHERE doc_category = 'organizer'")->fetchColumn();
    $syl_total = (int)$db->query("SELECT COUNT(*) FROM organizers_db WHERE doc_category = 'syllabus'")->fetchColumn();
    $stmt = $db->prepare("SELECT * FROM organizers_db $where ORDER BY semester ASC, id DESC");
    $stmt->execute($params);
    $organizers = $stmt->fetchAll();
} catch (Exception $e) {}
?>

<div class="w-full max-w-5xl mx-auto px-3 sm:px-5 pt-4 pb-24 space-y-4 min-w-0">

    <!-- Header Card -->
    <div class="glass-panel-strong rounded-3xl p-4 sm:p-6 relative overflow-hidden">
        <div class="absolute -right-10 -top-10 w-36 h-36 bg-amber-500/20 blur-3xl rounded-full pointer-events-none"></div>
        <div class="relative z-10 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div class="min-w-0">
                <span class="px-3 py-1 rounded-full glass-pill text-[10px] font-extrabold uppercase tracking-widest text-amber-300 inline-block mb-1.5">
                    <i class="fas fa-file-invoice mr-1"></i> BEU Patna Exam Repository
                </span>
                <h1 class="text-lg sm:text-xl font-extrabold text-white leading-snug">
                    <?php
                    if ($doc_type === 'pyq') echo 'Previous Year Question Papers (PYQ)';
                    elseif ($doc_type === 'organizer') echo 'Solved BEU PYQ Organizers';
                    else echo 'BEU PYQ Papers & Solved Organizers';
                    ?>
                </h1>
                <p class="text-xs text-slate-300 mt-0.5">Strictly separated Exam Papers vs Solved Organizers &mdash; branch &amp; semester wise. Looking for Handwritten Notes? <a href="notes.php" class="font-bold text-cyan-300 underline">Open Notes &amp; Books &rarr;</a></p>
            </div>
            <div class="flex flex-wrap items-center gap-2 shrink-0">
                <span class="glass-pill px-3 py-1.5 rounded-xl text-[11px] font-extrabold text-cyan-300">
                    <?php echo count($organizers); ?> Shown
                </span>
                <button type="button" onclick="beuSyncLatest(this)" title="Fetch Latest" class="w-9 h-9 rounded-xl glass-pill text-cyan-300 hover:bg-white/15 flex items-center justify-center transition">
                    <i class="fas fa-sync-alt text-xs"></i>
                </button>
            </div>
        </div>
    </div>

    <!-- Strictly Separated Category Switcher (PYQ vs Solved Organizer) -->
    <div class="flex gap-2 overflow-x-auto no-scrollbar pb-1">
        <a href="?doc_type=all&branch=<?php echo urlencode($selected_branch); ?>&sem=<?php echo $selected_sem; ?>"
           class="shrink-0 px-4 py-2.5 rounded-2xl text-xs font-extrabold transition <?php echo $doc_type === 'all' ? 'btn-glow' : 'glass-panel text-slate-300'; ?>">
            <i class="fas fa-layer-group mr-1.5"></i> All Exam Bank (<?php echo $pyq_total + $org_total; ?>)
        </a>
        <a href="?doc_type=organizer&branch=<?php echo urlencode($selected_branch); ?>&sem=<?php echo $selected_sem; ?>"
           class="shrink-0 px-4 py-2.5 rounded-2xl text-xs font-extrabold transition <?php echo $doc_type === 'organizer' ? 'btn-glow' : 'glass-panel text-slate-300'; ?>">
            <i class="fas fa-check-double mr-1.5"></i> Solved Organizers (<?php echo $org_total; ?>)
        </a>
        <a href="?doc_type=pyq&branch=<?php echo urlencode($selected_branch); ?>&sem=<?php echo $selected_sem; ?>"
           class="shrink-0 px-4 py-2.5 rounded-2xl text-xs font-extrabold transition <?php echo $doc_type === 'pyq' ? 'btn-glow' : 'glass-panel text-slate-300'; ?>">
            <i class="fas fa-file-alt mr-1.5"></i> Question Papers (PYQ) (<?php echo $pyq_total; ?>)
        </a>
        <?php if ($syl_total > 0): ?>
        <a href="?doc_type=syllabus&branch=<?php echo urlencode($selected_branch); ?>&sem=<?php echo $selected_sem; ?>"
           class="shrink-0 px-4 py-2.5 rounded-2xl text-xs font-extrabold transition <?php echo $doc_type === 'syllabus' ? 'btn-glow' : 'glass-panel text-slate-300'; ?>">
            <i class="fas fa-sitemap mr-1.5"></i> Scraped Syllabus PDFs (<?php echo $syl_total; ?>)
        </a>
        <?php endif; ?>
        <a href="notes.php?branch=<?php echo urlencode($selected_branch === 'ALL' ? 'CSE' : $selected_branch); ?>&sem=<?php echo $selected_sem ?: 1; ?>"
           class="shrink-0 px-4 py-2.5 rounded-2xl text-xs font-extrabold glass-panel text-pink-300">
            <i class="fas fa-sticky-note mr-1.5"></i> Handwritten Notes &amp; Books &rarr;
        </a>
    </div>

    <!-- Filters: Branch, Semester & Subject Search -->
    <form action="organizers.php" method="GET" class="glass-panel rounded-2xl p-3.5 sm:p-4 grid grid-cols-1 sm:grid-cols-3 gap-2.5">
        <input type="hidden" name="doc_type" value="<?php echo htmlspecialchars($doc_type); ?>">
        <div class="min-w-0">
            <label class="block text-[10px] font-extrabold uppercase tracking-widest text-slate-400 mb-1">Branch / Stream</label>
            <select name="branch" onchange="this.form.submit()" class="w-full glass-input text-xs font-bold py-2.5 px-3 rounded-xl">
                <?php foreach ($branches as $code => $label): ?>
                    <option value="<?php echo htmlspecialchars($code); ?>" <?php echo $selected_branch === $code ? 'selected' : ''; ?>><?php echo htmlspecialchars($label); ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="min-w-0">
            <label class="block text-[10px] font-extrabold uppercase tracking-widest text-slate-400 mb-1">Semester</label>
            <select name="sem" onchange="this.form.submit()" class="w-full glass-input text-xs font-bold py-2.5 px-3 rounded-xl">
                <option value="0" <?php echo $selected_sem === 0 ? 'selected' : ''; ?>>All 8 Semesters</option>
                <?php for ($i = 1; $i <= 8; $i++): ?>
                    <option value="<?php echo $i; ?>" <?php echo $selected_sem === $i ? 'selected' : ''; ?>>Semester <?php echo $i; ?></option>
                <?php endfor; ?>
            </select>
        </div>
        <div class="min-w-0">
            <label class="block text-[10px] font-extrabold uppercase tracking-widest text-slate-400 mb-1">Search Subject / Year</label>
            <div class="flex gap-2">
                <input type="text" name="q" value="<?php echo htmlspecialchars($search_q); ?>" placeholder="DSA, Thermodynamics, 2023..." class="w-full glass-input text-xs py-2.5 px-3 rounded-xl min-w-0">
                <button type="submit" class="btn-glow px-3.5 rounded-xl text-xs font-extrabold shrink-0"><i class="fas fa-search"></i></button>
            </div>
        </div>
    </form>

    <?php if (!empty($organizers)): ?>
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
            <?php foreach ($organizers as $org):
                $raw_url = trim($org['file_url']);
                $is_http = (strpos($raw_url, 'http') === 0);
                $href = $is_http
                    ? ('view_pdf.php?drive=' . urlencode($raw_url) . '&title=' . urlencode($org['title']))
                    : ('view_pdf.php?file=' . urlencode(basename($raw_url)));
                $cat = $org['doc_category'] ?? 'organizer';
            ?>
                <div class="glass-panel rounded-2xl p-4 flex flex-col justify-between gap-3 hover:border-cyan-400/40 transition min-w-0">
                    <div class="min-w-0 space-y-1.5">
                        <div class="flex flex-wrap items-center gap-1.5">
                            <span class="px-2 py-0.5 rounded-full bg-cyan-500/20 border border-cyan-400/30 text-cyan-300 text-[9px] font-black uppercase">
                                <?php echo ($selected_branch !== 'ALL' && $selected_sem <= 2 && $org['branch'] !== $selected_branch) ? '1st Yr Common' : htmlspecialchars($org['branch']); ?> &bull; Sem <?php echo (int)$org['semester']; ?>
                            </span>
                            <span class="px-2 py-0.5 rounded-full text-[9px] font-black uppercase <?php echo $cat === 'pyq' ? 'bg-indigo-500/20 text-indigo-300' : ($cat === 'syllabus' ? 'bg-sky-500/20 text-sky-300' : 'bg-emerald-500/20 text-emerald-300'); ?>">
                                <?php echo $cat === 'pyq' ? 'PYQ Paper' : ($cat === 'syllabus' ? 'Official Syllabus' : 'Solved Organizer'); ?>
                            </span>
                            <?php if (!empty($org['paper_year'])): ?>
                                <span class="px-2 py-0.5 rounded-full bg-amber-500/20 text-amber-300 text-[9px] font-black">
                                    <?php echo htmlspecialchars($org['paper_year']); ?>
                                </span>
                            <?php endif; ?>
                        </div>
                        <h3 class="text-xs sm:text-sm font-extrabold text-white line-clamp-2 leading-snug"><?php echo htmlspecialchars($org['title']); ?></h3>
                        <p class="text-[11px] text-slate-400 truncate"><?php echo htmlspecialchars($org['subject']); ?></p>
                    </div>
                    <a href="<?php echo htmlspecialchars($href); ?>" class="btn-glow w-full py-2.5 rounded-xl text-[10px] font-extrabold uppercase flex items-center justify-center gap-1.5">
                        <i class="fas fa-book-open"></i> Open PDF
                    </a>
                </div>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <div class="glass-panel rounded-3xl p-8 sm:p-10 text-center space-y-3">
            <i class="fas fa-file-invoice text-slate-400 text-3xl"></i>
            <h3 class="text-sm font-extrabold text-white">No PYQ Papers or Organizers Match This Filter</h3>
            <p class="text-xs text-slate-400">Switch back to All Semesters / All Branches or explore Handwritten Notes &amp; Books.</p>
            <div class="flex flex-wrap justify-center gap-2 pt-1">
                <a href="organizers.php?doc_type=all&branch=ALL&sem=0" class="btn-glow px-4 py-2 rounded-xl text-xs font-extrabold uppercase">Show All Exam Bank</a>
                <a href="notes.php" class="glass-pill px-4 py-2 rounded-xl text-xs font-bold text-slate-200">Notes &amp; Books</a>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/common/bottom.php'; ?>
