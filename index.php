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

$tg_link = trim($settings['telegram_url'] ?? '') ?: 'https://t.me/beubihar';
$wa_link = trim($settings['whatsapp_url'] ?? '') ?: 'https://chat.whatsapp.com/';
?>

<div class="w-full max-w-4xl mx-auto px-3.5 sm:px-6 pt-4 pb-28 space-y-5 min-w-0">

    <!-- 1. Hero Header Card + Integrated Search (BEU Vision Royal Accent + Crystal Glass) -->
    <div class="rounded-3xl p-5 sm:p-6 bg-gradient-to-br from-indigo-700 via-blue-700 to-indigo-800 text-white keep-white shadow-xl space-y-4">
        <div class="flex items-start justify-between gap-3">
            <div class="min-w-0">
                <p class="text-[11px] font-extrabold uppercase tracking-widest text-cyan-200">Bihar Engineering University</p>
                <h1 class="text-xl sm:text-2xl font-black tracking-tight text-white keep-white mt-0.5">
                    Empowering BEU Engineers
                </h1>
                <p class="text-xs sm:text-sm text-indigo-100 mt-1">
                    Hi <?php echo htmlspecialchars(explode(' ', trim($user_name))[0]); ?> &bull; <?php echo htmlspecialchars($active_meta['short']); ?> Sem <?php echo $disp_sem; ?> &bull; Official Syllabus, PYQs, Notes &amp; Tools
                </p>
            </div>
            <a href="profile.php" class="shrink-0 px-3 py-1.5 rounded-xl bg-white/15 hover:bg-white/25 text-white keep-white text-xs font-extrabold transition">
                Switch <i class="fas fa-sliders-h ml-1"></i>
            </a>
        </div>

        <form action="organizers.php" method="GET" class="flex gap-2">
            <input type="hidden" name="doc_type" value="all">
            <div class="relative flex-1 min-w-0">
                <i class="fas fa-search absolute left-4 top-1/2 -translate-y-1/2 text-indigo-200 text-sm"></i>
                <input type="text" name="q" placeholder="Search notes, PYQs, organizer, subject or year..."
                       class="w-full rounded-2xl bg-white/15 border border-white/25 text-white placeholder-indigo-200 pl-10 pr-4 py-3 text-xs sm:text-sm font-semibold focus:outline-none focus:bg-white/20">
            </div>
            <button type="submit" class="px-5 rounded-2xl bg-white text-indigo-700 font-black text-xs sm:text-sm uppercase tracking-wide shrink-0 shadow hover:bg-indigo-50 transition">
                Go
            </button>
        </form>
    </div>

    <!-- 2. BEU Connect Spotlight (Main Community Hub - Kept Front & Center) -->
    <a href="chat.php" class="block glass-panel rounded-3xl p-4 sm:p-5 border border-emerald-400/40 bg-gradient-to-r from-emerald-500/15 via-teal-500/10 to-cyan-500/15 hover:border-emerald-500/60 transition shadow-lg">
        <div class="flex items-center justify-between gap-3">
            <div class="flex items-center gap-3.5 min-w-0">
                <div class="w-12 h-12 sm:w-14 sm:h-14 rounded-2xl bg-gradient-to-br from-emerald-500 to-teal-600 flex items-center justify-center text-white keep-white text-xl sm:text-2xl shrink-0 shadow-md">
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
                    <p class="text-xs sm:text-sm text-slate-400 truncate mt-0.5">Branch Groups, Friends &amp; Senior Live Doubt Chat</p>
                </div>
            </div>
            <span class="px-4 py-2.5 rounded-2xl bg-emerald-600 hover:bg-emerald-500 text-white keep-white text-xs font-extrabold uppercase tracking-wider shrink-0 shadow">Open</span>
        </div>
    </a>

    <!-- 3. Continue Learning (Active Course Progress) -->
    <?php if ($continue_course): ?>
    <a href="watch.php?course_id=<?php echo (int)$continue_course['id']; ?>" class="block glass-panel rounded-3xl p-4 sm:p-5 hover:border-indigo-400/50 transition">
        <div class="flex items-center justify-between gap-3">
            <div class="flex items-center gap-3.5 min-w-0">
                <div class="w-12 h-12 rounded-2xl bg-gradient-to-br from-indigo-500 to-violet-600 flex items-center justify-center text-white keep-white text-lg shrink-0 shadow">
                    <i class="fas fa-play"></i>
                </div>
                <div class="min-w-0">
                    <span class="text-[11px] font-extrabold uppercase tracking-wider text-indigo-600 dark:text-cyan-300">Continue Learning &bull; <?php echo intval($continue_progress['percent']); ?>% Done</span>
                    <h2 class="text-sm sm:text-base font-extrabold text-white truncate mt-0.5"><?php echo htmlspecialchars($continue_course['title']); ?></h2>
                </div>
            </div>
            <span class="btn-glow px-4 py-2.5 rounded-2xl text-xs font-extrabold uppercase shrink-0">Resume</span>
        </div>
    </a>
    <?php endif; ?>

    <!-- 4. BEU Semester (3-Column Reference Tile Grid Card) -->
    <section class="glass-panel-strong rounded-3xl p-4 sm:p-5 space-y-4">
        <div class="flex items-center gap-3">
            <div class="w-10 h-10 rounded-2xl bg-indigo-500/15 text-indigo-600 dark:text-cyan-300 flex items-center justify-center text-lg shrink-0">
                <i class="fas fa-graduation-cap"></i>
            </div>
            <div class="min-w-0">
                <h2 class="text-sm sm:text-base font-black text-white">BEU Semester Hub</h2>
                <p class="text-[11px] sm:text-xs text-slate-400 truncate">Syllabus, Notes, PYQ, Result, Attendance &amp; Courses</p>
            </div>
        </div>

        <div class="grid grid-cols-3 gap-3 sm:gap-4 text-center">
            <a href="syllabus.php?branch=<?php echo urlencode($disp_br); ?>&sem=<?php echo $disp_sem; ?>" class="group flex flex-col items-center p-2.5 rounded-2xl hover:bg-slate-100/70 dark:hover:bg-white/5 transition">
                <div class="w-14 h-14 sm:w-16 sm:h-16 rounded-2xl bg-gradient-to-br from-indigo-600 to-blue-700 text-white keep-white flex items-center justify-center text-xl sm:text-2xl shadow-md group-hover:scale-105 transition">
                    <i class="fas fa-book-open"></i>
                </div>
                <span class="text-xs font-extrabold text-slate-800 dark:text-slate-100 mt-2 leading-tight">B.Tech Syllabus</span>
            </a>

            <a href="notes.php?doc_type=notes&branch=<?php echo urlencode($disp_br); ?>&sem=<?php echo $disp_sem; ?>" class="group flex flex-col items-center p-2.5 rounded-2xl hover:bg-slate-100/70 dark:hover:bg-white/5 transition">
                <div class="w-14 h-14 sm:w-16 sm:h-16 rounded-2xl bg-gradient-to-br from-amber-600 to-orange-700 text-white keep-white flex items-center justify-center text-xl sm:text-2xl shadow-md group-hover:scale-105 transition">
                    <i class="fas fa-sticky-note"></i>
                </div>
                <span class="text-xs font-extrabold text-slate-800 dark:text-slate-100 mt-2 leading-tight">Notes &amp; Books</span>
                <span class="text-[10px] font-bold text-slate-400"><?php echo ($cnt_notes + $cnt_books); ?> Files</span>
            </a>

            <a href="organizers.php?doc_type=all&branch=<?php echo urlencode($disp_br); ?>&sem=<?php echo $disp_sem; ?>" class="group flex flex-col items-center p-2.5 rounded-2xl hover:bg-slate-100/70 dark:hover:bg-white/5 transition">
                <div class="w-14 h-14 sm:w-16 sm:h-16 rounded-2xl bg-gradient-to-br from-yellow-500 to-amber-600 text-white keep-white flex items-center justify-center text-xl sm:text-2xl shadow-md group-hover:scale-105 transition">
                    <i class="fas fa-file-invoice"></i>
                </div>
                <span class="text-xs font-extrabold text-slate-800 dark:text-slate-100 mt-2 leading-tight">PYQ &amp; Org</span>
                <span class="text-[10px] font-bold text-slate-400"><?php echo ($cnt_pyq + $cnt_org); ?> Papers</span>
            </a>

            <a href="results.php" class="group flex flex-col items-center p-2.5 rounded-2xl hover:bg-slate-100/70 dark:hover:bg-white/5 transition">
                <div class="w-14 h-14 sm:w-16 sm:h-16 rounded-2xl bg-gradient-to-br from-slate-800 to-amber-700 text-white keep-white flex items-center justify-center text-xl sm:text-2xl shadow-md group-hover:scale-105 transition">
                    <i class="fas fa-award"></i>
                </div>
                <span class="text-xs font-extrabold text-slate-800 dark:text-slate-100 mt-2 leading-tight">BEU Result</span>
            </a>

            <a href="results.php?tool=attendance" class="group flex flex-col items-center p-2.5 rounded-2xl hover:bg-slate-100/70 dark:hover:bg-white/5 transition">
                <div class="w-14 h-14 sm:w-16 sm:h-16 rounded-2xl bg-gradient-to-br from-teal-600 to-emerald-700 text-white keep-white flex items-center justify-center text-xl sm:text-2xl shadow-md group-hover:scale-105 transition">
                    <i class="fas fa-user-check"></i>
                </div>
                <span class="text-xs font-extrabold text-slate-800 dark:text-slate-100 mt-2 leading-tight">Attendance 75%</span>
            </a>

            <a href="mycourses.php" class="group flex flex-col items-center p-2.5 rounded-2xl hover:bg-slate-100/70 dark:hover:bg-white/5 transition">
                <div class="w-14 h-14 sm:w-16 sm:h-16 rounded-2xl bg-gradient-to-br from-blue-600 to-indigo-700 text-white keep-white flex items-center justify-center text-xl sm:text-2xl shadow-md group-hover:scale-105 transition">
                    <i class="fas fa-play-circle"></i>
                </div>
                <span class="text-xs font-extrabold text-slate-800 dark:text-slate-100 mt-2 leading-tight">My Courses</span>
                <span class="text-[10px] font-bold text-slate-400"><?php echo count($enrolled_ids); ?> Active</span>
            </a>
        </div>
    </section>

    <!-- 5. Offline Encrypted Vault & Study Planner Quick Row -->
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
        <a href="vault.php" class="glass-panel rounded-3xl p-4 sm:p-5 flex items-center gap-3.5 hover:border-cyan-400/50 transition">
            <div class="w-12 h-12 rounded-2xl bg-cyan-500/20 text-cyan-300 flex items-center justify-center text-xl shrink-0">
                <i class="fas fa-shield-alt"></i>
            </div>
            <div class="min-w-0">
                <div class="flex items-center gap-2">
                    <h3 class="text-sm sm:text-base font-extrabold text-white">Offline Vault</h3>
                    <span id="home_vault_badge" class="px-2 py-0.5 rounded-full bg-emerald-500/20 text-emerald-300 text-[10px] font-black uppercase">AES-256</span>
                </div>
                <p id="home_vault_sub" class="text-xs text-slate-400 truncate mt-0.5">Encrypted Videos &amp; PDFs Inside App</p>
            </div>
        </a>

        <a href="planner.php" class="glass-panel rounded-3xl p-4 sm:p-5 flex items-center gap-3.5 hover:border-indigo-400/50 transition">
            <div class="w-12 h-12 rounded-2xl bg-indigo-500/20 text-indigo-300 flex items-center justify-center text-xl shrink-0">
                <i class="fas fa-stopwatch"></i>
            </div>
            <div class="min-w-0">
                <h3 class="text-sm sm:text-base font-extrabold text-white">Study Planner</h3>
                <p class="text-xs text-slate-400 truncate mt-0.5">Pomodoro Focus Timer &amp; Flashcards</p>
            </div>
        </a>
    </div>

    <!-- 6. Featured Video Courses & Batches (Kept Prominent) -->
    <?php if (!empty($featured_courses)): ?>
    <section class="glass-panel-strong rounded-3xl p-4 sm:p-5 space-y-3.5">
        <div class="flex items-center justify-between">
            <div class="flex items-center gap-2.5">
                <div class="w-9 h-9 rounded-xl bg-violet-500/15 text-violet-500 dark:text-violet-300 flex items-center justify-center">
                    <i class="fas fa-video"></i>
                </div>
                <h2 class="text-sm sm:text-base font-black text-white">Video Courses &amp; Batches</h2>
            </div>
            <a href="course.php" class="text-xs font-extrabold text-indigo-600 dark:text-cyan-300 hover:underline">View All &rarr;</a>
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
            <?php foreach ($featured_courses as $c):
                $cid = (int)$c['id'];
                $price = (float)($c['price'] ?? 0);
                $isEnrolled = in_array($cid, $enrolled_ids, true);
                $img = trim($c['image'] ?? '');
            ?>
                <div class="glass-panel rounded-2xl overflow-hidden flex flex-col justify-between hover:border-indigo-400/50 transition">
                    <a href="course_detail.php?id=<?php echo $cid; ?>" class="flex items-center gap-3 p-3.5">
                        <div class="w-16 h-16 rounded-xl bg-slate-900/70 relative overflow-hidden shrink-0">
                            <?php if ($img !== '' && file_exists(__DIR__ . '/uploads/' . $img)): ?>
                                <img src="uploads/<?php echo htmlspecialchars($img); ?>" alt="" class="w-full h-full object-cover">
                            <?php else: ?>
                                <div class="w-full h-full bg-gradient-to-br from-cyan-500/30 to-indigo-600/40 flex items-center justify-center">
                                    <i class="fas fa-graduation-cap text-xl text-cyan-300"></i>
                                </div>
                            <?php endif; ?>
                        </div>
                        <div class="min-w-0">
                            <span class="text-[10px] font-black uppercase text-indigo-600 dark:text-cyan-300"><?php echo htmlspecialchars($c['category'] ?? 'BEU'); ?></span>
                            <h3 class="text-xs sm:text-sm font-extrabold text-white line-clamp-2 leading-snug mt-0.5"><?php echo htmlspecialchars($c['title']); ?></h3>
                        </div>
                    </a>
                    <div class="px-3.5 pb-3 pt-2.5 flex items-center justify-between border-t border-white/10">
                        <span class="text-sm font-black text-white"><?php echo $price <= 0 ? 'FREE' : '₹' . number_format($price); ?></span>
                        <?php if ($isEnrolled): ?>
                            <a href="watch.php?course_id=<?php echo $cid; ?>" class="px-3.5 py-1.5 rounded-xl bg-emerald-500/20 text-emerald-300 text-[11px] font-extrabold uppercase">Open</a>
                        <?php else: ?>
                            <a href="buy.php?course_id=<?php echo $cid; ?>" class="btn-glow px-4 py-1.5 rounded-xl text-[11px] font-extrabold uppercase"><?php echo $price <= 0 ? 'Enroll Free' : 'Unlock'; ?></a>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </section>
    <?php endif; ?>

    <!-- 7. Exams & Academic Calendar (Screenshot 1 Section) -->
    <section class="glass-panel-strong rounded-3xl p-4 sm:p-5 space-y-4">
        <div class="flex items-center gap-3">
            <div class="w-10 h-10 rounded-2xl bg-amber-500/15 text-amber-500 dark:text-amber-300 flex items-center justify-center text-lg shrink-0">
                <i class="fas fa-medal"></i>
            </div>
            <div class="min-w-0">
                <h2 class="text-sm sm:text-base font-black text-white">Exams &amp; Academic Calendar</h2>
                <p class="text-[11px] sm:text-xs text-slate-400 truncate">GATE 2026, UPSC ESE / IES &amp; BEU Schedule</p>
            </div>
        </div>
        <div class="grid grid-cols-3 gap-3 text-center">
            <a href="exams.php?tab=gate" class="group flex flex-col items-center p-2.5 rounded-2xl hover:bg-slate-100/70 dark:hover:bg-white/5 transition">
                <div class="w-14 h-14 sm:w-16 sm:h-16 rounded-2xl bg-gradient-to-br from-blue-600 to-indigo-800 text-white keep-white flex items-center justify-center text-lg font-black shadow-md group-hover:scale-105 transition">GATE</div>
                <span class="text-xs font-extrabold text-slate-800 dark:text-slate-100 mt-2">GATE</span>
            </a>
            <a href="exams.php?tab=ese" class="group flex flex-col items-center p-2.5 rounded-2xl hover:bg-slate-100/70 dark:hover:bg-white/5 transition">
                <div class="w-14 h-14 sm:w-16 sm:h-16 rounded-2xl bg-gradient-to-br from-emerald-600 to-teal-800 text-white keep-white flex items-center justify-center text-lg font-black shadow-md group-hover:scale-105 transition">IES</div>
                <span class="text-xs font-extrabold text-slate-800 dark:text-slate-100 mt-2">IES / ESE</span>
            </a>
            <a href="notices.php?tab=calendar" class="group flex flex-col items-center p-2.5 rounded-2xl hover:bg-slate-100/70 dark:hover:bg-white/5 transition">
                <div class="w-14 h-14 sm:w-16 sm:h-16 rounded-2xl bg-gradient-to-br from-rose-600 to-indigo-700 text-white keep-white flex items-center justify-center text-xl shadow-md group-hover:scale-105 transition"><i class="fas fa-calendar-alt"></i></div>
                <span class="text-xs font-extrabold text-slate-800 dark:text-slate-100 mt-2">Calendar</span>
            </a>
        </div>
    </section>

    <!-- 8. University & Colleges Hub (Screenshot 1 Section) -->
    <section class="glass-panel-strong rounded-3xl p-4 sm:p-5 space-y-4">
        <div class="flex items-center gap-3">
            <div class="w-10 h-10 rounded-2xl bg-sky-500/15 text-sky-600 dark:text-cyan-300 flex items-center justify-center text-lg shrink-0">
                <i class="fas fa-landmark"></i>
            </div>
            <div class="min-w-0">
                <h2 class="text-sm sm:text-base font-black text-white">University</h2>
                <p class="text-[11px] sm:text-xs text-slate-400 truncate">BEU Official News, Site, Notices &amp; 38+ College Portals</p>
            </div>
        </div>
        <div class="grid grid-cols-3 gap-3 text-center">
            <a href="notices.php?tab=notices" class="group flex flex-col items-center p-2.5 rounded-2xl hover:bg-slate-100/70 dark:hover:bg-white/5 transition">
                <div class="w-14 h-14 sm:w-16 sm:h-16 rounded-2xl bg-gradient-to-br from-rose-500 to-red-600 text-white keep-white flex items-center justify-center text-xl shadow-md group-hover:scale-105 transition"><i class="fas fa-newspaper"></i></div>
                <span class="text-xs font-extrabold text-slate-800 dark:text-slate-100 mt-2">BEU News</span>
            </a>
            <a href="https://beu-bih.ac.in/" target="_blank" rel="noopener noreferrer" class="group flex flex-col items-center p-2.5 rounded-2xl hover:bg-slate-100/70 dark:hover:bg-white/5 transition">
                <div class="w-14 h-14 sm:w-16 sm:h-16 rounded-2xl bg-gradient-to-br from-slate-800 to-indigo-900 text-white keep-white flex items-center justify-center text-xl shadow-md group-hover:scale-105 transition"><i class="fas fa-globe"></i></div>
                <span class="text-xs font-extrabold text-slate-800 dark:text-slate-100 mt-2">BEU Site</span>
            </a>
            <a href="portals.php?tab=colleges" class="group flex flex-col items-center p-2.5 rounded-2xl hover:bg-slate-100/70 dark:hover:bg-white/5 transition">
                <div class="w-14 h-14 sm:w-16 sm:h-16 rounded-2xl bg-gradient-to-br from-indigo-500 to-purple-600 text-white keep-white flex items-center justify-center text-xl shadow-md group-hover:scale-105 transition"><i class="fas fa-university"></i></div>
                <span class="text-xs font-extrabold text-slate-800 dark:text-slate-100 mt-2">38+ Colleges</span>
            </a>
            <a href="notices.php?tab=exams" class="group flex flex-col items-center p-2.5 rounded-2xl hover:bg-slate-100/70 dark:hover:bg-white/5 transition">
                <div class="w-14 h-14 sm:w-16 sm:h-16 rounded-2xl bg-gradient-to-br from-purple-700 to-fuchsia-800 text-white keep-white flex items-center justify-center text-xl shadow-md group-hover:scale-105 transition"><i class="fas fa-bullhorn"></i></div>
                <span class="text-xs font-extrabold text-slate-800 dark:text-slate-100 mt-2">Exam Alerts</span>
            </a>
            <a href="results.php?tool=cgpa_pct" class="group flex flex-col items-center p-2.5 rounded-2xl hover:bg-slate-100/70 dark:hover:bg-white/5 transition">
                <div class="w-14 h-14 sm:w-16 sm:h-16 rounded-2xl bg-gradient-to-br from-sky-600 to-blue-800 text-white keep-white flex items-center justify-center text-xl shadow-md group-hover:scale-105 transition"><i class="fas fa-calculator"></i></div>
                <span class="text-xs font-extrabold text-slate-800 dark:text-slate-100 mt-2">CGPA Calc</span>
            </a>
            <a href="syllabus.php?mode=official_pdfs" class="group flex flex-col items-center p-2.5 rounded-2xl hover:bg-slate-100/70 dark:hover:bg-white/5 transition">
                <div class="w-14 h-14 sm:w-16 sm:h-16 rounded-2xl bg-gradient-to-br from-cyan-600 to-teal-700 text-white keep-white flex items-center justify-center text-xl shadow-md group-hover:scale-105 transition"><i class="fas fa-layer-group"></i></div>
                <span class="text-xs font-extrabold text-slate-800 dark:text-slate-100 mt-2">All 34 Branches</span>
            </a>
        </div>
    </section>

    <!-- 9. Important Student Portals (Screenshot 1 Section) -->
    <section class="glass-panel-strong rounded-3xl p-4 sm:p-5 space-y-4">
        <div class="flex items-center justify-between gap-2">
            <div class="flex items-center gap-3 min-w-0">
                <div class="w-10 h-10 rounded-2xl bg-teal-500/15 text-teal-600 dark:text-teal-300 flex items-center justify-center text-lg shrink-0">
                    <i class="fas fa-link"></i>
                </div>
                <div class="min-w-0">
                    <h2 class="text-sm sm:text-base font-black text-white">Important Portals</h2>
                    <p class="text-[11px] sm:text-xs text-slate-400 truncate">Scholarships, Internships, NPTEL &amp; Digital Library</p>
                </div>
            </div>
            <a href="portals.php?tab=portals" class="text-xs font-extrabold text-indigo-600 dark:text-cyan-300 shrink-0 hover:underline">More &rarr;</a>
        </div>
        <div class="grid grid-cols-3 gap-3 text-center">
            <a href="https://spoken-tutorial.org/" target="_blank" rel="noopener noreferrer" class="group flex flex-col items-center p-2 rounded-2xl hover:bg-slate-100/70 dark:hover:bg-white/5 transition">
                <div class="w-14 h-14 sm:w-16 sm:h-16 rounded-2xl bg-gradient-to-br from-amber-400 to-orange-500 text-white keep-white flex items-center justify-center text-xl shadow-md group-hover:scale-105 transition"><i class="fas fa-laptop-code"></i></div>
                <span class="text-xs font-extrabold text-slate-800 dark:text-slate-100 mt-2 leading-tight">Spoken Tutorials</span>
            </a>
            <a href="https://nptel.ac.in/" target="_blank" rel="noopener noreferrer" class="group flex flex-col items-center p-2 rounded-2xl hover:bg-slate-100/70 dark:hover:bg-white/5 transition">
                <div class="w-14 h-14 sm:w-16 sm:h-16 rounded-2xl bg-gradient-to-br from-rose-800 to-red-900 text-white keep-white flex items-center justify-center text-xl shadow-md group-hover:scale-105 transition"><i class="fas fa-chalkboard-teacher"></i></div>
                <span class="text-xs font-extrabold text-slate-800 dark:text-slate-100 mt-2 leading-tight">NPTEL</span>
            </a>
            <a href="https://internship.aicte-india.org/" target="_blank" rel="noopener noreferrer" class="group flex flex-col items-center p-2 rounded-2xl hover:bg-slate-100/70 dark:hover:bg-white/5 transition">
                <div class="w-14 h-14 sm:w-16 sm:h-16 rounded-2xl bg-gradient-to-br from-emerald-600 to-green-700 text-white keep-white flex items-center justify-center text-xl shadow-md group-hover:scale-105 transition"><i class="fas fa-briefcase"></i></div>
                <span class="text-xs font-extrabold text-slate-800 dark:text-slate-100 mt-2 leading-tight">Internship</span>
            </a>
            <a href="https://scholarships.gov.in/" target="_blank" rel="noopener noreferrer" class="group flex flex-col items-center p-2 rounded-2xl hover:bg-slate-100/70 dark:hover:bg-white/5 transition">
                <div class="w-14 h-14 sm:w-16 sm:h-16 rounded-2xl bg-gradient-to-br from-violet-600 to-purple-800 text-white keep-white flex items-center justify-center text-xl shadow-md group-hover:scale-105 transition"><i class="fas fa-graduation-cap"></i></div>
                <span class="text-xs font-extrabold text-slate-800 dark:text-slate-100 mt-2 leading-tight">Scholarship</span>
            </a>
            <a href="https://ndl.iitkgp.ac.in/" target="_blank" rel="noopener noreferrer" class="group flex flex-col items-center p-2 rounded-2xl hover:bg-slate-100/70 dark:hover:bg-white/5 transition">
                <div class="w-14 h-14 sm:w-16 sm:h-16 rounded-2xl bg-gradient-to-br from-emerald-800 to-teal-900 text-white keep-white flex items-center justify-center text-xl shadow-md group-hover:scale-105 transition"><i class="fas fa-book-reader"></i></div>
                <span class="text-xs font-extrabold text-slate-800 dark:text-slate-100 mt-2 leading-tight">Digital Library</span>
            </a>
            <a href="https://pmsonline.bihar.gov.in/" target="_blank" rel="noopener noreferrer" class="group flex flex-col items-center p-2 rounded-2xl hover:bg-slate-100/70 dark:hover:bg-white/5 transition">
                <div class="w-14 h-14 sm:w-16 sm:h-16 rounded-2xl bg-gradient-to-br from-yellow-600 to-amber-700 text-white keep-white flex items-center justify-center text-xl shadow-md group-hover:scale-105 transition"><i class="fas fa-landmark"></i></div>
                <span class="text-xs font-extrabold text-slate-800 dark:text-slate-100 mt-2 leading-tight">Post Matric</span>
            </a>
        </div>
    </section>

    <!-- 10. Connect With Us (Screenshot 1 Section) -->
    <section class="glass-panel-strong rounded-3xl p-4 sm:p-5 space-y-4">
        <div class="flex items-center gap-3">
            <div class="w-10 h-10 rounded-2xl bg-emerald-500/15 text-emerald-600 dark:text-emerald-300 flex items-center justify-center text-lg shrink-0">
                <i class="fas fa-users"></i>
            </div>
            <div>
                <h2 class="text-sm sm:text-base font-black text-white">Connect With Us</h2>
                <p class="text-[11px] sm:text-xs text-slate-400">BEU Connect, Telegram &amp; WhatsApp Alerts</p>
            </div>
        </div>
        <div class="grid grid-cols-3 gap-3 text-center">
            <a href="chat.php" class="group flex flex-col items-center p-2 rounded-2xl hover:bg-slate-100/70 dark:hover:bg-white/5 transition">
                <div class="w-14 h-14 rounded-2xl bg-gradient-to-br from-emerald-500 to-teal-600 text-white keep-white flex items-center justify-center text-2xl shadow-md group-hover:scale-105 transition"><i class="fas fa-comments"></i></div>
                <span class="text-xs font-extrabold text-slate-800 dark:text-slate-100 mt-2">BEU Connect</span>
            </a>
            <a href="<?php echo htmlspecialchars($tg_link); ?>" target="_blank" rel="noopener noreferrer" class="group flex flex-col items-center p-2 rounded-2xl hover:bg-slate-100/70 dark:hover:bg-white/5 transition">
                <div class="w-14 h-14 rounded-2xl bg-sky-500 text-white keep-white flex items-center justify-center text-2xl shadow-md group-hover:scale-105 transition"><i class="fab fa-telegram-plane"></i></div>
                <span class="text-xs font-extrabold text-slate-800 dark:text-slate-100 mt-2">Telegram</span>
            </a>
            <a href="<?php echo htmlspecialchars($wa_link); ?>" target="_blank" rel="noopener noreferrer" class="group flex flex-col items-center p-2 rounded-2xl hover:bg-slate-100/70 dark:hover:bg-white/5 transition">
                <div class="w-14 h-14 rounded-2xl bg-emerald-500 text-white keep-white flex items-center justify-center text-2xl shadow-md group-hover:scale-105 transition"><i class="fab fa-whatsapp"></i></div>
                <span class="text-xs font-extrabold text-slate-800 dark:text-slate-100 mt-2">WhatsApp</span>
            </a>
        </div>
    </section>

    <!-- 11. Trust & University Footer -->
    <footer class="glass-panel rounded-3xl p-5 text-center space-y-2.5">
        <div class="flex items-center justify-center gap-2">
            <span class="font-black text-sm text-white"><?php echo htmlspecialchars($app_name); ?> Academic Hub</span>
            <i class="fas fa-check-circle text-sky-500 text-xs"></i>
        </div>
        <p class="text-xs text-slate-400">Bihar Engineering University, Patna</p>
        <div class="flex flex-wrap justify-center gap-2 text-[11px] font-bold">
            <a href="help.php" class="glass-pill px-3 py-1 rounded-full">Help &amp; Support</a>
            <a href="privacy.php" class="glass-pill px-3 py-1 rounded-full">Privacy Policy</a>
            <a href="terms.php" class="glass-pill px-3 py-1 rounded-full">Terms</a>
        </div>
        <p class="text-[11px] text-slate-400">Built for BEU Engineers across 38+ Govt Engineering Colleges</p>
    </footer>
</div>

<script src="assets/beu_vault.js?v=2"></script>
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
