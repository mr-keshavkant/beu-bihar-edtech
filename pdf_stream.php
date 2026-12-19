<?php
// /pdf_stream.php — Direct Secure In-App PDF Streamer (Supports Google Drive Confirm Bypass + Local Files)
require_once __DIR__ . '/common/config.php';
@ini_set('display_errors', '0');

$user_id = intval($_SESSION['user_id'] ?? 0);
if ($user_id <= 0 && !is_admin_logged_in()) {
    http_response_code(401);
    die("Unauthorized: Please sign in.");
}
if (session_status() === PHP_SESSION_ACTIVE) session_write_close();

function fetch_gdrive_pdf_bytes(string $drive_id): ?string {
    $cookieJar = sys_get_temp_dir() . '/beu_gd_pdf_' . $drive_id . '_' . uniqid() . '.ck';
    $ua = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 Chrome/124.0.0.0 Safari/537.36';
    $caFile = '';
    foreach (array_filter([getenv('SSL_CERT_FILE') ?: '', ini_get('curl.cainfo') ?: '', '/etc/pki/tls/certs/ca-bundle.crt', '/etc/ssl/certs/ca-certificates.crt', '/etc/ssl/cert.pem']) as $cand) {
        if (is_file($cand)) { $caFile = $cand; break; }
    }
    $fetchUrl = function(string $u) use ($cookieJar, $ua, $caFile): array {
        $ch = curl_init($u);
        $opts = [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_MAXREDIRS => 6,
            CURLOPT_USERAGENT => $ua,
            CURLOPT_COOKIEJAR => $cookieJar,
            CURLOPT_COOKIEFILE => $cookieJar,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_TIMEOUT => 25,
            CURLOPT_CONNECTTIMEOUT => 8
        ];
        if ($caFile !== '') $opts[CURLOPT_CAINFO] = $caFile;
        curl_setopt_array($ch, $opts);
        $body = curl_exec($ch);
        $ctype = strtolower((string)curl_getinfo($ch, CURLINFO_CONTENT_TYPE));
        $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        unset($ch);
        return ['body' => $body, 'ctype' => $ctype, 'code' => $code];
    };

    $candidates = [
        'https://drive.usercontent.google.com/download?id=' . $drive_id . '&export=download&confirm=t',
        'https://drive.google.com/uc?export=download&id=' . $drive_id . '&confirm=t'
    ];
    foreach ($candidates as $url) {
        $res = $fetchUrl($url);
        $body = (string)($res['body'] ?? '');
        if ($body !== '' && strpos($res['ctype'], 'text/html') === false && strpos(substr($body, 0, 32), '%PDF') !== false) {
            @unlink($cookieJar);
            return $body;
        }
        // Parse Google Drive large-file confirm form if HTML was returned
        if ($body !== '' && stripos($res['ctype'], 'text/html') !== false && preg_match('/confirm=([0-9A-Za-z_-]+)/i', $body, $cm)) {
            $uuid = preg_match('/name="uuid"\s+value="([^"]+)"/i', $body, $um) ? $um[1] : '';
            $confirmUrl = 'https://drive.usercontent.google.com/download?id=' . urlencode($drive_id)
                . '&export=download&confirm=' . urlencode($cm[1])
                . ($uuid !== '' ? '&uuid=' . urlencode($uuid) : '');
            $res2 = $fetchUrl($confirmUrl);
            $body2 = (string)($res2['body'] ?? '');
            if ($body2 !== '' && strpos($res2['ctype'], 'text/html') === false) {
                @unlink($cookieJar);
                return $body2;
            }
        }
        if ($body !== '' && strpos($res['ctype'], 'application/pdf') !== false) {
            @unlink($cookieJar);
            return $body;
        }
    }
    @unlink($cookieJar);
    return null;
}

function send_pdf_headers(string $filename = 'beu-study.pdf', ?int $len = null): void {
    if (ob_get_level()) ob_end_clean();
    header("Content-Type: application/pdf");
    if ($len !== null) header("Content-Length: " . $len);
    header("Content-Disposition: inline; filename=\"" . $filename . "\"");
    header("Cache-Control: private, no-store, no-cache, must-revalidate, max-age=0");
    header("Pragma: no-cache");
    header("X-Content-Type-Options: nosniff");
    header("X-Frame-Options: SAMEORIGIN");
}

$note_id = intval($_GET['note_id'] ?? 0);
$drive_id = trim((string)($_GET['drive_id'] ?? ''));

if ($drive_id !== '' && preg_match('/^[a-zA-Z0-9_-]{12,80}$/', $drive_id)) {
    $bytes = fetch_gdrive_pdf_bytes($drive_id);
    if ($bytes === null || $bytes === '') {
        http_response_code(502);
        die("Unable to fetch PDF from Google Drive (check sharing permission: Anyone with link).");
    }
    send_pdf_headers('beu-study.pdf', strlen($bytes));
    echo $bytes;
    exit;
}

if ($note_id <= 0) {
    http_response_code(400);
    die("Bad Request: Invalid note ID.");
}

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
            $bytes = fetch_gdrive_pdf_bytes($matches[1]);
            if ($bytes === null || $bytes === '') {
                http_response_code(502);
                die("Unable to stream protected Google Drive PDF.");
            }
            send_pdf_headers('document.pdf', strlen($bytes));
            echo $bytes;
            exit;
        }

        if (!validate_remote_media_url($resolved_url)) {
            http_response_code(400);
            die("Invalid PDF URL.");
        }

        $ch = curl_init($resolved_url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_MAXREDIRS => 5,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_TIMEOUT => 25
        ]);
        $output = curl_exec($ch);
        unset($ch);
        if (!$output) {
            http_response_code(502);
            die("Failed to fetch PDF resource.");
        }
        send_pdf_headers('document.pdf', strlen($output));
        echo $output;
        exit;
    }

    $base_dir = realpath(__DIR__ . '/uploads/notes');
    $safe_name = basename((string)$note['filename']);
    $file_path = $base_dir ? realpath($base_dir . DIRECTORY_SEPARATOR . $safe_name) : false;

    if (!$file_path || !$base_dir || strpos($file_path, $base_dir) !== 0 || !is_file($file_path)) {
        http_response_code(404);
        die("PDF note file does not exist on disk.");
    }

    send_pdf_headers(basename($file_path), filesize($file_path));
    readfile($file_path);
    exit;
} catch (Exception $e) {
    error_log('PDF stream error: ' . $e->getMessage());
    http_response_code(500);
    die("Unable to load PDF.");
}
