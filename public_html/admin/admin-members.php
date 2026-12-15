<?php
/**
 * API: Admin Member List with Payment Data
 * Supports search, filter by role/type/payment status, and single-member lookup.
 *
 * GET params:
 *   q             – name/email search
 *   filter        – all | adult | child | student | paid | pending | overdue | expired | expiring
 *   user_id       – single member lookup
 *   limit         – default 200
 */

require_once '../db_config.php';
require_once '../includes/user_account_helpers.php';

ensureUserAccountColumns($link);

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

    $q          = trim($_GET['q']      ?? '');
    $filter     = trim($_GET['filter'] ?? 'all');
    $user_id    = isset($_GET['user_id']) ? (int)$_GET['user_id'] : 0;
    $limit      = min(5000, max(1, (int)($_GET['limit'] ?? 200)));

    $baseUrl = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http')
        . '://' . $_SERVER['HTTP_HOST'];

    // ── Plans lookup (for payment modal dropdown) ──────────────────────────
    $plans = [];
    $pr = mysqli_query($link,
        "SELECT id, plan_name, category, duration_days, price, class_pass
         FROM membership_plans
         ORDER BY category ASC, price ASC, plan_name ASC"
    );
    if ($pr) {
        while ($row = mysqli_fetch_assoc($pr)) $plans[] = $row;
    }

    // ── Academies ──────────────────────────────────────────────────────────
    $academies = [];
    $ar = mysqli_query($link, "SELECT id, name FROM academies WHERE is_active = 1 ORDER BY name");
    if ($ar) {
        while ($row = mysqli_fetch_assoc($ar)) $academies[] = $row;
    }

    // ── Main member query ──────────────────────────────────────────────────
    $where  = ['1=1'];
    $params = [];
    $types  = '';

    // Single-member mode
    if ($user_id > 0) {
        $where[] = 'u.id = ?';
        $params[] = $user_id;
        $types   .= 'i';
    }

    // Never include competitor-role accounts in this app
    $where[] = "u.role != 'competitor'";
    $where[] = activeMemberAccountFilter('u', $link);

    if ($user_id <= 0) {
        if (in_array($filter, ['adult','child','student'], true)) {
            $where[] = "u.member_type = ?";
            $params[] = $filter;
            $types   .= 's';
        }

        // Payment status filters – applied after join
        if (in_array($filter, ['paid','pending','overdue','expired','expiring'], true)) {
            if ($filter === 'expired') {
                $where[] = "(m.payment_status = 'paid' AND m.end_date < CURDATE())";
            } elseif ($filter === 'expiring') {
                $where[] = "(m.payment_status = 'paid' AND m.end_date >= CURDATE() AND m.end_date <= LAST_DAY(CURDATE()))";
            } elseif ($filter === 'paid') {
                $where[] = "(m.payment_status = 'paid' AND (m.end_date IS NULL OR m.end_date >= CURDATE()))";
            } else {
                $where[] = "(m.payment_status = ? OR (m.payment_status IS NULL AND ? = 'pending'))";
                $params[] = $filter;
                $params[] = $filter;
                $types   .= 'ss';
            }
        }

        // Search
        if ($q !== '') {
            $like     = '%' . $q . '%';
            $where[]  = "(u.first_name LIKE ? OR u.last_name LIKE ? OR u.email LIKE ? OR CONCAT(u.first_name,' ',u.last_name) LIKE ?)";
            $params[] = $like; $params[] = $like; $params[] = $like; $params[] = $like;
            $types   .= 'ssss';
        }
    }

    if ($user_id <= 0) {
        if ($filter === 'pending') {
            $orderBy = 'u.created_at DESC, u.last_name ASC, u.first_name ASC';
        } elseif ($filter === 'expired') {
            $orderBy = 'm.end_date DESC, u.last_name ASC, u.first_name ASC';
        } elseif ($filter === 'expiring') {
            $orderBy = 'm.end_date ASC, u.last_name ASC, u.first_name ASC';
        } elseif ($filter === 'overdue') {
            $orderBy = 'COALESCE(m.end_date, m.payment_due_date) DESC, u.last_name ASC, u.first_name ASC';
        } else {
            $orderBy = 'u.last_name ASC, u.first_name ASC';
        }
    } else {
        $orderBy = 'u.last_name ASC, u.first_name ASC';
    }

    $hasAccountStatus = userAccountColumnExists($link, 'account_status');

    $sql = "
        SELECT
            u.id,
            u.first_name,
            u.last_name,
            u.email,
            u.phone_number,
            u.profile_picture_url,
            u.belt_color,
            u.stripes,
            u.member_type,
            u.role,
            u.dob,
            u.created_at,
            " . ($hasAccountStatus ? "u.account_status," : "'active' AS account_status,") . "
            u.is_non_paying,
            u.username,
            u.old_card,
            u.line_id,
            u.nickname,
            u.address,
            u.academy_id,
            a.name AS academy_name,
            m.id           AS membership_id,
            m.membership_type,
            m.payment_status,
            m.payment_amount,
            m.last_payment_date,
            m.payment_due_date,
            m.start_date   AS membership_start,
            m.end_date     AS membership_end,
            m.class_credits,
            m.is_frozen,
            m.freeze_start_date,
            m.freeze_end_date,
            m.freeze_reason
        FROM users u
        LEFT JOIN academies a ON u.academy_id = a.id
        LEFT JOIN active_memberships m ON u.id = m.user_id
        WHERE " . implode(' AND ', $where) . "
        ORDER BY {$orderBy}
        LIMIT {$limit}
    ";

    $stmt = mysqli_prepare($link, $sql);
    if (!$stmt) throw new Exception('Prepare failed: ' . mysqli_error($link));
    if (!empty($params)) {
        mysqli_stmt_bind_param($stmt, $types, ...$params);
    }
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    $members = [];
    while ($row = mysqli_fetch_assoc($result)) {
        // Resolve avatar URL
        $pic = $row['profile_picture_url'];
        if (!empty($pic)) {
            if (strpos($pic, 'http') !== 0) {
                $pic = $baseUrl . '/' . ltrim($pic, '/');
            }
        } else {
            $i1 = function_exists('mb_substr') ? mb_substr($row['first_name'] ?? '', 0, 1) : substr($row['first_name'] ?? '', 0, 1);
            $i2 = function_exists('mb_substr') ? mb_substr($row['last_name'] ?? '', 0, 1) : substr($row['last_name'] ?? '', 0, 1);
            $raw  = $i1 . $i2;
            $initials = urlencode(function_exists('mb_strtoupper') ? mb_strtoupper($raw) : strtoupper($raw));
            $pic = "https://placehold.co/80x80/1a1a2e/6b6b8a?text={$initials}";
        }
        $row['profile_picture_url'] = $pic;
        $row['full_name'] = trim($row['first_name'] . ' ' . $row['last_name']);
        $members[] = $row;
    }
    mysqli_stmt_close($stmt);

    // Payment history for single-member mode
    $payment_history = [];
    if ($user_id > 0) {
        $ph = mysqli_prepare($link,
            "SELECT ph.id, ph.payment_amount, ph.payment_method, ph.payment_date, ph.notes,
                    m.membership_type, m.start_date, m.end_date, m.class_credits
             FROM payment_history ph
             LEFT JOIN active_memberships m ON ph.membership_id = m.id
             WHERE ph.user_id = ?
             ORDER BY ph.payment_date DESC, ph.id DESC
             LIMIT 20"
        );
        if ($ph) {
            mysqli_stmt_bind_param($ph, 'i', $user_id);
            mysqli_stmt_execute($ph);
            $phr = mysqli_stmt_get_result($ph);
            while ($row = mysqli_fetch_assoc($phr)) $payment_history[] = $row;
            mysqli_stmt_close($ph);
        }
    }

    // Summary counts (roster health dashboard)
    $counts = [
        'total'               => 0,
        'paid'                => 0,
        'pending'             => 0,
        'overdue'             => 0,
        'expired'             => 0,
        'expiring_this_month' => 0,
    ];
    $cr = mysqli_query($link,
        "SELECT
             COUNT(DISTINCT u.id) AS total,
             COUNT(DISTINCT CASE
                 WHEN m.payment_status = 'paid' AND (m.end_date IS NULL OR m.end_date >= CURDATE()) THEN u.id
             END) AS paid,
             COUNT(DISTINCT CASE
                 WHEN m.payment_status = 'pending' OR m.payment_status IS NULL THEN u.id
             END) AS pending,
             COUNT(DISTINCT CASE
                 WHEN m.payment_status = 'overdue' THEN u.id
             END) AS overdue,
             COUNT(DISTINCT CASE
                 WHEN m.payment_status = 'paid' AND m.end_date < CURDATE() THEN u.id
             END) AS expired,
             COUNT(DISTINCT CASE
                 WHEN m.payment_status = 'paid'
                      AND m.end_date >= CURDATE()
                      AND m.end_date <= LAST_DAY(CURDATE()) THEN u.id
             END) AS expiring_this_month
         FROM users u
         LEFT JOIN active_memberships m ON u.id = m.user_id
         WHERE u.role != 'competitor' AND " . activeMemberAccountFilter('u', $link) . "
    );
    if ($cr && $row = mysqli_fetch_assoc($cr)) {
        foreach ($counts as $key => $_) {
            $counts[$key] = (int)($row[$key] ?? 0);
        }
    }

    echo json_encode([
        'success'         => true,
        'members'         => $members,
        'payment_history' => $payment_history,
        'counts'          => $counts,
        'plans'           => $plans,
        'academies'       => $academies,
    ]);

} catch (Exception $e) {
    error_log('admin-members.php: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
