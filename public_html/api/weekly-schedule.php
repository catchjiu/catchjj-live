<?php
/**
 * API Endpoint: Get Weekly Class Schedule (Admin View)
 * 
 * Returns a weekly schedule of all classes with booking counts (similar to admin/weekly_view.php)
 */

// Include database configuration
require_once '../db_config.php';
require_once '../session_manager.php';
require_once '../includes/auto_attendance_helpers.php';
require_once '../admin/class_type_lib.php';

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

try {
    if (!$link) {
        throw new Exception('Database connection not available');
    }

    ensureSessionStarted();
    $viewerRole = $_SESSION['role'] ?? '';
    $isAdmin = !empty($_SESSION['admin_loggedin'])
        && $_SESSION['admin_loggedin'] === true
        && $viewerRole === 'admin';

    // Auto-attendance is best-effort: a failure here must not stop the schedule from loading.
    try {
        autoMarkAttendedForFinishedClasses($link);
    } catch (Throwable $autoErr) {
        error_log('weekly-schedule.php: auto-attendance skipped: ' . $autoErr->getMessage());
    }

    // Week Navigation Logic
    $week_offset = isset($_GET['week']) ? (int)$_GET['week'] : 0;
    $today = new DateTime();
    
    // Calculate the target week's Monday
    $start_of_week = (clone $today)->modify('monday this week');
    if ($week_offset !== 0) {
        $start_of_week->modify(($week_offset > 0 ? '+' : '') . $week_offset . ' weeks');
    }
    $end_of_week = (clone $start_of_week)->modify('+6 days');
    $includeInactive = $isAdmin && (($_GET['include_inactive'] ?? '') === '1');
    $hasCompCol = classes_table_ensure_is_comp($link);
    $compSelect = $hasCompCol ? 'c.is_comp,' : '0 AS is_comp,';
    $compGroup = $hasCompCol ? ', c.is_comp' : '';

    // Fetch all classes and their booking counts for the selected week (including trial members)
    $sql = "SELECT 
                c.id AS class_id,
                c.name,
                c.name_zh,
                c.day_of_week,
                c.start_time,
                c.end_time,
                c.capacity,
                c.is_active,
                {$compSelect}
                (COALESCE(b.regular_bookings, 0) + COALESCE(tb.trial_bookings, 0)) AS booking_count,
                COALESCE(b.regular_bookings, 0) AS regular_bookings,
                COALESCE(tb.trial_bookings, 0) AS trial_bookings,
                GROUP_CONCAT(DISTINCT CONCAT(tm.first_name, ' ', tm.last_name) SEPARATOR ', ') AS trial_member_names
            FROM classes c
            LEFT JOIN (
                SELECT class_id, COUNT(*) as regular_bookings 
                FROM bookings 
                WHERE booking_date BETWEEN ? AND ?
                GROUP BY class_id
            ) b ON c.id = b.class_id
            LEFT JOIN (
                SELECT class_id, COUNT(*) as trial_bookings 
                FROM trial_bookings 
                WHERE booking_date BETWEEN ? AND ? AND status = 'scheduled'
                GROUP BY class_id
            ) tb ON c.id = tb.class_id
            LEFT JOIN trial_bookings tbj ON c.id = tbj.class_id AND tbj.booking_date BETWEEN ? AND ? AND tbj.status = 'scheduled'
            LEFT JOIN trial_members tm ON tbj.trial_member_id = tm.id
            WHERE " . ($includeInactive ? '1=1' : 'c.is_active = 1') . "
            GROUP BY c.id, c.name, c.name_zh, c.day_of_week, c.start_time, c.end_time, c.capacity, c.is_active{$compGroup}
            ORDER BY c.start_time";

    $schedule = [];
    $total_weekly_bookings = 0;
    $start_date_str = $start_of_week->format('Y-m-d');
    $end_date_str = $end_of_week->format('Y-m-d');
    
    if ($stmt = mysqli_prepare($link, $sql)) {
        mysqli_stmt_bind_param($stmt, "ssssss", $start_date_str, $end_date_str, $start_date_str, $end_date_str, $start_date_str, $end_date_str);
        
        if (mysqli_stmt_execute($stmt)) {
            $result = mysqli_stmt_get_result($stmt);
            while ($row = mysqli_fetch_assoc($result)) {
                $day = $row['day_of_week'];
                if (!isset($schedule[$day])) {
                    $schedule[$day] = [];
                }
                $schedule[$day][] = [
                    'class_id'           => (int)$row['class_id'],
                    'name'               => $row['name'],
                    'name_zh'            => $row['name_zh'] ?? null,
                    'day_of_week'        => $row['day_of_week'],
                    'start_time'         => $row['start_time'],
                    'end_time'           => $row['end_time'] ?? null,
                    'capacity'           => (int)$row['capacity'],
                    'is_active'          => (int)($row['is_active'] ?? 1),
                    'is_comp'            => (int)($row['is_comp'] ?? 0),
                    'booking_count'      => (int)$row['booking_count'],
                    'regular_bookings'   => (int)$row['regular_bookings'],
                    'trial_bookings'     => (int)$row['trial_bookings'],
                    'trial_member_names' => $row['trial_member_names'] ?? null,
                ];
                $total_weekly_bookings += (int)$row['booking_count'];
            }
        }
        mysqli_stmt_close($stmt);
    }

    // Initialize dates for the week
    $dates = [];
    for ($i = 0; $i < 7; $i++) {
        $date = (clone $start_of_week)->modify('+' . $i . ' days');
        $day_name = $date->format('l');
        $dates[$day_name] = $date->format('Y-m-d');
    }

    // Per-occurrence signup counts (members + trials for that class on that date)
    foreach ($schedule as $day => &$day_classes) {
        $occurrence_date = $dates[$day] ?? null;
        if (!$occurrence_date || empty($day_classes)) {
            continue;
        }
        $counts_by_class = [];
        $count_sql = "SELECT class_id,
                             SUM(CASE WHEN src = 'regular' THEN cnt ELSE 0 END) AS regular_bookings,
                             SUM(CASE WHEN src = 'trial' THEN cnt ELSE 0 END) AS trial_bookings
                      FROM (
                          SELECT class_id, COUNT(*) AS cnt, 'regular' AS src
                          FROM bookings
                          WHERE booking_date = ?
                          GROUP BY class_id
                          UNION ALL
                          SELECT class_id, COUNT(*) AS cnt, 'trial' AS src
                          FROM trial_bookings
                          WHERE booking_date = ? AND status = 'scheduled'
                          GROUP BY class_id
                      ) AS combined
                      GROUP BY class_id";
        if ($count_stmt = mysqli_prepare($link, $count_sql)) {
            mysqli_stmt_bind_param($count_stmt, 'ss', $occurrence_date, $occurrence_date);
            if (mysqli_stmt_execute($count_stmt)) {
                $count_result = mysqli_stmt_get_result($count_stmt);
                while ($count_row = mysqli_fetch_assoc($count_result)) {
                    $counts_by_class[(int)$count_row['class_id']] = [
                        'regular_bookings' => (int)$count_row['regular_bookings'],
                        'trial_bookings'   => (int)$count_row['trial_bookings'],
                    ];
                }
                mysqli_free_result($count_result);
            }
            mysqli_stmt_close($count_stmt);
        }
        foreach ($day_classes as &$class_row) {
            $cid = (int)$class_row['class_id'];
            $regular = $counts_by_class[$cid]['regular_bookings'] ?? 0;
            $trial   = $counts_by_class[$cid]['trial_bookings'] ?? 0;
            $class_row['regular_bookings'] = $regular;
            $class_row['trial_bookings']   = $trial;
            $class_row['booking_count']    = $regular + $trial;
        }
        unset($class_row);
    }
    unset($day_classes);

    echo json_encode([
        'success' => true,
        'schedule' => $schedule,
        'dates' => $dates,
        'week_start' => $start_of_week->format('Y-m-d'),
        'week_end' => $end_of_week->format('Y-m-d'),
        'total_bookings' => $total_weekly_bookings,
        'week_offset' => $week_offset,
        'can_manage_classes' => $includeInactive
    ], JSON_UNESCAPED_UNICODE);

} catch (Exception $e) {
    error_log("Error in api/weekly-schedule.php: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'An error occurred while fetching schedule',
        'error' => $e->getMessage()
    ]);
}
?>

