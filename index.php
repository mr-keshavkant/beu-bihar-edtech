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

// Quick Branch & Semester switcher override for dashboard exploration
$disp_br = strtoupper(trim($_GET['branch'] ?? ($user_branch_hdr ?: 'CSE')));
if (!isset($branches[$disp_br])) $disp_br = 'CSE';
$disp_sem = max(1, min(8, intval($_GET['sem'] ?? ($user_sem_hdr ?: 1))));
$active_meta = $branches[$disp_br];

// Live resource counts for active Branch x Sem (strictly separated!)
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

// Personalized Continue Learning + Clean Featured Video Courses (NO spam Study Hub rows)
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
        LIMIT 6
    ")->fetchAll();
} catch (Exception $e) {}
?>

<div class="w-full max-w-5xl mx-auto px-3 sm:px-5 pt-4 pb-24 space-y-5 min-w-0">

    <!-- Clean Hero Search + Branch & Semester Context -->
    <div class="glass-panel-strong rounded-3xl p-4 sm:p-6 space-y-4 relative overflow-hidden">
        <div class="absolute -right-12 -top-12 w-40 h-40 rounded-full bg-gradient-to-br <?php echo htmlspecialchars($active_meta['color']); ?> opacity-20 blur-3xl pointer-events-none"></div>
        <div class="flex flex-wrap items-center justify-between gap-3 relative z-10 min-w-0">
            <div class="min-w-0">
                <span class="text-[10px] font-extrabold uppercase tracking-widest text-cyan-300">
                    BEU Patna &bull; <?php echo htmlspecialchars($active_meta['short']); ?> Semester <?php echo $disp_sem; ?>
                </span>
                <h1 class="text-lg sm:text-xl font-extrabold text-white tracking-tight mt-0.5 truncate">
                    Hello, <?php echo htmlspecialchars(explode(' ', $user_name)[0]); ?> — Everything You Need in 1 Tap
                </h1>
            </div>
            <form method="GET" class="flex items-center gap-1.5 shrink-0">
                <select name="branch" onchange="this.form.submit()" class="glass-input rounded-xl px-2.5 py-1.5 text-xs font-extrabold">
                    <?php foreach ($branches as $bk => $bm): ?>
                        <option value="<?php echo htmlspecialchars($bk); ?>" <?php echo $disp_br === $bk ? 'selected' : ''; ?>><?php echo htmlspecialchars($bm['short']); ?></option>
                    <?php endforeach; ?>
                </select>
                <select name="sem" onchange="this.form.submit()" class="glass-input rounded-xl px-2.5 py-1.5 text-xs font-extrabold">
                    <?php for ($s = 1; $s <= 8; $s++): ?>
                        <option value="<?php echo $s; ?>" <?php echo $disp_sem === $s ? 'selected' : ''; ?>>Sem <?php echo $s; ?></option>
                    <?php endfor; ?>
                </select>
            </form>
        </div>

        <form action="organizers.php" method="GET" class="relative z-10">
            <i class="fas fa-search absolute left-4 top-1/2 -translate-y-1/2 text-slate-400 text-xs"></i>
            <input type="hidden" name="doc_type" value="all">
            <input type="text" name="q" placeholder="Search PYQ, Organizer, Notes, Subject (e.g. DSA, Thermodynamics, 100304)..."
                   class="w-full glass-input rounded-2xl pl-10 pr-24 py-3 text-xs font-medium">
            <button type="submit" class="absolute right-1.5 top-1/2 -translate-y-1/2 btn-glow px-4 py-1.5 rounded-xl text-[10px] font-extrabold uppercase tracking-wider">
                Find PDF
            </button>
        </form>
    </div>

    <!-- Continue Studying (only when actively enrolled) -->
    <?php if ($continue_course): ?>
    <a href="watch.php?course_id=<?php echo (int)$continue_course['id']; ?>" class="block glass-panel rounded-3xl p-4 hover:border-cyan-400/40 transition group">
        <div class="flex items-center justify-between gap-3">
            <div class="flex items-center gap-3 min-w-0">
                <div class="w-11 h-11 rounded-2xl bg-gradient-to-br from-cyan-500 to-indigo-600 flex items-center justify-center text-white keep-white shrink-0 shadow">
                    <i class="fas fa-play"></i>
                </div>
                <div class="min-w-0">
                    <span class="text-[10px] font-extrabold uppercase tracking-widest text-emerald-300">Continue Learning &bull; <?php echo intval($continue_progress['percent']); ?>%</span>
                    <h2 class="text-sm font-extrabold text-white truncate"><?php echo htmlspecialchars($continue_course['title']); ?></h2>
                </div>
            </div>
            <span class="btn-glow px-3.5 py-2 rounded-xl text-[10px] font-extrabold uppercase shrink-0">Resume</span>
        </div>
    </a>
    <?php endif; ?>

    <!-- Clean 4-Pillar Academic Hub (Strictly Separated Categories for Selected Branch x Sem) -->
    <div class="space-y-2.5">
        <div class="flex items-center justify-between px-1">
            <h2 class="text-xs font-extrabold uppercase tracking-widest text-slate-300">
                <?php echo htmlspecialchars($active_meta['short']); ?> &bull; Sem <?php echo $disp_sem; ?> Library<?php echo $disp_sem <= 2 ? ' (Includes 1st Yr Common)' : ''; ?>
            </h2>
            <a href="syllabus.php?mode=official_pdfs" class="text-[11px] font-bold text-cyan-300 hover:underline">All 34 Branches <i class="fas fa-chevron-right text-[9px]"></i></a>
        </div>

        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
            <a href="syllabus.php?branch=<?php echo urlencode($disp_br); ?>&sem=<?php echo $disp_sem; ?>" class="glass-panel rounded-2xl p-4 hover:border-violet-400/45 transition space-y-2">
                <div class="w-10 h-10 rounded-xl bg-violet-500/20 text-violet-300 flex items-center justify-center text-base">
                    <i class="fas fa-book-open"></i>
                </div>
                <div>
                    <h3 class="text-xs sm:text-sm font-extrabold text-white">BEU Syllabus</h3>
                    <p class="text-[11px] text-slate-400">AKU &amp; NEP 3-Era Units</p>
                </div>
            </a>

            <a href="organizers.php?doc_type=pyq&branch=<?php echo urlencode($disp_br); ?>&sem=<?php echo $disp_sem; ?>" class="glass-panel rounded-2xl p-4 hover:border-indigo-400/45 transition space-y-2">
                <div class="w-10 h-10 rounded-xl bg-indigo-500/20 text-indigo-300 flex items-center justify-center text-base">
                    <i class="fas fa-file-alt"></i>
                </div>
                <div>
                    <h3 class="text-xs sm:text-sm font-extrabold text-white">PYQ Papers</h3>
                    <p class="text-[11px] text-slate-400"><?php echo $cnt_pyq; ?> Past Question PDFs</p>
                </div>
            </a>

            <a href="organizers.php?doc_type=organizer&branch=<?php echo urlencode($disp_br); ?>&sem=<?php echo $disp_sem; ?>" class="glass-panel rounded-2xl p-4 hover:border-amber-400/45 transition space-y-2">
                <div class="w-10 h-10 rounded-xl bg-amber-500/20 text-amber-300 flex items-center justify-center text-base">
                    <i class="fas fa-check-double"></i>
                </div>
                <div>
                    <h3 class="text-xs sm:text-sm font-extrabold text-white">Organizers</h3>
                    <p class="text-[11px] text-slate-400"><?php echo $cnt_org; ?> Solved Banks</p>
                </div>
            </a>

            <a href="notes.php?doc_type=notes&branch=<?php echo urlencode($disp_br); ?>&sem=<?php echo $disp_sem; ?>" class="glass-panel rounded-2xl p-4 hover:border-emerald-400/45 transition space-y-2">
                <div class="w-10 h-10 rounded-xl bg-emerald-500/20 text-emerald-300 flex items-center justify-center text-base">
                    <i class="fas fa-sticky-note"></i>
                </div>
                <div>
                    <h3 class="text-xs sm:text-sm font-extrabold text-white">Notes &amp; Books</h3>
                    <p class="text-[11px] text-slate-400"><?php echo ($cnt_notes + $cnt_books); ?> Handwritten &amp; Texts</p>
                </div>
            </a>
        </div>
    </div>

    <!-- Clean Campus Tools Bar (Vault, Planner, Chat, Results/CGPA, Notices) -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
        <a href="vault.php" class="glass-panel rounded-2xl p-3.5 flex items-center justify-between gap-2 hover:border-emerald-400/50 transition">
            <div class="flex items-center gap-3 min-w-0">
                <div class="w-10 h-10 rounded-xl bg-gradient-to-br from-emerald-500 to-cyan-600 text-white keep-white flex items-center justify-center shrink-0">
                    <i class="fas fa-shield-alt"></i>
                </div>
                <div class="min-w-0">
                    <h3 class="text-xs font-extrabold text-white">Offline Encrypted Vault</h3>
                    <p id="home_vault_sub" class="text-[10px] text-slate-400 truncate">In-App AES-256 Videos &amp; PDFs</p>
                </div>
            </div>
            <span id="home_vault_badge" class="px-2 py-0.5 rounded-full bg-emerald-500/20 text-emerald-300 text-[9px] font-black shrink-0">Offline Ready</span>
        </a>

        <a href="planner.php" class="glass-panel rounded-2xl p-3.5 flex items-center justify-between gap-2 hover:border-indigo-400/50 transition">
            <div class="flex items-center gap-3 min-w-0">
                <div class="w-10 h-10 rounded-xl bg-gradient-to-br from-indigo-500 to-violet-600 text-white keep-white flex items-center justify-center shrink-0">
                    <i class="fas fa-stopwatch"></i>
                </div>
                <div class="min-w-0">
                    <h3 class="text-xs font-extrabold text-white">Study Planner &amp; Pomodoro</h3>
                    <p class="text-[10px] text-slate-400 truncate">Focus Clock + Subject Mastery</p>
                </div>
            </div>
            <span class="px-2 py-0.5 rounded-full bg-indigo-500/20 text-indigo-300 text-[9px] font-black shrink-0">25m Focus</span>
        </a>

        <a href="chat.php" class="glass-panel rounded-2xl p-3.5 flex items-center justify-between gap-2 hover:border-cyan-400/45 transition">
            <div class="flex items-center gap-3 min-w-0">
                <div class="w-10 h-10 rounded-xl bg-gradient-to-br from-emerald-500 to-teal-600 text-white keep-white flex items-center justify-center shrink-0">
                    <i class="fas fa-comments"></i>
                </div>
                <div class="min-w-0">
                    <h3 class="text-xs font-extrabold text-white">BEU Connect Chat</h3>
                    <p class="text-[10px] text-slate-400 truncate">Groups, Friends &amp; Docs</p>
                </div>
            </div>
            <span class="px-2 py-0.5 rounded-full bg-emerald-500/20 text-emerald-300 text-[9px] font-black shrink-0 flex items-center gap-1">
                <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 animate-pulse"></span><?php echo $online_now; ?> Online
            </span>
        </a>

        <a href="results.php" class="glass-panel rounded-2xl p-3.5 flex items-center gap-3 hover:border-amber-400/45 transition">
            <div class="w-10 h-10 rounded-xl bg-amber-500/20 text-amber-300 flex items-center justify-center shrink-0">
                <i class="fas fa-calculator"></i>
            </div>
            <div class="min-w-0">
                <h3 class="text-xs font-extrabold text-white">CGPA &amp; Live Results</h3>
                <p class="text-[10px] text-slate-400 truncate">SGPA Calculator + Official Link</p>
            </div>
        </a>

        <a href="notices.php" class="glass-panel rounded-2xl p-3.5 flex items-center gap-3 hover:border-rose-400/45 transition">
            <div class="w-10 h-10 rounded-xl bg-rose-500/20 text-rose-300 flex items-center justify-center shrink-0">
                <i class="fas fa-bullhorn"></i>
            </div>
            <div class="min-w-0">
                <h3 class="text-xs font-extrabold text-white">BEU Notices &amp; Holidays</h3>
                <p class="text-[10px] text-slate-400 truncate">Live 2026 Exam Calendar</p>
            </div>
        </a>

        <a href="mycourses.php" class="glass-panel rounded-2xl p-3.5 flex items-center gap-3 hover:border-sky-400/45 transition">
            <div class="w-10 h-10 rounded-xl bg-sky-500/20 text-sky-300 flex items-center justify-center shrink-0">
                <i class="fas fa-play-circle"></i>
            </div>
            <div class="min-w-0">
                <h3 class="text-xs font-extrabold text-white">My Enrolled Batches</h3>
                <p class="text-[10px] text-slate-400 truncate"><?php echo count($enrolled_ids); ?> Active Course(s)</p>
            </div>
        </a>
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
                if (s && st.count > 0) s.textContent = st.videos + ' Videos • ' + st.pdfs + ' PDFs Offline';
            } catch (e) {}
        }
    });
    </script>

    <!-- Curated Video Batches (Only Real Video Courses) -->
    <?php if (!empty($featured_courses)): ?>
    <div class="space-y-3">
        <div class="flex items-center justify-between px-1">
            <h2 class="text-xs font-extrabold uppercase tracking-widest text-slate-300">Video Courses &amp; Full Packs</h2>
            <a href="course.php" class="text-[11px] font-bold text-cyan-300 hover:underline">View All <i class="fas fa-chevron-right text-[9px]"></i></a>
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3.5">
            <?php foreach ($featured_courses as $c):
                $cid = (int)$c['id'];
                $price = (float)($c['price'] ?? 0);
                $isEnrolled = in_array($cid, $enrolled_ids, true);
                $img = trim($c['image'] ?? '');
            ?>
                <div class="glass-panel rounded-2xl overflow-hidden flex flex-col justify-between hover:border-cyan-400/40 transition">
                    <a href="course_detail.php?id=<?php echo $cid; ?>" class="block">
                        <div class="h-32 bg-slate-900/60 relative overflow-hidden">
                            <?php if ($img !== '' && file_exists(__DIR__ . '/uploads/' . $img)): ?>
                                <img src="uploads/<?php echo htmlspecialchars($img); ?>" alt="" class="w-full h-full object-cover">
                            <?php else: ?>
                                <div class="w-full h-full bg-gradient-to-br from-cyan-500/25 via-indigo-600/30 to-violet-700/35 flex items-center justify-center">
                                    <i class="fas fa-graduation-cap text-3xl text-cyan-300/70"></i>
                                </div>
                            <?php endif; ?>
                            <span class="absolute top-2.5 left-2.5 px-2.5 py-0.5 rounded-full glass-panel-strong text-[9px] font-extrabold uppercase text-cyan-300">
                                <?php echo htmlspecialchars($c['category'] ?? 'BEU'); ?>
                            </span>
                        </div>
                        <div class="p-3.5">
                            <h3 class="text-xs sm:text-sm font-extrabold text-white line-clamp-2"><?php echo htmlspecialchars($c['title']); ?></h3>
                        </div>
                    </a>
                    <div class="px-3.5 pb-3.5 pt-2 flex items-center justify-between border-t border-white/10">
                        <span class="text-sm font-black text-white"><?php echo $price <= 0 ? 'FREE' : '₹' . number_format($price); ?></span>
                        <?php if ($isEnrolled): ?>
                            <a href="watch.php?course_id=<?php echo $cid; ?>" class="px-3 py-1.5 rounded-xl bg-emerald-500/20 text-emerald-300 text-[10px] font-extrabold uppercase">Open</a>
                        <?php else: ?>
                            <a href="buy.php?course_id=<?php echo $cid; ?>" class="btn-glow px-3 py-1.5 rounded-xl text-[10px] font-extrabold uppercase"><?php echo $price <= 0 ? 'Enroll' : 'Unlock'; ?></a>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/common/bottom.php'; ?>
