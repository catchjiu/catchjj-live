<?php
/**
 * View Brackets - Public Access
 * 
 * Shows all brackets with competitors grouped by:
 * - Belt level (white belts together, grey belts separate)
 * - Age division
 * - Weight class
 * - Gender
 * 
 * This is a public version that allows anyone to view competition brackets
 */

// Error handling
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('log_errors', 1);

// Database connection
require_once 'db_config.php';

// Test database connection
if (!isset($link) || !$link) {
    error_log("Critical: Database connection not available");
    die("Database connection failed. Please check the configuration.");
}

// Initialize variables
$lang = $_GET['lang'] ?? 'en';

// Get all competitions with brackets from all academies
try {
    $brackets = getAllCompetitionBrackets();
} catch (Exception $e) {
    error_log("Error getting all competition brackets: " . $e->getMessage());
    $brackets = [];
}

// Debug: Check if we have any data
// error_log("Debug: Brackets count: " . count($brackets));

// Get all competitions for the filter dropdown
try {
    $all_competitions = getAllCompetitions();
} catch (Exception $e) {
    error_log("Error getting competitions: " . $e->getMessage());
    $all_competitions = [];
}

// Debug: Check if we have any competitions
// error_log("Debug: Competitions count: " . count($all_competitions));

// Filter by competition if selected
$selected_competition = $_GET['competition_id'] ?? '';
$selected_division = $_GET['division'] ?? '';
$selected_gender = $_GET['gender'] ?? '';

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

// Apply gender filter
if ($selected_gender) {
    $filtered_brackets = array_filter($filtered_brackets, function($bracket) use ($selected_gender) {
        return strtolower($bracket['gender']) === strtolower($selected_gender);
    });
}

/**
 * Get all brackets from all academies (public access)
 */
