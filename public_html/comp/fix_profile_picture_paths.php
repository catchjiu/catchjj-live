<?php
// Script to fix profile picture paths in the database
// This script should be run once to fix any existing profile picture URLs

require_once "../db_config.php";

echo "<h2>Fixing Profile Picture Paths</h2>";

// Find all users with profile pictures that start with ../
$sql = "SELECT id, profile_picture_url FROM users WHERE profile_picture_url LIKE '../%'";
$result = mysqli_query($link, $sql);

if (!$result) {
    echo "Error querying database: " . mysqli_error($link);
    exit;
}

$fixed_count = 0;
$total_count = mysqli_num_rows($result);

echo "<p>Found $total_count users with incorrect profile picture paths.</p>";

while ($row = mysqli_fetch_assoc($result)) {
    $user_id = $row['id'];
    $old_path = $row['profile_picture_url'];
    
    // Remove ../ prefix and ensure it starts with uploads/
    $new_path = $old_path;
    if (strpos($new_path, '../') === 0) {
        $new_path = substr($new_path, 3);
    }
    
    // If it doesn't start with uploads/, assume it should be in profile_pictures
    if (strpos($new_path, 'uploads/') !== 0) {
        $new_path = 'uploads/profile_pictures/' . basename($new_path);
    }
    
    if ($old_path !== $new_path) {
        $update_sql = "UPDATE users SET profile_picture_url = ? WHERE id = ?";
        $stmt = mysqli_prepare($link, $update_sql);
        mysqli_stmt_bind_param($stmt, "si", $new_path, $user_id);
        
        if (mysqli_stmt_execute($stmt)) {
            echo "<p>✓ Fixed user $user_id: '$old_path' → '$new_path'</p>";
            $fixed_count++;
        } else {
            echo "<p>✗ Error updating user $user_id: " . mysqli_error($link) . "</p>";
        }
        mysqli_stmt_close($stmt);
    } else {
        echo "<p>- User $user_id: Path already correct ($old_path)</p>";
    }
}

echo "<h3>Summary</h3>";
echo "<p>Total users processed: $total_count</p>";
echo "<p>Paths fixed: $fixed_count</p>";

if ($fixed_count > 0) {
    echo "<p><strong>Profile picture paths have been fixed!</strong></p>";
} else {
    echo "<p>No profile picture paths needed fixing.</p>";
}

mysqli_close($link);
?>
