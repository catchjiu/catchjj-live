<?php
// Competitor Dashboard
// This file shows competition brackets and allows competitors to switch divisions

// Enable error display for debugging - REMOVE OR COMMENT OUT ONCE DEPLOYED TO PRODUCTION
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Include the language file
require_once "language.php";

// Include the competitor session middleware
require_once "session_middleware.php";

// Include the database config
require_once "../db_config.php";

// Require competition access
requireCompetitionAccess();

// Get user ID from session
$user_id = getCurrentCompetitorId();

// Handle division switching
$message = '';
$message_type = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'switch_division') {
    $entry_id = $_POST['entry_id'] ?? '';
    $new_age_division = $_POST['new_age_division'] ?? '';
    $new_weight_class = $_POST['new_weight_class'] ?? '';
    $new_belt_level = $_POST['new_belt_level'] ?? '';
    
    if ($entry_id && $new_age_division && $new_weight_class && $new_belt_level) {
        // Check if registration deadline has passed
        $check_deadline_sql = "SELECT c.registration_deadline, c.date FROM competitions c 
                               JOIN competition_entries ce ON c.id = ce.competition_id 
                               WHERE ce.id = ?";
        $check_stmt = mysqli_prepare($link, $check_deadline_sql);
        mysqli_stmt_bind_param($check_stmt, "i", $entry_id);
        mysqli_stmt_execute($check_stmt);
        $competition_result = mysqli_stmt_get_result($check_stmt);
        $competition = mysqli_fetch_assoc($competition_result);
        mysqli_stmt_close($check_stmt);
        
        if ($competition && strtotime($competition['registration_deadline']) > time()) {
            // Check if the new division combination exists
            $check_division_sql = "SELECT id FROM competition_categories 
                                   WHERE competition_id = (SELECT competition_id FROM competition_entries WHERE id = ?) 
                                   AND age_division = ? AND weight_class = ? AND belt_level = ?";
            $check_division_stmt = mysqli_prepare($link, $check_division_sql);
            mysqli_stmt_bind_param($check_division_stmt, "isss", $entry_id, $new_age_division, $new_weight_class, $new_belt_level);
            mysqli_stmt_execute($check_division_stmt);
            $division_result = mysqli_stmt_get_result($check_division_stmt);
            
            if (mysqli_num_rows($division_result) > 0) {
                // Update the entry
                $update_sql = "UPDATE competition_entries SET 
                               age_division = ?, weight_class = ?, belt_level = ?, 
                               updated_at = NOW() WHERE id = ? AND user_id = ?";
                $update_stmt = mysqli_prepare($link, $update_sql);
                mysqli_stmt_bind_param($update_stmt, "sssii", $new_age_division, $new_weight_class, $new_belt_level, $entry_id, $user_id);
                
                if (mysqli_stmt_execute($update_stmt)) {
                    $message = "Division switched successfully!";
                    $message_type = "success";
                } else {
                    $message = "Error updating division: " . mysqli_error($link);
                    $message_type = "error";
                }
                mysqli_stmt_close($update_stmt);
            } else {
                $message = "Selected division combination is not available for this competition.";
                $message_type = "error";
            }
            mysqli_stmt_close($check_division_stmt);
        } else {
            $message = "Registration deadline has passed. Division changes are no longer allowed.";
            $message_type = "error";
        }
    }
}

// Fetch upcoming competitions that the user can register for
$upcoming_sql = "SELECT c.id, c.name, c.date, c.location, c.description, c.registration_deadline, c.max_participants, c.status,
                       (SELECT COUNT(*) FROM competition_entries ce WHERE ce.competition_id = c.id) as current_participants,
                       (SELECT COUNT(*) FROM competition_entries ce WHERE ce.competition_id = c.id AND ce.user_id = ?) as user_registered
                FROM competitions c 
                WHERE c.status IN ('upcoming', 'active')
                AND (c.registration_deadline >= CURDATE() OR c.status = 'active')
                ORDER BY c.date ASC";

$upcoming_stmt = mysqli_prepare($link, $upcoming_sql);
mysqli_stmt_bind_param($upcoming_stmt, "i", $user_id);
mysqli_stmt_execute($upcoming_stmt);
$upcoming_result = mysqli_stmt_get_result($upcoming_stmt);

$upcoming_competitions = [];
while ($row = mysqli_fetch_assoc($upcoming_result)) {
    $upcoming_competitions[] = [
        'id' => $row['id'],
        'name' => $row['name'],
        'date' => $row['date'],
        'location' => $row['location'],
        'description' => $row['description'],
        'registration_deadline' => $row['registration_deadline'],
        'max_participants' => $row['max_participants'],
        'current_participants' => $row['current_participants'],
        'available_spots' => $row['max_participants'] - $row['current_participants'],
        'status' => $row['status'],
        'user_registered' => $row['user_registered'] > 0
    ];
}
mysqli_stmt_close($upcoming_stmt);

// Fetch user's competition entries
$entries_sql = "SELECT ce.*, c.name as competition_name, c.date as competition_date, 
                       c.location, c.registration_deadline, c.status as competition_status
                FROM competition_entries ce
                JOIN competitions c ON ce.competition_id = c.id
                WHERE ce.user_id = ?
                ORDER BY c.date ASC";

// Fetch user details for profile display
$user_sql = "SELECT u.first_name, u.last_name, u.dob, u.belt_color, u.academy_id, u.profile_picture_url,
             a.name as academy_name, a.logo_url as academy_logo
             FROM users u 
             LEFT JOIN academies a ON u.academy_id = a.id 
             WHERE u.id = ?";