function getAllCompetitionBrackets() {
    global $link;
    
    try {
        // First, let's try a simpler query to see what tables exist
        // error_log("Debug: Attempting to get competition brackets...");
        
        // Simple query to test basic table access
        $test_stmt = $link->prepare("SHOW TABLES LIKE 'competitions'");
        $test_stmt->execute();
        $test_result = $test_stmt->get_result();
        $tables_exist = $test_result->num_rows > 0;
        // error_log("Debug: Competitions table exists: " . ($tables_exist ? 'Yes' : 'No'));
        
        if (!$tables_exist) {
            // error_log("Debug: Required tables do not exist");
            return [];
        }
        
        // Get all competition entries from all academies, grouped by bracket criteria (including gender)
        // Custom ordering: KID 1-6 (White belt first), then ADULT, then MASTER divisions
        // Weight classes in specific order within each age division
        $stmt = $link->prepare("
            SELECT 
                c.id as competition_id,
                c.name as competition_name,
                c.date as competition_date,
                c.start_time as competition_start_time,
                c.location as competition_location,
                ce.belt_level,
                ce.age_division,
                ce.weight_class,
                ce.gender,
                ce.weight,
                COUNT(ce.id) as competitor_count,
                GROUP_CONCAT(
                    CONCAT(u.first_name, ' ', u.last_name, ' (', ce.weight, 'kg, ', 
                           TIMESTAMPDIFF(YEAR, u.dob, c.date), 'y) - ', a.name) 
                    ORDER BY u.first_name, u.last_name 
                    SEPARATOR ', '
                ) as competitors,
                GROUP_CONCAT(ce.id ORDER BY u.first_name, u.last_name SEPARATOR ',') as entry_ids,
                GROUP_CONCAT(
                    CONCAT(u.id, ':', u.profile_picture_url, ':', u.first_name, ':', u.last_name, ':', ce.weight, ':', 
                           TIMESTAMPDIFF(YEAR, u.dob, c.date), ':', a.name)
                    ORDER BY u.first_name, u.last_name 
                    SEPARATOR '|'
                ) as competitor_details,
                -- Custom ordering: Age Division → Weight Class → Belt Level → Gender
                CASE 
                    WHEN ce.age_division = 'KID 1' THEN 
                        CONCAT('01_', 
                            CASE TRIM(SUBSTRING_INDEX(ce.weight_class, ' (~', 1))
                                WHEN 'ROOSTER' THEN '01'
                                WHEN 'LIGHT FEATHER' THEN '02'
                                WHEN 'FEATHER' THEN '03'
                                WHEN 'LIGHT' THEN '04'
                                WHEN 'MIDDLE' THEN '05'
                                WHEN 'MEDIUM HEAVY' THEN '06'
                                WHEN 'HEAVY' THEN '07'
                                WHEN 'SUPER HEAVY' THEN '08'
                                WHEN 'ULTRA HEAVY' THEN '09'
                                ELSE '10'
                            END,
                            '_', 
                            CASE ce.belt_level 
                                WHEN 'White' THEN '01'
                                WHEN 'Grey' THEN '02'
                                WHEN 'Yellow' THEN '03'
                                WHEN 'Orange' THEN '04'
                                WHEN 'Green' THEN '05'
                                WHEN 'Blue' THEN '06'
                                WHEN 'Purple' THEN '07'
                                WHEN 'Brown' THEN '08'
                                WHEN 'Black' THEN '09'
                                ELSE '10'
                            END,
                            '_', ce.gender)
                    WHEN ce.age_division = 'KID 2' THEN 
                        CONCAT('02_', 
                            CASE TRIM(SUBSTRING_INDEX(ce.weight_class, ' (~', 1))
                                WHEN 'ROOSTER' THEN '01'
                                WHEN 'LIGHT FEATHER' THEN '02'
                                WHEN 'FEATHER' THEN '03'
                                WHEN 'LIGHT' THEN '04'
                                WHEN 'MIDDLE' THEN '05'
                                WHEN 'MEDIUM HEAVY' THEN '06'
                                WHEN 'HEAVY' THEN '07'
                                WHEN 'SUPER HEAVY' THEN '08'
                                WHEN 'ULTRA HEAVY' THEN '09'
                                ELSE '10'
                            END,
                            '_', 
                            CASE ce.belt_level 
                                WHEN 'White' THEN '01'
                                WHEN 'Grey' THEN '02'
                                WHEN 'Yellow' THEN '03'
                                WHEN 'Orange' THEN '04'
                                WHEN 'Green' THEN '05'
                                WHEN 'Blue' THEN '06'
                                WHEN 'Purple' THEN '07'
                                WHEN 'Brown' THEN '08'
                                WHEN 'Black' THEN '09'
                                ELSE '10'
                            END,
                            '_', ce.gender)
                    WHEN ce.age_division = 'KID 3' THEN 
                        CONCAT('03_', 
                            CASE TRIM(SUBSTRING_INDEX(ce.weight_class, ' (~', 1))
                                WHEN 'ROOSTER' THEN '01'
                                WHEN 'LIGHT FEATHER' THEN '02'
                                WHEN 'FEATHER' THEN '03'
                                WHEN 'LIGHT' THEN '04'
                                WHEN 'MIDDLE' THEN '05'
                                WHEN 'MEDIUM HEAVY' THEN '06'
                                WHEN 'HEAVY' THEN '07'
                                WHEN 'SUPER HEAVY' THEN '08'
                                WHEN 'ULTRA HEAVY' THEN '09'
                                ELSE '10'
                            END,
                            '_', 
                            CASE ce.belt_level 
                                WHEN 'White' THEN '01'
                                WHEN 'Grey' THEN '02'
                                WHEN 'Yellow' THEN '03'
                                WHEN 'Orange' THEN '04'
                                WHEN 'Green' THEN '05'
                                WHEN 'Blue' THEN '06'
                                WHEN 'Purple' THEN '07'
                                WHEN 'Brown' THEN '08'
                                WHEN 'Black' THEN '09'
                                ELSE '10'
                            END,
                            '_', ce.gender)
                    WHEN ce.age_division = 'KID 4' THEN 
                        CONCAT('04_', 
                            CASE TRIM(SUBSTRING_INDEX(ce.weight_class, ' (~', 1))
                                WHEN 'ROOSTER' THEN '01'
                                WHEN 'LIGHT FEATHER' THEN '02'
                                WHEN 'FEATHER' THEN '03'
                                WHEN 'LIGHT' THEN '04'
                                WHEN 'MIDDLE' THEN '05'
                                WHEN 'MEDIUM HEAVY' THEN '06'
                                WHEN 'HEAVY' THEN '07'
                                WHEN 'SUPER HEAVY' THEN '08'
                                WHEN 'ULTRA HEAVY' THEN '09'
                                ELSE '10'
                            END,
                            '_', 
                            CASE ce.belt_level 
                                WHEN 'White' THEN '01'
                                WHEN 'Grey' THEN '02'
                                WHEN 'Yellow' THEN '03'
                                WHEN 'Orange' THEN '04'
                                WHEN 'Green' THEN '05'
                                WHEN 'Blue' THEN '06'
                                WHEN 'Purple' THEN '07'
                                WHEN 'Brown' THEN '08'
                                WHEN 'Black' THEN '09'
                                ELSE '10'
                            END,
                            '_', ce.gender)
                    WHEN ce.age_division = 'KID 5' THEN 
                        CONCAT('05_', 
                            CASE TRIM(SUBSTRING_INDEX(ce.weight_class, ' (~', 1))
                                WHEN 'ROOSTER' THEN '01'
                                WHEN 'LIGHT FEATHER' THEN '02'
                                WHEN 'FEATHER' THEN '03'
                                WHEN 'LIGHT' THEN '04'
                                WHEN 'MIDDLE' THEN '05'
                                WHEN 'MEDIUM HEAVY' THEN '06'
                                WHEN 'HEAVY' THEN '07'
                                WHEN 'SUPER HEAVY' THEN '08'
                                WHEN 'ULTRA HEAVY' THEN '09'
                                ELSE '10'
                            END,
                            '_', 
                            CASE ce.belt_level 
                                WHEN 'White' THEN '01'
                                WHEN 'Grey' THEN '02'
                                WHEN 'Yellow' THEN '03'
                                WHEN 'Orange' THEN '04'
                                WHEN 'Green' THEN '05'
                                WHEN 'Blue' THEN '06'
                                WHEN 'Purple' THEN '07'
                                WHEN 'Brown' THEN '08'
                                WHEN 'Black' THEN '09'
                                ELSE '10'
                            END,
                            '_', ce.gender)
                    WHEN ce.age_division = 'KID 6' THEN 
                        CONCAT('06_', 
                            CASE TRIM(SUBSTRING_INDEX(ce.weight_class, ' (~', 1))
                                WHEN 'ROOSTER' THEN '01'
                                WHEN 'LIGHT FEATHER' THEN '02'
                                WHEN 'FEATHER' THEN '03'
                                WHEN 'LIGHT' THEN '04'
                                WHEN 'MIDDLE' THEN '05'
                                WHEN 'MEDIUM HEAVY' THEN '06'
                                WHEN 'HEAVY' THEN '07'
                                WHEN 'SUPER HEAVY' THEN '08'
                                WHEN 'ULTRA HEAVY' THEN '09'
                                ELSE '10'
                            END,
                            '_', 
                            CASE ce.belt_level 
                                WHEN 'White' THEN '01'
                                WHEN 'Grey' THEN '02'
                                WHEN 'Yellow' THEN '03'
                                WHEN 'Orange' THEN '04'
                                WHEN 'Green' THEN '05'
                                WHEN 'Blue' THEN '06'
                                WHEN 'Purple' THEN '07'
                                WHEN 'Brown' THEN '08'
                                WHEN 'Black' THEN '09'
                                ELSE '10'
                            END,
                            '_', ce.gender)
                    WHEN ce.age_division = 'ADULT 18' THEN 
                        CONCAT('07_', 
                            CASE TRIM(SUBSTRING_INDEX(ce.weight_class, ' (~', 1))
                                WHEN 'ROOSTER' THEN '01'
                                WHEN 'LIGHT FEATHER' THEN '02'
                                WHEN 'FEATHER' THEN '03'
                                WHEN 'LIGHT' THEN '04'
                                WHEN 'MIDDLE' THEN '05'
                                WHEN 'MEDIUM HEAVY' THEN '06'
                                WHEN 'HEAVY' THEN '07'
                                WHEN 'SUPER HEAVY' THEN '08'
                                WHEN 'ULTRA HEAVY' THEN '09'
                                ELSE '10'
                            END,
                            '_', 
                            CASE ce.belt_level 
                                WHEN 'White' THEN '01'
                                WHEN 'Grey' THEN '02'
                                WHEN 'Yellow' THEN '03'
                                WHEN 'Orange' THEN '04'
                                WHEN 'Green' THEN '05'
                                WHEN 'Blue' THEN '06'
                                WHEN 'Purple' THEN '07'
                                WHEN 'Brown' THEN '08'
                                WHEN 'Black' THEN '09'
                                ELSE '10'
                            END,
                            '_', ce.gender)
                    WHEN ce.age_division LIKE 'MASTER 30%' THEN 
                        CONCAT('08_', 
                            CASE TRIM(SUBSTRING_INDEX(ce.weight_class, ' (~', 1))
                                WHEN 'ROOSTER' THEN '01'
                                WHEN 'LIGHT FEATHER' THEN '02'
                                WHEN 'FEATHER' THEN '03'
                                WHEN 'LIGHT' THEN '04'
                                WHEN 'MIDDLE' THEN '05'
                                WHEN 'MEDIUM HEAVY' THEN '06'
                                WHEN 'HEAVY' THEN '07'
                                WHEN 'SUPER HEAVY' THEN '08'
                                WHEN 'ULTRA HEAVY' THEN '09'
                                ELSE '10'
                            END,
                            '_', 
                            CASE ce.belt_level 
                                WHEN 'White' THEN '01'
                                WHEN 'Grey' THEN '02'
                                WHEN 'Yellow' THEN '03'
                                WHEN 'Orange' THEN '04'
                                WHEN 'Green' THEN '05'
                                WHEN 'Blue' THEN '06'
                                WHEN 'Purple' THEN '07'
                                WHEN 'Brown' THEN '08'
                                WHEN 'Black' THEN '09'
                                ELSE '10'
                            END,
                            '_', ce.gender)
                    WHEN ce.age_division LIKE 'MASTER 36%' THEN 
                        CONCAT('09_', 
                            CASE TRIM(SUBSTRING_INDEX(ce.weight_class, ' (~', 1))
                                WHEN 'ROOSTER' THEN '01'
                                WHEN 'LIGHT FEATHER' THEN '02'
                                WHEN 'FEATHER' THEN '03'
                                WHEN 'LIGHT' THEN '04'
                                WHEN 'MIDDLE' THEN '05'
                                WHEN 'MEDIUM HEAVY' THEN '06'
                                WHEN 'HEAVY' THEN '07'
                                WHEN 'SUPER HEAVY' THEN '08'
                                WHEN 'ULTRA HEAVY' THEN '09'
                                ELSE '10'
                            END,
                            '_', 
                            CASE ce.belt_level 
                                WHEN 'White' THEN '01'
                                WHEN 'Grey' THEN '02'
                                WHEN 'Yellow' THEN '03'
                                WHEN 'Orange' THEN '04'
                                WHEN 'Green' THEN '05'
                                WHEN 'Blue' THEN '06'
                                WHEN 'Purple' THEN '07'
                                WHEN 'Brown' THEN '08'
                                WHEN 'Black' THEN '09'
                                ELSE '10'
                            END,
                            '_', ce.gender)
                    WHEN ce.age_division LIKE 'MASTER 41%' THEN 
                        CONCAT('10_', 
                            CASE TRIM(SUBSTRING_INDEX(ce.weight_class, ' (~', 1))
                                WHEN 'ROOSTER' THEN '01'
                                WHEN 'LIGHT FEATHER' THEN '02'
                                WHEN 'FEATHER' THEN '03'
                                WHEN 'LIGHT' THEN '04'
                                WHEN 'MIDDLE' THEN '05'
                                WHEN 'MEDIUM HEAVY' THEN '06'
                                WHEN 'HEAVY' THEN '07'
                                WHEN 'SUPER HEAVY' THEN '08'
                                WHEN 'ULTRA HEAVY' THEN '09'
                                ELSE '10'
                            END,
                            '_', 
                            CASE ce.belt_level 
                                WHEN 'White' THEN '01'
                                WHEN 'Grey' THEN '02'
                                WHEN 'Yellow' THEN '03'
                                WHEN 'Orange' THEN '04'
                                WHEN 'Green' THEN '05'
                                WHEN 'Blue' THEN '06'
                                WHEN 'Purple' THEN '07'
                                WHEN 'Brown' THEN '08'
                                WHEN 'Black' THEN '09'
                                ELSE '10'
                            END,
                            '_', ce.gender)
                    ELSE 
                        CONCAT('99_', ce.age_division, '_', ce.weight_class, '_', ce.belt_level, '_', ce.gender)
                END as custom_order
            FROM competitions c
            INNER JOIN competition_entries ce ON c.id = ce.competition_id
            INNER JOIN users u ON ce.user_id = u.id
            INNER JOIN academies a ON ce.academy_id = a.id
            WHERE ce.registration_status = 'confirmed'
            GROUP BY c.id, ce.belt_level, ce.age_division, ce.weight_class, ce.gender
            ORDER BY c.date ASC, custom_order ASC
        ");
        
        if (!$stmt) {
            // error_log("Debug: Failed to prepare statement: " . $link->error);
            return [];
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
        
        // error_log("Debug: Successfully retrieved " . count($brackets) . " brackets");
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
    
    try {
        // error_log("Debug: Attempting to get competitions...");
        
        $stmt = $link->prepare("
            SELECT id, name, date, start_time, location, description, registration_deadline, max_participants, status
            FROM competitions
            ORDER BY date DESC
        ");
        
        if (!$stmt) {
            // error_log("Debug: Failed to prepare competitions statement: " . $link->error);
            return [];
        }
        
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
        
        // error_log("Debug: Successfully retrieved " . count($competitions) . " competitions");
        return $competitions;
        
    } catch (Exception $e) {
        error_log("Get all competitions error: " . $e->getMessage());
        return [];
    }
}

/**
 * Get belt level display name with color coding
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

/**
 * Get belt level CSS class for styling
 */
function getBeltLevelClass($belt_level) {
    $belt_classes = [
        'white' => 'belt-white',
        'grey' => 'belt-grey',
        'yellow' => 'belt-yellow',
        'orange' => 'belt-orange',
        'green' => 'belt-green',
        'blue' => 'belt-blue',
        'purple' => 'belt-purple',
        'brown' => 'belt-brown',
        'black' => 'belt-black'
    ];
    
    return $belt_classes[strtolower($belt_level)] ?? 'belt-default';
}

// Simple translation function for public use
function getTranslation($key, $lang) {
    $translations = [
        'en' => [
            'filter_by_competition' => 'Filter by Competition',
            'all_competitions' => 'All Competitions',
            'filter_by_division' => 'Filter by Division',
            'all_divisions' => 'All Divisions',
            'adult_divisions' => 'Adult Divisions',
            'kids_divisions' => 'Kids Divisions',
            'total_brackets' => 'Total Brackets',
            'adult_brackets' => 'Adult Brackets',
            'kids_brackets' => 'Kids Brackets',
            'total_competitors' => 'Total Competitors',
            'no_brackets_found' => 'No Brackets Found',
            'no_competition_brackets_found' => 'No competition brackets found yet',
            'back' => 'Back to',
            'dashboard' => 'Dashboard',
            'brackets' => 'Competition Brackets',
            'viewing_all_competition_brackets' => 'Viewing all competition brackets across all academies',
            'settings' => 'Settings',
            'close' => 'Close'
        ],
        'zh' => [
            'filter_by_competition' => '按比赛筛选',
            'all_competitions' => '所有比赛',
            'filter_by_division' => '按组别筛选',
            'all_divisions' => '所有组别',
            'adult_divisions' => '成人组别',
            'kids_divisions' => '儿童组别',
            'total_brackets' => '总组别',
            'adult_brackets' => '成人组别',
            'kids_brackets' => '儿童组别',
            'total_competitors' => '总参赛者',
            'no_brackets_found' => '未找到组别',
            'no_competition_brackets_found' => '尚未找到比赛组别',
            'back' => '返回',
            'dashboard' => '主页',
            'brackets' => '比赛组别',
            'viewing_all_competition_brackets' => '查看所有学院的所有比赛组别',
            'settings' => '设置',
            'close' => '关闭'
        ]
    ];
    
    return $translations[$lang][$key] ?? $key;
}
?>
<!DOCTYPE html>
<html lang="<?php echo $lang; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo getTranslation('brackets', $lang); ?> - Public Competition Brackets</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;900&family=Noto+Sans+TC:wght@400;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/css/cjj-auth.css">
    <link rel="stylesheet" href="/css/cjj-public.css">
    <style>
        .dashboard-header {
            padding: 2rem 0;
        }
        .division-card {
            border: none;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
            transition: transform 0.3s ease, border-color 0.3s ease;
            margin-bottom: 1rem;
            cursor: pointer;
            position: relative;
            overflow: hidden;
            user-select: none;
        }
        .division-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.15);
            border: 2px solid #007bff;
        }
        .division-card:active {
            transform: translateY(-1px);
        }
        .division-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: linear-gradient(45deg, transparent, rgba(0, 123, 255, 0.05));
            opacity: 0;
            transition: opacity 0.3s ease;
            pointer-events: none;
        }
        .division-card:hover::before {
            opacity: 1;
        }
        .division-badge {
            font-size: 0.8rem;
            padding: 0.4rem 0.6rem;
            border-radius: 12px;
        }
        .division-info {
            font-size: 0.75rem;
            line-height: 1.2;
        }
        .competitor-count {
            font-weight: 600;
            color: #e8c97e;
        }
        .competitors-section {
            border-top: 1px solid rgba(255,255,255,0.08);
            background-color: rgba(255,255,255,0.04);
            padding: 1rem;
            margin-top: 1rem;
            border-radius: 0 0 15px 15px;
        }
        .competitor-item {
            background: rgba(255,255,255,0.04);
            border-radius: 8px;
            padding: 0.5rem;
            margin: 0.25rem 0;
            border-left: 4px solid #7c3aed;
        }
        .competitor-profile-pic {
            width: 32px;
            height: 32px;
            border-radius: 50%;
            object-fit: cover;
            border: 2px solid #e9ecef;
            flex-shrink: 0;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }
        .competitor-profile-pic:hover {
            transform: scale(1.1);
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.15);
        }
        .competition-filter {
            background: rgba(18, 18, 22, 0.95);
            border-radius: 15px;
            box-shadow: 0 3px 10px rgba(0, 0, 0, 0.35);
            padding: 1.5rem;
            margin-bottom: 2rem;
        }
        
        .division-filter .btn-group .btn {
            border-radius: 25px;
            padding: 0.5rem 1.5rem;
            font-weight: 500;
            transition: all 0.3s ease;
        }
        
        .division-filter .btn-group .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0, 123, 255, 0.3);
        }
        
        .division-filter .btn-group .btn.active {
            background-color: #7c3aed;
            border-color: #7c3aed;
            color: white;
            box-shadow: 0 4px 12px rgba(124, 58, 237, 0.4);
        }
        .stats-card {
            background: rgba(18, 18, 22, 0.95);
            border-radius: 15px;
            box-shadow: 0 3px 10px rgba(0, 0, 0, 0.35);
            padding: 1.5rem;
            margin-bottom: 1.5rem;
            text-align: center;
        }
        .stats-number {
            font-size: 2rem;
            font-weight: bold;
            color: #e8c97e;
        }
        .navbar-brand {
            font-weight: bold;
        }
        .btn-action {
            border-radius: 25px;
            padding: 0.5rem 1.5rem;
        }
        
        .gender-badge {
            font-size: 0.75rem;
            padding: 0.25rem 0.5rem;
            border-radius: 12px;
        }
        
        .gender-badge.male {
            background-color: #007bff !important;
            color: white !important;
        }
        
        .gender-badge.female {
            background-color: #e83e8c !important;
            color: white !important;
        }
        
        .gender-badge.other {
            background-color: #6c757d !important;
            color: white !important;
        }
        
        .competitor-item {
            transition: all 0.2s ease;
        }
        
        .competitor-item:hover {
            background-color: #e9ecef !important;
            transform: translateX(2px);
        }
        
        /* Copyable name styling */
        .copyable-name {
            cursor: pointer;
            padding: 2px 4px;
            border-radius: 4px;
            transition: all 0.2s ease;
            position: relative;
        }
        
        .copyable-name:hover {
            background-color: #e3f2fd;
            border: 1px solid #2196f3;
            transform: scale(1.02);
        }
        
        .copyable-name:active {
            background-color: #bbdefb;
            transform: scale(0.98);
        }
        
        .copyable-name::after {
            content: '📋';
            position: absolute;
            right: -20px;
            top: 50%;
            transform: translateY(-50%);
            opacity: 0;
            transition: opacity 0.2s ease;
            font-size: 12px;
        }
        
        .copyable-name:hover::after {
            opacity: 1;
        }
        
        /* Copy feedback toast */
        .copy-toast {
            position: fixed;
            top: 20px;
            right: 20px;
            background-color: #4caf50;
            color: white;
            padding: 12px 20px;
            border-radius: 8px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
            z-index: 9999;
            opacity: 0;
            transform: translateX(100px);
            transition: all 0.3s ease;
        }
        
        .copy-toast.show {
            opacity: 1;
            transform: translateX(0);
        }


    </style>
