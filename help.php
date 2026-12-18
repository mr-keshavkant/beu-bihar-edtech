<?php
// /help.php
require_once __DIR__ . '/common/header.php';

$settings = get_settings($db);
$email = $settings['support_email'] ?: 'support@beubihar.org.in';
$phone = $settings['support_phone'] ?: '+91 98765 43210';
?>

<!-- Help and Support Main Container -->
<div id="help_container" class="pb-16 max-w-sm mx-auto">
    <!-- Header Page Info -->
    <div class="bg-[#0284C7]/5 p-4 border-b border-gray-100 flex items-center justify-between">
        <div>
            <h1 class="text-sm font-black uppercase tracking-widest text-[#0284C7]">Help & Support</h1>
            <p class="text-[10px] text-gray-400 uppercase tracking-wider mt-0.5">We are here to assist you</p>
        </div>
        <a href="index.php" class="text-xs font-bold text-gray-500 uppercase tracking-wider">
            <i class="fas fa-home mr-1"></i> Home
        </a>
    </div>

    <!-- Contact Info Cards -->
    <div class="p-4 space-y-4">
        <!-- Brand Card -->
        <div class="bg-white border border-gray-150 p-6 shadow-sm text-center">
            <div class="w-12 h-12 bg-[#0284C7]/10 text-[#0284C7] rounded-full flex items-center justify-center text-xl mx-auto mb-3">
                <i class="fas fa-headset"></i>
            </div>
            <h2 class="text-xs font-black uppercase tracking-widest text-gray-400 mb-1">Customer Service</h2>
            <h3 class="font-black text-sm text-gray-800 uppercase tracking-wide">Contact our Support Team</h3>
            <p class="text-[10px] text-gray-500 mt-2 leading-relaxed">Our normal operating hours are Monday through Saturday, 9:00 AM to 6:00 PM IST. We strive to reply within 24 hours.</p>
        </div>

        <!-- Phone Card -->
        <a href="tel:<?php echo htmlspecialchars($phone); ?>" class="block bg-white border border-gray-150 p-4 shadow-sm flex items-center space-x-4 hover:bg-gray-50">
            <div class="w-10 h-10 bg-[#0284C7]/10 text-[#0284C7] flex items-center justify-center text-lg flex-shrink-0">
                <i class="fas fa-phone-alt"></i>
            </div>
            <div>
                <span class="block text-[8px] font-black uppercase tracking-widest text-gray-400">Call Support</span>
                <span class="font-bold text-xs text-gray-800"><?php echo htmlspecialchars($phone); ?></span>
            </div>
        </a>

        <!-- Email Card -->
        <a href="mailto:<?php echo htmlspecialchars($email); ?>" class="block bg-white border border-gray-150 p-4 shadow-sm flex items-center space-x-4 hover:bg-gray-50">
            <div class="w-10 h-10 bg-[#0284C7]/10 text-[#0284C7] flex items-center justify-center text-lg flex-shrink-0">
                <i class="fas fa-envelope"></i>
            </div>
            <div>
                <span class="block text-[8px] font-black uppercase tracking-widest text-gray-400">Email Support</span>
                <span class="font-bold text-xs text-gray-800 break-all"><?php echo htmlspecialchars($email); ?></span>
            </div>
        </a>

        <!-- Quick Help Accordions -->
        <div class="mt-6">
            <h4 class="text-[10px] font-black uppercase tracking-widest text-gray-400 mb-3 px-1">Frequently Asked Questions</h4>
            <div class="space-y-2">
                <?php $hide_paid = is_paid_courses_hidden($db); ?>
                <!-- Q1 -->
                <div class="bg-white border border-gray-150 p-4">
                    <h5 class="font-bold text-xs text-gray-800 uppercase tracking-wide mb-1.5"><?php echo $hide_paid ? 'How do I access Syllabus, PYQs, Notes & Free Courses?' : 'How do I access my purchased courses?'; ?></h5>
                    <p class="text-[10px] text-gray-500 leading-relaxed"><?php echo $hide_paid ? 'Open Syllabus, Library (PYQs &amp; Handwritten Notes), or Free Courses directly from the Home screen or bottom navigation bar after signing in.' : 'After completing your payment, your course will be instantly added to your dashboard. Simply click on the <strong>Courses</strong> tab in the bottom navigation bar to start learning.'; ?></p>
                </div>

                <!-- Q2 -->
                <div class="bg-white border border-gray-150 p-4">
                    <h5 class="font-bold text-xs text-gray-800 uppercase tracking-wide mb-1.5">How do I report or block abusive users in Chat?</h5>
                    <p class="text-[10px] text-gray-500 leading-relaxed">In BEU Connect Chat, tap <strong>Report</strong> or <strong>Block</strong> under any message (or inside a classmate's profile popup) to immediately hide their messages and notify moderation.</p>
                </div>

                <!-- Q3 -->
                <div class="bg-white border border-gray-150 p-4">
                    <h5 class="font-bold text-xs text-gray-800 uppercase tracking-wide mb-1.5"><?php echo $hide_paid ? 'How do I delete my account and data?' : 'What payment methods are supported?'; ?></h5>
                    <p class="text-[10px] text-gray-500 leading-relaxed"><?php echo $hide_paid ? 'You can delete your account and personal profile anytime from your Profile or <a href="delete_account.php" class="text-indigo-600 font-bold underline">Delete Account</a>.' : 'We support UPI, credit/debit cards, net banking, and wallets secured by Razorpay\'s trusted and cryptographically verified checkout gateway.'; ?></p>
                </div>

            </div>
        </div>

    </div>
</div>

<?php 
require_once __DIR__ . '/common/bottom.php';
?>
