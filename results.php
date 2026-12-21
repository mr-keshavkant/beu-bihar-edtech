<?php
// /results.php - Live Official BEU Published Results Hub + Full Calculators Suite (CGPA, SGPA, %, Target, 75% Attendance)
require_once __DIR__ . '/common/config.php';
require_once __DIR__ . '/common/beu_scraper.php';

$page_title = 'BEU Results & Calculators';
require_once __DIR__ . '/common/header.php';

$show_live_results = (($app_vis['show_notices_feature'] ?? '0') === '1');
$show_social_strip = (($app_vis['show_social_section'] ?? '0') === '1');
$force_sync = !empty($_GET['refresh']);
$live_bundle = $show_live_results ? fetch_beu_live_bundle($db, $force_sync) : ['results' => [], 'alerts' => [], 'synced_at' => date('Y-m-d H:i')];
$published_results = $live_bundle['results'] ?? [];
$live_alerts = $live_bundle['alerts'] ?? [];
$active_tool = trim($_GET['tool'] ?? 'all');
?>

<div class="w-full max-w-5xl mx-auto px-3 sm:px-5 pt-4 pb-24 space-y-5 min-w-0">

    <!-- Header Hero -->
    <div class="glass-panel-strong rounded-3xl p-5 sm:p-6 relative overflow-hidden">
        <div class="absolute -right-12 -top-12 w-40 h-40 bg-emerald-500/20 blur-3xl rounded-full pointer-events-none"></div>
        <div class="relative z-10 flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div class="space-y-1">
                <span class="px-3 py-1 rounded-full glass-pill text-[10px] font-extrabold uppercase tracking-widest text-emerald-300 inline-block">
                    <i class="fas fa-calculator mr-1"></i> B.Tech Engineering Calculators
                </span>
                <h1 class="text-xl sm:text-2xl font-extrabold text-white"><?php echo $show_live_results ? 'BEU Results, CGPA &amp; Engineering Tools' : 'CGPA, SGPA &amp; 75% Attendance Tools'; ?></h1>
                <p class="text-xs text-slate-300">Credit-weighted SGPA/CGPA converters, AICTE percentage formula, Target CGPA &amp; 75% Attendance tracker.</p>
            </div>
            <?php if ($show_live_results): ?>
            <div class="flex flex-wrap gap-2 shrink-0">
                <a href="https://beu-bih.ac.in/result-one" target="_blank" rel="noopener" class="btn-glow px-4 py-2.5 rounded-xl text-xs font-extrabold uppercase flex items-center gap-1.5">
                    <i class="fas fa-external-link-alt"></i> Check on beu-bih.ac.in
                </a>
                <a href="?refresh=1" class="glass-pill hover:bg-white/15 px-3.5 py-2.5 rounded-xl text-xs font-bold text-cyan-300 flex items-center gap-1.5">
                    <i class="fas fa-sync"></i> Refresh Live
                </a>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Tool Quick Tabs -->
    <div class="flex gap-2 overflow-x-auto no-scrollbar pb-1">
        <?php
        $tabs = [
            'cgpa_pct' => ['label' => 'CGPA → Percentage', 'icon' => 'fa-percent'],
            'sgpa_cgpa' => ['label' => 'SGPA → CGPA (1–8)', 'icon' => 'fa-layer-group'],
            'subject_sgpa' => ['label' => 'Subject SGPA', 'icon' => 'fa-calculator'],
            'target' => ['label' => 'Target CGPA Planner', 'icon' => 'fa-bullseye'],
            'attendance' => ['label' => '75% Attendance', 'icon' => 'fa-user-check'],
            'drive_tool' => ['label' => 'Drive Direct Link', 'icon' => 'fa-link']
        ];
        foreach ($tabs as $tid => $tmeta):
        ?>
            <button type="button" onclick="switchCalcTab('<?php echo $tid; ?>')" id="ctab_<?php echo $tid; ?>"
                    class="calc-tab shrink-0 px-3.5 py-2 rounded-2xl text-xs font-extrabold flex items-center gap-1.5 transition <?php echo $tid === 'cgpa_pct' ? 'btn-glow' : 'glass-panel text-slate-300 hover:bg-white/10'; ?>">
                <i class="fas <?php echo $tmeta['icon']; ?>"></i>
                <span><?php echo $tmeta['label']; ?></span>
            </button>
        <?php endforeach; ?>
    </div>

    <!-- Calculator Panels -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
        <div class="lg:col-span-7 space-y-5 min-w-0">

            <!-- 1. BEU CGPA to Percentage (Official AICTE Formula) -->
            <div id="panel_cgpa_pct" class="calc-panel glass-panel-strong rounded-3xl p-5 space-y-4">
                <div>
                    <h2 class="text-sm font-extrabold text-cyan-300 uppercase tracking-wider">BEU CGPA to Percentage Converter</h2>
                    <p class="text-[11px] text-slate-400">Official AICTE / BEU Formula: <code class="text-cyan-200">(CGPA - 0.75) × 10</code></p>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-[10px] font-bold uppercase text-slate-400 mb-1">Enter CGPA (0 – 10)</label>
                        <input type="number" step="0.01" min="0" max="10" id="in_cgpa" value="8.20" oninput="calcCgpaPct()" class="w-full glass-input rounded-xl px-3.5 py-2.5 text-sm font-bold">
                    </div>
                    <div>
                        <label class="block text-[10px] font-bold uppercase text-slate-400 mb-1">Formula Mode</label>
                        <select id="in_formula" onchange="calcCgpaPct()" class="w-full glass-input rounded-xl px-3.5 py-2.5 text-xs font-bold">
                            <option value="aicte" selected>Official BEU / AICTE: (CGPA - 0.75) × 10</option>
                            <option value="std">Standard 10-Point: CGPA × 10</option>
                        </select>
                    </div>
                </div>
                <div class="p-4 rounded-2xl bg-white/5 border border-white/10 grid grid-cols-2 gap-4 text-center">
                    <div>
                        <span class="text-[10px] font-extrabold uppercase text-slate-400 block">Equivalent Percentage</span>
                        <span id="out_pct" class="text-2xl font-black text-emerald-300">74.50%</span>
                    </div>
                    <div>
                        <span class="text-[10px] font-extrabold uppercase text-slate-400 block">BEU Division</span>
                        <span id="out_div" class="text-xs sm:text-sm font-extrabold text-amber-300 block mt-1.5">First Class with Distinction</span>
                    </div>
                </div>
            </div>

            <!-- 2. SGPA to CGPA (Sem 1–8 Credit Weighted) -->
            <div id="panel_sgpa_cgpa" class="calc-panel hidden glass-panel-strong rounded-3xl p-5 space-y-4">
                <div>
                    <h2 class="text-sm font-extrabold text-cyan-300 uppercase tracking-wider">SGPA to CGPA (Sem 1–8 BEU Credits)</h2>
                    <p class="text-[11px] text-slate-400">Enter SGPA for completed semesters (leave others blank).</p>
                </div>
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5">
                    <?php
                    $def_credits = [1=>21, 2=>21, 3=>22, 4=>22, 5=>22, 6=>22, 7=>20, 8=>20];
                    foreach ($def_credits as $sem => $cr):
                    ?>
                        <div class="p-2.5 rounded-2xl bg-white/5 border border-white/10 space-y-1.5">
                            <span class="text-[10px] font-extrabold text-cyan-300 block">Sem <?php echo $sem; ?></span>
                            <input type="number" step="0.01" min="0" max="10" placeholder="SGPA" data-sem="<?php echo $sem; ?>" oninput="calcSemCgpa()" class="sem-sgpa w-full glass-input rounded-lg px-2 py-1.5 text-xs font-bold">
                            <input type="number" min="1" max="40" value="<?php echo $cr; ?>" oninput="calcSemCgpa()" class="sem-cr w-full glass-input rounded-lg px-2 py-1 text-[10px] text-slate-300" title="Credits">
                        </div>
                    <?php endforeach; ?>
                </div>
                <div class="p-4 rounded-2xl bg-white/5 border border-white/10 flex flex-wrap justify-around gap-4 text-center">
                    <div><span class="text-[10px] text-slate-400 uppercase block">Cumulative CGPA</span><strong id="out_cum_cgpa" class="text-2xl font-black text-cyan-300">0.00</strong></div>
                    <div><span class="text-[10px] text-slate-400 uppercase block">Equivalent % (AICTE)</span><strong id="out_cum_pct" class="text-2xl font-black text-emerald-300">0.00%</strong></div>
                    <div><span class="text-[10px] text-slate-400 uppercase block">Total Credits</span><strong id="out_cum_cr" class="text-xl font-extrabold text-white">0</strong></div>
                </div>
            </div>

            <!-- 3. Subject-Wise SGPA Calculator -->
            <div id="panel_subject_sgpa" class="calc-panel hidden glass-panel-strong rounded-3xl p-5 space-y-4">
                <div class="flex items-center justify-between">
                    <h2 class="text-sm font-extrabold text-cyan-300 uppercase tracking-wider">Subject-Wise SGPA Calculator</h2>
                    <button type="button" onclick="addSubjRow()" class="glass-pill px-3 py-1.5 rounded-xl text-[11px] font-bold text-cyan-300">+ Add Subject</button>
                </div>
                <div id="subj_rows" class="space-y-2">
                    <?php for ($i = 1; $i <= 5; $i++): ?>
                        <div class="grid grid-cols-12 gap-2 items-center">
                            <input type="text" value="Subject <?php echo $i; ?>" class="col-span-5 glass-input rounded-xl px-3 py-2 text-xs">
                            <input type="number" min="1" max="10" value="4" oninput="calcSubjSgpa()" class="subj-cr col-span-3 glass-input rounded-xl px-2.5 py-2 text-xs font-bold" placeholder="Cr">
                            <select onchange="calcSubjSgpa()" class="subj-gr col-span-4 glass-input rounded-xl px-2.5 py-2 text-xs font-bold">
                                <option value="10">A+ (10)</option>
                                <option value="9">A (9)</option>
                                <option value="8" selected>B+ (8)</option>
                                <option value="7">B (7)</option>
                                <option value="6">C (6)</option>
                                <option value="5">P (5)</option>
                                <option value="0">F (0)</option>
                            </select>
                        </div>
                    <?php endfor; ?>
                </div>
                <div class="p-4 rounded-2xl bg-white/5 border border-white/10 text-center">
                    <span class="text-[10px] uppercase text-slate-400 block">Calculated Semester SGPA</span>
                    <strong id="out_subj_sgpa" class="text-2xl font-black text-emerald-300">8.00 / 10.00</strong>
                </div>
            </div>

            <!-- 4. Target CGPA Planner -->
            <div id="panel_target" class="calc-panel hidden glass-panel-strong rounded-3xl p-5 space-y-4">
                <h2 class="text-sm font-extrabold text-cyan-300 uppercase tracking-wider">Target CGPA → Required SGPA Planner</h2>
                <div class="grid grid-cols-2 gap-3">
                    <div><label class="text-[10px] text-slate-400 font-bold uppercase block mb-1">Current CGPA</label><input type="number" step="0.01" id="tg_cur" value="7.40" oninput="calcTargetSgpa()" class="w-full glass-input rounded-xl px-3 py-2 text-xs font-bold"></div>
                    <div><label class="text-[10px] text-slate-400 font-bold uppercase block mb-1">Credits Completed</label><input type="number" id="tg_done_cr" value="86" oninput="calcTargetSgpa()" class="w-full glass-input rounded-xl px-3 py-2 text-xs font-bold"></div>
                    <div><label class="text-[10px] text-slate-400 font-bold uppercase block mb-1">Goal CGPA</label><input type="number" step="0.01" id="tg_goal" value="8.00" oninput="calcTargetSgpa()" class="w-full glass-input rounded-xl px-3 py-2 text-xs font-bold"></div>
                    <div><label class="text-[10px] text-slate-400 font-bold uppercase block mb-1">Upcoming Sem Credits</label><input type="number" id="tg_next_cr" value="22" oninput="calcTargetSgpa()" class="w-full glass-input rounded-xl px-3 py-2 text-xs font-bold"></div>
                </div>
                <div id="out_target" class="p-4 rounded-2xl bg-white/5 border border-white/10 text-center text-xs font-bold text-cyan-300"></div>
            </div>

            <!-- 5. 75% Attendance Tracker -->
            <div id="panel_attendance" class="calc-panel hidden glass-panel-strong rounded-3xl p-5 space-y-4">
                <h2 class="text-sm font-extrabold text-amber-300 uppercase tracking-wider">BEU 75% Mandatory Attendance Tracker</h2>
                <div class="grid grid-cols-2 gap-3">
                    <div><label class="text-[10px] text-slate-400 font-bold uppercase block mb-1">Classes Attended</label><input type="number" id="att_p" value="34" oninput="calcAttendance()" class="w-full glass-input rounded-xl px-3 py-2.5 text-sm font-bold"></div>
                    <div><label class="text-[10px] text-slate-400 font-bold uppercase block mb-1">Total Classes Held</label><input type="number" id="att_t" value="44" oninput="calcAttendance()" class="w-full glass-input rounded-xl px-3 py-2.5 text-sm font-bold"></div>
                </div>
                <div id="out_att" class="p-4 rounded-2xl bg-white/5 border border-white/10 text-center text-xs font-bold text-emerald-300"></div>
            </div>

            <!-- 6. Google Drive Direct PDF/Download Link Generator -->
            <div id="panel_drive_tool" class="calc-panel hidden glass-panel-strong rounded-3xl p-5 space-y-4">
                <h2 class="text-sm font-extrabold text-cyan-300 uppercase tracking-wider">Google Drive Direct PDF / Embed Generator</h2>
                <input type="url" id="gd_in" placeholder="Paste Google Drive share link: https://drive.google.com/file/d/FILE_ID/view..." oninput="genDriveLinks()" class="w-full glass-input rounded-xl px-3.5 py-2.5 text-xs">
                <div id="gd_out" class="space-y-2 text-xs hidden">
                    <div class="p-3 rounded-xl bg-white/5"><span class="text-[10px] text-slate-400 block">Direct Download URL:</span><code id="gd_dl" class="text-emerald-300 break-all"></code></div>
                    <div class="p-3 rounded-xl bg-white/5"><span class="text-[10px] text-slate-400 block">In-App Embed URL:</span><code id="gd_pv" class="text-cyan-300 break-all"></code></div>
                </div>
            </div>

            <!-- BEU Grading Scale Reference -->
            <div class="glass-panel rounded-3xl p-5 space-y-3">
                <h3 class="text-xs font-extrabold uppercase tracking-widest text-slate-300">BEU Grading &amp; Credit Reference</h3>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-[11px] border-collapse">
                        <thead><tr class="text-cyan-300 border-b border-white/10"><th class="py-2 pr-3">Grade</th><th class="py-2 pr-3">Points</th><th class="py-2">Marks / Range</th></tr></thead>
                        <tbody class="text-slate-300 divide-y divide-white/5">
                            <tr><td class="py-1.5 font-bold text-white">A+ / O</td><td>10</td><td>90 – 100% (Outstanding)</td></tr>
                            <tr><td class="py-1.5 font-bold text-white">A / E</td><td>9</td><td>80 – 89% (Excellent)</td></tr>
                            <tr><td class="py-1.5 font-bold text-white">B+</td><td>8</td><td>70 – 79% (Very Good)</td></tr>
                            <tr><td class="py-1.5 font-bold text-white">B</td><td>7</td><td>60 – 69% (Good)</td></tr>
                            <tr><td class="py-1.5 font-bold text-white">C</td><td>6</td><td>50 – 59% (Average)</td></tr>
                            <tr><td class="py-1.5 font-bold text-white">P / D</td><td>5</td><td>35 – 49% (Pass)</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Right Column: Live Results (only when enabled) + Quick Study Formula Guide -->
        <div class="lg:col-span-5 space-y-4 min-w-0">
            <?php if ($show_live_results): ?>
            <div class="glass-panel-strong rounded-3xl p-5 space-y-3">
                <div class="flex items-center justify-between gap-2">
                    <h2 class="text-xs font-extrabold uppercase tracking-widest text-emerald-300">
                        <i class="fas fa-award mr-1"></i> Reference Result Links
                    </h2>
                    <span class="text-[10px] font-bold text-slate-400">Source: beu-bih.ac.in</span>
                </div>

                <?php if (!empty($live_alerts)): ?>
                    <?php foreach ($live_alerts as $al): ?>
                        <a href="<?php echo htmlspecialchars($al['url']); ?>" target="_blank" rel="noopener" class="block p-3 rounded-2xl bg-amber-500/15 border border-amber-400/30 hover:bg-amber-500/20 transition">
                            <span class="text-[9px] font-black uppercase text-amber-300">Latest Alert</span>
                            <p class="text-xs font-bold text-white mt-0.5"><?php echo htmlspecialchars($al['title']); ?></p>
                        </a>
                    <?php endforeach; ?>
                <?php endif; ?>

                <div class="space-y-2 max-h-[420px] overflow-y-auto pr-1">
                    <?php if (!empty($published_results)): ?>
                        <?php foreach ($published_results as $res): ?>
                            <a href="<?php echo htmlspecialchars($res['portal_url']); ?>" target="_blank" rel="noopener"
                               class="block p-3 rounded-2xl bg-white/5 hover:bg-white/10 border border-white/10 transition space-y-1">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="px-2 py-0.5 rounded bg-cyan-500/20 text-cyan-300 text-[9px] font-black uppercase"><?php echo htmlspecialchars($res['course']); ?></span>
                                    <span class="text-[10px] text-slate-400"><?php echo htmlspecialchars($res['publish_date']); ?></span>
                                </div>
                                <h3 class="text-xs font-extrabold text-white"><?php echo htmlspecialchars($res['exam_name']); ?></h3>
                                <p class="text-[10px] text-slate-400">Batch: <?php echo htmlspecialchars($res['session']); ?> &bull; Held: <?php echo htmlspecialchars($res['exam_held']); ?></p>
                            </a>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <p class="text-xs text-slate-400">External result list unavailable right now.</p>
                    <?php endif; ?>
                </div>
            </div>
            <?php else: ?>
            <div class="glass-panel-strong rounded-3xl p-5 space-y-3">
                <h2 class="text-xs font-extrabold uppercase tracking-widest text-cyan-300"><i class="fas fa-graduation-cap mr-1"></i> B.Tech Grading Quick Guide</h2>
                <ul class="text-xs text-slate-300 space-y-2 leading-relaxed">
                    <li>&bull; <strong>AICTE % Formula:</strong> <code class="text-cyan-200">(CGPA - 0.75) &times; 10</code></li>
                    <li>&bull; <strong>First Class with Distinction:</strong> 7.50 CGPA &amp; above</li>
                    <li>&bull; <strong>Minimum Attendance:</strong> 75% per semester required for exams</li>
                    <li>&bull; <strong>10-Point Grade Scale:</strong> A+ (10), A (9), B+ (8), B (7), C (6), P (5)</li>
                </ul>
                <p class="text-[11px] text-slate-400 pt-2 border-t border-white/10">Independent student calculator utility — not an official university portal.</p>
            </div>
            <?php endif; ?>

            <?php if ($show_social_strip): ?>
            <!-- Community Join Strip -->
            <div class="glass-panel rounded-3xl p-5 space-y-3">
                <h3 class="text-xs font-extrabold uppercase tracking-widest text-cyan-300">Student Study Community</h3>
                <p class="text-[11px] text-slate-300">Join our student community for peer notes, PYQs &amp; study tips.</p>
                <div class="grid grid-cols-2 gap-2.5">
                    <a href="<?php echo htmlspecialchars(trim((string)($settings['telegram_url'] ?? '')) ?: 'https://t.me/beubihar'); ?>" target="_blank" rel="noopener" class="py-2.5 px-3 rounded-xl bg-sky-500/20 border border-sky-400/35 text-sky-200 text-xs font-extrabold text-center hover:bg-sky-500/30">
                        <i class="fab fa-telegram mr-1"></i> Telegram
                    </a>
                    <a href="<?php echo htmlspecialchars(trim((string)($settings['whatsapp_url'] ?? '')) ?: 'https://chat.whatsapp.com/'); ?>" target="_blank" rel="noopener" class="py-2.5 px-3 rounded-xl bg-emerald-500/20 border border-emerald-400/35 text-emerald-200 text-xs font-extrabold text-center hover:bg-emerald-500/30">
                        <i class="fab fa-whatsapp mr-1"></i> WhatsApp
                    </a>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
