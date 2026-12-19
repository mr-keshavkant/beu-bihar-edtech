<?php
// /admin/certificates.php
require_once __DIR__ . '/common/header.php';

$success_msg = '';
$error_msg = '';

// Handle POST operations
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $error_msg = 'Security token expired. Please refresh and try again.';
    } elseif (isset($_POST['action'])) {
        if ($_POST['action'] === 'save_template') {
            $course_id = intval($_POST['course_id'] ?? 0);
            $title = trim($_POST['title'] ?? '');
            $signatory = trim($_POST['signatory'] ?? '');
            
            if ($course_id <= 0 || empty($title) || empty($signatory)) {
                $error_msg = 'Please fill in all template fields.';
            } else {
                try {
                    // Check if already exists
                    $stmt_chk = $db->prepare("SELECT id FROM certificate_templates WHERE course_id = ?");
                    $stmt_chk->execute([$course_id]);
                    $exists = $stmt_chk->fetch();
                    
                    if ($exists) {
                        $stmt = $db->prepare("UPDATE certificate_templates SET title = ?, signatory = ? WHERE course_id = ?");
                        $stmt->execute([$title, $signatory, $course_id]);
                    } else {
                        $stmt = $db->prepare("INSERT INTO certificate_templates (course_id, title, signatory) VALUES (?, ?, ?)");
                        $stmt->execute([$course_id, $title, $signatory]);
                    }
                    $success_msg = 'Certificate template saved successfully!';
                } catch (Exception $e) {
                    $error_msg = 'Database error: ' . $e->getMessage();
                }
            }
        }
    }
}

// Fetch all courses
$courses = $db->query("SELECT * FROM courses ORDER BY title ASC")->fetchAll();

// Fetch templates and map by course_id
$templates_raw = $db->query("SELECT * FROM certificate_templates")->fetchAll();
$templates = [];
foreach ($templates_raw as $t) {
    $templates[$t['course_id']] = $t;
}

// Fetch all issued certificates
$certificates = $db->query("SELECT cert.*, u.name as user_name, u.email as user_email, c.title as course_title FROM certificates cert JOIN users u ON cert.user_id = u.id JOIN courses c ON cert.course_id = c.id ORDER BY cert.issued_at DESC")->fetchAll();
?>

