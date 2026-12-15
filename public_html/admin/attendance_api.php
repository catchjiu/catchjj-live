<?php
// Attendance API - Provides member attendance data via AJAX
require_once "../db_config.php";
session_start();
require_once "admin_auth.php";
requireAdminAccess(["admin"]);

header('Content-Type: application/json');

$action = $_GET['action'] ?? '';
$member_id = $_GET['member_id'] ?? 0;
$period = $_GET['period'] ?? 'month';

if ($action === 'get_member_details' && $member_id) {
    // Calculate date condition based on period
    $date_condition = '';
    switch($period) {
        case 'week':
            $date_condition = "AND b.booking_date >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)";
            break;
        case 'month':
            $date_condition = "AND b.booking_date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)";
            break;
        case 'year':
            $date_condition = "AND b.booking_date >= DATE_FORMAT(CURDATE(), '%Y-01-01')";
            break;
    }
    
    // Get member basic info and attendance stats
    $member_sql = "SELECT 
                    u.id,
                    u.first_name,
                    u.last_name,
                    u.email,
                    u.profile_picture_url,
                    u.member_type,
                    u.belt_color,
                    u.old_card,
                    m.membership_type,
                    m.end_date,
                    m.class_credits,
                    COUNT(DISTINCT CASE WHEN b.attended = 1 AND b.booking_date >= DATE_SUB(CURDATE(), INTERVAL 7 DAY) THEN b.id END) as week_classes,
                    COUNT(DISTINCT CASE WHEN b.attended = 1 AND b.booking_date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY) THEN b.id END) as month_classes,
                    COUNT(DISTINCT CASE WHEN b.attended = 1 AND b.booking_date >= DATE_FORMAT(CURDATE(), '%Y-01-01') THEN b.id END) as year_classes,
                    COUNT(DISTINCT CASE WHEN b.attended = 1 $date_condition THEN b.id END) as period_classes
                  FROM users u
                  LEFT JOIN active_memberships m ON u.id = m.user_id AND m.end_date >= CURDATE()
                  LEFT JOIN bookings b ON u.id = b.user_id AND b.attended = 1
                  WHERE u.id = ?
                  GROUP BY u.id, u.first_name, u.last_name, u.email, u.profile_picture_url, u.member_type, u.belt_color, u.old_card, m.membership_type, m.end_date, m.class_credits";
    
    $member = null;
    if ($stmt = mysqli_prepare($link, $member_sql)) {
        mysqli_stmt_bind_param($stmt, "i", $member_id);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $member = mysqli_fetch_assoc($result);
        mysqli_stmt_close($stmt);
    }
    
    if ($member) {
        // Get recent attendance records (last 20)
        $attendance_sql = "SELECT 
                            b.booking_date,
                            c.name as class_name,
                            c.name_zh,
                            c.start_time,
                            c.end_time,
                            TIMESTAMPDIFF(MINUTE, c.start_time, c.end_time) as duration
                          FROM bookings b
                          JOIN classes c ON b.class_id = c.id
                          WHERE b.user_id = ? AND b.attended = 1
                          ORDER BY b.booking_date DESC, c.start_time DESC
                          LIMIT 20";
        
        $recent_attendance = [];
        if ($stmt_att = mysqli_prepare($link, $attendance_sql)) {
            mysqli_stmt_bind_param($stmt_att, "i", $member_id);
            mysqli_stmt_execute($stmt_att);
            $result_att = mysqli_stmt_get_result($stmt_att);
            while ($row = mysqli_fetch_assoc($result_att)) {
                $recent_attendance[] = $row;
            }
            mysqli_stmt_close($stmt_att);
        }
        
        $member['recent_attendance'] = $recent_attendance;
        
        echo json_encode(['success' => true, 'member' => $member]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Member not found']);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request']);
}

mysqli_close($link);
?>

