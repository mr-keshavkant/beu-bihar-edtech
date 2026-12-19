<?php
// /admin/notices.php
require_once __DIR__ . '/common/header.php';

$success_msg = '';
$error_msg = '';

// Ensure notices_db is initialized
if ((int)$db->query("SELECT COUNT(*) FROM notices_db")->fetchColumn() === 0) {
    @include_once __DIR__ . '/../api/sync_notices.php';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $error_msg = 'Security token expired.';
    } else {
        $action = $_POST['action'] ?? '';
        if ($action === 'add_notice') {
            $title = trim($_POST['title'] ?? '');
            $category = trim($_POST['category'] ?? 'General');
            $date = trim($_POST['date'] ?? date('F d, Y'));
            $ref_no = trim($_POST['ref_no'] ?? ('BEU/' . strtoupper(substr($category, 0, 2)) . '/' . date('Y') . '-' . rand(100, 999)));
            $urgent = isset($_POST['urgent']) ? 1 : 0;
            $description = trim($_POST['description'] ?? '');
            $portal_link = trim($_POST['portal_link'] ?? '');
            $details = json_encode(array_filter([
                'Published By' => 'BEU Bihar Admin',
                'Official Link' => $portal_link ?: null
            ]));

            if (empty($title) || empty($description)) {
                $error_msg = 'Title and description are required.';
            } else {
                try {
                    $stmt = $db->prepare("INSERT INTO notices_db (title, category, date, ref_no, urgent, description, details) VALUES (?, ?, ?, ?, ?, ?, ?)");
                    $stmt->execute([$title, $category, $date, $ref_no, $urgent, $description, $details]);
                    $success_msg = 'Notice published!';
                } catch (Exception $e) {
                    $error_msg = 'Could not save notice (Ref No must be unique).';
                }
            }
        } elseif ($action === 'sync_official_now') {
            require_once __DIR__ . '/../common/beu_scraper.php';
            $bundle = fetch_beu_live_bundle($db, true);
            $success_msg = 'Synced live BEU Patna notices (' . count($bundle['notices'] ?? []) . ' total)!';
        } elseif ($action === 'delete_notice') {
            $id = intval($_POST['id'] ?? 0);
            if ($id > 0) {
                $db->prepare("DELETE FROM notices_db WHERE id = ?")->execute([$id]);
                $success_msg = 'Notice deleted.';
            }
        }
    }
}

$notices = $db->query("SELECT * FROM notices_db ORDER BY id DESC")->fetchAll();
?>

