<?php
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'HEAD') {
    http_response_code(200);
    exit;
}
require_once __DIR__ . '/common/config.php';
require_once __DIR__ . '/common/beu_data.php';

$page_title = 'Dashboard';
require_once __DIR__ . '/common/header.php';

$branches = get_beu_branches();

$disp_br = strtoupper(trim($_GET['branch'] ?? ($user_branch_hdr ?: 'CSE')));
if (!isset($branches[$disp_br])) $disp_br = 'CSE';
$disp_sem = max(1, min(8, intval($_GET['sem'] ?? ($user_sem_hdr ?: 1))));
$active_meta = $branches[$disp_br];

$cnt_pyq = 0; $cnt_org = 0; $cnt_notes = 0; $cnt_books = 0; $online_now = 1;
try {
    if ($disp_sem <= 2) {
        $st = $db->prepare("SELECT doc_category, COUNT(*) as c FROM organizers_db WHERE semester = ? AND (branch = ? OR branch IN ('CSE', 'EE')) GROUP BY doc_category");
        $st->execute([$disp_sem, $disp_br]);
    } else {
        $st = $db->prepare("SELECT doc_category, COUNT(*) as c FROM organizers_db WHERE semester = ? AND branch = ? GROUP BY doc_category");
        $st->execute([$disp_sem, $disp_br]);
    }
    foreach ($st->fetchAll() as $r) {
        if ($r['doc_category'] === 'pyq') $cnt_pyq = (int)$r['c'];
        elseif ($r['doc_category'] === 'organizer') $cnt_org = (int)$r['c'];
        elseif ($r['doc_category'] === 'notes') $cnt_notes = (int)$r['c'];
        elseif ($r['doc_category'] === 'book') $cnt_books = (int)$r['c'];
    }
    $cutoff = time() - 150;
    $online_now = max(1, (int)$db->query("SELECT COUNT(*) FROM users WHERE last_seen_at >= $cutoff")->fetchColumn());
} catch (Exception $e) {}

$continue_course = null;
$continue_progress = ['percent' => 0];
$enrolled_ids = [];
$featured_courses = [];

