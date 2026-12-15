<?php
// THE FIX: Include the database config FIRST.
require_once "../db_config.php";
require_once "../includes/role_helpers.php";
require_once "../includes/trial_member_helpers.php";
require_once "../includes/payment_notification_helpers.php";
require_once "../includes/user_account_helpers.php";
$cctHelpers = dirname(__DIR__) . "/cct_helpers.php";
if (is_file($cctHelpers)) {
    require_once $cctHelpers;
}

ensureUserAccountColumns($link);

// Now that the settings are loaded, start the session.
session_start();

// Include the admin authentication helper
require_once "admin_auth.php";

// Check if the user has admin access
requireAdminAccess(['admin', 'coach']);

$user_id = $_SESSION['id'];
 
// --- Fetch Stats for the Dashboard ---
$member_payment_counts = fetchMemberPaymentCounts($link);
$paid_members = $member_payment_counts['paid'];
$paid_adults = $member_payment_counts['paid_adults'];
$paid_children = $member_payment_counts['paid_children'];

$total_members_sql = "SELECT COUNT(id) AS total_members FROM users WHERE role = 'member'";
$total_members_result = mysqli_query($link, $total_members_sql);
$total_members = mysqli_fetch_assoc($total_members_result)['total_members'];

$active_booking_sql = "(status IN ('booked', 'confirmed', 'attended') OR (attended = 1 AND status NOT IN ('cancelled', 'no_show', 'waitlist')))";

$today_bookings_sql = "SELECT COUNT(id) AS today_bookings FROM bookings WHERE booking_date = CURDATE() AND {$active_booking_sql}";
$today_bookings_result = mysqli_query($link, $today_bookings_sql);
$today_bookings = mysqli_fetch_assoc($today_bookings_result)['today_bookings'];

$today_checkins_sql = "SELECT COUNT(id) AS today_checkins FROM bookings WHERE booking_date = CURDATE() AND attended = 1";
$today_checkins_result = mysqli_query($link, $today_checkins_sql);
$today_checkins = mysqli_fetch_assoc($today_checkins_result)['today_checkins'];

$checkin_rate = $today_bookings > 0 ? round(($today_checkins / $today_bookings) * 100, 1) : 0;

$start_of_week = date('Y-m-d', strtotime('monday this week'));
$end_of_week = date('Y-m-d', strtotime('sunday this week'));
$week_bookings_sql = "SELECT COUNT(id) AS week_bookings FROM bookings WHERE booking_date BETWEEN ? AND ?";
$stmt_week = mysqli_prepare($link, $week_bookings_sql);
mysqli_stmt_bind_param($stmt_week, "ss", $start_of_week, $end_of_week);
mysqli_stmt_execute($stmt_week);
$week_bookings_result = mysqli_stmt_get_result($stmt_week);
$week_bookings = mysqli_fetch_assoc($week_bookings_result)['week_bookings'];
mysqli_stmt_close($stmt_week);

// --- Fetch Trial Member Statistics ---
$trial_stats_sql = "SELECT 
    COUNT(*) as total_trials,
    SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending_trials,
    SUM(CASE WHEN status = 'scheduled' THEN 1 ELSE 0 END) as scheduled_trials,
    SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed_trials
FROM trial_members";
$trial_stats_result = mysqli_query($link, $trial_stats_sql);
$trial_stats = mysqli_fetch_assoc($trial_stats_result);

// Today's trial bookings
$today_trial_bookings_sql = "SELECT COUNT(*) as today_trial_bookings FROM trial_bookings WHERE booking_date = CURDATE() AND status = 'scheduled'";
$today_trial_bookings_result = mysqli_query($link, $today_trial_bookings_sql);
$today_trial_bookings = mysqli_fetch_assoc($today_trial_bookings_result)['today_trial_bookings'];

$today_class_signups = (int)$today_bookings + (int)$today_trial_bookings;

$cct_stats = [
    'total' => 0,
    'pending' => 0,
    'approved' => 0,
    'waitlisted' => 0,
    'rejected' => 0,
    'removed' => 0,
];
if (function_exists('ensureCctRegistrationsTable') && function_exists('getCctStats')) {
    ensureCctRegistrationsTable($link);
    $cct_stats = getCctStats($link);
}

if (function_exists('ensureTrialMemberAdminViewedColumn')) {
    ensureTrialMemberAdminViewedColumn($link);
}
if (function_exists('getUnviewedTrialMemberCount')) {
    $unviewed_trial_count = getUnviewedTrialMemberCount($link);
    $recent_unviewed_trials = getRecentUnviewedTrialMembers($link, 5);
} else {
    $unviewed_trial_count = 0;
    $recent_unviewed_trials = [];
}

$unviewed_payment_count = getUnviewedPaymentSubmissionCount($link);
$recent_unviewed_payments = getRecentUnviewedPaymentSubmissions($link, 5);

// --- Fetch Monthly Financial Data ---
$current_month = date('Y-m');
$start_of_month = date('Y-m-01');
$end_of_month = date('Y-m-t');

// Monthly revenue from submitted payments (Line Pay, Cash, Bank Transfer)
$monthly_revenue_sql = "SELECT COALESCE(SUM(ph.payment_amount), 0) AS monthly_revenue, COUNT(*) AS monthly_submissions
                        FROM payment_history ph
                        WHERE DATE_FORMAT(ph.payment_date, '%Y-%m') = ?
                          AND ph.payment_method IN ('Line Pay', 'Cash', 'Bank Transfer')";
$stmt_revenue = mysqli_prepare($link, $monthly_revenue_sql);
mysqli_stmt_bind_param($stmt_revenue, "s", $current_month);
mysqli_stmt_execute($stmt_revenue);
$monthly_revenue_result = mysqli_stmt_get_result($stmt_revenue);
$monthly_revenue_row = mysqli_fetch_assoc($monthly_revenue_result);
$monthly_revenue = $monthly_revenue_row['monthly_revenue'] ?? 0;
$monthly_submissions = $monthly_revenue_row['monthly_submissions'] ?? 0;
mysqli_stmt_close($stmt_revenue);

// Monthly class attendance
$monthly_attendance_sql = "SELECT COUNT(*) AS monthly_attendance FROM bookings WHERE DATE_FORMAT(booking_date, '%Y-%m') = ? AND status = 'attended'";
$stmt_attendance = mysqli_prepare($link, $monthly_attendance_sql);
mysqli_stmt_bind_param($stmt_attendance, "s", $current_month);
mysqli_stmt_execute($stmt_attendance);
$monthly_attendance_result = mysqli_stmt_get_result($stmt_attendance);
$monthly_attendance = mysqli_fetch_assoc($monthly_attendance_result)['monthly_attendance'] ?? 0;
mysqli_stmt_close($stmt_attendance);

// New members this month
$new_members_sql = "SELECT COUNT(*) AS new_members FROM users WHERE role = 'member' AND DATE_FORMAT(created_at, '%Y-%m') = ?";
$stmt_new_members = mysqli_prepare($link, $new_members_sql);
mysqli_stmt_bind_param($stmt_new_members, "s", $current_month);
mysqli_stmt_execute($stmt_new_members);
$new_members_result = mysqli_stmt_get_result($stmt_new_members);
$new_members = mysqli_fetch_assoc($new_members_result)['new_members'] ?? 0;
mysqli_stmt_close($stmt_new_members);

// Class sign-ups this month (member + trial bookings)
$month_class_signups_sql = "SELECT COUNT(id) AS month_class_signups FROM bookings WHERE DATE_FORMAT(booking_date, '%Y-%m') = ? AND {$active_booking_sql}";
$stmt_month_signups = mysqli_prepare($link, $month_class_signups_sql);
mysqli_stmt_bind_param($stmt_month_signups, "s", $current_month);
mysqli_stmt_execute($stmt_month_signups);
$month_class_signups_result = mysqli_stmt_get_result($stmt_month_signups);
$month_class_signups = (int)(mysqli_fetch_assoc($month_class_signups_result)['month_class_signups'] ?? 0);
mysqli_stmt_close($stmt_month_signups);

$month_trial_signups_sql = "SELECT COUNT(*) AS month_trial_signups FROM trial_bookings WHERE DATE_FORMAT(booking_date, '%Y-%m') = ? AND status = 'scheduled'";
$stmt_month_trial_signups = mysqli_prepare($link, $month_trial_signups_sql);
mysqli_stmt_bind_param($stmt_month_trial_signups, "s", $current_month);
mysqli_stmt_execute($stmt_month_trial_signups);
$month_trial_signups_result = mysqli_stmt_get_result($stmt_month_trial_signups);
$month_class_signups += (int)(mysqli_fetch_assoc($month_trial_signups_result)['month_trial_signups'] ?? 0);
mysqli_stmt_close($stmt_month_trial_signups);

// Monthly membership renewals
$monthly_renewals_sql = "SELECT COUNT(*) AS monthly_renewals FROM active_memberships WHERE DATE_FORMAT(start_date, '%Y-%m') = ?";
$stmt_renewals = mysqli_prepare($link, $monthly_renewals_sql);
mysqli_stmt_bind_param($stmt_renewals, "s", $current_month);
mysqli_stmt_execute($stmt_renewals);
$monthly_renewals_result = mysqli_stmt_get_result($stmt_renewals);
$monthly_renewals = mysqli_fetch_assoc($monthly_renewals_result)['monthly_renewals'] ?? 0;
mysqli_stmt_close($stmt_renewals);

// --- Fetch Competition Statistics ---
$total_competitions_sql = "SELECT COUNT(id) AS total_competitions FROM competitions";
$total_competitions_result = mysqli_query($link, $total_competitions_sql);
$total_competitions = mysqli_fetch_assoc($total_competitions_result)['total_competitions'];

$active_competitions_sql = "SELECT COUNT(id) AS active_competitions FROM competitions WHERE status = 'active'";
$active_competitions_result = mysqli_query($link, $active_competitions_sql);
$active_competitions = mysqli_fetch_assoc($active_competitions_result)['active_competitions'];

$total_competitors_sql = "SELECT COUNT(DISTINCT user_id) AS total_competitors FROM competition_entries";
$total_competitors_result = mysqli_query($link, $total_competitors_sql);
$total_competitors = mysqli_fetch_assoc($total_competitors_result)['total_competitors'];

$upcoming_competitions_sql = "SELECT COUNT(id) AS upcoming_competitions FROM competitions WHERE date > CURDATE()";
$upcoming_competitions_result = mysqli_query($link, $upcoming_competitions_sql);
$upcoming_competitions = mysqli_fetch_assoc($upcoming_competitions_result)['upcoming_competitions'];

// --- Fetch Unread Message Count for the Badge ---
$unread_count = 0;
$sql_unread = "SELECT COUNT(*) as count FROM message_recipients WHERE recipient_id = ? AND is_read = 0";
if ($stmt_unread = mysqli_prepare($link, $sql_unread)) {
    mysqli_stmt_bind_param($stmt_unread, "i", $user_id);
    mysqli_stmt_execute($stmt_unread);
    $unread_count = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_unread))['count'] ?? 0;
    mysqli_stmt_close($stmt_unread);
}

// Greeting based on time
$hour = (int)date('G');
$greeting = $hour < 12 ? 'Good morning' : ($hour < 17 ? 'Good afternoon' : 'Good evening');
$greeting_zh = $hour < 12 ? '早上好' : ($hour < 17 ? '下午好' : '晚上好');
$first_name = htmlspecialchars(explode(' ', $_SESSION["full_name"])[0]);
$admin_email = htmlspecialchars($_SESSION['email'] ?? 'info@catchjiujitsu.com');

