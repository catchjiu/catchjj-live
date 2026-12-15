<?php
/**
 * Simple test endpoint to verify AJAX handler works without processing
 */
header('Content-Type: application/json');

// Disable error display
ini_set('display_errors', 0);
error_reporting(E_ALL);

try {
    session_start();
    
    // Check admin access
    $has_access = false;
    if (isset($_SESSION["admin_loggedin"]) && $_SESSION["admin_loggedin"] === true) {
        $has_access = true;
    } elseif (isset($_SESSION["id"]) && isset($_SESSION["role"]) && in_array($_SESSION["role"], ['admin', 'coach'])) {
        $has_access = true;
    }
    
    if (!$has_access) {
        echo json_encode(['error' => 'Unauthorized', 'has_more' => false]);
        exit;
    }
    
    // Check authentication
    $access_token = $_SESSION['google_calendar_token'] ?? null;
    if (!$access_token) {
        echo json_encode(['error' => 'Not authenticated', 'has_more' => false]);
        exit;
    }
    
    // Get batch parameters
    $start = intval($_POST['start'] ?? 0);
    $batch_size = intval($_POST['batch_size'] ?? 5);
    
    // Just return a test response without processing
    echo json_encode([
        'success' => true,
        'processed' => 0,
        'created' => 0,
        'errors' => 0,
        'has_more' => false,
        'total' => 0,
        'current' => 0,
        'message' => 'Test endpoint working - ready to process batches'
    ]);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage(),
        'has_more' => false
    ]);
} catch (Error $e) {
    echo json_encode([
        'success' => false,
        'error' => 'Fatal error: ' . $e->getMessage(),
        'has_more' => false
    ]);
}
?>

