<?php
// Competitor Settings Page
require_once "session_middleware.php";
require_once "../db_config.php";
require_once "language.php";

// Debug: Check database connection
if (!isset($link) || !$link) {
    error_log("Database connection not available in competitor_settings.php");
    die("Database connection error. Please check the configuration.");
}

requireCompetitionAccess();
$user_id = getCurrentCompetitorId();

// AJAX Handler
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_POST['action'])) {
    header('Content-Type: application/json');
    
    try {
        if (!hasCompetitionAccess()) {
            echo json_encode(['success' => false, 'message' => translate('authentication_required')]);
            exit;
        }
        
        $action = $_POST['action'];

        switch ($action) {
            case 'update_profile':
                $first_name = trim($_POST['first_name'] ?? '');
                $last_name = trim($_POST['last_name'] ?? '');
                $gender = trim($_POST['gender'] ?? '');
                $dob = $_POST['dob'] ?? '';
                $belt_color = trim($_POST['belt_color'] ?? '');
                $academy_id = trim($_POST['academy_id'] ?? '');

                if (empty($first_name) || empty($last_name)) {
                    echo json_encode(['success' => false, 'message' => translate('first_last_name_required')]);
                    exit;
                }

                if (empty($gender)) {
                    echo json_encode(['success' => false, 'message' => 'Please select your gender.']);
                    exit;
                }

                $update_sql = "UPDATE users SET first_name = ?, last_name = ?, gender = ?, dob = ?, belt_color = ?, academy_id = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?";
                if ($stmt_update = mysqli_prepare($link, $update_sql)) {
                    mysqli_stmt_bind_param($stmt_update, "ssssssi", $first_name, $last_name, $gender, $dob, $belt_color, $academy_id, $user_id);
                    
                    if (mysqli_stmt_execute($stmt_update)) {
                        $_SESSION['first_name'] = $first_name;
                        $_SESSION['last_name'] = $last_name;
                        echo json_encode(['success' => true, 'message' => translate('profile_updated')]);
                    } else {
                        echo json_encode(['success' => false, 'message' => translate('database_error')]);
                    }
                    mysqli_stmt_close($stmt_update);
                } else {
                    echo json_encode(['success' => false, 'message' => translate('database_error')]);
                }
                break;

            case 'upload_profile_picture':
                if (isset($_FILES['profile_picture']) && $_FILES['profile_picture']['error'] === UPLOAD_ERR_OK) {
                    $file = $_FILES['profile_picture'];
                    $allowed_types = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif'];
                    $max_size = 5 * 1024 * 1024; // 5MB

                    if (!in_array($file['type'], $allowed_types)) {
                        echo json_encode(['success' => false, 'message' => translate('only_jpeg_png_gif')]);
                        exit;
                    }

                    if ($file['size'] > $max_size) {
                        echo json_encode(['success' => false, 'message' => translate('file_size_limit')]);
                        exit;
                    }

                    $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
                    $filename = 'profile_' . $user_id . '_' . time() . '.' . $extension;
                    $upload_path = '../uploads/profile_pictures/' . $filename;
                    $db_path = 'uploads/profile_pictures/' . $filename; // Store relative path without .. for database

                    if (!is_dir('../uploads/profile_pictures/')) {
                        mkdir('../uploads/profile_pictures/', 0777, true);
                    }

                    if (move_uploaded_file($file['tmp_name'], $upload_path)) {
                        $update_sql = "UPDATE users SET profile_picture_url = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?";
                        if ($stmt_update = mysqli_prepare($link, $update_sql)) {
                            mysqli_stmt_bind_param($stmt_update, "si", $db_path, $user_id);
                                                            if (mysqli_stmt_execute($stmt_update)) {
                                    $_SESSION['profile_picture_url'] = $db_path;
                                    echo json_encode(['success' => true, 'message' => translate('profile_picture_updated'), 'url' => $db_path]);
                                } else {
                                    echo json_encode(['success' => false, 'message' => translate('database_error')]);
                                }
                            mysqli_stmt_close($stmt_update);
                        }
                    } else {
                        echo json_encode(['success' => false, 'message' => translate('upload_failed')]);
                    }
                } else {
                    echo json_encode(['success' => false, 'message' => translate('no_file_uploaded')]);
                }
                break;

            default:
                echo json_encode(['success' => false, 'message' => translate('invalid_action')]);
                break;
        }
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => translate('error_occurred') . $e->getMessage()]);
    }
    
    mysqli_close($link);
    exit;
}

