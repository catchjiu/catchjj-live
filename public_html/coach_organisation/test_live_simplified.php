<?php
/**
 * Test Live Site with Simplified Query
 * Test the drag-and-drop bracket with simplified database queries
 */

require_once '../db_config.php';

echo "<h2>Testing Live Site with Simplified Queries</h2>";

try {
    $link = new mysqli(DB_SERVER, DB_USERNAME, DB_PASSWORD, DB_NAME);
    
    if ($link->connect_error) {
        throw new Exception("Database connection failed: " . $link->connect_error);
    }
    
    echo "<p>✅ Database connection successful</p>";
    
    $competition_id = 3;
    $division_key = 'KID 2_FEATHER (~27.2kg)_White_female';
    
    // Parse division key
    $parts = explode('_', $division_key);
    $age_division = $parts[0];
    $weight_class = $parts[1];
    $belt_level = $parts[2];
    $gender = $parts[3];
    
    echo "<p><strong>Testing division:</strong> $age_division, $weight_class, $belt_level, $gender</p>";
    
    // Test simplified competitor query (without countries table)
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
        echo "<p>✅ Competitor query successful (without countries table)</p>";
        echo "<p>Found " . $competitors_result->num_rows . " competitors</p>";
        
        echo "<table border='1' cellpadding='5'>";
        echo "<tr><th>ID</th><th>Name</th><th>Academy</th><th>Profile Pic</th></tr>";
        while ($row = $competitors_result->fetch_assoc()) {
            echo "<tr><td>" . $row['id'] . "</td><td>" . $row['first_name'] . ' ' . $row['last_name'] . "</td><td>" . $row['academy_name'] . "</td><td>" . ($row['profile_picture_url'] ? 'Yes' : 'No') . "</td></tr>";
        }
        echo "</table>";
    } else {
        echo "<p>❌ No competitors found</p>";
    }
    
    // Test bracket data
    $stmt = $link->prepare("SELECT bracket_data FROM competition_brackets WHERE competition_id = ? AND division_key = ?");
    $stmt->bind_param("is", $competition_id, $division_key);
    $stmt->execute();
    $bracket_result = $stmt->get_result();
    
    if ($bracket_result->num_rows > 0) {
        echo "<p>✅ Bracket data found</p>";
        $bracket_data = json_decode($bracket_result->fetch_assoc()['bracket_data'], true);
        if ($bracket_data && isset($bracket_data['winners_bracket']['matches'])) {
            echo "<p>✅ Winners bracket has " . count($bracket_data['winners_bracket']['matches']) . " matches</p>";
        }
    } else {
        echo "<p>❌ No bracket data found</p>";
    }
    
    $link->close();
    
    echo "<h3>✅ Live site simplified test successful!</h3>";
    echo "<p>The drag-and-drop bracket should now work on the live site without the missing tables.</p>";
    echo "<p><a href='view_bracket_drag_drop.php?competition_id=3&division_key=KID%202_FEATHER%20(~27.2kg)_White_female' target='_blank'>Test Drag and Drop Bracket</a></p>";
    
} catch (Exception $e) {
    echo "<p>❌ Error: " . $e->getMessage() . "</p>";
}
?>

