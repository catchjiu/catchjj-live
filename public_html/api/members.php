<?php
/**
 * API Endpoint: Get All Members for Directory
 * 
 * Returns a list of all members formatted for the dojo-member-directory React app
 */

// Include database configuration
require_once '../db_config.php';

// Set headers for JSON response and CORS
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET');
header('Access-Control-Allow-Headers: Content-Type');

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

try {
    if (!$link) {
        throw new Exception('Database connection not available');
    }

    // Query to get members with their membership status
    // Get all users that could be members (exclude admin roles if they exist)
    // Get the most recent membership end_date (whether active or expired)
    // Include member_type to properly identify kids vs adults
    $query = "
        SELECT 
            u.id,
            CONCAT(u.first_name, ' ', u.last_name) as name,
            u.profile_picture_url,
            u.belt_color,
            u.member_type,
            TIMESTAMPDIFF(YEAR, u.dob, CURDATE()) as age,
            (
                SELECT m.end_date 
                FROM active_memberships m 
                WHERE m.user_id = u.id 
                ORDER BY m.end_date DESC 
                LIMIT 1
            ) as membership_end_date,
            u.dob,
            u.role
        FROM users u
        WHERE (u.role IN ('member', 'student', 'adult', 'child') OR u.role IS NULL OR u.role = '')
        AND (u.affiliate IS NULL OR u.affiliate = 0)
        ORDER BY 
            u.first_name,
            u.last_name
    ";

    $result = mysqli_query($link, $query);

    if (!$result) {
        throw new Exception('Query failed: ' . mysqli_error($link));
    }

    $members = [];
    
    // Log query result count for debugging
    $rowCount = mysqli_num_rows($result);
    error_log("Members API: Query returned $rowCount rows");
    
    // Belt color mapping from database values to enum values
    // Adult belts: White, Blue, Purple, Brown, Black
    // Kids belts: Grey, Gray, Yellow, Orange, Green
    $beltColorMap = [
        // Adult belts
        'White' => 'White',
        'Blue' => 'Blue',
        'Purple' => 'Purple',
        'Brown' => 'Brown',
        'Black' => 'Black',
        // Kids belts
        'Grey' => 'Grey',
        'Gray' => 'Grey', // Accept both spellings, normalize to Grey
        'Yellow' => 'Yellow',
        'Orange' => 'Orange',
        'Green' => 'Green'
    ];

    // Status mapping
    $statusMap = [
        'active' => 'active',
        'inactive' => 'overdue',
        'frozen' => 'frozen'
    ];

    while ($row = mysqli_fetch_assoc($result)) {
        // Determine membership status based on end_date
        // Note: Detailed filtering (Active/Overdue/Previous) is done in the frontend
        $status = 'active';
        if (empty($row['membership_end_date']) || strtotime($row['membership_end_date']) < strtotime(date('Y-m-d'))) {
            $status = 'overdue';
        }

        // Map belt color from database - always use the actual belt_color from the database
        $beltColor = $row['belt_color'] ?? 'White';
        $memberType = strtolower($row['member_type'] ?? '');
        
        // Check if member_type indicates child (for filtering purposes only, not for belt color)
        $isKidByType = in_array($memberType, ['child', 'kids']) || 
                       stripos($memberType, 'child') !== false || 
                       stripos($memberType, 'kid') !== false;
        
        // Map belt color from database - use the actual belt color, don't override it
        if (isset($beltColorMap[$beltColor])) {
            $beltColor = $beltColorMap[$beltColor];
        } else {
            // Belt color not in map - default based on what's in database or member_type as fallback
            // But prefer to keep the original value if possible
            if (empty($beltColor) || $beltColor === 'White') {
                // Only default if belt color is truly missing or white
                $beltColor = $isKidByType ? 'Grey' : 'White';
            }
        }

        // Build profile picture URL
        $imageUrl = 'https://placehold.co/100x100/e2e8f0/333333?text=' . urlencode(substr($row['name'], 0, 1));
        if (!empty($row['profile_picture_url'])) {
            // Check if it's already a full URL
            if (strpos($row['profile_picture_url'], 'http') === 0) {
                $imageUrl = $row['profile_picture_url'];
            } else {
                // Build relative URL - adjust path as needed
                $baseUrl = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http') . 
                          '://' . $_SERVER['HTTP_HOST'];
                $imageUrl = $baseUrl . '/' . ltrim($row['profile_picture_url'], '/');
            }
        }

        $members[] = [
            'id' => (string)$row['id'],
            'name' => trim($row['name']),
            'imageUrl' => $imageUrl,
            'belt' => $beltColor,
            'age' => (int)($row['age'] ?? 0),
            'status' => $status,
            'membershipEndDate' => $row['membership_end_date'] ?? null, // Include end date for filtering
            'isOnline' => false, // This would need additional tracking
            'lastActive' => date('Y-m-d'), // Placeholder
            'memberType' => $memberType // Include member_type for frontend filtering
        ];
    }

    // Log the count for debugging
    error_log("Members API: Returning " . count($members) . " members");
    
    echo json_encode([
        'success' => true,
        'data' => $members,
        'count' => count($members)
    ]);

} catch (Exception $e) {
    error_log("Error in api/members.php: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'An error occurred while fetching members',
        'error' => $e->getMessage()
    ]);
}
?>