// Database connection will be closed at the end of the file
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Portal — Catch Jiu Jitsu</title>
    <?php
    $siteAssets = __DIR__ . '/../includes/site_assets.php';
    if (is_file($siteAssets)) {
        require_once $siteAssets;
    }
    if (function_exists('cjj_stylesheet_tag')) {
        echo cjj_stylesheet_tag();
    } else {
        echo '<script src="https://cdn.tailwindcss.com"></script>';
    }
    ?>
    
    <link rel="icon" href="/favicon.png" type="image/png">
    <link href="https://fonts.googleapis.com/css2?family=Inter:ital,opsz,wght@0,14..32,100..900;1,14..32,100..900&display=swap" rel="stylesheet">
    <style>
        * { -webkit-font-smoothing: antialiased; box-sizing: border-box; }
        body { background: #08080a; }

        /* ── Sidebar ── */
        #sidebar {
            width: 232px;
            transition: width 0.22s cubic-bezier(0.4, 0, 0.2, 1);
        }
        #sidebar.collapsed { width: 60px; }

        #sidebar.collapsed .sb-label,
        #sidebar.collapsed .sb-group-label,
        #sidebar.collapsed .sb-badge {
            opacity: 0;
            width: 0;
            overflow: hidden;
            pointer-events: none;
        }
        #sidebar.collapsed .sb-group-label {
            height: 0;
            margin: 0;
            padding: 0;
        }
        #sidebar.collapsed .nav-item {
            justify-content: center;
            padding-left: 0;
            padding-right: 0;
        }
        #sidebar.collapsed .nav-group {
            border-top: 1px solid rgba(255,255,255,0.04);
            padding-top: 8px;
        }

        /* ── Main layout ── */
        #main-content {
            margin-left: 232px;
            transition: margin-left 0.22s cubic-bezier(0.4, 0, 0.2, 1);
        }
        #main-content.shifted { margin-left: 60px; }

        /* ── Nav items ── */
        .nav-item {
            display: flex;
            align-items: center;
            gap: 9px;
            padding: 7px 10px;
            border-radius: 8px;
            color: #6b7280;
            font-size: 13px;
            font-weight: 500;
            transition: background 0.12s, color 0.12s;
            text-decoration: none;
            white-space: nowrap;
            overflow: hidden;
            position: relative;
        }
        .nav-item:hover { background: rgba(255,255,255,0.05); color: #cbd5e1; }
        .nav-item.active { background: rgba(124,58,237,0.15); color: #a78bfa; }
        .nav-item.active .nav-icon { color: #8b5cf6; }
        .nav-icon { flex-shrink: 0; width: 16px; height: 16px; }

        /* ── Cards ── */
        .stat-card {
            background: #111115;
            border: 1px solid rgba(255,255,255,0.06);
            border-radius: 12px;
            padding: 18px 20px;
            transition: border-color 0.2s;
        }
        .stat-card:hover { border-color: rgba(255,255,255,0.1); }

        .tool-card {
            background: #111115;
            border: 1px solid rgba(255,255,255,0.06);
            border-radius: 12px;
            padding: 18px 20px;
            display: flex;
            flex-direction: column;
            transition: border-color 0.18s, transform 0.18s;
        }
        .tool-card:hover {
            border-color: rgba(124,58,237,0.35);
            transform: translateY(-1px);
        }

        /* ── Buttons ── */
        .btn-primary {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            background: #7c3aed;
            color: #fff;
            font-size: 12px;
            font-weight: 600;
            padding: 6px 13px;
            border-radius: 7px;
            text-decoration: none;
            transition: background 0.12s;
            white-space: nowrap;
        }
        .btn-primary:hover { background: #6d28d9; }

        .btn-ghost {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            background: rgba(255,255,255,0.06);
            color: #94a3b8;
            font-size: 12px;
            font-weight: 500;
            padding: 6px 13px;
            border-radius: 7px;
            text-decoration: none;
            border: 1px solid rgba(255,255,255,0.07);
            transition: background 0.12s, color 0.12s;
            white-space: nowrap;
        }
        .btn-ghost:hover { background: rgba(255,255,255,0.1); color: #e2e8f0; }

        /* ── Section labels ── */
        .section-label {
            font-size: 10px;
            font-weight: 700;
            letter-spacing: 0.12em;
            text-transform: uppercase;
            color: #4b5563;
            margin-bottom: 10px;
        }

        .stat-card.alert { border-color: rgba(249,115,22,0.45); background: rgba(249,115,22,0.04); }
        .tool-card.alert { border-color: rgba(249,115,22,0.45); background: rgba(249,115,22,0.04); }

        /* ── Scrollbar ── */
        ::-webkit-scrollbar { width: 4px; height: 4px; }
        ::-webkit-scrollbar-track { background: transparent; }
        ::-webkit-scrollbar-thumb { background: rgba(255,255,255,0.08); border-radius: 2px; }

        /* ── Tool icon badge ── */
        .tool-icon {
            width: 34px;
            height: 34px;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            margin-bottom: 12px;
        }

        /* ── Unread ping ── */
        @keyframes _ping { 75%,100%{transform:scale(1.8);opacity:0} }
        .ping-dot { animation: _ping 1.2s cubic-bezier(0,0,0.2,1) infinite; }

        /* ── Divider ── */
        .section-divider { border-top: 1px solid rgba(255,255,255,0.05); }

        /* ── Financial report modal ── */
        #financial-report-modal { display: none; }
        #financial-report-modal.open { display: flex; }
        .fin-report-option {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 10px 12px;
            border-radius: 8px;
            border: 1px solid rgba(255,255,255,0.08);
            background: rgba(255,255,255,0.03);
            cursor: pointer;
            transition: border-color 0.15s, background 0.15s;
        }
        .fin-report-option:hover { border-color: rgba(124,58,237,0.35); background: rgba(124,58,237,0.08); }
        .fin-report-option.selected { border-color: rgba(124,58,237,0.55); background: rgba(124,58,237,0.14); }
        .fin-report-option input { accent-color: #7c3aed; }

        /* ── Mobile sidebar (hidden off-screen, slides in as overlay) ── */
        @media (max-width: 639px) {
            #sidebar {
                transform: translateX(-100%);
                transition: transform 0.25s cubic-bezier(0.4,0,0.2,1);
                width: 232px !important;
                z-index: 50;
                box-shadow: 4px 0 32px rgba(0,0,0,0.7);
            }
            #sidebar.mobile-open {
                transform: translateX(0);
            }
            #main-content {
                margin-left: 0 !important;
            }
            #mobile-overlay {
                display: none;
                position: fixed;
                inset: 0;
                background: rgba(0,0,0,0.6);
                z-index: 49;
                backdrop-filter: blur(2px);
            }
            #mobile-overlay.visible { display: block; }

            /* Compact tool cards on mobile: hide description, reduce padding */
            .tool-card { padding: 12px; }
            .tool-card .tool-icon {
                width: 30px; height: 30px;
                border-radius: 7px;
                margin-bottom: 8px;
            }
            /* Hide the description paragraph (second direct <p> child or only <p> when title is in a div) */
            .tool-card > p:last-of-type { display: none; }
            .tool-card > div:not(.tool-icon):not([style]):not(.absolute) + p { display: none; }
            /* Tighten the button top margin */
            .tool-card > div[class*="mt-4"] { margin-top: 10px; }
        }
    </style>
</head>
<body class="text-slate-200 font-sans overflow-x-hidden">

<!-- Mobile sidebar overlay -->
<div id="mobile-overlay"></div>

<!-- ════════════════════════════════════════
     SIDEBAR
════════════════════════════════════════ -->
<aside id="sidebar" class="fixed left-0 top-0 h-full bg-[#0c0c0f] border-r border-white/[0.05] flex flex-col z-40 overflow-hidden">

    <!-- Brand -->
    <div class="flex items-center gap-3 px-4 h-[58px] border-b border-white/[0.05] flex-shrink-0">
        <div class="w-8 h-8 bg-violet-700 rounded-lg flex items-center justify-center flex-shrink-0">
            <svg class="w-4 h-4 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75m-3-7.036A11.959 11.959 0 013.598 6 11.99 11.99 0 003 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285z"/>
            </svg>
        </div>
        <div class="sb-label transition-all duration-200 overflow-hidden">
            <p class="text-white font-bold text-sm tracking-wider leading-none">CATCH JJ</p>
            <p class="text-slate-600 text-[9px] font-semibold tracking-[0.18em] mt-0.5" data-en="ADMIN PORTAL" data-zh="管理门户">ADMIN PORTAL</p>
        </div>
    </div>

    <!-- Navigation -->
    <nav class="flex-1 overflow-y-auto overflow-x-hidden py-3 px-2 space-y-4">

        <!-- Overview -->
        <div class="nav-group">
            <p class="sb-group-label section-label px-3 mb-1 transition-all duration-200" data-en="Overview" data-zh="概览">Overview</p>
            <a href="admin_dashboard.php" class="nav-item active">
                <svg class="nav-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7"><rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/></svg>
                <span class="sb-label" data-en="Dashboard" data-zh="仪表盘">Dashboard</span>
            </a>
        </div>

        <!-- Members -->
        <div class="nav-group">
            <p class="sb-group-label section-label px-3 mb-1 transition-all duration-200" data-en="Members" data-zh="会员">Members</p>
            <a href="manage_members.php" class="nav-item">
                <svg class="nav-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19.128a9.38 9.38 0 002.625.372 9.337 9.337 0 004.121-.952 4.125 4.125 0 00-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 018.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0111.964-3.07M12 6.375a3.375 3.375 0 11-6.75 0 3.375 3.375 0 016.75 0zm8.25 2.25a2.625 2.625 0 11-4.5 0 2.625 2.625 0 014.5 0z"/></svg>
                <span class="sb-label" data-en="Manage Members" data-zh="管理会员">Manage Members</span>
            </a>
            <a href="trial_members.php" class="nav-item <?php echo $unviewed_trial_count > 0 ? 'text-orange-400' : ''; ?>">
                <svg class="nav-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7.5v3m0 0v3m0-3h3m-3 0h-3m-2.25-4.125a3.375 3.375 0 11-6.75 0 3.375 3.375 0 016.75 0zM4 19.235v-.11a6.375 6.375 0 0112.75 0v.109A12.318 12.318 0 0110.374 21a12.318 12.318 0 01-6.374-1.766z"/></svg>
                <span class="sb-label" data-en="Trial Members" data-zh="试训会员">Trial Members</span>
                <?php if ($unviewed_trial_count > 0): ?>
                    <span class="sb-badge ml-auto flex-shrink-0 min-w-[18px] h-[18px] px-1 rounded-full bg-orange-500 text-white text-[10px] font-bold flex items-center justify-center transition-all duration-200"><?php echo $unviewed_trial_count; ?></span>
                <?php endif; ?>
            </a>
            <a href="manage_family_linking.php" class="nav-item">
                <svg class="nav-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7"><path stroke-linecap="round" stroke-linejoin="round" d="M18 18.72a9.094 9.094 0 003.741-.479 3 3 0 00-4.682-2.72m.94 3.198l.001.031c0 .225-.012.447-.037.666A11.944 11.944 0 0112 21c-2.17 0-4.207-.576-5.963-1.584A6.062 6.062 0 016 18.719m12 0a5.971 5.971 0 00-.941-3.197m0 0A5.995 5.995 0 0012 12.75a5.995 5.995 0 00-5.058 2.772m0 0a3 3 0 00-4.681 2.72 8.986 8.986 0 003.74.477m.94-3.197a5.971 5.971 0 00-.94 3.197M15 6.75a3 3 0 11-6 0 3 3 0 016 0zm6 3a2.25 2.25 0 11-4.5 0 2.25 2.25 0 014.5 0zm-13.5 0a2.25 2.25 0 11-4.5 0 2.25 2.25 0 014.5 0z"/></svg>
                <span class="sb-label" data-en="Family Linking" data-zh="家庭关联">Family Linking</span>
            </a>
            <a href="payment_management.php" class="nav-item <?php echo $unviewed_payment_count > 0 ? 'text-emerald-400' : ''; ?>">
                <svg class="nav-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 8.25h19.5M2.25 9h19.5m-16.5 5.25h6m-6 2.25h3m-3.75 3h15a2.25 2.25 0 002.25-2.25V6.75A2.25 2.25 0 0019.5 4.5h-15a2.25 2.25 0 00-2.25 2.25v10.5A2.25 2.25 0 004.5 19.5z"/></svg>
                <span class="sb-label" data-en="Payments" data-zh="付款">Payments</span>
                <?php if ($unviewed_payment_count > 0): ?>
                    <span class="sb-badge ml-auto flex-shrink-0 min-w-[18px] h-[18px] px-1 rounded-full bg-emerald-500 text-white text-[10px] font-bold flex items-center justify-center transition-all duration-200"><?php echo $unviewed_payment_count; ?></span>
                <?php endif; ?>
            </a>
        </div>

        <!-- Operations -->
        <div class="nav-group">
            <p class="sb-group-label section-label px-3 mb-1 transition-all duration-200" data-en="Operations" data-zh="运营">Operations</p>
            <a href="check_in_premium.php" class="nav-item">
                <svg class="nav-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 4.875c0-.621.504-1.125 1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5A1.125 1.125 0 013.75 9.375v-4.5zM3.75 14.625c0-.621.504-1.125 1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5a1.125 1.125 0 01-1.125-1.125v-4.5zM13.5 4.875c0-.621.504-1.125 1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5A1.125 1.125 0 0113.5 9.375v-4.5z"/><path stroke-linecap="round" stroke-linejoin="round" d="M6.75 6.75h.75v.75h-.75v-.75zM6.75 16.5h.75v.75h-.75V16.5zM16.5 6.75h.75v.75h-.75v-.75zM13.5 13.5h.75v.75h-.75v-.75zM13.5 19.5h.75v.75h-.75v-.75zM19.5 13.5h.75v.75h-.75v-.75zM19.5 19.5h.75v.75h-.75v-.75zM16.5 16.5h.75v.75h-.75v-.75z"/></svg>
                <span class="sb-label" data-en="Check-In System" data-zh="签到系统">Check-In System</span>
            </a>
            <a href="weekly_view.php" class="nav-item">
                <svg class="nav-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7"><path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 012.25-2.25h13.5A2.25 2.25 0 0121 7.5v11.25m-18 0A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75m-18 0v-7.5A2.25 2.25 0 015.25 9h13.5A2.25 2.25 0 0121 11.25v7.5"/></svg>
                <span class="sb-label" data-en="Weekly Schedule" data-zh="每周课程表">Weekly Schedule</span>
            </a>
            <a href="class_attendance.php" class="nav-item">
                <svg class="nav-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                <span class="sb-label" data-en="Class Attendance" data-zh="课程出勤">Class Attendance</span>
            </a>
            <a href="kids_report_cards.php" class="nav-item">
                <svg class="nav-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                <span class="sb-label" data-en="Kids Monthly Reports" data-zh="兒童月報">Kids Monthly Reports</span>
            </a>
            <a href="attendance.php" class="nav-item">
                <svg class="nav-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7"><path stroke-linecap="round" stroke-linejoin="round" d="M7.5 14.25v2.25m3-4.5v4.5m3-6.75v6.75m3-9v9M6 20.25h12A2.25 2.25 0 0020.25 18V6A2.25 2.25 0 0018 3.75H6A2.25 2.25 0 003.75 6v12A2.25 2.25 0 006 20.25z"/></svg>
                <span class="sb-label" data-en="Attendance Stats" data-zh="出勤统计">Attendance Stats</span>
            </a>
            <a href="admin_schedule_view.php" class="nav-item">
                <svg class="nav-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7"><path stroke-linecap="round" stroke-linejoin="round" d="M8.25 6.75h12M8.25 12h12m-12 5.25h12M3.75 6.75h.007v.008H3.75V6.75zm.375 0a.375.375 0 11-.75 0 .375.375 0 01.75 0zM3.75 12h.007v.008H3.75V12zm.375 0a.375.375 0 11-.75 0 .375.375 0 01.75 0zm-.375 5.25h.007v.008H3.75v-.008zm.375 0a.375.375 0 11-.75 0 .375.375 0 01.75 0z"/></svg>
                <span class="sb-label" data-en="Full Schedule" data-zh="完整课程表">Full Schedule</span>
            </a>
            <a href="<?php echo htmlspecialchars(app_path('/1to1/admin/index.php'), ENT_QUOTES, 'UTF-8'); ?>" class="nav-item">
                <svg class="nav-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.501 20.118a7.5 7.5 0 0114.998 0A17.933 17.933 0 0112 21.75c-2.676 0-5.216-.584-7.499-1.632z"/></svg>
                <span class="sb-label" data-en="1-to-1 Packs" data-zh="一对一课程包">1-to-1 Packs</span>
            </a>
            <a href="manage_classes.php" class="nav-item">
                <svg class="nav-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7"><path stroke-linecap="round" stroke-linejoin="round" d="M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L10.582 16.07a4.5 4.5 0 01-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 011.13-1.897l8.932-8.931zm0 0L19.5 7.125M18 14v4.75A2.25 2.25 0 0115.75 21H5.25A2.25 2.25 0 013 18.75V8.25A2.25 2.25 0 015.25 6H10"/></svg>
                <span class="sb-label" data-en="Manage Classes" data-zh="管理课程">Manage Classes</span>
            </a>
            <a href="users_bookings_this_year.php" class="nav-item">
                <svg class="nav-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7"><path stroke-linecap="round" stroke-linejoin="round" d="M3 4.5h14.25M3 9h9.75M3 13.5h9.75m4.5-4.5v12m0 0l-3.75-3.75M17.25 21L21 17.25"/></svg>
                <span class="sb-label" data-en="Year Bookings" data-zh="年度预约">Year Bookings</span>
            </a>
        </div>

        <!-- Finance -->
        <div class="nav-group">
            <p class="sb-group-label section-label px-3 mb-1 transition-all duration-200" data-en="Finance" data-zh="财务">Finance</p>
            <a href="gym_finances.php" class="nav-item">
                <svg class="nav-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 18.75a60.07 60.07 0 0115.797 2.101c.727.198 1.453-.342 1.453-1.096V18.75M3.75 4.5v.75A.75.75 0 013 6h-.75m0 0v-.375c0-.621.504-1.125 1.125-1.125H20.25M2.25 6v9m18-10.5v.75c0 .414.336.75.75.75h.75m-1.5-1.5h.375c.621 0 1.125.504 1.125 1.125v9.75c0 .621-.504 1.125-1.125 1.125h-.375m1.5-1.5H21a.75.75 0 01-.75.75v.75m0 0H3.75m0 0h-.375a1.125 1.125 0 01-1.125-1.125V15m1.5 1.5v-.75A.75.75 0 003 15h-.75M15 10.5a3 3 0 11-6 0 3 3 0 016 0zm3 0h.008v.008H18V10.5zm-12 0h.008v.008H6V10.5z"/></svg>
                <span class="sb-label" data-en="Gym Finances" data-zh="馆务财务">Gym Finances</span>
            </a>
            <a href="submitted_payments.php" class="nav-item <?php echo $unviewed_payment_count > 0 ? 'text-emerald-400' : ''; ?>">
                <svg class="nav-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h3.75M9 15h3.75M9 18h3.75m3 .75H18a2.25 2.25 0 002.25-2.25V6.108c0-1.135-.845-2.098-1.976-2.192a48.424 48.424 0 00-1.123-.08m-4.772 4.772L10.5 15.75h7.5l-1.902-1.902M18.75 3H5.25A2.25 2.25 0 003 5.25v13.5A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V8.25"/></svg>
                <span class="sb-label" data-en="Submitted Payments" data-zh="已提交付款">Submitted Payments</span>
            </a>
            <a href="payment_calendar.php" class="nav-item">
                <svg class="nav-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7"><path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 012.25-2.25h13.5A2.25 2.25 0 0121 7.5v11.25m-18 0A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75m-18 0v-7.5A2.25 2.25 0 015.25 9h13.5A2.25 2.25 0 0121 11.25v7.5m-9-6h.008v.008H12v-.008zM12 15h.008v.008H12V15zm0 2.25h.008v.008H12v-.008zM9.75 15h.008v.008H9.75V15zm0 2.25h.008v.008H9.75v-.008zM7.5 15h.008v.008H7.5V15zm0 2.25h.008v.008H7.5v-.008zm6.75-4.5h.008v.008h-.008v-.008zm0 2.25h.008v.008h-.008V15zm0 2.25h.008v.008h-.008v-.008zm2.25-4.5h.008v.008H16.5v-.008zm0 2.25h.008v.008H16.5V15z"/></svg>
                <span class="sb-label" data-en="Payment Calendar" data-zh="付款日历">Payment Calendar</span>
            </a>
            <a href="manage_plans.php" class="nav-item">
                <svg class="nav-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7"><path stroke-linecap="round" stroke-linejoin="round" d="M9 14.25l6-6m4.5-3.493V21.75l-3.75-1.5-3.75 1.5-3.75-1.5-3.75 1.5V4.757c0-1.108.806-2.057 1.907-2.185a48.507 48.507 0 0111.186 0c1.1.128 1.907 1.077 1.907 2.185z"/></svg>
                <span class="sb-label" data-en="Manage Plans" data-zh="管理套餐">Manage Plans</span>
            </a>
        </div>

        <!-- Competitions -->
        <div class="nav-group">
            <p class="sb-group-label section-label px-3 mb-1 transition-all duration-200" data-en="Competitions" data-zh="竞赛">Competitions</p>
            <a href="manage_upcoming_competitions.php" class="nav-item">
                <svg class="nav-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                <span class="sb-label" data-en="Upcoming Events" data-zh="即将赛事">Upcoming Events</span>
            </a>
            <a href="manage_champions.php" class="nav-item">
                <svg class="nav-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7"><path stroke-linecap="round" stroke-linejoin="round" d="M11.48 3.499a.562.562 0 011.04 0l2.125 5.111a.563.563 0 00.475.345l5.518.442c.499.04.701.663.321.988l-4.204 3.602a.563.563 0 00-.182.557l1.285 5.385a.562.562 0 01-.84.61l-4.725-2.885a.563.563 0 00-.586 0L6.982 20.54a.562.562 0 01-.84-.61l1.285-5.386a.562.562 0 00-.182-.557l-4.204-3.602a.563.563 0 01.321-.988l5.518-.442a.563.563 0 00.475-.345L11.48 3.5z"/></svg>
                <span class="sb-label" data-en="Champions" data-zh="冠军榜">Champions</span>
            </a>
            <a href="manage_cct.php" class="nav-item">
                <svg class="nav-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7"><path stroke-linecap="round" stroke-linejoin="round" d="M16.5 18.75h-9m9 0a3 3 0 013 3h-15a3 3 0 013-3m9 0v-3.375c0-.621-.503-1.125-1.125-1.125h-.871M7.5 18.75v-3.375c0-.621.504-1.125 1.125-1.125h.872m5.007 0H9.497m5.007 0a7.454 7.454 0 01-.982-3.172M9.497 14.25a7.454 7.454 0 00.981-3.172"/></svg>
                <span class="sb-label" data-en="Kids CCT" data-zh="Kids CCT">Kids CCT</span>
                <?php if (!empty($cct_stats['pending'])): ?>
                    <span class="sb-badge ml-auto flex-shrink-0 min-w-[18px] h-[18px] px-1 rounded-full bg-amber-500 text-white text-[10px] font-bold flex items-center justify-center"><?php echo (int) $cct_stats['pending']; ?></span>
                <?php endif; ?>
            </a>
        </div>

        <!-- Content -->
        <div class="nav-group">
            <p class="sb-group-label section-label px-3 mb-1 transition-all duration-200" data-en="Content" data-zh="内容">Content</p>
            <a href="signage_admin.php" class="nav-item">
                <svg class="nav-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7"><path stroke-linecap="round" stroke-linejoin="round" d="M6 20.25h12m-7.5-3v3m3-3v3m-10.125-3h17.25c.621 0 1.125-.504 1.125-1.125V4.875c0-.621-.504-1.125-1.125-1.125H3.375c-.621 0-1.125.504-1.125 1.125v11.25c0 .621.504 1.125 1.125 1.125z"/></svg>
                <span class="sb-label" data-en="Digital Signage" data-zh="数字标牌">Digital Signage</span>
            </a>
            <a href="manage_content.php" class="nav-item">
                <svg class="nav-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7"><path stroke-linecap="round" stroke-linejoin="round" d="M12 7.5h1.5m-1.5 3h1.5m-7.5 3h7.5m-7.5 3h7.5m3-9h3.375c.621 0 1.125.504 1.125 1.125V18a2.25 2.25 0 01-2.25 2.25M16.5 7.5V18a2.25 2.25 0 002.25 2.25M16.5 7.5V4.875c0-.621-.504-1.125-1.125-1.125H4.125C3.504 3.75 3 4.254 3 4.875V18a2.25 2.25 0 002.25 2.25h13.5M6 7.5h3v3H6v-3z"/></svg>
                <span class="sb-label" data-en="Site Content" data-zh="网站内容">Site Content</span>
            </a>
            <a href="manage_ticker.php" class="nav-item">
                <svg class="nav-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7"><path stroke-linecap="round" stroke-linejoin="round" d="M7.5 8.25h9m-9 3H12m-9.75 1.51c0 1.6 1.123 2.994 2.707 3.227 1.129.166 2.27.293 3.423.379.35.026.67.21.865.501L12 21l2.755-4.133a1.14 1.14 0 01.865-.501 48.172 48.172 0 003.423-.379c1.584-.233 2.707-1.626 2.707-3.228V6.741c0-1.602-1.123-2.995-2.707-3.228A48.394 48.394 0 0012 3c-2.392 0-4.744.175-7.043.513C3.373 3.746 2.25 5.14 2.25 6.741v6.018z"/></svg>
                <span class="sb-label" data-en="Ticker" data-zh="滚动条">Ticker</span>
            </a>
            <a href="manage_popup_announcements.php" class="nav-item">
                <svg class="nav-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7"><path stroke-linecap="round" stroke-linejoin="round" d="M10.34 15.84h3.32M12 12V7.5m10 4.5a8 8 0 11-16 0 8 8 0 0116 0z"/></svg>
                <span class="sb-label" data-en="Popup Announcements" data-zh="弹窗公告">Popup Announcements</span>
            </a>
            <a href="manage_blog.php" class="nav-item">
                <svg class="nav-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7"><path stroke-linecap="round" stroke-linejoin="round" d="M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L6.832 19.82a4.5 4.5 0 01-1.897 1.13l-2.685.8.8-2.685a4.5 4.5 0 011.13-1.897L16.863 4.487zm0 0L19.5 7.125"/></svg>
                <span class="sb-label" data-en="Blog" data-zh="博客">Blog</span>
            </a>
            <a href="manage_technique.php" class="nav-item">
                <svg class="nav-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7"><path stroke-linecap="round" stroke-linejoin="round" d="M5.25 5.653c0-.856.917-1.398 1.667-.986l11.54 6.348a1.125 1.125 0 010 1.971l-11.54 6.347a1.125 1.125 0 01-1.667-.985V5.653z"/></svg>
                <span class="sb-label" data-en="Techniques" data-zh="技术教程">Techniques</span>
            </a>
            <a href="manage_events.php" class="nav-item">
                <svg class="nav-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7"><path stroke-linecap="round" stroke-linejoin="round" d="M21 7.5l-9-5.25L3 7.5m18 0l-9 5.25m9-5.25v9l-9 5.25M3 7.5l9 5.25M3 7.5v9l9 5.25m0-9v9"/></svg>
                <span class="sb-label" data-en="Events" data-zh="活动">Events</span>
            </a>
        </div>

    </nav>

    <!-- User footer -->
    <div class="p-2.5 border-t border-white/[0.05] flex-shrink-0">
        <div class="flex items-center gap-2.5 px-1.5 py-1">
            <div class="w-7 h-7 rounded-full bg-violet-700/25 flex items-center justify-center flex-shrink-0 text-violet-400 font-bold text-xs">
                <?php echo strtoupper(substr($_SESSION["full_name"], 0, 1)); ?>
            </div>
            <div class="sb-label flex-1 min-w-0 transition-all duration-200 overflow-hidden">
                <p class="text-slate-300 text-xs font-semibold truncate"><?php echo htmlspecialchars($_SESSION["full_name"]); ?></p>
                <p class="text-slate-600 text-[10px] font-medium" data-en="Administrator" data-zh="管理员">Administrator</p>
            </div>
            <a href="../logout.php" class="sb-label text-slate-600 hover:text-slate-400 transition-colors duration-150 flex-shrink-0" title="Logout" data-title-en="Logout" data-title-zh="退出登录">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0013.5 3h-6a2.25 2.25 0 00-2.25 2.25v13.5A2.25 2.25 0 007.5 21h6a2.25 2.25 0 002.25-2.25V15M12 9l-3 3m0 0l3 3m-3-3h12.75"/></svg>
            </a>
        </div>
    </div>
</aside>


<!-- ════════════════════════════════════════
     MAIN CONTENT
════════════════════════════════════════ -->
<main id="main-content" class="min-h-screen">

    <!-- ── Top Bar ── -->
    <header class="sticky top-0 z-30 bg-[#08080a]/90 backdrop-blur-sm border-b border-white/[0.05] px-4 sm:px-6 h-[58px] flex items-center justify-between gap-4">
        <div class="flex items-center gap-3 min-w-0">
            <button id="sidebar-toggle" class="text-slate-600 hover:text-slate-400 transition-colors p-1 -ml-1 flex-shrink-0" aria-label="Toggle sidebar">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5"/></svg>
            </button>
            <div class="min-w-0">
                <p class="text-slate-300 text-sm font-semibold leading-none" data-en="Dashboard" data-zh="仪表盘">Dashboard</p>
                <p class="text-slate-700 text-[10px] font-medium mt-0.5 leading-none"><?php echo date('l, F j, Y'); ?></p>
            </div>
        </div>
        <div class="flex items-center gap-2 flex-shrink-0">
            <button onclick="CatchI18n.toggle()" class="btn-ghost i18n-toggle-btn">中文</button>
            <a href="../logout.php" class="btn-ghost" data-en="Logout" data-zh="退出登录">Logout</a>
        </div>
    </header>

    <!-- ── Page body ── -->
    <div class="px-4 sm:px-6 py-6 sm:py-8 space-y-8 sm:space-y-10 max-w-[1560px]">

        <!-- Welcome -->
        <div>
            <h1 class="text-xl font-bold text-white" data-en="<?php echo $greeting; ?>, <?php echo $first_name; ?>." data-zh="<?php echo $greeting_zh; ?>，<?php echo $first_name; ?>。"><?php echo $greeting; ?>, <?php echo $first_name; ?>.</h1>
            <p class="text-slate-600 text-sm mt-0.5" data-en="Here's everything happening at Catch Jiu Jitsu." data-zh="以下是Catch柔术的所有最新动态。">Here's everything happening at Catch Jiu Jitsu.</p>
        </div>

        <?php if ($unviewed_trial_count > 0): ?>
        <div class="stat-card alert">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                <div>
                    <p class="text-orange-400 text-xs font-bold uppercase tracking-wide flex items-center gap-2">
                        <span class="relative flex h-2 w-2">
                            <span class="ping-dot absolute inline-flex h-full w-full rounded-full bg-orange-400 opacity-75"></span>
                            <span class="relative inline-flex rounded-full h-2 w-2 bg-orange-500"></span>
                        </span>
                        <span data-en="New trial leads" data-zh="新的试训申请">New trial leads</span>
                    </p>
                    <p class="text-white text-sm mt-2">
                        <strong class="text-orange-400"><?php echo $unviewed_trial_count; ?></strong>
                        <span data-en="trial member(s) waiting for review." data-zh="个试训会员等待查看。">trial member(s) waiting for review.</span>
                    </p>
                    <?php if (!empty($recent_unviewed_trials)): ?>
                    <div class="flex flex-wrap gap-2 mt-3">
                        <?php foreach ($recent_unviewed_trials as $trial): ?>
                            <a href="trial_members.php?search=<?php echo urlencode(trim($trial['first_name'] . ' ' . $trial['last_name'])); ?>"
                               class="inline-flex items-center gap-1.5 text-xs font-medium text-orange-300 bg-orange-500/10 border border-orange-500/25 rounded-full px-3 py-1 hover:bg-orange-500/20 transition-colors">
                                <?php echo htmlspecialchars($trial['first_name'] . ' ' . $trial['last_name']); ?>
                                <?php if (!empty($trial['referrer_name'])): ?>
                                    <span class="text-orange-500/70">· <?php echo htmlspecialchars($trial['referrer_name']); ?></span>
                                <?php endif; ?>
                            </a>
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>
                </div>
                <a href="trial_members.php?unviewed_filter=1" class="btn-primary flex-shrink-0" style="background:#ea580c" data-en="Review now" data-zh="立即查看">Review now</a>
            </div>
        </div>
        <?php endif; ?>

        <?php if ($unviewed_payment_count > 0): ?>
        <div class="stat-card alert" style="border-color:rgba(16,185,129,0.45);background:rgba(16,185,129,0.04);">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                <div>
                    <p class="text-emerald-400 text-xs font-bold uppercase tracking-wide flex items-center gap-2">
                        <span class="relative flex h-2 w-2">
                            <span class="ping-dot absolute inline-flex h-full w-full rounded-full bg-emerald-400 opacity-75"></span>
                            <span class="relative inline-flex rounded-full h-2 w-2 bg-emerald-500"></span>
                        </span>
                        <span data-en="New payment submissions" data-zh="新的付款提交">New payment submissions</span>
                    </p>
                    <p class="text-white text-sm mt-2">
                        <strong class="text-emerald-400"><?php echo $unviewed_payment_count; ?></strong>
                        <span data-en="payment(s) waiting for review." data-zh="笔付款等待审核。">payment(s) waiting for review.</span>
                    </p>
                    <?php if (!empty($recent_unviewed_payments)): ?>
                    <div class="flex flex-wrap gap-2 mt-3">
                        <?php foreach ($recent_unviewed_payments as $payment): ?>
                            <a href="payment_management.php?user_id=<?php echo (int)$payment['user_id']; ?>"
                               class="inline-flex items-center gap-1.5 text-xs font-medium text-emerald-300 bg-emerald-500/10 border border-emerald-500/25 rounded-full px-3 py-1 hover:bg-emerald-500/20 transition-colors">
                                <?php echo htmlspecialchars(trim($payment['first_name'] . ' ' . $payment['last_name'])); ?>
                                <span class="text-emerald-500/70">· $<?php echo number_format((float)$payment['payment_amount'], 2); ?></span>
                            </a>
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>
                </div>
                <a href="submitted_payments.php" class="btn-primary flex-shrink-0" style="background:#059669" data-en="Review now" data-zh="立即查看">Review now</a>
            </div>
        </div>
        <?php endif; ?>

        <!-- ── Primary KPIs ── -->
        <div class="hidden sm:block">
            <p class="section-label" data-en="At a Glance" data-zh="一览">At a Glance</p>
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">

                <!-- Paid Members -->
                <div class="stat-card">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <p class="text-[11px] font-semibold text-slate-600 uppercase tracking-wide" data-en="Paid Members" data-zh="付费会员">Paid Members</p>
                            <p class="text-4xl font-black text-white mt-2 leading-none"><?php echo $paid_members; ?></p>
                            <p class="text-[11px] text-slate-700 mt-2"><?php echo $paid_adults; ?> <span data-en="adults" data-zh="成人">adults</span> &middot; <?php echo $paid_children; ?> <span data-en="children" data-zh="儿童">children</span></p>
                        </div>
                        <div class="w-9 h-9 bg-violet-500/10 rounded-lg flex items-center justify-center flex-shrink-0">
                            <svg class="w-4.5 h-4.5 text-violet-400" style="width:18px;height:18px" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19.128a9.38 9.38 0 002.625.372 9.337 9.337 0 004.121-.952 4.125 4.125 0 00-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 018.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0111.964-3.07M12 6.375a3.375 3.375 0 11-6.75 0 3.375 3.375 0 016.75 0zm8.25 2.25a2.625 2.625 0 11-4.5 0 2.625 2.625 0 014.5 0z"/></svg>
                        </div>
                    </div>
                </div>

                <!-- Monthly Revenue -->
                <div class="stat-card">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <p class="text-[11px] font-semibold text-slate-600 uppercase tracking-wide" data-en="Monthly Revenue" data-zh="月收入">Monthly Revenue</p>
                            <p class="text-4xl font-black text-white mt-2 leading-none">$<?php echo number_format($monthly_revenue, 0); ?></p>
                            <p class="text-[11px] text-slate-700 mt-2"><?php echo $monthly_submissions; ?> <span data-en="submissions this month" data-zh="本月提交">submissions this month</span></p>
                        </div>
                        <div class="w-9 h-9 bg-emerald-500/10 rounded-lg flex items-center justify-center flex-shrink-0">
                            <svg style="width:18px;height:18px" class="text-emerald-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6v12m-3-2.818l.879.659c1.171.879 3.07.879 4.242 0 1.172-.879 1.172-2.303 0-3.182C13.536 12.219 12.768 12 12 12c-.725 0-1.45-.22-2.003-.659-1.106-.879-1.106-2.303 0-3.182s2.9-.879 4.006 0l.415.33M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        </div>
                    </div>
                </div>

                <!-- Class Sign-ups Today -->
                <div class="stat-card">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <p class="text-[11px] font-semibold text-slate-600 uppercase tracking-wide" data-en="Class Sign-ups Today" data-zh="今日课程报名">Class Sign-ups Today</p>
                            <p class="text-4xl font-black text-white mt-2 leading-none"><?php echo $today_class_signups; ?></p>
                            <p class="text-[11px] text-slate-700 mt-2"><?php echo $month_class_signups; ?> <span data-en="this month" data-zh="本月">this month</span></p>
                        </div>
                        <div class="w-9 h-9 bg-sky-500/10 rounded-lg flex items-center justify-center flex-shrink-0">
                            <svg style="width:18px;height:18px" class="text-sky-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        </div>
                    </div>
                </div>

                <!-- Attendance Rate -->
                <div class="stat-card">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <p class="text-[11px] font-semibold text-slate-600 uppercase tracking-wide" data-en="Attendance Rate" data-zh="出勤率">Attendance Rate</p>
                            <p class="text-4xl font-black text-white mt-2 leading-none"><?php echo $checkin_rate; ?>%</p>
                            <p class="text-[11px] text-slate-700 mt-2"><?php echo $week_bookings; ?> <span data-en="bookings this week" data-zh="次预约（本周）">bookings this week</span></p>
                        </div>
                        <div class="w-9 h-9 bg-amber-500/10 rounded-lg flex items-center justify-center flex-shrink-0">
                            <svg style="width:18px;height:18px" class="text-amber-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 18L9 11.25l4.306 4.307a11.95 11.95 0 015.814-5.519l2.74-1.22m0 0l-5.94-2.28m5.94 2.28l-2.28 5.941"/></svg>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- ── Secondary Stats ── -->
        <div class="hidden sm:block">
            <div class="flex items-center justify-between mb-3">
                <p class="section-label"><span data-en="More Stats" data-zh="更多统计">More Stats</span> — <?php echo date('F Y'); ?></p>
                <a href="gym_finances.php" class="text-[11px] text-violet-400 hover:text-violet-300 transition-colors font-medium" data-en="Full financial report →" data-zh="完整财务报告 →">Full financial report &rarr;</a>
            </div>
            <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3">
                <div class="stat-card">
                    <p class="text-[11px] text-slate-600 font-medium leading-none" data-en="Total Members" data-zh="总会员数">Total Members</p>
                    <p class="text-2xl font-bold text-white mt-2"><?php echo $total_members; ?></p>
                </div>
                <div class="stat-card">
                    <p class="text-[11px] text-slate-600 font-medium leading-none" data-en="New This Month" data-zh="本月新增">New This Month</p>
                    <p class="text-2xl font-bold text-white mt-2"><?php echo $new_members; ?></p>
                </div>
                <div class="stat-card">
                    <p class="text-[11px] text-slate-600 font-medium leading-none" data-en="Renewals" data-zh="续费">Renewals</p>
                    <p class="text-2xl font-bold text-white mt-2"><?php echo $monthly_renewals; ?></p>
                </div>
                <div class="stat-card <?php echo $unviewed_trial_count > 0 ? 'alert' : ''; ?>">
                    <p class="text-[11px] text-slate-600 font-medium leading-none" data-en="Trial Members" data-zh="试训会员">Trial Members</p>
                    <p class="text-2xl font-bold text-white mt-2"><?php echo $trial_stats['total_trials']; ?></p>
                    <p class="text-[10px] text-slate-700 mt-1">
                        <?php echo $trial_stats['pending_trials']; ?> <span data-en="pending" data-zh="待处理">pending</span> &middot; <?php echo $trial_stats['scheduled_trials']; ?> <span data-en="scheduled" data-zh="已排期">scheduled</span>
                        <?php if ($unviewed_trial_count > 0): ?>
                            &middot; <span class="text-orange-400 font-semibold"><?php echo $unviewed_trial_count; ?> <span data-en="new" data-zh="新">new</span></span>
                        <?php endif; ?>
                    </p>
                </div>
                <div class="stat-card">
                    <p class="text-[11px] text-slate-600 font-medium leading-none" data-en="Competitions" data-zh="竞赛">Competitions</p>
                    <p class="text-2xl font-bold text-white mt-2"><?php echo $total_competitions; ?></p>
                    <p class="text-[10px] text-slate-700 mt-1"><?php echo $active_competitions; ?> <span data-en="active" data-zh="进行中">active</span> &middot; <?php echo $upcoming_competitions; ?> <span data-en="upcoming" data-zh="即将开始">upcoming</span></p>
                </div>
                <div class="stat-card">
                    <p class="text-[11px] text-slate-600 font-medium leading-none" data-en="Competitors" data-zh="参赛者">Competitors</p>
                    <p class="text-2xl font-bold text-white mt-2"><?php echo $total_competitors; ?></p>
                    <p class="text-[10px] text-slate-700 mt-1" data-en="across all events" data-zh="跨所有赛事">across all events</p>
                </div>
            </div>
        </div>

        <!-- ── Members Tools ── -->
        <div>
            <p class="section-label" data-en="Members" data-zh="会员">Members</p>
            <div class="grid grid-cols-2 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-3">

                <div class="tool-card">
                    <div class="tool-icon bg-violet-500/10">
                        <svg style="width:17px;height:17px" class="text-violet-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19.128a9.38 9.38 0 002.625.372 9.337 9.337 0 004.121-.952 4.125 4.125 0 00-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 018.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0111.964-3.07M12 6.375a3.375 3.375 0 11-6.75 0 3.375 3.375 0 016.75 0zm8.25 2.25a2.625 2.625 0 11-4.5 0 2.625 2.625 0 014.5 0z"/></svg>
                    </div>
                    <p class="text-sm font-semibold text-slate-200 leading-none" data-en="Manage Members" data-zh="管理会员">Manage Members</p>
                    <p class="text-[12px] text-slate-600 mt-1.5 flex-1" data-en="View, edit, and update member profiles and information." data-zh="查看、编辑和更新会员资料。">View, edit, and update member profiles and information.</p>
                    <div class="mt-4"><a href="manage_members.php" class="btn-primary" data-en="Open" data-zh="打开">Open</a></div>
                </div>

                <div class="tool-card <?php echo $unviewed_trial_count > 0 ? 'alert' : ''; ?>">
                    <div class="tool-icon bg-orange-500/10">
                        <svg style="width:17px;height:17px" class="text-orange-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7.5v3m0 0v3m0-3h3m-3 0h-3m-2.25-4.125a3.375 3.375 0 11-6.75 0 3.375 3.375 0 016.75 0zM4 19.235v-.11a6.375 6.375 0 0112.75 0v.109A12.318 12.318 0 0110.374 21a12.318 12.318 0 01-6.374-1.766z"/></svg>
                    </div>
                    <p class="text-sm font-semibold text-slate-200 leading-none flex items-center gap-2">
                        <span data-en="Trial Members" data-zh="试训会员">Trial Members</span>
                        <?php if ($unviewed_trial_count > 0): ?>
                            <span class="text-[10px] font-bold text-orange-400 bg-orange-500/15 border border-orange-500/30 rounded-full px-2 py-0.5"><?php echo $unviewed_trial_count; ?> <span data-en="new" data-zh="新">new</span></span>
                        <?php endif; ?>
                    </p>
                    <p class="text-[12px] text-slate-600 mt-1.5 flex-1"><span data-en="Manage free trial requests and assign to classes." data-zh="管理免费试训申请并分配课程。">Manage free trial requests and assign to classes.</span> <span class="text-orange-500 font-semibold"><?php echo $trial_stats['pending_trials']; ?> <span data-en="pending." data-zh="待处理。">pending.</span></span></p>
                    <div class="mt-4"><a href="trial_members.php<?php echo $unviewed_trial_count > 0 ? '?unviewed_filter=1' : ''; ?>" class="btn-primary" style="<?php echo $unviewed_trial_count > 0 ? 'background:#ea580c' : ''; ?>" data-en="Manage" data-zh="管理">Manage</a></div>
                </div>

                <div class="tool-card">
                    <div class="tool-icon bg-pink-500/10">
                        <svg style="width:17px;height:17px" class="text-pink-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7"><path stroke-linecap="round" stroke-linejoin="round" d="M18 18.72a9.094 9.094 0 003.741-.479 3 3 0 00-4.682-2.72m.94 3.198l.001.031c0 .225-.012.447-.037.666A11.944 11.944 0 0112 21c-2.17 0-4.207-.576-5.963-1.584A6.062 6.062 0 016 18.719m12 0a5.971 5.971 0 00-.941-3.197m0 0A5.995 5.995 0 0012 12.75a5.995 5.995 0 00-5.058 2.772m0 0a3 3 0 00-4.681 2.72 8.986 8.986 0 003.74.477m.94-3.197a5.971 5.971 0 00-.94 3.197M15 6.75a3 3 0 11-6 0 3 3 0 016 0zm6 3a2.25 2.25 0 11-4.5 0 2.25 2.25 0 014.5 0zm-13.5 0a2.25 2.25 0 11-4.5 0 2.25 2.25 0 014.5 0z"/></svg>
                    </div>
                    <p class="text-sm font-semibold text-slate-200 leading-none" data-en="Family Linking" data-zh="家庭关联">Family Linking</p>
                    <p class="text-[12px] text-slate-600 mt-1.5 flex-1" data-en="Link child accounts to their parent or guardian." data-zh="将子账户关联到父母或监护人。">Link child accounts to their parent or guardian.</p>
                    <div class="mt-4"><a href="manage_family_linking.php" class="btn-primary" data-en="Open" data-zh="打开">Open</a></div>
                </div>

                <div class="tool-card">
                    <div class="tool-icon bg-sky-500/10">
                        <svg style="width:17px;height:17px" class="text-sky-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7"><path stroke-linecap="round" stroke-linejoin="round" d="M3 4.5h14.25M3 9h9.75M3 13.5h9.75m4.5-4.5v12m0 0l-3.75-3.75M17.25 21L21 17.25"/></svg>
                    </div>
                    <p class="text-sm font-semibold text-slate-200 leading-none" data-en="Year Bookings" data-zh="年度预约">Year Bookings</p>
                    <p class="text-[12px] text-slate-600 mt-1.5 flex-1" data-en="View users and their class bookings across the whole year." data-zh="查看用户全年的课程预约记录。">View users and their class bookings across the whole year.</p>
                    <div class="mt-4"><a href="users_bookings_this_year.php" class="btn-primary" data-en="View" data-zh="查看">View</a></div>
                </div>

                <div class="tool-card" style="border-color: rgba(124,58,237,0.2);">
                    <div class="tool-icon bg-purple-500/10">
                        <svg style="width:17px;height:17px" class="text-purple-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7"><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                    </div>
                    <p class="text-sm font-semibold text-slate-200 leading-none" data-en="View As" data-zh="以成员视角查看">View As</p>
                    <p class="text-[12px] text-slate-600 mt-1.5 flex-1" data-en="See any member's dashboard exactly as they see it." data-zh="以任何会员的视角查看其仪表盘。">See any member's dashboard exactly as they see it.</p>
                    <div class="mt-4"><a href="/admin/view_as/" class="btn-primary" data-en="Open" data-zh="打开">Open</a></div>
                </div>

            </div>
        </div>

        <!-- ── Operations Tools ── -->
        <div>
            <p class="section-label" data-en="Operations" data-zh="运营">Operations</p>
            <div class="grid grid-cols-2 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-3">

                <div class="tool-card" style="border-color: rgba(124,58,237,0.2);">
                    <div class="tool-icon bg-violet-600/15">
                        <svg style="width:17px;height:17px" class="text-violet-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 4.875c0-.621.504-1.125 1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5A1.125 1.125 0 013.75 9.375v-4.5zM3.75 14.625c0-.621.504-1.125 1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5a1.125 1.125 0 01-1.125-1.125v-4.5zM13.5 4.875c0-.621.504-1.125 1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5A1.125 1.125 0 0113.5 9.375v-4.5z"/><path stroke-linecap="round" stroke-linejoin="round" d="M6.75 6.75h.75v.75h-.75v-.75zM6.75 16.5h.75v.75h-.75V16.5zM16.5 6.75h.75v.75h-.75v-.75zM13.5 13.5h.75v.75h-.75v-.75zM13.5 19.5h.75v.75h-.75v-.75zM19.5 13.5h.75v.75h-.75v-.75zM19.5 19.5h.75v.75h-.75v-.75zM16.5 16.5h.75v.75h-.75v-.75z"/></svg>
                    </div>
                    <div class="flex items-start justify-between gap-2">
                        <p class="text-sm font-semibold text-slate-200 leading-none" data-en="Check-In System" data-zh="签到系统">Check-In System</p>
                        <span class="text-[9px] font-bold text-emerald-400 bg-emerald-500/10 px-2 py-0.5 rounded-full uppercase tracking-wide flex-shrink-0" data-en="Live" data-zh="实时">Live</span>
                    </div>
                    <p class="text-[12px] text-slate-600 mt-1.5 flex-1" data-en="QR code check-in with automatic attendance tracking." data-zh="二维码签到，自动记录出勤。">QR code check-in with automatic attendance tracking.</p>
                    <div class="mt-4"><a href="check_in_premium.php" class="btn-primary" data-en="Open System" data-zh="打开系统">Open System</a></div>
                </div>

                <div class="tool-card">
                    <div class="tool-icon bg-blue-500/10">
                        <svg style="width:17px;height:17px" class="text-blue-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7"><path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 012.25-2.25h13.5A2.25 2.25 0 0121 7.5v11.25m-18 0A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75m-18 0v-7.5A2.25 2.25 0 015.25 9h13.5A2.25 2.25 0 0121 11.25v7.5"/></svg>
                    </div>
                    <p class="text-sm font-semibold text-slate-200 leading-none" data-en="Weekly Schedule" data-zh="每周课程表">Weekly Schedule</p>
                    <p class="text-[12px] text-slate-600 mt-1.5 flex-1" data-en="View the weekly timetable and manage bookings." data-zh="查看每周课程表并管理预约。">View the weekly timetable and manage bookings.</p>
                    <div class="mt-4"><a href="weekly_view.php" class="btn-primary" data-en="View" data-zh="查看">View</a></div>
                </div>

                <div class="tool-card">
                    <div class="tool-icon bg-green-500/10">
                        <svg style="width:17px;height:17px" class="text-green-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    </div>
                    <p class="text-sm font-semibold text-slate-200 leading-none" data-en="Class Attendance" data-zh="课程出勤">Class Attendance</p>
                    <p class="text-[12px] text-slate-600 mt-1.5 flex-1" data-en="See who has checked in for each class session." data-zh="查看每节课的签到人员。">See who has checked in for each class session.</p>
                    <div class="mt-4"><a href="class_attendance.php" class="btn-primary" data-en="View" data-zh="查看">View</a></div>
                </div>

                <div class="tool-card">
                    <div class="tool-icon bg-indigo-500/10">
                        <svg style="width:17px;height:17px" class="text-indigo-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7"><path stroke-linecap="round" stroke-linejoin="round" d="M7.5 14.25v2.25m3-4.5v4.5m3-6.75v6.75m3-9v9M6 20.25h12A2.25 2.25 0 0020.25 18V6A2.25 2.25 0 0018 3.75H6A2.25 2.25 0 003.75 6v12A2.25 2.25 0 006 20.25z"/></svg>
                    </div>
                    <p class="text-sm font-semibold text-slate-200 leading-none" data-en="Attendance Stats" data-zh="出勤统计">Attendance Stats</p>
                    <p class="text-[12px] text-slate-600 mt-1.5 flex-1" data-en="Comprehensive member attendance over time." data-zh="全面的会员出勤历史记录。">Comprehensive member attendance over time.</p>
                    <div class="mt-4"><a href="attendance.php" class="btn-primary" data-en="View" data-zh="查看">View</a></div>
                </div>

                <div class="tool-card">
                    <div class="tool-icon bg-fuchsia-500/10">
                        <svg style="width:17px;height:17px" class="text-fuchsia-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7"><path stroke-linecap="round" stroke-linejoin="round" d="M8.25 6.75h12M8.25 12h12m-12 5.25h12M3.75 6.75h.007v.008H3.75V6.75zm.375 0a.375.375 0 11-.75 0 .375.375 0 01.75 0zM3.75 12h.007v.008H3.75V12zm.375 0a.375.375 0 11-.75 0 .375.375 0 01.75 0zm-.375 5.25h.007v.008H3.75v-.008zm.375 0a.375.375 0 11-.75 0 .375.375 0 01.75 0z"/></svg>
                    </div>
                    <p class="text-sm font-semibold text-slate-200 leading-none" data-en="Full Schedule" data-zh="完整课程表">Full Schedule</p>
                    <p class="text-[12px] text-slate-600 mt-1.5 flex-1" data-en="Complete view of all scheduled classes." data-zh="所有已排课程的完整视图。">Complete view of all scheduled classes.</p>
                    <div class="mt-4"><a href="admin_schedule_view.php" class="btn-primary" data-en="View" data-zh="查看">View</a></div>
                </div>

                <div class="tool-card">
                    <div class="tool-icon bg-cyan-500/10">
                        <svg style="width:17px;height:17px" class="text-cyan-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7"><path stroke-linecap="round" stroke-linejoin="round" d="M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L10.582 16.07a4.5 4.5 0 01-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 011.13-1.897l8.932-8.931zm0 0L19.5 7.125M18 14v4.75A2.25 2.25 0 0115.75 21H5.25A2.25 2.25 0 013 18.75V8.25A2.25 2.25 0 015.25 6H10"/></svg>
                    </div>
                    <p class="text-sm font-semibold text-slate-200 leading-none" data-en="Manage Classes" data-zh="管理课程">Manage Classes</p>
                    <p class="text-[12px] text-slate-600 mt-1.5 flex-1" data-en="Add, edit, or deactivate classes from the schedule." data-zh="从课程表中添加、编辑或停用课程。">Add, edit, or deactivate classes from the schedule.</p>
                    <div class="mt-4"><a href="manage_classes.php" class="btn-primary" data-en="Manage" data-zh="管理">Manage</a></div>
                </div>

                <div class="tool-card" style="border-color: rgba(230,57,70,0.25);">
                    <div class="tool-icon bg-red-500/10">
                        <svg style="width:17px;height:17px" class="text-red-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7"><path stroke-linecap="round" stroke-linejoin="round" d="M21.75 6.75v10.5a2.25 2.25 0 01-2.25 2.25h-15a2.25 2.25 0 01-2.25-2.25V6.75m19.5 0A2.25 2.25 0 0019.5 4.5h-15a2.25 2.25 0 00-2.25 2.25m19.5 0v.243a2.25 2.25 0 00-1.07 1.916l-7.5 4.615a2.25 2.25 0 01-2.36 0L3.32 8.91a2.25 2.25 0 00-1.07-1.916V6.75"/></svg>
                    </div>
                    <p class="text-sm font-semibold text-slate-200 leading-none" data-en="Daily Brief" data-zh="每日简报">Daily Brief</p>
                    <p class="text-[12px] text-slate-600 mt-1.5 flex-1" data-en="Send the AI-powered morning gym report to info@catchjiujitsu.com." data-zh="将 AI 生成的早间馆务报告发送至 info@catchjiujitsu.com。">Send the AI-powered morning gym report to info@catchjiujitsu.com.</p>
                    <div class="mt-4 flex items-center gap-2">
                        <button type="button" id="send-daily-brief-btn" class="btn-primary" data-en="Send Now" data-zh="立即发送">Send Now</button>
                        <span id="daily-brief-status" class="text-[11px] text-slate-500"></span>
                    </div>
                </div>

            </div>
        </div>

        <!-- ── Finance Tools ── -->
        <div>
            <p class="section-label" data-en="Finance" data-zh="财务">Finance</p>
            <div class="grid grid-cols-2 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-3">

                <div class="tool-card">
                    <div class="tool-icon bg-emerald-500/10">
                        <svg style="width:17px;height:17px" class="text-emerald-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 18.75a60.07 60.07 0 0115.797 2.101c.727.198 1.453-.342 1.453-1.096V18.75M3.75 4.5v.75A.75.75 0 013 6h-.75m0 0v-.375c0-.621.504-1.125 1.125-1.125H20.25M2.25 6v9m18-10.5v.75c0 .414.336.75.75.75h.75m-1.5-1.5h.375c.621 0 1.125.504 1.125 1.125v9.75c0 .621-.504 1.125-1.125 1.125h-.375m1.5-1.5H21a.75.75 0 01-.75.75v.75m0 0H3.75m0 0h-.375a1.125 1.125 0 01-1.125-1.125V15m1.5 1.5v-.75A.75.75 0 003 15h-.75M15 10.5a3 3 0 11-6 0 3 3 0 016 0zm3 0h.008v.008H18V10.5zm-12 0h.008v.008H6V10.5z"/></svg>
                    </div>
                    <p class="text-sm font-semibold text-slate-200 leading-none" data-en="Gym Finances" data-zh="馆务财务">Gym Finances</p>
                    <p class="text-[12px] text-slate-600 mt-1.5 flex-1" data-en="Comprehensive financial overview and monthly insights." data-zh="全面的财务概览和月度洞察。">Comprehensive financial overview and monthly insights.</p>
                    <div class="mt-4"><a href="gym_finances.php" class="btn-primary" data-en="View Reports" data-zh="查看报告">View Reports</a></div>
                </div>

                <?php if (($_SESSION['role'] ?? '') === 'admin'): ?>
                <div class="tool-card" style="border-color: rgba(16,185,129,0.25);">
                    <div class="tool-icon bg-teal-500/10">
                        <svg style="width:17px;height:17px" class="text-teal-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7"><path stroke-linecap="round" stroke-linejoin="round" d="M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 013 19.875v-6.75zM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V8.625zM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V4.125z"/></svg>
                    </div>
                    <p class="text-sm font-semibold text-slate-200 leading-none" data-en="AI Financial Report" data-zh="AI 财务报告">AI Financial Report</p>
                    <p class="text-[12px] text-slate-600 mt-1.5 flex-1" data-en="Revenue at risk, plan mix, trial conversion, collection lag + Gemini analysis." data-zh="含收入风险、方案占比、试听课转化、收款延迟及 Gemini 分析。">Revenue at risk, plan mix, trial conversion, collection lag + Gemini analysis.</p>
                    <div class="mt-4">
                        <button type="button" id="open-financial-report-btn" class="btn-primary" style="background:#059669;" data-en="Send Report" data-zh="发送报告">Send Report</button>
                    </div>
                </div>
                <?php endif; ?>

                <div class="tool-card <?php echo $unviewed_payment_count > 0 ? 'alert' : ''; ?>" <?php echo $unviewed_payment_count > 0 ? 'style="border-color:rgba(16,185,129,0.45);background:rgba(16,185,129,0.04)"' : ''; ?>>
                    <div class="tool-icon bg-teal-500/10">
                        <svg style="width:17px;height:17px" class="text-teal-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h3.75M9 15h3.75M9 18h3.75m3 .75H18a2.25 2.25 0 002.25-2.25V6.108c0-1.135-.845-2.098-1.976-2.192a48.424 48.424 0 00-1.123-.08m-4.772 4.772L10.5 15.75h7.5l-1.902-1.902M18.75 3H5.25A2.25 2.25 0 003 5.25v13.5A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V8.25"/></svg>
                    </div>
                    <div class="flex items-center gap-2">
                        <p class="text-sm font-semibold text-slate-200 leading-none" data-en="Submitted Payments" data-zh="已提交付款">Submitted Payments</p>
                        <?php if ($unviewed_payment_count > 0): ?>
                            <span class="text-[10px] font-bold text-emerald-400 bg-emerald-500/15 border border-emerald-500/30 rounded-full px-2 py-0.5"><?php echo $unviewed_payment_count; ?> <span data-en="new" data-zh="新">new</span></span>
                        <?php endif; ?>
                    </div>
                    <p class="text-[12px] text-slate-600 mt-1.5 flex-1" data-en="Review member payment submissions by month — method, amount, and bank details." data-zh="按月查看会员提交的付款——方式、金额及银行信息。">Review member payment submissions by month — method, amount, and bank details.</p>
                    <div class="mt-4"><a href="submitted_payments.php" class="btn-primary" style="<?php echo $unviewed_payment_count > 0 ? 'background:#059669' : ''; ?>" data-en="View Submissions" data-zh="查看提交">View Submissions</a></div>
                </div>

                <div class="tool-card">
                    <div class="tool-icon bg-red-500/10">
                        <svg style="width:17px;height:17px" class="text-red-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 8.25h19.5M2.25 9h19.5m-16.5 5.25h6m-6 2.25h3m-3.75 3h15a2.25 2.25 0 002.25-2.25V6.75A2.25 2.25 0 0019.5 4.5h-15a2.25 2.25 0 00-2.25 2.25v10.5A2.25 2.25 0 004.5 19.5z"/></svg>
                    </div>
                    <p class="text-sm font-semibold text-slate-200 leading-none" data-en="Payment Management" data-zh="付款管理">Payment Management</p>
                    <p class="text-[12px] text-slate-600 mt-1.5 flex-1" data-en="Track and manage member payments and overdue accounts." data-zh="跟踪和管理会员付款及逾期账户。">Track and manage member payments and overdue accounts.</p>
                    <div class="mt-4"><a href="payment_management.php" class="btn-primary" data-en="Manage" data-zh="管理">Manage</a></div>
                </div>

                <div class="tool-card">
                    <div class="tool-icon bg-indigo-500/10">
                        <svg style="width:17px;height:17px" class="text-indigo-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7"><path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 012.25-2.25h13.5A2.25 2.25 0 0121 7.5v11.25m-18 0A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75m-18 0v-7.5A2.25 2.25 0 015.25 9h13.5A2.25 2.25 0 0121 11.25v7.5m-9-6h.008v.008H12v-.008zM12 15h.008v.008H12V15zm0 2.25h.008v.008H12v-.008zM9.75 15h.008v.008H9.75V15zm0 2.25h.008v.008H9.75v-.008zM7.5 15h.008v.008H7.5V15zm0 2.25h.008v.008H7.5v-.008zm6.75-4.5h.008v.008h-.008v-.008zm0 2.25h.008v.008h-.008V15zm0 2.25h.008v.008h-.008v-.008zm2.25-4.5h.008v.008H16.5v-.008zm0 2.25h.008v.008H16.5V15z"/></svg>
                    </div>
                    <p class="text-sm font-semibold text-slate-200 leading-none" data-en="Payment Calendar" data-zh="付款日历">Payment Calendar</p>
                    <p class="text-[12px] text-slate-600 mt-1.5 flex-1" data-en="View upcoming payment due dates in calendar format." data-zh="以日历格式查看即将到来的付款截止日期。">View upcoming payment due dates in calendar format.</p>
                    <div class="mt-4"><a href="payment_calendar.php" class="btn-primary" data-en="Open" data-zh="打开">Open</a></div>
                </div>

                <div class="tool-card">
                    <div class="tool-icon bg-yellow-500/10">
                        <svg style="width:17px;height:17px" class="text-yellow-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7"><path stroke-linecap="round" stroke-linejoin="round" d="M9 14.25l6-6m4.5-3.493V21.75l-3.75-1.5-3.75 1.5-3.75-1.5-3.75 1.5V4.757c0-1.108.806-2.057 1.907-2.185a48.507 48.507 0 0111.186 0c1.1.128 1.907 1.077 1.907 2.185z"/></svg>
                    </div>
                    <p class="text-sm font-semibold text-slate-200 leading-none" data-en="Manage Plans" data-zh="管理套餐">Manage Plans</p>
                    <p class="text-[12px] text-slate-600 mt-1.5 flex-1" data-en="Add, edit, and update membership plan pricing." data-zh="添加、编辑和更新会员套餐价格。">Add, edit, and update membership plan pricing.</p>
                    <div class="mt-4"><a href="manage_plans.php" class="btn-primary" data-en="Manage" data-zh="管理">Manage</a></div>
                </div>

            </div>
        </div>

        <!-- ── Competitions Tools ── -->
        <div>
            <p class="section-label" data-en="Competitions" data-zh="竞赛">Competitions</p>
            <div class="grid grid-cols-2 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-3">

                <div class="tool-card">
                    <div class="tool-icon bg-amber-500/10">
                        <svg style="width:17px;height:17px" class="text-amber-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    </div>
                    <p class="text-sm font-semibold text-slate-200 leading-none" data-en="Upcoming Events" data-zh="即将赛事">Upcoming Events</p>
                    <p class="text-[12px] text-slate-600 mt-1.5 flex-1"><span data-en="Add upcoming competitions with posters. View member interest." data-zh="添加即将到来的比赛（含海报），查看会员兴趣。">Add upcoming competitions with posters. View member interest.</span> <span class="text-amber-500 font-semibold"><?php echo $upcoming_competitions; ?> <span data-en="upcoming." data-zh="场即将开始。">upcoming.</span></span></p>
                    <div class="mt-4"><a href="manage_upcoming_competitions.php" class="btn-primary" data-en="Manage" data-zh="管理">Manage</a></div>
                </div>

                <div class="tool-card">
                    <div class="tool-icon bg-yellow-500/10">
                        <svg style="width:17px;height:17px" class="text-yellow-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7"><path stroke-linecap="round" stroke-linejoin="round" d="M11.48 3.499a.562.562 0 011.04 0l2.125 5.111a.563.563 0 00.475.345l5.518.442c.499.04.701.663.321.988l-4.204 3.602a.563.563 0 00-.182.557l1.285 5.385a.562.562 0 01-.84.61l-4.725-2.885a.563.563 0 00-.586 0L6.982 20.54a.562.562 0 01-.84-.61l1.285-5.386a.562.562 0 00-.182-.557l-4.204-3.602a.563.563 0 01.321-.988l5.518-.442a.563.563 0 00.475-.345L11.48 3.5z"/></svg>
                    </div>
                    <p class="text-sm font-semibold text-slate-200 leading-none" data-en="Champions" data-zh="冠军榜">Champions</p>
                    <p class="text-[12px] text-slate-600 mt-1.5 flex-1" data-en="Manage academy champions and their achievements." data-zh="管理道场冠军及其成就。">Manage academy champions and their achievements.</p>
                    <div class="mt-4"><a href="manage_champions.php" class="btn-primary" data-en="Manage" data-zh="管理">Manage</a></div>
                </div>

                <div class="tool-card">
                    <div class="tool-icon bg-slate-500/10">
                        <svg style="width:17px;height:17px" class="text-amber-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7"><path stroke-linecap="round" stroke-linejoin="round" d="M16.5 18.75h-9m9 0a3 3 0 013 3h-15a3 3 0 013-3m9 0v-3.375c0-.621-.503-1.125-1.125-1.125h-.871M7.5 18.75v-3.375c0-.621.504-1.125 1.125-1.125h.872"/></svg>
                    </div>
                    <p class="text-sm font-semibold text-slate-200 leading-none" data-en="Kids CCT" data-zh="Kids CCT">Kids CCT</p>
                    <p class="text-[12px] text-slate-600 mt-1.5 flex-1"><span data-en="Review Catch Comp Team entry requests. First intake is limited to 10." data-zh="查看 Kids CCT 入队申请。首批限额 10 人。">Review Catch Comp Team entry requests. First intake is limited to 10.</span> <span class="text-amber-500 font-semibold"><?php echo (int) $cct_stats['pending']; ?> <span data-en="pending." data-zh="待审核。">pending.</span></span></p>
                    <div class="mt-4"><a href="manage_cct.php" class="btn-primary" data-en="View Requests" data-zh="查看申请">View Requests</a></div>
                </div>

            </div>
        </div>

        <!-- ── Content Tools ── -->
        <div>
            <p class="section-label" data-en="Content" data-zh="内容">Content</p>
            <div class="grid grid-cols-2 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-3">

                <div class="tool-card">
                    <div class="tool-icon bg-amber-500/10">
                        <svg style="width:17px;height:17px" class="text-amber-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7"><path stroke-linecap="round" stroke-linejoin="round" d="M6 20.25h12m-7.5-3v3m3-3v3m-10.125-3h17.25c.621 0 1.125-.504 1.125-1.125V4.875c0-.621-.504-1.125-1.125-1.125H3.375c-.621 0-1.125.504-1.125 1.125v11.25c0 .621.504 1.125 1.125 1.125z"/></svg>
                    </div>
                    <p class="text-sm font-semibold text-slate-200 leading-none" data-en="Digital Signage" data-zh="数字标牌">Digital Signage</p>
                    <p class="text-[12px] text-slate-600 mt-1.5 flex-1" data-en="Design the gym TV display — ticker, slides, colors, social QR codes, and tips." data-zh="设计道馆电视显示 — 滚动条、幻灯片、颜色、社交二维码和提示。">Design the gym TV display — ticker, slides, colors, social QR codes, and tips.</p>
                    <div class="mt-4 flex gap-2 flex-wrap">
                        <a href="signage_admin.php" class="btn-primary" data-en="Design Studio" data-zh="设计工作室">Design Studio</a>
                        <a href="/admin/july.php" target="_blank" class="btn-ghost text-xs" data-en="Open Display" data-zh="打开展示">Open Display ↗</a>
                    </div>
                </div>

                <div class="tool-card">
                    <div class="tool-icon bg-slate-500/10">
                        <svg style="width:17px;height:17px" class="text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7"><path stroke-linecap="round" stroke-linejoin="round" d="M12 7.5h1.5m-1.5 3h1.5m-7.5 3h7.5m-7.5 3h7.5m3-9h3.375c.621 0 1.125.504 1.125 1.125V18a2.25 2.25 0 01-2.25 2.25M16.5 7.5V18a2.25 2.25 0 002.25 2.25M16.5 7.5V4.875c0-.621-.504-1.125-1.125-1.125H4.125C3.504 3.75 3 4.254 3 4.875V18a2.25 2.25 0 002.25 2.25h13.5M6 7.5h3v3H6v-3z"/></svg>
                    </div>
                    <p class="text-sm font-semibold text-slate-200 leading-none" data-en="Site Content" data-zh="网站内容">Site Content</p>
                    <p class="text-[12px] text-slate-600 mt-1.5 flex-1" data-en="Create and manage news, announcements, and site pages." data-zh="创建和管理新闻、公告和网站页面。">Create and manage news, announcements, and site pages.</p>
                    <div class="mt-4"><a href="manage_content.php" class="btn-primary" data-en="Manage" data-zh="管理">Manage</a></div>
                </div>

                <div class="tool-card">
                    <div class="tool-icon bg-rose-500/10">
                        <svg style="width:17px;height:17px" class="text-rose-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7"><path stroke-linecap="round" stroke-linejoin="round" d="M10.34 15.84h3.32M12 12V7.5m10 4.5a8 8 0 11-16 0 8 8 0 0116 0z"/></svg>
                    </div>
                    <p class="text-sm font-semibold text-slate-200 leading-none" data-en="Popup Announcements" data-zh="弹窗公告">Popup Announcements</p>
                    <p class="text-[12px] text-slate-600 mt-1.5 flex-1" data-en="Targeted member dashboard popups with rich text, images, and scheduling." data-zh="针对会员的仪表板弹窗，支持富文本、图片和定时发布。">Targeted member dashboard popups with rich text, images, and scheduling.</p>
                    <div class="mt-4"><a href="manage_popup_announcements.php" class="btn-primary" data-en="Manage" data-zh="管理">Manage</a></div>
                </div>

                <div class="tool-card">
                    <div class="tool-icon bg-blue-500/10">
                        <svg style="width:17px;height:17px" class="text-blue-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7"><path stroke-linecap="round" stroke-linejoin="round" d="M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L6.832 19.82a4.5 4.5 0 01-1.897 1.13l-2.685.8.8-2.685a4.5 4.5 0 011.13-1.897L16.863 4.487zm0 0L19.5 7.125"/></svg>
                    </div>
                    <p class="text-sm font-semibold text-slate-200 leading-none" data-en="Blog" data-zh="博客">Blog</p>
                    <p class="text-[12px] text-slate-600 mt-1.5 flex-1" data-en="Create, edit, and manage blog posts with categories and media." data-zh="创建、编辑和管理带分类和媒体的博客文章。">Create, edit, and manage blog posts with categories and media.</p>
                    <div class="mt-4"><a href="manage_blog.php" class="btn-primary" data-en="Manage Posts" data-zh="管理文章">Manage Posts</a></div>
                </div>

                <div class="tool-card">
                    <div class="tool-icon bg-cyan-500/10">
                        <svg style="width:17px;height:17px" class="text-cyan-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7"><path stroke-linecap="round" stroke-linejoin="round" d="M5.25 5.653c0-.856.917-1.398 1.667-.986l11.54 6.348a1.125 1.125 0 010 1.971l-11.54 6.347a1.125 1.125 0 01-1.667-.985V5.653z"/></svg>
                    </div>
                    <p class="text-sm font-semibold text-slate-200 leading-none" data-en="Techniques" data-zh="技术教程">Techniques</p>
                    <p class="text-[12px] text-slate-600 mt-1.5 flex-1" data-en="Create and manage technique posts on behalf of any coach." data-zh="代表任何教练创建和管理技术帖子。">Create and manage technique posts on behalf of any coach.</p>
                    <div class="mt-4"><a href="manage_technique.php" class="btn-primary" data-en="Manage" data-zh="管理">Manage</a></div>
                </div>

                <div class="tool-card">
                    <div class="tool-icon bg-teal-500/10">
                        <svg style="width:17px;height:17px" class="text-teal-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7"><path stroke-linecap="round" stroke-linejoin="round" d="M21 7.5l-9-5.25L3 7.5m18 0l-9 5.25m9-5.25v9l-9 5.25M3 7.5l9 5.25M3 7.5v9l9 5.25m0-9v9"/></svg>
                    </div>
                    <p class="text-sm font-semibold text-slate-200 leading-none" data-en="Events" data-zh="活动">Events</p>
                    <p class="text-[12px] text-slate-600 mt-1.5 flex-1" data-en="Add, edit, and publish special events for members." data-zh="为会员添加、编辑和发布特别活动。">Add, edit, and publish special events for members.</p>
                    <div class="mt-4"><a href="manage_events.php" class="btn-primary" data-en="Manage" data-zh="管理">Manage</a></div>
                </div>

            </div>
        </div>

        <!-- Footer spacer -->
        <div class="h-4"></div>

    </div>
</main>

<!-- AI Financial Report Modal -->
<div id="financial-report-modal" class="fixed inset-0 z-[60] items-center justify-center p-4" aria-hidden="true">
    <div id="financial-report-backdrop" class="absolute inset-0 bg-black/70 backdrop-blur-sm"></div>
    <div class="relative w-full max-w-md bg-[#111115] border border-white/10 rounded-2xl shadow-2xl p-6 z-10">
        <div class="flex items-start justify-between mb-5">
            <div>
                <h2 class="text-lg font-bold text-slate-100" data-en="AI Financial Report" data-zh="AI 财务报告">AI Financial Report</h2>
                <p class="text-[12px] text-slate-500 mt-1" data-en="Excel with insights summary + monthly sheets, plus Gemini trend analysis." data-zh="含洞察摘要与每月明细的 Excel，以及 Gemini 趋势分析。">Excel with insights summary + monthly sheets, plus Gemini trend analysis.</p>
            </div>
            <button type="button" id="close-financial-report-btn" class="text-slate-500 hover:text-slate-300 p-1" aria-label="Close">
                <svg style="width:18px;height:18px" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>

        <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500 mb-2" data-en="Report Period" data-zh="报告周期">Report Period</p>
        <div class="grid grid-cols-2 gap-2 mb-5" id="fin-report-period-options">
            <label class="fin-report-option selected">
                <input type="radio" name="fin_report_months" value="1" checked>
                <span class="text-sm text-slate-200" data-en="1 Month" data-zh="1 个月">1 Month</span>
            </label>
            <label class="fin-report-option">
                <input type="radio" name="fin_report_months" value="3">
                <span class="text-sm text-slate-200" data-en="3 Months" data-zh="3 个月">3 Months</span>
            </label>
            <label class="fin-report-option">
                <input type="radio" name="fin_report_months" value="6">
                <span class="text-sm text-slate-200" data-en="6 Months" data-zh="6 个月">6 Months</span>
            </label>
            <label class="fin-report-option">
                <input type="radio" name="fin_report_months" value="12">
                <span class="text-sm text-slate-200" data-en="12 Months" data-zh="12 个月">12 Months</span>
            </label>
        </div>

        <label class="block mb-5">
            <span class="text-[11px] font-bold uppercase tracking-wider text-slate-500" data-en="Send To" data-zh="发送至">Send To</span>
            <input type="email" id="fin-report-email" value="<?php echo $admin_email; ?>" class="mt-2 w-full bg-white/5 border border-white/10 rounded-lg px-3 py-2 text-sm text-slate-200 focus:outline-none focus:border-violet-500/50" placeholder="your@email.com">
        </label>

        <div class="rounded-lg bg-white/5 border border-white/8 p-3 mb-5 text-[11px] text-slate-500 leading-relaxed">
            <p data-en="Includes: revenue at risk, rev/member & attendee, plan-mix shift, new vs returning, payment lag, trial conversion, and payments over $500." data-zh="包含：收入风险、会员/出席收入比、方案占比变化、新旧会员收入、收款延迟、试听课转化，以及超过 $500 的付款。">Includes: revenue at risk, rev/member & attendee, plan-mix shift, new vs returning, payment lag, trial conversion, and payments over $500.</p>
        </div>

        <div class="flex items-center gap-3">
            <button type="button" id="send-financial-report-btn" class="btn-primary flex-1 justify-center" style="background:#059669;" data-en="Send Report" data-zh="发送报告">Send Report</button>
            <button type="button" id="cancel-financial-report-btn" class="btn-ghost" data-en="Cancel" data-zh="取消">Cancel</button>
        </div>
        <p id="financial-report-status" class="text-[11px] text-slate-500 mt-3 min-h-[16px]"></p>
    </div>
</div>

<script>
    (function () {
        const sidebar  = document.getElementById('sidebar');
        const main     = document.getElementById('main-content');
        const toggle   = document.getElementById('sidebar-toggle');
        const overlay  = document.getElementById('mobile-overlay');

        const STORAGE_KEY = 'catchjj_sidebar_collapsed';
        let collapsed  = localStorage.getItem(STORAGE_KEY) === 'true';
        let mobileOpen = false;

        const isMobile = () => window.innerWidth < 640;

        /* ── Desktop: collapse / expand ── */
        function applyDesktop() {
            if (collapsed) {
                sidebar.classList.add('collapsed');
                main.classList.add('shifted');
            } else {
                sidebar.classList.remove('collapsed');
                main.classList.remove('shifted');
            }
        }

        /* ── Mobile: slide-in overlay ── */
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

        /* Init */
        if (!isMobile()) applyDesktop();

        /* Toggle button */
        toggle.addEventListener('click', function () {
            if (isMobile()) {
                mobileOpen ? closeMobile() : openMobile();
            } else {
                collapsed = !collapsed;
                localStorage.setItem(STORAGE_KEY, collapsed);
                applyDesktop();
            }
        });

        /* Close mobile sidebar on overlay tap */
        overlay.addEventListener('click', closeMobile);

        /* Close mobile sidebar when a nav link is tapped */
        sidebar.querySelectorAll('.nav-item').forEach(function(link) {
            link.addEventListener('click', function() {
                if (isMobile()) closeMobile();
            });
        });

        /* Re-init on resize */
        window.addEventListener('resize', function () {
            if (!isMobile()) {
                closeMobile();
                applyDesktop();
            }
        });
    })();
</script>

<script src="admin_i18n.js"></script>
<script>
    // Bridge for the dashboard's inline onclick
    window.toggleLang = function () { CatchI18n.toggle(); };

    // AI Financial Report modal
    (function () {
        const modal = document.getElementById('financial-report-modal');
        const openBtn = document.getElementById('open-financial-report-btn');
        const closeBtn = document.getElementById('close-financial-report-btn');
        const cancelBtn = document.getElementById('cancel-financial-report-btn');
        const backdrop = document.getElementById('financial-report-backdrop');
        const sendBtn = document.getElementById('send-financial-report-btn');
        const status = document.getElementById('financial-report-status');
        const emailInput = document.getElementById('fin-report-email');
        const periodOptions = document.querySelectorAll('#fin-report-period-options .fin-report-option');

        if (!modal || !openBtn || !sendBtn) return;

        function openModal() {
            modal.classList.add('open');
            modal.setAttribute('aria-hidden', 'false');
            document.body.style.overflow = 'hidden';
            status.textContent = '';
        }

        function closeModal() {
            modal.classList.remove('open');
            modal.setAttribute('aria-hidden', 'true');
            document.body.style.overflow = '';
        }

        function getSelectedMonths() {
            const checked = document.querySelector('input[name="fin_report_months"]:checked');
            return checked ? parseInt(checked.value, 10) : 1;
        }

        periodOptions.forEach(function (option) {
            option.addEventListener('click', function () {
                periodOptions.forEach(function (o) { o.classList.remove('selected'); });
                option.classList.add('selected');
                const radio = option.querySelector('input[type="radio"]');
                if (radio) radio.checked = true;
            });
        });

        openBtn.addEventListener('click', openModal);
        closeBtn.addEventListener('click', closeModal);
        cancelBtn.addEventListener('click', closeModal);
        backdrop.addEventListener('click', closeModal);

        sendBtn.addEventListener('click', async function () {
            const months = getSelectedMonths();
            const email = emailInput ? emailInput.value.trim() : '';

            sendBtn.disabled = true;
            sendBtn.textContent = document.documentElement.lang === 'zh' ? '发送中...' : 'Sending...';
            status.textContent = document.documentElement.lang === 'zh' ? '正在生成报告，请稍候...' : 'Generating report, please wait...';
            status.className = 'text-[11px] text-slate-400 mt-3 min-h-[16px]';

            try {
                const response = await fetch('send_financial_report.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ months: months, email: email })
                });
                const result = await response.json();

                if (result.success) {
                    status.textContent = result.message || 'Sent!';
                    status.className = 'text-[11px] text-emerald-400 mt-3 min-h-[16px]';
                    setTimeout(closeModal, 2500);
                } else {
                    status.textContent = result.message || 'Failed';
                    status.className = 'text-[11px] text-red-400 mt-3 min-h-[16px]';
                }
            } catch (error) {
                status.textContent = 'Network error';
                status.className = 'text-[11px] text-red-400 mt-3 min-h-[16px]';
            } finally {
                sendBtn.disabled = false;
                sendBtn.textContent = document.documentElement.lang === 'zh' ? '发送报告' : 'Send Report';
            }
        });
    })();

    // Daily Brief test send
    (function () {
        const btn = document.getElementById('send-daily-brief-btn');
        const status = document.getElementById('daily-brief-status');
        if (!btn || !status) return;

        btn.addEventListener('click', async function () {
            btn.disabled = true;
            btn.textContent = 'Sending...';
            status.textContent = '';
            status.className = 'text-[11px] text-slate-500';

            try {
                const response = await fetch('send_daily_brief.php', { method: 'POST' });
                const result = await response.json();

                if (result.success) {
                    status.textContent = 'Sent!';
                    status.className = 'text-[11px] text-emerald-400';
                } else {
                    status.textContent = result.message || 'Failed';
                    status.className = 'text-[11px] text-red-400';
                }
            } catch (error) {
                status.textContent = 'Network error';
                status.className = 'text-[11px] text-red-400';
            } finally {
                btn.disabled = false;
                btn.textContent = document.documentElement.lang === 'zh' ? '立即发送' : 'Send Now';
            }
        });
    })();
</script>

<?php
if (isset($link)) {
    mysqli_close($link);
}
?>
</body>
</html>
