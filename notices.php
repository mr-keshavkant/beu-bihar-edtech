<?php
// /notices.php - Live Official BEU Notices + Academic Calendar & Holidays Hub
require_once __DIR__ . '/common/config.php';
require_once __DIR__ . '/common/beu_scraper.php';

$page_title = 'Notices & Academic Calendar';
require_once __DIR__ . '/common/header.php';

if (($app_vis['show_notices_feature'] ?? '0') !== '1') {
    echo '<div class="w-full max-w-3xl mx-auto px-4 py-12 text-center space-y-4"><div class="glass-panel-strong rounded-3xl p-8 space-y-3"><i class="fas fa-book-reader text-3xl text-cyan-400"></i><h1 class="text-lg font-black text-white">Study Companion Basic Mode Active</h1><p class="text-xs text-slate-400">External university circulars and notices are hidden in Basic Mode. Browse Syllabus, Notes, PYQs, Organizers, or Calculators below.</p><a href="index.php" class="inline-block btn-glow px-5 py-2.5 rounded-xl text-xs font-extrabold uppercase">Back to Dashboard</a></div></div>';
    require_once __DIR__ . '/common/bottom.php';
    exit;
}

$force = !empty($_GET['refresh']);
$bundle = fetch_beu_live_bundle($db, $force);

$tab = trim($_GET['tab'] ?? 'notices');
if (!in_array($tab, ['notices', 'calendar', 'exams'], true)) $tab = 'notices';

$db_notices = [];
try {
    $db_notices = $db->query("SELECT * FROM notices_db ORDER BY id DESC LIMIT 40")->fetchAll();
} catch (Exception $e) {}

$holidays = $bundle['holidays'] ?? [];
$cal_schedules = $bundle['calendar_schedules'] ?? [];
?>

