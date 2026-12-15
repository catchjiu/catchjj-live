<?php
// Submitted Payments — member payment submissions by month
require_once "../db_config.php";
session_start();
require_once "admin_auth.php";
require_once "../includes/payment_notification_helpers.php";
require_once "../includes/kids_billing_helpers.php";
requireAdminAccess(["admin"]);

if (isset($_GET['member_search'])) {
    header('Content-Type: application/json');
    $members = [];
    try {
        $term = '%' . trim($_GET['member_search']) . '%';
        $search_sql = "SELECT u.id,
                              CONCAT(u.first_name, ' ', u.last_name) AS name,
                              u.email,
                              u.old_card,
                              u.member_type,
                              am.membership_type,
                              am.start_date,
                              am.end_date,
                              am.id AS membership_id
                       FROM users u
                       LEFT JOIN active_memberships am ON am.id = (
                           SELECT am2.id
                           FROM active_memberships am2
                           WHERE am2.user_id = u.id AND am2.end_date >= CURDATE()
                           ORDER BY am2.end_date DESC
                           LIMIT 1
                       )
                       WHERE u.role IN ('member', 'coach')
                         AND (
                             u.first_name LIKE ?
                             OR u.last_name LIKE ?
                             OR CONCAT(u.first_name, ' ', u.last_name) LIKE ?
                             OR u.email LIKE ?
                             OR u.old_card LIKE ?
                         )
                       ORDER BY u.last_name, u.first_name
                       LIMIT 10";
        $search_stmt = mysqli_prepare($link, $search_sql);
        if (!$search_stmt) {
            throw new RuntimeException('Search prepare failed: ' . mysqli_error($link));
        }
        mysqli_stmt_bind_param($search_stmt, 'sssss', $term, $term, $term, $term, $term);
        if (!mysqli_stmt_execute($search_stmt)) {
            throw new RuntimeException('Search execute failed: ' . mysqli_stmt_error($search_stmt));
        }
        $members = db_stmt_fetch_all_assoc($search_stmt);
        mysqli_stmt_close($search_stmt);
    } catch (Throwable $e) {
        error_log('submitted_payments member_search: ' . $e->getMessage());
        http_response_code(500);
        echo json_encode(['error' => 'Search failed']);
        mysqli_close($link);
        exit;
    }
    echo json_encode($members);
    mysqli_close($link);
    exit;
}

ensurePaymentAdminViewedColumn($link);

function parse_submitted_payment_start_date($notes) {
    $parsed = parseSubmittedPaymentNotes($notes);
    return $parsed['payment_from'];
}

function submitted_payment_confirm_payload(array $sub) {
    $requested_type = trim((string)($sub['confirmed_membership_type'] ?? ''));
    $requested_end = trim((string)($sub['confirmed_end_date'] ?? ''));
    $requested_start = parse_submitted_payment_start_date($sub['notes'] ?? '');

    return [
        'payment_id' => (int)($sub['id'] ?? 0),
        'user_id' => (int)($sub['user_id'] ?? 0),
        'user_name' => trim(($sub['first_name'] ?? '') . ' ' . ($sub['last_name'] ?? '')),
        'membership_id' => !empty($sub['membership_id']) ? (int)$sub['membership_id'] : null,
        'membership_type' => $requested_type !== '' ? $requested_type : ($sub['membership_type'] ?? ''),
        'start_date' => $requested_start ?: ($sub['start_date'] ?? date('Y-m-d')),
        'end_date' => $requested_end !== '' ? $requested_end : ($sub['end_date'] ?? ''),
        'payment_amount' => (float)($sub['payment_amount'] ?? 0),
        'payment_method' => $sub['payment_method'] ?? '',
    ];
}

$selected_month = $_GET["month"] ?? date("Y-m");
if (!preg_match('/^\d{4}-\d{2}$/', $selected_month)) {
    $selected_month = date("Y-m");
}

$search = $_GET["search"] ?? "";
$status_filter = $_GET["status"] ?? "";
$method_filter = $_GET["method"] ?? "";

$prev_month = date("Y-m", strtotime($selected_month . "-01 -1 month"));
$next_month = date("Y-m", strtotime($selected_month . "-01 +1 month"));
$month_label = date("F Y", strtotime($selected_month . "-01"));

$user_methods = getSubmittedPaymentMethods();

$sql = "SELECT
            ph.id,
            ph.user_id,
            ph.payment_method,
            ph.payment_amount,
            ph.payment_date,
            ph.payment_status,
            ph.notes,
            ph.admin_viewed_at,
            ph.created_at,
            ph.confirmed_membership_type,
            ph.confirmed_end_date,
            u.first_name,
            u.last_name,
            u.email,
            u.phone_number,
            u.old_card,
            u.member_type,
            u.profile_picture_url,
            am.membership_type,
            am.payment_status AS membership_payment_status,
            am.start_date,
            am.end_date,
            am.id AS membership_id
        FROM payment_history ph
        INNER JOIN users u ON u.id = ph.user_id
        LEFT JOIN active_memberships am ON am.user_id = u.id AND am.end_date >= CURDATE()
        WHERE DATE_FORMAT(ph.payment_date, '%Y-%m') = ?
          AND ph.payment_method IN ('Line Pay', 'Cash', 'Bank Transfer')";

$params = [$selected_month];
$types = "s";

if (!empty($search)) {
    $sql .= " AND (u.first_name LIKE ? OR u.last_name LIKE ? OR u.email LIKE ? OR u.old_card LIKE ?)";
    $search_param = "%$search%";
    $params[] = $search_param;
    $params[] = $search_param;
    $params[] = $search_param;
    $params[] = $search_param;
    $types .= "ssss";
}

if (!empty($status_filter)) {
    $sql .= " AND ph.payment_status = ?";
    $params[] = $status_filter;
    $types .= "s";
}

if (!empty($method_filter) && in_array($method_filter, $user_methods, true)) {
    $sql .= " AND ph.payment_method = ?";
    $params[] = $method_filter;
    $types .= "s";
}

$sql .= " GROUP BY ph.id ORDER BY ph.payment_date DESC, ph.id DESC";

