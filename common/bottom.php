<?php
// /common/bottom.php
$current_page = basename($_SERVER['PHP_SELF'] ?? 'index.php');
?>
<nav class="fixed bottom-2.5 left-1/2 -translate-x-1/2 w-[95%] max-w-xl glass-panel-strong rounded-2xl h-14 sm:h-16 z-40 flex items-center justify-around px-1.5 sm:px-2 shadow-2xl">
    <?php
    $bottom_items = [
        ['href' => 'index.php', 'match' => ['index.php'], 'icon' => 'fa-home', 'label' => 'Home'],
        ['href' => 'mycourses.php', 'match' => ['mycourses.php', 'watch.php'], 'icon' => 'fa-play-circle', 'label' => 'My Courses'],
        ['href' => 'syllabus.php', 'match' => ['syllabus.php', 'organizers.php', 'notes.php', 'notices.php', 'results.php'], 'icon' => 'fa-layer-group', 'label' => 'BEU Hub'],
        ['href' => 'course.php', 'match' => ['course.php', 'course_detail.php'], 'icon' => 'fa-compass', 'label' => 'Catalog'],
        ['href' => 'profile.php', 'match' => ['profile.php', 'help.php'], 'icon' => 'fa-user-astronaut', 'label' => 'Profile'],
    ];
    foreach ($bottom_items as $bi):
        $active = in_array($current_page, $bi['match'], true);
    ?>
        <a href="<?php echo $bi['href']; ?>" class="flex flex-col items-center justify-center flex-1 py-1.5 rounded-xl transition <?php echo $active ? 'text-sky-600 dark:text-cyan-300 bg-sky-500/12 dark:bg-cyan-500/15' : 'text-slate-500 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white'; ?>">
            <i class="fas <?php echo $bi['icon']; ?> text-base mb-0.5"></i>
            <span class="text-[9px] font-extrabold tracking-wide uppercase"><?php echo $bi['label']; ?></span>
        </a>
    <?php endforeach; ?>
</nav>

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