// Check if users table has academy_id field, if not add it
$check_field = mysqli_query($link, "SHOW COLUMNS FROM users LIKE 'academy_id'");
if (!$check_field || mysqli_num_rows($check_field) == 0) {
    // Add academy_id field to users table
    $alter_sql = "ALTER TABLE users ADD COLUMN academy_id INT AFTER belt_color";
    mysqli_query($link, $alter_sql);
    
    // Also check if there's an academy_name field to migrate from
    $check_old_field = mysqli_query($link, "SHOW COLUMNS FROM users LIKE 'academy_name'");
    if ($check_old_field && mysqli_num_rows($check_old_field) > 0) {
        // Migrate existing academy_name values to academy_id
        $migrate_sql = "UPDATE users u 
                        JOIN academies a ON u.academy_name = a.name 
                        SET u.academy_id = a.id 
                        WHERE u.academy_name IS NOT NULL AND u.academy_name != ''";
        mysqli_query($link, $migrate_sql);
    }
}

// Fetch current user data
$user_data = [];
$sql_user = "SELECT first_name, last_name, gender, dob, belt_color, academy_id, profile_picture_url FROM users WHERE id = ?";
if ($stmt_user = mysqli_prepare($link, $sql_user)) {
    mysqli_stmt_bind_param($stmt_user, "i", $user_id);
    mysqli_stmt_execute($stmt_user);
    $result = mysqli_stmt_get_result($stmt_user);
    $user_data = mysqli_fetch_assoc($result);
    mysqli_stmt_close($stmt_user);
}

// No translations array needed - using standardized translate() function
?>

