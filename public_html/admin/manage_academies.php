<?php
// Admin Academy Management Page
require_once "../db_config.php";
require_once "admin_auth.php";

// Handle logo upload
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'upload_logo') {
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
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Academies - Admin Dashboard</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="icon" href="/favicon.png" type="image/png">
</head>
<body class="bg-gray-50">
    <div class="min-h-screen">
        <!-- Header -->
        <nav class="bg-white shadow-md">
            <div class="container mx-auto px-6 py-4 flex justify-between items-center">
                <span class="font-bold text-xl text-gray-800">Manage Academies</span>
                <div class="flex items-center space-x-4">
                    <a href="admin_dashboard.php" class="bg-gray-600 text-white font-bold py-2 px-4 rounded-lg hover:bg-gray-700 transition">Back to Dashboard</a>
                    <a href="../logout.php" class="bg-red-600 text-white font-bold py-2 px-4 rounded-lg hover:bg-red-700 transition">Logout</a>
                </div>
            </div>
        </nav>

        <!-- Page Content -->
        <div class="container mx-auto px-6 py-8">
            <div class="max-w-6xl mx-auto">
                <h1 class="text-3xl font-bold text-gray-800 mb-8">Academy Management</h1>

                <!-- Messages -->
                <?php if (isset($success_message)): ?>
                    <div class="mb-6 p-4 bg-green-100 border border-green-400 text-green-700 rounded-lg">
                        <?php echo htmlspecialchars($success_message); ?>
                    </div>
                <?php endif; ?>

                <?php if (isset($error_message)): ?>
                    <div class="mb-6 p-4 bg-red-100 border border-red-400 text-red-700 rounded-lg">
                        <?php echo htmlspecialchars($error_message); ?>
                    </div>
                <?php endif; ?>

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
                                        <span class="text-gray-500 text-sm">No Logo</span>
                                    </div>
                                <?php endif; ?>
                            </div>
                            
                            <h3 class="text-lg font-semibold text-gray-800 text-center mb-4">
                                <?php echo htmlspecialchars($academy['name']); ?>
                            </h3>
                            
                            <form action="" method="POST" enctype="multipart/form-data" class="space-y-4">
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
                                    Upload Logo
                                </button>
                            </form>
                            
                            <div class="mt-4 text-center">
                                <span class="text-sm text-gray-500">
                                    Status: <?php echo $academy['is_active'] ? 'Active' : 'Inactive'; ?>
                                </span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <!-- Instructions -->
                <div class="mt-12 bg-blue-50 border border-blue-200 rounded-lg p-6">
                    <h2 class="text-xl font-semibold text-blue-800 mb-4">Logo Upload Guidelines</h2>
                    <ul class="text-blue-700 space-y-2">
                        <li>• Supported formats: JPEG, PNG, GIF</li>
                        <li>• Maximum file size: 5MB</li>
                        <li>• Recommended dimensions: 200x200 pixels or larger</li>
                        <li>• Logos will be automatically resized and optimized</li>
                        <li>• Upload a new logo to replace the existing one</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
