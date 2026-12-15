<?php

if (!function_exists('is_member_like_role')) {
    require_once __DIR__ . '/role_helpers.php';
}

function ensurePopupAnnouncementTables($link) {
    static $checked = false;
    if ($checked) {
        return;
    }
    $checked = true;

    mysqli_query($link, "CREATE TABLE IF NOT EXISTS popup_announcements (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(120) NOT NULL,
        title_en VARCHAR(255) DEFAULT '',
        title_zh VARCHAR(255) DEFAULT '',
        content_en MEDIUMTEXT,
        content_zh MEDIUMTEXT,
        icon VARCHAR(32) DEFAULT NULL,
        image_url VARCHAR(500) DEFAULT NULL,
        badge_en VARCHAR(80) DEFAULT NULL,
        badge_zh VARCHAR(80) DEFAULT NULL,
        btn_secondary_en VARCHAR(80) DEFAULT 'Not interested',
        btn_secondary_zh VARCHAR(80) DEFAULT '不感興趣',
        btn_primary_en VARCHAR(80) DEFAULT 'Remind me later',
        btn_primary_zh VARCHAR(80) DEFAULT '稍後提醒我',
        btn_primary_url VARCHAR(500) DEFAULT NULL,
        target_audience ENUM('all_members', 'expiry_7d', 'expiry_3d', 'low_class_credits') NOT NULL DEFAULT 'all_members',
        show_frequency ENUM('once_per_login', 'every_visit') NOT NULL DEFAULT 'once_per_login',
        priority INT NOT NULL DEFAULT 0,
        starts_at DATETIME NULL,
        ends_at DATETIME NULL,
        is_active TINYINT(1) NOT NULL DEFAULT 1,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        INDEX idx_active_priority (is_active, priority)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    mysqli_query($link, "CREATE TABLE IF NOT EXISTS popup_announcement_dismissals (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        popup_id INT NOT NULL,
        dismiss_type ENUM('not_interested', 'remind_later') NOT NULL,
        last_dismissed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        UNIQUE KEY uk_user_popup (user_id, popup_id),
        INDEX idx_user (user_id),
        INDEX idx_popup (popup_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    seedDefaultPopupAnnouncements($link);
    ensurePopupPrimaryUrlColumn($link);
    restoreReferAFriendPopupDefaults($link);
    syncReferAFriendPopupAction($link);
}

function ensurePopupPrimaryUrlColumn($link) {
    $result = mysqli_query($link, "SHOW COLUMNS FROM popup_announcements LIKE 'btn_primary_url'");
    if ($result && mysqli_num_rows($result) === 0) {
        mysqli_query($link, "ALTER TABLE popup_announcements ADD COLUMN btn_primary_url VARCHAR(500) DEFAULT NULL AFTER btn_primary_zh");
    }
}

function getReferAFriendPopupDefaults() {
    return [
        'name' => 'Refer a Friend - Free Month',
        'title_en' => 'Refer a friend, get 1 month free',
        'title_zh' => '介紹朋友入會，即享一個月免費會籍',
        'content_en' => '<p>Know someone who\'d love training here? When they sign up, you get a full month on us.</p>'
            . '<ol><li>Tell your friend about Catch Jiu Jitsu</li><li>Tap <strong>I\'m interested</strong> and submit their details</li><li>When they join, you receive 1 month free</li></ol>'
            . '<p><em>This offer runs until July 1, 2026. Terms and conditions apply.</em></p>',
        'content_zh' => '<p>認識想加入的朋友嗎？朋友成功入會，您即可獲得一個月免費會籍！</p>'
            . '<ol><li>向朋友介紹 Catch 柔術</li><li>點擊<strong>我有興趣</strong>並提交朋友資料</li><li>朋友成功入會後，您即可享一個月免費會籍</li></ol>'
            . '<p><em>優惠有效期至 2026 年 7 月 1 日。條款及細則適用。</em></p>',
        'icon' => '👥',
        'badge_en' => 'Limited Time',
        'badge_zh' => '限時優惠',
        'btn_primary_en' => "I'm interested",
        'btn_primary_zh' => '我有興趣',
        'btn_primary_url' => '/refer-a-friend.php',
    ];
}

function syncReferAFriendPopupAction($link) {
    $defaults = getReferAFriendPopupDefaults();
    $url = app_path($defaults['btn_primary_url']);

    $sql = "UPDATE popup_announcements SET
        btn_primary_en = ?, btn_primary_zh = ?, btn_primary_url = ?
        WHERE name = ?";
    if (!$stmt = mysqli_prepare($link, $sql)) {
        return;
    }
    mysqli_stmt_bind_param(
        $stmt,
        'ssss',
        $defaults['btn_primary_en'],
        $defaults['btn_primary_zh'],
        $url,
        $defaults['name']
    );
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
}

function restoreReferAFriendPopupDefaults($link) {
    $defaults = getReferAFriendPopupDefaults();
    $check = mysqli_prepare($link, "SELECT content_en, content_zh FROM popup_announcements WHERE name = ? LIMIT 1");
    if (!$check) {
        return;
    }
    mysqli_stmt_bind_param($check, 's', $defaults['name']);
    mysqli_stmt_execute($check);
    $row = mysqli_fetch_assoc(mysqli_stmt_get_result($check));
    mysqli_stmt_close($check);
    if (!$row) {
        return;
    }
    if (!referAFriendPopupContentIsMangled($row['content_en']) && !referAFriendPopupContentIsMangled($row['content_zh'])) {
        return;
    }

    $sql = "UPDATE popup_announcements SET
        title_en = ?, title_zh = ?, content_en = ?, content_zh = ?,
        icon = ?, badge_en = ?, badge_zh = ?
        WHERE name = ?";
    if (!$stmt = mysqli_prepare($link, $sql)) {
        return;
    }
    mysqli_stmt_bind_param(
        $stmt,
        'ssssssss',
        $defaults['title_en'],
        $defaults['title_zh'],
        $defaults['content_en'],
        $defaults['content_zh'],
        $defaults['icon'],
        $defaults['badge_en'],
        $defaults['badge_zh'],
        $defaults['name']
    );
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
}

function referAFriendPopupContentIsMangled($content) {
    if ($content === null || $content === '') {
        return false;
    }
    if (strlen($content) > 800) {
        return true;
    }
    $needles = ['cjj-overlay', 'Member Referral Popup', '#cjj-', '<!-- Catch', '<style>', '<!DOCTYPE', '&lt;style', '&lt;!--'];
    foreach ($needles as $needle) {
        if (stripos($content, $needle) !== false) {
            return true;
        }
    }
    return false;
}

function seedDefaultPopupAnnouncements($link) {
    $count_result = mysqli_query($link, "SELECT COUNT(*) AS total FROM popup_announcements");
    if (!$count_result) {
        return;
    }
    $count = (int)(mysqli_fetch_assoc($count_result)['total'] ?? 0);
    mysqli_free_result($count_result);
    if ($count > 0) {
        return;
    }

    $defaults = getReferAFriendPopupDefaults();
    $content_en = $defaults['content_en'];
    $content_zh = $defaults['content_zh'];

    $sql = "INSERT INTO popup_announcements
        (name, title_en, title_zh, content_en, content_zh, icon, badge_en, badge_zh,
         target_audience, show_frequency, priority, ends_at, is_active)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'all_members', 'once_per_login', 10, '2026-07-01 23:59:59', 1)";

    if (!$stmt = mysqli_prepare($link, $sql)) {
        return;
    }

    $name = $defaults['name'];
    $title_en = $defaults['title_en'];
    $title_zh = $defaults['title_zh'];
    $icon = $defaults['icon'];
    $badge_en = $defaults['badge_en'];
    $badge_zh = $defaults['badge_zh'];

    mysqli_stmt_bind_param(
        $stmt,
        'ssssssss',
        $name,
        $title_en,
        $title_zh,
        $content_en,
        $content_zh,
        $icon,
        $badge_en,
        $badge_zh
    );
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
}

function popupAudienceMatches($target_audience, $member_details) {
    if (empty($member_details)) {
        return $target_audience === 'all_members';
    }

    $end_date = $member_details['end_date'] ?? null;
    $membership_type = $member_details['membership_type'] ?? '';
    $class_credits = isset($member_details['class_credits']) ? (int)$member_details['class_credits'] : null;
    $today = strtotime(date('Y-m-d'));

    $has_active_membership = $end_date && strtotime($end_date) >= $today;

    switch ($target_audience) {
        case 'all_members':
            return true;

        case 'expiry_7d':
            if (!$has_active_membership) {
                return false;
            }
            $days_left = (int) floor((strtotime($end_date) - $today) / 86400);
            return $days_left >= 0 && $days_left <= 7;

        case 'expiry_3d':
            if (!$has_active_membership) {
                return false;
            }
            $days_left = (int) floor((strtotime($end_date) - $today) / 86400);
            return $days_left >= 0 && $days_left <= 3;

        case 'low_class_credits':
            if (!$has_active_membership || $class_credits === null) {
                return false;
            }
            $is_class_pass = stripos($membership_type, 'Class') !== false;
            return $is_class_pass && $class_credits < 2;

        default:
            return false;
    }
}

function isPopupInSchedule($popup) {
    $now = time();
    if (!empty($popup['starts_at']) && strtotime($popup['starts_at']) > $now) {
        return false;
    }
    if (!empty($popup['ends_at']) && strtotime($popup['ends_at']) < $now) {
        return false;
    }
    return true;
}

function getUserPopupDismissals($link, $user_id) {
    ensurePopupAnnouncementTables($link);

    $dismissals = [];
    $sql = "SELECT popup_id, dismiss_type FROM popup_announcement_dismissals WHERE user_id = ?";
    if (!$stmt = mysqli_prepare($link, $sql)) {
        return $dismissals;
    }

    mysqli_stmt_bind_param($stmt, "i", $user_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    while ($row = mysqli_fetch_assoc($result)) {
        $dismissals[(int)$row['popup_id']] = $row['dismiss_type'];
    }
    mysqli_stmt_close($stmt);

    return $dismissals;
}

function shouldShowPopupToUser($popup, $dismissals, $show_on_login) {
    $popup_id = (int)$popup['id'];

    if (($dismissals[$popup_id] ?? null) === 'not_interested') {
        return false;
    }

    if ($popup['show_frequency'] === 'every_visit') {
        return true;
    }

    // once_per_login (default)
    return !empty($show_on_login);
}

function getActivePopupForMember($link, $user_id, $user_role, $is_view_as_mode, $member_details, $show_on_login) {
    if ($is_view_as_mode || !is_member_like_role($user_role)) {
        return null;
    }

    ensurePopupAnnouncementTables($link);

    $dismissals = getUserPopupDismissals($link, $user_id);

    $sql = "SELECT * FROM popup_announcements WHERE is_active = 1 ORDER BY priority DESC, id DESC";
    $result = mysqli_query($link, $sql);
    if (!$result) {
        return null;
    }

    while ($popup = mysqli_fetch_assoc($result)) {
        if (!isPopupInSchedule($popup)) {
            continue;
        }
        if (!popupAudienceMatches($popup['target_audience'], $member_details)) {
            continue;
        }
        if (!shouldShowPopupToUser($popup, $dismissals, $show_on_login)) {
            continue;
        }
        mysqli_free_result($result);
        return $popup;
    }

    mysqli_free_result($result);
    return null;
}

function dismissPopupAnnouncement($link, $user_id, $popup_id, $permanent) {
    ensurePopupAnnouncementTables($link);

    $popup_id = (int)$popup_id;
    if (!$permanent) {
        return true;
    }

    $dismiss_type = 'not_interested';

    $sql = "INSERT INTO popup_announcement_dismissals (user_id, popup_id, dismiss_type)
            VALUES (?, ?, ?)
            ON DUPLICATE KEY UPDATE dismiss_type = VALUES(dismiss_type), last_dismissed_at = CURRENT_TIMESTAMP";
    if (!$stmt = mysqli_prepare($link, $sql)) {
        return false;
    }

    mysqli_stmt_bind_param($stmt, "iis", $user_id, $popup_id, $dismiss_type);
    $ok = mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);

    return $ok;
}

function getAllPopupAnnouncements($link) {
    ensurePopupAnnouncementTables($link);

    $popups = [];
    $sql = "SELECT * FROM popup_announcements ORDER BY priority DESC, id DESC";
    if ($result = mysqli_query($link, $sql)) {
        while ($row = mysqli_fetch_assoc($result)) {
            $popups[] = $row;
        }
        mysqli_free_result($result);
    }
    return $popups;
}

function getPopupAnnouncementById($link, $id) {
    ensurePopupAnnouncementTables($link);

    $sql = "SELECT * FROM popup_announcements WHERE id = ? LIMIT 1";
    if (!$stmt = mysqli_prepare($link, $sql)) {
        return null;
    }

    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);
    $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);

    return $row ?: null;
}

function popupAudienceLabel($audience) {
    $labels = [
        'all_members' => 'All members',
        'expiry_7d' => 'Expiring within 7 days',
        'expiry_3d' => 'Expiring within 3 days',
        'low_class_credits' => 'Class pass (below 2 credits)',
    ];
    return $labels[$audience] ?? $audience;
}

function popupFrequencyLabel($frequency) {
    $labels = [
        'once_per_login' => 'Once per login (default)',
        'every_visit' => 'Every dashboard visit',
    ];
    return $labels[$frequency] ?? $frequency;
}
