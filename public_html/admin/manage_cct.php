<?php
require_once "../db_config.php";
session_start();
require_once "admin_auth.php";
require_once dirname(__DIR__) . "/cct_helpers.php";
requireAdminAccess(["admin", "coach"]);

ensureCctRegistrationsTable($link);

$search = trim($_GET["search"] ?? "");
$status_filter = $_GET["status_filter"] ?? "";

$sql = "SELECT
            r.*,
            a.first_name AS athlete_first_name,
            a.last_name AS athlete_last_name,
            a.chinese_name AS athlete_chinese_name,
            a.email AS athlete_email,
            a.phone_number AS athlete_phone,
            a.line_id AS athlete_line,
            a.belt_color AS athlete_belt,
            a.member_type AS athlete_member_type,
            a.dob AS athlete_dob,
            s.first_name AS submitter_first_name,
            s.last_name AS submitter_last_name,
            s.email AS submitter_email,
            s.phone_number AS submitter_phone,
            s.role AS submitter_role
        FROM cct_registrations r
        LEFT JOIN users a ON a.id = r.athlete_user_id
        LEFT JOIN users s ON s.id = r.user_id
        WHERE 1=1";

$params = [];
$types = "";

if ($search !== "") {
    $sql .= " AND (
        a.first_name LIKE ? OR a.last_name LIKE ? OR a.chinese_name LIKE ?
        OR a.email LIKE ? OR a.phone_number LIKE ?
        OR s.first_name LIKE ? OR s.last_name LIKE ? OR s.email LIKE ?
    )";
    $search_param = "%" . $search . "%";
    for ($i = 0; $i < 8; $i++) {
        $params[] = $search_param;
        $types .= "s";
    }
}

if ($status_filter !== "") {
    $sql .= " AND r.status = ?";
    $params[] = $status_filter;
    $types .= "s";
}

$sql .= " ORDER BY FIELD(r.status, 'pending', 'approved', 'waitlisted', 'rejected', 'removed'), r.created_at DESC";

$stmt = mysqli_prepare($link, $sql);
if (!empty($params)) {
    mysqli_stmt_bind_param($stmt, $types, ...$params);
}
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$requests = mysqli_fetch_all($result, MYSQLI_ASSOC);
mysqli_stmt_close($stmt);

$stats = getCctStats($link);
mysqli_close($link);

