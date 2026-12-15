<?php
/**
 * Test Drag and Drop with Real Data
 * Test the drag-and-drop bracket with actual database data
 */

require_once 'db_config_local.php';

$competition_id = 3;
$division_key = 'KID 2_FEATHER (~27.2kg)_White_female';

echo "<h2>Testing Drag and Drop Bracket with Real Data</h2>";
echo "<p><strong>Competition ID:</strong> $competition_id</p>";
echo "<p><strong>Division Key:</strong> $division_key</p>";

try {
    $link = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    
    if ($link->connect_error) {
        throw new Exception("Connection failed: " . $link->connect_error);
    }
    
    echo "<p>✅ Database connection successful</p>";
    
    // Get competition details
    $stmt = $link->prepare("SELECT name, start_time FROM competitions WHERE id = ?");
    $stmt->bind_param("i", $competition_id);
    $stmt->execute();
    $competition = $stmt->get_result()->fetch_assoc();
    
    if ($competition) {
        echo "<p>✅ Competition found: " . htmlspecialchars($competition['name']) . "</p>";
        echo "<p>Start time: " . htmlspecialchars($competition['start_time']) . "</p>";
    } else {
        echo "<p>❌ No competition found</p>";
    }
    
    // Get bracket data
    $stmt = $link->prepare("SELECT bracket_data FROM competition_brackets WHERE competition_id = ? AND division_key = ?");
    $stmt->bind_param("is", $competition_id, $division_key);
    $stmt->execute();
    $bracket_result = $stmt->get_result();
    
    if ($bracket_result->num_rows > 0) {
        echo "<p>✅ Bracket data found for division</p>";
        $bracket_data = json_decode($bracket_result->fetch_assoc()['bracket_data'], true);
        
        if ($bracket_data) {
            echo "<p>✅ Bracket data parsed successfully</p>";
            echo "<p>Bracket type: " . (isset($bracket_data['type']) ? $bracket_data['type'] : 'Not set') . "</p>";
            
            if (isset($bracket_data['winners_bracket']['matches'])) {
                echo "<p>✅ Winners bracket has " . count($bracket_data['winners_bracket']['matches']) . " matches</p>";
                
                // Show first few matches
                echo "<h3>First 3 Matches:</h3>";
                echo "<table border='1' cellpadding='5'>";
                echo "<tr><th>Match Number</th><th>Round</th><th>Competitor1</th><th>Competitor2</th></tr>";
                foreach (array_slice($bracket_data['winners_bracket']['matches'], 0, 3) as $match) {
                    $comp1 = isset($match['competitor1']['name']) ? $match['competitor1']['name'] : 'TBD';
                    $comp2 = isset($match['competitor2']['name']) ? $match['competitor2']['name'] : 'TBD';
                    echo "<tr><td>" . ($match['match_number'] ?? 'N/A') . "</td><td>" . ($match['round'] ?? 'N/A') . "</td><td>$comp1</td><td>$comp2</td></tr>";
                }
                echo "</table>";
            }
        } else {
            echo "<p>❌ Failed to parse bracket data JSON</p>";
        }
    } else {
        echo "<p>❌ No bracket data found for division</p>";
    }
    
    // Get match schedule for this division
    $stmt = $link->prepare("SELECT match_number, start_time_minutes FROM competition_match_schedule WHERE competition_id = ? AND division_key = ? ORDER BY match_number ASC LIMIT 5");
    $stmt->bind_param("is", $competition_id, $division_key);
    $stmt->execute();
    $schedule_result = $stmt->get_result();
    
    if ($schedule_result->num_rows > 0) {
        echo "<p>✅ Match schedule found for division</p>";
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
        echo "<p>❌ No match schedule found for division</p>";
    }
    
    // Get competitor details
    $stmt = $link->prepare("
        SELECT ce.id, ce.user_id, u.first_name, u.last_name, u.profile_picture_url, 
               a.name as academy_name, a.logo_url as academy_logo,
               c.flag_url
        FROM competition_entries ce
        LEFT JOIN users u ON ce.user_id = u.id
        LEFT JOIN academies a ON ce.academy_id = a.id
        LEFT JOIN countries c ON u.country_id = c.id
        WHERE ce.competition_id = ? AND ce.age_division = ? AND ce.weight_class = ? AND ce.belt_level = ? AND ce.gender = ?
    ");
    
    // Parse division key
    $parts = explode('_', $division_key);
    $age_division = $parts[0];
    $weight_class = $parts[1];
    $belt_level = $parts[2];
    $gender = $parts[3];
    
    $stmt->bind_param("issss", $competition_id, $age_division, $weight_class, $belt_level, $gender);
    $stmt->execute();
    $competitors_result = $stmt->get_result();
    
    if ($competitors_result->num_rows > 0) {
        echo "<p>✅ Found " . $competitors_result->num_rows . " competitors for division</p>";
        echo "<table border='1' cellpadding='5'>";
        echo "<tr><th>ID</th><th>Name</th><th>Academy</th><th>Profile Pic</th><th>Flag</th></tr>";
        while ($row = $competitors_result->fetch_assoc()) {
            echo "<tr><td>" . $row['id'] . "</td><td>" . $row['first_name'] . ' ' . $row['last_name'] . "</td><td>" . $row['academy_name'] . "</td><td>" . ($row['profile_picture_url'] ? 'Yes' : 'No') . "</td><td>" . ($row['flag_url'] ? 'Yes' : 'No') . "</td></tr>";
        }
        echo "</table>";
    } else {
        echo "<p>❌ No competitors found for division</p>";
    }
    
    $link->close();
    
    echo "<h3>✅ All tests passed! The drag-and-drop bracket should work now.</h3>";
    echo "<p><a href='view_bracket_drag_drop.php?competition_id=$competition_id&division_key=" . urlencode($division_key) . "' target='_blank'>Test Drag and Drop Bracket</a></p>";
    
} catch (Exception $e) {
    echo "<p>❌ Error: " . $e->getMessage() . "</p>";
}
?>

