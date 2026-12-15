<?php
/**
 * Manual trigger: GET /api/send-daily-brief.php?key=SECRET_KEY
 */

require_once __DIR__ . '/../db_config.php';
require_once __DIR__ . '/../services/dailyBrief/env.php';
require_once __DIR__ . '/../services/dailyBrief/index.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

loadDailyBriefEnv();

$providedKey = $_GET['key'] ?? '';
$expectedKey = dailyBriefEnv('BRIEF_SECRET_KEY');

if (!$expectedKey || !hash_equals($expectedKey, $providedKey)) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Invalid or missing secret key']);
    exit;
}

$result = runDailyBrief($link);
http_response_code($result['success'] ? 200 : 500);
echo json_encode($result);

mysqli_close($link);
