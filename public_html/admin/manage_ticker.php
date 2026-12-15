<?php
require_once '../db_config.php';
require_once 'admin_auth.php';

requireAdminAccess(['admin', 'coach']);

$cache_dir = dirname(__DIR__) . '/cache';

function clear_ticker_cache(string $cache_dir): void
{
    $patterns = [
        $cache_dir . '/ticker_cache.json',
        $cache_dir . '/ticker_cache_en.json',
        $cache_dir . '/ticker_cache_zh.json',
    ];
    foreach ($patterns as $file) {
        if (file_exists($file)) {
            @unlink($file);
        }
    }
}

function redirect_ticker(string $result): void
{
    header('Location: manage_ticker.php?' . $result . '=1');
    exit;
}

function sanitize_ticker_icon(string $icon): string
{
    $icon = trim($icon);
    if ($icon === '') {
        return '⭐';
    }
    if (function_exists('mb_substr')) {
        return mb_substr($icon, 0, 5);
    }
    return substr($icon, 0, 5);
}

function sanitize_ticker_message(string $message): string
{
    $message = trim($message);
    if (function_exists('mb_substr')) {
        return mb_substr($message, 0, 255);
    }
    return substr($message, 0, 255);
}

function parse_ticker_expires(?string $expires_at): ?string
{
    $expires_at = trim((string) $expires_at);
    if ($expires_at === '') {
        return null;
    }
    $dt = DateTime::createFromFormat('Y-m-d', $expires_at);
    if (!$dt || $dt->format('Y-m-d') !== $expires_at) {
        return null;
    }
    return $expires_at;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $ok = false;

    if ($action === 'add') {
        $icon = sanitize_ticker_icon($_POST['icon'] ?? '⭐');
        $message = sanitize_ticker_message($_POST['message'] ?? '');
        $message_zh = sanitize_ticker_message($_POST['message_zh'] ?? '');
        $sort_order = (int) ($_POST['sort_order'] ?? 0);
        $expires_at = parse_ticker_expires($_POST['expires_at'] ?? '');

        if ($message !== '') {
            if ($expires_at === null && trim((string) ($_POST['expires_at'] ?? '')) !== '') {
                redirect_ticker('error');
            }

            $sql = 'INSERT INTO ticker_items (message, message_zh, icon, sort_order, expires_at) VALUES (?, ?, ?, ?, ?)';
            try {
                if ($stmt = mysqli_prepare($link, $sql)) {
                    mysqli_stmt_bind_param($stmt, 'sssis', $message, $message_zh, $icon, $sort_order, $expires_at);
                    $ok = mysqli_stmt_execute($stmt);
                    mysqli_stmt_close($stmt);
                }
            } catch (mysqli_sql_exception $e) {
                $ok = false;
            }
        }
    } elseif ($action === 'edit') {
        $id = (int) ($_POST['id'] ?? 0);
        $icon = sanitize_ticker_icon($_POST['icon'] ?? '⭐');
        $message = sanitize_ticker_message($_POST['message'] ?? '');
        $message_zh = sanitize_ticker_message($_POST['message_zh'] ?? '');
        $sort_order = (int) ($_POST['sort_order'] ?? 0);
        $expires_at = parse_ticker_expires($_POST['expires_at'] ?? '');

        if ($id > 0 && $message !== '') {
            if ($expires_at === null && trim((string) ($_POST['expires_at'] ?? '')) !== '') {
                redirect_ticker('error');
            }

            $sql = 'UPDATE ticker_items SET message = ?, message_zh = ?, icon = ?, sort_order = ?, expires_at = ? WHERE id = ?';
            try {
                if ($stmt = mysqli_prepare($link, $sql)) {
                    mysqli_stmt_bind_param($stmt, 'sssisi', $message, $message_zh, $icon, $sort_order, $expires_at, $id);
                    $ok = mysqli_stmt_execute($stmt);
                    mysqli_stmt_close($stmt);
                }
            } catch (mysqli_sql_exception $e) {
                $ok = false;
            }
        }
    } elseif ($action === 'delete') {
        $id = (int) ($_POST['id'] ?? 0);
        if ($id > 0) {
            $sql = 'DELETE FROM ticker_items WHERE id = ?';
            try {
                if ($stmt = mysqli_prepare($link, $sql)) {
                    mysqli_stmt_bind_param($stmt, 'i', $id);
                    $ok = mysqli_stmt_execute($stmt);
                    mysqli_stmt_close($stmt);
                }
            } catch (mysqli_sql_exception $e) {
                $ok = false;
            }
        }
    } elseif ($action === 'toggle') {
        $id = (int) ($_POST['id'] ?? 0);
        if ($id > 0) {
            $sql = 'UPDATE ticker_items SET is_active = IF(is_active = 1, 0, 1) WHERE id = ?';
            try {
                if ($stmt = mysqli_prepare($link, $sql)) {
                    mysqli_stmt_bind_param($stmt, 'i', $id);
                    $ok = mysqli_stmt_execute($stmt);
                    mysqli_stmt_close($stmt);
                }
            } catch (mysqli_sql_exception $e) {
                $ok = false;
            }
        }
    }

    if ($ok) {
        clear_ticker_cache($cache_dir);
        redirect_ticker('success');
    }

    redirect_ticker('error');
}

