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
$latest_organizers = [];
$library_stats = ['total' => 0, 'syllabus' => 0, 'pyq' => 0, 'organizer' => 0, 'notes' => 0, 'book' => 0];

try {
    $courses = $db->query("SELECT id, title, mrp, price, category, description FROM courses WHERE " . beu_course_visibility_sql($db) . " ORDER BY id DESC LIMIT 12")->fetchAll();
} catch (Exception $e) {}

try {
    foreach ($db->query("SELECT LOWER(COALESCE(doc_category, 'pyq')) AS cat, COUNT(*) AS cnt FROM organizers_db GROUP BY LOWER(COALESCE(doc_category, 'pyq'))")->fetchAll() as $sr) {
        $k = $sr['cat'];
        $c = (int)$sr['cnt'];
        $library_stats['total'] += $c;
        if (isset($library_stats[$k])) $library_stats[$k] = $c;
    }
    $latest_organizers = $db->query("SELECT id, branch, semester, subject, title, paper_year, COALESCE(doc_category, 'pyq') AS doc_category, file_url FROM organizers_db ORDER BY id DESC LIMIT 12")->fetchAll();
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
    'latest_organizers' => $latest_organizers,
    'library_stats' => $library_stats,
    'app_control' => [
        'app_name' => (string)($settings['app_name'] ?? 'BEU Bihar'),
        'hide_paid_courses' => is_paid_courses_hidden($db),
        'maintenance_mode' => intval($settings['maintenance_mode'] ?? 0) === 1,
        'app_announcement' => trim((string)($settings['app_announcement'] ?? '')),
        'play_store_url' => trim((string)($settings['play_store_url'] ?? '')) ?: 'https://play.google.com/store/apps/details?id=in.org.beubihar.app',
        'tester_group_url' => trim((string)($settings['tester_group_url'] ?? '')) ?: 'https://groups.google.com/g/beu-bihar-testers',
        'min_app_version' => trim((string)($settings['min_app_version'] ?? '1.0.0')) ?: '1.0.0'
    ],
    'community' => [
        'telegram_url' => trim((string)($settings['telegram_url'] ?? '')) ?: 'https://t.me/beubihar',
        'whatsapp_url' => trim((string)($settings['whatsapp_url'] ?? '')) ?: 'https://chat.whatsapp.com/',
        'support_email' => trim((string)($settings['support_email'] ?? '')) ?: 'support@beubihar.org.in'
    ]
], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
