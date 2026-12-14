<?php
// /mycourses.php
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

<div id="my_courses_container" class="pb-16">
    <div class="bg-[#0284C7]/5 p-4 border-b border-gray-100 flex items-center justify-between">
        <div>
            <h1 class="text-sm font-black uppercase tracking-widest text-[#0284C7]">My Learnings</h1>
            <p class="text-[10px] text-gray-400 uppercase tracking-wider mt-0.5">
                <?php echo count($my_courses); ?> enrolled course(s)
            </p>
        </div>
        <a href="course.php" class="text-xs font-bold text-indigo-600 uppercase tracking-wider">
            <i class="fas fa-compass mr-1"></i> Catalog
        </a>
    </div>

    <div class="p-4 space-y-4">
        <?php if (!empty($my_courses)): ?>
            <?php foreach ($my_courses as $course):
                $prog = get_course_progress($db, (int)$user_id, (int)$course['id']);
                $cert_stmt = $db->prepare("SELECT certificate_code FROM certificates WHERE user_id = ? AND course_id = ? LIMIT 1");
                $cert_stmt->execute([$user_id, $course['id']]);
                $cert_code = $cert_stmt->fetchColumn();
            ?>
                <div id="purchased_course_<?php echo $course['id']; ?>" class="bg-white border border-slate-100 rounded-2xl shadow-sm overflow-hidden">
                    <div class="flex flex-row">
                        <div class="w-32 sm:w-36 aspect-[16/9] bg-slate-100 flex-shrink-0">
                            <img src="uploads/courses/<?php echo htmlspecialchars($course['image']); ?>" class="w-full h-full object-cover" alt="<?php echo htmlspecialchars($course['title']); ?>" referrerpolicy="no-referrer">
                        </div>
                        <div class="flex-1 p-3 flex flex-col justify-between min-w-0">
                            <div>
                                <h3 class="font-bold text-xs text-slate-900 line-clamp-2 leading-tight"><?php echo htmlspecialchars($course['title']); ?></h3>
                                <p class="text-[10px] text-slate-400 font-semibold mt-1">
                                    <?php echo $prog['completed_videos']; ?> / <?php echo $prog['total_videos']; ?> lectures • <?php echo $prog['percent']; ?>%
                                </p>
                            </div>
                            <div class="w-full h-1.5 bg-slate-100 rounded-full mt-2 overflow-hidden">
                                <div class="h-full bg-indigo-600 rounded-full transition-all" style="width: <?php echo $prog['percent']; ?>%;"></div>
                            </div>
                        </div>
                    </div>
                    <div class="px-3 py-2.5 bg-slate-50 border-t border-slate-100 flex items-center justify-between gap-2">
                        <span class="text-[9px] text-slate-400 font-bold uppercase">Enrolled <?php echo date('M d, Y', strtotime($course['purchase_date'])); ?></span>
                        <div class="flex items-center gap-2">
                            <?php if ($cert_code): ?>
                                <a href="certificate.php?code=<?php echo urlencode($cert_code); ?>" class="px-3 py-1.5 bg-amber-50 text-amber-700 border border-amber-200 rounded-xl text-[10px] font-black uppercase">
                                    <i class="fas fa-award mr-1"></i> Certificate
                                </a>
                            <?php endif; ?>
                            <a href="watch.php?course_id=<?php echo $course['id']; ?><?php echo $prog['last_video_id'] ? '&video_id=' . $prog['last_video_id'] : ''; ?>" class="bg-indigo-600 text-white px-4 py-1.5 rounded-xl text-[10px] font-black uppercase tracking-wider hover:bg-indigo-700">
                                <?php echo $prog['percent'] > 0 ? 'Resume' : 'Start'; ?> <i class="fas fa-play ml-1"></i>
                            </a>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div id="no_courses" class="text-center py-14 px-4 bg-white border border-dashed border-slate-200 rounded-2xl">
                <i class="fas fa-graduation-cap text-slate-300 text-4xl mb-3 block"></i>
                <h3 class="font-bold text-sm text-slate-700 mb-1">No Enrolled Courses Yet</h3>
                <p class="text-xs text-slate-400 mb-5 leading-relaxed">Browse our BEU courses, try free demo lessons, and enroll anytime.</p>
                <a href="course.php" class="bg-indigo-600 text-white text-xs font-black uppercase tracking-widest px-6 py-3 rounded-xl shadow-sm inline-block">
                    Explore Catalog <i class="fas fa-arrow-right ml-1"></i>
                </a>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/common/bottom.php'; ?>
