<?php
/*
 * MAMP Database Configuration for Tournament System
 * This uses standard MAMP database credentials for local development
 */

// MAMP Database configuration
$host = 'localhost';
$port = '8889'; // MAMP default MySQL port
$dbname = 'catchjj-tn-35303030e735';
$username = 'root'; // MAMP default username
$password = 'root'; // MAMP default password

// PDO connection options
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
    PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci"
];

// Create PDO connection string with port
$dsn = "mysql:host=$host;port=$port;dbname=$dbname;charset=utf8mb4";

// Set timezone
date_default_timezone_set('Asia/Taipei');

// Error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('log_errors', 1);

// Test connection
try {
    $pdo = new PDO($dsn, $username, $password, $options);
    // Connection successful
} catch (PDOException $e) {
    // If connection fails, try without port
    $dsn = "mysql:host=$host;dbname=$dbname;charset=utf8mb4";
    try {
        $pdo = new PDO($dsn, $username, $password, $options);
    } catch (PDOException $e2) {
        // Connection failed
        die("Database connection failed: " . $e2->getMessage());
    }
}
?>