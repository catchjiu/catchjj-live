<?php
/**
 * View Brackets - Competitor Dashboard
 * 
 * Shows competition brackets for competitors to view their divisions
 */

// Enable error display for debugging - REMOVE OR COMMENT OUT ONCE DEPLOYED TO PRODUCTION
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Set error handler to log errors
set_error_handler(function($errno, $errstr, $errfile, $errline) {
    error_log("PHP Error [$errno]: $errstr in $errfile on line $errline");
    return false; // Let PHP handle the error as well
});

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

// Get current language
$lang = $_GET['lang'] ?? 'en';

// Set session language if not already set
if (!isset($_SESSION['language'])) {
    $_SESSION['language'] = $lang;
}

// Debug: Check if user is authenticated
if (!$user_id) {
    error_log("User not authenticated or no competition access");
    // Redirect to login if not authenticated
    header('Location: ../login.html');
    exit;
}

// Get all competitions with brackets
try {
    $brackets = getAllCompetitionBrackets();
} catch (Exception $e) {
    error_log("Error getting competition brackets: " . $e->getMessage());
    $brackets = [];
}

// Get all competitions for the filter dropdown
try {
    $all_competitions = getAllCompetitions();
} catch (Exception $e) {
    error_log("Error getting competitions: " . $e->getMessage());
    $all_competitions = [];
}

// Debug: Check if we have any data
if (empty($brackets)) {
    error_log("No brackets found - this might be normal if no competitions are registered yet");
}

// Debug: Check session and language
error_log("Session language: " . ($_SESSION['language'] ?? 'not set'));
error_log("GET language: " . ($lang ?? 'not set'));
error_log("User ID: " . ($user_id ?? 'not set'));

// Filter by competition if selected
$selected_competition = $_GET['competition_id'] ?? '';
$selected_division = $_GET['division'] ?? '';

$filtered_brackets = $brackets;

// Apply competition filter
if ($selected_competition) {
    $filtered_brackets = array_filter($filtered_brackets, function($bracket) use ($selected_competition) {
        return $bracket['competition_id'] == $selected_competition;
    });
}

// Apply division filter (adult/kids)
if ($selected_division) {
    $filtered_brackets = array_filter($filtered_brackets, function($bracket) use ($selected_division) {
        $age_division = strtolower($bracket['age_division'] ?? '');
        
        if ($selected_division === 'adult') {
            // Adult divisions typically include: Adult, Master 1, Master 2, Master 3, etc.
            return strpos($age_division, 'adult') !== false || 
                   strpos($age_division, 'master') !== false || 
                   strpos($age_division, 'senior') !== false;
        } elseif ($selected_division === 'kids') {
            // Kids divisions typically include: Kids, Youth, Juvenile, etc.
            return strpos($age_division, 'kids') !== false || 
                   strpos($age_division, 'youth') !== false || 
                   strpos($age_division, 'juvenile') !== false ||
                   strpos($age_division, 'kid') !== false;
        }
        
        return true;
    });
}

/**
 * Get all competition brackets
 */
