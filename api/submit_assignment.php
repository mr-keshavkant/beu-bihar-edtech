<?php
// /api/submit_assignment.php
require_once __DIR__ . '/../common/config.php';
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(["status" => "error", "message" => "Unauthorized"]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verify_csrf()) {
    http_response_code(403);
    echo json_encode(["status" => "error", "message" => "Invalid security token."]);
    exit;
}

$user_id = (int)$_SESSION['user_id'];
$assignment_id = intval($_POST['assignment_id'] ?? 0);

if ($assignment_id <= 0) {
    echo json_encode(["status" => "error", "message" => "Invalid assignment ID."]);
    exit;
}

try {
    $stmt = $db->prepare("SELECT course_id, deadline FROM assignments WHERE id = ?");
    $stmt->execute([$assignment_id]);
    $asg = $stmt->fetch();

    if (!$asg) {
        echo json_encode(["status" => "error", "message" => "Assignment not found."]);
        exit;
    }

    if (!has_course_access($db, $user_id, (int)$asg['course_id'])) {
        http_response_code(403);
        echo json_encode(["status" => "error", "message" => "Course enrollment required."]);
        exit;
    }

    if (time() > strtotime($asg['deadline'])) {
        echo json_encode(["status" => "error", "message" => "Submission deadline has passed!"]);
        exit;
    }

    if (!isset($_FILES['submission_file']) || $_FILES['submission_file']['error'] !== UPLOAD_ERR_OK) {
        echo json_encode(["status" => "error", "message" => "Please select a valid file (max 25MB)."]);
        exit;
    }

    if ($_FILES['submission_file']['size'] > 25 * 1024 * 1024) {
        echo json_encode(["status" => "error", "message" => "File size must be under 25MB."]);
        exit;
    }

    $file_tmp = $_FILES['submission_file']['tmp_name'];
    $file_name = $_FILES['submission_file']['name'];
    $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));

    $allowed_exts = ['pdf', 'zip', 'jpg', 'jpeg', 'png', 'docx'];
    if (!in_array($file_ext, $allowed_exts, true)) {
        echo json_encode(["status" => "error", "message" => "Only PDF, ZIP, DOCX, JPG, or PNG files are allowed."]);
        exit;
    }

    // MIME type validation
    if (function_exists('finfo_open')) {
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime = finfo_file($finfo, $file_tmp);
        finfo_close($finfo);
        $blocked_mimes = ['application/x-httpd-php', 'text/x-php', 'application/x-sh', 'text/html'];
        if (in_array($mime, $blocked_mimes, true)) {
            echo json_encode(["status" => "error", "message" => "Disallowed file type."]);
            exit;
        }
    }

    $upload_dir = __DIR__ . '/../uploads/assignments';
    if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);

    $new_filename = 'submission_' . $assignment_id . '_' . $user_id . '_' . time() . '.' . $file_ext;
    $upload_path = $upload_dir . '/' . $new_filename;

    if (move_uploaded_file($file_tmp, $upload_path)) {
        $stmt_chk = $db->prepare("SELECT id, file_path FROM assignment_submissions WHERE assignment_id = ? AND user_id = ?");
        $stmt_chk->execute([$assignment_id, $user_id]);
        $existing = $stmt_chk->fetch();

        if ($existing) {
            @unlink($upload_dir . '/' . basename($existing['file_path']));
            $stmt_up = $db->prepare("UPDATE assignment_submissions SET file_path = ?, submitted_at = CURRENT_TIMESTAMP, grade = NULL, feedback = NULL WHERE id = ?");
            $stmt_up->execute([$new_filename, $existing['id']]);
        } else {
            $stmt_ins = $db->prepare("INSERT INTO assignment_submissions (assignment_id, user_id, file_path) VALUES (?, ?, ?)");
            $stmt_ins->execute([$assignment_id, $user_id, $new_filename]);
        }

        record_study_activity($db, $user_id, 20);
        echo json_encode(["status" => "success", "message" => "Assignment submitted successfully!"]);
    } else {
        echo json_encode(["status" => "error", "message" => "Failed to save uploaded file."]);
    }
} catch (Exception $e) {
    error_log('submit_assignment error: ' . $e->getMessage());
    echo json_encode(["status" => "error", "message" => "Submission error."]);
}
?>
