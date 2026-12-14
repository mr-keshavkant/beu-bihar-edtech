<?php
// /common/mailer.php
// Real-time Free Email OTP Mailer:
//   1. Brevo HTTP v3 API (Free 300 emails/day, HTTPS port 443 - works on ClawCloud Run & all cloud hosts!)
//   2. Zero-dependency SMTP TLS/STARTTLS (Free Gmail App Password / Custom SMTP)
//   3. Demo OTP fallback only when neither provider is configured yet

function smtp_read_response($fp): string {
    $data = '';
    while ($line = fgets($fp, 515)) {
        $data .= $line;
        if (isset($line[3]) && $line[3] === ' ') break;
    }
    return $data;
}

function smtp_command($fp, string $cmd, int $expected_code): bool {
    fwrite($fp, $cmd . "\r\n");
    $resp = smtp_read_response($fp);
    return (int)substr($resp, 0, 3) === $expected_code;
}

function build_otp_email_html(string $app_name, string $otp_code): string {
    $safe_app = htmlspecialchars($app_name, ENT_QUOTES, 'UTF-8');
    $safe_otp = htmlspecialchars($otp_code, ENT_QUOTES, 'UTF-8');
    return "
        <div style='font-family:Arial,sans-serif;max-width:480px;margin:0 auto;padding:28px;background:#0b1120;color:#f8fafc;border-radius:18px;border:1px solid #1e293b;'>
            <h2 style='color:#38bdf8;margin:0 0 8px;font-size:20px;'>$safe_app • BEU Student Portal</h2>
            <p style='color:#cbd5e1;font-size:14px;line-height:1.5;'>Use this 6-digit One-Time Password (OTP) to verify your student account:</p>
            <div style='font-size:32px;font-weight:900;letter-spacing:8px;background:#1e293b;padding:16px 24px;border-radius:14px;text-align:center;color:#ffffff;margin:18px 0;border:1px solid #334155;'>$safe_otp</div>
            <p style='color:#94a3b8;font-size:12px;'>Valid for 10 minutes. Never share this OTP with anyone.</p>
        </div>
    ";
}

function send_otp_via_brevo(string $api_key, string $from_email, string $from_name, string $to_email, string $subject, string $html_body): array {
    if (!function_exists('curl_init')) {
        return ['sent' => false, 'mode' => 'error', 'message' => 'cURL extension is not enabled for Brevo API.'];
    }
    $sender_email = filter_var($from_email, FILTER_VALIDATE_EMAIL) ? $from_email : 'noreply@beubihar.org.in';
    $payload = json_encode([
        'sender' => ['name' => $from_name, 'email' => $sender_email],
        'to' => [['email' => $to_email]],
        'subject' => $subject,
        'htmlContent' => $html_body
    ]);

    $ch = curl_init('https://api.brevo.com/v3/smtp/email');
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'accept: application/json',
        'api-key: ' . $api_key,
        'content-type: application/json'
    ]);
    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 4);
    curl_setopt($ch, CURLOPT_TIMEOUT, 8);
    if (defined('CURL_IPRESOLVE_V4')) curl_setopt($ch, CURLOPT_IPRESOLVE, CURL_IPRESOLVE_V4);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);

    $resp = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curl_err = curl_error($ch);

    if ($http_code >= 200 && $http_code < 300) {
        return ['sent' => true, 'mode' => 'brevo', 'message' => 'Real-time OTP sent to your email via Brevo!'];
    }

    error_log("Brevo OTP API error ($http_code): $resp $curl_err");
    $decoded = json_decode((string)$resp, true);
    $err_detail = is_array($decoded) ? ($decoded['message'] ?? 'Brevo API rejected request') : ($curl_err ?: 'Brevo HTTP ' . $http_code);
    return ['sent' => false, 'mode' => 'error', 'message' => 'Brevo email failed: ' . $err_detail];
}

