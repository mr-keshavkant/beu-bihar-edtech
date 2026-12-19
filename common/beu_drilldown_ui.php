<?php
// /common/beu_drilldown_ui.php — Unified 4-Step BEU Drill-Down Components (Branch -> Sem -> Subject -> Unit/PDF Detail)

function beu_pastel_palette(int $index): array {
    $palettes = [
        ['card' => 'bg-blue-50/95 border-blue-200 dark:bg-blue-500/15 dark:border-blue-400/30', 'icon' => 'text-blue-600 dark:text-blue-300', 'pill' => 'text-blue-700 dark:text-blue-200'],
        ['card' => 'bg-emerald-50/95 border-emerald-200 dark:bg-emerald-500/15 dark:border-emerald-400/30', 'icon' => 'text-emerald-600 dark:text-emerald-300', 'pill' => 'text-emerald-700 dark:text-emerald-200'],
        ['card' => 'bg-amber-50/95 border-amber-200 dark:bg-amber-500/15 dark:border-amber-400/30', 'icon' => 'text-amber-600 dark:text-amber-300', 'pill' => 'text-amber-700 dark:text-amber-200'],
        ['card' => 'bg-violet-50/95 border-violet-200 dark:bg-violet-500/15 dark:border-violet-400/30', 'icon' => 'text-violet-600 dark:text-violet-300', 'pill' => 'text-violet-700 dark:text-violet-200'],
        ['card' => 'bg-rose-50/95 border-rose-200 dark:bg-rose-500/15 dark:border-rose-400/30', 'icon' => 'text-rose-600 dark:text-rose-300', 'pill' => 'text-rose-700 dark:text-rose-200'],
        ['card' => 'bg-cyan-50/95 border-cyan-200 dark:bg-cyan-500/15 dark:border-cyan-400/30', 'icon' => 'text-cyan-600 dark:text-cyan-300', 'pill' => 'text-cyan-700 dark:text-cyan-200'],
        ['card' => 'bg-yellow-50/95 border-yellow-200 dark:bg-yellow-500/15 dark:border-yellow-400/30', 'icon' => 'text-yellow-600 dark:text-yellow-300', 'pill' => 'text-yellow-700 dark:text-yellow-200'],
        ['card' => 'bg-indigo-50/95 border-indigo-200 dark:bg-indigo-500/15 dark:border-indigo-400/30', 'icon' => 'text-indigo-600 dark:text-indigo-300', 'pill' => 'text-indigo-700 dark:text-indigo-200'],
    ];
    return $palettes[$index % count($palettes)];
}

/**
 * Step 1: B.Tech Branch Selection Grid (Matching Reference Screenshots 1 & 2)
 */
