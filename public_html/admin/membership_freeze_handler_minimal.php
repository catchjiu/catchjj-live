<?php
// Minimal test handler
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    echo json_encode(['success' => true, 'message' => 'Minimal handler working']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? 'unknown';
    echo json_encode(['success' => true, 'action' => $action, 'message' => 'POST received']);
    exit;
}

echo json_encode(['success' => false, 'message' => 'Invalid method']);
?>
