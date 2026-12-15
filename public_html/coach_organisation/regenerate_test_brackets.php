<?php
/**
 * Regenerate Test Brackets
 * This script will clear and regenerate brackets for competition ID 3
 */

require_once '../db_config.php';

$competition_id = 3;

echo "<h2>Regenerating Brackets for Competition ID: $competition_id</h2>";

try {
    $link = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    
    if ($link->connect_error) {
        throw new Exception("Connection failed: " . $link->connect_error);
    }
    
    echo "<p>✅ Database connected successfully</p>";
    
    // Clear existing brackets
    echo "<p>🗑️ Clearing existing brackets...</p>";
    $link->begin_transaction();
    
    $stmt1 = $link->prepare("DELETE FROM competition_brackets WHERE competition_id = ?");
    $stmt1->bind_param("i", $competition_id);
    $stmt1->execute();
    
    $stmt2 = $link->prepare("DELETE FROM competition_match_schedule WHERE competition_id = ?");
    $stmt2->bind_param("i", $competition_id);
    $stmt2->execute();
    
    $link->commit();
    echo "<p>✅ Existing brackets cleared</p>";
    
    // Regenerate brackets
    echo "<p>🔄 Regenerating brackets...</p>";
    
    // Include the bracket generation function
    require_once 'generate_brackets.php';
    
    $result = generateCompetitionBrackets($competition_id, 'double', '1', $link);
    
    if ($result) {
        echo "<p>✅ Brackets regenerated successfully!</p>";
        echo "<p><a href='view_brackets.php?competition_id=$competition_id'>View Brackets</a></p>";
    } else {
        echo "<p>❌ Failed to regenerate brackets</p>";
    }
    
    $link->close();
    
} catch (Exception $e) {
    echo "<p>❌ Error: " . $e->getMessage() . "</p>";
    if (isset($link)) {
        $link->rollback();
        $link->close();
    }
}
?>
