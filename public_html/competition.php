<?php
// --- SERVER-SIDE SETUP ---

// Enable error display for debugging - REMOVE OR COMMENT OUT ONCE DEPLOYED TO PRODUCTION
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Include the session middleware for standardized session management
require_once "session_middleware.php";

// Include the database config
require_once "db_config.php";

// Require user to be logged in as member or competitor
requireLogin();

// Get current user information
$user_id = getCurrentUserId();
$user_name = getCurrentUserName();
$user_role = getCurrentUserRole();

// Initialize language from session or default to English
$lang = $_SESSION['lang'] ?? 'en';

// Handle language switching
if (isset($_GET['lang'])) {
    if ($_GET['lang'] == 'en' || $_GET['lang'] == 'zh') {
        $_SESSION['lang'] = $_GET['lang'];
        $lang = $_GET['lang'];
    }
}

// Fetch user profile details from database
$user_details = null;
$profile_picture_url = null;
$user_dob = null;
$user_age = null;
$user_age_division = null;

if ($user_id) {
    $sql = "SELECT first_name, last_name, profile_picture_url, dob, gender FROM users WHERE id = ?";
    if ($stmt = mysqli_prepare($link, $sql)) {
        mysqli_stmt_bind_param($stmt, "i", $user_id);
        if (mysqli_stmt_execute($stmt)) {
            $result = mysqli_stmt_get_result($stmt);
            $user_details = mysqli_fetch_assoc($result);
            if ($user_details) {
                $profile_picture_url = $user_details['profile_picture_url'];
                $user_dob = $user_details['dob'];
                
                // Calculate age and determine age division
                if ($user_dob) {
                    $dob_date = new DateTime($user_dob);
                    $today = new DateTime();
                    $user_age = $today->diff($dob_date)->y;
                    
                    // Determine age division based on birth year
                    $birth_year = (int)$dob_date->format('Y');
                    if ($birth_year >= 2020 && $birth_year <= 2021) {
                        $user_age_division = 'KID 1';
                    } elseif ($birth_year >= 2018 && $birth_year <= 2019) {
                        $user_age_division = 'KID 2';
                    } elseif ($birth_year >= 2016 && $birth_year <= 2017) {
                        $user_age_division = 'KID 3';
                    } elseif ($birth_year >= 2014 && $birth_year <= 2015) {
                        $user_age_division = 'KID 4';
                    } elseif ($birth_year >= 2012 && $birth_year <= 2013) {
                        $user_age_division = 'KID 5';
                    } elseif ($birth_year >= 2010 && $birth_year <= 2011) {
                        $user_age_division = 'KID 6';
                    } else {
                        $user_age_division = 'ADULT';
                    }
                }
            }
        }
        mysqli_stmt_close($stmt);
    }
}

// --- HTML & CLIENT-SIDE LOGIC BEGINS ---
?>
<!DOCTYPE html>
<html lang="<?php echo htmlspecialchars($lang); ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $lang == 'zh' ? '兒童巴西柔術錦標賽報名' : 'Kids BJJ Tournament Sign-Up'; ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Inter', sans-serif;
        }
        .form-container {
            background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
        }
        .card {
            background-color: white;
            border-radius: 1rem;
            box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04);
        }
        .form-input {
            transition: all 0.3s ease;
        }
        .form-input:focus {
            ring: 2px;
            ring-color: #3b82f6;
            border-color: #3b82f6;
        }
        .btn-primary {
            background-color: #3b82f6;
            color: white;
            transition: background-color 0.3s ease;
        }
        .btn-primary:hover {
            background-color: #2563eb;
        }
        .result-display {
            background-color: #f3f4f6;
            border-left: 4px solid #3b82f6;
        }
        .success-message {
            background-color: #d1fae5;
            border-left: 4px solid #10b981;
            color: #065f46;
        }
        .profile-picture {
            width: 80px;
            height: 80px;
            object-fit: cover;
            border-radius: 50%;
            border: 3px solid #e5e7eb;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
        }
    </style>
