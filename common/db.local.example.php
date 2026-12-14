<?php
// Rename this file to db.local.php inside /common/ if you want to connect external MySQL (e.g. TiDB Cloud / Aiven / cPanel).
// Leave it as db.local.example.php if you use ClawCloud Run / Docker env vars or local SQLite (beubihar.db).

define('DB_TYPE', 'mysql');
define('DB_HOST', 'gateway01.ap-southeast-1.prod.aws.tidbcloud.com');
define('DB_PORT', '4000');
define('DB_NAME', 'beubihar');
define('DB_USER', 'your_db_user');
define('DB_PASS', 'YOUR_DB_PASSWORD');
