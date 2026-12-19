<?php
/**
 * Trial booking reminder + follow-up emails.
 *
 * Coolify scheduled task (every 15 minutes, UTC is fine):
 *   php /var/www/html/cron/trial_emails.php
 *
 * Reminder: 20:00 Asia/Taipei the evening before if class starts before 10:00;
 * otherwise 08:00 on class day. Never after class start, never if booked after
 * the send window, never if booked less than ~1 hour before class.
 * Follow-up: DISABLED automatic sending (manual via Coach Portal long-press). Previously: 2 hours after the class end (Asia/Taipei), only if the class ended
 * within the last 24 hours, status is scheduled or attended, followup_sent_at is
 * NULL and staff did not set skip_followup. One email per party
 * (trial_member_id + class_id + booking_date); a skip on any party row blocks it.
 * --dry-run lists the follow-ups that would be sent (booking ids only) without
 * claiming rows or sending mail.
 * Dates/times are computed in PHP (Taipei), never SQL NOW()/CURDATE().
 * CLI only. Overlap-safe via flock + GET_LOCK + atomic sent_at claim.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    header('Content-Type: text/plain; charset=UTF-8');
    echo "Forbidden\n";
    exit(1);
}

chdir(dirname(__DIR__));
require_once __DIR__ . '/../db_config.php';
require_once __DIR__ . '/../includes/trial_emails.php';
require_once __DIR__ . '/../includes/trial_booking.php';

if (!$link) {
    fwrite(STDERR, "Database unavailable\n");
    exit(1);
}

$lockPath = sys_get_temp_dir() . '/catchjj_trial_emails.lock';
$lockFh = fopen($lockPath, 'c');
if (!$lockFh || !flock($lockFh, LOCK_EX | LOCK_NB)) {
    echo json_encode(['success' => true, 'skipped' => 'flock'], JSON_UNESCAPED_SLASHES) . PHP_EOL;
    exit(0);
}

$gotLock = false;
$lockRes = mysqli_query($link, "SELECT GET_LOCK('catchjj_trial_emails', 0) AS l");
if ($lockRes) {
    $lockRow = mysqli_fetch_assoc($lockRes);
    mysqli_free_result($lockRes);
    $gotLock = ((int) ($lockRow['l'] ?? 0)) === 1;
}
if (!$gotLock) {
    flock($lockFh, LOCK_UN);
    fclose($lockFh);
    echo json_encode(['success' => true, 'skipped' => 'get_lock'], JSON_UNESCAPED_SLASHES) . PHP_EOL;
    exit(0);
}

$release = static function () use ($link, $lockFh): void {
    mysqli_query($link, "SELECT RELEASE_LOCK('catchjj_trial_emails')");
    flock($lockFh, LOCK_UN);
    fclose($lockFh);
};

$dryRun = in_array('--dry-run', $argv ?? [], true);
$now = trial_now();
$today = $now->format('Y-m-d');
$yesterday = $now->modify('-1 day')->format('Y-m-d');
$tomorrow = $now->modify('+1 day')->format('Y-m-d');
$sent = ['reminder' => 0, 'followup' => 0, 'skipped' => 0, 'followup_skipped' => 0];

$sql = "SELECT tb.*,
               c.name, c.name_zh, c.start_time, c.end_time, c.day_of_week,
               tm.first_name, tm.last_name, tm.email, tm.phone_number, tm.line_id,
               tm.member_type, tm.language
        FROM trial_bookings tb
        JOIN classes c ON c.id = tb.class_id
        JOIN trial_members tm ON tm.id = tb.trial_member_id
        WHERE tb.status NOT IN ('cancelled', 'no_show')
          AND tb.booking_date IN (?, ?, ?)";
$stmt = mysqli_prepare($link, $sql);
if (!$stmt) {
    fwrite(STDERR, mysqli_error($link) . "\n");
    $release();
    exit(1);
}
mysqli_stmt_bind_param($stmt, 'sss', $yesterday, $today, $tomorrow);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);
if (!$res) {
    fwrite(STDERR, mysqli_error($link) . "\n");
    mysqli_stmt_close($stmt);
    $release();
    exit(1);
}

while ($row = mysqli_fetch_assoc($res)) {
    $id = (int) $row['id'];

    if (!$dryRun && trial_should_send_reminder_now($row, $now)) {
        if (!trial_claim_party_column($link, $row, 'reminder_sent_at')) {
            $sent['skipped']++;
            continue;
        }
        if (trial_send_reminder_email($link, $row)) {
            $sent['reminder']++;
        } else {
            trial_unclaim_party_column($link, $row, 'reminder_sent_at');
            $sent['skipped']++;
        }
        continue;
    }

    $sent['skipped']++;
}
mysqli_free_result($res);
mysqli_stmt_close($stmt);

// ── Post-class follow-up: AUTOMATIC SENDING DISABLED (2026-12-19) ──
// Trial follow-up emails are now sent manually by staff via Coach Portal
// long-press on a trial row (api/send-trial-followup.php). Booking confirmations
// and pre-class reminders above still run normally. The old automatic block is
// kept below but never runs.
$followupAutoSendEnabled = false;
if (!$followupAutoSendEnabled) {
    $release();
    echo json_encode([
        'success' => true,
        'dry_run' => $dryRun,
        'taipei' => $now->format('Y-m-d H:i:s'),
        'sent' => $sent,
        'followup_auto_send' => 'disabled (manual send via Coach Portal long-press)',
        'followup_would_send' => [],
    ], JSON_UNESCAPED_SLASHES) . PHP_EOL;
    exit(0);
}
$hasSkip = trial_column_exists($link, 'trial_bookings', 'skip_followup');
$fromDate = $now->modify('-2 days')->format('Y-m-d');
$fuSql = "SELECT tb.*,
               c.name, c.name_zh, c.start_time, c.end_time, c.day_of_week,
               tm.first_name, tm.last_name, tm.email, tm.phone_number, tm.line_id,
               tm.member_type, tm.language
        FROM trial_bookings tb
        JOIN classes c ON c.id = tb.class_id
        JOIN trial_members tm ON tm.id = tb.trial_member_id
        WHERE tb.status IN ('scheduled', 'attended')
          AND tb.followup_sent_at IS NULL
          AND tb.booking_date BETWEEN ? AND ?
        ORDER BY tb.trial_member_id, tb.class_id, tb.booking_date, tb.id";
$fuStmt = mysqli_prepare($link, $fuSql);
if (!$fuStmt) {
    fwrite(STDERR, mysqli_error($link) . "\n");
    $release();
    exit(1);
}
mysqli_stmt_bind_param($fuStmt, 'ss', $fromDate, $today);
mysqli_stmt_execute($fuStmt);
$fuRes = mysqli_stmt_get_result($fuStmt);
$doneParties = [];
$dryWould = [];
while ($fuRes && ($row = mysqli_fetch_assoc($fuRes))) {
    $partyKey = (int) $row['trial_member_id'] . '|' . (int) $row['class_id'] . '|' . (string) $row['booking_date'];
    if (isset($doneParties[$partyKey])) {
        continue;
    }
    if (!trial_should_send_followup_now($row, $now)) {
        continue;
    }
    $doneParties[$partyKey] = true;
    if ($hasSkip && trial_party_followup_skipped($link, $row)) {
        $sent['followup_skipped']++;
        continue;
    }
    if ($dryRun) {
        $dryWould[] = [
            'booking_id' => (int) $row['id'],
            'class_id' => (int) $row['class_id'],
            'booking_date' => (string) $row['booking_date'],
            'end_time' => (string) $row['end_time'],
            'status' => (string) $row['status'],
            'lang' => trial_followup_language($row),
        ];
        continue;
    }
    if (!trial_claim_party_column($link, $row, 'followup_sent_at')) {
        $sent['skipped']++;
        continue;
    }
    if (trial_send_followup_email($link, $row)) {
        $sent['followup']++;
    } else {
        trial_unclaim_party_column($link, $row, 'followup_sent_at');
        $sent['skipped']++;
    }
}
if ($fuRes) {
    mysqli_free_result($fuRes);
}
mysqli_stmt_close($fuStmt);
$release();

$out = [
    'success' => true,
    'taipei' => $now->format('Y-m-d H:i:s'),
    'sent' => $sent,
];
if ($dryRun) {
    $out['dry_run'] = true;
    $out['followup_would_send'] = $dryWould;
}
echo json_encode($out, JSON_UNESCAPED_SLASHES) . PHP_EOL;
