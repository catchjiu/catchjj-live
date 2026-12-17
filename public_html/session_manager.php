<?php
/**
 * Centralized Session Management
 * 
 * This file provides standardized session management functions
 * to ensure all login sessions follow the same format across the application.
 */

// Include database configuration
require_once "db_config.php";
require_once __DIR__ . "/includes/role_helpers.php";

/**
 * Start the PHP session once cookie params are configured (via db_config).
 * Must run before any output. Safe to call multiple times.
 */
function ensureSessionStarted()
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        refreshSessionCookie();
        return true;
    }
    if (session_status() !== PHP_SESSION_NONE || headers_sent()) {
        return false;
    }
    $started = session_start();
    if ($started) {
        refreshSessionCookie();
    }
    return $started;
}

/**
 * Re-issue the session cookie so a long lifetime survives app restarts.
 * A lifetime of 0 is a browser-session cookie and is left alone.
 */
function refreshSessionCookie()
{
    if (headers_sent() || session_status() !== PHP_SESSION_ACTIVE) {
        return;
    }
    $lifetime = (int) ini_get('session.cookie_lifetime');
    if ($lifetime <= 0 || session_id() === '') {
        return;
    }
    $params = session_get_cookie_params();
    setcookie(session_name(), session_id(), [
        'expires'  => time() + $lifetime,
        'path'     => $params['path'] ?: '/',
        'domain'   => $params['domain'] ?? '',
        'secure'   => !empty($params['secure']),
        'httponly' => !empty($params['httponly']),
        'samesite' => $params['samesite'] ?? 'Lax',
    ]);
}

/**
 * Standardized session variables that should be set for all users
 */
define('SESSION_VARS', [
    'loggedin' => true,
    'id' => null,
    'full_name' => null,
    'email' => null,
    'role' => null,
    'login_time' => null,
    'last_activity' => null
]);

/**
 * Create a standardized session for any user type
 * 
 * @param int $user_id User ID from database
 * @param string $first_name User's first name
 * @param string $last_name User's last name
 * @param string $email User's email
 * @param string $role User's role (member, parent, coach, admin)
 * @param bool $is_admin_login Whether this is an admin login (affects redirect logic)
 * @return array Session data that was set
 */
function createStandardizedSession($user_id, $first_name, $last_name, $email, $role, $is_admin_login = false) {
    // Start session if not already started
    ensureSessionStarted();

    // Clear any existing session data
    session_unset();
    
    // Set standardized session variables
    $_SESSION["loggedin"] = true;
    $_SESSION["id"] = $user_id;
    $_SESSION["full_name"] = trim($first_name . " " . $last_name);
    $_SESSION["email"] = $email;
    $_SESSION["role"] = $role;
    $_SESSION["login_time"] = time();
    $_SESSION["last_activity"] = time();
    $_SESSION["show_member_popups"] = is_member_like_role($role);
    unset($_SESSION['booking_notification_deferred']);
    
    // For admin logins, also set the admin-specific flag for backward compatibility
    if ($is_admin_login) {
        $_SESSION["admin_loggedin"] = true;
    }
    
    return [
        'loggedin' => $_SESSION["loggedin"],
        'id' => $_SESSION["id"],
        'full_name' => $_SESSION["full_name"],
        'email' => $_SESSION["email"],
        'role' => $_SESSION["role"],
        'login_time' => $_SESSION["login_time"],
        'last_activity' => $_SESSION["last_activity"]
    ];
}

/**
 * Validate if a user is logged in with standardized session
 * 
 * @param array $allowed_roles Array of roles that are allowed (optional)
 * @return bool True if user is logged in and has valid session
 */
function isLoggedIn($allowed_roles = null) {
    ensureSessionStarted();
    
    // Check if basic session variables exist
    if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true) {
        return false;
    }
    
    // Check if required session variables are set
    $required_vars = ['id', 'full_name', 'email', 'role'];
    foreach ($required_vars as $var) {
        if (!isset($_SESSION[$var]) || empty($_SESSION[$var])) {
            return false;
        }
    }
    
    if (!empty($_SESSION['trial_loggedin'])) {
        return false;
    }
    if (($_SESSION['role'] ?? '') === 'trial') {
        return false;
    }

    // Check role if specified
    if ($allowed_roles !== null && !in_array($_SESSION["role"], $allowed_roles, true)) {
        return false;
    }
    
    // Update last activity
    $_SESSION["last_activity"] = time();
    
    return true;
}

