<?php
/**
 * Debug: append ?tl_debug=ping while logged in to get a plain-text init trace.
 * Append ?tl_debug=1 for a visible debug banner on the full page.
 * Remove from production once the issue is resolved.
 */
$TL_DEBUG = isset($_GET['tl_debug']) && $_GET['tl_debug'] === '1';
$TL_DEBUG_PING = isset($_GET['tl_debug']) && $_GET['tl_debug'] === 'ping';
$TL_DEBUG_STEPS = array();

function tl_debug_step($message)
{
    global $TL_DEBUG_STEPS;
    $line = date('H:i:s') . ' ' . $message;
    $TL_DEBUG_STEPS[] = $line;
    error_log('training_log.php debug: ' . $line);
}

function tl_debug_shutdown()
{
    global $TL_DEBUG, $TL_DEBUG_PING, $TL_DEBUG_STEPS;
    if (!$TL_DEBUG && !$TL_DEBUG_PING) {
        return;
    }
    $err = error_get_last();
    if (!$err || !in_array($err['type'], array(E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR, E_USER_ERROR), true)) {
        return;
    }
    if (!headers_sent()) {
        header('Content-Type: text/plain; charset=UTF-8');
        header('HTTP/1.1 200 OK');
    }
    echo "\n\n=== TRAINING LOG FATAL ERROR ===\n";
    echo $err['message'] . "\n";
    echo 'File: ' . $err['file'] . ':' . $err['line'] . "\n\n";
    echo "Steps completed before failure:\n";
    foreach ($TL_DEBUG_STEPS as $i => $step) {
        echo ($i + 1) . '. ' . $step . "\n";
    }
}

if ($TL_DEBUG || $TL_DEBUG_PING) {
    register_shutdown_function('tl_debug_shutdown');
}

ini_set('display_errors', 0);
ini_set('display_startup_errors', 0);
error_reporting(0);

tl_debug_step('script start (PHP ' . PHP_VERSION . ')');

// Set the timezone to ensure correct date operations
date_default_timezone_set('Asia/Taipei');
tl_debug_step('timezone set');

// Match dashboard / user_settings — session_middleware must load before auth checks
require_once "session_middleware.php";
tl_debug_step('session_middleware loaded');
require_once "db_config.php";
tl_debug_step('db_config loaded, mysqli=' . (isset($link) && $link ? 'ok' : 'missing'));

$tl_sess_ok = ensureSessionStarted();
$tl_sess_name = session_name();
$tl_cookie_val = isset($_COOKIE[$tl_sess_name]) ? (string) $_COOKIE[$tl_sess_name] : '';
tl_debug_step(
    'ensureSessionStarted=' . ($tl_sess_ok ? 'ok' : 'FAIL')
    . ', status=' . session_status()
    . ', id=' . session_id()
    . ', cookie_len=' . strlen($tl_cookie_val)
    . ', headers_sent=' . (headers_sent() ? 'yes' : 'no')
    . ', session_keys=' . (isset($_SESSION) && is_array($_SESSION) ? count($_SESSION) : 0)
);

if ($TL_DEBUG || $TL_DEBUG_PING) {
    ini_set('display_errors', 1);
    ini_set('display_startup_errors', 1);
    error_reporting(E_ALL);
}

