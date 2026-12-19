<?php
/**
 * API Endpoint: Get Bookings for a Specific Class and Date
 * 
 * Returns all bookings (regular and trial) for a specific class on a specific date
 */

// Include database configuration
require_once '../db_config.php';
require_once '../includes/auto_attendance_helpers.php';
require_once '../includes/trial_siblings.php';
require_once '../includes/staff_api_auth.php';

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

// Only allow GET requests
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

// Lists who is booked (member and trial names): staff (admin/coach) only.
staff_api_require_staff();

try {
    if (!$link) {
        throw new Exception('Database connection not available');
    }

    $class_id = $_GET['class_id'] ?? null;
    $date = $_GET['date'] ?? null;

    if (!$class_id || !$date) {
        throw new Exception('class_id and date are required');
    }

    autoMarkAttendedForClassDate($link, (int)$class_id, $date);

    // Check whether belt_stripes column exists
    $has_stripes_col = false;
    $col_check = mysqli_query($link,
        "SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE()
           AND TABLE_NAME   = 'users'
           AND COLUMN_NAME  = 'belt_stripes'
         LIMIT 1"
    );
    if ($col_check && mysqli_num_rows($col_check) > 0) {
        $has_stripes_col = true;
    }
    $stripes_select = $has_stripes_col ? 'COALESCE(u.belt_stripes, 0)' : '0';

    $col_exists = static function (string $table, string $col) use ($link): bool {
        $q = mysqli_query($link, "SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = '"
            . mysqli_real_escape_string($link, $table) . "' AND COLUMN_NAME = '" . mysqli_real_escape_string($link, $col) . "' LIMIT 1");
        return $q && mysqli_num_rows($q) > 0;
    };
    $welcome_select = $col_exists('users', 'welcome_email_sent_at') ? 'u.welcome_email_sent_at' : 'NULL AS welcome_email_sent_at';
    $trial_lang_select = $col_exists('trial_members', 'language') ? 'tm.language' : "'en' AS language";

    // Fetch regular bookings
    $regular_bookings_sql = "SELECT b.id AS booking_id, b.status,
                            b.user_id,
                            CONCAT(u.first_name, ' ', u.last_name) AS member_name, 
                            u.nickname,
                            u.email,
                            u.member_type,
                            u.default_language,
                            u.first_name, u.last_name, u.chinese_name,
                            {$welcome_select},
                            u.profile_picture_url, 'regular' as booking_type,
                            COALESCE(u.belt_color, 'white') AS belt_color,
                            {$stripes_select} AS belt_stripes
                            FROM bookings b 
                            JOIN users u ON b.user_id = u.id 
                            WHERE b.class_id = ? AND b.booking_date = ?";
    
    $bookings = [];
    
    // Build base URL for profile pictures
    $baseUrl = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http') . 
              '://' . $_SERVER['HTTP_HOST'];
    
    if ($stmt = mysqli_prepare($link, $regular_bookings_sql)) {
        mysqli_stmt_bind_param($stmt, "is", $class_id, $date);
        if (mysqli_stmt_execute($stmt)) {
            $result = mysqli_stmt_get_result($stmt);
            while ($row = mysqli_fetch_assoc($result)) {
                // Process profile picture URL
                $imageUrl = 'https://placehold.co/100x100/e2e8f0/333333?text=' . urlencode(substr($row['member_name'], 0, 1));
                if (!empty($row['profile_picture_url'])) {
                    // Check if it's already a full URL
                    if (strpos($row['profile_picture_url'], 'http') === 0) {
                        $imageUrl = $row['profile_picture_url'];
                    } else {
                        // Build relative URL - adjust path as needed
                        $imageUrl = $baseUrl . '/' . ltrim($row['profile_picture_url'], '/');
                    }
                }
                $row['profile_picture_url'] = $imageUrl;
                $row['belt_stripes'] = (int)($row['belt_stripes'] ?? 0);
                // Suggested email language: CJK in name -> zh, else en (staff can override in the sheet).
                $nm = (string)($row['first_name'] ?? '') . (string)($row['last_name'] ?? '') . (string)($row['chinese_name'] ?? '') . (string)($row['nickname'] ?? '');
                $row['email_lang'] = preg_match('/\p{Han}/u', $nm) ? 'zh' : 'en';
                $row['email'] = trim((string)($row['email'] ?? ''));
                unset($row['first_name'], $row['last_name'], $row['chinese_name'], $row['default_language']);
                $bookings[] = $row;
            }
        }
        mysqli_stmt_close($stmt);
    }

    // Fetch trial bookings (include no_show so they stay visible after marking)
    $joinSiblings = trial_column_exists($link, 'trial_bookings', 'trial_sibling_id') && trial_siblings_ready($link);
    $hasFollowupSkip = trial_column_exists($link, 'trial_bookings', 'skip_followup');
    $trial_bookings_sql = "SELECT tb.id AS booking_id, tb.status, tb.trial_member_id, tb.followup_sent_at,
                          " . ($hasFollowupSkip ? "tb.skip_followup" : "0 AS skip_followup") . ",
                          tm.email, {$trial_lang_select},
                          CONCAT(tm.first_name, ' ', tm.last_name) AS account_name,
                          CONCAT(tm.first_name, ' ', tm.last_name) AS member_name,
                          'trial' as booking_type";
    if ($joinSiblings) {
        $trial_bookings_sql .= ", tb.trial_sibling_id, ts.name AS sibling_name, ts.age AS sibling_age";
    }
    $trial_bookings_sql .= " FROM trial_bookings tb
                          JOIN trial_members tm ON tb.trial_member_id = tm.id";
    if ($joinSiblings) {
        $trial_bookings_sql .= " LEFT JOIN trial_siblings ts ON ts.id = tb.trial_sibling_id";
    }
    $trial_bookings_sql .= " WHERE tb.class_id = ? AND tb.booking_date = ? AND tb.status IN ('scheduled','attended','no_show')";
    
    if ($stmt = mysqli_prepare($link, $trial_bookings_sql)) {
        mysqli_stmt_bind_param($stmt, "is", $class_id, $date);
        if (mysqli_stmt_execute($stmt)) {
            $result = mysqli_stmt_get_result($stmt);
            while ($row = mysqli_fetch_assoc($result)) {
                if ($joinSiblings && !empty($row['trial_sibling_id']) && !empty($row['sibling_name'])) {
                    $age = (int) ($row['sibling_age'] ?? 0);
                    $row['member_name'] = $row['sibling_name'] . ($age > 0 ? ' (' . $age . ')' : '')
                        . ' — sibling of ' . $row['account_name'];
                }
                $row['profile_picture_url'] = 'https://placehold.co/100x100/fbbf24/000000?text=' . urlencode(substr($row['member_name'], 0, 1));
                $row['belt_color'] = null;
                $row['belt_stripes'] = 0;
                $row['skip_followup'] = (int) ($row['skip_followup'] ?? 0);
                $row['followup_sent'] = !empty($row['followup_sent_at']);
                $row['email'] = trim((string)($row['email'] ?? ''));
                $tl = strtolower(trim((string)($row['language'] ?? '')));
                $row['language'] = in_array($tl, ['en', 'zh'], true) ? $tl : (preg_match('/\p{Han}/u', (string)$row['account_name']) ? 'zh' : 'en');
                $bookings[] = $row;
            }
        }
        mysqli_stmt_close($stmt);
    }

    // Follow-up is per party (trial account + class + date): mirror flags across sibling rows.
    $partySkip = [];
    $partySent = [];
    $partySentAt = [];
    foreach ($bookings as $row) {
        if (($row['booking_type'] ?? '') !== 'trial') {
            continue;
        }
        $k = (int) ($row['trial_member_id'] ?? 0);
        if (!empty($row['skip_followup'])) {
            $partySkip[$k] = true;
        }
        if (!empty($row['followup_sent'])) {
            $partySent[$k] = true;
            $at = (string) ($row['followup_sent_at'] ?? '');
            if ($at !== '' && (!isset($partySentAt[$k]) || $at > $partySentAt[$k])) {
                $partySentAt[$k] = $at;
            }
        }
    }
    foreach ($bookings as &$row) {
        if (($row['booking_type'] ?? '') !== 'trial') {
            continue;
        }
        $k = (int) ($row['trial_member_id'] ?? 0);
        $row['skip_followup'] = isset($partySkip[$k]) ? 1 : 0;
        $row['followup_sent'] = isset($partySent[$k]);
        $row['followup_sent_at'] = $partySentAt[$k] ?? null;
        unset($row['trial_member_id']);
    }
    unset($row);

    $capacity = 0;
    $cap_sql = 'SELECT capacity FROM classes WHERE id = ? LIMIT 1';
    if ($cap_stmt = mysqli_prepare($link, $cap_sql)) {
        mysqli_stmt_bind_param($cap_stmt, 'i', $class_id);
        if (mysqli_stmt_execute($cap_stmt)) {
            $cap_row = mysqli_fetch_assoc(mysqli_stmt_get_result($cap_stmt));
            $capacity = (int)($cap_row['capacity'] ?? 0);
        }
        mysqli_stmt_close($cap_stmt);
    }

    $booked = count(array_filter($bookings, static function ($row) {
        return ($row['status'] ?? '') !== 'no_show';
    }));

    echo json_encode([
        'success' => true,
        'data' => $bookings,
        'capacity' => $capacity,
        'booked' => $booked,
    ]);

} catch (Exception $e) {
    error_log("Error in api/get-class-bookings.php: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'An error occurred while fetching bookings',
        'error' => $e->getMessage()
    ]);
}
?>

