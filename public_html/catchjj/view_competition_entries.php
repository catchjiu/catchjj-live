<?php
// View Competition Entries
// This file allows admins to view all entries for a specific competition

// Enable error display for debugging - REMOVE OR COMMENT OUT ONCE DEPLOYED TO PRODUCTION
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Include the session middleware for standardized session management
require_once "../session_middleware.php";

// Include the database config
require_once "../db_config.php";

// Require admin access
requireAdminAccess();

// Get competition ID from URL
$competition_id = $_GET['id'] ?? null;

if (!$competition_id) {
    header('Location: manage_competitions.php');
    exit;
}

// Fetch competition details
$competition_sql = "SELECT * FROM competitions WHERE id = ?";
$competition_stmt = mysqli_prepare($link, $competition_sql);
mysqli_stmt_bind_param($competition_stmt, "i", $competition_id);
mysqli_stmt_execute($competition_stmt);
$competition_result = mysqli_stmt_get_result($competition_stmt);
$competition = mysqli_fetch_assoc($competition_result);
mysqli_stmt_close($competition_stmt);

if (!$competition) {
    header('Location: manage_competitions.php');
    exit;
}

// Handle status updates and payment confirmations
$message = '';
$message_type = '';

// Handle redirect messages
if (isset($_GET['message'])) {
    switch ($_GET['message']) {
        case 'division_changed':
            $message = "Division changed successfully!";
            $message_type = "success";
            break;
        case 'entry_deleted':
            $message = "Entry deleted successfully!";
            $message_type = "success";
            break;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action']) && $_POST['action'] === 'update_entry_status') {
        $entry_id = $_POST['entry_id'] ?? '';
        $new_status = $_POST['new_status'] ?? '';
        
        if ($entry_id && $new_status) {
            $update_sql = "UPDATE competition_entries SET registration_status = ? WHERE id = ?";
            $update_stmt = mysqli_prepare($link, $update_sql);
            mysqli_stmt_bind_param($update_stmt, "si", $new_status, $entry_id);
            
            if (mysqli_stmt_execute($update_stmt)) {
                $message = "Entry status updated successfully!";
                $message_type = "success";
            } else {
                $message = "Error updating status: " . mysqli_error($link);
                $message_type = "error";
            }
            mysqli_stmt_close($update_stmt);
        }
    } elseif (isset($_POST['action']) && $_POST['action'] === 'confirm_payment') {
        $entry_id = $_POST['entry_id'] ?? '';
        
        if ($entry_id) {
            $update_sql = "UPDATE competition_entries SET payment_status = 'paid', payment_date = NOW() WHERE id = ?";
            $update_stmt = mysqli_prepare($link, $update_sql);
            mysqli_stmt_bind_param($update_stmt, "i", $entry_id);
            
            if (mysqli_stmt_execute($update_stmt)) {
                $message = "Payment confirmed successfully!";
                $message_type = "success";
            } else {
                $message = "Error confirming payment: " . mysqli_error($link);
                $message_type = "error";
            }
            mysqli_stmt_close($update_stmt);
        }
    } elseif (isset($_POST['action']) && $_POST['action'] === 'mark_payment_pending') {
        $entry_id = $_POST['entry_id'] ?? '';
        
        if ($entry_id) {
            $update_sql = "UPDATE competition_entries SET payment_status = 'pending', payment_date = NULL WHERE id = ?";
            $update_stmt = mysqli_prepare($link, $update_sql);
            mysqli_stmt_bind_param($update_stmt, "i", $entry_id);
            
            if (mysqli_stmt_execute($update_stmt)) {
                $message = "Payment status set to pending successfully!";
                $message_type = "success";
            } else {
                $message = "Error updating payment status: " . mysqli_error($link);
                $message_type = "error";
            }
            mysqli_stmt_close($update_stmt);
        }
    } elseif (isset($_POST['action']) && $_POST['action'] === 'change_division') {
        $entry_id = $_POST['entry_id'] ?? '';
        $new_age_division = $_POST['new_age_division'] ?? '';
        $new_weight_class = $_POST['new_weight_class'] ?? '';
        $new_belt_level = $_POST['new_belt_level'] ?? '';
        $new_gender = $_POST['new_gender'] ?? '';
        
        if ($entry_id && $new_age_division && $new_weight_class && $new_belt_level && $new_gender) {
            // Check if the new division combination exists
            $check_division_sql = "SELECT id FROM competition_categories 
                                   WHERE competition_id = ? AND age_division = ? AND weight_class = ? AND belt_level = ? AND gender = ?";
            $check_division_stmt = mysqli_prepare($link, $check_division_sql);
            mysqli_stmt_bind_param($check_division_stmt, "issss", $competition_id, $new_age_division, $new_weight_class, $new_belt_level, $new_gender);
            mysqli_stmt_execute($check_division_stmt);
            $division_result = mysqli_stmt_get_result($check_division_stmt);
            
            if (mysqli_num_rows($division_result) > 0) {
                // Update the entry
                $update_sql = "UPDATE competition_entries SET 
                               age_division = ?, weight_class = ?, belt_level = ?, gender = ?,
                               updated_at = NOW() WHERE id = ?";
                $update_stmt = mysqli_prepare($link, $update_sql);
                mysqli_stmt_bind_param($update_stmt, "ssssi", $new_age_division, $new_weight_class, $new_belt_level, $new_gender, $entry_id);
                
                if (mysqli_stmt_execute($update_stmt)) {
                    $message = "Division changed successfully!";
                    $message_type = "success";
                } else {
                    $message = "Error updating division: " . mysqli_error($link);
                    $message_type = "error";
                }
                mysqli_stmt_close($update_stmt);
            } else {
                $message = "Selected division combination is not available for this competition.";
                $message_type = "error";
            }
            mysqli_stmt_close($check_division_stmt);
        }
    } elseif (isset($_POST['action']) && $_POST['action'] === 'change_belt_only') {
        $entry_id = $_POST['entry_id'] ?? '';
        $new_belt_level = $_POST['new_belt_level'] ?? '';
        
        if ($entry_id && $new_belt_level) {
            // Get current entry details
            $get_entry_sql = "SELECT age_division, weight_class FROM competition_entries WHERE id = ?";
            $get_entry_stmt = mysqli_prepare($link, $get_entry_sql);
            mysqli_stmt_bind_param($get_entry_stmt, "i", $entry_id);
            mysqli_stmt_execute($get_entry_stmt);
            $entry_result = mysqli_stmt_get_result($get_entry_stmt);
            $current_entry = mysqli_fetch_assoc($entry_result);
            mysqli_stmt_close($get_entry_stmt);
            
            if ($current_entry) {
                // Check if the new belt level combination exists for the same age division and weight class
                $check_division_sql = "SELECT id FROM competition_categories 
                                       WHERE competition_id = ? AND age_division = ? AND weight_class = ? AND belt_level = ? AND gender = ?";
                $check_division_stmt = mysqli_prepare($link, $check_division_sql);
                mysqli_stmt_bind_param($check_division_stmt, "issss", $competition_id, $current_entry['age_division'], $current_entry['weight_class'], $new_belt_level, $current_entry['gender']);
                mysqli_stmt_execute($check_division_stmt);
                $division_result = mysqli_stmt_get_result($check_division_stmt);
                
                if (mysqli_num_rows($division_result) > 0) {
                    // Update only the belt level
                    $update_sql = "UPDATE competition_entries SET belt_level = ?, updated_at = NOW() WHERE id = ?";
                    $update_stmt = mysqli_prepare($link, $update_sql);
                    mysqli_stmt_bind_param($update_stmt, "si", $new_belt_level, $entry_id);
                    
                    if (mysqli_stmt_execute($update_stmt)) {
                        $message = "Belt level changed successfully!";
                        $message_type = "success";
                    } else {
                        $message = "Error updating belt level: " . mysqli_error($link);
                        $message_type = "error";
                    }
                    mysqli_stmt_close($update_stmt);
                } else {
                    $message = "Selected belt level is not available for this age division and weight class combination.";
                    $message_type = "error";
                }
                mysqli_stmt_close($check_division_stmt);
            } else {
                $message = "Entry not found.";
                $message_type = "error";
            }
        }
    } elseif (isset($_POST['action']) && $_POST['action'] === 'delete_entry') {
        $entry_id = $_POST['entry_id'] ?? '';
        
        if ($entry_id) {
            $delete_sql = "DELETE FROM competition_entries WHERE id = ?";
            $delete_stmt = mysqli_prepare($link, $delete_sql);
            mysqli_stmt_bind_param($delete_stmt, "i", $entry_id);
            
            if (mysqli_stmt_execute($delete_stmt)) {
                $message = "Entry deleted successfully!";
                $message_type = "success";
            } else {
                $message = "Error deleting entry: " . mysqli_error($link);
                $message_type = "error";
            }
            mysqli_stmt_close($delete_stmt);
        }
    }
}

