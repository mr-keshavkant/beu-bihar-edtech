<?php
// /admin/index.php — Full-Power BEU Admin Command Center
require_once __DIR__ . '/common/header.php';

$seed_msg = '';
$seed_err = '';

// Handle 1-Click Command Actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $act = $_POST['action'] ?? '';
    if (!verify_csrf()) {
        $seed_err = 'Security token expired. Please refresh and try again.';
    } else {
        try {
            if ($act === 'seed_demo') {
                require_once __DIR__ . '/../common/beu_data.php';
                $db->beginTransaction();
                $stats = seed_beu_full_ecosystem($db);
                $db->commit();
                $seed_msg = ($stats['courses'] > 0 || $stats['organizers'] > 0)
                    ? "Populated {$stats['courses']} BEU courses & {$stats['organizers']} branch/semester PYQ library items!"
                    : "All default BEU courses and PYQ organizers are already populated.";
            } elseif ($act === 'sync_live_beu') {
                require_once __DIR__ . '/../common/beu_scraper.php';
                $bundle = fetch_beu_live_bundle($db, true);
                $n_cnt = count($bundle['notices'] ?? []);
                $r_cnt = count($bundle['results'] ?? []);
                $seed_msg = "Synced live BEU Patna feed: {$n_cnt} notice(s) & {$r_cnt} result link(s) refreshed.";
            } elseif ($act === 'reclassify_library') {
                require_once __DIR__ . '/../common/beu_crawler.php';
                $db->beginTransaction();
                $rc = reclassify_existing_library_items($db, true);
                $db->commit();
                $seed_msg = "Re-classified {$rc['reclassified_organizers']} library records & cleaned {$rc['duplicates_removed']} duplicate/non-BEU rows.";
            } elseif ($act === 'toggle_paid_mode') {
                $new_val = intval($_POST['val'] ?? 1) ? 1 : 0;
                $sid = (int)$db->query("SELECT MIN(id) FROM settings")->fetchColumn();
                if ($sid > 0) {
                    $db->prepare("UPDATE settings SET hide_paid_courses = ? WHERE id = ?")->execute([$new_val, $sid]);
                }
                $settings = get_settings($db, true);
                $seed_msg = $new_val
                    ? 'Play Store Safe Mode enabled (paid courses & checkout hidden from public).'
                    : 'Live Storefront enabled (paid courses & checkout visible to students).';
            } elseif ($act === 'toggle_maintenance') {
                $new_val = intval($_POST['val'] ?? 0) ? 1 : 0;
                $sid = (int)$db->query("SELECT MIN(id) FROM settings")->fetchColumn();
                if ($sid > 0) {
                    $db->prepare("UPDATE settings SET maintenance_mode = ? WHERE id = ?")->execute([$new_val, $sid]);
                }
                $settings = get_settings($db, true);
                $seed_msg = $new_val ? 'Maintenance Mode turned ON.' : 'Maintenance Mode turned OFF (App Live).';
            }
        } catch (Exception $e) {
            if ($db->inTransaction()) $db->rollBack();
            error_log('Dashboard action error: ' . $e->getMessage());
            $seed_err = 'Action failed: ' . $e->getMessage();
        }
    }
}

$paid_hidden = !isset($settings['hide_paid_courses']) || intval($settings['hide_paid_courses']) === 1;
$maint_mode = intval($settings['maintenance_mode'] ?? 0) === 1;
$google_ready = !empty(trim((string)($settings['google_client_id'] ?? '')));
$otp_mode = !empty(trim((string)($settings['brevo_api_key'] ?? '')))
    ? 'Brevo HTTPS'
    : (!empty(trim((string)($settings['smtp_user'] ?? ''))) ? 'Gmail SMTP' : 'Demo Fallback');

