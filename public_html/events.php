<?php
ini_set('display_errors', 0);
ini_set('display_startup_errors', 0);
error_reporting(0);

require_once "session_middleware.php";
require_once "db_config.php";
require_once "includes/event_registration_helpers.php";
ensureSessionStarted();
if (is_readable(__DIR__ . '/includes/member_lang_helpers.php')) {
    require_once "includes/member_lang_helpers.php";
} else {
    function normalize_member_lang($lang) { return in_array($lang, ['en', 'zh', 'ja'], true) ? $lang : 'en'; }
    function member_lang_html_attr($lang) { return $lang === 'zh' ? 'zh-Hant' : ($lang === 'ja' ? 'ja' : 'en'); }
    function fetch_member_default_language($link, $user_id) { return 'en'; }
    function member_lang_script_tags() { return ''; }
}

if (!function_exists('member_page_default_lang')) {
    function member_page_default_lang($link, $user_id)
    {
        if (isset($_SESSION['lang']) && $_SESSION['lang'] !== '') {
            return function_exists('normalize_member_lang')
                ? normalize_member_lang($_SESSION['lang'])
                : $_SESSION['lang'];
        }
        if (function_exists('fetch_member_default_language') && $user_id > 0) {
            return fetch_member_default_language($link, $user_id);
        }
        return 'en';
    }
}

// --- AJAX HANDLER ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    validateSessionForAjax();
    header('Content-Type: application/json');

    $user_id = getCurrentUserId();
    $action = $_POST['action'];
    ensureEventRegistrationPaymentColumns($link);

    if ($action === 'register_event' || $action === 'submit_event_payment') {
        $event_id = (int) ($_POST['event_id'] ?? 0);
        $payment_method = $_POST['payment_method'] ?? '';
        $last_five = $_POST['last_five'] ?? '';

        if ($event_id <= 0) {
            echo json_encode(['success' => false, 'message' => 'Invalid event.']);
            exit;
        }

        $capacity_sql = "SELECT e.capacity, e.price, COUNT(er.id) as current_registrations
                         FROM events e
                         LEFT JOIN event_registrations er ON e.id = er.event_id
                         WHERE e.id = ? AND e.is_active = 1
                         GROUP BY e.id";
        $stmt_cap = mysqli_prepare($link, $capacity_sql);
        mysqli_stmt_bind_param($stmt_cap, "i", $event_id);
        mysqli_stmt_execute($stmt_cap);
        $event_info = null;
        if (function_exists('mysqli_stmt_get_result')) {
            $cap_result = mysqli_stmt_get_result($stmt_cap);
            if ($cap_result) {
                $event_info = mysqli_fetch_assoc($cap_result);
            }
        } else {
            $capacity = null;
            $price = null;
            $current_registrations = null;
            mysqli_stmt_bind_result($stmt_cap, $capacity, $price, $current_registrations);
            if (mysqli_stmt_fetch($stmt_cap)) {
                $event_info = [
                    'capacity' => $capacity,
                    'price' => $price,
                    'current_registrations' => $current_registrations,
                ];
            }
        }
        mysqli_stmt_close($stmt_cap);

        if (!$event_info) {
            echo json_encode(['success' => false, 'message' => 'Event not found or no longer available.']);
            exit;
        }

        $require_payment = ((float) $event_info['price']) > 0;
        $validated = validateEventPaymentSelection($payment_method, $last_five, $require_payment);
        if (!$validated['ok']) {
            echo json_encode(['success' => false, 'message' => $validated['message']]);
            exit;
        }

        $method_val = $validated['payment_method'] ?? '';
        $last_five_val = $validated['last_five'] ?? '';

        if ($action === 'submit_event_payment') {
            $update_sql = "UPDATE event_registrations
                           SET payment_method = ?, last_five = ?, payment_submitted_at = NOW()
                           WHERE user_id = ? AND event_id = ? AND payment_status <> 'paid'";
            $stmt_update = mysqli_prepare($link, $update_sql);
            mysqli_stmt_bind_param($stmt_update, "ssii", $method_val, $last_five_val, $user_id, $event_id);
            if (mysqli_stmt_execute($stmt_update) && mysqli_stmt_affected_rows($stmt_update) > 0) {
                echo json_encode(['success' => true, 'message' => eventRegistrationSuccessMessage($method_val)]);
            } else {
                echo json_encode(['success' => false, 'message' => 'Could not update payment details. You may already be marked as paid.']);
            }
            mysqli_stmt_close($stmt_update);
            mysqli_close($link);
            exit;
        }

        if ($event_info['current_registrations'] >= $event_info['capacity']) {
            echo json_encode(['success' => false, 'message' => 'This event is already full.']);
            exit;
        }

        $insert_sql = "INSERT INTO event_registrations (user_id, event_id, payment_status, payment_method, last_five, payment_submitted_at)
                       VALUES (?, ?, 'unpaid', ?, ?, NOW())";
        $stmt_insert = mysqli_prepare($link, $insert_sql);
        mysqli_stmt_bind_param($stmt_insert, "iiss", $user_id, $event_id, $method_val, $last_five_val);

        if (mysqli_stmt_execute($stmt_insert)) {
            echo json_encode(['success' => true, 'message' => eventRegistrationSuccessMessage($method_val)]);
        } else {
            if (mysqli_errno($link) == 1062) {
                echo json_encode(['success' => false, 'message' => 'You are already registered for this event.']);
            } else {
                echo json_encode(['success' => false, 'message' => 'An error occurred. Please try again.']);
            }
        }
        mysqli_stmt_close($stmt_insert);
    }
    mysqli_close($link);
    exit;
}
// --- END AJAX HANDLER ---

