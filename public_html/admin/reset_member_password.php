<?php
// Prevent any output before JSON response
ob_start();

// Disable error display to prevent HTML output
ini_set('display_errors', 0);
ini_set('display_startup_errors', 0);
error_reporting(E_ALL);

// Set content type to JSON
header('Content-Type: application/json');

// Function to send JSON response and exit
function sendJsonResponse($success, $message, $data = null, $statusCode = 200) {
    http_response_code($statusCode);
    $response = ['success' => $success, 'message' => $message];
    if ($data !== null) {
        $response = array_merge($response, $data);
    }
    echo json_encode($response);
    exit;
}

try {
    // Include the database config
    if (!file_exists("../db_config.php")) {
        sendJsonResponse(false, "Database configuration file not found", null, 500);
    }
    
    require_once "../db_config.php";
    
    // Check if database connection exists
    if (!isset($link) || !$link) {
        sendJsonResponse(false, "Database connection failed", null, 500);
    }
    
    // Start the session
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    // Check if the user is logged in and has permission
    if (!isset($_SESSION["admin_loggedin"]) || $_SESSION["admin_loggedin"] !== true || !in_array($_SESSION["role"], ['admin', 'coach'])) {
        sendJsonResponse(false, "Permission denied", null, 403);
    }

    // Check for a valid POST request
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        sendJsonResponse(false, "Invalid request method", null, 405);
    }
    
    if (empty($_POST['user_id']) || empty($_POST['email']) || empty($_POST['member_name'])) {
        sendJsonResponse(false, "Missing required parameters", null, 400);
    }

    $user_id = intval($_POST['user_id']);
    $email = trim($_POST['email']);
    $member_name = trim($_POST['member_name']);

    // Validate inputs
    if ($user_id <= 0) {
        sendJsonResponse(false, "Invalid user ID", null, 400);
    }
    
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        sendJsonResponse(false, "Invalid email format", null, 400);
    }

    // Verify the user exists and email matches
    $verify_sql = "SELECT id, email, first_name, last_name FROM users WHERE id = ? AND email = ?";
    $stmt = mysqli_prepare($link, $verify_sql);
    
    if (!$stmt) {
        sendJsonResponse(false, "Database error during verification", null, 500);
    }
    
    mysqli_stmt_bind_param($stmt, "is", $user_id, $email);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    
    if (mysqli_num_rows($result) === 0) {
        mysqli_stmt_close($stmt);
        sendJsonResponse(false, "User not found or email mismatch", null, 400);
    }
    
    $user_data = mysqli_fetch_assoc($result);
    mysqli_stmt_close($stmt);

    // Generate a secure temporary password
    function generateTemporaryPassword($length = 12) {
        $chars = 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789!@#$%^&*';
        $password = '';
        for ($i = 0; $i < $length; $i++) {
            $password .= $chars[random_int(0, strlen($chars) - 1)];
        }
        return $password;
    }

    $temp_password = generateTemporaryPassword();
    $hashed_password = password_hash($temp_password, PASSWORD_DEFAULT);

    // Update the user's password in the database
    $update_sql = "UPDATE users SET password_hash = ? WHERE id = ?";
    $stmt = mysqli_prepare($link, $update_sql);
    
    if (!$stmt) {
        sendJsonResponse(false, "Database error during password update", null, 500);
    }
    
    mysqli_stmt_bind_param($stmt, "si", $hashed_password, $user_id);
    
    if (!mysqli_stmt_execute($stmt)) {
        mysqli_stmt_close($stmt);
        sendJsonResponse(false, "Failed to update password in database", null, 500);
    }
    
    mysqli_stmt_close($stmt);
    
    // Send email with new password
    $to = $email;
    $subject = "Password Reset - Catch Jiu Jitsu Academy";
    
    $message = "
    Dear {$member_name},

    Your password has been reset by an administrator.

    Your new temporary password is: {$temp_password}

    Please log in with this password and change it immediately for security reasons.

    If you did not request this password reset, please contact the academy immediately.

    Best regards,
    Catch Jiu Jitsu Academy Team
    ";

    $headers = "From: noreply@catchjiujitsu.com\r\n";
    $headers .= "Reply-To: noreply@catchjiujitsu.com\r\n";
    $headers .= "Content-Type: text/plain; charset=UTF-8\r\n";

    // Attempt to send email
    $email_sent = mail($to, $subject, $message, $headers);
    
    if ($email_sent) {
        sendJsonResponse(true, "Password reset successful. New password has been sent to the member's email.", [
            'temp_password' => $temp_password
        ]);
    } else {
        // Password was updated but email failed
        sendJsonResponse(true, "Password reset successful, but email delivery failed. Temporary password: " . $temp_password, [
            'temp_password' => $temp_password,
            'email_failed' => true
        ]);
    }

} catch (Exception $e) {
    // Log the error for debugging
    error_log("Password reset error: " . $e->getMessage());
    
    // Return a clean JSON error response
    sendJsonResponse(false, "An unexpected error occurred during password reset", null, 500);
} catch (Error $e) {
    // Log the error for debugging
    error_log("Password reset fatal error: " . $e->getMessage());
    
    // Return a clean JSON error response
    sendJsonResponse(false, "A fatal error occurred during password reset", null, 500);
}

// Clean any output buffer and ensure only JSON is sent
ob_end_clean();
?>
