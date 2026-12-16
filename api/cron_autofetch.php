<?php
// /api/cron_autofetch.php
// Automatic Multi-Site BEU Crawler & Google Drive Vault Sync Endpoint
// Triggered silently by background refresh (throttled) OR Cron-Job.org (?secret=...)

require_once __DIR__ . '/../common/config.php';
require_once __DIR__ . '/../common/beu_crawler.php';

header('Content-Type: application/json; charset=utf-8');

$cfg = get_bot_automation_config($db);
$is_auto_refresh = !empty($_GET['auto']);
$secret = trim((string)($_GET['secret'] ?? ($_POST['secret'] ?? '')));
$force = (!$is_auto_refresh && $secret !== '' && hash_equals($cfg['cron_secret'], $secret));

if (!$is_auto_refresh && !$force) {
    http_response_code(403);
    echo json_encode(['ok' => false, 'error' => 'Invalid secret or mode']);
    exit;
}

$res = run_beu_autofetch_cycle($db, $force && !empty($_GET['force']));
echo json_encode($res, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