$user_stmt = mysqli_prepare($link, $user_sql);
mysqli_stmt_bind_param($user_stmt, "i", $user_id);
mysqli_stmt_execute($user_stmt);
$user_result = mysqli_stmt_get_result($user_stmt);
$user_details = mysqli_fetch_assoc($user_result);
mysqli_stmt_close($user_stmt);

// Calculate user's age
$user_age = null;
if ($user_details && $user_details['dob']) {
    try {
        $dob = new DateTime($user_details['dob']);
        $now = new DateTime();
        $user_age = $now->diff($dob)->y;
    } catch (Exception $e) {
        error_log("Error calculating age from DOB: " . $e->getMessage());
        $user_age = null;
    }
}

$entries_stmt = mysqli_prepare($link, $entries_sql);
mysqli_stmt_bind_param($entries_stmt, "i", $user_id);
mysqli_stmt_execute($entries_stmt);
$entries_result = mysqli_stmt_get_result($entries_stmt);

$competitions = [];
while ($entry = mysqli_fetch_assoc($entries_result)) {
    $competition_id = $entry['competition_id'];
    
    if (!isset($competitions[$competition_id])) {
        $competitions[$competition_id] = [
            'info' => [
                'name' => $entry['competition_name'],
                'date' => $entry['competition_date'],
                'location' => $entry['location'],
                'registration_deadline' => $entry['registration_deadline'],
                'status' => $entry['competition_status']
            ],
            'entries' => []
        ];
    }
    
    $competitions[$competition_id]['entries'][] = $entry;
}
mysqli_stmt_close($entries_stmt);

// Fetch all available divisions for the competitions the user is registered in
$user_competition_ids = array_keys($competitions);
$available_divisions_by_competition = [];

if (!empty($user_competition_ids)) {
    $placeholders = implode(',', array_fill(0, count($user_competition_ids), '?'));
    $types = str_repeat('i', count($user_competition_ids));

    $divisions_sql = "SELECT DISTINCT age_division, weight_class, belt_level, competition_id
                      FROM competition_categories
                      WHERE competition_id IN ($placeholders)
                      ORDER BY age_division, weight_class, belt_level";

    $divisions_stmt = mysqli_prepare($link, $divisions_sql);
    mysqli_stmt_bind_param($divisions_stmt, $types, ...$user_competition_ids);
    mysqli_stmt_execute($divisions_stmt);
    $divisions_result = mysqli_stmt_get_result($divisions_stmt);

    while ($division = mysqli_fetch_assoc($divisions_result)) {
        $comp_id = $division['competition_id'];
        if (!isset($available_divisions_by_competition[$comp_id])) {
            $available_divisions_by_competition[$comp_id] = [];
        }
        $available_divisions_by_competition[$comp_id][] = $division;
    }
    mysqli_stmt_close($divisions_stmt);
}
?>

<!DOCTYPE html>
<html lang="<?php echo $_SESSION['language']; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo translate('dashboard_title'); ?> - Catch Jiu Jitsu</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Inter', sans-serif; }
        .bracket-card { transition: all 0.3s ease; }
        .bracket-card:hover { transform: translateY(-2px); box-shadow: 0 10px 25px rgba(0,0,0,0.1); }
        .division-badge { transition: all 0.2s ease; }
        .division-badge:hover { transform: scale(1.05); }
        
        /* Mobile-specific improvements */
        @media (max-width: 768px) {
            .mobile-stack { flex-direction: column; }
            .mobile-text-center { text-align: center; }
            .mobile-full-width { width: 100%; }
            .mobile-margin-top { margin-top: 1rem; }
            .mobile-padding { padding: 1rem; }
            .mobile-grid { grid-template-columns: 1fr; }
            .mobile-header-stack { flex-direction: column; align-items: center; }
            .mobile-header-spacing { margin-bottom: 1rem; }
            .mobile-button-stack { flex-direction: column; }
            .mobile-button-spacing { margin-bottom: 0.5rem; }
            .mobile-nav-stack { flex-direction: column; align-items: center; }
            .mobile-nav-spacing { margin-bottom: 1rem; }
        }
    </style>
