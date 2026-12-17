<?php
/**
 * config.php
 * Purpose: config component in the Pet Care Management System.
 * Comments describe the main classes, methods, and important processing sections.
 */
declare(strict_types=1);

// Local XAMPP configuration. Change these values if your MySQL credentials differ.
defined('DB_HOST') || define('DB_HOST', '127.0.0.1');
defined('DB_NAME') || define('DB_NAME', 'petcare_db');
defined('DB_USER') || define('DB_USER', 'root');
defined('DB_PASS') || define('DB_PASS', '');
defined('APP_TIMEZONE') || define('APP_TIMEZONE', 'Africa/Cairo');
// Set PETCARE_FORCE_HTTPS=true in the production environment after installing a valid TLS certificate.
$forceHttps = filter_var(getenv('PETCARE_FORCE_HTTPS') ?: 'false', FILTER_VALIDATE_BOOLEAN);
if ($forceHttps && PHP_SAPI !== 'cli' && empty($_SERVER['HTTPS']) && ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') !== 'https') {
    $host = $_SERVER['HTTP_HOST'] ?? '';
    if ($host !== '' && !preg_match('/[^a-zA-Z0-9.:-]/', $host)) {
        header('Location: https://' . $host . ($_SERVER['REQUEST_URI'] ?? '/'), true, 301);
        exit;
    }
}

date_default_timezone_set(APP_TIMEZONE);

if (PHP_SAPI !== 'cli' && session_status() !== PHP_SESSION_ACTIVE) {
    $isHttps = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    ini_set('session.use_strict_mode', '1');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'secure'   => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}
