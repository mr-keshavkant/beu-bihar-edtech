<?php
// /admin/video.php
require_once __DIR__ . '/../common/config.php';
if (!isset($_SESSION['admin_id'])) {
    header('Location: login.php?redirect=' . urlencode('video.php' . (!empty($_SERVER['QUERY_STRING']) ? '?' . $_SERVER['QUERY_STRING'] : '')));
    exit;
}

$chapter_id = intval($_GET['chapter_id'] ?? 0);
if ($chapter_id <= 0) {
    header('Location: course.php');
    exit;
}

// Fetch chapter info & course details BEFORE HTML output
try {
    $stmt = $db->prepare("
        SELECT chapters.*, courses.title AS course_title, courses.id AS course_id 
        FROM chapters 
        JOIN courses ON chapters.course_id = courses.id 
        WHERE chapters.id = ?
    ");
    $stmt->execute([$chapter_id]);
    $chapter = $stmt->fetch();

    if (!$chapter) {
        header('Location: course.php');
        exit;
    }
} catch (Exception $e) {
    header('Location: course.php');
    exit;
}

require_once __DIR__ . '/common/header.php';

$success_msg = '';
$error_msg = '';

// Handle CRUD Operations via standard dynamic multi-part post requests
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if (!verify_csrf()) {
        $error_msg = 'Security token expired. Please refresh and try again.';
    } else {
    $action = $_POST['action'];

    if ($action === 'add') {
        $title = trim($_POST['title'] ?? '');
        $upload_type = $_POST['upload_type'] ?? 'file';
        $is_free_preview = isset($_POST['is_free_preview']) ? 1 : 0;
        
        if (empty($title)) {
            $error_msg = 'Please enter a video title.';
        } else if ($upload_type === 'link') {
            $video_url = trim($_POST['video_url'] ?? '');
            $video_url_720p = trim($_POST['video_url_720p'] ?? '');
            $video_url_360p = trim($_POST['video_url_360p'] ?? '');
            
            if (empty($video_url)) {
                $error_msg = 'Please enter at least the primary video URL.';
            } else {
                try {
                    $stmt_ins = $db->prepare("INSERT INTO videos (chapter_id, title, filename, video_url, video_url_720p, video_url_360p, is_free_preview) VALUES (?, ?, 'LINKED', ?, ?, ?, ?)");
                    $stmt_ins->execute([$chapter_id, $title, $video_url, empty($video_url_720p) ? null : $video_url_720p, empty($video_url_360p) ? null : $video_url_360p, $is_free_preview]);
                    $success_msg = 'Video link cataloged successfully!';
                } catch (Exception $e) {
                    $error_msg = 'Database error: ' . $e->getMessage();
                }
            }
        } else if (isset($_FILES['video_file']) && $_FILES['video_file']['error'] === UPLOAD_ERR_OK) {
            $file_tmp = $_FILES['video_file']['tmp_name'];
            $file_name = $_FILES['video_file']['name'];
            $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));

            if ($file_ext === 'mp4') {
                $vid_dir = __DIR__ . '/../uploads/videos';
                if (!is_dir($vid_dir)) mkdir($vid_dir, 0777, true);
                $new_filename = 'video_' . time() . '_' . uniqid() . '.' . $file_ext;
                $upload_path = $vid_dir . '/' . $new_filename;

                if (move_uploaded_file($file_tmp, $upload_path)) {
                    try {
                        $stmt_ins = $db->prepare("INSERT INTO videos (chapter_id, title, filename, is_free_preview) VALUES (?, ?, ?, ?)");
                        $stmt_ins->execute([$chapter_id, $title, $new_filename, $is_free_preview]);
                        $success_msg = 'Video uploaded and cataloged successfully!';
                    } catch (Exception $e) {
                        $error_msg = 'Database error: ' . $e->getMessage();
                        @unlink($upload_path);
                    }
                } else {
                    $error_msg = 'Failed to save the video file onto the server.';
                }
            } else {
                $error_msg = 'Only standard MP4 (.mp4) video files are supported.';
            }
        } else {
            $error_msg = 'Please select a valid video file to upload.';
        }
    }

    if ($action === 'edit') {
        $id = intval($_POST['id'] ?? 0);
        $title = trim($_POST['title'] ?? '');
        $upload_type = $_POST['upload_type'] ?? 'file';
        $is_free_preview = isset($_POST['is_free_preview']) ? 1 : 0;
        $video_url = trim($_POST['video_url'] ?? '');
        $video_url_720p = trim($_POST['video_url_720p'] ?? '');
        $video_url_360p = trim($_POST['video_url_360p'] ?? '');

        if ($id <= 0 || empty($title)) {
            $error_msg = 'Please fill in a valid video title.';
        } else {
            try {
                if ($upload_type === 'file' && isset($_FILES['video_file']) && $_FILES['video_file']['error'] === UPLOAD_ERR_OK) {
                    $file_tmp = $_FILES['video_file']['tmp_name'];
                    $file_name = $_FILES['video_file']['name'];
                    $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));

                    if ($file_ext === 'mp4') {
                        $new_filename = 'video_' . time() . '_' . uniqid() . '.' . $file_ext;
                        $upload_path = __DIR__ . '/../uploads/videos/' . $new_filename;

                        if (move_uploaded_file($file_tmp, $upload_path)) {
                            $stmt_old = $db->prepare("SELECT filename FROM videos WHERE id = ?");
                            $stmt_old->execute([$id]);
                            $old_file = $stmt_old->fetchColumn();
                            if ($old_file && $old_file !== 'LINKED') {
                                @unlink(__DIR__ . '/../uploads/videos/' . basename($old_file));
                            }

                            $stmt_upd = $db->prepare("UPDATE videos SET title = ?, filename = ?, video_url = NULL, video_url_720p = NULL, video_url_360p = NULL, is_free_preview = ? WHERE id = ?");
                            $stmt_upd->execute([$title, $new_filename, $is_free_preview, $id]);
                            $success_msg = 'Video file and title updated successfully!';
                        } else {
                            $error_msg = 'Failed to upload new video file.';
                        }
                    } else {
                        $error_msg = 'Only .mp4 files are supported.';
                    }
                } else {
                    if ($upload_type === 'link') {
                        if (empty($video_url)) {
                            $error_msg = 'Please enter a primary stream URL.';
                        } else {
                            $stmt_old = $db->prepare("SELECT filename FROM videos WHERE id = ?");
                            $stmt_old->execute([$id]);
                            $old_file = $stmt_old->fetchColumn();
                            if ($old_file && $old_file !== 'LINKED') {
                                @unlink(__DIR__ . '/../uploads/videos/' . basename($old_file));
                            }
                            $stmt_upd = $db->prepare("UPDATE videos SET title = ?, filename = 'LINKED', video_url = ?, video_url_720p = ?, video_url_360p = ?, is_free_preview = ? WHERE id = ?");
                            $stmt_upd->execute([$title, $video_url, empty($video_url_720p) ? null : $video_url_720p, empty($video_url_360p) ? null : $video_url_360p, $is_free_preview, $id]);
                            $success_msg = 'Video updated successfully!';
                        }
                    } else {
                        $stmt_upd = $db->prepare("UPDATE videos SET title = ?, is_free_preview = ? WHERE id = ?");
                        $stmt_upd->execute([$title, $is_free_preview, $id]);
                        $success_msg = 'Video updated successfully!';
                    }
                }
            } catch (Exception $e) {
                $error_msg = 'Database update failed: ' . $e->getMessage();
            }
        }
    }

    if ($action === 'delete') {
        $id = intval($_POST['id'] ?? 0);

        if ($id > 0) {
            try {
                // Fetch filename to delete from disk
                $stmt_fetch = $db->prepare("SELECT filename FROM videos WHERE id = ? AND chapter_id = ?");
                $stmt_fetch->execute([$id, $chapter_id]);
                $filename = $stmt_fetch->fetchColumn();

                if ($filename) {
                    if ($filename !== 'LINKED') {
                        $file_path = __DIR__ . '/../uploads/videos/' . $filename;
                        if (file_exists($file_path)) {
                            @unlink($file_path);
                        }
                    }

                    $stmt_del = $db->prepare("DELETE FROM videos WHERE id = ? AND chapter_id = ?");
                    $stmt_del->execute([$id, $chapter_id]);
                    $success_msg = 'Video removed successfully from database!';
                }
            } catch (Exception $e) {
                $error_msg = 'Failed to delete video: ' . $e->getMessage();
            }
        }
    }
    }
}

