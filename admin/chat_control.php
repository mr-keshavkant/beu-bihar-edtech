<?php
// /admin/chat_control.php
// Full-Control BEU Connect Admin Command Center:
// Live Activity Feed (Groups + DMs), User Monitor & Controls, Groups Studio, Approvals, Auto-Clean & Free 15 GB Google Drive Bridge
require_once __DIR__ . '/common/header.php';
require_once __DIR__ . '/../common/chat_helper.php';

ensure_chat_schema($db);
seed_default_branch_rooms($db);

$success_msg = '';
$error_msg = '';
$tab = in_array($_REQUEST['tab'] ?? 'feed', ['feed', 'users', 'groups', 'safety', 'settings'], true) ? $_REQUEST['tab'] : 'feed';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $error_msg = 'Security token expired. Please try again.';
    } else {
        $act = $_POST['action'] ?? '';
        if ($act === 'save_chat_settings') {
            $tab = 'settings';
            $gd_url = trim((string)($_POST['gdrive_upload_webhook_url'] ?? ''));
            if ($gd_url !== '' && !validate_remote_media_url($gd_url)) {
                $error_msg = 'Google Drive Webhook URL must be a valid HTTPS URL (e.g. https://script.google.com/macros/s/.../exec).';
            } else {
                save_bot_automation_config($db, [
                    'chat_enabled' => !empty($_POST['chat_enabled']) ? '1' : '0',
                    'chat_allow_groups' => !empty($_POST['chat_allow_groups']) ? '1' : '0',
                    'chat_require_group_approval' => !empty($_POST['chat_require_group_approval']) ? '1' : '0',
                    'chat_require_profile_approval' => !empty($_POST['chat_require_profile_approval']) ? '1' : '0',
                    'chat_require_avatar_approval' => !empty($_POST['chat_require_avatar_approval']) ? '1' : '0',
                    'chat_allow_docs' => !empty($_POST['chat_allow_docs']) ? '1' : '0',
                    'chat_allow_images' => !empty($_POST['chat_allow_images']) ? '1' : '0',
                    'chat_block_videos' => '1',
                    'chat_max_file_kb' => (string)max(64, min(4096, intval($_POST['chat_max_file_kb'] ?? 768))),
                    'chat_nsfw_strict' => !empty($_POST['chat_nsfw_strict']) ? '1' : '0',
                    'tg_wa_banner_enabled' => !empty($_POST['tg_wa_banner_enabled']) ? '1' : '0',
                    'tg_wa_banner_delay_sec' => (string)max(1, min(60, intval($_POST['tg_wa_banner_delay_sec'] ?? 5))),
                    'chat_retention_days' => (string)max(0, min(365, intval($_POST['chat_retention_days'] ?? 30))),
                    'chat_file_retention_days' => (string)max(0, min(365, intval($_POST['chat_file_retention_days'] ?? 14))),
                    'gdrive_upload_webhook_url' => $gd_url
                ]);
                $success_msg = 'Chat Controls, Auto-Clean Retention & Google Drive Bridge saved!';
            }
        } elseif ($act === 'run_autoclean_now') {
            $cur_cfg = get_chat_admin_settings($db, true);
            $r = run_chat_storage_autoclean($db, max(0, intval($cur_cfg['chat_retention_days'] ?? 30)), max(0, intval($cur_cfg['chat_file_retention_days'] ?? 14)), false);
            $success_msg = "Auto-Clean completed: removed {$r['deleted_messages']} old messages & {$r['deleted_files']} old/orphan files.";
        } elseif ($act === 'purge_flagged_now') {
            $r = run_chat_storage_autoclean($db, 0, 0, true);
            $success_msg = "Purged {$r['purged_flagged']} flagged/blocked messages & swept {$r['deleted_files']} orphan files.";
        } elseif ($act === 'sweep_orphan_files') {
            $r = run_chat_storage_autoclean($db, 0, 0, false);
            $success_msg = "Swept {$r['deleted_files']} orphan attachment blobs from DB.";
        } elseif ($act === 'avatar_decision') {
            $tab = 'safety';
            $uid = intval($_POST['user_id'] ?? 0);
            $fid = intval($_POST['file_id'] ?? 0);
            $dec = ($_POST['decision'] ?? 'approved') === 'rejected' ? 'rejected' : 'approved';
            $db->prepare("UPDATE users SET avatar_status = ? WHERE id = ?")->execute([$dec, $uid]);
            $db->prepare("UPDATE chat_files SET status = ? WHERE id = ?")->execute([$dec, $fid]);
            $success_msg = "Profile photo updated to {$dec}.";
        } elseif ($act === 'group_decision') {
            $gid = intval($_POST['group_id'] ?? 0);
            $dec = ($_POST['decision'] ?? 'approved') === 'rejected' ? 'rejected' : 'approved';
            $db->prepare("UPDATE chat_groups SET status = ? WHERE id = ?")->execute([$dec, $gid]);
            $success_msg = "Group status updated to {$dec}.";
        } elseif ($act === 'create_official_group') {
            $tab = 'groups';
            $gname = trim((string)($_POST['name'] ?? ''));
            $gdesc = trim((string)($_POST['description'] ?? ''));
            $gbr = strtoupper(trim((string)($_POST['branch'] ?? 'ALL')));
            $gsem = max(0, min(8, intval($_POST['semester'] ?? 0)));
            if (strlen($gname) >= 3) {
                $db->prepare("INSERT INTO chat_groups (name, description, branch, semester, is_official, created_by, status) VALUES (?, ?, ?, ?, 1, 0, 'approved')")
                   ->execute([$gname, $gdesc, $gbr, $gsem]);
                $success_msg = "Official room '{$gname}' created cleanly!";
            } else {
                $error_msg = 'Group name must be at least 3 characters.';
            }
        } elseif ($act === 'delete_group') {
            $tab = 'groups';
            $gid = intval($_POST['group_id'] ?? 0);
            if ($gid > 0) {
                $db->prepare("DELETE FROM chat_messages WHERE room_type = 'group' AND group_id = ?")->execute([$gid]);
                $db->prepare("DELETE FROM chat_group_members WHERE group_id = ?")->execute([$gid]);
                $db->prepare("DELETE FROM chat_groups WHERE id = ?")->execute([$gid]);
                $success_msg = 'Group and its messages deleted cleanly.';
            }
        } elseif ($act === 'clear_group_messages') {
            $tab = 'groups';
            $gid = intval($_POST['group_id'] ?? 0);
            if ($gid > 0) {
                $db->prepare("DELETE FROM chat_messages WHERE room_type = 'group' AND group_id = ?")->execute([$gid]);
                $success_msg = 'All messages inside selected group cleared.';
            }
        } elseif ($act === 'profile_decision') {
            $uid = intval($_POST['user_id'] ?? 0);
            $ap = intval($_POST['approved'] ?? 1);
            $db->prepare("UPDATE users SET profile_approved = ? WHERE id = ?")->execute([$ap, $uid]);
            $success_msg = 'Student profile verification status updated.';
        } elseif ($act === 'ban_toggle') {
            $uid = intval($_POST['user_id'] ?? 0);
            $ban = intval($_POST['ban'] ?? 1);
            $db->prepare("UPDATE users SET chat_banned = ?, chat_strikes = 0 WHERE id = ?")->execute([$ban, $uid]);
            $success_msg = $ban ? 'User muted/banned from Chat.' : 'User chat access restored cleanly.';
        } elseif ($act === 'reset_strikes') {
            $tab = 'users';
            $uid = intval($_POST['user_id'] ?? 0);
            $db->prepare("UPDATE users SET chat_strikes = 0 WHERE id = ?")->execute([$uid]);
            $success_msg = 'User strikes reset to 0.';
        } elseif ($act === 'wipe_user_messages') {
            $tab = 'users';
            $uid = intval($_POST['user_id'] ?? 0);
            if ($uid > 0) {
                $st = $db->prepare("DELETE FROM chat_messages WHERE sender_id = ?");
                $st->execute([$uid]);
                $success_msg = "Deleted {$st->rowCount()} messages sent by user #{$uid}.";
            }
        } elseif ($act === 'delete_flagged_msg') {
            $mid = intval($_POST['message_id'] ?? 0);
            $db->prepare("DELETE FROM chat_messages WHERE id = ?")->execute([$mid]);
            $db->prepare("UPDATE chat_reports SET status = 'resolved' WHERE message_id = ?")->execute([$mid]);
            $success_msg = 'Message deleted cleanly.';
        }
    }
}

