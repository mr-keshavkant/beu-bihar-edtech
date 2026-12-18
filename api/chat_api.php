<?php
// /api/chat_api.php
// Complete JSON Engine for BEU Connect: Online Presence, Clickable Privacy Profiles,
// Friend Requests/Unfriend, Custom WhatsApp-style Study Groups + Members/Invites, Small Docs/Images & NSFW/Video Filter

require_once __DIR__ . '/../common/config.php';
require_once __DIR__ . '/../common/chat_helper.php';

header('Content-Type: application/json; charset=utf-8');

if (!is_student_logged_in() && !is_admin_logged_in()) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'error' => 'Please login first.']);
    exit;
}

ensure_chat_schema($db);
seed_default_branch_rooms($db);

$uid = intval($_SESSION['user_id'] ?? 0);
if ($uid <= 0 && is_admin_logged_in()) {
    // Allow Admin Studio account to use BEU Connect seamlessly with an auto-linked Moderator profile
    $adm_row = $db->query("SELECT id FROM users WHERE email = 'admin@beubihar.org.in' LIMIT 1")->fetch();
    if ($adm_row) {
        $uid = (int)$adm_row['id'];
    } else {
        try {
            $db->prepare("INSERT INTO users (name, phone, email, password, branch, semester, college_name, bio, profile_completed, profile_approved, email_verified) VALUES ('BEU Admin Mentor', '9999999999', 'admin@beubihar.org.in', ?, 'CSE', 1, 'BEU Patna Admin', 'Official Admin & Mentor', 1, 1, 1)")
               ->execute([password_hash('AdminChat#' . bin2hex(random_bytes(6)), PASSWORD_DEFAULT)]);
            $uid = (int)$db->lastInsertId();
        } catch (Exception $e) {
            $uid = (int)$db->query("SELECT id FROM users ORDER BY id ASC LIMIT 1")->fetchColumn();
        }
    }
}
if ($uid <= 0) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'error' => 'Student profile session not found. Please log in.']);
    exit;
}

$cfg = get_chat_admin_settings($db);
if (($cfg['chat_enabled'] ?? '1') !== '1') {
    @session_write_close();
    echo json_encode(['ok' => false, 'chat_disabled' => true, 'error' => 'Community chat is temporarily paused by Admin.']);
    exit;
}

$me = ($uid === (int)($_SESSION['user_id'] ?? 0)) ? get_current_student_row($db) : null;
if (!$me) {
    $ust = $db->prepare("SELECT * FROM users WHERE id = ? LIMIT 1");
    $ust->execute([$uid]);
    $me = $ust->fetch();
}
if (!$me) {
    @session_write_close();
    echo json_encode(['ok' => false, 'error' => 'Account not found.']);
    exit;
}

// Verify CSRF BEFORE closing session on POST, then release PHP session lock immediately for high concurrency
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf_hdr = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    if (!isset($_POST['csrf_token']) && $csrf_hdr !== '') $_POST['csrf_token'] = $csrf_hdr;
    if (!verify_csrf()) {
        @session_write_close();
        http_response_code(403);
        echo json_encode(['ok' => false, 'error' => 'Security session expired. Refresh page.']);
        exit;
    }
}
@session_write_close();

touch_user_online_presence($db, $uid, intval($me['last_seen_at'] ?? 0));

if (intval($me['chat_banned'] ?? 0) === 1) {
    echo json_encode(['ok' => false, 'banned' => true, 'error' => 'Your chat access was suspended due to policy violations.']);
    exit;
}

$is_profile_done = user_has_complete_profile($me);
$is_profile_ok = $is_profile_done && ((($cfg['chat_require_profile_approval'] ?? '0') !== '1') || intval($me['profile_approved'] ?? 0) === 1);
$action = $_REQUEST['action'] ?? 'init_state';

// Opportunistic low-overhead Auto-Clean sweep (runs at most once every 6 hours per container)
$ac_flag = sys_get_temp_dir() . '/beu_autoclean_ts_' . md5(DB_HOST . '|' . DB_NAME);
if (!file_exists($ac_flag) || (time() - (int)@filemtime($ac_flag)) > 21600) {
    @file_put_contents($ac_flag, (string)time());
    $r_msgs = max(0, intval($cfg['chat_retention_days'] ?? 30));
    $r_files = max(0, intval($cfg['chat_file_retention_days'] ?? 14));
    if ($r_msgs > 0 || $r_files > 0) {
        run_chat_storage_autoclean($db, $r_msgs, $r_files, false);
    }
}

