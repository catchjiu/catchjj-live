<?php
// Enable error display for debugging
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require_once __DIR__ . "/../db_config.php";

echo "<h2>Checking Data Types for Foreign Key Compatibility</h2>";

// Check users table id column
echo "<h3>Users Table ID Column:</h3>";
$sql_check_users_id = "DESCRIBE users";
$result_users_id = mysqli_query($link, $sql_check_users_id);
if ($result_users_id) {
    while ($row = mysqli_fetch_assoc($result_users_id)) {
        if ($row['Field'] === 'id') {
            echo "<p><strong>ID Column:</strong></p>";
            echo "<ul>";
            echo "<li>Field: " . $row['Field'] . "</li>";
            echo "<li>Type: " . $row['Type'] . "</li>";
            echo "<li>Null: " . $row['Null'] . "</li>";
            echo "<li>Key: " . $row['Key'] . "</li>";
            echo "<li>Default: " . $row['Default'] . "</li>";
            echo "<li>Extra: " . $row['Extra'] . "</li>";
            echo "</ul>";
            break;
        }
    }
} else {
    echo "Error checking users table: " . mysqli_error($link);
}

// Check memberships table user_id column
echo "<h3>Memberships Table User_ID Column:</h3>";
$sql_check_memberships_user_id = "DESCRIBE memberships";
$result_memberships_user_id = mysqli_query($link, $sql_check_memberships_user_id);
if ($result_memberships_user_id) {
    while ($row = mysqli_fetch_assoc($result_memberships_user_id)) {
        if ($row['Field'] === 'user_id') {
            echo "<p><strong>User_ID Column:</strong></p>";
            echo "<ul>";
            echo "<li>Field: " . $row['Field'] . "</li>";
            echo "<li>Type: " . $row['Type'] . "</li>";
            echo "<li>Null: " . $row['Null'] . "</li>";
            echo "<li>Key: " . $row['Key'] . "</li>";
            echo "<li>Default: " . $row['Default'] . "</li>";
            echo "<li>Extra: " . $row['Extra'] . "</li>";
            echo "</ul>";
            break;
        }
    }
} else {
    echo "Error checking memberships table: " . mysqli_error($link);
}

// Check if there are any existing foreign key constraints
echo "<h3>Existing Foreign Key Constraints:</h3>";
$sql_check_fk = "SELECT 
    CONSTRAINT_NAME,
    TABLE_NAME,
    COLUMN_NAME,
    REFERENCED_TABLE_NAME,
    REFERENCED_COLUMN_NAME
FROM INFORMATION_SCHEMA.KEY_COLUMN_USAGE 
WHERE TABLE_SCHEMA = DATABASE() 
AND REFERENCED_TABLE_NAME IS NOT NULL
AND TABLE_NAME IN ('memberships', 'active_memberships')
ORDER BY TABLE_NAME, CONSTRAINT_NAME";

$result_fk = mysqli_query($link, $sql_check_fk);
if ($result_fk) {
    if (mysqli_num_rows($result_fk) > 0) {
        echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
        echo "<tr><th>Constraint Name</th><th>Table</th><th>Column</th><th>References Table</th><th>References Column</th></tr>";
        while ($row = mysqli_fetch_assoc($result_fk)) {
            echo "<tr>";
            echo "<td>" . $row['CONSTRAINT_NAME'] . "</td>";
            echo "<td>" . $row['TABLE_NAME'] . "</td>";
            echo "<td>" . $row['COLUMN_NAME'] . "</td>";
            echo "<td>" . $row['REFERENCED_TABLE_NAME'] . "</td>";
            echo "<td>" . $row['REFERENCED_COLUMN_NAME'] . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    } else {
        echo "<p>No foreign key constraints found for these tables.</p>";
    }
} else {
    echo "Error checking foreign keys: " . mysqli_error($link);
}

// Check table collation and character set
echo "<h3>Table Collation and Character Set:</h3>";
$tables = ['users', 'memberships'];
foreach ($tables as $table) {
    $sql_check_collation = "SHOW TABLE STATUS LIKE '$table'";
    $result_collation = mysqli_query($link, $sql_check_collation);
    if ($result_collation && mysqli_num_rows($result_collation) > 0) {
        $row = mysqli_fetch_assoc($result_collation);
        echo "<p><strong>$table:</strong></p>";
        echo "<ul>";
        echo "<li>Collation: " . $row['Collation'] . "</li>";
        echo "<li>Engine: " . $row['Engine'] . "</li>";
        echo "</ul>";
    }
}

mysqli_close($link);
?>
