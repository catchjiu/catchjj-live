<?php
/**
 * Debug Match 1 Timing Issue
 * This script will investigate why only Match 1 has the wrong time
 */

session_start();
require_once '../db_config.php';

// Check if user is logged in and has admin permissions
if (!isset($_SESSION['admin_loggedin']) || $_SESSION['admin_loggedin'] !== true) {
    die('Access denied. Please log in as admin.');
}

$competition_id = 3;

try {
    echo "<h2>Debug Match 1 Timing Issue</h2>";
    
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
    
    // Get first 5 matches to see the pattern
    $stmt = $link->prepare("SELECT match_number, start_time_minutes FROM competition_match_schedule WHERE competition_id = ? ORDER BY match_number LIMIT 5");
    $stmt->bind_param("i", $competition_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    echo "<h3>First 5 Matches Analysis:</h3>";
    echo "<table border='1' cellpadding='5'>";
    echo "<tr><th>Match #</th><th>Stored Minutes</th><th>Display Time</th><th>Expected Minutes</th><th>Expected Time</th><th>Difference</th></tr>";
    
    $expected_offset = 0;
    while ($row = $result->fetch_assoc()) {
        $stored_minutes = $row['start_time_minutes'];
        $stored_hours = floor($stored_minutes / 60);
        $stored_minutes_only = $stored_minutes % 60;
        $stored_time = sprintf('%02d:%02d', $stored_hours, $stored_minutes_only);
        
        $expected_minutes = $competition_start_minutes + $expected_offset;
        $expected_hours = floor($expected_minutes / 60);
        $expected_minutes_only = $expected_minutes % 60;
        $expected_time = sprintf('%02d:%02d', $expected_hours, $expected_minutes_only);
        
        $difference = $stored_minutes - $expected_minutes;
        
        echo "<tr>";
        echo "<td>" . $row['match_number'] . "</td>";
        echo "<td>" . $stored_minutes . "</td>";
        echo "<td>" . $stored_time . "</td>";
        echo "<td>" . $expected_minutes . "</td>";
        echo "<td>" . $expected_time . "</td>";
        echo "<td>" . $difference . "</td>";
        echo "</tr>";
        
        $expected_offset += 2; // 2 minutes between matches
    }
    echo "</table>";
    
    // Check if there's a pattern in the differences
    echo "<h3>Analysis:</h3>";
    
    $stmt = $link->prepare("SELECT match_number, start_time_minutes FROM competition_match_schedule WHERE competition_id = ? ORDER BY match_number LIMIT 5");
    $stmt->bind_param("i", $competition_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $differences = [];
    $expected_offset = 0;
    while ($row = $result->fetch_assoc()) {
        $expected_minutes = $competition_start_minutes + $expected_offset;
        $difference = $row['start_time_minutes'] - $expected_minutes;
        $differences[] = $difference;
        $expected_offset += 2;
    }
    
    echo "<p><strong>Differences from expected:</strong> " . implode(', ', $differences) . "</p>";
    
    if (count(array_unique($differences)) == 1) {
        echo "<p>✅ All matches have the same offset difference: " . $differences[0] . " minutes</p>";
        echo "<p>This suggests a systematic error in the bracket generation logic.</p>";
    } else {
        echo "<p>❌ Matches have different offset differences, suggesting individual calculation errors.</p>";
    }
    
    // Check if Match 1 specifically has a different pattern
    $match_1_difference = $differences[0];
    $other_differences = array_slice($differences, 1);
    
    if ($match_1_difference != $other_differences[0]) {
        echo "<p><strong>Match 1 has a unique difference:</strong> $match_1_difference minutes</p>";
        echo "<p><strong>Other matches have difference:</strong> " . $other_differences[0] . " minutes</p>";
        echo "<p>This suggests Match 1 was calculated differently from the others.</p>";
    } else {
        echo "<p>Match 1 has the same difference as other matches, but the absolute value is wrong.</p>";
    }
    
    // Show what 22:00 means in minutes
    $match_1_minutes = $differences[0] + $competition_start_minutes;
    echo "<p><strong>Match 1 stored as:</strong> $match_1_minutes minutes = " . floor($match_1_minutes / 60) . ":" . sprintf('%02d', $match_1_minutes % 60) . "</p>";
    
    // Calculate what it should be
    $correct_match_1_minutes = $competition_start_minutes + 0; // First match starts at competition start time
    echo "<p><strong>Match 1 should be:</strong> $correct_match_1_minutes minutes = " . floor($correct_match_1_minutes / 60) . ":" . sprintf('%02d', $correct_match_1_minutes % 60) . "</p>";
    
} catch (Exception $e) {
    echo "<p style='color: red;'>Error: " . $e->getMessage() . "</p>";
}
?>

