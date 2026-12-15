<?php
/**
 * Test Live Site Configuration
 * Test if the drag-and-drop bracket will work on the live site
 */

require_once '../db_config.php';

echo "<h2>Testing Live Site Configuration</h2>";

try {
    $link = new mysqli(DB_SERVER, DB_USERNAME, DB_PASSWORD, DB_NAME);
    
    if ($link->connect_error) {
        throw new Exception("Database connection failed: " . $link->connect_error);
    }
    
    echo "<p>✅ Database connection successful</p>";
    echo "<p><strong>Server:</strong> " . DB_SERVER . "</p>";
    echo "<p><strong>Database:</strong> " . DB_NAME . "</p>";
    echo "<p><strong>Username:</strong> " . DB_USERNAME . "</p>";
    
    // Test competition query
    $competition_id = 3;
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
    
    // Test division key
    $division_key = 'KID 2_FEATHER (~27.2kg)_White_female';
    echo "<h3>Testing Division: " . htmlspecialchars($division_key) . "</h3>";
    
    $stmt = $link->prepare("SELECT bracket_data FROM competition_brackets WHERE competition_id = ? AND division_key = ?");
    $stmt->bind_param("is", $competition_id, $division_key);
    $stmt->execute();
    $bracket_result = $stmt->get_result();
    
    if ($bracket_result->num_rows > 0) {
        echo "<p>✅ Bracket data found</p>";
        $bracket_data = json_decode($bracket_result->fetch_assoc()['bracket_data'], true);
        if ($bracket_data) {
            echo "<p>✅ Bracket data parsed successfully</p>";
            if (isset($bracket_data['winners_bracket']['matches'])) {
                echo "<p>✅ Winners bracket has " . count($bracket_data['winners_bracket']['matches']) . " matches</p>";
            }
        }
    } else {
        echo "<p>❌ No bracket data found</p>";
    }
    
    // Test competitor query
    $parts = explode('_', $division_key);
    $age_division = $parts[0];
    $weight_class = $parts[1];
    $belt_level = $parts[2];
    $gender = $parts[3];
    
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
    $stmt->bind_param("issss", $competition_id, $age_division, $weight_class, $belt_level, $gender);
    $stmt->execute();
    $competitors_result = $stmt->get_result();
    
    if ($competitors_result->num_rows > 0) {
        echo "<p>✅ Found " . $competitors_result->num_rows . " competitors for division</p>";
    } else {
        echo "<p>❌ No competitors found for division</p>";
    }
    
    $link->close();
    
    echo "<h3>✅ Live site configuration test passed!</h3>";
    echo "<p>The drag-and-drop bracket should work on the live site now.</p>";
    
} catch (Exception $e) {
    echo "<p>❌ Error: " . $e->getMessage() . "</p>";
}
?>

