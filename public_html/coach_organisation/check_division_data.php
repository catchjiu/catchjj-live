<?php
/**
 * Check Division Data
 * See what data exists for this specific division
 */

require_once '../db_config.php';

$competition_id = 3;
$division_key = 'KID 2_FEATHER (~27.2kg)_White_female';

echo "<h2>Checking Division Data</h2>";
echo "<p><strong>Division Key:</strong> $division_key</p>";

try {
    $link = new mysqli(DB_SERVER, DB_USERNAME, DB_PASSWORD, DB_NAME);
    
    if ($link->connect_error) {
        throw new Exception("Database connection failed: " . $link->connect_error);
    }
    
    // Parse division key
    $parts = explode('_', $division_key);
    $age_division = $parts[0];
    $weight_class = $parts[1];
    $belt_level = $parts[2];
    $gender = $parts[3];
    
    echo "<p><strong>Parsed:</strong> Age=$age_division, Weight=$weight_class, Belt=$belt_level, Gender=$gender</p>";
    
    // Check if brackets exist
    $stmt = $link->prepare("SELECT id, division_key, created_at FROM competition_brackets WHERE competition_id = ? AND division_key = ?");
    $stmt->bind_param("is", $competition_id, $division_key);
    $stmt->execute();
    $bracket_result = $stmt->get_result();
    
    if ($bracket_result->num_rows > 0) {
        echo "<p>✅ Bracket record exists</p>";
        while ($row = $bracket_result->fetch_assoc()) {
            echo "<p>Bracket ID: " . $row['id'] . ", Created: " . $row['created_at'] . "</p>";
        }
    } else {
        echo "<p>❌ No bracket record found</p>";
    }
    
    // Check competitors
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
        echo "<p>✅ Found " . $competitors_result->num_rows . " competitors</p>";
        echo "<table border='1' cellpadding='5'>";
        echo "<tr><th>ID</th><th>Name</th><th>Academy</th></tr>";
        while ($row = $competitors_result->fetch_assoc()) {
            echo "<tr><td>" . $row['id'] . "</td><td>" . $row['first_name'] . ' ' . $row['last_name'] . "</td><td>" . $row['academy_name'] . "</td></tr>";
        }
        echo "</table>";
    } else {
        echo "<p>❌ No competitors found for this division</p>";
    }
    
    // Check match schedule
    $stmt = $link->prepare("SELECT match_number, start_time_minutes FROM competition_match_schedule WHERE competition_id = ? AND division_key = ?");
    $stmt->bind_param("is", $competition_id, $division_key);
    $stmt->execute();
    $schedule_result = $stmt->get_result();
    
    if ($schedule_result->num_rows > 0) {
        echo "<p>✅ Found " . $schedule_result->num_rows . " scheduled matches</p>";
    } else {
        echo "<p>❌ No scheduled matches found</p>";
    }
    
    $link->close();
    
} catch (Exception $e) {
    echo "<p>❌ Error: " . $e->getMessage() . "</p>";
}
?>

