<?php
// /api/google_auth.php
// Free Google Sign-In (Google Identity Services ID Token verification)
require_once __DIR__ . '/../common/config.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verify_csrf()) {
    http_response_code(403);
    echo json_encode(['status' => 'error', 'message' => 'Invalid security token. Please refresh and try again.']);
    exit;
}

$credential = trim($_POST['credential'] ?? '');
$redirect_target = safe_redirect_path($_POST['redirect'] ?? '', 'index.php');
$settings = get_settings($db);
$google_client_id = trim($settings['google_client_id'] ?? '');

if (empty($google_client_id) || !preg_match('/\.apps\.googleusercontent\.com$/i', $google_client_id)) {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'Valid Google Sign-In Client ID (...apps.googleusercontent.com) is not configured in Admin Settings yet.']);
    exit;
}

if (empty($credential)) {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'Missing Google ID credential.']);
    exit;
}

// Verify ID Token with Google's official tokeninfo endpoint
$ch = curl_init('https://oauth2.googleapis.com/tokeninfo?id_token=' . urlencode($credential));
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_TIMEOUT, 10);
curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);
$resp = curl_exec($ch);
$http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);

if ($http_code !== 200 || !$resp) {
    http_response_code(401);
    echo json_encode(['status' => 'error', 'message' => 'Google token verification failed.']);
    exit;
}

$info = json_decode($resp, true);
if (!is_array($info) ||
    ($info['aud'] ?? '') !== $google_client_id ||
    ($info['email_verified'] ?? '') !== 'true' ||
    intval($info['exp'] ?? 0) < time() ||
    empty($info['email'])) {
    http_response_code(401);
    echo json_encode(['status' => 'error', 'message' => 'Invalid or expired Google account token.']);
    exit;
}

$email = trim($info['email']);
$name = trim($info['name'] ?? explode('@', $email)[0]);
$google_sub = trim($info['sub'] ?? '');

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

    session_regenerate_id(true);
    $_SESSION['user_id'] = $user_id;
    $_SESSION['user_name'] = $name;
    $_SESSION['user_email'] = $email;
    $_SESSION['user_phone'] = $phone;
    $_SESSION['user_branch'] = $branch;
    $_SESSION['user_semester'] = $semester;
    session_write_close();

    echo json_encode([
        'status' => 'success',
        'message' => 'Signed in with Google!',
        'redirect' => $redirect_target
    ]);
} catch (Exception $e) {
    error_log('Google auth error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => 'Unable to complete Google sign in.']);
}
?>
