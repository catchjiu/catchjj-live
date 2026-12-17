<?php
/**
 * API Endpoint: Login
 * 
 * Handles user authentication via email and password
 */

// Start session
session_start();

// Include database configuration
require_once __DIR__ . '/../db_config.php';
require_once __DIR__ . '/../includes/user_account_helpers.php';
require_once __DIR__ . '/../includes/trial_auth.php';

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

try {
    if (!$link) {
        throw new Exception('Database connection not available');
    }

    // Get JSON data
    $data = json_decode(file_get_contents('php://input'), true);
    
    $email = isset($data['email']) ? trim($data['email']) : '';
    $password = isset($data['password']) ? trim($data['password']) : '';
    
    // Validate input
    if (empty($email)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Please enter your email']);
        exit;
    }
    
    if (empty($password)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Please enter your password']);
        exit;
    }

    require_once __DIR__ . '/../session_manager.php';

    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    $user = authenticateUserByIdentifier($link, $email, $password);

    if ($user) {
        $status_stmt = mysqli_prepare($link, 'SELECT account_status FROM users WHERE id = ? LIMIT 1');
        if ($status_stmt) {
            $uid = (int)$user['id'];
            mysqli_stmt_bind_param($status_stmt, 'i', $uid);
            mysqli_stmt_execute($status_stmt);
            $status_row = mysqli_fetch_assoc(mysqli_stmt_get_result($status_stmt));
            mysqli_stmt_close($status_stmt);
            if (($status_row['account_status'] ?? 'active') === 'inactive') {
                http_response_code(403);
                echo json_encode(['success' => false, 'message' => 'This account has been deactivated. Contact the gym to reactivate.']);
                exit;
            }
        }

        createStandardizedSession(
            (int) $user['id'],
            $user['first_name'],
            $user['last_name'],
            $user['email'],
            $user['role'],
            false
        );

        if (!empty($user['member_type'])) {
            $_SESSION['member_type'] = $user['member_type'];
        }

        echo json_encode([
            'success' => true,
            'message' => 'Login successful',
            'user' => [
                'id' => (int) $user['id'],
                'name' => trim($user['first_name'] . ' ' . $user['last_name']),
                'email' => $user['email'],
                'username' => $user['username'] ?? null,
                'role' => $user['role'],
                'memberType' => $user['member_type'] ?? 'adult'
            ]
        ]);
    } else {
        $trial = trial_authenticate($link, $email, $password);
        if ($trial) {
            trial_create_session($trial);
            echo json_encode([
                'success' => true,
                'message' => 'Login successful',
                'account' => 'trial',
                'trial_member_id' => (int) $trial['id'],
                'redirect' => '/trial-dashboard.php',
                'user' => [
                    'name' => trim(($trial['first_name'] ?? '') . ' ' . ($trial['last_name'] ?? '')),
                    'email' => $trial['email'] ?? '',
                    'account' => 'trial',
                    'memberType' => $trial['member_type'] ?? 'adult',
                    'redirect' => '/trial-dashboard.php',
                ]
            ]);
        } else {
            http_response_code(401);
            echo json_encode(['success' => false, 'message' => 'Invalid email or password']);
        }
    }

} catch (Exception $e) {
    error_log("Error in api/login.php: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'An error occurred during login',
        'error' => $e->getMessage()
    ]);
}
?>
