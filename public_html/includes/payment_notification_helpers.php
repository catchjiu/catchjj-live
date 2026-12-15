<?php

/**
 * Fetch one row from a prepared statement (works without mysqlnd on shared hosting).
 *
 * @return array<string, mixed>|null
 */
function db_stmt_fetch_assoc($stmt) {
    if (!$stmt) {
        return null;
    }

    if (function_exists('mysqli_stmt_get_result')) {
        $result = mysqli_stmt_get_result($stmt);
        if (!$result) {
            return null;
        }
        $row = mysqli_fetch_assoc($result);
        return $row ?: null;
    }

    $meta = mysqli_stmt_result_metadata($stmt);
    if (!$meta) {
        return null;
    }

    $row = [];
    $bind = [];
    while ($field = mysqli_fetch_field($meta)) {
        $row[$field->name] = null;
        $bind[] = &$row[$field->name];
    }

    if (empty($bind)) {
        mysqli_free_result($meta);
        return null;
    }

    call_user_func_array('mysqli_stmt_bind_result', array_merge([$stmt], $bind));
    if (!mysqli_stmt_fetch($stmt)) {
        mysqli_free_result($meta);
        return null;
    }

    $assoc = [];
    foreach ($row as $key => $value) {
        $assoc[$key] = $value;
    }
    mysqli_free_result($meta);

    return $assoc;
}

/**
 * Fetch all rows from a prepared statement (works without mysqlnd on shared hosting).
 *
 * @return array<int, array<string, mixed>>
 */
function db_stmt_fetch_all_assoc($stmt) {
    if (!$stmt) {
        return [];
    }

    if (function_exists('mysqli_stmt_get_result')) {
        $result = mysqli_stmt_get_result($stmt);
        if (!$result) {
            return [];
        }
        $rows = mysqli_fetch_all($result, MYSQLI_ASSOC);
        return is_array($rows) ? $rows : [];
    }

    $meta = mysqli_stmt_result_metadata($stmt);
    if (!$meta) {
        return [];
    }

    $row = [];
    $bind = [];
    while ($field = mysqli_fetch_field($meta)) {
        $row[$field->name] = null;
        $bind[] = &$row[$field->name];
    }

    if (empty($bind)) {
        mysqli_free_result($meta);
        return [];
    }

    call_user_func_array('mysqli_stmt_bind_result', array_merge([$stmt], $bind));

    $rows = [];
    while (mysqli_stmt_fetch($stmt)) {
        $assoc = [];
        foreach ($row as $key => $value) {
            $assoc[$key] = $value;
        }
        $rows[] = $assoc;
    }

    mysqli_free_result($meta);
    return $rows;
}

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

    $member_columns = [
        'member_confirmation_seen_at' => 'DATETIME NULL DEFAULT NULL',
        'confirmed_membership_type' => 'VARCHAR(255) NULL DEFAULT NULL',
        'confirmed_end_date' => 'DATE NULL DEFAULT NULL',
    ];
    foreach ($member_columns as $column => $definition) {
        $col_check = mysqli_query($link, "SHOW COLUMNS FROM payment_history LIKE '$column'");
        if ($col_check && mysqli_num_rows($col_check) === 0) {
            mysqli_query($link, "ALTER TABLE payment_history ADD COLUMN $column $definition");
        }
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

    $pushHelpers = __DIR__ . '/web_push_helpers.php';
    if (is_file($pushHelpers)) {
        require_once $pushHelpers;
        if (function_exists('sendAdminPaymentSubmissionPush')) {
            sendAdminPaymentSubmissionPush($link, $user_id, $payment_id, $payment_method, $amount, $notes);
        }
    }
}

function tableColumnExists($link, $table, $column) {
    static $cache = [];
    $table = preg_replace('/[^a-z0-9_]/i', '', $table);
    $column = preg_replace('/[^a-z0-9_]/i', '', $column);
    $key = $table . '.' . $column;
    if (isset($cache[$key])) {
        return $cache[$key];
    }
    if ($table === '' || $column === '') {
        return false;
    }

    $result = mysqli_query($link, "SHOW COLUMNS FROM `$table` LIKE '$column'");
    $cache[$key] = $result && mysqli_num_rows($result) > 0;
    return $cache[$key];
}

function paymentHistoryColumnExists($link, $column) {
    return tableColumnExists($link, 'payment_history', $column);
}

/** Payment methods shown in Submitted Payments (member + admin entries). */
function getSubmittedPaymentMethods() {
    return ['Line Pay', 'Cash', 'Bank Transfer', 'Credit Card', 'Other'];
}

