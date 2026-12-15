<?php
/**
 * Shared helpers for Kids CCT registration.
 */

function cctRegistrationsTableExists($link) {
    if (!($link instanceof mysqli)) {
        return false;
    }

    try {
        $result = mysqli_query($link, "SHOW TABLES LIKE 'cct_registrations'");
        return $result && mysqli_num_rows($result) > 0;
    } catch (mysqli_sql_exception $e) {
        error_log('CCT table existence check failed: ' . $e->getMessage());
        return false;
    }
}

function ensureCctRegistrationsTable($link) {
    if (!($link instanceof mysqli)) {
        return false;
    }

    if (cctRegistrationsTableExists($link)) {
        return true;
    }

    $sql = "CREATE TABLE IF NOT EXISTS cct_registrations (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `user_id` INT NOT NULL,
        `athlete_user_id` INT NOT NULL,
        `rules_accepted` TINYINT(1) NOT NULL DEFAULT 0,
        `fee_acknowledged` TINYINT(1) NOT NULL DEFAULT 0,
        `status` VARCHAR(20) NOT NULL DEFAULT 'pending',
        `language` VARCHAR(5) NOT NULL DEFAULT 'en',
        `admin_notes` TEXT NULL,
        `reviewed_by` INT NULL,
        `reviewed_at` TIMESTAMP NULL,
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        UNIQUE KEY unique_athlete (`athlete_user_id`),
        INDEX idx_status (`status`),
        INDEX idx_user_id (`user_id`),
        INDEX idx_created_at (`created_at`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

    try {
        if (!mysqli_query($link, $sql)) {
            error_log('Failed to ensure cct_registrations table: ' . mysqli_error($link));
            return false;
        }
    } catch (mysqli_sql_exception $e) {
        error_log('Failed to ensure cct_registrations table: ' . $e->getMessage());
        return false;
    }

    return cctRegistrationsTableExists($link);
}

function isYouthMemberType($member_type) {
    $type = strtolower(trim((string) $member_type));
    return in_array($type, ['child', 'girls', 'both', 'kid', 'kids', 'youth'], true);
}

function calculateAgeFromDob($dob) {
    if (empty($dob) || $dob === '0000-00-00') {
        return null;
    }
    try {
        $birth = new DateTime($dob);
        $today = new DateTime('today');
        return (int) $birth->diff($today)->y;
    } catch (Exception $e) {
        return null;
    }
}

function formatCctPersonName($row) {
    $name = trim(($row['first_name'] ?? '') . ' ' . ($row['last_name'] ?? ''));
    return $name !== '' ? $name : 'Unknown';
}

function getEligibleCctAthletes($link, $user_id) {
    $athletes = [];
    $seen = [];
    $user_id = (int) $user_id;

    if (!($link instanceof mysqli) || $user_id < 1) {
        return $athletes;
    }

    $sql = "SELECT id, first_name, last_name, chinese_name, email, phone_number, line_id, belt_color, member_type, dob, parent_id, role
            FROM users
            WHERE parent_id = ?
            ORDER BY first_name, last_name";
    try {
        if ($stmt = mysqli_prepare($link, $sql)) {
            mysqli_stmt_bind_param($stmt, "i", $user_id);
            mysqli_stmt_execute($stmt);
            $result = mysqli_stmt_get_result($stmt);
            if ($result) {
                while ($row = mysqli_fetch_assoc($result)) {
                    $row['age'] = calculateAgeFromDob($row['dob'] ?? null);
                    $row['full_name'] = formatCctPersonName($row);
                    $athletes[] = $row;
                    $seen[(int) $row['id']] = true;
                }
            }
            mysqli_stmt_close($stmt);
        }
    } catch (mysqli_sql_exception $e) {
        error_log('CCT eligible athletes (children) query failed: ' . $e->getMessage());
    }

    $self_sql = "SELECT id, first_name, last_name, chinese_name, email, phone_number, line_id, belt_color, member_type, dob, parent_id, role
                 FROM users WHERE id = ?";
    try {
        if ($stmt = mysqli_prepare($link, $self_sql)) {
            mysqli_stmt_bind_param($stmt, "i", $user_id);
            mysqli_stmt_execute($stmt);
            $result = mysqli_stmt_get_result($stmt);
            $self = $result ? mysqli_fetch_assoc($result) : null;
            mysqli_stmt_close($stmt);

            if ($self && empty($seen[(int) $self['id']]) && isYouthMemberType($self['member_type'] ?? '')) {
                $self['age'] = calculateAgeFromDob($self['dob'] ?? null);
                $self['full_name'] = formatCctPersonName($self);
                $athletes[] = $self;
                $seen[(int) $self['id']] = true;
            }
        }
    } catch (mysqli_sql_exception $e) {
        error_log('CCT eligible athletes (self) query failed: ' . $e->getMessage());
    }

    return $athletes;
}

function getCctRegistrationsForAthletes($link, $athlete_ids) {
    $map = [];
    if (empty($athlete_ids) || !($link instanceof mysqli) || !cctRegistrationsTableExists($link)) {
        return $map;
    }

    $athlete_ids = array_values(array_map('intval', $athlete_ids));
    $placeholders = implode(',', array_fill(0, count($athlete_ids), '?'));
    $types = str_repeat('i', count($athlete_ids));
    $sql = "SELECT * FROM cct_registrations WHERE athlete_user_id IN ($placeholders)";
    try {
        if ($stmt = mysqli_prepare($link, $sql)) {
            mysqli_stmt_bind_param($stmt, $types, ...$athlete_ids);
            mysqli_stmt_execute($stmt);
            $result = mysqli_stmt_get_result($stmt);
            if ($result) {
                while ($row = mysqli_fetch_assoc($result)) {
                    $map[(int) $row['athlete_user_id']] = $row;
                }
            }
            mysqli_stmt_close($stmt);
        }
    } catch (mysqli_sql_exception $e) {
        error_log('CCT registrations lookup failed: ' . $e->getMessage());
    }

    return $map;
}

function getCctStats($link) {
    $stats = [
        'total' => 0,
        'pending' => 0,
        'approved' => 0,
        'waitlisted' => 0,
        'rejected' => 0,
        'removed' => 0,
    ];

    if (!($link instanceof mysqli) || !cctRegistrationsTableExists($link)) {
        return $stats;
    }

    $sql = "SELECT
                COUNT(*) as total,
                SUM(CASE WHEN `status` = 'pending' THEN 1 ELSE 0 END) as pending,
                SUM(CASE WHEN `status` = 'approved' THEN 1 ELSE 0 END) as approved,
                SUM(CASE WHEN `status` = 'waitlisted' THEN 1 ELSE 0 END) as waitlisted,
                SUM(CASE WHEN `status` = 'rejected' THEN 1 ELSE 0 END) as rejected,
                SUM(CASE WHEN `status` = 'removed' THEN 1 ELSE 0 END) as removed
            FROM cct_registrations";
    try {
        $result = mysqli_query($link, $sql);
        if ($result) {
            $row = mysqli_fetch_assoc($result);
            foreach ($stats as $key => $value) {
                $stats[$key] = (int) (($row[$key] ?? 0));
            }
        }
    } catch (mysqli_sql_exception $e) {
        error_log('CCT stats query failed: ' . $e->getMessage());
    }

    return $stats;
}

function cctStatusLabel($status) {
    $labels = [
        'pending' => ['en' => 'Request submitted', 'zh' => '已送出申請'],
        'approved' => ['en' => 'Accepted', 'zh' => '已錄取'],
        'waitlisted' => ['en' => 'Waitlisted', 'zh' => '候補中'],
        'rejected' => ['en' => 'Not accepted', 'zh' => '未錄取'],
        'removed' => ['en' => 'Removed from program', 'zh' => '已移出計畫'],
    ];
    return $labels[$status] ?? ['en' => ucfirst((string) $status), 'zh' => (string) $status];
}
