<?php
// /planner.php — BEU Smart Study Planner, Pomodoro Focus Timer & Exam Flashcards
require_once __DIR__ . '/common/config.php';
require_once __DIR__ . '/common/beu_data.php';

$page_title = 'Study Planner & Focus';
require_once __DIR__ . '/common/header.php';

$branches = get_beu_branches();
$disp_br = strtoupper(trim($_GET['branch'] ?? ($user_branch_hdr ?: 'CSE')));
if (!isset($branches[$disp_br])) $disp_br = 'CSE';
$disp_sem = max(1, min(8, intval($_GET['sem'] ?? ($user_sem_hdr ?: 1))));
$syl_cat = get_beu_syllabus_catalog();
$syl_subs = $syl_cat[$disp_br][$disp_sem] ?? [];
?>

<div class="w-full max-w-5xl mx-auto px-3 sm:px-5 pt-4 pb-24 space-y-5 min-w-0">
    <!-- Top Header -->
    <div class="glass-panel-strong rounded-3xl p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
            <span class="px-3 py-1 rounded-full bg-indigo-500/20 text-indigo-300 text-[10px] font-black uppercase tracking-widest inline-block mb-1">BEU Exam Readiness</span>
            <h1 class="text-lg sm:text-xl font-extrabold text-white">Smart Study Planner, Pomodoro &amp; Flashcards</h1>
            <p class="text-xs text-slate-300 mt-0.5"><?php echo htmlspecialchars($branches[$disp_br]['name']); ?> &bull; Semester <?php echo $disp_sem; ?></p>
        </div>
        <form method="GET" class="flex items-center gap-2 shrink-0">
            <select name="branch" onchange="this.form.submit()" class="glass-input rounded-xl px-2.5 py-2 text-xs font-extrabold">
                <?php foreach ($branches as $bk => $bm): ?>
                    <option value="<?php echo htmlspecialchars($bk); ?>" <?php echo $disp_br === $bk ? 'selected' : ''; ?>><?php echo htmlspecialchars($bm['short']); ?></option>
                <?php endforeach; ?>
            </select>
            <select name="sem" onchange="this.form.submit()" class="glass-input rounded-xl px-2.5 py-2 text-xs font-extrabold">
                <?php for ($s = 1; $s <= 8; $s++): ?><option value="<?php echo $s; ?>" <?php echo $disp_sem === $s ? 'selected' : ''; ?>>Sem <?php echo $s; ?></option><?php endfor; ?>
            </select>
        </form>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
        <!-- Left: Pomodoro Focus Timer & Daily Tasks -->
        <div class="lg:col-span-5 space-y-5">
            <div class="glass-panel-strong rounded-3xl p-5 text-center space-y-4">
                <div class="flex items-center justify-between">
                    <span class="text-[10px] font-black uppercase tracking-widest text-cyan-300"><i class="fas fa-stopwatch mr-1"></i> Focus Timer</span>
                    <span id="pomo_sessions_badge" class="px-2.5 py-0.5 rounded-full glass-pill text-[10px] font-black text-emerald-300">0 Sessions Today</span>
                </div>
                <div class="flex justify-center gap-1.5 text-[11px] font-extrabold">
                    <button type="button" onclick="setPomoPreset(25, 'Focus')" class="pomo-p btn-glow px-3 py-1 rounded-full">25m Focus</button>
                    <button type="button" onclick="setPomoPreset(50, 'Deep Work')" class="pomo-p glass-pill px-3 py-1 rounded-full">50m Deep</button>
                    <button type="button" onclick="setPomoPreset(5, 'Break')" class="pomo-p glass-pill px-3 py-1 rounded-full">5m Break</button>
                </div>
                <div class="py-2">
                    <div id="pomo_clock" class="text-5xl font-black font-mono tracking-tight text-white">25:00</div>
                    <p id="pomo_label" class="text-[11px] text-slate-400 uppercase font-bold tracking-widest mt-1">Focus Session Ready</p>
                </div>
                <div class="flex gap-2">
                    <button type="button" id="pomo_toggle_btn" onclick="togglePomo()" class="flex-1 btn-glow py-2.5 rounded-xl text-xs font-extrabold uppercase"><i class="fas fa-play mr-1"></i> Start</button>
                    <button type="button" onclick="resetPomo()" class="px-4 py-2.5 rounded-xl glass-pill text-xs font-extrabold uppercase">Reset</button>
                </div>
            </div>

            <!-- Daily Self-Study To-Do -->
            <div class="glass-panel rounded-3xl p-5 space-y-3">
                <h2 class="text-xs font-black uppercase tracking-widest text-amber-300"><i class="fas fa-check-square mr-1"></i> Today's Study Targets</h2>
                <form id="task_form" onsubmit="addStudyTask(event)" class="flex gap-2">
                    <input id="task_inp" type="text" required placeholder="e.g. Solve 2023 DSA PYQ Set A..." class="flex-1 glass-input rounded-xl px-3 py-2 text-xs">
                    <button type="submit" class="btn-glow px-3.5 rounded-xl text-xs font-extrabold uppercase">Add</button>
                </form>
                <div id="study_tasks_list" class="space-y-2 max-h-64 overflow-y-auto"></div>
            </div>
        </div>

        <!-- Right: Subject Backlog Tracker & Flashcards -->
        <div class="lg:col-span-7 space-y-5">
            <div class="glass-panel-strong rounded-3xl p-5 space-y-3">
                <div class="flex items-center justify-between">
                    <h2 class="text-xs font-black uppercase tracking-widest text-emerald-300"><i class="fas fa-layer-group mr-1"></i> Sem <?php echo $disp_sem; ?> Subject Mastery</h2>
                    <span id="mastery_pct_badge" class="text-xs font-black text-cyan-300">0% Ready</span>
                </div>
                <div class="w-full h-2 rounded-full bg-white/10 overflow-hidden">
                    <div id="mastery_bar" class="h-full bg-gradient-to-r from-cyan-400 to-emerald-400 transition-all" style="width:0%"></div>
                </div>
                <div class="space-y-2.5 pt-1">
                    <?php foreach ($syl_subs as $sub):
                        $scode = (string)($sub['code'] ?? $sub['name']);
                    ?>
                        <div class="glass-panel rounded-2xl p-3.5 flex flex-wrap items-center justify-between gap-2">
                            <div class="min-w-0 flex-1">
                                <span class="text-[10px] font-black text-cyan-300 uppercase"><?php echo htmlspecialchars($sub['code'] ?? ''); ?> &bull; <?php echo (int)($sub['credits'] ?? 4); ?> Credits</span>
                                <h3 class="text-xs font-extrabold text-white truncate"><?php echo htmlspecialchars($sub['name']); ?></h3>
                            </div>
                            <button type="button" data-sub-key="<?php echo htmlspecialchars($disp_br . '_' . $disp_sem . '_' . $scode); ?>" onclick="cycleSubState(this)" class="sub-state-btn px-3 py-1.5 rounded-xl glass-pill text-[10px] font-black uppercase shrink-0">
                                Pending
                            </button>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Interactive Quick Revision Flashcard -->
            <div class="glass-panel-strong rounded-3xl p-5 space-y-3">
                <div class="flex items-center justify-between">
                    <h2 class="text-xs font-black uppercase tracking-widest text-violet-300"><i class="fas fa-bolt mr-1"></i> Last-Night Exam Flashcards</h2>
                    <span id="fc_counter" class="text-[10px] font-mono text-slate-400">1 / 6</span>
                </div>
                <div id="flashcard_box" onclick="flipFlashcard()" class="cursor-pointer rounded-2xl bg-gradient-to-br from-indigo-950/80 to-slate-900/90 border border-indigo-400/30 p-6 min-h-[140px] flex flex-col items-center justify-center text-center transition hover:border-cyan-400/50 select-none">
                    <span id="fc_side_lbl" class="text-[9px] font-black uppercase tracking-widest text-cyan-300 mb-2">Tap Card to Reveal Answer</span>
                    <p id="fc_text" class="text-sm font-extrabold text-white leading-relaxed"></p>
                </div>
                <div class="flex justify-between gap-2">
                    <button type="button" onclick="moveFlashcard(-1)" class="glass-pill px-4 py-2 rounded-xl text-xs font-extrabold">&larr; Prev</button>
                    <button type="button" onclick="flipFlashcard()" class="btn-glow px-5 py-2 rounded-xl text-xs font-extrabold uppercase">Flip Card</button>
                    <button type="button" onclick="moveFlashcard(1)" class="glass-pill px-4 py-2 rounded-xl text-xs font-extrabold">Next &rarr;</button>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