$cfg = get_chat_admin_settings($db, true);
$stats = get_chat_storage_stats($db);
$db_mb = round(($stats['files_bytes'] ?? 0) / (1024 * 1024), 2);
$gd_active = trim((string)($cfg['gdrive_upload_webhook_url'] ?? '')) !== '';
$cutoff_now = time() - 150;
$online_now = (int)$db->query("SELECT COUNT(*) FROM users WHERE last_seen_at >= $cutoff_now")->fetchColumn();

$pending_avatars = $db->query("SELECT id, name, branch, semester, college_name, avatar_file_id FROM users WHERE avatar_file_id > 0 AND avatar_status = 'pending' ORDER BY id DESC LIMIT 30")->fetchAll();
$pending_groups = $db->query("SELECT g.*, u.name as creator_name FROM chat_groups g LEFT JOIN users u ON u.id = g.created_by WHERE g.status = 'pending' ORDER BY g.id DESC LIMIT 30")->fetchAll();
$pending_profiles = $db->query("SELECT id, name, college_name, branch, semester, reg_no, bio FROM users WHERE profile_completed = 1 AND profile_approved = 0 ORDER BY id DESC LIMIT 30")->fetchAll();
$safety_badge = count($pending_avatars) + count($pending_groups) + count($pending_profiles) + (int)$stats['flagged_blocked'];

$feed_filter = $_GET['filter'] ?? 'all';
$feed_uid = intval($_GET['uid'] ?? 0);
$feed_gid = intval($_GET['gid'] ?? 0);
$feed_q = trim((string)($_GET['q'] ?? ''));
$user_status = $_GET['ustatus'] ?? 'all';
$user_q = trim((string)($_GET['uq'] ?? ''));

$live_feed = ($tab === 'feed') ? get_admin_live_feed($db, $feed_filter, $feed_uid, $feed_gid, $feed_q, 100) : [];
$users_list = ($tab === 'users') ? get_admin_users_activity($db, $user_q, $user_status, 120) : [];
$all_groups = ($tab === 'groups') ? get_admin_all_groups($db) : [];
$flagged_msgs = ($tab === 'safety') ? $db->query("SELECT m.*, u.name as sender_name, u.chat_strikes, u.chat_banned FROM chat_messages m JOIN users u ON u.id = m.sender_id WHERE m.moderation_status IN ('flagged', 'blocked') ORDER BY m.id DESC LIMIT 40")->fetchAll() : [];
$banned_users = ($tab === 'safety') ? $db->query("SELECT id, name, branch, college_name, chat_strikes FROM users WHERE chat_banned = 1 ORDER BY id DESC")->fetchAll() : [];
?>

