<?php
// /api/post_discussion.php
require_once __DIR__ . '/../common/config.php';
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(["status" => "error", "message" => "Please log in to post doubts."]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verify_csrf()) {
    http_response_code(403);
    echo json_encode(["status" => "error", "message" => "Invalid security token."]);
    exit;
}

$user_id = (int)$_SESSION['user_id'];
$course_id = intval($_POST['course_id'] ?? 0);
$message = trim($_POST['message'] ?? '');
$parent_id = isset($_POST['parent_id']) && intval($_POST['parent_id']) > 0 ? intval($_POST['parent_id']) : null;

if ($course_id <= 0 || empty($message)) {
    echo json_encode(["status" => "error", "message" => "Message and course are required."]);
    exit;
}

if (!has_course_access($db, $user_id, $course_id)) {
    http_response_code(403);
    echo json_encode(["status" => "error", "message" => "Enroll in this course to join discussions."]);
    exit;
}

try {
    if ($parent_id !== null) {
        $chk = $db->prepare("SELECT COUNT(*) FROM discussions WHERE id = ? AND course_id = ?");
        $chk->execute([$parent_id, $course_id]);
        if ((int)$chk->fetchColumn() === 0) {
            echo json_encode(["status" => "error", "message" => "Invalid parent thread."]);
            exit;
        }
    }

    $stmt = $db->prepare("INSERT INTO discussions (course_id, user_id, is_admin, message, parent_id, status) VALUES (?, ?, 0, ?, ?, 'approved')");
    $stmt->execute([$course_id, $user_id, $message, $parent_id]);

    echo json_encode(["status" => "success", "message" => "Doubt posted!"]);
} catch (Exception $e) {
    error_log('post_discussion error: ' . $e->getMessage());
    echo json_encode(["status" => "error", "message" => "Unable to post message."]);
}
?>
