<?php
ini_set('display_errors', 0);
error_reporting(E_ALL);

require_once "../db_config.php";
require_once "../includes/user_account_helpers.php";
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION["admin_loggedin"]) || $_SESSION["admin_loggedin"] !== true || !in_array($_SESSION["role"], ['admin', 'coach'])) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Permission denied.']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || empty($_POST['user_id']) || empty($_POST['field']) || !isset($_POST['value'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid request.']);
    exit;
}

if (!userAccountColumnsReady($link)) {
    http_response_code(503);
    echo json_encode([
        'success' => false,
        'message' => 'Database upgrade required. Run migrations/add_username_and_non_paying_member.sql, then reload this page.',
    ]);
    exit;
}

$user_id = (int) $_POST['user_id'];
$field = $_POST['field'];
$value = $_POST['value'];
$is_admin = (($_SESSION['role'] ?? '') === 'admin');

$allowed_user_fields = ['first_name', 'last_name', 'email', 'phone_number', 'member_type', 'belt_color', 'role', 'default_language'];
if ($is_admin) {
    $allowed_user_fields[] = 'username';
    $allowed_user_fields[] = 'is_non_paying';
}

$allowed_membership_fields = ['membership_type', 'start_date', 'end_date', 'class_credits'];

$table_name = in_array($field, $allowed_user_fields, true) ? 'users' : (in_array($field, $allowed_membership_fields, true) ? 'memberships' : null);

if (!$table_name) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid field name.']);
    exit;
}

if ($field === 'username') {
    $value = trim((string) $value);
    if ($value !== '') {
        $username_error = validateMemberUsername($value);
        if ($username_error) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => $username_error]);
            exit;
        }
        if (isUsernameTaken($link, $value, $user_id)) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'That username is already taken.']);
            exit;
        }
    } else {
        $value = null;
    }
}

if ($field === 'is_non_paying') {
    $value = ((string) $value === '1') ? 1 : 0;
}

mysqli_begin_transaction($link);

try {
    if ($table_name === 'users') {
        if ($field === 'username' && $value === null) {
            $sql = "UPDATE users SET username = NULL WHERE id = ?";
            $stmt = mysqli_prepare($link, $sql);
            if (!$stmt) {
                throw new Exception("Error preparing user update statement: " . mysqli_error($link));
            }
            mysqli_stmt_bind_param($stmt, 'i', $user_id);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
        } else {
            $sql = "UPDATE users SET " . mysqli_real_escape_string($link, $field) . " = ? WHERE id = ?";
            $stmt = mysqli_prepare($link, $sql);
            if (!$stmt) {
                throw new Exception("Error preparing user update statement: " . mysqli_error($link));
            }
            if ($field === 'is_non_paying') {
                mysqli_stmt_bind_param($stmt, 'ii', $value, $user_id);
            } else {
                mysqli_stmt_bind_param($stmt, 'si', $value, $user_id);
            }
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
        }
    } elseif ($table_name === 'memberships') {
        $membership_id_sql = "SELECT id FROM active_memberships WHERE user_id = ? AND end_date = (SELECT MAX(end_date) FROM active_memberships WHERE user_id = ?)";
        $stmt_id = mysqli_prepare($link, $membership_id_sql);
        mysqli_stmt_bind_param($stmt_id, "ii", $user_id, $user_id);
        mysqli_stmt_execute($stmt_id);
        $result_id = mysqli_stmt_get_result($stmt_id);
        $membership_id = mysqli_fetch_assoc($result_id)['id'] ?? null;
        mysqli_stmt_close($stmt_id);

        if ($membership_id) {
            $sql = "UPDATE active_memberships SET " . mysqli_real_escape_string($link, $field) . " = ? WHERE id = ?";
            $stmt = mysqli_prepare($link, $sql);
            if (!$stmt) {
                throw new Exception("Error preparing membership update statement: " . mysqli_error($link));
            }
            if ($field === 'class_credits' && is_numeric($value)) {
                $value = (int) $value;
                mysqli_stmt_bind_param($stmt, 'ii', $value, $membership_id);
            } else {
                mysqli_stmt_bind_param($stmt, 'si', $value, $membership_id);
            }
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
        } else {
            throw new Exception("No active membership found to update.");
        }
    }

    mysqli_commit($link);
    echo json_encode(['success' => true, 'message' => 'Update successful.']);
} catch (Exception $e) {
    mysqli_rollback($link);
    error_log("Application Error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}

mysqli_close($link);
?>
