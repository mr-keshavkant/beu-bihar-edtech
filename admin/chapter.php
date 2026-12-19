<?php
// /admin/chapter.php

// Handle AJAX POST requests for chapters early, before any HTML headers or content is sent
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajax_action'])) {
    require_once __DIR__ . '/../common/config.php';
    
    // Check if admin is logged in
    if (!isset($_SESSION['admin_id'])) {
        header('Content-Type: application/json');
        echo json_encode(['status' => 'error', 'message' => 'Unauthorized access. Please log in.']);
        exit;
    }
    if (!verify_csrf()) {
        header('Content-Type: application/json');
        echo json_encode(['status' => 'error', 'message' => 'Security token expired. Refresh and retry.']);
        exit;
    }

    $course_id = intval($_GET['course_id'] ?? 0);
    if ($course_id <= 0) {
        header('Content-Type: application/json');
        echo json_encode(['status' => 'error', 'message' => 'Invalid course ID.']);
        exit;
    }

    header('Content-Type: application/json');
    $action = $_POST['ajax_action'];

    if ($action === 'add') {
        $title = trim($_POST['title'] ?? '');
        if (empty($title)) {
            echo json_encode(['status' => 'error', 'message' => 'Please enter a chapter title.']);
            exit;
        }

        try {
            $stmt = $db->prepare("INSERT INTO chapters (course_id, title) VALUES (?, ?)");
            $stmt->execute([$course_id, $title]);
            echo json_encode(['status' => 'success', 'message' => 'Chapter added successfully!']);
        } catch (Exception $e) {
            echo json_encode(['status' => 'error', 'message' => 'Failed to add chapter: ' . $e->getMessage()]);
        }
        exit;
    }

    if ($action === 'edit') {
        $id = intval($_POST['id'] ?? 0);
        $title = trim($_POST['title'] ?? '');

        if ($id <= 0 || empty($title)) {
            echo json_encode(['status' => 'error', 'message' => 'Please enter a valid chapter title.']);
            exit;
        }

        try {
            $stmt = $db->prepare("UPDATE chapters SET title = ? WHERE id = ?");
            $stmt->execute([$title, $id]);
            echo json_encode(['status' => 'success', 'message' => 'Chapter title updated!']);
        } catch (Exception $e) {
            echo json_encode(['status' => 'error', 'message' => 'Failed to update chapter: ' . $e->getMessage()]);
        }
        exit;
    }

    if ($action === 'delete') {
        $id = intval($_POST['id'] ?? 0);

        if ($id <= 0) {
            echo json_encode(['status' => 'error', 'message' => 'Invalid chapter ID.']);
            exit;
        }

        try {
            // Fetch and delete all related video files on disk!
            $stmt_vids = $db->prepare("SELECT filename FROM videos WHERE chapter_id = ?");
            $stmt_vids->execute([$id]);
            $filenames = $stmt_vids->fetchAll(PDO::FETCH_COLUMN);
            foreach ($filenames as $fn) {
                @unlink(__DIR__ . '/../uploads/videos/' . $fn);
            }

            $stmt = $db->prepare("DELETE FROM chapters WHERE id = ?");
            $stmt->execute([$id]);
            echo json_encode(['status' => 'success', 'message' => 'Chapter and its videos deleted!']);
        } catch (Exception $e) {
            echo json_encode(['status' => 'error', 'message' => 'Failed to delete chapter: ' . $e->getMessage()]);
        }
        exit;
    }
}

require_once __DIR__ . '/../common/config.php';
if (!isset($_SESSION['admin_id'])) {
    header('Location: login.php?redirect=' . urlencode('chapter.php' . (!empty($_SERVER['QUERY_STRING']) ? '?' . $_SERVER['QUERY_STRING'] : '')));
    exit;
}

$course_id = intval($_GET['course_id'] ?? 0);
if ($course_id <= 0) {
    header('Location: course.php');
    exit;
}

// Fetch course info BEFORE sending HTML headers
try {
    $stmt = $db->prepare("SELECT * FROM courses WHERE id = ?");
    $stmt->execute([$course_id]);
    $course = $stmt->fetch();
    if (!$course) {
        header('Location: course.php');
        exit;
    }
} catch (Exception $e) {
    header('Location: course.php');
    exit;
}

require_once __DIR__ . '/common/header.php';

