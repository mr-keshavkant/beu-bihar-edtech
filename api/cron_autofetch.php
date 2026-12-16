<?php
// /api/cron_autofetch.php
// Automatic Multi-Site BEU Crawler & Google Drive Vault Sync Endpoint
// Triggered silently by background refresh (throttled) OR Cron-Job.org (?secret=...)

require_once __DIR__ . '/../common/config.php';
require_once __DIR__ . '/../common/beu_crawler.php';

header('Content-Type: application/json; charset=utf-8');

$cfg = get_bot_automation_config($db);
$secret = trim((string)($_GET['secret'] ?? ($_POST['secret'] ?? '')));
if ($secret === '' || !hash_equals($cfg['cron_secret'], $secret)) {
    http_response_code(403);
    echo json_encode(['ok' => false, 'error' => 'Invalid cron secret']);
    exit;
}

$res = run_beu_autofetch_cycle($db, !empty($_GET['force']));
echo json_encode($res, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