<div class="max-w-7xl mx-auto p-4 md:p-6 pb-20">
<div class="mb-5 flex flex-wrap items-center justify-between gap-4">
    <div>
        <h2 class="text-2xl font-black text-slate-900 tracking-tight flex items-center gap-2.5">
            <i class="fas fa-user-shield text-indigo-600"></i> BEU Chat Full-Control Command Center
        </h2>
        <p class="text-xs font-semibold text-slate-500 mt-1">
            Monitor every user's live activity (Groups + Direct DMs), control rooms, moderate safety, configure Auto-Clean &amp; Free Google Drive Storage.
        </p>
    </div>
    <div class="flex gap-2">
        <a href="../chat.php" target="_blank" class="px-4 py-2.5 rounded-xl bg-emerald-600 text-white text-xs font-black"><i class="fas fa-external-link-alt mr-1"></i> Open Live Chat</a>
        <a href="auto_import.php" class="px-4 py-2.5 rounded-xl bg-slate-900 text-white text-xs font-black">Auto-Scraper Studio</a>
    </div>
</div>

<?php if ($success_msg): ?>
    <div class="mb-4 p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-bold"><i class="fas fa-check-circle mr-1.5"></i><?= htmlspecialchars($success_msg) ?></div>
<?php endif; ?>
<?php if ($error_msg): ?>
    <div class="mb-4 p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-800 text-xs font-bold"><?= htmlspecialchars($error_msg) ?></div>
<?php endif; ?>

<!-- Storage Meter & Quick Clean Toolbar -->
<div class="mb-5 bg-white rounded-3xl border border-slate-200 shadow-sm p-4 sm:p-5 flex flex-wrap items-center justify-between gap-4">
    <div class="grid grid-cols-2 sm:grid-cols-6 gap-2.5 flex-1 min-w-[280px]">
        <div class="p-3 rounded-2xl bg-emerald-50 border border-emerald-200">
            <p class="text-[10px] font-black uppercase text-emerald-700">Online Now</p>
            <p class="text-lg font-black text-emerald-900"><?= $online_now ?></p>
        </div>
        <div class="p-3 rounded-2xl bg-slate-50 border border-slate-200">
            <p class="text-[10px] font-black uppercase text-slate-400">Messages</p>
            <p class="text-lg font-black text-slate-900"><?= (int)$stats['messages'] ?></p>
        </div>
        <div class="p-3 rounded-2xl bg-slate-50 border border-slate-200">
            <p class="text-[10px] font-black uppercase text-slate-400">DB Files</p>
            <p class="text-lg font-black text-slate-900"><?= (int)$stats['files'] ?> <span class="text-[11px] text-indigo-600">(<?= $db_mb ?> MB)</span></p>
        </div>
        <div class="p-3 rounded-2xl bg-slate-50 border border-slate-200">
            <p class="text-[10px] font-black uppercase text-slate-400">Groups</p>
            <p class="text-lg font-black text-slate-900"><?= (int)$stats['groups'] ?></p>
        </div>
        <div class="p-3 rounded-2xl bg-slate-50 border border-slate-200">
            <p class="text-[10px] font-black uppercase text-slate-400">Flagged</p>
            <p class="text-lg font-black text-rose-600"><?= (int)$stats['flagged_blocked'] ?></p>
        </div>
        <div class="p-3 rounded-2xl <?= $gd_active ? 'bg-emerald-50 border-emerald-200' : 'bg-sky-50 border-sky-200' ?> border">
            <p class="text-[10px] font-black uppercase text-slate-500">Storage</p>
            <p class="text-xs font-black <?= $gd_active ? 'text-emerald-700' : 'text-sky-700' ?> mt-1">
                <?= $gd_active ? '<i class="fab fa-google-drive mr-1"></i> GDrive + DB' : '<i class="fas fa-database mr-1"></i> TiDB Clean' ?>
            </p>
        </div>
    </div>
    <div class="flex flex-wrap gap-2">
        <form method="POST"><?= csrf_field() ?><input type="hidden" name="action" value="run_autoclean_now"><button class="px-3 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-black"><i class="fas fa-broom mr-1"></i> Run Auto-Clean</button></form>
        <form method="POST"><?= csrf_field() ?><input type="hidden" name="action" value="sweep_orphan_files"><button class="px-3 py-2 rounded-xl bg-slate-800 hover:bg-slate-900 text-white text-xs font-black">Sweep Orphans</button></form>
        <form method="POST" onsubmit="return confirm('Delete all flagged & auto-blocked messages?')"><?= csrf_field() ?><input type="hidden" name="action" value="purge_flagged_now"><button class="px-3 py-2 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-xs font-black">Purge Flagged</button></form>
    </div>
</div>

<!-- Navigation Tabs -->
<div class="mb-5 flex flex-wrap gap-2">
    <?php
    $nav_tabs = [
        'feed' => ['icon' => 'fa-stream', 'label' => 'Live Activity Feed (All Chats & DMs)'],
        'users' => ['icon' => 'fa-users-cog', 'label' => 'Users Activity & Control'],
        'groups' => ['icon' => 'fa-comments', 'label' => 'Groups & Official Rooms'],
        'safety' => ['icon' => 'fa-shield-alt', 'label' => "Approvals & Safety ({$safety_badge})"],
        'settings' => ['icon' => 'fa-sliders-h', 'label' => 'Controls, Auto-Clean & GDrive']
    ];
    foreach ($nav_tabs as $tk => $tv):
        $act = ($tab === $tk);
    ?>
        <a href="?tab=<?= $tk ?>" class="px-4 py-2.5 rounded-2xl text-xs font-black transition flex items-center gap-2 <?= $act ? 'bg-slate-900 text-white shadow' : 'bg-white border border-slate-200 text-slate-600 hover:bg-slate-50' ?>">
            <i class="fas <?= $tv['icon'] ?>"></i> <?= htmlspecialchars($tv['label']) ?>
        </a>
    <?php endforeach; ?>
</div>