<!DOCTYPE html>
<html lang="<?php echo $_SESSION['language']; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo translate('settings_title'); ?> - Catch Jiu Jitsu</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="icon" href="/favicon.png" type="image/png">
    <style>
        body { font-family: 'Inter', sans-serif; }
        .btn-primary { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); }
        .btn-primary:hover { background: linear-gradient(135deg, #5a6fd8 0%, #6a4190 100%); }
    </style>
</head>
<body class="bg-gray-50">

    <!-- Header -->
    <nav class="bg-white shadow-md">
        <div class="container mx-auto px-6 py-4 flex justify-between items-center">
            <div class="flex items-center space-x-4">
                <!-- Language Toggle -->
                <div class="flex items-center space-x-2">
                    <a href="?lang=en" class="px-3 py-1 text-sm rounded-md <?php echo $_SESSION['language'] == 'en' ? 'bg-blue-600 text-white' : 'bg-gray-200 text-gray-700'; ?>">EN</a>
                    <a href="?lang=zh" class="px-3 py-1 text-sm rounded-md <?php echo $_SESSION['language'] == 'zh' ? 'bg-blue-600 text-white' : 'bg-gray-200 text-gray-700'; ?>">中文</a>
                </div>
                <span class="font-bold text-xl text-gray-800"><?php echo translate('settings_title'); ?></span>
            </div>
            <div class="flex items-center space-x-4">
                <a href="competitor_dashboard.php" class="bg-gray-600 text-white font-bold py-2 px-4 rounded-lg hover:bg-gray-700 transition">
                    <?php echo translate('back_to_dashboard'); ?>
                </a>
                <a href="../logout.php" class="bg-purple-600 text-white font-bold py-2 px-4 rounded-lg hover:bg-purple-700 transition"><?php echo translate('logout'); ?></a>
            </div>
        </div>
    </nav>

    <!-- Page Content -->
    <div class="container mx-auto px-6 py-12">
        <div class="max-w-4xl mx-auto">
            <h1 class="text-4xl font-black text-gray-800 mb-8"><?php echo translate('settings_title'); ?></h1>

            <!-- Profile Picture Section -->
            <div class="bg-white p-8 rounded-2xl shadow-lg mb-8">
                <h2 class="text-2xl font-bold text-gray-800 mb-6"><?php echo translate('profile_picture'); ?></h2>
                
                <div class="flex items-center space-x-8">
                    <!-- Current Profile Picture -->
                    <div>
                        <?php if (!empty($user_data['profile_picture_url'])): ?>
                            <?php
                            // Handle different path formats that might exist in the database
                            $profile_pic_url = $user_data['profile_picture_url'];
                            if (strpos($profile_pic_url, '../') === 0) {
                                $profile_pic_url = substr($profile_pic_url, 3); // Remove ../
                            }
                            if (strpos($profile_pic_url, 'uploads/') !== 0) {
                                $profile_pic_url = 'uploads/profile_pictures/' . basename($profile_pic_url);
                            }
                            ?>
                            <img src="../<?php echo htmlspecialchars($profile_pic_url); ?>" 
                                 alt="Profile Picture" 
                                 class="w-32 h-32 rounded-full object-cover border-4 border-gray-200 shadow-lg"
                                 onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
                            <div class="w-32 h-32 rounded-full bg-gray-200 border-4 border-gray-300 shadow-lg flex items-center justify-center" style="display: none;">
                                <span class="text-4xl text-gray-400">👤</span>
                            </div>
                        <?php else: ?>
                            <div class="w-32 h-32 rounded-full bg-gray-200 border-4 border-gray-300 shadow-lg flex items-center justify-center">
                                <span class="text-4xl text-gray-400">👤</span>
                            </div>
                        <?php endif; ?>
                    </div>

                    <!-- Upload Form -->
                    <div class="flex-1">
                        <form id="profile-picture-form" enctype="multipart/form-data" class="space-y-4">
                            <div class="mb-4">
                                <label for="profile_picture" class="block text-sm font-medium text-gray-700 mb-2">
                                    <?php echo translate('profile_picture'); ?>
                                </label>
                                <input type="file" id="profile_picture" name="profile_picture" accept="image/*" class="block w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-sm file:font-semibold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100">
                                <p class="mt-2 text-xs text-gray-500"><?php echo translate('max_file_size'); ?></p>
                            </div>
                            <button type="submit" class="btn-primary text-white font-bold py-2 px-6 rounded-lg transition">
                                <?php echo translate('upload_new_picture'); ?>
                            </button>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Personal Information Form -->
            <div class="bg-white p-8 rounded-2xl shadow-lg">
                <h2 class="text-2xl font-bold text-gray-800 mb-6"><?php echo translate('personal_info'); ?></h2>
                
                <form id="profile-form" class="space-y-6">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <!-- First Name -->
                        <div>
                            <label for="first_name" class="block text-sm font-medium text-gray-700 mb-2">
                                <?php echo translate('first_name'); ?> *
                            </label>
                            <input type="text" 
                                   id="first_name" 
                                   name="first_name" 
                                   value="<?php echo htmlspecialchars($user_data['first_name'] ?? ''); ?>" 
                                   required 
                                   class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                        </div>

                        <!-- Last Name -->
                        <div>
                            <label for="last_name" class="block text-sm font-medium text-gray-700 mb-2">
                                <?php echo translate('last_name'); ?> *
                            </label>
                            <input type="text" 
                                   id="last_name" 
                                   name="last_name" 
                                   value="<?php echo htmlspecialchars($user_data['last_name'] ?? ''); ?>" 
                                   required 
                                   class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                        </div>

                        <!-- Gender -->
                        <div>
                            <label for="gender" class="block text-sm font-medium text-gray-700 mb-2">
                                Gender *
                            </label>
                            <select id="gender" 
                                    name="gender" 
                                    required
                                    class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                                <option value="">Select Gender</option>
                                <option value="male" <?php echo ($user_data['gender'] ?? '') === 'male' ? 'selected' : ''; ?>>Male</option>
                                <option value="female" <?php echo ($user_data['gender'] ?? '') === 'female' ? 'selected' : ''; ?>>Female</option>
                            </select>
                        </div>

                        <!-- Date of Birth -->
                        <div>
                            <label for="dob" class="block text-sm font-medium text-gray-700 mb-2">
                                <?php echo translate('date_of_birth'); ?>
                            </label>
                            <input type="date" 
                                   id="dob" 
                                   name="dob" 
                                   value="<?php echo htmlspecialchars($user_data['dob'] ?? ''); ?>" 
                                   class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                        </div>

                        <!-- Belt Color -->
                        <div>
                            <label for="belt_color" class="block text-sm font-medium text-gray-700 mb-2">
                                <?php echo translate('belt_color'); ?>
                            </label>
                            <select id="belt_color" 
                                    name="belt_color" 
                                    class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                                <option value=""><?php echo translate('select_belt_color'); ?></option>
                                <option value="Grey" <?php echo ($user_data['belt_color'] ?? '') === 'Grey' ? 'selected' : ''; ?>><?php echo translate('grey_kids'); ?></option>
                                <option value="White" <?php echo ($user_data['belt_color'] ?? '') === 'White' ? 'selected' : ''; ?>><?php echo translate('white'); ?></option>
                                <option value="Blue" <?php echo ($user_data['belt_color'] ?? '') === 'Blue' ? 'selected' : ''; ?>><?php echo translate('blue'); ?></option>
                                <option value="Purple" <?php echo ($user_data['belt_color'] ?? '') === 'Purple' ? 'selected' : ''; ?>><?php echo translate('purple'); ?></option>
                                <option value="Brown" <?php echo ($user_data['belt_color'] ?? '') === 'Brown' ? 'selected' : ''; ?>><?php echo translate('brown'); ?></option>
                                <option value="Black" <?php echo ($user_data['belt_color'] ?? '') === 'Black' ? 'selected' : ''; ?>><?php echo translate('black'); ?></option>
                            </select>
                        </div>

                        <!-- Academy -->
                        <div>
                            <label for="academy_id" class="block text-sm font-medium text-gray-700 mb-2">
                                <?php echo translate('academy'); ?>
                            </label>
                            <select id="academy_id" 
                                    name="academy_id" 
                                    class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                                <option value=""><?php echo translate('select_academy'); ?></option>
                                <?php
                                // First, check if academies table exists
                                $table_check = mysqli_query($link, "SHOW TABLES LIKE 'academies'");
                                if (!$table_check || mysqli_num_rows($table_check) == 0) {
                                    // Academies table doesn't exist, create it
                                    $create_table_sql = "CREATE TABLE IF NOT EXISTS academies (
                                        id INT AUTO_INCREMENT PRIMARY KEY,
                                        name VARCHAR(100) NOT NULL UNIQUE,
                                        logo_url VARCHAR(500),
                                        is_active BOOLEAN DEFAULT TRUE,
                                        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                                        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
                                    )";
                                    
                                    if (mysqli_query($link, $create_table_sql)) {
                                        // Populate with default academies
                                        $default_academies = [
                                            'Catch Jiu Jitsu',
                                            'Catch Jiu Jitsu - Tainan',
                                            'Northside BJJ',
                                            'Ninja Brother BJJ',
                                            'Tornado BJJ',
                                            'Taiwan BJJ - Linkou',
                                            'Taiwan BJJ - Taipei',
                                            'Taiwan BJJ - Zhongzheng',
                                            'The Bears Den'
                                        ];
                                        
                                        foreach ($default_academies as $academy_name) {
                                            $insert_sql = "INSERT IGNORE INTO academies (name, is_active) VALUES (?, TRUE)";
                                            $stmt = mysqli_prepare($link, $insert_sql);
                                            if ($stmt) {
                                                mysqli_stmt_bind_param($stmt, "s", $academy_name);
                                                mysqli_stmt_execute($stmt);
                                                mysqli_stmt_close($stmt);
                                            }
                                        }
                                    }
                                }
                                
                                // Now fetch academies from database
                                $academies_sql = "SELECT id, name FROM academies WHERE is_active = 1 ORDER BY name";
                                $academies_result = mysqli_query($link, $academies_sql);
                                if ($academies_result) {
                                    $academy_count = 0;
                                    while ($academy = mysqli_fetch_assoc($academies_result)) {
                                        $selected = ($user_data['academy_id'] ?? '') == $academy['id'] ? 'selected' : '';
                                        echo '<option value="' . $academy['id'] . '" ' . $selected . '>' . htmlspecialchars($academy['name']) . '</option>';
                                        $academy_count++;
                                    }
                                    if ($academy_count == 0) {
                                        echo '<option value="">No academies found</option>';
                                    }
                                } else {
                                    // Debug: Log the error and show debug info
                                    error_log("Academies query failed: " . mysqli_error($link));
                                    echo '<option value="">Error loading academies: ' . mysqli_error($link) . '</option>';
                                }
                                ?>
                            </select>
                        </div>
                    </div>

                    <!-- Submit Button -->
                    <div class="flex justify-end">
                        <button type="submit" class="btn-primary text-white font-bold py-3 px-8 rounded-lg transition">
                            <?php echo translate('save_changes'); ?>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Status Modal -->
    <div id="status-modal" class="fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full hidden z-50">
        <div class="relative top-20 mx-auto p-5 border w-full max-w-md shadow-lg rounded-md bg-white">
            <div id="status-modal-content" class="text-center py-4">
            </div>
            <div class="text-center">
                <button id="close-status-modal" class="bg-blue-500 text-white font-bold py-2 px-6 rounded-lg hover:bg-blue-600 transition">
                    <?php echo translate('ok'); ?>
                </button>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const profileForm = document.getElementById('profile-form');
            const profilePictureForm = document.getElementById('profile-picture-form');
            const statusModal = document.getElementById('status-modal');
            const statusModalContent = document.getElementById('status-modal-content');
            const closeStatusModal = document.getElementById('close-status-modal');

            // Language translations for JavaScript
            const translations = {
                profile_updated: '<?php echo translate('profile_updated'); ?>',
                profile_picture_updated: '<?php echo translate('profile_picture_updated'); ?>',
                logout: '<?php echo translate('logout'); ?>',
                error_occurred_try_again: '<?php echo translate('error_occurred_try_again'); ?>',
                please_select_file: '<?php echo translate('please_select_file'); ?>',
                invalid_response: '<?php echo translate('invalid_response'); ?>'
            };

            // Show status modal
            function showStatusModal(message, isSuccess = true) {
                const translatedMessage = translations[message] || message;
                statusModalContent.innerHTML = `
                    <div class="text-${isSuccess ? 'green' : 'red'}-600 text-lg font-semibold mb-2">
                        ${isSuccess ? '✓' : '✗'} ${translatedMessage}
                    </div>
                `;
                statusModal.classList.remove('hidden');
            }

            // Close status modal
            closeStatusModal.addEventListener('click', () => {
                statusModal.classList.add('hidden');
            });

            // Profile form submission
            profileForm.addEventListener('submit', function(e) {
                e.preventDefault();
                
                const formData = new FormData(this);
                formData.append('action', 'update_profile');

                fetch('competitor_settings.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.text())
                .then(text => {
                    try {
                        const data = JSON.parse(text);
                        
                        if (data.success) {
                            showStatusModal('profile_updated', true);
                            setTimeout(() => {
                                window.location.reload();
                            }, 1500);
                        } else {
                            showStatusModal(data.message, false);
                        }
                    } catch (parseError) {
                        console.error('JSON parse error:', parseError);
                        showStatusModal('<?php echo translate('invalid_response'); ?>', false);
                    }
                })
                .catch(error => {
                    console.error('Fetch error:', error);
                    showStatusModal('<?php echo translate('error_occurred_try_again'); ?>', false);
                });
            });

            // Profile picture form submission
            profilePictureForm.addEventListener('submit', function(e) {
                e.preventDefault();
                
                const fileInput = document.getElementById('profile_picture');
                const file = fileInput.files[0];
                
                if (file) {
                    const formData = new FormData();
                    formData.append('profile_picture', file);
                    formData.append('action', 'upload_profile_picture');

                    fetch('competitor_settings.php', {
                        method: 'POST',
                        body: formData
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            showStatusModal('profile_picture_updated', true);
                            if (data.url) {
                                setTimeout(() => {
                                    window.location.reload();
                                }, 1500);
                            }
                        } else {
                            showStatusModal(data.message, false);
                        }
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        showStatusModal('<?php echo translate('error_occurred_try_again'); ?>', false);
                    });
                } else {
                    showStatusModal('<?php echo translate('please_select_file'); ?>', false);
                }
            });
        });
    </script>
</body>
</html>
<?php
// Close database connection after all operations are complete
mysqli_close($link);
?>
