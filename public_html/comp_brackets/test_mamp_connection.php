<?php
// Test MAMP database connection
require_once '../db_config.php';

echo "<h1>MAMP Database Connection Test</h1>";

try {
    $pdo = new PDO($dsn, $username, $password, $options);
    echo "<p style='color: green;'>✅ MAMP Database connection successful!</p>";
    echo "<p><strong>Database:</strong> " . $dbname . "</p>";
    echo "<p><strong>Host:</strong> " . $host . "</p>";
    echo "<p><strong>Port:</strong> " . $port . "</p>";
    echo "<p><strong>Username:</strong> " . $username . "</p>";
    
    // Test a simple query
    $stmt = $pdo->query("SELECT DATABASE() as current_db");
    $result = $stmt->fetch();
    echo "<p><strong>Current database:</strong> " . $result['current_db'] . "</p>";
    
    // Check if tables exist
    $stmt = $pdo->query("SHOW TABLES");
    $tables = $stmt->fetchAll(PDO::FETCH_COLUMN);
    echo "<p><strong>Existing tables:</strong> " . (count($tables) > 0 ? implode(', ', $tables) : 'No tables found') . "</p>";
    
    // Test if we can create a table
    $testTable = "CREATE TABLE IF NOT EXISTS test_tournament_table (
        id INT AUTO_INCREMENT PRIMARY KEY,
        test_field VARCHAR(50)
    )";
    
    $pdo->exec($testTable);
    echo "<p style='color: green;'>✅ Can create tables successfully!</p>";
    
    // Clean up test table
    $pdo->exec("DROP TABLE test_tournament_table");
    echo "<p style='color: green;'>✅ Test table cleaned up</p>";
    
    echo "<hr>";
    echo "<h2>Next Steps:</h2>";
    echo "<p><a href='setup_tournament.php' style='background: #007cba; color: white; padding: 10px 20px; text-decoration: none; border-radius: 4px;'>Setup Tournament Database</a></p>";
    echo "<p><a href='index.html' style='background: #48bb78; color: white; padding: 10px 20px; text-decoration: none; border-radius: 4px; margin-left: 10px;'>View Tournament Brackets</a></p>";
    
} catch (PDOException $e) {
    echo "<p style='color: red;'>❌ MAMP Database connection failed: " . $e->getMessage() . "</p>";
    echo "<p><strong>DSN:</strong> " . $dsn . "</p>";
    echo "<p><strong>Username:</strong> " . $username . "</p>";
    echo "<p><strong>Password:</strong> " . (strlen($password) > 0 ? '***' : 'empty') . "</p>";
    
    echo "<hr>";
    echo "<h2>Troubleshooting:</h2>";
    echo "<ul>";
    echo "<li>Make sure MAMP is running (Apache and MySQL)</li>";
    echo "<li>Check that MySQL is running on port 8889</li>";
    echo "<li>Verify the database 'catchjj-tn-35303030e735' exists</li>";
    echo "<li>Try creating the database manually in phpMyAdmin</li>";
    echo "</ul>";
    
    echo "<p><a href='http://localhost:8888/phpMyAdmin/' target='_blank' style='background: #f39c12; color: white; padding: 10px 20px; text-decoration: none; border-radius: 4px;'>Open phpMyAdmin</a></p>";
}
?>