<?php if ($tab === 'feed'): ?>
<!-- TAB 1: LIVE ACTIVITY FEED -->
<div class="bg-white rounded-3xl border border-slate-200 shadow-sm p-5 space-y-4">
    <form method="GET" class="flex flex-wrap items-center gap-2.5">
        <input type="hidden" name="tab" value="feed">
        <?php if ($feed_uid > 0): ?><input type="hidden" name="uid" value="<?= $feed_uid ?>"><?php endif; ?>
        <?php if ($feed_gid > 0): ?><input type="hidden" name="gid" value="<?= $feed_gid ?>"><?php endif; ?>
        <select name="filter" class="rounded-xl border border-slate-200 px-3 py-2 text-xs font-bold">
            <option value="all" <?= $feed_filter === 'all' ? 'selected' : '' ?>>All Messages (Groups + DMs)</option>
            <option value="group" <?= $feed_filter === 'group' ? 'selected' : '' ?>>Groups Only</option>
            <option value="dm" <?= $feed_filter === 'dm' ? 'selected' : '' ?>>Private Direct DMs Only</option>
            <option value="files" <?= $feed_filter === 'files' ? 'selected' : '' ?>>Files / Attachments Only</option>
            <option value="flagged" <?= $feed_filter === 'flagged' ? 'selected' : '' ?>>Flagged / Blocked Only</option>
        </select>
        <input type="text" name="q" value="<?= htmlspecialchars($feed_q) ?>" placeholder="Search message text, sender, attachment..." class="flex-1 min-w-[200px] rounded-xl border border-slate-200 px-3.5 py-2 text-xs">
        <button type="submit" class="px-4 py-2 rounded-xl bg-slate-900 text-white text-xs font-black">Filter</button>
        <?php if ($feed_uid > 0 || $feed_gid > 0 || $feed_q !== '' || $feed_filter !== 'all'): ?>
            <a href="?tab=feed" class="px-3 py-2 rounded-xl bg-slate-100 text-slate-700 text-xs font-bold">Reset</a>
        <?php endif; ?>
    </form>

    <?php if (empty($live_feed)): ?>
        <p class="text-xs text-slate-400 py-8 text-center">No chat messages match the selected filter.</p>
    <?php else: ?>
        <div class="space-y-2">
            <?php foreach ($live_feed as $m):
                $is_dm = ($m['room_type'] === 'dm');
                $att_url = !empty($m['external_url']) ? $m['external_url'] : (!empty($m['file_id']) ? ('../api/chat_file.php?id=' . (int)$m['file_id']) : '');
            ?>
            <div class="p-3.5 rounded-2xl border <?= $m['moderation_status'] !== 'clean' ? 'bg-rose-50/70 border-rose-200' : 'bg-slate-50 border-slate-200' ?> flex flex-wrap items-start justify-between gap-3">
                <div class="min-w-0 flex-1 space-y-1">
                    <div class="flex flex-wrap items-center gap-1.5 text-xs">
                        <a href="?tab=feed&uid=<?= (int)$m['sender_id'] ?>" class="font-black text-indigo-700 hover:underline"><?= htmlspecialchars($m['sender_name'] ?: ('User #' . $m['sender_id'])) ?></a>
                        <span class="text-[10px] font-bold text-slate-500">(<?= htmlspecialchars(($m['sender_branch'] ?: 'BEU') . ' S' . (int)$m['sender_sem']) ?>)</span>
                        <span class="text-slate-400">&rarr;</span>
                        <?php if ($is_dm): ?>
                            <span class="px-2 py-0.5 rounded-full bg-purple-100 text-purple-800 text-[10px] font-black">DM to <?= htmlspecialchars($m['recipient_name'] ?: ('User #' . $m['recipient_id'])) ?></span>
                        <?php else: ?>
                            <a href="?tab=feed&gid=<?= (int)$m['group_id'] ?>" class="px-2 py-0.5 rounded-full bg-sky-100 text-sky-800 text-[10px] font-black hover:underline">Group: <?= htmlspecialchars($m['group_name'] ?: ('#' . $m['group_id'])) ?></a>
                        <?php endif; ?>
                        <?php if ($m['moderation_status'] !== 'clean'): ?>
                            <span class="px-2 py-0.5 rounded-full bg-rose-600 text-white text-[10px] font-black uppercase"><?= htmlspecialchars($m['moderation_status']) ?></span>
                        <?php endif; ?>
                        <span class="text-[10px] text-slate-400"><?= htmlspecialchars((string)$m['created_at']) ?></span>
                    </div>
                    <?php if (!empty($m['body'])): ?>
                        <p class="text-xs text-slate-800 whitespace-pre-wrap break-words"><?= htmlspecialchars($m['body']) ?></p>
                    <?php endif; ?>
                    <?php if ($att_url !== ''): ?>
                        <a href="<?= htmlspecialchars($att_url) ?>" target="_blank" class="inline-flex items-center gap-1.5 text-[11px] font-bold text-indigo-600 hover:underline">
                            <i class="fas fa-paperclip"></i> <?= htmlspecialchars($m['attachment_name'] ?: 'Open Attachment') ?>
                        </a>
                    <?php endif; ?>
                </div>
                <div class="flex flex-wrap gap-1.5 shrink-0">
                    <form method="POST"><?= csrf_field() ?><input type="hidden" name="tab" value="feed"><input type="hidden" name="action" value="delete_flagged_msg"><input type="hidden" name="message_id" value="<?= (int)$m['id'] ?>"><button class="px-2.5 py-1 rounded-lg bg-slate-800 text-white text-[11px] font-bold">Delete</button></form>
                    <?php if (intval($m['sender_banned'] ?? 0) === 0): ?>
                        <form method="POST"><?= csrf_field() ?><input type="hidden" name="tab" value="feed"><input type="hidden" name="action" value="ban_toggle"><input type="hidden" name="user_id" value="<?= (int)$m['sender_id'] ?>"><input type="hidden" name="ban" value="1"><button class="px-2.5 py-1 rounded-lg bg-rose-600 text-white text-[11px] font-bold">Ban</button></form>
                    <?php else: ?>
                        <form method="POST"><?= csrf_field() ?><input type="hidden" name="tab" value="feed"><input type="hidden" name="action" value="ban_toggle"><input type="hidden" name="user_id" value="<?= (int)$m['sender_id'] ?>"><input type="hidden" name="ban" value="0"><button class="px-2.5 py-1 rounded-lg bg-emerald-600 text-white text-[11px] font-bold">Unban</button></form>
                    <?php endif; ?>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<?php elseif ($tab === 'users'): ?>
