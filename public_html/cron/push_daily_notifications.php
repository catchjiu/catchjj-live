<?php
/**
 * Daily push notifications — membership expiry day alerts.
 *
 * Schedule at 12:00 PM (Asia/Taipei recommended):
 *   0 12 * * * /usr/bin/php /path/to/catchjj/cron/push_daily_notifications.php
 *
 * Optional HTTP (set cron_secret in push_config.local.php):
 *   https://catchjj.com/cron/push_daily_notifications.php?key=YOUR_SECRET
 */

date_default_timezone_set('Asia/Taipei');

require_once __DIR__ . '/../db_config.php';
require_once __DIR__ . '/../includes/web_push_helpers.php';

$isCli = (php_sapi_name() === 'cli');

if (!$isCli) {
    header('Content-Type: application/json');
    $cfg = getPushConfig();
    $secret = isset($cfg['cron_secret']) ? trim($cfg['cron_secret']) : '';
    $key = isset($_GET['key']) ? trim($_GET['key']) : '';
    if ($secret === '' || $key === '' || !hash_equals($secret, $key)) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Forbidden']);
        exit;
    }
}

if (!$link) {
    $msg = ['success' => false, 'message' => 'Database unavailable'];
    echo $isCli ? json_encode($msg) . PHP_EOL : json_encode($msg);
    exit(1);
}

$result = sendAdminMembershipExpiryPushes($link);
$result['success'] = true;
$result['message'] = 'Expiry push run complete';

error_log('push_daily_notifications: date=' . ($result['date'] ?? '') . ' members=' . ($result['members'] ?? 0) . ' notified=' . ($result['notified'] ?? 0));

echo json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . ($isCli ? PHP_EOL : '');
