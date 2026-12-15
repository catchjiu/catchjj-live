<?php

function userAccountMigrationLock($name) {
    $dir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'catchjj_migrations';
    if (!is_dir($dir)) {
        @mkdir($dir, 0777, true);
    }
    return fopen($dir . DIRECTORY_SEPARATOR . $name . '.lock', 'c+');
}

function userAccountColumnExists($link, $column) {
    $column = mysqli_real_escape_string($link, $column);
    $result = mysqli_query($link, "SHOW COLUMNS FROM users LIKE '{$column}'");
    return $result && mysqli_num_rows($result) > 0;
}

function ensureUserUsernameColumn($link) {
    static $checked = false;
    if ($checked) {
        return;
    }
    $checked = true;

    if (userAccountColumnExists($link, 'username')) {
        return;
    }

    $lock = userAccountMigrationLock('users_username');
    if (!$lock || !flock($lock, LOCK_EX)) {
        return;
    }

    try {
        if (!userAccountColumnExists($link, 'username')) {
            @mysqli_query($link, "ALTER TABLE users ADD COLUMN username VARCHAR(100) NULL DEFAULT NULL AFTER email");
        }
        if (userAccountColumnExists($link, 'username')) {
            $idx = mysqli_query($link, "SHOW INDEX FROM users WHERE Key_name = 'idx_users_username'");
            if ($idx && mysqli_num_rows($idx) === 0) {
                @mysqli_query($link, "ALTER TABLE users ADD UNIQUE INDEX idx_users_username (username)");
            }
        }
    } finally {
        flock($lock, LOCK_UN);
        fclose($lock);
    }
}

function ensureUserNonPayingColumn($link) {
    static $checked = false;
    if ($checked) {
        return;
    }
    $checked = true;

    if (userAccountColumnExists($link, 'is_non_paying')) {
        return;
    }

    $lock = userAccountMigrationLock('users_non_paying');
    if (!$lock || !flock($lock, LOCK_EX)) {
        return;
    }

    try {
        if (!userAccountColumnExists($link, 'is_non_paying')) {
            $after = userAccountColumnExists($link, 'username') ? 'username' : 'email';
            @mysqli_query(
                $link,
                "ALTER TABLE users ADD COLUMN is_non_paying TINYINT(1) NOT NULL DEFAULT 0 AFTER {$after}"
            );
        }
    } finally {
        flock($lock, LOCK_UN);
        fclose($lock);
    }
}

function ensureUserCompTeamColumn($link) {
    if (userAccountColumnExists($link, 'comp_team')) {
        return true;
    }

    $ok = mysqli_query(
        $link,
        "ALTER TABLE users ADD COLUMN comp_team TINYINT(1) NOT NULL DEFAULT 0"
    );
    if ($ok || userAccountColumnExists($link, 'comp_team')) {
        return true;
    }

    error_log('ensureUserCompTeamColumn: ' . mysqli_error($link));
    return false;
}

function ensureUserTrainingStartColumn($link) {
    if (userAccountColumnExists($link, 'training_start_date')) {
        return true;
    }

    $ok = mysqli_query(
        $link,
        'ALTER TABLE users ADD COLUMN training_start_date DATE NULL DEFAULT NULL'
    );
    if ($ok || userAccountColumnExists($link, 'training_start_date')) {
        return true;
    }

    error_log('ensureUserTrainingStartColumn: ' . mysqli_error($link));
    return false;
}

function ensureUserAccountColumns($link) {
    ensureUserUsernameColumn($link);
    ensureUserNonPayingColumn($link);
    ensureUserCompTeamColumn($link);
    ensureUserTrainingStartColumn($link);
}

/**
 * Date used for training duration. An override wins; otherwise the sign-up date.
 */
function memberTrainingStartYmd(array $row) {
    $override = trim((string)($row['training_start_date'] ?? ''));
    if ($override !== '' && strncmp($override, '0000-00-00', 10) !== 0) {
        $ts = strtotime(substr($override, 0, 10));
        if ($ts) {
            return date('Y-m-d', $ts);
        }
    }

    $created = trim((string)($row['created_at'] ?? ''));
    if ($created !== '' && strncmp($created, '0000-00-00', 10) !== 0) {
        $ts = strtotime($created);
        if ($ts) {
            return date('Y-m-d', $ts);
        }
    }

    return null;
}

