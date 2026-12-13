<?php
// /admin/course.php

// Handle AJAX POST Operations early, before any HTML headers or content is sent
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajax_action'])) {
    require_once __DIR__ . '/../common/config.php';
    
    // Check if admin is logged in
    if (!isset($_SESSION['admin_id'])) {
        header('Content-Type: application/json');
        echo json_encode(['status' => 'error', 'message' => 'Unauthorized access. Please log in.']);
        exit;
    }

    header('Content-Type: application/json');
    $action = $_POST['ajax_action'];

    if ($action === 'add') {
        $title = trim($_POST['title'] ?? '');
        $category = trim($_POST['category'] ?? 'Development');
        $mrp = floatval($_POST['mrp'] ?? 0);
        $price = floatval($_POST['price'] ?? 0);
        $description = trim($_POST['description'] ?? '');

        if (empty($title) || $mrp < 0 || $price < 0) {
            echo json_encode(['status' => 'error', 'message' => 'Please fill in a valid Title, MRP, and Price (0 or higher).']);
            exit;
        }

        if (!isset($_FILES['thumbnail']) || $_FILES['thumbnail']['error'] !== UPLOAD_ERR_OK) {
            echo json_encode(['status' => 'error', 'message' => 'Please select a valid thumbnail image.']);
            exit;
        }

        $file_tmp = $_FILES['thumbnail']['tmp_name'];
        $file_name = $_FILES['thumbnail']['name'];
        $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
        $allowed_exts = ['jpg', 'jpeg', 'png', 'webp'];

        if (!in_array($file_ext, $allowed_exts)) {
            echo json_encode(['status' => 'error', 'message' => 'Only JPG, JPEG, PNG, and WEBP files are allowed.']);
            exit;
        }

        $new_filename = 'course_' . time() . '_' . uniqid() . '.' . $file_ext;
        $upload_path = __DIR__ . '/../uploads/courses/' . $new_filename;

        if (move_uploaded_file($file_tmp, $upload_path)) {
            try {
                $stmt = $db->prepare("INSERT INTO courses (title, mrp, price, category, description, image) VALUES (?, ?, ?, ?, ?, ?)");
                $stmt->execute([$title, $mrp, $price, $category, $description, $new_filename]);
                echo json_encode(['status' => 'success', 'message' => 'Course added successfully!']);
            } catch (Exception $e) {
                echo json_encode(['status' => 'error', 'message' => 'Database insertion failed: ' . $e->getMessage()]);
            }
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Failed to move thumbnail file to destination.']);
        }
        exit;
    }

    if ($action === 'edit') {
        $id = intval($_POST['id'] ?? 0);
        $title = trim($_POST['title'] ?? '');
        $category = trim($_POST['category'] ?? 'Development');
        $mrp = floatval($_POST['mrp'] ?? 0);
        $price = floatval($_POST['price'] ?? 0);
        $description = trim($_POST['description'] ?? '');

        if ($id <= 0 || empty($title) || $mrp < 0 || $price < 0) {
            echo json_encode(['status' => 'error', 'message' => 'Please fill in a valid Title, MRP, and Price (0 or higher).']);
            exit;
        }

        try {
            // Check if uploading new thumbnail
            if (isset($_FILES['thumbnail']) && $_FILES['thumbnail']['error'] === UPLOAD_ERR_OK) {
                $file_tmp = $_FILES['thumbnail']['tmp_name'];
                $file_name = $_FILES['thumbnail']['name'];
                $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
                $allowed_exts = ['jpg', 'jpeg', 'png', 'webp'];

                if (!in_array($file_ext, $allowed_exts)) {
                    echo json_encode(['status' => 'error', 'message' => 'Only JPG, JPEG, PNG, and WEBP files are allowed.']);
                    exit;
                }

                $new_filename = 'course_' . time() . '_' . uniqid() . '.' . $file_ext;
                $upload_path = __DIR__ . '/../uploads/courses/' . $new_filename;

                if (move_uploaded_file($file_tmp, $upload_path)) {
                    // Fetch and delete old image
                    $stmt_fetch = $db->prepare("SELECT image FROM courses WHERE id = ?");
                    $stmt_fetch->execute([$id]);
                    $old_image = $stmt_fetch->fetchColumn();
                    if ($old_image) {
                        @unlink(__DIR__ . '/../uploads/courses/' . $old_image);
                    }

                    $stmt = $db->prepare("UPDATE courses SET title = ?, mrp = ?, price = ?, category = ?, description = ?, image = ? WHERE id = ?");
                    $stmt->execute([$title, $mrp, $price, $category, $description, $new_filename, $id]);
                } else {
                    echo json_encode(['status' => 'error', 'message' => 'Failed to upload new thumbnail.']);
                    exit;
                }
            } else {
                $stmt = $db->prepare("UPDATE courses SET title = ?, mrp = ?, price = ?, category = ?, description = ? WHERE id = ?");
                $stmt->execute([$title, $mrp, $price, $category, $description, $id]);
            }

            echo json_encode(['status' => 'success', 'message' => 'Course updated successfully!']);
        } catch (Exception $e) {
            echo json_encode(['status' => 'error', 'message' => 'Database update failed: ' . $e->getMessage()]);
        }
        exit;
    }

    if ($action === 'delete') {
        $id = intval($_POST['id'] ?? 0);

        if ($id <= 0) {
            echo json_encode(['status' => 'error', 'message' => 'Invalid course ID.']);
            exit;
        }

        try {
            // Fetch filename to delete
            $stmt_fetch = $db->prepare("SELECT image FROM courses WHERE id = ?");
            $stmt_fetch->execute([$id]);
            $image = $stmt_fetch->fetchColumn();
            if ($image) {
                @unlink(__DIR__ . '/../uploads/courses/' . $image);
            }

            // Also delete all related video files on disk!
            $stmt_vids = $db->prepare("SELECT filename FROM videos WHERE chapter_id IN (SELECT id FROM chapters WHERE course_id = ?)");
            $stmt_vids->execute([$id]);
            $filenames = $stmt_vids->fetchAll(PDO::FETCH_COLUMN);
            foreach ($filenames as $fn) {
                @unlink(__DIR__ . '/../uploads/videos/' . $fn);
            }

            $stmt = $db->prepare("DELETE FROM courses WHERE id = ?");
            $stmt->execute([$id]);
            echo json_encode(['status' => 'success', 'message' => 'Course and syllabus deleted successfully!']);
        } catch (Exception $e) {
            echo json_encode(['status' => 'error', 'message' => 'Failed to delete course: ' . $e->getMessage()]);
        }
        exit;
    }
}

