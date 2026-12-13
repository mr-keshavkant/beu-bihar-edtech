<?php
// /admin/organizers.php
require_once __DIR__ . '/common/header.php';

$success_msg = '';
$error_msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $error_msg = 'Security token expired.';
    } else {
        $action = $_POST['action'] ?? '';
        if ($action === 'add_organizer') {
            $branch = trim($_POST['branch'] ?? 'CSE');
            $semester = max(1, min(8, intval($_POST['semester'] ?? 1)));
            $subject = trim($_POST['subject'] ?? '');
            $title = trim($_POST['title'] ?? '');
            $paper_year = trim($_POST['paper_year'] ?? '');
            $drive_url = trim($_POST['file_url'] ?? '');

            if (empty($subject) || empty($title)) {
                $error_msg = 'Subject and Title are required.';
            } else {
                $final_url = $drive_url;
                if (isset($_FILES['pdf_file']) && $_FILES['pdf_file']['error'] === UPLOAD_ERR_OK) {
                    $ext = strtolower(pathinfo($_FILES['pdf_file']['name'], PATHINFO_EXTENSION));
                    if ($ext !== 'pdf') {
                        $error_msg = 'Only PDF files are allowed.';
                    } else {
                        $notes_dir = __DIR__ . '/../uploads/notes';
                        if (!is_dir($notes_dir)) mkdir($notes_dir, 0777, true);
                        $new_name = 'PYQ_' . time() . '_' . uniqid() . '.pdf';
                        if (move_uploaded_file($_FILES['pdf_file']['tmp_name'], $notes_dir . '/' . $new_name)) {
                            $final_url = $new_name;
                        }
                    }
                }

                if (empty($error_msg)) {
                    if (empty($final_url)) {
                        $error_msg = 'Upload a PDF or enter a Google Drive link.';
                    } else {
                        $db->prepare("INSERT INTO organizers_db (branch, semester, subject, title, paper_year, file_url) VALUES (?, ?, ?, ?, ?, ?)")
                            ->execute([$branch, $semester, $subject, $title, $paper_year, $final_url]);
                        $success_msg = 'PYQ Organizer added!';
                    }
                }
            }
        } elseif ($action === 'delete_organizer') {
            $id = intval($_POST['id'] ?? 0);
            $stmt = $db->prepare("SELECT file_url FROM organizers_db WHERE id = ?");
            $stmt->execute([$id]);
            $fu = $stmt->fetchColumn();
            if ($fu && strpos($fu, 'http') !== 0) {
                @unlink(__DIR__ . '/../uploads/notes/' . basename($fu));
            }
            $db->prepare("DELETE FROM organizers_db WHERE id = ?")->execute([$id]);
            $success_msg = 'Organizer deleted.';
        }
    }
}

$organizers = $db->query("SELECT * FROM organizers_db ORDER BY id DESC")->fetchAll();
?>

