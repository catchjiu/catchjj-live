<?php
declare(strict_types=1);

require_once __DIR__ . '/../session_manager.php';
require_once __DIR__ . '/trial_time.php';

function trial_create_session(array $row): void
{
    createStandardizedSession(
        (int) $row['id'],
        (string) ($row['first_name'] ?? ''),
        (string) ($row['last_name'] ?? ''),
        (string) ($row['email'] ?? ''),
        'trial',
        false
    );
    $_SESSION['trial_member_id'] = (int) $row['id'];
    $_SESSION['member_type'] = (string) ($row['member_type'] ?? 'adult');
    $_SESSION['lang'] = (($row['language'] ?? 'en') === 'zh') ? 'zh' : 'en';
    $_SESSION['show_member_popups'] = false;
}

function trial_require_login(): int
{
    ensureSessionStarted();
    if (!isLoggedIn(['trial'])) {
        if (isLoggedIn()) {
            header('Location: /dashboard.php');
            exit;
        }
        header('Location: /login.php?return=' . rawurlencode('trial-dashboard.php'));
        exit;
    }
    $id = (int) ($_SESSION['trial_member_id'] ?? $_SESSION['id'] ?? 0);
    if ($id <= 0) {
        header('Location: /login.php?return=' . rawurlencode('trial-dashboard.php'));
        exit;
    }
    return $id;
}

function trial_authenticate(mysqli $link, string $email, string $password): ?array
{
    if ($email === '' || $password === '' || !trial_column_exists($link, 'trial_members', 'password_hash')) {
        return null;
    }
    $sql = 'SELECT * FROM trial_members WHERE email = ? AND password_hash IS NOT NULL AND password_hash != \'\' LIMIT 1';
    $stmt = mysqli_prepare($link, $sql);
    if (!$stmt) {
        return null;
    }
    mysqli_stmt_bind_param($stmt, 's', $email);
    mysqli_stmt_execute($stmt);
    $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);
    if (!$row || !password_verify($password, (string) $row['password_hash'])) {
        return null;
    }
    return $row;
}

function trial_column_exists(mysqli $link, string $table, string $column): bool
{
    static $cache = [];
    $key = $table . '.' . $column;
    if (array_key_exists($key, $cache)) {
        return $cache[$key];
    }
    $stmt = mysqli_prepare(
        $link,
        'SELECT COUNT(*) AS c FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?'
    );
    if (!$stmt) {
        $cache[$key] = false;
        return false;
    }
    mysqli_stmt_bind_param($stmt, 'ss', $table, $column);
    mysqli_stmt_execute($stmt);
    $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);
    $cache[$key] = ((int) ($row['c'] ?? 0)) > 0;
    return $cache[$key];
}

function trial_fetch_member(mysqli $link, int $id): ?array
{
    $stmt = mysqli_prepare($link, 'SELECT * FROM trial_members WHERE id = ? LIMIT 1');
    if (!$stmt) {
        return null;
    }
    mysqli_stmt_bind_param($stmt, 'i', $id);
    mysqli_stmt_execute($stmt);
    $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);
    return $row ?: null;
}
