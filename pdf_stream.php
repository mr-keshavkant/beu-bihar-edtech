<?php
// /pdf_stream.php
require_once __DIR__ . '/common/config.php';

$user_id = intval($_SESSION['user_id'] ?? 0);
if ($user_id <= 0 && !is_admin_logged_in()) {
    http_response_code(401);
    die("Unauthorized: Please sign in.");
}
$note_id = intval($_GET['note_id'] ?? 0);

if ($note_id <= 0) {
    http_response_code(400);
    die("Bad Request: Invalid note ID.");
}

try {
    $stmt = $db->prepare("
        SELECT notes.*, chapters.course_id
        FROM notes
        JOIN chapters ON notes.chapter_id = chapters.id
        WHERE notes.id = ?
    ");
    $stmt->execute([$note_id]);
    $note = $stmt->fetch();

    if (!$note) {
        http_response_code(404);
        die("PDF Resource not found.");
    }

    $course_id = (int)$note['course_id'];
    $is_free_preview = !empty($note['is_free_preview']);
    $has_access = $is_free_preview || is_admin_logged_in() || ($user_id > 0 && has_course_access($db, $user_id, $course_id));

    if (!$has_access) {
        http_response_code(403);
        die("Access Denied: Please enroll in this course to read this PDF.");
    }

    if ($note['filename'] === 'LINKED' && !empty($note['pdf_url'])) {
        $resolved_url = $note['pdf_url'];

        if (preg_match('/drive\.google\.com\/file\/d\/([a-zA-Z0-9_-]+)/', $resolved_url, $matches)) {
            $resolved_url = "https://drive.google.com/uc?export=download&id=" . $matches[1];
        } elseif (preg_match('/drive\.google\.com\/open\?id=([a-zA-Z0-9_-]+)/', $resolved_url, $matches)) {
            $resolved_url = "https://drive.google.com/uc?export=download&id=" . $matches[1];
        }

        if (!validate_remote_media_url($resolved_url)) {
            http_response_code(400);
            die("Invalid PDF URL.");
        }

        if (ob_get_level()) ob_end_clean();

        header("Content-Type: application/pdf");
        header("Content-Disposition: inline; filename=\"document.pdf\"");

        $ch = curl_init($resolved_url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
        curl_setopt($ch, CURLOPT_MAXREDIRS, 5);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);
        curl_setopt($ch, CURLOPT_TIMEOUT, 30);
        $output = curl_exec($ch);
        curl_close($ch);

        echo $output;
        exit;
    }

    $base_dir = realpath(__DIR__ . '/uploads/notes');
    $safe_name = basename((string)$note['filename']);
    $file_path = $base_dir ? realpath($base_dir . DIRECTORY_SEPARATOR . $safe_name) : false;

    if (!$file_path || !$base_dir || strpos($file_path, $base_dir) !== 0 || !is_file($file_path)) {
        http_response_code(404);
        die("PDF note file does not exist on disk.");
    }

    if (ob_get_level()) ob_end_clean();

    header("Content-Type: application/pdf");
    header("Content-Length: " . filesize($file_path));
    header("Content-Disposition: inline; filename=\"" . basename($file_path) . "\"");

    readfile($file_path);
    exit;
} catch (Exception $e) {
    error_log('PDF stream error: ' . $e->getMessage());
    http_response_code(500);
    die("Unable to load PDF.");
}
?>
