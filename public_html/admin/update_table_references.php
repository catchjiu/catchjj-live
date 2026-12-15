<?php
// Enable error display for debugging
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require_once __DIR__ . "/../db_config.php";

echo "<h2>Updating Table References from 'memberships' to 'active_memberships'</h2>";

// List of files to update with their specific changes
$files_to_update = [
    // Core functionality files
    'dashboard.php' => [
        'memberships m WHERE m.user_id = ? AND m.end_date = (SELECT MAX(end_date) FROM memberships WHERE user_id = ?)' => 'active_memberships m WHERE m.user_id = ?',
        'UPDATE memberships SET class_credits = class_credits - 1 WHERE user_id = ? AND end_date = ?' => 'UPDATE active_memberships SET class_credits = class_credits - 1 WHERE user_id = ?',
        'SELECT MAX(end_date) as latest_end_date FROM memberships WHERE user_id = ?' => 'SELECT end_date as latest_end_date FROM active_memberships WHERE user_id = ?',
        'UPDATE memberships SET payment_status = \'paid\', last_payment_date = NOW() WHERE user_id = ? AND end_date = ?' => 'UPDATE active_memberships SET payment_status = \'paid\', last_payment_date = NOW() WHERE user_id = ?',
        'LEFT JOIN memberships m ON u.id = m.user_id AND m.end_date = (SELECT MAX(end_date) FROM memberships WHERE user_id = u.id)' => 'LEFT JOIN active_memberships m ON u.id = m.user_id',
        'FROM memberships m WHERE m.user_id = ? ORDER BY m.end_date DESC' => 'FROM active_memberships m WHERE m.user_id = ?',
        'LEFT JOIN memberships m ON ph.membership_id = m.id' => 'LEFT JOIN active_memberships m ON ph.membership_id = m.id'
    ],
    
    // Admin files
    'admin/edit_member.php' => [
        'LEFT JOIN memberships m ON u.id = m.user_id AND m.end_date = (SELECT MAX(end_date) FROM memberships WHERE user_id = u.id)' => 'LEFT JOIN active_memberships m ON u.id = m.user_id'
    ],
    
    'admin/edit_member1.php' => [
        'LEFT JOIN memberships m ON u.id = m.user_id' => 'LEFT JOIN active_memberships m ON u.id = m.user_id',
        'AND m.end_date = (SELECT MAX(end_date) FROM memberships WHERE user_id = u.id)' => ''
    ],
    
    'admin/ajax_handler_plans.php' => [
        'SELECT COUNT(id) AS member_count FROM memberships WHERE plan_id = ? AND end_date >= CURDATE()' => 'SELECT COUNT(id) AS member_count FROM active_memberships WHERE plan_id = ? AND end_date >= CURDATE()',
        'UPDATE memberships SET plan_id = ? WHERE plan_id = ? AND end_date >= CURDATE()' => 'UPDATE active_memberships SET plan_id = ? WHERE plan_id = ? AND end_date >= CURDATE()'
    ],
    
    // Member management files
    'manage_child.php' => [
        'SELECT m.end_date, m.class_credits, m.membership_type FROM memberships m WHERE m.user_id = ? AND m.end_date = (SELECT MAX(end_date) FROM memberships WHERE user_id = ?)' => 'SELECT m.end_date, m.class_credits, m.membership_type FROM active_memberships m WHERE m.user_id = ?',
        'UPDATE memberships SET class_credits = class_credits - 1 WHERE user_id = ? AND end_date = ?' => 'UPDATE active_memberships SET class_credits = class_credits - 1 WHERE user_id = ?'
    ],
    
    // Booking and payment files
    'booking_handler_payment_fixed.php' => [
        'FROM memberships m' => 'FROM active_memberships m',
        'UPDATE memberships SET class_credits = class_credits - 1 WHERE id = ?' => 'UPDATE active_memberships SET class_credits = class_credits - 1 WHERE id = ?',
        'UPDATE memberships SET class_credits = class_credits + 1 WHERE id = ?' => 'UPDATE active_memberships SET class_credits = class_credits + 1 WHERE id = ?'
    ],
    
    // Member check-in
    'member_check_in.php' => [
        'LEFT JOIN memberships m ON u.id = m.user_id AND m.status = \'active\' AND m.end_date >= CURDATE()' => 'LEFT JOIN active_memberships m ON u.id = m.user_id AND m.end_date >= CURDATE()'
    ],
    
    // Technique of the week
    'technique_of_the_week.php' => [
        'SELECT id FROM memberships WHERE user_id = ? AND end_date >= CURDATE() LIMIT 1' => 'SELECT id FROM active_memberships WHERE user_id = ? AND end_date >= CURDATE() LIMIT 1'
    ],
    
    // Find active members
    'find_active_members.php' => [
        'INNER JOIN memberships m ON u.id = m.user_id' => 'INNER JOIN active_memberships m ON u.id = m.user_id'
    ]
];

$total_files = count($files_to_update);
$updated_files = 0;
$errors = [];

echo "<h3>Updating $total_files files...</h3>";

foreach ($files_to_update as $file_path => $replacements) {
    if (!file_exists($file_path)) {
        echo "<p style='color: orange;'>⚠️ File not found: $file_path</p>";
        continue;
    }
    
    echo "<p><strong>Updating:</strong> $file_path</p>";
    
    try {
        $content = file_get_contents($file_path);
        $original_content = $content;
        
        foreach ($replacements as $search => $replace) {
            $content = str_replace($search, $replace, $content);
        }
        
        if ($content !== $original_content) {
            if (file_put_contents($file_path, $content)) {
                echo "✅ Updated successfully<br>";
                $updated_files++;
            } else {
                echo "❌ Failed to write file<br>";
                $errors[] = "Failed to write: $file_path";
            }
        } else {
            echo "ℹ️ No changes needed<br>";
        }
        
    } catch (Exception $e) {
        echo "❌ Error: " . $e->getMessage() . "<br>";
        $errors[] = "Error in $file_path: " . $e->getMessage();
    }
}

echo "<h3>Summary:</h3>";
echo "<p><strong>Files updated:</strong> $updated_files / $total_files</p>";

if (!empty($errors)) {
    echo "<h3>Errors encountered:</h3>";
    echo "<ul>";
    foreach ($errors as $error) {
        echo "<li style='color: red;'>$error</li>";
    }
    echo "</ul>";
} else {
    echo "<p style='color: green; font-weight: bold;'>✅ All files updated successfully!</p>";
}

// Also update the payment_handler.php to use active_memberships
echo "<h3>Updating payment_handler.php...</h3>";
$payment_handler_path = 'admin/payment_handler.php';
if (file_exists($payment_handler_path)) {
    $content = file_get_contents($payment_handler_path);
    $content = str_replace('memberships', 'active_memberships', $content);
    $content = str_replace('membership_history', 'membership_history', $content); // Keep this as is
    
    if (file_put_contents($payment_handler_path, $content)) {
        echo "✅ payment_handler.php updated successfully<br>";
    } else {
        echo "❌ Failed to update payment_handler.php<br>";
    }
} else {
    echo "⚠️ payment_handler.php not found<br>";
}

echo "<h3>Next Steps:</h3>";
echo "<ol>";
echo "<li>Test the payment management page to ensure it works correctly</li>";
echo "<li>Test member editing functionality</li>";
echo "<li>Test class booking and class credits functionality</li>";
echo "<li>Test member check-in functionality</li>";
echo "</ol>";

echo "<p><strong>Important:</strong> Some queries may need manual adjustment if they reference specific columns that don't exist in active_memberships.</p>";

mysqli_close($link);
?>
