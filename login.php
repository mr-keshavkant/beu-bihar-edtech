<?php
// /login.php - Clean Minimalist EdTech Auth (Google Auth + Email/Mobile Login + Email OTP Verification)
require_once __DIR__ . '/common/config.php';
require_once __DIR__ . '/common/mailer.php';

// Handle Logout
if (isset($_GET['logout'])) {
    session_unset();
    session_destroy();
    if (PHP_SAPI !== 'cli') {
        session_start();
        session_regenerate_id(true);
    }
    header('Location: login.php');
    exit;
}

$redirect_target = safe_redirect_path($_GET['redirect'] ?? ($_POST['redirect'] ?? ''), 'index.php');
$req_tab = $_GET['tab'] ?? 'login';
$initial_tab = ($req_tab === 'signup') ? 'signup' : 'login';
$initial_otp_mode = ($req_tab === 'otp');

if (isset($_SESSION['user_id']) && !isset($_GET['logout'])) {
    header('Location: ' . $redirect_target);
    exit;
}

$settings = get_settings($db);

// Handle AJAX Auth Requests
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json');

    if (!verify_csrf()) {
        echo json_encode(['status' => 'error', 'message' => 'Session expired. Please refresh and try again.']);
        exit;
    }

    $action = $_POST['action'] ?? '';

    // 1. Send Free 6-Digit Email OTP (Brevo / Gmail SMTP / Instant Fallback)
    if ($action === 'send_otp') {
        $email = strtolower(trim($_POST['email'] ?? ''));
        $flow = trim($_POST['flow'] ?? 'otp');

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            echo json_encode(['status' => 'error', 'message' => 'Please enter a valid email address.']);
            exit;
        }

        try {
            $chk_u = $db->prepare("SELECT id, name FROM users WHERE LOWER(email) = LOWER(?) LIMIT 1");
            $chk_u->execute([$email]);
            $existing_user = $chk_u->fetch();

            if ($flow === 'signup' && $existing_user) {
                echo json_encode(['status' => 'error', 'message' => 'This email is already registered. Please sign in instead.']);
                exit;
            }

            $db->prepare("DELETE FROM otp_codes WHERE LOWER(email) = LOWER(?)")->execute([$email]);

            $otp = str_pad((string)random_int(0, 999999), 6, '0', STR_PAD_LEFT);
            $code_hash = password_hash($otp, PASSWORD_DEFAULT);
            $expires_at = time() + 600;

            $db->prepare("INSERT INTO otp_codes (email, code_hash, expires_at) VALUES (?, ?, ?)")
                ->execute([$email, $code_hash, $expires_at]);

            $mail_res = send_otp_email($settings, $email, $otp);

            if (($mail_res['mode'] ?? '') === 'error') {
                echo json_encode(['status' => 'error', 'message' => $mail_res['message'] ?? 'Failed to send OTP email.']);
                exit;
            }

            $is_live_sent = !empty($mail_res['sent']);
            $resp = [
                'status' => 'success',
                'is_new_user' => empty($existing_user),
                'mode' => $mail_res['mode'],
                'message' => $is_live_sent
                    ? "Verification code sent to $email."
                    : "Verification code generated for $email."
            ];
            if (($mail_res['mode'] ?? '') === 'demo' && !empty($mail_res['demo_otp'])) {
                $resp['demo_otp'] = $mail_res['demo_otp'];
            }
            echo json_encode($resp);
        } catch (Exception $e) {
            error_log('send_otp error: ' . $e->getMessage());
            echo json_encode(['status' => 'error', 'message' => 'Could not send OTP right now.']);
        }
        exit;
    }

    // 2. Verify Email OTP & Complete Sign In / Registration (Saves Student Data in DB)
    if ($action === 'verify_otp') {
        $email = strtolower(trim($_POST['email'] ?? ''));
        $otp = trim($_POST['otp'] ?? '');

        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || !preg_match('/^\d{6}$/', $otp)) {
            echo json_encode(['status' => 'error', 'message' => 'Enter a valid email and 6-digit OTP code.']);
            exit;
        }

        try {
            $stmt = $db->prepare("SELECT * FROM otp_codes WHERE LOWER(email) = LOWER(?) AND verified = 0 ORDER BY id DESC LIMIT 1");
            $stmt->execute([$email]);
            $row = $stmt->fetch();

            if (!$row || time() > (int)$row['expires_at']) {
                echo json_encode(['status' => 'error', 'message' => 'OTP expired or not found. Please request a new code.']);
                exit;
            }

            if ((int)$row['attempts'] >= 5) {
                echo json_encode(['status' => 'error', 'message' => 'Too many invalid attempts. Request a fresh OTP.']);
                exit;
            }

            if (!password_verify($otp, $row['code_hash'])) {
                $db->prepare("UPDATE otp_codes SET attempts = attempts + 1 WHERE id = ?")->execute([$row['id']]);
                echo json_encode(['status' => 'error', 'message' => 'Incorrect OTP. Please try again.']);
                exit;
            }

            $chk_u = $db->prepare("SELECT * FROM users WHERE LOWER(email) = LOWER(?) LIMIT 1");
            $chk_u->execute([$email]);
            $user = $chk_u->fetch();

            if ($user) {
                $db->prepare("UPDATE otp_codes SET verified = 1 WHERE id = ?")->execute([$row['id']]);
                $db->prepare("UPDATE users SET email_verified = 1 WHERE id = ?")->execute([$user['id']]);

                session_regenerate_id(true);
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['user_name'] = $user['name'];
                $_SESSION['user_email'] = $user['email'];
                $_SESSION['user_phone'] = $user['phone'];
                $_SESSION['user_branch'] = $user['branch'] ?? 'CSE';
                $_SESSION['user_semester'] = (int)($user['semester'] ?? 1);
                session_write_close();

                echo json_encode([
                    'status' => 'success',
                    'message' => 'Welcome back, ' . $user['name'] . '!',
                    'redirect' => $redirect_target
                ]);
                exit;
            }

            // New Student Registration
            $name = trim($_POST['name'] ?? '');
            $phone = trim($_POST['phone'] ?? '');
            $password = $_POST['password'] ?? '';
            $branch = trim($_POST['branch'] ?? '');
            $semester = intval($_POST['semester'] ?? 0);

            if (empty($name) || strlen(preg_replace('/\D+/', '', $phone)) < 10) {
                echo json_encode(['status' => 'error', 'message' => 'Please enter your Full Name and 10-digit Mobile Number.']);
                exit;
            }
            if (strlen($password) < 6) {
                echo json_encode(['status' => 'error', 'message' => 'Please set a password (min 6 characters).']);
                exit;
            }

            $flow = trim($_POST['flow'] ?? 'signup');
            $allowed_branches = ['CSE', 'CE', 'ME', 'EE', 'ECE', 'AI/ML', 'Other'];
            if ($flow === 'signup') {
                if (!in_array($branch, $allowed_branches, true) || $semester < 1 || $semester > 8) {
                    echo json_encode(['status' => 'error', 'message' => 'Please select your BEU Branch and Semester (1–8).']);
                    exit;
                }
            } else {
                if (!in_array($branch, $allowed_branches, true)) $branch = '';
                if ($semester < 1 || $semester > 8) $semester = 0;
            }

            $db->prepare("UPDATE otp_codes SET verified = 1 WHERE id = ?")->execute([$row['id']]);
            $hashed = password_hash($password, PASSWORD_DEFAULT);
            $ins = $db->prepare("INSERT INTO users (name, phone, email, password, branch, semester, xp_points, email_verified) VALUES (?, ?, ?, ?, ?, ?, 50, 1)");
            $ins->execute([$name, $phone, $email, $hashed, $branch, $semester]);
            $new_id = $db->lastInsertId();

            session_regenerate_id(true);
            $_SESSION['user_id'] = $new_id;
            $_SESSION['user_name'] = $name;
            $_SESSION['user_email'] = $email;
            $_SESSION['user_phone'] = $phone;
            $_SESSION['user_branch'] = $branch;
            $_SESSION['user_semester'] = $semester;
            session_write_close();

            echo json_encode([
                'status' => 'success',
                'message' => 'Account verified & created!',
                'redirect' => $redirect_target
            ]);
        } catch (Exception $e) {
            error_log('verify_otp error: ' . $e->getMessage());
            echo json_encode(['status' => 'error', 'message' => 'Verification failed. Please try again.']);
        }
        exit;
    }

    // 3. Password Sign In (Email OR Mobile Number)
    if ($action === 'login') {
        $identifier = trim($_POST['identifier'] ?? ($_POST['email'] ?? ''));
        $password = $_POST['password'] ?? '';

        if (empty($identifier) || empty($password)) {
            echo json_encode(['status' => 'error', 'message' => 'Enter your email or mobile number and password.']);
            exit;
        }

        try {
            $clean_digits = preg_replace('/\D+/', '', $identifier);
            $stmt = $db->prepare("SELECT * FROM users WHERE LOWER(email) = LOWER(?) OR phone = ? OR REPLACE(REPLACE(REPLACE(phone, ' ', ''), '-', ''), '+', '') = ? LIMIT 1");
            $stmt->execute([$identifier, $identifier, $clean_digits ?: '__none__']);
            $user = $stmt->fetch();

            if ($user && password_verify($password, $user['password'])) {
                session_regenerate_id(true);
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['user_name'] = $user['name'];
                $_SESSION['user_email'] = $user['email'];
                $_SESSION['user_phone'] = $user['phone'];
                $_SESSION['user_branch'] = $user['branch'] ?? 'CSE';
                $_SESSION['user_semester'] = (int)($user['semester'] ?? 1);
                session_write_close();

                echo json_encode([
                    'status' => 'success',
                    'message' => 'Signed in successfully!',
                    'redirect' => $redirect_target
                ]);
            } else {
                echo json_encode(['status' => 'error', 'message' => 'Invalid email/mobile or password.']);
            }
        } catch (PDOException $e) {
            error_log('Login error: ' . $e->getMessage());
            echo json_encode(['status' => 'error', 'message' => 'Unable to sign in right now.']);
        }
        exit;
    }

    echo json_encode(['status' => 'error', 'message' => 'Invalid action.']);
    exit;
}

