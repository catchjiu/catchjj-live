<?php
require_once '../db_config.php';

echo "<h2>Setting up sample coach-athlete data</h2>";

if (!$link) {
    echo "<p style='color: red;'>Database connection failed</p>";
    exit;
}

echo "<p style='color: green;'>Database connected successfully</p>";

// Check if we have coaches
$result = mysqli_query($link, "SELECT id, full_name, academy_id FROM comp_coaches WHERE status = 'active' LIMIT 1");
if (!$result || mysqli_num_rows($result) == 0) {
    echo "<p style='color: red;'>No active coaches found. Please create a coach account first.</p>";
    exit;
}

$coach = mysqli_fetch_assoc($result);
$coach_id = $coach['id'];
$academy_id = $coach['academy_id'];

echo "<p>Using coach: " . $coach['full_name'] . " (ID: $coach_id)</p>";
echo "<p>Academy ID: " . ($academy_id ?: 'None') . "</p>";

// Check if we have users who could be athletes
$result = mysqli_query($link, "SELECT id, first_name, last_name, email, role FROM users WHERE role IN ('competitor', 'member') AND academy_id = ? LIMIT 10", $academy_id);
if (!$result || mysqli_num_rows($result) == 0) {
    echo "<p style='color: red;'>No users found in this academy who could be athletes.</p>";
    exit;
}

$users = [];
while ($row = mysqli_fetch_assoc($result)) {
    $users[] = $row;
}

echo "<p>Found " . count($users) . " potential athletes</p>";

// Check existing coach-athlete relationships
$result = mysqli_query($link, "SELECT COUNT(*) as count FROM comp_coach_athletes WHERE coach_id = ?", $coach_id);
$existing_count = mysqli_fetch_assoc($result)['count'];

echo "<p>Existing coach-athlete relationships: $existing_count</p>";

// Add sample relationships if none exist
if ($existing_count == 0) {
    echo "<p>Adding sample coach-athlete relationships...</p>";
    
    $added = 0;
    foreach ($users as $user) {
        // Check if relationship already exists
        $stmt = mysqli_prepare($link, "SELECT id FROM comp_coach_athletes WHERE coach_id = ? AND user_id = ?");
        mysqli_stmt_bind_param($stmt, "ii", $coach_id, $user['id']);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        
        if (mysqli_num_rows($result) == 0) {
            // Add relationship
            $stmt = mysqli_prepare($link, "INSERT INTO comp_coach_athletes (coach_id, user_id, notes, status) VALUES (?, ?, ?, 'active')");
            $notes = "Sample assignment for testing";
            mysqli_stmt_bind_param($stmt, "iis", $coach_id, $user['id'], $notes);
            
            if (mysqli_stmt_execute($stmt)) {
                $added++;
                echo "<p style='color: green;'>✓ Added " . $user['first_name'] . " " . $user['last_name'] . " to coach</p>";
            } else {
                echo "<p style='color: red;'>✗ Failed to add " . $user['first_name'] . " " . $user['last_name'] . ": " . mysqli_error($link) . "</p>";
            }
        } else {
            echo "<p style='color: blue;'>- " . $user['first_name'] . " " . $user['last_name'] . " already assigned</p>";
        }
    }
    
    echo "<p style='color: green;'>Added $added new coach-athlete relationships</p>";
} else {
    echo "<p style='color: blue;'>Coach-athlete relationships already exist</p>";
}

// Show final count
$result = mysqli_query($link, "SELECT COUNT(*) as count FROM comp_coach_athletes WHERE coach_id = ?", $coach_id);
$final_count = mysqli_fetch_assoc($result)['count'];

echo "<p><strong>Final count: $final_count athletes assigned to coach</strong></p>";

// Show the relationships
echo "<h3>Current Coach-Athlete Relationships:</h3>";
$result = mysqli_query($link, "
    SELECT cca.id, cca.user_id, cca.status, cca.assigned_date, cca.notes,
           u.first_name, u.last_name, u.email, u.role
    FROM comp_coach_athletes cca
    LEFT JOIN users u ON cca.user_id = u.id
    WHERE cca.coach_id = ?
    ORDER BY cca.assigned_date DESC
", $coach_id);

if ($result && mysqli_num_rows($result) > 0) {
    echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
    echo "<tr><th>ID</th><th>Athlete Name</th><th>Email</th><th>Role</th><th>Status</th><th>Assigned Date</th><th>Notes</th></tr>";
    
    while ($row = mysqli_fetch_assoc($result)) {
        echo "<tr>";
        echo "<td>" . $row['id'] . "</td>";
        echo "<td>" . $row['first_name'] . " " . $row['last_name'] . "</td>";
        echo "<td>" . $row['email'] . "</td>";
        echo "<td>" . $row['role'] . "</td>";
        echo "<td>" . $row['status'] . "</td>";
        echo "<td>" . $row['assigned_date'] . "</td>";
        echo "<td>" . $row['notes'] . "</td>";
        echo "</tr>";
    }
    
    echo "</table>";
} else {
    echo "<p style='color: red;'>No relationships found</p>";
}

mysqli_close($link);
echo "<p><a href='coach_dashboard.php'>Return to Coach Dashboard</a></p>";
?>
