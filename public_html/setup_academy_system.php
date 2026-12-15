<?php
// Setup script for the academy system
// This script will create the academies table and add the academy_id field to users table

echo "<h2>Setting up Academy System</h2>";

// Try to connect to database
try {
    require_once "db_config.php";
    echo "<p style='color: green;'>✓ Database connection successful</p>";
} catch (Exception $e) {
    echo "<p style='color: red;'>✗ Database connection failed: " . $e->getMessage() . "</p>";
    exit;
}

// Check if academies table exists
$sql = "SHOW TABLES LIKE 'academies'";
$result = mysqli_query($link, $sql);

if (mysqli_num_rows($result) == 0) {
    echo "<p>Creating academies table...</p>";
    
    $create_academies = "CREATE TABLE academies (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(100) NOT NULL UNIQUE,
        logo_url VARCHAR(500),
        is_active BOOLEAN DEFAULT TRUE,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    )";
    
    if (mysqli_query($link, $create_academies)) {
        echo "<p style='color: green;'>✓ Academies table created successfully</p>";
    } else {
        echo "<p style='color: red;'>✗ Error creating academies table: " . mysqli_error($link) . "</p>";
    }
} else {
    echo "<p style='color: green;'>✓ Academies table already exists</p>";
}

// Insert default academies
echo "<p>Inserting default academies...</p>";
$default_academies = [
    ['id' => 1, 'name' => 'Catch Jiu Jitsu - Tainan'],
    ['id' => 2, 'name' => 'Catch Jiu Jitsu'],
    ['id' => 3, 'name' => 'Northside BJJ'],
    ['id' => 4, 'name' => 'Ninja Brother BJJ'],
    ['id' => 5, 'name' => 'Tornado BJJ'],
    ['id' => 6, 'name' => 'Taiwan BJJ - Linkou'],
    ['id' => 7, 'name' => 'Taiwan BJJ - Taipei'],
    ['id' => 8, 'name' => 'Taiwan BJJ - Zhongzheng'],
    ['id' => 9, 'name' => 'The Bears Den']
];

foreach ($default_academies as $academy) {
    $insert_sql = "INSERT IGNORE INTO academies (id, name, is_active) VALUES (?, ?, TRUE)";
    if ($stmt = mysqli_prepare($link, $insert_sql)) {
        mysqli_stmt_bind_param($stmt, "is", $academy['id'], $academy['name']);
        if (mysqli_stmt_execute($stmt)) {
            echo "<p style='color: green;'>✓ Academy '{$academy['name']}' ready</p>";
        } else {
            echo "<p style='color: orange;'>- Academy '{$academy['name']}' already exists</p>";
        }
        mysqli_stmt_close($stmt);
    }
}

// Check if academy_id column exists in users table
$sql = "SHOW COLUMNS FROM users LIKE 'academy_id'";
$result = mysqli_query($link, $sql);

if (mysqli_num_rows($result) == 0) {
    echo "<p>Adding academy_id column to users table...</p>";
    
    $alter_users = "ALTER TABLE users ADD COLUMN academy_id INT DEFAULT 1 AFTER belt_color";
    
    if (mysqli_query($link, $alter_users)) {
        echo "<p style='color: green;'>✓ academy_id column added to users table</p>";
    } else {
        echo "<p style='color: red;'>✗ Error adding academy_id column: " . mysqli_error($link) . "</p>";
    }
} else {
    echo "<p style='color: green;'>✓ academy_id column already exists in users table</p>";
}

// Add foreign key constraint
echo "<p>Adding foreign key constraint...</p>";
$fk_sql = "ALTER TABLE users ADD CONSTRAINT fk_users_academy FOREIGN KEY (academy_id) REFERENCES academies(id) ON DELETE SET NULL";

if (mysqli_query($link, $fk_sql)) {
    echo "<p style='color: green;'>✓ Foreign key constraint added successfully</p>";
} else {
    if (mysqli_errno($link) == 1825) {
        echo "<p style='color: orange;'>- Foreign key constraint already exists</p>";
    } else {
        echo "<p style='color: red;'>✗ Error adding foreign key: " . mysqli_error($link) . "</p>";
    }
}

// Show current academies
echo "<h3>Current Academies:</h3>";
$sql = "SELECT id, name, is_active FROM academies ORDER BY id";
$result = mysqli_query($link, $sql);

if ($result && mysqli_num_rows($result) > 0) {
    echo "<table border='1' style='border-collapse: collapse; margin: 10px 0;'>";
    echo "<tr><th>ID</th><th>Name</th><th>Active</th></tr>";
    while ($row = mysqli_fetch_assoc($result)) {
        echo "<tr>";
        echo "<td>{$row['id']}</td>";
        echo "<td>{$row['name']}</td>";
        echo "<td>" . ($row['is_active'] ? 'Yes' : 'No') . "</td>";
        echo "</tr>";
    }
    echo "</table>";
}

// Show users table structure
echo "<h3>Users Table Structure:</h3>";
$sql = "DESCRIBE users";
$result = mysqli_query($link, $sql);

if ($result) {
    echo "<table border='1' style='border-collapse: collapse; margin: 10px 0;'>";
    echo "<tr><th>Field</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th><th>Extra</th></tr>";
    while ($row = mysqli_fetch_assoc($result)) {
        echo "<tr>";
        echo "<td>{$row['Field']}</td>";
        echo "<td>{$row['Type']}</td>";
        echo "<td>{$row['Null']}</td>";
        echo "<td>{$row['Key']}</td>";
        echo "<td>{$row['Default']}</td>";
        echo "<td>{$row['Extra']}</td>";
        echo "</tr>";
    }
    echo "</table>";
}

echo "<h3>Setup Complete!</h3>";
echo "<p>The academy system is now ready. You can:</p>";
echo "<ul>";
echo "<li>Add new members with academy selection</li>";
echo "<li>Select belt colors for members</li>";
echo "<li>View members by academy</li>";
echo "</ul>";
echo "<p><a href='admin/manage_members.php'>Go to Member Management</a></p>";

mysqli_close($link);
?>
