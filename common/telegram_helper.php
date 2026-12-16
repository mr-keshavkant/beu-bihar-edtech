<?php
// /common/telegram_helper.php
// Selective Interactive Telegram Bot, Auto-Broadcast Publisher & Free Meta WhatsApp Cloud API Helper

require_once __DIR__ . '/beu_data.php';

function beu_bot_base_url(): string {
    $host = $_SERVER['HTTP_HOST'] ?? '';
    if ($host !== '' && !in_array(strtolower($host), ['localhost', '127.0.0.1'], true)) {
        $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https') ? 'https' : 'http';
        return $scheme . '://' . $host;
    }
    return 'https://beu-bihar-app.vercel.app';
}

function ensure_bot_config_schema(PDO $db): void {
    static $done = false;
    if ($done || !empty($_SESSION['beu_bot_cfg_v1'])) return;
    $done = true;
    try {
        if (DB_TYPE === 'sqlite') {
            $db->exec("CREATE TABLE IF NOT EXISTS bot_automation_config (
                k TEXT PRIMARY KEY,
                v TEXT NOT NULL DEFAULT ''
            )");
        } else {
            $db->exec("CREATE TABLE IF NOT EXISTS bot_automation_config (
                k VARCHAR(120) PRIMARY KEY,
                v TEXT NOT NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        }
        $_SESSION['beu_bot_cfg_v1'] = 1;
    } catch (Exception $e) {}
}

function get_bot_automation_config(PDO $db, bool $refresh = false): array {
    static $cache = null;
    if ($cache !== null && !$refresh) return $cache;
    ensure_bot_config_schema($db);
    $cfg = [
        'telegram_bot_token' => getenv('TELEGRAM_BOT_TOKEN') ?: '',
        'telegram_bot_username' => getenv('TELEGRAM_BOT_USERNAME') ?: '',
        'telegram_channel_id' => getenv('TELEGRAM_CHANNEL_ID') ?: '',
        'telegram_access_mode' => 'hybrid', // 'free' | 'hybrid' | 'paid'
        'telegram_paid_join_url' => '',
        'whatsapp_cloud_token' => getenv('WHATSAPP_CLOUD_TOKEN') ?: '',
        'whatsapp_phone_number_id' => getenv('WHATSAPP_PHONE_NUMBER_ID') ?: '',
        'whatsapp_verify_token' => getenv('WHATSAPP_VERIFY_TOKEN') ?: 'beubihar_wa_verify_2026',
        'whatsapp_channel_link' => getenv('WHATSAPP_URL') ?: '',
        'cron_secret' => getenv('CRON_SECRET') ?: 'beubihar_cron_2026',
        'last_broadcast_notice_id' => '0',
        'last_broadcast_course_id' => '0'
    ];
    try {
        foreach ($db->query("SELECT k, v FROM bot_automation_config")->fetchAll() as $r) {
            if (array_key_exists($r['k'], $cfg) && trim((string)$r['v']) !== '') {
                $cfg[$r['k']] = trim((string)$r['v']);
            }
        }
    } catch (Exception $e) {}
    $cache = $cfg;
    return $cfg;
}

function save_bot_automation_config(PDO $db, array $pairs): void {
    ensure_bot_config_schema($db);
    foreach ($pairs as $k => $v) {
        $k = preg_replace('/[^a-z0-9_]/', '', (string)$k);
        if ($k === '') continue;
        $val = (string)$v;
        if (DB_TYPE === 'sqlite') {
            $db->prepare("INSERT OR REPLACE INTO bot_automation_config (k, v) VALUES (?, ?)")->execute([$k, $val]);
        } else {
            $db->prepare("INSERT INTO bot_automation_config (k, v) VALUES (?, ?) ON DUPLICATE KEY UPDATE v = VALUES(v)")->execute([$k, $val]);
        }
    }
}

function beu_bot_curl_json(string $url, ?array $payload = null, array $headers = [], int $timeout = 8): array {
    if (!function_exists('curl_init')) {
        return ['ok' => false, 'error' => 'cURL extension missing'];
    }
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 4);
    curl_setopt($ch, CURLOPT_TIMEOUT, $timeout);
    if (defined('CURL_IPRESOLVE_V4')) curl_setopt($ch, CURLOPT_IPRESOLVE, CURL_IPRESOLVE_V4);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);

    $ca_candidates = [
        '/etc/pki/tls/certs/ca-bundle.crt',
        '/etc/ssl/certs/ca-certificates.crt',
        'C:/Program Files/Git/mingw64/etc/ssl/certs/ca-bundle.crt',
        'C:/Program Files/Git/usr/ssl/certs/ca-bundle.crt'
    ];
    foreach ($ca_candidates as $ca) {
        if (is_file($ca)) {
            curl_setopt($ch, CURLOPT_CAINFO, $ca);
            break;
        }
    }

    if ($payload !== null) {
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        $headers[] = 'Content-Type: application/json';
    }
    if (!empty($headers)) {
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    }
    $raw = curl_exec($ch);
    $err = curl_error($ch);
    $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $decoded = is_string($raw) ? json_decode($raw, true) : null;

    if (is_array($decoded)) {
        return array_merge(['http_code' => $code], $decoded);
    }
    return ['ok' => false, 'http_code' => $code, 'error' => $err ?: 'Invalid API response', 'raw' => substr((string)$raw, 0, 200)];
}

