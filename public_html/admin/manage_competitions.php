<?php
// Admin Competition Management
// This file allows admins to manage competitions and view entries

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

// Get current user information
$user_id = getCurrentUserId();
$user_name = getCurrentUserName();

// Handle form submissions
$message = '';
$message_type = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'create_competition':
                $name = $_POST['name'] ?? '';
                $date = $_POST['date'] ?? '';
                $start_time = $_POST['start_time'] ?? '09:00:00';
                $location = $_POST['location'] ?? '';
                $description = $_POST['description'] ?? '';
                $registration_deadline = $_POST['registration_deadline'] ?? '';
                $max_participants = $_POST['max_participants'] ?? 100;
                
                if ($name && $date && $location) {
                    $sql = "INSERT INTO competitions (name, date, start_time, location, description, registration_deadline, max_participants) VALUES (?, ?, ?, ?, ?, ?, ?)";
                    $stmt = mysqli_prepare($link, $sql);
                    mysqli_stmt_bind_param($stmt, "ssssssi", $name, $date, $start_time, $location, $description, $registration_deadline, $max_participants);
                    
                    if (mysqli_stmt_execute($stmt)) {
                        $competition_id = mysqli_insert_id($link);
                        
                        // Create default categories for the new competition
                        createDefaultCategories($link, $competition_id);
                        
                        $message = "Competition created successfully!";
                        $message_type = "success";
                    } else {
                        $message = "Error creating competition: " . mysqli_error($link);
                        $message_type = "error";
                    }
                    mysqli_stmt_close($stmt);
                } else {
                    $message = "Please fill in all required fields.";
                    $message_type = "error";
                }
                break;
                
            case 'update_status':
                $competition_id = $_POST['competition_id'] ?? '';
                $status = $_POST['status'] ?? '';
                
                if ($competition_id && $status) {
                    $sql = "UPDATE competitions SET status = ? WHERE id = ?";
                    $stmt = mysqli_prepare($link, $sql);
                    mysqli_stmt_bind_param($stmt, "si", $status, $competition_id);
                    
                    if (mysqli_stmt_execute($stmt)) {
                        $message = "Competition status updated successfully!";
                        $message_type = "success";
                    } else {
                        $message = "Error updating status: " . mysqli_error($link);
                        $message_type = "error";
                    }
                    mysqli_stmt_close($stmt);
                }
                break;
                
            case 'delete_competition':
                $competition_id = $_POST['competition_id'] ?? '';
                
                if ($competition_id) {
                    // Check if competition has any entries
                    $check_sql = "SELECT COUNT(*) as entry_count FROM competition_entries WHERE competition_id = ?";
                    $check_stmt = mysqli_prepare($link, $check_sql);
                    mysqli_stmt_bind_param($check_stmt, "i", $competition_id);
                    mysqli_stmt_execute($check_stmt);
                    $check_result = mysqli_stmt_get_result($check_stmt);
                    $entry_count = mysqli_fetch_assoc($check_result)['entry_count'];
                    mysqli_stmt_close($check_stmt);
                    
                    if ($entry_count > 0) {
                        $message = "Cannot delete competition: It has " . $entry_count . " registered participants. Please cancel or complete the competition instead.";
                        $message_type = "error";
                    } else {
                        // Begin transaction for safe deletion
                        mysqli_begin_transaction($link);
                        
                        try {
                            // Delete competition categories first
                            $delete_categories_sql = "DELETE FROM competition_categories WHERE competition_id = ?";
                            $delete_categories_stmt = mysqli_prepare($link, $delete_categories_sql);
                            mysqli_stmt_bind_param($delete_categories_stmt, "i", $competition_id);
                            
                            if (!mysqli_stmt_execute($delete_categories_stmt)) {
                                throw new Exception('Failed to delete competition categories: ' . mysqli_error($link));
                            }
                            mysqli_stmt_close($delete_categories_stmt);
                            
                            // Delete the competition
                            $delete_sql = "DELETE FROM competitions WHERE id = ?";
                            $delete_stmt = mysqli_prepare($link, $delete_sql);
                            mysqli_stmt_bind_param($delete_stmt, "i", $competition_id);
                            
                            if (!mysqli_stmt_execute($delete_stmt)) {
                                throw new Exception('Failed to delete competition: ' . mysqli_error($link));
                            }
                            mysqli_stmt_close($delete_stmt);
                            
                            // Commit transaction
                            mysqli_commit($link);
                            
                            $message = "Competition deleted successfully!";
                            $message_type = "success";
                            
                        } catch (Exception $e) {
                            // Rollback transaction on error
                            mysqli_rollback($link);
                            $message = "Error deleting competition: " . $e->getMessage();
                            $message_type = "error";
                        }
                    }
                }
                break;
        }
    }
}

