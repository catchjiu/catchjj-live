<?php
/**
 * Auto-mark attendance when classes finish.
 *
 * Schedule every 10 minutes (Asia/Taipei), e.g.:
 *   0,10,20,30,40,50 * * * * /usr/bin/php /path/to/catchjj/cron/auto_mark_attendance.php
 *
 * Optional HTTP (set cron_secret in push_config.local.php):
 *   https://catchjj.com/cron/auto_mark_attendance.php?key=YOUR_SECRET
 */

date_default_timezone_set('Asia/Taipei');

require_once __DIR__ . '/../db_config.php';
require_once __DIR__ . '/../includes/auto_attendance_helpers.php';

$isCli = (php_sapi_name() === 'cli');

if (!$isCli) {
    header('Content-Type: application/json');
    $cfgFile = __DIR__ . '/../includes/push_config.local.php';
    $secret = '';
    if (file_exists($cfgFile)) {
        $cfg = require $cfgFile;
        $secret = isset($cfg['cron_secret']) ? trim($cfg['cron_secret']) : '';
    }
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

$result = autoMarkAttendedForFinishedClasses($link);
$result['success'] = true;
$result['message'] = 'Auto-attendance run complete';
$result['timestamp'] = date('Y-m-d H:i:s');

if ($result['regular'] > 0 || $result['trial'] > 0) {
    error_log(sprintf(
        'auto_mark_attendance: marked %d regular + %d trial booking(s) at %s',
        $result['regular'],
        $result['trial'],
        $result['timestamp']
    ));
}

echo $isCli ? json_encode($result) . PHP_EOL : json_encode($result);
