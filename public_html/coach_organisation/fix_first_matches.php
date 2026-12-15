<?php
/**
 * Fix First Matches Timing
 * This script will fix only the first few matches that are showing incorrect times
 */

session_start();
require_once '../db_config.php';

// Check if user is logged in and has admin permissions
if (!isset($_SESSION['admin_loggedin']) || $_SESSION['admin_loggedin'] !== true) {
    die('Access denied. Please log in as admin.');
}

$competition_id = 3;

try {
    echo "<h2>Fix First Matches Timing</h2>";
    
    // Get competition start time
    $stmt = $link->prepare("SELECT start_time FROM competitions WHERE id = ?");
    $stmt->bind_param("i", $competition_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $competition = $result->fetch_assoc();
    
    $competition_start_time = $competition['start_time'];
    $start_time_parts = explode(':', $competition_start_time);
    $competition_start_minutes = ($start_time_parts[0] * 60) + $start_time_parts[1];
    
    echo "<p><strong>Competition start time:</strong> $competition_start_time ($competition_start_minutes minutes)</p>";
    
    // Get first 10 matches to see what's wrong
    $stmt = $link->prepare("SELECT match_number, start_time_minutes FROM competition_match_schedule WHERE competition_id = ? ORDER BY match_number LIMIT 10");
    $stmt->bind_param("i", $competition_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    echo "<h3>Current Match Times (First 10):</h3>";
    echo "<table border='1' cellpadding='5'>";
    echo "<tr><th>Match #</th><th>Current Minutes</th><th>Current Time</th><th>Should Be</th><th>Correct Minutes</th></tr>";
    
    $matches = [];
    while ($row = $result->fetch_assoc()) {
        $matches[] = $row;
        
        $current_hours = floor($row['start_time_minutes'] / 60);
        $current_minutes = $row['start_time_minutes'] % 60;
        $current_time = sprintf('%02d:%02d', $current_hours, $current_minutes);
        
        // Calculate what it should be (starting from 0 offset)
        $correct_offset = (count($matches) - 1) * 2; // 2 minutes between matches
        $correct_minutes = $competition_start_minutes + $correct_offset;
        $correct_hours = floor($correct_minutes / 60);
        $correct_minutes_only = $correct_minutes % 60;
        $correct_time = sprintf('%02d:%02d', $correct_hours, $correct_minutes_only);
        
        echo "<tr>";
        echo "<td>" . $row['match_number'] . "</td>";
        echo "<td>" . $row['start_time_minutes'] . "</td>";
        echo "<td>" . $current_time . "</td>";
        echo "<td>" . $correct_time . "</td>";
        echo "<td>" . $correct_minutes . "</td>";
        echo "</tr>";
    }
    echo "</table>";
    
    // Fix the first few matches
    echo "<h3>Fixing First 10 Matches...</h3>";
    
    $update_stmt = $link->prepare("UPDATE competition_match_schedule SET start_time_minutes = ? WHERE competition_id = ? AND match_number = ?");
    
    foreach ($matches as $index => $match) {
        $correct_offset = $index * 2; // 2 minutes between matches
        $correct_minutes = $competition_start_minutes + $correct_offset;
        
        $update_stmt->bind_param("iii", $correct_minutes, $competition_id, $match['match_number']);
        $update_stmt->execute();
        
        $correct_hours = floor($correct_minutes / 60);
        $correct_minutes_only = $correct_minutes % 60;
        $correct_time = sprintf('%02d:%02d', $correct_hours, $correct_minutes_only);
        
        echo "<p>Match " . $match['match_number'] . ": " . $match['start_time_minutes'] . " → " . $correct_minutes . " ($correct_time)</p>";
    }
    
    echo "<p><strong>✅ First 10 matches updated successfully!</strong></p>";
    echo "<p><a href='view_brackets.php?competition_id=$competition_id'>View Updated Brackets</a></p>";
    
} catch (Exception $e) {
    echo "<p style='color: red;'>Error: " . $e->getMessage() . "</p>";
}
?>

