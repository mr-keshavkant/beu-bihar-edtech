<?php
// /admin/common/sidebar.php
?>
<!-- Admin Drawer Navigation Drawer -->
<div id="admin_sidebar_drawer" class="fixed top-0 left-0 bottom-0 w-72 bg-white text-gray-800 z-50 transform -translate-x-full transition-transform duration-300 shadow-2xl flex flex-col">
    <!-- Drawer Header -->
    <div class="p-6 bg-[#0284C7] text-white flex flex-col justify-end h-40">
        <div class="w-12 h-12 bg-white/20 flex items-center justify-center text-xl font-bold mb-3">
            <i class="fas fa-user-shield"></i>
        </div>
        <h4 class="font-bold text-base leading-tight truncate"><?php echo htmlspecialchars($admin_username); ?></h4>
        <p class="text-[9px] text-sky-100 uppercase tracking-wider font-bold">System Administrator</p>
    </div>

    <!-- Drawer Navigation Links -->
    <div class="flex-grow py-3 overflow-y-auto text-xs">
        <a href="index.php" class="flex items-center px-6 py-3 text-gray-700 hover:bg-gray-100 font-bold uppercase tracking-wide">
            <i class="fas fa-tachometer-alt w-8 text-[#0284C7] text-sm"></i> Dashboard
        </a>
        
        <a href="banner.php" class="flex items-center px-6 py-3 text-gray-700 hover:bg-gray-100 font-bold uppercase tracking-wide">
            <i class="fas fa-image w-8 text-[#0284C7] text-sm"></i> Manage Banners
        </a>

        <a href="notices.php" class="flex items-center px-6 py-3 text-gray-700 hover:bg-gray-100 font-bold uppercase tracking-wide">
            <i class="fas fa-bullhorn w-8 text-[#0284C7] text-sm"></i> BEU Notices
        </a>

        <a href="organizers.php" class="flex items-center px-6 py-3 text-gray-700 hover:bg-gray-100 font-bold uppercase tracking-wide">
            <i class="fas fa-file-invoice w-8 text-[#0284C7] text-sm"></i> PYQ Organizers
        </a>

        <a href="auto_import.php" class="flex items-center px-6 py-3 bg-indigo-50 text-indigo-700 hover:bg-indigo-100 font-black uppercase tracking-wide">
            <i class="fas fa-robot w-8 text-indigo-600 text-sm"></i> Auto-Scraper &amp; Bulk Drive
        </a>

        <a href="broadcast.php" class="flex items-center px-6 py-3 bg-sky-50 text-sky-700 hover:bg-sky-100 font-black uppercase tracking-wide">
            <i class="fab fa-telegram w-8 text-sky-600 text-sm"></i> Telegram &amp; WhatsApp Bot
        </a>

        <a href="chat_control.php" class="flex items-center px-6 py-3 bg-violet-50 text-violet-700 hover:bg-violet-100 font-black uppercase tracking-wide">
            <i class="fas fa-user-shield w-8 text-violet-600 text-sm"></i> Chat &amp; Moderation
        </a>

        <a href="course.php" class="flex items-center px-6 py-3 text-gray-700 hover:bg-gray-100 font-bold uppercase tracking-wide">
            <i class="fas fa-graduation-cap w-8 text-[#0284C7] text-sm"></i> Manage Courses
        </a>

        <a href="users.php" class="flex items-center px-6 py-3 text-gray-700 hover:bg-gray-100 font-bold uppercase tracking-wide">
            <i class="fas fa-users w-8 text-[#0284C7] text-sm"></i> View Users
        </a>

        <a href="progress.php" class="flex items-center px-6 py-3 text-gray-700 hover:bg-gray-100 font-bold uppercase tracking-wide">
            <i class="fas fa-chart-line w-8 text-[#0284C7] text-sm"></i> Student Progress
        </a>

        <a href="notes.php" class="flex items-center px-6 py-3 text-gray-700 hover:bg-gray-100 font-bold uppercase tracking-wide">
            <i class="fas fa-file-pdf w-8 text-[#0284C7] text-sm"></i> Course PDF Notes
        </a>

        <a href="quiz.php" class="flex items-center px-6 py-3 text-gray-700 hover:bg-gray-100 font-bold uppercase tracking-wide">
            <i class="fas fa-question-circle w-8 text-[#0284C7] text-sm"></i> Chapter Quizzes
        </a>

        <a href="assignments.php" class="flex items-center px-6 py-3 text-gray-700 hover:bg-gray-100 font-bold uppercase tracking-wide">
            <i class="fas fa-tasks w-8 text-[#0284C7] text-sm"></i> Course Assignments
        </a>

        <a href="certificates.php" class="flex items-center px-6 py-3 text-gray-700 hover:bg-gray-100 font-bold uppercase tracking-wide">
            <i class="fas fa-award w-8 text-[#0284C7] text-sm"></i> Certificates Design
        </a>

        <a href="discussions.php" class="flex items-center px-6 py-3 text-gray-700 hover:bg-gray-100 font-bold uppercase tracking-wide">
            <i class="fas fa-comments w-8 text-[#0284C7] text-sm"></i> Discussion Forums
        </a>

        <a href="orders.php" class="flex items-center px-6 py-3 text-gray-700 hover:bg-gray-100 font-bold uppercase tracking-wide">
            <i class="fas fa-shopping-basket w-8 text-[#0284C7] text-sm"></i> Orders & Purchases
        </a>

        <a href="payments.php" class="flex items-center px-6 py-3 text-gray-700 hover:bg-gray-100 font-bold uppercase tracking-wide">
            <i class="fas fa-credit-card w-8 text-[#0284C7] text-sm"></i> Payment Transactions
        </a>

        <a href="settings.php" class="flex items-center px-6 py-3 text-gray-700 hover:bg-gray-100 font-bold uppercase tracking-wide">
            <i class="fas fa-cog w-8 text-[#0284C7] text-sm"></i> App Settings
        </a>

        <!-- Separator -->
        <div class="border-t border-gray-100 my-3"></div>
        
        <!-- Frontend Home -->
        <a href="../index.php" target="_blank" class="flex items-center px-6 py-3 text-gray-600 hover:bg-gray-100 font-medium">
            <i class="fas fa-external-link-alt w-8 text-gray-400"></i> View Student Site
        </a>
    </div>

    <!-- Drawer Footer -->
    <div class="p-4 border-t border-gray-100 bg-gray-50">
        <a href="login.php?logout=1" class="flex items-center justify-center w-full py-2.5 bg-red-50 text-red-600 font-bold uppercase tracking-wider text-[10px] hover:bg-red-100 transition-colors">
            <i class="fas fa-sign-out-alt mr-2"></i> Log Out
        </a>
    </div>
</div>

<script>
    // Admin Sidebar toggle functionality
    document.addEventListener('DOMContentLoaded', function() {
        const toggleBtn = document.getElementById('admin_sidebar_toggle');
        const overlay = document.getElementById('admin_sidebar_overlay');
        const drawer = document.getElementById('admin_sidebar_drawer');

        function openSidebar() {
            drawer.classList.remove('-translate-x-full');
            overlay.classList.remove('hidden');
            setTimeout(() => {
                overlay.classList.add('opacity-100');
            }, 10);
        }

        function closeSidebar() {
            drawer.classList.add('-translate-x-full');
            overlay.classList.remove('opacity-100');
            setTimeout(() => {
                overlay.classList.add('hidden');
            }, 300);
        }

        if (toggleBtn && overlay && drawer) {
            toggleBtn.addEventListener('click', openSidebar);
            overlay.addEventListener('click', closeSidebar);
        }
    });
</script>
