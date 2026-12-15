<?php

if (!function_exists('is_member_like_role')) {
    require_once __DIR__ . '/role_helpers.php';
}

function ensureReferralPopupColumn($link) {
    static $checked = false;
    if ($checked) {
        return;
    }
    $checked = true;

    $result = mysqli_query($link, "SHOW COLUMNS FROM users LIKE 'referral_popup_dismissed'");
    if ($result && mysqli_num_rows($result) === 0) {
        mysqli_query(
            $link,
            "ALTER TABLE users ADD COLUMN referral_popup_dismissed TINYINT(1) NOT NULL DEFAULT 0 AFTER default_language"
        );
    }
}

function isReferralOfferActive() {
    return time() < strtotime('2026-07-01 00:00:00');
}

function shouldShowReferralPopup($user_role, $is_view_as_mode, $referral_dismissed, $show_on_login) {
    if ($is_view_as_mode || !is_member_like_role($user_role)) {
        return false;
    }
    if (!isReferralOfferActive()) {
        return false;
    }
    if (!empty($referral_dismissed)) {
        return false;
    }
    return !empty($show_on_login);
}

function getReferralPopupDismissed($link, $user_id) {
    ensureReferralPopupColumn($link);

    $sql = "SELECT referral_popup_dismissed FROM users WHERE id = ? LIMIT 1";
    if (!$stmt = mysqli_prepare($link, $sql)) {
        return 0;
    }

    mysqli_stmt_bind_param($stmt, "i", $user_id);
    mysqli_stmt_execute($stmt);
    $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);

    return (int)($row['referral_popup_dismissed'] ?? 0);
}

function dismissReferralPopupPermanently($link, $user_id) {
    ensureReferralPopupColumn($link);

    $sql = "UPDATE users SET referral_popup_dismissed = 1 WHERE id = ?";
    if (!$stmt = mysqli_prepare($link, $sql)) {
        return false;
    }

    mysqli_stmt_bind_param($stmt, "i", $user_id);
    $ok = mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);

    return $ok;
}
