<?php
/**
 * Kids monthly report cards.
 *
 * GET  action=roster&week_start=YYYY-MM-DD  (any day in the month; stored as the 1st)
 * GET  action=get&user_id=&week_start=
 * POST JSON { action: save, user_id, week_start, status: draft|sent, notes, scores: { attitude: 1-5 } }
 *
 * An empty week_start means last month, which is the report coaches send
 * at the start of the current month. Coach or admin session only.
 */

require_once __DIR__ . '/../db_config.php';
require_once __DIR__ . '/../session_manager.php';
require_once __DIR__ . '/../includes/kids_report_helpers.php';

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

$role = $_SESSION['role'] ?? '';
$isStaff = !empty($_SESSION['admin_loggedin'])
    && $_SESSION['admin_loggedin'] === true
    && in_array($role, ['admin', 'coach'], true);

if (!$isStaff) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

if (!isset($link) || !$link) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database unavailable']);
    exit;
}

if (!kids_report_ensure_table($link)) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Could not prepare report cards']);
    exit;
}

function kids_report_week_payload(?string $input): array
{
    $start = kids_report_month_start($input);
    if ($start === null) {
        return [];
    }
    return [
        'week_start' => $start,
        'week_end' => kids_report_period_end($start),
        'current_week' => kids_report_current_month(),
        'send_window' => kids_report_in_send_window(),
    ];
}

try {
    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        $action = $_GET['action'] ?? 'roster';
        $week = kids_report_week_payload($_GET['week_start'] ?? '');
        if (!$week) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Invalid month']);
            exit;
        }

        if ($action === 'roster') {
            echo json_encode(array_merge([
                'success' => true,
                'kids' => kids_report_roster($link, $week['week_start']),
            ], $week, kids_report_meta()));
            exit;
        }

        if ($action === 'get') {
            $userId = (int) ($_GET['user_id'] ?? 0);
            if ($userId <= 0) {
                http_response_code(400);
                echo json_encode(['success' => false, 'message' => 'user_id is required']);
                exit;
            }
            $eligible = kids_report_is_eligible($link, $userId, $week['week_start']);
            echo json_encode(array_merge([
                'success' => true,
                'user_id' => $userId,
                'eligible' => $eligible,
                'card' => $eligible ? kids_report_get($link, $userId, $week['week_start']) : null,
            ], $week, kids_report_meta()));
            exit;
        }

        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Invalid action']);
        exit;
    }

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        echo json_encode(['success' => false, 'message' => 'Method not allowed']);
        exit;
    }

    $body = json_decode(file_get_contents('php://input'), true);
    if (!is_array($body)) {
        $body = $_POST;
    }

    $action = $body['action'] ?? 'save';
    if ($action !== 'save') {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Invalid action']);
        exit;
    }

    $userId = (int) ($body['user_id'] ?? 0);
    if ($userId <= 0) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'user_id is required']);
        exit;
    }

    $scores = $body['scores'] ?? [];
    if (!is_array($scores)) {
        $scores = [];
    }

    $card = kids_report_save(
        $link,
        $userId,
        (string) ($body['week_start'] ?? ''),
        $scores,
        (string) ($body['notes'] ?? ''),
        (string) ($body['status'] ?? 'draft'),
        (int) ($_SESSION['id'] ?? 0)
    );

    $week = kids_report_week_payload($card['week_start']);
    echo json_encode(array_merge([
        'success' => true,
        'user_id' => $userId,
        'eligible' => true,
        'card' => $card,
    ], $week, kids_report_meta()));
} catch (InvalidArgumentException $e) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
} catch (Throwable $e) {
    error_log('api/kids-report-cards.php: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Could not save report card']);
}
