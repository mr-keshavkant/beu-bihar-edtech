<?php
// /api/public_beu_hub.php
// CORS-enabled live JSON API powering both Web App & Blogger Theme (https://www.beubihar.org.in/)
require_once __DIR__ . '/../common/config.php';
require_once __DIR__ . '/../common/beu_data.php';
require_once __DIR__ . '/../common/beu_scraper.php';

header('Content-Type: application/json; charset=UTF-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'OPTIONS') {
    http_response_code(204);
    exit;
}

$force = !empty($_GET['refresh']);
$live = fetch_beu_live_bundle($db, $force);
$settings = get_settings($db);

$courses = [];
try {
    $courses = $db->query("SELECT id, title, mrp, price, category, description FROM courses WHERE " . beu_course_visibility_sql($db) . " ORDER BY id DESC LIMIT 12")->fetchAll();
} catch (Exception $e) {}

echo json_encode([
    'ok' => true,
    'status' => 'success',
    'synced_at' => $live['synced_at'],
    'live_connected' => $live['live_connected'],
    'notices' => array_slice($live['notices'], 0, 18),
    'calendar_schedules' => array_slice($live['calendar_schedules'], 0, 12),
    'holidays' => $live['holidays'],
    'results' => array_slice($live['results'], 0, 16),
    'alerts' => $live['alerts'],
    'syllabus_branches_34' => get_beu_all_branches_directory(),
    'syllabus_pdfs' => get_beu_drive_syllabus_links(),
    'featured_courses' => $courses,
    'community' => [
        'telegram_url' => trim((string)($settings['telegram_url'] ?? '')) ?: 'https://t.me/beubihar',
        'whatsapp_url' => trim((string)($settings['whatsapp_url'] ?? '')) ?: 'https://chat.whatsapp.com/',
        'support_email' => trim((string)($settings['support_email'] ?? '')) ?: 'support@beubihar.org.in'
    ]
], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
