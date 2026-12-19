<?php
// /admin/settings.php
require_once __DIR__ . '/common/header.php';

$success_msg = '';
$error_msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $error_msg = 'Security token expired. Please refresh and try again.';
    } else {
        $action = $_POST['action'] ?? 'save_settings';

        if ($action === 'test_razorpay') {
            $rzp_k = trim($settings['razorpay_key'] ?? '');
            $rzp_s = trim($settings['razorpay_secret'] ?? '');
            if ($rzp_k === '' || $rzp_s === '') {
                $error_msg = 'Enter & Save Razorpay Key ID and Key Secret first before testing.';
            } elseif (!function_exists('curl_init')) {
                $error_msg = 'cURL extension is not enabled on this server.';
            } else {
                $ch = curl_init('https://api.razorpay.com/v1/orders?count=1');
                curl_setopt_array($ch, [
                    CURLOPT_RETURNTRANSFER => true,
                    CURLOPT_USERPWD => $rzp_k . ':' . $rzp_s,
                    CURLOPT_CONNECTTIMEOUT => 8,
                    CURLOPT_TIMEOUT => 12,
                    CURLOPT_SSL_VERIFYPEER => true
                ]);
                $res = curl_exec($ch);
                $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
                $cerr = curl_error($ch);
                if ($res === false) {
                    $error_msg = 'Razorpay connection error: ' . ($cerr ?: 'network failure');
                } else {
                    $d = json_decode((string)$res, true);
                    if ($code === 200) {
                        $mode_lbl = stripos($rzp_k, 'rzp_live_') === 0 ? 'LIVE MODE' : 'TEST MODE';
                        $success_msg = "Razorpay API Connected Successfully ({$mode_lbl})!";
                    } else {
                        $error_msg = 'Razorpay Error (HTTP ' . $code . '): ' . ($d['error']['description'] ?? 'Invalid Razorpay Key ID or Secret.');
                    }
                }
            }
        } elseif ($action === 'send_test_otp') {
            require_once __DIR__ . '/../common/mailer.php';
            $test_email = trim($_POST['test_email'] ?? '');
            if (!filter_var($test_email, FILTER_VALIDATE_EMAIL)) {
                $error_msg = 'Please enter a valid recipient email for OTP test.';
            } else {
                $test_res = send_otp_email($settings, $test_email, '123456');
                if (!empty($test_res['sent'])) {
                    $success_msg = 'Success (' . strtoupper($test_res['mode']) . '): Test OTP sent to ' . htmlspecialchars($test_email) . '!';
                } elseif (($test_res['mode'] ?? '') === 'demo') {
                    $error_msg = 'No live email credentials saved yet (currently in Demo fallback). Enter a free Brevo API Key or Gmail App Password first and click Save Settings.';
                } else {
                    $error_msg = $test_res['message'] ?? 'Failed to send test OTP.';
                }
            }
        } elseif ($action === 'change_password') {
            $current_pw = $_POST['current_password'] ?? '';
            $new_pw = $_POST['new_password'] ?? '';
            $confirm_pw = $_POST['confirm_password'] ?? '';

            $stmt_adm = $db->prepare("SELECT * FROM admin WHERE id = ?");
            $stmt_adm->execute([$_SESSION['admin_id']]);
            $adm = $stmt_adm->fetch();

            if (!$adm || !password_verify($current_pw, $adm['password'])) {
                $error_msg = 'Current admin password is incorrect.';
            } elseif (strlen($new_pw) < 6) {
                $error_msg = 'New password must be at least 6 characters.';
            } elseif ($new_pw !== $confirm_pw) {
                $error_msg = 'New password and confirmation do not match.';
            } else {
                $upd_pw = $db->prepare("UPDATE admin SET password = ? WHERE id = ?");
                $upd_pw->execute([password_hash($new_pw, PASSWORD_DEFAULT), $_SESSION['admin_id']]);
                $success_msg = 'Admin password updated successfully!';
            }
        } else {
            $app_name_post = trim($_POST['app_name'] ?? '');
            $support_email_post = trim($_POST['support_email'] ?? '');
            $support_phone_post = trim($_POST['support_phone'] ?? '');
            $payment_mode_post = trim($_POST['payment_mode'] ?? 'sandbox');
            $razorpay_key_post = trim($_POST['razorpay_key'] ?? '');
            $razorpay_secret_post = trim($_POST['razorpay_secret'] ?? '');
            $upi_id_post = trim($_POST['upi_id'] ?? '');
            $google_client_id_post = trim($_POST['google_client_id'] ?? '');
            $google_client_secret_post = trim($_POST['google_client_secret'] ?? '');
            $brevo_api_key_post = trim($_POST['brevo_api_key'] ?? '');
            $smtp_host_post = trim($_POST['smtp_host'] ?? 'smtp.gmail.com');
            $smtp_port_post = max(1, intval($_POST['smtp_port'] ?? 587));
            $smtp_user_post = trim($_POST['smtp_user'] ?? '');
            $smtp_pass_post = trim($_POST['smtp_pass'] ?? '');
            if (stripos($smtp_host_post, 'gmail.com') !== false) {
                $smtp_pass_post = preg_replace('/\s+/', '', $smtp_pass_post);
            }
            $smtp_from_name_post = trim($_POST['smtp_from_name'] ?? $app_name_post);
            $telegram_url_post = trim($_POST['telegram_url'] ?? '');
            $whatsapp_url_post = trim($_POST['whatsapp_url'] ?? '');
            $hide_paid_post = !empty($_POST['hide_paid_courses']) ? 1 : 0;
            $maintenance_mode_post = !empty($_POST['maintenance_mode']) ? 1 : 0;
            $app_announcement_post = trim($_POST['app_announcement'] ?? '');
            $play_store_url_post = trim($_POST['play_store_url'] ?? '');
            $tester_group_url_post = trim($_POST['tester_group_url'] ?? '');
            $min_app_version_post = trim($_POST['min_app_version'] ?? '1.0.0') ?: '1.0.0';

            if (!in_array($payment_mode_post, ['sandbox', 'razorpay', 'upi_manual'], true)) {
                $payment_mode_post = 'sandbox';
            }

            if (empty($app_name_post) || empty($support_email_post) || empty($support_phone_post)) {
                $error_msg = 'App Name, Support Email, and Support Phone are mandatory.';
            } elseif ($payment_mode_post === 'razorpay' && ($razorpay_key_post === '' || $razorpay_secret_post === '')) {
                $error_msg = 'Razorpay Mode selected: please enter both Razorpay Key ID (rzp_...) and Razorpay Key Secret.';
            } elseif ($google_client_id_post !== '' && !preg_match('/\.apps\.googleusercontent\.com$/i', $google_client_id_post)) {
                $error_msg = 'Google Client ID must end with .apps.googleusercontent.com (do not paste a website URL here).';
            } elseif ($google_client_secret_post !== '' && preg_match('/^https?:\/\//i', $google_client_secret_post)) {
                $error_msg = 'Google Client Secret must be your OAuth secret token, not a callback URL.';
            } else {
                try {
                    $min_sid = (int)$db->query("SELECT MIN(id) FROM settings")->fetchColumn();
                    if ($min_sid === 0) {
                        $ins = $db->prepare("INSERT INTO settings (app_name, support_email, support_phone, razorpay_key, razorpay_secret, upi_id, payment_mode, google_client_id, google_client_secret, brevo_api_key, smtp_host, smtp_port, smtp_user, smtp_pass, smtp_from_name, telegram_url, whatsapp_url, hide_paid_courses, maintenance_mode, app_announcement, play_store_url, tester_group_url, min_app_version) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                        $ins->execute([$app_name_post, $support_email_post, $support_phone_post, $razorpay_key_post, $razorpay_secret_post, $upi_id_post, $payment_mode_post, $google_client_id_post, $google_client_secret_post, $brevo_api_key_post, $smtp_host_post, $smtp_port_post, $smtp_user_post, $smtp_pass_post, $smtp_from_name_post, $telegram_url_post, $whatsapp_url_post, $hide_paid_post, $maintenance_mode_post, $app_announcement_post, $play_store_url_post, $tester_group_url_post, $min_app_version_post]);
                    } else {
                        $stmt_upd = $db->prepare("
                            UPDATE settings
                            SET app_name = ?, support_email = ?, support_phone = ?, razorpay_key = ?, razorpay_secret = ?, upi_id = ?, payment_mode = ?, google_client_id = ?, google_client_secret = ?, brevo_api_key = ?, smtp_host = ?, smtp_port = ?, smtp_user = ?, smtp_pass = ?, smtp_from_name = ?, telegram_url = ?, whatsapp_url = ?, hide_paid_courses = ?, maintenance_mode = ?, app_announcement = ?, play_store_url = ?, tester_group_url = ?, min_app_version = ?
                            WHERE id = ?
                        ");
                        $stmt_upd->execute([
                            $app_name_post, $support_email_post, $support_phone_post,
                            $razorpay_key_post, $razorpay_secret_post, $upi_id_post, $payment_mode_post,
                            $google_client_id_post, $google_client_secret_post, $brevo_api_key_post, $smtp_host_post, $smtp_port_post, $smtp_user_post, $smtp_pass_post, $smtp_from_name_post, $telegram_url_post, $whatsapp_url_post, $hide_paid_post, $maintenance_mode_post, $app_announcement_post, $play_store_url_post, $tester_group_url_post, $min_app_version_post, $min_sid
                        ]);
                    }

                    // Handle optional logo upload
                    if (isset($_FILES['logo_file']) && $_FILES['logo_file']['error'] === UPLOAD_ERR_OK) {
                        $file_tmp = $_FILES['logo_file']['tmp_name'];
                        $file_ext = strtolower(pathinfo($_FILES['logo_file']['name'], PATHINFO_EXTENSION));
                        $allowed_exts = ['jpg', 'jpeg', 'png', 'webp'];

                        if (!in_array($file_ext, $allowed_exts, true) || !@getimagesize($file_tmp)) {
                            $error_msg = 'Invalid image file for branding logo.';
                        } else {
                            $new_logo_name = 'logo_' . time() . '.' . $file_ext;
                            $upload_path = __DIR__ . '/../uploads/' . $new_logo_name;
                            if (move_uploaded_file($file_tmp, $upload_path)) {
                                if (!empty($settings['logo'])) {
                                    @unlink(__DIR__ . '/../uploads/' . basename($settings['logo']));
                                }
                                $logo_sid = (int)$db->query("SELECT MIN(id) FROM settings")->fetchColumn();
                                if ($logo_sid > 0) {
                                    $db->prepare("UPDATE settings SET logo = ? WHERE id = ?")->execute([$new_logo_name, $logo_sid]);
                                }
                            }
                        }
                    }

                    if (empty($error_msg)) {
                        $success_msg = 'Settings saved successfully!';
                    }
                    $settings = get_settings($db, true);
                    $app_name = $settings['app_name'];
                } catch (Exception $e) {
                    error_log('Settings save error: ' . $e->getMessage());
                    $error_msg = 'Failed to save configuration.';
                }
            }
        }
    }
}
?>

<div id="settings_admin_main" class="p-4 md:p-6 space-y-6 max-w-4xl mx-auto pb-16">
    <div class="flex justify-between items-center">
        <div>
            <h1 class="text-lg font-black uppercase tracking-wider text-slate-900">App & Payment Settings</h1>
            <p class="text-xs text-slate-500">Configure branding, payment gateway, UPI, and admin password</p>
        </div>
        <a href="index.php" class="text-xs font-bold text-slate-500 hover:text-indigo-600 uppercase">
            <i class="fas fa-arrow-left mr-1"></i> Dashboard
        </a>
    </div>

    <?php if (!empty($success_msg)): ?>
        <div class="p-3.5 bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-bold rounded-xl">
            <i class="fas fa-check-circle mr-1"></i> <?php echo htmlspecialchars($success_msg); ?>
        </div>
    <?php endif; ?>

    <?php if (!empty($error_msg)): ?>
        <div class="p-3.5 bg-red-50 border border-red-200 text-red-700 text-xs font-bold rounded-xl">
            <i class="fas fa-exclamation-triangle mr-1"></i> <?php echo htmlspecialchars($error_msg); ?>
        </div>
    <?php endif; ?>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        <div class="lg:col-span-7 bg-white border border-slate-200 rounded-2xl p-6 shadow-sm">
            <form action="" method="POST" enctype="multipart/form-data" class="space-y-4">
                <?php echo csrf_field(); ?>
                <input type="hidden" name="action" value="save_settings">

                <h3 class="text-xs font-black uppercase tracking-widest text-indigo-600 border-b border-slate-100 pb-2">Branding & Support</h3>

                <div>
                    <label class="block text-[10px] font-black uppercase tracking-widest text-slate-500 mb-1">Platform Name</label>
                    <input type="text" name="app_name" required value="<?php echo htmlspecialchars($settings['app_name'] ?? ''); ?>" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2.5 text-xs font-bold">
                </div>

                <div>
                    <label class="block text-[10px] font-black uppercase tracking-widest text-slate-500 mb-1">Platform Logo (Optional)</label>
                    <input type="file" name="logo_file" accept="image/*" class="w-full bg-slate-50 border border-slate-200 rounded-xl text-xs py-2 px-3">
                    <?php if (!empty($settings['logo'])): ?>
                        <div class="mt-2 flex items-center space-x-3 bg-slate-50 p-2.5 rounded-xl border border-slate-100">
                            <img src="../uploads/<?php echo htmlspecialchars($settings['logo']); ?>" class="h-8 object-contain" alt="Current Logo">
                            <span class="text-[10px] font-mono text-slate-400">Active Logo</span>
                        </div>
                    <?php endif; ?>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-[10px] font-black uppercase tracking-widest text-slate-500 mb-1">Support Email</label>
                        <input type="email" name="support_email" required value="<?php echo htmlspecialchars($settings['support_email'] ?? ''); ?>" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2.5 text-xs font-bold">
                    </div>
                    <div>
                        <label class="block text-[10px] font-black uppercase tracking-widest text-slate-500 mb-1">Support Phone</label>
                        <input type="text" name="support_phone" required value="<?php echo htmlspecialchars($settings['support_phone'] ?? ''); ?>" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2.5 text-xs font-bold">
                    </div>
                </div>

                <h3 class="text-xs font-black uppercase tracking-widest text-indigo-600 border-b border-slate-100 pb-2 pt-3">Payment Gateway &amp; Play Store Mode</h3>

                <label class="flex items-center justify-between gap-3 p-3.5 rounded-2xl bg-amber-50 border border-amber-200 cursor-pointer">
                    <div>
                        <p class="text-xs font-black text-amber-900"><i class="fab fa-google-play mr-1 text-emerald-600"></i> Play Store Safe Mode: Hide All Paid Courses &amp; Checkout</p>
                        <p class="text-[11px] text-amber-800">Keep ON during Play Store review (shows Free ₹0 courses, Notes, PYQs, Chat only). Uncheck anytime after approval to unhide paid courses!</p>
                    </div>
                    <input type="checkbox" name="hide_paid_courses" value="1" <?php echo intval($settings['hide_paid_courses'] ?? 1) === 1 ? 'checked' : ''; ?> class="w-5 h-5 accent-indigo-600 shrink-0">
                </label>

                <div>
                    <label class="block text-[10px] font-black uppercase tracking-widest text-slate-500 mb-1">Active Checkout Mode</label>
                    <select name="payment_mode" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2.5 text-xs font-bold">
                        <option value="sandbox" <?php echo ($settings['payment_mode'] ?? '') === 'sandbox' ? 'selected' : ''; ?>>Test / Sandbox Demo Mode</option>
                        <option value="razorpay" <?php echo ($settings['payment_mode'] ?? '') === 'razorpay' ? 'selected' : ''; ?>>Live / Test Razorpay Gateway</option>
                        <option value="upi_manual" <?php echo ($settings['payment_mode'] ?? '') === 'upi_manual' ? 'selected' : ''; ?>>Direct UPI QR + UTR Approval</option>
                    </select>
                </div>

                <div>
                    <label class="block text-[10px] font-black uppercase tracking-widest text-slate-500 mb-1">UPI ID (for Direct UPI Mode)</label>
                    <input type="text" name="upi_id" value="<?php echo htmlspecialchars($settings['upi_id'] ?? ''); ?>" class="w-full bg-slate-50 border border-slate-200 rounded-xl py-2.5 px-3.5 text-xs font-mono" placeholder="yourname@okaxis">
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-[10px] font-black uppercase tracking-widest text-slate-500 mb-1">Razorpay Key ID</label>
                        <input type="text" name="razorpay_key" value="<?php echo htmlspecialchars($settings['razorpay_key'] ?? ''); ?>" class="w-full bg-slate-50 border border-slate-200 rounded-xl py-2.5 px-3 text-xs font-mono" placeholder="rzp_live_...">
                    </div>
                    <div>
                        <label class="block text-[10px] font-black uppercase tracking-widest text-slate-500 mb-1">Razorpay Key Secret</label>
                        <input type="password" name="razorpay_secret" value="<?php echo htmlspecialchars($settings['razorpay_secret'] ?? ''); ?>" class="w-full bg-slate-50 border border-slate-200 rounded-xl py-2.5 px-3 text-xs font-mono" placeholder="••••••••">
                    </div>
                </div>

                <h3 class="text-xs font-black uppercase tracking-widest text-indigo-600 border-b border-slate-100 pb-2 pt-3">Free Auth: Google Sign-In &amp; Real-Time Email OTP</h3>

                <?php
                    $adm_scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https') ? 'https' : 'http';
                    $adm_host = $_SERVER['HTTP_HOST'] ?? 'localhost:3000';
                    $adm_root = rtrim(dirname(dirname($_SERVER['SCRIPT_NAME'] ?? '/admin/settings.php')), '/\\');
                    $origin_url = $adm_scheme . '://' . $adm_host;
                    $callback_url = $origin_url . ($adm_root ? $adm_root : '') . '/api/google_oauth_callback.php';
                    $google_ready = !empty(trim($settings['google_client_id'] ?? ''));
                ?>
                <div class="p-3.5 rounded-xl border <?php echo $google_ready ? 'bg-emerald-50 border-emerald-200' : 'bg-indigo-50/70 border-indigo-200'; ?> space-y-2 text-[11px]">
                    <div class="flex items-center justify-between font-bold">
                        <span class="<?php echo $google_ready ? 'text-emerald-700' : 'text-indigo-800'; ?>">
                            <i class="fab fa-google mr-1"></i>
                            Status: <?php echo $google_ready ? 'Active (Google Auth Ready)' : 'Paste Google Client ID below to activate'; ?>
                        </span>
                        <span class="text-[10px] text-slate-500">100% Free</span>
                    </div>
                    <div class="space-y-1 text-[10px] text-slate-600">
                        <p>Copy these exact URLs into <strong>Google Cloud Console → Credentials → Web OAuth Client</strong>:</p>
                        <div class="flex items-center justify-between bg-white px-2.5 py-1.5 rounded-lg border border-slate-200">
                            <span class="truncate font-mono text-slate-800">Origin: <strong id="copy_origin"><?php echo htmlspecialchars($origin_url); ?></strong></span>
                            <button type="button" onclick="navigator.clipboard?.writeText(document.getElementById('copy_origin').textContent)" class="text-indigo-600 font-bold ml-2 shrink-0">Copy</button>
                        </div>
                        <div class="flex items-center justify-between bg-white px-2.5 py-1.5 rounded-lg border border-slate-200">
                            <span class="truncate font-mono text-slate-800">Redirect URI: <strong id="copy_cb"><?php echo htmlspecialchars($callback_url); ?></strong></span>
                            <button type="button" onclick="navigator.clipboard?.writeText(document.getElementById('copy_cb').textContent)" class="text-indigo-600 font-bold ml-2 shrink-0">Copy</button>
                        </div>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-[10px] font-black uppercase tracking-widest text-slate-500 mb-1">Google OAuth Client ID (Free via Google Cloud)</label>
                        <input type="text" name="google_client_id" value="<?php echo htmlspecialchars($settings['google_client_id'] ?? ''); ?>" class="w-full bg-slate-50 border border-slate-200 rounded-xl py-2.5 px-3 text-xs font-mono" placeholder="123456-xxxx.apps.googleusercontent.com">
                    </div>
                    <div>
                        <label class="block text-[10px] font-black uppercase tracking-widest text-slate-500 mb-1">Google Client Secret (Optional, enables WebView OAuth)</label>
                        <input type="password" name="google_client_secret" value="<?php echo htmlspecialchars($settings['google_client_secret'] ?? ''); ?>" class="w-full bg-slate-50 border border-slate-200 rounded-xl py-2.5 px-3 text-xs font-mono" placeholder="GOCSPX-...">
                    </div>
                </div>

                <div>
                    <label class="block text-[10px] font-black uppercase tracking-widest text-emerald-700 mb-1">Brevo API Key (Recommended Free 300 OTP/day • Works on Cloud &amp; Shared Hosting)</label>
                    <input type="password" name="brevo_api_key" value="<?php echo htmlspecialchars($settings['brevo_api_key'] ?? ''); ?>" class="w-full bg-emerald-50/50 border border-emerald-200 rounded-xl py-2.5 px-3.5 text-xs font-mono" placeholder="xkeysib-...">
                    <p class="text-[10px] text-slate-500 mt-1">Uses HTTPS port 443 so OTP sends even if your free host blocks SMTP ports.</p>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div class="sm:col-span-2">
                        <label class="block text-[10px] font-black uppercase tracking-widest text-slate-500 mb-1">SMTP Host (Fallback / Gmail: smtp.gmail.com)</label>
                        <input type="text" name="smtp_host" value="<?php echo htmlspecialchars($settings['smtp_host'] ?? 'smtp.gmail.com'); ?>" class="w-full bg-slate-50 border border-slate-200 rounded-xl py-2.5 px-3 text-xs font-mono">
                    </div>
                    <div>
                        <label class="block text-[10px] font-black uppercase tracking-widest text-slate-500 mb-1">SMTP Port</label>
                        <input type="number" name="smtp_port" value="<?php echo intval($settings['smtp_port'] ?? 587); ?>" class="w-full bg-slate-50 border border-slate-200 rounded-xl py-2.5 px-3 text-xs font-mono">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-[10px] font-black uppercase tracking-widest text-slate-500 mb-1">SMTP Email (e.g. your@gmail.com)</label>
                        <input type="email" name="smtp_user" value="<?php echo htmlspecialchars($settings['smtp_user'] ?? ''); ?>" class="w-full bg-slate-50 border border-slate-200 rounded-xl py-2.5 px-3 text-xs" placeholder="leave blank for Demo OTP">
                    </div>
                    <div>
                        <label class="block text-[10px] font-black uppercase tracking-widest text-slate-500 mb-1">Gmail App Password</label>
                        <input type="password" name="smtp_pass" value="<?php echo htmlspecialchars($settings['smtp_pass'] ?? ''); ?>" class="w-full bg-slate-50 border border-slate-200 rounded-xl py-2.5 px-3 text-xs font-mono" placeholder="16-char app password">
                    </div>
                </div>
                <input type="hidden" name="smtp_from_name" value="<?php echo htmlspecialchars($settings['app_name'] ?? 'BEU Bihar'); ?>">

                <h3 class="text-xs font-black uppercase tracking-widest text-indigo-600 border-b border-slate-100 pb-2 pt-3">Student Community Links (Telegram &amp; WhatsApp)</h3>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-[10px] font-black uppercase tracking-widest text-slate-500 mb-1">Telegram Channel / Group URL</label>
                        <input type="url" name="telegram_url" value="<?php echo htmlspecialchars($settings['telegram_url'] ?? ''); ?>" class="w-full bg-slate-50 border border-slate-200 rounded-xl py-2.5 px-3 text-xs" placeholder="https://t.me/yourchannel">
                    </div>
                    <div>
                        <label class="block text-[10px] font-black uppercase tracking-widest text-slate-500 mb-1">WhatsApp Community / Group URL</label>
                        <input type="url" name="whatsapp_url" value="<?php echo htmlspecialchars($settings['whatsapp_url'] ?? ''); ?>" class="w-full bg-slate-50 border border-slate-200 rounded-xl py-2.5 px-3 text-xs" placeholder="https://chat.whatsapp.com/...">
                    </div>
                </div>

                <h3 class="text-xs font-black uppercase tracking-widest text-indigo-600 border-b border-slate-100 pb-2 pt-3">App Store, Maintenance &amp; Blogger Live Sync</h3>
                <label class="flex items-center justify-between gap-3 p-3 rounded-2xl bg-rose-50 border border-rose-200 cursor-pointer">
                    <div>
                        <p class="text-xs font-black text-rose-900"><i class="fas fa-tools mr-1"></i> Maintenance Mode</p>
                        <p class="text-[11px] text-rose-800">Broadcasts maintenance flag cleanly via Hub API while you upgrade data.</p>
                    </div>
                    <input type="checkbox" name="maintenance_mode" value="1" <?php echo intval($settings['maintenance_mode'] ?? 0) === 1 ? 'checked' : ''; ?> class="w-5 h-5 accent-rose-600 shrink-0">
                </label>

                <div>
                    <label class="block text-[10px] font-black uppercase tracking-widest text-slate-500 mb-1">Live Global Announcement (Syncs to Blogger Portal &amp; App)</label>
                    <input type="text" name="app_announcement" value="<?php echo htmlspecialchars($settings['app_announcement'] ?? ''); ?>" class="w-full bg-slate-50 border border-slate-200 rounded-xl py-2.5 px-3 text-xs" placeholder="e.g. B.Tech Sem 1-8 Organizers &amp; Live Chat now open for all BEU students!">
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div>
                        <label class="block text-[10px] font-black uppercase tracking-widest text-slate-500 mb-1">Play Store App URL</label>
                        <input type="url" name="play_store_url" value="<?php echo htmlspecialchars($settings['play_store_url'] ?? 'https://play.google.com/store/apps/details?id=in.org.beubihar.app'); ?>" class="w-full bg-slate-50 border border-slate-200 rounded-xl py-2.5 px-3 text-xs">
                    </div>
                    <div>
                        <label class="block text-[10px] font-black uppercase tracking-widest text-slate-500 mb-1">Tester Google Group URL</label>
                        <input type="url" name="tester_group_url" value="<?php echo htmlspecialchars($settings['tester_group_url'] ?? 'https://groups.google.com/g/beu-bihar-testers'); ?>" class="w-full bg-slate-50 border border-slate-200 rounded-xl py-2.5 px-3 text-xs">
                    </div>
                    <div>
                        <label class="block text-[10px] font-black uppercase tracking-widest text-slate-500 mb-1">Min App Version</label>
                        <input type="text" name="min_app_version" value="<?php echo htmlspecialchars($settings['min_app_version'] ?? '1.0.0'); ?>" class="w-full bg-slate-50 border border-slate-200 rounded-xl py-2.5 px-3 text-xs font-mono">
                    </div>
                </div>

                <button type="submit" class="w-full bg-indigo-600 text-white py-3 rounded-xl text-xs font-black uppercase tracking-widest hover:bg-indigo-700 transition shadow-sm">
                    Save Settings <i class="fas fa-save ml-1"></i>
                </button>
            </form>
        </div>

        <!-- Right Column: Test Razorpay + Test OTP + Admin Password -->
        <div class="lg:col-span-5 space-y-6">
            <div class="bg-white border border-slate-200 rounded-2xl p-6 shadow-sm space-y-3">
                <h3 class="text-xs font-black uppercase tracking-widest text-indigo-600 border-b border-slate-100 pb-2">
                    <i class="fas fa-credit-card mr-1"></i> Verify Razorpay API Connection
                </h3>
                <p class="text-[11px] text-slate-500">
                    Active Mode: <strong class="text-slate-800 uppercase"><?php echo htmlspecialchars($settings['payment_mode'] ?? 'sandbox'); ?></strong>
                    <?php if (!empty($settings['razorpay_key'])): ?>
                        &bull; Key: <code class="text-[10px] bg-slate-100 px-1.5 py-0.5 rounded"><?php echo htmlspecialchars(substr($settings['razorpay_key'], 0, 12)); ?>...</code>
                    <?php endif; ?>
                </p>
                <form action="" method="POST">
                    <?php echo csrf_field(); ?>
                    <input type="hidden" name="action" value="test_razorpay">
                    <button type="submit" class="w-full bg-indigo-600 text-white py-2.5 rounded-xl text-xs font-black uppercase tracking-widest hover:bg-indigo-700 transition">
                        Test Razorpay Keys Now
                    </button>
                </form>
            </div>

            <div class="bg-white border border-slate-200 rounded-2xl p-6 shadow-sm">
                <h3 class="text-xs font-black uppercase tracking-widest text-emerald-600 border-b border-slate-100 pb-2 mb-3">
                    <i class="fas fa-paper-plane mr-1"></i> Test Live OTP Delivery
                </h3>
                <p class="text-[11px] text-slate-500 mb-3">Save your Brevo API Key or Gmail App Password on the left, then send a test OTP email to verify real delivery.</p>
                <form action="" method="POST" class="space-y-3">
                    <?php echo csrf_field(); ?>
                    <input type="hidden" name="action" value="send_test_otp">
                    <input type="email" name="test_email" required placeholder="student@gmail.com" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2.5 text-xs font-medium">
                    <button type="submit" class="w-full bg-emerald-600 text-white py-2.5 rounded-xl text-xs font-black uppercase tracking-widest hover:bg-emerald-700 transition">
                        Send Test OTP Email
                    </button>
                </form>
            </div>

            <div class="bg-white border border-slate-200 rounded-2xl p-6 shadow-sm h-fit">
            <h3 class="text-xs font-black uppercase tracking-widest text-red-600 border-b border-slate-100 pb-2 mb-4">
                <i class="fas fa-key mr-1"></i> Change Admin Password
            </h3>
            <form action="" method="POST" class="space-y-3.5">
                <?php echo csrf_field(); ?>
                <input type="hidden" name="action" value="change_password">
                <div>
                    <label class="block text-[10px] font-black uppercase tracking-widest text-slate-500 mb-1">Current Password</label>
                    <input type="password" name="current_password" required class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2.5 text-xs">
                </div>
                <div>
                    <label class="block text-[10px] font-black uppercase tracking-widest text-slate-500 mb-1">New Password (min 6 chars)</label>
                    <input type="password" name="new_password" required minlength="6" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2.5 text-xs">
                </div>
                <div>
                    <label class="block text-[10px] font-black uppercase tracking-widest text-slate-500 mb-1">Confirm New Password</label>
                    <input type="password" name="confirm_password" required minlength="6" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2.5 text-xs">
                </div>
                <button type="submit" class="w-full bg-slate-900 text-white py-3 rounded-xl text-xs font-black uppercase tracking-widest hover:bg-slate-800 transition">
                    Update Password
                </button>
            </form>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/common/bottom.php'; ?>
