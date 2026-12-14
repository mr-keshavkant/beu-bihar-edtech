<?php
// /api/telegram_webhook.php
// Interactive Selective BEU Bihar Telegram Bot Webhook
// Supports Branch -> Semester (1-8) -> Category (Syllabus / PYQ / Organizer / Notes / Books) Inline Keyboards + /search + /notices

require_once __DIR__ . '/../common/config.php';
require_once __DIR__ . '/../common/telegram_helper.php';
require_once __DIR__ . '/../common/beu_scraper.php';

header('Content-Type: application/json; charset=utf-8');

$raw = file_get_contents('php://input');
$update = json_decode((string)$raw, true);

if (!is_array($update) || empty($update)) {
    echo json_encode([
        'ok' => true,
        'service' => 'BEU Bihar Selective Telegram Bot Webhook',
        'status' => 'listening',
        'commands' => ['/start', '/search <topic>', '/notices']
    ]);
    exit;
}

$cfg = get_bot_automation_config($db);
$token = $cfg['telegram_bot_token'];
$base_url = beu_bot_base_url();
$access_mode = $cfg['telegram_access_mode'] ?: 'hybrid';
$paid_url = $cfg['telegram_paid_join_url'] ?: '';

$build_home_keyboard = function(): array {
    return [
        'inline_keyboard' => [
            [
                ['text' => '💻 CSE', 'callback_data' => 'br:CSE'],
                ['text' => '🤖 AI / ML', 'callback_data' => 'br:AI/ML'],
                ['text' => '🏗 Civil (CE)', 'callback_data' => 'br:CE']
            ],
            [
                ['text' => '⚙ Mechanical (ME)', 'callback_data' => 'br:ME'],
                ['text' => '⚡ Electrical (EE)', 'callback_data' => 'br:EE'],
                ['text' => '📡 ECE', 'callback_data' => 'br:ECE']
            ],
            [
                ['text' => '📢 Live BEU Notices', 'callback_data' => 'notices'],
                ['text' => '🔎 Search Example (DSA)', 'callback_data' => 'q:DSA']
            ]
        ]
    ];
};

$build_sem_keyboard = function(string $branch): array {
    return [
        'inline_keyboard' => [
            [
                ['text' => 'Sem 1', 'callback_data' => "sem:{$branch}:1"],
                ['text' => 'Sem 2', 'callback_data' => "sem:{$branch}:2"],
                ['text' => 'Sem 3', 'callback_data' => "sem:{$branch}:3"],
                ['text' => 'Sem 4', 'callback_data' => "sem:{$branch}:4"]
            ],
            [
                ['text' => 'Sem 5', 'callback_data' => "sem:{$branch}:5"],
                ['text' => 'Sem 6', 'callback_data' => "sem:{$branch}:6"],
                ['text' => 'Sem 7', 'callback_data' => "sem:{$branch}:7"],
                ['text' => 'Sem 8', 'callback_data' => "sem:{$branch}:8"]
            ],
            [['text' => '⬅ Change Branch', 'callback_data' => 'home']]
        ]
    ];
};

$build_cat_keyboard = function(string $branch, int $sem): array {
    return [
        'inline_keyboard' => [
            [
                ['text' => '📘 Official Syllabus', 'callback_data' => "cat:{$branch}:{$sem}:syllabus"],
                ['text' => '📝 PYQ Papers', 'callback_data' => "cat:{$branch}:{$sem}:pyq"]
            ],
            [
                ['text' => '📙 Solved Organizers', 'callback_data' => "cat:{$branch}:{$sem}:organizer"],
                ['text' => '✍ Handwritten Notes', 'callback_data' => "cat:{$branch}:{$sem}:notes"]
            ],
            [
                ['text' => '📚 Reference Books', 'callback_data' => "cat:{$branch}:{$sem}:book"],
                ['text' => '⬅ Back to Semesters', 'callback_data' => "br:{$branch}"]
            ]
        ]
    ];
};

$response_payload = null;

