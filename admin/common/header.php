<?php
// /admin/common/header.php
require_once __DIR__ . '/../../common/config.php';

// Check if admin is logged in (preserving requested destination cleanly)
$current_page = basename($_SERVER['PHP_SELF'] ?? 'index.php');
if (!isset($_SESSION['admin_id']) && $current_page !== 'login.php') {
    $admin_base = rtrim(dirname($_SERVER['SCRIPT_NAME'] ?? '/admin/index.php'), '/\\');
    if ($admin_base === '' || $admin_base === '.') {
        $admin_base = '/admin';
    }
    $qs = !empty($_SERVER['QUERY_STRING']) ? ('?' . $_SERVER['QUERY_STRING']) : '';
    $redir = ($current_page !== '' && $current_page !== 'index.php') ? ('?redirect=' . urlencode($current_page . $qs)) : '';
    header('Location: ' . $admin_base . '/login.php' . $redir);
    exit;
}

$admin_username = $_SESSION['admin_username'] ?? 'Administrator';
$settings = get_settings($db);
$app_name = $settings['app_name'] ?? 'BEU Bihar';
$paid_hidden_nav = !isset($settings['hide_paid_courses']) || intval($settings['hide_paid_courses']) === 1;
$maint_nav = intval($settings['maintenance_mode'] ?? 0) === 1;

$nav_badges = ['pending_orders' => 0, 'pending_chat' => 0, 'online_users' => 0];
try {
    $nav_badges['pending_orders'] = (int)$db->query("SELECT COUNT(*) FROM orders WHERE status = 'pending'")->fetchColumn();
    $cutoff_nav = time() - 150;
    $nav_badges['online_users'] = (int)$db->query("SELECT COUNT(*) FROM users WHERE last_seen_at >= $cutoff_nav")->fetchColumn();
    $nav_badges['pending_chat'] = (int)$db->query("SELECT COUNT(*) FROM users WHERE avatar_file_id > 0 AND avatar_status = 'pending'")->fetchColumn()
        + (int)$db->query("SELECT COUNT(*) FROM chat_groups WHERE status = 'pending'")->fetchColumn()
        + (int)$db->query("SELECT COUNT(*) FROM chat_messages WHERE moderation_status = 'flagged'")->fetchColumn();
} catch (Exception $e) {}

