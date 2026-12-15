<?php
/**
 * API Endpoint: Login for Class Preference App
 * Handles user authentication via email and password
 */

// Start session
session_start();

// Include database configuration
require_once __DIR__ . '/../../db_config.php';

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
    
    // Prepare a select statement
    $sql = "SELECT id, first_name, last_name, email, password_hash, role FROM users WHERE email = ?";
    
    if ($stmt = mysqli_prepare($link, $sql)) {
        mysqli_stmt_bind_param($stmt, "s", $email);
        
        if (mysqli_stmt_execute($stmt)) {
            mysqli_stmt_store_result($stmt);
            
            // Check if email exists
            if (mysqli_stmt_num_rows($stmt) == 1) {
                // Bind result variables
                mysqli_stmt_bind_result($stmt, $id, $first_name, $last_name, $email_from_db, $hashed_password, $role);
                
                if (mysqli_stmt_fetch($stmt)) {
                    // Verify password
                    if (password_verify($password, $hashed_password)) {
                        // Password is correct, create session
                        require_once __DIR__ . '/../../session_manager.php';
                        
                        // Start session if not already started
                        if (session_status() === PHP_SESSION_NONE) {
                            session_start();
                        }
                        
                        // Create standardized session
                        createStandardizedSession($id, $first_name, $last_name, $email_from_db, $role, false);
                        
                        echo json_encode([
                            'success' => true,
                            'message' => 'Login successful',
                            'user' => [
                                'id' => $id,
                                'name' => trim($first_name . ' ' . $last_name),
                                'email' => $email_from_db,
                                'role' => $role
                            ]
                        ]);
                    } else {
                        http_response_code(401);
                        echo json_encode(['success' => false, 'message' => 'Invalid email or password']);
                    }
                }
            } else {
                http_response_code(401);
                echo json_encode(['success' => false, 'message' => 'Invalid email or password']);
            }
        } else {
            throw new Exception('Failed to execute statement');
        }
        
        mysqli_stmt_close($stmt);
    } else {
        throw new Exception('Failed to prepare statement');
    }
    
} catch (Exception $e) {
    http_response_code(500);
    error_log("Class Preference Login API error: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'An error occurred. Please try again later.'
    ]);
}
?>