if (!empty($user_id)) {
    try {
        $estmt = $db->prepare("SELECT course_id FROM orders WHERE user_id = ? AND status = 'success'");
        $estmt->execute([$user_id]);
        $enrolled_ids = array_map('intval', $estmt->fetchAll(PDO::FETCH_COLUMN));

        $cstmt = $db->prepare("
            SELECT c.*
            FROM orders o
            JOIN courses c ON c.id = o.course_id
            WHERE o.user_id = ? AND o.status = 'success' AND " . beu_course_visibility_sql($db, 'c') . "
            ORDER BY o.id DESC LIMIT 1
        ");
        $cstmt->execute([$user_id]);
        $continue_course = $cstmt->fetch();
        if ($continue_course) {
            $continue_progress = get_course_progress($db, (int)$user_id, (int)$continue_course['id']);
        }
    } catch (Exception $e) {}
}

try {
    $featured_courses = $db->query("
        SELECT * FROM courses
        WHERE title NOT LIKE '%Study Hub & PYQ Pack%' AND " . beu_course_visibility_sql($db) . "
        ORDER BY price DESC, id DESC
        LIMIT 4
    ")->fetchAll();
} catch (Exception $e) {}
?>

<div class="w-full max-w-5xl mx-auto px-4 sm:px-6 pt-5 pb-28 space-y-6 min-w-0">

    <!-- 1. Spacious Hero Greeting + Search -->
    <div class="glass-panel-strong rounded-3xl p-5 sm:p-7 space-y-5 relative overflow-hidden">
        <div class="absolute -right-12 -top-12 w-48 h-48 rounded-full bg-gradient-to-br <?php echo htmlspecialchars($active_meta['color']); ?> opacity-20 blur-3xl pointer-events-none"></div>
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 relative z-10">
            <div class="min-w-0">
                <span class="text-xs font-extrabold uppercase tracking-wider text-cyan-300">
                    BEU Patna &bull; <?php echo htmlspecialchars($active_meta['short']); ?> Semester <?php echo $disp_sem; ?>
                </span>
                <h1 class="text-xl sm:text-2xl font-extrabold text-white tracking-tight mt-1">
                    Hi <?php echo htmlspecialchars(explode(' ', $user_name)[0]); ?>, Ready to Study?
                </h1>
            </div>
            <form method="GET" class="flex items-center gap-2 shrink-0">
                <select name="branch" onchange="this.form.submit()" class="glass-input rounded-2xl px-3.5 py-2.5 text-xs sm:text-sm font-extrabold">
                    <?php foreach ($branches as $bk => $bm): ?>
                        <option value="<?php echo htmlspecialchars($bk); ?>" <?php echo $disp_br === $bk ? 'selected' : ''; ?>><?php echo htmlspecialchars($bm['short']); ?></option>
                    <?php endforeach; ?>
                </select>
                <select name="sem" onchange="this.form.submit()" class="glass-input rounded-2xl px-3.5 py-2.5 text-xs sm:text-sm font-extrabold">
                    <?php for ($s = 1; $s <= 8; $s++): ?>
                        <option value="<?php echo $s; ?>" <?php echo $disp_sem === $s ? 'selected' : ''; ?>>Sem <?php echo $s; ?></option>
                    <?php endfor; ?>
                </select>
            </form>
        </div>

        <form action="organizers.php" method="GET" class="relative z-10 flex gap-2">
            <input type="hidden" name="doc_type" value="all">
            <div class="relative flex-1 min-w-0">
                <i class="fas fa-search absolute left-4 top-1/2 -translate-y-1/2 text-slate-400 text-sm"></i>
                <input type="text" name="q" placeholder="Search PYQ, Organizer, Notes or Subject..."
                       class="w-full glass-input rounded-2xl pl-11 pr-4 py-3.5 text-sm font-medium">
            </div>
            <button type="submit" class="btn-glow px-5 sm:px-6 rounded-2xl text-xs sm:text-sm font-extrabold uppercase tracking-wider shrink-0">
                Search
            </button>
        </form>
    </div>

    <!-- 2. BEU Connect Spotlight (Main Campus Community Hub) -->
    <a href="chat.php" class="block glass-panel rounded-3xl p-5 border border-emerald-400/35 bg-gradient-to-r from-emerald-500/15 via-teal-500/10 to-cyan-500/15 hover:border-emerald-400/60 transition shadow-lg">
        <div class="flex items-center justify-between gap-4">
            <div class="flex items-center gap-4 min-w-0">
                <div class="w-13 h-13 w-[52px] h-[52px] rounded-2xl bg-gradient-to-br from-emerald-500 to-teal-600 flex items-center justify-center text-white keep-white text-2xl shrink-0 shadow-md">
                    <i class="fas fa-comments"></i>
                </div>
                <div class="min-w-0">
                    <div class="flex items-center gap-2 flex-wrap">
                        <h2 class="text-base sm:text-lg font-black text-white">BEU Connect</h2>
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-emerald-500/20 text-emerald-300 text-[11px] font-extrabold">
                            <span class="w-2 h-2 rounded-full bg-emerald-400 animate-pulse"></span>
                            <?php echo $online_now; ?> Online
                        </span>
                    </div>
                    <p class="text-xs sm:text-sm text-slate-300 truncate mt-0.5">Branch Groups, Senior DMs &amp; Live Doubt Chat</p>
                </div>
            </div>
            <span class="px-4 py-2.5 rounded-2xl bg-emerald-500 hover:bg-emerald-400 text-white keep-white text-xs font-extrabold uppercase tracking-wider shrink-0 shadow">Open Chat</span>
        </div>
    </a>

    <!-- 3. Continue Learning (when actively enrolled) -->
    <?php if ($continue_course): ?>
    <a href="watch.php?course_id=<?php echo (int)$continue_course['id']; ?>" class="block glass-panel rounded-3xl p-5 hover:border-cyan-400/45 transition">
        <div class="flex items-center justify-between gap-4">
            <div class="flex items-center gap-4 min-w-0">
                <div class="w-12 h-12 rounded-2xl bg-gradient-to-br from-cyan-500 to-indigo-600 flex items-center justify-center text-white keep-white text-lg shrink-0 shadow">
                    <i class="fas fa-play"></i>
                </div>
                <div class="min-w-0">
                    <span class="text-xs font-extrabold uppercase tracking-wider text-emerald-300">Continue Learning &bull; <?php echo intval($continue_progress['percent']); ?>% Complete</span>
                    <h2 class="text-base font-extrabold text-white truncate mt-0.5"><?php echo htmlspecialchars($continue_course['title']); ?></h2>
                </div>
            </div>
            <span class="btn-glow px-5 py-2.5 rounded-2xl text-xs font-extrabold uppercase shrink-0">Resume</span>
        </div>
    </a>
    <?php endif; ?>

    <!-- 3. Big 4 Core Academic Pillars (Large Readable Touch Cards) -->
    <div class="space-y-3">
        <div class="flex items-center justify-between px-1">
            <h2 class="text-sm font-extrabold uppercase tracking-wider text-slate-300">
                <?php echo htmlspecialchars($active_meta['short']); ?> &bull; Sem <?php echo $disp_sem; ?> Essentials
            </h2>
            <a href="syllabus.php?mode=official_pdfs" class="text-xs font-bold text-cyan-300 hover:underline">All 34 Branches &rarr;</a>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <a href="syllabus.php?branch=<?php echo urlencode($disp_br); ?>&sem=<?php echo $disp_sem; ?>" class="glass-panel rounded-3xl p-5 hover:border-violet-400/45 transition flex items-center gap-4">
                <div class="w-14 h-14 rounded-2xl bg-violet-500/20 text-violet-300 flex items-center justify-center text-2xl shrink-0">
                    <i class="fas fa-book-open"></i>
                </div>
                <div class="min-w-0">
                    <h3 class="text-base font-extrabold text-white">BEU Syllabus</h3>
                    <p class="text-xs sm:text-sm text-slate-400 mt-0.5">All 34 Branches &bull; Official PDFs &amp; Units</p>
                </div>
            </a>

            <a href="organizers.php?doc_type=all&branch=<?php echo urlencode($disp_br); ?>&sem=<?php echo $disp_sem; ?>" class="glass-panel rounded-3xl p-5 hover:border-amber-400/45 transition flex items-center gap-4">
                <div class="w-14 h-14 rounded-2xl bg-amber-500/20 text-amber-300 flex items-center justify-center text-2xl shrink-0">
                    <i class="fas fa-file-invoice"></i>
                </div>
                <div class="min-w-0">
                    <h3 class="text-base font-extrabold text-white">PYQs &amp; Organizers</h3>
                    <p class="text-xs sm:text-sm text-slate-400 mt-0.5"><?php echo ($cnt_pyq + $cnt_org); ?> Exam Papers &amp; Solved Banks</p>
                </div>
            </a>

            <a href="notes.php?doc_type=notes&branch=<?php echo urlencode($disp_br); ?>&sem=<?php echo $disp_sem; ?>" class="glass-panel rounded-3xl p-5 hover:border-emerald-400/45 transition flex items-center gap-4">
                <div class="w-14 h-14 rounded-2xl bg-emerald-500/20 text-emerald-300 flex items-center justify-center text-2xl shrink-0">
                    <i class="fas fa-sticky-note"></i>
                </div>
                <div class="min-w-0">
                    <h3 class="text-base font-extrabold text-white">Notes &amp; Books</h3>
                    <p class="text-xs sm:text-sm text-slate-400 mt-0.5"><?php echo ($cnt_notes + $cnt_books); ?> Handwritten Notes &amp; Guides</p>
                </div>
            </a>

            <a href="vault.php" class="glass-panel rounded-3xl p-5 hover:border-cyan-400/45 transition flex items-center gap-4">
                <div class="w-14 h-14 rounded-2xl bg-cyan-500/20 text-cyan-300 flex items-center justify-center text-2xl shrink-0">
                    <i class="fas fa-shield-alt"></i>
                </div>
                <div class="min-w-0">
                    <div class="flex items-center gap-2">
                        <h3 class="text-base font-extrabold text-white">Offline Vault</h3>
                        <span id="home_vault_badge" class="px-2 py-0.5 rounded-full bg-emerald-500/20 text-emerald-300 text-[10px] font-black uppercase">AES-256</span>
                    </div>
                    <p id="home_vault_sub" class="text-xs sm:text-sm text-slate-400 mt-0.5">Encrypted Videos &amp; PDFs Inside App</p>
                </div>
            </a>
        </div>
    </div>

    <!-- 4. Featured Courses (Spacious Cards) -->
    <?php if (!empty($featured_courses)): ?>
    <div class="space-y-3">
        <div class="flex items-center justify-between px-1">
            <h2 class="text-sm font-extrabold uppercase tracking-wider text-slate-300">Video Courses &amp; Batches</h2>
            <a href="course.php" class="text-xs font-bold text-cyan-300 hover:underline">View All &rarr;</a>
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <?php foreach ($featured_courses as $c):
                $cid = (int)$c['id'];
                $price = (float)($c['price'] ?? 0);
                $isEnrolled = in_array($cid, $enrolled_ids, true);
                $img = trim($c['image'] ?? '');
            ?>
                <div class="glass-panel rounded-3xl overflow-hidden flex flex-col justify-between hover:border-cyan-400/40 transition">
                    <a href="course_detail.php?id=<?php echo $cid; ?>" class="block">
                        <div class="h-36 bg-slate-900/60 relative overflow-hidden">
                            <?php if ($img !== '' && file_exists(__DIR__ . '/uploads/' . $img)): ?>
                                <img src="uploads/<?php echo htmlspecialchars($img); ?>" alt="" class="w-full h-full object-cover">
                            <?php else: ?>
                                <div class="w-full h-full bg-gradient-to-br from-cyan-500/25 via-indigo-600/30 to-violet-700/35 flex items-center justify-center">
                                    <i class="fas fa-graduation-cap text-4xl text-cyan-300/75"></i>
                                </div>
                            <?php endif; ?>
                            <span class="absolute top-3 left-3 px-3 py-1 rounded-full glass-panel-strong text-[11px] font-extrabold uppercase text-cyan-300">
                                <?php echo htmlspecialchars($c['category'] ?? 'BEU'); ?>
                            </span>
                        </div>
                        <div class="p-4">
                            <h3 class="text-base font-extrabold text-white line-clamp-2 leading-snug"><?php echo htmlspecialchars($c['title']); ?></h3>
                        </div>
                    </a>
                    <div class="px-4 pb-4 pt-3 flex items-center justify-between border-t border-white/10">
                        <span class="text-base font-black text-white"><?php echo $price <= 0 ? 'FREE' : '₹' . number_format($price); ?></span>
                        <?php if ($isEnrolled): ?>
                            <a href="watch.php?course_id=<?php echo $cid; ?>" class="px-4 py-2 rounded-xl bg-emerald-500/20 text-emerald-300 text-xs font-extrabold uppercase">Open</a>
                        <?php else: ?>
                            <a href="buy.php?course_id=<?php echo $cid; ?>" class="btn-glow px-5 py-2 rounded-xl text-xs font-extrabold uppercase"><?php echo $price <= 0 ? 'Enroll Free' : 'Unlock'; ?></a>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>

    <!-- 5. Clean Campus Utilities (Notices, Results & Planner) -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <a href="notices.php" class="glass-panel rounded-3xl p-4 sm:p-5 flex items-center justify-between gap-3 hover:border-rose-400/45 transition">
            <div class="flex items-center gap-3.5 min-w-0">
                <div class="w-11 h-11 rounded-2xl bg-rose-500/20 text-rose-300 flex items-center justify-center text-lg shrink-0">
                    <i class="fas fa-bullhorn"></i>
                </div>
                <div class="min-w-0">
                    <h3 class="text-sm font-extrabold text-white">BEU Notices</h3>
                    <p class="text-xs text-slate-400 truncate">Exams &amp; Holidays</p>
                </div>
            </div>
            <i class="fas fa-chevron-right text-slate-400 text-xs"></i>
        </a>

        <a href="results.php" class="glass-panel rounded-3xl p-4 sm:p-5 flex items-center justify-between gap-3 hover:border-amber-400/45 transition">
            <div class="flex items-center gap-3.5 min-w-0">
                <div class="w-11 h-11 rounded-2xl bg-amber-500/20 text-amber-300 flex items-center justify-center text-lg shrink-0">
                    <i class="fas fa-calculator"></i>
                </div>
                <div class="min-w-0">
                    <h3 class="text-sm font-extrabold text-white">CGPA &amp; Results</h3>
                    <p class="text-xs text-slate-400 truncate">6 Calculators + Portal</p>
                </div>
            </div>
            <i class="fas fa-chevron-right text-slate-400 text-xs"></i>
        </a>

        <a href="planner.php" class="glass-panel rounded-3xl p-4 sm:p-5 flex items-center justify-between gap-3 hover:border-indigo-400/45 transition">
            <div class="flex items-center gap-3.5 min-w-0">
                <div class="w-11 h-11 rounded-2xl bg-indigo-500/20 text-indigo-300 flex items-center justify-center text-lg shrink-0">
                    <i class="fas fa-stopwatch"></i>
                </div>
                <div class="min-w-0">
                    <h3 class="text-sm font-extrabold text-white">Study Planner</h3>
                    <p class="text-xs text-slate-400 truncate">Pomodoro + Flashcards</p>
                </div>
            </div>
            <i class="fas fa-chevron-right text-slate-400 text-xs"></i>
        </a>
    </div>
</div>

<script src="assets/beu_vault.js?v=1"></script>
<script>
document.addEventListener('DOMContentLoaded', async () => {
    if (window.BeuVault && window.BeuVault.isSupported()) {
        try {
            const st = await window.BeuVault.getVaultStats(<?php echo intval($user_id ?? 0); ?>);
            const b = document.getElementById('home_vault_badge');
            const s = document.getElementById('home_vault_sub');
            if (b && st.count > 0) b.textContent = st.count + ' Saved (' + st.vault_mb + ' MB)';
            if (s && st.count > 0) s.textContent = st.videos + ' Videos \u2022 ' + st.pdfs + ' PDFs Encrypted';
        } catch (e) {}
    }
});
</script>

<?php require_once __DIR__ . '/common/bottom.php'; ?>
