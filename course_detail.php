<?php
require_once __DIR__ . '/common/config.php';
$course_id = intval($_GET['id'] ?? 0);
if ($course_id <= 0) {
    header('Location: course.php');
    exit;
}

$stmt = $db->prepare("SELECT * FROM courses WHERE id = ? LIMIT 1");
$stmt->execute([$course_id]);
$course = $stmt->fetch();
if (!$course) {
    header('Location: course.php');
    exit;
}

$page_title = $course['title'];
require_once __DIR__ . '/common/header.php';

$is_enrolled = !empty($user_id) && has_course_access($db, (int)$user_id, $course_id);
if (!is_admin_logged_in() && (intval($course['is_hidden'] ?? 0) === 1 || (is_paid_courses_hidden($db) && floatval($course['price'] ?? 0) > 0 && !$is_enrolled))) {
    echo '<script>window.location.href="course.php";</script>';
    exit;
}
$ch_stmt = $db->prepare("SELECT * FROM chapters WHERE course_id = ? ORDER BY id ASC");
$ch_stmt->execute([$course_id]);
$chapters = $ch_stmt->fetchAll();

// Find first free demo video if not enrolled
$demo_video = null;
$v_count = 0;
try {
    $vc_stmt = $db->prepare("SELECT COUNT(*) FROM videos v JOIN chapters c ON c.id = v.chapter_id WHERE c.course_id = ?");
    $vc_stmt->execute([$course_id]);
    $v_count = (int)$vc_stmt->fetchColumn();

    $dv_stmt = $db->prepare("SELECT v.id, v.title FROM videos v JOIN chapters c ON c.id = v.chapter_id WHERE c.course_id = ? AND v.is_free_preview = 1 ORDER BY v.id ASC LIMIT 1");
    $dv_stmt->execute([$course_id]);
    $demo_video = $dv_stmt->fetch();
} catch (Exception $e) {}

$price = (float)($course['price'] ?? 0);
$mrp = (float)($course['mrp'] ?? 0);
$discount_pct = ($mrp > $price && $mrp > 0) ? round((($mrp - $price) / $mrp) * 100) : 0;
$img = trim($course['image'] ?? '');
?>

