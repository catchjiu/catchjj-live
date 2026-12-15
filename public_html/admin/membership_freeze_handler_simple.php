<?php
// Simple Membership Freeze Handler - Test Version
require_once "../db_config.php";
session_start();
require_once "admin_auth.php";
requireAdminAccess(["admin"]);

header('Content-Type: application/json');

// Test endpoint
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    echo json_encode([
        'success' => true, 
        'message' => 'Simple freeze handler is working',
        'timestamp' => date('Y-m-d H:i:s')
    ]);
    exit;
}

// Handle POST requests
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'bulk_freeze') {
        echo json_encode([
            'success' => true,
            'message' => 'Bulk freeze test successful',
            'action' => $action
        ]);
    } elseif ($action === 'individual_freeze') {
        echo json_encode([
            'success' => true,
            'message' => 'Individual freeze test successful',
            'action' => $action
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'message' => 'Invalid action: ' . $action
        ]);
    }
    exit;
}

// Default response
echo json_encode([
    'success' => false,
    'message' => 'Invalid request method'
]);
?>
