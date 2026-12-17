<?php
/**
 * Staff-only guard for JSON API endpoints used by the staff apps
 * (/app/class-schedule, /app/member-update).
 *
 * Staff = an admin or coach session, from either:
 *   - the staff-app / admin login (admin_loggedin = true), or
 *   - the regular site login (loggedin = true) as admin/coach.
 * Members, parents, trial accounts and logged-out visitors are refused.
 */

require_once __DIR__ . '/../session_manager.php';

if (!function_exists('staff_api_is_staff')) {
    function staff_api_is_staff(): bool
    {
        ensureSessionStarted();
        $role = strtolower(trim((string) ($_SESSION['role'] ?? '')));
        if (!in_array($role, ['admin', 'coach'], true)) {
            return false;
        }
        $adminFlag = isset($_SESSION['admin_loggedin']) && $_SESSION['admin_loggedin'] === true;
        $loggedIn  = isset($_SESSION['loggedin']) && $_SESSION['loggedin'] === true;
        $id        = (int) ($_SESSION['id'] ?? 0);
        return $id > 0 && ($adminFlag || $loggedIn);
    }
}

if (!function_exists('staff_api_require_staff')) {
    /** Stops the request with 401 JSON unless the caller is staff. */
    function staff_api_require_staff(): void
    {
        header('Cache-Control: no-store, private');
        if (staff_api_is_staff()) {
            return;
        }
        http_response_code(401);
        echo json_encode(['success' => false, 'message' => 'Staff login required']);
        exit;
    }
}
