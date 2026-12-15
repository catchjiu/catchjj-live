<?php
// Set the Content-Type header to application/json
header('Content-Type: application/json');

// Start output buffering to prevent "headers already sent" errors
ob_start();

// IMPORTANT: Include the database configuration file BEFORE session_start()
require_once "../db_config.php";

session_start();

// Check if the user is logged in and is an admin or coach.
// This is crucial for securing the API endpoint.
if(!isset($_SESSION["admin_loggedin"]) || $_SESSION["admin_loggedin"] !== true || !in_array($_SESSION["role"], ['admin', 'coach'])){
    http_response_code(401);
    echo json_encode(["status" => "error", "message" => "Unauthorized"]);
    exit;
}

// Check if database connection was successful
if (mysqli_connect_errno()) {
    error_log("Database connection failed: " . mysqli_connect_error());
    echo json_encode(["status" => "error", "message" => "Database connection failed."]);
    exit;
}

// --- Handle GET request for fetching attendance (all signed-up members) ---
if ($_SERVER["REQUEST_METHOD"] === "GET" && isset($_GET['class_id']) && isset($_GET['date'])) {
    $class_id = $_GET['class_id'];
    $date = $_GET['date'];

    $attendance = [];

    // All regular members booked for this class (checked-in or not)
    $regular_sql = "SELECT 
                        b.id AS booking_id,
                        b.attended,
                        u.first_name,
                        u.last_name,
                        u.profile_picture_url,
                        'regular' as member_type
                    FROM bookings b
                    JOIN users u ON b.user_id = u.id
                    WHERE b.class_id = ? AND b.booking_date = ?
                    ORDER BY b.attended DESC, u.last_name ASC";

    if ($stmt = mysqli_prepare($link, $regular_sql)) {
        mysqli_stmt_bind_param($stmt, "is", $class_id, $date);
        if (mysqli_stmt_execute($stmt)) {
            $result = mysqli_stmt_get_result($stmt);
            while ($row = mysqli_fetch_assoc($result)) {
                $row['member_name'] = trim($row['first_name'] . ' ' . $row['last_name']);
                $profile_pic = 'https://placehold.co/100x100/e2e8f0/333333?text=Pic';
                if (!empty($row['profile_picture_url'])) {
                    $correct_path = '../' . $row['profile_picture_url'];
                    if (file_exists($correct_path)) {
                        $profile_pic = $correct_path;
                    }
                }
                $row['profile_picture_url'] = $profile_pic;
                $attendance[] = $row;
            }
        } else {
            error_log("Failed to execute attendance query: " . mysqli_error($link));
        }
        mysqli_stmt_close($stmt);
    }

    // Trial members booked for this class
    $trial_sql = "SELECT
                      tb.id AS booking_id,
                      0 as attended,
                      tm.first_name,
                      tm.last_name,
                      NULL as profile_picture_url,
                      'trial' as member_type
                  FROM trial_bookings tb
                  JOIN trial_members tm ON tb.trial_member_id = tm.id
                  WHERE tb.class_id = ? AND tb.booking_date = ? AND tb.status = 'scheduled'
                  ORDER BY tm.last_name ASC";

    if ($stmt = mysqli_prepare($link, $trial_sql)) {
        mysqli_stmt_bind_param($stmt, "is", $class_id, $date);
        if (mysqli_stmt_execute($stmt)) {
            $result = mysqli_stmt_get_result($stmt);
            while ($row = mysqli_fetch_assoc($result)) {
                $row['member_name'] = trim($row['first_name'] . ' ' . $row['last_name']);
                $row['profile_picture_url'] = 'https://placehold.co/100x100/fbbf24/000000?text=TRIAL';
                $attendance[] = $row;
            }
        } else {
            error_log("Failed to execute trial attendance query: " . mysqli_error($link));
        }
        mysqli_stmt_close($stmt);
    }

    echo json_encode(["status" => "success", "data" => $attendance]);
} 
// Handle cases where the request is not a GET or missing parameters
else {
    http_response_code(400); // Bad Request
    echo json_encode(["status" => "error", "message" => "Invalid request method or missing parameters."]);
}

mysqli_close($link);
?>

