<?php
// /pdf_stream.php — Range-Capable Secure In-App PDF Streamer (Immune to Vercel 4.5MB limit + Drive Confirm Bypass)
require_once __DIR__ . '/common/config.php';
@ini_set('display_errors', '0');

$user_id = intval($_SESSION['user_id'] ?? 0);
if ($user_id <= 0 && !is_admin_logged_in()) {
    http_response_code(401);
    die("Unauthorized: Please sign in.");
}
if (session_status() === PHP_SESSION_ACTIVE) session_write_close();

function beu_pdf_ca_file(): string {
    foreach (array_filter([getenv('SSL_CERT_FILE') ?: '', ini_get('curl.cainfo') ?: '', '/etc/pki/tls/certs/ca-bundle.crt', '/etc/ssl/certs/ca-certificates.crt', '/etc/ssl/cert.pem']) as $cand) {
        if (is_file($cand)) return $cand;
    }
    return '';
}

function beu_curl_fetch_range(string $url, ?string $rangeSpec = null, string $cookieJar = ''): array {
    $caFile = beu_pdf_ca_file();
    $ua = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 Chrome/124.0.0.0 Safari/537.36';
    $ch = curl_init($url);
    $opts = [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HEADER => true,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_MAXREDIRS => 6,
        CURLOPT_USERAGENT => $ua,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_SSL_VERIFYHOST => 2,
        CURLOPT_TIMEOUT => 24,
        CURLOPT_CONNECTTIMEOUT => 6,
        CURLOPT_BUFFERSIZE => 524288
    ];
    if (defined('CURL_HTTP_VERSION_2_0')) {
        $opts[CURLOPT_HTTP_VERSION] = CURL_HTTP_VERSION_2_0;
    }
    if ($cookieJar !== '') {
        $opts[CURLOPT_COOKIEJAR] = $cookieJar;
        $opts[CURLOPT_COOKIEFILE] = $cookieJar;
    }
    if ($caFile !== '') $opts[CURLOPT_CAINFO] = $caFile;
    if ($rangeSpec !== null && preg_match('/^\d+-\d*$/', $rangeSpec)) {
        $opts[CURLOPT_RANGE] = $rangeSpec;
    }
    curl_setopt_array($ch, $opts);
    $raw = curl_exec($ch);
    $hdrSize = (int)curl_getinfo($ch, CURLINFO_HEADER_SIZE);
    $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $ctype = strtolower((string)curl_getinfo($ch, CURLINFO_CONTENT_TYPE));
    $effUrl = (string)curl_getinfo($ch, CURLINFO_EFFECTIVE_URL);
    unset($ch);

    if ($raw === false) return ['ok' => false, 'code' => 0, 'ctype' => '', 'total' => 0, 'start' => 0, 'end' => 0, 'body' => '', 'eff_url' => ''];
    $hdrStr = substr($raw, 0, $hdrSize);
    $body = substr($raw, $hdrSize);

    // Parse total size from Content-Range (last redirect block wins)
    $total = 0; $start = 0; $end = max(0, strlen($body) - 1);
    if (preg_match_all('/^Content-Range:\s*bytes\s+(\d+)-(\d+)\/(\d+|\*)/im', $hdrStr, $rm, PREG_SET_ORDER)) {
        $last = end($rm);
        $start = (int)$last[1];
        $end = (int)$last[2];
        $total = ($last[3] !== '*') ? (int)$last[3] : ($end + 1);
    } elseif (preg_match_all('/^Content-Length:\s*(\d+)/im', $hdrStr, $lm, PREG_SET_ORDER)) {
        $last = end($lm);
        $total = (int)$last[1];
    }
    if ($total <= 0) $total = strlen($body);

    return [
        'ok' => ($code >= 200 && $code < 400 && $body !== ''),
        'code' => $code,
        'ctype' => $ctype,
        'total' => $total,
        'start' => $start,
        'end' => $end,
        'body' => $body,
        'eff_url' => $effUrl
    ];
}

