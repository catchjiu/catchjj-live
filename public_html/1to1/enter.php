<?php
/**
 * Post-login router for /1to1 — admins → admin, everyone else → client dashboard.
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/db_config.php';
require_once dirname(__DIR__) . '/session_manager.php';
require_once dirname(__DIR__) . '/admin/admin_auth.php';
require_once __DIR__ . '/includes/helpers.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (empty($_SESSION['loggedin']) && empty($_SESSION['admin_loggedin'])) {
    header('Location: ' . app_path('/login.php') . '?redirect=' . urlencode(app_path('/1to1/enter.php')));
    exit;
}

if (hasAdminAccess(['admin', 'coach'])) {
    if (empty($_SESSION['admin_loggedin'])) {
        $_SESSION['admin_loggedin'] = true;
    }
    header('Location: ' . app_path('/1to1/admin/index.php'));
    exit;
}

if (!empty($_SESSION['loggedin']) && $_SESSION['loggedin'] === true) {
    header('Location: ' . app_path('/1to1/dashboard.php'));
    exit;
}

header('Location: ' . app_path('/login.php') . '?redirect=' . urlencode(app_path('/1to1/enter.php')));
exit;