// Core Analytics & Library Coverage
$total_users = $total_courses = $total_orders = $pending_orders = $library_total = $online_users = $pending_chat_mod = $notices_total = 0;
$total_revenue = 0.0;
$cat_counts = ['syllabus' => 0, 'pyq' => 0, 'organizer' => 0, 'notes' => 0, 'book' => 0];
$branch_matrix = [];
$recent_orders = [];
$recent_users = [];

try {
    $total_users = (int)$db->query("SELECT COUNT(*) FROM users")->fetchColumn();
    $total_revenue = (float)($db->query("SELECT SUM(amount) FROM orders WHERE status = 'success'")->fetchColumn() ?: 0);
    $total_courses = (int)$db->query("SELECT COUNT(*) FROM courses WHERE title NOT LIKE '%Study Hub & PYQ Pack%'")->fetchColumn();
    $total_orders = (int)$db->query("SELECT COUNT(*) FROM orders WHERE status = 'success'")->fetchColumn();
    $pending_orders = (int)$db->query("SELECT COUNT(*) FROM orders WHERE status = 'pending'")->fetchColumn();
    $library_total = (int)$db->query("SELECT COUNT(*) FROM organizers_db")->fetchColumn();
    $notices_total = (int)$db->query("SELECT COUNT(*) FROM notices_db")->fetchColumn();

    try {
        $cutoff = time() - 150;
        $online_users = (int)$db->query("SELECT COUNT(*) FROM users WHERE last_seen_at >= $cutoff")->fetchColumn();
        $pending_chat_mod = (int)$db->query("SELECT COUNT(*) FROM users WHERE avatar_file_id > 0 AND avatar_status = 'pending'")->fetchColumn()
            + (int)$db->query("SELECT COUNT(*) FROM chat_groups WHERE status = 'pending'")->fetchColumn()
            + (int)$db->query("SELECT COUNT(*) FROM chat_messages WHERE moderation_status = 'flagged'")->fetchColumn();
    } catch (Exception $e) {}

    foreach ($db->query("SELECT LOWER(COALESCE(doc_category, 'pyq')) AS cat, COUNT(*) AS cnt FROM organizers_db GROUP BY LOWER(COALESCE(doc_category, 'pyq'))")->fetchAll() as $cr) {
        $ck = $cr['cat'];
        if (isset($cat_counts[$ck])) $cat_counts[$ck] = (int)$cr['cnt'];
    }

    foreach ($db->query("SELECT UPPER(COALESCE(branch, 'CSE')) AS br, LOWER(COALESCE(doc_category, 'pyq')) AS cat, COUNT(*) AS cnt FROM organizers_db GROUP BY UPPER(COALESCE(branch, 'CSE')), LOWER(COALESCE(doc_category, 'pyq'))")->fetchAll() as $bm) {
        $br = $bm['br'] ?: 'OTHER';
        if (!isset($branch_matrix[$br])) $branch_matrix[$br] = ['syllabus' => 0, 'pyq' => 0, 'organizer' => 0, 'notes' => 0, 'book' => 0, 'total' => 0];
        if (isset($branch_matrix[$br][$bm['cat']])) $branch_matrix[$br][$bm['cat']] = (int)$bm['cnt'];
        $branch_matrix[$br]['total'] += (int)$bm['cnt'];
    }
    ksort($branch_matrix);

    $recent_orders = $db->query("SELECT o.id, o.amount, o.status, o.payment_method, o.created_at, u.name AS user_name, c.title AS course_title FROM orders o LEFT JOIN users u ON o.user_id = u.id LEFT JOIN courses c ON o.course_id = c.id ORDER BY o.id DESC LIMIT 5")->fetchAll();
    $recent_users = $db->query("SELECT id, name, email, branch, semester, created_at FROM users ORDER BY id DESC LIMIT 5")->fetchAll();
} catch (Exception $e) {}
?>

