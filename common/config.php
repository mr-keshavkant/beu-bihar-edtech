<?php
// /common/config.php

// Detect HTTPS (including reverse proxies like Vercel / Cloudflare / Nginx)
$is_https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
    || (isset($_SERVER['SERVER_PORT']) && (int)$_SERVER['SERVER_PORT'] === 443)
    || (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && strtolower($_SERVER['HTTP_X_FORWARDED_PROTO']) === 'https')
    || (!empty($_SERVER['HTTP_X_VERCEL_FORWARDED_FOR']));

// Optional local override for external MySQL hosting (e.g. TiDB Cloud / Aiven / cPanel)
if (file_exists(__DIR__ . '/db.local.php')) {
    require_once __DIR__ . '/db.local.php';
}

// Database configuration
// Set DB_TYPE to 'mysql' via common/db.local.php or environment when deploying to MySQL hosting.
if (!defined('DB_TYPE')) define('DB_TYPE', getenv('DB_TYPE') ?: 'sqlite'); // 'sqlite' or 'mysql'
if (!defined('DB_HOST')) define('DB_HOST', getenv('DB_HOST') ?: '127.0.0.1');
if (!defined('DB_PORT')) define('DB_PORT', getenv('DB_PORT') ?: '3306');
if (!defined('DB_USER')) define('DB_USER', getenv('DB_USER') ?: 'root');
if (!defined('DB_PASS')) define('DB_PASS', getenv('DB_PASS') ?: '');
if (!defined('DB_NAME')) define('DB_NAME', getenv('DB_NAME') ?: 'beubihar');
if (!defined('DB_SSL_CA')) define('DB_SSL_CA', getenv('DB_SSL_CA') ?: '');

try {
    if (DB_TYPE === 'sqlite') {
        $db_file = __DIR__ . '/../beubihar.db';
        $db = new PDO("sqlite:" . $db_file);
        $db->exec("PRAGMA journal_mode=WAL;");
        $db->exec("PRAGMA synchronous=NORMAL;");
        $db->exec("PRAGMA busy_timeout=5000;");
        $db->exec("PRAGMA foreign_keys=ON;");
    } else {
        $dsn = "mysql:host=" . DB_HOST . ";port=" . DB_PORT . ";dbname=" . DB_NAME . ";charset=utf8mb4";
        $options = [
            PDO::ATTR_TIMEOUT => 10
        ];
        // Auto-resolve CA bundle path across Amazon Linux (Vercel Lambda), Debian/Ubuntu, Alpine, or OpenSSL default
        $ca_candidates = array_filter([
            DB_SSL_CA,
            '/etc/pki/tls/certs/ca-bundle.crt',
            '/etc/ssl/certs/ca-certificates.crt',
            '/etc/ssl/cert.pem',
            (function_exists('openssl_get_cert_locations') ? (openssl_get_cert_locations()['default_cert_file'] ?? '') : '')
        ]);
        foreach ($ca_candidates as $ca_path) {
            if (is_file($ca_path) && defined('PDO::MYSQL_ATTR_SSL_CA')) {
                $options[PDO::MYSQL_ATTR_SSL_CA] = $ca_path;
                break;
            }
        }
        $db = new PDO($dsn, DB_USER, DB_PASS, $options);
    }
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $db->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Database connection failed: " . $e->getMessage());
    die("Service temporarily unavailable. Please try again later.");
}

