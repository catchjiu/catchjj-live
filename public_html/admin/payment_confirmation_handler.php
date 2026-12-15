<?php
// Payment Confirmation Handler
$isPaymentConfirmApi = defined('CATCHJJ_PAYMENT_CONFIRM_API') && CATCHJJ_PAYMENT_CONFIRM_API;

if (!$isPaymentConfirmApi) {
    require_once __DIR__ . '/../db_config.php';
    require_once __DIR__ . '/../session_manager.php';
    require_once __DIR__ . '/../includes/payment_notification_helpers.php';
    require_once __DIR__ . '/../includes/member_lang_helpers.php';

    header('Content-Type: application/json');

    ensureSessionStarted();

    if (!isPaymentConfirmationAdmin()) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Only administrators can confirm or delete payment submissions.']);
        exit;
    }
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

$action = $_POST['action'] ?? '';

if ($action === 'delete_submission') {
    $payment_id = (int)($_POST['payment_id'] ?? 0);
    if ($payment_id <= 0) {
        echo json_encode(['success' => false, 'message' => 'Payment ID is required']);
        exit;
    }

    $methods = getSubmittedPaymentMethods();
    $method_place = implode(',', array_fill(0, count($methods), '?'));
    $check_sql = "SELECT id FROM payment_history
                  WHERE id = ?
                    AND payment_method IN ($method_place)";
    $check_stmt = mysqli_prepare($link, $check_sql);
    if (!$check_stmt) {
        echo json_encode(['success' => false, 'message' => 'Failed to verify submission']);
        exit;
    }
    $check_types = 'i' . str_repeat('s', count($methods));
    $check_params = array_merge([$payment_id], $methods);
    mysqli_stmt_bind_param($check_stmt, $check_types, ...$check_params);
    mysqli_stmt_execute($check_stmt);
    $exists = db_stmt_fetch_assoc($check_stmt);
    mysqli_stmt_close($check_stmt);

    if (!$exists) {
        echo json_encode(['success' => false, 'message' => 'Submission not found']);
        exit;
    }

    $delete_sql = "DELETE FROM payment_history WHERE id = ? LIMIT 1";
    $delete_stmt = mysqli_prepare($link, $delete_sql);
    if (!$delete_stmt) {
        echo json_encode(['success' => false, 'message' => 'Failed to prepare delete']);
        exit;
    }
    mysqli_stmt_bind_param($delete_stmt, 'i', $payment_id);
    if (!mysqli_stmt_execute($delete_stmt)) {
        mysqli_stmt_close($delete_stmt);
        echo json_encode(['success' => false, 'message' => 'Failed to delete submission']);
        exit;
    }
    $deleted = mysqli_stmt_affected_rows($delete_stmt);
    mysqli_stmt_close($delete_stmt);

    if ($deleted <= 0) {
        echo json_encode(['success' => false, 'message' => 'Could not delete submission']);
        exit;
    }

    echo json_encode(['success' => true, 'message' => 'Submission deleted']);
    mysqli_close($link);
    exit;
}

