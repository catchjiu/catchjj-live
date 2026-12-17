<?php
// Trial Members Management - Admin Interface
require_once "../db_config.php";
require_once "../includes/referral_helpers.php";
require_once "../includes/trial_member_helpers.php";
require_once "../includes/trial_siblings.php";
session_start();
require_once "admin_auth.php";
requireAdminAccess(["admin", "coach"]);

ensureTrialMemberReferralColumns($link);
ensureTrialMemberAdminViewedColumn($link);

// Get filters and search parameters
$search = $_GET["search"] ?? "";
$status_filter = $_GET["status_filter"] ?? "";
$member_type_filter = $_GET["member_type_filter"] ?? "";
$unviewed_filter = $_GET["unviewed_filter"] ?? "";

// Build SQL query with filters
$sql = "SELECT tm.*,
               COUNT(tb.id) as scheduled_classes,
               MAX(tb.booking_date) as next_class_date,
               (SELECT c2.name
                FROM trial_bookings tb2
                JOIN classes c2 ON tb2.class_id = c2.id
                WHERE tb2.trial_member_id = tm.id AND tb2.status = 'scheduled'
                ORDER BY tb2.booking_date ASC, tb2.id ASC
                LIMIT 1) AS next_class_name,
               (SELECT c2.start_time
                FROM trial_bookings tb2
                JOIN classes c2 ON tb2.class_id = c2.id
                WHERE tb2.trial_member_id = tm.id AND tb2.status = 'scheduled'
                ORDER BY tb2.booking_date ASC, tb2.id ASC
                LIMIT 1) AS next_class_time
        FROM trial_members tm
        LEFT JOIN trial_bookings tb ON tm.id = tb.trial_member_id AND tb.status = 'scheduled'
        WHERE 1=1";

$params = [];
$types = "";

if (!empty($search)) {
    $sql .= " AND (tm.first_name LIKE ? OR tm.last_name LIKE ? OR tm.email LIKE ? OR tm.phone_number LIKE ?)";
    $search_param = "%$search%";
    $params[] = $search_param;
    $params[] = $search_param;
    $params[] = $search_param;
    $params[] = $search_param;
    $types .= "ssss";
}

if (!empty($status_filter)) {
    $sql .= " AND tm.status = ?";
    $params[] = $status_filter;
    $types .= "s";
}

if (!empty($member_type_filter)) {
    $sql .= " AND tm.member_type = ?";
    $params[] = $member_type_filter;
    $types .= "s";
}

if ($unviewed_filter === "1") {
    $sql .= " AND tm.admin_viewed_at IS NULL";
}

$sql .= " GROUP BY tm.id ORDER BY (tm.admin_viewed_at IS NULL) DESC, tm.created_at DESC";

// Execute query
$stmt = mysqli_prepare($link, $sql);
if (!empty($params)) {
    mysqli_stmt_bind_param($stmt, $types, ...$params);
}
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$trial_members = mysqli_fetch_all($result, MYSQLI_ASSOC);
mysqli_stmt_close($stmt);

$siblingMap = trial_siblings_grouped_by_member(
    $link,
    array_map(static fn($row) => (int) ($row['id'] ?? 0), $trial_members)
);

// Get statistics
$stats_sql = "SELECT 
                COUNT(*) as total,
                SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending,
                SUM(CASE WHEN status = 'scheduled' THEN 1 ELSE 0 END) as scheduled,
                SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed,
                SUM(CASE WHEN status = 'cancelled' THEN 1 ELSE 0 END) as cancelled,
                SUM(CASE WHEN admin_viewed_at IS NULL THEN 1 ELSE 0 END) as unviewed
              FROM trial_members";
$stats_result = mysqli_query($link, $stats_sql);
$stats = mysqli_fetch_assoc($stats_result);