<!-- TAB 2: ALL USERS ACTIVITY & FULL CONTROL -->
<div class="bg-white rounded-3xl border border-slate-200 shadow-sm p-5 space-y-4">
    <form method="GET" class="flex flex-wrap items-center gap-2.5">
        <input type="hidden" name="tab" value="users">
        <select name="ustatus" class="rounded-xl border border-slate-200 px-3 py-2 text-xs font-bold">
            <option value="all" <?= $user_status === 'all' ? 'selected' : '' ?>>All Students</option>
            <option value="online" <?= $user_status === 'online' ? 'selected' : '' ?>>Online Right Now</option>
            <option value="banned" <?= $user_status === 'banned' ? 'selected' : '' ?>>Banned / Muted</option>
            <option value="incomplete" <?= $user_status === 'incomplete' ? 'selected' : '' ?>>Incomplete Profile</option>
        </select>
        <input type="text" name="uq" value="<?= htmlspecialchars($user_q) ?>" placeholder="Search student name, email, branch, college..." class="flex-1 min-w-[200px] rounded-xl border border-slate-200 px-3.5 py-2 text-xs">
        <button type="submit" class="px-4 py-2 rounded-xl bg-slate-900 text-white text-xs font-black">Search Users</button>
    </form>

    <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse text-xs">
            <thead>
                <tr class="border-b border-slate-200 text-[10px] font-black uppercase text-slate-500">
                    <th class="py-2.5 px-2">Student</th>
                    <th class="py-2.5 px-2">College &amp; Branch</th>
                    <th class="py-2.5 px-2">Status</th>
                    <th class="py-2.5 px-2">Activity</th>
                    <th class="py-2.5 px-2 text-right">Full Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                <?php foreach ($users_list as $u):
                    $ls = intval($u['last_seen_at'] ?? 0);
                    $online = ($ls > 0 && (time() - $ls) <= 150);
                ?>
                <tr class="hover:bg-slate-50">
                    <td class="py-2.5 px-2">
                        <p class="font-black text-slate-900"><?= htmlspecialchars($u['name'] ?: 'Student') ?></p>
                        <p class="text-[11px] text-slate-500"><?= htmlspecialchars($u['email'] ?: $u['phone']) ?></p>
                    </td>
                    <td class="py-2.5 px-2">
                        <p class="font-bold text-slate-700"><?= htmlspecialchars($u['branch'] ?: '-') ?> &bull; Sem <?= (int)($u['semester'] ?? 0) ?></p>
                        <p class="text-[11px] text-slate-400"><?= htmlspecialchars($u['college_name'] ?: 'No college set') ?></p>
                    </td>
                    <td class="py-2.5 px-2">
                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-black <?= $online ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-100 text-slate-600' ?>">
                            <?= $online ? 'Online' : format_last_seen_label($ls) ?>
                        </span>
                        <?php if (intval($u['chat_banned'] ?? 0) === 1): ?>
                            <span class="ml-1 px-2 py-0.5 rounded-full bg-rose-100 text-rose-700 text-[10px] font-black">BANNED</span>
                        <?php endif; ?>
                    </td>
                    <td class="py-2.5 px-2">
                        <p class="font-bold text-slate-800"><?= (int)$u['msg_count'] ?> msgs &bull; <?= (int)$u['friend_count'] ?> friends</p>
                        <p class="text-[10px] text-slate-400">Strikes: <?= (int)($u['chat_strikes'] ?? 0) ?></p>
                    </td>
                    <td class="py-2.5 px-2">
                        <div class="flex flex-wrap justify-end gap-1.5">
                            <a href="?tab=feed&uid=<?= (int)$u['id'] ?>" class="px-2.5 py-1 rounded-lg bg-indigo-600 text-white text-[11px] font-bold">View Chats</a>
                            <?php if (intval($u['profile_approved'] ?? 0) === 0): ?>
                                <form method="POST"><?= csrf_field() ?><input type="hidden" name="tab" value="users"><input type="hidden" name="action" value="profile_decision"><input type="hidden" name="user_id" value="<?= (int)$u['id'] ?>"><input type="hidden" name="approved" value="1"><button class="px-2.5 py-1 rounded-lg bg-emerald-600 text-white text-[11px] font-bold">Verify</button></form>
                            <?php endif; ?>
                            <?php if (intval($u['chat_strikes'] ?? 0) > 0): ?>
                                <form method="POST"><?= csrf_field() ?><input type="hidden" name="tab" value="users"><input type="hidden" name="action" value="reset_strikes"><input type="hidden" name="user_id" value="<?= (int)$u['id'] ?>"><button class="px-2.5 py-1 rounded-lg bg-amber-500 text-white text-[11px] font-bold">0 Strikes</button></form>
                            <?php endif; ?>
                            <?php if (intval($u['chat_banned'] ?? 0) === 0): ?>
                                <form method="POST"><?= csrf_field() ?><input type="hidden" name="tab" value="users"><input type="hidden" name="action" value="ban_toggle"><input type="hidden" name="user_id" value="<?= (int)$u['id'] ?>"><input type="hidden" name="ban" value="1"><button class="px-2.5 py-1 rounded-lg bg-rose-600 text-white text-[11px] font-bold">Ban</button></form>
                            <?php else: ?>
                                <form method="POST"><?= csrf_field() ?><input type="hidden" name="tab" value="users"><input type="hidden" name="action" value="ban_toggle"><input type="hidden" name="user_id" value="<?= (int)$u['id'] ?>"><input type="hidden" name="ban" value="0"><button class="px-2.5 py-1 rounded-lg bg-emerald-600 text-white text-[11px] font-bold">Restore</button></form>
                            <?php endif; ?>
                            <?php if ((int)$u['msg_count'] > 0): ?>
                                <form method="POST" onsubmit="return confirm('Wipe all chat messages sent by this student?')"><?= csrf_field() ?><input type="hidden" name="tab" value="users"><input type="hidden" name="action" value="wipe_user_messages"><input type="hidden" name="user_id" value="<?= (int)$u['id'] ?>"><button class="px-2.5 py-1 rounded-lg bg-slate-800 text-white text-[11px] font-bold">Wipe Msgs</button></form>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php elseif ($tab === 'groups'): ?>
