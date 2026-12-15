<?php
/**
 * API Endpoint: Set Language Preference
 * Updates the user's default_language in the database
 */

// Start session
session_start();

// Set headers for JSON response and CORS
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

// Include database configuration and session manager
require_once __DIR__ . '/../db_config.php';
require_once __DIR__ . '/../session_manager.php';

// Check if user is logged in
if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Not authenticated']);
    exit;
}

try {
    if (!$link) {
        throw new Exception('Database connection not available');
    }

    // Get JSON data
    $data = json_decode(file_get_contents('php://input'), true);
    $lang = isset($data['lang']) ? trim($data['lang']) : '';

    // Validate language
    if (!in_array($lang, ['en', 'zh', 'ja'])) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Invalid language. Must be "en", "zh", or "ja"']);
        exit;
    }

    // Get user ID from session
    $user_id = $_SESSION['id'] ?? null;
    if (!$user_id) {
        throw new Exception('User ID not found in session');
    }

    // Update user's default language in database
    $sql = "UPDATE users SET default_language = ? WHERE id = ?";
    $stmt = mysqli_prepare($link, $sql);
    
    if (!$stmt) {
        throw new Exception('Failed to prepare statement: ' . mysqli_error($link));
    }
    
    mysqli_stmt_bind_param($stmt, "si", $lang, $user_id);
    
    if (!mysqli_stmt_execute($stmt)) {
        throw new Exception('Failed to execute statement: ' . mysqli_stmt_error($stmt));
    }
    
    mysqli_stmt_close($stmt);

    // Also update session language
    $_SESSION['lang'] = $lang;

    echo json_encode([
        'success' => true,
        'message' => 'Language preference updated successfully',
        'language' => $lang
    ]);

} catch (Exception $e) {
    http_response_code(500);
    error_log("Set Language API error: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'An error occurred. Please try again later.'
    ]);
}
?>



