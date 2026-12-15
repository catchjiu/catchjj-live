<?php
// Enable error display for debugging - REMOVE THESE LINES ONCE DEPLOYED TO PRODUCTION
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Include the session middleware for standardized session management
require_once "session_middleware.php";

// Include the database config FIRST. This is important if it contains session settings.
require_once "db_config.php";
if (is_readable(__DIR__ . '/includes/member_lang_helpers.php')) {
    require_once "includes/member_lang_helpers.php";
} else {
    function normalize_member_lang($lang) {
        return in_array($lang, ['en', 'zh', 'ja'], true) ? $lang : 'en';
    }
    function member_lang_html_attr($lang) {
        if ($lang === 'zh') return 'zh-Hant';
        if ($lang === 'ja') return 'ja';
        return 'en';
    }
    function member_lang_script_tags() { return ''; }
}

// Require user to be logged in
requireLogin();

// Get current user information
$user_id = getCurrentUserId();
$user_name = getCurrentUserName();
$user_role = getCurrentUserRole();

// Initialize language from session or profile default
$lang = normalize_member_lang($_SESSION['lang'] ?? 'en');

// --- START AJAX HANDLER ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_POST['action'])) {
    // Set JSON header for AJAX responses
    header('Content-Type: application/json');
    
    try {
        // Simple session validation for AJAX requests
        if (!isLoggedIn()) {
            echo json_encode(['success' => false, 'message' => 'Authentication required.']);
            exit;
        }
        
        // Update session activity
        updateSessionActivity();

        $action = $_POST['action'];

        switch ($action) {
            case 'update_profile':
                $first_name = trim($_POST['first_name'] ?? '');
                $last_name = trim($_POST['last_name'] ?? '');
                $gender = trim($_POST['gender'] ?? '');
                $email = trim($_POST['email'] ?? '');
                $phone_number = trim($_POST['phone_number'] ?? '');
                $line_id = trim($_POST['line_id'] ?? '');
                $dob = $_POST['dob'] ?? '';
                $chinese_name = trim($_POST['chinese_name'] ?? '');
                $default_language = normalize_member_lang($_POST['default_language'] ?? 'en');
                $address = trim($_POST['address'] ?? '');

                // Validation
                if (empty($first_name) || empty($last_name) || empty($email)) {
                    echo json_encode(['success' => false, 'message' => 'First name, last name, and email are required.']);
                    exit;
                }

                if (empty($gender)) {
                    echo json_encode(['success' => false, 'message' => 'Please select your gender.']);
                    exit;
                }

                if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    echo json_encode(['success' => false, 'message' => 'Please enter a valid email address.']);
                    exit;
                }

                // Check if email is already taken by another user
                $check_email_sql = "SELECT id FROM users WHERE email = ? AND id != ?";
                $stmt_check = mysqli_prepare($link, $check_email_sql);
                if (!$stmt_check) {
                    echo json_encode(['success' => false, 'message' => 'Database error occurred. Please try again.']);
                    exit;
                }
                mysqli_stmt_bind_param($stmt_check, "si", $email, $user_id);
                mysqli_stmt_execute($stmt_check);
                $result = mysqli_stmt_get_result($stmt_check);
                mysqli_stmt_close($stmt_check);

                if (mysqli_num_rows($result) > 0) {
                    echo json_encode(['success' => false, 'message' => 'This email address is already taken by another user.']);
                    exit;
                }

                // Update user profile
                $update_sql = "UPDATE users SET 
                    first_name = ?, 
                    last_name = ?, 
                    gender = ?,
                    email = ?, 
                    phone_number = ?, 
                    line_id = ?, 
                    dob = ?, 
                    chinese_name = ?, 
                    default_language = ?, 
                    address = ?,
                    updated_at = CURRENT_TIMESTAMP
                    WHERE id = ?";

                if ($stmt_update = mysqli_prepare($link, $update_sql)) {
                    mysqli_stmt_bind_param($stmt_update, "ssssssssssi", 
                        $first_name, $last_name, $gender, $email, $phone_number, $line_id, 
                        $dob, $chinese_name, $default_language, $address, $user_id);
                    
                    if (mysqli_stmt_execute($stmt_update)) {
                        // Update session data
                        $_SESSION['first_name'] = $first_name;
                        $_SESSION['last_name'] = $last_name;
                        $_SESSION['email'] = $email;
                        $_SESSION['lang'] = $default_language;
                        
                        echo json_encode(['success' => true, 'message' => 'Profile updated successfully!']);
                    } else {
                        echo json_encode(['success' => false, 'message' => 'Database error occurred. Please try again.']);
                    }
                    mysqli_stmt_close($stmt_update);
                } else {
                    echo json_encode(['success' => false, 'message' => 'Database error occurred. Please try again.']);
                }
                break;

            case 'upload_profile_picture':
                if (isset($_FILES['profile_picture']) && $_FILES['profile_picture']['error'] === UPLOAD_ERR_OK) {
                    $file = $_FILES['profile_picture'];
                    $allowed_types = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif'];
                    $max_size = 5 * 1024 * 1024; // 5MB

                    // Validate file type
                    if (!in_array($file['type'], $allowed_types)) {
                        echo json_encode(['success' => false, 'message' => 'Only JPEG, PNG, and GIF images are allowed.']);
                        exit;
                    }

                    // Validate file size
                    if ($file['size'] > $max_size) {
                        echo json_encode(['success' => false, 'message' => 'File size must be less than 5MB.']);
                        exit;
                    }

                    // Generate unique filename
                    $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
                    $filename = 'profile_' . $user_id . '_' . time() . '.' . $extension;
                    $upload_path = 'uploads/profile_pictures/' . $filename;

                    // Create directory if it doesn't exist
                    if (!is_dir('uploads/profile_pictures/')) {
                        mkdir('uploads/profile_pictures/', 0777, true);
                    }

                    // Move uploaded file
                    if (move_uploaded_file($file['tmp_name'], $upload_path)) {
                        // Update database - try with updated_at first, fallback to without it
                        $update_sql = "UPDATE users SET profile_picture_url = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?";
                        if ($stmt_update = mysqli_prepare($link, $update_sql)) {
                            mysqli_stmt_bind_param($stmt_update, "si", $upload_path, $user_id);
                            if (mysqli_stmt_execute($stmt_update)) {
                                $_SESSION['profile_picture_url'] = $upload_path;
                                echo json_encode(['success' => true, 'message' => 'Profile picture updated successfully!', 'url' => $upload_path]);
                            } else {
                                echo json_encode(['success' => false, 'message' => 'Database error occurred. Please try again.']);
                            }
                            mysqli_stmt_close($stmt_update);
                        }
                    } else {
                        echo json_encode(['success' => false, 'message' => 'Failed to upload file. Please try again.']);
                    }
                } else {
                    echo json_encode(['success' => false, 'message' => 'No file uploaded or upload error occurred.']);
                }
                break;

            default:
                echo json_encode(['success' => false, 'message' => 'Invalid action.']);
                break;
        }
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'An error occurred: ' . $e->getMessage()]);
    } catch (Error $e) {
        echo json_encode(['success' => false, 'message' => 'A system error occurred. Please try again.']);
    }
    
    mysqli_close($link);
    exit;
}

