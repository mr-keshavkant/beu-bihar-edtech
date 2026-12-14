<?php
// /api/cron_broadcast.php
// Token-Protected Automated Publisher for Cron-Job.org / Vercel Cron
// Checks new Notices or Courses since last run and pushes automatically to Telegram Channel.

require_once __DIR__ . '/../common/config.php';
require_once __DIR__ . '/../common/telegram_helper.php';

header('Content-Type: application/json; charset=utf-8');

$cfg = get_bot_automation_config($db);
$provided = trim((string)($_GET['secret'] ?? ($_POST['secret'] ?? '')));

if ($provided === '' || !hash_equals($cfg['cron_secret'], $provided)) {
    http_response_code(403);
    echo json_encode(['ok' => false, 'error' => 'Invalid or missing cron secret']);
    exit;
}

$base_url = beu_bot_base_url();
$sent = [];

// 1. Check latest Notice
$last_nid = intval($cfg['last_broadcast_notice_id']);
$latest_notice = $db->query("SELECT id FROM notices_db ORDER BY id DESC LIMIT 1")->fetch();
if ($latest_notice && intval($latest_notice['id']) > $last_nid) {
    $nid = intval($latest_notice['id']);
    $res = tg_broadcast_latest($db, 'notice', $base_url, $nid, '', 1, '', true);
    if (!empty($res['telegram_result']['ok'])) {
        save_bot_automation_config($db, ['last_broadcast_notice_id' => (string)$nid]);
    }
    $sent[] = ['type' => 'notice', 'id' => $nid, 'telegram_ok' => !empty($res['telegram_result']['ok']), 'result' => $res['telegram_result']];
}

// 2. Check latest Course
$last_cid = intval($cfg['last_broadcast_course_id']);
$latest_course = $db->query("SELECT id FROM courses ORDER BY id DESC LIMIT 1")->fetch();
if ($latest_course && intval($latest_course['id']) > $last_cid) {
    $cid = intval($latest_course['id']);
    $res = tg_broadcast_latest($db, 'course', $base_url, $cid, '', 1, '', true);
    if (!empty($res['telegram_result']['ok'])) {
        save_bot_automation_config($db, ['last_broadcast_course_id' => (string)$cid]);
    }
    $sent[] = ['type' => 'course', 'id' => $cid, 'telegram_ok' => !empty($res['telegram_result']['ok']), 'result' => $res['telegram_result']];
}

echo json_encode([
    'ok' => true,
    'timestamp' => date('c'),
    'broadcasts_triggered' => count($sent),
    'details' => $sent
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