<div class="max-w-5xl mx-auto p-4 md:p-6">
    <div class="flex items-center space-x-2 mb-6">
        <div class="w-10 h-10 bg-[#0284C7] text-white flex items-center justify-center text-lg font-bold rounded-xl shadow-md">
            <i class="fas fa-award"></i>
        </div>
        <div>
            <h1 class="text-xl font-black uppercase tracking-wider text-slate-800">Certificate Designer & Records</h1>
            <p class="text-xs text-slate-500">Design automated certificate templates and view issued credentials</p>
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

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        <!-- Certificate Design Forms -->
        <div class="lg:col-span-5">
            <div class="bg-white p-5 rounded-2xl shadow-sm border border-slate-150">
                <h2 class="text-xs font-black uppercase tracking-widest text-slate-400 mb-4 border-b border-slate-100 pb-2">Configure Course Templates</h2>
                
                <?php if (empty($courses)): ?>
                    <p class="text-xs text-slate-400 text-center py-4">Please add a course first before designing templates.</p>
                <?php else: ?>
                    <div class="space-y-4">
                        <?php foreach ($courses as $c): ?>
                            <?php 
                            $t = $templates[$c['id']] ?? null;
                            $t_title = $t['title'] ?? 'Certificate of Completion';
                            $t_signatory = $t['signatory'] ?? 'B.U. Bihar Academic Board';
                            ?>
                            <form method="POST" class="p-4 border border-slate-100 bg-slate-50 rounded-xl space-y-3">
                                <?php echo csrf_field(); ?>
                                <input type="hidden" name="action" value="save_template">
                                <input type="hidden" name="course_id" value="<?php echo $c['id']; ?>">
                                
                                <div class="flex items-center justify-between mb-1">
                                    <h3 class="font-black text-xs text-slate-700 max-w-[80%] truncate"><?php echo htmlspecialchars($c['title']); ?></h3>
                                    <span class="text-[9px] font-bold text-[#0284C7] bg-[#0284C7]/10 px-1.5 py-0.5 rounded-full uppercase">ID: <?php echo $c['id']; ?></span>
                                </div>

                                <div>
                                    <label class="block text-[8px] font-black uppercase tracking-widest text-slate-400 mb-1">Certificate Header Title</label>
                                    <input type="text" name="title" required value="<?php echo htmlspecialchars($t_title); ?>" placeholder="e.g. Master Class Achievement" class="w-full bg-white border border-slate-200 px-3 py-2 text-xs font-bold rounded-xl focus:outline-none focus:border-[#0284C7]">
                                </div>

                                <div>
                                    <label class="block text-[8px] font-black uppercase tracking-widest text-slate-400 mb-1">Authorised Signatory / Presenter</label>
                                    <input type="text" name="signatory" required value="<?php echo htmlspecialchars($t_signatory); ?>" placeholder="e.g. Dr. Keshav, CEO" class="w-full bg-white border border-slate-200 px-3 py-2 text-xs font-bold rounded-xl focus:outline-none focus:border-[#0284C7]">
                                </div>

                                <button type="submit" class="w-full bg-[#0284C7] hover:bg-[#026c9c] text-white py-2 text-[10px] font-black uppercase tracking-widest rounded-lg shadow-sm transition-all">
                                    Save Template
                                </button>
                            </form>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Issued Certificates Log -->
        <div class="lg:col-span-7">
            <div class="bg-white p-5 rounded-2xl shadow-sm border border-slate-150 min-h-[400px]">
                <h2 class="text-xs font-black uppercase tracking-widest text-slate-400 mb-4 border-b border-slate-100 pb-2">Issued Certificates Log (<?php echo count($certificates); ?>)</h2>
                
                <?php if (empty($certificates)): ?>
                    <div class="flex flex-col items-center justify-center h-64 text-center text-slate-400">
                        <i class="fas fa-certificate text-3xl mb-2"></i>
                        <p class="text-xs">No certificates have been issued yet. They will issue automatically once students watch 100% of the course videos.</p>
                    </div>
                <?php else: ?>
                    <div class="space-y-3">
                        <?php foreach ($certificates as $cert): ?>
                            <div class="p-3 border border-slate-100 bg-slate-50 rounded-xl flex items-center justify-between">
                                <div class="max-w-[70%]">
                                    <h4 class="font-bold text-xs text-slate-800 leading-snug"><?php echo htmlspecialchars($cert['user_name']); ?></h4>
                                    <p class="text-[9px] uppercase tracking-wider text-[#0284C7] font-bold mt-0.5">Course: <?php echo htmlspecialchars($cert['course_title']); ?></p>
                                    <p class="text-[9px] uppercase tracking-wider text-slate-400 mt-1">Code: <?php echo htmlspecialchars($cert['certificate_code']); ?></p>
                                </div>
                                <div class="text-right">
                                    <span class="block text-[8px] text-slate-400 uppercase tracking-widest font-bold">Issued At</span>
                                    <span class="block text-[10px] text-slate-600 font-bold mt-0.5"><?php echo date('Y-m-d', strtotime($cert['issued_at'])); ?></span>
                                    <!-- Anchor link to preview certificate as student -->
                                    <a href="../certificate.php?code=<?php echo htmlspecialchars($cert['certificate_code']); ?>" target="_blank" class="inline-block text-[9px] font-black text-green-600 uppercase tracking-wider mt-1 hover:underline">
                                        View Certificate <i class="fas fa-external-link-alt ml-0.5 text-[8px]"></i>
                                    </a>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php
require_once __DIR__ . '/common/bottom.php';
?>
