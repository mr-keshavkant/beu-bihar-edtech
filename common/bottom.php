<?php
// /common/bottom.php
$current_page = basename($_SERVER['PHP_SELF'] ?? 'index.php');

// Fetch timed Telegram/WhatsApp banner settings cleanly
$banner_enabled = true;
$banner_delay_ms = 5000;
$vis_bt = $app_vis ?? (isset($db) ? get_app_visibility_config($db) : ['show_social_section' => '0']);
if (($vis_bt['show_social_section'] ?? '0') !== '1') {
    $banner_enabled = false;
}
try {
    if ($banner_enabled && isset($db)) {
        if (!function_exists('get_chat_admin_settings')) require_once __DIR__ . '/chat_helper.php';
        $ch_cfg = get_chat_admin_settings($db);
        $banner_enabled = ($ch_cfg['tg_wa_banner_enabled'] ?? '1') === '1';
        $banner_delay_ms = max(1, intval($ch_cfg['tg_wa_banner_delay_sec'] ?? 5)) * 1000;
    }
} catch (Exception $e) {}

$tg_join_link = trim($settings['telegram_url'] ?? '') ?: 'https://t.me/beubihar';
$wa_join_link = trim($settings['whatsapp_url'] ?? '') ?: 'https://chat.whatsapp.com/';
?>

<?php if ($banner_enabled && !in_array($current_page, ['login.php', 'watch.php', 'view_pdf.php', 'chat.php'], true)): ?>
<div id="tg_wa_join_banner" class="hidden fixed bottom-20 right-3 sm:right-5 left-3 sm:left-auto sm:w-96 z-40 glass-panel-strong rounded-3xl p-4 shadow-2xl border border-cyan-400/35 transition-all duration-300 translate-y-4 opacity-0">
    <button type="button" onclick="dismissCommunityBanner()" aria-label="Close" class="absolute top-3 right-3 w-7 h-7 rounded-full glass-pill text-slate-400 hover:text-white flex items-center justify-center text-xs">
        <i class="fas fa-times"></i>
    </button>
    <div class="flex items-start gap-3 pr-6">
        <div class="w-10 h-10 rounded-2xl bg-gradient-to-br from-sky-500 to-emerald-500 text-white keep-white flex items-center justify-center text-lg shrink-0 shadow">
            <i class="fas fa-paper-plane"></i>
        </div>
        <div class="min-w-0 space-y-2">
            <div>
                <span class="px-2 py-0.5 rounded-full bg-cyan-500/20 text-cyan-300 text-[9px] font-black uppercase tracking-wider">BEU Instant Alerts</span>
                <h4 class="text-xs sm:text-sm font-extrabold text-white mt-1 leading-snug">Join Official Telegram &amp; WhatsApp</h4>
                <p class="text-[11px] text-slate-300 leading-snug">Get fresh BEU PYQs, Syllabus PDFs, Exam Notices &amp; Results first.</p>
            </div>
            <div class="flex gap-2">
                <a href="<?php echo htmlspecialchars($tg_join_link); ?>" target="_blank" rel="noopener noreferrer" onclick="dismissCommunityBanner()"
                   class="flex-1 py-2 px-3 rounded-xl bg-sky-600 hover:bg-sky-500 text-white keep-white text-[11px] font-black text-center transition">
                    <i class="fab fa-telegram-plane mr-1"></i> Telegram
                </a>
                <a href="<?php echo htmlspecialchars($wa_join_link); ?>" target="_blank" rel="noopener noreferrer" onclick="dismissCommunityBanner()"
                   class="flex-1 py-2 px-3 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white keep-white text-[11px] font-black text-center transition">
                    <i class="fab fa-whatsapp mr-1"></i> WhatsApp
                </a>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<?php if (!in_array($current_page, ['chat.php', 'login.php', 'watch.php'], true)): ?>
