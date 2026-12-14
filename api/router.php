<?php
/**
 * /api/router.php — Single-Function Serverless Front Controller for Vercel (`vercel-php`)
 * Executes all root, /admin/*, and /api/* PHP pages within 1 serverless function quota
 * while preserving exact relative paths, $_SERVER vars, and working directories.
 */

$__app_root = realpath(__DIR__ . '/..');
$__raw_route = $_GET['__route'] ?? '';
unset($_GET['__route'], $_REQUEST['__route']);

// Strip internal Vercel rewrite param from QUERY_STRING so auth deep-link redirects stay exact
if (!empty($_SERVER['QUERY_STRING'])) {
    parse_str($_SERVER['QUERY_STRING'], $__qs_arr);
    unset($__qs_arr['__route']);
    $_SERVER['QUERY_STRING'] = http_build_query($__qs_arr);
}

if ($__raw_route === '') {
    $__uri_path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
    $__raw_route = ltrim($__uri_path, '/');
}

$__rel = ltrim(str_replace('\\', '/', trim((string)$__raw_route)), '/');
if ($__rel === '' || $__rel === '/') {
    $__rel = 'index.php';
} elseif (rtrim($__rel, '/') === 'admin') {
    $__rel = 'admin/index.php';
}

// Strict traversal & private-folder guard
if ($__rel === 'forbidden'
    || strpos($__rel, '..') !== false
    || str_starts_with($__rel, 'common/')
    || str_starts_with($__rel, '.')
    || $__rel === 'api/router.php'
    || substr($__rel, -4) !== '.php') {
    http_response_code(403);
    echo 'Forbidden';
    exit;
}

$__target = realpath($__app_root . DIRECTORY_SEPARATOR . $__rel);
if (!$__target || strpos($__target, $__app_root) !== 0 || !is_file($__target)) {
    http_response_code(404);
    echo '404 Not Found';
    exit;
}

$_SERVER['SCRIPT_FILENAME'] = $__target;
$_SERVER['SCRIPT_NAME'] = '/' . $__rel;
$_SERVER['PHP_SELF'] = '/' . $__rel;
chdir(dirname($__target));

require $__target;