<div class="w-full max-w-5xl mx-auto px-3 sm:px-5 pt-4 pb-24 space-y-5 min-w-0">

    <!-- Live Sync Hero -->
    <div class="glass-panel-strong rounded-3xl p-5 sm:p-6 relative overflow-hidden">
        <div class="absolute -right-10 -top-10 w-36 h-36 bg-rose-500/20 blur-3xl rounded-full pointer-events-none"></div>
        <div class="relative z-10 flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div class="space-y-1">
                <span class="px-3 py-1 rounded-full glass-pill text-[10px] font-extrabold uppercase tracking-widest text-rose-300 inline-block">
                    <i class="fas fa-satellite-dish mr-1"></i> Auto-Synced from beu-bih.ac.in • <?php echo htmlspecialchars($bundle['synced_at'] ?? ''); ?>
                </span>
                <h1 class="text-xl sm:text-2xl font-extrabold text-white">BEU Notices, Academic Calendar &amp; Holidays</h1>
                <p class="text-xs text-slate-300">Live scraped circulars, exam routines, registration deadlines &amp; university holidays.</p>
            </div>
            <div class="flex flex-wrap gap-2 shrink-0">
                <a href="?tab=<?php echo urlencode($tab); ?>&refresh=1" class="btn-glow px-4 py-2.5 rounded-xl text-xs font-extrabold uppercase flex items-center gap-1.5">
                    <i class="fas fa-sync-alt"></i> Refresh Live
                </a>
                <a href="https://beu-bih.ac.in/notice-borad" target="_blank" rel="noopener" class="glass-pill px-3.5 py-2.5 rounded-xl text-xs font-bold text-slate-200 hover:bg-white/15">
                    Official Site <i class="fas fa-external-link-alt ml-1"></i>
                </a>
            </div>
        </div>
    </div>

    <!-- Section Tabs -->
    <div class="flex gap-2 overflow-x-auto no-scrollbar pb-1">
        <a href="?tab=notices" class="shrink-0 px-4 py-2.5 rounded-2xl text-xs font-extrabold <?php echo $tab === 'notices' ? 'btn-glow' : 'glass-panel text-slate-300 hover:bg-white/10'; ?>">
            <i class="fas fa-bullhorn mr-1.5"></i> All Official Notices
        </a>
        <a href="?tab=calendar" class="shrink-0 px-4 py-2.5 rounded-2xl text-xs font-extrabold <?php echo $tab === 'calendar' ? 'btn-glow' : 'glass-panel text-slate-300 hover:bg-white/10'; ?>">
            <i class="fas fa-calendar-alt mr-1.5"></i> Academic Calendar &amp; Holidays
        </a>
        <a href="?tab=exams" class="shrink-0 px-4 py-2.5 rounded-2xl text-xs font-extrabold <?php echo $tab === 'exams' ? 'btn-glow' : 'glass-panel text-slate-300 hover:bg-white/10'; ?>">
            <i class="fas fa-file-signature mr-1.5"></i> Exam Schedules
        </a>
    </div>

    <?php if ($tab === 'calendar'): ?>
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
            <!-- Live Academic Schedules from BEU -->
            <div class="glass-panel rounded-3xl p-5 space-y-3">
                <h2 class="text-xs font-extrabold uppercase tracking-widest text-cyan-300">
                    <i class="fas fa-clock mr-1"></i> Live BEU Academic Schedules
                </h2>
                <div class="space-y-2.5">
                    <?php foreach ($cal_schedules as $cs): ?>
                        <div class="p-3.5 rounded-2xl bg-white/5 border border-white/10 space-y-1">
                            <div class="flex items-center justify-between text-[10px]">
                                <span class="px-2 py-0.5 rounded bg-cyan-500/20 text-cyan-300 font-black uppercase"><?php echo htmlspecialchars($cs['type']); ?></span>
                                <span class="text-slate-400 font-bold"><?php echo htmlspecialchars($cs['date']); ?></span>
                            </div>
                            <p class="text-xs font-bold text-white leading-snug"><?php echo htmlspecialchars($cs['event']); ?></p>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- 2026 Official University Holidays -->
            <div class="glass-panel rounded-3xl p-5 space-y-3">
                <h2 class="text-xs font-extrabold uppercase tracking-widest text-amber-300">
                    <i class="fas fa-umbrella-beach mr-1"></i> BEU / Bihar University Holidays Calendar 2026
                </h2>
                <div class="space-y-2">
                    <?php foreach ($holidays as $hd): ?>
                        <div class="p-3 rounded-2xl bg-white/5 border border-white/10 flex items-center justify-between gap-3">
                            <span class="text-xs font-bold text-white"><?php echo htmlspecialchars($hd['event']); ?></span>
                            <span class="px-2.5 py-1 rounded-xl bg-amber-500/20 text-amber-300 text-[10px] font-black shrink-0"><?php echo htmlspecialchars($hd['date']); ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

    <?php else: ?>
        <div class="space-y-3">
            <?php foreach ($db_notices as $n):
                $cat = $n['category'] ?? 'General';
                if ($tab === 'exams' && stripos($cat, 'Exam') === false && stripos($n['title'], 'Exam') === false) continue;
            ?>
                <div class="glass-panel rounded-2xl p-4 sm:p-5 space-y-2 hover:border-cyan-400/40 transition">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div class="flex items-center gap-2">
                            <?php if (!empty($n['urgent'])): ?>
                                <span class="px-2 py-0.5 rounded-full bg-red-500/25 border border-red-400/40 text-red-300 text-[9px] font-black uppercase">Important</span>
                            <?php endif; ?>
                            <span class="px-2.5 py-0.5 rounded-full bg-cyan-500/20 text-cyan-300 text-[9px] font-extrabold uppercase"><?php echo htmlspecialchars($cat); ?></span>
                            <span class="text-[10px] text-slate-400 font-mono"><?php echo htmlspecialchars($n['ref_no'] ?? ''); ?></span>
                        </div>
                        <span class="text-[11px] font-bold text-slate-300"><?php echo htmlspecialchars($n['date'] ?? ''); ?></span>
                    </div>
                    <h3 class="text-sm font-extrabold text-white leading-snug"><?php echo htmlspecialchars($n['title']); ?></h3>
                    <p class="text-xs text-slate-300"><?php echo htmlspecialchars($n['description'] ?? ''); ?></p>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <!-- Telegram / WhatsApp Quick Join -->
    <div class="glass-panel rounded-3xl p-4 sm:p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h3 class="text-xs font-extrabold uppercase tracking-widest text-cyan-300">Join Official BEU Student Community</h3>
            <p class="text-xs text-slate-300 mt-0.5">Receive exam dates, holiday updates, notes &amp; PYQs directly on Telegram &amp; WhatsApp.</p>
        </div>
        <div class="flex gap-2.5 shrink-0">
            <a href="<?php echo htmlspecialchars(trim((string)($settings['telegram_url'] ?? '')) ?: 'https://t.me/beubihar'); ?>" target="_blank" rel="noopener" class="px-4 py-2.5 rounded-xl bg-sky-500/20 border border-sky-400/35 text-sky-200 text-xs font-extrabold"><i class="fab fa-telegram mr-1"></i> Telegram</a>
            <a href="<?php echo htmlspecialchars(trim((string)($settings['whatsapp_url'] ?? '')) ?: 'https://chat.whatsapp.com/'); ?>" target="_blank" rel="noopener" class="px-4 py-2.5 rounded-xl bg-emerald-500/20 border border-emerald-400/35 text-emerald-200 text-xs font-extrabold"><i class="fab fa-whatsapp mr-1"></i> WhatsApp</a>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/common/bottom.php'; ?>
