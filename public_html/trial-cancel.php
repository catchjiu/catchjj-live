<?php
declare(strict_types=1);

require_once __DIR__ . '/db_config.php';
require_once __DIR__ . '/includes/trial_booking.php';
require_once __DIR__ . '/includes/trial_emails.php';

$token = trim((string) ($_GET['token'] ?? $_POST['token'] ?? ''));
$lang = (($_GET['lang'] ?? $_POST['lang'] ?? 'en') === 'zh') ? 'zh' : 'en';
$result = ['ok' => false, 'message' => $lang === 'zh' ? '缺少取消連結。' : 'Missing cancel link.'];

if ($token !== '' && $link) {
    $result = trial_cancel_by_token($link, $token, $lang);
}

$ok = !empty($result['ok']);
$title = $ok
    ? ($lang === 'zh' ? '預約已取消' : 'Booking cancelled')
    : ($lang === 'zh' ? '無法取消' : 'Could not cancel');
$line = trial_line_url();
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
        <p class="text-slate-600 mb-6"><?php echo htmlspecialchars((string) $result['message'], ENT_QUOTES, 'UTF-8'); ?></p>
        <?php if (!$ok): ?>
        <a class="inline-block text-white font-semibold rounded-lg px-5 py-3" style="background:#06C755" href="<?php echo htmlspecialchars($line, ENT_QUOTES, 'UTF-8'); ?>">
            LINE @catchjiujitsu
        </a>
        <?php endif; ?>
        <p class="mt-6"><a class="text-violet-600 font-medium" href="/trial-dashboard.php"><?php echo $lang === 'zh' ? '返回體驗專區' : 'Trial dashboard'; ?></a></p>
    </div>
</body>
</html>