<div class="w-full max-w-3xl mx-auto px-3 sm:px-5 pt-4 pb-44 space-y-5 min-w-0">

    <!-- Hero Thumbnail Card -->
    <div class="glass-panel-strong rounded-3xl overflow-hidden shadow-2xl">
        <div class="h-52 sm:h-64 relative bg-slate-900/80">
            <?php if ($img !== '' && file_exists(__DIR__ . '/uploads/' . $img)): ?>
                <img src="uploads/<?php echo htmlspecialchars($img); ?>" alt="" class="w-full h-full object-cover">
                <div class="absolute inset-0 bg-gradient-to-t from-slate-950/90 via-slate-950/20 to-transparent"></div>
            <?php else: ?>
                <div class="w-full h-full bg-gradient-to-br from-cyan-600/35 via-indigo-700/40 to-violet-800/45 flex items-center justify-center">
                    <i class="fas fa-graduation-cap text-5xl text-cyan-300/60"></i>
                </div>
            <?php endif; ?>

            <a href="course.php" class="absolute top-4 left-4 w-9 h-9 rounded-xl glass-panel-strong flex items-center justify-center text-white hover:text-cyan-300">
                <i class="fas fa-arrow-left text-xs"></i>
            </a>

            <?php if ($discount_pct > 0): ?>
                <span class="absolute top-4 right-4 px-3 py-1 rounded-full bg-emerald-500 text-white text-[10px] font-black uppercase tracking-wider shadow-lg">
                    <?php echo $discount_pct; ?>% OFF
                </span>
            <?php endif; ?>
        </div>

        <div class="p-5 sm:p-6 space-y-4">
            <div class="flex flex-wrap items-center gap-2">
                <span class="px-2.5 py-0.5 rounded-full bg-cyan-500/20 border border-cyan-400/35 text-cyan-300 text-[10px] font-extrabold uppercase tracking-widest">
                    <?php echo htmlspecialchars($course['category'] ?? 'BEU Patna'); ?>
                </span>
                <span class="glass-pill px-2.5 py-0.5 rounded-full text-[10px] font-bold text-slate-300">
                    <i class="fas fa-layer-group text-indigo-400 mr-1"></i> <?php echo count($chapters); ?> Modules • <?php echo $v_count; ?> Lessons
                </span>
            </div>

            <h1 class="text-xl sm:text-2xl font-extrabold text-white leading-tight"><?php echo htmlspecialchars($course['title']); ?></h1>

            <p class="text-xs sm:text-sm text-slate-300 leading-relaxed"><?php echo nl2br(htmlspecialchars($course['description'] ?? '')); ?></p>

            <?php if ($demo_video && !$is_enrolled): ?>
                <a href="watch.php?course_id=<?php echo $course_id; ?>&video_id=<?php echo (int)$demo_video['id']; ?>"
                   class="w-full glass-pill hover:bg-white/15 py-3 px-4 rounded-2xl flex items-center justify-between transition border border-cyan-400/30">
                    <div class="flex items-center gap-2.5">
                        <span class="w-8 h-8 rounded-xl bg-cyan-500/25 text-cyan-300 flex items-center justify-center"><i class="fas fa-play text-xs"></i></span>
                        <div>
                            <span class="text-[10px] font-extrabold uppercase text-cyan-300 block">Watch Free Demo Lesson</span>
                            <span class="text-xs font-bold text-white"><?php echo htmlspecialchars($demo_video['title']); ?></span>
                        </div>
                    </div>
                    <i class="fas fa-chevron-right text-xs text-slate-400"></i>
                </a>
            <?php endif; ?>
        </div>
    </div>

    <!-- Course Curriculum / Modules -->
    <div class="glass-panel rounded-3xl p-5 space-y-3">
        <h2 class="text-xs font-extrabold uppercase tracking-widest text-cyan-300 flex items-center gap-2">
            <i class="fas fa-list-ul"></i> Course Curriculum
        </h2>
        <?php if (!empty($chapters)): ?>
            <div class="space-y-2.5">
                <?php foreach ($chapters as $idx => $ch):
                    $v_stmt = $db->prepare("SELECT id, title, is_free_preview FROM videos WHERE chapter_id = ? ORDER BY id ASC");
                    $v_stmt->execute([$ch['id']]);
                    $ch_videos = $v_stmt->fetchAll();
                ?>
                    <div class="p-3.5 rounded-2xl bg-white/5 border border-white/10 space-y-2">
                        <div class="flex items-center justify-between">
                            <h3 class="text-xs sm:text-sm font-extrabold text-white">
                                <span class="text-cyan-300 mr-1.5">0<?php echo $idx + 1; ?>.</span>
                                <?php echo htmlspecialchars($ch['title']); ?>
                            </h3>
                            <span class="text-[10px] font-bold text-slate-400"><?php echo count($ch_videos); ?> Videos</span>
                        </div>
                        <?php if (!empty($ch_videos)): ?>
                            <div class="space-y-1.5 pt-1">
                                <?php foreach ($ch_videos as $vid):
                                    $can_open = $is_enrolled || !empty($vid['is_free_preview']);
                                ?>
                                    <?php if ($can_open): ?>
                                        <a href="watch.php?course_id=<?php echo $course_id; ?>&video_id=<?php echo (int)$vid['id']; ?>" class="flex items-center justify-between p-2 rounded-xl bg-white/5 hover:bg-cyan-500/15 text-xs transition">
                                            <span class="text-slate-200 font-semibold flex items-center gap-2">
                                                <i class="fas fa-play-circle text-cyan-400"></i>
                                                <?php echo htmlspecialchars($vid['title']); ?>
                                            </span>
                                            <span class="text-[10px] font-extrabold uppercase <?php echo $is_enrolled ? 'text-emerald-300' : 'text-cyan-300'; ?>">
                                                <?php echo $is_enrolled ? 'Play' : 'Free Demo'; ?>
                                            </span>
                                        </a>
                                    <?php else: ?>
                                        <a href="buy.php?course_id=<?php echo $course_id; ?>" class="flex items-center justify-between p-2 rounded-xl bg-white/5 text-xs opacity-80 hover:opacity-100">
                                            <span class="text-slate-300 flex items-center gap-2">
                                                <i class="fas fa-lock text-amber-400 text-[10px]"></i>
                                                <?php echo htmlspecialchars($vid['title']); ?>
                                            </span>
                                            <span class="text-[10px] font-bold text-amber-300">Unlock</span>
                                        </a>
                                    <?php endif; ?>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <p class="text-xs text-slate-400">Modules are being added to this batch.</p>
        <?php endif; ?>
    </div>
</div>

<!-- Sticky Glass Action Bar (Positioned cleanly above mobile bottom navbar) -->
<div class="fixed bottom-[78px] sm:bottom-[84px] left-0 right-0 z-40 px-3 sm:px-4 pointer-events-none">
    <div class="max-w-3xl mx-auto glass-panel-strong rounded-2xl p-3 sm:p-3.5 flex flex-wrap sm:flex-nowrap items-center justify-between gap-3 shadow-2xl border border-cyan-400/25 pointer-events-auto">
        <?php if ($is_enrolled): ?>
            <div class="min-w-0">
                <span class="text-[10px] font-extrabold uppercase tracking-wider text-emerald-400 block">Enrolled</span>
                <span class="text-xs font-bold text-white">Full Course Unlocked</span>
            </div>
            <a href="watch.php?course_id=<?php echo $course_id; ?>" class="btn-glow px-5 py-2.5 sm:py-3 rounded-xl text-xs font-extrabold uppercase tracking-wider shrink-0">
                Start Learning <i class="fas fa-play ml-1"></i>
            </a>
        <?php else: ?>
            <div class="min-w-0">
                <div class="flex items-baseline gap-2">
                    <span class="text-base sm:text-lg font-black text-white"><?php echo $price <= 0 ? 'FREE' : '₹' . number_format($price); ?></span>
                    <?php if ($mrp > $price): ?>
                        <span class="text-xs text-slate-400 line-through">₹<?php echo number_format($mrp); ?></span>
                    <?php endif; ?>
                </div>
                <span class="text-[10px] font-semibold text-slate-300 block truncate">Videos + PDFs + Quizzes + Certificate</span>
            </div>
            <a href="buy.php?course_id=<?php echo $course_id; ?>" class="btn-glow px-5 py-2.5 sm:py-3 rounded-xl text-xs font-extrabold uppercase tracking-wider shrink-0">
                <?php echo $price <= 0 ? 'Enroll Free' : 'Buy Premium'; ?> <i class="fas fa-bolt ml-1"></i>
            </a>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/common/bottom.php'; ?>
