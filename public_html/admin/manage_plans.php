<?php
// =========================================================================
//            Enhanced Error Reporting & Setup
// =========================================================================
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require_once "../db_config.php";
session_start();

// =========================================================================
//            Security Check
// =========================================================================
if (!isset($_SESSION["admin_loggedin"]) || $_SESSION["admin_loggedin"] !== true || !in_array($_SESSION["role"], ['admin', 'coach'])) {
    if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Authentication required.']);
        exit;
    }
    header("location: admin_login.html");
    exit;
}

mysqli_set_charset($link, "utf8mb4");

/**
 * Returns true if a table exists (restricted to known names for safety).
 */
function manage_plans_table_exists(mysqli $link, string $table): bool
{
    static $allowed = ['active_memberships' => true, 'members' => true];
    if (!isset($allowed[$table])) {
        return false;
    }
    $esc = mysqli_real_escape_string($link, $table);
    $r   = mysqli_query($link, "SHOW TABLES LIKE '$esc'");
    if (!$r) {
        return false;
    }
    $ok = mysqli_num_rows($r) > 0;
    mysqli_free_result($r);
    return $ok;
}

/**
 * Returns true if a column exists on a whitelisted table.
 */
function manage_plans_column_exists(mysqli $link, string $table, string $column): bool
{
    static $allowed = ['active_memberships' => true, 'members' => true];
    if (!isset($allowed[$table]) || !preg_match('/^[a-zA-Z0-9_]+$/', $column)) {
        return false;
    }
    $colEsc = mysqli_real_escape_string($link, $column);
    $r      = mysqli_query($link, "SHOW COLUMNS FROM `$table` LIKE '$colEsc'");
    if (!$r) {
        return false;
    }
    $ok = mysqli_num_rows($r) > 0;
    mysqli_free_result($r);
    return $ok;
}

