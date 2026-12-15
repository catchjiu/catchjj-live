<?php
// Pending Members Export Tool
// Lists members with pending payment status for more than a month
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Use __DIR__ to get the absolute path to this file's directory, then go up one level
require_once __DIR__ . "/../db_config.php";
session_start();
require_once __DIR__ . "/admin_auth.php";
requireAdminAccess(['admin']);

// Handle CSV export
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    // Query for members without an active membership
    $sql = "SELECT 
                u.id,
                u.first_name,
                u.last_name,
                u.email,
                u.phone_number,
                u.member_type,
                MAX(m.end_date) as last_membership_end_date,
                DATEDIFF(NOW(), COALESCE(MAX(m.end_date), u.created_at)) as days_since_membership
            FROM users u
            LEFT JOIN active_memberships m ON u.id = m.user_id
            WHERE u.role = 'member'
                AND u.role != 'competitor'
                AND NOT EXISTS (
                    SELECT 1 
                    FROM active_memberships am 
                    WHERE am.user_id = u.id 
                    AND am.end_date >= CURDATE()
                )
            GROUP BY u.id, u.first_name, u.last_name, u.email, u.phone_number, u.member_type, u.created_at
            ORDER BY u.last_name, u.first_name";
    
    $result = mysqli_query($link, $sql);
    
    if (!$result) {
        // Log error and show user-friendly message
        error_log("CSV Export Error: " . mysqli_error($link));
        header('Content-Type: text/html; charset=utf-8');
        die("Error generating CSV export. Please check the error logs or contact the administrator.");
    }
    
    // Set headers for CSV download
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="members_without_active_membership_' . date('Y-m-d') . '.csv"');
    
    // Create output stream
    $output = fopen('php://output', 'w');
    
    // Add BOM for UTF-8 (helps Excel display correctly)
    fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));
    
    // Write CSV header
    fputcsv($output, ['First Name', 'Last Name', 'Full Name', 'Email', 'Phone Number', 'Member Type', 'Last Membership End Date', 'Days Since Membership']);
    
    // Write data rows
    while ($row = mysqli_fetch_assoc($result)) {
        $full_name = trim($row['first_name'] . ' ' . $row['last_name']);
        fputcsv($output, [
            $row['first_name'],
            $row['last_name'],
            $full_name,
            $row['email'],
            $row['phone_number'] ?? '',
            $row['member_type'] ?? '',
            $row['last_membership_end_date'] ?? 'Never',
            $row['days_since_membership'] ?? ''
        ]);
    }
    
    fclose($output);
    mysqli_close($link);
    exit;
}

// Regular page display - Query for members without active membership
// First, check if the table exists
$table_check = mysqli_query($link, "SHOW TABLES LIKE 'active_memberships'");
if (!$table_check || mysqli_num_rows($table_check) == 0) {
    $sql_error = "The 'active_memberships' table does not exist in the database.";
    $pending_members = [];
} else {
    // Query for members without an active membership
    $sql = "SELECT 
                u.id,
                u.first_name,
                u.last_name,
                u.email,
                u.phone_number,
                u.member_type,
                MAX(m.end_date) as last_membership_end_date,
                DATEDIFF(NOW(), COALESCE(MAX(m.end_date), u.created_at)) as days_since_membership
            FROM users u
            LEFT JOIN active_memberships m ON u.id = m.user_id
            WHERE u.role = 'member'
                AND u.role != 'competitor'
                AND NOT EXISTS (
                    SELECT 1 
                    FROM active_memberships am 
                    WHERE am.user_id = u.id 
                    AND am.end_date >= CURDATE()
                )
            GROUP BY u.id, u.first_name, u.last_name, u.email, u.phone_number, u.member_type, u.created_at
            ORDER BY u.last_name, u.first_name";

    $result = mysqli_query($link, $sql);
    $pending_members = [];

    if (!$result) {
        // Log the error for debugging
        $sql_error = mysqli_error($link);
        error_log("SQL Error in pending_members_export.php: " . $sql_error);
        error_log("SQL Query: " . $sql);
    } else {
        while ($row = mysqli_fetch_assoc($result)) {
            $pending_members[] = $row;
        }
    }
}

$total_count = count($pending_members);
mysqli_close($link);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Members Without Active Membership - Admin</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        body { font-family: 'Inter', sans-serif; }
    </style>
