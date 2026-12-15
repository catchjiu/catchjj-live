<?php
/**
 * Permanently delete a member.
 *
 * A plain DELETE FROM users fails when another row still points at that
 * member with a restricting foreign key, or when InnoDB would both delete
 * and update the same child row (training logs linked to that member's
 * bookings). PHP 8.1 turns that SQL error into an uncaught exception, which
 * the browser shows as a 500.
 */

function delete_member_ident_ok(string $name): bool
{
    return (bool) preg_match('/^[A-Za-z0-9_]+$/', $name);
}

function delete_member_column_nullable(mysqli $link, string $table, string $column): bool
{
    $stmt = mysqli_prepare(
        $link,
        'SELECT IS_NULLABLE FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?'
    );
    mysqli_stmt_bind_param($stmt, 'ss', $table, $column);
    mysqli_stmt_execute($stmt);
    $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);
    return $row && strtoupper((string) $row['IS_NULLABLE']) === 'YES';
}

function delete_member_column_exists(mysqli $link, string $table, string $column): bool
{
    $stmt = mysqli_prepare(
        $link,
        'SELECT 1 FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?'
    );
    mysqli_stmt_bind_param($stmt, 'ss', $table, $column);
    mysqli_stmt_execute($stmt);
    $exists = (bool) mysqli_fetch_row(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);
    return $exists;
}

function delete_member_exec(mysqli $link, string $sql, int $userId): void
{
    $stmt = mysqli_prepare($link, $sql);
    mysqli_stmt_bind_param($stmt, 'i', $userId);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
}

/**
 * Unlink rows that reference this member without deleting shared records
 * such as class templates.
 */
function delete_member_prepare_references(mysqli $link, int $userId): void
{
    if (delete_member_column_exists($link, 'users', 'parent_id')) {
        delete_member_exec($link, 'UPDATE users SET parent_id = NULL WHERE parent_id = ?', $userId);
    }

    $sql = "SELECT kcu.TABLE_NAME, kcu.COLUMN_NAME, rc.DELETE_RULE, c.IS_NULLABLE
            FROM information_schema.KEY_COLUMN_USAGE kcu
            JOIN information_schema.REFERENTIAL_CONSTRAINTS rc
              ON rc.CONSTRAINT_SCHEMA = kcu.CONSTRAINT_SCHEMA
             AND rc.CONSTRAINT_NAME = kcu.CONSTRAINT_NAME
             AND rc.TABLE_NAME = kcu.TABLE_NAME
            JOIN information_schema.COLUMNS c
              ON c.TABLE_SCHEMA = kcu.TABLE_SCHEMA
             AND c.TABLE_NAME = kcu.TABLE_NAME
             AND c.COLUMN_NAME = kcu.COLUMN_NAME
            WHERE kcu.REFERENCED_TABLE_SCHEMA = DATABASE()
              AND kcu.REFERENCED_TABLE_NAME = 'users'
              AND kcu.REFERENCED_COLUMN_NAME = 'id'";
    $result = mysqli_query($link, $sql);
    $rules = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $rules[] = $row;
    }
    mysqli_free_result($result);

    foreach ($rules as $rule) {
        $table = (string) $rule['TABLE_NAME'];
        $column = (string) $rule['COLUMN_NAME'];
        $action = strtoupper((string) $rule['DELETE_RULE']);
        $nullable = strtoupper((string) $rule['IS_NULLABLE']) === 'YES';
        if (!delete_member_ident_ok($table) || !delete_member_ident_ok($column) || $table === 'users') {
            continue;
        }
        if ($action === 'SET NULL' && $nullable) {
            delete_member_exec($link, "UPDATE `$table` SET `$column` = NULL WHERE `$column` = ?", $userId);
        } elseif ($action === 'RESTRICT' || $action === 'NO ACTION' || ($action === 'SET NULL' && !$nullable)) {
            try {
                delete_member_exec($link, "DELETE FROM `$table` WHERE `$column` = ?", $userId);
            } catch (mysqli_sql_exception $e) {
                if (!delete_member_release_blocker($link, $userId, $e->getMessage())) {
                    throw $e;
                }
                delete_member_exec($link, "DELETE FROM `$table` WHERE `$column` = ?", $userId);
            }
        }
    }

    // training_logs.user_id cascades, and training_logs.booking_id is SET NULL
    // when that member's bookings cascade. InnoDB rejects doing both to one row.
    if (delete_member_column_exists($link, 'training_logs', 'booking_id')) {
        $stmt = mysqli_prepare(
            $link,
            'UPDATE training_logs tl
             INNER JOIN bookings b ON tl.booking_id = b.id
             SET tl.booking_id = NULL
             WHERE b.user_id = ? OR tl.user_id = ?'
        );
        mysqli_stmt_bind_param($stmt, 'ii', $userId, $userId);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
    }
}

/**
 * Clear the specific foreign key named in a failed DELETE, then let the
 * caller try again. Returns false when the error is not something we can
 * safely clear.
 */
