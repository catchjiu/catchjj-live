<?php

require_once __DIR__ . '/class_booking_time_helpers.php';

function ensureBookingsStaffColumn($link) {
    static $checked = false;
    if ($checked) {
        return;
    }
    $checked = true;

    $col_chk = mysqli_query($link,
        "SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE()
           AND TABLE_NAME   = 'bookings'
           AND COLUMN_NAME  = 'added_by_staff'
         LIMIT 1"
    );
    if (!$col_chk || mysqli_num_rows($col_chk) === 0) {
        @mysqli_query($link,
            'ALTER TABLE bookings ADD COLUMN added_by_staff TINYINT(1) NOT NULL DEFAULT 0'
        );
    }
}

function memberTypeIsKid($member_type) {
    $mt = strtolower(trim((string)$member_type));
    if ($mt === '') {
        return false;
    }
    return stripos($mt, 'child') !== false
        || stripos($mt, 'girls') !== false
        || $mt === 'both';
}

function weeksElapsedThisYear() {
    $start = new DateTime(date('Y-01-01'));
    $now   = new DateTime('today');
    $days  = max(1, (int)$start->diff($now)->days + 1);
    return max(1, round($days / 7, 1));
}

function memberBookingClassHasEnded(array $row, $now = null) {
    if (!empty($row['booking_date']) && !empty($row['end_time'])) {
        $window = getClassBookingWindowStatus(
            $row['booking_date'],
            $row['start_time'] ?? '00:00:00',
            $row['end_time'],
            $now
        );
        return $window['has_ended'];
    }
    if (!empty($row['booking_date'])) {
        return $row['booking_date'] < date('Y-m-d');
    }
    return false;
}

function classifyMemberBookingDisplay($row) {
    $status      = $row['status'] ?? 'booked';
    $attended    = (int)($row['attended'] ?? 0);
    $coach_added = (int)($row['added_by_staff'] ?? 0);

    if ($status === 'no_show') {
        return [
            'type'     => 'no_show',
            'label_en' => 'No show',
            'label_zh' => '缺席',
            'warning'  => true,
            'border'   => 'amber',
        ];
    }
    if ($coach_added === 1) {
        return [
            'type'     => 'coach_added',
            'label_en' => 'Coach added',
            'label_zh' => '教練加名',
            'warning'  => true,
            'border'   => 'amber',
        ];
    }
    if (memberBookingClassHasEnded($row) && ($attended === 1 || $status === 'attended')) {
        return [
            'type'     => 'attended',
            'label_en' => 'Attended',
            'label_zh' => '已出席',
            'warning'  => false,
            'border'   => 'emerald',
        ];
    }

    return [
        'type'     => 'booked',
        'label_en' => 'Booked',
        'label_zh' => '已預約',
        'warning'  => false,
        'border'   => 'blue',
    ];
}

function getThisWeekMemberClasses($link, $user_id) {
    ensureBookingsStaffColumn($link);

    $start_of_week = date('Y-m-d', strtotime('monday this week'));
    $end_of_week   = date('Y-m-d', strtotime('sunday this week'));

    $sql = "SELECT b.id AS booking_id, b.booking_date, b.status, b.attended,
                   COALESCE(b.added_by_staff, 0) AS added_by_staff,
                   c.id AS class_id, c.name, c.name_zh, c.start_time, c.end_time,
                   DAYNAME(b.booking_date) AS day_name,
                   u.first_name AS coach_first_name, u.last_name AS coach_last_name
            FROM bookings b
            JOIN classes c ON b.class_id = c.id
            LEFT JOIN users u ON c.coach_id = u.id
            WHERE b.user_id = ?
              AND b.booking_date BETWEEN ? AND ?
              AND b.status NOT IN ('cancelled', 'waitlist')
            ORDER BY b.booking_date ASC, c.start_time ASC";

    $classes = [];
    if ($stmt = mysqli_prepare($link, $sql)) {
        mysqli_stmt_bind_param($stmt, 'iss', $user_id, $start_of_week, $end_of_week);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        while ($row = mysqli_fetch_assoc($result)) {
            $row['coach_name'] = trim(($row['coach_first_name'] ?? '') . ' ' . ($row['coach_last_name'] ?? ''));
            $row['display']    = classifyMemberBookingDisplay($row);
            $classes[]         = $row;
        }
        mysqli_stmt_close($stmt);
    }

    return $classes;
}

function getCohortAveragePerWeek($link, $is_kid_cohort, $year_start) {
    $weeks = weeksElapsedThisYear();

    if ($is_kid_cohort) {
        $cohort_sql = "SELECT AVG(class_count) AS avg_classes
                       FROM (
                           SELECT b.user_id, COUNT(*) AS class_count
                           FROM bookings b
                           INNER JOIN users u ON u.id = b.user_id
                           WHERE b.attended = 1
                             AND b.booking_date >= ?
                             AND u.role IN ('member', 'tainan', 'student')
                             AND (
                                 LOWER(u.member_type) LIKE '%child%'
                                 OR LOWER(u.member_type) LIKE '%girls%'
                                 OR LOWER(u.member_type) = 'both'
                             )
                           GROUP BY b.user_id
                           HAVING class_count > 0
                       ) cohort";
    } else {
        $cohort_sql = "SELECT AVG(class_count) AS avg_classes
                       FROM (
                           SELECT b.user_id, COUNT(*) AS class_count
                           FROM bookings b
                           INNER JOIN users u ON u.id = b.user_id
                           WHERE b.attended = 1
                             AND b.booking_date >= ?
                             AND u.role IN ('member', 'tainan', 'student')
                             AND (
                                 u.member_type IS NULL
                                 OR u.member_type = ''
                                 OR (
                                     LOWER(u.member_type) NOT LIKE '%child%'
                                     AND LOWER(u.member_type) NOT LIKE '%girls%'
                                     AND LOWER(u.member_type) <> 'both'
                                 )
                             )
                           GROUP BY b.user_id
                           HAVING class_count > 0
                       ) cohort";
    }

    $avg_classes = 0.0;
    if ($stmt = mysqli_prepare($link, $cohort_sql)) {
        mysqli_stmt_bind_param($stmt, 's', $year_start);
        mysqli_stmt_execute($stmt);
        $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
        $avg_classes = (float)($row['avg_classes'] ?? 0);
        mysqli_stmt_close($stmt);
    }

    return $weeks > 0 ? round($avg_classes / $weeks, 1) : 0.0;
}

