<?php
// /admin/auto_import.php — Multi-Site BEU Scraper, Topic Web/Drive Finder, Universal Site Extractor & Bulk Link Auto-Organizer
require_once __DIR__ . '/../common/config.php';
require_once __DIR__ . '/../common/beu_crawler.php';

if (($_GET['download'] ?? '') === 'json_backup') {
    if (!is_admin_logged_in()) {
        http_response_code(403);
        exit('Admin login required');
    }
    $dump = generate_beu_full_json_backup($db);
    header('Content-Type: application/json; charset=utf-8');
    header('Content-Disposition: attachment; filename="beu_bihar_db_backup_' . date('Y-m-d_Hi') . '.json"');
    echo json_encode($dump, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

require_once __DIR__ . '/common/header.php';
$af_cfg = get_autofetch_settings($db);

$success_msg = '';
$error_msg = '';
$warning_msgs = [];
$preview_items = [];
$search_sources_meta = [];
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
                $rc = reclassify_existing_library_items($db, true);
                $db->commit();
                $success_msg = "Audited, Renamed & Separated Library: {$rc['reclassified_organizers']} library files normalized, {$rc['reclassified_notes']} course notes updated, {$rc['duplicates_removed']} duplicates removed!";
            } elseif ($action === 'purge_clutter') {
                $active_tab = 'scraper';
                $pg = purge_auto_study_hub_clutter($db);
                $success_msg = "Purged Spam Clutter: removed {$pg['courses_removed']} auto-generated Study Hub courses and {$pg['notes_removed']} mismatched note links cleanly (Paid/Manual courses untouched!).";
            } elseif ($action === 'save_autofetch_cfg' || $action === 'run_autofetch_now') {
                $active_tab = 'autofetch';
                $srcs = $_POST['af_sources'] ?? ['beubihar_org', 'beubihar_in', 'github_pyq', 'github_syllabus', 'curated'];
                $clean_srcs = array_map(fn($s) => preg_replace('/[^a-z0-9_]/', '', (string)$s), (array)$srcs);
                save_bot_automation_config($db, [
                    'autofetch_enabled' => !empty($_POST['autofetch_enabled']) ? '1' : '0',
                    'autofetch_interval_mins' => (string)max(15, intval($_POST['autofetch_interval_mins'] ?? 60)),
                    'autofetch_sources' => implode(',', array_filter($clean_srcs)),
                    'autofetch_drive_folders' => trim((string)($_POST['autofetch_drive_folders'] ?? '')),
                    'autofetch_custom_sites' => trim((string)($_POST['autofetch_custom_sites'] ?? ''))
                ]);
                if ($action === 'run_autofetch_now') {
                    $run = run_beu_autofetch_cycle($db, true);
                    $success_msg = 'Auto-Fetch Engine Complete: ' . ($run['summary'] ?? 'Done!');
                } else {
                    $success_msg = 'Auto-Fetch & Storage Vault configuration saved!';
                }
                $af_cfg = get_autofetch_settings($db);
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
                    $c = classify_beu_resource($r['title'], $r['url'], $r['cats'] ?? '', 'AUTO', 0, 'auto', true);
                    $c['source'] = $r['source'] ?? 'BEU Source';
                    $classified[] = $c;
                }

                if ($mode === 'preview') {
                    $preview_items = $classified;
                    $success_msg = 'Scraped, renamed & auto-classified ' . count($classified) . ' real BEU resources! Review below or click Confirm & Import.';
                } else {
                    $db->beginTransaction();
                    $last_stats = auto_import_items_to_db($db, $classified, $sync_to_courses, $mark_free);
                    $db->commit();
                    $success_msg = "Auto-Scraper Imported: {$last_stats['imported_syllabus']} Syllabus, {$last_stats['imported_pyqs']} PYQs, {$last_stats['imported_organizers']} Organizers, {$last_stats['imported_notes']} Notes, {$last_stats['imported_books']} Books across {$last_stats['courses_created']} Auto-Courses ({$last_stats['paid_course_links']} attached to Paid Courses, {$last_stats['skipped_duplicates']} already synced).";
                }
            } elseif ($action === 'topic_search_scrape') {
                $active_tab = 'topic';
                $topic_q = trim($_POST['topic_query'] ?? '');
                $def_branch = trim($_POST['topic_branch'] ?? 'AUTO');
                $def_sem = intval($_POST['topic_sem'] ?? 0);
                $def_type = trim($_POST['topic_type'] ?? 'auto');
                $mode = $_POST['submit_mode'] ?? 'preview';

                if ($topic_q === '') {
                    $error_msg = 'Enter a subject or topic name (e.g., Thermodynamics, DSA, Surveying).';
                } else {
                    $res = search_web_beu_drive_resources($topic_q, 35);
                    $search_sources_meta = $res['sources'] ?? [];
                    $warning_msgs = $res['warnings'] ?? [];
                    $classified = [];
                    foreach (($res['items'] ?? []) as $it) {
                        $c = classify_beu_resource($it['title'], $it['url'], $it['cats'] ?? $topic_q, $def_branch, $def_sem, $def_type, true);
                        $c['source'] = $it['source'] ?? 'Web Search';
                        $classified[] = $c;
                    }
                    if (empty($classified)) {
                        $error_msg = 'No downloadable Drive/PDF links found for "' . htmlspecialchars($topic_q) . '". Try a broader subject keyword.';
                    } elseif ($mode === 'preview') {
                        $preview_items = $classified;
                        $success_msg = 'Found ' . count($classified) . ' free Drive/PDF resources for "' . htmlspecialchars($topic_q) . '"!';
                    } else {
                        $db->beginTransaction();
                        $last_stats = auto_import_items_to_db($db, $classified, $sync_to_courses, $mark_free);
                        $db->commit();
                        $success_msg = "Topic Scraper Saved ({$topic_q}): {$last_stats['imported_pyqs']} PYQs, {$last_stats['imported_organizers']} Organizers, {$last_stats['imported_notes']} Notes, {$last_stats['imported_books']} Books!";
                    }
                }
            } elseif ($action === 'universal_site_scrape') {
                $active_tab = 'site';
                $site_url = trim($_POST['site_target_url'] ?? '');
                $max_pages = max(1, min(10, intval($_POST['max_subpages'] ?? 4)));
                $def_branch = trim($_POST['site_branch'] ?? 'AUTO');
                $def_sem = intval($_POST['site_sem'] ?? 0);
                $def_type = trim($_POST['site_type'] ?? 'auto');
                $mode = $_POST['submit_mode'] ?? 'preview';

                if (!preg_match('~^https?://~i', $site_url)) {
                    $error_msg = 'Please enter a valid http:// or https:// website URL.';
                } else {
                    $raw = scrape_any_webpage_resources($site_url, $max_pages, true);
                    if (empty($raw)) {
                        $error_msg = 'No Google Drive files/folders or PDFs found on that webpage (check if site requires login or blocks bots).';
                    } else {
                        $classified = [];
                        foreach ($raw as $r) {
                            $c = classify_beu_resource($r['title'], $r['url'], $r['cats'] ?? '', $def_branch, $def_sem, $def_type, true);
                            $c['source'] = $r['source'] ?? parse_url($site_url, PHP_URL_HOST);
                            $classified[] = $c;
                        }
                        if ($mode === 'preview') {
                            $preview_items = $classified;
                            $success_msg = 'Extracted ' . count($classified) . ' Drive/PDF resources with exact names from ' . htmlspecialchars($site_url);
                        } else {
                            $db->beginTransaction();
                            $last_stats = auto_import_items_to_db($db, $classified, $sync_to_courses, $mark_free);
                            $db->commit();
                            $success_msg = "Site Extractor Imported: {$last_stats['imported_syllabus']} Syllabus, {$last_stats['imported_pyqs']} PYQs, {$last_stats['imported_organizers']} Organizers, {$last_stats['imported_notes']} Notes, {$last_stats['imported_books']} Books!";
                        }
                    }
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
                        $error_msg = 'No readable PDF/Video files found inside that Drive folder. Make sure folder sharing is set to "Anyone with the link can view".';
                    } else {
                        $classified = [];
                        foreach ($raw as $r) {
                            $c = classify_beu_resource($r['title'], $r['url'], $r['cats'] ?? '', $def_branch, $def_sem, $def_type, true);
                            $c['source'] = 'Google Drive Folder';
                            $classified[] = $c;
                        }
                        if ($mode === 'preview') {
                            $preview_items = $classified;
                            $success_msg = 'Scanned Drive Folder: found ' . count($classified) . ' file(s) & auto-classified cleanly!';
                        } else {
                            $db->beginTransaction();
                            $last_stats = auto_import_items_to_db($db, $classified, $sync_to_courses, $mark_free);
                            $db->commit();
                            $success_msg = "Drive Folder Auto-Organized: {$last_stats['imported_syllabus']} Syllabus, {$last_stats['imported_pyqs']} PYQs, {$last_stats['imported_organizers']} Organizers, {$last_stats['imported_notes']} Notes, {$last_stats['imported_books']} Books!";
                        }
                    }
                }
            } elseif ($action === 'bulk_paste_import') {
                $active_tab = 'drive';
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
                        $success_msg = "Bulk Auto-Organizer Saved: {$last_stats['imported_pyqs']} PYQs, {$last_stats['imported_organizers']} Organizers, {$last_stats['imported_notes']} Notes, {$last_stats['imported_books']} Books ({$last_stats['skipped_duplicates']} skipped duplicates)!";
                    }
                }
            } elseif ($action === 'commit_preview_json') {
                $decoded = json_decode((string)($_POST['preview_payload'] ?? ''), true);
                if (is_array($decoded) && !empty($decoded)) {
                    $db->beginTransaction();
                    $last_stats = auto_import_items_to_db($db, $decoded, $sync_to_courses, $mark_free);
                    $db->commit();
                    $success_msg = "Imported all previewed resources: {$last_stats['imported_syllabus']} Syllabus, {$last_stats['imported_pyqs']} PYQs, {$last_stats['imported_organizers']} Organizers, {$last_stats['imported_notes']} Notes, {$last_stats['imported_books']} Books ({$last_stats['paid_course_links']} attached to Paid Courses)!";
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

<div class="max-w-6xl mx-auto p-4 md:p-6 space-y-5 pb-20">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-black uppercase tracking-widest bg-indigo-100 text-indigo-700 mb-1">
                <i class="fas fa-robot mr-1"></i> Zero-Manual Automation Studio
            </span>
            <h1 class="text-xl font-black text-slate-900">BEU Smart Scraper, Topic Drive Finder &amp; Auto-Organizer</h1>
            <p class="text-xs text-slate-500">Scrape any website's Google Drive links, search open Drive/GitHub/Archive resources by topic (e.g. <em>Thermodynamics</em>), or rename &amp; separate your full library automatically.</p>
        </div>
        <div class="flex flex-wrap gap-2 shrink-0">
            <a href="auto_import.php?download=json_backup" class="px-3.5 py-2 bg-emerald-50 border border-emerald-200 text-emerald-700 rounded-xl text-xs font-black uppercase"><i class="fas fa-download mr-1"></i> Backup DB JSON</a>
            <a href="chat_control.php" class="px-3.5 py-2 bg-violet-50 border border-violet-200 text-violet-700 rounded-xl text-xs font-black uppercase"><i class="fas fa-comments mr-1"></i> Chat Controls</a>
            <a href="broadcast.php" class="px-3.5 py-2 bg-sky-50 border border-sky-200 text-sky-700 rounded-xl text-xs font-black uppercase"><i class="fab fa-telegram-plane mr-1"></i> Bot &amp; Broadcast</a>
            <a href="index.php" class="px-3.5 py-2 bg-slate-100 text-slate-600 rounded-xl text-xs font-bold uppercase"><i class="fas fa-arrow-left mr-1"></i> Dashboard</a>
        </div>
    </div>

    <!-- Live Inventory Strip -->
    <div class="grid grid-cols-3 gap-3">
        <div class="bg-white border border-slate-200 rounded-2xl p-3.5 shadow-sm flex items-center justify-between">
            <div><p class="text-[10px] font-black uppercase text-slate-400">PYQs &amp; Organizers</p><p class="text-lg font-black text-slate-900"><?php echo $org_count; ?></p></div>
            <i class="fas fa-file-invoice text-amber-500 text-xl"></i>
        </div>
        <div class="bg-white border border-slate-200 rounded-2xl p-3.5 shadow-sm flex items-center justify-between">
            <div><p class="text-[10px] font-black uppercase text-slate-400">Notes, Books &amp; Course PDFs</p><p class="text-lg font-black text-slate-900"><?php echo $note_count; ?></p></div>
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
    <?php foreach ($warning_msgs as $wm): ?>
        <div class="p-3 bg-amber-50 border border-amber-200 text-amber-900 text-[11px] font-bold rounded-xl"><i class="fas fa-info-circle mr-1"></i><?php echo htmlspecialchars($wm); ?></div>
    <?php endforeach; ?>

    <!-- Mode Switcher Tabs -->
    <div class="grid grid-cols-2 sm:grid-cols-5 gap-1.5 bg-slate-100 p-1.5 rounded-2xl">
        <button type="button" onclick="switchAutoTab('scraper')" id="tabbtn_scraper" class="py-2.5 px-3 rounded-xl text-[11px] font-black uppercase tracking-wider transition <?php echo $active_tab==='scraper' ? 'bg-white text-indigo-700 shadow-sm' : 'text-slate-600'; ?>">
            <i class="fas fa-spider mr-1"></i> BEU Scraper
        </button>
        <button type="button" onclick="switchAutoTab('autofetch')" id="tabbtn_autofetch" class="py-2.5 px-3 rounded-xl text-[11px] font-black uppercase tracking-wider transition <?php echo $active_tab==='autofetch' ? 'bg-white text-indigo-700 shadow-sm' : 'text-slate-600'; ?>">
            <i class="fas fa-sync-alt mr-1"></i> Auto-Fetch &amp; Vault
        </button>
        <button type="button" onclick="switchAutoTab('topic')" id="tabbtn_topic" class="py-2.5 px-3 rounded-xl text-[11px] font-black uppercase tracking-wider transition <?php echo $active_tab==='topic' ? 'bg-white text-indigo-700 shadow-sm' : 'text-slate-600'; ?>">
            <i class="fas fa-search mr-1"></i> Topic Finder
        </button>
        <button type="button" onclick="switchAutoTab('site')" id="tabbtn_site" class="py-2.5 px-3 rounded-xl text-[11px] font-black uppercase tracking-wider transition <?php echo $active_tab==='site' ? 'bg-white text-indigo-700 shadow-sm' : 'text-slate-600'; ?>">
            <i class="fas fa-globe mr-1"></i> Any-Site URL
        </button>
        <button type="button" onclick="switchAutoTab('drive')" id="tabbtn_drive" class="py-2.5 px-3 rounded-xl text-[11px] font-black uppercase tracking-wider transition <?php echo $active_tab==='drive' ? 'bg-white text-indigo-700 shadow-sm' : 'text-slate-600'; ?>">
            <i class="fab fa-google-drive mr-1"></i> Drive &amp; Bulk
        </button>
    </div>

    <!-- TAB 1: Multi-Site BEU Scraper & Library Renamer -->
    <div id="pane_scraper" class="space-y-4 <?php echo $active_tab==='scraper' ? '' : 'hidden'; ?>">
        <form method="POST" class="bg-white border border-slate-200 rounded-3xl p-6 shadow-sm space-y-4">
            <?php echo csrf_field(); ?>
            <input type="hidden" name="action" value="run_web_scraper">
            <input type="hidden" name="active_tab" value="scraper">
            <div>
                <h2 class="text-sm font-black uppercase tracking-wider text-slate-900">1-Click Multi-Site BEU/AKU Scraper</h2>
                <p class="text-xs text-slate-500 mt-1">Scrapes BEU &amp; AKU question papers, organizers &amp; notes, resolves real Google Drive filenames cleanly, and sorts into Syllabus / PYQ / Organizer / Notes / Books.</p>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-3 text-xs">
                <label class="flex items-start gap-2.5 p-3.5 rounded-2xl border border-slate-200 bg-slate-50 cursor-pointer">
                    <input type="checkbox" name="src_curated" value="1" checked class="mt-0.5 accent-indigo-600">
                    <div><p class="font-extrabold text-slate-800">Cleaned 140+ BEU/AKU Index</p><p class="text-[11px] text-slate-500">Resolved Drive filenames, fixed typos.</p></div>
                </label>
                <label class="flex items-start gap-2.5 p-3.5 rounded-2xl border border-slate-200 bg-slate-50 cursor-pointer">
                    <input type="checkbox" name="src_beubihar" value="1" checked class="mt-0.5 accent-indigo-600">
                    <div><p class="font-extrabold text-slate-800">beubihar.org.in Live Feed</p><p class="text-[11px] text-slate-500">Crawls latest BEU posts &amp; Drive PDFs.</p></div>
                </label>
                <label class="flex items-start gap-2.5 p-3.5 rounded-2xl border border-slate-200 bg-slate-50 cursor-pointer">
                    <input type="checkbox" name="src_github" value="1" checked class="mt-0.5 accent-indigo-600">
                    <div><p class="font-extrabold text-slate-800">GitHub BEU-PYQ-App</p><p class="text-[11px] text-slate-500">Sem 1–8 subject PYQ PDFs.</p></div>
                </label>
            </div>
            <div>
                <label class="block text-[10px] font-black uppercase text-slate-400 mb-1">Optional Custom Site or Drive Folder URL</label>
                <input type="url" name="custom_source_url" placeholder="https://www.akubihar.com/ or https://drive.google.com/drive/folders/..." class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2.5 text-xs">
            </div>
            <div class="flex flex-wrap items-center gap-4 text-xs text-slate-700">
                <label class="inline-flex items-center gap-2 font-bold"><input type="checkbox" name="sync_to_courses" value="1" checked class="accent-indigo-600"> Sync into matching Free &amp; Paid Courses</label>
                <label class="inline-flex items-center gap-2 font-bold"><input type="checkbox" name="mark_free" value="1" checked class="accent-indigo-600"> Mark as Free Preview</label>
            </div>
            <div class="flex flex-wrap gap-3">
                <button type="submit" name="submit_mode" value="import" class="px-5 py-3 bg-indigo-600 hover:bg-indigo-700 text-white rounded-xl text-xs font-black uppercase tracking-wider shadow-sm"><i class="fas fa-magic mr-1.5"></i> Scrape &amp; Auto-Upload All</button>
                <button type="submit" name="submit_mode" value="preview" class="px-5 py-3 bg-slate-100 hover:bg-slate-200 text-slate-800 rounded-xl text-xs font-black uppercase tracking-wider"><i class="fas fa-eye mr-1.5"></i> Preview First</button>
            </div>
        </form>

        <form method="POST" class="bg-amber-50 border border-amber-200 rounded-2xl p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <?php echo csrf_field(); ?>
            <input type="hidden" name="action" value="reclassify_library">
            <div class="text-xs">
                <strong class="text-amber-900 font-black uppercase">1-Click Audit, Rename Messy Titles &amp; Separate All DB Records</strong>
                <p class="text-amber-800 mt-0.5">Resolves generic titles via Google Drive, removes duplicates, separates <strong>Syllabus / PYQ / Organizer / Handwritten Notes / Books</strong>, and syncs to Paid Courses.</p>
            </div>
            <button type="submit" class="px-4 py-2.5 bg-amber-600 hover:bg-amber-700 text-white rounded-xl text-xs font-black uppercase shrink-0">Clean &amp; Re-Organize DB</button>
        </form>

        <form method="POST" class="bg-rose-50 border border-rose-200 rounded-2xl p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <?php echo csrf_field(); ?>
            <input type="hidden" name="action" value="purge_clutter">
            <div class="text-xs">
                <strong class="text-rose-900 font-black uppercase">Purge Duplicate Auto-Created "Study Hub" Course Spam</strong>
                <p class="text-rose-800 mt-0.5">Removes auto-spam free Study Hub cards from Courses Catalog &amp; cleans mixed PYQ rows out of Course Notes. Paid/Manual Courses stay 100% safe.</p>
            </div>
            <button type="submit" class="px-4 py-2.5 bg-rose-600 hover:bg-rose-700 text-white rounded-xl text-xs font-black uppercase shrink-0"><i class="fas fa-trash-alt mr-1"></i> Clean Clutter</button>
        </form>
    </div>

    <!-- TAB 5: Continuous Auto-Fetch & Google Drive Vault Storage -->
    <?php
    $en_srcs = explode(',', $af_cfg['autofetch_sources']);
    $af_cron_url = 'https://' . ($_SERVER['HTTP_HOST'] ?? 'beu-bihar-app.vercel.app') . '/api/cron_autofetch.php?secret=' . urlencode(get_bot_automation_config($db)['cron_secret']) . '&force=1';
    ?>
    <div id="pane_autofetch" class="space-y-4 <?php echo $active_tab==='autofetch' ? '' : 'hidden'; ?>">
        <form method="POST" class="bg-white border border-slate-200 rounded-3xl p-6 shadow-sm space-y-4">
            <?php echo csrf_field(); ?>
            <input type="hidden" name="active_tab" value="autofetch">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h2 class="text-sm font-black uppercase tracking-wider text-slate-900">Always-Fresh Multi-Site Auto-Fetch &amp; Drive Vault</h2>
                    <p class="text-xs text-slate-500 mt-0.5">Automatically crawls BEU sites &amp; your Google Drive backup folders, deduplicates, and organizes PDFs strictly by Branch &times; Semester.</p>
                </div>
                <span class="px-3 py-1 rounded-full bg-emerald-50 border border-emerald-200 text-emerald-700 text-[11px] font-black">Last: <?php echo htmlspecialchars($af_cfg['last_autofetch_summary']); ?></span>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
                <label class="flex items-center gap-2.5 p-3 rounded-2xl bg-slate-50 border border-slate-200 font-bold cursor-pointer">
                    <input type="checkbox" name="autofetch_enabled" value="1" <?php echo $af_cfg['autofetch_enabled'] === '1' ? 'checked' : ''; ?> class="accent-indigo-600">
                    Enable Silent Background Auto-Refresh
                </label>
                <div class="p-3 rounded-2xl bg-slate-50 border border-slate-200 flex items-center justify-between gap-2">
                    <span class="font-bold text-slate-700">Refresh Interval (Minutes):</span>
                    <input type="number" name="autofetch_interval_mins" min="15" max="1440" value="<?php echo intval($af_cfg['autofetch_interval_mins']); ?>" class="w-24 bg-white border border-slate-300 rounded-lg px-2.5 py-1 text-xs font-black">
                </div>
            </div>

            <div>
                <label class="block text-[10px] font-black uppercase text-slate-500 mb-2">Active BEU Crawler Sources</label>
                <div class="grid grid-cols-2 sm:grid-cols-5 gap-2 text-xs">
                    <?php
                    $all_src_opts = [
                        'beubihar_org' => 'beubihar.org.in',
                        'beubihar_in' => 'beubihar.in (WP)',
                        'github_pyq' => 'BEU-PYQ-App',
                        'github_syllabus' => '34-Branch Syllabus',
                        'curated' => 'BEU/AKU Curated'
                    ];
                    foreach ($all_src_opts as $sk => $sl): ?>
                        <label class="flex items-center gap-2 p-2.5 rounded-xl border border-slate-200 bg-slate-50 font-bold cursor-pointer">
                            <input type="checkbox" name="af_sources[]" value="<?php echo $sk; ?>" <?php echo in_array($sk, $en_srcs, true) ? 'checked' : ''; ?> class="accent-indigo-600">
                            <span><?php echo htmlspecialchars($sl); ?></span>
                        </label>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-[10px] font-black uppercase text-slate-500 mb-1">Google Drive Storage Folders (1 per line — optionally <code>BRANCH|SEM|URL</code>)</label>
                    <textarea name="autofetch_drive_folders" rows="4" placeholder="CSE|3|https://drive.google.com/drive/folders/YOUR_FOLDER_ID&#10;https://drive.google.com/drive/folders/MASTER_VAULT_ID" class="w-full bg-slate-50 border border-slate-200 rounded-xl p-3 text-xs font-mono"><?php echo htmlspecialchars($af_cfg['autofetch_drive_folders']); ?></textarea>
                </div>
                <div>
                    <label class="block text-[10px] font-black uppercase text-slate-500 mb-1">Additional Custom BEU Websites to Crawl (1 URL per line)</label>
                    <textarea name="autofetch_custom_sites" rows="4" placeholder="https://www.beuzone.in/&#10;https://www.akubihar.com/" class="w-full bg-slate-50 border border-slate-200 rounded-xl p-3 text-xs font-mono"><?php echo htmlspecialchars($af_cfg['autofetch_custom_sites']); ?></textarea>
                </div>
            </div>

            <div class="p-3 rounded-2xl bg-indigo-50 border border-indigo-200 text-xs space-y-1">
                <p class="font-black text-indigo-900">100% Free Automated Cron URL (for cron-job.org every 1–6 hours):</p>
                <input type="text" readonly value="<?php echo htmlspecialchars($af_cron_url); ?>" onclick="this.select()" class="w-full bg-white border border-indigo-200 rounded-lg px-2.5 py-1.5 text-[11px] font-mono text-indigo-800">
            </div>

            <div class="flex flex-wrap gap-3">
                <button type="submit" name="action" value="save_autofetch_cfg" class="px-5 py-2.5 bg-slate-900 hover:bg-slate-800 text-white rounded-xl text-xs font-black uppercase">Save Vault Settings</button>
                <button type="submit" name="action" value="run_autofetch_now" class="px-5 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl text-xs font-black uppercase"><i class="fas fa-sync-alt mr-1.5"></i> Run Auto-Fetch Now</button>
            </div>
        </form>
    </div>

    <!-- TAB 2: Topic / Keyword Global Drive & PDF Finder -->
    <form method="POST" id="pane_topic" class="bg-white border border-slate-200 rounded-3xl p-6 shadow-sm space-y-4 <?php echo $active_tab==='topic' ? '' : 'hidden'; ?>">
        <?php echo csrf_field(); ?>
        <input type="hidden" name="action" value="topic_search_scrape">
        <input type="hidden" name="active_tab" value="topic">
        <div>
            <h2 class="text-sm font-black uppercase tracking-wider text-slate-900">Topic / Subject Free Resource &amp; Google Drive Finder</h2>
            <p class="text-xs text-slate-500 mt-1">Enter any subject or topic (e.g. <strong>Thermodynamics</strong>, <strong>Data Structures</strong>, <strong>Strength of Materials</strong>, <strong>B.S. Grewal</strong>) to search across public Google Drive shares, GitHub Notes repos, Internet Archive free PDFs &amp; BEU archives in one shot!</p>
        </div>
        <div class="grid grid-cols-1 md:grid-cols-12 gap-3">
            <div class="md:col-span-6">
                <label class="block text-[10px] font-black uppercase text-slate-400 mb-1">Subject / Topic / Book Name *</label>
                <input type="text" name="topic_query" required value="<?php echo htmlspecialchars($_POST['topic_query'] ?? ''); ?>" placeholder="e.g. Thermodynamics, DSA BEU, Engineering Mechanics" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2.5 text-xs font-semibold">
            </div>
            <div class="md:col-span-2">
                <label class="block text-[10px] font-black uppercase text-slate-400 mb-1">Branch</label>
                <select name="topic_branch" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2.5 text-xs font-bold">
                    <option value="AUTO">AUTO</option><option value="CSE">CSE</option><option value="CE">CE</option><option value="ME">ME</option><option value="EE">EE</option><option value="ECE">ECE</option><option value="AI/ML">AI/ML</option>
                </select>
            </div>
            <div class="md:col-span-2">
                <label class="block text-[10px] font-black uppercase text-slate-400 mb-1">Semester</label>
                <select name="topic_sem" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2.5 text-xs font-bold">
                    <option value="0">AUTO</option><?php for($s=1;$s<=8;$s++): ?><option value="<?php echo $s; ?>">Sem <?php echo $s; ?></option><?php endfor; ?>
                </select>
            </div>
            <div class="md:col-span-2">
                <label class="block text-[10px] font-black uppercase text-slate-400 mb-1">Category</label>
                <select name="topic_type" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2.5 text-xs font-bold">
                    <option value="auto">AUTO</option><option value="notes">Notes</option><option value="book">Book</option><option value="pyq">PYQ</option><option value="organizer">Organizer</option><option value="syllabus">Syllabus</option>
                </select>
            </div>
        </div>
        <div class="flex flex-wrap items-center gap-4 text-xs text-slate-700">
            <label class="inline-flex items-center gap-2 font-bold"><input type="checkbox" name="sync_to_courses" value="1" checked class="accent-indigo-600"> Attach to matching Branch/Sem &amp; Paid Courses</label>
            <label class="inline-flex items-center gap-2 font-bold"><input type="checkbox" name="mark_free" value="1" checked class="accent-indigo-600"> Free Preview</label>
        </div>
        <div class="flex flex-wrap gap-3">
            <button type="submit" name="submit_mode" value="preview" class="px-5 py-3 bg-indigo-600 hover:bg-indigo-700 text-white rounded-xl text-xs font-black uppercase tracking-wider shadow-sm"><i class="fas fa-search mr-1.5"></i> Search &amp; Preview Resources</button>
            <button type="submit" name="submit_mode" value="import" class="px-5 py-3 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl text-xs font-black uppercase tracking-wider shadow-sm"><i class="fas fa-cloud-download-alt mr-1.5"></i> Search &amp; Auto-Import All</button>
        </div>
        <?php if (!empty($search_sources_meta)): ?>
            <div class="flex flex-wrap gap-2 pt-2 text-[11px] font-bold">
                <?php foreach ($search_sources_meta as $sn => $sc): ?>
                    <span class="px-3 py-1 rounded-full bg-indigo-50 text-indigo-700 border border-indigo-200"><?php echo htmlspecialchars($sn); ?>: <?php echo (int)$sc; ?></span>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </form>

    <!-- TAB 3: Universal Any-Site Google Drive / PDF Extractor -->
    <form method="POST" id="pane_site" class="bg-white border border-slate-200 rounded-3xl p-6 shadow-sm space-y-4 <?php echo $active_tab==='site' ? '' : 'hidden'; ?>">
        <?php echo csrf_field(); ?>
        <input type="hidden" name="action" value="universal_site_scrape">
        <input type="hidden" name="active_tab" value="site">
        <div>
            <h2 class="text-sm font-black uppercase tracking-wider text-slate-900">Universal Website Google Drive &amp; PDF Extractor</h2>
            <p class="text-xs text-slate-500 mt-1">Paste ANY website URL (Blogger, WordPress, GitHub Pages, College Portal). Crawls the page &amp; sub-pages, extracts every shared Google Drive File/Folder &amp; PDF along with its exact name!</p>
        </div>
        <div class="grid grid-cols-1 md:grid-cols-12 gap-3">
            <div class="md:col-span-9">
                <label class="block text-[10px] font-black uppercase text-slate-400 mb-1">Target Website URL *</label>
                <input type="url" name="site_target_url" required value="<?php echo htmlspecialchars($_POST['site_target_url'] ?? ''); ?>" placeholder="https://www.akubihar.com/ or https://example-notes-site.com/cse-notes" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2.5 text-xs font-mono">
            </div>
            <div class="md:col-span-3">
                <label class="block text-[10px] font-black uppercase text-slate-400 mb-1">Sub-Pages Depth</label>
                <select name="max_subpages" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2.5 text-xs font-bold">
                    <option value="1">1 Page Only (Fast)</option>
                    <option value="4" selected>Up to 4 Linked Pages</option>
                    <option value="8">Up to 8 Linked Pages</option>
                </select>
            </div>
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
            <select name="site_branch" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2.5 text-xs font-bold"><option value="AUTO">AUTO Branch</option><option value="CSE">CSE</option><option value="CE">CE</option><option value="ME">ME</option><option value="EE">EE</option><option value="ECE">ECE</option><option value="AI/ML">AI/ML</option></select>
            <select name="site_sem" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2.5 text-xs font-bold"><option value="0">AUTO Semester</option><?php for($s=1;$s<=8;$s++): ?><option value="<?php echo $s; ?>">Sem <?php echo $s; ?></option><?php endfor; ?></select>
            <select name="site_type" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2.5 text-xs font-bold"><option value="auto">AUTO Category</option><option value="notes">Notes</option><option value="pyq">PYQ</option><option value="organizer">Organizer</option><option value="book">Book</option><option value="syllabus">Syllabus</option></select>
        </div>
        <div class="flex flex-wrap items-center gap-4 text-xs text-slate-700">
            <label class="inline-flex items-center gap-2 font-bold"><input type="checkbox" name="sync_to_courses" value="1" checked class="accent-indigo-600"> Sync into Branch/Sem &amp; Paid Courses</label>
            <label class="inline-flex items-center gap-2 font-bold"><input type="checkbox" name="mark_free" value="1" checked class="accent-indigo-600"> Free Preview</label>
        </div>
        <div class="flex flex-wrap gap-3">
            <button type="submit" name="submit_mode" value="preview" class="px-5 py-3 bg-indigo-600 hover:bg-indigo-700 text-white rounded-xl text-xs font-black uppercase tracking-wider shadow-sm"><i class="fas fa-eye mr-1.5"></i> Extract &amp; Preview Links</button>
            <button type="submit" name="submit_mode" value="import" class="px-5 py-3 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl text-xs font-black uppercase tracking-wider shadow-sm"><i class="fas fa-magic mr-1.5"></i> Extract &amp; Auto-Import All</button>
        </div>
    </form>

    <!-- TAB 4: Google Drive Folder & Bulk Paster -->
    <div id="pane_drive" class="space-y-4 <?php echo $active_tab==='drive' ? '' : 'hidden'; ?>">
        <form method="POST" class="bg-white border border-slate-200 rounded-3xl p-6 shadow-sm space-y-4">
            <?php echo csrf_field(); ?>
            <input type="hidden" name="action" value="import_drive_folder">
            <input type="hidden" name="active_tab" value="drive">
            <div>
                <h2 class="text-sm font-black uppercase tracking-wider text-slate-900">Google Drive Folder Auto-Sync</h2>
                <p class="text-xs text-slate-500 mt-1">Paste a shared Google Drive folder URL (Anyone with the link can view). Scans files &amp; nested Branch/Sem subfolders automatically.</p>
            </div>
            <input type="text" name="drive_folder_url" required placeholder="https://drive.google.com/drive/folders/..." class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-3 text-xs font-mono">
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <select name="folder_branch" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2.5 text-xs font-bold"><option value="AUTO">AUTO Branch</option><option value="CSE">CSE</option><option value="CE">CE</option><option value="ME">ME</option><option value="EE">EE</option><option value="ECE">ECE</option><option value="AI/ML">AI/ML</option></select>
                <select name="folder_sem" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2.5 text-xs font-bold"><option value="0">AUTO Semester</option><?php for($s=1;$s<=8;$s++): ?><option value="<?php echo $s; ?>">Sem <?php echo $s; ?></option><?php endfor; ?></select>
                <select name="folder_type" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2.5 text-xs font-bold"><option value="auto">AUTO Category</option><option value="notes">Handwritten Notes</option><option value="pyq">PYQ Papers</option><option value="organizer">Solved Organizers</option><option value="book">Books</option><option value="syllabus">Syllabus</option></select>
            </div>
            <div class="flex flex-wrap items-center gap-4 text-xs text-slate-700">
                <label class="inline-flex items-center gap-2 font-bold"><input type="checkbox" name="sync_to_courses" value="1" checked class="accent-indigo-600"> Sync to Courses</label>
                <label class="inline-flex items-center gap-2 font-bold"><input type="checkbox" name="mark_free" value="1" checked class="accent-indigo-600"> Free Preview</label>
            </div>
            <div class="flex flex-wrap gap-3">
                <button type="submit" name="submit_mode" value="import" class="px-5 py-3 bg-emerald-600 text-white rounded-xl text-xs font-black uppercase">Scan Folder &amp; Import</button>
                <button type="submit" name="submit_mode" value="preview" class="px-5 py-3 bg-slate-100 text-slate-800 rounded-xl text-xs font-black uppercase">Preview Folder</button>
            </div>
        </form>

        <form method="POST" class="bg-white border border-slate-200 rounded-3xl p-6 shadow-sm space-y-4">
            <?php echo csrf_field(); ?>
            <input type="hidden" name="action" value="bulk_paste_import">
            <input type="hidden" name="active_tab" value="drive">
            <div>
                <h2 class="text-sm font-black uppercase tracking-wider text-slate-900">Bulk Links Smart Sorter (10–500 Links)</h2>
                <p class="text-xs text-slate-500 mt-1">Paste bare URLs, <code class="bg-slate-100 px-1 rounded">Title | URL</code>, or <code class="bg-slate-100 px-1 rounded">CSE | 3 | Title | URL</code>.</p>
            </div>
            <textarea name="bulk_links_text" rows="6" placeholder="Thermodynamics Handwritten Notes ME Sem 3 | https://drive.google.com/file/d/...&#10;https://drive.google.com/file/d/..." class="w-full bg-slate-50 border border-slate-200 rounded-2xl p-3.5 text-xs font-mono"></textarea>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <select name="bulk_branch" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2.5 text-xs font-bold"><option value="AUTO">AUTO Branch</option><option value="CSE">CSE</option><option value="CE">CE</option><option value="ME">ME</option><option value="EE">EE</option><option value="ECE">ECE</option><option value="AI/ML">AI/ML</option></select>
                <select name="bulk_sem" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2.5 text-xs font-bold"><option value="0">AUTO Semester</option><?php for($s=1;$s<=8;$s++): ?><option value="<?php echo $s; ?>">Sem <?php echo $s; ?></option><?php endfor; ?></select>
                <select name="bulk_type" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2.5 text-xs font-bold"><option value="auto">AUTO Category</option><option value="notes">Notes</option><option value="pyq">PYQ</option><option value="organizer">Organizer</option><option value="book">Book</option><option value="syllabus">Syllabus</option><option value="video">Video</option></select>
            </div>
            <div class="flex flex-wrap items-center gap-4 text-xs text-slate-700">
                <label class="inline-flex items-center gap-2 font-bold"><input type="checkbox" name="sync_to_courses" value="1" checked class="accent-indigo-600"> Sync to Courses</label>
                <label class="inline-flex items-center gap-2 font-bold"><input type="checkbox" name="mark_free" value="1" checked class="accent-indigo-600"> Free Preview</label>
            </div>
            <div class="flex flex-wrap gap-3">
                <button type="submit" name="submit_mode" value="import" class="px-5 py-3 bg-indigo-600 text-white rounded-xl text-xs font-black uppercase">Auto-Classify &amp; Import</button>
                <button type="submit" name="submit_mode" value="preview" class="px-5 py-3 bg-slate-100 text-slate-800 rounded-xl text-xs font-black uppercase">Preview First</button>
            </div>
        </form>
    </div>

    <?php if (!empty($preview_items)): ?>
        <div class="bg-white border border-indigo-200 rounded-3xl p-5 shadow-sm space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div>
                    <h3 class="text-sm font-black text-slate-900">Preview: <?php echo count($preview_items); ?> Cleaned &amp; Classified Resources</h3>
                    <p class="text-xs text-slate-500">Clean titles, detected Branch, Semester &amp; strictly separated Bucket ready to save.</p>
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
                            <th class="p-3">Category</th>
                            <th class="p-3">Cleaned Title</th>
                            <th class="p-3">Source</th>
                            <th class="p-3">Link</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <?php foreach (array_slice($preview_items, 0, 200) as $pi): ?>
                            <tr class="hover:bg-slate-50/70">
                                <td class="p-3 font-black text-indigo-700"><?php echo htmlspecialchars($pi['branch']); ?></td>
                                <td class="p-3 font-bold">Sem <?php echo (int)$pi['semester']; ?></td>
                                <td class="p-3"><span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold uppercase bg-sky-100 text-sky-800"><?php echo htmlspecialchars($pi['type']); ?></span></td>
                                <td class="p-3 font-bold text-slate-800"><?php echo htmlspecialchars($pi['title']); ?></td>
                                <td class="p-3 text-slate-500"><?php echo htmlspecialchars($pi['source'] ?? 'Scraper'); ?></td>
                                <td class="p-3"><a href="<?php echo htmlspecialchars($pi['url']); ?>" target="_blank" class="text-indigo-600 underline">Open</a></td>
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
    ['scraper', 'autofetch', 'topic', 'site', 'drive'].forEach(t => {
        document.getElementById('pane_' + t).classList.toggle('hidden', t !== tab);
        const btn = document.getElementById('tabbtn_' + t);
        if (t === tab) {
            btn.className = 'py-2.5 px-3 rounded-xl text-[11px] font-black uppercase tracking-wider transition bg-white text-indigo-700 shadow-sm';
        } else {
            btn.className = 'py-2.5 px-3 rounded-xl text-[11px] font-black uppercase tracking-wider transition text-slate-600';
        }
    });
}
</script>
<?php require_once __DIR__ . '/common/bottom.php'; ?>
