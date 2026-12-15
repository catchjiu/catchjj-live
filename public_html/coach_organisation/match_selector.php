<?php
session_start();
require_once '../db_config.php';

// Check if user is logged in and has admin permissions
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: ../admin/admin_login.html');
    exit();
}

$admin_id = $_SESSION['admin_id'] ?? $_SESSION['id'] ?? 0;
$competition_id = $_GET['competition_id'] ?? null;

// Get competition details
$competition = null;
if ($competition_id) {
    $stmt = $link->prepare("SELECT id, name, date, location, status, start_time FROM competitions WHERE id = ?");
    $stmt->bind_param("i", $competition_id);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result->num_rows > 0) {
        $competition = $result->fetch_assoc();
    }
}

// Get all matches for the competition
$matches = [];
if ($competition_id) {
    $stmt = $link->prepare("
        SELECT 
            cms.*,
            c.name as competition_name,
            c.date as competition_date
        FROM competition_match_schedule cms
        JOIN competitions c ON cms.competition_id = c.id
        WHERE cms.competition_id = ?
        ORDER BY cms.start_time_minutes ASC, cms.match_number ASC
    ");
    $stmt->bind_param("i", $competition_id);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $matches[] = $row;
    }
}

// Get competitor details for all matches
$competitor_details = [];
if (!empty($matches)) {
    $competitor_ids = [];
    foreach ($matches as $match) {
        if ($match['competitor1_id']) $competitor_ids[] = $match['competitor1_id'];
        if ($match['competitor2_id']) $competitor_ids[] = $match['competitor2_id'];
    }
    
    if (!empty($competitor_ids)) {
        $placeholders = str_repeat('?,', count($competitor_ids) - 1) . '?';
        $stmt = $link->prepare("
            SELECT 
                ce.id, ce.user_id, ce.belt_level, ce.age_division, ce.weight_class, ce.gender,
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

// Get match duration based on age division
function getMatchDuration($age_division) {
    $age_division = trim($age_division);
    
    switch ($age_division) {
        case 'Kid 1':
        case 'KID 1':
        case 'kid 1':
            return 2;
        case 'Kid 2':
        case 'KID 2':
        case 'kid 2':
            return 2;
        case 'Kid 3':
        case 'KID 3':
        case 'kid 3':
            return 3;
        case 'Kid 4':
        case 'KID 4':
        case 'kid 4':
            return 4;
        case 'Kid 5':
        case 'KID 5':
        case 'kid 5':
            return 4;
        case 'Kid 6':
        case 'KID 6':
        case 'kid 6':
            return 4;
        default:
            return 5; // Default for adult divisions
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Match Selector - <?php echo htmlspecialchars($competition['name'] ?? 'Competition'); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        :root {
            --primary-blue: #1e40af;
            --secondary-blue: #3b82f6;
            --accent-blue: #60a5fa;
            --dark-blue: #1e3a8a;
            --light-blue: #dbeafe;
            --success-green: #10b981;
            --warning-yellow: #f59e0b;
            --danger-red: #ef4444;
            --neutral-gray: #6b7280;
            --light-gray: #f3f4f6;
        }

        body {
            background: linear-gradient(135deg, var(--primary-blue) 0%, var(--dark-blue) 100%);
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            min-height: 100vh;
        }

        .hero-section {
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(10px);
            padding: 3rem 0;
            margin-bottom: 2rem;
        }

        .match-card {
            background: rgba(255, 255, 255, 0.95);
            border-radius: 20px;
            padding: 25px;
            margin-bottom: 20px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
            backdrop-filter: blur(10px);
            border: 2px solid transparent;
            transition: all 0.3s ease;
            cursor: pointer;
        }

        .match-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.3);
            border-color: var(--accent-blue);
        }

        .match-card.current {
            border-color: var(--success-green);
            background: rgba(16, 185, 129, 0.1);
        }

        .match-card.completed {
            border-color: var(--neutral-gray);
            background: rgba(107, 114, 128, 0.1);
            opacity: 0.7;
        }

        .match-header {
            display: flex;
            justify-content: between;
            align-items: center;
            margin-bottom: 20px;
        }

        .match-number {
            background: var(--primary-blue);
            color: white;
            padding: 8px 16px;
            border-radius: 20px;
            font-weight: bold;
            font-size: 1.1rem;
        }

        .match-status {
            padding: 6px 12px;
            border-radius: 15px;
            font-size: 0.9rem;
            font-weight: bold;
            color: white;
        }

        .match-status.current { background: var(--success-green); }
        .match-status.completed { background: var(--neutral-gray); }
        .match-status.upcoming { background: var(--warning-yellow); }

        .athletes-container {
            display: grid;
            grid-template-columns: 1fr auto 1fr;
            gap: 20px;
            align-items: center;
        }

        .athlete-info {
            text-align: center;
            padding: 15px;
            border-radius: 15px;
            background: var(--light-gray);
        }

        .athlete-photo {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            object-fit: cover;
            border: 3px solid var(--primary-blue);
            margin: 0 auto 10px;
            display: block;
        }

        .athlete-name {
            font-weight: bold;
            color: var(--dark-blue);
            margin-bottom: 5px;
            font-size: 1rem;
        }

        .athlete-academy {
            font-size: 0.8rem;
            color: var(--neutral-gray);
            margin-bottom: 5px;
        }

        .athlete-details {
            font-size: 0.7rem;
            color: var(--neutral-gray);
            background: white;
            padding: 4px 8px;
            border-radius: 10px;
        }

        .vs-divider {
            text-align: center;
            font-size: 1.5rem;
            font-weight: bold;
            color: var(--primary-blue);
        }

        .match-details {
            margin-top: 20px;
            padding-top: 20px;
            border-top: 1px solid var(--light-gray);
        }

        .detail-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 8px;
            font-size: 0.9rem;
        }

        .detail-label {
            color: var(--neutral-gray);
            font-weight: 500;
        }

        .detail-value {
            color: var(--dark-blue);
            font-weight: bold;
        }

        .action-buttons {
            margin-top: 20px;
            display: flex;
            gap: 10px;
            justify-content: center;
        }

        .btn-score {
            background: var(--success-green);
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 10px;
            font-weight: bold;
            transition: all 0.3s ease;
        }

        .btn-score:hover {
            background: #059669;
            transform: translateY(-2px);
            color: white;
        }

        .btn-view {
            background: var(--primary-blue);
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 10px;
            font-weight: bold;
            transition: all 0.3s ease;
        }

        .btn-view:hover {
            background: var(--dark-blue);
            transform: translateY(-2px);
            color: white;
        }

        .filters-section {
            background: rgba(255, 255, 255, 0.95);
            border-radius: 20px;
            padding: 25px;
            margin-bottom: 30px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
            backdrop-filter: blur(10px);
        }

        .filter-group {
            display: flex;
            gap: 15px;
            align-items: center;
            flex-wrap: wrap;
        }

        .filter-label {
            font-weight: bold;
            color: var(--dark-blue);
            margin-bottom: 0;
        }

        .filter-select {
            border: 2px solid var(--light-gray);
            border-radius: 10px;
            padding: 8px 15px;
            background: white;
            color: var(--dark-blue);
            font-weight: 500;
        }

        .filter-select:focus {
            border-color: var(--primary-blue);
            outline: none;
            box-shadow: 0 0 0 3px rgba(30, 64, 175, 0.1);
        }

        .stats-cards {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: rgba(255, 255, 255, 0.95);
            border-radius: 15px;
            padding: 20px;
            text-align: center;
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.15);
            backdrop-filter: blur(10px);
        }

        .stat-number {
            font-size: 2.5rem;
            font-weight: bold;
            color: var(--primary-blue);
            margin-bottom: 5px;
        }

        .stat-label {
            color: var(--neutral-gray);
            font-weight: 500;
        }

        @media (max-width: 768px) {
            .athletes-container {
                grid-template-columns: 1fr;
                gap: 15px;
            }
            
            .vs-divider {
                order: -1;
                margin-bottom: 15px;
            }
            
            .filter-group {
                flex-direction: column;
                align-items: stretch;
            }
        }
    </style>
</head>
<body>
    <!-- Hero Section -->
    <div class="hero-section">
        <div class="container text-center text-white">
            <h1 class="display-4 mb-3">
                <i class="fas fa-fist-raised me-3"></i>Match Selector
            </h1>
            <p class="lead">Select a match to score using the BJJ Scoreboard</p>
            <?php if ($competition): ?>
                <div class="mt-3">
                    <h3><?php echo htmlspecialchars($competition['name']); ?></h3>
                    <p class="mb-0">
                        <i class="fas fa-calendar me-2"></i>
                        <?php echo date('F j, Y', strtotime($competition['date'])); ?>
                        <i class="fas fa-map-marker-alt ms-3 me-2"></i>
                        <?php echo htmlspecialchars($competition['location']); ?>
                    </p>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="container">
        <!-- Statistics Cards -->
        <div class="stats-cards">
            <div class="stat-card">
                <div class="stat-number"><?php echo count($matches); ?></div>
                <div class="stat-label">Total Matches</div>
            </div>
            <div class="stat-card">
                <div class="stat-number">
                    <?php echo count(array_filter($matches, function($m) { return $m['competitor1_id'] && $m['competitor2_id']; })); ?>
                </div>
                <div class="stat-label">Ready to Score</div>
            </div>
            <div class="stat-card">
                <div class="stat-number">
                    <?php echo count(array_filter($matches, function($m) { return !$m['competitor1_id'] || !$m['competitor2_id']; })); ?>
                </div>
                <div class="stat-label">Byes/Incomplete</div>
            </div>
        </div>

        <!-- Filters Section -->
        <div class="filters-section">
            <h4 class="mb-3">
                <i class="fas fa-filter me-2"></i>Filter Matches
            </h4>
            <div class="filter-group">
                <div>
                    <label class="filter-label">Division:</label>
                    <select class="filter-select" id="divisionFilter">
                        <option value="">All Divisions</option>
                        <?php
                        $divisions = array_unique(array_column($matches, 'division_key'));
                        foreach ($divisions as $division) {
                            echo '<option value="' . htmlspecialchars($division) . '">' . htmlspecialchars($division) . '</option>';
                        }
                        ?>
                    </select>
                </div>
                <div>
                    <label class="filter-label">Status:</label>
                    <select class="filter-select" id="statusFilter">
                        <option value="">All Status</option>
                        <option value="ready">Ready to Score</option>
                        <option value="incomplete">Incomplete</option>
                    </select>
                </div>
                <div>
                    <label class="filter-label">Search:</label>
                    <input type="text" class="filter-select" id="searchFilter" placeholder="Search athletes...">
                </div>
            </div>
        </div>

        <!-- Matches List -->
        <div id="matchesList">
            <?php if (empty($matches)): ?>
                <div class="text-center text-white py-5">
                    <i class="fas fa-exclamation-triangle fa-3x mb-3"></i>
                    <h3>No Matches Found</h3>
                    <p>This competition doesn't have any matches scheduled yet.</p>
                    <a href="competition_planner.php" class="btn btn-primary">
                        <i class="fas fa-arrow-left me-2"></i>Back to Competition Planner
                    </a>
                </div>
            <?php else: ?>
                <?php foreach ($matches as $match): ?>
                    <?php
                    $competitor1 = $match['competitor1_id'] ? ($competitor_details[$match['competitor1_id']] ?? null) : null;
                    $competitor2 = $match['competitor2_id'] ? ($competitor_details[$match['competitor2_id']] ?? null) : null;
                    $isComplete = $competitor1 && $competitor2;
                    $matchDuration = $competitor1 ? getMatchDuration($competitor1['age_division']) : 5;
                    ?>
                    <div class="match-card <?php echo $isComplete ? 'ready' : 'incomplete'; ?>" 
                         data-division="<?php echo htmlspecialchars($match['division_key']); ?>"
                         data-status="<?php echo $isComplete ? 'ready' : 'incomplete'; ?>"
                         data-competitor1="<?php echo $competitor1 ? htmlspecialchars($competitor1['first_name'] . ' ' . $competitor1['last_name']) : ''; ?>"
                         data-competitor2="<?php echo $competitor2 ? htmlspecialchars($competitor2['first_name'] . ' ' . $competitor2['last_name']) : ''; ?>">
                        
                        <div class="match-header">
                            <div class="match-number">
                                Match #<?php echo htmlspecialchars($match['match_number']); ?>
                            </div>
                            <div class="match-status <?php echo $isComplete ? 'ready' : 'incomplete'; ?>">
                                <?php echo $isComplete ? 'Ready' : 'Incomplete'; ?>
                            </div>
                        </div>

                        <div class="athletes-container">
                            <!-- Athlete 1 -->
                            <div class="athlete-info">
                                <?php if ($competitor1): ?>
                                    <img src="<?php echo $competitor1['profile_picture_url'] ? '../uploads/profile_pictures/' . $competitor1['profile_picture_url'] : '../uploads/profile_pictures/default.jpg'; ?>" 
                                         alt="Athlete 1" class="athlete-photo" onerror="this.src='../uploads/profile_pictures/default.jpg'">
                                    <div class="athlete-name"><?php echo htmlspecialchars($competitor1['first_name'] . ' ' . $competitor1['last_name']); ?></div>
                                    <div class="athlete-academy"><?php echo htmlspecialchars($competitor1['academy_name'] ?? 'Unknown Academy'); ?></div>
                                    <div class="athlete-details">
                                        <?php echo htmlspecialchars($competitor1['belt_level'] ?? 'N/A'); ?> • 
                                        <?php echo htmlspecialchars($competitor1['age_division'] ?? 'N/A'); ?>
                                    </div>
                                <?php else: ?>
                                    <div class="athlete-photo" style="background: var(--light-gray); display: flex; align-items: center; justify-content: center;">
                                        <i class="fas fa-user fa-2x text-muted"></i>
                                    </div>
                                    <div class="athlete-name">No Athlete</div>
                                    <div class="athlete-academy">Bye or TBD</div>
                                <?php endif; ?>
                            </div>

                            <!-- VS Divider -->
                            <div class="vs-divider">
                                <i class="fas fa-sword-cross"></i>
                            </div>

                            <!-- Athlete 2 -->
                            <div class="athlete-info">
                                <?php if ($competitor2): ?>
                                    <img src="<?php echo $competitor2['profile_picture_url'] ? '../uploads/profile_pictures/' . $competitor2['profile_picture_url'] : '../uploads/profile_pictures/default.jpg'; ?>" 
                                         alt="Athlete 2" class="athlete-photo" onerror="this.src='../uploads/profile_pictures/default.jpg'">
                                    <div class="athlete-name"><?php echo htmlspecialchars($competitor2['first_name'] . ' ' . $competitor2['last_name']); ?></div>
                                    <div class="athlete-academy"><?php echo htmlspecialchars($competitor2['academy_name'] ?? 'Unknown Academy'); ?></div>
                                    <div class="athlete-details">
                                        <?php echo htmlspecialchars($competitor2['belt_level'] ?? 'N/A'); ?> • 
                                        <?php echo htmlspecialchars($competitor2['age_division'] ?? 'N/A'); ?>
                                    </div>
                                <?php else: ?>
                                    <div class="athlete-photo" style="background: var(--light-gray); display: flex; align-items: center; justify-content: center;">
                                        <i class="fas fa-user fa-2x text-muted"></i>
                                    </div>
                                    <div class="athlete-name">No Athlete</div>
                                    <div class="athlete-academy">Bye or TBD</div>
                                <?php endif; ?>
                            </div>
                        </div>

                        <div class="match-details">
                            <div class="detail-row">
                                <span class="detail-label">Division:</span>
                                <span class="detail-value"><?php echo htmlspecialchars($match['division_key']); ?></span>
                            </div>
                            <div class="detail-row">
                                <span class="detail-label">Round:</span>
                                <span class="detail-value"><?php echo htmlspecialchars($match['round_number']); ?></span>
                            </div>
                            <div class="detail-row">
                                <span class="detail-label">Duration:</span>
                                <span class="detail-value"><?php echo $matchDuration; ?> minutes</span>
                            </div>
                            <div class="detail-row">
                                <span class="detail-label">Start Time:</span>
                                <span class="detail-value">
                                    <?php 
                                    if ($match['start_time_minutes'] >= 0) {
                                        $hours = floor($match['start_time_minutes'] / 60);
                                        $minutes = $match['start_time_minutes'] % 60;
                                        echo sprintf('%02d:%02d', $hours, $minutes);
                                    } else {
                                        echo 'TBD';
                                    }
                                    ?>
                                </span>
                            </div>
                        </div>

                        <?php if ($isComplete): ?>
                            <div class="action-buttons">
                                <a href="bjj_scoreboard.php?competition_id=<?php echo $competition_id; ?>&match_id=<?php echo $match['id']; ?>" 
                                   class="btn btn-score">
                                    <i class="fas fa-play me-2"></i>Start Scoring
                                </a>
                                <a href="view_brackets.php?competition_id=<?php echo $competition_id; ?>" 
                                   class="btn btn-view">
                                    <i class="fas fa-eye me-2"></i>View Brackets
                                </a>
                            </div>
                        <?php else: ?>
                            <div class="action-buttons">
                                <span class="text-muted">
                                    <i class="fas fa-info-circle me-2"></i>Match not ready for scoring
                                </span>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <!-- Back Button -->
        <div class="text-center py-4">
            <a href="competition_planner.php" class="btn btn-outline-light btn-lg">
                <i class="fas fa-arrow-left me-2"></i>Back to Competition Planner
            </a>
        </div>
    </div>

    <script>
        // Filter functionality
        document.addEventListener('DOMContentLoaded', function() {
            const divisionFilter = document.getElementById('divisionFilter');
            const statusFilter = document.getElementById('statusFilter');
            const searchFilter = document.getElementById('searchFilter');
            const matchesList = document.getElementById('matchesList');

            function filterMatches() {
                const divisionValue = divisionFilter.value.toLowerCase();
                const statusValue = statusFilter.value.toLowerCase();
                const searchValue = searchFilter.value.toLowerCase();

                const matchCards = document.querySelectorAll('.match-card');
                
                matchCards.forEach(card => {
                    const division = card.dataset.division.toLowerCase();
                    const status = card.dataset.status.toLowerCase();
                    const competitor1 = card.dataset.competitor1.toLowerCase();
                    const competitor2 = card.dataset.competitor2.toLowerCase();

                    const divisionMatch = !divisionValue || division.includes(divisionValue);
                    const statusMatch = !statusValue || status === statusValue;
                    const searchMatch = !searchValue || 
                        competitor1.includes(searchValue) || 
                        competitor2.includes(searchValue);

                    if (divisionMatch && statusMatch && searchMatch) {
                        card.style.display = 'block';
                    } else {
                        card.style.display = 'none';
                    }
                });
            }

            // Add event listeners
            divisionFilter.addEventListener('change', filterMatches);
            statusFilter.addEventListener('change', filterMatches);
            searchFilter.addEventListener('input', filterMatches);

            // Add click functionality to match cards
            document.querySelectorAll('.match-card.ready').forEach(card => {
                card.addEventListener('click', function(e) {
                    // Don't trigger if clicking on buttons
                    if (e.target.tagName === 'A' || e.target.tagName === 'BUTTON' || 
                        e.target.closest('.action-buttons')) {
                        return;
                    }
                    
                    // Find the start scoring button and click it
                    const startButton = card.querySelector('.btn-score');
                    if (startButton) {
                        startButton.click();
                    }
                });
            });
        });
    </script>
</body>
</html>