function isTrialAccountSession(): bool
{
    ensureSessionStarted();
    return !empty($_SESSION['trial_loggedin']) && (int) ($_SESSION['trial_member_id'] ?? 0) > 0;
}

function isMemberAccountSession(): bool
{
    if (isTrialAccountSession()) {
        return false;
    }
    ensureSessionStarted();
    if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true) {
        return false;
    }
    if (!isset($_SESSION['id']) || (int) $_SESSION['id'] <= 0) {
        return false;
    }
    return ($_SESSION['role'] ?? '') !== 'trial';
}

/**
 * Member-only gate. Trial sessions must not use users.id.
 */
function requireMemberAccount(bool $asJson = false): void
{
    if (isMemberAccountSession()) {
        return;
    }
    if ($asJson) {
        http_response_code(401);
        header('Content-Type: application/json; charset=UTF-8');
        echo json_encode([
            'status' => 'error',
            'success' => false,
            'message' => 'You must be logged in as a member.',
        ]);
        exit;
    }
    header('Location: /login.php');
    exit;
}

/**
 * Get the appropriate redirect URL based on user role
 * 
 * @param string $role User's role
 * @param bool $is_admin_login Whether this was an admin login
 * @return string Redirect URL
 */
function getRedirectUrl($role, $is_admin_login = false) {
    if ($is_admin_login) {
        return "admin/admin_dashboard.php";
    }
    
    switch ($role) {
        case 'parent':
            return "parents_dashboard.php";
        case 'coach':
            return "dashboard.php";
        case 'competitor':
            return "comp/competitor_dashboard.php";
        case 'admin':
            return "admin/admin_dashboard.php"; // Redirect admin users directly to admin dashboard
        case 'editor':
            return "admin/manage_blog.php"; // Redirect editors directly to blog management
        case 'tainan':
        case 'member':
        default:
            return "dashboard.php";
    }
}

/**
 * Destroy session and clear all session data
 * 
 * @return bool True if session was destroyed successfully
 */
function destroySession() {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    
    // Unset all session variables
    $_SESSION = array();
    
    // Destroy the session cookie
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params["path"], $params["domain"],
            $params["secure"], $params["httponly"]
        );
    }
    
    // Destroy the session
    return session_destroy();
}

/**
 * Update session activity timestamp
 */
function updateSessionActivity() {
    ensureSessionStarted();
    
    if (isset($_SESSION["loggedin"]) && $_SESSION["loggedin"] === true) {
        $_SESSION["last_activity"] = time();
    }
}

/**
 * Check if session has expired (optional security feature)
 * 
 * @param int $timeout_seconds Session timeout in seconds (default: 8 hours)
 * @return bool True if session has expired
 */
function isSessionExpired($timeout_seconds = 28800) {
    ensureSessionStarted();
    
    if (!isset($_SESSION["last_activity"])) {
        return true;
    }
    
    return (time() - $_SESSION["last_activity"]) > $timeout_seconds;
}

/**
 * Get current user information from session
 * 
 * @return array|null User information or null if not logged in
 */
function getCurrentUser() {
    if (!isLoggedIn()) {
        return null;
    }
    
    return [
        'id' => $_SESSION["id"],
        'full_name' => $_SESSION["full_name"],
        'email' => $_SESSION["email"],
        'role' => $_SESSION["role"],
        'login_time' => $_SESSION["login_time"],
        'last_activity' => $_SESSION["last_activity"]
    ];
}

/**
 * Whether the current session may confirm/edit/delete submitted payments (admin only).
 * Aligns staff-app login with the main admin dashboard session format.
 */
if (!function_exists('isPaymentConfirmationAdmin')) {
    function isPaymentConfirmationAdmin() {
        ensureSessionStarted();

        $role = $_SESSION['role'] ?? '';
        if (!isset($_SESSION['id']) || (int)$_SESSION['id'] <= 0 || $role !== 'admin') {
            return false;
        }

        if (
            empty($_SESSION['admin_loggedin'])
            && !empty($_SESSION['loggedin'])
            && $_SESSION['loggedin'] === true
        ) {
            $_SESSION['admin_loggedin'] = true;
        }

        return !empty($_SESSION['admin_loggedin']) && $_SESSION['admin_loggedin'] === true;
    }
}
?>