<!-- TAB 3: GROUPS & OFFICIAL ROOMS STUDIO -->
<div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
    <form method="POST" class="lg:col-span-4 bg-white rounded-3xl border border-slate-200 shadow-sm p-5 space-y-3 h-fit">
        <?= csrf_field() ?>
        <input type="hidden" name="tab" value="groups">
        <input type="hidden" name="action" value="create_official_group">
        <h3 class="text-sm font-black text-slate-900">Create Official Study Room</h3>
        <input type="text" name="name" required placeholder="Room Name (e.g. BEU GATE 2027)" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs">
        <input type="text" name="description" placeholder="Short description..." class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs">
        <div class="grid grid-cols-2 gap-2">
            <select name="branch" class="rounded-xl border border-slate-200 px-3 py-2 text-xs font-bold">
                <option value="ALL">All Branches</option><option value="CSE">CSE</option><option value="CE">CE</option><option value="ME">ME</option><option value="EE">EE</option><option value="ECE">ECE</option>
            </select>
            <select name="semester" class="rounded-xl border border-slate-200 px-3 py-2 text-xs font-bold">
                <option value="0">All Sems</option>
                <?php for ($s = 1; $s <= 8; $s++): ?><option value="<?= $s ?>">Sem <?= $s ?></option><?php endfor; ?>
            </select>
        </div>
        <button type="submit" class="w-full py-2.5 rounded-xl bg-slate-900 text-white text-xs font-black uppercase">Create Official Group</button>
    </form>

    <div class="lg:col-span-8 bg-white rounded-3xl border border-slate-200 shadow-sm p-5 space-y-3">
        <h3 class="text-sm font-black text-slate-900 uppercase">All Study Groups &amp; Rooms (<?= count($all_groups) ?>)</h3>
        <div class="space-y-2">
            <?php foreach ($all_groups as $g): ?>
            <div class="p-3.5 rounded-2xl bg-slate-50 border border-slate-200 flex flex-wrap items-center justify-between gap-3 text-xs">
                <div>
                    <p class="font-black text-slate-900">
                        <?= htmlspecialchars($g['name']) ?>
                        <?php if (intval($g['is_official']) === 1): ?><span class="ml-1 px-2 py-0.5 rounded bg-emerald-100 text-emerald-800 text-[10px] font-black">Official</span><?php endif; ?>
                        <span class="ml-1 px-2 py-0.5 rounded bg-slate-200 text-slate-700 text-[10px] font-black"><?= htmlspecialchars($g['status']) ?></span>
                    </p>
                    <p class="text-slate-500"><?= (int)$g['member_count'] ?> members &bull; <?= (int)$g['msg_count'] ?> messages &bull; By <?= htmlspecialchars($g['creator_name'] ?: 'System') ?></p>
                </div>
                <div class="flex flex-wrap gap-1.5">
                    <a href="?tab=feed&gid=<?= (int)$g['id'] ?>" class="px-2.5 py-1 rounded-lg bg-indigo-600 text-white font-bold">Monitor</a>
                    <?php if ($g['status'] !== 'approved'): ?>
                        <form method="POST"><?= csrf_field() ?><input type="hidden" name="tab" value="groups"><input type="hidden" name="action" value="group_decision"><input type="hidden" name="group_id" value="<?= (int)$g['id'] ?>"><input type="hidden" name="decision" value="approved"><button class="px-2.5 py-1 rounded-lg bg-emerald-600 text-white font-bold">Approve</button></form>
                    <?php endif; ?>
                    <form method="POST" onsubmit="return confirm('Clear all messages inside this group?')"><?= csrf_field() ?><input type="hidden" name="tab" value="groups"><input type="hidden" name="action" value="clear_group_messages"><input type="hidden" name="group_id" value="<?= (int)$g['id'] ?>"><button class="px-2.5 py-1 rounded-lg bg-amber-600 text-white font-bold">Clear Msgs</button></form>
                    <form method="POST" onsubmit="return confirm('Delete this entire group?')"><?= csrf_field() ?><input type="hidden" name="tab" value="groups"><input type="hidden" name="action" value="delete_group"><input type="hidden" name="group_id" value="<?= (int)$g['id'] ?>"><button class="px-2.5 py-1 rounded-lg bg-rose-600 text-white font-bold">Delete</button></form>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<?php elseif ($tab === 'safety'): ?>
