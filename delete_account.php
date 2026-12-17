<?php
// /delete_account.php — Public Google Play Compliant Account & Data Deletion Page
require_once __DIR__ . '/common/config.php';

$is_logged_in = !empty($_SESSION['user_id']);
$user_id = intval($_SESSION['user_id'] ?? 0);
$error = '';
$success = '';

if ($is_logged_in && $_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $error = 'Security token expired. Please refresh and try again.';
    } else {
        $credential = trim((string)($_POST['credential'] ?? ($_POST['password'] ?? '')));
        $confirm = trim((string)($_POST['confirm_text'] ?? ''));

        $stmt = $db->prepare("SELECT email, password, google_sub FROM users WHERE id = ? LIMIT 1");
        $stmt->execute([$user_id]);
        $user = $stmt->fetch();

        $cred_ok = $user && (
            ($credential !== '' && password_verify($credential, (string)$user['password'])) ||
            ($credential !== '' && strcasecmp($credential, (string)$user['email']) === 0)
        );

        if ($confirm !== 'DELETE') {
            $error = 'Please type DELETE in uppercase to confirm.';
        } elseif (!$cred_ok) {
            $error = 'Verification failed. Enter your registered email address or account password.';
        } else {
            try {
                foreach (['orders', 'play_purchases', 'video_progress', 'quiz_attempts'] as $tbl) {
                    try { $db->prepare("DELETE FROM {$tbl} WHERE user_id = ?")->execute([$user_id]); } catch (Exception $e) {}
                }
                try {
                    $db->prepare("DELETE FROM chat_messages WHERE sender_id = ? OR recipient_id = ?")->execute([$user_id, $user_id]);
                    $db->prepare("DELETE FROM chat_friends WHERE user_a = ? OR user_b = ?")->execute([$user_id, $user_id]);
                    $db->prepare("DELETE FROM chat_group_members WHERE user_id = ?")->execute([$user_id]);
                    $db->prepare("DELETE FROM chat_files WHERE uploader_id = ?")->execute([$user_id]);
                } catch (Exception $e) {}
                $db->prepare("DELETE FROM users WHERE id = ?")->execute([$user_id]);

                session_unset();
                session_destroy();
                beu_clear_remember_cookie($is_https);
                header('Location: login.php?deleted=1');
                exit;
            } catch (Exception $e) {
                error_log('Delete account error: ' . $e->getMessage());
                $error = 'Unable to delete account right now. Please contact support.';
            }
        }
    }
}

$page_title = 'Delete Account & Data';
require_once __DIR__ . '/common/header.php';
?>
<div class="w-full max-w-lg mx-auto p-4 sm:p-6 pb-24 space-y-4">
    <div class="glass-panel-strong rounded-3xl p-5 sm:p-6 space-y-4 border border-rose-400/25">
        <div class="flex items-center gap-3 border-b border-white/10 pb-3">
            <div class="w-11 h-11 rounded-2xl bg-rose-500/20 text-rose-400 flex items-center justify-center text-lg shrink-0">
                <i class="fas fa-user-times"></i>
            </div>
            <div>
                <h1 class="text-base font-black text-white">Delete Account &amp; Personal Data</h1>
                <p class="text-[11px] text-slate-400"><?php echo htmlspecialchars($app_name); ?> • Google Play Data Safety Compliance</p>
            </div>
        </div>

        <?php if ($error): ?>
            <div class="p-3 bg-rose-500/20 border border-rose-400/35 text-rose-200 text-xs font-bold rounded-xl">
                <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>

        <div class="bg-amber-500/15 border border-amber-400/30 rounded-2xl p-3.5 text-xs text-amber-200 space-y-1.5">
            <p class="font-extrabold"><i class="fas fa-exclamation-triangle mr-1"></i> What Gets Permanently Deleted</p>
            <p class="text-[11px] leading-relaxed">Deleting your account permanently removes your profile (Name, Email, Phone, Branch, Semester), enrollments, progress history, quiz scores, uploaded chat files, friend links, and community messages.</p>
        </div>

        <?php if (!$is_logged_in): ?>
            <div class="space-y-3 text-xs text-slate-300">
                <p>Sign in to verify ownership of your account, then confirm <strong>DELETE</strong> on this page for immediate automated deletion:</p>
                <a href="login.php?redirect=delete_account.php" class="block w-full btn-glow py-3 rounded-2xl text-xs font-black uppercase tracking-wider text-center">
                    <i class="fas fa-sign-in-alt mr-1.5"></i> Sign In to Delete My Account
                </a>
                <p class="text-[11px] text-slate-400 text-center pt-1">
                    Unable to sign in? Email <a href="mailto:<?php echo htmlspecialchars($settings['support_email']); ?>?subject=Account%20Deletion%20Request" class="text-cyan-300 font-bold underline"><?php echo htmlspecialchars($settings['support_email']); ?></a> from your registered email and your account data will be erased within 48 hours.
                </p>
            </div>
        <?php else: ?>
            <form method="POST" action="delete_account.php" class="space-y-3.5">
                <?php echo csrf_field(); ?>
                <div>
                    <label class="block text-[10px] font-black uppercase tracking-widest text-slate-400 mb-1">Confirm Registered Email OR Password</label>
                    <input type="text" name="credential" required class="w-full glass-input rounded-xl px-3.5 py-2.5 text-sm" placeholder="Enter your account email or password">
                </div>
                <div>
                    <label class="block text-[10px] font-black uppercase tracking-widest text-slate-400 mb-1">Type DELETE to confirm</label>
                    <input type="text" name="confirm_text" required pattern="DELETE" class="w-full glass-input rounded-xl px-3.5 py-2.5 text-sm font-mono uppercase" placeholder="DELETE">
                </div>
                <button type="submit" class="w-full bg-rose-600 hover:bg-rose-500 text-white keep-white py-3 rounded-2xl text-xs font-black uppercase tracking-widest transition shadow-lg">
                    Permanently Delete My Account
                </button>
            </form>

            <div class="text-center pt-2">
                <a href="profile.php" class="text-xs font-bold text-slate-400 hover:text-cyan-300">Cancel &amp; Go Back</a>
            </div>
        <?php endif; ?>
    </div>
</div>
<?php require_once __DIR__ . '/common/bottom.php'; ?>
