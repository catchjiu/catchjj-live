<?php
/**
 * API: Pending payment submission notifications for admin apps
 *
 * GET  – unviewed pending count + recent items
 * POST – mark submission(s) viewed (optional)
 */

require_once __DIR__ . '/../db_config.php';
require_once __DIR__ . '/../session_manager.php';
require_once __DIR__ . '/../includes/payment_notification_helpers.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');
header('Access-Control-Allow-Credentials: true');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(200); exit; }

ensureSessionStarted();

$role = $_SESSION['role'] ?? '';
$isAdmin = !empty($_SESSION['admin_loggedin'])
    && $_SESSION['admin_loggedin'] === true
    && in_array($role, ['admin', 'coach'], true);

if (!$isAdmin) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true) ?: [];
    $action = $data['action'] ?? $_POST['action'] ?? '';

    if ($action === 'mark_viewed') {
        $paymentId = (int)($data['payment_id'] ?? 0);
        if ($paymentId > 0) {
            markPaymentSubmissionViewed($link, $paymentId);
        } else {
            mysqli_query(
                $link,
                "UPDATE payment_history SET admin_viewed_at = NOW()
                 WHERE payment_status = 'pending' AND admin_viewed_at IS NULL"
            );
        }
        echo json_encode([
            'success' => true,
            'unviewed_pending' => getUnviewedPaymentSubmissionCount($link),
        ]);
        exit;
    }

    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid action']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

try {
    ensurePaymentAdminViewedColumn($link);

    $unviewed = getUnviewedPaymentSubmissionCount($link);
    $recent   = getRecentUnviewedPaymentSubmissions($link, 5);

    foreach ($recent as &$row) {
        $row['full_name'] = trim(($row['first_name'] ?? '') . ' ' . ($row['last_name'] ?? ''));
    }
    unset($row);

    echo json_encode([
        'success'          => true,
        'unviewed_pending' => $unviewed,
        'recent'           => $recent,
    ]);

} catch (Exception $e) {
    error_log('payment-notifications.php: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
