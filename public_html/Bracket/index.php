<?php
/**
 * Bracket Viewer App - Main Interface
 * 
 * A beautiful and easy-to-navigate interface for viewing competition brackets
 * Features:
 * - Full running order view
 * - Individual bracket views
 * - Responsive design
 * - Filtering and search
 */

// Error handling
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('log_errors', 1);

// Database connection - try multiple paths
$db_paths = [
    '../db_config.php',      // One level up
    '../../db_config.php',   // Two levels up
    '../../../db_config.php' // Three levels up
];

$db_loaded = false;
foreach ($db_paths as $path) {
    if (file_exists($path)) {
        require_once $path;
        $db_loaded = true;
        break;
    }
}

if (!$db_loaded) {
    error_log("Critical: Database config file not found. Tried paths: " . implode(', ', $db_paths));
    die("Database configuration file not found. Please check the file paths.");
}

// Test database connection
if (!isset($link) || !$link) {
    error_log("Critical: Database connection not available");
    die("Database connection failed. Please check the configuration.");
}

// Initialize variables
$lang = $_GET['lang'] ?? 'en';
$view = $_GET['view'] ?? 'running_order'; // running_order, individual_brackets
$competition_id = $_GET['competition_id'] ?? '';
$division = $_GET['division'] ?? '';
$gender = $_GET['gender'] ?? '';

// Get all competitions
try {
    $all_competitions = getAllCompetitions();
} catch (Exception $e) {
    error_log("Error getting competitions: " . $e->getMessage());
    $all_competitions = [];
}

// Get brackets data
try {
    $brackets = getAllCompetitionBrackets();
    error_log("Debug: Retrieved " . count($brackets) . " brackets");
} catch (Exception $e) {
    error_log("Error getting brackets: " . $e->getMessage());
    $brackets = [];
}

// Apply filters
$filtered_brackets = $brackets;
if ($competition_id) {
    $filtered_brackets = array_filter($filtered_brackets, function($bracket) use ($competition_id) {
        return $bracket['competition_id'] == $competition_id;
    });
}

if ($division) {
    $filtered_brackets = array_filter($filtered_brackets, function($bracket) use ($division) {
        $age_division = strtolower($bracket['age_division'] ?? '');
        if ($division === 'adult') {
            return strpos($age_division, 'adult') !== false || 
                   strpos($age_division, 'master') !== false || 
                   strpos($age_division, 'senior') !== false;
        } elseif ($division === 'kids') {
            return strpos($age_division, 'kids') !== false || 
                   strpos($age_division, 'youth') !== false || 
                   strpos($age_division, 'juvenile') !== false ||
                   strpos($age_division, 'kid') !== false;
        }
        return true;
    });
}

if ($gender) {
    $filtered_brackets = array_filter($filtered_brackets, function($bracket) use ($gender) {
        return strtolower($bracket['gender']) === strtolower($gender);
    });
}

/**
 * Get all competitions
 */
function getAllCompetitions() {
    global $link;
    
    $query = "SELECT id, name, date, location, status FROM competitions ORDER BY date DESC";
    $result = mysqli_query($link, $query);
    
    if (!$result) {
        throw new Exception("Error fetching competitions: " . mysqli_error($link));
    }
    
    $competitions = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $competitions[] = $row;
    }
    
    return $competitions;
}

/**
 * Get all competition brackets - Updated to use tournament_matches table
 */
