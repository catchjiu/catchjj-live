<?php
/**
 * API Endpoint: Get Member Lists by Preferences
 * Returns lists of members grouped by their preference selections (admin only)
 */

// Start session
session_start();

// Include database configuration
require_once __DIR__ . '/../../db_config.php';
require_once __DIR__ . '/../../session_manager.php';

// Set headers for JSON response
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

// Check if user is logged in and is admin/coach
if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Please log in']);
    exit;
}

// Check if user is admin or coach
$user_role = $_SESSION['role'] ?? '';
if (!in_array($user_role, ['admin', 'coach'])) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Access denied. Admin or coach role required.']);
    exit;
}

try {
    if (!$link) {
        throw new Exception('Database connection not available');
    }

    $member_lists = [
        'monday' => [
            '19:00' => [],
            '19:30' => [],
            'no_preference' => []
        ],
        'tuesday' => [
            '19:00' => [],
            '19:30' => [],
            'no_preference' => []
        ],
        'thursday' => [
            '19:00' => [],
            '19:30' => [],
            'no_preference' => []
        ]
    ];
    
    // Get all preferences with user information
    $sql = "SELECT 
        cp.user_id,
        cp.monday_time,
        cp.tuesday_time,
        cp.thursday_time,
        u.first_name,
        u.last_name,
        u.email,
        u.phone_number
        FROM class_preferences cp
        INNER JOIN users u ON cp.user_id = u.id
        ORDER BY u.last_name, u.first_name";
    
    $result = mysqli_query($link, $sql);
    
    if ($result) {
        while ($row = mysqli_fetch_assoc($result)) {
            $member_info = [
                'user_id' => (int)$row['user_id'],
                'name' => trim($row['first_name'] . ' ' . $row['last_name']),
                'email' => $row['email'],
                'phone' => $row['phone_number'] ?? ''
            ];
            
            // Monday
            if (!empty($row['monday_time'])) {
                $member_lists['monday'][$row['monday_time']][] = $member_info;
            } else {
                $member_lists['monday']['no_preference'][] = $member_info;
            }
            
            // Tuesday
            if (!empty($row['tuesday_time'])) {
                $member_lists['tuesday'][$row['tuesday_time']][] = $member_info;
            } else {
                $member_lists['tuesday']['no_preference'][] = $member_info;
            }
            
            // Thursday
            if (!empty($row['thursday_time'])) {
                $member_lists['thursday'][$row['thursday_time']][] = $member_info;
            } else {
                $member_lists['thursday']['no_preference'][] = $member_info;
            }
        }
    }
    
    echo json_encode([
        'success' => true,
        'member_lists' => $member_lists
    ]);
    
} catch (Exception $e) {
    http_response_code(500);
    error_log("Class Preference Member Lists API error: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'An error occurred while retrieving member lists. Please try again.'
    ]);
}
?>

