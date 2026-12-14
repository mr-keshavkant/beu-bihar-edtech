<?php
// /admin/auto_import.php — Automated BEU Web Scraper, Google Drive Folder Importer & Smart Bulk Link Auto-Organizer
require_once __DIR__ . '/common/header.php';
require_once __DIR__ . '/../common/beu_auto_importer.php';

$success_msg = '';
$error_msg = '';
$preview_items = [];
$last_stats = null;
$active_tab = $_POST['active_tab'] ?? ($_GET['tab'] ?? 'scraper');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $error_msg = 'Security token expired. Please refresh and try again.';
    } else {
        $action = $_POST['action'] ?? '';
        $sync_to_courses = !empty($_POST['sync_to_courses']);
        $mark_free = !empty($_POST['mark_free']);

        try {
            if ($action === 'reclassify_library') {
                $active_tab = 'scraper';
                $db->beginTransaction();
                $rc = reclassify_existing_library_items($db);
                $db->commit();
                $success_msg = "Separated & Re-Classified Library: {$rc['reclassified_organizers']} PYQs/Organizers updated, {$rc['reclassified_notes']} Notes/Books categorized, {$rc['synced_to_paid_courses']} matched resources linked to Paid Courses!";
            } elseif ($action === 'run_web_scraper') {
                $active_tab = 'scraper';
                $inc_beubihar = !empty($_POST['src_beubihar']);
                $inc_github = !empty($_POST['src_github']);
                $inc_curated = !empty($_POST['src_curated']);
                $custom_url = trim($_POST['custom_source_url'] ?? '');
                $mode = $_POST['submit_mode'] ?? 'import';

                $raw = scrape_beu_pyq_sources($inc_beubihar, $inc_github, $inc_curated, $custom_url);
                $classified = [];
                foreach ($raw as $r) {
                    $classified[] = classify_beu_resource($r['title'], $r['url'], $r['cats'] ?? '');
                }

                if ($mode === 'preview') {
                    $preview_items = $classified;
                    $success_msg = 'Scraped & auto-classified ' . count($classified) . ' real BEU resources! Review below or click Import Now.';
                } else {
                    $db->beginTransaction();
                    $last_stats = auto_import_items_to_db($db, $classified, $sync_to_courses, $mark_free);
                    $db->commit();
                    $success_msg = "Auto-Scraper Imported: {$last_stats['imported_pyqs']} PYQs, {$last_stats['imported_organizers']} Organizers, {$last_stats['imported_notes']} Notes, {$last_stats['imported_books']} Books across {$last_stats['courses_created']} Auto-Courses ({$last_stats['paid_course_links']} attached to Paid Courses, {$last_stats['skipped_duplicates']} already synced).";
                }
            } elseif ($action === 'import_drive_folder') {
                $active_tab = 'drive';
                $folder_url = trim($_POST['drive_folder_url'] ?? '');
                $def_branch = trim($_POST['folder_branch'] ?? 'AUTO');
                $def_sem = intval($_POST['folder_sem'] ?? 0);
                $def_type = trim($_POST['folder_type'] ?? 'auto');
                $mode = $_POST['submit_mode'] ?? 'import';

                if (empty($folder_url)) {
                    $error_msg = 'Please paste a Google Drive Folder URL or ID.';
                } else {
                    $raw = scrape_google_drive_folder($folder_url, 1);
                    if (empty($raw)) {
                        $error_msg = 'No readable PDF/Video files found inside that Drive folder. Make sure the folder sharing is set to "Anyone with the link can view".';
                    } else {
                        $classified = [];
                        foreach ($raw as $r) {
                            $classified[] = classify_beu_resource($r['title'], $r['url'], $r['cats'] ?? '', $def_branch, $def_sem, $def_type);
                        }
                        if ($mode === 'preview') {
                            $preview_items = $classified;
                            $success_msg = 'Scanned Drive Folder: found ' . count($classified) . ' file(s) & auto-classified by branch/semester!';
                        } else {
                            $db->beginTransaction();
                            $last_stats = auto_import_items_to_db($db, $classified, $sync_to_courses, $mark_free);
                            $db->commit();
                            $success_msg = "Google Drive Folder Auto-Organized: {$last_stats['imported_organizers']} PYQs, {$last_stats['imported_notes']} Notes, {$last_stats['imported_videos']} Videos across {$last_stats['courses_created']} Courses!";
                        }
                    }
                }
            } elseif ($action === 'bulk_paste_import') {
                $active_tab = 'bulk';
                $bulk_raw = trim($_POST['bulk_links_text'] ?? '');
                $def_branch = trim($_POST['bulk_branch'] ?? 'AUTO');
                $def_sem = intval($_POST['bulk_sem'] ?? 0);
                $def_type = trim($_POST['bulk_type'] ?? 'auto');
                $mode = $_POST['submit_mode'] ?? 'import';

                if (empty($bulk_raw)) {
                    $error_msg = 'Paste one or more Google Drive, PDF, or YouTube links first.';
                } else {
                    $classified = parse_bulk_links_input($bulk_raw, $def_branch, $def_sem, $def_type, true);
                    if (empty($classified)) {
                        $error_msg = 'No valid Drive, PDF, Folder, or YouTube URLs detected in your pasted text.';
                    } elseif ($mode === 'preview') {
                        $preview_items = $classified;
                        $success_msg = 'Parsed & Auto-Classified ' . count($classified) . ' link(s)!';
                    } else {
                        $db->beginTransaction();
                        $last_stats = auto_import_items_to_db($db, $classified, $sync_to_courses, $mark_free);
                        $db->commit();
                        $success_msg = "Bulk Auto-Organizer Saved: {$last_stats['imported_organizers']} PYQs, {$last_stats['imported_notes']} Notes, {$last_stats['imported_videos']} Videos ({$last_stats['skipped_duplicates']} skipped duplicates)!";
                    }
                }
            } elseif ($action === 'commit_preview_json') {
                $decoded = json_decode((string)($_POST['preview_payload'] ?? ''), true);
                if (is_array($decoded) && !empty($decoded)) {
                    $db->beginTransaction();
                    $last_stats = auto_import_items_to_db($db, $decoded, $sync_to_courses, $mark_free);
                    $db->commit();
                    $success_msg = "Imported all previewed resources: {$last_stats['imported_organizers']} PYQs, {$last_stats['imported_notes']} Notes, {$last_stats['imported_videos']} Videos!";
                } else {
                    $error_msg = 'Nothing to commit.';
                }
            }
        } catch (Exception $e) {
            if ($db->inTransaction()) $db->rollBack();
            error_log('Auto importer error: ' . $e->getMessage());
            $error_msg = 'Import error: ' . $e->getMessage();
        }
    }
}

