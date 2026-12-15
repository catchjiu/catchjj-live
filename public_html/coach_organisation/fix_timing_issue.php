<?php
/**
 * Fix Timing Issue
 * This script will diagnose and fix the timing issue
 */

session_start();
require_once '../db_config.php';

// Check if user is logged in and has admin permissions
if (!isset($_SESSION['admin_loggedin']) || $_SESSION['admin_loggedin'] !== true) {
    die('Access denied. Please log in as admin.');
}

$competition_id = 3;

try {
    echo "<h2>Timing Issue Diagnosis and Fix</h2>";
    
    // Check current competition start time
    $stmt = $link->prepare("SELECT start_time FROM competitions WHERE id = ?");
    $stmt->bind_param("i", $competition_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $competition = $result->fetch_assoc();
    
    echo "<h3>Current Competition Start Time:</h3>";
    echo "<p><strong>Raw value:</strong> " . ($competition['start_time'] ?? 'NULL') . "</p>";
    
    // Parse the time
    $start_time_parts = explode(':', $competition['start_time']);
    $competition_start_minutes = ($start_time_parts[0] * 60) + $start_time_parts[1];
    echo "<p><strong>Parsed minutes:</strong> $competition_start_minutes</p>";
    
    // Check first few matches
    $stmt = $link->prepare("SELECT match_number, start_time_minutes FROM competition_match_schedule WHERE competition_id = ? ORDER BY match_number LIMIT 3");
    $stmt->bind_param("i", $competition_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    echo "<h3>Current Match Times:</h3>";
    echo "<table border='1' cellpadding='5'>";
    echo "<tr><th>Match #</th><th>Stored Minutes</th><th>Expected Minutes</th><th>Difference</th></tr>";
    
    $expected_offset = 0;
    while ($row = $result->fetch_assoc()) {
        $expected_minutes = $competition_start_minutes + $expected_offset;
        $difference = $row['start_time_minutes'] - $expected_minutes;
        
        echo "<tr>";
        echo "<td>" . $row['match_number'] . "</td>";
        echo "<td>" . $row['start_time_minutes'] . "</td>";
        echo "<td>" . $expected_minutes . "</td>";
        echo "<td>" . $difference . "</td>";
        echo "</tr>";
        
        $expected_offset += 2; // 2 minutes between matches
    }
    echo "</table>";
    
    // Fix the timing by updating the match schedule
    echo "<h3>Fixing Match Times...</h3>";
    
    $stmt = $link->prepare("SELECT match_number, start_time_minutes FROM competition_match_schedule WHERE competition_id = ? ORDER BY match_number");
    $stmt->bind_param("i", $competition_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $offset = 0;
    $update_stmt = $link->prepare("UPDATE competition_match_schedule SET start_time_minutes = ? WHERE competition_id = ? AND match_number = ?");
    
    while ($row = $result->fetch_assoc()) {
        $correct_time = $competition_start_minutes + $offset;
        $update_stmt->bind_param("iii", $correct_time, $competition_id, $row['match_number']);
        $update_stmt->execute();
        
        echo "<p>Match " . $row['match_number'] . ": " . $row['start_time_minutes'] . " → " . $correct_time . " minutes</p>";
        
        $offset += 2; // 2 minutes between matches
    }
    
    echo "<p><strong>✅ Match times updated successfully!</strong></p>";
    echo "<p><a href='view_brackets.php?competition_id=$competition_id'>View Updated Brackets</a></p>";
    
} catch (Exception $e) {
    echo "<p style='color: red;'>Error: " . $e->getMessage() . "</p>";
}
?>

