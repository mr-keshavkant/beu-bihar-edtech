<?php
// /admin/users.php
require_once __DIR__ . '/common/header.php';

$success_msg = '';
$error_msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $error_msg = 'Security token expired.';
    } else {
        $action = $_POST['action'] ?? '';
        if ($action === 'create_user') {
            $name = trim($_POST['name'] ?? '');
            $phone = trim($_POST['phone'] ?? '');
            $email = trim($_POST['email'] ?? '');
            $password = $_POST['password'] ?? '';
            $branch = trim($_POST['branch'] ?? 'CSE');
            $semester = max(1, min(8, intval($_POST['semester'] ?? 1)));

            if (empty($name) || empty($phone) || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 6) {
                $error_msg = 'Valid name, phone, email, and min 6-char password required.';
            } else {
                $chk = $db->prepare("SELECT COUNT(*) FROM users WHERE email = ?");
                $chk->execute([$email]);
                if ($chk->fetchColumn() > 0) {
                    $error_msg = 'Email already registered.';
                } else {
                    $db->prepare("INSERT INTO users (name, phone, email, password, branch, semester, college_name, bio, profile_completed, profile_approved, email_verified) VALUES (?, ?, ?, ?, ?, ?, 'BEU Affiliated College', 'BEU Engineering Student', 1, 1, 1)")
                        ->execute([$name, $phone, $email, password_hash($password, PASSWORD_DEFAULT), $branch, $semester]);
                    $success_msg = "Student '$name' created!";
                }
            }
        } elseif ($action === 'enroll_user') {
            $user_id = intval($_POST['user_id'] ?? 0);
            $course_id = intval($_POST['course_id'] ?? 0);
            if ($user_id > 0 && $course_id > 0) {
                $rcpt = 'adm_' . $user_id . '_' . $course_id . '_' . time();
                $db->prepare("INSERT INTO orders (user_id, course_id, amount, status, razorpay_order_id, payment_id, receipt, payment_method) VALUES (?, ?, 0, 'success', ?, 'ADMIN_GRANTED', ?, 'manual')")
                    ->execute([$user_id, $course_id, $rcpt, $rcpt]);
                $success_msg = 'Course unlocked for student!';
            }
        } elseif ($action === 'reset_password') {
            $user_id = intval($_POST['user_id'] ?? 0);
            $new_pw = $_POST['new_password'] ?? '';
            if ($user_id > 0 && strlen($new_pw) >= 6) {
                $db->prepare("UPDATE users SET password = ? WHERE id = ?")->execute([password_hash($new_pw, PASSWORD_DEFAULT), $user_id]);
                $success_msg = 'Student password reset!';
            } else {
                $error_msg = 'Password must be at least 6 characters.';
            }
        } elseif ($action === 'update_user_meta') {
            $uid = intval($_POST['user_id'] ?? 0);
            $br = trim($_POST['branch'] ?? 'CSE');
            $sem = max(1, min(8, intval($_POST['semester'] ?? 1)));
            $col = trim($_POST['college_name'] ?? '');
            $ban = !empty($_POST['chat_banned']) ? 1 : 0;
            $db->prepare("UPDATE users SET branch = ?, semester = ?, college_name = ?, profile_approved = 1, chat_banned = ? WHERE id = ?")
               ->execute([$br, $sem, $col, $ban, $uid]);
            $success_msg = 'Student profile & permissions updated!';
        } elseif ($action === 'revoke_course') {
            $uid = intval($_POST['user_id'] ?? 0);
            $cid = intval($_POST['course_id'] ?? 0);
            $db->prepare("DELETE FROM orders WHERE user_id = ? AND course_id = ?")->execute([$uid, $cid]);
            $success_msg = 'Course access revoked for student.';
        } elseif ($action === 'delete_user') {
            $uid = intval($_POST['user_id'] ?? 0);
            if ($uid > 0) {
                $db->prepare("DELETE FROM orders WHERE user_id = ?")->execute([$uid]);
                $db->prepare("DELETE FROM users WHERE id = ?")->execute([$uid]);
                $success_msg = 'Student account deleted.';
            }
        }
    }
}

$q = trim($_GET['q'] ?? '');
if ($q !== '') {
    $stmt = $db->prepare("SELECT * FROM users WHERE name LIKE ? OR email LIKE ? OR phone LIKE ? ORDER BY id DESC");
    $like = "%$q%";
    $stmt->execute([$like, $like, $like]);
    $users = $stmt->fetchAll();
} else {
    $users = $db->query("SELECT * FROM users ORDER BY id DESC")->fetchAll();
}
$courses = $db->query("SELECT id, title FROM courses ORDER BY title ASC")->fetchAll();
?>

