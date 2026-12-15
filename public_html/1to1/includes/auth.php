<?php
/**
 * Auth guards for the 1-to-1 pack area.
 */

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/db_config.php';
require_once dirname(__DIR__, 2) . '/session_manager.php';
require_once dirname(__DIR__, 2) . '/admin/admin_auth.php';

if (!function_exists('oto_is_logged_in_member')) {
    function oto_is_logged_in_member(): bool
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        return !empty($_SESSION['loggedin']) && $_SESSION['loggedin'] === true && !empty($_SESSION['id']);
    }
}

if (!function_exists('oto_require_member')) {
    function oto_require_member(bool $json = false): void
    {
        if (oto_is_logged_in_member()) {
            return;
        }
        if ($json) {
            require_once __DIR__ . '/helpers.php';
            oto_json(['ok' => false, 'message' => 'Login required.'], 401);
        }
        $return = app_path('/1to1/enter.php');
        header('Location: ' . app_path('/login.php') . '?redirect=' . urlencode($return));
        exit;
    }
}

if (!function_exists('oto_require_admin')) {
    function oto_require_admin(bool $json = false): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        if (hasAdminAccess(['admin', 'coach'])) {
            if (empty($_SESSION['admin_loggedin'])) {
                $_SESSION['admin_loggedin'] = true;
            }
            return;
        }
        if ($json) {
            require_once __DIR__ . '/helpers.php';
            oto_json(['ok' => false, 'message' => 'Admin access required.'], 401);
        }
        // Same member login as clients — role routes to /1to1/admin via enter
        $return = app_path('/1to1/enter.php');
        header('Location: ' . app_path('/login.php') . '?redirect=' . urlencode($return));
        exit;
    }
}

if (!function_exists('oto_current_user_id')) {
    function oto_current_user_id(): int
    {
        return (int) ($_SESSION['id'] ?? 0);
    }
}
