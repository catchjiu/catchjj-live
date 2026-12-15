<?php
/*
 * Production Database Configuration File
 * 
 * This file contains the production server database settings.
 * Copy this to your production server and rename it to db_config.php
 * 
 * IMPORTANT: Update the database credentials below with your actual production values
 */

// =========================================================================
// Session cookie settings for production
// =========================================================================
if (session_status() === PHP_SESSION_NONE) {
    @session_set_cookie_params(0, '/');
}
// =========================================================================

// ** Production Server Configuration **
define('DB_SERVER', 'localhost'); // Usually localhost for shared hosting
define('DB_USERNAME', 'your_production_username'); // UPDATE THIS with your actual username
define('DB_PASSWORD', 'your_production_password'); // UPDATE THIS with your actual password
define('DB_NAME', 'your_production_database'); // UPDATE THIS with your actual database name

/* Attempt to connect to MySQL database */
$link = mysqli_connect(DB_SERVER, DB_USERNAME, DB_PASSWORD, DB_NAME);

// Check connection
if($link === false){
    die("ERROR: Could not connect to production database. " . mysqli_connect_error() . 
        " (Server: " . DB_SERVER . ", Database: " . DB_NAME . ")");
}

// Set the character set to utf8mb4 to support Chinese characters properly
mysqli_set_charset($link, "utf8mb4");

// Set the collation to ensure consistency
mysqli_query($link, "SET collation_connection = 'utf8mb4_unicode_ci'");

?>
