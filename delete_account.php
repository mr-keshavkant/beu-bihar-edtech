<?php
// /delete_account.php
require_once __DIR__ . '/common/config.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php?redirect=delete_account.php');
    exit;
}

$user_id = (int)$_SESSION['user_id'];
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $error = 'Security token expired. Please refresh and try again.';
    } else {
        $password = $_POST['password'] ?? '';
        $confirm = trim($_POST['confirm_text'] ?? '');

        $stmt = $db->prepare("SELECT password FROM users WHERE id = ?");
        $stmt->execute([$user_id]);
        $user = $stmt->fetch();

        if ($confirm !== 'DELETE') {
            $error = 'Please type DELETE in uppercase to confirm.';
        } elseif (!$user || !password_verify($password, $user['password'])) {
            $error = 'Incorrect password.';
        } else {
            try {
                // Remove user orders manually if FK is not cascade on orders, then delete user
                $db->prepare("DELETE FROM orders WHERE user_id = ?")->execute([$user_id]);
                $db->prepare("DELETE FROM play_purchases WHERE user_id = ?")->execute([$user_id]);
                $db->prepare("DELETE FROM users WHERE id = ?")->execute([$user_id]);

                session_unset();
                session_destroy();
                beu_clear_remember_cookie($is_https);
                header('Location: login.php?deleted=1');
                exit;
            } catch (PDOException $e) {
                error_log('Delete account error: ' . $e->getMessage());
                $error = 'Unable to delete account right now. Please contact support.';
            }
        }
    }
}

require_once __DIR__ . '/common/header.php';
?>
<div class="p-4 pb-20">
    <div class="bg-white rounded-2xl border border-red-100 shadow-sm p-5 space-y-4">
        <div class="flex items-center gap-3 border-b border-red-50 pb-3">
            <div class="w-10 h-10 rounded-xl bg-red-50 text-red-600 flex items-center justify-center">
                <i class="fas fa-user-times"></i>
            </div>
            <div>
                <h1 class="text-base font-black text-slate-900">Delete Account</h1>
                <p class="text-[11px] text-slate-400">Permanently erase your profile & learning data</p>
            </div>
        </div>

        <?php if ($error): ?>
            <div class="p-3 bg-red-50 border border-red-200 text-red-700 text-xs font-bold rounded-xl">
                <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>

        <div class="bg-amber-50 border border-amber-200 rounded-xl p-3.5 text-xs text-amber-900 space-y-1">
            <p class="font-bold"><i class="fas fa-exclamation-triangle mr-1"></i> Warning: This cannot be undone</p>
            <p class="text-[11px]">All enrolled courses, progress, quiz attempts, assignments, and certificates tied to your account will be permanently deleted.</p>
        </div>

        <form method="POST" action="delete_account.php" class="space-y-3.5">
            <?php echo csrf_field(); ?>
            <div>
                <label class="block text-[10px] font-black uppercase tracking-widest text-slate-500 mb-1">Confirm Password</label>
                <input type="password" name="password" required class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2.5 text-sm focus:outline-none focus:border-red-500" placeholder="Enter your password">
            </div>
            <div>
                <label class="block text-[10px] font-black uppercase tracking-widest text-slate-500 mb-1">Type DELETE to confirm</label>
                <input type="text" name="confirm_text" required pattern="DELETE" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2.5 text-sm font-mono focus:outline-none focus:border-red-500" placeholder="DELETE">
            </div>
            <button type="submit" class="w-full bg-red-600 text-white py-3 rounded-xl text-xs font-black uppercase tracking-widest hover:bg-red-700 transition">
                Permanently Delete My Account
            </button>
        </form>

        <div class="text-center pt-2">
            <a href="profile.php" class="text-xs font-bold text-slate-500 hover:text-indigo-600">Cancel & Go Back</a>
        </div>
    </div>
</div>
<?php require_once __DIR__ . '/common/bottom.php'; ?>
