<?php
// Check Competition Categories Table Structure
// This script checks the current structure of the competition_categories table

// Enable error display for debugging
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Include the database config
require_once "../db_config.php";

// Require admin access
require_once "../session_middleware.php";
requireAdminAccess();

echo "<h2>Competition Categories Table Structure Check</h2>";

// Check table structure
$structure_sql = "DESCRIBE competition_categories";
$structure_result = mysqli_query($link, $structure_sql);

if ($structure_result) {
    echo "<h3>Table Structure:</h3>";
    echo "<table border='1' cellpadding='5' cellspacing='0'>";
    echo "<tr><th>Field</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th><th>Extra</th></tr>";
    
    while ($row = mysqli_fetch_assoc($structure_result)) {
        echo "<tr>";
        echo "<td>" . htmlspecialchars($row['Field']) . "</td>";
        echo "<td>" . htmlspecialchars($row['Type']) . "</td>";
        echo "<td>" . htmlspecialchars($row['Null']) . "</td>";
        echo "<td>" . htmlspecialchars($row['Key']) . "</td>";
        echo "<td>" . htmlspecialchars($row['Default']) . "</td>";
        echo "<td>" . htmlspecialchars($row['Extra']) . "</td>";
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "<p style='color: red;'>Error checking table structure: " . mysqli_error($link) . "</p>";
}

// Check if belt_level column exists
$check_belt_sql = "SELECT COUNT(*) as count FROM INFORMATION_SCHEMA.COLUMNS 
                   WHERE TABLE_SCHEMA = DATABASE() 
                   AND TABLE_NAME = 'competition_categories' 
                   AND COLUMN_NAME = 'belt_level'";
$check_belt_result = mysqli_query($link, $check_belt_sql);
$belt_exists = mysqli_fetch_assoc($check_belt_result);

echo "<h3>Belt Level Column Check:</h3>";
if ($belt_exists['count'] > 0) {
    echo "<p style='color: green;'><strong>✓ belt_level column EXISTS</strong></p>";
    
    // Show sample data
    $sample_sql = "SELECT * FROM competition_categories LIMIT 10";
    $sample_result = mysqli_query($link, $sample_sql);
    
    if ($sample_result && mysqli_num_rows($sample_result) > 0) {
        echo "<h3>Sample Data:</h3>";
        echo "<table border='1' cellpadding='5' cellspacing='0'>";
        
        // Get column names
        $first_row = mysqli_fetch_assoc($sample_result);
        echo "<tr>";
        foreach (array_keys($first_row) as $column) {
            echo "<th>" . htmlspecialchars($column) . "</th>";
        }
        echo "</tr>";
        
        // Reset result pointer
        mysqli_data_seek($sample_result, 0);
        
        // Show data
        while ($row = mysqli_fetch_assoc($sample_result)) {
            echo "<tr>";
            foreach ($row as $value) {
                echo "<td>" . htmlspecialchars($value ?? 'NULL') . "</td>";
            }
            echo "</tr>";
        }
        echo "</table>";
    }
    
} else {
    echo "<p style='color: red;'><strong>✗ belt_level column DOES NOT EXIST</strong></p>";
    echo "<p>This explains why the division changes aren't working!</p>";
    
    // Check what columns do exist
    $columns_sql = "SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS 
                    WHERE TABLE_SCHEMA = DATABASE() 
                    AND TABLE_NAME = 'competition_categories'";
    $columns_result = mysqli_query($link, $columns_sql);
    
    echo "<h3>Available Columns:</h3>";
    echo "<ul>";
    while ($row = mysqli_fetch_assoc($columns_result)) {
        echo "<li>" . htmlspecialchars($row['COLUMN_NAME']) . "</li>";
    }
    echo "</ul>";
}

// Check competition entries to see how belt levels are stored there
echo "<h3>Competition Entries Belt Levels:</h3>";
$entries_sql = "SELECT DISTINCT belt_level, COUNT(*) as count 
                FROM competition_entries 
                GROUP BY belt_level 
                ORDER BY belt_level";
$entries_result = mysqli_query($link, $entries_sql);

if ($entries_result) {
    echo "<table border='1' cellpadding='5' cellspacing='0'>";
    echo "<tr><th>Belt Level</th><th>Count</th></tr>";
    while ($row = mysqli_fetch_assoc($entries_result)) {
        echo "<tr>";
        echo "<td>" . htmlspecialchars($row['belt_level']) . "</td>";
        echo "<td>" . htmlspecialchars($row['count']) . "</td>";
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "<p style='color: red;'>Error checking competition entries: " . mysqli_error($link) . "</p>";
}

mysqli_close($link);
?>
