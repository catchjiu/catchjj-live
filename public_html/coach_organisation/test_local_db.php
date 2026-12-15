<?php
/**
 * Test Local Database Connection
 */

require_once 'db_config_local.php';

echo "<h2>Testing Local MAMP Database Connection</h2>";

try {
    echo "<p>✅ Database connection successful!</p>";
    echo "<p><strong>Host:</strong> " . DB_HOST . "</p>";
    echo "<p><strong>Database:</strong> " . DB_NAME . "</p>";
    echo "<p><strong>User:</strong> " . DB_USER . "</p>";
    
    // Test a simple query
    $result = mysqli_query($link, "SHOW TABLES");
    if ($result) {
        echo "<p>✅ Database query successful!</p>";
        echo "<p><strong>Tables found:</strong></p><ul>";
        while ($row = mysqli_fetch_array($result)) {
            echo "<li>" . $row[0] . "</li>";
        }
        echo "</ul>";
    } else {
        echo "<p>❌ Database query failed: " . mysqli_error($link) . "</p>";
    }
    
    // Test competitions table
    $result = mysqli_query($link, "SELECT COUNT(*) as count FROM competitions");
    if ($result) {
        $row = mysqli_fetch_assoc($result);
        echo "<p>✅ Competitions table accessible - " . $row['count'] . " competitions found</p>";
    } else {
        echo "<p>❌ Competitions table error: " . mysqli_error($link) . "</p>";
    }
    
    // Test competition_entries table
    $result = mysqli_query($link, "SELECT COUNT(*) as count FROM competition_entries");
    if ($result) {
        $row = mysqli_fetch_assoc($result);
        echo "<p>✅ Competition entries table accessible - " . $row['count'] . " entries found</p>";
    } else {
        echo "<p>❌ Competition entries table error: " . mysqli_error($link) . "</p>";
    }
    
    $link->close();
    
} catch (Exception $e) {
    echo "<p>❌ Error: " . $e->getMessage() . "</p>";
}
?>

