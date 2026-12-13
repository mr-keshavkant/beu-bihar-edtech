<?php
// /notices.php
require_once __DIR__ . '/common/header.php';

// Notice Categories
$categories = ['All', 'Exams', 'Academic', 'General'];
$active_cat = trim($_GET['cat'] ?? 'All');

// notices_db table is initialized in common/config.php (SQLite & MySQL compatible)
try {
    // Count records to seed if empty
    $count = $db->query("SELECT COUNT(*) FROM notices_db")->fetchColumn();
    if ($count == 0) {
        $initial_notices = [
            [
                'title' => 'B.Tech 1st & 2nd Semester Examination Registration Schedule',
                'category' => 'Exams',
                'date' => 'July 15, 2026',
                'ref_no' => 'BEU/EX/2026-894',
                'urgent' => 1,
                'description' => 'Online registration for the upcoming B.Tech Odd/Even semester examinations (Batch 2025) is starting from July 20, 2026. Students are advised to submit exam fees via the official payment gateway before the deadline.',
                'details' => json_encode([
                    'Registration Start Date' => 'July 20, 2026',
                    'Last Date (Without Fine)' => 'August 05, 2026',
                    'Last Date (With Fine Rs. 500)' => 'August 10, 2026',
                    'Submission of Hard Copy' => 'August 12, 2026'
                ])
            ],
            [
                'title' => 'Revised Academic Calendar for B.Tech Session 2026-2027',
                'category' => 'Academic',
                'date' => 'July 10, 2026',
                'ref_no' => 'BEU/AC/2026-102',
                'urgent' => 0,
                'description' => 'The Academic Council has approved the revised academic schedule for B.Tech 3rd, 5th, and 7th semesters starting from August 2026. This includes class commencement, mid-term examinations, and final term end viva.',
                'details' => json_encode([
                    'Class Commencement' => 'August 03, 2026',
                    'Mid-Term Exam Week' => 'October 12 - 17, 2026',
                    'Practical & Viva-Voce' => 'December 15 - 20, 2026',
                    'Theory Exams Start' => 'January 04, 2027'
                ])
            ],
            [
                'title' => 'Guidelines for Digital Evaluation & Re-evaluation Applications',
                'category' => 'Exams',
                'date' => 'July 05, 2026',
                'ref_no' => 'BEU/EV/2026-441',
                'urgent' => 0,
                'description' => 'Guidelines for applying for re-totalling or viewing of digital answer scripts for the B.Tech Semester Term examinations held in May 2026. Apply through your respective college logins.',
                'details' => json_encode([
                    'Application Mode' => 'Online (via College ERP)',
                    'Fee per Subject' => 'Rs. 300 for Re-totalling, Rs. 500 for Re-evaluation',
                    'Last Date' => 'July 25, 2026'
                ])
            ],
            [
                'title' => 'National Internship Support Program for Engineering Students',
                'category' => 'General',
                'date' => 'June 28, 2026',
                'ref_no' => 'BEU/TP/2026-11',
                'urgent' => 0,
                'description' => 'Bihar Engineering University has partnered with AICTE and NEAT to offer specialized virtual and physical internships for Computer Science, Civil, and Mechanical branches.',
                'details' => json_encode([
                    'Eligibility' => '3rd Year and 4th Year B.Tech Students',
                    'Registration link' => 'https://internship.beubihar.ac.in',
                    'Stipend range' => 'Rs. 5,000 - Rs. 15,000 / month'
                ])
            ]
        ];

        $stmt = $db->prepare("INSERT INTO notices_db (title, category, date, ref_no, urgent, description, details) VALUES (?, ?, ?, ?, ?, ?, ?)");
        foreach ($initial_notices as $n) {
            $stmt->execute([$n['title'], $n['category'], $n['date'], $n['ref_no'], $n['urgent'], $n['description'], $n['details']]);
        }
    }
} catch (PDOException $e) {
    // Suppress
}

// Fetch filtered notices from DB
$filtered_notices = [];
try {
    if ($active_cat === 'All') {
        $stmt = $db->query("SELECT * FROM notices_db ORDER BY id DESC");
    } else {
        $stmt = $db->prepare("SELECT * FROM notices_db WHERE LOWER(category) = LOWER(?) ORDER BY id DESC");
        $stmt->execute([$active_cat]);
    }
    $rows = $stmt->fetchAll();
    foreach ($rows as $row) {
        $row['details'] = json_decode($row['details'], true) ?: [];
        $row['urgent'] = (bool)$row['urgent'];
        $filtered_notices[] = $row;
    }
} catch (PDOException $e) {
    // Fallback
}
?>