// Function to create default categories for a new competition
function createDefaultCategories($link, $competition_id) {
    $categories = [
        ['KID 1', 'ROOSTER', 0, 17.7, 8],
        ['KID 1', 'LIGHT FEATHER', 17.7, 20.0, 8],
        ['KID 1', 'FEATHER', 20.0, 22.2, 8],
        ['KID 1', 'LIGHT', 22.2, 24.5, 8],
        ['KID 1', 'MIDDLE', 24.5, 26.8, 8],
        ['KID 1', 'MEDIUM HEAVY', 26.8, 999, 8],
        
        ['KID 2', 'ROOSTER', 0, 20.4, 8],
        ['KID 2', 'LIGHT FEATHER', 20.4, 22.7, 8],
        ['KID 2', 'FEATHER', 22.7, 27.2, 8],
        ['KID 2', 'LIGHT', 27.2, 31.8, 8],
        ['KID 2', 'MIDDLE', 31.8, 36.3, 8],
        ['KID 2', 'MEDIUM HEAVY', 36.3, 999, 8],
        
        ['KID 3', 'ROOSTER', 0, 22.7, 8],
        ['KID 3', 'LIGHT FEATHER', 22.7, 27.2, 8],
        ['KID 3', 'FEATHER', 27.2, 31.8, 8],
        ['KID 3', 'LIGHT', 31.8, 36.3, 8],
        ['KID 3', 'MIDDLE', 36.3, 40.8, 8],
        ['KID 3', 'MEDIUM HEAVY', 40.8, 45.4, 8],
        ['KID 3', 'HEAVY', 45.4, 49.9, 8],
        ['KID 3', 'SUPER HEAVY', 49.9, 999, 8],
        
        ['KID 4', 'ROOSTER', 0, 27.2, 8],
        ['KID 4', 'LIGHT FEATHER', 27.2, 31.8, 8],
        ['KID 4', 'FEATHER', 31.8, 36.3, 8],
        ['KID 4', 'LIGHT', 36.3, 40.8, 8],
        ['KID 4', 'MIDDLE', 40.8, 45.4, 8],
        ['KID 4', 'MEDIUM HEAVY', 45.4, 49.9, 8],
        ['KID 4', 'HEAVY', 49.9, 54.4, 8],
        ['KID 4', 'SUPER HEAVY', 54.4, 59.0, 8],
        ['KID 4', 'ULTRA HEAVY', 59.0, 999, 8],
        
        ['KID 5', 'ROOSTER', 0, 31.8, 8],
        ['KID 5', 'LIGHT FEATHER', 31.8, 37.6, 8],
        ['KID 5', 'FEATHER', 37.6, 44.0, 8],
        ['KID 5', 'LIGHT', 44.0, 50.3, 8],
        ['KID 5', 'MIDDLE', 50.3, 56.7, 8],
        ['KID 5', 'MEDIUM HEAVY', 56.7, 63.0, 8],
        ['KID 5', 'HEAVY', 63.0, 69.4, 8],
        ['KID 5', 'SUPER HEAVY', 69.4, 74.8, 8],
        ['KID 5', 'ULTRA HEAVY', 74.8, 999, 8],
        
        ['KID 6', 'ROOSTER', 0, 45.4, 8],
        ['KID 6', 'LIGHT FEATHER', 45.4, 51.3, 8],
        ['KID 6', 'FEATHER', 51.3, 57.2, 8],
        ['KID 6', 'LIGHT', 57.2, 63.0, 8],
        ['KID 6', 'MIDDLE', 63.0, 68.9, 8],
        ['KID 6', 'MEDIUM HEAVY', 68.9, 74.8, 8],
        ['KID 6', 'HEAVY', 74.8, 80.7, 8],
        ['KID 6', 'SUPER HEAVY', 80.7, 86.6, 8],
        ['KID 6', 'ULTRA HEAVY', 86.6, 999, 8]
    ];
    
    $sql = "INSERT INTO competition_categories (competition_id, age_division, weight_class, min_weight, max_weight, max_participants) VALUES (?, ?, ?, ?, ?, ?)";
    $stmt = mysqli_prepare($link, $sql);
    
    foreach ($categories as $category) {
        mysqli_stmt_bind_param($stmt, "issddi", $competition_id, $category[0], $category[1], $category[2], $category[3], $category[4]);
        mysqli_stmt_execute($stmt);
    }
    
    mysqli_stmt_close($stmt);
}

// Fetch all competitions
$competitions_sql = "SELECT c.*, 
                            (SELECT COUNT(*) FROM competition_entries ce WHERE ce.competition_id = c.id) as current_participants
                     FROM competitions c 
                     ORDER BY c.date DESC";
$competitions_result = mysqli_query($link, $competitions_sql);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Competitions - Admin Dashboard</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Inter', sans-serif; }
    </style>
