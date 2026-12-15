<?php
// Attendance Management Module - Comprehensive Member Attendance Tracking
require_once "../db_config.php";
session_start();
require_once "admin_auth.php";
requireAdminAccess(["admin"]);

// PHP 8.1 throws on mysqli errors. With display_errors off, that is a blank page.
if (function_exists('mysqli_report')) {
    mysqli_report(MYSQLI_REPORT_OFF);
}

// Get filter parameters
$period = $_GET['period'] ?? 'month'; // week, month, year
$search = $_GET['search'] ?? '';
$sort_by = $_GET['sort_by'] ?? 'attendance'; // attendance, name
$sort_order = $_GET['sort_order'] ?? 'desc'; // asc, desc

// Calculate date ranges based on period
$date_condition = '';
$period_label = '';
switch($period) {
    case 'week':
        $date_condition = "AND b.booking_date >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)";
        $period_label = 'This Week';
        break;
    case 'month':
        $date_condition = "AND b.booking_date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)";
        $period_label = 'This Month';
        break;
    case 'year':
        $date_condition = "AND b.booking_date >= DATE_FORMAT(CURDATE(), '%Y-01-01')";
        $period_label = 'This Year';
        break;
}

// Build the main query to get all members with attendance stats
$sql = "SELECT 
            u.id,
            u.first_name,
            u.last_name,
            u.email,
            u.profile_picture_url,
            u.member_type,
            u.belt_color,
            u.old_card,
            m.membership_type,
            m.end_date,
            m.class_credits,
            COUNT(DISTINCT CASE WHEN b.attended = 1 AND b.booking_date >= DATE_SUB(CURDATE(), INTERVAL 7 DAY) THEN b.id END) as week_classes,
            COUNT(DISTINCT CASE WHEN b.attended = 1 AND b.booking_date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY) THEN b.id END) as month_classes,
            COUNT(DISTINCT CASE WHEN b.attended = 1 AND b.booking_date >= DATE_FORMAT(CURDATE(), '%Y-01-01') THEN b.id END) as year_classes,
            COUNT(DISTINCT CASE WHEN b.attended = 1 $date_condition THEN b.id END) as period_classes
        FROM users u
        LEFT JOIN active_memberships m ON u.id = m.user_id AND m.end_date >= CURDATE()
        LEFT JOIN bookings b ON u.id = b.user_id AND b.attended = 1
        WHERE u.role IN ('member', 'tainan', 'coach')";

$params = [];
$types = "";

if (!empty($search)) {
    $sql .= " AND (u.first_name LIKE ? OR u.last_name LIKE ? OR u.email LIKE ? OR u.old_card LIKE ?)";
    $search_param = "%$search%";
    $params[] = $search_param;
    $params[] = $search_param;
    $params[] = $search_param;
    $params[] = $search_param;
    $types .= "ssss";
}

$sql .= " GROUP BY u.id, u.first_name, u.last_name, u.email, u.profile_picture_url, u.member_type, u.belt_color, u.old_card, m.membership_type, m.end_date, m.class_credits";

// Add sorting
if ($sort_by === 'attendance') {
    $sql .= " ORDER BY period_classes " . ($sort_order === 'desc' ? 'DESC' : 'ASC') . ", u.last_name ASC";
} else {
    $sql .= " ORDER BY u.last_name " . ($sort_order === 'desc' ? 'DESC' : 'ASC') . ", u.first_name ASC";
}

$members = [];
$stmt = mysqli_prepare($link, $sql);
if ($stmt) {
    if (!empty($params)) {
        mysqli_stmt_bind_param($stmt, $types, ...$params);
    }
    if (mysqli_stmt_execute($stmt)) {
        $result = mysqli_stmt_get_result($stmt);
        if ($result) {
            while ($row = mysqli_fetch_assoc($result)) {
                $members[] = $row;
            }
        }
    }
    mysqli_stmt_close($stmt);
}

// Get total stats
$stats_sql = "SELECT 
                COUNT(DISTINCT CASE WHEN b.attended = 1 AND b.booking_date >= DATE_SUB(CURDATE(), INTERVAL 7 DAY) THEN b.user_id END) as active_week,
                COUNT(DISTINCT CASE WHEN b.attended = 1 AND b.booking_date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY) THEN b.user_id END) as active_month,
                COUNT(DISTINCT CASE WHEN b.attended = 1 AND b.booking_date >= DATE_FORMAT(CURDATE(), '%Y-01-01') THEN b.user_id END) as active_year,
                COUNT(DISTINCT CASE WHEN b.attended = 1 $date_condition THEN b.id END) as total_classes
              FROM bookings b
              WHERE b.attended = 1";
$stats = ['active_week' => 0, 'active_month' => 0, 'active_year' => 0, 'total_classes' => 0];
$stats_result = mysqli_query($link, $stats_sql);
if ($stats_result) {
    $fetched = mysqli_fetch_assoc($stats_result);
    if ($fetched) {
        $stats = $fetched;
    }
    mysqli_free_result($stats_result);
}

