<?php
// /admin/progress.php
require_once __DIR__ . '/common/header.php';

// Fetch all registered users
$users = $db->query("SELECT * FROM users ORDER BY name ASC")->fetchAll();

$selected_user_id = intval($_GET['user_id'] ?? ($users[0]['id'] ?? 0));
$user_info = null;
$purchased_courses = [];
$video_progress = [];
$quiz_attempts = [];

if ($selected_user_id > 0) {
    // Get user details
    $stmt = $db->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$selected_user_id]);
    $user_info = $stmt->fetch();
    
    if ($user_info) {
        // Fetch purchased courses
        $stmt_courses = $db->prepare("SELECT c.* FROM courses c JOIN orders o ON c.id = o.course_id WHERE o.user_id = ? AND o.status = 'success'");
        $stmt_courses->execute([$selected_user_id]);
        $purchased_courses = $stmt_courses->fetchAll();
        
        // Fetch video progress tracking details
        $stmt_prog = $db->prepare("SELECT vp.*, v.title as video_title, ch.title as chapter_title, c.title as course_title FROM video_progress vp JOIN videos v ON vp.video_id = v.id JOIN chapters ch ON v.chapter_id = ch.id JOIN courses c ON ch.course_id = c.id WHERE vp.user_id = ? ORDER BY vp.updated_at DESC");
        $stmt_prog->execute([$selected_user_id]);
        $video_progress = $stmt_prog->fetchAll();
        
        // Fetch quiz attempt details
        $stmt_quiz = $db->prepare("SELECT qa.*, ch.title as chapter_title, c.title as course_title FROM quiz_attempts qa JOIN chapters ch ON qa.chapter_id = ch.id JOIN courses c ON ch.course_id = c.id WHERE qa.user_id = ? ORDER BY qa.attempted_at DESC");
        $stmt_quiz->execute([$selected_user_id]);
        $quiz_attempts = $stmt_quiz->fetchAll();
    }
}
?>