const PLAN_UID = <?php echo intval($user_id ?? 0); ?>;
const TASKS_KEY = 'beu_tasks_u' + PLAN_UID;
const SUB_KEY = 'beu_sub_mastery_u' + PLAN_UID;
const POMO_KEY = 'beu_pomo_today_u' + PLAN_UID;

let pomoMinutes = 25, pomoSec = 25 * 60, pomoTimer = null, pomoMode = 'Focus';
function renderPomoClock() {
    const m = String(Math.floor(pomoSec / 60)).padStart(2, '0');
    const s = String(pomoSec % 60).padStart(2, '0');
    document.getElementById('pomo_clock').textContent = m + ':' + s;
}
function setPomoPreset(mins, lbl) {
    if (pomoTimer) togglePomo();
    pomoMinutes = mins; pomoMode = lbl; pomoSec = mins * 60;
    document.getElementById('pomo_label').textContent = lbl + ' Session Ready';
    renderPomoClock();
}
function togglePomo() {
    const btn = document.getElementById('pomo_toggle_btn');
    if (pomoTimer) {
        clearInterval(pomoTimer); pomoTimer = null;
        btn.innerHTML = '<i class="fas fa-play mr-1"></i> Resume';
        return;
    }
    btn.innerHTML = '<i class="fas fa-pause mr-1"></i> Pause';
    document.getElementById('pomo_label').textContent = pomoMode + ' In Progress...';
    pomoTimer = setInterval(() => {
        pomoSec--;
        renderPomoClock();
        if (pomoSec <= 0) {
            clearInterval(pomoTimer); pomoTimer = null;
            btn.innerHTML = '<i class="fas fa-play mr-1"></i> Start';
            if (pomoMode !== 'Break') bumpPomoCount();
            if (window.showToast) showToast(pomoMode + ' session completed!');
            pomoSec = pomoMinutes * 60;
            renderPomoClock();
        }
    }, 1000);
}
function resetPomo() {
    if (pomoTimer) { clearInterval(pomoTimer); pomoTimer = null; }
    document.getElementById('pomo_toggle_btn').innerHTML = '<i class="fas fa-play mr-1"></i> Start';
    pomoSec = pomoMinutes * 60;
    document.getElementById('pomo_label').textContent = pomoMode + ' Session Ready';
    renderPomoClock();
}
function bumpPomoCount() {
    const today = new Date().toISOString().slice(0, 10);
    let data = { date: today, count: 0 };
    try { const raw = JSON.parse(localStorage.getItem(POMO_KEY) || 'null'); if (raw && raw.date === today) data = raw; } catch {}
    data.count++;
    localStorage.setItem(POMO_KEY, JSON.stringify(data));
    document.getElementById('pomo_sessions_badge').textContent = data.count + ' Sessions Today';
}