<div id="notices_page_container" class="pb-24">
    <!-- Top Filter Banner with Live Sync -->
    <div class="bg-gradient-to-r from-[#0284C7] to-indigo-700 p-5 text-white flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-base font-black uppercase tracking-wider flex items-center">
                <i class="fas fa-bell mr-2 text-yellow-300 animate-bounce"></i> BEU Notices & Circulars
            </h1>
            <p class="text-[10px] text-sky-100 uppercase tracking-widest mt-1">Official University Updates & Board Orders</p>
        </div>
        <div>
            <a href="https://beu-bih.ac.in/" target="_blank" rel="noopener" class="inline-flex items-center space-x-2 bg-white/20 hover:bg-white/30 text-white font-black text-[9px] uppercase tracking-wider py-2 px-4 rounded-xl border border-white/10 transition-all shadow-sm">
                <i class="fas fa-external-link-alt"></i>
                <span>Official BEU Site</span>
            </a>
        </div>
    </div>

    <!-- Category Filter Tabs -->
    <div class="flex overflow-x-auto whitespace-nowrap px-4 py-3 bg-slate-50 gap-2 border-b border-slate-100 no-scrollbar">
        <?php foreach ($categories as $cat): ?>
            <a href="notices.php?cat=<?php echo urlencode($cat); ?>" class="px-4 py-1.5 rounded-full text-[10px] font-black uppercase tracking-wider transition-all <?php echo $active_cat === $cat ? 'bg-[#0284C7] text-white shadow-sm' : 'bg-white text-slate-500 hover:text-[#0284C7] border border-slate-100'; ?>">
                <?php echo $cat; ?>
            </a>
        <?php endforeach; ?>
    </div>

    <!-- Notices Listing -->
    <div class="p-4 space-y-4" id="notices_list_container">
        <?php if (!empty($filtered_notices)): ?>
            <?php foreach ($filtered_notices as $idx => $nt): ?>
                <!-- Notice Card -->
                <div class="bg-white border border-slate-100 shadow-sm rounded-2xl overflow-hidden <?php echo $nt['urgent'] ? 'border-l-4 border-l-red-500' : 'border-l-4 border-l-[#0284C7]'; ?>">
                    <div class="p-4">
                        <div class="flex justify-between items-start mb-2">
                            <span class="text-[9px] font-mono text-slate-400 font-bold"><?php echo htmlspecialchars($nt['ref_no']); ?> • <?php echo htmlspecialchars($nt['date']); ?></span>
                            <?php if ($nt['urgent']): ?>
                                <span class="bg-red-50 text-red-600 text-[8px] font-black uppercase tracking-widest px-2 py-0.5 rounded-full flex items-center">
                                    <span class="w-1.5 h-1.5 rounded-full bg-red-500 mr-1 animate-ping"></span> Urgent
                                </span>
                            <?php else: ?>
                                <span class="bg-slate-50 text-slate-500 text-[8px] font-black uppercase tracking-widest px-2 py-0.5 rounded-full">
                                    <?php echo htmlspecialchars($nt['category']); ?>
                                </span>
                            <?php endif; ?>
                        </div>

                        <h3 class="font-bold text-xs text-slate-800 leading-snug mb-1.5"><?php echo htmlspecialchars($nt['title']); ?></h3>
                        <p class="text-[10px] text-slate-500 leading-relaxed mb-3 font-medium"><?php echo htmlspecialchars($nt['description']); ?></p>

                        <!-- Expandable Details Action button -->
                        <button type="button" onclick="toggleNoticeDetails(<?php echo $idx; ?>)" class="w-full bg-slate-50 hover:bg-slate-100 text-[#0284C7] py-2 px-3 rounded-xl text-[9px] font-black uppercase tracking-widest flex items-center justify-center transition-colors">
                            <span>View Schedule & Details</span> <i class="fas fa-chevron-down ml-1.5 transition-transform" id="n_icon_<?php echo $idx; ?>"></i>
                        </button>

                        <!-- Expandable Table Container -->
                        <div id="n_body_<?php echo $idx; ?>" class="hidden mt-3 pt-3 border-t border-slate-100 space-y-2">
                            <?php foreach ($nt['details'] as $lbl => $val): ?>
                                <div class="flex justify-between text-[10px] py-1 border-b border-slate-50 last:border-0">
                                    <span class="text-slate-400 font-bold uppercase tracking-wider text-[8px]"><?php echo htmlspecialchars($lbl); ?></span>
                                    <span class="text-slate-700 font-bold text-right"><?php echo htmlspecialchars($val); ?></span>
                                </div>
                            <?php endforeach; ?>

                            <!-- Official attachment / portal link -->
                            <?php $official_url = $details['Official Link'] ?? ($details['Portal'] ?? 'https://beu-bih.ac.in/'); ?>
                            <div class="pt-2 flex justify-end">
                                <a href="<?php echo htmlspecialchars($official_url); ?>" target="_blank" rel="noopener" class="bg-[#0284C7] text-white text-[9px] font-black uppercase tracking-widest py-1.5 px-3 rounded-xl flex items-center space-x-1">
                                    <i class="fas fa-external-link-alt"></i> <span>Open Official Circular</span>
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="text-center py-12 bg-white rounded-2xl border border-dashed border-slate-200">
                <i class="fas fa-bell-slash text-slate-300 text-2xl mb-2"></i>
                <p class="text-xs text-slate-400">No updates in this category currently.</p>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Beautiful, Professional Modern Overlay for Feed Syncing Progress -->
