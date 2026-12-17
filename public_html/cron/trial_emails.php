<?php
/**
 * Trial booking reminder + follow-up emails.
 *
 * Coolify scheduled task (every 15 minutes, UTC is fine):
 *   php /var/www/html/cron/trial_emails.php
 *
 * Reminder: 08:00 Asia/Taipei on class day.
 * Follow-up: 10:00 Asia/Taipei the day after class.
 * Dates/times are computed in PHP (Taipei), never SQL NOW()/CURDATE().
 * CLI only.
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

$now = trial_now();
$today = $now->format('Y-m-d');
$yesterday = $now->modify('-1 day')->format('Y-m-d');
$hour = (int) $now->format('G');

$sent = ['reminder' => 0, 'followup' => 0, 'skipped' => 0];

$sql = "SELECT tb.*,
               c.name, c.name_zh, c.start_time, c.end_time, c.day_of_week,
               tm.first_name, tm.last_name, tm.email, tm.phone_number, tm.line_id,
               tm.member_type, tm.language
        FROM trial_bookings tb
        JOIN classes c ON c.id = tb.class_id
        JOIN trial_members tm ON tm.id = tb.trial_member_id
        WHERE tb.status <> 'cancelled'";
$res = mysqli_query($link, $sql);
if (!$res) {
    fwrite(STDERR, mysqli_error($link) . "\n");
    exit(1);
}

while ($row = mysqli_fetch_assoc($res)) {
    $status = (string) ($row['status'] ?? '');
    $date = (string) $row['booking_date'];

    if ($hour >= 8 && $date === $today && $status === 'scheduled'
        && empty($row['reminder_sent_at'])
        && trial_column_exists($link, 'trial_bookings', 'reminder_sent_at')) {
        if (trial_send_reminder_email($link, $row)) {
            $sent['reminder']++;
        }
        continue;
    }

    if ($hour >= 10 && $date === $yesterday && in_array($status, ['scheduled', 'attended'], true)
        && empty($row['followup_sent_at'])
        && trial_column_exists($link, 'trial_bookings', 'followup_sent_at')) {
        if (trial_send_followup_email($link, $row)) {
            $sent['followup']++;
        }
        continue;
    }
    $sent['skipped']++;
}
mysqli_free_result($res);

echo json_encode([
    'success' => true,
    'taipei' => $now->format('Y-m-d H:i:s'),
    'sent' => $sent,
], JSON_UNESCAPED_SLASHES) . PHP_EOL;