// Year leaderboards reuse the member rows above. Kids = child + both.
$leaderboard_year = date('Y');
$leaderboards = [
    'adults' => ['rows' => [], 'athletes' => 0, 'classes' => 0],
    'kids' => ['rows' => [], 'athletes' => 0, 'classes' => 0],
];
$grouped = ['adults' => [], 'kids' => []];
$seen_ids = [];
foreach ($members as $member) {
    $member_id = (int) ($member['id'] ?? 0);
    if ($member_id === 0 || isset($seen_ids[$member_id])) {
        continue;
    }
    $seen_ids[$member_id] = true;
    if ((int) ($member['year_classes'] ?? 0) < 1) {
        continue;
    }
    $type = strtolower(trim((string) ($member['member_type'] ?? '')));
    $key = ($type === 'child' || $type === 'both') ? 'kids' : 'adults';
    $grouped[$key][] = $member;
}
foreach ($grouped as $board_key => $rows) {
    usort($rows, function ($a, $b) {
        $by_classes = (int) $b['year_classes'] - (int) $a['year_classes'];
        if ($by_classes !== 0) {
            return $by_classes;
        }
        $by_name = strcmp((string) ($a['last_name'] ?? ''), (string) ($b['last_name'] ?? ''));
        if ($by_name !== 0) {
            return $by_name;
        }
        return strcmp((string) ($a['first_name'] ?? ''), (string) ($b['first_name'] ?? ''));
    });
    $class_total = 0;
    foreach ($rows as $row) {
        $class_total += (int) $row['year_classes'];
    }
    $top = array_slice($rows, 0, 10);
    $pace = !empty($top) ? (int) $top[0]['year_classes'] : 0;
    $rank = 0;
    $place = 0;
    $previous = null;
    foreach ($top as $i => $row) {
        $place++;
        $classes = (int) $row['year_classes'];
        if ($previous === null || $classes !== $previous) {
            $rank = $place;
            $previous = $classes;
        }
        $top[$i]['rank'] = $rank;
        $top[$i]['bar'] = $pace > 0 ? max(8, (int) round($classes / $pace * 100)) : 0;
    }
    $leaderboards[$board_key] = [
        'rows' => $top,
        'athletes' => count($rows),
        'classes' => $class_total,
    ];
}

mysqli_close($link);

function attendance_belt_swatch($color) {
    $c = strtolower(trim((string) $color));
    $c = preg_replace('/\s*belt$/', '', $c);
    $c = str_replace([' ', '_'], '-', $c);
    $map = [
        'white' => '#f4f7f5',
        'yellow' => '#facc15',
        'orange' => '#f97316',
        'green' => '#22c55e',
        'blue' => '#3b82f6',
        'grey' => '#94a3b8',
        'gray' => '#94a3b8',
        'purple' => '#a855f7',
        'brown' => '#92400e',
        'black' => '#111827',
        'red' => '#dc2626',
        'grey-white' => 'linear-gradient(90deg,#94a3b8 50%,#f4f7f5 50%)',
        'gray-white' => 'linear-gradient(90deg,#94a3b8 50%,#f4f7f5 50%)',
        'grey-black' => 'linear-gradient(90deg,#94a3b8 50%,#111827 50%)',
        'gray-black' => 'linear-gradient(90deg,#94a3b8 50%,#111827 50%)',
        'yellow-white' => 'linear-gradient(90deg,#facc15 50%,#f4f7f5 50%)',
        'yellow-black' => 'linear-gradient(90deg,#facc15 50%,#111827 50%)',
        'green-white' => 'linear-gradient(90deg,#22c55e 50%,#f4f7f5 50%)',
        'green-black' => 'linear-gradient(90deg,#22c55e 50%,#111827 50%)',
        'orange-white' => 'linear-gradient(90deg,#f97316 50%,#f4f7f5 50%)',
        'orange-black' => 'linear-gradient(90deg,#f97316 50%,#111827 50%)',
    ];
    if (isset($map[$c])) {
        return $map[$c];
    }
    if (preg_match('/^#?[0-9a-f]{3,8}$/', $c)) {
        return $c[0] === '#' ? $c : '#' . $c;
    }
    return '';
}

function attendance_initials($first, $last) {
    $pick = function ($value) {
        $value = trim((string) $value);
        if ($value === '') {
            return '';
        }
        if (function_exists('mb_substr')) {
            return mb_substr($value, 0, 1);
        }
        return substr($value, 0, 1);
    };
    $initials = $pick($first) . $pick($last);
    return function_exists('mb_strtoupper') ? mb_strtoupper($initials) : strtoupper($initials);
}

