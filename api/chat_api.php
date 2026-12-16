<?php
// /api/chat_api.php
// JSON REST Engine for BEU Connect (WhatsApp-style Group & Friend Chat + NSFW/Video Moderation + Privacy Controls)

require_once __DIR__ . '/../common/config.php';
require_once __DIR__ . '/../common/chat_helper.php';

header('Content-Type: application/json; charset=utf-8');

if (!is_student_logged_in()) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'error' => 'Please login first.']);
    exit;
}

ensure_chat_schema($db);
seed_default_branch_rooms($db);

$uid = intval($_SESSION['user_id']);
$cfg = get_chat_admin_settings($db);

if (($cfg['chat_enabled'] ?? '1') !== '1') {
    echo json_encode(['ok' => false, 'chat_disabled' => true, 'error' => 'Community chat is temporarily paused by Admin.']);
    exit;
}

$ust = $db->prepare("SELECT * FROM users WHERE id = ? LIMIT 1");
$ust->execute([$uid]);
$me = $ust->fetch();
if (!$me) {
    echo json_encode(['ok' => false, 'error' => 'Account not found.']);
    exit;
}
if (intval($me['chat_banned'] ?? 0) === 1) {
    echo json_encode(['ok' => false, 'banned' => true, 'error' => 'Your chat access was suspended due to policy violations. Contact support.']);
    exit;
}

$is_profile_done = user_has_complete_profile($me);
$is_profile_ok = $is_profile_done && ((($cfg['chat_require_profile_approval'] ?? '0') !== '1') || intval($me['profile_approved'] ?? 0) === 1);

$action = $_REQUEST['action'] ?? 'init_state';

