<?php
// Payment Management - Redesigned for Simplicity & Effectiveness
require_once "../db_config.php";
session_start();
require_once "admin_auth.php";
require_once "../includes/payment_notification_helpers.php";
require_once "../includes/kids_billing_helpers.php";
requireAdminAccess(["admin"]);

// Get search and filter parameters
$search = $_GET["search"] ?? "";
$member_type_filter = $_GET["member_type"] ?? "";
$payment_status_filter = $_GET["payment_status"] ?? "";
$plan_filter = $_GET["plan_filter"] ?? "";
$include_competitors = $_GET["include_competitors"] ?? "0";
$new_signs_filter = $_GET["new_signs"] ?? "0";
$user_id_filter = isset($_GET["user_id"]) ? (int)$_GET["user_id"] : 0;

if ($user_id_filter > 0) {
    markPaymentSubmissionsViewedForUser($link, $user_id_filter);
}

ensureKidsBillingPlans($link);
$kids_sibling_user_ids = array_map('intval', array_keys(kidsBillingSiblingUserIds($link)));

// Fetch all available plans for filtering
$plans_sql = "SELECT DISTINCT mp.plan_name, mp.category, mp.price, mp.duration_days, mp.class_pass 
               FROM membership_plans mp 
               ORDER BY mp.category, mp.price";
$plans_result = mysqli_query($link, $plans_sql);
$available_plans = [];
while ($plan = mysqli_fetch_assoc($plans_result)) {
    $available_plans[] = $plan;
}

// Build SQL query with filters - Ultra-simple approach
$sql = "SELECT 
            u.id, 
            u.first_name, 
            u.last_name, 
            u.email, 
            u.phone_number, 
            u.member_type, 
            u.role, 
            u.belt_color, 
            u.old_card, 
            u.profile_picture_url,
            m.membership_type, 
            m.end_date, 
            COALESCE(m.payment_status, 'pending') as payment_status, 
            m.payment_amount, 
            m.last_payment_date,
            m.payment_due_date,
            m.class_credits,
            m.id as membership_id,
            mp.category as plan_category,
            mp.price as plan_price,
            mp.duration_days as plan_duration,
            m.is_frozen,
            m.freeze_start_date,
            m.freeze_end_date,
            m.freeze_reason,
            u.account_status
        FROM users u 
        LEFT JOIN active_memberships m ON u.id = m.user_id" . ($user_id_filter > 0 ? "" : " AND m.end_date >= CURDATE()") . "
        LEFT JOIN membership_plans mp ON m.membership_type = mp.plan_name
        WHERE 1=1";
        
        // When opening a specific member, skip role filters so they always appear
        if ($user_id_filter > 0) {
            $sql .= " AND u.id = ?";
        } elseif ($include_competitors === "1") {
            $sql .= " AND u.role IN ('member', 'tainan', 'coach', 'competitor')";
        } else {
            $sql .= " AND u.role IN ('member', 'tainan', 'coach')";
        }

$params = [];
$types = "";

if ($user_id_filter > 0) {
    $params[] = $user_id_filter;
    $types .= "i";
}

if (!empty($search)) {
    $sql .= " AND (u.first_name LIKE ? OR u.last_name LIKE ? OR u.email LIKE ?)";
    $search_param = "%$search%";
    $params[] = $search_param;
    $params[] = $search_param;
    $params[] = $search_param;
    $types .= "sss";
}

if (!empty($member_type_filter)) {
    $sql .= " AND u.member_type = ?";
    $params[] = $member_type_filter;
    $types .= "s";
}

if (!empty($payment_status_filter)) {
    if ($payment_status_filter === 'pending') {
        // Include users with pending status OR no membership (which defaults to pending)
        $sql .= " AND (m.payment_status = ? OR m.payment_status IS NULL)";
        $params[] = $payment_status_filter;
        $types .= "s";
    } else {
        $sql .= " AND m.payment_status = ?";
        $params[] = $payment_status_filter;
        $types .= "s";
    }
}

if (!empty($plan_filter)) {
    $sql .= " AND mp.plan_name = ?";
    $params[] = $plan_filter;
    $types .= "s";
}

if ($new_signs_filter === "1") {
    $sql .= " AND u.created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)";
}

$sql .= " GROUP BY u.id ORDER BY u.last_name, u.first_name";

// Temporarily disable strict mode for this query
mysqli_query($link, "SET sql_mode = ''");

// Execute query
$stmt = mysqli_prepare($link, $sql);
if (!empty($params)) {
    mysqli_stmt_bind_param($stmt, $types, ...$params);
}
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$users = mysqli_fetch_all($result, MYSQLI_ASSOC);
mysqli_stmt_close($stmt);

// Calculate summary statistics
$total_members = count($users);
$paid_count = 0;
$pending_count = 0;
$overdue_count = 0;
$total_revenue = 0;

foreach ($users as $user) {
    if ($user["payment_status"] === "paid") {
        $paid_count++;
        $total_revenue += $user["payment_amount"] ?? 0;
    } elseif ($user["payment_status"] === "pending") {
        $pending_count++;
    } elseif ($user["payment_status"] === "overdue") {
        $overdue_count++;
    }
}

$focus_user = ($user_id_filter > 0 && count($users) === 1) ? $users[0] : null;

