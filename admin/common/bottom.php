<?php
// /admin/common/bottom.php
?>
    </main>

    <!-- Mobile Quick Bottom Navigation -->
    <nav class="lg:hidden fixed bottom-0 left-0 right-0 z-30 bg-white/95 backdrop-blur-md border-t border-slate-200 h-14 grid grid-cols-5 text-[10px] font-bold text-slate-600">
        <a href="index.php" class="flex flex-col items-center justify-center gap-0.5 <?php echo ($current_page ?? '') === 'index.php' ? 'text-indigo-600 font-black' : ''; ?>">
            <i class="fas fa-tachometer-alt text-sm"></i><span>Home</span>
        </a>
        <a href="course.php" class="flex flex-col items-center justify-center gap-0.5 <?php echo in_array($current_page ?? '', ['course.php','course_studio.php','chapter.php','video.php'], true) ? 'text-indigo-600 font-black' : ''; ?>">
            <i class="fas fa-graduation-cap text-sm"></i><span>Courses</span>
        </a>
        <a href="auto_import.php" class="flex flex-col items-center justify-center gap-0.5 <?php echo ($current_page ?? '') === 'auto_import.php' ? 'text-indigo-600 font-black' : ''; ?>">
            <i class="fas fa-robot text-sm"></i><span>Scraper</span>
        </a>
        <a href="orders.php" class="flex flex-col items-center justify-center gap-0.5 <?php echo ($current_page ?? '') === 'orders.php' ? 'text-indigo-600 font-black' : ''; ?>">
            <i class="fas fa-shopping-basket text-sm"></i><span>Orders</span>
        </a>
        <button type="button" onclick="window.__toggleAdminDrawer && window.__toggleAdminDrawer(true)" class="flex flex-col items-center justify-center gap-0.5 text-slate-700">
            <i class="fas fa-bars text-sm"></i><span>All</span>
        </button>
    </nav>

    <footer class="bg-white border-t border-slate-200 py-4 px-4 text-center text-[10px] uppercase font-black tracking-widest text-slate-400 mt-8">
        BEU Bihar Admin Studio v2.0 &bull; Full Backend Control Panel
    </footer>

    <script>
        (function() {
            var drawer = document.getElementById('admin_sidebar_drawer');
            var overlay = document.getElementById('admin_sidebar_overlay');
            var toggleBtn = document.getElementById('admin_sidebar_toggle');
            var closeBtn = document.getElementById('admin_sidebar_close');
            var searchInp = document.getElementById('admin_sidebar_search');

            function toggleDrawer(forceOpen) {
                if (!drawer || !overlay) return;
                var open = typeof forceOpen === 'boolean' ? forceOpen : drawer.classList.contains('-translate-x-full');
                if (open) {
                    drawer.classList.remove('-translate-x-full');
                    overlay.classList.remove('hidden');
                } else {
                    drawer.classList.add('-translate-x-full');
                    overlay.classList.add('hidden');
                }
            }
            window.__toggleAdminDrawer = toggleDrawer;

            if (toggleBtn) toggleBtn.addEventListener('click', function() { toggleDrawer(); });
            if (closeBtn) closeBtn.addEventListener('click', function() { toggleDrawer(false); });
            if (overlay) overlay.addEventListener('click', function() { toggleDrawer(false); });
            document.addEventListener('keydown', function(e) {
                if (e.key === 'Escape') toggleDrawer(false);
            });

            if (searchInp) {
                searchInp.addEventListener('input', function() {
                    var q = (this.value || '').trim().toLowerCase();
                    document.querySelectorAll('.admin-nav-group').forEach(function(grp) {
                        var visible = 0;
                        grp.querySelectorAll('.admin-nav-link').forEach(function(link) {
                            var lbl = link.getAttribute('data-nav-label') || '';
                            var match = !q || lbl.indexOf(q) !== -1;
                            link.style.display = match ? '' : 'none';
                            if (match) visible++;
                        });
                        grp.style.display = visible > 0 ? '' : 'none';
                    });
                });
            }
        })();
    </script>
</body>
</html>
