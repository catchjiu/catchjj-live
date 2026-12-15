<?php
/**
 * AJAX Handler for Calendar Sync
 * Processes memberships in batches to avoid timeouts
 */

// Disable error display to prevent HTML output
ini_set('display_errors', 0);
ini_set('log_errors', 1);
error_reporting(E_ALL);

// Increase execution time for long-running syncs
set_time_limit(300); // 5 minutes
ini_set('max_execution_time', 300);

// Start output buffering immediately to catch any output
ob_start();

// Set headers first, before any output
header('Content-Type: application/json');

// Register shutdown function to catch fatal errors
register_shutdown_function(function() {
    $error = error_get_last();
    if ($error !== NULL && in_array($error['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR])) {
        ob_end_clean();
        echo json_encode([
            'success' => false,
            'error' => 'Fatal error: ' . $error['message'] . ' in ' . $error['file'] . ':' . $error['line'],
            'has_more' => false
        ]);
        exit;
    }
});

try {
    require_once "../db_config.php";
    require_once "calendar_event_manager.php";
} catch (Exception $e) {
    ob_end_clean();
    echo json_encode(['error' => 'Database configuration error: ' . $e->getMessage(), 'has_more' => false]);
    exit;
}

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check admin access manually - don't use requireAdminAccess as it redirects
// Check if the user is logged in and has admin role
$has_access = false;
if (isset($_SESSION["admin_loggedin"]) && $_SESSION["admin_loggedin"] === true) {
    $has_access = true;
} elseif (isset($_SESSION["id"]) && isset($_SESSION["role"]) && in_array($_SESSION["role"], ['admin', 'coach'])) {
    $has_access = true;
}

if (!$has_access) {
    ob_end_clean();
    echo json_encode(['error' => 'Unauthorized access. Please log in as admin.', 'has_more' => false]);
    exit;
}

// Clear any output that might have been generated
ob_end_clean();

// Check authentication and refresh token if needed
require_once "calendar_token_refresh.php";
$access_token = getValidAccessToken();
if (!$access_token) {
    echo json_encode(['error' => 'Not authenticated. Please connect to Google Calendar first.', 'has_more' => false]);
    exit;
}

// Get calendar ID (defaults to the membership expiry calendar)
$calendar_id = $_SESSION['google_calendar_id'] ?? '27f081a445cb8c92b3aec742ff6001b802a79ab40061b2cb7a80e38328ed12c0@group.calendar.google.com';

// Get batch parameters
$start = intval($_POST['start'] ?? 0);
$batch_size = intval($_POST['batch_size'] ?? 10);

// Validate batch parameters - reduce batch size to avoid timeouts
if ($batch_size <= 0 || $batch_size > 20) {
    $batch_size = 5; // Reduced to 5 to avoid timeouts
}
if ($start < 0) {
    $start = 0;
}

try {
    // Get memberships for this batch
    $sql = "SELECT 
        u.id as user_id,
        u.first_name,
        u.last_name,
        u.email,
        am.id as membership_id,
        am.membership_type,
        am.end_date
    FROM users u
    INNER JOIN active_memberships am ON u.id = am.user_id
    WHERE am.end_date >= CURDATE()
    ORDER BY am.end_date ASC
    LIMIT ? OFFSET ?";
    
    $stmt = mysqli_prepare($link, $sql);
    if (!$stmt) {
        throw new Exception('Database prepare error: ' . mysqli_error($link));
    }
    
    mysqli_stmt_bind_param($stmt, "ii", $batch_size, $start);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    
    if (!$result) {
        mysqli_stmt_close($stmt);
        throw new Exception('Database query error: ' . mysqli_error($link));
    }
    
    $memberships = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $memberships[] = $row;
    }
    mysqli_stmt_close($stmt);
    
    // Check if there are more to process
    $total_sql = "SELECT COUNT(*) as total FROM active_memberships WHERE end_date >= CURDATE()";
    $total_result = mysqli_query($link, $total_sql);
    if (!$total_result) {
        throw new Exception('Database count error: ' . mysqli_error($link));
    }
    $total_row = mysqli_fetch_assoc($total_result);
    $total = $total_row['total'] ?? 0;
    $has_more = ($start + count($memberships)) < $total;
    
    $created = 0;
    $errors = 0;
    $error_details = [];
    
    // Process each membership in the batch
    foreach ($memberships as $membership) {
        try {
            // Check if event already exists
            $existing_event_id = getCalendarEventId($link, $membership['membership_id']);
            
            if ($existing_event_id) {
                // Delete old event first
                deleteCalendarEvent($access_token, $calendar_id, $existing_event_id);
            }
            
            // Prepare membership data in the format expected by createCalendarEventWithId
            $membership_data = [
                'first_name' => $membership['first_name'],
                'last_name' => $membership['last_name'],
                'email' => $membership['email'] ?? '',
                'membership_type' => $membership['membership_type'] ?? 'Membership',
                'end_date' => $membership['end_date'],
                'membership_id' => $membership['membership_id']
            ];
            
            // Create new event (or recreate if deleted)
            $result = createCalendarEventWithId($access_token, $membership_data, $calendar_id);
            if ($result['success'] && isset($result['event_id'])) {
                // Store the event ID
                storeCalendarEventId($link, $membership['membership_id'], $result['event_id']);
                $created++;
            } else {
                $errors++;
                $error_details[] = [
                    'member' => $membership['first_name'] . ' ' . $membership['last_name'],
                    'error' => $result['error'] ?? 'Unknown error'
                ];
                // Log error to file for debugging
                @file_put_contents(__DIR__ . '/calendar_sync_errors.log', date('Y-m-d H:i:s') . " - Failed to create event for {$membership['first_name']} {$membership['last_name']}: " . ($result['error'] ?? 'Unknown error') . "\n", FILE_APPEND);
            }
        } catch (Exception $e) {
            $errors++;
            $error_details[] = [
                'member' => $membership['first_name'] . ' ' . $membership['last_name'],
                'error' => 'Exception: ' . $e->getMessage()
            ];
        } catch (Error $e) {
            $errors++;
            $error_details[] = [
                'member' => $membership['first_name'] . ' ' . $membership['last_name'],
                'error' => 'Fatal error: ' . $e->getMessage()
            ];
        }
        
        // Small delay to avoid rate limiting and give server time to process
        usleep(200000); // 0.2 second delay between requests
    }
    
    mysqli_close($link);
    
    $response = [
        'success' => true,
        'processed' => count($memberships),
        'created' => $created,
        'errors' => $errors,
        'has_more' => $has_more,
        'total' => $total,
        'current' => $start + count($memberships)
    ];
    
    // Include error details for debugging (only first few to avoid large response)
    if ($errors > 0 && count($error_details) <= 3) {
        $response['error_details'] = $error_details;
    }
    
    echo json_encode($response);
    exit;
    
} catch (Exception $e) {
    if (isset($link) && $link) {
        @mysqli_close($link);
    }
    // Log to file, not stderr (to avoid "too big header" error)
    @file_put_contents(__DIR__ . '/calendar_sync_errors.log', date('Y-m-d H:i:s') . " - " . $e->getMessage() . "\n", FILE_APPEND);
    // Return JSON error
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage(),
        'has_more' => false
    ]);
    exit;
} catch (Error $e) {
    // Catch PHP 7+ errors (fatal errors, etc.)
    if (isset($link) && $link) {
        @mysqli_close($link);
    }
    @file_put_contents(__DIR__ . '/calendar_sync_errors.log', date('Y-m-d H:i:s') . " - FATAL: " . $e->getMessage() . " in " . $e->getFile() . ":" . $e->getLine() . "\n", FILE_APPEND);
    echo json_encode([
        'success' => false,
        'error' => 'Server error: ' . $e->getMessage(),
        'has_more' => false
    ]);
    exit;
}

