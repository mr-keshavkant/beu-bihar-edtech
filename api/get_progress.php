<?php
// /api/get_progress.php
require_once __DIR__ . '/../common/config.php';
header('Content-Type: application/json');

$user_id = intval($_SESSION['user_id'] ?? 0);
$video_id = intval($_GET['video_id'] ?? 0);

if ($video_id <= 0) {
    echo json_encode(["status" => "error", "message" => "Invalid video ID"]);
    exit;
}

if ($user_id <= 0) {
    http_response_code(401);
    echo json_encode(["status" => "error", "message" => "Unauthorized"]);
    exit;
}

try {
    $stmt = $db->prepare("SELECT progress_seconds, completed FROM video_progress WHERE user_id = ? AND video_id = ?");
    $stmt->execute([$user_id, $video_id]);
    $progress = $stmt->fetch();

    echo json_encode([
        "status" => "success",
        "progress_seconds" => $progress ? floatval($progress['progress_seconds']) : 0,
        "completed" => $progress ? intval($progress['completed']) : 0
    ]);
} catch (Exception $e) {
    error_log('get_progress error: ' . $e->getMessage());
    echo json_encode(["status" => "error", "message" => "Unable to fetch progress."]);
}
?>