function beu_resolve_gdrive_direct_url(string $drive_id, ?string $rangeSpec = null): array {
    $cachePath = sys_get_temp_dir() . '/beu_gd_url_' . preg_replace('/[^a-zA-Z0-9_-]/', '', $drive_id) . '.txt';
    if (is_file($cachePath) && (time() - @filemtime($cachePath)) < 300) {
        $cachedUrl = trim((string)@file_get_contents($cachePath));
        if ($cachedUrl !== '' && strpos($cachedUrl, 'https://') === 0) {
            $cachedRes = beu_curl_fetch_range($cachedUrl, $rangeSpec);
            if ($cachedRes['ok'] && stripos($cachedRes['ctype'], 'text/html') === false) {
                return $cachedRes;
            }
        }
        @unlink($cachePath);
    }

    $cookieJar = sys_get_temp_dir() . '/beu_gd_pdf_' . $drive_id . '_' . uniqid() . '.ck';
    $u1 = 'https://drive.usercontent.google.com/download?id=' . $drive_id . '&export=download&confirm=t';
    $res = beu_curl_fetch_range($u1, $rangeSpec, $cookieJar);

    // Check if Google returned an HTML virus-scan confirmation page instead of PDF
    if ($res['body'] !== '' && stripos($res['ctype'], 'text/html') !== false) {
        if (preg_match('/confirm=([0-9A-Za-z_-]+)/i', $res['body'], $cm)) {
            $uuid = preg_match('/name="uuid"\s+value="([^"]+)"/i', $res['body'], $um) ? $um[1] : '';
            $u2 = 'https://drive.usercontent.google.com/download?id=' . urlencode($drive_id)
                . '&export=download&confirm=' . urlencode($cm[1])
                . ($uuid !== '' ? '&uuid=' . urlencode($uuid) : '');
            $res = beu_curl_fetch_range($u2, $rangeSpec, $cookieJar);
        } else {
            $u3 = 'https://drive.google.com/uc?export=download&id=' . $drive_id . '&confirm=t';
            $res = beu_curl_fetch_range($u3, $rangeSpec, $cookieJar);
        }
    }
    @unlink($cookieJar);
    if ($res['ok'] && stripos($res['ctype'], 'text/html') === false && !empty($res['eff_url'])) {
        @file_put_contents($cachePath, $res['eff_url']);
    }
    return $res;
}

function send_pdf_stream_headers(string $filename, int $len, bool $partial = false, int $start = 0, int $end = 0, int $total = 0): void {
    if (ob_get_level()) ob_end_clean();
    if ($partial) {
        http_response_code(206);
        header("Content-Range: bytes {$start}-{$end}/{$total}");
    } else {
        http_response_code(200);
    }
    header("Content-Type: application/pdf");
    header("Accept-Ranges: bytes");
    header("Content-Length: " . $len);
    header("Content-Disposition: inline; filename=\"" . $filename . "\"");
    header("Cache-Control: private, max-age=600");
    header("X-Content-Type-Options: nosniff");
    header("X-Frame-Options: SAMEORIGIN");
}

function resolve_requested_range(): ?string {
    if (!empty($_GET['r']) && preg_match('/^\d+-\d+$/', trim((string)$_GET['r']))) {
        return trim((string)$_GET['r']);
    }
    if (!empty($_SERVER['HTTP_RANGE']) && preg_match('/bytes=(\d+)-(\d*)/i', $_SERVER['HTTP_RANGE'], $m)) {
        return $m[1] . '-' . $m[2];
    }
    return null;
}

$note_id = intval($_GET['note_id'] ?? 0);
$drive_id = trim((string)($_GET['drive_id'] ?? ''));
$is_meta = !empty($_GET['meta']);
$req_range = resolve_requested_range();

// Mode 1: Protected Google Drive PDF ID (from Library / Syllabus / Organizers / Notes)
if ($drive_id !== '' && preg_match('/^[a-zA-Z0-9_-]{12,80}$/', $drive_id)) {
    if ($is_meta) {
        $probe = beu_resolve_gdrive_direct_url($drive_id, '0-65535');
        header('Content-Type: application/json; charset=UTF-8');
        if (!$probe['ok'] || stripos($probe['ctype'], 'text/html') !== false || strpos(substr($probe['body'], 0, 64), '%PDF') === false) {
            echo json_encode(['ok' => false, 'message' => 'PDF could not be read from cloud storage (file missing or restricted).']);
            exit;
        }
        echo json_encode([
            'ok' => true,
            'length' => $probe['total'],
            'head_b64' => base64_encode($probe['body'])
        ]);
        exit;
    }

    $res = beu_resolve_gdrive_direct_url($drive_id, $req_range);
    if (!$res['ok'] || stripos($res['ctype'], 'text/html') !== false) {
        http_response_code(502);
        die("Unable to load PDF from Drive.");
    }
    $len = strlen($res['body']);
    $isPartial = ($req_range !== null && $res['code'] === 206);
    send_pdf_stream_headers('beu-study.pdf', $len, $isPartial, $res['start'], $res['end'], $res['total']);
    echo $res['body'];
    exit;
}

if ($note_id <= 0) {
    http_response_code(400);
    die("Bad Request: Invalid note ID.");
}

