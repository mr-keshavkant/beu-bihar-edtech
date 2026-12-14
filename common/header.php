<?php
// /common/header.php
require_once __DIR__ . '/config.php';

// Strict Login Gate (No Guest Mode; only legal & QR certificate verification pages stay public)
$current_script = basename($_SERVER['PHP_SELF'] ?? 'index.php');
$public_scripts = ['login.php', 'privacy.php', 'terms.php', 'certificate.php'];
if (!in_array($current_script, $public_scripts, true)) {
    $req_uri = basename($_SERVER['REQUEST_URI'] ?? $current_script);
    require_student_login($req_uri);
}

$settings = get_settings($db);
$app_name = $settings['app_name'] ?? 'BEU Bihar';
$user_name = $_SESSION['user_name'] ?? 'Student';
$user_id = $_SESSION['user_id'] ?? null;
$unread_notices = 0;

if ($user_id) {
    $ustmt = $db->prepare("SELECT name, branch, semester, study_streak, xp_points FROM users WHERE id = ?");
    $ustmt->execute([$user_id]);
    $u_row = $ustmt->fetch();
    if ($u_row) {
        $user_name = $u_row['name'];
        $user_streak = intval($u_row['study_streak'] ?? 0);
        $user_xp = intval($u_row['xp_points'] ?? 0);
        $user_branch_hdr = $u_row['branch'] ?? 'CSE';
        $user_sem_hdr = intval($u_row['semester'] ?? 1);
    }
}
$user_streak = $user_streak ?? 0;
$user_xp = $user_xp ?? 0;
$user_logged_in = !empty($user_id);
$user_branch_hdr = $user_branch_hdr ?? ($_SESSION['user_branch'] ?? 'CSE');
$user_sem_hdr = $user_sem_hdr ?? intval($_SESSION['user_semester'] ?? 1);
$csrf_meta = csrf_token();
?>
<!DOCTYPE html>
<html lang="en" class="dark">
<head>
    <meta charset="UTF-8">
    <script>
        if (localStorage.getItem('dark_mode') === 'disabled') {
            document.documentElement.classList.remove('dark');
        } else {
            document.documentElement.classList.add('dark');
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

    <meta name="theme-color" content="#06091A">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <link rel="manifest" href="manifest.json">
    <link rel="apple-touch-icon" href="assets/icon-192.png">

    <script>
        if ('serviceWorker' in navigator) {
            window.addEventListener('load', function() {
                navigator.serviceWorker.register('service-worker.js').catch(function(){});
            });
        }
    </script>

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
            max-width: 100%;
            overflow-x: clip;
        }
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

        /* Light-Glass Mode Support when toggled */
        html:not(.dark) body {
            background-color: #eef4ff;
            color: #0f172a;
        }
        html:not(.dark) .ambient-canvas {
            background:
                radial-gradient(circle at 12% 14%, rgba(56, 189, 248, 0.24) 0%, transparent 45%),
                radial-gradient(circle at 86% 20%, rgba(129, 140, 248, 0.22) 0%, transparent 48%),
                linear-gradient(155deg, #f0f7ff 0%, #e6eeff 55%, #f5f3ff 100%);
        }
        html:not(.dark) .glass-panel, html:not(.dark) .glass-panel-strong {
            background: rgba(255, 255, 255, 0.72) !important;
            border-color: rgba(255, 255, 255, 0.85) !important;
            box-shadow: 0 10px 30px -10px rgba(30, 41, 59, 0.12) !important;
            color: #0f172a !important;
        }
        html:not(.dark) .glass-panel h1, html:not(.dark) .glass-panel h2, html:not(.dark) .glass-panel h3,
        html:not(.dark) .glass-panel-strong h1, html:not(.dark) .glass-panel-strong h2, html:not(.dark) .glass-panel-strong h3,
        html:not(.dark) .glass-panel .text-white, html:not(.dark) .glass-panel-strong .text-white {
            color: #0f172a !important;
        }
        html:not(.dark) .glass-panel .text-slate-300, html:not(.dark) .glass-panel .text-slate-400,
        html:not(.dark) .glass-panel-strong .text-slate-300 {
            color: #475569 !important;
        }
        html:not(.dark) .glass-pill {
            background: rgba(255, 255, 255, 0.68) !important;
            border-color: rgba(148, 163, 184, 0.35) !important;
            color: #1e293b !important;
        }
        html:not(.dark) .glass-input {
            background: rgba(255, 255, 255, 0.85) !important;
            border-color: rgba(148, 163, 184, 0.45) !important;
            color: #0f172a !important;
        }

        .bg-\[\#0284C7\] { background: linear-gradient(135deg, #06b6d4, #4f46e5) !important; }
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
        window.CSRF_TOKEN = '<?php echo htmlspecialchars($csrf_meta, ENT_QUOTES, 'UTF-8'); ?>';
    </script>
</head>
<body class="min-h-screen flex flex-col pb-24">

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

    <!-- Frosted Top Glass Bar -->
    <header class="sticky top-0 z-40 glass-panel-strong border-x-0 border-t-0 h-14 flex items-center justify-between gap-2 px-3 sm:px-6 transition-colors min-w-0">
        <div class="flex items-center space-x-2.5 sm:space-x-3 min-w-0">
            <button onclick="toggleSidebar()" class="w-9 h-9 shrink-0 rounded-xl glass-pill flex items-center justify-center text-slate-200 hover:text-cyan-300 transition active:scale-95" aria-label="Menu">
                <i class="fas fa-bars text-sm"></i>
            </button>
            <a href="index.php" class="flex items-center space-x-2 sm:space-x-2.5 group min-w-0">
                <?php if (!empty($settings['logo']) && file_exists(__DIR__ . '/../uploads/' . $settings['logo'])): ?>
                    <img src="uploads/<?php echo htmlspecialchars($settings['logo']); ?>" alt="Logo" class="h-8 w-8 shrink-0 object-contain rounded-xl bg-white/10 p-0.5">
                <?php else: ?>
                    <div class="w-8 h-8 shrink-0 rounded-xl bg-gradient-to-br from-cyan-400 via-indigo-500 to-violet-600 text-white flex items-center justify-center font-black text-sm shadow-lg shadow-cyan-500/25">B</div>
                <?php endif; ?>
                <div class="min-w-0">
                    <span class="font-extrabold text-xs sm:text-sm tracking-tight text-white block leading-none truncate max-w-[125px] sm:max-w-xs">
                        <?php echo htmlspecialchars($app_name); ?>
                    </span>
                    <span class="text-[9px] font-bold uppercase tracking-widest text-cyan-300 leading-none truncate block mt-0.5">
                        <?php echo htmlspecialchars($user_branch_hdr); ?> • Sem <?php echo $user_sem_hdr; ?>
                    </span>
                </div>
            </a>
        </div>

        <div class="flex items-center space-x-1.5 sm:space-x-2 shrink-0">
            <?php if ($user_id): ?>
            <div class="flex items-center gap-1 sm:gap-1.5 glass-pill px-2 sm:px-2.5 py-1 rounded-full text-[10px] sm:text-[11px] font-extrabold text-amber-300" title="Daily Streak & XP">
                <i class="fas fa-fire text-orange-400"></i>
                <span><?php echo $user_streak; ?></span>
                <span class="hidden sm:inline opacity-40">|</span>
                <span class="hidden sm:inline text-cyan-300"><?php echo $user_xp; ?> XP</span>
            </div>
            <?php endif; ?>

            <button onclick="toggleDarkMode()" class="w-8 h-8 rounded-xl glass-pill flex items-center justify-center text-slate-300 hover:text-cyan-300 transition" title="Toggle Glass Theme">
                <i class="fas fa-adjust text-xs"></i>
            </button>

            <a href="profile.php" class="w-8 h-8 rounded-xl bg-gradient-to-br from-cyan-500 to-indigo-600 text-white flex items-center justify-center font-black text-xs shadow-md">
                <?php echo strtoupper(substr($user_name, 0, 1)); ?>
            </a>
        </div>
    </header>

<?php require_once __DIR__ . '/sidebar.php'; ?>
