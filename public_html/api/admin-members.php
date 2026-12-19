<?php
/**
 * API: Admin Member List with Payment Data
 *
 * GET params:
 *   q         – name/email/nickname search
 *   filter    – all | adult | child | student | paid | pending | overdue | expired | expiring
 *   user_id   – single member lookup
 *   limit     – default 200, max 5000
 */

require_once '../db_config.php';
require_once '../includes/user_account_helpers.php';
require_once '../includes/kids_billing_helpers.php';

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

    $q       = trim($_GET['q'] ?? '');
    $filter  = trim($_GET['filter'] ?? 'all');
    $user_id = isset($_GET['user_id']) ? (int)$_GET['user_id'] : 0;
    $limit   = min(5000, max(1, (int)($_GET['limit'] ?? 200)));

    $baseUrl = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http')
        . '://' . $_SERVER['HTTP_HOST'];

    ensureKidsBillingPlans($link);
    $siblingIds = kidsBillingSiblingUserIds($link);

    $plans = [];
    $pr = mysqli_query($link,
        "SELECT id, plan_name, plan_name_zh, category, duration_days, price, class_pass, description, description_zh
         FROM membership_plans
         ORDER BY category ASC, price ASC, plan_name ASC"
    );
    if ($pr) {
        while ($row = mysqli_fetch_assoc($pr)) $plans[] = $row;
    }

    $academies = [];
    $ar = mysqli_query($link, "SELECT id, name FROM academies WHERE is_active = 1 ORDER BY name");
    if ($ar) {
        while ($row = mysqli_fetch_assoc($ar)) $academies[] = $row;
    }

    $where  = ['1=1'];
    $params = [];
    $types  = '';

    if ($user_id > 0) {
        $where[] = 'u.id = ?';
        $params[] = $user_id;
        $types   .= 'i';
    }

    $where[] = "u.role != 'competitor'";

    if ($user_id <= 0) {
        if (in_array($filter, ['adult', 'child', 'student'], true)) {
            $where[] = 'u.member_type = ?';
            $params[] = $filter;
            $types   .= 's';
        }

        if (in_array($filter, ['paid', 'pending', 'overdue', 'expired', 'expiring'], true)) {
            if ($filter === 'expired') {
                $where[] = "(m.payment_status = 'paid' AND m.end_date < CURDATE())";
            } elseif ($filter === 'expiring') {
                $where[] = "(m.payment_status = 'paid' AND m.end_date >= CURDATE() AND m.end_date <= DATE_ADD(CURDATE(), INTERVAL 7 DAY))";
            } elseif ($filter === 'paid') {
                $where[] = "(m.payment_status = 'paid' AND (m.end_date IS NULL OR m.end_date >= CURDATE()))";
            } else {
                $where[] = "(m.payment_status = ? OR (m.payment_status IS NULL AND ? = 'pending'))";
                $params[] = $filter;
                $params[] = $filter;
                $types   .= 'ss';
            }
        }

        if ($q !== '') {
            $like = '%' . $q . '%';
            $where[] = "(u.first_name LIKE ? OR u.last_name LIKE ? OR u.email LIKE ? OR CONCAT(u.first_name,' ',u.last_name) LIKE ? OR u.nickname LIKE ?)";
            array_push($params, $like, $like, $like, $like, $like);
            $types .= 'sssss';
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

    if (userAccountColumnExists($link, 'belt_stripes')) {
        $stripesSql = 'COALESCE(u.belt_stripes, 0) AS stripes';
    } elseif (userAccountColumnExists($link, 'stripes')) {
        $stripesSql = 'COALESCE(u.stripes, 0) AS stripes';
    } else {
        $stripesSql = '0 AS stripes';
    }

    if (!userAccountColumnExists($link, 'hotness_level')) {
        @mysqli_query($link,
            'ALTER TABLE users ADD COLUMN hotness_level TINYINT UNSIGNED NOT NULL DEFAULT 0'
        );
    }
    $hotnessSql = userAccountColumnExists($link, 'hotness_level')
        ? 'COALESCE(u.hotness_level, 0) AS hotness_level'
        : '0 AS hotness_level';

    $isNonPayingSql = userAccountColumnExists($link, 'is_non_paying')
        ? 'COALESCE(u.is_non_paying, 0) AS is_non_paying'
        : '0 AS is_non_paying';

    $compTeamSql = userAccountColumnExists($link, 'comp_team')
        ? 'COALESCE(u.comp_team, 0) AS comp_team'
        : '0 AS comp_team';

    $welcomeSql = userAccountColumnExists($link, 'welcome_email_sent_at')
        ? 'u.welcome_email_sent_at'
        : 'NULL AS welcome_email_sent_at';
    $defLangSql = userAccountColumnExists($link, 'default_language')
        ? 'u.default_language'
        : "'zh' AS default_language";
    $chineseNameSql = userAccountColumnExists($link, 'chinese_name')
        ? 'u.chinese_name'
        : 'NULL AS chinese_name';

    $usernameSql = userAccountColumnExists($link, 'username')
        ? 'u.username'
        : 'NULL AS username';

    $trainingStartSql = userAccountColumnExists($link, 'training_start_date')
        ? 'u.training_start_date'
        : 'NULL AS training_start_date';

    $membershipJoin = sqlCurrentMembershipJoin('u', 'm');
    $memberSelectSql = "
        SELECT
            u.id,
            u.first_name,
            u.last_name,
            u.email,
            u.phone_number,
            u.profile_picture_url,
            u.belt_color,
            {$stripesSql},
            {$hotnessSql},
            u.member_type,
            u.role,
            u.dob,
            u.created_at,
            {$trainingStartSql},
            {$isNonPayingSql},
            {$compTeamSql},
            {$usernameSql},
            u.old_card,
            u.line_id,
            u.nickname,
            {$welcomeSql},
            {$defLangSql},
            {$chineseNameSql},
            u.address,
            u.academy_id,
            a.name AS academy_name,
            m.id AS membership_id,
            m.membership_type,
            m.payment_status,
            m.payment_amount,
            m.last_payment_date,
            m.payment_due_date,
            m.start_date AS membership_start,
            m.end_date AS membership_end,
            m.class_credits,
            m.is_frozen,
            m.freeze_start_date,
            m.freeze_end_date,
            m.freeze_reason,
            COALESCE(att.classes_attended, 0) AS classes_attended
        FROM users u
        LEFT JOIN academies a ON u.academy_id = a.id
        {$membershipJoin}
        LEFT JOIN (
            SELECT user_id, COUNT(*) AS classes_attended
            FROM bookings
            WHERE attended = 1
            GROUP BY user_id
        ) att ON att.user_id = u.id
        WHERE " . implode(' AND ', $where) . "
        ORDER BY {$orderBy}
        LIMIT {$limit}
    ";

    $stmt = mysqli_prepare($link, $memberSelectSql);
    if (!$stmt) {
        error_log('admin-members.php prepare (current join): ' . mysqli_error($link));
        $membershipJoin = "LEFT JOIN active_memberships m ON u.id = m.user_id";
        $memberSelectSql = "
        SELECT
            u.id,
            u.first_name,
            u.last_name,
            u.email,
            u.phone_number,
            u.profile_picture_url,
            u.belt_color,
            {$stripesSql},
            {$hotnessSql},
            u.member_type,
            u.role,
            u.dob,
            u.created_at,
            {$trainingStartSql},
            {$isNonPayingSql},
            {$compTeamSql},
            {$usernameSql},
            u.old_card,
            u.line_id,
            u.nickname,
            {$welcomeSql},
            {$defLangSql},
            {$chineseNameSql},
            u.address,
            u.academy_id,
            a.name AS academy_name,
            m.id AS membership_id,
            m.membership_type,
            m.payment_status,
            m.payment_amount,
            m.last_payment_date,
            m.payment_due_date,
            m.start_date AS membership_start,
            m.end_date AS membership_end,
            m.class_credits,
            m.is_frozen,
            m.freeze_start_date,
            m.freeze_end_date,
            m.freeze_reason,
            COALESCE(att.classes_attended, 0) AS classes_attended
        FROM users u
        LEFT JOIN academies a ON u.academy_id = a.id
        {$membershipJoin}
        LEFT JOIN (
            SELECT user_id, COUNT(*) AS classes_attended
            FROM bookings
            WHERE attended = 1
            GROUP BY user_id
        ) att ON att.user_id = u.id
        WHERE " . implode(' AND ', $where) . "
        ORDER BY {$orderBy}
        LIMIT {$limit}
    ";
        $stmt = mysqli_prepare($link, $memberSelectSql);
    }
    if (!$stmt) throw new Exception('Prepare failed: ' . mysqli_error($link));
    if (!empty($params)) {
        mysqli_stmt_bind_param($stmt, $types, ...$params);
    }
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    if ($result === false) {
        throw new Exception('Query failed: ' . mysqli_stmt_error($stmt));
    }

    $members = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $pic = $row['profile_picture_url'];
        if (!empty($pic)) {
            if (strpos($pic, 'http') !== 0) {
                $pic = $baseUrl . '/' . ltrim($pic, '/');
            }
        } else {
            $i1 = function_exists('mb_substr') ? mb_substr($row['first_name'] ?? '', 0, 1) : substr($row['first_name'] ?? '', 0, 1);
            $i2 = function_exists('mb_substr') ? mb_substr($row['last_name'] ?? '', 0, 1) : substr($row['last_name'] ?? '', 0, 1);
            $raw = $i1 . $i2;
            $initials = urlencode(function_exists('mb_strtoupper') ? mb_strtoupper($raw) : strtoupper($raw));
            $pic = "https://placehold.co/80x80/1a1a2e/6b6b8a?text={$initials}";
        }
        $row['profile_picture_url'] = $pic;
        $row['full_name'] = trim($row['first_name'] . ' ' . $row['last_name']);
        $row['classes_attended'] = (int)($row['classes_attended'] ?? 0);
        $row['is_sibling'] = !empty($siblingIds[(int) $row['id']]) ? 1 : 0;
        $members[] = $row;
    }
    mysqli_stmt_close($stmt);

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

    $counts = function_exists('fetchMemberPaymentCounts')
        ? fetchMemberPaymentCounts($link)
        : ['total' => count($members), 'paid' => 0, 'pending' => 0, 'overdue' => 0, 'expired' => 0, 'expiring_this_month' => 0];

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
