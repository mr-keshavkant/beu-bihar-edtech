<?php
// /common/beu_scraper.php
// Live official BEU Patna (https://beu-bih.ac.in/backend/v1/) auto-refreshing scraper + 15-min cache

function beu_http_get_json(string $url, int $timeout = 3): ?array {
    if (!function_exists('curl_init')) return null;
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 2);
    curl_setopt($ch, CURLOPT_TIMEOUT, $timeout);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Accept: application/json',
        'User-Agent: BEU-Bihar-EdTech/1.0'
    ]);
    $raw = curl_exec($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    if ($code !== 200 || !$raw) return null;
    $decoded = json_decode($raw, true);
    return is_array($decoded) ? $decoded : null;
}

function get_beu_official_holidays_2026(): array {
    return [
        ['date' => '2026-01-26', 'event' => 'Republic Day (University Closed)', 'type' => 'Holiday'],
        ['date' => '2026-02-02', 'event' => 'Vasant Panchami / Saraswati Puja', 'type' => 'Holiday'],
        ['date' => '2026-03-04', 'event' => 'Holi / Dol Yatra Vacation', 'type' => 'Holiday'],
        ['date' => '2026-03-22', 'event' => 'Bihar Diwas (State Holiday)', 'type' => 'Holiday'],
        ['date' => '2026-03-27', 'event' => 'Ram Navami', 'type' => 'Holiday'],
        ['date' => '2026-04-14', 'event' => 'Dr. B.R. Ambedkar Jayanti', 'type' => 'Holiday'],
        ['date' => '2026-05-01', 'event' => 'May Day / Labour Day', 'type' => 'Holiday'],
        ['date' => '2026-06-01', 'event' => 'Summer Vacation & Industrial Internship Window', 'type' => 'Academic'],
        ['date' => '2026-08-15', 'event' => 'Independence Day', 'type' => 'Holiday'],
        ['date' => '2026-09-04', 'event' => 'Janmashtami', 'type' => 'Holiday'],
        ['date' => '2026-10-02', 'event' => 'Gandhi Jayanti', 'type' => 'Holiday'],
        ['date' => '2026-10-17', 'event' => 'Durga Puja / Dussehra Vacation', 'type' => 'Holiday'],
        ['date' => '2026-11-08', 'event' => 'Diwali & Chhath Puja Mahaparv Vacation', 'type' => 'Holiday'],
        ['date' => '2026-12-25', 'event' => 'Christmas Day & Winter Break', 'type' => 'Holiday']
    ];
}

