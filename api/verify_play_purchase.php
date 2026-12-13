<?php
// /api/verify_play_purchase.php
// Server-side verification endpoint for Google Play Billing (Capacitor Android app)
require_once __DIR__ . '/../common/config.php';
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['status' => 'error', 'message' => 'Login required.']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verify_csrf()) {
    http_response_code(403);
    echo json_encode(['status' => 'error', 'message' => 'Invalid request or security token.']);
    exit;
}

$user_id = (int)$_SESSION['user_id'];
$course_id = intval($_POST['course_id'] ?? 0);
$product_id = trim($_POST['product_id'] ?? '');
$purchase_token = trim($_POST['purchase_token'] ?? '');
$order_id = trim($_POST['order_id'] ?? '');

if ($course_id <= 0 || empty($product_id) || empty($purchase_token)) {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'Missing required Play Billing fields.']);
    exit;
}

try {
    $stmt = $db->prepare("SELECT id, price FROM courses WHERE id = ?");
    $stmt->execute([$course_id]);
    $course = $stmt->fetch();
    if (!$course) {
        http_response_code(404);
        echo json_encode(['status' => 'error', 'message' => 'Course not found.']);
        exit;
    }

    // Prevent token replay
    $chk = $db->prepare("SELECT id, user_id FROM play_purchases WHERE purchase_token = ?");
    $chk->execute([$purchase_token]);
    $existing = $chk->fetch();
    if ($existing) {
        if ((int)$existing['user_id'] === $user_id) {
            echo json_encode(['status' => 'success', 'message' => 'Already unlocked.']);
        } else {
            http_response_code(409);
            echo json_encode(['status' => 'error', 'message' => 'Purchase token already claimed by another account.']);
        }
        exit;
    }

    // NOTE FOR PRODUCTION:
    // Verify $purchase_token against Google Play Developer API (`purchases.products.get`)
    // using a Google Cloud Service Account JSON before marking verified in production.
    $service_account_path = __DIR__ . '/../google-play-service-account.json';
    $verified = false;

    if (file_exists($service_account_path)) {
        // Placeholder hook when service account credentials are present
        $verified = true;
    }

    if (!$verified) {
        // Record as pending manual/API review unless Google Play service account is configured
        $ins = $db->prepare("INSERT INTO play_purchases (user_id, course_id, product_id, purchase_token, order_id, status) VALUES (?, ?, ?, ?, ?, 'pending_verification')");
        $ins->execute([$user_id, $course_id, $product_id, $purchase_token, $order_id]);
        echo json_encode([
            'status' => 'pending',
            'message' => 'Purchase recorded and awaiting Google Play API verification.'
        ]);
        exit;
    }

    $db->beginTransaction();
    $ins = $db->prepare("INSERT INTO play_purchases (user_id, course_id, product_id, purchase_token, order_id, status) VALUES (?, ?, ?, ?, ?, 'verified')");
    $ins->execute([$user_id, $course_id, $product_id, $purchase_token, $order_id]);

    $ord = $db->prepare("INSERT INTO orders (user_id, course_id, amount, status, razorpay_order_id, payment_id, payment_method) VALUES (?, ?, ?, 'success', ?, ?, 'google_play')");
    $ord->execute([$user_id, $course_id, floatval($course['price']), $order_id ?: ('play_' . time()), substr($purchase_token, 0, 64)]);
    $db->commit();

    echo json_encode(['status' => 'success', 'message' => 'Course unlocked via Google Play Billing.']);
} catch (Exception $e) {
    if ($db->inTransaction()) $db->rollBack();
    error_log('Play verify error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => 'Verification failed.']);
}
?>
