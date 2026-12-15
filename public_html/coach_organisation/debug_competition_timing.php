<?php
/**
 * Debug script to check competition timing and match scheduling
 */

require_once '../db_config.php';

$competition_id = $_GET['competition_id'] ?? 1;
$division_key = $_GET['division_key'] ?? '';

echo "<h2>Competition Timing Debug</h2>\n";

// Get competition details
$stmt = $link->prepare("SELECT id, name, date, location, status, start_time FROM competitions WHERE id = ?");
$stmt->bind_param("i", $competition_id);
$stmt->execute();
$result = $stmt->get_result();
if ($result->num_rows > 0) {
    $competition = $result->fetch_assoc();
    echo "<h3>Competition Details</h3>\n";
    echo "<p><strong>Name:</strong> " . htmlspecialchars($competition['name']) . "</p>\n";
    echo "<p><strong>Date:</strong> " . htmlspecialchars($competition['date']) . "</p>\n";
    echo "<p><strong>Start Time (raw):</strong> " . htmlspecialchars($competition['start_time'] ?? 'NULL') . "</p>\n";
    
    if ($competition['start_time']) {
        echo "<p><strong>Start Time (formatted):</strong> " . date('H:i', strtotime($competition['start_time'])) . "</p>\n";
    }
} else {
    echo "<p>No competition found with ID: $competition_id</p>\n";
    exit;
}

// Get match schedule for this division
if ($division_key) {
    echo "<h3>Match Schedule for Division: " . htmlspecialchars($division_key) . "</h3>\n";
    
    $stmt = $link->prepare("
        SELECT * FROM competition_match_schedule 
        WHERE competition_id = ? AND division_key = ?
        ORDER BY start_time_minutes ASC
    ");
    $stmt->bind_param("is", $competition_id, $division_key);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $matches = [];
    while ($row = $result->fetch_assoc()) {
        $matches[] = $row;
    }
    
    if (empty($matches)) {
        echo "<p>No matches found for this division.</p>\n";
    } else {
        echo "<table border='1' cellpadding='5' cellspacing='0'>\n";
        echo "<tr><th>Match #</th><th>Start Time (minutes)</th><th>Calculated Time</th><th>Duration</th><th>End Time</th></tr>\n";
        
        foreach ($matches as $match) {
            $start_time_minutes = $match['start_time_minutes'];
            $duration = $match['duration_minutes'];
            $end_time_minutes = $start_time_minutes + $duration;
            
            // Calculate time from start time
            $calculated_time = '';
            if ($competition['start_time']) {
                $start_time = new DateTime($competition['start_time']);
                $start_time->add(new DateInterval('PT' . $start_time_minutes . 'M'));
                $calculated_time = $start_time->format('H:i');
            } else {
                $hours = floor($start_time_minutes / 60);
                $minutes = $start_time_minutes % 60;
                $calculated_time = sprintf('%02d:%02d', $hours, $minutes);
            }
            
            // Calculate end time
            $end_time = '';
            if ($competition['start_time']) {
                $end_start_time = new DateTime($competition['start_time']);
                $end_start_time->add(new DateInterval('PT' . $end_time_minutes . 'M'));
                $end_time = $end_start_time->format('H:i');
            } else {
                $end_hours = floor($end_time_minutes / 60);
                $end_minutes = $end_time_minutes % 60;
                $end_time = sprintf('%02d:%02d', $end_hours, $end_minutes);
            }
            
            echo "<tr>\n";
            echo "<td>" . $match['match_number'] . "</td>\n";
            echo "<td>" . $start_time_minutes . " minutes</td>\n";
            echo "<td>" . $calculated_time . "</td>\n";
            echo "<td>" . $duration . " minutes</td>\n";
            echo "<td>" . $end_time . "</td>\n";
            echo "</tr>\n";
        }
        echo "</table>\n";
    }
} else {
    echo "<h3>All Divisions</h3>\n";
    
    $stmt = $link->prepare("
        SELECT division_key, COUNT(*) as match_count, MIN(start_time_minutes) as first_match_time
        FROM competition_match_schedule 
        WHERE competition_id = ?
        GROUP BY division_key
        ORDER BY first_match_time ASC
    ");
    $stmt->bind_param("i", $competition_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    echo "<table border='1' cellpadding='5' cellspacing='0'>\n";
    echo "<tr><th>Division</th><th>Match Count</th><th>First Match Time (minutes)</th><th>First Match Time (calculated)</th></tr>\n";
    
    while ($row = $result->fetch_assoc()) {
        $first_match_time = $row['first_match_time'];
        
        $calculated_time = '';
        if ($competition['start_time']) {
            $start_time = new DateTime($competition['start_time']);
            $start_time->add(new DateInterval('PT' . $first_match_time . 'M'));
            $calculated_time = $start_time->format('H:i');
        } else {
            $hours = floor($first_match_time / 60);
            $minutes = $first_match_time % 60;
            $calculated_time = sprintf('%02d:%02d', $hours, $minutes);
        }
        
        echo "<tr>\n";
        echo "<td>" . htmlspecialchars($row['division_key']) . "</td>\n";
        echo "<td>" . $row['match_count'] . "</td>\n";
        echo "<td>" . $first_match_time . " minutes</td>\n";
        echo "<td>" . $calculated_time . "</td>\n";
        echo "</tr>\n";
    }
    echo "</table>\n";
}

echo "<h3>Debug Information</h3>\n";
echo "<p><strong>Current Time:</strong> " . date('Y-m-d H:i:s') . "</p>\n";
echo "<p><strong>PHP Timezone:</strong> " . date_default_timezone_get() . "</p>\n";

// Test the formatMatchTime function
function formatMatchTime($competition_start_time, $offset_minutes) {
    if (!$competition_start_time) {
        $hours = floor($offset_minutes / 60);
        $minutes = $offset_minutes % 60;
        return sprintf('%02d:%02d', $hours, $minutes);
    }
    
    $start_time = new DateTime($competition_start_time);
    $start_time->add(new DateInterval('PT' . $offset_minutes . 'M'));
    return $start_time->format('H:i');
}

echo "<h3>formatMatchTime Function Test</h3>\n";
echo "<p>Testing with competition start time: " . ($competition['start_time'] ?? 'NULL') . "</p>\n";
echo "<p>0 minutes offset: " . formatMatchTime($competition['start_time'], 0) . "</p>\n";
echo "<p>60 minutes offset: " . formatMatchTime($competition['start_time'], 60) . "</p>\n";
echo "<p>120 minutes offset: " . formatMatchTime($competition['start_time'], 120) . "</p>\n";
echo "<p>156 minutes offset: " . formatMatchTime($competition['start_time'], 156) . "</p>\n";
?>