if (is_readable(__DIR__ . '/includes/member_lang_helpers.php')) {
    require_once __DIR__ . '/includes/member_lang_helpers.php';
    tl_debug_step('member_lang_helpers.php loaded');
} else {
    tl_debug_step('member_lang_helpers.php missing — using inline fallbacks');
    function normalize_member_lang($lang) { return in_array($lang, ['en', 'zh', 'ja'], true) ? $lang : 'en'; }
    function member_lang_html_attr($lang) { return $lang === 'zh' ? 'zh-Hant' : ($lang === 'ja' ? 'ja' : 'en'); }
    function fetch_member_default_language($link, $user_id) { return 'en'; }
    function member_class_display_name($row, $lang) { return is_array($row) ? (string)($row['name'] ?? '') : ''; }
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
tl_debug_step('member_page_default_lang=' . (function_exists('member_page_default_lang') ? 'yes' : 'no'));

tl_debug_step(
    'isLoggedIn=' . (function_exists('isLoggedIn') && isLoggedIn() ? 'yes' : 'no')
    . ', loggedin_flag=' . (isset($_SESSION['loggedin']) && $_SESSION['loggedin'] ? 'yes' : 'no')
);

if ($TL_DEBUG_PING && !(function_exists('isLoggedIn') && isLoggedIn())) {
    if (!headers_sent()) {
        header('Content-Type: text/plain; charset=UTF-8');
    }
    echo "Training Log Debug Ping\n";
    echo "Result: NOT LOGGED IN\n";
    echo 'Session name: ' . $tl_sess_name . "\n";
    echo 'Session id: ' . session_id() . "\n";
    echo 'Session status: ' . session_status() . "\n";
    echo 'Cookie sent: ' . ($tl_cookie_val !== '' ? 'yes (len ' . strlen($tl_cookie_val) . ')' : 'no') . "\n";
    echo 'Headers sent: ' . (headers_sent() ? 'yes' : 'no') . "\n";
    if (isset($_SESSION) && is_array($_SESSION)) {
        echo 'Session keys: ' . implode(', ', array_keys($_SESSION)) . "\n";
    }
    echo "\nSteps:\n";
    foreach ($TL_DEBUG_STEPS as $i => $step) {
        echo ($i + 1) . '. ' . $step . "\n";
    }
    exit;
}

requireLogin();
tl_debug_step('requireLogin passed');

// --- PARENT/CHILD LOGIC ---
$user_id_for_action = getCurrentUserId();
$user_name_for_log = getCurrentUserName();
$is_parent_managing = false;
$dashboard_link = "dashboard.php";
$user_role = getCurrentUserRole();

if ($user_role === 'parent' && isset($_GET['id'])) {
    $child_id_from_url = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
    if ($child_id_from_url) {
        $parent_id = getCurrentUserId();
        $sql_verify = "SELECT id, first_name, last_name FROM users WHERE id = ? AND parent_id = ?";
        if ($stmt_verify = mysqli_prepare($link, $sql_verify)) {
            mysqli_stmt_bind_param($stmt_verify, "ii", $child_id_from_url, $parent_id);
            mysqli_stmt_execute($stmt_verify);
            $child_data = null;
            if (function_exists('mysqli_stmt_get_result')) {
                $verify_result = mysqli_stmt_get_result($stmt_verify);
                if ($verify_result) {
                    $child_data = mysqli_fetch_assoc($verify_result);
                }
            } else {
                $child_id = null;
                $child_first = null;
                $child_last = null;
                mysqli_stmt_bind_result($stmt_verify, $child_id, $child_first, $child_last);
                if (mysqli_stmt_fetch($stmt_verify)) {
                    $child_data = [
                        'id' => $child_id,
                        'first_name' => $child_first,
                        'last_name' => $child_last,
                    ];
                }
            }
            mysqli_stmt_close($stmt_verify);
            if ($child_data) {
                $user_id_for_action = $child_id_from_url;
                $user_name_for_log = $child_data['first_name'] . ' ' . $child_data['last_name'];
                $is_parent_managing = true;
                $dashboard_link = "manage_child.php?id=" . $child_id_from_url;
            }
        }
    }
} elseif ($user_role === 'parent') {
    $dashboard_link = "parents_dashboard.php";
}
tl_debug_step('parent/child logic done, user_id_for_action=' . (int) $user_id_for_action);

// --- AJAX ROUTER ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    validateSessionForAjax();

    // Use the user ID determined by the parent/child logic
    $user_id = $user_id_for_action;
    $action = $_POST['action'];
    header('Content-Type: application/json');

    require_once __DIR__ . '/includes/class_summary_helpers.php';
    ensureClassSessionSummariesTable($link);

    $summary_tags_sql = classSummaryTagsSubquery('css.id');

    switch ($action) {
        case 'get_unlogged_sessions':
            $sql = "SELECT b.id as booking_id, b.booking_date, c.name, c.name_zh,
                           css.summary_en AS coach_summary_en, css.summary_zh AS coach_summary_zh,
                           {$summary_tags_sql} AS coach_summary_tags
                    FROM bookings b
                    JOIN classes c ON b.class_id = c.id
                    LEFT JOIN class_session_summaries css ON css.class_id = b.class_id AND css.session_date = b.booking_date
                    LEFT JOIN training_logs tl ON b.id = tl.booking_id
                    WHERE b.user_id = ? AND b.attended = 1 AND tl.id IS NULL
                    ORDER BY b.booking_date DESC";
            $stmt = mysqli_prepare($link, $sql);
            mysqli_stmt_bind_param($stmt, "i", $user_id);
            mysqli_stmt_execute($stmt);
            $sessions = [];
            if (function_exists('mysqli_stmt_get_result')) {
                $result = mysqli_stmt_get_result($stmt);
                if ($result) {
                    $sessions = mysqli_fetch_all($result, MYSQLI_ASSOC) ?: [];
                }
            }
            echo json_encode(['success' => true, 'sessions' => $sessions]);
            break;

        case 'get_log_history':
            $sql = "SELECT tl.id, tl.booking_id, tl.session_date, tl.type, tl.topic_covered, tl.partners, tl.rating, tl.notes, c.name, c.name_zh,
                           css.summary_en AS coach_summary_en, css.summary_zh AS coach_summary_zh,
                           {$summary_tags_sql} AS coach_summary_tags
                    FROM training_logs tl
                    LEFT JOIN bookings b ON tl.booking_id = b.id
                    LEFT JOIN classes c ON b.class_id = c.id
                    LEFT JOIN class_session_summaries css ON css.class_id = b.class_id AND css.session_date = b.booking_date
                    WHERE tl.user_id = ?
                    ORDER BY tl.session_date DESC, tl.id DESC";
            $stmt = mysqli_prepare($link, $sql);
            mysqli_stmt_bind_param($stmt, "i", $user_id);
            mysqli_stmt_execute($stmt);
            $history = [];
            if (function_exists('mysqli_stmt_get_result')) {
                $result = mysqli_stmt_get_result($stmt);
                if ($result) {
                    $history = mysqli_fetch_all($result, MYSQLI_ASSOC) ?: [];
                }
            }
            echo json_encode(['success' => true, 'history' => $history]);
            break;

        case 'save_log_entry':
            $log_id = !empty($_POST['log_id']) ? $_POST['log_id'] : null;
            $booking_id = !empty($_POST['booking_id']) ? $_POST['booking_id'] : null;
            $type = $_POST['type'] ?? '';
            $topic = $_POST['topic_covered'] ?? '';
            $partners = $_POST['partners'] ?? '';
            $rating = $_POST['rating'] ?? 0;
            $notes = $_POST['notes'] ?? '';
            $session_date = $_POST['session_date'] ?? date('Y-m-d');

            if (empty($type) || empty($rating)) {
                echo json_encode(['success' => false, 'message' => 'Type and Rating are required fields.']);
                exit;
            }

            if ($log_id) { // This is an UPDATE
                $sql = "UPDATE training_logs SET session_date = ?, type = ?, topic_covered = ?, partners = ?, rating = ?, notes = ? WHERE id = ? AND user_id = ?";
                $stmt = mysqli_prepare($link, $sql);
                mysqli_stmt_bind_param($stmt, "ssssisii", $session_date, $type, $topic, $partners, $rating, $notes, $log_id, $user_id);
            } else { // This is an INSERT
                $sql = "INSERT INTO training_logs (user_id, booking_id, session_date, type, topic_covered, partners, rating, notes) VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
                $stmt = mysqli_prepare($link, $sql);
                mysqli_stmt_bind_param($stmt, "iissssis", $user_id, $booking_id, $session_date, $type, $topic, $partners, $rating, $notes);
            }
            
            if (mysqli_stmt_execute($stmt)) {
                $message = $log_id ? 'Log entry updated successfully!' : 'Log entry saved successfully!';
                echo json_encode(['success' => true, 'message' => $message]);
            } else {
                echo json_encode(['success' => false, 'message' => 'Failed to save log entry.']);
            }
            break;

        case 'delete_log_entry':
            $log_id = $_POST['log_id'] ?? 0;
            if (empty($log_id)) {
                echo json_encode(['success' => false, 'message' => 'Invalid Log ID.']);
                exit;
            }
            $sql = "DELETE FROM training_logs WHERE id = ? AND user_id = ?";
            $stmt = mysqli_prepare($link, $sql);
            mysqli_stmt_bind_param($stmt, "ii", $log_id, $user_id);
            if (mysqli_stmt_execute($stmt) && mysqli_stmt_affected_rows($stmt) > 0) {
                echo json_encode(['success' => true, 'message' => 'Log entry deleted.']);
            } else {
                echo json_encode(['success' => false, 'message' => 'Failed to delete entry or permission denied.']);
            }
            break;
    }
    mysqli_close($link);
    exit;
}
// --- END AJAX HANDLER ---

