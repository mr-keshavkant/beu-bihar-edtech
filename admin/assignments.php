<?php
// /admin/assignments.php
require_once __DIR__ . '/common/header.php';

$success_msg = '';
$error_msg = '';

// Handle POST operations
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $error_msg = 'Security token expired. Please refresh and try again.';
    } elseif (isset($_POST['action'])) {
        if ($_POST['action'] === 'add_assignment') {
            $course_id = intval($_POST['course_id'] ?? 0);
            $title = trim($_POST['title'] ?? '');
            $description = trim($_POST['description'] ?? '');
            $deadline = trim($_POST['deadline'] ?? '');
            
            if ($course_id <= 0 || empty($title) || empty($deadline)) {
                $error_msg = 'Please provide a course, title, and deadline.';
            } else {
            $file_path = null;
            if (isset($_FILES['attachment']) && $_FILES['attachment']['error'] === UPLOAD_ERR_OK) {
                $file_tmp = $_FILES['attachment']['tmp_name'];
                $file_ext = strtolower(pathinfo($_FILES['attachment']['name'], PATHINFO_EXTENSION));
                $allowed_exts = ['pdf', 'doc', 'docx', 'zip', 'jpg', 'jpeg', 'png'];
                if (!in_array($file_ext, $allowed_exts, true)) {
                    $error_msg = 'Invalid attachment type. Allowed: PDF, DOC, DOCX, ZIP, JPG, PNG.';
                } else {
                    $asg_dir = __DIR__ . '/../uploads/assignments';
                    if (!is_dir($asg_dir)) mkdir($asg_dir, 0777, true);
                    $new_filename = 'assignment_' . time() . '_' . uniqid() . '.' . $file_ext;
                    if (move_uploaded_file($file_tmp, $asg_dir . '/' . $new_filename)) {
                        $file_path = $new_filename;
                    }
                }
            }
            if (empty($error_msg)) {
                
                try {
                    $stmt = $db->prepare("INSERT INTO assignments (course_id, title, description, file_path, deadline) VALUES (?, ?, ?, ?, ?)");
                    $stmt->execute([$course_id, $title, $description, $file_path, $deadline]);
                    $success_msg = 'Assignment created successfully!';
                } catch (Exception $e) {
                    $error_msg = 'Database error: ' . $e->getMessage();
                }
                }
            }
        } elseif ($_POST['action'] === 'grade_submission') {
            $submission_id = intval($_POST['submission_id'] ?? 0);
            $grade = trim($_POST['grade'] ?? '');
            $feedback = trim($_POST['feedback'] ?? '');
            
            if ($submission_id <= 0 || empty($grade)) {
                $error_msg = 'Please enter a valid grade.';
            } else {
                try {
                    $stmt = $db->prepare("UPDATE assignment_submissions SET grade = ?, feedback = ? WHERE id = ?");
                    $stmt->execute([$grade, $feedback, $submission_id]);
                    $success_msg = 'Submission graded successfully!';
                } catch (Exception $e) {
                    $error_msg = 'Database error: ' . $e->getMessage();
                }
            }
        } elseif ($_POST['action'] === 'delete_assignment') {
            $assignment_id = intval($_POST['assignment_id'] ?? 0);
            try {
                // Delete associated submissions first
                $stmt_sub = $db->prepare("SELECT file_path FROM assignment_submissions WHERE assignment_id = ?");
                $stmt_sub->execute([$assignment_id]);
                $subs = $stmt_sub->fetchAll();
                foreach ($subs as $sub) {
                    @unlink(__DIR__ . '/../uploads/assignments/' . $sub['file_path']);
                }
                
                // Delete assignment file
                $stmt_asg = $db->prepare("SELECT file_path FROM assignments WHERE id = ?");
                $stmt_asg->execute([$assignment_id]);
                $asg = $stmt_asg->fetch();
                if ($asg && $asg['file_path']) {
                    @unlink(__DIR__ . '/../uploads/assignments/' . $asg['file_path']);
                }

                $stmt_del = $db->prepare("DELETE FROM assignments WHERE id = ?");
                $stmt_del->execute([$assignment_id]);
                $success_msg = 'Assignment deleted successfully!';
            } catch (Exception $e) {
                $error_msg = 'Database error: ' . $e->getMessage();
            }
        }
    }
}