// Fetch all available divisions for this competition
$divisions_sql = "SELECT DISTINCT cc.age_division, cc.weight_class, cc.belt_level, cc.competition_id, cc.gender, cc.current_participants
                  FROM competition_categories cc
                  WHERE cc.competition_id = ?
                  ORDER BY cc.age_division, cc.weight_class, cc.belt_level, cc.gender";
$divisions_stmt = mysqli_prepare($link, $divisions_sql);
mysqli_stmt_bind_param($divisions_stmt, "i", $competition_id);
mysqli_stmt_execute($divisions_stmt);
$divisions_result = mysqli_stmt_get_result($divisions_stmt);

$available_divisions = [];
while ($division = mysqli_fetch_assoc($divisions_result)) {
    // Format weight class with weight range like "LIGHT FEATHER (~22.7kg)"
    // Format weight class display (weight ranges are now included in weight_class)
    $weight_display = $division['weight_class'];
    
    $key = $division['age_division'] . ' - ' . $weight_display . ' - ' . $division['belt_level'];
    $available_divisions[$key] = [
        'age_division' => $division['age_division'],
        'weight_class' => $division['weight_class'],
        'weight_display' => $weight_display,
        'belt_level' => $division['belt_level'],
        'gender' => $division['gender'],
        'current_participants' => $division['current_participants']
    ];
}
mysqli_stmt_close($divisions_stmt);

// Fetch competition entries
$entries_sql = "SELECT ce.*, u.first_name, u.last_name, u.profile_picture_url, u.email, u.phone_number, u.dob, u.gender, u.academy_id, a.name as academy_name
                FROM competition_entries ce
                JOIN users u ON ce.user_id = u.id
                LEFT JOIN academies a ON u.academy_id = a.id
                WHERE ce.competition_id = ?
                ORDER BY ce.age_division, ce.weight_class, ce.belt_level, ce.registration_date";
$entries_stmt = mysqli_prepare($link, $entries_sql);
mysqli_stmt_bind_param($entries_stmt, "i", $competition_id);
mysqli_stmt_execute($entries_stmt);
$entries_result = mysqli_stmt_get_result($entries_stmt);

$entries = [];
while ($entry = mysqli_fetch_assoc($entries_result)) {
    // Calculate age from date of birth
    $age = null;
    if ($entry['dob']) {
        $dob_date = new DateTime($entry['dob']);
        $today = new DateTime();
        $age = $today->diff($dob_date)->y;
    }
    $entry['age'] = $age;
    
    // Format weight class display with weight range
    $weight_display = $entry['weight_class'];
    if (isset($available_divisions)) {
        foreach ($available_divisions as $div) {
            if ($div['age_division'] === $entry['age_division'] && 
                $div['weight_class'] === $entry['weight_class'] && 
                $div['belt_level'] === $entry['belt_level']) {
                $weight_display = $div['weight_display'];
                break;
            }
        }
    }
    $entry['weight_display'] = $weight_display;
    
    $entries[] = $entry;
}
mysqli_stmt_close($entries_stmt);

// Get competition statistics
$stats_sql = "SELECT 
                COUNT(*) as total_entries,
                COUNT(CASE WHEN registration_status = 'confirmed' THEN 1 END) as confirmed_entries,
                COUNT(CASE WHEN registration_status = 'pending' THEN 1 END) as pending_entries,
                COUNT(CASE WHEN registration_status = 'cancelled' THEN 1 END) as cancelled_entries,
                COUNT(CASE WHEN payment_status = 'paid' THEN 1 END) as paid_entries
               FROM competition_entries 
               WHERE competition_id = ?";
$stats_stmt = mysqli_prepare($link, $stats_sql);
mysqli_stmt_bind_param($stats_stmt, "i", $competition_id);
mysqli_stmt_execute($stats_stmt);
$stats_result = mysqli_stmt_get_result($stats_stmt);
$stats = mysqli_fetch_assoc($stats_result);
mysqli_stmt_close($stats_stmt);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Competition Entries - <?php echo htmlspecialchars($competition['name']); ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Inter', sans-serif; }
        
        /* Editable cell styles */
        .editable-cell {
            cursor: pointer;
            position: relative;
            transition: background-color 0.2s;
        }
        
        .editable-cell:hover {
            background-color: #f3f4f6;
        }
        
        .editable-cell.editing {
            background-color: #dbeafe;
        }
        
        .editable-text {
            display: inline-block;
            min-width: 50px;
        }
        
        .editable-input {
            width: 100%;
            border: 1px solid #3b82f6;
            border-radius: 4px;
            padding: 4px 8px;
            font-size: 14px;
            background: white;
        }
        
        .editable-select {
            width: 100%;
            border: 1px solid #3b82f6;
            border-radius: 4px;
            padding: 4px 8px;
            font-size: 14px;
            background: white;
        }
        
        /* Sortable column styles */
        .sortable {
            cursor: pointer;
            user-select: none;
            position: relative;
        }
        
        .sortable:hover {
            background-color: #f9fafb;
        }
        
        .sort-indicator {
            font-size: 12px;
            margin-left: 4px;
            opacity: 0.5;
        }
        
        .sort-indicator.active {
            opacity: 1;
            color: #3b82f6;
        }
        
        .sort-indicator.asc::after {
            content: ' ↑';
        }
        
        .sort-indicator.desc::after {
            content: ' ↓';
        }
        
        /* Loading spinner */
        .loading {
            display: inline-block;
            width: 16px;
            height: 16px;
            border: 2px solid #f3f3f3;
            border-top: 2px solid #3b82f6;
            border-radius: 50%;
            animation: spin 1s linear infinite;
        }
        
        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
    </style>
