<?php
require_once '../db_config.php';

echo "<h2>Testing Competition Coaches Table Structure</h2>";

// Check if comp_coaches table exists
$result = $link->query("SHOW TABLES LIKE 'comp_coaches'");
if ($result->num_rows > 0) {
    echo "<p style='color: green;'>✓ comp_coaches table exists</p>";
    
    // Show table structure
    echo "<h3>Table Structure:</h3>";
    $result = $link->query("DESCRIBE comp_coaches");
    echo "<table border='1' style='border-collapse: collapse;'>";
    echo "<tr><th>Field</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th><th>Extra</th></tr>";
    while ($row = $result->fetch_assoc()) {
        echo "<tr>";
        echo "<td>" . $row['Field'] . "</td>";
        echo "<td>" . $row['Type'] . "</td>";
        echo "<td>" . $row['Null'] . "</td>";
        echo "<td>" . $row['Key'] . "</td>";
        echo "<td>" . $row['Default'] . "</td>";
        echo "<td>" . $row['Extra'] . "</td>";
        echo "</tr>";
    }
    echo "</table>";
    
    // Check if academies table exists
    $result = $link->query("SHOW TABLES LIKE 'academies'");
    if ($result->num_rows > 0) {
        echo "<p style='color: green;'>✓ academies table exists</p>";
        
        // Show academies data
        echo "<h3>Academies Data:</h3>";
        $result = $link->query("SELECT id, name, logo_url FROM academies ORDER BY name");
        echo "<table border='1' style='border-collapse: collapse;'>";
        echo "<tr><th>ID</th><th>Name</th><th>Logo URL</th></tr>";
        while ($row = $result->fetch_assoc()) {
            echo "<tr>";
            echo "<td>" . $row['id'] . "</td>";
            echo "<td>" . $row['name'] . "</td>";
            echo "<td>" . $row['logo_url'] . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    } else {
        echo "<p style='color: red;'>✗ academies table does not exist</p>";
    }
    
} else {
    echo "<p style='color: red;'>✗ comp_coaches table does not exist</p>";
}

echo "<h3>Next Steps:</h3>";
echo "<p>1. If comp_coaches table doesn't exist, run: <code>source comp_coach/setup_comp_coach_database.sql</code></p>";
echo "<p>2. If academies table doesn't exist, run: <code>source add_catch_jiu_jitsu_academy.sql</code></p>";
echo "<p>3. If academy_id column is missing, run: <code>source comp_coach/migrate_academy_fields.sql</code></p>";
echo "<p>4. To update logos, run: <code>source comp_coach/update_academy_logos.sql</code></p>";
?>
