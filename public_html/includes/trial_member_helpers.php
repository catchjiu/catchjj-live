<?php

function ensureTrialMemberAdminViewedColumn($link) {
    static $checked = false;
    if ($checked) {
        return;
    }
    $checked = true;

    $table_check = mysqli_query($link, "SHOW TABLES LIKE 'trial_members'");
    if (!$table_check || mysqli_num_rows($table_check) === 0) {
        return;
    }

    $result = mysqli_query($link, "SHOW COLUMNS FROM trial_members LIKE 'admin_viewed_at'");
    if ($result && mysqli_num_rows($result) === 0) {
        mysqli_query($link, "ALTER TABLE trial_members ADD COLUMN admin_viewed_at DATETIME NULL DEFAULT NULL");
        mysqli_query(
            $link,
            "UPDATE trial_members SET admin_viewed_at = COALESCE(updated_at, created_at, NOW()) WHERE admin_viewed_at IS NULL"
        );
    }
}

function getUnviewedTrialMemberCount($link) {
    ensureTrialMemberAdminViewedColumn($link);

    $result = mysqli_query($link, "SELECT COUNT(*) AS cnt FROM trial_members WHERE admin_viewed_at IS NULL");
    if (!$result) {
        return 0;
    }

    $row = mysqli_fetch_assoc($result);
    mysqli_free_result($result);

    return (int)($row['cnt'] ?? 0);
}

function getRecentUnviewedTrialMembers($link, $limit = 5) {
    ensureTrialMemberAdminViewedColumn($link);

    $limit = max(1, min(20, (int)$limit));
    $sql = "SELECT id, first_name, last_name, email, phone_number, source, referrer_name, member_type, status, created_at
            FROM trial_members
            WHERE admin_viewed_at IS NULL
            ORDER BY created_at DESC
            LIMIT ?";

    $stmt = mysqli_prepare($link, $sql);
    if (!$stmt) {
        return [];
    }

    mysqli_stmt_bind_param($stmt, 'i', $limit);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $rows = mysqli_fetch_all($result, MYSQLI_ASSOC);
    mysqli_stmt_close($stmt);

    return $rows;
}

function markTrialMemberViewed($link, $trial_member_id) {
    ensureTrialMemberAdminViewedColumn($link);

    $trial_member_id = (int)$trial_member_id;
    if ($trial_member_id <= 0) {
        return false;
    }

    $sql = "UPDATE trial_members SET admin_viewed_at = NOW() WHERE id = ? AND admin_viewed_at IS NULL";
    $stmt = mysqli_prepare($link, $sql);
    if (!$stmt) {
        return false;
    }

    mysqli_stmt_bind_param($stmt, 'i', $trial_member_id);
    $ok = mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);

    return $ok;
}

function isTrialMemberUnviewed(array $member) {
    return empty($member['admin_viewed_at']);
}