function attendance_photo_src($url) {
    $url = trim((string) $url);
    if ($url === '') {
        return '';
    }
    if (preg_match('#^https?://#i', $url)) {
        return $url;
    }
    return '../' . ltrim($url, '/');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Attendance Management - Catch Jiu Jitsu</title>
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
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../custom_colors.css">
    <style>
        body {
            font-family: 'Poppins', sans-serif;
            background: linear-gradient(135deg, #f8faf9 0%, #ffffff 100%);
        }
        
        .attendance-card {
            background: white;
            border-radius: 1.5rem;
            padding: 1.5rem;
            box-shadow: 0 4px 6px rgba(32, 55, 49, 0.1);
            transition: all 0.3s ease;
            cursor: pointer;
            border: 2px solid transparent;
        }
        
        .attendance-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 12px 24px rgba(32, 55, 49, 0.15);
            border-color: #FFB612;
        }
        
        .stat-badge {
            display: inline-flex;
            align-items: center;
            padding: 0.5rem 1rem;
            border-radius: 2rem;
            font-weight: 600;
            font-size: 0.875rem;
        }
        
        .modal-overlay {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0, 0, 0, 0.6);
            backdrop-filter: blur(4px);
            z-index: 1000;
            animation: fadeIn 0.3s ease;
        }
        
        .modal-overlay.active {
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .modal-content {
            background: white;
            border-radius: 2rem;
            max-width: 900px;
            width: 90%;
            max-height: 90vh;
            overflow-y: auto;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
            animation: slideUp 0.3s ease;
            position: relative;
        }
        
        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }
        
        @keyframes slideUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .attendance-timeline-item {
            position: relative;
            padding-left: 2rem;
            padding-bottom: 1.5rem;
            border-left: 2px solid #e1e8e5;
        }
        
        .attendance-timeline-item::before {
            content: '';
            position: absolute;
            left: -6px;
            top: 0;
            width: 10px;
            height: 10px;
            border-radius: 50%;
            background: #FFB612;
            border: 2px solid white;
        }
        
        .attendance-timeline-item:last-child {
            border-left: none;
        }

        .lb-section { margin-bottom: 2rem; }
        .lb-grid {
            display: grid;
            grid-template-columns: 1fr;
            gap: 1.5rem;
        }
        @media (min-width: 1024px) {
            .lb-grid { grid-template-columns: 1fr 1fr; }
        }
        .lb-intro {
            display: flex;
            justify-content: space-between;
            align-items: flex-end;
            gap: 1.5rem;
            margin-bottom: 1.25rem;
        }
        .lb-kicker {
            letter-spacing: 0.22em;
            text-transform: uppercase;
            font-size: 0.72rem;
            font-weight: 700;
            color: #b8860b;
        }
        .lb-title {
            font-size: 1.9rem;
            font-weight: 800;
            color: #203731;
            line-height: 1.1;
            margin-top: 0.15rem;
        }
        .lb-note {
            color: #5c6b66;
            font-size: 0.9rem;
            max-width: 28rem;
            text-align: right;
        }
        .lb-board {
            background:
                radial-gradient(900px 220px at 0% -10%, rgba(255, 182, 18, 0.2), transparent 46%),
                linear-gradient(165deg, #2a3832 0%, #16211c 42%, #0d1411 100%);
            border-radius: 1.6rem;
            padding: 1.35rem 1.15rem 0.65rem;
            box-shadow: 0 22px 44px rgba(13, 20, 17, 0.28);
            border: 1px solid rgba(255, 182, 18, 0.22);
            color: #fff;
        }
        .lb-board-head {
            display: flex;
            justify-content: space-between;
            align-items: flex-end;
            gap: 1rem;
            padding: 0.15rem 0.45rem 1rem;
            border-bottom: 1px solid rgba(255, 255, 255, 0.08);
            margin-bottom: 0.4rem;
        }
        .lb-board-name {
            font-size: 0.78rem;
            letter-spacing: 0.2em;
            text-transform: uppercase;
            color: #FFB612;
            font-weight: 800;
        }
        .lb-board-meta {
            color: rgba(255, 255, 255, 0.55);
            font-size: 0.82rem;
            margin-top: 0.28rem;
        }
        .lb-board-total {
            text-align: right;
            color: rgba(255, 255, 255, 0.55);
            font-size: 0.68rem;
            letter-spacing: 0.12em;
            text-transform: uppercase;
        }
        .lb-board-total strong {
            display: block;
            color: #FFB612;
            font-size: 1.65rem;
            letter-spacing: 0;
            font-weight: 800;
            line-height: 1;
            font-variant-numeric: tabular-nums;
        }
        .lb-row {
            width: 100%;
            display: grid;
            grid-template-columns: 2rem 2.85rem minmax(0, 1fr) auto;
            gap: 0.75rem;
            align-items: center;
            padding: 0.62rem 0.45rem;
            border: 0;
            background: transparent;
            color: inherit;
            text-align: left;
            cursor: pointer;
            border-radius: 0.95rem;
            font-family: inherit;
        }
        .lb-row:hover { background: rgba(255, 255, 255, 0.06); }
        .lb-row.is-first { background: rgba(255, 182, 18, 0.1); }
        .lb-row.is-first:hover { background: rgba(255, 182, 18, 0.16); }
        .lb-rank {
            font-weight: 800;
            font-size: 1.05rem;
            color: rgba(255, 255, 255, 0.34);
            font-variant-numeric: tabular-nums;
        }
        .lb-row.is-top .lb-rank { color: #FFB612; }
        .lb-avatar, .lb-avatar-fallback {
            width: 2.85rem;
            height: 2.85rem;
            border-radius: 999px;
            object-fit: cover;
            background: #203731;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            font-size: 0.82rem;
            letter-spacing: 0.04em;
            border: 2px solid rgba(255, 255, 255, 0.14);
        }
        .lb-row.is-first .lb-avatar,
        .lb-row.is-first .lb-avatar-fallback {
            border-color: #FFB612;
            box-shadow: 0 0 0 3px rgba(255, 182, 18, 0.28);
        }
        .lb-name {
            display: block;
            font-weight: 600;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .lb-sub {
            display: flex;
            align-items: center;
            gap: 0.45rem;
            margin-top: 0.32rem;
        }
        .lb-bar {
            flex: 1;
            height: 4px;
            border-radius: 99px;
            background: rgba(255, 255, 255, 0.1);
            overflow: hidden;
            min-width: 3.5rem;
        }
        .lb-bar > span {
            display: block;
            height: 100%;
            border-radius: 99px;
            background: linear-gradient(90deg, #8d6b16, #FFB612);
        }
        .lb-chip {
            font-size: 0.62rem;
            letter-spacing: 0.06em;
            text-transform: uppercase;
            color: rgba(255, 255, 255, 0.72);
            border: 1px solid rgba(255, 255, 255, 0.18);
            border-radius: 99px;
            padding: 0.05rem 0.4rem;
            flex: none;
        }
        .lb-belt {
            width: 0.85rem;
            height: 0.48rem;
            border-radius: 2px;
            border: 1px solid rgba(255, 255, 255, 0.35);
            flex: none;
        }
        .lb-score { text-align: right; }
        .lb-score strong {
            display: block;
            color: #FFB612;
            font-size: 1.35rem;
            font-weight: 800;
            line-height: 1;
            font-variant-numeric: tabular-nums;
        }
        .lb-score em {
            font-style: normal;
            font-size: 0.62rem;
            letter-spacing: 0.08em;
            text-transform: uppercase;
            color: rgba(255, 255, 255, 0.42);
        }
        .lb-empty {
            padding: 2.2rem 0.5rem 1.6rem;
            color: rgba(255, 255, 255, 0.5);
            text-align: center;
        }
        @media (max-width: 768px) {
            .lb-intro { flex-direction: column; align-items: flex-start; }
            .lb-note { text-align: left; }
            .lb-title { font-size: 1.5rem; }
        }
    </style>
</head>
<body>
    <!-- Navigation Header -->
    <nav class="bg-primary text-white shadow-lg" style="background-color: #203731;">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between items-center py-4">
                <div class="flex items-center space-x-4">
                    <a href="admin_dashboard.php" class="text-yellow-400 hover:text-yellow-300 transition">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path>
                        </svg>
                    </a>
                    <h1 class="text-2xl font-bold" data-en="Attendance Management" data-zh="出勤管理">Attendance Management</h1>
                </div>
                <div class="flex items-center space-x-4">
                    <button onclick="CatchI18n.toggle()" class="i18n-toggle-btn bg-white/20 hover:bg-white/30 text-white px-3 py-1.5 rounded-lg text-sm font-medium transition">中文</button>
                    <span class="text-sm"><span data-en="Welcome" data-zh="欢迎">Welcome</span>, <?php echo htmlspecialchars($_SESSION['full_name'] ?? 'Admin'); ?></span>
                    <a href="../logout.php" class="bg-red-600 hover:bg-red-700 px-4 py-2 rounded-lg text-sm font-medium transition" data-en="Logout" data-zh="退出登录">Logout</a>
                </div>
            </div>
        </div>
    </nav>

    <!-- Main Content -->
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <!-- Stats Overview -->
        <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-8">
            <div class="bg-white rounded-2xl p-6 shadow-lg border-t-4" style="border-top-color: #203731;">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm font-medium text-gray-600" data-en="Active This Week" data-zh="本周活跃">Active This Week</p>
                        <p class="text-3xl font-bold mt-2" style="color: #203731;"><?php echo $stats['active_week'] ?? 0; ?></p>
                    </div>
                    <div class="p-3 rounded-full" style="background-color: rgba(32, 55, 49, 0.1);">
                        <svg class="w-8 h-8" style="color: #203731;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"></path>
                        </svg>
                    </div>
                </div>
            </div>
            
            <div class="bg-white rounded-2xl p-6 shadow-lg border-t-4" style="border-top-color: #FFB612;">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm font-medium text-gray-600" data-en="Active This Month" data-zh="本月活跃">Active This Month</p>
                        <p class="text-3xl font-bold mt-2" style="color: #FFB612;"><?php echo $stats['active_month'] ?? 0; ?></p>
                    </div>
                    <div class="p-3 rounded-full" style="background-color: rgba(255, 182, 18, 0.1);">
                        <svg class="w-8 h-8" style="color: #FFB612;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"></path>
                        </svg>
                    </div>
                </div>
            </div>
            
            <div class="bg-white rounded-2xl p-6 shadow-lg border-t-4" style="border-top-color: #203731;">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm font-medium text-gray-600">Active This Year</p>
                        <p class="text-3xl font-bold mt-2" style="color: #203731;"><?php echo $stats['active_year'] ?? 0; ?></p>
                    </div>
                    <div class="p-3 rounded-full" style="background-color: rgba(32, 55, 49, 0.1);">
                        <svg class="w-8 h-8" style="color: #203731;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                        </svg>
                    </div>
                </div>
            </div>
            
            <div class="bg-white rounded-2xl p-6 shadow-lg border-t-4" style="border-top-color: #FFB612;">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm font-medium text-gray-600">Total Classes (<?php echo $period_label; ?>)</p>
                        <p class="text-3xl font-bold mt-2" style="color: #FFB612;"><?php echo $stats['total_classes'] ?? 0; ?></p>
                    </div>
                    <div class="p-3 rounded-full" style="background-color: rgba(255, 182, 18, 0.1);">
                        <svg class="w-8 h-8" style="color: #FFB612;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"></path>
                        </svg>
                    </div>
                </div>
            </div>
        </div>

        <section class="lb-section" aria-label="Year class leaderboard">
            <div class="lb-intro">
                <div>
                    <p class="lb-kicker" data-en="<?php echo $leaderboard_year; ?> Season" data-zh="<?php echo $leaderboard_year; ?> 赛季"><?php echo $leaderboard_year; ?> Season</p>
                    <h2 class="lb-title" data-en="Class Leaderboard" data-zh="上课排行榜">Class Leaderboard</h2>
                </div>
                <p class="lb-note" data-en="Attended classes since January 1. Members marked both are on the kids board." data-zh="自1月1日起的出勤堂数。标记为 both 的会员计入儿童榜。">Attended classes since January 1. Members marked both are on the kids board.</p>
            </div>
            <div class="lb-grid">
                <?php
                $board_copy = [
                    'adults' => ['en' => 'Adults', 'zh' => '成人'],
                    'kids' => ['en' => 'Kids', 'zh' => '儿童'],
                ];
                foreach ($board_copy as $board_key => $copy):
                    $board = $leaderboards[$board_key];
                ?>
                <article class="lb-board">
                    <header class="lb-board-head">
                        <div>
                            <p class="lb-board-name" data-en="<?php echo $copy['en']; ?>" data-zh="<?php echo $copy['zh']; ?>"><?php echo $copy['en']; ?></p>
                            <p class="lb-board-meta" data-en="Top 10 this year" data-zh="今年前十">Top 10 this year</p>
                        </div>
                        <p class="lb-board-total">
                            <strong><?php echo number_format($board['classes']); ?></strong>
                            <span data-en="classes" data-zh="堂">classes</span>
                        </p>
                    </header>
                    <?php if (empty($board['rows'])): ?>
                        <p class="lb-empty" data-en="No attended classes yet this year." data-zh="今年还没有出勤记录。">No attended classes yet this year.</p>
                    <?php else: ?>
                        <?php foreach ($board['rows'] as $row):
                            $initials = attendance_initials($row['first_name'], $row['last_name']);
                            $photo = attendance_photo_src($row['profile_picture_url'] ?? '');
                            $belt = attendance_belt_swatch($row['belt_color'] ?? '');
                            $type = strtolower(trim((string) ($row['member_type'] ?? '')));
                            $chip = '';
                            if ($type === 'both') {
                                $chip = 'Both';
                            } elseif ($type === 'girls') {
                                $chip = 'Girls';
                            } elseif ($type === 'student') {
                                $chip = 'Student';
                            }
                            $rank = (int) $row['rank'];
                            $row_class = 'lb-row';
                            if ($rank === 1) {
                                $row_class .= ' is-first is-top';
                            } elseif ($rank <= 3) {
                                $row_class .= ' is-top';
                            }
                        ?>
                        <button type="button" class="<?php echo $row_class; ?>" data-member-id="<?php echo (int) $row['id']; ?>">
                            <span class="lb-rank"><?php echo $rank; ?></span>
                            <?php if ($photo !== ''): ?>
                                <img class="lb-avatar" src="<?php echo htmlspecialchars($photo); ?>" alt="" data-initials="<?php echo htmlspecialchars($initials); ?>">
                            <?php else: ?>
                                <span class="lb-avatar-fallback"><?php echo htmlspecialchars($initials); ?></span>
                            <?php endif; ?>
                            <span class="min-w-0">
                                <span class="lb-name"><?php echo htmlspecialchars(trim($row['first_name'] . ' ' . $row['last_name'])); ?></span>
                                <span class="lb-sub">
                                    <?php if ($belt !== ''): ?>
                                        <span class="lb-belt" style="background: <?php echo htmlspecialchars($belt); ?>"></span>
                                    <?php endif; ?>
                                    <?php if ($chip !== ''): ?>
                                        <span class="lb-chip"><?php echo htmlspecialchars($chip); ?></span>
                                    <?php endif; ?>
                                    <span class="lb-bar" aria-hidden="true"><span style="width: <?php echo (int) $row['bar']; ?>%"></span></span>
                                </span>
                            </span>
                            <span class="lb-score">
                                <strong><?php echo (int) $row['year_classes']; ?></strong>
                                <em data-en="classes" data-zh="堂">classes</em>
                            </span>
                        </button>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </article>
                <?php endforeach; ?>
            </div>
        </section>

        <!-- Filters and Search -->
        <div class="bg-white rounded-2xl p-6 shadow-lg mb-8">
            <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                <!-- Search -->
                <div class="md:col-span-2">
                    <label class="block text-sm font-semibold mb-2" style="color: #203731;">Search Members</label>
                    <input type="text" 
                           id="search-input" 
                           value="<?php echo htmlspecialchars($search); ?>"
                           placeholder="Name, email, or member ID..."
                           class="w-full px-4 py-3 border-2 rounded-xl focus:outline-none focus:ring-2 transition"
                           style="border-color: #e1e8e5; focus:ring-color: #FFB612;">
                </div>
                
                <!-- Period Filter -->
                <div>
                    <label class="block text-sm font-semibold mb-2" style="color: #203731;">Time Period</label>
                    <select id="period-select" 
                            class="w-full px-4 py-3 border-2 rounded-xl focus:outline-none focus:ring-2 transition"
                            style="border-color: #e1e8e5; focus:ring-color: #FFB612;">
                        <option value="week" <?php echo $period === 'week' ? 'selected' : ''; ?>>This Week</option>
                        <option value="month" <?php echo $period === 'month' ? 'selected' : ''; ?>>This Month</option>
                        <option value="year" <?php echo $period === 'year' ? 'selected' : ''; ?>>This Year</option>
                    </select>
                </div>
                
                <!-- Sort -->
                <div>
                    <label class="block text-sm font-semibold mb-2" style="color: #203731;">Sort By</label>
                    <select id="sort-select" 
                            class="w-full px-4 py-3 border-2 rounded-xl focus:outline-none focus:ring-2 transition"
                            style="border-color: #e1e8e5; focus:ring-color: #FFB612;">
                        <option value="attendance-desc" <?php echo $sort_by === 'attendance' && $sort_order === 'desc' ? 'selected' : ''; ?>>Most Classes ↓</option>
                        <option value="attendance-asc" <?php echo $sort_by === 'attendance' && $sort_order === 'asc' ? 'selected' : ''; ?>>Least Classes ↑</option>
                        <option value="name-asc" <?php echo $sort_by === 'name' && $sort_order === 'asc' ? 'selected' : ''; ?>>Name A-Z</option>
                        <option value="name-desc" <?php echo $sort_by === 'name' && $sort_order === 'desc' ? 'selected' : ''; ?>>Name Z-A</option>
                    </select>
                </div>
            </div>
        </div>

        <!-- Members Grid -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-6" id="members-grid">
            <?php foreach ($members as $member): ?>
                <div class="attendance-card" data-member-id="<?php echo $member['id']; ?>">
                    <div class="flex items-center space-x-4 mb-4">
                        <div class="relative">
                            <?php if (!empty($member['profile_picture_url'])): ?>
                                <img src="<?php echo '../' . htmlspecialchars($member['profile_picture_url']); ?>" 
                                     alt="<?php echo htmlspecialchars($member['first_name']); ?>"
                                     class="w-16 h-16 rounded-full object-cover border-4"
                                     style="border-color: #FFB612;">
                            <?php else: ?>
                                <div class="w-16 h-16 rounded-full flex items-center justify-center text-white font-bold text-xl border-4"
                                     style="background-color: #203731; border-color: #FFB612;">
                                    <?php echo strtoupper(substr($member['first_name'], 0, 1) . substr($member['last_name'], 0, 1)); ?>
                                </div>
                            <?php endif; ?>
                            <?php if ($member['belt_color']): ?>
                                <div class="absolute -bottom-1 -right-1 w-6 h-6 rounded-full border-2 border-white"
                                     style="background-color: <?php echo htmlspecialchars($member['belt_color']); ?>;"
                                     title="<?php echo htmlspecialchars($member['belt_color']); ?> Belt"></div>
                            <?php endif; ?>
                        </div>
                        <div class="flex-1 min-w-0">
                            <h3 class="font-bold text-lg truncate" style="color: #203731;">
                                <?php echo htmlspecialchars($member['first_name'] . ' ' . $member['last_name']); ?>
                            </h3>
                            <p class="text-sm text-gray-500 truncate"><?php echo htmlspecialchars($member['email']); ?></p>
                        </div>
                    </div>
                    
                    <div class="space-y-3">
                        <div class="flex items-center justify-between">
                            <span class="text-sm text-gray-600">This Week</span>
                            <span class="stat-badge font-bold" style="background-color: rgba(32, 55, 49, 0.1); color: #203731;">
                                <?php echo $member['week_classes'] ?? 0; ?>
                            </span>
                        </div>
                        <div class="flex items-center justify-between">
                            <span class="text-sm text-gray-600">This Month</span>
                            <span class="stat-badge font-bold" style="background-color: rgba(255, 182, 18, 0.1); color: #FFB612;">
                                <?php echo $member['month_classes'] ?? 0; ?>
                            </span>
                        </div>
                        <div class="flex items-center justify-between">
                            <span class="text-sm text-gray-600">This Year</span>
                            <span class="stat-badge font-bold" style="background-color: rgba(32, 55, 49, 0.1); color: #203731;">
                                <?php echo $member['year_classes'] ?? 0; ?>
                            </span>
                        </div>
                        <div class="flex items-center justify-between pt-2 border-t-2" style="border-color: #e1e8e5;">
                            <span class="text-sm font-semibold" style="color: #203731;"><?php echo $period_label; ?></span>
                            <span class="stat-badge font-bold text-lg" style="background-color: #FFB612; color: #203731;">
                                <?php echo $member['period_classes'] ?? 0; ?>
                            </span>
                        </div>
                    </div>
                    
                    <?php if ($member['membership_type']): ?>
                        <div class="mt-4 pt-4 border-t-2" style="border-color: #e1e8e5;">
                            <p class="text-xs text-gray-500">Membership</p>
                            <p class="text-sm font-semibold" style="color: #203731;"><?php echo htmlspecialchars($member['membership_type']); ?></p>
                            <?php if ($member['class_credits'] !== null): ?>
                                <p class="text-xs text-gray-500 mt-1">Credits: <?php echo $member['class_credits']; ?></p>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
        
        <?php if (empty($members)): ?>
            <div class="text-center py-16">
                <div class="text-6xl mb-4">📊</div>
                <h3 class="text-2xl font-bold mb-2" style="color: #203731;">No Members Found</h3>
                <p class="text-gray-600">Try adjusting your search or filters</p>
            </div>
        <?php endif; ?>
    </div>

    <!-- Member Detail Modal -->
    <div id="member-modal" class="modal-overlay">
        <div class="modal-content p-8">
            <button id="close-modal" class="absolute top-4 right-4 text-gray-400 hover:text-gray-600 transition">
                <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                </svg>
            </button>
            <div id="modal-content-inner">
                <!-- Content will be loaded via AJAX -->
                <div class="text-center py-12">
                    <div class="animate-spin rounded-full h-12 w-12 border-b-2 mx-auto" style="border-color: #203731;"></div>
                    <p class="mt-4 text-gray-600">Loading member details...</p>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Filter and search functionality
        let searchTimeout;
        const searchInput = document.getElementById('search-input');
        const periodSelect = document.getElementById('period-select');
        const sortSelect = document.getElementById('sort-select');
        
        function updateFilters() {
            const search = searchInput.value;
            const period = periodSelect.value;
            const [sortBy, sortOrder] = sortSelect.value.split('-');
            
            const params = new URLSearchParams();
            if (search) params.set('search', search);
            params.set('period', period);
            params.set('sort_by', sortBy);
            params.set('sort_order', sortOrder);
            
            window.location.href = 'attendance.php?' + params.toString();
        }
        
        searchInput.addEventListener('input', () => {
            clearTimeout(searchTimeout);
            searchTimeout = setTimeout(updateFilters, 500);
        });
        
        periodSelect.addEventListener('change', updateFilters);
        sortSelect.addEventListener('change', updateFilters);
        
        // Member card click handler
        document.querySelectorAll('.attendance-card, .lb-row').forEach(card => {
            card.addEventListener('click', function() {
                const memberId = this.dataset.memberId;
                openMemberModal(memberId);
            });
        });

        document.querySelectorAll('img.lb-avatar').forEach(img => {
            img.addEventListener('error', function () {
                const fallback = document.createElement('span');
                fallback.className = 'lb-avatar-fallback';
                fallback.textContent = this.dataset.initials || '';
                this.replaceWith(fallback);
            });
        });
        
        // Modal functionality
        const modal = document.getElementById('member-modal');
        const closeModal = document.getElementById('close-modal');
        
        function openMemberModal(memberId) {
            modal.classList.add('active');
            document.body.style.overflow = 'hidden';
            
            // Load member details via AJAX
            fetch(`attendance_api.php?action=get_member_details&member_id=${memberId}&period=<?php echo $period; ?>`)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        renderMemberDetails(data.member);
                    } else {
                        document.getElementById('modal-content-inner').innerHTML = 
                            `<div class="text-center py-12">
                                <p class="text-red-600">Error loading member details</p>
                            </div>`;
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    document.getElementById('modal-content-inner').innerHTML = 
                        `<div class="text-center py-12">
                            <p class="text-red-600">Error loading member details</p>
                        </div>`;
                });
        }
        
        function closeMemberModal() {
            modal.classList.remove('active');
            document.body.style.overflow = '';
        }
        
        closeModal.addEventListener('click', closeMemberModal);
        modal.addEventListener('click', function(e) {
            if (e.target === modal) {
                closeMemberModal();
            }
        });
        
        // Render member details in modal
        function renderMemberDetails(member) {
            const html = `
                <div class="mb-6">
                    <div class="flex items-center space-x-6 mb-6">
                        ${member.profile_picture_url ? 
                            `<img src="../${member.profile_picture_url}" alt="${member.first_name}" class="w-24 h-24 rounded-full object-cover border-4" style="border-color: #FFB612;">` :
                            `<div class="w-24 h-24 rounded-full flex items-center justify-center text-white font-bold text-3xl border-4" style="background-color: #203731; border-color: #FFB612;">
                                ${member.first_name.charAt(0)}${member.last_name.charAt(0)}
                            </div>`
                        }
                        <div>
                            <h2 class="text-3xl font-bold mb-2" style="color: #203731;">${member.first_name} ${member.last_name}</h2>
                            <p class="text-gray-600">${member.email}</p>
                            ${member.old_card ? `<p class="text-sm text-gray-500 mt-1">Member ID: ${member.old_card}</p>` : ''}
                        </div>
                    </div>
                    
                    <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-6">
                        <div class="bg-gray-50 rounded-xl p-4 text-center">
                            <p class="text-sm text-gray-600 mb-1">This Week</p>
                            <p class="text-2xl font-bold" style="color: #203731;">${member.week_classes || 0}</p>
                        </div>
                        <div class="bg-gray-50 rounded-xl p-4 text-center">
                            <p class="text-sm text-gray-600 mb-1">This Month</p>
                            <p class="text-2xl font-bold" style="color: #FFB612;">${member.month_classes || 0}</p>
                        </div>
                        <div class="bg-gray-50 rounded-xl p-4 text-center">
                            <p class="text-sm text-gray-600 mb-1">This Year</p>
                            <p class="text-2xl font-bold" style="color: #203731;">${member.year_classes || 0}</p>
                        </div>
                        <div class="bg-gray-50 rounded-xl p-4 text-center">
                            <p class="text-sm text-gray-600 mb-1"><?php echo $period_label; ?></p>
                            <p class="text-2xl font-bold" style="color: #FFB612;">${member.period_classes || 0}</p>
                        </div>
                    </div>
                    
                    ${member.membership_type ? `
                        <div class="bg-gray-50 rounded-xl p-4 mb-6">
                            <p class="text-sm text-gray-600 mb-2">Membership</p>
                            <p class="font-semibold text-lg" style="color: #203731;">${member.membership_type}</p>
                            ${member.end_date ? `<p class="text-sm text-gray-500 mt-1">Expires: ${member.end_date}</p>` : ''}
                            ${member.class_credits !== null ? `<p class="text-sm text-gray-500 mt-1">Credits Remaining: ${member.class_credits}</p>` : ''}
                        </div>
                    ` : ''}
                    
                    <div class="mb-4">
                        <h3 class="text-xl font-bold mb-4" style="color: #203731;">Recent Attendance</h3>
                        <div class="space-y-4 max-h-96 overflow-y-auto">
                            ${member.recent_attendance && member.recent_attendance.length > 0 ? 
                                member.recent_attendance.map(attendance => `
                                    <div class="attendance-timeline-item">
                                        <div class="flex items-center justify-between">
                                            <div>
                                                <p class="font-semibold" style="color: #203731;">${attendance.class_name}</p>
                                                <p class="text-sm text-gray-600">${attendance.booking_date} at ${attendance.start_time}</p>
                                            </div>
                                            <span class="px-3 py-1 rounded-full text-xs font-semibold" style="background-color: rgba(32, 55, 49, 0.1); color: #203731;">
                                                Attended
                                            </span>
                                        </div>
                                    </div>
                                `).join('') :
                                '<p class="text-gray-500 text-center py-8">No recent attendance records</p>'
                            }
                        </div>
                    </div>
                </div>
            `;
            
            document.getElementById('modal-content-inner').innerHTML = html;
        }
    </script>
<script src="admin_i18n.js"></script>
</body>
</html>
