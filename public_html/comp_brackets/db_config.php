<?php
/*
 * Production Database Configuration File
 * 
 * This file is configured for your live environment only.
 * Database: catchjj-tn-35303030e735
 */

// Start output buffering to prevent header issues
if (ob_get_level() == 0) {
    ob_start();
}

// =========================================================================
// Session Configuration for Production
// =========================================================================
if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
    @session_set_cookie_params(0, '/');
}

// =========================================================================
// ENVIRONMENT-AWARE DATABASE CONFIGURATION
// =========================================================================
// Detect if we're running locally (MAMP) or on live server
$is_local = false;

// Check if running from command line (assume local for CLI)
if (php_sapi_name() === 'cli') {
    $is_local = true;
} else {
    // Check HTTP_HOST for web requests
    $http_host = $_SERVER['HTTP_HOST'] ?? '';
    $is_local = (strpos($http_host, 'localhost') !== false || 
                 strpos($http_host, '127.0.0.1') !== false ||
                 strpos($http_host, '8888') !== false);
}

if ($is_local) {
    // Local MAMP configuration
    define('DB_SERVER', 'localhost');
    define('DB_USERNAME', 'root');
    define('DB_PASSWORD', 'root');
    define('DB_NAME', 'catchjj-tn-35303030e735');
} else {
    // Live server configuration
    define('DB_SERVER', getenv('DB_SERVER') ?: 'localhost');
    define('DB_USERNAME', getenv('DB_USERNAME') ?: 'catchjj-tn-35303030e735');
    define('DB_PASSWORD', getenv('DB_PASSWORD') ?: '');
    define('DB_NAME', getenv('DB_NAME') ?: 'catchjj-tn-35303030e735');
}

// =========================================================================
// BACKWARD COMPATIBILITY VARIABLES
// =========================================================================
$host = DB_SERVER;
$username = DB_USERNAME;
$password = DB_PASSWORD;
$dbname = DB_NAME;

// =========================================================================
// DATABASE CONNECTION
// =========================================================================
$link = mysqli_connect(DB_SERVER, DB_USERNAME, DB_PASSWORD, DB_NAME);

// Check connection
if($link === false){
    die("ERROR: Could not connect to production database. " . mysqli_connect_error() . 
        " (Server: " . DB_SERVER . ", Database: " . DB_NAME . ")");
}

// =========================================================================
// CHARACTER SET AND COLLATION CONFIGURATION
// =========================================================================
// Set the character set to utf8mb4 to support Chinese characters properly
mysqli_set_charset($link, "utf8mb4");

// Set the collation to ensure consistency
mysqli_query($link, "SET collation_connection = 'utf8mb4_unicode_ci'");

// =========================================================================
// PDO CONFIGURATION FOR TOURNAMENT SYSTEM
// =========================================================================
// PDO connection options
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
    PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci"
];

// Create PDO connection string
$dsn = "mysql:host=" . DB_SERVER . ";dbname=" . DB_NAME . ";charset=utf8mb4";

// Create PDO connection
try {
    $pdo = new PDO($dsn, DB_USERNAME, DB_PASSWORD, $options);
} catch (PDOException $e) {
    // Log error for debugging
    error_log("Database connection failed: " . $e->getMessage());
    error_log("Environment: " . ($is_local ? 'LOCAL' : 'LIVE'));
    error_log("Host: " . DB_SERVER . ", User: " . DB_USERNAME . ", DB: " . DB_NAME);
    
    // Show user-friendly error
    if ($is_local) {
        die("Local database connection failed: " . $e->getMessage());
    } else {
        die("Live database connection failed. Please check your hosting credentials.");
    }
}

// =========================================================================
// ADDITIONAL PRODUCTION SETTINGS
// =========================================================================
// Set timezone if needed
date_default_timezone_set('Asia/Taipei');

// Error reporting for production (adjust as needed)
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

?>