<?php
// Turn on error reporting for debugging
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Include the database configuration from the current directory.
// This assumes db_config.php is in the same folder.
require_once "./db_config.php";

// Start the session.
session_start();

// --- LANGUAGE HANDLING ---
$translations = [
    'en' => [
        'portal_title' => 'Family Portal',
        'logout' => 'Logout',
        'welcome' => 'Welcome, ',
        'manage_accounts_text' => "Manage your family's accounts and bookings here.",
        'your_family' => 'Your Family',
        'no_members_found' => 'No family members found. Please contact an administrator to link your family accounts.',
        'member_type' => 'Member Type:',
        'manage_account' => 'Manage Account',
        'profile_pic_alt' => 'Profile Picture',
        'fallback_avatar_alt' => 'Fallback Avatar',
        'cct_title' => 'Kids CCT',
        'cct_blurb' => 'Invitation-only competition training for dedicated youth athletes. Review the rules and request entry.',
        'cct_cta' => 'Open Kids CCT'
    ],
    'zh' => [
        'portal_title' => '家庭门户',
        'logout' => '登出',
        'welcome' => '欢迎, ',
        'manage_accounts_text' => '在此处管理您家人的账户和预订。',
        'your_family' => '您的家人',
        'no_members_found' => '未找到家人。请联系管理员以链接您的家庭账户。',
        'member_type' => '会员类型:',
        'manage_account' => '管理账户',
        'profile_pic_alt' => '头像',
        'fallback_avatar_alt' => '默认头像',
        'cct_title' => 'Kids CCT',
        'cct_blurb' => '專為最投入的青少年選手所設的受邀者限定比賽訓練。請閱讀規則並申請加入。',
        'cct_cta' => '前往 Kids CCT'
    ]
];

// Determine the language
if (isset($_GET['lang']) && array_key_exists($_GET['lang'], $translations)) {
    $_SESSION['lang'] = $_GET['lang'];
} elseif (!isset($_SESSION['lang'])) {
    // Detect browser language if no session language is set
    $browser_lang = substr($_SERVER['HTTP_ACCEPT_LANGUAGE'], 0, 2);
    $_SESSION['lang'] = in_array($browser_lang, ['zh']) ? 'zh' : 'en';
}
$lang = $_SESSION['lang'];

// Check if the user is logged in AND has the 'parent' role.
if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true || $_SESSION["role"] !== 'parent') {
    header("location: login.php");
    exit;
}

// Get the current user's ID to fetch their family members.
$parent_user_id = $_SESSION["id"];

// --- Fetch Family Members ---
// Now also fetching the profile_picture_url
$family_members = [];
$sql = "SELECT id, first_name, last_name, member_type, profile_picture_url FROM users WHERE parent_id = ?";

if ($stmt = mysqli_prepare($link, $sql)) {
    mysqli_stmt_bind_param($stmt, "i", $parent_user_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    while ($row = mysqli_fetch_assoc($result)) {
        $row['full_name'] = $row['first_name'] . ' ' . $row['last_name'];
        $family_members[] = $row;
    }
    mysqli_stmt_close($stmt);
}

mysqli_close($link);

// Get the current URL with existing query parameters
$current_url = htmlspecialchars($_SERVER['PHP_SELF']);
$query_params = $_GET;
unset($query_params['lang']);
$query_string = http_build_query($query_params);
$separator = empty($query_string) ? '?' : '&';
?>
 
<!DOCTYPE html>
<html lang="<?php echo $lang; ?>">
<head>
    <meta charset="UTF-8">
    <?php include 'google_analytics.php'; ?>
    <title>Family Dashboard - Catch Jiu Jitsu</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="icon" href="/favicon.png" type="image/png">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;900&display=swap" rel="stylesheet">
    <style> 
        body { font-family: 'Inter', sans-serif; }
        .profile-picture {
            width: 80px;
            height: 80px;
            object-fit: cover;
            border-radius: 50%;
            border: 3px solid #e5e7eb;
        }
        
        /* Ensure instant modal display */
        #qr-modal {
            transition: none !important;
        }
        
        /* Instant button feedback */
        #mobile-qr-btn:active {
            transform: scale(0.95);
        }
    </style>
