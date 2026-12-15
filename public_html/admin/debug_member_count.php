<?php
// Debug Member Count - Check for duplicates and actual member count
require_once "../db_config.php";
session_start();
require_once "admin_auth.php";
requireAdminAccess(["admin"]);

echo "<h1>Debug Member Count</h1>";

// Check total users
$total_users = mysqli_fetch_assoc(mysqli_query($link, "SELECT COUNT(*) as count FROM users WHERE role IN ('member', 'coach')"))['count'];
echo "<p><strong>Total users (member/coach):</strong> {$total_users}</p>";

// Check for duplicate users
$duplicate_check = mysqli_query($link, "
    SELECT first_name, last_name, email, COUNT(*) as count 
    FROM users 
    WHERE role IN ('member', 'coach') 
    GROUP BY first_name, last_name, email 
    HAVING COUNT(*) > 1
");

if (mysqli_num_rows($duplicate_check) > 0) {
    echo "<h3>Duplicate Users Found:</h3>";
    while ($row = mysqli_fetch_assoc($duplicate_check)) {
        echo "<p>Name: {$row['first_name']} {$row['last_name']}, Email: {$row['email']}, Count: {$row['count']}</p>";
    }
} else {
    echo "<p><strong>No duplicate users found</strong></p>";
}

// Check memberships table
$total_memberships = mysqli_fetch_assoc(mysqli_query($link, "SELECT COUNT(*) as count FROM active_memberships"))['count'];
echo "<p><strong>Total memberships:</strong> {$total_memberships}</p>";

// Check for users with multiple memberships
$multiple_memberships = mysqli_query($link, "
    SELECT user_id, COUNT(*) as count 
    FROM active_memberships 
    GROUP BY user_id 
    HAVING COUNT(*) > 1
");

if (mysqli_num_rows($multiple_memberships) > 0) {
    echo "<h3>Users with Multiple Memberships:</h3>";
    while ($row = mysqli_fetch_assoc($multiple_memberships)) {
        $user_info = mysqli_fetch_assoc(mysqli_query($link, "SELECT first_name, last_name FROM users WHERE id = {$row['user_id']}"));
        echo "<p>User: {$user_info['first_name']} {$user_info['last_name']}, Memberships: {$row['count']}</p>";
    }
} else {
    echo "<p><strong>No users with multiple memberships found</strong></p>";
}

// Test the new query
echo "<h3>Testing New Query:</h3>";
$test_sql = "SELECT DISTINCT
    u.id, 
    u.first_name, 
    u.last_name, 
    u.email, 
    u.role,
    m.membership_type, 
    m.end_date, 
    m.payment_status
FROM users u 
LEFT JOIN (
    SELECT m1.* 
    FROM active_memberships m1 
    INNER JOIN (
        SELECT user_id, MAX(end_date) as max_end_date 
        FROM active_memberships 
        GROUP BY user_id
    ) m2 ON m1.user_id = m2.user_id AND m1.end_date = m2.max_end_date
) m ON u.id = m.user_id
WHERE u.role IN ('member', 'coach')
ORDER BY u.last_name, u.first_name";

$test_result = mysqli_query($link, $test_sql);
$test_count = mysqli_num_rows($test_result);

echo "<p><strong>New query result count:</strong> {$test_count}</p>";

// Show first few results
echo "<h3>First 10 Results:</h3>";
echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
echo "<tr><th>ID</th><th>Name</th><th>Email</th><th>Role</th><th>Membership</th><th>End Date</th><th>Payment Status</th></tr>";

$counter = 0;
mysqli_data_seek($test_result, 0);
while ($row = mysqli_fetch_assoc($test_result) && $counter < 10) {
    echo "<tr>";
    echo "<td>{$row['id']}</td>";
    echo "<td>{$row['first_name']} {$row['last_name']}</td>";
    echo "<td>{$row['email']}</td>";
    echo "<td>{$row['role']}</td>";
    echo "<td>{$row['membership_type'] ?? 'N/A'}</td>";
    echo "<td>{$row['end_date'] ?? 'N/A'}</td>";
    echo "<td>{$row['payment_status'] ?? 'N/A'}</td>";
    echo "</tr>";
    $counter++;
}
echo "</table>";

// Check if payment fields exist
echo "<h3>Database Structure Check:</h3>";
$payment_fields_check = mysqli_query($link, "SHOW COLUMNS FROM active_memberships LIKE 'payment_status'");
if (mysqli_num_rows($payment_fields_check) > 0) {
    echo "<p><strong>✅ payment_status field exists in active_memberships table</strong></p>";
} else {
    echo "<p><strong>❌ payment_status field missing from active_memberships table</strong></p>";
}

$user_payment_check = mysqli_query($link, "SHOW COLUMNS FROM users LIKE 'payment_status'");
if (mysqli_num_rows($user_payment_check) > 0) {
    echo "<p><strong>✅ payment_status field exists in users table</strong></p>";
} else {
    echo "<p><strong>❌ payment_status field missing from users table</strong></p>";
}

mysqli_close($link);
?>
