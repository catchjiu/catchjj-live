<?php
// Enhanced Academy Management Page for Coach Organization
require_once "../db_config.php";
require_once "../admin/admin_auth.php";

// Require admin access
requireAdminAccess(['admin']);

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$error_message = '';
$success_message = '';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        $action = $_POST['action'];
        
        if ($action === 'add_academy') {
            $academy_name = trim($_POST['academy_name'] ?? '');
            $academy_description = trim($_POST['academy_description'] ?? '');
            
            if (empty($academy_name)) {
                $error_message = 'Academy name is required.';
            } else {
                try {
                    // Check if academy already exists
                    $stmt = $link->prepare("SELECT id FROM academies WHERE name = ?");
                    $stmt->bind_param("s", $academy_name);
                    $stmt->execute();
                    
                    if ($stmt->get_result()->num_rows > 0) {
                        $error_message = 'Academy with this name already exists.';
                    } else {
                        // Check if description column exists
                        $check_desc = mysqli_query($link, "SHOW COLUMNS FROM academies LIKE 'description'");
                        $has_description = mysqli_num_rows($check_desc) > 0;
                        
                        if ($has_description) {
                            // Add new academy with description
                            $insert_sql = "INSERT INTO academies (name, description, is_active) VALUES (?, ?, TRUE)";
                            $stmt = $link->prepare($insert_sql);
                            $stmt->bind_param("ss", $academy_name, $academy_description);
                        } else {
                            // Add new academy without description (fallback)
                            $insert_sql = "INSERT INTO academies (name, is_active) VALUES (?, TRUE)";
                            $stmt = $link->prepare($insert_sql);
                            $stmt->bind_param("s", $academy_name);
                        }
                        
                        if ($stmt->execute()) {
                            $success_message = "Academy '$academy_name' added successfully!";
                            // Clear form data
                            $_POST = array();
                        } else {
                            $error_message = "Error adding academy: " . $stmt->error;
                        }
                    }
                } catch (Exception $e) {
                    $error_message = "Database error: " . $e->getMessage();
                }
            }
        } elseif ($action === 'upload_logo') {
            $academy_name = $_POST['academy_name'];
            
            if (isset($_FILES['logo']) && $_FILES['logo']['error'] === UPLOAD_ERR_OK) {
                $file = $_FILES['logo'];
                $allowed_types = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif'];
                $max_size = 5 * 1024 * 1024; // 5MB

                if (!in_array($file['type'], $allowed_types)) {
                    $error_message = "Only JPEG, PNG, and GIF images are allowed.";
                } elseif ($file['size'] > $max_size) {
                    $error_message = "File size must be less than 5MB.";
                } else {
                    $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
                    $filename = strtolower(str_replace(' ', '_', $academy_name)) . '_logo.' . $extension;
                    $upload_path = '../uploads/academy_logos/' . $filename;

                    if (!is_dir('../uploads/academy_logos/')) {
                        mkdir('../uploads/academy_logos/', 0777, true);
                    }

                    if (move_uploaded_file($file['tmp_name'], $upload_path)) {
                        // Update database with logo URL
                        $update_sql = "UPDATE academies SET logo_url = ? WHERE name = ?";
                        if ($stmt = mysqli_prepare($link, $update_sql)) {
                            mysqli_stmt_bind_param($stmt, "ss", $upload_path, $academy_name);
                            if (mysqli_stmt_execute($stmt)) {
                                $success_message = "Logo uploaded successfully for " . $academy_name;
                            } else {
                                $error_message = "Database error occurred.";
                            }
                            mysqli_stmt_close($stmt);
                        }
                    } else {
                        $error_message = "Failed to upload file.";
                    }
                }
            } else {
                $error_message = "No file uploaded or upload error occurred.";
            }
        } elseif ($action === 'toggle_status') {
            $academy_id = $_POST['academy_id'];
            $new_status = $_POST['new_status'];
            
            try {
                $update_sql = "UPDATE academies SET is_active = ? WHERE id = ?";
                $stmt = $link->prepare($update_sql);
                $stmt->bind_param("ii", $new_status, $academy_id);
                
                if ($stmt->execute()) {
                    $status_text = $new_status ? 'activated' : 'deactivated';
                    $success_message = "Academy status updated successfully!";
                } else {
                    $error_message = "Error updating academy status.";
                }
            } catch (Exception $e) {
                $error_message = "Database error: " . $e->getMessage();
            }
        } elseif ($action === 'delete_academy') {
            $academy_id = $_POST['academy_id'];
            $academy_name = $_POST['academy_name'];
            
            try {
                // Check if academy is being used by any users
                $check_sql = "SELECT COUNT(*) as count FROM users WHERE academy_id = ?";
                $stmt = $link->prepare($check_sql);
                $stmt->bind_param("i", $academy_id);
                $stmt->execute();
                $result = $stmt->get_result();
                $user_count = $result->fetch_assoc()['count'];
                
                if ($user_count > 0) {
                    $error_message = "Cannot delete academy '$academy_name' - it has $user_count associated users. Deactivate it instead.";
                } else {
                    $delete_sql = "DELETE FROM academies WHERE id = ?";
                    $stmt = $link->prepare($delete_sql);
                    $stmt->bind_param("i", $academy_id);
                    
                    if ($stmt->execute()) {
                        $success_message = "Academy '$academy_name' deleted successfully!";
                    } else {
                        $error_message = "Error deleting academy.";
                    }
                }
            } catch (Exception $e) {
                $error_message = "Database error: " . $e->getMessage();
            }
        }
    }
}