<!-- TAB 4: APPROVALS & SAFETY QUEUES -->
<div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
    <div class="bg-white rounded-3xl border border-slate-200 shadow-sm p-5 space-y-3">
        <h3 class="text-sm font-black text-slate-900 uppercase">Pending Profile Photos (<?= count($pending_avatars) ?>)</h3>
        <?php if (empty($pending_avatars)): ?><p class="text-xs text-slate-400">No pending photos.</p><?php else: foreach ($pending_avatars as $pa): ?>
            <div class="flex items-center justify-between gap-3 p-3 rounded-2xl bg-slate-50 border border-slate-200">
                <div class="flex items-center gap-3">
                    <img src="../api/chat_file.php?id=<?= (int)$pa['avatar_file_id'] ?>" class="w-12 h-12 rounded-xl object-cover border">
                    <div class="text-xs"><p class="font-black text-slate-900"><?= htmlspecialchars($pa['name']) ?></p><p class="text-slate-500"><?= htmlspecialchars($pa['branch'] . ' S' . $pa['semester']) ?></p></div>
                </div>
                <div class="flex gap-1.5">
                    <form method="POST"><?= csrf_field() ?><input type="hidden" name="action" value="avatar_decision"><input type="hidden" name="user_id" value="<?= (int)$pa['id'] ?>"><input type="hidden" name="file_id" value="<?= (int)$pa['avatar_file_id'] ?>"><input type="hidden" name="decision" value="approved"><button class="px-3 py-1.5 rounded-lg bg-emerald-600 text-white text-xs font-black">Approve</button></form>
                    <form method="POST"><?= csrf_field() ?><input type="hidden" name="action" value="avatar_decision"><input type="hidden" name="user_id" value="<?= (int)$pa['id'] ?>"><input type="hidden" name="file_id" value="<?= (int)$pa['avatar_file_id'] ?>"><input type="hidden" name="decision" value="rejected"><button class="px-3 py-1.5 rounded-lg bg-rose-600 text-white text-xs font-black">Reject</button></form>
                </div>
            </div>
        <?php endforeach; endif; ?>

        <h3 class="text-sm font-black text-slate-900 uppercase pt-3">Pending Groups (<?= count($pending_groups) ?>)</h3>
        <?php if (empty($pending_groups)): ?><p class="text-xs text-slate-400">No pending groups.</p><?php else: foreach ($pending_groups as $pg): ?>
            <div class="flex items-center justify-between gap-3 p-3 rounded-2xl bg-slate-50 border border-slate-200 text-xs">
                <div><p class="font-black"><?= htmlspecialchars($pg['name']) ?></p><p class="text-slate-500">By <?= htmlspecialchars($pg['creator_name'] ?? 'Student') ?></p></div>
                <div class="flex gap-1.5">
                    <form method="POST"><?= csrf_field() ?><input type="hidden" name="tab" value="safety"><input type="hidden" name="action" value="group_decision"><input type="hidden" name="group_id" value="<?= (int)$pg['id'] ?>"><input type="hidden" name="decision" value="approved"><button class="px-3 py-1 rounded-lg bg-emerald-600 text-white font-black">Approve</button></form>
                    <form method="POST"><?= csrf_field() ?><input type="hidden" name="tab" value="safety"><input type="hidden" name="action" value="group_decision"><input type="hidden" name="group_id" value="<?= (int)$pg['id'] ?>"><input type="hidden" name="decision" value="rejected"><button class="px-3 py-1 rounded-lg bg-rose-600 text-white font-black">Reject</button></form>
                </div>
            </div>
        <?php endforeach; endif; ?>
    </div>

    <div class="bg-white rounded-3xl border border-slate-200 shadow-sm p-5 space-y-3">
        <h3 class="text-sm font-black text-slate-900 uppercase">Safety Log: Flagged / Blocked Attempts (<?= count($flagged_msgs) ?>)</h3>
        <?php if (empty($flagged_msgs)): ?><p class="text-xs text-slate-400">Clean community! Zero flagged messages.</p><?php else: foreach ($flagged_msgs as $fm): ?>
            <div class="p-3 rounded-2xl bg-rose-50/70 border border-rose-200 text-xs flex flex-wrap items-center justify-between gap-2">
                <div>
                    <p class="font-black text-rose-900"><?= htmlspecialchars($fm['sender_name']) ?> [<?= htmlspecialchars($fm['moderation_status']) ?> &bull; Strikes: <?= (int)$fm['chat_strikes'] ?>]</p>
                    <p class="text-slate-700"><?= htmlspecialchars($fm['body']) ?></p>
                    <p class="text-[10px] text-rose-700"><?= htmlspecialchars($fm['flag_reason']) ?></p>
                </div>
                <div class="flex gap-1.5">
                    <form method="POST"><?= csrf_field() ?><input type="hidden" name="tab" value="safety"><input type="hidden" name="action" value="delete_flagged_msg"><input type="hidden" name="message_id" value="<?= (int)$fm['id'] ?>"><button class="px-2.5 py-1 rounded-lg bg-slate-800 text-white text-[11px] font-bold">Clear</button></form>
                    <?php if (intval($fm['chat_banned']) === 0): ?>
                        <form method="POST"><?= csrf_field() ?><input type="hidden" name="tab" value="safety"><input type="hidden" name="action" value="ban_toggle"><input type="hidden" name="user_id" value="<?= (int)$fm['sender_id'] ?>"><input type="hidden" name="ban" value="1"><button class="px-2.5 py-1 rounded-lg bg-rose-600 text-white text-[11px] font-bold">Ban</button></form>
                    <?php endif; ?>
                </div>
            </div>
        <?php endforeach; endif; ?>

        <?php if (!empty($banned_users)): ?>
            <div class="pt-3 border-t border-slate-200 space-y-2">
                <p class="text-xs font-black text-slate-700">Suspended Users (<?= count($banned_users) ?>)</p>
                <?php foreach ($banned_users as $bu): ?>
                    <div class="flex items-center justify-between text-xs p-2 rounded-xl bg-slate-50">
                        <span><?= htmlspecialchars($bu['name']) ?> (<?= htmlspecialchars($bu['branch']) ?>)</span>
                        <form method="POST"><?= csrf_field() ?><input type="hidden" name="tab" value="safety"><input type="hidden" name="action" value="ban_toggle"><input type="hidden" name="user_id" value="<?= (int)$bu['id'] ?>"><input type="hidden" name="ban" value="0"><button class="px-2.5 py-1 rounded-lg bg-emerald-600 text-white font-bold">Restore Access</button></form>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php else: ?>
