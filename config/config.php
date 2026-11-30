<?php
declare(strict_types=1);

define('APP_NAME', 'Blaze231 Certificate Generator');
define('APP_BRAND', 'Blaze231 Technologies');
define('APP_ROOT', dirname(__DIR__));
define('APP_BASE_URL', rtrim((string) (getenv('APP_BASE_URL') ?: ''), '/'));
define('DB_HOST', (string) (getenv('DB_HOST') ?: '127.0.0.1'));
define('DB_PORT', (string) (getenv('DB_PORT') ?: '3306'));
define('DB_NAME', (string) (getenv('DB_NAME') ?: 'blaze231_certificate_generator'));
define('DB_USER', (string) (getenv('DB_USER') ?: 'root'));
define('DB_PASSWORD', (string) (getenv('DB_PASSWORD') ?: ''));
define('MAX_UPLOAD_BYTES', 2 * 1024 * 1024);

$appTimezone = (string) (getenv('APP_TIMEZONE') ?: '');
if ($appTimezone !== '') {
    date_default_timezone_set($appTimezone);
}

if (session_status() !== PHP_SESSION_ACTIVE) {
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    session_name('blaze231_session');
    session_set_cookie_params([
        'httponly' => true,
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'samesite' => 'Lax',
    ]);
    session_start();
}

require_once APP_ROOT . '/lib/templates.php';
require_once APP_ROOT . '/lib/database.php';
require_once APP_ROOT . '/lib/designs.php';
require_once APP_ROOT . '/lib/app.php';
require_once APP_ROOT . '/lib/certificate.php';
