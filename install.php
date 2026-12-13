<?php
// /install.php - CLI installer + 1-Click Cloud / Shared MySQL Web Setup Wizard
$lock_file = __DIR__ . '/common/.installed.lock';
$db_local_file = __DIR__ . '/common/db.local.php';

function ensure_upload_dirs(): void {
    $dirs = [
        __DIR__ . '/uploads',
        __DIR__ . '/uploads/banners',
        __DIR__ . '/uploads/courses',
        __DIR__ . '/uploads/videos',
        __DIR__ . '/uploads/notes',
        __DIR__ . '/uploads/assignments',
        __DIR__ . '/uploads/certificates'
    ];
    foreach ($dirs as $dir) {
        if (!file_exists($dir)) {
            @mkdir($dir, 0775, true);
        }
    }
}

function run_full_schema_and_seed(PDO $db, string $db_type, array $opts = []): array {
    ensure_upload_dirs();

    if ($db_type === 'sqlite') {
        $queries = [
            "CREATE TABLE IF NOT EXISTS users (id INTEGER PRIMARY KEY AUTOINCREMENT, name TEXT NOT NULL, phone TEXT NOT NULL, email TEXT UNIQUE NOT NULL, password TEXT NOT NULL, created_at DATETIME DEFAULT CURRENT_TIMESTAMP)",
            "CREATE TABLE IF NOT EXISTS admin (id INTEGER PRIMARY KEY AUTOINCREMENT, username TEXT UNIQUE NOT NULL, password TEXT NOT NULL)",
            "CREATE TABLE IF NOT EXISTS banners (id INTEGER PRIMARY KEY AUTOINCREMENT, image TEXT NOT NULL, link TEXT)",
            "CREATE TABLE IF NOT EXISTS courses (id INTEGER PRIMARY KEY AUTOINCREMENT, title TEXT NOT NULL, mrp REAL NOT NULL, price REAL NOT NULL, category TEXT NOT NULL DEFAULT 'Development', description TEXT, image TEXT NOT NULL, created_at DATETIME DEFAULT CURRENT_TIMESTAMP)",
            "CREATE TABLE IF NOT EXISTS chapters (id INTEGER PRIMARY KEY AUTOINCREMENT, course_id INTEGER NOT NULL, title TEXT NOT NULL, FOREIGN KEY(course_id) REFERENCES courses(id) ON DELETE CASCADE)",
            "CREATE TABLE IF NOT EXISTS videos (id INTEGER PRIMARY KEY AUTOINCREMENT, chapter_id INTEGER NOT NULL, title TEXT NOT NULL, filename TEXT NOT NULL, video_url TEXT DEFAULT NULL, video_url_720p TEXT DEFAULT NULL, video_url_360p TEXT DEFAULT NULL, FOREIGN KEY(chapter_id) REFERENCES chapters(id) ON DELETE CASCADE)",
            "CREATE TABLE IF NOT EXISTS orders (id INTEGER PRIMARY KEY AUTOINCREMENT, user_id INTEGER NOT NULL, course_id INTEGER NOT NULL, amount REAL NOT NULL, status TEXT NOT NULL, razorpay_order_id TEXT, created_at DATETIME DEFAULT CURRENT_TIMESTAMP, FOREIGN KEY(user_id) REFERENCES users(id), FOREIGN KEY(course_id) REFERENCES courses(id))",
            "CREATE TABLE IF NOT EXISTS settings (id INTEGER PRIMARY KEY AUTOINCREMENT, app_name TEXT NOT NULL, razorpay_key TEXT, razorpay_secret TEXT, support_email TEXT NOT NULL, support_phone TEXT NOT NULL)",
            "CREATE TABLE IF NOT EXISTS notes (id INTEGER PRIMARY KEY AUTOINCREMENT, chapter_id INTEGER NOT NULL, title TEXT NOT NULL, filename TEXT NOT NULL, created_at DATETIME DEFAULT CURRENT_TIMESTAMP, FOREIGN KEY(chapter_id) REFERENCES chapters(id) ON DELETE CASCADE)",
            "CREATE TABLE IF NOT EXISTS quiz_questions (id INTEGER PRIMARY KEY AUTOINCREMENT, chapter_id INTEGER NOT NULL, question TEXT NOT NULL, option_a TEXT NOT NULL, option_b TEXT NOT NULL, option_c TEXT NOT NULL, option_d TEXT NOT NULL, correct_option TEXT NOT NULL, explanation TEXT, FOREIGN KEY(chapter_id) REFERENCES chapters(id) ON DELETE CASCADE)",
            "CREATE TABLE IF NOT EXISTS quiz_attempts (id INTEGER PRIMARY KEY AUTOINCREMENT, user_id INTEGER NOT NULL, chapter_id INTEGER NOT NULL, score INTEGER NOT NULL, total_questions INTEGER NOT NULL, attempted_at DATETIME DEFAULT CURRENT_TIMESTAMP, FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE, FOREIGN KEY(chapter_id) REFERENCES chapters(id) ON DELETE CASCADE)",
            "CREATE TABLE IF NOT EXISTS video_progress (id INTEGER PRIMARY KEY AUTOINCREMENT, user_id INTEGER NOT NULL, video_id INTEGER NOT NULL, progress_seconds REAL NOT NULL DEFAULT 0, completed INTEGER DEFAULT 0, updated_at DATETIME DEFAULT CURRENT_TIMESTAMP, UNIQUE(user_id, video_id), FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE, FOREIGN KEY(video_id) REFERENCES videos(id) ON DELETE CASCADE)",
            "CREATE TABLE IF NOT EXISTS certificates (id INTEGER PRIMARY KEY AUTOINCREMENT, user_id INTEGER NOT NULL, course_id INTEGER NOT NULL, certificate_code TEXT UNIQUE NOT NULL, issued_at DATETIME DEFAULT CURRENT_TIMESTAMP, FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE, FOREIGN KEY(course_id) REFERENCES courses(id) ON DELETE CASCADE)",
            "CREATE TABLE IF NOT EXISTS certificate_templates (id INTEGER PRIMARY KEY AUTOINCREMENT, course_id INTEGER UNIQUE NOT NULL, title TEXT NOT NULL, signatory TEXT NOT NULL, FOREIGN KEY(course_id) REFERENCES courses(id) ON DELETE CASCADE)",
            "CREATE TABLE IF NOT EXISTS discussions (id INTEGER PRIMARY KEY AUTOINCREMENT, course_id INTEGER NOT NULL, user_id INTEGER NOT NULL, is_admin INTEGER DEFAULT 0, message TEXT NOT NULL, parent_id INTEGER DEFAULT NULL, status TEXT NOT NULL DEFAULT 'approved', created_at DATETIME DEFAULT CURRENT_TIMESTAMP, FOREIGN KEY(course_id) REFERENCES courses(id) ON DELETE CASCADE, FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE)",
            "CREATE TABLE IF NOT EXISTS assignments (id INTEGER PRIMARY KEY AUTOINCREMENT, course_id INTEGER NOT NULL, title TEXT NOT NULL, description TEXT, file_path TEXT, deadline DATETIME NOT NULL, created_at DATETIME DEFAULT CURRENT_TIMESTAMP, FOREIGN KEY(course_id) REFERENCES courses(id) ON DELETE CASCADE)",
            "CREATE TABLE IF NOT EXISTS assignment_submissions (id INTEGER PRIMARY KEY AUTOINCREMENT, assignment_id INTEGER NOT NULL, user_id INTEGER NOT NULL, file_path TEXT NOT NULL, grade TEXT DEFAULT NULL, feedback TEXT DEFAULT NULL, submitted_at DATETIME DEFAULT CURRENT_TIMESTAMP, FOREIGN KEY(assignment_id) REFERENCES assignments(id) ON DELETE CASCADE, FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE)"
        ];
    } else {
        $queries = [
            "CREATE TABLE IF NOT EXISTS users (id INT AUTO_INCREMENT PRIMARY KEY, name VARCHAR(255) NOT NULL, phone VARCHAR(50) NOT NULL, email VARCHAR(255) UNIQUE NOT NULL, password VARCHAR(255) NOT NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
            "CREATE TABLE IF NOT EXISTS admin (id INT AUTO_INCREMENT PRIMARY KEY, username VARCHAR(255) UNIQUE NOT NULL, password VARCHAR(255) NOT NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
            "CREATE TABLE IF NOT EXISTS banners (id INT AUTO_INCREMENT PRIMARY KEY, image VARCHAR(255) NOT NULL, link VARCHAR(255)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
            "CREATE TABLE IF NOT EXISTS courses (id INT AUTO_INCREMENT PRIMARY KEY, title VARCHAR(255) NOT NULL, mrp DECIMAL(10,2) NOT NULL, price DECIMAL(10,2) NOT NULL, category VARCHAR(100) NOT NULL DEFAULT 'Development', description TEXT, image VARCHAR(255) NOT NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
            "CREATE TABLE IF NOT EXISTS chapters (id INT AUTO_INCREMENT PRIMARY KEY, course_id INT NOT NULL, title VARCHAR(255) NOT NULL, FOREIGN KEY(course_id) REFERENCES courses(id) ON DELETE CASCADE) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
            "CREATE TABLE IF NOT EXISTS videos (id INT AUTO_INCREMENT PRIMARY KEY, chapter_id INT NOT NULL, title VARCHAR(255) NOT NULL, filename VARCHAR(255) NOT NULL, video_url VARCHAR(1000) DEFAULT NULL, video_url_720p VARCHAR(1000) DEFAULT NULL, video_url_360p VARCHAR(1000) DEFAULT NULL, FOREIGN KEY(chapter_id) REFERENCES chapters(id) ON DELETE CASCADE) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
            "CREATE TABLE IF NOT EXISTS orders (id INT AUTO_INCREMENT PRIMARY KEY, user_id INT NOT NULL, course_id INT NOT NULL, amount DECIMAL(10,2) NOT NULL, status VARCHAR(50) NOT NULL, razorpay_order_id VARCHAR(255), created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE, FOREIGN KEY(course_id) REFERENCES courses(id) ON DELETE CASCADE) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
            "CREATE TABLE IF NOT EXISTS settings (id INT AUTO_INCREMENT PRIMARY KEY, app_name VARCHAR(255) NOT NULL, razorpay_key VARCHAR(255), razorpay_secret VARCHAR(255), support_email VARCHAR(255) NOT NULL, support_phone VARCHAR(255) NOT NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
            "CREATE TABLE IF NOT EXISTS notes (id INT AUTO_INCREMENT PRIMARY KEY, chapter_id INT NOT NULL, title VARCHAR(255) NOT NULL, filename VARCHAR(255) NOT NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, FOREIGN KEY(chapter_id) REFERENCES chapters(id) ON DELETE CASCADE) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
            "CREATE TABLE IF NOT EXISTS quiz_questions (id INT AUTO_INCREMENT PRIMARY KEY, chapter_id INT NOT NULL, question TEXT NOT NULL, option_a TEXT NOT NULL, option_b TEXT NOT NULL, option_c TEXT NOT NULL, option_d TEXT NOT NULL, correct_option VARCHAR(10) NOT NULL, explanation TEXT, FOREIGN KEY(chapter_id) REFERENCES chapters(id) ON DELETE CASCADE) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
            "CREATE TABLE IF NOT EXISTS quiz_attempts (id INT AUTO_INCREMENT PRIMARY KEY, user_id INT NOT NULL, chapter_id INT NOT NULL, score INT NOT NULL, total_questions INT NOT NULL, attempted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE, FOREIGN KEY(chapter_id) REFERENCES chapters(id) ON DELETE CASCADE) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
            "CREATE TABLE IF NOT EXISTS video_progress (id INT AUTO_INCREMENT PRIMARY KEY, user_id INT NOT NULL, video_id INT NOT NULL, progress_seconds DECIMAL(10,2) NOT NULL DEFAULT 0.00, completed INT DEFAULT 0, updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP, UNIQUE KEY user_video (user_id, video_id), FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE, FOREIGN KEY(video_id) REFERENCES videos(id) ON DELETE CASCADE) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
            "CREATE TABLE IF NOT EXISTS certificates (id INT AUTO_INCREMENT PRIMARY KEY, user_id INT NOT NULL, course_id INT NOT NULL, certificate_code VARCHAR(100) UNIQUE NOT NULL, issued_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE, FOREIGN KEY(course_id) REFERENCES courses(id) ON DELETE CASCADE) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
            "CREATE TABLE IF NOT EXISTS certificate_templates (id INT AUTO_INCREMENT PRIMARY KEY, course_id INT UNIQUE NOT NULL, title VARCHAR(255) NOT NULL, signatory VARCHAR(255) NOT NULL, FOREIGN KEY(course_id) REFERENCES courses(id) ON DELETE CASCADE) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
            "CREATE TABLE IF NOT EXISTS discussions (id INT AUTO_INCREMENT PRIMARY KEY, course_id INT NOT NULL, user_id INT NOT NULL, is_admin INT DEFAULT 0, message TEXT NOT NULL, parent_id INT DEFAULT NULL, status VARCHAR(50) NOT NULL DEFAULT 'approved', created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, FOREIGN KEY(course_id) REFERENCES courses(id) ON DELETE CASCADE, FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
            "CREATE TABLE IF NOT EXISTS assignments (id INT AUTO_INCREMENT PRIMARY KEY, course_id INT NOT NULL, title VARCHAR(255) NOT NULL, description TEXT, file_path VARCHAR(255), deadline DATETIME NOT NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, FOREIGN KEY(course_id) REFERENCES courses(id) ON DELETE CASCADE) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
            "CREATE TABLE IF NOT EXISTS assignment_submissions (id INT AUTO_INCREMENT PRIMARY KEY, assignment_id INT NOT NULL, user_id INT NOT NULL, file_path VARCHAR(255) NOT NULL, grade VARCHAR(50) DEFAULT NULL, feedback TEXT DEFAULT NULL, submitted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, FOREIGN KEY(assignment_id) REFERENCES assignments(id) ON DELETE CASCADE, FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
        ];
    }

    foreach ($queries as $q) {
        $db->exec($q);
    }

    if (function_exists('ensure_schema_migrations')) {
        ensure_schema_migrations($db, true);
    }

    // Admin account
    $admin_pass = trim($opts['admin_pass'] ?? '');
    $stmt = $db->query("SELECT COUNT(*) FROM admin WHERE username = 'admin'");
    if ((int)$stmt->fetchColumn() === 0) {
        $pw = $admin_pass !== '' ? $admin_pass : '123456';
        $db->prepare("INSERT INTO admin (username, password) VALUES ('admin', ?)")
            ->execute([password_hash($pw, PASSWORD_DEFAULT)]);
    } elseif ($admin_pass !== '') {
        $db->prepare("UPDATE admin SET password = ? WHERE username = 'admin'")
            ->execute([password_hash($admin_pass, PASSWORD_DEFAULT)]);
    }

    // Settings row
    $app_name = trim($opts['app_name'] ?? 'BEU Bihar');
    $support_email = trim($opts['support_email'] ?? 'support@beubihar.org.in');
    $support_phone = trim($opts['support_phone'] ?? '+91 612 254 0001');
    $brevo_key = trim($opts['brevo_api_key'] ?? '');
    $g_id = trim($opts['google_client_id'] ?? '');
    $g_sec = trim($opts['google_client_secret'] ?? '');

    $min_sid = (int)$db->query("SELECT MIN(id) FROM settings")->fetchColumn();
    if ($min_sid === 0) {
        $db->prepare("INSERT INTO settings (app_name, support_email, support_phone, brevo_api_key, google_client_id, google_client_secret, payment_mode) VALUES (?, ?, ?, ?, ?, ?, 'sandbox')")
            ->execute([$app_name, $support_email, $support_phone, $brevo_key, $g_id, $g_sec]);
    } elseif (!empty($opts['update_settings'])) {
        $db->prepare("UPDATE settings SET app_name = ?, support_email = ?, support_phone = ?, brevo_api_key = COALESCE(NULLIF(?, ''), brevo_api_key), google_client_id = COALESCE(NULLIF(?, ''), google_client_id), google_client_secret = COALESCE(NULLIF(?, ''), google_client_secret) WHERE id = ?")
            ->execute([$app_name, $support_email, $support_phone, $brevo_key, $g_id, $g_sec, $min_sid]);
    }

    // Seed all 6 BEU branches, courses & 48 PYQ organizers
    $seed_stats = [];
    if (file_exists(__DIR__ . '/common/beu_data.php')) {
        require_once __DIR__ . '/common/beu_data.php';
        if (function_exists('seed_beu_full_ecosystem')) {
            $seed_stats = seed_beu_full_ecosystem($db);
        }
    }

    return $seed_stats;
}