$csrf = csrf_token();
$app_name = $settings['app_name'] ?? 'BEU Bihar';
$google_client_id = trim($settings['google_client_id'] ?? '');
$google_client_secret = trim($settings['google_client_secret'] ?? '');
$is_valid_google_cid = ($google_client_id !== '' && (bool)preg_match('/\.apps\.googleusercontent\.com$/i', $google_client_id));
$has_google_oauth = ($is_valid_google_cid && $google_client_secret !== '' && !preg_match('/^https?:\/\//i', $google_client_secret));
$has_google_gsi = $is_valid_google_cid;
$auth_error_banner = trim($_GET['auth_error'] ?? '');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <script>
        if (localStorage.getItem('dark_mode') === 'enabled') {
            document.documentElement.classList.add('dark');
        }
    </script>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign In • <?php echo htmlspecialchars($app_name); ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <script src="https://cdn.tailwindcss.com"></script>
    <script>tailwind.config = { darkMode: 'class' };</script>
    <?php if ($has_google_gsi && !$has_google_oauth): ?>
        <script src="https://accounts.google.com/gsi/client" async defer></script>
    <?php endif; ?>
    <style>
        html, body {
            font-family: 'Plus Jakarta Sans', system-ui, sans-serif;
            background:
                radial-gradient(circle at 12% 12%, rgba(14, 165, 233, 0.16) 0%, transparent 45%),
                radial-gradient(circle at 88% 18%, rgba(99, 102, 241, 0.16) 0%, transparent 46%),
                linear-gradient(155deg, #f8faff 0%, #eef4ff 60%, #f5f3ff 100%);
            color: #0f172a;
            min-height: 100vh;
            overflow-x: clip;
        }
        html.dark, html.dark body {
            background:
                radial-gradient(circle at 15% 15%, rgba(6, 182, 212, 0.18) 0%, transparent 45%),
                radial-gradient(circle at 85% 20%, rgba(99, 102, 241, 0.22) 0%, transparent 45%),
                #06091A;
            color: #f8fafc;
        }
        .auth-card {
            background: rgba(255, 255, 255, 0.90);
            backdrop-filter: blur(24px);
            -webkit-backdrop-filter: blur(24px);
            border: 1px solid rgba(148, 163, 184, 0.28);
            box-shadow: 0 24px 55px -16px rgba(15, 23, 42, 0.14);
        }
        html.dark .auth-card {
            background: rgba(13, 19, 38, 0.80);
            border-color: rgba(255, 255, 255, 0.12);
            box-shadow: 0 24px 60px -15px rgba(0, 0, 0, 0.55);
        }
        .auth-input {
            background: rgba(255, 255, 255, 0.96);
            border: 1px solid rgba(148, 163, 184, 0.45);
            color: #0f172a;
            transition: border-color 0.2s, box-shadow 0.2s;
        }
        html.dark .auth-input {
            background: rgba(15, 23, 42, 0.75);
            border-color: rgba(255, 255, 255, 0.14);
            color: #ffffff;
        }
        .auth-input:focus {
            border-color: #4f46e5;
            box-shadow: 0 0 0 3px rgba(79, 70, 229, 0.14);
            outline: none;
        }
        html.dark .auth-input:focus {
            border-color: rgba(34, 211, 238, 0.75);
            box-shadow: 0 0 0 3px rgba(34, 211, 238, 0.14);
            outline: none;
        }
        .btn-primary {
            background: linear-gradient(135deg, #0284c7 0%, #4f46e5 100%);
            color: #ffffff;
            transition: filter 0.15s, transform 0.1s;
        }
        .btn-primary:hover { filter: brightness(1.06); }
        .btn-primary:active { transform: scale(0.99); }
    </style>
</head>
<body class="flex items-center justify-center p-4 sm:p-6">

    <div class="w-full max-w-[400px] space-y-5">

        <!-- Minimal Clean Brand Header -->
        <div class="text-center space-y-1.5">
            <div class="w-12 h-12 rounded-2xl bg-gradient-to-br from-sky-500 to-indigo-600 text-white font-black text-xl flex items-center justify-center mx-auto shadow-lg shadow-indigo-500/20">
                B
            </div>
            <h1 class="text-xl font-extrabold tracking-tight text-slate-900 dark:text-white">
                <?php echo htmlspecialchars($app_name); ?>
            </h1>
            <p class="text-xs text-slate-500 dark:text-slate-400">
                <?php echo ($redirect_target !== 'index.php')
                    ? 'Sign in to open your requested course, PDF, or syllabus'
                    : 'Sign in to access courses, syllabus &amp; notes'; ?>
            </p>
        </div>

        <!-- Clean Single Auth Card -->
        <div class="auth-card rounded-3xl p-5 sm:p-6 space-y-4">

            <!-- Clean Single Google Sign-In CTA -->
            <?php if ($has_google_oauth): ?>
                <a href="api/google_oauth_callback.php?start=1&amp;redirect=<?php echo urlencode($redirect_target); ?>"
                   class="w-full py-3 rounded-2xl bg-white hover:bg-slate-50 border border-slate-200 dark:border-transparent text-slate-900 font-bold text-xs flex items-center justify-center gap-2.5 shadow-sm transition">
                    <img src="https://www.gstatic.com/firebasejs/ui/2.0.0/images/auth/google.svg" alt="" class="w-4 h-4">
                    <span>Continue with Google</span>
                </a>
            <?php elseif ($has_google_gsi): ?>
                <div id="g_id_onload"
                     data-client_id="<?php echo htmlspecialchars($google_client_id); ?>"
                     data-context="signin"
                     data-ux_mode="popup"
                     data-callback="handleGoogleCredentialResponse"
                     data-auto_prompt="false">
                </div>
                <div class="flex justify-center">
                    <div class="g_id_signin" data-type="standard" data-shape="pill" data-theme="outline" data-text="continue_with" data-size="large" data-width="340"></div>
                </div>
            <?php else: ?>
                <button type="button" onclick="showGoogleSetupInfo()"
                        class="w-full py-3 rounded-2xl bg-white hover:bg-slate-50 border border-slate-200 text-slate-900 font-bold text-xs flex items-center justify-center gap-2.5 shadow-sm transition">
                    <img src="https://www.gstatic.com/firebasejs/ui/2.0.0/images/auth/google.svg" alt="" class="w-4 h-4">
                    <span>Continue with Google</span>
                </button>
            <?php endif; ?>

            <div class="flex items-center gap-3">
                <div class="h-px flex-1 bg-slate-200 dark:bg-white/10"></div>
                <span class="text-[11px] font-semibold text-slate-400">or</span>
                <div class="h-px flex-1 bg-slate-200 dark:bg-white/10"></div>
            </div>

            <!-- Simple 2-Mode Switcher: Sign In | Create Account -->
            <div class="grid grid-cols-2 gap-1 p-1 rounded-2xl bg-slate-100 dark:bg-black/30 border border-slate-200/80 dark:border-white/10">
                <button type="button" id="btn_tab_login" onclick="switchAuthTab('login')"
                        class="py-2 rounded-xl text-xs font-bold transition <?php echo $initial_tab === 'login' ? 'bg-white dark:bg-white/15 text-indigo-700 dark:text-white shadow-sm' : 'text-slate-500 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white'; ?>">
                    Sign In
                </button>
                <button type="button" id="btn_tab_signup" onclick="switchAuthTab('signup')"
                        class="py-2 rounded-xl text-xs font-bold transition <?php echo $initial_tab === 'signup' ? 'bg-white dark:bg-white/15 text-indigo-700 dark:text-white shadow-sm' : 'text-slate-500 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white'; ?>">
                    Create Account
                </button>
            </div>

            <!-- Inline Feedback Alert -->
            <div id="alert_box" class="<?php echo $auth_error_banner !== '' ? '' : 'hidden'; ?> p-3 rounded-2xl text-xs font-semibold <?php echo $auth_error_banner !== '' ? 'bg-red-50 dark:bg-red-500/20 border border-red-200 dark:border-red-400/30 text-red-700 dark:text-red-200' : ''; ?>">
                <?php echo htmlspecialchars($auth_error_banner); ?>
            </div>

            <!-- 1. SIGN IN PANEL (Password OR Email OTP inside one clean form) -->
            <div id="panel_login" class="<?php echo $initial_tab === 'login' ? '' : 'hidden'; ?> space-y-3.5">
                <form id="form_password_login" class="<?php echo $initial_otp_mode ? 'hidden' : ''; ?> space-y-3.5">
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-600 dark:text-slate-300 mb-1">Email or Mobile Number</label>
                        <input type="text" id="login_identifier" required placeholder="you@gmail.com or 9876543210"
                               class="w-full auth-input rounded-xl px-3.5 py-2.5 text-sm">
                    </div>
                    <div>
                        <div class="flex items-center justify-between mb-1">
                            <label class="block text-[11px] font-semibold text-slate-600 dark:text-slate-300">Password</label>
                            <button type="button" onclick="toggleSignInMode(true)" class="text-[11px] font-semibold text-indigo-600 dark:text-cyan-300 hover:underline">
                                Use Email OTP instead
                            </button>
                        </div>
                        <input type="password" id="login_password" required placeholder="••••••••"
                               class="w-full auth-input rounded-xl px-3.5 py-2.5 text-sm">
                    </div>
                    <button type="submit" id="btn_login_submit" class="w-full btn-primary py-3 rounded-2xl text-xs font-extrabold uppercase tracking-wider shadow-lg">
                        Sign In
                    </button>
                </form>

                <!-- Email OTP Login Mode -->
                <div id="box_otp_login" class="<?php echo $initial_otp_mode ? '' : 'hidden'; ?> space-y-3.5">
                    <form id="form_otp_send" class="space-y-3.5">
                        <div>
                            <div class="flex items-center justify-between mb-1">
                                <label class="block text-[11px] font-semibold text-slate-600 dark:text-slate-300">Email Address</label>
                                <button type="button" onclick="toggleSignInMode(false)" class="text-[11px] font-semibold text-indigo-600 dark:text-cyan-300 hover:underline">
                                    Use Password instead
                                </button>
                            </div>
                            <input type="email" id="otp_email" required placeholder="you@gmail.com"
                                   class="w-full auth-input rounded-xl px-3.5 py-2.5 text-sm">
                        </div>
                        <button type="submit" id="btn_otp_send" class="w-full btn-primary py-3 rounded-2xl text-xs font-extrabold uppercase tracking-wider shadow-lg">
                            Send Login OTP
                        </button>
                    </form>

                    <form id="form_otp_verify" class="hidden space-y-3">
                        <div class="flex items-center justify-between text-xs text-slate-600 dark:text-slate-300 bg-slate-100 dark:bg-white/5 px-3 py-2 rounded-xl">
                            <span>Code sent to <strong id="otp_email_label" class="text-indigo-700 dark:text-cyan-300"></strong></span>
                            <button type="button" onclick="resetOtpLoginStep()" class="text-indigo-600 dark:text-cyan-300 underline font-semibold">Edit</button>
                        </div>
                        <input type="text" id="otp_code_input" maxlength="6" inputmode="numeric" pattern="\d{6}" required placeholder="6-digit OTP"
                               class="w-full auth-input rounded-xl px-4 py-2.5 text-center text-lg font-extrabold tracking-[0.4em]">
                        <div id="otp_new_user_extra" class="hidden space-y-2.5">
                            <input type="text" id="otp_new_name" placeholder="Full Name" class="w-full auth-input rounded-xl px-3.5 py-2 text-xs">
                            <input type="tel" id="otp_new_phone" placeholder="10-Digit Mobile Number" class="w-full auth-input rounded-xl px-3.5 py-2 text-xs">
                            <input type="password" id="otp_new_pass" placeholder="Set Password (min 6 chars)" class="w-full auth-input rounded-xl px-3.5 py-2 text-xs">
                        </div>
                        <button type="submit" id="btn_otp_verify" class="w-full btn-primary py-3 rounded-2xl text-xs font-extrabold uppercase tracking-wider">
                            Verify &amp; Continue
                        </button>
                    </form>
                </div>
            </div>

            <!-- 2. CREATE ACCOUNT PANEL (Clean & Saves Student Profile Data) -->
            <div id="panel_signup" class="<?php echo $initial_tab === 'signup' ? '' : 'hidden'; ?> space-y-3.5">
                <form id="form_signup_send_otp" class="space-y-3">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                        <input type="text" id="su_name" required placeholder="Full Name" class="w-full auth-input rounded-xl px-3.5 py-2.5 text-xs">
                        <input type="tel" id="su_phone" required placeholder="Mobile Number" class="w-full auth-input rounded-xl px-3.5 py-2.5 text-xs">
                    </div>
                    <input type="email" id="su_email" required placeholder="Email Address (Gmail for OTP)" class="w-full auth-input rounded-xl px-3.5 py-2.5 text-xs">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                        <select id="su_branch" required class="w-full auth-input rounded-xl px-3 py-2.5 text-xs font-semibold">
                            <option value="" selected disabled>Select BEU Branch...</option>
                            <?php foreach (['CSE', 'CE', 'ME', 'EE', 'ECE', 'AI/ML', 'Other'] as $br): ?>
                                <option value="<?php echo $br; ?>"><?php echo $br; ?> Branch</option>
                            <?php endforeach; ?>
                        </select>
                        <select id="su_semester" required class="w-full auth-input rounded-xl px-3 py-2.5 text-xs font-semibold">
                            <option value="" selected disabled>Select Semester...</option>
                            <?php for ($s = 1; $s <= 8; $s++): ?>
                                <option value="<?php echo $s; ?>">Semester <?php echo $s; ?></option>
                            <?php endfor; ?>
                        </select>
                    </div>
                    <input type="password" id="su_password" required minlength="6" placeholder="Create Password (min 6 chars)" class="w-full auth-input rounded-xl px-3.5 py-2.5 text-xs">
                    <button type="submit" id="btn_su_send_otp" class="w-full btn-primary py-3 rounded-2xl text-xs font-extrabold uppercase tracking-wider shadow-lg">
                        Continue &amp; Verify Email
                    </button>
                </form>

                <form id="form_signup_verify_otp" class="hidden space-y-3">
                    <div class="flex items-center justify-between text-xs text-slate-600 dark:text-slate-300 bg-slate-100 dark:bg-white/5 px-3 py-2 rounded-xl">
                        <span>Verify <strong id="su_email_label" class="text-indigo-700 dark:text-cyan-300"></strong></span>
                        <button type="button" onclick="resetSignupStep()" class="text-indigo-600 dark:text-cyan-300 underline font-semibold">Edit</button>
                    </div>
                    <input type="text" id="su_otp_code" maxlength="6" inputmode="numeric" pattern="\d{6}" required placeholder="Enter 6-digit OTP"
                           class="w-full auth-input rounded-xl px-4 py-2.5 text-center text-lg font-extrabold tracking-[0.4em]">
                    <button type="submit" id="btn_su_verify" class="w-full btn-primary py-3 rounded-2xl text-xs font-extrabold uppercase tracking-wider">
                        Verify &amp; Create Account
                    </button>
                </form>
            </div>
        </div>

        <div class="text-center text-[11px] text-slate-500 space-x-3">
            <a href="privacy.php" class="hover:text-slate-300">Privacy</a>
            <span>•</span>
            <a href="terms.php" class="hover:text-slate-300">Terms</a>
        </div>
    </div>

<script>
const CSRF_TOKEN = <?php echo json_encode($csrf); ?>;
const REDIRECT_TARGET = <?php echo json_encode($redirect_target); ?>;

function showAuthAlert(msg, isSuccess = false) {
    const box = document.getElementById('alert_box');
    box.className = 'p-3 rounded-2xl text-xs font-semibold ' + (
        isSuccess
            ? 'bg-emerald-50 dark:bg-emerald-500/20 border border-emerald-200 dark:border-emerald-400/30 text-emerald-800 dark:text-emerald-200'
            : 'bg-red-50 dark:bg-red-500/20 border border-red-200 dark:border-red-400/30 text-red-700 dark:text-red-200'
    );
    box.textContent = msg;
    box.classList.remove('hidden');
}

function hideAuthAlert() {
    document.getElementById('alert_box').classList.add('hidden');
}

function switchAuthTab(tab) {
    hideAuthAlert();
    const isLogin = (tab === 'login' || tab === 'otp');
    document.getElementById('panel_login').classList.toggle('hidden', !isLogin);
    document.getElementById('panel_signup').classList.toggle('hidden', isLogin);

    document.getElementById('btn_tab_login').className = 'py-2 rounded-xl text-xs font-bold transition ' + (isLogin ? 'bg-white dark:bg-white/15 text-indigo-700 dark:text-white shadow-sm' : 'text-slate-500 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white');
    document.getElementById('btn_tab_signup').className = 'py-2 rounded-xl text-xs font-bold transition ' + (!isLogin ? 'bg-white dark:bg-white/15 text-indigo-700 dark:text-white shadow-sm' : 'text-slate-500 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white');

    if (tab === 'otp') {
        toggleSignInMode(true);
    }
}

function toggleSignInMode(useOtp) {
    hideAuthAlert();
    document.getElementById('form_password_login').classList.toggle('hidden', useOtp);
    document.getElementById('box_otp_login').classList.toggle('hidden', !useOtp);
}

function showGoogleSetupInfo() {
    showAuthAlert('Google Sign-In key is not connected yet. Add free Google OAuth Client ID in Admin Settings or sign in with Email / Mobile.', false);
}

// 1. Password Sign In
document.getElementById('form_password_login').addEventListener('submit', async (e) => {
    e.preventDefault();
    const btn = document.getElementById('btn_login_submit');
    btn.disabled = true;
    const fd = new FormData();
    fd.append('csrf_token', CSRF_TOKEN);
    fd.append('action', 'login');
    fd.append('identifier', document.getElementById('login_identifier').value.trim());
    fd.append('password', document.getElementById('login_password').value);
    fd.append('redirect', REDIRECT_TARGET);

    try {
        const res = await fetch('login.php', { method: 'POST', body: fd });
        const data = await res.json();
        if (data.status === 'success') {
            showAuthAlert(data.message, true);
            setTimeout(() => { window.location.href = data.redirect || REDIRECT_TARGET; }, 450);
        } else {
            showAuthAlert(data.message || 'Sign in failed.');
            btn.disabled = false;
        }
    } catch {
        showAuthAlert('Network error. Please retry.');
        btn.disabled = false;
    }
});

// 2. Create Account Step 1: Send OTP
document.getElementById('form_signup_send_otp').addEventListener('submit', async (e) => {
    e.preventDefault();
    if (!document.getElementById('su_branch').value || !document.getElementById('su_semester').value) {
        showAuthAlert('Please choose your BEU Branch and Semester first.');
        return;
    }
    const btn = document.getElementById('btn_su_send_otp');
    const orig = btn.innerHTML;
    btn.disabled = true;
    btn.innerHTML = '<i class="fas fa-circle-notch fa-spin mr-1.5"></i> Sending OTP...';
    const email = document.getElementById('su_email').value.trim();

    const fd = new FormData();
    fd.append('csrf_token', CSRF_TOKEN);
    fd.append('action', 'send_otp');
    fd.append('flow', 'signup');
    fd.append('email', email);

    try {
        const res = await fetch('login.php', { method: 'POST', body: fd });
        const data = await res.json();
        if (data.status === 'success') {
            document.getElementById('su_email_label').textContent = email;
            document.getElementById('form_signup_send_otp').classList.add('hidden');
            document.getElementById('form_signup_verify_otp').classList.remove('hidden');
            if (data.demo_otp) {
                document.getElementById('su_otp_code').value = data.demo_otp;
            }
            showAuthAlert(data.message, true);
        } else {
            showAuthAlert(data.message || 'Could not send OTP.');
        }
    } catch {
        showAuthAlert('Network error while sending OTP.');
    } finally {
        btn.disabled = false;
        btn.innerHTML = orig;
    }
});

function resetSignupStep() {
    document.getElementById('form_signup_verify_otp').classList.add('hidden');
    document.getElementById('form_signup_send_otp').classList.remove('hidden');
    hideAuthAlert();
}

// 2b. Create Account Step 2: Verify OTP & Save
document.getElementById('form_signup_verify_otp').addEventListener('submit', async (e) => {
    e.preventDefault();
    const btn = document.getElementById('btn_su_verify');
    const orig = btn.innerHTML;
    btn.disabled = true;
    btn.innerHTML = '<i class="fas fa-circle-notch fa-spin mr-1.5"></i> Creating Account...';
    const fd = new FormData();
    fd.append('csrf_token', CSRF_TOKEN);
    fd.append('action', 'verify_otp');
    fd.append('flow', 'signup');
    fd.append('email', document.getElementById('su_email').value.trim());
    fd.append('otp', document.getElementById('su_otp_code').value.trim());
    fd.append('name', document.getElementById('su_name').value.trim());
    fd.append('phone', document.getElementById('su_phone').value.trim());
    fd.append('branch', document.getElementById('su_branch').value);
    fd.append('semester', document.getElementById('su_semester').value);
    fd.append('password', document.getElementById('su_password').value);
    fd.append('redirect', REDIRECT_TARGET);

    try {
        const res = await fetch('login.php', { method: 'POST', body: fd });
        const data = await res.json();
        if (data.status === 'success') {
            showAuthAlert(data.message, true);
            window.location.href = data.redirect || REDIRECT_TARGET;
        } else {
            showAuthAlert(data.message || 'OTP verification failed.');
            btn.disabled = false;
            btn.innerHTML = orig;
        }
    } catch {
        showAuthAlert('Network error during verification.');
        btn.disabled = false;
        btn.innerHTML = orig;
    }
});

// 3. Passwordless Email OTP Login Step 1
document.getElementById('form_otp_send').addEventListener('submit', async (e) => {
    e.preventDefault();
    const btn = document.getElementById('btn_otp_send');
    btn.disabled = true;
    const email = document.getElementById('otp_email').value.trim();

    const fd = new FormData();
    fd.append('csrf_token', CSRF_TOKEN);
    fd.append('action', 'send_otp');
    fd.append('flow', 'otp');
    fd.append('email', email);

    try {
        const res = await fetch('login.php', { method: 'POST', body: fd });
        const data = await res.json();
        if (data.status === 'success') {
            document.getElementById('otp_email_label').textContent = email;
            document.getElementById('form_otp_send').classList.add('hidden');
            document.getElementById('form_otp_verify').classList.remove('hidden');
            document.getElementById('otp_new_user_extra').classList.toggle('hidden', !data.is_new_user);
            if (data.demo_otp) {
                document.getElementById('otp_code_input').value = data.demo_otp;
            }
            showAuthAlert(data.message, true);
        } else {
            showAuthAlert(data.message || 'Could not send OTP.');
        }
    } catch {
        showAuthAlert('Network error while sending OTP.');
    } finally {
        btn.disabled = false;
    }
});

function resetOtpLoginStep() {
    document.getElementById('form_otp_verify').classList.add('hidden');
    document.getElementById('form_otp_send').classList.remove('hidden');
    hideAuthAlert();
}

// 3b. Passwordless Email OTP Login Step 2
document.getElementById('form_otp_verify').addEventListener('submit', async (e) => {
    e.preventDefault();
    const btn = document.getElementById('btn_otp_verify');
    const orig = btn.innerHTML;
    btn.disabled = true;
    btn.innerHTML = '<i class="fas fa-circle-notch fa-spin mr-1.5"></i> Verifying...';
    const fd = new FormData();
    fd.append('csrf_token', CSRF_TOKEN);
    fd.append('action', 'verify_otp');
    fd.append('flow', 'otp');
    fd.append('email', document.getElementById('otp_email').value.trim());
    fd.append('otp', document.getElementById('otp_code_input').value.trim());
    fd.append('name', document.getElementById('otp_new_name').value.trim());
    fd.append('phone', document.getElementById('otp_new_phone').value.trim());
    fd.append('password', document.getElementById('otp_new_pass').value);
    fd.append('redirect', REDIRECT_TARGET);

    try {
        const res = await fetch('login.php', { method: 'POST', body: fd });
        const data = await res.json();
        if (data.status === 'success') {
            showAuthAlert(data.message, true);
            window.location.href = data.redirect || REDIRECT_TARGET;
        } else {
            showAuthAlert(data.message || 'OTP verification failed.');
            btn.disabled = false;
            btn.innerHTML = orig;
        }
    } catch {
        showAuthAlert('Network error during verification.');
        btn.disabled = false;
        btn.innerHTML = orig;
    }
});

// 4. Google Identity Services Callback
async function handleGoogleCredentialResponse(response) {
    const fd = new FormData();
    fd.append('csrf_token', CSRF_TOKEN);
    fd.append('credential', response.credential);
    fd.append('redirect', REDIRECT_TARGET);
    try {
        const res = await fetch('api/google_auth.php', { method: 'POST', body: fd });
        const data = await res.json();
        if (data.status === 'success') {
            showAuthAlert(data.message, true);
            window.location.href = data.redirect || REDIRECT_TARGET;
        } else {
            showAuthAlert(data.message || 'Google sign-in failed.');
        }
    } catch {
        showAuthAlert('Network error during Google sign-in.');
    }
}
</script>
</body>
</html>
