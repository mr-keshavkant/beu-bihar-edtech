<?php
require_once __DIR__ . '/common/config.php';
require_once __DIR__ . '/common/beu_data.php';

$page_title = 'BEU Official Syllabus';
require_once __DIR__ . '/common/header.php';

$branches = get_beu_branches();
$syllabus_data = get_beu_syllabus_catalog();
$all_branches_34 = get_beu_all_branches_directory();
$drive_syllabus_links = get_beu_drive_syllabus_links();

// Personalize defaults from student profile
$user_branch = 'CSE';
$user_sem = 1;
if (!empty($user_id)) {
    $ustmt = $db->prepare("SELECT branch, semester FROM users WHERE id = ?");
    $ustmt->execute([$user_id]);
    $uinfo = $ustmt->fetch();
    if ($uinfo) {
        if (!empty($uinfo['branch']) && isset($branches[$uinfo['branch']])) {
            $user_branch = $uinfo['branch'];
        }
        $s_int = (int)($uinfo['semester'] ?? 1);
        if ($s_int >= 1 && $s_int <= 8) {
            $user_sem = $s_int;
        }
    }
}

$view_mode = (($_GET['mode'] ?? '') === 'official_pdfs') ? 'official_pdfs' : 'units';

$selected_branch = isset($_GET['branch']) ? trim($_GET['branch']) : $user_branch;
if (!isset($branches[$selected_branch])) $selected_branch = 'CSE';

$selected_sem = isset($_GET['sem']) ? (int)$_GET['sem'] : $user_sem;
if ($selected_sem < 1 || $selected_sem > 8) $selected_sem = 1;

$eras = function_exists('get_beu_regulation_eras') ? get_beu_regulation_eras() : [
    'ALL' => 'All Regulations (2018–2030)',
    'Old AKU (2018–2023)' => 'Old AKU (2018–2023)',
    'Revised Mid/Latest BEU (2024–2028)' => 'Mid / Revised BEU (2022–2028)',
    'Latest BEU NEP (2025–2030)' => 'Latest BEU NEP (2025–2030)'
];
$selected_era = trim((string)($_GET['era'] ?? 'ALL'));
if (!isset($eras[$selected_era])) $selected_era = 'ALL';

$raw_syllabus = $syllabus_data[$selected_branch][$selected_sem] ?? [];
$active_syllabus = [];
foreach ($raw_syllabus as $subj) {
    $s_era = $subj['era'] ?? 'Revised Mid/Latest BEU (2024–2028)';
    if ($selected_era !== 'ALL' && stripos($s_era, substr($selected_era, 0, 8)) === false && $s_era !== $selected_era) {
        continue;
    }
    $active_syllabus[] = $subj;
}
if (empty($active_syllabus) && $selected_era !== 'ALL') {
    $active_syllabus = $raw_syllabus;
    $era_fallback_note = true;
} else {
    $era_fallback_note = false;
}
$total_credits = array_sum(array_map(fn($s) => (int)($s['credits'] ?? 0), $active_syllabus));
$active_meta = $branches[$selected_branch];

$scraped_syllabus_pdfs = [];
try {
    $st_sp = $db->prepare("SELECT title, paper_year, file_url FROM organizers_db WHERE doc_category = 'syllabus' AND (branch = ? OR (semester <= 2 AND branch = 'CSE')) AND semester = ? ORDER BY id DESC LIMIT 12");
    $st_sp->execute([$selected_branch, $selected_sem]);
    $scraped_syllabus_pdfs = $st_sp->fetchAll();
} catch (Exception $e) {}

$sem_ords = [1 => '1st', 2 => '2nd', 3 => '3rd', 4 => '4th', 5 => '5th', 6 => '6th', 7 => '7th', 8 => '8th'];
$pdf_sem_key = $_GET['pdf_sem'] ?? ($sem_ords[$selected_sem] ?? '1st');
if (!isset($drive_syllabus_links[$pdf_sem_key])) $pdf_sem_key = '1st';
$avail_sessions = array_keys($drive_syllabus_links[$pdf_sem_key] ?? []);
$pdf_session = $_GET['session'] ?? ($avail_sessions[count($avail_sessions) - 1] ?? '2024-2028');
if (!isset($drive_syllabus_links[$pdf_sem_key][$pdf_session])) {
    $pdf_session = $avail_sessions[0] ?? '2024-2028';
}
$session_pdfs = $drive_syllabus_links[$pdf_sem_key][$pdf_session] ?? [];
$pdf_branch_filter = strtoupper(trim($_GET['pdf_branch'] ?? 'ALL'));
?>

