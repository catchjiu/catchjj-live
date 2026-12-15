<?php
// Script to assign default academy to users without academy_id
// This will fix the issue where competition entries get NULL academy_id

require_once "db_config.php";

$user_id = $_GET['user_id'] ?? null;
$default_academy_id = 1; // Default to "Catch Jiu Jitsu - Tainan"

echo "<h2>Assign Default Academy to Users</h2>";

if ($user_id) {
    // Assign academy to specific user
    echo "<p>Assigning academy to User ID: $user_id</p>";
    
    $update_sql = "UPDATE users SET academy_id = ? WHERE id = ? AND (academy_id IS NULL OR academy_id = 0)";
    $update_stmt = mysqli_prepare($link, $update_sql);
    mysqli_stmt_bind_param($update_stmt, "ii", $default_academy_id, $user_id);
    
    if (mysqli_stmt_execute($update_stmt)) {
        $affected_rows = mysqli_stmt_affected_rows($update_stmt);
        if ($affected_rows > 0) {
            echo "<p style='color: green;'>✓ Successfully assigned academy ID $default_academy_id to user $user_id</p>";
        } else {
            echo "<p style='color: orange;'>- User $user_id already has an academy assigned or doesn't exist</p>";
        }
    } else {
        echo "<p style='color: red;'>✗ Error updating user: " . mysqli_error($link) . "</p>";
    }
    mysqli_stmt_close($update_stmt);
    
    echo "<hr>";
}

// Show all users without academy_id
echo "<h3>Users Without Academy Assignment:</h3>";
$users_sql = "SELECT id, first_name, last_name, email, role, created_at FROM users WHERE academy_id IS NULL OR academy_id = 0 ORDER BY created_at DESC";
$users_result = mysqli_query($link, $users_sql);

if ($users_result && mysqli_num_rows($users_result) > 0) {
    echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
    echo "<tr><th>ID</th><th>Name</th><th>Email</th><th>Role</th><th>Created</th><th>Action</th></tr>";
    
    while ($user = mysqli_fetch_assoc($users_result)) {
        echo "<tr>";
        echo "<td>" . $user['id'] . "</td>";
        echo "<td>" . htmlspecialchars($user['first_name'] . ' ' . $user['last_name']) . "</td>";
        echo "<td>" . htmlspecialchars($user['email']) . "</td>";
        echo "<td>" . htmlspecialchars($user['role']) . "</td>";
        echo "<td>" . $user['created_at'] . "</td>";
        echo "<td><a href='?user_id=" . $user['id'] . "'>Assign Academy</a></td>";
        echo "</tr>";
    }
    echo "</table>";
    
    echo "<hr>";
    echo "<h3>Bulk Actions:</h3>";
    echo "<p><a href='?bulk_assign=1'>Assign Default Academy to ALL Users Without Academy</a></p>";
    
} else {
    echo "<p style='color: green;'>✓ All users have academy assignments!</p>";
}

// Handle bulk assignment
if (isset($_GET['bulk_assign'])) {
    echo "<h3>Bulk Academy Assignment:</h3>";
    
    $bulk_sql = "UPDATE users SET academy_id = ? WHERE academy_id IS NULL OR academy_id = 0";
    $bulk_stmt = mysqli_prepare($link, $bulk_sql);
    mysqli_stmt_bind_param($bulk_stmt, "i", $default_academy_id);
    
    if (mysqli_stmt_execute($bulk_stmt)) {
        $affected_rows = mysqli_stmt_affected_rows($bulk_stmt);
        echo "<p style='color: green;'>✓ Successfully assigned academy ID $default_academy_id to $affected_rows users</p>";
    } else {
        echo "<p style='color: red;'>✗ Error in bulk update: " . mysqli_error($link) . "</p>";
    }
    mysqli_stmt_close($bulk_stmt);
    
    echo "<hr>";
}

// Show available academies
echo "<h3>Available Academies:</h3>";
$academies_sql = "SELECT id, name, is_active FROM academies ORDER BY name";
$academies_result = mysqli_query($link, $academies_sql);

if ($academies_result && mysqli_num_rows($academies_result) > 0) {
    echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
    echo "<tr><th>ID</th><th>Name</th><th>Active</th></tr>";
    
    while ($academy = mysqli_fetch_assoc($academies_result)) {
        $active_status = $academy['is_active'] ? 'Yes' : 'No';
        $row_style = $academy['id'] == $default_academy_id ? 'background-color: #e6ffe6;' : '';
        echo "<tr style='$row_style'>";
        echo "<td>" . $academy['id'] . "</td>";
        echo "<td>" . htmlspecialchars($academy['name']) . "</td>";
        echo "<td>" . $active_status . "</td>";
        echo "</tr>";
    }
    echo "</table>";
    
    echo "<p><strong>Default Academy:</strong> ID $default_academy_id (Catch Jiu Jitsu - Tainan)</p>";
} else {
    echo "<p style='color: red;'>✗ No academies found in database</p>";
}

// Show statistics
echo "<hr>";
echo "<h3>Statistics:</h3>";

$stats_sql = "SELECT 
    COUNT(*) as total_users,
    COUNT(CASE WHEN academy_id IS NOT NULL AND academy_id != 0 THEN 1 END) as users_with_academy,
    COUNT(CASE WHEN academy_id IS NULL OR academy_id = 0 THEN 1 END) as users_without_academy
FROM users";
$stats_result = mysqli_query($link, $stats_sql);
$stats = mysqli_fetch_assoc($stats_result);

echo "<p>Total Users: " . $stats['total_users'] . "</p>";
echo "<p>Users with Academy: " . $stats['users_with_academy'] . "</p>";
echo "<p>Users without Academy: " . $stats['users_without_academy'] . "</p>";

mysqli_close($link);
?>

<hr>
<h3>Manual Academy Assignment:</h3>
<form method="GET">
    <label for="user_id">User ID:</label>
    <input type="number" id="user_id" name="user_id" required>
    <button type="submit">Assign Default Academy</button>
</form>