if ($action === 'admin_submit_payment') {
    $user_id = (int)($_POST['user_id'] ?? 0);
    $payment_method = trim($_POST['payment_method'] ?? '');
    $amount = $_POST['amount'] ?? 0;
    $last_five = trim($_POST['last_five'] ?? '');
    $notes = trim($_POST['notes'] ?? '');
    $user_methods = ['Line Pay', 'Cash', 'Bank Transfer'];

    if ($user_id <= 0) {
        echo json_encode(['success' => false, 'message' => 'Please select a member']);
        exit;
    }
    if ($payment_method === '' || !in_array($payment_method, $user_methods, true)) {
        echo json_encode(['success' => false, 'message' => 'Please select a valid payment method']);
        exit;
    }
    if (!is_numeric($amount) || (float)$amount <= 0) {
        echo json_encode(['success' => false, 'message' => 'Please enter a valid amount']);
        exit;
    }
    if ($payment_method === 'Bank Transfer' && $last_five !== '' && (strlen($last_five) !== 5 || !ctype_digit($last_five))) {
        echo json_encode(['success' => false, 'message' => 'Last 5 digits must be exactly 5 numbers']);
        exit;
    }

    $member_sql = "SELECT id FROM users WHERE id = ? AND role IN ('member', 'coach')";
    $member_stmt = mysqli_prepare($link, $member_sql);
    if (!$member_stmt) {
        echo json_encode(['success' => false, 'message' => 'Failed to verify member']);
        exit;
    }
    mysqli_stmt_bind_param($member_stmt, 'i', $user_id);
    mysqli_stmt_execute($member_stmt);
    $member = db_stmt_fetch_assoc($member_stmt);
    mysqli_stmt_close($member_stmt);

    if (!$member) {
        echo json_encode(['success' => false, 'message' => 'Member not found']);
        exit;
    }

    $note_parts = [];
    if ($payment_method === 'Bank Transfer' && $last_five !== '') {
        $note_parts[] = 'Last 5 digits: ' . $last_five;
    }
    if ($notes !== '') {
        $note_parts[] = $notes;
    }
    if (empty($note_parts)) {
        $note_parts[] = 'Admin entry';
    }
    $final_notes = implode(' · ', $note_parts);

    ensurePaymentConfirmationNotificationStorage($link);

    $insert_sql = "INSERT INTO payment_history (user_id, payment_method, payment_amount, payment_date, payment_status, notes)
                   VALUES (?, ?, ?, NOW(), 'pending', ?)";
    $insert_stmt = mysqli_prepare($link, $insert_sql);
    if (!$insert_stmt) {
        echo json_encode(['success' => false, 'message' => 'Failed to prepare payment insert']);
        exit;
    }

    $amount = (float)$amount;
    mysqli_stmt_bind_param($insert_stmt, 'isds', $user_id, $payment_method, $amount, $final_notes);
    if (!mysqli_stmt_execute($insert_stmt)) {
        mysqli_stmt_close($insert_stmt);
        echo json_encode(['success' => false, 'message' => 'Failed to record payment']);
        exit;
    }

    $payment_id = (int)mysqli_insert_id($link);
    mysqli_stmt_close($insert_stmt);

    echo json_encode([
        'success' => true,
        'message' => 'Payment added successfully',
        'payment_id' => $payment_id,
    ]);
    mysqli_close($link);
    exit;
}


if (!function_exists('confirmPaymentClassCredits')) {
function confirmPaymentClassCredits($link, $membership_type) {
    $sql = "SELECT class_pass FROM membership_plans WHERE plan_name = ?";
    $stmt = mysqli_prepare($link, $sql);
    if (!$stmt) {
        return 0;
    }
    mysqli_stmt_bind_param($stmt, "s", $membership_type);
    mysqli_stmt_execute($stmt);
    $plan = db_stmt_fetch_assoc($stmt);
    mysqli_stmt_close($stmt);

    if ($plan && $plan['class_pass'] && preg_match('/(\d+)\s*Class/', $membership_type, $matches)) {
        return (int)$matches[1];
    }
    return 0;
}
}

if (!function_exists('confirmPaymentUpdateCalendar')) {
function confirmPaymentUpdateCalendar($link, $membership_id, $membership_data, $member_details) {
    if (empty($_SESSION['google_calendar_token']) || !$membership_id || !$membership_data || !$member_details) {
        return;
    }

    $calendar_file = __DIR__ . '/calendar_event_manager.php';
    if (!is_readable($calendar_file)) {
        return;
    }
    require_once $calendar_file;

    try {
        $calendar_id = $_SESSION['google_calendar_id'] ?? '27f081a445cb8c92b3aec742ff6001b802a79ab40061b2cb7a80e38328ed12c0@group.calendar.google.com';
        $existing_event_id = getCalendarEventId($link, $membership_id);
        if ($existing_event_id) {
            deleteCalendarEvent($_SESSION['google_calendar_token'], $calendar_id, $existing_event_id);
        }

        $event_data = [
            'first_name' => $member_details['first_name'],
            'last_name' => $member_details['last_name'],
            'email' => $member_details['email'],
            'membership_type' => $membership_data['membership_type'] ?? 'Membership',
            'end_date' => $membership_data['end_date'],
            'membership_id' => $membership_id,
        ];

        $event_result = createCalendarEventWithId($_SESSION['google_calendar_token'], $event_data, $calendar_id);
        if ($event_result['success'] && isset($event_result['event_id'])) {
            storeCalendarEventId($link, $membership_id, $event_result['event_id']);
            error_log("Calendar event updated for membership: $membership_id after payment confirmation");
        }
    } catch (Throwable $e) {
        error_log("Calendar event update error in payment confirmation: " . $e->getMessage());
    }
}
}

if (!function_exists('confirmPaymentFetchMember')) {
function confirmPaymentFetchMember($link, $user_id) {
    $user_sql = tableColumnExists($link, 'users', 'default_language')
        ? "SELECT first_name, last_name, email, default_language FROM users WHERE id = ?"
        : "SELECT first_name, last_name, email FROM users WHERE id = ?";

    $stmt = mysqli_prepare($link, $user_sql);
    if (!$stmt) {
        return null;
    }
    mysqli_stmt_bind_param($stmt, "i", $user_id);
    mysqli_stmt_execute($stmt);
    $row = db_stmt_fetch_assoc($stmt);
    mysqli_stmt_close($stmt);
    return $row;
}
}

