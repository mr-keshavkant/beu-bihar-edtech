<?php
// /common/beu_auto_importer.php
// Smart Multi-Site BEU Scraper, Google Drive Folder Scanner, Auto-Classifier & Course/Organizer Importer

require_once __DIR__ . '/beu_data.php';
if (file_exists(__DIR__ . '/beu_curated_catalog.php')) {
    require_once __DIR__ . '/beu_curated_catalog.php';
}

function beu_importer_http_get(string $url, int $timeout = 10): ?string {
    if (!function_exists('curl_init')) {
        $ctx = stream_context_create(['http' => ['timeout' => $timeout, 'header' => "User-Agent: Mozilla/5.0 (Windows NT 10.0; Win64; x64)\r\n"]]);
        $raw = @file_get_contents($url, false, $ctx);
        return $raw !== false ? $raw : null;
    }
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 4);
    curl_setopt($ch, CURLOPT_TIMEOUT, $timeout);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'User-Agent: Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 Chrome/125.0 Safari/537.36',
        'Accept: text/html,application/json,application/xhtml+xml;q=0.9,*/*;q=0.8'
    ]);
    $raw = curl_exec($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    return ($code >= 200 && $code < 400 && is_string($raw) && $raw !== '') ? $raw : null;
}

function beu_normalize_media_url(string $url): array {
    $url = trim($url);
    $url = str_replace('&amp;', '&', $url);

    // Google Drive Folder
    if (preg_match('~drive\.google\.com/(?:drive/(?:u/\d+/)?folders/|folderview\?id=)([a-zA-Z0-9_-]{15,})~i', $url, $m)) {
        return ['kind' => 'drive_folder', 'folder_id' => $m[1], 'url' => 'https://drive.google.com/drive/folders/' . $m[1], 'raw' => $url];
    }
    // Google Drive File (/file/d/ID, open?id=ID, uc?id=ID)
    if (preg_match('~drive\.google\.com/file/d/([a-zA-Z0-9_-]{15,})~i', $url, $m)
        || preg_match('~drive\.google\.com/(?:open|uc)\?[^#]*\bid=([a-zA-Z0-9_-]{15,})~i', $url, $m)) {
        return ['kind' => 'drive_pdf', 'file_id' => $m[1], 'url' => 'https://drive.google.com/file/d/' . $m[1] . '/preview', 'raw' => $url];
    }
    // Google Docs / Slides / Sheets -> preview
    if (preg_match('~docs\.google\.com/(document|presentation|spreadsheets)/d/([a-zA-Z0-9_-]{15,})~i', $url, $m)) {
        return ['kind' => 'drive_pdf', 'file_id' => $m[2], 'url' => "https://docs.google.com/{$m[1]}/d/{$m[2]}/preview", 'raw' => $url];
    }
    // YouTube Video / Live / Shorts
    if (preg_match('~(?:youtube\.com/(?:watch\?[^#]*v=|embed/|live/|shorts/)|youtu\.be/)([a-zA-Z0-9_-]{11})~i', $url, $m)) {
        return ['kind' => 'youtube', 'video_id' => $m[1], 'url' => 'https://www.youtube.com/watch?v=' . $m[1], 'raw' => $url];
    }
    // Direct PDF / MP4 URL
    if (preg_match('~^https?://[^\s<>"\']+\.mp4(?:\?.*)?$~i', $url)) {
        return ['kind' => 'video_url', 'url' => $url, 'raw' => $url];
    }
    if (preg_match('~^https?://[^\s<>"\']+~i', $url)) {
        $kind = preg_match('~\.pdf(\?.*)?$~i', $url) ? 'pdf' : 'link';
        return ['kind' => $kind, 'url' => $url, 'raw' => $url];
    }
    return ['kind' => 'invalid', 'url' => '', 'raw' => $url];
}