function beu_render_branch_grid(array $cfg): void {
    $grid_branches = get_beu_grid_branches();
    $title = $cfg['title'] ?? 'B.TECH SYLLABUS';
    $subtitle = $cfg['subtitle'] ?? 'OFFICIAL BEU PATNA CURRICULUM (SEM 1–8)';
    $icon = $cfg['icon'] ?? 'fa-graduation-cap';
    $accent = $cfg['accent'] ?? 'bg-blue-600';
    $base_page = $cfg['base_page'] ?? 'syllabus.php';
    $extra_params = $cfg['extra_params'] ?? [];
    $user_branch = beu_resolve_grid_branch((string)($cfg['user_branch'] ?? 'CSE'));
    $search_action = $cfg['search_action'] ?? $base_page;
    $counts_by_branch = $cfg['counts_by_branch'] ?? [];
    $top_badges = $cfg['top_badges'] ?? '';

    $mkUrl = function (array $merge) use ($base_page, $extra_params): string {
        return $base_page . '?' . http_build_query(array_merge($extra_params, $merge));
    };
    ?>
    <div class="space-y-4">
        <!-- Title Banner Card -->
        <div class="glass-panel-strong rounded-3xl p-4 sm:p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div class="flex items-center gap-3.5 min-w-0">
                <div class="w-12 h-12 rounded-2xl <?php echo $accent; ?> text-white keep-white flex items-center justify-center text-xl shadow-md shrink-0">
                    <i class="fas <?php echo htmlspecialchars($icon); ?>"></i>
                </div>
                <div class="min-w-0">
                    <h1 class="text-base sm:text-lg font-black uppercase tracking-wide text-white"><?php echo htmlspecialchars($title); ?></h1>
                    <p class="text-[11px] font-bold text-slate-400 uppercase tracking-wider truncate"><?php echo htmlspecialchars($subtitle); ?></p>
                </div>
            </div>
            <?php if ($top_badges !== '') echo $top_badges; ?>
        </div>

        <!-- Instant Branch / Resource Search -->
        <form action="<?php echo htmlspecialchars($search_action); ?>" method="GET" class="flex gap-2">
            <?php foreach ($extra_params as $ek => $ev): ?>
                <input type="hidden" name="<?php echo htmlspecialchars($ek); ?>" value="<?php echo htmlspecialchars($ev); ?>">
            <?php endforeach; ?>
            <div class="relative flex-1 min-w-0">
                <i class="fas fa-search absolute left-4 top-1/2 -translate-y-1/2 text-slate-400 text-xs"></i>
                <input id="branch_grid_search" name="q" type="search" oninput="filterBranchGridTiles(this.value)"
                       placeholder="Search branches, semesters, or subject..."
                       class="w-full glass-input rounded-2xl pl-10 pr-4 py-3 text-xs sm:text-sm font-semibold">
            </div>
            <button type="submit" class="btn-glow px-4 sm:px-5 rounded-2xl text-xs font-extrabold uppercase shrink-0">Find</button>
        </form>

        <!-- Section Header + 1-Tap Set My Branch Card -->
        <div class="flex items-center justify-between px-1 pt-1">
            <h2 class="text-sm sm:text-base font-black text-white">Engineering branches</h2>
            <span class="text-xs font-bold text-slate-400"><?php echo count($grid_branches); ?> branches</span>
        </div>

        <div class="glass-panel rounded-2xl p-3.5 sm:p-4 flex items-center justify-between gap-3">
            <div class="flex items-center gap-3 min-w-0">
                <div class="w-10 h-10 rounded-xl bg-amber-500/15 text-amber-500 dark:text-amber-300 flex items-center justify-center shrink-0">
                    <i class="fas fa-star"></i>
                </div>
                <div class="min-w-0">
                    <p class="text-xs font-black uppercase tracking-wide text-white">My Saved Branch: <?php echo htmlspecialchars($grid_branches[$user_branch]['short'] ?? $user_branch); ?></p>
                    <p class="text-[11px] text-slate-400 truncate">1-tap open your personalized branch &amp; semester resources</p>
                </div>
            </div>
            <div class="flex gap-1.5 shrink-0">
                <a href="<?php echo htmlspecialchars($mkUrl(['branch' => $user_branch])); ?>" class="btn-glow px-3.5 py-2 rounded-xl text-xs font-extrabold">Open</a>
                <a href="profile.php" class="glass-pill px-3 py-2 rounded-xl text-xs font-bold">Change</a>
            </div>
        </div>

        <!-- 3-Column Branch App Tile Grid -->
        <div id="branch_tile_grid" class="grid grid-cols-3 sm:grid-cols-4 md:grid-cols-5 gap-3.5 sm:gap-4 pt-1 text-center">
            <?php foreach ($grid_branches as $bKey => $bMeta):
                $pCode = $bMeta['parent'];
                $cnt = (int)($counts_by_branch[$bKey] ?? ($counts_by_branch[$pCode] ?? 0));
            ?>
                <a href="<?php echo htmlspecialchars($mkUrl(['branch' => $bKey])); ?>"
                   data-branch-q="<?php echo htmlspecialchars(strtolower($bKey . ' ' . $bMeta['short'] . ' ' . $bMeta['name'])); ?>"
                   class="branch-grid-tile group flex flex-col items-center p-2.5 rounded-2xl hover:bg-slate-200/50 dark:hover:bg-white/5 transition">
                    <div class="w-16 h-16 sm:w-[70px] sm:h-[70px] rounded-2xl <?php echo $bMeta['tile']; ?> text-white keep-white flex items-center justify-center text-2xl shadow-lg group-hover:scale-105 transition">
                        <i class="fas <?php echo htmlspecialchars($bMeta['icon']); ?>"></i>
                    </div>
                    <span class="text-[11px] sm:text-xs font-black uppercase tracking-tight text-slate-800 dark:text-slate-100 mt-2 leading-tight"><?php echo htmlspecialchars($bMeta['short']); ?></span>
                    <?php if ($cnt > 0): ?>
                        <span class="text-[10px] font-bold text-slate-400 mt-0.5"><?php echo $cnt; ?> items</span>
                    <?php endif; ?>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
    <script>
    function filterBranchGridTiles(val) {
        const q = String(val || '').trim().toLowerCase();
        document.querySelectorAll('.branch-grid-tile').forEach(el => {
            el.style.display = (!q || (el.dataset.branchQ || '').includes(q)) ? '' : 'none';
        });
    }
    </script>
    <?php
}