function getMyClassesYearData($link, $user_id, $member_type) {
    ensureBookingsStaffColumn($link);

    $year_start = date('Y-01-01');
    $weeks      = weeksElapsedThisYear();
    $is_kid     = memberTypeIsKid($member_type);

    $stats = [
        'total_attended'     => 0,
        'avg_per_week'       => 0.0,
        'cohort_avg_week'    => 0.0,
        'cohort_label_en'    => $is_kid ? 'Junior members' : 'Adult members',
        'cohort_label_zh'    => $is_kid ? '青少年會員' : '成人會員',
        'no_shows'           => 0,
        'missed_signups'     => 0,
        'comparison_diff'    => 0.0,
        'comparison_ahead'   => false,
    ];

    $stats_sql = "SELECT
                    SUM(b.attended = 1 AND TIMESTAMP(b.booking_date, c.end_time) <= NOW()) AS total_attended,
                    SUM(b.status = 'no_show') AS no_shows,
                    SUM(b.added_by_staff = 1) AS missed_signups
                  FROM bookings b
                  JOIN classes c ON b.class_id = c.id
                  WHERE b.user_id = ? AND b.booking_date >= ?";

    if ($stmt = mysqli_prepare($link, $stats_sql)) {
        mysqli_stmt_bind_param($stmt, 'is', $user_id, $year_start);
        mysqli_stmt_execute($stmt);
        $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
        mysqli_stmt_close($stmt);

        if ($row) {
            $stats['total_attended'] = (int)($row['total_attended'] ?? 0);
            $stats['no_shows']       = (int)($row['no_shows'] ?? 0);
            $stats['missed_signups'] = (int)($row['missed_signups'] ?? 0);
        }
    }

    $stats['avg_per_week']    = round($stats['total_attended'] / $weeks, 1);
    $stats['cohort_avg_week'] = getCohortAveragePerWeek($link, $is_kid, $year_start);
    $stats['comparison_diff'] = round($stats['avg_per_week'] - $stats['cohort_avg_week'], 1);
    $stats['comparison_ahead'] = $stats['comparison_diff'] >= 0;

    $list_sql = "SELECT b.id AS booking_id, b.booking_date,
                        c.name, c.name_zh, c.start_time, c.end_time,
                        u.first_name AS coach_first_name, u.last_name AS coach_last_name
                 FROM bookings b
                 JOIN classes c ON b.class_id = c.id
                 LEFT JOIN users u ON c.coach_id = u.id
                 WHERE b.user_id = ?
                   AND b.attended = 1
                   AND b.booking_date >= ?
                   AND TIMESTAMP(b.booking_date, c.end_time) <= NOW()
                 ORDER BY b.booking_date DESC, c.start_time DESC";

    $by_month = [];
    if ($stmt = mysqli_prepare($link, $list_sql)) {
        mysqli_stmt_bind_param($stmt, 'is', $user_id, $year_start);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        while ($row = mysqli_fetch_assoc($result)) {
            $row['coach_name'] = trim(($row['coach_first_name'] ?? '') . ' ' . ($row['coach_last_name'] ?? ''));
            $month_key = date('Y-m', strtotime($row['booking_date']));
            if (!isset($by_month[$month_key])) {
                $by_month[$month_key] = [
                    'label'   => date('F Y', strtotime($row['booking_date'] . ' 12:00:00')),
                    'label_zh'=> date('Y年n月', strtotime($row['booking_date'] . ' 12:00:00')),
                    'classes' => [],
                ];
            }
            $by_month[$month_key]['classes'][] = $row;
        }
        mysqli_stmt_close($stmt);
    }

    return [
        'stats'    => $stats,
        'by_month' => $by_month,
    ];
}

function memberClassBorderClass($border) {
    $map = [
        'emerald' => 'border-emerald-500',
        'amber'   => 'border-amber-500',
        'blue'    => 'border-blue-500',
    ];
    return $map[$border] ?? 'border-slate-600';
}

function memberClassBadgeClasses($display) {
    if (!empty($display['warning'])) {
        return 'bg-amber-500/15 text-amber-400 border-amber-500/30';
    }
    if ($display['type'] === 'attended') {
        return 'bg-emerald-500/15 text-emerald-400 border-emerald-500/30';
    }
    if ($display['type'] === 'booked') {
        return 'bg-blue-500/15 text-blue-400 border-blue-500/30';
    }
    return 'bg-slate-500/15 text-slate-400 border-slate-500/30';
}
