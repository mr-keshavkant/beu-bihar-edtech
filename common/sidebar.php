<?php
// /common/sidebar.php
?>
<div id="sidebar_overlay" onclick="toggleSidebar()" class="fixed inset-0 bg-black/70 backdrop-blur-sm z-50 hidden transition-opacity opacity-0"></div>

<aside id="sidebar_drawer" class="fixed top-0 left-0 h-full w-72 glass-panel-strong border-y-0 border-l-0 z-50 transform -translate-x-full transition-transform duration-300 ease-in-out flex flex-col">
    <div class="p-5 flex items-center justify-between border-b border-slate-200/70 dark:border-white/10 relative overflow-hidden">
        <div class="absolute -right-8 -top-8 w-28 h-28 bg-cyan-500/20 blur-2xl rounded-full pointer-events-none"></div>
        <div class="flex items-center space-x-3 relative z-10">
            <div class="w-11 h-11 rounded-2xl bg-gradient-to-br from-cyan-400 to-indigo-600 flex items-center justify-center font-black text-lg text-white shadow-lg keep-white">
                <?php echo strtoupper(substr($user_name, 0, 1)); ?>
            </div>
            <div>
                <h3 class="font-extrabold text-sm text-slate-900 dark:text-white leading-tight"><?php echo htmlspecialchars($user_name); ?></h3>
                <p class="text-[11px] font-bold text-sky-700 dark:text-cyan-300 mt-0.5"><?php echo !empty($user_branch_hdr) ? htmlspecialchars($user_branch_hdr) . ($user_sem_hdr > 0 ? ' • Sem ' . intval($user_sem_hdr) : '') : 'Select Branch'; ?></p>
            </div>
        </div>
        <button onclick="toggleSidebar()" class="w-8 h-8 rounded-xl glass-pill flex items-center justify-center text-slate-600 dark:text-slate-300 hover:text-slate-900 dark:hover:text-white transition">
            <i class="fas fa-times text-xs"></i>
        </button>
    </div>

    <div class="flex-1 overflow-y-auto py-4 px-3 space-y-1">
        <?php
        $nav_links = [
            ['href' => 'index.php', 'icon' => 'fa-home', 'color' => 'text-cyan-400', 'label' => 'Dashboard'],
            ['href' => 'course.php', 'icon' => 'fa-graduation-cap', 'color' => 'text-indigo-400', 'label' => 'All BEU Courses'],
            ['href' => 'mycourses.php', 'icon' => 'fa-play-circle', 'color' => 'text-emerald-400', 'label' => 'My Learning'],
            ['href' => 'syllabus.php', 'icon' => 'fa-book-open', 'color' => 'text-violet-400', 'label' => 'BEU Syllabus (34 Branches)'],
            ['href' => 'organizers.php?doc_type=pyq', 'icon' => 'fa-file-alt', 'color' => 'text-indigo-400', 'label' => 'PYQ Question Papers'],
            ['href' => 'organizers.php?doc_type=organizer', 'icon' => 'fa-check-double', 'color' => 'text-amber-400', 'label' => 'Solved Organizers'],
            ['href' => 'notes.php?doc_type=notes', 'icon' => 'fa-sticky-note', 'color' => 'text-pink-400', 'label' => 'Handwritten Notes'],
            ['href' => 'notes.php?doc_type=book', 'icon' => 'fa-book', 'color' => 'text-orange-400', 'label' => 'Engineering Books'],
            ['href' => 'notices.php', 'icon' => 'fa-bullhorn', 'color' => 'text-rose-400', 'label' => 'BEU Notices (Live)'],
            ['href' => 'notices.php?tab=calendar', 'icon' => 'fa-calendar-alt', 'color' => 'text-cyan-300', 'label' => 'Calendar & Holidays 2026'],
            ['href' => 'results.php', 'icon' => 'fa-calculator', 'color' => 'text-yellow-400', 'label' => 'Results & CGPA Tools'],
            ['href' => 'chat.php', 'icon' => 'fa-comments', 'color' => 'text-emerald-400', 'label' => 'BEU Connect Chat'],
            ['href' => 'profile.php', 'icon' => 'fa-user-cog', 'color' => 'text-sky-400', 'label' => 'My Profile'],
            ['href' => 'help.php', 'icon' => 'fa-headset', 'color' => 'text-teal-400', 'label' => 'Help & Support'],
        ];
        foreach ($nav_links as $nl):
            $is_cur = ($current_script ?? '') === $nl['href'];
        ?>
            <a href="<?php echo $nl['href']; ?>" class="flex items-center space-x-3 px-3.5 py-2.5 rounded-xl text-xs font-bold transition <?php echo $is_cur ? 'bg-gradient-to-r from-sky-500/15 to-indigo-500/15 border border-indigo-400/35 text-indigo-800 dark:text-white' : 'text-slate-700 dark:text-slate-300 hover:bg-slate-200/60 dark:hover:bg-white/10 hover:text-slate-900 dark:hover:text-white'; ?>">
                <i class="fas <?php echo $nl['icon'] . ' ' . $nl['color']; ?> w-5 text-center"></i>
                <span><?php echo $nl['label']; ?></span>
            </a>
        <?php endforeach; ?>

        <?php
        $tg_sb = trim($settings['telegram_url'] ?? '') ?: 'https://t.me/beubihar';
        $wa_sb = trim($settings['whatsapp_url'] ?? '') ?: 'https://chat.whatsapp.com/';
        ?>
        <div class="pt-3 mt-3 border-t border-white/10 space-y-2">
            <div class="grid grid-cols-2 gap-2 px-1">
                <a href="<?php echo htmlspecialchars($tg_sb); ?>" target="_blank" rel="noopener noreferrer" class="flex items-center justify-center gap-1.5 py-2 rounded-xl bg-sky-500/20 border border-sky-400/35 text-sky-300 text-[11px] font-extrabold hover:bg-sky-500/30 transition">
                    <i class="fab fa-telegram-plane"></i><span>Telegram</span>
                </a>
                <a href="<?php echo htmlspecialchars($wa_sb); ?>" target="_blank" rel="noopener noreferrer" class="flex items-center justify-center gap-1.5 py-2 rounded-xl bg-emerald-500/20 border border-emerald-400/35 text-emerald-300 text-[11px] font-extrabold hover:bg-emerald-500/30 transition">
                    <i class="fab fa-whatsapp"></i><span>WhatsApp</span>
                </a>
            </div>
            <a href="privacy.php" class="flex items-center space-x-3 px-3.5 py-2 rounded-xl text-[11px] font-semibold text-slate-400 hover:text-white hover:bg-white/5 transition">
                <i class="fas fa-shield-alt w-5 text-center"></i>
                <span>Privacy Policy</span>
            </a>
            <a href="terms.php" class="flex items-center space-x-3 px-3.5 py-2 rounded-xl text-[11px] font-semibold text-slate-400 hover:text-white hover:bg-white/5 transition">
                <i class="fas fa-file-contract w-5 text-center"></i>
                <span>Terms &amp; Refund Policy</span>
            </a>
            <a href="login.php?logout=1" class="flex items-center space-x-3 px-3.5 py-2.5 rounded-xl text-xs font-extrabold text-red-400 hover:bg-red-500/15 transition">
                <i class="fas fa-sign-out-alt w-5 text-center"></i>
                <span>Sign Out</span>
            </a>
        </div>
    </div>

    <div class="p-4 border-t border-slate-200/70 dark:border-white/10 flex items-center justify-between text-[11px] font-bold text-slate-500 dark:text-slate-400">
        <span><i class="fas fa-sparkles text-sky-600 dark:text-cyan-400 mr-1"></i> Crystal UI</span>
        <button onclick="toggleDarkMode()" class="glass-pill px-3 py-1 rounded-full text-slate-700 dark:text-slate-200 hover:text-indigo-700 dark:hover:text-cyan-300 transition">
            <span id="sidebar_theme_label">Dark Study Mode</span>
        </button>
    </div>
</aside>

<script>
function toggleSidebar() {
    const overlay = document.getElementById('sidebar_overlay');
    const drawer = document.getElementById('sidebar_drawer');
    if (drawer.classList.contains('-translate-x-full')) {
        overlay.classList.remove('hidden');
        setTimeout(() => {
            overlay.classList.remove('opacity-0');
            drawer.classList.remove('-translate-x-full');
        }, 10);
    } else {
        overlay.classList.add('opacity-0');
        drawer.classList.add('-translate-x-full');
        setTimeout(() => { overlay.classList.add('hidden'); }, 300);
    }
}
</script>