function tg_api_call(string $token, string $method, array $payload = []): array {
    $token = trim($token);
    if ($token === '') return ['ok' => false, 'description' => 'Telegram Bot Token is empty'];
    return beu_bot_curl_json("https://api.telegram.org/bot{$token}/{$method}", $payload ?: null, [], 8);
}

function wa_send_text_message(string $token, string $phone_number_id, string $to, string $body): array {
    $token = trim($token);
    $phone_number_id = trim($phone_number_id);
    if ($token === '' || $phone_number_id === '' || $to === '') {
        return ['ok' => false, 'error' => 'Missing WhatsApp Cloud API credentials'];
    }
    $url = "https://graph.facebook.com/v20.0/{$phone_number_id}/messages";
    $res = beu_bot_curl_json($url, [
        'messaging_product' => 'whatsapp',
        'recipient_type' => 'individual',
        'to' => $to,
        'type' => 'text',
        'text' => ['preview_url' => true, 'body' => $body]
    ], ["Authorization: Bearer {$token}"], 8);
    return $res;
}

function beu_format_selective_bundle(
    PDO $db,
    string $branch,
    int $sem,
    string $cat,
    string $base_url,
    string $access_mode = 'hybrid',
    string $paid_join_url = ''
): array {
    $branch = strtoupper(trim($branch));
    $branches = get_beu_branches();
    if (!isset($branches[$branch])) $branch = 'CSE';
    $sem = max(1, min(8, $sem));
    $cat = strtolower(trim($cat));
    if (!in_array($cat, ['syllabus', 'pyq', 'organizer', 'notes', 'book'], true)) $cat = 'syllabus';

    $cat_labels = [
        'syllabus' => 'Official Syllabus (All 3 Regulations)',
        'pyq' => 'PYQ Question Papers',
        'organizer' => 'Solved Organizers',
        'notes' => 'Handwritten Notes',
        'book' => 'Reference Books'
    ];

    $text_lines = [];
    $wa_lines = [];
    $items_out = [];

    // Find matching portal course for upsell/redirect
    $course_row = null;
    try {
        $cs = $db->query("SELECT id, title, price, category FROM courses ORDER BY price DESC, id ASC")->fetchAll();
        foreach ($cs as $c) {
            $hay = strtoupper($c['title'] . ' ' . $c['category']);
            if (strpos($hay, $branch) !== false || ($branch === 'AI/ML' && strpos($hay, 'CSE') !== false)) {
                if (preg_match("/\b$sem\b/", $hay) || ($sem <= 2 && strpos($hay, '1') !== false)) {
                    $course_row = $c;
                    break;
                }
                if (!$course_row) $course_row = $c;
            }
        }
    } catch (Exception $e) {}

    $course_url = $course_row
        ? $base_url . '/buy.php?id=' . (int)$course_row['id']
        : $base_url . '/courses.php';

    if ($cat === 'syllabus') {
        $catalog = get_beu_syllabus_catalog();
        $subjects = $catalog[$branch][$sem] ?? [];
        $text_lines[] = "<b>BEU Bihar • {$branch} Semester {$sem} — {$cat_labels['syllabus']}</b>";
        $wa_lines[] = "*BEU Bihar • {$branch} Semester {$sem} — Official Syllabus*";

        $count = 0;
        foreach ($subjects as $s) {
            if ($count >= 12) break;
            $code = htmlspecialchars($s['code'] ?? '');
            $name = htmlspecialchars($s['name'] ?? '');
            $era = htmlspecialchars($s['era'] ?? 'BEU');
            $alias = !empty($s['pyq_alias']) ? " (Old: " . htmlspecialchars($s['pyq_alias']) . ")" : '';
            $text_lines[] = "• <code>{$code}</code>{$alias} — {$name} <i>[{$era}]</i>";
            $wa_lines[] = "• {$s['code']}: {$s['name']} [{$era}]";
            $count++;
        }

        // Official Drive Syllabus PDFs for Sem 1 across 3 eras
        $drive_links = get_beu_drive_syllabus_links();
        $map_key = ($branch === 'CE') ? 'Civil Engineering' : (($branch === 'ME') ? 'Mechanical Engineering' : (($branch === 'EE') ? 'Electrical Engineering' : (($branch === 'ECE') ? 'Electronics & Communication' : (($branch === 'AI/ML') ? 'CSE (AI & ML)' : 'Computer Science (CSE)'))));
        foreach (['2026-2030', '2024-2028', '2018-2023'] as $era_k) {
            $u = $drive_links['1st'][$era_k][$map_key] ?? '';
            if ($u !== '' && $sem <= 2) {
                $text_lines[] = "📄 <a href=\"" . htmlspecialchars($u) . "\">Download {$era_k} Official Syllabus PDF</a>";
                $wa_lines[] = "PDF ({$era_k}): {$u}";
            }
        }

        // Also include scraped syllabus PDFs from organizers_db
        try {
            $stmt = $db->prepare("SELECT title, file_url FROM organizers_db WHERE doc_category = 'syllabus' AND branch = ? AND semester = ? ORDER BY id DESC LIMIT 4");
            $stmt->execute([$branch, $sem]);
            foreach ($stmt->fetchAll() as $row) {
                $text_lines[] = "📥 <a href=\"" . htmlspecialchars($row['file_url']) . "\">" . htmlspecialchars($row['title']) . "</a>";
                $wa_lines[] = "• {$row['title']}: {$row['file_url']}";
            }
        } catch (Exception $e) {}
    } else {
        $text_lines[] = "<b>BEU Bihar • {$branch} Semester {$sem} — {$cat_labels[$cat]}</b>";
        $wa_lines[] = "*BEU Bihar • {$branch} Semester {$sem} — {$cat_labels[$cat]}*";

        try {
            $stmt = $db->prepare("SELECT id, subject, title, paper_year, file_url FROM organizers_db WHERE doc_category = ? AND branch = ? AND semester = ? ORDER BY id DESC LIMIT 8");
            $stmt->execute([$cat, $branch, $sem]);
            $rows = $stmt->fetchAll();
            if (empty($rows) && $sem <= 2) {
                $stmt2 = $db->prepare("SELECT id, subject, title, paper_year, file_url FROM organizers_db WHERE doc_category = ? AND semester = ? ORDER BY id DESC LIMIT 6");
                $stmt2->execute([$cat, $sem]);
                $rows = $stmt2->fetchAll();
            }

            if ($access_mode === 'paid' && !empty($rows)) {
                $text_lines[] = "🔒 <b>" . count($rows) . " Verified {$cat_labels[$cat]} ready</b> in the VIP / Paid Vault.";
                foreach (array_slice($rows, 0, 4) as $r) {
                    $text_lines[] = "• " . htmlspecialchars($r['title']);
                    $wa_lines[] = "• " . $r['title'];
                }
                $vip_link = $paid_join_url !== '' ? $paid_join_url : $course_url;
                $text_lines[] = "\n👉 <a href=\"" . htmlspecialchars($vip_link) . "\">Unlock Full PDFs &amp; Course Bundle</a>";
                $wa_lines[] = "\nUnlock PDFs: {$vip_link}";
            } else {
                $max_free = ($access_mode === 'hybrid' && $cat !== 'pyq') ? 3 : 8;
                foreach (array_slice($rows, 0, $max_free) as $r) {
                    $yr = !empty($r['paper_year']) ? " (" . htmlspecialchars($r['paper_year']) . ")" : '';
                    $text_lines[] = "📄 <a href=\"" . htmlspecialchars($r['file_url']) . "\">" . htmlspecialchars($r['title']) . "</a>{$yr}";
                    $wa_lines[] = "• {$r['title']}: {$r['file_url']}";
                    $items_out[] = $r;
                }
                if ($access_mode === 'hybrid' && count($rows) > $max_free) {
                    $text_lines[] = "\n🔒 +" . (count($rows) - $max_free) . " more premium files available in Full Study Pack:";
                    $text_lines[] = "👉 <a href=\"" . htmlspecialchars($paid_join_url ?: $course_url) . "\">Unlock Full {$branch} Sem-{$sem} Pack</a>";
                }
                if (empty($rows)) {
                    $text_lines[] = "No {$cat} PDFs cached in this exact slot yet. Search online or browse full Study Hub below:";
                    $wa_lines[] = "Browse {$branch} Sem-{$sem}: {$base_url}/organizers.php?branch=" . urlencode($branch) . "&sem={$sem}";
                }
            }
        } catch (Exception $e) {}
    }

    $portal_url = ($cat === 'syllabus')
        ? "{$base_url}/syllabus.php?branch=" . urlencode($branch) . "&sem={$sem}"
        : "{$base_url}/organizers.php?branch=" . urlencode($branch) . "&sem={$sem}&doc_type={$cat}";

    return [
        'telegram_html' => implode("\n", $text_lines),
        'whatsapp_text' => implode("\n", $wa_lines) . "\n\nOpen in Web App: {$portal_url}",
        'portal_url' => $portal_url,
        'course_url' => $course_url,
        'items_count' => count($items_out)
    ];
}