mysqli_close($link);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payments — Catch JJ Admin</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        *, *::before, *::after { box-sizing: border-box; }
        body { font-family: 'Inter', sans-serif; background: #08080a; color: #e2e8f0; min-height: 100vh; }
        ::-webkit-scrollbar { width: 6px; height: 6px; }
        ::-webkit-scrollbar-track { background: #111115; }
        ::-webkit-scrollbar-thumb { background: #2d2d3a; border-radius: 3px; }
        .top-nav { background: rgba(8,8,10,0.92); backdrop-filter: blur(12px); border-bottom: 1px solid rgba(255,255,255,0.06); }
        .dark-card { background: #111115; border: 1px solid rgba(255,255,255,0.06); border-radius: 14px; }
        .dark-input { background:#0e0e12; border:1px solid rgba(255,255,255,0.10); color:#e2e8f0; border-radius:8px; padding:8px 12px; font-size:13px; outline:none; transition:border-color .15s; width:100%; }
        .dark-input:focus { border-color:#7c3aed; }
        .dark-input::placeholder { color:#4b5563; }
        select.dark-input option { background:#111115; }
        .btn-primary { background:#7c3aed; color:#fff; border:none; border-radius:8px; padding:8px 18px; font-size:13px; font-weight:600; cursor:pointer; transition:background .15s; }
        .btn-primary:hover { background:#6d28d9; }
        .btn-ghost { background:rgba(255,255,255,0.06); color:#94a3b8; border:1px solid rgba(255,255,255,0.08); border-radius:8px; padding:8px 18px; font-size:13px; font-weight:600; cursor:pointer; transition:all .15s; }
        .btn-ghost:hover { background:rgba(255,255,255,0.10); color:#e2e8f0; }
        .btn-danger { background:rgba(239,68,68,0.12); color:#f87171; border:1px solid rgba(239,68,68,0.2); border-radius:8px; padding:6px 12px; font-size:12px; font-weight:600; cursor:pointer; }
        .btn-sm { padding:5px 12px; font-size:12px; border-radius:6px; }
        .btn-emerald { background:rgba(16,185,129,0.12); color:#34d399; border:1px solid rgba(16,185,129,0.2); border-radius:8px; padding:6px 12px; font-size:12px; font-weight:600; cursor:pointer; }
        .btn-amber  { background:rgba(245,158,11,0.12); color:#fbbf24; border:1px solid rgba(245,158,11,0.2); border-radius:8px; padding:6px 12px; font-size:12px; font-weight:600; cursor:pointer; }
        .chip { display:inline-flex; align-items:center; gap:6px; padding:6px 14px; border-radius:8px; font-size:13px; font-weight:600; cursor:pointer; border:1px solid rgba(255,255,255,0.08); background:rgba(255,255,255,0.04); color:#94a3b8; transition:all .18s; white-space:nowrap; }
        .chip.active { background:#7c3aed; color:#fff; border-color:#7c3aed; }
        .badge { display:inline-flex; align-items:center; padding:3px 8px; border-radius:6px; font-size:11px; font-weight:700; white-space:nowrap; }
        .badge-paid    { background:rgba(16,185,129,0.15); color:#34d399; }
        .badge-pending { background:rgba(245,158,11,0.15); color:#fbbf24; }
        .badge-overdue { background:rgba(239,68,68,0.15); color:#f87171; }
        .badge-none    { background:rgba(107,114,128,0.15); color:#9ca3af; }
        .badge-adult   { background:rgba(59,130,246,0.15); color:#60a5fa; }
        .badge-child   { background:rgba(245,158,11,0.15); color:#fbbf24; }
        .badge-girls   { background:rgba(236,72,153,0.15); color:#f472b6; }
        .modal-overlay { position:fixed; inset:0; background:rgba(0,0,0,0.80); backdrop-filter:blur(4px); z-index:50; display:flex; align-items:center; justify-content:center; padding:16px; }
        .modal-box { background:#111115; border:1px solid rgba(255,255,255,0.08); border-radius:16px; width:100%; max-width:480px; max-height:90vh; display:flex; flex-direction:column; overflow:hidden; }
        .modal-header { display:flex; align-items:center; justify-content:space-between; padding:20px 24px; border-bottom:1px solid rgba(255,255,255,0.06); }
        .modal-body { padding:24px; overflow-y:auto; }
        .modal-label { display:block; font-size:12px; font-weight:600; color:#6b7280; margin-bottom:6px; text-transform:uppercase; letter-spacing:.04em; }
        .modal-close { background:none; border:none; color:#6b7280; font-size:20px; cursor:pointer; line-height:1; padding:4px; }
        .modal-close:hover { color:#e2e8f0; }
        #notifContainer { position:fixed; top:16px; right:16px; z-index:9999; display:flex; flex-direction:column; gap:8px; }
        .notif { display:flex; align-items:center; gap:10px; padding:12px 18px; border-radius:10px; font-size:13px; font-weight:600; box-shadow:0 8px 32px rgba(0,0,0,.5); transform:translateX(120%); transition:transform .25s cubic-bezier(.34,1.56,.64,1); min-width:260px; }
        .notif.show { transform:translateX(0); }
        .notif-success { background:#052e16; border:1px solid #166534; color:#4ade80; }
        .notif-error   { background:#1f0a0a; border:1px solid #7f1d1d; color:#f87171; }
        .stat-card { background:#111115; border:1px solid rgba(255,255,255,0.06); border-radius:12px; padding:16px 20px; }
        tr:hover td { background: rgba(255,255,255,0.02); }
        th { background: #0c0c10; }
    </style>
</head>
<body class="min-h-screen">

<div id="notifContainer"></div>

<!-- TOP NAV -->
<nav class="top-nav sticky top-0 z-40 flex items-center justify-between px-4 sm:px-6 py-3">
    <div class="flex items-center gap-3">
        <a href="admin_dashboard.php" class="flex items-center gap-2 text-slate-400 hover:text-white transition-colors text-sm font-medium">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
            <span class="hidden sm:inline" data-en="Dashboard" data-zh="仪表盘">Dashboard</span>
        </a>
        <span class="text-slate-700">/</span>
        <span class="text-white font-semibold text-sm" data-en="Payments" data-zh="付款">Payments</span>
    </div>
    <div class="flex items-center gap-2">
        <button onclick="CatchI18n.toggle()" class="i18n-toggle-btn btn-ghost btn-sm">中文</button>
        <a href="manage_members.php" class="btn-ghost btn-sm flex items-center gap-2">
            <i class="fas fa-users"></i> <span class="hidden sm:inline" data-en="Members" data-zh="会员">Members</span>
        </a>
        <a href="../logout.php" class="btn-danger btn-sm flex items-center gap-2">
            <i class="fas fa-sign-out-alt"></i> <span class="hidden sm:inline" data-en="Logout" data-zh="退出登录">Logout</span>
        </a>
    </div>
</nav>

<main class="max-w-screen-2xl mx-auto px-3 sm:px-6 py-5 sm:py-8 space-y-4 sm:space-y-6">

    <!-- Stats bar -->
    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
        <div class="stat-card">
            <p class="text-[11px] text-slate-600 font-medium" data-en="Total Shown" data-zh="显示总数">Total Shown</p>
            <p class="text-2xl font-bold text-white mt-1"><?php echo $total_members; ?></p>
        </div>
        <div class="stat-card">
            <p class="text-[11px] text-emerald-600 font-medium" data-en="Paid" data-zh="已付">Paid</p>
            <p class="text-2xl font-bold text-emerald-400 mt-1"><?php echo $paid_count; ?></p>
        </div>
        <div class="stat-card">
            <p class="text-[11px] text-amber-600 font-medium" data-en="Pending" data-zh="待处理">Pending</p>
            <p class="text-2xl font-bold text-amber-400 mt-1"><?php echo $pending_count; ?></p>
        </div>
        <div class="stat-card">
            <p class="text-[11px] text-red-500 font-medium" data-en="Overdue" data-zh="逾期">Overdue</p>
            <p class="text-2xl font-bold text-red-400 mt-1"><?php echo $overdue_count; ?></p>
        </div>
    </div>

    <!-- Filters -->
    <div class="dark-card p-4 sm:p-5 space-y-3">
        <form method="GET">
            <!-- Row 1: Search + dropdowns + apply/clear -->
            <div class="flex flex-wrap gap-2 sm:gap-3 mb-3">
                <div class="relative flex-1 min-w-[160px]">
                    <i class="fas fa-search absolute left-3 top-1/2 -translate-y-1/2 text-slate-500 text-sm"></i>
                    <input type="text" name="search" value="<?php echo htmlspecialchars($search); ?>"
                           placeholder="Search name or email…" class="dark-input pl-9">
                </div>
                <select name="payment_status" class="dark-input" style="width:auto;min-width:130px;flex-shrink:0;">
                    <option value="">All Statuses</option>
                    <option value="paid"    <?php echo $payment_status_filter==="paid"    ? "selected":""; ?>>Paid</option>
                    <option value="pending" <?php echo $payment_status_filter==="pending" ? "selected":""; ?>>Pending</option>
                    <option value="overdue" <?php echo $payment_status_filter==="overdue" ? "selected":""; ?>>Overdue</option>
                </select>
                <div class="flex gap-2 flex-shrink-0">
                    <button type="submit" class="btn-primary flex items-center gap-1.5">
                        <i class="fas fa-filter"></i> <span class="hidden sm:inline">Apply</span>
                    </button>
                    <a href="payment_management.php" class="btn-ghost flex items-center gap-1.5">
                        <i class="fas fa-times"></i> <span class="hidden sm:inline">Clear</span>
                    </a>
                </div>
            </div>
            <!-- Plan filter — full width on mobile, inline on desktop -->
            <div class="mb-3">
                <select name="plan_filter" class="dark-input sm:max-w-[220px]">
                    <option value="">All Plans</option>
                    <?php foreach ($available_plans as $plan): ?>
                        <option value="<?php echo htmlspecialchars($plan['plan_name']); ?>" <?php echo $plan_filter===$plan['plan_name']?"selected":""; ?>>
                            <?php echo htmlspecialchars($plan['plan_name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <!-- Row 2: Member type chips -->
            <div class="flex flex-wrap items-center gap-1.5 sm:gap-2">
                <?php
                $type_chips = [
                    ''       => 'All',
                    'adult'  => 'Adults',
                    'child'  => 'Children',
                    'girls'  => 'Girls',
                ];
                foreach ($type_chips as $val => $label):
                ?>
                <button type="submit" name="member_type" value="<?php echo $val; ?>"
                        class="chip <?php echo $member_type_filter===$val ? 'active' : ''; ?>" style="padding:5px 11px;font-size:12px;">
                    <?php echo $label; ?>
                </button>
                <?php endforeach; ?>
                <button type="submit" name="new_signs" value="<?php echo $new_signs_filter==='1'?'0':'1'; ?>"
                        class="chip <?php echo $new_signs_filter==='1'?'active':''; ?>" style="padding:5px 11px;font-size:12px;">
                    <i class="fas fa-user-plus"></i> New (7d)
                </button>
                <!-- Freeze controls -->
                <div class="ml-auto flex gap-1.5 sm:gap-2">
                    <button type="button" onclick="openBulkFreezeModal()" class="btn-amber btn-sm flex items-center gap-1">
                        <i class="fas fa-snowflake"></i> <span class="hidden sm:inline">Bulk</span> Freeze
                    </button>
                    <button type="button" onclick="openIndividualFreezeModal()" class="btn-ghost btn-sm hidden sm:flex items-center gap-1.5">
                        <i class="fas fa-user-clock"></i> Freeze Member
                    </button>
                </div>
            </div>
        </form>
    </div>

    <!-- Sort / count bar -->
    <?php if (!empty($users)): ?>
    <div class="flex items-center justify-between gap-3 px-1">
        <p class="text-[12px] text-slate-600"><?php echo count($users); ?> member(s)</p>
        <button id="sort-expiry-btn" class="btn-ghost btn-sm flex items-center gap-2" onclick="toggleExpirySort()">
            <svg id="sort-expiry-icon" style="width:14px;height:14px;flex-shrink:0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M3 7h18M6 12h12M9 17h6"/>
            </svg>
            <span id="sort-expiry-label">Sort: Expiry</span>
        </button>
    </div>
    <?php endif; ?>

    <!-- Member list -->
    <div class="dark-card overflow-hidden">
        <?php if (empty($users)): ?>
        <div class="py-20 text-center">
            <i class="fas fa-search text-4xl text-slate-700 mb-4"></i>
            <p class="text-slate-500">No members found. Try adjusting your filters.</p>
        </div>
        <?php else: ?>

        <!-- ── Mobile cards (sm and below) ── -->
        <div id="mobile-card-list" class="sm:hidden divide-y divide-white/[0.06]">
        <?php foreach ($users as $user):
            $is_frozen   = !empty($user['is_frozen']);
            $pstatus     = $user["payment_status"] ?? "none";
            $badge_map   = ['paid'=>'badge-paid','pending'=>'badge-pending','overdue'=>'badge-overdue'];
            $pbadge      = $badge_map[$pstatus] ?? 'badge-none';
            $mtype       = strtolower($user['member_type'] ?? '');
            $tbadge      = ['adult'=>'badge-adult','child'=>'badge-child','girls'=>'badge-girls'][$mtype] ?? 'badge-none';
            $avatar      = !empty($user['profile_picture_url'])
                ? '../' . htmlspecialchars($user['profile_picture_url'])
                : 'https://ui-avatars.com/api/?name=' . urlencode($user['first_name'].' '.$user['last_name']) . '&background=7c3aed&color=fff&size=64';
            $is_class_pass = stripos($user['membership_type'] ?? '', 'Class') !== false;
            $exp_ts      = !empty($user['end_date']) ? strtotime($user['end_date']) : null;
            $days_left   = $exp_ts ? (int)ceil(($exp_ts - time()) / 86400) : null;
            $exp_cls     = $days_left === null ? 'text-slate-600' : ($days_left < 0 ? 'text-red-400' : ($days_left <= 30 ? 'text-amber-400' : 'text-slate-500'));
            $fname       = htmlspecialchars($user['first_name'].' '.$user['last_name']);
            $mid         = $user['membership_id'] ?? '';
        ?>
            <div class="p-4 mobile-member-card" data-expiry="<?php echo $exp_ts ?? 0; ?>" data-user-id="<?php echo (int)$user['id']; ?>">
                <div class="flex items-start gap-3">
                    <img src="<?php echo $avatar; ?>" class="w-10 h-10 rounded-full object-cover flex-shrink-0"
                         onerror="this.src='https://ui-avatars.com/api/?name=<?php echo urlencode($user['first_name'].' '.$user['last_name']); ?>&background=7c3aed&color=fff&size=64'">
                    <div class="flex-1 min-w-0">
                        <div class="flex items-center gap-2 flex-wrap">
                            <p class="font-semibold text-white text-sm leading-tight"><?php echo $fname; ?></p>
                            <?php if ($is_frozen): ?>
                            <span class="badge bg-amber-500/10 text-amber-400 border border-amber-500/20"><i class="fas fa-snowflake mr-1 text-[9px]"></i>Frozen</span>
                            <?php endif; ?>
                        </div>
                        <div class="flex items-center gap-1.5 mt-1.5 flex-wrap">
                            <span class="badge <?php echo $tbadge; ?>"><?php echo ucfirst($mtype ?: 'N/A'); ?></span>
                            <span class="badge <?php echo $pbadge; ?>"><?php echo ucfirst($pstatus); ?></span>
                            <?php if ($user['payment_amount']): ?>
                            <span class="text-xs text-slate-500 font-mono">$<?php echo number_format($user['payment_amount'],0); ?></span>
                            <?php endif; ?>
                        </div>
                        <div class="flex items-center gap-3 mt-1 text-xs flex-wrap">
                            <?php if ($user['membership_type']): ?>
                            <span class="text-slate-500 truncate max-w-[160px]"><?php echo htmlspecialchars($user['membership_type']); ?></span>
                            <?php endif; ?>
                            <?php if ($exp_ts): ?>
                            <span class="<?php echo $exp_cls; ?> flex-shrink-0">Exp <?php echo date("M j, Y", $exp_ts); ?></span>
                            <?php endif; ?>
                            <?php if ($is_class_pass && $user['class_credits'] !== null): ?>
                            <span class="text-violet-400 font-semibold flex-shrink-0"><?php echo $user['class_credits']; ?> credits</span>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <div class="flex gap-1.5 mt-3 flex-wrap">
                    <?php if ($pstatus === 'pending'): ?>
                    <button onclick="confirmPaymentReceived(<?php echo $user['id']; ?>,'<?php echo $fname; ?>','<?php echo $mid; ?>')"
                            class="btn-emerald btn-sm"><i class="fas fa-check mr-1"></i>Confirm</button>
                    <?php endif; ?>
                    <button onclick="openPaymentModal(<?php echo $user['id']; ?>,'<?php echo $fname; ?>','<?php echo $mid; ?>')"
                            class="btn-primary btn-sm">Payment</button>
                    <button onclick="openMembershipModal(<?php echo $user['id']; ?>,'<?php echo $fname; ?>')"
                            class="btn-ghost btn-sm">Plan</button>
                    <?php if ($is_class_pass): ?>
                    <button onclick="openClassCreditsModal(<?php echo $user['id']; ?>,'<?php echo $fname; ?>',<?php echo $user['class_credits']??0; ?>,'<?php echo htmlspecialchars($user['membership_type']); ?>','<?php echo $mid; ?>')"
                            class="btn-ghost btn-sm"><i class="fas fa-ticket-alt mr-1"></i>Credits</button>
                    <?php endif; ?>
                    <?php if ($is_frozen): ?>
                    <button onclick="unfreezeMembership(<?php echo $user['id']; ?>)"
                            class="btn-amber btn-sm"><i class="fas fa-play mr-1"></i>Unfreeze</button>
                    <?php else: ?>
                    <button onclick="openIndividualFreezeModal(<?php echo $user['id']; ?>,'<?php echo $fname; ?>')"
                            class="btn-ghost btn-sm"><i class="fas fa-snowflake mr-1"></i>Freeze</button>
                    <?php endif; ?>
                    <button onclick="viewMembershipHistory(<?php echo $user['id']; ?>,'<?php echo $fname; ?>')"
                            class="btn-ghost btn-sm"><i class="fas fa-history"></i></button>
                </div>
            </div>
        <?php endforeach; ?>
        </div>

        <!-- ── Desktop table (hidden on mobile) ── -->
        <div class="hidden sm:block overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="text-left text-[11px] text-slate-600 uppercase tracking-wider">
                        <th class="px-5 py-3 font-semibold">Member</th>
                        <th class="px-5 py-3 font-semibold">Type</th>
                        <th class="px-5 py-3 font-semibold">Plan</th>
                        <th class="px-5 py-3 font-semibold">Status</th>
                        <th class="px-5 py-3 font-semibold">Amount</th>
                        <th class="px-5 py-3 font-semibold">Expires</th>
                        <th class="px-5 py-3 font-semibold">Credits</th>
                        <th class="px-5 py-3 font-semibold">Actions</th>
                    </tr>
                </thead>
                <tbody id="desktop-table-body" class="divide-y divide-white/5">
                <?php foreach ($users as $user):
                    $is_frozen  = !empty($user['is_frozen']);
                    $freeze_info = $is_frozen ? date("M j, Y", strtotime($user["freeze_end_date"] ?? "")) : "";
                    $pstatus = $user["payment_status"] ?? "none";
                    $badge_map = ['paid'=>'badge-paid','pending'=>'badge-pending','overdue'=>'badge-overdue'];
                    $pbadge = $badge_map[$pstatus] ?? 'badge-none';
                    $mtype  = strtolower($user['member_type'] ?? '');
                    $tbadge = ['adult'=>'badge-adult','child'=>'badge-child','girls'=>'badge-girls'][$mtype] ?? 'badge-none';
                    $avatar = !empty($user['profile_picture_url'])
                        ? '../' . htmlspecialchars($user['profile_picture_url'])
                        : 'https://ui-avatars.com/api/?name=' . urlencode($user['first_name'].' '.$user['last_name']) . '&background=7c3aed&color=fff&size=64';
                    $is_class_pass = stripos($user['membership_type'] ?? '', 'Class') !== false;
                    $row_exp_ts = !empty($user['end_date']) ? strtotime($user['end_date']) : 0;
                ?>
                <tr data-expiry="<?php echo $row_exp_ts; ?>" data-user-id="<?php echo (int)$user['id']; ?>">
                    <td class="px-5 py-3.5">
                        <div class="flex items-center gap-3">
                            <img src="<?php echo $avatar; ?>" class="w-8 h-8 rounded-full object-cover flex-shrink-0"
                                 onerror="this.src='https://ui-avatars.com/api/?name=<?php echo urlencode($user['first_name'].' '.$user['last_name']); ?>&background=7c3aed&color=fff&size=64'">
                            <div class="min-w-0">
                                <p class="font-semibold text-white truncate"><?php echo htmlspecialchars($user['first_name'].' '.$user['last_name']); ?></p>
                                <p class="text-[11px] text-slate-600 truncate"><?php echo htmlspecialchars($user['email']); ?></p>
                            </div>
                            <?php if ($is_frozen): ?>
                            <span class="badge bg-amber-500/10 text-amber-400 border border-amber-500/20 flex-shrink-0">
                                <i class="fas fa-snowflake mr-1"></i>Frozen
                            </span>
                            <?php endif; ?>
                        </div>
                    </td>
                    <td class="px-5 py-3.5">
                        <span class="badge <?php echo $tbadge; ?>"><?php echo ucfirst($mtype ?: 'N/A'); ?></span>
                    </td>
                    <td class="px-5 py-3.5 text-slate-300 text-xs max-w-[160px] truncate">
                        <?php echo htmlspecialchars($user['membership_type'] ?? '—'); ?>
                    </td>
                    <td class="px-5 py-3.5">
                        <span class="badge <?php echo $pbadge; ?>"><?php echo ucfirst($pstatus); ?></span>
                    </td>
                    <td class="px-5 py-3.5 text-slate-300 font-mono text-xs">
                        <?php echo $user['payment_amount'] ? '$'.number_format($user['payment_amount'],0) : '—'; ?>
                    </td>
                    <td class="px-5 py-3.5 text-slate-400 text-xs">
                        <?php if (!empty($user['end_date'])):
                            $exp_ts = strtotime($user['end_date']);
                            $days   = (int)ceil(($exp_ts - time()) / 86400);
                            $exp_cls = $days < 0 ? 'text-red-400' : ($days <= 30 ? 'text-amber-400' : 'text-slate-400');
                        ?>
                        <span class="<?php echo $exp_cls; ?>"><?php echo date("M j, Y", $exp_ts); ?></span>
                        <?php else: ?>—<?php endif; ?>
                    </td>
                    <td class="px-5 py-3.5 text-slate-400 text-xs">
                        <?php if ($is_class_pass): ?>
                        <span class="font-bold text-violet-300"><?php echo $user['class_credits'] ?? 0; ?></span>
                        <button onclick="openClassCreditsModal(<?php echo $user['id']; ?>,'<?php echo htmlspecialchars($user['first_name'].' '.$user['last_name']); ?>',<?php echo $user['class_credits']??0; ?>,'<?php echo htmlspecialchars($user['membership_type']); ?>','<?php echo $user['membership_id']??''; ?>')"
                                class="ml-1 text-violet-500 hover:text-violet-300 text-[11px]"><i class="fas fa-edit"></i></button>
                        <?php else: ?>—<?php endif; ?>
                    </td>
                    <td class="px-5 py-3.5">
                        <div class="flex flex-wrap gap-1.5">
                            <?php if ($pstatus === 'pending'): ?>
                            <button onclick="confirmPaymentReceived(<?php echo $user['id']; ?>,'<?php echo htmlspecialchars($user['first_name'].' '.$user['last_name']); ?>','<?php echo $user['membership_id']??''; ?>')"
                                    class="btn-emerald btn-sm"><i class="fas fa-check mr-1"></i>Confirm</button>
                            <?php endif; ?>
                            <button onclick="openPaymentModal(<?php echo $user['id']; ?>,'<?php echo htmlspecialchars($user['first_name'].' '.$user['last_name']); ?>','<?php echo $user['membership_id']??''; ?>')"
                                    class="btn-primary btn-sm">Payment</button>
                            <button onclick="openMembershipModal(<?php echo $user['id']; ?>,'<?php echo htmlspecialchars($user['first_name'].' '.$user['last_name']); ?>')"
                                    class="btn-ghost btn-sm">Plan</button>
                            <?php if ($is_frozen): ?>
                            <button onclick="unfreezeMembership(<?php echo $user['id']; ?>)"
                                    class="btn-amber btn-sm"><i class="fas fa-play mr-1"></i>Unfreeze</button>
                            <?php else: ?>
                            <button onclick="openIndividualFreezeModal(<?php echo $user['id']; ?>,'<?php echo htmlspecialchars($user['first_name'].' '.$user['last_name']); ?>')"
                                    class="btn-ghost btn-sm"><i class="fas fa-snowflake mr-1"></i>Freeze</button>
                            <?php endif; ?>
                            <button onclick="viewMembershipHistory(<?php echo $user['id']; ?>,'<?php echo htmlspecialchars($user['first_name'].' '.$user['last_name']); ?>')"
                                    class="btn-ghost btn-sm"><i class="fas fa-history"></i></button>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>

</main>

<!-- ── MODALS ── -->

<!-- Payment Modal -->
<div id="paymentModal" class="modal-overlay hidden">
    <div class="modal-box">
        <div class="modal-header">
            <h3 class="text-base font-bold text-white" id="modalTitle">Update Payment</h3>
            <button onclick="closePaymentModal()" class="modal-close">&times;</button>
        </div>
        <div class="modal-body space-y-4">
            <form id="paymentForm">
                <input type="hidden" id="userId" name="user_id">
                <input type="hidden" id="membershipId" name="membership_id">
                <div><label class="modal-label">Payment Status</label>
                    <select id="paymentStatus" name="payment_status" class="dark-input">
                        <option value="pending">Pending</option>
                        <option value="paid">Paid</option>
                        <option value="overdue">Overdue</option>
                    </select></div>
                <div class="mt-4"><label class="modal-label">Payment Amount</label>
                    <input type="number" id="paymentAmount" name="payment_amount" step="0.01" class="dark-input"></div>
                <div class="mt-4"><label class="modal-label">Payment Date</label>
                    <input type="date" id="paymentDate" name="payment_date" value="<?php echo date('Y-m-d'); ?>" class="dark-input"></div>
                <div class="mt-6 flex justify-end gap-3">
                    <button type="button" onclick="closePaymentModal()" class="btn-ghost">Cancel</button>
                    <button type="submit" class="btn-primary">Update</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Membership Modal -->
<div id="membershipModal" class="modal-overlay hidden">
    <div class="modal-box">
        <div class="modal-header">
            <h3 class="text-base font-bold text-white" id="membershipModalTitle">Manage Membership</h3>
            <button onclick="closeMembershipModal()" class="modal-close">&times;</button>
        </div>
        <div class="modal-body space-y-4">
            <form id="membershipForm">
                <input type="hidden" id="membershipUserId" name="user_id">
                <div><label class="modal-label">Membership Type</label>
                    <select id="membershipType" name="membership_type" class="dark-input" required>
                        <option value="">Select a plan…</option>
                        <?php foreach ($available_plans as $plan): ?>
                        <?php
                        $list_price = (float) $plan['price'];
                        $sibling_price = kidsBillingPlanPayableAmount($plan['plan_name'], $list_price, true);
                        $option_label = $plan['plan_name'] . ' — $' . number_format($list_price, 0);
                        $plan_note = kidsBillingPlanNote($plan['plan_name'], $plan['duration_days'] ?? 30);
                        if ($plan_note !== '') {
                            $option_label .= ' · ' . $plan_note;
                        }
                        if ($sibling_price < $list_price) {
                            $option_label .= ' · sibling $' . number_format($sibling_price, 0);
                        }
                        $option_label .= ' (' . ucfirst($plan['category']) . ')';
                        ?>
                        <option value="<?php echo htmlspecialchars($plan['plan_name']); ?>"
                                data-category="<?php echo htmlspecialchars($plan['category']); ?>"
                                data-price="<?php echo $list_price; ?>"
                                data-sibling-price="<?php echo $sibling_price; ?>"
                                data-duration="<?php echo (int)($plan['duration_days']??30); ?>">
                            <?php echo htmlspecialchars($option_label); ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                    <p id="membershipSiblingNote" class="hidden text-[11px] text-emerald-300 mt-1"></p></div>
                <div class="mt-4"><label class="modal-label">Start Date</label>
                    <input type="date" id="membershipStartDate" name="start_date" value="<?php echo date('Y-m-d'); ?>" class="dark-input" required></div>
                <div class="mt-4"><label class="modal-label">End Date</label>
                    <input type="date" id="membershipEndDate" name="end_date" class="dark-input" required></div>
                <div class="mt-4"><label class="modal-label">Payment Due Date</label>
                    <input type="date" id="membershipPaymentDueDate" name="payment_due_date" class="dark-input" required>
                    <p class="text-[11px] text-slate-600 mt-1">Defaults to end date; editable.</p></div>
                <div class="mt-4"><label class="modal-label">Payment Amount</label>
                    <input type="number" id="membershipPaymentAmount" name="payment_amount" step="0.01" class="dark-input" required></div>
                <div class="mt-6 flex justify-end gap-3">
                    <button type="button" onclick="closeMembershipModal()" class="btn-ghost">Cancel</button>
                    <button type="submit" class="btn-primary">Update</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Class Credits Modal -->
<div id="classCreditsModal" class="modal-overlay hidden">
    <div class="modal-box">
        <div class="modal-header">
            <h3 class="text-base font-bold text-white" id="classCreditsModalTitle">Update Class Credits</h3>
            <button onclick="closeClassCreditsModal()" class="modal-close">&times;</button>
        </div>
        <div class="modal-body space-y-4">
            <form id="classCreditsForm">
                <input type="hidden" id="classCreditsUserId" name="user_id">
                <input type="hidden" id="classCreditsMembershipId" name="membership_id">
                <p class="text-white font-semibold" id="classCreditsMemberName"></p>
                <p class="text-violet-400 text-sm" id="classCreditsMembershipType"></p>
                <p class="text-3xl font-black text-white" id="classCreditsCurrent"></p>
                <div class="mt-2"><label class="modal-label">New Credit Count</label>
                    <input type="number" id="classCreditsNew" name="class_credits" min="0" max="100" class="dark-input" required></div>
                <div class="mt-4"><label class="modal-label">Reason</label>
                    <select id="classCreditsReason" name="update_reason" class="dark-input" required>
                        <option value="">Select…</option>
                        <option value="class_attended">Class Attended</option>
                        <option value="class_cancelled">Class Cancelled</option>
                        <option value="admin_adjustment">Admin Adjustment</option>
                        <option value="refund">Refund</option>
                        <option value="other">Other</option>
                    </select></div>
                <div class="mt-4"><label class="modal-label">Notes (optional)</label>
                    <textarea id="classCreditsNotes" name="notes" rows="2" class="dark-input" placeholder="Additional notes…"></textarea></div>
                <div class="mt-6 flex justify-end gap-3">
                    <button type="button" onclick="closeClassCreditsModal()" class="btn-ghost">Cancel</button>
                    <button type="submit" class="btn-primary">Update Credits</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Bulk Freeze Modal -->
<div id="bulkFreezeModal" class="modal-overlay hidden">
    <div class="modal-box">
        <div class="modal-header">
            <h3 class="text-base font-bold text-white">Bulk Freeze Memberships</h3>
            <button onclick="closeBulkFreezeModal()" class="modal-close">&times;</button>
        </div>
        <div class="modal-body space-y-4">
            <form id="bulkFreezeForm">
                <div><label class="modal-label">Freeze Type</label>
                    <select id="bulkFreezeType" name="freeze_type" class="dark-input" required>
                        <option value="">Select…</option>
                        <option value="bulk_kids">Kids Only</option>
                        <option value="bulk_adults">Adults Only</option>
                        <option value="bulk_girls">Girls Only</option>
                        <option value="bulk_all">All Members</option>
                    </select></div>
                <div class="mt-4"><label class="modal-label">Duration (Days)</label>
                    <input type="number" id="bulkFreezeDays" name="freeze_days" min="1" max="365" class="dark-input" required>
                    <p class="text-[11px] text-slate-600 mt-1">Expiry dates will be extended by this many days.</p></div>
                <div class="mt-4"><label class="modal-label">Reason</label>
                    <select id="bulkFreezeReason" name="freeze_reason" class="dark-input" required>
                        <option value="">Select…</option>
                        <option value="Holiday Break">Holiday Break</option>
                        <option value="Facility Maintenance">Facility Maintenance</option>
                        <option value="Special Event">Special Event</option>
                        <option value="Administrative">Administrative</option>
                        <option value="Other">Other</option>
                    </select></div>
                <div class="mt-4"><label class="modal-label">Custom Reason (optional)</label>
                    <textarea id="bulkFreezeCustomReason" name="custom_reason" rows="2" class="dark-input" placeholder="Additional notes…"></textarea></div>
                <div class="mt-4 p-3 rounded-lg bg-amber-500/8 border border-amber-500/20 text-amber-300 text-xs">
                    <i class="fas fa-exclamation-triangle mr-1"></i> Members cannot book classes while frozen.
                </div>
                <div class="mt-6 flex justify-end gap-3">
                    <button type="button" onclick="closeBulkFreezeModal()" class="btn-ghost">Cancel</button>
                    <button type="submit" class="btn-amber"><i class="fas fa-snowflake mr-1"></i>Freeze</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Individual Freeze Modal -->
<div id="individualFreezeModal" class="modal-overlay hidden">
    <div class="modal-box">
        <div class="modal-header">
            <h3 class="text-base font-bold text-white" id="individualFreezeModalTitle">Freeze Membership</h3>
            <button onclick="closeIndividualFreezeModal()" class="modal-close">&times;</button>
        </div>
        <div class="modal-body space-y-4">
            <form id="individualFreezeForm">
                <input type="hidden" id="individualFreezeUserId" name="user_id">
                <p class="text-white font-semibold" id="individualFreezeMemberName"></p>
                <div class="mt-2"><label class="modal-label">Duration (Days)</label>
                    <input type="number" id="individualFreezeDays" name="freeze_days" min="1" max="365" class="dark-input" required></div>
                <div class="mt-4"><label class="modal-label">Reason</label>
                    <select id="individualFreezeReason" name="freeze_reason" class="dark-input" required>
                        <option value="">Select…</option>
                        <option value="Vacation">Vacation</option>
                        <option value="Injury">Injury</option>
                        <option value="Travel">Travel</option>
                        <option value="Personal">Personal</option>
                        <option value="Other">Other</option>
                    </select></div>
                <div class="mt-4"><label class="modal-label">Custom Reason (optional)</label>
                    <textarea id="individualFreezeCustomReason" name="custom_reason" rows="2" class="dark-input" placeholder="Additional notes…"></textarea></div>
                <div class="mt-6 flex justify-end gap-3">
                    <button type="button" onclick="closeIndividualFreezeModal()" class="btn-ghost">Cancel</button>
                    <button type="submit" class="btn-primary"><i class="fas fa-snowflake mr-1"></i>Freeze</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Membership History Modal -->
<div id="membershipHistoryModal" class="modal-overlay hidden">
    <div class="modal-box" style="max-width:640px;">
        <div class="modal-header">
            <h3 class="text-base font-bold text-white">History — <span id="historyMemberName" class="text-violet-400"></span></h3>
            <button onclick="closeMembershipHistoryModal()" class="modal-close">&times;</button>
        </div>
        <div id="historyContent" class="modal-body flex-1 overflow-y-auto"></div>
    </div>
</div>

    <script>
        function openPaymentModal(userId, userName, membershipId) {
            document.getElementById("modalTitle").textContent = `Update Payment - ${userName}`;
            document.getElementById("userId").value = userId;
            document.getElementById("membershipId").value = membershipId || "";
            document.getElementById("paymentModal").classList.remove("hidden");
        }
        
        function closePaymentModal() {
            document.getElementById("paymentModal").classList.add("hidden");
            // Reset form
            document.getElementById("paymentForm").reset();
        }
        
        function openMembershipModal(userId, userName) {
            document.getElementById("membershipModalTitle").textContent = `Manage Membership - ${userName}`;
            document.getElementById("membershipUserId").value = userId;
            document.getElementById("membershipModal").classList.remove("hidden");

            // Initialize due date to end date by default
            const endInput = document.getElementById('membershipEndDate');
            const dueInput = document.getElementById('membershipPaymentDueDate');
            if (endInput.value) {
                dueInput.value = endInput.value;
            } else {
                const today = new Date();
                dueInput.value = today.toISOString().slice(0,10);
            }
        }
        
        function closeMembershipModal() {
            document.getElementById("membershipModal").classList.add("hidden");
            // Reset form
            document.getElementById("membershipForm").reset();
        }
        
        function openClassCreditsModal(userId, userName, currentCredits, membershipType, membershipId) {
            document.getElementById("classCreditsModalTitle").textContent = `Update Class Credits - ${userName}`;
            document.getElementById("classCreditsMemberName").textContent = userName;
            document.getElementById("classCreditsMembershipType").textContent = membershipType;
            document.getElementById("classCreditsCurrent").textContent = currentCredits;
            document.getElementById("classCreditsNew").value = currentCredits;
            document.getElementById("classCreditsUserId").value = userId;
            document.getElementById("classCreditsMembershipId").value = membershipId;
            document.getElementById("classCreditsModal").classList.remove("hidden");
        }
        
        function closeClassCreditsModal() {
            document.getElementById("classCreditsModal").classList.add("hidden");
            // Reset form
            document.getElementById("classCreditsForm").reset();
        }
        
        // Freeze Modal Functions
        function openBulkFreezeModal() {
            document.getElementById("bulkFreezeModal").classList.remove("hidden");
        }
        
        function closeBulkFreezeModal() {
            document.getElementById("bulkFreezeModal").classList.add("hidden");
            document.getElementById("bulkFreezeForm").reset();
        }
        
        function openIndividualFreezeModal(userId = null, userName = null) {
            if (userId && userName) {
                document.getElementById("individualFreezeModalTitle").textContent = `Freeze Membership - ${userName}`;
                document.getElementById("individualFreezeUserId").value = userId;
                document.getElementById("individualFreezeMemberName").textContent = userName;
            }
            document.getElementById("individualFreezeModal").classList.remove("hidden");
        }
        
        function closeIndividualFreezeModal() {
            document.getElementById("individualFreezeModal").classList.add("hidden");
            document.getElementById("individualFreezeForm").reset();
        }
        
        function unfreezeMembership(userId) {
            if (!confirm('Are you sure you want to unfreeze this membership?')) {
                return;
            }
            
            const formData = new FormData();
            formData.append('action', 'unfreeze');
            formData.append('user_id', userId);
            
            fetch('membership_freeze_handler.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showNotification('Membership unfrozen successfully!', 'success');
                    setTimeout(() => location.reload(), 1000);
                } else {
                    showNotification(data.message || 'Failed to unfreeze membership', 'error');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showNotification('An error occurred while unfreezing membership', 'error');
            });
        }
        
        function confirmPaymentReceived(userId, userName, membershipId) {
            if (!confirm(`Are you sure you want to confirm that payment has been received for ${userName}?`)) {
                return;
            }
            
            const formData = new FormData();
            formData.append('action', 'confirm_payment');
            formData.append('user_id', userId);
            formData.append('membership_id', membershipId);
            
            fetch('../api/payment-confirmation.php', {
                method: 'POST',
                body: formData,
                credentials: 'same-origin',
            })
            .then(async (response) => {
                const text = await response.text();
                try {
                    return JSON.parse(text);
                } catch (e) {
                    console.error('Payment confirm response:', text);
                    throw new Error(text.trim() || `Server error (${response.status})`);
                }
            })
            .then(data => {
                if (data.success) {
                    showNotification('Payment confirmed successfully!', 'success');
                    setTimeout(() => location.reload(), 1000);
                } else {
                    showNotification(data.message || 'Failed to confirm payment', 'error');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showNotification(error.message || 'An error occurred while confirming payment', 'error');
            });
        }
        
        // Helpers to compute end date and due date based on plan duration
        function computeEndDate(startDateStr, durationDays) {
            if (!startDateStr || !durationDays) return '';
            const d = new Date(startDateStr);
            d.setDate(d.getDate() + Number(durationDays));
            return d.toISOString().slice(0,10);
        }

        const kidsSiblingUserIds = <?php echo json_encode($kids_sibling_user_ids); ?>;

        function selectedMembershipCharge(option) {
            if (!option) return '';
            const userId = parseInt(document.getElementById('membershipUserId').value, 10);
            const isSibling = kidsSiblingUserIds.includes(userId);
            const listPrice = option.getAttribute('data-price');
            const siblingPrice = option.getAttribute('data-sibling-price');
            const note = document.getElementById('membershipSiblingNote');
            if (note) {
                if (isSibling && siblingPrice && Number(siblingPrice) < Number(listPrice)) {
                    note.textContent = 'Sibling discount applied: −NT$500 (regular price NT$' + Number(listPrice).toLocaleString() + ').';
                    note.classList.remove('hidden');
                } else {
                    note.textContent = '';
                    note.classList.add('hidden');
                }
            }
            if (isSibling && siblingPrice) return siblingPrice;
            return listPrice;
        }

        // Auto-fill when plan is selected
        document.getElementById('membershipType').addEventListener('change', function() {
            const selectedOption = this.options[this.selectedIndex];
            const price = selectedMembershipCharge(selectedOption);
            const duration = selectedOption.getAttribute('data-duration');
            if (price) {
                document.getElementById('membershipPaymentAmount').value = price;
            }

            const startInput = document.getElementById('membershipStartDate');
            const endInput = document.getElementById('membershipEndDate');
            const dueInput = document.getElementById('membershipPaymentDueDate');
            const computedEnd = computeEndDate(startInput.value || new Date().toISOString().slice(0,10), duration || 30);
            if (computedEnd) {
                endInput.value = computedEnd;
                dueInput.value = computedEnd; // default due date = end date
            }
        });

        // Recompute when start date changes
        document.getElementById('membershipStartDate').addEventListener('change', function() {
            const selectedOption = document.getElementById('membershipType').options[document.getElementById('membershipType').selectedIndex];
            const duration = selectedOption ? selectedOption.getAttribute('data-duration') : 0;
            if (duration) {
                const endInput = document.getElementById('membershipEndDate');
                const dueInput = document.getElementById('membershipPaymentDueDate');
                const computedEnd = computeEndDate(this.value, duration);
                endInput.value = computedEnd;
                dueInput.value = computedEnd;
            }
        });

        // Keep due date synced to end date unless admin edits it after
        document.getElementById('membershipEndDate').addEventListener('change', function() {
            const dueInput = document.getElementById('membershipPaymentDueDate');
            dueInput.value = this.value;
        });
        
        // Handle payment form submission
        document.getElementById('paymentForm').addEventListener('submit', function(e) {
            e.preventDefault();
            
            const formData = new FormData(this);
            formData.append('action', 'update_payment');
            
            // Show loading state
            const submitBtn = this.querySelector('button[type="submit"]');
            const originalText = submitBtn.innerHTML;
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i>Updating...';
            submitBtn.disabled = true;
            
            fetch('payment_handler.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showNotification('Payment updated successfully!', 'success');
                    closePaymentModal();
                    // Reload page to show updated data
                    setTimeout(() => location.reload(), 1000);
                } else {
                    showNotification(data.message || 'Failed to update payment', 'error');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showNotification('An error occurred while updating payment', 'error');
            })
            .finally(() => {
                submitBtn.innerHTML = originalText;
                submitBtn.disabled = false;
            });
        });
        
        // Handle membership form submission
        document.getElementById('membershipForm').addEventListener('submit', function(e) {
            e.preventDefault();
            
            const formData = new FormData(this);
            formData.append('action', 'update_membership');
            
            // Show loading state
            const submitBtn = this.querySelector('button[type="submit"]');
            const originalText = submitBtn.innerHTML;
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i>Updating...';
            submitBtn.disabled = true;
            
            fetch('payment_handler.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showNotification('Membership updated successfully!', 'success');
                    closeMembershipModal();
                    // Reload page to show updated data
                    setTimeout(() => location.reload(), 1000);
                } else {
                    showNotification(data.message || 'Failed to update membership', 'error');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showNotification('An error occurred while updating membership', 'error');
            })
            .finally(() => {
                submitBtn.innerHTML = originalText;
                submitBtn.disabled = false;
            });
        });
        
        // Handle class credits form submission
        document.getElementById('classCreditsForm').addEventListener('submit', function(e) {
            e.preventDefault();
            
            const formData = new FormData(this);
            formData.append('action', 'update_class_credits');
            
            // Show loading state
            const submitBtn = this.querySelector('button[type="submit"]');
            const originalText = submitBtn.innerHTML;
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i>Updating...';
            submitBtn.disabled = true;
            
            fetch('payment_handler.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showNotification('Class credits updated successfully!', 'success');
                    closeClassCreditsModal();
                    // Reload page to show updated data
                    setTimeout(() => location.reload(), 1000);
                } else {
                    showNotification(data.message || 'Failed to update class credits', 'error');
                }
            })
            .catch(error => {
                console.error('Error updating class credits:', error);
                showNotification('An error occurred while updating class credits', 'error');
            })
            .finally(() => {
                submitBtn.innerHTML = originalText;
                submitBtn.disabled = false;
            });
        });
        
        // Handle bulk freeze form submission
        document.getElementById('bulkFreezeForm').addEventListener('submit', function(e) {
            e.preventDefault();
            
            const formData = new FormData(this);
            formData.append('action', 'bulk_freeze');
            
            // Combine reason and custom reason
            const reason = formData.get('freeze_reason');
            const customReason = formData.get('custom_reason');
            const finalReason = customReason ? `${reason}: ${customReason}` : reason;
            formData.set('freeze_reason', finalReason);
            
            // Show loading state
            const submitBtn = this.querySelector('button[type="submit"]');
            const originalText = submitBtn.innerHTML;
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i>Freezing...';
            submitBtn.disabled = true;
            
            fetch('membership_freeze_handler.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showNotification(data.message, 'success');
                    closeBulkFreezeModal();
                    // Reload page to show updated data
                    setTimeout(() => location.reload(), 1000);
                } else {
                    showNotification(data.message || 'Failed to freeze memberships', 'error');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showNotification('An error occurred while freezing memberships', 'error');
            })
            .finally(() => {
                submitBtn.innerHTML = originalText;
                submitBtn.disabled = false;
            });
        });
        
        // Handle individual freeze form submission
        document.getElementById('individualFreezeForm').addEventListener('submit', function(e) {
            e.preventDefault();
            
            const formData = new FormData(this);
            formData.append('action', 'individual_freeze');
            
            // Combine reason and custom reason
            const reason = formData.get('freeze_reason');
            const customReason = formData.get('custom_reason');
            const finalReason = customReason ? `${reason}: ${customReason}` : reason;
            formData.set('freeze_reason', finalReason);
            
            // Show loading state
            const submitBtn = this.querySelector('button[type="submit"]');
            const originalText = submitBtn.innerHTML;
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i>Freezing...';
            submitBtn.disabled = true;
            
            fetch('membership_freeze_handler.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showNotification(data.message, 'success');
                    closeIndividualFreezeModal();
                    // Reload page to show updated data
                    setTimeout(() => location.reload(), 1000);
                } else {
                    showNotification(data.message || 'Failed to freeze membership', 'error');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showNotification('An error occurred while freezing membership', 'error');
            })
            .finally(() => {
                submitBtn.innerHTML = originalText;
                submitBtn.disabled = false;
            });
        });
        
        function showNotification(message, type = 'info') {
            const container = document.getElementById('notifContainer');
            const el = document.createElement('div');
            el.className = `notif notif-${type === 'success' ? 'success' : 'error'}`;
            el.innerHTML = `<i class="fas fa-${type==='success'?'check-circle':'exclamation-circle'}"></i><span>${message}</span>`;
            container.appendChild(el);
            requestAnimationFrame(() => el.classList.add('show'));
            setTimeout(() => { el.classList.remove('show'); setTimeout(() => el.remove(), 300); }, 4000);
        }
        
        // Membership History Functions
        function viewMembershipHistory(userId, memberName) {
            document.getElementById('historyMemberName').textContent = memberName;
            document.getElementById('membershipHistoryModal').classList.remove('hidden');
            
            // Show loading state
            document.getElementById('historyContent').innerHTML = `
                <div class="flex justify-center items-center py-8">
                    <div class="animate-spin rounded-full h-8 w-8 border-b-2 border-purple-600"></div>
                    <span class="ml-3 text-gray-600">Loading membership history...</span>
                </div>
            `;
            
            // Fetch membership history
            fetch('get_membership_history.php?user_id=' + userId)
                .then(response => {
                    if (!response.ok) {
                        throw new Error('Server returned ' + response.status);
                    }
                    return response.text();
                })
                .then(text => {
                    let data;
                    try {
                        data = JSON.parse(text);
                    } catch (e) {
                        console.error('Invalid JSON response:', text);
                        throw new Error('Invalid server response');
                    }
                    if (data.success) {
                        renderMembershipHistory(data.data);
                    } else {
                        document.getElementById('historyContent').innerHTML = `
                            <div class="text-center py-8">
                                <i class="fas fa-exclamation-triangle text-3xl mb-3" style="color:#fbbf24"></i>
                                <p class="text-slate-400 text-sm">${data.message || 'Failed to load membership history'}</p>
                            </div>
                        `;
                    }
                })
                .catch(error => {
                    console.error('History fetch error:', error);
                    document.getElementById('historyContent').innerHTML = `
                        <div class="text-center py-8">
                            <i class="fas fa-exclamation-circle text-3xl mb-3" style="color:#f87171"></i>
                            <p class="text-slate-400 text-sm">An error occurred while loading membership history</p>
                            <p class="text-slate-600 text-xs mt-1">${error.message}</p>
                        </div>
                    `;
                });
        }
        
        function renderMembershipHistory(historyData) {
            const { memberships, payments, summary } = historyData;
            
            let html = '';
            
            // Summary Section
            if (summary) {
                html += `
                    <div style="background:rgba(124,58,237,0.08);border:1px solid rgba(124,58,237,0.2);border-radius:10px;padding:16px;margin-bottom:20px;">
                        <p class="text-xs font-semibold text-slate-500 uppercase tracking-wider mb-3"><i class="fas fa-chart-bar mr-1 text-violet-500"></i>Summary</p>
                        <div style="display:grid;grid-template-columns:repeat(4,1fr);gap:12px;text-align:center;">
                            <div>
                                <div class="text-xl font-bold text-violet-400">${summary.total_memberships}</div>
                                <div class="text-xs text-slate-500 mt-0.5">Memberships</div>
                            </div>
                            <div>
                                <div class="text-xl font-bold text-emerald-400">${summary.active_memberships}</div>
                                <div class="text-xs text-slate-500 mt-0.5">Active</div>
                            </div>
                            <div>
                                <div class="text-xl font-bold text-blue-400">${summary.total_payments}</div>
                                <div class="text-xs text-slate-500 mt-0.5">Payments</div>
                            </div>
                            <div>
                                <div class="text-xl font-bold text-emerald-400">$${parseFloat(summary.total_paid || 0).toLocaleString()}</div>
                                <div class="text-xs text-slate-500 mt-0.5">Total Paid</div>
                            </div>
                        </div>
                    </div>
                `;
            }
            
            // Memberships Section
            html += `<p class="text-xs font-semibold text-slate-500 uppercase tracking-wider mb-3"><i class="fas fa-id-card mr-1 text-violet-500"></i>Membership History</p>`;
            
            if (memberships && memberships.length > 0) {
                html += '<div style="display:flex;flex-direction:column;gap:10px;margin-bottom:24px;">';
                memberships.forEach(membership => {
                    const isActive = parseInt(membership.is_active);
                    const statusBadge = isActive
                        ? '<span style="background:rgba(16,185,129,0.15);color:#34d399;padding:2px 8px;border-radius:6px;font-size:11px;font-weight:700;"><i class="fas fa-check-circle mr-1"></i>Active</span>'
                        : '<span style="background:rgba(107,114,128,0.15);color:#9ca3af;padding:2px 8px;border-radius:6px;font-size:11px;font-weight:700;"><i class="fas fa-clock mr-1"></i>Expired</span>';
                    const borderColor = isActive ? 'rgba(16,185,129,0.25)' : 'rgba(255,255,255,0.06)';
                    const bgColor = isActive ? 'rgba(16,185,129,0.05)' : 'rgba(255,255,255,0.02)';
                    const startDate = membership.start_date_formatted || membership.start_date;
                    const endDate   = membership.end_date_formatted   || membership.end_date;
                    const amount    = parseFloat(membership.payment_amount || 0).toLocaleString();
                    const pStatus   = membership.payment_status || 'N/A';
                    const pStatusColor = pStatus === 'paid' ? '#34d399' : pStatus === 'overdue' ? '#f87171' : '#fbbf24';
                    
                    html += `
                        <div style="border:1px solid ${borderColor};background:${bgColor};border-radius:10px;padding:14px;">
                            <div style="display:flex;justify-content:space-between;align-items:flex-start;margin-bottom:10px;">
                                <div>
                                    <p class="font-semibold text-white text-sm">${membership.membership_type || '—'}</p>
                                    <div style="margin-top:5px;">${statusBadge}</div>
                                </div>
                                <div style="text-align:right;">
                                    <p class="font-bold text-white">$${amount}</p>
                                    ${membership.duration_days ? `<p class="text-xs text-slate-500">${membership.duration_days}d plan</p>` : ''}
                                </div>
                            </div>
                            <div style="display:grid;grid-template-columns:1fr 1fr;gap:6px;font-size:12px;color:#94a3b8;">
                                <span><i class="fas fa-play-circle mr-1 text-slate-600"></i>Start: ${startDate}</span>
                                <span><i class="fas fa-stop-circle mr-1 text-slate-600"></i>End: ${endDate}</span>
                                <span><i class="fas fa-credit-card mr-1 text-slate-600"></i>Payment: <span style="color:${pStatusColor};font-weight:600;">${pStatus}</span></span>
                                ${membership.class_credits ? `<span><i class="fas fa-ticket-alt mr-1 text-slate-600"></i>Credits: <span class="text-violet-400 font-semibold">${membership.class_credits}</span></span>` : ''}
                            </div>
                        </div>
                    `;
                });
                html += '</div>';
            } else {
                html += `
                    <div style="text-align:center;padding:24px 0;margin-bottom:24px;">
                        <i class="fas fa-inbox text-2xl text-slate-700 mb-2"></i>
                        <p class="text-slate-500 text-sm">No membership records found</p>
                    </div>
                `;
            }
            
            // Payment History Section
            html += `<p class="text-xs font-semibold text-slate-500 uppercase tracking-wider mb-3"><i class="fas fa-receipt mr-1 text-emerald-500"></i>Payment Records</p>`;
            
            if (payments && payments.length > 0) {
                html += '<div style="display:flex;flex-direction:column;gap:8px;">';
                payments.forEach(payment => {
                    const pStatus = payment.payment_status || '';
                    const statusColor = pStatus === 'completed' || pStatus === 'paid' ? '#34d399'
                                      : pStatus === 'pending' ? '#fbbf24' : '#f87171';
                    const payDate = payment.payment_date_formatted || payment.payment_date || '—';
                    const amount  = parseFloat(payment.payment_amount || 0).toLocaleString();
                    
                    html += `
                        <div style="display:flex;justify-content:space-between;align-items:center;padding:10px 14px;border:1px solid rgba(255,255,255,0.06);border-radius:8px;background:rgba(255,255,255,0.02);">
                            <div>
                                <p class="font-semibold text-white text-sm">$${amount}</p>
                                <p class="text-xs text-slate-500 mt-0.5">
                                    <i class="fas fa-calendar mr-1"></i>${payDate}
                                    ${payment.payment_method && payment.payment_method !== 'N/A' ? `&nbsp;·&nbsp;${payment.payment_method}` : ''}
                                </p>
                                ${payment.notes ? `<p class="text-xs text-slate-600 mt-0.5">${payment.notes}</p>` : ''}
                            </div>
                            <span style="color:${statusColor};font-size:11px;font-weight:700;text-transform:capitalize;">${pStatus || '—'}</span>
                        </div>
                    `;
                });
                html += '</div>';
            } else {
                html += `
                    <div style="text-align:center;padding:20px 0;">
                        <i class="fas fa-receipt text-2xl text-slate-700 mb-2"></i>
                        <p class="text-slate-500 text-sm">No payment records found</p>
                    </div>
                `;
            }
            
            document.getElementById('historyContent').innerHTML = html;
        }
        
        function closeMembershipHistoryModal() {
            document.getElementById('membershipHistoryModal').classList.add('hidden');
        }

        // Close modals when clicking the overlay backdrop
        document.querySelectorAll('.modal-overlay').forEach(overlay => {
            overlay.addEventListener('click', function(e) {
                if (e.target === this) this.classList.add('hidden');
            });
        });

        // ── Sort by expiry date ──
        let sortDir = 'none'; // none | asc | desc

        const iconNone = `<path stroke-linecap="round" stroke-linejoin="round" d="M3 7h18M6 12h12M9 17h6"/>`;
        const iconAsc  = `<path stroke-linecap="round" stroke-linejoin="round" d="M3 17h18M6 12h12M9 7h6"/>`;
        const iconDesc = `<path stroke-linecap="round" stroke-linejoin="round" d="M3 7h18M6 12h12M9 17h6"/>`;

        function toggleExpirySort() {
            if (sortDir === 'none' || sortDir === 'desc') {
                sortDir = 'asc';
            } else {
                sortDir = 'desc';
            }
            applySortExpiry();
        }

        function applySortExpiry() {
            const btn   = document.getElementById('sort-expiry-btn');
            const icon  = document.getElementById('sort-expiry-icon');
            const label = document.getElementById('sort-expiry-label');

            if (sortDir === 'asc') {
                label.textContent = 'Expiry: Soonest';
                btn.style.color = '#a78bfa';
                icon.innerHTML = `<path stroke-linecap="round" stroke-linejoin="round" d="M3 17h18M6 12h12M9 7h6"/>`;
            } else {
                label.textContent = 'Expiry: Latest';
                btn.style.color = '#a78bfa';
                icon.innerHTML = `<path stroke-linecap="round" stroke-linejoin="round" d="M3 7h18M6 12h12M9 17h6"/>`;
            }

            // Sort mobile cards
            const cardList = document.getElementById('mobile-card-list');
            if (cardList) {
                const cards = Array.from(cardList.querySelectorAll('.mobile-member-card'));
                sortElements(cards, sortDir);
                cards.forEach(c => cardList.appendChild(c));
            }

            // Sort desktop table rows
            const tbody = document.getElementById('desktop-table-body');
            if (tbody) {
                const rows = Array.from(tbody.querySelectorAll('tr'));
                sortElements(rows, sortDir);
                rows.forEach(r => tbody.appendChild(r));
            }
        }

        function sortElements(els, dir) {
            els.sort((a, b) => {
                const ta = parseInt(a.dataset.expiry, 10) || 0;
                const tb = parseInt(b.dataset.expiry, 10) || 0;
                // Items with no expiry (0) always sink to the bottom
                if (ta === 0 && tb === 0) return 0;
                if (ta === 0) return 1;
                if (tb === 0) return -1;
                return dir === 'asc' ? ta - tb : tb - ta;
            });
        }

        <?php if ($focus_user): ?>
        document.addEventListener('DOMContentLoaded', function() {
            const userId = <?php echo (int)$focus_user['id']; ?>;
            const target = document.querySelector('[data-user-id="' + userId + '"]');
            if (target) {
                target.scrollIntoView({ behavior: 'smooth', block: 'center' });
                target.style.outline = '2px solid rgba(124,58,237,0.5)';
                target.style.outlineOffset = '2px';
            }
        });
        <?php endif; ?>
    </script>
<script src="admin_i18n.js"></script>
</body>
</html>