/**
 * Create a calendar event for a membership expiry
 */
function createCalendarEvent($access_token, $membership, $calendar_id = '27f081a445cb8c92b3aec742ff6001b802a79ab40061b2cb7a80e38328ed12c0@group.calendar.google.com') {
    // Validate inputs
    if (empty($access_token)) {
        return 'Access token is empty';
    }
    
    if (empty($membership['first_name']) || empty($membership['last_name'])) {
        return 'Member name is missing';
    }
    
    if (empty($membership['end_date'])) {
        return 'Expiry date is missing';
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
    
    // Make API call to Google Calendar with timeout
    // Google Calendar API requires calendar IDs to be URL-encoded
    // For "primary", no encoding needed. For email-style IDs, use rawurlencode
    if ($calendar_id === 'primary' || empty($calendar_id)) {
        $encoded_calendar_id = 'primary';
    } else {
        // Use rawurlencode which properly encodes @ as %40 and other special chars
        $encoded_calendar_id = rawurlencode($calendar_id);
    }
    $url = "https://www.googleapis.com/calendar/v3/calendars/$encoded_calendar_id/events";
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 30); // 30 second timeout per request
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
        return true;
    } else {
        // Parse error response for better debugging
        $error_data = json_decode($response, true);
        $error_message = 'Unknown error';
        
        if (isset($error_data['error']['message'])) {
            $error_message = $error_data['error']['message'];
        } elseif ($curl_error) {
            $error_message = "CURL Error: $curl_error";
        } else {
            $error_message = "HTTP $http_code: " . substr($response, 0, 200);
        }
        
        // Log to file instead of stderr to avoid "too big header" error
        // Only log first error to avoid flooding logs
        static $error_logged = false;
        if (!$error_logged) {
            // Log to file instead of stderr to avoid "too big header" error
            // Only log first error to avoid flooding logs
            static $error_logged = false;
            if (!$error_logged) {
                @file_put_contents(__DIR__ . '/calendar_sync_errors.log', date('Y-m-d H:i:s') . " - Google Calendar API Error: HTTP $http_code - $error_message\n", FILE_APPEND);
                $error_logged = true;
            }
            $error_logged = true;
        }
        
        // Return error message instead of just false for better debugging
        return $error_message;
    }
}
?>