<!-- TAB 5: BACKEND CONTROLS, AUTO-CLEAN & FREE GOOGLE DRIVE BRIDGE -->
<form method="POST" class="bg-white rounded-3xl border border-slate-200 shadow-sm p-6 max-w-2xl space-y-4">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="save_chat_settings">
    <h3 class="text-base font-black text-slate-900">Backend Controls, Auto-Clean &amp; Storage</h3>

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
        <?php
        $toggles = [
            'chat_enabled' => 'Enable Student Chat Globally',
            'chat_allow_groups' => 'Allow Custom Study Groups',
            'chat_require_group_approval' => 'Approve Groups Before Live',
            'chat_require_profile_approval' => 'Approve Profiles Before Chat',
            'chat_require_avatar_approval' => 'Approve Profile Photos',
            'chat_allow_docs' => 'Allow Docs (PDF, DOC, TXT)',
            'chat_allow_images' => 'Allow Images (JPG, PNG, WEBP)',
            'chat_nsfw_strict' => 'Strict Anti-NSFW Safety Filter',
            'tg_wa_banner_enabled' => 'Show Timed TG/WA Join Banner'
        ];
        foreach ($toggles as $tk => $tl): ?>
            <label class="flex items-center justify-between gap-2 p-3 rounded-2xl bg-slate-50 border border-slate-200 text-xs font-bold text-slate-700 cursor-pointer">
                <span><?= htmlspecialchars($tl) ?></span>
                <input type="checkbox" name="<?= $tk ?>" value="1" <?= ($cfg[$tk] ?? '0') === '1' ? 'checked' : '' ?> class="w-4 h-4 accent-indigo-600">
            </label>
        <?php endforeach; ?>
    </div>

    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 text-xs">
        <div>
            <label class="block text-[10px] font-black uppercase text-slate-500 mb-1">Max File (KB)</label>
            <input type="number" name="chat_max_file_kb" min="64" max="4096" value="<?= intval($cfg['chat_max_file_kb']) ?>" class="w-full rounded-xl border border-slate-200 px-3 py-2 font-black">
        </div>
        <div>
            <label class="block text-[10px] font-black uppercase text-slate-500 mb-1">Banner Delay (s)</label>
            <input type="number" name="tg_wa_banner_delay_sec" min="1" max="60" value="<?= intval($cfg['tg_wa_banner_delay_sec']) ?>" class="w-full rounded-xl border border-slate-200 px-3 py-2 font-black">
        </div>
        <div>
            <label class="block text-[10px] font-black uppercase text-slate-500 mb-1">Auto-Clean Msg (d)</label>
            <input type="number" name="chat_retention_days" min="0" max="365" value="<?= intval($cfg['chat_retention_days'] ?? 30) ?>" class="w-full rounded-xl border border-slate-200 px-3 py-2 font-black">
        </div>
        <div>
            <label class="block text-[10px] font-black uppercase text-slate-500 mb-1">Auto-Clean Files (d)</label>
            <input type="number" name="chat_file_retention_days" min="0" max="365" value="<?= intval($cfg['chat_file_retention_days'] ?? 14) ?>" class="w-full rounded-xl border border-slate-200 px-3 py-2 font-black">
        </div>
    </div>

    <div class="p-4 rounded-2xl bg-sky-50 border border-sky-200 space-y-2 text-xs">
        <div class="flex items-center justify-between">
            <span class="font-black text-sky-900"><i class="fab fa-google-drive mr-1 text-emerald-600"></i> Optional Free 15 GB Google Drive Storage Bridge</span>
            <button type="button" onclick="document.getElementById('gas_guide_box').classList.toggle('hidden')" class="text-[10px] font-black text-indigo-600 underline">Setup Guide</button>
        </div>
        <input type="url" name="gdrive_upload_webhook_url" value="<?= htmlspecialchars($cfg['gdrive_upload_webhook_url'] ?? '') ?>" placeholder="https://script.google.com/macros/s/.../exec" class="w-full rounded-xl border border-sky-200 bg-white px-3 py-2 text-xs font-mono">
        <div id="gas_guide_box" class="hidden space-y-1.5 text-[11px] text-slate-700 pt-1">
            <p>Go to <strong>script.google.com</strong> &rarr; New Project &rarr; Paste this 8-line script with your Google Drive Folder ID &rarr; Deploy as <strong>Web App (Anyone)</strong> &rarr; Paste URL above:</p>
            <textarea readonly rows="7" onclick="this.select()" class="w-full rounded-xl border border-slate-200 bg-slate-900 text-emerald-300 p-2 font-mono text-[10px]">function doPost(e) {
  var d = JSON.parse(e.postData.contents);
  var folder = DriveApp.getFolderById('YOUR_GDRIVE_FOLDER_ID');
  var blob = Utilities.newBlob(Utilities.base64Decode(d.base64), d.mimeType, d.filename);
  var f = folder.createFile(blob);
  f.setSharing(DriveApp.Access.ANYONE_WITH_LINK, DriveApp.Permission.VIEW);
  return ContentService.createTextOutput(JSON.stringify({ok:true, fileId:f.getId(), url:'https://drive.google.com/file/d/'+f.getId()+'/preview'})).setMimeType(ContentService.MimeType.JSON);
}</textarea>
        </div>
    </div>

    <button type="submit" class="w-full py-3 rounded-xl bg-slate-900 text-white text-xs font-black uppercase hover:bg-slate-800">
        <i class="fas fa-save mr-1.5"></i> Save Controls &amp; Storage Settings
    </button>
</form>
<?php endif; ?>
</div>

<?php require_once __DIR__ . '/common/bottom.php'; ?>
