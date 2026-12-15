<?php
// Test database connection
require_once '../db_config.php';

echo "<h1>Database Connection Test</h1>";

try {
    // Use the PDO connection from db_config.php
    echo "<p style='color: green;'>✓ Database connection successful!</p>";
    echo "<p>Database: " . DB_NAME . "</p>";
    echo "<p>Host: " . DB_SERVER . "</p>";
    echo "<p>Username: " . DB_USERNAME . "</p>";
    
    // Test a simple query
    $stmt = $pdo->query("SELECT DATABASE() as current_db");
    $result = $stmt->fetch();
    echo "<p>Current database: " . $result['current_db'] . "</p>";
    
    // Check if tables exist
    $stmt = $pdo->query("SHOW TABLES");
    $tables = $stmt->fetchAll(PDO::FETCH_COLUMN);
    echo "<p>Existing tables: " . implode(', ', $tables) . "</p>";
    
    // Check if tournament tables exist
    $tournament_tables = ['tournament_divisions', 'tournament_matches', 'match_results', 'tournament_settings'];
    $existing_tournament_tables = array_intersect($tournament_tables, $tables);
    echo "<p>Tournament tables: " . implode(', ', $existing_tournament_tables) . "</p>";
    
} catch (PDOException $e) {
    echo "<p style='color: red;'>✗ Database connection failed: " . $e->getMessage() . "</p>";
    echo "<p>DSN: " . $dsn . "</p>";
    echo "<p>Username: " . DB_USERNAME . "</p>";
    echo "<p>Password: " . (strlen(DB_PASSWORD) > 0 ? '***' : 'empty') . "</p>";
}
?>
