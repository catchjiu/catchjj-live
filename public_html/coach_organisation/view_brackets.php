<?php
// Fixed version of view_brackets.php based on working step-by-step version
session_start();
require_once '../db_config.php';

// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Check if user is logged in and has admin permissions
// Use the same authentication logic as the rest of the admin system
if ((!isset($_SESSION["admin_loggedin"]) || $_SESSION["admin_loggedin"] !== true) && 
    (!isset($_SESSION["id"]) || !in_array($_SESSION["role"], ['admin', 'coach']))) {
    header('Location: ../admin/admin_login.html');
    exit();
}

// If they don't have admin_loggedin but are logged in as admin/coach,
// set admin_loggedin to true for consistency with other admin functions
if (!isset($_SESSION["admin_loggedin"]) && isset($_SESSION["id"]) && in_array($_SESSION["role"], ['admin', 'coach'])) {
    $_SESSION["admin_loggedin"] = true;
}

$admin_id = $_SESSION['admin_id'] ?? $_SESSION['id'] ?? 0;
$competition_id = $_GET['competition_id'] ?? null;

if (!$competition_id) {
    header('Location: competition_planner.php');
    exit();
}

// Get competition details including start_time
$competition = null;
$stmt = $link->prepare("SELECT id, name, date, location, status, start_time FROM competitions WHERE id = ?");
$stmt->bind_param("i", $competition_id);
$stmt->execute();
$result = $stmt->get_result();
if ($result->num_rows > 0) {
    $competition = $result->fetch_assoc();
}

if (!$competition) {
    header('Location: competition_planner.php');
    exit();
}

// Get brackets data
$brackets = [];
$stmt = $link->prepare("SELECT division_key, bracket_data FROM competition_brackets WHERE competition_id = ?");
$stmt->bind_param("i", $competition_id);
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $brackets[$row['division_key']] = json_decode($row['bracket_data'], true);
}

// Debug: Log the number of brackets found
error_log("Debug: Found " . count($brackets) . " brackets for competition ID: " . $competition_id);
if (!empty($brackets)) {
    foreach ($brackets as $key => $data) {
        // Count matches based on bracket type
        $match_count = 0;
        if (isset($data['type']) && $data['type'] === 'double') {
            // Double elimination: count matches from winners bracket
            $match_count = count($data['winners_bracket']['matches'] ?? []);
        } else {
            // Single elimination: count matches directly
            $match_count = count($data['matches'] ?? []);
        }
        error_log("Debug: Bracket key: " . $key . ", matches: " . $match_count);
    }
}

// Get match schedule first
$match_schedule = [];
$stmt = $link->prepare("
    SELECT * FROM competition_match_schedule 
    WHERE competition_id = ? 
    ORDER BY start_time_minutes ASC
");
$stmt->bind_param("i", $competition_id);
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $match_schedule[] = $row;
}

// Sort brackets by age groups first, then by time (earliest match first)
$sorted_brackets = [];
foreach ($brackets as $division_key => $division_brackets) {
    // Get matches based on bracket type
    $matches = [];
    if (isset($division_brackets['type']) && $division_brackets['type'] === 'double') {
        $matches = $division_brackets['winners_bracket']['matches'] ?? [];
    } else {
        $matches = $division_brackets['matches'] ?? [];
    }
    
    $earliest_time = PHP_INT_MAX;
    foreach ($matches as $match) {
        // Check if match has a valid match_number
        if (isset($match['match_number']) && $match['match_number'] > 0) {
            foreach ($match_schedule as $scheduled_match) {
                if ($scheduled_match['match_number'] == $match['match_number']) {
                    $earliest_time = min($earliest_time, $scheduled_match['start_time_minutes']);
                    break;
                }
            }
        }
    }
    
    // Parse division key to get age group for sorting
    $parts = explode('_', $division_key);
    $age_division = $parts[0] ?? '';
    
    $age_order = [
        'Kid 1' => 1, 'KID 1' => 1,
        'Kid 2' => 2, 'KID 2' => 2,
        'Kid 3' => 3, 'KID 3' => 3,
        'Kid 4' => 4, 'KID 4' => 4,
        'Kid 5' => 5, 'KID 5' => 5,
        'Kid 6' => 6, 'KID 6' => 6,
        'Juvenile' => 7, 'JUVENILE' => 7,
        'Adult' => 8, 'ADULT' => 8,
        'Master' => 9, 'MASTER' => 9
    ];
    
    $age_priority = $age_order[$age_division] ?? 10; // Default to end if not found
    
    $sorted_brackets[] = [
        'key' => $division_key,
        'data' => $division_brackets,
        'age_priority' => $age_priority,
        'earliest_time' => $earliest_time
    ];
}