$page_labels = [
    'index.php' => 'Command Dashboard',
    'auto_import.php' => '3-Mode Auto Scraper',
    'organizers.php' => 'Library Bank (PYQs)',
    'notices.php' => 'BEU Notices & Sync',
    'chat_control.php' => 'Chat & Moderation',
    'broadcast.php' => 'Telegram & WhatsApp',
    'course.php' => 'Courses & Categories',
    'course_studio.php' => 'Content Builder Studio',
    'chapter.php' => 'Course Chapters',
    'video.php' => 'Video Lectures',
    'notes.php' => 'Course PDFs & Notes',
    'quiz.php' => 'Chapter Quizzes',
    'assignments.php' => 'Assignments & Grading',
    'certificates.php' => 'Certificates',
    'discussions.php' => 'Q&A Discussions',
    'progress.php' => 'Student Progress',
    'orders.php' => 'Orders & UPI Verify',
    'payments.php' => 'Payment Ledger',
    'users.php' => 'Students Registry',
    'banner.php' => 'Home Banners',
    'app_layout.php' => 'App Visibility & Play Studio',
    'settings.php' => 'App, Auth & Controls'
];
$active_label = $page_labels[$current_page] ?? 'Admin Studio';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <script>
        (function() {
            try {
                var originalFetch = window.fetch;
                var customFetch = function(input, init) {
                    try {
                        var urlStr = (typeof input === 'string') ? input : (input && input.url ? input.url : '');
                        var isSameOrigin = !/^https?:\/\//i.test(urlStr) || urlStr.indexOf(window.location.origin) === 0;
                        var method = ((init && init.method) || 'GET').toUpperCase();
                        if (isSameOrigin && method === 'POST') {
                            var meta = document.querySelector('meta[name="csrf-token"]');
                            var tok = meta ? meta.getAttribute('content') : '';
                            if (tok) {
                                init = init ? Object.assign({}, init) : {};
                                var h = new Headers(init.headers || {});
                                if (!h.has('X-CSRF-Token')) h.set('X-CSRF-Token', tok);
                                init.headers = h;
                                if (init.body instanceof FormData && !init.body.has('csrf_token')) {
                                    init.body.append('csrf_token', tok);
                                }
                            }
                        }
                    } catch (err) {}
                    return originalFetch.call(window, input, init);
                };
                Object.defineProperty(window, 'fetch', {
                    get: function() { return customFetch; },
                    set: function(val) { customFetch = val; },
                    configurable: true,
                    enumerable: true
                });
            } catch (e) {}
        })();
    </script>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?php echo htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8'); ?>">
    <title><?php echo htmlspecialchars($active_label . ' — ' . $app_name . ' Admin'); ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body {
            font-family: 'Inter', system-ui, -apple-system, sans-serif;
            -webkit-tap-highlight-color: transparent;
        }
        ::-webkit-scrollbar { width: 6px; height: 6px; }
        ::-webkit-scrollbar-track { background: transparent; }
        ::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 9999px; }
        ::-webkit-scrollbar-thumb:hover { background: #94a3b8; }
    </style>
</head>
<body class="bg-slate-100 text-slate-900 min-h-screen flex flex-col lg:pl-72 pb-20 lg:pb-6">

    <!-- Top Sticky Admin Command Header -->
    <header class="bg-white/95 backdrop-blur-md border-b border-slate-200 h-14 flex items-center justify-between px-4 sticky top-0 z-40 shadow-sm">
        <div class="flex items-center gap-3 min-w-0">
            <button id="admin_sidebar_toggle" type="button" aria-label="Open Navigation" class="lg:hidden w-10 h-10 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 flex items-center justify-center text-lg transition shrink-0">
                <i class="fas fa-bars"></i>
            </button>
            <div class="min-w-0">
                <div class="flex items-center gap-2">
                    <span class="text-xs sm:text-sm font-black text-slate-900 truncate"><?php echo htmlspecialchars($active_label); ?></span>
                    <?php if ($maint_nav): ?>
                        <span class="px-2 py-0.5 rounded-full bg-rose-100 text-rose-700 text-[9px] font-black uppercase">Maintenance ON</span>
                    <?php elseif ($paid_hidden_nav): ?>
                        <span class="hidden sm:inline-flex px-2 py-0.5 rounded-full bg-amber-100 text-amber-800 text-[9px] font-black uppercase">Play Safe Mode</span>
                    <?php else: ?>
                        <span class="hidden sm:inline-flex px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-700 text-[9px] font-black uppercase">Live Storefront</span>
                    <?php endif; ?>
                </div>
                <p class="text-[10px] text-slate-400 font-semibold hidden sm:block truncate"><?php echo htmlspecialchars($app_name); ?> &bull; Signed in as <?php echo htmlspecialchars($admin_username); ?></p>
            </div>
        </div>

        <div class="flex items-center gap-1.5 sm:gap-2 shrink-0">
            <a href="orders.php?status=pending" class="hidden sm:inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-[11px] font-bold text-slate-700 transition">
                <i class="fas fa-shopping-basket text-amber-600"></i>
                <span>Orders</span>
                <?php if ($nav_badges['pending_orders'] > 0): ?>
                    <span class="px-1.5 py-0.2 rounded-full bg-amber-500 text-white text-[9px] font-black"><?php echo $nav_badges['pending_orders']; ?></span>
                <?php endif; ?>
            </a>
            <a href="chat_control.php" class="hidden sm:inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-[11px] font-bold text-slate-700 transition">
                <i class="fas fa-circle text-emerald-500 text-[8px]"></i>
                <span><?php echo $nav_badges['online_users']; ?> Online</span>
            </a>
            <a href="../index.php" target="_blank" title="Open Student App" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-[11px] font-black uppercase tracking-wider transition">
                <i class="fas fa-external-link-alt text-[10px]"></i>
                <span class="hidden sm:inline">Student App</span>
            </a>
            <a href="index.php" title="Admin Dashboard" class="w-9 h-9 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 flex items-center justify-center transition">
                <i class="fas fa-home text-sm"></i>
            </a>
        </div>
    </header>

    <!-- Mobile Backdrop Overlay -->
    <div id="admin_sidebar_overlay" class="fixed inset-0 bg-slate-950/60 backdrop-blur-xs z-40 hidden lg:hidden transition-opacity duration-200"></div>

    <?php include_once __DIR__ . '/sidebar.php'; ?>

    <main class="flex-grow min-w-0">
