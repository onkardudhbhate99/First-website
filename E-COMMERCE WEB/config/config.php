<?php
/**
 * OMIIZ2CX - Digital Product Selling Website
 * Configuration & Environment Setup
 */

// Start session if not already active
if (session_status() === PHP_SESSION_NONE) {
    // Secure session cookie settings
    ini_set('session.cookie_httponly', 1);
    ini_set('session.use_only_cookies', 1);
    session_start();
}

// Error reporting (can be disabled in production)
error_reporting(E_ALL & ~E_NOTICE & ~E_DEPRECATED);
ini_set('display_errors', 0);

// Base application paths
define('APP_ROOT', dirname(__DIR__));
define('STORAGE_PATH', APP_ROOT . DIRECTORY_SEPARATOR . 'storage');
define('DOWNLOADS_PATH', STORAGE_PATH . DIRECTORY_SEPARATOR . 'downloads');
define('UPLOADS_PATH', STORAGE_PATH . DIRECTORY_SEPARATOR . 'uploads');

// Auto-detect Base URL
$protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' || (isset($_SERVER['SERVER_PORT']) && $_SERVER['SERVER_PORT'] == 443)) ? "https://" : "http://";
$host = $_SERVER['HTTP_HOST'] ?? 'localhost';
$scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? ''));
// Clean scriptDir if running from subfolder or admin
$baseDir = preg_replace('#/(admin|includes|config|assets|storage).*$#i', '', $scriptDir);
$baseDir = rtrim($baseDir, '/');
define('BASE_URL', $protocol . $host . ($baseDir ? $baseDir : ''));

// Database configuration defaults
define('DB_HOST', getenv('DB_HOST') ?: '127.0.0.1');
define('DB_PORT', getenv('DB_PORT') ?: '3306');
define('DB_NAME', getenv('DB_NAME') ?: 'omiiz2cx_db');
define('DB_USER', getenv('DB_USER') ?: 'root');
define('DB_PASS', getenv('DB_PASS') !== false ? getenv('DB_PASS') : '');
define('DB_CHARSET', 'utf8mb4');

// Default Branding fallbacks
define('SITE_NAME', 'OMIIZ2CX');
define('SITE_TAGLINE', 'Premium Digital Products, Source Code & UI Kits');
define('DEFAULT_CURRENCY', '₹');
define('DEFAULT_CURRENCY_CODE', 'INR');

// Load helper functions
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/database.php';
