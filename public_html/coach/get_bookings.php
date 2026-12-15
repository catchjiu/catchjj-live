<?php
// Set the content type to JSON
header('Content-Type: application/json');

// Start the session to verify login status
session_start();

// Debug: Check if session is working
// error_log("get_bookings.php - Session ID: " . session_id());
// error_log("get_bookings.php - Session data: " . print_r($_SESSION, true));



// Check if the user is logged in and is an admin or coach.
if(!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true || ($_SESSION["role"] !== 'admin' && $_SESSION["role"] !== 'coach')){
    echo json_encode(['status' => 'error', 'message' => 'Authentication required.']);
    exit;
}

// Include the database configuration file
require_once "../db_config.php";



// Get parameters from the request
$class_id = filter_input(INPUT_GET, 'class_id', FILTER_VALIDATE_INT);
$date = filter_input(INPUT_GET, 'date', FILTER_SANITIZE_FULL_SPECIAL_CHARS);



if (!$class_id || !$date) {
    echo json_encode(['status' => 'error', 'message' => 'Invalid parameters.']);
    exit;
}

// --- Fetch Bookings (Regular Members + Trial Members) ---
$regular_bookings_sql = "SELECT 
            b.id AS booking_id,
            CONCAT(u.first_name, ' ', u.last_name) AS member_name,
            u.profile_picture_url,
            b.status,
            'regular' as booking_type
        FROM bookings b
        JOIN users u ON b.user_id = u.id
        WHERE b.class_id = ? AND b.booking_date = ?";

$trial_bookings_sql = "SELECT 
            tb.id AS booking_id,
            CONCAT(tm.first_name, ' ', tm.last_name) AS member_name,
            NULL as profile_picture_url,
            tb.status,
            'trial' as booking_type
        FROM trial_bookings tb
        JOIN trial_members tm ON tb.trial_member_id = tm.id
        WHERE tb.class_id = ? AND tb.booking_date = ? AND tb.status = 'scheduled'";

$bookings = [];

// Fetch regular bookings
if ($stmt = mysqli_prepare($link, $regular_bookings_sql)) {
    mysqli_stmt_bind_param($stmt, "is", $class_id, $date);
    if (mysqli_stmt_execute($stmt)) {
        $result = mysqli_stmt_get_result($stmt);
        while ($row = mysqli_fetch_assoc($result)) {
            $profile_pic = 'https://placehold.co/100x100/e2e8f0/333333?text=Pic'; // Default placeholder
            
            if (!empty($row['profile_picture_url'])) {
                // The path from the DB is relative to the root.
                // This script is in the 'coach' directory, so we go up one level.
                $correct_path = '../' . $row['profile_picture_url'];

                if (file_exists($correct_path)) {
                    $profile_pic = $correct_path;
                } else {
                    // If file doesn't exist, use a placeholder
                    $profile_pic = 'https://placehold.co/100x100/e2e8f0/333333?text=Pic';
                }
            }
            $row['profile_picture_url'] = $profile_pic;
            $bookings[] = $row;
        }
    } else {
        error_log("Failed to execute regular bookings query: " . mysqli_error($link));
    }
    mysqli_stmt_close($stmt);
}

// Fetch trial bookings
if ($stmt = mysqli_prepare($link, $trial_bookings_sql)) {
    mysqli_stmt_bind_param($stmt, "is", $class_id, $date);
    if (mysqli_stmt_execute($stmt)) {
        $result = mysqli_stmt_get_result($stmt);
        while ($row = mysqli_fetch_assoc($result)) {
            // Trial members get a different placeholder
            $row['profile_picture_url'] = 'https://placehold.co/100x100/fbbf24/000000?text=TRIAL';
            $bookings[] = $row;
        }
    } else {
        error_log("Failed to execute trial bookings query: " . mysqli_error($link));
    }
    mysqli_stmt_close($stmt);
}

// Sort all bookings by member name
usort($bookings, function($a, $b) {
    return strcmp($a['member_name'], $b['member_name']);
});

mysqli_close($link);
echo json_encode(['status' => 'success', 'data' => $bookings]);
?>