if (isset($update['callback_query'])) {
    $cb = $update['callback_query'];
    $cb_id = $cb['id'] ?? '';
    $chat_id = $cb['message']['chat']['id'] ?? '';
    $msg_id = $cb['message']['message_id'] ?? 0;
    $data = trim((string)($cb['data'] ?? ''));

    if ($token !== '' && $cb_id !== '') {
        tg_api_call($token, 'answerCallbackQuery', ['callback_query_id' => $cb_id]);
    }

    if ($data === 'home') {
        $response_payload = [
            'method' => 'editMessageText',
            'chat_id' => $chat_id,
            'message_id' => $msg_id,
            'text' => "🎓 <b>BEU Bihar Selective Study Bot</b>\nSelect your <b>Branch</b> to fetch 3-Era Syllabus, PYQs, Organizers, Notes & Books:",
            'parse_mode' => 'HTML',
            'reply_markup' => $build_home_keyboard()
        ];
    } elseif (str_starts_with($data, 'br:')) {
        $br = strtoupper(substr($data, 3));
        $response_payload = [
            'method' => 'editMessageText',
            'chat_id' => $chat_id,
            'message_id' => $msg_id,
            'text' => "📚 Branch: <b>" . htmlspecialchars($br) . "</b>\nChoose your <b>Semester (1–8)</b>:",
            'parse_mode' => 'HTML',
            'reply_markup' => $build_sem_keyboard($br)
        ];
    } elseif (preg_match('/^sem:([^:]+):(\d+)$/', $data, $m)) {
        $br = strtoupper($m[1]);
        $sem = max(1, min(8, intval($m[2])));
        $response_payload = [
            'method' => 'editMessageText',
            'chat_id' => $chat_id,
            'message_id' => $msg_id,
            'text' => "📂 <b>{$br} • Semester {$sem}</b>\nWhat resource type do you want right now?",
            'parse_mode' => 'HTML',
            'reply_markup' => $build_cat_keyboard($br, $sem)
        ];
    } elseif (preg_match('/^cat:([^:]+):(\d+):([a-z]+)$/', $data, $m)) {
        $br = strtoupper($m[1]);
        $sem = max(1, min(8, intval($m[2])));
        $cat = $m[3];
        $bundle = beu_format_selective_bundle($db, $br, $sem, $cat, $base_url, $access_mode, $paid_url);
        $kb = [
            'inline_keyboard' => [
                [['text' => '🌐 Open Full Interactive Page', 'url' => $bundle['portal_url']]],
                [
                    ['text' => '⬅ Change Resource', 'callback_data' => "sem:{$br}:{$sem}"],
                    ['text' => '🏠 Home', 'callback_data' => 'home']
                ]
            ]
        ];
        if ($access_mode !== 'free') {
            array_unshift($kb['inline_keyboard'], [['text' => '💎 Unlock Full Course Bundle', 'url' => $bundle['course_url']]]);
        }
        $response_payload = [
            'method' => 'sendMessage',
            'chat_id' => $chat_id,
            'text' => $bundle['telegram_html'],
            'parse_mode' => 'HTML',
            'disable_web_page_preview' => true,
            'reply_markup' => $kb
        ];
    } elseif ($data === 'notices') {
        $bundle_live = fetch_beu_live_bundle($db, false);
        $lines = ["📢 <b>Latest Official BEU Patna Notices</b>\n"];
        foreach (array_slice($bundle_live['notices'] ?? [], 0, 5) as $n) {
            $lines[] = "• <b>" . htmlspecialchars($n['title'] ?? '') . "</b> (" . htmlspecialchars($n['date'] ?? '') . ")";
        }
        $lines[] = "\n🔗 <a href=\"{$base_url}/notices.php\">Open Live Notice Board</a>";
        $response_payload = [
            'method' => 'sendMessage',
            'chat_id' => $chat_id,
            'text' => implode("\n", $lines),
            'parse_mode' => 'HTML',
            'reply_markup' => ['inline_keyboard' => [[['text' => '🏠 Back to Menu', 'callback_data' => 'home']]]]
        ];
    } elseif (str_starts_with($data, 'q:')) {
        $res = beu_search_resources_text($db, substr($data, 2), $base_url);
        $response_payload = [
            'method' => 'sendMessage',
            'chat_id' => $chat_id,
            'text' => $res['telegram_html'],
            'parse_mode' => 'HTML',
            'disable_web_page_preview' => true
        ];
    }
} elseif (isset($update['message'])) {
    $msg = $update['message'];
    $chat_id = $msg['chat']['id'] ?? '';
    $text = trim((string)($msg['text'] ?? ''));
    $first = htmlspecialchars($msg['from']['first_name'] ?? 'Student');

    if (preg_match('/^\/search(?:\s+(.+))?$/i', $text, $sm)) {
        $kw = trim($sm[1] ?? '');
        $res = beu_search_resources_text($db, $kw, $base_url);
        $response_payload = [
            'method' => 'sendMessage',
            'chat_id' => $chat_id,
            'text' => $res['telegram_html'],
            'parse_mode' => 'HTML',
            'disable_web_page_preview' => true
        ];
    } elseif (stripos($text, '/notices') === 0) {
        $bundle_live = fetch_beu_live_bundle($db, false);
        $lines = ["📢 <b>Latest Official BEU Patna Notices</b>\n"];
        foreach (array_slice($bundle_live['notices'] ?? [], 0, 5) as $n) {
            $lines[] = "• <b>" . htmlspecialchars($n['title'] ?? '') . "</b> (" . htmlspecialchars($n['date'] ?? '') . ")";
        }
        $lines[] = "\n🔗 <a href=\"{$base_url}/notices.php\">Open All Notices &amp; Holidays</a>";
        $response_payload = [
            'method' => 'sendMessage',
            'chat_id' => $chat_id,
            'text' => implode("\n", $lines),
            'parse_mode' => 'HTML'
        ];
    } elseif (preg_match('/^\/(start|menu|help)/i', $text) || $text === '') {
        $response_payload = [
            'method' => 'sendMessage',
            'chat_id' => $chat_id,
            'text' => "👋 Welcome <b>{$first}</b> to the <b>BEU Bihar Selective Study Bot</b>!\n\nChoose your <b>Branch → Semester (1–8) → Syllabus / PYQ / Organizer / Notes / Books</b> below, or send <code>/search Thermodynamics</code> anytime.",
            'parse_mode' => 'HTML',
            'reply_markup' => $build_home_keyboard()
        ];
    } else {
        // Treat free-text messages cleanly as resource search!
        $res = beu_search_resources_text($db, $text, $base_url);
        $response_payload = [
            'method' => 'sendMessage',
            'chat_id' => $chat_id,
            'text' => $res['telegram_html'],
            'parse_mode' => 'HTML',
            'disable_web_page_preview' => true,
            'reply_markup' => $build_home_keyboard()
        ];
    }
}

$api_result = ['ok' => true, 'preview_only' => true];
if ($response_payload && $token !== '') {
    $method = $response_payload['method'];
    unset($response_payload['method']);
    $api_result = tg_api_call($token, $method, $response_payload);
}

echo json_encode([
    'ok' => true,
    'dispatched' => ($token !== ''),
    'payload' => $response_payload,
    'telegram_api' => $api_result
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
