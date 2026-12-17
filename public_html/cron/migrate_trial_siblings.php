<?php
/**
 * Idempotent CLI migration: siblings on a trial account.
 *
 *   php /var/www/html/cron/migrate_trial_siblings.php
 *
 * Creates trial_siblings (id, trial_member_id, name, age, created_at) and
 * trial_bookings.trial_sibling_id (NULL = the main trial person).
 * created_at is written by PHP (Asia/Taipei), not SQL NOW().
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

/**
 * @return list<string>
 */
function migrate_sib_columns(mysqli $link, string $table): array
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

function migrate_sib_table_exists(mysqli $link, string $table): bool
{
    $stmt = mysqli_prepare(
        $link,
        'SELECT COUNT(*) AS c FROM information_schema.TABLES
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?'
    );
    if (!$stmt) {
        return false;
    }
    mysqli_stmt_bind_param($stmt, 's', $table);
    mysqli_stmt_execute($stmt);
    $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);
    return ((int) ($row['c'] ?? 0)) > 0;
}

function migrate_sib_has_index(mysqli $link, string $table, string $index): bool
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

$ok = true;

if (migrate_sib_table_exists($link, 'trial_siblings')) {
    echo "skip table trial_siblings (exists)\n";
} else {
    $sql = 'CREATE TABLE trial_siblings (
        id INT NOT NULL AUTO_INCREMENT,
        trial_member_id INT NOT NULL,
        name VARCHAR(100) NOT NULL,
        age TINYINT UNSIGNED NOT NULL,
        created_at DATETIME NOT NULL,
        PRIMARY KEY (id),
        KEY idx_trial_siblings_member (trial_member_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci';
    if (!mysqli_query($link, $sql)) {
        fwrite(STDERR, 'FAIL trial_siblings: ' . mysqli_error($link) . "\n");
        $ok = false;
    } else {
        echo "created table trial_siblings\n";
    }
}

if (migrate_sib_table_exists($link, 'trial_bookings')) {
    $tb = migrate_sib_columns($link, 'trial_bookings');
    if (in_array('trial_sibling_id', $tb, true)) {
        echo "skip trial_bookings.trial_sibling_id (exists)\n";
    } else {
        if (!mysqli_query($link, 'ALTER TABLE trial_bookings ADD COLUMN trial_sibling_id INT NULL')) {
            fwrite(STDERR, 'FAIL trial_bookings.trial_sibling_id: ' . mysqli_error($link) . "\n");
            $ok = false;
        } else {
            echo "added trial_bookings.trial_sibling_id\n";
        }
    }
    if (migrate_sib_has_index($link, 'trial_bookings', 'idx_trial_bookings_sibling')) {
        echo "skip index idx_trial_bookings_sibling (exists)\n";
    } else {
        if (mysqli_query($link, 'ALTER TABLE trial_bookings ADD INDEX idx_trial_bookings_sibling (trial_sibling_id)')) {
            echo "added index idx_trial_bookings_sibling\n";
        } else {
            fwrite(STDERR, 'index idx_trial_bookings_sibling: ' . mysqli_error($link) . "\n");
            $ok = false;
        }
    }
} else {
    fwrite(STDERR, "trial_bookings table missing\n");
    $ok = false;
}

echo $ok ? "migration complete\n" : "migration finished with errors\n";
exit($ok ? 0 : 1);
