<?php
/**
 * Test Bracket Structure
 * Check the actual structure of bracket data
 */

require_once '../db_config.php';

$competition_id = 3;
$division_key = 'KID 2_FEATHER (~27.2kg)_White_female';

echo "<h2>Testing Bracket Structure</h2>";

try {
    $link = new mysqli(DB_SERVER, DB_USERNAME, DB_PASSWORD, DB_NAME);
    
    if ($link->connect_error) {
        throw new Exception("Database connection failed: " . $link->connect_error);
    }
    
    // Get bracket data
    $stmt = $link->prepare("SELECT bracket_data FROM competition_brackets WHERE competition_id = ? AND division_key = ?");
    $stmt->bind_param("is", $competition_id, $division_key);
    $stmt->execute();
    $bracket_result = $stmt->get_result();
    
    if ($bracket_result->num_rows > 0) {
        $bracket_data = json_decode($bracket_result->fetch_assoc()['bracket_data'], true);
        
        echo "<h3>Raw Bracket Data:</h3>";
        echo "<pre>" . htmlspecialchars(json_encode($bracket_data, JSON_PRETTY_PRINT)) . "</pre>";
        
        echo "<h3>Bracket Analysis:</h3>";
        echo "<p><strong>Type:</strong> " . (isset($bracket_data['type']) ? $bracket_data['type'] : 'Not set') . "</p>";
        
        if (isset($bracket_data['winners_bracket'])) {
            echo "<p>✅ Winners bracket exists</p>";
            if (isset($bracket_data['winners_bracket']['matches'])) {
                echo "<p>✅ Winners bracket has " . count($bracket_data['winners_bracket']['matches']) . " matches</p>";
                
                // Show first match details
                $first_match = $bracket_data['winners_bracket']['matches'][0];
                echo "<h4>First Match Details:</h4>";
                echo "<pre>" . htmlspecialchars(json_encode($first_match, JSON_PRETTY_PRINT)) . "</pre>";
            } else {
                echo "<p>❌ Winners bracket has no matches</p>";
            }
        } else {
            echo "<p>❌ No winners bracket found</p>";
        }
        
        if (isset($bracket_data['losers_bracket'])) {
            echo "<p>✅ Losers bracket exists</p>";
            if (isset($bracket_data['losers_bracket']['matches'])) {
                echo "<p>✅ Losers bracket has " . count($bracket_data['losers_bracket']['matches']) . " matches</p>";
            } else {
                echo "<p>❌ Losers bracket has no matches</p>";
            }
        } else {
            echo "<p>❌ No losers bracket found</p>";
        }
        
    } else {
        echo "<p>❌ No bracket data found for this division</p>";
    }
    
    $link->close();
    
} catch (Exception $e) {
    echo "<p>❌ Error: " . $e->getMessage() . "</p>";
}
?>