if (!function_exists('parsePaymentConfirmationInput')) {
function parsePaymentConfirmationInput() {
    return [
        'user_id' => (int)($_POST['user_id'] ?? 0),
        'payment_id' => (int)($_POST['payment_id'] ?? 0),
        'membership_id' => (int)($_POST['membership_id'] ?? 0),
        'membership_type' => trim($_POST['membership_type'] ?? ''),
        'start_date' => $_POST['start_date'] ?? date('Y-m-d'),
        'end_date' => $_POST['end_date'] ?? '',
        'payment_amount' => is_numeric($_POST['payment_amount'] ?? '') ? (float)$_POST['payment_amount'] : 0,
    ];
}
}

if (!function_exists('validatePaymentConfirmationInput')) {
function validatePaymentConfirmationInput(array $input) {
    if ($input['user_id'] <= 0) {
        return 'User ID is required';
    }
    if ($input['membership_type'] === '' || $input['end_date'] === '') {
        return 'Membership type and expiry date are required';
    }
    if ($input['payment_amount'] <= 0) {
        return 'Please enter a valid payment amount';
    }
    $startOk = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)$input['start_date']);
    $endOk = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)$input['end_date']);
    if (!$startOk || !$endOk) {
        return 'Start and expiry dates must be YYYY-MM-DD';
    }
    if (strtotime($input['start_date']) >= strtotime($input['end_date'])) {
        return 'Expiry date must be after the start date';
    }
    return null;
}
}