</head>
<body class="bg-gray-100">

    <!-- Header -->
    <nav class="bg-white shadow-md">
        <div class="container mx-auto px-6 py-4 flex justify-between items-center">
            <span class="font-bold text-xl text-gray-800"><?php echo $translations[$lang]['portal_title']; ?></span>
            <div class="flex items-center space-x-4">
                <!-- Language Toggle -->
                <div class="text-gray-600">
                    <a href="<?php echo $current_url . ($query_string ? '?' . $query_string : '') . ($separator) . 'lang=en'; ?>" class="hover:text-blue-600 <?php echo $lang === 'en' ? 'font-bold' : ''; ?>">EN</a> |
                    <a href="<?php echo $current_url . ($query_string ? '?' . $query_string : '') . ($separator) . 'lang=zh'; ?>" class="hover:text-blue-600 <?php echo $lang === 'zh' ? 'font-bold' : ''; ?>">中</a>
                </div>
                <a href="../logout.php" class="bg-purple-600 text-white font-bold py-2 px-4 rounded-lg hover:bg-purple-700 transition">
                    <?php echo $translations[$lang]['logout']; ?>
                </a>
            </div>
        </div>
    </nav>

    <!-- Page Content -->
    <div class="container mx-auto px-6 py-12">
        <h1 class="text-4xl font-black text-gray-800"><?php echo $translations[$lang]['welcome'] . htmlspecialchars($_SESSION["full_name"]); ?>!</h1>
        <p class="mt-2 text-lg text-gray-600"><?php echo $translations[$lang]['manage_accounts_text']; ?></p>

        <a href="cct.php" class="mt-8 block bg-slate-950 text-white p-8 rounded-2xl shadow-lg hover:bg-slate-800 transition">
            <p class="text-xs uppercase tracking-[0.25em] text-amber-400 font-semibold">Catch Comp Team</p>
            <h2 class="text-2xl font-black mt-2"><?php echo $translations[$lang]['cct_title']; ?></h2>
            <p class="mt-2 text-slate-300"><?php echo $translations[$lang]['cct_blurb']; ?></p>
            <span class="mt-4 inline-block bg-amber-400 text-slate-950 font-bold py-2 px-4 rounded-lg"><?php echo $translations[$lang]['cct_cta']; ?></span>
        </a>

        <!-- Mobile QR Code Button -->
        <div class="md:hidden mt-8 mb-6">
                                    <button id="mobile-qr-btn" class="w-full bg-gradient-to-r from-green-500 to-green-600 text-white font-bold py-4 px-6 rounded-xl hover:from-green-600 hover:to-green-700 active:scale-95 shadow-lg flex items-center justify-center space-x-3">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01M12 12h4.01M16 20h4M4 12h4m12 0h.01M5 8h2a1 1 0 001-1V6a1 1 0 00-1-1H5a1 1 0 00-1 1v1a1 1 0 001 1zm12 0h2a1 1 0 001-1V6a1 1 0 00-1-1h-2a1 1 0 00-1 1v1a1 1 0 001 1zM5 20h2a1 1 0 001-1v-1a1 1 0 00-1-1H5a1 1 0 00-1 1v1a1 1 0 001 1z"></path>
                </svg>
                <span class="lang" data-lang-en="Show QR Code for Check-in" data-lang-zh="顯示簽到QR碼">Show QR Code for Check-in</span>
            </button>
        </div>

        <!-- Family Members Section -->
        <div class="mt-8">
            <h2 class="text-2xl font-bold text-gray-800"><?php echo $translations[$lang]['your_family']; ?></h2>
            <div class="mt-4 grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                <?php if (empty($family_members)): ?>
                    <p class="text-gray-600"><?php echo $translations[$lang]['no_members_found']; ?></p>
                <?php else: ?>
                    <?php foreach ($family_members as $member): ?>
                        <div class="bg-white p-8 rounded-2xl shadow-lg flex items-center space-x-6">
                            <!-- Profile Picture -->
                            <?php 
                                $profile_pic_path = !empty($member['profile_picture_url']) 
                                    // CORRECTED: Use the path directly from the database.
                                    ? htmlspecialchars($member['profile_picture_url'])
                                    : 'https://placehold.co/80x80/E5E7EB/A9A9A9?text=👤';
                            ?>
                            <img src="<?php echo $profile_pic_path; ?>" 
                                 alt="<?php echo $translations[$lang]['profile_pic_alt']; ?>" 
                                 class="profile-picture">

                            <div class="flex-grow">
                                <h3 class="text-xl font-bold text-gray-800"><?php echo htmlspecialchars($member['full_name']); ?></h3>
                                <p class="text-gray-600 mt-1">
                                    <span class="font-semibold"><?php echo $translations[$lang]['member_type']; ?></span> <?php echo htmlspecialchars($member['member_type']); ?>
                                </p>
                                <!-- This button would link to a page to manage a specific child's account -->
                                <a href="manage_child.php?id=<?php echo $member['id']; ?>" class="mt-4 inline-block bg-blue-600 text-white font-bold py-2 px-4 rounded-lg text-center hover:bg-blue-700 transition">
                                    <?php echo $translations[$lang]['manage_account']; ?>
                                </a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- QR Code Modal for Mobile -->
    <div id="qr-modal" class="fixed inset-0 bg-black bg-opacity-50 hidden z-50 flex items-center justify-center">
        <div class="bg-white rounded-2xl p-8 max-w-sm w-full mx-4 relative">
            <button id="close-qr-modal" class="absolute top-4 right-4 text-gray-500 hover:text-gray-700 text-2xl">&times;</button>
            <h4 class="text-lg font-bold text-gray-800 mb-4 text-center lang" data-lang-en="Your QR Code" data-lang-zh="您的QR碼">Your QR Code</h4>
            
            <div class="text-center">
                <div id="qr-expanded" class="flex justify-center mb-4">
                    <img src="generate_qr.php?card=<?php echo urlencode($parent_user_id); ?>" alt="Expanded QR Code" class="border-2 border-gray-200 rounded-lg p-4 bg-white" style="width: 250px; height: 250px;">
                </div>
                <p class="text-sm text-gray-500 text-center lang" data-lang-en="Show this QR code at the front desk for check-in" data-lang-zh="在前台出示此QR碼進行簽到">Show this QR code at the front desk for check-in</p>
            </div>
        </div>
    </div>

    <script>
        // Mobile QR Code Button Functionality - Optimized for instant response
        const mobileQrBtn = document.getElementById('mobile-qr-btn');
        const qrModal = document.getElementById('qr-modal');
        if (mobileQrBtn && qrModal) {
            mobileQrBtn.addEventListener('click', function() {
                // Instant modal display - no delays
                qrModal.classList.remove('hidden');
                document.body.style.overflow = 'hidden';
            });
        }

        // QR Modal functionality
        const qrModal = document.getElementById('qr-modal');
        const closeQrModal = document.getElementById('close-qr-modal');
        
        if (closeQrModal && qrModal) {
            closeQrModal.addEventListener('click', function() {
                qrModal.classList.add('hidden');
                document.body.style.overflow = 'auto';
            });
            
            // Close modal when clicking outside
            qrModal.addEventListener('click', function(e) {
                if (e.target === qrModal) {
                    qrModal.classList.add('hidden');
                    document.body.style.overflow = 'auto';
                }
            });
            
            // Close modal with Escape key
            document.addEventListener('keydown', function(e) {
                if (e.key === 'Escape' && !qrModal.classList.contains('hidden')) {
                    qrModal.classList.add('hidden');
                    document.body.style.overflow = 'auto';
                }
            });
        }
    </script>
</body>
</html>
