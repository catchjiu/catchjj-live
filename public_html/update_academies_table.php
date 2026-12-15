<?php
// Script to update academies table by adding description column
require_once "db_config.php";

echo "<h2>Updating Academies Table</h2>";

try {
    // Check if description column already exists
    $check_sql = "SHOW COLUMNS FROM academies LIKE 'description'";
    $result = mysqli_query($link, $check_sql);
    
    if (mysqli_num_rows($result) > 0) {
        echo "<p>✓ Description column already exists</p>";
    } else {
        // Add the description column
        $alter_sql = "ALTER TABLE academies ADD COLUMN description TEXT AFTER name";
        if (mysqli_query($link, $alter_sql)) {
            echo "<p>✓ Description column added successfully</p>";
            
            // Update existing academies with default descriptions
            $update_sql = "UPDATE academies SET description = CONCAT('Academy: ', name) WHERE description IS NULL";
            if (mysqli_query($link, $update_sql)) {
                echo "<p>✓ Default descriptions added to existing academies</p>";
            } else {
                echo "<p>⚠ Warning: Could not add default descriptions: " . mysqli_error($link) . "</p>";
            }
        } else {
            echo "<p>✗ Error adding description column: " . mysqli_error($link) . "</p>";
        }
    }
    
    // Verify the table structure
    echo "<h3>Current Table Structure</h3>";
    $describe_sql = "DESCRIBE academies";
    $result = mysqli_query($link, $describe_sql);
    
    if ($result) {
        echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
        echo "<tr><th>Field</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th><th>Extra</th></tr>";
        
        while ($row = mysqli_fetch_assoc($result)) {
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
    }
    
    // Show sample data
    echo "<h3>Sample Academy Data</h3>";
    $sample_sql = "SELECT id, name, description, is_active, created_at FROM academies LIMIT 5";
    $result = mysqli_query($link, $sample_sql);
    
    if ($result && mysqli_num_rows($result) > 0) {
        echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
        echo "<tr><th>ID</th><th>Name</th><th>Description</th><th>Active</th><th>Created</th></tr>";
        
        while ($row = mysqli_fetch_assoc($result)) {
            echo "<tr>";
            echo "<td>" . $row['id'] . "</td>";
            echo "<td>" . htmlspecialchars($row['name']) . "</td>";
            echo "<td>" . htmlspecialchars($row['description'] ?? 'N/A') . "</td>";
            echo "<td>" . ($row['is_active'] ? 'Yes' : 'No') . "</td>";
            echo "<td>" . $row['created_at'] . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    } else {
        echo "<p>No academies found in database</p>";
    }
    
} catch (Exception $e) {
    echo "<p>✗ Error: " . $e->getMessage() . "</p>";
}

mysqli_close($link);

echo "<h3>Next Steps</h3>";
echo "<p>1. The academies table has been updated with the description column</p>";
echo "<p>2. You can now use the Academy Management system</p>";
echo "<p>3. Navigate to <a href='coach_organisation/manage_academies.php'>Manage Academies</a></p>";
?>