// Fetch chapters for this course
try {
    $stmt = $db->prepare("SELECT * FROM chapters WHERE course_id = ? ORDER BY id ASC");
    $stmt->execute([$course_id]);
    $chapters = $stmt->fetchAll();
} catch (Exception $e) {
    $chapters = [];
}
?>

<!-- Syllabus / Chapters Admin section -->
<div id="chapters_admin_section" class="p-4 space-y-6 max-w-md mx-auto pb-16">
    <!-- Header -->
    <div class="flex justify-between items-center">
        <div>
            <h1 class="text-sm font-black uppercase tracking-widest text-[#0284C7]">Course Syllabus</h1>
            <p class="text-[10px] text-gray-400 uppercase tracking-wider mt-0.5">Manage chapters & videos</p>
        </div>
        <a href="course.php" class="text-xs font-bold text-gray-500 uppercase tracking-wider">
            <i class="fas fa-arrow-left mr-1"></i> Catalog
        </a>
    </div>

    <!-- Active Course Header card -->
    <div class="bg-white border border-gray-150 p-4 shadow-sm flex items-center space-x-4">
        <div class="w-16 aspect-[16/9] bg-gray-100 flex-shrink-0">
            <img src="../uploads/courses/<?php echo htmlspecialchars($course['image']); ?>" class="w-full h-full object-cover" referrerpolicy="no-referrer">
        </div>
        <div class="truncate">
            <span class="text-[8px] font-black text-[#0284C7] uppercase tracking-widest"><?php echo htmlspecialchars($course['category']); ?></span>
            <h2 class="font-black text-xs text-gray-800 truncate"><?php echo htmlspecialchars($course['title']); ?></h2>
        </div>
    </div>

    <!-- Alert Box -->
    <div id="chapter_alert" class="p-3 text-xs font-bold uppercase tracking-wider hidden text-center"></div>

    <!-- Add/Edit Chapter form -->
    <div id="chapter_form_card" class="bg-white border border-gray-150 p-6 shadow-sm">
        <h3 id="form_title" class="text-[10px] font-black uppercase tracking-widest text-gray-400 mb-3">Add New Chapter</h3>
        <form id="chapter_crud_form" class="space-y-3">
            <input type="hidden" name="ajax_action" id="form_action" value="add">
            <input type="hidden" name="id" id="form_chapter_id" value="">

            <div>
                <label class="block text-[9px] font-black uppercase tracking-widest text-gray-400 mb-1">Chapter Name / Title</label>
                <input type="text" name="title" id="form_chapter_title" required class="w-full bg-gray-50 border border-gray-200 text-xs py-2.5 px-3 focus:outline-none focus:border-[#0284C7] font-bold text-gray-700" placeholder="e.g. Introduction & Basics">
            </div>

            <div class="flex space-x-2 pt-1">
                <button type="submit" id="submit_btn" class="w-full bg-[#0284C7] text-white py-3 text-xs font-black uppercase tracking-widest hover:bg-sky-700 transition-colors shadow-sm">
                    Create Chapter <i class="fas fa-plus ml-1"></i>
                </button>
                <button type="button" id="cancel_btn" class="w-1/3 bg-gray-100 text-gray-600 py-3 text-xs font-black uppercase tracking-widest hover:bg-gray-200 transition-colors hidden">
                    Cancel
                </button>
            </div>
        </form>
    </div>

    <!-- Chapter List -->
    <div class="space-y-3">
        <h3 class="text-xs font-black uppercase tracking-widest text-gray-400 px-1">Curriculum Chapters (<?php echo count($chapters); ?>)</h3>

        <?php if (!empty($chapters)): ?>
            <div class="space-y-2">
                <?php foreach ($chapters as $index => $chap): ?>
                    <div id="chapter_row_<?php echo $chap['id']; ?>" class="bg-white border border-gray-150 p-4 shadow-sm flex flex-col space-y-3">
                        <div class="flex justify-between items-start">
                            <h4 class="font-bold text-xs text-gray-800 leading-tight">
                                <span class="text-sky-500 font-black">CH <?php echo $index + 1; ?>:</span> <?php echo htmlspecialchars($chap['title']); ?>
                            </h4>
                        </div>
                        <div class="flex flex-wrap justify-between items-center gap-2 text-[10px] font-black uppercase tracking-wider pt-2 border-t border-gray-100">
                            <div class="flex items-center gap-3">
                                <a href="video.php?chapter_id=<?php echo $chap['id']; ?>" class="text-[#0284C7] hover:underline">
                                    <i class="fas fa-play-circle mr-1"></i> Videos
                                </a>
                                <a href="notes.php?course_id=<?php echo $course_id; ?>" class="text-emerald-600 hover:underline">
                                    <i class="fas fa-file-pdf mr-1"></i> Notes
                                </a>
                                <a href="quiz.php?course_id=<?php echo $course_id; ?>&chapter_id=<?php echo $chap['id']; ?>" class="text-violet-600 hover:underline">
                                    <i class="fas fa-question-circle mr-1"></i> Quiz
                                </a>
                            </div>
                            
                            <div class="flex space-x-3">
                                <button onclick='startEditChapter(<?php echo json_encode($chap); ?>)' class="text-amber-600 hover:underline">
                                    <i class="fas fa-edit mr-1"></i> Rename
                                </button>
                                <button onclick="deleteChapter(<?php echo $chap['id']; ?>)" class="text-red-600 hover:underline">
                                    <i class="fas fa-trash-alt mr-1"></i> Delete
                                </button>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="text-center py-8 px-4 bg-white border border-dashed border-gray-200 text-xs text-gray-400 font-bold uppercase tracking-wider">
                Syllabus is empty. Add your first chapter using the form above.
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- AJAX Controller -->
<script>
    const alertBox = document.getElementById('chapter_alert');
    const crudForm = document.getElementById('chapter_crud_form');
    const actionInput = document.getElementById('form_action');
    const idInput = document.getElementById('form_chapter_id');
    const titleInput = document.getElementById('form_chapter_title');
    const submitBtn = document.getElementById('submit_btn');
    const cancelBtn = document.getElementById('cancel_btn');
    const formTitle = document.getElementById('form_title');

    function showAlert(message, type) {
        alertBox.textContent = message;
        alertBox.className = "p-3 text-xs font-bold uppercase tracking-wider text-center border mb-4 block";
        if (type === 'error') {
            alertBox.classList.add('bg-red-50', 'text-red-700', 'border-red-100');
        } else {
            alertBox.classList.add('bg-green-50', 'text-green-700', 'border-green-100');
        }
    }

    function hideAlert() {
        alertBox.className = "hidden";
    }

    function startEditChapter(chap) {
        formTitle.textContent = "Rename Chapter";
        actionInput.value = "edit";
        idInput.value = chap.id;
        titleInput.value = chap.title;
        submitBtn.innerHTML = 'Save Title <i class="fas fa-save ml-1"></i>';
        cancelBtn.classList.remove('hidden');
        document.getElementById('chapter_form_card').scrollIntoView({ behavior: 'smooth' });
    }

    function resetFormState() {
        formTitle.textContent = "Add New Chapter";
        actionInput.value = "add";
        idInput.value = "";
        crudForm.reset();
        submitBtn.innerHTML = 'Create Chapter <i class="fas fa-plus ml-1"></i>';
        cancelBtn.classList.add('hidden');
        hideAlert();
    }

    cancelBtn.addEventListener('click', resetFormState);

    // Form Submit
    crudForm.addEventListener('submit', function(e) {
        e.preventDefault();
        hideAlert();

        const formData = new FormData(crudForm);
        
        fetch(`chapter.php?course_id=<?php echo $course_id; ?>`, {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.status === 'success') {
                showAlert(data.message, 'success');
                setTimeout(() => {
                    window.location.reload();
                }, 800);
            } else {
                showAlert(data.message, 'error');
            }
        })
        .catch(err => {
            showAlert('Operation failed.', 'error');
            console.error(err);
        });
    });

    // Delete Chapter
    function deleteChapter(id) {
        if (!confirm('WARNING: Deleting this chapter will permanently delete all its video lectures! Continue?')) {
            return;
        }

        const formData = new FormData();
        formData.append('ajax_action', 'delete');
        formData.append('id', id);

        fetch(`chapter.php?course_id=<?php echo $course_id; ?>`, {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.status === 'success') {
                showAlert(data.message, 'success');
                const row = document.getElementById(`chapter_row_${id}`);
                if (row) {
                    row.remove();
                }
            } else {
                showAlert(data.message, 'error');
            }
        })
        .catch(err => {
            showAlert('Failed to delete chapter.', 'error');
            console.error(err);
        });
    }
</script>

<?php 
require_once __DIR__ . '/common/bottom.php';
?>
