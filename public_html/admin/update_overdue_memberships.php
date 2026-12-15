<?php
/**
 * Update Overdue Memberships
 * Sets payment_status to 'overdue' for all memberships where end_date is in the past
 */
require_once "../db_config.php";
session_start();
require_once "admin_auth.php";
requireAdminAccess(["admin"]);

$action = $_GET['action'] ?? 'preview';
$updated_count = 0;
$preview_data = [];

try {
    if ($action === 'preview') {
        // Preview records that will be updated
        $preview_sql = "SELECT 
            am.id,
            u.first_name,
            u.last_name,
            u.email,
            am.membership_type,
            am.start_date,
            am.end_date,
            am.payment_status as current_status,
            DATEDIFF(CURDATE(), am.end_date) as days_overdue
        FROM active_memberships am
        INNER JOIN users u ON am.user_id = u.id
        WHERE am.end_date < CURDATE() 
          AND am.payment_status IN ('pending', 'paid')
        ORDER BY am.end_date ASC";
        
        $result = mysqli_query($link, $preview_sql);
        if ($result) {
            while ($row = mysqli_fetch_assoc($result)) {
                $preview_data[] = $row;
            }
        }
        
        $count_sql = "SELECT COUNT(*) as total FROM active_memberships 
                     WHERE end_date < CURDATE() 
                     AND payment_status IN ('pending', 'paid')";
        $count_result = mysqli_query($link, $count_sql);
        $count_row = mysqli_fetch_assoc($count_result);
        $total_to_update = $count_row['total'] ?? 0;
        
    } elseif ($action === 'execute') {
        // Execute the update
        mysqli_begin_transaction($link);
        
        try {
            // Update active_memberships
            $update_sql = "UPDATE active_memberships 
                          SET payment_status = 'overdue'
                          WHERE end_date < CURDATE() 
                            AND payment_status IN ('pending', 'paid')";
            
            mysqli_query($link, $update_sql);
            $updated_count = mysqli_affected_rows($link);
            
            // Also update user payment_status for consistency
            $update_users_sql = "UPDATE users u
                                INNER JOIN active_memberships am ON u.id = am.user_id
                                SET u.payment_status = 'overdue'
                                WHERE am.end_date < CURDATE() 
                                  AND am.payment_status = 'overdue'
                                  AND u.payment_status IN ('active', 'suspended')";
            
            mysqli_query($link, $update_users_sql);
            
            mysqli_commit($link);
            $success_message = "Successfully updated $updated_count membership(s) to overdue status.";
            
        } catch (Exception $e) {
            mysqli_rollback($link);
            throw $e;
        }
    }
} catch (Exception $e) {
    $error_message = "Error: " . $e->getMessage();
}

mysqli_close($link);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Update Overdue Memberships - Admin</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        body { 
            font-family: "Inter", -apple-system, BlinkMacSystemFont, sans-serif; 
            background: linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%);
            min-height: 100vh;
        }
    </style>
