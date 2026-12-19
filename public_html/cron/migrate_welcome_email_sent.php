<?php
/**
 * Idempotent migration: users.welcome_email_sent_at DATETIME NULL.
 * CLI only:  php /var/www/html/cron/migrate_welcome_email_sent.php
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
$has = static function (mysqli $link): bool {
    $res = mysqli_query($link, "SHOW COLUMNS FROM users LIKE 'welcome_email_sent_at'");
    $ok = $res && mysqli_num_rows($res) > 0;
    if ($res) {
        mysqli_free_result($res);
    }
    return $ok;
};
$added = [];
if (!$has($link)) {
    if (!mysqli_query($link, 'ALTER TABLE users ADD COLUMN welcome_email_sent_at DATETIME NULL')) {
        fwrite(STDERR, 'ALTER failed: ' . mysqli_error($link) . "\n");
        exit(1);
    }
    $added[] = 'welcome_email_sent_at';
}
$ok = $has($link);
$res = mysqli_query($link, 'SELECT COUNT(*) AS total, SUM(welcome_email_sent_at IS NOT NULL) AS sent FROM users');
$c = $res ? mysqli_fetch_assoc($res) : [];
echo json_encode(['success' => $ok, 'added' => $added, 'users' => (int) ($c['total'] ?? 0), 'welcome_sent' => (int) ($c['sent'] ?? 0)]) . PHP_EOL;
exit($ok ? 0 : 1);
