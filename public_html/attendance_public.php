<?php
// Public Attendance Leaderboard - Shows member attendance statistics without sensitive information
require_once "db_config.php";
session_start();

// Get filter parameters
$period = $_GET['period'] ?? 'month'; // week, month, year
$search = $_GET['search'] ?? '';
$member_type_filter = $_GET['member_type'] ?? 'all'; // all, adult, child
$sort_by = $_GET['sort_by'] ?? 'attendance'; // attendance, name
$sort_order = $_GET['sort_order'] ?? 'desc'; // asc, desc

// Calculate date ranges based on period
$date_condition = '';
$period_label = '';
switch($period) {
    case 'week':
        $date_condition = "AND b.booking_date >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)";
        $period_label = 'This Week';
        break;
    case 'month':
        $date_condition = "AND b.booking_date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)";
        $period_label = 'This Month';
        break;
    case 'year':
        $date_condition = "AND b.booking_date >= DATE_FORMAT(CURDATE(), '%Y-01-01')";
        $period_label = 'This Year';
        break;
}

// Build the main query to get all members with attendance stats (NO membership info)
$sql = "SELECT 
            u.id,
            u.first_name,
            u.last_name,
            u.profile_picture_url,
            u.member_type,
            u.belt_color,
            COUNT(DISTINCT CASE WHEN b.attended = 1 AND b.booking_date >= DATE_SUB(CURDATE(), INTERVAL 7 DAY) THEN b.id END) as week_classes,
            COUNT(DISTINCT CASE WHEN b.attended = 1 AND b.booking_date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY) THEN b.id END) as month_classes,
            COUNT(DISTINCT CASE WHEN b.attended = 1 AND b.booking_date >= DATE_FORMAT(CURDATE(), '%Y-01-01') THEN b.id END) as year_classes,
            COUNT(DISTINCT CASE WHEN b.attended = 1 $date_condition THEN b.id END) as period_classes
        FROM users u
        LEFT JOIN bookings b ON u.id = b.user_id AND b.attended = 1
        WHERE u.role IN ('member', 'coach')";

$params = [];
$types = "";

if (!empty($search)) {
    $sql .= " AND (u.first_name LIKE ? OR u.last_name LIKE ?)";
    $search_param = "%$search%";
    $params[] = $search_param;
    $params[] = $search_param;
    $types .= "ss";
}

// Apply member type filter
if ($member_type_filter === 'adult') {
    $sql .= " AND u.member_type = 'adult'";
} elseif ($member_type_filter === 'child') {
    $sql .= " AND u.member_type = 'child'";
}

$sql .= " GROUP BY u.id, u.first_name, u.last_name, u.profile_picture_url, u.member_type, u.belt_color";

// Filter out members with no classes for the selected period
$sql .= " HAVING period_classes > 0";

// Add sorting
if ($sort_by === 'attendance') {
    $sql .= " ORDER BY period_classes " . ($sort_order === 'desc' ? 'DESC' : 'ASC') . ", u.last_name ASC";
} else {
    $sql .= " ORDER BY u.last_name " . ($sort_order === 'desc' ? 'DESC' : 'ASC') . ", u.first_name ASC";
}

$members = [];
if ($stmt = mysqli_prepare($link, $sql)) {
    if (!empty($params)) {
        mysqli_stmt_bind_param($stmt, $types, ...$params);
    }
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    while ($row = mysqli_fetch_assoc($result)) {
        $members[] = $row;
    }
    mysqli_stmt_close($stmt);
}

