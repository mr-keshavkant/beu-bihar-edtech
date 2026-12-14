<?php
// /api/sync_notices.php
require_once __DIR__ . '/../common/config.php';
require_once __DIR__ . '/../common/beu_scraper.php';

header('Content-Type: application/json');

$action = $_GET['action'] ?? 'list';

if ($action === 'sync') {
    // Allow authenticated admins OR students triggering background refresh cleanly
    if (!isset($_SESSION['user_id']) && !is_admin_logged_in()) {
        http_response_code(403);
        echo json_encode(['status' => 'error', 'message' => 'Authentication required to refresh official notices.']);
        exit;
    }

    $before = (int)$db->query("SELECT COUNT(*) FROM notices_db")->fetchColumn();
    $bundle = fetch_beu_live_bundle($db, true);
    $after = (int)$db->query("SELECT COUNT(*) FROM notices_db")->fetchColumn();
    $added = max(0, $after - $before);

    echo json_encode([
        'status' => $bundle['live_connected'] ? 'success' : 'warning',
        'message' => $bundle['live_connected']
            ? ($added > 0 ? "Synced {$added} new official circulars from beu-bih.ac.in!" : "Official notices & calendar synced from beu-bih.ac.in (" . count($bundle['notices']) . " entries).")
            : 'Using cached university notices (official server did not respond).',
        'added_count' => $added,
        'live_count' => count($bundle['notices']),
        'synced_at' => $bundle['synced_at']
    ]);
    exit;
}

// Auto-sync silently if DB empty or cache expired (>15m)
fetch_beu_live_bundle($db, false);

try {
    $stmt = $db->query("SELECT * FROM notices_db ORDER BY id DESC LIMIT 50");
    $list = $stmt->fetchAll();
    foreach ($list as &$item) {
        $item['details'] = json_decode((string)$item['details'], true) ?: [];
        $item['urgent'] = (bool)$item['urgent'];
    }
    echo json_encode(['status' => 'success', 'notices' => $list]);
} catch (PDOException $e) {
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