$member_default_lang = 'en';
try {
    $member_default_lang = member_page_default_lang($link, (int) $user_id_for_action);
    tl_debug_step('member_default_lang resolved: ' . $member_default_lang);
} catch (Throwable $e) {
    tl_debug_step('member_page_default_lang FAILED: ' . $e->getMessage());
    error_log('training_log.php member_page_default_lang: ' . $e->getMessage());
}

if ($TL_DEBUG_PING) {
    if (!headers_sent()) {
        header('Content-Type: text/plain; charset=UTF-8');
    }
    echo "Training Log Debug Ping\n";
    echo "Result: OK — page init completed\n";
    echo 'PHP: ' . PHP_VERSION . "\n";
    echo 'User ID: ' . (int) $user_id_for_action . "\n";
    echo 'Role: ' . (function_exists('getCurrentUserRole') ? getCurrentUserRole() : '(unknown)') . "\n";
    echo 'Lang: ' . $member_default_lang . "\n";
    echo 'mysqli_stmt_get_result: ' . (function_exists('mysqli_stmt_get_result') ? 'yes' : 'no') . "\n";
    echo 'normalize_member_lang: ' . (function_exists('normalize_member_lang') ? 'yes' : 'no') . "\n";
    echo 'member_lang_html_attr: ' . (function_exists('member_lang_html_attr') ? 'yes' : 'no') . "\n";
    echo 'member_lang_script_tags: ' . (function_exists('member_lang_script_tags') ? 'yes' : 'no') . "\n";
    echo "\nSteps:\n";
    foreach ($TL_DEBUG_STEPS as $i => $step) {
        echo ($i + 1) . '. ' . $step . "\n";
    }
    exit;
}

