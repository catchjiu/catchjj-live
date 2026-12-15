<?php
require_once "../db_config.php";
session_start();
require_once "admin_auth.php";
requireAdminAccess(['admin', 'coach']);

$admin_id = $_SESSION['id'];
$message  = '';
$msg_type = '';

// ── UPLOAD DIR ─────────────────────────────────────────────────────────────
$upload_dir     = '../uploads/comp_posters/';
$upload_dir_web = 'uploads/comp_posters/';
if (!is_dir($upload_dir)) {
    mkdir($upload_dir, 0755, true);
}

// ── POST HANDLERS ──────────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $action = $_POST['action'] ?? '';

    // ── Add / Edit Competition ─────────────────────────────────────────────
    if ($action === 'save_competition') {
        $comp_id     = (int)($_POST['comp_id']     ?? 0);
        $name        = trim($_POST['name']          ?? '');
        $start_date  = trim($_POST['start_date']    ?? '');
        $end_date    = trim($_POST['end_date']      ?? '');
        $signup_url  = trim($_POST['signup_url']    ?? '');
        $description = trim($_POST['description']   ?? '');
        $is_active   = isset($_POST['is_active']) ? 1 : 0;

        // Validate end_date >= start_date
        if (!$name || !$start_date || !$end_date) {
            $message  = 'Competition name, start date, and end date are required.';
            $msg_type = 'error';
        } elseif ($end_date < $start_date) {
            $message  = 'End date cannot be before start date.';
            $msg_type = 'error';
        } else {
            // Handle poster upload
            $poster_path = null;
            if ($comp_id) {
                $existing    = mysqli_fetch_assoc(mysqli_query($link,
                    "SELECT poster_image FROM upcoming_competitions WHERE id = " . $comp_id));
                $poster_path = $existing['poster_image'] ?? null;
            }

            if (!empty($_FILES['poster_image']['tmp_name'])) {
                $allowed_types = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
                $finfo = finfo_open(FILEINFO_MIME_TYPE);
                $mime  = finfo_file($finfo, $_FILES['poster_image']['tmp_name']);
                finfo_close($finfo);

                if (!in_array($mime, $allowed_types)) {
                    $message  = 'Invalid file type. Only JPG, PNG, GIF, WEBP allowed.';
                    $msg_type = 'error';
                } elseif ($_FILES['poster_image']['size'] > 5 * 1024 * 1024) {
                    $message  = 'File too large. Maximum 5 MB.';
                    $msg_type = 'error';
                } else {
                    $ext      = pathinfo($_FILES['poster_image']['name'], PATHINFO_EXTENSION);
                    $filename = 'comp_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . strtolower($ext);
                    $dest     = $upload_dir . $filename;
                    if (move_uploaded_file($_FILES['poster_image']['tmp_name'], $dest)) {
                        if ($poster_path && file_exists('../' . $poster_path)) {
                            @unlink('../' . $poster_path);
                        }
                        $poster_path = $upload_dir_web . $filename;
                    } else {
                        $message  = 'Failed to upload poster image.';
                        $msg_type = 'error';
                    }
                }
            }

            if ($msg_type !== 'error') {
                if ($comp_id) {
                    $sql  = "UPDATE upcoming_competitions
                             SET name=?, start_date=?, end_date=?, signup_url=?, poster_image=?,
                                 description=?, is_active=?, updated_at=NOW()
                             WHERE id=?";
                    $stmt = mysqli_prepare($link, $sql);
                    mysqli_stmt_bind_param($stmt, 'ssssssii',
                        $name, $start_date, $end_date, $signup_url,
                        $poster_path, $description, $is_active, $comp_id);
                } else {
                    $sql  = "INSERT INTO upcoming_competitions
                                 (name, start_date, end_date, signup_url, poster_image, description, is_active, created_by)
                             VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
                    $stmt = mysqli_prepare($link, $sql);
                    mysqli_stmt_bind_param($stmt, 'sssssiii',
                        $name, $start_date, $end_date, $signup_url,
                        $poster_path, $description, $is_active, $admin_id);
                }
                if (mysqli_stmt_execute($stmt)) {
                    $message  = $comp_id ? 'Competition updated successfully.' : 'Competition added successfully.';
                    $msg_type = 'success';
                } else {
                    $message  = 'Database error: ' . mysqli_error($link);
                    $msg_type = 'error';
                }
                mysqli_stmt_close($stmt);
            }
        }
    }

    // ── Delete Competition ─────────────────────────────────────────────────
    if ($action === 'delete_competition') {
        $comp_id = (int)($_POST['comp_id'] ?? 0);
        if ($comp_id) {
            $row = mysqli_fetch_assoc(mysqli_query($link,
                "SELECT poster_image FROM upcoming_competitions WHERE id = " . $comp_id));
            if ($row && $row['poster_image'] && file_exists('../' . $row['poster_image'])) {
                @unlink('../' . $row['poster_image']);
            }
            mysqli_query($link, "DELETE FROM upcoming_competitions WHERE id = $comp_id");
            $message  = 'Competition deleted.';
            $msg_type = 'success';
        }
    }

    // ── Add Member to Competition ──────────────────────────────────────────
    if ($action === 'add_member_interest') {
        header('Content-Type: application/json');
        $comp_id = (int)($_POST['competition_id'] ?? 0);
        $user_id = (int)($_POST['user_id']        ?? 0);
        $status  = $_POST['status'] ?? '';
        $allowed = ['interested', 'signed_up', 'not_interested'];
        if (!$comp_id || !$user_id || !in_array($status, $allowed)) {
            echo json_encode(['success' => false, 'message' => 'Invalid parameters.']);
            exit;
        }
        $sql  = "INSERT INTO competition_interests (competition_id, user_id, status)
                 VALUES (?, ?, ?)
                 ON DUPLICATE KEY UPDATE status = VALUES(status), updated_at = NOW()";
        $stmt = mysqli_prepare($link, $sql);
        mysqli_stmt_bind_param($stmt, 'iis', $comp_id, $user_id, $status);
        if (mysqli_stmt_execute($stmt)) {
            // Return updated member info
            $member = mysqli_fetch_assoc(mysqli_query($link,
                "SELECT CONCAT(first_name, ' ', last_name) AS name, email
                 FROM users WHERE id = $user_id"));
            echo json_encode(['success' => true, 'member' => $member]);
        } else {
            echo json_encode(['success' => false, 'message' => mysqli_error($link)]);
        }
        exit;
    }

    // ── Remove Member from Competition ─────────────────────────────────────
    if ($action === 'remove_member_interest') {
        header('Content-Type: application/json');
        $comp_id = (int)($_POST['competition_id'] ?? 0);
        $user_id = (int)($_POST['user_id']        ?? 0);
        if (!$comp_id || !$user_id) {
            echo json_encode(['success' => false, 'message' => 'Invalid parameters.']);
            exit;
        }
        $stmt = mysqli_prepare($link, "DELETE FROM competition_interests WHERE competition_id = ? AND user_id = ?");
        mysqli_stmt_bind_param($stmt, 'ii', $comp_id, $user_id);
        echo mysqli_stmt_execute($stmt)
            ? json_encode(['success' => true])
            : json_encode(['success' => false, 'message' => mysqli_error($link)]);
        exit;
    }
}

// ── Fetch all competitions ─────────────────────────────────────────────────
$competitions = [];
$result_comps = mysqli_query($link,
    "SELECT * FROM upcoming_competitions ORDER BY start_date DESC");
while ($row = mysqli_fetch_assoc($result_comps)) {
    $competitions[] = $row;
}

// ── Interest summary per competition ──────────────────────────────────────
$interest_summary = [];
$result_summary   = mysqli_query($link,
    "SELECT competition_id, status, COUNT(*) AS cnt
     FROM competition_interests GROUP BY competition_id, status");
while ($row = mysqli_fetch_assoc($result_summary)) {
    $interest_summary[$row['competition_id']][$row['status']] = $row['cnt'];
}

// ── Response detail for a specific competition ─────────────────────────────
$detail_comp_id   = (int)($_GET['view_responses'] ?? 0);
$response_details = [];
if ($detail_comp_id) {
    $result_detail = mysqli_query($link,
        "SELECT ci.user_id, ci.status, ci.updated_at,
                CONCAT(u.first_name, ' ', u.last_name) AS member_name,
                u.email
         FROM competition_interests ci
         JOIN users u ON ci.user_id = u.id
         WHERE ci.competition_id = $detail_comp_id
         ORDER BY ci.status, member_name");
    while ($row = mysqli_fetch_assoc($result_detail)) {
        $response_details[] = $row;
    }
}

// ── Member Search (AJAX) ──────────────────────────────────────────────────
if (isset($_GET['member_search'])) {
    header('Content-Type: application/json');
    $term    = '%' . mysqli_real_escape_string($link, trim($_GET['member_search'])) . '%';
    $comp_id = (int)($_GET['comp_id'] ?? 0);
    $sql = "SELECT u.id, CONCAT(u.first_name, ' ', u.last_name) AS name, u.email
            FROM users u
            WHERE (CONCAT(u.first_name, ' ', u.last_name) LIKE ? OR u.email LIKE ?)
            AND u.id NOT IN (
                SELECT user_id FROM competition_interests WHERE competition_id = ?
            )
            ORDER BY u.first_name, u.last_name
            LIMIT 10";
    $stmt = mysqli_prepare($link, $sql);
    mysqli_stmt_bind_param($stmt, 'ssi', $term, $term, $comp_id);
    mysqli_stmt_execute($stmt);
    $res     = mysqli_stmt_get_result($stmt);
    $members = [];
    while ($row = mysqli_fetch_assoc($res)) {
        $members[] = $row;
    }
    echo json_encode($members);
    exit;
}

// ── Single comp for edit form ──────────────────────────────────────────────
$edit_comp = null;
$edit_id   = (int)($_GET['edit'] ?? 0);
if ($edit_id) {
    $edit_comp = mysqli_fetch_assoc(mysqli_query($link,
        "SELECT * FROM upcoming_competitions WHERE id = $edit_id"));
}

mysqli_close($link);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Upcoming Competitions - Admin</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="icon" href="/favicon.png" type="image/png">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;900&display=swap" rel="stylesheet">
    <style>body { font-family: 'Inter', sans-serif; }</style>
</head>
<body class="bg-gray-100">

<!-- Nav -->
<nav class="bg-white shadow-md">
    <div class="container mx-auto px-6 py-4 flex justify-between items-center">
        <div class="flex items-center gap-4">
            <a href="admin_dashboard.php" class="text-blue-600 hover:underline font-semibold">&larr; <span data-en="Admin Dashboard" data-zh="管理仪表盘">Admin Dashboard</span></a>
            <span class="text-gray-400">|</span>
            <span class="font-bold text-xl text-gray-800">📅 <span data-en="Upcoming Competitions" data-zh="即将到来的比赛">Upcoming Competitions</span></span>
        </div>
        <div class="flex items-center gap-3">
            <button onclick="CatchI18n.toggle()" class="i18n-toggle-btn bg-gray-100 text-gray-700 px-4 py-2 rounded-lg hover:bg-gray-200 transition font-medium text-sm">中文</button>
            <a href="../logout.php" class="bg-purple-600 text-white font-bold py-2 px-4 rounded-lg hover:bg-purple-700 transition" data-en="Logout" data-zh="退出登录">Logout</a>
        </div>
    </div>
</nav>

<div class="container mx-auto px-6 py-10">

    <?php if ($message): ?>
        <div class="mb-6 p-4 rounded-lg <?php echo $msg_type === 'success' ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800'; ?>">
            <?php echo htmlspecialchars($message); ?>
        </div>
    <?php endif; ?>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">

        <!-- ── Add / Edit Form ──────────────────────────────────────────── -->
        <div class="lg:col-span-1">
            <div class="bg-white rounded-2xl shadow-lg p-6 sticky top-6">
                <h2 class="text-2xl font-bold text-gray-800 mb-5">
                    <?php echo $edit_comp ? '✏️ Edit Competition' : '➕ Add Competition'; ?>
                </h2>
                <form method="POST" enctype="multipart/form-data" class="space-y-4">
                    <input type="hidden" name="action"  value="save_competition">
                    <input type="hidden" name="comp_id" value="<?php echo $edit_comp['id'] ?? 0; ?>">

                    <!-- Name -->
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-1">Competition Name *</label>
                        <input type="text" name="name" required
                               value="<?php echo htmlspecialchars($edit_comp['name'] ?? ''); ?>"
                               placeholder="e.g. Marianas Pro Taiwan 2026"
                               class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>

                    <!-- Date range -->
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-1">Start Date *</label>
                            <input type="date" name="start_date" required
                                   value="<?php echo htmlspecialchars($edit_comp['start_date'] ?? ''); ?>"
                                   class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500">
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-1">End Date *</label>
                            <input type="date" name="end_date" required
                                   value="<?php echo htmlspecialchars($edit_comp['end_date'] ?? ''); ?>"
                                   class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500">
                        </div>
                    </div>

                    <!-- Signup URL -->
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-1">Sign-Up Link URL</label>
                        <input type="url" name="signup_url"
                               value="<?php echo htmlspecialchars($edit_comp['signup_url'] ?? ''); ?>"
                               placeholder="https://smoothcomp.com/..."
                               class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <p class="text-xs text-gray-400 mt-1">Optional — shown as a button to members</p>
                    </div>

                    <!-- Poster -->
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-1">Competition Poster</label>
                        <?php if (!empty($edit_comp['poster_image'])): ?>
                            <div class="mb-2">
                                <img src="../<?php echo htmlspecialchars($edit_comp['poster_image']); ?>"
                                     alt="Current poster" class="h-32 w-full object-cover rounded-lg border">
                                <p class="text-xs text-gray-400 mt-1">Upload a new file to replace.</p>
                            </div>
                        <?php endif; ?>
                        <input type="file" name="poster_image" accept="image/*"
                               class="w-full text-sm text-gray-600 file:mr-3 file:py-2 file:px-4 file:rounded-lg file:border-0 file:font-semibold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100">
                        <p class="text-xs text-gray-400 mt-1">JPG, PNG, WEBP — max 5 MB</p>
                    </div>

                    <!-- Description -->
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-1">Description</label>
                        <textarea name="description" rows="4"
                                  class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500 resize-y"
                                  placeholder="Location, categories, divisions…"><?php echo htmlspecialchars($edit_comp['description'] ?? ''); ?></textarea>
                    </div>

                    <!-- Active toggle -->
                    <div class="flex items-center gap-2">
                        <input type="checkbox" name="is_active" id="is_active" value="1"
                               <?php echo (!$edit_comp || $edit_comp['is_active']) ? 'checked' : ''; ?>
                               class="w-4 h-4 text-blue-600 rounded">
                        <label for="is_active" class="text-sm font-semibold text-gray-700">Visible to members</label>
                    </div>

                    <div class="flex gap-3 pt-1">
                        <button type="submit"
                                class="flex-1 bg-blue-600 text-white font-bold py-2.5 px-4 rounded-lg hover:bg-blue-700 transition">
                            <?php echo $edit_comp ? 'Update Competition' : 'Add Competition'; ?>
                        </button>
                        <?php if ($edit_comp): ?>
                            <a href="manage_upcoming_competitions.php"
                               class="flex-1 text-center bg-gray-200 text-gray-700 font-bold py-2.5 px-4 rounded-lg hover:bg-gray-300 transition">
                                Cancel
                            </a>
                        <?php endif; ?>
                    </div>
                </form>
            </div>
        </div>

        <!-- ── Right: List + Responses ────────────────────────────────── -->
        <div class="lg:col-span-2 space-y-6">

            <!-- Response Detail View -->
            <?php if ($detail_comp_id): ?>
                <?php
                    $detail_name = '';
                    foreach ($competitions as $c) {
                        if ($c['id'] == $detail_comp_id) { $detail_name = $c['name']; break; }
                    }
                    $status_labels = [
                        'interested'     => ['label' => '⭐ Interested',     'cls' => 'bg-yellow-100 text-yellow-800'],
                        'signed_up'      => ['label' => '✅ Signed Up',      'cls' => 'bg-green-100 text-green-800'],
                        'not_interested' => ['label' => '❌ Not Interested',  'cls' => 'bg-gray-100 text-gray-600'],
                    ];
                    $grouped = [];
                    foreach ($response_details as $r) { $grouped[$r['status']][] = $r; }
                ?>
                <div class="bg-white rounded-2xl shadow-lg p-6" id="responses-panel">
                    <div class="flex justify-between items-center mb-4">
                        <h3 class="text-xl font-bold text-gray-800">Member Responses — <?php echo htmlspecialchars($detail_name); ?></h3>
                        <a href="manage_upcoming_competitions.php" class="text-sm text-blue-600 hover:underline">✕ Close</a>
                    </div>

                    <!-- Add Member Panel -->
                    <div class="bg-gray-50 border border-gray-200 rounded-xl p-4 mb-6">
                        <h4 class="font-bold text-gray-700 mb-3">➕ Add Member</h4>
                        <div class="flex flex-col sm:flex-row gap-3">
                            <div class="relative flex-grow">
                                <input type="text" id="member-search-input"
                                       placeholder="Search by name or email…"
                                       autocomplete="off"
                                       class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                                <div id="member-search-results"
                                     class="absolute left-0 right-0 top-full mt-1 bg-white border border-gray-200 rounded-lg shadow-lg z-10 hidden max-h-52 overflow-y-auto"></div>
                            </div>
                            <select id="member-status-select"
                                    class="border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 bg-white">
                                <option value="interested">⭐ Interested</option>
                                <option value="signed_up">✅ Signed Up</option>
                                <option value="not_interested">❌ Not Interested</option>
                            </select>
                            <button id="add-member-btn" disabled
                                    class="bg-blue-600 text-white text-sm font-bold px-4 py-2 rounded-lg hover:bg-blue-700 transition disabled:opacity-40 disabled:cursor-not-allowed whitespace-nowrap">
                                Add Member
                            </button>
                        </div>
                        <p id="add-member-feedback" class="text-sm mt-2 hidden"></p>
                    </div>

                    <!-- Response Tables -->
                    <div id="response-tables">
                    <?php if (empty($response_details)): ?>
                        <p class="text-gray-400" id="no-responses-msg">No responses yet.</p>
                    <?php endif; ?>
                    <?php foreach ($status_labels as $key => $meta):
                        if (empty($grouped[$key])) continue; ?>
                        <div class="mb-5 status-group" data-status="<?php echo $key; ?>">
                            <h4 class="font-bold text-gray-700 mb-2">
                                <?php echo $meta['label']; ?>
                                <span class="ml-1 text-xs font-semibold px-2 py-0.5 rounded-full <?php echo $meta['cls']; ?> count-badge">
                                    <?php echo count($grouped[$key]); ?>
                                </span>
                            </h4>
                            <div class="overflow-x-auto">
                                <table class="min-w-full text-sm border rounded-lg overflow-hidden">
                                    <thead class="bg-gray-50">
                                        <tr>
                                            <th class="text-left py-2 px-3 text-gray-500 font-semibold">Name</th>
                                            <th class="text-left py-2 px-3 text-gray-500 font-semibold">Email</th>
                                            <th class="text-left py-2 px-3 text-gray-500 font-semibold">Responded</th>
                                            <th class="py-2 px-3"></th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($grouped[$key] as $r): ?>
                                            <tr class="border-t hover:bg-gray-50" data-user-id="<?php echo htmlspecialchars($r['user_id']); ?>">
                                                <td class="py-2 px-3 font-medium"><?php echo htmlspecialchars($r['member_name']); ?></td>
                                                <td class="py-2 px-3 text-gray-500"><?php echo htmlspecialchars($r['email']); ?></td>
                                                <td class="py-2 px-3 text-gray-400"><?php echo date('M j, Y', strtotime($r['updated_at'])); ?></td>
                                                <td class="py-2 px-3 text-right">
                                                    <button class="remove-member-btn text-xs text-red-500 hover:text-red-700 font-semibold px-2 py-1 rounded hover:bg-red-50 transition"
                                                            data-user-id="<?php echo $r['user_id']; ?>"
                                                            data-name="<?php echo htmlspecialchars($r['member_name']); ?>">
                                                        ✕ Remove
                                                    </button>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Competition Cards -->
            <div>
                <h2 class="text-2xl font-bold text-gray-800 mb-4">All Competitions</h2>

                <?php if (empty($competitions)): ?>
                    <div class="bg-white rounded-2xl shadow p-10 text-center text-gray-400">
                        No competitions added yet. Use the form to add your first one.
                    </div>
                <?php endif; ?>

                <?php foreach ($competitions as $comp):
                    $summary       = $interest_summary[$comp['id']] ?? [];
                    $n_interested  = $summary['interested']     ?? 0;
                    $n_signed_up   = $summary['signed_up']      ?? 0;
                    $n_not         = $summary['not_interested'] ?? 0;
                    $is_past       = strtotime($comp['end_date']) < strtotime(date('Y-m-d'));

                    // Format date range
                    $s = date('M j', strtotime($comp['start_date']));
                    $e = date('M j, Y', strtotime($comp['end_date']));
                    $date_range = (date('Y-m-d', strtotime($comp['start_date'])) === date('Y-m-d', strtotime($comp['end_date'])))
                        ? date('F j, Y', strtotime($comp['start_date']))
                        : "$s – $e";
                ?>
                    <div class="bg-white rounded-2xl shadow-lg p-5 flex flex-col sm:flex-row gap-4 mb-4">
                        <?php if (!empty($comp['poster_image'])): ?>
                            <div class="flex-shrink-0">
                                <img src="../<?php echo htmlspecialchars($comp['poster_image']); ?>"
                                     alt="Poster" class="w-24 h-24 object-cover rounded-xl border">
                            </div>
                        <?php endif; ?>

                        <div class="flex-grow min-w-0">
                            <div class="flex items-start justify-between gap-2 flex-wrap">
                                <div class="min-w-0">
                                    <h3 class="text-lg font-bold text-gray-900 truncate"><?php echo htmlspecialchars($comp['name']); ?></h3>
                                    <p class="text-sm text-blue-600 font-semibold">📅 <?php echo $date_range; ?>
                                        <?php if ($is_past): ?>
                                            <span class="ml-2 text-xs bg-gray-200 text-gray-500 px-2 py-0.5 rounded-full">Past</span>
                                        <?php endif; ?>
                                    </p>
                                    <?php if (!$comp['is_active']): ?>
                                        <span class="text-xs bg-red-100 text-red-600 px-2 py-0.5 rounded-full">Hidden from members</span>
                                    <?php endif; ?>
                                    <?php if (!empty($comp['signup_url'])): ?>
                                        <a href="<?php echo htmlspecialchars($comp['signup_url']); ?>" target="_blank"
                                           class="text-xs text-indigo-600 hover:underline block mt-0.5">🔗 Sign-Up Link</a>
                                    <?php endif; ?>
                                </div>
                                <div class="flex gap-2 flex-shrink-0">
                                    <a href="manage_upcoming_competitions.php?edit=<?php echo $comp['id']; ?>"
                                       class="text-sm bg-blue-100 text-blue-700 font-semibold px-3 py-1.5 rounded-lg hover:bg-blue-200 transition">Edit</a>
                                    <a href="manage_upcoming_competitions.php?view_responses=<?php echo $comp['id']; ?>"
                                       class="text-sm bg-purple-100 text-purple-700 font-semibold px-3 py-1.5 rounded-lg hover:bg-purple-200 transition">Responses</a>
                                    <form method="POST" class="inline"
                                          onsubmit="return confirm('Delete this competition and all responses? This cannot be undone.');">
                                        <input type="hidden" name="action"  value="delete_competition">
                                        <input type="hidden" name="comp_id" value="<?php echo $comp['id']; ?>">
                                        <button type="submit"
                                                class="text-sm bg-red-100 text-red-700 font-semibold px-3 py-1.5 rounded-lg hover:bg-red-200 transition">Delete</button>
                                    </form>
                                </div>
                            </div>

                            <!-- Response counters -->
                            <div class="flex flex-wrap gap-2 mt-3">
                                <span class="text-sm bg-yellow-50 border border-yellow-200 text-yellow-800 px-3 py-1 rounded-full">⭐ <?php echo $n_interested; ?> Interested</span>
                                <span class="text-sm bg-green-50  border border-green-200  text-green-800  px-3 py-1 rounded-full">✅ <?php echo $n_signed_up; ?> Signed Up</span>
                                <span class="text-sm bg-gray-50   border border-gray-200   text-gray-600   px-3 py-1 rounded-full">❌ <?php echo $n_not; ?> Not Interested</span>
                            </div>

                            <?php if (!empty($comp['description'])): ?>
                                <p class="text-sm text-gray-400 mt-2 line-clamp-2">
                                    <?php echo htmlspecialchars(substr($comp['description'], 0, 150)) . (strlen($comp['description']) > 150 ? '…' : ''); ?>
                                </p>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

    </div>
</div>

<!-- Auto-set end_date >= start_date -->
<script>
    const startInput = document.querySelector('input[name="start_date"]');
    const endInput   = document.querySelector('input[name="end_date"]');
    if (startInput && endInput) {
        startInput.addEventListener('change', () => {
            if (!endInput.value || endInput.value < startInput.value) {
                endInput.value = startInput.value;
            }
            endInput.min = startInput.value;
        });
        if (startInput.value) endInput.min = startInput.value;
    }
</script>

<?php if ($detail_comp_id): ?>
<script>
(function() {
    const COMP_ID      = <?php echo $detail_comp_id; ?>;
    const PAGE_URL     = window.location.pathname.split('?')[0];

    const searchInput  = document.getElementById('member-search-input');
    const resultsBox   = document.getElementById('member-search-results');
    const statusSelect = document.getElementById('member-status-select');
    const addBtn       = document.getElementById('add-member-btn');
    const feedback     = document.getElementById('add-member-feedback');

    let selectedMember = null;
    let searchTimer    = null;

    const statusMeta = {
        interested:     { label: '⭐ Interested',     cls: 'bg-yellow-100 text-yellow-800' },
        signed_up:      { label: '✅ Signed Up',      cls: 'bg-green-100 text-green-800'  },
        not_interested: { label: '❌ Not Interested',  cls: 'bg-gray-100 text-gray-600'   },
    };

    // ── Search input ──────────────────────────────────────────────────────
    searchInput.addEventListener('input', () => {
        clearTimeout(searchTimer);
        const q = searchInput.value.trim();
        if (q.length < 2) { resultsBox.classList.add('hidden'); return; }
        searchTimer = setTimeout(() => fetchMembers(q), 250);
    });

    searchInput.addEventListener('keydown', e => {
        if (e.key === 'Escape') { resultsBox.classList.add('hidden'); }
    });

    document.addEventListener('click', e => {
        if (!resultsBox.contains(e.target) && e.target !== searchInput) {
            resultsBox.classList.add('hidden');
        }
    });

    async function fetchMembers(q) {
        try {
            const res  = await fetch(`${PAGE_URL}?member_search=${encodeURIComponent(q)}&comp_id=${COMP_ID}`);
            const list = await res.json();
            renderResults(list);
        } catch(e) { console.error(e); }
    }

    function renderResults(list) {
        resultsBox.innerHTML = '';
        if (!list.length) {
            resultsBox.innerHTML = '<p class="px-3 py-2 text-sm text-gray-400">No members found (already added or no match).</p>';
            resultsBox.classList.remove('hidden');
            return;
        }
        list.forEach(m => {
            const div = document.createElement('div');
            div.className = 'px-3 py-2 text-sm hover:bg-blue-50 cursor-pointer border-b last:border-0';
            div.innerHTML = `<span class="font-semibold text-gray-800">${escHtml(m.name)}</span>
                             <span class="text-gray-400 ml-1">${escHtml(m.email)}</span>`;
            div.addEventListener('click', () => {
                selectedMember = m;
                searchInput.value = `${m.name} (${m.email})`;
                resultsBox.classList.add('hidden');
                addBtn.disabled = false;
            });
            resultsBox.appendChild(div);
        });
        resultsBox.classList.remove('hidden');
    }

    // Clear selection when user edits after choosing
    searchInput.addEventListener('input', () => {
        if (selectedMember && searchInput.value !== `${selectedMember.name} (${selectedMember.email})`) {
            selectedMember = null;
            addBtn.disabled = true;
        }
    });

    // ── Add member ────────────────────────────────────────────────────────
    addBtn.addEventListener('click', async () => {
        if (!selectedMember) return;
        addBtn.disabled = true;
        showFeedback('Adding…', 'text-gray-500');

        const fd = new FormData();
        fd.append('action',         'add_member_interest');
        fd.append('competition_id', COMP_ID);
        fd.append('user_id',        selectedMember.id);
        fd.append('status',         statusSelect.value);

        try {
            const res  = await fetch(PAGE_URL, { method: 'POST', body: fd });
            const data = await res.json();
            if (data.success) {
                addRowToTable(selectedMember, statusSelect.value);
                showFeedback(`✅ ${escHtml(selectedMember.name)} added as "${statusMeta[statusSelect.value].label}".`, 'text-green-600');
                searchInput.value = '';
                selectedMember    = null;
            } else {
                showFeedback('❌ ' + (data.message || 'Failed to add member.'), 'text-red-600');
                addBtn.disabled = false;
            }
        } catch(e) {
            showFeedback('❌ Network error.', 'text-red-600');
            addBtn.disabled = false;
        }
    });

    function addRowToTable(member, status) {
        // Find or create the status group
        let group = document.querySelector(`.status-group[data-status="${status}"]`);
        const noMsg = document.getElementById('no-responses-msg');
        if (noMsg) noMsg.remove();

        if (!group) {
            const meta = statusMeta[status];
            group = document.createElement('div');
            group.className = 'mb-5 status-group';
            group.dataset.status = status;
            group.innerHTML = `
                <h4 class="font-bold text-gray-700 mb-2">
                    ${meta.label}
                    <span class="ml-1 text-xs font-semibold px-2 py-0.5 rounded-full ${meta.cls} count-badge">0</span>
                </h4>
                <div class="overflow-x-auto">
                    <table class="min-w-full text-sm border rounded-lg overflow-hidden">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="text-left py-2 px-3 text-gray-500 font-semibold">Name</th>
                                <th class="text-left py-2 px-3 text-gray-500 font-semibold">Email</th>
                                <th class="text-left py-2 px-3 text-gray-500 font-semibold">Responded</th>
                                <th class="py-2 px-3"></th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                    </table>
                </div>`;
            document.getElementById('response-tables').appendChild(group);
            bindRemoveButtons(group);
        }

        const tbody = group.querySelector('tbody');
        const tr    = document.createElement('tr');
        tr.className = 'border-t hover:bg-gray-50';
        tr.dataset.userId = member.id;
        tr.innerHTML = `
            <td class="py-2 px-3 font-medium">${escHtml(member.name)}</td>
            <td class="py-2 px-3 text-gray-500">${escHtml(member.email)}</td>
            <td class="py-2 px-3 text-gray-400">Just now</td>
            <td class="py-2 px-3 text-right">
                <button class="remove-member-btn text-xs text-red-500 hover:text-red-700 font-semibold px-2 py-1 rounded hover:bg-red-50 transition"
                        data-user-id="${member.id}"
                        data-name="${escHtml(member.name)}">✕ Remove</button>
            </td>`;
        tbody.appendChild(tr);

        // Update badge count
        const badge = group.querySelector('.count-badge');
        badge.textContent = parseInt(badge.textContent || 0) + 1;

        // Bind the new row's remove button
        tr.querySelector('.remove-member-btn').addEventListener('click', handleRemove);
    }

    // ── Remove member ─────────────────────────────────────────────────────
    function handleRemove(e) {
        const btn    = e.currentTarget;
        const userId = btn.dataset.userId;
        const name   = btn.dataset.name;
        if (!confirm(`Remove ${name} from this competition?`)) return;

        const fd = new FormData();
        fd.append('action',         'remove_member_interest');
        fd.append('competition_id', COMP_ID);
        fd.append('user_id',        userId);

        fetch(PAGE_URL, { method: 'POST', body: fd })
            .then(r => r.json())
            .then(data => {
                if (data.success) {
                    const row   = btn.closest('tr');
                    const group = row.closest('.status-group');
                    const badge = group.querySelector('.count-badge');
                    const count = parseInt(badge.textContent) - 1;
                    row.remove();
                    if (count <= 0) {
                        group.remove();
                    } else {
                        badge.textContent = count;
                    }
                } else {
                    alert('Failed to remove: ' + (data.message || 'Unknown error'));
                }
            })
            .catch(() => alert('Network error. Please try again.'));
    }

    function bindRemoveButtons(scope) {
        (scope || document).querySelectorAll('.remove-member-btn').forEach(btn => {
            btn.addEventListener('click', handleRemove);
        });
    }

    bindRemoveButtons();

    // ── Helpers ───────────────────────────────────────────────────────────
    function showFeedback(msg, cls) {
        feedback.className = `text-sm mt-2 ${cls}`;
        feedback.textContent = msg;
        feedback.classList.remove('hidden');
        setTimeout(() => feedback.classList.add('hidden'), 4000);
    }

    function escHtml(str) {
        return String(str).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
    }
})();
</script>
<?php endif; ?>
<script src="admin_i18n.js"></script>
</body>
</html>