function beu_search_resources_text(PDO $db, string $query, string $base_url): array {
    $q = trim($query);
    if ($q === '') {
        return ['telegram_html' => 'Send a keyword like <code>/search Thermodynamics</code> or <code>/search DSA</code>.', 'whatsapp_text' => 'Reply with: search Thermodynamics'];
    }
    $tg = ["<b>Search Results for: " . htmlspecialchars($q) . "</b>"];
    $wa = ["*Search Results for: {$q}*"];
    $found = 0;

    try {
        $like = '%' . $q . '%';
        $stmt = $db->prepare("SELECT branch, semester, doc_category, title, file_url FROM organizers_db WHERE title LIKE ? OR subject LIKE ? ORDER BY id DESC LIMIT 6");
        $stmt->execute([$like, $like]);
        foreach ($stmt->fetchAll() as $r) {
            $tag = strtoupper($r['doc_category'] ?: 'PDF');
            $tg[] = "📄 <b>[{$r['branch']} S{$r['semester']} {$tag}]</b> <a href=\"" . htmlspecialchars($r['file_url']) . "\">" . htmlspecialchars($r['title']) . "</a>";
            $wa[] = "[{$r['branch']} S{$r['semester']} {$tag}] {$r['title']}: {$r['file_url']}";
            $found++;
        }
    } catch (Exception $e) {}

    if ($found === 0) {
        $tg[] = "No local PDF matched directly yet. Browse or search full portal:";
        $wa[] = "Explore portal:";
    }
    $search_url = $base_url . '/organizers.php?q=' . urlencode($q);
    $tg[] = "\n🔎 <a href=\"" . htmlspecialchars($search_url) . "\">Open Full Library Search</a>";
    $wa[] = "\nOpen Full Library: {$search_url}";
    return ['telegram_html' => implode("\n", $tg), 'whatsapp_text' => implode("\n", $wa)];
}