$format_msg_row = function(array $r) use ($uid): array {
    $av_ok = (intval($r['avatar_file_id'] ?? 0) > 0 && (($r['avatar_status'] ?? 'approved') === 'approved' || intval($r['sender_id']) === $uid));
    $ls = intval($r['last_seen_at'] ?? 0);
    $ext_url = trim((string)($r['external_url'] ?? ''));
    $fid = intval($r['file_id'] ?? 0);
    $file_url = $ext_url !== '' ? $ext_url : ($fid > 0 ? ('api/chat_file.php?id=' . $fid) : '');
    return [
        'id' => (int)$r['id'],
        'is_mine' => intval($r['sender_id']) === $uid,
        'sender_id' => (int)$r['sender_id'],
        'sender_name' => $r['name'],
        'sender_tag' => trim(($r['branch'] ?: 'BEU') . ($r['semester'] ? ' S' . $r['semester'] : '')),
        'sender_online' => ($ls > 0 && (time() - $ls) <= 150),
        'avatar_url' => $av_ok ? ('api/chat_file.php?id=' . (int)$r['avatar_file_id']) : '',
        'msg_type' => $r['msg_type'],
        'body' => $r['body'],
        'file_id' => $fid,
        'file_url' => $file_url,
        'is_external' => ($ext_url !== ''),
        'attachment_name' => $r['attachment_name'] ?? '',
        'reply_to_id' => (int)($r['reply_to_id'] ?? 0),
        'reply_preview' => (string)($r['reply_preview'] ?? ''),
        'reactions' => summarize_chat_reactions($r['reactions_json'] ?? '', $uid),
        'edited_at' => (int)($r['edited_at'] ?? 0),
        'time' => date('h:i A', strtotime($r['created_at'] ?: 'now'))
    ];
};