function switchCalcTab(id) {
    document.querySelectorAll('.calc-panel').forEach(p => p.classList.add('hidden'));
    document.getElementById('panel_' + id)?.classList.remove('hidden');
    document.querySelectorAll('.calc-tab').forEach(b => {
        b.className = 'calc-tab shrink-0 px-3.5 py-2 rounded-2xl text-xs font-extrabold flex items-center gap-1.5 transition ' +
            (b.id === 'ctab_' + id ? 'btn-glow' : 'glass-panel text-slate-300 hover:bg-white/10');
    });
}
function calcCgpaPct() {
    const cg = Math.max(0, Math.min(10, parseFloat(document.getElementById('in_cgpa').value) || 0));
    const mode = document.getElementById('in_formula').value;
    const pct = mode === 'aicte' ? Math.max(0, (cg - 0.75) * 10) : (cg * 10);
    const div = cg >= 7.5 ? 'First Class with Distinction' : (cg >= 6.5 ? 'First Class' : (cg >= 5.0 ? 'Second Class' : 'Pass Class'));
    document.getElementById('out_pct').textContent = pct.toFixed(2) + '%';
    document.getElementById('out_div').textContent = div;
}
function calcSemCgpa() {
    const s = document.querySelectorAll('.sem-sgpa'), c = document.querySelectorAll('.sem-cr');
    let tc = 0, tp = 0;
    s.forEach((el, i) => {
        const v = parseFloat(el.value), cr = parseFloat(c[i].value) || 0;
        if (!isNaN(v) && v >= 0 && v <= 10 && cr > 0) { tc += cr; tp += v * cr; }
    });
    const cg = tc > 0 ? (tp / tc) : 0;
    document.getElementById('out_cum_cgpa').textContent = cg.toFixed(2);
    document.getElementById('out_cum_pct').textContent = Math.max(0, (cg - 0.75) * 10).toFixed(2) + '%';
    document.getElementById('out_cum_cr').textContent = tc;
}
function addSubjRow() {
    const row = document.createElement('div');
    row.className = 'grid grid-cols-12 gap-2 items-center';
    row.innerHTML = `<input type="text" value="Extra Subject" class="col-span-5 glass-input rounded-xl px-3 py-2 text-xs">
        <input type="number" min="1" max="10" value="3" oninput="calcSubjSgpa()" class="subj-cr col-span-3 glass-input rounded-xl px-2.5 py-2 text-xs font-bold">
        <select onchange="calcSubjSgpa()" class="subj-gr col-span-4 glass-input rounded-xl px-2.5 py-2 text-xs font-bold">
            <option value="10">A+ (10)</option><option value="9">A (9)</option><option value="8" selected>B+ (8)</option><option value="7">B (7)</option><option value="6">C (6)</option><option value="5">P (5)</option><option value="0">F (0)</option>
        </select>`;
    document.getElementById('subj_rows').appendChild(row);
    calcSubjSgpa();
}
function calcSubjSgpa() {
    const crs = document.querySelectorAll('.subj-cr'), grs = document.querySelectorAll('.subj-gr');
    let tc = 0, tp = 0;
    crs.forEach((el, i) => { const cr = parseFloat(el.value) || 0; const gr = parseFloat(grs[i].value) || 0; tc += cr; tp += cr * gr; });
    document.getElementById('out_subj_sgpa').textContent = (tc > 0 ? (tp / tc).toFixed(2) : '0.00') + ' / 10.00';
}
function calcTargetSgpa() {
    const cur = parseFloat(document.getElementById('tg_cur').value) || 0;
    const dc = parseFloat(document.getElementById('tg_done_cr').value) || 0;
    const goal = parseFloat(document.getElementById('tg_goal').value) || 0;
    const nc = parseFloat(document.getElementById('tg_next_cr').value) || 0;
    const req = nc > 0 ? ((goal * (dc + nc) - cur * dc) / nc) : 0;
    const out = document.getElementById('out_target');
    if (req > 10) out.textContent = `Required SGPA (${req.toFixed(2)}) exceeds 10.0 in one semester; split over 2+ semesters.`;
    else if (req <= 0) out.textContent = 'Target already achieved cleanly!';
    else out.textContent = `You need ${req.toFixed(2)} SGPA in the next ${nc} credits to hit ${goal.toFixed(2)} CGPA.`;
}
function calcAttendance() {
    const p = parseFloat(document.getElementById('att_p').value) || 0, t = parseFloat(document.getElementById('att_t').value) || 0;
    if (t <= 0) return;
    const pct = (p / t) * 100;
    const out = document.getElementById('out_att');
    out.textContent = pct >= 75
        ? `Safe: ${pct.toFixed(1)}%. You can bunk up to ${Math.max(0, Math.floor(p / 0.75 - t))} classes.`
        : `Short: ${pct.toFixed(1)}%. Attend next ${Math.max(1, Math.ceil((0.75 * t - p) / 0.25))} classes continuously for 75%.`;
}
function genDriveLinks() {
    const v = document.getElementById('gd_in').value.trim();
    const m = v.match(/\/d\/([a-zA-Z0-9_-]+)/) || v.match(/[?&]id=([a-zA-Z0-9_-]+)/);
    const out = document.getElementById('gd_out');
    if (!m) { out.classList.add('hidden'); return; }
    document.getElementById('gd_dl').textContent = 'https://drive.google.com/uc?export=download&id=' + m[1];
    document.getElementById('gd_pv').textContent = 'https://drive.google.com/file/d/' + m[1] + '/preview';
    out.classList.remove('hidden');
}
calcCgpaPct(); calcTargetSgpa(); calcAttendance();
<?php if (in_array($active_tool, ['cgpa_pct', 'sgpa_cgpa', 'subject_sgpa', 'target', 'attendance', 'drive_tool'], true)): ?>
switchCalcTab('<?php echo $active_tool; ?>');
<?php endif; ?>
</script>

<?php require_once __DIR__ . '/common/bottom.php'; ?>
