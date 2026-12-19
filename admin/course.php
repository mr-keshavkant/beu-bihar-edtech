<?php
// /admin/course.php — Full-Power Course Inventory & Custom Category Manager
require_once __DIR__ . '/../common/config.php';
require_once __DIR__ . '/../common/telegram_helper.php';

function ensure_course_categories_list(PDO $db): array {
    ensure_bot_config_schema($db);
    $default_cats = [
        'BEU Sem 1 & 2 (Common)',
        'BEU CSE / IT',
        'BEU Civil',
        'BEU Mechanical',
        'BEU Electrical / ECE',
        'BEU AI / ML',
        'GATE / Placement',
        'Free Starter'
    ];
    $cfg_row = $db->query("SELECT v FROM bot_automation_config WHERE k = 'custom_course_categories' LIMIT 1")->fetchColumn();
    $cats = $cfg_row ? json_decode((string)$cfg_row, true) : null;
    if (!is_array($cats) || empty($cats)) {
        $cats = $default_cats;
    }
    try {
        foreach ($db->query("SELECT DISTINCT category FROM courses WHERE category IS NOT NULL AND category != '' AND title NOT LIKE '%Study Hub & PYQ Pack%'")->fetchAll(PDO::FETCH_COLUMN) as $dc) {
            $dc = trim((string)$dc);
            if ($dc !== '' && !in_array($dc, $cats, true)) $cats[] = $dc;
        }
    } catch (Exception $e) {}
    return array_values(array_unique($cats));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajax_action'])) {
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
    header('Content-Type: application/json');
    $action = $_POST['ajax_action'];

    if ($action === 'add' || $action === 'edit') {
        $id = intval($_POST['id'] ?? 0);
        $title = trim($_POST['title'] ?? '');
        $new_cat = trim($_POST['custom_category'] ?? '');
        $category = $new_cat !== '' ? $new_cat : trim($_POST['category'] ?? 'BEU CSE / IT');
        $mrp = max(0, floatval($_POST['mrp'] ?? 0));
        $price = max(0, floatval($_POST['price'] ?? 0));
        $description = trim($_POST['description'] ?? '');

        if ($title === '') {
            echo json_encode(['status' => 'error', 'message' => 'Course Title is required.']);
            exit;
        }

        // Persist custom category automatically
        $cats = ensure_course_categories_list($db);
        if ($category !== '' && !in_array($category, $cats, true)) {
            $cats[] = $category;
            save_bot_automation_config($db, ['custom_course_categories' => json_encode($cats, JSON_UNESCAPED_UNICODE)]);
        }

        $new_filename = null;
        if (isset($_FILES['thumbnail']) && $_FILES['thumbnail']['error'] === UPLOAD_ERR_OK) {
            $ext = strtolower(pathinfo($_FILES['thumbnail']['name'], PATHINFO_EXTENSION));
            if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) {
                echo json_encode(['status' => 'error', 'message' => 'Only JPG, PNG, and WEBP thumbnails allowed.']);
                exit;
            }
            $dir = __DIR__ . '/../uploads/courses';
            if (!is_dir($dir)) @mkdir($dir, 0775, true);
            $cand = 'course_' . time() . '_' . uniqid() . '.' . $ext;
            if (@move_uploaded_file($_FILES['thumbnail']['tmp_name'], $dir . '/' . $cand)) {
                $new_filename = $cand;
            }
        }

        try {
            if ($action === 'add') {
                $img = $new_filename ?: 'dsa_cover.jpg';
                $stmt = $db->prepare("INSERT INTO courses (title, mrp, price, category, description, image) VALUES (?, ?, ?, ?, ?, ?)");
                $stmt->execute([$title, $mrp, $price, $category, $description, $img]);
                $cid = (int)$db->lastInsertId();
                // Create default Chapter 1 automatically so Admin can upload videos/PDFs right away!
                $db->prepare("INSERT INTO chapters (course_id, title) VALUES (?, ?)")->execute([$cid, 'Module 1: Introduction & Core Concepts']);
                echo json_encode(['status' => 'success', 'course_id' => $cid, 'message' => 'Course created! Opening Course Studio or ready below.']);
            } else {
                if ($id <= 0) {
                    echo json_encode(['status' => 'error', 'message' => 'Invalid course ID.']);
                    exit;
                }
                if ($new_filename) {
                    $db->prepare("UPDATE courses SET title=?, mrp=?, price=?, category=?, description=?, image=? WHERE id=?")
                       ->execute([$title, $mrp, $price, $category, $description, $new_filename, $id]);
                } else {
                    $db->prepare("UPDATE courses SET title=?, mrp=?, price=?, category=?, description=? WHERE id=?")
                       ->execute([$title, $mrp, $price, $category, $description, $id]);
                }
                echo json_encode(['status' => 'success', 'message' => 'Course updated cleanly!']);
            }
        } catch (Exception $e) {
            echo json_encode(['status' => 'error', 'message' => 'Database error: ' . $e->getMessage()]);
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
            $chIds = $db->prepare("SELECT id FROM chapters WHERE course_id = ?");
            $chIds->execute([$id]);
            foreach ($chIds->fetchAll(PDO::FETCH_COLUMN) as $chid) {
                $db->prepare("DELETE FROM videos WHERE chapter_id = ?")->execute([$chid]);
                $db->prepare("DELETE FROM notes WHERE chapter_id = ?")->execute([$chid]);
            }
            $db->prepare("DELETE FROM chapters WHERE course_id = ?")->execute([$id]);
            $db->prepare("DELETE FROM assignments WHERE course_id = ?")->execute([$id]);
            $db->prepare("DELETE FROM courses WHERE id = ?")->execute([$id]);
            echo json_encode(['status' => 'success', 'message' => 'Course and its chapters deleted cleanly!']);
        } catch (Exception $e) {
            echo json_encode(['status' => 'error', 'message' => 'Failed to delete: ' . $e->getMessage()]);
        }
        exit;
    }

    if ($action === 'toggle_hide') {
        $id = intval($_POST['id'] ?? 0);
        $hide = intval($_POST['hide'] ?? 0) ? 1 : 0;
        if ($id > 0) {
            $db->prepare("UPDATE courses SET is_hidden = ? WHERE id = ?")->execute([$hide, $id]);
            echo json_encode(['status' => 'success', 'message' => $hide ? 'Course hidden from students.' : 'Course is now visible to students.']);
            exit;
        }
    }

    if ($action === 'set_global_paid_mode') {
        $hide_paid = intval($_POST['hide_paid'] ?? 1) ? 1 : 0;
        $sid = (int)$db->query("SELECT MIN(id) FROM settings")->fetchColumn();
        if ($sid > 0) {
            $db->prepare("UPDATE settings SET hide_paid_courses = ? WHERE id = ?")->execute([$hide_paid, $sid]);
        }
        echo json_encode([
            'status' => 'success',
            'message' => $hide_paid
                ? 'Play Store Safe Mode ON: All paid courses & checkout hidden! Free courses stay live.'
                : 'Paid Courses Restored: Paid courses & checkout are now visible to students!'
        ]);
        exit;
    }

    if ($action === 'save_categories') {
        $raw = trim((string)($_POST['categories_lines'] ?? ''));
        $lines = array_values(array_unique(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', $raw)))));
        if (empty($lines)) $lines = ['BEU CSE / IT', 'General'];
        save_bot_automation_config($db, ['custom_course_categories' => json_encode($lines, JSON_UNESCAPED_UNICODE)]);
        echo json_encode(['status' => 'success', 'message' => 'Saved ' . count($lines) . ' categories!']);
        exit;
    }
}

require_once __DIR__ . '/common/header.php';
$categories = ensure_course_categories_list($db);
$paid_hidden_global = is_paid_courses_hidden($db);

$courses = [];
try {
    $courses = $db->query("
        SELECT c.*,
            (SELECT COUNT(*) FROM chapters ch WHERE ch.course_id = c.id) AS chap_cnt,
            (SELECT COUNT(*) FROM videos v JOIN chapters ch ON ch.id = v.chapter_id WHERE ch.course_id = c.id) AS vid_cnt,
            (SELECT COUNT(*) FROM notes n JOIN chapters ch ON ch.id = n.chapter_id WHERE ch.course_id = c.id) AS note_cnt
        FROM courses c
        ORDER BY c.id DESC
    ")->fetchAll();
} catch (Exception $e) {}
?>

<div class="max-w-6xl mx-auto p-4 md:p-6 space-y-6 pb-20">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-xl font-black text-slate-900">Full-Power Course Builder &amp; Categories</h1>
            <p class="text-xs text-slate-500">Create/rename courses, manage custom categories freely, and open any Course Studio to add Videos, Notes, Assignments &amp; Quizzes in one place.</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <button type="button" onclick="setGlobalPaidMode(<?= $paid_hidden_global ? 0 : 1 ?>)" class="px-4 py-2.5 <?= $paid_hidden_global ? 'bg-emerald-600 hover:bg-emerald-700 text-white' : 'bg-amber-500 hover:bg-amber-600 text-white' ?> rounded-xl text-xs font-black uppercase">
                <i class="fab fa-google-play mr-1"></i> <?= $paid_hidden_global ? 'Unhide Paid Courses (Live Mode)' : 'Hide All Paid Courses (Play Store Mode)' ?>
            </button>
            <button type="button" onclick="document.getElementById('cat_mgr_modal').classList.remove('hidden')" class="px-4 py-2.5 bg-violet-50 border border-violet-200 text-violet-700 rounded-xl text-xs font-black uppercase">
                <i class="fas fa-tags mr-1"></i> Edit Categories
            </button>
            <a href="index.php" class="px-4 py-2.5 bg-slate-100 text-slate-700 rounded-xl text-xs font-bold uppercase">Dashboard</a>
        </div>
    </div>

    <div class="p-4 rounded-2xl border <?= $paid_hidden_global ? 'bg-amber-50 border-amber-200 text-amber-900' : 'bg-emerald-50 border-emerald-200 text-emerald-900' ?> text-xs flex flex-wrap items-center justify-between gap-2">
        <span>
            <i class="fas <?= $paid_hidden_global ? 'fa-eye-slash' : 'fa-eye' ?> mr-1.5"></i>
            <strong>Storefront Status:</strong>
            <?= $paid_hidden_global ? 'Play Store Safe Mode ON — Paid courses (price > ₹0) are hidden from students; only Free (₹0) courses show.' : 'All active Paid & Free courses are visible to students.' ?>
        </span>
    </div>

    <div id="course_alert" class="hidden p-3.5 rounded-2xl text-xs font-bold text-center"></div>

    <!-- Course Create / Edit Card -->
    <div id="add_course_anchor" class="bg-white border border-slate-200 rounded-3xl p-6 shadow-sm">
        <div class="flex items-center justify-between mb-4">
            <h2 id="form_mode_title" class="text-sm font-black uppercase tracking-wider text-slate-900">Create New Course / Batch</h2>
            <button type="button" id="cancel_edit_btn" onclick="resetCourseForm()" class="hidden px-3 py-1.5 bg-slate-100 text-slate-700 rounded-lg text-[11px] font-black uppercase">Cancel Edit</button>
        </div>

        <form id="course_crud_form" class="space-y-4">
            <?php echo csrf_field(); ?>
            <input type="hidden" name="ajax_action" id="form_action_input" value="add">
            <input type="hidden" name="id" id="form_course_id" value="">

            <div class="grid grid-cols-1 md:grid-cols-3 gap-3 text-xs">
                <div class="md:col-span-2">
                    <label class="block text-[10px] font-black uppercase text-slate-400 mb-1">Course Title *</label>
                    <input type="text" name="title" id="form_title" required placeholder="e.g. BEU Sem 3 Complete CSE Masterclass (DSA + OOP)" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2.5 font-bold">
                </div>
                <div>
                    <label class="block text-[10px] font-black uppercase text-slate-400 mb-1">Thumbnail (optional)</label>
                    <input type="file" name="thumbnail" id="form_thumbnail" accept="image/*" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-2.5 py-2 text-[11px]">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-4 gap-3 text-xs">
                <div>
                    <label class="block text-[10px] font-black uppercase text-slate-400 mb-1">Pick Existing Category</label>
                    <select name="category" id="form_category" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2.5 font-bold">
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?php echo htmlspecialchars($cat); ?>"><?php echo htmlspecialchars($cat); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block text-[10px] font-black uppercase text-slate-400 mb-1">Or Type Custom Category</label>
                    <input type="text" name="custom_category" id="form_custom_category" placeholder="e.g. BEU Sem 5 AI/ML" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2.5 font-bold">
                </div>
                <div>
                    <label class="block text-[10px] font-black uppercase text-slate-400 mb-1">MRP (₹)</label>
                    <input type="number" name="mrp" id="form_mrp" required value="999" min="0" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2.5 font-black">
                </div>
                <div>
                    <label class="block text-[10px] font-black uppercase text-slate-400 mb-1">Selling Price (0 = Free)</label>
                    <input type="number" name="price" id="form_price" required value="299" min="0" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2.5 font-black">
                </div>
            </div>

            <div>
                <label class="block text-[10px] font-black uppercase text-slate-400 mb-1">Course Description / Syllabus Overview</label>
                <textarea name="description" id="form_description" rows="2" placeholder="Complete video lectures, chapter PDFs, assignments & quizzes..." class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2 text-xs"></textarea>
            </div>

            <button type="submit" id="submit_btn" class="px-6 py-3 bg-indigo-600 hover:bg-indigo-700 text-white rounded-xl text-xs font-black uppercase tracking-wider shadow-sm">
                <i class="fas fa-plus-circle mr-1.5"></i> Save &amp; Create Course
            </button>
        </form>
    </div>

    <!-- Courses Inventory Grid -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
        <?php foreach ($courses as $c): ?>
            <div class="bg-white border border-slate-200 rounded-3xl p-5 shadow-sm flex flex-col justify-between space-y-4">
                <div class="space-y-2">
                    <div class="flex items-center justify-between gap-2">
                        <span class="px-2.5 py-0.5 rounded-full bg-indigo-50 text-indigo-700 text-[10px] font-black uppercase truncate"><?php echo htmlspecialchars($c['category'] ?? 'General'); ?></span>
                        <div class="flex items-center gap-1.5 shrink-0">
                            <?php if (intval($c['is_hidden'] ?? 0) === 1 || ($paid_hidden_global && floatval($c['price']) > 0)): ?>
                                <span class="px-2 py-0.5 rounded-full bg-amber-100 text-amber-800 text-[9px] font-black uppercase">Hidden</span>
                            <?php endif; ?>
                            <span class="text-xs font-black text-emerald-700"><?php echo floatval($c['price']) <= 0 ? 'FREE' : '₹' . number_format((float)$c['price']); ?></span>
                        </div>
                    </div>
                    <h3 class="text-sm font-black text-slate-900 leading-snug"><?php echo htmlspecialchars($c['title']); ?></h3>
                    <p class="text-[11px] text-slate-500 line-clamp-2"><?php echo htmlspecialchars($c['description'] ?? ''); ?></p>
                    <div class="flex flex-wrap gap-2 pt-1 text-[10px] font-black text-slate-600">
                        <span class="px-2 py-1 rounded-lg bg-slate-100"><i class="fas fa-layer-group text-indigo-500 mr-1"></i> <?php echo (int)$c['chap_cnt']; ?> Chapters</span>
                        <span class="px-2 py-1 rounded-lg bg-slate-100"><i class="fas fa-video text-rose-500 mr-1"></i> <?php echo (int)$c['vid_cnt']; ?> Videos</span>
                        <span class="px-2 py-1 rounded-lg bg-slate-100"><i class="fas fa-file-pdf text-emerald-500 mr-1"></i> <?php echo (int)$c['note_cnt']; ?> PDFs</span>
                    </div>
                </div>

                <div class="space-y-2 pt-2 border-t border-slate-100">
                    <a href="course_studio.php?course_id=<?php echo (int)$c['id']; ?>" class="block w-full py-2.5 bg-slate-900 hover:bg-slate-800 text-white rounded-xl text-xs font-black uppercase text-center transition">
                        <i class="fas fa-sliders-h mr-1.5 text-cyan-400"></i> Open Content Studio (Videos/PDF/Quiz)
                    </a>
                    <div class="grid grid-cols-3 gap-1.5">
                        <button type="button" onclick='editCourseRow(<?php echo json_encode($c, JSON_HEX_APOS | JSON_HEX_QUOT); ?>)' class="py-2 bg-sky-50 text-sky-700 rounded-xl text-[10px] font-black uppercase hover:bg-sky-100">
                            <i class="fas fa-edit"></i> Edit
                        </button>
                        <button type="button" onclick="toggleHideCourse(<?php echo (int)$c['id']; ?>, <?php echo intval($c['is_hidden'] ?? 0) ? 0 : 1; ?>)" class="py-2 <?php echo intval($c['is_hidden'] ?? 0) ? 'bg-emerald-50 text-emerald-700 hover:bg-emerald-100' : 'bg-amber-50 text-amber-700 hover:bg-amber-100'; ?> rounded-xl text-[10px] font-black uppercase">
                            <i class="fas <?php echo intval($c['is_hidden'] ?? 0) ? 'fa-eye' : 'fa-eye-slash'; ?>"></i> <?php echo intval($c['is_hidden'] ?? 0) ? 'Show' : 'Hide'; ?>
                        </button>
                        <button type="button" onclick="deleteCourse(<?php echo (int)$c['id']; ?>)" class="py-2 bg-rose-50 text-rose-700 rounded-xl text-[10px] font-black uppercase hover:bg-rose-100">
                            <i class="fas fa-trash"></i> Del
                        </button>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</div>

<!-- Category Manager Modal -->
<div id="cat_mgr_modal" class="hidden fixed inset-0 z-50 bg-slate-950/60 backdrop-blur-sm flex items-center justify-center p-4">
    <div class="bg-white rounded-3xl max-w-md w-full p-6 space-y-4 shadow-2xl">
        <div class="flex items-center justify-between">
            <h3 class="text-sm font-black text-slate-900">Manage Course Categories (1 per line)</h3>
            <button type="button" onclick="document.getElementById('cat_mgr_modal').classList.add('hidden')" class="text-slate-400 hover:text-slate-700"><i class="fas fa-times"></i></button>
        </div>
        <textarea id="cat_lines_inp" rows="8" class="w-full bg-slate-50 border border-slate-200 rounded-2xl p-3 text-xs font-bold"><?php echo htmlspecialchars(implode("\n", $categories)); ?></textarea>
        <button type="button" onclick="saveCategoryList()" class="w-full py-3 bg-indigo-600 text-white rounded-xl text-xs font-black uppercase">Save Categories List</button>
    </div>
</div>

<script>
function showAlert(msg, ok = true) {
    const el = document.getElementById('course_alert');
    el.textContent = msg;
    el.className = 'p-3.5 rounded-2xl text-xs font-bold text-center ' + (ok ? 'bg-emerald-50 text-emerald-800 border border-emerald-200' : 'bg-rose-50 text-rose-800 border border-rose-200');
}

document.getElementById('course_crud_form').addEventListener('submit', async function(e) {
    e.preventDefault();
    const btn = document.getElementById('submit_btn');
    btn.disabled = true;
    const fd = new FormData(this);
    const d = await (await fetch('course.php', { method: 'POST', body: fd })).json();
    btn.disabled = false;
    if (d.status === 'success') {
        showAlert(d.message, true);
        if (d.course_id) {
            setTimeout(() => window.location.href = 'course_studio.php?course_id=' + d.course_id, 600);
        } else {
            setTimeout(() => window.location.reload(), 650);
        }
    } else {
        showAlert(d.message || 'Error saving course', false);
    }
});

function editCourseRow(c) {
    document.getElementById('form_mode_title').textContent = 'Edit / Rename Course #' + c.id;
    document.getElementById('form_action_input').value = 'edit';
    document.getElementById('form_course_id').value = c.id;
    document.getElementById('form_title').value = c.title || '';
    document.getElementById('form_category').value = c.category || '';
    document.getElementById('form_custom_category').value = '';
    document.getElementById('form_mrp').value = c.mrp || 0;
    document.getElementById('form_price').value = c.price || 0;
    document.getElementById('form_description').value = c.description || '';
    document.getElementById('submit_btn').innerHTML = '<i class="fas fa-save mr-1.5"></i> Update Course';
    document.getElementById('cancel_edit_btn').classList.remove('hidden');
    window.scrollTo({ top: 0, behavior: 'smooth' });
}

function resetCourseForm() {
    document.getElementById('course_crud_form').reset();
    document.getElementById('form_mode_title').textContent = 'Create New Course / Batch';
    document.getElementById('form_action_input').value = 'add';
    document.getElementById('form_course_id').value = '';
    document.getElementById('submit_btn').innerHTML = '<i class="fas fa-plus-circle mr-1.5"></i> Save & Create Course';
    document.getElementById('cancel_edit_btn').classList.add('hidden');
}

async function deleteCourse(id) {
    if (!confirm('Delete this course along with its chapters, videos, and assignments?')) return;
    const fd = new FormData();
    fd.append('ajax_action', 'delete'); fd.append('id', id);
    const d = await (await fetch('course.php', { method: 'POST', body: fd })).json();
    showAlert(d.message, d.status === 'success');
    if (d.status === 'success') setTimeout(() => window.location.reload(), 600);
}

async function saveCategoryList() {
    const fd = new FormData();
    fd.append('ajax_action', 'save_categories');
    fd.append('categories_lines', document.getElementById('cat_lines_inp').value);
    const d = await (await fetch('course.php', { method: 'POST', body: fd })).json();
    if (d.status === 'success') window.location.reload();
}

async function toggleHideCourse(id, hide) {
    const fd = new FormData();
    fd.append('ajax_action', 'toggle_hide'); fd.append('id', id); fd.append('hide', hide);
    const d = await (await fetch('course.php', { method: 'POST', body: fd })).json();
    showAlert(d.message, d.status === 'success');
    if (d.status === 'success') setTimeout(() => window.location.reload(), 450);
}

async function setGlobalPaidMode(hidePaid) {
    const fd = new FormData();
    fd.append('ajax_action', 'set_global_paid_mode'); fd.append('hide_paid', hidePaid);
    const d = await (await fetch('course.php', { method: 'POST', body: fd })).json();
    showAlert(d.message, d.status === 'success');
    if (d.status === 'success') setTimeout(() => window.location.reload(), 550);
}
</script>

<?php require_once __DIR__ . '/common/bottom.php'; ?>