<div class="max-w-5xl mx-auto p-4 md:p-6 space-y-6 pb-16">
    <div class="flex justify-between items-center">
        <div>
            <h1 class="text-lg font-black uppercase tracking-wider text-slate-900">Manage PYQ Organizers</h1>
            <p class="text-xs text-slate-500">Upload solved BEU PYQ PDFs or paste Google Drive links</p>
        </div>
        <a href="index.php" class="text-xs font-bold text-slate-500 hover:text-indigo-600 uppercase"><i class="fas fa-arrow-left mr-1"></i> Dashboard</a>
    </div>

    <?php if ($success_msg): ?><div class="p-3 bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-bold rounded-xl"><?php echo htmlspecialchars($success_msg); ?></div><?php endif; ?>
    <?php if ($error_msg): ?><div class="p-3 bg-red-50 border border-red-200 text-red-700 text-xs font-bold rounded-xl"><?php echo htmlspecialchars($error_msg); ?></div><?php endif; ?>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        <div class="lg:col-span-5 bg-white border border-slate-200 rounded-2xl p-5 shadow-sm h-fit">
            <h2 class="text-xs font-black uppercase tracking-widest text-indigo-600 mb-4">Add Solved PYQ Organizer</h2>
            <form method="POST" enctype="multipart/form-data" class="space-y-3.5">
                <?php echo csrf_field(); ?>
                <input type="hidden" name="action" value="add_organizer">
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-[10px] font-black uppercase text-slate-400 mb-1">Branch</label>
                        <select name="branch" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2.5 text-xs font-bold">
                            <option value="CSE">CSE</option><option value="CE">CE</option><option value="ME">ME</option><option value="EE">EE</option><option value="ECE">ECE</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-[10px] font-black uppercase text-slate-400 mb-1">Semester</label>
                        <select name="semester" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2.5 text-xs font-bold">
                            <?php for ($s = 1; $s <= 8; $s++): ?><option value="<?php echo $s; ?>">Sem <?php echo $s; ?></option><?php endfor; ?>
                        </select>
                    </div>
                </div>
                <div>
                    <label class="block text-[10px] font-black uppercase text-slate-400 mb-1">Subject Name</label>
                    <input type="text" name="subject" required class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2.5 text-xs font-bold" placeholder="e.g. Data Structures & Algorithms">
                </div>
                <div class="grid grid-cols-3 gap-2">
                    <div class="col-span-2">
                        <label class="block text-[10px] font-black uppercase text-slate-400 mb-1">Organizer Title</label>
                        <input type="text" name="title" required class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2.5 text-xs font-bold" placeholder="BEU Solved Organizer">
                    </div>
                    <div>
                        <label class="block text-[10px] font-black uppercase text-slate-400 mb-1">Year(s)</label>
                        <input type="text" name="paper_year" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2.5 text-xs font-bold" placeholder="2019-2025">
                    </div>
                </div>
                <div>
                    <label class="block text-[10px] font-black uppercase text-slate-400 mb-1">Google Drive / PDF Link</label>
                    <input type="url" name="file_url" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2.5 text-xs" placeholder="https://drive.google.com/file/d/...">
                </div>
                <div>
                    <label class="block text-[10px] font-black uppercase text-slate-400 mb-1">OR Upload PDF File</label>
                    <input type="file" name="pdf_file" accept="application/pdf" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs">
                </div>
                <button type="submit" class="w-full bg-indigo-600 hover:bg-indigo-700 text-white py-3 rounded-xl text-xs font-black uppercase tracking-widest">Save Organizer</button>
            </form>
        </div>

        <div class="lg:col-span-7 space-y-3">
            <?php foreach ($organizers as $o): ?>
                <div class="bg-white border border-slate-200 rounded-2xl p-4 shadow-sm flex items-center justify-between gap-3">
                    <div class="min-w-0">
                        <span class="px-2 py-0.5 rounded-full bg-indigo-50 text-indigo-700 text-[9px] font-black uppercase"><?php echo htmlspecialchars($o['branch']); ?> • Sem <?php echo (int)$o['semester']; ?></span>
                        <h3 class="text-xs font-black text-slate-900 mt-1 truncate"><?php echo htmlspecialchars($o['title']); ?></h3>
                        <p class="text-[11px] text-slate-500 truncate"><?php echo htmlspecialchars($o['subject']); ?> <?php echo $o['paper_year'] ? '(' . htmlspecialchars($o['paper_year']) . ')' : ''; ?></p>
                    </div>
                    <form method="POST" onsubmit="return confirm('Delete this organizer?')">
                        <?php echo csrf_field(); ?>
                        <input type="hidden" name="action" value="delete_organizer">
                        <input type="hidden" name="id" value="<?php echo $o['id']; ?>">
                        <button type="submit" class="w-8 h-8 rounded-lg bg-red-50 text-red-600 hover:bg-red-100 flex items-center justify-center"><i class="fas fa-trash text-xs"></i></button>
                    </form>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>
<?php require_once __DIR__ . '/common/bottom.php'; ?>
