<?php
/**
 * Calendar Event Manager
 * Handles creating, updating, and deleting Google Calendar events for memberships
 */

/**
 * Store calendar event ID in database
 */
function storeCalendarEventId($link, $membership_id, $event_id) {
    // Check if calendar_event_id column exists, if not, we'll need to add it
    $check_column = "SHOW COLUMNS FROM active_memberships LIKE 'calendar_event_id'";
    $result = mysqli_query($link, $check_column);
    
    if (mysqli_num_rows($result) == 0) {
        // Column doesn't exist, add it
        $add_column = "ALTER TABLE active_memberships ADD COLUMN calendar_event_id VARCHAR(255) NULL AFTER updated_at";
        mysqli_query($link, $add_column);
    }
    
    // Store the event ID
    $sql = "UPDATE active_memberships SET calendar_event_id = ? WHERE id = ?";
    $stmt = mysqli_prepare($link, $sql);
    mysqli_stmt_bind_param($stmt, "si", $event_id, $membership_id);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
}

/**
 * Get calendar event ID from database
 */
function getCalendarEventId($link, $membership_id) {
    $check_column = "SHOW COLUMNS FROM active_memberships LIKE 'calendar_event_id'";
    $result = mysqli_query($link, $check_column);
    
    if (mysqli_num_rows($result) == 0) {
        return null;
    }
    
    $sql = "SELECT calendar_event_id FROM active_memberships WHERE id = ?";
    $stmt = mysqli_prepare($link, $sql);
    mysqli_stmt_bind_param($stmt, "i", $membership_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $row = mysqli_fetch_assoc($result);
    mysqli_stmt_close($stmt);
    
    return $row['calendar_event_id'] ?? null;
}

/**
 * Delete a calendar event
 */
function deleteCalendarEvent($access_token, $calendar_id, $event_id) {
    if (empty($access_token) || empty($event_id)) {
        return false;
    }
    
    // URL encode the calendar ID
    if ($calendar_id === 'primary' || empty($calendar_id)) {
        $encoded_calendar_id = 'primary';
    } else {
        $encoded_calendar_id = rawurlencode($calendar_id);
    }
    
    $url = "https://www.googleapis.com/calendar/v3/calendars/$encoded_calendar_id/events/" . urlencode($event_id);
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'DELETE');
    curl_setopt($ch, CURLOPT_TIMEOUT, 30);
    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Authorization: Bearer ' . $access_token
    ]);
    
    $response = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    return $http_code === 204; // 204 No Content means success
}

/**
 * Update or create calendar event for a membership
 * If event exists, deletes old one and creates new one
 */
function updateMembershipCalendarEvent($link, $access_token, $membership_id, $membership, $calendar_id = '27f081a445cb8c92b3aec742ff6001b802a79ab40061b2cb7a80e38328ed12c0@group.calendar.google.com') {
    if (empty($access_token)) {
        return ['success' => false, 'error' => 'Access token not available'];
    }
    
    // Get existing event ID
    $existing_event_id = getCalendarEventId($link, $membership_id);
    
    // Delete existing event if it exists
    if ($existing_event_id) {
        deleteCalendarEvent($access_token, $calendar_id, $existing_event_id);
    }
    
    // Create new event
    $result = createCalendarEvent($access_token, $membership, $calendar_id);
    
    if ($result === true) {
        // Get the event ID from the response (we need to modify createCalendarEvent to return it)
        // For now, we'll need to update createCalendarEvent to return the event ID
        return ['success' => true, 'message' => 'Calendar event updated'];
    } else {
        return ['success' => false, 'error' => $result];
    }
}

/**
 * Create a calendar event and return the event ID
 */
