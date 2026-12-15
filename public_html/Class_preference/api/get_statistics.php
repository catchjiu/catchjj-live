<?php
/**
 * API Endpoint: Get Class Preference Statistics
 * Returns aggregated statistics for pie charts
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

// Check if user is logged in
if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Please log in to view statistics']);
    exit;
}

try {
    if (!$link) {
        throw new Exception('Database connection not available');
    }

    // Get statistics for each day
    $statistics = [
        'monday' => ['labels' => [], 'data' => []],
        'tuesday' => ['labels' => [], 'data' => []],
        'thursday' => ['labels' => [], 'data' => []]
    ];
    
    // Monday statistics
    $monday_sql = "SELECT 
        COALESCE(monday_time, 'No preference') as time_slot,
        COUNT(*) as count
        FROM class_preferences 
        WHERE monday_time IS NOT NULL AND monday_time != ''
        GROUP BY monday_time
        UNION ALL
        SELECT 'No preference' as time_slot, 
        COUNT(*) as count
        FROM class_preferences 
        WHERE monday_time IS NULL OR monday_time = ''
        GROUP BY monday_time";
    
    $monday_result = mysqli_query($link, "SELECT 
        COALESCE(monday_time, 'No preference') as time_slot,
        COUNT(*) as count
        FROM class_preferences 
        GROUP BY COALESCE(monday_time, 'No preference')");
    
    if ($monday_result) {
        while ($row = mysqli_fetch_assoc($monday_result)) {
            $statistics['monday']['labels'][] = $row['time_slot'];
            $statistics['monday']['data'][] = (int)$row['count'];
        }
    }
    
    // Tuesday statistics
    $tuesday_result = mysqli_query($link, "SELECT 
        COALESCE(tuesday_time, 'No preference') as time_slot,
        COUNT(*) as count
        FROM class_preferences 
        GROUP BY COALESCE(tuesday_time, 'No preference')");
    
    if ($tuesday_result) {
        while ($row = mysqli_fetch_assoc($tuesday_result)) {
            $statistics['tuesday']['labels'][] = $row['time_slot'];
            $statistics['tuesday']['data'][] = (int)$row['count'];
        }
    }
    
    // Thursday statistics
    $thursday_result = mysqli_query($link, "SELECT 
        COALESCE(thursday_time, 'No preference') as time_slot,
        COUNT(*) as count
        FROM class_preferences 
        GROUP BY COALESCE(thursday_time, 'No preference')");
    
    if ($thursday_result) {
        while ($row = mysqli_fetch_assoc($thursday_result)) {
            $statistics['thursday']['labels'][] = $row['time_slot'];
            $statistics['thursday']['data'][] = (int)$row['count'];
        }
    }
    
    echo json_encode([
        'success' => true,
        'statistics' => $statistics
    ]);
    
} catch (Exception $e) {
    http_response_code(500);
    error_log("Class Preference Statistics API error: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'An error occurred while retrieving statistics. Please try again.'
    ]);
}
?>