</head>
<body class="form-container min-h-screen flex items-center justify-center p-4">

    <div class="card w-full max-w-2xl p-8 space-y-6">
        <!-- Language Toggle -->
        <div class="flex justify-end space-x-2 mb-4">
            <a href="?lang=en" class="px-3 py-1 text-sm rounded-md <?php echo $lang == 'en' ? 'bg-blue-600 text-white' : 'bg-gray-200 text-gray-700'; ?>">EN</a>
            <a href="?lang=zh" class="px-3 py-1 text-sm rounded-md <?php echo $lang == 'zh' ? 'bg-blue-600 text-white' : 'bg-gray-200 text-gray-700'; ?>">中文</a>
        </div>

        <!-- Logo -->
        <div class="text-center">
            <!-- Replace 'logo.png' with the actual path to your logo file -->
            <img src="logo.png" alt="Logo" class="mx-auto h-12 w-auto" onerror="this.onerror=null;this.src='https://placehold.co/150x50/3b82f6/ffffff?text=Your+Logo';">
        </div>
        
        <!-- Header -->
        <div class="text-center">
            <h1 class="text-3xl md:text-4xl font-bold text-gray-800">
                <?php echo $lang == 'zh' ? '兒童巴西柔術錦標賽' : 'Kids BJJ Tournament'; ?>
            </h1>
            <p class="text-gray-600 mt-2">
                <?php echo $lang == 'zh' ? '報名表' : 'Sign-Up Form'; ?>
            </p>
            <p class="text-sm text-blue-600 mt-2">
                <?php echo $lang == 'zh' ? '歡迎回來，' : 'Welcome back, '; ?><?php echo htmlspecialchars($user_name); ?>!
            </p>
        </div>

        <!-- Competitor Profile Display (populated by PHP) -->
        <div class="p-6 bg-gray-50 rounded-lg">
            <div class="flex items-center space-x-4">
                <!-- Profile Picture -->
                <div class="flex-shrink-0">
                    <?php if ($profile_picture_url && file_exists($profile_picture_url)): ?>
                        <img src="<?php echo htmlspecialchars($profile_picture_url); ?>" 
                             alt="Profile Picture" 
                             class="profile-picture"
                             onerror="this.src='https://placehold.co/80x80/e2e8f0/333333?text=<?php echo urlencode(substr($user_details['first_name'] ?? 'U', 0, 1)); ?>'">
                    <?php else: ?>
                        <img src="https://placehold.co/80x80/e2e8f0/333333?text=<?php echo urlencode(substr($user_details['first_name'] ?? 'U', 0, 1)); ?>" 
                             alt="Default Profile" 
                             class="profile-picture">
                    <?php endif; ?>
                </div>
                
                <!-- Competitor Info -->
                <div class="flex-1">
                    <h2 class="text-sm font-medium text-gray-500">
                        <?php echo $lang == 'zh' ? '參賽者' : 'Competitor'; ?>
                    </h2>
                    <p id="competitorName" class="text-2xl font-semibold text-gray-800">
                        <?php 
                        if ($user_details) {
                            echo htmlspecialchars($user_details['first_name'] . ' ' . $user_details['last_name']);
                        } else {
                            echo htmlspecialchars($user_name);
                        }
                        ?>
                    </p>
                    <?php if ($user_details): ?>
                        <p class="text-sm text-gray-600 mt-1">
                            <?php echo htmlspecialchars($user_details['first_name']); ?> • 
                            <?php echo htmlspecialchars($user_details['last_name']); ?>
                        </p>
                        <?php if ($user_age_division): ?>
                            <p class="text-sm text-blue-600 mt-1 font-medium">
                                <?php echo $lang == 'zh' ? '年齡組別' : 'Age Division'; ?>: <?php echo htmlspecialchars($user_age_division); ?>
                            </p>
                        <?php endif; ?>
                        <?php if ($user_age !== null): ?>
                            <p class="text-sm text-gray-600 mt-1">
                                <?php echo $lang == 'zh' ? '年齡' : 'Age'; ?>: <?php echo $user_age; ?> <?php echo $lang == 'zh' ? '歲' : 'years old'; ?>
                            </p>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Competition Selection -->
        <div id="competitionSelection" class="space-y-4">
            <h3 class="text-lg font-semibold text-gray-800">
                <?php echo $lang == 'zh' ? '選擇比賽' : 'Select Competition'; ?>
            </h3>
            <div id="competitionsList" class="space-y-3">
                <!-- Competitions will be loaded here -->
            </div>
        </div>

        <!-- Form -->
        <form id="signupForm" class="space-y-6 hidden">
            <!-- Hidden competition ID field -->
            <input type="hidden" id="competitionId" name="competitionId">
            
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <!-- Birth Year -->
                <div>
                    <label for="birthYear" class="block text-sm font-medium text-gray-700">
                        <?php echo $lang == 'zh' ? '出生年份' : 'Birth Year'; ?>
                    </label>
                    <input type="number" id="birthYear" name="birthYear" min="1980" max="2021" required 
                           value="<?php echo $user_dob ? (int)date('Y', strtotime($user_dob)) : ''; ?>"
                           <?php echo $user_dob ? 'readonly' : ''; ?>
                           class="form-input mt-1 block w-full px-4 py-3 border border-gray-300 rounded-md focus:outline-none focus:ring-blue-500 focus:border-blue-500 <?php echo $user_dob ? 'bg-gray-100' : ''; ?>" 
                           placeholder="<?php echo $lang == 'zh' ? '例如：1983' : 'e.g., 1983'; ?>">
                    <?php if ($user_dob): ?>
                        <p class="text-sm text-gray-500 mt-1">
                            <?php echo $lang == 'zh' ? '年齡' : 'Age'; ?>: <?php echo $user_age; ?> <?php echo $lang == 'zh' ? '歲' : 'years old'; ?>
                        </p>
                        <p class="text-sm text-blue-600 mt-1">
                            <?php echo $lang == 'zh' ? '已從您的個人資料中自動填入' : 'Automatically filled from your profile'; ?>
                        </p>
                    <?php endif; ?>
                </div>

                <!-- Weight -->
                <div>
                    <label for="weight" class="block text-sm font-medium text-gray-700">
                        <?php echo $lang == 'zh' ? '體重 (公斤)' : 'Weight (kg)'; ?>
                    </label>
                    <input type="number" id="weight" name="weight" step="0.1" required class="form-input mt-1 block w-full px-4 py-3 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500" placeholder="<?php echo $lang == 'zh' ? '例如：25.5' : 'e.g., 25.5'; ?>">
                </div>

                <!-- Gender -->
                <div>
                    <label for="gender" class="block text-sm font-medium text-gray-700">
                        <?php echo $lang == 'zh' ? '性別 *' : 'Gender *'; ?>
                    </label>
                    <select id="gender" name="gender" required class="form-input mt-1 block w-full px-4 py-3 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500 bg-white">
                        <option value="" disabled selected>
                            <?php echo $lang == 'zh' ? '選擇性別' : 'Select gender'; ?>
                        </option>
                        <option value="male" <?php echo ($user_details && $user_details['gender'] === 'male') ? 'selected' : ''; ?>>
                            <?php echo $lang == 'zh' ? '男性' : 'Male'; ?>
                        </option>
                        <option value="female" <?php echo ($user_details && $user_details['gender'] === 'female') ? 'selected' : ''; ?>>
                            <?php echo $lang == 'zh' ? '女性' : 'Female'; ?>
                        </option>
                    </select>
                    <p class="text-sm text-gray-500 mt-1">
                        <?php echo $lang == 'zh' ? '您可以檢查並更改此選項' : 'You can check and change this option if needed'; ?>
                    </p>
                </div>


            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <!-- Age Division Selection -->
                <div>
                    <label for="ageDivision" class="block text-sm font-medium text-gray-700">
                        <?php echo $lang == 'zh' ? '年齡組別 *' : 'Age Division *'; ?>
                    </label>
                    <select id="ageDivision" name="ageDivision" required class="form-input mt-1 block w-full px-4 py-3 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500 bg-white">
                        <option value="" disabled selected>
                            <?php echo $lang == 'zh' ? '選擇年齡組別' : 'Select age division'; ?>
                        </option>
                        <option value="JUVENILE 16-17">JUVENILE 16-17 (2008-2009)</option>
                        <option value="ADULT 18">ADULT 18 (1996-2007)</option>
                        <option value="MASTER 30">MASTER 30 (1990-1995)</option>
                        <option value="MASTER 36">MASTER 36 (1985-1989)</option>
                        <option value="MASTER 41">MASTER 41 (1980-1984)</option>
                    </select>
                    <p class="text-sm text-gray-500 mt-1">
                        <?php echo $lang == 'zh' ? '您可以選擇任何符合條件的年齡組別' : 'You can select any age division you qualify for'; ?>
                    </p>
                </div>
                
                <!-- Belt Level -->
                <div>
                    <label for="belt" class="block text-sm font-medium text-gray-700">
                        <?php echo $lang == 'zh' ? '腰帶等級 *' : 'Belt Level *'; ?>
                    </label>
                    <select id="belt" name="belt" required class="form-input mt-1 block w-full px-4 py-3 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500 bg-white">
                        <option value="" disabled selected>
                            <?php echo $lang == 'zh' ? '選擇腰帶' : 'Select belt'; ?>
                        </option>
                        <!-- Belt options will be populated dynamically based on age -->
                    </select>
                </div>
            </div>
            
            <!-- Age Division Info -->
            <div id="ageDivisionInfo" class="bg-blue-50 border-l-4 border-blue-400 p-4 rounded-md hidden">
                <div class="flex">
                    <div class="flex-shrink-0">
                        <svg class="h-5 w-5 text-blue-400" viewBox="0 0 20 20" fill="currentColor">
                            <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd" />
                        </svg>
                    </div>
                    <div class="ml-3">
                        <h3 class="text-sm font-medium text-blue-800">
                            <?php echo $lang == 'zh' ? '年齡組別規則' : 'Age Division Rules'; ?>
                        </h3>
                        <div class="mt-2 text-sm text-blue-700">
                            <p><strong><?php echo $lang == 'zh' ? '成人及大師組：' : 'Adults & Masters:'; ?></strong> <?php echo $lang == 'zh' ? '可以參加其年齡組別或任何較年輕的組別' : 'Can compete in their age division or any younger division'; ?></p>
                            <p><strong><?php echo $lang == 'zh' ? '兒童：' : 'Kids:'; ?></strong> <?php echo $lang == 'zh' ? '可以參加其年齡組別或任何較年長的組別' : 'Can compete in their age division or any older division'; ?></p>
                            <p><strong><?php echo $lang == 'zh' ? '例如：' : 'Example:'; ?></strong> <?php echo $lang == 'zh' ? '42歲的人可以參加大師41組、大師36組、大師30組或成人18組' : 'A 42-year-old can compete in MASTER 41, MASTER 36, MASTER 30, or ADULT 18'; ?></p>
                        </div>
                    </div>
                </div>
            </div>
           
            <!-- Weight Class Display -->
            <div id="weightClassDisplay" class="result-display p-4 rounded-md hidden">
                <h3 class="font-semibold text-gray-800">
                    <?php echo $lang == 'zh' ? '計算出的體重級別' : 'Calculated Weight Class'; ?>
                </h3>
                <p id="weightClassText" class="text-blue-600 font-bold text-lg"></p>
            </div>

            <!-- Error Message -->
            <div id="errorMessage" class="bg-red-100 border-l-4 border-red-500 text-red-700 p-4 rounded-md hidden">
                <p id="errorText"></p>
            </div>

            <!-- Success Message -->
            <div id="successMessage" class="success-message p-4 rounded-md hidden">
                <p class="font-bold">
                    <?php echo $lang == 'zh' ? '報名完成！' : 'Registration Complete!'; ?>
                </p>
                <p id="successText"></p>
            </div>

            <!-- Submit Button -->
            <button type="submit" class="w-full btn-primary font-bold py-3 px-4 rounded-md focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500 text-lg">
                <?php echo $lang == 'zh' ? '確認報名' : 'Confirm Registration'; ?>
            </button>
        </form>
    </div>

    <script>
        // Language support
        const currentLang = '<?php echo $lang; ?>';
        const translations = {
            en: {
                selectAgeDivision: 'Select age division',
                selectBelt: 'Select belt',
                ageDivisionRules: 'Age Division Rules',
                adultsMasters: 'Adults & Masters: Can compete in their age division or any younger division',
                kids: 'Kids: Can compete in their age division or any older division',
                example: 'Example: A 42-year-old can compete in MASTER 41, MASTER 36, MASTER 30, or ADULT 18',
                calculatedWeightClass: 'Calculated Weight Class',
                confirmRegistration: 'Confirm Registration',
                registrationComplete: 'Registration Complete!',
                selectCompetitionFirst: 'Please select a competition first.',
                fillAllFields: 'Please fill in all required fields.',
                registrationFailed: 'Registration failed. Please try again.',
                networkError: 'Network error. Please check your connection and try again.',
                enterBirthYearFirst: 'Enter birth year first',
                registrationClosed: 'Registration for this competition is closed.',
                registrationClosedActive: 'This competition is currently active. Registration may be closed.'
            },
            zh: {
                selectAgeDivision: '選擇年齡組別',
                selectBelt: '選擇腰帶',
                ageDivisionRules: '年齡組別規則',
                adultsMasters: '成人及大師組：可以參加其年齡組別或任何較年輕的組別',
                kids: '兒童：可以參加其年齡組別或任何較年長的組別',
                example: '例如：42歲的人可以參加大師41組、大師36組、大師30組或成人18組',
                calculatedWeightClass: '計算出的體重級別',
                confirmRegistration: '確認報名',
                registrationComplete: '報名完成！',
                selectCompetitionFirst: '請先選擇比賽。',
                fillAllFields: '請填寫所有必填欄位。',
                registrationFailed: '報名失敗。請重試。',
                networkError: '網路錯誤。請檢查您的連線並重試。',
                enterBirthYearFirst: '請先輸入出生年份',
                registrationClosed: '此比賽的報名已截止。',
                registrationClosedActive: '此比賽目前正在進行中。報名可能已截止。'
            }
        };

        // Data for age divisions and weight classes (client-side)
        const divisions = {
            'KID 1': { years: [2020, 2021], belts: ['White', 'Grey'], weights: { 'ROOSTER': 17.7, 'LIGHT FEATHER': 20.0, 'FEATHER': 22.2, 'LIGHT': 24.5, 'MIDDLE': 26.8, 'MEDIUM HEAVY': Infinity } },
            'KID 2': { years: [2018, 2019], belts: ['White', 'Grey'], weights: { 'ROOSTER': 20.4, 'LIGHT FEATHER': 22.7, 'FEATHER': 27.2, 'LIGHT': 31.8, 'MIDDLE': 36.3, 'MEDIUM HEAVY': Infinity } },
            'KID 3': { years: [2016, 2017], belts: ['White', 'Grey'], weights: { 'ROOSTER': 22.7, 'LIGHT FEATHER': 27.2, 'FEATHER': 31.8, 'LIGHT': 36.3, 'MIDDLE': 40.8, 'MEDIUM HEAVY': 45.4, 'HEAVY': 49.9, 'SUPER HEAVY': Infinity } },
            'KID 4': { years: [2014, 2015], belts: ['White', 'Grey'], weights: { 'ROOSTER': 27.2, 'LIGHT FEATHER': 31.8, 'FEATHER': 36.3, 'LIGHT': 40.8, 'MIDDLE': 45.4, 'MEDIUM HEAVY': 49.9, 'HEAVY': 54.4, 'SUPER HEAVY': 59.0, 'ULTRA HEAVY': Infinity } },
            'KID 5': { years: [2012, 2013], belts: ['White', 'Grey'], weights: { 'ROOSTER': 31.8, 'LIGHT FEATHER': 37.6, 'FEATHER': 44.0, 'LIGHT': 50.3, 'MIDDLE': 56.7, 'MEDIUM HEAVY': 63.0, 'HEAVY': 69.4, 'SUPER HEAVY': 74.8, 'ULTRA HEAVY': Infinity } },
            'KID 6': { years: [2010, 2011], belts: ['White', 'Grey'], weights: { 'ROOSTER': 45.4, 'LIGHT FEATHER': 51.3, 'FEATHER': 57.2, 'LIGHT': 63.0, 'MIDDLE': 68.9, 'MEDIUM HEAVY': 74.8, 'HEAVY': 80.7, 'SUPER HEAVY': 86.6, 'ULTRA HEAVY': Infinity } }
        };
        
        // DOM Elements
        const competitorNameEl = document.getElementById('competitorName');
        const birthYearInput = document.getElementById('birthYear');
        const weightInput = document.getElementById('weight');
        const genderSelect = document.getElementById('gender');
        const ageDivisionSelect = document.getElementById('ageDivision');
        const beltSelect = document.getElementById('belt');
        const ageDivisionInfo = document.getElementById('ageDivisionInfo');
        const weightClassDisplay = document.getElementById('weightClassDisplay');
        const weightClassText = document.getElementById('weightClassText');
        const successMessage = document.getElementById('successMessage');
        const successText = document.getElementById('successText');
        const signupForm = document.getElementById('signupForm');
        const errorMessage = document.getElementById('errorMessage');
        const errorText = document.getElementById('errorText');
        const competitionSelection = document.getElementById('competitionSelection');
        const competitionsList = document.getElementById('competitionsList');
        const competitionIdInput = document.getElementById('competitionId');

        let selectedCompetition = null;

        // Function to get translated text
        function t(key) {
            return translations[currentLang]?.[key] || translations.en[key] || key;
        }

        // Load available competitions when page loads
        async function loadCompetitions() {
            try {
                const response = await fetch('get_competitions.php');
                const data = await response.json();
                
                if (data.success) {
                    displayCompetitions(data.competitions);
                } else {
                    showError(data.message || 'Failed to load competitions.');
                }
            } catch (error) {
                showError('Failed to load competitions. Please try again.');
                console.error('Error loading competitions:', error);
            }
        }

        // Display competitions in the selection area
        function displayCompetitions(competitions) {
            if (competitions.length === 0) {
                competitionsList.innerHTML = '<p class="text-gray-500 text-center py-4">No competitions available at this time.</p>';
                return;
            }

            competitionsList.innerHTML = '';
            competitions.forEach(competition => {
                const competitionCard = document.createElement('div');
                competitionCard.className = 'p-4 border border-gray-200 rounded-lg hover:border-blue-300 cursor-pointer transition-colors';
                // Determine status display
                let statusText = 'Open';
                let statusClass = 'bg-green-100 text-green-800';
                
                if (competition.status === 'active') {
                    statusText = 'Active';
                    statusClass = 'bg-blue-100 text-blue-800';
                } else if (!competition.is_registration_open) {
                    statusText = 'Closed';
                    statusClass = 'bg-red-100 text-red-800';
                }
                
                competitionCard.innerHTML = `
                    <div class="flex justify-between items-start">
                        <div>
                            <h4 class="font-semibold text-gray-800">${competition.name}</h4>
                            <p class="text-sm text-gray-600">${competition.location}</p>
                            <p class="text-sm text-gray-500">Date: ${new Date(competition.date).toLocaleDateString()}</p>
                            <p class="text-xs text-gray-500 mt-1">Status: ${competition.status.charAt(0).toUpperCase() + competition.status.slice(1)}</p>
                        </div>
                        <div class="text-right">
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium ${statusClass}">
                                ${statusText}
                            </span>
                            <p class="text-xs text-gray-500 mt-1">${competition.available_spots} spots left</p>
                        </div>
                    </div>
                    <div class="mt-3 pt-3 border-t border-gray-200">
                        <p class="text-sm text-gray-600">${competition.description}</p>
                        <p class="text-xs text-gray-500 mt-1">
                            ${competition.status === 'active' ? 'Competition is currently active' : `Registration deadline: ${new Date(competition.registration_deadline).toLocaleDateString()}`}
                        </p>
                    </div>
                `;
                
                competitionCard.addEventListener('click', () => selectCompetition(competition));
                competitionsList.appendChild(competitionCard);
            });
        }

        // Handle competition selection
        function selectCompetition(competition) {
            // Check if registration is allowed for this competition
            if (!competition.is_registration_open) {
                if (competition.status === 'active') {
                    showError(t('registrationClosedActive'));
                } else {
                    showError(t('registrationClosed'));
                }
                return;
            }
            
            selectedCompetition = competition;
            competitionIdInput.value = competition.id;
            
            // Show the registration form
            competitionSelection.classList.add('hidden');
            signupForm.classList.remove('hidden');
            
            // Update form title to show selected competition
            document.querySelector('h1').textContent = `Register for: ${competition.name}`;
        }

        // Show error message
        function showError(message) {
            errorText.textContent = message;
            errorMessage.classList.remove('hidden');
            setTimeout(() => {
                errorMessage.classList.add('hidden');
            }, 5000);
        }

        // Show success message
        function showSuccess(message) {
            successText.textContent = message;
            successMessage.classList.remove('hidden');
            errorMessage.classList.add('hidden');
        }

        // Initialize the form when page loads
        function initializeForm() {
            const birthYear = parseInt(birthYearInput.value);
            if (birthYear) {
                // Show age division info
                ageDivisionInfo.classList.remove('hidden');
                ageDivisionSelect.disabled = false;
                
                // Populate age division options based on birth year
                populateAgeDivisions(birthYear);
                
                // Pre-select appropriate age division based on birth year
                if (birthYear >= 1980 && birthYear <= 1984) {
                    ageDivisionSelect.value = 'MASTER 41';
                } else if (birthYear >= 1985 && birthYear <= 1989) {
                    ageDivisionSelect.value = 'MASTER 36';
                } else if (birthYear >= 1990 && birthYear <= 1995) {
                    ageDivisionSelect.value = 'MASTER 30';
                } else if (birthYear >= 1996 && birthYear <= 2007) {
                    ageDivisionSelect.value = 'ADULT 18';
                } else if (birthYear >= 2008 && birthYear <= 2009) {
                    ageDivisionSelect.value = 'JUVENILE 16-17';
                } else if (birthYear >= 2010 && birthYear <= 2011) {
                    ageDivisionSelect.value = 'KID 6';
                } else if (birthYear >= 2012 && birthYear <= 2013) {
                    ageDivisionSelect.value = 'KID 5';
                } else if (birthYear >= 2014 && birthYear <= 2015) {
                    ageDivisionSelect.value = 'KID 4';
                } else if (birthYear >= 2016 && birthYear <= 2017) {
                    ageDivisionSelect.value = 'KID 3';
                } else if (birthYear >= 2018 && birthYear <= 2019) {
                    ageDivisionSelect.value = 'KID 2';
                } else if (birthYear >= 2020 && birthYear <= 2021) {
                    ageDivisionSelect.value = 'KID 1';
                }
                
                // If weight is also available, calculate weight class
                const weight = parseFloat(weightInput.value);
                if (weight > 0) {
                    updateWeightClassDisplay();
                }
            }
        }

        // Populate age division options based on birth year
        // IMPORTANT: Adults (born 1996-2007) cannot compete in JUVENILE divisions
        // Only JUVENILE athletes (born 2008-2009) can compete in JUVENILE divisions
        function populateAgeDivisions(birthYear) {
            // Clear existing options
            ageDivisionSelect.innerHTML = '<option value="" disabled selected>' + t('selectAgeDivision') + '</option>';
            
            // Define age division options based on birth year
            if (birthYear >= 2010 && birthYear <= 2011) {
                // KID 6 - can compete in their age division or any older division
                addOption('KID 6', 'KID 6 (2010-2011)');
                addOption('JUVENILE 16-17', 'JUVENILE 16-17 (2008-2009)');
            } else if (birthYear >= 2012 && birthYear <= 2013) {
                // KID 5 - can compete in their age division or any older division
                addOption('KID 5', 'KID 5 (2012-2013)');
                addOption('KID 6', 'KID 6 (2010-2011)');
                addOption('JUVENILE 16-17', 'JUVENILE 16-17 (2008-2009)');
            } else if (birthYear >= 2014 && birthYear <= 2015) {
                // KID 4 - can compete in their age division or any older division
                addOption('KID 4', 'KID 4 (2014-2015)');
                addOption('KID 5', 'KID 5 (2012-2013)');
                addOption('KID 6', 'KID 6 (2010-2011)');
                addOption('JUVENILE 16-17', 'JUVENILE 16-17 (2008-2009)');
            } else if (birthYear >= 2016 && birthYear <= 2017) {
                // KID 3 - can compete in their age division or any older division
                addOption('KID 3', 'KID 3 (2016-2017)');
                addOption('KID 4', 'KID 4 (2014-2015)');
                addOption('KID 5', 'KID 5 (2012-2013)');
                addOption('KID 6', 'KID 6 (2010-2011)');
                addOption('JUVENILE 16-17', 'JUVENILE 16-17 (2008-2009)');
            } else if (birthYear >= 2018 && birthYear <= 2019) {
                // KID 2 - can compete in their age division or any older division
                addOption('KID 2', 'KID 2 (2018-2019)');
                addOption('KID 3', 'KID 3 (2016-2017)');
                addOption('KID 4', 'KID 4 (2014-2015)');
                addOption('KID 5', 'KID 5 (2012-2013)');
                addOption('KID 6', 'KID 6 (2010-2011)');
                addOption('JUVENILE 16-17', 'JUVENILE 16-17 (2008-2009)');
            } else if (birthYear >= 2020 && birthYear <= 2021) {
                // KID 1 - can compete in their age division or any older division
                addOption('KID 1', 'KID 1 (2020-2021)');
                addOption('KID 2', 'KID 2 (2018-2019)');
                addOption('KID 3', 'KID 3 (2016-2017)');
                addOption('KID 4', 'KID 4 (2014-2015)');
                addOption('KID 5', 'KID 5 (2012-2013)');
                addOption('KID 6', 'KID 6 (2010-2011)');
                addOption('JUVENILE 16-17', 'JUVENILE 16-17 (2008-2009)');
            } else if (birthYear >= 2008 && birthYear <= 2009) {
                // JUVENILE 16-17 - can only compete in their age division
                addOption('JUVENILE 16-17', 'JUVENILE 16-17 (2008-2009)');
            } else if (birthYear >= 1996 && birthYear <= 2007) {
                // Adults - can only compete in their age division (ADULT 18)
                // Adults cannot compete in JUVENILE divisions
                addOption('ADULT 18', 'ADULT 18 (1996-2007)');
            } else if (birthYear >= 1990 && birthYear <= 1995) {
                // MASTER 30 - can compete in their age division or any younger division
                addOption('MASTER 30', 'MASTER 30 (1990-1995)');
                addOption('ADULT 18', 'ADULT 18 (1996-2007)');
                addOption('JUVENILE 16-17', 'JUVENILE 16-17 (2008-2009)');
            } else if (birthYear >= 1985 && birthYear <= 1989) {
                // MASTER 36 - can compete in their age division or any younger division
                // But cannot compete in JUVENILE divisions (adults only)
                addOption('MASTER 36', 'MASTER 36 (1985-1989)');
                addOption('MASTER 30', 'MASTER 30 (1990-1995)');
                addOption('ADULT 18', 'ADULT 18 (1996-2007)');
            } else if (birthYear >= 1980 && birthYear <= 1984) {
                // MASTER 41 - can compete in their age division or any younger division
                // But cannot compete in JUVENILE divisions (adults only)
                addOption('MASTER 41', 'MASTER 41 (1980-1984)');
                addOption('MASTER 36', 'MASTER 36 (1985-1989)');
                addOption('MASTER 30', 'MASTER 30 (1990-1995)');
                addOption('ADULT 18', 'ADULT 18 (1996-2007)');
            }
            
            // Populate belt options based on age
            populateBeltOptions(birthYear);
        }
        
        // Populate belt options based on birth year
        function populateBeltOptions(birthYear) {
            // Clear existing options
            beltSelect.innerHTML = '<option value="" disabled selected>' + t('selectBelt') + '</option>';
            
            // Determine if this is a kid or adult based on birth year
            const isKid = birthYear >= 2010 && birthYear <= 2021;
            
            if (isKid) {
                // Kids can only have White and Grey belts
                addBeltOption('White', currentLang === 'zh' ? '白色' : 'White');
                addBeltOption('Grey', currentLang === 'zh' ? '灰色' : 'Grey');
            } else {
                // Adults can have all belt levels
                addBeltOption('White', currentLang === 'zh' ? '白色' : 'White');
                addBeltOption('Blue', currentLang === 'zh' ? '藍色' : 'Blue');
                addBeltOption('Purple', currentLang === 'zh' ? '紫色' : 'Purple');
                addBeltOption('Brown', currentLang === 'zh' ? '棕色' : 'Brown');
                addBeltOption('Black', currentLang === 'zh' ? '黑色' : 'Black');
            }
        }
        
        function addBeltOption(value, text) {
            const option = document.createElement('option');
            option.value = value;
            option.textContent = text;
            beltSelect.appendChild(option);
        }
        
        function addOption(value, text) {
            const option = document.createElement('option');
            option.value = value;
            option.textContent = text;
            ageDivisionSelect.appendChild(option);
        }
        
        // Weight class calculation based on weight, age division, and gender
        function findWeightClass(weight, ageDivision, gender) {
            if (!weight || !ageDivision || !gender) return 'N/A';
            
            // Define weight classes for each age division
            const weightClassMap = {
                'KID 1': {
                    male: [
                        { max: 17.7, name: 'ROOSTER (~17.7kg)' },
                        { max: 20.0, name: 'LIGHT FEATHER (~20.0kg)' },
                        { max: 22.2, name: 'FEATHER (~22.2kg)' },
                        { max: 24.5, name: 'LIGHT (~24.5kg)' },
                        { max: 26.8, name: 'MIDDLE (~26.8kg)' },
                        { max: 999, name: 'MEDIUM HEAVY (+26.8kg)' }
                    ],
                    female: [
                        { max: 17.7, name: 'ROOSTER (~17.7kg)' },
                        { max: 20.0, name: 'LIGHT FEATHER (~20.0kg)' },
                        { max: 22.2, name: 'FEATHER (~22.2kg)' },
                        { max: 24.5, name: 'LIGHT (~24.5kg)' },
                        { max: 26.8, name: 'MIDDLE (~26.8kg)' },
                        { max: 999, name: 'MEDIUM HEAVY (+26.8kg)' }
                    ]
                },
                'KID 2': {
                    male: [
                        { max: 20.4, name: 'ROOSTER (~20.4kg)' },
                        { max: 22.7, name: 'LIGHT FEATHER (~22.7kg)' },
                        { max: 27.2, name: 'FEATHER (~27.2kg)' },
                        { max: 31.8, name: 'LIGHT (~31.8kg)' },
                        { max: 36.3, name: 'MIDDLE (~36.3kg)' },
                        { max: 999, name: 'MEDIUM HEAVY (+36.3kg)' }
                    ],
                    female: [
                        { max: 20.4, name: 'ROOSTER (~20.4kg)' },
                        { max: 22.7, name: 'LIGHT FEATHER (~22.7kg)' },
                        { max: 27.2, name: 'FEATHER (~27.2kg)' },
                        { max: 31.8, name: 'LIGHT (~31.8kg)' },
                        { max: 36.3, name: 'MIDDLE (~36.3kg)' },
                        { max: 999, name: 'MEDIUM HEAVY (+36.3kg)' }
                    ]
                },
                'KID 3': {
                    male: [
                        { max: 22.7, name: 'ROOSTER (~22.7kg)' },
                        { max: 27.2, name: 'LIGHT FEATHER (~27.2kg)' },
                        { max: 31.8, name: 'FEATHER (~31.8kg)' },
                        { max: 36.3, name: 'LIGHT (~36.3kg)' },
                        { max: 40.8, name: 'MIDDLE (~40.8kg)' },
                        { max: 45.4, name: 'MEDIUM HEAVY (~45.4kg)' },
                        { max: 49.9, name: 'HEAVY (~49.9kg)' },
                        { max: 999, name: 'SUPER HEAVY (+49.9kg)' }
                    ],
                    female: [
                        { max: 22.7, name: 'ROOSTER (~22.7kg)' },
                        { max: 27.2, name: 'LIGHT FEATHER (~27.2kg)' },
                        { max: 31.8, name: 'FEATHER (~31.8kg)' },
                        { max: 36.3, name: 'LIGHT (~36.3kg)' },
                        { max: 40.8, name: 'MIDDLE (~40.8kg)' },
                        { max: 45.4, name: 'MEDIUM HEAVY (~45.4kg)' },
                        { max: 49.9, name: 'HEAVY (~49.9kg)' },
                        { max: 999, name: 'SUPER HEAVY (+49.9kg)' }
                    ]
                },
                'KID 4': {
                    male: [
                        { max: 27.2, name: 'ROOSTER (~27.2kg)' },
                        { max: 31.8, name: 'LIGHT FEATHER (~31.8kg)' },
                        { max: 36.3, name: 'FEATHER (~36.3kg)' },
                        { max: 40.8, name: 'LIGHT (~40.8kg)' },
                        { max: 45.4, name: 'MIDDLE (~45.4kg)' },
                        { max: 49.9, name: 'MEDIUM HEAVY (~49.9kg)' },
                        { max: 54.4, name: 'HEAVY (~54.4kg)' },
                        { max: 59.0, name: 'SUPER HEAVY (~59.0kg)' },
                        { max: 999, name: 'ULTRA HEAVY (+59.0kg)' }
                    ],
                    female: [
                        { max: 27.2, name: 'ROOSTER (~27.2kg)' },
                        { max: 31.8, name: 'LIGHT FEATHER (~31.8kg)' },
                        { max: 36.3, name: 'FEATHER (~36.3kg)' },
                        { max: 40.8, name: 'LIGHT (~40.8kg)' },
                        { max: 45.4, name: 'MIDDLE (~45.4kg)' },
                        { max: 49.9, name: 'MEDIUM HEAVY (~49.9kg)' },
                        { max: 54.4, name: 'HEAVY (~54.4kg)' },
                        { max: 59.0, name: 'SUPER HEAVY (~59.0kg)' },
                        { max: 999, name: 'ULTRA HEAVY (+59.0kg)' }
                    ]
                },
                'KID 5': {
                    male: [
                        { max: 31.8, name: 'ROOSTER (~31.8kg)' },
                        { max: 37.6, name: 'LIGHT FEATHER (~37.6kg)' },
                        { max: 44.0, name: 'FEATHER (~44.0kg)' },
                        { max: 50.3, name: 'LIGHT (~50.3kg)' },
                        { max: 56.7, name: 'MIDDLE (~56.7kg)' },
                        { max: 63.0, name: 'MEDIUM HEAVY (~63.0kg)' },
                        { max: 69.4, name: 'HEAVY (~69.4kg)' },
                        { max: 74.8, name: 'SUPER HEAVY (~74.8kg)' },
                        { max: 999, name: 'ULTRA HEAVY (+74.8kg)' }
                    ],
                    female: [
                        { max: 31.8, name: 'ROOSTER (~31.8kg)' },
                        { max: 37.6, name: 'LIGHT FEATHER (~37.6kg)' },
                        { max: 44.0, name: 'FEATHER (~44.0kg)' },
                        { max: 50.3, name: 'LIGHT (~50.3kg)' },
                        { max: 56.7, name: 'MIDDLE (~56.7kg)' },
                        { max: 63.0, name: 'MEDIUM HEAVY (~63.0kg)' },
                        { max: 69.4, name: 'HEAVY (~69.4kg)' },
                        { max: 74.8, name: 'SUPER HEAVY (~74.8kg)' },
                        { max: 999, name: 'ULTRA HEAVY (+74.8kg)' }
                    ]
                },
                'KID 6': {
                    male: [
                        { max: 45.4, name: 'ROOSTER (~45.4kg)' },
                        { max: 51.3, name: 'LIGHT FEATHER (~51.3kg)' },
                        { max: 57.2, name: 'FEATHER (~57.2kg)' },
                        { max: 63.0, name: 'LIGHT (~63.0kg)' },
                        { max: 68.9, name: 'MIDDLE (~68.9kg)' },
                        { max: 74.8, name: 'MEDIUM HEAVY (~74.8kg)' },
                        { max: 80.7, name: 'HEAVY (~80.7kg)' },
                        { max: 86.6, name: 'SUPER HEAVY (~86.6kg)' },
                        { max: 999, name: 'ULTRA HEAVY (+86.6kg)' }
                    ],
                    female: [
                        { max: 45.4, name: 'ROOSTER (~45.4kg)' },
                        { max: 51.3, name: 'LIGHT FEATHER (~51.3kg)' },
                        { max: 57.2, name: 'FEATHER (~57.2kg)' },
                        { max: 63.0, name: 'LIGHT (~63.0kg)' },
                        { max: 68.9, name: 'MIDDLE (~68.9kg)' },
                        { max: 74.8, name: 'MEDIUM HEAVY (~74.8kg)' },
                        { max: 80.7, name: 'HEAVY (~80.7kg)' },
                        { max: 86.6, name: 'SUPER HEAVY (~86.6kg)' },
                        { max: 999, name: 'ULTRA HEAVY (+86.6kg)' }
                    ]
                },
                'JUVENILE 16-17': {
                    male: [
                        { max: 54.4, name: 'ROOSTER (~54.4kg)' },
                        { max: 61.2, name: 'LIGHT FEATHER (~61.2kg)' },
                        { max: 68.0, name: 'FEATHER (~68.0kg)' },
                        { max: 74.8, name: 'LIGHT (~74.8kg)' },
                        { max: 81.6, name: 'MIDDLE (~81.6kg)' },
                        { max: 88.5, name: 'MEDIUM HEAVY (~88.5kg)' },
                        { max: 999, name: 'HEAVY (+88.5kg)' }
                    ],
                    female: [
                        { max: 47.6, name: 'ROOSTER (~47.6kg)' },
                        { max: 52.2, name: 'LIGHT FEATHER (~52.2kg)' },
                        { max: 59.0, name: 'FEATHER (~59.0kg)' },
                        { max: 65.8, name: 'LIGHT (~65.8kg)' },
                        { max: 72.6, name: 'MIDDLE (~72.6kg)' },
                        { max: 999, name: 'MEDIUM HEAVY (+72.6kg)' }
                    ]
                },
                'ADULT 18': {
                    male: [
                        { max: 57.6, name: 'ROOSTER (~57.6kg)' },
                        { max: 64.0, name: 'LIGHT FEATHER (~64.0kg)' },
                        { max: 70.0, name: 'FEATHER (~70.0kg)' },
                        { max: 76.0, name: 'LIGHT (~76.0kg)' },
                        { max: 82.1, name: 'MIDDLE (~82.1kg)' },
                        { max: 88.2, name: 'MEDIUM HEAVY (~88.2kg)' },
                        { max: 94.1, name: 'HEAVY (~94.1kg)' },
                        { max: 100.2, name: 'SUPER HEAVY (~100.2kg)' },
                        { max: 999, name: 'ULTRA HEAVY (+100.2kg)' }
                    ],
                    female: [
                        { max: 48.5, name: 'ROOSTER (~48.5kg)' },
                        { max: 54.4, name: 'LIGHT FEATHER (~54.4kg)' },
                        { max: 61.2, name: 'FEATHER (~61.2kg)' },
                        { max: 68.0, name: 'LIGHT (~68.0kg)' },
                        { max: 74.8, name: 'MIDDLE (~74.8kg)' },
                        { max: 81.6, name: 'MEDIUM HEAVY (~81.6kg)' },
                        { max: 999, name: 'HEAVY (+81.6kg)' }
                    ]
                },
                'MASTER 30': {
                    male: [
                        { max: 57.6, name: 'ROOSTER (~57.6kg)' },
                        { max: 64.0, name: 'LIGHT FEATHER (~64.0kg)' },
                        { max: 70.0, name: 'FEATHER (~70.0kg)' },
                        { max: 76.0, name: 'LIGHT (~76.0kg)' },
                        { max: 82.1, name: 'MIDDLE (~82.1kg)' },
                        { max: 88.2, name: 'MEDIUM HEAVY (~88.2kg)' },
                        { max: 94.1, name: 'HEAVY (~94.1kg)' },
                        { max: 100.2, name: 'SUPER HEAVY (~100.2kg)' },
                        { max: 999, name: 'ULTRA HEAVY (+100.2kg)' }
                    ],
                    female: [
                        { max: 48.5, name: 'ROOSTER (~48.5kg)' },
                        { max: 54.4, name: 'LIGHT FEATHER (~54.4kg)' },
                        { max: 61.2, name: 'FEATHER (~61.2kg)' },
                        { max: 68.0, name: 'LIGHT (~68.0kg)' },
                        { max: 74.8, name: 'MIDDLE (~74.8kg)' },
                        { max: 81.6, name: 'MEDIUM HEAVY (~81.6kg)' },
                        { max: 999, name: 'HEAVY (+81.6kg)' }
                    ]
                },
                'MASTER 36': {
                    male: [
                        { max: 57.6, name: 'ROOSTER (~57.6kg)' },
                        { max: 64.0, name: 'LIGHT FEATHER (~64.0kg)' },
                        { max: 70.0, name: 'FEATHER (~70.0kg)' },
                        { max: 76.0, name: 'LIGHT (~76.0kg)' },
                        { max: 82.1, name: 'MIDDLE (~82.1kg)' },
                        { max: 88.2, name: 'MEDIUM HEAVY (~88.2kg)' },
                        { max: 94.1, name: 'HEAVY (~94.1kg)' },
                        { max: 100.2, name: 'SUPER HEAVY (~100.2kg)' },
                        { max: 999, name: 'ULTRA HEAVY (+100.2kg)' }
                    ],
                    female: [
                        { max: 48.5, name: 'ROOSTER (~48.5kg)' },
                        { max: 54.4, name: 'LIGHT FEATHER (~54.4kg)' },
                        { max: 61.2, name: 'FEATHER (~61.2kg)' },
                        { max: 68.0, name: 'LIGHT (~68.0kg)' },
                        { max: 74.8, name: 'MIDDLE (~74.8kg)' },
                        { max: 81.6, name: 'MEDIUM HEAVY (~81.6kg)' },
                        { max: 999, name: 'HEAVY (+81.6kg)' }
                    ]
                },
                'MASTER 41': {
                    male: [
                        { max: 57.6, name: 'ROOSTER (~57.6kg)' },
                        { max: 64.0, name: 'LIGHT FEATHER (~64.0kg)' },
                        { max: 70.0, name: 'FEATHER (~70.0kg)' },
                        { max: 76.0, name: 'LIGHT (~76.0kg)' },
                        { max: 82.1, name: 'MIDDLE (~82.1kg)' },
                        { max: 88.2, name: 'MEDIUM HEAVY (~88.2kg)' },
                        { max: 94.1, name: 'HEAVY (~94.1kg)' },
                        { max: 100.2, name: 'SUPER HEAVY (~100.2kg)' },
                        { max: 999, name: 'ULTRA HEAVY (+100.2kg)' }
                    ],
                    female: [
                        { max: 48.5, name: 'ROOSTER (~48.5kg)' },
                        { max: 54.4, name: 'LIGHT FEATHER (~54.4kg)' },
                        { max: 61.2, name: 'FEATHER (~61.2kg)' },
                        { max: 68.0, name: 'LIGHT (~68.0kg)' },
                        { max: 74.8, name: 'MIDDLE (~74.8kg)' },
                        { max: 81.6, name: 'MEDIUM HEAVY (~81.6kg)' },
                        { max: 999, name: 'HEAVY (+81.6kg)' }
                    ]
                }
            };
            
            // Get weight classes for the selected age division
            const divisionClasses = weightClassMap[ageDivision];
            if (!divisionClasses) return 'N/A';
            
            // Use the selected gender to determine which weight classes to use
            const weightClasses = divisionClasses[gender] || divisionClasses.male;
            
            // Find the appropriate weight class
            for (const weightClass of weightClasses) {
                if (weight <= weightClass.max) {
                    return weightClass.name;
                }
            }
            
            // If weight is above all classes, return the highest + class
            return weightClasses[weightClasses.length - 1].name;
        }

        function updateWeightClassDisplay() {
            const weight = parseFloat(weightInput.value);
            const ageDivision = ageDivisionSelect.value;
            const gender = genderSelect.value;
            
            if (weight > 0 && ageDivision && gender) {
                const weightClass = findWeightClass(weight, ageDivision, gender);
                weightClassText.textContent = weightClass;
                weightClassDisplay.classList.remove('hidden');
            } else {
                weightClassDisplay.classList.add('hidden');
            }
        }

        birthYearInput.addEventListener('input', () => {
            const year = parseInt(birthYearInput.value);
            if (year >= 1980 && year <= 2021) {
                // Show age division info and enable age division selection
                ageDivisionInfo.classList.remove('hidden');
                ageDivisionSelect.disabled = false;
                
                // Populate age division options based on birth year
                populateAgeDivisions(year);
                
                // Pre-select appropriate age division based on birth year
                if (year >= 1980 && year <= 1984) {
                    ageDivisionSelect.value = 'MASTER 41';
                } else if (year >= 1985 && year <= 1989) {
                    ageDivisionSelect.value = 'MASTER 36';
                } else if (year >= 1990 && year <= 1995) {
                    ageDivisionSelect.value = 'MASTER 30';
                } else if (year >= 1996 && year <= 2007) {
                    ageDivisionSelect.value = 'ADULT 18';
                } else if (year >= 2008 && year <= 2009) {
                    ageDivisionSelect.value = 'JUVENILE 16-17';
                } else if (year >= 2010 && year <= 2011) {
                    ageDivisionSelect.value = 'KID 6';
                } else if (year >= 2012 && year <= 2013) {
                    ageDivisionSelect.value = 'KID 5';
                } else if (year >= 2014 && year <= 2015) {
                    ageDivisionSelect.value = 'KID 4';
                } else if (year >= 2016 && year <= 2017) {
                    ageDivisionSelect.value = 'KID 3';
                } else if (year >= 2018 && year <= 2019) {
                    ageDivisionSelect.value = 'KID 2';
                } else if (year >= 2020 && year <= 2021) {
                    ageDivisionSelect.value = 'KID 1';
                }
            } else {
                ageDivisionInfo.classList.add('hidden');
                ageDivisionSelect.disabled = true;
                // Clear age division options
                ageDivisionSelect.innerHTML = '<option value="" disabled selected>' + t('enterBirthYearFirst') + '</option>';
                // Clear belt options
                beltSelect.innerHTML = '<option value="" disabled selected>' + t('selectBelt') + '</option>';
            }
            updateWeightClass();
        });

        weightInput.addEventListener('input', updateWeightClassDisplay);
        genderSelect.addEventListener('change', updateWeightClassDisplay);
        ageDivisionSelect.addEventListener('change', updateWeightClassDisplay);
        
        function updateWeightClass() {
            updateWeightClassDisplay();
        }

        // Handle form submission
        signupForm.addEventListener('submit', async function(event) {
            event.preventDefault();
            
            // Hide any existing messages
            errorMessage.classList.add('hidden');
            successMessage.classList.add('hidden');
            
            // Validate form
            if (!selectedCompetition) {
                showError(t('selectCompetitionFirst'));
                return;
            }
            
            if (!birthYearInput.value || !weightInput.value || !ageDivisionSelect.value || !beltSelect.value || !genderSelect.value) {
                showError(t('fillAllFields'));
                return;
            }
            
            // Additional validation: Ensure adults cannot compete in JUVENILE divisions
            const birthYear = parseInt(birthYearInput.value);
            const ageDivision = ageDivisionSelect.value;
            
            if (ageDivision === 'JUVENILE 16-17' && birthYear <= 2007) {
                showError('Adults cannot compete in Juvenile divisions. Please select an appropriate age division.');
                return;
            }
            
            // Prepare form data
            const formData = new FormData();
            formData.append('competition_id', selectedCompetition.id);
            formData.append('user_id', <?php echo $user_id; ?>); // Add user_id from PHP session
            formData.append('birth_year', birthYearInput.value);
            formData.append('weight', weightInput.value);
            formData.append('gender', genderSelect.value);
            formData.append('belt_level', beltSelect.value);
            formData.append('age_division', ageDivisionSelect.value);
            formData.append('weight_class', weightClassText.textContent);
            
            try {
                // Submit registration
                const response = await fetch('competition_handler.php', {
                    method: 'POST',
                    body: formData
                });
                
                const result = await response.json();
                
                if (result.success) {
                    showSuccess(`${competitorNameEl.textContent} has been successfully registered for ${selectedCompetition.name}!`);
                    
                    // Reset form and return to competition selection
                    setTimeout(() => {
                        signupForm.reset();
                        signupForm.classList.add('hidden');
                        competitionSelection.classList.remove('hidden');
                        document.querySelector('h1').textContent = 'Kids BJJ Tournament Sign-Up';
                        
                        // Reset displays
                        ageDivisionInfo.classList.add('hidden');
                        weightClassDisplay.classList.add('hidden');
                        ageDivisionSelect.disabled = true;
                        
                        // Reload competitions to update available spots
                        loadCompetitions();
                    }, 3000);
                } else {
                    showError(result.message || t('registrationFailed'));
                }
            } catch (error) {
                showError(t('networkError'));
                console.error('Registration error:', error);
            }
        });

        // Initialize when page loads
        document.addEventListener('DOMContentLoaded', function() {
            loadCompetitions();
            
            // If user has a birth year, initialize the form automatically
            if (birthYearInput.value) {
                initializeForm();
                // Pre-populate belt options based on age
                const birthYear = parseInt(birthYearInput.value);
                if (birthYear >= 1980 && birthYear <= 2021) {
                    populateBeltOptions(birthYear);
                }
            } else {
                // Disable age division and belt selection until birth year is entered
                ageDivisionSelect.disabled = true;
                beltSelect.disabled = true;
            }
        });

        // Also initialize if the birth year input already has a value (for pre-populated fields)
        if (birthYearInput.value) {
            initializeForm();
            const birthYear = parseInt(birthYearInput.value);
            if (birthYear >= 1980 && birthYear <= 2021) {
                populateBeltOptions(birthYear);
            }
        }
    </script>
</body>
</html>