// Helper to verify friendship between two users
$get_friendship = function(int $a, int $b) use ($db): string {
    if ($a === $b) return 'self';
    $st = $db->prepare("SELECT status, user_a FROM chat_friends WHERE (user_a = ? AND user_b = ?) OR (user_a = ? AND user_b = ?) ORDER BY id DESC LIMIT 1");
    $st->execute([$a, $b, $b, $a]);
    $row = $st->fetch();
    if (!$row) return 'none';
    if ($row['status'] === 'pending' && intval($row['user_a']) === $a) return 'outgoing';
    return $row['status']; // 'pending' (incoming) | 'accepted' | 'blocked'
};

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf_hdr = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    if (!isset($_POST['csrf_token']) && $csrf_hdr !== '') {
        $_POST['csrf_token'] = $csrf_hdr;
    }
    if (!verify_csrf()) {
        http_response_code(403);
        echo json_encode(['ok' => false, 'error' => 'Security session expired. Refresh page.']);
        exit;
    }

    if (!$is_profile_ok) {
        echo json_encode([
            'ok' => false,
            'need_profile' => true,
            'error' => !$is_profile_done
                ? 'Please complete your mandatory Student Profile (Name, College, Branch, Semester, Bio) before chatting.'
                : 'Your profile is pending Admin verification before you can post.'
        ]);
        exit;
    }

    if ($action === 'send_message') {
        $room_type = ($_POST['room_type'] ?? 'group') === 'dm' ? 'dm' : 'group';
        $group_id = intval($_POST['group_id'] ?? 0);
        $recipient_id = intval($_POST['recipient_id'] ?? 0);
        $body = trim((string)($_POST['body'] ?? ''));

        $strict = ($cfg['chat_nsfw_strict'] ?? '1') === '1';
        $mod = moderate_chat_content($body, $_FILES['attachment']['name'] ?? '', $strict);
        if (!$mod['allowed']) {
            // Record strike + log blocked attempt cleanly
            $strikes = intval($me['chat_strikes'] ?? 0) + 1;
            $ban_now = ($strikes >= 4) ? 1 : intval($me['chat_banned'] ?? 0);
            $db->prepare("UPDATE users SET chat_strikes = ?, chat_banned = ? WHERE id = ?")->execute([$strikes, $ban_now, $uid]);
            $db->prepare("INSERT INTO chat_messages (room_type, group_id, sender_id, recipient_id, msg_type, body, moderation_status, flag_reason) VALUES (?, ?, ?, ?, 'text', ?, 'blocked', ?)")
               ->execute([$room_type, $group_id, $uid, $recipient_id, substr($body, 0, 250), $mod['reason']]);
            echo json_encode(['ok' => false, 'moderated' => true, 'error' => $mod['reason'] . " (Warning strike {$strikes}/4)"]);
            exit;
        }

        if ($room_type === 'group') {
            $g = $db->prepare("SELECT * FROM chat_groups WHERE id = ? AND status = 'approved' LIMIT 1");
            $g->execute([$group_id]);
            if (!$g->fetch()) {
                echo json_encode(['ok' => false, 'error' => 'Group is unavailable or pending Admin approval.']);
                exit;
            }
        } else {
            if ($recipient_id <= 0 || $recipient_id === $uid) {
                echo json_encode(['ok' => false, 'error' => 'Invalid recipient.']);
                exit;
            }
            if ($get_friendship($uid, $recipient_id) !== 'accepted') {
                echo json_encode(['ok' => false, 'error' => 'Accept friend request first to start a direct chat.']);
                exit;
            }
        }

        $msg_type = 'text';
        $file_id = 0;
        $att_name = '';
        if (!empty($_FILES['attachment']) && ($_FILES['attachment']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            $up = validate_and_store_chat_file($db, $uid, $_FILES['attachment'], $cfg, false);
            if (!$up['ok']) {
                echo json_encode(['ok' => false, 'error' => $up['error']]);
                exit;
            }
            $file_id = $up['file_id'];
            $att_name = $up['filename'];
            $msg_type = $up['kind'];
        }

        if ($body === '' && $file_id === 0) {
            echo json_encode(['ok' => false, 'error' => 'Type a message or attach a PDF/image.']);
            exit;
        }

        $ins = $db->prepare("INSERT INTO chat_messages (room_type, group_id, sender_id, recipient_id, msg_type, body, file_id, attachment_name, moderation_status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'clean')");
        $ins->execute([$room_type, $group_id, $uid, $recipient_id, $msg_type, $body, $file_id, $att_name]);

        echo json_encode(['ok' => true, 'message_id' => (int)$db->lastInsertId()]);
        exit;
    }

    if ($action === 'create_group') {
        if (($cfg['chat_allow_groups'] ?? '1') !== '1') {
            echo json_encode(['ok' => false, 'error' => 'Group creation is currently disabled by Admin.']);
            exit;
        }
        $name = trim((string)($_POST['name'] ?? ''));
        $desc = trim((string)($_POST['description'] ?? ''));
        $br = strtoupper(trim((string)($_POST['branch'] ?? 'ALL')));
        $sem = max(0, min(8, intval($_POST['semester'] ?? 0)));

        $mod = moderate_chat_content($name . ' ' . $desc, '', true);
        if (!$mod['allowed']) {
            echo json_encode(['ok' => false, 'error' => $mod['reason']]);
            exit;
        }
        if (mb_strlen($name) < 3) {
            echo json_encode(['ok' => false, 'error' => 'Group name must be at least 3 characters.']);
            exit;
        }
        $status = (($cfg['chat_require_group_approval'] ?? '1') === '1') ? 'pending' : 'approved';
        $db->prepare("INSERT INTO chat_groups (name, description, branch, semester, is_official, created_by, status) VALUES (?, ?, ?, ?, 0, ?, ?)")
           ->execute([$name, $desc, $br, $sem, $uid, $status]);
        $gid = (int)$db->lastInsertId();
        $db->prepare("INSERT INTO chat_group_members (group_id, user_id, role) VALUES (?, ?, 'admin')")->execute([$gid, $uid]);

        echo json_encode([
            'ok' => true,
            'group_id' => $gid,
            'status' => $status,
            'message' => $status === 'pending' ? 'Group submitted! Admin will approve it shortly.' : 'Group created and active now!'
        ]);
        exit;
    }

    if ($action === 'friend_request') {
        $target = intval($_POST['target_id'] ?? 0);
        if ($target <= 0 || $target === $uid) {
            echo json_encode(['ok' => false, 'error' => 'Invalid classmate ID.']);
            exit;
        }
        $cur = $get_friendship($uid, $target);
        if ($cur === 'none') {
            $db->prepare("INSERT INTO chat_friends (user_a, user_b, status) VALUES (?, ?, 'pending')")->execute([$uid, $target]);
            echo json_encode(['ok' => true, 'message' => 'Friend request sent!']);
        } elseif ($cur === 'pending') {
            $db->prepare("UPDATE chat_friends SET status = 'accepted' WHERE user_a = ? AND user_b = ? AND status = 'pending'")->execute([$target, $uid]);
            echo json_encode(['ok' => true, 'message' => 'You are now friends! Start chatting cleanly.']);
        } else {
            echo json_encode(['ok' => true, 'message' => 'Already connected or pending.']);
        }
        exit;
    }

    if ($action === 'friend_respond') {
        $req_user = intval($_POST['target_id'] ?? 0);
        $decision = ($_POST['decision'] ?? 'accept') === 'reject' ? 'blocked' : 'accepted';
        $db->prepare("UPDATE chat_friends SET status = ? WHERE user_a = ? AND user_b = ? AND status = 'pending'")
           ->execute([$decision, $req_user, $uid]);
        echo json_encode(['ok' => true, 'decision' => $decision]);
        exit;
    }

    if ($action === 'delete_message') {
        $mid = intval($_POST['message_id'] ?? 0);
        $db->prepare("DELETE FROM chat_messages WHERE id = ? AND sender_id = ?")->execute([$mid, $uid]);
        echo json_encode(['ok' => true]);
        exit;
    }

    if ($action === 'report_message') {
        $mid = intval($_POST['message_id'] ?? 0);
        $reason = trim((string)($_POST['reason'] ?? 'Inappropriate / spam message'));
        if ($mid > 0) {
            $db->prepare("INSERT INTO chat_reports (message_id, reporter_id, reason, status) VALUES (?, ?, ?, 'open')")->execute([$mid, $uid, substr($reason, 0, 200)]);
            $db->prepare("UPDATE chat_messages SET moderation_status = 'flagged', flag_reason = ? WHERE id = ?")->execute([substr($reason, 0, 200), $mid]);
        }
        echo json_encode(['ok' => true, 'message' => 'Reported cleanly to Admin moderation queue.']);
        exit;
    }
}

