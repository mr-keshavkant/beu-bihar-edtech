<?php
// /exams.php — Competitive Engineering Exams Hub (GATE & IES / ESE Prep Roadmap for BEU Students)
require_once __DIR__ . '/common/config.php';

$page_title = 'GATE & IES / ESE Prep';
require_once __DIR__ . '/common/header.php';

if (($app_vis['show_exams_section'] ?? '0') !== '1') {
    echo '<div class="w-full max-w-3xl mx-auto px-4 py-12 text-center space-y-4"><div class="glass-panel-strong rounded-3xl p-8 space-y-3"><i class="fas fa-graduation-cap text-3xl text-amber-400"></i><h1 class="text-lg font-black text-white">Competitive Exams Section Hidden</h1><p class="text-xs text-slate-400">This optional section is turned off in Admin Layout settings.</p><a href="index.php" class="inline-block btn-glow px-5 py-2.5 rounded-xl text-xs font-extrabold uppercase">Back to Dashboard</a></div></div>';
    require_once __DIR__ . '/common/bottom.php';
    exit;
}

$tab = trim($_GET['tab'] ?? 'gate');
if (!in_array($tab, ['gate', 'ese'], true)) $tab = 'gate';

$gate_tracks = [
    ['code' => 'CS / DA', 'title' => 'GATE Computer Science & Data Science', 'topics' => 'Engg Math, Digital Logic, COA, DSA, Algorithms, TOC, Compiler, OS, DBMS, CN + AI/ML (DA).', 'portal' => 'https://gate2026.iitr.ac.in/', 'nptel' => 'https://nptel.ac.in/'],
    ['code' => 'CE', 'title' => 'GATE Civil Engineering', 'topics' => 'Structural Mechanics, Geotechnical, Water Resources, Environmental, Transportation, Geomatics.', 'portal' => 'https://gate2026.iitr.ac.in/', 'nptel' => 'https://nptel.ac.in/'],
    ['code' => 'ME', 'title' => 'GATE Mechanical Engineering', 'topics' => 'Engineering Mechanics, SOM, TOM, Heat Transfer, Thermodynamics, Fluid Mechanics, Manufacturing.', 'portal' => 'https://gate2026.iitr.ac.in/', 'nptel' => 'https://nptel.ac.in/'],
    ['code' => 'EE / EC', 'title' => 'GATE Electrical & Electronics', 'topics' => 'Networks, Signals & Systems, Control Systems, Power Systems, Machines, Power Electronics, Analog/Digital.', 'portal' => 'https://gate2026.iitr.ac.in/', 'nptel' => 'https://nptel.ac.in/'],
];

$ese_tracks = [
    ['code' => 'Stage 1', 'title' => 'ESE Prelims (GS + Engineering Aptitude & Technical)', 'topics' => 'Paper I: General Studies & Engineering Aptitude (200 Marks) + Paper II: Branch Technical MCQ (300 Marks).', 'portal' => 'https://upsc.gov.in/examinations/active-exams', 'nptel' => 'https://nptel.ac.in/'],
    ['code' => 'Stage 2', 'title' => 'ESE Mains (Conventional Subjective Papers)', 'topics' => 'Two 3-hour Technical Conventional Papers (600 Marks) for CE, ME, EE, ECE streams.', 'portal' => 'https://upsc.gov.in/examinations/active-exams', 'nptel' => 'https://nptel.ac.in/'],
    ['code' => 'BPSC AE / JPSC', 'title' => 'Bihar State Engineering Services (BPSC AE / LRC)', 'topics' => 'BEU semester core subjects directly cover 75%+ of BPSC Assistant Engineer & State Technical exams.', 'portal' => 'https://bpsc.bihar.gov.in/', 'nptel' => 'organizers.php'],
];
?>

<div class="w-full max-w-5xl mx-auto px-3 sm:px-5 pt-4 pb-28 space-y-5 min-w-0">

    <div class="glass-panel-strong rounded-3xl p-5 sm:p-6">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <span class="px-3 py-1 rounded-full glass-pill text-[10px] font-extrabold uppercase tracking-wider text-amber-500 dark:text-amber-300 inline-block mb-1.5">
                    National Engineering Competitive Hub
                </span>
                <h1 class="text-xl sm:text-2xl font-black text-white">GATE 2026 &amp; UPSC IES / ESE</h1>
                <p class="text-xs text-slate-400 mt-1">Exam pattern, BEU-to-GATE subject mapping, NPTEL video resources &amp; official portals.</p>
            </div>
            <div class="flex gap-2 shrink-0">
                <a href="?tab=gate" class="px-4 py-2.5 rounded-2xl text-xs font-extrabold <?php echo $tab === 'gate' ? 'btn-glow' : 'glass-pill text-slate-300'; ?>">GATE Prep</a>
                <a href="?tab=ese" class="px-4 py-2.5 rounded-2xl text-xs font-extrabold <?php echo $tab === 'ese' ? 'btn-glow' : 'glass-pill text-slate-300'; ?>">IES / ESE</a>
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <?php foreach (($tab === 'gate' ? $gate_tracks : $ese_tracks) as $item): ?>
            <div class="glass-panel rounded-3xl p-5 flex flex-col justify-between gap-4">
                <div>
                    <span class="px-2.5 py-0.5 rounded-full bg-indigo-500/15 text-indigo-600 dark:text-cyan-300 text-[10px] font-black uppercase"><?php echo htmlspecialchars($item['code']); ?></span>
                    <h2 class="text-base font-extrabold text-white mt-2"><?php echo htmlspecialchars($item['title']); ?></h2>
                    <p class="text-xs sm:text-sm text-slate-400 mt-1.5 leading-relaxed"><?php echo htmlspecialchars($item['topics']); ?></p>
                </div>
                <div class="flex flex-wrap gap-2 pt-3 border-t border-white/10">
                    <a href="<?php echo htmlspecialchars($item['portal']); ?>" target="_blank" rel="noopener noreferrer" class="btn-glow px-4 py-2 rounded-xl text-xs font-extrabold uppercase">Official Portal</a>
                    <a href="organizers.php?doc_type=all" class="glass-pill px-4 py-2 rounded-xl text-xs font-bold text-slate-200">BEU Core PYQs</a>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</div>

<?php require_once __DIR__ . '/common/bottom.php'; ?>
