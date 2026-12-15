<?php
/**
 * API: Confirm or delete submitted payments (same logic as admin/payment_confirmation_handler.php)
 *
 * POST (FormData or JSON):
 *   action          – confirm_payment | edit_submission | delete_submission
 *   (+ fields per action, same as admin handler)
 */

define('CATCHJJ_PAYMENT_CONFIRM_API', true);

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');
header('Access-Control-Allow-Credentials: true');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

/**
 * Convert fatal shutdown errors into JSON so Safari/clients don't get an HTML 500 page.
 */
register_shutdown_function(function () {
    $err = error_get_last();
    if (!$err || !in_array($err['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR], true)) {
        return;
    }
    $buffered = '';
    while (ob_get_level() > 0) {
        $buffered .= (string)ob_get_clean();
    }
    if ($buffered !== '' && strpos($buffered, '"success"') !== false) {
        echo $buffered;
        return;
    }
    if (!headers_sent()) {
        header('Content-Type: application/json; charset=utf-8');
        http_response_code(500);
    }
    echo json_encode([
        'success' => false,
        'message' => 'Server error while confirming payment: ' . ($err['message'] ?? 'unknown'),
    ]);
});

try {
    require_once __DIR__ . '/../db_config.php';
    require_once __DIR__ . '/../session_manager.php';
    require_once __DIR__ . '/../includes/payment_notification_helpers.php';
    require_once __DIR__ . '/../includes/member_lang_helpers.php';

    // Fallback if production session_manager.php is behind (missing this helper).
    if (!function_exists('isPaymentConfirmationAdmin')) {
        function isPaymentConfirmationAdmin() {
            if (function_exists('ensureSessionStarted')) {
                ensureSessionStarted();
            } elseif (session_status() === PHP_SESSION_NONE) {
                @session_start();
            }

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

    ensureSessionStarted();

    if (!isPaymentConfirmationAdmin()) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Only administrators can confirm or delete payment submissions.']);
        exit;
    }

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        echo json_encode(['success' => false, 'message' => 'Method not allowed']);
        exit;
    }

    $contentType = $_SERVER['CONTENT_TYPE'] ?? '';
    if (stripos($contentType, 'application/json') !== false) {
        $json = json_decode(file_get_contents('php://input'), true);
        if (is_array($json)) {
            foreach ($json as $key => $value) {
                $_POST[$key] = $value;
            }
        }
    }

    require_once __DIR__ . '/../admin/payment_confirmation_handler.php';
} catch (Throwable $e) {
    error_log('payment-confirmation.php fatal wrapper: ' . $e->getMessage());
    if (!headers_sent()) {
        http_response_code(500);
        header('Content-Type: application/json; charset=utf-8');
    }
    echo json_encode([
        'success' => false,
        'message' => 'Failed to confirm payment: ' . $e->getMessage(),
    ]);
}
