<?php
/**
 * Check Competition Timing
 * Simple script to check what's in the database
 */

echo "<h2>Competition Timing Check</h2>";

try {
    require_once '../db_config.php';
    
    $competition_id = 3;
    
    // Check competition start time
    $stmt = $link->prepare("SELECT id, name, start_time FROM competitions WHERE id = ?");
    $stmt->bind_param("i", $competition_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $competition = $result->fetch_assoc();
    
    echo "<h3>Competition Details:</h3>";
    echo "<p><strong>ID:</strong> " . $competition['id'] . "</p>";
    echo "<p><strong>Name:</strong> " . $competition['name'] . "</p>";
    echo "<p><strong>Start Time:</strong> " . ($competition['start_time'] ?? 'NULL') . "</p>";
    
    // Check match schedule
    $stmt = $link->prepare("SELECT match_number, start_time_minutes FROM competition_match_schedule WHERE competition_id = ? ORDER BY match_number LIMIT 10");
    $stmt->bind_param("i", $competition_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    echo "<h3>First 10 Matches:</h3>";
    echo "<table border='1' cellpadding='5'>";
    echo "<tr><th>Match #</th><th>Start Time (minutes)</th><th>Converted Time</th></tr>";
    
    while ($row = $result->fetch_assoc()) {
        $hours = floor($row['start_time_minutes'] / 60);
        $minutes = $row['start_time_minutes'] % 60;
        $time_str = sprintf('%02d:%02d', $hours, $minutes);
        
        echo "<tr>";
        echo "<td>" . $row['match_number'] . "</td>";
        echo "<td>" . $row['start_time_minutes'] . "</td>";
        echo "<td>" . $time_str . "</td>";
        echo "</tr>";
    }
    
    echo "</table>";
    
    // Test formatMatchTime function
    function formatMatchTime($competition_start_time, $offset_minutes) {
        if (!$competition_start_time) {
            $hours = floor($offset_minutes / 60);
            $minutes = $offset_minutes % 60;
            return sprintf('%02d:%02d', $hours, $minutes);
        }
        
        // Convert competition start time to minutes from midnight
        $start_time_parts = explode(':', $competition_start_time);
        $competition_start_minutes = ($start_time_parts[0] * 60) + $start_time_parts[1];
        
        // If offset_minutes is greater than competition start time, it's likely an absolute time
        // Convert it to relative time
        if ($offset_minutes > $competition_start_minutes) {
            $offset_minutes = $offset_minutes - $competition_start_minutes;
        }
        
        $start_time = new DateTime($competition_start_time);
        $start_time->add(new DateInterval('PT' . $offset_minutes . 'M'));
        return $start_time->format('H:i');
    }
    
    echo "<h3>formatMatchTime Function Test:</h3>";
    $stmt = $link->prepare("SELECT match_number, start_time_minutes FROM competition_match_schedule WHERE competition_id = ? ORDER BY match_number LIMIT 3");
    $stmt->bind_param("i", $competition_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    while ($row = $result->fetch_assoc()) {
        $formatted = formatMatchTime($competition['start_time'], $row['start_time_minutes']);
        echo "<p>Match " . $row['match_number'] . " (" . $row['start_time_minutes'] . " min) → " . $formatted . "</p>";
    }
    
} catch (Exception $e) {
    echo "<p style='color: red;'>Database Error: " . $e->getMessage() . "</p>";
}
?>