// Fetch all courses
$courses = $db->query("SELECT * FROM courses ORDER BY title ASC")->fetchAll();

// Get selected course & assignments
$selected_course_id = intval($_GET['course_id'] ?? ($courses[0]['id'] ?? 0));
$assignments = [];
if ($selected_course_id > 0) {
    $stmt = $db->prepare("SELECT * FROM assignments WHERE course_id = ? ORDER BY deadline ASC");
    $stmt->execute([$selected_course_id]);
    $assignments = $stmt->fetchAll();
}

// Fetch all submissions for these assignments
$submissions = [];
if (!empty($assignments)) {
    $asg_ids = array_column($assignments, 'id');
    $placeholders = implode(',', array_fill(0, count($asg_ids), '?'));
    $stmt = $db->prepare("SELECT s.*, u.name as user_name, u.email as user_email, a.title as assignment_title FROM assignment_submissions s JOIN users u ON s.user_id = u.id JOIN assignments a ON s.assignment_id = a.id WHERE s.assignment_id IN ($placeholders) ORDER BY s.submitted_at DESC");
    $stmt->execute($asg_ids);
    $submissions = $stmt->fetchAll();
}
?>

<div class="max-w-6xl mx-auto p-4 md:p-6">
    <div class="flex items-center space-x-2 mb-6">
        <div class="w-10 h-10 bg-[#0284C7] text-white flex items-center justify-center text-lg font-bold rounded-xl shadow-md">
            <i class="fas fa-tasks"></i>
        </div>
        <div>
            <h1 class="text-xl font-black uppercase tracking-wider text-slate-800">Course Assignments</h1>
            <p class="text-xs text-slate-500">Create, view, and grade course assignments</p>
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

    <!-- Course Selector -->
    <div class="bg-white p-5 rounded-2xl shadow-sm border border-slate-150 mb-6">
        <form method="GET" class="flex flex-col md:flex-row md:items-end gap-4">
            <div class="flex-grow">
                <label class="block text-[10px] font-black uppercase tracking-widest text-slate-400 mb-2">Select Course</label>
                <select name="course_id" onchange="this.form.submit()" class="w-full bg-slate-50 border border-slate-200 px-4 py-3 text-xs font-bold rounded-xl focus:outline-none focus:border-[#0284C7] transition-all">
                    <?php if (empty($courses)): ?>
                        <option value="0">No Courses Available</option>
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
                Load Assignments
            </button>
        </form>
    </div>

    <?php if ($selected_course_id > 0): ?>
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
            <!-- Create New Assignment Form -->
            <div class="lg:col-span-4">
                <div class="bg-white p-5 rounded-2xl shadow-sm border border-slate-150">
                    <h2 class="text-xs font-black uppercase tracking-widest text-slate-400 mb-4 border-b border-slate-100 pb-2">Create Assignment</h2>
                    <form method="POST" enctype="multipart/form-data" class="space-y-4">
                        <?php echo csrf_field(); ?>
                        <input type="hidden" name="action" value="add_assignment">
                        <input type="hidden" name="course_id" value="<?php echo $selected_course_id; ?>">

                        <div>
                            <label class="block text-[10px] font-black uppercase tracking-widest text-slate-400 mb-1">Assignment Title</label>
                            <input type="text" name="title" required placeholder="e.g., Code a Responsive Login Form" class="w-full bg-slate-50 border border-slate-200 px-3 py-2.5 text-xs font-bold rounded-xl focus:outline-none focus:border-[#0284C7]">
                        </div>

                        <div>
                            <label class="block text-[10px] font-black uppercase tracking-widest text-slate-400 mb-1">Description / Instructions</label>
                            <textarea name="description" rows="4" placeholder="Mention guidelines, zip structure, or requirements..." class="w-full bg-slate-50 border border-slate-200 p-3 text-xs font-bold rounded-xl focus:outline-none focus:border-[#0284C7]"></textarea>
                        </div>

                        <div>
                            <label class="block text-[10px] font-black uppercase tracking-widest text-slate-400 mb-1">Submission Deadline</label>
                            <input type="datetime-local" name="deadline" required class="w-full bg-slate-50 border border-slate-200 px-3 py-2.5 text-xs font-bold rounded-xl focus:outline-none focus:border-[#0284C7]">
                        </div>

                        <div>
                            <label class="block text-[10px] font-black uppercase tracking-widest text-slate-400 mb-1">Reference File (Optional)</label>
                            <input type="file" name="attachment" class="w-full bg-slate-50 border border-slate-200 px-3 py-2 text-xs font-bold rounded-xl file:mr-4 file:py-1 file:px-2 file:rounded-md file:border-0 file:text-[10px] file:font-bold file:bg-[#0284C7] file:text-white file:uppercase hover:file:bg-[#026c9c]">
                        </div>

                        <button type="submit" class="w-full bg-[#0284C7] hover:bg-[#026c9c] text-white py-3 text-xs font-black uppercase tracking-widest rounded-xl shadow-md transition-all">
                            Create <i class="fas fa-plus ml-1"></i>
                        </button>
                    </form>
                </div>
            </div>

            <!-- Existing Assignments & Submissions -->
            <div class="lg:col-span-8 space-y-6">
                <!-- Assignments list -->
                <div class="bg-white p-5 rounded-2xl shadow-sm border border-slate-150">
                    <h2 class="text-xs font-black uppercase tracking-widest text-slate-400 mb-4 border-b border-slate-100 pb-2">Active Assignments (<?php echo count($assignments); ?>)</h2>
                    
                    <?php if (empty($assignments)): ?>
                        <p class="text-xs text-slate-400 text-center py-8">No assignments created yet for this course.</p>
                    <?php else: ?>
                        <div class="space-y-3">
                            <?php foreach ($assignments as $asg): ?>
                                <div class="p-4 border border-slate-100 bg-slate-50 rounded-2xl flex flex-col md:flex-row md:items-center justify-between gap-3">
                                    <div>
                                        <h3 class="font-bold text-xs text-slate-800"><?php echo htmlspecialchars($asg['title']); ?></h3>
                                        <p class="text-[10px] text-slate-500 mt-1"><?php echo htmlspecialchars($asg['description']); ?></p>
                                        <p class="text-[9px] uppercase tracking-wider text-red-500 font-bold mt-2">
                                            <i class="far fa-calendar-alt mr-1"></i> Deadline: <?php echo date('Y-m-d H:i', strtotime($asg['deadline'])); ?>
                                        </p>
                                        <?php if ($asg['file_path']): ?>
                                            <a href="../uploads/assignments/<?php echo htmlspecialchars($asg['file_path']); ?>" target="_blank" class="inline-flex items-center text-[9px] font-black text-[#0284C7] uppercase mt-1 tracking-wider hover:underline">
                                                <i class="fas fa-download mr-1"></i> Reference File
                                            </a>
                                        <?php endif; ?>
                                    </div>
                                    <form method="POST" onsubmit="return confirm('Delete this assignment and all its submissions?');" class="self-end md:self-center">
                                        <?php echo csrf_field(); ?>
                                        <input type="hidden" name="action" value="delete_assignment">
                                        <input type="hidden" name="assignment_id" value="<?php echo $asg['id']; ?>">
                                        <button type="submit" class="bg-red-50 text-red-600 hover:bg-red-100 p-2 rounded-xl text-xs transition-all">
                                            <i class="fas fa-trash-alt"></i> Delete
                                        </button>
                                    </form>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Submissions List -->
                <div class="bg-white p-5 rounded-2xl shadow-sm border border-slate-150">
                    <h2 class="text-xs font-black uppercase tracking-widest text-slate-400 mb-4 border-b border-slate-100 pb-2">Student Submissions</h2>
                    
                    <?php if (empty($submissions)): ?>
                        <p class="text-xs text-slate-400 text-center py-8">No submissions received yet.</p>
                    <?php else: ?>
                        <div class="space-y-4">
                            <?php foreach ($submissions as $sub): ?>
                                <div class="p-4 border border-slate-100 bg-slate-50 rounded-2xl">
                                    <div class="flex justify-between items-start flex-wrap gap-2 mb-2">
                                        <div>
                                            <span class="text-[9px] font-black uppercase bg-[#0284C7]/10 text-[#0284C7] px-2 py-0.5 rounded-full tracking-wider"><?php echo htmlspecialchars($sub['assignment_title']); ?></span>
                                            <h4 class="font-bold text-xs text-slate-800 mt-1"><?php echo htmlspecialchars($sub['user_name']); ?> (<?php echo htmlspecialchars($sub['user_email']); ?>)</h4>
                                        </div>
                                        <span class="text-[9px] text-slate-400 uppercase tracking-widest font-bold">
                                            Submitted: <?php echo date('Y-m-d H:i', strtotime($sub['submitted_at'])); ?>
                                        </span>
                                    </div>
                                    
                                    <div class="flex items-center space-x-3 mb-4 mt-2">
                                        <a href="../uploads/assignments/<?php echo htmlspecialchars($sub['file_path']); ?>" target="_blank" class="inline-flex items-center bg-[#0284C7] text-white text-[10px] font-black uppercase tracking-widest px-3 py-1.5 rounded-lg shadow-sm hover:bg-[#026c9c] transition-all">
                                            <i class="fas fa-file-download mr-1"></i> View Submitted Work
                                        </a>
                                        
                                        <?php if ($sub['grade'] !== null): ?>
                                            <span class="text-[10px] font-black uppercase bg-green-50 border border-green-100 text-green-700 px-2.5 py-1 rounded-full">
                                                Grade: <?php echo htmlspecialchars($sub['grade']); ?>
                                            </span>
                                        <?php else: ?>
                                            <span class="text-[10px] font-black uppercase bg-amber-50 border border-amber-100 text-amber-700 px-2.5 py-1 rounded-full animate-pulse">
                                                Pending Evaluation
                                            </span>
                                        <?php endif; ?>
                                    </div>

                                    <?php if ($sub['feedback']): ?>
                                        <p class="p-2.5 bg-sky-50 border border-sky-100 rounded-xl text-[10px] text-slate-600 mb-4">
                                            <span class="font-black text-sky-700">Feedback:</span> <?php echo htmlspecialchars($sub['feedback']); ?>
                                        </p>
                                    <?php endif; ?>

                                    <!-- Grading Form -->
                                    <form method="POST" class="border-t border-slate-200/50 pt-3 flex flex-col md:flex-row items-end gap-3">
                                        <?php echo csrf_field(); ?>
                                        <input type="hidden" name="action" value="grade_submission">
                                        <input type="hidden" name="submission_id" value="<?php echo $sub['id']; ?>">
                                        
                                        <div class="w-full md:w-1/4">
                                            <label class="block text-[8px] font-black uppercase tracking-widest text-slate-400 mb-1">Assign Grade/Marks</label>
                                            <input type="text" name="grade" required value="<?php echo htmlspecialchars($sub['grade'] ?? ''); ?>" placeholder="e.g. A+, 95/100" class="w-full bg-white border border-slate-200 px-3 py-2 text-xs font-bold rounded-xl focus:outline-none focus:border-[#0284C7]">
                                        </div>
                                        <div class="w-full md:w-3/4">
                                            <label class="block text-[8px] font-black uppercase tracking-widest text-slate-400 mb-1">Feedback Notes</label>
                                            <input type="text" name="feedback" value="<?php echo htmlspecialchars($sub['feedback'] ?? ''); ?>" placeholder="Well done! Keep it up..." class="w-full bg-white border border-slate-200 px-3 py-2 text-xs font-bold rounded-xl focus:outline-none focus:border-[#0284C7]">
                                        </div>
                                        <button type="submit" class="bg-slate-800 hover:bg-slate-900 text-white text-[10px] font-black uppercase tracking-widest px-4 py-2.5 rounded-xl shadow-md transition-all flex-shrink-0">
                                            Submit Grade
                                        </button>
                                    </form>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php
require_once __DIR__ . '/common/bottom.php';
?>
