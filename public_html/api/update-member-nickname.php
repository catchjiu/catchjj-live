<?php
/**
 * API Endpoint: Update Member Nickname
 * POST { user_id, nickname }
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

try {
    if (!$link) {
        throw new Exception('Database connection not available');
    }

    $body = json_decode(file_get_contents('php://input'), true) ?? [];
    $user_id = isset($body['user_id']) ? (int)$body['user_id'] : 0;
    $nickname = trim((string)($body['nickname'] ?? ''));

    if ($user_id <= 0) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'user_id is required']);
        exit;
    }

    if ($nickname === '') {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'nickname is required']);
        exit;
    }

    if (mb_strlen($nickname) > 50) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'nickname is too long']);
        exit;
    }

    $sql = 'UPDATE users SET nickname = ? WHERE id = ?';
    if ($stmt = mysqli_prepare($link, $sql)) {
        mysqli_stmt_bind_param($stmt, 'si', $nickname, $user_id);
        $ok = mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);

        if ($ok) {
            echo json_encode(['success' => true, 'nickname' => $nickname]);
        } else {
            throw new Exception('Update failed');
        }
    } else {
        throw new Exception('Could not prepare statement');
    }
} catch (Exception $e) {
    error_log('Error in api/update-member-nickname.php: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'An error occurred']);
}