</head>
<body class="bg-gray-50 min-h-screen">
    <div class="container mx-auto px-4 py-8">
        <!-- Header -->
        <div class="flex justify-between items-center mb-8">
            <div>
                <h1 class="text-3xl font-bold text-gray-900"><?php echo htmlspecialchars($competition['name']); ?></h1>
                <p class="text-gray-600 mt-2">
                    <?php echo date('F j, Y', strtotime($competition['date'])); ?>
                    <?php 
                    if (isset($competition['start_time']) && $competition['start_time']) {
                        $time = new DateTime($competition['start_time']);
                        echo ' • ' . $time->format('g:i A');
                    }
                    ?>
                    • <?php echo htmlspecialchars($competition['location']); ?>
                </p>
            </div>
            <div class="flex gap-3">
                <button onclick="downloadPDF()" class="bg-blue-600 text-white px-4 py-2 rounded-md hover:bg-blue-700">
                    <i class="fas fa-download mr-2"></i>Download PDF
                </button>
                <a href="add_competitor.php" class="bg-green-600 text-white px-4 py-2 rounded-md hover:bg-green-700">
                    <i class="fas fa-user-plus mr-2"></i>Add Competitor
                </a>
                <a href="create_grey_belt_divisions.php?competition_id=<?php echo $competition_id; ?>" class="bg-purple-600 text-white px-4 py-2 rounded-md hover:bg-purple-700">
                    <i class="fas fa-plus mr-2"></i>Create Grey Belt Divisions
                </a>
                <a href="check_competition_categories_structure.php" class="bg-orange-600 text-white px-4 py-2 rounded-md hover:bg-orange-700">
                    <i class="fas fa-search mr-2"></i>Check Database Structure
                </a>
                <a href="update_participant_counts.php?competition_id=<?php echo $competition_id; ?>" class="bg-yellow-600 text-white px-4 py-2 rounded-md hover:bg-yellow-700">
                    <i class="fas fa-sync mr-2"></i>Update Participant Counts
                </a>
                <a href="debug_competition_entries.php?competition_id=<?php echo $competition_id; ?>" class="bg-red-600 text-white px-4 py-2 rounded-md hover:bg-red-700">
                    <i class="fas fa-bug mr-2"></i>Debug Entries
                </a>
                <a href="fix_weight_class_format.php?competition_id=<?php echo $competition_id; ?>" class="bg-indigo-600 text-white px-4 py-2 rounded-md hover:bg-indigo-700">
                    <i class="fas fa-tools mr-2"></i>Fix Weight Formats
                </a>
                <a href="fix_remaining_weight_formats.php?competition_id=<?php echo $competition_id; ?>" class="bg-pink-600 text-white px-4 py-2 rounded-md hover:bg-pink-700">
                    <i class="fas fa-wrench mr-2"></i>Fix Edge Cases
                </a>
                <a href="manage_competitions.php" class="bg-gray-600 text-white px-4 py-2 rounded-md hover:bg-gray-700">Back to Competitions</a>
            </div>
        </div>

        <!-- Message Display -->
        <?php if ($message): ?>
            <div class="mb-6 p-4 rounded-md <?php echo $message_type === 'success' ? 'bg-green-100 text-green-700 border border-green-200' : 'bg-red-100 text-red-700 border border-red-200'; ?>">
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>

        <!-- Competition Statistics -->
        <div class="grid grid-cols-1 md:grid-cols-5 gap-4 mb-8">
            <div class="bg-white rounded-lg shadow-md p-6 text-center">
                <div class="text-2xl font-bold text-blue-600"><?php echo $stats['total_entries']; ?></div>
                <div class="text-sm text-gray-600">Total Entries</div>
            </div>
            <div class="bg-white rounded-lg shadow-md p-6 text-center">
                <div class="text-2xl font-bold text-green-600"><?php echo $stats['confirmed_entries']; ?></div>
                <div class="text-sm text-gray-600">Confirmed</div>
            </div>
            <div class="bg-white rounded-lg shadow-md p-6 text-center">
                <div class="text-2xl font-bold text-yellow-600"><?php echo $stats['pending_entries']; ?></div>
                <div class="text-sm text-gray-600">Pending</div>
            </div>
            <div class="bg-white rounded-lg shadow-md p-6 text-center">
                <div class="text-2xl font-bold text-red-600"><?php echo $stats['cancelled_entries']; ?></div>
                <div class="text-sm text-gray-600">Cancelled</div>
            </div>
            <div class="bg-white rounded-lg shadow-md p-6 text-center">
                <div class="text-2xl font-bold text-purple-600"><?php echo $stats['paid_entries']; ?></div>
                <div class="text-sm text-gray-600">Paid</div>
            </div>
        </div>

        <!-- Payment Summary -->
        <div class="bg-white rounded-lg shadow-md p-6 mb-8">
            <h3 class="text-lg font-semibold text-gray-800 mb-4">Payment Summary</h3>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                <div class="text-center">
                    <div class="text-3xl font-bold text-green-600"><?php echo $stats['paid_entries']; ?></div>
                    <div class="text-sm text-gray-600">Paid Entries</div>
                </div>
                <div class="text-center">
                    <div class="text-3xl font-bold text-yellow-600"><?php echo $stats['total_entries'] - $stats['paid_entries']; ?></div>
                    <div class="text-sm text-gray-600">Unpaid Entries</div>
                </div>
                <div class="text-center">
                    <div class="text-3xl font-bold text-blue-600"><?php echo $stats['total_entries'] > 0 ? round(($stats['paid_entries'] / $stats['total_entries']) * 100, 1) : 0; ?>%</div>
                    <div class="text-sm text-gray-600">Payment Rate</div>
                </div>
            </div>
        </div>

        <!-- Payment Filters and Bulk Actions -->
        <div class="bg-blue-50 border border-blue-200 rounded-lg p-4 mb-6">
            <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
                <div>
                    <h3 class="text-lg font-semibold text-blue-800 mb-3">Payment Management</h3>
                    <div class="flex flex-wrap gap-2">
                        <button onclick="filterEntries('all')" id="filter-all" class="filter-btn bg-blue-600 text-white px-3 py-1 rounded text-sm">All Entries</button>
                        <button onclick="filterEntries('unpaid')" id="filter-unpaid" class="filter-btn bg-gray-300 text-gray-700 px-3 py-1 rounded text-sm">Unpaid Only</button>
                        <button onclick="filterEntries('paid')" id="filter-paid" class="filter-btn bg-gray-300 text-gray-700 px-3 py-1 rounded text-sm">Paid Only</button>
                    </div>
                </div>
                <div class="flex flex-wrap gap-3">
                    <form method="POST" class="inline-block">
                        <input type="hidden" name="action" value="bulk_confirm_payments">
                        <button type="submit" class="bg-green-600 text-white px-4 py-2 rounded-md hover:bg-green-700 text-sm font-medium"
                                onclick="return confirm('Confirm payments for all pending entries?')">
                            Confirm All Pending Payments
                        </button>
                    </form>
                    <form method="POST" class="inline-block">
                        <input type="hidden" name="action" value="bulk_mark_pending">
                        <button type="submit" class="bg-yellow-600 text-white px-4 py-2 rounded-md hover:bg-yellow-700 text-sm font-medium"
                                onclick="return confirm('Mark all paid entries as pending?')">
                            Mark All as Pending
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <!-- Competitors List -->
        <div class="bg-white rounded-lg shadow-md">
            <div class="px-6 py-4 border-b border-gray-200">
                <div class="flex justify-between items-center">
                    <div>
                        <h3 class="text-lg font-semibold text-gray-800">Registered Competitors</h3>
                        <p class="text-sm text-gray-600 mt-1">Manage competitor information, confirm payments, and change divisions</p>
                    </div>
                    <a href="add_competitor.php" class="bg-green-600 text-white px-4 py-2 rounded-md hover:bg-green-700 text-sm">
                        <i class="fas fa-user-plus mr-2"></i>Add Competitor
                    </a>
                </div>
            </div>
            
            <?php if (empty($entries)): ?>
                <div class="p-8 text-center">
                    <div class="text-gray-400 text-6xl mb-4">🏆</div>
                    <h3 class="text-lg font-medium text-gray-900 mb-2">No Competitors Yet</h3>
                    <p class="text-gray-500">No one has registered for this competition yet.</p>
                </div>
            <?php else: ?>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider sortable" data-column="name">Competitor <span class="sort-indicator">↕</span></th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider sortable" data-column="academy">Gym <span class="sort-indicator">↕</span></th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider sortable" data-column="gender">Gender <span class="sort-indicator">↕</span></th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider sortable" data-column="division">Division <span class="sort-indicator">↕</span></th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider sortable" data-column="registration_date">Registration Date <span class="sort-indicator">↕</span></th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider sortable" data-column="status">Status <span class="sort-indicator">↕</span></th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider sortable" data-column="payment">Payment <span class="sort-indicator">↕</span></th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200" id="entriesTableBody">
                            <?php foreach ($entries as $entry): ?>
                                <tr class="entry-row" data-payment-status="<?php echo $entry['payment_status']; ?>" data-entry-id="<?php echo $entry['id']; ?>">
                                    <!-- Competitor Name -->
                                    <td class="px-6 py-4 whitespace-nowrap editable-cell" data-field="name" data-entry-id="<?php echo $entry['id']; ?>">
                                        <div class="flex items-center">
                                            <div class="flex-shrink-0 h-10 w-10">
                                                <?php if ($entry['profile_picture_url']): ?>
                                                    <img class="h-10 w-10 rounded-full object-cover" src="../<?php echo htmlspecialchars($entry['profile_picture_url']); ?>" alt="Profile">
                                                <?php else: ?>
                                                    <div class="h-10 w-10 rounded-full bg-gray-300 flex items-center justify-center">
                                                        <span class="text-gray-600 font-bold text-sm"><?php echo strtoupper(substr($entry['first_name'], 0, 1)); ?></span>
                                                    </div>
                                                <?php endif; ?>
                                            </div>
                                            <div class="ml-4">
                                                <div class="text-sm font-medium text-gray-900">
                                                    <span class="editable-text" data-field="first_name"><?php echo htmlspecialchars($entry['first_name']); ?></span>
                                                    <span class="editable-text" data-field="last_name"> <?php echo htmlspecialchars($entry['last_name']); ?></span>
                                                </div>
                                                <div class="text-sm text-gray-500">
                                                    <span class="editable-text" data-field="email"><?php echo htmlspecialchars($entry['email']); ?></span>
                                                </div>
                                                <?php if ($entry['age'] !== null): ?>
                                                    <div class="text-xs text-gray-400">
                                                        Age: <?php echo $entry['age']; ?> years old
                                                    </div>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </td>
                                    
                                    <!-- Gym Name -->
                                    <td class="px-6 py-4 whitespace-nowrap editable-cell" data-field="academy_name" data-entry-id="<?php echo $entry['id']; ?>">
                                        <div class="text-sm text-gray-900">
                                            <span class="editable-text"><?php echo htmlspecialchars($entry['academy_name'] ?? 'N/A'); ?></span>
                                        </div>
                                    </td>
                                    
                                    <!-- Gender -->
                                    <td class="px-6 py-4 whitespace-nowrap editable-cell" data-field="gender" data-entry-id="<?php echo $entry['id']; ?>">
                                        <div class="text-sm text-gray-900">
                                            <span class="editable-text"><?php echo ucfirst($entry['gender'] ?? 'N/A'); ?></span>
                                        </div>
                                    </td>
                                    
                                    <!-- Division -->
                                    <td class="px-6 py-4 whitespace-nowrap editable-cell" data-field="division" data-entry-id="<?php echo $entry['id']; ?>">
                                        <div class="text-sm text-gray-900">
                                            <div class="font-medium text-blue-700">
                                                <?php echo htmlspecialchars($entry['age_division']); ?> - <?php echo htmlspecialchars($entry['weight_display']); ?>
                                            </div>
                                            <div class="text-gray-600 font-medium">
                                                <?php echo htmlspecialchars($entry['belt_level']); ?> Belt
                                            </div>
                                        </div>
                                    </td>
                                    
                                    <!-- Registration Date -->
                                    <td class="px-6 py-4 whitespace-nowrap editable-cell" data-field="registration_date" data-entry-id="<?php echo $entry['id']; ?>">
                                        <div class="text-sm text-gray-900">
                                            <div class="editable-text"><?php echo date('M j, Y', strtotime($entry['registration_date'])); ?></div>
                                            <div class="text-gray-500 editable-text"><?php echo date('g:i A', strtotime($entry['registration_date'])); ?></div>
                                        </div>
                                    </td>
                                    
                                    <!-- Status -->
                                    <td class="px-6 py-4 whitespace-nowrap editable-cell" data-field="registration_status" data-entry-id="<?php echo $entry['id']; ?>">
                                        <div class="text-sm text-gray-900">
                                            <span class="editable-text"><?php echo ucfirst($entry['registration_status']); ?></span>
                                        </div>
                                    </td>
                                    
                                    <!-- Payment -->
                                    <td class="px-6 py-4 whitespace-nowrap editable-cell" data-field="payment_status" data-entry-id="<?php echo $entry['id']; ?>">
                                        <div class="text-sm text-gray-900">
                                            <span class="editable-text"><?php echo ucfirst($entry['payment_status']); ?></span>
                                            <?php if ($entry['payment_date']): ?>
                                                <div class="text-xs text-gray-500 mt-1">
                                                    <?php echo date('M j, Y', strtotime($entry['payment_date'])); ?>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                    
                                    <!-- Actions -->
                                    <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                        <div class="flex flex-col space-y-2">
                                            <!-- Payment Actions -->
                                            <?php if ($entry['payment_status'] === 'paid'): ?>
                                                <form method="POST" class="inline-block">
                                                    <input type="hidden" name="action" value="mark_payment_pending">
                                                    <input type="hidden" name="entry_id" value="<?php echo $entry['id']; ?>">
                                                    <button type="submit" class="text-yellow-600 hover:text-yellow-900 text-xs">
                                                        Mark as Pending
                                                    </button>
                                                </form>
                                            <?php else: ?>
                                                <form method="POST" class="inline-block">
                                                    <input type="hidden" name="action" value="confirm_payment">
                                                    <input type="hidden" name="entry_id" value="<?php echo $entry['id']; ?>">
                                                    <button type="submit" class="text-green-600 hover:text-green-900 text-xs">
                                                        Confirm Payment
                                                    </button>
                                                </form>
                                            <?php endif; ?>
                                            
                                            <!-- Change Division -->
                                            <button onclick="showChangeDivisionModal(this)" 
                                                    class="text-blue-600 hover:text-blue-900 text-xs text-left"
                                                    data-entry-id="<?php echo $entry['id']; ?>"
                                                    data-age-division="<?php echo htmlspecialchars($entry['age_division']); ?>"
                                                    data-weight-class="<?php echo htmlspecialchars($entry['weight_class']); ?>"
                                                    data-belt-level="<?php echo htmlspecialchars($entry['belt_level']); ?>"
                                                    data-gender="<?php echo htmlspecialchars($entry['gender']); ?>">
                                                Change Division
                                            </button>
                                            
                                            <!-- Quick Belt Level Change -->
                                            <button onclick="showQuickBeltChangeModal(<?php echo $entry['id']; ?>, '<?php echo htmlspecialchars(addslashes($entry['belt_level'])); ?>')" 
                                                    class="text-purple-600 hover:text-purple-900 text-xs text-left">
                                                Change Belt Only
                                            </button>
                                            
                                            <!-- Delete Entry -->
                                            <form method="POST" class="inline-block" onsubmit="return confirm('Are you sure you want to delete this entry?')">
                                                <input type="hidden" name="action" value="delete_entry">
                                                <input type="hidden" name="entry_id" value="<?php echo $entry['id']; ?>">
                                                <button type="submit" class="text-red-600 hover:text-red-900 text-xs">
                                                    Delete Entry
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Change Division Modal -->
    <div id="changeDivisionModal" class="fixed inset-0 bg-black bg-opacity-50 hidden z-50">
        <div class="flex items-center justify-center min-h-screen p-4">
            <div class="bg-white rounded-2xl shadow-2xl max-w-md w-full max-h-[90vh] overflow-y-auto">
                <div class="p-6">
                    <div class="flex justify-between items-center mb-6">
                        <h3 class="text-xl font-bold text-gray-900">Change Division</h3>
                        <button onclick="closeChangeDivisionModal()" class="text-gray-400 hover:text-gray-600">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                            </svg>
                        </button>
                    </div>
                    
                    <form id="changeDivisionForm" method="POST">
                        <input type="hidden" name="action" value="change_division">
                        <input type="hidden" name="entry_id" id="changeEntryId">
                        
                        <div class="space-y-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Age Division</label>
                                <select name="new_age_division" id="newAgeDivision" required class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                                    <option value="">Select Age Division</option>
                                </select>
                            </div>
                            
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Weight Class</label>
                                <select name="new_weight_class" id="newWeightClass" required class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                                    <option value="">Select Weight Class</option>
                                </select>
                                <p class="text-xs text-gray-500 mt-1">Weight classes will be filtered based on selected age division</p>
                            </div>
                            
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Belt Level</label>
                                <select name="new_belt_level" id="newBeltLevel" required class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                                    <option value="">Select Belt Level</option>
                                    <option value="White">White Belt</option>
                                    <option value="Grey">Grey Belt</option>
                                    <option value="Yellow">Yellow Belt</option>
                                    <option value="Orange">Orange Belt</option>
                                    <option value="Green">Green Belt</option>
                                    <option value="Blue">Blue Belt</option>
                                    <option value="Purple">Purple Belt</option>
                                    <option value="Brown">Brown Belt</option>
                                    <option value="Black">Black Belt</option>
                                </select>
                                <p class="text-xs text-gray-500 mt-1">You can move kids from White to Grey belt divisions</p>
                            </div>
                            
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Gender</label>
                                <select name="new_gender" id="newGender" required class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                                    <option value="">Select Gender</option>
                                    <option value="male">Male</option>
                                    <option value="female">Female</option>
                                </select>
                            </div>
                        </div>
                        
                        <div class="flex space-x-3 mt-6">
                            <button type="button" onclick="closeChangeDivisionModal()" class="flex-1 bg-gray-300 text-gray-700 py-2 px-4 rounded-lg hover:bg-gray-400 transition-colors">
                                Cancel
                            </button>
                            <button type="submit" class="flex-1 bg-blue-600 text-white py-2 px-4 rounded-lg hover:bg-blue-700 transition-colors">
                                Change Division
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Quick Belt Change Modal -->
    <div id="quickBeltChangeModal" class="fixed inset-0 bg-black bg-opacity-50 hidden z-50">
        <div class="flex items-center justify-center min-h-screen p-4">
            <div class="bg-white rounded-2xl shadow-2xl max-w-md w-full max-h-[90vh] overflow-y-auto">
                <div class="p-6">
                    <div class="flex justify-between items-center mb-6">
                        <h3 class="text-xl font-bold text-gray-900">Change Belt Level Only</h3>
                        <button onclick="closeQuickBeltChangeModal()" class="text-gray-400 hover:text-gray-600">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                            </svg>
                        </button>
                    </div>
                    
                    <form id="quickBeltChangeForm" method="POST">
                        <input type="hidden" name="action" value="change_belt_only">
                        <input type="hidden" name="entry_id" id="quickBeltEntryId">
                        
                        <div class="space-y-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">New Belt Level</label>
                                <select name="new_belt_level" id="quickBeltLevel" required class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-purple-500">
                                    <option value="">Select Belt Level</option>
                                    <option value="White">White Belt</option>
                                    <option value="Grey">Grey Belt</option>
                                    <option value="Yellow">Yellow Belt</option>
                                    <option value="Orange">Orange Belt</option>
                                    <option value="Green">Green Belt</option>
                                    <option value="Blue">Blue Belt</option>
                                    <option value="Purple">Purple Belt</option>
                                    <option value="Brown">Brown Belt</option>
                                    <option value="Black">Black Belt</option>
                                </select>
                                <p class="text-xs text-gray-500 mt-1">This will keep the same age division and weight class</p>
                            </div>
                        </div>
                        
                        <div class="flex space-x-3 mt-6">
                            <button type="button" onclick="closeQuickBeltChangeModal()" class="flex-1 bg-gray-300 text-gray-700 py-2 px-4 rounded-lg hover:bg-gray-400 transition-colors">
                                Cancel
                            </button>
                            <button type="submit" class="flex-1 bg-purple-600 text-white py-2 px-4 rounded-lg hover:bg-purple-700 transition-colors">
                                Change Belt Level
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf-autotable/3.5.28/jspdf.plugin.autotable.min.js"></script>
    <script>
        // Global variables
        let currentSort = { column: null, direction: 'asc' };
        let entriesData = <?php echo json_encode($entries); ?>;
        
        // Filter entries by payment status
        function filterEntries(status) {
            const rows = document.querySelectorAll('.entry-row');
            const filterButtons = document.querySelectorAll('.filter-btn');
            
            // Update button styles
            filterButtons.forEach(btn => {
                btn.className = 'filter-btn bg-gray-300 text-gray-700 px-3 py-1 rounded text-sm';
            });
            
            // Highlight active filter
            if (status === 'all') {
                document.getElementById('filter-all').className = 'filter-btn bg-blue-600 text-white px-3 py-1 rounded text-sm';
            } else if (status === 'unpaid') {
                document.getElementById('filter-unpaid').className = 'filter-btn bg-blue-600 text-white px-3 py-1 rounded text-sm';
            } else if (status === 'paid') {
                document.getElementById('filter-paid').className = 'filter-btn bg-blue-600 text-white px-3 py-1 rounded text-sm';
            }
            
            // Show/hide rows based on filter
            rows.forEach(row => {
                const paymentStatus = row.getAttribute('data-payment-status');
                
                if (status === 'all' || 
                    (status === 'unpaid' && paymentStatus !== 'paid') ||
                    (status === 'paid' && paymentStatus === 'paid')) {
                    row.style.display = '';
                } else {
                    row.style.display = 'none';
                }
            });
        }
        
        // Sorting functionality
        function sortTable(column) {
            const tbody = document.getElementById('entriesTableBody');
            const rows = Array.from(tbody.querySelectorAll('.entry-row'));
            
            // Update sort indicators
            document.querySelectorAll('.sort-indicator').forEach(indicator => {
                indicator.classList.remove('active', 'asc', 'desc');
            });
            
            const currentColumnHeader = document.querySelector(`[data-column="${column}"]`);
            const indicator = currentColumnHeader.querySelector('.sort-indicator');
            
            if (currentSort.column === column) {
                currentSort.direction = currentSort.direction === 'asc' ? 'desc' : 'asc';
            } else {
                currentSort.column = column;
                currentSort.direction = 'asc';
            }
            
            indicator.classList.add('active', currentSort.direction);
            
            // Sort rows
            rows.sort((a, b) => {
                let aValue, bValue;
                
                switch(column) {
                    case 'name':
                        aValue = a.querySelector('[data-field="first_name"]').textContent.trim() + ' ' + a.querySelector('[data-field="last_name"]').textContent.trim();
                        bValue = b.querySelector('[data-field="first_name"]').textContent.trim() + ' ' + b.querySelector('[data-field="last_name"]').textContent.trim();
                        break;
                    case 'academy':
                        aValue = a.querySelector('[data-field="academy_name"]').textContent.trim();
                        bValue = b.querySelector('[data-field="academy_name"]').textContent.trim();
                        break;
                    case 'gender':
                        aValue = a.querySelector('[data-field="gender"]').textContent.trim();
                        bValue = b.querySelector('[data-field="gender"]').textContent.trim();
                        break;
                    case 'division':
                        aValue = a.querySelector('[data-field="age_division"]').textContent.trim();
                        bValue = b.querySelector('[data-field="age_division"]').textContent.trim();
                        break;
                    case 'registration_date':
                        aValue = new Date(a.querySelector('[data-field="registration_date"]').textContent.trim());
                        bValue = new Date(b.querySelector('[data-field="registration_date"]').textContent.trim());
                        break;
                    case 'status':
                        aValue = a.querySelector('[data-field="registration_status"]').textContent.trim();
                        bValue = b.querySelector('[data-field="registration_status"]').textContent.trim();
                        break;
                    case 'payment':
                        aValue = a.querySelector('[data-field="payment_status"]').textContent.trim();
                        bValue = b.querySelector('[data-field="payment_status"]').textContent.trim();
                        break;
                    default:
                        return 0;
                }
                
                if (aValue < bValue) return currentSort.direction === 'asc' ? -1 : 1;
                if (aValue > bValue) return currentSort.direction === 'asc' ? 1 : -1;
                return 0;
            });
            
            // Re-append sorted rows
            rows.forEach(row => tbody.appendChild(row));
        }
        
        // Editable cell functionality
        function makeCellEditable(cell, field, entryId) {
            const textElement = cell.querySelector('.editable-text');
            if (!textElement) return;
            
            const originalValue = textElement.textContent.trim();
            let inputElement;
            
            // Create appropriate input based on field type
            if (field === 'gender') {
                inputElement = document.createElement('select');
                inputElement.className = 'editable-select';
                inputElement.innerHTML = `
                    <option value="male" ${originalValue.toLowerCase() === 'male' ? 'selected' : ''}>Male</option>
                    <option value="female" ${originalValue.toLowerCase() === 'female' ? 'selected' : ''}>Female</option>
                    <option value="other" ${originalValue.toLowerCase() === 'other' ? 'selected' : ''}>Other</option>
                `;
            } else if (field === 'registration_status' || field === 'payment_status') {
                inputElement = document.createElement('select');
                inputElement.className = 'editable-select';
                if (field === 'registration_status') {
                    inputElement.innerHTML = `
                        <option value="pending" ${originalValue.toLowerCase() === 'pending' ? 'selected' : ''}>Pending</option>
                        <option value="confirmed" ${originalValue.toLowerCase() === 'confirmed' ? 'selected' : ''}>Confirmed</option>
                        <option value="cancelled" ${originalValue.toLowerCase() === 'cancelled' ? 'selected' : ''}>Cancelled</option>
                    `;
                } else {
                    inputElement.innerHTML = `
                        <option value="pending" ${originalValue.toLowerCase() === 'pending' ? 'selected' : ''}>Pending</option>
                        <option value="paid" ${originalValue.toLowerCase() === 'paid' ? 'selected' : ''}>Paid</option>
                    `;
                }
            } else {
                inputElement = document.createElement('input');
                inputElement.type = 'text';
                inputElement.className = 'editable-input';
                inputElement.value = originalValue;
            }
            
            // Replace text with input
            textElement.style.display = 'none';
            textElement.parentNode.insertBefore(inputElement, textElement);
            inputElement.focus();
            
            // Handle save
            function saveEdit() {
                const newValue = inputElement.value.trim();
                if (newValue !== originalValue) {
                    // Show loading
                    textElement.innerHTML = '<span class="loading"></span>';
                    textElement.style.display = 'inline';
                    inputElement.remove();
                    
                    // Send update request
                    fetch('update_entry_field.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                        },
                        body: JSON.stringify({
                            entry_id: entryId,
                            field: field,
                            value: newValue
                        })
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            textElement.textContent = newValue;
                            textElement.style.display = 'inline';
                        } else {
                            textElement.textContent = originalValue;
                            textElement.style.display = 'inline';
                            alert('Error updating field: ' + (data.error || 'Unknown error'));
                        }
                    })
                    .catch(error => {
                        textElement.textContent = originalValue;
                        textElement.style.display = 'inline';
                        alert('Error updating field: ' + error.message);
                    });
                } else {
                    textElement.style.display = 'inline';
                    inputElement.remove();
                }
            }
            
            // Handle cancel
            function cancelEdit() {
                textElement.style.display = 'inline';
                inputElement.remove();
            }
            
            // Event listeners
            inputElement.addEventListener('blur', saveEdit);
            inputElement.addEventListener('keydown', function(e) {
                if (e.key === 'Enter') {
                    saveEdit();
                } else if (e.key === 'Escape') {
                    cancelEdit();
                }
            });
        }
        
        // PDF Download functionality - Enhanced with color coding and proper encoding
        function downloadPDF() {
            const { jsPDF } = window.jspdf;
            const doc = new jsPDF();
            
            // Set up proper font for Chinese characters
            doc.setFont("helvetica", "normal");
            
            // Add title
            doc.setFontSize(20);
            doc.text('<?php echo addslashes($competition['name']); ?> - Competition Entries', 14, 22);
            
            // Add competition details
            doc.setFontSize(12);
            doc.text('Date: <?php echo date('F j, Y', strtotime($competition['date'])); ?>', 14, 35);
            doc.text('Location: <?php echo addslashes($competition['location']); ?>', 14, 42);
            
            // Prepare table data with images and color coding
            const tableData = [];
            let currentY = 60;
            
            // Group data by bracket (age division + belt level + gender)
            const bracketGroups = {};
            
            document.querySelectorAll('.entry-row').forEach(row => {
                if (row.style.display !== 'none') {
                    // Extract names with proper encoding for Chinese characters
                    const firstName = row.querySelector('[data-field="first_name"]').textContent.trim();
                    const lastName = row.querySelector('[data-field="last_name"]').textContent.trim();
                    const name = firstName + ' ' + lastName;
                    const academy = row.querySelector('[data-field="academy_name"]').textContent.trim();
                    const gender = row.querySelector('[data-field="gender"]').textContent.trim();
                    
                    // Extract division information from the division cell
                    const divisionCell = row.querySelector('[data-field="division"]');
                    const divisionText = divisionCell.textContent.trim();
                    
                    // Parse division text to extract age division, weight class, and belt level
                    const lines = divisionText.split('\n');
                    let ageDivision = '';
                    let weightClass = '';
                    let beltLevel = '';
                    
                    if (lines.length >= 2) {
                        const firstLine = lines[0].trim();
                        const secondLine = lines[1].trim();
                        
                        // First line contains: "AGE_DIVISION - WEIGHT_CLASS"
                        const dashIndex = firstLine.indexOf(' - ');
                        if (dashIndex !== -1) {
                            ageDivision = firstLine.substring(0, dashIndex).trim();
                            weightClass = firstLine.substring(dashIndex + 3).trim();
                        } else {
                            ageDivision = firstLine;
                        }
                        
                        // Second line contains: "BELT_LEVEL Belt"
                        beltLevel = secondLine.replace(' Belt', '').trim();
                    }
                    
                    // Create bracket key for grouping
                    const bracketKey = ageDivision + '|' + beltLevel + '|' + gender;
                    
                    if (!bracketGroups[bracketKey]) {
                        bracketGroups[bracketKey] = {
                            ageDivision: ageDivision,
                            beltLevel: beltLevel,
                            gender: gender,
                            competitors: []
                        };
                    }
                    
                    bracketGroups[bracketKey].competitors.push({
                        name: name,
                        academy: academy,
                        gender: gender,
                        weightClass: weightClass,
                        ageDivision: ageDivision,
                        beltLevel: beltLevel
                    });
                }
            });
            
            // Sort bracket groups by age division, then belt level, then gender
            const sortedBrackets = Object.values(bracketGroups).sort((a, b) => {
                const aSort = a.ageDivision + '|' + a.beltLevel + '|' + a.gender;
                const bSort = b.ageDivision + '|' + b.beltLevel + '|' + b.gender;
                return aSort.localeCompare(bSort);
            });
            
            // Define color schemes for different brackets - more distinct colors
            const getBracketColor = (ageDivision, beltLevel, gender) => {
                // Age division colors - more distinct
                const ageColors = {
                    'KID 1': [255, 182, 193], // Light Pink
                    'KID 2': [255, 218, 185], // Peach
                    'KID 3': [255, 255, 224], // Light Yellow
                    'KID 4': [173, 216, 230], // Light Blue
                    'KID 5': [221, 160, 221], // Plum
                    'KID 6': [255, 240, 245], // Lavender Blush
                    'ADULT 18': [144, 238, 144], // Light Green
                    'MASTER 30': [255, 218, 185], // Peach
                    'MASTER 36': [230, 230, 250], // Lavender
                    'MASTER 41': [255, 192, 203]  // Pink
                };
                
                // Get base color
                let color = ageColors[ageDivision] || [220, 220, 220]; // Default light gray
                
                // Adjust color intensity based on belt level
                if (beltLevel === 'Grey' || beltLevel === 'Blue') {
                    // Make colors more intense for higher belts
                    color = color.map(c => Math.max(0, c - 30));
                }
                
                // Adjust for gender (slightly different tint)
                if (gender === 'female') {
                    color = [Math.min(255, color[0] + 15), color[1], Math.min(255, color[2] + 15)];
                }
                
                return color;
            };
            
            // Process each bracket group
            for (const bracket of sortedBrackets) {
                const bracketColor = getBracketColor(bracket.ageDivision, bracket.beltLevel, bracket.gender);
                
                // Add bracket header
                doc.setFillColor(...bracketColor);
                doc.rect(14, currentY, 180, 8, 'F');
                
                doc.setFontSize(12);
                doc.setTextColor(0, 0, 0);
                doc.setFont(undefined, 'bold');
                doc.text(`${bracket.ageDivision} - ${bracket.beltLevel} Belt - ${bracket.gender.toUpperCase()}`, 16, currentY + 5);
                
                currentY += 12;
                
                // Add competitors in this bracket (no images)
                const competitorData = bracket.competitors.map(competitor => [
                    competitor.name,
                    competitor.academy,
                    competitor.gender,
                    competitor.weightClass
                ]);
                
                doc.autoTable({
                    head: [['Competitor', 'Gym', 'Gender', 'Weight Class']],
                    body: competitorData,
                    startY: currentY,
                    styles: { 
                        fontSize: 9,
                        cellPadding: 2,
                        fillColor: bracketColor,
                        textColor: [0, 0, 0]
                    },
                    headStyles: { 
                        fillColor: [0, 0, 0],
                        textColor: [255, 255, 255],
                        fontStyle: 'bold'
                    },
                    alternateRowStyles: {
                        fillColor: bracketColor.map(c => Math.min(255, c + 20))
                    },
                    columnStyles: {
                        0: { cellWidth: 60 },
                        1: { cellWidth: 40 },
                        2: { cellWidth: 20 },
                        3: { cellWidth: 60 }
                    },
                    margin: { top: currentY, left: 14, right: 14 },
                    didDrawPage: function(data) {
                        currentY = data.cursor.y + 10;
                    }
                });
                
                currentY += 10; // Space before separator line
                
                // Add separator line between brackets
                doc.setDrawColor(200, 200, 200);
                doc.setLineWidth(0.5);
                doc.line(14, currentY, 194, currentY);
                
                currentY += 10; // Space after separator line
                
                // Check if we need a new page
                if (currentY > 250) {
                    doc.addPage();
                    currentY = 20;
                }
            }
            
            // Save the PDF with proper encoding
            const fileName = '<?php echo addslashes($competition['name']); ?>_entries_sorted.pdf';
            doc.save(fileName);
        }
        
        // Change Division Modal Functions
        function showChangeDivisionModal(button) {
            console.log('showChangeDivisionModal called');
            
            try {
                const entryId = button.getAttribute('data-entry-id');
                const currentAgeDivision = button.getAttribute('data-age-division');
                const currentWeightClass = button.getAttribute('data-weight-class');
                const currentBeltLevel = button.getAttribute('data-belt-level');
                const currentGender = button.getAttribute('data-gender');
                
                console.log('Data extracted:', {entryId, currentAgeDivision, currentWeightClass, currentBeltLevel, currentGender});
                
                // First, just try to open the modal
                document.getElementById('changeDivisionModal').classList.remove('hidden');
                console.log('Modal should be visible now');
                
                document.getElementById('changeEntryId').value = entryId;
                
                // Set current values first
                document.getElementById('newGender').value = currentGender;
                
                // Get age divisions from competition_categories table
                fetch('get_competition_categories.php?competition_id=<?php echo $competition_id; ?>')
                    .then(response => response.json())
                    .then(data => {
                        console.log('Categories loaded:', data);
                    if (data.success) {
                        populateAgeDivisions(data.categories, currentAgeDivision, currentWeightClass, currentBeltLevel, currentGender);
                    } else {
                        console.error('Error loading categories:', data.message);
                        // Fallback to basic age divisions
                        populateAgeDivisions([], currentAgeDivision, currentWeightClass, currentBeltLevel, currentGender);
                    }
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        // Fallback to basic age divisions
                        populateAgeDivisions([], currentAgeDivision, currentWeightClass, currentBeltLevel, currentGender);
                    });
            } catch (error) {
                console.error('Error in showChangeDivisionModal:', error);
            }
        }

        function populateAgeDivisions(categories, currentAgeDivision, currentWeightClass, currentBeltLevel, currentGender) {
            console.log('populateAgeDivisions called with:', categories, currentAgeDivision, currentWeightClass, currentBeltLevel, currentGender);
            
            const ageSelect = document.getElementById('newAgeDivision');
            ageSelect.innerHTML = '<option value="">Select Age Division</option>';
            
            // Get unique age divisions
            const ageDivisions = [...new Set(categories.map(c => c.age_division))];
            console.log('Age divisions found:', ageDivisions);
            
            ageDivisions.forEach(division => {
                const option = document.createElement('option');
                option.value = division;
                option.textContent = division;
                if (division === currentAgeDivision) {
                    option.selected = true;
                }
                ageSelect.appendChild(option);
            });

            const weightSelect = document.getElementById('newWeightClass');
            const beltSelect = document.getElementById('newBeltLevel');

            function updateDependentDropdowns() {
                const selectedAge = ageSelect.value;
                const selectedGender = document.getElementById('newGender').value;
                console.log('updateDependentDropdowns called with:', selectedAge, selectedGender);
                
                weightSelect.innerHTML = '<option value="">Select Weight Class</option>';
                beltSelect.innerHTML = '<option value="">Select Belt Level</option>';

                if(selectedAge && selectedGender) {
                    // Filter categories by selected age division and gender
                    const relevantCategories = categories.filter(c => c.age_division === selectedAge && c.gender === selectedGender);
                    console.log('Relevant categories:', relevantCategories);
                    
                    // Get unique weight classes for this age division and gender
                    const weightClasses = [...new Set(relevantCategories.map(c => c.weight_class))];
                    console.log('Weight classes found:', weightClasses);
                    
                    weightClasses.forEach(weightClass => {
                        const option = document.createElement('option');
                        option.value = weightClass;
                        option.textContent = weightClass;
                        weightSelect.appendChild(option);
                    });

                    // Get unique belt levels for this age division and gender
                    const beltLevels = [...new Set(relevantCategories.map(c => c.belt_level))];
                    console.log('Belt levels found:', beltLevels);
                    
                    beltLevels.forEach(belt => {
                        const option = document.createElement('option');
                        option.value = belt;
                        option.textContent = belt + ' Belt';
                        beltSelect.appendChild(option);
                    });
                }
            }
            
            ageSelect.addEventListener('change', updateDependentDropdowns);
            document.getElementById('newGender').addEventListener('change', updateDependentDropdowns);
            
            // Set current values
            document.getElementById('newGender').value = currentGender;
            
            // Initial population
            updateDependentDropdowns();
            // Set current values after populating options
            setTimeout(() => {
                weightSelect.value = currentWeightClass;
                beltSelect.value = currentBeltLevel;
            }, 100);
        }
        
        function closeChangeDivisionModal() {
            document.getElementById('changeDivisionModal').classList.add('hidden');
        }
        
        // Quick Belt Change Modal Functions
        function showQuickBeltChangeModal(entryId, currentBeltLevel) {
            document.getElementById('quickBeltEntryId').value = entryId;
            document.getElementById('quickBeltLevel').value = currentBeltLevel;
            document.getElementById('quickBeltChangeModal').classList.remove('hidden');
        }
        
        function closeQuickBeltChangeModal() {
            document.getElementById('quickBeltChangeModal').classList.add('hidden');
        }
        
        // Close modals when clicking outside
        document.getElementById('changeDivisionModal').addEventListener('click', function(e) {
            if (e.target === this) {
                closeChangeDivisionModal();
            }
        });
        
        document.getElementById('quickBeltChangeModal').addEventListener('click', function(e) {
            if (e.target === this) {
                closeQuickBeltChangeModal();
            }
        });
        
        // Initialize everything
        document.addEventListener('DOMContentLoaded', function() {
            filterEntries('all');
            
            // Add click listeners for editable cells
            document.querySelectorAll('.editable-cell').forEach(cell => {
                cell.addEventListener('click', function(e) {
                    e.stopPropagation();
                    const field = this.getAttribute('data-field');
                    const entryId = this.getAttribute('data-entry-id');
                    
                    if (!this.classList.contains('editing')) {
                        this.classList.add('editing');
                        makeCellEditable(this, field, entryId);
                    }
                });
            });
            
            // Add click listeners for sortable columns
            document.querySelectorAll('.sortable').forEach(header => {
                header.addEventListener('click', function() {
                    const column = this.getAttribute('data-column');
                    sortTable(column);
                });
            });
        });
    </script>
</body>
</html>

<?php mysqli_close($link); ?>