function createCalendarEventWithId($access_token, $membership, $calendar_id = '27f081a445cb8c92b3aec742ff6001b802a79ab40061b2cb7a80e38328ed12c0@group.calendar.google.com') {
    // Validate inputs
    if (empty($access_token)) {
        return ['success' => false, 'error' => 'Access token is empty'];
    }
    
    if (empty($membership['first_name']) || empty($membership['last_name'])) {
        return ['success' => false, 'error' => 'Member name is missing'];
    }
    
    if (empty($membership['end_date'])) {
        return ['success' => false, 'error' => 'Expiry date is missing'];
    }
    
    $member_name = trim($membership['first_name'] . ' ' . $membership['last_name']);
    $membership_type = $membership['membership_type'] ?? 'Membership';
    $expiry_date = $membership['end_date'];
    
    // Create event data
    $event = [
        'summary' => "Membership Expires: $member_name",
        'description' => "Membership Type: $membership_type\nMember Email: {$membership['email']}\nMembership ID: {$membership['membership_id']}",
        'start' => [
            'date' => $expiry_date,
            'timeZone' => 'Asia/Taipei'
        ],
        'end' => [
            'date' => $expiry_date,
            'timeZone' => 'Asia/Taipei'
        ],
        'reminders' => [
            'useDefault' => false,
            'overrides' => [
                ['method' => 'email', 'minutes' => 1440], // 1 day before
                ['method' => 'popup', 'minutes' => 1440]   // 1 day before
            ]
        ]
    ];
    
    // Make API call to Google Calendar
    if ($calendar_id === 'primary' || empty($calendar_id)) {
        $encoded_calendar_id = 'primary';
    } else {
        $encoded_calendar_id = rawurlencode($calendar_id);
    }
    $url = "https://www.googleapis.com/calendar/v3/calendars/$encoded_calendar_id/events";
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 30);
    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Authorization: Bearer ' . $access_token,
        'Content-Type: application/json'
    ]);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($event));
    
    $response = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curl_error = curl_error($ch);
    curl_close($ch);
    
    if ($http_code === 200) {
        $event_data = json_decode($response, true);
        $event_id = $event_data['id'] ?? null;
        return ['success' => true, 'event_id' => $event_id];
    } else {
        $error_data = json_decode($response, true);
        $error_message = 'Unknown error';
        
        if (isset($error_data['error']['message'])) {
            $error_message = $error_data['error']['message'];
        } elseif ($curl_error) {
            $error_message = "CURL Error: $curl_error";
        } else {
            $error_message = "HTTP $http_code: " . substr($response, 0, 200);
        }
        
        return ['success' => false, 'error' => $error_message];
    }
}

/**
 * Create a birthday calendar event with age and profile picture
 */
