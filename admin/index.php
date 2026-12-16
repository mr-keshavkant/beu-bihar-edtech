<?php
// /admin/index.php
require_once __DIR__ . '/common/header.php';

$seed_msg = '';
$seed_err = '';

// 1-Click Sample BEU Demo Data Seeder
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'seed_demo') {
    if (!verify_csrf()) {
        $seed_err = 'Security token expired.';
    } else {
        try {
            require_once __DIR__ . '/../common/beu_data.php';
            $db->beginTransaction();
            $stats = seed_beu_full_ecosystem($db);
            $db->commit();
            $seed_msg = ($stats['courses'] > 0 || $stats['organizers'] > 0)
                ? "Seeded {$stats['courses']} BEU courses & {$stats['organizers']} branch/semester PYQ organizers!"
                : "All BEU courses and PYQ organizers are already populated.";
        } catch (Exception $e) {
            if ($db->inTransaction()) $db->rollBack();
            error_log('Seed error: ' . $e->getMessage());
            $seed_err = 'Failed to seed BEU data.';
        }
    }
}

try {
    $total_users = (int)$db->query("SELECT COUNT(*) FROM users")->fetchColumn();
    $total_revenue = (float)($db->query("SELECT SUM(amount) FROM orders WHERE status = 'success'")->fetchColumn() ?: 0);
    $total_courses = (int)$db->query("SELECT COUNT(*) FROM courses WHERE title NOT LIKE '%Study Hub & PYQ Pack%'")->fetchColumn();
    $total_orders = (int)$db->query("SELECT COUNT(*) FROM orders WHERE status = 'success'")->fetchColumn();
    $pending_orders = (int)$db->query("SELECT COUNT(*) FROM orders WHERE status = 'pending'")->fetchColumn();
    $library_total = (int)$db->query("SELECT COUNT(*) FROM organizers_db")->fetchColumn();
    $online_users = 0; $pending_chat_mod = 0;
    try {
        $cutoff = time() - 150;
        $online_users = (int)$db->query("SELECT COUNT(*) FROM users WHERE last_seen_at >= $cutoff")->fetchColumn();
        $pending_chat_mod = (int)$db->query("SELECT COUNT(*) FROM users WHERE avatar_file_id > 0 AND avatar_status = 'pending'")->fetchColumn()
            + (int)$db->query("SELECT COUNT(*) FROM chat_groups WHERE status = 'pending'")->fetchColumn()
            + (int)$db->query("SELECT COUNT(*) FROM chat_messages WHERE moderation_status = 'flagged'")->fetchColumn();
    } catch (Exception $e) {}
} catch (Exception $e) {
    $total_users = $total_courses = $total_orders = $pending_orders = $library_total = $online_users = $pending_chat_mod = 0;
    $total_revenue = 0;
}
?>