</head>
<body class="min-h-screen py-8">
    <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8">
        <!-- Header -->
        <div class="bg-white rounded-2xl shadow-lg p-6 mb-6">
            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-3xl font-bold text-gray-900">Update Overdue Memberships</h1>
                    <p class="text-gray-600 mt-2">Mark expired memberships as overdue</p>
                </div>
                <a href="billing_premium.php" class="bg-gray-100 text-gray-700 px-4 py-2 rounded-lg hover:bg-gray-200 transition-colors">
                    <i class="fas fa-arrow-left mr-2"></i>Back to Billing
                </a>
            </div>
        </div>

        <?php if (isset($error_message)): ?>
            <div class="bg-red-50 border border-red-200 rounded-lg p-4 mb-6">
                <div class="flex items-center">
                    <i class="fas fa-exclamation-circle text-red-600 mr-3"></i>
                    <p class="text-red-800"><?php echo htmlspecialchars($error_message); ?></p>
                </div>
            </div>
        <?php endif; ?>

        <?php if (isset($success_message)): ?>
            <div class="bg-green-50 border border-green-200 rounded-lg p-4 mb-6">
                <div class="flex items-center">
                    <i class="fas fa-check-circle text-green-600 mr-3"></i>
                    <p class="text-green-800"><?php echo htmlspecialchars($success_message); ?></p>
                </div>
                <div class="mt-4">
                    <a href="update_overdue_memberships.php" class="text-green-700 hover:text-green-900 underline">
                        <i class="fas fa-redo mr-2"></i>Check for more overdue memberships
                    </a>
                </div>
            </div>
        <?php endif; ?>

        <?php if ($action === 'preview'): ?>
            <div class="bg-white rounded-2xl shadow-lg p-6 mb-6">
                <div class="flex items-center justify-between mb-4">
                    <h2 class="text-xl font-semibold text-gray-900">Preview</h2>
                    <span class="px-4 py-2 bg-yellow-100 text-yellow-800 rounded-lg font-semibold">
                        <?php echo $total_to_update ?? 0; ?> membership(s) to update
                    </span>
                </div>
                
                <?php if (empty($preview_data)): ?>
                    <div class="text-center py-8">
                        <i class="fas fa-check-circle text-green-500 text-4xl mb-4"></i>
                        <p class="text-gray-600 text-lg">No expired memberships need updating!</p>
                        <p class="text-gray-500 mt-2">All memberships are already properly marked.</p>
                    </div>
                <?php else: ?>
                    <div class="mb-6">
                        <p class="text-gray-600 mb-4">
                            The following memberships have expired and will be marked as 'overdue':
                        </p>
                        <table class="w-full border-collapse">
                            <thead>
                                <tr class="bg-gray-50 border-b-2 border-gray-200">
                                    <th class="text-left py-3 px-4 font-semibold text-gray-700">Member</th>
                                    <th class="text-left py-3 px-4 font-semibold text-gray-700">Membership Type</th>
                                    <th class="text-left py-3 px-4 font-semibold text-gray-700">Expiry Date</th>
                                    <th class="text-left py-3 px-4 font-semibold text-gray-700">Days Overdue</th>
                                    <th class="text-left py-3 px-4 font-semibold text-gray-700">Current Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($preview_data as $row): ?>
                                    <tr class="border-b border-gray-100 hover:bg-gray-50">
                                        <td class="py-3 px-4">
                                            <div class="font-semibold text-gray-900">
                                                <?php echo htmlspecialchars($row['first_name'] . ' ' . $row['last_name']); ?>
                                            </div>
                                            <div class="text-sm text-gray-500">
                                                <?php echo htmlspecialchars($row['email']); ?>
                                            </div>
                                        </td>
                                        <td class="py-3 px-4 text-gray-700">
                                            <?php echo htmlspecialchars($row['membership_type']); ?>
                                        </td>
                                        <td class="py-3 px-4 text-gray-700">
                                            <?php echo date("M j, Y", strtotime($row['end_date'])); ?>
                                        </td>
                                        <td class="py-3 px-4">
                                            <span class="px-2 py-1 bg-red-100 text-red-800 rounded text-sm font-semibold">
                                                <?php echo $row['days_overdue']; ?> days
                                            </span>
                                        </td>
                                        <td class="py-3 px-4">
                                            <span class="px-2 py-1 bg-yellow-100 text-yellow-800 rounded text-sm font-semibold">
                                                <?php echo htmlspecialchars($row['current_status']); ?>
                                            </span>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    
                    <div class="flex items-center justify-end space-x-4 pt-4 border-t border-gray-200">
                        <a href="update_overdue_memberships.php" class="px-4 py-2 bg-gray-200 text-gray-700 rounded-lg hover:bg-gray-300 transition-colors">
                            Cancel
                        </a>
                        <a href="update_overdue_memberships.php?action=execute" 
                           class="px-6 py-2 bg-red-600 text-white rounded-lg hover:bg-red-700 transition-colors font-semibold"
                           onclick="return confirm('Are you sure you want to mark <?php echo $total_to_update; ?> membership(s) as overdue?');">
                            <i class="fas fa-exclamation-triangle mr-2"></i>Mark as Overdue
                        </a>
                    </div>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>