<div id="users_admin_main" class="p-4 md:p-6 space-y-6 max-w-6xl mx-auto pb-16">
    <div class="flex flex-wrap justify-between items-center gap-3">
        <div>
            <h1 class="text-lg font-black uppercase tracking-wider text-slate-900">Students Registry</h1>
            <p class="text-xs text-slate-500"><?php echo count($users); ?> student(s) found</p>
        </div>
        <form method="GET" action="users.php" class="flex gap-2">
            <input type="text" name="q" value="<?php echo htmlspecialchars($q); ?>" placeholder="Search name, email, phone..." class="bg-white border border-slate-200 rounded-xl px-3.5 py-2 text-xs w-56">
            <button type="submit" class="bg-indigo-600 text-white px-4 py-2 rounded-xl text-xs font-black uppercase">Search</button>
        </form>
    </div>

    <?php if ($success_msg): ?>
        <div class="p-3 bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-bold rounded-xl"><?php echo htmlspecialchars($success_msg); ?></div>
    <?php endif; ?>
    <?php if ($error_msg): ?>
        <div class="p-3 bg-red-50 border border-red-200 text-red-700 text-xs font-bold rounded-xl"><?php echo htmlspecialchars($error_msg); ?></div>
    <?php endif; ?>

    <!-- Create Student Form -->
    <div class="bg-white border border-slate-200 rounded-2xl p-5 shadow-sm">
        <h2 class="text-xs font-black uppercase tracking-widest text-indigo-600 mb-3"><i class="fas fa-user-plus mr-1"></i> Add Student Account</h2>
        <form method="POST" action="users.php" class="grid grid-cols-1 sm:grid-cols-6 gap-3 items-end">
            <?php echo csrf_field(); ?>
            <input type="hidden" name="action" value="create_user">
            <input type="text" name="name" required placeholder="Full Name" class="bg-slate-50 border border-slate-200 rounded-xl px-3 py-2.5 text-xs">
            <input type="tel" name="phone" required placeholder="Phone" class="bg-slate-50 border border-slate-200 rounded-xl px-3 py-2.5 text-xs">
            <input type="email" name="email" required placeholder="Email" class="bg-slate-50 border border-slate-200 rounded-xl px-3 py-2.5 text-xs">
            <select name="branch" class="bg-slate-50 border border-slate-200 rounded-xl px-3 py-2.5 text-xs font-bold">
                <option value="CSE">CSE</option><option value="CE">CE</option><option value="ME">ME</option><option value="EE">EE</option><option value="ECE">ECE</option>
            </select>
            <input type="password" name="password" required minlength="6" placeholder="Password (6+)" class="bg-slate-50 border border-slate-200 rounded-xl px-3 py-2.5 text-xs">
            <button type="submit" class="bg-slate-900 hover:bg-indigo-600 text-white py-2.5 px-4 rounded-xl text-xs font-black uppercase">Create</button>
        </form>
    </div>

    <!-- Users Grid -->
    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <?php if (!empty($users)): ?>
            <?php foreach ($users as $u): ?>
                <div class="bg-white border border-slate-200 rounded-2xl p-4 shadow-sm space-y-3">
                    <div class="flex items-center justify-between gap-2">
                        <div class="flex items-center gap-3 min-w-0">
                            <div class="w-10 h-10 bg-indigo-50 text-indigo-600 rounded-xl flex items-center justify-center font-black">
                                <i class="fas fa-user-graduate"></i>
                            </div>
                            <div class="min-w-0">
                                <h4 class="font-black text-xs text-slate-900 truncate"><?php echo htmlspecialchars($u['name']); ?></h4>
                                <p class="text-[10px] text-slate-400 font-bold">
                                    <?php echo htmlspecialchars($u['branch'] ?? 'CSE'); ?> • Sem <?php echo (int)($u['semester'] ?? 1); ?> • 🔥 <?php echo (int)($u['study_streak'] ?? 0); ?>d • ⭐ <?php echo (int)($u['xp_points'] ?? 0); ?> XP
                                </p>
                            </div>
                        </div>
                        <span class="text-[9px] font-mono text-slate-400">#<?php echo $u['id']; ?></span>
                    </div>

                    <div class="flex flex-wrap justify-between gap-2 text-[11px] text-slate-600 pt-2 border-t border-slate-100">
                        <span><i class="fas fa-envelope text-slate-400 mr-1"></i><?php echo htmlspecialchars($u['email']); ?></span>
                        <span><i class="fas fa-phone text-slate-400 mr-1"></i><?php echo htmlspecialchars($u['phone']); ?></span>
                    </div>

                    <?php if (!empty($courses)): ?>
                        <form method="POST" action="users.php" class="flex gap-2 pt-2 border-t border-slate-100">
                            <?php echo csrf_field(); ?>
                            <input type="hidden" name="action" value="enroll_user">
                            <input type="hidden" name="user_id" value="<?php echo $u['id']; ?>">
                            <select name="course_id" class="flex-1 bg-slate-50 border border-slate-200 rounded-lg px-2.5 py-1.5 text-[11px] font-bold">
                                <?php foreach ($courses as $c): ?>
                                    <option value="<?php echo $c['id']; ?>"><?php echo htmlspecialchars($c['title']); ?></option>
                                <?php endforeach; ?>
                            </select>
                            <button type="submit" class="px-3 py-1.5 bg-emerald-600 text-white rounded-lg text-[10px] font-black uppercase">Unlock</button>
                        </form>
                    <?php endif; ?>

                    <form method="POST" action="users.php" class="grid grid-cols-3 gap-1.5 text-[10px]">
                        <?php echo csrf_field(); ?>
                        <input type="hidden" name="action" value="update_user_meta">
                        <input type="hidden" name="user_id" value="<?php echo $u['id']; ?>">
                        <select name="branch" class="bg-slate-50 border rounded-lg px-2 py-1 font-bold">
                            <?php foreach (['CSE','CE','ME','EE','ECE','AI/ML','Other'] as $br): ?>
                                <option value="<?php echo $br; ?>" <?php echo (($u['branch'] ?? '') === $br) ? 'selected' : ''; ?>><?php echo $br; ?></option>
                            <?php endforeach; ?>
                        </select>
                        <select name="semester" class="bg-slate-50 border rounded-lg px-2 py-1 font-bold">
                            <?php for ($s = 1; $s <= 8; $s++): ?><option value="<?php echo $s; ?>" <?php echo ((int)($u['semester'] ?? 1) === $s) ? 'selected' : ''; ?>>Sem <?php echo $s; ?></option><?php endfor; ?>
                        </select>
                        <button type="submit" class="bg-indigo-600 text-white rounded-lg font-black uppercase">Save Info</button>
                        <input type="text" name="college_name" value="<?php echo htmlspecialchars($u['college_name'] ?? ''); ?>" placeholder="College Name" class="col-span-2 bg-slate-50 border rounded-lg px-2 py-1">
                        <label class="inline-flex items-center justify-center gap-1 bg-rose-50 text-rose-700 rounded-lg px-2 font-bold cursor-pointer"><input type="checkbox" name="chat_banned" value="1" <?php echo !empty($u['chat_banned']) ? 'checked' : ''; ?>> Ban Chat</label>
                    </form>

                    <div class="flex gap-2">
                        <form method="POST" action="users.php" class="flex gap-1.5 flex-1">
                            <?php echo csrf_field(); ?>
                            <input type="hidden" name="action" value="reset_password">
                            <input type="hidden" name="user_id" value="<?php echo $u['id']; ?>">
                            <input type="password" name="new_password" minlength="6" required placeholder="New password (6+)" class="flex-1 bg-slate-50 border border-slate-200 rounded-lg px-2.5 py-1.5 text-[11px]">
                            <button type="submit" class="px-3 py-1.5 bg-slate-800 text-white rounded-lg text-[10px] font-bold">Reset PW</button>
                        </form>
                        <form method="POST" action="users.php" onsubmit="return confirm('Delete this user permanently?')">
                            <?php echo csrf_field(); ?>
                            <input type="hidden" name="action" value="delete_user">
                            <input type="hidden" name="user_id" value="<?php echo $u['id']; ?>">
                            <button type="submit" class="px-3 py-1.5 bg-rose-600 text-white rounded-lg text-[10px] font-black uppercase">Delete</button>
                        </form>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="col-span-2 text-center py-12 bg-white border border-dashed border-slate-200 rounded-2xl text-xs text-slate-400 font-bold uppercase">
                No students found.
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/common/bottom.php'; ?>
