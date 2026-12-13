<?php
// /admin/banner.php
require_once __DIR__ . '/common/header.php';

$success_msg = '';
$error_msg = '';

// Handle POST Actions with CSRF check
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    if (!verify_csrf()) {
        $error_msg = 'Security token expired.';
    } else {
        $banner_id = intval($_POST['id'] ?? 0);
        try {
            $stmt_fetch = $db->prepare("SELECT image FROM banners WHERE id = ?");
            $stmt_fetch->execute([$banner_id]);
            $image = $stmt_fetch->fetchColumn();
            if ($image) {
                $file_path = __DIR__ . '/../uploads/banners/' . basename($image);
                if (is_file($file_path)) @unlink($file_path);
                $db->prepare("DELETE FROM banners WHERE id = ?")->execute([$banner_id]);
                $success_msg = 'Banner deleted successfully!';
            }
        } catch (Exception $e) {
            $error_msg = 'Failed to delete banner.';
        }
    }
}

// Handle Add Action (Multipart form upload)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add') {
    if (!verify_csrf()) {
        $error_msg = 'Security token expired.';
    } else {
        $link = trim($_POST['link'] ?? '');
        if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
            $file_tmp = $_FILES['image']['tmp_name'];
            $file_ext = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
            $allowed_exts = ['jpg', 'jpeg', 'png', 'webp'];
            if (in_array($file_ext, $allowed_exts, true) && @getimagesize($file_tmp)) {
                $banner_dir = __DIR__ . '/../uploads/banners';
                if (!is_dir($banner_dir)) mkdir($banner_dir, 0777, true);
                $new_filename = 'banner_' . time() . '_' . uniqid() . '.' . $file_ext;
                $upload_path = $banner_dir . '/' . $new_filename;
                if (move_uploaded_file($file_tmp, $upload_path)) {
                    try {
                        $db->prepare("INSERT INTO banners (image, link) VALUES (?, ?)")->execute([$new_filename, $link]);
                        $success_msg = 'Banner uploaded successfully!';
                    } catch (Exception $e) {
                        @unlink($upload_path);
                        $error_msg = 'Database insertion failed.';
                    }
                } else {
                    $error_msg = 'Failed to move uploaded file.';
                }
            } else {
                $error_msg = 'Only valid JPG, JPEG, PNG, and WEBP image files are allowed.';
            }
        } else {
            $error_msg = 'Please select a valid image file to upload.';
        }
    }
}

// Fetch all banners
try {
    $stmt = $db->query("SELECT * FROM banners ORDER BY id DESC");
    $banners = $stmt->fetchAll();
} catch (Exception $e) {
    $banners = [];
}
?>