if (!function_exists('applyPaymentMembershipUpdate')) {
function applyPaymentMembershipUpdate($link, array $input, $touch_payment_date = true) {
    $user_id = $input['user_id'];
    $membership_id = $input['membership_id'];
    $membership_type = $input['membership_type'];
    $start_date = $input['start_date'];
    $end_date = $input['end_date'];
    $payment_amount = $input['payment_amount'];

    $class_credits = confirmPaymentClassCredits($link, $membership_type);
    $payment_due_date = $end_date;
    $membership_data = null;
    $resolved_membership_id = 0;
    $last_payment_clause = $touch_payment_date ? 'last_payment_date = NOW(),' : '';

    if ($membership_id > 0) {
        $get_sql = "SELECT id, end_date, membership_type FROM active_memberships WHERE id = ? AND user_id = ?";
        $get_stmt = mysqli_prepare($link, $get_sql);
        if ($get_stmt) {
            mysqli_stmt_bind_param($get_stmt, "ii", $membership_id, $user_id);
            mysqli_stmt_execute($get_stmt);
            $membership_data = db_stmt_fetch_assoc($get_stmt);
            mysqli_stmt_close($get_stmt);
        }
    }

    if (!$membership_data) {
        $active_sql = "SELECT id, end_date, membership_type, start_date FROM active_memberships
                       WHERE user_id = ? AND end_date >= CURDATE()
                       ORDER BY end_date DESC LIMIT 1";
        $active_stmt = mysqli_prepare($link, $active_sql);
        if (!$active_stmt) {
            throw new Exception("Failed to prepare membership lookup: " . mysqli_error($link));
        }
        mysqli_stmt_bind_param($active_stmt, "i", $user_id);
        mysqli_stmt_execute($active_stmt);
        $membership_data = db_stmt_fetch_assoc($active_stmt);
        mysqli_stmt_close($active_stmt);
        if ($membership_data) {
            $membership_id = (int)$membership_data['id'];
        }
    }

    $has_updated_at = tableColumnExists($link, 'active_memberships', 'updated_at');
    $updated_clause = $has_updated_at ? ", updated_at = CURRENT_TIMESTAMP" : "";

    if ($membership_id > 0 && $membership_data) {
        $update_sql = "UPDATE active_memberships SET
                            membership_type = ?,
                            start_date = ?,
                            end_date = ?,
                            class_credits = ?,
                            payment_status = 'paid',
                            payment_amount = ?,
                            {$last_payment_clause}
                            payment_due_date = ?
                            $updated_clause
                       WHERE id = ? AND user_id = ?";
        $update_stmt = mysqli_prepare($link, $update_sql);
        if (!$update_stmt) {
            throw new Exception("Failed to prepare membership update: " . mysqli_error($link));
        }
        mysqli_stmt_bind_param(
            $update_stmt,
            "sssidsii",
            $membership_type,
            $start_date,
            $end_date,
            $class_credits,
            $payment_amount,
            $payment_due_date,
            $membership_id,
            $user_id
        );
        if (!mysqli_stmt_execute($update_stmt)) {
            throw new Exception("Failed to update membership: " . mysqli_stmt_error($update_stmt));
        }
        mysqli_stmt_close($update_stmt);
        $resolved_membership_id = $membership_id;
    } else {
        $expired_sql = "SELECT id FROM active_memberships WHERE user_id = ? ORDER BY end_date DESC LIMIT 1";
        $expired_stmt = mysqli_prepare($link, $expired_sql);
        if (!$expired_stmt) {
            throw new Exception("Failed to prepare membership lookup: " . mysqli_error($link));
        }
        mysqli_stmt_bind_param($expired_stmt, "i", $user_id);
        mysqli_stmt_execute($expired_stmt);
        $expired = db_stmt_fetch_assoc($expired_stmt);
        mysqli_stmt_close($expired_stmt);

        if ($expired) {
            $resolved_membership_id = (int)$expired['id'];
            $update_sql = "UPDATE active_memberships SET
                                membership_type = ?,
                                start_date = ?,
                                end_date = ?,
                                class_credits = ?,
                                payment_status = 'paid',
                                payment_amount = ?,
                                {$last_payment_clause}
                                payment_due_date = ?
                                $updated_clause
                           WHERE id = ?";
            $update_stmt = mysqli_prepare($link, $update_sql);
            if (!$update_stmt) {
                throw new Exception("Failed to prepare membership update: " . mysqli_error($link));
            }
            mysqli_stmt_bind_param(
                $update_stmt,
                "sssidsi",
                $membership_type,
                $start_date,
                $end_date,
                $class_credits,
                $payment_amount,
                $payment_due_date,
                $resolved_membership_id
            );
            if (!mysqli_stmt_execute($update_stmt)) {
                throw new Exception("Failed to update membership: " . mysqli_stmt_error($update_stmt));
            }
            mysqli_stmt_close($update_stmt);
        } else {
            $insert_sql = "INSERT INTO active_memberships
                (user_id, membership_type, start_date, end_date, class_credits, payment_status, payment_amount, last_payment_date, payment_due_date)
                VALUES (?, ?, ?, ?, ?, 'paid', ?, NOW(), ?)";
            $insert_stmt = mysqli_prepare($link, $insert_sql);
            if (!$insert_stmt) {
                throw new Exception("Failed to prepare membership insert: " . mysqli_error($link));
            }
            mysqli_stmt_bind_param(
                $insert_stmt,
                "isssids",
                $user_id,
                $membership_type,
                $start_date,
                $end_date,
                $class_credits,
                $payment_amount,
                $payment_due_date
            );
            if (!mysqli_stmt_execute($insert_stmt)) {
                throw new Exception("Failed to create membership: " . mysqli_stmt_error($insert_stmt));
            }
            $resolved_membership_id = (int)mysqli_insert_id($link);
            mysqli_stmt_close($insert_stmt);
        }
    }

    return [
        'membership_id' => $resolved_membership_id,
        'membership_data' => [
            'membership_type' => $membership_type,
            'end_date' => $end_date,
        ],
    ];
}
}

