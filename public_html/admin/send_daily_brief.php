<?php
/**
 * Admin dashboard trigger for sending the daily brief (session-authenticated).
 */

require_once __DIR__ . '/../db_config.php';
session_start();
require_once __DIR__ . '/admin_auth.php';
require_once __DIR__ . '/../services/dailyBrief/index.php';

requireAdminAccess(['admin']);

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

$result = runDailyBrief($link);
http_response_code($result['success'] ? 200 : 500);
echo json_encode($result);

mysqli_close($link);
