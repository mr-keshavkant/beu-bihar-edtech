<?php
// /admin/auto_import.php — 3-Mode BEU Smart Automation Studio:
// 1) Auto BEU & Web Crawler (Sites + BEU Keyword Finder + Schedule + Clean DB)
// 2) Google Drive Folder & Permanent Vault Sync
// 3) Multi-Link Smart Bulk Importer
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
$active_tab = $_POST['active_tab'] ?? ($_GET['tab'] ?? 'web');
if (!in_array($active_tab, ['web', 'drive', 'multi'], true)) $active_tab = 'web';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $error_msg = 'Security token expired. Please refresh and try again.';
    } else {
        $action = $_POST['action'] ?? '';
        $sync_to_courses = !empty($_POST['sync_to_courses']);
        $mark_free = !empty($_POST['mark_free']);

        try {
            if ($action === 'reclassify_library') {
                $active_tab = 'web';
                $db->beginTransaction();
                $rc = reclassify_existing_library_items($db, true);
                $db->commit();
                $success_msg = "Re-Classified & Normalized DB: {$rc['reclassified_organizers']} library records updated cleanly into exact BEU Branches/Semesters/Categories, {$rc['duplicates_removed']} duplicates/non-BEU rows removed!";
            } elseif ($action === 'purge_clutter') {
                $active_tab = 'web';
                $pg = purge_auto_study_hub_clutter($db);
                $success_msg = "Purged Spam Clutter: removed {$pg['courses_removed']} auto-generated Study Hub courses and {$pg['notes_removed']} mismatched note links (Paid/Manual courses untouched!).";
            } elseif ($action === 'audit_links') {
                $active_tab = 'web';
                $au = audit_broken_links_in_db($db, true);
                $success_msg = "Broken Link Audit Complete: scanned {$au['checked']} links, found & cleanly removed {$au['removed']} broken/dead/invalid records!";
            } elseif ($action === 'add_watchlist_site') {
                $active_tab = 'web';
                $new_u = trim((string)($_POST['watchlist_new_url'] ?? ''));
                if (preg_match('/^https?:\/\//i', $new_u)) {
                    $cur = array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', $af_cfg['autofetch_custom_sites']))));
                    if (!in_array($new_u, $cur, true)) $cur[] = $new_u;
                    save_bot_automation_config($db, ['autofetch_custom_sites' => implode("\n", $cur)]);
                    $af_cfg = get_autofetch_settings($db);
                    $success_msg = "Saved '$new_u' to default auto-crawler watchlist!";
                } else {
                    $error_msg = 'Enter a valid http:// or https:// website URL.';
                }
            } elseif ($action === 'remove_watchlist_site') {
                $active_tab = 'web';
                $rem_u = trim((string)($_POST['rem_url'] ?? ''));
                $cur = array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', $af_cfg['autofetch_custom_sites'])), fn($x) => $x !== '' && $x !== $rem_u));
                save_bot_automation_config($db, ['autofetch_custom_sites' => implode("\n", $cur)]);
                $af_cfg = get_autofetch_settings($db);
                $success_msg = "Removed '$rem_u' from watchlist.";
            } elseif ($action === 'web_crawl_run' || $action === 'save_autofetch_cfg') {
                $active_tab = 'web';
                $srcs = $_POST['af_sources'] ?? ['beubihar_org', 'beubihar_in', 'github_pyq', 'github_syllabus', 'curated'];
                $clean_srcs = array_map(fn($s) => preg_replace('/[^a-z0-9_]/', '', (string)$s), (array)$srcs);
                save_bot_automation_config($db, [
                    'autofetch_enabled' => !empty($_POST['autofetch_enabled']) ? '1' : '0',
                    'autofetch_interval_mins' => (string)max(15, intval($_POST['autofetch_interval_mins'] ?? 60)),
                    'autofetch_sources' => implode(',', array_filter($clean_srcs)),
                    'autofetch_custom_sites' => trim((string)($_POST['autofetch_custom_sites'] ?? ''))
                ]);
                $af_cfg = get_autofetch_settings($db);

                if ($action === 'save_autofetch_cfg') {
                    $success_msg = 'BEU Auto-Crawler settings & custom websites saved!';
                } else {
                    $keyword = trim((string)($_POST['beu_keyword'] ?? ''));
                    $extra_url = trim((string)($_POST['extra_site_url'] ?? ''));
                    $mode = $_POST['submit_mode'] ?? 'import';

                    if ($mode === 'preview' || $keyword !== '' || $extra_url !== '') {
                        $classified = [];
                        $seen = [];
                        $add_cls = function(array $raw_list, string $src_lbl = 'Web Crawler') use (&$classified, &$seen) {
                            foreach ($raw_list as $r) {
                                $u = trim((string)($r['url'] ?? ''));
                                if ($u === '' || isset($seen[$u])) continue;
                                $seen[$u] = true;
                                $c = classify_beu_resource($r['title'] ?? '', $u, $r['cats'] ?? '', 'AUTO', 0, 'auto', true);
                                $c['source'] = $r['source'] ?? $src_lbl;
                                $classified[] = $c;
                            }
                        };

                        if ($keyword !== '') {
                            $tr = search_web_beu_drive_resources($keyword, 35);
                            $warning_msgs = $tr['warnings'] ?? [];
                            $add_cls($tr['items'] ?? [], 'BEU Keyword Search');
                        }
                        if ($extra_url !== '') {
                            $add_cls(scrape_any_webpage_resources($extra_url, 3, true), parse_url($extra_url, PHP_URL_HOST) ?: 'Site Crawl');
                        }
                        if ($keyword === '' && $extra_url === '') {
                            // Full BEU portals crawl for preview
                            if (in_array('curated', $clean_srcs, true) && function_exists('get_beu_curated_pyq_catalog')) $add_cls(get_beu_curated_pyq_catalog(), 'BEU Curated');
                            if (in_array('beubihar_org', $clean_srcs, true)) $add_cls(scrape_blogger_json_feed('https://www.beubihar.org.in', 3), 'beubihar.org.in');
                            if (in_array('beubihar_in', $clean_srcs, true)) $add_cls(scrape_beubihar_in(), 'beubihar.in');
                            if (in_array('github_pyq', $clean_srcs, true)) $add_cls(scrape_github_beu_pyq_app(), 'BEU-PYQ-App');
                            if (in_array('github_syllabus', $clean_srcs, true)) $add_cls(scrape_github_beu_syllabus_app(), 'BEU-Syllabus-App');
                        }

                        if ($mode === 'preview') {
                            $preview_items = $classified;
                            $success_msg = 'Crawled & auto-classified ' . count($classified) . ' BEU resource(s)! Review table below or click Confirm & Import.';
                        } else {
                            $db->beginTransaction();
                            $st = auto_import_items_to_db($db, $classified, $sync_to_courses, $mark_free);
                            $db->commit();
                            $success_msg = "Web Crawler Imported: {$st['imported_syllabus']} Syllabus, {$st['imported_pyqs']} PYQ, {$st['imported_organizers']} Organizers, {$st['imported_notes']} Notes, {$st['imported_books']} Books ({$st['skipped_duplicates']} existing).";
                        }
                    } else {
                        $run = run_beu_autofetch_cycle($db, true);
                        $af_cfg = get_autofetch_settings($db);
                        $success_msg = 'Full BEU Auto-Crawler Sync Complete: ' . ($run['summary'] ?? 'Done!');
                    }
                }
            } elseif ($action === 'import_drive_folder' || $action === 'save_drive_vault') {
                $active_tab = 'drive';
                if ($action === 'save_drive_vault') {
                    save_bot_automation_config($db, [
                        'autofetch_drive_folders' => trim((string)($_POST['autofetch_drive_folders'] ?? ''))
                    ]);
                    $af_cfg = get_autofetch_settings($db);
                    $success_msg = 'Permanent Google Drive Backup Vault folders saved! Background auto-sync will monitor them automatically.';
                } else {
                    $folder_url = trim((string)($_POST['drive_folder_url'] ?? ''));
                    $def_branch = trim((string)($_POST['folder_branch'] ?? 'AUTO'));
                    $def_sem = intval($_POST['folder_sem'] ?? 0);
                    $def_type = trim((string)($_POST['folder_type'] ?? 'auto'));
                    $mode = $_POST['submit_mode'] ?? 'import';

                    if ($folder_url === '') {
                        $error_msg = 'Paste a Google Drive Folder URL or ID first.';
                    } else {
                        $raw = scrape_google_drive_folder($folder_url, 2);
                        if (empty($raw)) {
                            $error_msg = 'No readable PDF/Video files found inside that Drive folder. Ensure sharing is set to "Anyone with the link can view".';
                        } else {
                            $classified = [];
                            foreach ($raw as $r) {
                                $c = classify_beu_resource($r['title'], $r['url'], $r['cats'] ?? '', $def_branch, $def_sem, $def_type, true);
                                $c['source'] = 'Google Drive Folder';
                                $classified[] = $c;
                            }
                            if ($mode === 'preview') {
                                $preview_items = $classified;
                                $success_msg = 'Scanned Drive Folder recursively: found ' . count($classified) . ' file(s) cleanly classified!';
                            } else {
                                $db->beginTransaction();
                                $st = auto_import_items_to_db($db, $classified, $sync_to_courses, $mark_free);
                                $db->commit();
                                $success_msg = "Drive Folder Imported: {$st['imported_syllabus']} Syllabus, {$st['imported_pyqs']} PYQs, {$st['imported_organizers']} Organizers, {$st['imported_notes']} Notes, {$st['imported_books']} Books ({$st['skipped_duplicates']} existing)!";
                            }
                        }
                    }
                }
            } elseif ($action === 'bulk_paste_import') {
                $active_tab = 'multi';
                $bulk_raw = trim((string)($_POST['bulk_links_text'] ?? ''));
                $def_branch = trim((string)($_POST['bulk_branch'] ?? 'AUTO'));
                $def_sem = intval($_POST['bulk_sem'] ?? 0);
                $def_type = trim((string)($_POST['bulk_type'] ?? 'auto'));
                $mode = $_POST['submit_mode'] ?? 'import';

                if ($bulk_raw === '') {
                    $error_msg = 'Paste one or more Drive/PDF/YouTube links first.';
                } else {
                    $classified = parse_bulk_links_input($bulk_raw, $def_branch, $def_sem, $def_type, true);
                    if (empty($classified)) {
                        $error_msg = 'No valid URLs detected in your pasted links.';
                    } elseif ($mode === 'preview') {
                        $preview_items = $classified;
                        $success_msg = 'Parsed & Classified ' . count($classified) . ' multi-link entries cleanly!';
                    } else {
                        $db->beginTransaction();
                        $st = auto_import_items_to_db($db, $classified, $sync_to_courses, $mark_free);
                        $db->commit();
                        $success_msg = "Multi-Link Import Done: {$st['imported_syllabus']} Syllabus, {$st['imported_pyqs']} PYQs, {$st['imported_organizers']} Organizers, {$st['imported_notes']} Notes, {$st['imported_books']} Books ({$st['skipped_duplicates']} existing)!";
                    }
                }
            } elseif ($action === 'commit_preview_json') {
                $decoded = json_decode((string)($_POST['preview_payload'] ?? ''), true);
                if (is_array($decoded) && !empty($decoded)) {
                    $db->beginTransaction();
                    $st = auto_import_items_to_db($db, $decoded, $sync_to_courses, $mark_free);
                    $db->commit();
                    $success_msg = "Imported all previewed resources: {$st['imported_syllabus']} Syllabus, {$st['imported_pyqs']} PYQs, {$st['imported_organizers']} Organizers, {$st['imported_notes']} Notes, {$st['imported_books']} Books ({$st['skipped_duplicates']} existing)!";
                } else {
                    $error_msg = 'Nothing to import.';
                }
            }
        } catch (Exception $e) {
            if ($db->inTransaction()) $db->rollBack();
            error_log('Auto importer error: ' . $e->getMessage());
            $error_msg = 'Import error: ' . $e->getMessage();
        }
    }
}

