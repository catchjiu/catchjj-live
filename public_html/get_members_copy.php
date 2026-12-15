<?php
// Security: Only allow access from localhost or specific IPs
$allowed_ips = ['127.0.0.1', '::1', 'localhost'];
$client_ip = $_SERVER['REMOTE_ADDR'] ?? '';

// For development, you can comment out this check
if (!in_array($client_ip, $allowed_ips) && !in_array($_SERVER['HTTP_HOST'] ?? '', ['localhost', '127.0.0.1'])) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Access denied']);
    exit;
}

// Include database configuration
require_once 'db_config.php';

// Set headers for JSON response
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET');
header('Access-Control-Allow-Headers: Content-Type');

try {
    // Use the existing mysqli connection from db_config.php
    if (!$link) {
        throw new Exception('Database connection not available');
    }
    
    // Query to get member information using the correct table structure
    $query = "
        SELECT 
            u.id as user_pk_id,
            u.first_name,
            u.last_name,
            COALESCE(m.status, 'No Membership') as status,
            m.start_date as starts_at,
            m.end_date as expires_at,
            u.old_card,
            u.member_type,
            u.belt_color,
            u.phone_number,
            u.email,
            m.id as membership_id,
            m.payment_status,
            m.membership_type
        FROM users u
        LEFT JOIN active_memberships m ON u.id = m.user_id
        WHERE u.role IN ('member', 'student', 'adult', 'child', 'coach', 'admin')
        ORDER BY 
            CASE WHEN m.status IS NOT NULL AND m.status = 'active' THEN 0 ELSE 1 END,
            u.first_name, 
            u.last_name
        LIMIT 100
    ";
    
    $result = mysqli_query($link, $query);
    
    if (!$result) {
        throw new Exception('Query failed: ' . mysqli_error($link));
    }
    
    $members = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $members[] = $row;
    }
    
    // Process the data to match the expected format
    $processed_members = [];
    foreach ($members as $member) {
        // Clean and format the data
        $processed_members[] = [
            'subscription_id' => $member['membership_id'] ?? 'N/A',
            'user_pk_id' => $member['user_pk_id'],
            'first_name' => trim($member['first_name'] ?? ''),
            'last_name' => trim($member['last_name'] ?? ''),
            'status' => $member['status'] ?? 'No Membership',
            'starts_at' => $member['starts_at'] ? date('Y-m-d H:i:s', strtotime($member['starts_at'])) : null,
            'expires_at' => $member['expires_at'] ? date('Y-m-d H:i:s', strtotime($member['expires_at'])) : null,
            'qrcode' => 'N/A', // Not available in your current structure
            'old_card' => $member['old_card'] ?? '',
            'member_type' => $member['member_type'] ?? '',
            'belt_color' => $member['belt_color'] ?? '',
            'phone_number' => $member['phone_number'] ?? '',
            'email' => $member['email'] ?? '',
            'payment_status' => $member['payment_status'] ?? 'pending',
            'membership_type' => $member['membership_type'] ?? ''
        ];
    }
    
    // Return success response
    echo json_encode([
        'success' => true,
        'data' => $processed_members,
        'count' => count($processed_members)
    ]);
    
} catch (Exception $e) {
    // Log general errors
    error_log("General error in get_members_copy.php: " . $e->getMessage());
    
    // Return error response
    echo json_encode([
        'success' => false,
        'message' => 'An error occurred',
        'error' => $e->getMessage()
    ]);
}
?>