// --- FETCH CURRENT USER DATA ---
$user_data = [];
$sql_user = "SELECT first_name, last_name, gender, email, phone_number, profile_picture_url, line_id, dob, chinese_name, default_language, address FROM users WHERE id = ?";
if ($stmt_user = mysqli_prepare($link, $sql_user)) {
    mysqli_stmt_bind_param($stmt_user, "i", $user_id);
    if (mysqli_stmt_execute($stmt_user)) {
        $result = function_exists('mysqli_stmt_get_result') ? mysqli_stmt_get_result($stmt_user) : false;
        if ($result) {
            $fetched = mysqli_fetch_assoc($result);
            if (is_array($fetched)) {
                $user_data = $fetched;
            }
        } else {
            $first_name = $last_name = $gender = $email = $phone_number = $profile_picture_url = null;
            $line_id = $dob = $chinese_name = $default_language = $address = null;
            mysqli_stmt_bind_result(
                $stmt_user,
                $first_name,
                $last_name,
                $gender,
                $email,
                $phone_number,
                $profile_picture_url,
                $line_id,
                $dob,
                $chinese_name,
                $default_language,
                $address
            );
            if (mysqli_stmt_fetch($stmt_user)) {
                $user_data = [
                    'first_name' => $first_name,
                    'last_name' => $last_name,
                    'gender' => $gender,
                    'email' => $email,
                    'phone_number' => $phone_number,
                    'profile_picture_url' => $profile_picture_url,
                    'line_id' => $line_id,
                    'dob' => $dob,
                    'chinese_name' => $chinese_name,
                    'default_language' => $default_language,
                    'address' => $address,
                ];
            }
        }
    }
    mysqli_stmt_close($stmt_user);
}

$lang = normalize_member_lang($_SESSION['lang'] ?? ($user_data['default_language'] ?? 'en'));
$member_default_lang = normalize_member_lang($user_data['default_language'] ?? 'en');

