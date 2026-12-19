<?php
// /admin/login.php
require_once __DIR__ . '/../common/config.php';

// Handle Admin Logout
if (isset($_GET['logout'])) {
    unset($_SESSION['admin_id'], $_SESSION['admin_username']);
    beu_clear_admin_cookie($is_https);
    session_regenerate_id(false);
    session_write_close();
    header('Location: login.php');
    exit;
}

$raw_redirect = trim((string)($_REQUEST['redirect'] ?? 'index.php'));
if (preg_match('/^admin\/(.+)$/i', ltrim($raw_redirect, '/'), $rm)) {
    $raw_redirect = $rm[1];
}
$target_redirect = safe_redirect_path($raw_redirect, 'index.php');
if (strpos($target_redirect, '..') !== false || stripos($target_redirect, 'login.php') === 0) {
    $target_redirect = 'index.php';
}

// Redirect if already logged in
if (isset($_SESSION['admin_id'])) {
    header('Location: ' . $target_redirect);
    exit;
}

$error_message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $is_ajax = isset($_POST['ajax']) || (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && $_SERVER['HTTP_X_REQUESTED_WITH'] === 'XMLHttpRequest');

    if (!verify_csrf()) {
        $error_message = 'Security token expired. Please refresh and try again.';
    } elseif (empty($username) || empty($password)) {
        $error_message = 'Please enter both username and password.';
    } else {
        try {
            // Auto-seed default admin ONLY if admin table is completely empty (first-time setup)
            $count = (int)$db->query("SELECT COUNT(*) FROM admin")->fetchColumn();
            if ($count === 0) {
                $seed = $db->prepare("INSERT INTO admin (username, password) VALUES ('admin', ?)");
                $seed->execute([password_hash('123456', PASSWORD_DEFAULT)]);
            }

            $stmt = $db->prepare("SELECT * FROM admin WHERE username = ?");
            $stmt->execute([$username]);
            $admin = $stmt->fetch();

            if ($admin && password_verify($password, $admin['password'])) {
                if (session_status() === PHP_SESSION_ACTIVE) {
                    @session_regenerate_id(false);
                }
                $_SESSION['admin_id'] = (int)$admin['id'];
                $_SESSION['admin_username'] = (string)$admin['username'];
                beu_issue_admin_cookie((int)$admin['id'], (string)$admin['password'], $is_https);
                if (session_status() === PHP_SESSION_ACTIVE) {
                    @session_write_close();
                }

                if ($is_ajax) {
                    header('Content-Type: application/json');
                    echo json_encode(['status' => 'success', 'redirect' => $target_redirect]);
                    exit;
                }
                header('Location: ' . $target_redirect);
                exit;
            } else {
                $error_message = 'Invalid username or password.';
            }
        } catch (PDOException $e) {
            error_log('Admin login error: ' . $e->getMessage());
            $error_message = 'Login temporarily unavailable. Please try again.';
        }
    }

    if ($is_ajax && !empty($error_message)) {
        header('Content-Type: application/json');
        echo json_encode(['status' => 'error', 'message' => $error_message]);
        exit;
    }
}

$settings = get_settings($db);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login - <?php echo htmlspecialchars($settings['app_name']); ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { font-family: 'Inter', system-ui, sans-serif; }
    </style>
</head>
<body class="bg-slate-100 flex flex-col justify-center min-h-screen px-4 py-8">

    <div class="bg-white border border-slate-200 shadow-xl max-w-sm w-full mx-auto p-6 rounded-2xl">
        <div class="text-center mb-6 border-b border-slate-100 pb-5">
            <div class="w-12 h-12 bg-slate-900 text-white flex items-center justify-center text-xl font-bold mx-auto mb-2 rounded-xl shadow-md">
                <i class="fas fa-user-shield"></i>
            </div>
            <h1 class="text-xs font-black uppercase tracking-widest text-indigo-600 mb-1">Administrative Studio</h1>
            <h2 class="text-lg font-extrabold text-slate-900 tracking-tight"><?php echo htmlspecialchars($settings['app_name']); ?></h2>
            <p class="text-[11px] text-slate-400 mt-0.5">Manage courses, PDFs, quizzes, orders & students</p>
        </div>

        <div id="alert_box" class="<?php echo empty($error_message) ? 'hidden' : ''; ?> mb-4 p-3 bg-red-50 border border-red-200 text-red-700 text-xs font-bold rounded-xl">
            <?php echo htmlspecialchars($error_message); ?>
        </div>

        <form id="admin_login_form" method="POST" action="login.php" class="space-y-4">
            <?php echo csrf_field(); ?>
            <input type="hidden" name="redirect" value="<?php echo htmlspecialchars($target_redirect, ENT_QUOTES, 'UTF-8'); ?>">
            <div>
                <label class="block text-[10px] font-black uppercase tracking-widest text-slate-500 mb-1">Admin Username</label>
                <div class="relative">
                    <span class="absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400 text-xs">
                        <i class="fas fa-user-tie"></i>
                    </span>
                    <input type="text" name="username" required autocomplete="username" class="w-full bg-slate-50 border border-slate-200 pl-9 pr-3 py-2.5 text-sm rounded-xl focus:outline-none focus:border-indigo-600 focus:bg-white transition" placeholder="admin">
                </div>
            </div>

            <div>
                <label class="block text-[10px] font-black uppercase tracking-widest text-slate-500 mb-1">Password</label>
                <div class="relative">
                    <span class="absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400 text-xs">
                        <i class="fas fa-lock"></i>
                    </span>
                    <input type="password" name="password" required autocomplete="current-password" class="w-full bg-slate-50 border border-slate-200 pl-9 pr-3 py-2.5 text-sm rounded-xl focus:outline-none focus:border-indigo-600 focus:bg-white transition" placeholder="••••••••">
                </div>
            </div>

            <button type="submit" class="w-full bg-slate-900 text-white py-3 text-xs font-black uppercase tracking-widest hover:bg-indigo-600 transition-colors rounded-xl shadow-md">
                Enter Admin Studio <i class="fas fa-sign-in-alt ml-1"></i>
            </button>
        </form>

        <div class="text-center mt-5 pt-4 border-t border-slate-100 flex items-center justify-between text-xs">
            <a href="../index.php" class="text-slate-500 hover:text-indigo-600 font-bold">
                <i class="fas fa-arrow-left mr-1"></i> Student App
            </a>
            <span class="text-[10px] text-slate-400">Protected Admin Access</span>
        </div>
    </div>

    <script>
        document.getElementById('admin_login_form').addEventListener('submit', function(e) {
            e.preventDefault();
            const alertBox = document.getElementById('alert_box');
            alertBox.classList.add('hidden');
            const fd = new FormData(this);
            fd.append('ajax', '1');

            fetch('login.php', {
                method: 'POST',
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                body: fd
            })
            .then(r => r.json())
            .then(data => {
                if (data.status === 'success') {
                    window.location.href = data.redirect || 'index.php';
                } else {
                    alertBox.textContent = data.message || 'Login failed.';
                    alertBox.classList.remove('hidden');
                }
            })
            .catch(() => {
                // Fallback to normal submit
                this.submit();
            });
        });
    </script>
</body>
</html>