function getAllCompetitionBrackets() {
    global $link;
    
    // Get all unique divisions from tournament_matches table
    $query = "
        SELECT DISTINCT 
            tm.division_id as division_key,
            tm.division_name,
            1 as competition_id,
            'Catch Jiu Jitsu Youth Invitational' as competition_name,
            CURDATE() as competition_date,
            'Catch Jiu Jitsu' as competition_location,
            'active' as competition_status
        FROM tournament_matches tm
        ORDER BY tm.division_name
    ";
    
    $result = mysqli_query($link, $query);
    
    if (!$result) {
        throw new Exception("Error fetching brackets: " . mysqli_error($link));
    }
    
    $brackets = [];
    while ($row = mysqli_fetch_assoc($result)) {
        // Get all matches for this division
        $matches_query = "
            SELECT 
                tm.id, tm.match_number, tm.start_time, tm.duration_minutes,
                tm.competitor1, tm.competitor2, tm.competitor1_id, tm.competitor2_id,
                tm.winner, tm.winner_id, tm.status, tm.round_type, tm.match_notes,
                tm.division_id, tm.division_name
            FROM tournament_matches tm
            WHERE tm.division_id = ?
            ORDER BY tm.match_number
        ";
        
        $matches_stmt = mysqli_prepare($link, $matches_query);
        mysqli_stmt_bind_param($matches_stmt, 's', $row['division_key']);
        mysqli_stmt_execute($matches_stmt);
        $matches_result = mysqli_stmt_get_result($matches_stmt);
        
        $matches = [];
        while ($match_row = mysqli_fetch_assoc($matches_result)) {
            // Convert start_time to minutes from midnight
            $start_time_parts = explode(':', $match_row['start_time']);
            $start_time_minutes = ($start_time_parts[0] * 60) + $start_time_parts[1];
            
            // Determine round label from round_type
            $round_label = $match_row['round_type'];
            if (strpos($match_row['round_type'], 'Best of 3') !== false) {
                // Extract round info from match number or other logic
                $round_label = 'MATCH 1'; // Default, could be enhanced
            }
            
            $matches[] = [
                'id' => (int)$match_row['id'],
                'match_number' => (int)$match_row['match_number'],
                'round_number' => 1, // Default
                'round_label' => $round_label,
                'competitor1_id' => $match_row['competitor1_id'] ? (int)$match_row['competitor1_id'] : null,
                'competitor2_id' => $match_row['competitor2_id'] ? (int)$match_row['competitor2_id'] : null,
                'competitor1_name' => $match_row['competitor1'] ?: 'TBD',
                'competitor2_name' => $match_row['competitor2'] ?: 'TBD',
                'competitor1_profile_pic' => null,
                'competitor2_profile_pic' => null,
                'winner_id' => $match_row['winner_id'] ? (int)$match_row['winner_id'] : null,
                'winner_name' => $match_row['winner'],
                'start_time_minutes' => $start_time_minutes,
                'duration_minutes' => (int)$match_row['duration_minutes'],
                'estimated_end_time_minutes' => $start_time_minutes + (int)$match_row['duration_minutes'],
                'actual_start_time' => null,
                'actual_end_time' => null,
                'result_type' => null,
                'notes' => $match_row['match_notes'],
                'bracket_type' => strpos($match_row['round_type'], 'Best of 3') !== false ? 'double' : 'single'
            ];
        }
        mysqli_stmt_close($matches_stmt);
        
        // Extract division info from division_name
        $division_name = $row['division_name'];
        $age_division = '';
        $gender = '';
        $weight_class = '';
        $belt_level = '';
        
        // Parse division name like "ADULT - LIGHT FEATHER - White - Male"
        $parts = explode(' - ', $division_name);
        if (count($parts) >= 4) {
            $age_division = $parts[0];
            $weight_class = $parts[1];
            $belt_level = $parts[2];
            $gender = $parts[3];
        }
        
        $brackets[] = [
            'id' => '1_' . $row['division_key'],
            'competition_id' => 1,
            'division_key' => $row['division_key'],
            'bracket_data' => ['matches' => $matches],
            'competition_name' => $row['competition_name'],
            'competition_date' => $row['competition_date'],
            'competition_location' => $row['competition_location'],
            'competition_status' => $row['competition_status'],
            'age_division' => $age_division,
            'gender' => $gender,
            'weight_class' => $weight_class,
            'belt_level' => $belt_level
        ];
    }
    
    return $brackets;
}
?>

<!DOCTYPE html>
<html lang="<?php echo htmlspecialchars($lang); ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bracket Viewer - Competition Brackets</title>
    <link rel="stylesheet" href="css/main.css">
    <link rel="stylesheet" href="css/bracket-display.css">
    <link rel="stylesheet" href="css/running-order.css">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
