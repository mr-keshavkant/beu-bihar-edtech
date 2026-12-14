<?php
// /api/whatsapp_webhook.php
// Free Meta WhatsApp Cloud API Webhook (1,000 free user-initiated conversations/month)
// Handles GET hub verification & incoming text messages ("cse 1 syllabus", "me 3 pyq", "search thermodynamics", "notices")

require_once __DIR__ . '/../common/config.php';
require_once __DIR__ . '/../common/telegram_helper.php';
require_once __DIR__ . '/../common/beu_scraper.php';

$cfg = get_bot_automation_config($db);
$base_url = beu_bot_base_url();

// 1. Meta Webhook Verification Handshake
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $mode = $_GET['hub_mode'] ?? ($_GET['hub.mode'] ?? '');
    $verify = $_GET['hub_verify_token'] ?? ($_GET['hub.verify_token'] ?? '');
    $challenge = $_GET['hub_challenge'] ?? ($_GET['hub.challenge'] ?? '');

    if ($mode === 'subscribe' && hash_equals($cfg['whatsapp_verify_token'], (string)$verify)) {
        header('Content-Type: text/plain; charset=utf-8');
        echo $challenge;
        exit;
    }
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode([
        'ok' => true,
        'service' => 'BEU Bihar Free Meta WhatsApp Cloud API Webhook',
        'usage' => 'Send: CSE 1 Syllabus, ME 3 PYQ, search Thermodynamics, or Notices'
    ]);
    exit;
}

header('Content-Type: application/json; charset=utf-8');
$raw = file_get_contents('php://input');
$data = json_decode((string)$raw, true);

$reply_text = '';
$from = '';

// Extract incoming WhatsApp message from Meta Cloud API payload (or direct JSON test payload)
$entry_msg = $data['entry'][0]['changes'][0]['value']['messages'][0] ?? null;
if (is_array($entry_msg)) {
    $from = trim((string)($entry_msg['from'] ?? ''));
    $body = trim((string)($entry_msg['text']['body'] ?? ''));
} else {
    $from = trim((string)($data['from'] ?? ''));
    $body = trim((string)($data['text'] ?? ''));
}

if ($body !== '') {
    $low = strtolower($body);
    if (preg_match('/\b(cse|ce|me|ee|ece|ai\/?ml)\b.*?\b([1-8])\b(?:\s+(syllabus|pyq|organizer|notes|book))?/i', $body, $m)) {
        $br = strtoupper($m[1]);
        if ($br === 'AIML') $br = 'AI/ML';
        $sem = intval($m[2]);
        $cat = strtolower($m[3] ?? 'syllabus');
        $bundle = beu_format_selective_bundle($db, $br, $sem, $cat, $base_url, $cfg['telegram_access_mode'], $cfg['telegram_paid_join_url']);
        $reply_text = $bundle['whatsapp_text'];
    } elseif (preg_match('/^(?:search|find)\s+(.+)$/i', $body, $sm)) {
        $res = beu_search_resources_text($db, trim($sm[1]), $base_url);
        $reply_text = $res['whatsapp_text'];
    } elseif (strpos($low, 'notice') !== false || strpos($low, 'result') !== false) {
        $live = fetch_beu_live_bundle($db, false);
        $lines = ["*Latest Official BEU Patna Notices*"];
        foreach (array_slice($live['notices'] ?? [], 0, 4) as $n) {
            $lines[] = "• {$n['title']} ({$n['date']})";
        }
        $lines[] = "\nView All: {$base_url}/notices.php";
        $reply_text = implode("\n", $lines);
    } elseif (preg_match('/^(hi|hello|hey|start|menu|help)$/i', $low)) {
        $reply_text = "*Welcome to BEU Bihar Study Bot!* 🎓\n\nReply with any command:\n• `CSE 1 Syllabus`\n• `ME 3 PYQ`\n• `CSE 3 Notes`\n• `search Thermodynamics`\n• `Notices`\n\nWeb Portal: {$base_url}";
    } else {
        $res = beu_search_resources_text($db, $body, $base_url);
        $reply_text = $res['whatsapp_text'];
    }
}

$wa_res = ['ok' => true, 'dispatched' => false];
if ($from !== '' && $reply_text !== '' && $cfg['whatsapp_cloud_token'] !== '' && $cfg['whatsapp_phone_number_id'] !== '') {
    $wa_res = wa_send_text_message($cfg['whatsapp_cloud_token'], $cfg['whatsapp_phone_number_id'], $from, $reply_text);
    $wa_res['dispatched'] = true;
}

echo json_encode([
    'ok' => true,
    'from' => $from,
    'reply_text' => $reply_text,
    'whatsapp_api' => $wa_res
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
