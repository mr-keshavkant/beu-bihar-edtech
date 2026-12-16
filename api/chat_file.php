<?php
// /api/chat_file.php
// Securely serves persistent DB-stored chat attachments and approved avatars (never executes inline HTML/SVG; zero video streams)

require_once __DIR__ . '/../common/config.php';
require_once __DIR__ . '/../common/chat_helper.php';

if (!is_student_logged_in() && !is_admin_logged_in()) {
    http_response_code(403);
    exit('Forbidden');
}

ensure_chat_schema($db);
$id = intval($_GET['id'] ?? 0);
if ($id <= 0) {
    http_response_code(404);
    exit('Not Found');
}

$stmt = $db->prepare("SELECT * FROM chat_files WHERE id = ? LIMIT 1");
$stmt->execute([$id]);
$f = $stmt->fetch();
if (!$f) {
    http_response_code(404);
    exit('Not Found');
}

$uid = intval($_SESSION['user_id'] ?? 0);
$is_adm = is_admin_logged_in();
$is_owner = ($uid > 0 && $uid === intval($f['uploader_id']));

if (($f['status'] ?? 'approved') !== 'approved' && !$is_adm && !$is_owner) {
    http_response_code(403);
    exit('Pending Admin Approval');
}

$bytes = base64_decode((string)$f['blob_data'], true);
if ($bytes === false) {
    http_response_code(500);
    exit('Corrupted File');
}

$mime = $f['mime_type'] ?? 'application/octet-stream';
$is_safe_img = preg_match('/^image\/(jpeg|jpg|png|webp)$/i', $mime);

header('X-Content-Type-Options: nosniff');
header('Content-Type: ' . ($is_safe_img ? $mime : 'application/octet-stream'));
if ($is_safe_img) {
    header('Content-Disposition: inline; filename="' . basename($f['filename']) . '"');
    header('Cache-Control: public, max-age=86400');
} else {
    header('Content-Disposition: attachment; filename="' . basename($f['filename']) . '"');
}
header('Content-Length: ' . strlen($bytes));
echo $bytes;
