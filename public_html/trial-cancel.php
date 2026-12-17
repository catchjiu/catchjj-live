<?php
declare(strict_types=1);

require_once __DIR__ . '/db_config.php';
require_once __DIR__ . '/includes/trial_booking.php';
require_once __DIR__ . '/includes/trial_emails.php';

$token = trim((string) ($_GET['token'] ?? $_POST['token'] ?? ''));
$lang = (($_GET['lang'] ?? $_POST['lang'] ?? 'en') === 'zh') ? 'zh' : 'en';
$line = trial_line_url();
$result = null;
$preview = null;

if ($token !== '' && $link) {
    $preview = trial_booking_by_cancel_token($link, $token);
}

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $result = ($token !== '' && $link)
        ? trial_cancel_by_token($link, $token, $lang)
        : ['ok' => false, 'message' => $lang === 'zh' ? '缺少取消連結。' : 'Missing cancel link.'];
}

$alreadyCancelled = is_array($preview) && (($preview['status'] ?? '') === 'cancelled');
$ok = is_array($result) && !empty($result['ok']);
$failed = is_array($result) && empty($result['ok']);
if ($alreadyCancelled && !$ok && !$failed) {
    $result = ['ok' => false, 'message' => $lang === 'zh' ? '此預約已取消。' : 'This booking is already cancelled.'];
    $failed = true;
}

if ($ok) {
    $title = $lang === 'zh' ? '預約已取消' : 'Booking cancelled';
} elseif ($failed) {
    $title = $lang === 'zh' ? '無法取消' : 'Could not cancel';
} else {
    $title = $lang === 'zh' ? '確認取消體驗課' : 'Cancel this trial class?';
}

$classLabel = '';
if ($preview) {
    $classLabel = ($lang === 'zh' && !empty($preview['name_zh'])) ? (string) $preview['name_zh'] : (string) ($preview['name'] ?? '');
    if (!empty($preview['booking_date']) && !empty($preview['start_time'])) {
        $classLabel .= ' — ' . trial_format_when($preview, $lang);
    }
}
?>
<!DOCTYPE html>
<html lang="<?php echo $lang === 'zh' ? 'zh-Hant' : 'en'; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($title, ENT_QUOTES, 'UTF-8'); ?> — Catch Jiu Jitsu</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;900&display=swap" rel="stylesheet">
    <style>body { font-family: Inter, sans-serif; }</style>
</head>
<body class="bg-slate-50 min-h-screen flex items-center justify-center p-6">
    <div class="max-w-md w-full bg-white rounded-2xl shadow-xl p-8 text-center">
        <h1 class="text-2xl font-black text-slate-900 mb-3"><?php echo htmlspecialchars($title, ENT_QUOTES, 'UTF-8'); ?></h1>
        <?php if ($ok || $failed): ?>
            <p class="text-slate-600 mb-6"><?php echo htmlspecialchars((string) ($result['message'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></p>
            <?php if ($failed): ?>
            <a class="inline-block text-white font-semibold rounded-lg px-5 py-3" style="background:#06C755" href="<?php echo htmlspecialchars($line, ENT_QUOTES, 'UTF-8'); ?>">
                LINE @catchjiujitsu
            </a>
            <?php endif; ?>
        <?php elseif (!$preview): ?>
            <p class="text-slate-600 mb-6"><?php echo $lang === 'zh' ? '連結無效。' : 'This cancel link is invalid.'; ?></p>
        <?php else: ?>
            <p class="text-slate-600 mb-2"><?php echo $lang === 'zh' ? '即將取消：' : 'You are about to cancel:'; ?></p>
            <?php if ($classLabel !== ''): ?>
            <p class="text-slate-900 font-semibold mb-6"><?php echo htmlspecialchars($classLabel, ENT_QUOTES, 'UTF-8'); ?></p>
            <?php endif; ?>
            <form method="POST" action="/trial-cancel.php">
                <input type="hidden" name="token" value="<?php echo htmlspecialchars($token, ENT_QUOTES, 'UTF-8'); ?>">
                <input type="hidden" name="lang" value="<?php echo htmlspecialchars($lang, ENT_QUOTES, 'UTF-8'); ?>">
                <button type="submit" class="w-full text-white bg-red-600 hover:bg-red-700 font-semibold rounded-lg px-5 py-3">
                    <?php echo $lang === 'zh' ? '確認取消' : 'Confirm cancel'; ?>
                </button>
            </form>
            <p class="text-xs text-slate-500 mt-3"><?php echo $lang === 'zh'
                ? '開課前 2 小時無法線上取消，請改用 LINE。'
                : 'Online cancel closes 2 hours before class — message LINE instead.'; ?></p>
        <?php endif; ?>
        <p class="mt-6"><a class="text-violet-600 font-medium" href="/trial-dashboard.php"><?php echo $lang === 'zh' ? '返回體驗專區' : 'Trial dashboard'; ?></a></p>
    </div>
</body>
</html>