function loadTasks() {
    let list = [];
    try { list = JSON.parse(localStorage.getItem(TASKS_KEY) || '[]'); } catch {}
    const box = document.getElementById('study_tasks_list');
    if (!list.length) { box.innerHTML = '<p class="text-[11px] text-slate-400 text-center py-4">Add your daily BEU goal above.</p>'; return; }
    box.innerHTML = list.map((t, i) => `
        <div class="glass-panel rounded-xl p-2.5 flex items-center justify-between gap-2">
            <label class="flex items-center gap-2 text-xs font-bold cursor-pointer min-w-0 flex-1 ${t.done ? 'line-through text-slate-400' : 'text-white'}">
                <input type="checkbox" ${t.done ? 'checked' : ''} onchange="toggleTask(${i})" class="accent-cyan-400">
                <span class="truncate">${t.text.replace(/</g,'&lt;')}</span>
            </label>
            <button type="button" onclick="delTask(${i})" class="text-rose-400 text-xs px-1.5"><i class="fas fa-times"></i></button>
        </div>`).join('');
}
function addStudyTask(e) {
    e.preventDefault();
    const inp = document.getElementById('task_inp');
    const txt = (inp.value || '').trim();
    if (!txt) return;
    let list = [];
    try { list = JSON.parse(localStorage.getItem(TASKS_KEY) || '[]'); } catch {}
    list.unshift({ text: txt, done: false });
    localStorage.setItem(TASKS_KEY, JSON.stringify(list.slice(0, 30)));
    inp.value = '';
    loadTasks();
}
function toggleTask(i) {
    let list = JSON.parse(localStorage.getItem(TASKS_KEY) || '[]');
    if (list[i]) list[i].done = !list[i].done;
    localStorage.setItem(TASKS_KEY, JSON.stringify(list));
    loadTasks();
}
function delTask(i) {
    let list = JSON.parse(localStorage.getItem(TASKS_KEY) || '[]');
    list.splice(i, 1);
    localStorage.setItem(TASKS_KEY, JSON.stringify(list));
    loadTasks();
}

