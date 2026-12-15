<?php
// Enable error display for debugging
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require_once __DIR__ . "/../db_config.php";

echo "<h2>Verifying Migration to Active Memberships</h2>";

// Check counts from different approaches
echo "<h3>Member Counts:</h3>";

// 1. Total users
$total_users = mysqli_fetch_assoc(mysqli_query($link, "SELECT COUNT(*) as count FROM users WHERE role IN ('member', 'coach')"))['count'];
echo "<p><strong>Total users (member/coach):</strong> $total_users</p>";

// 2. Count from active_memberships table
$active_memberships_count = mysqli_fetch_assoc(mysqli_query($link, "SELECT COUNT(*) as count FROM active_memberships"))['count'];
echo "<p><strong>Active memberships:</strong> $active_memberships_count</p>";

// 3. Count from membership_history table
$history_count = mysqli_fetch_assoc(mysqli_query($link, "SELECT COUNT(*) as count FROM membership_history"))['count'];
echo "<p><strong>Total membership history records:</strong> $history_count</p>";

// 4. Count from the new payment management query (using active_memberships)
$new_query_count = mysqli_fetch_assoc(mysqli_query($link, "
    SELECT COUNT(DISTINCT u.id) as count 
    FROM users u 
    LEFT JOIN active_memberships m ON u.id = m.user_id
    WHERE u.role IN ('member', 'coach')
"))['count'];
echo "<p><strong>New query count (using active_memberships):</strong> $new_query_count</p>";

// 5. Count from old approach (for comparison)
$old_query_count = mysqli_fetch_assoc(mysqli_query($link, "
    SELECT COUNT(*) as count 
    FROM users u 
    LEFT JOIN membership_history m ON u.id = m.user_id
    WHERE u.role IN ('member', 'coach')
"))['count'];
echo "<p><strong>Old query count (using membership_history):</strong> $old_query_count</p>";

// Check for any users with multiple active memberships (should be 0)
$multiple_active = mysqli_fetch_assoc(mysqli_query($link, "
    SELECT COUNT(*) as count 
    FROM (
        SELECT user_id, COUNT(*) as membership_count 
        FROM active_memberships 
        GROUP BY user_id 
        HAVING membership_count > 1
    ) as duplicates
"))['count'];
echo "<p><strong>Users with multiple active memberships:</strong> $multiple_active (should be 0)</p>";

// Check for any orphaned records
$orphaned_users = mysqli_fetch_assoc(mysqli_query($link, "
    SELECT COUNT(*) as count 
    FROM users u 
    LEFT JOIN active_memberships m ON u.id = m.user_id
    WHERE u.role IN ('member', 'coach') AND m.id IS NULL
"))['count'];
echo "<p><strong>Users without active memberships:</strong> $orphaned_users</p>";

// Show sample of active memberships
echo "<h3>Sample Active Memberships:</h3>";
$sample = mysqli_query($link, "
    SELECT u.first_name, u.last_name, m.membership_type, m.end_date, m.payment_status
    FROM active_memberships m
    JOIN users u ON m.user_id = u.id
    LIMIT 10
");

if (mysqli_num_rows($sample) > 0) {
    echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
    echo "<tr><th>Name</th><th>Membership</th><th>End Date</th><th>Status</th></tr>";
    while ($row = mysqli_fetch_assoc($sample)) {
        echo "<tr>";
        echo "<td>" . $row['first_name'] . " " . $row['last_name'] . "</td>";
        echo "<td>" . $row['membership_type'] . "</td>";
        echo "<td>" . $row['end_date'] . "</td>";
        echo "<td>" . $row['payment_status'] . "</td>";
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "<p>No active memberships found.</p>";
}

mysqli_close($link);

echo "<h3>Migration Status:</h3>";
if ($new_query_count == $total_users && $multiple_active == 0) {
    echo "<p style='color: green; font-weight: bold;'>✅ Migration successful! Duplicate issue resolved.</p>";
} else {
    echo "<p style='color: orange; font-weight: bold;'>⚠️ Migration may need attention. Check the counts above.</p>";
}
?>
