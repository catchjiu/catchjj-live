<?php
// Setup tournament database and populate with match data
require_once '../db_config.php';

echo "<h1>Tournament Database Setup</h1>";

try {
    
    // Read and execute the SQL setup file
    $sql = file_get_contents('setup_tournament_database.sql');
    
    // Split by semicolon and execute each statement
    $statements = explode(';', $sql);
    
    foreach ($statements as $statement) {
        $statement = trim($statement);
        if (!empty($statement)) {
            try {
                $pdo->exec($statement);
                echo "<p style='color: green;'>✓ Executed: " . substr($statement, 0, 50) . "...</p>";
            } catch (PDOException $e) {
                echo "<p style='color: orange;'>⚠ Warning: " . $e->getMessage() . "</p>";
            }
        }
    }
    
    echo "<h2>Populating Matches...</h2>";
    
    // Include the populate matches script
    include 'populate_matches.php';
    
    echo "<h2>Setup Complete!</h2>";
    echo "<p><a href='tournament_manager.html' style='background: #667eea; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>Go to Tournament Manager</a></p>";
    echo "<p><a href='index.html' style='background: #48bb78; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px; margin-left: 10px;'>View Brackets</a></p>";
    
} catch (PDOException $e) {
    echo "<p style='color: red;'>Error: " . $e->getMessage() . "</p>";
}
?>
