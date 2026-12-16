<?php
// /admin/chat_control.php
// Admin Backend Control Studio for BEU Connect Chat, Groups, Mandatory Profiles, Photo Approvals, NSFW/Video Filters & TG/WA Timed Banner
require_once __DIR__ . '/common/header.php';
require_once __DIR__ . '/../common/chat_helper.php';

ensure_chat_schema($db);
seed_default_branch_rooms($db);

$success_msg = '';
$error_msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $error_msg = 'Security token expired.';
    } else {
        $act = $_POST['action'] ?? '';
        if ($act === 'save_chat_settings') {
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
                $success_msg = 'Chat, Retention Auto-Clean & Google Drive Storage settings saved!';
            }
        } elseif ($act === 'run_autoclean_now') {
            $cur_cfg = get_chat_admin_settings($db, true);
            $r = run_chat_storage_autoclean(
                $db,
                max(0, intval($cur_cfg['chat_retention_days'] ?? 30)),
                max(0, intval($cur_cfg['chat_file_retention_days'] ?? 14)),
                false
            );
            $success_msg = "Auto-Clean completed: removed {$r['deleted_messages']} old messages & {$r['deleted_files']} old/orphan files.";
        } elseif ($act === 'purge_flagged_now') {
            $r = run_chat_storage_autoclean($db, 0, 0, true);
            $success_msg = "Purged {$r['purged_flagged']} flagged/blocked messages & swept {$r['deleted_files']} orphan files.";
        } elseif ($act === 'sweep_orphan_files') {
            $r = run_chat_storage_autoclean($db, 0, 0, false);
            $success_msg = "Swept {$r['deleted_files']} orphan attachment blobs from DB.";
        } elseif ($act === 'avatar_decision') {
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
        } elseif ($act === 'delete_flagged_msg') {
            $mid = intval($_POST['message_id'] ?? 0);
            $db->prepare("DELETE FROM chat_messages WHERE id = ?")->execute([$mid]);
            $db->prepare("UPDATE chat_reports SET status = 'resolved' WHERE message_id = ?")->execute([$mid]);
            $success_msg = 'Message deleted and report resolved.';
        }
    }
}

$cfg = get_chat_admin_settings($db, true);
$stats = get_chat_storage_stats($db);
$db_mb = round(($stats['files_bytes'] ?? 0) / (1024 * 1024), 2);
$gd_active = trim((string)($cfg['gdrive_upload_webhook_url'] ?? '')) !== '';
$pending_avatars = $db->query("SELECT id, name, branch, semester, college_name, avatar_file_id FROM users WHERE avatar_file_id > 0 AND avatar_status = 'pending' ORDER BY id DESC LIMIT 30")->fetchAll();
$pending_groups = $db->query("SELECT g.*, u.name as creator_name FROM chat_groups g LEFT JOIN users u ON u.id = g.created_by WHERE g.status = 'pending' ORDER BY g.id DESC LIMIT 30")->fetchAll();
$pending_profiles = $db->query("SELECT id, name, college_name, branch, semester, reg_no, bio FROM users WHERE profile_completed = 1 AND profile_approved = 0 ORDER BY id DESC LIMIT 30")->fetchAll();
$flagged_msgs = $db->query("SELECT m.*, u.name as sender_name, u.chat_strikes, u.chat_banned FROM chat_messages m JOIN users u ON u.id = m.sender_id WHERE m.moderation_status IN ('flagged', 'blocked') ORDER BY m.id DESC LIMIT 30")->fetchAll();
$banned_users = $db->query("SELECT id, name, branch, college_name, chat_strikes FROM users WHERE chat_banned = 1 ORDER BY id DESC")->fetchAll();
?>

<div class="mb-6 flex flex-wrap items-center justify-between gap-4">
    <div>
        <h2 class="text-2xl font-black text-slate-900 tracking-tight flex items-center gap-2.5">
            <i class="fas fa-user-shield text-indigo-600"></i> BEU Chat Moderation, Privacy &amp; Approval Studio
        </h2>
        <p class="text-xs font-semibold text-slate-500 mt-1">
            Control Group &amp; Friend Chats, Photo/Profile Approvals, Document Limits, Strict Video/NSFW Filters &amp; TG/WA Join Banner timing.
        </p>
    </div>
    <a href="auto_import.php" class="px-4 py-2.5 rounded-xl bg-slate-900 text-white text-xs font-black">Auto-Scraper Studio</a>
