<?php

require_once __DIR__ . '/class_booking_time_helpers.php';

/**
 * Mark regular + trial bookings as attended once class end time has passed.
 * (trial_bookings.status enum is 'scheduled','attended','no_show','cancelled'.)
 * Skips cancelled, no_show, waitlist, and already-attended bookings.
 *
 * @return array{regular: int, trial: int}
 */
function autoMarkAttendedForClassDate($link, $class_id, $booking_date) {
    $class_id = (int)$class_id;
    $booking_date = trim((string)$booking_date);
    if ($class_id <= 0 || $booking_date === '') {
        return ['regular' => 0, 'trial' => 0];
    }

    $sql = 'SELECT start_time, end_time FROM classes WHERE id = ? LIMIT 1';
    if (!$stmt = mysqli_prepare($link, $sql)) {
        return ['regular' => 0, 'trial' => 0];
    }
    mysqli_stmt_bind_param($stmt, 'i', $class_id);
    mysqli_stmt_execute($stmt);
    $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);

    if (!$row) {
        return ['regular' => 0, 'trial' => 0];
    }

    $window = getClassBookingWindowStatus(
        $booking_date,
        $row['start_time'],
        $row['end_time']
    );
    if (!$window['has_ended']) {
        return ['regular' => 0, 'trial' => 0];
    }

    return _autoMarkAttendedRows($link, $class_id, $booking_date);
}

/**
 * Bulk auto-attendance for recently finished classes (cron / schedule refresh).
 *
 * @param string|null $since_date Y-m-d — only bookings on or after this date
 * @return array{regular: int, trial: int}
 */
function autoMarkAttendedForFinishedClasses($link, $since_date = null) {
    if ($since_date === null) {
        $since_date = date('Y-m-d', strtotime('-7 days'));
    }

    $regular_sql = "UPDATE bookings b
                    JOIN classes c ON b.class_id = c.id
                    SET b.status = 'attended', b.attended = 1
                    WHERE b.booking_date >= ?
                      AND b.status NOT IN ('cancelled', 'no_show', 'attended', 'waitlist')
                      AND TIMESTAMP(b.booking_date, c.end_time) <= NOW()";

    $trial_sql = "UPDATE trial_bookings tb
                  JOIN classes c ON tb.class_id = c.id
                  SET tb.status = 'attended'
                  WHERE tb.booking_date >= ?
                    AND tb.status = 'scheduled'
                    AND TIMESTAMP(tb.booking_date, c.end_time) <= NOW()";

    $regular = 0;
    $trial = 0;

    if ($stmt = mysqli_prepare($link, $regular_sql)) {
        mysqli_stmt_bind_param($stmt, 's', $since_date);
        if (mysqli_stmt_execute($stmt)) {
            $regular = mysqli_stmt_affected_rows($stmt);
        }
        mysqli_stmt_close($stmt);
    }

    if ($stmt = mysqli_prepare($link, $trial_sql)) {
        mysqli_stmt_bind_param($stmt, 's', $since_date);
        if (mysqli_stmt_execute($stmt)) {
            $trial = mysqli_stmt_affected_rows($stmt);
        }
        mysqli_stmt_close($stmt);
    }

    return ['regular' => $regular, 'trial' => $trial];
}

/**
 * @return array{regular: int, trial: int}
 */
function _autoMarkAttendedRows($link, $class_id, $booking_date) {
    $regular_sql = "UPDATE bookings b
                    JOIN classes c ON b.class_id = c.id
                    SET b.status = 'attended', b.attended = 1
                    WHERE b.class_id = ?
                      AND b.booking_date = ?
                      AND b.status NOT IN ('cancelled', 'no_show', 'attended', 'waitlist')
                      AND TIMESTAMP(b.booking_date, c.end_time) <= NOW()";

    $trial_sql = "UPDATE trial_bookings tb
                  JOIN classes c ON tb.class_id = c.id
                  SET tb.status = 'attended'
                  WHERE tb.class_id = ?
                    AND tb.booking_date = ?
                    AND tb.status = 'scheduled'
                    AND TIMESTAMP(tb.booking_date, c.end_time) <= NOW()";

    $regular = 0;
    $trial = 0;

    if ($stmt = mysqli_prepare($link, $regular_sql)) {
        mysqli_stmt_bind_param($stmt, 'is', $class_id, $booking_date);
        if (mysqli_stmt_execute($stmt)) {
            $regular = mysqli_stmt_affected_rows($stmt);
        }
        mysqli_stmt_close($stmt);
    }

    if ($stmt = mysqli_prepare($link, $trial_sql)) {
        mysqli_stmt_bind_param($stmt, 'is', $class_id, $booking_date);
        if (mysqli_stmt_execute($stmt)) {
            $trial = mysqli_stmt_affected_rows($stmt);
        }
        mysqli_stmt_close($stmt);
    }

    return ['regular' => $regular, 'trial' => $trial];
}