// --- Page Security & Data Fetching ---
requireLogin();
$user_id = getCurrentUserId();
ensureEventRegistrationPaymentColumns($link);

$sql = "
    SELECT 
        e.*,
        (SELECT COUNT(*) FROM event_registrations WHERE event_id = e.id) as current_registrations,
        er.id as user_registration_id,
        er.payment_status as user_payment_status,
        er.payment_method as user_payment_method,
        er.last_five as user_last_five
    FROM events e
    LEFT JOIN event_registrations er ON e.id = er.event_id AND er.user_id = ?
    WHERE e.is_active = 1 AND e.event_date >= CURDATE()
    ORDER BY e.event_date, e.event_time
";
$bank = getEventBankTransferDetails();
$events = [];
$stmt = mysqli_prepare($link, $sql);
if ($stmt) {
    mysqli_stmt_bind_param($stmt, "i", $user_id);
    if (mysqli_stmt_execute($stmt) && function_exists('mysqli_stmt_get_result')) {
        $result = mysqli_stmt_get_result($stmt);
        if ($result) {
            $events = mysqli_fetch_all($result, MYSQLI_ASSOC) ?: [];
        }
    }
    mysqli_stmt_close($stmt);
}
$member_default_lang = member_page_default_lang($link, isset($_SESSION['id']) ? (int) $_SESSION['id'] : 0);
mysqli_close($link);
?>
<!DOCTYPE html>
<html lang="<?php echo member_lang_html_attr($member_default_lang); ?>">
<head>
    <meta charset="UTF-8">
    <title>Seminars & Events - Catch Jiu Jitsu</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;900&display=swap" rel="stylesheet">
    <style>
        *,*::before,*::after{box-sizing:border-box}
        body{font-family:'Inter',sans-serif;background:#08080a;color:#e2e8f0;min-height:100vh}
        .top-nav{background:rgba(8,8,10,.92);backdrop-filter:blur(12px);border-bottom:1px solid rgba(255,255,255,.06)}
        .nav-link{padding:5px 12px;border-radius:8px;font-size:13px;font-weight:500;color:#64748b;transition:all .15s;text-decoration:none;white-space:nowrap}
        .nav-link:hover{color:#e2e8f0;background:rgba(255,255,255,.05)}
        .nav-link.active{color:#fff;background:rgba(124,58,237,.15)}
        .dark-card{background:#111115;border:1px solid rgba(255,255,255,.06);border-radius:14px;overflow:hidden;display:flex;flex-direction:column}
        .btn-primary{background:#7c3aed;color:#fff;border:none;border-radius:8px;padding:10px 20px;font-size:14px;font-weight:700;cursor:pointer;width:100%;transition:background .15s}
        .btn-primary:hover{background:#6d28d9}
        .btn-ghost{background:rgba(255,255,255,.06);color:#94a3b8;border:1px solid rgba(255,255,255,.08);border-radius:8px;padding:7px 16px;font-size:13px;font-weight:600;cursor:pointer;text-decoration:none;display:inline-flex;align-items:center;transition:all .15s}
        .btn-ghost:hover{background:rgba(255,255,255,.1);color:#e2e8f0}
        .btn-secondary{background:rgba(255,255,255,.06);color:#e2e8f0;border:1px solid rgba(255,255,255,.08);border-radius:8px;padding:10px 20px;font-size:14px;font-weight:700;cursor:pointer;width:100%;transition:all .15s}
        .btn-secondary:hover{background:rgba(255,255,255,.1)}
        .payment-btn{background:rgba(255,255,255,.04);color:#cbd5e1;border:1px solid rgba(255,255,255,.1);border-radius:10px;padding:12px 8px;font-size:13px;font-weight:600;cursor:pointer;transition:all .15s;width:100%}
        .payment-btn:hover{border-color:rgba(167,139,250,.4)}
        .payment-btn.active{background:rgba(124,58,237,.22);color:#fff;border-color:rgba(124,58,237,.55)}
        ::-webkit-scrollbar{width:5px}::-webkit-scrollbar-track{background:#111115}::-webkit-scrollbar-thumb{background:#2d2d3a;border-radius:3px}::-webkit-scrollbar-thumb:hover{background:#7c3aed}
        .modal-overlay{position:fixed;inset:0;background:rgba(0,0,0,.8);backdrop-filter:blur(4px);z-index:50;display:flex;align-items:center;justify-content:center;padding:16px}
    </style>
</head>
<body>

<!-- NAV -->
<nav class="top-nav sticky top-0 z-40 h-12 flex items-center">
    <div class="max-w-screen-xl mx-auto px-5 w-full flex items-center justify-between">
        <a href="dashboard.php" class="flex items-center gap-1.5 text-slate-400 hover:text-white text-sm font-medium transition-colors">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
            Dashboard
        </a>
        <div class="hidden md:flex items-center gap-0.5">
            <a href="technique_of_the_week.php" class="nav-link lang" data-lang-en="Instructional" data-lang-zh="教學">Instructional</a>
            <a href="news.php" class="nav-link lang" data-lang-en="News" data-lang-zh="最新消息">News</a>
            <a href="blog.php" class="nav-link lang" data-lang-en="Blog" data-lang-zh="部落格">Blog</a>
            <a href="events.php" class="nav-link active lang" data-lang-en="Events" data-lang-zh="活動">Events</a>
            <a href="upcoming_competitions.php" class="nav-link lang" data-lang-en="Competitions" data-lang-zh="比賽">Competitions</a>
            <a href="user_settings.php" class="nav-link lang" data-lang-en="Settings" data-lang-zh="設定">Settings</a>
        </div>
        <div class="flex items-center gap-3">
            <div class="flex items-center gap-1.5 text-[12px]">
                <button id="lang-en-desktop" class="font-bold text-violet-400">EN</button>
                <span class="text-slate-700">|</span>
                <button id="lang-zh-desktop" class="text-slate-600 hover:text-slate-400 font-medium">中文</button>
            </div>
            <a href="logout.php" class="btn-ghost text-[12px] py-1.5 px-3 lang" data-lang-en="Logout" data-lang-zh="登出">Logout</a>
        </div>
    </div>
</nav>

<!-- MAIN -->
<main class="max-w-screen-xl mx-auto px-5 py-10">

    <div class="mb-8">
        <h1 class="text-2xl font-black text-white tracking-tight lang" data-lang-en="Seminars & Events" data-lang-zh="研討會與活動">Seminars & Events</h1>
        <p class="text-slate-500 text-sm mt-1 lang" data-lang-en="Register for upcoming workshops and competitions." data-lang-zh="報名即將舉行的工作坊和比賽。">Register for upcoming workshops and competitions.</p>
    </div>

    <!-- Events Grid -->
    <div id="events-grid" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
        <?php if (empty($events)): ?>
            <div class="col-span-full dark-card p-16 text-center">
                <svg class="w-12 h-12 mx-auto text-slate-700 mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                <p class="text-slate-400 font-semibold lang" data-lang-en="No upcoming events scheduled. Check back soon!" data-lang-zh="目前沒有即將舉行的活動。請稍後再回來查看！">No upcoming events scheduled. Check back soon!</p>
            </div>
        <?php else: ?>
            <?php foreach ($events as $event): ?>
                <div class="dark-card" id="event-card-<?php echo $event['id']; ?>">
                    <img src="uploads/<?php echo htmlspecialchars($event['image_url'] ?? ''); ?>" alt="Event Image" class="w-full h-44 object-cover" onerror="this.src='https://placehold.co/600x400/1e1e2e/a78bfa?text=Event';">
                    <div class="p-5 flex flex-col flex-grow">
                        <h2 class="text-lg font-bold text-white leading-tight lang" data-lang-en="<?php echo htmlspecialchars($event['title']); ?>" data-lang-zh="<?php echo htmlspecialchars($event['title_zh'] ?? $event['title']); ?>"><?php echo htmlspecialchars($event['title']); ?></h2>
                        <div class="flex items-center text-slate-500 text-xs font-semibold mt-1.5 gap-1">
                            <svg class="w-3.5 h-3.5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                            <span><?php echo date("F j, Y", strtotime($event['event_date'])); ?> &bull; <?php echo date("g:i A", strtotime($event['event_time'])); ?></span>
                        </div>
                        <p class="text-slate-500 text-sm mt-3 flex-grow lang" data-lang-en="<?php echo htmlspecialchars($event['description']); ?>" data-lang-zh="<?php echo htmlspecialchars($event['description_zh'] ?? $event['description']); ?>"><?php echo htmlspecialchars($event['description']); ?></p>
                        
                        <div class="mt-5 pt-4 border-t border-white/[0.06]">
                            <div class="flex justify-between items-center mb-4">
                                <div>
                                    <p class="text-[10px] text-slate-600 font-semibold uppercase tracking-wider lang" data-lang-en="Price" data-lang-zh="價格">Price</p>
                                    <p class="text-xl font-black text-white">$<?php echo number_format($event['price'], 0); ?></p>
                                </div>
                                <div class="text-right">
                                    <p class="text-[10px] text-slate-600 font-semibold uppercase tracking-wider lang" data-lang-en="Spots Left" data-lang-zh="剩餘名額">Spots Left</p>
                                    <?php $spots = $event['capacity'] - $event['current_registrations']; ?>
                                    <p class="spots-left-text text-xl font-black <?php echo $spots <= 3 ? 'text-red-400' : 'text-emerald-400'; ?>"><?php echo $spots; ?></p>
                                </div>
                            </div>
                            <?php if ($event['user_registration_id']): ?>
                                <?php if ($event['user_payment_status'] === 'paid'): ?>
                                    <button class="btn-primary cursor-default" style="background:rgba(16,185,129,.2);color:#34d399;border:1px solid rgba(16,185,129,.3);">
                                        <span class="lang" data-lang-en="✓ Paid" data-lang-zh="✓ 已付款">✓ Paid</span>
                                    </button>
                                <?php elseif (!empty($event['user_payment_method'])): ?>
                                    <button class="btn-primary cursor-default" style="background:rgba(245,158,11,.15);color:#fbbf24;border:1px solid rgba(245,158,11,.3);">
                                        <span class="lang" data-lang-en="Registered (Unpaid)" data-lang-zh="已報名 (未付款)">Registered (Unpaid)</span>
                                    </button>
                                    <p class="text-[11px] text-slate-500 text-center mt-2"><?php
                                        echo htmlspecialchars($event['user_payment_method']);
                                        if ($event['user_payment_method'] === 'Bank Transfer' && !empty($event['user_last_five'])) {
                                            echo ' · ****' . htmlspecialchars($event['user_last_five']);
                                        }
                                    ?></p>
                                <?php else: ?>
                                    <button class="submit-payment-btn btn-primary"
                                            data-event-id="<?php echo (int) $event['id']; ?>"
                                            data-event-title="<?php echo htmlspecialchars($event['title']); ?>"
                                            data-event-price="<?php echo htmlspecialchars(number_format((float) $event['price'], 0)); ?>"
                                            data-requires-payment="<?php echo ((float) $event['price'] > 0) ? '1' : '0'; ?>">
                                        <span class="lang" data-lang-en="Submit Payment" data-lang-zh="回報付款">Submit Payment</span>
                                    </button>
                                <?php endif; ?>
                            <?php elseif ($spots <= 0): ?>
                                <button class="btn-primary cursor-not-allowed opacity-50" disabled>
                                    <span class="lang" data-lang-en="Full" data-lang-zh="已額滿">Full</span>
                                </button>
                            <?php else: ?>
                                <button class="register-btn btn-primary"
                                        data-event-id="<?php echo (int) $event['id']; ?>"
                                        data-event-title="<?php echo htmlspecialchars($event['title']); ?>"
                                        data-event-price="<?php echo htmlspecialchars(number_format((float) $event['price'], 0)); ?>"
                                        data-requires-payment="<?php echo ((float) $event['price'] > 0) ? '1' : '0'; ?>">
                                    <span class="lang" data-lang-en="Register Now" data-lang-zh="立即報名">Register Now</span>
                                </button>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</main>

<!-- Status Modal -->
<div id="status-modal" class="modal-overlay hidden">
    <div style="background:#111115;border:1px solid rgba(255,255,255,.08);border-radius:16px;width:100%;max-width:380px;padding:32px;text-align:center;">
        <div id="status-modal-content" class="mb-5 text-base font-medium"></div>
        <button id="close-status-modal" class="btn-primary lang" data-lang-en="OK" data-lang-zh="好的">OK</button>
    </div>
</div>

<!-- Payment Method Modal -->
<div id="payment-modal" class="modal-overlay hidden">
    <div style="background:#111115;border:1px solid rgba(255,255,255,.08);border-radius:16px;width:100%;max-width:440px;padding:28px;">
        <div class="flex items-start justify-between gap-3 mb-4">
            <div>
                <p class="text-[10px] font-bold uppercase tracking-[0.24em] text-slate-500 mb-1 lang" data-lang-en="Payment Method" data-lang-zh="付款方式">Payment Method</p>
                <h3 id="payment-event-title" class="text-lg font-bold text-white leading-tight"></h3>
            </div>
            <button type="button" id="close-payment-modal" class="text-slate-500 hover:text-white text-2xl leading-none">&times;</button>
        </div>
        <p class="text-sm text-slate-400 mb-5">
            <span class="lang" data-lang-en="Amount" data-lang-zh="金額">Amount</span>:
            <span id="payment-event-price" class="font-bold text-white"></span>
        </p>
        <p class="text-sm text-slate-500 mb-4 lang" data-lang-en="Choose how you will pay. For bank transfer, send the payment first, then enter the last 5 digits." data-lang-zh="請選擇付款方式。若使用銀行轉帳，請先完成匯款，再輸入交易末5碼。">Choose how you will pay. For bank transfer, send the payment first, then enter the last 5 digits.</p>

        <div class="grid grid-cols-3 gap-2 mb-5" id="payment-method-btns">
            <button type="button" data-value="Line Pay" class="payment-btn">Line Pay</button>
            <button type="button" data-value="Cash" class="payment-btn lang" data-lang-en="Cash" data-lang-zh="現金">Cash</button>
            <button type="button" data-value="Bank Transfer" class="payment-btn lang" data-lang-en="Bank Transfer" data-lang-zh="銀行轉帳">Bank Transfer</button>
        </div>
        <input type="hidden" id="event-payment-method" value="">
        <input type="hidden" id="event-payment-event-id" value="">
        <input type="hidden" id="event-payment-action" value="register_event">

        <div id="bank-details-container" class="hidden mb-5 rounded-xl border border-sky-500/20 bg-sky-500/5 p-4">
            <p class="text-xs font-bold uppercase tracking-wider text-sky-300 mb-3 lang" data-lang-en="Bank Transfer Details" data-lang-zh="銀行轉帳詳情">Bank Transfer Details</p>
            <div class="text-sm space-y-2">
                <div class="flex justify-between gap-3">
                    <span class="text-slate-500 lang" data-lang-en="Bank" data-lang-zh="銀行">Bank</span>
                    <span class="text-slate-100 text-right font-medium">(<?php echo htmlspecialchars($bank['bank_code']); ?>) <?php echo htmlspecialchars($bank['bank_name']); ?></span>
                </div>
                <div class="flex justify-between gap-3">
                    <span class="text-slate-500 lang" data-lang-en="Account Number" data-lang-zh="帳號">Account Number</span>
                    <span class="text-slate-100 text-right font-mono font-semibold"><?php echo htmlspecialchars($bank['account_number']); ?></span>
                </div>
                <div class="flex justify-between gap-3">
                    <span class="text-slate-500 lang" data-lang-en="Account Name" data-lang-zh="戶名">Account Name</span>
                    <span class="text-slate-100 text-right font-medium"><?php echo htmlspecialchars($bank['account_name']); ?></span>
                </div>
            </div>
            <div class="mt-4">
                <label for="event-last-five" class="block text-[10px] font-bold uppercase tracking-[0.24em] text-slate-500 mb-2 lang" data-lang-en="Last 5 Digits of Transaction" data-lang-zh="交易末5碼">Last 5 Digits of Transaction</label>
                <input type="text" id="event-last-five" maxlength="5" inputmode="numeric" pattern="[0-9]*" placeholder="12345"
                       class="w-full px-4 py-3 rounded-xl text-slate-100 font-mono text-xl tracking-widest placeholder-slate-700 border border-white/10 focus:border-violet-400 focus:outline-none text-center" style="background:#08080a;">
            </div>
        </div>

        <p id="payment-modal-error" class="hidden text-sm text-red-400 mb-3"></p>
        <button type="button" id="confirm-event-payment" class="btn-primary lang" data-lang-en="Confirm Registration" data-lang-zh="確認報名">Confirm Registration</button>
        <button type="button" id="cancel-event-payment" class="btn-secondary mt-2 lang" data-lang-en="Cancel" data-lang-zh="取消">Cancel</button>
    </div>
</div>

<?php echo member_lang_script_tags(); ?>
<script>window.__memberDefaultLang = <?php echo json_encode($member_default_lang); ?>;</script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    let currentLang = MemberLang.resolveCurrentLang();
    function updateLanguage() { currentLang = MemberLang.updateLanguage({ dashboardToggle: true, enSelectors: ['#lang-en-desktop'], zhSelectors: ['#lang-zh-desktop'] }); }
    MemberLang.init({ dashboardToggle: true, enSelectors: ['#lang-en-desktop'], zhSelectors: ['#lang-zh-desktop'] });
    currentLang = MemberLang.currentLang;

    const eventsGrid = document.getElementById('events-grid');
    const statusModal = document.getElementById('status-modal');
    const statusModalContent = document.getElementById('status-modal-content');
    const paymentModal = document.getElementById('payment-modal');
    const paymentMethodInput = document.getElementById('event-payment-method');
    const paymentEventIdInput = document.getElementById('event-payment-event-id');
    const paymentActionInput = document.getElementById('event-payment-action');
    const lastFiveInput = document.getElementById('event-last-five');
    const bankDetails = document.getElementById('bank-details-container');
    const paymentError = document.getElementById('payment-modal-error');
    const confirmPaymentBtn = document.getElementById('confirm-event-payment');
    let pendingTriggerBtn = null;

    function showStatus(message, isSuccess) {
        statusModalContent.innerHTML = `<p style="color:${isSuccess ? '#4ade80' : '#f87171'}">${message}</p>`;
        statusModal.classList.remove('hidden');
    }

    function showPaymentError(message) {
        paymentError.textContent = message;
        paymentError.classList.remove('hidden');
    }

    function resetPaymentModal() {
        paymentMethodInput.value = '';
        lastFiveInput.value = '';
        bankDetails.classList.add('hidden');
        paymentError.classList.add('hidden');
        document.querySelectorAll('#payment-method-btns .payment-btn').forEach(btn => btn.classList.remove('active'));
        pendingTriggerBtn = null;
    }

    function closePaymentModal() {
        paymentModal.classList.add('hidden');
        resetPaymentModal();
    }

    function openPaymentModal(btn, action) {
        pendingTriggerBtn = btn;
        paymentEventIdInput.value = btn.dataset.eventId;
        paymentActionInput.value = action;
        document.getElementById('payment-event-title').textContent = btn.dataset.eventTitle || '';
        document.getElementById('payment-event-price').textContent = '$' + (btn.dataset.eventPrice || '0');
        confirmPaymentBtn.setAttribute('data-lang-en', action === 'submit_event_payment' ? 'Submit Payment' : 'Confirm Registration');
        confirmPaymentBtn.setAttribute('data-lang-zh', action === 'submit_event_payment' ? '回報付款' : '確認報名');
        updateLanguage();
        paymentModal.classList.remove('hidden');
    }

    async function submitEventPayment() {
        const eventId = paymentEventIdInput.value;
        const method = paymentMethodInput.value;
        const lastFive = lastFiveInput.value.trim();
        const action = paymentActionInput.value || 'register_event';

        if (!method) {
            showPaymentError(currentLang === 'zh' ? '請選擇付款方式。' : 'Please select a payment method.');
            return;
        }
        if (method === 'Bank Transfer' && !/^\d{5}$/.test(lastFive)) {
            showPaymentError(currentLang === 'zh' ? '請輸入交易末5碼。' : 'Please enter the last 5 digits of your transaction.');
            return;
        }

        confirmPaymentBtn.disabled = true;
        const triggerBtn = pendingTriggerBtn;
        const formData = new FormData();
        formData.append('action', action);
        formData.append('event_id', eventId);
        formData.append('payment_method', method);
        formData.append('last_five', lastFive);

        try {
            const response = await fetch(window.location.pathname, { method: 'POST', body: formData });
            const result = await response.json();
            closePaymentModal();
            showStatus(result.message, result.success);
            if (result.success) setTimeout(() => window.location.reload(), 2000);
            else if (triggerBtn) { triggerBtn.disabled = false; updateLanguage(); }
        } catch (error) {
            showPaymentError(currentLang === 'zh' ? '網路錯誤，請再試一次。' : 'A network error occurred. Please try again.');
        } finally {
            confirmPaymentBtn.disabled = false;
        }
    }

    document.getElementById('close-status-modal').addEventListener('click', () => statusModal.classList.add('hidden'));
    document.getElementById('close-payment-modal').addEventListener('click', closePaymentModal);
    document.getElementById('cancel-event-payment').addEventListener('click', closePaymentModal);
    paymentModal.addEventListener('click', (e) => { if (e.target === paymentModal) closePaymentModal(); });
    confirmPaymentBtn.addEventListener('click', submitEventPayment);
    lastFiveInput.addEventListener('input', function() {
        this.value = this.value.replace(/\D/g, '').slice(0, 5);
    });

    document.getElementById('payment-method-btns').addEventListener('click', (e) => {
        const btn = e.target.closest('.payment-btn');
        if (!btn) return;
        document.querySelectorAll('#payment-method-btns .payment-btn').forEach(el => el.classList.remove('active'));
        btn.classList.add('active');
        paymentMethodInput.value = btn.dataset.value;
        const isBT = btn.dataset.value === 'Bank Transfer';
        bankDetails.classList.toggle('hidden', !isBT);
        paymentError.classList.add('hidden');
        if (isBT) lastFiveInput.focus();
    });

    eventsGrid.addEventListener('click', async function(e) {
        const registerBtn = e.target.closest('.register-btn');
        const submitPaymentBtn = e.target.closest('.submit-payment-btn');
        const btn = registerBtn || submitPaymentBtn;
        if (!btn) return;

        const requiresPayment = btn.dataset.requiresPayment !== '0';
        const action = submitPaymentBtn ? 'submit_event_payment' : 'register_event';

        if (requiresPayment) {
            openPaymentModal(btn, action);
            return;
        }

        btn.disabled = true;
        const label = btn.querySelector('.lang');
        if (label) label.textContent = MemberLang.msg('registering', currentLang);
        const formData = new FormData();
        formData.append('action', action);
        formData.append('event_id', btn.dataset.eventId);
        try {
            const response = await fetch(window.location.pathname, { method: 'POST', body: formData });
            const result = await response.json();
            showStatus(result.message, result.success);
            if (result.success) setTimeout(() => window.location.reload(), 2000);
            else { btn.disabled = false; updateLanguage(); }
        } catch (error) {
            showStatus('A network error occurred. Please try again.', false);
            btn.disabled = false;
        }
    });

    updateLanguage();
});
</script>
</body>
</html>
