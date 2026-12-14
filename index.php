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

// Fetch Banners
$banners = [];
try {
    $banners = $db->query("SELECT * FROM banners ORDER BY id DESC")->fetchAll();
} catch (Exception $e) {}

// Personalized Continue Learning + User stats
$continue_course = null;
$continue_progress = ['percent' => 0, 'completed' => 0, 'total' => 0];
$enrolled_ids = [];
if (!empty($user_id)) {
    try {
        $estmt = $db->prepare("SELECT course_id FROM orders WHERE user_id = ? AND status = 'success'");
        $estmt->execute([$user_id]);
        $enrolled_ids = array_map('intval', $estmt->fetchAll(PDO::FETCH_COLUMN));

        $cstmt = $db->prepare("
            SELECT c.*, o.created_at as enrolled_at
            FROM orders o
            JOIN courses c ON c.id = o.course_id
            WHERE o.user_id = ? AND o.status = 'success'
            ORDER BY o.id DESC LIMIT 1
        ");
        $cstmt->execute([$user_id]);
        $continue_course = $cstmt->fetch();
        if ($continue_course) {
            $continue_progress = get_course_progress($db, (int)$user_id, (int)$continue_course['id']);
        }
    } catch (Exception $e) {}
}

// Fetch Latest & Popular Courses
$latest_courses = [];
$popular_courses = [];
try {
    $latest_courses = $db->query("SELECT * FROM courses ORDER BY id DESC LIMIT 10")->fetchAll();
    $popular_courses = $db->query("SELECT * FROM courses ORDER BY id ASC LIMIT 8")->fetchAll();
} catch (Exception $e) {}
?>

<div class="w-full max-w-5xl mx-auto px-3 sm:px-5 pt-4 pb-24 space-y-6 min-w-0">
<?php
$disp_br = (!empty($user_branch_hdr) && isset($branches[$user_branch_hdr])) ? $user_branch_hdr : 'CSE';
$disp_sem = ($user_sem_hdr >= 1 && $user_sem_hdr <= 8) ? $user_sem_hdr : 1;
$br_banner_label = !empty($user_branch_hdr)
    ? htmlspecialchars($branches[$user_branch_hdr]['name'] ?? $user_branch_hdr) . ($user_sem_hdr > 0 ? ' (Sem ' . $user_sem_hdr . ')' : '')
    : 'Select Your Branch in Profile';
?>

    <!-- Top Greeting & Search Glass Strip -->
    <div class="glass-panel-strong rounded-3xl p-4 sm:p-5 space-y-4 relative overflow-hidden">
        <div class="absolute -right-10 -top-10 w-36 h-36 bg-cyan-500/20 blur-3xl rounded-full pointer-events-none"></div>
        <div class="flex items-center justify-between gap-3 relative z-10 min-w-0">
            <div class="min-w-0">
                <p class="text-[10px] font-extrabold uppercase tracking-widest text-cyan-300 truncate">
                    BEU Patna &bull; <?php echo $br_banner_label; ?>
                </p>
                <h1 class="text-lg sm:text-xl font-extrabold text-white tracking-tight mt-0.5 truncate">
                    Welcome back, <?php echo htmlspecialchars(explode(' ', $user_name)[0]); ?>!
                </h1>
            </div>
            <div class="flex items-center gap-2 shrink-0">
                <a href="syllabus.php?branch=<?php echo urlencode($disp_br); ?>&sem=<?php echo $disp_sem; ?>" class="glass-pill hover:bg-white/15 px-3 py-2 rounded-2xl text-[11px] font-extrabold text-cyan-300 flex items-center gap-1.5 transition">
                    <i class="fas fa-book-open"></i>
                    <span class="hidden sm:inline">My Syllabus</span>
                </a>
            </div>
        </div>

        <form action="course.php" method="GET" class="relative z-10">
            <i class="fas fa-search absolute left-4 top-1/2 -translate-y-1/2 text-slate-400 text-xs"></i>
            <input type="text" name="search" placeholder="Search BEU courses, DSA, SOM, Math-III, PYQs..."
                   class="w-full glass-input rounded-2xl pl-10 pr-24 py-3 text-xs font-medium">
            <button type="submit" class="absolute right-1.5 top-1/2 -translate-y-1/2 btn-glow px-4 py-1.5 rounded-xl text-[10px] font-extrabold uppercase tracking-wider">
                Search
            </button>
        </form>
    </div>

    <!-- Continue Learning Glass Widget -->
    <?php if ($continue_course): ?>
    <a href="watch.php?course_id=<?php echo $continue_course['id']; ?>" class="block glass-panel rounded-3xl p-4 sm:p-5 hover:border-cyan-400/40 transition group">
        <div class="flex items-center justify-between gap-4">
            <div class="flex items-center gap-3.5 min-w-0">
                <div class="w-12 h-12 rounded-2xl bg-gradient-to-br from-cyan-500 to-indigo-600 flex items-center justify-center text-white text-lg shrink-0 shadow-lg group-hover:scale-105 transition">
                    <i class="fas fa-play"></i>
                </div>
                <div class="min-w-0">
                    <span class="text-[10px] font-extrabold uppercase tracking-widest text-emerald-400 block">Continue Studying</span>
                    <h2 class="text-sm font-extrabold text-white truncate"><?php echo htmlspecialchars($continue_course['title']); ?></h2>
                    <div class="flex items-center gap-2 mt-1.5">
                        <div class="w-32 sm:w-44 h-1.5 bg-white/10 rounded-full overflow-hidden">
                            <div class="h-full bg-gradient-to-r from-cyan-400 to-emerald-400 rounded-full" style="width: <?php echo intval($continue_progress['percent']); ?>%"></div>
                        </div>
                        <span class="text-[10px] font-bold text-slate-300"><?php echo intval($continue_progress['percent']); ?>% Done</span>
                    </div>
                </div>
            </div>
            <span class="btn-glow px-3.5 py-2 rounded-xl text-[10px] font-extrabold uppercase tracking-wider shrink-0">Resume</span>
        </div>
    </a>
    <?php endif; ?>

    <!-- Hero Banners Carousel -->
    <?php if (!empty($banners)): ?>
    <div class="w-full max-w-full min-w-0 flex gap-3 overflow-x-auto snap-x snap-mandatory no-scrollbar">
        <?php foreach ($banners as $bn):
            $bnImg = trim($bn['image'] ?? '');
            $bnLink = !empty($bn['link']) ? $bn['link'] : 'course.php';
        ?>
            <a href="<?php echo htmlspecialchars($bnLink); ?>" class="min-w-full sm:min-w-[85%] snap-center relative rounded-3xl overflow-hidden glass-panel h-40 sm:h-52 group shrink-0">
                <?php if ($bnImg !== '' && file_exists(__DIR__ . '/uploads/' . $bnImg)): ?>
                    <img src="uploads/<?php echo htmlspecialchars($bnImg); ?>" alt="<?php echo htmlspecialchars($bn['title'] ?? 'Banner'); ?>" class="w-full h-full object-cover opacity-85 group-hover:scale-105 transition duration-500">
                    <div class="absolute inset-0 bg-gradient-to-t from-slate-950/90 via-slate-950/30 to-transparent"></div>
                <?php else: ?>
                    <div class="w-full h-full bg-gradient-to-br from-cyan-600/35 via-indigo-700/40 to-violet-800/45"></div>
                <?php endif; ?>
                <div class="absolute bottom-4 left-4 right-4 flex items-end justify-between gap-3">
                    <div class="min-w-0">
                        <span class="px-2.5 py-0.5 rounded-full bg-cyan-500/25 border border-cyan-400/40 text-cyan-200 text-[9px] font-extrabold uppercase tracking-widest">BEU Featured</span>
                        <h3 class="text-sm sm:text-base font-extrabold text-white mt-1 line-clamp-1"><?php echo htmlspecialchars($bn['title'] ?? 'BEU Masterclasses'); ?></h3>
                    </div>
                    <span class="glass-pill px-3 py-1.5 rounded-xl text-[10px] font-extrabold text-white shrink-0">Explore <i class="fas fa-arrow-right ml-1"></i></span>
                </div>
            </a>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <!-- All 6 BEU B.Tech Branches Quick Switch -->
    <div class="space-y-2.5">
        <div class="flex items-center justify-between px-1">
            <h2 class="text-xs font-extrabold uppercase tracking-widest text-slate-300">BEU All 6 B.Tech Branches</h2>
            <a href="syllabus.php" class="text-[11px] font-bold text-cyan-300 hover:underline">Full Curriculum <i class="fas fa-chevron-right text-[9px]"></i></a>
        </div>
        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-2.5">
            <?php foreach ($branches as $bKey => $bMeta): ?>
                <a href="syllabus.php?branch=<?php echo urlencode($bKey); ?>&sem=<?php echo $disp_sem; ?>"
                   class="glass-panel rounded-2xl p-3 text-center hover:border-cyan-400/45 hover:-translate-y-0.5 transition group min-w-0">
                    <div class="w-10 h-10 mx-auto rounded-xl bg-gradient-to-br <?php echo htmlspecialchars($bMeta['color']); ?> flex items-center justify-center text-white keep-white text-sm shadow-md mb-2 group-hover:scale-110 transition">
                        <i class="fas <?php echo htmlspecialchars($bMeta['icon']); ?>"></i>
                    </div>
                    <span class="text-xs font-extrabold text-white block truncate"><?php echo htmlspecialchars($bMeta['short']); ?></span>
                    <span class="text-[9px] text-slate-400 font-semibold">Sem 1-8</span>
                </a>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- Bento BEU Student Hub Grid (Strictly Separated Categories) -->
    <div class="space-y-2.5">
        <h2 class="text-xs font-extrabold uppercase tracking-widest text-slate-300 px-1">BEU Smart Academic Hub</h2>
        <div class="grid grid-cols-2 md:grid-cols-4 gap-2.5 sm:gap-3">
            <a href="organizers.php?doc_type=pyq&branch=<?php echo urlencode($disp_br); ?>&sem=<?php echo $disp_sem; ?>" class="glass-panel rounded-2xl p-3.5 sm:p-4 flex items-center gap-2.5 sm:gap-3 hover:border-indigo-400/40 transition min-w-0">
                <div class="w-9 h-9 sm:w-10 sm:h-10 rounded-xl bg-indigo-500/20 border border-indigo-400/30 text-indigo-300 flex items-center justify-center shrink-0">
                    <i class="fas fa-file-alt"></i>
                </div>
                <div class="min-w-0">
                    <h3 class="text-xs font-extrabold text-white truncate">PYQ Papers</h3>
                    <p class="text-[10px] text-slate-400 truncate">Past Exam Qs</p>
                </div>
            </a>

            <a href="organizers.php?doc_type=organizer&branch=<?php echo urlencode($disp_br); ?>&sem=<?php echo $disp_sem; ?>" class="glass-panel rounded-2xl p-3.5 sm:p-4 flex items-center gap-2.5 sm:gap-3 hover:border-amber-400/40 transition min-w-0">
                <div class="w-9 h-9 sm:w-10 sm:h-10 rounded-xl bg-amber-500/20 border border-amber-400/30 text-amber-300 flex items-center justify-center shrink-0">
                    <i class="fas fa-check-double"></i>
                </div>
                <div class="min-w-0">
                    <h3 class="text-xs font-extrabold text-white truncate">Organizers</h3>
                    <p class="text-[10px] text-slate-400 truncate">Solved Banks</p>
                </div>
            </a>

            <a href="notes.php?doc_type=notes&branch=<?php echo urlencode($disp_br); ?>&sem=<?php echo $disp_sem; ?>" class="glass-panel rounded-2xl p-3.5 sm:p-4 flex items-center gap-2.5 sm:gap-3 hover:border-pink-400/40 transition min-w-0">
                <div class="w-9 h-9 sm:w-10 sm:h-10 rounded-xl bg-pink-500/20 border border-pink-400/30 text-pink-300 flex items-center justify-center shrink-0">
                    <i class="fas fa-sticky-note"></i>
                </div>
                <div class="min-w-0">
                    <h3 class="text-xs font-extrabold text-white truncate">Handwritten Notes</h3>
                    <p class="text-[10px] text-slate-400 truncate">Unit Study PDFs</p>
                </div>
            </a>

            <a href="notes.php?doc_type=book&branch=<?php echo urlencode($disp_br); ?>&sem=<?php echo $disp_sem; ?>" class="glass-panel rounded-2xl p-3.5 sm:p-4 flex items-center gap-2.5 sm:gap-3 hover:border-orange-400/40 transition min-w-0">
                <div class="w-9 h-9 sm:w-10 sm:h-10 rounded-xl bg-orange-500/20 border border-orange-400/30 text-orange-300 flex items-center justify-center shrink-0">
                    <i class="fas fa-book"></i>
                </div>
                <div class="min-w-0">
                    <h3 class="text-xs font-extrabold text-white truncate">Books Library</h3>
                    <p class="text-[10px] text-slate-400 truncate">Textbooks</p>
                </div>
            </a>

            <a href="syllabus.php?mode=official_pdfs" class="glass-panel rounded-2xl p-3.5 sm:p-4 flex items-center gap-2.5 sm:gap-3 hover:border-cyan-400/40 transition min-w-0">
                <div class="w-9 h-9 sm:w-10 sm:h-10 rounded-xl bg-cyan-500/20 border border-cyan-400/30 text-cyan-300 flex items-center justify-center shrink-0">
                    <i class="fas fa-book-open"></i>
                </div>
                <div class="min-w-0">
                    <h3 class="text-xs font-extrabold text-white truncate">34-Branch Syllabus</h3>
                    <p class="text-[10px] text-slate-400 truncate">Official Sem 1-8 PDFs</p>
                </div>
            </a>

            <a href="results.php" class="glass-panel rounded-2xl p-3.5 sm:p-4 flex items-center gap-2.5 sm:gap-3 hover:border-emerald-400/40 transition min-w-0">
                <div class="w-9 h-9 sm:w-10 sm:h-10 rounded-xl bg-emerald-500/20 border border-emerald-400/30 text-emerald-300 flex items-center justify-center shrink-0">
                    <i class="fas fa-calculator"></i>
                </div>
                <div class="min-w-0">
                    <h3 class="text-xs font-extrabold text-white truncate">CGPA &amp; Results</h3>
                    <p class="text-[10px] text-slate-400 truncate">6 BEU Tools + Live</p>
                </div>
            </a>

            <a href="notices.php?tab=calendar" class="glass-panel rounded-2xl p-3.5 sm:p-4 flex items-center gap-2.5 sm:gap-3 hover:border-rose-400/40 transition min-w-0">
                <div class="w-9 h-9 sm:w-10 sm:h-10 rounded-xl bg-rose-500/20 border border-rose-400/30 text-rose-300 flex items-center justify-center shrink-0">
                    <i class="fas fa-calendar-check"></i>
                </div>
                <div class="min-w-0">
                    <h3 class="text-xs font-extrabold text-white truncate">Calendar &amp; Notices</h3>
                    <p class="text-[10px] text-slate-400 truncate">Holidays + Auto Sync</p>
                </div>
            </a>

            <a href="mycourses.php" class="glass-panel rounded-2xl p-3.5 sm:p-4 flex items-center gap-2.5 sm:gap-3 hover:border-violet-400/40 transition min-w-0">
                <div class="w-9 h-9 sm:w-10 sm:h-10 rounded-xl bg-violet-500/20 border border-violet-400/30 text-violet-300 flex items-center justify-center shrink-0">
                    <i class="fas fa-award"></i>
                </div>
                <div class="min-w-0">
                    <h3 class="text-xs font-extrabold text-white truncate">My Batches &amp; Certs</h3>
                    <p class="text-[10px] text-slate-400 truncate">QR Verified</p>
                </div>
            </a>
        </div>
    </div>

    <?php
    $tg_home = trim($settings['telegram_url'] ?? '') ?: 'https://t.me/beubihar';
    $wa_home = trim($settings['whatsapp_url'] ?? '') ?: 'https://chat.whatsapp.com/';
    ?>
    <!-- BEU Community Strip -->
    <div class="glass-panel rounded-3xl p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-cyan-400/25">
        <div class="flex items-center gap-3 min-w-0">
            <div class="w-10 h-10 rounded-2xl bg-gradient-to-br from-sky-500/25 to-emerald-500/25 border border-white/15 flex items-center justify-center text-cyan-300 shrink-0">
                <i class="fas fa-users"></i>
            </div>
            <div class="min-w-0">
                <h3 class="text-xs sm:text-sm font-extrabold text-white truncate">Join BEU Bihar Student Community</h3>
                <p class="text-[10px] sm:text-[11px] text-slate-400 truncate">Instant Exam Alerts, PYQ PDFs, 2026 Holidays &amp; Result Links</p>
            </div>
        </div>
        <div class="flex items-center gap-2 shrink-0">
            <a href="<?php echo htmlspecialchars($tg_home); ?>" target="_blank" rel="noopener noreferrer" class="flex-1 sm:flex-initial text-center px-3.5 py-2 rounded-xl bg-sky-500/20 border border-sky-400/35 text-sky-300 text-xs font-extrabold hover:bg-sky-500/30 transition">
                <i class="fab fa-telegram-plane mr-1"></i> Telegram
            </a>
            <a href="<?php echo htmlspecialchars($wa_home); ?>" target="_blank" rel="noopener noreferrer" class="flex-1 sm:flex-initial text-center px-3.5 py-2 rounded-xl bg-emerald-500/20 border border-emerald-400/35 text-emerald-300 text-xs font-extrabold hover:bg-emerald-500/30 transition">
                <i class="fab fa-whatsapp mr-1"></i> WhatsApp
            </a>
        </div>
    </div>

    <!-- Latest Courses Horizontal Rail -->
    <div class="space-y-3">
        <div class="flex items-center justify-between px-1">
            <h2 class="text-xs font-extrabold uppercase tracking-widest text-slate-300">Latest BEU Batches</h2>
            <a href="course.php" class="text-[11px] font-bold text-cyan-300 hover:underline">View All <i class="fas fa-chevron-right text-[9px]"></i></a>
        </div>
        <div class="w-full max-w-full min-w-0 flex gap-3.5 overflow-x-auto no-scrollbar pb-2">
            <?php foreach ($latest_courses as $c):
                $cid = (int)$c['id'];
                $price = (float)($c['price'] ?? 0);
                $mrp = (float)($c['mrp'] ?? 0);
                $isEnrolled = in_array($cid, $enrolled_ids, true);
                $img = trim($c['image'] ?? '');
            ?>
                <div class="w-[78%] sm:w-64 shrink-0 glass-panel rounded-3xl overflow-hidden flex flex-col justify-between group">
                    <a href="course_detail.php?id=<?php echo $cid; ?>" class="block">
                        <div class="h-32 bg-slate-900/70 relative overflow-hidden">
                            <?php if ($img !== '' && file_exists(__DIR__ . '/uploads/' . $img)): ?>
                                <img src="uploads/<?php echo htmlspecialchars($img); ?>" alt="" class="w-full h-full object-cover group-hover:scale-105 transition duration-500">
                            <?php else: ?>
                                <div class="w-full h-full bg-gradient-to-br from-cyan-500/25 via-indigo-600/30 to-violet-600/35 flex items-center justify-center">
                                    <i class="fas fa-laptop-code text-3xl text-cyan-300/60"></i>
                                </div>
                            <?php endif; ?>
                            <span class="absolute top-2.5 left-2.5 px-2.5 py-0.5 rounded-full glass-panel-strong text-[9px] font-extrabold uppercase tracking-wider text-cyan-300">
                                <?php echo htmlspecialchars($c['category'] ?? 'BEU B.Tech'); ?>
                            </span>
                        </div>
                        <div class="p-3.5 space-y-1.5">
                            <h3 class="text-xs font-extrabold text-white line-clamp-2 min-h-[32px] leading-snug"><?php echo htmlspecialchars($c['title']); ?></h3>
                        </div>
                    </a>
                    <div class="px-3.5 pb-3.5 flex items-center justify-between gap-2">
                        <div>
                            <span class="text-sm font-black text-white"><?php echo $price <= 0 ? 'FREE' : '₹' . number_format($price); ?></span>
                            <?php if ($mrp > $price): ?>
                                <span class="text-[10px] text-slate-400 line-through ml-1">₹<?php echo number_format($mrp); ?></span>
                            <?php endif; ?>
                        </div>
                        <?php if ($isEnrolled): ?>
                            <a href="watch.php?course_id=<?php echo $cid; ?>" class="px-3 py-1.5 rounded-xl bg-emerald-500/20 border border-emerald-400/35 text-emerald-300 text-[10px] font-extrabold uppercase">Watch</a>
                        <?php else: ?>
                            <a href="buy.php?course_id=<?php echo $cid; ?>" class="btn-glow px-3 py-1.5 rounded-xl text-[10px] font-extrabold uppercase"><?php echo $price <= 0 ? 'Enroll' : 'Buy'; ?></a>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- Popular Courses Grid -->
    <div class="space-y-3">
        <div class="flex items-center justify-between px-1">
            <h2 class="text-xs font-extrabold uppercase tracking-widest text-slate-300">Recommended For You</h2>
            <a href="course.php?sort=popular" class="text-[11px] font-bold text-cyan-300 hover:underline">Browse Catalog</a>
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3.5">
            <?php foreach ($popular_courses as $c):
                $cid = (int)$c['id'];
                $price = (float)($c['price'] ?? 0);
                $mrp = (float)($c['mrp'] ?? 0);
                $isEnrolled = in_array($cid, $enrolled_ids, true);
                $img = trim($c['image'] ?? '');
            ?>
                <div class="glass-panel rounded-3xl overflow-hidden flex flex-col justify-between hover:border-cyan-400/40 transition">
                    <a href="course_detail.php?id=<?php echo $cid; ?>" class="flex sm:block items-center">
                        <div class="w-28 h-24 sm:w-full sm:h-36 shrink-0 bg-slate-900/70 relative overflow-hidden">
                            <?php if ($img !== '' && file_exists(__DIR__ . '/uploads/' . $img)): ?>
                                <img src="uploads/<?php echo htmlspecialchars($img); ?>" alt="" class="w-full h-full object-cover">
                            <?php else: ?>
                                <div class="w-full h-full bg-gradient-to-br from-indigo-600/30 to-cyan-500/25 flex items-center justify-center">
                                    <i class="fas fa-graduation-cap text-2xl text-indigo-300/70"></i>
                                </div>
                            <?php endif; ?>
                        </div>
                        <div class="p-3.5 flex-1 min-w-0">
                            <span class="text-[9px] font-extrabold uppercase tracking-widest text-cyan-300"><?php echo htmlspecialchars($c['category'] ?? 'BEU'); ?></span>
                            <h3 class="text-xs sm:text-sm font-extrabold text-white line-clamp-2 mt-0.5"><?php echo htmlspecialchars($c['title']); ?></h3>
                        </div>
                    </a>
                    <div class="px-3.5 pb-3.5 pt-1 flex items-center justify-between border-t border-white/10">
                        <div>
                            <span class="text-sm font-black text-white"><?php echo $price <= 0 ? 'FREE' : '₹' . number_format($price); ?></span>
                            <?php if ($mrp > $price): ?>
                                <span class="text-[10px] text-slate-400 line-through ml-1">₹<?php echo number_format($mrp); ?></span>
                            <?php endif; ?>
                        </div>
                        <div class="flex items-center gap-2">
                            <a href="course_detail.php?id=<?php echo $cid; ?>" class="glass-pill px-2.5 py-1.5 rounded-xl text-[10px] font-bold text-slate-200 hover:bg-white/15">Details</a>
                            <?php if ($isEnrolled): ?>
                                <a href="watch.php?course_id=<?php echo $cid; ?>" class="px-3 py-1.5 rounded-xl bg-emerald-500/20 border border-emerald-400/35 text-emerald-300 text-[10px] font-extrabold uppercase">Open</a>
                            <?php else: ?>
                                <a href="buy.php?course_id=<?php echo $cid; ?>" class="btn-glow px-3 py-1.5 rounded-xl text-[10px] font-extrabold uppercase"><?php echo $price <= 0 ? 'Enroll' : 'Buy Now'; ?></a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/common/bottom.php'; ?>