function cctBadgeClass($status) {
    $map = [
        'pending' => 'status-pending',
        'approved' => 'status-approved',
        'waitlisted' => 'status-waitlisted',
        'rejected' => 'status-rejected',
        'removed' => 'status-removed',
    ];
    return $map[$status] ?? 'status-pending';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kids CCT Requests - Catch Jiu Jitsu Admin</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="icon" href="/favicon.png" type="image/png">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        body {
            font-family: "Inter", -apple-system, BlinkMacSystemFont, sans-serif;
            background: linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%);
            min-height: 100vh;
        }
        .glass-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border: 1px solid rgba(255, 255, 255, 0.2);
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.1);
        }
        .status-badge {
            font-size: 0.75rem;
            font-weight: 600;
            padding: 0.25rem 0.5rem;
            border-radius: 0.375rem;
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }
        .status-pending { background: #fef3c7; color: #d97706; }
        .status-approved { background: #d1fae5; color: #059669; }
        .status-waitlisted { background: #dbeafe; color: #1e40af; }
        .status-rejected { background: #fee2e2; color: #dc2626; }
        .status-removed { background: #e5e7eb; color: #4b5563; }
    </style>
</head>
<body class="min-h-screen">
    <nav class="glass-card shadow-lg">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between items-center py-4">
                <div class="flex items-center space-x-6">
                    <a href="admin_dashboard.php" class="text-gray-600 hover:text-gray-900 transition-colors duration-200 flex items-center">
                        <i class="fas fa-arrow-left mr-2"></i>
                        <span class="font-medium">Dashboard</span>
                    </a>
                    <div class="h-6 w-px bg-gray-300"></div>
                    <h1 class="text-2xl font-bold text-gray-900">Kids CCT Requests</h1>
                </div>
                <a href="../logout.php" class="bg-gray-100 text-gray-700 px-4 py-2 rounded-lg hover:bg-gray-200 transition-colors duration-200 font-medium">
                    <i class="fas fa-sign-out-alt mr-2"></i>Logout
                </a>
            </div>
        </div>
    </nav>

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <div class="text-center mb-8">
            <h2 class="text-3xl font-bold text-gray-900 mb-2">Catch Comp Team Interest</h2>
            <p class="text-lg text-gray-600">People who requested entry to Kids CCT. First intake is limited to 10 members.</p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-5 gap-6 mb-8">
            <div class="glass-card rounded-xl p-6">
                <p class="text-sm font-medium text-gray-600">Total requests</p>
                <p class="text-2xl font-bold text-gray-900"><?php echo (int) $stats['total']; ?></p>
            </div>
            <div class="glass-card rounded-xl p-6">
                <p class="text-sm font-medium text-gray-600">Pending</p>
                <p class="text-2xl font-bold text-amber-600"><?php echo (int) $stats['pending']; ?></p>
            </div>
            <div class="glass-card rounded-xl p-6">
                <p class="text-sm font-medium text-gray-600">Approved</p>
                <p class="text-2xl font-bold text-green-600"><?php echo (int) $stats['approved']; ?> / 10</p>
            </div>
            <div class="glass-card rounded-xl p-6">
                <p class="text-sm font-medium text-gray-600">Waitlisted</p>
                <p class="text-2xl font-bold text-blue-600"><?php echo (int) $stats['waitlisted']; ?></p>
            </div>
            <div class="glass-card rounded-xl p-6">
                <p class="text-sm font-medium text-gray-600">Rejected / Removed</p>
                <p class="text-2xl font-bold text-gray-700"><?php echo (int) $stats['rejected'] + (int) $stats['removed']; ?></p>
            </div>
        </div>

        <div class="glass-card rounded-xl p-6 mb-8">
            <form method="GET" class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Search</label>
                    <input type="text" name="search" value="<?php echo htmlspecialchars($search); ?>"
                           placeholder="Athlete, parent, email, or phone..."
                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Status</label>
                    <select name="status_filter" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                        <option value="">All statuses</option>
                        <?php foreach (['pending', 'approved', 'waitlisted', 'rejected', 'removed'] as $status_option): ?>
                            <option value="<?php echo $status_option; ?>" <?php echo $status_filter === $status_option ? 'selected' : ''; ?>>
                                <?php echo ucfirst($status_option); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="flex items-end">
                    <button type="submit" class="w-full bg-blue-600 text-white font-medium py-2 px-4 rounded-lg hover:bg-blue-700 transition-colors">
                        <i class="fas fa-search mr-2"></i>Filter
                    </button>
                </div>
            </form>
        </div>

        <div class="glass-card rounded-xl overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Athlete</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Submitted by</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Contact</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Requested</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Notes</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        <?php foreach ($requests as $row): ?>
                            <?php
                                $athlete_name = trim(($row['athlete_first_name'] ?? '') . ' ' . ($row['athlete_last_name'] ?? ''));
                                $submitter_name = trim(($row['submitter_first_name'] ?? '') . ' ' . ($row['submitter_last_name'] ?? ''));
                                $age = calculateAgeFromDob($row['athlete_dob'] ?? null);
                                $phone = $row['athlete_phone'] ?: $row['submitter_phone'];
                                $email = $row['athlete_email'] ?: $row['submitter_email'];
                            ?>
                            <tr class="hover:bg-gray-50" data-id="<?php echo (int) $row['id']; ?>">
                                <td class="px-6 py-4">
                                    <div class="text-sm font-medium text-gray-900"><?php echo htmlspecialchars($athlete_name !== '' ? $athlete_name : 'Unknown'); ?></div>
                                    <?php if (!empty($row['athlete_chinese_name'])): ?>
                                        <div class="text-sm text-gray-500"><?php echo htmlspecialchars($row['athlete_chinese_name']); ?></div>
                                    <?php endif; ?>
                                    <div class="text-xs text-gray-500 mt-1">
                                        <?php echo htmlspecialchars($row['athlete_member_type'] ?: 'N/A'); ?>
                                        <?php if (!empty($row['athlete_belt'])): ?> · <?php echo htmlspecialchars($row['athlete_belt']); ?> belt<?php endif; ?>
                                        <?php if ($age !== null): ?> · Age <?php echo (int) $age; ?><?php endif; ?>
                                    </div>
                                </td>
                                <td class="px-6 py-4">
                                    <div class="text-sm text-gray-900"><?php echo htmlspecialchars($submitter_name !== '' ? $submitter_name : 'Unknown'); ?></div>
                                    <div class="text-xs text-gray-500"><?php echo htmlspecialchars($row['submitter_role'] ?? ''); ?></div>
                                </td>
                                <td class="px-6 py-4">
                                    <div class="text-sm text-gray-900"><?php echo htmlspecialchars($email ?: '—'); ?></div>
                                    <div class="text-sm text-gray-500"><?php echo htmlspecialchars($phone ?: '—'); ?></div>
                                    <?php if (!empty($row['athlete_line'])): ?>
                                        <div class="text-xs text-gray-500">LINE: <?php echo htmlspecialchars($row['athlete_line']); ?></div>
                                    <?php endif; ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                    <?php echo date('M j, Y g:ia', strtotime($row['created_at'])); ?>
                                    <div class="text-xs text-gray-400"><?php echo strtoupper($row['language']); ?></div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <span class="status-badge <?php echo cctBadgeClass($row['status']); ?>"><?php echo htmlspecialchars($row['status']); ?></span>
                                    <select class="status-select mt-2 w-full text-sm border border-gray-300 rounded-lg px-2 py-1">
                                        <?php foreach (['pending', 'approved', 'waitlisted', 'rejected', 'removed'] as $status_option): ?>
                                            <option value="<?php echo $status_option; ?>" <?php echo $row['status'] === $status_option ? 'selected' : ''; ?>>
                                                <?php echo ucfirst($status_option); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </td>
                                <td class="px-6 py-4">
                                    <textarea class="notes-input w-40 md:w-56 text-sm border border-gray-300 rounded-lg px-2 py-1" rows="3" placeholder="Admin notes"><?php echo htmlspecialchars($row['admin_notes'] ?? ''); ?></textarea>
                                    <button class="save-notes-btn mt-2 text-xs bg-gray-800 text-white px-3 py-1 rounded-lg hover:bg-gray-900">Save notes</button>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                    <button class="save-status-btn text-blue-600 hover:text-blue-900 mr-3">Update</button>
                                    <button class="delete-btn text-red-600 hover:text-red-900">Delete</button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <?php if (empty($requests)): ?>
            <div class="text-center py-12">
                <div class="w-24 h-24 bg-gray-100 rounded-full flex items-center justify-center mx-auto mb-6">
                    <i class="fas fa-trophy text-3xl text-gray-400"></i>
                </div>
                <h3 class="text-xl font-medium text-gray-900 mb-2">No CCT requests yet</h3>
                <p class="text-gray-500">When families request entry, they will appear here.</p>
            </div>
        <?php endif; ?>
    </div>

    <script>
    async function postCct(formData) {
        const response = await fetch('cct_handler.php', { method: 'POST', body: formData });
        return response.json();
    }

    document.querySelectorAll('tr[data-id]').forEach(function (row) {
        const id = row.dataset.id;

        row.querySelector('.save-status-btn').addEventListener('click', async function () {
            const formData = new FormData();
            formData.append('action', 'update_status');
            formData.append('id', id);
            formData.append('status', row.querySelector('.status-select').value);
            const result = await postCct(formData);
            alert(result.message);
            if (result.success) window.location.reload();
        });

        row.querySelector('.save-notes-btn').addEventListener('click', async function () {
            const formData = new FormData();
            formData.append('action', 'update_notes');
            formData.append('id', id);
            formData.append('admin_notes', row.querySelector('.notes-input').value);
            const result = await postCct(formData);
            alert(result.message);
        });

        row.querySelector('.delete-btn').addEventListener('click', async function () {
            if (!confirm('Delete this CCT request? The family will be able to submit again.')) return;
            const formData = new FormData();
            formData.append('action', 'delete');
            formData.append('id', id);
            const result = await postCct(formData);
            alert(result.message);
            if (result.success) window.location.reload();
        });
    });
    </script>
</body>
</html>
