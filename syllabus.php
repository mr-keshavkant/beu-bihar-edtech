<?php
require_once __DIR__ . '/common/config.php';
require_once __DIR__ . '/common/beu_data.php';

$page_title = 'BEU Official Syllabus';
require_once __DIR__ . '/common/header.php';

$branches = get_beu_branches();
$syllabus_data = get_beu_syllabus_catalog();

// Personalize default branch & semester from student's profile when GET parameters are absent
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

$selected_branch = isset($_GET['branch']) ? trim($_GET['branch']) : $user_branch;
if (!isset($branches[$selected_branch])) {
    $selected_branch = 'CSE';
}

$selected_sem = isset($_GET['sem']) ? (int)$_GET['sem'] : $user_sem;
if ($selected_sem < 1 || $selected_sem > 8) {
    $selected_sem = 1;
}

$active_syllabus = $syllabus_data[$selected_branch][$selected_sem] ?? [];
$total_credits = array_sum(array_map(fn($s) => (int)($s['credits'] ?? 0), $active_syllabus));
$active_meta = $branches[$selected_branch];
?>

<div class="max-w-4xl mx-auto px-4 pt-5 pb-24 space-y-5">

    <!-- Hero Glass Header -->
    <div class="glass-panel-strong rounded-3xl p-5 sm:p-6 relative overflow-hidden">
        <div class="absolute -right-12 -top-12 w-40 h-40 rounded-full bg-gradient-to-br <?php echo htmlspecialchars($active_meta['color']); ?> opacity-20 blur-2xl pointer-events-none"></div>
        <div class="relative z-10 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div class="space-y-1.5">
                <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full glass-pill text-[10px] font-extrabold uppercase tracking-widest text-cyan-300">
                    <i class="fas fa-university"></i> BEU Patna • Regulation 2025-26
                </div>
                <h1 class="text-xl sm:text-2xl font-extrabold tracking-tight text-white flex items-center gap-2.5">
                    <span><?php echo htmlspecialchars($active_meta['name']); ?></span>
                </h1>
                <p class="text-xs text-slate-300 font-medium">
                    Semester <?php echo $selected_sem; ?> • <?php echo count($active_syllabus); ?> Subjects • <?php echo $total_credits; ?> Total Credits
                </p>
            </div>
            <div class="flex items-center gap-2.5 shrink-0">
                <a href="download_syllabus.php?branch=<?php echo urlencode($selected_branch); ?>&sem=<?php echo $selected_sem; ?>" target="_blank" class="btn-glow px-4 py-2.5 rounded-2xl text-xs font-extrabold uppercase tracking-wider flex items-center gap-2 shadow-lg">
                    <i class="fas fa-file-pdf"></i>
                    <span>Save PDF</span>
                </a>
                <a href="organizers.php?branch=<?php echo urlencode($selected_branch); ?>&sem=<?php echo $selected_sem; ?>" class="glass-pill hover:bg-white/15 px-3.5 py-2.5 rounded-2xl text-xs font-bold text-slate-200 flex items-center gap-1.5 transition">
                    <i class="fas fa-file-alt text-amber-400"></i>
                    <span>PYQs</span>
                </a>
            </div>
        </div>
    </div>

    <!-- Branch Selector Pills (All 6 BEU Branches) -->
    <div class="space-y-2">
        <div class="flex items-center justify-between px-1">
            <span class="text-[11px] font-extrabold uppercase tracking-widest text-slate-400">Select B.Tech Branch</span>
            <span class="text-[10px] text-cyan-400 font-bold">6 BEU Branches</span>
        </div>
        <div class="flex gap-2 overflow-x-auto no-scrollbar pb-1">
            <?php foreach ($branches as $bKey => $bMeta): 
                $isActive = ($bKey === $selected_branch);
            ?>
                <a href="?branch=<?php echo urlencode($bKey); ?>&sem=<?php echo $selected_sem; ?>"
                   class="shrink-0 px-3.5 py-2.5 rounded-2xl text-xs font-bold flex items-center gap-2 transition-all <?php echo $isActive ? 'bg-gradient-to-r ' . $bMeta['color'] . ' text-white shadow-lg shadow-cyan-500/20 border border-white/25' : 'glass-panel text-slate-300 hover:bg-white/10'; ?>">
                    <i class="fas <?php echo htmlspecialchars($bMeta['icon']); ?>"></i>
                    <span><?php echo htmlspecialchars($bMeta['short']); ?></span>
                </a>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- Semester Selector Bar (Sem 1 to Sem 8) -->
    <div class="space-y-2">
        <span class="text-[11px] font-extrabold uppercase tracking-widest text-slate-400 px-1 block">Select Semester</span>
        <div class="grid grid-cols-4 sm:grid-cols-8 gap-2">
            <?php for ($s = 1; $s <= 8; $s++): 
                $semActive = ($s === $selected_sem);
            ?>
                <a href="?branch=<?php echo urlencode($selected_branch); ?>&sem=<?php echo $s; ?>"
                   class="py-2.5 rounded-2xl text-center text-xs font-extrabold transition-all <?php echo $semActive ? 'btn-glow shadow-md' : 'glass-panel text-slate-300 hover:bg-white/10'; ?>">
                    Sem <?php echo $s; ?>
                </a>
            <?php endfor; ?>
        </div>
    </div>

    <!-- Search Input -->
    <div class="relative">
        <i class="fas fa-search absolute left-4 top-1/2 -translate-y-1/2 text-slate-400 text-xs"></i>
        <input type="text" id="syllabus_search" placeholder="Search subject code, name, or syllabus unit topic..."
               class="w-full glass-input rounded-2xl pl-10 pr-4 py-3 text-xs font-medium text-white placeholder-slate-400 focus:outline-none">
    </div>

    <!-- Subjects Accordion List -->
    <div id="syllabus_list" class="space-y-3">
        <?php if (!empty($active_syllabus)): ?>
            <?php foreach ($active_syllabus as $idx => $subj): 
                $sCode = $subj['code'] ?? '';
                $sName = $subj['name'] ?? '';
                $sCredits = $subj['credits'] ?? 0;
                $sType = $subj['type'] ?? 'Theory';
                $units = $subj['units'] ?? [];
                $searchHaystack = strtolower($sCode . ' ' . $sName . ' ' . $sType);
            ?>
                <div class="subject-card glass-panel rounded-2xl overflow-hidden transition-all" data-search-text="<?php echo htmlspecialchars($searchHaystack); ?>">
                    <button type="button" onclick="toggleSyllabusUnits(<?php echo $idx; ?>)"
                            class="w-full p-4 flex items-start justify-between gap-3 text-left hover:bg-white/5 transition-colors">
                        <div class="space-y-1.5 flex-1 min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="px-2.5 py-0.5 rounded-lg bg-cyan-500/20 border border-cyan-400/30 text-cyan-300 text-[10px] font-black tracking-wider uppercase"><?php echo htmlspecialchars($sCode); ?></span>
                                <span class="px-2 py-0.5 rounded-lg bg-indigo-500/20 border border-indigo-400/25 text-indigo-300 text-[10px] font-bold uppercase tracking-wider"><?php echo htmlspecialchars($sType); ?></span>
                                <span class="text-[10px] text-amber-300 font-bold"><i class="fas fa-star text-[9px] mr-0.5"></i> <?php echo (int)$sCredits; ?> Credits</span>
                            </div>
                            <h3 class="font-bold text-sm text-white leading-snug"><?php echo htmlspecialchars($sName); ?></h3>
                            <p class="text-[11px] text-slate-400 font-medium"><?php echo count($units); ?> Modules / Units • Tap to view detailed BEU syllabus</p>
                        </div>
                        <div class="w-8 h-8 glass-pill rounded-xl flex items-center justify-center text-xs text-slate-300 transition-transform duration-200 shrink-0 mt-1 <?php echo $idx === 0 ? 'rotate-180' : ''; ?>" id="collapse_icon_<?php echo $idx; ?>">
                            <i class="fas fa-chevron-down"></i>
                        </div>
                    </button>

                    <div id="units_body_<?php echo $idx; ?>" class="<?php echo $idx === 0 ? '' : 'hidden'; ?> border-t border-white/10 bg-black/20 p-4 space-y-3">
                        <div class="flex items-center justify-between border-b border-white/10 pb-2">
                            <h4 class="text-[10px] font-black uppercase tracking-widest text-cyan-300">Module-Wise Curriculum</h4>
                            <button type="button" onclick="copySubjectSyllabus(this)" data-copy="<?php echo htmlspecialchars($sCode . ' - ' . $sName . "\n" . implode("\n", array_map(fn($k, $v) => $k . ': ' . $v, array_keys($units), $units))); ?>"
                                    class="text-[10px] font-bold text-slate-300 hover:text-white flex items-center gap-1">
                                <i class="fas fa-copy"></i> Copy
                            </button>
                        </div>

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
                               class="flex-1 btn-glow text-center font-extrabold text-[10px] uppercase tracking-widest py-2.5 px-3 rounded-xl flex items-center justify-center gap-1.5">
                                <i class="fas fa-file-pdf"></i> <span>Subject PDF</span>
                            </a>
                            <a href="notes.php?branch=<?php echo urlencode($selected_branch); ?>&sem=<?php echo $selected_sem; ?>"
                               class="flex-1 glass-pill hover:bg-white/15 text-slate-100 text-center font-extrabold text-[10px] uppercase tracking-widest py-2.5 px-3 rounded-xl flex items-center justify-center gap-1.5 transition">
                                <i class="fas fa-book-open text-emerald-400"></i> <span>Study Notes</span>
                            </a>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="glass-panel rounded-3xl p-10 text-center space-y-2">
                <i class="fas fa-book-open text-slate-400 text-3xl"></i>
                <p class="text-sm font-bold text-white">No syllabus subjects listed yet</p>
                <p class="text-xs text-slate-400">Try choosing another semester or branch above.</p>
            </div>
        <?php endif; ?>
    </div>
</div>

<script>
document.getElementById('syllabus_search')?.addEventListener('input', function(e) {
    const query = e.target.value.toLowerCase().trim();
    document.querySelectorAll('.subject-card').forEach(card => {
        const searchText = card.getAttribute('data-search-text') || '';
        const contentText = card.textContent.toLowerCase();
        card.classList.toggle('hidden', query !== '' && !searchText.includes(query) && !contentText.includes(query));
    });
});

function toggleSyllabusUnits(index) {
    const body = document.getElementById('units_body_' + index);
    const icon = document.getElementById('collapse_icon_' + index);
    if (!body) return;
    body.classList.toggle('hidden');
    if (icon) icon.classList.toggle('rotate-180');
}

function copySubjectSyllabus(btn) {
    const text = btn.getAttribute('data-copy') || '';
    if (!text) return;
    navigator.clipboard?.writeText(text).then(() => {
        if (window.showToast) window.showToast('Syllabus copied to clipboard!', 'success');
    }).catch(() => {});
}
</script>

<?php require_once __DIR__ . '/common/bottom.php'; ?>
