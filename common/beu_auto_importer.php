<?php
// /common/beu_auto_importer.php
// Smart Multi-Site BEU/AKU Scraper, Universal Webpage Drive Extractor, Topic Web Search Finder,
// Title Normalizer/Renamer, Category Separator (Syllabus / PYQ / Organizer / Notes / Book),
// & Course/Library Auto-Organizer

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
    if (defined('CURL_IPRESOLVE_V4')) curl_setopt($ch, CURLOPT_IPRESOLVE, CURL_IPRESOLVE_V4);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);
    foreach (['/etc/pki/tls/certs/ca-bundle.crt', '/etc/ssl/certs/ca-certificates.crt', 'C:/Program Files/Git/mingw64/etc/ssl/certs/ca-bundle.crt', 'C:/Program Files/Git/usr/ssl/certs/ca-bundle.crt'] as $ca_path) {
        if (is_file($ca_path)) {
            curl_setopt($ch, CURLOPT_CAINFO, $ca_path);
            break;
        }
    }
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

    if (preg_match('~drive\.google\.com/(?:drive/(?:u/\d+/)?folders/|folderview\?id=)([a-zA-Z0-9_-]{15,})~i', $url, $m)) {
        return ['kind' => 'drive_folder', 'folder_id' => $m[1], 'url' => 'https://drive.google.com/drive/folders/' . $m[1], 'raw' => $url];
    }
    if (preg_match('~drive\.google\.com/file/d/([a-zA-Z0-9_-]{15,})~i', $url, $m)
        || preg_match('~drive\.google\.com/(?:open|uc)\?[^#]*\bid=([a-zA-Z0-9_-]{15,})~i', $url, $m)) {
        return ['kind' => 'drive_pdf', 'file_id' => $m[1], 'url' => 'https://drive.google.com/file/d/' . $m[1] . '/preview', 'raw' => $url];
    }
    if (preg_match('~docs\.google\.com/(document|presentation|spreadsheets)/d/([a-zA-Z0-9_-]{15,})~i', $url, $m)) {
        return ['kind' => 'drive_pdf', 'file_id' => $m[2], 'url' => "https://docs.google.com/{$m[1]}/d/{$m[2]}/preview", 'raw' => $url];
    }
    if (preg_match('~(?:youtube\.com/(?:watch\?[^#]*v=|embed/|live/|shorts/)|youtu\.be/)([a-zA-Z0-9_-]{11})~i', $url, $m)) {
        return ['kind' => 'youtube', 'video_id' => $m[1], 'url' => 'https://www.youtube.com/watch?v=' . $m[1], 'raw' => $url];
    }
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
        if ($t !== '' && stripos($t, 'Meet') === false && stripos($t, 'Sign in') === false && stripos($t, 'Google Drive') === false) {
            return trim($t);
        }
    }
    return '';
}

function beu_is_non_btech_junk(string $text): bool {
    return (bool)preg_match('/\b(bihar\s*agricultural\s*university|agriculture|agronomy|horticulture|b\.?\s*c\.?\s*a\b|b\.?\s*b\.?\s*a\b|m\.?\s*b\.?\s*a\b|m\.?\s*c\.?\s*a\b|b\.?\s*pharm|mbbs|nursing|b\.?\s*sc\b|b\.?\s*com\b|railway|ssc\s+cgl|upsc|wendycode\.html)\b/i', $text);
}