// Fetch classes for assignment dropdown
$classes_sql = "SELECT id, name, day_of_week, start_time, end_time, capacity, member_types 
                FROM classes 
                WHERE is_active = 1 
                ORDER BY FIELD(day_of_week, 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'), start_time";
$classes_result = mysqli_query($link, $classes_sql);
$classes = mysqli_fetch_all($classes_result, MYSQLI_ASSOC);

mysqli_close($link);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Trial Members — Catch Jiu Jitsu Admin</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:ital,opsz,wght@0,14..32,100..900;1,14..32,100..900&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        * { -webkit-font-smoothing: antialiased; box-sizing: border-box; }
        body { background: #08080a; font-family: 'Inter', system-ui, sans-serif; }

        .stat-card {
            background: #111115;
            border: 1px solid rgba(255,255,255,0.06);
            border-radius: 12px;
            padding: 18px 20px;
            transition: border-color 0.2s;
        }
        .stat-card:hover { border-color: rgba(255,255,255,0.1); }
        .stat-card.alert { border-color: rgba(249,115,22,0.45); background: rgba(249,115,22,0.04); }

        .panel-card {
            background: #111115;
            border: 1px solid rgba(255,255,255,0.06);
            border-radius: 12px;
        }

        .btn-primary {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            background: #7c3aed;
            color: #fff;
            font-size: 12px;
            font-weight: 600;
            padding: 8px 14px;
            border-radius: 7px;
            border: none;
            cursor: pointer;
            transition: background 0.12s;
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
            padding: 8px 14px;
            border-radius: 7px;
            text-decoration: none;
            border: 1px solid rgba(255,255,255,0.07);
            transition: background 0.12s, color 0.12s;
            cursor: pointer;
        }
        .btn-ghost:hover { background: rgba(255,255,255,0.1); color: #e2e8f0; }
        .btn-ghost.active { background: rgba(249,115,22,0.15); color: #fb923c; border-color: rgba(249,115,22,0.35); }

        .section-label {
            font-size: 10px;
            font-weight: 700;
            letter-spacing: 0.12em;
            text-transform: uppercase;
            color: #4b5563;
            margin-bottom: 10px;
        }

        .form-input {
            width: 100%;
            background: rgba(255,255,255,0.04);
            border: 1px solid rgba(255,255,255,0.08);
            border-radius: 8px;
            color: #e2e8f0;
            padding: 9px 12px;
            font-size: 13px;
        }
        .form-input:focus {
            outline: none;
            border-color: rgba(124,58,237,0.5);
            box-shadow: 0 0 0 2px rgba(124,58,237,0.15);
        }
        .form-input option { background: #111115; color: #e2e8f0; }

        .status-badge {
            font-size: 10px;
            font-weight: 700;
            padding: 3px 8px;
            border-radius: 999px;
            text-transform: uppercase;
            letter-spacing: 0.06em;
        }
        .status-pending { background: rgba(251,191,36,0.15); color: #fbbf24; }
        .status-scheduled { background: rgba(56,189,248,0.15); color: #38bdf8; }
        .status-completed { background: rgba(52,211,153,0.15); color: #34d399; }
        .status-cancelled { background: rgba(248,113,113,0.15); color: #f87171; }

        .new-badge {
            display: inline-flex;
            align-items: center;
            font-size: 9px;
            font-weight: 800;
            letter-spacing: 0.08em;
            text-transform: uppercase;
            color: #fb923c;
            background: rgba(249,115,22,0.15);
            border: 1px solid rgba(249,115,22,0.35);
            border-radius: 999px;
            padding: 2px 7px;
            margin-left: 8px;
        }

        tr.row-unviewed {
            background: rgba(249,115,22,0.06);
            box-shadow: inset 3px 0 0 #f97316;
        }
        tr.row-unviewed:hover { background: rgba(249,115,22,0.1); }

        .action-btn {
            width: 30px;
            height: 30px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border-radius: 7px;
            border: 1px solid rgba(255,255,255,0.08);
            background: rgba(255,255,255,0.04);
            color: #94a3b8;
            transition: all 0.12s;
        }
        .action-btn:hover { color: #e2e8f0; background: rgba(255,255,255,0.08); }
        .action-btn.view:hover { color: #fb923c; border-color: rgba(249,115,22,0.35); }
        .action-btn.edit:hover { color: #a78bfa; border-color: rgba(124,58,237,0.35); }
        .action-btn.assign:hover { color: #34d399; border-color: rgba(52,211,153,0.35); }
        .action-btn.delete:hover { color: #f87171; border-color: rgba(248,113,113,0.35); }

        .modal-overlay {
            background: rgba(0,0,0,0.75);
            backdrop-filter: blur(4px);
        }
        .modal-panel {
            background: #111115;
            border: 1px solid rgba(255,255,255,0.08);
            border-radius: 14px;
        }

        ::-webkit-scrollbar { width: 4px; height: 4px; }
        ::-webkit-scrollbar-track { background: transparent; }
        ::-webkit-scrollbar-thumb { background: rgba(255,255,255,0.08); border-radius: 2px; }
    </style>
</head>
<body class="text-slate-200 min-h-screen">

    <header class="sticky top-0 z-30 bg-[#08080a]/90 backdrop-blur-sm border-b border-white/[0.05] px-4 sm:px-6 h-[58px] flex items-center justify-between gap-4">
        <div class="flex items-center gap-3 min-w-0">
            <a href="admin_dashboard.php" class="text-slate-600 hover:text-slate-400 transition-colors flex-shrink-0" title="Back to Dashboard">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7"><path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5L3 12m0 0l7.5-7.5M3 12h18"/></svg>
            </a>
            <div class="min-w-0">
                <p class="text-white text-sm font-semibold leading-none" data-en="Trial Members" data-zh="试训会员">Trial Members</p>
                <p class="text-slate-700 text-[10px] font-medium mt-0.5 leading-none" data-en="Manage free trial requests" data-zh="管理免费试训申请">Manage free trial requests</p>
            </div>
            <?php if ((int)$stats['unviewed'] > 0): ?>
                <span class="hidden sm:inline-flex items-center gap-1.5 text-[10px] font-bold uppercase tracking-wide text-orange-400 bg-orange-500/10 border border-orange-500/30 rounded-full px-2.5 py-1">
                    <span class="w-1.5 h-1.5 rounded-full bg-orange-400 animate-pulse"></span>
                    <?php echo (int)$stats['unviewed']; ?> <span data-en="new" data-zh="新">new</span>
                </span>
            <?php endif; ?>
        </div>
        <div class="flex items-center gap-2 flex-shrink-0">
            <button onclick="CatchI18n.toggle()" class="btn-ghost i18n-toggle-btn">中文</button>
            <button onclick="openAddTrialModal()" class="btn-primary">
                <i class="fas fa-plus text-[10px]"></i>
                <span data-en="Add Trial Member" data-zh="添加试训会员">Add Trial Member</span>
            </button>
            <a href="../logout.php" class="btn-ghost" data-en="Logout" data-zh="退出登录">Logout</a>
        </div>
    </header>

    <div class="px-4 sm:px-6 py-6 sm:py-8 max-w-[1560px] mx-auto space-y-6">

        <?php if ((int)$stats['unviewed'] > 0): ?>
        <div class="stat-card alert flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <p class="text-orange-400 text-xs font-bold uppercase tracking-wide" data-en="Unviewed trial leads" data-zh="未查看的试训申请">Unviewed trial leads</p>
                <p class="text-white text-sm mt-1">
                    <span data-en="You have" data-zh="您有">You have</span>
                    <strong class="text-orange-400"><?php echo (int)$stats['unviewed']; ?></strong>
                    <span data-en="trial member(s) that haven't been reviewed yet. Click the eye icon to view details." data-zh="个试训会员尚未查看。点击眼睛图标查看详情。">trial member(s) that haven't been reviewed yet. Click the eye icon to view details.</span>
                </p>
            </div>
            <a href="?unviewed_filter=1" class="btn-ghost <?php echo $unviewed_filter === '1' ? 'active' : ''; ?>" data-en="Show unviewed only" data-zh="仅显示未查看">Show unviewed only</a>
        </div>
        <?php endif; ?>

        <div>
            <p class="section-label" data-en="Overview" data-zh="概览">Overview</p>
            <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-6 gap-3">
                <div class="stat-card">
                    <p class="text-[11px] font-semibold text-slate-600 uppercase tracking-wide" data-en="Total" data-zh="总计">Total</p>
                    <p class="text-3xl font-black text-white mt-2 leading-none"><?php echo (int)$stats['total']; ?></p>
                </div>
                <div class="stat-card <?php echo (int)$stats['unviewed'] > 0 ? 'alert' : ''; ?>">
                    <p class="text-[11px] font-semibold text-slate-600 uppercase tracking-wide" data-en="Unviewed" data-zh="未查看">Unviewed</p>
                    <p class="text-3xl font-black <?php echo (int)$stats['unviewed'] > 0 ? 'text-orange-400' : 'text-white'; ?> mt-2 leading-none"><?php echo (int)$stats['unviewed']; ?></p>
                </div>
                <div class="stat-card">
                    <p class="text-[11px] font-semibold text-slate-600 uppercase tracking-wide" data-en="Pending" data-zh="待处理">Pending</p>
                    <p class="text-3xl font-black text-white mt-2 leading-none"><?php echo (int)$stats['pending']; ?></p>
                </div>
                <div class="stat-card">
                    <p class="text-[11px] font-semibold text-slate-600 uppercase tracking-wide" data-en="Scheduled" data-zh="已排期">Scheduled</p>
                    <p class="text-3xl font-black text-white mt-2 leading-none"><?php echo (int)$stats['scheduled']; ?></p>
                </div>
                <div class="stat-card">
                    <p class="text-[11px] font-semibold text-slate-600 uppercase tracking-wide" data-en="Completed" data-zh="已完成">Completed</p>
                    <p class="text-3xl font-black text-white mt-2 leading-none"><?php echo (int)$stats['completed']; ?></p>
                </div>
                <div class="stat-card">
                    <p class="text-[11px] font-semibold text-slate-600 uppercase tracking-wide" data-en="Cancelled" data-zh="已取消">Cancelled</p>
                    <p class="text-3xl font-black text-white mt-2 leading-none"><?php echo (int)$stats['cancelled']; ?></p>
                </div>
            </div>
        </div>

        <div class="panel-card p-5">
            <form method="GET" class="grid grid-cols-1 md:grid-cols-5 gap-4">
                <div class="md:col-span-2">
                    <label class="block text-[11px] font-semibold text-slate-600 uppercase tracking-wide mb-2" data-en="Search" data-zh="搜索">Search</label>
                    <input type="text" name="search" value="<?php echo htmlspecialchars($search); ?>"
                           placeholder="Name, email, or phone..."
                           data-en-placeholder="Name, email, or phone..."
                           data-zh-placeholder="姓名、邮箱或电话..."
                           class="form-input">
                </div>
                <div>
                    <label class="block text-[11px] font-semibold text-slate-600 uppercase tracking-wide mb-2" data-en="Status" data-zh="状态">Status</label>
                    <select name="status_filter" class="form-input">
                        <option value="" data-en="All Statuses" data-zh="所有状态">All Statuses</option>
                        <option value="pending" <?php echo $status_filter === "pending" ? "selected" : ""; ?>>Pending</option>
                        <option value="scheduled" <?php echo $status_filter === "scheduled" ? "selected" : ""; ?>>Scheduled</option>
                        <option value="completed" <?php echo $status_filter === "completed" ? "selected" : ""; ?>>Completed</option>
                        <option value="cancelled" <?php echo $status_filter === "cancelled" ? "selected" : ""; ?>>Cancelled</option>
                    </select>
                </div>
                <div>
                    <label class="block text-[11px] font-semibold text-slate-600 uppercase tracking-wide mb-2" data-en="Type" data-zh="类型">Type</label>
                    <select name="member_type_filter" class="form-input">
                        <option value="" data-en="All Types" data-zh="所有类型">All Types</option>
                        <option value="adult" <?php echo $member_type_filter === "adult" ? "selected" : ""; ?>>Adult</option>
                        <option value="child" <?php echo $member_type_filter === "child" ? "selected" : ""; ?>>Child</option>
                        <option value="girls" <?php echo $member_type_filter === "girls" ? "selected" : ""; ?>>Girls</option>
                    </select>
                </div>
                <div class="flex items-end gap-2">
                    <input type="hidden" name="unviewed_filter" value="<?php echo htmlspecialchars($unviewed_filter); ?>">
                    <button type="submit" class="btn-primary w-full justify-center">
                        <i class="fas fa-search text-[10px]"></i>
                        <span data-en="Filter" data-zh="筛选">Filter</span>
                    </button>
                </div>
            </form>
            <?php if ($unviewed_filter === '1'): ?>
                <div class="mt-3">
                    <a href="trial_members.php" class="text-xs text-orange-400 hover:text-orange-300 font-medium" data-en="Clear unviewed filter →" data-zh="清除未查看筛选 →">Clear unviewed filter →</a>
                </div>
            <?php endif; ?>
        </div>

        <div class="panel-card overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full">
                    <thead>
                        <tr class="border-b border-white/[0.06]">
                            <th class="px-5 py-3 text-left text-[10px] font-bold text-slate-600 uppercase tracking-wider" data-en="Member" data-zh="会员">Member</th>
                            <th class="px-5 py-3 text-left text-[10px] font-bold text-slate-600 uppercase tracking-wider" data-en="Contact" data-zh="联系方式">Contact</th>
                            <th class="px-5 py-3 text-left text-[10px] font-bold text-slate-600 uppercase tracking-wider" data-en="Source" data-zh="来源">Source</th>
                            <th class="px-5 py-3 text-left text-[10px] font-bold text-slate-600 uppercase tracking-wider" data-en="Type" data-zh="类型">Type</th>
                            <th class="px-5 py-3 text-left text-[10px] font-bold text-slate-600 uppercase tracking-wider" data-en="Status" data-zh="状态">Status</th>
                            <th class="px-5 py-3 text-left text-[10px] font-bold text-slate-600 uppercase tracking-wider" data-en="Next Class" data-zh="下次课程">Next Class</th>
                            <th class="px-5 py-3 text-left text-[10px] font-bold text-slate-600 uppercase tracking-wider" data-en="Created" data-zh="创建时间">Created</th>
                            <th class="px-5 py-3 text-left text-[10px] font-bold text-slate-600 uppercase tracking-wider" data-en="Actions" data-zh="操作">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-white/[0.04]">
                        <?php foreach ($trial_members as $member):
                            $is_unviewed = isTrialMemberUnviewed($member);
                        ?>
                            <tr id="row-<?php echo (int)$member['id']; ?>" class="<?php echo $is_unviewed ? 'row-unviewed' : ''; ?> hover:bg-white/[0.02] transition-colors">
                                <td class="px-5 py-4 whitespace-nowrap">
                                    <div class="flex items-center">
                                        <div>
                                            <div class="text-sm <?php echo $is_unviewed ? 'font-bold text-white' : 'font-medium text-slate-200'; ?>">
                                                <?php echo htmlspecialchars($member['first_name'] . ' ' . $member['last_name']); ?>
                                            </div>
                                            <?php if ($member['age']): ?>
                                                <div class="text-xs text-slate-600 mt-0.5">Age: <?php echo (int)$member['age']; ?></div>
                                            <?php endif; ?>
                                            <?php
                                            $rowSiblings = $siblingMap[(int)$member['id']] ?? [];
                                            if ($rowSiblings):
                                                $sibBits = [];
                                                foreach ($rowSiblings as $sib) {
                                                    $sibBits[] = trim((string) ($sib['name'] ?? '')) . ' (' . (int) ($sib['age'] ?? 0) . ')';
                                                }
                                            ?>
                                                <div class="text-xs text-violet-400 mt-0.5">Siblings: <?php echo htmlspecialchars(implode(', ', $sibBits)); ?></div>
                                            <?php endif; ?>
                                        </div>
                                        <?php if ($is_unviewed): ?>
                                            <span class="new-badge" data-en="New" data-zh="新">New</span>
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <td class="px-5 py-4 whitespace-nowrap">
                                    <div class="text-sm text-slate-300"><?php echo htmlspecialchars($member['email']); ?></div>
                                    <div class="text-xs text-slate-600 mt-0.5"><?php echo htmlspecialchars($member['phone_number']); ?></div>
                                </td>
                                <td class="px-5 py-4 whitespace-nowrap">
                                    <div class="text-sm text-slate-300"><?php echo htmlspecialchars(ucfirst($member['source'] ?? 'website')); ?></div>
                                    <?php if (!empty($member['referrer_name'])): ?>
                                        <div class="text-xs text-violet-400 mt-0.5">Referred by <?php echo htmlspecialchars($member['referrer_name']); ?></div>
                                    <?php endif; ?>
                                </td>
                                <td class="px-5 py-4 whitespace-nowrap">
                                    <span class="text-sm text-slate-300"><?php echo ucfirst($member['member_type']); ?></span>
                                </td>
                                <td class="px-5 py-4 whitespace-nowrap">
                                    <span class="status-badge status-<?php echo $member['status']; ?>">
                                        <?php echo ucfirst($member['status']); ?>
                                    </span>
                                </td>
                                <td class="px-5 py-4 whitespace-nowrap text-sm text-slate-300">
                                    <?php if ($member['next_class_date'] && $member['next_class_name']): ?>
                                        <div><?php echo htmlspecialchars($member['next_class_name']); ?></div>
                                        <div class="text-xs text-slate-600 mt-0.5">
                                            <?php echo date('M j, Y', strtotime($member['next_class_date'])); ?> at
                                            <?php echo date('H:i', strtotime($member['next_class_time'])); ?>
                                        </div>
                                    <?php else: ?>
                                        <span class="text-slate-600" data-en="No classes scheduled" data-zh="未排课">No classes scheduled</span>
                                    <?php endif; ?>
                                </td>
                                <td class="px-5 py-4 whitespace-nowrap text-xs text-slate-600">
                                    <?php echo date('M j, Y', strtotime($member['created_at'])); ?>
                                </td>
                                <td class="px-5 py-4 whitespace-nowrap">
                                    <div class="flex gap-1.5">
                                        <button onclick="viewTrialMember(<?php echo (int)$member['id']; ?>)" class="action-btn view" title="View">
                                            <i class="fas fa-eye text-xs"></i>
                                        </button>
                                        <button onclick="editTrialMember(<?php echo (int)$member['id']; ?>)" class="action-btn edit" title="Edit">
                                            <i class="fas fa-edit text-xs"></i>
                                        </button>
                                        <button onclick="assignToClass(<?php echo (int)$member['id']; ?>, '<?php echo htmlspecialchars($member['first_name'] . ' ' . $member['last_name'], ENT_QUOTES); ?>', '<?php echo htmlspecialchars($member['member_type'], ENT_QUOTES); ?>')" class="action-btn assign" title="Assign to class">
                                            <i class="fas fa-calendar-plus text-xs"></i>
                                        </button>
                                        <button onclick="deleteTrialMember(<?php echo (int)$member['id']; ?>)" class="action-btn delete" title="Delete">
                                            <i class="fas fa-trash text-xs"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <?php if (empty($trial_members)): ?>
            <div class="text-center py-16 panel-card">
                <div class="w-16 h-16 bg-white/[0.04] rounded-full flex items-center justify-center mx-auto mb-4">
                    <i class="fas fa-users text-2xl text-slate-600"></i>
                </div>
                <h3 class="text-lg font-semibold text-white mb-2" data-en="No trial members found" data-zh="未找到试训会员">No trial members found</h3>
                <p class="text-slate-600 text-sm" data-en="Try adjusting your search criteria or add a new trial member" data-zh="请调整搜索条件或添加新的试训会员">Try adjusting your search criteria or add a new trial member</p>
            </div>
        <?php endif; ?>
    </div>

    <!-- View Trial Member Modal -->
    <div id="viewTrialModal" class="fixed inset-0 modal-overlay overflow-y-auto h-full w-full hidden z-50">
        <div class="relative top-16 mx-auto p-5 w-full max-w-lg">
            <div class="modal-panel p-6">
                <div class="flex items-center justify-between mb-5">
                    <h3 class="text-lg font-semibold text-white" data-en="Trial Member Details" data-zh="试训会员详情">Trial Member Details</h3>
                    <button onclick="closeViewTrialModal()" class="text-slate-600 hover:text-slate-400">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
                <div id="viewTrialContent" class="space-y-4 text-sm"></div>
                <div class="flex justify-end gap-2 mt-6 pt-4 border-t border-white/[0.06]">
                    <button type="button" onclick="closeViewTrialModal()" class="btn-ghost" data-en="Close" data-zh="关闭">Close</button>
                    <button type="button" id="viewEditBtn" class="btn-primary" data-en="Edit" data-zh="编辑">Edit</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Add/Edit Trial Member Modal -->
    <div id="trialMemberModal" class="fixed inset-0 modal-overlay overflow-y-auto h-full w-full hidden z-50">
        <div class="relative top-16 mx-auto p-5 w-full max-w-lg">
            <div class="modal-panel p-6">
                <div class="flex items-center justify-between mb-5">
                    <h3 class="text-lg font-semibold text-white" id="modalTitle" data-en="Add Trial Member" data-zh="添加试训会员">Add Trial Member</h3>
                    <button onclick="closeTrialMemberModal()" class="text-slate-600 hover:text-slate-400">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
                <form id="trialMemberForm">
                    <input type="hidden" id="trialMemberId" name="trial_member_id">
                    <input type="hidden" id="formAction" name="action" value="create">

                    <div class="grid grid-cols-2 gap-4 mb-4">
                        <div>
                            <label class="block text-[11px] font-semibold text-slate-600 uppercase tracking-wide mb-2">First Name *</label>
                            <input type="text" id="firstName" name="first_name" required class="form-input">
                        </div>
                        <div>
                            <label class="block text-[11px] font-semibold text-slate-600 uppercase tracking-wide mb-2">Last Name *</label>
                            <input type="text" id="lastName" name="last_name" required class="form-input">
                        </div>
                    </div>

                    <div class="mb-4">
                        <label class="block text-[11px] font-semibold text-slate-600 uppercase tracking-wide mb-2">Email *</label>
                        <input type="email" id="email" name="email" required class="form-input">
                    </div>

                    <div class="grid grid-cols-2 gap-4 mb-4">
                        <div>
                            <label class="block text-[11px] font-semibold text-slate-600 uppercase tracking-wide mb-2">Phone *</label>
                            <input type="tel" id="phone" name="phone_number" required class="form-input">
                        </div>
                        <div>
                            <label class="block text-[11px] font-semibold text-slate-600 uppercase tracking-wide mb-2">Age</label>
                            <input type="number" id="age" name="age" min="1" max="100" class="form-input">
                        </div>
                    </div>

                    <div class="mb-4">
                        <label class="block text-[11px] font-semibold text-slate-600 uppercase tracking-wide mb-2">Line ID</label>
                        <input type="text" id="lineId" name="line_id" class="form-input">
                    </div>

                    <div class="grid grid-cols-2 gap-4 mb-4">
                        <div>
                            <label class="block text-[11px] font-semibold text-slate-600 uppercase tracking-wide mb-2">Member Type</label>
                            <select id="memberType" name="member_type" class="form-input">
                                <option value="adult">Adult</option>
                                <option value="child">Child</option>
                                <option value="girls">Girls</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-[11px] font-semibold text-slate-600 uppercase tracking-wide mb-2">Status</label>
                            <select id="status" name="status" class="form-input">
                                <option value="pending">Pending</option>
                                <option value="scheduled">Scheduled</option>
                                <option value="completed">Completed</option>
                                <option value="cancelled">Cancelled</option>
                            </select>
                        </div>
                    </div>

                    <div class="mb-4">
                        <label class="block text-[11px] font-semibold text-slate-600 uppercase tracking-wide mb-2">Notes</label>
                        <textarea id="notes" name="notes" rows="3" class="form-input"></textarea>
                    </div>

                    <div class="flex justify-end gap-2">
                        <button type="button" onclick="closeTrialMemberModal()" class="btn-ghost" data-en="Cancel" data-zh="取消">Cancel</button>
                        <button type="submit" class="btn-primary" data-en="Save" data-zh="保存">Save</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Assign to Class Modal -->
    <div id="assignClassModal" class="fixed inset-0 modal-overlay overflow-y-auto h-full w-full hidden z-50">
        <div class="relative top-16 mx-auto p-5 w-full max-w-lg">
            <div class="modal-panel p-6">
                <div class="flex items-center justify-between mb-5">
                    <h3 class="text-lg font-semibold text-white" data-en="Assign to Class" data-zh="分配课程">Assign to Class</h3>
                    <button onclick="closeAssignClassModal()" class="text-slate-600 hover:text-slate-400">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
                <form id="assignClassForm">
                    <input type="hidden" id="assignTrialMemberId" name="trial_member_id">

                    <div class="mb-4">
                        <label class="block text-[11px] font-semibold text-slate-600 uppercase tracking-wide mb-2" data-en="Member" data-zh="会员">Member</label>
                        <p class="text-base font-semibold text-white" id="assignMemberName"></p>
                    </div>

                    <div class="mb-4">
                        <label class="block text-[11px] font-semibold text-slate-600 uppercase tracking-wide mb-2">Class *</label>
                        <select id="classId" name="class_id" required class="form-input">
                            <option value="">Select a class...</option>
                            <?php foreach ($classes as $class): ?>
                                <option value="<?php echo $class['id']; ?>"
                                        data-member-types="<?php echo htmlspecialchars($class['member_types'] ?? '[]'); ?>">
                                    <?php echo htmlspecialchars($class['name']); ?> -
                                    <?php echo $class['day_of_week']; ?>
                                    <?php echo date('H:i', strtotime($class['start_time'])); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="mb-4">
                        <label class="block text-[11px] font-semibold text-slate-600 uppercase tracking-wide mb-2">Date *</label>
                        <input type="date" id="bookingDate" name="booking_date" required
                               min="<?php echo date('Y-m-d'); ?>"
                               class="form-input">
                    </div>

                    <div class="mb-4">
                        <label class="block text-[11px] font-semibold text-slate-600 uppercase tracking-wide mb-2">Notes</label>
                        <textarea id="assignNotes" name="notes" rows="2" class="form-input"></textarea>
                    </div>

                    <div class="flex justify-end gap-2">
                        <button type="button" onclick="closeAssignClassModal()" class="btn-ghost" data-en="Cancel" data-zh="取消">Cancel</button>
                        <button type="submit" class="btn-primary" style="background:#059669" data-en="Assign to Class" data-zh="分配课程">Assign to Class</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        let currentViewMemberId = null;

        function fetchTrialMember(id) {
            const formData = new FormData();
            formData.append('action', 'get');
            formData.append('trial_member_id', id);
            return fetch('trial_members_handler.php', { method: 'POST', body: formData })
                .then(response => response.json());
        }

        function markTrialMemberViewed(id) {
            const formData = new FormData();
            formData.append('action', 'mark_viewed');
            formData.append('trial_member_id', id);
            return fetch('trial_members_handler.php', { method: 'POST', body: formData })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        updateRowViewedState(id);
                    }
                    return data;
                });
        }

        function updateRowViewedState(id) {
            const row = document.getElementById('row-' + id);
            if (!row) return;
            row.classList.remove('row-unviewed');
            const badge = row.querySelector('.new-badge');
            if (badge) badge.remove();
            const nameEl = row.querySelector('td:first-child .text-sm');
            if (nameEl) {
                nameEl.classList.remove('font-bold', 'text-white');
                nameEl.classList.add('font-medium', 'text-slate-200');
            }
        }

        function populateTrialForm(member) {
            document.getElementById('firstName').value = member.first_name || '';
            document.getElementById('lastName').value = member.last_name || '';
            document.getElementById('email').value = member.email || '';
            document.getElementById('phone').value = member.phone_number || '';
            document.getElementById('age').value = member.age || '';
            document.getElementById('lineId').value = member.line_id || '';
            document.getElementById('memberType').value = member.member_type || 'adult';
            document.getElementById('status').value = member.status || 'pending';
            document.getElementById('notes').value = member.notes || '';
        }

        function renderViewContent(member) {
            const nextClass = member.next_class_name
                ? `${member.next_class_name} — ${member.next_class_date} at ${member.next_class_time}`
                : 'No classes scheduled';

            let referralHtml = '';
            if (member.referrer_name) {
                referralHtml = `<div class="text-violet-400 text-xs mt-1">Referred by ${escapeHtml(member.referrer_name)}</div>`;
            }

            return `
                <div class="grid grid-cols-2 gap-4">
                    <div><p class="text-[10px] uppercase tracking-wide text-slate-600 mb-1">Name</p><p class="text-white font-semibold">${escapeHtml(member.first_name + ' ' + member.last_name)}</p></div>
                    <div><p class="text-[10px] uppercase tracking-wide text-slate-600 mb-1">Age</p><p class="text-slate-300">${member.age || '—'}</p></div>
                    <div><p class="text-[10px] uppercase tracking-wide text-slate-600 mb-1">Email</p><p class="text-slate-300">${escapeHtml(member.email)}</p></div>
                    <div><p class="text-[10px] uppercase tracking-wide text-slate-600 mb-1">Phone</p><p class="text-slate-300">${escapeHtml(member.phone_number)}</p></div>
                    <div><p class="text-[10px] uppercase tracking-wide text-slate-600 mb-1">Line ID</p><p class="text-slate-300">${escapeHtml(member.line_id || '—')}</p></div>
                    <div><p class="text-[10px] uppercase tracking-wide text-slate-600 mb-1">City</p><p class="text-slate-300">${escapeHtml(member.address || '—')}</p></div>
                    <div><p class="text-[10px] uppercase tracking-wide text-slate-600 mb-1">Type</p><p class="text-slate-300">${escapeHtml((member.member_type || '').charAt(0).toUpperCase() + (member.member_type || '').slice(1))}</p></div>
                    <div><p class="text-[10px] uppercase tracking-wide text-slate-600 mb-1">Source</p><p class="text-slate-300">${escapeHtml((member.source || 'website').charAt(0).toUpperCase() + (member.source || 'website').slice(1))}${referralHtml}</p></div>
                    <div><p class="text-[10px] uppercase tracking-wide text-slate-600 mb-1">Status</p><p class="text-slate-300">${escapeHtml((member.status || '').charAt(0).toUpperCase() + (member.status || '').slice(1))}</p></div>
                    <div class="col-span-2"><p class="text-[10px] uppercase tracking-wide text-slate-600 mb-1">Next Class</p><p class="text-slate-300">${escapeHtml(nextClass)}</p></div>
                    <div class="col-span-2"><p class="text-[10px] uppercase tracking-wide text-slate-600 mb-1">Siblings</p><p class="text-slate-300">${siblingViewHtml(member)}</p></div>
                    <div class="col-span-2"><p class="text-[10px] uppercase tracking-wide text-slate-600 mb-1">Notes</p><p class="text-slate-300 whitespace-pre-wrap">${escapeHtml(member.notes || '—')}</p></div>
                    <div><p class="text-[10px] uppercase tracking-wide text-slate-600 mb-1">Created</p><p class="text-slate-300">${escapeHtml(member.created_at || '—')}</p></div>
                </div>
            `;
        }

        function siblingViewHtml(member) {
            const list = Array.isArray(member.siblings) ? member.siblings : [];
            if (!list.length) return '—';
            return list.map(s => {
                const n = escapeHtml(s.name || '');
                const age = s.age ? ` (${escapeHtml(String(s.age))})` : '';
                return n + age;
            }).join(', ');
        }

        function escapeHtml(str) {
            return String(str)
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;');
        }

        function openAddTrialModal() {
            document.getElementById('modalTitle').textContent = 'Add Trial Member';
            document.getElementById('formAction').value = 'create';
            document.getElementById('trialMemberId').value = '';
            document.getElementById('trialMemberForm').reset();
            document.getElementById('trialMemberModal').classList.remove('hidden');
        }

        function closeTrialMemberModal() {
            document.getElementById('trialMemberModal').classList.add('hidden');
        }

        function closeViewTrialModal() {
            document.getElementById('viewTrialModal').classList.add('hidden');
            currentViewMemberId = null;
        }

        function closeAssignClassModal() {
            document.getElementById('assignClassModal').classList.add('hidden');
        }

        function viewTrialMember(id) {
            fetchTrialMember(id).then(data => {
                if (!data.success) {
                    showNotification(data.message || 'Failed to load member', 'error');
                    return;
                }
                currentViewMemberId = id;
                document.getElementById('viewTrialContent').innerHTML = renderViewContent(data.member);
                document.getElementById('viewEditBtn').onclick = () => {
                    closeViewTrialModal();
                    editTrialMember(id, data.member);
                };
                document.getElementById('viewTrialModal').classList.remove('hidden');
                markTrialMemberViewed(id);
            }).catch(() => showNotification('An error occurred', 'error'));
        }

        function editTrialMember(id, cachedMember = null) {
            const openEdit = (member) => {
                document.getElementById('modalTitle').textContent = 'Edit Trial Member';
                document.getElementById('formAction').value = 'update';
                document.getElementById('trialMemberId').value = id;
                populateTrialForm(member);
                document.getElementById('trialMemberModal').classList.remove('hidden');
                markTrialMemberViewed(id);
            };

            if (cachedMember) {
                openEdit(cachedMember);
                return;
            }

            fetchTrialMember(id).then(data => {
                if (!data.success) {
                    showNotification(data.message || 'Failed to load member', 'error');
                    return;
                }
                openEdit(data.member);
            }).catch(() => showNotification('An error occurred', 'error'));
        }
        
        function assignToClass(memberId, memberName, memberType) {
            document.getElementById('assignTrialMemberId').value = memberId;
            document.getElementById('assignMemberName').textContent = memberName;
            
            // Filter classes based on member type
            const classSelect = document.getElementById('classId');
            const options = classSelect.querySelectorAll('option');
            
            options.forEach(option => {
                if (option.value === '') return; // Skip the placeholder option
                
                const memberTypes = JSON.parse(option.dataset.memberTypes || '[]');
                const isCompatible = memberTypes.length === 0 || memberTypes.includes(memberType);
                
                option.style.display = isCompatible ? 'block' : 'none';
            });
            
            document.getElementById('assignClassModal').classList.remove('hidden');
        }
        
        function deleteTrialMember(id) {
            if (confirm('Are you sure you want to delete this trial member?')) {
                // Handle deletion
                const formData = new FormData();
                formData.append('action', 'delete');
                formData.append('trial_member_id', id);
                
                fetch('trial_members_handler.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        showNotification('Trial member deleted successfully', 'success');
                        setTimeout(() => location.reload(), 1000);
                    } else {
                        showNotification(data.message || 'Failed to delete trial member', 'error');
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    showNotification('An error occurred', 'error');
                });
            }
        }
        
        // Form submissions
        document.getElementById('trialMemberForm').addEventListener('submit', function(e) {
            e.preventDefault();
            
            const formData = new FormData(this);
            
            fetch('trial_members_handler.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showNotification('Trial member saved successfully', 'success');
                    closeTrialMemberModal();
                    setTimeout(() => location.reload(), 1000);
                } else {
                    showNotification(data.message || 'Failed to save trial member', 'error');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showNotification('An error occurred', 'error');
            });
        });
        
        document.getElementById('assignClassForm').addEventListener('submit', function(e) {
            e.preventDefault();
            
            const form = this;
            const postAssign = (override) => {
                const formData = new FormData(form);
                formData.append('action', 'assign_class');
                if (override) formData.append('override', '1');
                return fetch('trial_members_handler.php', {
                    method: 'POST',
                    body: formData
                }).then(response => response.json());
            };

            postAssign(false)
            .then(data => {
                if (data.needs_override && confirm((data.message || 'This class already has 2 scheduled trials.') + '\nAdd another trial anyway?')) {
                    return postAssign(true);
                }
                return data;
            })
            .then(data => {
                if (!data) return;
                if (data.success) {
                    showNotification('Trial member assigned to class successfully', 'success');
                    closeAssignClassModal();
                    setTimeout(() => location.reload(), 1000);
                } else if (!data.needs_override) {
                    showNotification(data.message || 'Failed to assign to class', 'error');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showNotification('An error occurred', 'error');
            });
        });
        
        // Notification system
        function showNotification(message, type = 'info') {
            const existingNotifications = document.querySelectorAll('.notification');
            existingNotifications.forEach(notification => notification.remove());
            
            const notification = document.createElement('div');
            notification.className = `notification fixed top-4 right-4 z-50 px-6 py-4 rounded-lg shadow-lg transition-all duration-300 transform translate-x-full`;
            
            const bgColor = type === 'success' ? 'bg-green-500' : 
                           type === 'error' ? 'bg-red-500' : 'bg-blue-500';
            const icon = type === 'success' ? 'fa-check-circle' : 
                        type === 'error' ? 'fa-exclamation-circle' : 'fa-info-circle';
            
            notification.innerHTML = `
                <div class="flex items-center text-white">
                    <i class="fas ${icon} mr-3"></i>
                    <span class="font-medium">${message}</span>
                    <button onclick="this.parentElement.parentElement.remove()" class="ml-4 text-white hover:text-gray-200">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
            `;
            
            notification.classList.add(bgColor);
            document.body.appendChild(notification);
            
            setTimeout(() => {
                notification.classList.remove('translate-x-full');
            }, 100);
            
            setTimeout(() => {
                notification.classList.add('translate-x-full');
                setTimeout(() => notification.remove(), 300);
            }, 5000);
        }
        
        // Close modals when clicking outside
        window.onclick = function(event) {
            const trialModal = document.getElementById("trialMemberModal");
            const assignModal = document.getElementById("assignClassModal");
            const viewModal = document.getElementById("viewTrialModal");

            if (event.target === trialModal) closeTrialMemberModal();
            if (event.target === assignModal) closeAssignClassModal();
            if (event.target === viewModal) closeViewTrialModal();
        }
    </script>
<script src="admin_i18n.js"></script>
</body>
</html>

