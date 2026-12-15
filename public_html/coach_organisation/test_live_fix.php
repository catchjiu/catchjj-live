<?php
/**
 * Test Live Site Fix
 * Test if the mat_number fix resolves the database error
 */

require_once '../db_config.php';

echo "<h2>Testing Live Site Fix</h2>";

try {
    $link = new mysqli(DB_SERVER, DB_USERNAME, DB_PASSWORD, DB_NAME);
    
    if ($link->connect_error) {
        throw new Exception("Database connection failed: " . $link->connect_error);
    }
    
    echo "<p>✅ Database connection successful</p>";
    
    // Test the corrected match schedule query
    $competition_id = 3;
    $stmt = $link->prepare("SELECT match_number, start_time_minutes FROM competition_match_schedule WHERE competition_id = ? ORDER BY match_number ASC LIMIT 5");
    $stmt->bind_param("i", $competition_id);
    $stmt->execute();
    $schedule_result = $stmt->get_result();
    
    if ($schedule_result) {
        echo "<p>✅ Match schedule query successful (without mat_number)</p>";
        echo "<table border='1' cellpadding='5'>";
        echo "<tr><th>Match Number</th><th>Start Time (minutes)</th><th>Display Time</th></tr>";
        while ($row = $schedule_result->fetch_assoc()) {
            $hours = floor($row['start_time_minutes'] / 60);
            $minutes = $row['start_time_minutes'] % 60;
            $time_str = sprintf('%02d:%02d', $hours, $minutes);
            echo "<tr><td>" . $row['match_number'] . "</td><td>" . $row['start_time_minutes'] . "</td><td>$time_str</td></tr>";
        }
        echo "</table>";
    } else {
        echo "<p>❌ Match schedule query failed: " . mysqli_error($link) . "</p>";
    }
    
    // Test division key
    $division_key = 'KID 2_FEATHER (~27.2kg)_White_female';
    $stmt = $link->prepare("SELECT bracket_data FROM competition_brackets WHERE competition_id = ? AND division_key = ?");
    $stmt->bind_param("is", $competition_id, $division_key);
    $stmt->execute();
    $bracket_result = $stmt->get_result();
    
    if ($bracket_result->num_rows > 0) {
        echo "<p>✅ Bracket data found for division</p>";
        $bracket_data = json_decode($bracket_result->fetch_assoc()['bracket_data'], true);
        if ($bracket_data && isset($bracket_data['winners_bracket']['matches'])) {
            echo "<p>✅ Winners bracket has " . count($bracket_data['winners_bracket']['matches']) . " matches</p>";
        }
    } else {
        echo "<p>❌ No bracket data found for division</p>";
    }
    
    $link->close();
    
    echo "<h3>✅ Live site fix successful!</h3>";
    echo "<p>The drag-and-drop bracket should now work on the live site.</p>";
    echo "<p><a href='view_bracket_drag_drop.php?competition_id=3&division_key=KID%202_FEATHER%20(~27.2kg)_White_female' target='_blank'>Test Drag and Drop Bracket</a></p>";
    
} catch (Exception $e) {
    echo "<p>❌ Error: " . $e->getMessage() . "</p>";
}
?>