/**
 * Parse structured fields from member payment submission notes.
 *
 * @return array{payment_from:?string,valid_until:?string,plan_id:?int,last_five:?string}
 */
function parseSubmittedPaymentNotes($notes) {
    $notes = (string)$notes;
    $parsed = [
        'payment_from' => null,
        'valid_until'  => null,
        'plan_id'      => null,
        'last_five'    => null,
    ];

    if (preg_match('/Payment from:\s*(\d{4}-\d{2}-\d{2})/', $notes, $m)) {
        $parsed['payment_from'] = $m[1];
    }
    if (preg_match('/Valid until:\s*(\d{4}-\d{2}-\d{2})/', $notes, $m)) {
        $parsed['valid_until'] = $m[1];
    }
    if (preg_match('/Plan ID:\s*(\d+)/', $notes, $m)) {
        $parsed['plan_id'] = (int)$m[1];
    }
    if (preg_match('/Last 5 digits:\s*(\d{5})/', $notes, $m)) {
        $parsed['last_five'] = $m[1];
    }

    return $parsed;
}

/**
 * Member-submitted payment methods used for duplicate / pending checks.
 */
function memberSubmittedPaymentMethodSqlIn() {
    $methods = getSubmittedPaymentMethods();
    return [
        'placeholders' => implode(',', array_fill(0, count($methods), '?')),
        'methods'      => $methods,
        'types'        => str_repeat('s', count($methods)),
    ];
}

/**
 * Latest pending payment submission from a member (not yet confirmed by staff).
 *
 * @return array|null
 */
function getPendingMemberPaymentSubmission($link, $user_id) {
    ensurePaymentAdminViewedColumn($link);

    $user_id = (int)$user_id;
    if ($user_id <= 0) {
        return null;
    }

    $in = memberSubmittedPaymentMethodSqlIn();
    $sql = "SELECT id, payment_amount, payment_method, payment_date, notes,
                   confirmed_membership_type, confirmed_end_date, created_at
            FROM payment_history
            WHERE user_id = ? AND payment_status = 'pending'
              AND payment_method IN ({$in['placeholders']})
            ORDER BY id DESC
            LIMIT 1";

    $stmt = mysqli_prepare($link, $sql);
    if (!$stmt) {
        return null;
    }

    $types = 'i' . $in['types'];
    $params = array_merge([$user_id], $in['methods']);
    mysqli_stmt_bind_param($stmt, $types, ...$params);
    mysqli_stmt_execute($stmt);
    $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);

    return $row ?: null;
}

/**
 * Whether a pending row matches a new member submission payload.
 */
function memberPaymentSubmissionMatches(array $row, $payment_method, $amount, $membership_type, $end_date, $plan_id = 0) {
    $method = normalizeSubmittedPaymentMethod($payment_method);
    if (normalizeSubmittedPaymentMethod($row['payment_method'] ?? '') !== $method) {
        return false;
    }
    if (round((float)($row['payment_amount'] ?? 0), 2) !== round((float)$amount, 2)) {
        return false;
    }

    $parsed = parseSubmittedPaymentNotes($row['notes'] ?? '');
    $row_end = trim((string)($row['confirmed_end_date'] ?? ''));
    if ($row_end === '') {
        $row_end = (string)($parsed['valid_until'] ?? '');
    }
    if ($row_end !== trim((string)$end_date)) {
        return false;
    }

    $row_type = trim((string)($row['confirmed_membership_type'] ?? ''));
    if ($row_type !== '' && trim((string)$membership_type) !== '') {
        if ($row_type !== trim((string)$membership_type)) {
            return false;
        }
    } elseif ($plan_id > 0 && !empty($parsed['plan_id']) && (int)$parsed['plan_id'] !== (int)$plan_id) {
        return false;
    }

    return true;
}

/**
 * Recent duplicate submission (e.g. double-click). Returns existing payment_history.id.
 */
