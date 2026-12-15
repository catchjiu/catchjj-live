<?php
/**
 * Debug Bracket Structure Detailed
 * Check the exact structure of bracket data
 */

// Use local MAMP database
$host = 'localhost';
$username = 'root';
$password = 'root';
$database = 'catchjj-tn-35303030e735';

$competition_id = 3;
$division_key = 'KID 2_FEATHER (~27.2kg)_White_female';

echo "<h2>Detailed Bracket Structure Debug</h2>";

try {
    $link = new mysqli($host, $username, $password, $database);
    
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
        
        echo "<h3>Complete Bracket Data:</h3>";
        echo "<pre>" . htmlspecialchars(json_encode($bracket_data, JSON_PRETTY_PRINT)) . "</pre>";
        
        // Check competitors in the database
        $parts = explode('_', $division_key);
        $age_division = $parts[0];
        $weight_class = $parts[1];
        $belt_level = $parts[2];
        $gender = $parts[3];
        
        echo "<h3>Competitors in Database:</h3>";
        $stmt = $link->prepare("
            SELECT ce.id, ce.user_id, u.first_name, u.last_name, 
                   a.name as academy_name
            FROM competition_entries ce
            LEFT JOIN users u ON ce.user_id = u.id
            LEFT JOIN academies a ON ce.academy_id = a.id
            WHERE ce.competition_id = ? AND ce.age_division = ? AND ce.weight_class = ? AND ce.belt_level = ? AND ce.gender = ?
        ");
        $stmt->bind_param("issss", $competition_id, $age_division, $weight_class, $belt_level, $gender);
        $stmt->execute();
        $competitors_result = $stmt->get_result();
        
        if ($competitors_result->num_rows > 0) {
            echo "<p>Found " . $competitors_result->num_rows . " competitors:</p>";
            echo "<table border='1' cellpadding='5'>";
            echo "<tr><th>Entry ID</th><th>User ID</th><th>Name</th><th>Academy</th></tr>";
            while ($row = $competitors_result->fetch_assoc()) {
                echo "<tr><td>" . $row['id'] . "</td><td>" . $row['user_id'] . "</td><td>" . $row['first_name'] . ' ' . $row['last_name'] . "</td><td>" . $row['academy_name'] . "</td></tr>";
            }
            echo "</table>";
        } else {
            echo "<p>❌ No competitors found in database</p>";
        }
        
    } else {
        echo "<p>❌ No bracket data found</p>";
    }
    
    $link->close();
    
} catch (Exception $e) {
    echo "<p>❌ Error: " . $e->getMessage() . "</p>";
}
?>

