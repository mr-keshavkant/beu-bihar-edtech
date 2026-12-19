<?php
// /admin/discussions.php
require_once __DIR__ . '/common/header.php';

$success_msg = '';
$error_msg = '';

// Handle actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $error_msg = 'Security token expired. Please refresh and try again.';
    } elseif (isset($_POST['action'])) {
        if ($_POST['action'] === 'add_reply') {
            $course_id = intval($_POST['course_id'] ?? 0);
            $parent_id = intval($_POST['parent_id'] ?? 0);
            $message = trim($_POST['message'] ?? '');
            
            if ($course_id <= 0 || $parent_id <= 0 || empty($message)) {
                $error_msg = 'Please fill in a valid response message.';
            } else {
                try {
                    // Use parent thread's user_id to satisfy FOREIGN KEY(user_id) REFERENCES users(id) while setting is_admin=1
                    $stmt_uid = $db->prepare("SELECT user_id FROM discussions WHERE id = ?");
                    $stmt_uid->execute([$parent_id]);
                    $parent_uid = intval($stmt_uid->fetchColumn() ?: 0);
                    if ($parent_uid <= 0) {
                        $parent_uid = intval($db->query("SELECT id FROM users ORDER BY id ASC LIMIT 1")->fetchColumn() ?: 1);
                    }
                    $stmt = $db->prepare("INSERT INTO discussions (course_id, user_id, is_admin, message, parent_id, status) VALUES (?, ?, 1, ?, ?, 'approved')");
                    $stmt->execute([$course_id, $parent_uid, $message, $parent_id]);
                    $success_msg = 'Reply posted successfully!';
                } catch (Exception $e) {
                    $error_msg = 'Database error: ' . $e->getMessage();
                }
            }
        } elseif ($_POST['action'] === 'delete_post') {
            $post_id = intval($_POST['post_id'] ?? 0);
            try {
                // Delete post and all its replies
                $stmt = $db->prepare("DELETE FROM discussions WHERE id = ? OR parent_id = ?");
                $stmt->execute([$post_id, $post_id]);
                $success_msg = 'Comment thread deleted successfully!';
            } catch (Exception $e) {
                $error_msg = 'Database error: ' . $e->getMessage();
            }
        } elseif ($_POST['action'] === 'moderate_post') {
            $post_id = intval($_POST['post_id'] ?? 0);
            $status = $_POST['status'] ?? 'approved';
            try {
                $stmt = $db->prepare("UPDATE discussions SET status = ? WHERE id = ?");
                $stmt->execute([$status, $post_id]);
                $success_msg = 'Post status updated to ' . htmlspecialchars($status) . '!';
            } catch (Exception $e) {
                $error_msg = 'Database error: ' . $e->getMessage();
            }
        }
    }
}

// Fetch discussions grouped by course
$courses = $db->query("SELECT DISTINCT c.* FROM courses c JOIN discussions d ON c.id = d.course_id ORDER BY c.title ASC")->fetchAll();

$selected_course_id = intval($_GET['course_id'] ?? ($courses[0]['id'] ?? 0));

// Fetch primary forum questions for selected course
$parent_discussions = [];
if ($selected_course_id > 0) {
    $stmt = $db->prepare("SELECT d.*, u.name as user_name, u.email as user_email FROM discussions d LEFT JOIN users u ON d.user_id = u.id WHERE d.course_id = ? AND d.parent_id IS NULL ORDER BY d.created_at DESC");
    $stmt->execute([$selected_course_id]);
    $parent_discussions = $stmt->fetchAll();
}

// Fetch all replies
$replies = [];
if ($selected_course_id > 0) {
    $stmt = $db->prepare("SELECT d.*, u.name as user_name, u.email as user_email FROM discussions d LEFT JOIN users u ON d.user_id = u.id WHERE d.course_id = ? AND d.parent_id IS NOT NULL ORDER BY d.created_at ASC");
    $stmt->execute([$selected_course_id]);
    $raw_replies = $stmt->fetchAll();
    foreach ($raw_replies as $r) {
        $replies[$r['parent_id']][] = $r;
    }
}
?>