mysqli_close($link);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Attendance Leaderboard - Catch Jiu Jitsu</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="custom_colors.css">
    <style>
        body {
            font-family: 'Poppins', sans-serif;
            background: linear-gradient(135deg, #f8faf9 0%, #ffffff 100%);
        }
        
        .attendance-card {
            background: white;
            border-radius: 1.5rem;
            padding: 1.5rem;
            box-shadow: 0 4px 6px rgba(32, 55, 49, 0.1);
            transition: all 0.3s ease;
            border: 2px solid transparent;
        }
        
        .attendance-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 12px 24px rgba(32, 55, 49, 0.15);
            border-color: #FFB612;
        }
        
        .stat-badge {
            display: inline-flex;
            align-items: center;
            padding: 0.5rem 1rem;
            border-radius: 2rem;
            font-weight: 600;
            font-size: 0.875rem;
        }
    </style>
</head>
<body>
    <!-- Navigation Header -->
    <nav class="bg-primary text-white shadow-lg" style="background-color: #203731;">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between items-center py-4">
                <div class="flex items-center space-x-4">
                    <a href="index.html" class="text-yellow-400 hover:text-yellow-300 transition">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path>
                        </svg>
                    </a>
                    <h1 class="text-2xl font-bold lang" data-lang-en="Attendance Leaderboard" data-lang-zh="出勤排行榜">Attendance Leaderboard</h1>
                </div>
                <div class="flex items-center space-x-4">
                    <div id="lang-switcher" class="flex items-center space-x-2 text-sm">
                        <button id="lang-en" class="font-bold text-yellow-400 hover:text-yellow-300 transition">EN</button>
                        <span class="text-gray-400">|</span>
                        <button id="lang-zh" class="font-normal text-gray-300 hover:text-yellow-300 transition">中文</button>
                    </div>
                    <?php if (isset($_SESSION['loggedin']) && $_SESSION['loggedin'] === true): ?>
                        <span class="text-sm lang" data-lang-en="Welcome, <?php echo htmlspecialchars($_SESSION['full_name'] ?? 'Member'); ?>" data-lang-zh="歡迎，<?php echo htmlspecialchars($_SESSION['full_name'] ?? '會員'); ?>">Welcome, <?php echo htmlspecialchars($_SESSION['full_name'] ?? 'Member'); ?></span>
                        <a href="logout.php" class="bg-red-600 hover:bg-red-700 px-4 py-2 rounded-lg text-sm font-medium transition lang" data-lang-en="Logout" data-lang-zh="登出">Logout</a>
                    <?php else: ?>
                        <a href="/login.php" class="text-yellow-400 hover:text-yellow-300 transition text-sm font-medium lang" data-lang-en="Login" data-lang-zh="登入">Login</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </nav>

    <!-- Main Content -->
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <!-- Filters and Search -->
        <div class="bg-white rounded-2xl p-6 shadow-lg mb-8">
            <div class="grid grid-cols-1 md:grid-cols-5 gap-4">
                <!-- Search -->
                <div class="md:col-span-2">
                    <label class="block text-sm font-semibold mb-2 lang" style="color: #203731;" data-lang-en="Search Members" data-lang-zh="搜尋會員">Search Members</label>
                    <input type="text" 
                           id="search-input" 
                           value="<?php echo htmlspecialchars($search); ?>"
                           placeholder=""
                           data-placeholder-en="Search by name..."
                           data-placeholder-zh="按姓名搜尋..."
                           class="w-full px-4 py-3 border-2 rounded-xl focus:outline-none focus:ring-2 transition"
                           style="border-color: #e1e8e5; focus:ring-color: #FFB612;">
                </div>
                
                <!-- Member Type Filter -->
                <div>
                    <label class="block text-sm font-semibold mb-2 lang" style="color: #203731;" data-lang-en="Member Type" data-lang-zh="會員類型">Member Type</label>
                    <select id="member-type-select" 
                            class="w-full px-4 py-3 border-2 rounded-xl focus:outline-none focus:ring-2 transition"
                            style="border-color: #e1e8e5; focus:ring-color: #FFB612;">
                        <option value="all" <?php echo $member_type_filter === 'all' ? 'selected' : ''; ?> data-lang-en="All" data-lang-zh="全部">All</option>
                        <option value="adult" <?php echo $member_type_filter === 'adult' ? 'selected' : ''; ?> data-lang-en="Adult" data-lang-zh="成人">Adult</option>
                        <option value="child" <?php echo $member_type_filter === 'child' ? 'selected' : ''; ?> data-lang-en="Kid" data-lang-zh="兒童">Kid</option>
                    </select>
                </div>
                
                <!-- Period Filter -->
                <div>
                    <label class="block text-sm font-semibold mb-2 lang" style="color: #203731;" data-lang-en="Time Period" data-lang-zh="時間期間">Time Period</label>
                    <select id="period-select" 
                            class="w-full px-4 py-3 border-2 rounded-xl focus:outline-none focus:ring-2 transition"
                            style="border-color: #e1e8e5; focus:ring-color: #FFB612;">
                        <option value="week" <?php echo $period === 'week' ? 'selected' : ''; ?> data-lang-en="This Week" data-lang-zh="本週">This Week</option>
                        <option value="month" <?php echo $period === 'month' ? 'selected' : ''; ?> data-lang-en="This Month" data-lang-zh="本月">This Month</option>
                        <option value="year" <?php echo $period === 'year' ? 'selected' : ''; ?> data-lang-en="This Year" data-lang-zh="本年">This Year</option>
                    </select>
                </div>
                
                <!-- Sort -->
                <div>
                    <label class="block text-sm font-semibold mb-2 lang" style="color: #203731;" data-lang-en="Sort By" data-lang-zh="排序方式">Sort By</label>
                    <select id="sort-select" 
                            class="w-full px-4 py-3 border-2 rounded-xl focus:outline-none focus:ring-2 transition"
                            style="border-color: #e1e8e5; focus:ring-color: #FFB612;">
                        <option value="attendance-desc" <?php echo $sort_by === 'attendance' && $sort_order === 'desc' ? 'selected' : ''; ?> data-lang-en="Most Classes ↓" data-lang-zh="最多課程 ↓">Most Classes ↓</option>
                        <option value="attendance-asc" <?php echo $sort_by === 'attendance' && $sort_order === 'asc' ? 'selected' : ''; ?> data-lang-en="Least Classes ↑" data-lang-zh="最少課程 ↑">Least Classes ↑</option>
                        <option value="name-asc" <?php echo $sort_by === 'name' && $sort_order === 'asc' ? 'selected' : ''; ?> data-lang-en="Name A-Z" data-lang-zh="姓名 A-Z">Name A-Z</option>
                        <option value="name-desc" <?php echo $sort_by === 'name' && $sort_order === 'desc' ? 'selected' : ''; ?> data-lang-en="Name Z-A" data-lang-zh="姓名 Z-A">Name Z-A</option>
                    </select>
                </div>
            </div>
        </div>

        <!-- Members Grid -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-6" id="members-grid">
            <?php foreach ($members as $member): ?>
                <div class="attendance-card">
                    <div class="flex items-center space-x-4 mb-4">
                        <div class="relative">
                            <?php if (!empty($member['profile_picture_url'])): ?>
                                <img src="<?php echo htmlspecialchars($member['profile_picture_url']); ?>" 
                                     alt="<?php echo htmlspecialchars($member['first_name']); ?>"
                                     class="w-16 h-16 rounded-full object-cover border-4"
                                     style="border-color: #FFB612;"
                                     onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
                                <div class="w-16 h-16 rounded-full flex items-center justify-center text-white font-bold text-xl border-4 hidden"
                                     style="background-color: #203731; border-color: #FFB612;">
                                    <?php echo strtoupper(substr($member['first_name'], 0, 1) . substr($member['last_name'], 0, 1)); ?>
                                </div>
                            <?php else: ?>
                                <div class="w-16 h-16 rounded-full flex items-center justify-center text-white font-bold text-xl border-4"
                                     style="background-color: #203731; border-color: #FFB612;">
                                    <?php echo strtoupper(substr($member['first_name'], 0, 1) . substr($member['last_name'], 0, 1)); ?>
                                </div>
                            <?php endif; ?>
                            <?php if ($member['belt_color']): ?>
                                <div class="absolute -bottom-1 -right-1 w-6 h-6 rounded-full border-2 border-white"
                                     style="background-color: <?php echo htmlspecialchars($member['belt_color']); ?>;"
                                     title="<?php echo htmlspecialchars($member['belt_color']); ?> Belt"></div>
                            <?php endif; ?>
                        </div>
                        <div class="flex-1 min-w-0">
                            <h3 class="font-bold text-lg truncate" style="color: #203731;">
                                <?php echo htmlspecialchars($member['first_name'] . ' ' . $member['last_name']); ?>
                            </h3>
                        </div>
                    </div>
                    
                    <div class="space-y-3">
                        <div class="flex items-center justify-between">
                            <span class="text-sm text-gray-600 lang" data-lang-en="This Week" data-lang-zh="本週">This Week</span>
                            <span class="stat-badge font-bold" style="background-color: rgba(32, 55, 49, 0.1); color: #203731;">
                                <?php echo $member['week_classes'] ?? 0; ?>
                            </span>
                        </div>
                        <div class="flex items-center justify-between">
                            <span class="text-sm text-gray-600 lang" data-lang-en="This Month" data-lang-zh="本月">This Month</span>
                            <span class="stat-badge font-bold" style="background-color: rgba(255, 182, 18, 0.1); color: #FFB612;">
                                <?php echo $member['month_classes'] ?? 0; ?>
                            </span>
                        </div>
                        <div class="flex items-center justify-between">
                            <span class="text-sm text-gray-600 lang" data-lang-en="This Year" data-lang-zh="本年">This Year</span>
                            <span class="stat-badge font-bold" style="background-color: rgba(32, 55, 49, 0.1); color: #203731;">
                                <?php echo $member['year_classes'] ?? 0; ?>
                            </span>
                        </div>
                        <div class="flex items-center justify-between pt-2 border-t-2" style="border-color: #e1e8e5;">
                            <span class="text-sm font-semibold lang" style="color: #203731;" id="member-period-label" data-lang-en="<?php echo $period_label; ?>" data-lang-zh="<?php 
                                switch($period) {
                                    case 'week': echo '本週'; break;
                                    case 'month': echo '本月'; break;
                                    case 'year': echo '本年'; break;
                                    default: echo $period_label;
                                }
                            ?>"><?php echo $period_label; ?></span>
                            <span class="stat-badge font-bold text-lg" style="background-color: #FFB612; color: #203731;">
                                <?php echo $member['period_classes'] ?? 0; ?>
                            </span>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
        
        <?php if (empty($members)): ?>
            <div class="text-center py-16">
                <div class="text-6xl mb-4">📊</div>
                <h3 class="text-2xl font-bold mb-2 lang" style="color: #203731;" data-lang-en="No Members Found" data-lang-zh="找不到會員">No Members Found</h3>
                <p class="text-gray-600 lang" data-lang-en="Try adjusting your search or filters" data-lang-zh="請調整搜尋條件或篩選器">Try adjusting your search or filters</p>
            </div>
        <?php endif; ?>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Language switching
            let currentLang = localStorage.getItem('preferredLang') || 'en';
            
            // Period label translations
            const periodLabels = {
                'week': { en: 'This Week', zh: '本週' },
                'month': { en: 'This Month', zh: '本月' },
                'year': { en: 'This Year', zh: '本年' }
            };
            
            function updateLanguage() {
                // Update all elements with .lang class
                document.querySelectorAll('.lang').forEach(el => {
                    const text = el.getAttribute(`data-lang-${currentLang}`);
                    if (text) {
                        // Check if text contains HTML
                        if (text.includes('<')) {
                            el.innerHTML = text;
                        } else {
                            el.textContent = text;
                        }
                    }
                });
                
                // Update search placeholder
                const searchInput = document.getElementById('search-input');
                if (searchInput) {
                    const placeholder = searchInput.getAttribute(`data-placeholder-${currentLang}`);
                    if (placeholder) {
                        searchInput.placeholder = placeholder;
                    }
                }
                
                // Update select options (but preserve selected state)
                document.querySelectorAll('select option').forEach(option => {
                    const text = option.getAttribute(`data-lang-${currentLang}`);
                    if (text) {
                        // Only update if not selected to avoid visual flicker
                        if (!option.selected) {
                            option.textContent = text;
                        } else {
                            // Update selected option after a brief delay to ensure it updates
                            setTimeout(() => {
                                option.textContent = text;
                            }, 0);
                        }
                    }
                });
                
                // Update period labels
                const period = '<?php echo $period; ?>';
                if (periodLabels[period]) {
                    const memberPeriodLabel = document.getElementById('member-period-label');
                    if (memberPeriodLabel) {
                        memberPeriodLabel.textContent = periodLabels[period][currentLang];
                    }
                }
                
                // Update language toggle button styles
                const langEnBtn = document.getElementById('lang-en');
                const langZhBtn = document.getElementById('lang-zh');
                if (langEnBtn && langZhBtn) {
                    if (currentLang === 'en') {
                        langEnBtn.classList.add('font-bold', 'text-yellow-400');
                        langEnBtn.classList.remove('font-normal', 'text-gray-300');
                        langZhBtn.classList.add('font-normal', 'text-gray-300');
                        langZhBtn.classList.remove('font-bold', 'text-yellow-400');
                    } else {
                        langZhBtn.classList.add('font-bold', 'text-yellow-400');
                        langZhBtn.classList.remove('font-normal', 'text-gray-300');
                        langEnBtn.classList.add('font-normal', 'text-gray-300');
                        langEnBtn.classList.remove('font-bold', 'text-yellow-400');
                    }
                }
            }
            
            function setLanguage(lang) {
                currentLang = lang;
                localStorage.setItem('preferredLang', lang);
                updateLanguage();
            }
            
            // Language toggle event listeners
            document.getElementById('lang-en')?.addEventListener('click', () => setLanguage('en'));
            document.getElementById('lang-zh')?.addEventListener('click', () => setLanguage('zh'));
            
            // Initialize language on page load
            updateLanguage();
            
            // Filter and search functionality
            let searchTimeout;
            const searchInput = document.getElementById('search-input');
            const memberTypeSelect = document.getElementById('member-type-select');
            const periodSelect = document.getElementById('period-select');
            const sortSelect = document.getElementById('sort-select');
            
            function updateFilters() {
                const search = searchInput.value;
                const memberType = memberTypeSelect.value;
                const period = periodSelect.value;
                const [sortBy, sortOrder] = sortSelect.value.split('-');
                
                const params = new URLSearchParams();
                if (search) params.set('search', search);
                if (memberType && memberType !== 'all') params.set('member_type', memberType);
                params.set('period', period);
                params.set('sort_by', sortBy);
                params.set('sort_order', sortOrder);
                
                window.location.href = 'attendance_public.php?' + params.toString();
            }
            
            if (searchInput) {
                searchInput.addEventListener('input', () => {
                    clearTimeout(searchTimeout);
                    searchTimeout = setTimeout(updateFilters, 500);
                });
            }
            
            if (memberTypeSelect) {
                memberTypeSelect.addEventListener('change', updateFilters);
            }
            
            if (periodSelect) {
                periodSelect.addEventListener('change', updateFilters);
            }
            
            if (sortSelect) {
                sortSelect.addEventListener('change', updateFilters);
            }
        });
    </script>
</body>
</html>






