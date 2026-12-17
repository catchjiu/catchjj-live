<?php
/**
 * Idempotent CLI migration for self-serve trial signup/booking columns.
 *
 *   php /var/www/html/cron/migrate_trial_self_serve.php
 *
 * Refuses HTTP. Dates for the past-booking email stamp are computed in PHP
 * (Asia/Taipei), not SQL NOW()/CURDATE().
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

/**
 * @return list<string>
 */
function migrate_existing_columns(mysqli $link, string $table): array
{
    $cols = [];
    $safe = str_replace('`', '', $table);
    $res = mysqli_query($link, 'SHOW COLUMNS FROM `' . $safe . '`');
    if ($res) {
        while ($row = mysqli_fetch_assoc($res)) {
            $cols[] = (string) $row['Field'];
        }
        mysqli_free_result($res);
    }
    return $cols;
}

function migrate_has_index(mysqli $link, string $table, string $index): bool
{
    $safe = str_replace('`', '', $table);
    $res = mysqli_query($link, 'SHOW INDEX FROM `' . $safe . '`');
    if (!$res) {
        return false;
    }
    while ($row = mysqli_fetch_assoc($res)) {
        if (($row['Key_name'] ?? '') === $index) {
            mysqli_free_result($res);
            return true;
        }
    }
    mysqli_free_result($res);
    return false;
}

function migrate_add_column(mysqli $link, string $table, string $column, string $ddl, array $existing): bool
{
    if (in_array($column, $existing, true)) {
        echo "skip {$table}.{$column} (exists)\n";
        return true;
    }
    $sql = 'ALTER TABLE `' . str_replace('`', '', $table) . '` ADD COLUMN ' . $ddl;
    if (!mysqli_query($link, $sql)) {
        fwrite(STDERR, "FAIL {$table}.{$column}: " . mysqli_error($link) . "\n");
        return false;
    }
    echo "added {$table}.{$column}\n";
    return true;
}

$ok = true;

$users = migrate_existing_columns($link, 'users');
$ok = migrate_add_column(
    $link,
    'users',
    'phone_number',
    'phone_number VARCHAR(32) NULL',
    $users
) && $ok;

$tm = migrate_existing_columns($link, 'trial_members');
$tmAdds = [
    'password_hash' => 'password_hash VARCHAR(255) NULL',
    'dob' => 'dob DATE NULL',
    'gender' => 'gender VARCHAR(16) NULL',
    'belt_color' => "belt_color VARCHAR(50) NULL DEFAULT 'White'",
    'address' => 'address TEXT NULL',
    'chinese_name' => 'chinese_name VARCHAR(100) NULL',
    'waiver_acceptance' => 'waiver_acceptance TINYINT(1) NOT NULL DEFAULT 0',
    'profile_picture_url' => 'profile_picture_url VARCHAR(255) NULL',
];
foreach ($tmAdds as $col => $ddl) {
    $ok = migrate_add_column($link, 'trial_members', $col, $ddl, $tm) && $ok;
    if (!in_array($col, $tm, true)) {
        $tm[] = $col;
    }
}

$tb = migrate_existing_columns($link, 'trial_bookings');
$tbAdds = [
    'cancel_token' => 'cancel_token VARCHAR(64) NULL',
    'confirmation_sent_at' => 'confirmation_sent_at DATETIME NULL',
    'reminder_sent_at' => 'reminder_sent_at DATETIME NULL',
    'followup_sent_at' => 'followup_sent_at DATETIME NULL',
    'cancelled_at' => 'cancelled_at DATETIME NULL',
];
foreach ($tbAdds as $col => $ddl) {
    $ok = migrate_add_column($link, 'trial_bookings', $col, $ddl, $tb) && $ok;
    if (!in_array($col, $tb, true)) {
        $tb[] = $col;
    }
}

if (!migrate_has_index($link, 'trial_bookings', 'uq_trial_bookings_cancel_token')) {
    if (mysqli_query($link, 'ALTER TABLE trial_bookings ADD UNIQUE INDEX uq_trial_bookings_cancel_token (cancel_token)')) {
        echo "added unique index uq_trial_bookings_cancel_token\n";
    } else {
        fwrite(STDERR, 'index uq_trial_bookings_cancel_token: ' . mysqli_error($link) . "\n");
        $ok = false;
    }
} else {
    echo "skip index uq_trial_bookings_cancel_token (exists)\n";
}

$tb = migrate_existing_columns($link, 'trial_bookings');
$stampCols = ['confirmation_sent_at', 'reminder_sent_at', 'followup_sent_at'];
$presentStamp = array_values(array_filter($stampCols, static fn($c) => in_array($c, $tb, true)));
if ($presentStamp !== []) {
    $tz = new DateTimeZone('Asia/Taipei');
    $nowTaipei = new DateTimeImmutable('now', $tz);
    $today = $nowTaipei->format('Y-m-d');
    $stamp = $nowTaipei->format('Y-m-d H:i:s');
    $sets = [];
    foreach ($presentStamp as $col) {
        $sets[] = '`' . str_replace('`', '', $col) . '` = COALESCE(`' . str_replace('`', '', $col) . '`, ?)';
    }
    $sql = 'UPDATE trial_bookings SET ' . implode(', ', $sets) . ' WHERE booking_date < ?';
    $stmt = mysqli_prepare($link, $sql);
    if ($stmt) {
        $types = str_repeat('s', count($presentStamp)) . 's';
        $params = array_fill(0, count($presentStamp), $stamp);
        $params[] = $today;
        mysqli_stmt_bind_param($stmt, $types, ...$params);
        if (!mysqli_stmt_execute($stmt)) {
            fwrite(STDERR, 'stamp past booking emails: ' . mysqli_stmt_error($stmt) . "\n");
            $ok = false;
        } else {
            echo 'stamped sent_at on ' . mysqli_stmt_affected_rows($stmt) . " past trial_bookings (booking_date < {$today} Taipei)\n";
        }
        mysqli_stmt_close($stmt);
    } else {
        fwrite(STDERR, 'stamp past booking emails prepare: ' . mysqli_error($link) . "\n");
        $ok = false;
    }
}

echo $ok ? "migration complete\n" : "migration finished with errors\n";
exit($ok ? 0 : 1);
