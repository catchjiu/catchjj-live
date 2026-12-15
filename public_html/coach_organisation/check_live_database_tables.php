<?php
/**
 * Check Live Database Tables
 * See what tables actually exist in the live database
 */

require_once '../db_config.php';

echo "<h2>Checking Live Database Tables</h2>";

try {
    $link = new mysqli(DB_SERVER, DB_USERNAME, DB_PASSWORD, DB_NAME);
    
    if ($link->connect_error) {
        throw new Exception("Database connection failed: " . $link->connect_error);
    }
    
    echo "<p>✅ Database connection successful</p>";
    echo "<p><strong>Database:</strong> " . DB_NAME . "</p>";
    
    // List all tables
    $result = mysqli_query($link, "SHOW TABLES");
    if ($result) {
        echo "<h3>Available Tables:</h3>";
        echo "<ul>";
        while ($row = mysqli_fetch_array($result)) {
            echo "<li>" . $row[0] . "</li>";
        }
        echo "</ul>";
    }
    
    // Check if countries table exists
    $result = mysqli_query($link, "SHOW TABLES LIKE 'countries'");
    if (mysqli_num_rows($result) > 0) {
        echo "<p>✅ Countries table exists</p>";
    } else {
        echo "<p>❌ Countries table does NOT exist</p>";
    }
    
    // Check if academies table exists
    $result = mysqli_query($link, "SHOW TABLES LIKE 'academies'");
    if (mysqli_num_rows($result) > 0) {
        echo "<p>✅ Academies table exists</p>";
    } else {
        echo "<p>❌ Academies table does NOT exist</p>";
    }
    
    // Check if users table exists
    $result = mysqli_query($link, "SHOW TABLES LIKE 'users'");
    if (mysqli_num_rows($result) > 0) {
        echo "<p>✅ Users table exists</p>";
    } else {
        echo "<p>❌ Users table does NOT exist</p>";
    }
    
    // Check competition_entries structure
    echo "<h3>competition_entries table structure:</h3>";
    $result = mysqli_query($link, "DESCRIBE competition_entries");
    if ($result) {
        echo "<table border='1' cellpadding='5'>";
        echo "<tr><th>Field</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th><th>Extra</th></tr>";
        while ($row = mysqli_fetch_assoc($result)) {
            echo "<tr><td>" . $row['Field'] . "</td><td>" . $row['Type'] . "</td><td>" . $row['Null'] . "</td><td>" . $row['Key'] . "</td><td>" . $row['Default'] . "</td><td>" . $row['Extra'] . "</td></tr>";
        }
        echo "</table>";
    }
    
    $link->close();
    
} catch (Exception $e) {
    echo "<p>❌ Error: " . $e->getMessage() . "</p>";
}
?>