// --- TRANSLATIONS ---
$translations = [
    'en' => [
        'settings_title' => 'Profile Settings',
        'personal_info' => 'Personal Information',
        'first_name' => 'First Name',
        'last_name' => 'Last Name',
        'gender' => 'Gender',
        'email' => 'Email Address',
        'phone_number' => 'Phone Number',
        'line_id' => 'Line ID',
        'date_of_birth' => 'Date of Birth',
        'chinese_name' => 'Chinese Name',
        'default_language' => 'Default Language',
        'address' => 'Address',
        'profile_picture' => 'Profile Picture',
        'upload_new_picture' => 'Upload New Picture',
        'save_changes' => 'Save Changes',
        'profile_updated' => 'Profile updated successfully!',
        'profile_picture_updated' => 'Profile picture updated successfully!',
        'back_to_dashboard' => 'Back to Dashboard',
        'english' => 'English',
        'chinese' => '中文',
        'current_picture' => 'Current Picture',
        'remove_picture' => 'Remove Picture',
        'choose_file' => 'Choose File',
        'no_file_chosen' => 'No file chosen',
        'server_response_error' => 'Invalid response from server. Please try again.',
        'general_error' => 'An error occurred. Please try again.',
        'file_required' => 'Please select a file first.',
        'compression_success' => 'Image compressed successfully!',
        'compression_failed' => 'Unable to compress image. Please select a smaller file.',
        'compressing_image' => '🔄 Compressing large image... Please wait',
        'japanese' => '日本語',
        'male' => 'Male',
        'female' => 'Female',
        'other' => 'Other'
    ],
    'zh' => [
        'settings_title' => '個人資料設定',
        'personal_info' => '個人資料',
        'first_name' => '名字',
        'last_name' => '姓氏',
        'gender' => '性別',
        'email' => '電子郵件',
        'phone_number' => '電話號碼',
        'line_id' => 'Line ID',
        'date_of_birth' => '出生日期',
        'chinese_name' => '中文姓名',
        'default_language' => '預設語言',
        'address' => '地址',
        'profile_picture' => '個人照片',
        'upload_new_picture' => '上傳新照片',
        'save_changes' => '儲存變更',
        'profile_updated' => '個人資料更新成功！',
        'profile_picture_updated' => '個人照片更新成功！',
        'back_to_dashboard' => '返回儀表板',
        'english' => 'English',
        'chinese' => '中文',
        'current_picture' => '目前照片',
        'remove_picture' => '移除照片',
        'choose_file' => '選擇檔案',
        'no_file_chosen' => '未選擇檔案',
        'server_response_error' => '伺服器回應無效。請再試一次。',
        'general_error' => '發生錯誤。請再試一次。',
        'file_required' => '請先選擇檔案。',
        'compression_success' => '圖片壓縮成功！',
        'compression_failed' => '無法壓縮圖片。請選擇較小的檔案。',
        'compressing_image' => '🔄 正在壓縮大圖片...請稍候',
        'japanese' => '日本語',
        'male' => '男性',
        'female' => '女性',
        'other' => '其他'
    ],
    'ja' => [
        'settings_title' => 'プロフィール設定',
        'personal_info' => '個人情報',
        'first_name' => '名',
        'last_name' => '姓',
        'gender' => '性別',
        'email' => 'メールアドレス',
        'phone_number' => '電話番号',
        'line_id' => 'Line ID',
        'date_of_birth' => '生年月日',
        'chinese_name' => '中国語名',
        'default_language' => 'デフォルト言語',
        'address' => '住所',
        'profile_picture' => 'プロフィール写真',
        'upload_new_picture' => '新しい写真をアップロード',
        'save_changes' => '変更を保存',
        'profile_updated' => 'プロフィールを更新しました！',
        'profile_picture_updated' => 'プロフィール写真を更新しました！',
        'back_to_dashboard' => 'ダッシュボードに戻る',
        'english' => 'English',
        'chinese' => '中文',
        'japanese' => '日本語',
        'current_picture' => '現在の写真',
        'remove_picture' => '写真を削除',
        'choose_file' => 'ファイルを選択',
        'no_file_chosen' => 'ファイルが選択されていません',
        'server_response_error' => 'サーバーからの応答が無効です。もう一度お試しください。',
        'general_error' => 'エラーが発生しました。もう一度お試しください。',
        'file_required' => '先にファイルを選択してください。',
        'compression_success' => '画像を圧縮しました！',
        'compression_failed' => '画像を圧縮できませんでした。より小さいファイルを選択してください。',
        'compressing_image' => '🔄 大きな画像を圧縮中...しばらくお待ちください',
        'male' => '男性',
        'female' => '女性',
        'other' => 'その他'
    ]
];

