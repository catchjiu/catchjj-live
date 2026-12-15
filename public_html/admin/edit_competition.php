<?php
// Edit Competition
// This file allows admins to edit existing competitions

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

// Get competition ID from URL
$competition_id = $_GET['id'] ?? null;

if (!$competition_id) {
    header('Location: manage_competitions.php');
    exit;
}

// Handle form submissions
$message = '';
$message_type = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action']) && $_POST['action'] === 'update_competition') {
        $name = $_POST['name'] ?? '';
        $date = $_POST['date'] ?? '';
        $start_time = $_POST['start_time'] ?? '09:00:00';
        $location = $_POST['location'] ?? '';
        $description = $_POST['description'] ?? '';
        $registration_deadline = $_POST['registration_deadline'] ?? '';
        $status = $_POST['status'] ?? 'upcoming';
        
        if ($name && $date && $location) {
            $sql = "UPDATE competitions SET name = ?, date = ?, start_time = ?, location = ?, description = ?, registration_deadline = ?, status = ? WHERE id = ?";
            $stmt = mysqli_prepare($link, $sql);
            mysqli_stmt_bind_param($stmt, "sssssssi", $name, $date, $start_time, $location, $description, $registration_deadline, $status, $competition_id);
            
            if (mysqli_stmt_execute($stmt)) {
                $message = "Competition updated successfully!";
                $message_type = "success";
            } else {
                $message = "Error updating competition: " . mysqli_error($link);
                $message_type = "error";
            }
            mysqli_stmt_close($stmt);
        } else {
            $message = "Please fill in all required fields.";
            $message_type = "error";
        }
    }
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

// Fetch competition categories
$categories_sql = "SELECT * FROM competition_categories WHERE competition_id = ? ORDER BY age_division, weight_class";
$categories_stmt = mysqli_prepare($link, $categories_sql);
mysqli_stmt_bind_param($categories_stmt, "i", $competition_id);
mysqli_stmt_execute($categories_stmt);
$categories_result = mysqli_stmt_get_result($categories_stmt);
$categories = [];
while ($category = mysqli_fetch_assoc($categories_result)) {
    $categories[] = $category;
}
mysqli_stmt_close($categories_stmt);



// Handle adding new categories
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_category') {
    $age_division = $_POST['age_division'] ?? '';
    $weight_class = $_POST['weight_class'] ?? '';
    $min_weight = $_POST['min_weight'] ?? 0;
    $max_weight = $_POST['max_weight'] ?? 999;
    $belt_level = $_POST['belt_level'] ?? '';
    if ($age_division && $weight_class && $belt_level) {
        // Check if category already exists
        $check_sql = "SELECT id FROM competition_categories WHERE competition_id = ? AND age_division = ? AND weight_class = ? AND belt_level = ?";
        $check_stmt = mysqli_prepare($link, $check_sql);
        mysqli_stmt_bind_param($check_stmt, "isss", $competition_id, $age_division, $weight_class, $belt_level);
        mysqli_stmt_execute($check_stmt);
        $check_result = mysqli_stmt_get_result($check_stmt);
        
        if (mysqli_num_rows($check_result) > 0) {
            $message = "This age division, weight class, and belt level combination already exists for this competition.";
            $message_type = "error";
        } else {
            $insert_sql = "INSERT INTO competition_categories (competition_id, age_division, weight_class, min_weight, max_weight, belt_level) VALUES (?, ?, ?, ?, ?, ?)";
            $insert_stmt = mysqli_prepare($link, $insert_sql);
            mysqli_stmt_bind_param($insert_stmt, "issiis", $competition_id, $age_division, $weight_class, $min_weight, $max_weight, $belt_level);
            
            if (mysqli_stmt_execute($insert_stmt)) {
                $message = "New category added successfully!";
                $message_type = "success";
                
                // Refresh categories data
                $categories_stmt = mysqli_prepare($link, $categories_sql);
                mysqli_stmt_bind_param($categories_stmt, "i", $competition_id);
                mysqli_stmt_execute($categories_stmt);
                $categories_result = mysqli_stmt_get_result($categories_stmt);
                $categories = [];
                while ($category = mysqli_fetch_assoc($categories_result)) {
                    $categories[] = $category;
                }
                mysqli_stmt_close($categories_stmt);
            } else {
                $message = "Error adding category: " . mysqli_error($link);
                $message_type = "error";
            }
            mysqli_stmt_close($insert_stmt);
        }
        mysqli_stmt_close($check_stmt);
    } else {
        $message = "Please fill in all required fields.";
        $message_type = "error";
    }
}