function findDuplicateMemberPaymentSubmission($link, $user_id, $payment_method, $amount, $membership_type, $end_date, $plan_id = 0, $window_minutes = 15) {
    ensurePaymentAdminViewedColumn($link);

    $user_id = (int)$user_id;
    $window_minutes = max(1, min(60, (int)$window_minutes));
    if ($user_id <= 0) {
        return null;
    }

    $in = memberSubmittedPaymentMethodSqlIn();
    $sql = "SELECT id, payment_amount, payment_method, notes,
                   confirmed_membership_type, confirmed_end_date, created_at
            FROM payment_history
            WHERE user_id = ? AND payment_status = 'pending'
              AND payment_method IN ({$in['placeholders']})
              AND created_at >= NOW() - INTERVAL {$window_minutes} MINUTE
            ORDER BY id DESC";

    $stmt = mysqli_prepare($link, $sql);
    if (!$stmt) {
        return null;
    }

    $types = 'i' . $in['types'];
    $params = array_merge([$user_id], $in['methods']);
    mysqli_stmt_bind_param($stmt, $types, ...$params);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    while ($row = mysqli_fetch_assoc($result)) {
        if (memberPaymentSubmissionMatches($row, $payment_method, $amount, $membership_type, $end_date, $plan_id)) {
            mysqli_stmt_close($stmt);
            return (int)$row['id'];
        }
    }
    mysqli_stmt_close($stmt);

    return null;
}

function normalizeSubmittedPaymentMethod($method) {
    $method = trim((string)$method);
    $aliases = [
        'Transfer'       => 'Bank Transfer',
        'Bank transfer'  => 'Bank Transfer',
        'bank transfer'  => 'Bank Transfer',
        'LINE Pay'       => 'Line Pay',
        'line pay'       => 'Line Pay',
    ];
    return $aliases[$method] ?? $method;
}

/**
 * Insert a payment_history row already confirmed by admin (e.g. Member Update).
 *
 * @return int payment_history.id
 */
function insertAdminConfirmedPaymentSubmission($link, array $data) {
    ensurePaymentConfirmationNotificationStorage($link);

    $userId         = (int)($data['user_id'] ?? 0);
    $membershipId   = isset($data['membership_id']) ? (int)$data['membership_id'] : 0;
    $amount         = (float)($data['payment_amount'] ?? 0);
    $paymentDate    = $data['payment_date'] ?? date('Y-m-d');
    $method         = normalizeSubmittedPaymentMethod($data['payment_method'] ?? 'Cash');
    $notes          = trim((string)($data['notes'] ?? ''));
    $membershipType = trim((string)($data['membership_type'] ?? ''));
    $endDate        = $data['end_date'] ?? null;

    if ($userId <= 0 || $amount <= 0) {
        throw new InvalidArgumentException('Invalid payment submission data');
    }

    $cols   = ['user_id', 'payment_amount', 'payment_date', 'payment_method', 'payment_status', 'notes'];
    $marks  = ['?', '?', '?', '?', "'completed'", '?'];
    $types  = 'idsss';
    $params = [$userId, $amount, $paymentDate, $method, $notes];

    if ($membershipId > 0) {
        array_splice($cols, 1, 0, ['membership_id']);
        array_splice($marks, 1, 0, ['?']);
        $types = 'i' . $types;
        array_splice($params, 1, 0, [$membershipId]);
    }

    if (paymentHistoryColumnExists($link, 'admin_viewed_at')) {
        $cols[]  = 'admin_viewed_at';
        $marks[] = 'NOW()';
    }
    if ($membershipType !== '' && paymentHistoryColumnExists($link, 'confirmed_membership_type')) {
        $cols[]   = 'confirmed_membership_type';
        $marks[]  = '?';
        $types   .= 's';
        $params[] = $membershipType;
    }
    if (!empty($endDate) && paymentHistoryColumnExists($link, 'confirmed_end_date')) {
        $cols[]   = 'confirmed_end_date';
        $marks[]  = '?';
        $types   .= 's';
        $params[] = $endDate;
    }

    $sql  = 'INSERT INTO payment_history (' . implode(', ', $cols) . ') VALUES (' . implode(', ', $marks) . ')';
    $stmt = mysqli_prepare($link, $sql);
    if (!$stmt) {
        throw new RuntimeException('Failed to prepare payment insert: ' . mysqli_error($link));
    }

    mysqli_stmt_bind_param($stmt, $types, ...$params);
    if (!mysqli_stmt_execute($stmt)) {
        $err = mysqli_stmt_error($stmt);
        mysqli_stmt_close($stmt);
        throw new RuntimeException('Failed to create payment record: ' . $err);
    }

    $paymentId = (int)mysqli_insert_id($link);
    mysqli_stmt_close($stmt);
    return $paymentId;
}

