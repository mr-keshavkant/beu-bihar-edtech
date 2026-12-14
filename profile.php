<?php
// /profile.php
require_once __DIR__ . '/common/config.php';

$success_msg = '';
$error_msg = '';

if (isset($_SESSION['user_id']) && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $user_id = (int)$_SESSION['user_id'];
    if (!verify_csrf()) {
        $error_msg = 'Security token expired. Please refresh and try again.';
    } else {
        $name = trim($_POST['name'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $branch = trim($_POST['branch'] ?? 'CSE');
        $semester = max(1, min(8, intval($_POST['semester'] ?? 1)));
        $password = $_POST['password'] ?? '';

        if (empty($name) || empty($phone) || empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error_msg = 'Please enter a valid name, phone, and email address.';
        } else {
            try {
                $stmt = $db->prepare("SELECT COUNT(*) FROM users WHERE email = ? AND id != ?");
                $stmt->execute([$email, $user_id]);
                if ($stmt->fetchColumn() > 0) {
                    $error_msg = 'Email address is already in use by another account.';
                } else {
                    if (!empty($password)) {
                        if (strlen($password) < 6) {
                            $error_msg = 'New password must be at least 6 characters.';
                        } else {
                            $hashed_pass = password_hash($password, PASSWORD_DEFAULT);
                            $stmt_update = $db->prepare("UPDATE users SET name = ?, phone = ?, email = ?, branch = ?, semester = ?, password = ? WHERE id = ?");
                            $stmt_update->execute([$name, $phone, $email, $branch, $semester, $hashed_pass, $user_id]);
                        }
                    } else {
                        $stmt_update = $db->prepare("UPDATE users SET name = ?, phone = ?, email = ?, branch = ?, semester = ? WHERE id = ?");
                        $stmt_update->execute([$name, $phone, $email, $branch, $semester, $user_id]);
                    }

                    if (empty($error_msg)) {
                        $_SESSION['user_name'] = $name;
                        $_SESSION['user_email'] = $email;
                        $_SESSION['user_phone'] = $phone;
                        $_SESSION['user_branch'] = $branch;
                        $_SESSION['user_semester'] = $semester;
                        $success_msg = 'Profile updated successfully!';
                    }
                }
            } catch (PDOException $e) {
                error_log('Profile update error: ' . $e->getMessage());
                $error_msg = 'Unable to update profile right now.';
            }
        }
    }
}

require_once __DIR__ . '/common/header.php';

$user = [];
if ($user_logged_in && !empty($_SESSION['user_id'])) {
    try {
        $stmt = $db->prepare("SELECT * FROM users WHERE id = ?");
        $stmt->execute([intval($_SESSION['user_id'])]);
        $user = $stmt->fetch() ?: [];
    } catch (Exception $e) {}
}
?>

<div id="profile_container" class="max-w-2xl mx-auto px-4 pt-5 pb-24 space-y-5">
    <div class="glass-panel-strong rounded-3xl p-5 flex items-center justify-between">
        <div class="flex items-center gap-3.5">
            <div class="w-12 h-12 rounded-2xl bg-gradient-to-br from-cyan-400 to-indigo-600 text-white font-black text-lg flex items-center justify-center shadow-lg">
                <?php echo strtoupper(substr($user['name'] ?? 'S', 0, 1)); ?>
            </div>
            <div>
                <h1 class="text-base font-extrabold text-white"><?php echo htmlspecialchars($user['name'] ?? 'Student'); ?></h1>
                <p class="text-[11px] font-bold text-cyan-300"><?php echo htmlspecialchars($user['branch'] ?? 'CSE'); ?> • Semester <?php echo (int)($user['semester'] ?? 1); ?></p>
            </div>
        </div>
        <a href="index.php" class="glass-pill px-3.5 py-2 rounded-xl text-xs font-bold text-slate-200 hover:bg-white/15">
            <i class="fas fa-home mr-1 text-cyan-300"></i> Home
        </a>
    </div>

    <div class="space-y-4">
            <!-- Streak & XP Banner -->
            <div class="grid grid-cols-2 gap-3">
                <div class="bg-amber-50 border border-amber-100 rounded-2xl p-3.5 flex items-center gap-3">
                    <div class="w-10 h-10 bg-amber-500 text-white rounded-xl flex items-center justify-center text-lg">
                        <i class="fas fa-fire"></i>
                    </div>
                    <div>
                        <p class="text-[9px] font-black uppercase tracking-widest text-amber-700">Study Streak</p>
                        <p class="text-lg font-black text-slate-900"><?php echo (int)($user['study_streak'] ?? 0); ?> Days</p>
                    </div>
                </div>
                <div class="bg-indigo-50 border border-indigo-100 rounded-2xl p-3.5 flex items-center gap-3">
                    <div class="w-10 h-10 bg-indigo-600 text-white rounded-xl flex items-center justify-center text-lg">
                        <i class="fas fa-star"></i>
                    </div>
                    <div>
                        <p class="text-[9px] font-black uppercase tracking-widest text-indigo-700">Learning XP</p>
                        <p class="text-lg font-black text-slate-900"><?php echo (int)($user['xp_points'] ?? 0); ?> XP</p>
                    </div>
                </div>
            </div>

            <?php if (!empty($success_msg)): ?>
                <div class="p-3 bg-emerald-50 border border-emerald-200 text-emerald-700 text-xs font-bold rounded-xl text-center">
                    <i class="fas fa-check-circle mr-1"></i> <?php echo htmlspecialchars($success_msg); ?>
                </div>
            <?php endif; ?>

            <?php if (!empty($error_msg)): ?>
                <div class="p-3 bg-red-50 border border-red-200 text-red-700 text-xs font-bold rounded-xl text-center">
                    <i class="fas fa-exclamation-triangle mr-1"></i> <?php echo htmlspecialchars($error_msg); ?>
                </div>
            <?php endif; ?>

            <form action="profile.php" method="POST" class="bg-white border border-slate-100 rounded-2xl p-5 space-y-3.5 shadow-sm">
                <?php echo csrf_field(); ?>
                <div>
                    <label class="block text-[10px] font-black uppercase tracking-widest text-gray-400 mb-1">Full Name</label>
                    <input type="text" name="name" required value="<?php echo htmlspecialchars($user['name'] ?? ''); ?>" class="w-full bg-gray-50 border border-gray-200 rounded-xl px-3.5 py-2.5 text-sm focus:outline-none focus:border-indigo-600">
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-[10px] font-black uppercase tracking-widest text-gray-400 mb-1">Branch</label>
                        <select name="branch" class="w-full bg-gray-50 border border-gray-200 rounded-xl px-3 py-2.5 text-xs font-bold focus:outline-none focus:border-indigo-600">
                            <?php foreach (['CSE', 'CE', 'ME', 'EE', 'ECE', 'AI/ML', 'Other'] as $br): ?>
                                <option value="<?php echo $br; ?>" <?php echo (($user['branch'] ?? 'CSE') === $br) ? 'selected' : ''; ?>><?php echo $br; ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label class="block text-[10px] font-black uppercase tracking-widest text-gray-400 mb-1">Semester</label>
                        <select name="semester" class="w-full bg-gray-50 border border-gray-200 rounded-xl px-3 py-2.5 text-xs font-bold focus:outline-none focus:border-indigo-600">
                            <?php for ($s = 1; $s <= 8; $s++): ?>
                                <option value="<?php echo $s; ?>" <?php echo ((int)($user['semester'] ?? 1) === $s) ? 'selected' : ''; ?>>Sem <?php echo $s; ?></option>
                            <?php endfor; ?>
                        </select>
                    </div>
                </div>

                <div>
                    <label class="block text-[10px] font-black uppercase tracking-widest text-gray-400 mb-1">Phone Number</label>
                    <input type="tel" name="phone" required value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>" class="w-full bg-gray-50 border border-gray-200 rounded-xl px-3.5 py-2.5 text-sm focus:outline-none focus:border-indigo-600">
                </div>

                <div>
                    <label class="block text-[10px] font-black uppercase tracking-widest text-gray-400 mb-1">Email Address</label>
                    <input type="email" name="email" required value="<?php echo htmlspecialchars($user['email'] ?? ''); ?>" class="w-full bg-gray-50 border border-gray-200 rounded-xl px-3.5 py-2.5 text-sm focus:outline-none focus:border-indigo-600">
                </div>

                <div>
                    <label class="block text-[10px] font-black uppercase tracking-widest text-gray-400 mb-1">New Password (optional)</label>
                    <input type="password" name="password" minlength="6" class="w-full bg-gray-50 border border-gray-200 rounded-xl px-3.5 py-2.5 text-sm focus:outline-none focus:border-indigo-600" placeholder="Leave blank to keep current">
                </div>

                <button type="submit" class="w-full btn-glow py-3 rounded-xl text-xs font-black uppercase tracking-widest shadow-lg">
                    Save Changes <i class="fas fa-save ml-1"></i>
                </button>
            </form>

            <div class="space-y-2.5">
                <a href="login.php?logout=1" class="block w-full text-center bg-red-50 border border-red-100 text-red-600 py-3 rounded-xl text-xs font-black uppercase tracking-widest hover:bg-red-100 transition">
                    <i class="fas fa-sign-out-alt mr-1"></i> Log Out
                </a>
                <div class="flex items-center justify-between px-2 text-[11px] font-bold text-slate-400">
                    <a href="privacy.php" class="hover:text-indigo-600">Privacy Policy</a>
                    <a href="terms.php" class="hover:text-indigo-600">Terms</a>
                    <a href="delete_account.php" class="text-red-500 hover:underline">Delete Account</a>
                </div>
            </div>
    </div>
</div>

<?php require_once __DIR__ . '/common/bottom.php'; ?>
