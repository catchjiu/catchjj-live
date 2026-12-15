<?php
// Force fix for the coaching_logs foreign key constraint
require_once "db_config.php";

echo "<h1>Force Fixing Coaching Logs Foreign Key Constraint</h1>";

try {
    // Step 1: Check what constraints exist
    echo "<h2>Step 1: Current Foreign Key Constraints</h2>";
    
    $check_sql = "SHOW CREATE TABLE coaching_logs";
    $result = mysqli_query($link, $check_sql);
    
    if ($result) {
        $row = mysqli_fetch_assoc($result);
        echo "<pre style='background: #f5f5f5; padding: 10px; border: 1px solid #ddd;'>";
        echo htmlspecialchars($row['Create Table']);
        echo "</pre>";
    }
    
    // Step 2: Force drop the foreign key constraint
    echo "<h2>Step 2: Force Dropping Foreign Key Constraint</h2>";
    
    // Try to drop it with the exact name from the error
    $drop_sql = "ALTER TABLE coaching_logs DROP FOREIGN KEY fk_coaching_logs_class_id";
    
    if (mysqli_query($link, $drop_sql)) {
        echo "<p style='color: green;'>✓ Foreign key constraint 'fk_coaching_logs_class_id' dropped successfully</p>";
    } else {
        echo "<p style='color: orange;'>⚠ Error dropping constraint: " . mysqli_error($link) . "</p>";
        
        // Try alternative approach - get the actual constraint name
        echo "<h3>Step 2a: Finding Actual Constraint Name</h3>";
        
        $find_constraint_sql = "SELECT CONSTRAINT_NAME 
                               FROM information_schema.KEY_COLUMN_USAGE 
                               WHERE TABLE_SCHEMA = DATABASE() 
                               AND TABLE_NAME = 'coaching_logs' 
                               AND REFERENCED_TABLE_NAME = 'classes'";
        
        $constraint_result = mysqli_query($link, $find_constraint_sql);
        
        if ($constraint_result && mysqli_num_rows($constraint_result) > 0) {
            while ($constraint_row = mysqli_fetch_assoc($constraint_result)) {
                $actual_name = $constraint_row['CONSTRAINT_NAME'];
                echo "<p>Found constraint: <strong>{$actual_name}</strong></p>";
                
                // Try to drop with the actual name
                $drop_actual_sql = "ALTER TABLE coaching_logs DROP FOREIGN KEY {$actual_name}";
                
                if (mysqli_query($link, $drop_actual_sql)) {
                    echo "<p style='color: green;'>✓ Constraint '{$actual_name}' dropped successfully</p>";
                    break;
                } else {
                    echo "<p style='color: red;'>✗ Failed to drop '{$actual_name}': " . mysqli_error($link) . "</p>";
                }
            }
        } else {
            echo "<p style='color: blue;'>ℹ No foreign key constraints found to classes table</p>";
        }
    }
    
    // Step 3: Ensure class_id allows NULL
    echo "<h2>Step 3: Ensuring class_id Allows NULL</h2>";
    
    $modify_sql = "ALTER TABLE coaching_logs MODIFY COLUMN class_id INT UNSIGNED NULL";
    
    if (mysqli_query($link, $modify_sql)) {
        echo "<p style='color: green;'>✓ class_id column modified to allow NULL values</p>";
    } else {
        echo "<p style='color: red;'>✗ Error modifying column: " . mysqli_error($link) . "</p>";
    }
    
    // Step 4: Test inserting a NULL class_id
    echo "<h2>Step 4: Testing NULL class_id Insert</h2>";
    
    $test_sql = "INSERT INTO coaching_logs (coach_id, class_date, techniques_taught, attendance_count, what_went_well, improvements_needed, notes, youtube_video_url, submitted_for_review) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
    $stmt = mysqli_prepare($link, $test_sql);
    
    if ($stmt) {
        $coach_id = 1; // Assuming user ID 1 exists
        $class_date = date('Y-m-d');
        $techniques = 'Test technique';
        $attendance = 5;
        $went_well = 'Test went well';
        $improvements = 'Test improvements';
        $notes = 'Test notes';
        $youtube = '';
        $submit_review = 0;
        
        mysqli_stmt_bind_param($stmt, "ississssi", $coach_id, $class_date, $techniques, $attendance, $went_well, $improvements, $notes, $youtube, $submit_review);
        
        if (mysqli_stmt_execute($stmt)) {
            echo "<p style='color: green;'>✅ SUCCESS: NULL class_id insert test passed!</p>";
            
            // Clean up test data
            $delete_sql = "DELETE FROM coaching_logs WHERE techniques_taught = 'Test technique'";
            mysqli_query($link, $delete_sql);
            echo "<p style='color: blue;'>ℹ Test data cleaned up</p>";
        } else {
            echo "<p style='color: red;'>✗ NULL class_id insert test failed: " . mysqli_stmt_error($stmt) . "</p>";
        }
        
        mysqli_stmt_close($stmt);
    } else {
        echo "<p style='color: red;'>✗ Prepare statement failed: " . mysqli_error($link) . "</p>";
    }
    
    // Step 5: Show final table structure
    echo "<h2>Step 5: Final Table Structure</h2>";
    
    $final_sql = "DESCRIBE coaching_logs";
    $final_result = mysqli_query($link, $final_sql);
    
    if ($final_result) {
        echo "<table border='1' style='border-collapse: collapse; margin: 10px 0;'>";
        echo "<tr><th>Field</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th><th>Extra</th></tr>";
        while ($row = mysqli_fetch_assoc($final_result)) {
            echo "<tr>";
            echo "<td>{$row['Field']}</td>";
            echo "<td>{$row['Type']}</td>";
            echo "<td>{$row['Null']}</td>";
            echo "<td>{$row['Key']}</td>";
            echo "<td>{$row['Default']}</td>";
            echo "<td>{$row['Extra']}</td>";
            echo "</tr>";
        }
        echo "</table>";
    }
    
    echo "<h2>Next Steps:</h2>";
    echo "<p>1. Try logging a manual class again</p>";
    echo "<p>2. The form should now submit successfully</p>";
    echo "<p><a href='coach/coaching_log.php'>Go to Coaching Log</a></p>";
    
} catch (Exception $e) {
    echo "<p style='color: red;'>Error: " . $e->getMessage() . "</p>";
}

mysqli_close($link);
?>
