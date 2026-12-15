<?php
require_once "../db_config.php";
session_start();
require_once "admin_auth.php";

$action = $_GET['action'] ?? '';

// ── STOP: clear the view-as override ─────────────────────────────────────────
if ($action === 'stop') {
    unset($_SESSION['view_as_user_id'], $_SESSION['view_as_user_name'], $_SESSION['view_as_user_email']);
    mysqli_close($link);
    header('Location: /admin/view_as.php');
    exit;
}

// ── START: set the view-as override (admin only) ──────────────────────────────
requireAdminAccess(['admin']);

if ($action === 'start') {
    $target_id = intval($_GET['user_id'] ?? 0);
    if (!$target_id) {
        mysqli_close($link);
        header('Location: /admin/view_as.php?error=invalid');
        exit;
    }

    // Fetch target user's basic info
    $stmt = mysqli_prepare($link, "SELECT id, first_name, last_name, email, role FROM users WHERE id = ?");
    mysqli_stmt_bind_param($stmt, 'i', $target_id);
    mysqli_stmt_execute($stmt);
    $target = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);

    if (!$target) {
        mysqli_close($link);
        header('Location: /admin/view_as.php?error=not_found');
        exit;
    }

    // Store the override — admin session is left completely untouched
    $_SESSION['view_as_user_id']    = $target['id'];
    $_SESSION['view_as_user_name']  = trim($target['first_name'] . ' ' . $target['last_name']);
    $_SESSION['view_as_user_email'] = $target['email'];

    mysqli_close($link);
    header('Location: ../dashboard.php');
    exit;
}

// Fallback
mysqli_close($link);
header('Location: /admin/view_as.php');
exit;