if (!isset($translations[$lang])) {
    $lang = 'en';
}

mysqli_close($link);
?>

<!DOCTYPE html>
<html lang="<?php echo member_lang_html_attr($lang); ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $translations[$lang]['settings_title']; ?> - Catch Jiu Jitsu</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="icon" href="/favicon.png" type="image/png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;900&display=swap" rel="stylesheet">
    <!-- Cropper.js CSS -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/cropperjs/1.5.12/cropper.min.css" rel="stylesheet">
    <style>
        *,*::before,*::after{box-sizing:border-box}
        body{font-family:'Inter',sans-serif;background:#08080a;color:#e2e8f0;min-height:100vh}
        .top-nav{background:rgba(8,8,10,.92);backdrop-filter:blur(12px);border-bottom:1px solid rgba(255,255,255,.06)}
        .nav-link{padding:5px 12px;border-radius:8px;font-size:13px;font-weight:500;color:#64748b;transition:all .15s;text-decoration:none;white-space:nowrap}
        .nav-link:hover{color:#e2e8f0;background:rgba(255,255,255,.05)}
        .nav-link.active{color:#fff;background:rgba(124,58,237,.15)}
        .dark-card{background:#111115;border:1px solid rgba(255,255,255,.06);border-radius:14px}
        .btn-ghost{background:rgba(255,255,255,.06);color:#94a3b8;border:1px solid rgba(255,255,255,.08);border-radius:8px;padding:7px 16px;font-size:13px;font-weight:600;cursor:pointer;text-decoration:none;display:inline-flex;align-items:center;transition:all .15s}
        .btn-ghost:hover{background:rgba(255,255,255,.1);color:#e2e8f0}
        .btn-primary{background:#7c3aed;color:#fff;border:none;border-radius:8px;padding:10px 24px;font-size:14px;font-weight:700;cursor:pointer;transition:background .15s}
        .btn-primary:hover{background:#6d28d9}
        .form-input{background:#0e0e12;border:1px solid rgba(255,255,255,.10);color:#e2e8f0;border-radius:8px;padding:10px 14px;font-size:14px;outline:none;transition:border-color .15s;width:100%}
        .form-input:focus{border-color:#7c3aed}
        .form-input::placeholder{color:#4b5563}
        select.form-input option{background:#111115}
        .form-label{display:block;font-size:12px;font-weight:600;color:#6b7280;margin-bottom:6px;text-transform:uppercase;letter-spacing:.04em}
        #crop-container{max-width:480px;margin:0 auto;border:2px dashed rgba(255,255,255,.1);border-radius:12px;overflow:hidden}
        #crop-image{display:block;max-width:100%;height:auto}
        .cropper-container{margin-bottom:1.5rem}
        ::-webkit-scrollbar{width:5px}::-webkit-scrollbar-track{background:#111115}::-webkit-scrollbar-thumb{background:#2d2d3a;border-radius:3px}
        .modal-overlay{position:fixed;inset:0;background:rgba(0,0,0,.8);backdrop-filter:blur(4px);z-index:50;display:flex;align-items:center;justify-content:center;padding:16px}
    </style>
</head>
<body>

<!-- NAV -->
<nav class="top-nav sticky top-0 z-40 h-12 flex items-center">
    <div class="max-w-screen-xl mx-auto px-5 w-full flex items-center justify-between">
        <a href="dashboard.php" class="flex items-center gap-1.5 text-slate-400 hover:text-white text-sm font-medium transition-colors">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
            Dashboard
        </a>
        <div class="hidden md:flex items-center gap-0.5">
            <a href="technique_of_the_week.php" class="nav-link lang" data-lang-en="Instructional" data-lang-zh="教學">Instructional</a>
            <a href="news.php" class="nav-link lang" data-lang-en="News" data-lang-zh="最新消息">News</a>
            <a href="blog.php" class="nav-link lang" data-lang-en="Blog" data-lang-zh="部落格">Blog</a>
            <a href="events.php" class="nav-link lang" data-lang-en="Events" data-lang-zh="活動">Events</a>
            <a href="upcoming_competitions.php" class="nav-link lang" data-lang-en="Competitions" data-lang-zh="比賽">Competitions</a>
            <a href="user_settings.php" class="nav-link active lang" data-lang-en="Settings" data-lang-zh="設定">Settings</a>
        </div>
        <div class="flex items-center gap-3">
            <div class="flex items-center gap-1.5 text-[12px]">
                <button id="lang-en" class="font-bold text-violet-400">EN</button>
                <span class="text-slate-700">|</span>
                <button id="lang-zh" class="text-slate-600 hover:text-slate-400 font-medium">中文</button>
            </div>
            <a href="logout.php" class="btn-ghost text-[12px] py-1.5 px-3 lang" data-lang-en="Logout" data-lang-zh="登出">Logout</a>
        </div>
    </div>
</nav>

<!-- MAIN -->
<main class="max-w-3xl mx-auto px-5 py-10">
    <h1 class="text-2xl font-black text-white tracking-tight mb-8"><?php echo $translations[$lang]['settings_title']; ?></h1>

    <!-- Profile Picture -->
    <div class="dark-card p-7 mb-6">
        <h2 class="text-base font-bold text-white mb-5"><?php echo $translations[$lang]['profile_picture']; ?></h2>
        <div class="flex items-center gap-6">
            <div class="flex-shrink-0">
                <?php if (!empty($user_data['profile_picture_url'])): ?>
                    <img src="<?php echo htmlspecialchars($user_data['profile_picture_url']); ?>" alt="Profile Picture" class="w-24 h-24 rounded-full object-cover border-2 border-violet-500/30">
                <?php else: ?>
                    <div class="w-24 h-24 rounded-full flex items-center justify-center text-3xl" style="background:#1e1e2e;border:2px solid rgba(124,58,237,.3);">👤</div>
                <?php endif; ?>
            </div>
            <div class="flex-1">
                <form id="profile-picture-form" enctype="multipart/form-data" class="space-y-3">
                    <div>
                        <img id="current_profile_picture" src="<?php echo !empty($user_data['profile_picture_url']) ? $user_data['profile_picture_url'] : 'https://placehold.co/100x100/1e1e2e/a78bfa?text=No+Image'; ?>" alt="" class="hidden">
                        <input type="file" id="profile_picture" name="profile_picture" accept="image/*"
                               class="block w-full text-sm text-slate-500 file:mr-3 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-sm file:font-semibold file:cursor-pointer file:bg-violet-600 file:text-white hover:file:bg-violet-700">
                        <p class="mt-1.5 text-xs text-slate-600 lang" data-lang-en="Max 5MB. Large files will be automatically compressed." data-lang-zh="最大檔案大小：5MB。大檔案將自動壓縮。">Max 5MB. Large files will be automatically compressed.</p>
                    </div>
                    <button type="submit" class="btn-primary text-sm py-2"><?php echo $translations[$lang]['upload_new_picture']; ?></button>
                </form>
            </div>
        </div>
    </div>

    <!-- Personal Information -->
    <div class="dark-card p-7">
        <h2 class="text-base font-bold text-white mb-6"><?php echo $translations[$lang]['personal_info']; ?></h2>
        <form id="profile-form" class="space-y-5">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                <div>
                    <label class="form-label"><?php echo $translations[$lang]['first_name']; ?> *</label>
                    <input type="text" id="first_name" name="first_name" value="<?php echo htmlspecialchars($user_data['first_name'] ?? ''); ?>" required class="form-input">
                </div>
                <div>
                    <label class="form-label"><?php echo $translations[$lang]['last_name']; ?> *</label>
                    <input type="text" id="last_name" name="last_name" value="<?php echo htmlspecialchars($user_data['last_name'] ?? ''); ?>" required class="form-input">
                </div>
                <div>
                    <label class="form-label"><?php echo $translations[$lang]['gender']; ?> *</label>
                    <select id="gender" name="gender" required class="form-input">
                        <option value="">Select Gender</option>
                        <option value="male" <?php echo ($user_data['gender'] ?? '') === 'male' ? 'selected' : ''; ?>>Male</option>
                        <option value="female" <?php echo ($user_data['gender'] ?? '') === 'female' ? 'selected' : ''; ?>>Female</option>
                    </select>
                </div>
                <div>
                    <label class="form-label"><?php echo $translations[$lang]['email']; ?> *</label>
                    <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($user_data['email'] ?? ''); ?>" required class="form-input">
                </div>
                <div>
                    <label class="form-label"><?php echo $translations[$lang]['phone_number']; ?></label>
                    <input type="tel" id="phone_number" name="phone_number" value="<?php echo htmlspecialchars($user_data['phone_number'] ?? ''); ?>" class="form-input">
                </div>
                <div>
                    <label class="form-label"><?php echo $translations[$lang]['line_id']; ?></label>
                    <input type="text" id="line_id" name="line_id" value="<?php echo htmlspecialchars($user_data['line_id'] ?? ''); ?>" class="form-input">
                </div>
                <div>
                    <label class="form-label"><?php echo $translations[$lang]['date_of_birth']; ?></label>
                    <input type="date" id="dob" name="dob" value="<?php echo htmlspecialchars($user_data['dob'] ?? ''); ?>" class="form-input">
                </div>
                <div>
                    <label class="form-label"><?php echo $translations[$lang]['chinese_name']; ?></label>
                    <input type="text" id="chinese_name" name="chinese_name" value="<?php echo htmlspecialchars($user_data['chinese_name'] ?? ''); ?>" class="form-input">
                </div>
                <div>
                    <label class="form-label"><?php echo $translations[$lang]['default_language']; ?></label>
                    <select id="default_language" name="default_language" class="form-input">
                        <option value="en" <?php echo ($user_data['default_language'] ?? 'en') === 'en' ? 'selected' : ''; ?>><?php echo $translations[$lang]['english']; ?></option>
                        <option value="zh" <?php echo ($user_data['default_language'] ?? 'en') === 'zh' ? 'selected' : ''; ?>><?php echo $translations[$lang]['chinese']; ?></option>
                        <option value="ja" <?php echo ($user_data['default_language'] ?? 'en') === 'ja' ? 'selected' : ''; ?>><?php echo $translations[$lang]['japanese']; ?></option>
                    </select>
                </div>
            </div>
            <div>
                <label class="form-label"><?php echo $translations[$lang]['address']; ?></label>
                <textarea id="address" name="address" rows="3" class="form-input"><?php echo htmlspecialchars($user_data['address'] ?? ''); ?></textarea>
            </div>
            <div class="flex justify-end pt-2">
                <button type="submit" class="btn-primary"><?php echo $translations[$lang]['save_changes']; ?></button>
            </div>
        </form>
    </div>
</main>

<!-- Status Modal -->
<div id="status-modal" class="modal-overlay hidden" style="align-items:flex-start;padding-top:80px;">
    <div style="background:#111115;border:1px solid rgba(255,255,255,.08);border-radius:16px;width:100%;max-width:380px;padding:28px;text-align:center;">
        <div id="status-modal-content" class="mb-5 text-base font-medium"></div>
        <button id="close-status-modal" class="btn-primary px-8">OK</button>
    </div>
</div>

<!-- Crop Modal -->
<div id="crop-modal" class="modal-overlay hidden" style="align-items:flex-start;padding-top:40px;">
    <div style="background:#111115;border:1px solid rgba(255,255,255,.08);border-radius:16px;width:100%;max-width:680px;padding:28px;">
        <h3 class="text-white font-bold text-lg mb-5 text-center">Crop Profile Picture</h3>
        <div class="cropper-container mb-5">
            <img id="crop-image" src="" alt="Image to Crop" style="display:block;max-width:100%;height:auto;">
        </div>
        <div class="flex justify-center gap-3">
            <button id="crop-cancel" class="btn-ghost">Cancel</button>
            <button id="crop-apply" class="btn-primary">Crop & Select</button>
        </div>
    </div>
</div>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/cropperjs/1.5.12/cropper.min.js"></script>
    <?php echo member_lang_script_tags(); ?>
    <script>window.__memberDefaultLang = <?php echo json_encode($member_default_lang); ?>;</script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const profileForm = document.getElementById('profile-form');
            const profilePictureForm = document.getElementById('profile-picture-form');
            const statusModal = document.getElementById('status-modal');
            const statusModalContent = document.getElementById('status-modal-content');
            const closeStatusModal = document.getElementById('close-status-modal');
            const langEnBtn = document.getElementById('lang-en');
            const langZhBtn = document.getElementById('lang-zh');

            // Cropper elements
            const cropModal = document.getElementById('crop-modal');
            const cropImage = document.getElementById('crop-image');
            const cropContainer = document.getElementById('crop-container');
            const cropZoomIn = document.getElementById('crop-zoom-in');
            const cropZoomOut = document.getElementById('crop-zoom-out');
            const cropRotate = document.getElementById('crop-rotate');
            const cropCancel = document.getElementById('crop-cancel');
            const cropApply = document.getElementById('crop-apply');

            // Cropper state
            let cropper; // Variable to hold the Cropper instance
            let currentFile = null;
            let croppedImageBlob = null;

            const translations = <?php echo json_encode($translations); ?>;
            let currentLang = '<?php echo $lang; ?>';

            // Translate function to get text in current language
            function translate(key) {
                return translations[currentLang][key] || translations['en'][key] || key;
            }

            // Language switching (header preview: EN / 中文 only; ja via default language dropdown)
            function switchLanguage(lang) {
                currentLang = lang;
                
                if (lang === 'ja' && typeof MemberLang !== 'undefined') {
                    MemberLang.currentLang = 'ja';
                    MemberLang.updateLanguage();
                } else if (lang !== 'ja') {
                    document.querySelectorAll('.lang').forEach(element => {
                        if (element.dataset[`lang-${lang}`]) {
                            element.textContent = element.dataset[`lang-${lang}`];
                        }
                    });
                }
                
                // Update dynamic content that needs translation
                updateTranslatedContent();
                
                // Update button styles
                langEnBtn.className = lang === 'en' ? 'font-bold text-violet-400' : 'text-slate-600 hover:text-slate-400 font-medium';
                langZhBtn.className = lang === 'zh' ? 'font-bold text-violet-400' : 'text-slate-600 hover:text-slate-400 font-medium';
            }

            // Function to update dynamic content that needs translation
            function updateTranslatedContent() {
                // Update any dynamic content that might need translation
                // For example, error messages, success messages, etc.
                const statusMessages = document.querySelectorAll('[data-translate]');
                statusMessages.forEach(element => {
                    const key = element.dataset.translate;
                    if (key && translations[currentLang][key]) {
                        element.textContent = translations[currentLang][key];
                    }
                });
            }

            langEnBtn.addEventListener('click', () => switchLanguage('en'));
            langZhBtn.addEventListener('click', () => switchLanguage('zh'));

            // Initialize page with current language
            switchLanguage(currentLang);

            // Show status modal
            function showStatusModal(message, isSuccess = true) {
                const translatedMessage = translations[currentLang][message] || message;
                statusModalContent.innerHTML = `<p style="color:${isSuccess ? '#4ade80' : '#f87171'}">${isSuccess ? '✓ ' : '✗ '}${translatedMessage}</p>`;
                statusModal.classList.remove('hidden');
            }

            // Close status modal
            closeStatusModal.addEventListener('click', () => {
                statusModal.classList.add('hidden');
            });

            // Crop functionality
            function showCropModal(file) {
                currentFile = file;
                
                const reader = new FileReader();
                reader.onload = function(e) {
                    cropImage.src = e.target.result;
                    
                    // Destroy previous cropper instance if it exists
                    if (cropper) {
                        cropper.destroy();
                    }
                    
                    // Initialize Cropper.js
                    cropper = new Cropper(cropImage, {
                        aspectRatio: 1, // Force a square crop for profile pictures
                        viewMode: 1, // Restrict the crop box to not exceed the canvas
                        autoCropArea: 0.8, // Initial crop area (80% of image)
                        background: false, // Hide the grid background
                        zoomable: true,
                        scalable: true,
                        ready() {
                            // Show modal once cropper is ready
                            cropModal.classList.remove('hidden');
                        }
                    });
                };
                reader.readAsDataURL(file);
            }

            function hideCropModal() {
                cropModal.classList.add('hidden');
                if (cropper) {
                    cropper.destroy(); // Destroy Cropper instance
                    cropper = null;
                }
                currentFile = null;
                croppedImageBlob = null;
            }

            cropCancel.addEventListener('click', hideCropModal);

            cropApply.addEventListener('click', () => {
                if (cropper) {
                    // Get cropped canvas data as a Blob
                    cropper.getCroppedCanvas({
                        width: 256, // Desired width for the output image
                        height: 256, // Desired height for the output image
                        fillColor: '#fff' // Fill transparent areas with white
                    }).toBlob((blob) => {
                        croppedImageBlob = blob; // Store the blob for later upload
                        
                        // Create a new File object from the blob
                        const croppedFile = new File([blob], currentFile.name, {
                            type: currentFile.type,
                            lastModified: Date.now()
                        });
                        
                        // Upload the cropped file
                        uploadCroppedFile(croppedFile);
                        hideCropModal();
                    }, 'image/jpeg', 0.9); // Output as JPEG with 90% quality
                }
            });

            function uploadCroppedFile(file) {
                const formData = new FormData();
                formData.append('profile_picture', file);
                formData.append('action', 'upload_profile_picture');

                fetch('user_settings.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        showStatusModal(translations[currentLang]['profile_picture_updated'], true);
                        // Update the profile picture display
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
                    showStatusModal('general_error', false);
                });
            }

            // Profile form submission
            profileForm.addEventListener('submit', function(e) {
                e.preventDefault();
                
                const formData = new FormData(this);
                formData.append('action', 'update_profile');

                fetch('user_settings.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => {
                    return response.text();
                })
                .then(text => {
                    try {
                        const data = JSON.parse(text);
                        
                        if (data.success) {
                            showStatusModal(translations[currentLang]['profile_updated'], true);
                            localStorage.removeItem('preferredLang');
                            if (data.message.includes('successfully')) {
                                setTimeout(() => {
                                    window.location.reload();
                                }, 1500);
                            }
                        } else {
                            showStatusModal(data.message, false);
                        }
                    } catch (parseError) {
                        console.error('JSON parse error:', parseError);
                        showStatusModal('server_response_error', false);
                    }
                })
                .catch(error => {
                    console.error('Fetch error:', error);
                    showStatusModal('general_error', false);
                });
            });

            // Profile picture form submission
            profilePictureForm.addEventListener('submit', function(e) {
                e.preventDefault();
                
                const fileInput = document.getElementById('profile_picture');
                const file = fileInput.files[0];
                
                if (file) {
                    // Show crop modal instead of direct upload
                    showCropModal(file);
                } else {
                    showStatusModal('file_required', false);
                }
            });

            // Profile picture upload with compression
            const profilePictureInput = document.getElementById('profile_picture');
            if (profilePictureInput) {
                profilePictureInput.addEventListener('change', function(e) {
                    const file = e.target.files[0];
                    if (file) {
                        // Check file size (5MB = 5 * 1024 * 1024 bytes)
                        const maxSize = 5 * 1024 * 1024; // 5MB in bytes
                        if (file.size > maxSize) {
                            // Instead of rejecting, compress the image
                            console.log('Large file detected, compressing...');
                            compressImageForSettings(file, maxSize, (compressedFile) => {
                                if (compressedFile) {
                                    // Replace the file input with compressed file
                                    const dataTransfer = new DataTransfer();
                                    dataTransfer.items.add(compressedFile);
                                    profilePictureInput.files = dataTransfer.files;
                                    
                                    // Show compression success message
                                    showMessage(`${translate('compression_success')} Original: ${(file.size / 1024 / 1024).toFixed(2)}MB → Compressed: ${(compressedFile.size / 1024 / 1024).toFixed(2)}MB`, 'success');
                                } else {
                                    showMessage(translate('compression_failed'), 'error');
                                    this.value = '';
                                }
                            });
                            return;
                        }
                        
                        // File is already within size limit
                        showMessage(`Image selected: ${(file.size / 1024 / 1024).toFixed(2)}MB`, 'success');
                    }
                });
            }

            // Function to compress images for settings page
            function compressImageForSettings(file, maxSize, callback) {
                const canvas = document.createElement('canvas');
                const ctx = canvas.getContext('2d');
                const img = new Image();
                
                // Show compression loading message
                showMessage(translate('compressing_image'), 'info');
                
                img.onload = function() {
                    // Calculate new dimensions while maintaining aspect ratio
                    let { width, height } = img;
                    const maxDimension = 1200; // Maximum dimension for compression
                    
                    if (width > maxDimension || height > maxDimension) {
                        if (width > height) {
                            height = (height * maxDimension) / width;
                            width = maxDimension;
                        } else {
                            width = (width * maxDimension) / height;
                            height = maxDimension;
                        }
                    }
                    
                    // Set canvas dimensions
                    canvas.width = width;
                    canvas.height = height;
                    
                    // Draw and compress image
                    ctx.drawImage(img, 0, 0, width, height);
                    
                    // Try different quality levels to get under maxSize
                    let quality = 0.8;
                    
                    function tryCompression() {
                        canvas.toBlob((blob) => {
                            if (blob.size <= maxSize || quality <= 0.1) {
                                // Create a new file from the compressed blob
                                const compressedFile = new File([blob], file.name, {
                                    type: 'image/jpeg',
                                    lastModified: Date.now()
                                });
                                
                                console.log(`Original size: ${(file.size / 1024 / 1024).toFixed(2)}MB`);
                                console.log(`Compressed size: ${(blob.size / 1024 / 1024).toFixed(2)}MB`);
                                console.log(`Compression ratio: ${((1 - blob.size / file.size) * 100).toFixed(1)}%`);
                                
                                callback(compressedFile);
                            } else {
                                // Reduce quality and try again
                                quality -= 0.1;
                                tryCompression();
                            }
                        }, 'image/jpeg', quality);
                    }
                    
                    tryCompression();
                };
                
                img.onerror = function() {
                    console.error('Error loading image for compression');
                    callback(null);
                };
                
                // Load the image
                img.src = URL.createObjectURL(file);
            }
        });
    </script>
</body>
</html>
