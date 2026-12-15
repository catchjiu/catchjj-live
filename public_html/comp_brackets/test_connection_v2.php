<?php
// Test database connection using the same method as the main site
require_once '../db_config.php';

echo "<h1>Database Connection Test v2</h1>";

// Test the existing mysqli connection
if ($link) {
    echo "<p style='color: green;'>✓ MySQLi connection successful!</p>";
    echo "<p>Database: " . DB_NAME . "</p>";
    echo "<p>Host: " . DB_SERVER . "</p>";
    echo "<p>Username: " . DB_USERNAME . "</p>";
    
    // Test a simple query
    $result = mysqli_query($link, "SELECT DATABASE() as current_db");
    if ($result) {
        $row = mysqli_fetch_assoc($result);
        echo "<p>Current database: " . $row['current_db'] . "</p>";
    }
    
    // Check if tables exist
    $result = mysqli_query($link, "SHOW TABLES");
    if ($result) {
        $tables = [];
        while ($row = mysqli_fetch_array($result)) {
            $tables[] = $row[0];
        }
        echo "<p>Existing tables: " . implode(', ', $tables) . "</p>";
    }
    
    // Test if we can create a table
    $testTable = "CREATE TABLE IF NOT EXISTS test_tournament_table (
        id INT AUTO_INCREMENT PRIMARY KEY,
        test_field VARCHAR(50)
    )";
    
    if (mysqli_query($link, $testTable)) {
        echo "<p style='color: green;'>✓ Can create tables successfully!</p>";
        
        // Clean up test table
        mysqli_query($link, "DROP TABLE test_tournament_table");
        echo "<p>✓ Test table cleaned up</p>";
    } else {
        echo "<p style='color: red;'>✗ Cannot create tables: " . mysqli_error($link) . "</p>";
    }
    
} else {
    echo "<p style='color: red;'>✗ MySQLi connection failed: " . mysqli_connect_error() . "</p>";
}

// Now test PDO connection
echo "<h2>Testing PDO Connection</h2>";

try {
    $pdo = new PDO("mysql:host=" . DB_SERVER . ";dbname=" . DB_NAME . ";charset=utf8mb4", 
                   DB_USERNAME, 
                   DB_PASSWORD,
                   [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    
    echo "<p style='color: green;'>✓ PDO connection successful!</p>";
    
    // Test a simple query
    $stmt = $pdo->query("SELECT DATABASE() as current_db");
    $result = $stmt->fetch();
    echo "<p>Current database: " . $result['current_db'] . "</p>";
    
} catch (PDOException $e) {
    echo "<p style='color: red;'>✗ PDO connection failed: " . $e->getMessage() . "</p>";
}
?>