// =========================================================================
//            AJAX API Endpoint Logic
// =========================================================================
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['action'])) {
    header('Content-Type: application/json');
    $action   = $_POST['action'];
    $response = ['success' => false, 'message' => 'An unknown error occurred.'];

    try {
        switch ($action) {

            // -----------------------------------------------------------------
            // UPSERT PACKAGE — saves all four duration tiers in one request.
            // Empty price = delete that tier if it exists.
            // -----------------------------------------------------------------
            case 'upsert_package':
                $plan_name      = trim($_POST['plan_name']      ?? '');
                $plan_name_zh   = trim($_POST['plan_name_zh']   ?? '');
                $category       = trim($_POST['category']       ?? '');
                $description    = trim($_POST['description']    ?? '');
                $description_zh = trim($_POST['description_zh'] ?? '');
                $class_pass     = isset($_POST['class_pass']) ? 1 : 0;
                // Track the original name/category so we can handle renames
                $old_plan_name  = trim($_POST['old_plan_name']  ?? $plan_name);
                $old_category   = trim($_POST['old_category']   ?? $category);

                if (empty($plan_name) || empty($category)) {
                    throw new Exception('Plan name and category are required.');
                }

                // If the package was renamed, update all existing rows first
                if ($old_plan_name !== $plan_name || $old_category !== $category) {
                    $upd = mysqli_prepare($link,
                        "UPDATE membership_plans SET plan_name=?, plan_name_zh=?, category=? WHERE plan_name=? AND category=?");
                    mysqli_stmt_bind_param($upd, "sssss",
                        $plan_name, $plan_name_zh, $category, $old_plan_name, $old_category);
                    mysqli_stmt_execute($upd);
                    mysqli_stmt_close($upd);
                }

                $standard_durations = [30 => 'Monthly', 90 => '3 Month', 180 => '6 Month', 365 => '1 Year'];
                $saved_plans = [];

                foreach ($standard_durations as $days => $label) {
                    $price_raw = $_POST["price_{$days}"] ?? '';

                    if ($price_raw === '' || $price_raw === null) {
                        // Clear the price → delete this tier if it exists
                        $del = mysqli_prepare($link,
                            "DELETE FROM membership_plans WHERE plan_name=? AND category=? AND duration_days=?");
                        mysqli_stmt_bind_param($del, "ssi", $plan_name, $category, $days);
                        mysqli_stmt_execute($del);
                        mysqli_stmt_close($del);
                        continue;
                    }

                    $price = (float) $price_raw;

                    // Does this tier already exist?
                    $chk = mysqli_prepare($link,
                        "SELECT id FROM membership_plans WHERE plan_name=? AND category=? AND duration_days=?");
                    mysqli_stmt_bind_param($chk, "ssi", $plan_name, $category, $days);
                    mysqli_stmt_execute($chk);
                    $existing = mysqli_fetch_assoc(mysqli_stmt_get_result($chk));
                    mysqli_stmt_close($chk);

                    if ($existing) {
                        $stmt = mysqli_prepare($link,
                            "UPDATE membership_plans
                             SET plan_name=?, plan_name_zh=?, category=?, price=?, description=?, description_zh=?, class_pass=?
                             WHERE id=?");
                        mysqli_stmt_bind_param($stmt, "sssdssii",
                            $plan_name, $plan_name_zh, $category, $price,
                            $description, $description_zh, $class_pass, $existing['id']);
                        $plan_id = $existing['id'];
                    } else {
                        $stmt = mysqli_prepare($link,
                            "INSERT INTO membership_plans
                             (plan_name, plan_name_zh, category, price, duration_days, description, description_zh, class_pass)
                             VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
                        mysqli_stmt_bind_param($stmt, "sssdissi",
                            $plan_name, $plan_name_zh, $category, $price,
                            $days, $description, $description_zh, $class_pass);
                        $plan_id = null;
                    }

                    if (!mysqli_stmt_execute($stmt)) {
                        throw new Exception(mysqli_stmt_error($stmt));
                    }
                    if ($plan_id === null) { $plan_id = mysqli_insert_id($link); }
                    mysqli_stmt_close($stmt);

                    $saved_plans[] = [
                        'id'            => $plan_id,
                        'plan_name'     => $plan_name,
                        'plan_name_zh'  => $plan_name_zh,
                        'category'      => $category,
                        'price'         => $price,
                        'duration_days' => $days,
                        'description'   => $description,
                        'description_zh'=> $description_zh,
                        'class_pass'    => $class_pass,
                    ];
                }

                $response = [
                    'success'       => true,
                    'message'       => 'Package saved successfully!',
                    'saved_plans'   => $saved_plans,
                    'old_plan_name' => $old_plan_name,
                    'old_category'  => $old_category,
                ];
                break;

            // -----------------------------------------------------------------
            // DELETE PACKAGE — removes all tier rows for a plan_name + category
            // -----------------------------------------------------------------
            case 'delete_package':
                $plan_name = trim($_POST['plan_name'] ?? '');
                $category  = trim($_POST['category']  ?? '');

                if (empty($plan_name) || empty($category)) {
                    throw new Exception('Plan name and category are required.');
                }

                /**
                 * Count active/upcoming memberships tied to this package.
                 * Installs differ: `active_memberships` stores plan rows by `plan_id` and/or `membership_type`
                 * (plan name). Some older DBs use a `members` table with `membership_plan_id`.
                 */
                $cnt = 0;

                if (manage_plans_table_exists($link, 'active_memberships')) {
                    $hasPlanId = manage_plans_column_exists($link, 'active_memberships', 'plan_id');
                    if ($hasPlanId) {
                        $chkSql = "SELECT COUNT(*) AS cnt FROM active_memberships am
                            WHERE am.end_date >= CURDATE()
                            AND (
                                am.membership_type = ?
                                OR am.plan_id IN (
                                    SELECT id FROM membership_plans p
                                    WHERE p.plan_name = ? AND p.category = ?
                                )
                            )";
                        $chk = mysqli_prepare($link, $chkSql);
                        if (!$chk) {
                            throw new Exception(mysqli_error($link));
                        }
                        mysqli_stmt_bind_param($chk, "sss", $plan_name, $plan_name, $category);
                    } else {
                        $chkSql = "SELECT COUNT(*) AS cnt FROM active_memberships am
                            WHERE am.end_date >= CURDATE()
                            AND am.membership_type = ?";
                        $chk = mysqli_prepare($link, $chkSql);
                        if (!$chk) {
                            throw new Exception(mysqli_error($link));
                        }
                        mysqli_stmt_bind_param($chk, "s", $plan_name);
                    }
                    if (!mysqli_stmt_execute($chk)) {
                        $err = mysqli_stmt_error($chk);
                        mysqli_stmt_close($chk);
                        throw new Exception($err);
                    }
                    $row = mysqli_fetch_assoc(mysqli_stmt_get_result($chk));
                    $cnt += (int) ($row['cnt'] ?? 0);
                    mysqli_stmt_close($chk);
                }

                if ($cnt === 0
                    && manage_plans_table_exists($link, 'members')
                    && manage_plans_column_exists($link, 'members', 'membership_plan_id')) {
                    $chkSql = "SELECT COUNT(*) AS cnt FROM members m
                        INNER JOIN membership_plans mp ON m.membership_plan_id = mp.id
                        WHERE mp.plan_name = ? AND mp.category = ?";
                    $chk = mysqli_prepare($link, $chkSql);
                    if (!$chk) {
                        throw new Exception(mysqli_error($link));
                    }
                    mysqli_stmt_bind_param($chk, "ss", $plan_name, $category);
                    if (!mysqli_stmt_execute($chk)) {
                        $err = mysqli_stmt_error($chk);
                        mysqli_stmt_close($chk);
                        throw new Exception($err);
                    }
                    $row = mysqli_fetch_assoc(mysqli_stmt_get_result($chk));
                    $cnt += (int) ($row['cnt'] ?? 0);
                    mysqli_stmt_close($chk);
                }

                if ($cnt > 0) {
                    throw new Exception("Cannot delete — {$cnt} member(s) are currently on a plan in this package. Reassign them first.");
                }

                $del = mysqli_prepare($link,
                    "DELETE FROM membership_plans WHERE plan_name=? AND category=?");
                mysqli_stmt_bind_param($del, "ss", $plan_name, $category);
                if (mysqli_stmt_execute($del)) {
                    $response = ['success' => true, 'message' => 'Package deleted successfully.'];
                } else {
                    throw new Exception(mysqli_stmt_error($del));
                }
                mysqli_stmt_close($del);
                break;
        }
    } catch (Exception $e) {
        http_response_code(500);
        $response['message'] = $e->getMessage();
    }

    echo json_encode($response);
    mysqli_close($link);
    exit;
}

// =========================================================================
//            Initial Page Load: Fetch All Plans
// =========================================================================
$plans = [];
$sql_fetch = "SELECT id, plan_name, plan_name_zh, category, price, duration_days, description, description_zh, class_pass
              FROM membership_plans
              ORDER BY category, plan_name, price ASC";
if ($result = mysqli_query($link, $sql_fetch)) {
    while ($row = mysqli_fetch_assoc($result)) { $plans[] = $row; }
    mysqli_free_result($result);
} else {
    $initial_error = "Error fetching plans: " . mysqli_error($link);
}
mysqli_close($link);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Membership Plans</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;900&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary-color: #4f46e5;
            --primary-hover: #4338ca;
            --danger-color: #dc2626;
            --danger-hover: #b91c1c;
        }
        body { font-family: 'Inter', sans-serif; background-color: #f3f4f6; }
        .modal { transition: opacity 0.3s ease, visibility 0.3s ease; visibility: hidden; opacity: 0; }
        .modal.is-open { visibility: visible; opacity: 1; }
        .modal-content { transition: transform 0.3s ease; transform: translateY(20px) scale(0.95); }
        .modal.is-open .modal-content { transform: translateY(0) scale(1); }
        .filter-btn.active { background-color: var(--primary-color); color: white; }
        .plan-card { transition: transform 0.2s ease-out, box-shadow 0.2s ease-out; }
        .plan-card:hover { transform: translateY(-4px); box-shadow: 0 10px 15px -3px rgba(0,0,0,.1), 0 4px 6px -4px rgba(0,0,0,.1); }
        .toast {
            position: fixed; top: 1.5rem; right: 1.5rem; z-index: 1000;
            padding: 1rem 1.5rem; border-radius: 0.5rem; color: white; font-weight: 600;
            box-shadow: 0 4px 6px -1px rgb(0 0 0/.1); transform: translateX(120%);
            transition: transform 0.4s ease-in-out;
        }
        .toast.show { transform: translateX(0); }
        .price-input::-webkit-outer-spin-button,
        .price-input::-webkit-inner-spin-button { -webkit-appearance: none; margin: 0; }
        .price-input { -moz-appearance: textfield; }
    </style>
</head>
<body class="antialiased text-gray-800">

<!-- ── Header ── -->
<header class="bg-white shadow-sm sticky top-0 z-40">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex justify-between items-center py-4">
            <div class="flex items-center space-x-4">
                <svg xmlns="http://www.w3.org/2000/svg" width="28" height="28" viewBox="0 0 24 24" fill="none"
                     stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"
                     class="text-indigo-600">
                    <path d="M12 2L2 7l10 5 10-5-10-5zM2 17l10 5 10-5M2 12l10 5 10-5"/>
                </svg>
                <h1 class="text-xl font-bold text-gray-900">Admin Portal</h1>
            </div>
            <div class="flex items-center space-x-4">
                <button onclick="CatchI18n.toggle()"
                        class="bg-gray-100 text-gray-700 px-4 py-2 rounded-lg hover:bg-gray-200 transition font-medium text-sm">中文</button>
                <a href="admin_dashboard.php" class="text-sm font-semibold text-gray-600 hover:text-indigo-600 transition-colors">Dashboard</a>
                <a href="../logout.php"
                   class="text-sm font-semibold text-white bg-indigo-600 hover:bg-indigo-700 px-4 py-2 rounded-md transition-colors">Logout</a>
            </div>
        </div>
    </div>
</header>

<!-- ── Main ── -->
<main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
    <div class="flex flex-col md:flex-row justify-between md:items-center mb-8">
        <div>
            <h2 class="text-3xl font-extrabold text-gray-900 tracking-tight">Membership Plans</h2>
            <p class="mt-1 text-gray-500">Plans are grouped by package. Each package can have up to four duration tiers.</p>
        </div>
    </div>

    <?php if (isset($initial_error)): ?>
    <div class="mb-6 p-4 rounded-lg bg-red-100 text-red-800 border border-red-200">
        <strong>Error:</strong> <?php echo htmlspecialchars($initial_error); ?>
    </div>
    <?php endif; ?>

    <!-- Filters -->
    <div class="bg-white p-4 rounded-lg shadow-sm mb-8 flex items-center gap-2 flex-wrap">
        <span class="font-semibold text-gray-700 text-sm">Category:</span>
        <button data-filter-group="category" data-filter-value="all"
                class="filter-btn active px-3 py-1.5 text-sm font-medium rounded-md hover:bg-indigo-500 hover:text-white transition-all">All</button>
        <button data-filter-group="category" data-filter-value="Adult"
                class="filter-btn px-3 py-1.5 text-sm font-medium rounded-md text-gray-600 bg-gray-100 hover:bg-indigo-500 hover:text-white transition-all">Adult</button>
        <button data-filter-group="category" data-filter-value="Child"
                class="filter-btn px-3 py-1.5 text-sm font-medium rounded-md text-gray-600 bg-gray-100 hover:bg-indigo-500 hover:text-white transition-all">Child</button>
    </div>

    <!-- Package Grid -->
    <div id="plansGrid" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6"></div>
    <div id="noResultsMessage" class="hidden text-center py-16">
        <svg xmlns="http://www.w3.org/2000/svg" width="48" height="48" viewBox="0 0 24 24" fill="none"
             stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"
             class="mx-auto text-gray-400 mb-4">
            <circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/>
            <line x1="11" y1="8" x2="11" y2="14"/><line x1="8" y1="11" x2="14" y2="11"/>
        </svg>
        <h3 class="text-xl font-semibold text-gray-700">No Packages Found</h3>
        <p class="text-gray-500 mt-1">No membership packages match the current filter.</p>
    </div>
</main>

<!-- ── Floating Add Button ── -->
<button id="addPlanBtn" title="Add New Package"
        class="fixed bottom-8 right-8 bg-indigo-600 hover:bg-indigo-700 text-white rounded-full p-4 shadow-lg transition-transform hover:scale-110 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500">
    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none"
         stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
        <line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/>
    </svg>
</button>

<!-- ══════════════════════════════════════════════════════
     Add / Edit Package Modal
     ══════════════════════════════════════════════════════ -->
<div id="planModal" class="modal fixed inset-0 z-50 flex items-center justify-center p-4">
    <div class="modal-overlay absolute inset-0 bg-black bg-opacity-60" data-close-modal></div>
    <div class="modal-content bg-white w-full max-w-2xl rounded-xl shadow-2xl z-50">
        <form id="planForm" novalidate>
            <!-- Hidden state fields -->
            <input type="hidden" id="action"       name="action"       value="upsert_package">
            <input type="hidden" id="old_plan_name" name="old_plan_name" value="">
            <input type="hidden" id="old_category"  name="old_category"  value="">

            <!-- Header -->
            <div class="flex justify-between items-center px-6 py-4 border-b border-gray-200">
                <h3 id="modalTitle" class="text-xl font-bold text-gray-900">Add New Package</h3>
                <button type="button" data-close-modal class="text-gray-400 hover:text-gray-600">
                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none"
                         stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/>
                    </svg>
                </button>
            </div>

            <!-- Body -->
            <div class="px-6 py-5 space-y-5 overflow-y-auto" style="max-height:72vh;">

                <!-- Names -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label for="plan_name" class="block text-sm font-medium text-gray-700 mb-1">
                            Package Name (English) <span class="text-red-500">*</span>
                        </label>
                        <input type="text" name="plan_name" id="plan_name" required
                               placeholder="e.g. Weekday Training Pass"
                               class="block w-full p-2.5 border border-gray-300 rounded-lg shadow-sm focus:ring-indigo-500 focus:border-indigo-500">
                    </div>
                    <div>
                        <label for="plan_name_zh" class="block text-sm font-medium text-gray-700 mb-1">Package Name (Chinese)</label>
                        <input type="text" name="plan_name_zh" id="plan_name_zh"
                               placeholder="e.g. 平日訓練通行證"
                               class="block w-full p-2.5 border border-gray-300 rounded-lg shadow-sm focus:ring-indigo-500 focus:border-indigo-500">
                    </div>
                </div>

                <!-- Category -->
                <div class="w-48">
                    <label for="category" class="block text-sm font-medium text-gray-700 mb-1">
                        Category <span class="text-red-500">*</span>
                    </label>
                    <select name="category" id="category" required
                            class="block w-full p-2.5 border border-gray-300 rounded-lg shadow-sm focus:ring-indigo-500 focus:border-indigo-500">
                        <option value="Child">Child</option>
                        <option value="Adult">Adult</option>
                    </select>
                </div>

                <!-- Pricing tiers -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">
                        Pricing Tiers
                        <span class="ml-1 text-xs font-normal text-gray-400">— Leave a field empty to remove that tier</span>
                    </label>
                    <div class="border border-gray-200 rounded-lg overflow-hidden">
                        <table class="w-full text-sm">
                            <thead class="bg-gray-50 border-b border-gray-200">
                                <tr>
                                    <th class="px-4 py-3 text-left font-semibold text-gray-600 w-28">Duration</th>
                                    <th class="px-4 py-3 text-left font-semibold text-gray-600 w-16">Days</th>
                                    <th class="px-4 py-3 text-left font-semibold text-gray-600">Price (TWD)</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100">
                                <tr class="hover:bg-gray-50 transition-colors">
                                    <td class="px-4 py-3 font-medium text-gray-700">Monthly</td>
                                    <td class="px-4 py-3 text-gray-400 text-xs">30 days</td>
                                    <td class="px-4 py-3">
                                        <div class="relative">
                                            <span class="absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 font-medium">$</span>
                                            <input type="number" name="price_30" id="price_30" min="0" step="1"
                                                   placeholder="e.g. 3000"
                                                   class="price-input w-full pl-7 pr-3 py-2 border border-gray-300 rounded-lg focus:ring-indigo-500 focus:border-indigo-500">
                                        </div>
                                    </td>
                                </tr>
                                <tr class="hover:bg-gray-50 transition-colors">
                                    <td class="px-4 py-3 font-medium text-gray-700">3 Month</td>
                                    <td class="px-4 py-3 text-gray-400 text-xs">90 days</td>
                                    <td class="px-4 py-3">
                                        <div class="relative">
                                            <span class="absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 font-medium">$</span>
                                            <input type="number" name="price_90" id="price_90" min="0" step="1"
                                                   placeholder="e.g. 8500"
                                                   class="price-input w-full pl-7 pr-3 py-2 border border-gray-300 rounded-lg focus:ring-indigo-500 focus:border-indigo-500">
                                        </div>
                                    </td>
                                </tr>
                                <tr class="hover:bg-gray-50 transition-colors">
                                    <td class="px-4 py-3 font-medium text-gray-700">6 Month</td>
                                    <td class="px-4 py-3 text-gray-400 text-xs">180 days</td>
                                    <td class="px-4 py-3">
                                        <div class="relative">
                                            <span class="absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 font-medium">$</span>
                                            <input type="number" name="price_180" id="price_180" min="0" step="1"
                                                   placeholder="e.g. 15000"
                                                   class="price-input w-full pl-7 pr-3 py-2 border border-gray-300 rounded-lg focus:ring-indigo-500 focus:border-indigo-500">
                                        </div>
                                    </td>
                                </tr>
                                <tr class="hover:bg-gray-50 transition-colors">
                                    <td class="px-4 py-3 font-medium text-gray-700">1 Year</td>
                                    <td class="px-4 py-3 text-gray-400 text-xs">365 days</td>
                                    <td class="px-4 py-3">
                                        <div class="relative">
                                            <span class="absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 font-medium">$</span>
                                            <input type="number" name="price_365" id="price_365" min="0" step="1"
                                                   placeholder="e.g. 28000"
                                                   class="price-input w-full pl-7 pr-3 py-2 border border-gray-300 rounded-lg focus:ring-indigo-500 focus:border-indigo-500">
                                        </div>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Descriptions -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label for="description" class="block text-sm font-medium text-gray-700 mb-1">Description (English)</label>
                        <textarea name="description" id="description" rows="4"
                                  placeholder="What's included in this package?"
                                  class="block w-full p-2.5 border border-gray-300 rounded-lg shadow-sm focus:ring-indigo-500 focus:border-indigo-500 text-sm"></textarea>
                    </div>
                    <div>
                        <label for="description_zh" class="block text-sm font-medium text-gray-700 mb-1">Description (Chinese)</label>
                        <textarea name="description_zh" id="description_zh" rows="4"
                                  placeholder="套餐包含內容？"
                                  class="block w-full p-2.5 border border-gray-300 rounded-lg shadow-sm focus:ring-indigo-500 focus:border-indigo-500 text-sm"></textarea>
                    </div>
                </div>

                <!-- Class Pass -->
                <div class="flex items-center gap-2">
                    <input type="checkbox" id="class_pass" name="class_pass" value="1"
                           class="w-4 h-4 text-indigo-600 bg-gray-100 border-gray-300 rounded focus:ring-indigo-500">
                    <label for="class_pass" class="text-sm font-medium text-gray-700">This is a class pass plan</label>
                </div>
            </div>

            <!-- Footer -->
            <div class="flex justify-end items-center px-6 py-4 border-t border-gray-200 bg-gray-50 rounded-b-xl gap-3">
                <button type="button" data-close-modal
                        class="px-5 py-2.5 bg-white border border-gray-300 rounded-lg text-sm font-semibold text-gray-700 hover:bg-gray-50">
                    Cancel
                </button>
                <button type="submit"
                        class="px-5 py-2.5 bg-indigo-600 text-white rounded-lg text-sm font-semibold hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500">
                    Save Package
                </button>
            </div>
        </form>
    </div>
</div>

<!-- ══════════════════════════════════════════════════════
     Delete Confirmation Modal
     ══════════════════════════════════════════════════════ -->
<div id="deleteModal" class="modal fixed inset-0 z-50 flex items-center justify-center p-4">
    <div class="modal-overlay absolute inset-0 bg-black bg-opacity-60" data-close-modal></div>
    <div class="modal-content bg-white w-full max-w-md rounded-xl shadow-2xl z-50">
        <div class="p-6 text-center">
            <svg xmlns="http://www.w3.org/2000/svg" width="48" height="48" viewBox="0 0 24 24" fill="none"
                 stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"
                 class="mx-auto mb-4 text-red-500">
                <path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/>
                <line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/>
            </svg>
            <h3 class="mb-2 text-xl font-bold text-gray-800">Delete Package?</h3>
            <p class="text-gray-500">
                Are you sure you want to delete <strong id="deletePlanName" class="text-gray-800"></strong>?
                <br><span class="text-sm text-red-500 mt-1 block">All pricing tiers in this package will be removed. This cannot be undone.</span>
            </p>
        </div>
        <div class="flex justify-center items-center px-6 py-4 bg-gray-50 rounded-b-xl gap-4">
            <button type="button" data-close-modal
                    class="px-6 py-2.5 bg-white border border-gray-300 rounded-lg text-sm font-semibold text-gray-700 hover:bg-gray-50">
                Cancel
            </button>
            <button type="button" id="confirmDeleteBtn"
                    class="px-6 py-2.5 bg-red-600 text-white rounded-lg text-sm font-semibold hover:bg-red-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-red-500">
                Delete Package
            </button>
        </div>
    </div>
</div>

<!-- Toast container (injected dynamically) -->

<script>
document.addEventListener('DOMContentLoaded', function () {

    // =========================================================================
    //  STATE
    // =========================================================================
    let allPlans = <?php echo json_encode($plans); ?>;
    let currentFilter = { category: 'all' };

    const STANDARD_DURATIONS = [
        { days: 30,  label: 'Monthly' },
        { days: 90,  label: '3 Month' },
        { days: 180, label: '6 Month' },
        { days: 365, label: '1 Year'  },
    ];

    // =========================================================================
    //  ELEMENTS
    // =========================================================================
    const plansGrid          = document.getElementById('plansGrid');
    const noResultsMessage   = document.getElementById('noResultsMessage');
    const planModal          = document.getElementById('planModal');
    const deleteModal        = document.getElementById('deleteModal');
    const planForm           = document.getElementById('planForm');
    const modalTitle         = document.getElementById('modalTitle');

    // =========================================================================
    //  HELPERS
    // =========================================================================
    const sanitize = str => {
        const d = document.createElement('div');
        d.textContent = str;
        return d.innerHTML;
    };

    const fmt = num => Number(num).toLocaleString();

    const showToast = (message, type = 'success') => {
        const toast = document.createElement('div');
        toast.className = `toast ${type === 'success' ? 'bg-green-600' : 'bg-red-600'}`;
        toast.textContent = message;
        document.body.appendChild(toast);
        setTimeout(() => toast.classList.add('show'), 10);
        setTimeout(() => {
            toast.classList.remove('show');
            toast.addEventListener('transitionend', () => toast.remove());
        }, 3500);
    };

    const openModal  = m => m.classList.add('is-open');
    const closeModal = m => m.classList.remove('is-open');

    // =========================================================================
    //  GROUPING — one "package" = unique (plan_name, category) combo
    // =========================================================================
    const groupPlans = (plans) => {
        const map = {};
        plans.forEach(plan => {
            const key = `${plan.plan_name}||${plan.category}`;
            if (!map[key]) {
                map[key] = {
                    plan_name:      plan.plan_name,
                    plan_name_zh:   plan.plan_name_zh,
                    category:       plan.category,
                    description:    plan.description,
                    description_zh: plan.description_zh,
                    class_pass:     plan.class_pass,
                    tiers: {},
                };
            }
            map[key].tiers[Number(plan.duration_days)] = plan;
        });
        return Object.values(map).sort((a, b) =>
            a.category.localeCompare(b.category) || a.plan_name.localeCompare(b.plan_name));
    };

    // =========================================================================
    //  RENDER
    // =========================================================================
    const CATEGORY_BADGE = {
        Child: 'bg-pink-100 text-pink-700',
        Adult: 'bg-indigo-100 text-indigo-700',
    };

    const createPackageCardHTML = pkg => {
        const name     = sanitize(pkg.plan_name);
        const nameZh   = sanitize(pkg.plan_name_zh || '');
        const cat      = sanitize(pkg.category);
        const badgeCls = CATEGORY_BADGE[pkg.category] || 'bg-gray-100 text-gray-700';

        const tierRows = STANDARD_DURATIONS.map(({ days, label }) => {
            const tier = pkg.tiers[days];
            if (!tier) return '';
            return `
                <div class="flex justify-between items-center text-sm py-1.5 border-b border-gray-100 last:border-0">
                    <span class="text-gray-500">${label}</span>
                    <span class="font-semibold text-gray-800">$${fmt(tier.price)}</span>
                </div>`;
        }).join('');

        const classBadge = pkg.class_pass == 1
            ? `<div class="bg-indigo-50 px-5 py-2 border-t border-indigo-100">
                 <p class="text-xs text-indigo-600 font-semibold">Class Pass Plan</p>
               </div>`
            : '';

        return `
            <div class="plan-card bg-white rounded-xl shadow-md overflow-hidden flex flex-col"
                 data-plan-name="${name}" data-category="${cat}">
                <div class="p-5 flex-grow">
                    <div class="flex justify-between items-start mb-3">
                        <span class="inline-block ${badgeCls} text-xs font-semibold px-2.5 py-0.5 rounded-full">${cat}</span>
                        <div class="relative" data-dropdown-container>
                            <button class="p-1.5 text-gray-400 hover:text-gray-700 hover:bg-gray-100 rounded-full transition-colors" data-dropdown-button>
                                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none"
                                     stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <circle cx="12" cy="12" r="1"/><circle cx="12" cy="5" r="1"/><circle cx="12" cy="19" r="1"/>
                                </svg>
                            </button>
                            <div class="absolute right-0 mt-2 w-40 bg-white rounded-lg shadow-lg py-1 z-20 hidden border border-gray-100" data-dropdown-menu>
                                <a href="#" class="flex items-center gap-2 px-4 py-2 text-sm text-gray-700 hover:bg-gray-50" data-action="edit">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                                    Edit Package
                                </a>
                                <a href="#" class="flex items-center gap-2 px-4 py-2 text-sm text-red-600 hover:bg-gray-50" data-action="delete">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/><path d="M10 11v6"/><path d="M14 11v6"/><path d="M9 6V4a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v2"/></svg>
                                    Delete Package
                                </a>
                            </div>
                        </div>
                    </div>
                    <h3 class="text-lg font-bold text-gray-900 leading-snug">${name}</h3>
                    <p class="text-sm text-gray-400 mb-4">${nameZh || '&nbsp;'}</p>
                    <div class="space-y-0">
                        ${tierRows || '<p class="text-sm text-gray-400 italic">No pricing tiers set yet.</p>'}
                    </div>
                </div>
                ${classBadge}
            </div>`;
    };

    const renderPlans = () => {
        const packages = groupPlans(allPlans).filter(pkg =>
            currentFilter.category === 'all' || pkg.category === currentFilter.category
        );

        plansGrid.innerHTML = '';
        if (packages.length > 0) {
            packages.forEach(pkg => plansGrid.insertAdjacentHTML('beforeend', createPackageCardHTML(pkg)));
            noResultsMessage.classList.add('hidden');
        } else {
            noResultsMessage.classList.remove('hidden');
        }
    };

    // =========================================================================
    //  MODAL: ADD
    // =========================================================================
    document.getElementById('addPlanBtn').addEventListener('click', () => {
        planForm.reset();
        modalTitle.textContent = 'Add New Package';
        planForm.old_plan_name.value = '';
        planForm.old_category.value  = '';
        openModal(planModal);
    });

    // =========================================================================
    //  MODAL: EDIT
    // =========================================================================
    const openEditModal = (planName, category) => {
        const matching = allPlans.filter(p => p.plan_name === planName && p.category === category);
        if (!matching.length) return;

        const first = matching[0];
        planForm.reset();
        modalTitle.textContent         = 'Edit Package';
        planForm.old_plan_name.value   = first.plan_name;
        planForm.old_category.value    = first.category;
        planForm.plan_name.value       = first.plan_name;
        planForm.plan_name_zh.value    = first.plan_name_zh  || '';
        planForm.category.value        = first.category;
        planForm.description.value     = first.description   || '';
        planForm.description_zh.value  = first.description_zh || '';
        planForm.class_pass.checked    = first.class_pass == 1;

        // Populate price inputs for each standard tier
        STANDARD_DURATIONS.forEach(({ days }) => {
            const tier  = matching.find(p => Number(p.duration_days) === days);
            const input = planForm.querySelector(`[name="price_${days}"]`);
            if (input) input.value = tier ? tier.price : '';
        });

        openModal(planModal);
    };

    // =========================================================================
    //  MODAL: DELETE
    // =========================================================================
    const openDeleteModal = (planName, category) => {
        document.getElementById('deletePlanName').textContent = `"${planName}" (${category})`;

        const confirmBtn    = document.getElementById('confirmDeleteBtn');
        const newConfirmBtn = confirmBtn.cloneNode(true);
        confirmBtn.parentNode.replaceChild(newConfirmBtn, confirmBtn);
        newConfirmBtn.addEventListener('click', () => handleDelete(planName, category));

        openModal(deleteModal);
    };

    // Generic close
    document.querySelectorAll('[data-close-modal]').forEach(el =>
        el.addEventListener('click', () => { closeModal(planModal); closeModal(deleteModal); })
    );

    // =========================================================================
    //  FILTER BUTTONS
    // =========================================================================
    document.querySelectorAll('.filter-btn').forEach(btn => {
        btn.addEventListener('click', function () {
            currentFilter[this.dataset.filterGroup] = this.dataset.filterValue;
            document.querySelectorAll(`.filter-btn[data-filter-group="${this.dataset.filterGroup}"]`)
                    .forEach(b => b.classList.remove('active'));
            this.classList.add('active');
            renderPlans();
        });
    });

    // =========================================================================
    //  DROPDOWN MENUS
    // =========================================================================
    document.addEventListener('click', e => {
        const dropBtn = e.target.closest('[data-dropdown-button]');
        document.querySelectorAll('[data-dropdown-menu]').forEach(menu => {
            if (!menu.closest('[data-dropdown-container]').contains(dropBtn)) {
                menu.classList.add('hidden');
            }
        });
        if (dropBtn) dropBtn.nextElementSibling.classList.toggle('hidden');
    });

    // =========================================================================
    //  CARD ACTION DELEGATION (Edit / Delete)
    // =========================================================================
    plansGrid.addEventListener('click', e => {
        e.preventDefault();
        const actionEl = e.target.closest('[data-action]');
        if (!actionEl) return;

        const card     = actionEl.closest('.plan-card');
        const planName = card.dataset.planName;
        const category = card.dataset.category;

        if (actionEl.dataset.action === 'edit')   openEditModal(planName, category);
        if (actionEl.dataset.action === 'delete') openDeleteModal(planName, category);
    });

    // =========================================================================
    //  FORM SUBMIT (Upsert Package)
    // =========================================================================
    planForm.addEventListener('submit', async e => {
        e.preventDefault();

        if (!planForm.plan_name.value.trim()) {
            showToast('Package name is required.', 'error');
            planForm.plan_name.focus();
            return;
        }

        const formData = new FormData(planForm);
        // Ensure unchecked checkbox is sent as empty
        if (!planForm.class_pass.checked) formData.delete('class_pass');

        const submitBtn = planForm.querySelector('[type="submit"]');
        submitBtn.disabled    = true;
        submitBtn.textContent = 'Saving…';

        try {
            const res  = await fetch('manage_plans.php', { method: 'POST', body: formData });
            const data = await res.json();

            if (!data.success) throw new Error(data.message);

            showToast(data.message, 'success');

            // Rebuild the local allPlans for the affected package
            const oldName = formData.get('old_plan_name') || formData.get('plan_name');
            const oldCat  = formData.get('old_category')  || formData.get('category');

            // Remove old tiers for this package
            allPlans = allPlans.filter(p => !(p.plan_name === oldName && p.category === oldCat));

            // Add updated tiers returned from server
            if (data.saved_plans && data.saved_plans.length) {
                allPlans.push(...data.saved_plans);
            }

            renderPlans();
            closeModal(planModal);
        } catch (err) {
            showToast(err.message || 'Save failed.', 'error');
        } finally {
            submitBtn.disabled    = false;
            submitBtn.textContent = 'Save Package';
        }
    });

    // =========================================================================
    //  DELETE HANDLER
    // =========================================================================
    const handleDelete = async (planName, category) => {
        const formData = new FormData();
        formData.append('action',    'delete_package');
        formData.append('plan_name', planName);
        formData.append('category',  category);

        const confirmBtn = document.getElementById('confirmDeleteBtn');
        confirmBtn.disabled    = true;
        confirmBtn.textContent = 'Deleting…';

        try {
            const res  = await fetch('manage_plans.php', { method: 'POST', body: formData });
            const data = await res.json();

            if (!data.success) throw new Error(data.message);

            showToast(data.message, 'success');
            allPlans = allPlans.filter(p => !(p.plan_name === planName && p.category === category));
            renderPlans();
            closeModal(deleteModal);
        } catch (err) {
            showToast(err.message || 'Delete failed.', 'error');
        } finally {
            confirmBtn.disabled    = false;
            confirmBtn.textContent = 'Delete Package';
        }
    };

    // =========================================================================
    //  INIT
    // =========================================================================
    renderPlans();
});
</script>
<script src="admin_i18n.js"></script>
</body>
</html>
