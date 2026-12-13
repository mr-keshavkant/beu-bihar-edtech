<?php
// /api/submit_quiz.php
require_once __DIR__ . '/../common/config.php';
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(["status" => "error", "message" => "Please log in to submit your quiz."]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verify_csrf()) {
    http_response_code(403);
    echo json_encode(["status" => "error", "message" => "Invalid security token."]);
    exit;
}

$user_id = (int)$_SESSION['user_id'];
$chapter_id = intval($_POST['chapter_id'] ?? 0);
$answers = $_POST['answers'] ?? [];

if ($chapter_id <= 0) {
    echo json_encode(["status" => "error", "message" => "Invalid chapter ID"]);
    exit;
}

try {
    $stmt_ch = $db->prepare("SELECT course_id FROM chapters WHERE id = ?");
    $stmt_ch->execute([$chapter_id]);
    $course_id = (int)$stmt_ch->fetchColumn();

    if ($course_id <= 0) {
        echo json_encode(["status" => "error", "message" => "Chapter not found."]);
        exit;
    }

    // Allow if purchased OR chapter has a free preview video
    $has_preview = (int)$db->query("SELECT COUNT(*) FROM videos WHERE chapter_id = $chapter_id AND is_free_preview = 1")->fetchColumn() > 0;
    if (!has_course_access($db, $user_id, $course_id) && !$has_preview) {
        http_response_code(403);
        echo json_encode(["status" => "error", "message" => "Enroll in this course to take this test."]);
        exit;
    }

    $stmt = $db->prepare("SELECT id, correct_option, explanation FROM quiz_questions WHERE chapter_id = ?");
    $stmt->execute([$chapter_id]);
    $questions = $stmt->fetchAll();

    if (empty($questions)) {
        echo json_encode(["status" => "error", "message" => "No questions found for this chapter."]);
        exit;
    }

    $total_questions = count($questions);
    $score = 0;
    $results = [];

    foreach ($questions as $q) {
        $q_id = $q['id'];
        $correct = strtoupper(trim($q['correct_option']));
        $user_ans = trim(strtoupper($answers[$q_id] ?? ''));
        $is_correct = ($user_ans === $correct);
        if ($is_correct) $score++;

        $results[$q_id] = [
            "correct_option" => $correct,
            "user_option" => $user_ans,
            "is_correct" => $is_correct,
            "explanation" => $q['explanation'] ?? ''
        ];
    }

    $stmt_save = $db->prepare("INSERT INTO quiz_attempts (user_id, chapter_id, score, total_questions) VALUES (?, ?, ?, ?)");
    $stmt_save->execute([$user_id, $chapter_id, $score, $total_questions]);

    $gamification = record_study_activity($db, $user_id, 20 + ($score * 5));

    echo json_encode([
        "status" => "success",
        "score" => $score,
        "total_questions" => $total_questions,
        "streak" => $gamification['streak'],
        "xp" => $gamification['xp'],
        "results" => $results
    ]);
} catch (Exception $e) {
    error_log('submit_quiz error: ' . $e->getMessage());
    echo json_encode(["status" => "error", "message" => "Unable to submit quiz."]);
}
?>