const STATES = ['Pending', 'Studying', 'Revised'];
function loadSubMastery() {
    let map = {};
    try { map = JSON.parse(localStorage.getItem(SUB_KEY) || '{}'); } catch {}
    const btns = document.querySelectorAll('.sub-state-btn');
    let rev = 0;
    btns.forEach(b => {
        const st = map[b.getAttribute('data-sub-key')] || 'Pending';
        applyBtnState(b, st);
        if (st === 'Revised') rev++;
        else if (st === 'Studying') rev += 0.5;
    });
    const pct = btns.length ? Math.round((rev / btns.length) * 100) : 0;
    document.getElementById('mastery_pct_badge').textContent = pct + '% Ready';
    document.getElementById('mastery_bar').style.width = pct + '%';
}
function applyBtnState(btn, st) {
    btn.textContent = st;
    btn.className = 'sub-state-btn px-3 py-1.5 rounded-xl text-[10px] font-black uppercase shrink-0 ' + (
        st === 'Revised' ? 'bg-emerald-500/20 text-emerald-300 border border-emerald-400/35' :
        (st === 'Studying' ? 'bg-amber-500/20 text-amber-300 border border-amber-400/35' : 'glass-pill text-slate-300')
    );
}
function cycleSubState(btn) {
    const key = btn.getAttribute('data-sub-key');
    let map = {};
    try { map = JSON.parse(localStorage.getItem(SUB_KEY) || '{}'); } catch {}
    const cur = map[key] || 'Pending';
    map[key] = STATES[(STATES.indexOf(cur) + 1) % STATES.length];
    localStorage.setItem(SUB_KEY, JSON.stringify(map));
    loadSubMastery();
}

const FLASHCARDS = [
    { q: 'BEU Official CGPA to Percentage Formula?', a: 'Percentage = (CGPA - 0.75) × 10 (7.5 CGPA = 67.5% / First Class with Distinction threshold at 7.5+ CGPA).' },
    { q: 'Minimum Attendance Required for BEU End-Sem Exams?', a: '75% mandatory attendance in lectures & labs per semester.' },
    { q: 'Quick Sort Average vs Worst-Case Complexity?', a: 'Average: O(n log n) | Worst-case: O(n²) when pivot is smallest/largest element cleanly mitigated by randomized pivot.' },
    { q: 'Difference between BCNF and 3NF in DBMS?', a: 'In BCNF, for every non-trivial FD X -> Y, X MUST be a super key. 3NF also allows Y to be a prime attribute.' },
    { q: 'First Law of Thermodynamics for Closed System?', a: 'δQ = dU + δW (Cyclic integral: ∮δQ = ∮δW).' },
    { q: 'Thevenin vs Norton Equivalent Circuit?', a: 'Thevenin = Vth in series with Rth | Norton = In (= Vth/Rth) in parallel with Rth.' }
];
let fcIdx = 0, fcFlipped = false;
function renderFlashcard() {
    const c = FLASHCARDS[fcIdx];
    document.getElementById('fc_counter').textContent = (fcIdx + 1) + ' / ' + FLASHCARDS.length;
    document.getElementById('fc_side_lbl').textContent = fcFlipped ? 'Answer (Tap to Flip Back)' : 'Question (Tap Card to Reveal Answer)';
    document.getElementById('fc_text').textContent = fcFlipped ? c.a : c.q;
}
function flipFlashcard() { fcFlipped = !fcFlipped; renderFlashcard(); }
function moveFlashcard(d) { fcIdx = (fcIdx + d + FLASHCARDS.length) % FLASHCARDS.length; fcFlipped = false; renderFlashcard(); }

document.addEventListener('DOMContentLoaded', () => {
    const today = new Date().toISOString().slice(0, 10);
    try { const raw = JSON.parse(localStorage.getItem(POMO_KEY) || 'null'); if (raw && raw.date === today) document.getElementById('pomo_sessions_badge').textContent = raw.count + ' Sessions Today'; } catch {}
    loadTasks(); loadSubMastery(); renderFlashcard();
});
</script>

<?php require_once __DIR__ . '/common/bottom.php'; ?>
