<?php
declare(strict_types=1);

require_once __DIR__ . '/../session_manager.php';
require_once __DIR__ . '/trial_time.php';
require_once __DIR__ . '/trial_db.php';

function trial_create_session(array $row): void
{
    ensureSessionStarted();
    session_unset();

    $_SESSION['trial_loggedin'] = true;
    $_SESSION['trial_member_id'] = (int) $row['id'];
    $_SESSION['trial_full_name'] = trim((string) ($row['first_name'] ?? '') . ' ' . (string) ($row['last_name'] ?? ''));
    $_SESSION['trial_email'] = (string) ($row['email'] ?? '');
    $_SESSION['trial_member_type'] = (string) ($row['member_type'] ?? 'adult');
    $_SESSION['lang'] = (($row['language'] ?? 'en') === 'zh') ? 'zh' : 'en';
    $_SESSION['trial_csrf'] = bin2hex(random_bytes(32));
    $_SESSION['show_member_popups'] = false;

    unset(
        $_SESSION['loggedin'],
        $_SESSION['id'],
        $_SESSION['full_name'],
        $_SESSION['email'],
        $_SESSION['role'],
        $_SESSION['admin_loggedin']
    );
}

function trial_is_logged_in(): bool
{
    ensureSessionStarted();
    return !empty($_SESSION['trial_loggedin'])
        && (int) ($_SESSION['trial_member_id'] ?? 0) > 0
        && empty($_SESSION['loggedin']);
}

function trial_require_login(): int
{
    ensureSessionStarted();
    if (!empty($_SESSION['loggedin']) && empty($_SESSION['trial_loggedin'])) {
        header('Location: /dashboard.php');
        exit;
    }
    if (!trial_is_logged_in()) {
        header('Location: /login.php?return=' . rawurlencode('trial-dashboard.php'));
        exit;
    }
    return (int) $_SESSION['trial_member_id'];
}

function trial_csrf_token(): string
{
    ensureSessionStarted();
    if (empty($_SESSION['trial_csrf']) || !is_string($_SESSION['trial_csrf'])) {
        $_SESSION['trial_csrf'] = bin2hex(random_bytes(32));
    }
    return (string) $_SESSION['trial_csrf'];
}

function trial_csrf_ok(?string $token): bool
{
    $expected = trial_csrf_token();
    return is_string($token) && $token !== '' && hash_equals($expected, $token);
}

function trial_authenticate(mysqli $link, string $email, string $password): ?array
{
    if ($email === '' || $password === '' || !trial_column_exists($link, 'trial_members', 'password_hash')) {
        return null;
    }
    $sql = 'SELECT * FROM trial_members WHERE email = ? AND password_hash IS NOT NULL AND password_hash != \'\' ORDER BY id DESC';
    $stmt = mysqli_prepare($link, $sql);
    if (!$stmt) {
        return null;
    }
    mysqli_stmt_bind_param($stmt, 's', $email);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    $match = null;
    if ($res) {
        while ($row = mysqli_fetch_assoc($res)) {
            if (password_verify($password, (string) $row['password_hash'])) {
                $match = $row;
                break;
            }
        }
    }
    mysqli_stmt_close($stmt);
    return $match;
}

