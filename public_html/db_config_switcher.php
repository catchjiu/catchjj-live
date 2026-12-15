<?php
/*
 * Database Configuration Switcher
 * 
 * This file helps you easily switch between local and production database configurations.
 * 
 * Usage:
 * 1. For local development: Set $environment = 'local';
 * 2. For production: Set $environment = 'production';
 * 3. Include this file in your application instead of the specific config files
 */

// =========================================================================
// ENVIRONMENT CONFIGURATION
// =========================================================================
// Change this to switch between environments
$environment = 'local'; // Options: 'local' or 'production'

// =========================================================================
// ENVIRONMENT DETECTION AND CONFIG LOADING
// =========================================================================
switch ($environment) {
    case 'local':
        if (file_exists(__DIR__ . '/db_config_local.php')) {
            require_once __DIR__ . '/db_config_local.php';
            error_log("Loaded local database configuration");
        } else {
            die("ERROR: Local database configuration file (db_config_local.php) not found!");
        }
        break;
        
    case 'production':
        if (file_exists(__DIR__ . '/db_config.php')) {
            require_once __DIR__ . '/db_config.php';
            error_log("Loaded production database configuration");
        } else {
            die("ERROR: Production database configuration file (db_config.php) not found!");
        }
        break;
        
    default:
        die("ERROR: Invalid environment specified. Use 'local' or 'production'.");
}

// =========================================================================
// ENVIRONMENT HELPER FUNCTIONS
// =========================================================================
function getCurrentEnvironment() {
    global $environment;
    return $environment;
}

function isLocalEnvironment() {
    return getCurrentEnvironment() === 'local';
}

function isProductionEnvironment() {
    return getCurrentEnvironment() === 'production';
}

// =========================================================================
// CONFIGURATION SUMMARY
// =========================================================================
if (isLocalEnvironment()) {
    error_log("Running in LOCAL development environment");
    error_log("Database: " . DB_NAME . " on " . DB_SERVER);
} else {
    error_log("Running in PRODUCTION environment");
    error_log("Database: " . DB_NAME . " on " . DB_SERVER);
}

?>