function beu_strip_seo_noise(string $raw): string {
    $t = html_entity_decode(trim($raw), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    // Normalize any fancy dashes/bullets cleanly first
    $t = str_replace(["\u{2022}", "\u{00B7}", "\u{2014}", "\u{2013}"], ['|', '|', '-', '-'], $t);
    // Unwind any repeated previously-prepended prefixes (with /u UTF-8 flag!)
    for ($i = 0; $i < 10; $i++) {
        $prev = $t;
        $t = preg_replace('/^(?:AKU\s*\/\s*BEU|BEU|AKU|\/)?\s*(?:CSE|CE|ME|EE|ECE|AI\/ML|ALL)?\s*Sem[-\s]*\d+\s*[|:\-]+\s*/iu', '', $t);
        $t = preg_replace('/^\/\s*(?:CSE|CE|ME|EE|ECE|AI\/ML)\s+Sem[-\s]*\d+\s*[|:\-]?\s*/iu', '', $t);
        if ($t === $prev) break;
    }
    // Strip blog SEO pipe spam ("| Free pdf Download | Previous years solved question papers | ...")
    $t = preg_replace('/\s*\|\s*(?:Notes\s*Free|Free\s*pdf|Previous\s*years?|MCQs?|Question\s*Banks?|Syllabus|Videos|BEU|AKU).*$/isu', '', $t);
    $t = preg_replace('/\s*\|\|\s*(?:BEU|AKU)\s+Previous\s+Year.*$/isu', '', $t);
    $t = preg_replace('/\s*:\s*BEU\s+BIHAR\s*$/iu', '', $t);
    $t = str_ireplace(['_CompressPdf', '.pdf', 'Oraganizer', 'Organiser', 'Syllbaus', 'progrmming'], ['', '', 'Organizer', 'Organizer', 'Syllabus', 'Programming'], $t);
    $t = preg_replace('/^btech[- ]\d+[- ]sem[- ]/i', '', $t);
    $t = preg_replace('/\s*[-]+\s*(?:PYQ Paper|Solved Organizer|Organizer|Handwritten Notes|Notes|Reference Book|Book|Official Syllabus|Syllabus|Study PDF|Lecture Notes|PYQ)\s*$/iu', '', $t);
    $t = preg_replace('/\s*\(\s*(?:1|2)\s*\)\s*$/', '', $t);
    $t = preg_replace('/\bDownload\s*$/i', '', $t);
    return trim(preg_replace('/\s+/', ' ', $t), " \t\n\r:-|,/");
}

function beu_needs_title_cleanup(string $title): bool {
    $t = beu_strip_seo_noise($title);
    if ($t === '' || mb_strlen($t) < 12) return true;
    if (stripos($t, 'beu previous year question paper with answer') !== false) return true;
    if (preg_match('/^(?:download|click here|pdf|open|view|link|untitled|beu resource|1stchem|doc[\s_-]*\d+|aku b\.?tech)/i', $t)) return true;
    if (preg_match('/^BEU PYQ Solution Civil Engineering 8th Sem$/i', $t)) return true;
    return false;
}

function beu_clean_human_title(string $raw_title, string $branch, int $sem, string $type, string $year = '', string $subject = ''): string {
    $t = beu_strip_seo_noise($raw_title);
    $t = preg_replace('/[-_]+/', ' ', $t);
    $t = preg_replace('/\s+/', ' ', trim($t));

    // Expand common short abbreviations
    $t = preg_replace('/\b1stchem\b/i', 'Engineering Chemistry', $t);
    $t = preg_replace('/\bBee\b/', 'Basic Electrical Engineering (BEE)', $t);
    $t = preg_replace('/\bPps\b/i', 'Programming for Problem Solving (C)', $t);
    $t = preg_replace('/\bEgd\b/i', 'Engineering Graphics & Design', $t);
    $t = preg_replace('/\bMechanicalEngg\b/i', 'Mechanical Engineering', $t);
    $t = trim($t, " \t\n\r:-–|,•/");

    if ($t === '' || mb_strlen($t) < 3) {
        $t = $subject !== '' ? $subject : 'Study Resource';
    }

    // Keep clean, non-redundant human title (NEVER repeat branch/sem loops, use BEU Patna consistently!)
    $typeLabels = [
        'pyq' => 'PYQ',
        'organizer' => 'Organizer',
        'notes' => 'Notes',
        'book' => 'Book',
        'syllabus' => 'Syllabus',
        'video' => 'Video'
    ];
    $tag = $typeLabels[$type] ?? 'PDF';
    $out = $t;
    if ($year !== '' && $year !== '2019-2025' && stripos($out, $year) === false) {
        $out .= " ($year)";
    }
    if (stripos($out, $tag) === false) {
        $out .= " — $tag";
    }
    return mb_substr($out, 0, 200);
}

/**
 * Official BEU Curriculum Subject -> Branch & Exact Semester Knowledge Map
 */
function beu_match_official_subject_map(string $text): ?array {
    $rules = [
        // Common Sem 1 & 2 (BEU Foundation)
        ['/\b(basic\s*electrical|\bbee\b|100101)\b/i', 'EE', 1, 'Basic Electrical Engineering'],
        ['/\b(math(?:ematics)?[\s\-]*(?:i|1)\b|calculus.*linear\s*algebra|10[01235]102)\b/i', 'CSE', 1, 'Engineering Mathematics I'],
        ['/\b(physics.*(?:mechanics|electromagnetism|optics|semiconductor|eee)|10[012]101)\b/i', 'CSE', 1, 'Engineering Physics'],
        ['/\b(chemistry|1stchem|100[12]03)\b/i', 'CSE', 2, 'Engineering Chemistry'],
        ['/\b(programming\s*for\s*problem\s*solving|\bpps\b|100204)\b/i', 'CSE', 2, 'Programming for Problem Solving (C)'],
        ['/\b(engineering\s*graphics|egd\b|100[12]02)\b/i', 'ME', 1, 'Engineering Graphics & Design'],
        ['/\b(workshop\s*(?:&?\s*manufacturing|practice)|wmp\b|100[12]05)\b/i', 'ME', 2, 'Workshop Manufacturing Practices'],
        ['/\b(math(?:ematics)?[\s\-]*(?:ii|2)\b|differential\s*equation.*linear|10[01235]202)\b/i', 'CSE', 2, 'Engineering Mathematics II'],
        ['/\b(english\s*paper|100[12]06)\b/i', 'CSE', 2, 'Communicative English'],
        ['/\bengineering\s*mechanics\b/i', 'ME', 2, 'Engineering Mechanics'],

        // CSE Exact Semester 3–8
        ['/\b(data\s*structures?\s*(?:and|&)?\s*algorithms?|\bdsa\b|105301)\b/i', 'CSE', 3, 'Data Structures & Algorithms'],
        ['/\b(object\s*oriented\s*programming|\boop\b|105302)\b/i', 'CSE', 3, 'Object Oriented Programming (C++)'],
        ['/\b(computer\s*organization\s*(?:and|&)?\s*architecture|\bcoa\b|105401)\b/i', 'CSE', 4, 'Computer Organization & Architecture'],
        ['/\b(operating\s*systems?|\bos\b|105403)\b/i', 'CSE', 4, 'Operating Systems'],
        ['/\b(database\s*management|\bdbms\b|105402)\b/i', 'CSE', 4, 'Database Management Systems'],
        ['/\b(discrete\s*mathematics?|105404)\b/i', 'CSE', 4, 'Discrete Mathematics'],
        ['/\b(design\s*(?:and|&)?\s*analysis\s*of\s*algorithms?|\bdaa\b|105502)\b/i', 'CSE', 5, 'Design & Analysis of Algorithms'],
        ['/\b(formal\s*language.*automata|\bflat\b|theory\s*of\s*computation|105501)\b/i', 'CSE', 5, 'Formal Language & Automata Theory'],
        ['/\b(software\s*engineering|105602)\b/i', 'CSE', 6, 'Software Engineering'],
        ['/\b(computer\s*networks?|\bcn\b|105601)\b/i', 'CSE', 6, 'Computer Networks'],
        ['/\b(compiler\s*design|105603)\b/i', 'CSE', 6, 'Compiler Design'],
        ['/\b(machine\s*learning|artificial\s*intelligence|deep\s*learning|neural\s*network|cse\s*\(?\s*ai)\b/i', 'AI/ML', 5, 'AI & Machine Learning'],

        // Common Sem 3 Humanities / Bio / Math-III
        ['/\b(effective\s*technical\s*communication|technical\s*writing|humanities\s*[–\-]?\s*i)\b/i', 'CSE', 3, 'Effective Technical Communication'],
        ['/\b(biology\s*for\s*engineers?)\b/i', 'CSE', 3, 'Biology for Engineers'],
        ['/\b(math(?:ematics)?[\s\-]*(?:iii|3)\b|mathematics\s*3rd\s*sem)\b/i', 'ME', 3, 'Mathematics III'],

        // Civil Engineering (CE) Sem 3–8
        ['/\b(surveying\s*(?:and|&)?\s*geomatics?|geomatics)\b/i', 'CE', 3, 'Surveying & Geomatics'],
        ['/\b(computer\s*aided\s*civil|autocad)\b/i', 'CE', 3, 'Computer Aided Civil Engineering Drawing'],
        ['/\b(introduction\s*to\s*civil\s*engineering)\b/i', 'CE', 3, 'Introduction to Civil Engineering'],
        ['/\b(strength\s*of\s*materials|\bsom\b|solid\s*mechanics)\b/i', 'CE', 4, 'Strength of Materials'],
        ['/\b(structural\s*analysis)\b/i', 'CE', 5, 'Structural Analysis'],
        ['/\b(geotech(?:nical)?|soil\s*mechanics|foundation\s*eng)\b/i', 'CE', 5, 'Geotechnical Engineering'],
        ['/\b(concrete\s*technology|rcc|design\s*of\s*concrete)\b/i', 'CE', 5, 'Design of Concrete Structures'],
        ['/\b(hydrology|water\s*resources?|irrigation)\b/i', 'CE', 6, 'Hydrology & Water Resources'],
        ['/\b(transportation\s*eng|highway\s*eng)\b/i', 'CE', 6, 'Transportation Engineering'],
        ['/\b(environmental\s*eng|water\s*supply|solid\s*and\s*hazardous\s*waste)\b/i', 'CE', 7, 'Environmental & Solid Waste Engineering'],
        ['/\b(prestressed\s*concr|contract\s*22|construction\s*engineering\s*materials|economics\s*policies\s*in\s*india)\b/i', 'CE', 8, 'Civil Elective Paper'],

        // Mechanical Engineering (ME) Sem 3–8
        ['/\b(applied\s*thermodynamics)\b/i', 'ME', 4, 'Applied Thermodynamics'],
        ['/\b(thermodynamics)\b/i', 'ME', 3, 'Engineering Thermodynamics'],
        ['/\b(kinematics\s*of\s*machin|\bkom\b)\b/i', 'ME', 4, 'Kinematics of Machines'],
        ['/\b(dynamics\s*of\s*machin|\bdom\b)\b/i', 'ME', 5, 'Dynamics of Machines'],
        ['/\b(heat\s*transfer)\b/i', 'ME', 5, 'Heat & Mass Transfer'],
        ['/\b(design\s*of\s*machine\s*elements)\b/i', 'ME', 6, 'Design of Machine Elements'],
        ['/\b(manufacturing\s*technology)\b/i', 'ME', 5, 'Manufacturing Technology'],
        ['/\b(renewable\s*energy|automation\s*of\s*manufacturing)\b/i', 'ME', 6, 'ME Core Elective'],

        // Electrical & Electronics (EE / ECE) Sem 3–6
        ['/\b(network\s*theory|electric\s*circuits?)\b/i', 'EE', 3, 'Network Theory & Circuit Analysis'],
        ['/\b(analog\s*electronic\s*circuits?|analog\s*electronics|analogpart)\b/i', 'ECE', 3, 'Analog Electronic Circuits'],
        ['/\b(basic\s*electronics)\b/i', 'ECE', 3, 'Basic Electronics'],
        ['/\b(signals\s*(?:and|&)?\s*systems)\b/i', 'ECE', 3, 'Signals & Systems'],
        ['/\b(digital\s*(?:electronic|logic)|microprocessor)\b/i', 'ECE', 4, 'Digital Circuits & Microprocessors'],
        ['/\b(electrical\s*machines?|power\s*system|power\s*electronics)\b/i', 'EE', 4, 'Electrical Machines & Power Systems']
    ];

    foreach ($rules as $r) {
        if (preg_match($r[0], $text)) {
            return ['branch' => $r[1], 'sem' => $r[2], 'subject' => $r[3]];
        }
    }
    return null;
}

function classify_beu_resource(
    string $title,
    string $url,
    string $hint_cats = '',
    string $default_branch = 'AUTO',
    int $default_sem = 0,
    string $default_type = 'auto',
    bool $format_clean_title = false
): array {
    $norm = beu_normalize_media_url($url);
    $clean_src = beu_strip_seo_noise($title);
    // Normalize CamelCase into spaced words so regex matches MechanicalEngg -> Mechanical Engg cleanly
    $spaced_src = preg_replace('/([a-z])([A-Z])/', '$1 $2', $clean_src . ' ' . $hint_cats);
    $haystack = strtolower(trim($spaced_src));

    $official = beu_match_official_subject_map($haystack);

    // 1. Detect Branch (BEU Codes + Keywords + Official Curriculum Match)
    $branch = strtoupper(trim($default_branch));
    if ($branch === '' || $branch === 'AUTO') {
        $branch = '';
        if (preg_match('/\b(ai\s*\/?\s*ml|aiml|artificial intelligence|machine learning|deep learning|data science|iot.*cyber)\b/i', $haystack) || preg_match('/\b15[137]\d{3}\b/', $haystack)) {
            $branch = 'AI/ML';
        } elseif (preg_match('/\b(ece|electronics\s*&?\s*comm|vlsi|microprocessor|analog\s*comm|digital\s*comm|microwave|antenna|emft)\b/i', $haystack) || preg_match('/\b104\d{3}\b|\b159\d{3}\b|\b163\d{3}\b|\(104\)/', $haystack)) {
            $branch = 'ECE';
        } elseif (preg_match('/\b(eee?\b|electrical|power\s*system|power\s*electronics|electrical\s*machine|switchgear|high\s*voltage)\b/i', $haystack) || preg_match('/\b103\d{3}\b|\b110\d{3}\b|\(103\)/', $haystack)) {
            $branch = 'EE';
        } elseif (preg_match('/\b(me\b|mech(?:anical)?|thermodynamics|manufacturing|machine\s*element|kinematics|dynamics\s*of\s*machine|kom|dom|ic\s*engine|power\s*plant|automobile|renewable\s*energy|workshop)\b/i', $haystack) || preg_match('/\b102\d{3}\b|\b16[012]\d{3}\b|\(102\)/', $haystack)) {
            $branch = 'ME';
        } elseif (preg_match('/\b(ce\b|civil|ceca|geotech|structural|concrete|surveying|transportation|hydrology|irrigation|environmental\s*eng|autocad|soil\s*mechanic)\b/i', $haystack) || preg_match('/\b101\d{3}\b|\b119\d{3}\b|\(101\)/', $haystack)) {
            $branch = 'CE';
        } elseif (preg_match('/\b(cse|computer\s*science|data\s*structure|dsa|dbms|operating\s*system|compiler|automata|flat|software\s*eng|computer\s*network|coa\b|discrete\s*math|oop|pps|c\s*program)\b/i', $haystack) || preg_match('/\b105\d{3}\b|\b106\d{3}\b|\(105\)/', $haystack)) {
            $branch = 'CSE';
        } elseif ($official) {
            $branch = $official['branch'];
        } else {
            $branch = 'CSE';
        }
    }

    // 2. Detect Semester (1..8) — Honor explicit "Nth sem" in title first (since 1st-year common subjects swap Sem 1/2), else Official Map / subject code!
    $sem = ($default_sem >= 1 && $default_sem <= 8) ? $default_sem : 0;
    if ($sem === 0) {
        if (preg_match('/\b1\s*(?:st)?\s*(?:to|[-–\s])\s*8\s*(?:th)?\s*sem|\ball\s*sem/i', $haystack)) {
            $sem = 1;
        } elseif (preg_match('/\b([1-8])\s*(?:st|nd|rd|th)?\s*sem(?:ester)?\b/i', $haystack, $sm)) {
            $sem = (int)$sm[1];
        } elseif (preg_match('/\bsem(?:ester)?\s*[-_:#]?\s*([1-8])\b/i', $haystack, $sm)) {
            $sem = (int)$sm[1];
        } elseif ($official) {
            $sem = (int)$official['sem'];
        } elseif (preg_match('/\b(?:10[0-6]|110|119|15[1-9]|16[0-3])([1-8])\d{2}\b/', $haystack, $sm)) {
            $sem = (int)$sm[1];
        }
    }
    if ($sem < 1 || $sem > 8) $sem = 1;

    // 3. Detect Year / Session
    $paper_year = '2019-2025';
    if (preg_match('/\b(20(?:1[8-9]|2[0-9])(?:\s*[-–]\s*20(?:1[8-9]|2[0-9]|30))?)\b/', $clean_src . ' ' . $hint_cats, $ym)) {
        $paper_year = str_replace(' ', '', $ym[1]);
    }

    // 4. Strictly Separate Category from clean non-SEO title first!
    $type = strtolower(trim($default_type));
    if ($type === 'note') $type = 'notes';

    if ($norm['kind'] === 'youtube' || $norm['kind'] === 'video_url') {
        $type = 'video';
    } elseif ($type === '' || $type === 'auto') {
        $clean_low = strtolower($clean_src);
        $has_syllabus = (bool)preg_match('/\b(syllabus|curriculum|regulation|course\s*structure|scheme|1\s*to\s*8th?\s*sem|1\s+8\s*sem)\b/i', $clean_low . ' ' . $hint_cats);
        $has_book = (bool)preg_match('/\b(books?|textbooks?|workbook|reference\s*books?|handbooks?|editions?|volumes?|authors?|grewal|cormen|galvin|korth|tanenbaum|pressman|rajput|khurmi)\b/i', $clean_low);
        $has_solved = (bool)preg_match('/\b(solutions?|solved|organizer|answers?|question\s*bank)\b/i', $clean_low);
        $has_notes = (bool)preg_match('/\b(handwritten|lecture\s*notes?|notes?\b|units?\s*\d+|modules?\s*\d+|assignments?|lab\s*manuals?)\b/i', $clean_low);
        $has_pyq_paper = (bool)preg_match('/\b(pyqs?|question\s*papers?|previous\s*years?|mid\s*sem|end\s*sem|exam\s*papers?|\b10\d{4}\b)\b/i', $clean_low . ' ' . $hint_cats);

        if ($has_syllabus && !$has_solved && !$has_notes) {
            $type = 'syllabus';
        } elseif ($has_book && !$has_solved) {
            $type = 'book';
        } elseif ($has_notes && !$has_solved && stripos($clean_low, 'question paper') === false) {
            $type = 'notes';
        } elseif ($has_solved) {
            $type = 'organizer';
        } elseif ($has_pyq_paper) {
            $type = 'pyq';
        } else {
            $type = (stripos($hint_cats, 'PYQ') !== false) ? 'pyq' : 'notes';
        }
    }

    // 5. Clean Subject Name
    $subject = $official['subject'] ?? $clean_src;
    $subject = preg_replace('/\b(?:BEU|AKU|Patna|Bihar|Engineering|Previous Year|Question Paper|Solution|Solved|Organizer|Handwritten|Notes|Reference|Book|Official|Syllabus|PDF|Download|Batch|20\d{2})\b/i', '', (string)$subject);
    $subject = trim(preg_replace('/\s+/', ' ', (string)$subject), " \t\n\r:-–|,()•/");
    if (mb_strlen($subject) < 3) {
        $subject = $official['subject'] ?? "BEU $branch Sem-$sem";
    }
    if (mb_strlen($subject) > 90) {
        $subject = mb_substr($subject, 0, 90);
    }

    $final_title = $format_clean_title
        ? beu_clean_human_title($clean_src, $branch, $sem, $type, $paper_year, $subject)
        : mb_substr(preg_replace('/\s+/', ' ', $clean_src) ?: "BEU $branch Sem-$sem " . ucfirst($type), 0, 200);

    return [
        'title' => $final_title,
        'subject' => $subject,
        'branch' => $branch,
        'semester' => $sem,
        'paper_year' => $paper_year,
        'type' => $type,
        'doc_category' => ($type === 'video' ? 'notes' : $type),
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
                        $items[] = [
                            'title' => preg_replace('/\.pdf$/i', '', $entry_name),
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
                    $resolved = ($idx < 12) ? beu_fetch_drive_file_title($file_id) : '';
                    $items[] = [
                        'title' => $resolved ?: (($folder_title ?: 'BEU Drive Resource') . ' #' . ($idx + 1)),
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
                    $resolved_title = $title ?: 'BEU Resource';
                    if (beu_needs_title_cleanup($resolved_title) && $norm['kind'] === 'drive_pdf' && !empty($norm['file_id']) && count($items) < 25) {
                        $dt = beu_fetch_drive_file_title($norm['file_id']);
                        if ($dt !== '') $resolved_title = $dt;
                    }
                    $items[] = [
                        'title' => $resolved_title,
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

/**
 * Universal Any-Site Scraper: Paste ANY site URL -> extracts ALL Google Drive files/folders & PDFs
 * preserving exact link names / page titles, across Blogger, WordPress, GitHub Pages, or raw HTML!
 */
function scrape_any_webpage_resources(string $target_url, int $max_subpages = 4, bool $resolve_generic_names = true): array {
    $target_url = trim($target_url);
    if (!preg_match('~^https?://~i', $target_url)) return [];

    $parsed = parse_url($target_url);
    $origin = ($parsed['scheme'] ?? 'https') . '://' . ($parsed['host'] ?? '');
    $host = strtolower($parsed['host'] ?? '');

    if (stripos($host, 'drive.google.com') !== false && stripos($target_url, 'folder') !== false) {
        return scrape_google_drive_folder($target_url, 1);
    }

    $items = [];
    $seen = [];
    $drive_lookups = 0;

    $add_hit = function(string $title, string $url, string $cats, string $source) use (&$items, &$seen, &$drive_lookups, $resolve_generic_names) {
        $norm = beu_normalize_media_url($url);
        if ($norm['kind'] === 'drive_folder') {
            foreach (scrape_google_drive_folder($norm['url'], 1, $title . ' ' . $cats) as $fi) {
                if (!isset($seen[$fi['url']])) {
                    $seen[$fi['url']] = true;
                    $fi['source'] = $source;
                    $items[] = $fi;
                }
            }
            return;
        }
        if ($norm['url'] === '' || isset($seen[$norm['url']])) return;
        $seen[$norm['url']] = true;

        $t = html_entity_decode(trim(strip_tags($title)), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        if ($resolve_generic_names && ($t === '' || beu_needs_title_cleanup($t)) && $norm['kind'] === 'drive_pdf' && !empty($norm['file_id']) && $drive_lookups < 18) {
            $fetched = beu_fetch_drive_file_title($norm['file_id']);
            if ($fetched !== '') $t = $fetched;
            $drive_lookups++;
        }
        $items[] = [
            'title' => $t ?: 'Study Resource',
            'cats' => $cats,
            'url' => $norm['url'],
            'source' => $source
        ];
    };

    // If root Blogger URL, leverage full Blogger JSON feed too
    $path = $parsed['path'] ?? '/';
    if (($path === '' || $path === '/') && stripos($host, 'github') === false) {
        $blogger_hits = scrape_blogger_json_feed($origin, 2);
        foreach ($blogger_hits as $bh) $add_hit($bh['title'], $bh['url'], $bh['cats'], $host);
        // Try WordPress REST API too
        $wp_raw = beu_importer_http_get($origin . '/wp-json/wp/v2/posts?per_page=30&_fields=title,content', 7);
        $wp_posts = $wp_raw ? json_decode($wp_raw, true) : null;
        if (is_array($wp_posts)) {
            foreach ($wp_posts as $wp) {
                $wt = strip_tags($wp['title']['rendered'] ?? '');
                $wc = $wp['content']['rendered'] ?? '';
                if (preg_match_all('~<a\b[^>]*href=["\']([^"\']+)["\'][^>]*>(.*?)</a>~is', $wc, $am, PREG_SET_ORDER)) {
                    foreach ($am as $a) {
                        if (preg_match('~(drive\.google\.com|docs\.google\.com|\.pdf\b|youtu\.?be|youtube\.com)~i', $a[1])) {
                            $lbl = trim(strip_tags($a[2]));
                            $use_t = ($lbl !== '' && !beu_needs_title_cleanup($lbl)) ? "$wt — $lbl" : $wt;
                            $add_hit($use_t, $a[1], $wt, $host);
                        }
                    }
                }
            }
        }
    }

    // Direct HTML Crawl + up to N same-origin linked pages
    $queue = [$target_url];
    $visited_pages = [];
    while (!empty($queue) && count($visited_pages) <= $max_subpages) {
        $cur = array_shift($queue);
        if (isset($visited_pages[$cur])) continue;
        $visited_pages[$cur] = true;

        $html = beu_importer_http_get($cur, 9);
        if (!$html) continue;

        $page_title = '';
        if (preg_match('/<h1[^>]*>(.*?)<\/h1>/is', $html, $hm)) $page_title = trim(strip_tags($hm[1]));
        elseif (preg_match('/<title[^>]*>(.*?)<\/title>/is', $html, $tm)) $page_title = trim(strip_tags($tm[1]));

        // Extract labeled anchors & iframes first (preserving exact name!)
        if (preg_match_all('~<a\b[^>]*href=["\']([^"\']+)["\'][^>]*>(.*?)</a>~is', $html, $anchors, PREG_SET_ORDER)) {
            foreach ($anchors as $a) {
                $href = html_entity_decode(trim($a[1]), ENT_QUOTES | ENT_HTML5, 'UTF-8');
                $atext = preg_replace('/\s+/', ' ', trim(strip_tags($a[2])));
                if (preg_match('~^(?:https?:)?//(?:drive\.google\.com|docs\.google\.com|youtu\.be|youtube\.com)~i', $href) || preg_match('~\.pdf(\?.*)?$~i', $href)) {
                    if (str_starts_with($href, '//')) $href = 'https:' . $href;
                    $best_name = (!beu_needs_title_cleanup($atext)) ? $atext : ($page_title ?: $atext);
                    $add_hit($best_name, $href, $page_title, $host);
                } elseif (count($visited_pages) + count($queue) <= $max_subpages && preg_match('~^https?://' . preg_quote($host, '~') . '/~i', $href)) {
                    if (!preg_match('~\.(?:jpg|jpeg|png|webp|css|js|svg|ico)$~i', $href) && !isset($visited_pages[$href])) {
                        $queue[] = $href;
                    }
                }
            }
        }

        // Catch bare Drive / PDF URLs inside JS variables or <iframe src="...">
        if (preg_match_all('~https?://drive\.google\.com/(?:file/d/|open\?id=|drive/folders/)[^\s"\'<>\\)]+~i', $html, $raw_dm)) {
            foreach ($raw_dm[0] as $du) {
                $add_hit($page_title ?: 'Drive Document', $du, $page_title, $host);
            }
        }
    }

    return $items;
}

/**
 * Topic / Keyword Global Web & Drive Scraper:
 * Searches DuckDuckGo Web/Drive, GitHub API, Internet Archive API & BEU Catalog for free resources on ANY topic (e.g. "Thermodynamics").
 */
function search_web_beu_drive_resources(string $topic_query, int $limit = 35): array {
    $topic_query = trim($topic_query);
    if ($topic_query === '') return ['items' => [], 'sources' => [], 'warnings' => []];

    $results = [];
    $seen = [];
    $sources_meta = ['BEU Catalog' => 0, 'GitHub Repos' => 0, 'Internet Archive' => 0, 'Web / Google Drive' => 0];
    $warnings = [];
    $drive_lookups = 0;

    $add_res = function(string $title, string $url, string $cats, string $source_label, string $bucket) use (&$results, &$seen, &$sources_meta, &$drive_lookups, $limit) {
        if (count($results) >= $limit) return;
        $norm = beu_normalize_media_url($url);
        if ($norm['kind'] === 'drive_folder') {
            foreach (scrape_google_drive_folder($norm['url'], 0, $title . ' ' . $cats) as $fi) {
                if (count($results) >= $limit || isset($seen[$fi['url']])) continue;
                $seen[$fi['url']] = true;
                $cls = classify_beu_resource($fi['title'], $fi['url'], $fi['cats'], 'AUTO', 0, 'auto', true);
                $cls['source'] = $source_label;
                $results[] = $cls;
                $sources_meta[$bucket] = ($sources_meta[$bucket] ?? 0) + 1;
            }
            return;
        }
        if ($norm['url'] === '' || isset($seen[$norm['url']])) return;
        $seen[$norm['url']] = true;

        $use_title = trim(strip_tags($title));
        if ($norm['kind'] === 'drive_pdf' && !empty($norm['file_id']) && beu_needs_title_cleanup($use_title) && $drive_lookups < 12) {
            $dt = beu_fetch_drive_file_title($norm['file_id']);
            if ($dt !== '') $use_title = $dt;
            $drive_lookups++;
        }
        $cls = classify_beu_resource($use_title, $norm['url'], $cats, 'AUTO', 0, 'auto', true);
        $cls['source'] = $source_label;
        $results[] = $cls;
        $sources_meta[$bucket] = ($sources_meta[$bucket] ?? 0) + 1;
    };

    // 1. Local Verified Curated Catalog & Live beubihar.org.in query match
    $kw = strtolower($topic_query);
    if (function_exists('get_beu_curated_pyq_catalog')) {
        foreach (get_beu_curated_pyq_catalog() as $row) {
            if (stripos($row['title'] . ' ' . ($row['cats'] ?? ''), $kw) !== false) {
                $add_res($row['title'], $row['url'], $row['cats'] ?? '', $row['source'] ?? 'BEU Catalog', 'BEU Catalog');
            }
        }
    }
    $blog_search = beu_importer_http_get('https://www.beubihar.org.in/feeds/posts/default?alt=json&q=' . urlencode($topic_query) . '&max-results=25', 6);
    if ($blog_search) {
        $bj = json_decode($blog_search, true);
        foreach (($bj['feed']['entry'] ?? []) as $e) {
            $t = $e['title']['$t'] ?? '';
            $h = ($e['content']['$t'] ?? '') . ' ' . ($e['summary']['$t'] ?? '');
            if (preg_match_all('~https?://drive\.google\.com/(?:file/d/|open\?id=|drive/folders/)[^\s"\'<>\\)]+~i', $h, $dm)) {
                foreach ($dm[0] as $du) $add_res($t, $du, $t, 'beubihar.org.in', 'BEU Catalog');
            }
        }
    }

    // 2. GitHub Public Repositories Search API (Engineering Notes, BEU/AKU & PDF links)
    $gh_raw = beu_importer_http_get('https://api.github.com/search/repositories?q=' . urlencode($topic_query . ' notes OR engineering OR BEU OR pdf') . '&sort=stars&per_page=6', 7);
    if ($gh_raw) {
        $gj = json_decode($gh_raw, true);
        foreach (($gj['items'] ?? []) as $repo) {
            $full = $repo['full_name'] ?? '';
            $def_br = $repo['default_branch'] ?? 'main';
            $rd_raw = beu_importer_http_get("https://raw.githubusercontent.com/{$full}/{$def_br}/README.md", 5);
            if ($rd_raw) {
                if (preg_match_all('~\[([^\]]+)\]\((https?://(?:drive\.google\.com|[^\s\)]+\.pdf)[^\s\)]*)\)~i', $rd_raw, $rm, PREG_SET_ORDER)) {
                    foreach ($rm as $r) {
                        $add_res($r[1], $r[2], ($repo['description'] ?? '') . ' ' . $topic_query, "GitHub: $full", 'GitHub Repos');
                    }
                }
                if (preg_match_all('~https?://drive\.google\.com/(?:file/d/|drive/folders/)[^\s"\'<>\\)]+~i', $rd_raw, $gm)) {
                    foreach ($gm[0] as $gu) {
                        $add_res(($repo['name'] ?? $topic_query) . ' Notes/PDF', $gu, $repo['description'] ?? $topic_query, "GitHub: $full", 'GitHub Repos');
                    }
                }
            }
        }
    }

    // 3. Internet Archive Free Textbooks & Engineering PDFs API
    $ia_q = 'title:(' . $topic_query . ') AND (subject:(engineering OR textbook OR notes) OR engineering) AND mediatype:texts AND format:PDF';
    $ia_raw = beu_importer_http_get('https://archive.org/advancedsearch.php?q=' . urlencode($ia_q) . '&fl[]=identifier,title,subject,year&rows=8&page=1&output=json', 7);
    if ($ia_raw) {
        $iaj = json_decode($ia_raw, true);
        foreach (($iaj['response']['docs'] ?? []) as $doc) {
            $id = $doc['identifier'] ?? '';
            $t = $doc['title'] ?? '';
            if ($id && $t) {
                $add_res($t . ' Textbook PDF', "https://archive.org/download/$id/$id.pdf", $topic_query . ' book', 'Archive.org Free Library', 'Internet Archive');
            }
        }
    }

    // 4. Web Search for Shared Google Drive Files (DuckDuckGo Lite — zero CAPTCHA bypass; clean fallback if blocked)
    $ddg_html = beu_importer_http_get('https://lite.duckduckgo.com/lite/?q=' . urlencode('"' . $topic_query . '" site:drive.google.com'), 8);
    if ($ddg_html && stripos($ddg_html, 'captcha') === false && stripos($ddg_html, 'bot') === false) {
        if (preg_match_all('~href=["\']([^"\']*drive\.google\.com[^"\']*)["\'][^>]*>(.*?)</a>~is', $ddg_html, $dm, PREG_SET_ORDER)) {
            foreach ($dm as $d) {
                $url = html_entity_decode($d[1], ENT_QUOTES | ENT_HTML5, 'UTF-8');
                if (preg_match('/uddg=([^&]+)/', $url, $um)) $url = urldecode($um[1]);
                $ttl = trim(strip_tags($d[2]));
                $add_res($ttl ?: "$topic_query Drive PDF", $url, $topic_query . ' handwritten notes book', 'Web Drive Index', 'Web / Google Drive');
            }
        }
    } else {
        $warnings[] = 'Web search engine throttled automated query; showing direct GitHub, BEU Catalog & Archive.org open PDF results.';
    }

    return ['items' => $results, 'sources' => $sources_meta, 'warnings' => $warnings];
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
                    'title' => trim($row[1]) . ' Previous Year Question Paper',
                    'cats' => 'PYQ Question Paper, ' . trim($row[1]),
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

    if ($include_curated && function_exists('get_beu_curated_pyq_catalog')) $add_batch(get_beu_curated_pyq_catalog());
    if ($include_beubihar) $add_batch(scrape_blogger_json_feed('https://www.beubihar.org.in', 4));
    if ($include_github_pyq) $add_batch(scrape_github_beu_pyq_app());
    if ($custom_blog_url !== '') {
        $add_batch(scrape_any_webpage_resources($custom_blog_url, 4, true));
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

        if (preg_match('/\[([^\]]+)\]\((https?:\/\/[^\s\)]+)\)/i', $line, $m)) {
            $title = trim($m[1]);
            $url = trim($m[2]);
        } elseif (preg_match('/href=["\'](https?:\/\/[^"\']+)["\'][^>]*>([^<]+)</i', $line, $m)) {
            $url = trim($m[1]);
            $title = trim($m[2]);
        } elseif (strpos($line, '|') !== false || strpos($line, "\t") !== false) {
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
        } elseif (preg_match('/(https?:\/\/[^\s<>"\']+)/i', $line, $um)) {
            $url = trim($um[1], ",;");
            $title = trim(str_replace($um[0], '', $line), " \t-:|,•*");
        }

        if ($url === '') continue;
        $norm = beu_normalize_media_url($url);

        if ($norm['kind'] === 'drive_folder') {
            foreach (scrape_google_drive_folder($norm['url'], 1, $title) as $fi) {
                if (isset($seen[$fi['url']])) continue;
                $seen[$fi['url']] = true;
                $raw_entries[] = classify_beu_resource($fi['title'], $fi['url'], $fi['cats'], $row_branch, $row_sem, $default_type, true);
            }
            continue;
        }

        if ($norm['url'] === '' || isset($seen[$norm['url']])) continue;
        $seen[$norm['url']] = true;

        if (($title === '' || beu_needs_title_cleanup($title)) && $norm['kind'] === 'drive_pdf' && !empty($norm['file_id']) && $resolve_bare_drive_titles && $bare_title_lookups < 15) {
            $fetched = beu_fetch_drive_file_title($norm['file_id']);
            if ($fetched !== '') $title = $fetched;
            $bare_title_lookups++;
        }

        $raw_entries[] = classify_beu_resource($title, $norm['url'], $cats, $row_branch, $row_sem, $default_type, true);
    }

    return $raw_entries;
}

function find_matching_courses_for_item(array $all_courses, string $branch, int $sem, string $subject, string $title): array {
    $matched_ids = [];
    $hay = strtolower($subject . ' ' . $title);

    foreach ($all_courses as $c) {
        $cid = (int)$c['id'];
        $courseText = strtolower(($c['title'] ?? '') . ' ' . ($c['category'] ?? '') . ' ' . ($c['description'] ?? ''));

        $branchMatch = false;
        if ($branch === 'CSE' && preg_match('/\bcse\b|computer|dsa|programming|c 100201|pps|basic electrical|bee 100101/', $courseText)) $branchMatch = true;
        elseif ($branch === 'CE' && preg_match('/\bce\b|civil|basic electrical|bee 100101/', $courseText)) $branchMatch = true;
        elseif ($branch === 'ME' && preg_match('/\bme\b|mechanical|thermodynamics|programming|pps/', $courseText)) $branchMatch = true;
        elseif (($branch === 'EE' || $branch === 'ECE') && preg_match('/electrical|ece|\bee\b|circuit|bee 100101/', $courseText)) $branchMatch = true;
        elseif ($branch === 'AI/ML' && preg_match('/\bai\b|aiml|\bcse\b|dsa/', $courseText)) $branchMatch = true;
        if (!$branchMatch) continue;

        $semOk = false;
        if (preg_match("/sem[- ]*$sem\b/", $courseText)) $semOk = true;
        elseif ($sem <= 2 && preg_match('/sem\s*1\s*[&\/]\s*2|1st\s*year/', $courseText)) $semOk = true;
        elseif (($sem === 3 || $sem === 4) && preg_match('/sem\s*3\s*[\/–-]\s*[45]/', $courseText)) $semOk = true;
        elseif (($sem >= 3 && $sem <= 5) && preg_match('/sem\s*3[–-]5/', $courseText)) $semOk = true;

        if (!$semOk && (
            (strpos($hay, 'dsa') !== false && strpos($courseText, 'dsa') !== false) ||
            (strpos($hay, 'thermo') !== false && strpos($courseText, 'thermo') !== false) ||
            ((strpos($hay, 'electrical') !== false || strpos($hay, 'bee') !== false) && strpos($courseText, 'electrical') !== false) ||
            ((strpos($hay, 'programming') !== false || strpos($hay, 'pps') !== false) && strpos($courseText, 'programming') !== false)
        )) {
            $semOk = true;
        }
        if ($semOk) $matched_ids[] = $cid;
    }
    return array_values(array_unique($matched_ids));
}

function auto_import_items_to_db(
    PDO $db,
    array $classified_items,
    bool $sync_to_courses = true,
    bool $mark_free_preview = true
): array {
    ensure_beu_library_schema($db);
    try {
        if (DB_TYPE === 'sqlite') {
            $cols = array_column($db->query("PRAGMA table_info(organizers_db)")->fetchAll(), 'name');
            if (!in_array('source_site', $cols, true)) $db->exec("ALTER TABLE organizers_db ADD COLUMN source_site TEXT DEFAULT ''");
        } else {
            $cols = array_column($db->query("SHOW COLUMNS FROM organizers_db")->fetchAll(), 'Field');
            if (!in_array('source_site', $cols, true)) $db->exec("ALTER TABLE organizers_db ADD COLUMN source_site VARCHAR(120) DEFAULT ''");
        }
    } catch (Exception $e) {}

    $stats = [
        'imported_syllabus' => 0,
        'imported_pyqs' => 0,
        'imported_organizers' => 0,
        'imported_notes' => 0,
        'imported_books' => 0,
        'imported_videos' => 0,
        'courses_created' => 0,
        'chapters_created' => 0,
        'paid_course_links' => 0,
        'skipped_duplicates' => 0,
        'total_processed' => 0
    ];
    if (empty($classified_items)) return $stats;

    $existing_orgs = [];
    foreach ($db->query("SELECT file_url FROM organizers_db")->fetchAll(PDO::FETCH_COLUMN) as $u) {
        if ($u) $existing_orgs[trim((string)$u)] = true;
    }
    $existing_course_notes = [];
    foreach ($db->query("SELECT ch.course_id, n.pdf_url FROM notes n JOIN chapters ch ON ch.id = n.chapter_id WHERE n.pdf_url IS NOT NULL")->fetchAll() as $row) {
        $existing_course_notes[$row['course_id'] . '|' . trim((string)$row['pdf_url'])] = true;
    }
    $existing_course_videos = [];
    foreach ($db->query("SELECT ch.course_id, v.video_url FROM videos v JOIN chapters ch ON ch.id = v.chapter_id WHERE v.video_url IS NOT NULL")->fetchAll() as $row) {
        $existing_course_videos[$row['course_id'] . '|' . trim((string)$row['video_url'])] = true;
    }

    $all_courses = $db->query("SELECT id, title, category, description, price FROM courses ORDER BY id ASC")->fetchAll();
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

    $get_or_create_study_hub = function(string $branch, int $sem) use ($db, &$course_cache, &$stats, &$all_courses, $cover_map, $branch_labels): int {
        $key = $branch . '|S' . $sem;
        if (isset($course_cache[$key])) return $course_cache[$key];

        $target_title = "BEU $branch Sem-$sem Study Hub & PYQ Pack";
        foreach ($all_courses as $c) {
            if (strcasecmp($c['title'], $target_title) === 0) {
                $course_cache[$key] = (int)$c['id'];
                return (int)$c['id'];
            }
        }
        $cat = $branch_labels[$branch] ?? "BEU $branch";
        $img = $cover_map[$branch] ?? 'dsa_cover.jpg';
        $desc = "Bihar Engineering University $branch Semester $sem Syllabus, PYQ Papers, Solved Organizers, Handwritten Notes & Books.";
        $db->prepare("INSERT INTO courses (title, mrp, price, category, description, image) VALUES (?, 499, 0, ?, ?, ?)")
           ->execute([$target_title, $cat, $desc, $img]);
        $cid = (int)$db->lastInsertId();
        $all_courses[] = ['id' => $cid, 'title' => $target_title, 'category' => $cat, 'description' => $desc, 'price' => 0];
        $stats['courses_created']++;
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

    $ins_org = $db->prepare("INSERT INTO organizers_db (branch, semester, subject, title, paper_year, file_url, doc_category, source_site) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
    $ins_note = $db->prepare("INSERT INTO notes (chapter_id, title, filename, pdf_url, is_free_preview, doc_category) VALUES (?, ?, 'LINKED', ?, ?, ?)");
    $ins_vid = $db->prepare("INSERT INTO videos (chapter_id, title, filename, video_url, is_free_preview) VALUES (?, ?, 'LINKED', ?, ?)");

    $cat_chap_titles = [
        'syllabus' => 'Official BEU / AKU Syllabus PDFs',
        'pyq' => 'Previous Year Question Papers (PYQ)',
        'organizer' => 'Solved Organizers & Question Banks',
        'notes' => 'Handwritten Notes & Lecture PDFs',
        'book' => 'Reference Textbooks & Books'
    ];

    foreach ($classified_items as $item) {
        if (empty($item['url'])) continue;
        $url = trim($item['url']);
        if (beu_is_non_btech_junk((string)($item['title'] ?? '') . ' ' . (string)($item['cats'] ?? ''))) continue;
        $branch = in_array($item['branch'] ?? '', ['CSE','CE','ME','EE','ECE','AI/ML'], true) ? $item['branch'] : 'CSE';
        $sem = max(1, min(8, intval($item['semester'] ?? 1)));
        $type = strtolower((string)($item['type'] ?? 'organizer'));
        if ($type === 'note') $type = 'notes';
        if (!in_array($type, ['syllabus', 'pyq', 'organizer', 'notes', 'book', 'video'], true)) $type = 'organizer';
        $subject = trim((string)($item['subject'] ?? ''));
        $year = trim((string)($item['paper_year'] ?? '2019-2025'));
        $src_site = trim((string)($item['source'] ?? 'BEU Crawler'));
        $title = beu_clean_human_title((string)($item['title'] ?? ''), $branch, $sem, $type, $year, $subject);
        $free_flag = $mark_free_preview ? 1 : 0;
        $stats['total_processed']++;
        $did_something = false;

        if ($type === 'video') {
            $target_courses = find_matching_courses_for_item($all_courses, $branch, $sem, $subject, $title);
            foreach ($target_courses as $tcid) {
                if (!isset($existing_course_videos[$tcid . '|' . $url])) {
                    $chid = $get_or_create_chapter($tcid, "Sem $sem Video Lectures");
                    $ins_vid->execute([$chid, $title, $url, $free_flag]);
                    $existing_course_videos[$tcid . '|' . $url] = true;
                    $stats['imported_videos']++;
                    $did_something = true;
                }
            }
        } else {
            // Store ALL 5 clean library PDF categories in `organizers_db` strictly by Branch x Sem x Category (zero course spam!)
            if (!isset($existing_orgs[$url])) {
                $ins_org->execute([$branch, $sem, $subject ?: $title, $title, $year, $url, $type, $src_site]);
                $existing_orgs[$url] = true;
                if ($type === 'syllabus') $stats['imported_syllabus']++;
                elseif ($type === 'pyq') $stats['imported_pyqs']++;
                elseif ($type === 'notes') $stats['imported_notes']++;
                elseif ($type === 'book') $stats['imported_books']++;
                else $stats['imported_organizers']++;
                $did_something = true;
            }

            // Only attach to EXISTING real Admin-created courses (never auto-create spam Study Hub courses)
            if ($sync_to_courses) {
                $matched = find_matching_courses_for_item($all_courses, $branch, $sem, $subject, $title);
                $chap_label = $cat_chap_titles[$type] ?? 'Study Material PDFs';
                foreach ($matched as $tcid) {
                    $is_spam = false;
                    foreach ($all_courses as $c) {
                        if ((int)$c['id'] === $tcid && floatval($c['price'] ?? 0) <= 0 && stripos($c['title'] ?? '', 'Study Hub & PYQ Pack') !== false) {
                            $is_spam = true;
                        }
                    }
                    if ($is_spam) continue;
                    if (!isset($existing_course_notes[$tcid . '|' . $url])) {
                        $chid = $get_or_create_chapter($tcid, $chap_label);
                        $ins_note->execute([$chid, $title, $url, $free_flag, $type]);
                        $existing_course_notes[$tcid . '|' . $url] = true;
                        foreach ($all_courses as $c) {
                            if ((int)$c['id'] === $tcid && floatval($c['price'] ?? 0) > 0) $stats['paid_course_links']++;
                        }
                        $did_something = true;
                    }
                }
            }
        }

        if (!$did_something) $stats['skipped_duplicates']++;
    }

    return $stats;
}

/**
 * Audits, renames ugly/generic filenames, removes duplicate URLs, fixes Branch/Sem/Category,
 * and attaches matched free resources inside Paid Courses automatically!
 */
function reclassify_existing_library_items(PDO $db, bool $resolve_drive_names = true): array {
    ensure_beu_library_schema($db);
    try {
        if (DB_TYPE === 'sqlite') {
            $cols = array_column($db->query("PRAGMA table_info(organizers_db)")->fetchAll(), 'name');
            if (!in_array('source_site', $cols, true)) $db->exec("ALTER TABLE organizers_db ADD COLUMN source_site TEXT DEFAULT ''");
        } else {
            $cols = array_column($db->query("SHOW COLUMNS FROM organizers_db")->fetchAll(), 'Field');
            if (!in_array('source_site', $cols, true)) $db->exec("ALTER TABLE organizers_db ADD COLUMN source_site VARCHAR(120) DEFAULT ''");
        }
    } catch (Exception $e) {}
    $renamed_orgs = 0;
    $renamed_notes = 0;
    $removed_dups = 0;
    $synced_paid = 0;
    $drive_lookups = 0;

    $curated_by_url = [];
    if (function_exists('get_beu_curated_pyq_catalog')) {
        foreach (get_beu_curated_pyq_catalog() as $crow) {
            $curated_by_url[trim($crow['url'])] = $crow;
        }
    }

    $orgs = $db->query("SELECT * FROM organizers_db ORDER BY id ASC")->fetchAll();
    $seen_org_urls = [];
    $up_org = $db->prepare("UPDATE organizers_db SET branch = ?, semester = ?, subject = ?, title = ?, doc_category = ? WHERE id = ?");
    $del_org = $db->prepare("DELETE FROM organizers_db WHERE id = ?");

    $all_courses = $db->query("SELECT id, title, category, description, price FROM courses ORDER BY id ASC")->fetchAll();
    $existing_cn = [];
    foreach ($db->query("SELECT ch.course_id, n.pdf_url FROM notes n JOIN chapters ch ON ch.id = n.chapter_id WHERE n.pdf_url IS NOT NULL")->fetchAll() as $r) {
        $existing_cn[$r['course_id'] . '|' . trim((string)$r['pdf_url'])] = true;
    }

    foreach ($orgs as $o) {
        $u = trim((string)$o['file_url']);
        if ($u !== '' && isset($seen_org_urls[$u])) {
            $del_org->execute([$o['id']]);
            $removed_dups++;
            continue;
        }
        $seen_org_urls[$u] = true;

        if (beu_is_non_btech_junk($o['title'] . ' ' . $o['subject']) || strpos($u, '12zB8EIUT2sNVGJiHiSYAgkGX5Nv7dGb-') !== false) {
            $del_org->execute([$o['id']]);
            $removed_dups++;
            continue;
        }

        $orig_title_raw = (string)$o['title'];
        $src_title = beu_strip_seo_noise($orig_title_raw);
        // Do NOT feed old possibly-wrong branch/semester back into classifier!
        $cats_hint = isset($curated_by_url[$u]) ? ($curated_by_url[$u]['cats'] ?? '') : '';
        $is_explicit_pyq = (bool)preg_match('/(?:—|\-)\s*PYQ(?:\s*Paper)?\s*$/i', $orig_title_raw)
            || (($o['doc_category'] ?? '') === 'pyq' && !preg_match('/\b(notes?|syllabus|organizer|solved|solutions?|books?)\b/i', $src_title));
        if ($is_explicit_pyq && stripos($cats_hint, 'PYQ') === false) {
            $cats_hint = trim($cats_hint . ' PYQ');
        }
        // Resolve real Google Drive filename whenever title is missing, noisy, or generic multi-file post name!
        $looks_generic_batch = preg_match('/(?:Notes PDF|Question paper solution|Question Papers|Civil Engineering 8th Sem)/i', $src_title);
        if ($resolve_drive_names && (beu_needs_title_cleanup($src_title) || $looks_generic_batch) && $drive_lookups < 45) {
            $nm = beu_normalize_media_url($u);
            if ($nm['kind'] === 'drive_pdf' && !empty($nm['file_id'])) {
                $dt = beu_fetch_drive_file_title($nm['file_id']);
                if ($dt !== '' && !beu_is_non_btech_junk($dt)) $src_title = $dt;
                $drive_lookups++;
            }
        }

        $cls = classify_beu_resource($src_title, $u, $cats_hint, 'AUTO', 0, 'auto', true);
        $cat = in_array($cls['type'], ['pyq', 'organizer', 'syllabus', 'notes', 'book'], true) ? $cls['type'] : 'organizer';
        if ($o['title'] !== $cls['title'] || $o['branch'] !== $cls['branch'] || (int)$o['semester'] !== $cls['semester'] || ($o['doc_category'] ?? '') !== $cat || $o['subject'] !== $cls['subject']) {
            $up_org->execute([$cls['branch'], $cls['semester'], $cls['subject'], $cls['title'], $cat, $o['id']]);
            $renamed_orgs++;
        }

        if (strpos($u, 'http') === 0) {
            foreach (find_matching_courses_for_item($all_courses, $cls['branch'], $cls['semester'], $cls['subject'], $cls['title']) as $cid) {
                $is_paid = false;
                foreach ($all_courses as $c) { if ((int)$c['id'] === $cid && floatval($c['price']) > 0) $is_paid = true; }
                if ($is_paid && !isset($existing_cn[$cid . '|' . $u])) {
                    $ch_lbl = $cat === 'pyq' ? 'Previous Year Question Papers (PYQ)' : ($cat === 'syllabus' ? 'Official BEU / AKU Syllabus PDFs' : 'Solved Organizers & Question Banks');
                    $st = $db->prepare("SELECT id FROM chapters WHERE course_id = ? AND title = ? LIMIT 1");
                    $st->execute([$cid, $ch_lbl]);
                    $chid = (int)$st->fetchColumn();
                    if ($chid <= 0) {
                        $db->prepare("INSERT INTO chapters (course_id, title) VALUES (?, ?)")->execute([$cid, $ch_lbl]);
                        $chid = (int)$db->lastInsertId();
                    }
                    $db->prepare("INSERT INTO notes (chapter_id, title, filename, pdf_url, is_free_preview, doc_category) VALUES (?, ?, 'LINKED', ?, 1, ?)")
                       ->execute([$chid, $cls['title'], $u, $cat]);
                    $existing_cn[$cid . '|' . $u] = true;
                    $synced_paid++;
                }
            }
        }
    }

    $notes = $db->query("SELECT n.id, n.title, n.pdf_url, n.doc_category, c.title AS course_title, c.category AS course_cat FROM notes n JOIN chapters ch ON ch.id = n.chapter_id JOIN courses c ON c.id = ch.course_id")->fetchAll();
    $up_note = $db->prepare("UPDATE notes SET title = ?, doc_category = ? WHERE id = ?");
    foreach ($notes as $n) {
        $u = trim((string)($n['pdf_url'] ?? ''));
        $src_title = $n['title'];
        if ($u !== '' && isset($curated_by_url[$u]) && beu_needs_title_cleanup($src_title)) {
            $src_title = $curated_by_url[$u]['title'];
        }
        $cls = classify_beu_resource($src_title, $u ?: 'local.pdf', $n['course_title'] . ' ' . $n['course_cat'], 'AUTO', 0, 'auto', true);
        $cat = in_array($cls['type'], ['pyq', 'organizer', 'notes', 'book', 'syllabus'], true) ? $cls['type'] : 'notes';
        if ($n['title'] !== $cls['title'] || ($n['doc_category'] ?? '') !== $cat) {
            $up_note->execute([$cls['title'], $cat, $n['id']]);
            $renamed_notes++;
        }
    }

    return [
        'reclassified_organizers' => $renamed_orgs,
        'reclassified_notes' => $renamed_notes,
        'duplicates_removed' => $removed_dups,
        'synced_to_paid_courses' => $synced_paid
    ];
}
