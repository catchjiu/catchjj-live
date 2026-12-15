<?php
/**
 * API: Submitted Payments list (same data as admin/submitted_payments.php)
 *
 * GET params:
 *   month    – YYYY-MM (default current month)
 *   status   – pending | completed | failed (optional)
 *   user_id  – filter to one member (optional)
 *   limit    – default 20, max 100
 *   monthly_totals – if 1, return submitted payment totals for last N months
 *   months   – with monthly_totals, number of months (default 6, max 12)
 */

require_once '../db_config.php';
require_once '../includes/payment_notification_helpers.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(200); exit; }
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

try {
    if (!$link) throw new Exception('Database connection not available');

    ensurePaymentAdminViewedColumn($link);

    $month   = trim($_GET['month'] ?? date('Y-m'));
    if (!preg_match('/^\d{4}-\d{2}$/', $month)) {
        $month = date('Y-m');
    }

    $status_filter = trim($_GET['status'] ?? '');
    $user_id       = isset($_GET['user_id']) ? (int)$_GET['user_id'] : 0;
    $limit         = min(100, max(1, (int)($_GET['limit'] ?? 20)));

    $methods      = getSubmittedPaymentMethods();
    $method_place = implode(',', array_fill(0, count($methods), '?'));

    if (!empty($_GET['monthly_totals'])) {
        $months_back = min(12, max(1, (int)($_GET['months'] ?? 6)));
        $month_keys = [];
        $anchor = new DateTime('first day of this month');
        for ($i = $months_back - 1; $i >= 0; $i--) {
            $dt = clone $anchor;
            if ($i > 0) {
                $dt->modify("-{$i} months");
            }
            $month_keys[] = $dt->format('Y-m');
        }

        $start_month = $month_keys[0];
        $end_month = $month_keys[count($month_keys) - 1];
        $start_date = $start_month . '-01';
        $end_date = (new DateTime($end_month . '-01'))->modify('+1 month')->format('Y-m-d');

        $totals_sql = "SELECT DATE_FORMAT(ph.payment_date, '%Y-%m') AS month_key,
                              COALESCE(SUM(ph.payment_amount), 0) AS total_amount
                       FROM payment_history ph
                       INNER JOIN users u ON u.id = ph.user_id
                       WHERE ph.payment_date >= ?
                         AND ph.payment_date < ?
                         AND ph.payment_method IN ($method_place)
                         AND u.role != 'competitor'
                       GROUP BY month_key
                       ORDER BY month_key ASC";

        $totals_params = array_merge([$start_date, $end_date], $methods);
        $totals_types  = 'ss' . str_repeat('s', count($methods));

        $by_month = [];
        $totals_stmt = mysqli_prepare($link, $totals_sql);
        if (!$totals_stmt) {
            throw new Exception('Prepare failed: ' . mysqli_error($link));
        }
        mysqli_stmt_bind_param($totals_stmt, $totals_types, ...$totals_params);
        mysqli_stmt_execute($totals_stmt);
        $totals_result = mysqli_stmt_get_result($totals_stmt);
        while ($row = mysqli_fetch_assoc($totals_result)) {
            $by_month[$row['month_key']] = (float)($row['total_amount'] ?? 0);
        }
        mysqli_stmt_close($totals_stmt);

        $monthly_totals = [];
        foreach ($month_keys as $month_key) {
            $monthly_totals[] = [
                'month'        => $month_key,
                'total_amount' => $by_month[$month_key] ?? 0.0,
            ];
        }

        $growth_sql = "SELECT ph.user_id, DATE(ph.payment_date) AS payment_day
                       FROM payment_history ph
                       INNER JOIN users u ON u.id = ph.user_id
                       WHERE ph.payment_date < ?
                         AND ph.payment_status = 'completed'
                         AND ph.payment_method IN ($method_place)
                         AND u.role != 'competitor'";

        $growth_params = array_merge([$end_date], $methods);
        $growth_types  = 's' . str_repeat('s', count($methods));

        $growth_stmt = mysqli_prepare($link, $growth_sql);
        if (!$growth_stmt) {
            throw new Exception('Prepare failed: ' . mysqli_error($link));
        }
        mysqli_stmt_bind_param($growth_stmt, $growth_types, ...$growth_params);
        mysqli_stmt_execute($growth_stmt);
        $growth_result = mysqli_stmt_get_result($growth_stmt);

        $payments_by_user = [];
        while ($row = mysqli_fetch_assoc($growth_result)) {
            $uid = (int)$row['user_id'];
            $day = $row['payment_day'];
            if (!isset($payments_by_user[$uid])) {
                $payments_by_user[$uid] = [];
            }
            $payments_by_user[$uid][] = $day;
        }
        mysqli_stmt_close($growth_stmt);

        $monthly_growth = [];
        foreach ($month_keys as $month_key) {
            $month_start = $month_key . '-01';
            $month_end = (new DateTime($month_key . '-01'))->modify('last day of this month')->format('Y-m-d');
            $new_paid = 0;
            $total_paid = 0;

            foreach ($payments_by_user as $days) {
                $paid_in_month = false;
                $paid_by_end = false;
                foreach ($days as $day) {
                    if ($day >= $month_start && $day <= $month_end) {
                        $paid_in_month = true;
                    }
                    if ($day <= $month_end) {
                        $paid_by_end = true;
                    }
                }
                if ($paid_in_month) {
                    $new_paid++;
                }
                if ($paid_by_end) {
                    $total_paid++;
                }
            }

            $monthly_growth[] = [
                'month'      => $month_key,
                'new_paid'   => $new_paid,
                'total_paid' => $total_paid,
            ];
        }

        echo json_encode([
            'success'        => true,
            'monthly_totals' => $monthly_totals,
            'monthly_growth' => $monthly_growth,
        ]);
        exit;
    }

    $sql = "SELECT
                ph.id,
                ph.user_id,
                ph.payment_method,
                ph.payment_amount,
                ph.payment_date,
                ph.payment_status,
                ph.notes,
                ph.admin_viewed_at,
                ph.created_at,
                ph.confirmed_membership_type,
                ph.confirmed_end_date,
                u.first_name,
                u.last_name,
                u.email,
                u.old_card,
                u.member_type,
                am.membership_type,
                am.start_date,
                am.end_date,
                am.id AS membership_id
            FROM payment_history ph
            INNER JOIN users u ON u.id = ph.user_id
            LEFT JOIN active_memberships am ON am.user_id = u.id AND am.end_date >= CURDATE()
            WHERE DATE_FORMAT(ph.payment_date, '%Y-%m') = ?
              AND ph.payment_method IN ($method_place)
              AND u.role != 'competitor'";

    $params = array_merge([$month], $methods);
    $types  = 's' . str_repeat('s', count($methods));

    if ($user_id > 0) {
        $sql     .= ' AND ph.user_id = ?';
        $params[] = $user_id;
        $types   .= 'i';
    }

    if ($status_filter !== '' && in_array($status_filter, ['pending', 'completed', 'failed'], true)) {
        $sql     .= ' AND ph.payment_status = ?';
        $params[] = $status_filter;
        $types   .= 's';
    }

    $sql .= " GROUP BY ph.id ORDER BY ph.payment_date DESC, ph.id DESC LIMIT {$limit}";

    $stmt = mysqli_prepare($link, $sql);
    if (!$stmt) throw new Exception('Prepare failed: ' . mysqli_error($link));
    mysqli_stmt_bind_param($stmt, $types, ...$params);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    $submissions = [];
    $counts = ['total' => 0, 'pending' => 0, 'completed' => 0, 'pending_amount' => 0];

    while ($row = mysqli_fetch_assoc($result)) {
        $row['full_name'] = trim(($row['first_name'] ?? '') . ' ' . ($row['last_name'] ?? ''));
        $parsed = parseSubmittedPaymentNotes($row['notes'] ?? '');
        $row['requested_plan'] = trim((string)($row['confirmed_membership_type'] ?? ''));
        if ($row['requested_plan'] === '') {
            $row['requested_plan'] = trim((string)($row['membership_type'] ?? ''));
        }
        $row['payment_from'] = $parsed['payment_from'] ?: (($row['start_date'] ?? '') !== '' ? substr((string)$row['start_date'], 0, 10) : null);
        $row['valid_until'] = trim((string)($row['confirmed_end_date'] ?? ''));
        if ($row['valid_until'] === '') {
            $row['valid_until'] = $parsed['valid_until'] ?: null;
        }
        $row['plan_id'] = $parsed['plan_id'] ?: null;
        $row['last_five'] = $parsed['last_five'] ?: null;
        $amount = (float)($row['payment_amount'] ?? 0);
        $counts['total']++;
        if (($row['payment_status'] ?? '') === 'pending') {
            $counts['pending']++;
            $counts['pending_amount'] += $amount;
        } elseif (($row['payment_status'] ?? '') === 'completed') {
            $counts['completed']++;
        }
        $submissions[] = $row;
    }
    mysqli_stmt_close($stmt);

    // Month-wide counts (ignores status filter, respects user_id if set)
    $totals_sql = "SELECT
            COUNT(*) AS total,
            SUM(CASE WHEN ph.payment_status = 'pending' THEN 1 ELSE 0 END) AS pending,
            SUM(CASE WHEN ph.payment_status = 'completed' THEN 1 ELSE 0 END) AS completed,
            COALESCE(SUM(ph.payment_amount), 0) AS total_amount,
            SUM(CASE WHEN ph.payment_status = 'pending' THEN ph.payment_amount ELSE 0 END) AS pending_amount,
            SUM(CASE WHEN ph.payment_status = 'completed' THEN ph.payment_amount ELSE 0 END) AS confirmed_amount
        FROM payment_history ph
        INNER JOIN users u ON u.id = ph.user_id
        WHERE DATE_FORMAT(ph.payment_date, '%Y-%m') = ?
          AND ph.payment_method IN ($method_place)
          AND u.role != 'competitor'";
    $totals_params = array_merge([$month], $methods);
    $totals_types  = 's' . str_repeat('s', count($methods));
    if ($user_id > 0) {
        $totals_sql     .= ' AND ph.user_id = ?';
        $totals_params[] = $user_id;
        $totals_types   .= 'i';
    }

    $month_counts = ['total' => 0, 'pending' => 0, 'completed' => 0, 'total_amount' => 0, 'pending_amount' => 0, 'confirmed_amount' => 0];
    $totals_stmt = mysqli_prepare($link, $totals_sql);
    if ($totals_stmt) {
        mysqli_stmt_bind_param($totals_stmt, $totals_types, ...$totals_params);
        mysqli_stmt_execute($totals_stmt);
        $totals_row = mysqli_fetch_assoc(mysqli_stmt_get_result($totals_stmt));
        if ($totals_row) {
            $month_counts = [
                'total'            => (int)($totals_row['total'] ?? 0),
                'pending'          => (int)($totals_row['pending'] ?? 0),
                'completed'        => (int)($totals_row['completed'] ?? 0),
                'total_amount'     => (float)($totals_row['total_amount'] ?? 0),
                'pending_amount'   => (float)($totals_row['pending_amount'] ?? 0),
                'confirmed_amount' => (float)($totals_row['confirmed_amount'] ?? 0),
            ];
        }
        mysqli_stmt_close($totals_stmt);
    }

    $plans = [];
    $pr = mysqli_query($link,
        "SELECT id, plan_name, category, duration_days, price, class_pass
         FROM membership_plans
         ORDER BY category ASC, price ASC, plan_name ASC"
    );
    if ($pr) {
        while ($row = mysqli_fetch_assoc($pr)) {
            $plans[] = $row;
        }
    }

    echo json_encode([
        'success'     => true,
        'month'       => $month,
        'submissions' => $submissions,
        'counts'      => $counts,
        'month_counts'=> $month_counts,
        'plans'       => $plans,
    ]);

} catch (Exception $e) {
    error_log('submitted-payments.php: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
