<?php
/**
 * Debug Bracket Numbers
 * This script will check what match numbers are actually stored in the database
 */

require_once '../db_config.php';

echo "<h2>Debug Bracket Numbers in Database</h2>";

try {
    $link = new mysqli($host, $username, $password, $database);
    
    if ($link->connect_error) {
        die("Connection failed: " . $link->connect_error);
    }
    
    // Get competition ID from URL parameter
    $competition_id = $_GET['competition_id'] ?? 3;
    
    echo "<h3>Competition ID: $competition_id</h3>";
    
    // Get bracket data
    $stmt = $link->prepare("SELECT division_key, bracket_data FROM competition_brackets WHERE competition_id = ?");
    $stmt->bind_param("i", $competition_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            echo "<h4>Division: " . $row['division_key'] . "</h4>";
            $bracket_data = json_decode($row['bracket_data'], true);
            
            if (isset($bracket_data['winners_bracket']['matches'])) {
                echo "<h5>Winners Bracket Matches:</h5>";
                foreach ($bracket_data['winners_bracket']['matches'] as $index => $match) {
                    echo "<p>Match " . ($index + 1) . ": temp_id=" . ($match['temp_id'] ?? 'NOT SET') . ", match_number=" . ($match['match_number'] ?? 'NOT SET') . "</p>";
                }
            }
            
            if (isset($bracket_data['losers_bracket']['matches'])) {
                echo "<h5>Losers Bracket Matches:</h5>";
                foreach ($bracket_data['losers_bracket']['matches'] as $index => $match) {
                    echo "<p>Match " . ($index + 1) . ": temp_id=" . ($match['temp_id'] ?? 'NOT SET') . ", match_number=" . ($match['match_number'] ?? 'NOT SET') . "</p>";
                }
            }
            
            if (isset($bracket_data['final_match'])) {
                echo "<h5>Final Match:</h5>";
                $final = $bracket_data['final_match'];
                echo "<p>Final: temp_id=" . ($final['temp_id'] ?? 'NOT SET') . ", match_number=" . ($final['match_number'] ?? 'NOT SET') . "</p>";
            }
        }
    } else {
        echo "<p>No bracket data found for competition $competition_id</p>";
    }
    
    // Get match schedule
    echo "<h3>Match Schedule:</h3>";
    $stmt = $link->prepare("SELECT match_number, start_time_minutes, division FROM competition_match_schedule WHERE competition_id = ? ORDER BY match_number");
    $stmt->bind_param("i", $competition_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            $hours = floor($row['start_time_minutes'] / 60);
            $minutes = $row['start_time_minutes'] % 60;
            $time_str = sprintf('%02d:%02d', $hours, $minutes);
            echo "<p>Match " . $row['match_number'] . " at " . $time_str . " (" . $row['division'] . ")</p>";
        }
    } else {
        echo "<p>No match schedule found for competition $competition_id</p>";
    }
    
} catch (Exception $e) {
    echo "<p>❌ Error: " . $e->getMessage() . "</p>";
}
?>