require_once __DIR__ . '/common/header.php';

$success_msg = '';
$error_msg = '';

// Fetch all courses
try {
    $stmt = $db->query("SELECT * FROM courses ORDER BY id DESC");
    $courses = $stmt->fetchAll();
} catch (Exception $e) {
    $courses = [];
}
?>

<!-- Courses Manager Main Section -->
<div id="courses_admin_main" class="p-4 space-y-6 max-w-md mx-auto pb-16">
    <!-- Header Page Info -->
    <div class="flex justify-between items-center">
        <div>
            <h1 class="text-sm font-black uppercase tracking-widest text-[#0284C7]">Course Inventory</h1>
            <p class="text-[10px] text-gray-400 uppercase tracking-wider mt-0.5"><?php echo count($courses); ?> courses cataloged</p>
        </div>
        <a href="index.php" class="text-xs font-bold text-gray-500 uppercase tracking-wider">
            <i class="fas fa-arrow-left mr-1"></i> Dashboard
        </a>
    </div>

    <!-- Alert Box for AJAX Actions -->
    <div id="course_alert" class="p-3 text-xs font-bold uppercase tracking-wider hidden text-center"></div>

    <!-- ADD/EDIT FORM CONTAINER -->
    <div id="add_course_anchor" class="bg-white border border-gray-150 p-6 shadow-sm">
        <h2 id="form_mode_title" class="text-xs font-black uppercase tracking-widest text-gray-400 mb-4">Add New Course</h2>
        
        <form id="course_crud_form" class="space-y-4">
            <!-- AJAX Action triggers -->
            <input type="hidden" name="ajax_action" id="form_action_input" value="add">
            <input type="hidden" name="id" id="form_course_id" value="">

            <div>
                <label class="block text-[9px] font-black uppercase tracking-widest text-gray-400 mb-1">Course Title</label>
                <input type="text" name="title" id="form_title" required class="w-full bg-gray-50 border border-gray-200 text-xs py-2.5 px-3 focus:outline-none focus:border-[#0284C7] font-bold text-gray-700" placeholder="e.g. Master React in 30 Days">
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-[9px] font-black uppercase tracking-widest text-gray-400 mb-1">Category / BEU Branch</label>
                    <select name="category" id="form_category" class="w-full bg-gray-50 border border-gray-200 text-xs py-2.5 px-2 focus:outline-none focus:border-[#0284C7] font-bold text-gray-700">
                        <option value="BEU Sem 1 & 2 (Common)">BEU Sem 1 &amp; 2 (Common)</option>
                        <option value="BEU CSE / IT">BEU CSE / IT</option>
                        <option value="BEU Civil">BEU Civil</option>
                        <option value="BEU Mechanical">BEU Mechanical</option>
                        <option value="BEU Electrical / ECE">BEU Electrical / ECE</option>
                        <option value="GATE / Placement">GATE / Placement</option>
                        <option value="Free Starter">Free Starter</option>
                    </select>
                </div>
                <div>
                    <label class="block text-[9px] font-black uppercase tracking-widest text-gray-400 mb-1">Thumbnail</label>
                    <input type="file" name="thumbnail" id="form_thumbnail" accept="image/*" class="w-full bg-gray-50 border border-gray-200 text-[10px] py-2 px-1 focus:outline-none">
                </div>
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-[9px] font-black uppercase tracking-widest text-gray-400 mb-1">MRP (₹)</label>
                    <input type="number" name="mrp" id="form_mrp" required class="w-full bg-gray-50 border border-gray-200 text-xs py-2.5 px-3 focus:outline-none focus:border-[#0284C7] font-bold text-gray-700" placeholder="3999">
                </div>
                <div>
                    <label class="block text-[9px] font-black uppercase tracking-widest text-gray-400 mb-1">Selling Price (₹)</label>
                    <input type="number" name="price" id="form_price" required class="w-full bg-gray-50 border border-gray-200 text-xs py-2.5 px-3 focus:outline-none focus:border-[#0284C7] font-bold text-gray-700" placeholder="499">
                </div>
            </div>

            <div>
                <label class="block text-[9px] font-black uppercase tracking-widest text-gray-400 mb-1">Description</label>
                <textarea name="description" id="form_description" rows="4" class="w-full bg-gray-50 border border-gray-200 text-xs py-2.5 px-3 focus:outline-none focus:border-[#0284C7] font-bold text-gray-700" placeholder="Enter comprehensive course description..."></textarea>
            </div>

            <div class="flex space-x-3">
                <button type="submit" id="form_submit_btn" class="w-full bg-[#0284C7] text-white py-3 text-xs font-black uppercase tracking-widest hover:bg-sky-700 transition-colors shadow-sm">
                    Create Course <i class="fas fa-plus ml-1"></i>
                </button>
                <button type="button" id="form_cancel_btn" class="w-1/3 bg-gray-100 text-gray-600 py-3 text-xs font-black uppercase tracking-widest hover:bg-gray-200 transition-colors hidden">
                    Cancel
                </button>
            </div>
        </form>
    </div>

    <!-- Active Courses Inventory Grid -->
    <div class="space-y-4">
        <h2 class="text-xs font-black uppercase tracking-widest text-gray-400 px-1">Current Courses Listing</h2>

        <?php if (!empty($courses)): ?>
            <div class="grid grid-cols-1 gap-4">
                <?php foreach ($courses as $c): ?>
                    <div id="course_row_<?php echo $c['id']; ?>" class="bg-white border border-gray-150 shadow-sm flex flex-col">
                        <!-- Click goes to Manage Chapters / Syllabus -->
                        <a href="chapter.php?course_id=<?php echo $c['id']; ?>" class="flex flex-row h-24 hover:bg-gray-50 transition-colors">
                            <div class="w-1/3 aspect-[16/9] bg-gray-100 flex-shrink-0">
                                <img src="../uploads/courses/<?php echo htmlspecialchars($c['image']); ?>" class="w-full h-full object-cover" alt="Course image" referrerpolicy="no-referrer">
                            </div>
                            <div class="w-2/3 p-3 flex flex-col justify-between">
                                <div>
                                    <span class="text-[8px] font-black text-sky-500 uppercase tracking-widest block mb-0.5"><?php echo htmlspecialchars($c['category']); ?></span>
                                    <h3 class="font-bold text-xs text-gray-800 line-clamp-2 leading-tight"><?php echo htmlspecialchars($c['title']); ?></h3>
                                </div>
                                <div class="flex items-baseline space-x-1.5">
                                    <span class="text-xs font-black text-gray-900">₹<?php echo number_format($c['price']); ?></span>
                                    <span class="text-[9px] text-gray-400 line-through">₹<?php echo number_format($c['mrp']); ?></span>
                                </div>
                            </div>
                        </a>
                        <!-- Course Row Action Buttons -->
                        <div class="px-4 py-2 bg-gray-50 border-t border-gray-100 flex flex-wrap justify-between items-center gap-2 text-[10px] font-black uppercase tracking-wider">
                            <div class="flex items-center gap-3">
                                <a href="chapter.php?course_id=<?php echo $c['id']; ?>" class="text-[#0284C7] hover:underline">
                                    <i class="fas fa-folder-open mr-1"></i> Chapters
                                </a>
                                <a href="notes.php?course_id=<?php echo $c['id']; ?>" class="text-emerald-600 hover:underline">
                                    <i class="fas fa-file-pdf mr-1"></i> PDFs
                                </a>
                                <a href="quiz.php?course_id=<?php echo $c['id']; ?>" class="text-violet-600 hover:underline">
                                    <i class="fas fa-question-circle mr-1"></i> Quiz
                                </a>
                            </div>
                            <div class="flex space-x-4">
                                <button onclick='startEditCourse(<?php echo json_encode($c); ?>)' class="text-amber-600 hover:underline">
                                    <i class="fas fa-edit mr-1"></i> Edit
                                </button>
                                <button onclick="deleteCourse(<?php echo $c['id']; ?>)" class="text-red-600 hover:underline">
                                    <i class="fas fa-trash-alt mr-1"></i> Delete
                                </button>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="text-center py-10 px-4 bg-white border border-dashed border-gray-200 text-xs text-gray-400 font-bold uppercase tracking-wider">
                No courses cataloged yet. Fill in the form above to add your first course.
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- AJAX JavaScript Block -->
<script>
    const alertBox = document.getElementById('course_alert');
    const crudForm = document.getElementById('course_crud_form');
    const actionInput = document.getElementById('form_action_input');
    const courseIdInput = document.getElementById('form_course_id');
    const submitBtn = document.getElementById('form_submit_btn');
    const cancelBtn = document.getElementById('form_cancel_btn');
    const modeTitle = document.getElementById('form_mode_title');
    const fileInput = document.getElementById('form_thumbnail');

    // Form inputs
    const formTitle = document.getElementById('form_title');
    const formCategory = document.getElementById('form_category');
    const formMrp = document.getElementById('form_mrp');
    const formPrice = document.getElementById('form_price');
    const formDescription = document.getElementById('form_description');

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

    // Populate form to switch to EDIT state
    function startEditCourse(course) {
        modeTitle.textContent = "Edit Course Details";
        actionInput.value = "edit";
        courseIdInput.value = course.id;
        
        formTitle.value = course.title;
        formCategory.value = course.category;
        formMrp.value = course.mrp;
        formPrice.value = course.price;
        formDescription.value = course.description;
        
        // Thumbnail is optional on edit
        fileInput.removeAttribute('required');

        submitBtn.innerHTML = 'Save Changes <i class="fas fa-save ml-1"></i>';
        cancelBtn.classList.remove('hidden');

        // Scroll smoothly to form
        document.getElementById('add_course_anchor').scrollIntoView({ behavior: 'smooth' });
    }

    // Revert form back to ADD state
    function resetFormState() {
        modeTitle.textContent = "Add New Course";
        actionInput.value = "add";
        courseIdInput.value = "";
        
        crudForm.reset();
        fileInput.setAttribute('required', 'required');

        submitBtn.innerHTML = 'Create Course <i class="fas fa-plus ml-1"></i>';
        cancelBtn.classList.add('hidden');
        hideAlert();
    }

    cancelBtn.addEventListener('click', resetFormState);

    // AJAX Course Submit handler
    crudForm.addEventListener('submit', function(e) {
        e.preventDefault();
        hideAlert();

        const formData = new FormData(crudForm);
        
        fetch('course.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.status === 'success') {
                showAlert(data.message, 'success');
                setTimeout(() => {
                    window.location.reload();
                }, 1000);
            } else {
                showAlert(data.message, 'error');
            }
        })
        .catch(err => {
            showAlert('Operation failed. Please try again.', 'error');
            console.error(err);
        });
    });

    // Delete Course handler
    function deleteCourse(id) {
        if (!confirm('WARNING: Deleting this course will permanently destroy all chapters, uploaded videos, and student progress! Are you sure you want to continue?')) {
            return;
        }

        const formData = new FormData();
        formData.append('ajax_action', 'delete');
        formData.append('id', id);

        fetch('course.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.status === 'success') {
                showAlert(data.message, 'success');
                const row = document.getElementById(`course_row_${id}`);
                if (row) {
                    row.remove();
                }
            } else {
                showAlert(data.message, 'error');
            }
        })
        .catch(err => {
            showAlert('Failed to delete course.', 'error');
            console.error(err);
        });
    }
</script>

<?php 
require_once __DIR__ . '/common/bottom.php';
?>
