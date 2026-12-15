<?php

require_once __DIR__ . '/env.php';

/**
 * Booking statuses that count toward class headcount.
 *
 * @return string[]
 */
function dailyBriefActiveBookingStatuses(): array
{
    return ['booked', 'confirmed', 'attended'];
}

/**
 * SQL condition matching anyone booked, confirmed, or checked in.
 */
function dailyBriefActiveBookingWhereClause(): string
{
    $placeholders = implode(',', array_fill(0, count(dailyBriefActiveBookingStatuses()), '?'));

    return "(
            status IN ($placeholders)
            OR (attended = 1 AND status NOT IN ('cancelled', 'no_show', 'waitlist'))
        )";
}

/**
 * @return array{types: string, params: array<int|string>}
 */
function dailyBriefActiveBookingBindParams(): array
{
    return [
        'types' => str_repeat('s', count(dailyBriefActiveBookingStatuses())),
        'params' => dailyBriefActiveBookingStatuses(),
    ];
}

/**
 * @return array{0: DateTime, 1: DateTime}
 */
function dailyBriefCalendarWeekBounds(DateTime $today): array
{
    $start = (clone $today)->modify('monday this week');
    $end = (clone $start)->modify('+6 days');

    return [$start, $end];
}

/**
 * Fetch booking + trial counts for a class on a specific date.
 *
 * @return array{regular: int, trial: int, total: int}
 */
function dailyBriefClassBookingCounts(mysqli $link, int $classId, string $date): array
{
    $bookingWhere = dailyBriefActiveBookingWhereClause();
    $bookingBind = dailyBriefActiveBookingBindParams();

    $regular = 0;
    $regularSql = "SELECT COUNT(*) AS total
        FROM bookings
        WHERE class_id = ?
          AND booking_date = ?
          AND $bookingWhere";
    if ($stmt = mysqli_prepare($link, $regularSql)) {
        $types = 'is' . $bookingBind['types'];
        $params = array_merge([$classId, $date], $bookingBind['params']);
        mysqli_stmt_bind_param($stmt, $types, ...$params);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $regular = (int) (mysqli_fetch_assoc($result)['total'] ?? 0);
        mysqli_stmt_close($stmt);
    }

    $trial = 0;
    $trialSql = "SELECT COUNT(*) AS total
        FROM trial_bookings
        WHERE class_id = ?
          AND booking_date = ?
          AND status = 'scheduled'";
    if ($stmt = mysqli_prepare($link, $trialSql)) {
        mysqli_stmt_bind_param($stmt, 'is', $classId, $date);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $trial = (int) (mysqli_fetch_assoc($result)['total'] ?? 0);
        mysqli_stmt_close($stmt);
    }

    return [
        'regular' => $regular,
        'trial' => $trial,
        'total' => $regular + $trial,
    ];
}

/**
 * Collect gym data for the daily brief.
 *
 * @param mysqli $link
 * @return array<string, mixed>
 */