<div class="max-w-6xl mx-auto p-4 md:p-6">
    <div class="flex items-center space-x-2 mb-6">
        <div class="w-10 h-10 bg-[#0284C7] text-white flex items-center justify-center text-lg font-bold rounded-xl shadow-md">
            <i class="fas fa-chart-line"></i>
        </div>
        <div>
            <h1 class="text-xl font-black uppercase tracking-wider text-slate-800">User Learning Progress</h1>
            <p class="text-xs text-slate-500">Monitor course watch completions and quiz/test scores for each user</p>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        <!-- Users List -->
        <div class="lg:col-span-4">
            <div class="bg-white p-5 rounded-2xl shadow-sm border border-slate-150 sticky top-20">
                <h2 class="text-xs font-black uppercase tracking-widest text-slate-400 mb-4 border-b border-slate-100 pb-2">Select Student</h2>
                
                <?php if (empty($users)): ?>
                    <p class="text-xs text-slate-400 text-center py-4">No registered users found.</p>
                <?php else: ?>
                    <div class="space-y-2 max-h-[500px] overflow-y-auto pr-2">
                        <?php foreach ($users as $u): ?>
                            <a href="progress.php?user_id=<?php echo $u['id']; ?>" class="block p-3 rounded-xl border transition-all <?php echo $selected_user_id == $u['id'] ? 'bg-[#0284C7]/10 border-[#0284C7] text-[#0284C7]' : 'bg-slate-50 border-slate-100 text-slate-700 hover:bg-slate-100'; ?>">
                                <div class="font-bold text-xs truncate"><?php echo htmlspecialchars($u['name']); ?></div>
                                <div class="text-[9px] uppercase tracking-wider text-slate-400 mt-1 font-bold"><?php echo htmlspecialchars($u['email']); ?></div>
                            </a>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Student Analytics Panel -->
        <div class="lg:col-span-8">
            <?php if (!$user_info): ?>
                <div class="bg-white p-12 rounded-2xl shadow-sm border border-slate-150 flex flex-col items-center justify-center text-center text-slate-400">
                    <i class="fas fa-graduation-cap text-4xl mb-3"></i>
                    <p class="text-sm">Please select a student from the sidebar to view their detailed learning stats.</p>
                </div>
            <?php else: ?>
                <div class="space-y-6">
                    <!-- Header Summary Card -->
                    <div class="bg-gradient-to-r from-sky-500 to-indigo-600 p-6 rounded-2xl shadow-md text-white">
                        <div class="flex justify-between items-start">
                            <div>
                                <h2 class="text-lg font-black tracking-tight leading-none mb-1"><?php echo htmlspecialchars($user_info['name']); ?></h2>
                                <p class="text-xs text-sky-100"><?php echo htmlspecialchars($user_info['email']); ?> • <?php echo htmlspecialchars($user_info['phone']); ?></p>
                            </div>
                            <span class="bg-white/20 px-2.5 py-1 text-[8px] uppercase tracking-widest font-black rounded-full">STUDENT ID: <?php echo $user_info['id']; ?></span>
                        </div>
                    </div>

                    <!-- Enrolled Courses & Completion Percentages -->
                    <div class="bg-white p-5 rounded-2xl shadow-sm border border-slate-150">
                        <h2 class="text-xs font-black uppercase tracking-widest text-slate-400 mb-4 border-b border-slate-100 pb-2">Enrolled Courses Completion</h2>
                        
                        <?php if (empty($purchased_courses)): ?>
                            <p class="text-xs text-slate-400 py-4 text-center">No successful course enrollments found for this student.</p>
                        <?php else: ?>
                            <div class="space-y-4">
                                <?php foreach ($purchased_courses as $c): 
                                    // Calculate completion: Count total videos in course, then count user-completed videos
                                    $stmt_tot = $db->prepare("SELECT COUNT(*) FROM videos v JOIN chapters ch ON v.chapter_id = ch.id WHERE ch.course_id = ?");
                                    $stmt_tot->execute([$c['id']]);
                                    $total_videos = intval($stmt_tot->fetchColumn());
                                    
                                    $completed_videos = 0;
                                    if ($total_videos > 0) {
                                        $stmt_done = $db->prepare("SELECT COUNT(*) FROM video_progress vp JOIN videos v ON vp.video_id = v.id JOIN chapters ch ON v.chapter_id = ch.id WHERE ch.course_id = ? AND vp.user_id = ? AND vp.completed = 1");
                                        $stmt_done->execute([$c['id'], $selected_user_id]);
                                        $completed_videos = intval($stmt_done->fetchColumn());
                                    }
                                    
                                    $percentage = $total_videos > 0 ? round(($completed_videos / $total_videos) * 100) : 0;
                                    ?>
                                    <div class="p-4 border border-slate-100 bg-slate-50 rounded-xl">
                                        <div class="flex justify-between items-center mb-2">
                                            <h3 class="font-bold text-xs text-slate-800"><?php echo htmlspecialchars($c['title']); ?></h3>
                                            <span class="text-xs font-black text-[#0284C7]"><?php echo $percentage; ?>% Completed</span>
                                        </div>
                                        <div class="w-full bg-slate-200 h-2 rounded-full overflow-hidden">
                                            <div class="bg-[#0284C7] h-full" style="width: <?php echo $percentage; ?>%"></div>
                                        </div>
                                        <div class="text-[9px] text-slate-400 uppercase font-black tracking-wider mt-2">
                                            Videos Watched: <?php echo $completed_videos; ?> / <?php echo $total_videos; ?>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>

                    <!-- Video Progress Details -->
                    <div class="bg-white p-5 rounded-2xl shadow-sm border border-slate-150">
                        <h2 class="text-xs font-black uppercase tracking-widest text-slate-400 mb-4 border-b border-slate-100 pb-2">Video Watch Logs</h2>
                        
                        <?php if (empty($video_progress)): ?>
                            <p class="text-xs text-slate-400 py-4 text-center">No video watching activity logged yet.</p>
                        <?php else: ?>
                            <div class="space-y-3 max-h-[300px] overflow-y-auto pr-1">
                                <?php foreach ($video_progress as $prog): ?>
                                    <div class="p-3 border border-slate-100 bg-slate-50 rounded-xl flex justify-between items-center text-xs">
                                        <div>
                                            <h4 class="font-bold text-slate-800"><?php echo htmlspecialchars($prog['video_title']); ?></h4>
                                            <p class="text-[9px] uppercase tracking-wider text-slate-400 mt-0.5">Chapter: <?php echo htmlspecialchars($prog['chapter_title']); ?> • Course: <?php echo htmlspecialchars($prog['course_title']); ?></p>
                                        </div>
                                        <div class="text-right flex-shrink-0">
                                            <span class="inline-block text-[8px] font-black uppercase px-2 py-0.5 rounded-full tracking-wider <?php echo $prog['completed'] ? 'bg-green-50 text-green-700 border border-green-100' : 'bg-amber-50 text-amber-700 border border-amber-100'; ?>">
                                                <?php echo $prog['completed'] ? 'Watched' : 'Resumed (' . round($prog['progress_seconds']) . 's)'; ?>
                                            </span>
                                            <span class="block text-[8px] text-slate-400 mt-1 font-bold"><?php echo date('Y-m-d H:i', strtotime($prog['updated_at'])); ?></span>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>

                    <!-- Quiz Attempts Logs -->
                    <div class="bg-white p-5 rounded-2xl shadow-sm border border-slate-150">
                        <h2 class="text-xs font-black uppercase tracking-widest text-slate-400 mb-4 border-b border-slate-100 pb-2">Quiz / Test Performance</h2>
                        
                        <?php if (empty($quiz_attempts)): ?>
                            <p class="text-xs text-slate-400 py-4 text-center">No quiz attempts logged yet.</p>
                        <?php else: ?>
                            <div class="space-y-3 max-h-[300px] overflow-y-auto pr-1">
                                <?php foreach ($quiz_attempts as $att): ?>
                                    <div class="p-3 border border-slate-100 bg-slate-50 rounded-xl flex justify-between items-center text-xs">
                                        <div>
                                            <h4 class="font-bold text-slate-800">Quiz: <?php echo htmlspecialchars($att['chapter_title']); ?></h4>
                                            <p class="text-[9px] uppercase tracking-wider text-slate-400 mt-0.5">Course: <?php echo htmlspecialchars($att['course_title']); ?></p>
                                        </div>
                                        <div class="text-right">
                                            <div class="font-black text-sm text-[#0284C7]"><?php echo $att['score']; ?> / <?php echo $att['total_questions']; ?></div>
                                            <span class="block text-[8px] text-slate-400 mt-1 font-bold"><?php echo date('Y-m-d', strtotime($att['attempted_at'])); ?></span>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php
require_once __DIR__ . '/common/bottom.php';
?>
