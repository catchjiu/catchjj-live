<?php
/**
 * Test Division Keys
 * Check the actual format of division keys in the database
 */

require_once 'db_config_local.php';

echo "<h2>Testing Division Keys</h2>";

try {
    $link = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    
    if ($link->connect_error) {
        throw new Exception("Connection failed: " . $link->connect_error);
    }
    
    // Get all division keys
    $stmt = $link->prepare("SELECT DISTINCT division_key FROM competition_entries WHERE competition_id = 1 ORDER BY division_key");
    $stmt->execute();
    $result = $stmt->get_result();
    
    echo "<h3>Division Keys in competition_entries:</h3>";
    echo "<ul>";
    while ($row = $result->fetch_assoc()) {
        echo "<li>" . htmlspecialchars($row['division_key']) . "</li>";
    }
    echo "</ul>";
    
    // Get all division keys from competition_brackets
    $stmt = $link->prepare("SELECT DISTINCT division_key FROM competition_brackets WHERE competition_id = 1 ORDER BY division_key");
    $stmt->execute();
    $result = $stmt->get_result();
    
    echo "<h3>Division Keys in competition_brackets:</h3>";
    echo "<ul>";
    while ($row = $result->fetch_assoc()) {
        echo "<li>" . htmlspecialchars($row['division_key']) . "</li>";
    }
    echo "</ul>";
    
    // Test with a specific division
    $test_division = "KID 2_FEATHER (~27.2kg)_White_female";
    echo "<h3>Testing with division: " . htmlspecialchars($test_division) . "</h3>";
    
    $stmt = $link->prepare("SELECT COUNT(*) as count FROM competition_entries WHERE competition_id = 1 AND division_key = ?");
    $stmt->bind_param("s", $test_division);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();
    echo "<p>Entries found: " . $row['count'] . "</p>";
    
    $stmt = $link->prepare("SELECT COUNT(*) as count FROM competition_brackets WHERE competition_id = 1 AND division_key = ?");
    $stmt->bind_param("s", $test_division);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();
    echo "<p>Brackets found: " . $row['count'] . "</p>";
    
    $link->close();
    
} catch (Exception $e) {
    echo "<p>❌ Error: " . $e->getMessage() . "</p>";
}
?>

