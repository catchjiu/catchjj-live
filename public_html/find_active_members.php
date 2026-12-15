<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once 'db_config.php';

echo "<h2>Finding Users with Active Memberships</h2>";

try {
    if (!$link) {
        throw new Exception('Database connection not available');
    }
    
    // Find users with active memberships
    echo "<h3>Users with Active Memberships:</h3>";
    $query = "
        SELECT 
            u.id as user_id,
            u.first_name,
            u.last_name,
            u.role,
            m.id as membership_id,
            m.status,
            m.start_date,
            m.end_date
        FROM users u
        INNER JOIN active_memberships m ON u.id = m.user_id
        WHERE m.status = 'active'
        ORDER BY u.first_name, u.last_name
    ";
    
    $result = mysqli_query($link, $query);
    if ($result) {
        $count = mysqli_num_rows($result);
        echo "Found $count users with active memberships<br><br>";
        
        if ($count > 0) {
            echo "<table border='1'>";
            echo "<tr><th>User ID</th><th>Name</th><th>Role</th><th>Membership ID</th><th>Status</th><th>Start</th><th>End</th></tr>";
            while ($row = mysqli_fetch_assoc($result)) {
                echo "<tr>";
                echo "<td>{$row['user_id']}</td>";
                echo "<td>{$row['first_name']} {$row['last_name']}</td>";
                echo "<td>{$row['role']}</td>";
                echo "<td>{$row['membership_id']}</td>";
                echo "<td>{$row['status']}</td>";
                echo "<td>{$row['start_date']}</td>";
                echo "<td>{$row['end_date']}</td>";
                echo "</tr>";
            }
            echo "</table>";
        }
    } else {
        echo "Error: " . mysqli_error($link) . "<br>";
    }
    
    // Check the first few users in the main query to see their IDs
    echo "<br><h3>First 10 Users in Main Query:</h3>";
    $query = "
        SELECT 
            u.id as user_id,
            u.first_name,
            u.last_name,
            u.role
        FROM users u
        WHERE u.role IN ('member', 'student', 'adult', 'child', 'coach', 'admin')
        ORDER BY u.first_name, u.last_name
        LIMIT 10
    ";
    
    $result = mysqli_query($link, $query);
    if ($result) {
        echo "<table border='1'>";
        echo "<tr><th>User ID</th><th>Name</th><th>Role</th></tr>";
        while ($row = mysqli_fetch_assoc($result)) {
            echo "<tr>";
            echo "<td>{$row['user_id']}</td>";
            echo "<td>{$row['first_name']} {$row['last_name']}</td>";
            echo "<td>{$row['role']}</td>";
            echo "</tr>";
        }
        echo "</table>";
    }
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>