function beu_fetch_drive_file_title(string $file_id): string {
    $html = beu_importer_http_get("https://drive.google.com/file/d/$file_id/view", 6);
    if ($html && preg_match('/<title>(.*?)<\/title>/is', $html, $m)) {
        $t = html_entity_decode(trim($m[1]), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $t = preg_replace('/\s*-\s*Google Drive$/i', '', $t);
        $t = preg_replace('/\.pdf$/i', '', $t);
        if ($t !== '' && stripos($t, 'Meet') === false && stripos($t, 'Sign in') === false) {
            return trim($t);
        }
    }
    return '';
}

function classify_beu_resource(
    string $title,
    string $url,
    string $hint_cats = '',
    string $default_branch = 'AUTO',
    int $default_sem = 0,
    string $default_type = 'auto'
): array {
    $norm = beu_normalize_media_url($url);
    $haystack = strtolower(trim($title . ' ' . $hint_cats));

    // 1. Detect Branch (CSE, CE, ME, EE, ECE, AI/ML)
    $branch = strtoupper(trim($default_branch));
    if ($branch === '' || $branch === 'AUTO') {
        $branch = '';
        if (preg_match('/\b(ai\s*\/?\s*ml|aiml|artificial intelligence|machine learning|deep learning|neural network|nlp|data science)\b/i', $haystack) || preg_match('/\b151\d{3}\b/', $haystack)) {
            $branch = 'AI/ML';
        } elseif (preg_match('/\b(ece|electronics\s*&?\s*comm|vlsi|microprocessor|analog\s*comm|digital\s*comm|signal|microwave|antenna|radar|electromagnetic|emft|control\s*system)\b/i', $haystack) || preg_match('/\b104\d{3}\b/', $haystack)) {
            $branch = 'ECE';
        } elseif (preg_match('/\b(ee\b|eee\b|electrical|power\s*system|power\s*electronics|electrical\s*machine|switchgear|high\s*voltage|circuit\s*analysis)\b/i', $haystack) || preg_match('/\b10[3]\d{3}\b|\b110\d{3}\b/', $haystack)) {
            $branch = 'EE';
        } elseif (preg_match('/\b(me\b|mech|mechanical|thermodynamics|fluid\s*machin|heat\s*transfer|manufacturing|machine\s*element|kinematics|dynamics\s*of\s*machine|kom|dom|som|ic\s*engine|power\s*plant|automobile|cad\/?cam|automation\s*of\s*manufacturing|renewable\s*energy)\b/i', $haystack) || preg_match('/\b102\d{3}\b/', $haystack)) {
            $branch = 'ME';
        } elseif (preg_match('/\b(ce\b|civil|ceca|geotech|structural|concrete|steel\s*structure|surveying|transportation|hydrology|irrigation|environmental\s*eng|hydraulic|building\s*planning|soil\s*mechanic|earthquake)\b/i', $haystack) || preg_match('/\b101\d{3}\b/', $haystack)) {
            $branch = 'CE';
        } elseif (preg_match('/\b(cse|cs\b|it\b|computer\s*science|data\s*structure|dsa|dbms|database|operating\s*system|os\b|compiler|automata|flat|software\s*eng|computer\s*network|coa\b|discrete\s*math|object\s*oriented|oop|programming\s*for\s*problem\s*solving|pps|c\s*program|python|java)\b/i', $haystack) || preg_match('/\b105\d{3}\b/', $haystack)) {
            $branch = 'CSE';
        }
        if ($branch === '') $branch = 'CSE';
    }

    // 2. Detect Semester (1..8)
    $sem = ($default_sem >= 1 && $default_sem <= 8) ? $default_sem : 0;
    if ($sem === 0) {
        if (preg_match('/\b([1-8])\s*(?:st|nd|rd|th)?\s*sem(?:ester)?\b/i', $haystack, $sm)) {
            $sem = (int)$sm[1];
        } elseif (preg_match('/\bsem(?:ester)?\s*[-_:#]?\s*([1-8])\b/i', $haystack, $sm)) {
            $sem = (int)$sm[1];
        } elseif (preg_match('/\b(?:10[0-5]|110|151)([1-8])\d{2}\b/', $haystack, $sm)) {
            // BEU 6-digit subject code encodes semester as 4th digit!
            $sem = (int)$sm[1];
        } elseif (preg_match('/\b(math(?:ematics)?[\s\-]*(?:i|1)\b|physics|basic electrical|bee\b)/i', $haystack)) {
            $sem = 1;
        } elseif (preg_match('/\b(math(?:ematics)?[\s\-]*(?:ii|2)\b|chemistry|pps\b|programming for problem solving|engineering mechanics|egd|workshop)/i', $haystack)) {
            $sem = 2;
        } elseif (preg_match('/\b(math(?:ematics)?[\s\-]*(?:iii|3)\b|data structure|dsa\b|discrete)/i', $haystack)) {
            $sem = 3;
        }
    }
    if ($sem < 1 || $sem > 8) $sem = 1;

    // 3. Detect Year / Session
    $paper_year = '2019-2025';
    if (preg_match('/\b(20(?:1[8-9]|2[0-6])(?:\s*[-–]\s*20(?:1[8-9]|2[0-6]))?)\b/', $title . ' ' . $hint_cats, $ym)) {
        $paper_year = str_replace(' ', '', $ym[1]);
    }

    // 4. Detect Type (organizer | note | video)
    $type = strtolower(trim($default_type));
    if ($norm['kind'] === 'youtube' || $norm['kind'] === 'video_url') {
        $type = 'video';
    } elseif ($type === '' || $type === 'auto') {
        if (preg_match('/\b(pyqs?|question\s*papers?|previous\s*years?|solutions?|solved|organizers?|mid\s*sem|end\s*sem|exam\s*papers?|backlogs?)\b/i', $haystack)) {
            $type = 'organizer';
        } elseif (preg_match('/\b(notes?|handwritten|units?\s*\d+|modules?\s*\d+|lecture\s*(?:pdfs?|notes?)|cheat\s*sheets?|formulas?|lab\s*manuals?|syllabus|assignments?)\b/i', $haystack)) {
            $type = 'note';
        } else {
            $type = 'organizer';
        }
    }

    // 5. Clean Title & Subject
    $clean_title = html_entity_decode(trim($title), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $clean_title = preg_replace('/\s+/', ' ', $clean_title);
    if ($clean_title === '') {
        $clean_title = "BEU $branch Sem-$sem " . ucfirst($type);
    }

    $subject = preg_replace('/\s*[:|–-]\s*BEU.*$/i', '', $clean_title);
    $subject = preg_replace('/\b(?:BEU|AKUBihar|AKU|Previous Year|Question Paper|Solution|Solved|Organizer|PDF|Download|20\d{2})\b/i', '', (string)$subject);
    $subject = trim(preg_replace('/\s+/', ' ', (string)$subject), " \t\n\r:-–|,");
    if (mb_strlen($subject) < 3) {
        $subject = "BEU $branch Sem-$sem Paper";
    }
    if (mb_strlen($subject) > 110) {
        $subject = mb_substr($subject, 0, 110);
    }

    return [
        'title' => mb_substr($clean_title, 0, 220),
        'subject' => $subject,
        'branch' => $branch,
        'semester' => $sem,
        'paper_year' => $paper_year,
        'type' => $type,
        'url' => $norm['url'],
        'kind' => $norm['kind'],
        'cats' => $hint_cats
    ];
}

function scrape_google_drive_folder(string $folder_url, int $max_depth = 1, string $parent_hint = ''): array {
    $norm = beu_normalize_media_url($folder_url);
    $folder_id = $norm['folder_id'] ?? '';
    if (!$folder_id && preg_match('/^[a-zA-Z0-9_-]{18,}$/', trim($folder_url))) {
        $folder_id = trim($folder_url);
    }
    if (!$folder_id) return [];

    $items = [];
    $seen = [];
    $queue = [[$folder_id, 0, $parent_hint]];

    while (!empty($queue)) {
        [$fid, $depth, $hint] = array_shift($queue);
        $html = beu_importer_http_get("https://drive.google.com/embeddedfolderview?id=$fid#list", 10);
        if (!$html) continue;

        $folder_title = '';
        if (preg_match('/<title>(.*?)<\/title>/is', $html, $tm)) {
            $ft = html_entity_decode(trim($tm[1]), ENT_QUOTES | ENT_HTML5, 'UTF-8');
            $ft = preg_replace('/\s*-\s*Google Drive$/i', '', $ft);
            if ($ft !== '' && stripos($ft, 'Google Drive') === false) $folder_title = $ft;
        }
        $cur_hint = trim($hint . ' ' . $folder_title);

        if (preg_match_all('~id="entry-([a-zA-Z0-9_-]{15,})"[^>]*>.*?href="([^"]+)"[^>]*>.*?class="flip-entry-title">([^<]+)<~is', $html, $matches, PREG_SET_ORDER)) {
            foreach ($matches as $m) {
                $entry_href = html_entity_decode($m[2], ENT_QUOTES | ENT_HTML5, 'UTF-8');
                $entry_name = html_entity_decode(trim($m[3]), ENT_QUOTES | ENT_HTML5, 'UTF-8');
                $n = beu_normalize_media_url($entry_href);

                if ($n['kind'] === 'drive_folder' && $depth < $max_depth) {
                    $queue[] = [$n['folder_id'], $depth + 1, trim($cur_hint . ' ' . $entry_name)];
                } elseif ($n['kind'] === 'drive_pdf' || $n['kind'] === 'video_url') {
                    if (!isset($seen[$n['url']])) {
                        $seen[$n['url']] = true;
                        $clean_name = preg_replace('/\.pdf$/i', '', $entry_name);
                        $items[] = [
                            'title' => $clean_name,
                            'cats' => $cur_hint ?: 'Google Drive Folder',
                            'url' => $n['url'],
                            'source' => 'Google Drive Folder'
                        ];
                    }
                }
            }
        } elseif (preg_match_all('~https://drive\.google\.com/file/d/([a-zA-Z0-9_-]{15,})~', $html, $fm)) {
            foreach (array_unique($fm[1]) as $idx => $file_id) {
                $u = "https://drive.google.com/file/d/$file_id/preview";
                if (!isset($seen[$u])) {
                    $seen[$u] = true;
                    $items[] = [
                        'title' => ($folder_title ?: 'BEU Drive Resource') . ' #' . ($idx + 1),
                        'cats' => $cur_hint ?: 'Google Drive Folder',
                        'url' => $u,
                        'source' => 'Google Drive Folder'
                    ];
                }
            }
        }
    }
    return $items;
}

function scrape_blogger_json_feed(string $site_origin, int $max_pages = 3): array {
    $site_origin = rtrim(trim($site_origin), '/');
    if (!preg_match('~^https?://~i', $site_origin)) return [];

    $items = [];
    $seen = [];
    for ($p = 0; $p < $max_pages; $p++) {
        $start = ($p * 150) + 1;
        $raw = beu_importer_http_get($site_origin . "/feeds/posts/default?alt=json&max-results=150&start-index=$start", 9);
        if (!$raw) break;
        $json = json_decode($raw, true);
        $entries = $json['feed']['entry'] ?? [];
        if (empty($entries)) break;

        foreach ($entries as $e) {
            $title = trim((string)($e['title']['$t'] ?? ''));
            $cats = [];
            foreach (($e['category'] ?? []) as $c) {
                if (!empty($c['term'])) $cats[] = $c['term'];
            }
            $cat_str = implode(', ', $cats);
            $html = (string)(($e['content']['$t'] ?? '') . ' ' . ($e['summary']['$t'] ?? ''));

            $found_urls = [];
            if (preg_match_all('~https?://drive\.google\.com/(?:file/d/|open\?id=|uc\?[^\s"\'<>]*id=|drive/folders/)[^\s"\'<>\\)]+~i', $html, $dm)) {
                $found_urls = array_merge($found_urls, $dm[0]);
            }
            if (preg_match_all('~https?://(?:www\.)?(?:youtube\.com/watch\?v=|youtu\.be/)[a-zA-Z0-9_-]{11}~i', $html, $ym)) {
                $found_urls = array_merge($found_urls, $ym[0]);
            }
            if (preg_match_all('~https?://[^\s"\'<>\\)]+\.pdf(?:\?[^\s"\'<>\\)]*)?~i', $html, $pm)) {
                $found_urls = array_merge($found_urls, $pm[0]);
            }

            foreach ($found_urls as $u) {
                $norm = beu_normalize_media_url($u);
                if ($norm['kind'] === 'drive_folder') {
                    foreach (scrape_google_drive_folder($norm['url'], 0, $title . ' ' . $cat_str) as $fi) {
                        if (!isset($seen[$fi['url']])) {
                            $seen[$fi['url']] = true;
                            $fi['source'] = parse_url($site_origin, PHP_URL_HOST) ?: 'Blog Feed';
                            $items[] = $fi;
                        }
                    }
                    continue;
                }
                if ($norm['url'] !== '' && !isset($seen[$norm['url']])) {
                    $seen[$norm['url']] = true;
                    $items[] = [
                        'title' => $title ?: 'BEU Resource',
                        'cats' => $cat_str,
                        'url' => $norm['url'],
                        'source' => parse_url($site_origin, PHP_URL_HOST) ?: 'Blog Feed'
                    ];
                }
            }
        }
        if (count($entries) < 150) break;
    }
    return $items;
}

function scrape_github_beu_pyq_app(): array {
    $raw = beu_importer_http_get('https://mdzafar864.github.io/BEU-PYQ-App/js/data.js', 8);
    if (!$raw) return [];
    $items = [];
    $seen = [];
    if (preg_match_all('~"([^"]+)"\s*:\s*"(https://drive\.google\.com/[^"]+)"~', $raw, $m, PREG_SET_ORDER)) {
        foreach ($m as $row) {
            $norm = beu_normalize_media_url($row[2]);
            if ($norm['url'] !== '' && !isset($seen[$norm['url']])) {
                $seen[$norm['url']] = true;
                $items[] = [
                    'title' => trim($row[1]) . ' PYQ Solution',
                    'cats' => 'PYQ App, ' . trim($row[1]),
                    'url' => $norm['url'],
                    'source' => 'BEU-PYQ-App'
                ];
            }
        }
    }
    return $items;
}

function scrape_beu_pyq_sources(
    bool $include_beubihar = true,
    bool $include_github_pyq = true,
    bool $include_curated = true,
    string $custom_blog_url = ''
): array {
    $merged = [];
    $seen = [];
    $add_batch = function(array $batch) use (&$merged, &$seen) {
        foreach ($batch as $row) {
            $norm = beu_normalize_media_url($row['url'] ?? '');
            if ($norm['url'] === '' || isset($seen[$norm['url']])) continue;
            $seen[$norm['url']] = true;
            $row['url'] = $norm['url'];
            $merged[] = $row;
        }
    };

    if ($include_beubihar) {
        $add_batch(scrape_blogger_json_feed('https://www.beubihar.org.in', 4));
    }
    if ($include_github_pyq) {
        $add_batch(scrape_github_beu_pyq_app());
    }
    if ($custom_blog_url !== '') {
        if (stripos($custom_blog_url, 'drive.google.com') !== false && stripos($custom_blog_url, 'folder') !== false) {
            $add_batch(scrape_google_drive_folder($custom_blog_url, 1));
        } else {
            $add_batch(scrape_blogger_json_feed($custom_blog_url, 3));
        }
    }
    if ($include_curated && function_exists('get_beu_curated_pyq_catalog')) {
        $add_batch(get_beu_curated_pyq_catalog());
    }
    return $merged;
}

function parse_bulk_links_input(
    string $raw_text,
    string $default_branch = 'AUTO',
    int $default_sem = 0,
    string $default_type = 'auto',
    bool $resolve_bare_drive_titles = true
): array {
    $lines = preg_split('/\r\n|\r|\n/', trim($raw_text));
    $raw_entries = [];
    $seen = [];
    $bare_title_lookups = 0;

    foreach ($lines as $line) {
        $line = trim($line);
        if ($line === '' || str_starts_with($line, '#')) continue;

        $title = '';
        $cats = '';
        $url = '';
        $row_branch = $default_branch;
        $row_sem = $default_sem;

        // Format 1: Markdown [Title](URL)
        if (preg_match('/\[([^\]]+)\]\((https?:\/\/[^\s\)]+)\)/i', $line, $m)) {
            $title = trim($m[1]);
            $url = trim($m[2]);
        }
        // Format 2: HTML <a href="URL">Title</a>
        elseif (preg_match('/href=["\'](https?:\/\/[^"\']+)["\'][^>]*>([^<]+)</i', $line, $m)) {
            $url = trim($m[1]);
            $title = trim($m[2]);
        }
        // Format 3: Pipe or Tab delimited: "Branch | Sem | Title | URL" OR "Title | URL"
        elseif (strpos($line, '|') !== false || strpos($line, "\t") !== false) {
            $sep = strpos($line, '|') !== false ? '|' : "\t";
            $cols = array_map('trim', explode($sep, $line));
            if (count($cols) >= 4 && preg_match('/^https?:\/\//i', $cols[count($cols) - 1])) {
                $row_branch = strtoupper($cols[0]) ?: $default_branch;
                $row_sem = intval($cols[1]) ?: $default_sem;
                $title = $cols[2];
                $url = $cols[3];
            } elseif (count($cols) >= 2) {
                $last = $cols[count($cols) - 1];
                if (preg_match('/^https?:\/\//i', $last)) {
                    $url = $last;
                    $title = implode(' ', array_slice($cols, 0, -1));
                } elseif (preg_match('/(https?:\/\/[^\s]+)/i', $line, $um)) {
                    $url = $um[1];
                    $title = trim(str_replace($url, '', $line), " \t|-");
                }
            }
        }
        // Format 4: "Title - https://..." or plain URL
        elseif (preg_match('/(https?:\/\/[^\s<>"\']+)/i', $line, $um)) {
            $url = trim($um[1], ",;");
            $title = trim(str_replace($um[0], '', $line), " \t-:|,•*");
        }

        if ($url === '') continue;
        $norm = beu_normalize_media_url($url);

        if ($norm['kind'] === 'drive_folder') {
            $folder_items = scrape_google_drive_folder($norm['url'], 1, $title);
            foreach ($folder_items as $fi) {
                if (isset($seen[$fi['url']])) continue;
                $seen[$fi['url']] = true;
                $raw_entries[] = classify_beu_resource($fi['title'], $fi['url'], $fi['cats'], $row_branch, $row_sem, $default_type);
            }
            continue;
        }

        if ($norm['url'] === '' || isset($seen[$norm['url']])) continue;
        $seen[$norm['url']] = true;

        if ($title === '' && $norm['kind'] === 'drive_pdf' && !empty($norm['file_id']) && $resolve_bare_drive_titles && $bare_title_lookups < 15) {
            $fetched = beu_fetch_drive_file_title($norm['file_id']);
            if ($fetched !== '') $title = $fetched;
            $bare_title_lookups++;
        }

        $raw_entries[] = classify_beu_resource($title, $norm['url'], $cats, $row_branch, $row_sem, $default_type);
    }

    return $raw_entries;
}

function auto_import_items_to_db(
    PDO $db,
    array $classified_items,
    bool $sync_to_courses = true,
    bool $mark_free_preview = true
): array {
    $stats = [
        'imported_organizers' => 0,
        'imported_notes' => 0,
        'imported_videos' => 0,
        'courses_created' => 0,
        'chapters_created' => 0,
        'skipped_duplicates' => 0,
        'total_processed' => 0
    ];
    if (empty($classified_items)) return $stats;

    // Preload existing URLs for O(1) duplicate skipping
    $existing_orgs = [];
    foreach ($db->query("SELECT file_url FROM organizers_db")->fetchAll(PDO::FETCH_COLUMN) as $u) {
        if ($u) $existing_orgs[trim((string)$u)] = true;
    }
    $existing_notes = [];
    foreach ($db->query("SELECT pdf_url FROM notes WHERE pdf_url IS NOT NULL")->fetchAll(PDO::FETCH_COLUMN) as $u) {
        if ($u) $existing_notes[trim((string)$u)] = true;
    }
    $existing_videos = [];
    foreach ($db->query("SELECT video_url FROM videos WHERE video_url IS NOT NULL")->fetchAll(PDO::FETCH_COLUMN) as $u) {
        if ($u) $existing_videos[trim((string)$u)] = true;
    }

    // Cache courses & chapters created/matched during this run
    $course_cache = [];
    $chapter_cache = [];
    $cover_map = [
        'CSE' => 'dsa_cover.jpg', 'AI/ML' => 'dsa_cover.jpg',
        'ME' => 'pps_cover.jpg', 'CE' => 'bee_cover.jpg',
        'EE' => 'bee_cover.jpg', 'ECE' => 'bee_cover.jpg'
    ];
    $branch_labels = [
        'CSE' => 'BEU CSE / IT', 'AI/ML' => 'BEU AI / ML',
        'CE' => 'BEU Civil', 'ME' => 'BEU Mechanical',
        'EE' => 'BEU Electrical & ECE', 'ECE' => 'BEU Electrical & ECE'
    ];

    $get_or_create_course = function(string $branch, int $sem) use ($db, &$course_cache, &$stats, $cover_map, $branch_labels): int {
        $key = $branch . '|S' . $sem;
        if (isset($course_cache[$key])) return $course_cache[$key];

        $target_title = "BEU $branch Sem-$sem Study Hub & PYQ Pack";
        $st = $db->prepare("SELECT id FROM courses WHERE title = ? LIMIT 1");
        $st->execute([$target_title]);
        $cid = (int)$st->fetchColumn();
        if ($cid <= 0) {
            $cat = $branch_labels[$branch] ?? "BEU $branch";
            $img = $cover_map[$branch] ?? 'dsa_cover.jpg';
            $desc = "Auto-organized Bihar Engineering University $branch Semester $sem PYQ Organizers, Solved Question Papers & Unit Notes.";
            $db->prepare("INSERT INTO courses (title, mrp, price, category, description, image) VALUES (?, 499, 0, ?, ?, ?)")
               ->execute([$target_title, $cat, $desc, $img]);
            $cid = (int)$db->lastInsertId();
            $stats['courses_created']++;
        }
        $course_cache[$key] = $cid;
        return $cid;
    };

    $get_or_create_chapter = function(int $course_id, string $chap_title) use ($db, &$chapter_cache, &$stats): int {
        $key = $course_id . '|' . $chap_title;
        if (isset($chapter_cache[$key])) return $chapter_cache[$key];

        $st = $db->prepare("SELECT id FROM chapters WHERE course_id = ? AND title = ? LIMIT 1");
        $st->execute([$course_id, $chap_title]);
        $chid = (int)$st->fetchColumn();
        if ($chid <= 0) {
            $db->prepare("INSERT INTO chapters (course_id, title) VALUES (?, ?)")->execute([$course_id, $chap_title]);
            $chid = (int)$db->lastInsertId();
            $stats['chapters_created']++;
        }
        $chapter_cache[$key] = $chid;
        return $chid;
    };

    $ins_org = $db->prepare("INSERT INTO organizers_db (branch, semester, subject, title, paper_year, file_url) VALUES (?, ?, ?, ?, ?, ?)");
    $ins_note = $db->prepare("INSERT INTO notes (chapter_id, title, filename, pdf_url, is_free_preview) VALUES (?, ?, 'LINKED', ?, ?)");
    $ins_vid = $db->prepare("INSERT INTO videos (chapter_id, title, filename, video_url, is_free_preview) VALUES (?, ?, 'LINKED', ?, ?)");

    foreach ($classified_items as $item) {
        if (empty($item['url'])) continue;
        $url = trim($item['url']);
        $branch = in_array($item['branch'] ?? '', ['CSE','CE','ME','EE','ECE','AI/ML'], true) ? $item['branch'] : 'CSE';
        $sem = max(1, min(8, intval($item['semester'] ?? 1)));
        $title = trim((string)($item['title'] ?? 'BEU Study Resource'));
        $subject = trim((string)($item['subject'] ?? $title));
        $year = trim((string)($item['paper_year'] ?? '2019-2025'));
        $type = $item['type'] ?? 'organizer';
        $free_flag = $mark_free_preview ? 1 : 0;
        $stats['total_processed']++;

        $did_something = false;

        if ($type === 'video') {
            if (!isset($existing_videos[$url])) {
                $cid = $get_or_create_course($branch, $sem);
                $chid = $get_or_create_chapter($cid, "Sem $sem Video Lectures");
                $ins_vid->execute([$chid, $title, $url, $free_flag]);
                $existing_videos[$url] = true;
                $stats['imported_videos']++;
                $did_something = true;
            }
        } elseif ($type === 'note') {
            if (!isset($existing_notes[$url])) {
                $cid = $get_or_create_course($branch, $sem);
                $chid = $get_or_create_chapter($cid, "Sem $sem Lecture Notes & PDFs");
                $ins_note->execute([$chid, $title, $url, $free_flag]);
                $existing_notes[$url] = true;
                $stats['imported_notes']++;
                $did_something = true;
            }
        } else {
            // Organizer / PYQ
            if (!isset($existing_orgs[$url])) {
                $ins_org->execute([$branch, $sem, $subject, $title, $year, $url]);
                $existing_orgs[$url] = true;
                $stats['imported_organizers']++;
                $did_something = true;
            }
            if ($sync_to_courses && !isset($existing_notes[$url])) {
                $cid = $get_or_create_course($branch, $sem);
                $chid = $get_or_create_chapter($cid, "Sem $sem Solved PYQs & Organizers");
                $ins_note->execute([$chid, $title, $url, $free_flag]);
                $existing_notes[$url] = true;
                $stats['imported_notes']++;
                $did_something = true;
            }
        }

        if (!$did_something) {
            $stats['skipped_duplicates']++;
        }
    }

    return $stats;
}