// Mode 2: Enrolled Course Note PDF
try {
    $stmt = $db->prepare("
        SELECT notes.*, chapters.course_id
        FROM notes
        JOIN chapters ON notes.chapter_id = chapters.id
        WHERE notes.id = ?
    ");
    $stmt->execute([$note_id]);
    $note = $stmt->fetch();

    if (!$note) {
        http_response_code(404);
        die("PDF Resource not found.");
    }

    $course_id = (int)$note['course_id'];
    $is_free_preview = !empty($note['is_free_preview']);
    $has_access = $is_free_preview || is_admin_logged_in() || ($user_id > 0 && has_course_access($db, $user_id, $course_id));
    if (!$has_access) {
        http_response_code(403);
        die("Access Denied: Please enroll in this course to read this PDF.");
    }

    if ($note['filename'] === 'LINKED' && !empty($note['pdf_url'])) {
        $resolved_url = trim((string)$note['pdf_url']);
        if (preg_match('/drive\.google\.com\/file\/d\/([a-zA-Z0-9_-]+)/i', $resolved_url, $matches) ||
            preg_match('/drive\.google\.com\/(?:open|uc)\?(?:.*&)?id=([a-zA-Z0-9_-]+)/i', $resolved_url, $matches)) {
            $did = $matches[1];
            if ($is_meta) {
                $probe = beu_resolve_gdrive_direct_url($did, '0-65535');
                header('Content-Type: application/json; charset=UTF-8');
                if (!$probe['ok'] || stripos($probe['ctype'], 'text/html') !== false || strpos(substr($probe['body'], 0, 64), '%PDF') === false) {
                    echo json_encode(['ok' => false, 'message' => 'Drive PDF unavailable or permission denied.']);
                    exit;
                }
                echo json_encode(['ok' => true, 'length' => $probe['total'], 'head_b64' => base64_encode($probe['body'])]);
                exit;
            }
            $res = beu_resolve_gdrive_direct_url($did, $req_range);
            if (!$res['ok'] || stripos($res['ctype'], 'text/html') !== false) {
                http_response_code(502);
                die("Unable to load protected Drive PDF.");
            }
            $len = strlen($res['body']);
            send_pdf_stream_headers('document.pdf', $len, ($req_range !== null && $res['code'] === 206), $res['start'], $res['end'], $res['total']);
            echo $res['body'];
            exit;
        }

        if (!validate_remote_media_url($resolved_url)) {
            http_response_code(400);
            die("Invalid PDF URL.");
        }
        if ($is_meta) {
            $probe = beu_curl_fetch_range($resolved_url, '0-65535');
            header('Content-Type: application/json; charset=UTF-8');
            if (!$probe['ok'] || stripos($probe['ctype'], 'text/html') !== false || strpos(substr($probe['body'], 0, 64), '%PDF') === false) {
                echo json_encode(['ok' => false, 'message' => 'External URL is not a valid PDF.']);
                exit;
            }
            echo json_encode(['ok' => true, 'length' => $probe['total'], 'head_b64' => base64_encode($probe['body'])]);
            exit;
        }
        $res = beu_curl_fetch_range($resolved_url, $req_range);
        if (!$res['ok']) {
            http_response_code(502);
            die("Failed to fetch PDF resource.");
        }
        send_pdf_stream_headers('document.pdf', strlen($res['body']), ($req_range !== null && $res['code'] === 206), $res['start'], $res['end'], $res['total']);
        echo $res['body'];
        exit;
    }

    // Local PDF on disk with clean Range 206 support
    $base_dir = realpath(__DIR__ . '/uploads/notes');
    $safe_name = basename((string)$note['filename']);
    $file_path = $base_dir ? realpath($base_dir . DIRECTORY_SEPARATOR . $safe_name) : false;
    if (!$file_path || !$base_dir || strpos($file_path, $base_dir) !== 0 || !is_file($file_path)) {
        http_response_code(404);
        die("PDF note file does not exist on disk.");
    }

    $fsize = filesize($file_path);
    if ($is_meta) {
        $fp = fopen($file_path, 'rb');
        $head = $fp ? fread($fp, min(65536, $fsize)) : '';
        if ($fp) fclose($fp);
        header('Content-Type: application/json; charset=UTF-8');
        echo json_encode(['ok' => (strpos($head, '%PDF') !== false), 'length' => $fsize, 'head_b64' => base64_encode($head)]);
        exit;
    }

    if ($req_range !== null && preg_match('/^(\d+)-(\d*)$/', $req_range, $rm)) {
        $s = (int)$rm[1];
        $e = $rm[2] !== '' ? min((int)$rm[2], $fsize - 1) : ($fsize - 1);
        if ($s > $e || $s >= $fsize) {
            http_response_code(416);
            exit;
        }
        $len = $e - $s + 1;
        $fp = fopen($file_path, 'rb');
        fseek($fp, $s);
        $chunk = fread($fp, $len);
        fclose($fp);
        send_pdf_stream_headers(basename($file_path), strlen($chunk), true, $s, $e, $fsize);
        echo $chunk;
        exit;
    }

    send_pdf_stream_headers(basename($file_path), $fsize, false);
    readfile($file_path);
    exit;
} catch (Exception $e) {
    error_log('PDF stream error: ' . $e->getMessage());
    http_response_code(500);
    die("Unable to load PDF.");
}