function getAllCompetitionBrackets() {
    global $link;
    
    // Check database connection
    if (!$link) {
        error_log("Database connection failed in getAllCompetitionBrackets");
        throw new Exception("Database connection failed");
    }
    
    try {
        // First, let's check if the tables exist and have the right structure
        $check_tables = $link->query("SHOW TABLES LIKE 'competition_entries'");
        if (!$check_tables || $check_tables->num_rows == 0) {
            error_log("Table 'competition_entries' does not exist");
            throw new Exception("Required table 'competition_entries' does not exist");
        }
        
        // Check if there are any entries at all
        $check_entries = $link->query("SELECT COUNT(*) as count FROM competition_entries");
        if ($check_entries) {
            $entry_count = $check_entries->fetch_assoc()['count'];
            error_log("Found $entry_count entries in competition_entries table");
        }
        
        // Get all competition entries grouped by bracket criteria
        $stmt = $link->prepare("
            SELECT 
                c.id as competition_id,
                c.name as competition_name,
                c.date as competition_date,
                c.start_time as competition_start_time,
                c.location as competition_location,
                COALESCE(ce.belt_level, 'Unknown') as belt_level,
                COALESCE(ce.age_division, 'Unknown') as age_division,
                COALESCE(ce.weight_class, 'Unknown') as weight_class,
                COALESCE(ce.gender, 'Unknown') as gender,
                COALESCE(ce.weight, 'Unknown') as weight,
                COUNT(ce.id) as competitor_count,
                GROUP_CONCAT(
                    CONCAT(u.first_name, ' ', u.last_name, ' (', COALESCE(ce.weight, 'N/A'), 'kg) - ', COALESCE(a.name, 'Unknown Academy')) 
                    ORDER BY u.first_name, u.last_name 
                    SEPARATOR ', '
                ) as competitors,
                GROUP_CONCAT(ce.id ORDER BY u.first_name, u.last_name SEPARATOR ',') as entry_ids,
                GROUP_CONCAT(
                    CONCAT(u.id, ':', COALESCE(u.profile_picture_url, ''), ':', u.first_name, ':', u.last_name, ':', COALESCE(ce.weight, 'N/A'), ':', COALESCE(a.name, 'Unknown Academy'))
                    ORDER BY u.first_name, u.last_name 
                    SEPARATOR '|'
                ) as competitor_details
            FROM competitions c
            INNER JOIN competition_entries ce ON c.id = ce.competition_id
            INNER JOIN users u ON ce.user_id = u.id
            LEFT JOIN academies a ON ce.academy_id = a.id
            WHERE ce.registration_status = 'confirmed'
            GROUP BY c.id, ce.belt_level, ce.age_division, ce.weight_class, ce.gender
            ORDER BY c.date ASC, ce.belt_level ASC, ce.age_division ASC, ce.weight_class ASC, ce.gender ASC
        ");
        if (!$stmt) {
            error_log("Failed to prepare statement: " . $link->error);
            throw new Exception("Failed to prepare statement: " . $link->error);
        }
        
        $stmt->execute();
        
        if ($stmt->error) {
            error_log("SQL Error in getAllCompetitionBrackets: " . $stmt->error);
            throw new Exception("Database error: " . $stmt->error);
        }
        
        $result = $stmt->get_result();
        
        $brackets = [];
        while ($row = $result->fetch_assoc()) {
            $brackets[] = $row;
        }
        
        return $brackets;
        
    } catch (Exception $e) {
        error_log("Get all competition brackets error: " . $e->getMessage());
        return [];
    }
}

/**
 * Get all competitions
 */
function getAllCompetitions() {
    global $link;
    
    // Check database connection
    if (!$link) {
        error_log("Database connection failed in getAllCompetitions");
        throw new Exception("Database connection failed");
    }
    
    try {
        $stmt = $link->prepare("
            SELECT id, name, date, start_time, location, description, registration_deadline, max_participants, status
            FROM competitions
            WHERE status IN ('upcoming', 'active')
            ORDER BY date DESC
        ");
        $stmt->execute();
        
        if ($stmt->error) {
            error_log("SQL Error in getAllCompetitions: " . $stmt->error);
            throw new Exception("Database error: " . $stmt->error);
        }
        
        $result = $stmt->get_result();
        
        $competitions = [];
        while ($row = $result->fetch_assoc()) {
            $competitions[] = $row;
        }
        
        return $competitions;
        
    } catch (Exception $e) {
        error_log("Get all competitions error: " . $e->getMessage());
        return [];
    }
}

/**
 * Get belt level display name
 */
function getBeltLevelDisplay($belt_level) {
    $belt_colors = [
        'white' => 'White Belt',
        'grey' => 'Grey Belt',
        'yellow' => 'Yellow Belt',
        'orange' => 'Orange Belt',
        'green' => 'Green Belt',
        'blue' => 'Blue Belt',
        'purple' => 'Purple Belt',
        'brown' => 'Brown Belt',
        'black' => 'Black Belt'
    ];
    
    return $belt_colors[strtolower($belt_level)] ?? ucfirst($belt_level);
}
?>
<!DOCTYPE html>
<html lang="<?php echo $lang; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo translate('view_brackets_title') ?? 'View Competition Brackets'; ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        .division-card {
            transition: all 0.3s ease;
            cursor: pointer;
        }
        .division-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.15);
            border-color: #3b82f6;
        }
        .division-card:active {
            transform: translateY(-1px);
        }
        .competitors-section {
            border-top: 1px solid #e5e7eb;
            background-color: #f9fafb;
            padding: 1rem;
            margin-top: 1rem;
            border-radius: 0 0 1rem 1rem;
        }
        .competitor-item {
            background: #f9fafb;
            border-radius: 0.5rem;
            padding: 0.5rem;
            margin: 0.25rem 0;
            border-left: 4px solid #3b82f6;
        }
        .competitor-profile-pic {
            width: 32px;
            height: 32px;
            border-radius: 50%;
            object-fit: cover;
            border: 2px solid #e5e7eb;
            flex-shrink: 0;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }
        .competitor-profile-pic:hover {
            transform: scale(1.1);
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.15);
        }
        .competition-filter {
            background: white;
            border-radius: 1rem;
            box-shadow: 0 3px 10px rgba(0, 0, 0, 0.1);
            padding: 1.5rem;
            margin-bottom: 2rem;
        }
        .stats-card {
            background: white;
            border-radius: 1rem;
            box-shadow: 0 3px 10px rgba(0, 0, 0, 0.1);
            padding: 1.5rem;
            margin-bottom: 1.5rem;
            text-align: center;
        }
        .stats-number {
            font-size: 2rem;
            font-weight: bold;
            color: #3b82f6;
        }
        .gender-badge {
            font-size: 0.75rem;
            padding: 0.25rem 0.5rem;
            border-radius: 0.75rem;
        }
        .gender-badge.male {
            background-color: #3b82f6 !important;
            color: white !important;
        }
        .gender-badge.female {
            background-color: #ec4899 !important;
            color: white !important;
        }
        .gender-badge.other {
            background-color: #6b7280 !important;
            color: white !important;
        }
        .division-filter .btn-group .btn {
            border-radius: 1.5rem;
            padding: 0.5rem 1.5rem;
            font-weight: 500;
            transition: all 0.3s ease;
        }
        .division-filter .btn-group .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(59, 130, 246, 0.3);
        }
        .division-filter .btn-group .btn.active {
            background-color: #3b82f6;
            border-color: #3b82f6;
            color: white;
            box-shadow: 0 4px 12px rgba(59, 130, 246, 0.4);
        }
    </style>
