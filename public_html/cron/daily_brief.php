<?php
/**
 * Daily Brief Cron Runner
 *
 * Schedule this script to run every day at 7:00 AM (Asia/Taipei).
 *
 * Linux cron:
 *   0 7 * * * /usr/bin/php /path/to/catchjj/cron/daily_brief.php >> /path/to/catchjj/logs/daily_brief.log 2>&1
 *
 * Windows Task Scheduler:
 *   Program: C:\MAMP\bin\php\php.exe
 *   Arguments: C:\MAMP\htdocs\catchjj\cron\daily_brief.php
 *   Trigger: Daily at 7:00 AM
 */

date_default_timezone_set('Asia/Taipei');

require_once dirname(__DIR__) . '/db_config.php';
require_once dirname(__DIR__) . '/services/dailyBrief/index.php';

$result = runDailyBrief($link);

if (php_sapi_name() === 'cli') {
    exit($result['success'] ? 0 : 1);
}

header('Content-Type: application/json');
echo json_encode($result);

mysqli_close($link);
