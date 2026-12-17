<?php
declare(strict_types=1);

require_once __DIR__ . '/db_config.php';
require_once __DIR__ . '/includes/trial_auth.php';
require_once __DIR__ . '/includes/trial_booking.php';
require_once __DIR__ . '/includes/trial_emails.php';
require_once __DIR__ . '/includes/trial_lang.php';

$trialId = trial_require_login();
$member = trial_fetch_member($link, $trialId);
if (!$member) {
    destroySession();
    header('Location: /login.php');
    exit;
}
$lang = trial_apply_lang($link, $trialId, (string) ($member['language'] ?? 'en'));
$member['language'] = $lang;
$memberType = (string) ($member['member_type'] ?? 'adult');

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && !empty($_POST['action'])) {
    header('Content-Type: application/json; charset=UTF-8');
    if (!trial_csrf_ok((string) ($_POST['csrf'] ?? ''))) {
        echo json_encode(['ok' => false, 'message' => $lang === 'zh' ? '請重新整理頁面後再試。' : 'Please refresh the page and try again.']);
        exit;
    }
    $action = (string) $_POST['action'];
    if ($action === 'book_class') {
        $result = trial_book_class(
            $link,
            $trialId,
            (int) ($_POST['class_id'] ?? 0),
            (string) ($_POST['booking_date'] ?? ''),
            $lang
        );
        if (!empty($result['ok']) && !empty($result['booking_id'])) {
            trial_send_booking_emails($link, (int) $result['booking_id']);
            $result['message'] = $lang === 'zh' ? '體驗課已預約，確認信已寄出。' : 'Trial class booked. Check your email for the confirmation.';
        }
        echo json_encode($result);
        exit;
    }
    if ($action === 'cancel_booking') {
        echo json_encode(trial_cancel_booking($link, (int) ($_POST['booking_id'] ?? 0), $trialId, $lang));
        exit;
    }
    echo json_encode(['ok' => false, 'message' => 'Unknown action']);
    exit;
}