</div>

<?php if ($success_msg): ?>
    <div class="mb-5 p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-bold"><i class="fas fa-check-circle mr-1.5"></i><?= htmlspecialchars($success_msg) ?></div>
<?php endif; ?>
<?php if ($error_msg): ?>
    <div class="mb-5 p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-800 text-xs font-bold"><?= htmlspecialchars($error_msg) ?></div>
<?php endif; ?>

<!-- Live Storage Meter & Auto-Clean Bar -->
<div class="mb-6 bg-white rounded-3xl border border-slate-200 shadow-sm p-5 flex flex-wrap items-center justify-between gap-4">
    <div class="grid grid-cols-2 sm:grid-cols-5 gap-3 flex-1 min-w-[260px]">
        <div class="p-3 rounded-2xl bg-slate-50 border border-slate-200">
            <p class="text-[10px] font-black uppercase text-slate-400">Messages</p>
            <p class="text-lg font-black text-slate-900"><?= (int)$stats['messages'] ?></p>
        </div>
        <div class="p-3 rounded-2xl bg-slate-50 border border-slate-200">
            <p class="text-[10px] font-black uppercase text-slate-400">DB Files</p>
            <p class="text-lg font-black text-slate-900"><?= (int)$stats['files'] ?> <span class="text-xs font-bold text-indigo-600">(<?= $db_mb ?> MB)</span></p>
        </div>
        <div class="p-3 rounded-2xl bg-slate-50 border border-slate-200">
            <p class="text-[10px] font-black uppercase text-slate-400">Study Rooms</p>
            <p class="text-lg font-black text-slate-900"><?= (int)$stats['groups'] ?></p>
        </div>
        <div class="p-3 rounded-2xl bg-slate-50 border border-slate-200">
            <p class="text-[10px] font-black uppercase text-slate-400">Flagged/Blocked</p>
            <p class="text-lg font-black text-rose-600"><?= (int)$stats['flagged_blocked'] ?></p>
        </div>
        <div class="p-3 rounded-2xl <?= $gd_active ? 'bg-emerald-50 border-emerald-200' : 'bg-sky-50 border-sky-200' ?> border">
            <p class="text-[10px] font-black uppercase text-slate-500">Storage Route</p>
            <p class="text-xs font-black <?= $gd_active ? 'text-emerald-700' : 'text-sky-700' ?> mt-1">
                <?= $gd_active ? '<i class="fab fa-google-drive mr-1"></i> Google Drive + DB' : '<i class="fas fa-database mr-1"></i> TiDB + Auto-Clean' ?>
            </p>
        </div>
    </div>
    <div class="flex flex-wrap gap-2">
        <form method="POST"><?= csrf_field() ?><input type="hidden" name="action" value="run_autoclean_now"><button class="px-3.5 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-black"><i class="fas fa-broom mr-1"></i> Run Auto-Clean Now</button></form>
        <form method="POST"><?= csrf_field() ?><input type="hidden" name="action" value="sweep_orphan_files"><button class="px-3.5 py-2.5 rounded-xl bg-slate-800 hover:bg-slate-900 text-white text-xs font-black">Sweep Orphans</button></form>
        <form method="POST" onsubmit="return confirm('Delete all flagged & auto-blocked messages?')"><?= csrf_field() ?><input type="hidden" name="action" value="purge_flagged_now"><button class="px-3.5 py-2.5 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-xs font-black">Purge Flagged</button></form>
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
    <!-- Feature Toggles Column -->
    <div class="lg:col-span-5 space-y-6">
        <form method="POST" class="bg-white rounded-3xl border border-slate-200 shadow-sm p-6 space-y-3.5">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="save_chat_settings">
            <h3 class="text-base font-black text-slate-900">Backend Feature Toggles &amp; Safety</h3>

            <?php
            $toggles = [
                'chat_enabled' => 'Enable Student Chat & Study Rooms Globally',
                'chat_allow_groups' => 'Allow Students to Create Custom Groups',
                'chat_require_group_approval' => 'Require Admin Approval Before Group Goes Live',
                'chat_require_profile_approval' => 'Require Admin Approval for Completed Profiles',
                'chat_require_avatar_approval' => 'Require Admin Approval for Profile Photos',
                'chat_allow_docs' => 'Allow Small Document Sharing (PDF, DOC, TXT)',
                'chat_allow_images' => 'Allow Small Image Sharing (JPG, PNG, WEBP)',
                'chat_nsfw_strict' => 'Strict Anti-NSFW / Pornography / Abuse Filter',
                'tg_wa_banner_enabled' => 'Show Timed Telegram & WhatsApp Join Banner'
            ];
            foreach ($toggles as $tk => $tl): ?>
                <label class="flex items-center justify-between gap-3 p-3 rounded-2xl bg-slate-50 border border-slate-200 text-xs font-bold text-slate-700 cursor-pointer">
                    <span><?= htmlspecialchars($tl) ?></span>
                    <input type="checkbox" name="<?= $tk ?>" value="1" <?= ($cfg[$tk] ?? '0') === '1' ? 'checked' : '' ?> class="w-4 h-4 accent-indigo-600">
                </label>
            <?php endforeach; ?>

            <div class="p-3 rounded-2xl bg-rose-50 border border-rose-200 text-xs font-bold text-rose-800 flex items-center justify-between">
                <span><i class="fas fa-video-slash mr-1"></i> Video Uploads in Chat</span>
                <span class="px-2 py-0.5 rounded bg-rose-600 text-white text-[10px] font-black uppercase">Strictly Blocked</span>
            </div>

            <div class="grid grid-cols-2 gap-3 text-xs">
                <div>
                    <label class="block text-[10px] font-black uppercase text-slate-500 mb-1">Max File Size (KB)</label>
                    <input type="number" name="chat_max_file_kb" min="64" max="4096" value="<?= intval($cfg['chat_max_file_kb']) ?>" class="w-full rounded-xl border border-slate-200 px-3 py-2 font-black">
                </div>
                <div>
                    <label class="block text-[10px] font-black uppercase text-slate-500 mb-1">TG/WA Banner Delay (Sec)</label>
                    <input type="number" name="tg_wa_banner_delay_sec" min="1" max="60" value="<?= intval($cfg['tg_wa_banner_delay_sec']) ?>" class="w-full rounded-xl border border-slate-200 px-3 py-2 font-black">
                </div>
                <div>
                    <label class="block text-[10px] font-black uppercase text-slate-500 mb-1">Auto-Clean Msg &gt; Days</label>
                    <input type="number" name="chat_retention_days" min="0" max="365" value="<?= intval($cfg['chat_retention_days'] ?? 30) ?>" class="w-full rounded-xl border border-slate-200 px-3 py-2 font-black" title="0 = keep forever">
                </div>
                <div>
                    <label class="block text-[10px] font-black uppercase text-slate-500 mb-1">Auto-Clean Files &gt; Days</label>
                    <input type="number" name="chat_file_retention_days" min="0" max="365" value="<?= intval($cfg['chat_file_retention_days'] ?? 14) ?>" class="w-full rounded-xl border border-slate-200 px-3 py-2 font-black" title="0 = keep forever">
                </div>
            </div>

            <div class="p-3.5 rounded-2xl bg-sky-50 border border-sky-200 space-y-2 text-xs">
                <div class="flex items-center justify-between">
                    <span class="font-black text-sky-900"><i class="fab fa-google-drive mr-1 text-emerald-600"></i> Optional Free 15 GB Google Drive Bridge</span>
                    <button type="button" onclick="document.getElementById('gas_guide_box').classList.toggle('hidden')" class="text-[10px] font-black text-indigo-600 underline">Setup Guide</button>
                </div>
                <input type="url" name="gdrive_upload_webhook_url" value="<?= htmlspecialchars($cfg['gdrive_upload_webhook_url'] ?? '') ?>" placeholder="https://script.google.com/macros/s/.../exec (leave empty for TiDB)" class="w-full rounded-xl border border-sky-200 bg-white px-3 py-2 text-xs font-mono">
                <div id="gas_guide_box" class="hidden space-y-1.5 text-[11px] text-slate-700 pt-1">
                    <p>1. Go to <strong>script.google.com</strong> &rarr; New Project &rarr; Paste this 12-line script with your Google Drive Folder ID &rarr; Deploy as <strong>Web App (Anyone)</strong> &rarr; Paste URL above:</p>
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
                <i class="fas fa-save mr-1.5"></i> Save Backend Controls
            </button>
        </form>
    </div>

    <!-- Approval & Moderation Queues Column -->
    <div class="lg:col-span-7 space-y-6">
        <!-- Pending Profile Photos -->
        <div class="bg-white rounded-3xl border border-slate-200 shadow-sm p-6 space-y-3">
            <h3 class="text-sm font-black text-slate-900 uppercase">Pending Profile Photos (<?= count($pending_avatars) ?>)</h3>
            <?php if (empty($pending_avatars)): ?>
                <p class="text-xs text-slate-400">No pending profile photos right now.</p>
            <?php else: foreach ($pending_avatars as $pa): ?>
                <div class="flex items-center justify-between gap-3 p-3 rounded-2xl bg-slate-50 border border-slate-200">
                    <div class="flex items-center gap-3">
                        <img src="../api/chat_file.php?id=<?= (int)$pa['avatar_file_id'] ?>" class="w-12 h-12 rounded-xl object-cover border">
                        <div class="text-xs"><p class="font-black text-slate-900"><?= htmlspecialchars($pa['name']) ?></p><p class="text-slate-500"><?= htmlspecialchars($pa['branch'] . ' S' . $pa['semester'] . ' • ' . $pa['college_name']) ?></p></div>
                    </div>
                    <div class="flex gap-2">
                        <form method="POST"><?= csrf_field() ?><input type="hidden" name="action" value="avatar_decision"><input type="hidden" name="user_id" value="<?= (int)$pa['id'] ?>"><input type="hidden" name="file_id" value="<?= (int)$pa['avatar_file_id'] ?>"><input type="hidden" name="decision" value="approved"><button class="px-3 py-1.5 rounded-lg bg-emerald-600 text-white text-xs font-black">Approve</button></form>
                        <form method="POST"><?= csrf_field() ?><input type="hidden" name="action" value="avatar_decision"><input type="hidden" name="user_id" value="<?= (int)$pa['id'] ?>"><input type="hidden" name="file_id" value="<?= (int)$pa['avatar_file_id'] ?>"><input type="hidden" name="decision" value="rejected"><button class="px-3 py-1.5 rounded-lg bg-rose-600 text-white text-xs font-black">Reject</button></form>
                    </div>
                </div>
            <?php endforeach; endif; ?>
        </div>

        <!-- Pending Custom Groups -->
        <div class="bg-white rounded-3xl border border-slate-200 shadow-sm p-6 space-y-3">
            <h3 class="text-sm font-black text-slate-900 uppercase">Pending Study Groups (<?= count($pending_groups) ?>)</h3>
            <?php if (empty($pending_groups)): ?>
                <p class="text-xs text-slate-400">No pending groups awaiting approval.</p>
            <?php else: foreach ($pending_groups as $pg): ?>
                <div class="flex items-center justify-between gap-3 p-3 rounded-2xl bg-slate-50 border border-slate-200 text-xs">
                    <div><p class="font-black text-slate-900"><?= htmlspecialchars($pg['name']) ?> (<?= htmlspecialchars($pg['branch']) ?>)</p><p class="text-slate-500">By <?= htmlspecialchars($pg['creator_name'] ?? 'Student') ?> • <?= htmlspecialchars($pg['description']) ?></p></div>
                    <div class="flex gap-2 shrink-0">
                        <form method="POST"><?= csrf_field() ?><input type="hidden" name="action" value="group_decision"><input type="hidden" name="group_id" value="<?= (int)$pg['id'] ?>"><input type="hidden" name="decision" value="approved"><button class="px-3 py-1.5 rounded-lg bg-emerald-600 text-white font-black">Approve</button></form>
                        <form method="POST"><?= csrf_field() ?><input type="hidden" name="action" value="group_decision"><input type="hidden" name="group_id" value="<?= (int)$pg['id'] ?>"><input type="hidden" name="decision" value="rejected"><button class="px-3 py-1.5 rounded-lg bg-rose-600 text-white font-black">Reject</button></form>
                    </div>
                </div>
            <?php endforeach; endif; ?>
        </div>

        <!-- Pending Profiles + Moderation Log -->
        <?php if (!empty($pending_profiles)): ?>
        <div class="bg-white rounded-3xl border border-slate-200 shadow-sm p-6 space-y-3">
            <h3 class="text-sm font-black text-slate-900 uppercase">Profiles Awaiting Verification (<?= count($pending_profiles) ?>)</h3>
            <?php foreach ($pending_profiles as $pp): ?>
                <div class="flex items-center justify-between gap-3 p-3 rounded-2xl bg-slate-50 border border-slate-200 text-xs">
                    <div><p class="font-black"><?= htmlspecialchars($pp['name']) ?> • <?= htmlspecialchars($pp['branch']) ?> S<?= (int)$pp['semester'] ?></p><p class="text-slate-500"><?= htmlspecialchars($pp['college_name']) ?></p></div>
                    <form method="POST"><?= csrf_field() ?><input type="hidden" name="action" value="profile_decision"><input type="hidden" name="user_id" value="<?= (int)$pp['id'] ?>"><input type="hidden" name="approved" value="1"><button class="px-3 py-1.5 rounded-lg bg-indigo-600 text-white font-black">Verify</button></form>
                </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>

        <div class="bg-white rounded-3xl border border-slate-200 shadow-sm p-6 space-y-3">
            <h3 class="text-sm font-black text-slate-900 uppercase">Safety Log: Flagged / Auto-Blocked NSFW Attempts (<?= count($flagged_msgs) ?>)</h3>
            <?php if (empty($flagged_msgs)): ?>
                <p class="text-xs text-slate-400">Clean community! Zero flagged or blocked messages.</p>
            <?php else: foreach ($flagged_msgs as $fm): ?>
                <div class="p-3 rounded-2xl bg-rose-50/70 border border-rose-200 text-xs flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <p class="font-black text-rose-900"><?= htmlspecialchars($fm['sender_name']) ?> <span class="text-[10px] font-bold">[<?= htmlspecialchars($fm['moderation_status']) ?> • Strikes: <?= (int)$fm['chat_strikes'] ?>]</span></p>
                        <p class="text-slate-700"><?= htmlspecialchars($fm['body']) ?></p>
                        <p class="text-[10px] text-rose-700"><?= htmlspecialchars($fm['flag_reason']) ?></p>
                    </div>
                    <div class="flex gap-1.5">
                        <form method="POST"><?= csrf_field() ?><input type="hidden" name="action" value="delete_flagged_msg"><input type="hidden" name="message_id" value="<?= (int)$fm['id'] ?>"><button class="px-2.5 py-1 rounded-lg bg-slate-800 text-white text-[11px] font-bold">Clear</button></form>
                        <?php if (intval($fm['chat_banned']) === 0): ?>
                        <form method="POST"><?= csrf_field() ?><input type="hidden" name="action" value="ban_toggle"><input type="hidden" name="user_id" value="<?= (int)$fm['sender_id'] ?>"><input type="hidden" name="ban" value="1"><button class="px-2.5 py-1 rounded-lg bg-rose-600 text-white text-[11px] font-bold">Ban User</button></form>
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
                            <form method="POST"><?= csrf_field() ?><input type="hidden" name="action" value="ban_toggle"><input type="hidden" name="user_id" value="<?= (int)$bu['id'] ?>"><input type="hidden" name="ban" value="0"><button class="px-2.5 py-1 rounded-lg bg-emerald-600 text-white font-bold">Restore Access</button></form>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/common/bottom.php'; ?>