</head>
<body class="bg-gradient-to-br from-blue-50 to-indigo-100 min-h-screen">
    <div class="container mx-auto px-4 py-8">
        <!-- Header -->
        <div class="flex justify-between items-center mb-12 mobile-nav-stack">
            <div class="flex items-center space-x-2 mobile-full-width mobile-text-center mobile-nav-spacing">
                <a href="?lang=en" class="px-3 py-1 text-sm rounded-md <?php echo $_SESSION['language'] == 'en' ? 'bg-blue-600 text-white' : 'bg-gray-200 text-gray-700'; ?>">EN</a>
                <a href="?lang=zh" class="px-3 py-1 text-sm rounded-md <?php echo $_SESSION['language'] == 'zh' ? 'bg-blue-600 text-white' : 'bg-gray-200 text-gray-700'; ?>">中文</a>
            </div>
            <div class="text-center flex-1 mobile-full-width">
                <h1 class="text-4xl font-bold text-gray-900 mb-4"><?php echo translate('dashboard_title'); ?></h1>
                <p class="text-xl text-gray-600"><?php echo translate('dashboard_subtitle'); ?></p>
            </div>
            <div class="flex-shrink-0 flex items-center space-x-4 mobile-full-width mobile-text-center mobile-button-stack">
                <!-- Desktop Navigation (hidden on mobile) -->
                <div class="hidden md:flex items-center space-x-4">
                    <a href="../competition.php" class="bg-green-600 text-white px-6 py-3 rounded-lg hover:bg-green-700 transition font-medium">
                        <?php echo translate('browse_competitions'); ?>
                    </a>
                    <a href="competitor_settings.php" class="bg-blue-600 text-white px-6 py-3 rounded-lg hover:bg-blue-700 transition font-medium">
                        <?php echo translate('settings'); ?>
                    </a>
                    <a href="../logout.php" class="bg-red-600 text-white px-6 py-3 rounded-lg hover:bg-red-700 transition font-medium">
                        <?php echo translate('logout'); ?>
                    </a>
                </div>
                
                <!-- Mobile Dropdown Menu -->
                <div class="relative md:hidden">
                    <button id="mobileMenuButton" class="bg-gray-800 text-white p-2 rounded-lg hover:bg-gray-700 transition-colors">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/>
                        </svg>
                    </button>
                    <div id="mobileMenu" class="absolute right-0 mt-2 w-48 bg-white rounded-lg shadow-xl border border-gray-200 hidden z-50">
                        <div class="py-2">
                            <a href="../competition.php" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100 transition-colors">
                                🔍 <?php echo translate('browse_competitions'); ?>
                            </a>
                            <a href="competitor_settings.php" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100 transition-colors">
                                ⚙️ <?php echo translate('settings'); ?>
                            </a>
                            <a href="../logout.php" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100 transition-colors">
                                🚪 <?php echo translate('logout'); ?>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Upcoming Competitions -->
        <div class="bg-white rounded-lg shadow-md p-6 mb-8">
            <div class="flex justify-between items-center mb-4 mobile-stack">
                <h2 class="text-xl font-semibold text-gray-800 mobile-text-center mobile-full-width"><?php echo translate('upcoming_competitions'); ?></h2>
                <a href="../competition.php" class="text-blue-600 hover:text-blue-800 text-sm font-medium mobile-text-center mobile-full-width mobile-margin-top">
                    <?php echo translate('view_all_competitions'); ?> →
                </a>
            </div>
            
            <?php if (!empty($upcoming_competitions)): ?>
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4 mobile-grid">
                    <?php foreach ($upcoming_competitions as $comp): ?>
                        <div class="bg-gradient-to-br from-blue-50 to-indigo-50 rounded-lg p-4 border border-blue-200">
                            <h3 class="text-lg font-bold text-blue-800 mb-2"><?php echo htmlspecialchars($comp['name']); ?></h3>
                            <div class="space-y-2 text-sm">
                                <div class="flex items-center text-blue-600">
                                    <svg class="w-4 h-4 mr-2" fill="currentColor" viewBox="0 0 20 20">
                                        <path fill-rule="evenodd" d="M6 2a1 1 0 00-1 1v1H4a2 2 0 00-2 2v10a2 2 0 002 2h12a2 2 0 002-2V6a2 2 0 00-2-2h-1V3a1 1 0 10-2 0v1H7V3a1 1 0 00-1-1zm0 5a1 1 0 000 2h8a1 1 0 100-2H6z" clip-rule="evenodd"/>
                                    </svg>
                                    <?php echo date('F j, Y', strtotime($comp['date'])); ?>
                                </div>
                                <div class="flex items-center text-blue-600">
                                    <svg class="w-4 h-4 mr-2" fill="currentColor" viewBox="0 0 20 20">
                                        <path fill-rule="evenodd" d="M5.05 4.05a7 7 0 119.9 9.9L10 18.9l-4.95-4.95a7 7 0 010-9.9zM10 11a2 2 0 100-4 2 2 0 000 4z" clip-rule="evenodd"/>
                                    </svg>
                                    <?php echo htmlspecialchars($comp['location']); ?>
                                </div>
                                <div class="flex items-center text-blue-600">
                                    <svg class="w-4 h-4 mr-2" fill="currentColor" viewBox="0 0 20 20">
                                        <path fill-rule="evenodd" d="M10 9a3 3 0 100-6 3 3 0 000 6zm-7 9a7 7 0 1114 0H3z" clip-rule="evenodd"/>
                                    </svg>
                                    <?php echo $comp['available_spots']; ?> spots available
                                </div>
                            </div>
                            
                            <?php if ($comp['user_registered']): ?>
                                <div class="mt-3 p-2 bg-green-100 rounded text-center">
                                    <span class="text-green-800 text-sm font-medium">✓ <?php echo translate('registered_for_this_competition'); ?></span>
                                </div>
                            <?php else: ?>
                                <div class="mt-3">
                                    <?php if (strtotime($comp['registration_deadline']) > time()): ?>
                                        <a href="../competition.php?competition_id=<?php echo $comp['id']; ?>" 
                                           class="w-full bg-blue-600 text-white px-4 py-3 rounded-lg hover:bg-blue-700 transition-colors text-sm font-medium text-center block mt-4">
                                            <?php echo translate('register_now'); ?>
                                        </a>
                                    <?php else: ?>
                                        <div class="p-2 bg-red-100 rounded text-center mt-4">
                                            <span class="text-red-800 text-sm font-medium"><?php echo translate('registration_closed'); ?></span>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="text-center py-8">
                    <div class="text-4xl mb-4 text-gray-300">
                        <svg class="w-16 h-16 mx-auto" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M6 2a1 1 0 00-1 1v1H4a2 2 0 00-2 2v10a2 2 0 002 2h12a2 2 0 002-2V6a2 2 0 00-2-2h-1V3a1 1 0 10-2 0v1H7V3a1 1 0 00-1-1zm0 5a1 1 0 000 2h8a1 1 0 100-2H6z" clip-rule="evenodd"/>
                        </svg>
                    </div>
                    <h3 class="text-lg font-semibold text-gray-700 mb-2"><?php echo translate('no_upcoming_competitions'); ?></h3>
                    <p class="text-gray-500 mb-4"><?php echo translate('no_upcoming_competitions_desc'); ?></p>
                    <a href="../competition.php" class="bg-blue-600 text-white px-6 py-3 rounded-lg hover:bg-blue-700 transition font-medium">
                        <?php echo translate('browse_all_competitions'); ?>
                    </a>
                </div>
            <?php endif; ?>
        </div>

        <!-- User Profile Section -->
        <?php if ($user_details): ?>
        <div class="bg-white rounded-xl shadow-lg p-6 mb-8">
            <div class="flex items-center space-x-6">
                <div class="flex-shrink-0">
                    <?php if ($user_details['profile_picture_url'] && !empty($user_details['profile_picture_url'])): ?>
                        <img src="../<?php echo htmlspecialchars($user_details['profile_picture_url']); ?>" 
                             alt="Profile Picture" 
                             class="w-20 h-20 rounded-full object-cover border-4 border-gray-200"
                             onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
                        <div class="w-20 h-20 rounded-full bg-gray-300 flex items-center justify-center border-4 border-gray-200" style="display: none;">
                            <span class="text-gray-600 font-bold text-2xl">
                                <?php echo strtoupper(substr($user_details['first_name'], 0, 1)); ?>
                            </span>
                        </div>
                    <?php else: ?>
                        <div class="w-20 h-20 rounded-full bg-gray-300 flex items-center justify-center border-4 border-gray-200">
                            <span class="text-gray-600 font-bold text-2xl">
                                <?php echo strtoupper(substr($user_details['first_name'], 0, 1)); ?>
                            </span>
                        </div>
                    <?php endif; ?>
                </div>
                <div class="flex-1">
                    <h2 class="text-2xl font-bold text-gray-900">
                        <?php echo htmlspecialchars($user_details['first_name'] . ' ' . $user_details['last_name']); ?>
                    </h2>
                    <div class="flex flex-wrap gap-4 mt-2 text-gray-600">
                        <?php if ($user_age !== null): ?>
                            <div class="flex items-center">
                                <svg class="w-4 h-4 mr-2" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm1-12a1 1 0 10-2 0v4a1 1 0 00.293.707l2.828 2.829a1 1 0 101.415-1.415L11 9.586V6z" clip-rule="evenodd"/>
                                </svg>
                                <?php echo translate('age'); ?>: <?php echo $user_age; ?> <?php echo translate('years_old'); ?>
                            </div>
                        <?php endif; ?>
                        <?php if ($user_details['belt_color']): ?>
                            <div class="flex items-center">
                                <svg class="w-4 h-4 mr-2" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M6.267 3.455a3.066 3.066 0 001.745-.723 3.066 3.066 0 013.976 0 3.066 3.066 0 001.745.723 3.066 3.066 0 012.812 2.812c.051.643.304 1.254.723 1.745a3.066 3.066 0 010 3.976 3.066 3.066 0 00-.723 1.745 3.066 3.066 0 01-2.812 2.812 3.066 3.066 0 00-1.745.723 3.066 3.066 0 01-3.976 0 3.066 3.066 0 00-1.745-.723 3.066 3.066 0 01-2.812-2.812 3.066 3.066 0 00-.723-1.745 3.066 3.066 0 010-3.976 3.066 3.066 0 00.723-1.745 3.066 3.066 0 012.812-2.812zm7.44 5.252a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
                                </svg>
                                <?php echo translate('belt'); ?>: <?php echo htmlspecialchars($user_details['belt_color']); ?>
                            </div>
                        <?php endif; ?>
                        <?php if ($user_details['academy_name']): ?>
                            <div class="flex items-center">
                                <?php if ($user_details['academy_logo']): ?>
                                    <img src="<?php echo htmlspecialchars($user_details['academy_logo']); ?>" 
                                         alt="<?php echo htmlspecialchars($user_details['academy_name']); ?> Logo" 
                                         class="w-6 h-6 mr-2 object-contain">
                                <?php else: ?>
                                    <svg class="w-4 h-4 mr-2" fill="currentColor" viewBox="0 0 20 20">
                                        <path fill-rule="evenodd" d="M4 4a2 2 0 00-2 2v4a2 2 0 002 2V6h10a2 2 0 00-2-2H4zm2 6a2 2 0 012-2h8a2 2 0 012 2v4a2 2 0 01-2 2H8a2 2 0 01-2-2v-4zm6 4a2 2 0 100-4 2 2 0 000 4z" clip-rule="evenodd"/>
                                    </svg>
                                <?php endif; ?>
                                
                                <?php echo translate('academy'); ?>: <?php echo htmlspecialchars($user_details['academy_name']); ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <!-- Message Display -->
        <?php if ($message): ?>
            <div class="mb-8 p-4 rounded-lg <?php echo $message_type === 'success' ? 'bg-green-100 text-green-700 border border-green-200' : 'bg-red-100 text-red-700 border border-red-200'; ?>">
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>

        <!-- Pending Competitions Alert -->
        <?php 
        $pending_competitions = array_filter($competitions, function($comp) {
            $status = strtolower($comp['info']['status'] ?? 'pending');
            return in_array($status, ['pending', 'pending_approval']);
        });
        
        if (!empty($pending_competitions)): ?>
            <div class="mb-8 p-4 bg-yellow-50 border border-yellow-200 rounded-lg">
                <div class="flex items-center">
                    <svg class="w-5 h-5 text-yellow-600 mr-2" fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/>
                    </svg>
                    <h3 class="text-lg font-semibold text-yellow-800">
                        <?php echo translate('pending_competitions'); ?> (<?php echo count($pending_competitions); ?>)
                    </h3>
                </div>
                <p class="text-yellow-700 mt-2">
                    <?php echo str_replace('{count}', count($pending_competitions), translate('pending_competitions_desc')); ?>
                </p>
            </div>
        <?php endif; ?>

        <?php if (empty($competitions)): ?>
            <!-- No Competitions -->
            <div class="text-center py-16">
                <div class="text-6xl mb-4 text-gray-300">
                    <svg class="w-24 h-24 mx-auto" fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M6.267 3.455a3.066 3.066 0 001.745-.723 3.066 3.066 0 013.976 0 3.066 3.066 0 001.745.723 3.066 3.066 0 012.812 2.812c.051.643.304 1.254.723 1.745a3.066 3.066 0 010 3.976 3.066 3.066 0 00-.723 1.745 3.066 3.066 0 01-2.812 2.812 3.066 3.066 0 00-1.745.723 3.066 3.066 0 01-3.976 0 3.066 3.066 0 00-1.745-.723 3.066 3.066 0 01-2.812-2.812 3.066 3.066 0 00-.723-1.745 3.066 3.066 0 010-3.976 3.066 3.066 0 00.723-1.745 3.066 3.066 0 012.812-2.812zm7.44 5.252a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
                    </svg>
                </div>
                <h2 class="text-2xl font-semibold text-gray-700 mb-2"><?php echo translate('no_competitions_title'); ?></h2>
                <p class="text-gray-500 mb-6"><?php echo translate('no_competitions_desc'); ?></p>
                <div class="space-y-4">
                    <a href="competition.php" class="bg-blue-600 text-white px-6 py-3 rounded-lg hover:bg-blue-700 font-medium">
                        <?php echo translate('find_competitions'); ?>
                    </a>
                </div>
            </div>
        <?php else: ?>
            <!-- Competition Summary -->
            <div class="mb-8 bg-white rounded-lg shadow-md p-6">
                <h2 class="text-xl font-semibold text-gray-800 mb-4"><?php echo translate('summary_title'); ?></h2>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div class="text-center p-4 bg-blue-50 rounded-lg">
                        <div class="text-2xl font-bold text-blue-600"><?php echo count($competitions); ?></div>
                        <div class="text-sm text-blue-600"><?php echo translate('total_competitions'); ?></div>
                    </div>
                    <div class="text-center p-4 bg-green-50 rounded-lg">
                        <div class="text-2xl font-bold text-green-600"><?php echo count(array_filter($competitions, function($comp) { return strtolower($comp['info']['status'] ?? '') === 'active'; })); ?></div>
                        <div class="text-sm text-green-600"><?php echo translate('active'); ?></div>
                    </div>
                    <div class="text-center p-4 bg-yellow-50 rounded-lg">
                        <div class="text-2xl font-bold text-yellow-600"><?php echo count($pending_competitions); ?></div>
                        <div class="text-sm text-yellow-600"><?php echo translate('pending'); ?></div>
                    </div>
                </div>
            </div>
            <!-- Competition Cards -->
            <div class="space-y-8">
                <?php foreach ($competitions as $competition_id => $competition): ?>
                    <div class="bg-white rounded-2xl shadow-xl overflow-hidden bracket-card">
                        <!-- Competition Header -->
                        <div class="bg-gradient-to-r from-blue-600 to-purple-600 text-white p-6">
                            <div class="flex flex-col md:flex-row justify-between items-start md:items-center">
                                <div>
                                    <h2 class="text-2xl font-bold mb-2"><?php echo htmlspecialchars($competition['info']['name']); ?></h2>
                                    
                                    <!-- Competition Status Badge -->
                                    <div class="mb-3">
                                        <?php
                                        $status = $competition['info']['status'] ?? 'pending';
                                        $status_color = '';
                                        $status_text = '';
                                        
                                        switch(strtolower($status)) {
                                            case 'active':
                                            case 'confirmed':
                                                $status_color = 'bg-green-500';
                                                $status_text = 'Active';
                                                break;
                                            case 'pending':
                                            case 'pending_approval':
                                                $status_color = 'bg-yellow-500';
                                                $status_text = 'Pending Approval';
                                                break;
                                            case 'cancelled':
                                                $status_color = 'bg-red-500';
                                                $status_text = 'Cancelled';
                                                break;
                                            case 'completed':
                                                $status_color = 'bg-gray-500';
                                                $status_text = 'Completed';
                                                break;
                                            default:
                                                $status_color = 'bg-blue-500';
                                                $status_text = ucfirst($status);
                                        }
                                        ?>
                                        <span class="inline-block px-3 py-1 rounded-full text-xs font-semibold text-white <?php echo $status_color; ?>">
                                            <?php echo htmlspecialchars($status_text); ?>
                                        </span>
                                    </div>
                                    
                                    <div class="flex flex-wrap gap-4 text-blue-100">
                                        <div class="flex items-center">
                                            <svg class="w-4 h-4 mr-2" fill="currentColor" viewBox="0 0 20 20">
                                                <path fill-rule="evenodd" d="M6 2a1 1 0 00-1 1v1H4a2 2 0 00-2 2v10a2 2 0 002 2h12a2 2 0 002-2V6a2 2 0 00-2-2h-1V3a1 1 0 10-2 0v1H7V3a1 1 0 00-1-1zm0 5a1 1 0 000 2h8a1 1 0 100-2H6z" clip-rule="evenodd"/>
                                            </svg>
                                            <?php echo date('F j, Y', strtotime($competition['info']['date'])); ?>
                                        </div>
                                        <div class="flex items-center">
                                            <svg class="w-4 h-4 mr-2" fill="currentColor" viewBox="0 0 20 20">
                                                <path fill-rule="evenodd" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" clip-rule="evenodd"/>
                                            </svg>
                                            <?php 
                                            if (isset($competition['info']['start_time']) && $competition['info']['start_time']) {
                                                $time = new DateTime($competition['info']['start_time']);
                                                echo $time->format('g:i A');
                                            } else {
                                                echo '9:00 AM';
                                            }
                                            ?>
                                        </div>
                                        <div class="flex items-center">
                                            <svg class="w-4 h-4 mr-2" fill="currentColor" viewBox="0 0 20 20">
                                                <path fill-rule="evenodd" d="M5.05 4.05a7 7 0 119.9 9.9L10 18.9l-4.95-4.95a7 7 0 010-9.9zM10 11a2 2 0 100-4 2 2 0 000 4z" clip-rule="evenodd"/>
                                            </svg>
                                            <?php echo htmlspecialchars($competition['info']['location']); ?>
                                        </div>
                                    </div>
                                </div>
                                <div class="mt-4 md:mt-0 text-right">
                                    <div class="text-sm text-blue-100 mb-1"><?php echo translate('registration_deadline'); ?></div>
                                    <div class="text-lg font-semibold">
                                        <?php 
                                        $deadline = strtotime($competition['info']['registration_deadline']);
                                        $now = time();
                                        if ($deadline > $now) {
                                            echo date('M j, Y', $deadline);
                                        } else {
                                            echo '<span class="text-red-300">' . translate('closed') . '</span>';
                                        }
                                        ?>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Competition Status -->
                        <div class="px-6 py-4 bg-gray-50 border-b">
                            <div class="flex items-center justify-between">
                                <div class="flex items-center space-x-4">
                                    <span class="text-sm text-gray-600"><?php echo translate('status'); ?>:</span>
                                    <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium
                                        <?php 
                                        switch($competition['info']['status']) {
                                            case 'open': echo 'bg-green-100 text-green-800'; break;
                                            case 'active': echo 'bg-blue-100 text-blue-800'; break;
                                            case 'closed': echo 'bg-red-100 text-red-800'; break;
                                            default: echo 'bg-gray-100 text-gray-800';
                                        }
                                        ?>">
                                        <?php echo ucfirst($competition['info']['status']); ?>
                                    </span>
                                </div>
                                <div class="flex items-center space-x-4">
                                    <div class="text-sm text-gray-500">
                                        <?php echo count($competition['entries']); ?> <?php echo translate('divisions'); ?>
                                    </div>
                                    <button onclick="showAllDivisions(<?php echo $competition_id; ?>)" 
                                            class="bg-indigo-600 text-white px-4 py-2 rounded-lg hover:bg-indigo-700 transition-colors text-sm font-medium">
                                        <?php echo translate('view_all_divisions'); ?>
                                    </button>
                                </div>
                            </div>
                        </div>

                        <!-- Division Cards -->
                        <div class="p-6">
                            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                                <?php foreach ($competition['entries'] as $entry): ?>
                                    <div class="bg-gradient-to-br from-gray-50 to-white rounded-xl border border-gray-200 p-6 division-badge" data-entry-id="<?php echo $entry['id']; ?>">
                                        <div class="text-center mb-4">
                                            <h3 class="text-xl font-semibold text-gray-800 age-division"><?php echo htmlspecialchars($entry['age_division']); ?></h3>
                                        </div>
                                        
                                        <div class="space-y-3 mb-4">
                                            <div class="flex justify-between items-center">
                                                <span class="text-sm text-gray-600"><?php echo translate('weight_class'); ?>:</span>
                                                <span class="font-medium text-gray-800"><?php echo htmlspecialchars($entry['weight_class']); ?></span>
                                            </div>
                                            <div class="flex justify-between items-center">
                                                <span class="text-sm text-gray-600"><?php echo translate('belt_level'); ?>:</span>
                                                <span class="font-medium text-gray-800"><?php echo htmlspecialchars($entry['belt_level']); ?></span>
                                            </div>
                                            <div class="flex justify-between items-center">
                                                <span class="text-sm text-gray-600"><?php echo translate('registration'); ?>:</span>
                                                <span class="font-medium text-gray-800"><?php echo date('M j', strtotime($entry['registration_date'])); ?></span>
                                            </div>
                                        </div>

                                        <!-- Division Switch Form -->
                                        <?php if (strtotime($competition['info']['registration_deadline']) > time()): ?>
                                            <button onclick="openDivisionSwitch(<?php echo $entry['id']; ?>, <?php echo $competition_id; ?>, '<?php echo htmlspecialchars(addslashes($entry['age_division'])); ?>', '<?php echo htmlspecialchars(addslashes($entry['weight_class'])); ?>', '<?php echo htmlspecialchars(addslashes($entry['belt_level'])); ?>')" 
                                                    class="w-full bg-blue-600 text-white py-2 px-4 rounded-lg hover:bg-blue-700 transition-colors text-sm font-medium">
                                                <?php echo translate('switch_division'); ?>
                                            </button>
                                        <?php else: ?>
                                            <div class="text-center text-sm text-gray-500 py-2">
                                                <?php echo translate('registration_closed'); ?>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <!-- All Divisions Modal -->
    <div id="allDivisionsModal" class="fixed inset-0 bg-black bg-opacity-50 hidden z-50">
        <div class="flex items-center justify-center min-h-screen p-4">
            <div class="bg-white rounded-2xl shadow-2xl max-w-4xl w-full max-h-[90vh] overflow-y-auto">
                <div class="p-6">
                    <div class="flex justify-between items-center mb-6">
                        <div>
                            <h3 class="text-xl font-bold text-gray-900"><?php echo translate('all_divisions_title'); ?></h3>
                            <p class="text-sm text-gray-600 mt-1"><?php echo translate('all_divisions_subtitle'); ?></p>
                        </div>
                        <button onclick="closeAllDivisions()" class="text-gray-400 hover:text-gray-600">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                            </svg>
                        </button>
                    </div>
                    
                    <div id="allDivisionsContainer" class="space-y-4">
                        <!-- Divisions will be populated here by JavaScript -->
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Division Switch Modal -->
    <div id="divisionSwitchModal" class="fixed inset-0 bg-black bg-opacity-50 hidden z-50">
        <div class="flex items-center justify-center min-h-screen p-4">
            <div class="bg-white rounded-2xl shadow-2xl max-w-md w-full max-h-[90vh] overflow-y-auto">
                <div class="p-6">
                    <div class="flex justify-between items-center mb-6">
                        <h3 class="text-xl font-bold text-gray-900"><?php echo translate('switch_division_title'); ?></h3>
                        <button onclick="closeDivisionSwitch()" class="text-gray-400 hover:text-gray-600">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                            </svg>
                        </button>
                    </div>
                    
                    <form id="divisionSwitchForm" method="POST">
                        <input type="hidden" name="action" value="switch_division">
                        <input type="hidden" name="entry_id" id="switchEntryId">
                        
                        <div class="space-y-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2"><?php echo translate('age_division'); ?></label>
                                <select name="new_age_division" id="newAgeDivision" required class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                                    <option value=""><?php echo translate('select_age_division'); ?></option>
                                </select>
                            </div>
                            
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2"><?php echo translate('weight_class'); ?></label>
                                <select name="new_weight_class" id="newWeightClass" required class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                                    <option value=""><?php echo translate('select_weight_class'); ?></option>
                                </select>
                            </div>
                            
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2"><?php echo translate('belt_level'); ?></label>
                                <select name="new_belt_level" id="newBeltLevel" required class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                                    <option value=""><?php echo translate('select_belt_level'); ?></option>
                                </select>
                            </div>
                        </div>
                        
                        <div class="flex space-x-3 mt-6">
                            <button type="button" onclick="closeDivisionSwitch()" class="flex-1 bg-gray-300 text-gray-700 py-2 px-4 rounded-lg hover:bg-gray-400 transition-colors">
                                <?php echo translate('cancel'); ?>
                            </button>
                            <button type="submit" class="flex-1 bg-blue-600 text-white py-2 px-4 rounded-lg hover:bg-blue-700 transition-colors">
                                <?php echo translate('switch_division'); ?>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script>
        const allAvailableDivisions = <?php echo json_encode($available_divisions_by_competition); ?>;
        const userAge = <?php echo $user_age ?? 'null'; ?>;

        // Division switching functionality
        function openDivisionSwitch(entryId, competitionId, currentAgeDivision, currentWeightClass, currentBeltLevel) {
            document.getElementById('switchEntryId').value = entryId;
            
            const competitionDivisions = allAvailableDivisions[competitionId] || [];
            
            // Filter age divisions based on user's age
            const eligibleAgeDivisions = [...new Set(competitionDivisions.map(d => d.age_division))].filter(ageDivision => {
                if (userAge === null) return true; // If age is unknown, show all
                if (ageDivision.includes('MASTER') && userAge < 30) return false;
                if (ageDivision.includes('ADULT') && userAge < 18) return false;
                // Kids can be in kid divisions. This logic is simplified; server-side is the authority.
                return true;
            });

            const ageSelect = document.getElementById('newAgeDivision');
            ageSelect.innerHTML = `<option value=""><?php echo translate('select_age_division'); ?></option>`;
            
            eligibleAgeDivisions.forEach(division => {
                const option = document.createElement('option');
                option.value = division;
                option.textContent = division;
                ageSelect.appendChild(option);
            });
            
            ageSelect.value = currentAgeDivision;

            // Populate weight classes and belt levels based on selected age division
            function updateDependentDropdowns() {
                const selectedAgeDivision = ageSelect.value;
                const weightSelect = document.getElementById('newWeightClass');
                const beltSelect = document.getElementById('newBeltLevel');
                
                weightSelect.innerHTML = `<option value=""><?php echo translate('select_weight_class'); ?></option>`;
                beltSelect.innerHTML = `<option value=""><?php echo translate('select_belt_level'); ?></option>`;
                
                if (selectedAgeDivision) {
                    const relevantDivisions = competitionDivisions.filter(d => d.age_division === selectedAgeDivision);
                    
                    const weightClasses = [...new Set(relevantDivisions.map(d => d.weight_class))];
                    weightClasses.forEach(weight => {
                        const option = document.createElement('option');
                        option.value = weight;
                        option.textContent = weight;
                        weightSelect.appendChild(option);
                    });
                    
                    let beltLevels = [...new Set(relevantDivisions.map(d => d.belt_level))];
                    // Add Grey and White belts for kids divisions
                    if (selectedAgeDivision.toUpperCase().includes('KID')) {
                        if (!beltLevels.includes('Grey')) beltLevels.unshift('Grey');
                        if (!beltLevels.includes('White')) beltLevels.unshift('White');
                    }

                    beltLevels.forEach(belt => {
                        const option = document.createElement('option');
                        option.value = belt;
                        option.textContent = belt;
                        beltSelect.appendChild(option);
                    });
                }
            }
            
            ageSelect.addEventListener('change', updateDependentDropdowns);
            
            // Initial population
            updateDependentDropdowns();
            document.getElementById('newWeightClass').value = currentWeightClass;
            document.getElementById('newBeltLevel').value = currentBeltLevel;
            
            document.getElementById('divisionSwitchModal').classList.remove('hidden');
        }

        function closeDivisionSwitch() {
            document.getElementById('divisionSwitchModal').classList.add('hidden');
        }
        
        document.getElementById('divisionSwitchModal').addEventListener('click', function(e) {
            if (e.target === this) {
                closeDivisionSwitch();
            }
        });
        
        // All Divisions Modal Functions
        function showAllDivisions(competitionId) {
            fetch(`get_all_divisions.php?competition_id=${competitionId}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        displayAllDivisions(data.divisions);
                        document.getElementById('allDivisionsModal').classList.remove('hidden');
                    } else {
                        alert('Error loading divisions: ' + (data.message || 'Unknown error'));
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('Error loading divisions. Please try again.');
                });
        }
        
        function displayAllDivisions(divisions) {
            const container = document.getElementById('allDivisionsContainer');
            container.innerHTML = '';
            
            const divisionsWithCompetitors = divisions.filter(division => division && division.competitors && division.competitors.length > 0);
            
            if (divisionsWithCompetitors.length === 0) {
                container.innerHTML = `<p class="text-gray-500 text-center py-8"><?php echo translate('no_competitors_yet'); ?></p>`;
                return;
            }
            
            const gridContainer = document.createElement('div');
            gridContainer.className = 'grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6';
            
            divisionsWithCompetitors.forEach(division => {
                const competitorList = division.competitors.map(competitor => `
                    <div class="flex items-center space-x-3 p-2 bg-gray-50 rounded">
                        <div class="flex-shrink-0">
                            ${competitor.profile_picture_url ? 
                                `<img src="../${competitor.profile_picture_url}" alt="Profile" class="w-8 h-8 rounded-full object-cover">` :
                                `<div class="w-8 h-8 rounded-full bg-gray-300 flex items-center justify-center">
                                    <span class="text-gray-600 font-bold text-xs">${(competitor.first_name || 'U').charAt(0)}</span>
                                 </div>`
                            }
                        </div>
                        <div class="flex-1 min-w-0">
                            <p class="font-medium text-gray-800 text-sm truncate">${competitor.first_name || ''} ${competitor.last_name || ''}</p>
                            <p class="text-xs text-gray-500"><?php echo translate('age'); ?>: ${competitor.age || 'N/A'}</p>
                        </div>
                    </div>
                `).join('');

                const divisionCard = document.createElement('div');
                divisionCard.className = 'bg-gradient-to-br from-gray-50 to-white rounded-xl border border-gray-200 p-6';
                divisionCard.innerHTML = `
                    <div class="text-center mb-4">
                        <h3 class="text-xl font-semibold text-gray-800">${division.age_division}</h3>
                    </div>
                    <div class="space-y-3 mb-4">
                        <div class="flex justify-between items-center">
                            <span class="text-sm text-gray-600"><?php echo translate('weight_class'); ?>:</span>
                            <span class="font-medium text-gray-800">${division.weight_class}</span>
                        </div>
                        <div class="flex justify-between items-center">
                            <span class="text-sm text-gray-600"><?php echo translate('belt_level'); ?>:</span>
                            <span class="font-medium text-gray-800">${division.belt_level}</span>
                        </div>
                        <div class="flex justify-between items-center">
                            <span class="text-sm text-gray-600"><?php echo translate('competitors'); ?>:</span>
                            <span class="font-medium text-gray-800">${division.competitor_count}</span>
                        </div>
                    </div>
                    <div class="space-y-2">
                        <h4 class="text-sm font-medium text-gray-700 text-center mb-2"><?php echo translate('registered_competitors'); ?>:</h4>
                        ${competitorList}
                    </div>
                `;
                gridContainer.appendChild(divisionCard);
            });
            
            container.appendChild(gridContainer);
        }
        
        function closeAllDivisions() {
            document.getElementById('allDivisionsModal').classList.add('hidden');
        }
        
        document.getElementById('allDivisionsModal').addEventListener('click', function(e) {
            if (e.target === this) {
                closeAllDivisions();
            }
        });
        
        // Mobile dropdown menu functionality
        const mobileMenuButton = document.getElementById('mobileMenuButton');
        const mobileMenu = document.getElementById('mobileMenu');
        
        // Toggle menu
        mobileMenuButton.addEventListener('click', function(e) {
            e.stopPropagation();
            mobileMenu.classList.toggle('hidden');
        });
        
        // Close menu when clicking outside
        document.addEventListener('click', function(e) {
            if (!mobileMenu.contains(e.target) && !mobileMenuButton.contains(e.target)) {
                mobileMenu.classList.add('hidden');
            }
        });
        
        // Close menu when pressing Escape key
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                mobileMenu.classList.add('hidden');
            }
        });
    </script>
</body>
</html>