</head>
<body class="bg-gray-50">
    <!-- Navigation -->
    <nav class="bg-white shadow-lg">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between h-16">
                <div class="flex items-center">
                    <a href="competition.php" class="flex items-center text-gray-800 hover:text-blue-600 transition-colors">
                        <i class="fas fa-arrow-left mr-2"></i>
                        <span class="font-semibold">Back to Competitions</span>
                    </a>
                </div>
                <div class="flex items-center space-x-4">
                    <!-- Language Toggle -->
                    <div class="flex space-x-2">
                        <a href="?lang=en<?php echo $selected_competition ? '&competition_id=' . $selected_competition : ''; ?><?php echo $selected_division ? '&division=' . $selected_division : ''; ?>" 
                           class="px-3 py-1 rounded-md text-sm font-medium <?php echo $lang === 'en' ? 'bg-blue-100 text-blue-800' : 'text-gray-600 hover:text-gray-800'; ?>">
                            EN
                        </a>
                        <a href="?lang=zh<?php echo $selected_competition ? '&competition_id=' . $selected_competition : ''; ?><?php echo $selected_division ? '&division=' . $selected_division : ''; ?>" 
                           class="px-3 py-1 rounded-md text-sm font-medium <?php echo $lang === 'zh' ? 'bg-blue-100 text-blue-800' : 'text-gray-600 hover:text-gray-800'; ?>">
                            中
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </nav>

    <!-- Dashboard Header -->
    <div class="bg-gradient-to-r from-blue-600 to-purple-600 text-white py-16">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="text-center">
                <h1 class="text-4xl font-bold mb-4">Competition Brackets</h1>
                <p class="text-xl opacity-90">
                    View all competition brackets across all academies
                </p>
            </div>
        </div>
    </div>

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 -mt-8">
        <!-- Competition Filter -->
        <div class="competition-filter">
            <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between">
                <div class="mb-4 lg:mb-0">
                    <h5 class="text-lg font-semibold text-gray-900">
                        <i class="fas fa-filter mr-2"></i>Filter by Competition
                    </h5>
                </div>
                <div class="flex-1 lg:ml-8">
                    <form method="GET" class="flex">
                        <input type="hidden" name="lang" value="<?php echo $lang; ?>">
                        <select name="competition_id" class="flex-1 rounded-l-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500" onchange="this.form.submit()">
                            <option value="">All Competitions</option>
                            <?php foreach ($all_competitions as $competition): ?>
                                <option value="<?php echo $competition['id']; ?>" 
                                        <?php echo $selected_competition == $competition['id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($competition['name']); ?> 
                                    (<?php echo date('M j, Y', strtotime($competition['date'])); ?>
                                    <?php 
                                    if (isset($competition['start_time']) && $competition['start_time']) {
                                        $time = new DateTime($competition['start_time']);
                                        echo ' • ' . $time->format('g:i A');
                                    }
                                    ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <button type="submit" class="bg-blue-600 text-white px-4 py-2 rounded-r-lg hover:bg-blue-700 transition-colors">
                            <i class="fas fa-search"></i>
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <!-- Division Filter -->
        <div class="competition-filter division-filter">
            <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between">
                <div class="mb-4 lg:mb-0">
                    <h5 class="text-lg font-semibold text-gray-900">
                        <i class="fas fa-users mr-2"></i>Filter by Division
                    </h5>
                </div>
                <div class="flex-1 lg:ml-8">
                    <div class="flex space-x-2">
                        <a href="?lang=<?php echo $lang; ?><?php echo $selected_competition ? '&competition_id=' . $selected_competition : ''; ?>" 
                           class="px-4 py-2 border border-gray-300 rounded-lg text-gray-700 hover:bg-gray-50 transition-colors <?php echo $selected_division === '' ? 'bg-blue-100 border-blue-300 text-blue-800' : ''; ?>">
                            <i class="fas fa-globe mr-1"></i>All Divisions
                        </a>
                        <a href="?lang=<?php echo $lang; ?>&division=adult<?php echo $selected_competition ? '&competition_id=' . $selected_competition : ''; ?>" 
                           class="px-4 py-2 border border-gray-300 rounded-lg text-gray-700 hover:bg-gray-50 transition-colors <?php echo $selected_division === 'adult' ? 'bg-blue-100 border-blue-300 text-blue-800' : ''; ?>">
                            <i class="fas fa-user mr-1"></i>Adult Divisions
                        </a>
                        <a href="?lang=<?php echo $lang; ?>&division=kids<?php echo $selected_competition ? '&competition_id=' . $selected_competition : ''; ?>" 
                           class="px-4 py-2 border border-gray-300 rounded-lg text-gray-700 hover:bg-gray-50 transition-colors <?php echo $selected_division === 'kids' ? 'bg-blue-100 border-blue-300 text-blue-800' : ''; ?>">
                            <i class="fas fa-child mr-1"></i>Kids Divisions
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <!-- Filter Summary -->
        <?php if ($selected_competition || $selected_division): ?>
        <div class="bg-blue-50 border border-blue-200 rounded-lg p-4 mb-6">
            <div class="flex items-center justify-between">
                <div class="flex items-center">
                    <i class="fas fa-info-circle text-blue-600 mr-2"></i>
                    <span class="text-blue-800 font-medium">
                        <strong>Currently showing:</strong>
                        <?php 
                        $filters = [];
                        if ($selected_competition) {
                            $comp_name = '';
                            foreach ($all_competitions as $comp) {
                                if ($comp['id'] == $selected_competition) {
                                    $comp_name = $comp['name'];
                                    break;
                                }
                            }
                            $filters[] = 'Competition: ' . $comp_name;
                        }
                        if ($selected_division) {
                            $filters[] = 'Division: ' . ucfirst($selected_division);
                        }
                        echo ' ' . implode(' | ', $filters);
                        ?>
                    </span>
                </div>
                <a href="?lang=<?php echo $lang; ?>" class="bg-blue-600 text-white px-3 py-1 rounded-md text-sm hover:bg-blue-700 transition-colors">
                    <i class="fas fa-times mr-1"></i>Clear All Filters
                </a>
            </div>
        </div>
        <?php endif; ?>

        <!-- Statistics Row -->
        <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-6 gap-4 mb-8">
            <div class="stats-card">
                <div class="stats-number"><?php echo count($filtered_brackets); ?></div>
                <div class="text-gray-600">Total Brackets</div>
            </div>
            <div class="stats-card">
                <div class="stats-number">
                    <?php 
                    $adult_brackets = array_filter($filtered_brackets, function($b) {
                        $age_division = strtolower($b['age_division'] ?? '');
                        return strpos($age_division, 'adult') !== false || 
                               strpos($age_division, 'master') !== false || 
                               strpos($age_division, 'senior') !== false;
                    });
                    echo count($adult_brackets);
                    ?>
                </div>
                <div class="text-gray-600">Adult Brackets</div>
            </div>
            <div class="stats-card">
                <div class="stats-number">
                    <?php 
                    $kids_brackets = array_filter($filtered_brackets, function($b) {
                        $age_division = strtolower($b['age_division'] ?? '');
                        return strpos($age_division, 'kids') !== false || 
                               strpos($age_division, 'youth') !== false || 
                               strpos($age_division, 'juvenile') !== false ||
                               strpos($age_division, 'kid') !== false;
                    });
                    echo count($kids_brackets);
                    ?>
                </div>
                <div class="text-gray-600">Kids Brackets</div>
            </div>
            <div class="stats-card">
                <div class="stats-number">
                    <?php echo count(array_filter($filtered_brackets, function($b) { return strtolower($b['gender']) === 'male'; })); ?>
                </div>
                <div class="text-gray-600">Male Brackets</div>
            </div>
            <div class="stats-card">
                <div class="stats-number">
                    <?php echo count(array_filter($filtered_brackets, function($b) { return strtolower($b['gender']) === 'female'; })); ?>
                </div>
                <div class="text-gray-600">Female Brackets</div>
            </div>
            <div class="stats-card">
                <div class="stats-number">
                    <?php echo array_sum(array_column($filtered_brackets, 'competitor_count')); ?>
                </div>
                <div class="text-gray-600">Total Competitors</div>
            </div>
        </div>

        <?php if (empty($filtered_brackets)): ?>
            <!-- No Brackets Message -->
            <div class="text-center py-16">
                <div class="text-6xl text-gray-300 mb-4">
                    <i class="fas fa-sitemap"></i>
                </div>
                <h3 class="text-2xl font-semibold text-gray-700 mb-4">No Brackets Found</h3>
                <p class="text-gray-500 mb-6">
                    <?php if ($selected_competition): ?>
                        No brackets found for this competition. This might be because:
                        <ul class="mt-2 text-sm">
                            <li>• No competitors have registered yet</li>
                            <li>• The competition is still in setup phase</li>
                            <li>• There are no confirmed registrations</li>
                        </ul>
                    <?php else: ?>
                        No competition brackets found yet. This could be because:
                        <ul class="mt-2 text-sm">
                            <li>• No competitions have been created</li>
                            <li>• No competitors have registered</li>
                            <li>• The system is still being set up</li>
                        </ul>
                    <?php endif; ?>
                </p>
                <div class="space-y-3">
                    <a href="competition.php" class="bg-blue-600 text-white px-6 py-3 rounded-lg hover:bg-blue-700 transition-colors font-medium block">
                        <i class="fas fa-arrow-left mr-2"></i>Back to Competitions
                    </a>
                    <a href="view_brackets.php?lang=<?php echo $lang; ?>" class="bg-green-600 text-white px-6 py-3 rounded-lg hover:bg-green-700 transition-colors font-medium block">
                        <i class="fas fa-refresh mr-2"></i>View All Brackets
                    </a>
                </div>
            </div>
        <?php else: ?>
            <!-- Brackets Display -->
            <?php
            // Group brackets by competition
            $competition_groups = [];
            foreach ($filtered_brackets as $bracket) {
                $comp_id = $bracket['competition_id'];
                if (!isset($competition_groups[$comp_id])) {
                    $competition_groups[$comp_id] = [
                        'name' => $bracket['competition_name'],
                        'date' => $bracket['competition_date'],
                        'start_time' => $bracket['competition_start_time'],
                        'location' => $bracket['competition_location'],
                        'brackets' => []
                    ];
                }
                $competition_groups[$comp_id]['brackets'][] = $bracket;
            }
            ?>

            <?php foreach ($competition_groups as $comp_id => $competition): ?>
                <div class="bg-white rounded-xl shadow-lg mb-8 overflow-hidden">
                    <div class="bg-gradient-to-r from-blue-600 to-purple-600 text-white p-6">
                        <h3 class="text-2xl font-bold mb-2">
                            <i class="fas fa-trophy mr-3"></i>
                            <?php echo htmlspecialchars($competition['name']); ?>
                        </h3>
                        <div class="flex flex-wrap items-center text-blue-100 space-x-6">
                            <div class="flex items-center">
                                <i class="fas fa-calendar mr-2"></i>
                                <span><?php echo date('F j, Y', strtotime($competition['date'])); ?></span>
                            </div>
                            <div class="flex items-center">
                                <i class="fas fa-clock mr-2"></i>
                                <span>
                                    <?php 
                                    if (isset($competition['start_time']) && $competition['start_time']) {
                                        $time = new DateTime($competition['start_time']);
                                        echo $time->format('g:i A');
                                    } else {
                                        echo '9:00 AM';
                                    }
                                    ?>
                                </span>
                            </div>
                            <?php if ($competition['location']): ?>
                                <div class="flex items-center">
                                    <i class="fas fa-map-marker-alt mr-2"></i>
                                    <span><?php echo htmlspecialchars($competition['location']); ?></span>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="p-6">
                        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                            <?php foreach ($competition['brackets'] as $bracket): ?>
                                <div class="division-card bg-white border-2 border-gray-200 rounded-xl p-6 hover:border-blue-400 transition-all duration-300" 
                                     data-division-id="<?php echo $comp_id; ?>_<?php echo md5(($bracket['belt_level'] ?? '') . ($bracket['age_division'] ?? '') . ($bracket['weight_class'] ?? '') . ($bracket['gender'] ?? '')); ?>">
                                    <div class="flex items-start justify-between mb-4">
                                        <div class="flex-1">
                                            <h4 class="text-lg font-semibold text-gray-900 mb-2">
                                                <i class="fas fa-medal text-blue-600 mr-2"></i>
                                                <?php echo getBeltLevelDisplay($bracket['belt_level']); ?>
                                            </h4>
                                            <div class="space-y-2 text-sm text-gray-600">
                                                <div class="flex items-center">
                                                    <i class="fas fa-birthday-cake text-gray-400 mr-2 w-4"></i>
                                                    <span><?php echo htmlspecialchars($bracket['age_division']); ?></span>
                                                </div>
                                                <div class="flex items-center">
                                                    <i class="fas fa-venus-mars text-gray-400 mr-2 w-4"></i>
                                                    <span><?php echo ucfirst(htmlspecialchars($bracket['gender'])); ?></span>
                                                </div>
                                                <div class="flex items-center">
                                                    <i class="fas fa-weight text-gray-400 mr-2 w-4"></i>
                                                    <span><?php echo htmlspecialchars($bracket['weight_class']); ?></span>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="text-right">
                                            <div class="bg-blue-100 text-blue-800 text-sm font-medium px-3 py-1 rounded-full mb-2">
                                                <?php 
                                                $total_division_count = $bracket['competitor_count'] ?? 0;
                                                if ($total_division_count > 0) {
                                                    echo $total_division_count . ' in division';
                                                } else {
                                                    echo 'Solo division';
                                                }
                                                ?>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div class="text-center">
                                        <small class="text-gray-500">
                                            <i class="fas fa-hand-pointer mr-1"></i>Click to view competitors
                                        </small>
                                    </div>
                                    
                                    <!-- Hidden competitors section -->
                                    <div class="competitors-section hidden" id="competitors_<?php echo $comp_id; ?>_<?php echo md5(($bracket['belt_level'] ?? '') . ($bracket['age_division'] ?? '') . ($bracket['weight_class'] ?? '') . ($bracket['gender'] ?? ''); ?>">
                                        <h6 class="font-semibold text-gray-900 mb-3">
                                            <i class="fas fa-users mr-2"></i>All Competitors in This Division
                                        </h6>
                                        <?php
                                        // Check if we have detailed competitor information
                                        if (!empty($bracket['competitor_details'])) {
                                            $competitor_details = explode('|', $bracket['competitor_details']);
                                            foreach ($competitor_details as $competitor_detail):
                                                $parts = explode(':', $competitor_detail);
                                                if (count($parts) >= 6) {
                                                    $user_id = $parts[0];
                                                    $profile_picture_url = $parts[1];
                                                    $first_name = $parts[2];
                                                    $last_name = $parts[3];
                                                    $weight = $parts[4];
                                                    $academy_name = $parts[5];
                                                    $full_name = $first_name . ' ' . $last_name;
                                                    $display_text = $full_name . ' (' . $weight . 'kg) - ' . $academy_name;
                                                    
                                                    // Determine profile picture source
                                                    $profile_pic_src = '';
                                                    if ($profile_picture_url && !empty($profile_picture_url)) {
                                                        if (strpos($profile_picture_url, 'http') === 0) {
                                                            $profile_pic_src = $profile_picture_url;
                                                        } else {
                                                            $profile_pic_src = '../' . $profile_picture_url;
                                                        }
                                                    } else {
                                                        $profile_pic_src = 'https://placehold.co/32x32/e2e8f0/333333?text=' . urlencode(substr($first_name, 0, 1));
                                                    }
                                        ?>
                                            <div class="competitor-item flex items-center justify-between">
                                                <div class="flex items-center">
                                                    <img src="<?php echo htmlspecialchars($profile_pic_src); ?>" 
                                                         alt="<?php echo htmlspecialchars($full_name); ?>" 
                                                         class="competitor-profile-pic mr-3"
                                                         onerror="this.src='https://placehold.co/32x32/e2e8f0/333333?text=<?php echo urlencode(substr($first_name, 0, 1)); ?>'">
                                                    <span class="text-gray-800"><?php echo htmlspecialchars($display_text); ?></span>
                                                </div>
                                                <div class="flex items-center">
                                                    <span class="gender-badge <?php echo strtolower($bracket['gender'] ?? 'other'); ?>">
                                                        <?php echo ucfirst(htmlspecialchars($bracket['gender'] ?? 'Unknown')); ?>
                                                    </span>
                                                </div>
                                            </div>
                                        <?php 
                                                }
                                            endforeach; 
                                        } else {
                                            // Fallback to old method if no detailed info
                                            $competitors = explode(', ', $bracket['competitors']);
                                            foreach ($competitors as $competitor):
                                        ?>
                                            <div class="competitor-item">
                                                <i class="fas fa-user mr-2 text-blue-600"></i>
                                                <?php echo htmlspecialchars($competitor); ?>
                                            </div>
                                        <?php endforeach; 
                                        }
                                        ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <script>
        // Add click event listeners to all division cards
        document.addEventListener('DOMContentLoaded', function() {
            const divisionCards = document.querySelectorAll('.division-card');
            
            divisionCards.forEach(function(card) {
                card.addEventListener('click', function(e) {
                    e.preventDefault();
                    e.stopPropagation();
                    
                    const divisionId = this.getAttribute('data-division-id');
                    
                    if (divisionId) {
                        toggleCompetitors(divisionId);
                    }
                });
            });
        });
        
        // Toggle competitors section visibility
        function toggleCompetitors(divisionId) {
            const competitorsSection = document.getElementById('competitors_' + divisionId);
            
            if (competitorsSection) {
                if (competitorsSection.classList.contains('hidden')) {
                    competitorsSection.classList.remove('hidden');
                    
                    // Add visual feedback
                    const card = competitorsSection.closest('.division-card');
                    if (card) {
                        card.classList.add('border-blue-500');
                    }
                } else {
                    competitorsSection.classList.add('hidden');
                    
                    // Remove visual feedback
                    const card = competitorsSection.closest('.division-card');
                    if (card) {
                        card.classList.remove('border-blue-500');
                    }
                }
            }
        }
    </script>
</body>
</html>
