<?php
// /admin/common/header.php
require_once __DIR__ . '/../../common/config.php';

// Check if admin is logged in
$current_page = basename($_SERVER['PHP_SELF']);
if (!isset($_SESSION['admin_id']) && $current_page !== 'login.php') {
    $admin_base = rtrim(dirname($_SERVER['SCRIPT_NAME']), '/\\');
    header('Location: ' . $admin_base . '/login.php');
    exit;
}

$admin_username = $_SESSION['admin_username'] ?? 'Administrator';
$settings = get_settings($db);
$app_name = $settings['app_name'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <script>
        // Polyfill window.fetch to make it writable and avoid "Cannot set property fetch of #<Window> which has only a getter" errors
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
            } catch (e) {
                console.warn("Unable to redefine window.fetch:", e);
            }
        })();
    </script>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?php echo htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8'); ?>">
    <title>Admin Studio - <?php echo htmlspecialchars($app_name); ?></title>
    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <!-- Font Awesome Icons CDN -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body {
            font-family: 'Inter', sans-serif;
            -webkit-tap-highlight-color: transparent;
        }
        
        /* Modern high-quality scrollbars globally */
        ::-webkit-scrollbar {
            width: 6px;
            height: 6px;
        }
        ::-webkit-scrollbar-track {
            background: transparent;
        }
        ::-webkit-scrollbar-thumb {
            background: #cbd5e1;
            border-radius: 9999px;
        }
        ::-webkit-scrollbar-thumb:hover {
            background: #94a3b8;
        }
    </style>
</head>
<body class="bg-gray-100 text-gray-900 pb-16 min-h-screen flex flex-col">

    <!-- Admin Top Header Bar -->
    <header class="bg-[#0284C7] text-white h-14 flex items-center justify-between px-4 sticky top-0 z-50 shadow-md">
        <!-- Left Sidebar Toggle -->
        <button id="admin_sidebar_toggle" class="w-10 h-14 flex items-center justify-start text-xl focus:outline-none">
            <i class="fas fa-bars"></i>
        </button>
        
        <!-- Center Admin Title -->
        <div class="font-black text-xs tracking-wider uppercase flex items-center space-x-2">
            <span><?php echo htmlspecialchars($app_name); ?></span>
            <span class="bg-white/20 text-white text-[9px] px-1.5 py-0.5 font-bold tracking-widest uppercase">Admin</span>
        </div>
        
        <!-- Right Dashboard Link -->
        <a href="index.php" class="w-10 h-14 flex items-center justify-end text-xl">
            <i class="fas fa-tachometer-alt"></i>
        </a>
    </header>

    <!-- Side Drawer overlay -->
    <div id="admin_sidebar_overlay" class="fixed inset-0 bg-black/50 z-50 hidden transition-opacity duration-300"></div>

    <?php include_once __DIR__ . '/sidebar.php'; ?>

    <main class="flex-grow">
