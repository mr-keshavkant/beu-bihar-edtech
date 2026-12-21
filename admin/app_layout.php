<?php
// /admin/app_layout.php — Full Backend Control Over Student App Sections, Play Store Safe Mode & Custom Home Tiles
require_once __DIR__ . '/common/header.php';

$success_msg = '';
$error_msg = '';

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    if (!verify_csrf()) {
        $error_msg = 'Security token expired. Please refresh and try again.';
    } else {
        $act = $_POST['action'] ?? '';
        try {
            if ($act === 'apply_preset') {
                $preset = ($_POST['preset'] ?? 'basic_approval') === 'full_ecosystem' ? 'full_ecosystem' : 'basic_approval';
                $cfg = beu_default_visibility_config($preset);
                save_app_visibility_config($db, $cfg);
                // Sync paid courses visibility for Play Store Safe Basic mode
                $sid = (int)$db->query("SELECT MIN(id) FROM settings")->fetchColumn();
                if ($sid > 0 && $preset === 'basic_approval') {
                    $db->prepare("UPDATE settings SET hide_paid_courses = 1 WHERE id = ?")->execute([$sid]);
                }
                $success_msg = $preset === 'basic_approval'
                    ? 'Switched to Play Store Basic Approval Mode! External Govt/University links & popups are now hidden, and clear Non-Govt Disclaimer is active.'
                    : 'Switched to Full Ecosystem Mode! All portals, notices, university & exam hubs are now visible (with source attribution & disclaimer).';
            } elseif ($act === 'save_visibility') {
                $boolKeys = [
                    'show_disclaimer_banner', 'show_beu_connect', 'show_semester_hub',
                    'show_vault_planner', 'show_courses_section', 'show_exams_section',
                    'show_university_section', 'show_gov_portals', 'show_notices_feature',
                    'show_social_section', 'show_custom_sections'
                ];
                $save = ['app_preset' => 'custom'];
                foreach ($boolKeys as $bk) {
                    $save[$bk] = !empty($_POST[$bk]) ? '1' : '0';
                }
                $save['hero_title'] = trim((string)($_POST['hero_title'] ?? 'BEU Study Companion')) ?: 'BEU Study Companion';
                $save['hero_subtitle'] = trim((string)($_POST['hero_subtitle'] ?? ''));
                $save['disclaimer_text'] = trim((string)($_POST['disclaimer_text'] ?? ''));
                save_app_visibility_config($db, $save);
                $success_msg = 'Student App visibility layout updated live!';
            } elseif ($act === 'add_tile') {
                beu_ensure_app_config_schema($db);
                $sec = trim((string)($_POST['section_name'] ?? 'Featured Resources')) ?: 'Featured Resources';
                $title = trim((string)($_POST['title'] ?? ''));
                $sub = trim((string)($_POST['subtitle'] ?? ''));
                $icon = preg_replace('/[^a-zA-Z0-9\- ]/', '', trim((string)($_POST['icon'] ?? 'fa-book')));
                $grad = preg_replace('/[^a-zA-Z0-9\- ]/', '', trim((string)($_POST['color_grad'] ?? 'from-indigo-600 to-blue-700')));
                $href = trim((string)($_POST['href'] ?? ''));
                $sort = intval($_POST['sort_order'] ?? 0);
                if ($title === '' || $href === '') {
                    $error_msg = 'Tile Title and Destination Link URL are required.';
                } else {
                    $db->prepare("INSERT INTO app_custom_tiles (section_name, title, subtitle, icon, color_grad, href, sort_order, is_active) VALUES (?, ?, ?, ?, ?, ?, ?, 1)")
                        ->execute([$sec, $title, $sub, $icon, $grad, $href, $sort]);
                    $success_msg = "Added custom Home tile '$title'!";
                }
            } elseif ($act === 'toggle_tile') {
                $tid = intval($_POST['id'] ?? 0);
                $val = intval($_POST['val'] ?? 0) ? 1 : 0;
                $db->prepare("UPDATE app_custom_tiles SET is_active = ? WHERE id = ?")->execute([$val, $tid]);
                $success_msg = 'Custom tile visibility updated.';
            } elseif ($act === 'delete_tile') {
                $tid = intval($_POST['id'] ?? 0);
                $db->prepare("DELETE FROM app_custom_tiles WHERE id = ?")->execute([$tid]);
                $success_msg = 'Custom tile deleted.';
            }
        } catch (Throwable $e) {
            $error_msg = 'Action error: ' . $e->getMessage();
        }
    }
}

