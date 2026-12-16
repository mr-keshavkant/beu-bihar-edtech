<?php
// /common/chat_helper.php
// BEU Connect WhatsApp-style Chat, Groups, Friends, Complete Mandatory Profiles,
// Privacy Visibility Engine, Strict Video Block & NSFW/Pornography Content Moderation

require_once __DIR__ . '/telegram_helper.php';

function ensure_chat_schema(PDO $db): void {
    static $done = false;
    $flag = sys_get_temp_dir() . '/beu_chat_schema_v3_' . md5(DB_TYPE . '|' . DB_HOST . '|' . DB_NAME) . '.done';
    if ($done || !empty($_SESSION['chat_schema_v3']) || file_exists($flag)) {
        $done = true;
        return;
    }
    $done = true;

    ensure_bot_config_schema($db);

    try {
        if (DB_TYPE === 'sqlite') {
            $cols = array_column($db->query("PRAGMA table_info(users)")->fetchAll(), 'name');
        } else {
            $cols = array_column($db->query("SHOW COLUMNS FROM users")->fetchAll(), 'Field');
        }
        $needed = [
            'college_name' => ["TEXT DEFAULT ''", "VARCHAR(180) DEFAULT ''"],
            'reg_no' => ["TEXT DEFAULT ''", "VARCHAR(50) DEFAULT ''"],
            'bio' => ["TEXT DEFAULT ''", "VARCHAR(280) DEFAULT ''"],
            'avatar_file_id' => ["INTEGER DEFAULT 0", "INT DEFAULT 0"],
            'avatar_status' => ["TEXT DEFAULT 'approved'", "VARCHAR(20) DEFAULT 'approved'"],
            'profile_completed' => ["INTEGER DEFAULT 0", "TINYINT(1) DEFAULT 0"],
            'profile_approved' => ["INTEGER DEFAULT 1", "TINYINT(1) DEFAULT 1"],
            'privacy_json' => ["TEXT DEFAULT ''", "TEXT"],
            'chat_banned' => ["INTEGER DEFAULT 0", "TINYINT(1) DEFAULT 0"],
            'chat_strikes' => ["INTEGER DEFAULT 0", "INT DEFAULT 0"],
            'last_seen_at' => ["INTEGER DEFAULT 0", "BIGINT DEFAULT 0"]
        ];
        foreach ($needed as $col => [$sqDef, $myDef]) {
            if (!in_array($col, $cols, true)) {
                $db->exec("ALTER TABLE users ADD COLUMN $col " . (DB_TYPE === 'sqlite' ? $sqDef : $myDef));
            }
        }
    } catch (Exception $e) {}

    try {
        if (DB_TYPE === 'sqlite') {
            $db->exec("CREATE TABLE IF NOT EXISTS chat_files (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                uploader_id INTEGER NOT NULL,
                filename TEXT NOT NULL,
                mime_type TEXT NOT NULL,
                file_size INTEGER NOT NULL DEFAULT 0,
                blob_data TEXT NOT NULL,
                is_avatar INTEGER DEFAULT 0,
                status TEXT DEFAULT 'approved',
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP
            )");
            $db->exec("CREATE TABLE IF NOT EXISTS chat_friends (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                user_a INTEGER NOT NULL,
                user_b INTEGER NOT NULL,
                status TEXT NOT NULL DEFAULT 'pending',
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP
            )");
            $db->exec("CREATE TABLE IF NOT EXISTS chat_groups (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                name TEXT NOT NULL,
                description TEXT DEFAULT '',
                branch TEXT DEFAULT 'ALL',
                semester INTEGER DEFAULT 0,
                is_official INTEGER DEFAULT 0,
                created_by INTEGER DEFAULT 0,
                status TEXT DEFAULT 'approved',
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP
            )");
            $db->exec("CREATE TABLE IF NOT EXISTS chat_group_members (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                group_id INTEGER NOT NULL,
                user_id INTEGER NOT NULL,
                role TEXT DEFAULT 'member',
                joined_at DATETIME DEFAULT CURRENT_TIMESTAMP
            )");
            $db->exec("CREATE TABLE IF NOT EXISTS chat_messages (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                room_type TEXT NOT NULL DEFAULT 'group',
                group_id INTEGER DEFAULT 0,
                sender_id INTEGER NOT NULL,
                recipient_id INTEGER DEFAULT 0,
                msg_type TEXT DEFAULT 'text',
                body TEXT NOT NULL DEFAULT '',
                file_id INTEGER DEFAULT 0,
                attachment_name TEXT DEFAULT '',
                moderation_status TEXT DEFAULT 'clean',
                flag_reason TEXT DEFAULT '',
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP
            )");
            $db->exec("CREATE TABLE IF NOT EXISTS chat_reports (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                message_id INTEGER NOT NULL,
                reporter_id INTEGER NOT NULL,
                reason TEXT DEFAULT '',
                status TEXT DEFAULT 'open',
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP
            )");
        } else {
            $db->exec("CREATE TABLE IF NOT EXISTS chat_files (
                id INT AUTO_INCREMENT PRIMARY KEY,
                uploader_id INT NOT NULL,
                filename VARCHAR(255) NOT NULL,
                mime_type VARCHAR(120) NOT NULL,
                file_size INT NOT NULL DEFAULT 0,
                blob_data MEDIUMTEXT NOT NULL,
                is_avatar TINYINT(1) DEFAULT 0,
                status VARCHAR(20) DEFAULT 'approved',
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
            $db->exec("CREATE TABLE IF NOT EXISTS chat_friends (
                id INT AUTO_INCREMENT PRIMARY KEY,
                user_a INT NOT NULL,
                user_b INT NOT NULL,
                status VARCHAR(20) NOT NULL DEFAULT 'pending',
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
            $db->exec("CREATE TABLE IF NOT EXISTS chat_groups (
                id INT AUTO_INCREMENT PRIMARY KEY,
                name VARCHAR(150) NOT NULL,
                description VARCHAR(300) DEFAULT '',
                branch VARCHAR(40) DEFAULT 'ALL',
                semester INT DEFAULT 0,
                is_official TINYINT(1) DEFAULT 0,
                created_by INT DEFAULT 0,
                status VARCHAR(20) DEFAULT 'approved',
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
            $db->exec("CREATE TABLE IF NOT EXISTS chat_group_members (
                id INT AUTO_INCREMENT PRIMARY KEY,
                group_id INT NOT NULL,
                user_id INT NOT NULL,
                role VARCHAR(20) DEFAULT 'member',
                joined_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
            $db->exec("CREATE TABLE IF NOT EXISTS chat_messages (
                id INT AUTO_INCREMENT PRIMARY KEY,
                room_type VARCHAR(10) NOT NULL DEFAULT 'group',
                group_id INT DEFAULT 0,
                sender_id INT NOT NULL,
                recipient_id INT DEFAULT 0,
                msg_type VARCHAR(15) DEFAULT 'text',
                body TEXT NOT NULL,
                file_id INT DEFAULT 0,
                attachment_name VARCHAR(255) DEFAULT '',
                moderation_status VARCHAR(20) DEFAULT 'clean',
                flag_reason VARCHAR(255) DEFAULT '',
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
            $db->exec("CREATE TABLE IF NOT EXISTS chat_reports (
                id INT AUTO_INCREMENT PRIMARY KEY,
                message_id INT NOT NULL,
                reporter_id INT NOT NULL,
                reason VARCHAR(255) DEFAULT '',
                status VARCHAR(20) DEFAULT 'open',
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        }
        if (DB_TYPE === 'sqlite') {
            $db->exec("CREATE INDEX IF NOT EXISTS idx_chat_msg_room ON chat_messages (room_type, group_id, recipient_id)");
        } else {
            $idx = $db->query("SHOW INDEX FROM chat_messages WHERE Key_name = 'idx_chat_msg_room'")->fetch();
            if (!$idx) $db->exec("ALTER TABLE chat_messages ADD INDEX idx_chat_msg_room (room_type, group_id, recipient_id)");
        }
        @file_put_contents($flag, 'ok');
        $_SESSION['chat_schema_v3'] = 1;
    } catch (Exception $e) {}
}

function get_chat_admin_settings(PDO $db, bool $refresh = false): array {
    static $cached = null;
    if ($cached !== null && !$refresh) return $cached;
    ensure_chat_schema($db);
    $cfg = [
        'chat_enabled' => '1',
        'chat_allow_groups' => '1',
        'chat_require_group_approval' => '1',
        'chat_require_profile_approval' => '0',
        'chat_require_avatar_approval' => '1',
        'chat_allow_docs' => '1',
        'chat_allow_images' => '1',
        'chat_block_videos' => '1',
        'chat_max_file_kb' => '768',
        'chat_nsfw_strict' => '1',
        'tg_wa_banner_enabled' => '1',
        'tg_wa_banner_delay_sec' => '5'
    ];
    try {
        foreach ($db->query("SELECT k, v FROM bot_automation_config")->fetchAll() as $r) {
            if (array_key_exists($r['k'], $cfg)) {
                $cfg[$r['k']] = (string)$r['v'];
            }
        }
    } catch (Exception $e) {}
    $cached = $cfg;
    return $cfg;
}

function seed_default_branch_rooms(PDO $db): void {
    ensure_chat_schema($db);
    try {
        $cnt = (int)$db->query("SELECT COUNT(*) FROM chat_groups WHERE is_official = 1")->fetchColumn();
        if ($cnt > 0) return;
        $rooms = [
            ['BEU All Campus Lobby', 'General announcements, Exam tips & Cross-branch discussion', 'ALL', 0],
            ['CSE & AI/ML Study Room', 'DSA, OS, DBMS, Python & BEU CSE/AI-ML doubts', 'CSE', 0],
            ['Civil Engineering (CE) Room', 'SOM, Survey, Concrete, Fluid Mechanics & GATE Civil', 'CE', 0],
            ['Mechanical Engineering (ME) Room', 'Thermodynamics, KOM, SOM & Manufacturing prep', 'ME', 0],
            ['Electrical & ECE Study Room', 'Circuit Theory, Machines, Signals & Digital Electronics', 'EE', 0]
        ];
        $ins = $db->prepare("INSERT INTO chat_groups (name, description, branch, semester, is_official, created_by, status) VALUES (?, ?, ?, ?, 1, 0, 'approved')");
        foreach ($rooms as $rm) $ins->execute($rm);
    } catch (Exception $e) {}
}

/**
 * Multi-layer NSFW / Pornography / Harassment / Video-Block Moderation Algorithm
 */
function moderate_chat_content(string $text, string $filename = '', bool $strict = true): array {
    // Block disallowed video extensions outright
    if ($filename !== '' && preg_match('/\.(?:mp4|mov|mkv|avi|webm|flv|wmv|3gp|m4v|mpeg|mpg)$/i', $filename)) {
        return ['allowed' => false, 'status' => 'blocked', 'reason' => 'Video uploads are strictly disabled in Chat. Share PDFs, Docs, or small study images only.'];
    }

    $raw = trim($text . ' ' . $filename);
    if ($raw === '') return ['allowed' => true, 'status' => 'clean', 'reason' => ''];

    // Normalize leetspeak & symbol obfuscations (p0rn -> porn, s.e.x -> sex, @ss -> ass)
    $norm = strtolower($raw);
    $norm = strtr($norm, ['0' => 'o', '1' => 'i', '3' => 'e', '4' => 'a', '@' => 'a', '$' => 's', '5' => 's', '!' => 'i']);
    $collapsed = preg_replace('/[^a-z0-9]/', '', $norm);
    $spaced = preg_replace('/\s+/', ' ', preg_replace('/[^a-z0-9\s]/', ' ', $norm));

    $explicit_terms = [
        'porn', 'porno', 'pornography', 'xxx', 'xvideos', 'xnxx', 'pornhub', 'redtube', 'xhamster',
        'brazzers', 'onlyfans', 'nsfw', 'nude', 'nudes', 'nudity', 'naked', 'sexchat', 'sext', 'sexting',
        'blowjob', 'handjob', 'boobs', 'tits', 'pussy', 'vagina', 'penis', 'cock', 'dick', 'cumshot',
        'masturbat', 'erotic', 'hentai', 'fetish', 'incest', 'rape', 'escort', 'callgirl', 'slut', 'whore',
        'randi', 'chut', 'lund', 'bhosdi', 'madarchod', 'behenchod', 'bhenchod', 'chudai', 'choot', 'gand',
        'gaand', 'lavda', 'lauda', 'sexyvideo', 'hotvideo', 'nangiphoto', 'nangi'
    ];

    foreach ($explicit_terms as $term) {
        if (strpos($collapsed, $term) !== false || preg_match('/\b' . preg_quote($term, '/') . '\b/', $spaced)) {
            return [
                'allowed' => false,
                'status' => 'blocked',
                'reason' => 'Blocked by automated safety filter: explicit, adult, or abusive content is strictly prohibited.'
            ];
        }
    }

    // Strict word boundary check for standalone "sex"
    if ($strict && preg_match('/\b(sex|horny|fuck|fucking|fucked|bastard|bitch|asshole|suck)\b/', $spaced)) {
        return [
            'allowed' => false,
            'status' => 'blocked',
            'reason' => 'Blocked by strict moderation: keep BEU study chats respectful and academic.'
        ];
    }

    // Flag suspicious adult external URLs
    if (preg_match('/(onlyfans\.com|pornhub\.com|xvideos\.com|xnxx\.com|chaturbate|stripchat|tinder)/i', $raw)) {
        return [
            'allowed' => false,
            'status' => 'blocked',
            'reason' => 'Blocked: adult or unauthorized external links are not allowed.'
        ];
    }

    return ['allowed' => true, 'status' => 'clean', 'reason' => ''];
}

function validate_and_store_chat_file(PDO $db, int $user_id, array $file, array $chat_cfg, bool $is_avatar = false): array {
    if (empty($file) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        return ['ok' => false, 'error' => 'No valid file received.'];
    }
    $orig_name = basename((string)($file['name'] ?? 'file'));
    $size = intval($file['size'] ?? 0);
    $tmp = $file['tmp_name'] ?? '';
    $max_kb = max(64, intval($chat_cfg['chat_max_file_kb'] ?? 768));

    if ($size <= 0 || $size > ($max_kb * 1024)) {
        return ['ok' => false, 'error' => "File size exceeds allowed limit ({$max_kb} KB max). Compress and retry."];
    }

    $ext = strtolower(pathinfo($orig_name, PATHINFO_EXTENSION));
    $video_exts = ['mp4', 'mov', 'mkv', 'avi', 'webm', 'flv', 'wmv', '3gp', 'm4v', 'mpeg', 'mpg'];
    if (in_array($ext, $video_exts, true)) {
        return ['ok' => false, 'error' => 'Videos are strictly blocked in Chat. Share small PDFs, notes, or images only.'];
    }

    $mod = moderate_chat_content('', $orig_name, ($chat_cfg['chat_nsfw_strict'] ?? '1') === '1');
    if (!$mod['allowed']) {
        return ['ok' => false, 'error' => $mod['reason']];
    }

    $mime = '';
    if (function_exists('finfo_open') && is_file($tmp)) {
        $fi = finfo_open(FILEINFO_MIME_TYPE);
        if ($fi) {
            $mime = (string)finfo_file($fi, $tmp);
            finfo_close($fi);
        }
    }
    if ($mime === '') $mime = (string)($file['type'] ?? 'application/octet-stream');

    if (stripos($mime, 'video/') === 0) {
        return ['ok' => false, 'error' => 'Video MIME streams are strictly disallowed.'];
    }

    $allowed_img_exts = ['jpg', 'jpeg', 'png', 'webp'];
    $allowed_doc_exts = ['pdf', 'txt', 'doc', 'docx', 'csv'];

    if ($is_avatar) {
        if (!in_array($ext, $allowed_img_exts, true) || !@getimagesize($tmp)) {
            return ['ok' => false, 'error' => 'Profile photo must be a valid JPG, PNG, or WEBP image.'];
        }
    } else {
        $is_img = in_array($ext, $allowed_img_exts, true);
        $is_doc = in_array($ext, $allowed_doc_exts, true);
        if (!$is_img && !$is_doc) {
            return ['ok' => false, 'error' => 'Only PDF, DOC, DOCX, TXT documents and JPG/PNG/WEBP images are permitted.'];
        }
        if ($is_img && ($chat_cfg['chat_allow_images'] ?? '1') !== '1') {
            return ['ok' => false, 'error' => 'Image uploads are currently disabled by Admin.'];
        }
        if ($is_doc && ($chat_cfg['chat_allow_docs'] ?? '1') !== '1') {
            return ['ok' => false, 'error' => 'Document uploads are currently disabled by Admin.'];
        }
        if ($is_img && !@getimagesize($tmp)) {
            return ['ok' => false, 'error' => 'Invalid or corrupted image file.'];
        }
    }

    $raw_bytes = @file_get_contents($tmp);
    if ($raw_bytes === false || $raw_bytes === '') {
        return ['ok' => false, 'error' => 'Could not read uploaded file bytes.'];
    }

    // Strict approval state
    $status = 'approved';
    if ($is_avatar && ($chat_cfg['chat_require_avatar_approval'] ?? '1') === '1') {
        $status = 'pending';
    }

    $ins = $db->prepare("INSERT INTO chat_files (uploader_id, filename, mime_type, file_size, blob_data, is_avatar, status) VALUES (?, ?, ?, ?, ?, ?, ?)");
    $ins->execute([
        $user_id,
        substr(preg_replace('/[^a-zA-Z0-9._ -]/', '_', $orig_name), 0, 180),
        substr($mime, 0, 100),
        $size,
        base64_encode($raw_bytes),
        $is_avatar ? 1 : 0,
        $status
    ]);
    $fid = (int)$db->lastInsertId();

    return [
        'ok' => true,
        'file_id' => $fid,
        'filename' => $orig_name,
        'kind' => in_array($ext, $allowed_img_exts, true) ? 'image' : 'doc',
        'status' => $status
    ];
}

function user_has_complete_profile(array $u): bool {
    return trim((string)($u['name'] ?? '')) !== ''
        && trim((string)($u['college_name'] ?? '')) !== ''
        && trim((string)($u['branch'] ?? '')) !== ''
        && intval($u['semester'] ?? 0) >= 1
        && intval($u['profile_completed'] ?? 0) === 1;
}

function get_user_privacy_map(array $u): array {
    $def = ['phone' => 'hidden', 'email' => 'friends', 'reg_no' => 'friends', 'bio' => 'public'];
    $raw = json_decode((string)($u['privacy_json'] ?? ''), true);
    if (!is_array($raw)) return $def;
    foreach ($def as $k => $v) {
        if (in_array($raw[$k] ?? '', ['public', 'friends', 'hidden'], true)) {
            $def[$k] = $raw[$k];
        }
    }
    return $def;
}

function touch_user_online_presence(PDO $db, int $uid): void {
    if ($uid <= 0) return;
    $now = time();
    if (($now - intval($_SESSION['last_seen_ping'] ?? 0)) < 45) return;
    $_SESSION['last_seen_ping'] = $now;
    try {
        $db->prepare("UPDATE users SET last_seen_at = ? WHERE id = ?")->execute([$now, $uid]);
    } catch (Exception $e) {}
}

function format_last_seen_label(int $last_seen): string {
    if ($last_seen <= 0) return 'Offline';
    $diff = time() - $last_seen;
    if ($diff <= 150) return 'Online';
    if ($diff < 3600) return max(1, (int)floor($diff / 60)) . 'm ago';
    if ($diff < 86400) return (int)floor($diff / 3600) . 'h ago';
    return date('d M', $last_seen);
}

function apply_user_privacy_mask(array $u, bool $is_friend = false, bool $is_self_or_admin = false): array {
    $priv = get_user_privacy_map($u);
    $canSee = function(string $field) use ($priv, $is_friend, $is_self_or_admin): bool {
        if ($is_self_or_admin) return true;
        $vis = $priv[$field] ?? 'hidden';
        if ($vis === 'public') return true;
        if ($vis === 'friends' && $is_friend) return true;
        return false;
    };

    $av_ok = ((int)($u['avatar_file_id'] ?? 0) > 0) && (($u['avatar_status'] ?? 'approved') === 'approved' || $is_self_or_admin);
    $ls = intval($u['last_seen_at'] ?? 0);

    return [
        'id' => (int)($u['id'] ?? 0),
        'name' => $u['name'] ?? 'BEU Student',
        'college_name' => $u['college_name'] ?? '',
        'branch' => $u['branch'] ?? '',
        'semester' => (int)($u['semester'] ?? 0),
        'bio' => $canSee('bio') ? ($u['bio'] ?? '') : 'Private profile bio',
        'reg_no' => $canSee('reg_no') ? ($u['reg_no'] ?? '') : '',
        'email' => $canSee('email') ? ($u['email'] ?? '') : '',
        'phone' => $canSee('phone') ? ($u['phone'] ?? '') : '',
        'avatar_url' => $av_ok ? ('api/chat_file.php?id=' . (int)$u['avatar_file_id']) : '',
        'avatar_pending' => ((int)($u['avatar_file_id'] ?? 0) > 0 && ($u['avatar_status'] ?? '') === 'pending'),
        'is_friend' => $is_friend,
        'is_online' => ($ls > 0 && (time() - $ls) <= 150),
        'last_seen_label' => format_last_seen_label($ls)
    ];
}