$stmt = mysqli_prepare($link, $sql);
if (!empty($params)) {
    mysqli_stmt_bind_param($stmt, $types, ...$params);
}
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$submissions = mysqli_fetch_all($result, MYSQLI_ASSOC);
mysqli_stmt_close($stmt);

$total_count = count($submissions);
$pending_count = 0;
$completed_count = 0;
$unviewed_count = 0;
$total_amount = 0;
$pending_amount = 0;

foreach ($submissions as $row) {
    $amount = (float)($row["payment_amount"] ?? 0);
    $total_amount += $amount;
    if ($row["payment_status"] === "pending") {
        $pending_count++;
        $pending_amount += $amount;
        if (empty($row["admin_viewed_at"])) {
            $unviewed_count++;
        }
    } elseif ($row["payment_status"] === "completed") {
        $completed_count++;
    }
}

ensureKidsBillingPlans($link);
$plans_sql = "SELECT plan_name, category, price, duration_days, class_pass, description
              FROM membership_plans ORDER BY category, price";
$plans_result = mysqli_query($link, $plans_sql);
$available_plans = [];
while ($plan = mysqli_fetch_assoc($plans_result)) {
    $available_plans[] = $plan;
}

mysqli_close($link);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Submitted Payments — Catch JJ Admin</title>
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
        .btn-primary { background:#7c3aed; color:#fff; border:none; border-radius:8px; padding:8px 18px; font-size:13px; font-weight:600; cursor:pointer; transition:background .15s; text-decoration:none; display:inline-flex; align-items:center; }
        .btn-primary:hover { background:#6d28d9; }
        .btn-ghost { background:rgba(255,255,255,0.06); color:#94a3b8; border:1px solid rgba(255,255,255,0.08); border-radius:8px; padding:8px 18px; font-size:13px; font-weight:600; cursor:pointer; transition:all .15s; text-decoration:none; display:inline-flex; align-items:center; }
        .btn-ghost:hover { background:rgba(255,255,255,0.10); color:#e2e8f0; }
        .btn-danger { background:rgba(239,68,68,0.12); color:#f87171; border:1px solid rgba(239,68,68,0.2); border-radius:8px; padding:6px 12px; font-size:12px; font-weight:600; cursor:pointer; text-decoration:none; display:inline-flex; align-items:center; }
        .btn-sm { padding:5px 12px; font-size:12px; border-radius:6px; }
        .btn-emerald { background:rgba(16,185,129,0.12); color:#34d399; border:1px solid rgba(16,185,129,0.2); border-radius:8px; padding:6px 12px; font-size:12px; font-weight:600; cursor:pointer; }
        .chip { display:inline-flex; align-items:center; gap:6px; padding:6px 14px; border-radius:8px; font-size:13px; font-weight:600; cursor:pointer; border:1px solid rgba(255,255,255,0.08); background:rgba(255,255,255,0.04); color:#94a3b8; transition:all .18s; white-space:nowrap; text-decoration:none; }
        .chip.active { background:#7c3aed; color:#fff; border-color:#7c3aed; }
        .badge { display:inline-flex; align-items:center; padding:3px 8px; border-radius:6px; font-size:11px; font-weight:700; white-space:nowrap; }
        .badge-completed { background:rgba(16,185,129,0.15); color:#34d399; }
        .badge-pending   { background:rgba(245,158,11,0.15); color:#fbbf24; }
        .badge-failed    { background:rgba(239,68,68,0.15); color:#f87171; }
        .badge-new       { background:rgba(124,58,237,0.15); color:#a78bfa; }
        .badge-adult     { background:rgba(59,130,246,0.15); color:#60a5fa; }
        .badge-child     { background:rgba(245,158,11,0.15); color:#fbbf24; }
        .badge-girls     { background:rgba(236,72,153,0.15); color:#f472b6; }
        .badge-none      { background:rgba(107,114,128,0.15); color:#9ca3af; }
        .stat-card { background:#111115; border:1px solid rgba(255,255,255,0.06); border-radius:12px; padding:16px 20px; }
        tr:hover td { background: rgba(255,255,255,0.02); }
        th { background: #0c0c10; }
        #notifContainer { position:fixed; top:16px; right:16px; z-index:9999; display:flex; flex-direction:column; gap:8px; }
        .notif { display:flex; align-items:center; gap:10px; padding:12px 18px; border-radius:10px; font-size:13px; font-weight:600; box-shadow:0 8px 32px rgba(0,0,0,.5); transform:translateX(120%); transition:transform .25s cubic-bezier(.34,1.56,.64,1); min-width:260px; }
        .notif.show { transform:translateX(0); }
        .notif-success { background:#052e16; border:1px solid #166534; color:#4ade80; }
        .notif-error   { background:#1f0a0a; border:1px solid #7f1d1d; color:#f87171; }
        .row-unviewed { background: rgba(16,185,129,0.04); }
        .modal-overlay { position:fixed; inset:0; background:rgba(0,0,0,0.80); backdrop-filter:blur(4px); z-index:50; display:flex; align-items:center; justify-content:center; padding:16px; }
        .modal-overlay.hidden { display:none !important; pointer-events:none; }
        .modal-box { background:#111115; border:1px solid rgba(255,255,255,0.08); border-radius:16px; width:100%; max-width:480px; max-height:90vh; display:flex; flex-direction:column; overflow:hidden; }
        .modal-header { display:flex; align-items:center; justify-content:space-between; padding:20px 24px; border-bottom:1px solid rgba(255,255,255,0.06); }
        .modal-body { padding:24px; overflow-y:auto; }
        .modal-label { display:block; font-size:12px; font-weight:600; color:#6b7280; margin-bottom:6px; text-transform:uppercase; letter-spacing:.04em; }
        .modal-close { background:none; border:none; color:#6b7280; font-size:20px; cursor:pointer; line-height:1; padding:4px; }
        .modal-close:hover { color:#e2e8f0; }
    </style>
</head>
<body class="min-h-screen">

<div id="notifContainer"></div>

<nav class="top-nav sticky top-0 z-40 flex items-center justify-between px-4 sm:px-6 py-3">
    <div class="flex items-center gap-3">
        <a href="admin_dashboard.php" class="flex items-center gap-2 text-slate-400 hover:text-white transition-colors text-sm font-medium">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
            <span class="hidden sm:inline" data-en="Dashboard" data-zh="仪表盘">Dashboard</span>
        </a>
        <span class="text-slate-700">/</span>
        <span class="text-white font-semibold text-sm" data-en="Submitted Payments" data-zh="已提交付款">Submitted Payments</span>
    </div>
    <div class="flex items-center gap-2">
        <button onclick="CatchI18n.toggle()" class="i18n-toggle-btn btn-ghost btn-sm">中文</button>
        <a href="payment_management.php" class="btn-ghost btn-sm flex items-center gap-2">
            <i class="fas fa-credit-card"></i> <span class="hidden sm:inline" data-en="Payments" data-zh="付款">Payments</span>
        </a>
        <a href="../logout.php" class="btn-danger btn-sm flex items-center gap-2">
            <i class="fas fa-sign-out-alt"></i> <span class="hidden sm:inline" data-en="Logout" data-zh="退出登录">Logout</span>
        </a>
    </div>
</nav>

<main class="max-w-screen-2xl mx-auto px-3 sm:px-6 py-5 sm:py-8 space-y-4 sm:space-y-6">

    <!-- Month navigation -->
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-xl sm:text-2xl font-bold text-white" data-en="Submitted Payments" data-zh="已提交付款">Submitted Payments</h1>
            <p class="text-sm text-slate-500 mt-1" data-en="Member payment submissions for review" data-zh="会员提交的付款，供审核">Member payment submissions for review</p>
        </div>
        <div class="flex items-center gap-2 flex-wrap justify-end">
            <button type="button" onclick="openSubmitPaymentModal()" class="btn-primary btn-sm flex items-center gap-1.5">
                <i class="fas fa-plus"></i> <span data-en="Add Payment" data-zh="添加付款">Add Payment</span>
            </button>
            <a href="?month=<?php echo $prev_month; ?><?php echo !empty($search) ? '&search=' . urlencode($search) : ''; ?><?php echo !empty($status_filter) ? '&status=' . urlencode($status_filter) : ''; ?><?php echo !empty($method_filter) ? '&method=' . urlencode($method_filter) : ''; ?>" class="btn-ghost btn-sm">
                <i class="fas fa-chevron-left"></i>
            </a>
            <span class="text-sm font-semibold text-white min-w-[120px] text-center"><?php echo $month_label; ?></span>
            <a href="?month=<?php echo $next_month; ?><?php echo !empty($search) ? '&search=' . urlencode($search) : ''; ?><?php echo !empty($status_filter) ? '&status=' . urlencode($status_filter) : ''; ?><?php echo !empty($method_filter) ? '&method=' . urlencode($method_filter) : ''; ?>" class="btn-ghost btn-sm" <?php echo $next_month > date('Y-m') ? 'style="opacity:0.35;pointer-events:none"' : ''; ?>>
                <i class="fas fa-chevron-right"></i>
            </a>
        </div>
    </div>

    <!-- Stats -->
    <div class="grid grid-cols-2 sm:grid-cols-5 gap-3">
        <div class="stat-card">
            <p class="text-[11px] text-slate-600 font-medium" data-en="Submissions" data-zh="提交数">Submissions</p>
            <p class="text-2xl font-bold text-white mt-1"><?php echo $total_count; ?></p>
        </div>
        <div class="stat-card">
            <p class="text-[11px] text-amber-600 font-medium" data-en="Pending" data-zh="待处理">Pending</p>
            <p class="text-2xl font-bold text-amber-400 mt-1"><?php echo $pending_count; ?></p>
        </div>
        <div class="stat-card">
            <p class="text-[11px] text-emerald-600 font-medium" data-en="Confirmed" data-zh="已确认">Confirmed</p>
            <p class="text-2xl font-bold text-emerald-400 mt-1"><?php echo $completed_count; ?></p>
        </div>
        <div class="stat-card">
            <p class="text-[11px] text-violet-500 font-medium" data-en="Unreviewed" data-zh="未查看">Unreviewed</p>
            <p class="text-2xl font-bold text-violet-400 mt-1"><?php echo $unviewed_count; ?></p>
        </div>
        <div class="stat-card col-span-2 sm:col-span-1">
            <p class="text-[11px] text-slate-600 font-medium" data-en="Total Amount" data-zh="总金额">Total Amount</p>
            <p class="text-2xl font-bold text-white mt-1">$<?php echo number_format($total_amount, 0); ?></p>
            <?php if ($pending_amount > 0): ?>
            <p class="text-[11px] text-amber-500 mt-0.5">$<?php echo number_format($pending_amount, 0); ?> pending</p>
            <?php endif; ?>
        </div>
    </div>

    <!-- Filters -->
    <div class="dark-card p-4 sm:p-5 space-y-3">
        <form method="GET" class="space-y-3">
            <div class="flex flex-wrap gap-2 sm:gap-3">
                <div class="relative flex-1 min-w-[160px]">
                    <i class="fas fa-search absolute left-3 top-1/2 -translate-y-1/2 text-slate-500 text-sm"></i>
                    <input type="text" name="search" value="<?php echo htmlspecialchars($search); ?>"
                           placeholder="Search name, email, or card…" class="dark-input pl-9">
                </div>
                <input type="month" name="month" value="<?php echo htmlspecialchars($selected_month); ?>" class="dark-input" style="width:auto;min-width:150px;flex-shrink:0;">
                <select name="status" class="dark-input" style="width:auto;min-width:130px;flex-shrink:0;">
                    <option value="">All Statuses</option>
                    <option value="pending"   <?php echo $status_filter === "pending"   ? "selected" : ""; ?>>Pending</option>
                    <option value="completed" <?php echo $status_filter === "completed" ? "selected" : ""; ?>>Confirmed</option>
                    <option value="failed"    <?php echo $status_filter === "failed"    ? "selected" : ""; ?>>Failed</option>
                </select>
                <select name="method" class="dark-input" style="width:auto;min-width:130px;flex-shrink:0;">
                    <option value="">All Methods</option>
                    <?php foreach ($user_methods as $method): ?>
                    <option value="<?php echo htmlspecialchars($method); ?>" <?php echo $method_filter === $method ? "selected" : ""; ?>><?php echo htmlspecialchars($method); ?></option>
                    <?php endforeach; ?>
                </select>
                <div class="flex gap-2 flex-shrink-0">
                    <button type="submit" class="btn-primary flex items-center gap-1.5">
                        <i class="fas fa-filter"></i> <span class="hidden sm:inline">Apply</span>
                    </button>
                    <a href="submitted_payments.php?month=<?php echo urlencode($selected_month); ?>" class="btn-ghost flex items-center gap-1.5">
                        <i class="fas fa-times"></i> <span class="hidden sm:inline">Clear</span>
                    </a>
                </div>
            </div>
            <div class="flex flex-wrap items-center gap-1.5 sm:gap-2">
                <?php
                $status_chips = [
                    ""          => "All",
                    "pending"   => "Pending",
                    "completed" => "Confirmed",
                ];
                foreach ($status_chips as $val => $label):
                    $chip_url = "submitted_payments.php?month=" . urlencode($selected_month);
                    if ($val !== "") $chip_url .= "&status=" . urlencode($val);
                    if (!empty($search)) $chip_url .= "&search=" . urlencode($search);
                    if (!empty($method_filter)) $chip_url .= "&method=" . urlencode($method_filter);
                ?>
                <a href="<?php echo $chip_url; ?>" class="chip <?php echo $status_filter === $val ? 'active' : ''; ?>" style="padding:5px 11px;font-size:12px;">
                    <?php echo $label; ?>
                </a>
                <?php endforeach; ?>
            </div>
        </form>
    </div>

    <?php if (!empty($submissions)): ?>
    <div class="flex items-center justify-between gap-3 px-1">
        <p class="text-[12px] text-slate-600"><?php echo $total_count; ?> submission(s) in <?php echo $month_label; ?></p>
    </div>
    <?php endif; ?>

    <div class="dark-card overflow-hidden">
        <?php if (empty($submissions)): ?>
        <div class="py-20 text-center">
            <i class="fas fa-inbox text-4xl text-slate-700 mb-4"></i>
            <p class="text-slate-500">No submitted payments for <?php echo $month_label; ?>.</p>
        </div>
        <?php else: ?>

        <!-- Mobile cards -->
        <div class="sm:hidden divide-y divide-white/[0.06]">
        <?php foreach ($submissions as $sub):
            $is_unviewed = $sub["payment_status"] === "pending" && empty($sub["admin_viewed_at"]);
            $pstatus = $sub["payment_status"] ?? "pending";
            $badge_map = ["completed" => "badge-completed", "pending" => "badge-pending", "failed" => "badge-failed"];
            $pbadge = $badge_map[$pstatus] ?? "badge-pending";
            $mtype = strtolower($sub["member_type"] ?? "");
            $tbadge = ["adult" => "badge-adult", "child" => "badge-child", "girls" => "badge-girls"][$mtype] ?? "badge-none";
            $fname = htmlspecialchars($sub["first_name"] . " " . $sub["last_name"]);
            $submitted_at = !empty($sub["payment_date"]) ? date("M j, Y g:i A", strtotime($sub["payment_date"])) : "—";
            $mid = $sub["membership_id"] ?? "";
        ?>
            <div class="p-4 <?php echo $is_unviewed ? 'row-unviewed' : ''; ?>">
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0 flex-1">
                        <div class="flex items-center gap-2 flex-wrap">
                            <p class="font-semibold text-white text-sm"><?php echo $fname; ?></p>
                            <?php if ($is_unviewed): ?>
                            <span class="badge badge-new"><i class="fas fa-circle mr-1 text-[7px]"></i>New</span>
                            <?php endif; ?>
                        </div>
                        <p class="text-[11px] text-slate-600 mt-0.5 truncate"><?php echo htmlspecialchars($sub["email"]); ?></p>
                        <div class="flex items-center gap-1.5 mt-2 flex-wrap">
                            <span class="badge <?php echo $tbadge; ?>"><?php echo ucfirst($mtype ?: "N/A"); ?></span>
                            <span class="badge <?php echo $pbadge; ?>"><?php echo $pstatus === "completed" ? "Confirmed" : ucfirst($pstatus); ?></span>
                            <span class="text-xs text-white font-mono font-bold">$<?php echo number_format((float)$sub["payment_amount"], 0); ?></span>
                        </div>
                        <div class="mt-2 text-xs text-slate-500 space-y-0.5">
                            <p><i class="fas fa-wallet mr-1 text-slate-600"></i><?php echo htmlspecialchars($sub["payment_method"]); ?></p>
                            <p><i class="fas fa-clock mr-1 text-slate-600"></i><?php echo $submitted_at; ?></p>
                            <?php if (!empty($sub["old_card"])): ?>
                            <p><i class="fas fa-id-card mr-1 text-slate-600"></i>Card: <?php echo htmlspecialchars($sub["old_card"]); ?></p>
                            <?php endif; ?>
                            <?php if (!empty($sub["notes"])): ?>
                            <p><i class="fas fa-sticky-note mr-1 text-slate-600"></i><?php echo htmlspecialchars($sub["notes"]); ?></p>
                            <?php endif; ?>
                            <?php if (!empty($sub["confirmed_membership_type"])): ?>
                            <p><i class="fas fa-id-badge mr-1 text-slate-600"></i><?php echo htmlspecialchars($sub["confirmed_membership_type"]); ?></p>
                            <?php elseif (!empty($sub["membership_type"])): ?>
                            <p><i class="fas fa-id-badge mr-1 text-slate-600"></i><?php echo htmlspecialchars($sub["membership_type"]); ?></p>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <div class="flex gap-1.5 mt-3 flex-wrap">
                    <?php if ($pstatus === "pending"): ?>
                    <button onclick="openConfirmModal(<?php echo htmlspecialchars(json_encode(submitted_payment_confirm_payload($sub)), ENT_QUOTES, 'UTF-8'); ?>)"
                            class="btn-emerald btn-sm"><i class="fas fa-check mr-1"></i>Confirm</button>
                    <?php endif; ?>
                    <a href="payment_management.php?user_id=<?php echo (int)$sub["user_id"]; ?>" class="btn-primary btn-sm">Review</a>
                    <button type="button" class="btn-danger btn-sm btn-delete-submission"
                            data-payment-id="<?php echo (int)$sub['id']; ?>"
                            data-member-name="<?php echo htmlspecialchars($sub['first_name'] . ' ' . $sub['last_name'], ENT_QUOTES, 'UTF-8'); ?>">
                        <i class="fas fa-trash"></i>
                    </button>
                </div>
            </div>
        <?php endforeach; ?>
        </div>

        <!-- Desktop table -->
        <div class="hidden sm:block overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="text-left text-[11px] text-slate-600 uppercase tracking-wider">
                        <th class="px-5 py-3 font-semibold">Member</th>
                        <th class="px-5 py-3 font-semibold">Type</th>
                        <th class="px-5 py-3 font-semibold">Plan</th>
                        <th class="px-5 py-3 font-semibold">Method</th>
                        <th class="px-5 py-3 font-semibold">Amount</th>
                        <th class="px-5 py-3 font-semibold">Submitted</th>
                        <th class="px-5 py-3 font-semibold">Status</th>
                        <th class="px-5 py-3 font-semibold">Details</th>
                        <th class="px-5 py-3 font-semibold">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-white/5">
                <?php foreach ($submissions as $sub):
                    $is_unviewed = $sub["payment_status"] === "pending" && empty($sub["admin_viewed_at"]);
                    $pstatus = $sub["payment_status"] ?? "pending";
                    $badge_map = ["completed" => "badge-completed", "pending" => "badge-pending", "failed" => "badge-failed"];
                    $pbadge = $badge_map[$pstatus] ?? "badge-pending";
                    $mtype = strtolower($sub["member_type"] ?? "");
                    $tbadge = ["adult" => "badge-adult", "child" => "badge-child", "girls" => "badge-girls"][$mtype] ?? "badge-none";
                    $avatar = !empty($sub["profile_picture_url"])
                        ? "../" . htmlspecialchars($sub["profile_picture_url"])
                        : "https://ui-avatars.com/api/?name=" . urlencode($sub["first_name"] . " " . $sub["last_name"]) . "&background=7c3aed&color=fff&size=64";
                    $submitted_at = !empty($sub["payment_date"]) ? date("M j, Y", strtotime($sub["payment_date"])) : "—";
                    $submitted_time = !empty($sub["payment_date"]) ? date("g:i A", strtotime($sub["payment_date"])) : "";
                    $fname = htmlspecialchars($sub["first_name"] . " " . $sub["last_name"]);
                    $mid = $sub["membership_id"] ?? "";
                ?>
                <tr class="<?php echo $is_unviewed ? 'row-unviewed' : ''; ?>">
                    <td class="px-5 py-3.5">
                        <div class="flex items-center gap-3">
                            <img src="<?php echo $avatar; ?>" class="w-8 h-8 rounded-full object-cover flex-shrink-0"
                                 onerror="this.src='https://ui-avatars.com/api/?name=<?php echo urlencode($sub["first_name"] . " " . $sub["last_name"]); ?>&background=7c3aed&color=fff&size=64'">
                            <div class="min-w-0">
                                <div class="flex items-center gap-2">
                                    <p class="font-semibold text-white truncate"><?php echo $fname; ?></p>
                                    <?php if ($is_unviewed): ?>
                                    <span class="badge badge-new">New</span>
                                    <?php endif; ?>
                                </div>
                                <p class="text-[11px] text-slate-600 truncate"><?php echo htmlspecialchars($sub["email"]); ?></p>
                                <?php if (!empty($sub["phone_number"])): ?>
                                <p class="text-[11px] text-slate-600"><?php echo htmlspecialchars($sub["phone_number"]); ?></p>
                                <?php endif; ?>
                            </div>
                        </div>
                    </td>
                    <td class="px-5 py-3.5">
                        <span class="badge <?php echo $tbadge; ?>"><?php echo ucfirst($mtype ?: "N/A"); ?></span>
                    </td>
                    <td class="px-5 py-3.5 text-slate-300 text-xs max-w-[140px]">
                        <?php
                        $display_plan = !empty($sub['confirmed_membership_type']) ? $sub['confirmed_membership_type'] : ($sub['membership_type'] ?? '—');
                        $display_end = !empty($sub['confirmed_end_date']) ? $sub['confirmed_end_date'] : ($sub['end_date'] ?? '');
                        ?>
                        <p class="truncate"><?php echo htmlspecialchars($display_plan); ?></p>
                        <?php if (!empty($display_end)): ?>
                        <p class="text-[10px] text-slate-600 mt-0.5">Until <?php echo date("M j, Y", strtotime($display_end)); ?></p>
                        <?php endif; ?>
                    </td>
                    <td class="px-5 py-3.5 text-slate-300 text-xs"><?php echo htmlspecialchars($sub["payment_method"]); ?></td>
                    <td class="px-5 py-3.5 text-white font-mono font-bold text-sm">$<?php echo number_format((float)$sub["payment_amount"], 0); ?></td>
                    <td class="px-5 py-3.5 text-slate-400 text-xs">
                        <?php echo $submitted_at; ?>
                        <?php if ($submitted_time): ?><br><span class="text-slate-600"><?php echo $submitted_time; ?></span><?php endif; ?>
                    </td>
                    <td class="px-5 py-3.5">
                        <span class="badge <?php echo $pbadge; ?>"><?php echo $pstatus === "completed" ? "Confirmed" : ucfirst($pstatus); ?></span>
                    </td>
                    <td class="px-5 py-3.5 text-xs text-slate-500 max-w-[160px]">
                        <?php if (!empty($sub["old_card"])): ?>
                        <p><span class="text-slate-600">Card:</span> <?php echo htmlspecialchars($sub["old_card"]); ?></p>
                        <?php endif; ?>
                        <?php if (!empty($sub["notes"])): ?>
                        <p class="truncate" title="<?php echo htmlspecialchars($sub["notes"]); ?>"><?php echo htmlspecialchars($sub["notes"]); ?></p>
                        <?php endif; ?>
                        <?php if (empty($sub["old_card"]) && empty($sub["notes"])): ?>—<?php endif; ?>
                    </td>
                    <td class="px-5 py-3.5">
                        <div class="flex flex-wrap gap-1.5">
                            <?php if ($pstatus === "pending"): ?>
                            <button onclick="openConfirmModal(<?php echo htmlspecialchars(json_encode(submitted_payment_confirm_payload($sub)), ENT_QUOTES, 'UTF-8'); ?>)"
                                    class="btn-emerald btn-sm"><i class="fas fa-check mr-1"></i>Confirm</button>
                            <?php endif; ?>
                            <a href="payment_management.php?user_id=<?php echo (int)$sub["user_id"]; ?>" class="btn-primary btn-sm">Review</a>
                            <button type="button" class="btn-danger btn-sm btn-delete-submission"
                                    data-payment-id="<?php echo (int)$sub['id']; ?>"
                                    data-member-name="<?php echo htmlspecialchars($sub['first_name'] . ' ' . $sub['last_name'], ENT_QUOTES, 'UTF-8'); ?>"
                                    title="Delete submission"><i class="fas fa-trash"></i></button>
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

<!-- Add Payment Modal -->
<div id="submitPaymentModal" class="modal-overlay hidden">
    <div class="modal-box">
        <div class="modal-header">
            <h3 class="text-base font-bold text-white" data-en="Add Payment" data-zh="添加付款">Add Payment</h3>
            <button type="button" onclick="closeSubmitPaymentModal()" class="modal-close">&times;</button>
        </div>
        <div class="modal-body space-y-4">
            <form id="submitPaymentForm">
                <div>
                    <label class="modal-label">Search Member</label>
                    <input type="text" id="submitMemberSearch" class="dark-input" placeholder="Name, email, or card number…" autocomplete="off">
                    <div id="submitMemberResults" class="mt-2 hidden rounded-lg border border-white/10 bg-[#0e0e12] max-h-48 overflow-y-auto"></div>
                    <input type="hidden" id="submitUserId" name="user_id">
                    <div id="submitMemberSelected" class="hidden mt-3 p-3 rounded-lg bg-violet-500/8 border border-violet-500/20">
                        <p class="text-sm font-semibold text-white" id="submitMemberName"></p>
                        <p class="text-xs text-slate-500 mt-0.5" id="submitMemberMeta"></p>
                        <input type="hidden" id="submitMembershipId" name="membership_id">
                        <input type="hidden" id="submitMembershipType" name="membership_type">
                        <input type="hidden" id="submitStartDate" name="start_date">
                        <input type="hidden" id="submitEndDate" name="end_date">
                    </div>
                </div>
                <div class="mt-4">
                    <label class="modal-label">Payment Method</label>
                    <select id="submitPaymentMethod" name="payment_method" class="dark-input" required>
                        <option value="">Select method…</option>
                        <?php foreach ($user_methods as $method): ?>
                        <option value="<?php echo htmlspecialchars($method); ?>"><?php echo htmlspecialchars($method); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mt-4">
                    <label class="modal-label">Amount</label>
                    <input type="number" id="submitPaymentAmount" name="amount" min="1" step="1" class="dark-input" placeholder="0" required>
                </div>
                <div id="submitLastFiveWrap" class="mt-4 hidden">
                    <label class="modal-label">Last 5 Digits (optional)</label>
                    <input type="text" id="submitLastFive" name="last_five" maxlength="5" class="dark-input font-mono tracking-widest" placeholder="12345">
                </div>
                <div class="mt-4">
                    <label class="modal-label">Notes (optional)</label>
                    <input type="text" id="submitNotes" name="notes" class="dark-input" placeholder="e.g. Admin entry">
                </div>
                <div class="mt-6 flex justify-end gap-3">
                    <button type="button" onclick="closeSubmitPaymentModal()" class="btn-ghost">Cancel</button>
                    <button type="submit" class="btn-primary">
                        <i class="fas fa-plus mr-1"></i>Add Payment
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Confirm Payment Modal -->
<div id="confirmModal" class="modal-overlay hidden">
    <div class="modal-box">
        <div class="modal-header">
            <h3 class="text-base font-bold text-white" id="confirmModalTitle">Confirm Payment</h3>
            <button type="button" onclick="closeConfirmModal()" class="modal-close">&times;</button>
        </div>
        <div class="modal-body space-y-4">
            <form id="confirmPaymentForm" class="space-y-4">
                <div class="p-3 rounded-lg bg-emerald-500/8 border border-emerald-500/20">
                    <label for="confirmPaymentAmount" class="text-xs text-slate-500 uppercase tracking-wider font-semibold mb-1 block">Payment Received</label>
                    <div class="relative mt-1">
                        <span class="absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-sm font-semibold pointer-events-none">$</span>
                        <input type="number" id="confirmPaymentAmount" name="payment_amount" min="1" step="1"
                               class="dark-input pl-7 text-white font-bold text-lg" required>
                    </div>
                    <p class="text-sm text-slate-400 mt-2" id="confirmPaymentMethod"></p>
                    <p class="text-[11px] text-slate-600 mt-1">Adjust if the received amount differs from the submission.</p>
                </div>
                <input type="hidden" id="confirmUserId" name="user_id">
                <input type="hidden" id="confirmPaymentId" name="payment_id">
                <input type="hidden" id="confirmMembershipId" name="membership_id">
                <input type="hidden" id="confirmStartDate" name="start_date">
                <div>
                    <label class="modal-label">Membership Type</label>
                    <select id="confirmMembershipType" name="membership_type" class="dark-input" required>
                        <option value="">Select a plan…</option>
                        <?php foreach ($available_plans as $plan): ?>
                        <?php
                        $plan_label = $plan['plan_name'] . ' — $' . number_format($plan['price'], 0);
                        $plan_note = kidsBillingPlanNote($plan['plan_name'], $plan['duration_days'] ?? 30);
                        if ($plan_note !== '') {
                            $plan_label .= ' · ' . $plan_note;
                        }
                        if (in_array($plan['plan_name'], kidsBillingDiscountPlanNames(), true)) {
                            $sibling_price = kidsBillingPlanPayableAmount($plan['plan_name'], $plan['price'], true);
                            $plan_label .= ' · sibling $' . number_format($sibling_price, 0);
                        }
                        ?>
                        <option value="<?php echo htmlspecialchars($plan['plan_name']); ?>"
                                data-duration="<?php echo (int)($plan['duration_days'] ?? 30); ?>"
                                data-price="<?php echo $plan['price']; ?>">
                            <?php echo htmlspecialchars($plan_label); ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mt-4">
                    <label class="modal-label">Expiry Date</label>
                    <input type="date" id="confirmEndDate" name="end_date" class="dark-input" required>
                    <p class="text-[11px] text-slate-600 mt-1">Adjust if renewing or changing plan duration.</p>
                </div>
                <div class="mt-6 flex justify-end gap-3">
                    <button type="button" onclick="closeConfirmModal()" class="btn-ghost">Cancel</button>
                    <button type="submit" class="btn-emerald" style="padding:8px 18px;font-size:13px;">
                        <i class="fas fa-check mr-1"></i>Confirm Payment
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
const PAYMENT_CONFIRM_API = '../api/payment-confirmation.php';
const PLAN_DURATIONS = <?php echo json_encode(array_column($available_plans, 'duration_days', 'plan_name')); ?>;

async function postPaymentConfirm(formData) {
    const response = await fetch(PAYMENT_CONFIRM_API, {
        method: 'POST',
        body: formData,
        credentials: 'same-origin',
    });
    const text = await response.text();
    try {
        return JSON.parse(text);
    } catch (e) {
        console.error('Payment confirm response:', text);
        throw new Error(text.trim() || `Server error (${response.status})`);
    }
}

function showNotification(message, type = "info") {
    const container = document.getElementById("notifContainer");
    const el = document.createElement("div");
    el.className = `notif notif-${type === "success" ? "success" : "error"}`;
    el.innerHTML = `<i class="fas fa-${type === "success" ? "check-circle" : "exclamation-circle"}"></i><span>${message}</span>`;
    container.appendChild(el);
    requestAnimationFrame(() => el.classList.add("show"));
    setTimeout(() => { el.classList.remove("show"); setTimeout(() => el.remove(), 300); }, 4000);
}

function computeEndDate(startDateStr, durationDays) {
    if (!startDateStr || !durationDays) return '';
    const d = new Date(startDateStr + 'T12:00:00');
    d.setDate(d.getDate() + Number(durationDays));
    return d.toISOString().slice(0, 10);
}

function openConfirmModal(data) {
    document.getElementById('confirmModalTitle').textContent = `Confirm Payment — ${data.user_name}`;
    document.getElementById('confirmPaymentAmount').value = Math.round(Number(data.payment_amount) || 0);
    document.getElementById('confirmPaymentMethod').textContent = data.payment_method || '';
    document.getElementById('confirmUserId').value = data.user_id;
    document.getElementById('confirmPaymentId').value = data.payment_id;
    document.getElementById('confirmMembershipId').value = data.membership_id || '';

    const today = new Date().toISOString().slice(0, 10);
    const typeSelect = document.getElementById('confirmMembershipType');
    typeSelect.value = data.membership_type || '';
    if (!typeSelect.value && typeSelect.options.length > 1) {
        typeSelect.selectedIndex = 1;
    }

    const selected = typeSelect.options[typeSelect.selectedIndex];
    const duration = selected ? selected.getAttribute('data-duration') : 30;
    const existingEnd = data.end_date || '';
    const endIsPast = existingEnd && existingEnd < today;

    const startDate = endIsPast ? today : (data.start_date || today);
    document.getElementById('confirmStartDate').value = startDate;

    const endInput = document.getElementById('confirmEndDate');
    if (existingEnd && !endIsPast) {
        endInput.value = existingEnd;
    } else {
        endInput.value = computeEndDate(startDate, duration || 30);
    }

    document.getElementById('confirmModal').classList.remove('hidden');
}

function closeConfirmModal() {
    document.getElementById('confirmModal').classList.add('hidden');
    document.getElementById('confirmPaymentForm').reset();
}

document.getElementById('confirmMembershipType').addEventListener('change', function() {
    const duration = this.options[this.selectedIndex]?.getAttribute('data-duration') || 30;
    const startDate = document.getElementById('confirmStartDate').value || new Date().toISOString().slice(0, 10);
    document.getElementById('confirmEndDate').value = computeEndDate(startDate, duration);
});

document.getElementById('confirmPaymentForm').addEventListener('submit', function(e) {
    e.preventDefault();
    const amount = parseFloat(document.getElementById('confirmPaymentAmount').value);
    if (!Number.isFinite(amount) || amount <= 0) {
        showNotification('Please enter a valid payment amount', 'error');
        return;
    }

    const formData = new FormData(this);
    formData.set('payment_amount', String(amount));
    formData.append('action', 'confirm_payment');

    const submitBtn = this.querySelector('button[type="submit"]');
    const original = submitBtn.innerHTML;
    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin mr-1"></i>Confirming…';
    submitBtn.disabled = true;

    postPaymentConfirm(formData)
        .then(data => {
            if (data.success) {
                showNotification('Payment confirmed successfully!', 'success');
                closeConfirmModal();
                setTimeout(() => location.reload(), 1000);
            } else {
                showNotification(data.message || 'Failed to confirm payment', 'error');
            }
        })
        .catch((err) => {
            console.error('Confirm payment error:', err);
            showNotification(err.message || 'An error occurred while confirming payment', 'error');
        })
        .finally(() => {
            submitBtn.innerHTML = original;
            submitBtn.disabled = false;
        });
});

document.getElementById('confirmModal').addEventListener('click', function(e) {
    if (e.target === this) closeConfirmModal();
});

function deleteSubmission(paymentId, memberName) {
    const label = memberName ? ` for ${memberName}` : '';
    if (!confirm(`Delete this payment submission${label}? This cannot be undone.`)) return;

    const formData = new FormData();
    formData.append('action', 'delete_submission');
    formData.append('payment_id', paymentId);

    postPaymentConfirm(formData)
        .then(data => {
            if (data.success) {
                showNotification('Submission deleted', 'success');
                setTimeout(() => location.reload(), 800);
            } else {
                showNotification(data.message || 'Failed to delete submission', 'error');
            }
        })
        .catch((err) => {
            console.error('Delete error:', err);
            showNotification(err.message || 'An error occurred while deleting', 'error');
        });
}

document.querySelectorAll('.btn-delete-submission').forEach(btn => {
    btn.addEventListener('click', () => {
        deleteSubmission(btn.dataset.paymentId, btn.dataset.memberName || '');
    });
});

// ── Add payment modal ───────────────────────────────────────────
let submitSearchTimer = null;
let selectedSubmitMember = null;
let submitSearchResults = [];

function openSubmitPaymentModal() {
    const modal = document.getElementById('submitPaymentModal');
    if (!modal) return;
    modal.classList.remove('hidden');
    document.getElementById('submitMemberSearch')?.focus();
}

function closeSubmitPaymentModal() {
    document.getElementById('submitPaymentModal').classList.add('hidden');
    document.getElementById('submitPaymentForm').reset();
    document.getElementById('submitMemberResults').classList.add('hidden');
    document.getElementById('submitMemberResults').innerHTML = '';
    document.getElementById('submitMemberSelected').classList.add('hidden');
    document.getElementById('submitLastFiveWrap').classList.add('hidden');
    selectedSubmitMember = null;
}

function selectSubmitMember(member) {
    selectedSubmitMember = member;
    document.getElementById('submitUserId').value = member.id;
    document.getElementById('submitMembershipId').value = member.membership_id || '';
    document.getElementById('submitMembershipType').value = member.membership_type || '';
    document.getElementById('submitStartDate').value = member.start_date || '';
    document.getElementById('submitEndDate').value = member.end_date || '';
    document.getElementById('submitMemberName').textContent = member.name;
    const meta = [member.email, member.old_card ? 'Card: ' + member.old_card : '', member.membership_type || 'No active plan']
        .filter(Boolean).join(' · ');
    document.getElementById('submitMemberMeta').textContent = meta;
    document.getElementById('submitMemberSelected').classList.remove('hidden');
    document.getElementById('submitMemberResults').classList.add('hidden');
    document.getElementById('submitMemberSearch').value = member.name;
}

document.getElementById('submitMemberSearch')?.addEventListener('input', function() {
    const q = this.value.trim();
    const box = document.getElementById('submitMemberResults');
    clearTimeout(submitSearchTimer);
    if (q.length < 2) {
        box.classList.add('hidden');
        box.innerHTML = '';
        return;
    }
    submitSearchTimer = setTimeout(async () => {
        try {
            const res = await fetch(`submitted_payments.php?member_search=${encodeURIComponent(q)}`);
            const data = await res.json();
            if (!res.ok || data.error) {
                throw new Error(data.error || 'Search failed');
            }
            const members = Array.isArray(data) ? data : [];
            submitSearchResults = members;
            if (!members.length) {
                box.innerHTML = '<p class="p-3 text-xs text-slate-500">No members found</p>';
            } else {
                box.innerHTML = members.map((m, i) => `
                    <button type="button" class="w-full text-left px-3 py-2.5 hover:bg-white/5 border-b border-white/5 last:border-0 transition"
                            data-idx="${i}">
                        <p class="text-sm font-semibold text-white">${m.name}</p>
                        <p class="text-[11px] text-slate-500">${m.email || ''}${m.membership_type ? ' · ' + m.membership_type : ''}</p>
                    </button>
                `).join('');
                box.querySelectorAll('button[data-idx]').forEach(btn => {
                    btn.addEventListener('click', () => {
                        const idx = parseInt(btn.dataset.idx, 10);
                        if (submitSearchResults[idx]) selectSubmitMember(submitSearchResults[idx]);
                    });
                });
            }
            box.classList.remove('hidden');
        } catch (e) {
            box.innerHTML = '<p class="p-3 text-xs text-red-400">Search failed</p>';
            box.classList.remove('hidden');
        }
    }, 250);
});

document.getElementById('submitPaymentMethod')?.addEventListener('change', function() {
    const wrap = document.getElementById('submitLastFiveWrap');
    if (this.value === 'Bank Transfer') wrap.classList.remove('hidden');
    else wrap.classList.add('hidden');
});

document.getElementById('submitPaymentForm')?.addEventListener('submit', function(e) {
    e.preventDefault();
    if (!document.getElementById('submitUserId').value) {
        showNotification('Please select a member', 'error');
        return;
    }
    const formData = new FormData(this);
    formData.append('action', 'admin_submit_payment');
    const submitBtn = this.querySelector('button[type="submit"]');
    const original = submitBtn.innerHTML;
    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin mr-1"></i>Adding…';
    submitBtn.disabled = true;

    postPaymentConfirm(formData)
        .then(data => {
            if (data.success) {
                showNotification('Payment added — confirm it from the list', 'success');
                closeSubmitPaymentModal();
                setTimeout(() => location.reload(), 800);
            } else {
                showNotification(data.message || 'Failed to add payment', 'error');
            }
        })
        .catch((err) => {
            console.error('Add payment error:', err);
            showNotification(err.message || 'An error occurred while adding payment', 'error');
        })
        .finally(() => {
            submitBtn.innerHTML = original;
            submitBtn.disabled = false;
        });
});

document.getElementById('submitPaymentModal')?.addEventListener('click', function(e) {
    if (e.target === this) closeSubmitPaymentModal();
});
</script>
<script src="admin_i18n.js"></script>
</body>
</html>
