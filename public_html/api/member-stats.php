<?php
/**
 * API Endpoint: Member Stats
 * Returns belt, age, training duration, and classes this year for a member.
 */

require_once '../db_config.php';
require_once '../includes/user_account_helpers.php';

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

/**
 * Kid competition bracket for the current calendar year.
 * Returns null when birth year is outside Kid 1–6 or member is explicitly non-child.
 */
function member_stats_kid_competition($birthYear, $memberType) {
    if (!$birthYear) return null;

    $type = strtolower(trim((string)($memberType ?? '')));
    $isChild = ($type === '' || $type === 'child' || $type === 'kids'
        || strpos($type, 'child') !== false || strpos($type, 'kid') !== false);
    if (!$isChild) return null;

    $Y = (int)date('Y');
    for ($n = 1; $n <= 6; $n++) {
        $newerYear = $Y - (2 * $n + 2);
        $olderYear = $Y - (2 * $n + 3);
        if ((int)$birthYear === $newerYear) {
            return [
                'category'         => "Kid {$n}",
                'year_in_category' => '1st Year',
                'birth_year'       => (int)$birthYear,
            ];
        }
        if ((int)$birthYear === $olderYear) {
            return [
                'category'         => "Kid {$n}",
                'year_in_category' => '2nd Year',
                'birth_year'       => (int)$birthYear,
            ];
        }
    }
    return null;
}

