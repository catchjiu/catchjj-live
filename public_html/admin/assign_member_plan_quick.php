<?php
/**
 * Quick-assign membership from admin member directory (plan picker).
 * Updates active row or inserts when none exists; mirrors payment_handler membership logic.
 */
require_once "../db_config.php";
require_once "../includes/kids_billing_helpers.php";
session_start();

header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['admin_loggedin']) || $_SESSION['admin_loggedin'] !== true
    || !in_array($_SESSION['role'] ?? '', ['admin', 'coach'], true)) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Permission denied.']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || empty($_POST['user_id']) || empty($_POST['plan_id'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid request.']);
    exit;
}

$user_id = (int) $_POST['user_id'];
$plan_id = (int) $_POST['plan_id'];

if ($user_id < 1 || $plan_id < 1) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid user or plan.']);
    exit;
}

mysqli_begin_transaction($link);

try {
    $sql_plan = 'SELECT plan_name, duration_days, class_pass, price FROM membership_plans WHERE id = ? LIMIT 1';
    if (!$stmt_plan = mysqli_prepare($link, $sql_plan)) {
        throw new Exception('Database error.');
    }
    mysqli_stmt_bind_param($stmt_plan, 'i', $plan_id);
    mysqli_stmt_execute($stmt_plan);
    $res_plan = mysqli_stmt_get_result($stmt_plan);
    $plan = mysqli_fetch_assoc($res_plan);
    mysqli_stmt_close($stmt_plan);

    if (!$plan) {
        throw new Exception('Plan not found.');
    }

    $membership_type = $plan['plan_name'];
    $duration_days = (int) ($plan['duration_days'] ?? 0);
    if ($duration_days < 1) {
        $duration_days = 30;
    }

    $start = new DateTime('today');
    $end = clone $start;
    $end->modify('+' . $duration_days . ' days');
    $start_date = $start->format('Y-m-d');
    $end_date = $end->format('Y-m-d');

    $class_credits = 0;
    if (!empty($plan['class_pass'])) {
        if (preg_match('/(\d+)\s*Class/i', $membership_type, $matches)) {
            $class_credits = (int) $matches[1];
        }
    }

    $list_price = isset($plan['price']) ? (float) $plan['price'] : 0.0;
    $payment_amount = kidsBillingPlanPayableAmount(
        $membership_type,
        $list_price,
        kidsBillingIsSibling($link, $user_id)
    );
    $payment_due_date = $end_date;

    $target_id = null;

    $sql_active = "SELECT id FROM active_memberships WHERE user_id = ? AND end_date >= CURDATE() ORDER BY end_date DESC LIMIT 1";
    if (!$st = mysqli_prepare($link, $sql_active)) {
        throw new Exception('Database error.');
    }
    mysqli_stmt_bind_param($st, 'i', $user_id);
    mysqli_stmt_execute($st);
    $row = mysqli_fetch_assoc(mysqli_stmt_get_result($st));
    mysqli_stmt_close($st);
    if ($row) {
        $target_id = (int) $row['id'];
    }

    if ($target_id === null) {
        $sql_last = 'SELECT id FROM active_memberships WHERE user_id = ? ORDER BY end_date DESC LIMIT 1';
        if (!$st2 = mysqli_prepare($link, $sql_last)) {
            throw new Exception('Database error.');
        }
        mysqli_stmt_bind_param($st2, 'i', $user_id);
        mysqli_stmt_execute($st2);
        $row2 = mysqli_fetch_assoc(mysqli_stmt_get_result($st2));
        mysqli_stmt_close($st2);
        if ($row2) {
            $target_id = (int) $row2['id'];
        }
    }

    if ($target_id !== null) {
        $sql_up = "UPDATE active_memberships SET
            membership_type = ?, start_date = ?, end_date = ?, class_credits = ?,
            payment_status = 'paid', payment_amount = ?, last_payment_date = CURDATE(), payment_due_date = ?
            WHERE id = ?";
        if (!$stu = mysqli_prepare($link, $sql_up)) {
            throw new Exception('Database error.');
        }
        mysqli_stmt_bind_param(
            $stu,
            'sssidsi',
            $membership_type,
            $start_date,
            $end_date,
            $class_credits,
            $payment_amount,
            $payment_due_date,
            $target_id
        );
        if (!mysqli_stmt_execute($stu)) {
            $err = mysqli_stmt_error($stu);
            mysqli_stmt_close($stu);
            throw new Exception('Failed to update membership: ' . $err);
        }
        mysqli_stmt_close($stu);
    } else {
        $sql_ins = "INSERT INTO active_memberships
            (user_id, membership_type, start_date, end_date, class_credits, payment_status, payment_amount, last_payment_date, payment_due_date)
            VALUES (?, ?, ?, ?, ?, 'paid', ?, CURDATE(), ?)";
        if (!$sti = mysqli_prepare($link, $sql_ins)) {
            throw new Exception('Database error.');
        }
        mysqli_stmt_bind_param(
            $sti,
            'isssids',
            $user_id,
            $membership_type,
            $start_date,
            $end_date,
            $class_credits,
            $payment_amount,
            $payment_due_date
        );
        if (!mysqli_stmt_execute($sti)) {
            $err = mysqli_stmt_error($sti);
            mysqli_stmt_close($sti);
            throw new Exception('Failed to create membership: ' . $err);
        }
        mysqli_stmt_close($sti);
    }

    mysqli_commit($link);

    echo json_encode([
        'success' => true,
        'message' => 'Plan assigned.',
        'membership_type' => $membership_type,
        'end_date' => $end_date,
    ]);
} catch (Exception $e) {
    mysqli_rollback($link);
    error_log('assign_member_plan_quick: ' . $e->getMessage());
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}

mysqli_close($link);