// GET endpoints
if ($action === 'fetch_messages') {
    $room_type = ($_GET['room_type'] ?? 'group') === 'dm' ? 'dm' : 'group';
    $group_id = intval($_GET['group_id'] ?? 0);
    $peer_id = intval($_GET['peer_id'] ?? 0);

    if ($room_type === 'group') {
        $stmt = $db->prepare("
            SELECT m.*, u.name, u.branch, u.semester, u.college_name, u.avatar_file_id, u.avatar_status
            FROM chat_messages m
            JOIN users u ON u.id = m.sender_id
            WHERE m.room_type = 'group' AND m.group_id = ? AND m.moderation_status != 'blocked'
            ORDER BY m.id DESC LIMIT 60
        ");
        $stmt->execute([$group_id]);
    } else {
        if ($get_friendship($uid, $peer_id) !== 'accepted') {
            echo json_encode(['ok' => false, 'error' => 'Not connected as friends.']);
            exit;
        }
        $stmt = $db->prepare("
            SELECT m.*, u.name, u.branch, u.semester, u.college_name, u.avatar_file_id, u.avatar_status
            FROM chat_messages m
            JOIN users u ON u.id = m.sender_id
            WHERE m.room_type = 'dm' AND m.moderation_status != 'blocked'
              AND ((m.sender_id = ? AND m.recipient_id = ?) OR (m.sender_id = ? AND m.recipient_id = ?))
            ORDER BY m.id DESC LIMIT 60
        ");
        $stmt->execute([$uid, $peer_id, $peer_id, $uid]);
    }

    $rows = array_reverse($stmt->fetchAll());
    $out = [];
    foreach ($rows as $r) {
        $av_ok = (intval($r['avatar_file_id'] ?? 0) > 0 && (($r['avatar_status'] ?? 'approved') === 'approved' || intval($r['sender_id']) === $uid));
        $out[] = [
            'id' => (int)$r['id'],
            'is_mine' => intval($r['sender_id']) === $uid,
            'sender_id' => (int)$r['sender_id'],
            'sender_name' => $r['name'],
            'sender_tag' => trim(($r['branch'] ?: 'BEU') . ($r['semester'] ? ' S' . $r['semester'] : '')),
            'avatar_url' => $av_ok ? ('api/chat_file.php?id=' . (int)$r['avatar_file_id']) : '',
            'msg_type' => $r['msg_type'],
            'body' => $r['body'],
            'file_id' => (int)$r['file_id'],
            'file_url' => intval($r['file_id']) > 0 ? ('api/chat_file.php?id=' . (int)$r['file_id']) : '',
            'attachment_name' => $r['attachment_name'],
            'time' => date('h:i A', strtotime($r['created_at'] ?: 'now'))
        ];
    }
    echo json_encode(['ok' => true, 'messages' => $out], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($action === 'discover_users') {
    $q = trim((string)($_GET['q'] ?? ''));
    $sql = "SELECT * FROM users WHERE id != ? AND profile_completed = 1 AND chat_banned = 0";
    $params = [$uid];
    if ($q !== '') {
        $sql .= " AND (name LIKE ? OR branch LIKE ? OR college_name LIKE ?)";
        $lk = '%' . $q . '%';
        array_push($params, $lk, $lk, $lk);
    }
    $sql .= " ORDER BY id DESC LIMIT 30";
    $st = $db->prepare($sql);
    $st->execute($params);
    $list = [];
    foreach ($st->fetchAll() as $u) {
        $rel = $get_friendship($uid, (int)$u['id']);
        $masked = apply_user_privacy_mask($u, $rel === 'accepted', false);
        $masked['relation'] = $rel;
        $list[] = $masked;
    }
    echo json_encode(['ok' => true, 'users' => $list], JSON_UNESCAPED_UNICODE);
    exit;
}

// Default: init_state
$groups = $db->query("SELECT * FROM chat_groups WHERE status = 'approved' ORDER BY is_official DESC, id ASC")->fetchAll();

// Friends & pending incoming requests
$friends_rows = $db->prepare("SELECT * FROM chat_friends WHERE (user_a = ? OR user_b = ?) ORDER BY id DESC");
$friends_rows->execute([$uid, $uid]);
$friends = [];
$incoming = [];
foreach ($friends_rows->fetchAll() as $fr) {
    $other_id = (intval($fr['user_a']) === $uid) ? intval($fr['user_b']) : intval($fr['user_a']);
    $uo = $db->prepare("SELECT * FROM users WHERE id = ? LIMIT 1");
    $uo->execute([$other_id]);
    $u_row = $uo->fetch();
    if (!$u_row) continue;
    if ($fr['status'] === 'accepted') {
        $friends[] = apply_user_privacy_mask($u_row, true, false);
    } elseif ($fr['status'] === 'pending' && intval($fr['user_b']) === $uid) {
        $incoming[] = apply_user_privacy_mask($u_row, false, false);
    }
}

echo json_encode([
    'ok' => true,
    'me' => apply_user_privacy_mask($me, true, true),
    'profile_completed' => $is_profile_done,
    'profile_approved' => $is_profile_ok,
    'settings' => [
        'allow_groups' => ($cfg['chat_allow_groups'] ?? '1') === '1',
        'allow_docs' => ($cfg['chat_allow_docs'] ?? '1') === '1',
        'allow_images' => ($cfg['chat_allow_images'] ?? '1') === '1',
        'max_file_kb' => intval($cfg['chat_max_file_kb'] ?? 768)
    ],
    'groups' => $groups,
    'friends' => $friends,
    'incoming_requests' => $incoming
], JSON_UNESCAPED_UNICODE);
