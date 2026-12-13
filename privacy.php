<?php
// /privacy.php
require_once __DIR__ . '/common/header.php';
?>
<div class="p-4 space-y-5 pb-20">
    <div class="bg-white rounded-2xl border border-slate-100 shadow-sm p-5 space-y-4">
        <div class="border-b border-slate-100 pb-3">
            <span class="text-[10px] font-black uppercase tracking-widest text-indigo-600">Legal & Privacy</span>
            <h1 class="text-xl font-black text-slate-900 mt-0.5">Privacy Policy</h1>
            <p class="text-[11px] text-slate-400">Last updated: <?php echo date('F Y'); ?></p>
        </div>

        <div class="space-y-3 text-xs text-slate-600 leading-relaxed">
            <p><strong><?php echo htmlspecialchars($app_name); ?></strong> respects your privacy and is committed to protecting the personal data of students and guests using our mobile and web platform.</p>

            <h2 class="font-extrabold text-slate-900 text-sm pt-2">1. Information We Collect</h2>
            <ul class="list-disc pl-5 space-y-1">
                <li><strong>Guest Users:</strong> You can browse courses, syllabus, notes, notices, and free preview lessons without creating an account.</li>
                <li><strong>Registered Students:</strong> When you sign up, we collect your name, email address, phone number, engineering branch, and semester to personalize your learning and issue certificates.</li>
                <li><strong>Learning Activity:</strong> Video watch progress, quiz scores, assignments, and discussion messages are stored to track your course completion.</li>
                <li><strong>Payments:</strong> Payments are processed securely via Razorpay / Google Play Billing / UPI. We do not store card numbers or UPI PINs on our servers.</li>
            </ul>

            <h2 class="font-extrabold text-slate-900 text-sm pt-2">2. How We Use Information</h2>
            <p>We use your information strictly to deliver enrolled courses, sync your study progress across devices, issue verified course certificates, and provide student support.</p>

            <h2 class="font-extrabold text-slate-900 text-sm pt-2">3. Account Deletion & Data Rights</h2>
            <p>You can permanently delete your account and personal data at any time from your Profile or directly via the <a href="delete_account.php" class="text-indigo-600 font-bold underline">Delete Account</a> page.</p>

            <h2 class="font-extrabold text-slate-900 text-sm pt-2">4. Contact Us</h2>
            <p>For any privacy questions, contact us at <a href="mailto:<?php echo htmlspecialchars($settings['support_email']); ?>" class="text-indigo-600 font-bold"><?php echo htmlspecialchars($settings['support_email']); ?></a> or <?php echo htmlspecialchars($settings['support_phone']); ?>.</p>
        </div>
    </div>
</div>
<?php require_once __DIR__ . '/common/bottom.php'; ?>
