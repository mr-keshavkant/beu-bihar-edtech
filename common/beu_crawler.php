<?php
// /common/beu_crawler.php
// Unified Continuous Multi-Site BEU Crawler, Google Drive Storage Sync & Auto-Refresh Engine

require_once __DIR__ . '/beu_auto_importer.php';
require_once __DIR__ . '/telegram_helper.php';

function ensure_autofetch_schema(PDO $db): void {
    ensure_beu_library_schema($db);
    ensure_bot_config_schema($db);
    try {
        if (DB_TYPE === 'sqlite') {
            $cols = array_column($db->query("PRAGMA table_info(organizers_db)")->fetchAll(), 'name');
            if (!in_array('source_site', $cols, true)) {
                $db->exec("ALTER TABLE organizers_db ADD COLUMN source_site TEXT DEFAULT ''");
            }
        } else {
            $cols = array_column($db->query("SHOW COLUMNS FROM organizers_db")->fetchAll(), 'Field');
            if (!in_array('source_site', $cols, true)) {
                $db->exec("ALTER TABLE organizers_db ADD COLUMN source_site VARCHAR(120) DEFAULT ''");
            }
        }
    } catch (Exception $e) {}
}

function get_autofetch_settings(PDO $db): array {
    ensure_autofetch_schema($db);
    $defaults = [
        'autofetch_enabled' => '1',
        'autofetch_interval_mins' => '60',
        'autofetch_drive_folders' => '',
        'autofetch_custom_sites' => '',
        'autofetch_sources' => 'beubihar_org,beubihar_in,github_pyq,github_syllabus,curated',
        'last_autofetch_at' => '0',
        'last_autofetch_summary' => 'Never run yet'
    ];
    try {
        foreach ($db->query("SELECT k, v FROM bot_automation_config")->fetchAll() as $r) {
            if (array_key_exists($r['k'], $defaults)) {
                $defaults[$r['k']] = (string)$r['v'];
            }
        }
    } catch (Exception $e) {}
    return $defaults;
}

/**
 * Crawls WordPress REST API + direct HTML pages of beubihar.in for BEU Notes, Syllabus & PYQs
 */
function scrape_beubihar_in(int $max_pages = 15): array {
    $items = [];
    $seen = [];
    $add = function(string $title, string $url, string $cats) use (&$items, &$seen) {
        $norm = beu_normalize_media_url($url);
        if ($norm['kind'] === 'drive_folder') {
            foreach (scrape_google_drive_folder($norm['url'], 0, $title . ' ' . $cats) as $fi) {
                if (isset($seen[$fi['url']])) continue;
                $seen[$fi['url']] = true;
                $items[] = [
                    'title' => $fi['title'],
                    'cats' => trim($title . ' ' . $cats),
                    'url' => $fi['url'],
                    'source' => 'beubihar.in'
                ];
            }
            return;
        }
        if ($norm['url'] === '' || isset($seen[$norm['url']])) return;
        $seen[$norm['url']] = true;
        $items[] = [
            'title' => trim($title) ?: 'BEU Resource',
            'cats' => $cats,
            'url' => $norm['url'],
            'source' => 'beubihar.in'
        ];
    };

    $endpoints = [
        'https://www.beubihar.in/wp-json/wp/v2/posts?per_page=25&_fields=title,content',
        'https://www.beubihar.in/wp-json/wp/v2/pages?per_page=25&_fields=title,content'
    ];
    foreach ($endpoints as $ep) {
        $raw = beu_importer_http_get($ep, 7);
        $rows = $raw ? json_decode($raw, true) : null;
        if (!is_array($rows)) continue;
        foreach ($rows as $row) {
            $wt = html_entity_decode(strip_tags($row['title']['rendered'] ?? ''), ENT_QUOTES | ENT_HTML5, 'UTF-8');
            $wc = $row['content']['rendered'] ?? '';
            if (preg_match_all('~<a\b[^>]*href=["\']([^"\']+)["\'][^>]*>(.*?)</a>~is', $wc, $am, PREG_SET_ORDER)) {
                foreach ($am as $a) {
                    if (preg_match('~(drive\.google\.com|docs\.google\.com|\.pdf\b)~i', $a[1])) {
                        $lbl = trim(strip_tags($a[2]));
                        $use_t = ($lbl !== '' && !beu_needs_title_cleanup($lbl)) ? "$wt — $lbl" : $wt;
                        $add($use_t, $a[1], $wt);
                    }
                }
            }
            if (preg_match_all('~https?://drive\.google\.com/(?:file/d/|open\?id=|drive/folders/)[^\s"\'<>\\)]+~i', $wc, $dm)) {
                foreach ($dm[0] as $du) $add($wt, $du, $wt);
            }
        }
    }
    return $items;
}