</head>
<body class="bg-gray-100">
    <div class="container mx-auto px-4 py-8">
        <!-- Header -->
        <div class="bg-white rounded-lg shadow-md p-6 mb-6">
            <div class="flex justify-between items-center">
                <div>
                    <h1 class="text-3xl font-bold text-gray-800">Members Without Active Membership</h1>
                    <p class="text-gray-600 mt-2">All members who do not have an active membership</p>
                </div>
                <div class="flex gap-4">
                    <a href="admin_dashboard.php" class="bg-gray-600 text-white px-4 py-2 rounded-lg hover:bg-gray-700 transition">
                        <i class="fas fa-arrow-left mr-2"></i>Back to Dashboard
                    </a>
                    <a href="?export=csv" class="bg-green-600 text-white px-6 py-2 rounded-lg hover:bg-green-700 transition font-semibold">
                        <i class="fas fa-download mr-2"></i>Download CSV
                    </a>
                </div>
            </div>
        </div>

        <!-- Error Display (if any) -->
        <?php if (isset($sql_error)): ?>
            <div class="bg-red-50 border-l-4 border-red-400 p-4 mb-6 rounded">
                <div class="flex items-center">
                    <i class="fas fa-exclamation-circle text-red-600 text-2xl mr-4"></i>
                    <div>
                        <p class="text-lg font-semibold text-red-800">Database Error</p>
                        <p class="text-sm text-red-700 mt-1"><?php echo htmlspecialchars($sql_error); ?></p>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <!-- Summary Card -->
        <div class="bg-yellow-50 border-l-4 border-yellow-400 p-4 mb-6 rounded">
            <div class="flex items-center">
                <i class="fas fa-exclamation-triangle text-yellow-600 text-2xl mr-4"></i>
                <div>
                    <p class="text-lg font-semibold text-yellow-800">
                        Total Members Without Active Membership: <span class="text-2xl"><?php echo $total_count; ?></span>
                    </p>
                    <p class="text-sm text-yellow-700 mt-1">
                        These members do not have an active membership and may be previous members.
                    </p>
                </div>
            </div>
        </div>

        <!-- Members Table -->
        <div class="bg-white rounded-lg shadow-md overflow-hidden">
            <?php if ($total_count > 0): ?>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Name</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Email</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Phone</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Member Type</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Last Membership End</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Days Since</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            <?php foreach ($pending_members as $member): ?>
                                <tr class="hover:bg-gray-50">
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <div class="text-sm font-medium text-gray-900">
                                            <?php echo htmlspecialchars($member['first_name'] . ' ' . $member['last_name']); ?>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <div class="text-sm text-gray-900">
                                            <?php echo htmlspecialchars($member['email']); ?>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <div class="text-sm text-gray-500">
                                            <?php echo htmlspecialchars($member['phone_number'] ?? 'N/A'); ?>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full 
                                            <?php 
                                            $type = $member['member_type'] ?? 'student';
                                            echo $type === 'adult' ? 'bg-blue-100 text-blue-800' : 
                                                 ($type === 'child' ? 'bg-yellow-100 text-yellow-800' : 'bg-gray-100 text-gray-800');
                                            ?>">
                                            <?php echo htmlspecialchars(ucfirst($type)); ?>
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <div class="text-sm text-gray-600">
                                            <?php 
                                            if (!empty($member['last_membership_end_date'])) {
                                                echo date('M d, Y', strtotime($member['last_membership_end_date']));
                                            } else {
                                                echo '<span class="text-gray-400">Never</span>';
                                            }
                                            ?>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <div class="text-sm font-semibold text-orange-600">
                                            <?php echo $member['days_since_membership'] ?? 'N/A'; ?> days
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="p-12 text-center">
                    <i class="fas fa-check-circle text-green-500 text-5xl mb-4"></i>
                    <h3 class="text-xl font-semibold text-gray-700 mb-2">No Members Found</h3>
                    <p class="text-gray-500">All members have active memberships.</p>
                </div>
            <?php endif; ?>
        </div>

        <!-- Instructions -->
        <div class="bg-blue-50 border-l-4 border-blue-400 p-4 mt-6 rounded">
            <div class="flex items-start">
                <i class="fas fa-info-circle text-blue-600 text-xl mr-3 mt-1"></i>
                <div>
                    <p class="text-sm font-semibold text-blue-800 mb-1">How to use this data:</p>
                    <ul class="text-sm text-blue-700 list-disc list-inside space-y-1">
                        <li>Click "Download CSV" to export the list to a CSV file</li>
                        <li>Open the CSV file in Google Sheets or Excel</li>
                        <li>Use the data to contact previous members who may want to rejoin</li>
                        <li>The CSV includes: Name, Email, Phone, Member Type, Last Membership End Date, and Days Since Membership</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</body>
</html>