/**
 * Step 2: Pastel Rainbow Semester Pill List (Matching Reference Screenshot 3)
 */
function beu_render_semester_pills(array $cfg): void {
    $grid_branches = get_beu_grid_branches();
    $branch = beu_resolve_grid_branch((string)($cfg['branch'] ?? 'CSE'));
    $bMeta = $grid_branches[$branch];
    $base_page = $cfg['base_page'] ?? 'syllabus.php';
    $extra_params = $cfg['extra_params'] ?? [];
    $sem_subtitles = $cfg['sem_subtitles'] ?? [];
    $mode_label = $cfg['mode_label'] ?? 'SUBJECTS & TOPICS';
    $section_tabs = $cfg['section_tabs'] ?? '';

    $mkUrl = function (array $merge) use ($base_page, $extra_params): string {
        return $base_page . '?' . http_build_query(array_merge($extra_params, $merge));
    };
    ?>
    <div class="space-y-4">
        <!-- Top Back & Branch Context Bar -->
        <div class="glass-panel-strong rounded-3xl p-4 sm:p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div class="flex items-center gap-3 min-w-0">
                <a href="<?php echo htmlspecialchars($mkUrl(['branch' => ''])); ?>" class="w-10 h-10 rounded-2xl glass-pill flex items-center justify-center text-slate-700 dark:text-white shrink-0 hover:scale-105 transition" title="All Branches">
                    <i class="fas fa-chevron-left text-sm"></i>
                </a>
                <div class="w-11 h-11 rounded-2xl <?php echo $bMeta['tile']; ?> text-white keep-white flex items-center justify-center text-lg shadow shrink-0">
                    <i class="fas <?php echo htmlspecialchars($bMeta['icon']); ?>"></i>
                </div>
                <div class="min-w-0">
                    <h1 class="text-base sm:text-lg font-black text-white truncate"><?php echo htmlspecialchars($bMeta['short']); ?> &bull; <?php echo htmlspecialchars($bMeta['name']); ?></h1>
                    <p class="text-[11px] font-bold text-slate-400">Select Semester (1 to 8)</p>
                </div>
            </div>
            <?php if ($section_tabs !== '') echo $section_tabs; ?>
        </div>

        <div class="flex items-center justify-between px-1">
            <h2 class="text-sm sm:text-base font-black text-white">Select semester</h2>
            <span class="text-[11px] font-extrabold uppercase tracking-wider text-slate-400"><?php echo htmlspecialchars($mode_label); ?></span>
        </div>

        <div class="space-y-3">
            <?php for ($s = 1; $s <= 8; $s++):
                $pal = beu_pastel_palette($s - 1);
                $sub = $sem_subtitles[$s] ?? 'Tap to view branch materials';
                $numStr = str_pad((string)$s, 2, '0', STR_PAD_LEFT);
            ?>
                <a href="<?php echo htmlspecialchars($mkUrl(['branch' => $branch, 'sem' => $s])); ?>"
                   class="flex items-center justify-between gap-3 p-3.5 sm:p-4 rounded-3xl border <?php echo $pal['card']; ?> shadow-sm hover:scale-[1.01] transition">
                    <div class="flex items-center gap-3.5 min-w-0">
                        <div class="w-12 h-12 rounded-2xl bg-white dark:bg-slate-900/80 <?php echo $pal['icon']; ?> flex items-center justify-center text-lg shadow-sm shrink-0">
                            <i class="fas fa-book-open"></i>
                        </div>
                        <div class="min-w-0">
                            <h3 class="text-sm sm:text-base font-black text-slate-900 dark:text-white">Semester <?php echo $s; ?></h3>
                            <p class="text-xs font-semibold text-slate-600 dark:text-slate-300 truncate"><?php echo htmlspecialchars($sub); ?></p>
                        </div>
                    </div>
                    <div class="flex items-center gap-2 shrink-0">
                        <span class="w-9 h-9 rounded-full bg-white dark:bg-slate-900/85 <?php echo $pal['pill']; ?> flex items-center justify-center text-xs font-black shadow-sm"><?php echo $numStr; ?></span>
                        <span class="w-9 h-9 rounded-full bg-white dark:bg-slate-900/85 text-slate-700 dark:text-slate-200 flex items-center justify-center text-xs shadow-sm">
                            <i class="fas fa-arrow-up rotate-45"></i>
                        </span>
                    </div>
                </a>
            <?php endfor; ?>
        </div>
    </div>
    <?php
}