// Sort by age priority first, then by earliest time
usort($sorted_brackets, function($a, $b) {
    if ($a['age_priority'] !== $b['age_priority']) {
        return $a['age_priority'] - $b['age_priority'];
    }
    return $a['earliest_time'] - $b['earliest_time'];
});

// Get competitor details
$competitor_details = [];
if (!empty($match_schedule)) {
    $competitor_ids = [];
    foreach ($match_schedule as $match) {
        if ($match['competitor1_id']) $competitor_ids[] = $match['competitor1_id'];
        if ($match['competitor2_id']) $competitor_ids[] = $match['competitor2_id'];
    }
    
    if (!empty($competitor_ids)) {
        $placeholders = str_repeat('?,', count($competitor_ids) - 1) . '?';
        $stmt = $link->prepare("
            SELECT 
                ce.id, ce.user_id, ce.belt_level, ce.age_division, ce.weight_class,
                u.first_name, u.last_name, u.profile_picture_url,
                a.id as academy_id, a.name as academy_name, a.logo_url
            FROM competition_entries ce
            JOIN users u ON ce.user_id = u.id
            LEFT JOIN academies a ON ce.academy_id = a.id
            WHERE ce.id IN ($placeholders)
        ");
        $stmt->bind_param(str_repeat('i', count($competitor_ids)), ...$competitor_ids);
        $stmt->execute();
        $result = $stmt->get_result();
        while ($row = $result->fetch_assoc()) {
            $competitor_details[$row['id']] = $row;
        }
    }
}

// Function to format time based on competition start time and match offset
function formatMatchTime($competition_start_time, $offset_minutes) {
    if (!$competition_start_time) {
        // If no competition start time, just show offset
        $hours = floor($offset_minutes / 60);
        $minutes = $offset_minutes % 60;
        return sprintf('%02d:%02d', $hours, $minutes);
    }
    
    // Convert competition start time to minutes from midnight
    $start_time_parts = explode(':', $competition_start_time);
    $competition_start_minutes = ($start_time_parts[0] * 60) + $start_time_parts[1];
    
    // If offset_minutes is greater than competition start time, it's likely an absolute time
    // Convert it to relative time
    if ($offset_minutes > $competition_start_minutes) {
        $offset_minutes = $offset_minutes - $competition_start_minutes;
    }
    
    $start_time = new DateTime($competition_start_time);
    $start_time->add(new DateInterval('PT' . $offset_minutes . 'M'));
    return $start_time->format('H:i');
}

// Function to get profile picture URL with fallback
function getProfilePictureUrl($profile_picture_url) {
    if ($profile_picture_url && !empty($profile_picture_url)) {
        // Check if it's already a full URL
        if (filter_var($profile_picture_url, FILTER_VALIDATE_URL)) {
            return $profile_picture_url;
        }
        // Check if it already starts with /uploads/
        if (strpos($profile_picture_url, '/uploads/') === 0) {
            return $profile_picture_url;
        }
        // Check if it starts with ../uploads/ (relative path)
        if (strpos($profile_picture_url, '../uploads/') === 0) {
            return '/' . substr($profile_picture_url, 3); // Remove ../ and add leading /
        }
        // Check if it starts with uploads/ (without leading slash)
        if (strpos($profile_picture_url, 'uploads/') === 0) {
            return '/' . $profile_picture_url;
        }
        // Return path from root directory
        return '/uploads/profile_pictures/' . $profile_picture_url;
    }
    // Return a data URI for a default profile icon
    return 'data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iNDAiIGhlaWdodD0iNDAiIHZpZXdCb3g9IjAgMCA0MCA0MCIgZmlsbD0ibm9uZSIgeG1sbnM9Imh0dHA6Ly93d3cudzMub3JnLzIwMDAvc3ZnIj4KPGNpcmNsZSBjeD0iMjAiIGN5PSIyMCIgcj0iMjAiIGZpbGw9IiNGRkZGRkYiIHN0cm9rZT0iI0RFRUVGRiIgc3Ryb2tlLXdpZHRoPSIyIi8+CjxjaXJjbGUgY3g9IjIwIiBjeT0iMTYiIHI9IjYiIGZpbGw9IiM2Qzc1N0QiLz4KPHBhdGggZD0iTTggMzJDMCAyNCAwIDE0IDggNkMyNCA4IDI0IDMyIDggMzJaIiBmaWxsPSIjNkM3NTdEIi8+Cjwvc3ZnPgo=';
}

// Function to get academy logo URL with fallback
function getAcademyLogoUrl($logo_url) {
    if ($logo_url && !empty($logo_url)) {
        // Check if it's already a full URL
        if (filter_var($logo_url, FILTER_VALIDATE_URL)) {
            return $logo_url;
        }
        // Check if it already starts with /uploads/
        if (strpos($logo_url, '/uploads/') === 0) {
            return $logo_url;
        }
        // Check if it starts with ../uploads/ (relative path)
        if (strpos($logo_url, '../uploads/') === 0) {
            return '/' . substr($logo_url, 3); // Remove ../ and add leading /
        }
        // Check if it starts with uploads/ (without leading slash)
        if (strpos($logo_url, 'uploads/') === 0) {
            return '/' . $logo_url;
        }
        // Return path from root directory
        return '/uploads/academy_logos/' . $logo_url;
    }
    // Return a data URI for a default academy icon
    return 'data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iMjAiIGhlaWdodD0iMjAiIHZpZXdCb3g9IjAgMCAyMCAyMCIgZmlsbD0ibm9uZSIgeG1sbnM9Imh0dHA6Ly93d3cudzMub3JnLzIwMDAvc3ZnIj4KPHBhdGggZD0iTTEwIDJMMTMuMDkgNi4yNkwxOS4xOCA3LjI3TDE1LjA5IDExLjI0TDE2LjE4IDE3LjI3TDEwIDE0Ljc3TDMuODIgMTcuMjdMNC45MSAxMS4yNEwwLjgyIDcuMjdMNi45MSA2LjI2TDEwIDJaIiBmaWxsPSIjRkZDNzAwIi8+Cjwvc3ZnPgo=';
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tournament Brackets - <?php echo htmlspecialchars($competition['name']); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        .hero-section {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 2rem 0;
        }
        .bracket-container {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 30px;
            border: 2px solid #dee2e6;
            min-height: 200px;
            position: relative;
        }
        .bracket-round {
            display: flex;
            flex-direction: column;
            gap: 20px;
        }
        .bracket-match {
            background: white;
            border: 2px solid #e9ecef;
            border-radius: 8px;
            padding: 15px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
            transition: all 0.3s ease;
        }
        .bracket-match:hover {
            border-color: #007bff;
            box-shadow: 0 4px 15px rgba(0,123,255,0.2);
        }
        .match-number {
            position: absolute;
            top: -10px;
            left: 20px;
            background: #ffc107;
            color: #000;
            padding: 4px 12px;
            border-radius: 20px;
            font-weight: bold;
            font-size: 0.9em;
        }
        .competitor-card {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 8px;
            border-radius: 6px;
            margin: 5px 0;
            border: 1px solid #dee2e6;
        }
        .competitor-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            object-fit: cover;
            border: 2px solid #dee2e6;
            background-color: #f8f9fa;
        }
        .academy-logo {
            width: 20px;
            height: 20px;
            object-fit: contain;
            border-radius: 3px;
        }
        .division-header {
            background: linear-gradient(135deg, #007bff 0%, #0056b3 100%);
            color: white;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
        }
        .vs-divider {
            text-align: center;
            margin: 10px 0;
            color: #6c757d;
            font-weight: bold;
        }
        .schedule-info {
            background: #fff3cd;
            border: 1px solid #ffeaa7;
            border-radius: 6px;
            padding: 10px;
            margin-top: 10px;
            font-size: 0.9em;
        }
        .debug-info {
            background: #e3f2fd;
            border: 1px solid #bbdefb;
            border-radius: 6px;
            padding: 15px;
            margin-bottom: 20px;
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
        <div class="container">
            <a class="navbar-brand" href="competition_planner.php">
                <i class="fas fa-arrow-left me-2"></i>Back to Planner
            </a>
            <div class="navbar-nav ms-auto">
                <span class="navbar-text me-3">
                    <i class="fas fa-user me-1"></i>Admin Dashboard
                </span>
            </div>
        </div>
    </nav>

    <!-- Hero Section -->
    <div class="hero-section">
        <div class="container text-center">
            <h1 class="display-5 mb-3">
                <i class="fas fa-sitemap me-3"></i>Tournament Brackets
            </h1>
            <p class="lead mb-0">
                <i class="fas fa-calendar me-2"></i><?php echo date('F j, Y', strtotime($competition['date'])); ?>
                <?php if ($competition['location']): ?>
                    <span class="ms-3">
                        <i class="fas fa-map-marker-alt me-2"></i><?php echo htmlspecialchars($competition['location']); ?>
                    </span>
                <?php endif; ?>
            </p>
            <?php if ($competition['start_time']): ?>
                <div class="mt-3">
                    <i class="fas fa-clock me-2"></i>
                    <strong>Competition Start Time:</strong> <?php echo date('H:i', strtotime($competition['start_time'])); ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Main Content -->
    <div class="container my-5">
        <!-- Debug Info -->
        <div class="debug-info">
            <h4>Debug Info</h4>
            <p><strong>Found <?php echo count($brackets); ?> bracket(s) for this competition.</p>
            <p><strong>Bracket keys:</strong> <?php echo implode(', ', array_keys($brackets)); ?></p>
        </div>

        <?php if (empty($brackets)): ?>
            <div class="text-center py-5">
                <i class="fas fa-exclamation-triangle fa-3x text-warning mb-3"></i>
                <h4 class="text-warning">No Brackets Found</h4>
                <p class="text-muted">No brackets have been generated for this competition yet.</p>
                <a href="generate_brackets.php" class="btn btn-primary">
                    <i class="fas fa-magic me-2"></i>Generate Brackets
                </a>
            </div>
        <?php else: ?>
            <!-- Brackets Display -->
            <?php
            $bracket_counter = 0;
            foreach ($sorted_brackets as $bracket_info): 
                $division_key = $bracket_info['key'];
                $division_brackets = $bracket_info['data'];
                $earliest_time = $bracket_info['earliest_time'];
                $bracket_counter++;
                
                // Get matches based on bracket type
                $matches = [];
                if (isset($division_brackets['type']) && $division_brackets['type'] === 'double') {
                    $matches = $division_brackets['winners_bracket']['matches'] ?? [];
                } else {
                    $matches = $division_brackets['matches'] ?? [];
                }
            ?>
                <div class="bracket-container">
                    <div class="division-header">
                        <div class="d-flex justify-content-between align-items-center">
                            <h4 class="mb-0">
                                <i class="fas fa-trophy me-2"></i>
                                <?php 
                                $parts = explode('_', $division_key);
                                echo htmlspecialchars(implode(' - ', $parts));
                                ?>
                            </h4>
                                        <a href="view_individual_bracket_enhanced.php?competition_id=<?php echo $competition_id; ?>&division_key=<?php echo urlencode($division_key); ?>" class="btn btn-light me-2">
                                            <i class="fas fa-eye me-2"></i>View Enhanced Bracket
                                        </a>
                                        <a href="view_bracket_drag_drop.php?competition_id=<?php echo $competition_id; ?>&division_key=<?php echo urlencode($division_key); ?>" class="btn btn-primary">
                                            <i class="fas fa-edit me-2"></i>Edit Bracket
                                        </a>
                        </div>
                        <?php if ($earliest_time < PHP_INT_MAX): ?>
                            <div class="mt-2">
                                <small class="text-light">
                                    <i class="fas fa-clock me-1"></i>
                                    Starts: <?php echo formatMatchTime($competition['start_time'], $earliest_time); ?>
                                </small>
                            </div>
                        <?php endif; ?>
                    </div>
                    
                    <div class="bracket-round">
                        <p><strong>Type:</strong> <?php echo isset($division_brackets['type']) && $division_brackets['type'] === 'double' ? 'Double Elimination' : 'Single Elimination'; ?></p>
                        <p><strong>Total Matches:</strong> <?php echo count($matches); ?></p>
                        
                        <?php if (!empty($matches)): ?>
                            <h5>First few matches:</h5>
                            <div class="row">
                                <?php foreach (array_slice($matches, 0, 3) as $match): ?>
                                    <div class="col-md-4">
                                        <div class="bracket-match">
                                            <div class="match-number">Match <?php echo $match['match_number'] ?? 'TBD'; ?></div>
                                            
                                            <!-- Competitor 1 -->
                                            <?php if (isset($match['competitor1']) && $match['competitor1']): ?>
                                                <div class="competitor-card">
                                                    <img src="<?php echo getProfilePictureUrl($match['competitor1']['profile_picture_url'] ?? null); ?>" 
                                                         alt="Profile" class="competitor-avatar">
                                                    <div class="flex-grow-1">
                                                        <div class="fw-bold">
                                                            <?php echo htmlspecialchars($match['competitor1']['first_name'] . ' ' . $match['competitor1']['last_name']); ?>
                                                        </div>
                                                    </div>
                                                </div>
                                            <?php else: ?>
                                                <div class="competitor-card">
                                                    <div class="text-muted fst-italic">TBD</div>
                                                </div>
                                            <?php endif; ?>
                                            
                                            <div class="vs-divider">VS</div>
                                            
                                            <!-- Competitor 2 -->
                                            <?php if (isset($match['competitor2']) && $match['competitor2']): ?>
                                                <div class="competitor-card">
                                                    <img src="<?php echo getProfilePictureUrl($match['competitor2']['profile_picture_url'] ?? null); ?>" 
                                                         alt="Profile" class="competitor-avatar">
                                                    <div class="flex-grow-1">
                                                        <div class="fw-bold">
                                                            <?php echo htmlspecialchars($match['competitor2']['first_name'] . ' ' . $match['competitor2']['last_name']); ?>
                                                        </div>
                                                    </div>
                                                </div>
                                            <?php else: ?>
                                                <div class="competitor-card">
                                                    <div class="text-muted fst-italic">TBD</div>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
            
            <div class="alert alert-success">
                <p><strong>Bracket count in loop:</strong> <?php echo $bracket_counter; ?></p>
            </div>
        <?php endif; ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