$vis = get_app_visibility_config($db, true);
$custom_tiles = get_app_custom_tiles($db, false);
$is_basic = ($vis['app_preset'] ?? 'basic_approval') === 'basic_approval';

$toggle_defs = [
    ['k' => 'show_disclaimer_banner', 'label' => 'Non-Government Disclaimer Banner', 'desc' => 'Recommended ON for Play Store compliance — clarifies independent student companion status.', 'risk' => 'SAFE / REQUIRED'],
    ['k' => 'show_beu_connect', 'label' => 'BEU Connect (Student Chat & Groups)', 'desc' => 'Top live chat spotlight & bottom center Connect tab.', 'risk' => 'CORE SAFE'],
    ['k' => 'show_semester_hub', 'label' => 'Semester Hub (Syllabus, Notes, PYQ, Organizers, Calculators)', 'desc' => 'Main 6-tile learning block (Syllabus, Notes, PYQ, CGPA Calculators, Attendance, My Courses).', 'risk' => 'CORE SAFE'],
    ['k' => 'show_vault_planner', 'label' => 'Offline Encrypted Vault & Study Planner', 'desc' => 'AES-256 offline reader + Pomodoro study planner row.', 'risk' => 'CORE SAFE'],
    ['k' => 'show_courses_section', 'label' => 'Video Courses & Batches', 'desc' => 'Displays free/enrolled video courses on the Home dashboard.', 'risk' => 'CORE SAFE'],
    ['k' => 'show_custom_sections', 'label' => 'Admin Custom Sections & Tiles', 'desc' => 'Displays custom links/cards you create below on Home.', 'risk' => 'CUSTOM'],
    ['k' => 'show_exams_section', 'label' => 'Exams & Calendar Card (GATE / IES / Holiday Schedule)', 'desc' => 'Keep OFF for basic Play Store submission; turn ON after approval.', 'risk' => 'EXT / POST-APPROVAL'],
    ['k' => 'show_university_section', 'label' => 'University Links & 38+ Colleges Card', 'desc' => 'Links to external college sites & beu-bih.ac.in — triggers Gov Misleading Claims if unattributed.', 'risk' => 'GOV LINK RISK'],
    ['k' => 'show_gov_portals', 'label' => 'Important Portals (NSP, Post Matric, AICTE, NPTEL, NDLI)', 'desc' => 'External Govt scholarship & portal links — keep OFF during Play Store review.', 'risk' => 'GOV LINK RISK'],
    ['k' => 'show_notices_feature', 'label' => 'Live BEU Notices & External Result Feed', 'desc' => 'Hides scraped beu-bih.ac.in result/notice feeds so calculators stay pure & safe.', 'risk' => 'GOV LINK RISK'],
    ['k' => 'show_social_section', 'label' => 'Telegram & WhatsApp Section + Floating Popup', 'desc' => 'Hides external community links & timed bottom join popup during Play Store review.', 'risk' => 'OPTIONAL'],
];
?>

