<?php
// /video_stream.php
require_once __DIR__ . '/common/config.php';
@ini_set('display_errors', '0');

$user_id = intval($_SESSION['user_id'] ?? 0);
if ($user_id <= 0 && !is_admin_logged_in()) {
    http_response_code(401);
    die("Unauthorized: Please sign in.");
}
if (session_status() === PHP_SESSION_ACTIVE) session_write_close();
$video_id = intval($_GET['video_id'] ?? 0);

if ($video_id <= 0) {
    http_response_code(400);
    die("Bad Request: Invalid video ID.");
}

try {
    $stmt = $db->prepare("
        SELECT videos.*, chapters.course_id
        FROM videos
        JOIN chapters ON videos.chapter_id = chapters.id
        WHERE videos.id = ?
    ");
    $stmt->execute([$video_id]);
    $video = $stmt->fetch();

    if (!$video) {
        http_response_code(404);
        die("Video not found.");
    }

    $course_id = (int)$video['course_id'];
    $is_free_preview = !empty($video['is_free_preview']);
    $has_access = $is_free_preview || is_admin_logged_in() || ($user_id > 0 && has_course_access($db, $user_id, $course_id));

    if (!$has_access) {
        http_response_code(403);
        die("Access Denied: Please enroll in this course to watch.");
    }

    $quality = trim($_GET['quality'] ?? 'auto');
    $resolved_url = '';

    if ($video['filename'] === 'LINKED') {
        if ($quality === 'hd' && !empty($video['video_url_720p'])) {
            $resolved_url = $video['video_url_720p'];
        } elseif ($quality === 'sd' && !empty($video['video_url_360p'])) {
            $resolved_url = $video['video_url_360p'];
        } else {
            $resolved_url = $video['video_url'];
        }
    }

    if (!empty($resolved_url)) {
        if (preg_match('/drive\.google\.com\/file\/d\/([a-zA-Z0-9_-]+)/i', $resolved_url, $matches) ||
            preg_match('/drive\.google\.com\/(?:open|uc)\?(?:.*&)?id=([a-zA-Z0-9_-]+)/i', $resolved_url, $matches)) {
            $resolved_url = "https://drive.usercontent.google.com/download?id=" . $matches[1] . "&export=download&confirm=t";
        }

        if (!validate_remote_media_url($resolved_url)) {
            http_response_code(400);
            die("Invalid video source URL.");
        }

        if (ob_get_level()) ob_end_clean();

        header("Content-Type: video/mp4");
        header("Accept-Ranges: bytes");
        header("Content-Disposition: inline");
        header("Cache-Control: private, no-store, no-cache, must-revalidate, max-age=0");
        header("Pragma: no-cache");
        header("X-Content-Type-Options: nosniff");
        header("X-Frame-Options: SAMEORIGIN");

        $cookieJar = sys_get_temp_dir() . '/beu_gd_vid_' . md5($resolved_url) . '.ck';
        $ch = curl_init($resolved_url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, false);
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
        curl_setopt($ch, CURLOPT_MAXREDIRS, 6);
        curl_setopt($ch, CURLOPT_HEADER, false);
        curl_setopt($ch, CURLOPT_USERAGENT, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 Chrome/124.0.0.0 Safari/537.36');
        curl_setopt($ch, CURLOPT_COOKIEJAR, $cookieJar);
        curl_setopt($ch, CURLOPT_COOKIEFILE, $cookieJar);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);
        foreach (array_filter([getenv('SSL_CERT_FILE') ?: '', ini_get('curl.cainfo') ?: '', '/etc/pki/tls/certs/ca-bundle.crt', '/etc/ssl/certs/ca-certificates.crt', '/etc/ssl/cert.pem']) as $cand) {
            if (is_file($cand)) { curl_setopt($ch, CURLOPT_CAINFO, $cand); break; }
        }

        if (isset($_SERVER['HTTP_RANGE']) && preg_match('/^bytes=\d*-\d*$/i', trim($_SERVER['HTTP_RANGE']))) {
            $range_spec = trim($_SERVER['HTTP_RANGE']);
            curl_setopt($ch, CURLOPT_RANGE, substr($range_spec, 6));
            http_response_code(206);
        }

        curl_exec($ch);
        unset($ch);
        @unlink($cookieJar);
        exit;
    }

    // Local MP4 streaming with strict path confinement and HTTP 206 Range support
    $base_dir = realpath(__DIR__ . '/uploads/videos');
    $safe_name = basename((string)$video['filename']);
    $file_path = $base_dir ? realpath($base_dir . DIRECTORY_SEPARATOR . $safe_name) : false;

    if (!$file_path || !$base_dir || strpos($file_path, $base_dir) !== 0 || !is_file($file_path)) {
        http_response_code(404);
        die("Video file not found on disk.");
    }

    $file_size = filesize($file_path);
    $start = 0;
    $end = $file_size - 1;

    if (ob_get_level()) ob_end_clean();

    header("Content-Type: video/mp4");
    header("Accept-Ranges: bytes");
    header("Content-Disposition: inline");
    header("Cache-Control: private, no-store, no-cache, must-revalidate, max-age=0");
    header("Pragma: no-cache");
    header("X-Content-Type-Options: nosniff");
    header("X-Frame-Options: SAMEORIGIN");

    if (isset($_SERVER['HTTP_RANGE']) && preg_match('/bytes=(\d*)-(\d*)/i', $_SERVER['HTTP_RANGE'], $m)) {
        $req_start = $m[1] !== '' ? intval($m[1]) : 0;
        $req_end = $m[2] !== '' ? intval($m[2]) : $end;

        if ($req_start > $req_end || $req_start >= $file_size) {
            http_response_code(416);
            header("Content-Range: bytes */$file_size");
            exit;
        }
        $start = $req_start;
        $end = min($req_end, $file_size - 1);
        $length = $end - $start + 1;

        http_response_code(206);
        header("Content-Range: bytes $start-$end/$file_size");
        header("Content-Length: $length");
    } else {
        $length = $file_size;
        header("Content-Length: $length");
    }

    $fp = fopen($file_path, 'rb');
    if ($fp === false) {
        http_response_code(500);
        exit;
    }
    fseek($fp, $start);
    $buffer_size = 65536;
    $bytes_left = $length;
    while ($bytes_left > 0 && !feof($fp) && connection_status() === CONNECTION_NORMAL) {
        $read_len = min($buffer_size, $bytes_left);
        echo fread($fp, $read_len);
        flush();
        $bytes_left -= $read_len;
    }
    fclose($fp);
    exit;
} catch (Exception $e) {
    error_log('Video stream error: ' . $e->getMessage());
    http_response_code(500);
    die("Unable to stream video.");
}
?>
