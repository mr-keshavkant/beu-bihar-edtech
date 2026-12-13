<?php
// /login.php - High-Tech Glassmorphism Auth: Login, Sign Up (OTP Verified), OTP Login & Google Sign-In (No Guest Mode)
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
$initial_tab = in_array($req_tab, ['login', 'signup', 'otp'], true) ? $req_tab : 'login';

if (isset($_SESSION['user_id']) && !isset($_GET['logout'])) {
    header('Location: ' . $redirect_target);
    exit;
}

$settings = get_settings($db);

// Handle AJAX Auth Requests
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json');

    if (!verify_csrf()) {
        echo json_encode(['status' => 'error', 'message' => 'Session expired. Please refresh the page and try again.']);
        exit;
    }

    $action = $_POST['action'] ?? '';

    // 1. Send Free 6-Digit Real-Time Email OTP (for Login or Sign Up verification)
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
                echo json_encode(['status' => 'error', 'message' => 'This email is already registered. Please use Login or OTP Login instead.']);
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
                    ? "Real-time 6-digit OTP sent to $email! Check your inbox/spam."
                    : ("SMTP / Brevo not configured in Admin Settings yet. Local Setup OTP: " . ($mail_res['demo_otp'] ?? ''))
            ];
            if (($mail_res['mode'] ?? '') === 'demo' && !empty($mail_res['demo_otp'])) {
                $resp['demo_otp'] = $mail_res['demo_otp'];
            }
            echo json_encode($resp);
        } catch (Exception $e) {
            error_log('send_otp error: ' . $e->getMessage());
            echo json_encode(['status' => 'error', 'message' => 'Could not generate OTP. Please try again.']);
        }
        exit;
    }

    // 2. Verify OTP & Complete Login or Sign Up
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
                echo json_encode(['status' => 'error', 'message' => 'OTP expired or not found. Please request a fresh OTP.']);
                exit;
            }

            if ((int)$row['attempts'] >= 5) {
                echo json_encode(['status' => 'error', 'message' => 'Too many wrong attempts. Please request a new OTP.']);
                exit;
            }

            if (!password_verify($otp, $row['code_hash'])) {
                $db->prepare("UPDATE otp_codes SET attempts = attempts + 1 WHERE id = ?")->execute([$row['id']]);
                echo json_encode(['status' => 'error', 'message' => 'Incorrect OTP. Please double check and try again.']);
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

                echo json_encode([
                    'status' => 'success',
                    'message' => 'OTP verified! Welcome back, ' . $user['name'] . '.',
                    'redirect' => $redirect_target
                ]);
                exit;
            }

            // New BEU Student Registration
            $name = trim($_POST['name'] ?? '');
            $phone = trim($_POST['phone'] ?? '');
            $password = $_POST['password'] ?? '';
            $branch = trim($_POST['branch'] ?? 'CSE');
            $semester = max(1, min(8, intval($_POST['semester'] ?? 1)));

            if (empty($name) || strlen(preg_replace('/\D+/', '', $phone)) < 10) {
                echo json_encode(['status' => 'error', 'message' => 'Please enter your Full Name and 10-digit Mobile Number.']);
                exit;
            }
            if (strlen($password) < 6) {
                echo json_encode(['status' => 'error', 'message' => 'Please set a password (min 6 characters).']);
                exit;
            }

            $allowed_branches = ['CSE', 'CE', 'ME', 'EE', 'ECE', 'AI/ML', 'Other'];
            if (!in_array($branch, $allowed_branches, true)) $branch = 'CSE';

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

            echo json_encode([
                'status' => 'success',
                'message' => 'Account verified & created! +50 XP bonus unlocked.',
                'redirect' => $redirect_target
            ]);
        } catch (Exception $e) {
            error_log('verify_otp error: ' . $e->getMessage());
            echo json_encode(['status' => 'error', 'message' => 'Verification failed. Please try again.']);
        }
        exit;
    }

    // 3. Password Login (Email or Mobile Number)
    if ($action === 'login') {
        $identifier = trim($_POST['identifier'] ?? ($_POST['email'] ?? ''));
        $password = $_POST['password'] ?? '';

        if (empty($identifier) || empty($password)) {
            echo json_encode(['status' => 'error', 'message' => 'Please enter your email/phone and password.']);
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

                echo json_encode([
                    'status' => 'success',
                    'message' => 'Welcome back, ' . $user['name'] . '!',
                    'redirect' => $redirect_target
                ]);
            } else {
                echo json_encode(['status' => 'error', 'message' => 'Invalid email/phone or password.']);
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
$google_client_id = trim($settings['google_client_id'] ?? '');
$google_client_secret = trim($settings['google_client_secret'] ?? '');
$has_live_mail = !empty(trim($settings['brevo_api_key'] ?? '')) || (!empty(trim($settings['smtp_user'] ?? '')) && !empty(trim($settings['smtp_pass'] ?? '')));
$auth_error_banner = trim($_GET['auth_error'] ?? '');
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
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Auth • <?php echo htmlspecialchars($settings['app_name'] ?? 'BEU Bihar'); ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <script src="https://cdn.tailwindcss.com"></script>
    <?php if (!empty($google_client_id)): ?>
        <script src="https://accounts.google.com/gsi/client" async defer></script>
    <?php endif; ?>
    <style>
        body {
            font-family: 'Plus Jakarta Sans', system-ui, sans-serif;
            background:
                radial-gradient(circle at 12% 15%, rgba(6, 182, 212, 0.25) 0%, transparent 45%),
                radial-gradient(circle at 86% 20%, rgba(99, 102, 241, 0.28) 0%, transparent 45%),
                radial-gradient(circle at 50% 90%, rgba(139, 92, 246, 0.22) 0%, transparent 50%),
                #06091A;
            color: #f8fafc;
            min-height: 100vh;
        }
        .glass-card {
            background: rgba(13, 19, 38, 0.72);
            backdrop-filter: blur(26px);
            -webkit-backdrop-filter: blur(26px);
            border: 1px solid rgba(255, 255, 255, 0.14);
            box-shadow: 0 24px 60px -15px rgba(0, 0, 0, 0.6), inset 0 1px 0 rgba(255, 255, 255, 0.12);
        }
        .glass-input {
            background: rgba(15, 23, 42, 0.7);
            border: 1px solid rgba(255, 255, 255, 0.14);
            color: #ffffff;
            transition: border-color 0.2s, box-shadow 0.2s;
        }
        .glass-input:focus {
            border-color: rgba(34, 211, 238, 0.7);
            box-shadow: 0 0 0 3px rgba(34, 211, 238, 0.15);
            outline: none;
        }
        .btn-glow {
            background: linear-gradient(135deg, #06b6d4 0%, #4f46e5 55%, #7c3aed 100%);
            color: #ffffff;
            border: 1px solid rgba(255, 255, 255, 0.22);
            box-shadow: 0 10px 28px -8px rgba(56, 189, 248, 0.5);
        }
        .btn-glow:hover { filter: brightness(1.08); }
    </style>
</head>
<body class="flex items-center justify-center p-4 sm:p-6">

    <div class="w-full max-w-md space-y-5">

        <!-- Brand Header -->
        <div class="text-center space-y-2">
            <div class="inline-flex items-center gap-2 px-3.5 py-1 rounded-full bg-white/10 border border-white/15 text-[10px] font-extrabold uppercase tracking-widest text-cyan-300">
                <i class="fas fa-university"></i> Bihar Engineering University • Patna
            </div>
            <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight text-white">
                <?php echo htmlspecialchars($settings['app_name'] ?? 'BEU Bihar'); ?>
            </h1>
            <p class="text-xs text-slate-300 font-medium">
                All 6 BEU Branches • Smart Lectures • PYQ Organizers • Real-Time OTP
            </p>
        </div>

        <!-- Main Glass Auth Card -->
        <div class="glass-card rounded-3xl p-5 sm:p-7 space-y-5">

            <!-- Visible 3-Mode Auth Switcher: Login | Sign Up | OTP Login -->
            <div class="grid grid-cols-3 gap-1.5 p-1 rounded-2xl bg-black/30 border border-white/10">
                <button type="button" id="btn_tab_login" onclick="switchAuthTab('login')"
                        class="py-2.5 rounded-xl text-xs font-extrabold transition <?php echo $initial_tab === 'login' ? 'btn-glow shadow-md' : 'text-slate-300 hover:text-white'; ?>">
                    <i class="fas fa-sign-in-alt mr-1"></i> Login
                </button>
                <button type="button" id="btn_tab_signup" onclick="switchAuthTab('signup')"
                        class="py-2.5 rounded-xl text-xs font-extrabold transition <?php echo $initial_tab === 'signup' ? 'btn-glow shadow-md' : 'text-slate-300 hover:text-white'; ?>">
                    <i class="fas fa-user-plus mr-1"></i> Sign Up
                </button>
                <button type="button" id="btn_tab_otp" onclick="switchAuthTab('otp')"
                        class="py-2.5 rounded-xl text-xs font-extrabold transition <?php echo $initial_tab === 'otp' ? 'btn-glow shadow-md' : 'text-slate-300 hover:text-white'; ?>">
                    <i class="fas fa-shield-alt mr-1"></i> OTP
                </button>
            </div>

            <!-- Status / Alert Banner -->
            <div id="alert_box" class="<?php echo $auth_error_banner !== '' ? '' : 'hidden'; ?> p-3.5 rounded-2xl text-xs font-bold leading-relaxed <?php echo $auth_error_banner !== '' ? 'bg-red-500/20 border border-red-400/35 text-red-200' : ''; ?>">
                <?php echo htmlspecialchars($auth_error_banner); ?>
            </div>

            <!-- 1. LOGIN PANEL (Email/Mobile + Password) -->
            <form id="panel_login" class="<?php echo $initial_tab === 'login' ? '' : 'hidden'; ?> space-y-4">
                <div>
                    <label class="block text-[10px] font-extrabold uppercase tracking-widest text-slate-300 mb-1.5">Email or Mobile Number</label>
                    <input type="text" id="login_identifier" required placeholder="student@beu.ac.in or 9876543210"
                           class="w-full glass-input rounded-2xl px-4 py-3 text-sm">
                </div>
                <div>
                    <label class="block text-[10px] font-extrabold uppercase tracking-widest text-slate-300 mb-1.5">Password</label>
                    <input type="password" id="login_password" required placeholder="Enter your password"
                           class="w-full glass-input rounded-2xl px-4 py-3 text-sm">
                </div>
                <button type="submit" id="btn_login_submit" class="w-full btn-glow py-3.5 rounded-2xl text-xs font-extrabold uppercase tracking-widest shadow-xl">
                    Sign In to Dashboard <i class="fas fa-arrow-right ml-1.5"></i>
                </button>
                <div class="flex items-center justify-between text-[11px] font-bold pt-1">
                    <button type="button" onclick="switchAuthTab('otp')" class="text-cyan-300 hover:underline">Forgot? Login with OTP</button>
                    <button type="button" onclick="switchAuthTab('signup')" class="text-indigo-300 hover:underline">New BEU Student? Sign Up</button>
                </div>
            </form>

            <!-- 2. SIGN UP PANEL (Student Details -> Real-Time Email OTP Verification) -->
            <div id="panel_signup" class="<?php echo $initial_tab === 'signup' ? '' : 'hidden'; ?> space-y-4">
                <form id="form_signup_send_otp" class="space-y-3.5">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-[10px] font-extrabold uppercase tracking-widest text-slate-300 mb-1">Full Name</label>
                            <input type="text" id="su_name" required placeholder="Aditya Kumar" class="w-full glass-input rounded-xl px-3.5 py-2.5 text-xs font-semibold">
                        </div>
                        <div>
                            <label class="block text-[10px] font-extrabold uppercase tracking-widest text-slate-300 mb-1">10-Digit Mobile</label>
                            <input type="tel" id="su_phone" required placeholder="9876543210" class="w-full glass-input rounded-xl px-3.5 py-2.5 text-xs font-semibold">
                        </div>
                    </div>

                    <div>
                        <label class="block text-[10px] font-extrabold uppercase tracking-widest text-slate-300 mb-1">Email Address (for OTP Verification)</label>
                        <input type="email" id="su_email" required placeholder="student@gmail.com" class="w-full glass-input rounded-xl px-3.5 py-2.5 text-xs font-semibold">
                    </div>

                    <div>
                        <label class="block text-[10px] font-extrabold uppercase tracking-widest text-slate-300 mb-1.5">BEU Branch</label>
                        <input type="hidden" id="su_branch" value="CSE">
                        <div class="grid grid-cols-3 gap-1.5">
                            <?php foreach (['CSE', 'CE', 'ME', 'EE', 'ECE', 'AI/ML'] as $idx => $br): ?>
                                <button type="button" onclick="selectBranch('<?php echo $br; ?>', this)"
                                        class="su-branch-chip py-2 rounded-xl text-[11px] font-extrabold border transition <?php echo $idx === 0 ? 'bg-cyan-500/25 border-cyan-400 text-cyan-200' : 'bg-white/5 border-white/10 text-slate-300 hover:bg-white/10'; ?>">
                                    <?php echo $br; ?>
                                </button>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-[10px] font-extrabold uppercase tracking-widest text-slate-300 mb-1">Semester</label>
                            <select id="su_semester" class="w-full glass-input rounded-xl px-3 py-2.5 text-xs font-bold">
                                <?php for ($s = 1; $s <= 8; $s++): ?>
                                    <option value="<?php echo $s; ?>">Semester <?php echo $s; ?></option>
                                <?php endfor; ?>
                            </select>
                        </div>
                        <div>
                            <label class="block text-[10px] font-extrabold uppercase tracking-widest text-slate-300 mb-1">Create Password</label>
                            <input type="password" id="su_password" required minlength="6" placeholder="Min 6 chars" class="w-full glass-input rounded-xl px-3.5 py-2.5 text-xs font-semibold">
                        </div>
                    </div>

                    <button type="submit" id="btn_su_send_otp" class="w-full btn-glow py-3.5 rounded-2xl text-xs font-extrabold uppercase tracking-widest shadow-xl">
                        Send Real-Time OTP &amp; Verify <i class="fas fa-paper-plane ml-1.5"></i>
                    </button>
                </form>

                <form id="form_signup_verify_otp" class="hidden space-y-4">
                    <div class="p-3 rounded-2xl bg-cyan-500/15 border border-cyan-400/30 flex items-center justify-between text-xs">
                        <span>OTP sent to <strong id="su_email_label" class="text-cyan-200"></strong></span>
                        <button type="button" onclick="resetSignupStep()" class="text-cyan-300 font-bold underline">Edit</button>
                    </div>
                    <div>
                        <label class="block text-[10px] font-extrabold uppercase tracking-widest text-slate-300 mb-1.5">Enter 6-Digit Email OTP</label>
                        <input type="text" id="su_otp_code" maxlength="6" inputmode="numeric" pattern="\d{6}" required placeholder="••••••"
                               class="w-full glass-input rounded-2xl px-4 py-3 text-center text-xl font-black tracking-[0.45em]">
                    </div>
                    <button type="submit" id="btn_su_verify" class="w-full btn-glow py-3.5 rounded-2xl text-xs font-extrabold uppercase tracking-widest">
                        Verify OTP &amp; Create Account <i class="fas fa-check-circle ml-1"></i>
                    </button>
                </form>
            </div>

            <!-- 3. OTP LOGIN PANEL (Passwordless Quick Login via Email OTP) -->
            <div id="panel_otp" class="<?php echo $initial_tab === 'otp' ? '' : 'hidden'; ?> space-y-4">
                <form id="form_otp_send" class="space-y-3.5">
                    <div>
                        <label class="block text-[10px] font-extrabold uppercase tracking-widest text-slate-300 mb-1.5">Registered Student Email</label>
                        <input type="email" id="otp_email" required placeholder="student@gmail.com" class="w-full glass-input rounded-2xl px-4 py-3 text-sm">
                    </div>
                    <button type="submit" id="btn_otp_send" class="w-full btn-glow py-3.5 rounded-2xl text-xs font-extrabold uppercase tracking-widest">
                        Send Instant Login OTP <i class="fas fa-bolt ml-1"></i>
                    </button>
                </form>

                <form id="form_otp_verify" class="hidden space-y-3.5">
                    <div class="p-3 rounded-2xl bg-cyan-500/15 border border-cyan-400/30 flex items-center justify-between text-xs">
                        <span>Verifying <strong id="otp_email_label" class="text-cyan-200"></strong></span>
                        <button type="button" onclick="resetOtpLoginStep()" class="text-cyan-300 font-bold underline">Change Email</button>
                    </div>
                    <div>
                        <label class="block text-[10px] font-extrabold uppercase tracking-widest text-slate-300 mb-1.5">6-Digit OTP</label>
                        <input type="text" id="otp_code_input" maxlength="6" inputmode="numeric" pattern="\d{6}" required placeholder="••••••"
                               class="w-full glass-input rounded-2xl px-4 py-3 text-center text-xl font-black tracking-[0.45em]">
                    </div>
                    <div id="otp_new_user_extra" class="hidden space-y-2.5 p-3 rounded-2xl bg-white/5 border border-white/10">
                        <p class="text-[11px] font-bold text-amber-300">New email detected! Complete profile to register:</p>
                        <input type="text" id="otp_new_name" placeholder="Full Name" class="w-full glass-input rounded-xl px-3 py-2 text-xs">
                        <input type="tel" id="otp_new_phone" placeholder="10-Digit Mobile Number" class="w-full glass-input rounded-xl px-3 py-2 text-xs">
                        <input type="password" id="otp_new_pass" placeholder="Set Password (min 6 chars)" class="w-full glass-input rounded-xl px-3 py-2 text-xs">
                    </div>
                    <button type="submit" id="btn_otp_verify" class="w-full btn-glow py-3.5 rounded-2xl text-xs font-extrabold uppercase tracking-widest">
                        Verify &amp; Sign In <i class="fas fa-check-circle ml-1"></i>
                    </button>
                </form>

                <p class="text-[10px] text-center <?php echo $has_live_mail ? 'text-emerald-300' : 'text-amber-300'; ?> font-semibold">
                    <i class="fas <?php echo $has_live_mail ? 'fa-check-circle' : 'fa-info-circle'; ?> mr-1"></i>
                    <?php echo $has_live_mail ? 'Real-Time Email OTP Provider Active' : 'Local Demo Fallback active until Brevo/Gmail is configured in Admin Settings'; ?>
                </p>
            </div>

            <!-- Divider -->
            <div class="flex items-center gap-3">
                <div class="h-px flex-1 bg-white/15"></div>
                <span class="text-[10px] font-extrabold uppercase tracking-widest text-slate-400">Or Instant Auth</span>
                <div class="h-px flex-1 bg-white/15"></div>
            </div>

            <!-- Prominent Continue with Google Section (Always Visible!) -->
            <div class="space-y-2.5">
                <?php if (!empty($google_client_id)): ?>
                    <div id="g_id_onload"
                         data-client_id="<?php echo htmlspecialchars($google_client_id); ?>"
                         data-context="signin"
                         data-ux_mode="popup"
                         data-callback="handleGoogleCredentialResponse"
                         data-auto_prompt="false">
                    </div>
                    <div class="flex justify-center">
                        <div class="g_id_signin" data-type="standard" data-shape="pill" data-theme="filled_black" data-text="continue_with" data-size="large" data-width="340"></div>
                    </div>
                <?php endif; ?>

                <?php if (!empty($google_client_id) && !empty($google_client_secret)): ?>
                    <a href="api/google_oauth_callback.php?start=1&redirect=<?php echo urlencode($redirect_target); ?>"
                       class="w-full py-3 rounded-2xl bg-white text-slate-900 hover:bg-slate-100 font-extrabold text-xs flex items-center justify-center gap-2.5 shadow-lg transition">
                        <img src="https://www.gstatic.com/firebasejs/ui/2.0.0/images/auth/google.svg" alt="" class="w-4 h-4">
                        <span>Continue with Google Account</span>
                    </a>
                <?php elseif (empty($google_client_id)): ?>
                    <button type="button" onclick="showGoogleSetupInfo()"
                            class="w-full py-3 rounded-2xl bg-white/95 text-slate-900 hover:bg-white font-extrabold text-xs flex items-center justify-center gap-2.5 shadow-lg transition">
                        <img src="https://www.gstatic.com/firebasejs/ui/2.0.0/images/auth/google.svg" alt="" class="w-4 h-4">
                        <span>Continue with Google Account</span>
                    </button>
                <?php endif; ?>
            </div>
        </div>

        <!-- Legal Links (No Guest Mode) -->
        <div class="text-center text-[11px] font-semibold text-slate-400 space-x-3">
            <a href="privacy.php" class="hover:text-cyan-300">Privacy Policy</a>
            <span>•</span>
            <a href="terms.php" class="hover:text-cyan-300">Terms</a>
            <span>•</span>
            <a href="admin/login.php" class="hover:text-cyan-300">Admin Studio</a>
        </div>
    </div>

<script>
const CSRF_TOKEN = <?php echo json_encode($csrf); ?>;
const REDIRECT_TARGET = <?php echo json_encode($redirect_target); ?>;

function showAuthAlert(msg, isSuccess = false) {
    const box = document.getElementById('alert_box');
    box.className = 'p-3.5 rounded-2xl text-xs font-bold leading-relaxed ' + (
        isSuccess
            ? 'bg-emerald-500/20 border border-emerald-400/35 text-emerald-200'
            : 'bg-red-500/20 border border-red-400/35 text-red-200'
    );
    box.textContent = msg;
    box.classList.remove('hidden');
}

function hideAuthAlert() {
    document.getElementById('alert_box').classList.add('hidden');
}

function switchAuthTab(tab) {
    hideAuthAlert();
    ['login', 'signup', 'otp'].forEach(t => {
        document.getElementById('panel_' + t).classList.toggle('hidden', t !== tab);
        const btn = document.getElementById('btn_tab_' + t);
        if (t === tab) {
            btn.className = 'py-2.5 rounded-xl text-xs font-extrabold transition btn-glow shadow-md';
        } else {
            btn.className = 'py-2.5 rounded-xl text-xs font-extrabold transition text-slate-300 hover:text-white';
        }
    });
}

function selectBranch(branch, btn) {
    document.getElementById('su_branch').value = branch;
    document.querySelectorAll('.su-branch-chip').forEach(el => {
        el.className = 'su-branch-chip py-2 rounded-xl text-[11px] font-extrabold border transition bg-white/5 border-white/10 text-slate-300 hover:bg-white/10';
    });
    btn.className = 'su-branch-chip py-2 rounded-xl text-[11px] font-extrabold border transition bg-cyan-500/25 border-cyan-400 text-cyan-200';
}

function showGoogleSetupInfo() {
    showAuthAlert('To activate 1-Tap Google Sign-In, open Admin Studio -> Settings and enter your free Google Cloud OAuth Client ID (+ Client Secret for mobile WebView redirect).', false);
}

// 1. Password Login Submit
document.getElementById('panel_login').addEventListener('submit', async (e) => {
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
            setTimeout(() => { window.location.href = data.redirect || REDIRECT_TARGET; }, 500);
        } else {
            showAuthAlert(data.message || 'Login failed.');
            btn.disabled = false;
        }
    } catch {
        showAuthAlert('Network error. Please retry.');
        btn.disabled = false;
    }
});

// 2. Sign Up Step 1: Send Real-Time OTP
document.getElementById('form_signup_send_otp').addEventListener('submit', async (e) => {
    e.preventDefault();
    const btn = document.getElementById('btn_su_send_otp');
    btn.disabled = true;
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
    }
});

