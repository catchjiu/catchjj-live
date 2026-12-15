<?php
/**
 * Simple test endpoint to verify AJAX handler is working
 */
header('Content-Type: application/json');

// Disable error display
ini_set('display_errors', 0);
error_reporting(E_ALL);

try {
    session_start();
    
    $response = [
        'success' => true,
        'message' => 'AJAX endpoint is accessible',
        'session_id' => session_id(),
        'has_admin_access' => isset($_SESSION["admin_loggedin"]) || (isset($_SESSION["role"]) && in_array($_SESSION["role"], ['admin', 'coach'])),
        'has_calendar_token' => isset($_SESSION['google_calendar_token']),
        'calendar_id' => $_SESSION['google_calendar_id'] ?? '27f081a445cb8c92b3aec742ff6001b802a79ab40061b2cb7a80e38328ed12c0@group.calendar.google.com'
    ];
    
    echo json_encode($response);
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
?>

