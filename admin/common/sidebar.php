<?php
// /admin/common/sidebar.php — Clean Grouped Admin Navigation (Zero Clutter)
?>
<div id="admin_sidebar_drawer" class="fixed top-0 left-0 bottom-0 w-72 bg-white text-gray-800 z-50 transform -translate-x-full transition-transform duration-300 shadow-2xl flex flex-col">
    <div class="p-6 bg-[#0284C7] text-white flex flex-col justify-end h-36">
        <div class="w-11 h-11 bg-white/20 rounded-xl flex items-center justify-center text-lg font-bold mb-2.5">
            <i class="fas fa-user-shield"></i>
        </div>
        <h4 class="font-bold text-base leading-tight truncate"><?php echo htmlspecialchars($admin_username); ?></h4>
        <p class="text-[9px] text-sky-100 uppercase tracking-wider font-bold">BEU Admin Studio</p>
    </div>

    <div class="flex-grow py-3 overflow-y-auto text-xs space-y-0.5">
        <a href="index.php" class="flex items-center px-6 py-2.5 text-gray-800 hover:bg-gray-100 font-black uppercase tracking-wide">
            <i class="fas fa-tachometer-alt w-8 text-[#0284C7] text-sm"></i> Dashboard
        </a>

        <p class="px-6 pt-3 pb-1 text-[9px] font-black uppercase tracking-widest text-slate-400">Automation &amp; Library</p>
        <a href="auto_import.php" class="flex items-center px-6 py-2.5 bg-indigo-50 text-indigo-700 hover:bg-indigo-100 font-black uppercase tracking-wide">
            <i class="fas fa-robot w-8 text-indigo-600 text-sm"></i> 3-Mode Auto Scraper
        </a>
        <a href="organizers.php" class="flex items-center px-6 py-2.5 text-gray-700 hover:bg-gray-100 font-bold uppercase tracking-wide">
            <i class="fas fa-book-open w-8 text-[#0284C7] text-sm"></i> Library Bank (PDFs)
        </a>
        <a href="notices.php" class="flex items-center px-6 py-2.5 text-gray-700 hover:bg-gray-100 font-bold uppercase tracking-wide">
            <i class="fas fa-bullhorn w-8 text-[#0284C7] text-sm"></i> BEU Notices
        </a>

        <p class="px-6 pt-3 pb-1 text-[9px] font-black uppercase tracking-widest text-slate-400">Community &amp; Bots</p>
        <a href="chat_control.php" class="flex items-center px-6 py-2.5 bg-violet-50 text-violet-700 hover:bg-violet-100 font-black uppercase tracking-wide">
            <i class="fas fa-comments w-8 text-violet-600 text-sm"></i> Chat &amp; Moderation
        </a>
        <a href="broadcast.php" class="flex items-center px-6 py-2.5 bg-sky-50 text-sky-700 hover:bg-sky-100 font-black uppercase tracking-wide">
            <i class="fab fa-telegram w-8 text-sky-600 text-sm"></i> Telegram &amp; WhatsApp
        </a>

        <p class="px-6 pt-3 pb-1 text-[9px] font-black uppercase tracking-widest text-slate-400">Courses &amp; Sales</p>
        <a href="course.php" class="flex items-center px-6 py-2.5 text-gray-700 hover:bg-gray-100 font-bold uppercase tracking-wide">
            <i class="fas fa-graduation-cap w-8 text-[#0284C7] text-sm"></i> Courses &amp; Categories
        </a>
        <a href="course_studio.php" class="flex items-center px-6 py-2.5 bg-emerald-50 text-emerald-700 hover:bg-emerald-100 font-black uppercase tracking-wide">
            <i class="fas fa-sliders-h w-8 text-emerald-600 text-sm"></i> Content Builder Studio
        </a>
        <a href="notes.php" class="flex items-center px-6 py-2.5 text-gray-700 hover:bg-gray-100 font-bold uppercase tracking-wide">
            <i class="fas fa-file-pdf w-8 text-[#0284C7] text-sm"></i> Course Notes
        </a>
        <a href="quiz.php" class="flex items-center px-6 py-2.5 text-gray-700 hover:bg-gray-100 font-bold uppercase tracking-wide">
            <i class="fas fa-question-circle w-8 text-[#0284C7] text-sm"></i> Chapter Quizzes
        </a>
        <a href="orders.php" class="flex items-center px-6 py-2.5 text-gray-700 hover:bg-gray-100 font-bold uppercase tracking-wide">
            <i class="fas fa-shopping-basket w-8 text-[#0284C7] text-sm"></i> Orders &amp; UPI Verify
        </a>
        <a href="payments.php" class="flex items-center px-6 py-2.5 text-gray-700 hover:bg-gray-100 font-bold uppercase tracking-wide">
            <i class="fas fa-credit-card w-8 text-[#0284C7] text-sm"></i> Payment Ledger
        </a>

        <p class="px-6 pt-3 pb-1 text-[9px] font-black uppercase tracking-widest text-slate-400">Users &amp; App</p>
        <a href="users.php" class="flex items-center px-6 py-2.5 text-gray-700 hover:bg-gray-100 font-bold uppercase tracking-wide">
            <i class="fas fa-users w-8 text-[#0284C7] text-sm"></i> Students &amp; Enroll
        </a>
        <a href="banner.php" class="flex items-center px-6 py-2.5 text-gray-700 hover:bg-gray-100 font-bold uppercase tracking-wide">
            <i class="fas fa-image w-8 text-[#0284C7] text-sm"></i> Home Banners
        </a>
        <a href="settings.php" class="flex items-center px-6 py-2.5 text-gray-700 hover:bg-gray-100 font-bold uppercase tracking-wide">
            <i class="fas fa-cog w-8 text-[#0284C7] text-sm"></i> App &amp; Auth Settings
        </a>

        <div class="border-t border-gray-100 my-2"></div>
        <a href="../index.php" target="_blank" class="flex items-center px-6 py-2.5 text-gray-600 hover:bg-gray-100 font-bold">
            <i class="fas fa-external-link-alt w-8 text-gray-400"></i> View Student App
        </a>
    </div>

    <div class="p-4 border-t border-gray-100 bg-gray-50">
        <a href="login.php?logout=1" class="flex items-center justify-center w-full py-2.5 bg-red-50 text-red-600 font-bold uppercase tracking-wider text-[10px] hover:bg-red-100 transition-colors rounded-xl">
            <i class="fas fa-sign-out-alt mr-2"></i> Log Out
        </a>
    </div>
</div>
