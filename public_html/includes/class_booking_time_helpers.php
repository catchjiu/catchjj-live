<?php
require_once __DIR__ . '/class_show_helpers.php';


/**
 * Booking window rules:
 * - Book / join waitlist: allowed until class end time
 * - Cancel: allowed until 30 minutes before class start
 */
function getClassBookingWindowStatus($booking_date, $start_time, $end_time, $now = null) {
    if ($now === null) {
        $now = time();
    }

    $start_ts = strtotime($booking_date . ' ' . $start_time);
    $end_ts   = strtotime($booking_date . ' ' . $end_time);
    $cancel_cutoff_ts = $start_ts - (30 * 60);

    return [
        'has_ended'    => $now >= $end_ts,
        'can_book'     => $now < $end_ts,
        'can_cancel'   => $now < $cancel_cutoff_ts,
        'in_progress'  => $now >= $start_ts && $now < $end_ts,
    ];
}

function classBookingTimeMessage($key, $lang = 'en') {
    $messages = [
        'booking_closed' => [
            'en' => 'This class has ended and can no longer be booked.',
            'zh' => '此課程已結束，無法再預約。',
        ],
        'cancel_closed' => [
            'en' => 'Cancellations must be made at least 30 minutes before class starts.',
            'zh' => '請在課程開始前至少 30 分鐘取消預約。',
        ],
    ];

    $lang = ($lang === 'zh') ? 'zh' : 'en';
    return $messages[$key][$lang] ?? $messages[$key]['en'];
}

function validateClassBookingAction($link, $class_id, $booking_date, $action, $lang = 'en') {
    $sql = 'SELECT start_time, end_time, is_active FROM classes WHERE id = ? LIMIT 1';
    if (!$stmt = mysqli_prepare($link, $sql)) {
        return ['ok' => false, 'message' => 'Could not validate class time.'];
    }

    mysqli_stmt_bind_param($stmt, 'i', $class_id);
    mysqli_stmt_execute($stmt);
    $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);

    if (!$row) {
        return ['ok' => false, 'message' => 'Class not found.'];
    }

    // Inactive classes (even if shown dimmed on the public schedule) cannot be booked.
    if ($action === 'book' && isset($row['is_active']) && (int) $row['is_active'] === 0) {
        return ['ok' => false, 'message' => $lang === 'zh' ? '這堂課目前未開放預約。' : 'This class is not open for booking.'];
    }

    $status = getClassBookingWindowStatus($booking_date, $row['start_time'], $row['end_time']);

    if ($action === 'book' && !$status['can_book']) {
        return ['ok' => false, 'message' => classBookingTimeMessage('booking_closed', $lang)];
    }

    if ($action === 'cancel' && !$status['can_cancel']) {
        return ['ok' => false, 'message' => classBookingTimeMessage('cancel_closed', $lang)];
    }

    return ['ok' => true, 'status' => $status];
}
