<?php
/**
 * Setup script for the homepage social proof ticker.
 * Run once as an admin to create the ticker_items table and seed default messages.
 */

require_once 'db_config.php';
require_once 'admin/admin_auth.php';

requireAdminAccess(['admin', 'coach']);

$messages = [];
$errors = [];

$create_sql = "CREATE TABLE IF NOT EXISTS ticker_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    message VARCHAR(255) NOT NULL,
    message_zh VARCHAR(255) DEFAULT NULL,
    icon VARCHAR(10) DEFAULT '⭐',
    is_active TINYINT(1) DEFAULT 1,
    sort_order INT DEFAULT 0,
    expires_at DATE DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

if (mysqli_query($link, $create_sql)) {
    $messages[] = 'ticker_items table created (or already exists).';
    @mysqli_query($link, 'ALTER TABLE ticker_items CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');

    $col_check = mysqli_query($link, "SHOW COLUMNS FROM ticker_items LIKE 'message_zh'");
    if ($col_check && mysqli_num_rows($col_check) === 0) {
        if (mysqli_query($link, 'ALTER TABLE ticker_items ADD COLUMN message_zh VARCHAR(255) NULL AFTER message')) {
            $messages[] = 'Added message_zh column for Chinese translations.';
        } else {
            $errors[] = 'Error adding message_zh column: ' . mysqli_error($link);
        }
    }
    if ($col_check) {
        mysqli_free_result($col_check);
    }
} else {
    $errors[] = 'Error creating ticker_items table: ' . mysqli_error($link);
}

if (empty($errors)) {
    $count_result = mysqli_query($link, 'SELECT COUNT(*) AS cnt FROM ticker_items');
    $row_count = $count_result ? (int) mysqli_fetch_assoc($count_result)['cnt'] : 0;
    if ($count_result) {
        mysqli_free_result($count_result);
    }

    if ($row_count === 0) {
        $seed_sql = "INSERT INTO ticker_items (message, message_zh, icon, sort_order) VALUES
            ('Kai won gold at the Marianas Open', 'Kai 在馬利亞納公開賽奪得金牌', '🥇', 1),
            ('New Saturday kids class now available', '全新週六兒童課程現已開放', '📅', 2),
            ('5-star reviewed on Google', 'Google 五星好評', '⭐', 3),
            ('Coach Dan — 3rd Degree BJJ Black Belt', 'Dan 教練 — 巴西柔術三段黑帶', '🥋', 4),
            ('Free trial class available — book today', '免費試聽課開放預約 — 立即預約', '🎯', 5)";

        if (mysqli_query($link, $seed_sql)) {
            $messages[] = 'Default ticker items inserted.';
        } else {
            $errors[] = 'Error inserting seed data: ' . mysqli_error($link);
        }
    } else {
        $messages[] = 'Seed data skipped — table already contains ' . $row_count . ' item(s).';
    }
}

mysqli_close($link);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ticker Setup — Catch Jiu Jitsu</title>
    <style>
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; max-width: 720px; margin: 50px auto; padding: 20px; background: #08080a; color: #e2e8f0; }
        .box { background: #111115; border: 1px solid rgba(255,255,255,0.08); border-radius: 12px; padding: 32px; }
        h1 { margin: 0 0 24px; font-size: 1.5rem; }
        .success { background: rgba(16,185,129,0.12); border: 1px solid rgba(16,185,129,0.35); color: #6ee7b7; padding: 12px 16px; border-radius: 8px; margin-bottom: 10px; }
        .error { background: rgba(239,68,68,0.12); border: 1px solid rgba(239,68,68,0.35); color: #fca5a5; padding: 12px 16px; border-radius: 8px; margin-bottom: 10px; }
        a { color: #a78bfa; }
    </style>
</head>
<body>
    <div class="box">
        <h1>Ticker Setup</h1>
        <?php foreach ($messages as $msg): ?>
            <div class="success"><?php echo htmlspecialchars($msg); ?></div>
        <?php endforeach; ?>
        <?php foreach ($errors as $err): ?>
            <div class="error"><?php echo htmlspecialchars($err); ?></div>
        <?php endforeach; ?>
        <?php if (empty($errors)): ?>
            <p style="margin-top: 20px; color: #94a3b8;">Setup complete. The homepage ticker is ready to use.</p>
        <?php endif; ?>
        <p style="margin-top: 24px;">
            <a href="admin/manage_ticker.php">Manage ticker items</a>
            &nbsp;·&nbsp;
            <a href="admin/admin_dashboard.php">Admin dashboard</a>
        </p>
    </div>
</body>
</html>
