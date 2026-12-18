<?php
/**
 * Idempotent CLI migration: staff "don't send follow-up" flag on trial bookings.
 *
 *   php /var/www/html/cron/migrate_trial_followup_skip.php
 *
 * Adds trial_bookings.skip_followup TINYINT(1) NOT NULL DEFAULT 0 and
 * trial_bookings.followup_skipped_at DATETIME NULL.
 * Existing rows default to 0 (follow-up allowed). Refuses HTTP.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    header('Content-Type: text/plain; charset=UTF-8');
    echo "Forbidden\n";
    exit(1);
}

chdir(dirname(__DIR__));
require_once __DIR__ . '/../db_config.php';

if (!$link) {
    fwrite(STDERR, "Database unavailable\n");
    exit(1);
}

function migrate_followup_columns(mysqli $link): array
{
    $cols = [];
    $res = mysqli_query($link, 'SHOW COLUMNS FROM trial_bookings');
    if ($res) {
        while ($row = mysqli_fetch_assoc($res)) {
            $cols[] = (string) $row['Field'];
        }
        mysqli_free_result($res);
    }
    return $cols;
}

$want = [
    'skip_followup' => 'skip_followup TINYINT(1) NOT NULL DEFAULT 0',
    'followup_skipped_at' => 'followup_skipped_at DATETIME NULL',
];
$cols = migrate_followup_columns($link);
$added = [];
foreach ($want as $col => $ddl) {
    if (in_array($col, $cols, true)) {
        continue;
    }
    if (!mysqli_query($link, 'ALTER TABLE trial_bookings ADD COLUMN ' . $ddl)) {
        fwrite(STDERR, 'ALTER failed for ' . $col . ': ' . mysqli_error($link) . "\n");
        exit(1);
    }
    $added[] = $col;
}
$cols = migrate_followup_columns($link);
$ok = in_array('skip_followup', $cols, true) && in_array('followup_skipped_at', $cols, true);
$res = mysqli_query($link, 'SELECT COUNT(*) AS total, SUM(skip_followup = 1) AS skipped FROM trial_bookings');
$counts = $res ? mysqli_fetch_assoc($res) : [];
echo json_encode([
    'success' => $ok,
    'added' => $added,
    'trial_bookings' => (int) ($counts['total'] ?? 0),
    'skip_followup_1' => (int) ($counts['skipped'] ?? 0),
], JSON_UNESCAPED_SLASHES) . PHP_EOL;
exit($ok ? 0 : 1);