</head>
<body class="bg-gray-50 min-h-screen">
    <div class="container mx-auto px-4 py-8">
        <!-- Header -->
        <div class="flex justify-between items-center mb-8">
            <h1 class="text-3xl font-bold text-gray-900">Manage Competitions</h1>
            <a href="admin_dashboard.php" class="bg-gray-600 text-white px-4 py-2 rounded-md hover:bg-gray-700">Back to Dashboard</a>
        </div>

        <!-- Message Display -->
        <?php if ($message): ?>
            <div class="mb-6 p-4 rounded-md <?php echo $message_type === 'success' ? 'bg-green-100 text-green-700 border border-green-200' : 'bg-red-100 text-red-700 border border-red-200'; ?>">
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>

        <!-- Create New Competition Form -->
        <div class="bg-white rounded-lg shadow-md p-6 mb-8">
            <h2 class="text-xl font-semibold text-gray-800 mb-4">Create New Competition</h2>
            <form method="POST" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                <input type="hidden" name="action" value="create_competition">
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Competition Name *</label>
                    <input type="text" name="name" required class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Date *</label>
                    <input type="date" name="date" required class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Start Time *</label>
                    <input type="time" name="start_time" required class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Location *</label>
                    <input type="text" name="location" required class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                </div>
                
                <div class="md:col-span-2">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Description</label>
                    <textarea name="description" rows="3" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-blue-500 focus:border-blue-500"></textarea>
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Registration Deadline</label>
                    <input type="date" name="registration_deadline" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Max Participants</label>
                    <input type="number" name="max_participants" value="100" min="1" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                </div>
                
                <div class="md:col-span-3">
                    <button type="submit" class="bg-blue-600 text-white px-6 py-2 rounded-md hover:bg-blue-700">Create Competition</button>
                </div>
            </form>
        </div>

        <!-- Competitions List -->
        <div class="bg-white rounded-lg shadow-md overflow-hidden">
            <div class="px-6 py-4 border-b border-gray-200">
                <h2 class="text-xl font-semibold text-gray-800">All Competitions</h2>
            </div>
            
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Competition</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Date</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Time</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Location</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Participants</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        <?php if (mysqli_num_rows($competitions_result) > 0): ?>
                            <?php while ($competition = mysqli_fetch_assoc($competitions_result)): ?>
                                <tr>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <div>
                                            <div class="text-sm font-medium text-gray-900"><?php echo htmlspecialchars($competition['name']); ?></div>
                                            <div class="text-sm text-gray-500"><?php echo htmlspecialchars($competition['description']); ?></div>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                        <?php echo date('M j, Y', strtotime($competition['date'])); ?>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                        <?php 
                                        if (isset($competition['start_time']) && $competition['start_time']) {
                                            $time = new DateTime($competition['start_time']);
                                            echo $time->format('g:i A');
                                        } else {
                                            echo '9:00 AM';
                                        }
                                        ?>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                        <?php echo htmlspecialchars($competition['location']); ?>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <form method="POST" class="inline-block">
                                            <input type="hidden" name="action" value="update_status">
                                            <input type="hidden" name="competition_id" value="<?php echo $competition['id']; ?>">
                                            <select name="status" onchange="this.form.submit()" class="text-sm border border-gray-300 rounded-md px-2 py-1 focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                                                <option value="upcoming" <?php echo $competition['status'] === 'upcoming' ? 'selected' : ''; ?>>Upcoming</option>
                                                <option value="active" <?php echo $competition['status'] === 'active' ? 'selected' : ''; ?>>Active</option>
                                                <option value="completed" <?php echo $competition['status'] === 'completed' ? 'selected' : ''; ?>>Completed</option>
                                                <option value="cancelled" <?php echo $competition['status'] === 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                                            </select>
                                        </form>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                        <?php echo $competition['current_participants']; ?> / <?php echo $competition['max_participants']; ?>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                        <a href="view_competition_entries.php?id=<?php echo $competition['id']; ?>" class="text-blue-600 hover:text-blue-900 mr-3">View Entries</a>
                                        <a href="edit_competition.php?id=<?php echo $competition['id']; ?>" class="text-indigo-600 hover:text-indigo-900 mr-3">Edit</a>
                                        
                                        <!-- Delete Button with Confirmation -->
                                        <form method="POST" class="inline-block" onsubmit="return confirm('Are you sure you want to delete this competition? This action cannot be undone and will remove all associated categories.');">
                                            <input type="hidden" name="action" value="delete_competition">
                                            <input type="hidden" name="competition_id" value="<?php echo $competition['id']; ?>">
                                            <button type="submit" class="text-red-600 hover:text-red-900" <?php echo $competition['current_participants'] > 0 ? 'disabled' : ''; ?>>
                                                <?php echo $competition['current_participants'] > 0 ? 'Delete (Has Entries)' : 'Delete'; ?>
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="6" class="px-6 py-4 text-center text-gray-500">No competitions found.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</body>
</html>

<?php mysqli_close($link); ?>