// CLI mode (preserves automated local/Docker installs)
if (PHP_SAPI === 'cli') {
    if ((getenv('DB_TYPE') ?: '') === 'mysql' && getenv('DB_HOST') && getenv('DB_NAME') && getenv('DB_USER')) {
        try {
            $pre_opts = [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION];
            $ca = getenv('DB_SSL_CA') ?: '';
            if ($ca !== '' && defined('PDO::MYSQL_ATTR_SSL_CA')) {
                $pre_opts[PDO::MYSQL_ATTR_SSL_CA] = $ca;
            }
            $pre_dsn = 'mysql:host=' . getenv('DB_HOST') . ';port=' . (getenv('DB_PORT') ?: '3306') . ';charset=utf8mb4';
            $pre_pdo = new PDO($pre_dsn, getenv('DB_USER'), getenv('DB_PASS') ?: '', $pre_opts);
            $safe_db = preg_replace('/[^a-zA-Z0-9_]/', '', getenv('DB_NAME'));
            if ($safe_db !== '') {
                $pre_pdo->exec("CREATE DATABASE IF NOT EXISTS `$safe_db` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
            }
        } catch (Throwable $e) {
            fwrite(STDERR, "DB pre-create notice: " . $e->getMessage() . "\n");
        }
    }
    require_once __DIR__ . '/common/config.php';
    $cli_opts = [
        'admin_pass' => getenv('ADMIN_PASSWORD') ?: '',
        'app_name' => getenv('APP_NAME') ?: 'BEU Bihar',
        'support_email' => getenv('SUPPORT_EMAIL') ?: 'support@beubihar.org.in',
        'support_phone' => getenv('SUPPORT_PHONE') ?: '+91 612 254 0001',
        'brevo_api_key' => getenv('BREVO_API_KEY') ?: '',
        'google_client_id' => getenv('GOOGLE_CLIENT_ID') ?: '',
        'google_client_secret' => getenv('GOOGLE_CLIENT_SECRET') ?: ''
    ];
    run_full_schema_and_seed($db, DB_TYPE, $cli_opts);
    echo "Installation completed successfully.\n";
    exit(0);
}

// Web mode lock check
if (file_exists($lock_file) && file_exists($db_local_file)) {
    ?>
    <!DOCTYPE html>
    <html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title>Already Installed</title><script src="https://cdn.tailwindcss.com"></script></head>
    <body class="bg-slate-950 text-white min-h-screen flex items-center justify-center p-4">
        <div class="max-w-md w-full bg-slate-900 border border-white/10 rounded-3xl p-6 text-center space-y-4">
            <h1 class="text-xl font-extrabold text-emerald-400">BEU Bihar Already Installed</h1>
            <p class="text-xs text-slate-300">Installer is locked for security (`common/.installed.lock`). Open Login or Admin Studio to manage your site.</p>
            <div class="flex gap-3 justify-center">
                <a href="login.php" class="px-5 py-2.5 rounded-xl bg-cyan-500 text-slate-950 font-extrabold text-xs">Open Student Login</a>
                <a href="admin/login.php" class="px-5 py-2.5 rounded-xl bg-white/10 text-white font-bold text-xs">Admin Studio</a>
            </div>
        </div>
    </body></html>
    <?php
    exit;
}

$setup_err = '';
$setup_ok = '';
$seed_summary = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $db_type = ($_POST['db_type'] ?? 'mysql') === 'sqlite' ? 'sqlite' : 'mysql';
    $db_host = trim($_POST['db_host'] ?? '');
    $db_port = trim($_POST['db_port'] ?? '3306') ?: '3306';
    $db_name = trim($_POST['db_name'] ?? '');
    $db_user = trim($_POST['db_user'] ?? '');
    $db_pass = $_POST['db_pass'] ?? '';
    $admin_pass = trim($_POST['admin_pass'] ?? '');

    if ($db_type === 'mysql' && ($db_host === '' || $db_name === '' || $db_user === '')) {
        $setup_err = 'Please fill MySQL Host, Database Name, and Username from your database provider.';
    } elseif (strlen($admin_pass) < 6) {
        $setup_err = 'Please choose an Admin password of at least 6 characters.';
    } else {
        try {
            if ($db_type === 'mysql') {
                $dsn = "mysql:host=$db_host;port=$db_port;dbname=$db_name;charset=utf8mb4";
                $pdo_opts = [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION];
                $ssl_ca = trim($_POST['db_ssl_ca'] ?? '');
                if ($ssl_ca === '' && file_exists('/etc/ssl/certs/ca-certificates.crt')) {
                    $ssl_ca = '/etc/ssl/certs/ca-certificates.crt';
                }
                if ($ssl_ca !== '' && defined('PDO::MYSQL_ATTR_SSL_CA')) {
                    $pdo_opts[PDO::MYSQL_ATTR_SSL_CA] = $ssl_ca;
                }
                $test_pdo = new PDO($dsn, $db_user, $db_pass, $pdo_opts);
                $config_php = "<?php\n"
                    . "// Auto-generated by BEU Bihar 1-Click Installer\n"
                    . "define('DB_TYPE', 'mysql');\n"
                    . "define('DB_HOST', " . var_export($db_host, true) . ");\n"
                    . "define('DB_PORT', " . var_export($db_port, true) . ");\n"
                    . "define('DB_NAME', " . var_export($db_name, true) . ");\n"
                    . "define('DB_USER', " . var_export($db_user, true) . ");\n"
                    . "define('DB_PASS', " . var_export($db_pass, true) . ");\n"
                    . ($ssl_ca !== '' ? "define('DB_SSL_CA', " . var_export($ssl_ca, true) . ");\n" : '');
            } else {
                $config_php = "<?php\n"
                    . "// Auto-generated by BEU Bihar 1-Click Installer\n"
                    . "define('DB_TYPE', 'sqlite');\n";
            }

            if (@file_put_contents($db_local_file, $config_php) === false) {
                throw new RuntimeException('Cannot write common/db.local.php. Check folder write permissions.');
            }

            require_once __DIR__ . '/common/config.php';
            $seed_summary = run_full_schema_and_seed($db, DB_TYPE, [
                'update_settings' => true,
                'app_name' => trim($_POST['app_name'] ?? 'BEU Bihar'),
                'support_email' => trim($_POST['support_email'] ?? 'support@beubihar.org.in'),
                'support_phone' => trim($_POST['support_phone'] ?? '+91 612 254 0001'),
                'admin_pass' => $admin_pass,
                'brevo_api_key' => trim($_POST['brevo_api_key'] ?? ''),
                'google_client_id' => trim($_POST['google_client_id'] ?? ''),
                'google_client_secret' => trim($_POST['google_client_secret'] ?? '')
            ]);

            @file_put_contents($lock_file, 'Installed at ' . date('c'));
            $setup_ok = 'Installation complete! All tables created, Admin configured, and BEU courses/PYQs seeded.';
        } catch (Throwable $e) {
            @unlink($db_local_file);
            $setup_err = 'Connection / Setup Error: ' . $e->getMessage();
        }
    }
}

$scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https') ? 'https' : 'http';
$cur_host = $_SERVER['HTTP_HOST'] ?? 'localhost:3000';
$base_path = rtrim(dirname($_SERVER['SCRIPT_NAME'] ?? '/install.php'), '/\\');
$live_origin = $scheme . '://' . $cur_host;
$live_cb = $live_origin . ($base_path ? $base_path : '') . '/api/google_oauth_callback.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BEU Bihar • 1-Click Hosting Setup</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
</head>
<body class="bg-slate-950 text-slate-100 min-h-screen flex items-center justify-center p-4" style="background: radial-gradient(circle at 15% 15%, rgba(6,182,212,0.2), transparent 45%), radial-gradient(circle at 85% 20%, rgba(99,102,241,0.22), transparent 45%), #06091A;">
    <div class="max-w-xl w-full bg-slate-900/80 backdrop-blur-xl border border-white/15 rounded-3xl p-6 sm:p-8 shadow-2xl space-y-5">
        <div class="text-center space-y-1.5">
            <span class="px-3 py-1 rounded-full bg-cyan-500/20 border border-cyan-400/35 text-cyan-300 text-[10px] font-extrabold uppercase tracking-widest">
                Cloud / Shared MySQL Wizard
            </span>
            <h1 class="text-2xl font-extrabold text-white">BEU Bihar 1-Click Auto Setup</h1>
            <p class="text-xs text-slate-400">Writes <code>common/db.local.php</code>, creates all 17 tables, seeds 6 BEU branches + 48 PYQ organizers &amp; secures Admin.</p>
        </div>

        <?php if ($setup_err !== ''): ?>
            <div class="p-3.5 rounded-2xl bg-red-500/20 border border-red-400/35 text-red-200 text-xs font-bold">
                <i class="fas fa-exclamation-triangle mr-1"></i> <?php echo htmlspecialchars($setup_err); ?>
            </div>
        <?php endif; ?>

        <?php if ($setup_ok !== ''): ?>
            <div class="p-5 rounded-2xl bg-emerald-500/20 border border-emerald-400/35 text-emerald-200 space-y-3">
                <p class="text-sm font-extrabold"><i class="fas fa-check-circle mr-1"></i> <?php echo htmlspecialchars($setup_ok); ?></p>
                <p class="text-xs text-slate-200">
                    Courses added: <strong><?php echo intval($seed_summary['courses'] ?? 0); ?></strong> •
                    PYQ Organizers added: <strong><?php echo intval($seed_summary['organizers'] ?? 0); ?></strong>
                </p>
                <div class="flex flex-wrap gap-2.5 pt-2">
                    <a href="login.php" class="px-5 py-2.5 rounded-xl bg-gradient-to-r from-cyan-500 to-indigo-600 text-white text-xs font-extrabold uppercase">Open Student App</a>
                    <a href="admin/login.php" class="px-5 py-2.5 rounded-xl bg-white/15 text-white text-xs font-extrabold uppercase">Open Admin Studio (user: admin)</a>
                </div>
            </div>
        <?php else: ?>
            <form method="POST" class="space-y-4">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-[10px] font-extrabold uppercase tracking-widest text-slate-400 mb-1">Database Engine</label>
                        <select name="db_type" id="db_type" onchange="document.getElementById('mysql_fields').classList.toggle('hidden', this.value !== 'mysql')" class="w-full bg-slate-950 border border-white/15 rounded-xl px-3.5 py-2.5 text-xs font-bold">
                            <option value="mysql" selected>MySQL (TiDB Cloud / Aiven / cPanel)</option>
                            <option value="sqlite">SQLite (Local / VPS)</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-[10px] font-extrabold uppercase tracking-widest text-slate-400 mb-1">Set Admin Password *</label>
                        <input type="password" name="admin_pass" required minlength="6" placeholder="Min 6 characters" class="w-full bg-slate-950 border border-white/15 rounded-xl px-3.5 py-2.5 text-xs">
                    </div>
                </div>

                <div id="mysql_fields" class="p-4 rounded-2xl bg-black/30 border border-white/10 space-y-3">
                    <p class="text-[11px] font-extrabold text-cyan-300 uppercase tracking-wider">MySQL Connection Details (TiDB Cloud / Aiven / cPanel)</p>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                        <div class="sm:col-span-2">
                            <label class="block text-[10px] font-bold text-slate-400 mb-1">MySQL Hostname *</label>
                            <input type="text" name="db_host" placeholder="gateway01.ap-southeast-1.prod.aws.tidbcloud.com" class="w-full bg-slate-950 border border-white/15 rounded-xl px-3 py-2 text-xs font-mono">
                        </div>
                        <div>
                            <label class="block text-[10px] font-bold text-slate-400 mb-1">Port (TiDB: 4000 / Std: 3306)</label>
                            <input type="text" name="db_port" value="4000" class="w-full bg-slate-950 border border-white/15 rounded-xl px-3 py-2 text-xs font-mono">
                        </div>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                        <div>
                            <label class="block text-[10px] font-bold text-slate-400 mb-1">MySQL Database Name *</label>
                            <input type="text" name="db_name" placeholder="beubihar" class="w-full bg-slate-950 border border-white/15 rounded-xl px-3 py-2 text-xs font-mono">
                        </div>
                        <div>
                            <label class="block text-[10px] font-bold text-slate-400 mb-1">MySQL Username *</label>
                            <input type="text" name="db_user" placeholder="db_username" class="w-full bg-slate-950 border border-white/15 rounded-xl px-3 py-2 text-xs font-mono">
                        </div>
                    </div>
                    <div>
                        <label class="block text-[10px] font-bold text-slate-400 mb-1">MySQL Password *</label>
                        <input type="password" name="db_pass" class="w-full bg-slate-950 border border-white/15 rounded-xl px-3 py-2 text-xs font-mono">
                    </div>
                </div>

                <div class="p-4 rounded-2xl bg-indigo-500/10 border border-indigo-400/25 space-y-2.5">
                    <p class="text-[11px] font-extrabold text-indigo-300 uppercase tracking-wider">Optional Free OTP &amp; Google Auth (Can also edit later in Admin)</p>
                    <p class="text-[10px] text-slate-300">Google Callback URI for this site: <code class="text-cyan-300"><?php echo htmlspecialchars($live_cb); ?></code></p>
                    <input type="text" name="brevo_api_key" placeholder="Brevo API Key (xkeysib-... for Free Email OTP)" class="w-full bg-slate-950 border border-white/15 rounded-xl px-3 py-2 text-xs font-mono">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                        <input type="text" name="google_client_id" placeholder="Google OAuth Client ID" class="w-full bg-slate-950 border border-white/15 rounded-xl px-3 py-2 text-xs font-mono">
                        <input type="password" name="google_client_secret" placeholder="Google Client Secret" class="w-full bg-slate-950 border border-white/15 rounded-xl px-3 py-2 text-xs font-mono">
                    </div>
                </div>

                <button type="submit" class="w-full py-3.5 rounded-2xl bg-gradient-to-r from-cyan-500 via-indigo-600 to-violet-600 text-white font-extrabold text-xs uppercase tracking-widest shadow-xl">
                    Install &amp; Seed Everything Automatically <i class="fas fa-rocket ml-1"></i>
                </button>
            </form>
        <?php endif; ?>
    </div>
</body>
</html>
