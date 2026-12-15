<?php
/**
 * Force Regenerate Brackets with Fixed Code
 * This script will clear and regenerate brackets using the fixed code
 */

require_once '../db_config.php';

echo "<h2>Force Regenerating Brackets with Fixed Code</h2>";

try {
    $link = new mysqli($host, $username, $password, $database);
    
    if ($link->connect_error) {
        die("Connection failed: " . $link->connect_error);
    }
    
    // Get competition ID from URL parameter
    $competition_id = $_GET['competition_id'] ?? 3;
    
    echo "<h3>Competition ID: $competition_id</h3>";
    
    // Clear existing brackets
    echo "<p>🗑️ Clearing existing brackets...</p>";
    $stmt = $link->prepare("DELETE FROM competition_brackets WHERE competition_id = ?");
    $stmt->bind_param("i", $competition_id);
    $stmt->execute();
    $deleted_brackets = $stmt->affected_rows;
    
    $stmt = $link->prepare("DELETE FROM competition_match_schedule WHERE competition_id = ?");
    $stmt->bind_param("i", $competition_id);
    $stmt->execute();
    $deleted_matches = $stmt->affected_rows;
    
    echo "<p>✅ Deleted $deleted_brackets brackets and $deleted_matches matches</p>";
    
    // Regenerate brackets with fixed code
    echo "<p>🔄 Regenerating brackets with fixed reference handling...</p>";
    
    // Include the bracket generation function
    require_once 'generate_brackets.php';
    
    // Generate brackets
    $result = generateCompetitionBrackets($competition_id, 'double', 1, $link);
    
    if ($result['success']) {
        echo "<p>✅ " . $result['message'] . "</p>";
        echo "<p>🎯 <strong>Fixed code applied! Global match numbering should now work.</strong></p>";
        echo "<p>📊 <a href='view_brackets.php?competition_id=$competition_id' target='_blank'>View Brackets</a></p>";
        echo "<p>🔍 <a href='view_individual_bracket_enhanced.php?competition_id=$competition_id&division_key=KID_2_FEATHER_White_male' target='_blank'>View Enhanced Bracket</a></p>";
    } else {
        echo "<p>❌ Error: " . $result['message'] . "</p>";
    }
    
} catch (Exception $e) {
    echo "<p>❌ Error: " . $e->getMessage() . "</p>";
}
?>
