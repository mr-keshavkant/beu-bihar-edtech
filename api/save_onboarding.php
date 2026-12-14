<?php
// /api/save_onboarding.php - Saves initial BEU Branch & Semester chosen by student (no forced default)
require_once __DIR__ . '/../common/config.php';
header('Content-Type: application/json');

$user_id = intval($_SESSION['user_id'] ?? 0);
if ($user_id <= 0) {
    http_response_code(401);
    echo json_encode(['status' => 'error', 'message' => 'Please sign in first.']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verify_csrf()) {
    http_response_code(403);
    echo json_encode(['status' => 'error', 'message' => 'Invalid request token.']);
    exit;
}

$branch = strtoupper(trim($_POST['branch'] ?? ''));
$semester = intval($_POST['semester'] ?? 0);
$allowed = ['CSE', 'CE', 'ME', 'EE', 'ECE', 'AI/ML', 'OTHER'];

if (!in_array($branch, $allowed, true) || $semester < 1 || $semester > 8) {
    echo json_encode(['status' => 'error', 'message' => 'Please select both a valid BEU Branch and Semester (1–8).']);
    exit;
}
if ($branch === 'OTHER') $branch = 'Other';

try {
    $db->prepare("UPDATE users SET branch = ?, semester = ? WHERE id = ?")->execute([$branch, $semester, $user_id]);
    $_SESSION['user_branch'] = $branch;
    $_SESSION['user_semester'] = $semester;
    session_write_close();
    echo json_encode(['status' => 'success', 'message' => 'Profile updated!', 'branch' => $branch, 'semester' => $semester]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => 'Could not save selection.']);
}
