<?php
session_start();
require_once '../db_config.php';

// Check if user is logged in and has admin permissions
if ((!isset($_SESSION["admin_loggedin"]) || $_SESSION["admin_loggedin"] !== true) && 
    (!isset($_SESSION["id"]) || !in_array($_SESSION["role"], ['admin', 'coach']))) {
    header('Location: ../admin/admin_login.html');
    exit();
}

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

// Parse division key for display
$parts = explode('_', $division_key);
$belt_level = $parts[2] ?? 'Unknown';
$age_division = $parts[0] ?? 'Unknown';
$weight_class = $parts[1] ?? 'Unknown';
$gender = $parts[3] ?? 'Unknown';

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

// Function to get match duration based on age division
function getMatchDuration($age_division) {
    $age_division = trim($age_division);
    
    switch ($age_division) {
        case 'Kid 1':
        case 'KID 1':
            return 2; // 2 minutes
        case 'Kid 2':
        case 'KID 2':
            return 2; // 2 minutes
        case 'Kid 3':
        case 'KID 3':
            return 3; // 3 minutes
        case 'Kid 4':
        case 'KID 4':
            return 3; // 3 minutes
        case 'Kid 5':
        case 'KID 5':
            return 4; // 4 minutes
        case 'Kid 6':
        case 'KID 6':
            return 4; // 4 minutes
        case 'Juvenile':
        case 'JUVENILE':
            return 5; // 5 minutes
        case 'Adult':
        case 'ADULT':
        case 'Master':
        case 'MASTER':
            return 5; // 5 minutes
        default:
            return 5; // Default 5 minutes
    }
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

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Enhanced Bracket View - <?php echo htmlspecialchars($competition['name']); ?></title>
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
            margin-bottom: 20px;
            border: 2px solid #dee2e6;
        }
        .bracket-round {
            display: flex;
            flex-direction: column;
            gap: 15px;
        }
        .round-header {
            background: linear-gradient(135deg, #007bff 0%, #0056b3 100%);
            color: white;
            padding: 12px;
            border-radius: 8px;
            margin-bottom: 15px;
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
        .division-header {
            background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
            color: white;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 20px;
        }
        .vs-divider {
            text-align: center;
            margin: 10px 0;
            color: #6c757d;
            font-weight: bold;
        }
        .match-schedule {
            background: #e3f2fd;
            border: 1px solid #bbdefb;
            border-radius: 6px;
            padding: 8px;
            margin-top: 10px;
            font-size: 0.9em;
            text-align: center;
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
        
        .tournament-summary {
            background: linear-gradient(135deg, #007bff 0%, #0056b3 100%);
            color: white;
            padding: 20px;
            border-radius: 8px;
            margin-top: 30px;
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
                <i class="fas fa-trophy me-3"></i><?php echo htmlspecialchars($competition['name']); ?>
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
            <p class="mb-0">Enhanced Tournament Bracket View</p>
        </div>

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
            <?php if (isset($bracket_data['type']) && $bracket_data['type'] === 'double'): ?>
                <!-- Double Elimination Bracket -->
                <div class="row">
                    <!-- Winners Bracket -->
                    <div class="col-md-6">
                        <div class="bracket-section">
                            <div class="bracket-header winners-header">
                                <h4 class="mb-0">
                                    <i class="fas fa-trophy me-2"></i>Winners Bracket
                                </h4>
                                <small class="text-light">Single elimination - lose once and you're out</small>
                            </div>
                            
                            <?php
                            // Group winners matches by round
                            $winners_rounds = [];
                            foreach ($winners_matches as $match) {
                                $round = $match['round'];
                                if (!isset($winners_rounds[$round])) {
                                    $winners_rounds[$round] = [];
                                }
                                $winners_rounds[$round][] = $match;
                            }
                            ksort($winners_rounds);
                            ?>
                            
                            <?php foreach ($winners_rounds as $round_number => $round_matches): ?>
                                <div class="bracket-container">
                                    <div class="round-header">
                                        <h5 class="mb-0">
                                            <i class="fas fa-flag-checkered me-2"></i>
                                            <?php if ($round_number == 1): ?>
                                                First Round
                                            <?php elseif ($round_number == $bracket_data['winners_bracket']['rounds']): ?>
                                                Winners Final
                                            <?php else: ?>
                                                Round <?php echo $round_number; ?>
                                            <?php endif; ?>
                                        </h5>
                                    </div>
                                    
                                    <div class="bracket-round">
                                        <?php foreach ($round_matches as $match): ?>
                                            <div class="bracket-match">
                                                <div class="match-number">
                                                    Match <?php echo $match['match_number'] ?? 'TBD'; ?>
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
                                                            </div>
                                                        </div>
                                                    </div>
                                                <?php else: ?>
                                                    <div class="competitor-card tbd">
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
                                                            <div class="small text-muted">
                                                                <?php 
                                                                $entry_id = $match['competitor2']['id'];
                                                                $competitor_detail = $competitor_details[$entry_id] ?? null;
                                                                echo htmlspecialchars($competitor_detail['academy_name'] ?? 'Unknown Academy'); 
                                                                ?>
                                                            </div>
                                                        </div>
                                                    </div>
                                                <?php else: ?>
                                                    <div class="competitor-card tbd">
                                                        <div class="text-muted fst-italic">TBD</div>
                                                    </div>
                                                <?php endif; ?>
                                                
                                                <!-- Match Schedule Info -->
                                                <?php
                                                $schedule_match = null;
                                                foreach ($match_schedule as $scheduled) {
                                                    if ($scheduled['match_number'] == $match['match_number']) {
                                                        $schedule_match = $scheduled;
                                                        break;
                                                    }
                                                }
                                                ?>
                                                
                                                <?php if ($schedule_match): ?>
                                                    <div class="match-schedule">
                                                        <small class="text-muted">
                                                            <i class="fas fa-clock me-1"></i>
                                                            Start: <?php echo formatMatchTime($competition['start_time'], $schedule_match['start_time_minutes']); ?>
                                                        </small>
                                                    </div>
                                                <?php endif; ?>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    
                    <!-- Losers Bracket -->
                    <div class="col-md-6">
                        <div class="bracket-section">
                            <div class="bracket-header losers-header">
                                <h4 class="mb-0">
                                    <i class="fas fa-redo me-2"></i>Losers Bracket
                                </h4>
                                <small class="text-light">Second chance - lose once more and you're out</small>
                            </div>
                            
                            <?php
                            // Group losers matches by round
                            $losers_rounds = [];
                            foreach ($losers_matches as $match) {
                                $round = $match['round'];
                                if (!isset($losers_rounds[$round])) {
                                    $losers_rounds[$round] = [];
                                }
                                $losers_rounds[$round][] = $match;
                            }
                            ksort($losers_rounds);
                            ?>
                            
                            <?php foreach ($losers_rounds as $round_number => $round_matches): ?>
                                <div class="bracket-container">
                                    <div class="round-header">
                                        <h5 class="mb-0">
                                            <i class="fas fa-flag-checkered me-2"></i>
                                            <?php 
                                            $round_name = str_replace('losers_', '', $round_number);
                                            if ($round_name == 1): 
                                                echo "Losers Round 1";
                                            elseif ($round_name == $bracket_data['losers_bracket']['rounds']):
                                                echo "Losers Final";
                                            else:
                                                echo "Losers Round " . $round_name;
                                            endif; 
                                            ?>
                                        </h5>
                                    </div>
                                    
                                    <div class="bracket-round">
                                        <?php foreach ($round_matches as $match): ?>
                                            <div class="bracket-match">
                                                <div class="match-number">
                                                    Match <?php echo $match['match_number'] ?? 'TBD'; ?>
                                                </div>
                                                
                                                <!-- Competitor 1 -->
                                                <div class="competitor-card tbd">
                                                    <div class="text-muted fst-italic">
                                                        Loser from Winners Bracket
                                                    </div>
                                                </div>
                                                
                                                <div class="vs-divider">VS</div>
                                                
                                                <!-- Competitor 2 -->
                                                <div class="competitor-card tbd">
                                                    <div class="text-muted fst-italic">
                                                        Loser from Winners Bracket
                                                    </div>
                                                </div>
                                                
                                                <!-- Match Schedule Info -->
                                                <?php
                                                $schedule_match = null;
                                                foreach ($match_schedule as $scheduled) {
                                                    if ($scheduled['match_number'] == $match['match_number']) {
                                                        $schedule_match = $scheduled;
                                                        break;
                                                    }
                                                }
                                                ?>
                                                
                                                <?php if ($schedule_match): ?>
                                                    <div class="match-schedule">
                                                        <small class="text-muted">
                                                            <i class="fas fa-clock me-1"></i>
                                                            Start: <?php echo formatMatchTime($competition['start_time'], $schedule_match['start_time_minutes']); ?>
                                                        </small>
                                                    </div>
                                                <?php endif; ?>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
                
                <!-- Final Match -->
                <?php if ($final_match): ?>
                    <div class="bracket-section mt-4">
                        <div class="bracket-header final-header">
                            <h4 class="mb-0">
                                <i class="fas fa-crown me-2"></i>Grand Final
                            </h4>
                            <small class="text-light">Winners Bracket Champion vs Losers Bracket Champion</small>
                        </div>
                        
                        <div class="bracket-container">
                            <div class="bracket-match final-match">
                                <div class="match-number">
                                    Match <?php echo $final_match['match_number'] ?? 'TBD'; ?>
                                </div>
                                
                                <div class="competitor-card tbd">
                                    <div class="text-muted fst-italic">Winners Bracket Champion</div>
                                </div>
                                
                                <div class="vs-divider">VS</div>
                                
                                <div class="competitor-card tbd">
                                    <div class="text-muted fst-italic">Losers Bracket Champion</div>
                                </div>
                                
                                <!-- Match Schedule Info -->
                                <?php
                                $schedule_match = null;
                                foreach ($match_schedule as $scheduled) {
                                    if ($scheduled['match_number'] == $final_match['match_number']) {
                                        $schedule_match = $scheduled;
                                        break;
                                    }
                                }
                                ?>
                                
                                <?php if ($schedule_match): ?>
                                    <div class="match-schedule">
                                        <small class="text-muted">
                                            <i class="fas fa-clock me-1"></i>
                                            Start: <?php echo formatMatchTime($competition['start_time'], $schedule_match['start_time_minutes']); ?>
                                        </small>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
                
            <?php else: ?>
                <!-- Single Elimination Bracket -->
                <?php
                // Group matches by round
                $rounds = [];
                foreach ($winners_matches as $match) {
                    $round = $match['round'];
                    if (!isset($rounds[$round])) {
                        $rounds[$round] = [];
                    }
                    $rounds[$round][] = $match;
                }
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
                                        Match <?php echo $match['match_number'] ?? 'TBD'; ?>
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
                                                </div>
                                            </div>
                                        </div>
                                    <?php else: ?>
                                        <div class="competitor-card tbd">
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
                                                <div class="small text-muted">
                                                    <?php 
                                                    $entry_id = $match['competitor2']['id'];
                                                    $competitor_detail = $competitor_details[$entry_id] ?? null;
                                                    echo htmlspecialchars($competitor_detail['academy_name'] ?? 'Unknown Academy'); 
                                                    ?>
                                                </div>
                                            </div>
                                        </div>
                                    <?php else: ?>
                                        <div class="competitor-card tbd">
                                            <div class="text-muted fst-italic">TBD</div>
                                        </div>
                                    <?php endif; ?>
                                    
                                    <!-- Match Schedule Info -->
                                    <?php
                                    $schedule_match = null;
                                    foreach ($match_schedule as $scheduled) {
                                        if ($scheduled['match_number'] == $match['match_number']) {
                                            $schedule_match = $scheduled;
                                            break;
                                        }
                                    }
                                    ?>
                                    
                                    <?php if ($schedule_match): ?>
                                        <div class="match-schedule">
                                            <small class="text-muted">
                                                <i class="fas fa-clock me-1"></i>
                                                Start: <?php echo formatMatchTime($competition['start_time'], $schedule_match['start_time_minutes']); ?>
                                            </small>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
            
            <!-- Tournament Summary -->
            <div class="tournament-summary">
                <h4 class="mb-3">
                    <i class="fas fa-chart-bar me-2"></i>Tournament Summary
                </h4>
                <div class="row text-center">
                    <div class="col-md-3">
                        <div class="h5 mb-1"><?php echo $bracket_data['rounds'] ?? 'N/A'; ?></div>
                        <div class="small">Total Rounds</div>
                    </div>
                    <div class="col-md-3">
                        <div class="h5 mb-1"><?php echo count($winners_matches) + count($losers_matches) + ($final_match ? 1 : 0); ?></div>
                        <div class="small">Total Matches</div>
                    </div>
                    <div class="col-md-3">
                        <div class="h5 mb-1"><?php echo $bracket_data['total_slots'] ?? 'N/A'; ?></div>
                        <div class="small">Bracket Slots</div>
                    </div>
                    <div class="col-md-3">
                        <div class="h5 mb-1"><?php echo count($match_schedule); ?></div>
                        <div class="small">Scheduled Matches</div>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
