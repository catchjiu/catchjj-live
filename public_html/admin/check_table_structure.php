<?php
require_once '../db_config.php';

echo "<h2>Checking comp_coaches table structure</h2>";

// Check if table exists
$table_exists = false;
$result = $link->query("SHOW TABLES LIKE 'comp_coaches'");
if ($result->num_rows > 0) {
    $table_exists = true;
    echo "<p style='color: green;'>✓ comp_coaches table exists</p>";
} else {
    echo "<p style='color: red;'>✗ comp_coaches table does not exist</p>";
}

if ($table_exists) {
    // Show table structure
    echo "<h3>Current table structure:</h3>";
    $result = $link->query("DESCRIBE comp_coaches");
    echo "<table border='1' style='border-collapse: collapse;'>";
    echo "<tr><th>Field</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th><th>Extra</th></tr>";
    while ($row = $result->fetch_assoc()) {
        echo "<tr>";
        echo "<td>" . htmlspecialchars($row['Field']) . "</td>";
        echo "<td>" . htmlspecialchars($row['Type']) . "</td>";
        echo "<td>" . htmlspecialchars($row['Null']) . "</td>";
        echo "<td>" . htmlspecialchars($row['Key']) . "</td>";
        echo "<td>" . htmlspecialchars($row['Default']) . "</td>";
        echo "<td>" . htmlspecialchars($row['Extra']) . "</td>";
        echo "</tr>";
    }
    echo "</table>";
    
    // Check if academies table exists
    echo "<h3>Checking academies table:</h3>";
    $result = $link->query("SHOW TABLES LIKE 'academies'");
    if ($result->num_rows > 0) {
        echo "<p style='color: green;'>✓ academies table exists</p>";
        
        // Show academies data
        $result = $link->query("SELECT id, name, logo_url FROM academies ORDER BY name");
        echo "<h4>Available academies:</h4>";
        echo "<table border='1' style='border-collapse: collapse;'>";
        echo "<tr><th>ID</th><th>Name</th><th>Logo URL</th></tr>";
        while ($row = $result->fetch_assoc()) {
            echo "<tr>";
            echo "<td>" . htmlspecialchars($row['id']) . "</td>";
            echo "<td>" . htmlspecialchars($row['name']) . "</td>";
            echo "<td>" . htmlspecialchars($row['logo_url']) . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    } else {
        echo "<p style='color: red;'>✗ academies table does not exist</p>";
    }
}

echo "<h3>Next steps:</h3>";
echo "<p>1. If comp_coaches table doesn't exist, run: <code>source comp_coach/setup_comp_coach_database.sql</code></p>";
echo "<p>2. If table exists but has academy_name instead of academy_id, run: <code>source comp_coach/migrate_academy_fields.sql</code></p>";
echo "<p>3. Update academy logos: <code>source comp_coach/update_academy_logos.sql</code></p>";
?>