$mark_room_read = function(string $room_key, int $last_id) use ($db, $uid): void {
    if ($room_key === '' || $last_id <= 0) return;
    try {
        $chk = $db->prepare("SELECT id, last_read_id FROM chat_reads WHERE user_id = ? AND room_key = ? LIMIT 1");
        $chk->execute([$uid, $room_key]);
        $ex = $chk->fetch();
        if ($ex) {
            if ($last_id > (int)$ex['last_read_id']) {
                $db->prepare("UPDATE chat_reads SET last_read_id = ? WHERE id = ?")->execute([$last_id, (int)$ex['id']]);
            }
        } else {
            $db->prepare("INSERT INTO chat_reads (user_id, room_key, last_read_id) VALUES (?, ?, ?)")->execute([$uid, $room_key, $last_id]);
        }
    } catch (Exception $e) {}
};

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
    if (!$is_profile_ok) {
        echo json_encode([
            'ok' => false,
            'need_profile' => true,
            'error' => !$is_profile_done
                ? 'Please complete your mandatory Student Profile before chatting.'
                : 'Your profile is pending Admin verification.'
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
            // Auto-record membership on first message
            $chk_m = $db->prepare("SELECT id FROM chat_group_members WHERE group_id = ? AND user_id = ? LIMIT 1");
            $chk_m->execute([$group_id, $uid]);
            if (!$chk_m->fetch()) {
                $db->prepare("INSERT INTO chat_group_members (group_id, user_id, role) VALUES (?, ?, 'member')")->execute([$group_id, $uid]);
            }
        } else {
            if ($recipient_id <= 0 || $recipient_id === $uid) {
                echo json_encode(['ok' => false, 'error' => 'Invalid recipient.']);
                exit;
            }
            if ($get_friendship($uid, $recipient_id) !== 'accepted') {
                echo json_encode(['ok' => false, 'error' => 'Accept or send a friend request first to chat directly.']);
                exit;
            }
        }

        $msg_type = 'text';
        $file_id = 0;
        $ext_url = '';
        $att_name = '';
        if (!empty($_FILES['attachment']) && ($_FILES['attachment']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            $up = validate_and_store_chat_file($db, $uid, $_FILES['attachment'], $cfg, false);
            if (!$up['ok']) {
                echo json_encode(['ok' => false, 'error' => $up['error']]);
                exit;
            }
            $file_id = $up['file_id'];
            $ext_url = (string)($up['external_url'] ?? '');
            $att_name = $up['filename'];
            $msg_type = $up['kind'];
        }

        if ($body === '' && $file_id === 0 && $ext_url === '') {
            echo json_encode(['ok' => false, 'error' => 'Type a message or attach a PDF/image.']);
            exit;
        }

        $reply_to_id = max(0, intval($_POST['reply_to_id'] ?? 0));
        $reply_preview = '';
        if ($reply_to_id > 0) {
            $rq = $db->prepare("SELECT m.id, m.body, m.attachment_name, m.room_type, m.group_id, m.sender_id, m.recipient_id, u.name FROM chat_messages m JOIN users u ON u.id = m.sender_id WHERE m.id = ? AND m.moderation_status != 'blocked' LIMIT 1");
            $rq->execute([$reply_to_id]);
            $rp = $rq->fetch();
            $same_room = $rp && $rp['room_type'] === $room_type && (
                ($room_type === 'group' && (int)$rp['group_id'] === $group_id) ||
                ($room_type === 'dm' && (((int)$rp['sender_id'] === $uid && (int)$rp['recipient_id'] === $recipient_id) || ((int)$rp['sender_id'] === $recipient_id && (int)$rp['recipient_id'] === $uid)))
            );
            if ($same_room) {
                $snip = trim((string)$rp['body']) ?: ('📎 ' . ($rp['attachment_name'] ?: 'Attachment'));
                $reply_preview = mb_substr($rp['name'] . ': ' . preg_replace('/\s+/', ' ', $snip), 0, 140);
            } else {
                $reply_to_id = 0;
            }
        }

        $ins = $db->prepare("INSERT INTO chat_messages (room_type, group_id, sender_id, recipient_id, msg_type, body, file_id, attachment_name, external_url, reply_to_id, reply_preview, moderation_status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'clean')");
        $ins->execute([$room_type, $group_id, $uid, $recipient_id, $msg_type, $body, $file_id, $att_name, $ext_url, $reply_to_id, $reply_preview]);
        $new_mid = (int)$db->lastInsertId();
        $mark_room_read($room_type === 'group' ? ('g:' . $group_id) : ('d:' . $recipient_id), $new_mid);

        $mst = $db->prepare("SELECT m.*, u.name, u.branch, u.semester, u.college_name, u.avatar_file_id, u.avatar_status, u.last_seen_at FROM chat_messages m JOIN users u ON u.id = m.sender_id WHERE m.id = ? LIMIT 1");
        $mst->execute([$new_mid]);
        $m_row = $mst->fetch();

        echo json_encode([
            'ok' => true,
            'message_id' => $new_mid,
            'message' => $m_row ? $format_msg_row($m_row) : null
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'edit_message') {
        $mid = intval($_POST['message_id'] ?? 0);
        $new_body = trim((string)($_POST['body'] ?? ''));
        if ($mid <= 0 || $new_body === '') {
            echo json_encode(['ok' => false, 'error' => 'Message cannot be empty.']);
            exit;
        }
        $mod = moderate_chat_content($new_body, '', ($cfg['chat_nsfw_strict'] ?? '1') === '1');
        if (!$mod['allowed']) {
            echo json_encode(['ok' => false, 'error' => $mod['reason']]);
            exit;
        }
        $now = time();
        $st = $db->prepare("UPDATE chat_messages SET body = ?, edited_at = ? WHERE id = ? AND sender_id = ?");
        $st->execute([$new_body, $now, $mid, $uid]);
        echo json_encode(['ok' => $st->rowCount() > 0, 'message_id' => $mid, 'body' => $new_body, 'edited_at' => $now], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'react_message') {
        $mid = intval($_POST['message_id'] ?? 0);
        $emoji = trim((string)($_POST['emoji'] ?? ''));
        if ($mid <= 0 || !in_array($emoji, beu_chat_allowed_emojis(), true)) {
            echo json_encode(['ok' => false, 'error' => 'Invalid reaction.']);
            exit;
        }
        $st = $db->prepare("SELECT id, reactions_json FROM chat_messages WHERE id = ? AND moderation_status != 'blocked' LIMIT 1");
        $st->execute([$mid]);
        $row = $st->fetch();
        if (!$row) {
            echo json_encode(['ok' => false, 'error' => 'Message not found.']);
            exit;
        }
        $map = json_decode((string)($row['reactions_json'] ?? ''), true);
        if (!is_array($map)) $map = [];
        $list = isset($map[$emoji]) && is_array($map[$emoji]) ? array_map('intval', $map[$emoji]) : [];
        if (in_array($uid, $list, true)) {
            $list = array_values(array_diff($list, [$uid]));
        } else {
            $list[] = $uid;
        }
        if (empty($list)) {
            unset($map[$emoji]);
        } else {
            $map[$emoji] = array_values(array_unique($list));
        }
        $json = empty($map) ? '' : json_encode($map, JSON_UNESCAPED_UNICODE);
        $db->prepare("UPDATE chat_messages SET reactions_json = ? WHERE id = ?")->execute([$json, $mid]);
        echo json_encode(['ok' => true, 'message_id' => $mid, 'reactions' => summarize_chat_reactions($json, $uid)], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'leave_group') {
        $gid = intval($_POST['group_id'] ?? 0);
        if ($gid > 0) {
            $db->prepare("DELETE FROM chat_group_members WHERE group_id = ? AND user_id = ?")->execute([$gid, $uid]);
        }
        echo json_encode(['ok' => true]);
        exit;
    }

    if ($action === 'pin_message') {
        $gid = intval($_POST['group_id'] ?? 0);
        $mid = intval($_POST['message_id'] ?? 0);
        if ($gid > 0) {
            $gs = $db->prepare("SELECT created_by FROM chat_groups WHERE id = ? LIMIT 1");
            $gs->execute([$gid]);
            $creator = (int)$gs->fetchColumn();
            if (is_admin_logged_in() || $creator === $uid) {
                $db->prepare("UPDATE chat_groups SET pinned_message_id = ? WHERE id = ?")->execute([max(0, $mid), $gid]);
                echo json_encode(['ok' => true, 'pinned_message_id' => max(0, $mid)]);
                exit;
            }
            echo json_encode(['ok' => false, 'error' => 'Only group creator or Admin can pin messages.']);
            exit;
        }
        echo json_encode(['ok' => false, 'error' => 'Invalid group.']);
        exit;
    }

    if ($action === 'create_group') {
        if (($cfg['chat_allow_groups'] ?? '1') !== '1') {
            echo json_encode(['ok' => false, 'error' => 'Group creation is disabled by Admin.']);
            exit;
        }
        $name = trim((string)($_POST['name'] ?? ''));
        $desc = trim((string)($_POST['description'] ?? ''));
        $br = strtoupper(trim((string)($_POST['branch'] ?? 'ALL')));
        $sem = max(0, min(8, intval($_POST['semester'] ?? 0)));
        $invite_ids = array_filter(array_map('intval', explode(',', (string)($_POST['invite_ids'] ?? ''))));

        $mod = moderate_chat_content($name . ' ' . $desc, '', true);
        if (!$mod['allowed']) {
            echo json_encode(['ok' => false, 'error' => $mod['reason']]);
            exit;
        }
        if (mb_strlen($name) < 3) {
            echo json_encode(['ok' => false, 'error' => 'Group name must be at least 3 characters.']);
            exit;
        }
        $status = (($cfg['chat_require_group_approval'] ?? '0') === '1') ? 'pending' : 'approved';
        $db->prepare("INSERT INTO chat_groups (name, description, branch, semester, is_official, created_by, status) VALUES (?, ?, ?, ?, 0, ?, ?)")
           ->execute([$name, $desc, $br, $sem, $uid, $status]);
        $gid = (int)$db->lastInsertId();
        $db->prepare("INSERT INTO chat_group_members (group_id, user_id, role) VALUES (?, ?, 'admin')")->execute([$gid, $uid]);
        foreach ($invite_ids as $iid) {
            if ($iid > 0 && $iid !== $uid) {
                $db->prepare("INSERT INTO chat_group_members (group_id, user_id, role) VALUES (?, ?, 'member')")->execute([$gid, $iid]);
            }
        }
        $g_row = $db->prepare("SELECT g.*, (SELECT COUNT(*) FROM chat_group_members m WHERE m.group_id = g.id) AS member_count FROM chat_groups g WHERE g.id = ? LIMIT 1");
        $g_row->execute([$gid]);

        echo json_encode([
            'ok' => true,
            'group' => $g_row->fetch() ?: ['id' => $gid, 'name' => $name, 'description' => $desc, 'branch' => $br, 'status' => $status],
            'group_id' => $gid,
            'status' => $status,
            'message' => $status === 'pending' ? 'Group submitted! Waiting Admin approval.' : 'Group created cleanly!'
        ]);
        exit;
    }

    if ($action === 'invite_to_group') {
        $gid = intval($_POST['group_id'] ?? 0);
        $peer = intval($_POST['peer_id'] ?? 0);
        if ($gid > 0 && $peer > 0) {
            $chk = $db->prepare("SELECT id FROM chat_group_members WHERE group_id = ? AND user_id = ? LIMIT 1");
            $chk->execute([$gid, $peer]);
            if (!$chk->fetch()) {
                $db->prepare("INSERT INTO chat_group_members (group_id, user_id, role) VALUES (?, ?, 'member')")->execute([$gid, $peer]);
            }
        }
        echo json_encode(['ok' => true, 'message' => 'Added classmate to group!']);
        exit;
    }

    if ($action === 'friend_request') {
        $target = intval($_POST['target_id'] ?? 0);
        if ($target <= 0 || $target === $uid) {
            echo json_encode(['ok' => false, 'error' => 'Invalid student ID.']);
            exit;
        }
        $cur = $get_friendship($uid, $target);
        if ($cur === 'none' || $cur === 'blocked') {
            $db->prepare("DELETE FROM chat_friends WHERE (user_a = ? AND user_b = ?) OR (user_a = ? AND user_b = ?)")->execute([$uid, $target, $target, $uid]);
            $db->prepare("INSERT INTO chat_friends (user_a, user_b, status) VALUES (?, ?, 'pending')")->execute([$uid, $target]);
            echo json_encode(['ok' => true, 'relation' => 'outgoing', 'message' => 'Friend request sent!']);
        } elseif ($cur === 'pending') {
            $db->prepare("UPDATE chat_friends SET status = 'accepted' WHERE user_a = ? AND user_b = ? AND status = 'pending'")->execute([$target, $uid]);
            echo json_encode(['ok' => true, 'relation' => 'accepted', 'message' => 'Friend request accepted! You can chat now.']);
        } else {
            echo json_encode(['ok' => true, 'relation' => $cur, 'message' => 'Already connected or pending.']);
        }
        exit;
    }

    if ($action === 'friend_respond') {
        $req_user = intval($_POST['target_id'] ?? 0);
        $decision = $_POST['decision'] ?? 'accept';
        if ($decision === 'remove') {
            $db->prepare("DELETE FROM chat_friends WHERE (user_a = ? AND user_b = ?) OR (user_a = ? AND user_b = ?)")->execute([$uid, $req_user, $req_user, $uid]);
            echo json_encode(['ok' => true, 'relation' => 'none', 'message' => 'Connection removed.']);
            exit;
        }
        $st_val = ($decision === 'reject') ? 'blocked' : 'accepted';
        $db->prepare("UPDATE chat_friends SET status = ? WHERE user_a = ? AND user_b = ? AND status = 'pending'")
           ->execute([$st_val, $req_user, $uid]);
        echo json_encode(['ok' => true, 'decision' => $st_val, 'relation' => $st_val === 'accepted' ? 'accepted' : 'none']);
        exit;
    }

    if ($action === 'block_user') {
        $target = intval($_POST['target_id'] ?? 0);
        if ($target <= 0 || $target === $uid) {
            echo json_encode(['ok' => false, 'error' => 'Invalid user.']);
            exit;
        }
        $db->prepare("DELETE FROM chat_friends WHERE (user_a = ? AND user_b = ?) OR (user_a = ? AND user_b = ?)")->execute([$uid, $target, $target, $uid]);
        $db->prepare("INSERT INTO chat_friends (user_a, user_b, status) VALUES (?, ?, 'blocked')")->execute([$uid, $target]);
        echo json_encode(['ok' => true, 'relation' => 'blocked', 'message' => 'User blocked. Their messages are now hidden from you.']);
        exit;
    }

    if ($action === 'unblock_user') {
        $target = intval($_POST['target_id'] ?? 0);
        if ($target > 0) {
            $db->prepare("DELETE FROM chat_friends WHERE status = 'blocked' AND user_a = ? AND user_b = ?")->execute([$uid, $target]);
        }
        echo json_encode(['ok' => true, 'relation' => 'none', 'message' => 'User unblocked.']);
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
if ($action === 'get_user_profile') {
    $pid = intval($_GET['user_id'] ?? 0);
    $st = $db->prepare("SELECT * FROM users WHERE id = ? LIMIT 1");
    $st->execute([$pid]);
    $u = $st->fetch();
    if (!$u) {
        echo json_encode(['ok' => false, 'error' => 'Profile not found.']);
        exit;
    }
    $rel = $get_friendship($uid, $pid);
    $masked = apply_user_privacy_mask($u, $rel === 'accepted', $pid === $uid);
    $masked['relation'] = $rel;
    echo json_encode(['ok' => true, 'profile' => $masked], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($action === 'group_members') {
    $gid = intval($_GET['group_id'] ?? 0);
    $gst = $db->prepare("SELECT * FROM chat_groups WHERE id = ? LIMIT 1");
    $gst->execute([$gid]);
    $grp = $gst->fetch();
    $mst = $db->prepare("
        SELECT u.*, gm.role
        FROM chat_group_members gm
        JOIN users u ON u.id = gm.user_id
        WHERE gm.group_id = ?
        ORDER BY u.last_seen_at DESC, u.name ASC LIMIT 50
    ");
    $mst->execute([$gid]);
    $members = [];
    foreach ($mst->fetchAll() as $u) {
        $rel = $get_friendship($uid, (int)$u['id']);
        $m = apply_user_privacy_mask($u, $rel === 'accepted', (int)$u['id'] === $uid);
        $m['role'] = $u['role'];
        $m['relation'] = $rel;
        $members[] = $m;
    }
    echo json_encode(['ok' => true, 'group' => $grp, 'members' => $members], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($action === 'fetch_messages') {
    $room_type = ($_GET['room_type'] ?? 'group') === 'dm' ? 'dm' : 'group';
    $group_id = intval($_GET['group_id'] ?? 0);
    $peer_id = intval($_GET['peer_id'] ?? 0);
    $since_id = max(0, intval($_GET['since_id'] ?? 0));

    $peer_status = null;
    $react_updates = [];
    $blocked_ids = [];
    try {
        $bst = $db->prepare("SELECT CASE WHEN user_a = ? THEN user_b ELSE user_a END FROM chat_friends WHERE status = 'blocked' AND (user_a = ? OR user_b = ?)");
        $bst->execute([$uid, $uid, $uid]);
        $blocked_ids = array_values(array_unique(array_filter(array_map('intval', $bst->fetchAll(PDO::FETCH_COLUMN)))));
    } catch (Exception $e) {}
    $block_sql = !empty($blocked_ids) ? (' AND m.sender_id NOT IN (' . implode(',', $blocked_ids) . ')') : '';

    if ($room_type === 'group') {
        if ($since_id > 0) {
            $stmt = $db->prepare("
                SELECT m.*, u.name, u.branch, u.semester, u.college_name, u.avatar_file_id, u.avatar_status, u.last_seen_at
                FROM chat_messages m
                JOIN users u ON u.id = m.sender_id
                WHERE m.room_type = 'group' AND m.group_id = ? AND m.moderation_status != 'blocked'{$block_sql} AND m.id > ?
                ORDER BY m.id ASC LIMIT 60
            ");
            $stmt->execute([$group_id, $since_id]);
            $rows = $stmt->fetchAll();

            $ru = $db->prepare("SELECT id, body, edited_at, reactions_json FROM chat_messages WHERE room_type = 'group' AND group_id = ? AND id <= ? AND moderation_status != 'blocked' AND (edited_at > 0 OR (reactions_json IS NOT NULL AND reactions_json != '')) ORDER BY id DESC LIMIT 40");
            $ru->execute([$group_id, $since_id]);
            foreach ($ru->fetchAll() as $ur) {
                $react_updates[] = [
                    'id' => (int)$ur['id'],
                    'body' => $ur['body'],
                    'edited_at' => (int)$ur['edited_at'],
                    'reactions' => summarize_chat_reactions($ur['reactions_json'], $uid)
                ];
            }
        } else {
            $stmt = $db->prepare("
                SELECT m.*, u.name, u.branch, u.semester, u.college_name, u.avatar_file_id, u.avatar_status, u.last_seen_at
                FROM chat_messages m
                JOIN users u ON u.id = m.sender_id
                WHERE m.room_type = 'group' AND m.group_id = ? AND m.moderation_status != 'blocked'{$block_sql}
                ORDER BY m.id DESC LIMIT 60
            ");
            $stmt->execute([$group_id]);
            $rows = array_reverse($stmt->fetchAll());
        }
        $room_key = 'g:' . $group_id;
    } else {
        if ($get_friendship($uid, $peer_id) !== 'accepted') {
            echo json_encode(['ok' => false, 'error' => 'Not connected as friends.']);
            exit;
        }
        $ps = $db->prepare("SELECT last_seen_at FROM users WHERE id = ? LIMIT 1");
        $ps->execute([$peer_id]);
        $ls = intval($ps->fetchColumn());
        $peer_status = ['is_online' => ($ls > 0 && (time() - $ls) <= 150), 'label' => format_last_seen_label($ls)];

        if ($since_id > 0) {
            $stmt = $db->prepare("
                SELECT m.*, u.name, u.branch, u.semester, u.college_name, u.avatar_file_id, u.avatar_status, u.last_seen_at
                FROM chat_messages m
                JOIN users u ON u.id = m.sender_id
                WHERE m.room_type = 'dm' AND m.moderation_status != 'blocked' AND m.id > ?
                  AND ((m.sender_id = ? AND m.recipient_id = ?) OR (m.sender_id = ? AND m.recipient_id = ?))
                ORDER BY m.id ASC LIMIT 60
            ");
            $stmt->execute([$since_id, $uid, $peer_id, $peer_id, $uid]);
            $rows = $stmt->fetchAll();

            $ru = $db->prepare("SELECT id, body, edited_at, reactions_json FROM chat_messages WHERE room_type = 'dm' AND moderation_status != 'blocked' AND id <= ? AND ((sender_id = ? AND recipient_id = ?) OR (sender_id = ? AND recipient_id = ?)) AND (edited_at > 0 OR (reactions_json IS NOT NULL AND reactions_json != '')) ORDER BY id DESC LIMIT 40");
            $ru->execute([$since_id, $uid, $peer_id, $peer_id, $uid]);
            foreach ($ru->fetchAll() as $ur) {
                $react_updates[] = [
                    'id' => (int)$ur['id'],
                    'body' => $ur['body'],
                    'edited_at' => (int)$ur['edited_at'],
                    'reactions' => summarize_chat_reactions($ur['reactions_json'], $uid)
                ];
            }
        } else {
            $stmt = $db->prepare("
                SELECT m.*, u.name, u.branch, u.semester, u.college_name, u.avatar_file_id, u.avatar_status, u.last_seen_at
                FROM chat_messages m
                JOIN users u ON u.id = m.sender_id
                WHERE m.room_type = 'dm' AND m.moderation_status != 'blocked'
                  AND ((m.sender_id = ? AND m.recipient_id = ?) OR (m.sender_id = ? AND m.recipient_id = ?))
                ORDER BY m.id DESC LIMIT 60
            ");
            $stmt->execute([$uid, $peer_id, $peer_id, $uid]);
            $rows = array_reverse($stmt->fetchAll());
        }
        $room_key = 'd:' . $peer_id;
    }

    $out = [];
    $max_id = $since_id;
    foreach ($rows as $r) {
        $item = $format_msg_row($r);
        if ($item['id'] > $max_id) $max_id = $item['id'];
        $out[] = $item;
    }
    if (!empty($out)) {
        $mark_room_read($room_key, $max_id);
    }

    $pinned_msg = null;
    if ($room_type === 'group' && $group_id > 0 && $since_id === 0) {
        try {
            $pst = $db->prepare("SELECT m.id, m.body, m.attachment_name, u.name FROM chat_groups g JOIN chat_messages m ON m.id = g.pinned_message_id JOIN users u ON u.id = m.sender_id WHERE g.id = ? AND g.pinned_message_id > 0 AND m.moderation_status != 'blocked' LIMIT 1");
            $pst->execute([$group_id]);
            if ($pr = $pst->fetch()) {
                $pinned_msg = [
                    'id' => (int)$pr['id'],
                    'sender_name' => $pr['name'],
                    'preview' => mb_substr(trim((string)$pr['body']) ?: ('📎 ' . ($pr['attachment_name'] ?: 'Attachment')), 0, 120)
                ];
            }
        } catch (Exception $e) {}
    }

    $online_cnt = null;
    if ($since_id === 0) {
        $cutoff = time() - 150;
        $online_cnt = (int)$db->query("SELECT COUNT(*) FROM users WHERE last_seen_at >= $cutoff AND chat_banned = 0")->fetchColumn();
    }

    echo json_encode([
        'ok' => true,
        'incremental' => ($since_id > 0),
        'last_id' => $max_id,
        'messages' => $out,
        'updates' => $react_updates,
        'pinned_message' => $pinned_msg,
        'peer_status' => $peer_status,
        'online_count' => $online_cnt
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($action === 'discover_users') {
    $q = trim((string)($_GET['q'] ?? ''));
    $sql = "SELECT * FROM users WHERE id != ? AND chat_banned = 0";
    $params = [$uid];
    if ($q !== '') {
        $sql .= " AND (name LIKE ? OR branch LIKE ? OR college_name LIKE ?)";
        $lk = '%' . $q . '%';
        array_push($params, $lk, $lk, $lk);
    }
    $sql .= " ORDER BY (last_seen_at >= " . (time() - 150) . ") DESC, last_seen_at DESC, id DESC LIMIT 40";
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
$read_map = [];
try {
    $rst = $db->prepare("SELECT room_key, last_read_id FROM chat_reads WHERE user_id = ?");
    $rst->execute([$uid]);
    foreach ($rst->fetchAll() as $rr) {
        $read_map[$rr['room_key']] = (int)$rr['last_read_id'];
    }
} catch (Exception $e) {}

$groups_st = $db->prepare("
    SELECT g.*, (SELECT COUNT(*) FROM chat_group_members m WHERE m.group_id = g.id) AS member_count
    FROM chat_groups g
    WHERE g.status = 'approved' OR g.created_by = ?
    ORDER BY g.is_official DESC, g.id ASC
");
$groups_st->execute([$uid]);
$groups = $groups_st->fetchAll();
foreach ($groups as &$g) {
    $rk = 'g:' . (int)$g['id'];
    $lr = $read_map[$rk] ?? 0;
    if ($lr > 0) {
        $ust_cnt = $db->prepare("SELECT COUNT(*) FROM chat_messages WHERE room_type = 'group' AND group_id = ? AND id > ? AND sender_id != ? AND moderation_status != 'blocked'");
        $ust_cnt->execute([(int)$g['id'], $lr, $uid]);
        $g['unread_count'] = (int)$ust_cnt->fetchColumn();
    } else {
        $g['unread_count'] = 0;
    }
}
unset($g);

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
        $fm = apply_user_privacy_mask($u_row, true, false);
        $lr = $read_map['d:' . $other_id] ?? 0;
        $ust_dm = $db->prepare("SELECT COUNT(*) FROM chat_messages WHERE room_type = 'dm' AND sender_id = ? AND recipient_id = ? AND id > ? AND moderation_status != 'blocked'");
        $ust_dm->execute([$other_id, $uid, $lr]);
        $fm['unread_count'] = (int)$ust_dm->fetchColumn();
        $friends[] = $fm;
    } elseif ($fr['status'] === 'pending' && intval($fr['user_b']) === $uid) {
        $incoming[] = apply_user_privacy_mask($u_row, false, false);
    }
}

$cutoff = time() - 150;
$online_cnt = (int)$db->query("SELECT COUNT(*) FROM users WHERE last_seen_at >= $cutoff AND chat_banned = 0")->fetchColumn();
$online_peers = [];
foreach ($db->query("SELECT * FROM users WHERE id != $uid AND last_seen_at >= $cutoff AND chat_banned = 0 ORDER BY last_seen_at DESC LIMIT 12")->fetchAll() as $ou) {
    $rel = $get_friendship($uid, (int)$ou['id']);
    $p = apply_user_privacy_mask($ou, $rel === 'accepted', false);
    $p['relation'] = $rel;
    $online_peers[] = $p;
}

echo json_encode([
    'ok' => true,
    'csrf_token' => csrf_token(),
    'me' => apply_user_privacy_mask($me, true, true),
    'profile_completed' => $is_profile_done,
    'profile_approved' => $is_profile_ok,
    'online_count' => $online_cnt,
    'online_peers' => $online_peers,
    'settings' => [
        'allow_groups' => ($cfg['chat_allow_groups'] ?? '1') === '1',
        'allow_docs' => ($cfg['chat_allow_docs'] ?? '1') === '1',
        'allow_images' => ($cfg['chat_allow_images'] ?? '1') === '1',
        'max_file_kb' => intval($cfg['chat_max_file_kb'] ?? 768),
        'storage_mode' => trim((string)($cfg['gdrive_upload_webhook_url'] ?? '')) !== '' ? 'gdrive' : 'db'
    ],
    'groups' => $groups,
    'friends' => $friends,
    'incoming_requests' => $incoming
], JSON_UNESCAPED_UNICODE);