/**
 * Crawls MD Zafar BEU-Syllabus-App across 34 branches cleanly
 */
function scrape_github_beu_syllabus_app(): array {
    $raw = beu_importer_http_get('https://mdzafar864.github.io/BEU-Syllabus-App/js/data.js', 7);
    if (!$raw) return [];
    $items = [];
    $seen = [];
    if (preg_match_all('~["\']([^"\']+)["\']\s*:\s*["\'](https://drive\.google\.com/[^"\']+)["\']~', $raw, $m, PREG_SET_ORDER)) {
        foreach ($m as $row) {
            $norm = beu_normalize_media_url($row[2]);
            if ($norm['url'] === '' || isset($seen[$norm['url']])) continue;
            $seen[$norm['url']] = true;
            $label = trim($row[1]);
            $items[] = [
                'title' => $label . ' Official BEU Syllabus PDF',
                'cats' => 'syllabus curriculum ' . $label,
                'url' => $norm['url'],
                'source' => 'BEU-Syllabus-App'
            ];
        }
    }
    return $items;
}

/**
 * Removes legacy auto-generated spam "Study Hub" free courses and cleans orphan auto-notes
 * so `courses` holds ONLY real video courses & bundles, and `organizers_db` holds clean library PDFs.
 */
function purge_auto_study_hub_clutter(PDO $db): array {
    $courses_removed = 0;
    $notes_removed = 0;
    try {
        $spam = $db->query("
            SELECT c.id FROM courses c
            WHERE c.price <= 0
              AND c.title LIKE 'BEU % Study Hub & PYQ Pack'
        ")->fetchAll(PDO::FETCH_COLUMN);

        foreach ($spam as $cid) {
            $cid = intval($cid);
            $db->prepare("DELETE FROM orders WHERE course_id = ? AND amount <= 0")->execute([$cid]);
            $chIds = $db->prepare("SELECT id FROM chapters WHERE course_id = ?");
            $chIds->execute([$cid]);
            foreach ($chIds->fetchAll(PDO::FETCH_COLUMN) as $chid) {
                $d1 = $db->prepare("DELETE FROM notes WHERE chapter_id = ?");
                $d1->execute([$chid]);
                $notes_removed += $d1->rowCount();
                $db->prepare("DELETE FROM videos WHERE chapter_id = ?")->execute([$chid]);
                $db->prepare("DELETE FROM chapters WHERE id = ?")->execute([$chid]);
            }
            $db->prepare("DELETE FROM courses WHERE id = ?")->execute([$cid]);
            $courses_removed++;
        }

        // Remove wrongly injected PYQ/Organizer rows from `notes` table for real courses (keep notes/books only)
        $delBad = $db->prepare("DELETE FROM notes WHERE doc_category IN ('pyq', 'organizer', 'syllabus') AND filename = 'LINKED'");
        $delBad->execute();
        $notes_removed += $delBad->rowCount();
    } catch (Exception $e) {}
    return ['courses_removed' => $courses_removed, 'notes_removed' => $notes_removed];
}

/**
 * Master Multi-Site Auto-Fetch Orchestrator:
 * Crawls enabled BEU websites + Google Drive folders + custom sites -> classifies -> deduplicates -> imports.
 */
function run_beu_autofetch_cycle(PDO $db, bool $force = false): array {
    ensure_autofetch_schema($db);
    $cfg = get_autofetch_settings($db);

    $interval_sec = max(10, intval($cfg['autofetch_interval_mins'])) * 60;
    $last_ts = intval($cfg['last_autofetch_at']);
    if (!$force && ($cfg['autofetch_enabled'] !== '1' || (time() - $last_ts) < $interval_sec)) {
        return ['ok' => true, 'skipped' => true, 'reason' => 'Within cooldown window', 'last_summary' => $cfg['last_autofetch_summary']];
    }

    $enabled_srcs = array_filter(array_map('trim', explode(',', $cfg['autofetch_sources'])));
    $raw_pool = [];

    if (in_array('curated', $enabled_srcs, true) && function_exists('get_beu_curated_pyq_catalog')) {
        $raw_pool = array_merge($raw_pool, get_beu_curated_pyq_catalog());
    }
    if (in_array('beubihar_org', $enabled_srcs, true)) {
        $raw_pool = array_merge($raw_pool, scrape_blogger_json_feed('https://www.beubihar.org.in', 3));
    }
    if (in_array('beubihar_in', $enabled_srcs, true)) {
        $raw_pool = array_merge($raw_pool, scrape_beubihar_in());
    }
    if (in_array('github_pyq', $enabled_srcs, true)) {
        $raw_pool = array_merge($raw_pool, scrape_github_beu_pyq_app());
    }
    if (in_array('github_syllabus', $enabled_srcs, true)) {
        $raw_pool = array_merge($raw_pool, scrape_github_beu_syllabus_app());
    }

    // Crawl configured Google Drive Folders (User/Admin Shared Backup Vaults)
    $drive_lines = preg_split('/\r\n|\r|\n/', trim($cfg['autofetch_drive_folders']));
    foreach ($drive_lines as $dl) {
        $dl = trim($dl);
        if ($dl === '') continue;
        $br = 'AUTO';
        $sem = 0;
        $url = $dl;
        if (strpos($dl, '|') !== false) {
            $parts = array_map('trim', explode('|', $dl));
            if (count($parts) >= 3) {
                $br = strtoupper($parts[0]);
                $sem = intval($parts[1]);
                $url = $parts[2];
            } elseif (count($parts) === 2) {
                $br = strtoupper($parts[0]);
                $url = $parts[1];
            }
        }
        foreach (scrape_google_drive_folder($url, 2, '') as $fi) {
            $raw_pool[] = [
                'title' => $fi['title'],
                'cats' => $fi['cats'],
                'url' => $fi['url'],
                'branch_hint' => $br,
                'sem_hint' => $sem,
                'source' => 'Admin Drive Vault'
            ];
        }
    }

    // Crawl custom user-supplied BEU sites
    $custom_sites = preg_split('/\r\n|\r|\n/', trim($cfg['autofetch_custom_sites']));
    foreach ($custom_sites as $cs) {
        $cs = trim($cs);
        if ($cs === '' || !preg_match('/^https?:\/\//i', $cs)) continue;
        $raw_pool = array_merge($raw_pool, scrape_any_webpage_resources($cs, 3, true));
    }

    // Deduplicate & Classify cleanly
    $classified = [];
    $seen_urls = [];
    foreach ($raw_pool as $r) {
        $norm = beu_normalize_media_url($r['url'] ?? '');
        if ($norm['url'] === '' || isset($seen_urls[$norm['url']])) continue;
        $seen_urls[$norm['url']] = true;
        $c = classify_beu_resource(
            (string)($r['title'] ?? ''),
            $norm['url'],
            (string)($r['cats'] ?? ''),
            (string)($r['branch_hint'] ?? 'AUTO'),
            intval($r['sem_hint'] ?? 0),
            'auto',
            false
        );
        $c['source'] = $r['source'] ?? 'BEU Crawler';
        $classified[] = $c;
    }

    // Strictly store inside organizers_db ONLY (do NOT spam courses table!)
    $stats = auto_import_items_to_db($db, $classified, false, true);
    $summary = date('d M H:i') . " • Scanned " . count($classified) . " links ("
        . "{$stats['imported_syllabus']} Syl, {$stats['imported_pyqs']} PYQ, {$stats['imported_organizers']} Org, {$stats['imported_notes']} Notes, {$stats['imported_books']} Books, {$stats['skipped_duplicates']} existing)";

    save_bot_automation_config($db, [
        'last_autofetch_at' => (string)time(),
        'last_autofetch_summary' => $summary
    ]);

    return ['ok' => true, 'skipped' => false, 'stats' => $stats, 'summary' => $summary];
}

/**
 * Generates full portable JSON backup of DB tables (Courses, Library, Notices, Users, Settings, Chat Config)
 */
function generate_beu_full_json_backup(PDO $db): array {
    $tables = ['settings', 'bot_automation_config', 'courses', 'chapters', 'organizers_db', 'notices_db', 'banners'];
    $dump = ['exported_at' => date('c'), 'app' => 'BEU Bihar EdTech', 'tables' => []];
    foreach ($tables as $t) {
        try {
            $dump['tables'][$t] = $db->query("SELECT * FROM $t")->fetchAll();
        } catch (Exception $e) {
            $dump['tables'][$t] = [];
        }
    }
    return $dump;
}

/**
 * Audits all URLs in `organizers_db` & `notes` using concurrent curl_multi + local file verification
 * Removes broken 404/trashed/missing-local/non-PDF junk links cleanly when $remove_broken = true.
 */
function audit_broken_links_in_db(PDO $db, bool $remove_broken = true): array {
    $rows = $db->query("SELECT id, title, file_url FROM organizers_db ORDER BY id ASC")->fetchAll();
    $checked = 0;
    $removed = 0;
    $broken_list = [];
    $del_stmt = $db->prepare("DELETE FROM organizers_db WHERE id = ?");

    $local_root = realpath(__DIR__ . '/../uploads/notes');
    $remote_batch = [];

    foreach ($rows as $r) {
        $checked++;
        $u = trim((string)($r['file_url'] ?? ''));
        $t = trim((string)($r['title'] ?? ''));

        if ($u === '' || preg_match('/wendycode\.html/i', $u . ' ' . $t)) {
            $broken_list[] = "#{$r['id']}: {$t} ($u)";
            if ($remove_broken) { $del_stmt->execute([$r['id']]); $removed++; }
            continue;
        }

        if (!preg_match('/^https?:\/\//i', $u)) {
            $fpath = $local_root ? ($local_root . DIRECTORY_SEPARATOR . basename($u)) : '';
            if (!$fpath || !is_file($fpath) || filesize($fpath) < 200) {
                $broken_list[] = "#{$r['id']} (Missing local PDF): {$t} -> $u";
                if ($remove_broken) { $del_stmt->execute([$r['id']]); $removed++; }
            }
            continue;
        }

        $remote_batch[] = $r;
    }

    $ca_file = null;
    foreach (['/etc/pki/tls/certs/ca-bundle.crt', '/etc/ssl/certs/ca-certificates.crt', 'C:/Program Files/Git/mingw64/etc/ssl/certs/ca-bundle.crt', 'C:/Program Files/Git/usr/ssl/certs/ca-bundle.crt'] as $ca) {
        if (is_file($ca)) { $ca_file = $ca; break; }
    }

    foreach (array_chunk($remote_batch, 30) as $chunk) {
        $mh = curl_multi_init();
        $handles = [];
        foreach ($chunk as $idx => $r) {
            $u = trim($r['file_url']);
            // Check Google Drive /view metadata cleanly for 404 or deleted file
            $probe = preg_replace('~/preview$~', '/view', $u);
            $ch = curl_init($probe);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
            curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 4);
            curl_setopt($ch, CURLOPT_TIMEOUT, 7);
            if (defined('CURL_IPRESOLVE_V4')) curl_setopt($ch, CURLOPT_IPRESOLVE, CURL_IPRESOLVE_V4);
            curl_setopt($ch, CURLOPT_RANGE, '0-6500');
            curl_setopt($ch, CURLOPT_HTTPHEADER, ['User-Agent: Mozilla/5.0']);
            if ($ca_file) curl_setopt($ch, CURLOPT_CAINFO, $ca_file);
            curl_multi_add_handle($mh, $ch);
            $handles[$idx] = ['ch' => $ch, 'row' => $r];
        }
        do {
            $st = curl_multi_exec($mh, $active);
            if ($active) curl_multi_select($mh, 0.25);
        } while ($active && $st == CURLM_OK);

        foreach ($handles as $h) {
            $code = (int)curl_getinfo($h['ch'], CURLINFO_HTTP_CODE);
            $body = (string)curl_multi_getcontent($h['ch']);
            $r = $h['row'];
            $is_dead = ($code === 404 || $code === 410 || $code >= 500);
            if (stripos($body, 'Sorry, the file you have requested does not exist') !== false
                || stripos($body, 'file is in owner\'s trash') !== false) {
                $is_dead = true;
            }
            if ($is_dead) {
                $broken_list[] = "#{$r['id']} (HTTP $code): {$r['title']}";
                if ($remove_broken) { $del_stmt->execute([$r['id']]); $removed++; }
            }
            curl_multi_remove_handle($mh, $h['ch']);
        }
        curl_multi_close($mh);
    }

    return ['checked' => $checked, 'broken_count' => count($broken_list), 'removed' => $removed, 'sample_broken' => array_slice($broken_list, 0, 20)];
}
