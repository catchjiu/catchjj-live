<?php
/**
 * Diagnostic script to check if guest event registration is properly set up
 * Run this file in your browser to check database configuration
 */

require_once "db_config.php";

header('Content-Type: text/html; charset=utf-8');
?>
<!DOCTYPE html>
<html>
<head>
    <title>Guest Registration Setup Check</title>
    <style>
        body { font-family: Arial, sans-serif; padding: 20px; background: #f5f5f5; }
        .check { padding: 15px; margin: 10px 0; border-radius: 5px; }
        .success { background: #d4edda; border: 1px solid #c3e6cb; color: #155724; }
        .error { background: #f8d7da; border: 1px solid #f5c6cb; color: #721c24; }
        .warning { background: #fff3cd; border: 1px solid #ffeaa7; color: #856404; }
        h1 { color: #333; }
        h2 { color: #666; margin-top: 30px; }
        code { background: #f4f4f4; padding: 2px 6px; border-radius: 3px; }
        pre { background: #f4f4f4; padding: 10px; border-radius: 5px; overflow-x: auto; }
    </style>
</head>
<body>
    <h1>Guest Event Registration Setup Check</h1>
    
    <?php
    $all_checks_passed = true;
    
    // Check 1: Database connection
    echo "<h2>1. Database Connection</h2>";
    if ($link) {
        echo "<div class='check success'>✓ Database connection successful</div>";
    } else {
        echo "<div class='check error'>✗ Database connection failed</div>";
        $all_checks_passed = false;
        exit;
    }
    
    // Check 2: Check if event_registrations table exists
    echo "<h2>2. Table Existence</h2>";
    $table_check = mysqli_query($link, "SHOW TABLES LIKE 'event_registrations'");
    if (mysqli_num_rows($table_check) > 0) {
        echo "<div class='check success'>✓ event_registrations table exists</div>";
    } else {
        echo "<div class='check error'>✗ event_registrations table does not exist</div>";
        $all_checks_passed = false;
    }
    
    // Check 3: Check table structure
    echo "<h2>3. Table Structure</h2>";
    $columns = mysqli_query($link, "DESCRIBE event_registrations");
    $column_names = [];
    while ($row = mysqli_fetch_assoc($columns)) {
        $column_names[] = $row['Field'];
    }
    
    $required_columns = [
        'id' => 'Primary key',
        'event_id' => 'Event reference',
        'user_id' => 'User reference (should allow NULL)',
        'guest_english_name' => 'Guest English name',
        'guest_chinese_name' => 'Guest Chinese name',
        'guest_email' => 'Guest email',
        'guest_line_id' => 'Guest Line ID',
        'guest_gym_name' => 'Guest gym name',
        'guest_phone' => 'Guest phone',
        'payment_status' => 'Payment status'
    ];
    
    $missing_columns = [];
    foreach ($required_columns as $col => $desc) {
        if (in_array($col, $column_names)) {
            echo "<div class='check success'>✓ Column <code>$col</code> exists ($desc)</div>";
        } else {
            echo "<div class='check error'>✗ Column <code>$col</code> is missing ($desc)</div>";
            $missing_columns[] = $col;
            $all_checks_passed = false;
        }
    }
    
    // Check 4: Check if user_id allows NULL
    echo "<h2>4. user_id Column Configuration</h2>";
    $user_id_info = mysqli_query($link, "SHOW COLUMNS FROM event_registrations WHERE Field = 'user_id'");
    $user_id_col = mysqli_fetch_assoc($user_id_info);
    if ($user_id_col) {
        if ($user_id_col['Null'] == 'YES') {
            echo "<div class='check success'>✓ user_id allows NULL values</div>";
        } else {
            echo "<div class='check error'>✗ user_id does NOT allow NULL values. Migration required!</div>";
            $all_checks_passed = false;
        }
    }
    
    // Check 5: Check foreign key constraint
    echo "<h2>5. Foreign Key Constraint</h2>";
    $fk_check = mysqli_query($link, "SELECT CONSTRAINT_NAME 
                                     FROM information_schema.TABLE_CONSTRAINTS 
                                     WHERE TABLE_NAME = 'event_registrations' 
                                     AND CONSTRAINT_TYPE = 'FOREIGN KEY' 
                                     AND CONSTRAINT_NAME LIKE '%user_id%'");
    if (mysqli_num_rows($fk_check) > 0) {
        $fk = mysqli_fetch_assoc($fk_check);
        echo "<div class='check success'>✓ Foreign key constraint exists: <code>" . $fk['CONSTRAINT_NAME'] . "</code></div>";
    } else {
        echo "<div class='check warning'>⚠ No foreign key constraint found for user_id (this may be okay)</div>";
    }
    
    // Check 6: Check indexes
    echo "<h2>6. Indexes</h2>";
    $indexes = mysqli_query($link, "SHOW INDEXES FROM event_registrations");
    $index_names = [];
    while ($row = mysqli_fetch_assoc($indexes)) {
        $index_names[] = $row['Key_name'];
    }
    
    if (in_array('idx_guest_email', $index_names)) {
        echo "<div class='check success'>✓ Index idx_guest_email exists</div>";
    } else {
        echo "<div class='check warning'>⚠ Index idx_guest_email missing (recommended for performance)</div>";
    }
    
    if (in_array('idx_event_guest', $index_names)) {
        echo "<div class='check success'>✓ Index idx_event_guest exists</div>";
    } else {
        echo "<div class='check warning'>⚠ Index idx_event_guest missing (recommended for performance)</div>";
    }
    
    // Summary
    echo "<h2>Summary</h2>";
    if ($all_checks_passed) {
        echo "<div class='check success' style='font-size: 18px; font-weight: bold;'>";
        echo "✓ All checks passed! Guest registration should work correctly.";
        echo "</div>";
    } else {
        echo "<div class='check error' style='font-size: 18px; font-weight: bold;'>";
        echo "✗ Some checks failed. Please run the database migration script.";
        echo "</div>";
        
        if (!empty($missing_columns)) {
            echo "<div class='check warning'>";
            echo "<strong>Missing columns:</strong> " . implode(', ', $missing_columns);
            echo "<br><br><strong>Action required:</strong> Run the migration script: <code>migrate_event_registrations_for_guests.sql</code>";
            echo "</div>";
        }
    }
    
    // Show current table structure
    echo "<h2>Current Table Structure</h2>";
    echo "<pre>";
    $describe = mysqli_query($link, "DESCRIBE event_registrations");
    echo "Field\t\tType\t\tNull\tKey\tDefault\tExtra\n";
    echo str_repeat("-", 80) . "\n";
    while ($row = mysqli_fetch_assoc($describe)) {
        echo sprintf("%-20s %-20s %-8s %-8s %-10s %s\n", 
            $row['Field'], 
            $row['Type'], 
            $row['Null'], 
            $row['Key'], 
            $row['Default'] ?? 'NULL',
            $row['Extra']
        );
    }
    echo "</pre>";
    
    mysqli_close($link);
    ?>
    
    <hr>
    <p><small>Run this diagnostic script after running the migration to verify everything is set up correctly.</small></p>
</body>
</html>