</head>
<body>
    <!-- Header -->
    <header class="header">
        <div class="container">
            <div class="header-content">
                <div class="logo">
                    <i class="fas fa-trophy"></i>
                    <h1>Bracket Viewer</h1>
                </div>
                <nav class="nav">
                    <a href="?view=running_order" class="nav-link <?php echo $view === 'running_order' ? 'active' : ''; ?>">
                        <i class="fas fa-list-ol"></i>
                        Running Order
                    </a>
                    <a href="?view=individual_brackets" class="nav-link <?php echo $view === 'individual_brackets' ? 'active' : ''; ?>">
                        <i class="fas fa-sitemap"></i>
                        Individual Brackets
                    </a>
                </nav>
            </div>
        </div>
    </header>


    <!-- Main Content -->
    <main class="main-content">
        <div class="container">
            <?php if ($view === 'running_order'): ?>
                <?php include 'components/running-order.php'; ?>
            <?php elseif ($view === 'individual_brackets'): ?>
                <?php include 'components/individual-brackets.php'; ?>
            <?php endif; ?>
        </div>
    </main>

    <!-- Footer -->
    <footer class="footer">
        <div class="container">
            <p>&copy; 2024 Bracket Viewer App. All rights reserved.</p>
        </div>
    </footer>

    <script src="js/main.js"></script>
    <script src="js/bracket-display.js"></script>
    <script src="js/running-order-simple.js"></script>
    
    <script>
    // Auto-scroll to next upcoming match
    document.addEventListener('DOMContentLoaded', function() {
        // Only auto-scroll if we're on the running order view
        if (window.location.search.includes('view=running_order') || !window.location.search.includes('view=')) {
            autoScrollToNextMatch();
        }
    });
    
    function autoScrollToNextMatch() {
        // Find all match items
        const matchItems = document.querySelectorAll('.running-order-match');
        
        if (matchItems.length === 0) return;
        
        // Find the first match without a winner (upcoming match)
        let nextMatch = null;
        for (let i = 0; i < matchItems.length; i++) {
            const matchItem = matchItems[i];
            const hasWinner = matchItem.querySelector('.match-result');
            const hasCompleteBtn = matchItem.querySelector('.complete-match-btn');
            
            // If it has a complete button, it's an upcoming match
            if (hasCompleteBtn) {
                nextMatch = matchItem;
                break;
            }
        }
        
        // If no upcoming match found, scroll to the first match
        if (!nextMatch) {
            nextMatch = matchItems[0];
        }
        
        if (nextMatch) {
            // Add a highlight effect
            nextMatch.style.border = '3px solid #4caf50';
            nextMatch.style.boxShadow = '0 8px 30px rgba(76, 175, 80, 0.3)';
            nextMatch.style.transform = 'scale(1.02)';
            
            // Scroll to the match with smooth animation
            nextMatch.scrollIntoView({
                behavior: 'smooth',
                block: 'center'
            });
            
            // Remove highlight after 3 seconds
            setTimeout(() => {
                nextMatch.style.border = '';
                nextMatch.style.boxShadow = '';
                nextMatch.style.transform = '';
            }, 3000);
            
            // Add a notification
            showNextMatchNotification(nextMatch);
        }
    }
    
    function showNextMatchNotification(matchElement) {
        // Create notification element
        const notification = document.createElement('div');
        notification.className = 'next-match-notification';
        notification.innerHTML = `
            <div class="notification-content">
                <i class="fas fa-arrow-down"></i>
                <span>Next Upcoming Match</span>
            </div>
        `;
        
        // Add styles
        notification.style.cssText = `
            position: fixed;
            top: 20px;
            left: 50%;
            transform: translateX(-50%);
            background: linear-gradient(135deg, #4caf50, #45a049);
            color: white;
            padding: 1rem 2rem;
            border-radius: 50px;
            box-shadow: 0 4px 20px rgba(76, 175, 80, 0.4);
            z-index: 1000;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            animation: slideDown 0.5s ease-out;
        `;
        
        // Add animation keyframes
        const style = document.createElement('style');
        style.textContent = `
            @keyframes slideDown {
                from {
                    opacity: 0;
                    transform: translateX(-50%) translateY(-20px);
                }
                to {
                    opacity: 1;
                    transform: translateX(-50%) translateY(0);
                }
            }
        `;
        document.head.appendChild(style);
        
        // Add to page
        document.body.appendChild(notification);
        
        // Remove after 4 seconds
        setTimeout(() => {
            notification.style.animation = 'slideDown 0.3s ease-out reverse';
            setTimeout(() => {
                if (notification.parentNode) {
                    notification.parentNode.removeChild(notification);
                }
            }, 300);
        }, 4000);
    }
    </script>
</body>
</html>