<div class="max-w-5xl mx-auto p-4 md:p-6 space-y-6 pb-16">
    <div class="flex justify-between items-center">
        <div>
            <h1 class="text-lg font-black uppercase tracking-wider text-slate-900">Manage BEU Notices</h1>
            <p class="text-xs text-slate-500">Publish exam schedules, circulars & university alerts</p>
        </div>
        <div class="flex items-center gap-2">
            <form method="POST" class="inline">
                <?php echo csrf_field(); ?>
                <input type="hidden" name="action" value="sync_official_now">
                <button type="submit" class="px-3.5 py-2 bg-rose-600 hover:bg-rose-700 text-white rounded-xl text-xs font-black uppercase">
                    <i class="fas fa-sync-alt mr-1"></i> Sync Live BEU Notices
                </button>
            </form>
            <a href="index.php" class="text-xs font-bold text-slate-500 hover:text-indigo-600 uppercase"><i class="fas fa-arrow-left mr-1"></i> Dashboard</a>
        </div>
    </div>

    <?php if ($success_msg): ?>
        <div class="p-3 bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-bold rounded-xl"><?php echo htmlspecialchars($success_msg); ?></div>
    <?php endif; ?>
    <?php if ($error_msg): ?>
        <div class="p-3 bg-red-50 border border-red-200 text-red-700 text-xs font-bold rounded-xl"><?php echo htmlspecialchars($error_msg); ?></div>
    <?php endif; ?>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        <div class="lg:col-span-5 bg-white border border-slate-200 rounded-2xl p-5 shadow-sm h-fit">
            <h2 class="text-xs font-black uppercase tracking-widest text-indigo-600 mb-4">Publish New Notice</h2>
            <form method="POST" action="notices.php" class="space-y-3.5">
                <?php echo csrf_field(); ?>
                <input type="hidden" name="action" value="add_notice">
                <div>
                    <label class="block text-[10px] font-black uppercase text-slate-400 mb-1">Notice Title</label>
                    <input type="text" name="title" required class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2.5 text-xs font-bold" placeholder="B.Tech 4th Sem Exam Form Date Extended">
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-[10px] font-black uppercase text-slate-400 mb-1">Category</label>
                        <select name="category" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2.5 text-xs font-bold">
                            <option value="Exams">Exams</option>
                            <option value="Academic">Academic</option>
                            <option value="General">General</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-[10px] font-black uppercase text-slate-400 mb-1">Date</label>
                        <input type="text" name="date" value="<?php echo date('F d, Y'); ?>" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2.5 text-xs font-bold">
                    </div>
                </div>
                <div>
                    <label class="block text-[10px] font-black uppercase text-slate-400 mb-1">Reference No.</label>
                    <input type="text" name="ref_no" value="BEU/EX/<?php echo date('Y') . '-' . rand(100, 999); ?>" required class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2.5 text-xs font-mono">
                </div>
                <div>
                    <label class="block text-[10px] font-black uppercase text-slate-400 mb-1">Official URL (Optional)</label>
                    <input type="url" name="portal_link" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2.5 text-xs" placeholder="https://beu-bih.ac.in/...">
                </div>
                <div>
                    <label class="block text-[10px] font-black uppercase text-slate-400 mb-1">Notice Details</label>
                    <textarea name="description" required rows="3" class="w-full bg-slate-50 border border-slate-200 rounded-xl p-3 text-xs"></textarea>
                </div>
                <label class="flex items-center gap-2 text-xs font-bold text-red-600 cursor-pointer">
                    <input type="checkbox" name="urgent" class="w-4 h-4 accent-red-600"> Mark as Urgent Alert
                </label>
                <button type="submit" class="w-full bg-indigo-600 hover:bg-indigo-700 text-white py-3 rounded-xl text-xs font-black uppercase tracking-widest">
                    Publish Notice
                </button>
            </form>
        </div>

        <div class="lg:col-span-7 space-y-3">
            <?php foreach ($notices as $n): ?>
                <div class="bg-white border border-slate-200 rounded-2xl p-4 shadow-sm flex justify-between items-start gap-3">
                    <div class="min-w-0">
                        <div class="flex items-center gap-2 mb-1">
                            <span class="px-2 py-0.5 rounded-full text-[9px] font-black uppercase bg-indigo-50 text-indigo-700"><?php echo htmlspecialchars($n['category']); ?></span>
                            <?php if ($n['urgent']): ?><span class="px-2 py-0.5 rounded-full text-[9px] font-black uppercase bg-red-100 text-red-700">Urgent</span><?php endif; ?>
                            <span class="text-[10px] font-mono text-slate-400"><?php echo htmlspecialchars($n['ref_no']); ?></span>
                        </div>
                        <h3 class="text-xs font-black text-slate-900"><?php echo htmlspecialchars($n['title']); ?></h3>
                        <p class="text-[11px] text-slate-500 mt-1 line-clamp-2"><?php echo htmlspecialchars($n['description']); ?></p>
                        <p class="text-[10px] text-slate-400 mt-1"><?php echo htmlspecialchars($n['date']); ?></p>
                    </div>
                    <form method="POST" action="notices.php" onsubmit="return confirm('Delete this notice?')">
                        <?php echo csrf_field(); ?>
                        <input type="hidden" name="action" value="delete_notice">
                        <input type="hidden" name="id" value="<?php echo $n['id']; ?>">
                        <button type="submit" class="w-8 h-8 rounded-lg bg-red-50 text-red-600 hover:bg-red-100 flex items-center justify-center"><i class="fas fa-trash text-xs"></i></button>
                    </form>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>
<?php require_once __DIR__ . '/common/bottom.php'; ?>