<div class="max-w-6xl mx-auto p-4 md:p-6 space-y-6 pb-20">
    <!-- Top Mode Banner -->
    <div class="bg-gradient-to-r from-slate-900 via-indigo-950 to-slate-900 text-white rounded-3xl p-5 md:p-6 shadow-lg flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
        <div>
            <span class="px-2.5 py-0.5 rounded-full bg-amber-500/20 text-amber-300 border border-amber-400/30 text-[10px] font-black uppercase tracking-widest">
                <i class="fas fa-shield-alt mr-1"></i> Full Dynamic App Control
            </span>
            <h1 class="text-xl md:text-2xl font-black mt-1.5">Student App Visibility &amp; Play Store Mode</h1>
            <p class="text-xs text-slate-300 mt-1">Turn sections ON/OFF, switch between Basic Play Store Approval Mode &amp; Full Mode, or add your own custom Home tiles anytime from here.</p>
        </div>
        <div class="flex flex-wrap gap-2 shrink-0">
            <form method="POST">
                <?php echo csrf_field(); ?>
                <input type="hidden" name="action" value="apply_preset">
                <input type="hidden" name="preset" value="basic_approval">
                <button type="submit" class="px-4 py-2.5 rounded-xl text-xs font-black uppercase transition <?php echo $is_basic ? 'bg-emerald-500 text-white ring-2 ring-emerald-300' : 'bg-white/15 hover:bg-emerald-600 text-white'; ?>">
                    <i class="fas fa-check-circle mr-1"></i> Play Store Basic Mode
                </button>
            </form>
            <form method="POST">
                <?php echo csrf_field(); ?>
                <input type="hidden" name="action" value="apply_preset">
                <input type="hidden" name="preset" value="full_ecosystem">
                <button type="submit" class="px-4 py-2.5 rounded-xl text-xs font-black uppercase transition <?php echo ($vis['app_preset'] ?? '') === 'full_ecosystem' ? 'bg-indigo-500 text-white ring-2 ring-cyan-300' : 'bg-white/15 hover:bg-indigo-600 text-white'; ?>">
                    <i class="fas fa-rocket mr-1"></i> Full Ecosystem Mode
                </button>
            </form>
        </div>
    </div>

    <?php if ($success_msg): ?><div class="p-3.5 bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-bold rounded-xl"><?php echo htmlspecialchars($success_msg); ?></div><?php endif; ?>
    <?php if ($error_msg): ?><div class="p-3.5 bg-red-50 border border-red-200 text-red-700 text-xs font-bold rounded-xl"><?php echo htmlspecialchars($error_msg); ?></div><?php endif; ?>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        <!-- Left 7 Cols: Section Toggles + Text Customization -->
        <div class="lg:col-span-7 bg-white border border-slate-200 rounded-2xl p-5 shadow-sm space-y-5">
            <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                <div>
                    <h2 class="text-sm font-black uppercase tracking-wider text-slate-900">Control What Students See</h2>
                    <p class="text-[11px] text-slate-500">Uncheck any section to immediately hide it from Home, Sidebar &amp; Menus.</p>
                </div>
                <span class="px-2.5 py-1 rounded-full text-[10px] font-black uppercase <?php echo $is_basic ? 'bg-emerald-100 text-emerald-800' : 'bg-indigo-100 text-indigo-800'; ?>">
                    Active: <?php echo htmlspecialchars($vis['app_preset'] ?? 'basic_approval'); ?>
                </span>
            </div>

            <form method="POST" class="space-y-4">
                <?php echo csrf_field(); ?>
                <input type="hidden" name="action" value="save_visibility">

                <div class="space-y-2.5">
                    <?php foreach ($toggle_defs as $td):
                        $checked = ($vis[$td['k']] ?? '0') === '1';
                        $isRisk = strpos($td['risk'], 'RISK') !== false;
                    ?>
                        <label class="flex items-start justify-between gap-3 p-3 rounded-xl border <?php echo $checked ? 'bg-indigo-50/50 border-indigo-200' : 'bg-slate-50 border-slate-200'; ?> cursor-pointer">
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-1.5">
                                    <span class="text-xs font-extrabold text-slate-900"><?php echo htmlspecialchars($td['label']); ?></span>
                                    <span class="px-2 py-0.5 rounded text-[9px] font-black uppercase <?php echo $isRisk ? 'bg-rose-100 text-rose-700' : 'bg-emerald-100 text-emerald-700'; ?>"><?php echo htmlspecialchars($td['risk']); ?></span>
                                </div>
                                <p class="text-[11px] text-slate-500 mt-0.5"><?php echo htmlspecialchars($td['desc']); ?></p>
                            </div>
                            <input type="checkbox" name="<?php echo $td['k']; ?>" value="1" <?php echo $checked ? 'checked' : ''; ?> class="w-5 h-5 mt-0.5 accent-indigo-600 shrink-0">
                        </label>
                    <?php endforeach; ?>
                </div>

                <div class="pt-3 border-t border-slate-100 space-y-3">
                    <h3 class="text-xs font-black uppercase tracking-wider text-slate-700">Hero Heading &amp; Non-Government Disclaimer Text</h3>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-[10px] font-black uppercase text-slate-400 mb-1">Home Hero Title</label>
                            <input type="text" name="hero_title" value="<?php echo htmlspecialchars($vis['hero_title'] ?? ''); ?>" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs font-bold">
                        </div>
                        <div>
                            <label class="block text-[10px] font-black uppercase text-slate-400 mb-1">Home Hero Subtitle</label>
                            <input type="text" name="hero_subtitle" value="<?php echo htmlspecialchars($vis['hero_subtitle'] ?? ''); ?>" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs font-bold">
                        </div>
                    </div>
                    <div>
                        <label class="block text-[10px] font-black uppercase text-slate-400 mb-1">Play Store Non-Govt Disclaimer</label>
                        <textarea name="disclaimer_text" rows="2" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs"><?php echo htmlspecialchars($vis['disclaimer_text'] ?? ''); ?></textarea>
                    </div>
                </div>

                <button type="submit" class="w-full bg-indigo-600 hover:bg-indigo-700 text-white py-3 rounded-xl text-xs font-black uppercase tracking-widest shadow">
                    Save Visibility &amp; Layout Settings
                </button>
            </form>
        </div>

        <!-- Right 5 Cols: Custom Home Tiles + Play Store Description Template -->
        <div class="lg:col-span-5 space-y-5">
            <div class="bg-white border border-slate-200 rounded-2xl p-5 shadow-sm space-y-4">
                <div>
                    <h2 class="text-sm font-black uppercase tracking-wider text-slate-900">Add Custom Tile / Link to Home</h2>
                    <p class="text-[11px] text-slate-500">Add new buttons/pages from Admin anytime without coding.</p>
                </div>
                <form method="POST" class="space-y-3">
                    <?php echo csrf_field(); ?>
                    <input type="hidden" name="action" value="add_tile">
                    <div class="grid grid-cols-2 gap-2.5">
                        <div>
                            <label class="block text-[10px] font-black uppercase text-slate-400 mb-1">Section Heading</label>
                            <input type="text" name="section_name" value="Featured Study Tools" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs font-bold">
                        </div>
                        <div>
                            <label class="block text-[10px] font-black uppercase text-slate-400 mb-1">Sort Order</label>
                            <input type="number" name="sort_order" value="0" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs font-bold">
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-2.5">
                        <div>
                            <label class="block text-[10px] font-black uppercase text-slate-400 mb-1">Tile Title *</label>
                            <input type="text" name="title" required placeholder="e.g. Toppers Notes" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs font-bold">
                        </div>
                        <div>
                            <label class="block text-[10px] font-black uppercase text-slate-400 mb-1">Short Subtitle</label>
                            <input type="text" name="subtitle" placeholder="e.g. Updated Sem 1-8" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs">
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-2.5">
                        <div>
                            <label class="block text-[10px] font-black uppercase text-slate-400 mb-1">Icon</label>
                            <select name="icon" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs font-bold">
                                <option value="fa-book-open">Book (Syllabus)</option>
                                <option value="fa-sticky-note">Notes</option>
                                <option value="fa-file-invoice">Exam / PYQ</option>
                                <option value="fa-video">Video</option>
                                <option value="fa-comments">Chat</option>
                                <option value="fa-calculator">Calculator</option>
                                <option value="fa-star">Featured Star</option>
                                <option value="fa-link">Link</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-[10px] font-black uppercase text-slate-400 mb-1">Color Gradient</label>
                            <select name="color_grad" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs font-bold">
                                <option value="from-indigo-600 to-blue-700">Royal Blue</option>
                                <option value="from-emerald-500 to-teal-600">Emerald Teal</option>
                                <option value="from-amber-500 to-orange-600">Warm Amber</option>
                                <option value="from-violet-500 to-purple-600">Violet</option>
                                <option value="from-rose-500 to-pink-600">Rose Pink</option>
                            </select>
                        </div>
                    </div>
                    <div>
                        <label class="block text-[10px] font-black uppercase text-slate-400 mb-1">Link URL / Page *</label>
                        <input type="text" name="href" required placeholder="notes.php or organizers.php?doc_type=pyq" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs font-bold">
                    </div>
                    <button type="submit" class="w-full bg-slate-900 hover:bg-slate-800 text-white py-2.5 rounded-xl text-xs font-black uppercase">Add Custom Tile</button>
                </form>

                <?php if (!empty($custom_tiles)): ?>
                    <div class="pt-3 border-t border-slate-100 space-y-2">
                        <p class="text-[10px] font-black uppercase text-slate-400">Your Custom Tiles (<?php echo count($custom_tiles); ?>)</p>
                        <?php foreach ($custom_tiles as $ct): ?>
                            <div class="flex items-center justify-between gap-2 p-2.5 rounded-xl bg-slate-50 border border-slate-200 text-xs">
                                <div class="min-w-0">
                                    <p class="font-extrabold text-slate-900 truncate"><?php echo htmlspecialchars($ct['title']); ?></p>
                                    <p class="text-[10px] text-slate-500 truncate"><?php echo htmlspecialchars($ct['href']); ?></p>
                                </div>
                                <div class="flex items-center gap-1.5 shrink-0">
                                    <form method="POST">
                                        <?php echo csrf_field(); ?>
                                        <input type="hidden" name="action" value="toggle_tile">
                                        <input type="hidden" name="id" value="<?php echo (int)$ct['id']; ?>">
                                        <input type="hidden" name="val" value="<?php echo !empty($ct['is_active']) ? 0 : 1; ?>">
                                        <button type="submit" class="px-2 py-1 rounded text-[10px] font-black <?php echo !empty($ct['is_active']) ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-200 text-slate-600'; ?>">
                                            <?php echo !empty($ct['is_active']) ? 'Shown' : 'Hidden'; ?>
                                        </button>
                                    </form>
                                    <form method="POST" onsubmit="return confirm('Delete tile?');">
                                        <?php echo csrf_field(); ?>
                                        <input type="hidden" name="action" value="delete_tile">
                                        <input type="hidden" name="id" value="<?php echo (int)$ct['id']; ?>">
                                        <button type="submit" class="w-7 h-7 rounded bg-rose-50 text-rose-500 flex items-center justify-center"><i class="fas fa-trash text-[10px]"></i></button>
                                    </form>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Play Console Policy Fix Reminder Card -->
            <div class="bg-amber-50 border border-amber-200 rounded-2xl p-4 space-y-2 text-xs text-amber-950">
                <h3 class="font-black uppercase tracking-wider text-amber-900"><i class="fas fa-google-play mr-1"></i> Play Console Resubmission Checklist</h3>
                <p class="leading-relaxed">Google Play rejected the previous review for <strong>Misleading Claims (Missing Source Link in Full Description)</strong>. Update your Play Console <em>Full Description</em> to remove unattributed university notice claims and include the clear Non-Government Disclaimer before resubmitting.</p>
            </div>
        </div>
    </div>
</div>
</body>
</html>