function fetch_beu_live_bundle(PDO $db, bool $force = false): array {
    $cache_file = sys_get_temp_dir() . '/beu_official_bundle_v2.json';
    $ttl = 900; // 15 minutes automatic background refresh

    if (!$force && file_exists($cache_file) && (time() - filemtime($cache_file)) < $ttl) {
        $cached = json_decode((string)file_get_contents($cache_file), true);
        if (is_array($cached) && !empty($cached['notices'])) {
            $cached['from_cache'] = true;
            return $cached;
        }
    }

    $base_api = 'https://beu-bih.ac.in/backend/v1/';
    $raw_notices = beu_http_get_json($base_api . 'notice/get-notice-board') ?? [];
    $raw_alerts  = beu_http_get_json($base_api . 'notice/get-alerts') ?? [];
    $raw_links   = beu_http_get_json($base_api . 'notice/get-important-links') ?? [];
    $raw_results = beu_http_get_json($base_api . 'result/sem-get') ?? [];

    $notices = [];
    $calendar_schedules = [];

    foreach (array_slice($raw_notices, 0, 50) as $row) {
        $title = trim((string)($row['board'] ?? ''));
        if ($title === '' || !empty($row['deleted'])) continue;
        $date = trim((string)($row['noticedate'] ?? substr((string)($row['createdAt'] ?? ''), 0, 10)));
        $important = !empty($row['isimportant']);
        $ref_no = 'BEU-NB-' . intval($row['id'] ?? crc32($title));

        $cat = 'General';
        if (preg_match('/(calendar|holiday|schedule|vacation|academic|timetable)/i', $title)) {
            $cat = 'Academic';
        } elseif (preg_match('/(exam|result|form|registration|practical|sessional|viva|admit)/i', $title)) {
            $cat = 'Exams';
        }

        $item = [
            'id' => intval($row['id'] ?? 0),
            'ref_no' => $ref_no,
            'title' => $title,
            'category' => $cat,
            'date' => $date ?: date('Y-m-d'),
            'urgent' => $important ? 1 : 0,
            'source_url' => 'https://beu-bih.ac.in/notice-borad'
        ];
        $notices[] = $item;

        if ($cat === 'Academic') {
            $calendar_schedules[] = [
                'date' => $item['date'],
                'event' => $title,
                'type' => preg_match('/holiday|vacation/i', $title) ? 'Holiday' : 'Schedule',
                'source' => 'beu-bih.ac.in'
            ];
        }
    }

    // Merge official alerts (published results alerts)
    $alerts = [];
    foreach (($raw_alerts['data'] ?? []) as $al) {
        if (!empty($al['alertstitle'])) {
            $alerts[] = [
                'title' => trim($al['alertstitle']),
                'subtitle' => trim($al['alertsubtitle'] ?? 'Update'),
                'url' => trim($al['alertsurl'] ?? 'https://beu-bih.ac.in/result-one')
            ];
        }
    }

    // Extract published semester results list (B.Tech first, then M.Tech / B.Arch / MBA)
    $results_list = [];
    foreach ($raw_results as $prog) {
        $course_name = trim((string)($prog['courseName'] ?? 'B.Tech'));
        $exams = $prog['exams'] ?? [];
        usort($exams, fn($a, $b) => strcmp((string)($b['publishDate'] ?? ''), (string)($a['publishDate'] ?? '')));
        foreach (array_slice($exams, 0, 8) as $ex) {
            $results_list[] = [
                'course' => $course_name,
                'exam_name' => trim((string)($ex['examName'] ?? '')),
                'semester' => intval($ex['semId'] ?? 0),
                'session' => trim((string)($ex['session'] ?? '')),
                'batch_year' => trim((string)($ex['batchYear'] ?? '')),
                'exam_held' => trim((string)($ex['examHeld'] ?? '')),
                'publish_date' => substr((string)($ex['publishDate'] ?? ''), 0, 10),
                'exam_id' => trim((string)($ex['examId'] ?? '')),
                'portal_url' => 'https://beu-bih.ac.in/result-one'
            ];
        }
    }
    usort($results_list, fn($a, $b) => strcmp($b['publish_date'], $a['publish_date']));

    // Sync top 20 official notices into notices_db silently so DB stays current
    if (!empty($notices)) {
        try {
            $sql = (DB_TYPE === 'sqlite')
                ? "INSERT OR IGNORE INTO notices_db (title, category, date, ref_no, urgent, description, details) VALUES (?, ?, ?, ?, ?, ?, ?)"
                : "INSERT IGNORE INTO notices_db (title, category, date, ref_no, urgent, description, details) VALUES (?, ?, ?, ?, ?, ?, ?)";
            $ins = $db->prepare($sql);
            foreach (array_slice($notices, 0, 20) as $n) {
                $desc = "Official Bihar Engineering University (BEU Patna) update published on {$n['date']}.";
                $details = json_encode([
                    'Official Reference' => $n['ref_no'],
                    'Published Date' => $n['date'],
                    'Official Notice Board' => $n['source_url']
                ]);
                $ins->execute([$n['title'], $n['category'], $n['date'], $n['ref_no'], $n['urgent'], $desc, $details]);
            }
        } catch (Exception $e) {
            // Keep going cleanly
        }
    }

    // Important circulars/links
    $important_links = [];
    foreach (array_slice($raw_links, 0, 10) as $lk) {
        if (!empty($lk['linktitle'])) {
            $important_links[] = [
                'title' => trim($lk['linktitle']),
                'date' => trim($lk['linksdate'] ?? ''),
                'url' => 'https://beu-bih.ac.in/'
            ];
        }
    }

    $bundle = [
        'synced_at' => date('Y-m-d H:i:s'),
        'from_cache' => false,
        'live_connected' => !empty($raw_notices) || !empty($raw_results),
        'notices' => $notices,
        'calendar_schedules' => $calendar_schedules,
        'holidays' => get_beu_official_holidays_2026(),
        'alerts' => $alerts,
        'results' => array_slice($results_list, 0, 24),
        'important_links' => $important_links
    ];

    if ($bundle['live_connected']) {
        @file_put_contents($cache_file, json_encode($bundle));
    }

    return $bundle;
}