<div id="admin_dashboard" class="max-w-7xl mx-auto p-4 md:p-6 space-y-6 pb-20">
    <!-- Top Hero Bar -->
    <div class="bg-gradient-to-r from-slate-900 via-indigo-950 to-slate-900 text-white rounded-3xl p-5 md:p-6 shadow-lg flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
        <div>
            <div class="flex flex-wrap items-center gap-2 mb-1.5">
                <span class="px-2.5 py-0.5 rounded-full bg-cyan-500/20 text-cyan-300 border border-cyan-400/30 text-[10px] font-black uppercase tracking-widest">
                    <i class="fas fa-bolt mr-1"></i> Full-Power Control Center
                </span>
                <span class="px-2.5 py-0.5 rounded-full bg-white/10 text-slate-200 text-[10px] font-bold">
                    DB: <?php echo strtoupper(DB_TYPE); ?>
                </span>
                <span class="px-2.5 py-0.5 rounded-full <?php echo $google_ready ? 'bg-emerald-500/20 text-emerald-300' : 'bg-amber-500/20 text-amber-300'; ?> text-[10px] font-bold">
                    Google Auth: <?php echo $google_ready ? 'Ready' : 'Pending'; ?>
                </span>
                <span class="px-2.5 py-0.5 rounded-full bg-indigo-500/20 text-indigo-200 text-[10px] font-bold">
                    OTP: <?php echo htmlspecialchars($otp_mode); ?>
                </span>
            </div>
            <h1 class="text-xl md:text-2xl font-black tracking-tight">BEU Bihar Master Backend Studio</h1>
            <p class="text-xs text-slate-300 mt-0.5">Manage courses, 34-branch PDFs, auto-scrapers, student accounts, chat safety &amp; Blogger live sync from one place.</p>
        </div>

        <div class="flex flex-wrap gap-2 shrink-0">
            <form method="POST" class="inline">
                <?php echo csrf_field(); ?>
                <input type="hidden" name="action" value="toggle_paid_mode">
                <input type="hidden" name="val" value="<?php echo $paid_hidden ? 0 : 1; ?>">
                <button type="submit" class="px-3.5 py-2.5 rounded-xl text-xs font-black uppercase tracking-wider shadow-sm transition <?php echo $paid_hidden ? 'bg-amber-500 hover:bg-amber-400 text-slate-950' : 'bg-emerald-500 hover:bg-emerald-400 text-slate-950'; ?>">
                    <i class="fab fa-google-play mr-1"></i> <?php echo $paid_hidden ? 'Play Safe: ON' : 'Live Paid: ON'; ?>
                </button>
            </form>
            <form method="POST" class="inline">
                <?php echo csrf_field(); ?>
                <input type="hidden" name="action" value="toggle_maintenance">
                <input type="hidden" name="val" value="<?php echo $maint_mode ? 0 : 1; ?>">
                <button type="submit" class="px-3.5 py-2.5 rounded-xl text-xs font-black uppercase tracking-wider shadow-sm transition <?php echo $maint_mode ? 'bg-rose-500 text-white' : 'bg-white/10 hover:bg-white/20 text-white'; ?>">
                    <i class="fas fa-tools mr-1"></i> <?php echo $maint_mode ? 'Maint: ON' : 'Maint: OFF'; ?>
                </button>
            </form>
            <a href="app_layout.php" class="px-3.5 py-2.5 bg-cyan-500 hover:bg-cyan-400 text-slate-950 rounded-xl text-xs font-black uppercase tracking-wider transition inline-flex items-center">
                <i class="fas fa-toggle-on mr-1.5"></i> App Visibility
            </a>
            <a href="auto_import.php" class="px-3.5 py-2.5 bg-indigo-500 hover:bg-indigo-400 text-white rounded-xl text-xs font-black uppercase tracking-wider transition inline-flex items-center">
                <i class="fas fa-robot mr-1.5"></i> Scraper
            </a>
            <a href="auto_import.php?download=json_backup" class="px-3.5 py-2.5 bg-white/10 hover:bg-white/20 text-white rounded-xl text-xs font-black uppercase tracking-wider transition inline-flex items-center">
                <i class="fas fa-download mr-1.5"></i> Backup JSON
            </a>
        </div>
    </div>

    <?php if ($seed_msg): ?>
        <div class="p-3.5 bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-bold rounded-2xl flex items-center gap-2">
            <i class="fas fa-check-circle text-emerald-600"></i> <span><?php echo htmlspecialchars($seed_msg); ?></span>
        </div>
    <?php endif; ?>
    <?php if ($seed_err): ?>
        <div class="p-3.5 bg-red-50 border border-red-200 text-red-700 text-xs font-bold rounded-2xl flex items-center gap-2">
            <i class="fas fa-exclamation-triangle"></i> <span><?php echo htmlspecialchars($seed_err); ?></span>
        </div>
    <?php endif; ?>

    <!-- Priority Alerts -->
    <?php if ($pending_orders > 0 || $pending_chat_mod > 0): ?>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
            <?php if ($pending_orders > 0): ?>
                <a href="orders.php?status=pending" class="p-4 bg-amber-50 border border-amber-200 rounded-2xl flex items-center justify-between hover:bg-amber-100/60 transition">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-xl bg-amber-500 text-white flex items-center justify-center"><i class="fas fa-clock"></i></div>
                        <div>
                            <p class="text-xs font-black text-amber-900 uppercase"><?php echo $pending_orders; ?> Pending Payment / UPI Approval(s)</p>
                            <p class="text-[11px] text-amber-800">Verify UTR &amp; unlock student course access.</p>
                        </div>
                    </div>
                    <i class="fas fa-arrow-right text-amber-700"></i>
                </a>
            <?php endif; ?>
            <?php if ($pending_chat_mod > 0): ?>
                <a href="chat_control.php?tab=safety" class="p-4 bg-violet-50 border border-violet-200 rounded-2xl flex items-center justify-between hover:bg-violet-100/60 transition">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-xl bg-violet-600 text-white flex items-center justify-center"><i class="fas fa-user-shield"></i></div>
                        <div>
                            <p class="text-xs font-black text-violet-900 uppercase"><?php echo $pending_chat_mod; ?> Pending Chat / Group / Photo Item(s)</p>
                            <p class="text-[11px] text-violet-800">Review inside Chat &amp; Moderation Studio.</p>
                        </div>
                    </div>
                    <i class="fas fa-arrow-right text-violet-700"></i>
                </a>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <!-- 6 KPI Cards -->
    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3">
        <a href="payments.php" class="bg-white border border-slate-200 rounded-2xl p-4 shadow-sm hover:border-emerald-300 transition">
            <div class="flex justify-between items-center text-slate-400 mb-1.5">
                <span class="text-[10px] font-black uppercase tracking-widest">Revenue</span>
                <i class="fas fa-indian-rupee-sign text-emerald-600"></i>
            </div>
            <span class="text-xl font-black text-slate-900">₹<?php echo number_format($total_revenue); ?></span>
        </a>
        <a href="users.php" class="bg-white border border-slate-200 rounded-2xl p-4 shadow-sm hover:border-indigo-300 transition">
            <div class="flex justify-between items-center text-slate-400 mb-1.5">
                <span class="text-[10px] font-black uppercase tracking-widest">Students</span>
                <i class="fas fa-users text-indigo-600"></i>
            </div>
            <span class="text-xl font-black text-slate-900"><?php echo number_format($total_users); ?></span>
        </a>
        <a href="chat_control.php?tab=users" class="bg-white border border-slate-200 rounded-2xl p-4 shadow-sm hover:border-emerald-300 transition">
            <div class="flex justify-between items-center text-slate-400 mb-1.5">
                <span class="text-[10px] font-black uppercase tracking-widest">Online Now</span>
                <i class="fas fa-circle text-emerald-500 text-[10px]"></i>
            </div>
            <span class="text-xl font-black text-emerald-700"><?php echo number_format($online_users); ?></span>
        </a>
        <a href="organizers.php" class="bg-white border border-slate-200 rounded-2xl p-4 shadow-sm hover:border-amber-300 transition">
            <div class="flex justify-between items-center text-slate-400 mb-1.5">
                <span class="text-[10px] font-black uppercase tracking-widest">Library PDFs</span>
                <i class="fas fa-file-pdf text-amber-600"></i>
            </div>
            <span class="text-xl font-black text-slate-900"><?php echo number_format($library_total); ?></span>
        </a>
        <a href="course.php" class="bg-white border border-slate-200 rounded-2xl p-4 shadow-sm hover:border-sky-300 transition">
            <div class="flex justify-between items-center text-slate-400 mb-1.5">
                <span class="text-[10px] font-black uppercase tracking-widest">Courses</span>
                <i class="fas fa-graduation-cap text-sky-600"></i>
            </div>
            <span class="text-xl font-black text-slate-900"><?php echo number_format($total_courses); ?></span>
        </a>
        <a href="notices.php" class="bg-white border border-slate-200 rounded-2xl p-4 shadow-sm hover:border-rose-300 transition">
            <div class="flex justify-between items-center text-slate-400 mb-1.5">
                <span class="text-[10px] font-black uppercase tracking-widest">BEU Notices</span>
                <i class="fas fa-bullhorn text-rose-600"></i>
            </div>
            <span class="text-xl font-black text-slate-900"><?php echo number_format($notices_total); ?></span>
        </a>
    </div>

    <!-- 1-Click Automation & Missing-Data Repair Console -->
    <div class="bg-white border border-slate-200 rounded-3xl p-5 shadow-sm space-y-4">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h2 class="text-xs font-black uppercase tracking-widest text-indigo-600"><i class="fas fa-database mr-1.5"></i> BEU Library Coverage &amp; Missing Data Control</h2>
                <p class="text-[11px] text-slate-500 mt-0.5">
                    Syllabus: <strong><?php echo $cat_counts['syllabus']; ?></strong> &bull;
                    PYQs: <strong><?php echo $cat_counts['pyq']; ?></strong> &bull;
                    Organizers: <strong><?php echo $cat_counts['organizer']; ?></strong> &bull;
                    Notes: <strong><?php echo $cat_counts['notes']; ?></strong> &bull;
                    Books: <strong><?php echo $cat_counts['book']; ?></strong>
                </p>
            </div>
            <div class="flex flex-wrap gap-2">
                <form method="POST" class="inline">
                    <?php echo csrf_field(); ?>
                    <input type="hidden" name="action" value="seed_demo">
                    <button type="submit" class="px-3.5 py-2 bg-indigo-600 hover:bg-indigo-700 text-white rounded-xl text-[11px] font-black uppercase tracking-wider transition">
                        <i class="fas fa-magic mr-1"></i> Fill Missing BEU Data
                    </button>
                </form>
                <form method="POST" class="inline">
                    <?php echo csrf_field(); ?>
                    <input type="hidden" name="action" value="sync_live_beu">
                    <button type="submit" class="px-3.5 py-2 bg-rose-600 hover:bg-rose-700 text-white rounded-xl text-[11px] font-black uppercase tracking-wider transition">
                        <i class="fas fa-sync-alt mr-1"></i> Sync BEU Notices/Results
                    </button>
                </form>
                <form method="POST" class="inline">
                    <?php echo csrf_field(); ?>
                    <input type="hidden" name="action" value="reclassify_library">
                    <button type="submit" class="px-3.5 py-2 bg-slate-900 hover:bg-slate-800 text-white rounded-xl text-[11px] font-black uppercase tracking-wider transition">
                        <i class="fas fa-broom mr-1"></i> Re-Classify &amp; Clean
                    </button>
                </form>
            </div>
        </div>

        <?php if (!empty($branch_matrix)): ?>
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-xs">
                    <thead>
                        <tr class="border-b border-slate-200 text-[10px] font-black uppercase tracking-wider text-slate-400">
                            <th class="py-2 pr-3">Branch</th>
                            <th class="py-2 px-3">Syllabus</th>
                            <th class="py-2 px-3">PYQs</th>
                            <th class="py-2 px-3">Organizers</th>
                            <th class="py-2 px-3">Notes</th>
                            <th class="py-2 px-3">Books</th>
                            <th class="py-2 pl-3 text-right">Total</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <?php foreach ($branch_matrix as $br => $row): ?>
                            <tr class="hover:bg-slate-50">
                                <td class="py-2 pr-3 font-black text-slate-800"><?php echo htmlspecialchars($br); ?></td>
                                <td class="py-2 px-3 font-bold <?php echo $row['syllabus'] ? 'text-violet-700' : 'text-slate-300'; ?>"><?php echo $row['syllabus']; ?></td>
                                <td class="py-2 px-3 font-bold <?php echo $row['pyq'] ? 'text-indigo-700' : 'text-slate-300'; ?>"><?php echo $row['pyq']; ?></td>
                                <td class="py-2 px-3 font-bold <?php echo $row['organizer'] ? 'text-amber-700' : 'text-slate-300'; ?>"><?php echo $row['organizer']; ?></td>
                                <td class="py-2 px-3 font-bold <?php echo $row['notes'] ? 'text-emerald-700' : 'text-slate-300'; ?>"><?php echo $row['notes']; ?></td>
                                <td class="py-2 px-3 font-bold <?php echo $row['book'] ? 'text-rose-700' : 'text-slate-300'; ?>"><?php echo $row['book']; ?></td>
                                <td class="py-2 pl-3 text-right font-black text-slate-900"><?php echo $row['total']; ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <p class="text-xs text-slate-500">No library records yet — click <strong>Fill Missing BEU Data</strong> or open <strong>3-Mode Auto Scraper</strong>.</p>
        <?php endif; ?>
    </div>

    <!-- Recent Orders & Recent Students -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
        <div class="bg-white border border-slate-200 rounded-3xl p-5 shadow-sm">
            <div class="flex items-center justify-between mb-3">
                <h3 class="text-xs font-black uppercase tracking-widest text-slate-500">Recent Enrollments / Orders</h3>
                <a href="orders.php" class="text-[11px] font-black text-indigo-600 hover:underline">Manage All &rarr;</a>
            </div>
            <?php if (empty($recent_orders)): ?>
                <p class="text-xs text-slate-400 py-4 text-center">No orders recorded yet.</p>
            <?php else: ?>
                <div class="space-y-2 text-xs">
                    <?php foreach ($recent_orders as $ro): ?>
                        <div class="p-3 rounded-xl bg-slate-50 flex items-center justify-between gap-2">
                            <div class="min-w-0">
                                <p class="font-bold text-slate-900 truncate"><?php echo htmlspecialchars($ro['user_name'] ?? 'Student'); ?> &bull; <?php echo htmlspecialchars($ro['course_title'] ?? 'Course'); ?></p>
                                <p class="text-[10px] text-slate-400 font-semibold"><?php echo htmlspecialchars(strtoupper($ro['payment_method'] ?? 'free')); ?> &bull; <?php echo htmlspecialchars($ro['created_at'] ?? ''); ?></p>
                            </div>
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-black uppercase shrink-0 <?php echo $ro['status'] === 'success' ? 'bg-emerald-100 text-emerald-700' : ($ro['status'] === 'pending' ? 'bg-amber-100 text-amber-800' : 'bg-rose-100 text-rose-700'); ?>">
                                ₹<?php echo number_format((float)$ro['amount']); ?> <?php echo htmlspecialchars($ro['status']); ?>
                            </span>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <div class="bg-white border border-slate-200 rounded-3xl p-5 shadow-sm">
            <div class="flex items-center justify-between mb-3">
                <h3 class="text-xs font-black uppercase tracking-widest text-slate-500">Latest Registered Students</h3>
                <a href="users.php" class="text-[11px] font-black text-indigo-600 hover:underline">Students Registry &rarr;</a>
            </div>
            <?php if (empty($recent_users)): ?>
                <p class="text-xs text-slate-400 py-4 text-center">No students registered yet.</p>
            <?php else: ?>
                <div class="space-y-2 text-xs">
                    <?php foreach ($recent_users as $ru): ?>
                        <a href="progress.php?user_id=<?php echo (int)$ru['id']; ?>" class="p-3 rounded-xl bg-slate-50 hover:bg-slate-100 flex items-center justify-between gap-2 transition">
                            <div class="min-w-0">
                                <p class="font-bold text-slate-900 truncate"><?php echo htmlspecialchars($ru['name']); ?></p>
                                <p class="text-[10px] text-slate-500 truncate"><?php echo htmlspecialchars($ru['email']); ?></p>
                            </div>
                            <span class="px-2 py-0.5 rounded-full bg-indigo-50 text-indigo-700 text-[10px] font-black shrink-0">
                                <?php echo htmlspecialchars($ru['branch'] ?: 'CSE'); ?> • Sem <?php echo (int)($ru['semester'] ?: 1); ?>
                            </span>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Complete 19-Module Directory -->
    <div class="bg-white border border-slate-200 rounded-3xl p-5 shadow-sm">
        <h3 class="text-[10px] font-black uppercase tracking-widest text-slate-400 mb-3">Complete Admin Modules Directory (All 19 Tools)</h3>
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-2.5 text-xs">
            <a href="course.php" class="flex justify-between items-center p-3 rounded-xl bg-slate-50 hover:bg-slate-100 font-bold text-slate-700"><span><i class="fas fa-graduation-cap mr-2 text-sky-600"></i> Courses &amp; Categories</span><i class="fas fa-chevron-right text-slate-400 text-[10px]"></i></a>
            <a href="course_studio.php" class="flex justify-between items-center p-3 rounded-xl bg-emerald-50 hover:bg-emerald-100 font-bold text-emerald-800"><span><i class="fas fa-sliders-h mr-2 text-emerald-600"></i> Content Builder Studio</span><i class="fas fa-chevron-right text-emerald-400 text-[10px]"></i></a>
            <a href="notes.php" class="flex justify-between items-center p-3 rounded-xl bg-slate-50 hover:bg-slate-100 font-bold text-slate-700"><span><i class="fas fa-file-pdf mr-2 text-orange-600"></i> Course PDFs &amp; Notes</span><i class="fas fa-chevron-right text-slate-400 text-[10px]"></i></a>
            <a href="quiz.php" class="flex justify-between items-center p-3 rounded-xl bg-slate-50 hover:bg-slate-100 font-bold text-slate-700"><span><i class="fas fa-question-circle mr-2 text-violet-600"></i> Chapter Quizzes</span><i class="fas fa-chevron-right text-slate-400 text-[10px]"></i></a>
            <a href="assignments.php" class="flex justify-between items-center p-3 rounded-xl bg-slate-50 hover:bg-slate-100 font-bold text-slate-700"><span><i class="fas fa-tasks mr-2 text-amber-600"></i> Assignments &amp; Grade</span><i class="fas fa-chevron-right text-slate-400 text-[10px]"></i></a>
            <a href="certificates.php" class="flex justify-between items-center p-3 rounded-xl bg-slate-50 hover:bg-slate-100 font-bold text-slate-700"><span><i class="fas fa-award mr-2 text-yellow-600"></i> Certificate Templates</span><i class="fas fa-chevron-right text-slate-400 text-[10px]"></i></a>
            <a href="discussions.php" class="flex justify-between items-center p-3 rounded-xl bg-slate-50 hover:bg-slate-100 font-bold text-slate-700"><span><i class="fas fa-comment-dots mr-2 text-teal-600"></i> Q&amp;A Discussions</span><i class="fas fa-chevron-right text-slate-400 text-[10px]"></i></a>
            <a href="progress.php" class="flex justify-between items-center p-3 rounded-xl bg-slate-50 hover:bg-slate-100 font-bold text-slate-700"><span><i class="fas fa-chart-line mr-2 text-emerald-600"></i> Student Progress</span><i class="fas fa-chevron-right text-slate-400 text-[10px]"></i></a>
            <a href="auto_import.php" class="flex justify-between items-center p-3 rounded-xl bg-indigo-50 hover:bg-indigo-100 font-bold text-indigo-700"><span><i class="fas fa-robot mr-2 text-indigo-600"></i> 3-Mode Auto Scraper</span><i class="fas fa-chevron-right text-indigo-400 text-[10px]"></i></a>
            <a href="organizers.php" class="flex justify-between items-center p-3 rounded-xl bg-slate-50 hover:bg-slate-100 font-bold text-slate-700"><span><i class="fas fa-book-open mr-2 text-amber-600"></i> Library Bank (PDFs)</span><i class="fas fa-chevron-right text-slate-400 text-[10px]"></i></a>
            <a href="notices.php" class="flex justify-between items-center p-3 rounded-xl bg-slate-50 hover:bg-slate-100 font-bold text-slate-700"><span><i class="fas fa-bullhorn mr-2 text-rose-600"></i> BEU Notices &amp; Sync</span><i class="fas fa-chevron-right text-slate-400 text-[10px]"></i></a>
            <a href="chat_control.php" class="flex justify-between items-center p-3 rounded-xl bg-violet-50 hover:bg-violet-100 font-bold text-violet-700"><span><i class="fas fa-comments mr-2 text-violet-600"></i> Chat &amp; Moderation</span><i class="fas fa-chevron-right text-violet-400 text-[10px]"></i></a>
            <a href="broadcast.php" class="flex justify-between items-center p-3 rounded-xl bg-sky-50 hover:bg-sky-100 font-bold text-sky-700"><span><i class="fab fa-telegram-plane mr-2 text-sky-600"></i> Telegram &amp; WhatsApp</span><i class="fas fa-chevron-right text-sky-400 text-[10px]"></i></a>
            <a href="users.php" class="flex justify-between items-center p-3 rounded-xl bg-slate-50 hover:bg-slate-100 font-bold text-slate-700"><span><i class="fas fa-users mr-2 text-indigo-600"></i> Students &amp; Manual Enroll</span><i class="fas fa-chevron-right text-slate-400 text-[10px]"></i></a>
            <a href="orders.php" class="flex justify-between items-center p-3 rounded-xl bg-slate-50 hover:bg-slate-100 font-bold text-slate-700"><span><i class="fas fa-check-double mr-2 text-emerald-600"></i> Approve Orders / UPI</span><i class="fas fa-chevron-right text-slate-400 text-[10px]"></i></a>
            <a href="payments.php" class="flex justify-between items-center p-3 rounded-xl bg-slate-50 hover:bg-slate-100 font-bold text-slate-700"><span><i class="fas fa-credit-card mr-2 text-sky-600"></i> Payment Ledger</span><i class="fas fa-chevron-right text-slate-400 text-[10px]"></i></a>
            <a href="banner.php" class="flex justify-between items-center p-3 rounded-xl bg-slate-50 hover:bg-slate-100 font-bold text-slate-700"><span><i class="fas fa-image mr-2 text-pink-600"></i> Home Banners</span><i class="fas fa-chevron-right text-slate-400 text-[10px]"></i></a>
            <a href="settings.php" class="flex justify-between items-center p-3 rounded-xl bg-slate-50 hover:bg-slate-100 font-bold text-slate-700"><span><i class="fas fa-cog mr-2 text-slate-600"></i> App, Auth &amp; Controls</span><i class="fas fa-chevron-right text-slate-400 text-[10px]"></i></a>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/common/bottom.php'; ?>