function send_otp_email(array $settings, string $to_email, string $otp_code): array {
    $app_name = trim($settings['app_name'] ?? 'BEU Bihar');
    $from_name = trim($settings['smtp_from_name'] ?? $app_name);
    $subject = "$otp_code is your $app_name verification code";
    $html_body = build_otp_email_html($app_name, $otp_code);

    // Priority 1: Brevo Free HTTPS API (works even when hosting blocks SMTP ports 465/587)
    $brevo_key = trim($settings['brevo_api_key'] ?? '');
    $sender_hint = trim($settings['smtp_user'] ?? '') ?: trim($settings['support_email'] ?? '');
    if ($brevo_key !== '') {
        $brevo_res = send_otp_via_brevo($brevo_key, $sender_hint, $from_name, $to_email, $subject, $html_body);
        if (!empty($brevo_res['sent'])) {
            return $brevo_res;
        }
        // If SMTP isn't configured as fallback, return Brevo error clearly
        if (empty(trim($settings['smtp_user'] ?? '')) || empty(trim($settings['smtp_pass'] ?? ''))) {
            return $brevo_res;
        }
    }

    // Priority 2: Direct SMTP (Gmail App Password / Brevo SMTP / Zoho)
    $host = trim($settings['smtp_host'] ?? '');
    $port = intval($settings['smtp_port'] ?? 587);
    $user = trim($settings['smtp_user'] ?? '');
    $pass = trim($settings['smtp_pass'] ?? '');
    if ($host !== '' && stripos($host, 'gmail.com') !== false) {
        $pass = preg_replace('/\s+/', '', $pass);
    }

    if ($host === '' || $user === '' || $pass === '') {
        return [
            'sent' => false,
            'mode' => 'demo',
            'demo_otp' => $otp_code,
            'message' => 'Email provider not configured in Admin Settings; showing Demo OTP locally.'
        ];
    }

    $remote = ($port === 465 ? 'ssl://' : 'tcp://') . $host . ':' . $port;
    $fp = @stream_socket_client($remote, $errno, $errstr, 12, STREAM_CLIENT_CONNECT);
    if (!$fp) {
        error_log("SMTP connect error ($host:$port): $errstr ($errno)");
        return ['sent' => false, 'mode' => 'error', 'message' => "Unable to reach SMTP server ($host:$port): $errstr"];
    }

    stream_set_timeout($fp, 12);
    $greet = smtp_read_response($fp);
    if ((int)substr($greet, 0, 3) !== 220) {
        fclose($fp);
        return ['sent' => false, 'mode' => 'error', 'message' => 'SMTP server did not greet properly.'];
    }

    $ehlo_host = preg_replace('/[^a-zA-Z0-9.-]/', '', preg_replace('/:.*/', '', $_SERVER['HTTP_HOST'] ?? $_SERVER['SERVER_NAME'] ?? 'localhost')) ?: 'localhost';
    if (!smtp_command($fp, "EHLO $ehlo_host", 250)) {
        fclose($fp);
        return ['sent' => false, 'mode' => 'error', 'message' => 'SMTP EHLO failed.'];
    }

    if ($port !== 465) {
        if (!smtp_command($fp, "STARTTLS", 220)) {
            fclose($fp);
            return ['sent' => false, 'mode' => 'error', 'message' => 'SMTP STARTTLS failed.'];
        }
        $crypto_method = defined('STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT')
            ? (STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT | (defined('STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT') ? STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT : 0))
            : STREAM_CRYPTO_METHOD_TLS_CLIENT;
        if (!@stream_socket_enable_crypto($fp, true, $crypto_method)) {
            fclose($fp);
            return ['sent' => false, 'mode' => 'error', 'message' => 'TLS negotiation failed.'];
        }
        if (!smtp_command($fp, "EHLO $ehlo_host", 250)) {
            fclose($fp);
            return ['sent' => false, 'mode' => 'error', 'message' => 'SMTP EHLO after TLS failed.'];
        }
    }

    if (!smtp_command($fp, "AUTH LOGIN", 334) ||
        !smtp_command($fp, base64_encode($user), 334) ||
        !smtp_command($fp, base64_encode($pass), 235)) {
        fclose($fp);
        return ['sent' => false, 'mode' => 'error', 'message' => 'SMTP authentication failed. Check Gmail App Password or SMTP credentials.'];
    }

    if (!smtp_command($fp, "MAIL FROM:<$user>", 250) ||
        !smtp_command($fp, "RCPT TO:<$to_email>", 250) ||
        !smtp_command($fp, "DATA", 354)) {
        fclose($fp);
        return ['sent' => false, 'mode' => 'error', 'message' => 'SMTP recipient rejected.'];
    }

    $headers = [
        "Date: " . date('r'),
        "From: =?UTF-8?B?" . base64_encode($from_name) . "?= <$user>",
        "To: <$to_email>",
        "Subject: =?UTF-8?B?" . base64_encode($subject) . "?=",
        "MIME-Version: 1.0",
        "Content-Type: text/html; charset=UTF-8",
        "Content-Transfer-Encoding: base64"
    ];
    $payload = implode("\r\n", $headers) . "\r\n\r\n" . chunk_split(base64_encode($html_body)) . "\r\n.";

    if (!smtp_command($fp, $payload, 250)) {
        fclose($fp);
        return ['sent' => false, 'mode' => 'error', 'message' => 'SMTP failed to deliver email.'];
    }

    fwrite($fp, "QUIT\r\n");
    fclose($fp);
    return ['sent' => true, 'mode' => 'smtp', 'message' => 'Real-time OTP sent to your email!'];
}
?>