<div class="w-full max-w-5xl mx-auto px-3 sm:px-5 pt-4 pb-24 space-y-5 min-w-0">

    <!-- Top Mode Switcher + Header -->
    <div class="glass-panel-strong rounded-3xl p-4 sm:p-6 relative overflow-hidden">
        <div class="absolute -right-12 -top-12 w-40 h-40 rounded-full bg-gradient-to-br <?php echo htmlspecialchars($active_meta['color']); ?> opacity-20 blur-2xl pointer-events-none"></div>
        <div class="relative z-10 flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div class="space-y-1.5 min-w-0">
                <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full glass-pill text-[10px] font-extrabold uppercase tracking-widest text-cyan-300">
                    <i class="fas fa-university"></i> BEU Patna • Regulation 2018–2030
                </div>
                <h1 class="text-lg sm:text-2xl font-extrabold tracking-tight text-white">
                    <?php echo $view_mode === 'official_pdfs' ? 'Official BEU Syllabus PDFs (34 Branches)' : htmlspecialchars($active_meta['name']); ?>
                </h1>
                <p class="text-xs text-slate-300 font-medium">
                    <?php if ($view_mode === 'official_pdfs'): ?>
                        Official Google Drive PDF syllabi across all 34 B.Tech specializations &amp; academic sessions.
                    <?php else: ?>
                        Semester <?php echo $selected_sem; ?> • <?php echo count($active_syllabus); ?> Subjects • <?php echo $total_credits; ?> Total Credits
                    <?php endif; ?>
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2 shrink-0">
                <a href="?mode=units&branch=<?php echo urlencode($selected_branch); ?>&sem=<?php echo $selected_sem; ?>"
                   class="px-3.5 py-2 rounded-xl text-xs font-extrabold transition <?php echo $view_mode === 'units' ? 'btn-glow' : 'glass-pill text-slate-200 hover:bg-white/15'; ?>">
                    <i class="fas fa-list-ul mr-1"></i> Unit Details
                </a>
                <a href="?mode=official_pdfs&pdf_sem=<?php echo urlencode($sem_ords[$selected_sem] ?? '1st'); ?>"
                   class="px-3.5 py-2 rounded-xl text-xs font-extrabold transition <?php echo $view_mode === 'official_pdfs' ? 'btn-glow' : 'glass-pill text-slate-200 hover:bg-white/15'; ?>">
                    <i class="fas fa-file-pdf mr-1"></i> All 34 Branches PDFs
                </a>
                <button type="button" onclick="beuSyncLatest(this)" title="Fetch Latest" class="w-9 h-9 rounded-xl glass-pill text-cyan-300 hover:bg-white/15 flex items-center justify-center transition">
                    <i class="fas fa-sync-alt text-xs"></i>
                </button>
            </div>
        </div>
    </div>

    <?php if ($view_mode === 'official_pdfs'): ?>
        <!-- OFFICIAL 34-BRANCH DRIVE SYLLABUS PDF EXPLORER -->
        <form method="GET" class="glass-panel rounded-2xl p-4 grid grid-cols-1 sm:grid-cols-3 gap-3">
            <input type="hidden" name="mode" value="official_pdfs">
            <div>
                <label class="block text-[10px] font-extrabold uppercase tracking-widest text-slate-400 mb-1">Semester</label>
                <select name="pdf_sem" onchange="this.form.submit()" class="w-full glass-input rounded-xl px-3 py-2.5 text-xs font-bold">
                    <?php foreach ($sem_ords as $num => $ord): ?>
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
                            <span class="px-2.5 py-0.5 rounded-lg bg-cyan-500/20 border border-cyan-400/30 text-cyan-300 text-[10px] font-black uppercase"><?php echo htmlspecialchars($bCode); ?></span>
                            <span class="text-[10px] font-bold text-slate-400"><?php echo htmlspecialchars($pdf_sem_key); ?> Sem • <?php echo htmlspecialchars($pdf_session); ?></span>
                        </div>
                        <h3 class="text-xs sm:text-sm font-extrabold text-white leading-snug pt-1"><?php echo htmlspecialchars($bFullName); ?></h3>
                    </div>
                    <?php if ($hasPdf): ?>
                        <a href="view_pdf.php?drive=<?php echo urlencode($pdfUrl); ?>&title=<?php echo urlencode($bCode . ' ' . $pdf_sem_key . ' Sem (' . $pdf_session . ') Official BEU Syllabus'); ?>"
                           class="w-full btn-glow py-2.5 rounded-xl text-[10px] font-extrabold uppercase tracking-wider text-center flex items-center justify-center gap-1.5">
                            <i class="fas fa-file-pdf"></i> Open Official Syllabus PDF
                        </a>
                    <?php else: ?>
                        <a href="?mode=units&branch=<?php echo urlencode(isset($branches[$bCode]) ? $bCode : 'CSE'); ?>&sem=<?php echo (int)array_search($pdf_sem_key, $sem_ords, true); ?>"
                           class="w-full glass-pill py-2.5 rounded-xl text-[10px] font-bold text-slate-300 text-center">
                            View Unit-Wise Syllabus Instead
                        </a>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>

    <?php else: ?>
        <!-- UNIT-WISE MODULE SYLLABUS -->
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div class="flex gap-2 overflow-x-auto no-scrollbar pb-1 max-w-full">
                <?php foreach ($branches as $bKey => $bMeta): $isActive = ($bKey === $selected_branch); ?>
                    <a href="?mode=units&branch=<?php echo urlencode($bKey); ?>&sem=<?php echo $selected_sem; ?>"
                       class="shrink-0 px-3.5 py-2 rounded-2xl text-xs font-bold flex items-center gap-2 transition <?php echo $isActive ? 'bg-gradient-to-r ' . $bMeta['color'] . ' text-white shadow-lg border border-white/25' : 'glass-panel text-slate-300 hover:bg-white/10'; ?>">
                        <i class="fas <?php echo htmlspecialchars($bMeta['icon']); ?>"></i>
                        <span><?php echo htmlspecialchars($bMeta['short']); ?></span>
                    </a>
                <?php endforeach; ?>
            </div>
            <a href="download_syllabus.php?branch=<?php echo urlencode($selected_branch); ?>&sem=<?php echo $selected_sem; ?>" target="_blank"
               class="btn-glow px-4 py-2 rounded-xl text-[11px] font-extrabold uppercase flex items-center gap-1.5 shrink-0">
                <i class="fas fa-download"></i> Save Sem <?php echo $selected_sem; ?> PDF
            </a>
        </div>

        <div class="grid grid-cols-4 sm:grid-cols-8 gap-2">
            <?php for ($s = 1; $s <= 8; $s++): ?>
                <a href="?mode=units&branch=<?php echo urlencode($selected_branch); ?>&sem=<?php echo $s; ?>&era=<?php echo urlencode($selected_era); ?>"
                   class="py-2 rounded-xl text-center text-xs font-extrabold transition <?php echo $s === $selected_sem ? 'btn-glow' : 'glass-panel text-slate-300 hover:bg-white/10'; ?>">
                    Sem <?php echo $s; ?>
                </a>
            <?php endfor; ?>
        </div>

        <!-- 3-Era Regulation Switcher (Old AKU / Mid BEU / Latest NEP) -->
        <div class="flex flex-wrap items-center gap-1.5">
            <span class="text-[10px] font-black uppercase tracking-wider text-slate-400 mr-1"><i class="fas fa-layer-group text-cyan-400 mr-1"></i> Curriculum Era:</span>
            <?php foreach ($eras as $eraKey => $eraLabel): $eraAct = ($selected_era === $eraKey); ?>
                <a href="?mode=units&branch=<?php echo urlencode($selected_branch); ?>&sem=<?php echo $selected_sem; ?>&era=<?php echo urlencode($eraKey); ?>"
                   class="px-3 py-1.5 rounded-xl text-[11px] font-extrabold transition <?php echo $eraAct ? 'bg-indigo-600 text-white shadow' : 'glass-panel text-slate-300 hover:bg-white/10'; ?>">
                    <?php echo htmlspecialchars($eraLabel); ?>
                </a>
            <?php endforeach; ?>
        </div>
        <?php if (!empty($era_fallback_note)): ?>
            <p class="text-[11px] text-amber-300 font-bold"><i class="fas fa-info-circle mr-1"></i> Showing all regulation subjects because no separate syllabus diff was tagged strictly to this batch in Semester <?php echo $selected_sem; ?>.</p>
        <?php endif; ?>

        <div class="relative">
            <i class="fas fa-search absolute left-4 top-1/2 -translate-y-1/2 text-slate-400 text-xs"></i>
            <input type="text" id="syllabus_search" placeholder="Search subject code, name, or module topic..."
                   class="w-full glass-input rounded-2xl pl-10 pr-4 py-3 text-xs font-medium">
        </div>

        <div id="syllabus_list" class="space-y-3">
            <?php if (!empty($active_syllabus)): ?>
                <?php foreach ($active_syllabus as $idx => $subj):
                    $sCode = $subj['code'] ?? '';
                    $sName = $subj['name'] ?? '';
                    $sCredits = $subj['credits'] ?? 0;
                    $sType = $subj['type'] ?? 'Theory';
                    $sEra = $subj['era'] ?? '';
                    $sAlias = $subj['pyq_alias'] ?? '';
                    $units = $subj['units'] ?? [];
                ?>
                    <div class="subject-card glass-panel rounded-2xl overflow-hidden" data-search-text="<?php echo htmlspecialchars(strtolower($sCode . ' ' . $sAlias . ' ' . $sName . ' ' . $sType . ' ' . $sEra)); ?>">
                        <button type="button" onclick="toggleSyllabusUnits(<?php echo $idx; ?>)"
                                class="w-full p-4 flex items-start justify-between gap-3 text-left hover:bg-white/5 transition">
                            <div class="space-y-1.5 flex-1 min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="px-2.5 py-0.5 rounded-lg bg-cyan-500/20 border border-cyan-400/30 text-cyan-300 text-[10px] font-black uppercase"><?php echo htmlspecialchars($sCode); ?></span>
                                    <?php if ($sAlias !== ''): ?>
                                        <span class="px-2 py-0.5 rounded-lg bg-slate-500/25 text-slate-200 text-[10px] font-bold">Old AKU: <?php echo htmlspecialchars($sAlias); ?></span>
                                    <?php endif; ?>
                                    <span class="px-2 py-0.5 rounded-lg bg-indigo-500/20 text-indigo-300 text-[10px] font-bold uppercase"><?php echo htmlspecialchars($sType); ?></span>
                                    <?php if ($sEra !== ''): ?>
                                        <span class="px-2 py-0.5 rounded-lg bg-emerald-500/15 text-emerald-300 text-[10px] font-bold"><?php echo htmlspecialchars($sEra); ?></span>
                                    <?php endif; ?>
                                    <span class="text-[10px] text-amber-300 font-bold"><i class="fas fa-star text-[9px] mr-0.5"></i> <?php echo (int)$sCredits; ?> Credits</span>
                                </div>
                                <h3 class="font-bold text-sm text-white leading-snug"><?php echo htmlspecialchars($sName); ?></h3>
                                <p class="text-[11px] text-slate-400"><?php echo count($units); ?> Modules • Tap to view topics</p>
                            </div>
                            <div class="w-8 h-8 glass-pill rounded-xl flex items-center justify-center text-xs text-slate-300 shrink-0 mt-1 <?php echo $idx === 0 ? 'rotate-180' : ''; ?>" id="collapse_icon_<?php echo $idx; ?>">
                                <i class="fas fa-chevron-down"></i>
                            </div>
                        </button>

                        <div id="units_body_<?php echo $idx; ?>" class="<?php echo $idx === 0 ? '' : 'hidden'; ?> border-t border-white/10 bg-black/20 p-4 space-y-3">
                            <div class="space-y-2.5">
                                <?php foreach ($units as $uTitle => $uDesc): ?>
                                    <div class="p-3 rounded-xl bg-white/5 border border-white/10 space-y-1">
                                        <h5 class="text-xs font-bold text-white"><?php echo htmlspecialchars($uTitle); ?></h5>
                                        <p class="text-[11px] text-slate-300 leading-relaxed"><?php echo htmlspecialchars($uDesc); ?></p>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                            <div class="pt-2 flex flex-wrap gap-2">
                                <a href="download_syllabus.php?branch=<?php echo urlencode($selected_branch); ?>&sem=<?php echo $selected_sem; ?>&subject_code=<?php echo urlencode($sCode); ?>" target="_blank"
                                   class="flex-1 btn-glow text-center font-extrabold text-[10px] uppercase py-2.5 px-3 rounded-xl">
                                    <i class="fas fa-file-pdf mr-1"></i> Subject PDF
                                </a>
                                <a href="notes.php?branch=<?php echo urlencode($selected_branch); ?>&sem=<?php echo $selected_sem; ?>"
                                   class="flex-1 glass-pill hover:bg-white/15 text-slate-100 text-center font-extrabold text-[10px] uppercase py-2.5 px-3 rounded-xl">
                                    <i class="fas fa-book-open text-emerald-400 mr-1"></i> Study Notes
                                </a>
                                <a href="organizers.php?branch=<?php echo urlencode($selected_branch); ?>&sem=<?php echo $selected_sem; ?>&q=<?php echo urlencode(preg_replace('/\([^)]*\)/', '', $sName)); ?>"
                                   class="flex-1 glass-pill hover:bg-white/15 text-slate-100 text-center font-extrabold text-[10px] uppercase py-2.5 px-3 rounded-xl">
                                    <i class="fas fa-file-invoice text-amber-400 mr-1"></i> PYQs &amp; Organizers
                                </a>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <?php if (!empty($scraped_syllabus_pdfs)): ?>
            <div class="glass-panel-strong rounded-3xl p-4 sm:p-5 space-y-3">
                <div class="flex items-center justify-between gap-2">
                    <h3 class="text-xs sm:text-sm font-black text-white uppercase tracking-wider flex items-center gap-2">
                        <i class="fas fa-file-pdf text-rose-400"></i> Official / Scraped Syllabus PDFs (<?php echo htmlspecialchars($selected_branch); ?> Sem <?php echo $selected_sem; ?>)
                    </h3>
                    <span class="text-[10px] font-bold text-cyan-300"><?php echo count($scraped_syllabus_pdfs); ?> PDFs</span>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                    <?php foreach ($scraped_syllabus_pdfs as $spdf): ?>
                        <a href="view_pdf.php?drive=<?php echo urlencode($spdf['file_url']); ?>&title=<?php echo urlencode($spdf['title']); ?>"
                           class="glass-panel rounded-xl p-3 flex items-center justify-between gap-2 hover:border-cyan-400/40 transition">
                            <span class="text-xs font-bold text-slate-100 truncate"><?php echo htmlspecialchars($spdf['title']); ?></span>
                            <span class="px-2 py-1 rounded-lg bg-cyan-500/20 text-cyan-300 text-[10px] font-black shrink-0">OPEN</span>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>
    <?php endif; ?>
</div>

<script>
document.getElementById('syllabus_search')?.addEventListener('input', function(e) {
    const q = e.target.value.toLowerCase().trim();
    document.querySelectorAll('.subject-card').forEach(c => {
        const hay = (c.getAttribute('data-search-text') || '') + ' ' + c.textContent.toLowerCase();
        c.classList.toggle('hidden', q !== '' && !hay.includes(q));
    });
});
function toggleSyllabusUnits(i) {
    document.getElementById('units_body_' + i)?.classList.toggle('hidden');
    document.getElementById('collapse_icon_' + i)?.classList.toggle('rotate-180');
}
</script>

<?php require_once __DIR__ . '/common/bottom.php'; ?>
