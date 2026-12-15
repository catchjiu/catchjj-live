<?php
/**
 * API Endpoint: Get Active Member Counts (excluding affiliates)
 * 
 * Returns counts of active adult and kid members for display in dashboard widgets
 */

// Include database configuration
require_once 'db_config.php';

// Set headers for JSON response and CORS
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

// Handle preflight OPTIONS request
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

try {
    if (!$link) {
        throw new Exception('Database connection not available');
    }

    // Count active adult members (excluding affiliates)
    // Adults: member_type = 'adult' or belt colors: White, Blue, Purple, Brown, Black
    // AND has active membership (end_date >= today)
    // AND affiliate = 0 (not an affiliate)
    $adultQuery = "
        SELECT COUNT(DISTINCT u.id) as count
        FROM users u
        INNER JOIN active_memberships m ON u.id = m.user_id
        WHERE (LOWER(u.member_type) = 'adult' 
               OR LOWER(u.belt_color) IN ('white', 'blue', 'purple', 'brown', 'black'))
        AND (LOWER(u.belt_color) NOT IN ('grey', 'gray', 'yellow', 'orange', 'green'))
        AND m.end_date >= CURDATE()
        AND (u.affiliate IS NULL OR u.affiliate = 0)
        AND u.role = 'member'
    ";

    $result = mysqli_query($link, $adultQuery);
    $adultCount = 0;
    if ($result) {
        $row = mysqli_fetch_assoc($result);
        $adultCount = (int)($row['count'] ?? 0);
    }

    // Count active kid members (excluding affiliates)
    // Kids: member_type = 'child' or belt colors: Grey, Yellow, Orange, Green
    // AND has active membership (end_date >= today)
    // AND affiliate = 0 (not an affiliate)
    $kidQuery = "
        SELECT COUNT(DISTINCT u.id) as count
        FROM users u
        INNER JOIN active_memberships m ON u.id = m.user_id
        WHERE (LOWER(u.member_type) = 'child' 
               OR LOWER(u.belt_color) IN ('grey', 'gray', 'yellow', 'orange', 'green'))
        AND m.end_date >= CURDATE()
        AND (u.affiliate IS NULL OR u.affiliate = 0)
        AND u.role = 'member'
    ";

    $result = mysqli_query($link, $kidQuery);
    $kidCount = 0;
    if ($result) {
        $row = mysqli_fetch_assoc($result);
        $kidCount = (int)($row['count'] ?? 0);
    }

    echo json_encode([
        'success' => true,
        'adults' => $adultCount,
        'kids' => $kidCount,
        'total' => $adultCount + $kidCount
    ]);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage(),
        'adults' => 0,
        'kids' => 0,
        'total' => 0
    ]);
}
?>

