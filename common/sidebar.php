<?php
// /common/sidebar.php — Clean Categorized Drawer (Academic Hub + App & Support)
?>
<div id="sidebar_overlay" onclick="toggleSidebar()" class="fixed inset-0 bg-black/70 backdrop-blur-sm z-50 hidden transition-opacity opacity-0"></div>

<aside id="sidebar_drawer" class="fixed top-0 left-0 h-full w-72 sm:w-80 glass-panel-strong border-y-0 border-l-0 z-50 transform -translate-x-full transition-transform duration-300 ease-in-out flex flex-col">
    <div class="p-4 bg-gradient-to-r from-indigo-700 via-blue-700 to-indigo-800 text-white keep-white flex items-center justify-between relative overflow-hidden">
        <div class="flex items-center space-x-3 relative z-10 min-w-0">
            <div class="w-11 h-11 rounded-2xl bg-white/20 backdrop-blur flex items-center justify-center font-black text-lg text-white keep-white shrink-0">
                <?php echo strtoupper(substr($user_name, 0, 1)); ?>
            </div>
            <div class="min-w-0">
                <h3 class="font-extrabold text-sm text-white keep-white leading-tight truncate"><?php echo htmlspecialchars($user_name); ?></h3>
                <p class="text-[11px] font-bold text-cyan-200 mt-0.5 truncate"><?php echo !empty($user_branch_hdr) ? htmlspecialchars($user_branch_hdr) . ($user_sem_hdr > 0 ? ' • Sem ' . intval($user_sem_hdr) : '') : 'BEU Bihar Portal'; ?></p>
            </div>
        </div>
        <button onclick="toggleSidebar()" class="w-8 h-8 rounded-xl bg-white/15 hover:bg-white/25 flex items-center justify-center text-white keep-white transition shrink-0" aria-label="Close menu">
            <i class="fas fa-times text-xs"></i>
        </button>
    </div>

    <div class="flex-1 overflow-y-auto py-4 px-3.5 space-y-4">
        <?php
        $vis_sb = $app_vis ?? (isset($db) ? get_app_visibility_config($db) : beu_default_visibility_config());
        $academic_links = [];
        if (($vis_sb['show_beu_connect'] ?? '1') === '1') {
            $academic_links[] = ['href' => 'chat.php', 'icon' => 'fa-comments', 'bg' => 'bg-emerald-100 text-emerald-700 dark:bg-emerald-500/20 dark:text-emerald-300', 'label' => 'BEU Connect Chat'];
        }
        if (($vis_sb['show_courses_section'] ?? '1') === '1') {
            $academic_links[] = ['href' => 'course.php', 'icon' => 'fa-graduation-cap', 'bg' => 'bg-indigo-100 text-indigo-700 dark:bg-indigo-500/20 dark:text-indigo-300', 'label' => 'Video Courses'];
        }
        if (($vis_sb['show_semester_hub'] ?? '1') === '1') {
            $academic_links[] = ['href' => 'syllabus.php', 'icon' => 'fa-book-open', 'bg' => 'bg-sky-100 text-sky-700 dark:bg-sky-500/20 dark:text-sky-300', 'label' => 'B.Tech Syllabus'];
            $academic_links[] = ['href' => 'notes.php', 'icon' => 'fa-book', 'bg' => 'bg-orange-100 text-orange-700 dark:bg-orange-500/20 dark:text-orange-300', 'label' => 'Notes & Materials'];
            $academic_links[] = ['href' => 'organizers.php?doc_type=pyq', 'icon' => 'fa-file-alt', 'bg' => 'bg-purple-100 text-purple-700 dark:bg-purple-500/20 dark:text-purple-300', 'label' => 'PYQ Papers'];
            $academic_links[] = ['href' => 'organizers.php?doc_type=organizer', 'icon' => 'fa-layer-group', 'bg' => 'bg-amber-100 text-amber-700 dark:bg-amber-500/20 dark:text-amber-300', 'label' => 'Solved Organizers'];
            $academic_links[] = ['href' => 'results.php', 'icon' => 'fa-calculator', 'bg' => 'bg-blue-100 text-blue-700 dark:bg-blue-500/20 dark:text-blue-300', 'label' => 'CGPA & Calculators'];
            $academic_links[] = ['href' => 'results.php?tool=attendance', 'icon' => 'fa-user-check', 'bg' => 'bg-teal-100 text-teal-700 dark:bg-teal-500/20 dark:text-teal-300', 'label' => 'Attendance Tracker'];
        }
        if (($vis_sb['show_notices_feature'] ?? '0') === '1') {
            $academic_links[] = ['href' => 'notices.php?tab=calendar', 'icon' => 'fa-calendar-alt', 'bg' => 'bg-violet-100 text-violet-700 dark:bg-violet-500/20 dark:text-violet-300', 'label' => 'Academic Calendar'];
            $academic_links[] = ['href' => 'notices.php', 'icon' => 'fa-bell', 'bg' => 'bg-rose-100 text-rose-700 dark:bg-rose-500/20 dark:text-rose-300', 'label' => 'University Notices'];
        }
        if (($vis_sb['show_vault_planner'] ?? '1') === '1') {
            $academic_links[] = ['href' => 'vault.php', 'icon' => 'fa-shield-alt', 'bg' => 'bg-cyan-100 text-cyan-700 dark:bg-cyan-500/20 dark:text-cyan-300', 'label' => 'Offline Encrypted Vault'];
        }
        if (($vis_sb['show_university_section'] ?? '0') === '1' || ($vis_sb['show_gov_portals'] ?? '0') === '1') {
            $academic_links[] = ['href' => 'portals.php?tab=colleges', 'icon' => 'fa-university', 'bg' => 'bg-amber-100 text-amber-700 dark:bg-amber-500/20 dark:text-amber-300', 'label' => 'Colleges & Portals'];
        }
        ?>
        <div>
            <p class="px-2 pb-1.5 text-[10px] font-black uppercase tracking-widest text-slate-400">Academic Hub</p>
            <div class="glass-panel rounded-2xl overflow-hidden divide-y divide-slate-200/60 dark:divide-white/10">
                <?php foreach ($academic_links as $nl):
                    $is_cur = (($current_script ?? '') === explode('?', $nl['href'])[0] && strpos($nl['href'], '?') === false);
                ?>
                    <a href="<?php echo $nl['href']; ?>" class="flex items-center justify-between px-3 py-2.5 text-xs font-bold transition <?php echo $is_cur ? 'bg-indigo-500/12 text-indigo-700 dark:text-cyan-300' : 'text-slate-800 dark:text-slate-200 hover:bg-slate-100/80 dark:hover:bg-white/5'; ?>">
                        <span class="flex items-center gap-3 min-w-0">
                            <span class="w-8 h-8 rounded-xl <?php echo $nl['bg']; ?> flex items-center justify-center text-xs shrink-0">
                                <i class="fas <?php echo $nl['icon']; ?>"></i>
                            </span>
                            <span class="truncate"><?php echo $nl['label']; ?></span>
                        </span>
                        <i class="fas fa-chevron-right text-[10px] text-slate-400 shrink-0"></i>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>

        <div>
            <p class="px-2 pb-1.5 text-[10px] font-black uppercase tracking-widest text-slate-400">App &amp; Support</p>
            <div class="glass-panel rounded-2xl overflow-hidden divide-y divide-slate-200/60 dark:divide-white/10">
                <a href="profile.php" class="flex items-center justify-between px-3 py-2.5 text-xs font-bold text-slate-800 dark:text-slate-200 hover:bg-slate-100/80 dark:hover:bg-white/5 transition">
                    <span class="flex items-center gap-3"><span class="w-8 h-8 rounded-xl bg-sky-100 text-sky-700 dark:bg-sky-500/20 dark:text-sky-300 flex items-center justify-center text-xs"><i class="fas fa-user-cog"></i></span><span>Profile &amp; Settings</span></span>
                    <i class="fas fa-chevron-right text-[10px] text-slate-400"></i>
                </a>
                <a href="help.php" class="flex items-center justify-between px-3 py-2.5 text-xs font-bold text-slate-800 dark:text-slate-200 hover:bg-slate-100/80 dark:hover:bg-white/5 transition">
                    <span class="flex items-center gap-3"><span class="w-8 h-8 rounded-xl bg-rose-100 text-rose-700 dark:bg-rose-500/20 dark:text-rose-300 flex items-center justify-center text-xs"><i class="fas fa-bug"></i></span><span>Help &amp; Report Problem</span></span>
                    <i class="fas fa-chevron-right text-[10px] text-slate-400"></i>
                </a>
                <button type="button" onclick="toggleSidebar(); if(window.shareBeuApp) shareBeuApp();" class="w-full flex items-center justify-between px-3 py-2.5 text-xs font-bold text-slate-800 dark:text-slate-200 hover:bg-slate-100/80 dark:hover:bg-white/5 transition text-left">
                    <span class="flex items-center gap-3"><span class="w-8 h-8 rounded-xl bg-amber-100 text-amber-700 dark:bg-amber-500/20 dark:text-amber-300 flex items-center justify-center text-xs"><i class="fas fa-star"></i></span><span>Share BEU Bihar App</span></span>
                    <i class="fas fa-chevron-right text-[10px] text-slate-400"></i>
                </button>
                <a href="privacy.php" class="flex items-center justify-between px-3 py-2.5 text-xs font-bold text-slate-800 dark:text-slate-200 hover:bg-slate-100/80 dark:hover:bg-white/5 transition">
                    <span class="flex items-center gap-3"><span class="w-8 h-8 rounded-xl bg-emerald-100 text-emerald-700 dark:bg-emerald-500/20 dark:text-emerald-300 flex items-center justify-center text-xs"><i class="fas fa-user-shield"></i></span><span>Privacy &amp; Terms</span></span>
                    <i class="fas fa-chevron-right text-[10px] text-slate-400"></i>
                </a>
                <a href="login.php?logout=1" class="flex items-center justify-between px-3 py-2.5 text-xs font-extrabold text-rose-600 dark:text-rose-400 hover:bg-rose-50/70 dark:hover:bg-rose-500/10 transition">
                    <span class="flex items-center gap-3"><span class="w-8 h-8 rounded-xl bg-rose-100 text-rose-600 dark:bg-rose-500/20 dark:text-rose-300 flex items-center justify-center text-xs"><i class="fas fa-sign-out-alt"></i></span><span>Sign Out</span></span>
                    <i class="fas fa-chevron-right text-[10px]"></i>
                </a>
            </div>
        </div>
    </div>

    <div class="p-3.5 border-t border-slate-200/70 dark:border-white/10 flex items-center justify-between text-[11px] font-bold text-slate-500 dark:text-slate-400">
        <span><i class="fas fa-sparkles text-indigo-600 dark:text-cyan-400 mr-1"></i> Crystal UI</span>
        <button onclick="toggleDarkMode()" class="glass-pill px-3 py-1 rounded-full text-slate-700 dark:text-slate-200 hover:text-indigo-700 dark:hover:text-cyan-300 transition">
            <span>Theme</span>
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