/**
 * Years and months of training from a Y-m-d start date.
 *
 * @return array{start:string,years:int,months:int,label_en:string,label_zh:string,since_en:string,since_zh:string}|null
 */
function memberTrainingDuration($startYmd) {
    $startYmd = trim((string)$startYmd);
    if ($startYmd === '') {
        return null;
    }

    try {
        $start = new DateTime(substr($startYmd, 0, 10));
    } catch (Exception $e) {
        return null;
    }
    $start->setTime(0, 0, 0);
    $today = new DateTime('today');

    if ($start > $today) {
        $years = 0;
        $months = 0;
    } else {
        $diff = $start->diff($today);
        $years = (int)$diff->y;
        $months = (int)$diff->m;
    }

    if ($years < 1 && $months < 1) {
        $en = 'Less than a month';
        $zh = '未滿一個月';
    } elseif ($years < 1) {
        $en = $months . ' month' . ($months === 1 ? '' : 's');
        $zh = $months . ' 個月';
    } else {
        $en = $years . ' year' . ($years === 1 ? '' : 's');
        $zh = $years . ' 年';
        if ($months > 0) {
            $en .= ', ' . $months . ' month' . ($months === 1 ? '' : 's');
            $zh .= ' ' . $months . ' 個月';
        }
    }

    return [
        'start' => $start->format('Y-m-d'),
        'years' => $years,
        'months' => $months,
        'label_en' => $en,
        'label_zh' => $zh,
        'since_en' => $start->format('M Y'),
        'since_zh' => $start->format('Y') . '年' . (int)$start->format('n') . '月',
    ];
}

function userAccountColumnsReady($link) {
    return userAccountColumnExists($link, 'username')
        && userAccountColumnExists($link, 'is_non_paying');
}

/**
 * SQL fragment: only include paying members in financial stats (requires users alias `u`).
 */
function financialStatsPayingUserFilter($usersAlias = 'u') {
    return 'COALESCE(' . $usersAlias . '.is_non_paying, 0) = 0';
}

/**
 * SQL fragment: exclude non-paying members from payment_history aggregates.
 */
function financialStatsPayingPaymentExists($paymentAlias = 'ph', $usersAlias = 'u') {
    return 'EXISTS (SELECT 1 FROM users ' . $usersAlias
        . ' WHERE ' . $usersAlias . '.id = ' . $paymentAlias . '.user_id AND '
        . financialStatsPayingUserFilter($usersAlias) . ')';
}

/**
 * Shared member roster / payment count logic for admin dashboard and member-update.
 */
function sqlMemberRosterRoleFilter($usersAlias = 'u') {
    return $usersAlias . ".role != 'competitor'";
}

/**
 * Join each user to their latest membership row (by end_date).
 */
function sqlCurrentMembershipJoin($usersAlias = 'u', $membershipAlias = 'm') {
    return "LEFT JOIN active_memberships {$membershipAlias} ON {$membershipAlias}.id = (
        SELECT am.id
        FROM active_memberships am
        WHERE am.user_id = {$usersAlias}.id
        ORDER BY am.end_date DESC, am.id DESC
        LIMIT 1
    )";
}

/**
 * Payment status counts aligned with member-update / admin-members.
 *
 * @return array<string, int>
 */
