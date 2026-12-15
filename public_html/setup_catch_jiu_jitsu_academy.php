<?php
// PHP Script to Add "Catch Jiu Jitsu" Academy
// Run this script to add the new academy option to your database

require_once "db_config.php";

echo "<h2>Adding Catch Jiu Jitsu Academy to Database</h2>";

try {
    // First, let's check if the academies table exists and create it if needed
    $create_table_sql = "CREATE TABLE IF NOT EXISTS academies (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(100) NOT NULL UNIQUE,
        logo_url VARCHAR(500),
        is_active BOOLEAN DEFAULT TRUE,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    )";
    
    if (mysqli_query($link, $create_table_sql)) {
        echo "<p>✓ Academies table ready</p>";
    } else {
        echo "<p>✗ Error creating table: " . mysqli_error($link) . "</p>";
    }
    
    // Add all academies including the new "Catch Jiu Jitsu"
    $academies = [
        'Catch Jiu Jitsu',
        'Catch Jiu Jitsu - Tainan',
        'Northside BJJ',
        'Ninja Brother BJJ',
        'Tornado BJJ',
        'Taiwan BJJ - Linkou',
        'Taiwan BJJ - Taipei',
        'Taiwan BJJ - Zhongzheng',
        'The Bears Den'
    ];
    
    $added_count = 0;
    foreach ($academies as $academy_name) {
        $insert_sql = "INSERT IGNORE INTO academies (name, is_active) VALUES (?, TRUE)";
        $stmt = mysqli_prepare($link, $insert_sql);
        
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, "s", $academy_name);
            if (mysqli_stmt_execute($stmt)) {
                if (mysqli_stmt_affected_rows($stmt) > 0) {
                    echo "<p>✓ Added: $academy_name</p>";
                    $added_count++;
                } else {
                    echo "<p>- Already exists: $academy_name</p>";
                }
            } else {
                echo "<p>✗ Error adding $academy_name: " . mysqli_stmt_error($stmt) . "</p>";
            }
            mysqli_stmt_close($stmt);
        } else {
            echo "<p>✗ Error preparing statement for $academy_name: " . mysqli_error($link) . "</p>";
        }
    }
    
    echo "<h3>Summary</h3>";
    echo "<p>Total academies processed: " . count($academies) . "</p>";
    echo "<p>New academies added: $added_count</p>";
    
    // Verify the insertion of "Catch Jiu Jitsu"
    echo "<h3>Verification</h3>";
    $verify_sql = "SELECT * FROM academies WHERE name = 'Catch Jiu Jitsu'";
    $result = mysqli_query($link, $verify_sql);
    
    if ($result && mysqli_num_rows($result) > 0) {
        $academy = mysqli_fetch_assoc($result);
        echo "<p>✓ Catch Jiu Jitsu academy found in database:</p>";
        echo "<ul>";
        echo "<li>ID: " . $academy['id'] . "</li>";
        echo "<li>Name: " . $academy['name'] . "</li>";
        echo "<li>Active: " . ($academy['is_active'] ? 'Yes' : 'No') . "</li>";
        echo "<li>Created: " . $academy['created_at'] . "</li>";
        echo "</ul>";
    } else {
        echo "<p>✗ Catch Jiu Jitsu academy not found in database</p>";
    }
    
    // Show all academies
    echo "<h3>All Academies in Database</h3>";
    $all_academies_sql = "SELECT id, name, is_active, created_at FROM academies ORDER BY name";
    $all_result = mysqli_query($link, $all_academies_sql);
    
    if ($all_result && mysqli_num_rows($all_result) > 0) {
        echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
        echo "<tr><th>ID</th><th>Name</th><th>Active</th><th>Created</th></tr>";
        
        while ($row = mysqli_fetch_assoc($all_result)) {
            echo "<tr>";
            echo "<td>" . $row['id'] . "</td>";
            echo "<td>" . htmlspecialchars($row['name']) . "</td>";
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
echo "<p>1. The 'Catch Jiu Jitsu' academy has been added to your database</p>";
echo "<p>2. Users can now select 'Catch Jiu Jitsu' as their academy</p>";
echo "<p>3. You can upload a logo for this academy via the admin panel</p>";
echo "<p>4. The signup forms have been updated to include this option</p>";
?>