<!-- Banners Admin Section -->
<div id="banners_admin" class="p-4 space-y-6 max-w-md mx-auto">
    <!-- Header -->
    <div class="flex justify-between items-center">
        <div>
            <h1 class="text-sm font-black uppercase tracking-widest text-[#0284C7]">Manage Banners</h1>
            <p class="text-[10px] text-gray-400 uppercase tracking-wider mt-0.5">Auto-sliding homepage slides</p>
        </div>
        <a href="index.php" class="text-xs font-bold text-gray-500 uppercase tracking-wider">
            <i class="fas fa-arrow-left mr-1"></i> Dashboard
        </a>
    </div>

    <!-- Feedback Alerts -->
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

    <!-- Add Banner Form -->
    <div id="add_banner_anchor" class="bg-white border border-gray-150 p-6 shadow-sm">
        <h2 class="text-xs font-black uppercase tracking-widest text-gray-400 mb-4">Add New Banner</h2>
        <form action="banner.php" method="POST" enctype="multipart/form-data" class="space-y-4">
            <?php echo csrf_field(); ?>
            <input type="hidden" name="action" value="add">
            
            <!-- Image Selector with Preview -->
            <div>
                <label class="block text-[9px] font-black uppercase tracking-widest text-gray-400 mb-1">Banner Image (16:9 Ratio recommended)</label>
                <input type="file" name="image" id="banner_file_input" required accept="image/*" class="w-full bg-gray-50 border border-gray-200 text-xs py-2 px-3 focus:outline-none">
                
                <!-- Real-time 16:9 Image Preview Box -->
                <div class="relative w-full aspect-[16/9] border border-dashed border-gray-200 bg-gray-50 mt-3 flex items-center justify-center overflow-hidden">
                    <img id="image_preview_img" class="w-full h-full object-cover hidden" alt="Banner Preview">
                    <span id="preview_placeholder" class="text-gray-400 text-[10px] uppercase font-bold tracking-wider"><i class="fas fa-image mr-1"></i> Preview Image</span>
                </div>
            </div>

            <!-- Optional Slide Link -->
            <div>
                <label class="block text-[9px] font-black uppercase tracking-widest text-gray-400 mb-1">Redirect Link / URL (Optional)</label>
                <div class="relative">
                    <span class="absolute inset-y-0 left-0 flex items-center pl-3 text-gray-400 text-xs">
                        <i class="fas fa-link"></i>
                    </span>
                    <input type="url" name="link" class="w-full bg-gray-50 border border-gray-200 pl-9 pr-3 py-2.5 text-xs font-bold focus:outline-none focus:border-[#0284C7] focus:bg-white" placeholder="https://example.com/course">
                </div>
            </div>

            <button type="submit" class="w-full bg-[#0284C7] text-white py-3 text-xs font-black uppercase tracking-widest hover:bg-sky-700 transition-colors shadow-sm">
                Upload Banner <i class="fas fa-upload ml-1"></i>
            </button>
        </form>
    </div>

    <!-- Active Banners List -->
    <div class="space-y-4">
        <h2 class="text-xs font-black uppercase tracking-widest text-gray-400 px-1">Active Banners (<?php echo count($banners); ?>)</h2>
        
        <?php if (!empty($banners)): ?>
            <div class="grid grid-cols-1 gap-4">
                <?php foreach ($banners as $b): ?>
                    <div class="bg-white border border-gray-150 shadow-sm overflow-hidden flex flex-col">
                        <div class="relative w-full aspect-[16/9] bg-gray-100">
                            <img src="../uploads/banners/<?php echo htmlspecialchars($b['image']); ?>" class="w-full h-full object-cover" alt="Banner" referrerpolicy="no-referrer">
                        </div>
                        <div class="p-3 flex justify-between items-center text-xs bg-gray-50/50">
                            <span class="text-[9px] font-bold text-gray-500 truncate max-w-[180px]">
                                <?php echo $b['link'] ? 'Link: ' . htmlspecialchars($b['link']) : 'No redirect link'; ?>
                            </span>
                            <form action="banner.php" method="POST" onsubmit="return confirm('Are you sure you want to delete this banner?')" class="inline">
                                <?php echo csrf_field(); ?>
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id" value="<?php echo $b['id']; ?>">
                                <button type="submit" class="text-red-600 font-bold uppercase text-[10px] tracking-wider hover:underline">
                                    <i class="fas fa-trash-alt mr-1"></i> Delete
                                </button>
                            </form>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="text-center py-8 px-4 bg-white border border-dashed border-gray-200 text-xs text-gray-400 font-bold uppercase tracking-wider">
                No active sliders found. Home page will display beautiful default banner templates.
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Preview Script -->
<script>
    document.addEventListener('DOMContentLoaded', function() {
        const fileInput = document.getElementById('banner_file_input');
        const imgPreview = document.getElementById('image_preview_img');
        const placeholder = document.getElementById('preview_placeholder');

        if (fileInput && imgPreview && placeholder) {
            fileInput.addEventListener('change', function() {
                const file = this.files[0];
                if (file) {
                    const reader = new FileReader();
                    reader.onload = function(e) {
                        imgPreview.src = e.target.result;
                        imgPreview.classList.remove('hidden');
                        placeholder.classList.add('hidden');
                    }
                    reader.readAsDataURL(file);
                } else {
                    imgPreview.classList.add('hidden');
                    placeholder.classList.remove('hidden');
                }
            });
        }
    });
</script>

<?php 
require_once __DIR__ . '/common/bottom.php';
?>