$existing = trial_existing_non_cancelled($link, $trialId);
$slots = $existing ? [] : trial_list_bookable_slots($link, $memberType);
$name = trim(($member['first_name'] ?? '') . ' ' . ($member['last_name'] ?? ''));
$first = htmlspecialchars(explode(' ', $name)[0] ?: 'there', ENT_QUOTES, 'UTF-8');
$canCancel = $existing && trial_can_cancel_slot((string) $existing['booking_date'], (string) $existing['start_time']);
?>
<!DOCTYPE html>
<html lang="<?php echo $lang === 'zh' ? 'zh-Hant' : 'en'; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $lang === 'zh' ? '體驗專區' : 'Trial dashboard'; ?> — Catch Academy</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;900&family=Noto+Sans+TC:wght@400;700&display=swap" rel="stylesheet">
    <style>
        :root { --bg:#04040a; --ink:#e8e8f4; --gold:#d4af37; --line:rgba(255,255,255,0.065); }
        body { font-family: Inter, 'Noto Sans TC', sans-serif; background: var(--bg); color: var(--ink); min-height: 100vh; }
        .font-display { font-weight: 900; letter-spacing: -0.04em; text-transform: uppercase; }
        .dash-card { border-radius: 1.25rem; border: 1px solid var(--line); background: linear-gradient(165deg, rgba(22,22,40,0.62), rgba(8,8,17,0.92)); }
        .dash-brand-logo { height: 2rem; width: 2rem; object-fit: contain; flex-shrink: 0; filter: brightness(0) invert(1); }
        .cjj-lang-pill {
            display: inline-flex; align-items: center; justify-content: center;
            min-height: 44px; min-width: 44px; padding: 0.35rem 0.8rem;
            border-radius: 0.65rem; font-size: 0.6875rem; font-weight: 700;
            letter-spacing: 0.04em; text-decoration: none; line-height: 1;
            border: 1px solid rgba(212,175,55,0.35); background: rgba(212,175,55,0.08);
            color: #e8c97e;
        }
        .cjj-lang-pill:hover, .cjj-lang-pill:focus-visible {
            background: rgba(212,175,55,0.14); border-color: rgba(212,175,55,0.5);
            color: #f5e3b0; outline: none;
        }
    </style>
</head>
<body class="min-h-screen">
<header class="border-b border-white/10 px-4 py-4 flex items-center justify-between max-w-6xl mx-auto">
    <a href="/" class="flex items-center gap-3" aria-label="<?php echo $lang === 'zh' ? 'Catch 柔術學院 — 首頁' : 'Catch Jiu Jitsu Academy — Home'; ?>">
        <img src="/small%20logo.png" alt="" class="dash-brand-logo" height="32" width="32" onerror="this.onerror=null;this.src='/logo.png';">
        <div>
            <div class="font-display text-lg text-slate-50">Catch <span class="text-amber-300">Academy</span></div>
            <div class="text-[10px] uppercase tracking-[0.3em] text-slate-500"><?php echo $lang === 'zh' ? '體驗專區' : 'Trial portal'; ?></div>
        </div>
    </a>
    <div class="flex items-center gap-3 text-sm">
        <span class="text-slate-400 hidden sm:inline"><?php echo htmlspecialchars($name, ENT_QUOTES, 'UTF-8'); ?></span>
        <?php echo trial_lang_pill_html($lang); ?>
        <a href="/logout.php" class="text-red-400 hover:text-red-300 min-h-[44px] inline-flex items-center"><?php echo $lang === 'zh' ? '登出' : 'Log out'; ?></a>
    </div>
</header>

<main class="max-w-6xl mx-auto px-4 py-8">
    <p class="text-xs uppercase tracking-[0.2em] text-amber-400/80 mb-2"><?php echo $lang === 'zh' ? '免費體驗課' : 'Free trial class'; ?></p>
    <h1 class="font-display text-4xl text-slate-50 mb-8"><?php echo $lang === 'zh' ? '你好，' : 'Hello,'; ?> <?php echo $first; ?></h1>

    <section class="dash-card p-6 mb-10">
        <h2 class="font-display text-2xl text-slate-50 mb-4"><?php echo $lang === 'zh' ? '我的體驗預約' : 'My trial booking'; ?></h2>
        <?php if (!$existing): ?>
            <p class="text-slate-400"><?php echo $lang === 'zh' ? '您還沒有預約。每人限一堂體驗課。' : 'You have not booked yet. One trial class per person.'; ?></p>
        <?php else:
            $cn = ($lang === 'zh' && !empty($existing['name_zh'])) ? $existing['name_zh'] : $existing['name'];
            $when = trial_format_when($existing, $lang);
            ?>
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                <div>
                    <p class="text-xl font-semibold text-slate-50"><?php echo htmlspecialchars((string) $cn, ENT_QUOTES, 'UTF-8'); ?></p>
                    <p class="text-slate-400 text-sm mt-1"><?php echo htmlspecialchars($when, ENT_QUOTES, 'UTF-8'); ?></p>
                    <p class="text-slate-500 text-xs mt-2"><?php echo htmlspecialchars(trial_gym_address(), ENT_QUOTES, 'UTF-8'); ?></p>
                </div>
                <?php if ($canCancel): ?>
                <button type="button" id="cancel-booking" data-booking-id="<?php echo (int) $existing['id']; ?>"
                    class="px-4 py-2 rounded-lg bg-red-500/10 text-red-400 border border-red-500/30 text-sm font-semibold">
                    <?php echo $lang === 'zh' ? '取消預約' : 'Cancel booking'; ?>
                </button>
                <?php else: ?>
                <p class="text-sm text-amber-300"><?php echo $lang === 'zh'
                    ? '開課前 2 小時無法線上取消。請用 LINE @catchjiujitsu 聯絡我們。'
                    : 'Online cancel is closed within 2 hours of class. Message LINE @catchjiujitsu.'; ?></p>
                <?php endif; ?>
            </div>
        <?php endif; ?>
        <p id="flash" class="hidden mt-4 text-sm"></p>
    </section>

    <?php if (!$existing): ?>
    <section>
        <h2 class="font-display text-2xl text-slate-50 mb-2"><?php echo $lang === 'zh' ? '本週與下週可預約課程' : 'This week and next week'; ?></h2>
        <p class="text-slate-500 text-sm mb-6"><?php echo $lang === 'zh'
            ? '僅柔術課。兒童限週三、週五、週六。每堂最多 2 位體驗學員。'
            : 'Jiu jitsu only. Kids: Wednesday, Friday and Saturday. Max 2 trial students per class.'; ?></p>
        <?php
        $byDay = [];
        foreach ($slots as $slot) {
            $byDay[$slot['booking_date']][] = $slot;
        }
        if (!$byDay): ?>
            <div class="dash-card p-8 text-center text-slate-500"><?php echo $lang === 'zh' ? '目前沒有可預約的課程。' : 'No bookable classes right now.'; ?></div>
        <?php else:
            foreach ($byDay as $date => $daySlots):
                $label = trial_format_date_label((string) $date, $lang);
                ?>
                <h3 class="text-sm uppercase tracking-widest text-slate-500 mt-8 mb-3"><?php echo htmlspecialchars($label, ENT_QUOTES, 'UTF-8'); ?></h3>
                <div class="space-y-3">
                <?php foreach ($daySlots as $slot):
                    $c = $slot['class'];
                    $cn = ($lang === 'zh' && !empty($c['name_zh'])) ? $c['name_zh'] : $c['name'];
                    $time = date('H:i', strtotime($c['start_time'])) . '–' . date('H:i', strtotime($c['end_time']));
                    ?>
                    <div class="dash-card p-4 sm:p-5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                        <div>
                            <p class="font-semibold text-slate-50"><?php echo htmlspecialchars((string) $cn, ENT_QUOTES, 'UTF-8'); ?></p>
                            <p class="text-xs text-slate-500 mt-1"><?php echo htmlspecialchars($time, ENT_QUOTES, 'UTF-8'); ?>
                                · <?php echo (int) $slot['trial_spots_left']; ?>/2 <?php echo $lang === 'zh' ? '體驗名額' : 'trial spots'; ?></p>
                        </div>
                        <?php if ($slot['is_full']): ?>
                            <span class="text-xs text-slate-500"><?php echo $lang === 'zh' ? '額滿' : 'Full'; ?></span>
                        <?php else: ?>
                            <button type="button" class="book-btn text-xs font-semibold px-4 py-2 rounded-lg bg-violet-600 text-white"
                                data-class-id="<?php echo (int) $slot['class_id']; ?>"
                                data-booking-date="<?php echo htmlspecialchars($slot['booking_date'], ENT_QUOTES, 'UTF-8'); ?>">
                                <?php echo $lang === 'zh' ? '預約' : 'Book'; ?>
                            </button>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
                </div>
            <?php endforeach;
        endif; ?>
    </section>
    <?php endif; ?>
</main>
<script>
const zh = <?php echo $lang === 'zh' ? 'true' : 'false'; ?>;
const csrf = <?php echo json_encode(trial_csrf_token(), JSON_UNESCAPED_SLASHES); ?>;
const flash = document.getElementById('flash');
function show(msg, ok) {
    flash.textContent = msg;
    flash.className = 'mt-4 text-sm ' + (ok ? 'text-emerald-400' : 'text-red-400');
    flash.classList.remove('hidden');
}
async function post(body) {
    body.csrf = csrf;
    const data = new URLSearchParams(body);
    const res = await fetch('/trial-dashboard.php', { method: 'POST', body: data, credentials: 'same-origin' });
    return res.json();
}
document.querySelectorAll('.book-btn').forEach(btn => {
    btn.addEventListener('click', async () => {
        if (!confirm(zh ? '確定預約這堂體驗課？每人僅能預約一次。' : 'Book this trial class? You can only book one.')) return;
        btn.disabled = true;
        const out = await post({ action: 'book_class', class_id: btn.dataset.classId, booking_date: btn.dataset.bookingDate });
        show(out.message || (out.ok ? (zh ? '已預約' : 'Booked') : (zh ? '失敗' : 'Failed')), !!out.ok);
        if (out.ok) setTimeout(() => location.reload(), 800);
        else btn.disabled = false;
    });
});
const cancelBtn = document.getElementById('cancel-booking');
if (cancelBtn) {
    cancelBtn.addEventListener('click', async () => {
        if (!confirm(zh ? '確定取消這堂體驗課？' : 'Cancel this trial class?')) return;
        const out = await post({ action: 'cancel_booking', booking_id: cancelBtn.dataset.bookingId });
        show(out.message || '', !!out.ok);
        if (out.ok) setTimeout(() => location.reload(), 800);
    });
}
</script>
</body>
</html>
