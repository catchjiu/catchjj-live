<?php
/**
 * API Endpoint: Class Attendance Stats
 * Returns monthly and yearly average attendance for each class
 */

require_once '../db_config.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

try {
    if (!$link) {
        throw new Exception('Database connection not available');
    }

    $today = new DateTime();

    // Allow caller to specify year/month; default to current
    $req_year  = isset($_GET['year'])  ? (int)$_GET['year']  : (int)$today->format('Y');
    $req_month = isset($_GET['month']) ? (int)$_GET['month'] : (int)$today->format('m');

    // Clamp to valid range
    $req_month = max(1, min(12, $req_month));
    $req_year  = max(2020, min((int)$today->format('Y'), $req_year));

    $year  = (string)$req_year;
    $month = str_pad((string)$req_month, 2, '0', STR_PAD_LEFT);

    $sel_date    = new DateTime("$year-$month-01");
    $month_start = $sel_date->format('Y-m-01');
    $month_end   = $sel_date->format('Y-m-t');
    $year_start  = "$year-01-01";
    $year_end    = "$year-12-31";

    // Pull all classes with monthly + yearly booking totals (regular + trial combined)
    $sql = "
        SELECT
            c.id          AS class_id,
            c.name,
            c.name_zh,
            c.day_of_week,
            c.start_time,

            /* ---- monthly regular ---- */
            COALESCE(mr.m_reg_total,  0) AS m_reg_total,
            COALESCE(mr.m_reg_days,   0) AS m_reg_days,

            /* ---- monthly trial ---- */
            COALESCE(mt.m_tri_total,  0) AS m_tri_total,
            COALESCE(mt.m_tri_days,   0) AS m_tri_days,

            /* ---- yearly regular ---- */
            COALESCE(yr.y_reg_total,  0) AS y_reg_total,
            COALESCE(yr.y_reg_days,   0) AS y_reg_days,

            /* ---- yearly trial ---- */
            COALESCE(yt.y_tri_total,  0) AS y_tri_total,
            COALESCE(yt.y_tri_days,   0) AS y_tri_days

        FROM classes c

        LEFT JOIN (
            SELECT class_id,
                   COUNT(*)                  AS m_reg_total,
                   COUNT(DISTINCT booking_date) AS m_reg_days
            FROM   bookings
            WHERE  booking_date BETWEEN ? AND ?
            GROUP  BY class_id
        ) mr ON c.id = mr.class_id

        LEFT JOIN (
            SELECT class_id,
                   COUNT(*)                  AS m_tri_total,
                   COUNT(DISTINCT booking_date) AS m_tri_days
            FROM   trial_bookings
            WHERE  booking_date BETWEEN ? AND ? AND status = 'scheduled'
            GROUP  BY class_id
        ) mt ON c.id = mt.class_id

        LEFT JOIN (
            SELECT class_id,
                   COUNT(*)                  AS y_reg_total,
                   COUNT(DISTINCT booking_date) AS y_reg_days
            FROM   bookings
            WHERE  booking_date BETWEEN ? AND ?
            GROUP  BY class_id
        ) yr ON c.id = yr.class_id

        LEFT JOIN (
            SELECT class_id,
                   COUNT(*)                  AS y_tri_total,
                   COUNT(DISTINCT booking_date) AS y_tri_days
            FROM   trial_bookings
            WHERE  booking_date BETWEEN ? AND ? AND status = 'scheduled'
            GROUP  BY class_id
        ) yt ON c.id = yt.class_id

        ORDER BY c.start_time, c.name
    ";

    $stats = [];

    if ($stmt = mysqli_prepare($link, $sql)) {
        mysqli_stmt_bind_param(
            $stmt, "ssssssss",
            $month_start, $month_end,
            $month_start, $month_end,
            $year_start,  $year_end,
            $year_start,  $year_end
        );

        if (mysqli_stmt_execute($stmt)) {
            $result = mysqli_stmt_get_result($stmt);
            while ($row = mysqli_fetch_assoc($result)) {
                $m_total    = (int)$row['m_reg_total'] + (int)$row['m_tri_total'];
                $m_sessions = max((int)$row['m_reg_days'], (int)$row['m_tri_days']);

                $y_total    = (int)$row['y_reg_total'] + (int)$row['y_tri_total'];
                $y_sessions = max((int)$row['y_reg_days'], (int)$row['y_tri_days']);

                $stats[] = [
                    'class_id'         => (int)$row['class_id'],
                    'name'             => $row['name'],
                    'name_zh'          => $row['name_zh'],
                    'day_of_week'      => $row['day_of_week'],
                    'start_time'       => $row['start_time'],
                    'monthly_total'    => $m_total,
                    'monthly_sessions' => $m_sessions,
                    'monthly_avg'      => $m_sessions > 0 ? round($m_total / $m_sessions, 1) : 0,
                    'yearly_total'     => $y_total,
                    'yearly_sessions'  => $y_sessions,
                    'yearly_avg'       => $y_sessions > 0 ? round($y_total / $y_sessions, 1) : 0,
                ];
            }
        }
        mysqli_stmt_close($stmt);
    }

    echo json_encode([
        'success'     => true,
        'stats'       => $stats,
        'month_label' => $sel_date->format('F Y'),
        'year_label'  => $year,
        'month'       => (int)$req_month,
        'year'        => (int)$req_year,
    ]);

} catch (Exception $e) {
    error_log("Error in api/class-stats.php: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'An error occurred',
        'error'   => $e->getMessage(),
    ]);
}
?>
