<?php

require_once __DIR__ . '/web_push_sender.php';

function getPushConfig() {
    static $config = null;
    if ($config !== null) {
        return $config;
    }

    $local = __DIR__ . '/push_config.local.php';
    if (!is_file($local)) {
        $config = [];
        return $config;
    }

    $loaded = require $local;
    $config = is_array($loaded) ? $loaded : [];
    return $config;
}

function isPushConfigured() {
    $cfg = getPushConfig();
    $pub = trim($cfg['vapid_public_key'] ?? '');
    $priv = trim($cfg['vapid_private_key'] ?? '');
    return $pub !== ''
        && $priv !== ''
        && $pub !== 'REPLACE_WITH_BASE64URL_PUBLIC_KEY'
        && $priv !== 'REPLACE_WITH_BASE64URL_PRIVATE_KEY';
}

function ensurePushSubscriptionsTable($link) {
    static $ready = false;
    if ($ready) {
        return;
    }

    $sql = "CREATE TABLE IF NOT EXISTS push_subscriptions (
        id INT UNSIGNED NOT NULL AUTO_INCREMENT,
        user_id INT UNSIGNED NOT NULL,
        endpoint_hash CHAR(64) NOT NULL,
        endpoint TEXT NOT NULL,
        p256dh VARCHAR(255) NOT NULL,
        auth VARCHAR(128) NOT NULL,
        content_encoding VARCHAR(32) NOT NULL DEFAULT 'aes128gcm',
        user_agent VARCHAR(512) DEFAULT NULL,
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        UNIQUE KEY uq_endpoint_hash (endpoint_hash),
        KEY idx_user_id (user_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";

    mysqli_query($link, $sql);
    $ready = true;
}

function getMemberUpdateAppUrl($query = '') {
    $path = 'app/member-update/index.html';
    if ($query !== '') {
        $path .= (strpos($query, '?') === 0) ? $query : '?' . $query;
    }
    if (function_exists('app_url')) {
        return app_url($path);
    }
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    return $scheme . '://' . $host . '/' . ltrim($path, '/');
}

function getMemberUpdateIconUrl() {
    if (function_exists('app_url')) {
        return app_url('app/member-update/icons/icon.svg');
    }
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    return $scheme . '://' . $host . '/app/member-update/icons/icon.svg';
}

function savePushSubscription($link, $userId, array $sub, $userAgent = '') {
    ensurePushSubscriptionsTable($link);
    $userId = (int)$userId;
    $endpoint = trim($sub['endpoint'] ?? '');
    $p256dh = trim($sub['keys']['p256dh'] ?? ($sub['p256dh'] ?? ''));
    $auth = trim($sub['keys']['auth'] ?? ($sub['auth'] ?? ''));
    $encoding = trim($sub['contentEncoding'] ?? ($sub['content_encoding'] ?? 'aes128gcm'));

    if ($endpoint === '' || $p256dh === '' || $auth === '') {
        return false;
    }

    $hash = hash('sha256', $endpoint);
    $ua = substr((string)$userAgent, 0, 512);

    $sql = "INSERT INTO push_subscriptions
            (user_id, endpoint_hash, endpoint, p256dh, auth, content_encoding, user_agent)
            VALUES (?, ?, ?, ?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE
                user_id = VALUES(user_id),
                p256dh = VALUES(p256dh),
                auth = VALUES(auth),
                content_encoding = VALUES(content_encoding),
                user_agent = VALUES(user_agent),
                updated_at = CURRENT_TIMESTAMP";

    $stmt = mysqli_prepare($link, $sql);
    if (!$stmt) {
        return false;
    }

    mysqli_stmt_bind_param($stmt, 'issssss', $userId, $hash, $endpoint, $p256dh, $auth, $encoding, $ua);
    $ok = mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
    return $ok;
}

function deletePushSubscription($link, $userId, $endpoint) {
    ensurePushSubscriptionsTable($link);
    $userId = (int)$userId;
    $endpoint = trim($endpoint);
    if ($endpoint === '') {
        return false;
    }

    $hash = hash('sha256', $endpoint);
    $stmt = mysqli_prepare($link, "DELETE FROM push_subscriptions WHERE user_id = ? AND endpoint_hash = ?");
    if (!$stmt) {
        return false;
    }
    mysqli_stmt_bind_param($stmt, 'is', $userId, $hash);
    $ok = mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
    return $ok;
}

function deletePushSubscriptionByHash($link, $endpointHash) {
    ensurePushSubscriptionsTable($link);
    $stmt = mysqli_prepare($link, "DELETE FROM push_subscriptions WHERE endpoint_hash = ?");
    if (!$stmt) {
        return false;
    }
    mysqli_stmt_bind_param($stmt, 's', $endpointHash);
    $ok = mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
    return $ok;
}

function getPushSubscriptionsForUserIds($link, array $userIds) {
    ensurePushSubscriptionsTable($link);
    $userIds = array_values(array_unique(array_filter(array_map('intval', $userIds))));
    if (!$userIds) {
        return [];
    }

    $placeholders = implode(',', array_fill(0, count($userIds), '?'));
    $types = str_repeat('i', count($userIds));
    $sql = "SELECT id, user_id, endpoint, p256dh, auth, content_encoding, endpoint_hash
            FROM push_subscriptions WHERE user_id IN ($placeholders)";

    $stmt = mysqli_prepare($link, $sql);
    if (!$stmt) {
        return [];
    }

    mysqli_stmt_bind_param($stmt, $types, ...$userIds);
    mysqli_stmt_execute($stmt);

    $rows = [];
    if (function_exists('mysqli_stmt_get_result')) {
        $result = mysqli_stmt_get_result($stmt);
        while ($row = mysqli_fetch_assoc($result)) {
            $rows[] = $row;
        }
    } else {
        mysqli_stmt_bind_result($stmt, $id, $user_id, $endpoint, $p256dh, $auth, $content_encoding, $endpoint_hash);
        while (mysqli_stmt_fetch($stmt)) {
            $rows[] = [
                'id'               => $id,
                'user_id'          => $user_id,
                'endpoint'         => $endpoint,
                'p256dh'           => $p256dh,
                'auth'             => $auth,
                'content_encoding' => $content_encoding,
                'endpoint_hash'    => $endpoint_hash,
            ];
        }
    }
    mysqli_stmt_close($stmt);
    return $rows;
}

function getAllPushSubscriptions($link) {
    ensurePushSubscriptionsTable($link);
    $result = mysqli_query(
        $link,
        "SELECT id, user_id, endpoint, p256dh, auth, content_encoding, endpoint_hash
         FROM push_subscriptions ORDER BY updated_at DESC"
    );
    if (!$result) {
        return [];
    }
    $rows = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $rows[] = $row;
    }
    return $rows;
}

function getPushSubscriptionsForUser($link, $userId) {
    ensurePushSubscriptionsTable($link);
    $userId = (int)$userId;
    $stmt = mysqli_prepare(
        $link,
        "SELECT id, user_id, endpoint, p256dh, auth, content_encoding, endpoint_hash
         FROM push_subscriptions WHERE user_id = ? ORDER BY updated_at DESC"
    );
    if (!$stmt) {
        return [];
    }
    mysqli_stmt_bind_param($stmt, 'i', $userId);
    mysqli_stmt_execute($stmt);

    $rows = [];
    if (function_exists('mysqli_stmt_get_result')) {
        $result = mysqli_stmt_get_result($stmt);
        while ($row = mysqli_fetch_assoc($result)) {
            $rows[] = $row;
        }
    } else {
        mysqli_stmt_bind_result($stmt, $id, $user_id, $endpoint, $p256dh, $auth, $content_encoding, $endpoint_hash);
        while (mysqli_stmt_fetch($stmt)) {
            $rows[] = [
                'id'               => $id,
                'user_id'          => $user_id,
                'endpoint'         => $endpoint,
                'p256dh'           => $p256dh,
                'auth'             => $auth,
                'content_encoding' => $content_encoding,
                'endpoint_hash'    => $endpoint_hash,
            ];
        }
    }
    mysqli_stmt_close($stmt);
    return $rows;
}

function sendPushPayloadToSubscriptions($link, array $subs, $payload) {
    if (!isPushConfigured() || !$subs) {
        return ['sent' => 0, 'failed' => 0, 'results' => []];
    }

    $vapid = getPushConfig();
    $sent = 0;
    $failed = 0;
    $results = [];

    foreach ($subs as $sub) {
        try {
            $result = web_push_send_notification([
                'endpoint'         => $sub['endpoint'],
                'p256dh'           => $sub['p256dh'],
                'auth'             => $sub['auth'],
                'content_encoding' => $sub['content_encoding'] ?? 'aes128gcm',
            ], $payload, $vapid);

            if ($result['ok']) {
                $sent++;
            } else {
                $failed++;
                $detail = isset($result['error']) ? $result['error'] : $result['body'];
                error_log('Web Push HTTP ' . $result['status'] . ': ' . $detail);
                if (!empty($result['expired'])) {
                    deletePushSubscriptionByHash($link, $sub['endpoint_hash']);
                }
            }
            $results[] = [
                'user_id' => (int)($sub['user_id'] ?? 0),
                'status'  => $result['status'],
                'ok'      => $result['ok'],
                'detail'  => isset($result['error']) ? $result['error'] : (isset($result['body']) ? $result['body'] : ''),
            ];
        } catch (Exception $e) {
            $failed++;
            error_log('Web Push send failed: ' . $e->getMessage());
            $results[] = [
                'user_id' => (int)($sub['user_id'] ?? 0),
                'status'  => 0,
                'ok'      => false,
                'error'   => $e->getMessage(),
            ];
        }
    }

    return ['sent' => $sent, 'failed' => $failed, 'results' => $results];
}

function sendTestPushToUser($link, $userId) {
    $userId = (int)$userId;
    $subs = getPushSubscriptionsForUser($link, $userId);
    if (!$subs) {
        return ['sent' => 0, 'failed' => 0, 'message' => 'No push subscription saved for this account. Tap Enable in the app first.'];
    }

    $payload = json_encode([
        'title' => 'Catch Admin test',
        'body'  => 'Push notifications are working.',
        'tag'   => 'catchjj-push-test',
        'url'   => getMemberUpdateAppUrl('tab=submissions'),
        'icon'  => getMemberUpdateIconUrl(),
    ], JSON_UNESCAPED_UNICODE);

    $result = sendPushPayloadToSubscriptions($link, $subs, $payload);
    if ($result['sent'] > 0) {
        $result['message'] = 'Test notification sent.';
    } else {
        $first = isset($result['results'][0]) ? $result['results'][0] : [];
        $status = isset($first['status']) ? (int)$first['status'] : 0;
        $detail = isset($first['detail']) ? trim($first['detail']) : '';
        if (isset($first['error'])) {
            $detail = trim($first['error']);
        }
        $result['message'] = $status > 0
            ? ('Push failed (HTTP ' . $status . ($detail !== '' ? ': ' . $detail : '') . ')')
            : 'Push delivery failed — no subscription saved. Tap Enable payment alerts first.';
    }
    return $result;
}

function getStaffUserIdsForPush($link) {
    $ids = [];
    $sql = "SELECT id FROM users WHERE role IN ('admin', 'coach')";
    $result = mysqli_query($link, $sql);
    if (!$result) {
        return $ids;
    }
    while ($row = mysqli_fetch_assoc($result)) {
        $ids[] = (int)$row['id'];
    }
    return $ids;
}

function getStaffPushSubscriptions($link) {
    $staffIds = getStaffUserIdsForPush($link);
    $subs = getPushSubscriptionsForUserIds($link, $staffIds);
    if (!$subs) {
        $subs = getAllPushSubscriptions($link);
    }
    return $subs;
}

function ensurePushAlertLogTable($link) {
    static $ready = false;
    if ($ready) {
        return;
    }
    $sql = "CREATE TABLE IF NOT EXISTS push_alert_log (
        id INT UNSIGNED NOT NULL AUTO_INCREMENT,
        alert_type VARCHAR(64) NOT NULL,
        alert_key VARCHAR(128) NOT NULL,
        sent_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        UNIQUE KEY uq_alert (alert_type, alert_key)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
    mysqli_query($link, $sql);
    $ready = true;
}

function pushAlertAlreadySent($link, $alertType, $alertKey) {
    ensurePushAlertLogTable($link);
    $alertType = substr(preg_replace('/[^a-z0-9_]/i', '', $alertType), 0, 64);
    $alertKey = substr((string)$alertKey, 0, 128);
    $stmt = mysqli_prepare($link, "SELECT id FROM push_alert_log WHERE alert_type = ? AND alert_key = ? LIMIT 1");
    if (!$stmt) {
        return false;
    }
    mysqli_stmt_bind_param($stmt, 'ss', $alertType, $alertKey);
    mysqli_stmt_execute($stmt);
    $sent = false;
    if (function_exists('mysqli_stmt_get_result')) {
        $res = mysqli_stmt_get_result($stmt);
        $sent = $res && mysqli_num_rows($res) > 0;
    }
    mysqli_stmt_close($stmt);
    return $sent;
}

function recordPushAlertSent($link, $alertType, $alertKey) {
    ensurePushAlertLogTable($link);
    $alertType = substr(preg_replace('/[^a-z0-9_]/i', '', $alertType), 0, 64);
    $alertKey = substr((string)$alertKey, 0, 128);
    $stmt = mysqli_prepare(
        $link,
        "INSERT IGNORE INTO push_alert_log (alert_type, alert_key) VALUES (?, ?)"
    );
    if (!$stmt) {
        return false;
    }
    mysqli_stmt_bind_param($stmt, 'ss', $alertType, $alertKey);
    $ok = mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
    return $ok;
}

function sendStaffPushNotification($link, $title, $body, $tag, $urlQuery = '') {
    if (!isPushConfigured()) {
        return ['sent' => 0, 'failed' => 0, 'skipped' => true];
    }

    $payload = json_encode([
        'title' => $title,
        'body'  => $body,
        'tag'   => $tag,
        'url'   => getMemberUpdateAppUrl($urlQuery),
        'icon'  => getMemberUpdateIconUrl(),
    ], JSON_UNESCAPED_UNICODE);

    $subs = getStaffPushSubscriptions($link);
    if (!$subs) {
        return ['sent' => 0, 'failed' => 0, 'skipped' => false];
    }

    return sendPushPayloadToSubscriptions($link, $subs, $payload);
}

function getMemberDisplayName($link, $userId) {
    $userId = (int)$userId;
    $stmt = mysqli_prepare($link, "SELECT first_name, last_name FROM users WHERE id = ?");
    if (!$stmt) {
        return 'A member';
    }
    mysqli_stmt_bind_param($stmt, 'i', $userId);
    mysqli_stmt_execute($stmt);
    $name = 'A member';
    if (function_exists('mysqli_stmt_get_result')) {
        $res = mysqli_stmt_get_result($stmt);
        if ($row = mysqli_fetch_assoc($res)) {
            $name = trim(($row['first_name'] ?? '') . ' ' . ($row['last_name'] ?? ''));
        }
    }
    mysqli_stmt_close($stmt);
    return $name !== '' ? $name : 'A member';
}

/**
 * Push when a new pending member signs up (public signup or admin add).
 */
function sendAdminNewPendingMemberPush($link, $userId) {
    $userId = (int)$userId;
    if ($userId <= 0) {
        return ['sent' => 0, 'failed' => 0, 'skipped' => true];
    }

    $alertKey = 'user_' . $userId;
    if (pushAlertAlreadySent($link, 'pending_signup', $alertKey)) {
        return ['sent' => 0, 'failed' => 0, 'skipped' => true, 'duplicate' => true];
    }

    $name = getMemberDisplayName($link, $userId);
    $result = sendStaffPushNotification(
        $link,
        'New member signup',
        $name . ' is pending — review and complete registration.',
        'catchjj-pending-' . $userId,
        'tab=members&filter=pending'
    );

    if ($result['sent'] > 0) {
        recordPushAlertSent($link, 'pending_signup', $alertKey);
    }

    return $result;
}

/**
 * Daily cron: notify staff when a paid membership reaches its expiry date (end_date = today).
 */
function sendAdminMembershipExpiryPushes($link, $date = null) {
    if (!isPushConfigured()) {
        return ['sent' => 0, 'failed' => 0, 'skipped' => true, 'members' => 0];
    }

    if ($date === null) {
        $date = date('Y-m-d');
    }

    $sql = "SELECT u.id, u.first_name, u.last_name, m.end_date, m.membership_type
            FROM users u
            INNER JOIN active_memberships m ON u.id = m.user_id
            WHERE u.role != 'competitor'
              AND m.payment_status = 'paid'
              AND m.end_date = ?
            ORDER BY u.last_name, u.first_name";

    $stmt = mysqli_prepare($link, $sql);
    if (!$stmt) {
        return ['sent' => 0, 'failed' => 0, 'error' => 'query failed', 'members' => 0];
    }
    mysqli_stmt_bind_param($stmt, 's', $date);
    mysqli_stmt_execute($stmt);

    $members = [];
    if (function_exists('mysqli_stmt_get_result')) {
        $res = mysqli_stmt_get_result($stmt);
        while ($row = mysqli_fetch_assoc($res)) {
            $members[] = $row;
        }
    }
    mysqli_stmt_close($stmt);

    $totalSent = 0;
    $totalFailed = 0;
    $notified = 0;

    foreach ($members as $row) {
        $userId = (int)$row['id'];
        $alertKey = $userId . '_' . $date;
        if (pushAlertAlreadySent($link, 'membership_expiry', $alertKey)) {
            continue;
        }

        $name = trim(($row['first_name'] ?? '') . ' ' . ($row['last_name'] ?? ''));
        $plan = trim($row['membership_type'] ?? 'Membership');
        $body = $name . ' — ' . $plan . ' expires today (' . $date . ')';

        $result = sendStaffPushNotification(
            $link,
            'Membership expired today',
            $body,
            'catchjj-expiry-' . $userId . '-' . str_replace('-', '', $date),
            'tab=members&filter=expired'
        );

        if ($result['sent'] > 0) {
            recordPushAlertSent($link, 'membership_expiry', $alertKey);
            $totalSent += $result['sent'];
            $notified++;
        } else {
            $totalFailed += max(1, (int)($result['failed'] ?? 0));
        }
    }

    return [
        'sent'     => $totalSent,
        'failed'   => $totalFailed,
        'members'  => count($members),
        'notified' => $notified,
        'date'     => $date,
    ];
}

/**
 * Send Web Push to all subscribed admin/coach devices when a payment is submitted.
 */
function sendAdminPaymentSubmissionPush($link, $user_id, $payment_id, $payment_method, $amount, $notes = '') {
    if (!isPushConfigured()) {
        return ['sent' => 0, 'failed' => 0, 'skipped' => true];
    }

    $user_id = (int)$user_id;
    $payment_id = (int)$payment_id;

    $member_name = 'A member';
    $stmt = mysqli_prepare($link, "SELECT first_name, last_name FROM users WHERE id = ?");
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, 'i', $user_id);
        mysqli_stmt_execute($stmt);
        if (function_exists('mysqli_stmt_get_result')) {
            $res = mysqli_stmt_get_result($stmt);
            if ($row = mysqli_fetch_assoc($res)) {
                $member_name = trim(($row['first_name'] ?? '') . ' ' . ($row['last_name'] ?? ''));
            }
        }
        mysqli_stmt_close($stmt);
    }

    $amountStr = number_format((float)$amount, 2);
    $title = 'Payment submission';
    $body = $member_name . ' — $' . $amountStr . ' via ' . $payment_method;

    $payload = json_encode([
        'title' => $title,
        'body'  => $body,
        'tag'   => 'catchjj-payment-' . $payment_id,
        'url'   => getMemberUpdateAppUrl('tab=submissions&filter=pending'),
        'icon'  => getMemberUpdateIconUrl(),
    ], JSON_UNESCAPED_UNICODE);

    $subs = getStaffPushSubscriptions($link);
    if (!$subs) {
        error_log('Web Push: no subscriptions in database when payment #' . $payment_id . ' submitted');
        return ['sent' => 0, 'failed' => 0, 'skipped' => false];
    }

    $result = sendPushPayloadToSubscriptions($link, $subs, $payload);
    error_log('Web Push payment #' . $payment_id . ': sent=' . $result['sent'] . ' failed=' . $result['failed']);

    return [
        'sent'    => $result['sent'],
        'failed'  => $result['failed'],
        'skipped' => false,
    ];
}