try {
    if (!$link) throw new Exception('Database connection not available');

    $col_chk = mysqli_query($link,
        "SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE()
           AND TABLE_NAME   = 'bookings'
           AND COLUMN_NAME  = 'added_by_staff'
         LIMIT 1"
    );
    if (!$col_chk || mysqli_num_rows($col_chk) === 0) {
        @mysqli_query($link,
            'ALTER TABLE bookings ADD COLUMN added_by_staff TINYINT(1) NOT NULL DEFAULT 0'
        );
    }

    $user_id = isset($_GET['user_id']) ? (int)$_GET['user_id'] : 0;
    if ($user_id <= 0) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'user_id is required']);
        exit;
    }

    $year = date('Y');

    // Check whether belt_stripes column exists (safe for before the ALTER TABLE is run)
    $has_stripes_col = false;
    $col_check = mysqli_query($link,
        "SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE()
           AND TABLE_NAME   = 'users'
           AND COLUMN_NAME  = 'belt_stripes'
         LIMIT 1"
    );
    if ($col_check && mysqli_num_rows($col_check) > 0) {
        $has_stripes_col = true;
    }

    $stripes_select = $has_stripes_col ? 'COALESCE(u.belt_stripes, 0)' : '0';

    $has_hotness_col = false;
    $hot_check = mysqli_query($link,
        "SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE()
           AND TABLE_NAME   = 'users'
           AND COLUMN_NAME  = 'hotness_level'
         LIMIT 1"
    );
    if ($hot_check && mysqli_num_rows($hot_check) > 0) {
        $has_hotness_col = true;
    } else {
        @mysqli_query($link,
            'ALTER TABLE users ADD COLUMN hotness_level TINYINT UNSIGNED NOT NULL DEFAULT 0'
        );
        $has_hotness_col = true;
    }
    $hotness_select = $has_hotness_col ? 'COALESCE(u.hotness_level, 0)' : '0';

    ensureUserTrainingStartColumn($link);
    $training_start_select = userAccountColumnExists($link, 'training_start_date')
        ? 'u.training_start_date'
        : 'NULL AS training_start_date';

    $sql = "
        SELECT
            u.belt_color,
            {$stripes_select} AS belt_stripes,
            {$hotness_select} AS hotness_level,
            u.nickname,
            u.dob,
            u.member_type,
            u.created_at,
            {$training_start_select},
            COALESCE(y.classes_this_year, 0) AS classes_this_year,
            m.payment_status,
            m.membership_type,
            m.end_date
        FROM users u
        LEFT JOIN active_memberships m ON u.id = m.user_id
        LEFT JOIN (
            SELECT user_id, COUNT(*) AS classes_this_year
            FROM bookings
            WHERE user_id = ? AND YEAR(booking_date) = ?
        ) y ON u.id = y.user_id
        WHERE u.id = ?
        LIMIT 1
    ";

    $member = null;

    if ($stmt = mysqli_prepare($link, $sql)) {
        mysqli_stmt_bind_param($stmt, 'iii', $user_id, $year, $user_id);
        if (mysqli_stmt_execute($stmt)) {
            $result = mysqli_stmt_get_result($stmt);
            $member = mysqli_fetch_assoc($result);
        } else {
            throw new Exception('Query execute failed: ' . mysqli_stmt_error($stmt));
        }
        mysqli_stmt_close($stmt);
    } else {
        throw new Exception('Query prepare failed: ' . mysqli_error($link));
    }

    if (!$member) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Member not found']);
        exit;
    }

    // ── Age ────────────────────────────────────────────────────────────────
    $age = null;
    $birth_year = null;
    if (!empty($member['dob']) && $member['dob'] !== '0000-00-00') {
        $dob  = new DateTime($member['dob']);
        $now  = new DateTime();
        $age  = (int)$dob->diff($now)->y;
        $birth_year = (int)$dob->format('Y');
    }

    // ── Training duration (override date, otherwise sign-up date) ─────────
    $training_duration = memberTrainingDuration(memberTrainingStartYmd($member));
    $training_months = $training_duration
        ? ($training_duration['years'] * 12 + $training_duration['months'])
        : null;
    $training_label = is_array($training_duration) ? $training_duration['label_en'] : null;
    $training_label_zh = is_array($training_duration) ? $training_duration['label_zh'] : null;
    $joined_since = is_array($training_duration) ? $training_duration['since_en'] : null;
    $joined_since_zh = is_array($training_duration) ? $training_duration['since_zh'] : null;

    // ── Membership expiry ─────────────────────────────────────────────────
    $days_until_expiry = null;
    $expiry_label      = null;
    $expiry_status     = 'none'; // none | active | expiring_soon | expired

    if (!empty($member['end_date']) && $member['end_date'] !== '0000-00-00') {
        $expiry      = new DateTime($member['end_date']);
        $now_day     = new DateTime(date('Y-m-d'));
        $diff_expiry = $now_day->diff($expiry);
        $days        = (int)$diff_expiry->days;

        if ($expiry < $now_day) {
            $days_until_expiry = -$days;
            $expiry_label      = 'Expired ' . $days . ' day' . ($days !== 1 ? 's' : '') . ' ago';
            $expiry_status     = 'expired';
        } elseif ($days <= 14) {
            $days_until_expiry = $days;
            $expiry_label      = 'Expires in ' . $days . ' day' . ($days !== 1 ? 's' : '');
            $expiry_status     = 'expiring_soon';
        } else {
            $days_until_expiry = $days;
            $expiry_label      = 'Expires ' . $expiry->format('M j, Y');
            $expiry_status     = 'active';
        }
    }

    // ── Booking behaviour stats (lifetime, regular bookings table) ───────────
    $staff_added_count = 0;
    $no_show_count     = 0;
    if ($stmt_counts = mysqli_prepare($link,
        'SELECT SUM(added_by_staff = 1) AS s, SUM(status = \'no_show\') AS n FROM bookings WHERE user_id = ?'
    )) {
        mysqli_stmt_bind_param($stmt_counts, 'i', $user_id);
        if (mysqli_stmt_execute($stmt_counts)) {
            $row_c = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_counts));
            if ($row_c) {
                $staff_added_count = (int)($row_c['s'] ?? 0);
                $no_show_count     = (int)($row_c['n'] ?? 0);
            }
        }
        mysqli_stmt_close($stmt_counts);
    }

    $nickname = trim((string)($member['nickname'] ?? ''));

    echo json_encode([
        'success'           => true,
        'belt_color'        => $member['belt_color'] ?? 'White',
        'belt_stripes'      => (int)($member['belt_stripes'] ?? 0),
        'hotness_level'     => (int)($member['hotness_level'] ?? 0),
        'nickname'          => $nickname !== '' ? $nickname : null,
        'birthday'          => (!empty($member['dob']) && $member['dob'] !== '0000-00-00')
                                ? (new DateTime($member['dob']))->format('M j')
                                : null,
        'dob'               => (!empty($member['dob']) && $member['dob'] !== '0000-00-00')
                                ? $member['dob']
                                : null,
        'birth_year'        => $birth_year,
        'member_type'       => $member['member_type'] ?? null,
        'kid_competition'   => member_stats_kid_competition($birth_year, $member['member_type'] ?? null),
        'age'               => $age,
        'joined_date'       => $joined_since,
        'joined_date_zh'    => $joined_since_zh,
        'training_months'   => $training_months,
        'training_label'    => $training_label,
        'training_label_zh' => $training_label_zh,
        'training_start'    => is_array($training_duration) ? $training_duration['start'] : null,
        'classes_this_year' => (int)$member['classes_this_year'],
        'year'              => $year,
        'payment_status'    => $member['payment_status'] ?? null,
        'membership_type'   => $member['membership_type'] ?? null,
        'expiry_date'       => $member['end_date'] ?? null,
        'expiry_label'      => $expiry_label,
        'expiry_status'     => $expiry_status,
        'days_until_expiry' => $days_until_expiry,
        'staff_added_count' => $staff_added_count,
        'no_show_count'    => $no_show_count,
    ]);

} catch (Exception $e) {
    error_log("Error in api/member-stats.php: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>
