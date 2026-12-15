<?php
/**
 * Test script to manually test guest registration insertion
 * This helps debug database issues
 */

require_once "db_config.php";

header('Content-Type: text/html; charset=utf-8');
?>
<!DOCTYPE html>
<html>
<head>
    <title>Test Guest Registration</title>
    <style>
        body { font-family: Arial, sans-serif; padding: 20px; }
        .success { background: #d4edda; padding: 15px; border-radius: 5px; margin: 10px 0; }
        .error { background: #f8d7da; padding: 15px; border-radius: 5px; margin: 10px 0; }
        pre { background: #f4f4f4; padding: 10px; border-radius: 5px; overflow-x: auto; }
    </style>
</head>
<body>
    <h1>Test Guest Registration Insert</h1>
    
    <?php
    // First, show available events
    echo "<h2>Available Active Events:</h2>";
    $events_list = mysqli_query($link, "SELECT id, title, event_date, is_active FROM events WHERE is_active = 1 ORDER BY event_date DESC LIMIT 10");
    if (mysqli_num_rows($events_list) > 0) {
        echo "<table border='1' cellpadding='10' style='border-collapse: collapse; width: 100%;'>";
        echo "<tr><th>ID</th><th>Title</th><th>Date</th><th>Status</th></tr>";
        while ($evt = mysqli_fetch_assoc($events_list)) {
            echo "<tr>";
            echo "<td>" . $evt['id'] . "</td>";
            echo "<td>" . htmlspecialchars($evt['title']) . "</td>";
            echo "<td>" . $evt['event_date'] . "</td>";
            echo "<td>" . ($evt['is_active'] ? 'Active' : 'Inactive') . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    } else {
        echo "<div class='error'>No active events found in database.</div>";
    }
    
    // Auto-select first available event, or use GET parameter
    $event_id = isset($_GET['event_id']) ? (int)$_GET['event_id'] : null;
    if (!$event_id) {
        $first_event = mysqli_query($link, "SELECT id FROM events WHERE is_active = 1 ORDER BY event_date DESC LIMIT 1");
        if (mysqli_num_rows($first_event) > 0) {
            $first = mysqli_fetch_assoc($first_event);
            $event_id = $first['id'];
        }
    }
    
    // Test data
    $english_name = "Test User";
    $chinese_name = "測試用戶";
    $email = "test" . time() . "@example.com"; // Unique email to avoid duplicates
    $line_id = "test_line_id";
    $gym_name = "Test Gym";
    $phone = "1234567890";
    
    echo "<h2>Test Data:</h2>";
    echo "<pre>";
    echo "Event ID: " . ($event_id ? $event_id : "NONE FOUND") . "\n";
    echo "English Name: $english_name\n";
    echo "Chinese Name: $chinese_name\n";
    echo "Email: $email\n";
    echo "Line ID: $line_id\n";
    echo "Gym Name: $gym_name\n";
    echo "Phone: $phone\n";
    echo "</pre>";
    
    if (!$event_id) {
        echo "<div class='error'>Error: No active events found. Please create an event first or specify an event_id in the URL: ?event_id=X</div>";
        mysqli_close($link);
        exit;
    }
    
    // Check if event exists
    $event_check = mysqli_query($link, "SELECT id, title FROM events WHERE id = $event_id AND is_active = 1");
    if (mysqli_num_rows($event_check) == 0) {
        echo "<div class='error'>Error: Event ID $event_id not found or not active. Please select a valid event from the list above or use ?event_id=X in the URL.</div>";
        mysqli_close($link);
        exit;
    }
    $event = mysqli_fetch_assoc($event_check);
    echo "<div class='success'>✓ Event found: " . htmlspecialchars($event['title']) . " (ID: " . $event['id'] . ")</div>";
    
    // Check if columns exist
    $columns_check = mysqli_query($link, "SHOW COLUMNS FROM event_registrations LIKE 'guest_email'");
    if (mysqli_num_rows($columns_check) == 0) {
        echo "<div class='error'>Error: guest_email column does not exist. Please run the migration script first.</div>";
        mysqli_close($link);
        exit;
    }
    echo "<div class='success'>✓ Guest columns exist</div>";
    
    // Try the insert
    echo "<h2>Attempting Insert:</h2>";
    $insert_sql = "INSERT INTO event_registrations (event_id, user_id, guest_english_name, guest_chinese_name, guest_email, guest_line_id, guest_gym_name, guest_phone, payment_status) 
                   VALUES (?, NULL, ?, ?, ?, ?, ?, ?, 'unpaid')";
    
    echo "<pre>SQL: $insert_sql</pre>";
    
    $stmt = mysqli_prepare($link, $insert_sql);
    if (!$stmt) {
        echo "<div class='error'>Error preparing statement: " . mysqli_error($link) . "</div>";
        mysqli_close($link);
        exit;
    }
    
    mysqli_stmt_bind_param($stmt, "isssssss", $event_id, $english_name, $chinese_name, $email, $line_id, $gym_name, $phone);
    
    if (mysqli_stmt_execute($stmt)) {
        $insert_id = mysqli_insert_id($link);
        echo "<div class='success'>✓ SUCCESS! Registration inserted with ID: $insert_id</div>";
        
        // Show the inserted record
        $result = mysqli_query($link, "SELECT * FROM event_registrations WHERE id = $insert_id");
        $record = mysqli_fetch_assoc($result);
        echo "<h2>Inserted Record:</h2>";
        echo "<pre>";
        print_r($record);
        echo "</pre>";
        
        // Clean up test data
        echo "<h2>Cleanup:</h2>";
        mysqli_query($link, "DELETE FROM event_registrations WHERE id = $insert_id");
        echo "<div class='success'>✓ Test record deleted</div>";
    } else {
        $error = mysqli_error($link);
        $error_code = mysqli_errno($link);
        echo "<div class='error'>✗ ERROR: Code $error_code - $error</div>";
        echo "<pre>Full error details:\n";
        echo "Error Code: $error_code\n";
        echo "Error Message: $error\n";
        echo "</pre>";
    }
    
    mysqli_stmt_close($stmt);
    mysqli_close($link);
    ?>
    
    <hr>
    <p><strong>Note:</strong> This script automatically uses the first available active event. To test with a specific event, add <code>?event_id=X</code> to the URL.</p>
    <p><strong>Tip:</strong> If the test succeeds, the record will be automatically deleted. Check your database to verify the insert worked before cleanup.</p>
</body>
</html>

