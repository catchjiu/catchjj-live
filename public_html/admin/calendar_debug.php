<?php
/**
 * Calendar Debug Tool
 * Check if calendar sync is working properly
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
    <title>Calendar Debug</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; }
        .status { padding: 10px; margin: 10px 0; border-radius: 5px; }
        .success { background: #d4edda; color: #155724; }
        .error { background: #f8d7da; color: #721c24; }
        .warning { background: #fff3cd; color: #856404; }
        .info { background: #d1ecf1; color: #0c5460; }
        table { border-collapse: collapse; width: 100%; margin: 20px 0; }
        th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
        th { background: #f2f2f2; }
    </style>
</head>
<body>
    <h1>Calendar Sync Debug Tool</h1>
    
    <?php
    // Check session variables
    echo "<h2>Session Status</h2>";
    echo "<div class='status " . (isset($_SESSION['google_calendar_token']) ? 'success' : 'error') . "'>";
    echo "Google Calendar Token: " . (isset($_SESSION['google_calendar_token']) ? "✓ Set" : "✗ Not set");
    echo "</div>";
    
    echo "<div class='status info'>";
    echo "Calendar ID: " . ($_SESSION['google_calendar_id'] ?? '27f081a445cb8c92b3aec742ff6001b802a79ab40061b2cb7a80e38328ed12c0@group.calendar.google.com');
    echo "</div>";
    
    // Check database
    echo "<h2>Database Status</h2>";
    $check_column = "SHOW COLUMNS FROM active_memberships LIKE 'calendar_event_id'";
    $result = mysqli_query($link, $check_column);
    if (mysqli_num_rows($result) > 0) {
        echo "<div class='status success'>✓ calendar_event_id column exists</div>";
    } else {
        echo "<div class='status error'>✗ calendar_event_id column does not exist</div>";
    }
    
    // Count memberships with calendar events
    $count_sql = "SELECT 
        COUNT(*) as total,
        SUM(CASE WHEN calendar_event_id IS NOT NULL THEN 1 ELSE 0 END) as with_events,
        SUM(CASE WHEN calendar_event_id IS NULL THEN 1 ELSE 0 END) as without_events
        FROM active_memberships";
    $count_result = mysqli_query($link, $count_sql);
    $count_data = mysqli_fetch_assoc($count_result);
    
    echo "<div class='status info'>";
    echo "Total Active Memberships: " . $count_data['total'] . "<br>";
    echo "With Calendar Events: " . $count_data['with_events'] . "<br>";
    echo "Without Calendar Events: " . $count_data['without_events'];
    echo "</div>";
    
    // Show recent memberships
    echo "<h2>Recent Memberships (Last 10)</h2>";
    $recent_sql = "SELECT 
        am.id,
        am.user_id,
        u.first_name,
        u.last_name,
        am.membership_type,
        am.end_date,
        am.calendar_event_id,
        am.updated_at
        FROM active_memberships am
        JOIN users u ON am.user_id = u.id
        ORDER BY am.updated_at DESC
        LIMIT 10";
    $recent_result = mysqli_query($link, $recent_sql);
    
    if ($recent_result && mysqli_num_rows($recent_result) > 0) {
        echo "<table>";
        echo "<tr><th>ID</th><th>Member</th><th>Type</th><th>End Date</th><th>Event ID</th><th>Updated</th></tr>";
        while ($row = mysqli_fetch_assoc($recent_result)) {
            echo "<tr>";
            echo "<td>" . htmlspecialchars($row['id']) . "</td>";
            echo "<td>" . htmlspecialchars($row['first_name'] . ' ' . $row['last_name']) . "</td>";
            echo "<td>" . htmlspecialchars($row['membership_type']) . "</td>";
            echo "<td>" . htmlspecialchars($row['end_date']) . "</td>";
            echo "<td>" . ($row['calendar_event_id'] ? htmlspecialchars(substr($row['calendar_event_id'], 0, 30) . '...') : '<span style="color:red">None</span>') . "</td>";
            echo "<td>" . htmlspecialchars($row['updated_at']) . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    }
    
    // Test calendar API connection
    if (isset($_SESSION['google_calendar_token'])) {
        echo "<h2>Calendar API Test</h2>";
        $calendar_id = $_SESSION['google_calendar_id'] ?? '27f081a445cb8c92b3aec742ff6001b802a79ab40061b2cb7a80e38328ed12c0@group.calendar.google.com';
        $encoded_calendar_id = rawurlencode($calendar_id);
        $url = "https://www.googleapis.com/calendar/v3/calendars/$encoded_calendar_id";
        
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Authorization: Bearer ' . $_SESSION['google_calendar_token']
        ]);
        curl_setopt($ch, CURLOPT_TIMEOUT, 10);
        
        $response = curl_exec($ch);
        $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        
        if ($http_code === 200) {
            echo "<div class='status success'>✓ Calendar API connection successful</div>";
            $calendar_info = json_decode($response, true);
            if ($calendar_info) {
                echo "<div class='status info'>";
                echo "Calendar Name: " . htmlspecialchars($calendar_info['summary'] ?? 'N/A') . "<br>";
                echo "Calendar ID: " . htmlspecialchars($calendar_info['id'] ?? 'N/A');
                echo "</div>";
            }
        } else {
            echo "<div class='status error'>✗ Calendar API connection failed (HTTP $http_code)</div>";
            if ($response) {
                $error_data = json_decode($response, true);
                if ($error_data && isset($error_data['error']['message'])) {
                    echo "<div class='status error'>Error: " . htmlspecialchars($error_data['error']['message']) . "</div>";
                } else {
                    echo "<div class='status error'>Response: " . htmlspecialchars(substr($response, 0, 200)) . "</div>";
                }
            }
        }
    }
    ?>
    
    <h2>Actions</h2>
    <p><a href="calendar_sync.php">Go to Calendar Sync Page</a></p>
    <p><a href="payment_management.php">Go to Payment Management</a></p>
</body>
</html>