function createBirthdayCalendarEvent($access_token, $member, $calendar_id = '27f081a445cb8c92b3aec742ff6001b802a79ab40061b2cb7a80e38328ed12c0@group.calendar.google.com') {
    // Validate inputs
    if (empty($access_token)) {
        return ['success' => false, 'error' => 'Access token is empty'];
    }
    
    if (empty($member['first_name']) || empty($member['last_name'])) {
        return ['success' => false, 'error' => 'Member name is missing'];
    }
    
    if (empty($member['dob'])) {
        return ['success' => false, 'error' => 'Date of birth is missing'];
    }
    
    $member_name = trim($member['first_name'] . ' ' . $member['last_name']);
    $dob = $member['dob'];
    
    // Parse the DOB date
    $dob_date = DateTime::createFromFormat('Y-m-d', $dob);
    if (!$dob_date) {
        return ['success' => false, 'error' => 'Invalid date of birth format: ' . $dob];
    }
    
    // Calculate age for this year's birthday
    $current_year = date('Y');
    $birthday_this_year = $current_year . '-' . $dob_date->format('m-d');
    $birthday_date = new DateTime($birthday_this_year);
    $today = new DateTime();
    
    // If birthday has passed this year, use next year
    if ($birthday_date < $today) {
        $birthday_this_year = ($current_year + 1) . '-' . $dob_date->format('m-d');
    }
    
    // Calculate age
    $age = $dob_date->diff(new DateTime($birthday_this_year))->y;
    
    // Build description with image if available
    $description = "🎂 Birthday: $member_name\n";
    $description .= "Age: $age years old\n";
    if (!empty($member['email'])) {
        $description .= "Email: {$member['email']}\n";
    }
    if (!empty($member['belt_color'])) {
        $description .= "Belt: {$member['belt_color']}\n";
    }
    
    // Add profile picture if available
    $profile_pic_url = null;
    if (!empty($member['profile_picture_url'])) {
        // Convert relative path to full URL
        $pic_path = $member['profile_picture_url'];
        
        // Remove leading ../ if present
        if (strpos($pic_path, '../') === 0) {
            $pic_path = substr($pic_path, 3);
        }
        
        // Remove leading / if present
        if (strpos($pic_path, '/') === 0) {
            $pic_path = substr($pic_path, 1);
        }
        
        // Try to get base URL from server variables, or use a default
        if (isset($_SERVER['HTTP_HOST'])) {
            $protocol = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') ? 'https' : 'http';
            $base_url = $protocol . '://' . $_SERVER['HTTP_HOST'];
        } else {
            // Fallback - you may need to set this manually for your domain
            $base_url = 'https://catchjj.com'; // Update this to your actual domain
        }
        
        $profile_pic_url = $base_url . '/' . $pic_path;
        
        // Add image to description - Google Calendar may not render images directly,
        // but we'll include it as HTML and also as a clickable link
        $description .= "\n\nProfile Picture: <a href=\"$profile_pic_url\">View Photo</a>";
        $description .= "\n<img src=\"$profile_pic_url\" alt=\"$member_name\" style=\"max-width:300px; border-radius:50%;\">";
    }
    
    // Create event data
    $event = [
        'summary' => "🎂 Birthday: $member_name (Turning $age)",
        'description' => $description,
        'start' => [
            'date' => $birthday_this_year,
            'timeZone' => 'Asia/Taipei'
        ],
        'end' => [
            'date' => $birthday_this_year,
            'timeZone' => 'Asia/Taipei'
        ],
        'reminders' => [
            'useDefault' => false,
            'overrides' => [
                ['method' => 'email', 'minutes' => 1440], // 1 day before
                ['method' => 'popup', 'minutes' => 1440]   // 1 day before
            ]
        ]
    ];
    
    // Make API call to Google Calendar
    if ($calendar_id === 'primary' || empty($calendar_id)) {
        $encoded_calendar_id = 'primary';
    } else {
        $encoded_calendar_id = rawurlencode($calendar_id);
    }
    $url = "https://www.googleapis.com/calendar/v3/calendars/$encoded_calendar_id/events";
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 30);
    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Authorization: Bearer ' . $access_token,
        'Content-Type: application/json'
    ]);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($event));
    
    $response = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curl_error = curl_error($ch);
    curl_close($ch);
    
    if ($http_code === 200) {
        $event_data = json_decode($response, true);
        $event_id = $event_data['id'] ?? null;
        if (empty($event_id)) {
            return ['success' => false, 'error' => 'Event created but no event ID returned. Response: ' . substr($response, 0, 200)];
        }
        return ['success' => true, 'event_id' => $event_id, 'age' => $age];
    } else {
        $error_data = json_decode($response, true);
        $error_message = 'Unknown error';
        
        if (isset($error_data['error']['message'])) {
            $error_message = $error_data['error']['message'];
        } elseif ($curl_error) {
            $error_message = "CURL Error: $curl_error";
        } else {
            $error_message = "HTTP $http_code: " . substr($response, 0, 200);
        }
        
        // Log the full error for debugging
        @file_put_contents(__DIR__ . '/calendar_sync_errors.log', date('Y-m-d H:i:s') . " - Birthday event creation failed for $member_name: $error_message\nFull response: " . substr($response, 0, 500) . "\n", FILE_APPEND);
        
        return ['success' => false, 'error' => $error_message];
    }
}

/**
 * Store birthday calendar event ID in database
 * We'll add a column to users table for this
 */
function storeBirthdayEventId($link, $user_id, $event_id) {
    // Check if birthday_event_id column exists
    $check_column = "SHOW COLUMNS FROM users LIKE 'birthday_event_id'";
    $result = mysqli_query($link, $check_column);
    
    if (mysqli_num_rows($result) == 0) {
        // Column doesn't exist, add it
        $add_column = "ALTER TABLE users ADD COLUMN birthday_event_id VARCHAR(255) NULL AFTER updated_at";
        mysqli_query($link, $add_column);
    }
    
    // Update the event ID
    $sql = "UPDATE users SET birthday_event_id = ? WHERE id = ?";
    $stmt = mysqli_prepare($link, $sql);
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, "si", $event_id, $user_id);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
        return true;
    }
    return false;
}

/**
 * Get birthday calendar event ID from database
 */
function getBirthdayEventId($link, $user_id) {
    // Check if column exists first
    $check_column = "SHOW COLUMNS FROM users LIKE 'birthday_event_id'";
    $result = mysqli_query($link, $check_column);
    
    if (mysqli_num_rows($result) == 0) {
        return null;
    }
    
    $sql = "SELECT birthday_event_id FROM users WHERE id = ?";
    $stmt = mysqli_prepare($link, $sql);
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, "i", $user_id);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $row = mysqli_fetch_assoc($result);
        mysqli_stmt_close($stmt);
        return $row['birthday_event_id'] ?? null;
    }
    return null;
}
?>