function fetchMemberPaymentCounts($link) {
    $defaults = [
        'total'               => 0,
        'paid'                => 0,
        'pending'             => 0,
        'overdue'             => 0,
        'expired'             => 0,
        'expiring_this_month' => 0,
        'paid_adults'         => 0,
        'paid_children'       => 0,
    ];

    $where = sqlMemberRosterRoleFilter('u');
    $join = sqlCurrentMembershipJoin('u', 'm');

    $sql = "SELECT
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
                         AND m.end_date <= DATE_ADD(CURDATE(), INTERVAL 7 DAY) THEN u.id
                END) AS expiring_this_month,
                COUNT(DISTINCT CASE
                    WHEN m.payment_status = 'paid'
                         AND (m.end_date IS NULL OR m.end_date >= CURDATE())
                         AND LOWER(COALESCE(u.member_type, '')) != 'child' THEN u.id
                END) AS paid_adults,
                COUNT(DISTINCT CASE
                    WHEN m.payment_status = 'paid'
                         AND (m.end_date IS NULL OR m.end_date >= CURDATE())
                         AND LOWER(COALESCE(u.member_type, '')) = 'child' THEN u.id
                END) AS paid_children
            FROM users u
            {$join}
            WHERE {$where}";

    $result = mysqli_query($link, $sql);
    if (!$result) {
        error_log('fetchMemberPaymentCounts failed: ' . mysqli_error($link));
        return $defaults;
    }

    $row = mysqli_fetch_assoc($result);
    mysqli_free_result($result);

    if (!$row) {
        return $defaults;
    }

    foreach ($defaults as $key => $_) {
        $defaults[$key] = (int)($row[$key] ?? 0);
    }

    return $defaults;
}

/**
 * Validate a login username (admin-assigned only).
 *
 * @return string|null Error message, or null if valid.
 */
function validateMemberUsername($username) {
    $username = trim($username);
    if ($username === '') {
        return 'Username is required.';
    }
    if (strlen($username) < 3 || strlen($username) > 50) {
        return 'Username must be between 3 and 50 characters.';
    }
    if (!preg_match('/^[a-zA-Z0-9._-]+$/', $username)) {
        return 'Username may only contain letters, numbers, dots, hyphens, and underscores.';
    }
    return null;
}

/**
 * Look up a user by email or username and verify password.
 *
 * @return array<string, mixed>|null User row on success.
 */
function authenticateUserByIdentifier($link, $identifier, $password) {
    ensureUserAccountColumns($link);

    $identifier = trim($identifier);
    $password = (string) $password;

    if ($identifier === '' || $password === '') {
        return null;
    }

    $sql = "SELECT id, first_name, last_name, email, password_hash, role, member_type, username
            FROM users
            WHERE email = ? OR username = ?
            LIMIT 1";

    $stmt = mysqli_prepare($link, $sql);
    if (!$stmt) {
        return null;
    }

    mysqli_stmt_bind_param($stmt, 'ss', $identifier, $identifier);
    mysqli_stmt_execute($stmt);

    $user = null;
    if (function_exists('mysqli_stmt_get_result')) {
        $result = mysqli_stmt_get_result($stmt);
        $user = $result ? mysqli_fetch_assoc($result) : null;
    } else {
        mysqli_stmt_bind_result($stmt, $id, $first_name, $last_name, $email, $password_hash, $role, $member_type, $username);
        if (mysqli_stmt_fetch($stmt)) {
            $user = [
                'id' => $id,
                'first_name' => $first_name,
                'last_name' => $last_name,
                'email' => $email,
                'password_hash' => $password_hash,
                'role' => $role,
                'member_type' => $member_type,
                'username' => $username,
            ];
        }
    }

    mysqli_stmt_close($stmt);

    if (!$user || empty($user['password_hash']) || !password_verify($password, $user['password_hash'])) {
        return null;
    }

    return $user;
}

/**
 * Check whether username is already taken by another user.
 */
function isUsernameTaken($link, $username, $excludeUserId = null) {
    ensureUserUsernameColumn($link);

    $sql = 'SELECT id FROM users WHERE username = ?';
    $types = 's';
    $params = [$username];

    if ($excludeUserId !== null) {
        $sql .= ' AND id != ?';
        $types .= 'i';
        $params[] = (int) $excludeUserId;
    }

    $sql .= ' LIMIT 1';

    $stmt = mysqli_prepare($link, $sql);
    if (!$stmt) {
        return false;
    }

    mysqli_stmt_bind_param($stmt, $types, ...$params);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_store_result($stmt);
    $taken = mysqli_stmt_num_rows($stmt) > 0;
    mysqli_stmt_close($stmt);

    return $taken;
}

/**
 * Placeholder email when admin creates a username-only account without email.
 */
function generateUsernamePlaceholderEmail($username) {
    $safe = preg_replace('/[^a-zA-Z0-9._-]/', '', $username);
    if ($safe === '') {
        $safe = 'user';
    }
    return strtolower($safe) . '@username.catchjj.local';
}
