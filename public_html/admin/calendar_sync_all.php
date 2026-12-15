<?php
/**
 * Sync All Memberships to Google Calendar
 * This will create calendar events for all active memberships that don't have events yet
 */
require_once "../db_config.php";
session_start();
require_once "admin_auth.php";
requireAdminAccess(["admin"]);
require_once "calendar_event_manager.php";

header('Content-Type: text/html; charset=utf-8');
?>
<!DOCTYPE html>
<html>
<head>
    <title>Sync All Memberships to Calendar</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; }
        .status { padding: 10px; margin: 10px 0; border-radius: 5px; }
        .success { background: #d4edda; color: #155724; }
        .error { background: #f8d7da; color: #721c24; }
        .warning { background: #fff3cd; color: #856404; }
        .info { background: #d1ecf1; color: #0c5460; }
        button { padding: 10px 20px; font-size: 16px; margin: 10px 5px; cursor: pointer; }
        .progress { margin: 20px 0; }
        #results { margin-top: 20px; }
    </style>
</head>
<body>
    <h1>Sync All Memberships to Google Calendar</h1>
    
    <?php
    // Check if Google Calendar is connected
    $access_token = $_SESSION['google_calendar_token'] ?? null;
    $calendar_id = $_SESSION['google_calendar_id'] ?? '27f081a445cb8c92b3aec742ff6001b802a79ab40061b2cb7a80e38328ed12c0@group.calendar.google.com';
    
    if (!$access_token) {
        echo "<div class='status error'>✗ Google Calendar is not connected. Please <a href='calendar_sync.php'>connect to Google Calendar</a> first.</div>";
        exit;
    }
    
    echo "<div class='status success'>✓ Google Calendar is connected</div>";
    echo "<div class='status info'>Calendar ID: $calendar_id</div>";
    
    // Get all active memberships without calendar events
    $sql = "SELECT 
        am.id as membership_id,
        am.user_id,
        am.membership_type,
        am.end_date,
        am.calendar_event_id,
        u.first_name,
        u.last_name,
        u.email
        FROM active_memberships am
        JOIN users u ON am.user_id = u.id
        WHERE am.calendar_event_id IS NULL
        ORDER BY am.end_date ASC";
    
    $result = mysqli_query($link, $sql);
    $memberships = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $memberships[] = $row;
    }
    
    $total = count($memberships);
    echo "<div class='status info'>Found $total memberships without calendar events</div>";
    
    if ($total === 0) {
        echo "<div class='status success'>All memberships already have calendar events!</div>";
        echo "<p><a href='calendar_debug.php'>Back to Debug</a></p>";
        exit;
    }
    
    // Handle sync action
    if (isset($_POST['sync_all']) && $_POST['sync_all'] === 'yes') {
        echo "<div class='progress'>";
        echo "<h2>Syncing...</h2>";
        echo "<div id='results'></div>";
        echo "</div>";
        
        $success_count = 0;
        $error_count = 0;
        $errors = [];
        
        foreach ($memberships as $index => $membership) {
            $membership_data = [
                'first_name' => $membership['first_name'],
                'last_name' => $membership['last_name'],
                'email' => $membership['email'],
                'membership_type' => $membership['membership_type'],
                'end_date' => $membership['end_date'],
                'membership_id' => $membership['membership_id']
            ];
            
            $event_result = createCalendarEventWithId($access_token, $membership_data, $calendar_id);
            
            if ($event_result['success'] && isset($event_result['event_id'])) {
                storeCalendarEventId($link, $membership['membership_id'], $event_result['event_id']);
                $success_count++;
                echo "<div class='status success'>✓ " . ($index + 1) . "/$total: Created event for " . htmlspecialchars($membership['first_name'] . ' ' . $membership['last_name']) . " (Expires: {$membership['end_date']})</div>";
            } else {
                $error_count++;
                $error_msg = $event_result['error'] ?? 'Unknown error';
                $errors[] = $membership['first_name'] . ' ' . $membership['last_name'] . ': ' . $error_msg;
                echo "<div class='status error'>✗ " . ($index + 1) . "/$total: Failed for " . htmlspecialchars($membership['first_name'] . ' ' . $membership['last_name']) . " - " . htmlspecialchars($error_msg) . "</div>";
            }
            
            // Flush output so user can see progress
            if (ob_get_level() > 0) {
                ob_flush();
            }
            flush();
            
            // Small delay to avoid rate limiting
            usleep(200000); // 0.2 seconds
        }
        
        echo "<h2>Sync Complete</h2>";
        echo "<div class='status success'>Successfully created: $success_count events</div>";
        if ($error_count > 0) {
            echo "<div class='status error'>Failed: $error_count events</div>";
            echo "<h3>Errors:</h3>";
            echo "<ul>";
            foreach ($errors as $error) {
                echo "<li>" . htmlspecialchars($error) . "</li>";
            }
            echo "</ul>";
        }
        
        echo "<p><a href='calendar_debug.php'>Back to Debug</a> | <a href='calendar_sync.php'>Go to Calendar Sync</a></p>";
    } else {
        // Show preview
        echo "<h2>Preview (First 10 memberships to sync)</h2>";
        echo "<table border='1' cellpadding='5' style='border-collapse: collapse;'>";
        echo "<tr><th>Member</th><th>Type</th><th>End Date</th></tr>";
        $preview_count = min(10, $total);
        for ($i = 0; $i < $preview_count; $i++) {
            $m = $memberships[$i];
            echo "<tr>";
            echo "<td>" . htmlspecialchars($m['first_name'] . ' ' . $m['last_name']) . "</td>";
            echo "<td>" . htmlspecialchars($m['membership_type']) . "</td>";
            echo "<td>" . htmlspecialchars($m['end_date']) . "</td>";
            echo "</tr>";
        }
        if ($total > 10) {
            echo "<tr><td colspan='3'><em>... and " . ($total - 10) . " more</em></td></tr>";
        }
        echo "</table>";
        
        echo "<form method='POST' onsubmit='return confirm(\"This will create calendar events for all $total memberships. Continue?\");'>";
        echo "<input type='hidden' name='sync_all' value='yes'>";
        echo "<button type='submit' style='background: #28a745; color: white;'>Sync All $total Memberships</button>";
        echo "</form>";
        
        echo "<p><a href='calendar_debug.php'>Back to Debug</a></p>";
    }
    ?>
</body>
</html>