// Handle adding preset divisions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_preset_division') {
    $division_type = $_POST['division_type'] ?? '';
    
    if ($division_type) {
        $categories_added = 0;
        $errors = [];
        $skipped_categories = [];
        
        // Define preset weight classes for each division type
        $preset_categories = [];
        
        if ($division_type === 'kids') {
            // Kids (JUVENILE 16-17) - Male weight classes with belt levels
            $belt_levels = ['White', 'Blue', 'Purple'];
            foreach ($belt_levels as $belt) {
                $preset_categories[] = ['age_division' => 'JUVENILE 16-17', 'weight_class' => '~54.4kg', 'min_weight' => 0, 'max_weight' => 54.4, 'belt_level' => $belt];
                $preset_categories[] = ['age_division' => 'JUVENILE 16-17', 'weight_class' => '~61.2kg', 'min_weight' => 54.4, 'max_weight' => 61.2, 'belt_level' => $belt];
                $preset_categories[] = ['age_division' => 'JUVENILE 16-17', 'weight_class' => '~68.0kg', 'min_weight' => 61.2, 'max_weight' => 68.0, 'belt_level' => $belt];
                $preset_categories[] = ['age_division' => 'JUVENILE 16-17', 'weight_class' => '~74.8kg', 'min_weight' => 68.0, 'max_weight' => 74.8, 'belt_level' => $belt];
                $preset_categories[] = ['age_division' => 'JUVENILE 16-17', 'weight_class' => '~81.6kg', 'min_weight' => 74.8, 'max_weight' => 81.6, 'belt_level' => $belt];
                $preset_categories[] = ['age_division' => 'JUVENILE 16-17', 'weight_class' => '~88.5kg', 'min_weight' => 81.6, 'max_weight' => 88.5, 'belt_level' => $belt];
                $preset_categories[] = ['age_division' => 'JUVENILE 16-17', 'weight_class' => '+88.5kg', 'min_weight' => 88.5, 'max_weight' => 999, 'belt_level' => $belt];
            }
            
            // Kids (JUVENILE 16-17) - Female weight classes with belt levels
            foreach ($belt_levels as $belt) {
                $preset_categories[] = ['age_division' => 'JUVENILE 16-17', 'weight_class' => '~47.6kg', 'min_weight' => 0, 'max_weight' => 47.6, 'belt_level' => $belt];
                $preset_categories[] = ['age_division' => 'JUVENILE 16-17', 'weight_class' => '~52.2kg', 'min_weight' => 47.6, 'max_weight' => 52.2, 'belt_level' => $belt];
                $preset_categories[] = ['age_division' => 'JUVENILE 16-17', 'weight_class' => '~59.0kg', 'min_weight' => 52.2, 'max_weight' => 59.0, 'belt_level' => $belt];
                $preset_categories[] = ['age_division' => 'JUVENILE 16-17', 'weight_class' => '~65.8kg', 'min_weight' => 59.0, 'max_weight' => 65.8, 'belt_level' => $belt];
                $preset_categories[] = ['age_division' => 'JUVENILE 16-17', 'weight_class' => '~72.6kg', 'min_weight' => 65.8, 'max_weight' => 72.6, 'belt_level' => $belt];
                $preset_categories[] = ['age_division' => 'JUVENILE 16-17', 'weight_class' => '+72.6kg', 'min_weight' => 72.6, 'max_weight' => 999, 'belt_level' => $belt];
            }
            
        } elseif ($division_type === 'adult') {
            // Adult 18 - Male weight classes with belt levels
            $belt_levels = ['White', 'Blue', 'Purple', 'Brown', 'Black'];
            foreach ($belt_levels as $belt) {
                $preset_categories[] = ['age_division' => 'ADULT 18', 'weight_class' => '~57.6kg', 'min_weight' => 0, 'max_weight' => 57.6, 'belt_level' => $belt];
                $preset_categories[] = ['age_division' => 'ADULT 18', 'weight_class' => '~64.0kg', 'min_weight' => 57.6, 'max_weight' => 64.0, 'belt_level' => $belt];
                $preset_categories[] = ['age_division' => 'ADULT 18', 'weight_class' => '~70.0kg', 'min_weight' => 64.0, 'max_weight' => 70.0, 'belt_level' => $belt];
                $preset_categories[] = ['age_division' => 'ADULT 18', 'weight_class' => '~76.0kg', 'min_weight' => 70.0, 'max_weight' => 76.0, 'belt_level' => $belt];
                $preset_categories[] = ['age_division' => 'ADULT 18', 'weight_class' => '~82.1kg', 'min_weight' => 76.0, 'max_weight' => 82.1, 'belt_level' => $belt];
                $preset_categories[] = ['age_division' => 'ADULT 18', 'weight_class' => '~88.2kg', 'min_weight' => 82.1, 'max_weight' => 88.2, 'belt_level' => $belt];
                $preset_categories[] = ['age_division' => 'ADULT 18', 'weight_class' => '~94.1kg', 'min_weight' => 88.2, 'max_weight' => 94.1, 'belt_level' => $belt];
                $preset_categories[] = ['age_division' => 'ADULT 18', 'weight_class' => '~100.2kg', 'min_weight' => 94.1, 'max_weight' => 100.2, 'belt_level' => $belt];
                $preset_categories[] = ['age_division' => 'ADULT 18', 'weight_class' => '+100.2kg', 'min_weight' => 100.2, 'max_weight' => 999, 'belt_level' => $belt];
            }
            
            // Adult 18 - Female weight classes with belt levels
            foreach ($belt_levels as $belt) {
                $preset_categories[] = ['age_division' => 'ADULT 18', 'weight_class' => '~48.5kg', 'min_weight' => 0, 'max_weight' => 48.5, 'belt_level' => $belt];
                $preset_categories[] = ['age_division' => 'ADULT 18', 'weight_class' => '~54.4kg', 'min_weight' => 48.5, 'max_weight' => 54.4, 'belt_level' => $belt];
                $preset_categories[] = ['age_division' => 'ADULT 18', 'weight_class' => '~61.2kg', 'min_weight' => 54.4, 'max_weight' => 61.2, 'belt_level' => $belt];
                $preset_categories[] = ['age_division' => 'ADULT 18', 'weight_class' => '~68.0kg', 'min_weight' => 61.2, 'max_weight' => 68.0, 'belt_level' => $belt];
                $preset_categories[] = ['age_division' => 'ADULT 18', 'weight_class' => '~74.8kg', 'min_weight' => 68.0, 'max_weight' => 74.8, 'belt_level' => $belt];
                $preset_categories[] = ['age_division' => 'ADULT 18', 'weight_class' => '~81.6kg', 'min_weight' => 74.8, 'max_weight' => 81.6, 'belt_level' => $belt];
                $preset_categories[] = ['age_division' => 'ADULT 18', 'weight_class' => '+81.6kg', 'min_weight' => 81.6, 'max_weight' => 999, 'belt_level' => $belt];
            }
            
        } elseif ($division_type === 'masters') {
            // Master divisions - Male weight classes with belt levels (same as Adult 18)
            $master_divisions = ['MASTER 30', 'MASTER 36', 'MASTER 41'];
            $belt_levels = ['White', 'Blue', 'Purple', 'Brown', 'Black'];
            foreach ($master_divisions as $master_div) {
                foreach ($belt_levels as $belt) {
                    $preset_categories[] = ['age_division' => $master_div, 'weight_class' => '~57.6kg', 'min_weight' => 0, 'max_weight' => 57.6, 'belt_level' => $belt];
                    $preset_categories[] = ['age_division' => $master_div, 'weight_class' => '~64.0kg', 'min_weight' => 57.6, 'max_weight' => 64.0, 'belt_level' => $belt];
                    $preset_categories[] = ['age_division' => $master_div, 'weight_class' => '~70.0kg', 'min_weight' => 64.0, 'max_weight' => 70.0, 'belt_level' => $belt];
                    $preset_categories[] = ['age_division' => $master_div, 'weight_class' => '~76.0kg', 'min_weight' => 70.0, 'max_weight' => 76.0, 'belt_level' => $belt];
                    $preset_categories[] = ['age_division' => $master_div, 'weight_class' => '~82.1kg', 'min_weight' => 76.0, 'max_weight' => 82.1, 'belt_level' => $belt];
                    $preset_categories[] = ['age_division' => $master_div, 'weight_class' => '~88.2kg', 'min_weight' => 82.1, 'max_weight' => 88.2, 'belt_level' => $belt];
                    $preset_categories[] = ['age_division' => $master_div, 'weight_class' => '~94.1kg', 'min_weight' => 88.2, 'max_weight' => 94.1, 'belt_level' => $belt];
                    $preset_categories[] = ['age_division' => $master_div, 'weight_class' => '~100.2kg', 'min_weight' => 94.1, 'max_weight' => 100.2, 'belt_level' => $belt];
                    $preset_categories[] = ['age_division' => $master_div, 'weight_class' => '+100.2kg', 'min_weight' => 100.2, 'max_weight' => 999, 'belt_level' => $belt];
                }
                
                // Master divisions - Female weight classes with belt levels (same as Adult 18)
                foreach ($belt_levels as $belt) {
                    $preset_categories[] = ['age_division' => $master_div, 'weight_class' => '~48.5kg', 'min_weight' => 0, 'max_weight' => 48.5, 'belt_level' => $belt];
                    $preset_categories[] = ['age_division' => $master_div, 'weight_class' => '~54.4kg', 'min_weight' => 48.5, 'max_weight' => 54.4, 'belt_level' => $belt];
                    $preset_categories[] = ['age_division' => $master_div, 'weight_class' => '~61.2kg', 'min_weight' => 54.4, 'max_weight' => 61.2, 'belt_level' => $belt];
                    $preset_categories[] = ['age_division' => $master_div, 'weight_class' => '~68.0kg', 'min_weight' => 61.2, 'max_weight' => 68.0, 'belt_level' => $belt];
                    $preset_categories[] = ['age_division' => $master_div, 'weight_class' => '~74.8kg', 'min_weight' => 68.0, 'max_weight' => 74.8, 'belt_level' => $belt];
                    $preset_categories[] = ['age_division' => $master_div, 'weight_class' => '~81.6kg', 'min_weight' => 74.8, 'max_weight' => 81.6, 'belt_level' => $belt];
                    $preset_categories[] = ['age_division' => $master_div, 'weight_class' => '+81.6kg', 'min_weight' => 81.6, 'max_weight' => 999, 'belt_level' => $belt];
                }
            }
        }
        
        // Add each preset category
        foreach ($preset_categories as $category) {
                    // Check if category already exists (including belt_level)
        $check_sql = "SELECT id FROM competition_categories WHERE competition_id = ? AND age_division = ? AND weight_class = ? AND belt_level = ?";
        $check_stmt = mysqli_prepare($link, $check_sql);
        mysqli_stmt_bind_param($check_stmt, "isss", $competition_id, $category['age_division'], $category['weight_class'], $category['belt_level']);
        mysqli_stmt_execute($check_stmt);
        $check_result = mysqli_stmt_get_result($check_stmt);
        
        if (mysqli_num_rows($check_result) == 0) {
            try {
                $insert_sql = "INSERT INTO competition_categories (competition_id, age_division, weight_class, min_weight, max_weight, belt_level) VALUES (?, ?, ?, ?, ?, ?)";
                $insert_stmt = mysqli_prepare($link, $insert_sql);
                mysqli_stmt_bind_param($insert_stmt, "issiis", $competition_id, $category['age_division'], $category['weight_class'], $category['min_weight'], $category['max_weight'], $category['belt_level']);
                
                if (mysqli_stmt_execute($insert_stmt)) {
                    $categories_added++;
                } else {
                    $errors[] = "Failed to add {$category['age_division']} - {$category['weight_class']} - {$category['belt_level']}: " . mysqli_error($link);
                }
                mysqli_stmt_close($insert_stmt);
            } catch (Exception $e) {
                $errors[] = "Failed to add {$category['age_division']} - {$category['weight_class']} - {$category['belt_level']}: " . $e->getMessage();
            }
        } else {
            // Category already exists, skip it
            $skipped_categories[] = "{$category['age_division']} - {$category['weight_class']} - {$category['belt_level']}";
        }
        mysqli_stmt_close($check_stmt);
        }
        
        // Set message based on results
        if ($categories_added > 0) {
            $message = "Successfully added {$categories_added} weight classes!";
            $message_type = "success";
            
            // Refresh categories data
            $categories_stmt = mysqli_prepare($link, $categories_sql);
            mysqli_stmt_bind_param($categories_stmt, "i", $competition_id);
            mysqli_stmt_execute($categories_stmt);
            $categories_result = mysqli_stmt_get_result($categories_stmt);
            $categories = [];
            while ($category = mysqli_fetch_assoc($categories_result)) {
                $categories[] = $category;
            }
            mysqli_stmt_close($categories_stmt);
        } else {
            $message = "No new categories were added. They may already exist.";
            $message_type = "info";
        }
        
        if (!empty($skipped_categories)) {
            $message .= " Skipped existing categories: " . implode(", ", $skipped_categories);
        }
        
        if (!empty($errors)) {
            $message .= " Some errors occurred: " . implode(", ", $errors);
            $message_type = "error";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Competition - <?php echo htmlspecialchars($competition['name']); ?></title>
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
            <div>
                <h1 class="text-3xl font-bold text-gray-900">Edit Competition</h1>
                <p class="text-gray-600 mt-2"><?php echo htmlspecialchars($competition['name']); ?></p>
            </div>
            <div class="flex space-x-3">
                <a href="view_competition_entries.php?id=<?php echo $competition_id; ?>" class="bg-blue-600 text-white px-4 py-2 rounded-md hover:bg-blue-700">View Entries</a>
                <a href="manage_competitions.php" class="bg-gray-600 text-white px-4 py-2 rounded-md hover:bg-gray-700">Back to Competitions</a>
            </div>
        </div>

        <!-- Message Display -->
        <?php if ($message): ?>
            <div class="mb-6 p-4 rounded-md <?php echo $message_type === 'success' ? 'bg-green-100 text-green-700 border border-green-200' : 'bg-red-100 text-red-700 border border-red-200'; ?>">
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>

        <!-- Edit Competition Form -->
        <div class="bg-white rounded-lg shadow-md p-6 mb-8">
            <h2 class="text-xl font-semibold text-gray-800 mb-4">Competition Details</h2>
            <form method="POST" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                <input type="hidden" name="action" value="update_competition">
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Competition Name *</label>
                    <input type="text" name="name" value="<?php echo htmlspecialchars($competition['name']); ?>" required class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Date *</label>
                    <input type="date" name="date" value="<?php echo $competition['date']; ?>" required class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Start Time *</label>
                    <input type="time" name="start_time" value="<?php echo isset($competition['start_time']) ? $competition['start_time'] : '09:00:00'; ?>" required class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Location *</label>
                    <input type="text" name="location" value="<?php echo htmlspecialchars($competition['location']); ?>" required class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                </div>
                
                <div class="md:col-span-2">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Description</label>
                    <textarea name="description" rows="3" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-blue-500 focus:border-blue-500"><?php echo htmlspecialchars($competition['description']); ?></textarea>
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Registration Deadline</label>
                    <input type="date" name="registration_deadline" value="<?php echo $competition['registration_deadline']; ?>" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                </div>
                

                
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Status</label>
                    <select name="status" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                        <option value="upcoming" <?php echo $competition['status'] === 'upcoming' ? 'selected' : ''; ?>>Upcoming</option>
                        <option value="active" <?php echo $competition['status'] === 'active' ? 'selected' : ''; ?>>Active</option>
                        <option value="completed" <?php echo $competition['status'] === 'completed' ? 'selected' : ''; ?>>Completed</option>
                        <option value="cancelled" <?php echo $competition['status'] === 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                    </select>
                </div>
                
                <div class="md:col-span-2">
                    <button type="submit" class="bg-blue-600 text-white px-6 py-2 rounded-md hover:bg-blue-700">Update Competition</button>
                </div>
            </form>
        </div>

        <!-- Tabs for Age Divisions & Weight Classes -->
        <div class="bg-white rounded-lg shadow-md mb-8">
            <div class="border-b border-gray-200">
                <nav class="-mb-px flex space-x-8" aria-label="Tabs">
                    <button onclick="showTab('categories')" id="tab-categories" class="tab-button border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300 whitespace-nowrap py-4 px-1 border-b-2 font-medium text-sm active">
                        Competition Categories
                    </button>
                    <button onclick="showTab('kids')" id="tab-kids" class="tab-button border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300 whitespace-nowrap py-4 px-1 border-b-2 font-medium text-sm">
                        Kids Divisions
                    </button>
                    <button onclick="showTab('adult')" id="tab-adult" class="tab-button border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300 whitespace-nowrap py-4 px-1 border-b-2 font-medium text-sm">
                        Adult Divisions
                    </button>
                </nav>
            </div>

            <!-- Tab Content -->
            <div class="p-6">
                <!-- Competition Categories Tab -->
                <div id="tab-content-categories" class="tab-content">
                    <div class="mb-6">
                        <h3 class="text-lg font-semibold text-gray-800">Age Divisions & Weight Classes</h3>
                        <p class="text-sm text-gray-600">Manage participant limits for each category</p>
                    </div>

                    <!-- Quick Add Preset Divisions -->
                    <div class="bg-blue-50 rounded-lg p-6 mb-6">
                        <h4 class="text-md font-semibold text-blue-800 mb-4">Quick Add Preset Divisions</h4>
                        <p class="text-sm text-blue-600 mb-4">Click any button below to automatically add all weight classes for that age division:</p>
                        
                        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                            <!-- Kids Division -->
                            <div class="bg-white p-4 rounded-lg border border-blue-200">
                                <h5 class="font-medium text-blue-900 mb-2">Kids Division</h5>
                                <p class="text-sm text-blue-700 mb-3">JUVENILE 16-17 (2008-2009)</p>
                                <form method="POST" class="space-y-2">
                                    <input type="hidden" name="action" value="add_preset_division">
                                    <input type="hidden" name="division_type" value="kids">
                                    <button type="submit" class="w-full bg-blue-600 text-white px-4 py-2 rounded-md hover:bg-blue-700 text-sm">Add All Kids Weight Classes</button>
                                </form>
                            </div>
                            
                            <!-- Adult Division -->
                            <div class="bg-white p-4 rounded-lg border border-blue-200">
                                <h5 class="font-medium text-blue-900 mb-2">Adult Division</h5>
                                <p class="text-sm text-blue-700 mb-3">ADULT 18 (1996-2007)</p>
                                <form method="POST" class="space-y-2">
                                    <input type="hidden" name="action" value="add_preset_division">
                                    <input type="hidden" name="division_type" value="adult">
                                    <button type="submit" class="w-full bg-green-600 text-white px-4 py-2 rounded-md hover:bg-green-700 text-sm">Add All Adult Weight Classes</button>
                                </form>
                            </div>
                            
                            <!-- Master Divisions -->
                            <div class="bg-white p-4 rounded-lg border border-blue-200">
                                <h5 class="font-medium text-blue-900 mb-2">Master Divisions</h5>
                                <p class="text-sm text-blue-700 mb-3">MASTER 30, 36, 41</p>
                                <form method="POST" class="space-y-2">
                                    <input type="hidden" name="action" value="add_preset_division">
                                    <input type="hidden" name="division_type" value="masters">
                                    <button type="submit" class="w-full bg-purple-600 text-white px-4 py-2 rounded-md hover:bg-purple-700 text-sm">Add All Master Weight Classes</button>
                                </form>
                            </div>
                        </div>
                    </div>

                    <!-- Manual Add Category Form -->
                    <div class="bg-gray-50 rounded-lg p-6 mb-6">
                        <h4 class="text-md font-semibold text-gray-800 mb-4">Add Custom Category (Manual)</h4>
                        <form method="POST" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
                            <input type="hidden" name="action" value="add_category">
                            
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Age Division *</label>
                                <select name="age_division" required class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                                    <option value="">Select Age Division</option>
                                    <option value="JUVENILE 16-17">JUVENILE 16-17</option>
                                    <option value="ADULT 18">ADULT 18</option>
                                    <option value="MASTER 30">MASTER 30</option>
                                    <option value="MASTER 36">MASTER 36</option>
                                    <option value="MASTER 41">MASTER 41</option>
                                </select>
                            </div>
                            
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Weight Class *</label>
                                <input type="text" name="weight_class" placeholder="e.g., ~54.4kg" required class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                            </div>
                            
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Min Weight (kg)</label>
                                <input type="number" name="min_weight" step="0.1" min="0" placeholder="0" class="w-full px-2 border border-gray-300 rounded-md focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                            </div>
                            
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Max Weight (kg)</label>
                                <input type="number" name="max_weight" step="0.1" min="0" placeholder="999" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                            </div>
                            
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Belt Level</label>
                                <select name="belt_level" required class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                                    <option value="">Select Belt Level</option>
                                    <option value="White">White</option>
                                    <option value="Blue">Blue</option>
                                    <option value="Purple">Purple</option>
                                    <option value="Brown">Brown</option>
                                    <option value="Black">Black</option>
                                </select>
                            </div>
                            
                            <div class="md:col-span-2 lg:col-span-5">
                                <button type="submit" class="bg-gray-600 text-white px-6 py-2 rounded-md hover:bg-gray-700">Add Custom Category</button>
                            </div>
                        </form>
                    </div>

                    <!-- Quick Reference for Weight Classes -->
                    <div class="bg-blue-50 rounded-lg p-4 mb-6">
                        <h4 class="text-md font-semibold text-blue-800 mb-3">Quick Reference - Common Weight Classes</h4>
                        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4 text-sm">
                            <div>
                                <h5 class="font-medium text-blue-700 mb-2">Kids (JUVENILE 16-17)</h5>
                                <ul class="text-blue-600 space-y-1">
                                    <li>Male: ~54.4kg, ~61.2kg, ~68.0kg, ~74.8kg, ~81.6kg, ~88.5kg, +88.5kg</li>
                                    <li>Female: ~47.6kg, ~52.2kg, ~59.0kg, ~65.8kg, ~72.6kg, +72.6kg</li>
                                </ul>
                            </div>
                            <div>
                                <h5 class="font-medium text-blue-700 mb-2">Adults (ADULT 18)</h5>
                                <ul class="text-blue-600 space-y-1">
                                    <li>Male: ~57.6kg, ~64.0kg, ~70.0kg, ~76.0kg, ~82.1kg, ~88.2kg, ~94.1kg, ~100.2kg, +100.2kg</li>
                                    <li>Female: ~48.5kg, ~54.4kg, ~61.2kg, ~68.0kg, ~74.8kg, ~81.6kg, +81.6kg</li>
                                </ul>
                            </div>
                            <div>
                                <h5 class="font-medium text-blue-700 mb-2">Masters (30, 36, 41)</h5>
                                <ul class="text-blue-600 space-y-1">
                                    <li>Same weight classes as ADULT 18</li>
                                    <li>Use 999 for max weight to indicate "and above"</li>
                                </ul>
                            </div>
                        </div>
                    </div>
                    
                    <?php if (empty($categories)): ?>
                        <div class="text-center py-8 text-gray-500">
                            <p>No categories found for this competition.</p>
                        </div>
                    <?php else: ?>
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-gray-200">
                                <thead class="bg-gray-50">
                                    <tr>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Age Division</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Weight Class</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Belt Level</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Weight Range</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Current</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                                    </tr>
                                </thead>
                                <tbody class="bg-white divide-y divide-gray-200">
                                    <?php foreach ($categories as $category): ?>
                                        <tr>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">
                                                <?php echo htmlspecialchars($category['age_division']); ?>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                                <?php echo htmlspecialchars($category['weight_class']); ?>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                                <?php echo htmlspecialchars($category['belt_level'] ?? 'N/A'); ?>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                                <?php 
                                                if ($category['min_weight'] == 0) {
                                                    echo "Up to " . $category['max_weight'] . " kg";
                                                } elseif ($category['max_weight'] >= 999) {
                                                    echo $category['min_weight'] . " kg+";
                                                } else {
                                                    echo $category['min_weight'] . " - " . $category['max_weight'] . " kg";
                                                }
                                                ?>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium 
                                                    <?php echo $category['current_participants'] > 0 ? 'bg-blue-100 text-blue-800' : 'bg-gray-100 text-gray-800'; ?>">
                                                    <?php echo $category['current_participants']; ?>
                                                </span>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                                <a href="view_competition_entries.php?id=<?php echo $competition_id; ?>" class="text-indigo-600 hover:text-indigo-900">View Entries</a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Kids Divisions Tab -->
                <div id="tab-content-kids" class="tab-content hidden">
                    <div class="space-y-6">
                        <!-- Age Divisions -->
                        <div>
                            <h3 class="text-lg font-semibold text-gray-800 mb-4">Age Divisions</h3>
                            <div class="bg-gray-50 rounded-lg p-4">
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                    <div class="bg-white p-4 rounded-lg border border-gray-200">
                                        <h4 class="font-medium text-gray-900 mb-2">JUVENILE 16-17</h4>
                                        <p class="text-sm text-gray-600">2008 ~ 2009</p>
                                        <p class="text-sm text-gray-600 mt-1">Belts: White, Blue, Purple</p>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Weight Classes - Male -->
                        <div>
                            <h3 class="text-lg font-semibold text-gray-800 mb-4">Weight Classes - Male</h3>
                            <div class="bg-gray-50 rounded-lg p-4">
                                <div class="overflow-x-auto">
                                    <table class="min-w-full bg-white border border-gray-200 rounded-lg">
                                        <thead class="bg-gray-100">
                                            <tr>
                                                <th class="px-4 py-2 text-left text-sm font-medium text-gray-700 border-b">Division</th>
                                                <th class="px-4 py-2 text-left text-sm font-medium text-gray-700 border-b">Weight Class 1</th>
                                                <th class="px-4 py-2 text-left text-sm font-medium text-gray-700 border-b">Weight Class 2</th>
                                                <th class="px-4 py-2 text-left text-sm font-medium text-gray-700 border-b">Weight Class 3</th>
                                                <th class="px-4 py-2 text-left text-sm font-medium text-gray-700 border-b">Weight Class 4</th>
                                                <th class="px-4 py-2 text-left text-sm font-medium text-gray-700 border-b">Weight Class 5</th>
                                                <th class="px-4 py-2 text-left text-sm font-medium text-gray-700 border-b">Weight Class 6</th>
                                                <th class="px-4 py-2 text-left text-sm font-medium text-gray-700 border-b">Weight Class 7</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <tr>
                                                <td class="px-4 py-2 text-sm font-medium text-gray-900 border-b">JUVENILE 16-17</td>
                                                <td class="px-4 py-2 text-sm text-gray-700 border-b">~54.4kg</td>
                                                <td class="px-4 py-2 text-sm text-gray-700 border-b">~61.2kg</td>
                                                <td class="px-4 py-2 text-sm text-gray-700 border-b">~68.0kg</td>
                                                <td class="px-4 py-2 text-sm text-gray-700 border-b">~74.8kg</td>
                                                <td class="px-4 py-2 text-sm text-gray-700 border-b">~81.6kg</td>
                                                <td class="px-4 py-2 text-sm text-gray-700 border-b">~88.5kg</td>
                                                <td class="px-4 py-2 text-sm text-gray-700 border-b">+88.5kg</td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>

                        <!-- Weight Classes - Female -->
                        <div>
                            <h3 class="text-lg font-semibold text-gray-800 mb-4">Weight Classes - Female</h3>
                            <div class="bg-gray-50 rounded-lg p-4">
                                <div class="overflow-x-auto">
                                    <table class="min-w-full bg-white border border-gray-200 rounded-lg">
                                        <thead class="bg-gray-100">
                                            <tr>
                                                <th class="px-4 py-2 text-left text-sm font-medium text-gray-700 border-b">Division</th>
                                                <th class="px-4 py-2 text-left text-sm font-medium text-gray-700 border-b">Weight Class 1</th>
                                                <th class="px-4 py-2 text-left text-sm font-medium text-gray-700 border-b">Weight Class 2</th>
                                                <th class="px-4 py-2 text-left text-sm font-medium text-gray-700 border-b">Weight Class 3</th>
                                                <th class="px-4 py-2 text-left text-sm font-medium text-gray-700 border-b">Weight Class 4</th>
                                                <th class="px-4 py-2 text-left text-sm font-medium text-gray-700 border-b">Weight Class 5</th>
                                                <th class="px-4 py-2 text-left text-sm font-medium text-gray-700 border-b">Weight Class 6</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <tr>
                                                <td class="px-4 py-2 text-sm font-medium text-gray-900 border-b">JUVENILE 16-17</td>
                                                <td class="px-4 py-2 text-sm text-gray-700 border-b">~47.6kg</td>
                                                <td class="px-4 py-2 text-sm text-gray-700 border-b">~52.2kg</td>
                                                <td class="px-4 py-2 text-sm text-gray-700 border-b">~59.0kg</td>
                                                <td class="px-4 py-2 text-sm text-gray-700 border-b">~65.8kg</td>
                                                <td class="px-4 py-2 text-sm text-gray-700 border-b">~72.6kg</td>
                                                <td class="px-4 py-2 text-sm text-gray-700 border-b">+72.6kg</td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Adult Divisions Tab -->
                <div id="tab-content-adult" class="tab-content hidden">
                    <div class="space-y-6">
                        <!-- Age Divisions -->
                        <div>
                            <h3 class="text-lg font-semibold text-gray-800 mb-4">Age Divisions</h3>
                            <div class="bg-gray-50 rounded-lg p-4">
                                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                                    <div class="bg-white p-4 rounded-lg border border-gray-200">
                                        <h4 class="font-medium text-gray-900 mb-2">ADULT 18</h4>
                                        <p class="text-sm text-gray-600">1996 ~ 2007</p>
                                        <p class="text-sm text-gray-600 mt-1">Belts: White, Blue, Purple, Brown, Black</p>
                                    </div>
                                    <div class="bg-white p-4 rounded-lg border border-gray-200">
                                        <h4 class="font-medium text-gray-900 mb-2">MASTER 30</h4>
                                        <p class="text-sm text-gray-600">1990 ~ 1995</p>
                                        <p class="text-sm text-gray-600 mt-1">Belts: White, Blue, Purple, Brown, Black</p>
                                    </div>
                                    <div class="bg-white p-4 rounded-lg border border-gray-200">
                                        <h4 class="font-medium text-gray-900 mb-2">MASTER 36</h4>
                                        <p class="text-sm text-gray-600">1985 ~ 1989</p>
                                        <p class="text-sm text-gray-600 mt-1">Belts: White, Blue, Purple, Brown, Black</p>
                                    </div>
                                    <div class="bg-white p-4 rounded-lg border border-gray-200">
                                        <h4 class="font-medium text-gray-900 mb-2">MASTER 41</h4>
                                        <p class="text-sm text-gray-600">1980 ~ 1984</p>
                                        <p class="text-sm text-gray-600 mt-1">Belts: White, Blue, Purple, Brown, Black</p>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Weight Classes - Male -->
                        <div>
                            <h3 class="text-lg font-semibold text-gray-800 mb-4">Weight Classes - Male</h3>
                            <div class="bg-gray-50 rounded-lg p-4">
                                <div class="overflow-x-auto">
                                    <table class="min-w-full bg-white border border-gray-200 rounded-lg">
                                        <thead class="bg-gray-100">
                                            <tr>
                                                <th class="px-4 py-2 text-left text-sm font-medium text-gray-700 border-b">Division</th>
                                                <th class="px-4 py-2 text-left text-sm font-medium text-gray-700 border-b">Weight Class 1</th>
                                                <th class="px-4 py-2 text-left text-sm font-medium text-gray-700 border-b">Weight Class 2</th>
                                                <th class="px-4 py-2 text-left text-sm font-medium text-gray-700 border-b">Weight Class 3</th>
                                                <th class="px-4 py-2 text-left text-sm font-medium text-gray-700 border-b">Weight Class 4</th>
                                                <th class="px-4 py-2 text-left text-sm font-medium text-gray-700 border-b">Weight Class 5</th>
                                                <th class="px-4 py-2 text-left text-sm font-medium text-gray-700 border-b">Weight Class 6</th>
                                                <th class="px-4 py-2 text-left text-sm font-medium text-gray-700 border-b">Weight Class 7</th>
                                                <th class="px-4 py-2 text-left text-sm font-medium text-gray-700 border-b">Weight Class 8</th>
                                                <th class="px-4 py-2 text-left text-sm font-medium text-gray-700 border-b">Weight Class 9</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <tr>
                                                <td class="px-4 py-2 text-sm font-medium text-gray-900 border-b">ADULT 18</td>
                                                <td class="px-4 py-2 text-sm text-gray-700 border-b">~57.6kg</td>
                                                <td class="px-4 py-2 text-sm text-gray-700 border-b">~64.0kg</td>
                                                <td class="px-4 py-2 text-sm text-gray-700 border-b">~70.0kg</td>
                                                <td class="px-4 py-2 text-sm text-gray-700 border-b">~76.0kg</td>
                                                <td class="px-4 py-2 text-sm text-gray-700 border-b">~82.1kg</td>
                                                <td class="px-4 py-2 text-sm text-gray-700 border-b">~88.2kg</td>
                                                <td class="px-4 py-2 text-sm text-gray-700 border-b">~94.1kg</td>
                                                <td class="px-4 py-2 text-sm text-gray-700 border-b">~100.2kg</td>
                                                <td class="px-4 py-2 text-sm text-gray-700 border-b">+100.2kg</td>
                                            </tr>
                                            <tr>
                                                <td class="px-4 py-2 text-sm font-medium text-gray-900 border-b">MASTER 30</td>
                                                <td class="px-4 py-2 text-sm text-gray-700 border-b">~57.6kg</td>
                                                <td class="px-4 py-2 text-sm text-gray-700 border-b">~64.0kg</td>
                                                <td class="px-4 py-2 text-sm text-gray-700 border-b">~70.0kg</td>
                                                <td class="px-4 py-2 text-sm text-gray-700 border-b">~76.0kg</td>
                                                <td class="px-4 py-2 text-sm text-gray-700 border-b">~82.1kg</td>
                                                <td class="px-4 py-2 text-sm text-gray-700 border-b">~88.2kg</td>
                                                <td class="px-4 py-2 text-sm text-gray-700 border-b">~94.1kg</td>
                                                <td class="px-4 py-2 text-sm text-gray-700 border-b">~100.2kg</td>
                                                <td class="px-4 py-2 text-sm text-gray-700 border-b">+100.2kg</td>
                                            </tr>
                                            <tr>
                                                <td class="px-4 py-2 text-sm font-medium text-gray-900 border-b">MASTER 36</td>
                                                <td class="px-4 py-2 text-sm text-gray-700 border-b">~57.6kg</td>
                                                <td class="px-4 py-2 text-sm text-gray-700 border-b">~64.0kg</td>
                                                <td class="px-4 py-2 text-sm text-gray-700 border-b">~70.0kg</td>
                                                <td class="px-4 py-2 text-sm text-gray-700 border-b">~76.0kg</td>
                                                <td class="px-4 py-2 text-sm text-gray-700 border-b">~82.1kg</td>
                                                <td class="px-4 py-2 text-sm text-gray-700 border-b">~88.2kg</td>
                                                <td class="px-4 py-2 text-sm text-gray-700 border-b">~94.1kg</td>
                                                <td class="px-4 py-2 text-sm text-gray-700 border-b">~100.2kg</td>
                                                <td class="px-4 py-2 text-sm text-gray-700 border-b">+100.2kg</td>
                                            </tr>
                                            <tr>
                                                <td class="px-4 py-2 text-sm font-medium text-gray-900 border-b">MASTER 41</td>
                                                <td class="px-4 py-2 text-sm text-gray-700 border-b">~57.6kg</td>
                                                <td class="px-4 py-2 text-sm text-gray-700 border-b">~64.0kg</td>
                                                <td class="px-4 py-2 text-sm text-gray-700 border-b">~70.0kg</td>
                                                <td class="px-4 py-2 text-sm text-gray-700 border-b">~76.0kg</td>
                                                <td class="px-4 py-2 text-sm text-gray-700 border-b">~82.1kg</td>
                                                <td class="px-4 py-2 text-sm text-gray-700 border-b">~88.2kg</td>
                                                <td class="px-4 py-2 text-sm text-gray-700 border-b">~94.1kg</td>
                                                <td class="px-4 py-2 text-sm text-gray-700 border-b">~100.2kg</td>
                                                <td class="px-4 py-2 text-sm text-gray-700 border-b">+100.2kg</td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>

                        <!-- Weight Classes - Female -->
                        <div>
                            <h3 class="text-lg font-semibold text-gray-800 mb-4">Weight Classes - Female</h3>
                            <div class="bg-gray-50 rounded-lg p-4">
                                <div class="overflow-x-auto">
                                    <table class="min-w-full bg-white border border-gray-200 rounded-lg">
                                        <thead class="bg-gray-100">
                                            <tr>
                                                <th class="px-4 py-2 text-left text-sm font-medium text-gray-700 border-b">Division</th>
                                                <th class="px-4 py-2 text-left text-sm font-medium text-gray-700 border-b">Weight Class 1</th>
                                                <th class="px-4 py-2 text-left text-sm font-medium text-gray-700 border-b">Weight Class 2</th>
                                                <th class="px-4 py-2 text-left text-sm font-medium text-gray-700 border-b">Weight Class 3</th>
                                                <th class="px-4 py-2 text-left text-sm font-medium text-gray-700 border-b">Weight Class 4</th>
                                                <th class="px-4 py-2 text-left text-sm font-medium text-gray-700 border-b">Weight Class 5</th>
                                                <th class="px-4 py-2 text-left text-sm font-medium text-gray-700 border-b">Weight Class 6</th>
                                                <th class="px-4 py-2 text-left text-sm font-medium text-gray-700 border-b">Weight Class 7</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <tr>
                                                <td class="px-4 py-2 text-sm font-medium text-gray-900 border-b">ADULT 18</td>
                                                <td class="px-4 py-2 text-sm text-gray-700 border-b">~48.5kg</td>
                                                <td class="px-4 py-2 text-sm text-gray-700 border-b">~54.4kg</td>
                                                <td class="px-4 py-2 text-sm text-gray-700 border-b">~61.2kg</td>
                                                <td class="px-4 py-2 text-sm text-gray-700 border-b">~68.0kg</td>
                                                <td class="px-4 py-2 text-sm text-gray-700 border-b">~74.8kg</td>
                                                <td class="px-4 py-2 text-sm text-gray-700 border-b">~81.6kg</td>
                                                <td class="px-4 py-2 text-sm text-gray-700 border-b">+81.6kg</td>
                                            </tr>
                                            <tr>
                                                <td class="px-4 py-2 text-sm font-medium text-gray-900 border-b">MASTER 30</td>
                                                <td class="px-4 py-2 text-sm text-gray-700 border-b">~48.5kg</td>
                                                <td class="px-4 py-2 text-sm text-gray-700 border-b">~54.4kg</td>
                                                <td class="px-4 py-2 text-sm text-gray-700 border-b">~61.2kg</td>
                                                <td class="px-4 py-2 text-sm text-gray-700 border-b">~68.0kg</td>
                                                <td class="px-4 py-2 text-sm text-gray-700 border-b">~74.8kg</td>
                                                <td class="px-4 py-2 text-sm text-gray-700 border-b">~81.6kg</td>
                                                <td class="px-4 py-2 text-sm text-gray-700 border-b">+81.6kg</td>
                                            </tr>
                                            <tr>
                                                <td class="px-4 py-2 text-sm font-medium text-gray-900 border-b">MASTER 36</td>
                                                <td class="px-4 py-2 text-sm text-gray-700 border-b">~48.5kg</td>
                                                <td class="px-4 py-2 text-sm text-gray-700 border-b">~54.4kg</td>
                                                <td class="px-4 py-2 text-sm text-gray-700 border-b">~61.2kg</td>
                                                <td class="px-4 py-2 text-sm text-gray-700 border-b">~68.0kg</td>
                                                <td class="px-4 py-2 text-sm text-gray-700 border-b">~74.8kg</td>
                                                <td class="px-4 py-2 text-sm text-gray-700 border-b">~81.6kg</td>
                                                <td class="px-4 py-2 text-sm text-gray-700 border-b">+81.6kg</td>
                                            </tr>
                                            <tr>
                                                <td class="px-4 py-2 text-sm font-medium text-gray-900 border-b">MASTER 41</td>
                                                <td class="px-4 py-2 text-sm text-gray-700 border-b">~48.5kg</td>
                                                <td class="px-4 py-2 text-sm text-gray-700 border-b">~54.4kg</td>
                                                <td class="px-4 py-2 text-sm text-gray-700 border-b">~61.2kg</td>
                                                <td class="px-4 py-2 text-sm text-gray-700 border-b">~68.0kg</td>
                                                <td class="px-4 py-2 text-sm text-gray-700 border-b">~74.8kg</td>
                                                <td class="px-4 py-2 text-sm text-gray-700 border-b">~81.6kg</td>
                                                <td class="px-4 py-2 text-sm text-gray-700 border-b">+81.6kg</td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Tab functionality
        function showTab(tabName) {
            // Hide all tab contents
            const tabContents = document.querySelectorAll('.tab-content');
            tabContents.forEach(content => {
                content.classList.add('hidden');
            });
            
            // Remove active class from all tab buttons
            const tabButtons = document.querySelectorAll('.tab-button');
            tabButtons.forEach(button => {
                button.classList.remove('active', 'border-blue-500', 'text-blue-600');
                button.classList.add('border-transparent', 'text-gray-500');
            });
            
            // Show selected tab content
            const selectedTabContent = document.getElementById(`tab-content-${tabName}`);
            if (selectedTabContent) {
                selectedTabContent.classList.remove('hidden');
            }
            
            // Activate selected tab button
            const selectedTabButton = document.getElementById(`tab-${tabName}`);
            if (selectedTabButton) {
                selectedTabButton.classList.remove('border-transparent', 'text-gray-500');
                selectedTabButton.classList.add('active', 'border-blue-500', 'text-blue-600');
            }
        }

        // Initialize with first tab active
        document.addEventListener('DOMContentLoaded', function() {
            showTab('categories');
        });
    </script>
</body>
</html>

<?php mysqli_close($link); ?>