$items = [];
$table_missing = false;

try {
    $sql = 'SELECT id, message, message_zh, icon, is_active, sort_order, expires_at, created_at FROM ticker_items ORDER BY sort_order ASC, id ASC';
    if ($result = mysqli_query($link, $sql)) {
        while ($row = mysqli_fetch_assoc($result)) {
            $items[] = $row;
        }
        mysqli_free_result($result);
    }
} catch (mysqli_sql_exception $e) {
    if (stripos($e->getMessage(), 'ticker_items') !== false) {
        $table_missing = true;
    } else {
        throw $e;
    }
}

$show_success = isset($_GET['success']);
$show_error = isset($_GET['error']);
$session_name = $_SESSION['full_name'] ?? $_SESSION['username'] ?? 'Admin';
$first_name = htmlspecialchars(explode(' ', $session_name)[0]);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ticker — Admin Portal</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: { sans: ['Inter', 'system-ui', 'sans-serif'] }
                }
            }
        }
    </script>
    <link rel="icon" href="/favicon.png" type="image/png">
    <link href="https://fonts.googleapis.com/css2?family=Inter:ital,opsz,wght@0,14..32,100..900;1,14..32,100..900&display=swap" rel="stylesheet">
    <style>
        * { -webkit-font-smoothing: antialiased; box-sizing: border-box; }
        body { background: #08080a; }
        #sidebar { width: 232px; transition: width 0.22s cubic-bezier(0.4, 0, 0.2, 1); }
        #sidebar.collapsed { width: 60px; }
        #sidebar.collapsed .sb-label, #sidebar.collapsed .sb-group-label, #sidebar.collapsed .sb-badge { opacity: 0; width: 0; overflow: hidden; pointer-events: none; }
        #sidebar.collapsed .sb-group-label { height: 0; margin: 0; padding: 0; }
        #sidebar.collapsed .nav-item { justify-content: center; padding-left: 0; padding-right: 0; }
        #sidebar.collapsed .nav-group { border-top: 1px solid rgba(255,255,255,0.04); padding-top: 8px; }
        #main-content { margin-left: 232px; transition: margin-left 0.22s cubic-bezier(0.4, 0, 0.2, 1); }
        #main-content.shifted { margin-left: 60px; }
        .nav-item { display: flex; align-items: center; gap: 9px; padding: 7px 10px; border-radius: 8px; color: #6b7280; font-size: 13px; font-weight: 500; transition: background 0.12s, color 0.12s; text-decoration: none; white-space: nowrap; overflow: hidden; position: relative; }
        .nav-item:hover { background: rgba(255,255,255,0.05); color: #cbd5e1; }
        .nav-item.active { background: rgba(124,58,237,0.15); color: #a78bfa; }
        .nav-item.active .nav-icon { color: #8b5cf6; }
        .nav-icon { flex-shrink: 0; width: 16px; height: 16px; }
        .stat-card { background: #111115; border: 1px solid rgba(255,255,255,0.06); border-radius: 12px; padding: 18px 20px; transition: border-color 0.2s; }
        .stat-card:hover { border-color: rgba(255,255,255,0.1); }
        .btn-primary { display: inline-flex; align-items: center; gap: 6px; background: #7c3aed; color: #fff; font-size: 12px; font-weight: 600; padding: 6px 13px; border-radius: 7px; text-decoration: none; transition: background 0.12s; white-space: nowrap; border: none; cursor: pointer; }
        .btn-primary:hover { background: #6d28d9; }
        .btn-ghost { display: inline-flex; align-items: center; gap: 6px; background: rgba(255,255,255,0.06); color: #94a3b8; font-size: 12px; font-weight: 500; padding: 6px 13px; border-radius: 7px; text-decoration: none; border: 1px solid rgba(255,255,255,0.07); transition: background 0.12s, color 0.12s; white-space: nowrap; cursor: pointer; }
        .btn-ghost:hover { background: rgba(255,255,255,0.1); color: #e2e8f0; }
        .section-label { font-size: 10px; font-weight: 700; letter-spacing: 0.12em; text-transform: uppercase; color: #4b5563; margin-bottom: 10px; }
        .field-input { width: 100%; background: rgba(255,255,255,0.04); border: 1px solid rgba(255,255,255,0.08); border-radius: 8px; padding: 8px 12px; font-size: 13px; color: #e2e8f0; }
        .field-input:focus { outline: none; border-color: rgba(124,58,237,0.45); }
        .ticker-table { width: 100%; border-collapse: collapse; }
        .ticker-table th { text-align: left; font-size: 10px; font-weight: 700; letter-spacing: 0.08em; text-transform: uppercase; color: #64748b; padding: 10px 12px; border-bottom: 1px solid rgba(255,255,255,0.06); }
        .ticker-table td { padding: 12px; border-bottom: 1px solid rgba(255,255,255,0.04); font-size: 13px; color: #cbd5e1; vertical-align: middle; }
        .ticker-table tr.inactive-row { opacity: 0.45; }
        .banner { border-radius: 10px; padding: 12px 16px; font-size: 13px; display: flex; align-items: center; justify-content: space-between; gap: 12px; }
        .banner-success { background: rgba(16,185,129,0.1); border: 1px solid rgba(16,185,129,0.3); color: #6ee7b7; }
        .banner-error { background: rgba(239,68,68,0.1); border: 1px solid rgba(239,68,68,0.3); color: #fca5a5; }
        .status-pill { display: inline-flex; align-items: center; font-size: 11px; font-weight: 600; padding: 4px 10px; border-radius: 999px; border: none; cursor: pointer; }
        .status-pill.active { background: rgba(16,185,129,0.15); color: #6ee7b7; }
        .status-pill.inactive { background: rgba(100,116,139,0.15); color: #94a3b8; }
        .action-link { font-size: 12px; font-weight: 600; color: #a78bfa; background: none; border: none; cursor: pointer; padding: 0; }
        .action-link.danger { color: #f87171; }
        @media (max-width: 639px) {
            #sidebar { transform: translateX(-100%); transition: transform 0.25s cubic-bezier(0.4,0,0.2,1); width: 232px !important; z-index: 50; box-shadow: 4px 0 32px rgba(0,0,0,0.7); }
            #sidebar.mobile-open { transform: translateX(0); }
            #main-content { margin-left: 0 !important; }
            #mobile-overlay { display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.6); z-index: 49; backdrop-filter: blur(2px); }
            #mobile-overlay.visible { display: block; }
        }
    </style>
</head>
<body class="text-slate-200 font-sans overflow-x-hidden">

<div id="mobile-overlay"></div>

<aside id="sidebar" class="fixed left-0 top-0 h-full bg-[#0c0c0f] border-r border-white/[0.05] flex flex-col z-40 overflow-hidden">
    <div class="flex items-center gap-3 px-4 h-[58px] border-b border-white/[0.05] flex-shrink-0">
        <div class="w-8 h-8 bg-violet-700 rounded-lg flex items-center justify-center flex-shrink-0">
            <svg class="w-4 h-4 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75m-3-7.036A11.959 11.959 0 013.598 6 11.99 11.99 0 003 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285z"/></svg>
        </div>
        <div class="sb-label transition-all duration-200 overflow-hidden">
            <p class="text-white font-bold text-sm tracking-wider leading-none">CATCH JJ</p>
            <p class="text-slate-600 text-[9px] font-semibold tracking-[0.18em] mt-0.5">ADMIN PORTAL</p>
        </div>
    </div>
    <nav class="flex-1 overflow-y-auto overflow-x-hidden py-3 px-2 space-y-4">
        <div class="nav-group">
            <p class="sb-group-label section-label px-3 mb-1 transition-all duration-200">Overview</p>
            <a href="admin_dashboard.php" class="nav-item">
                <svg class="nav-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7"><rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/></svg>
                <span class="sb-label">Dashboard</span>
            </a>
        </div>
        <div class="nav-group">
            <p class="sb-group-label section-label px-3 mb-1 transition-all duration-200">Content</p>
            <a href="manage_content.php" class="nav-item">
                <svg class="nav-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7"><path stroke-linecap="round" stroke-linejoin="round" d="M12 7.5h1.5m-1.5 3h1.5m-7.5 3h7.5m-7.5 3h7.5m3-9h3.375c.621 0 1.125.504 1.125 1.125V18a2.25 2.25 0 01-2.25 2.25M16.5 7.5V18a2.25 2.25 0 002.25 2.25M16.5 7.5V4.875c0-.621-.504-1.125-1.125-1.125H4.125C3.504 3.75 3 4.254 3 4.875V18a2.25 2.25 0 002.25 2.25h13.5M6 7.5h3v3H6v-3z"/></svg>
                <span class="sb-label">Site Content</span>
            </a>
            <a href="manage_ticker.php" class="nav-item active">
                <svg class="nav-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7"><path stroke-linecap="round" stroke-linejoin="round" d="M7.5 8.25h9m-9 3H12m-9.75 1.51c0 1.6 1.123 2.994 2.707 3.227 1.129.166 2.27.293 3.423.379.35.026.67.21.865.501L12 21l2.755-4.133a1.14 1.14 0 01.865-.501 48.172 48.172 0 003.423-.379c1.584-.233 2.707-1.626 2.707-3.228V6.741c0-1.602-1.123-2.995-2.707-3.228A48.394 48.394 0 0012 3c-2.392 0-4.744.175-7.043.513C3.373 3.746 2.25 5.14 2.25 6.741v6.018z"/></svg>
                <span class="sb-label">Ticker</span>
            </a>
            <a href="manage_popup_announcements.php" class="nav-item">
                <svg class="nav-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7"><path stroke-linecap="round" stroke-linejoin="round" d="M10.34 15.84h3.32M12 12V7.5m10 4.5a8 8 0 11-16 0 8 8 0 0116 0z"/></svg>
                <span class="sb-label">Popup Announcements</span>
            </a>
            <a href="manage_blog.php" class="nav-item">
                <svg class="nav-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7"><path stroke-linecap="round" stroke-linejoin="round" d="M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L6.832 19.82a4.5 4.5 0 01-1.897 1.13l-2.685.8.8-2.685a4.5 4.5 0 011.13-1.897L16.863 4.487zm0 0L19.5 7.125"/></svg>
                <span class="sb-label">Blog</span>
            </a>
            <a href="manage_technique.php" class="nav-item">
                <svg class="nav-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7"><path stroke-linecap="round" stroke-linejoin="round" d="M5.25 5.653c0-.856.917-1.398 1.667-.986l11.54 6.348a1.125 1.125 0 010 1.971l-11.54 6.347a1.125 1.125 0 01-1.667-.985V5.653z"/></svg>
                <span class="sb-label">Techniques</span>
            </a>
            <a href="manage_events.php" class="nav-item">
                <svg class="nav-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7"><path stroke-linecap="round" stroke-linejoin="round" d="M21 7.5l-9-5.25L3 7.5m18 0l-9 5.25m9-5.25v9l-9 5.25M3 7.5l9 5.25M3 7.5v9l9 5.25m0-9v9"/></svg>
                <span class="sb-label">Events</span>
            </a>
        </div>
    </nav>
    <div class="p-2.5 border-t border-white/[0.05] flex-shrink-0">
        <div class="flex items-center gap-2.5 px-1.5 py-1">
            <div class="w-7 h-7 rounded-full bg-violet-700/25 flex items-center justify-center flex-shrink-0 text-violet-400 font-bold text-xs"><?php echo strtoupper(substr($session_name, 0, 1)); ?></div>
            <div class="sb-label flex-1 min-w-0 transition-all duration-200 overflow-hidden">
                <p class="text-slate-300 text-xs font-semibold truncate"><?php echo htmlspecialchars($session_name); ?></p>
                <p class="text-slate-600 text-[10px] font-medium">Administrator</p>
            </div>
            <a href="../logout.php" class="sb-label text-slate-600 hover:text-slate-400 transition-colors duration-150 flex-shrink-0" title="Logout">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0013.5 3h-6a2.25 2.25 0 00-2.25 2.25v13.5A2.25 2.25 0 007.5 21h6a2.25 2.25 0 002.25-2.25V15M12 9l-3 3m0 0l3 3m-3-3h12.75"/></svg>
            </a>
        </div>
    </div>
</aside>

<main id="main-content" class="min-h-screen">
    <header class="sticky top-0 z-30 bg-[#08080a]/90 backdrop-blur-sm border-b border-white/[0.05] px-4 sm:px-6 h-[58px] flex items-center justify-between gap-4">
        <div class="flex items-center gap-3 min-w-0">
            <button id="sidebar-toggle" class="text-slate-600 hover:text-slate-400 transition-colors p-1 -ml-1 flex-shrink-0" aria-label="Toggle sidebar">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5"/></svg>
            </button>
            <div class="min-w-0">
                <p class="text-slate-300 text-sm font-semibold leading-none">Homepage Ticker</p>
                <p class="text-slate-700 text-[10px] font-medium mt-0.5 leading-none"><?php echo date('l, F j, Y'); ?></p>
            </div>
        </div>
        <div class="flex items-center gap-2 flex-shrink-0">
            <a href="../index.php" target="_blank" class="btn-ghost">View homepage</a>
            <a href="../logout.php" class="btn-ghost">Logout</a>
        </div>
    </header>

    <div class="px-4 sm:px-6 py-6 sm:py-8 space-y-6 max-w-[1200px]">
        <div>
            <h1 class="text-xl font-bold text-white">Social proof ticker</h1>
            <p class="text-slate-600 text-sm mt-0.5">Manage the scrolling message strip below the homepage navigation.</p>
        </div>

        <?php if ($show_success): ?>
        <div class="banner banner-success" id="flash-banner">
            <span>Changes saved. The homepage cache was cleared.</span>
            <button type="button" class="btn-ghost" onclick="document.getElementById('flash-banner').remove()">Dismiss</button>
        </div>
        <?php endif; ?>

        <?php if ($show_error): ?>
        <div class="banner banner-error" id="flash-banner">
            <span>Something went wrong. Please check your input and try again.</span>
            <button type="button" class="btn-ghost" onclick="document.getElementById('flash-banner').remove()">Dismiss</button>
        </div>
        <?php endif; ?>

        <?php if ($table_missing): ?>
        <div class="banner banner-error">
            <span>The ticker database table has not been created yet. Run the one-time setup first.</span>
            <a href="../setup_ticker.php" class="btn-primary">Run setup</a>
        </div>
        <?php endif; ?>

        <div class="stat-card">
            <p class="section-label mb-4">Add new item</p>
            <form method="post" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-4 items-end">
                <input type="hidden" name="action" value="add">
                <label class="lg:col-span-1 block">
                    <span class="text-[11px] font-semibold text-slate-500 uppercase tracking-wide">Icon</span>
                    <input type="text" name="icon" value="⭐" maxlength="5" class="field-input mt-1.5">
                </label>
                <label class="lg:col-span-3 block">
                    <span class="text-[11px] font-semibold text-slate-500 uppercase tracking-wide">Message (English) *</span>
                    <input type="text" name="message" required maxlength="255" class="field-input mt-1.5" placeholder="e.g. Kai won gold at the Marianas Open">
                </label>
                <label class="lg:col-span-3 block">
                    <span class="text-[11px] font-semibold text-slate-500 uppercase tracking-wide">Message (中文)</span>
                    <input type="text" name="message_zh" maxlength="255" class="field-input mt-1.5" placeholder="e.g. Kai 在馬利亞納公開賽奪得金牌">
                </label>
                <label class="lg:col-span-2 block">
                    <span class="text-[11px] font-semibold text-slate-500 uppercase tracking-wide">Expires</span>
                    <input type="date" name="expires_at" class="field-input mt-1.5">
                </label>
                <label class="lg:col-span-1 block">
                    <span class="text-[11px] font-semibold text-slate-500 uppercase tracking-wide">Sort</span>
                    <input type="number" name="sort_order" value="0" class="field-input mt-1.5">
                </label>
                <div class="lg:col-span-2">
                    <button type="submit" class="btn-primary w-full justify-center py-2.5">Add item</button>
                </div>
            </form>
        </div>

        <div class="stat-card overflow-x-auto">
            <p class="section-label mb-4">All items</p>
            <?php if (empty($items)): ?>
                <p class="text-slate-500 text-sm py-6 text-center">No ticker items yet. Run <a href="../setup_ticker.php" class="text-violet-400 hover:underline">setup_ticker.php</a> or add one above.</p>
            <?php else: ?>
            <table class="ticker-table">
                <thead>
                    <tr>
                        <th>Icon</th>
                        <th>Messages</th>
                        <th>Status</th>
                        <th>Expires</th>
                        <th>Sort</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($items as $item): ?>
                    <?php
                    $row_id = (int) $item['id'];
                    $is_active = (int) $item['is_active'] === 1;
                    $expires_display = $item['expires_at'] ? date('M j, Y', strtotime($item['expires_at'])) : 'Permanent';
                    ?>
                    <tr class="<?php echo $is_active ? '' : 'inactive-row'; ?>" id="row-<?php echo $row_id; ?>">
                        <td colspan="6" class="p-0 border-none">
                            <div class="row-view grid grid-cols-[60px_minmax(220px,1fr)_100px_120px_70px_140px] gap-2 items-center px-3 py-3">
                                <span class="text-lg"><?php echo htmlspecialchars($item['icon']); ?></span>
                                <span>
                                    <span class="block text-slate-200"><?php echo htmlspecialchars($item['message']); ?></span>
                                    <?php if (!empty($item['message_zh'])): ?>
                                        <span class="block text-slate-500 text-xs mt-0.5"><?php echo htmlspecialchars($item['message_zh']); ?></span>
                                    <?php else: ?>
                                        <span class="block text-slate-600 text-xs mt-0.5 italic">No Chinese translation</span>
                                    <?php endif; ?>
                                </span>
                                <span>
                                    <form method="post" class="inline">
                                        <input type="hidden" name="action" value="toggle">
                                        <input type="hidden" name="id" value="<?php echo $row_id; ?>">
                                        <button type="submit" class="status-pill <?php echo $is_active ? 'active' : 'inactive'; ?>">
                                            <?php echo $is_active ? 'Active' : 'Inactive'; ?>
                                        </button>
                                    </form>
                                </span>
                                <span class="text-slate-500 text-xs"><?php echo htmlspecialchars($expires_display); ?></span>
                                <span class="font-mono text-slate-400"><?php echo (int) $item['sort_order']; ?></span>
                                <span class="space-x-3 whitespace-nowrap">
                                    <button type="button" class="action-link edit-btn" data-id="<?php echo $row_id; ?>">Edit</button>
                                    <form method="post" class="inline" onsubmit="return confirm('Delete this ticker item?');">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id" value="<?php echo $row_id; ?>">
                                        <button type="submit" class="action-link danger">Delete</button>
                                    </form>
                                </span>
                            </div>
                            <form method="post" class="row-edit hidden px-3 py-3 border-t border-white/[0.04] bg-white/[0.02]">
                                <input type="hidden" name="action" value="edit">
                                <input type="hidden" name="id" value="<?php echo $row_id; ?>">
                                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3 items-end">
                                    <label class="lg:col-span-1 block">
                                        <span class="text-[11px] font-semibold text-slate-500 uppercase tracking-wide">Icon</span>
                                        <input type="text" name="icon" value="<?php echo htmlspecialchars($item['icon']); ?>" maxlength="5" class="field-input mt-1.5">
                                    </label>
                                    <label class="lg:col-span-3 block">
                                        <span class="text-[11px] font-semibold text-slate-500 uppercase tracking-wide">Message (English)</span>
                                        <input type="text" name="message" value="<?php echo htmlspecialchars($item['message']); ?>" required maxlength="255" class="field-input mt-1.5">
                                    </label>
                                    <label class="lg:col-span-3 block">
                                        <span class="text-[11px] font-semibold text-slate-500 uppercase tracking-wide">Message (中文)</span>
                                        <input type="text" name="message_zh" value="<?php echo htmlspecialchars($item['message_zh'] ?? ''); ?>" maxlength="255" class="field-input mt-1.5">
                                    </label>
                                    <label class="lg:col-span-2 block">
                                        <span class="text-[11px] font-semibold text-slate-500 uppercase tracking-wide">Expires</span>
                                        <input type="date" name="expires_at" value="<?php echo $item['expires_at'] ? htmlspecialchars($item['expires_at']) : ''; ?>" class="field-input mt-1.5">
                                    </label>
                                    <label class="lg:col-span-1 block">
                                        <span class="text-[11px] font-semibold text-slate-500 uppercase tracking-wide">Sort</span>
                                        <input type="number" name="sort_order" value="<?php echo (int) $item['sort_order']; ?>" class="field-input mt-1.5">
                                    </label>
                                    <div class="lg:col-span-2 flex gap-2">
                                        <button type="submit" class="btn-primary flex-1 justify-center py-2">Save</button>
                                        <button type="button" class="btn-ghost cancel-edit flex-1 justify-center py-2">Cancel</button>
                                    </div>
                                </div>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            <?php endif; ?>
        </div>
    </div>
</main>

<script>
(function () {
    const sidebar = document.getElementById('sidebar');
    const main = document.getElementById('main-content');
    const toggle = document.getElementById('sidebar-toggle');
    const overlay = document.getElementById('mobile-overlay');
    const STORAGE_KEY = 'catchjj_sidebar_collapsed';
    let collapsed = localStorage.getItem(STORAGE_KEY) === 'true';
    let mobileOpen = false;
    const isMobile = () => window.innerWidth < 640;

    function applyDesktop() {
        if (collapsed) {
            sidebar.classList.add('collapsed');
            main.classList.add('shifted');
        } else {
            sidebar.classList.remove('collapsed');
            main.classList.remove('shifted');
        }
    }

    function openMobile() {
        mobileOpen = true;
        sidebar.classList.add('mobile-open');
        overlay.classList.add('visible');
        document.body.style.overflow = 'hidden';
    }

    function closeMobile() {
        mobileOpen = false;
        sidebar.classList.remove('mobile-open');
        overlay.classList.remove('visible');
        document.body.style.overflow = '';
    }

    if (!isMobile()) applyDesktop();

    toggle.addEventListener('click', function () {
        if (isMobile()) {
            mobileOpen ? closeMobile() : openMobile();
        } else {
            collapsed = !collapsed;
            localStorage.setItem(STORAGE_KEY, collapsed);
            applyDesktop();
        }
    });

    overlay.addEventListener('click', closeMobile);

    document.querySelectorAll('.edit-btn').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const row = btn.closest('tr');
            row.querySelector('.row-view').classList.add('hidden');
            row.querySelector('.row-edit').classList.remove('hidden');
        });
    });

    document.querySelectorAll('.cancel-edit').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const row = btn.closest('tr');
            row.querySelector('.row-edit').classList.add('hidden');
            row.querySelector('.row-view').classList.remove('hidden');
        });
    });
})();
</script>
</body>
</html>
<?php mysqli_close($link); ?>
