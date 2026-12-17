<?php
declare(strict_types=1);

require_once __DIR__ . '/db_config.php';
require_once __DIR__ . '/includes/trial_booking.php';
require_once __DIR__ . '/includes/trial_emails.php';
require_once __DIR__ . '/includes/trial_lang.php';

$token = trim((string) ($_GET['token'] ?? $_POST['token'] ?? ''));
$line = trial_line_url();
$result = null;
$preview = null;
$trialMemberId = null;
$savedLang = null;

if ($token !== '' && $link) {
    $preview = trial_booking_by_cancel_token($link, $token);
    if (is_array($preview)) {
        $trialMemberId = (int) ($preview['trial_member_id'] ?? 0) ?: null;
        if ($trialMemberId) {
            $owner = trial_fetch_member($link, $trialMemberId);
            $savedLang = is_array($owner) ? (string) ($owner['language'] ?? 'en') : null;
        }
    }
}

$lang = trial_apply_lang(
    isset($link) && $link instanceof mysqli ? $link : null,
    $trialMemberId,
    $savedLang
);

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

$attendeeNames = [];
if ($preview && $link && ($preview['status'] ?? '') === 'scheduled' && isset($owner) && is_array($owner)) {
    $attendeeNames = trial_email_attendee_names($link, array_merge($preview, [
        'first_name' => (string) ($owner['first_name'] ?? ''),
        'last_name' => (string) ($owner['last_name'] ?? ''),
    ]), $lang);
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
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;900&family=Noto+Sans+TC:wght@400;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/css/cjj-auth.css">
</head>
<body class="cjj-auth cjj-auth-page">
    <header class="cjj-auth-header">
        <a href="/" class="cjj-auth-brand">
            <img src="/small%20logo.png" alt="Catch Jiu Jitsu Academy" class="cjj-auth-logo" height="32" width="32" onerror="this.onerror=null;this.src='/logo.png';">
            <span class="cjj-auth-brand-text">Catch <span class="cjj-gold">Academy</span></span>
        </a>
        <div class="cjj-auth-header-actions">
            <?php echo trial_lang_pill_html($lang, trial_lang_toggle_url($lang === 'zh' ? 'en' : 'zh', ['token' => $token])); ?>
            <a href="/" class="cjj-auth-home"><?php echo $lang === 'zh' ? '首頁' : 'Home'; ?></a>
        </div>
    </header>
    <div class="cjj-auth-main">
        <div class="cjj-panel cjj-cancel-card">
            <h1 class="cjj-page-title"><?php echo htmlspecialchars($title, ENT_QUOTES, 'UTF-8'); ?></h1>
            <?php if ($ok || $failed): ?>
                <p class="cjj-cancel-copy"><?php echo htmlspecialchars((string) ($result['message'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></p>
                <?php if ($failed): ?>
                <a class="cjj-btn-line" href="<?php echo htmlspecialchars($line, ENT_QUOTES, 'UTF-8'); ?>">
                    LINE @catchjiujitsu
                </a>
                <?php endif; ?>
            <?php elseif (!$preview): ?>
                <p class="cjj-cancel-copy"><?php echo $lang === 'zh' ? '連結無效。' : 'This cancel link is invalid.'; ?></p>
            <?php else: ?>
                <p class="cjj-cancel-copy"><?php echo $lang === 'zh' ? '即將取消：' : 'You are about to cancel:'; ?></p>
                <?php if ($classLabel !== ''): ?>
                <p class="cjj-cancel-class"><?php echo htmlspecialchars($classLabel, ENT_QUOTES, 'UTF-8'); ?></p>
                <?php endif; ?>
                <?php if (count($attendeeNames) > 1): ?>
                <p class="cjj-cancel-copy"><?php echo ($lang === 'zh' ? '上課名單：' : 'Attending: ') . htmlspecialchars(implode($lang === 'zh' ? '、' : ', ', $attendeeNames), ENT_QUOTES, 'UTF-8'); ?></p>
                <?php endif; ?>
                <form method="POST" action="/trial-cancel.php">
                    <input type="hidden" name="token" value="<?php echo htmlspecialchars($token, ENT_QUOTES, 'UTF-8'); ?>">
                    <input type="hidden" name="lang" value="<?php echo htmlspecialchars($lang, ENT_QUOTES, 'UTF-8'); ?>">
                    <button type="submit" class="cjj-btn-danger">
                        <?php echo $lang === 'zh' ? '確認取消' : 'Confirm cancel'; ?>
                    </button>
                </form>
                <p class="cjj-cancel-fine"><?php echo $lang === 'zh'
                    ? '開課前 2 小時無法線上取消，請改用 LINE。'
                    : 'Online cancel closes 2 hours before class — message LINE instead.'; ?></p>
            <?php endif; ?>
            <p class="cjj-cancel-foot"><a class="cjj-link" href="/trial-dashboard.php"><?php echo $lang === 'zh' ? '返回體驗專區' : 'Trial dashboard'; ?></a></p>
        </div>
    </div>
</body>
</html>
