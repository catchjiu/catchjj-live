<?php
session_start();
require_once '../db_config.php';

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
$division_key = $_GET['division_key'] ?? null;

if (!$competition_id || !$division_key) {
    header('Location: competition_planner.php');
    exit();
}

// Get competition details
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

// Get bracket data for specific division
$bracket_data = null;
$stmt = $link->prepare("SELECT bracket_data FROM competition_brackets WHERE competition_id = ? AND division_key = ?");
$stmt->bind_param("is", $competition_id, $division_key);
$stmt->execute();
$result = $stmt->get_result();
if ($result->num_rows > 0) {
    $bracket_data = json_decode($result->fetch_assoc()['bracket_data'], true);
}

if (!$bracket_data) {
    header('Location: view_brackets.php?competition_id=' . $competition_id);
    exit();
}

// Get match schedule for this division
$match_schedule = [];
$stmt = $link->prepare("
    SELECT * FROM competition_match_schedule 
    WHERE competition_id = ? AND division_key = ?
    ORDER BY round_number ASC, match_number ASC
");
$stmt->bind_param("is", $competition_id, $division_key);
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $match_schedule[] = $row;
}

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

// Function to get competitor display name
function getCompetitorDisplayName($competitor_id, $competitor_details) {
    if (!$competitor_id || !isset($competitor_details[$competitor_id])) {
        return 'TBD';
    }
    
    $competitor = $competitor_details[$competitor_id];
    return $competitor['first_name'] . ' ' . $competitor['last_name'];
}

// Function to get winner advancement text
function getWinnerAdvancementText($match, $bracket_data, $match_schedule) {
    if ($match['round'] >= $bracket_data['rounds']) {
        return 'Final Winner';
    }
    
    // Find the next match this winner advances to
    $next_round = $match['round'] + 1;
    $next_match_position = $match['winner_advances_to'];
    
    // Find the match number in the next round
    $next_match_number = null;
    foreach ($bracket_data['matches'] as $bracket_match) {
        if ($bracket_match['round'] == $next_round && $bracket_match['winner_advances_to'] == $next_match_position) {
            $next_match_number = $bracket_match['match_number'];
            break;
        }
    }
    
    if ($next_match_number) {
        return "Winner advances to Match " . $next_match_number;
    }
    
    return "Winner advances to next round";
}

