<?php
/**
 * Admin dashboard trigger for sending AI-powered financial reports.
 */

require_once __DIR__ . '/../db_config.php';
session_start();
require_once __DIR__ . '/admin_auth.php';
require_once __DIR__ . '/../services/financialReport/index.php';

requireAdminAccess(['admin']);

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
if (!is_array($input)) {
    $input = $_POST;
}

$months = (int) ($input['months'] ?? 1);
$recipientEmail = trim((string) ($input['email'] ?? ''));
$userId = (int) ($_SESSION['id'] ?? 0);

$result = runFinancialReport(
    $link,
    $months,
    $userId,
    $recipientEmail !== '' ? $recipientEmail : null
);

http_response_code($result['success'] ? 200 : 500);
echo json_encode($result);

mysqli_close($link);
