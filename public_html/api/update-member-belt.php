<?php
/**
 * API Endpoint: Update Member Belt Color
 * POST { user_id, belt_color }
 */

require_once '../db_config.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

$allowed_belts = [
    'White', 'Yellow', 'Orange', 'Green', 'Blue', 'Grey', 'Purple', 'Brown', 'Black',
    'Grey-White', 'Grey-Black',
    'Yellow-White', 'Yellow-Black',
    'Green-White', 'Green-Black',
    'Orange-White', 'Orange-Black',
];

try {
    if (!$link) {
        throw new Exception('Database connection not available');
    }

    $body = json_decode(file_get_contents('php://input'), true) ?? [];
    $user_id = isset($body['user_id']) ? (int) $body['user_id'] : 0;
    $belt_color = trim((string) ($body['belt_color'] ?? ''));

    if ($user_id <= 0) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'user_id is required']);
        exit;
    }

    if (!in_array($belt_color, $allowed_belts, true)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Invalid belt color']);
        exit;
    }

    $sql = 'UPDATE users SET belt_color = ? WHERE id = ?';
    if ($stmt = mysqli_prepare($link, $sql)) {
        mysqli_stmt_bind_param($stmt, 'si', $belt_color, $user_id);
        $ok = mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);

        if ($ok) {
            echo json_encode(['success' => true, 'belt_color' => $belt_color]);
        } else {
            throw new Exception('Update failed');
        }
    } else {
        throw new Exception('Could not prepare statement');
    }
} catch (Exception $e) {
    error_log('Error in api/update-member-belt.php: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'An error occurred']);
}
