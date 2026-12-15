<?php
// Test script to verify competitor settings functionality
require_once '../db_config.php';

echo "<h1>Competitor Settings Test</h1>";

// Test 1: Check database connection
if (!$link) {
    echo "✗ Database connection failed<br>";
    exit;
}
echo "✓ Database connection successful<br>";

// Test 2: Check if academies table exists
$table_check = mysqli_query($link, "SHOW TABLES LIKE 'academies'");
if (!$table_check || mysqli_num_rows($table_check) == 0) {
    echo "✗ Academies table does not exist<br>";
    
    // Create academies table
    $create_table_sql = "CREATE TABLE IF NOT EXISTS academies (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(100) NOT NULL UNIQUE,
        logo_url VARCHAR(500),
        is_active BOOLEAN DEFAULT TRUE,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    )";
    
    if (mysqli_query($link, $create_table_sql)) {
        echo "✓ Academies table created<br>";
        
        // Populate with default academies
        $default_academies = [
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
        
        foreach ($default_academies as $academy_name) {
            $insert_sql = "INSERT IGNORE INTO academies (name, is_active) VALUES (?, TRUE)";
            $stmt = mysqli_prepare($link, $insert_sql);
            if ($stmt) {
                mysqli_stmt_bind_param($stmt, "s", $academy_name);
                mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);
            }
        }
        echo "✓ Default academies populated<br>";
    } else {
        echo "✗ Error creating academies table: " . mysqli_error($link) . "<br>";
    }
} else {
    echo "✓ Academies table exists<br>";
}

// Test 3: Check if users table has academy_id field
$check_field = mysqli_query($link, "SHOW COLUMNS FROM users LIKE 'academy_id'");
if (!$check_field || mysqli_num_rows($check_field) == 0) {
    echo "✗ Users table missing academy_id field<br>";
    
    // Add academy_id field
    $alter_sql = "ALTER TABLE users ADD COLUMN academy_id INT AFTER belt_color";
    if (mysqli_query($link, $alter_sql)) {
        echo "✓ Added academy_id field to users table<br>";
    } else {
        echo "✗ Error adding academy_id field: " . mysqli_error($link) . "<br>";
    }
} else {
    echo "✓ Users table has academy_id field<br>";
}

// Test 4: Verify academies are loaded
$academies_sql = "SELECT id, name FROM academies WHERE is_active = 1 ORDER BY name";
$academies_result = mysqli_query($link, $academies_sql);

if ($academies_result) {
    echo "✓ Academies query successful<br>";
    echo "Number of academies: " . mysqli_num_rows($academies_result) . "<br>";
    
    if (mysqli_num_rows($academies_result) > 0) {
        echo "<h3>Available Academies:</h3>";
        echo "<ul>";
        while ($academy = mysqli_fetch_assoc($academies_result)) {
            echo "<li>" . $academy['id'] . " - " . htmlspecialchars($academy['name']) . "</li>";
        }
        echo "</ul>";
    } else {
        echo "✗ No academies found<br>";
    }
} else {
    echo "✗ Academies query failed: " . mysqli_error($link) . "<br>";
}

// Test 5: Check users table structure
echo "<h3>Users Table Structure:</h3>";
$users_structure = mysqli_query($link, "DESCRIBE users");
if ($users_structure) {
    echo "<table border='1'>";
    echo "<tr><th>Field</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th><th>Extra</th></tr>";
    while ($row = mysqli_fetch_assoc($users_structure)) {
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
} else {
    echo "✗ Could not get users table structure: " . mysqli_error($link) . "<br>";
}

mysqli_close($link);

echo "<h3>Test Complete</h3>";
echo "<p>If all tests passed, the competitor settings page should now work correctly.</p>";
echo "<p><a href='competitor_settings.php'>Go to Competitor Settings</a></p>";
?>
