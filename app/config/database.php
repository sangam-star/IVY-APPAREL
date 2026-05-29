<?php
// ============================================
// .env Loader
// ============================================
function loadEnv($path) {
    if (!file_exists($path)) return;
    $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        $line = trim($line);
        if ($line === '' || str_starts_with($line, '#')) continue;
        $parts = explode('=', $line, 2);
        if (count($parts) !== 2) continue;
        $key = trim($parts[0]);
        $value = trim($parts[1]);
        $value = trim($value, '"\'');
        putenv("$key=$value");
        $_ENV[$key] = $value;
    }
}
loadEnv(__DIR__ . '/../../.env');

// ============================================
// Application Bootstrap
// ============================================
$is_admin_path = (strpos($_SERVER['SCRIPT_NAME'] ?? '', '/admin/') !== false);
if (session_status() === PHP_SESSION_NONE) {
    session_name($is_admin_path ? 'ADMINSESSID' : 'PHPSESSID');
    session_set_cookie_params(0);
    ini_set('session.gc_maxlifetime', 900);
    session_start();
}
error_reporting(E_ALL);
ini_set('display_errors', getenv('APP_DEBUG') === 'true' ? '1' : '0');
date_default_timezone_set(getenv('APP_TIMEZONE') ?: 'Asia/Kathmandu');

define('DB_HOST', getenv('DB_HOST') ?: 'localhost');
define('DB_USER', getenv('DB_USER') ?: 'root');
define('DB_PASS', getenv('DB_PASS') ?: '');
define('DB_NAME', getenv('DB_NAME') ?: 'ivy_apparel');
define('DB_CHARSET', getenv('DB_CHARSET') ?: 'utf8mb4');

define('SITE_URL', getenv('SITE_URL') ?: 'http://localhost/ecommerce-5th/public/');
define('ADMIN_URL', getenv('ADMIN_URL') ?: 'http://localhost/ecommerce-5th/public/admin/');
define('ASSETS_URL', getenv('ASSETS_URL') ?: 'http://localhost/ecommerce-5th/public/assets/');
define('UPLOADS_URL', getenv('UPLOADS_URL') ?: 'http://localhost/ecommerce-5th/public/uploads/');

try {
    $pdo = new PDO(
        "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET,
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
            PDO::ATTR_STRINGIFY_FETCHES => false,
        ]
    );
} catch (PDOException $e) {
    die("Database connection failed. Please check your configuration.");
}

require_once __DIR__ . '/../middleware/SessionGuard.php';
require_once __DIR__ . '/../helpers/functions.php';
require_once __DIR__ . '/../helpers/validation.php';
require_once __DIR__ . '/security.php';

try {
    $settings = getSiteSettings();
} catch (Exception $e) {
    $settings = [];
}
