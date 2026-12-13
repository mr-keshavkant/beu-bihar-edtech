<?php
// /api/save_progress.php
require_once __DIR__ . '/../common/config.php';
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(["status" => "error", "message" => "Unauthorized"]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verify_csrf()) {
    http_response_code(403);
    echo json_encode(["status" => "error", "message" => "Invalid security token"]);
    exit;
}

$user_id = (int)$_SESSION['user_id'];
$video_id = intval($_POST['video_id'] ?? 0);
$progress_seconds = max(0.0, floatval($_POST['progress_seconds'] ?? 0));
$completed = intval($_POST['completed'] ?? 0) ? 1 : 0;

if ($video_id <= 0) {
    echo json_encode(["status" => "error", "message" => "Invalid video ID"]);
    exit;
}

try {
    $stmt_course = $db->prepare("SELECT ch.course_id, v.is_free_preview FROM videos v JOIN chapters ch ON v.chapter_id = ch.id WHERE v.id = ?");
    $stmt_course->execute([$video_id]);
    $v_row = $stmt_course->fetch();

    if (!$v_row) {
        echo json_encode(["status" => "error", "message" => "Video not found"]);
        exit;
    }

    $course_id = (int)$v_row['course_id'];
    $has_access = has_course_access($db, $user_id, $course_id);
    if (!$has_access && empty($v_row['is_free_preview'])) {
        http_response_code(403);
        echo json_encode(["status" => "error", "message" => "Course enrollment required"]);
        exit;
    }

    $stmt = $db->prepare("SELECT id, completed FROM video_progress WHERE user_id = ? AND video_id = ?");
    $stmt->execute([$user_id, $video_id]);
    $row = $stmt->fetch();

    $newly_completed = false;
    if ($row) {
        $final_completed = max((int)$row['completed'], $completed);
        $newly_completed = ((int)$row['completed'] === 0 && $final_completed === 1);
        $stmt_up = $db->prepare("UPDATE video_progress SET progress_seconds = ?, completed = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?");
        $stmt_up->execute([$progress_seconds, $final_completed, $row['id']]);
    } else {
        $newly_completed = ($completed === 1);
        $stmt_in = $db->prepare("INSERT INTO video_progress (user_id, video_id, progress_seconds, completed) VALUES (?, ?, ?, ?)");
        $stmt_in->execute([$user_id, $video_id, $progress_seconds, $completed]);
    }

    // Award XP + update daily streak when watching or completing
    $gamification = record_study_activity($db, $user_id, $newly_completed ? 25 : 2);

    $certificate_issued = false;
    $cert_code = "";

    // Only issue verified certificates for enrolled courses
    if ($has_access && $course_id > 0) {
        $stmt_tot = $db->prepare("SELECT COUNT(*) FROM videos v JOIN chapters ch ON v.chapter_id = ch.id WHERE ch.course_id = ?");
        $stmt_tot->execute([$course_id]);
        $total_videos = (int)$stmt_tot->fetchColumn();

        if ($total_videos > 0) {
            $stmt_done = $db->prepare("SELECT COUNT(DISTINCT vp.video_id) FROM video_progress vp JOIN videos v ON vp.video_id = v.id JOIN chapters ch ON v.chapter_id = ch.id WHERE ch.course_id = ? AND vp.user_id = ? AND vp.completed = 1");
            $stmt_done->execute([$course_id, $user_id]);
            $completed_videos = (int)$stmt_done->fetchColumn();

            if ($completed_videos >= $total_videos) {
                $stmt_cert_chk = $db->prepare("SELECT certificate_code FROM certificates WHERE user_id = ? AND course_id = ?");
                $stmt_cert_chk->execute([$user_id, $course_id]);
                $existing_cert = $stmt_cert_chk->fetch();

                if ($existing_cert) {
                    $certificate_issued = true;
                    $cert_code = $existing_cert['certificate_code'];
                } else {
                    $cert_code = 'BEU-' . strtoupper(bin2hex(random_bytes(5)));
                    $stmt_issue = $db->prepare("INSERT INTO certificates (user_id, course_id, certificate_code) VALUES (?, ?, ?)");
                    $stmt_issue->execute([$user_id, $course_id, $cert_code]);
                    $certificate_issued = true;
                }
            }
        }
    }

    echo json_encode([
        "status" => "success",
        "progress_saved" => $progress_seconds,
        "completed" => $completed,
        "streak" => $gamification['streak'],
        "xp" => $gamification['xp'],
        "certificate_issued" => $certificate_issued,
        "certificate_code" => $cert_code
    ]);
} catch (Exception $e) {
    error_log('save_progress error: ' . $e->getMessage());
    echo json_encode(["status" => "error", "message" => "Unable to save progress."]);
}
?>
