<?php
require_once "../db_config.php";
session_start();
require_once "admin_auth.php";
require_once dirname(__DIR__) . "/cct_helpers.php";
requireAdminAccess(["admin", "coach"]);

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

ensureCctRegistrationsTable($link);

$action = $_POST['action'] ?? '';
$admin_id = (int) ($_SESSION['id'] ?? 0);

try {
    if ($action === 'update_status') {
        $id = (int) ($_POST['id'] ?? 0);
        $status = $_POST['status'] ?? '';
        $allowed = ['pending', 'approved', 'waitlisted', 'rejected', 'removed'];
        if ($id < 1 || !in_array($status, $allowed, true)) {
            throw new Exception('Invalid status update.');
        }

        $sql = "UPDATE cct_registrations SET status = ?, reviewed_by = ?, reviewed_at = NOW() WHERE id = ?";
        $stmt = mysqli_prepare($link, $sql);
        mysqli_stmt_bind_param($stmt, "sii", $status, $admin_id, $id);
        if (!mysqli_stmt_execute($stmt)) {
            throw new Exception('Failed to update status.');
        }
        mysqli_stmt_close($stmt);
        echo json_encode(['success' => true, 'message' => 'Status updated.']);
        exit;
    }

    if ($action === 'update_notes') {
        $id = (int) ($_POST['id'] ?? 0);
        $notes = trim($_POST['admin_notes'] ?? '');
        if ($id < 1) {
            throw new Exception('Invalid request.');
        }

        $sql = "UPDATE cct_registrations SET admin_notes = ?, reviewed_by = ?, reviewed_at = NOW() WHERE id = ?";
        $stmt = mysqli_prepare($link, $sql);
        mysqli_stmt_bind_param($stmt, "sii", $notes, $admin_id, $id);
        if (!mysqli_stmt_execute($stmt)) {
            throw new Exception('Failed to save notes.');
        }
        mysqli_stmt_close($stmt);
        echo json_encode(['success' => true, 'message' => 'Notes saved.']);
        exit;
    }

    if ($action === 'delete') {
        $id = (int) ($_POST['id'] ?? 0);
        if ($id < 1) {
            throw new Exception('Invalid request.');
        }
        $sql = "DELETE FROM cct_registrations WHERE id = ?";
        $stmt = mysqli_prepare($link, $sql);
        mysqli_stmt_bind_param($stmt, "i", $id);
        if (!mysqli_stmt_execute($stmt)) {
            throw new Exception('Failed to delete request.');
        }
        mysqli_stmt_close($stmt);
        echo json_encode(['success' => true, 'message' => 'Request deleted.']);
        exit;
    }

    throw new Exception('Invalid action');
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
} finally {
    if (isset($link)) {
        mysqli_close($link);
    }
}