/**
 * Step 4: Detailed Subject Unit Breakdown + Lab Experiments + YouTube / Ask AI / Mark as Done
 * (Matching BEU ADDA Reference Screenshots 4, 5 & 7)
 */
function beu_render_subject_detail_card(array $subj, string $branch, int $sem, string $back_url, array $matched_pdfs = []): void {
    $sCode = $subj['code'] ?? '';
    $sName = $subj['name'] ?? 'Engineering Subject';
    $sCredits = intval($subj['credits'] ?? 3);
    $sType = $subj['type'] ?? 'Theory';
    $sEra = $subj['era'] ?? 'BEU Curriculum (Sem 1–8)';
    $sAlias = $subj['pyq_alias'] ?? '';
    $units = $subj['units'] ?? [];
    $storeKey = 'beu_done_' . preg_replace('/[^a-zA-Z0-9_]/', '_', $branch . '_' . $sem . '_' . $sCode);
    ?>
    <div class="space-y-4">
        <!-- Back & Group Context Banner -->
        <div class="glass-panel-strong rounded-3xl p-4 sm:p-5 space-y-3">
            <div class="flex items-center justify-between gap-3">
                <a href="<?php echo htmlspecialchars($back_url); ?>" class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl glass-pill text-xs font-extrabold">
                    <i class="fas fa-chevron-left"></i> Back to Subjects
                </a>
                <span class="px-3 py-1 rounded-full bg-sky-500/15 text-sky-600 dark:text-cyan-300 text-[11px] font-black uppercase">
                    <?php echo htmlspecialchars($branch); ?> &bull; Sem <?php echo $sem; ?>
                </span>
            </div>

            <div class="text-center rounded-2xl p-3.5 bg-slate-100/80 dark:bg-white/5 border border-slate-200/70 dark:border-white/10">
                <p class="text-xs font-black text-sky-700 dark:text-cyan-300"><?php echo htmlspecialchars($sEra); ?></p>
                <p class="text-xs font-extrabold text-rose-600 dark:text-rose-300 mt-0.5">Semester <?php echo $sem; ?> &bull; Code <?php echo htmlspecialchars($sCode); ?><?php echo $sAlias !== '' ? ' (Old AKU: ' . htmlspecialchars($sAlias) . ')' : ''; ?></p>
            </div>

            <!-- Subject Title Pill -->
            <div class="rounded-2xl p-3.5 bg-gradient-to-r <?php echo stripos($sType, 'Lab') !== false || stripos($sType, 'Practical') !== false ? 'from-amber-500 to-orange-600' : 'from-sky-500 to-blue-600'; ?> text-white keep-white text-center font-black text-sm sm:text-base shadow">
                <?php echo htmlspecialchars($sName); ?>
            </div>

            <!-- Collapsible Credits & Exam Weightage Table -->
            <details class="rounded-2xl bg-slate-50 dark:bg-slate-900/60 border border-slate-200/80 dark:border-white/10 p-3">
                <summary class="cursor-pointer flex items-center justify-between text-xs font-extrabold text-slate-800 dark:text-slate-200">
                    <span><i class="fas fa-table mr-1.5 text-indigo-500"></i> Credits &amp; BEU Marking Scheme Table</span>
                    <span class="text-indigo-600 dark:text-cyan-300"><?php echo $sCredits; ?> Credits</span>
                </summary>
                <div class="mt-3 grid grid-cols-4 gap-2 text-center text-[11px]">
                    <div class="p-2 rounded-xl bg-white dark:bg-white/5 border border-slate-200 dark:border-white/10">
                        <span class="text-slate-400 block font-bold">Credits</span>
                        <strong class="text-sm text-indigo-600 dark:text-cyan-300"><?php echo $sCredits; ?></strong>
                    </div>
                    <div class="p-2 rounded-xl bg-white dark:bg-white/5 border border-slate-200 dark:border-white/10">
                        <span class="text-slate-400 block font-bold">End-Sem</span>
                        <strong class="text-sm text-slate-800 dark:text-white"><?php echo stripos($sType, 'Practical') !== false || stripos($sType, 'Lab') !== false ? '30' : '70'; ?></strong>
                    </div>
                    <div class="p-2 rounded-xl bg-white dark:bg-white/5 border border-slate-200 dark:border-white/10">
                        <span class="text-slate-400 block font-bold">Internal</span>
                        <strong class="text-sm text-slate-800 dark:text-white"><?php echo stripos($sType, 'Practical') !== false || stripos($sType, 'Lab') !== false ? '20' : '30'; ?></strong>
                    </div>
                    <div class="p-2 rounded-xl bg-white dark:bg-white/5 border border-slate-200 dark:border-white/10">
                        <span class="text-slate-400 block font-bold">Total</span>
                        <strong class="text-sm text-emerald-600 dark:text-emerald-300"><?php echo stripos($sType, 'Practical') !== false || stripos($sType, 'Lab') !== false ? '50' : '100'; ?></strong>
                    </div>
                </div>
            </details>

            <!-- Topic Completion Progress Bar -->
            <div class="space-y-1">
                <div class="flex justify-between text-[11px] font-bold">
                    <span class="text-slate-400">Syllabus Unit Progress</span>
                    <span id="unit_prog_pct" class="text-emerald-600 dark:text-emerald-300 font-black">0%</span>
                </div>
                <div class="w-full h-2 rounded-full bg-slate-200 dark:bg-white/10 overflow-hidden">
                    <div id="unit_prog_bar" class="h-full bg-gradient-to-r from-emerald-500 to-cyan-500 transition-all duration-300" style="width: 0%;"></div>
                </div>
            </div>
        </div>

        <!-- Detailed Unit / Topic Breakdown with Ask AI, YouTube & Mark as Done -->
        <div class="glass-panel-strong rounded-3xl p-4 sm:p-5 space-y-4">
            <h2 class="text-base sm:text-lg font-black text-sky-600 dark:text-cyan-300"><?php echo htmlspecialchars($sName); ?> — Units &amp; Topics</h2>
            <div class="space-y-4">
                <?php $uIdx = 0; foreach ($units as $uTitle => $uDesc): $uIdx++;
                    $subtopics = array_values(array_filter(array_map('trim', preg_split('/\s*[;\n]\s*/', (string)$uDesc))));
                    if (count($subtopics) <= 1) $subtopics = [trim((string)$uDesc)];
                ?>
                    <div class="space-y-2.5 pb-3 border-b border-slate-200/70 dark:border-white/10 last:border-b-0 last:pb-0">
                        <h3 class="text-sm font-black text-slate-900 dark:text-white flex items-center gap-2">
                            <span class="w-2 h-2 rounded-full bg-indigo-600 dark:bg-cyan-400 shrink-0"></span>
                            <span><?php echo htmlspecialchars($uTitle); ?></span>
                        </h3>
                        <?php foreach ($subtopics as $tIdx => $topicTxt):
                            $tid = 't_' . $uIdx . '_' . $tIdx;
                            $ytUrl = 'https://www.youtube.com/results?search_query=' . urlencode("BEU engineering " . $sName . " " . $uTitle . " lecture");
                            $aiUrl = 'chat.php?ask=' . urlencode("Explain BEU $branch Sem-$sem ($sName) topic: $uTitle — $topicTxt");
                        ?>
                            <div class="pl-4 space-y-2">
                                <p class="text-xs sm:text-sm text-slate-700 dark:text-slate-200 leading-relaxed">&bull; <?php echo htmlspecialchars($topicTxt); ?></p>
                                <div class="flex flex-wrap items-center gap-2">
                                    <a href="<?php echo htmlspecialchars($aiUrl); ?>" class="px-2.5 py-1 rounded-lg bg-sky-100 text-sky-700 dark:bg-sky-500/20 dark:text-sky-300 text-[11px] font-extrabold hover:opacity-90">
                                        <i class="fas fa-robot mr-1"></i>Ask AI
                                    </a>
                                    <a href="<?php echo htmlspecialchars($ytUrl); ?>" target="_blank" rel="noopener noreferrer" class="px-2.5 py-1 rounded-lg bg-rose-100 text-rose-700 dark:bg-rose-500/20 dark:text-rose-300 text-[11px] font-extrabold hover:opacity-90">
                                        <i class="fab fa-youtube mr-1"></i>YouTube
                                    </a>
                                    <button type="button" data-topic-id="<?php echo $tid; ?>" onclick="toggleTopicDone('<?php echo $tid; ?>')"
                                            class="topic-done-btn px-2.5 py-1 rounded-lg bg-emerald-100 text-emerald-700 dark:bg-emerald-500/20 dark:text-emerald-300 text-[11px] font-extrabold transition">
                                        <i class="far fa-check-circle mr-1"></i><span>Mark as Done</span>
                                    </button>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Matched Notes, PYQs, Organizers & Official PDFs with Detailed Descriptions -->
        <?php if (!empty($matched_pdfs)): ?>
        <div class="glass-panel-strong rounded-3xl p-4 sm:p-5 space-y-3">
            <h3 class="text-sm font-black text-white uppercase tracking-wider flex items-center gap-2">
                <i class="fas fa-folder-open text-amber-400"></i> Study PDFs, Notes &amp; PYQs (<?php echo count($matched_pdfs); ?>)
            </h3>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <?php foreach ($matched_pdfs as $pdf):
                    $rawU = trim((string)($pdf['file_url'] ?? $pdf['pdf_url'] ?? ''));
                    $href = (strpos($rawU, 'http') === 0)
                        ? ('view_pdf.php?drive=' . urlencode($rawU) . '&title=' . urlencode($pdf['title']))
                        : (!empty($pdf['id']) && !isset($pdf['branch']) ? ('view_pdf.php?note_id=' . intval($pdf['id'])) : ('view_pdf.php?file=' . urlencode(basename($rawU))));
                    $desc = beu_resource_description($pdf);
                ?>
                    <div class="glass-panel rounded-2xl p-4 flex flex-col justify-between gap-3">
                        <div class="space-y-1.5">
                            <span class="px-2 py-0.5 rounded-full bg-indigo-500/15 text-indigo-600 dark:text-cyan-300 text-[10px] font-black uppercase">
                                <?php echo strtoupper(htmlspecialchars($pdf['doc_category'] ?? 'PDF')); ?>
                                <?php if (!empty($pdf['paper_year'])): ?> &bull; <?php echo htmlspecialchars($pdf['paper_year']); ?><?php endif; ?>
                            </span>
                            <h4 class="text-xs sm:text-sm font-extrabold text-white leading-snug"><?php echo htmlspecialchars($pdf['title']); ?></h4>
                            <p class="text-[11px] text-slate-400 leading-relaxed line-clamp-2"><?php echo htmlspecialchars($desc); ?></p>
                        </div>
                        <a href="<?php echo htmlspecialchars($href); ?>" class="btn-glow w-full py-2 rounded-xl text-[11px] font-extrabold uppercase text-center">
                            <i class="fas fa-book-open mr-1"></i> Open PDF
                        </a>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>
    </div>

    <script>
    (function(){
        const KEY = <?php echo json_encode($storeKey); ?>;
        function loadDone() {
            try { return JSON.parse(localStorage.getItem(KEY) || '{}') || {}; } catch (e) { return {}; }
        }
        function refreshUI() {
            const st = loadDone();
            const btns = document.querySelectorAll('.topic-done-btn');
            let doneCount = 0;
            btns.forEach(btn => {
                const isDone = !!st[btn.dataset.topicId];
                if (isDone) doneCount++;
                const sp = btn.querySelector('span');
                const ic = btn.querySelector('i');
                if (isDone) {
                    btn.className = 'topic-done-btn px-2.5 py-1 rounded-lg bg-emerald-600 text-white text-[11px] font-extrabold transition';
                    if (ic) ic.className = 'fas fa-check-circle mr-1';
                    if (sp) sp.textContent = 'Completed';
                } else {
                    btn.className = 'topic-done-btn px-2.5 py-1 rounded-lg bg-emerald-100 text-emerald-700 dark:bg-emerald-500/20 dark:text-emerald-300 text-[11px] font-extrabold transition';
                    if (ic) ic.className = 'far fa-check-circle mr-1';
                    if (sp) sp.textContent = 'Mark as Done';
                }
            });
            const pct = btns.length ? Math.round((doneCount / btns.length) * 100) : 0;
            const pEl = document.getElementById('unit_prog_pct');
            const bEl = document.getElementById('unit_prog_bar');
            if (pEl) pEl.textContent = pct + '%';
            if (bEl) bEl.style.width = pct + '%';
        }
        window.toggleTopicDone = function(tid) {
            const st = loadDone();
            st[tid] = !st[tid];
            localStorage.setItem(KEY, JSON.stringify(st));
            refreshUI();
        };
        document.addEventListener('DOMContentLoaded', refreshUI);
        refreshUI();
    })();
    </script>
    <?php
}
