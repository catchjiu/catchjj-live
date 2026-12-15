<?php

function ensurePaymentAdminViewedColumn($link) {
    static $checked = false;
    if ($checked) {
        return;
    }
    $checked = true;

    $table_check = mysqli_query($link, "SHOW TABLES LIKE 'payment_history'");
    if (!$table_check || mysqli_num_rows($table_check) === 0) {
        return;
    }

    $result = mysqli_query($link, "SHOW COLUMNS FROM payment_history LIKE 'admin_viewed_at'");
    if ($result && mysqli_num_rows($result) === 0) {
        mysqli_query($link, "ALTER TABLE payment_history ADD COLUMN admin_viewed_at DATETIME NULL DEFAULT NULL");
        mysqli_query(
            $link,
            "UPDATE payment_history SET admin_viewed_at = payment_date WHERE admin_viewed_at IS NULL"
        );
    }
}

function getUnviewedPaymentSubmissionCount($link) {
    ensurePaymentAdminViewedColumn($link);

    $result = mysqli_query(
        $link,
        "SELECT COUNT(*) AS cnt FROM payment_history WHERE payment_status = 'pending' AND admin_viewed_at IS NULL"
    );
    if (!$result) {
        return 0;
    }

    $row = mysqli_fetch_assoc($result);
    mysqli_free_result($result);

    return (int)($row['cnt'] ?? 0);
}

function getRecentUnviewedPaymentSubmissions($link, $limit = 5) {
    ensurePaymentAdminViewedColumn($link);

    $limit = max(1, min(20, (int)$limit));
    $sql = "SELECT ph.id, ph.user_id, ph.payment_method, ph.payment_amount, ph.payment_date, ph.notes,
                   u.first_name, u.last_name, u.email, u.old_card
            FROM payment_history ph
            INNER JOIN users u ON u.id = ph.user_id
            WHERE ph.payment_status = 'pending' AND ph.admin_viewed_at IS NULL
            ORDER BY ph.payment_date DESC
            LIMIT ?";

    $stmt = mysqli_prepare($link, $sql);
    if (!$stmt) {
        return [];
    }

    mysqli_stmt_bind_param($stmt, 'i', $limit);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $rows = mysqli_fetch_all($result, MYSQLI_ASSOC);
    mysqli_stmt_close($stmt);

    return $rows;
}

function markPaymentSubmissionViewed($link, $payment_id) {
    ensurePaymentAdminViewedColumn($link);

    $payment_id = (int)$payment_id;
    if ($payment_id <= 0) {
        return false;
    }

    $sql = "UPDATE payment_history SET admin_viewed_at = NOW() WHERE id = ? AND admin_viewed_at IS NULL";
    $stmt = mysqli_prepare($link, $sql);
    if (!$stmt) {
        return false;
    }

    mysqli_stmt_bind_param($stmt, 'i', $payment_id);
    $ok = mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);

    return $ok;
}

function markPaymentSubmissionsViewedForUser($link, $user_id) {
    ensurePaymentAdminViewedColumn($link);

    $user_id = (int)$user_id;
    if ($user_id <= 0) {
        return false;
    }

    $sql = "UPDATE payment_history SET admin_viewed_at = NOW()
            WHERE user_id = ? AND payment_status = 'pending' AND admin_viewed_at IS NULL";
    $stmt = mysqli_prepare($link, $sql);
    if (!$stmt) {
        return false;
    }

    mysqli_stmt_bind_param($stmt, 'i', $user_id);
    $ok = mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);

    return $ok;
}

function getPaymentManagementUrl($user_id) {
    $user_id = (int)$user_id;
    if (function_exists('app_url')) {
        return app_url('admin/payment_management.php?user_id=' . $user_id);
    }
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    return $scheme . '://' . $host . '/admin/payment_management.php?user_id=' . $user_id;
}

function sendPaymentSubmissionAdminEmails($link, $user_id, $payment_id, $payment_method, $amount, $notes = '') {
    $user_id = (int)$user_id;
    $payment_id = (int)$payment_id;

    $member_sql = "SELECT first_name, last_name, email, old_card FROM users WHERE id = ?";
    $member_stmt = mysqli_prepare($link, $member_sql);
    if (!$member_stmt) {
        return false;
    }

    mysqli_stmt_bind_param($member_stmt, 'i', $user_id);
    mysqli_stmt_execute($member_stmt);
    $member_result = mysqli_stmt_get_result($member_stmt);
    $member = mysqli_fetch_assoc($member_result);
    mysqli_stmt_close($member_stmt);

    $member_name = $member ? trim($member['first_name'] . ' ' . $member['last_name']) : 'Unknown Member';
    $member_email = $member['email'] ?? 'No email';
    $member_card = $member['old_card'] ?? 'No card';
    $review_url = getPaymentManagementUrl($user_id);

    $recipients = ['catchjiujitsu@gmail.com', 'sweet19931521@gmail.com'];
    $subject = 'New Payment Submitted - ' . $member_name;
    $message_body = "New Payment Submitted\n\n"
        . "A member has submitted a payment that requires review.\n\n"
        . "Member Details:\n"
        . "- Name: $member_name\n"
        . "- Member ID: $user_id\n"
        . "- Email: $member_email\n"
        . "- Card Number: $member_card\n\n"
        . "Payment Details:\n"
        . "- Payment Method: $payment_method\n"
        . "- Amount: $" . number_format((float)$amount, 2) . "\n"
        . "- Payment Date: " . date('Y-m-d H:i:s') . "\n"
        . "- Status: Pending Review\n"
        . "- Notes: $notes\n\n"
        . "Review payment:\n$review_url\n\n"
        . "Payment ID: $payment_id";

    $headers = "From: info@catchjj.com\r\n";
    $headers .= "Reply-To: info@catchjj.com\r\n";
    $headers .= "Content-Type: text/plain; charset=UTF-8\r\n";

    $sent_any = false;
    foreach ($recipients as $to) {
        if (mail($to, $subject, $message_body, $headers)) {
            $sent_any = true;
            error_log("Admin payment notification email sent to $to for member: $member_name");
        } else {
            error_log("Failed to send admin payment notification email to $to for member: $member_name");
        }
    }

    return $sent_any;
}

function notifyAdminsOfPaymentSubmission($link, $user_id, $payment_id, $payment_method, $amount, $notes = '') {
    ensurePaymentAdminViewedColumn($link);
    sendPaymentSubmissionAdminEmails($link, $user_id, $payment_id, $payment_method, $amount, $notes);
}
