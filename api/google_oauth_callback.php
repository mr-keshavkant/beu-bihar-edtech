<?php
// /api/google_oauth_callback.php
// Standard OAuth 2.0 Authorization Code Redirect Flow for Google Sign-In
// Works cleanly inside mobile browsers & Android Capacitor WebViews as well as Desktop!
require_once __DIR__ . '/../common/config.php';

$settings = get_settings($db);
$client_id = trim($settings['google_client_id'] ?? '');
$client_secret = trim($settings['google_client_secret'] ?? '');
$valid_client_id = ($client_id !== '' && (bool)preg_match('/\.apps\.googleusercontent\.com$/i', $client_id));
$valid_client_secret = ($client_secret !== '' && !preg_match('/^https?:\/\//i', $client_secret));

// Build exact callback URL matching Google Cloud Console Authorized Redirect URI
$scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https') ? 'https' : 'http';
$host = $_SERVER['HTTP_HOST'] ?? 'localhost:3000';
$base_path = rtrim(dirname(dirname($_SERVER['SCRIPT_NAME'] ?? '/api/google_oauth_callback.php')), '/\\');
$redirect_uri = $scheme . '://' . $host . ($base_path ? $base_path : '') . '/api/google_oauth_callback.php';

// Step 1: Initiate redirect to Google OAuth consent screen
if (isset($_GET['start'])) {
    if (!$valid_client_id || !$valid_client_secret) {
        header('Location: ../login.php?auth_error=' . urlencode('Google OAuth requires a valid Google Client ID (...apps.googleusercontent.com) and Client Secret in Admin Settings.'));
        exit;
    }
    $state_token = bin2hex(random_bytes(16));
    $_SESSION['google_oauth_state'] = $state_token;
    $_SESSION['google_oauth_after'] = safe_redirect_path($_GET['redirect'] ?? '', 'index.php');
    session_write_close();

    $auth_url = 'https://accounts.google.com/o/oauth2/v2/auth?' . http_build_query([
        'client_id' => $client_id,
        'redirect_uri' => $redirect_uri,
        'response_type' => 'code',
        'scope' => 'openid email profile',
        'state' => $state_token,
        'prompt' => 'select_account'
    ]);
    header('Location: ' . $auth_url);
    exit;
}

// Step 2: Handle callback with ?code=...
$code = trim($_GET['code'] ?? '');
$state = trim($_GET['state'] ?? '');
$oauth_error = trim($_GET['error'] ?? '');

if ($oauth_error !== '') {
    header('Location: ../login.php?auth_error=' . urlencode('Google sign-in cancelled or failed: ' . $oauth_error));
    exit;
}

if ($code === '' || $state === '' || empty($_SESSION['google_oauth_state']) || !hash_equals($_SESSION['google_oauth_state'], $state)) {
    header('Location: ../login.php?auth_error=' . urlencode('Invalid Google OAuth session state. Please try again.'));
    exit;
}
unset($_SESSION['google_oauth_state']);

if ($client_id === '' || $client_secret === '') {
    header('Location: ../login.php?auth_error=' . urlencode('Google OAuth Client Secret is not configured.'));
    exit;
}

// Exchange code for access + ID token
$ch = curl_init('https://oauth2.googleapis.com/token');
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query([
    'code' => $code,
    'client_id' => $client_id,
    'client_secret' => $client_secret,
    'redirect_uri' => $redirect_uri,
    'grant_type' => 'authorization_code'
]));
curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 4);
curl_setopt($ch, CURLOPT_TIMEOUT, 8);
if (defined('CURL_IPRESOLVE_V4')) curl_setopt($ch, CURLOPT_IPRESOLVE, CURL_IPRESOLVE_V4);
curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);
$token_resp = curl_exec($ch);
$token_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);

$token_data = json_decode((string)$token_resp, true);
if ($token_code !== 200 || !is_array($token_data) || empty($token_data['access_token'])) {
    header('Location: ../login.php?auth_error=' . urlencode('Could not exchange Google authorization code. Check Redirect URI in Google Cloud Console.'));
    exit;
}

// Fetch verified user profile
$ch2 = curl_init('https://www.googleapis.com/oauth2/v3/userinfo');
curl_setopt($ch2, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch2, CURLOPT_HTTPHEADER, ['Authorization: Bearer ' . $token_data['access_token']]);
curl_setopt($ch2, CURLOPT_CONNECTTIMEOUT, 4);
curl_setopt($ch2, CURLOPT_TIMEOUT, 8);
if (defined('CURL_IPRESOLVE_V4')) curl_setopt($ch2, CURLOPT_IPRESOLVE, CURL_IPRESOLVE_V4);
curl_setopt($ch2, CURLOPT_SSL_VERIFYPEER, true);
curl_setopt($ch2, CURLOPT_SSL_VERIFYHOST, 2);
$user_resp = curl_exec($ch2);
$user_code = curl_getinfo($ch2, CURLINFO_HTTP_CODE);

$info = json_decode((string)$user_resp, true);
if ($user_code !== 200 || !is_array($info) || empty($info['email']) || empty($info['email_verified'])) {
    header('Location: ../login.php?auth_error=' . urlencode('Google account email is not verified.'));
    exit;
}

$email = trim($info['email']);
$name = trim($info['name'] ?? explode('@', $email)[0]);
$google_sub = trim($info['sub'] ?? '');
$redirect_target = safe_redirect_path($_SESSION['google_oauth_after'] ?? '', 'index.php');
unset($_SESSION['google_oauth_after']);

try {
    $stmt = $db->prepare("SELECT * FROM users WHERE LOWER(email) = LOWER(?) LIMIT 1");
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if ($user) {
        $db->prepare("UPDATE users SET google_sub = ?, email_verified = 1 WHERE id = ?")->execute([$google_sub, $user['id']]);
        $user_id = $user['id'];
        $branch = trim((string)($user['branch'] ?? ''));
        $semester = (int)($user['semester'] ?? 0);
        $phone = $user['phone'] ?? '';
        $name = $user['name'] ?: $name;
    } else {
        $random_pw = password_hash(bin2hex(random_bytes(16)), PASSWORD_DEFAULT);
        $ins = $db->prepare("INSERT INTO users (name, phone, email, password, branch, semester, xp_points, google_sub, email_verified) VALUES (?, '', ?, ?, '', 0, 50, ?, 1)");
        $ins->execute([$name, $email, $random_pw, $google_sub]);
        $user_id = $db->lastInsertId();
        $branch = '';
        $semester = 0;
        $phone = '';
    }

    $pw_hash = $user ? (string)($user['password'] ?? '') : (string)$random_pw;
    beu_set_student_session([
        'id' => $user_id,
        'name' => $name,
        'email' => $email,
        'phone' => $phone,
        'branch' => $branch,
        'semester' => $semester,
        'password' => $pw_hash
    ], $is_https, true);

    header('Location: ../' . $redirect_target);
    exit;
} catch (Exception $e) {
    error_log('Google OAuth callback error: ' . $e->getMessage());
    header('Location: ../login.php?auth_error=' . urlencode('Database error while completing Google login.'));
    exit;
}