function collectDailyData(mysqli $link): array
{
    date_default_timezone_set('Asia/Taipei');
    mysqli_query($link, "SET time_zone = '+08:00'");

    $today = new DateTime('today');
    $yesterday = (clone $today)->modify('-1 day');
    [$weekStart, $weekEnd] = dailyBriefCalendarWeekBounds($today);

    $todayDate = $today->format('Y-m-d');
    $yesterdayDate = $yesterday->format('Y-m-d');
    $todayDayName = $today->format('l');
    $weekStartDate = $weekStart->format('Y-m-d');
    $weekEndDate = $weekEnd->format('Y-m-d');
    $monthStartDate = $today->format('Y-m-01');
    $yesterdayStart = $yesterdayDate . ' 00:00:00';
    $todayStart = $todayDate . ' 00:00:00';

    $data = [
        'meta' => [
            'generated_at' => (new DateTime())->format('Y-m-d H:i:s T'),
            'today_date' => $todayDate,
            'today_day' => $todayDayName,
            'yesterday_date' => $yesterdayDate,
            'week_start' => $weekStartDate,
            'week_end' => $weekEndDate,
            'month_start' => $monthStartDate,
        ],
        'classes_today' => [],
        'classes_today_total' => 0,
        'bookings' => [
            'new_yesterday' => 0,
            'classes_yesterday' => 0,
            'for_today' => 0,
            'cancellations_yesterday' => 0,
        ],
        'members' => [
            'new_signups' => [],
            'expiring_soon' => [],
            'active_count' => 0,
        ],
        'revenue' => [
            'yesterday' => null,
            'week' => null,
            'month' => null,
            'recently_overdue' => [],
        ],
        'churn_risk' => [],
        'birthdays' => [],
        'low_credit_passes' => [],
        're_engagement' => [],
        'week' => [
            'days' => [],
            'low_attendance' => [],
            'fully_booked' => [],
        ],
    ];

    $bookingWhere = dailyBriefActiveBookingWhereClause();
    $bookingBind = dailyBriefActiveBookingBindParams();

    // --- Today's classes ---
    $classesSql = "SELECT
            c.id,
            c.name,
            c.name_zh,
            c.start_time,
            c.end_time,
            c.capacity,
            CONCAT(COALESCE(coach.first_name, ''), ' ', COALESCE(coach.last_name, '')) AS instructor
        FROM classes c
        LEFT JOIN users coach ON c.coach_id = coach.id
        WHERE c.is_active = 1
          AND c.day_of_week = ?
        ORDER BY c.start_time";

    if ($stmt = mysqli_prepare($link, $classesSql)) {
        mysqli_stmt_bind_param($stmt, 's', $todayDayName);
        if (mysqli_stmt_execute($stmt)) {
            $result = mysqli_stmt_get_result($stmt);
            while ($row = mysqli_fetch_assoc($result)) {
                $counts = dailyBriefClassBookingCounts($link, (int) $row['id'], $todayDate);
                $booked = $counts['total'];
                $capacity = (int) ($row['capacity'] ?? 20);
                $instructor = trim($row['instructor']) ?: 'TBD';

                $data['classes_today'][] = [
                    'id' => (int) $row['id'],
                    'name' => $row['name'],
                    'name_zh' => $row['name_zh'] ?? '',
                    'time' => date('g:i A', strtotime($row['start_time'])),
                    'start_time' => $row['start_time'],
                    'instructor' => $instructor,
                    'capacity' => $capacity,
                    'booked' => $booked,
                    'is_full' => $capacity > 0 && $booked >= $capacity,
                    'is_low' => $booked < 3,
                ];
            }
        }
        mysqli_stmt_close($stmt);
    }

    $data['classes_today_total'] = count($data['classes_today']);

    // --- Bookings ---
    // New bookings created yesterday for the current calendar week.
    $newYesterdaySql = "SELECT COUNT(*) AS total
        FROM bookings
        WHERE created_at >= ?
          AND created_at < ?
          AND booking_date BETWEEN ? AND ?
          AND $bookingWhere";
    if ($stmt = mysqli_prepare($link, $newYesterdaySql)) {
        $types = 'ssss' . $bookingBind['types'];
        $params = array_merge([$yesterdayStart, $todayStart, $weekStartDate, $weekEndDate], $bookingBind['params']);
        mysqli_stmt_bind_param($stmt, $types, ...$params);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $data['bookings']['new_yesterday'] = (int) (mysqli_fetch_assoc($result)['total'] ?? 0);
        mysqli_stmt_close($stmt);
    }

    // Bookings scheduled for yesterday's classes.
    $classesYesterdaySql = "SELECT COUNT(*) AS total
        FROM bookings
        WHERE booking_date = ?
          AND $bookingWhere";
    if ($stmt = mysqli_prepare($link, $classesYesterdaySql)) {
        $types = 's' . $bookingBind['types'];
        $params = array_merge([$yesterdayDate], $bookingBind['params']);
        mysqli_stmt_bind_param($stmt, $types, ...$params);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $data['bookings']['classes_yesterday'] = (int) (mysqli_fetch_assoc($result)['total'] ?? 0);
        mysqli_stmt_close($stmt);
    }

    $trialYesterdaySql = "SELECT COUNT(*) AS total
        FROM trial_bookings
        WHERE booking_date = ?
          AND status = 'scheduled'";
    if ($stmt = mysqli_prepare($link, $trialYesterdaySql)) {
        mysqli_stmt_bind_param($stmt, 's', $yesterdayDate);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $data['bookings']['classes_yesterday'] += (int) (mysqli_fetch_assoc($result)['total'] ?? 0);
        mysqli_stmt_close($stmt);
    }

    $todayBookingsSql = "SELECT COUNT(*) AS total
        FROM bookings
        WHERE booking_date = ?
          AND $bookingWhere";
    if ($stmt = mysqli_prepare($link, $todayBookingsSql)) {
        $types = 's' . $bookingBind['types'];
        $params = array_merge([$todayDate], $bookingBind['params']);
        mysqli_stmt_bind_param($stmt, $types, ...$params);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $data['bookings']['for_today'] = (int) (mysqli_fetch_assoc($result)['total'] ?? 0);
        mysqli_stmt_close($stmt);
    }

    if ($stmt = mysqli_prepare($link, $trialYesterdaySql)) {
        mysqli_stmt_bind_param($stmt, 's', $todayDate);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $data['bookings']['for_today'] += (int) (mysqli_fetch_assoc($result)['total'] ?? 0);
        mysqli_stmt_close($stmt);
    }

    $cancelledSql = "SELECT COUNT(*) AS total
        FROM bookings
        WHERE status = 'cancelled'
          AND booking_date = ?";
    if ($stmt = mysqli_prepare($link, $cancelledSql)) {
        mysqli_stmt_bind_param($stmt, 's', $yesterdayDate);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $data['bookings']['cancellations_yesterday'] = (int) (mysqli_fetch_assoc($result)['total'] ?? 0);
        mysqli_stmt_close($stmt);
    }

    $trialCancelledSql = "SELECT COUNT(*) AS total
        FROM trial_bookings
        WHERE status = 'cancelled'
          AND booking_date = ?";
    if ($stmt = mysqli_prepare($link, $trialCancelledSql)) {
        mysqli_stmt_bind_param($stmt, 's', $yesterdayDate);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $data['bookings']['cancellations_yesterday'] += (int) (mysqli_fetch_assoc($result)['total'] ?? 0);
        mysqli_stmt_close($stmt);
    }

    // --- Members ---
    $newMembersSql = "SELECT first_name, last_name, email, created_at
        FROM users
        WHERE role = 'member'
          AND created_at >= DATE_SUB(NOW(), INTERVAL 24 HOUR)
        ORDER BY created_at DESC";
    if ($result = mysqli_query($link, $newMembersSql)) {
        while ($row = mysqli_fetch_assoc($result)) {
            $data['members']['new_signups'][] = [
                'name' => trim($row['first_name'] . ' ' . $row['last_name']),
                'email' => $row['email'],
                'created_at' => $row['created_at'],
            ];
        }
        mysqli_free_result($result);
    }

    $newTrialsSql = "SELECT first_name, last_name, email, created_at
        FROM trial_members
        WHERE created_at >= DATE_SUB(NOW(), INTERVAL 24 HOUR)
        ORDER BY created_at DESC";
    if ($result = mysqli_query($link, $newTrialsSql)) {
        while ($row = mysqli_fetch_assoc($result)) {
            $data['members']['new_signups'][] = [
                'name' => trim($row['first_name'] . ' ' . $row['last_name']),
                'email' => $row['email'],
                'created_at' => $row['created_at'],
                'type' => 'trial',
            ];
        }
        mysqli_free_result($result);
    }

    $expiringSql = "SELECT u.first_name, u.last_name, am.end_date, am.membership_type
        FROM active_memberships am
        INNER JOIN users u ON u.id = am.user_id
        WHERE am.end_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 7 DAY)
          AND am.payment_status IN ('paid', 'active')
        ORDER BY am.end_date ASC";
    if ($result = mysqli_query($link, $expiringSql)) {
        while ($row = mysqli_fetch_assoc($result)) {
            $data['members']['expiring_soon'][] = [
                'name' => trim($row['first_name'] . ' ' . $row['last_name']),
                'expiry_date' => $row['end_date'],
                'membership_type' => $row['membership_type'],
            ];
        }
        mysqli_free_result($result);
    }

    $activeCountSql = "SELECT COUNT(DISTINCT user_id) AS active_count
        FROM active_memberships
        WHERE end_date >= CURDATE()";
    if ($result = mysqli_query($link, $activeCountSql)) {
        $data['members']['active_count'] = (int) (mysqli_fetch_assoc($result)['active_count'] ?? 0);
        mysqli_free_result($result);
    }

    // --- Revenue ---
    $revenueSql = "SELECT COALESCE(SUM(payment_amount), 0) AS total
        FROM payment_history
        WHERE payment_date = ?
          AND payment_status = 'completed'";
    if ($stmt = mysqli_prepare($link, $revenueSql)) {
        mysqli_stmt_bind_param($stmt, 's', $yesterdayDate);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $data['revenue']['yesterday'] = (float) (mysqli_fetch_assoc($result)['total'] ?? 0);
        mysqli_stmt_close($stmt);
    }

    $weekRevenueSql = "SELECT COALESCE(SUM(payment_amount), 0) AS total
        FROM payment_history
        WHERE payment_date BETWEEN ? AND ?
          AND payment_status = 'completed'";
    if ($stmt = mysqli_prepare($link, $weekRevenueSql)) {
        mysqli_stmt_bind_param($stmt, 'ss', $weekStartDate, $todayDate);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $data['revenue']['week'] = (float) (mysqli_fetch_assoc($result)['total'] ?? 0);
        mysqli_stmt_close($stmt);
    }

    $monthRevenueSql = "SELECT COALESCE(SUM(payment_amount), 0) AS total
        FROM payment_history
        WHERE payment_date BETWEEN ? AND ?
          AND payment_status = 'completed'";
    if ($stmt = mysqli_prepare($link, $monthRevenueSql)) {
        mysqli_stmt_bind_param($stmt, 'ss', $monthStartDate, $todayDate);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $data['revenue']['month'] = (float) (mysqli_fetch_assoc($result)['total'] ?? 0);
        mysqli_stmt_close($stmt);
    }

    $overdueSql = "SELECT u.first_name, u.last_name, am.membership_type, am.end_date, am.payment_amount
        FROM active_memberships am
        INNER JOIN users u ON u.id = am.user_id
        WHERE am.payment_status = 'overdue'
          AND am.end_date >= DATE_SUB(CURDATE(), INTERVAL 14 DAY)
          AND am.end_date < CURDATE()
        ORDER BY am.end_date DESC
        LIMIT 20";
    if ($result = mysqli_query($link, $overdueSql)) {
        while ($row = mysqli_fetch_assoc($result)) {
            $data['revenue']['recently_overdue'][] = [
                'name' => trim($row['first_name'] . ' ' . $row['last_name']),
                'membership_type' => $row['membership_type'],
                'end_date' => $row['end_date'],
                'amount' => $row['payment_amount'],
            ];
        }
        mysqli_free_result($result);
    }

    // --- Churn risk: active members with no attendance 14+ days vs prior pattern ---
    $churnSql = "SELECT
            u.id,
            u.first_name,
            u.last_name,
            u.email,
            MAX(CASE WHEN b.attended = 1 THEN b.booking_date END) AS last_attendance,
            DATEDIFF(CURDATE(), MAX(CASE WHEN b.attended = 1 THEN b.booking_date END)) AS days_since_attendance,
            (
                SELECT COUNT(*)
                FROM bookings b2
                WHERE b2.user_id = u.id
                  AND b2.attended = 1
                  AND b2.booking_date BETWEEN DATE_SUB(CURDATE(), INTERVAL 104 DAY) AND DATE_SUB(CURDATE(), INTERVAL 15 DAY)
            ) AS prior_attendance_count
        FROM users u
        INNER JOIN active_memberships am ON am.user_id = u.id AND am.end_date >= CURDATE()
        LEFT JOIN bookings b ON b.user_id = u.id AND b.attended = 1
        WHERE u.role = 'member'
        GROUP BY u.id, u.first_name, u.last_name, u.email
        HAVING days_since_attendance >= 14
           AND prior_attendance_count >= 4
        ORDER BY days_since_attendance DESC, prior_attendance_count DESC
        LIMIT 25";
    if ($result = mysqli_query($link, $churnSql)) {
        while ($row = mysqli_fetch_assoc($result)) {
            $priorCount = (int) $row['prior_attendance_count'];
            $weeksTracked = 13;
            $avgPerWeek = round($priorCount / $weeksTracked, 1);

            $data['churn_risk'][] = [
                'name' => trim($row['first_name'] . ' ' . $row['last_name']),
                'email' => $row['email'],
                'last_attendance' => $row['last_attendance'],
                'days_since_attendance' => (int) $row['days_since_attendance'],
                'prior_attendance_count' => $priorCount,
                'avg_classes_per_week' => $avgPerWeek,
            ];
        }
        mysqli_free_result($result);
    }

    // --- Birthdays in the next 7 days ---
    $birthdaysSql = "SELECT
            u.first_name,
            u.last_name,
            u.dob,
            DATE(
                CONCAT(
                    IF(
                        DATE_FORMAT(u.dob, '%m-%d') >= DATE_FORMAT(CURDATE(), '%m-%d'),
                        YEAR(CURDATE()),
                        YEAR(CURDATE()) + 1
                    ),
                    '-',
                    DATE_FORMAT(u.dob, '%m-%d')
                )
            ) AS next_birthday
        FROM users u
        WHERE u.role = 'member'
          AND u.dob IS NOT NULL
          AND u.dob != '0000-00-00'
          AND u.dob != ''
        HAVING next_birthday BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 7 DAY)
        ORDER BY next_birthday ASC
        LIMIT 20";
    if ($result = mysqli_query($link, $birthdaysSql)) {
        while ($row = mysqli_fetch_assoc($result)) {
            $data['birthdays'][] = [
                'name' => trim($row['first_name'] . ' ' . $row['last_name']),
                'dob' => $row['dob'],
                'next_birthday' => $row['next_birthday'],
            ];
        }
        mysqli_free_result($result);
    }

    // --- Low credit class pass holders ---
    $lowCreditsSql = "SELECT
            u.first_name,
            u.last_name,
            am.membership_type,
            am.class_credits,
            am.end_date
        FROM active_memberships am
        INNER JOIN users u ON u.id = am.user_id
        LEFT JOIN membership_plans mp ON am.membership_type = mp.plan_name
        WHERE am.end_date >= CURDATE()
          AND am.class_credits IS NOT NULL
          AND am.class_credits <= 2
          AND (mp.class_pass = 1 OR am.membership_type LIKE '%Class%')
        ORDER BY am.class_credits ASC, am.end_date ASC
        LIMIT 25";
    if ($result = mysqli_query($link, $lowCreditsSql)) {
        while ($row = mysqli_fetch_assoc($result)) {
            $data['low_credit_passes'][] = [
                'name' => trim($row['first_name'] . ' ' . $row['last_name']),
                'membership_type' => $row['membership_type'],
                'credits_remaining' => (int) $row['class_credits'],
                'end_date' => $row['end_date'],
            ];
        }
        mysqli_free_result($result);
    }

    // --- Re-engagement: active members with no booking in 14+ days ---
    $reEngagementSql = "SELECT
            u.first_name,
            u.last_name,
            u.email,
            am.membership_type,
            MAX(b.booking_date) AS last_booking,
            DATEDIFF(CURDATE(), MAX(b.booking_date)) AS days_since_booking
        FROM users u
        INNER JOIN active_memberships am ON am.user_id = u.id AND am.end_date >= CURDATE()
        LEFT JOIN bookings b ON b.user_id = u.id
            AND (
                b.status IN ('booked', 'confirmed', 'attended')
                OR (b.attended = 1 AND b.status NOT IN ('cancelled', 'no_show', 'waitlist'))
            )
        WHERE u.role = 'member'
        GROUP BY u.id, u.first_name, u.last_name, u.email, am.membership_type
        HAVING last_booking IS NOT NULL
           AND days_since_booking >= 14
        ORDER BY days_since_booking DESC, last_booking ASC
        LIMIT 25";
    if ($result = mysqli_query($link, $reEngagementSql)) {
        while ($row = mysqli_fetch_assoc($result)) {
            $data['re_engagement'][] = [
                'name' => trim($row['first_name'] . ' ' . $row['last_name']),
                'email' => $row['email'],
                'membership_type' => $row['membership_type'],
                'last_booking' => $row['last_booking'],
                'days_since_booking' => (int) $row['days_since_booking'],
            ];
        }
        mysqli_free_result($result);
    }

    // --- Current calendar week class sign-ups ---
    $daysOfWeek = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];
    $cursor = clone $weekStart;
    foreach ($daysOfWeek as $dayName) {
        $dateStr = $cursor->format('Y-m-d');
        $dayEntry = [
            'day' => $dayName,
            'date' => $dateStr,
            'classes' => [],
        ];

        $weekClassesSql = "SELECT
                c.id,
                c.name,
                c.name_zh,
                c.start_time,
                c.capacity,
                CONCAT(COALESCE(coach.first_name, ''), ' ', COALESCE(coach.last_name, '')) AS instructor
            FROM classes c
            LEFT JOIN users coach ON c.coach_id = coach.id
            WHERE c.is_active = 1
              AND c.day_of_week = ?
            ORDER BY c.start_time";

        if ($stmt = mysqli_prepare($link, $weekClassesSql)) {
            mysqli_stmt_bind_param($stmt, 's', $dayName);
            if (mysqli_stmt_execute($stmt)) {
                $result = mysqli_stmt_get_result($stmt);
                while ($row = mysqli_fetch_assoc($result)) {
                    $counts = dailyBriefClassBookingCounts($link, (int) $row['id'], $dateStr);
                    $booked = $counts['total'];
                    $capacity = (int) ($row['capacity'] ?? 20);
                    $classEntry = [
                        'date' => $dateStr,
                        'day' => $dayName,
                        'name' => $row['name'],
                        'name_zh' => $row['name_zh'] ?? '',
                        'time' => date('g:i A', strtotime($row['start_time'])),
                        'instructor' => trim($row['instructor']) ?: 'TBD',
                        'booked' => $booked,
                        'capacity' => $capacity,
                        'is_full' => $capacity > 0 && $booked >= $capacity,
                        'is_low' => $booked < 3,
                    ];

                    $dayEntry['classes'][] = $classEntry;

                    if ($classEntry['is_full']) {
                        $data['week']['fully_booked'][] = $classEntry;
                    } elseif ($classEntry['is_low']) {
                        $data['week']['low_attendance'][] = $classEntry;
                    }
                }
            }
            mysqli_stmt_close($stmt);
        }

        $data['week']['days'][] = $dayEntry;
        $cursor->modify('+1 day');
    }

    return $data;
}