<div class="max-w-5xl mx-auto p-4 md:p-6">
    <div class="flex items-center space-x-2 mb-6">
        <div class="w-10 h-10 bg-[#0284C7] text-white flex items-center justify-center text-lg font-bold rounded-xl shadow-md">
            <i class="fas fa-comments"></i>
        </div>
        <div>
            <h1 class="text-xl font-black uppercase tracking-wider text-slate-800">Discussion Moderation</h1>
            <p class="text-xs text-slate-500">Monitor forum queries, reply as support team, and approve/delete posts</p>
        </div>
    </div>

    <!-- Alerts -->
    <?php if (!empty($success_msg)): ?>
        <div class="mb-6 p-4 bg-green-50 border border-green-200 text-green-700 text-xs font-bold uppercase tracking-wider text-center rounded-xl">
            <i class="fas fa-check-circle mr-1"></i> <?php echo htmlspecialchars($success_msg); ?>
        </div>
    <?php endif; ?>
    <?php if (!empty($error_msg)): ?>
        <div class="mb-6 p-4 bg-red-50 border border-red-200 text-red-700 text-xs font-bold uppercase tracking-wider text-center rounded-xl">
            <i class="fas fa-exclamation-triangle mr-1"></i> <?php echo htmlspecialchars($error_msg); ?>
        </div>
    <?php endif; ?>

    <!-- Course Select -->
    <div class="bg-white p-5 rounded-2xl shadow-sm border border-slate-150 mb-6">
        <form method="GET" class="flex flex-col md:flex-row md:items-end gap-4">
            <div class="flex-grow">
                <label class="block text-[10px] font-black uppercase tracking-widest text-slate-400 mb-2">Select Course Discussion Board</label>
                <select name="course_id" onchange="this.form.submit()" class="w-full bg-slate-50 border border-slate-200 px-4 py-3 text-xs font-bold rounded-xl focus:outline-none focus:border-[#0284C7] transition-all">
                    <?php if (empty($courses)): ?>
                        <option value="0">No Discussions Active Yet</option>
                    <?php else: ?>
                        <?php foreach ($courses as $c): ?>
                            <option value="<?php echo $c['id']; ?>" <?php echo $selected_course_id == $c['id'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($c['title']); ?>
                            </option>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </select>
            </div>
            <button type="submit" class="bg-[#0284C7] hover:bg-[#026c9c] text-white text-xs font-black uppercase tracking-widest px-6 py-3.5 rounded-xl shadow-md transition-all">
                Load Discussions
            </button>
        </form>
    </div>

    <?php if ($selected_course_id > 0): ?>
        <div class="bg-white p-5 rounded-2xl shadow-sm border border-slate-150">
            <h2 class="text-xs font-black uppercase tracking-widest text-slate-400 mb-4 border-b border-slate-100 pb-2">Active Discussion Threads (<?php echo count($parent_discussions); ?>)</h2>
            
            <?php if (empty($parent_discussions)): ?>
                <div class="flex flex-col items-center justify-center h-48 text-center text-slate-400">
                    <i class="far fa-comments text-3xl mb-2"></i>
                    <p class="text-xs">No questions raised by students on this board yet.</p>
                </div>
            <?php else: ?>
                <div class="space-y-6">
                    <?php foreach ($parent_discussions as $post): ?>
                        <div class="p-4 border border-slate-100 bg-slate-50 rounded-2xl">
                            <!-- Question Meta -->
                            <div class="flex justify-between items-start flex-wrap gap-2 mb-3">
                                <div>
                                    <h4 class="font-bold text-xs text-slate-800"><?php echo htmlspecialchars($post['user_name'] ?? 'Guest'); ?> (<?php echo htmlspecialchars($post['user_email'] ?? 'No email'); ?>)</h4>
                                    <p class="text-[9px] text-slate-400 mt-0.5">Posted on: <?php echo date('Y-m-d H:i', strtotime($post['created_at'])); ?></p>
                                </div>
                                
                                <div class="flex items-center space-x-2">
                                    <span class="text-[8px] font-black uppercase px-2 py-0.5 rounded-full tracking-wider <?php echo $post['status'] === 'approved' ? 'bg-green-50 text-green-700 border border-green-100' : 'bg-red-50 text-red-700 border border-red-100'; ?>">
                                        <?php echo htmlspecialchars($post['status']); ?>
                                    </span>
                                    
                                    <form method="POST" class="inline">
                                        <?php echo csrf_field(); ?>
                                        <input type="hidden" name="action" value="moderate_post">
                                        <input type="hidden" name="post_id" value="<?php echo $post['id']; ?>">
                                        <?php if ($post['status'] === 'approved'): ?>
                                            <input type="hidden" name="status" value="moderated">
                                            <button type="submit" class="bg-amber-50 text-amber-600 hover:bg-amber-100 px-2 py-1 text-[9px] font-bold uppercase rounded-lg transition-colors">
                                                Moderate
                                            </button>
                                        <?php else: ?>
                                            <input type="hidden" name="status" value="approved">
                                            <button type="submit" class="bg-green-50 text-green-600 hover:bg-green-100 px-2 py-1 text-[9px] font-bold uppercase rounded-lg transition-colors">
                                                Approve
                                            </button>
                                        <?php endif; ?>
                                    </form>

                                    <form method="POST" onsubmit="return confirm('Are you sure you want to delete this thread?');" class="inline">
                                        <?php echo csrf_field(); ?>
                                        <input type="hidden" name="action" value="delete_post">
                                        <input type="hidden" name="post_id" value="<?php echo $post['id']; ?>">
                                        <button type="submit" class="bg-red-50 text-red-600 hover:bg-red-100 p-1 px-2 text-[9px] font-bold uppercase rounded-lg transition-colors">
                                            <i class="fas fa-trash-alt"></i> Delete
                                        </button>
                                    </form>
                                </div>
                            </div>

                            <!-- Question Content -->
                            <p class="text-xs text-slate-800 bg-white p-3 border border-slate-100 rounded-xl mb-4 font-semibold"><?php echo nl2br(htmlspecialchars($post['message'])); ?></p>

                            <!-- Replies list -->
                            <?php if (isset($replies[$post['id']])): ?>
                                <div class="ml-6 space-y-3 mb-4">
                                    <?php foreach ($replies[$post['id']] as $rep): ?>
                                        <div class="p-3 border border-slate-100 bg-slate-100/50 rounded-xl">
                                            <div class="flex justify-between items-center mb-1">
                                                <div class="flex items-center space-x-1.5">
                                                    <?php if ($rep['is_admin']): ?>
                                                        <span class="bg-[#0284C7] text-white text-[8px] font-black uppercase px-1.5 py-0.5 rounded-md tracking-wider">Staff</span>
                                                    <?php endif; ?>
                                                    <span class="font-bold text-[11px] text-slate-700"><?php echo $rep['is_admin'] ? 'Administrator' : htmlspecialchars($rep['user_name']); ?></span>
                                                </div>
                                                <span class="text-[8px] text-slate-400 font-bold"><?php echo date('Y-m-d H:i', strtotime($rep['created_at'])); ?></span>
                                            </div>
                                            <p class="text-xs text-slate-700"><?php echo nl2br(htmlspecialchars($rep['message'])); ?></p>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>

                            <!-- Post reply form -->
                            <form method="POST" class="ml-6 flex items-end gap-3 pt-3 border-t border-slate-200/50">
                                <?php echo csrf_field(); ?>
                                <input type="hidden" name="action" value="add_reply">
                                <input type="hidden" name="course_id" value="<?php echo $selected_course_id; ?>">
                                <input type="hidden" name="parent_id" value="<?php echo $post['id']; ?>">
                                
                                <div class="flex-grow">
                                    <input type="text" name="message" required placeholder="Type an official admin reply..." class="w-full bg-white border border-slate-200 px-3 py-2 text-xs font-bold rounded-xl focus:outline-none focus:border-[#0284C7]">
                                </div>
                                <button type="submit" class="bg-[#0284C7] hover:bg-[#026c9c] text-white text-[10px] font-black uppercase tracking-widest px-4 py-2.5 rounded-xl shadow-md transition-all">
                                    Reply
                                </button>
                            </form>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</div>

<?php
require_once __DIR__ . '/common/bottom.php';
?>
