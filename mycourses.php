<?php
// /mycourses.php — Enrolled Courses + Offline Vault Quick Access (Crystal Glass UI)
require_once __DIR__ . '/common/header.php';

$my_courses = [];
if ($user_logged_in && !empty($_SESSION['user_id'])) {
    $user_id = (int)$_SESSION['user_id'];
    try {
        $stmt = $db->prepare("
            SELECT courses.*, MAX(orders.created_at) AS purchase_date
            FROM orders
            JOIN courses ON orders.course_id = courses.id
            WHERE orders.user_id = ? AND orders.status = 'success'
            GROUP BY courses.id
            ORDER BY MAX(orders.id) DESC
        ");
        $stmt->execute([$user_id]);
        $my_courses = $stmt->fetchAll();
    } catch (Exception $e) {
        $my_courses = [];
    }
}
?>

<div id="my_courses_container" class="w-full max-w-5xl mx-auto px-3 sm:px-5 pt-4 pb-24 space-y-5 min-w-0">
    <div class="glass-panel-strong rounded-3xl p-4 sm:p-5 flex flex-wrap items-center justify-between gap-3">
        <div>
            <span class="text-[10px] font-black uppercase tracking-widest text-cyan-300">Active Enrollments</span>
            <h1 class="text-lg sm:text-xl font-extrabold text-white">My Learning Batches</h1>
            <p class="text-[11px] text-slate-400 mt-0.5"><?php echo count($my_courses); ?> enrolled course(s)</p>
        </div>
        <div class="flex gap-2">
            <a href="vault.php" class="px-3.5 py-2 rounded-xl bg-emerald-500/20 border border-emerald-400/35 text-emerald-300 text-xs font-extrabold uppercase">
                <i class="fas fa-shield-alt mr-1"></i> Offline Vault
            </a>
            <a href="course.php" class="btn-glow px-3.5 py-2 rounded-xl text-xs font-extrabold uppercase">
                <i class="fas fa-compass mr-1"></i> Catalog
            </a>
        </div>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <?php if (!empty($my_courses)): ?>
            <?php foreach ($my_courses as $course):
                $prog = get_course_progress($db, (int)$user_id, (int)$course['id']);
                $cert_stmt = $db->prepare("SELECT certificate_code FROM certificates WHERE user_id = ? AND course_id = ? LIMIT 1");
                $cert_stmt->execute([$user_id, $course['id']]);
                $cert_code = $cert_stmt->fetchColumn();
            ?>
                <div id="purchased_course_<?php echo (int)$course['id']; ?>" class="glass-panel rounded-3xl overflow-hidden flex flex-col justify-between">
                    <div class="flex flex-row">
                        <div class="w-28 sm:w-36 aspect-[16/9] bg-slate-900/60 shrink-0 overflow-hidden">
                            <?php if (!empty($course['image']) && file_exists(__DIR__ . '/uploads/courses/' . $course['image'])): ?>
                                <img src="uploads/courses/<?php echo htmlspecialchars($course['image']); ?>" class="w-full h-full object-cover" alt="" referrerpolicy="no-referrer">
                            <?php else: ?>
                                <div class="w-full h-full bg-gradient-to-br from-cyan-500/25 to-indigo-600/30 flex items-center justify-center text-cyan-300 text-xl">
                                    <i class="fas fa-graduation-cap"></i>
                                </div>
                            <?php endif; ?>
                        </div>
                        <div class="flex-1 p-3.5 flex flex-col justify-between min-w-0">
                            <div>
                                <h3 class="font-extrabold text-xs sm:text-sm text-white line-clamp-2 leading-tight"><?php echo htmlspecialchars($course['title']); ?></h3>
                                <p class="text-[10px] text-slate-400 font-bold mt-1">
                                    <?php echo $prog['completed_videos']; ?> / <?php echo $prog['total_videos']; ?> lectures &bull; <?php echo $prog['percent']; ?>%
                                </p>
                            </div>
                            <div class="w-full h-1.5 bg-white/10 rounded-full mt-2 overflow-hidden">
                                <div class="h-full bg-gradient-to-r from-cyan-400 to-emerald-400 rounded-full transition-all" style="width: <?php echo $prog['percent']; ?>%;"></div>
                            </div>
                        </div>
                    </div>
                    <div class="px-4 py-2.5 bg-white/5 border-t border-white/10 flex items-center justify-between gap-2">
                        <span class="text-[10px] text-slate-400 font-bold">Enrolled <?php echo date('M d, Y', strtotime($course['purchase_date'])); ?></span>
                        <div class="flex items-center gap-2">
                            <?php if ($cert_code): ?>
                                <a href="certificate.php?code=<?php echo urlencode($cert_code); ?>" class="px-3 py-1.5 rounded-xl bg-amber-500/20 text-amber-300 text-[10px] font-black uppercase">
                                    <i class="fas fa-award mr-1"></i> Cert
                                </a>
                            <?php endif; ?>
                            <a href="watch.php?course_id=<?php echo (int)$course['id']; ?><?php echo $prog['last_video_id'] ? '&video_id=' . $prog['last_video_id'] : ''; ?>" class="btn-glow px-4 py-1.5 rounded-xl text-[10px] font-black uppercase">
                                <?php echo $prog['percent'] > 0 ? 'Resume' : 'Start'; ?> <i class="fas fa-play ml-1"></i>
                            </a>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div id="no_courses" class="col-span-full text-center py-14 px-4 glass-panel rounded-3xl">
                <i class="fas fa-graduation-cap text-slate-400 text-4xl mb-3 block"></i>
                <h3 class="font-extrabold text-sm text-white mb-1">No Enrolled Courses Yet</h3>
                <p class="text-xs text-slate-400 mb-5">Browse BEU courses, try free lessons, and unlock anytime.</p>
                <a href="course.php" class="btn-glow text-xs font-black uppercase px-6 py-3 rounded-xl inline-block">
                    Explore Catalog <i class="fas fa-arrow-right ml-1"></i>
                </a>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/common/bottom.php'; ?>