$cat_counts = ['syllabus' => 0, 'pyq' => 0, 'organizer' => 0, 'notes' => 0, 'book' => 0];
try {
    foreach ($db->query("SELECT doc_category, COUNT(*) as c FROM organizers_db GROUP BY doc_category")->fetchAll() as $cr) {
        $cat_counts[$cr['doc_category']] = (int)$cr['c'];
    }
} catch (Exception $e) {}
$en_srcs = explode(',', $af_cfg['autofetch_sources']);
$af_cron_url = 'https://' . ($_SERVER['HTTP_HOST'] ?? 'beu-bihar-app.vercel.app') . '/api/cron_autofetch.php?secret=' . urlencode(get_bot_automation_config($db)['cron_secret']) . '&force=1';
?>

<div class="max-w-6xl mx-auto p-4 md:p-6 space-y-5 pb-20">
    <!-- Top Header & Quick Actions -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-black uppercase tracking-widest bg-indigo-100 text-indigo-700 mb-1">
                <i class="fas fa-bolt mr-1"></i> BEU Patna • 3-Mode Smart Scraper Studio
            </span>
            <h1 class="text-xl font-black text-slate-900">1) Web BEU Crawler &bull; 2) Google Drive Vault &bull; 3) Multi-Link Import</h1>
            <p class="text-xs text-slate-500">BEU &amp; legacy AKU files automatically separated into exact Semester &times; Branch &times; Category cleanly.</p>
        </div>
        <div class="flex flex-wrap gap-2 shrink-0">
            <a href="auto_import.php?download=json_backup" class="px-3.5 py-2 bg-emerald-50 border border-emerald-200 text-emerald-700 rounded-xl text-xs font-black uppercase"><i class="fas fa-download mr-1"></i> Backup DB JSON</a>
            <a href="index.php" class="px-3.5 py-2 bg-slate-100 text-slate-600 rounded-xl text-xs font-bold uppercase"><i class="fas fa-arrow-left mr-1"></i> Dashboard</a>
        </div>
    </div>

    <!-- Clean Category Inventory Strip -->
    <div class="grid grid-cols-2 sm:grid-cols-5 gap-2.5">
        <?php foreach ([
            ['Syllabus', $cat_counts['syllabus'], 'fa-book-open', 'text-violet-600'],
            ['PYQ Papers', $cat_counts['pyq'], 'fa-file-alt', 'text-indigo-600'],
            ['Organizers', $cat_counts['organizer'], 'fa-check-double', 'text-amber-600'],
            ['Handwritten Notes', $cat_counts['notes'], 'fa-sticky-note', 'text-emerald-600'],
            ['Reference Books', $cat_counts['book'], 'fa-book', 'text-rose-600']
        ] as [$lbl, $cnt, $ic, $cls]): ?>
            <div class="bg-white border border-slate-200 rounded-2xl p-3 shadow-sm flex items-center justify-between">
                <div><p class="text-[10px] font-black uppercase text-slate-400"><?php echo $lbl; ?></p><p class="text-lg font-black text-slate-900"><?php echo $cnt; ?></p></div>
                <i class="fas <?php echo $ic . ' ' . $cls; ?> text-lg"></i>
            </div>
        <?php endforeach; ?>
    </div>

    <?php if ($success_msg): ?>
        <div class="p-4 bg-emerald-50 border border-emerald-200 text-emerald-900 text-xs font-bold rounded-2xl flex items-center gap-2">
            <i class="fas fa-check-circle text-emerald-600 text-base"></i> <span><?php echo htmlspecialchars($success_msg); ?></span>
        </div>
    <?php endif; ?>
    <?php if ($error_msg): ?>
        <div class="p-4 bg-rose-50 border border-rose-200 text-rose-800 text-xs font-bold rounded-2xl flex items-center gap-2">
            <i class="fas fa-exclamation-triangle text-rose-600 text-base"></i> <span><?php echo htmlspecialchars($error_msg); ?></span>
        </div>
    <?php endif; ?>
    <?php foreach ($warning_msgs as $wm): ?>
        <div class="p-3 bg-amber-50 border border-amber-200 text-amber-900 text-[11px] font-bold rounded-xl"><i class="fas fa-info-circle mr-1"></i><?php echo htmlspecialchars($wm); ?></div>
    <?php endforeach; ?>

    <!-- Clean 3-Tab Switcher -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-2 bg-slate-100 p-1.5 rounded-2xl">
        <button type="button" onclick="switch3Tab('web')" id="tabbtn_web" class="py-3 px-4 rounded-xl text-xs font-black uppercase tracking-wider transition <?php echo $active_tab==='web' ? 'bg-white text-indigo-700 shadow-sm' : 'text-slate-600'; ?>">
            <i class="fas fa-globe mr-1.5"></i> 1. BEU &amp; Web Crawler
        </button>
        <button type="button" onclick="switch3Tab('drive')" id="tabbtn_drive" class="py-3 px-4 rounded-xl text-xs font-black uppercase tracking-wider transition <?php echo $active_tab==='drive' ? 'bg-white text-indigo-700 shadow-sm' : 'text-slate-600'; ?>">
            <i class="fab fa-google-drive mr-1.5"></i> 2. Google Drive Vault
        </button>
        <button type="button" onclick="switch3Tab('multi')" id="tabbtn_multi" class="py-3 px-4 rounded-xl text-xs font-black uppercase tracking-wider transition <?php echo $active_tab==='multi' ? 'bg-white text-indigo-700 shadow-sm' : 'text-slate-600'; ?>">
            <i class="fas fa-list-ul mr-1.5"></i> 3. Multi-Link Importer
        </button>
    </div>

    <!-- TAB 1: Unified BEU & Web Crawler (BEU Portals + Any Website + Topic Search + Auto-Schedule + DB Audit) -->
    <div id="pane_web" class="space-y-4 <?php echo $active_tab==='web' ? '' : 'hidden'; ?>">
        <form method="POST" class="bg-white border border-slate-200 rounded-3xl p-6 shadow-sm space-y-4">
            <?php echo csrf_field(); ?>
            <input type="hidden" name="active_tab" value="web">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h2 class="text-sm font-black uppercase tracking-wider text-slate-900">1. Unified BEU &amp; Any-Website Auto-Crawler</h2>
                    <p class="text-xs text-slate-500 mt-0.5">Crawls BEU portals or any BEU website/keyword, removes SEO noise, detects real Drive filenames &amp; routes to exact Branch &times; Semester.</p>
                </div>
                <span class="px-3 py-1 rounded-full bg-emerald-50 border border-emerald-200 text-emerald-700 text-[10px] font-black">Last Sync: <?php echo htmlspecialchars($af_cfg['last_autofetch_summary']); ?></span>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-3 text-xs">
                <div>
                    <label class="block text-[10px] font-black uppercase text-slate-400 mb-1">Target BEU Topic / Keyword (optional — e.g. Thermodynamics, DSA)</label>
                    <input type="text" name="beu_keyword" placeholder="Leave blank to sync all enabled BEU sites, OR enter a subject..." class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2.5 text-xs font-bold">
                </div>
                <div>
                    <label class="block text-[10px] font-black uppercase text-slate-400 mb-1">Crawl Specific Website URL (optional — scrapes all Drive/PDF links)</label>
                    <input type="url" name="extra_site_url" placeholder="https://www.beubihar.in/ or any BEU notes site..." class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2.5 text-xs">
                </div>
            </div>

            <div class="grid grid-cols-2 sm:grid-cols-5 gap-2 text-xs">
                <?php foreach ([
                    'beubihar_org' => 'beubihar.org.in',
                    'beubihar_in' => 'beubihar.in (WP)',
                    'github_pyq' => 'BEU-PYQ GitHub',
                    'github_syllabus' => '34-Branch Syllabus',
                    'curated' => 'Verified Index'
                ] as $sk => $sl): ?>
                    <label class="flex items-center gap-2 p-2.5 rounded-xl border border-slate-200 bg-slate-50 font-bold cursor-pointer">
                        <input type="checkbox" name="af_sources[]" value="<?php echo $sk; ?>" <?php echo in_array($sk, $en_srcs, true) ? 'checked' : ''; ?> class="accent-indigo-600">
                        <span><?php echo htmlspecialchars($sl); ?></span>
                    </label>
                <?php endforeach; ?>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-3 text-xs">
                <div class="p-3 rounded-2xl bg-slate-50 border border-slate-200 space-y-2">
                    <label class="flex items-center gap-2 font-black text-slate-800 cursor-pointer">
                        <input type="checkbox" name="autofetch_enabled" value="1" <?php echo $af_cfg['autofetch_enabled'] === '1' ? 'checked' : ''; ?> class="accent-indigo-600">
                        Auto-Fetch in Background Every
                        <input type="number" name="autofetch_interval_mins" min="15" max="1440" value="<?php echo intval($af_cfg['autofetch_interval_mins']); ?>" class="w-16 bg-white border border-slate-300 rounded px-2 py-0.5 text-center font-black"> mins
                    </label>
                    <p class="text-[10px] text-slate-500 font-mono truncate" title="<?php echo htmlspecialchars($af_cron_url); ?>">Cron: <?php echo htmlspecialchars($af_cron_url); ?></p>
                </div>
                <div class="p-3 rounded-2xl bg-slate-50 border border-slate-200 space-y-2">
                    <label class="block text-[10px] font-black uppercase text-slate-400">Saved Watchlist Websites (Auto-Checked Every Crawl)</label>
                    <textarea name="autofetch_custom_sites" rows="2" placeholder="https://www.beuzone.in/" class="w-full bg-white border border-slate-200 rounded-xl px-3 py-1.5 text-xs font-mono"><?php echo htmlspecialchars($af_cfg['autofetch_custom_sites']); ?></textarea>
                    <?php
                    $saved_sites_list = array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', $af_cfg['autofetch_custom_sites']))));
                    if (!empty($saved_sites_list)): ?>
                        <div class="flex flex-wrap gap-1.5 pt-1">
                            <?php foreach ($saved_sites_list as $su): ?>
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-indigo-50 border border-indigo-200 text-indigo-800 text-[10px] font-bold">
                                    <span><?php echo htmlspecialchars(parse_url($su, PHP_URL_HOST) ?: $su); ?></span>
                                    <button type="submit" formnovalidate name="action" value="remove_watchlist_site" onclick="this.form.rem_url.value='<?php echo htmlspecialchars($su, ENT_QUOTES); ?>'" class="text-rose-600 hover:text-rose-800 font-black">&times;</button>
                                </span>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                    <input type="hidden" name="rem_url" value="">
                    <div class="flex gap-2 pt-1">
                        <input type="url" name="watchlist_new_url" placeholder="Add new site URL (https://...)" class="flex-1 bg-white border border-slate-200 rounded-xl px-3 py-1.5 text-xs">
                        <button type="submit" formnovalidate name="action" value="add_watchlist_site" class="px-3 py-1.5 bg-indigo-600 text-white rounded-xl text-[10px] font-black uppercase shrink-0">+ Save Site</button>
                    </div>
                </div>
            </div>

            <div class="flex flex-wrap gap-2.5 pt-1">
                <button type="submit" name="action" value="web_crawl_run" onclick="this.form.submit_mode.value='import'" class="px-5 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white rounded-xl text-xs font-black uppercase shadow-sm"><i class="fas fa-sync-alt mr-1.5"></i> Crawl &amp; Auto-Import Now</button>
                <button type="submit" name="action" value="web_crawl_run" onclick="this.form.submit_mode.value='preview'" class="px-5 py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-800 rounded-xl text-xs font-black uppercase"><i class="fas fa-eye mr-1.5"></i> Preview Results</button>
                <button type="submit" name="action" value="save_autofetch_cfg" class="px-4 py-2.5 bg-slate-900 hover:bg-slate-800 text-white rounded-xl text-xs font-black uppercase">Save Schedule Only</button>
                <input type="hidden" name="submit_mode" value="import">
                <input type="hidden" name="mark_free" value="1">
            </div>
        </form>

        <!-- 1-Click DB Repair, Broken Link Auditor & Spam Cleanup -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
            <form method="POST" class="bg-amber-50 border border-amber-200 rounded-2xl p-4 flex items-center justify-between gap-3">
                <?php echo csrf_field(); ?>
                <input type="hidden" name="action" value="reclassify_library">
                <div class="text-xs"><strong class="text-amber-900 font-black uppercase">Fix Semesters / Titles</strong><p class="text-amber-800 mt-0.5">Normalizes titles &amp; purges junk.</p></div>
                <button type="submit" class="px-3.5 py-2 bg-amber-600 hover:bg-amber-700 text-white rounded-xl text-xs font-black uppercase shrink-0">Fix DB</button>
            </form>
            <form method="POST" class="bg-sky-50 border border-sky-200 rounded-2xl p-4 flex items-center justify-between gap-3">
                <?php echo csrf_field(); ?>
                <input type="hidden" name="action" value="audit_links">
                <div class="text-xs"><strong class="text-sky-900 font-black uppercase">Audit Broken Links</strong><p class="text-sky-800 mt-0.5">Finds &amp; deletes dead 404/trashed PDFs.</p></div>
                <button type="submit" class="px-3.5 py-2 bg-sky-600 hover:bg-sky-700 text-white rounded-xl text-xs font-black uppercase shrink-0">Sweep 404s</button>
            </form>
            <form method="POST" class="bg-rose-50 border border-rose-200 rounded-2xl p-4 flex items-center justify-between gap-3">
                <?php echo csrf_field(); ?>
                <input type="hidden" name="action" value="purge_clutter">
                <div class="text-xs"><strong class="text-rose-900 font-black uppercase">Purge Spam Courses</strong><p class="text-rose-800 mt-0.5">Removes $0 Study Hub duplicates.</p></div>
                <button type="submit" class="px-3.5 py-2 bg-rose-600 hover:bg-rose-700 text-white rounded-xl text-xs font-black uppercase shrink-0">Purge</button>
            </form>
        </div>
    </div>

    <!-- TAB 2: Google Drive Folder & Permanent Vault -->
    <div id="pane_drive" class="space-y-4 <?php echo $active_tab==='drive' ? '' : 'hidden'; ?>">
        <form method="POST" class="bg-white border border-slate-200 rounded-3xl p-6 shadow-sm space-y-4">
            <?php echo csrf_field(); ?>
            <input type="hidden" name="active_tab" value="drive">
            <h2 class="text-sm font-black uppercase tracking-wider text-slate-900">2. Google Drive Folder Scraper &amp; Persistent Vault</h2>
            <p class="text-xs text-slate-500">Scans public Google Drive folders (including nested subfolders) cleanly by filename &amp; auto-sorts every PDF into BEU Branch &times; Semester.</p>
            <div class="grid grid-cols-1 md:grid-cols-4 gap-3 text-xs">
                <div class="md:col-span-2"><label class="block text-[10px] font-black uppercase text-slate-400 mb-1">Google Drive Folder Link / ID *</label><input type="text" name="drive_folder_url" placeholder="https://drive.google.com/drive/folders/..." class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2.5 text-xs"></div>
                <div><label class="block text-[10px] font-black uppercase text-slate-400 mb-1">Default Branch</label><select name="folder_branch" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2.5 font-bold"><option value="AUTO">Auto-Detect</option><option value="CSE">CSE</option><option value="CE">Civil (CE)</option><option value="ME">Mechanical (ME)</option><option value="EE">Electrical (EE)</option><option value="ECE">ECE</option><option value="AI/ML">AI/ML</option></select></div>
                <div><label class="block text-[10px] font-black uppercase text-slate-400 mb-1">Default Semester</label><select name="folder_sem" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2.5 font-bold"><option value="0">Auto-Detect</option><?php for($s=1;$s<=8;$s++) echo "<option value='$s'>Sem $s</option>"; ?></select></div>
            </div>
            <div class="flex flex-wrap gap-2.5">
                <button type="submit" name="action" value="import_drive_folder" onclick="this.form.submit_mode.value='import'" class="px-5 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white rounded-xl text-xs font-black uppercase"><i class="fab fa-google-drive mr-1.5"></i> Scan &amp; Import Folder</button>
                <button type="submit" name="action" value="import_drive_folder" onclick="this.form.submit_mode.value='preview'" class="px-5 py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-800 rounded-xl text-xs font-black uppercase">Preview Folder</button>
                <input type="hidden" name="submit_mode" value="import">
                <input type="hidden" name="mark_free" value="1">
            </div>
        </form>

        <form method="POST" class="bg-white border border-slate-200 rounded-3xl p-6 shadow-sm space-y-3">
            <?php echo csrf_field(); ?>
            <input type="hidden" name="action" value="save_drive_vault">
            <input type="hidden" name="active_tab" value="drive">
            <h3 class="text-xs font-black uppercase text-slate-800">Permanent Auto-Sync Drive Vault Folders (1 per line — optionally <code>BRANCH|SEM|URL</code>)</h3>
            <textarea name="autofetch_drive_folders" rows="3" placeholder="CSE|3|https://drive.google.com/drive/folders/YOUR_FOLDER_ID" class="w-full bg-slate-50 border border-slate-200 rounded-xl p-3 text-xs font-mono"><?php echo htmlspecialchars($af_cfg['autofetch_drive_folders']); ?></textarea>
            <button type="submit" class="px-4 py-2 bg-slate-900 text-white rounded-xl text-xs font-black uppercase">Save Vault Folders</button>
        </form>
    </div>

    <!-- TAB 3: Multi-Link Bulk Smart Importer -->
    <form method="POST" id="pane_multi" class="bg-white border border-slate-200 rounded-3xl p-6 shadow-sm space-y-4 <?php echo $active_tab==='multi' ? '' : 'hidden'; ?>">
        <?php echo csrf_field(); ?>
        <input type="hidden" name="action" value="bulk_paste_import">
        <input type="hidden" name="active_tab" value="multi">
        <input type="hidden" name="mark_free" value="1">
        <h2 class="text-sm font-black uppercase tracking-wider text-slate-900">3. Multi-Link Bulk Smart Importer</h2>
        <p class="text-xs text-slate-500">Paste up to dozens of Drive, PDF, Markdown <code>[Title](URL)</code>, Pipe <code>CSE | 3 | DSA Notes | URL</code>, or YouTube links. Bare Drive filenames are resolved automatically.</p>
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 text-xs">
            <div><label class="block text-[10px] font-black uppercase text-slate-400 mb-1">Default Branch</label><select name="bulk_branch" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2.5 font-bold"><option value="AUTO">Auto-Detect</option><option value="CSE">CSE</option><option value="CE">CE</option><option value="ME">ME</option><option value="EE">EE</option><option value="ECE">ECE</option><option value="AI/ML">AI/ML</option></select></div>
            <div><label class="block text-[10px] font-black uppercase text-slate-400 mb-1">Default Sem</label><select name="bulk_sem" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2.5 font-bold"><option value="0">Auto-Detect</option><?php for($s=1;$s<=8;$s++) echo "<option value='$s'>Sem $s</option>"; ?></select></div>
            <div><label class="block text-[10px] font-black uppercase text-slate-400 mb-1">Resource Type</label><select name="bulk_type" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2.5 font-bold"><option value="auto">Auto-Classify</option><option value="syllabus">Syllabus</option><option value="pyq">PYQ Paper</option><option value="organizer">Solved Organizer</option><option value="notes">Handwritten Notes</option><option value="book">Reference Book</option></select></div>
        </div>
        <textarea name="bulk_links_text" rows="6" placeholder="Paste Google Drive links, Markdown, CSV/Pipe rows or YouTube URLs (one per line)..." class="w-full bg-slate-50 border border-slate-200 rounded-2xl p-3.5 text-xs font-mono"></textarea>
        <div class="flex flex-wrap gap-3">
            <button type="submit" name="submit_mode" value="import" class="px-5 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white rounded-xl text-xs font-black uppercase">Import All Links</button>
            <button type="submit" name="submit_mode" value="preview" class="px-5 py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-800 rounded-xl text-xs font-black uppercase">Preview Classification</button>
        </div>
    </form>

    <?php if (!empty($preview_items)): ?>
        <div class="bg-white border border-slate-200 rounded-3xl p-5 shadow-sm space-y-3">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h3 class="text-sm font-black text-slate-900">Classified Preview (<?php echo count($preview_items); ?> Resources)</h3>
                <form method="POST">
                    <?php echo csrf_field(); ?>
                    <input type="hidden" name="action" value="commit_preview_json">
                    <input type="hidden" name="mark_free" value="1">
                    <input type="hidden" name="preview_payload" value="<?php echo htmlspecialchars(json_encode($preview_items, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)); ?>">
                    <button type="submit" class="px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl text-xs font-black uppercase"><i class="fas fa-cloud-upload-alt mr-1"></i> Confirm &amp; Import All</button>
                </form>
            </div>
            <div class="overflow-x-auto max-h-96 border rounded-2xl">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-50 text-[10px] uppercase font-black text-slate-500 sticky top-0">
                        <tr><th class="p-3">Branch</th><th class="p-3">Sem</th><th class="p-3">Category</th><th class="p-3">Clean Title</th><th class="p-3">Source</th><th class="p-3">Open</th></tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <?php foreach (array_slice($preview_items, 0, 200) as $pi): ?>
                            <tr class="hover:bg-slate-50">
                                <td class="p-3 font-black text-indigo-700"><?php echo htmlspecialchars($pi['branch']); ?></td>
                                <td class="p-3 font-bold">Sem <?php echo (int)$pi['semester']; ?></td>
                                <td class="p-3"><span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold uppercase bg-sky-100 text-sky-800"><?php echo htmlspecialchars($pi['type']); ?></span></td>
                                <td class="p-3 font-bold text-slate-800"><?php echo htmlspecialchars($pi['title']); ?></td>
                                <td class="p-3 text-slate-500"><?php echo htmlspecialchars($pi['source'] ?? 'Crawler'); ?></td>
                                <td class="p-3"><a href="<?php echo htmlspecialchars($pi['url']); ?>" target="_blank" class="text-indigo-600 underline">View</a></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php endif; ?>
</div>

<script>
function switch3Tab(tab) {
    ['web', 'drive', 'multi'].forEach(t => {
        document.getElementById('pane_' + t).classList.toggle('hidden', t !== tab);
        document.getElementById('tabbtn_' + t).className = (t === tab)
            ? 'py-3 px-4 rounded-xl text-xs font-black uppercase tracking-wider transition bg-white text-indigo-700 shadow-sm'
            : 'py-3 px-4 rounded-xl text-xs font-black uppercase tracking-wider transition text-slate-600';
    });
}
</script>
<?php require_once __DIR__ . '/common/bottom.php'; ?>
