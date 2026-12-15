<?php
/**
 * API: Admin / coach login for staff apps
 */

require_once __DIR__ . '/../db_config.php';
require_once __DIR__ . '/../session_manager.php';
require_once __DIR__ . '/../includes/user_account_helpers.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');
header('Access-Control-Allow-Credentials: true');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(200); exit; }
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

try {
    if (!$link) {
        throw new Exception('Database connection not available');
    }

    $data = json_decode(file_get_contents('php://input'), true);
    $identifier = trim($data['email'] ?? $data['username'] ?? $data['identifier'] ?? '');
    $password   = (string)($data['password'] ?? '');

    if ($identifier === '') {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Please enter your email or username']);
        exit;
    }
    if ($password === '') {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Please enter your password']);
        exit;
    }

    $user = authenticateUserByIdentifier($link, $identifier, $password);
    if (!$user || empty($user['password_hash']) || !password_verify($password, $user['password_hash'])) {
        http_response_code(401);
        echo json_encode(['success' => false, 'message' => 'Invalid email or password']);
        exit;
    }

    if (!in_array($user['role'] ?? '', ['admin', 'coach'], true)) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Access denied. Staff accounts only.']);
        exit;
    }

    createStandardizedSession(
        (int)$user['id'],
        $user['first_name'],
        $user['last_name'],
        $user['email'],
        $user['role'],
        true
    );

    echo json_encode([
        'success' => true,
        'message' => 'Login successful',
        'user'    => [
            'id'    => (int)$user['id'],
            'name'  => trim($user['first_name'] . ' ' . $user['last_name']),
            'email' => $user['email'],
            'role'  => $user['role'],
        ],
    ]);

} catch (Exception $e) {
    error_log('admin-login.php: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'An error occurred during login']);
}