</head>
<body class="cjj-public">
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
        <div class="container">
            <a class="navbar-brand" href="index.html">
                <i class="fas fa-trophy me-2"></i>Competition Brackets
            </a>
            <div class="navbar-nav ms-auto">
                <!-- Language Toggle -->
                <div class="navbar-text me-3">
                    <div class="btn-group btn-group-sm" role="group">
                        <a href="?lang=en<?php echo $selected_competition ? '&competition_id=' . $selected_competition : ''; ?><?php echo $selected_division ? '&division=' . $selected_division : ''; ?>" class="btn btn-outline-light <?php echo $lang === 'en' ? 'active' : ''; ?>">EN</a>
                        <a href="?lang=zh<?php echo $selected_competition ? '&competition_id=' . $selected_competition : ''; ?><?php echo $selected_division ? '&division=' . $selected_division : ''; ?>"><?php echo $lang === 'zh' ? 'active' : ''; ?>">中</a>
                    </div>
                </div>

            </div>
        </div>
    </nav>

    <!-- Dashboard Header -->
    <div class="dashboard-header">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-md-8">
                    <h1 class="display-4 mb-2"><?php echo getTranslation('brackets', $lang); ?></h1>
                    <p class="lead mb-0">
                        <?php echo getTranslation('viewing_all_competition_brackets', $lang); ?>
                    </p>
                </div>
                <div class="col-md-4 text-end">
                    <a href="index.html" class="btn btn-light btn-lg btn-action">
                        <i class="fas fa-home me-2"></i><?php echo getTranslation('back', $lang); ?>
                    </a>
                </div>
            </div>
        </div>
    </div>

    <div class="container mt-4">
        <!-- Competition Filter -->
        <div class="competition-filter">
            <div class="row align-items-center">
                <div class="col-md-6">
                    <h5 class="mb-0">
                        <i class="fas fa-filter me-2"></i><?php echo getTranslation('filter_by_competition', $lang); ?>
                    </h5>
                </div>
                <div class="col-md-6">
                    <form method="GET" class="d-flex">
                        <input type="hidden" name="lang" value="<?php echo $lang; ?>">
                        <?php if ($selected_division): ?>
                        <input type="hidden" name="division" value="<?php echo $selected_division; ?>">
                        <?php endif; ?>
                        <?php if ($selected_gender): ?>
                        <input type="hidden" name="gender" value="<?php echo $selected_gender; ?>">
                        <?php endif; ?>
                        <select name="competition_id" class="form-select me-2" onchange="this.form.submit()">
                            <option value=""><?php echo getTranslation('all_competitions', $lang); ?></option>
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
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-search"></i>
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <!-- Division Filter -->
        <div class="competition-filter division-filter mt-3">
            <div class="row align-items-center">
                <div class="col-md-6">
                    <h5 class="mb-0">
                        <i class="fas fa-users me-2"></i><?php echo getTranslation('filter_by_division', $lang) ?? 'Filter by Division'; ?>
                    </h5>
                </div>
                <div class="col-md-6">
                    <div class="btn-group w-100" role="group">
                        <a href="?lang=<?php echo $lang; ?><?php echo $selected_competition ? '&competition_id=' . $selected_competition : ''; ?><?php echo $selected_gender ? '&gender=' . $selected_gender : ''; ?>" 
                           class="btn btn-outline-primary <?php echo $selected_division === '' ? 'active' : ''; ?>">
                            <i class="fas fa-globe me-1"></i><?php echo getTranslation('all_divisions', $lang) ?? 'All Divisions'; ?>
                        </a>
                        <a href="?lang=<?php echo $lang; ?>&division=adult<?php echo $selected_competition ? '&competition_id=' . $selected_competition : ''; ?><?php echo $selected_gender ? '&gender=' . $selected_gender : ''; ?>" 
                           class="btn btn-outline-primary <?php echo $selected_division === 'adult' ? 'active' : ''; ?>">
                            <i class="fas fa-user me-1"></i><?php echo getTranslation('adult_divisions', $lang) ?? 'Adult Divisions'; ?>
                        </a>
                        <a href="?lang=<?php echo $lang; ?>&division=kids<?php echo $selected_competition ? '&competition_id=' . $selected_competition : ''; ?><?php echo $selected_gender ? '&gender=' . $selected_gender : ''; ?>" 
                           class="btn btn-outline-primary <?php echo $selected_division === 'kids' ? 'active' : ''; ?>">
                            <i class="fas fa-child me-1"></i><?php echo getTranslation('kids_divisions', $lang) ?? 'Kids Divisions'; ?>
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <!-- Gender Filter -->
        <div class="competition-filter division-filter mt-3">
            <div class="row align-items-center">
                <div class="col-md-6">
                    <h5 class="mb-0">
                        <i class="fas fa-venus-mars me-2"></i>Filter by Gender
                    </h5>
                </div>
                <div class="col-md-6">
                    <div class="btn-group w-100" role="group">
                        <a href="?lang=<?php echo $lang; ?><?php echo $selected_competition ? '&competition_id=' . $selected_competition : ''; ?><?php echo $selected_division ? '&division=' . $selected_division : ''; ?>" 
                           class="btn btn-outline-success <?php echo $selected_gender === '' ? 'active' : ''; ?>">
                            <i class="fas fa-globe me-1"></i>All Genders
                        </a>
                        <a href="?lang=<?php echo $lang; ?>&gender=male<?php echo $selected_competition ? '&competition_id=' . $selected_competition : ''; ?><?php echo $selected_division ? '&division=' . $selected_division : ''; ?>" 
                           class="btn btn-outline-success <?php echo $selected_gender === 'male' ? 'active' : ''; ?>">
                            <i class="fas fa-mars me-1"></i>Male Only
                        </a>
                        <a href="?lang=<?php echo $lang; ?>&gender=female<?php echo $selected_competition ? '&competition_id=' . $selected_competition : ''; ?><?php echo $selected_division ? '&division=' . $selected_division : ''; ?>" 
                           class="btn btn-outline-success <?php echo $selected_gender === 'female' ? 'active' : ''; ?>">
                            <i class="fas fa-venus me-1"></i>Female Only
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <!-- Filter Summary -->
        <?php if ($selected_competition || $selected_division || $selected_gender): ?>
        <div class="alert alert-info">
            <i class="fas fa-info-circle me-2"></i>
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
            if ($selected_gender) {
                $filters[] = 'Gender: ' . ucfirst($selected_gender);
            }
            echo implode(' | ', $filters);
            ?>
            <a href="?lang=<?php echo $lang; ?>" class="btn btn-sm btn-outline-info float-end">
                <i class="fas fa-times me-1"></i>Clear All Filters
            </a>
        </div>
        <?php endif; ?>

        <!-- Statistics Row -->
        <div class="row mb-4">
            <div class="col-md-2">
                <div class="stats-card">
                    <div class="stats-number"><?php echo count($filtered_brackets); ?></div>
                    <div class="text-muted"><?php echo getTranslation('total_brackets', $lang); ?></div>
                </div>
            </div>
            <div class="col-md-2">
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
                    <div class="text-muted"><?php echo getTranslation('adult_brackets', $lang) ?? 'Adult Brackets'; ?></div>
                </div>
            </div>
            <div class="col-md-2">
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
                    <div class="text-muted"><?php echo getTranslation('kids_brackets', $lang) ?? 'Kids Brackets'; ?></div>
                </div>
            </div>
            <div class="col-md-2">
                <div class="stats-card">
                    <div class="stats-number">
                        <?php echo count(array_filter($filtered_brackets, function($b) { return strtolower($b['gender']) === 'male'; })); ?>
                    </div>
                    <div class="text-muted">Male Brackets</div>
                </div>
            </div>
            <div class="col-md-2">
                <div class="stats-card">
                    <div class="stats-number">
                        <?php echo count(array_filter($filtered_brackets, function($b) { return strtolower($b['gender']) === 'female'; })); ?>
                    </div>
                    <div class="text-muted">Female Brackets</div>
                </div>
            </div>
            <div class="col-md-2">
                <div class="stats-card">
                    <div class="stats-number">
                        <?php echo array_sum(array_column($filtered_brackets, 'competitor_count')); ?>
                    </div>
                    <div class="text-muted"><?php echo getTranslation('total_competitors', $lang); ?></div>
                </div>
            </div>
        </div>

        <?php if (empty($filtered_brackets)): ?>
            <!-- No Brackets Message -->
            <div class="text-center py-5">
                <i class="fas fa-sitemap fa-4x text-muted mb-3"></i>
                <h3 class="text-muted"><?php echo getTranslation('no_brackets_found', $lang); ?></h3>
                <p class="text-muted">
                    <?php if ($selected_competition): ?>
                        <?php echo getTranslation('no_brackets_found', $lang); ?>
                    <?php else: ?>
                        <?php echo getTranslation('no_competition_brackets_found', $lang); ?>
                    <?php endif; ?>
                </p>
                <a href="coach_dashboard.php?lang=<?php echo $lang; ?>" class="btn btn-primary btn-action">
                    <i class="fas fa-arrow-left me-2"></i><?php echo getTranslation('back', $lang); ?> <?php echo getTranslation('dashboard', $lang); ?>
                </a>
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
                <div class="card mb-4">
                    <div class="card-header bg-primary text-white">
                        <h4 class="mb-0">
                            <i class="fas fa-trophy me-2"></i>
                            <?php echo htmlspecialchars($competition['name']); ?>
                            <small class="d-block mt-1">
                                <i class="fas fa-calendar me-1"></i>
                                <?php echo date('F j, Y', strtotime($competition['date'])); ?>
                                <span class="ms-3">
                                    <i class="fas fa-clock me-1"></i>
                                    <?php 
                                    if (isset($competition['start_time']) && $competition['start_time']) {
                                        $time = new DateTime($competition['start_time']);
                                        echo $time->format('g:i A');
                                    } else {
                                        echo '9:00 AM';
                                    }
                                    ?>
                                </span>
                                <?php if ($competition['location']): ?>
                                    <span class="ms-3">
                                        <i class="fas fa-map-marker-alt me-1"></i>
                                        <?php echo htmlspecialchars($competition['location']); ?>
                                    </span>
                                <?php endif; ?>
                            </small>
                        </h4>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <?php foreach ($competition['brackets'] as $bracket): ?>
                                <div class="col-md-6 col-lg-4">
                                    <div class="division-card card" data-division-id="<?php echo $comp_id; ?>_<?php echo md5(($bracket['belt_level'] ?? '') . ($bracket['age_division'] ?? '') . ($bracket['weight_class'] ?? '') . ($bracket['gender'] ?? '')); ?>">
                                        <div class="card-body">
                                            <div class="d-flex align-items-center mb-3">
                                                <div class="flex-grow-1">
                                                    <h6 class="mb-1">
                                                        <i class="fas fa-medal me-2"></i>
                                                        <?php echo getBeltLevelDisplay($bracket['belt_level']); ?>
                                                    </h6>
                                                    <small class="text-muted">
                                                        <i class="fas fa-birthday-cake me-1"></i>
                                                        <?php echo htmlspecialchars($bracket['age_division']); ?>
                                                        <span class="ms-2">
                                                            <i class="fas fa-venus-mars me-1"></i>
                                                            <?php echo ucfirst(htmlspecialchars($bracket['gender'])); ?>
                                                        </span>
                                                    </small>
                                                </div>
                                                <div class="text-end">
                                                    <div class="badge bg-info division-badge mb-1">
                                                        <?php 
                                                        $total_division_count = $bracket['competitor_count'] ?? 0;
                                                        if ($total_division_count > 0) {
                                                            echo $total_division_count . ' in division';
                                                        } else {
                                                            echo 'Solo division';
                                                        }
                                                        ?>
                                                    </div>
                                                    <div class="small text-muted division-info">
                                                        <?php echo htmlspecialchars($bracket['weight_class']); ?>
                                                    </div>
                                                </div>
                                            </div>
                                            
                                            <div class="row mb-3">
                                                <div class="col-6">
                                                    <small class="text-muted">Belt Level</small>
                                                    <div class="fw-bold"><?php echo htmlspecialchars($bracket['belt_level']); ?></div>
                                                </div>
                                                <div class="col-6">
                                                    <small class="text-muted">Age Division</small>
                                                    <div class="fw-bold"><?php echo htmlspecialchars($bracket['age_division']); ?></div>
                                                </div>
                                            </div>
                                            
                                            <div class="row mb-3">
                                                <div class="col-4">
                                                    <small class="text-muted">Weight Class</small>
                                                    <div class="fw-bold"><?php echo htmlspecialchars($bracket['weight_class']); ?></div>
                                                </div>
                                                <div class="col-4">
                                                    <small class="text-muted">Gender</small>
                                                    <div class="fw-bold">
                                                        <span class="badge gender-badge <?php echo strtolower($bracket['gender'] ?? 'other'); ?>">
                                                            <?php echo ucfirst(htmlspecialchars($bracket['gender'] ?? 'Unknown')); ?>
                                                        </span>
                                                    </div>
                                                </div>
                                                <div class="col-4">
                                                    <small class="text-muted">Total Competitors</small>
                                                    <div class="fw-bold competitor-count">
                                                        <?php echo $bracket['competitor_count']; ?> competitor<?php echo $bracket['competitor_count'] != 1 ? 's' : ''; ?>
                                                    </div>
                                                </div>
                                            </div>
                                            
                                            <div class="text-center">
                                                <small class="text-muted mb-2 d-block">
                                                    <i class="fas fa-hand-pointer me-1"></i>Click to view competitors
                                                </small>
                                                <a href="view_individual_bracket_public.php?competition_id=<?php echo $comp_id; ?>&division_key=<?php echo urlencode($bracket['belt_level'] . '_' . $bracket['weight_class'] . '_' . $bracket['age_division'] . '_' . $bracket['gender']); ?>" 
                                                   class="btn btn-sm btn-outline-primary">
                                                    <i class="fas fa-sitemap me-1"></i>View Bracket
                                                </a>
                                            </div>
                                        </div>
                                        
                                        <!-- Hidden competitors section -->
                                        <div class="competitors-section" id="competitors_<?php echo $comp_id; ?>_<?php echo md5(($bracket['belt_level'] ?? '') . ($bracket['age_division'] ?? '') . ($bracket['weight_class'] ?? '') . ($bracket['gender'] ?? '')); ?>" style="display: none;" data-competitors-id="<?php echo $comp_id; ?>_<?php echo md5(($bracket['belt_level'] ?? '') . ($bracket['age_division'] ?? '') . ($bracket['weight_class'] ?? '') . ($bracket['gender'] ?? '')); ?>">
                                            <div class="card-footer bg-light">
                                                <h6 class="mb-2">
                                                    <i class="fas fa-users me-2"></i>All Competitors in This Division
                                                </h6>
                                                <?php
                                                // Check if we have detailed competitor information
                                                if (!empty($bracket['competitor_details'])) {
                                                    $competitor_details = explode('|', $bracket['competitor_details']);
                                                    foreach ($competitor_details as $competitor_detail):
                                                        $parts = explode(':', $competitor_detail);
                                                        if (count($parts) >= 7) {
                                                            $user_id = $parts[0];
                                                            $profile_picture_url = $parts[1];
                                                            $first_name = $parts[2];
                                                            $last_name = $parts[3];
                                                            $weight = $parts[4];
                                                            $age = $parts[5];
                                                            $academy_name = $parts[6];
                                                            $full_name = $first_name . ' ' . $last_name;
                                                            $display_text = $full_name . ' (' . $weight . 'kg, ' . $age . 'y) - ' . $academy_name;
                                                            
                                                            // Determine profile picture source
                                                            $profile_pic_src = '';
                                                            if ($profile_picture_url && !empty($profile_picture_url)) {
                                                                // Check if it's already a full path or relative path
                                                                if (strpos($profile_picture_url, 'http') === 0) {
                                                                    $profile_pic_src = $profile_picture_url;
                                                                } else {
                                                                    // For paths like "uploads/profile_pictures/profile_689c4e7404b369.25929429.jpg"
                                                                    // We need to go up one directory from comp_coach/ to reach the root, then access uploads/
                                                                    $profile_pic_src = '../' . $profile_picture_url;
                                                                }
                                                            } else {
                                                                // Use placeholder if no profile picture
                                                                $profile_pic_src = 'https://placehold.co/32x32/e2e8f0/333333?text=' . urlencode(substr($first_name, 0, 1));
                                                            }
                                                    ?>
                                                        <div class="competitor-item d-flex align-items-center justify-content-between">
                                                            <div class="d-flex align-items-center">
                                                                <img src="<?php echo htmlspecialchars($profile_pic_src); ?>" 
                                                                     alt="<?php echo htmlspecialchars($full_name); ?>" 
                                                                     class="competitor-profile-pic me-2"
                                                                     onerror="this.src='https://placehold.co/32x32/e2e8f0/333333?text=<?php echo urlencode(substr($first_name, 0, 1)); ?>'">
                                                                <span class="copyable-name" 
                                                                      data-name="<?php echo htmlspecialchars($full_name); ?>"
                                                                      onclick="copyToClipboard('<?php echo htmlspecialchars($full_name); ?>')"
                                                                      title="Click to copy name">
                                                                    <?php echo htmlspecialchars($display_text); ?>
                                                                </span>
                                                            </div>
                                                            <div class="d-flex align-items-center">
                                                                <span class="badge gender-badge <?php echo strtolower($bracket['gender'] ?? 'other'); ?>">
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
                                                        // Extract just the name from the competitor string (format: "Name (weight, age) - Academy")
                                                        $name_parts = explode(' (', $competitor);
                                                        $just_name = $name_parts[0] ?? $competitor;
                                                    ?>
                                                        <div class="competitor-item">
                                                            <i class="fas fa-user me-2 text-primary"></i>
                                                            <span class="copyable-name" 
                                                                  data-name="<?php echo htmlspecialchars($just_name); ?>"
                                                                  onclick="copyToClipboard('<?php echo htmlspecialchars($just_name); ?>')"
                                                                  title="Click to copy name">
                                                                <?php echo htmlspecialchars($competitor); ?>
                                                            </span>
                                                        </div>
                                                    <?php endforeach; 
                                                }
                                                ?>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>








    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Auto-submit form when competition selection changes
        document.addEventListener('DOMContentLoaded', function() {
            const competitionSelect = document.querySelector('select[name="competition_id"]');
            if (competitionSelect) {
                competitionSelect.addEventListener('change', function() {
                    this.form.submit();
                });
            }
            
            // Add click event listeners to all division cards
            console.log('Setting up click event listeners...');
            setupDivisionCardListeners();
        });
        
        // Function to set up division card click listeners
        function setupDivisionCardListeners() {
            const divisionCards = document.querySelectorAll('.division-card');
            
            divisionCards.forEach(function(card, index) {
                try {
                    // Remove any existing listeners first
                    if (card._clickHandler) {
                        card.removeEventListener('click', card._clickHandler);
                    }
                    
                    // Create new click handler
                    card._clickHandler = function(e) {
                        e.preventDefault();
                        e.stopPropagation();
                        
                        const divisionId = this.getAttribute('data-division-id');
                        
                        if (divisionId) {
                            toggleCompetitors(divisionId);
                        }
                    };
                    
                    // Add the listener
                    card.addEventListener('click', card._clickHandler);
                    
                } catch (error) {
                    console.error(`Failed to add listener to card ${index + 1}:`, error);
                }
            });
        }
        
        // Toggle competitors section visibility
        function toggleCompetitors(divisionId) {
            // Try multiple ways to find the competitors section
            let competitorsSection = document.getElementById('competitors_' + divisionId);
            
            if (!competitorsSection) {
                // Method 2 - Try data attribute
                competitorsSection = document.querySelector('[data-competitors-id="' + divisionId + '"]');
            }
            
            if (!competitorsSection) {
                // Method 3 - Try partial ID match
                competitorsSection = document.querySelector('[id*="' + divisionId + '"]');
            }
            
            if (competitorsSection) {
                if (competitorsSection.style.display === 'none' || competitorsSection.style.display === '') {
                    competitorsSection.style.display = 'block';
                    
                    // Add visual feedback
                    const card = competitorsSection.closest('.division-card');
                    if (card) {
                        card.style.border = '2px solid #7c3aed';
                    }
                } else {
                    competitorsSection.style.display = 'none';
                    
                    // Remove visual feedback
                    const card = competitorsSection.closest('.division-card');
                    if (card) {
                        card.style.border = '';
                    }
                }
            }
        }
        
        // Set up event listeners when page loads
        document.addEventListener('DOMContentLoaded', function() {
            // Set up division card click listeners
            setupDivisionCardListeners();
        });
        
        // Copy to clipboard functionality
        function copyToClipboard(text) {
            // Remove any existing toast
            const existingToast = document.querySelector('.copy-toast');
            if (existingToast) {
                existingToast.remove();
            }
            
            // Create new toast
            const toast = document.createElement('div');
            toast.className = 'copy-toast';
            toast.textContent = 'Name copied to clipboard: ' + text;
            document.body.appendChild(toast);
            
            // Show toast
            setTimeout(() => {
                toast.classList.add('show');
            }, 100);
            
            // Hide toast after 3 seconds
            setTimeout(() => {
                toast.classList.remove('show');
                setTimeout(() => {
                    if (toast.parentNode) {
                        toast.parentNode.removeChild(toast);
                    }
                }, 300);
            }, 3000);
            
            // Copy to clipboard
            if (navigator.clipboard && window.isSecureContext) {
                // Modern browsers with secure context
                navigator.clipboard.writeText(text).then(() => {
                    console.log('Name copied to clipboard: ' + text);
                }).catch(err => {
                    console.error('Failed to copy: ', err);
                    fallbackCopyToClipboard(text);
                });
            } else {
                // Fallback for older browsers or non-secure contexts
                fallbackCopyToClipboard(text);
            }
        }
        
        // Fallback copy method for older browsers
        function fallbackCopyToClipboard(text) {
            const textArea = document.createElement('textarea');
            textArea.value = text;
            textArea.style.position = 'fixed';
            textArea.style.left = '-999999px';
            textArea.style.top = '-999999px';
            document.body.appendChild(textArea);
            textArea.focus();
            textArea.select();
            
            try {
                const successful = document.execCommand('copy');
                if (successful) {
                    console.log('Name copied to clipboard (fallback): ' + text);
                } else {
                    console.error('Fallback copy failed');
                }
            } catch (err) {
                console.error('Fallback copy error: ', err);
            }
            
            document.body.removeChild(textArea);
        }
    </script>
</body>
</html>
