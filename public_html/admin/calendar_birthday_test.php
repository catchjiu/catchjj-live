<?php
/**
 * Test Birthday Sync - Debug Tool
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
    <title>Birthday Sync Test</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; }
        .test-result { padding: 10px; margin: 10px 0; border-radius: 5px; }
        .success { background: #d4edda; color: #155724; }
        .error { background: #f8d7da; color: #721c24; }
        .info { background: #d1ecf1; color: #0c5460; }
        pre { background: #f4f4f4; padding: 10px; border-radius: 5px; overflow-x: auto; }
    </style>
</head>
<body>
    <h1>Birthday Sync Test</h1>
    
    <?php
    // Check authentication and refresh token if needed
    require_once "calendar_token_refresh.php";
    $access_token = getValidAccessToken();
    $calendar_id = $_SESSION['google_calendar_id'] ?? '27f081a445cb8c92b3aec742ff6001b802a79ab40061b2cb7a80e38328ed12c0@group.calendar.google.com';
    
    if (!$access_token) {
        echo "<div class='test-result error'>✗ Google Calendar is not connected. Please <a href='calendar_sync.php'>reconnect</a>.</div>";
        exit;
    }
    
    echo "<div class='test-result success'>✓ Google Calendar is connected</div>";
    echo "<div class='test-result info'>Calendar ID: $calendar_id</div>";
    
    // Get one test member
    $sql = "SELECT DISTINCT
        u.id as user_id,
        u.first_name,
        u.last_name,
        u.email,
        u.dob,
        u.profile_picture_url,
        u.belt_color
    FROM users u
    WHERE u.dob IS NOT NULL 
        AND u.dob != '0000-00-00' 
        AND u.dob != ''
        AND u.role != 'admin'
        AND (
            EXISTS (
                SELECT 1 FROM active_memberships am 
                WHERE am.user_id = u.id
            )
            OR EXISTS (
                SELECT 1 FROM membership_history mh 
                WHERE mh.user_id = u.id
            )
        )
    LIMIT 1";
    
    $result = mysqli_query($link, $sql);
    if (!$result || mysqli_num_rows($result) == 0) {
        echo "<div class='test-result error'>✗ No members found with birthdays</div>";
        exit;
    }
    
    $member = mysqli_fetch_assoc($result);
    
    echo "<h2>Test Member</h2>";
    echo "<div class='test-result info'>";
    echo "Name: {$member['first_name']} {$member['last_name']}<br>";
    echo "DOB: {$member['dob']}<br>";
    echo "Email: {$member['email']}<br>";
    echo "Belt: " . ($member['belt_color'] ?? 'N/A') . "<br>";
    echo "Profile Picture: " . ($member['profile_picture_url'] ?? 'None') . "<br>";
    echo "</div>";
    
    // Test creating birthday event
    echo "<h2>Testing Birthday Event Creation</h2>";
    
    try {
        $result = createBirthdayCalendarEvent($access_token, $member, $calendar_id);
        
        echo "<div class='test-result " . ($result['success'] ? 'success' : 'error') . "'>";
        if ($result['success']) {
            echo "✓ Event created successfully!<br>";
            echo "Event ID: " . htmlspecialchars($result['event_id']) . "<br>";
            if (isset($result['age'])) {
                echo "Age: " . $result['age'] . " years old<br>";
            }
        } else {
            echo "✗ Failed to create event<br>";
            echo "Error: " . htmlspecialchars($result['error'] ?? 'Unknown error');
        }
        echo "</div>";
        
        // Show full result
        echo "<h3>Full Response:</h3>";
        echo "<pre>" . htmlspecialchars(print_r($result, true)) . "</pre>";
        
    } catch (Exception $e) {
        echo "<div class='test-result error'>";
        echo "✗ Exception: " . htmlspecialchars($e->getMessage());
        echo "</div>";
    }
    
    mysqli_close($link);
    ?>
    
    <p><a href="calendar_sync.php">Back to Calendar Sync</a></p>
</body>
</html>