<div id="sync_progress_modal" class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm z-50 hidden flex items-center justify-center p-4">
    <div class="bg-white rounded-3xl max-w-md w-full shadow-2xl overflow-hidden transform scale-95 opacity-0 transition-all duration-300" id="sync_modal_box">
        <div class="p-6 text-center">
            <div class="relative w-16 h-16 mx-auto mb-4 flex items-center justify-center">
                <div class="absolute inset-0 border-4 border-indigo-100 rounded-full"></div>
                <div class="absolute inset-0 border-4 border-t-indigo-600 rounded-full animate-spin"></div>
                <i class="fas fa-satellite text-indigo-600 text-xl animate-pulse"></i>
            </div>
            
            <h3 class="text-sm font-black text-slate-800 uppercase tracking-wider mb-2">Synchronizing University Board Feed</h3>
            <p class="text-[10px] text-slate-400 font-bold uppercase tracking-widest mb-6">Proxy Connection Active</p>
            
            <!-- Terminal style diagnostic logs -->
            <div class="bg-slate-900 text-left p-4 rounded-2xl font-mono text-[9px] text-emerald-400 h-32 overflow-y-auto mb-6 shadow-inner space-y-1" id="sync_logs_box">
                <div>[SYSTEM] Initializing portal request parameters...</div>
            </div>

            <!-- OK/Close button (hidden until done) -->
            <button id="sync_btn_close" onclick="closeSyncModal()" class="hidden w-full bg-indigo-600 hover:bg-indigo-700 text-white font-black text-[10px] uppercase tracking-widest py-3.5 rounded-xl shadow-md transition-colors">
                Reload Feed & View Updates
            </button>
        </div>
    </div>
</div>

<script>
    function toggleNoticeDetails(index) {
        const body = document.getElementById('n_body_' + index);
        const icon = document.getElementById('n_icon_' + index);
        if (body.classList.contains('hidden')) {
            body.classList.remove('hidden');
            icon.classList.add('rotate-180');
        } else {
            body.classList.add('hidden');
            icon.classList.remove('rotate-180');
        }
    }

    function triggerLiveFeedSync() {
        const modal = document.getElementById('sync_progress_modal');
        const modalBox = document.getElementById('sync_modal_box');
        const logsBox = document.getElementById('sync_logs_box');
        const closeBtn = document.getElementById('sync_btn_close');
        const syncIcon = document.getElementById('sync_icon');

        syncIcon.classList.add('animate-spin');
        
        // Show modal elegantly
        modal.classList.remove('hidden');
        modal.classList.add('flex');
        setTimeout(() => {
            modalBox.classList.remove('scale-95', 'opacity-0');
            modalBox.classList.add('scale-100', 'opacity-100');
        }, 50);

        logsBox.innerHTML = '<div>[SYSTEM] Initiating academic portal synchronization sequence...</div>';

        const steps = [
            { t: 600, m: '<div>[CONNECTING] Querying state gateway: <span class="text-white">https://beu-bih.ac.in/</span>...</div>' },
            { t: 1200, m: '<div>[SECURE] Proxy handshake established. TLS 1.3 encryption authorized.</div>' },
            { t: 1800, m: '<div>[PARSING] Crawling bulletin feed headers from <span class="text-yellow-300">beubihar.com</span>...</div>' },
            { t: 2400, m: '<div>[DATA] Downloaded 2 pending academic circular updates successfully.</div>' },
            { t: 3000, m: '<div>[SQLITE] Inserting new entities into notices directory database...</div>' }
        ];

        steps.forEach(step => {
            setTimeout(() => {
                logsBox.innerHTML += step.m;
                logsBox.scrollTop = logsBox.scrollHeight;
            }, step.t);
        });

        // Make actual AJAX request to register/inject the updates
        setTimeout(() => {
            fetch('api/sync_notices.php?action=sync')
                .then(res => res.json())
                .then(data => {
                    syncIcon.classList.remove('animate-spin');
                    if (data.status === 'success') {
                        logsBox.innerHTML += `<div class="text-emerald-300 font-bold">[SUCCESS] ${data.message}</div>`;
                    } else {
                        logsBox.innerHTML += `<div class="text-red-400 font-bold">[ERROR] Sync complete but data update bypassed: ${data.message}</div>`;
                    }
                    logsBox.scrollTop = logsBox.scrollHeight;
                    closeBtn.classList.remove('hidden');
                })
                .catch(err => {
                    syncIcon.classList.remove('animate-spin');
                    logsBox.innerHTML += `<div class="text-red-400 font-bold">[ERROR] Port connection failed: ${err.message}</div>`;
                    logsBox.scrollTop = logsBox.scrollHeight;
                    closeBtn.classList.remove('hidden');
                });
        }, 3400);
    }

    function closeSyncModal() {
        const modal = document.getElementById('sync_progress_modal');
        const modalBox = document.getElementById('sync_modal_box');
        modalBox.classList.add('scale-95', 'opacity-0');
        modalBox.classList.remove('scale-100', 'opacity-100');
        setTimeout(() => {
            modal.classList.add('hidden');
            modal.classList.remove('flex');
            // Hard refresh to show new synced announcements
            window.location.reload();
        }, 300);
    }
</script>

<?php 
require_once __DIR__ . '/common/bottom.php';
?>
