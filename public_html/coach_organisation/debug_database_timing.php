<?php
require_once '../db_config.php';

$competition_id = 3;

try {
    // Check competition start time
    $stmt = $link->prepare("SELECT start_time FROM competitions WHERE id = ?");
    $stmt->bind_param("i", $competition_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $competition = $result->fetch_assoc();
    
    echo "Competition start time from database: " . ($competition['start_time'] ?? 'NULL') . "\n";
    
    // Check first few matches
    $stmt = $link->prepare("SELECT match_number, start_time_minutes FROM competition_match_schedule WHERE competition_id = ? ORDER BY match_number LIMIT 5");
    $stmt->bind_param("i", $competition_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    echo "First 5 matches in database:\n";
    while ($row = $result->fetch_assoc()) {
        echo "Match " . $row['match_number'] . ": " . $row['start_time_minutes'] . " minutes\n";
    }
    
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
    
    echo "\nTesting formatMatchTime with actual data:\n";
    $stmt = $link->prepare("SELECT match_number, start_time_minutes FROM competition_match_schedule WHERE competition_id = ? ORDER BY match_number LIMIT 3");
    $stmt->bind_param("i", $competition_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    while ($row = $result->fetch_assoc()) {
        $formatted_time = formatMatchTime($competition['start_time'], $row['start_time_minutes']);
        echo "Match " . $row['match_number'] . " (" . $row['start_time_minutes'] . " min): " . $formatted_time . "\n";
    }
    
} catch (Exception $e) {
    echo "Database error: " . $e->getMessage() . "\n";
}
?>