<nav class="fixed bottom-2.5 left-1/2 -translate-x-1/2 w-[96%] max-w-lg glass-panel-strong rounded-2xl h-[68px] z-40 flex items-center justify-around px-1.5 shadow-2xl border border-slate-200/70 dark:border-white/15">
    <?php
    $left_items = [
        ['href' => 'index.php', 'match' => ['index.php'], 'icon' => 'fa-home', 'label' => 'Home'],
        ['href' => 'organizers.php', 'match' => ['organizers.php', 'syllabus.php', 'notes.php'], 'icon' => 'fa-book-open', 'label' => 'Library'],
    ];
    $right_items = [
        ['href' => 'course.php', 'match' => ['course.php', 'course_detail.php', 'mycourses.php', 'watch.php'], 'icon' => 'fa-graduation-cap', 'label' => 'Courses'],
        ['href' => 'vault.php', 'match' => ['vault.php', 'planner.php', 'results.php', 'notices.php'], 'icon' => 'fa-shield-alt', 'label' => 'Vault'],
    ];
    $chat_active = ($current_page === 'chat.php');
    foreach ($left_items as $bi):
        $active = in_array($current_page, $bi['match'], true);
    ?>
        <a href="<?php echo $bi['href']; ?>" class="flex flex-col items-center justify-center flex-1 py-1.5 rounded-xl transition <?php echo $active ? 'text-sky-600 dark:text-cyan-300 bg-sky-500/12 dark:bg-cyan-500/15' : 'text-slate-500 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white'; ?>">
            <i class="fas <?php echo $bi['icon']; ?> text-lg mb-0.5"></i>
            <span class="text-[11px] font-extrabold tracking-wide"><?php echo $bi['label']; ?></span>
        </a>
    <?php endforeach; ?>

    <!-- Center Spotlight: BEU Connect -->
    <a href="chat.php" class="flex flex-col items-center justify-center flex-1 -mt-5 group" aria-label="BEU Connect">
        <div class="w-13 h-13 w-[52px] h-[52px] rounded-2xl flex items-center justify-center shadow-lg transition-transform group-hover:scale-105 <?php echo $chat_active ? 'bg-gradient-to-tr from-emerald-500 via-teal-500 to-cyan-500 ring-4 ring-emerald-400/35 text-white' : 'bg-gradient-to-tr from-sky-600 via-cyan-500 to-emerald-500 ring-4 ring-white/80 dark:ring-slate-900/90 text-white'; ?>">
            <i class="fas fa-comments text-xl"></i>
        </div>
        <span class="text-[11px] font-black tracking-wide mt-0.5 <?php echo $chat_active ? 'text-emerald-600 dark:text-emerald-300' : 'text-sky-700 dark:text-cyan-300'; ?>">Connect</span>
    </a>

    <?php foreach ($right_items as $bi):
        $active = in_array($current_page, $bi['match'], true);
    ?>
        <a href="<?php echo $bi['href']; ?>" class="flex flex-col items-center justify-center flex-1 py-1.5 rounded-xl transition <?php echo $active ? 'text-sky-600 dark:text-cyan-300 bg-sky-500/12 dark:bg-cyan-500/15' : 'text-slate-500 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white'; ?>">
            <i class="fas <?php echo $bi['icon']; ?> text-lg mb-0.5"></i>
            <span class="text-[11px] font-extrabold tracking-wide"><?php echo $bi['label']; ?></span>
        </a>
    <?php endforeach; ?>
</nav>
<?php endif; ?>

<?php if ($banner_enabled): ?>
<script>
function dismissCommunityBanner() {
    const b = document.getElementById('tg_wa_join_banner');
    if (b) {
        b.classList.add('opacity-0', 'translate-y-4');
        setTimeout(() => b.classList.add('hidden'), 280);
    }
    try { localStorage.setItem('beu_tg_wa_dismissed', String(Date.now())); } catch (e) {}
}
document.addEventListener('DOMContentLoaded', () => {
    const banner = document.getElementById('tg_wa_join_banner');
    if (banner) {
        try {
            const lastDis = parseInt(localStorage.getItem('beu_tg_wa_dismissed') || '0', 10);
            if (Date.now() - lastDis > 24 * 60 * 60 * 1000) {
                setTimeout(() => {
                    banner.classList.remove('hidden');
                    setTimeout(() => banner.classList.remove('opacity-0', 'translate-y-4'), 20);
                }, <?php echo (int)$banner_delay_ms; ?>);
            }
        } catch (e) {}
    }
});
</script>
<?php endif; ?>
<script>
document.addEventListener('DOMContentLoaded', () => {
    const scrollers = document.querySelectorAll('.snap-x');
    scrollers.forEach(s => {
        if (s.children.length <= 1) return;
        let idx = 0;
        setInterval(() => {
            idx = (idx + 1) % s.children.length;
            s.scrollTo({ left: s.clientWidth * idx, behavior: 'smooth' });
        }, 4500);
    });
});
</script>
</body>
</html>
