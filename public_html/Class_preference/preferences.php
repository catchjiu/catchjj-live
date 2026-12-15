<?php
// Start session
session_start();

// Include database configuration
require_once __DIR__ . '/../db_config.php';
require_once __DIR__ . '/../session_manager.php';

// Check if user is logged in
if (!isLoggedIn()) {
    header('Location: login.php');
    exit;
}

$user_id = $_SESSION['id'];
$user_name = $_SESSION['full_name'];
$user_role = $_SESSION['role'] ?? 'member';

// Check if user is admin or coach
$is_admin = in_array($user_role, ['admin', 'coach']);

// Get user's default language
$user_language = 'en';
$sql_lang = "SELECT default_language FROM users WHERE id = ?";
if ($stmt_lang = mysqli_prepare($link, $sql_lang)) {
    mysqli_stmt_bind_param($stmt_lang, "i", $user_id);
    mysqli_stmt_execute($stmt_lang);
    $result_lang = mysqli_stmt_get_result($stmt_lang);
    if ($row_lang = mysqli_fetch_assoc($result_lang)) {
        $user_language = $row_lang['default_language'] ?? 'en';
    }
    mysqli_stmt_close($stmt_lang);
}

// Get existing preferences
$preferences = null;
$sql = "SELECT monday_time, tuesday_time, thursday_time FROM class_preferences WHERE user_id = ?";
if ($stmt = mysqli_prepare($link, $sql)) {
    mysqli_stmt_bind_param($stmt, "i", $user_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    if ($row = mysqli_fetch_assoc($result)) {
        $preferences = $row;
    }
    mysqli_stmt_close($stmt);
}
?>
<!DOCTYPE html>
<html lang="en" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Class Preferences - Catch Jiu Jitsu</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <link rel="icon" href="/favicon.png" type="image/png">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;900&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Inter', sans-serif; }
        .preference-bg {
            background-color: #f3f4f6;
            background-image:
                radial-gradient(at 47% 33%, hsl(200.00, 0%, 100%) 0, transparent 59%),
                radial-gradient(at 82% 65%, hsl(215.00, 70%, 85%) 0, transparent 55%);
        }
    </style>
</head>
<body class="bg-gray-50 preference-bg">

    <!-- Header -->
    <nav class="bg-white/80 backdrop-blur-md shadow-sm fixed top-0 left-0 right-0 z-40">
        <div class="container mx-auto px-4">
            <div class="flex justify-between items-center h-20">
                <a href="../index.html" class="flex items-center space-x-2">
                    <img src="../logo.png" alt="Catch Jiu Jitsu Logo" class="h-12 w-12" onerror="this.onerror=null;this.src='https://placehold.co/48x48/e0e0e0/333333?text=Logo';">
                    <span class="font-bold text-xl text-gray-800 lang" data-lang-en="Class Preference" data-lang-zh="課程時間偏好">Class Preference</span>
                </a>
                <div class="flex items-center space-x-4">
                    <span class="text-gray-600 text-sm">
                        <span class="lang" data-lang-en="Welcome, " data-lang-zh="歡迎，">Welcome, </span><?php echo htmlspecialchars($user_name); ?>
                    </span>
                    <a href="logout.php" class="text-gray-600 hover:text-blue-600 px-3 py-2 rounded-md text-sm font-medium lang" data-lang-en="Logout" data-lang-zh="登出">Logout</a>
                    <div id="lang-switcher-desktop" class="pl-4 flex items-center space-x-2 text-sm border-l border-gray-300">
                        <button id="lang-en-desktop" class="font-bold text-blue-600">EN</button>
                        <span class="text-gray-300">|</span>
                        <button id="lang-zh-desktop" class="font-normal text-gray-500 hover:text-blue-600">中文</button>
                    </div>
                </div>
            </div>
        </div>
    </nav>

    <!-- Main Content -->
    <div class="min-h-screen flex flex-col items-center justify-center pt-24 pb-12 px-4">
        <div class="w-full max-w-4xl">
            <div class="bg-white rounded-2xl shadow-2xl p-8 md:p-10 mb-6">
                <div class="text-center mb-8">
                    <h1 class="text-3xl md:text-4xl font-black text-gray-800 tracking-tight lang" data-lang-en="Class Time Preferences" data-lang-zh="課程時間偏好">Class Time Preferences</h1>
                    <p class="mt-2 text-gray-500 lang" data-lang-en="Select your preferred class times for each day." data-lang-zh="選擇您每天偏好的課程時間。">Select your preferred class times for each day.</p>
                </div>

                <!-- Success/Error Messages -->
                <div id="success-message" class="hidden bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded-lg relative mb-6" role="alert">
                    <span class="block sm:inline"></span>
                </div>
                <div id="error-message" class="hidden bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded-lg relative mb-6" role="alert">
                    <span class="block sm:inline"></span>
                </div>

                <!-- Preferences Form -->
                <form id="preferences-form" class="space-y-6">
                    <!-- Monday -->
                    <div class="border border-gray-200 rounded-lg p-6">
                        <h3 class="text-lg font-bold text-gray-800 mb-4 lang" data-lang-en="Monday" data-lang-zh="星期一">Monday</h3>
                        <div class="flex space-x-4">
                            <label class="flex items-center space-x-2 cursor-pointer">
                                <input type="radio" name="monday_time" value="19:00" class="w-4 h-4 text-purple-600 focus:ring-purple-500" 
                                    <?php echo (isset($preferences['monday_time']) && $preferences['monday_time'] === '19:00') ? 'checked' : ''; ?>>
                                <span class="text-gray-700 font-medium">19:00</span>
                            </label>
                            <label class="flex items-center space-x-2 cursor-pointer">
                                <input type="radio" name="monday_time" value="19:30" class="w-4 h-4 text-purple-600 focus:ring-purple-500"
                                    <?php echo (isset($preferences['monday_time']) && $preferences['monday_time'] === '19:30') ? 'checked' : ''; ?>>
                                <span class="text-gray-700 font-medium">19:30</span>
                            </label>
                            <label class="flex items-center space-x-2 cursor-pointer">
                                <input type="radio" name="monday_time" value="" class="w-4 h-4 text-purple-600 focus:ring-purple-500"
                                    <?php echo (!isset($preferences['monday_time']) || empty($preferences['monday_time'])) ? 'checked' : ''; ?>>
                                <span class="text-gray-700 font-medium lang" data-lang-en="No preference" data-lang-zh="無偏好">No preference</span>
                            </label>
                        </div>
                    </div>

                    <!-- Tuesday -->
                    <div class="border border-gray-200 rounded-lg p-6">
                        <h3 class="text-lg font-bold text-gray-800 mb-4 lang" data-lang-en="Tuesday" data-lang-zh="星期二">Tuesday</h3>
                        <div class="flex space-x-4">
                            <label class="flex items-center space-x-2 cursor-pointer">
                                <input type="radio" name="tuesday_time" value="19:00" class="w-4 h-4 text-purple-600 focus:ring-purple-500"
                                    <?php echo (isset($preferences['tuesday_time']) && $preferences['tuesday_time'] === '19:00') ? 'checked' : ''; ?>>
                                <span class="text-gray-700 font-medium">19:00</span>
                            </label>
                            <label class="flex items-center space-x-2 cursor-pointer">
                                <input type="radio" name="tuesday_time" value="19:30" class="w-4 h-4 text-purple-600 focus:ring-purple-500"
                                    <?php echo (isset($preferences['tuesday_time']) && $preferences['tuesday_time'] === '19:30') ? 'checked' : ''; ?>>
                                <span class="text-gray-700 font-medium">19:30</span>
                            </label>
                            <label class="flex items-center space-x-2 cursor-pointer">
                                <input type="radio" name="tuesday_time" value="" class="w-4 h-4 text-purple-600 focus:ring-purple-500"
                                    <?php echo (!isset($preferences['tuesday_time']) || empty($preferences['tuesday_time'])) ? 'checked' : ''; ?>>
                                <span class="text-gray-700 font-medium lang" data-lang-en="No preference" data-lang-zh="無偏好">No preference</span>
                            </label>
                        </div>
                    </div>

                    <!-- Thursday -->
                    <div class="border border-gray-200 rounded-lg p-6">
                        <h3 class="text-lg font-bold text-gray-800 mb-4 lang" data-lang-en="Thursday" data-lang-zh="星期四">Thursday</h3>
                        <div class="flex space-x-4">
                            <label class="flex items-center space-x-2 cursor-pointer">
                                <input type="radio" name="thursday_time" value="19:00" class="w-4 h-4 text-purple-600 focus:ring-purple-500"
                                    <?php echo (isset($preferences['thursday_time']) && $preferences['thursday_time'] === '19:00') ? 'checked' : ''; ?>>
                                <span class="text-gray-700 font-medium">19:00</span>
                            </label>
                            <label class="flex items-center space-x-2 cursor-pointer">
                                <input type="radio" name="thursday_time" value="19:30" class="w-4 h-4 text-purple-600 focus:ring-purple-500"
                                    <?php echo (isset($preferences['thursday_time']) && $preferences['thursday_time'] === '19:30') ? 'checked' : ''; ?>>
                                <span class="text-gray-700 font-medium">19:30</span>
                            </label>
                            <label class="flex items-center space-x-2 cursor-pointer">
                                <input type="radio" name="thursday_time" value="" class="w-4 h-4 text-purple-600 focus:ring-purple-500"
                                    <?php echo (!isset($preferences['thursday_time']) || empty($preferences['thursday_time'])) ? 'checked' : ''; ?>>
                                <span class="text-gray-700 font-medium lang" data-lang-en="No preference" data-lang-zh="無偏好">No preference</span>
                            </label>
                        </div>
                    </div>

                    <div class="pt-4">
                        <button type="submit" class="w-full text-white bg-purple-600 hover:bg-purple-700 font-bold rounded-lg text-base px-5 py-3 text-center transition shadow-lg lang" data-lang-en="Save Preferences" data-lang-zh="儲存偏好">Save Preferences</button>
                    </div>
                </form>
            </div>

            <!-- Pie Chart Section (for all users) -->
            <div id="chart-container" class="bg-white rounded-2xl shadow-2xl p-8 md:p-10 hidden">
                <div class="text-center mb-6">
                    <h2 class="text-2xl font-black text-gray-800 tracking-tight lang" data-lang-en="Preference Statistics" data-lang-zh="偏好統計">Preference Statistics</h2>
                    <p class="mt-2 text-gray-500 lang" data-lang-en="Distribution of class time preferences" data-lang-zh="課程時間偏好分佈">Distribution of class time preferences</p>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                    <div class="text-center">
                        <canvas id="mondayChart"></canvas>
                        <h3 class="mt-4 font-bold text-gray-800 lang" data-lang-en="Monday" data-lang-zh="星期一">Monday</h3>
                    </div>
                    <div class="text-center">
                        <canvas id="tuesdayChart"></canvas>
                        <h3 class="mt-4 font-bold text-gray-800 lang" data-lang-en="Tuesday" data-lang-zh="星期二">Tuesday</h3>
                    </div>
                    <div class="text-center">
                        <canvas id="thursdayChart"></canvas>
                        <h3 class="mt-4 font-bold text-gray-800 lang" data-lang-en="Thursday" data-lang-zh="星期四">Thursday</h3>
                    </div>
                </div>
            </div>

            <!-- Admin Member Lists Section (only for admins/coaches) -->
            <?php if ($is_admin): ?>
            <div id="admin-member-lists" class="bg-white rounded-2xl shadow-2xl p-8 md:p-10 mt-6">
                <div class="text-center mb-6">
                    <h2 class="text-2xl font-black text-gray-800 tracking-tight lang" data-lang-en="Member Preference Lists" data-lang-zh="會員偏好清單">Member Preference Lists</h2>
                    <p class="mt-2 text-gray-500 lang" data-lang-en="View all members and their preferences" data-lang-zh="查看所有會員及其偏好">View all members and their preferences</p>
                </div>
                
                <!-- Monday Member Lists -->
                <div class="mb-8">
                    <h3 class="text-xl font-bold text-gray-800 mb-4 lang" data-lang-en="Monday" data-lang-zh="星期一">Monday</h3>
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <!-- Monday 19:00 -->
                        <div class="border border-gray-200 rounded-lg p-4">
                            <h4 class="font-bold text-gray-700 mb-3">19:00 <span class="text-sm font-normal text-gray-500" id="monday-19-00-count">(0)</span></h4>
                            <div id="monday-19-00-list" class="space-y-2 max-h-64 overflow-y-auto">
                                <p class="text-gray-500 text-sm lang" data-lang-en="Loading..." data-lang-zh="載入中...">Loading...</p>
                            </div>
                        </div>
                        <!-- Monday 19:30 -->
                        <div class="border border-gray-200 rounded-lg p-4">
                            <h4 class="font-bold text-gray-700 mb-3">19:30 <span class="text-sm font-normal text-gray-500" id="monday-19-30-count">(0)</span></h4>
                            <div id="monday-19-30-list" class="space-y-2 max-h-64 overflow-y-auto">
                                <p class="text-gray-500 text-sm lang" data-lang-en="Loading..." data-lang-zh="載入中...">Loading...</p>
                            </div>
                        </div>
                        <!-- Monday No Preference -->
                        <div class="border border-gray-200 rounded-lg p-4">
                            <h4 class="font-bold text-gray-700 mb-3 lang" data-lang-en="No Preference" data-lang-zh="無偏好">No Preference</h4>
                            <span class="text-sm font-normal text-gray-500" id="monday-no-pref-count">(0)</span>
                            <div id="monday-no-pref-list" class="space-y-2 max-h-64 overflow-y-auto mt-3">
                                <p class="text-gray-500 text-sm lang" data-lang-en="Loading..." data-lang-zh="載入中...">Loading...</p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Tuesday Member Lists -->
                <div class="mb-8">
                    <h3 class="text-xl font-bold text-gray-800 mb-4 lang" data-lang-en="Tuesday" data-lang-zh="星期二">Tuesday</h3>
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <!-- Tuesday 19:00 -->
                        <div class="border border-gray-200 rounded-lg p-4">
                            <h4 class="font-bold text-gray-700 mb-3">19:00 <span class="text-sm font-normal text-gray-500" id="tuesday-19-00-count">(0)</span></h4>
                            <div id="tuesday-19-00-list" class="space-y-2 max-h-64 overflow-y-auto">
                                <p class="text-gray-500 text-sm lang" data-lang-en="Loading..." data-lang-zh="載入中...">Loading...</p>
                            </div>
                        </div>
                        <!-- Tuesday 19:30 -->
                        <div class="border border-gray-200 rounded-lg p-4">
                            <h4 class="font-bold text-gray-700 mb-3">19:30 <span class="text-sm font-normal text-gray-500" id="tuesday-19-30-count">(0)</span></h4>
                            <div id="tuesday-19-30-list" class="space-y-2 max-h-64 overflow-y-auto">
                                <p class="text-gray-500 text-sm lang" data-lang-en="Loading..." data-lang-zh="載入中...">Loading...</p>
                            </div>
                        </div>
                        <!-- Tuesday No Preference -->
                        <div class="border border-gray-200 rounded-lg p-4">
                            <h4 class="font-bold text-gray-700 mb-3 lang" data-lang-en="No Preference" data-lang-zh="無偏好">No Preference</h4>
                            <span class="text-sm font-normal text-gray-500" id="tuesday-no-pref-count">(0)</span>
                            <div id="tuesday-no-pref-list" class="space-y-2 max-h-64 overflow-y-auto mt-3">
                                <p class="text-gray-500 text-sm lang" data-lang-en="Loading..." data-lang-zh="載入中...">Loading...</p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Thursday Member Lists -->
                <div class="mb-8">
                    <h3 class="text-xl font-bold text-gray-800 mb-4 lang" data-lang-en="Thursday" data-lang-zh="星期四">Thursday</h3>
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <!-- Thursday 19:00 -->
                        <div class="border border-gray-200 rounded-lg p-4">
                            <h4 class="font-bold text-gray-700 mb-3">19:00 <span class="text-sm font-normal text-gray-500" id="thursday-19-00-count">(0)</span></h4>
                            <div id="thursday-19-00-list" class="space-y-2 max-h-64 overflow-y-auto">
                                <p class="text-gray-500 text-sm lang" data-lang-en="Loading..." data-lang-zh="載入中...">Loading...</p>
                            </div>
                        </div>
                        <!-- Thursday 19:30 -->
                        <div class="border border-gray-200 rounded-lg p-4">
                            <h4 class="font-bold text-gray-700 mb-3">19:30 <span class="text-sm font-normal text-gray-500" id="thursday-19-30-count">(0)</span></h4>
                            <div id="thursday-19-30-list" class="space-y-2 max-h-64 overflow-y-auto">
                                <p class="text-gray-500 text-sm lang" data-lang-en="Loading..." data-lang-zh="載入中...">Loading...</p>
                            </div>
                        </div>
                        <!-- Thursday No Preference -->
                        <div class="border border-gray-200 rounded-lg p-4">
                            <h4 class="font-bold text-gray-700 mb-3 lang" data-lang-en="No Preference" data-lang-zh="無偏好">No Preference</h4>
                            <span class="text-sm font-normal text-gray-500" id="thursday-no-pref-count">(0)</span>
                            <div id="thursday-no-pref-list" class="space-y-2 max-h-64 overflow-y-auto mt-3">
                                <p class="text-gray-500 text-sm lang" data-lang-en="Loading..." data-lang-zh="載入中...">Loading...</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <script>
    document.addEventListener('DOMContentLoaded', function () {
        // Language Switching Logic
        const langElements = document.querySelectorAll('.lang');
        let currentLang = '<?php echo $user_language; ?>';
        const langEnDesktop = document.getElementById('lang-en-desktop');
        const langZhDesktop = document.getElementById('lang-zh-desktop');
        
        function updateSwitcherStyles(lang) {
            if (lang === 'en') {
                langEnDesktop.className = 'font-bold text-blue-600';
                langZhDesktop.className = 'font-normal text-gray-500 hover:text-blue-600';
            } else {
                langEnDesktop.className = 'font-normal text-gray-500 hover:text-blue-600';
                langZhDesktop.className = 'font-bold text-blue-600';
            }
        }
        
        function setLanguage(lang) {
            currentLang = lang;
            langElements.forEach(el => {
                const text = el.getAttribute(`data-lang-${lang}`);
                if (text) { el.innerHTML = text; }
            });
            updateSwitcherStyles(lang);
            localStorage.setItem('preferredLang', lang);
        }
        
        langEnDesktop.addEventListener('click', () => setLanguage('en'));
        langZhDesktop.addEventListener('click', () => setLanguage('zh'));
        
        // Set initial language from user preference, localStorage, or browser
        const savedLang = localStorage.getItem('preferredLang');
        const defaultLang = savedLang || currentLang || (navigator.language.startsWith('zh') ? 'zh' : 'en');
        setLanguage(defaultLang);
        
        // Load chart data on page load
        loadChartData();
        
        // Load admin member lists if user is admin
        <?php if ($is_admin): ?>
        loadMemberLists();
        <?php endif; ?>
        
        const preferencesForm = document.getElementById('preferences-form');
        const successMessage = document.getElementById('success-message');
        const errorMessage = document.getElementById('error-message');
        const chartContainer = document.getElementById('chart-container');

        preferencesForm.addEventListener('submit', async function(e) {
            e.preventDefault();
            
            // Hide messages
            successMessage.classList.add('hidden');
            errorMessage.classList.add('hidden');

            // Get form data
            const formData = {
                monday_time: document.querySelector('input[name="monday_time"]:checked')?.value || '',
                tuesday_time: document.querySelector('input[name="tuesday_time"]:checked')?.value || '',
                thursday_time: document.querySelector('input[name="thursday_time"]:checked')?.value || ''
            };

            try {
                const response = await fetch('api/save_preferences.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify(formData)
                });

                const data = await response.json();

                if (data.success) {
                    const successText = currentLang === 'zh' 
                        ? '偏好已成功儲存！'
                        : 'Preferences saved successfully!';
                    successMessage.querySelector('span').textContent = successText;
                    successMessage.classList.remove('hidden');
                    
                    // Scroll to top to show success message
                    window.scrollTo({ top: 0, behavior: 'smooth' });
                    
                    // Reload chart data
                    loadChartData();
                    <?php if ($is_admin): ?>
                    // Reload member lists
                    loadMemberLists();
                    <?php endif; ?>
                } else {
                    const errorText = currentLang === 'zh' 
                        ? (data.message || '儲存偏好失敗，請重試。')
                        : (data.message || 'Failed to save preferences. Please try again.');
                    errorMessage.querySelector('span').textContent = errorText;
                    errorMessage.classList.remove('hidden');
                }
            } catch (error) {
                const errorText = currentLang === 'zh' 
                    ? '發生錯誤，請重試。'
                    : 'An error occurred. Please try again.';
                errorMessage.querySelector('span').textContent = errorText;
                errorMessage.classList.remove('hidden');
                console.error('Save preferences error:', error);
            }
        });
        
        // Chart instances
        let mondayChart = null;
        let tuesdayChart = null;
        let thursdayChart = null;
        
        function loadChartData() {
            fetch('api/get_statistics.php')
                .then(response => response.json())
                .then(data => {
                    if (data.success && data.statistics) {
                        createCharts(data.statistics);
                        chartContainer.classList.remove('hidden');
                    }
                })
                .catch(error => {
                    console.error('Error loading chart data:', error);
                });
        }
        
        function createCharts(stats) {
            const colors = {
                '19:00': '#8B5CF6', // Purple
                '19:30': '#EC4899', // Pink
                'none': '#E5E7EB'    // Gray
            };
            
            // Destroy existing charts if they exist
            if (mondayChart) mondayChart.destroy();
            if (tuesdayChart) tuesdayChart.destroy();
            if (thursdayChart) thursdayChart.destroy();
            
            // Monday Chart
            const mondayData = {
                labels: stats.monday.labels,
                datasets: [{
                    data: stats.monday.data,
                    backgroundColor: stats.monday.labels.map(label => colors[label] || colors.none)
                }]
            };
            
            // Tuesday Chart
            const tuesdayData = {
                labels: stats.tuesday.labels,
                datasets: [{
                    data: stats.tuesday.data,
                    backgroundColor: stats.tuesday.labels.map(label => colors[label] || colors.none)
                }]
            };
            
            // Thursday Chart
            const thursdayData = {
                labels: stats.thursday.labels,
                datasets: [{
                    data: stats.thursday.data,
                    backgroundColor: stats.thursday.labels.map(label => colors[label] || colors.none)
                }]
            };
            
            const chartOptions = {
                responsive: true,
                maintainAspectRatio: true,
                plugins: {
                    legend: {
                        position: 'bottom'
                    },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                return context.label + ': ' + context.parsed + ' ' + (currentLang === 'zh' ? '票' : 'votes');
                            }
                        }
                    }
                }
            };
            
            mondayChart = new Chart(document.getElementById('mondayChart'), {
                type: 'pie',
                data: mondayData,
                options: chartOptions
            });
            
            tuesdayChart = new Chart(document.getElementById('tuesdayChart'), {
                type: 'pie',
                data: tuesdayData,
                options: chartOptions
            });
            
            thursdayChart = new Chart(document.getElementById('thursdayChart'), {
                type: 'pie',
                data: thursdayData,
                options: chartOptions
            });
        }
        
        <?php if ($is_admin): ?>
        function loadMemberLists() {
            fetch('api/get_member_lists.php')
                .then(response => response.json())
                .then(data => {
                    if (data.success && data.member_lists) {
                        displayMemberLists(data.member_lists);
                    }
                })
                .catch(error => {
                    console.error('Error loading member lists:', error);
                });
        }
        
        function displayMemberLists(lists) {
            // Helper function to create member item
            function createMemberItem(member) {
                const div = document.createElement('div');
                div.className = 'text-sm p-2 bg-gray-50 rounded hover:bg-gray-100';
                div.innerHTML = `
                    <div class="font-medium text-gray-800">${member.name}</div>
                    <div class="text-gray-600 text-xs">${member.email}</div>
                    ${member.phone ? `<div class="text-gray-500 text-xs">${member.phone}</div>` : ''}
                `;
                return div;
            }
            
            // Helper function to populate a list
            function populateList(containerId, countId, members) {
                const container = document.getElementById(containerId);
                const countEl = document.getElementById(countId);
                
                if (countEl) {
                    countEl.textContent = `(${members.length})`;
                }
                
                if (container) {
                    container.innerHTML = '';
                    if (members.length === 0) {
                        const emptyMsg = document.createElement('p');
                        emptyMsg.className = 'text-gray-500 text-sm';
                        emptyMsg.textContent = currentLang === 'zh' ? '無會員' : 'No members';
                        container.appendChild(emptyMsg);
                    } else {
                        members.forEach(member => {
                            container.appendChild(createMemberItem(member));
                        });
                    }
                }
            }
            
            // Monday
            populateList('monday-19-00-list', 'monday-19-00-count', lists.monday['19:00'] || []);
            populateList('monday-19-30-list', 'monday-19-30-count', lists.monday['19:30'] || []);
            populateList('monday-no-pref-list', 'monday-no-pref-count', lists.monday['no_preference'] || []);
            
            // Tuesday
            populateList('tuesday-19-00-list', 'tuesday-19-00-count', lists.tuesday['19:00'] || []);
            populateList('tuesday-19-30-list', 'tuesday-19-30-count', lists.tuesday['19:30'] || []);
            populateList('tuesday-no-pref-list', 'tuesday-no-pref-count', lists.tuesday['no_preference'] || []);
            
            // Thursday
            populateList('thursday-19-00-list', 'thursday-19-00-count', lists.thursday['19:00'] || []);
            populateList('thursday-19-30-list', 'thursday-19-30-count', lists.thursday['19:30'] || []);
            populateList('thursday-no-pref-list', 'thursday-no-pref-count', lists.thursday['no_preference'] || []);
        }
        <?php endif; ?>
    });
    </script>

</body>
</html>