function ensurePaymentConfirmationDismissalsTable($link) {
    static $checked = false;
    if ($checked) {
        return;
    }
    $checked = true;

    mysqli_query($link, "CREATE TABLE IF NOT EXISTS member_payment_confirmation_dismissals (
        payment_history_id INT NOT NULL,
        user_id INT NOT NULL,
        dismissed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (payment_history_id),
        INDEX idx_user_id (user_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
}

function ensurePaymentConfirmationNotificationStorage($link) {
    ensurePaymentAdminViewedColumn($link);
    ensurePaymentConfirmationDismissalsTable($link);
}

function getActivePaymentConfirmationForMember($link, $user_id) {
    ensurePaymentConfirmationNotificationStorage($link);

    $user_id = (int)$user_id;
    if ($user_id <= 0) {
        return null;
    }

    $has_seen_column = paymentHistoryColumnExists($link, 'member_confirmation_seen_at');
    $has_confirmed_plan = paymentHistoryColumnExists($link, 'confirmed_membership_type');
    $has_confirmed_end = paymentHistoryColumnExists($link, 'confirmed_end_date');

    $plan_expr = $has_confirmed_plan
        ? 'COALESCE(ph.confirmed_membership_type, am.membership_type)'
        : 'am.membership_type';
    $end_expr = $has_confirmed_end
        ? 'COALESCE(ph.confirmed_end_date, am.end_date)'
        : 'am.end_date';
    $seen_clause = $has_seen_column ? 'AND ph.member_confirmation_seen_at IS NULL' : '';

    $sql = "SELECT ph.id, ph.payment_amount, ph.payment_date, ph.payment_method,
                   $plan_expr AS confirmed_membership_type,
                   $end_expr AS confirmed_end_date
            FROM payment_history ph
            LEFT JOIN active_memberships am ON am.user_id = ph.user_id AND am.end_date >= CURDATE()
            LEFT JOIN member_payment_confirmation_dismissals d
                ON d.payment_history_id = ph.id AND d.user_id = ph.user_id
            WHERE ph.user_id = ?
              AND ph.payment_status = 'completed'
              AND ph.payment_method IN ('Line Pay', 'Cash', 'Bank Transfer')
              AND d.payment_history_id IS NULL
              AND $plan_expr IS NOT NULL
              AND $plan_expr != ''
              AND $end_expr IS NOT NULL
              $seen_clause
            ORDER BY ph.payment_date DESC, ph.id DESC
            LIMIT 1";

    $stmt = mysqli_prepare($link, $sql);
    if (!$stmt) {
        error_log('getActivePaymentConfirmationForMember prepare failed: ' . mysqli_error($link));
        return null;
    }

    mysqli_stmt_bind_param($stmt, 'i', $user_id);
    if (!mysqli_stmt_execute($stmt)) {
        error_log('getActivePaymentConfirmationForMember execute failed: ' . mysqli_stmt_error($stmt));
        mysqli_stmt_close($stmt);
        return null;
    }

    $row = db_stmt_fetch_assoc($stmt);
    mysqli_stmt_close($stmt);

    if (!$row || empty($row['confirmed_membership_type']) || empty($row['confirmed_end_date'])) {
        return null;
    }

    return $row;
}

function dismissPaymentConfirmationForMember($link, $user_id, $payment_id) {
    ensurePaymentConfirmationNotificationStorage($link);

    $user_id = (int)$user_id;
    $payment_id = (int)$payment_id;
    if ($user_id <= 0 || $payment_id <= 0) {
        return false;
    }

    $verify_sql = "SELECT id FROM payment_history
                   WHERE id = ? AND user_id = ?
                     AND payment_status = 'completed'
                     AND payment_method IN ('Line Pay', 'Cash', 'Bank Transfer')
                   LIMIT 1";
    $verify_stmt = mysqli_prepare($link, $verify_sql);
    if (!$verify_stmt) {
        return false;
    }
    mysqli_stmt_bind_param($verify_stmt, 'ii', $payment_id, $user_id);
    mysqli_stmt_execute($verify_stmt);
    $verified = db_stmt_fetch_assoc($verify_stmt);
    mysqli_stmt_close($verify_stmt);
    if (!$verified) {
        return false;
    }

    $insert_sql = "INSERT IGNORE INTO member_payment_confirmation_dismissals (payment_history_id, user_id)
                   VALUES (?, ?)";
    $insert_stmt = mysqli_prepare($link, $insert_sql);
    if (!$insert_stmt) {
        return false;
    }
    mysqli_stmt_bind_param($insert_stmt, 'ii', $payment_id, $user_id);
    $ok = mysqli_stmt_execute($insert_stmt);
    mysqli_stmt_close($insert_stmt);

    if (paymentHistoryColumnExists($link, 'member_confirmation_seen_at')) {
        $update_sql = "UPDATE payment_history
                       SET member_confirmation_seen_at = NOW()
                       WHERE id = ? AND user_id = ? AND member_confirmation_seen_at IS NULL";
        if ($update_stmt = mysqli_prepare($link, $update_sql)) {
            mysqli_stmt_bind_param($update_stmt, 'ii', $payment_id, $user_id);
            mysqli_stmt_execute($update_stmt);
            mysqli_stmt_close($update_stmt);
        }
    }

    return $ok;
}

function updatePaymentHistoryOnConfirmation($link, $payment_id, $user_id, $membership_type, $end_date, $payment_amount = null) {
    ensurePaymentConfirmationNotificationStorage($link);

    $payment_id = (int)$payment_id;
    $user_id = (int)$user_id;
    $has_plan = paymentHistoryColumnExists($link, 'confirmed_membership_type');
    $has_end = paymentHistoryColumnExists($link, 'confirmed_end_date');
    $amount_sql = ($payment_amount !== null && is_numeric($payment_amount) && (float)$payment_amount > 0)
        ? ', payment_amount = ?'
        : '';
    $amount_value = ($amount_sql !== '') ? (float)$payment_amount : null;

    if ($payment_id > 0) {
        if ($has_plan && $has_end) {
            $sql = "UPDATE payment_history
                    SET payment_status = 'completed',
                        confirmed_membership_type = ?,
                        confirmed_end_date = ?{$amount_sql}
                    WHERE id = ? AND user_id = ? AND payment_status = 'pending'";
            $stmt = mysqli_prepare($link, $sql);
            if (!$stmt) {
                return false;
            }
            if ($amount_sql !== '') {
                mysqli_stmt_bind_param($stmt, 'ssdii', $membership_type, $end_date, $amount_value, $payment_id, $user_id);
            } else {
                mysqli_stmt_bind_param($stmt, 'ssii', $membership_type, $end_date, $payment_id, $user_id);
            }
        } else {
            $sql = "UPDATE payment_history
                    SET payment_status = 'completed'{$amount_sql}
                    WHERE id = ? AND user_id = ? AND payment_status = 'pending'";
            $stmt = mysqli_prepare($link, $sql);
            if (!$stmt) {
                return false;
            }
            if ($amount_sql !== '') {
                mysqli_stmt_bind_param($stmt, 'dii', $amount_value, $payment_id, $user_id);
            } else {
                mysqli_stmt_bind_param($stmt, 'ii', $payment_id, $user_id);
            }
        }
    } else {
        if ($has_plan && $has_end) {
            $sql = "UPDATE payment_history
                    SET payment_status = 'completed',
                        confirmed_membership_type = ?,
                        confirmed_end_date = ?{$amount_sql}
                    WHERE user_id = ? AND payment_status = 'pending'";
            $stmt = mysqli_prepare($link, $sql);
            if (!$stmt) {
                return false;
            }
            if ($amount_sql !== '') {
                mysqli_stmt_bind_param($stmt, 'ssdi', $membership_type, $end_date, $amount_value, $user_id);
            } else {
                mysqli_stmt_bind_param($stmt, 'ssi', $membership_type, $end_date, $user_id);
            }
        } else {
            $sql = "UPDATE payment_history
                    SET payment_status = 'completed'{$amount_sql}
                    WHERE user_id = ? AND payment_status = 'pending'";
            $stmt = mysqli_prepare($link, $sql);
            if (!$stmt) {
                return false;
            }
            if ($amount_sql !== '') {
                mysqli_stmt_bind_param($stmt, 'di', $amount_value, $user_id);
            } else {
                mysqli_stmt_bind_param($stmt, 'i', $user_id);
            }
        }
    }

    $ok = mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
    return $ok;
}

function updatePaymentHistoryOnEdit($link, $payment_id, $user_id, $membership_type, $end_date, $payment_amount = null) {
    ensurePaymentConfirmationNotificationStorage($link);

    $payment_id = (int)$payment_id;
    $user_id = (int)$user_id;
    $has_plan = paymentHistoryColumnExists($link, 'confirmed_membership_type');
    $has_end = paymentHistoryColumnExists($link, 'confirmed_end_date');
    $amount_sql = ($payment_amount !== null && is_numeric($payment_amount) && (float)$payment_amount > 0)
        ? ', payment_amount = ?'
        : '';
    $amount_value = ($amount_sql !== '') ? (float)$payment_amount : null;

    if ($payment_id <= 0 || $user_id <= 0) {
        return false;
    }

    if ($has_plan && $has_end) {
        $sql = "UPDATE payment_history
                SET confirmed_membership_type = ?,
                    confirmed_end_date = ?{$amount_sql}
                WHERE id = ? AND user_id = ? AND payment_status = 'completed'";
        $stmt = mysqli_prepare($link, $sql);
        if (!$stmt) {
            return false;
        }
        if ($amount_sql !== '') {
            mysqli_stmt_bind_param($stmt, 'ssdii', $membership_type, $end_date, $amount_value, $payment_id, $user_id);
        } else {
            mysqli_stmt_bind_param($stmt, 'ssii', $membership_type, $end_date, $payment_id, $user_id);
        }
    } else {
        $sql = "UPDATE payment_history
                SET payment_status = 'completed'{$amount_sql}
                WHERE id = ? AND user_id = ? AND payment_status = 'completed'";
        $stmt = mysqli_prepare($link, $sql);
        if (!$stmt) {
            return false;
        }
        if ($amount_sql !== '') {
            mysqli_stmt_bind_param($stmt, 'dii', $amount_value, $payment_id, $user_id);
        } else {
            mysqli_stmt_bind_param($stmt, 'ii', $payment_id, $user_id);
        }
    }

    $ok = mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
    return $ok;
}

function formatPaymentConfirmationExpiryDate($end_date, $lang = 'en') {
    $ts = strtotime($end_date);
    if (!$ts) {
        return $end_date;
    }
    if ($lang === 'zh' || $lang === 'ja') {
        return date('Y年n月j日', $ts);
    }
    return date('F j, Y', $ts);
}

function getPaymentConfirmationEmailContent($member_name, $lang = 'en', $membership_type = '', $end_date = '') {
    if (is_readable(__DIR__ . '/member_lang_helpers.php')) {
        require_once __DIR__ . '/member_lang_helpers.php';
    }
    $lang = function_exists('normalize_member_lang') ? normalize_member_lang($lang) : 'en';
    $expiry_label = formatPaymentConfirmationExpiryDate($end_date, $lang);
    $plan_line = '';
    $expiry_line = '';

    if ($lang === 'zh') {
        if ($membership_type !== '') {
            $plan_line = "會員方案：$membership_type\n";
        }
        if ($end_date !== '') {
            $expiry_line = "到期日：$expiry_label\n";
        }
        return [
            'subject' => '付款確認 - Catch 柔術',
            'body' => "親愛的 $member_name，\n\n"
                . "您的付款已確認並成功處理。\n\n"
                . "您的會員資格現已生效，您可以繼續參加課程。\n\n"
                . $plan_line
                . $expiry_line
                . ($plan_line || $expiry_line ? "\n" : '')
                . "如有任何問題，歡迎隨時與我們聯繫。\n\n"
                . "此致\n"
                . "Catch 柔術團隊",
        ];
    }

    if ($lang === 'ja') {
        if ($membership_type !== '') {
            $plan_line = "会員プラン：$membership_type\n";
        }
        if ($end_date !== '') {
            $expiry_line = "有効期限：$expiry_label\n";
        }
        return [
            'subject' => 'お支払い確認 - Catch 柔術',
            'body' => "$member_name 様\n\n"
                . "お支払いが確認され、正常に処理されました。\n\n"
                . "会員資格が有効になり、引き続きクラスに参加いただけます。\n\n"
                . $plan_line
                . $expiry_line
                . ($plan_line || $expiry_line ? "\n" : '')
                . "ご不明な点がございましたら、お気軽にお問い合わせください。\n\n"
                . "Catch 柔術チーム",
        ];
    }

    if ($membership_type !== '') {
        $plan_line = "Membership plan: $membership_type\n";
    }
    if ($end_date !== '') {
        $expiry_line = "Expiry date: $expiry_label\n";
    }

    return [
        'subject' => 'Payment Confirmed - Catch Jiu Jitsu',
        'body' => "Dear $member_name,\n\n"
            . "Your payment has been confirmed and processed successfully.\n\n"
            . "Your membership is now active and you can continue attending classes.\n\n"
            . $plan_line
            . $expiry_line
            . ($plan_line || $expiry_line ? "\n" : '')
            . "If you have any questions, please don't hesitate to contact us.\n\n"
            . "Best regards,\n"
            . "Catch Jiu Jitsu Team",
    ];
}