<div id="admin_dashboard" class="max-w-6xl mx-auto p-4 md:p-6 space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h1 class="text-lg font-black uppercase tracking-wider text-slate-900">BEU Admin Control Center</h1>
            <p class="text-xs text-slate-500">Full control over courses, library scrapers, chat approvals, students &amp; payments</p>
        </div>

        <div class="flex flex-wrap gap-2">
            <a href="auto_import.php" class="px-4 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white rounded-xl text-xs font-black uppercase tracking-wider shadow-sm transition inline-flex items-center">
                <i class="fas fa-robot mr-1.5"></i> 3-Mode Scraper
            </a>
            <a href="chat_control.php" class="px-4 py-2.5 bg-violet-600 hover:bg-violet-700 text-white rounded-xl text-xs font-black uppercase tracking-wider shadow-sm transition inline-flex items-center">
                <i class="fas fa-user-shield mr-1.5"></i> Chat Controls
            </a>
            <a href="auto_import.php?download=json_backup" class="px-4 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl text-xs font-black uppercase tracking-wider shadow-sm transition inline-flex items-center">
                <i class="fas fa-download mr-1.5"></i> Backup JSON
            </a>
        </div>
    </div>

    <?php if ($seed_msg): ?>
        <div class="p-3.5 bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-bold rounded-xl">
            <i class="fas fa-check-circle mr-1"></i> <?php echo htmlspecialchars($seed_msg); ?>
        </div>
    <?php endif; ?>
    <?php if ($seed_err): ?>
        <div class="p-3.5 bg-red-50 border border-red-200 text-red-700 text-xs font-bold rounded-xl">
            <i class="fas fa-exclamation-triangle mr-1"></i> <?php echo htmlspecialchars($seed_err); ?>
        </div>
    <?php endif; ?>

    <?php if ($pending_orders > 0): ?>
        <a href="orders.php" class="block p-4 bg-amber-50 border border-amber-200 rounded-2xl flex items-center justify-between hover:bg-amber-100/60 transition">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-amber-500 text-white flex items-center justify-center"><i class="fas fa-clock"></i></div>
                <div>
                    <p class="text-xs font-black text-amber-900 uppercase"><?php echo $pending_orders; ?> Pending Payment / UPI Approval(s)</p>
                    <p class="text-[11px] text-amber-800">Click to verify UTR and unlock student courses.</p>
                </div>
            </div>
            <i class="fas fa-arrow-right text-amber-700"></i>
        </a>
    <?php endif; ?>

    <?php if ($pending_chat_mod > 0): ?>
        <a href="chat_control.php" class="block p-4 bg-violet-50 border border-violet-200 rounded-2xl flex items-center justify-between hover:bg-violet-100/60 transition">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-violet-600 text-white flex items-center justify-center"><i class="fas fa-user-shield"></i></div>
                <div>
                    <p class="text-xs font-black text-violet-900 uppercase"><?php echo $pending_chat_mod; ?> Pending Chat Photo / Group / Report Item(s)</p>
                    <p class="text-[11px] text-violet-800">Click to review &amp; approve inside Chat Moderation Studio.</p>
                </div>
            </div>
            <i class="fas fa-arrow-right text-violet-700"></i>
        </a>
    <?php endif; ?>

    <!-- Stats Grid -->
    <div class="grid grid-cols-2 md:grid-cols-5 gap-3">
        <div class="bg-white border border-slate-200 rounded-2xl p-4 shadow-sm">
            <div class="flex justify-between items-center text-slate-400 mb-2">
                <span class="text-[10px] font-black uppercase tracking-widest">Revenue</span>
                <i class="fas fa-indian-rupee-sign text-emerald-600"></i>
            </div>
            <span class="text-xl font-black text-slate-900">₹<?php echo number_format($total_revenue); ?></span>
        </div>

        <a href="users.php" class="bg-white border border-slate-200 rounded-2xl p-4 shadow-sm hover:border-indigo-300 transition">
            <div class="flex justify-between items-center text-slate-400 mb-2">
                <span class="text-[10px] font-black uppercase tracking-widest">Students</span>
                <i class="fas fa-users text-indigo-600"></i>
            </div>
            <span class="text-xl font-black text-slate-900"><?php echo number_format($total_users); ?></span>
        </a>

        <a href="chat_control.php" class="bg-white border border-slate-200 rounded-2xl p-4 shadow-sm hover:border-emerald-300 transition">
            <div class="flex justify-between items-center text-slate-400 mb-2">
                <span class="text-[10px] font-black uppercase tracking-widest">Online Now</span>
                <i class="fas fa-circle text-emerald-500 text-[10px]"></i>
            </div>
            <span class="text-xl font-black text-emerald-700"><?php echo number_format($online_users); ?></span>
        </a>

        <a href="organizers.php" class="bg-white border border-slate-200 rounded-2xl p-4 shadow-sm hover:border-amber-300 transition">
            <div class="flex justify-between items-center text-slate-400 mb-2">
                <span class="text-[10px] font-black uppercase tracking-widest">Library PDFs</span>
                <i class="fas fa-file-pdf text-amber-600"></i>
            </div>
            <span class="text-xl font-black text-slate-900"><?php echo number_format($library_total); ?></span>
        </a>

        <a href="course.php" class="bg-white border border-slate-200 rounded-2xl p-4 shadow-sm hover:border-sky-300 transition">
            <div class="flex justify-between items-center text-slate-400 mb-2">
                <span class="text-[10px] font-black uppercase tracking-widest">Video Courses</span>
                <i class="fas fa-graduation-cap text-sky-600"></i>
            </div>
            <span class="text-xl font-black text-slate-900"><?php echo number_format($total_courses); ?></span>
        </a>
    </div>

    <!-- Quick Action Tiles -->
    <div class="grid grid-cols-2 md:grid-cols-4 gap-3">
        <a href="course.php#add_course_anchor" class="bg-indigo-600 text-white p-4 rounded-2xl shadow-sm hover:bg-indigo-700 transition flex flex-col justify-between h-24">
            <i class="fas fa-plus-circle text-lg"></i>
            <span class="text-xs font-black uppercase tracking-wider">Add / Edit Courses</span>
        </a>
        <a href="notes.php" class="bg-slate-900 text-white p-4 rounded-2xl shadow-sm hover:bg-slate-800 transition flex flex-col justify-between h-24">
            <i class="fas fa-file-pdf text-lg text-rose-400"></i>
            <span class="text-xs font-black uppercase tracking-wider">Bulk Upload PDFs</span>
        </a>
        <a href="quiz.php" class="bg-slate-900 text-white p-4 rounded-2xl shadow-sm hover:bg-slate-800 transition flex flex-col justify-between h-24">
            <i class="fas fa-question-circle text-lg text-sky-400"></i>
            <span class="text-xs font-black uppercase tracking-wider">Bulk Import Quizzes</span>
        </a>
        <a href="notices.php" class="bg-slate-900 text-white p-4 rounded-2xl shadow-sm hover:bg-slate-800 transition flex flex-col justify-between h-24">
            <i class="fas fa-bullhorn text-lg text-amber-400"></i>
            <span class="text-xs font-black uppercase tracking-wider">Publish Notices</span>
        </a>
    </div>

    <!-- Management Directory -->
    <div class="bg-white border border-slate-200 rounded-2xl p-5 shadow-sm">
        <h3 class="text-[10px] font-black uppercase tracking-widest text-slate-400 mb-3">All Studio Tools</h3>
        <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-2.5 text-xs">
            <a href="users.php" class="flex justify-between items-center p-3 rounded-xl bg-slate-50 hover:bg-slate-100 font-bold text-slate-700">
                <span><i class="fas fa-user-plus mr-2 text-indigo-600"></i> Users & Manual Enroll</span>
                <i class="fas fa-chevron-right text-slate-400 text-[10px]"></i>
            </a>
            <a href="orders.php" class="flex justify-between items-center p-3 rounded-xl bg-slate-50 hover:bg-slate-100 font-bold text-slate-700">
                <span><i class="fas fa-check-double mr-2 text-emerald-600"></i> Approve Orders / UPI</span>
                <i class="fas fa-chevron-right text-slate-400 text-[10px]"></i>
            </a>
            <a href="payments.php" class="flex justify-between items-center p-3 rounded-xl bg-slate-50 hover:bg-slate-100 font-bold text-slate-700">
                <span><i class="fas fa-credit-card mr-2 text-sky-600"></i> Payment Ledger</span>
                <i class="fas fa-chevron-right text-slate-400 text-[10px]"></i>
            </a>
            <a href="notices.php" class="flex justify-between items-center p-3 rounded-xl bg-slate-50 hover:bg-slate-100 font-bold text-slate-700">
                <span><i class="fas fa-bullhorn mr-2 text-amber-600"></i> Manage BEU Notices</span>
                <i class="fas fa-chevron-right text-slate-400 text-[10px]"></i>
            </a>
            <a href="organizers.php" class="flex justify-between items-center p-3 rounded-xl bg-slate-50 hover:bg-slate-100 font-bold text-slate-700">
                <span><i class="fas fa-file-invoice mr-2 text-indigo-600"></i> Manage PYQ Organizers</span>
                <i class="fas fa-chevron-right text-slate-400 text-[10px]"></i>
            </a>
            <a href="auto_import.php" class="flex justify-between items-center p-3 rounded-xl bg-indigo-50 hover:bg-indigo-100 font-bold text-indigo-700">
                <span><i class="fas fa-robot mr-2 text-indigo-600"></i> Auto-Scraper &amp; Bulk Drive</span>
                <i class="fas fa-chevron-right text-indigo-400 text-[10px]"></i>
            </a>
            <a href="broadcast.php" class="flex justify-between items-center p-3 rounded-xl bg-sky-50 hover:bg-sky-100 font-bold text-sky-700">
                <span><i class="fab fa-telegram mr-2 text-sky-600"></i> Telegram &amp; WhatsApp Bot</span>
                <i class="fas fa-chevron-right text-sky-400 text-[10px]"></i>
            </a>
            <a href="chat_control.php" class="flex justify-between items-center p-3 rounded-xl bg-violet-50 hover:bg-violet-100 font-bold text-violet-700">
                <span><i class="fas fa-user-shield mr-2 text-violet-600"></i> Chat &amp; Moderation</span>
                <i class="fas fa-chevron-right text-violet-400 text-[10px]"></i>
            </a>
            <a href="settings.php" class="flex justify-between items-center p-3 rounded-xl bg-slate-50 hover:bg-slate-100 font-bold text-slate-700">
                <span><i class="fas fa-cog mr-2 text-slate-600"></i> Payment, Branding & Password</span>
                <i class="fas fa-chevron-right text-slate-400 text-[10px]"></i>
            </a>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/common/bottom.php'; ?>
