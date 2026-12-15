<?php
// Include the database config
require_once "../db_config.php";
require_once "../includes/user_account_helpers.php";
require_once "../includes/kids_billing_helpers.php";

// Start the session
session_start();

// Include the admin authentication helper
require_once "admin_auth.php";

// Check if the user has admin access
requireAdminAccess(['admin', 'coach']);

ensureUserAccountColumns($link);
$is_admin = (($_SESSION['role'] ?? '') === 'admin');

// --- Collect filter parameters ---
$filter         = $_GET['filter']          ?? 'all';
$search_query   = $_GET['search']          ?? '';
$order_by       = $_GET['order_by']        ?? 'u.last_name';
$sort_direction = $_GET['sort_direction']  ?? 'ASC';
$new_signs_filter = $_GET['new_signs']     ?? '0';
$payment_status_filter = $_GET['payment_status'] ?? '';
$signup_from    = $_GET['signup_from']     ?? '';
$signup_to      = $_GET['signup_to']       ?? '';

// Whitelist order_by to prevent SQL injection
$allowed_order = ['u.last_name','u.first_name','u.created_at','m.payment_status','u.belt_color','u.member_type'];
if (!in_array($order_by, $allowed_order)) $order_by = 'u.last_name';
$sort_direction = strtoupper($sort_direction) === 'DESC' ? 'DESC' : 'ASC';

// --- Base SQL with LEFT JOINs ---
$sql = "SELECT u.id, u.first_name, u.last_name, u.email, u.username, u.is_non_paying, u.phone_number, u.belt_color,
               u.profile_picture_url, u.member_type, u.role, u.default_language, u.old_card,
               u.academy_id, u.created_at, u.can_book_adult_classes,
               a.name AS academy_name,
               m.payment_status, m.membership_type, m.end_date, m.class_credits
        FROM users u
        LEFT JOIN academies a ON u.academy_id = a.id
        LEFT JOIN active_memberships m ON u.id = m.user_id";

$where_clauses = [];
$param_types   = '';
$param_values  = [];

// --- Role / member-type filter ---
if ($filter === 'adult') {
    $where_clauses[] = "u.member_type = 'adult'";
    $where_clauses[] = "u.role != 'competitor'";
} elseif ($filter === 'child') {
    $where_clauses[] = "u.member_type = 'child'";
    $where_clauses[] = "u.role != 'competitor'";
} elseif ($filter === 'student') {
    $where_clauses[] = "u.member_type = 'student'";
    $where_clauses[] = "u.role != 'competitor'";
} elseif ($filter === 'member') {
    $where_clauses[] = "u.role = 'member'";
} elseif ($filter === 'tainan') {
    $where_clauses[] = "u.role = 'tainan'";
} elseif ($filter === 'staff') {
    $where_clauses[] = "(u.role = 'coach' OR u.role = 'admin')";
} elseif ($filter === 'parent') {
    $where_clauses[] = "u.role = 'parent'";
} elseif ($filter === 'competitor') {
    $where_clauses[] = "u.role = 'competitor'";
} else {
    $where_clauses[] = "u.role != 'competitor'";
}

// --- Name search ---
if (!empty($search_query)) {
    $search_term = '%' . $search_query . '%';
    $where_clauses[] = "(u.first_name LIKE ? OR u.last_name LIKE ? OR u.email LIKE ?)";
    $param_types .= "sss";
    $param_values[] = $search_term;
    $param_values[] = $search_term;
    $param_values[] = $search_term;
}

// --- New sign-ups (last 7 days) ---
if ($new_signs_filter === '1') {
    $where_clauses[] = "u.created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)";
}

// --- Payment status filter ---
if (!empty($payment_status_filter) && in_array($payment_status_filter, ['paid','pending','overdue','expired'])) {
    if ($payment_status_filter === 'expired') {
        // Expired = stored as 'paid' but end_date is in the past
        $where_clauses[] = "(m.payment_status = 'paid' AND m.end_date < CURDATE())";
    } elseif ($payment_status_filter === 'paid') {
        // Paid (active) = stored as 'paid' and end_date is today or future
        $where_clauses[] = "(m.payment_status = 'paid' AND (m.end_date IS NULL OR m.end_date >= CURDATE()))";
    } else {
        $where_clauses[] = "m.payment_status = ?";
        $param_types .= "s";
        $param_values[] = $payment_status_filter;
    }
}

// --- Sign-up date range filter ---
if (!empty($signup_from)) {
    $where_clauses[] = "DATE(u.created_at) >= ?";
    $param_types .= "s";
    $param_values[] = $signup_from;
}
if (!empty($signup_to)) {
    $where_clauses[] = "DATE(u.created_at) <= ?";
    $param_types .= "s";
    $param_values[] = $signup_to;
}

// --- Build final query ---
if (!empty($where_clauses)) {
    $sql .= " WHERE " . implode(" AND ", $where_clauses);
}
$sql .= " ORDER BY {$order_by} {$sort_direction}";

$members = [];
if ($stmt = mysqli_prepare($link, $sql)) {
    if (!empty($param_values)) {
        mysqli_stmt_bind_param($stmt, $param_types, ...$param_values);
    }
    if (mysqli_stmt_execute($stmt)) {
        $result = mysqli_stmt_get_result($stmt);
        while ($row = mysqli_fetch_assoc($result)) {
            $row['full_name'] = trim($row['first_name'] . ' ' . $row['last_name']);
            $members[] = $row;
        }
    } else {
        error_log("manage_members execute error: " . mysqli_stmt_error($stmt));
    }
    mysqli_stmt_close($stmt);
} else {
    error_log("manage_members prepare error: " . mysqli_error($link));
}

// Fetch academies for the form dropdowns before closing the connection
$academies = [];
$academy_sql = "SELECT id, name FROM academies WHERE is_active = 1 ORDER BY name";
$academy_result = mysqli_query($link, $academy_sql);
if ($academy_result) {
    while ($academy_row = mysqli_fetch_assoc($academy_result)) {
        $academies[] = $academy_row;
    }
}

ensureKidsBillingPlans($link);
$kids_sibling_user_ids = array_map('intval', array_keys(kidsBillingSiblingUserIds($link)));
$membership_plans_quick = [];
$plans_sql = "SELECT id, plan_name, category, duration_days, price, class_pass FROM membership_plans ORDER BY category ASC, plan_name ASC, duration_days ASC";
if ($plans_result = mysqli_query($link, $plans_sql)) {
    while ($pr = mysqli_fetch_assoc($plans_result)) {
        $membership_plans_quick[] = $pr;
    }
}

// Close database connection after all queries are done
mysqli_close($link);

