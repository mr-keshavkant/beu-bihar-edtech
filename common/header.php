<?php
// /common/header.php
require_once __DIR__ . '/config.php';

// Strict Login Gate (No Guest Mode; only legal & QR certificate verification pages stay public)
$current_script = basename($_SERVER['PHP_SELF'] ?? 'index.php');
$public_scripts = ['login.php', 'privacy.php', 'terms.php', 'certificate.php', 'delete_account.php'];
if (!in_array($current_script, $public_scripts, true)) {
    require_student_login();
}

$settings = get_settings($db);
$app_vis = get_app_visibility_config($db);
$app_name = $settings['app_name'] ?? 'BEU Bihar';
$user_name = $_SESSION['user_name'] ?? 'Student';
$user_id = $_SESSION['user_id'] ?? null;
$unread_notices = 0;

$user_streak = 0;
$user_xp = 0;
$user_branch_hdr = '';
$user_sem_hdr = 0;

if ($user_id) {
    $u_row = get_current_student_row($db);
    if ($u_row) {
        $user_name = $u_row['name'];
        $user_streak = intval($u_row['study_streak'] ?? 0);
        $user_xp = intval($u_row['xp_points'] ?? 0);
        $user_branch_hdr = trim((string)($u_row['branch'] ?? ''));
        $user_sem_hdr = intval($u_row['semester'] ?? 0);
        if ((time() - intval($u_row['last_seen_at'] ?? 0)) >= 60) {
            try {
                $now_ping = time();
                $db->prepare("UPDATE users SET last_seen_at = ? WHERE id = ?")->execute([$now_ping, (int)$user_id]);
                if (!empty($GLOBALS['beu_current_user'])) $GLOBALS['beu_current_user']['last_seen_at'] = $now_ping;
            } catch (Exception $e) {}
        }
    }
}
$is_chat_page = (($current_script ?? '') === 'chat.php');
$user_streak = $user_streak ?? 0;
$user_xp = $user_xp ?? 0;
$user_logged_in = !empty($user_id);
$user_branch_hdr = $user_branch_hdr ?? ($_SESSION['user_branch'] ?? 'CSE');
$user_sem_hdr = $user_sem_hdr ?? intval($_SESSION['user_semester'] ?? 1);
$csrf_meta = csrf_token();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <script>
        if (localStorage.getItem('dark_mode') === 'enabled') {
            document.documentElement.classList.add('dark');
        } else {
            document.documentElement.classList.remove('dark');
        }
    </script>
    <script>
        (function() {
            try {
                var originalFetch = window.fetch;
                var customFetch = originalFetch;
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
    <meta name="csrf-token" content="<?php echo htmlspecialchars($csrf_meta, ENT_QUOTES, 'UTF-8'); ?>">
    <title><?php echo isset($page_title) ? htmlspecialchars($page_title) . ' • ' . htmlspecialchars($app_name) : htmlspecialchars($app_name); ?></title>

    <meta name="theme-color" content="#F1F5FD">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <link rel="manifest" href="manifest.json">
    <link rel="apple-touch-icon" href="assets/icon-192.png">

    <script>
        if ('caches' in window) {
            caches.keys().then(function(keys) {
                keys.forEach(function(k) {
                    if (k !== 'beubihar-v7') caches.delete(k);
                });
            }).catch(function(){});
        }
        if ('serviceWorker' in navigator) {
            window.addEventListener('load', function() {
                navigator.serviceWorker.register('service-worker.js', { updateViaCache: 'none' }).then(function(reg) {
                    if (reg && reg.update) reg.update().catch(function(){});
                }).catch(function(){});
            });
        }
    </script>
    <script src="assets/anti_capture.js?v=1" defer></script>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            darkMode: 'class',
            theme: {
                extend: {
                    fontFamily: { sans: ['"Plus Jakarta Sans"', 'system-ui', 'sans-serif'] },
                    colors: {
                        sky: {
                            50: '#ecfeff', 100: '#cffafe', 200: '#a5f3fc',
                            300: '#67e8f9', 400: '#22d3ee', 500: '#06b6d4',
                            600: '#0284c7', 700: '#0369a1', 800: '#075985', 900: '#0c4a6e'
                        }
                    }
                }
            }
        }
    </script>

    <style>
        :root {
            --brand-primary: #22d3ee;
            --brand-indigo: #6366f1;
            --brand-violet: #8b5cf6;
            --glass-bg: rgba(15, 23, 42, 0.56);
            --glass-bg-strong: rgba(15, 23, 42, 0.78);
            --glass-border: rgba(255, 255, 255, 0.13);
            --glass-highlight: rgba(255, 255, 255, 0.08);
        }

        html, body {
            font-family: 'Plus Jakarta Sans', system-ui, -apple-system, sans-serif;
            background-color: #06091A;
            color: #f8fafc;
            -webkit-tap-highlight-color: transparent;
            user-select: none;
            width: 100%;
            max-width: 100%;
            overflow-x: clip;
        }
        body > div:not(#toast_container):not(.ambient-canvas):not(#sidebar_overlay):not(#beu_onboarding_modal),
        body > main {
            width: 100%;
            max-width: 100%;
            min-width: 0;
        }
        .overflow-x-auto { max-width: 100%; }
        .responsive-scroll { overflow-x: auto; max-width: 100%; -webkit-overflow-scrolling: touch; }

        /* Animated Futuristic Ambient Mesh */
        .ambient-canvas {
            position: fixed;
            inset: 0;
            z-index: -10;
            overflow: hidden;
            pointer-events: none;
            background:
                radial-gradient(circle at 12% 14%, rgba(6, 182, 212, 0.22) 0%, transparent 42%),
                radial-gradient(circle at 86% 18%, rgba(99, 102, 241, 0.24) 0%, transparent 44%),
                radial-gradient(circle at 50% 88%, rgba(139, 92, 246, 0.20) 0%, transparent 48%),
                linear-gradient(160deg, #050816 0%, #090f26 50%, #0d0a24 100%);
        }
        .ambient-orb {
            position: absolute;
            border-radius: 9999px;
            filter: blur(75px);
            opacity: 0.45;
            animation: floatOrb 18s ease-in-out infinite alternate;
        }
        @keyframes floatOrb {
            0% { transform: translate(0, 0) scale(1); }
            100% { transform: translate(24px, -28px) scale(1.08); }
        }

        /* Core Glassmorphism Components */
        .glass-panel {
            background: rgba(15, 23, 42, 0.55);
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
            border: 1px solid rgba(255, 255, 255, 0.12);
            box-shadow: 0 10px 35px -8px rgba(0, 0, 0, 0.45), inset 0 1px 0 rgba(255, 255, 255, 0.08);
        }
        .glass-panel-strong {
            background: rgba(13, 19, 38, 0.78);
            backdrop-filter: blur(26px);
            -webkit-backdrop-filter: blur(26px);
            border: 1px solid rgba(255, 255, 255, 0.16);
            box-shadow: 0 18px 45px -10px rgba(0, 0, 0, 0.55), inset 0 1px 0 rgba(255, 255, 255, 0.12);
        }
        .glass-pill {
            background: rgba(255, 255, 255, 0.07);
            backdrop-filter: blur(12px);
            -webkit-backdrop-filter: blur(12px);
            border: 1px solid rgba(255, 255, 255, 0.14);
        }
        .glass-input {
            background: rgba(15, 23, 42, 0.65) !important;
            backdrop-filter: blur(14px);
            border: 1px solid rgba(255, 255, 255, 0.15) !important;
            color: #f8fafc !important;
            transition: border-color 0.2s, box-shadow 0.2s;
        }
        .glass-input:focus {
            border-color: rgba(34, 211, 238, 0.65) !important;
            box-shadow: 0 0 0 3px rgba(34, 211, 238, 0.15) !important;
            outline: none;
        }
        .btn-glow {
            background: linear-gradient(135deg, #06b6d4 0%, #4f46e5 55%, #7c3aed 100%);
            color: #ffffff !important;
            border: 1px solid rgba(255, 255, 255, 0.22);
            box-shadow: 0 8px 24px -6px rgba(56, 189, 248, 0.45);
            transition: transform 0.15s ease, filter 0.15s ease;
        }
        .btn-glow:hover { filter: brightness(1.08); }
        .btn-glow:active { transform: scale(0.98); }

        /* Seamless Frosted Dark-Glass Overrides for Legacy Utility Classes */
        html.dark .bg-white {
            background-color: rgba(15, 23, 42, 0.58) !important;
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
            border-color: rgba(255, 255, 255, 0.12) !important;
        }
        html.dark .bg-slate-50, html.dark .bg-gray-50, html.dark .bg-slate-100, html.dark .bg-gray-100 {
            background-color: rgba(255, 255, 255, 0.05) !important;
            border-color: rgba(255, 255, 255, 0.10) !important;
        }
        html.dark .bg-white\/80, html.dark .bg-white\/95 {
            background-color: rgba(10, 15, 34, 0.80) !important;
            backdrop-filter: blur(24px);
        }
        html.dark .bg-sky-50, html.dark .bg-indigo-50, html.dark .bg-blue-50, html.dark .bg-emerald-50 {
            background-color: rgba(56, 189, 248, 0.12) !important;
            border-color: rgba(56, 189, 248, 0.22) !important;
        }
        html.dark .bg-amber-50, html.dark .bg-orange-50 {
            background-color: rgba(245, 158, 11, 0.14) !important;
            border-color: rgba(245, 158, 11, 0.25) !important;
        }
        html.dark .bg-red-50 {
            background-color: rgba(239, 68, 68, 0.14) !important;
            border-color: rgba(239, 68, 68, 0.25) !important;
        }
        html.dark .text-gray-900, html.dark .text-slate-900, html.dark .text-gray-800, html.dark .text-slate-800 {
            color: #f1f5f9 !important;
        }
        html.dark .text-gray-700, html.dark .text-slate-700, html.dark .text-gray-600, html.dark .text-slate-600 {
            color: #cbd5e1 !important;
        }
        html.dark .text-gray-500, html.dark .text-slate-500, html.dark .text-gray-400, html.dark .text-slate-400 {
            color: #94a3b8 !important;
        }
        html.dark .border-gray-100, html.dark .border-slate-100, html.dark .border-gray-200, html.dark .border-slate-200 {
            border-color: rgba(255, 255, 255, 0.11) !important;
        }
        html.dark input:not([type="checkbox"]):not([type="radio"]),
        html.dark select,
        html.dark textarea {
            background-color: rgba(15, 23, 42, 0.68) !important;
            color: #f8fafc !important;
            border-color: rgba(255, 255, 255, 0.15) !important;
        }
        html.dark option {
            background-color: #0f172a;
            color: #f8fafc;
        }

        /* Light-First Crystal EdTech Glass Mode (Default) */
        html:not(.dark) body {
            background-color: #f1f5fd;
            color: #0f172a;
        }
        html:not(.dark) .ambient-canvas {
            background:
                radial-gradient(circle at 12% 10%, rgba(14, 165, 233, 0.14) 0%, transparent 42%),
                radial-gradient(circle at 88% 15%, rgba(99, 102, 241, 0.16) 0%, transparent 44%),
                radial-gradient(circle at 50% 90%, rgba(168, 85, 247, 0.10) 0%, transparent 46%),
                linear-gradient(160deg, #f8faff 0%, #edf3ff 55%, #f5f3ff 100%);
        }
        html:not(.dark) .ambient-orb { opacity: 0.22; }
        html:not(.dark) .glass-panel {
            background: rgba(255, 255, 255, 0.85) !important;
            border: 1px solid rgba(148, 163, 184, 0.28) !important;
            box-shadow: 0 10px 28px -10px rgba(15, 23, 42, 0.08), inset 0 1px 0 rgba(255, 255, 255, 0.9) !important;
            color: #0f172a;
        }
        html:not(.dark) .glass-panel-strong {
            background: rgba(255, 255, 255, 0.94) !important;
            border: 1px solid rgba(99, 102, 241, 0.18) !important;
            box-shadow: 0 16px 38px -12px rgba(30, 41, 59, 0.12), inset 0 1px 0 #ffffff !important;
            color: #0f172a;
        }
        html:not(.dark) .glass-pill {
            background: rgba(241, 245, 249, 0.92) !important;
            border-color: rgba(148, 163, 184, 0.35) !important;
            color: #1e293b !important;
        }
        html:not(.dark) .glass-input {
            background: rgba(255, 255, 255, 0.96) !important;
            border-color: rgba(148, 163, 184, 0.45) !important;
            color: #0f172a !important;
        }
        html:not(.dark) .glass-input::placeholder { color: #94a3b8 !important; }
        html:not(.dark) .text-white:not(.btn-glow):not(.keep-white):not([class*="from-"]):not([class*="bg-indigo-6"]):not([class*="bg-emerald-6"]):not([class*="bg-sky-6"]):not([class*="bg-cyan-6"]):not([class*="bg-rose-6"]):not([class*="bg-red-6"]) {
            color: #0f172a !important;
        }
        html:not(.dark) .btn-glow,
        html:not(.dark) .btn-glow *,
        html:not(.dark) .keep-white,
        html:not(.dark) .keep-white *,
        html:not(.dark) .bg-slate-900 .text-white,
        html:not(.dark) .bg-slate-950 .text-white,
        html:not(.dark) .bg-black .text-white,
        html:not(.dark) [class*="from-"].text-white,
        html:not(.dark) [class*="from-"] .text-white {
            color: #ffffff !important;
        }
        html:not(.dark) .text-slate-100, html:not(.dark) .text-slate-200 { color: #1e293b !important; }
        html:not(.dark) .text-slate-300 { color: #475569 !important; }
        html:not(.dark) .text-slate-400 { color: #64748b !important; }
        html:not(.dark) .text-cyan-300, html:not(.dark) .text-cyan-400, html:not(.dark) .text-sky-300, html:not(.dark) .text-sky-400 { color: #0369a1 !important; }
        html:not(.dark) .text-indigo-300, html:not(.dark) .text-indigo-400 { color: #4338ca !important; }
        html:not(.dark) .text-amber-300, html:not(.dark) .text-amber-400, html:not(.dark) .text-yellow-300, html:not(.dark) .text-yellow-400 { color: #b45309 !important; }
        html:not(.dark) .text-emerald-300, html:not(.dark) .text-emerald-400 { color: #047857 !important; }
        html:not(.dark) .text-violet-300, html:not(.dark) .text-violet-400, html:not(.dark) .text-purple-300 { color: #6d28d9 !important; }
        html:not(.dark) .text-pink-300, html:not(.dark) .text-rose-300, html:not(.dark) .text-rose-400, html:not(.dark) .text-red-300, html:not(.dark) .text-red-400 { color: #be123c !important; }
        html:not(.dark) [class*="bg-white/5"], html:not(.dark) [class*="bg-white/10"] {
            background-color: rgba(241, 245, 249, 0.85) !important;
        }
        html:not(.dark) [class*="border-white/10"], html:not(.dark) [class*="border-white/15"], html:not(.dark) [class*="border-white/20"] {
            border-color: rgba(148, 163, 184, 0.28) !important;
        }
        html:not(.dark) .text-\[\#0284C7\] { color: #0284c7 !important; }

        .bg-\[\#0284C7\] { background: linear-gradient(135deg, #0284c7, #4338ca) !important; }
        .text-\[\#0284C7\] { color: #38bdf8 !important; }
        .no-scrollbar::-webkit-scrollbar { display: none; }
        .no-scrollbar { -ms-overflow-style: none; scrollbar-width: none; }

        @keyframes pulse-toast {
            0% { transform: translate(-50%, 100%); opacity: 0; }
            15% { transform: translate(-50%, 0); opacity: 1; }
            85% { transform: translate(-50%, 0); opacity: 1; }
            100% { transform: translate(-50%, 100%); opacity: 0; }
        }
        .animate-toast { animation: pulse-toast 3.5s cubic-bezier(0.16, 1, 0.3, 1) forwards; }
    </style>
    <script>
        function toggleDarkMode() {
            const html = document.documentElement;
            if (html.classList.contains('dark')) {
                html.classList.remove('dark');
                localStorage.setItem('dark_mode', 'disabled');
            } else {
                html.classList.add('dark');
                localStorage.setItem('dark_mode', 'enabled');
            }
            window.dispatchEvent(new CustomEvent('themeChanged'));
        }
        function shareBeuApp() {
            const shareData = {
                title: <?php echo json_encode($app_name . ' — Official BEU Study Hub'); ?>,
                text: 'Syllabus, Solved PYQs, Notes, BEU Connect & CGPA Tools for Bihar Engineering University!',
                url: window.location.origin + '/index.php'
            };
            if (navigator.share) {
                navigator.share(shareData).catch(() => {});
            } else if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(shareData.url).then(() => {
                    if (window.showToast) window.showToast('App link copied! Share with your batchmates.', 'success');
                }).catch(() => {});
            }
        }
        window.CSRF_TOKEN = '<?php echo htmlspecialchars($csrf_meta, ENT_QUOTES, 'UTF-8'); ?>';
    </script>
    <?php if (($current_script ?? '') === 'watch.php' && !empty($user_id)): ?>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            if (window.BeuAntiCapture) {
                window.BeuAntiCapture.mountWatermark(<?php echo json_encode($user_name . ' • #' . $user_id . ' • BEU'); ?>);
            }
        });
    </script>
    <?php endif; ?>
</head>
<body class="<?php echo !empty($is_chat_page) ? 'h-[100dvh] overflow-hidden flex flex-col pb-0' : 'min-h-screen flex flex-col pb-24'; ?>">

    <div class="ambient-canvas">
        <div class="ambient-orb w-72 h-72 bg-cyan-500/30 -top-20 -left-16"></div>
        <div class="ambient-orb w-80 h-80 bg-indigo-600/30 top-1/4 -right-24" style="animation-delay: -6s;"></div>
        <div class="ambient-orb w-72 h-72 bg-violet-600/25 bottom-0 left-1/3" style="animation-delay: -11s;"></div>
    </div>

    <div id="toast_container" class="fixed bottom-20 left-1/2 -translate-x-1/2 z-[100] pointer-events-none"></div>

    <script>
        window.showToast = function(msg, type = 'success') {
            const container = document.getElementById('toast_container');
            if (!container) return;
            const toast = document.createElement('div');
            const bgColor = type === 'error'
                ? 'bg-red-600/90 border-red-400/40'
                : (type === 'info' ? 'bg-indigo-600/90 border-indigo-400/40' : 'bg-emerald-600/90 border-emerald-400/40');
            toast.className = `${bgColor} backdrop-blur-xl border text-white px-5 py-3 rounded-2xl shadow-2xl text-xs font-extrabold tracking-wide flex items-center space-x-2 animate-toast whitespace-nowrap`;
            const icon = document.createElement('i');
            icon.className = `fas ${type === 'error' ? 'fa-exclamation-circle' : (type === 'info' ? 'fa-info-circle' : 'fa-check-circle')}`;
            const span = document.createElement('span');
            span.textContent = String(msg);
            toast.appendChild(icon);
            toast.appendChild(span);
            container.innerHTML = '';
            container.appendChild(toast);
            setTimeout(() => { if (toast.parentElement) toast.remove(); }, 3500);
        };
    </script>

    <!-- Spacious Frosted Top Glass Bar -->
    <header class="sticky top-0 z-40 glass-panel-strong border-x-0 border-t-0 h-16 flex items-center justify-between gap-3 px-4 sm:px-6 transition-colors min-w-0">
        <div class="flex items-center space-x-3 min-w-0">
            <button onclick="toggleSidebar()" class="w-10 h-10 shrink-0 rounded-2xl glass-pill flex items-center justify-center text-slate-200 hover:text-cyan-300 transition active:scale-95" aria-label="Menu">
                <i class="fas fa-bars text-base"></i>
            </button>
            <a href="index.php" class="flex items-center space-x-3 group min-w-0">
                <?php if (!empty($settings['logo']) && file_exists(__DIR__ . '/../uploads/' . $settings['logo'])): ?>
                    <img src="uploads/<?php echo htmlspecialchars($settings['logo']); ?>" alt="Logo" class="h-9 w-9 shrink-0 object-contain rounded-xl bg-white/10 p-0.5">
                <?php else: ?>
                    <div class="w-9 h-9 shrink-0 rounded-2xl bg-gradient-to-br from-sky-500 via-indigo-600 to-violet-600 text-white keep-white flex items-center justify-center font-black text-base shadow-lg shadow-indigo-500/20">B</div>
                <?php endif; ?>
                <div class="min-w-0">
                    <span class="font-extrabold text-sm sm:text-base tracking-tight text-white block leading-tight truncate max-w-[155px] sm:max-w-xs">
                        <?php echo htmlspecialchars($app_name); ?>
                    </span>
                    <span class="text-[11px] font-bold text-cyan-300 leading-tight truncate block">
                        <?php echo $user_branch_hdr !== '' ? htmlspecialchars($user_branch_hdr) . ($user_sem_hdr > 0 ? ' • Sem ' . $user_sem_hdr : '') : 'BEU Student Portal'; ?>
                    </span>
                </div>
            </a>
        </div>

        <div class="flex items-center space-x-1.5 sm:space-x-2 shrink-0">
            <button onclick="openCommandSearch()" class="w-9 h-9 sm:w-10 sm:h-10 rounded-2xl glass-pill flex items-center justify-center text-slate-300 hover:text-cyan-300 transition" title="Quick Search (Ctrl+K)">
                <i class="fas fa-search text-sm"></i>
            </button>

            <button onclick="shareBeuApp()" class="w-9 h-9 sm:w-10 sm:h-10 rounded-2xl glass-pill flex items-center justify-center text-slate-300 hover:text-cyan-300 transition" title="Share App">
                <i class="fas fa-share-alt text-sm"></i>
            </button>

            <button onclick="toggleDarkMode()" class="w-9 h-9 sm:w-10 sm:h-10 rounded-2xl glass-pill flex items-center justify-center text-slate-300 hover:text-cyan-300 transition" title="Switch Light / Dark Mode">
                <i class="fas fa-adjust text-sm"></i>
            </button>

            <a href="profile.php" class="w-9 h-9 sm:w-10 sm:h-10 rounded-2xl bg-gradient-to-br from-sky-500 to-indigo-600 text-white keep-white flex items-center justify-center font-black text-sm shadow-md" title="Profile &amp; Streak (<?php echo $user_streak; ?> days)">
                <?php echo strtoupper(substr($user_name, 0, 1)); ?>
            </a>
        </div>
    </header>

<?php require_once __DIR__ . '/sidebar.php'; ?>

<?php if (!empty(trim((string)($settings['app_announcement'] ?? '')))): ?>
<div class="bg-gradient-to-r from-cyan-600/25 via-indigo-600/25 to-violet-600/25 border-b border-cyan-400/20 px-3 py-1.5 text-center text-[11px] font-bold text-cyan-200">
    <i class="fas fa-bullhorn mr-1 text-cyan-300"></i> <?php echo htmlspecialchars($settings['app_announcement']); ?>
</div>
<?php endif; ?>

<!-- Global Quick Command Search Modal (Ctrl+K) -->
<div id="beu_cmd_modal" class="hidden fixed inset-0 z-[75] bg-slate-950/75 backdrop-blur-md flex items-start justify-center pt-16 px-4" onclick="if(event.target===this) closeCommandSearch()">
    <div class="glass-panel-strong rounded-3xl max-w-lg w-full p-4 sm:p-5 space-y-3 shadow-2xl">
        <form action="organizers.php" method="GET" class="flex gap-2">
            <input type="hidden" name="doc_type" value="all">
            <input id="cmd_search_inp" name="q" type="search" placeholder="Search PYQs, Notes, Subject or tap a tool below..." class="flex-1 glass-input rounded-xl px-3.5 py-2.5 text-xs font-bold">
            <button type="submit" class="btn-glow px-4 rounded-xl text-xs font-extrabold uppercase">Go</button>
        </form>
        <div class="grid grid-cols-2 sm:grid-cols-3 gap-2 text-[11px] font-bold">
            <?php if (($app_vis['show_beu_connect'] ?? '1') === '1'): ?>
                <a href="chat.php" class="glass-pill px-3 py-2 rounded-xl flex items-center gap-2 text-emerald-300"><i class="fas fa-comments"></i> BEU Connect</a>
            <?php endif; ?>
            <a href="syllabus.php" class="glass-pill px-3 py-2 rounded-xl flex items-center gap-2 text-violet-300"><i class="fas fa-book-open"></i> B.Tech Syllabus</a>
            <a href="organizers.php?doc_type=pyq" class="glass-pill px-3 py-2 rounded-xl flex items-center gap-2 text-amber-300"><i class="fas fa-file-invoice"></i> PYQs / Org</a>
            <a href="results.php?tool=attendance" class="glass-pill px-3 py-2 rounded-xl flex items-center gap-2 text-cyan-300"><i class="fas fa-user-check"></i> 75% Attendance</a>
            <?php if (($app_vis['show_university_section'] ?? '0') === '1'): ?>
                <a href="portals.php?tab=colleges" class="glass-pill px-3 py-2 rounded-xl flex items-center gap-2 text-sky-300"><i class="fas fa-university"></i> 38+ Colleges</a>
            <?php else: ?>
                <a href="notes.php" class="glass-pill px-3 py-2 rounded-xl flex items-center gap-2 text-pink-300"><i class="fas fa-sticky-note"></i> Notes &amp; Books</a>
            <?php endif; ?>
            <a href="vault.php" class="glass-pill px-3 py-2 rounded-xl flex items-center gap-2 text-teal-300"><i class="fas fa-shield-alt"></i> Offline Vault</a>
        </div>
    </div>
</div>
<script>
function openCommandSearch() {
    const m = document.getElementById('beu_cmd_modal');
    if (m) { m.classList.remove('hidden'); setTimeout(() => document.getElementById('cmd_search_inp')?.focus(), 40); }
}
function closeCommandSearch() {
    document.getElementById('beu_cmd_modal')?.classList.add('hidden');
}
document.addEventListener('keydown', function(e) {
    if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') { e.preventDefault(); openCommandSearch(); }
    if (e.key === 'Escape') closeCommandSearch();
});
</script>
<?php if (!empty($user_id) && !is_admin_logged_in() && ($user_branch_hdr === '' || $user_sem_hdr <= 0) && ($current_script ?? '') !== 'profile.php'): ?>
<div id="beu_onboarding_modal" class="fixed inset-0 z-[70] bg-slate-950/60 backdrop-blur-md flex items-center justify-center p-4">
    <div class="glass-panel-strong rounded-3xl max-w-sm w-full p-5 sm:p-6 space-y-4 shadow-2xl">
        <div class="text-center space-y-1">
            <div class="w-11 h-11 rounded-2xl bg-gradient-to-br from-sky-500 to-indigo-600 text-white keep-white font-black text-lg flex items-center justify-center mx-auto shadow-md"><i class="fas fa-graduation-cap"></i></div>
            <h2 class="text-base font-extrabold text-white">Choose Your BEU Branch &amp; Semester</h2>
            <p class="text-[11px] text-slate-400">Personalize your Syllabus, PYQs, Notes &amp; Batches.</p>
        </div>
        <form id="beu_onboarding_form" class="space-y-3">
            <div>
                <label class="block text-[10px] font-black uppercase tracking-wider text-slate-400 mb-1">Engineering Branch *</label>
                <select id="ob_branch" required class="w-full glass-input rounded-xl px-3.5 py-2.5 text-xs font-bold">
                    <option value="" selected disabled>Select Your Branch...</option>
                    <option value="CSE">Computer Science (CSE)</option>
                    <option value="CE">Civil Engineering (CE)</option>
                    <option value="ME">Mechanical Engineering (ME)</option>
                    <option value="EE">Electrical Engineering (EE)</option>
                    <option value="ECE">Electronics &amp; Comm (ECE)</option>
                    <option value="AI/ML">CSE (AI &amp; ML)</option>
                    <option value="Other">Other BEU Branch</option>
                </select>
            </div>
            <div>
                <label class="block text-[10px] font-black uppercase tracking-wider text-slate-400 mb-1">Current Semester *</label>
                <select id="ob_semester" required class="w-full glass-input rounded-xl px-3.5 py-2.5 text-xs font-bold">
                    <option value="" selected disabled>Select Semester...</option>
                    <?php for ($s = 1; $s <= 8; $s++): ?><option value="<?php echo $s; ?>">Semester <?php echo $s; ?></option><?php endfor; ?>
                </select>
            </div>
            <p id="ob_err" class="hidden text-xs font-bold text-rose-500 text-center"></p>
            <button type="submit" id="ob_btn" class="w-full btn-glow py-3 rounded-2xl text-xs font-extrabold uppercase tracking-wider">Save &amp; Continue</button>
        </form>
    </div>
</div>
<script>
document.getElementById('beu_onboarding_form')?.addEventListener('submit', async function(e) {
    e.preventDefault();
    const btn = document.getElementById('ob_btn');
    const err = document.getElementById('ob_err');
    btn.disabled = true; btn.textContent = 'Saving...';
    const fd = new FormData();
    fd.append('csrf_token', window.CSRF_TOKEN || '');
    fd.append('branch', document.getElementById('ob_branch').value);
    fd.append('semester', document.getElementById('ob_semester').value);
    try {
        const res = await fetch('api/save_onboarding.php', { method: 'POST', body: fd });
        const d = await res.json();
        if (d.status === 'success') { window.location.reload(); }
        else { err.textContent = d.message || 'Please select branch & semester.'; err.classList.remove('hidden'); btn.disabled = false; btn.textContent = 'Save & Continue'; }
    } catch { err.textContent = 'Network error. Please retry.'; err.classList.remove('hidden'); btn.disabled = false; btn.textContent = 'Save & Continue'; }
});
</script>
<?php endif; ?>