$org_count = (int)$db->query("SELECT COUNT(*) FROM organizers_db")->fetchColumn();
$note_count = (int)$db->query("SELECT COUNT(*) FROM notes")->fetchColumn();
$course_count = (int)$db->query("SELECT COUNT(*) FROM courses")->fetchColumn();
?>

<div class="max-w-6xl mx-auto p-4 md:p-6 space-y-6 pb-20">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-black uppercase tracking-widest bg-indigo-100 text-indigo-700 mb-1">
                <i class="fas fa-robot mr-1"></i> Zero-Manual Automation Engine
            </span>
            <h1 class="text-xl font-black text-slate-900">BEU Auto-Scraper &amp; Smart Drive Organizer</h1>
            <p class="text-xs text-slate-500">Scrape BEU PYQs/Notes automatically OR paste any public Google Drive Folder / 100+ raw links &mdash; auto-sorted by Branch &amp; Semester.</p>
        </div>
        <a href="index.php" class="text-xs font-bold text-slate-500 hover:text-indigo-600 uppercase shrink-0"><i class="fas fa-arrow-left mr-1"></i> Dashboard</a>
    </div>

    <!-- Live Inventory Strip -->
    <div class="grid grid-cols-3 gap-3">
        <div class="bg-white border border-slate-200 rounded-2xl p-3.5 shadow-sm flex items-center justify-between">
            <div><p class="text-[10px] font-black uppercase text-slate-400">PYQ Organizers</p><p class="text-lg font-black text-slate-900"><?php echo $org_count; ?></p></div>
            <i class="fas fa-file-invoice text-amber-500 text-xl"></i>
        </div>
        <div class="bg-white border border-slate-200 rounded-2xl p-3.5 shadow-sm flex items-center justify-between">
            <div><p class="text-[10px] font-black uppercase text-slate-400">Course Notes / PDFs</p><p class="text-lg font-black text-slate-900"><?php echo $note_count; ?></p></div>
            <i class="fas fa-file-pdf text-rose-500 text-xl"></i>
        </div>
        <div class="bg-white border border-slate-200 rounded-2xl p-3.5 shadow-sm flex items-center justify-between">
            <div><p class="text-[10px] font-black uppercase text-slate-400">Courses Live</p><p class="text-lg font-black text-slate-900"><?php echo $course_count; ?></p></div>
            <i class="fas fa-graduation-cap text-indigo-500 text-xl"></i>
        </div>
    </div>

    <?php if ($success_msg): ?>
        <div class="p-4 bg-emerald-50 border border-emerald-200 text-emerald-900 text-xs font-bold rounded-2xl flex items-center gap-2">
            <i class="fas fa-check-circle text-emerald-600 text-base"></i>
            <span><?php echo htmlspecialchars($success_msg); ?></span>
        </div>
    <?php endif; ?>
    <?php if ($error_msg): ?>
        <div class="p-4 bg-rose-50 border border-rose-200 text-rose-800 text-xs font-bold rounded-2xl flex items-center gap-2">
            <i class="fas fa-exclamation-triangle text-rose-600 text-base"></i>
            <span><?php echo htmlspecialchars($error_msg); ?></span>
        </div>
    <?php endif; ?>

    <!-- Mode Switcher Tabs -->
    <div class="flex flex-wrap gap-2 bg-slate-100 p-1.5 rounded-2xl">
        <button type="button" onclick="switchAutoTab('scraper')" id="tabbtn_scraper" class="flex-1 py-2.5 px-4 rounded-xl text-xs font-black uppercase tracking-wider transition <?php echo $active_tab==='scraper' ? 'bg-white text-indigo-700 shadow-sm' : 'text-slate-600'; ?>">
            <i class="fas fa-spider mr-1.5"></i> 1-Click BEU Web Scraper
        </button>
        <button type="button" onclick="switchAutoTab('drive')" id="tabbtn_drive" class="flex-1 py-2.5 px-4 rounded-xl text-xs font-black uppercase tracking-wider transition <?php echo $active_tab==='drive' ? 'bg-white text-indigo-700 shadow-sm' : 'text-slate-600'; ?>">
            <i class="fab fa-google-drive mr-1.5"></i> Google Drive Folder Sync
        </button>
        <button type="button" onclick="switchAutoTab('bulk')" id="tabbtn_bulk" class="flex-1 py-2.5 px-4 rounded-xl text-xs font-black uppercase tracking-wider transition <?php echo $active_tab==='bulk' ? 'bg-white text-indigo-700 shadow-sm' : 'text-slate-600'; ?>">
            <i class="fas fa-bolt mr-1.5"></i> Bulk Links Auto-Sorter
        </button>
    </div>

    <!-- TAB 1: 1-Click BEU Multi-Site Web Scraper -->
    <form method="POST" id="pane_scraper" class="bg-white border border-slate-200 rounded-3xl p-6 shadow-sm space-y-4 <?php echo $active_tab==='scraper' ? '' : 'hidden'; ?>">
        <?php echo csrf_field(); ?>
        <input type="hidden" name="action" value="run_web_scraper">
        <input type="hidden" name="active_tab" value="scraper">
        <div class="flex items-start justify-between gap-4">
            <div>
                <h2 class="text-sm font-black uppercase tracking-wider text-slate-900">Multi-Site BEU PYQ &amp; Notes Scraper</h2>
                <p class="text-xs text-slate-500 mt-1">Automatically crawls verified BEU question-paper repositories, extracts all public Google Drive PDFs, classifies Branch &amp; Semester from codes/titles, and updates both <strong>PYQ Organizers</strong> &amp; <strong>Semester Courses</strong> without duplicates.</p>
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-3 text-xs">
            <label class="flex items-start gap-2.5 p-3.5 rounded-2xl border border-slate-200 bg-slate-50 cursor-pointer">
                <input type="checkbox" name="src_beubihar" value="1" checked class="mt-0.5 accent-indigo-600">
                <div>
                    <p class="font-extrabold text-slate-800">beubihar.org.in Live Feed</p>
                    <p class="text-[11px] text-slate-500">Fetches latest BEU PYQs &amp; organizers across CSE, ME, CE, EE, ECE.</p>
                </div>
            </label>
            <label class="flex items-start gap-2.5 p-3.5 rounded-2xl border border-slate-200 bg-slate-50 cursor-pointer">
                <input type="checkbox" name="src_github" value="1" checked class="mt-0.5 accent-indigo-600">
                <div>
                    <p class="font-extrabold text-slate-800">GitHub BEU-PYQ-App</p>
                    <p class="text-[11px] text-slate-500">Pulls Sem 1&ndash;8 subject PDFs &amp; Drive papers.</p>
                </div>
            </label>
            <label class="flex items-start gap-2.5 p-3.5 rounded-2xl border border-slate-200 bg-slate-50 cursor-pointer">
                <input type="checkbox" name="src_curated" value="1" checked class="mt-0.5 accent-indigo-600">
                <div>
                    <p class="font-extrabold text-slate-800">140+ Verified PYQ Index</p>
                    <p class="text-[11px] text-slate-500">Instant zero-fail fallback of 140 pre-verified BEU Drive PDFs.</p>
                </div>
            </label>
        </div>

        <div>
            <label class="block text-[10px] font-black uppercase text-slate-400 mb-1">Optional Additional Site (Any Blogger URL OR Shared Google Drive Folder URL)</label>
            <input type="url" name="custom_source_url" placeholder="https://example-beu-notes.blogspot.com/ or https://drive.google.com/drive/folders/..." class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2.5 text-xs">
        </div>

        <div class="flex flex-wrap items-center gap-4 text-xs text-slate-700 pt-1">
            <label class="inline-flex items-center gap-2 font-bold"><input type="checkbox" name="sync_to_courses" value="1" checked class="accent-indigo-600"> Auto-create Branch/Sem Courses &amp; attach PDFs inside Courses too</label>
            <label class="inline-flex items-center gap-2 font-bold"><input type="checkbox" name="mark_free" value="1" checked class="accent-indigo-600"> Mark as Free Preview</label>
        </div>

        <div class="flex flex-wrap gap-3 pt-2">
            <button type="submit" name="submit_mode" value="import" class="px-5 py-3 bg-indigo-600 hover:bg-indigo-700 text-white rounded-xl text-xs font-black uppercase tracking-wider shadow-sm transition">
                <i class="fas fa-magic mr-1.5"></i> Scrape &amp; Auto-Upload All Now
            </button>
            <button type="submit" name="submit_mode" value="preview" class="px-5 py-3 bg-slate-100 hover:bg-slate-200 text-slate-800 rounded-xl text-xs font-black uppercase tracking-wider transition">
                <i class="fas fa-eye mr-1.5"></i> Preview First
            </button>
        </div>
    </form>
    <form method="POST" class="bg-amber-50 border border-amber-200 rounded-2xl p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <?php echo csrf_field(); ?>
        <input type="hidden" name="action" value="reclassify_library">
        <div class="text-xs">
            <strong class="text-amber-900 font-black uppercase">Separate &amp; Re-Organize Existing Database</strong>
            <p class="text-amber-800 mt-0.5">Cleanly splits existing entries into <strong>PYQs</strong>, <strong>Organizers</strong>, <strong>Handwritten Notes</strong> &amp; <strong>Books</strong> and auto-attaches matches into Paid Courses.</p>
        </div>
        <button type="submit" class="px-4 py-2.5 bg-amber-600 hover:bg-amber-700 text-white rounded-xl text-xs font-black uppercase shrink-0">Re-Classify Library</button>
    </form>

    <!-- TAB 2: Google Drive Folder Auto-Importer -->
    <form method="POST" id="pane_drive" class="bg-white border border-slate-200 rounded-3xl p-6 shadow-sm space-y-4 <?php echo $active_tab==='drive' ? '' : 'hidden'; ?>">
        <?php echo csrf_field(); ?>
        <input type="hidden" name="action" value="import_drive_folder">
        <input type="hidden" name="active_tab" value="drive">
        <div>
            <h2 class="text-sm font-black uppercase tracking-wider text-slate-900">Google Drive Folder Auto-Sync</h2>
            <p class="text-xs text-slate-500 mt-1">Paste one shared Google Drive folder URL containing your BEU Notes / Organizers / Sem subfolders (must be shared as <em>Anyone with the link can view</em>). Every PDF &amp; subfolder inside is read automatically and sorted into Branch, Semester, Organizers &amp; Courses!</p>
        </div>

        <div>
            <label class="block text-[10px] font-black uppercase text-slate-400 mb-1">Google Drive Folder Link *</label>
            <input type="text" name="drive_folder_url" required placeholder="https://drive.google.com/drive/folders/1AbCdEfGhIjKlMnOpQrStUvWxYz?usp=sharing" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-3 text-xs font-mono">
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
            <div>
                <label class="block text-[10px] font-black uppercase text-slate-400 mb-1">Branch Detection</label>
                <select name="folder_branch" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2.5 text-xs font-bold">
                    <option value="AUTO">AUTO-DETECT from filenames/subfolders</option>
                    <option value="CSE">Force CSE</option><option value="CE">Force Civil (CE)</option>
                    <option value="ME">Force Mechanical (ME)</option><option value="EE">Force Electrical (EE)</option>
                    <option value="ECE">Force ECE</option><option value="AI/ML">Force AI / ML</option>
                </select>
            </div>
            <div>
                <label class="block text-[10px] font-black uppercase text-slate-400 mb-1">Semester Detection</label>
                <select name="folder_sem" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2.5 text-xs font-bold">
                    <option value="0">AUTO-DETECT from filenames (105301 &rarr; Sem 3)</option>
                    <?php for($s=1;$s<=8;$s++): ?><option value="<?php echo $s; ?>">Force Semester <?php echo $s; ?></option><?php endfor; ?>
                </select>
            </div>
            <div>
                <label class="block text-[10px] font-black uppercase text-slate-400 mb-1">Destination Target</label>
                <select name="folder_type" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2.5 text-xs font-bold">
                    <option value="auto">AUTO-SEPARATE (PYQ / Organizer / Notes / Book)</option>
                    <option value="notes">Handwritten Notes PDFs</option>
                    <option value="pyq">PYQ Question Papers</option>
                    <option value="organizer">Solved Organizers</option>
                    <option value="book">Engineering Books</option>
                </select>
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-4 text-xs text-slate-700">
            <label class="inline-flex items-center gap-2 font-bold"><input type="checkbox" name="sync_to_courses" value="1" checked class="accent-indigo-600"> Auto-sync Organizers into Semester Courses too</label>
            <label class="inline-flex items-center gap-2 font-bold"><input type="checkbox" name="mark_free" value="1" checked class="accent-indigo-600"> Free Preview</label>
        </div>

        <div class="flex flex-wrap gap-3">
            <button type="submit" name="submit_mode" value="import" class="px-5 py-3 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl text-xs font-black uppercase tracking-wider shadow-sm transition">
                <i class="fab fa-google-drive mr-1.5"></i> Scan Folder &amp; Auto-Organize
            </button>
            <button type="submit" name="submit_mode" value="preview" class="px-5 py-3 bg-slate-100 hover:bg-slate-200 text-slate-800 rounded-xl text-xs font-black uppercase tracking-wider transition">
                <i class="fas fa-eye mr-1.5"></i> Preview Files Inside Folder
            </button>
        </div>
    </form>

    <!-- TAB 3: Bulk Links Smart Auto-Classifier -->
    <form method="POST" id="pane_bulk" class="bg-white border border-slate-200 rounded-3xl p-6 shadow-sm space-y-4 <?php echo $active_tab==='bulk' ? '' : 'hidden'; ?>">
        <?php echo csrf_field(); ?>
        <input type="hidden" name="action" value="bulk_paste_import">
        <input type="hidden" name="active_tab" value="bulk">
        <div>
            <h2 class="text-sm font-black uppercase tracking-wider text-slate-900">Smart Bulk Links Paster (10&ndash;500 Links in One Shot)</h2>
            <p class="text-xs text-slate-500 mt-1">Paste Google Drive file links, Drive Folder URLs, YouTube lectures, or direct PDF URLs (one per line). You can use plain URLs OR <code class="bg-slate-100 px-1 rounded">Title | URL</code> OR <code class="bg-slate-100 px-1 rounded">CSE | 3 | DSA Notes | https://drive.google.com/...</code></p>
        </div>

        <textarea name="bulk_links_text" rows="8" placeholder="DSA 2022 BEU Sem 3 PYQ Solution | https://drive.google.com/file/d/...&#10;Thermodynamics Handwritten Notes ME Sem 3 | https://drive.google.com/file/d/...&#10;https://www.youtube.com/watch?v=MC5_O96Q20M&#10;https://drive.google.com/drive/folders/..." class="w-full bg-slate-50 border border-slate-200 rounded-2xl p-3.5 text-xs font-mono leading-relaxed"></textarea>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
            <div>
                <label class="block text-[10px] font-black uppercase text-slate-400 mb-1">Default Branch</label>
                <select name="bulk_branch" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2.5 text-xs font-bold">
                    <option value="AUTO">AUTO-CLASSIFY from title</option>
                    <option value="CSE">CSE</option><option value="CE">Civil (CE)</option>
                    <option value="ME">Mechanical (ME)</option><option value="EE">Electrical (EE)</option>
                    <option value="ECE">ECE</option><option value="AI/ML">AI / ML</option>
                </select>
            </div>
            <div>
                <label class="block text-[10px] font-black uppercase text-slate-400 mb-1">Default Semester</label>
                <select name="bulk_sem" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2.5 text-xs font-bold">
                    <option value="0">AUTO-CLASSIFY from title</option>
                    <?php for($s=1;$s<=8;$s++): ?><option value="<?php echo $s; ?>">Semester <?php echo $s; ?></option><?php endfor; ?>
                </select>
            </div>
            <div>
                <label class="block text-[10px] font-black uppercase text-slate-400 mb-1">Resource Type</label>
                <select name="bulk_type" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2.5 text-xs font-bold">
                    <option value="auto">AUTO-CLASSIFY (PYQ / Organizer / Notes / Book / Video)</option>
                    <option value="pyq">PYQ Question Paper</option>
                    <option value="organizer">Solved Organizer</option>
                    <option value="notes">Handwritten Notes PDF</option>
                    <option value="book">Engineering Book</option>
                    <option value="video">Course Video Lecture</option>
                </select>
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-4 text-xs text-slate-700">
            <label class="inline-flex items-center gap-2 font-bold"><input type="checkbox" name="sync_to_courses" value="1" checked class="accent-indigo-600"> Auto-sync Organizers into Semester Courses too</label>
            <label class="inline-flex items-center gap-2 font-bold"><input type="checkbox" name="mark_free" value="1" checked class="accent-indigo-600"> Free Preview</label>
        </div>

        <div class="flex flex-wrap gap-3">
            <button type="submit" name="submit_mode" value="import" class="px-5 py-3 bg-indigo-600 hover:bg-indigo-700 text-white rounded-xl text-xs font-black uppercase tracking-wider shadow-sm transition">
                <i class="fas fa-cloud-upload-alt mr-1.5"></i> Auto-Classify &amp; Import All
            </button>
            <button type="submit" name="submit_mode" value="preview" class="px-5 py-3 bg-slate-100 hover:bg-slate-200 text-slate-800 rounded-xl text-xs font-black uppercase tracking-wider transition">
                <i class="fas fa-eye mr-1.5"></i> Preview Classification
            </button>
        </div>
    </form>

    <?php if (!empty($preview_items)): ?>
        <div class="bg-white border border-indigo-200 rounded-3xl p-5 shadow-sm space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div>
                    <h3 class="text-sm font-black text-slate-900">Preview: <?php echo count($preview_items); ?> Auto-Classified Resources</h3>
                    <p class="text-xs text-slate-500">Showing detected Branch, Semester, Subject &amp; Target Bucket before saving to TiDB.</p>
                </div>
                <form method="POST">
                    <?php echo csrf_field(); ?>
                    <input type="hidden" name="action" value="commit_preview_json">
                    <input type="hidden" name="sync_to_courses" value="1">
                    <input type="hidden" name="mark_free" value="1">
                    <input type="hidden" name="preview_payload" value="<?php echo htmlspecialchars(json_encode($preview_items)); ?>">
                    <button type="submit" class="px-5 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl text-xs font-black uppercase tracking-wider shadow-sm">
                        <i class="fas fa-check-double mr-1.5"></i> Confirm &amp; Import All <?php echo count($preview_items); ?>
                    </button>
                </form>
            </div>
            <div class="overflow-x-auto max-h-96 overflow-y-auto border border-slate-100 rounded-2xl">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-50 text-[10px] font-black uppercase text-slate-500 sticky top-0">
                        <tr>
                            <th class="p-3">Branch</th>
                            <th class="p-3">Sem</th>
                            <th class="p-3">Bucket</th>
                            <th class="p-3">Title &amp; Subject</th>
                            <th class="p-3">Normalized Link</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <?php foreach (array_slice($preview_items, 0, 160) as $pi): ?>
                            <tr class="hover:bg-slate-50/70">
                                <td class="p-3 font-black text-indigo-700"><?php echo htmlspecialchars($pi['branch']); ?></td>
                                <td class="p-3 font-bold">Sem <?php echo (int)$pi['semester']; ?></td>
                                <td class="p-3"><span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold uppercase bg-sky-100 text-sky-800"><?php echo htmlspecialchars($pi['type']); ?></span></td>
                                <td class="p-3 font-bold text-slate-800"><?php echo htmlspecialchars($pi['title']); ?></td>
                                <td class="p-3"><a href="<?php echo htmlspecialchars($pi['url']); ?>" target="_blank" class="text-indigo-600 underline truncate block max-w-[200px]">Open</a></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php endif; ?>
</div>

<script>
function switchAutoTab(tab) {
    ['scraper', 'drive', 'bulk'].forEach(t => {
        document.getElementById('pane_' + t).classList.toggle('hidden', t !== tab);
        const btn = document.getElementById('tabbtn_' + t);
        if (t === tab) {
            btn.className = 'flex-1 py-2.5 px-4 rounded-xl text-xs font-black uppercase tracking-wider transition bg-white text-indigo-700 shadow-sm';
        } else {
            btn.className = 'flex-1 py-2.5 px-4 rounded-xl text-xs font-black uppercase tracking-wider transition text-slate-600';
        }
    });
}
</script>
<?php require_once __DIR__ . '/common/bottom.php'; ?>
