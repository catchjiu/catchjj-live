<?php
require_once '../db_config.php';

echo "<h2>Fix Academy References in Users Table</h2>";

if (!$link) {
    echo "<p style='color: red;'>Database connection failed</p>";
    exit;
}

echo "<p style='color: green;'>✓ Database connection successful</p>";

// First, let's see what's currently in the users table
echo "<h3>Current Academy References in Users Table</h3>";

$result = mysqli_query($link, "SELECT DISTINCT acadamy FROM users WHERE acadamy IS NOT NULL ORDER BY acadamy LIMIT 20");
if ($result) {
    echo "<p><strong>Current acadamy values in users table:</strong></p>";
    echo "<ul>";
    while ($row = mysqli_fetch_assoc($result)) {
        echo "<li>" . $row['acadamy'] . "</li>";
    }
    echo "</ul>";
} else {
    echo "<p style='color: red;'>Failed to get acadamy values: " . mysqli_error($link) . "</p>";
}

// Check how many users have academy names instead of IDs
echo "<h3>Users with Academy Names Instead of IDs</h3>";

$result = mysqli_query($link, "SELECT COUNT(*) as count FROM users WHERE acadamy NOT REGEXP '^[0-9]+$' AND acadamy IS NOT NULL");
if ($result) {
    $count = mysqli_fetch_assoc($result)['count'];
    echo "<p><strong>Users with academy names instead of IDs:</strong> $count</p>";
    
    if ($count > 0) {
        echo "<p><strong>Sample users with academy names:</strong></p>";
        $result2 = mysqli_query($link, "SELECT id, username, first_name, last_name, acadamy FROM users WHERE acadamy NOT REGEXP '^[0-9]+$' AND acadamy IS NOT NULL LIMIT 10");
        if ($result2) {
            echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
            echo "<tr><th>ID</th><th>Username</th><th>Name</th><th>Current Academy Reference</th></tr>";
            while ($row = mysqli_fetch_assoc($result2)) {
                echo "<tr>";
                echo "<td>" . $row['id'] . "</td>";
                echo "<td>" . $row['username'] . "</td>";
                echo "<td>" . $row['first_name'] . ' ' . $row['last_name'] . "</td>";
                echo "<td>" . $row['acadamy'] . "</td>";
                echo "</tr>";
            }
            echo "</table>";
        }
    }
} else {
    echo "<p style='color: red;'>Failed to count users with academy names: " . mysqli_error($link) . "</p>";
}

// Now let's fix the references
echo "<h3>Fixing Academy References</h3>";

// Update users with "Catch Jiu Jitsu - Tainan" to use Academy ID 2
echo "<p>Updating users with 'Catch Jiu Jitsu - Tainan' to use Academy ID 2...</p>";

$sql = "UPDATE users SET acadamy = '2' WHERE acadamy = 'Catch Jiu Jitsu - Tainan'";
$result = mysqli_query($link, $sql);

if ($result) {
    $affected = mysqli_affected_rows($link);
    echo "<p style='color: green;'>✓ Updated $affected users to use Academy ID 2</p>";
} else {
    echo "<p style='color: red;'>✗ Failed to update users: " . mysqli_error($link) . "</p>";
}

// Update users with "Catch Jiu Jitsu" to use Academy ID 1
echo "<p>Updating users with 'Catch Jiu Jitsu' to use Academy ID 1...</p>";

$sql = "UPDATE users SET acadamy = '1' WHERE acadamy = 'Catch Jiu Jitsu'";
$result = mysqli_query($link, $sql);

if ($result) {
    $affected = mysqli_affected_rows($link);
    echo "<p style='color: green;'>✓ Updated $affected users to use Academy ID 1</p>";
} else {
    echo "<p style='color: red;'>✗ Failed to update users: " . mysqli_error($link) . "</p>";
}

// Update other academy names to their IDs
$academy_mappings = [
    'Northside BJJ' => '3',
    'Ninja Brother BJJ' => '4',
    'Tornado BJJ' => '5',
    'Taiwan BJJ - Linkou' => '6',
    'Taiwan BJJ - Taipei' => '7',
    'Taiwan BJJ - Zhongzheng' => '8',
    'The Bears Den' => '9'
];

foreach ($academy_mappings as $name => $id) {
    echo "<p>Updating users with '$name' to use Academy ID $id...</p>";
    
    $sql = "UPDATE users SET academy_id = '$id' WHERE academy_id = '$name'";
    $result = mysqli_query($link, $sql);
    
    if ($result) {
        $affected = mysqli_affected_rows($link);
        if ($affected > 0) {
            echo "<p style='color: green;'>✓ Updated $affected users to use Academy ID $id</p>";
        } else {
            echo "<p style='color: blue;'>- No users found with '$name'</p>";
        }
    } else {
        echo "<p style='color: red;'>✗ Failed to update users with '$name': " . mysqli_error($link) . "</p>";
    }
}

// Verify the fix
echo "<h3>Verification</h3>";

$result = mysqli_query($link, "SELECT COUNT(*) as count FROM users WHERE academy_id = '2'");
if ($result) {
    $count = mysqli_fetch_assoc($result)['count'];
    echo "<p style='color: green;'>✓ Users in Academy ID 2: $count</p>";
} else {
    echo "<p style='color: red;'>✗ Failed to verify Academy ID 2 users: " . mysqli_error($link) . "</p>";
}

$result = mysqli_query($link, "SELECT COUNT(*) as count FROM users WHERE academy_id NOT REGEXP '^[0-9]+$' AND academy_id IS NOT NULL");
if ($result) {
    $count = mysqli_fetch_assoc($result)['count'];
    if ($count == 0) {
        echo "<p style='color: green;'>✓ All academy references are now numeric IDs</p>";
    } else {
        echo "<p style='color: orange;'>⚠ Still $count users with non-numeric academy references</p>";
    }
} else {
    echo "<p style='color: red;'>✗ Failed to verify fix: " . mysqli_error($link) . "</p>";
}

echo "<hr>";
echo "<p><strong>Academy reference fix completed!</strong></p>";
echo "<p>Now your coach dashboard should be able to find athletes in Academy ID 2.</p>";

mysqli_close($link);
echo "<p><a href='coach_dashboard.php'>Test Coach Dashboard</a></p>";
echo "<p><a href='correct_test.php'>Verify Data Fix</a></p>";
?>
