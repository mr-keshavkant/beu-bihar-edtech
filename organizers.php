<?php
// /organizers.php - BEU Solved PYQ Organizers across all 6 branches & 8 semesters
require_once __DIR__ . '/common/config.php';
require_once __DIR__ . '/common/beu_data.php';

$page_title = 'PYQ Organizers';
require_once __DIR__ . '/common/header.php';

$beu_branches = get_beu_branches();
$branches = ['ALL' => 'All BEU Branches'];
foreach ($beu_branches as $k => $meta) {
    $branches[$k] = $meta['name'];
}

$selected_branch = strtoupper(trim($_GET['branch'] ?? 'ALL'));
$selected_sem = intval($_GET['sem'] ?? 0);
if (!array_key_exists($selected_branch, $branches)) $selected_branch = 'ALL';
if ($selected_sem < 0 || $selected_sem > 8) $selected_sem = 0;

$where = "WHERE 1=1";
$params = [];
if ($selected_branch !== 'ALL') {
    $where .= " AND branch = ?";
    $params[] = $selected_branch;
}
if ($selected_sem > 0) {
    $where .= " AND semester = ?";
    $params[] = $selected_sem;
}

$organizers = [];
try {
    $stmt = $db->prepare("SELECT * FROM organizers_db $where ORDER BY semester ASC, id DESC");
    $stmt->execute($params);
    $organizers = $stmt->fetchAll();
} catch (Exception $e) {}
?>

<div class="max-w-4xl mx-auto px-4 pt-5 pb-24 space-y-5">

    <div class="glass-panel-strong rounded-3xl p-5 sm:p-6 relative overflow-hidden">
        <div class="absolute -right-10 -top-10 w-36 h-36 bg-amber-500/20 blur-3xl rounded-full pointer-events-none"></div>
        <div class="relative z-10 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <span class="px-3 py-1 rounded-full glass-pill text-[10px] font-extrabold uppercase tracking-widest text-amber-300 inline-block mb-1.5">
                    <i class="fas fa-file-invoice mr-1"></i> BEU Patna PYQ Bank
                </span>
                <h1 class="text-xl font-extrabold text-white">Solved PYQ Organizers (2019–2025)</h1>
                <p class="text-xs text-slate-300 mt-0.5">Branch &amp; semester-wise previous year question banks across all 6 BEU streams.</p>
            </div>
            <span class="glass-pill px-3.5 py-2 rounded-2xl text-xs font-extrabold text-cyan-300 shrink-0 w-fit">
                <?php echo count($organizers); ?> Organizers Ready
            </span>
        </div>
    </div>

    <!-- Filters -->
    <form action="organizers.php" method="GET" class="glass-panel rounded-2xl p-4 grid grid-cols-1 sm:grid-cols-2 gap-3">
        <div>
            <label class="block text-[10px] font-extrabold uppercase tracking-widest text-slate-400 mb-1.5">Branch / Stream</label>
            <select name="branch" onchange="this.form.submit()" class="w-full glass-input text-xs font-bold py-2.5 px-3.5 rounded-xl">
                <?php foreach ($branches as $code => $label): ?>
                    <option value="<?php echo htmlspecialchars($code); ?>" <?php echo $selected_branch === $code ? 'selected' : ''; ?>><?php echo htmlspecialchars($label); ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div>
            <label class="block text-[10px] font-extrabold uppercase tracking-widest text-slate-400 mb-1.5">Semester</label>
            <select name="sem" onchange="this.form.submit()" class="w-full glass-input text-xs font-bold py-2.5 px-3.5 rounded-xl">
                <option value="0" <?php echo $selected_sem === 0 ? 'selected' : ''; ?>>All 8 Semesters</option>
                <?php for ($i = 1; $i <= 8; $i++): ?>
                    <option value="<?php echo $i; ?>" <?php echo $selected_sem === $i ? 'selected' : ''; ?>>Semester <?php echo $i; ?></option>
                <?php endfor; ?>
            </select>
        </div>
    </form>

    <?php if (!empty($organizers)): ?>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <?php foreach ($organizers as $org):
                $raw_url = trim($org['file_url']);
                $is_http = (strpos($raw_url, 'http') === 0);
                $href = $is_http
                    ? ('view_pdf.php?drive=' . urlencode($raw_url) . '&title=' . urlencode($org['title']))
                    : ('view_pdf.php?file=' . urlencode(basename($raw_url)));
            ?>
                <div class="glass-panel rounded-2xl p-4 flex items-center justify-between gap-3 hover:border-cyan-400/40 transition">
                    <div class="min-w-0 space-y-1">
                        <div class="flex flex-wrap items-center gap-1.5">
                            <span class="px-2 py-0.5 rounded-full bg-cyan-500/20 border border-cyan-400/30 text-cyan-300 text-[9px] font-black uppercase">
                                <?php echo htmlspecialchars($org['branch']); ?> • Sem <?php echo (int)$org['semester']; ?>
                            </span>
                            <?php if (!empty($org['paper_year'])): ?>
                                <span class="px-2 py-0.5 rounded-full bg-amber-500/20 border border-amber-400/30 text-amber-300 text-[9px] font-black">
                                    <?php echo htmlspecialchars($org['paper_year']); ?>
                                </span>
                            <?php endif; ?>
                        </div>
                        <h3 class="text-xs font-extrabold text-white truncate"><?php echo htmlspecialchars($org['title']); ?></h3>
                        <p class="text-[11px] text-slate-300 truncate"><?php echo htmlspecialchars($org['subject']); ?></p>
                    </div>
                    <a href="<?php echo htmlspecialchars($href); ?>" class="btn-glow px-3.5 py-2 rounded-xl text-[10px] font-extrabold uppercase shrink-0 flex items-center gap-1.5">
                        <i class="fas fa-book-open"></i> Open
                    </a>
                </div>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <div class="glass-panel rounded-3xl p-10 text-center space-y-3">
            <i class="fas fa-file-invoice text-slate-400 text-3xl"></i>
            <h3 class="text-sm font-extrabold text-white">No PYQ Organizers Found For This Filter</h3>
            <p class="text-xs text-slate-400">Switch back to All BEU Branches or explore study notes &amp; syllabus.</p>
            <div class="flex justify-center gap-2 pt-1">
                <a href="organizers.php" class="btn-glow px-4 py-2 rounded-xl text-xs font-extrabold uppercase">Show All PYQs</a>
                <a href="notes.php" class="glass-pill px-4 py-2 rounded-xl text-xs font-bold text-slate-200">Notes PDFs</a>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/common/bottom.php'; ?>
