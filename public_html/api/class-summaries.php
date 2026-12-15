<?php
/**
 * API: Coach's summary per class session
 *
 * GET:
 *   date – YYYY-MM-DD (default today) — classes on that day with their summaries
 *   q    – search tags / summary text / class name across all sessions
 *
 * POST (JSON):
 *   action=parse: text — pasted "Catch Jiu Jitsu | MM/DD Class" blocks → sessions preview
 *   action=save (default): class_id, session_date, summary_en, summary_zh, keep_existing
 *   (empty summary_en + summary_zh removes the summary unless keep_existing)
 */

require_once __DIR__ . '/../db_config.php';
require_once __DIR__ . '/../session_manager.php';
require_once __DIR__ . '/../includes/class_summary_helpers.php';

date_default_timezone_set('Asia/Taipei');

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');
header('Access-Control-Allow-Credentials: true');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

ensureSessionStarted();

$role = strtolower(trim((string)($_SESSION['role'] ?? '')));
$isAdmin = $role === 'admin' && !empty($_SESSION['admin_loggedin']);

try {
    if (!$link) {
        throw new Exception('Database connection not available');
    }

    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        if (isset($_GET['q'])) {
            echo json_encode([
                'success' => true,
                'results' => classSummarySearch($link, $_GET['q']),
            ], JSON_UNESCAPED_UNICODE);
            exit;
        }
        $date = trim($_GET['date'] ?? date('Y-m-d'));
        echo json_encode([
            'success' => true,
            'date'    => $date,
            'classes' => classSummaryListForDate($link, $date),
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        echo json_encode(['success' => false, 'message' => 'Method not allowed']);
        exit;
    }

    if (!$isAdmin) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Only admins can edit class summaries']);
        exit;
    }

    $input = json_decode(file_get_contents('php://input'), true);
    if (!is_array($input)) {
        $input = $_POST;
    }

    if (($input['action'] ?? '') === 'parse') {
        $parsed = classSummaryParsePaste($link, $input['text'] ?? '');
        echo json_encode(['success' => true] + $parsed, JSON_UNESCAPED_UNICODE);
        exit;
    }

    $userId = (int)($_SESSION['id'] ?? 0);
    $saved = classSummarySave(
        $link,
        $input['class_id'] ?? 0,
        $input['session_date'] ?? '',
        $input['summary_en'] ?? '',
        $input['summary_zh'] ?? '',
        $userId ?: null,
        !empty($input['keep_existing'])
    );

    echo json_encode([
        'success' => true,
        'message' => $saved ? 'Summary saved' : 'Summary cleared',
    ]);
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
