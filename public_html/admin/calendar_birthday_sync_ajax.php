<?php
/**
 * AJAX Handler for Birthday Calendar Sync
 * Processes member birthdays in batches to avoid timeouts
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

// Check admin access manually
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

// Validate batch parameters
if ($batch_size <= 0 || $batch_size > 20) {
    $batch_size = 5; // Reduced to 5 to avoid timeouts
}
if ($start < 0) {
    $start = 0;
}

try {
    // Get members with birthdays who have had an active membership before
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
    ORDER BY u.first_name, u.last_name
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
    
    $members = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $members[] = $row;
    }
    mysqli_stmt_close($stmt);
    
    // Check if there are more to process
    $total_sql = "SELECT COUNT(DISTINCT u.id) as total 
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
            )";
    $total_result = mysqli_query($link, $total_sql);
    if (!$total_result) {
        throw new Exception('Database count error: ' . mysqli_error($link));
    }
    $total_row = mysqli_fetch_assoc($total_result);
    $total = $total_row['total'] ?? 0;
    $has_more = ($start + count($members)) < $total;
    
    $created = 0;
    $errors = 0;
    $error_details = [];
    
    // Process each member in the batch
    foreach ($members as $member) {
        try {
            // Check if event already exists
            $existing_event_id = getBirthdayEventId($link, $member['user_id']);
            
            if ($existing_event_id) {
                // Delete old event first
                deleteCalendarEvent($access_token, $calendar_id, $existing_event_id);
            }
            
            // Create new birthday event
            $result = createBirthdayCalendarEvent($access_token, $member, $calendar_id);
            if ($result['success'] && isset($result['event_id'])) {
                // Store the event ID
                $stored = storeBirthdayEventId($link, $member['user_id'], $result['event_id']);
                if ($stored) {
                    $created++;
                } else {
                    $errors++;
                    $error_msg = 'Failed to store event ID in database';
                    $error_details[] = [
                        'member' => $member['first_name'] . ' ' . $member['last_name'],
                        'error' => $error_msg
                    ];
                    @file_put_contents(__DIR__ . '/calendar_sync_errors.log', date('Y-m-d H:i:s') . " - Failed to store birthday event ID for {$member['first_name']} {$member['last_name']}: Event created but ID not stored\n", FILE_APPEND);
                }
            } else {
                $errors++;
                $error_msg = $result['error'] ?? 'Unknown error';
                $error_details[] = [
                    'member' => $member['first_name'] . ' ' . $member['last_name'],
                    'error' => $error_msg
                ];
                // Log error to file for debugging
                @file_put_contents(__DIR__ . '/calendar_sync_errors.log', date('Y-m-d H:i:s') . " - Failed to create birthday event for {$member['first_name']} {$member['last_name']} (DOB: {$member['dob']}): " . $error_msg . "\n", FILE_APPEND);
            }
        } catch (Exception $e) {
            $errors++;
            $error_details[] = [
                'member' => $member['first_name'] . ' ' . $member['last_name'],
                'error' => 'Exception: ' . $e->getMessage()
            ];
        } catch (Error $e) {
            $errors++;
            $error_details[] = [
                'member' => $member['first_name'] . ' ' . $member['last_name'],
                'error' => 'Fatal error: ' . $e->getMessage()
            ];
        }
        
        // Small delay to avoid rate limiting
        usleep(200000); // 0.2 second delay between requests
    }
    
    mysqli_close($link);
    
    $response = [
        'success' => true,
        'processed' => count($members),
        'created' => $created,
        'errors' => $errors,
        'has_more' => $has_more,
        'total' => $total,
        'current' => $start + count($members)
    ];
    
    // Include error details for debugging (include more details)
    if ($errors > 0) {
        $response['error_details'] = array_slice($error_details, 0, 10); // Include first 10 errors
        // Log summary
        @file_put_contents(__DIR__ . '/calendar_sync_errors.log', date('Y-m-d H:i:s') . " - Birthday sync batch: $created created, $errors errors out of " . count($members) . " processed\n", FILE_APPEND);
    }
    
    // Always include a summary message
    if ($created === 0 && $errors > 0) {
        $response['warning'] = 'No events were created. Check error_details for more information.';
    }
    
    echo json_encode($response);
    exit;
    
} catch (Exception $e) {
    if (isset($link) && $link) {
        @mysqli_close($link);
    }
    // Log to file, not stderr
    @file_put_contents(__DIR__ . '/calendar_sync_errors.log', date('Y-m-d H:i:s') . " - " . $e->getMessage() . "\n", FILE_APPEND);
    // Return JSON error
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage(),
        'has_more' => false
    ]);
    exit;
} catch (Error $e) {
    // Catch PHP 7+ errors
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

