<?php
// /privacy.php
$page_title = 'Privacy Policy';
require_once __DIR__ . '/common/header.php';
?>
<div class="w-full max-w-3xl mx-auto p-4 sm:p-6 space-y-5 pb-24">
    <div class="glass-panel-strong rounded-3xl p-5 sm:p-7 space-y-4">
        <div class="border-b border-white/10 pb-3">
            <span class="text-[10px] font-black uppercase tracking-widest text-cyan-300">Legal &amp; Privacy</span>
            <h1 class="text-xl font-black text-white mt-0.5">Privacy Policy — <?php echo htmlspecialchars($app_name); ?></h1>
            <p class="text-[11px] text-slate-400">Last updated: <?php echo date('F Y'); ?></p>
        </div>

        <div class="space-y-3 text-xs sm:text-sm text-slate-300 leading-relaxed">
            <div class="p-3.5 rounded-2xl bg-amber-500/15 border border-amber-400/35 text-xs text-amber-200 leading-relaxed">
                <strong>Non-Government Disclaimer:</strong> <?php echo htmlspecialchars($app_app_disc = ($app_vis['disclaimer_text'] ?? 'Independent Student Study Companion — Not affiliated with, endorsed by, or representing Bihar Engineering University (BEU Patna) or any Government entity.')); ?>
            </div>
            <p><strong><?php echo htmlspecialchars($app_name); ?></strong> is an independent academic study companion built to help engineering students organize syllabus outlines, study notes, previous exam practice papers, and peer discussions. We are committed to safeguarding your personal information and giving you full control over your account and privacy settings.</p>

            <h2 class="font-extrabold text-white text-sm pt-2">1. Information We Collect</h2>
            <ul class="list-disc pl-5 space-y-1.5">
                <li><strong>Account &amp; Profile Details:</strong> When you register via Email OTP, Password, or Google Sign-In, we collect your name, email address, engineering branch, semester, and optional college/phone details to personalize syllabus, notes, PYQs, and study rooms.</li>
                <li><strong>BEU Connect Campus Chat &amp; Media:</strong> Messages, study group posts, and allowed study documents/images shared inside BEU Connect are stored to deliver peer collaboration, with automated safety moderation and retention cleanup.</li>
                <li><strong>Learning Progress:</strong> Enrolled free/study modules, quiz scores, and certificate records are stored to sync progress across sessions.</li>
            </ul>

            <h2 class="font-extrabold text-white text-sm pt-2">2. Privacy Controls &amp; Safety</h2>
            <ul class="list-disc pl-5 space-y-1.5">
                <li>You can control who can view your email, phone number, registration number, and bio (Public, Friends Only, or Hidden) directly inside <a href="profile.php" class="text-cyan-300 font-bold underline">Profile Settings</a>.</li>
                <li>We do not sell personal data or share student contact details with third-party advertisers.</li>
            </ul>

            <h2 class="font-extrabold text-white text-sm pt-2">3. Account &amp; Data Deletion Rights</h2>
            <p>You can permanently delete your account, profile details, and associated activity at any time via the <a href="delete_account.php" class="text-rose-400 font-bold underline">Delete Account</a> page (or inside the app under Profile).</p>

            <h2 class="font-extrabold text-white text-sm pt-2">4. Contact &amp; Support</h2>
            <p>For privacy requests, content removal, or assistance, email <a href="mailto:<?php echo htmlspecialchars($settings['support_email']); ?>" class="text-cyan-300 font-bold"><?php echo htmlspecialchars($settings['support_email']); ?></a> or call <?php echo htmlspecialchars($settings['support_phone']); ?>.</p>
        </div>
    </div>
</div>
<?php require_once __DIR__ . '/common/bottom.php'; ?>