function tg_broadcast_latest(
    PDO $db,
    string $kind,
    string $base_url,
    int $ref_id = 0,
    string $branch = 'CSE',
    int $sem = 1,
    string $custom_msg = '',
    bool $send_telegram = true
): array {
    $cfg = get_bot_automation_config($db);
    $tg_html = '';
    $wa_text = '';
    $cta_url = $base_url;
    $cta_label = 'Open BEU Bihar App';

    if ($kind === 'notice') {
        $row = null;
        if ($ref_id > 0) {
            $s = $db->prepare("SELECT * FROM notices_db WHERE id = ? LIMIT 1");
            $s->execute([$ref_id]);
            $row = $s->fetch();
        } else {
            $row = $db->query("SELECT * FROM notices_db ORDER BY id DESC LIMIT 1")->fetch();
        }
        if ($row) {
            $tg_html = "📢 <b>BEU Official Notice ({$row['category']})</b>\n\n"
                . "<b>" . htmlspecialchars($row['title']) . "</b>\n"
                . "📅 Date: " . htmlspecialchars($row['date']) . " | Ref: <code>" . htmlspecialchars($row['ref_no']) . "</code>\n\n"
                . htmlspecialchars(mb_substr((string)$row['description'], 0, 260));
            $wa_text = "*BEU Official Notice ({$row['category']})*\n{$row['title']}\nDate: {$row['date']} | Ref: {$row['ref_no']}\n\n{$row['description']}\n\nView Details: {$base_url}/notices.php";
            $cta_url = !empty($row['pdf_url']) ? $row['pdf_url'] : ($base_url . '/notices.php');
            $cta_label = !empty($row['pdf_url']) ? 'Download Notice PDF' : 'View Notice Board';
        }
    } elseif ($kind === 'course') {
        $row = null;
        if ($ref_id > 0) {
            $s = $db->prepare("SELECT * FROM courses WHERE id = ? LIMIT 1");
            $s->execute([$ref_id]);
            $row = $s->fetch();
        } else {
            $row = $db->query("SELECT * FROM courses ORDER BY id DESC LIMIT 1")->fetch();
        }
        if ($row) {
            $price_str = ((float)$row['price'] <= 0) ? 'FREE' : ('₹' . number_format((float)$row['price'], 0));
            $cta_url = $base_url . '/buy.php?id=' . (int)$row['id'];
            $cta_label = 'Enroll / Open Course (' . $price_str . ')';
            $tg_html = "🎓 <b>New Study Course Updated on BEU Bihar</b>\n\n"
                . "<b>" . htmlspecialchars($row['title']) . "</b>\n"
                . "🏷 Category: " . htmlspecialchars($row['category']) . " • Price: <b>{$price_str}</b>\n\n"
                . htmlspecialchars(mb_substr((string)$row['description'], 0, 240));
            $wa_text = "*New Study Course Updated!*\n{$row['title']}\nCategory: {$row['category']} | Price: {$price_str}\n\n{$row['description']}\n\nOpen Course: {$cta_url}";
        }
    } elseif ($kind === 'bundle') {
        $bundle = beu_format_selective_bundle($db, $branch, $sem, 'syllabus', $base_url, $cfg['telegram_access_mode'], $cfg['telegram_paid_join_url']);
        $tg_html = $bundle['telegram_html'];
        $wa_text = $bundle['whatsapp_text'];
        $cta_url = $bundle['portal_url'];
        $cta_label = "Explore {$branch} Sem-{$sem} Hub";
    } else {
        $clean = trim($custom_msg) ?: 'New PYQs, Organizers & Syllabus PDFs added to BEU Bihar EdTech!';
        $tg_html = "🚀 <b>BEU Bihar Update</b>\n\n" . nl2br(htmlspecialchars($clean));
        $wa_text = "*BEU Bihar Update*\n\n{$clean}\n\nVisit Portal: {$base_url}";
    }

    $tg_res = ['ok' => false, 'skipped' => true, 'reason' => 'Telegram Bot Token / Channel ID not configured yet'];
    if ($send_telegram && $tg_html !== '' && $cfg['telegram_bot_token'] !== '' && $cfg['telegram_channel_id'] !== '') {
        $tg_res = tg_api_call($cfg['telegram_bot_token'], 'sendMessage', [
            'chat_id' => $cfg['telegram_channel_id'],
            'text' => $tg_html,
            'parse_mode' => 'HTML',
            'disable_web_page_preview' => false,
            'reply_markup' => [
                'inline_keyboard' => [
                    [['text' => $cta_label, 'url' => $cta_url]],
                    [['text' => '🤖 Open Selective Study Bot', 'url' => ($cfg['telegram_bot_username'] ? 'https://t.me/' . ltrim($cfg['telegram_bot_username'], '@') : $base_url . '/organizers.php')]]
                ]
            ]
        ]);
    }

    return [
        'telegram_html' => $tg_html,
        'telegram_result' => $tg_res,
        'whatsapp_text' => $wa_text,
        'whatsapp_share_url' => 'https://wa.me/?text=' . rawurlencode($wa_text)
    ];
}