$tl_debug_html_attr = 'en';
try {
    $tl_debug_html_attr = member_lang_html_attr($member_default_lang);
    tl_debug_step('member_lang_html_attr ok: ' . $tl_debug_html_attr);
} catch (Throwable $e) {
    tl_debug_step('member_lang_html_attr FAILED: ' . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="<?php echo htmlspecialchars($tl_debug_html_attr, ENT_QUOTES, 'UTF-8'); ?>">
<head>
    <meta charset="UTF-8">
    <title>Training Log &mdash; Catch Jiu-Jitsu</title>
    <?php if ($TL_DEBUG): ?>
    <style>
        #tl-debug-panel {
            position: fixed; bottom: 0; left: 0; right: 0; z-index: 9999;
            max-height: 40vh; overflow: auto; background: #1a1a2e; color: #a5f3fc;
            font: 12px/1.5 monospace; padding: 12px 16px; border-top: 2px solid #e11d48;
        }
        #tl-debug-panel h3 { margin: 0 0 8px; color: #fda4af; font-size: 13px; }
        #tl-debug-panel ol { margin: 0; padding-left: 20px; }
    </style>
    <?php endif; ?>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    
    <script>
        tailwind.config = {
            theme: { extend: { colors: { accent: { DEFAULT: '#e11d48', dark: '#9f1239' } }, fontFamily: { sans: ['Inter','system-ui','sans-serif'] } } }
        }
    </script>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <style>
        * { -webkit-font-smoothing: antialiased; }
        body { font-family: 'Inter', sans-serif; background: #07070f; color: #e2e2f0; min-height: 100vh; }
        .dash-card {
            background: linear-gradient(135deg, #0e0e21 0%, #0a0a18 100%);
            border: 1px solid #1c1c32; border-radius: 1rem;
        }
        .field-input {
            width: 100%; padding: 0.625rem 0.875rem; border-radius: 0.625rem;
            background: #0a0a18; border: 1px solid #2a2a45; color: #e2e2f0;
            font-size: 0.875rem; transition: border-color 0.15s;
            outline: none;
        }
        .field-input:focus { border-color: rgba(225,29,72,0.5); box-shadow: 0 0 0 2px rgba(225,29,72,0.12); }
        .field-label { display: block; font-size: 0.75rem; font-weight: 600; color: #6b6b8a; text-transform: uppercase; letter-spacing: 0.05em; margin-bottom: 0.375rem; }
        .loader {
            width: 32px; height: 32px; border: 3px solid #1c1c32;
            border-top-color: #e11d48; border-radius: 50%;
            animation: spin 0.8s linear infinite; margin: 2rem auto;
        }
        @keyframes spin { to { transform: rotate(360deg); } }
        .rating-star { color: #e11d48; }
        .nav-chip {
            flex-shrink: 0; padding: 0.35rem 0.7rem; border-radius: 999px;
            font-size: 0.7rem; font-weight: 600; border: 1px solid #2a2a45;
            background: #0a0a18; color: #8b8ba3; white-space: nowrap;
        }
        .nav-chip.active { border-color: rgba(225,29,72,0.45); background: rgba(225,29,72,0.12); color: #fda4af; }
        .date-heading { font-size: 0.7rem; font-weight: 700; letter-spacing: 0.08em; text-transform: uppercase; color: #55556f; }
        .no-scrollbar { -ms-overflow-style: none; scrollbar-width: none; }
        .no-scrollbar::-webkit-scrollbar { display: none; }
        /* Modal */
        #log-modal { transition: opacity 0.2s; }
    </style>
</head>
<body>

    <!-- TOP BAR -->
    <header class="sticky top-0 z-20 flex items-center justify-between px-4 sm:px-6 py-3 border-b border-slate-800/60" style="background:rgba(7,7,15,0.92);backdrop-filter:blur(14px);">
        <div class="flex items-center gap-3">
            <a href="<?php echo $dashboard_link; ?>" class="flex items-center gap-2 p-2 rounded-lg text-slate-500 hover:text-slate-200 hover:bg-slate-800 transition">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
            </a>
            <div>
                <h1 class="text-sm font-semibold text-slate-200 lang" data-lang-en="Training Log" data-lang-zh="訓練日誌">Training Log</h1>
                <p class="text-xs text-slate-600"><?php echo $is_parent_managing ? htmlspecialchars($user_name_for_log) : date('l, F j'); ?></p>
            </div>
        </div>
        <div class="flex items-center gap-3">
            <div class="flex items-center gap-1 text-xs text-slate-600">
                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5h12M9 3v2m1.048 9.5A18.022 18.022 0 016.412 9m6.088 9h7M11 21l5-10 5 10M12.751 5C11.783 10.77 8.07 15.61 3 18.129"/></svg>
                <button id="lang-en-desktop" class="font-bold text-accent px-1">EN</button>
                <span class="text-slate-700">|</span>
                <button id="lang-zh-desktop" class="text-slate-500 hover:text-slate-300 px-1">中文</button>
            </div>
            <a href="class_summary.php<?php echo $is_parent_managing ? '?id=' . (int)$user_id_for_action : ''; ?>"
               class="text-xs font-semibold px-2.5 py-1.5 rounded-lg border border-slate-800 text-slate-400 hover:text-slate-200 hover:border-slate-600 transition lang"
               data-lang-en="Class Summary" data-lang-zh="課程總結">Class Summary</a>
            <button id="add-manual-session-btn" class="flex items-center gap-1.5 text-xs font-semibold px-3 py-2 rounded-lg bg-accent hover:bg-accent-dark text-white transition">
                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                <span class="lang hidden sm:inline" data-lang-en="Add Manual" data-lang-zh="手動新增">Add Manual</span>
            </button>
        </div>
    </header>

    <!-- MAIN CONTENT -->
    <main class="p-4 sm:p-6 max-w-7xl mx-auto">
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

            <!-- LEFT: Unlogged Sessions -->
            <div class="lg:col-span-1">
                <div class="dash-card p-5">
                    <div class="flex items-center gap-3 mb-4">
                        <div class="w-1 h-5 bg-amber-500 rounded-full"></div>
                        <h2 class="text-sm font-bold text-slate-100 lang" data-lang-en="Sessions to Log" data-lang-zh="待記錄課程">Sessions to Log</h2>
                    </div>
                    <div id="unlogged-sessions-list">
                        <div class="loader"></div>
                    </div>
                </div>

            </div>

            <!-- RIGHT: Log History -->
            <div class="lg:col-span-2">
                <div class="dash-card p-5">
                    <div class="flex items-center gap-3 mb-4">
                        <div class="w-1 h-5 bg-accent rounded-full"></div>
                        <h2 class="text-sm font-bold text-slate-100 lang" data-lang-en="Log History" data-lang-zh="日誌歷史">Log History</h2>
                    </div>
                    <div class="relative mb-3">
                        <input id="log-search" type="search" autocomplete="off" class="field-input pr-9"
                               data-placeholder-en="Search techniques, tags, notes…" data-placeholder-zh="搜尋技術、標籤、筆記…"
                               placeholder="Search techniques, tags, notes…">
                        <button id="log-search-clear" type="button" class="hidden absolute right-2 top-1/2 -translate-y-1/2 w-6 h-6 rounded-md text-slate-500 hover:text-slate-200">&times;</button>
                    </div>
                    <div class="flex items-center gap-2 mb-3">
                        <button id="log-month-prev" type="button" class="w-8 h-8 flex items-center justify-center rounded-lg border border-slate-800 text-slate-400 hover:text-slate-200">‹</button>
                        <button id="log-month-label" type="button" class="flex-1 text-sm font-semibold text-slate-200 py-1.5 rounded-lg hover:bg-slate-800/60"></button>
                        <button id="log-month-next" type="button" class="w-8 h-8 flex items-center justify-center rounded-lg border border-slate-800 text-slate-400 hover:text-slate-200">›</button>
                        <button id="log-month-all" type="button" class="nav-chip lang" data-lang-en="All" data-lang-zh="全部">All</button>
                    </div>
                    <input id="log-month-picker" type="month" class="sr-only" tabindex="-1">
                    <div id="log-class-chips" class="flex gap-1.5 overflow-x-auto no-scrollbar pb-2 mb-1"></div>
                    <p id="log-history-count" class="text-[11px] text-slate-600 mb-3"></p>
                    <div id="log-history-list">
                        <div class="loader"></div>
                    </div>
                </div>
            </div>

        </div>
    </main>

    <!-- LOG ENTRY MODAL -->
    <div id="log-modal" class="fixed inset-0 bg-black/75 backdrop-blur-sm hidden z-50 flex items-start justify-center p-4 overflow-y-auto">
        <div class="dash-card w-full max-w-lg p-6 my-8 border-slate-700/60" style="border-color:#2a2a45;">
            <div class="flex items-center justify-between pb-4 mb-5 border-b border-slate-800">
                <p id="log-modal-title" class="text-base font-bold text-slate-100 lang" data-lang-en="Log Your Session" data-lang-zh="記錄您的課程">Log Your Session</p>
                <button id="close-log-modal" class="w-8 h-8 flex items-center justify-center rounded-lg bg-slate-800 text-slate-400 hover:text-slate-200 hover:bg-slate-700 text-xl leading-none transition">&times;</button>
            </div>
            <form id="log-form" class="space-y-4">
                <input type="hidden" name="log_id" id="log_id_input">
                <input type="hidden" name="booking_id" id="booking_id_input">
                <input type="hidden" name="session_date" id="session_date_input">

                <div>
                    <p id="log-modal-class-name" class="text-sm font-semibold text-accent"></p>
                    <p id="log-modal-class-date" class="text-xs text-slate-500 mt-0.5"></p>
                </div>

                <div id="log-modal-coach-summary" class="hidden"></div>

                <div>
                    <label for="type" class="field-label lang" data-lang-en="Type" data-lang-zh="類型">Type</label>
                    <select name="type" id="type" class="field-input" required>
                        <option value="BJJ">BJJ</option>
                        <option value="No-Gi">No-Gi</option>
                        <option value="Wrestling">Wrestling (摔跤)</option>
                        <option value="Judo">Judo (柔道)</option>
                        <option value="S&C">S&amp;C</option>
                    </select>
                </div>
                <div>
                    <label for="topic_covered" class="field-label lang" data-lang-en="Topic Covered" data-lang-zh="課程主題">Topic Covered</label>
                    <input type="text" name="topic_covered" id="topic_covered" class="field-input" placeholder="e.g., Armbar from Guard">
                </div>
                <div>
                    <label for="partners" class="field-label lang" data-lang-en="Training Partners" data-lang-zh="訓練夥伴">Training Partners</label>
                    <input type="text" name="partners" id="partners" class="field-input" placeholder="e.g., John, Jane, Mike">
                </div>
                <div>
                    <label for="rating" class="field-label lang" data-lang-en="Session Rating (1–10)" data-lang-zh="課程評分 (1-10)">Session Rating (1–10)</label>
                    <select name="rating" id="rating" class="field-input" required>
                        <option value="" disabled selected>Select a rating</option>
                        <?php for ($i=1;$i<=10;$i++) echo "<option value=\"$i\">$i</option>"; ?>
                    </select>
                </div>
                <div>
                    <label for="notes" class="field-label lang" data-lang-en="Personal Notes" data-lang-zh="個人筆記">Personal Notes</label>
                    <textarea name="notes" id="notes" rows="4" class="field-input" style="resize:vertical;" placeholder="e.g., Need to work on posture..."></textarea>
                </div>
                <div class="pt-2">
                    <button type="submit" class="w-full py-2.5 rounded-xl bg-accent hover:bg-accent-dark text-white font-bold transition lang" data-lang-en="Save Log" data-lang-zh="儲存日誌">Save Log</button>
                </div>
            </form>
        </div>
    </div>

    <?php
    if (function_exists('member_lang_script_tags')) {
        echo member_lang_script_tags();
        if ($TL_DEBUG) {
            tl_debug_step('member_lang_script_tags echoed');
        }
    } elseif ($TL_DEBUG) {
        tl_debug_step('member_lang_script_tags missing');
    }
    ?>
    <?php if ($TL_DEBUG): ?>
    <div id="tl-debug-panel">
        <h3>Training Log Debug (remove ?tl_debug=1 when done)</h3>
        <ol>
            <?php foreach ($TL_DEBUG_STEPS as $step): ?>
                <li><?php echo htmlspecialchars($step, ENT_QUOTES, 'UTF-8'); ?></li>
            <?php endforeach; ?>
        </ol>
    </div>
    <?php endif; ?>
    <script>window.__memberDefaultLang = <?php echo json_encode($member_default_lang); ?>;</script>
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        const unloggedList       = document.getElementById('unlogged-sessions-list');
        const historyList        = document.getElementById('log-history-list');
        const logModal           = document.getElementById('log-modal');
        const closeLogModalBtn   = document.getElementById('close-log-modal');
        const logForm            = document.getElementById('log-form');
        const addManualSessionBtn= document.getElementById('add-manual-session-btn');

        let currentLang      = MemberLang.resolveCurrentLang();
        let logHistoryCache  = [];
        let unloggedCache    = [];
        let selectedMonth    = new Date().toISOString().slice(0, 7);
        let selectedClassKey = '';

        function shiftMonth(ym, delta) {
            const [y, m] = ym.split('-').map(Number);
            const d = new Date(y, m - 1 + delta, 1);
            return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}`;
        }
        function monthTitle(ym) {
            if (!ym) return currentLang === 'zh' ? '全部月份' : 'All months';
            const [y, m] = ym.split('-').map(Number);
            return new Date(y, m - 1, 1).toLocaleDateString(currentLang === 'zh' ? 'zh-Hant' : 'en', { month: 'long', year: 'numeric' });
        }
        function formatDay(iso) {
            if (!iso) return '';
            const d = new Date(iso + 'T00:00:00');
            return d.toLocaleDateString(currentLang === 'zh' ? 'zh-Hant' : 'en', { weekday: 'short', month: 'short', day: 'numeric' });
        }
        function entryClassKey(entry) {
            return entry.name || entry.name_zh || 'manual';
        }
        function entryClassLabel(entry) {
            return entry.name
                ? MemberLang.classDisplayName(entry, currentLang)
                : (currentLang === 'zh' ? '手動輸入' : 'Manual Entry');
        }

        function escHtml(s) {
            return String(s ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
        }

        function coachSummaryText(entry) {
            const en = (entry.coach_summary_en || '').trim();
            const zh = (entry.coach_summary_zh || '').trim();
            return currentLang === 'zh' ? (zh || en) : (en || zh);
        }

        // "en:closed guard|zh:抓頭" → tags for the current language (falls back to the other)
        function coachSummaryTags(entry) {
            const byLang = { en: [], zh: [] };
            String(entry.coach_summary_tags || '').split('|').forEach(item => {
                const i = item.indexOf(':');
                if (i > 0 && byLang[item.slice(0, i)]) byLang[item.slice(0, i)].push(item.slice(i + 1));
            });
            const primary = currentLang === 'zh' ? byLang.zh : byLang.en;
            return primary.length ? primary : (currentLang === 'zh' ? byLang.en : byLang.zh);
        }

        function coachSummaryHtml(entry, withTags = true) {
            const text = coachSummaryText(entry);
            if (!text) return '';
            const tags = withTags ? coachSummaryTags(entry) : [];
            const chips = tags.length
                ? `<div class="flex flex-wrap gap-1 mb-2">${tags.map(t =>
                    `<button type="button" class="summary-tag text-[10px] font-semibold px-1.5 py-0.5 rounded-md bg-amber-500/10 text-amber-300 border border-amber-500/25 hover:bg-amber-500/20" data-tag="${escHtml(t)}">#${escHtml(t)}</button>`
                  ).join('')}</div>`
                : '';
            return `<div class="mt-3 p-3 rounded-lg border border-amber-500/20 bg-amber-500/5">
                <p class="text-[11px] font-bold uppercase tracking-wider text-amber-400/90 mb-1 lang" data-lang-en="Coach's Summary" data-lang-zh="教練總結">Coach's Summary</p>
                ${chips}
                <p class="text-xs text-slate-300 whitespace-pre-wrap">${escHtml(text)}</p>
            </div>`;
        }

        function updateLanguage() {
            currentLang = MemberLang.updateLanguage({
                dashboardToggle: true,
                enSelectors: ['#lang-en-desktop'],
                zhSelectors: ['#lang-zh-desktop']
            });
        }
        MemberLang.init({
            dashboardToggle: true,
            enSelectors: ['#lang-en-desktop'],
            zhSelectors: ['#lang-zh-desktop'],
            onUpdate: function(lang) { currentLang = lang; }
        });
        currentLang = MemberLang.currentLang;
        document.getElementById('lang-en-desktop').addEventListener('click', () => loadData());
        document.getElementById('lang-zh-desktop').addEventListener('click', () => loadData());

        // ── API ───────────────────────────────────────────────────────
        async function apiCall(action, formData) {
            formData.append('action', action);
            try {
                const url = new URL(window.location.href);
                const fetchUrl = url.search ? `${window.location.pathname}${url.search}` : window.location.pathname;
                const response = await fetch(fetchUrl, { method: 'POST', body: formData });
                return await response.json();
            } catch (error) {
                console.error('API Call Error:', error);
                return { success: false, message: 'A network error occurred.' };
            }
        }

        async function loadData() { loadUnloggedSessions(); loadLogHistory(); }

        // ── Unlogged Sessions ─────────────────────────────────────────
        async function loadUnloggedSessions() {
            unloggedList.innerHTML = '<div class="loader"></div>';
            const result = await apiCall('get_unlogged_sessions', new FormData());
            unloggedList.innerHTML = '';
            unloggedCache = result.success ? (result.sessions || []) : [];
            if (result.success && result.sessions.length > 0) {
                result.sessions.forEach(session => {
                    const sessionName = MemberLang.classDisplayName(session, currentLang);
                    const el = document.createElement('div');
                    el.className = 'flex items-center justify-between p-3 rounded-xl bg-amber-500/08 border border-amber-500/20 mb-2';
                    el.innerHTML = `
                        <div class="min-w-0 mr-3">
                            <p class="font-semibold text-slate-200 text-sm truncate">${sessionName}</p>
                            <p class="text-xs text-slate-600 mt-0.5">${session.booking_date}</p>
                        </div>
                        <button class="log-session-btn flex-shrink-0 text-xs font-semibold px-3 py-1.5 rounded-lg bg-accent/15 text-accent border border-accent/30 hover:bg-accent/25 transition"
                                data-booking-id="${session.booking_id}" data-session-date="${session.booking_date}" data-class-name="${sessionName}">
                            <span class="lang" data-lang-en="Log" data-lang-zh="記錄">Log</span>
                        </button>`;
                    unloggedList.appendChild(el);
                });
            } else {
                unloggedList.innerHTML = `<p class="text-center text-slate-600 text-sm py-6 lang" data-lang-en="All sessions are logged!" data-lang-zh="所有課程都已記錄！">All sessions are logged!</p>`;
            }
            updateLanguage();
        }

        // ── Log History ───────────────────────────────────────────────
        function ratingBar(r) {
            const pct = (r / 10) * 100;
            const col = r >= 8 ? '#22c55e' : r >= 5 ? '#f59e0b' : '#e11d48';
            return `<div class="flex items-center gap-2">
                <div class="flex-1 h-1.5 rounded-full bg-slate-800 overflow-hidden">
                    <div style="width:${pct}%;background:${col};" class="h-full rounded-full"></div>
                </div>
                <span class="text-xs font-bold" style="color:${col}">${r}/10</span>
            </div>`;
        }

        const logSearchInput = document.getElementById('log-search');
        const logSearchClear = document.getElementById('log-search-clear');
        const logMonthLabel  = document.getElementById('log-month-label');
        const logMonthPicker = document.getElementById('log-month-picker');
        const logMonthAll    = document.getElementById('log-month-all');
        const logClassChips  = document.getElementById('log-class-chips');

        function entryMatches(entry, q) {
            const haystack = [
                entry.name, entry.name_zh, entry.type, entry.topic_covered, entry.partners, entry.notes,
                entry.coach_summary_en, entry.coach_summary_zh, entry.coach_summary_tags, entry.session_date
            ].join(' ').toLowerCase();
            return q.split(/\s+/).every(word => haystack.includes(word));
        }

        function setLogSearch(q) {
            logSearchInput.value = q;
            renderLogHistory();
        }

        function filteredHistory() {
            const q = logSearchInput.value.trim().toLowerCase();
            return logHistoryCache.filter(entry => {
                if (!q && selectedMonth && String(entry.session_date || '').slice(0, 7) !== selectedMonth) return false;
                if (selectedClassKey && entryClassKey(entry) !== selectedClassKey) return false;
                if (q && !entryMatches(entry, q)) return false;
                return true;
            });
        }

        async function loadLogHistory() {
            historyList.innerHTML = '<div class="loader"></div>';
            const result = await apiCall('get_log_history', new FormData());
            logHistoryCache = result.success ? (result.history || []) : [];
            renderLogHistory();
        }

        function renderLogHistory() {
            const zh = currentLang === 'zh';
            logSearchInput.placeholder = zh ? '搜尋技術、標籤、筆記…' : 'Search techniques, tags, notes…';
            const q = logSearchInput.value.trim();
            logSearchClear.classList.toggle('hidden', !q);
            logMonthLabel.textContent = monthTitle(selectedMonth);
            logMonthAll.classList.toggle('active', !selectedMonth);
            logMonthPicker.value = selectedMonth || '';

            const monthPool = selectedMonth
                ? logHistoryCache.filter(e => String(e.session_date || '').slice(0, 7) === selectedMonth)
                : logHistoryCache;
            const seen = new Map();
            monthPool.forEach(e => {
                const key = entryClassKey(e);
                if (!seen.has(key)) seen.set(key, entryClassLabel(e));
            });
            let chips = `<button type="button" class="nav-chip ${selectedClassKey ? '' : 'active'}" data-class-key="">${escHtml(zh ? '全部課程' : 'All classes')}</button>`;
            seen.forEach((label, key) => {
                chips += `<button type="button" class="nav-chip ${selectedClassKey === key ? 'active' : ''}" data-class-key="${escHtml(key)}">${escHtml(label)}</button>`;
            });
            logClassChips.innerHTML = chips;

            const entries = filteredHistory();
            const searchHint = q ? (zh ? '（搜尋全部月份）' : ' (all months)') : '';
            document.getElementById('log-history-count').textContent = entries.length
                ? (zh ? `${entries.length} 堂課${searchHint}` : `${entries.length} sessions${searchHint}`)
                : '';
            historyList.innerHTML = '';
            if (logHistoryCache.length && !entries.length) {
                historyList.innerHTML = `<p class="text-center text-slate-600 text-sm py-10">${escHtml(q
                    ? (zh ? '沒有符合搜尋的課程。' : 'No sessions match your search.')
                    : (zh ? '這個月份尚無日誌。' : 'No sessions this month.'))}</p>`;
                updateLanguage();
                return;
            }
            if (entries.length > 0) {
                const groups = [];
                entries.forEach(entry => {
                    const last = groups[groups.length - 1];
                    if (!last || last.date !== entry.session_date) groups.push({ date: entry.session_date, items: [entry] });
                    else last.items.push(entry);
                });
                groups.forEach(g => {
                    const heading = document.createElement('p');
                    heading.className = 'date-heading mb-2 mt-1';
                    heading.textContent = formatDay(g.date);
                    historyList.appendChild(heading);
                    g.items.forEach(entry => {
                        const sessionName = entry.name
                            ? MemberLang.classDisplayName(entry, currentLang)
                            : `<span class="lang" data-lang-en="Manual Entry" data-lang-zh="手動輸入">Manual Entry</span>`;
                        const el = document.createElement('div');
                        el.className = 'p-4 rounded-xl border border-slate-800 bg-slate-900/40 hover:border-slate-700 transition mb-3';
                        el.innerHTML = `
                            <div class="flex items-start justify-between gap-3 mb-3">
                                <div class="min-w-0">
                                    <div class="flex items-center gap-2 flex-wrap">
                                        <p class="font-semibold text-slate-100 text-sm">${sessionName}</p>
                                        <span class="text-xs px-2 py-0.5 rounded-full bg-slate-800 text-slate-400 border border-slate-700">${entry.type}</span>
                                    </div>
                                </div>
                                <div class="flex-shrink-0 w-28">${ratingBar(entry.rating)}</div>
                            </div>
                            <div class="space-y-1.5 text-xs text-slate-400">
                                ${entry.topic_covered ? `<p><span class="text-slate-600 font-semibold lang" data-lang-en="Topic: " data-lang-zh="主題：">Topic: </span>${entry.topic_covered}</p>` : ''}
                                ${entry.partners     ? `<p><span class="text-slate-600 font-semibold lang" data-lang-en="Partners: " data-lang-zh="夥伴：">Partners: </span>${entry.partners}</p>` : ''}
                                ${entry.notes       ? `<p class="mt-2 pt-2 border-t border-slate-800 text-slate-500 whitespace-pre-wrap">${entry.notes}</p>` : ''}
                            </div>
                            ${coachSummaryHtml(entry)}
                            <div class="mt-3 pt-3 border-t border-slate-800/60 flex justify-end gap-3">
                                <button class="edit-log-btn text-xs font-semibold text-slate-400 hover:text-slate-200 transition" data-log-id="${entry.id}">
                                    <span class="lang" data-lang-en="Edit" data-lang-zh="編輯">Edit</span>
                                </button>
                                <button class="delete-log-btn text-xs font-semibold text-red-500/60 hover:text-red-400 transition" data-log-id="${entry.id}">
                                    <span class="lang" data-lang-en="Delete" data-lang-zh="刪除">Delete</span>
                                </button>
                            </div>`;
                        historyList.appendChild(el);
                    });
                });
            } else {
                historyList.innerHTML = `
                    <div class="py-12 text-center">
                        <svg class="w-10 h-10 text-slate-800 mx-auto mb-3" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
                        <p class="text-slate-600 text-sm lang" data-lang-en="No log history yet." data-lang-zh="尚無日誌歷史。">No log history yet.</p>
                    </div>`;
            }
            updateLanguage();
        }

        // ── Modal ─────────────────────────────────────────────────────
        function openLogModal(data = {}) {
            logForm.reset();
            document.getElementById('log_id_input').value      = data.id || '';
            document.getElementById('booking_id_input').value  = data.booking_id || '';
            document.getElementById('session_date_input').value= data.session_date || new Date().toISOString().slice(0,10);
            document.getElementById('log-modal-class-date').textContent = data.session_date || new Date().toISOString().slice(0,10);
            document.getElementById('type').value    = data.type || 'BJJ';
            document.getElementById('topic_covered').value = data.topic_covered || '';
            document.getElementById('partners').value= data.partners || '';
            document.getElementById('rating').value  = data.rating || '';
            document.getElementById('notes').value   = data.notes || '';

            const nameEl  = document.getElementById('log-modal-class-name');
            const titleEl = document.getElementById('log-modal-title');
            nameEl.textContent = data.className || '';
            if (!data.className && !data.id) nameEl.innerHTML = `<span class="lang" data-lang-en="Manual Log Entry" data-lang-zh="手動日誌記錄">Manual Log Entry</span>`;
            titleEl.setAttribute('data-lang-en', data.id ? 'Edit Log Entry' : 'Log Your Session');
            titleEl.setAttribute('data-lang-zh', data.id ? '編輯日誌記錄' : '記錄您的課程');

            const summaryEl = document.getElementById('log-modal-coach-summary');
            const summaryHtml = coachSummaryHtml(data, false);
            summaryEl.innerHTML = summaryHtml;
            summaryEl.classList.toggle('hidden', !summaryHtml);

            logModal.classList.remove('hidden');
            document.body.style.overflow = 'hidden';
            updateLanguage();
        }

        function closeModal() { logModal.classList.add('hidden'); document.body.style.overflow = ''; }

        unloggedList.addEventListener('click', e => {
            const btn = e.target.closest('.log-session-btn');
            if (!btn) return;
            const session = unloggedCache.find(s => String(s.booking_id) === btn.dataset.bookingId) || {};
            openLogModal({
                booking_id: btn.dataset.bookingId,
                session_date: btn.dataset.sessionDate,
                className: btn.dataset.className,
                coach_summary_en: session.coach_summary_en,
                coach_summary_zh: session.coach_summary_zh
            });
        });

        logSearchInput.addEventListener('input', renderLogHistory);
        logSearchClear.addEventListener('click', () => setLogSearch(''));
        document.getElementById('log-month-prev').addEventListener('click', () => {
            selectedMonth = shiftMonth(selectedMonth || new Date().toISOString().slice(0, 7), -1);
            renderLogHistory();
        });
        document.getElementById('log-month-next').addEventListener('click', () => {
            selectedMonth = shiftMonth(selectedMonth || new Date().toISOString().slice(0, 7), 1);
            renderLogHistory();
        });
        logMonthAll.addEventListener('click', () => {
            selectedMonth = '';
            renderLogHistory();
        });
        logMonthLabel.addEventListener('click', () => {
            if (typeof logMonthPicker.showPicker === 'function') logMonthPicker.showPicker();
            else logMonthPicker.click();
        });
        logMonthPicker.addEventListener('change', () => {
            if (logMonthPicker.value) {
                selectedMonth = logMonthPicker.value;
                renderLogHistory();
            }
        });
        logClassChips.addEventListener('click', e => {
            const chip = e.target.closest('[data-class-key]');
            if (!chip) return;
            selectedClassKey = chip.dataset.classKey;
            renderLogHistory();
        });

        historyList.addEventListener('click', async e => {
            const tagBtn = e.target.closest('.summary-tag');
            if (tagBtn) {
                setLogSearch(tagBtn.dataset.tag);
                logSearchInput.scrollIntoView({ behavior: 'smooth', block: 'center' });
                return;
            }
            const editBtn   = e.target.closest('.edit-log-btn');
            const deleteBtn = e.target.closest('.delete-log-btn');
            if (editBtn) {
                const logData = logHistoryCache.find(l => l.id == editBtn.dataset.logId);
                if (logData) openLogModal({ ...logData, className: logData.name ? MemberLang.classDisplayName(logData, currentLang) : '' });
            }
            if (deleteBtn) {
                const msg = MemberLang.msg('delete_log', currentLang);
                if (!confirm(msg)) return;
                const fd = new FormData();
                fd.append('log_id', deleteBtn.dataset.logId);
                const result = await apiCall('delete_log_entry', fd);
                if (result.success) loadData(); else alert(result.message);
            }
        });

        addManualSessionBtn.addEventListener('click', () => openLogModal());
        closeLogModalBtn.addEventListener('click', closeModal);
        logModal.addEventListener('click', e => { if (e.target === logModal) closeModal(); });

        logForm.addEventListener('submit', async e => {
            e.preventDefault();
            const result = await apiCall('save_log_entry', new FormData(logForm));
            if (result.success) { closeModal(); loadData(); } else { alert(result.message); }
        });

        loadData();
        updateLanguage();
    });
    </script>
</body>
</html>