function delete_member_release_blocker(mysqli $link, int $userId, string $message): bool
{
    if (!preg_match('/FOREIGN KEY \(`([A-Za-z0-9_]+)`\) REFERENCES `([A-Za-z0-9_]+)`/i', $message, $fk)) {
        return false;
    }
    $column = $fk[1];
    $refTable = $fk[2];

    $table = null;
    if (preg_match('/`[A-Za-z0-9_]+`\.`([A-Za-z0-9_]+)`/', $message, $qualified)) {
        $table = $qualified[1];
    } elseif (preg_match('/`([A-Za-z0-9_]+)`, CONSTRAINT/i', $message, $plain)) {
        $table = $plain[1];
    }
    if ($table === null || !delete_member_ident_ok($table) || !delete_member_ident_ok($column) || !delete_member_ident_ok($refTable)) {
        return false;
    }

    $setNull = stripos($message, 'ON DELETE SET NULL') !== false;
    $preserve = in_array($table, ['users', 'classes', 'technique_of_the_week'], true);

    if ($refTable === 'users') {
        if ($preserve || $setNull) {
            if (!delete_member_column_nullable($link, $table, $column)) {
                return false;
            }
            if ($table === 'users') {
                $stmt = mysqli_prepare($link, "UPDATE `users` SET `$column` = NULL WHERE `$column` = ? AND id <> ?");
                mysqli_stmt_bind_param($stmt, 'ii', $userId, $userId);
                mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);
                return true;
            }
            delete_member_exec($link, "UPDATE `$table` SET `$column` = NULL WHERE `$column` = ?", $userId);
            return true;
        }
        delete_member_exec($link, "DELETE FROM `$table` WHERE `$column` = ?", $userId);
        return true;
    }

    $ownerColumns = ['user_id', 'member_id', 'coach_id', 'sender_id', 'recipient_id', 'parent_user_id', 'created_by', 'athlete_user_id'];
    foreach ($ownerColumns as $ownerColumn) {
        if (!delete_member_column_exists($link, $refTable, $ownerColumn)) {
            continue;
        }
        if ($setNull && delete_member_column_nullable($link, $table, $column)) {
            $sql = "UPDATE `$table` child
                    INNER JOIN `$refTable` owner ON child.`$column` = owner.id
                    SET child.`$column` = NULL
                    WHERE owner.`$ownerColumn` = ?";
        } else {
            $sql = "DELETE child FROM `$table` child
                    INNER JOIN `$refTable` owner ON child.`$column` = owner.id
                    WHERE owner.`$ownerColumn` = ?";
        }
        delete_member_exec($link, $sql, $userId);
        return true;
    }

    return false;
}

function delete_member_record(mysqli $link, int $userId): void
{
    if ($userId <= 0) {
        throw new InvalidArgumentException('Invalid member.');
    }

    delete_member_prepare_references($link, $userId);

    $seen = [];
    for ($attempt = 0; $attempt < 6; $attempt++) {
        try {
            $stmt = mysqli_prepare($link, 'DELETE FROM users WHERE id = ?');
            mysqli_stmt_bind_param($stmt, 'i', $userId);
            mysqli_stmt_execute($stmt);
            $deleted = mysqli_stmt_affected_rows($stmt);
            mysqli_stmt_close($stmt);
            if ($deleted < 1) {
                throw new RuntimeException('Member not found.');
            }
            return;
        } catch (mysqli_sql_exception $e) {
            $message = $e->getMessage();
            if (isset($seen[$message]) || !delete_member_release_blocker($link, $userId, $message)) {
                throw $e;
            }
            $seen[$message] = true;
        }
    }

    throw new RuntimeException('Failed to delete member.');
}

if (defined('CATCHJJ_DELETE_MEMBER_LIBRARY')) {
    return;
}

header('Content-Type: application/json');
session_start();

if (!isset($_SESSION['admin_loggedin']) || $_SESSION['admin_loggedin'] !== true
    || !in_array($_SESSION['role'] ?? '', ['admin', 'coach'], true)) {
    http_response_code(401);
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized access.']);
    exit;
}

require_once __DIR__ . '/../db_config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['user_id'])) {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'Invalid request.']);
    exit;
}

$user_id = (int) $_POST['user_id'];
if ($user_id <= 0) {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'Invalid member.']);
    exit;
}

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$started = false;
try {
    mysqli_begin_transaction($link);
    $started = true;
    delete_member_record($link, $user_id);
    mysqli_commit($link);
    echo json_encode(['status' => 'success', 'message' => 'Member deleted successfully.']);
} catch (Throwable $e) {
    if ($started) {
        try {
            mysqli_rollback($link);
        } catch (Throwable $ignored) {
        }
    }
    error_log('delete_member_handler user ' . $user_id . ': ' . $e->getMessage());
    $status = $e instanceof RuntimeException && $e->getMessage() === 'Member not found.' ? 404 : 500;
    http_response_code($status);
    echo json_encode([
        'status' => 'error',
        'message' => $e->getMessage(),
    ], JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
}

mysqli_close($link);
