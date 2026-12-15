<?php
/**
 * API Endpoint: Get Member Profile Details
 * 
 * Returns detailed member information, membership, attendance, and payment history
 * for the jiu-jitsu-member-profile React app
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

    // Get member ID from query parameter (default to session user_id if available)
    $memberId = $_GET['id'] ?? $_GET['member_id'] ?? null;
    
    if (!$memberId) {
        throw new Exception('Member ID is required');
    }
    
    // Clean member ID - remove 'm-' prefix if present, ensure it's numeric
    $memberId = str_replace('m-', '', $memberId);
    $memberId = (int)$memberId;
    
    if ($memberId <= 0) {
        throw new Exception('Invalid member ID');
    }

    // Get member basic information
    $memberQuery = "
        SELECT 
            u.id,
            u.first_name,
            u.last_name,
            u.nickname,
            u.email,
            u.phone_number,
            u.profile_picture_url,
            u.belt_color,
            u.stripes,
            u.dob,
            u.address,
            u.line_id,
            u.created_at,
            u.member_type,
            u.affiliate
        FROM users u
        WHERE u.id = ?
    ";

    $stmt = mysqli_prepare($link, $memberQuery);
    if (!$stmt) {
        throw new Exception('Failed to prepare member query: ' . mysqli_error($link));
    }

    mysqli_stmt_bind_param($stmt, "i", $memberId);
    mysqli_stmt_execute($stmt);
    $memberResult = mysqli_stmt_get_result($stmt);
    $memberRow = mysqli_fetch_assoc($memberResult);
    mysqli_stmt_close($stmt);

    if (!$memberRow) {
        throw new Exception('Member not found');
    }

    // Get active membership information
    $membershipQuery = "
        SELECT 
            m.id,
            m.membership_type,
            m.start_date,
            m.end_date,
            m.payment_status,
            m.payment_amount,
            m.payment_due_date,
            m.last_payment_date,
            m.class_credits
        FROM active_memberships m
        WHERE m.user_id = ? AND m.end_date >= CURDATE()
        ORDER BY m.end_date DESC
        LIMIT 1
    ";

    $stmt = mysqli_prepare($link, $membershipQuery);
    if (!$stmt) {
        throw new Exception('Failed to prepare membership query: ' . mysqli_error($link));
    }
    mysqli_stmt_bind_param($stmt, "i", $memberId);
    if (!mysqli_stmt_execute($stmt)) {
        throw new Exception('Failed to execute membership query: ' . mysqli_stmt_error($stmt));
    }
    $membershipResult = mysqli_stmt_get_result($stmt);
    $membershipRow = mysqli_fetch_assoc($membershipResult);
    mysqli_stmt_close($stmt);

    // Get attendance history (last 5 records)
    $attendanceQuery = "
        SELECT 
            b.id,
            c.name as class_name,
            b.booking_date as date,
            c.start_time,
            b.attended,
            b.status
        FROM bookings b
        JOIN classes c ON b.class_id = c.id
        WHERE b.user_id = ? AND b.attended = 1
        ORDER BY b.booking_date DESC, c.start_time DESC
        LIMIT 5
    ";

    $stmt = mysqli_prepare($link, $attendanceQuery);
    if (!$stmt) {
        throw new Exception('Failed to prepare attendance query: ' . mysqli_error($link));
    }
    mysqli_stmt_bind_param($stmt, "i", $memberId);
    if (!mysqli_stmt_execute($stmt)) {
        throw new Exception('Failed to execute attendance query: ' . mysqli_stmt_error($stmt));
    }
    $attendanceResult = mysqli_stmt_get_result($stmt);
    $attendanceHistory = [];
    
    while ($row = mysqli_fetch_assoc($attendanceResult)) {
        // Format date safely
        $formattedDate = 'N/A';
        if (!empty($row['date'])) {
            $dateTimestamp = strtotime($row['date']);
            if ($dateTimestamp !== false) {
                $formattedDate = date('M d, Y', $dateTimestamp);
            }
        }
        
        // Format time safely
        $formattedTime = 'N/A';
        if (!empty($row['start_time'])) {
            $timeTimestamp = strtotime($row['start_time']);
            if ($timeTimestamp !== false) {
                $formattedTime = date('g:i A', $timeTimestamp);
            } else {
                // If strtotime fails, try parsing as TIME directly
                $formattedTime = date('g:i A', strtotime('1970-01-01 ' . $row['start_time']));
            }
        }
        
        $attendanceHistory[] = [
            'id' => 'a-' . $row['id'],
            'className' => $row['class_name'] ?? 'Unknown Class',
            'date' => $formattedDate,
            'time' => $formattedTime,
            'status' => 'attended'
        ];
    }
    mysqli_stmt_close($stmt);

    // Get payment/transaction history (last 3 records)
    $paymentQuery = "
        SELECT 
            ph.id,
            ph.payment_amount,
            ph.payment_date,
            ph.payment_method,
            ph.payment_status,
            ph.notes,
            am.membership_type
        FROM payment_history ph
        LEFT JOIN active_memberships am ON ph.membership_id = am.id
        WHERE ph.user_id = ?
        ORDER BY ph.payment_date DESC, ph.created_at DESC
        LIMIT 3
    ";

    $stmt = mysqli_prepare($link, $paymentQuery);
    if (!$stmt) {
        throw new Exception('Failed to prepare payment query: ' . mysqli_error($link));
    }
    mysqli_stmt_bind_param($stmt, "i", $memberId);
    if (!mysqli_stmt_execute($stmt)) {
        throw new Exception('Failed to execute payment query: ' . mysqli_stmt_error($stmt));
    }
    $paymentResult = mysqli_stmt_get_result($stmt);
    $transactionHistory = [];

    while ($row = mysqli_fetch_assoc($paymentResult)) {
        // Format payment date safely
        $paymentDateStr = 'N/A';
        if (!empty($row['payment_date'])) {
            $paymentTimestamp = strtotime($row['payment_date']);
            if ($paymentTimestamp !== false) {
                $paymentDateStr = date('M d', $paymentTimestamp);
            }
        }
        
        $transactionHistory[] = [
            'id' => 't-' . $row['id'],
            'type' => !empty($row['membership_type']) ? 'dues' : 'purchase',
            'title' => !empty($row['membership_type']) ? ($row['membership_type'] . ' Dues') : (!empty($row['notes']) ? $row['notes'] : 'Payment'),
            'subtitle' => $paymentDateStr . ' • ' . (!empty($row['payment_method']) ? $row['payment_method'] : 'Cash'),
            'amount' => (float)($row['payment_amount'] ?? 0),
            'date' => $paymentDateStr,
            'status' => ($row['payment_status'] === 'completed') ? 'paid' : 
                       (($row['payment_status'] === 'pending') ? 'pending' : 'failed')
        ];
    }
    mysqli_stmt_close($stmt);

    // Get attendance count for current month
    $attendanceCountQuery = "
        SELECT COUNT(*) as count
        FROM bookings
        WHERE user_id = ? 
        AND attended = 1 
        AND booking_date >= DATE_FORMAT(CURDATE(), '%Y-%m-01')
        AND booking_date < DATE_ADD(DATE_FORMAT(CURDATE(), '%Y-%m-01'), INTERVAL 1 MONTH)
    ";

    $stmt = mysqli_prepare($link, $attendanceCountQuery);
    if (!$stmt) {
        throw new Exception('Failed to prepare attendance count query: ' . mysqli_error($link));
    }
    mysqli_stmt_bind_param($stmt, "i", $memberId);
    if (!mysqli_stmt_execute($stmt)) {
        throw new Exception('Failed to execute attendance count query: ' . mysqli_stmt_error($stmt));
    }
    $countResult = mysqli_stmt_get_result($stmt);
    $countRow = mysqli_fetch_assoc($countResult);
    $attendanceCount = (int)($countRow['count'] ?? 0);
    mysqli_stmt_close($stmt);

    // Build profile picture URL
    $imageUrl = 'https://placehold.co/100x100/e2e8f0/333333?text=' . urlencode(substr($memberRow['first_name'], 0, 1));
    if (!empty($memberRow['profile_picture_url'])) {
        if (strpos($memberRow['profile_picture_url'], 'http') === 0) {
            $imageUrl = $memberRow['profile_picture_url'];
        } else {
            $baseUrl = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http') . 
                      '://' . $_SERVER['HTTP_HOST'];
            $imageUrl = $baseUrl . '/' . ltrim($memberRow['profile_picture_url'], '/');
        }
    }

    // Format belt color with stripes
    $beltColor = $memberRow['belt_color'] ?? 'White';
    $stripes = (int)($memberRow['stripes'] ?? 0);
    $belt = $beltColor . ' Belt';
    
    // Format dates - handle null values safely
    $startDate = 'N/A';
    if (!empty($memberRow['created_at'])) {
        $timestamp = strtotime($memberRow['created_at']);
        if ($timestamp !== false) {
            $startDate = date('F d, Y', $timestamp);
        }
    }
    
    $birthDate = 'N/A';
    if (!empty($memberRow['dob'])) {
        $timestamp = strtotime($memberRow['dob']);
        if ($timestamp !== false) {
            $birthDate = date('M d, Y', $timestamp);
        }
    }
    
    $nextBillingDate = 'N/A';
    if ($membershipRow && !empty($membershipRow['payment_due_date'])) {
        $timestamp = strtotime($membershipRow['payment_due_date']);
        if ($timestamp !== false) {
            $nextBillingDate = date('F d, Y', $timestamp);
        }
    }

    // Check if membership is active (end_date is in the future)
    // Affiliates are always considered active
    $isAffiliate = (int)($memberRow['affiliate'] ?? 0) > 0;
    $isActive = false;
    if ($isAffiliate) {
        // Affiliates are always active
        $isActive = true;
    } elseif ($membershipRow && !empty($membershipRow['end_date'])) {
        $endTimestamp = strtotime($membershipRow['end_date']);
        $todayTimestamp = strtotime(date('Y-m-d'));
        if ($endTimestamp !== false && $todayTimestamp !== false) {
            $isActive = $endTimestamp >= $todayTimestamp;
        }
    }

    // Build response
    // Determine member type (default to 'adult' if not set)
    $memberType = $memberRow['member_type'] ?? 'adult';
    // Normalize member_type: 'child' or anything containing 'child' or 'kid' is considered a kid
    $isKidType = in_array(strtolower($memberType), ['child', 'kids']) || 
                 stripos($memberType, 'child') !== false || 
                 stripos($memberType, 'kid') !== false;

    $response = [
        'success' => true,
        'member' => [
            'id' => 'm-' . $memberRow['id'],
            'firstName' => $memberRow['first_name'],
            'lastName' => $memberRow['last_name'],
            'nickname' => $memberRow['nickname'] ?? '',
            'belt' => $belt,
            'stripes' => $stripes,
            'avatarUrl' => $imageUrl,
            'isActive' => $isActive,
            'startDate' => $startDate,
            'email' => $memberRow['email'],
            'phone' => $memberRow['phone_number'] ?? '',
            'birthDate' => $birthDate,
            'memberType' => $memberType,
            'isKid' => $isKidType,
            'affiliate' => (int)($memberRow['affiliate'] ?? 0) > 0
        ],
        'membership' => $membershipRow ? [
            'name' => $membershipRow['membership_type'],
            'frequency' => 'Recurring Monthly', // Adjust based on your membership types
            'price' => (float)($membershipRow['payment_amount'] ?? 0),
            'nextBillingDate' => $nextBillingDate,
            'attendanceCount' => $attendanceCount,
            'attendanceTarget' => 'classes / mo'
        ] : null,
        'transactions' => $transactionHistory,
        'attendance' => $attendanceHistory
    ];

    echo json_encode($response);

} catch (Exception $e) {
    error_log("Error in api/member-profile.php: " . $e->getMessage());
    error_log("Stack trace: " . $e->getTraceAsString());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'An error occurred while fetching member profile',
        'error' => $e->getMessage(),
        'file' => $e->getFile(),
        'line' => $e->getLine()
    ]);
} catch (Error $e) {
    error_log("Fatal error in api/member-profile.php: " . $e->getMessage());
    error_log("Stack trace: " . $e->getTraceAsString());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'A fatal error occurred while fetching member profile',
        'error' => $e->getMessage(),
        'file' => $e->getFile(),
        'line' => $e->getLine()
    ]);
}
?>