// Persistent MySQL/TiDB Session Handler for Serverless Hosts (Vercel / Multi-Instance Cloud)
if (DB_TYPE === 'mysql' && PHP_SAPI !== 'cli' && class_exists('SessionHandlerInterface')) {
    class BeuDbSessionHandler implements SessionHandlerInterface {
        private PDO $db;
        private array $readHashes = [];
        private array $readUpdated = [];
        public function __construct(PDO $db) {
            $this->db = $db;
            $flag = sys_get_temp_dir() . '/beu_sess_tbl_' . md5(DB_HOST . '|' . DB_NAME) . '.done';
            if (!file_exists($flag)) {
                try {
                    $this->db->exec("CREATE TABLE IF NOT EXISTS php_sessions (
                        id VARCHAR(128) PRIMARY KEY,
                        data MEDIUMTEXT NOT NULL,
                        updated_at INT NOT NULL
                    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
                    @file_put_contents($flag, '1');
                } catch (Exception $e) {}
            }
        }
        public function open(string $path, string $name): bool { return true; }
        public function close(): bool { return true; }
        public function read(string $id): string|false {
            try {
                $min_ts = time() - (86400 * 30);
                $stmt = $this->db->prepare("SELECT data, updated_at FROM php_sessions WHERE id = ? AND updated_at >= ?");
                $stmt->execute([$id, $min_ts]);
                $row = $stmt->fetch();
                $val = ($row && is_string($row['data'])) ? $row['data'] : '';
                $this->readHashes[$id] = md5($val);
                $this->readUpdated[$id] = $row ? (int)$row['updated_at'] : 0;
                return $val;
            } catch (Exception $e) {
                return '';
            }
        }
        public function write(string $id, string $data): bool {
            // Skip redundant TiDB round-trip when session payload did not change recently
            $now = time();
            $hash = md5($data);
            if (isset($this->readHashes[$id]) && $this->readHashes[$id] === $hash && ($now - ($this->readUpdated[$id] ?? 0)) < 600) {
                return true;
            }
            try {
                $stmt = $this->db->prepare("INSERT INTO php_sessions (id, data, updated_at) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE data = VALUES(data), updated_at = VALUES(updated_at)");
                $ok = $stmt->execute([$id, $data, $now]);
                if ($ok) {
                    $this->readHashes[$id] = $hash;
                    $this->readUpdated[$id] = $now;
                }
                return $ok;
            } catch (Exception $e) {
                return false;
            }
        }
        public function destroy(string $id): bool {
            try {
                return $this->db->prepare("DELETE FROM php_sessions WHERE id = ?")->execute([$id]);
            } catch (Exception $e) {
                return false;
            }
        }
        public function gc(int $max_lifetime): int|false {
            try {
                $stmt = $this->db->prepare("DELETE FROM php_sessions WHERE updated_at < ?");
                $stmt->execute([time() - max($max_lifetime, 86400 * 30)]);
                return $stmt->rowCount();
            } catch (Exception $e) {
                return 0;
            }
        }
    }
    session_set_save_handler(new BeuDbSessionHandler($db), true);
}

if (session_status() === PHP_SESSION_NONE && PHP_SAPI !== 'cli') {
    if (PHP_VERSION_ID >= 70300) {
        session_set_cookie_params([
            'lifetime' => 86400 * 30, // 30 days persistent mobile session
            'path' => '/',
            'domain' => '',
            'secure' => $is_https,
            'httponly' => true,
            'samesite' => 'Lax'
        ]);
    } else {
        session_set_cookie_params(86400 * 30, '/; HttpOnly', '', $is_https, true);
    }
    session_start();
    beu_restore_session_from_cookie($db, $is_https);
    beu_restore_admin_from_cookie($db, $is_https);
} elseif (session_status() === PHP_SESSION_NONE) {
    @session_start();
}

function beu_auth_secret(): string {
    $env_secret = getenv('APP_SECRET');
    if (is_string($env_secret) && strlen($env_secret) >= 16) return $env_secret;
    return hash('sha256', DB_TYPE . '|' . DB_HOST . '|' . DB_NAME . '|' . DB_USER . '|' . DB_PASS . '|BEU_REMEMBER_KEY_V1');
}

function beu_issue_remember_cookie(int $user_id, string $password_hash, bool $is_https): void {
    if (PHP_SAPI === 'cli' || headers_sent() || $user_id <= 0) return;
    $exp = time() + (86400 * 30);
    $sig = hash_hmac('sha256', $user_id . '|' . $exp . '|' . substr($password_hash, 0, 20), beu_auth_secret());
    $val = $user_id . '.' . $exp . '.' . $sig;
    if (PHP_VERSION_ID >= 70300) {
        setcookie('BEU_AUTH', $val, [
            'expires' => $exp,
            'path' => '/',
            'domain' => '',
            'secure' => $is_https,
            'httponly' => true,
            'samesite' => 'Lax'
        ]);
    } else {
        setcookie('BEU_AUTH', $val, $exp, '/; HttpOnly', '', $is_https, true);
    }
}

function beu_clear_remember_cookie(bool $is_https = false): void {
    if (PHP_SAPI === 'cli' || headers_sent()) return;
    if (PHP_VERSION_ID >= 70300) {
        setcookie('BEU_AUTH', '', [
            'expires' => time() - 3600,
            'path' => '/',
            'domain' => '',
            'secure' => $is_https,
            'httponly' => true,
            'samesite' => 'Lax'
        ]);
    } else {
        setcookie('BEU_AUTH', '', time() - 3600, '/', '', $is_https, true);
    }
}

function beu_set_student_session(array $user_row, bool $is_https = false, bool $close_after = true): void {
    $uid = (int)($user_row['id'] ?? 0);
    if ($uid <= 0) return;
    if (session_status() === PHP_SESSION_ACTIVE) {
        @session_regenerate_id(false);
    }
    $_SESSION['user_id'] = $uid;
    $_SESSION['user_name'] = (string)($user_row['name'] ?? 'Student');
    $_SESSION['user_email'] = (string)($user_row['email'] ?? '');
    $_SESSION['user_phone'] = (string)($user_row['phone'] ?? '');
    $_SESSION['user_branch'] = (string)($user_row['branch'] ?? 'CSE');
    $_SESSION['user_semester'] = (int)($user_row['semester'] ?? 1);
    $GLOBALS['beu_current_user'] = $user_row;
    beu_issue_remember_cookie($uid, (string)($user_row['password'] ?? ''), $is_https);
    if ($close_after && session_status() === PHP_SESSION_ACTIVE) {
        @session_write_close();
    }
}

function beu_restore_session_from_cookie(PDO $db, bool $is_https = false): void {
    if (!empty($_SESSION['user_id']) || empty($_COOKIE['BEU_AUTH'])) return;
    $parts = explode('.', (string)$_COOKIE['BEU_AUTH']);
    if (count($parts) !== 3) return;
    $uid = (int)$parts[0];
    $exp = (int)$parts[1];
    $sig = (string)$parts[2];
    if ($uid <= 0 || $exp < time() || !preg_match('/^[a-f0-9]{64}$/', $sig)) return;
    try {
        $stmt = $db->prepare("SELECT * FROM users WHERE id = ? LIMIT 1");
        $stmt->execute([$uid]);
        $user = $stmt->fetch();
        if (!$user) {
            beu_clear_remember_cookie($is_https);
            return;
        }
        $expected = hash_hmac('sha256', $uid . '|' . $exp . '|' . substr((string)($user['password'] ?? ''), 0, 20), beu_auth_secret());
        if (!hash_equals($expected, $sig)) {
            beu_clear_remember_cookie($is_https);
            return;
        }
        $_SESSION['user_id'] = (int)$user['id'];
        $_SESSION['user_name'] = (string)($user['name'] ?? 'Student');
        $_SESSION['user_email'] = (string)($user['email'] ?? '');
        $_SESSION['user_phone'] = (string)($user['phone'] ?? '');
        $_SESSION['user_branch'] = (string)($user['branch'] ?? 'CSE');
        $_SESSION['user_semester'] = (int)($user['semester'] ?? 1);
        $GLOBALS['beu_current_user'] = $user;
        // Rolling renewal if cookie is more than halfway to expiry
        if (($exp - time()) < (86400 * 15)) {
            beu_issue_remember_cookie((int)$user['id'], (string)($user['password'] ?? ''), $is_https);
        }
    } catch (Exception $e) {}
}

function beu_issue_admin_cookie(int $admin_id, string $password_hash, bool $is_https = false): void {
    if (PHP_SAPI === 'cli' || headers_sent() || $admin_id <= 0) return;
    $exp = time() + (86400 * 7);
    $sig = hash_hmac('sha256', 'ADM|' . $admin_id . '|' . $exp . '|' . substr($password_hash, 0, 20), beu_auth_secret());
    $val = $admin_id . '.' . $exp . '.' . $sig;
    if (PHP_VERSION_ID >= 70300) {
        setcookie('BEU_ADMIN_AUTH', $val, [
            'expires' => $exp,
            'path' => '/',
            'domain' => '',
            'secure' => $is_https,
            'httponly' => true,
            'samesite' => 'Lax'
        ]);
    } else {
        setcookie('BEU_ADMIN_AUTH', $val, $exp, '/; HttpOnly', '', $is_https, true);
    }
}

function beu_clear_admin_cookie(bool $is_https = false): void {
    if (PHP_SAPI === 'cli' || headers_sent()) return;
    if (PHP_VERSION_ID >= 70300) {
        setcookie('BEU_ADMIN_AUTH', '', [
            'expires' => time() - 3600,
            'path' => '/',
            'domain' => '',
            'secure' => $is_https,
            'httponly' => true,
            'samesite' => 'Lax'
        ]);
    } else {
        setcookie('BEU_ADMIN_AUTH', '', time() - 3600, '/', '', $is_https, true);
    }
}

function beu_restore_admin_from_cookie(PDO $db, bool $is_https = false): void {
    if (!empty($_SESSION['admin_id']) || empty($_COOKIE['BEU_ADMIN_AUTH'])) return;
    $parts = explode('.', (string)$_COOKIE['BEU_ADMIN_AUTH']);
    if (count($parts) !== 3) return;
    $aid = (int)$parts[0];
    $exp = (int)$parts[1];
    $sig = (string)$parts[2];
    if ($aid <= 0 || $exp < time() || !preg_match('/^[a-f0-9]{64}$/', $sig)) return;
    try {
        $stmt = $db->prepare("SELECT id, username, password FROM admin WHERE id = ? LIMIT 1");
        $stmt->execute([$aid]);
        $adm = $stmt->fetch();
        if (!$adm) {
            beu_clear_admin_cookie($is_https);
            return;
        }
        $expected = hash_hmac('sha256', 'ADM|' . $aid . '|' . $exp . '|' . substr((string)($adm['password'] ?? ''), 0, 20), beu_auth_secret());
        if (!hash_equals($expected, $sig)) {
            beu_clear_admin_cookie($is_https);
            return;
        }
        $_SESSION['admin_id'] = (int)$adm['id'];
        $_SESSION['admin_username'] = (string)$adm['username'];
        if (($exp - time()) < (86400 * 3.5)) {
            beu_issue_admin_cookie((int)$adm['id'], (string)($adm['password'] ?? ''), $is_https);
        }
    } catch (Exception $e) {}
}

function get_current_student_row(PDO $db): ?array {
    $uid = (int)($_SESSION['user_id'] ?? 0);
    if ($uid <= 0) return null;
    if (!empty($GLOBALS['beu_current_user']) && (int)($GLOBALS['beu_current_user']['id'] ?? 0) === $uid) {
        return $GLOBALS['beu_current_user'];
    }
    try {
        $stmt = $db->prepare("SELECT * FROM users WHERE id = ? LIMIT 1");
        $stmt->execute([$uid]);
        $row = $stmt->fetch();
        if ($row) {
            $GLOBALS['beu_current_user'] = $row;
            return $row;
        }
    } catch (Exception $e) {}
    return null;
}

// Lightweight idempotent schema migration for SQLite & MySQL (cached per container/host after tables exist)
function ensure_schema_migrations(PDO $db, bool $force = false) {
    static $migrated = false;
    if ($migrated && !$force) return;

    $flag_file = sys_get_temp_dir() . '/beu_schema_v7_' . md5(DB_TYPE . '|' . DB_HOST . '|' . DB_NAME) . '.done';
    if (!$force && (!empty($_SESSION['beu_schema_v7_ok']) || file_exists($flag_file))) {
        $migrated = true;
        return;
    }
    $migrated = true;
    $all_ok = true;

    $addColumn = function(string $table, string $column, string $definition) use ($db, &$all_ok) {
        try {
            if (DB_TYPE === 'sqlite') {
                $cols = $db->query("PRAGMA table_info($table)")->fetchAll();
                if (empty($cols)) {
                    $all_ok = false;
                    return;
                }
                foreach ($cols as $col) {
                    if ($col['name'] === $column) return;
                }
                $db->exec("ALTER TABLE $table ADD COLUMN $column $definition");
            } else {
                $stmt = $db->prepare("SHOW COLUMNS FROM `$table` LIKE ?");
                $stmt->execute([$column]);
                if (!$stmt->fetch()) {
                    $db->exec("ALTER TABLE `$table` ADD COLUMN `$column` $definition");
                }
            }
        } catch (Exception $e) {
            $all_ok = false;
        }
    };

    // Settings enhancements (VARCHAR defaults work on both MySQL/TiDB strict mode and SQLite)
    $addColumn('settings', 'logo', 'TEXT DEFAULT NULL');
    $addColumn('settings', 'upi_id', "VARCHAR(255) DEFAULT ''");
    $addColumn('settings', 'payment_mode', "VARCHAR(50) DEFAULT 'sandbox'");
    $addColumn('settings', 'google_client_id', "VARCHAR(255) DEFAULT ''");
    $addColumn('settings', 'google_client_secret', "VARCHAR(255) DEFAULT ''");
    $addColumn('settings', 'brevo_api_key', "VARCHAR(255) DEFAULT ''");
    $addColumn('settings', 'smtp_host', "VARCHAR(255) DEFAULT 'smtp.gmail.com'");
    $addColumn('settings', 'smtp_port', 'INTEGER DEFAULT 587');
    $addColumn('settings', 'smtp_user', "VARCHAR(255) DEFAULT ''");
    $addColumn('settings', 'smtp_pass', "VARCHAR(255) DEFAULT ''");
    $addColumn('settings', 'smtp_from_name', "VARCHAR(255) DEFAULT 'BEU Bihar'");
    $addColumn('settings', 'telegram_url', "VARCHAR(500) DEFAULT ''");
    $addColumn('settings', 'whatsapp_url', "VARCHAR(500) DEFAULT ''");
    $addColumn('settings', 'hide_paid_courses', 'INTEGER DEFAULT 1');
    $addColumn('settings', 'maintenance_mode', 'INTEGER DEFAULT 0');
    $addColumn('settings', 'app_announcement', "VARCHAR(500) DEFAULT ''");
    $addColumn('settings', 'play_store_url', "VARCHAR(500) DEFAULT ''");
    $addColumn('settings', 'tester_group_url', "VARCHAR(500) DEFAULT ''");
    $addColumn('settings', 'min_app_version', "VARCHAR(32) DEFAULT '1.0.0'");
    $addColumn('courses', 'is_hidden', 'INTEGER DEFAULT 0');

    // Orders enhancements
    $addColumn('orders', 'payment_id', 'VARCHAR(255) DEFAULT NULL');
    $addColumn('orders', 'receipt', 'VARCHAR(255) DEFAULT NULL');
    $addColumn('orders', 'payment_method', "VARCHAR(50) DEFAULT 'razorpay'");

    // Users EdTech enhancements (BEU branch/sem + Duolingo streak/XP + Auth)
    $addColumn('users', 'branch', "VARCHAR(50) DEFAULT 'CSE'");
    $addColumn('users', 'semester', 'INTEGER DEFAULT 1');
    $addColumn('users', 'study_streak', 'INTEGER DEFAULT 0');
    $addColumn('users', 'last_study_date', 'VARCHAR(50) DEFAULT NULL');
    $addColumn('users', 'xp_points', 'INTEGER DEFAULT 0');
    $addColumn('users', 'google_sub', 'VARCHAR(255) DEFAULT NULL');
    $addColumn('users', 'email_verified', 'INTEGER DEFAULT 0');

    // Free demo preview flags for Guest & non-enrolled students
    $addColumn('videos', 'is_free_preview', 'INTEGER DEFAULT 0');
    $addColumn('notes', 'is_free_preview', 'INTEGER DEFAULT 0');
    $addColumn('notes', 'pdf_url', 'TEXT DEFAULT NULL');

    // Ensure notices_db exists
    try {
        if (DB_TYPE === 'sqlite') {
            $db->exec("CREATE TABLE IF NOT EXISTS notices_db (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                title TEXT NOT NULL,
                category TEXT NOT NULL,
                date TEXT NOT NULL,
                ref_no TEXT NOT NULL UNIQUE,
                urgent INTEGER DEFAULT 0,
                description TEXT NOT NULL,
                details TEXT NOT NULL,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP
            )");
            $db->exec("CREATE TABLE IF NOT EXISTS play_purchases (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                user_id INTEGER NOT NULL,
                course_id INTEGER NOT NULL,
                product_id TEXT NOT NULL,
                purchase_token TEXT UNIQUE NOT NULL,
                order_id TEXT,
                status TEXT NOT NULL DEFAULT 'verified',
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP
            )");
            $db->exec("CREATE TABLE IF NOT EXISTS otp_codes (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                email TEXT NOT NULL,
                code_hash TEXT NOT NULL,
                expires_at INTEGER NOT NULL,
                attempts INTEGER DEFAULT 0,
                verified INTEGER DEFAULT 0,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP
            )");
            $db->exec("CREATE TABLE IF NOT EXISTS organizers_db (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                branch TEXT NOT NULL,
                semester INTEGER NOT NULL,
                subject TEXT NOT NULL,
                title TEXT NOT NULL,
                paper_year TEXT DEFAULT '',
                file_url TEXT NOT NULL,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP
            )");
        } else {
            $db->exec("CREATE TABLE IF NOT EXISTS notices_db (
                id INT AUTO_INCREMENT PRIMARY KEY,
                title VARCHAR(255) NOT NULL,
                category VARCHAR(100) NOT NULL,
                date VARCHAR(50) NOT NULL,
                ref_no VARCHAR(100) NOT NULL UNIQUE,
                urgent INT DEFAULT 0,
                description TEXT NOT NULL,
                details TEXT NOT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
            $db->exec("CREATE TABLE IF NOT EXISTS play_purchases (
                id INT AUTO_INCREMENT PRIMARY KEY,
                user_id INT NOT NULL,
                course_id INT NOT NULL,
                product_id VARCHAR(255) NOT NULL,
                purchase_token VARCHAR(512) UNIQUE NOT NULL,
                order_id VARCHAR(255),
                status VARCHAR(50) NOT NULL DEFAULT 'verified',
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
            $db->exec("CREATE TABLE IF NOT EXISTS otp_codes (
                id INT AUTO_INCREMENT PRIMARY KEY,
                email VARCHAR(255) NOT NULL,
                code_hash VARCHAR(255) NOT NULL,
                expires_at INT NOT NULL,
                attempts INT DEFAULT 0,
                verified INT DEFAULT 0,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
            $db->exec("CREATE TABLE IF NOT EXISTS organizers_db (
                id INT AUTO_INCREMENT PRIMARY KEY,
                branch VARCHAR(50) NOT NULL,
                semester INT NOT NULL,
                subject VARCHAR(255) NOT NULL,
                title VARCHAR(255) NOT NULL,
                paper_year VARCHAR(50) DEFAULT '',
                file_url VARCHAR(1000) NOT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        }
        $addColumn('notices_db', 'pdf_url', 'TEXT DEFAULT NULL');
        try {
            if (DB_TYPE === 'sqlite') {
                $db->exec("CREATE INDEX IF NOT EXISTS idx_org_cat_br_sem ON organizers_db (doc_category, branch, semester)");
            } else {
                $idx = $db->query("SHOW INDEX FROM organizers_db WHERE Key_name = 'idx_org_cat_br_sem'")->fetch();
                if (!$idx) $db->exec("ALTER TABLE organizers_db ADD INDEX idx_org_cat_br_sem (doc_category, branch, semester)");
            }
        } catch (Exception $e) {}
        if ($all_ok) {
            @file_put_contents($flag_file, 'ok');
            $_SESSION['beu_schema_v7_ok'] = 1;
        }
    } catch (Exception $e) {
        // Ignore if tables cannot be created yet
    }
}

ensure_schema_migrations($db);

// Global settings helper (with per-request in-memory cache)
function get_settings($db, bool $refresh = false) {
    static $cached = null;
    if ($cached !== null && !$refresh) return $cached;
    $defaults = [
        'app_name' => 'BEU Bihar',
        'support_email' => 'support@beubihar.org.in',
        'support_phone' => '+91 612 254 0001',
        'razorpay_key' => '',
        'razorpay_secret' => '',
        'logo' => '',
        'upi_id' => '',
        'payment_mode' => 'sandbox',
        'google_client_id' => '',
        'google_client_secret' => '',
        'brevo_api_key' => '',
        'smtp_host' => 'smtp.gmail.com',
        'smtp_port' => 587,
        'smtp_user' => '',
        'smtp_pass' => '',
        'smtp_from_name' => 'BEU Bihar',
        'telegram_url' => 'https://t.me/beubihar',
        'whatsapp_url' => 'https://chat.whatsapp.com/',
        'hide_paid_courses' => 1,
        'maintenance_mode' => 0,
        'app_announcement' => '',
        'play_store_url' => 'https://play.google.com/store/apps/details?id=in.org.beubihar.app',
        'tester_group_url' => 'https://groups.google.com/g/beu-bihar-testers',
        'min_app_version' => '1.0.0'
    ];
    $applyEnvFallbacks = function(array $row): array {
        $env_map = [
            'google_client_id'     => 'GOOGLE_CLIENT_ID',
            'google_client_secret' => 'GOOGLE_CLIENT_SECRET',
            'brevo_api_key'        => 'BREVO_API_KEY',
            'razorpay_key'         => 'RAZORPAY_KEY',
            'razorpay_secret'      => 'RAZORPAY_SECRET',
            'upi_id'               => 'UPI_ID',
            'telegram_url'         => 'TELEGRAM_URL',
            'whatsapp_url'         => 'WHATSAPP_URL'
        ];
        foreach ($env_map as $col => $env_name) {
            if (empty(trim((string)($row[$col] ?? '')))) {
                $val = getenv($env_name);
                if ($val !== false && trim($val) !== '') {
                    $row[$col] = trim($val);
                }
            }
        }
        return $row;
    };

    try {
        $stmt = $db->query("SELECT * FROM settings LIMIT 1");
        $settings = $stmt->fetch();
        if (!$settings) {
            $cached = $applyEnvFallbacks($defaults);
            return $cached;
        }
        $cached = $applyEnvFallbacks(array_merge($defaults, $settings));
        return $cached;
    } catch (Exception $e) {
        $cached = $applyEnvFallbacks($defaults);
        return $cached;
    }
}

// CSRF Protection Helpers (Stateless HMAC for authenticated accounts + session fallback — immune to serverless cold hops)
function beu_actor_csrf_token(): ?string {
    $uid = (int)($_SESSION['user_id'] ?? 0);
    $aid = (int)($_SESSION['admin_id'] ?? 0);
    if ($uid <= 0 && $aid <= 0) return null;
    $bucket = (int)floor(time() / (86400 * 7));
    return hash_hmac('sha256', "CSRF|u{$uid}|a{$aid}|b{$bucket}", beu_auth_secret());
}

function csrf_token(): string {
    $actor = beu_actor_csrf_token();
    if ($actor !== null) {
        $_SESSION['csrf_token'] = $actor;
        return $actor;
    }
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string {
    return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') . '">';
}

function verify_csrf(?string $token = null): bool {
    $submitted = (string)($token ?? ($_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? ''));
    if ($submitted === '') return false;
    $uid = (int)($_SESSION['user_id'] ?? 0);
    $aid = (int)($_SESSION['admin_id'] ?? 0);
    if ($uid > 0 || $aid > 0) {
        $bucket = (int)floor(time() / (86400 * 7));
        foreach ([$bucket, $bucket - 1] as $b) {
            $expected = hash_hmac('sha256', "CSRF|u{$uid}|a{$aid}|b{$b}", beu_auth_secret());
            if (hash_equals($expected, $submitted)) return true;
        }
    }
    if (!empty($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $submitted)) {
        return true;
    }
    return false;
}

// Safe local redirect helper (prevents open redirect attacks)
function safe_redirect_path(?string $target, string $fallback = 'index.php'): string {
    if (empty($target)) return $fallback;
    $target = trim($target);
    // Reject protocol-relative or absolute URLs or newlines
    if (preg_match('/^(?:https?:)?\/\//i', $target) || strpbrk($target, "\r\n") !== false) {
        return $fallback;
    }
    // Strip leading slashes to keep relative inside app root
    $clean = ltrim($target, '/');
    if ($clean === '' || strpos($clean, '..') !== false) {
        return $fallback;
    }
    return $clean;
}

function is_admin_logged_in(): bool {
    return !empty($_SESSION['admin_id']);
}

function is_paid_courses_hidden(PDO $db): bool {
    $s = get_settings($db);
    return !isset($s['hide_paid_courses']) || intval($s['hide_paid_courses']) === 1;
}

function beu_course_visibility_sql(PDO $db, string $alias = ''): string {
    $p = $alias !== '' ? ($alias . '.') : '';
    if (is_paid_courses_hidden($db)) {
        return "{$p}is_hidden = 0 AND {$p}price <= 0";
    }
    return "{$p}is_hidden = 0";
}

function is_student_logged_in(): bool {
    return !empty($_SESSION['user_id']);
}

function require_student_login(): void {
    if (PHP_SAPI === 'cli') return;
    if (!isset($_SESSION['user_id']) && !is_admin_logged_in()) {
        $req = basename($_SERVER['PHP_SELF'] ?? 'index.php');
        $qs = !empty($_SERVER['QUERY_STRING']) ? ('?' . $_SERVER['QUERY_STRING']) : '';
        header('Location: login.php?redirect=' . urlencode($req . $qs));
        exit;
    }
}

function has_course_access(PDO $db, int $user_id, int $course_id): bool {
    if (is_admin_logged_in()) return true;
    if ($user_id <= 0 || $course_id <= 0) return false;
    $stmt = $db->prepare("SELECT COUNT(*) FROM orders WHERE user_id = ? AND course_id = ? AND status = 'success'");
    $stmt->execute([$user_id, $course_id]);
    if ($stmt->fetchColumn() > 0) return true;

    // Also allow free courses (price <= 0) if user is logged in? Require explicit free enrollment for tracking.
    return false;
}

function record_study_activity(PDO $db, int $user_id, int $xp_gain = 10): array {
    if ($user_id <= 0) return ['streak' => 0, 'xp' => 0];
    try {
        $stmt = $db->prepare("SELECT study_streak, last_study_date, xp_points FROM users WHERE id = ?");
        $stmt->execute([$user_id]);
        $row = $stmt->fetch();
        if (!$row) return ['streak' => 0, 'xp' => 0];

        $today = date('Y-m-d');
        $yesterday = date('Y-m-d', strtotime('-1 day'));
        $last = $row['last_study_date'] ?? '';
        $streak = (int)($row['study_streak'] ?? 0);
        $xp = (int)($row['xp_points'] ?? 0) + max(0, $xp_gain);

        if ($last === $today) {
            // Same day: keep current streak (at least 1)
            $streak = max(1, $streak);
        } elseif ($last === $yesterday) {
            $streak = $streak + 1;
        } else {
            $streak = 1;
        }

        $upd = $db->prepare("UPDATE users SET study_streak = ?, last_study_date = ?, xp_points = ? WHERE id = ?");
        $upd->execute([$streak, $today, $xp, $user_id]);
        return ['streak' => $streak, 'xp' => $xp];
    } catch (Exception $e) {
        return ['streak' => 0, 'xp' => 0];
    }
}

function get_course_progress(PDO $db, int $user_id, int $course_id): array {
    $result = ['total_videos' => 0, 'completed_videos' => 0, 'percent' => 0, 'last_video_id' => 0];
    if ($course_id <= 0) return $result;
    try {
        $stmt = $db->prepare("SELECT COUNT(*) FROM videos v JOIN chapters c ON v.chapter_id = c.id WHERE c.course_id = ?");
        $stmt->execute([$course_id]);
        $total = (int)$stmt->fetchColumn();
        $result['total_videos'] = $total;

        if ($user_id > 0 && $total > 0) {
            $stmt = $db->prepare("
                SELECT COUNT(*) FROM video_progress vp
                JOIN videos v ON vp.video_id = v.id
                JOIN chapters c ON v.chapter_id = c.id
                WHERE vp.user_id = ? AND c.course_id = ? AND vp.completed = 1
            ");
            $stmt->execute([$user_id, $course_id]);
            $completed = (int)$stmt->fetchColumn();
            $result['completed_videos'] = $completed;
            $result['percent'] = (int)min(100, round(($completed / $total) * 100));

            $stmt_last = $db->prepare("
                SELECT vp.video_id FROM video_progress vp
                JOIN videos v ON vp.video_id = v.id
                JOIN chapters c ON v.chapter_id = c.id
                WHERE vp.user_id = ? AND c.course_id = ?
                ORDER BY vp.updated_at DESC LIMIT 1
            ");
            $stmt_last->execute([$user_id, $course_id]);
            $result['last_video_id'] = (int)($stmt_last->fetchColumn() ?: 0);
        }
    } catch (Exception $e) {}
    return $result;
}

function validate_remote_media_url(string $url): bool {
    $parts = parse_url(trim($url));
    if (!$parts || empty($parts['scheme']) || empty($parts['host'])) return false;
    $scheme = strtolower($parts['scheme']);
    if (!in_array($scheme, ['http', 'https'], true)) return false;

    $host = strtolower($parts['host']);
    if (in_array($host, ['localhost', '127.0.0.1', '::1', '0.0.0.0'], true)) return false;
    if (filter_var($host, FILTER_VALIDATE_IP)) {
        if (!filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
            return false;
        }
    }
    return true;
}

function resolve_smart_video_source(array $video): array {
    if (($video['filename'] ?? '') === 'LINKED' && !empty($video['video_url'])) {
        $url = trim((string)$video['video_url']);
        if (preg_match('/(?:youtube\.com\/(?:watch\?(?:.*&)?v=|embed\/|live\/|shorts\/)|youtu\.be\/)([a-zA-Z0-9_-]{11})/i', $url, $m)) {
            return [
                'mode' => 'iframe',
                'provider' => 'youtube',
                'embed_url' => 'https://www.youtube-nocookie.com/embed/' . $m[1] . '?rel=0&modestbranding=1&iv_load_policy=3&playsinline=1&disablekb=1'
            ];
        }
        // Route Google Drive videos through our protected video_stream.php HTML5 player (no Drive pop-out leak!)
        if (preg_match('/drive\.google\.com\/file\/d\/([a-zA-Z0-9_-]+)/i', $url) ||
            preg_match('/drive\.google\.com\/(?:open|uc)\?(?:.*&)?id=([a-zA-Z0-9_-]+)/i', $url)) {
            return [
                'mode' => 'html5',
                'provider' => 'gdrive_stream',
                'embed_url' => ''
            ];
        }
    }
    return ['mode' => 'html5', 'provider' => 'stream', 'embed_url' => ''];
}

function beu_ensure_app_config_schema(PDO $db): void {
    static $done = false;
    if ($done) return;
    $done = true;
    try {
        if (DB_TYPE === 'sqlite') {
            $db->exec("CREATE TABLE IF NOT EXISTS app_config_kv (k TEXT PRIMARY KEY, v TEXT)");
            $db->exec("CREATE TABLE IF NOT EXISTS app_custom_tiles (id INTEGER PRIMARY KEY AUTOINCREMENT, section_name TEXT DEFAULT 'Featured Study', title TEXT NOT NULL, subtitle TEXT DEFAULT '', icon TEXT DEFAULT 'fa-book', color_grad TEXT DEFAULT 'from-indigo-600 to-blue-700', href TEXT NOT NULL, sort_order INTEGER DEFAULT 0, is_active INTEGER DEFAULT 1)");
        } else {
            $db->exec("CREATE TABLE IF NOT EXISTS app_config_kv (k VARCHAR(80) PRIMARY KEY, v TEXT)");
            $db->exec("CREATE TABLE IF NOT EXISTS app_custom_tiles (id INT AUTO_INCREMENT PRIMARY KEY, section_name VARCHAR(80) DEFAULT 'Featured Study', title VARCHAR(120) NOT NULL, subtitle VARCHAR(200) DEFAULT '', icon VARCHAR(50) DEFAULT 'fa-book', color_grad VARCHAR(80) DEFAULT 'from-indigo-600 to-blue-700', href VARCHAR(255) NOT NULL, sort_order INT DEFAULT 0, is_active TINYINT DEFAULT 1)");
        }
    } catch (Throwable $e) {}
}

function beu_default_visibility_config(string $preset = 'basic_approval'): array {
    if ($preset === 'full_ecosystem') {
        return [
            'app_preset' => 'full_ecosystem',
            'show_disclaimer_banner' => '1',
            'disclaimer_text' => 'Independent Student Study App — Not affiliated with or endorsed by Bihar Engineering University (BEU Patna) or any Government entity. Official university updates come from beu-bih.ac.in.',
            'hero_title' => 'BEU Study Companion',
            'hero_subtitle' => 'Syllabus, Solved PYQs, Notes & Peer Tools',
            'show_beu_connect' => '1',
            'show_semester_hub' => '1',
            'show_vault_planner' => '1',
            'show_courses_section' => '1',
            'show_exams_section' => '1',
            'show_university_section' => '1',
            'show_gov_portals' => '1',
            'show_notices_feature' => '1',
            'show_social_section' => '1',
            'show_custom_sections' => '1'
        ];
    }
    return [
        'app_preset' => 'basic_approval',
        'show_disclaimer_banner' => '1',
        'disclaimer_text' => 'Independent Student Study Companion — Not affiliated with, endorsed by, or representing Bihar Engineering University (BEU) or any Government entity. Study notes, syllabus outlines & calculators are curated for student learning.',
        'hero_title' => 'BEU Study Companion',
        'hero_subtitle' => 'B.Tech Syllabus Guides, PYQs, Notes & Calculators',
        'show_beu_connect' => '1',
        'show_semester_hub' => '1',
        'show_vault_planner' => '1',
        'show_courses_section' => '1',
        'show_exams_section' => '0',
        'show_university_section' => '0',
        'show_gov_portals' => '0',
        'show_notices_feature' => '0',
        'show_social_section' => '0',
        'show_custom_sections' => '1'
    ];
}

function get_app_visibility_config(PDO $db, bool $refresh = false): array {
    static $cache = null;
    if ($cache !== null && !$refresh) return $cache;
    beu_ensure_app_config_schema($db);
    $defaults = beu_default_visibility_config('basic_approval');
    try {
        $rows = $db->query("SELECT k, v FROM app_config_kv")->fetchAll(PDO::FETCH_KEY_PAIR);
        if (is_array($rows)) {
            foreach ($rows as $rk => $rv) {
                $defaults[$rk] = (string)$rv;
            }
        }
    } catch (Throwable $e) {}
    $cache = $defaults;
    return $cache;
}

function save_app_visibility_config(PDO $db, array $pairs): void {
    beu_ensure_app_config_schema($db);
    foreach ($pairs as $k => $v) {
        $k = substr(preg_replace('/[^a-z0-9_]/', '', strtolower((string)$k)), 0, 80);
        if ($k === '') continue;
        if (DB_TYPE === 'sqlite') {
            $db->prepare("INSERT OR REPLACE INTO app_config_kv (k, v) VALUES (?, ?)")->execute([$k, (string)$v]);
        } else {
            $db->prepare("INSERT INTO app_config_kv (k, v) VALUES (?, ?) ON DUPLICATE KEY UPDATE v = VALUES(v)")->execute([$k, (string)$v]);
        }
    }
}

function get_app_custom_tiles(PDO $db, bool $only_active = true): array {
    beu_ensure_app_config_schema($db);
    try {
        $sql = $only_active
            ? "SELECT * FROM app_custom_tiles WHERE is_active = 1 ORDER BY sort_order ASC, id DESC"
            : "SELECT * FROM app_custom_tiles ORDER BY sort_order ASC, id DESC";
        return $db->query($sql)->fetchAll() ?: [];
    } catch (Throwable $e) {
        return [];
    }
}
?>
