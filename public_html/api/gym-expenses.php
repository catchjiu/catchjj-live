<?php
/**
 * API: Gym expenses (one-time + recurring)
 *
 * GET:
 *   month            – YYYY-MM (default current) — list for month
 *   monthly_totals   – if 1, return totals for last N months
 *   category_totals  – if 1, return category breakdown for last N months
 *   months           – with monthly/category totals (default 6, max 24)
 *   id               – fetch single expense
 *
 * POST (JSON):
 *   action – create | update | delete
 */

require_once __DIR__ . '/../db_config.php';
require_once __DIR__ . '/../session_manager.php';
require_once __DIR__ . '/../includes/gym_expense_helpers.php';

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

try {
    if (!$link) {
        throw new Exception('Database connection not available');
    }

    ensureGymExpensesTable($link);

    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        if (!empty($_GET['id'])) {
            $expense = gymExpenseGetById($link, (int)$_GET['id']);
            if (!$expense) {
                http_response_code(404);
                echo json_encode(['success' => false, 'message' => 'Expense not found']);
                exit;
            }
            echo json_encode(['success' => true, 'expense' => $expense]);
            exit;
        }

        if (!empty($_GET['monthly_totals']) || !empty($_GET['category_totals'])) {
            $months = min(24, max(1, (int)($_GET['months'] ?? 6)));
            $endYm = trim($_GET['month'] ?? date('Y-m'));
            if (!preg_match('/^\d{4}-\d{2}$/', $endYm)) {
                $endYm = date('Y-m');
            }

            $payload = ['success' => true];

            if (!empty($_GET['monthly_totals'])) {
                $payload['monthly_totals'] = gymExpenseMonthlyTotals($link, $months, $endYm);
            }
            if (!empty($_GET['category_totals'])) {
                $categoryData = gymExpenseCategoryTotals($link, $months, $endYm);
                $payload['category_totals'] = $categoryData['categories'];
                $payload['category_total'] = $categoryData['total'];
            }

            echo json_encode($payload);
            exit;
        }

        $month = trim($_GET['month'] ?? date('Y-m'));
        if (!preg_match('/^\d{4}-\d{2}$/', $month)) {
            $month = date('Y-m');
        }

        $data = gymExpenseListForMonth($link, $month);
        echo json_encode([
            'success'   => true,
            'month'     => $data['month'],
            'total'     => $data['total'],
            'one_time'  => $data['one_time'],
            'recurring' => $data['recurring'],
            'expenses'  => array_merge($data['recurring'], $data['one_time']),
            'categories'=> gymExpenseCategories(),
        ]);
        exit;
    }

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        echo json_encode(['success' => false, 'message' => 'Method not allowed']);
        exit;
    }

    $input = json_decode(file_get_contents('php://input'), true);
    if (!is_array($input)) {
        $input = $_POST;
    }

    $action = trim((string)($input['action'] ?? ''));
    $userId = (int)($_SESSION['id'] ?? 0);

    if ($action === 'create') {
        $id = gymExpenseCreate($link, $input, $userId ?: null);
        $expense = gymExpenseGetById($link, $id);
        echo json_encode([
            'success' => true,
            'message' => 'Expense created',
            'expense' => $expense,
        ]);
        exit;
    }

    if ($action === 'update') {
        $id = (int)($input['id'] ?? 0);
        gymExpenseUpdate($link, $id, $input);
        $expense = gymExpenseGetById($link, $id);
        echo json_encode([
            'success' => true,
            'message' => 'Expense updated',
            'expense' => $expense,
        ]);
        exit;
    }

    if ($action === 'delete') {
        $id = (int)($input['id'] ?? 0);
        gymExpenseDelete($link, $id);
        echo json_encode([
            'success' => true,
            'message' => 'Expense deleted',
        ]);
        exit;
    }

    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid action']);
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
