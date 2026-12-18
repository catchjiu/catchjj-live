<?php
/**
 * Idempotent CLI migration: classes.show_on_schedule (PIX-27 Active / Show toggles).
 *
 *   php /var/www/html/cron/migrate_class_show.php
 *
 * Adds classes.show_on_schedule TINYINT(1) NOT NULL DEFAULT 1.
 * Only when the column is first created, existing rows are initialised so the
 * public schedule does not change: active classes -> 1, inactive classes -> 0
 * (previously hidden classes stay hidden). Re-running never touches row values.
 *
 * Refuses HTTP.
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

function migrate_class_show_has_column(mysqli $link): bool
{
    $res = mysqli_query($link, "SHOW COLUMNS FROM classes LIKE 'show_on_schedule'");
    if (!$res) {
        return false;
    }
    $has = mysqli_num_rows($res) > 0;
    mysqli_free_result($res);
    return $has;
}

$ok = true;

if (migrate_class_show_has_column($link)) {
    echo "skip classes.show_on_schedule (exists)\n";
} else {
    if (!mysqli_query($link, 'ALTER TABLE classes ADD COLUMN show_on_schedule TINYINT(1) NOT NULL DEFAULT 1')) {
        fwrite(STDERR, 'FAIL add classes.show_on_schedule: ' . mysqli_error($link) . "\n");
        exit(1);
    }
    echo "added classes.show_on_schedule\n";
    if (!mysqli_query($link, 'UPDATE classes SET show_on_schedule = is_active')) {
        fwrite(STDERR, 'FAIL initialise show_on_schedule: ' . mysqli_error($link) . "\n");
        $ok = false;
    } else {
        echo 'initialised show_on_schedule = is_active for ' . mysqli_affected_rows($link) . " rows\n";
    }
}

$res = mysqli_query(
    $link,
    'SELECT is_active, show_on_schedule, COUNT(*) AS n FROM classes GROUP BY is_active, show_on_schedule ORDER BY is_active, show_on_schedule'
);
if ($res) {
    while ($row = mysqli_fetch_assoc($res)) {
        echo 'is_active=' . $row['is_active'] . ' show_on_schedule=' . $row['show_on_schedule'] . ' count=' . $row['n'] . "\n";
    }
    mysqli_free_result($res);
}

echo $ok ? "migration complete\n" : "migration finished with errors\n";
exit($ok ? 0 : 1);
