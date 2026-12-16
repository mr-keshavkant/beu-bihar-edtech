<?php
// /profile.php — Mandatory Complete Student Profile + Avatar Upload + Granular Field Privacy Controls
require_once __DIR__ . '/common/config.php';
require_once __DIR__ . '/common/chat_helper.php';

ensure_chat_schema($db);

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
        $branch = trim($_POST['branch'] ?? '');
        $semester = max(0, min(8, intval($_POST['semester'] ?? 0)));
        $college_name = trim($_POST['college_name'] ?? '');
        $reg_no = trim($_POST['reg_no'] ?? '');
        $bio = trim($_POST['bio'] ?? '');
        $password = $_POST['password'] ?? '';

        $priv_arr = [
            'phone' => in_array($_POST['priv_phone'] ?? '', ['public', 'friends', 'hidden'], true) ? $_POST['priv_phone'] : 'hidden',
            'email' => in_array($_POST['priv_email'] ?? '', ['public', 'friends', 'hidden'], true) ? $_POST['priv_email'] : 'friends',
            'reg_no' => in_array($_POST['priv_reg_no'] ?? '', ['public', 'friends', 'hidden'], true) ? $_POST['priv_reg_no'] : 'friends',
            'bio' => in_array($_POST['priv_bio'] ?? '', ['public', 'friends', 'hidden'], true) ? $_POST['priv_bio'] : 'public'
        ];
        $priv_json = json_encode($priv_arr);

        $mod_bio = moderate_chat_content($name . ' ' . $college_name . ' ' . $bio, '', true);

        if (empty($name) || empty($phone) || empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error_msg = 'Please enter a valid full name, phone, and email address.';
        } elseif ($branch === '' || $semester < 1 || $college_name === '') {
            $error_msg = 'College Name, Engineering Branch, and Semester are mandatory for BEU Connect & Study Hub.';
        } elseif (!$mod_bio['allowed']) {
            $error_msg = $mod_bio['reason'];
        } else {
            try {
                $stmt = $db->prepare("SELECT COUNT(*) FROM users WHERE email = ? AND id != ?");
                $stmt->execute([$email, $user_id]);
                if ($stmt->fetchColumn() > 0) {
                    $error_msg = 'Email address is already in use by another account.';
                } else {
                    $chat_cfg = get_chat_admin_settings($db);
                    $cur_user = $db->prepare("SELECT * FROM users WHERE id = ?");
                    $cur_user->execute([$user_id]);
                    $u_cur = $cur_user->fetch() ?: [];

                    $avatar_fid = (int)($u_cur['avatar_file_id'] ?? 0);
                    $avatar_st = $u_cur['avatar_status'] ?? 'approved';
                    if (!empty($_FILES['avatar']) && ($_FILES['avatar']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
                        $av = validate_and_store_chat_file($db, $user_id, $_FILES['avatar'], $chat_cfg, true);
                        if (!$av['ok']) {
                            $error_msg = $av['error'];
                        } else {
                            $avatar_fid = $av['file_id'];
                            $avatar_st = $av['status'];
                        }
                    }

                    $prof_approved = (($chat_cfg['chat_require_profile_approval'] ?? '0') === '1' && intval($u_cur['profile_completed'] ?? 0) === 0) ? 0 : intval($u_cur['profile_approved'] ?? 1);

                    if ($error_msg === '') {
                        if (!empty($password)) {
                            if (strlen($password) < 6) {
                                $error_msg = 'New password must be at least 6 characters.';
                            } else {
                                $hashed_pass = password_hash($password, PASSWORD_DEFAULT);
                                $db->prepare("UPDATE users SET name=?, phone=?, email=?, branch=?, semester=?, college_name=?, reg_no=?, bio=?, avatar_file_id=?, avatar_status=?, profile_completed=1, profile_approved=?, privacy_json=?, password=? WHERE id=?")
                                   ->execute([$name, $phone, $email, $branch, $semester, $college_name, $reg_no, $bio, $avatar_fid, $avatar_st, $prof_approved, $priv_json, $hashed_pass, $user_id]);
                            }
                        } else {
                            $db->prepare("UPDATE users SET name=?, phone=?, email=?, branch=?, semester=?, college_name=?, reg_no=?, bio=?, avatar_file_id=?, avatar_status=?, profile_completed=1, profile_approved=?, privacy_json=? WHERE id=?")
                               ->execute([$name, $phone, $email, $branch, $semester, $college_name, $reg_no, $bio, $avatar_fid, $avatar_st, $prof_approved, $priv_json, $user_id]);
                        }

                        if ($error_msg === '') {
                            $_SESSION['user_name'] = $name;
                            $_SESSION['user_email'] = $email;
                            $_SESSION['user_phone'] = $phone;
                            $_SESSION['user_branch'] = $branch;
                            $_SESSION['user_semester'] = $semester;
                            $success_msg = ($avatar_st === 'pending')
                                ? 'Profile saved! Profile photo is queued for quick Admin approval before showing publicly.'
                                : 'Complete BEU Profile & Privacy settings updated!';
                        }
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
$priv = get_user_privacy_map($user);
$is_complete = user_has_complete_profile($user);
$has_av = (intval($user['avatar_file_id'] ?? 0) > 0);
?>

<div id="profile_container" class="w-full max-w-2xl mx-auto px-3 sm:px-5 pt-4 pb-24 space-y-5 min-w-0">
    <div class="glass-panel-strong rounded-3xl p-4 sm:p-5 flex items-center justify-between gap-3">
        <div class="flex items-center gap-3.5 min-w-0">
            <?php if ($has_av): ?>
                <img src="api/chat_file.php?id=<?php echo (int)$user['avatar_file_id']; ?>" alt="Avatar" class="w-12 h-12 rounded-2xl object-cover border border-white/25 shadow-lg shrink-0">
            <?php else: ?>
                <div class="w-12 h-12 rounded-2xl bg-gradient-to-br from-cyan-400 to-indigo-600 text-white keep-white font-black text-lg flex items-center justify-center shadow-lg shrink-0">
                    <?php echo strtoupper(substr($user['name'] ?? 'S', 0, 1)); ?>
                </div>
            <?php endif; ?>
            <div class="min-w-0">
                <div class="flex items-center gap-2">
                    <h1 class="text-base font-extrabold text-white truncate"><?php echo htmlspecialchars($user['name'] ?? 'Student'); ?></h1>
                    <?php if ($is_complete): ?>
                        <span class="px-2 py-0.5 rounded-full bg-emerald-500/20 text-emerald-300 text-[9px] font-black uppercase">Verified Profile</span>
                    <?php else: ?>
                        <span class="px-2 py-0.5 rounded-full bg-amber-500/20 text-amber-300 text-[9px] font-black uppercase">Incomplete</span>
                    <?php endif; ?>
                </div>
                <p class="text-[11px] font-bold text-cyan-300 truncate">
                    <?php echo !empty($user['college_name']) ? htmlspecialchars($user['college_name']) . ' • ' : ''; ?>
                    <?php echo !empty($user['branch']) ? htmlspecialchars($user['branch']) . (!empty($user['semester']) ? ' Sem ' . (int)$user['semester'] : '') : 'Complete details below'; ?>
                </p>
            </div>
        </div>
        <a href="chat.php" class="btn-glow px-3.5 py-2 rounded-xl text-xs font-extrabold shrink-0">
            <i class="fas fa-comments mr-1"></i> Open Chat
        </a>
    </div>

    <div class="grid grid-cols-2 gap-3">
        <div class="glass-panel rounded-2xl p-3.5 flex items-center gap-3">
            <div class="w-10 h-10 bg-amber-500 text-white keep-white rounded-xl flex items-center justify-center text-lg shrink-0"><i class="fas fa-fire"></i></div>
            <div><p class="text-[9px] font-black uppercase tracking-widest text-slate-400">Study Streak</p><p class="text-base font-black text-white"><?php echo (int)($user['study_streak'] ?? 0); ?> Days</p></div>
        </div>
        <div class="glass-panel rounded-2xl p-3.5 flex items-center gap-3">
            <div class="w-10 h-10 bg-indigo-600 text-white keep-white rounded-xl flex items-center justify-center text-lg shrink-0"><i class="fas fa-star"></i></div>
            <div><p class="text-[9px] font-black uppercase tracking-widest text-slate-400">Learning XP</p><p class="text-base font-black text-white"><?php echo (int)($user['xp_points'] ?? 0); ?> XP</p></div>
        </div>
    </div>

    <?php if (!empty($success_msg)): ?>
        <div class="p-3.5 bg-emerald-500/15 border border-emerald-400/35 text-emerald-300 text-xs font-bold rounded-2xl text-center">
            <i class="fas fa-check-circle mr-1"></i> <?php echo htmlspecialchars($success_msg); ?>
        </div>
    <?php endif; ?>
    <?php if (!empty($error_msg)): ?>
        <div class="p-3.5 bg-rose-500/15 border border-rose-400/35 text-rose-300 text-xs font-bold rounded-2xl text-center">
            <i class="fas fa-exclamation-triangle mr-1"></i> <?php echo htmlspecialchars($error_msg); ?>
        </div>
    <?php endif; ?>

    <form action="profile.php" method="POST" enctype="multipart/form-data" class="glass-panel-strong rounded-3xl p-4 sm:p-6 space-y-4">
        <?php echo csrf_field(); ?>
        <div class="flex flex-wrap items-center justify-between gap-2 pb-2 border-b border-white/10">
            <div>
                <h2 class="text-sm font-extrabold text-white">Complete Academic Profile &amp; Chat Identity</h2>
                <p class="text-[11px] text-slate-400">Required once to unlock BEU Connect Friend &amp; Study Group Chats.</p>
            </div>
            <?php if ($has_av && ($user['avatar_status'] ?? '') === 'pending'): ?>
                <span class="px-2.5 py-1 rounded-full bg-amber-500/20 text-amber-300 text-[10px] font-black">Photo Pending Admin Approval</span>
            <?php endif; ?>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div>
                <label class="block text-[10px] font-black uppercase tracking-widest text-slate-400 mb-1">Full Name *</label>
                <input type="text" name="name" required value="<?php echo htmlspecialchars($user['name'] ?? ''); ?>" class="w-full glass-input rounded-xl px-3.5 py-2.5 text-sm">
            </div>
            <div>
                <label class="block text-[10px] font-black uppercase tracking-widest text-slate-400 mb-1">Profile Photo (JPG/PNG/WEBP)</label>
                <input type="file" name="avatar" accept=".jpg,.jpeg,.png,.webp" class="w-full glass-input rounded-xl px-3 py-2 text-xs">
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div>
                <label class="block text-[10px] font-black uppercase tracking-widest text-slate-400 mb-1">BEU Engineering College Name *</label>
                <input type="text" name="college_name" required placeholder="e.g. MIT Muzaffarpur, BCE Bhagalpur, GCE Gaya..." value="<?php echo htmlspecialchars($user['college_name'] ?? ''); ?>" class="w-full glass-input rounded-xl px-3.5 py-2.5 text-xs font-bold">
            </div>
            <div>
                <label class="block text-[10px] font-black uppercase tracking-widest text-slate-400 mb-1">BEU Registration No (optional)</label>
                <input type="text" name="reg_no" placeholder="e.g. 22105110045" value="<?php echo htmlspecialchars($user['reg_no'] ?? ''); ?>" class="w-full glass-input rounded-xl px-3.5 py-2.5 text-xs font-mono">
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div>
                <label class="block text-[10px] font-black uppercase tracking-widest text-slate-400 mb-1">Branch *</label>
                <select name="branch" required class="w-full glass-input rounded-xl px-3 py-2.5 text-xs font-bold">
                    <option value="" disabled <?php echo empty($user['branch']) ? 'selected' : ''; ?>>Select Your Branch...</option>
                    <?php foreach (['CSE', 'CE', 'ME', 'EE', 'ECE', 'AI/ML', 'Other'] as $br): ?>
                        <option value="<?php echo $br; ?>" <?php echo (($user['branch'] ?? '') === $br) ? 'selected' : ''; ?>><?php echo $br; ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="block text-[10px] font-black uppercase tracking-widest text-slate-400 mb-1">Semester *</label>
                <select name="semester" required class="w-full glass-input rounded-xl px-3 py-2.5 text-xs font-bold">
                    <option value="" disabled <?php echo empty($user['semester']) ? 'selected' : ''; ?>>Select Semester...</option>
                    <?php for ($s = 1; $s <= 8; $s++): ?>
                        <option value="<?php echo $s; ?>" <?php echo ((int)($user['semester'] ?? 0) === $s) ? 'selected' : ''; ?>>Sem <?php echo $s; ?></option>
                    <?php endfor; ?>
                </select>
            </div>
        </div>

        <div>
            <label class="block text-[10px] font-black uppercase tracking-widest text-slate-400 mb-1">About / Study Bio</label>
            <textarea name="bio" rows="2" maxlength="250" placeholder="E.g. Preparing for Sem 4 & GATE CSE..." class="w-full glass-input rounded-xl px-3.5 py-2 text-xs"><?php echo htmlspecialchars($user['bio'] ?? ''); ?></textarea>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div>
                <label class="block text-[10px] font-black uppercase tracking-widest text-slate-400 mb-1">Phone Number *</label>
                <input type="tel" name="phone" required value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>" class="w-full glass-input rounded-xl px-3.5 py-2.5 text-sm">
            </div>
            <div>
                <label class="block text-[10px] font-black uppercase tracking-widest text-slate-400 mb-1">Email Address *</label>
                <input type="email" name="email" required value="<?php echo htmlspecialchars($user['email'] ?? ''); ?>" class="w-full glass-input rounded-xl px-3.5 py-2.5 text-sm">
            </div>
        </div>

        <!-- Granular Privacy Visibility Controls -->
        <div class="p-3.5 rounded-2xl bg-white/5 border border-white/10 space-y-2.5">
            <p class="text-[11px] font-black uppercase tracking-wider text-cyan-300"><i class="fas fa-user-shield mr-1"></i> Privacy Controls (Choose Who Sees What)</p>
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-2 text-xs">
                <?php foreach ([
                    'priv_phone' => ['label' => 'Phone', 'cur' => $priv['phone']],
                    'priv_email' => ['label' => 'Email', 'cur' => $priv['email']],
                    'priv_reg_no' => ['label' => 'Reg No.', 'cur' => $priv['reg_no']],
                    'priv_bio' => ['label' => 'Bio', 'cur' => $priv['bio']]
                ] as $fk => $fm): ?>
                    <div>
                        <label class="block text-[10px] font-bold text-slate-400 mb-1"><?php echo $fm['label']; ?></label>
                        <select name="<?php echo $fk; ?>" class="w-full glass-input rounded-lg px-2 py-1.5 text-[11px] font-bold">
                            <option value="public" <?php echo $fm['cur'] === 'public' ? 'selected' : ''; ?>>Everyone</option>
                            <option value="friends" <?php echo $fm['cur'] === 'friends' ? 'selected' : ''; ?>>Friends Only</option>
                            <option value="hidden" <?php echo $fm['cur'] === 'hidden' ? 'selected' : ''; ?>>Hidden</option>
                        </select>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <div>
            <label class="block text-[10px] font-black uppercase tracking-widest text-slate-400 mb-1">New Password (optional)</label>
            <input type="password" name="password" minlength="6" class="w-full glass-input rounded-xl px-3.5 py-2.5 text-sm" placeholder="Leave blank to keep current">
        </div>

        <button type="submit" class="w-full btn-glow py-3 rounded-xl text-xs font-black uppercase tracking-widest shadow-lg">
            Save &amp; Verify Profile <i class="fas fa-check ml-1"></i>
        </button>
    </form>

    <div class="space-y-2.5">
        <a href="login.php?logout=1" class="block w-full text-center bg-red-500/15 border border-red-400/30 text-red-400 py-3 rounded-xl text-xs font-black uppercase tracking-widest hover:bg-red-500/25 transition">
            <i class="fas fa-sign-out-alt mr-1"></i> Log Out
        </a>
        <div class="flex items-center justify-between px-2 text-[11px] font-bold text-slate-400">
            <a href="privacy.php" class="hover:text-cyan-300">Privacy Policy</a>
            <a href="terms.php" class="hover:text-cyan-300">Terms</a>
            <a href="delete_account.php" class="text-rose-400 hover:underline">Delete Account</a>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/common/bottom.php'; ?>
