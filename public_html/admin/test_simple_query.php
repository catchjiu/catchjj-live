<?php
// Simple Query Test - Debug step by step
require_once "../db_config.php";
session_start();
require_once "admin_auth.php";
requireAdminAccess(["admin"]);

echo "<h1>Simple Query Test</h1>";

// Test 1: Basic users count
$basic_count = mysqli_fetch_assoc(mysqli_query($link, "SELECT COUNT(*) as count FROM users WHERE role IN ('member', 'coach')"))['count'];
echo "<p><strong>1. Basic users count:</strong> {$basic_count}</p>";

// Test 2: Users with memberships
$with_memberships = mysqli_fetch_assoc(mysqli_query($link, "SELECT COUNT(DISTINCT u.id) as count FROM users u INNER JOIN active_memberships m ON u.id = m.user_id WHERE u.role IN ('member', 'coach')"))['count'];
echo "<p><strong>2. Users with memberships:</strong> {$with_memberships}</p>";

// Test 3: Users without memberships
$without_memberships = mysqli_fetch_assoc(mysqli_query($link, "SELECT COUNT(*) as count FROM users u LEFT JOIN active_memberships m ON u.id = m.user_id WHERE u.role IN ('member', 'coach') AND m.id IS NULL"))['count'];
echo "<p><strong>3. Users without memberships:</strong> {$without_memberships}</p>";

// Test 4: Total from LEFT JOIN (this should equal basic count)
$left_join_count = mysqli_fetch_assoc(mysqli_query($link, "SELECT COUNT(*) as count FROM users u LEFT JOIN active_memberships m ON u.id = m.user_id WHERE u.role IN ('member', 'coach')"))['count'];
echo "<p><strong>4. LEFT JOIN count (should equal basic count):</strong> {$left_join_count}</p>";

if ($left_join_count != $basic_count) {
    echo "<p style='color: red;'><strong>❌ PROBLEM: LEFT JOIN is creating duplicates!</strong></p>";
    echo "<p>Difference: {$left_join_count} - {$basic_count} = " . ($left_join_count - $basic_count) . " extra rows</p>";
} else {
    echo "<p style='color: green;'><strong>✅ LEFT JOIN is working correctly</strong></p>";
}

// Test 5: Check for users with multiple memberships
echo "<h3>5. Users with Multiple Memberships:</h3>";
$multiple_memberships = mysqli_query($link, "
    SELECT u.id, u.first_name, u.last_name, COUNT(m.id) as membership_count
    FROM users u 
    LEFT JOIN active_memberships m ON u.id = m.user_id 
    WHERE u.role IN ('member', 'coach')
    GROUP BY u.id 
    HAVING COUNT(m.id) > 1
    ORDER BY membership_count DESC
");

if (mysqli_num_rows($multiple_memberships) > 0) {
    echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
    echo "<tr><th>ID</th><th>Name</th><th>Membership Count</th></tr>";
    while ($row = mysqli_fetch_assoc($multiple_memberships)) {
        echo "<tr>";
        echo "<td>{$row['id']}</td>";
        echo "<td>{$row['first_name']} {$row['last_name']}</td>";
        echo "<td>{$row['membership_count']}</td>";
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "<p><strong>No users with multiple memberships found</strong></p>";
}

// Test 6: Try the exact query from payment_management.php
echo "<h3>6. Testing Payment Management Query:</h3>";
$payment_query = "SELECT 
    u.id, 
    u.first_name, 
    u.last_name, 
    u.email, 
    u.role,
    m.membership_type, 
    m.end_date, 
    COALESCE(m.payment_status, 'pending') as payment_status
FROM users u 
LEFT JOIN (
    SELECT DISTINCT user_id, membership_type, end_date, payment_status, 
           payment_amount, last_payment_date, payment_due_date, id
    FROM active_memberships m1
    WHERE (user_id, end_date) IN (
        SELECT user_id, MAX(end_date)
        FROM active_memberships
        GROUP BY user_id
    )
) m ON u.id = m.user_id
WHERE u.role IN ('member', 'coach')
GROUP BY u.id 
ORDER BY u.last_name, u.first_name";

$payment_result = mysqli_query($link, $payment_query);
if ($payment_result) {
    $payment_count = mysqli_num_rows($payment_result);
    echo "<p><strong>Payment query result count:</strong> {$payment_count}</p>";
    
    if ($payment_count == $basic_count) {
        echo "<p style='color: green;'><strong>✅ Payment query is working correctly!</strong></p>";
    } else {
        echo "<p style='color: red;'><strong>❌ Payment query still has issues</strong></p>";
        echo "<p>Expected: {$basic_count}, Got: {$payment_count}</p>";
    }
} else {
    echo "<p style='color: red;'><strong>❌ Payment query failed:</strong> " . mysqli_error($link) . "</p>";
}

// Test 7: Show first few results from payment query
if (isset($payment_result) && $payment_result) {
    echo "<h3>7. First 10 Results from Payment Query:</h3>";
    echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
    echo "<tr><th>ID</th><th>Name</th><th>Email</th><th>Role</th><th>Membership</th><th>End Date</th><th>Payment Status</th></tr>";
    
    $counter = 0;
    mysqli_data_seek($payment_result, 0);
    while ($row = mysqli_fetch_assoc($payment_result) && $counter < 10) {
        echo "<tr>";
        echo "<td>{$row['id']}</td>";
        echo "<td>{$row['first_name']} {$row['last_name']}</td>";
        echo "<td>{$row['email']}</td>";
        echo "<td>{$row['role']}</td>";
        echo "<td>{$row['membership_type'] ?? 'N/A'}</td>";
        echo "<td>{$row['end_date'] ?? 'N/A'}</td>";
        echo "<td>{$row['payment_status']}</td>";
        echo "</tr>";
        $counter++;
    }
    echo "</table>";
}

mysqli_close($link);
?>