if ($action === 'edit_submission') {
    if (!function_exists('updatePaymentHistoryOnEdit')) {
        echo json_encode([
            'success' => false,
            'message' => 'Server is missing updated payment helpers. Please deploy includes/payment_notification_helpers.php',
        ]);
        exit;
    }

    $input = parsePaymentConfirmationInput();
    $validation_error = validatePaymentConfirmationInput($input);
    if ($validation_error !== null) {
        echo json_encode(['success' => false, 'message' => $validation_error]);
        exit;
    }

    $payment_id = $input['payment_id'];
    $user_id = $input['user_id'];
    if ($payment_id <= 0) {
        echo json_encode(['success' => false, 'message' => 'Payment ID is required']);
        exit;
    }

    $methods = getSubmittedPaymentMethods();
    $method_place = implode(',', array_fill(0, count($methods), '?'));
    $check_sql = "SELECT id FROM payment_history
                  WHERE id = ?
                    AND user_id = ?
                    AND payment_status = 'completed'
                    AND payment_method IN ($method_place)";
    $check_stmt = mysqli_prepare($link, $check_sql);
    if (!$check_stmt) {
        echo json_encode(['success' => false, 'message' => 'Failed to verify submission']);
        exit;
    }
    $check_types = 'ii' . str_repeat('s', count($methods));
    $check_params = array_merge([$payment_id, $user_id], $methods);
    mysqli_stmt_bind_param($check_stmt, $check_types, ...$check_params);
    mysqli_stmt_execute($check_stmt);
    $exists = db_stmt_fetch_assoc($check_stmt);
    mysqli_stmt_close($check_stmt);

    if (!$exists) {
        echo json_encode(['success' => false, 'message' => 'Confirmed submission not found']);
        exit;
    }

    try {
        ensurePaymentConfirmationNotificationStorage($link);
        mysqli_begin_transaction($link);

        $result = applyPaymentMembershipUpdate($link, $input, false);

        if (!updatePaymentHistoryOnEdit(
            $link,
            $payment_id,
            $user_id,
            $input['membership_type'],
            $input['end_date'],
            $input['payment_amount']
        )) {
            throw new Exception("Failed to update payment history: " . mysqli_error($link));
        }

        mysqli_commit($link);

        $member_details = confirmPaymentFetchMember($link, $user_id);
        confirmPaymentUpdateCalendar($link, $result['membership_id'], $result['membership_data'], $member_details);

        echo json_encode(['success' => true, 'message' => 'Payment updated successfully']);
    } catch (Throwable $e) {
        @mysqli_rollback($link);
        error_log("Payment edit error: " . $e->getMessage());
        echo json_encode(['success' => false, 'message' => 'Failed to update payment: ' . $e->getMessage()]);
    }

    mysqli_close($link);
    exit;
}

if ($action !== 'confirm_payment') {
    echo json_encode(['success' => false, 'message' => 'Invalid action']);
    exit;
}

if (!function_exists('updatePaymentHistoryOnConfirmation')) {
    echo json_encode([
        'success' => false,
        'message' => 'Server is missing updated payment helpers. Please deploy includes/payment_notification_helpers.php',
    ]);
    exit;
}

$input = parsePaymentConfirmationInput();
$validation_error = validatePaymentConfirmationInput($input);
if ($validation_error !== null) {
    echo json_encode(['success' => false, 'message' => $validation_error]);
    exit;
}

$user_id = $input['user_id'];
$payment_id = $input['payment_id'];
$membership_type = $input['membership_type'];
$end_date = $input['end_date'];
$payment_amount = $input['payment_amount'];

try {
    ensurePaymentConfirmationNotificationStorage($link);
    mysqli_begin_transaction($link);

    $result = applyPaymentMembershipUpdate($link, $input, true);
    $resolved_membership_id = $result['membership_id'];
    $membership_data = $result['membership_data'];

    if (!updatePaymentHistoryOnConfirmation($link, $payment_id, $user_id, $membership_type, $end_date, $payment_amount)) {
        throw new Exception("Failed to update payment history: " . mysqli_error($link));
    }

    mysqli_commit($link);

    // Best-effort side effects after commit — never roll back a successful confirm for email/calendar.
    $member_details = null;
    try {
        $member_details = confirmPaymentFetchMember($link, $user_id);
        if ($member_details) {
            $member_name = $member_details['first_name'] . ' ' . $member_details['last_name'];
            $member_lang = normalize_member_lang($member_details['default_language'] ?? 'en');
            $email_content = getPaymentConfirmationEmailContent($member_name, $member_lang, $membership_type, $end_date);

            $headers = "From: info@catchjj.com\r\n";
            $headers .= "Reply-To: info@catchjj.com\r\n";
            $headers .= "Content-Type: text/plain; charset=UTF-8\r\n";

            $email = trim((string)($member_details['email'] ?? ''));
            if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $email_sent = @mail($email, $email_content['subject'], $email_content['body'], $headers);
                error_log("Payment confirmed for member: $member_name (ID: $user_id). Email sent: " . ($email_sent ? 'Yes' : 'No') . ", Language: $member_lang");
            }
        }
    } catch (Throwable $mailErr) {
        error_log('Payment confirmation email error: ' . $mailErr->getMessage());
    }

    try {
        markPaymentSubmissionsViewedForUser($link, $user_id);
    } catch (Throwable $viewErr) {
        error_log('Payment confirmation viewed mark error: ' . $viewErr->getMessage());
    }

    try {
        confirmPaymentUpdateCalendar($link, $resolved_membership_id, $membership_data, $member_details);
    } catch (Throwable $calErr) {
        error_log('Payment confirmation calendar error: ' . $calErr->getMessage());
    }

    echo json_encode(['success' => true, 'message' => 'Payment confirmed successfully']);

} catch (Throwable $e) {
    @mysqli_rollback($link);
    error_log("Payment confirmation error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Failed to confirm payment: ' . $e->getMessage()]);
}

mysqli_close($link);
