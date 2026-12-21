<?php
// /admin/common/sidebar.php — Complete Docked Desktop + Mobile Drawer Admin Navigation
$nav_groups = [
    'Command & Insights' => [
        ['href' => 'index.php', 'icon' => 'fa-tachometer-alt', 'label' => 'Dashboard', 'color' => 'text-cyan-400'],
        ['href' => 'app_layout.php', 'icon' => 'fa-toggle-on', 'label' => 'App Visibility & Play Mode', 'color' => 'text-amber-400'],
        ['href' => 'progress.php', 'icon' => 'fa-chart-line', 'label' => 'Student Progress', 'color' => 'text-emerald-400'],
    ],
    'BEU Library & Scraper' => [
        ['href' => 'auto_import.php', 'icon' => 'fa-robot', 'label' => '3-Mode Auto Scraper', 'color' => 'text-indigo-400'],
        ['href' => 'organizers.php', 'icon' => 'fa-book-open', 'label' => 'Library Bank (PDFs)', 'color' => 'text-amber-400'],
        ['href' => 'notices.php', 'icon' => 'fa-bullhorn', 'label' => 'BEU Notices & Sync', 'color' => 'text-rose-400'],
    ],
    'Courses & Learning' => [
        ['href' => 'course.php', 'icon' => 'fa-graduation-cap', 'label' => 'Courses & Categories', 'color' => 'text-sky-400'],
        ['href' => 'course_studio.php', 'icon' => 'fa-sliders-h', 'label' => 'Content Builder Studio', 'color' => 'text-emerald-400'],
        ['href' => 'notes.php', 'icon' => 'fa-file-pdf', 'label' => 'Course PDFs & Notes', 'color' => 'text-orange-400'],
        ['href' => 'quiz.php', 'icon' => 'fa-question-circle', 'label' => 'Chapter Quizzes', 'color' => 'text-violet-400'],
        ['href' => 'assignments.php', 'icon' => 'fa-tasks', 'label' => 'Assignments & Grade', 'color' => 'text-amber-300'],
        ['href' => 'certificates.php', 'icon' => 'fa-award', 'label' => 'Certificates', 'color' => 'text-yellow-400'],
        ['href' => 'discussions.php', 'icon' => 'fa-comment-dots', 'label' => 'Q&A Discussions', 'color' => 'text-teal-400'],
    ],
    'Community & Bots' => [
        ['href' => 'chat_control.php', 'icon' => 'fa-comments', 'label' => 'Chat & Moderation', 'color' => 'text-violet-400', 'badge' => (int)($nav_badges['pending_chat'] ?? 0)],
        ['href' => 'broadcast.php', 'icon' => 'fab fa-telegram-plane', 'label' => 'Telegram & WhatsApp', 'color' => 'text-sky-400'],
    ],
    'Sales, Users & System' => [
        ['href' => 'orders.php', 'icon' => 'fa-shopping-basket', 'label' => 'Orders & UPI Verify', 'color' => 'text-amber-400', 'badge' => (int)($nav_badges['pending_orders'] ?? 0)],
        ['href' => 'payments.php', 'icon' => 'fa-credit-card', 'label' => 'Payment Ledger', 'color' => 'text-emerald-400'],
        ['href' => 'users.php', 'icon' => 'fa-users', 'label' => 'Students Registry', 'color' => 'text-indigo-400'],
        ['href' => 'banner.php', 'icon' => 'fa-image', 'label' => 'Home Banners', 'color' => 'text-pink-400'],
        ['href' => 'settings.php', 'icon' => 'fa-cog', 'label' => 'App, Auth & Controls', 'color' => 'text-slate-300'],
    ],
];
?>
<aside id="admin_sidebar_drawer" class="fixed top-0 left-0 bottom-0 w-72 bg-slate-950 text-slate-200 z-50 transform -translate-x-full lg:translate-x-0 transition-transform duration-200 shadow-2xl flex flex-col border-r border-slate-800/80">
    <!-- Brand Header -->
    <div class="p-4 bg-gradient-to-br from-slate-900 via-indigo-950 to-slate-900 border-b border-slate-800">
        <div class="flex items-center justify-between gap-2 mb-3">
            <div class="flex items-center gap-2.5 min-w-0">
                <div class="w-10 h-10 bg-gradient-to-br from-cyan-500 to-indigo-600 rounded-xl flex items-center justify-center text-white text-base font-black shadow-lg shrink-0">
                    <i class="fas fa-user-shield"></i>
                </div>
                <div class="min-w-0">
                    <h4 class="font-black text-sm text-white truncate"><?php echo htmlspecialchars($admin_username); ?></h4>
                    <p class="text-[10px] text-cyan-300 uppercase tracking-widest font-bold">BEU Admin Studio</p>
                </div>
            </div>
            <button id="admin_sidebar_close" type="button" aria-label="Close Navigation" class="lg:hidden w-8 h-8 rounded-lg bg-white/10 hover:bg-white/20 text-white flex items-center justify-center">
                <i class="fas fa-times text-xs"></i>
            </button>
        </div>
        <div class="relative">
            <i class="fas fa-search absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-[11px]"></i>
            <input id="admin_sidebar_search" type="search" placeholder="Filter tools (e.g. quiz, orders)..." class="w-full bg-slate-900/90 border border-slate-700/80 rounded-xl pl-8 pr-3 py-1.5 text-[11px] text-white placeholder-slate-400 focus:outline-none focus:border-cyan-400">
        </div>
    </div>

    <!-- Scrollable Menu -->
    <nav id="admin_sidebar_nav" class="flex-grow py-3 px-2.5 overflow-y-auto space-y-3 text-xs">
        <?php foreach ($nav_groups as $group_title => $items): ?>
            <div class="admin-nav-group">
                <p class="px-3 pb-1 text-[9px] font-black uppercase tracking-widest text-slate-500"><?php echo htmlspecialchars($group_title); ?></p>
                <div class="space-y-0.5">
                    <?php foreach ($items as $item):
                        $is_active = ($current_page === $item['href'])
                            || ($item['href'] === 'course.php' && in_array($current_page, ['chapter.php', 'video.php'], true));
                        $icon_cls = strpos($item['icon'], 'fab ') === 0 ? $item['icon'] : ('fas ' . $item['icon']);
                        $badge_cnt = (int)($item['badge'] ?? 0);
                    ?>
                        <a href="<?php echo htmlspecialchars($item['href']); ?>"
                           data-nav-label="<?php echo htmlspecialchars(strtolower($item['label'])); ?>"
                           class="admin-nav-link flex items-center justify-between px-3 py-2 rounded-xl font-bold transition <?php echo $is_active ? 'bg-indigo-600 text-white shadow-md shadow-indigo-950/50' : 'text-slate-300 hover:bg-slate-900 hover:text-white'; ?>">
                            <span class="flex items-center gap-2.5 min-w-0 truncate">
                                <i class="<?php echo $icon_cls; ?> w-4 text-center text-sm <?php echo $is_active ? 'text-white' : $item['color']; ?>"></i>
                                <span class="truncate"><?php echo htmlspecialchars($item['label']); ?></span>
                            </span>
                            <?php if ($badge_cnt > 0): ?>
                                <span class="px-1.5 py-0.5 rounded-full text-[9px] font-black <?php echo $is_active ? 'bg-white text-indigo-700' : 'bg-amber-500 text-slate-950'; ?>"><?php echo $badge_cnt; ?></span>
                            <?php endif; ?>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endforeach; ?>
    </nav>

    <!-- Footer Actions -->
    <div class="p-3 border-t border-slate-800 bg-slate-900/80 space-y-2">
        <div class="grid grid-cols-2 gap-2">
            <a href="../index.php" target="_blank" class="flex items-center justify-center py-2 bg-slate-800 hover:bg-slate-700 text-slate-200 rounded-xl text-[10px] font-black uppercase tracking-wider transition">
                <i class="fas fa-mobile-alt mr-1.5 text-cyan-400"></i> App
            </a>
            <a href="../api/public_beu_hub.php" target="_blank" class="flex items-center justify-center py-2 bg-slate-800 hover:bg-slate-700 text-slate-200 rounded-xl text-[10px] font-black uppercase tracking-wider transition">
                <i class="fas fa-plug mr-1.5 text-emerald-400"></i> Hub JSON
            </a>
        </div>
        <a href="login.php?logout=1" class="flex items-center justify-center w-full py-2.5 bg-rose-500/15 hover:bg-rose-500/25 border border-rose-500/30 text-rose-300 font-black uppercase tracking-wider text-[10px] transition rounded-xl">
            <i class="fas fa-sign-out-alt mr-1.5"></i> Log Out Admin
        </a>
    </div>
</aside>