function resetSignupStep() {
    document.getElementById('form_signup_verify_otp').classList.add('hidden');
    document.getElementById('form_signup_send_otp').classList.remove('hidden');
    hideAuthAlert();
}

// 2b. Sign Up Step 2: Verify OTP & Create Account
document.getElementById('form_signup_verify_otp').addEventListener('submit', async (e) => {
    e.preventDefault();
    const btn = document.getElementById('btn_su_verify');
    btn.disabled = true;
    const fd = new FormData();
    fd.append('csrf_token', CSRF_TOKEN);
    fd.append('action', 'verify_otp');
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
            setTimeout(() => { window.location.href = data.redirect || REDIRECT_TARGET; }, 500);
        } else {
            showAuthAlert(data.message || 'OTP verification failed.');
            btn.disabled = false;
        }
    } catch {
        showAuthAlert('Network error during verification.');
        btn.disabled = false;
    }
});

// 3. OTP Login Step 1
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

// 3b. OTP Login Step 2
document.getElementById('form_otp_verify').addEventListener('submit', async (e) => {
    e.preventDefault();
    const btn = document.getElementById('btn_otp_verify');
    btn.disabled = true;
    const fd = new FormData();
    fd.append('csrf_token', CSRF_TOKEN);
    fd.append('action', 'verify_otp');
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
            setTimeout(() => { window.location.href = data.redirect || REDIRECT_TARGET; }, 500);
        } else {
            showAuthAlert(data.message || 'OTP verification failed.');
            btn.disabled = false;
        }
    } catch {
        showAuthAlert('Network error during verification.');
        btn.disabled = false;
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