// Fetch current chapter videos
try {
    $stmt_vids = $db->prepare("SELECT * FROM videos WHERE chapter_id = ? ORDER BY id ASC");
    $stmt_vids->execute([$chapter_id]);
    $videos = $stmt_vids->fetchAll();
} catch (Exception $e) {
    $videos = [];
}
?>

<!-- Video Manager Container -->
<div id="video_manager_main" class="p-4 space-y-6 max-w-md mx-auto pb-16">
    <!-- Header -->
    <div class="flex justify-between items-center">
        <div>
            <h1 class="text-sm font-black uppercase tracking-widest text-[#0284C7]">Chapter Videos</h1>
            <p class="text-[10px] text-gray-400 uppercase tracking-wider mt-0.5">Upload instructional lessons</p>
        </div>
        <a href="chapter.php?course_id=<?php echo $chapter['course_id']; ?>" class="text-xs font-bold text-gray-500 uppercase tracking-wider">
            <i class="fas fa-arrow-left mr-1"></i> Syllabus
        </a>
    </div>

    <!-- Active Chapter Breadcrumb Card -->
    <div class="bg-white border border-gray-150 p-4 shadow-sm text-xs">
        <span class="block text-[8px] font-black text-gray-400 uppercase tracking-widest">Course: <?php echo htmlspecialchars($chapter['course_title']); ?></span>
        <span class="block font-black text-[#0284C7] mt-0.5 uppercase tracking-wide">Chapter: <?php echo htmlspecialchars($chapter['title']); ?></span>
    </div>

    <!-- Status Alerts -->
    <?php if (!empty($success_msg)): ?>
        <div class="p-3 bg-green-50 border border-green-100 text-green-700 text-xs font-bold uppercase tracking-wider text-center">
            <i class="fas fa-check-circle mr-1"></i> <?php echo htmlspecialchars($success_msg); ?>
        </div>
    <?php endif; ?>

    <?php if (!empty($error_msg)): ?>
        <div class="p-3 bg-red-50 border border-red-100 text-red-700 text-xs font-bold uppercase tracking-wider text-center">
            <i class="fas fa-exclamation-triangle mr-1"></i> <?php echo htmlspecialchars($error_msg); ?>
        </div>
    <?php endif; ?>

    <!-- Upload/Edit Video form -->
    <div id="video_form_card" class="bg-white border border-gray-150 p-6 shadow-sm rounded-2xl">
        <h3 id="form_title" class="text-xs font-black uppercase tracking-widest text-slate-800 mb-4">Upload New Video Lesson</h3>
        
        <form action="" method="POST" enctype="multipart/form-data" class="space-y-4">
            <?php echo csrf_field(); ?>
            <input type="hidden" name="action" id="form_action" value="add">
            <input type="hidden" name="id" id="form_video_id" value="">

            <div>
                <label class="block text-[9px] font-black uppercase tracking-widest text-gray-400 mb-1">Video Lesson Title</label>
                <input type="text" name="title" id="form_video_title" required class="w-full bg-slate-50 border border-slate-200 text-xs py-2.5 px-3 focus:outline-none focus:border-[#0284C7] font-bold text-gray-700 rounded-xl" placeholder="e.g. Setting up the environment">
            </div>

            <!-- Upload Type Selector -->
            <div>
                <label class="block text-[9px] font-black uppercase tracking-widest text-gray-400 mb-2">Video Resource Source Type</label>
                <div class="flex items-center space-x-6 text-xs font-bold text-slate-700">
                    <label class="flex items-center space-x-2 cursor-pointer">
                        <input type="radio" name="upload_type" id="upload_type_file" value="file" checked onchange="toggleUploadFields('file')" class="text-[#0284C7] focus:ring-[#0284C7]">
                        <span>Local MP4 File Upload</span>
                    </label>
                    <label class="flex items-center space-x-2 cursor-pointer">
                        <input type="radio" name="upload_type" id="upload_type_link" value="link" onchange="toggleUploadFields('link')" class="text-[#0284C7] focus:ring-[#0284C7]">
                        <span>Link Third-Party Stream (Drive/Cloud)</span>
                    </label>
                </div>
            </div>

            <!-- Local MP4 File Upload Block -->
            <div id="video_file_input_block" class="transition-all duration-300">
                <label class="block text-[9px] font-black uppercase tracking-widest text-gray-400 mb-1">Select Video File (.MP4 format)</label>
                <input type="file" name="video_file" id="form_video_file" accept="video/mp4" class="w-full bg-slate-50 border border-slate-200 text-xs py-2 px-3 focus:outline-none rounded-xl">
            </div>

            <!-- External Links Input Block -->
            <div id="video_links_input_block" class="hidden space-y-3 transition-all duration-300">
                <div>
                    <label class="block text-[9px] font-black uppercase tracking-widest text-gray-400 mb-1">Primary Video URL (Google Drive / YouTube / Direct MP4)</label>
                    <input type="url" name="video_url" id="form_video_url" class="w-full bg-slate-50 border border-slate-200 text-xs py-2.5 px-3 focus:outline-none focus:border-[#0284C7] font-medium text-slate-700 rounded-xl" placeholder="https://drive.google.com/file/d/.../view or https://youtu.be/...">
                    <span class="block text-[8px] text-slate-400 mt-1 font-semibold leading-relaxed">💡 Google Drive &amp; YouTube links play directly via Smart Embed Player (zero server load, great for free hosting!). Direct .mp4 URLs use our custom speed/quality player.</span>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-1">
                    <div>
                        <label class="block text-[9px] font-black uppercase tracking-widest text-gray-400 mb-1">HD quality link (720p - Optional)</label>
                        <input type="url" name="video_url_720p" id="form_video_url_720p" class="w-full bg-slate-50 border border-slate-200 text-xs py-2 px-3 focus:outline-none focus:border-[#0284C7] font-medium text-slate-700 rounded-xl" placeholder="https://...720p.mp4">
                    </div>
                    <div>
                        <label class="block text-[9px] font-black uppercase tracking-widest text-gray-400 mb-1">SD quality link (360p - Optional)</label>
                        <input type="url" name="video_url_360p" id="form_video_url_360p" class="w-full bg-slate-50 border border-slate-200 text-xs py-2 px-3 focus:outline-none focus:border-[#0284C7] font-medium text-slate-700 rounded-xl" placeholder="https://...360p.mp4">
                    </div>
                </div>
            </div>

            <label class="flex items-center space-x-2 text-xs font-bold text-emerald-700 bg-emerald-50 border border-emerald-100 rounded-xl p-3 cursor-pointer">
                <input type="checkbox" name="is_free_preview" id="form_is_free_preview" value="1" class="w-4 h-4 accent-emerald-600">
                <span>Allow Free Demo Preview (visible to Guests before purchase)</span>
            </label>

            <div class="flex space-x-2 pt-2">
                <button type="submit" id="submit_btn" class="w-full bg-[#0284C7] text-white py-3.5 text-xs font-black uppercase tracking-widest hover:bg-sky-700 transition-colors shadow-md rounded-xl cursor-pointer">
                    Upload & Save <i class="fas fa-upload ml-1"></i>
                </button>
                <button type="button" id="cancel_btn" onclick="resetFormState()" class="w-1/3 bg-slate-150 text-slate-700 py-3.5 text-xs font-black uppercase tracking-widest hover:bg-slate-200 transition-colors hidden rounded-xl">
                    Cancel
                </button>
            </div>
        </form>
    </div>

    <!-- Uploaded Videos Inventory list -->
    <div class="space-y-3">
        <h3 class="text-xs font-black uppercase tracking-widest text-gray-400 px-1">Uploaded Lectures (<?php echo count($videos); ?>)</h3>

        <?php if (!empty($videos)): ?>
            <div class="space-y-2">
                <?php foreach ($videos as $index => $vid): ?>
                    <div class="bg-white border border-gray-150 p-4 shadow-sm flex flex-col space-y-3 rounded-2xl">
                        <div class="flex items-center space-x-3">
                            <div class="w-10 h-10 bg-[#0284C7]/5 text-[#0284C7] flex items-center justify-center text-base rounded-xl flex-shrink-0">
                                <i class="fas <?php echo $vid['filename'] === 'LINKED' ? 'fa-link' : 'fa-play-circle'; ?>"></i>
                            </div>
                            <div class="truncate min-w-0 flex-grow">
                                <h4 class="font-bold text-xs text-gray-800 truncate">
                                    <?php echo $index + 1; ?>. <?php echo htmlspecialchars($vid['title']); ?>
                                    <?php if (!empty($vid['is_free_preview'])): ?>
                                        <span class="ml-1.5 px-1.5 py-0.5 bg-emerald-50 text-emerald-700 rounded text-[8px] font-black uppercase">Free Demo</span>
                                    <?php endif; ?>
                                </h4>
                                <?php if ($vid['filename'] === 'LINKED'): ?>
                                    <span class="block text-[8px] font-mono text-emerald-600 tracking-wider font-semibold truncate">🔗 Stream Linked (Raw Source Hidden)</span>
                                <?php else: ?>
                                    <span class="block text-[8px] font-mono text-gray-400 tracking-wider truncate">File: <?php echo htmlspecialchars($vid['filename']); ?></span>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="flex justify-end space-x-4 pt-2 border-t border-gray-50 text-[10px] font-black uppercase tracking-wider">
                            <button onclick='startEditVideo(<?php echo json_encode($vid); ?>)' class="text-amber-600 hover:underline">
                                <i class="fas fa-edit mr-1"></i> Edit Details
                            </button>
                            <form action="" method="POST" onsubmit="return confirm('Are you sure you want to delete this lecture from your server permanently?')" class="inline">
                                <?php echo csrf_field(); ?>
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id" value="<?php echo $vid['id']; ?>">
                                <button type="submit" class="text-red-600 hover:underline">
                                    <i class="fas fa-trash-alt mr-1"></i> Delete
                                </button>
                            </form>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="text-center py-8 px-4 bg-white border border-dashed border-gray-200 text-xs text-gray-400 font-bold uppercase tracking-wider rounded-2xl">
                No video lectures uploaded yet. Choose an MP4 file or paste a link above to populate this curriculum.
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Form State script -->
<script>
    const formTitle = document.getElementById('form_title');
    const formAction = document.getElementById('form_action');
    const formVidId = document.getElementById('form_video_id');
    const formVidTitle = document.getElementById('form_video_title');
    const fileInputBlock = document.getElementById('video_file_input_block');
    const fileInput = document.getElementById('form_video_file');
    const linksInputBlock = document.getElementById('video_links_input_block');
    const primaryLinkInput = document.getElementById('form_video_url');
    const link720Input = document.getElementById('form_video_url_720p');
    const link360Input = document.getElementById('form_video_url_360p');
    const submitBtn = document.getElementById('submit_btn');
    const cancelBtn = document.getElementById('cancel_btn');

    function toggleUploadFields(type) {
        if (type === 'file') {
            fileInputBlock.classList.remove('hidden');
            linksInputBlock.classList.add('hidden');
            primaryLinkInput.removeAttribute('required');
        } else {
            fileInputBlock.classList.add('hidden');
            linksInputBlock.classList.remove('hidden');
            primaryLinkInput.setAttribute('required', 'true');
        }
    }

    function startEditVideo(vid) {
        formTitle.textContent = "Edit Video Details";
        formAction.value = "edit";
        formVidId.value = vid.id;
        formVidTitle.value = vid.title;
        document.getElementById('form_is_free_preview').checked = (parseInt(vid.is_free_preview || 0) === 1);
        
        if (vid.filename === 'LINKED') {
            document.getElementById('upload_type_link').checked = true;
            toggleUploadFields('link');
            primaryLinkInput.value = vid.video_url || '';
            link720Input.value = vid.video_url_720p || '';
            link360Input.value = vid.video_url_360p || '';
        } else {
            document.getElementById('upload_type_file').checked = true;
            toggleUploadFields('file');
            primaryLinkInput.value = '';
            link720Input.value = '';
            link360Input.value = '';
        }

        submitBtn.innerHTML = 'Save Changes <i class="fas fa-save ml-1"></i>';
        cancelBtn.classList.remove('hidden');

        document.getElementById('video_form_card').scrollIntoView({ behavior: 'smooth' });
    }

    function resetFormState() {
        formTitle.textContent = "Upload New Video Lesson";
        formAction.value = "add";
        formVidId.value = "";
        formVidTitle.value = "";
        document.getElementById('form_is_free_preview').checked = false;

        document.getElementById('upload_type_file').checked = true;
        toggleUploadFields('file');

        fileInput.value = "";
        primaryLinkInput.value = '';
        link720Input.value = '';
        link360Input.value = '';

        submitBtn.innerHTML = 'Upload & Save <i class="fas fa-upload ml-1"></i>';
        cancelBtn.classList.add('hidden');
    }
</script>

<?php 
require_once __DIR__ . '/common/bottom.php';
?>