// Fetch all academies
$academies = [];
$sql = "SELECT * FROM academies ORDER BY name";
$result = mysqli_query($link, $sql);
if ($result) {
    while ($row = mysqli_fetch_assoc($result)) {
        $academies[] = $row;
    }
}

// Get academy statistics
$total_academies = count($academies);
$active_academies = count(array_filter($academies, function($a) { return $a['is_active']; }));
$academies_with_logos = count(array_filter($academies, function($a) { return !empty($a['logo_url']); }));
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Academies - Coach Organization</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="icon" href="/favicon.png" type="image/png">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<body class="bg-gray-50">
    <div class="min-h-screen">
        <!-- Header -->
        <nav class="bg-white shadow-md">
            <div class="container mx-auto px-6 py-4 flex justify-between items-center">
                <span class="font-bold text-xl text-gray-800">
                    <i class="fas fa-university me-2"></i>Academy Management
                </span>
                <div class="flex items-center space-x-4">
                    <a href="index.php" class="bg-blue-600 text-white font-bold py-2 px-4 rounded-lg hover:bg-blue-700 transition">
                        <i class="fas fa-arrow-left me-2"></i>Back to Dashboard
                    </a>
                    <a href="../admin/admin_dashboard.php" class="bg-gray-600 text-white font-bold py-2 px-4 rounded-lg hover:bg-gray-700 transition">
                        <i class="fas fa-tachometer-alt me-2"></i>Admin Dashboard
                    </a>
                    <a href="../logout.php" class="bg-red-600 text-white font-bold py-2 px-4 rounded-lg hover:bg-red-700 transition">
                        <i class="fas fa-sign-out-alt me-2"></i>Logout
                    </a>
                </div>
            </div>
        </nav>

        <!-- Page Content -->
        <div class="container mx-auto px-6 py-8">
            <div class="max-w-7xl mx-auto">
                <h1 class="text-3xl font-bold text-gray-800 mb-8">
                    <i class="fas fa-university me-3"></i>Academy Management System
                </h1>

                <!-- Messages -->
                <?php if (isset($success_message)): ?>
                    <div class="mb-6 p-4 bg-green-100 border border-green-400 text-green-700 rounded-lg">
                        <i class="fas fa-check-circle me-2"></i><?php echo htmlspecialchars($success_message); ?>
                    </div>
                <?php endif; ?>

                <?php if (isset($error_message)): ?>
                    <div class="mb-6 p-4 bg-red-100 border border-red-400 text-red-700 rounded-lg">
                        <i class="fas fa-exclamation-circle me-2"></i><?php echo htmlspecialchars($error_message); ?>
                    </div>
                <?php endif; ?>

                <!-- Statistics Cards -->
                <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
                    <div class="bg-white rounded-lg shadow-md p-6 text-center">
                        <div class="text-3xl font-bold text-blue-600 mb-2"><?php echo $total_academies; ?></div>
                        <div class="text-gray-600">Total Academies</div>
                    </div>
                    <div class="bg-white rounded-lg shadow-md p-6 text-center">
                        <div class="text-3xl font-bold text-green-600 mb-2"><?php echo $active_academies; ?></div>
                        <div class="text-gray-600">Active Academies</div>
                    </div>
                    <div class="bg-white rounded-lg shadow-md p-6 text-center">
                        <div class="text-3xl font-bold text-purple-600 mb-2"><?php echo $academies_with_logos; ?></div>
                        <div class="text-gray-600">With Logos</div>
                    </div>
                </div>

                <!-- Add New Academy Form -->
                <div class="bg-white rounded-lg shadow-md p-6 mb-8">
                    <h2 class="text-xl font-semibold text-gray-800 mb-4">
                        <i class="fas fa-plus-circle me-2 text-green-600"></i>Add New Academy
                    </h2>
                    <form action="" method="POST" class="space-y-4">
                        <input type="hidden" name="action" value="add_academy">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label for="academy_name" class="block text-sm font-medium text-gray-700 mb-2">
                                    Academy Name *
                                </label>
                                <input type="text" 
                                       id="academy_name" 
                                       name="academy_name" 
                                       value="<?php echo htmlspecialchars($_POST['academy_name'] ?? ''); ?>"
                                       class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"
                                       required>
                            </div>
                            <div>
                                <label for="academy_description" class="block text-sm font-medium text-gray-700 mb-2">
                                    Description (Optional)
                                </label>
                                <input type="text" 
                                       id="academy_description" 
                                       name="academy_description" 
                                       value="<?php echo htmlspecialchars($_POST['academy_description'] ?? ''); ?>"
                                       class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"
                                       placeholder="Brief description of the academy">
                            </div>
                        </div>
                        <button type="submit" class="bg-green-600 text-white font-bold py-2 px-6 rounded-lg hover:bg-green-700 transition">
                            <i class="fas fa-plus me-2"></i>Add Academy
                        </button>
                    </form>
                </div>

                <!-- Academy Grid -->
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                    <?php foreach ($academies as $academy): ?>
                        <div class="bg-white rounded-lg shadow-md p-6">
                            <div class="text-center mb-4">
                                <?php if ($academy['logo_url']): ?>
                                    <img src="<?php echo htmlspecialchars($academy['logo_url']); ?>" 
                                         alt="<?php echo htmlspecialchars($academy['name']); ?> Logo" 
                                         class="w-24 h-24 mx-auto object-contain rounded-lg border border-gray-200">
                                <?php else: ?>
                                    <div class="w-24 h-24 mx-auto bg-gray-200 rounded-lg border border-gray-300 flex items-center justify-center">
                                        <i class="fas fa-university text-gray-400 text-2xl"></i>
                                    </div>
                                <?php endif; ?>
                            </div>
                            
                            <h3 class="text-lg font-semibold text-gray-800 text-center mb-2">
                                <?php echo htmlspecialchars($academy['name']); ?>
                            </h3>
                            
                            <?php if (isset($academy['description']) && !empty($academy['description'])): ?>
                                <p class="text-sm text-gray-600 text-center mb-4">
                                    <?php echo htmlspecialchars($academy['description']); ?>
                                </p>
                            <?php endif; ?>
                            
                            <!-- Status Toggle -->
                            <div class="flex justify-center mb-4">
                                <form action="" method="POST" class="inline">
                                    <input type="hidden" name="action" value="toggle_status">
                                    <input type="hidden" name="academy_id" value="<?php echo $academy['id']; ?>">
                                    <input type="hidden" name="new_status" value="<?php echo $academy['is_active'] ? '0' : '1'; ?>">
                                    <button type="submit" 
                                            class="px-3 py-1 rounded-full text-xs font-medium <?php echo $academy['is_active'] ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800'; ?> hover:opacity-80 transition">
                                        <?php echo $academy['is_active'] ? 'Active' : 'Inactive'; ?>
                                    </button>
                                </form>
                            </div>
                            
                            <!-- Logo Upload Form -->
                            <form action="" method="POST" enctype="multipart/form-data" class="space-y-3 mb-4">
                                <input type="hidden" name="action" value="upload_logo">
                                <input type="hidden" name="academy_name" value="<?php echo htmlspecialchars($academy['name']); ?>">
                                
                                <div>
                                    <label for="logo_<?php echo $academy['id']; ?>" class="block text-sm font-medium text-gray-700 mb-2">
                                        Upload Logo
                                    </label>
                                    <input type="file" 
                                           id="logo_<?php echo $academy['id']; ?>" 
                                           name="logo" 
                                           accept="image/*" 
                                           class="block w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-sm file:font-semibold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100">
                                </div>
                                
                                <button type="submit" class="w-full bg-blue-600 text-white font-bold py-2 px-4 rounded-lg hover:bg-blue-700 transition">
                                    <i class="fas fa-upload me-2"></i>Upload Logo
                                </button>
                            </form>
                            
                            <!-- Delete Academy (if no users) -->
                            <div class="text-center">
                                <form action="" method="POST" class="inline" onsubmit="return confirm('Are you sure you want to delete this academy? This action cannot be undone.')">
                                    <input type="hidden" name="action" value="delete_academy">
                                    <input type="hidden" name="academy_id" value="<?php echo $academy['id']; ?>">
                                    <input type="hidden" name="academy_name" value="<?php echo htmlspecialchars($academy['name']); ?>">
                                    <button type="submit" class="text-red-600 hover:text-red-800 text-sm font-medium">
                                        <i class="fas fa-trash me-1"></i>Delete Academy
                                    </button>
                                </form>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <!-- Instructions -->
                <div class="mt-12 bg-blue-50 border border-blue-200 rounded-lg p-6">
                    <h2 class="text-xl font-semibold text-blue-800 mb-4">
                        <i class="fas fa-info-circle me-2"></i>Academy Management Guidelines
                    </h2>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <h3 class="font-semibold text-blue-700 mb-2">Adding Academies</h3>
                            <ul class="text-blue-700 space-y-1 text-sm">
                                <li>• Provide a unique academy name</li>
                                <li>• Optional description for internal reference</li>
                                <li>• Academies are automatically set to active</li>
                            </ul>
                        </div>
                        <div>
                            <h3 class="font-semibold text-blue-700 mb-2">Logo Requirements</h3>
                            <ul class="text-blue-700 space-y-1 text-sm">
                                <li>• Supported formats: JPEG, PNG, GIF</li>
                                <li>• Maximum file size: 5MB</li>
                                <li>• Recommended dimensions: 200x200 pixels or larger</li>
                                <li>• Upload a new logo to replace existing ones</li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
