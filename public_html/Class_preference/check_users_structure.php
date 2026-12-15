<?php
/**
 * Check Users Table Structure
 * Run this to see what data type the users.id column uses
 */

require_once __DIR__ . '/../db_config.php';

if (!$link) {
    die("Database connection failed");
}

echo "<h2>Users Table Structure Check</h2>";
echo "<p>This will help determine the correct data type for the foreign key.</p>";

// Check the users table structure
$result = mysqli_query($link, "DESCRIBE users");

if ($result) {
    echo "<h3>Users Table Columns:</h3>";
    echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
    echo "<tr><th>Column</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th><th>Extra</th></tr>";
    
    while ($row = mysqli_fetch_assoc($result)) {
        echo "<tr>";
        echo "<td><strong>" . htmlspecialchars($row['Field']) . "</strong></td>";
        echo "<td>" . htmlspecialchars($row['Type']) . "</td>";
        echo "<td>" . htmlspecialchars($row['Null']) . "</td>";
        echo "<td>" . htmlspecialchars($row['Key']) . "</td>";
        echo "<td>" . htmlspecialchars($row['Default'] ?? 'NULL') . "</td>";
        echo "<td>" . htmlspecialchars($row['Extra'] ?? '') . "</td>";
        echo "</tr>";
        
        // Highlight the id column
        if ($row['Field'] === 'id') {
            $id_type = $row['Type'];
        }
    }
    echo "</table>";
    
    if (isset($id_type)) {
        echo "<h3>Analysis:</h3>";
        echo "<p><strong>users.id type:</strong> <code>" . htmlspecialchars($id_type) . "</code></p>";
        
        if (stripos($id_type, 'unsigned') !== false) {
            echo "<p style='color: orange;'><strong>⚠️ Your users.id is UNSIGNED!</strong></p>";
            echo "<p>You need to use <code>INT UNSIGNED</code> for user_id in class_preferences table.</p>";
            echo "<p>Use the alternative SQL file: <code>setup_database_unsigned.sql</code></p>";
        } else {
            echo "<p style='color: green;'><strong>✓ Your users.id is signed INT.</strong></p>";
            echo "<p>You can use the standard <code>setup_database.sql</code> file.</p>";
        }
    }
} else {
    echo "<p style='color: red;'>Error: " . mysqli_error($link) . "</p>";
}

// Also show the CREATE TABLE statement
echo "<h3>Full CREATE TABLE Statement:</h3>";
$result2 = mysqli_query($link, "SHOW CREATE TABLE users");
if ($result2) {
    $row = mysqli_fetch_assoc($result2);
    echo "<pre style='background: #f5f5f5; padding: 10px; overflow-x: auto;'>";
    echo htmlspecialchars($row['Create Table']);
    echo "</pre>";
}

mysqli_close($link);
?>

