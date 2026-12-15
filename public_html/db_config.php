<?php
/*
 * Production Database Configuration File
 * 
 * This file is configured for your live environment only.
 * Database: catchjj-tn-35303030e735
 */

// =========================================================================
// App base path (MAMP subdirectory support — no-op on production)
// =========================================================================
require_once __DIR__ . '/includes/app_paths.php';

// =========================================================================
// Session Configuration for Production
// =========================================================================
if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
    // Keep staff and member sessions for 30 days instead of dying with the browser tab.
    $sessionLifetime = 60 * 60 * 24 * 30;
    ini_set('session.gc_maxlifetime', (string) $sessionLifetime);
    ini_set('session.cookie_lifetime', (string) $sessionLifetime);
    @session_set_cookie_params($sessionLifetime, app_session_cookie_path());
}

// =========================================================================
// DATABASE CONFIGURATION
// Local override: if db_config.local.php exists, it is loaded instead of
// the production credentials below. Add that file to .gitignore.
// =========================================================================
$_local_config = __DIR__ . '/db_config.local.php';
if (file_exists($_local_config)) {
    require_once $_local_config;
} else {
    // Production credentials
    define('DB_SERVER',   getenv('DB_SERVER') ?: 'localhost');
    define('DB_USERNAME', getenv('DB_USERNAME') ?: 'catchjj-tn-35303030e735');
    define('DB_PASSWORD', getenv('DB_PASSWORD') ?: '');
    define('DB_NAME',     getenv('DB_NAME') ?: 'catchjj-tn-35303030e735');
}

// =========================================================================
// BACKWARD COMPATIBILITY VARIABLES
// =========================================================================
$host = DB_SERVER;
$username = DB_USERNAME;
$password = DB_PASSWORD;
$dbname = DB_NAME;

// =========================================================================
// DATABASE CONNECTION WITH ERROR HANDLING
// =========================================================================
try {
    $link = mysqli_connect(DB_SERVER, DB_USERNAME, DB_PASSWORD, DB_NAME);
    
    // Check connection
    if($link === false){
        $error_msg = "ERROR: Could not connect to production database. " . mysqli_connect_error() . 
                    " (Server: " . DB_SERVER . ", Database: " . DB_NAME . ")";
        error_log($error_msg);
        die($error_msg);
    }
    
    // =========================================================================
    // CHARACTER SET AND COLLATION CONFIGURATION
    // =========================================================================
    // Set charset and collation — SET NAMES is the most reliable approach as it
    // atomically sets character_set_client, character_set_connection,
    // character_set_results, and collation_connection in one command.
    if (!mysqli_query($link, "SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci")) {
        // Fallback: try setting charset via the API then just utf8mb4 names
        mysqli_set_charset($link, "utf8mb4");
        error_log("Warning: Could not SET NAMES utf8mb4: " . mysqli_error($link));
    }
    
    // =========================================================================
    // CONNECTION VERIFICATION
    // =========================================================================
    // Test the connection with a simple query
    $test_result = mysqli_query($link, "SELECT 1 as connection_test");
    if (!$test_result) {
        error_log("Warning: Database connection test failed: " . mysqli_error($link));
    } else {
        mysqli_free_result($test_result);
    }
    
} catch (Exception $e) {
    error_log("Database connection exception: " . $e->getMessage());
    die("Database connection failed: " . $e->getMessage());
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

// =========================================================================
// CONNECTION STATUS CHECK
// =========================================================================
if (!isset($link) || !$link) {
    error_log("Critical: Database connection variable not properly set");
    die("Critical: Database connection not available");
}

if (APP_BASE_PATH !== '') {
    app_start_html_rewriter();
} elseif (ob_get_level() === 0) {
    ob_start();
}

?>
