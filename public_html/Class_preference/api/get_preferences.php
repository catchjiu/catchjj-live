<?php
/**
 * API Endpoint: Get Class Preferences
 * Retrieves the logged-in user's class time preferences
 */

// Start session
session_start();

// Include database configuration
require_once __DIR__ . '/../../db_config.php';
require_once __DIR__ . '/../../session_manager.php';

// Set headers for JSON response
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');
header('Access-Control-Allow-Credentials: true');

// Handle preflight OPTIONS request
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

// Only allow GET requests
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

// Check if user is logged in
if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Please log in to view preferences']);
    exit;
}

$user_id = $_SESSION['id'];

try {
    if (!$link) {
        throw new Exception('Database connection not available');
    }

    // Get preferences for the logged-in user
    $sql = "SELECT monday_time, tuesday_time, thursday_time, created_at, updated_at FROM class_preferences WHERE user_id = ?";
    $stmt = mysqli_prepare($link, $sql);
    
    if (!$stmt) {
        throw new Exception('Failed to prepare statement: ' . mysqli_error($link));
    }
    
    mysqli_stmt_bind_param($stmt, "i", $user_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    
    if ($row = mysqli_fetch_assoc($result)) {
        echo json_encode([
            'success' => true,
            'preferences' => [
                'monday_time' => $row['monday_time'],
                'tuesday_time' => $row['tuesday_time'],
                'thursday_time' => $row['thursday_time'],
                'created_at' => $row['created_at'],
                'updated_at' => $row['updated_at']
            ]
        ]);
    } else {
        // No preferences found
        echo json_encode([
            'success' => true,
            'preferences' => null,
            'message' => 'No preferences set yet'
        ]);
    }
    
    mysqli_stmt_close($stmt);
    
} catch (Exception $e) {
    http_response_code(500);
    error_log("Class Preference Get API error: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'An error occurred while retrieving preferences. Please try again.'
    ]);
}
?>

