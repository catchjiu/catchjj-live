<?php
/**
 * Debug Match Numbers
 * This script will check what's happening with match numbers in the database
 */

require_once '../db_config.php';

$competition_id = 3;

echo "<h2>Debug Match Numbers for Competition ID: $competition_id</h2>";

try {
    $link = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    
    if ($link->connect_error) {
        throw new Exception("Connection failed: " . $link->connect_error);
    }
    
    echo "<p>✅ Database connected successfully</p>";
    
    // Check match schedule
    echo "<h3>Match Schedule (from competition_match_schedule table):</h3>";
    $stmt = $link->prepare("SELECT match_number, division, start_time_minutes FROM competition_match_schedule WHERE competition_id = ? ORDER BY match_number ASC LIMIT 10");
    $stmt->bind_param("i", $competition_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    echo "<table border='1' cellpadding='5'>";
    echo "<tr><th>Match Number</th><th>Division</th><th>Start Time (minutes)</th><th>Display Time</th></tr>";
    
    while ($row = $result->fetch_assoc()) {
        $hours = floor($row['start_time_minutes'] / 60);
        $minutes = $row['start_time_minutes'] % 60;
        $time_str = sprintf('%02d:%02d', $hours, $minutes);
        echo "<tr><td>" . $row['match_number'] . "</td><td>" . $row['division'] . "</td><td>" . $row['start_time_minutes'] . "</td><td>" . $time_str . "</td></tr>";
    }
    echo "</table>";
    
    // Check bracket data
    echo "<h3>Bracket Data (from competition_brackets table):</h3>";
    $stmt2 = $link->prepare("SELECT division_key, bracket_data FROM competition_brackets WHERE competition_id = ? LIMIT 3");
    $stmt2->bind_param("i", $competition_id);
    $stmt2->execute();
    $result2 = $stmt2->get_result();
    
    while ($row2 = $result2->fetch_assoc()) {
        echo "<h4>Division: " . $row2['division_key'] . "</h4>";
        $bracket_data = json_decode($row2['bracket_data'], true);
        
        if (isset($bracket_data['winners_bracket']['matches'])) {
            echo "<p><strong>Winners Bracket Matches:</strong></p>";
            echo "<table border='1' cellpadding='5'>";
            echo "<tr><th>Match Number</th><th>Temp ID</th><th>Round</th><th>Competitor1</th><th>Competitor2</th></tr>";
            
            foreach ($bracket_data['winners_bracket']['matches'] as $match) {
                $comp1 = isset($match['competitor1']['name']) ? $match['competitor1']['name'] : 'TBD';
                $comp2 = isset($match['competitor2']['name']) ? $match['competitor2']['name'] : 'TBD';
                echo "<tr><td>" . ($match['match_number'] ?? 'MISSING') . "</td><td>" . ($match['temp_id'] ?? 'MISSING') . "</td><td>" . ($match['round'] ?? 'MISSING') . "</td><td>$comp1</td><td>$comp2</td></tr>";
            }
            echo "</table>";
        }
        
        if (isset($bracket_data['losers_bracket']['matches'])) {
            echo "<p><strong>Losers Bracket Matches:</strong></p>";
            echo "<table border='1' cellpadding='5'>";
            echo "<tr><th>Match Number</th><th>Temp ID</th><th>Round</th><th>Competitor1</th><th>Competitor2</th></tr>";
            
            foreach ($bracket_data['losers_bracket']['matches'] as $match) {
                $comp1 = isset($match['competitor1']['name']) ? $match['competitor1']['name'] : 'TBD';
                $comp2 = isset($match['competitor2']['name']) ? $match['competitor2']['name'] : 'TBD';
                echo "<tr><td>" . ($match['match_number'] ?? 'MISSING') . "</td><td>" . ($match['temp_id'] ?? 'MISSING') . "</td><td>" . ($match['round'] ?? 'MISSING') . "</td><td>$comp1</td><td>$comp2</td></tr>";
            }
            echo "</table>";
        }
    }
    
    $link->close();
    
} catch (Exception $e) {
    echo "<p>❌ Error: " . $e->getMessage() . "</p>";
}
?>