// Function to format time
function formatMatchTime($competition_start_time, $offset_minutes) {
    if (!$competition_start_time) {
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

// Function to get profile picture URL
function getProfilePictureUrl($profile_picture_url) {
    if ($profile_picture_url && !empty($profile_picture_url)) {
        if (filter_var($profile_picture_url, FILTER_VALIDATE_URL)) {
            return $profile_picture_url;
        }
        if (strpos($profile_picture_url, '/uploads/') === 0) {
            return $profile_picture_url;
        }
        if (strpos($profile_picture_url, 'uploads/') === 0) {
            return '/' . $profile_picture_url;
        }
        return '/uploads/profile_pictures/' . $profile_picture_url;
    }
    return 'data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iNDAiIGhlaWdodD0iNDAiIHZpZXdCb3g9IjAgMCA0MCA0MCIgZmlsbD0ibm9uZSIgeG1sbnM9Imh0dHA6Ly93d3cudzMub3JnLzIwMDAvc3ZnIj4KPGNpcmNsZSBjeD0iMjAiIGN5PSIyMCIgcj0iMjAiIGZpbGw9IiNGRkZGRkYiIHN0cm9rZT0iI0RFRUVGRiIgc3Ryb2tlLXdpZHRoPSIyIi8+CjxjaXJjbGUgY3g9IjIwIiBjeT0iMTYiIHI9IjYiIGZpbGw9IiM2Qzc1N0QiLz4KPHBhdGggZD0iTTggMzJDMCAyNCAwIDE0IDggNkMyNCA4IDI0IDMyIDggMzJaIiBmaWxsPSIjNkM3NTdEIi8+Cjwvc3ZnPgo=';
}

// Function to get academy logo URL
function getAcademyLogoUrl($logo_url) {
    if ($logo_url && !empty($logo_url)) {
        if (filter_var($logo_url, FILTER_VALIDATE_URL)) {
            return $logo_url;
        }
        if (strpos($logo_url, '/uploads/') === 0) {
            return $logo_url;
        }
        if (strpos($logo_url, '../uploads/') === 0) {
            return '/' . substr($logo_url, 3);
        }
        if (strpos($logo_url, 'uploads/') === 0) {
            return '/' . $logo_url;
        }
        return '/uploads/academy_logos/' . $logo_url;
    }
    return 'data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iMjAiIGhlaWdodD0iMjAiIHZpZXdCb3g9IjAgMCAyMCAyMCIgZmlsbD0ibm9uZSIgeG1sbnM9Imh0dHA6Ly93d3cudzMub3JnLzIwMDAvc3ZnIj4KPHBhdGggZD0iTTEwIDJMMTMuMDkgNi4yNkwxOS4xOCA3LjI3TDE1LjA5IDExLjI0TDE2LjE4IDE3LjI3TDEwIDE0Ljc3TDMuODIgMTcuMjdMNC45MSAxMS4yNEwwLjgyIDcuMjdMNi45MSA2LjI2TDEwIDJaIiBmaWxsPSIjRkZDNzAwIi8+Cjwvc3ZnPgo=';
}

// Parse division key for display
$division_parts = explode('_', $division_key);
$age_division = $division_parts[0] ?? 'Unknown';
$weight_class = $division_parts[1] ?? 'Unknown';
$belt_level = $division_parts[2] ?? 'Unknown';
$gender = $division_parts[3] ?? 'Unknown';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bracket View - <?php echo htmlspecialchars($competition['name']); ?></title>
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
        }
        .bracket-round {
            display: flex;
            flex-direction: column;
            gap: 20px;
            margin-bottom: 30px;
        }
        .round-header {
            background: linear-gradient(135deg, #007bff 0%, #0056b3 100%);
            color: white;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            text-align: center;
        }
        .bracket-match {
            background: white;
            border: 2px solid #e9ecef;
            border-radius: 8px;
            padding: 15px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
            transition: all 0.3s ease;
            position: relative;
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
        .competitor-card.winner {
            background: #d4edda;
            border: 1px solid #c3e6cb;
        }
        .competitor-card.loser {
            background: #f8d7da;
            border: 1px solid #f5c6cb;
        }
        .competitor-card.tbd {
            background: #f8f9fa;
            border: 1px solid #dee2e6;
            color: #6c757d;
            font-style: italic;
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
        .match-info {
            text-align: center;
            margin: 10px 0;
            font-size: 0.9em;
            color: #6c757d;
        }
        .division-header {
            background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
            color: white;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
        }
        .advancement-info {
            background: #e3f2fd;
            border: 1px solid #bbdefb;
            border-radius: 6px;
            padding: 8px 12px;
            margin-top: 10px;
            font-size: 0.85em;
            color: #1976d2;
            text-align: center;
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
        
        /* Bracket Section Styles */
        .bracket-section {
            margin-bottom: 30px;
        }
        
        .bracket-header {
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            text-align: center;
        }
        
        .winners-header {
            background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
            color: white;
        }
        
        .losers-header {
            background: linear-gradient(135deg, #dc3545 0%, #fd7e14 100%);
            color: white;
        }
        
        .final-header {
            background: linear-gradient(135deg, #6f42c1 0%, #e83e8c 100%);
            color: white;
        }
        
        .final-match {
            border: 3px solid #6f42c1;
            background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
        }
        
        .final-match .match-number {
            background: #6f42c1;
            color: white;
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
        <div class="container">
            <a class="navbar-brand" href="view_brackets.php?competition_id=<?php echo $competition_id; ?>">
                <i class="fas fa-arrow-left me-2"></i>Back to Brackets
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
                <i class="fas fa-sitemap me-3"></i><?php echo htmlspecialchars($competition['name']); ?>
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
        <!-- Division Header -->
        <div class="division-header">
            <h3 class="mb-2">
                <i class="fas fa-trophy me-2"></i>
                <?php echo htmlspecialchars($belt_level); ?> - <?php echo htmlspecialchars($age_division); ?> - <?php echo htmlspecialchars($weight_class); ?> - <?php echo ucfirst(htmlspecialchars($gender)); ?>
            </h3>
            <p class="mb-0">Tournament Bracket View</p>
        </div>

        <?php 
        // Get matches based on bracket type
        $winners_matches = [];
        $losers_matches = [];
        $final_match = null;
        
        if (isset($bracket_data['type']) && $bracket_data['type'] === 'double') {
            // Double elimination: get matches from both brackets
            $winners_matches = $bracket_data['winners_bracket']['matches'] ?? [];
            $losers_matches = $bracket_data['losers_bracket']['matches'] ?? [];
            $final_match = $bracket_data['final_match'] ?? null;
        } else {
            // Single elimination: get matches directly
            $winners_matches = $bracket_data['matches'] ?? [];
        }
        ?>
        <?php if (empty($bracket_data) || (empty($winners_matches) && empty($losers_matches))): ?>
            <div class="text-center py-5">
                <i class="fas fa-exclamation-triangle fa-3x text-warning mb-3"></i>
                <h4 class="text-warning">No Bracket Data Available</h4>
                <p class="text-muted">This division doesn't have bracket data yet.</p>
                <a href="view_brackets.php?competition_id=<?php echo $competition_id; ?>" class="btn btn-primary">
                    <i class="fas fa-arrow-left me-2"></i>Back to All Brackets
                </a>
            </div>
        <?php else: ?>
            <!-- Bracket Display -->
            <?php
            // Group matches by round
            $rounds = [];
            $all_matches = array_merge($winners_matches, $losers_matches);
            if ($final_match) {
                $all_matches[] = $final_match;
            }
            
            foreach ($all_matches as $match) {
                $round = $match['round'];
                if (!isset($rounds[$round])) {
                    $rounds[$round] = [];
                }
                $rounds[$round][] = $match;
            }
            
            // Sort rounds
            ksort($rounds);
            ?>
            
            <?php foreach ($rounds as $round_number => $round_matches): ?>
                <div class="bracket-container">
                    <div class="round-header">
                        <h4 class="mb-0">
                            <i class="fas fa-flag-checkered me-2"></i>
                            <?php if ($round_number == 1): ?>
                                First Round
                            <?php elseif ($round_number == $bracket_data['rounds']): ?>
                                Finals
                            <?php else: ?>
                                Round <?php echo $round_number; ?>
                            <?php endif; ?>
                        </h4>
                    </div>
                    
                    <div class="bracket-round">
                        <?php foreach ($round_matches as $match): ?>
                            <div class="bracket-match">
                                <div class="match-number">
                                    Match <?php echo $match['match_number']; ?>
                                </div>
                                
                                <!-- Competitor 1 -->
                                <?php if (isset($match['competitor1']) && $match['competitor1']): ?>
                                    <div class="competitor-card">
                                        <img src="<?php echo getProfilePictureUrl($match['competitor1']['profile_picture_url'] ?? null); ?>" 
                                             alt="Profile" class="competitor-avatar">
                                        <div class="flex-grow-1">
                                            <div class="fw-bold">
                                                <?php echo htmlspecialchars($match['competitor1']['first_name'] . ' ' . $match['competitor1']['last_name']); ?>
                                            </div>
                                            <div class="small text-muted">
                                                <?php 
                                                $entry_id = $match['competitor1']['id'];
                                                $competitor_detail = $competitor_details[$entry_id] ?? null;
                                                echo htmlspecialchars($competitor_detail['academy_name'] ?? 'Unknown Academy'); 
                                                ?>
                                                <?php if ($competitor_detail['logo_url'] ?? null): ?>
                                                    <img src="<?php echo getAcademyLogoUrl($competitor_detail['logo_url']); ?>" 
                                                         alt="Academy" class="academy-logo ms-2">
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </div>
                                <?php else: ?>
                                    <div class="competitor-card tbd">
                                        <div class="text-muted fst-italic">
                                            <?php
                                            // Show advancement info instead of TBD
                                            if ($round_number > 1) {
                                                echo "Winner of Match " . ($match['match_number'] - 1);
                                            } else {
                                                echo "TBD";
                                            }
                                            ?>
                                        </div>
                                    </div>
                                <?php endif; ?>
                                
                                <div class="vs-divider">
                                    <i class="fas fa-sword-cross text-primary"></i> VS <i class="fas fa-sword-cross text-primary"></i>
                                </div>
                                
                                <!-- Competitor 2 -->
                                <?php if (isset($match['competitor2']) && $match['competitor2']): ?>
                                    <div class="competitor-card">
                                        <img src="<?php echo getProfilePictureUrl($match['competitor2']['profile_picture_url'] ?? null); ?>" 
                                             alt="Profile" class="competitor-avatar">
                                        <div class="flex-grow-1">
                                            <div class="fw-bold">
                                                <?php echo htmlspecialchars($match['competitor2']['first_name'] . ' ' . $match['competitor2']['last_name']); ?>
                                            </div>
                                            <div class="small text-muted">
                                                <?php 
                                                $entry_id = $match['competitor2']['id'];
                                                $competitor_detail = $competitor_details[$entry_id] ?? null;
                                                echo htmlspecialchars($competitor_detail['academy_name'] ?? 'Unknown Academy'); 
                                                ?>
                                                <?php if ($competitor_detail['logo_url'] ?? null): ?>
                                                    <img src="<?php echo getAcademyLogoUrl($competitor_detail['logo_url']); ?>" 
                                                         alt="Academy" class="academy-logo ms-2">
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </div>
                                <?php else: ?>
                                    <div class="competitor-card tbd">
                                        <div class="text-muted fst-italic">
                                            <?php
                                            // Show advancement info instead of TBD
                                            if ($round_number > 1) {
                                                echo "Winner of Match " . ($match['match_number'] - 1);
                                            } else {
                                                echo "TBD";
                                            }
                                            ?>
                                        </div>
                                    </div>
                                <?php endif; ?>
                                
                                <!-- Advancement Info -->
                                <div class="advancement-info">
                                    <i class="fas fa-arrow-up me-2"></i>
                                    <?php echo getWinnerAdvancementText($match, $bracket_data, $match_schedule); ?>
                                </div>
                                
                                <!-- Schedule Info if available -->
                                <?php
                                $schedule_match = null;
                                foreach ($match_schedule as $scheduled_match) {
                                    if ($scheduled_match['match_number'] == $match['match_number']) {
                                        $schedule_match = $scheduled_match;
                                        break;
                                    }
                                }
                                ?>
                                <?php if ($schedule_match): ?>
                                    <div class="schedule-info">
                                        <i class="fas fa-clock me-2"></i>
                                        <strong>Estimated Start:</strong> 
                                        <?php echo formatMatchTime($competition['start_time'], $schedule_match['start_time_minutes']); ?>
                                        <?php if ($schedule_match['notes']): ?>
                                            <span class="ms-3">
                                                <i class="fas fa-map-marker-alt me-2"></i>
                                                <strong>Mat:</strong> <?php echo htmlspecialchars($schedule_match['notes']); ?>
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endforeach; ?>
            
            <!-- Tournament Summary -->
            <div class="card mt-4">
                <div class="card-header bg-info text-white">
                    <h5 class="mb-0">
                        <i class="fas fa-chart-bar me-2"></i>Tournament Summary
                    </h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-3">
                            <div class="text-center">
                                <div class="h4 text-primary"><?php echo $bracket_data['rounds']; ?></div>
                                <small class="text-muted">Total Rounds</small>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="text-center">
                                <div class="h4 text-success"><?php echo count($matches); ?></div>
                                <small class="text-muted">Total Matches</small>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="text-center">
                                <div class="h4 text-warning"><?php echo $bracket_data['total_slots']; ?></div>
                                <small class="text-muted">Bracket Slots</small>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="text-center">
                                <div class="h4 text-info"><?php echo count($match_schedule); ?></div>
                                <small class="text-muted">Scheduled Matches</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
