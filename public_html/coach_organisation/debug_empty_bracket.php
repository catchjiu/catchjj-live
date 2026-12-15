<?php
/**
 * Debug Empty Bracket
 * Check why the bracket is showing empty
 */

require_once '../db_config.php';

$competition_id = 3;
$division_key = 'KID 2_FEATHER (~27.2kg)_White_female';

echo "<h2>Debugging Empty Bracket</h2>";
echo "<p><strong>Competition ID:</strong> $competition_id</p>";
echo "<p><strong>Division Key:</strong> $division_key</p>";

try {
    $link = new mysqli(DB_SERVER, DB_USERNAME, DB_PASSWORD, DB_NAME);
    
    if ($link->connect_error) {
        throw new Exception("Database connection failed: " . $link->connect_error);
    }
    
    echo "<p>✅ Database connection successful</p>";
    
    // Check competition
    $stmt = $link->prepare("SELECT name, start_time FROM competitions WHERE id = ?");
    $stmt->bind_param("i", $competition_id);
    $stmt->execute();
    $competition = $stmt->get_result()->fetch_assoc();
    
    if ($competition) {
        echo "<p>✅ Competition found: " . htmlspecialchars($competition['name']) . "</p>";
    } else {
        echo "<p>❌ No competition found</p>";
    }
    
    // Check bracket data
    $stmt = $link->prepare("SELECT bracket_data FROM competition_brackets WHERE competition_id = ? AND division_key = ?");
    $stmt->bind_param("is", $competition_id, $division_key);
    $stmt->execute();
    $bracket_result = $stmt->get_result();
    
    if ($bracket_result->num_rows > 0) {
        echo "<p>✅ Bracket data found</p>";
        $bracket_data = json_decode($bracket_result->fetch_assoc()['bracket_data'], true);
        
        if ($bracket_data) {
            echo "<p>✅ Bracket data parsed successfully</p>";
            echo "<p><strong>Bracket type:</strong> " . (isset($bracket_data['type']) ? $bracket_data['type'] : 'Not set') . "</p>";
            
            if (isset($bracket_data['winners_bracket']['matches'])) {
                echo "<p>✅ Winners bracket has " . count($bracket_data['winners_bracket']['matches']) . " matches</p>";
                
                // Show the actual bracket structure
                echo "<h3>Bracket Structure:</h3>";
                echo "<pre>" . htmlspecialchars(json_encode($bracket_data, JSON_PRETTY_PRINT)) . "</pre>";
            } else {
                echo "<p>❌ No winners bracket matches found</p>";
                echo "<p><strong>Available keys:</strong> " . implode(', ', array_keys($bracket_data)) . "</p>";
            }
        } else {
            echo "<p>❌ Failed to parse bracket data JSON</p>";
        }
    } else {
        echo "<p>❌ No bracket data found for division</p>";
        
        // List available divisions
        $stmt = $link->prepare("SELECT division_key FROM competition_brackets WHERE competition_id = ?");
        $stmt->bind_param("i", $competition_id);
        $stmt->execute();
        $divisions_result = $stmt->get_result();
        
        echo "<p><strong>Available divisions:</strong></p><ul>";
        while ($row = $divisions_result->fetch_assoc()) {
            echo "<li>" . htmlspecialchars($row['division_key']) . "</li>";
        }
        echo "</ul>";
    }
    
    // Check match schedule
    $stmt = $link->prepare("SELECT match_number, start_time_minutes FROM competition_match_schedule WHERE competition_id = ? ORDER BY match_number ASC LIMIT 5");
    $stmt->bind_param("i", $competition_id);
    $stmt->execute();
    $schedule_result = $stmt->get_result();
    
    if ($schedule_result->num_rows > 0) {
        echo "<p>✅ Match schedule found with " . $schedule_result->num_rows . " matches</p>";
    } else {
        echo "<p>❌ No match schedule found</p>";
    }
    
    // Check competitors
    $parts = explode('_', $division_key);
    $age_division = $parts[0];
    $weight_class = $parts[1];
    $belt_level = $parts[2];
    $gender = $parts[3];
    
    $stmt = $link->prepare("
        SELECT ce.id, ce.user_id, u.first_name, u.last_name, u.profile_picture_url, 
               a.name as academy_name, a.logo_url as academy_logo
        FROM competition_entries ce
        LEFT JOIN users u ON ce.user_id = u.id
        LEFT JOIN academies a ON ce.academy_id = a.id
        WHERE ce.competition_id = ? AND ce.age_division = ? AND ce.weight_class = ? AND ce.belt_level = ? AND ce.gender = ?
    ");
    $stmt->bind_param("issss", $competition_id, $age_division, $weight_class, $belt_level, $gender);
    $stmt->execute();
    $competitors_result = $stmt->get_result();
    
    if ($competitors_result->num_rows > 0) {
        echo "<p>✅ Found " . $competitors_result->num_rows . " competitors for division</p>";
    } else {
        echo "<p>❌ No competitors found for division</p>";
    }
    
    $link->close();
    
} catch (Exception $e) {
    echo "<p>❌ Error: " . $e->getMessage() . "</p>";
}
?>

