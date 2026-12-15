<?php
/**
 * API Endpoint: Check Authentication Status
 * 
 * Returns whether the current user is logged in
 */

// Start session
session_start();

// Set headers FIRST to prevent any redirects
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

// Include session manager directly (not middleware which might redirect)
require_once __DIR__ . '/../session_manager.php';
require_once __DIR__ . '/../db_config.php';

// Check if user is logged in
$isLoggedIn = isLoggedIn();

if ($isLoggedIn) {
    // Get user's default language from database
    $default_language = 'en'; // Default fallback
    $user_id = $_SESSION['id'] ?? null;
    
    if ($user_id && isset($link)) {
        $sql_lang = "SELECT default_language FROM users WHERE id = ?";
        if ($stmt_lang = mysqli_prepare($link, $sql_lang)) {
            mysqli_stmt_bind_param($stmt_lang, "i", $user_id);
            mysqli_stmt_execute($stmt_lang);
            $result_lang = mysqli_stmt_get_result($stmt_lang);
            if ($row_lang = mysqli_fetch_assoc($result_lang)) {
                $default_language = $row_lang['default_language'] ?? 'en';
            }
            mysqli_stmt_close($stmt_lang);
        }
    }
    
    echo json_encode([
        'success' => true,
        'authenticated' => true,
        'user' => [
            'id' => $_SESSION['id'] ?? null,
            'name' => $_SESSION['full_name'] ?? null,
            'email' => $_SESSION['email'] ?? null,
            'role' => $_SESSION['role'] ?? null,
            'memberType' => $_SESSION['member_type'] ?? 'adult',
            'defaultLanguage' => $default_language
        ]
    ]);
} else {
    http_response_code(401);
    echo json_encode([
        'success' => true,
        'authenticated' => false
    ]);
}
?>