// Options for dropdowns
$member_type_options = ['student', 'adult', 'child', 'girls', 'both'];
$role_options = ['member', 'tainan', 'coach', 'admin', 'parent', 'competitor'];
$belt_color_options = [
    'White', 'Yellow', 'Orange', 'Green', 'Blue', 'Grey', 'Purple', 'Brown', 'Black',
    'Grey-White', 'Grey-Black',
    'Yellow-White', 'Yellow-Black',
    'Green-White', 'Green-Black',
    'Orange-White', 'Orange-Black',
];
$language_options = ['en', 'zh'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Members - Catch Jiu Jitsu</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        *, *::before, *::after { box-sizing: border-box; }
        body { font-family: 'Inter', sans-serif; background: #08080a; color: #e2e8f0; min-height: 100vh; }

        /* Scrollbar */
        ::-webkit-scrollbar { width: 6px; height: 6px; }
        ::-webkit-scrollbar-track { background: #111115; }
        ::-webkit-scrollbar-thumb { background: #2d2d3a; border-radius: 3px; }
        ::-webkit-scrollbar-thumb:hover { background: #7c3aed; }

        /* Top nav */
        .top-nav { background: rgba(8,8,10,0.92); backdrop-filter: blur(12px); border-bottom: 1px solid rgba(255,255,255,0.06); }

        /* Dark cards */
        .dark-card { background: #111115; border: 1px solid rgba(255,255,255,0.06); border-radius: 14px; }
        .dark-card-inner { background: #0e0e12; border: 1px solid rgba(255,255,255,0.05); border-radius: 10px; }

        /* Filter chips */
        .chip { display:inline-flex; align-items:center; gap:6px; padding:6px 14px; border-radius:8px; font-size:13px; font-weight:600; cursor:pointer; border:1px solid rgba(255,255,255,0.08); background:rgba(255,255,255,0.04); color:#94a3b8; transition:all .18s; white-space:nowrap; }
        .chip:hover { background:rgba(255,255,255,0.08); color:#e2e8f0; }
        .chip.active { background:#7c3aed; color:#fff; border-color:#7c3aed; }

        /* Inputs */
        .dark-input { background:#0e0e12; border:1px solid rgba(255,255,255,0.10); color:#e2e8f0; border-radius:8px; padding:8px 12px; font-size:13px; outline:none; transition:border-color .15s; width:100%; }
        .dark-input:focus { border-color:#7c3aed; }
        .dark-input::placeholder { color:#4b5563; }
        select.dark-input option { background:#111115; }

        /* Buttons */
        .btn-primary { background:#7c3aed; color:#fff; border:none; border-radius:8px; padding:8px 18px; font-size:13px; font-weight:600; cursor:pointer; transition:background .15s; }
        .btn-primary:hover { background:#6d28d9; }
        .btn-ghost { background:rgba(255,255,255,0.06); color:#94a3b8; border:1px solid rgba(255,255,255,0.08); border-radius:8px; padding:8px 18px; font-size:13px; font-weight:600; cursor:pointer; transition:all .15s; }
        .btn-ghost:hover { background:rgba(255,255,255,0.10); color:#e2e8f0; }
        .btn-danger { background:rgba(239,68,68,0.12); color:#f87171; border:1px solid rgba(239,68,68,0.2); border-radius:8px; padding:6px 12px; font-size:12px; font-weight:600; cursor:pointer; transition:all .15s; }
        .btn-danger:hover { background:rgba(239,68,68,0.25); }
        .btn-sm { padding:5px 12px; font-size:12px; border-radius:6px; }

        /* Table */
        .member-table { width:100%; border-collapse:collapse; }
        .member-table th { padding:10px 14px; text-align:left; font-size:11px; font-weight:700; text-transform:uppercase; letter-spacing:.06em; color:#6b7280; border-bottom:1px solid rgba(255,255,255,0.06); }
        .member-table td { padding:12px 14px; font-size:13px; color:#cbd5e1; border-bottom:1px solid rgba(255,255,255,0.04); vertical-align:middle; }
        .member-table tr.member-row:hover td { background:rgba(124,58,237,0.04); }
        .member-table tr.member-row { transition:background .12s; }

        .membership-cell { cursor: pointer; border-radius: 8px; padding: 6px 8px; margin: -6px -8px; transition: background .15s; }
        .membership-cell:hover { background: rgba(124,58,237,0.10); }

        /* Badges */
        .badge { display:inline-flex; align-items:center; padding:3px 8px; border-radius:6px; font-size:11px; font-weight:700; white-space:nowrap; }
        .badge-paid    { background:rgba(16,185,129,0.15); color:#34d399; }
        .badge-pending { background:rgba(245,158,11,0.15); color:#fbbf24; }
        .badge-overdue { background:rgba(239,68,68,0.15); color:#f87171; }
        .badge-expired { background:rgba(107,114,128,0.15); color:#9ca3af; }
        .badge-none    { background:rgba(107,114,128,0.15); color:#9ca3af; }

        .badge-adult   { background:rgba(59,130,246,0.15); color:#60a5fa; }
        .badge-child   { background:rgba(245,158,11,0.15); color:#fbbf24; }
        .badge-student { background:rgba(16,185,129,0.15); color:#34d399; }
        .badge-girls   { background:rgba(236,72,153,0.15); color:#f472b6; }
        .badge-both    { background:rgba(139,92,246,0.15); color:#a78bfa; }

        .badge-member  { background:rgba(124,58,237,0.15); color:#a78bfa; }
        .badge-coach   { background:rgba(6,182,212,0.15); color:#22d3ee; }
        .badge-admin   { background:rgba(239,68,68,0.15); color:#f87171; }
        .badge-parent  { background:rgba(16,185,129,0.15); color:#34d399; }
        .badge-tainan  { background:rgba(245,158,11,0.15); color:#fbbf24; }

        /* Belt colors */
        .belt-dot { display:inline-block; width:10px; height:10px; border-radius:50%; margin-right:5px; }
        .belt-white  { background:#e5e7eb; border:1px solid #9ca3af; }
        .belt-yellow { background:#fbbf24; }
        .belt-orange { background:#f97316; }
        .belt-green  { background:#22c55e; }
        .belt-blue   { background:#3b82f6; }
        .belt-grey, .belt-gray { background:#9ca3af; }
        .belt-purple { background:#a855f7; }
        .belt-brown  { background:#92400e; }
        .belt-black  { background:#1f2937; border:1px solid #4b5563; }

        /* Modal */
        .modal-overlay { position:fixed; inset:0; background:rgba(0,0,0,0.80); backdrop-filter:blur(4px); z-index:50; display:flex; align-items:center; justify-content:center; padding:16px; opacity:0; visibility:hidden; transition:opacity .2s; }
        .modal-overlay.show { opacity:1; visibility:visible; }
        .modal-box { background:#111115; border:1px solid rgba(255,255,255,0.08); border-radius:16px; width:100%; max-width:520px; max-height:90vh; display:flex; flex-direction:column; }
        .modal-header { display:flex; align-items:center; justify-content:space-between; padding:20px 24px; border-bottom:1px solid rgba(255,255,255,0.06); }
        .modal-body { padding:24px; overflow-y:auto; }
        .modal-label { display:block; font-size:12px; font-weight:600; color:#6b7280; margin-bottom:6px; text-transform:uppercase; letter-spacing:.04em; }
        .modal-close { background:none; border:none; color:#6b7280; font-size:22px; cursor:pointer; line-height:1; }
        .modal-close:hover { color:#e2e8f0; }

        /* Notification */
        #notifContainer { position:fixed; top:16px; right:16px; z-index:9999; display:flex; flex-direction:column; gap:8px; }
        .notif { display:flex; align-items:center; gap:10px; padding:12px 18px; border-radius:10px; font-size:13px; font-weight:600; box-shadow:0 8px 32px rgba(0,0,0,.5); transform:translateX(120%); transition:transform .25s cubic-bezier(.34,1.56,.64,1); min-width:260px; }
        .notif.show { transform:translateX(0); }
        .notif-success { background:#052e16; border:1px solid #166534; color:#4ade80; }
        .notif-error   { background:#1f0a0a; border:1px solid #7f1d1d; color:#f87171; }
        .notif-info    { background:#0f0e23; border:1px solid #4c1d95; color:#a78bfa; }
        .notif-warning { background:#1c1002; border:1px solid #78350f; color:#fbbf24; }

        /* Avatar */
        .avatar { width:36px; height:36px; border-radius:50%; object-fit:cover; flex-shrink:0; display:block; }
        .avatar-wrap { position:relative; width:36px; height:36px; flex-shrink:0; cursor:pointer; }
        .avatar-wrap:hover .avatar-overlay { opacity:1; }
        .avatar-overlay {
            position:absolute; inset:0; border-radius:50%;
            background:rgba(0,0,0,0.55); display:flex; align-items:center; justify-content:center;
            opacity:0; transition:opacity .2s; pointer-events:none;
        }
        .avatar-overlay i { color:#fff; font-size:13px; }

        /* Skeleton (loading) */
        @keyframes shimmer { 0%{opacity:.4} 50%{opacity:.7} 100%{opacity:.4} }
        .skeleton { animation:shimmer 1.5s infinite; background:rgba(255,255,255,0.06); border-radius:4px; }
    </style>
</head>
<body>

<!-- TOP NAV -->
<nav class="top-nav sticky top-0 z-40 flex items-center justify-between px-6 py-3">
    <div class="flex items-center gap-4">
        <a href="admin_dashboard.php" class="flex items-center gap-2 text-slate-400 hover:text-white transition-colors text-sm font-medium">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
            <span data-en="Dashboard" data-zh="仪表盘">Dashboard</span>
        </a>
        <span class="text-slate-700">/</span>
        <span class="text-white font-semibold text-sm" data-en="Member Directory" data-zh="会员名单">Member Directory</span>
    </div>
    <div class="flex items-center gap-3">
        <button onclick="CatchI18n.toggle()" class="i18n-toggle-btn btn-ghost btn-sm">中文</button>
        <a href="payment_management.php" class="btn-ghost btn-sm flex items-center gap-2">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"/></svg>
            <span data-en="Payments" data-zh="付款">Payments</span>
        </a>
        <a href="../logout.php" class="btn-danger btn-sm flex items-center gap-2">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/></svg>
            <span data-en="Logout" data-zh="退出登录">Logout</span>
        </a>
    </div>
</nav>

<!-- MAIN CONTENT -->
<main class="max-w-screen-2xl mx-auto px-6 py-8">

    <!-- Page header -->
    <div class="mb-8 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-black text-white tracking-tight" data-en="Member Directory" data-zh="会员名单">Member Directory</h1>
            <p class="text-slate-500 text-sm mt-1">
                <span id="memberCount" class="text-violet-400 font-semibold"><?php echo count($members); ?></span>
                <span data-en="members found" data-zh="名会员">members found</span>
            </p>
        </div>
        <button id="addMemberBtn" class="btn-primary flex items-center gap-2">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
            <span data-en="Add Member" data-zh="添加会员">Add Member</span>
        </button>
    </div>

    <!-- FILTER BAR -->
    <div class="dark-card p-5 mb-6">
        <form id="filterForm" method="GET" action="">
            <!-- Hidden fields first so named submit-button values override them -->
            <input type="hidden" name="filter" value="<?php echo htmlspecialchars($filter); ?>">
            <input type="hidden" name="new_signs" value="<?php echo htmlspecialchars($new_signs_filter); ?>">
            <!-- Row 1: Search + Payment status + Date range -->
            <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-4 gap-4 mb-4">
                <!-- Search name -->
                <div class="xl:col-span-1">
                    <label class="modal-label">Search Name / Email</label>
                    <div class="relative">
                        <svg class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0"/></svg>
                        <input type="text" name="search" id="liveSearch" value="<?php echo htmlspecialchars($search_query); ?>" placeholder="Search members…" class="dark-input" style="padding-left:36px;">
                    </div>
                </div>
                <!-- Payment status -->
                <div>
                    <label class="modal-label">Payment Status</label>
                    <select name="payment_status" id="paymentStatusFilter" class="dark-input">
                        <option value="" <?php echo $payment_status_filter==='' ? 'selected':'' ?>>All Statuses</option>
                        <option value="paid"    <?php echo $payment_status_filter==='paid'    ? 'selected':'' ?>>Paid (active)</option>
                        <option value="pending" <?php echo $payment_status_filter==='pending' ? 'selected':'' ?>>Pending</option>
                        <option value="overdue" <?php echo $payment_status_filter==='overdue' ? 'selected':'' ?>>Overdue</option>
                        <option value="expired" <?php echo $payment_status_filter==='expired' ? 'selected':'' ?>>Expired</option>
                    </select>
                </div>
                <!-- Signup from -->
                <div>
                    <label class="modal-label">Signed Up From</label>
                    <input type="date" name="signup_from" value="<?php echo htmlspecialchars($signup_from); ?>" class="dark-input">
                </div>
                <!-- Signup to -->
                <div>
                    <label class="modal-label">Signed Up To</label>
                    <input type="date" name="signup_to" value="<?php echo htmlspecialchars($signup_to); ?>" class="dark-input">
                </div>
            </div>

            <!-- Row 2: Age / role chips + academy -->
            <div class="flex flex-wrap items-end gap-3">
                <div>
                    <label class="modal-label mb-2">Age Category / Role</label>
                    <div class="flex flex-wrap gap-2">
                        <?php
                        $chips = [
                            'all'    => ['icon'=>'fa-users',       'label'=>'All'],
                            'member' => ['icon'=>'fa-user',         'label'=>'Members'],
                            'tainan' => ['icon'=>'fa-handshake',    'label'=>'Tainan'],
                            'adult'  => ['icon'=>'fa-user-tie',     'label'=>'Adults'],
                            'child'  => ['icon'=>'fa-child',        'label'=>'Children'],
                            'staff'  => ['icon'=>'fa-user-shield',  'label'=>'Staff'],
                            'parent' => ['icon'=>'fa-user-friends', 'label'=>'Parents'],
                        ];
                        foreach ($chips as $val => $info):
                        ?>
                        <button type="submit" name="filter" value="<?php echo $val; ?>"
                                class="chip <?php echo $filter===$val ? 'active' : '' ?>">
                            <i class="fas <?php echo $info['icon']; ?>"></i>
                            <?php echo $info['label']; ?>
                        </button>
                        <?php endforeach; ?>
                        <!-- new signs -->
                        <button type="submit" name="new_signs" value="<?php echo $new_signs_filter==='1' ? '0' : '1'; ?>"
                                class="chip <?php echo $new_signs_filter==='1' ? 'active' : '' ?>">
                            <i class="fas fa-user-plus"></i> New (7d)
                        </button>
                    </div>
                </div>
                <div class="flex items-end gap-2 ml-auto">
                    <button type="submit" class="btn-primary flex items-center gap-2">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2a1 1 0 01-.293.707L13 13.414V19a1 1 0 01-.553.894l-4 2A1 1 0 017 21v-7.586L3.293 6.707A1 1 0 013 6V4z"/></svg>
                        Apply
                    </button>
                    <a href="manage_members.php" class="btn-ghost flex items-center gap-2">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                        Clear
                    </a>
                </div>
            </div>
        </form>
    </div>

    <!-- MEMBER TABLE -->
    <div class="dark-card overflow-hidden">
        <?php if (empty($members)): ?>
        <div class="py-20 text-center">
            <svg class="w-14 h-14 mx-auto text-slate-700 mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
            <p class="text-slate-400 font-semibold text-lg" data-en="No members found" data-zh="未找到会员">No members found</p>
            <p class="text-slate-600 text-sm mt-1" data-en="Try adjusting your filters or search query." data-zh="请尝试调整筛选条件或搜索关键词。">Try adjusting your filters or search query.</p>
        </div>
        <?php else: ?>
        <div class="overflow-x-auto">
        <table class="member-table" id="memberTable">
            <thead>
                <tr>
                    <th data-en="Member" data-zh="会员">Member</th>
                    <th data-en="Belt" data-zh="腰带">Belt</th>
                    <th data-en="Type" data-zh="类型">Type</th>
                    <th data-en="Role" data-zh="角色">Role</th>
                    <th data-en="Payment" data-zh="付款">Payment</th>
                    <th data-en="Membership" data-zh="会员资格">Membership</th>
                    <th data-en="Joined" data-zh="加入日期">Joined</th>
                    <th data-en="Academy" data-zh="道场">Academy</th>
                    <th style="text-align:right;" data-en="Actions" data-zh="操作">Actions</th>
                </tr>
            </thead>
            <tbody id="memberTbody">
            <?php foreach ($members as $m):
                $payStatus = $m['payment_status'] ?? '';
                // If membership end_date has passed, override display status to 'expired'
                if (!empty($m['end_date']) && strtotime($m['end_date']) < strtotime('today') && $payStatus !== 'overdue') {
                    $payStatus = 'expired';
                }
                $beltKey   = strtolower($m['belt_color'] ?? 'white');
                $typeKey   = strtolower($m['member_type'] ?? 'adult');
                $roleKey   = strtolower($m['role'] ?? 'member');
                $joinedDate = !empty($m['created_at']) ? date('M j, Y', strtotime($m['created_at'])) : '—';
                $joinedTs   = !empty($m['created_at']) ? strtotime($m['created_at']) : 0;
                $membershipLabel = $m['membership_type'] ?? '';
                $endDate = !empty($m['end_date']) ? date('M j, Y', strtotime($m['end_date'])) : '';
                $rawPic = $m['profile_picture_url'] ?? '';
                if (!empty($rawPic)) {
                    $avatarUrl = (strpos($rawPic, 'http') === 0)
                        ? htmlspecialchars($rawPic)
                        : '../' . htmlspecialchars($rawPic);
                } else {
                    $avatarUrl = 'https://ui-avatars.com/api/?name=' . urlencode($m['full_name']) . '&background=1e1e2e&color=a78bfa&size=72';
                }
            ?>
            <tr class="member-row"
                data-name="<?php echo strtolower($m['full_name']); ?>"
                data-email="<?php echo strtolower($m['email'] ?? ''); ?>"
                data-payment="<?php echo $payStatus; ?>"
                data-type="<?php echo $typeKey; ?>"
                data-role="<?php echo $roleKey; ?>"
                data-academy="<?php echo $m['academy_id'] ?? ''; ?>"
                data-joined="<?php echo $joinedTs; ?>"
                data-member-id="<?php echo $m['id']; ?>">
                <!-- Avatar + Name -->
                <td>
                    <div class="flex items-center gap-3">
                        <div class="avatar-wrap" data-uid="<?php echo $m['id']; ?>" title="Double-click to change photo" ondblclick="openAvatarPicker(<?php echo $m['id']; ?>, this)">
                            <img src="<?php echo $avatarUrl; ?>" alt="<?php echo htmlspecialchars($m['full_name']); ?>" class="avatar">
                            <div class="avatar-overlay"><i class="fas fa-camera"></i></div>
                        </div>
                        <div>
                            <div class="text-white font-semibold text-sm"><?php echo htmlspecialchars($m['full_name']); ?></div>
                            <div class="text-slate-500 text-xs"><?php echo htmlspecialchars($m['email'] ?? ''); ?></div>
                            <?php if (!empty($m['username'])): ?>
                            <div class="text-violet-400/80 text-xs">@<?php echo htmlspecialchars($m['username']); ?></div>
                            <?php endif; ?>
                            <?php if (!empty($m['is_non_paying'])): ?>
                            <div class="text-amber-400/90 text-xs font-medium">Non-paying</div>
                            <?php endif; ?>
                            <?php if ($m['phone_number']): ?>
                            <div class="text-slate-600 text-xs"><?php echo htmlspecialchars($m['phone_number']); ?></div>
                            <?php endif; ?>
                        </div>
                    </div>
                </td>
                <!-- Belt -->
                <td>
                    <?php if ($m['belt_color']): ?>
                    <div class="flex items-center gap-1">
                        <span class="belt-dot belt-<?php echo $beltKey; ?>"></span>
                        <span class="text-slate-300 text-xs font-medium"><?php echo $m['belt_color']; ?></span>
                    </div>
                    <?php else: ?>
                    <span class="text-slate-600 text-xs">—</span>
                    <?php endif; ?>
                </td>
                <!-- Type -->
                <td>
                    <span class="badge badge-<?php echo $typeKey; ?>"><?php echo ucfirst($m['member_type'] ?? '—'); ?></span>
                </td>
                <!-- Role -->
                <td>
                    <span class="badge badge-<?php echo $roleKey; ?>"><?php echo ucfirst($m['role'] ?? '—'); ?></span>
                </td>
                <!-- Payment -->
                <td>
                    <?php if ($payStatus): ?>
                    <span class="badge badge-<?php echo $payStatus; ?>"><?php echo ucfirst($payStatus); ?></span>
                    <?php else: ?>
                    <span class="badge badge-none">No plan</span>
                    <?php endif; ?>
                </td>
                <!-- Membership (double-click to assign plan) -->
                <td>
                    <div class="membership-cell"
                         title="Double-click to change plan"
                         data-current-plan="<?php echo htmlspecialchars($membershipLabel, ENT_QUOTES, 'UTF-8'); ?>">
                    <?php if ($membershipLabel): ?>
                    <div class="text-slate-300 text-xs font-medium"><?php echo htmlspecialchars($membershipLabel); ?></div>
                    <?php if ($endDate): ?>
                    <div class="text-slate-600 text-xs">Expires <?php echo $endDate; ?></div>
                    <?php endif; ?>
                    <?php else: ?>
                    <span class="text-slate-600 text-xs">— <span class="text-slate-500">(double-click)</span></span>
                    <?php endif; ?>
                    </div>
                </td>
                <!-- Joined -->
                <td>
                    <div class="text-slate-300 text-xs"><?php echo $joinedDate; ?></div>
                </td>
                <!-- Academy -->
                <td>
                    <?php if (!empty($m['academy_name'])): ?>
                    <span class="text-slate-400 text-xs"><?php echo htmlspecialchars($m['academy_name']); ?></span>
                    <?php else: ?>
                    <span class="text-slate-600 text-xs">—</span>
                    <?php endif; ?>
                </td>
                <!-- Actions -->
                <td>
                    <div class="flex items-center justify-end gap-2">
                        <a href="payment_management.php?user_id=<?php echo (int)$m['id']; ?>" class="btn-ghost btn-sm" title="Payments" data-en="Payments" data-zh="付款">
                            <i class="fas fa-credit-card"></i>
                        </a>
                        <button class="edit-member-btn btn-ghost btn-sm" data-member-id="<?php echo $m['id']; ?>" title="Edit">
                            <i class="fas fa-edit"></i>
                        </button>
                        <button class="delete-member-btn btn-danger btn-sm" data-member-id="<?php echo $m['id']; ?>" data-member-name="<?php echo htmlspecialchars($m['full_name']); ?>" title="Delete">
                            <i class="fas fa-trash"></i>
                        </button>
                    </div>
                </td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        </div>
        <?php endif; ?>
    </div>

    <!-- No results (client-side) -->
    <div id="noResults" class="hidden text-center py-16">
        <svg class="w-12 h-12 mx-auto text-slate-700 mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0"/></svg>
        <p class="text-slate-400 font-semibold">No members match your search</p>
        <p class="text-slate-600 text-sm mt-1">Try a different name or clear the search.</p>
    </div>

</main>

<!-- NOTIFICATION CONTAINER -->
<div id="notifContainer"></div>

<!-- ===================== MODALS ===================== -->

<!-- Add Member Modal -->
<div id="addMemberModal" class="modal-overlay">
    <div class="modal-box">
        <div class="modal-header">
            <h3 class="text-white font-bold text-lg">Add New Member</h3>
            <button class="modal-close" data-close="addMemberModal">&times;</button>
        </div>
        <div class="modal-body">
            <form id="addMemberForm" class="space-y-4">
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="modal-label">First Name</label>
                        <input type="text" id="addFirstName" name="first_name" class="dark-input" required>
                    </div>
                    <div>
                        <label class="modal-label">Last Name</label>
                        <input type="text" id="addLastName" name="last_name" class="dark-input" required>
                    </div>
                </div>
                <div>
                    <label class="modal-label">Email</label>
                    <input type="email" id="addEmail" name="email" class="dark-input"<?php echo $is_admin ? '' : ' required'; ?>>
                    <p id="addEmailHint" class="text-slate-600 text-xs mt-1 hidden">Optional when using a username — a placeholder email will be created if left blank.</p>
                </div>
                <?php if ($is_admin): ?>
                <div class="dark-card-inner p-4 space-y-3">
                    <p class="text-slate-400 text-xs font-medium uppercase tracking-wider">Login Credentials (Admin)</p>
                    <div class="flex flex-wrap gap-4">
                        <label class="flex items-center gap-2 text-sm text-slate-300 cursor-pointer">
                            <input type="radio" name="login_method" value="password" id="addLoginMethodPassword" checked>
                            Custom password
                        </label>
                        <label class="flex items-center gap-2 text-sm text-slate-300 cursor-pointer">
                            <input type="radio" name="login_method" value="username" id="addLoginMethodUsername">
                            Username login
                        </label>
                    </div>
                    <div id="addPasswordGroup">
                        <label class="modal-label">Password</label>
                        <input type="password" id="addPassword" name="password" class="dark-input" value="catch12">
                        <p class="text-slate-600 text-xs mt-1">Default: "catch12"</p>
                    </div>
                    <div id="addUsernameGroup" class="hidden">
                        <label class="modal-label">Username</label>
                        <input type="text" id="addUsername" name="username" class="dark-input" autocomplete="off" minlength="3" maxlength="50">
                        <p class="text-slate-600 text-xs mt-1">Member logs in with this username and the default password "catch12".</p>
                    </div>
                    <label class="flex items-center gap-2 text-sm text-slate-300 cursor-pointer">
                        <input type="checkbox" id="addNonPaying" name="is_non_paying" value="1">
                        Non-paying member (exclude from financial stats)
                    </label>
                </div>
                <?php else: ?>
                <div>
                    <label class="modal-label">Password</label>
                    <input type="password" id="addPassword" name="password" class="dark-input" value="catch12" required>
                    <p class="text-slate-600 text-xs mt-1">Default: "catch12"</p>
                </div>
                <?php endif; ?>
                <div>
                    <label class="modal-label">Phone Number</label>
                    <input type="tel" id="addPhone" name="phone_number" class="dark-input">
                </div>
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="modal-label">Member Type</label>
                        <select id="addMemberType" name="member_type" class="dark-input">
                            <?php foreach ($member_type_options as $opt): ?>
                            <option value="<?php echo $opt; ?>"><?php echo ucfirst($opt); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label class="modal-label">Role</label>
                        <select id="addRole" name="role" class="dark-input">
                            <?php foreach ($role_options as $opt): ?>
                            <option value="<?php echo $opt; ?>"><?php echo ucfirst($opt); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="modal-label">Belt Color</label>
                        <select id="addBeltColor" name="belt_color" class="dark-input" required>
                            <option value="">Select Belt</option>
                            <?php foreach ($belt_color_options as $opt): ?>
                            <option value="<?php echo $opt; ?>"><?php echo $opt; ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label class="modal-label">Academy</label>
                        <select id="addAcademy" name="academy_id" class="dark-input" required>
                            <option value="">Select Academy</option>
                            <?php foreach ($academies as $ac): ?>
                            <option value="<?php echo $ac['id']; ?>"><?php echo htmlspecialchars($ac['name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div>
                    <label class="modal-label">Default Language</label>
                    <select id="addLanguage" name="default_language" class="dark-input">
                        <option value="en">English</option>
                        <option value="zh">中文</option>
                    </select>
                </div>
                <button type="submit" class="btn-primary w-full py-3 mt-2">
                    <i class="fas fa-plus mr-2"></i>Add Member
                </button>
            </form>
        </div>
    </div>
</div>

<!-- Edit Member Modal -->
<div id="editMemberModal" class="modal-overlay">
    <div class="modal-box">
        <div class="modal-header">
            <h3 class="text-white font-bold text-lg">Edit Member</h3>
            <button class="modal-close" data-close="editMemberModal">&times;</button>
        </div>
        <div class="modal-body">
            <form id="editMemberForm" class="space-y-4">
                <input type="hidden" id="editMemberId" name="member_id">
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="modal-label">First Name</label>
                        <input type="text" id="editFirstName" name="first_name" class="dark-input" required>
                    </div>
                    <div>
                        <label class="modal-label">Last Name</label>
                        <input type="text" id="editLastName" name="last_name" class="dark-input" required>
                    </div>
                </div>
                <div>
                    <label class="modal-label">Email</label>
                    <input type="email" id="editEmail" name="email" class="dark-input" required>
                </div>
                <?php if ($is_admin): ?>
                <div>
                    <label class="modal-label">Username</label>
                    <input type="text" id="editUsername" name="username" class="dark-input" autocomplete="off" minlength="3" maxlength="50">
                    <p class="text-slate-600 text-xs mt-1">Leave blank to remove username login. Default password remains "catch12" unless changed below.</p>
                </div>
                <label class="flex items-center gap-2 text-sm text-slate-300 cursor-pointer">
                    <input type="checkbox" id="editNonPaying" name="is_non_paying" value="1">
                    Non-paying member (exclude from financial stats)
                </label>
                <?php endif; ?>
                <div>
                    <label class="modal-label">Phone Number</label>
                    <input type="tel" id="editPhone" name="phone_number" class="dark-input">
                </div>
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="modal-label">Member Type</label>
                        <select id="editMemberType" name="member_type" class="dark-input">
                            <?php foreach ($member_type_options as $opt): ?>
                            <option value="<?php echo $opt; ?>"><?php echo ucfirst($opt); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label class="modal-label">Role</label>
                        <select id="editRole" name="role" class="dark-input">
                            <?php foreach ($role_options as $opt): ?>
                            <option value="<?php echo $opt; ?>"><?php echo ucfirst($opt); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div>
                    <label class="modal-label">Belt Color</label>
                    <select id="editBeltColor" name="belt_color" class="dark-input">
                        <option value="">Select Belt</option>
                        <?php foreach ($belt_color_options as $opt): ?>
                        <option value="<?php echo $opt; ?>"><?php echo $opt; ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="modal-label">Default Language</label>
                    <select id="editLanguage" name="default_language" class="dark-input">
                        <option value="en">English</option>
                        <option value="zh">中文</option>
                    </select>
                </div>
                <!-- Profile Picture -->
                <div class="dark-card-inner p-4">
                    <p class="modal-label mb-3">Profile Picture</p>
                    <input type="file" id="editAvatarFileInput" accept="image/*" style="display:none;">
                    <div class="flex items-center gap-4">
                        <label for="editAvatarFileInput" class="avatar-wrap flex-shrink-0" id="editAvatarWrap" style="width:72px;height:72px;cursor:pointer;" title="Click to upload photo">
                            <img id="editAvatarPreview" src="" alt="Avatar" class="avatar" style="width:72px;height:72px;">
                            <div class="avatar-overlay"><i class="fas fa-camera" style="font-size:16px;"></i></div>
                        </label>
                        <div>
                            <label for="editAvatarFileInput" class="btn-ghost btn-sm flex items-center gap-2 mb-1" style="display:inline-flex;cursor:pointer;">
                                <i class="fas fa-camera"></i> Upload Photo
                            </label>
                            <p class="text-slate-600 text-xs">JPG, PNG or WebP &middot; auto-resized under 1MB</p>
                        </div>
                    </div>
                </div>
                <!-- Password section -->
                <div class="dark-card-inner p-4">
                    <p class="text-slate-400 text-xs mb-3 font-medium uppercase tracking-wider">Password Management</p>
                    <button type="button" id="changePasswordBtn" class="btn-ghost w-full flex items-center justify-center gap-2">
                        <i class="fas fa-key"></i> Change Password
                    </button>
                </div>
                <button type="submit" class="btn-primary w-full py-3">
                    <i class="fas fa-save mr-2"></i>Save Changes
                </button>
            </form>
        </div>
    </div>
</div>

<!-- Quick assign plan (double-click membership column) -->
<div id="quickPlanModal" class="modal-overlay">
    <div class="modal-box" style="max-width:420px;">
        <div class="modal-header">
            <h3 class="text-white font-bold text-lg" data-en="Assign plan" data-zh="指定方案">Assign plan</h3>
            <button type="button" class="modal-close" data-close="quickPlanModal">&times;</button>
        </div>
        <div class="modal-body">
            <p class="text-slate-400 text-sm mb-1"><span data-en="Member" data-zh="会员">Member</span>: <strong id="quickPlanMemberName" class="text-white"></strong></p>
            <p class="text-slate-500 text-xs mb-4" data-en="Starts today. Expiry follows each plan's duration (Manage Plans)." data-zh="自今日起算，到期日依方案天数（管理方案）。">Starts today. Expiry follows each plan's duration (Manage Plans).</p>
            <form id="quickPlanForm" class="space-y-4">
                <div>
                    <label class="modal-label" for="quickPlanSelect" data-en="Plan" data-zh="方案">Plan</label>
                    <select id="quickPlanSelect" name="plan_id" class="dark-input" required></select>
                </div>
                <div class="flex gap-3 pt-2">
                    <button type="button" class="btn-ghost flex-1 py-2" data-close="quickPlanModal" data-en="Cancel" data-zh="取消">Cancel</button>
                    <button type="submit" class="btn-primary flex-1 py-2" data-en="Apply" data-zh="套用">Apply</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Avatar Crop Modal -->
<div id="avatarCropModal" class="modal-overlay" style="z-index:100;">
    <div class="modal-box" style="max-width:400px;">
        <div class="modal-header">
            <h3 class="text-white font-bold text-lg">Crop Profile Picture</h3>
            <button class="modal-close" id="cropModalClose">&times;</button>
        </div>
        <div class="modal-body flex flex-col items-center gap-4">
            <p class="text-slate-500 text-sm">Drag to reposition &middot; scroll or slider to zoom</p>
            <!-- Canvas crop area -->
            <div style="position:relative;width:300px;height:300px;border-radius:8px;overflow:hidden;background:#0e0e12;cursor:grab;flex-shrink:0;">
                <canvas id="cropCanvas" width="300" height="300" style="display:block;touch-action:none;"></canvas>
            </div>
            <!-- Zoom slider -->
            <div class="flex items-center gap-3 w-full px-1">
                <i class="fas fa-search-minus text-slate-500 text-sm"></i>
                <input type="range" id="cropZoom" min="1" max="4" step="0.01" value="1" class="flex-1" style="accent-color:#7c3aed;">
                <i class="fas fa-search-plus text-slate-500 text-sm"></i>
            </div>
            <!-- Actions -->
            <div class="flex gap-3 w-full">
                <button type="button" id="cropCancelBtn" class="btn-ghost flex-1 py-2">Cancel</button>
                <button type="button" id="cropConfirmBtn" class="btn-primary flex-1 py-2">
                    <i class="fas fa-check mr-2"></i>Apply &amp; Upload
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Delete Confirmation Modal -->
<div id="deleteModal" class="modal-overlay">
    <div class="modal-box" style="max-width:400px;">
        <div class="p-6 text-center">
            <div class="w-14 h-14 mx-auto mb-4 bg-red-500/10 rounded-full flex items-center justify-center border border-red-500/20">
                <svg class="w-7 h-7 text-red-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
            </div>
            <h3 class="text-white font-bold text-lg mb-2">Delete Member</h3>
            <p class="text-slate-400 text-sm mb-6">Are you sure you want to permanently delete <strong id="deleteMemberName" class="text-white"></strong>? This cannot be undone.</p>
            <div class="flex gap-3">
                <button id="cancelDelete" class="btn-ghost flex-1 py-3">Cancel</button>
                <button id="confirmDelete" class="btn-danger flex-1 py-3" style="background:rgba(239,68,68,0.25);font-size:14px;">Delete</button>
            </div>
        </div>
    </div>
</div>

<!-- Change Password Modal -->
<div id="changePasswordModal" class="modal-overlay">
    <div class="modal-box" style="max-width:400px;">
        <div class="modal-header">
            <h3 class="text-white font-bold text-lg">Change Password</h3>
            <button class="modal-close" data-close="changePasswordModal">&times;</button>
        </div>
        <div class="modal-body">
            <form id="changePasswordForm" class="space-y-4">
                <input type="hidden" id="changePasswordMemberId" name="member_id">
                <div>
                    <label class="modal-label">New Password</label>
                    <input type="password" id="newPassword" name="new_password" class="dark-input" required minlength="6">
                </div>
                <div>
                    <label class="modal-label">Confirm Password</label>
                    <input type="password" id="confirmPassword" name="confirm_password" class="dark-input" required minlength="6">
                </div>
                <button type="submit" class="btn-primary w-full py-3">
                    <i class="fas fa-save mr-2"></i>Change Password
                </button>
            </form>
        </div>
    </div>
</div>

<!-- ===================== JAVASCRIPT ===================== -->
<script>
    // Member data JSON for client-side operations
    const members = <?php echo json_encode($members); ?>;
    const isAdmin = <?php echo $is_admin ? 'true' : 'false'; ?>;
    const memberTypeOptions = <?php echo json_encode($member_type_options); ?>;
    const roleOptions = <?php echo json_encode($role_options); ?>;
    const beltColorOptions = <?php echo json_encode($belt_color_options); ?>;
    const membershipPlansQuick = <?php echo json_encode($membership_plans_quick); ?>;
    const kidsSiblingUserIds = <?php echo json_encode($kids_sibling_user_ids); ?>;
    let quickPlanMemberId = null;

    function populateQuickPlanSelect(currentPlanName) {
        const sel = document.getElementById('quickPlanSelect');
        if (!sel) return;
        sel.innerHTML = '';
        if (!membershipPlansQuick.length) {
            const o = document.createElement('option');
            o.value = '';
            o.textContent = 'No plans in database';
            sel.appendChild(o);
            sel.disabled = true;
            return;
        }
        sel.disabled = false;
        let matched = false;
        membershipPlansQuick.forEach((p) => {
            const opt = document.createElement('option');
            opt.value = String(p.id);
            const cat = p.category ? String(p.category) : '';
            const isSibling = kidsSiblingUserIds.includes(Number(quickPlanMemberId));
            const listPrice = Math.round(Number(p.price) || 0);
            const discountNames = ['Unlimited Classes', '3 Classes Per Week', 'Unlimited Classes + Competition Team', '3 Classes Per Week + Competition Team'];
            const discounted = isSibling && discountNames.includes(p.plan_name);
            const charge = discounted ? Math.max(0, listPrice - 500) : listPrice;
            const kidNotes = {
                'Unlimited Classes': 'unlimited',
                '3 Classes Per Week': '3 classes/week only',
                'Unlimited Classes + Competition Team': 'unlimited + comp team add-on',
                '3 Classes Per Week + Competition Team': '3 classes/week only + comp team add-on',
                'Competition Team': 'add-on +1000, not a full plan',
            };
            let priceNote = '';
            if (kidNotes[p.plan_name]) {
                let note = kidNotes[p.plan_name];
                if (parseInt(p.duration_days, 10) === 90) {
                    note = p.plan_name === 'Competition Team' ? 'add-on NT$1000 x 3 months' : (note + ', 3 months');
                }
                priceNote = ' · NT$' + charge.toLocaleString() + ' · ' + note;
                if (discounted) priceNote += ' (sibling −500, was ' + listPrice.toLocaleString() + ')';
            }
            opt.textContent = p.plan_name + (cat ? ' · ' + cat : '') + ' (' + p.duration_days + 'd)' + priceNote;
            if (currentPlanName && p.plan_name === currentPlanName) {
                opt.selected = true;
                matched = true;
            }
            sel.appendChild(opt);
        });
        if (!matched && sel.options.length) sel.selectedIndex = 0;
    }

    document.querySelectorAll('.membership-cell').forEach((cell) => {
        cell.addEventListener('dblclick', (e) => {
            e.preventDefault();
            e.stopPropagation();
            const row = cell.closest('tr.member-row');
            if (!row) return;
            quickPlanMemberId = row.dataset.memberId;
            const nameEl = row.querySelector('.text-white.font-semibold');
            const nameSpan = document.getElementById('quickPlanMemberName');
            if (nameSpan) nameSpan.textContent = nameEl ? nameEl.textContent : '';
            populateQuickPlanSelect(cell.dataset.currentPlan || '');
            openModal('quickPlanModal');
        });
    });

    const quickPlanForm = document.getElementById('quickPlanForm');
    if (quickPlanForm) {
        quickPlanForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            const sel = document.getElementById('quickPlanSelect');
            if (!quickPlanMemberId || !sel || sel.disabled || !sel.value) {
                showNotif('Select a plan.', 'warning');
                return;
            }
            const fd = new FormData();
            fd.append('user_id', quickPlanMemberId);
            fd.append('plan_id', sel.value);
            try {
                const r = await fetch('assign_member_plan_quick.php', { method: 'POST', body: fd });
                const j = await r.json();
                if (r.ok && j.success) {
                    showNotif(j.message || 'Plan assigned.', 'success');
                    closeModal('quickPlanModal');
                    setTimeout(saveScrollAndReload, 600);
                } else {
                    showNotif(j.message || 'Could not assign plan.', 'error');
                }
            } catch {
                showNotif('Network error.', 'error');
            }
        });
    }

    /* ---- Notification ---- */
    function showNotif(message, type = 'info') {
        const container = document.getElementById('notifContainer');
        const el = document.createElement('div');
        el.className = `notif notif-${type}`;
        const icons = { success:'check-circle', error:'exclamation-circle', info:'info-circle', warning:'exclamation-triangle' };
        el.innerHTML = `<i class="fas fa-${icons[type]||'info-circle'}"></i><span>${message}</span>`;
        container.appendChild(el);
        requestAnimationFrame(() => el.classList.add('show'));
        setTimeout(() => { el.classList.remove('show'); setTimeout(() => el.remove(), 300); }, 4000);
    }

    /* ---- Modal helpers ---- */
    function openModal(id)  { document.getElementById(id).classList.add('show'); }
    function closeModal(id) { document.getElementById(id).classList.remove('show'); }

    // Close on backdrop click or data-close button
    document.querySelectorAll('.modal-overlay').forEach(overlay => {
        overlay.addEventListener('click', e => { if (e.target === overlay) overlay.classList.remove('show'); });
    });
    document.querySelectorAll('[data-close]').forEach(btn => {
        btn.addEventListener('click', () => closeModal(btn.dataset.close));
    });

    /* ---- Live search (client-side) ---- */
    const liveSearch = document.getElementById('liveSearch');
    const memberTbody = document.getElementById('memberTbody');
    const noResults = document.getElementById('noResults');
    const memberCount = document.getElementById('memberCount');

    if (liveSearch && memberTbody) {
        liveSearch.addEventListener('input', runClientFilter);
    }

    function runClientFilter() {
        const term = liveSearch ? liveSearch.value.toLowerCase().trim() : '';
        const rows = memberTbody ? memberTbody.querySelectorAll('tr.member-row') : [];
        let visible = 0;

        rows.forEach(row => {
            const name  = row.dataset.name  || '';
            const email = row.dataset.email || '';
            const match = !term || name.includes(term) || email.includes(term);
            row.style.display = match ? '' : 'none';
            if (match) visible++;
        });

        if (memberCount) memberCount.textContent = visible;
        if (noResults) noResults.classList.toggle('hidden', visible > 0);
    }

    /* ---- Add Member ---- */
    document.getElementById('addMemberBtn').addEventListener('click', () => openModal('addMemberModal'));

    function syncAddLoginMethodUI() {
        const usernameMode = document.getElementById('addLoginMethodUsername')?.checked;
        const passwordGroup = document.getElementById('addPasswordGroup');
        const usernameGroup = document.getElementById('addUsernameGroup');
        const emailInput = document.getElementById('addEmail');
        const emailHint = document.getElementById('addEmailHint');
        if (!passwordGroup || !usernameGroup) return;
        passwordGroup.classList.toggle('hidden', !!usernameMode);
        usernameGroup.classList.toggle('hidden', !usernameMode);
        if (emailHint) emailHint.classList.toggle('hidden', !usernameMode);
        if (emailInput) emailInput.required = !usernameMode;
    }

    document.getElementById('addLoginMethodPassword')?.addEventListener('change', syncAddLoginMethodUI);
    document.getElementById('addLoginMethodUsername')?.addEventListener('change', syncAddLoginMethodUI);
    syncAddLoginMethodUI();

    document.getElementById('addMemberForm').addEventListener('submit', async function(e) {
        e.preventDefault();
        const usernameMode = document.getElementById('addLoginMethodUsername')?.checked;
        const emailInput = document.getElementById('addEmail');
        const usernameInput = document.getElementById('addUsername');
        if (usernameMode) {
            if (!usernameInput?.value.trim()) {
                showNotif('Please enter a username.', 'error');
                return;
            }
        } else if (emailInput && !emailInput.value.trim()) {
            showNotif('Please enter an email address.', 'error');
            return;
        }
        const formData = new FormData(this);
        try {
            const res = await fetch('add_member_handler.php', { method:'POST', body:formData });
            const data = await res.json();
            if (data.success) {
                showNotif(data.message, 'success');
                closeModal('addMemberModal');
                setTimeout(saveScrollAndReload, 1500);
            } else {
                showNotif(data.message || 'Failed to add member.', 'error');
            }
        } catch { showNotif('Network error. Please try again.', 'error'); }
    });

    /* ---- Edit Member ---- */
    document.querySelectorAll('.edit-member-btn').forEach(btn => {
        btn.addEventListener('click', e => {
            e.stopPropagation();
            const id = btn.dataset.memberId;
            const m = members.find(x => x.id == id);
            if (!m) return;
            document.getElementById('editMemberId').value   = m.id;
            document.getElementById('editFirstName').value  = m.first_name;
            document.getElementById('editLastName').value   = m.last_name;
            document.getElementById('editEmail').value      = m.email;
            document.getElementById('editPhone').value      = m.phone_number || '';
            document.getElementById('editMemberType').value = m.member_type || 'adult';
            document.getElementById('editRole').value       = m.role || 'member';
            document.getElementById('editBeltColor').value  = m.belt_color || '';
            document.getElementById('editLanguage').value   = m.default_language || 'en';
            if (isAdmin) {
                const editUsername = document.getElementById('editUsername');
                const editNonPaying = document.getElementById('editNonPaying');
                if (editUsername) editUsername.value = m.username || '';
                if (editNonPaying) editNonPaying.checked = String(m.is_non_paying) === '1';
            }
            // Set avatar preview
            const rawPic = m.profile_picture_url || '';
            document.getElementById('editAvatarPreview').src = rawPic
                ? (rawPic.startsWith('http') ? rawPic : '/' + rawPic)
                : `https://ui-avatars.com/api/?name=${encodeURIComponent((m.first_name||'') + ' ' + (m.last_name||''))}&background=1e1e2e&color=a78bfa&size=144`;
            document.getElementById('editAvatarFileInput').value = '';
            openModal('editMemberModal');
        });
    });

    document.getElementById('editMemberForm').addEventListener('submit', async function(e) {
        e.preventDefault();
        const formData = new FormData(this);
        const memberId = formData.get('member_id');
        const fields   = ['first_name','last_name','email','phone_number','member_type','role','belt_color','default_language'];
        if (isAdmin) {
            fields.push('username', 'is_non_paying');
        }
        let ok = 0;
        let lastError = '';
        for (const field of fields) {
            let val = formData.get(field);
            if (field === 'is_non_paying') {
                val = document.getElementById('editNonPaying')?.checked ? '1' : '0';
            }
            if (field === 'username' && (val === null || val === '')) {
                val = '';
            }
            if (val !== null) {
                try {
                    const d = new FormData();
                    d.append('user_id', memberId);
                    d.append('field', field);
                    d.append('value', val);
                    const r = await fetch('update_member_field.php', { method:'POST', body:d });
                    const j = await r.json();
                    if (r.ok && j.success) ok++;
                    else lastError = j.message || lastError;
                } catch {
                    lastError = 'Network error.';
                }
            }
        }
        if (ok > 0) {
            showNotif('Member updated successfully!', 'success');
            closeModal('editMemberModal');
            setTimeout(saveScrollAndReload, 1500);
        } else {
            showNotif(lastError || 'Failed to update member.', 'error');
        }
    });

    /* ---- Change Password ---- */
    document.getElementById('changePasswordBtn').addEventListener('click', function() {
        const id = document.getElementById('editMemberId').value;
        if (!id) { showNotif('No member selected.', 'error'); return; }
        document.getElementById('changePasswordMemberId').value = id;
        document.getElementById('changePasswordForm').reset();
        openModal('changePasswordModal');
    });

    document.getElementById('changePasswordForm').addEventListener('submit', async function(e) {
        e.preventDefault();
        const np = document.getElementById('newPassword').value;
        const cp = document.getElementById('confirmPassword').value;
        const id = document.getElementById('changePasswordMemberId').value;
        if (np !== cp) { showNotif('Passwords do not match.', 'error'); return; }
        if (np.length < 6) { showNotif('Password must be at least 6 characters.', 'error'); return; }
        try {
            const d = new FormData();
            d.append('user_id', id);
            d.append('new_password', np);
            const r = await fetch('change_member_password.php', { method:'POST', body:d });
            const j = await r.json();
            if (r.ok && j.success) {
                showNotif('Password changed!', 'success');
                closeModal('changePasswordModal');
            } else {
                showNotif(j.message || 'Failed to change password.', 'error');
            }
        } catch { showNotif('Network error.', 'error'); }
    });

    /* ---- Delete Member ---- */
    document.querySelectorAll('.delete-member-btn').forEach(btn => {
        btn.addEventListener('click', e => {
            e.stopPropagation();
            document.getElementById('deleteMemberName').textContent = btn.dataset.memberName;
            document.getElementById('confirmDelete').dataset.memberId = btn.dataset.memberId;
            openModal('deleteModal');
        });
    });

    document.getElementById('cancelDelete').addEventListener('click', () => closeModal('deleteModal'));

    document.getElementById('confirmDelete').addEventListener('click', async function() {
        const id = this.dataset.memberId;
        try {
            const d = new FormData();
            d.append('user_id', id);
            const r = await fetch('delete_member_handler.php', { method:'POST', body:d });
            const text = await r.text();
            let j = {};
            try { j = JSON.parse(text); } catch { j = { message: text.replace(/<[^>]+>/g, ' ').replace(/\s+/g, ' ').trim().slice(0, 180) }; }
            if (r.ok && j.status !== 'error') {
                showNotif('Member deleted.', 'success');
                closeModal('deleteModal');
                setTimeout(saveScrollAndReload, 1500);
            } else {
                showNotif(j.message || 'Failed to delete.', 'error');
            }
        } catch { showNotif('Network error.', 'error'); }
    });

    /* ---- Academy filter (client-side secondary filter) ---- */
    const academyFilter = document.getElementById('academyFilter');
    if (academyFilter && memberTbody) {
        academyFilter.addEventListener('change', () => {
            const val = academyFilter.value;
            const rows = memberTbody.querySelectorAll('tr.member-row');
            let visible = 0;
            rows.forEach(row => {
                const match = !val || row.dataset.academy === val;
                if (!match) { row.style.display = 'none'; return; }
                // also respect live search
                const term = liveSearch ? liveSearch.value.toLowerCase().trim() : '';
                const nameMatch = !term || row.dataset.name.includes(term) || (row.dataset.email||'').includes(term);
                row.style.display = nameMatch ? '' : 'none';
                if (nameMatch) visible++;
            });
            if (memberCount) memberCount.textContent = visible;
            if (noResults) noResults.classList.toggle('hidden', visible > 0);
        });
    }

    /* ---- Scroll position restore ---- */
    (function() {
        const key = 'memberListScrollY';
        const saved = sessionStorage.getItem(key);
        if (saved !== null) {
            window.scrollTo(0, parseInt(saved, 10));
            sessionStorage.removeItem(key);
        }
    })();

    function saveScrollAndReload() {
        sessionStorage.setItem('memberListScrollY', window.scrollY);
        location.reload();
    }

    /* ============================================================
       AVATAR CROP & UPLOAD
       - editAvatarInput  : triggered from Edit Member modal
       - tableAvatarInput : triggered by double-clicking a table row avatar
    ============================================================ */

    // File inputs — editAvatarFileInput is a static element in the edit modal HTML
    const editAvatarInput  = document.getElementById('editAvatarFileInput');

    const tableAvatarInput  = document.createElement('input');
    tableAvatarInput.type   = 'file';
    tableAvatarInput.accept = 'image/*';
    tableAvatarInput.style.display = 'none';
    document.body.appendChild(tableAvatarInput);

    // Crop state
    const crop = {
        img: null, scale: 1, baseScale: 1,
        offsetX: 0, offsetY: 0,
        isDragging: false, lastX: 0, lastY: 0,
        userId: null,
        onSuccess: null   // callback after successful upload
    };

    window.openAvatarPicker = function(userId, wrapEl) {
        crop.userId   = userId;
        crop.onSuccess = (newSrc) => {
            wrapEl.querySelector('img').src = newSrc;
        };
        tableAvatarInput.value = '';
        tableAvatarInput.click();
    }

    function loadImageIntoCropper(file, userId, onSuccess) {
        const reader = new FileReader();
        reader.onload = function(e) {
            const img = new Image();
            img.onload = function() {
                const canvas = document.getElementById('cropCanvas');
                const S = canvas.width; // 300
                const base = Math.max(S / img.width, S / img.height);
                crop.img       = img;
                crop.baseScale = base;
                crop.scale     = base;
                crop.offsetX   = (S - img.width  * base) / 2;
                crop.offsetY   = (S - img.height * base) / 2;
                crop.userId    = userId;
                crop.onSuccess = onSuccess;
                document.getElementById('cropZoom').value = 1;
                drawCrop();
                openModal('avatarCropModal');
            };
            img.src = e.target.result;
        };
        reader.readAsDataURL(file);
    }

    // Wire edit modal input
    editAvatarInput.addEventListener('change', function() {
        const file = this.files[0];
        if (!file) return;
        const userId = document.getElementById('editMemberId').value;
        loadImageIntoCropper(file, userId, (newSrc) => {
            document.getElementById('editAvatarPreview').src = newSrc;
            const wrap = document.querySelector(`.avatar-wrap[data-uid="${userId}"]`);
            if (wrap) wrap.querySelector('img').src = newSrc;
        });
    });

    // Wire table double-click input
    tableAvatarInput.addEventListener('change', function() {
        const file = this.files[0];
        if (!file) return;
        loadImageIntoCropper(file, crop.userId, crop.onSuccess);
    });

    /* ---- Draw cropper canvas ---- */
    function drawCrop() {
        const canvas = document.getElementById('cropCanvas');
        const ctx = canvas.getContext('2d');
        const S = canvas.width;
        ctx.clearRect(0, 0, S, S);

        if (crop.img) {
            ctx.drawImage(crop.img,
                crop.offsetX, crop.offsetY,
                crop.img.width  * crop.scale,
                crop.img.height * crop.scale
            );
        }

        // Darken outside the circle
        ctx.save();
        ctx.fillStyle = 'rgba(0,0,0,0.60)';
        ctx.beginPath();
        ctx.rect(0, 0, S, S);
        ctx.arc(S / 2, S / 2, S / 2 - 1, 0, Math.PI * 2, true);
        ctx.fill('evenodd');
        ctx.restore();

        // Circle border
        ctx.save();
        ctx.strokeStyle = '#7c3aed';
        ctx.lineWidth = 2;
        ctx.beginPath();
        ctx.arc(S / 2, S / 2, S / 2 - 1, 0, Math.PI * 2);
        ctx.stroke();
        ctx.restore();
    }

    /* ---- Drag ---- */
    const cropCanvas = document.getElementById('cropCanvas');

    cropCanvas.addEventListener('mousedown', e => {
        crop.isDragging = true;
        crop.lastX = e.clientX; crop.lastY = e.clientY;
        cropCanvas.style.cursor = 'grabbing';
    });
    window.addEventListener('mousemove', e => {
        if (!crop.isDragging) return;
        crop.offsetX += e.clientX - crop.lastX;
        crop.offsetY += e.clientY - crop.lastY;
        crop.lastX = e.clientX; crop.lastY = e.clientY;
        drawCrop();
    });
    window.addEventListener('mouseup', () => { crop.isDragging = false; cropCanvas.style.cursor = 'grab'; });

    // Touch drag
    cropCanvas.addEventListener('touchstart', e => {
        crop.isDragging = true;
        crop.lastX = e.touches[0].clientX; crop.lastY = e.touches[0].clientY;
        e.preventDefault();
    }, { passive: false });
    window.addEventListener('touchmove', e => {
        if (!crop.isDragging) return;
        crop.offsetX += e.touches[0].clientX - crop.lastX;
        crop.offsetY += e.touches[0].clientY - crop.lastY;
        crop.lastX = e.touches[0].clientX; crop.lastY = e.touches[0].clientY;
        drawCrop(); e.preventDefault();
    }, { passive: false });
    window.addEventListener('touchend', () => { crop.isDragging = false; });

    /* ---- Zoom slider ---- */
    document.getElementById('cropZoom').addEventListener('input', function() {
        if (!crop.img) return;
        const S = cropCanvas.width;
        const newScale = crop.baseScale * parseFloat(this.value);
        const cx = S / 2, cy = S / 2;
        crop.offsetX = cx - (cx - crop.offsetX) * (newScale / crop.scale);
        crop.offsetY = cy - (cy - crop.offsetY) * (newScale / crop.scale);
        crop.scale   = newScale;
        drawCrop();
    });

    /* ---- Scroll to zoom ---- */
    cropCanvas.addEventListener('wheel', e => {
        e.preventDefault();
        if (!crop.img) return;
        const S = cropCanvas.width;
        const delta   = e.deltaY < 0 ? 1.06 : 0.94;
        const maxScale = crop.baseScale * 4;
        const newScale = Math.max(crop.baseScale, Math.min(maxScale, crop.scale * delta));
        const cx = S / 2, cy = S / 2;
        crop.offsetX = cx - (cx - crop.offsetX) * (newScale / crop.scale);
        crop.offsetY = cy - (cy - crop.offsetY) * (newScale / crop.scale);
        crop.scale   = newScale;
        document.getElementById('cropZoom').value = newScale / crop.baseScale;
        drawCrop();
    }, { passive: false });

    /* ---- Cancel crop ---- */
    function closeCropModal() {
        closeModal('avatarCropModal');
        editAvatarInput.value  = '';
        tableAvatarInput.value = '';
    }
    document.getElementById('cropCancelBtn').addEventListener('click', closeCropModal);
    document.getElementById('cropModalClose').addEventListener('click', closeCropModal);

    /* ---- Confirm: crop → compress → upload ---- */
    document.getElementById('cropConfirmBtn').addEventListener('click', async function() {
        if (!crop.img || !crop.userId) return;

        const S  = cropCanvas.width;
        const OUT = 400; // output px (square)
        const sf  = OUT / S;

        // Draw circular-clipped output
        const out = document.createElement('canvas');
        out.width = out.height = OUT;
        const octx = out.getContext('2d');
        octx.beginPath();
        octx.arc(OUT / 2, OUT / 2, OUT / 2, 0, Math.PI * 2);
        octx.clip();
        octx.drawImage(
            crop.img,
            crop.offsetX * sf, crop.offsetY * sf,
            crop.img.width  * crop.scale * sf,
            crop.img.height * crop.scale * sf
        );

        // Compress to under 1 MB
        let quality = 0.92;
        let blob;
        do {
            blob = await new Promise(res => out.toBlob(res, 'image/jpeg', quality));
            quality -= 0.08;
        } while (blob && blob.size > 1024 * 1024 && quality > 0.10);

        if (!blob) { showNotif('Failed to process image.', 'error'); return; }

        // Upload
        const btn = this;
        btn.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i>Uploading…';
        btn.disabled  = true;

        const fd = new FormData();
        fd.append('user_id', crop.userId);
        fd.append('profile_picture', blob, 'profile.jpg');

        try {
            const res  = await fetch('update_profile_picture.php', { method: 'POST', body: fd });
            const text = await res.text();
            let json;
            try { json = JSON.parse(text); }
            catch { showNotif('Server error: ' + text.replace(/<[^>]+>/g,'').trim().substring(0,120), 'error'); return; }
            if (json.success) {
                const newSrc = '/' + json.new_url + '?t=' + Date.now();
                if (typeof crop.onSuccess === 'function') crop.onSuccess(newSrc);
                showNotif('Profile picture updated!', 'success');
                closeModal('avatarCropModal');
            } else {
                showNotif(json.message || 'Upload failed.', 'error');
            }
        } catch(err) {
            showNotif('Network error: ' + (err.message || err), 'error');
        } finally {
            btn.innerHTML = '<i class="fas fa-check mr-2"></i>Apply & Upload';
            btn.disabled  = false;
            editAvatarInput.value  = '';
            tableAvatarInput.value = '';
        }
    });
</script>
<script src="admin_i18n.js"></script>
</body>
</html>