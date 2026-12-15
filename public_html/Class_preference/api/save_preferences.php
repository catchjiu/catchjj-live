<?php
/**
 * API Endpoint: Save Class Preferences
 * Handles saving member class time preferences
 */

// Start session
session_start();

// Include database configuration
require_once __DIR__ . '/../../db_config.php';
require_once __DIR__ . '/../../session_manager.php';

// Set headers for JSON response
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');
header('Access-Control-Allow-Credentials: true');

// Handle preflight OPTIONS request
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

// Only allow POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

// Check if user is logged in
if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Please log in to save preferences']);
    exit;
}

$user_id = $_SESSION['id'];

try {
    if (!$link) {
        throw new Exception('Database connection not available');
    }

    // Get JSON data
    $data = json_decode(file_get_contents('php://input'), true);
    
    $monday_time = isset($data['monday_time']) ? trim($data['monday_time']) : null;
    $tuesday_time = isset($data['tuesday_time']) ? trim($data['tuesday_time']) : null;
    $thursday_time = isset($data['thursday_time']) ? trim($data['thursday_time']) : null;
    
    // Validate time values (should be '19:00', '19:30', or empty/null)
    $valid_times = ['19:00', '19:30', ''];
    if ($monday_time !== null && !in_array($monday_time, $valid_times)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Invalid Monday time']);
        exit;
    }
    if ($tuesday_time !== null && !in_array($tuesday_time, $valid_times)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Invalid Tuesday time']);
        exit;
    }
    if ($thursday_time !== null && !in_array($thursday_time, $valid_times)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Invalid Thursday time']);
        exit;
    }
    
    // Convert empty strings to NULL for database
    $monday_time = ($monday_time === '') ? null : $monday_time;
    $tuesday_time = ($tuesday_time === '') ? null : $tuesday_time;
    $thursday_time = ($thursday_time === '') ? null : $thursday_time;
    
    // Check if preferences already exist for this user
    $check_sql = "SELECT id FROM class_preferences WHERE user_id = ?";
    $check_stmt = mysqli_prepare($link, $check_sql);
    mysqli_stmt_bind_param($check_stmt, "i", $user_id);
    mysqli_stmt_execute($check_stmt);
    $check_result = mysqli_stmt_get_result($check_stmt);
    $exists = mysqli_num_rows($check_result) > 0;
    mysqli_stmt_close($check_stmt);
    
    if ($exists) {
        // Update existing preferences
        $sql = "UPDATE class_preferences SET monday_time = ?, tuesday_time = ?, thursday_time = ? WHERE user_id = ?";
        $stmt = mysqli_prepare($link, $sql);
        
        if (!$stmt) {
            throw new Exception('Failed to prepare update statement: ' . mysqli_error($link));
        }
        
        mysqli_stmt_bind_param($stmt, "sssi", $monday_time, $tuesday_time, $thursday_time, $user_id);
        
        if (!mysqli_stmt_execute($stmt)) {
            throw new Exception('Failed to execute update statement: ' . mysqli_stmt_error($stmt));
        }
        
        mysqli_stmt_close($stmt);
    } else {
        // Insert new preferences
        $sql = "INSERT INTO class_preferences (user_id, monday_time, tuesday_time, thursday_time) VALUES (?, ?, ?, ?)";
        $stmt = mysqli_prepare($link, $sql);
        
        if (!$stmt) {
            throw new Exception('Failed to prepare insert statement: ' . mysqli_error($link));
        }
        
        mysqli_stmt_bind_param($stmt, "isss", $user_id, $monday_time, $tuesday_time, $thursday_time);
        
        if (!mysqli_stmt_execute($stmt)) {
            throw new Exception('Failed to execute insert statement: ' . mysqli_stmt_error($stmt));
        }
        
        mysqli_stmt_close($stmt);
    }
    
    echo json_encode([
        'success' => true,
        'message' => 'Preferences saved successfully!'
    ]);
    
} catch (Exception $e) {
    http_response_code(500);
    error_log("Class Preference Save API error: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'An error occurred while saving preferences. Please try again.'
    ]);
}
?>

