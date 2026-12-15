<?php

function ensureBookingNotificationTables($link) {
    static $checked = false;
    if ($checked) {
        return;
    }
    $checked = true;

    mysqli_query($link, "CREATE TABLE IF NOT EXISTS member_booking_notifications (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        booking_id INT NOT NULL,
        notification_type ENUM('coach_added', 'no_show') NOT NULL,
        booking_date DATE NOT NULL,
        status ENUM('pending', 'understood') NOT NULL DEFAULT 'pending',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        understood_at TIMESTAMP NULL,
        UNIQUE KEY uk_booking_type (booking_id, notification_type),
        INDEX idx_user_status (user_id, status),
        INDEX idx_created (created_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
}

function formatBookingNotificationDate($date_str) {
    $ts = strtotime($date_str);
    if (!$ts) {
        return $date_str;
    }
    return date('l, j F Y', $ts);
}

function getBookingNotificationMessages($notification_type, $booking_date) {
    $formatted_date = formatBookingNotificationDate($booking_date);

    if ($notification_type === 'coach_added') {
        return [
            'title_en' => 'Class sign-up reminder',
            'title_zh' => '課程報名提醒',
            'content_en' => '<p>On <strong>' . htmlspecialchars($formatted_date) . '</strong> you forgot to sign up for class. This is important to do for a few reasons.</p>'
                . '<ol><li>If the class is already full and you forgot to sign up then you won\'t be able to participate, each class has a maximum number to make sure its safe.</li>'
                . '<li>If the coach knows who\'s coming to class then they can plan the best possible class for the people who signed up.</li></ol>',
            'content_zh' => '<p>在 <strong>' . htmlspecialchars($formatted_date) . '</strong> 您忘記報名上課。準時報名很重要，原因如下：</p>'
                . '<ol><li>若課程已滿而您未報名，將無法參與訓練；每堂課有人數上限以確保安全。</li>'
                . '<li>若教練事先知道誰會出席，便能為已報名的學員規劃最適合的課程內容。</li></ol>',
        ];
    }

    return [
        'title_en' => 'Missed class reminder',
        'title_zh' => '缺席課程提醒',
        'content_en' => '<p>On <strong>' . htmlspecialchars($formatted_date) . '</strong> you booked a class you didn\'t attend. Please make sure to cancel any class you cannot make at least 30 mins before class. This is important for a couple of reasons.</p>'
            . '<ol><li>If the class is full you may be taking a space that someone else could have taken, causing them to miss out on a training session.</li>'
            . '<li>If the coaches knows who is going to be attending each class in advance they can plan the best possible class for the participants.</li></ol>',
        'content_zh' => '<p>在 <strong>' . htmlspecialchars($formatted_date) . '</strong> 您已報名但未出席課程。若無法出席，請至少在課前 30 分鐘取消報名。這很重要，原因如下：</p>'
            . '<ol><li>若課程已滿，您可能佔用了他人名額，使他們錯過訓練機會。</li>'
            . '<li>若教練能事先知道每堂課的出席學員，便能為參與者規劃最適合的課程內容。</li></ol>',
    ];
}

function createBookingNotification($link, $user_id, $booking_id, $notification_type, $booking_date) {
    ensureBookingNotificationTables($link);

    $user_id = (int)$user_id;
    $booking_id = (int)$booking_id;
    if ($user_id <= 0 || $booking_id <= 0 || !in_array($notification_type, ['coach_added', 'no_show'], true)) {
        return false;
    }

    $sql = "INSERT INTO member_booking_notifications
            (user_id, booking_id, notification_type, booking_date, status)
            VALUES (?, ?, ?, ?, 'pending')
            ON DUPLICATE KEY UPDATE
                status = IF(status = 'understood', 'pending', status),
                booking_date = VALUES(booking_date),
                understood_at = IF(status = 'understood', NULL, understood_at)";

    if (!$stmt = mysqli_prepare($link, $sql)) {
        return false;
    }

    mysqli_stmt_bind_param($stmt, 'iiss', $user_id, $booking_id, $notification_type, $booking_date);
    $ok = mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);

    return $ok;
}

function getActiveBookingNotificationForMember($link, $user_id, $hide_for_session = false) {
    if ($hide_for_session) {
        return null;
    }

    ensureBookingNotificationTables($link);

    $sql = "SELECT id, user_id, booking_id, notification_type, booking_date, status, created_at
            FROM member_booking_notifications
            WHERE user_id = ? AND status = 'pending'
            ORDER BY created_at ASC
            LIMIT 1";

    if (!$stmt = mysqli_prepare($link, $sql)) {
        return null;
    }

    mysqli_stmt_bind_param($stmt, 'i', $user_id);
    mysqli_stmt_execute($stmt);
    $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);

    if (!$row) {
        return null;
    }

    $messages = getBookingNotificationMessages($row['notification_type'], $row['booking_date']);
    return array_merge($row, $messages, [
        'btn_understood_en' => 'Understood',
        'btn_understood_zh' => '知道了',
        'btn_remind_en' => 'Remind me again',
        'btn_remind_zh' => '下次再提醒我',
    ]);
}

function dismissBookingNotification($link, $user_id, $notification_id, $understood) {
    ensureBookingNotificationTables($link);

    $notification_id = (int)$notification_id;
    $user_id = (int)$user_id;
    if ($notification_id <= 0 || $user_id <= 0) {
        return false;
    }

    if ($understood) {
        $sql = "UPDATE member_booking_notifications
                SET status = 'understood', understood_at = CURRENT_TIMESTAMP
                WHERE id = ? AND user_id = ? AND status = 'pending'";
    } else {
        return true;
    }

    if (!$stmt = mysqli_prepare($link, $sql)) {
        return false;
    }

    mysqli_stmt_bind_param($stmt, 'ii', $notification_id, $user_id);
    $ok = mysqli_stmt_execute($stmt) && mysqli_stmt_affected_rows($stmt) > 0;
    mysqli_stmt_close($stmt);

    return $ok;
}

function queueBookingNotificationFromBooking($link, $booking_id, $notification_type) {
    ensureBookingNotificationTables($link);

    $booking_id = (int)$booking_id;
    if ($booking_id <= 0) {
        return false;
    }

    $sql = "SELECT user_id, booking_date FROM bookings WHERE id = ? LIMIT 1";
    if (!$stmt = mysqli_prepare($link, $sql)) {
        return false;
    }

    mysqli_stmt_bind_param($stmt, 'i', $booking_id);
    mysqli_stmt_execute($stmt);
    $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);

    if (!$row || empty($row['user_id'])) {
        return false;
    }

    return createBookingNotification(
        $link,
        (int)$row['user_id'],
        $booking_id,
        $notification_type,
        $row['booking_date']
    );
}
