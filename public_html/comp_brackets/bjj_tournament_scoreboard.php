<?php
require_once '../db_config.php';

// Get current match details
$current_match = null;
$next_match = null;

try {
    // Get current in-progress match
    $stmt = $pdo->prepare("
        SELECT * FROM tournament_matches 
        WHERE status = 'in_progress' 
        ORDER BY match_number ASC 
        LIMIT 1
    ");
    $stmt->execute();
    $current_match = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // If no in-progress match, get next pending match
    if (!$current_match) {
        $stmt = $pdo->prepare("
            SELECT * FROM tournament_matches 
            WHERE status = 'pending' 
            ORDER BY match_number ASC 
            LIMIT 1
        ");
        $stmt->execute();
        $current_match = $stmt->fetch(PDO::FETCH_ASSOC);
    }
    
    // Get next match after current
    if ($current_match) {
        $stmt = $pdo->prepare("
            SELECT * FROM tournament_matches 
            WHERE match_number > ? 
            ORDER BY match_number ASC 
            LIMIT 1
        ");
        $stmt->execute([$current_match['match_number']]);
        $next_match = $stmt->fetch(PDO::FETCH_ASSOC);
    }
    
} catch (PDOException $e) {
    $error = "Database error: " . $e->getMessage();
}

// Handle match actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $match_number = $_POST['match_number'] ?? '';
    
    try {
        if ($action === 'start_match') {
            $stmt = $pdo->prepare("UPDATE tournament_matches SET status = 'in_progress' WHERE match_number = ?");
            $stmt->execute([$match_number]);
            header('Location: bjj_tournament_scoreboard.php');
            exit();
        } elseif ($action === 'select_winner') {
            $winner = $_POST['winner'] ?? '';
            $stmt = $pdo->prepare("
                UPDATE tournament_matches 
                SET status = 'completed', winner = ?, updated_at = CURRENT_TIMESTAMP 
                WHERE match_number = ?
            ");
            $stmt->execute([$winner, $match_number]);
            
            // Create match result record
            $stmt = $pdo->prepare("
                INSERT INTO match_results (match_id, final_winner) 
                SELECT id, ? FROM tournament_matches WHERE match_number = ?
                ON DUPLICATE KEY UPDATE final_winner = ?
            ");
            $stmt->execute([$winner, $match_number, $winner]);
            
            // Update dependent matches
            updateDependentMatches($pdo, $match_number, $winner);
            
            header('Location: bjj_tournament_scoreboard.php');
            exit();
        }
    } catch (PDOException $e) {
        $error = "Error updating match: " . $e->getMessage();
    }
}

function updateDependentMatches($pdo, $completedMatchNumber, $winner) {
    // Find matches that reference this completed match
    $dependentPatterns = [
        "(Winner of Match $completedMatchNumber)",
        "Winner of Match $completedMatchNumber",
        "Winner of QF$completedMatchNumber",
        "Winner of SF$completedMatchNumber",
        "Loser of Match $completedMatchNumber",
        "Loser of SF$completedMatchNumber"
    ];
    
    foreach ($dependentPatterns as $pattern) {
        // Update competitor1 if it matches the pattern
        $sql1 = "UPDATE tournament_matches SET competitor1 = ? WHERE competitor1 = ?";
        $stmt1 = $pdo->prepare($sql1);
        $stmt1->execute([$winner, $pattern]);
        
        // Update competitor2 if it matches the pattern
        $sql2 = "UPDATE tournament_matches SET competitor2 = ? WHERE competitor2 = ?";
        $stmt2 = $pdo->prepare($sql2);
        $stmt2->execute([$winner, $pattern]);
    }
    
    // Special handling for specific match patterns
    if ($completedMatchNumber == 3) {
        $sql = "UPDATE tournament_matches SET competitor2 = ? WHERE match_number = 11";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$winner]);
    }
    
    if ($completedMatchNumber == 8) {
        $sql = "UPDATE tournament_matches SET competitor1 = ? WHERE match_number = 32";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$winner]);
    }
    
    if ($completedMatchNumber == 14) {
        $sql = "UPDATE tournament_matches SET competitor2 = ? WHERE match_number = 32";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$winner]);
    }
    
    if ($completedMatchNumber == 20) {
        $sql = "UPDATE tournament_matches SET competitor2 = ? WHERE match_number = 28";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$winner]);
    }
}

// Get match duration based on age division
function getMatchDuration($division_name) {
    if (strpos($division_name, 'KID 2') !== false) return 2;
    if (strpos($division_name, 'KID 3') !== false) return 3;
    if (strpos($division_name, 'KID 4') !== false) return 4;
    if (strpos($division_name, 'KID 5') !== false) return 4;
    if (strpos($division_name, 'KID 6') !== false) return 5;
    if (strpos($division_name, 'JUVENILE') !== false) return 5;
    if (strpos($division_name, 'ADULT') !== false) return 5;
    if (strpos($division_name, 'MASTER') !== false) return 5;
    return 5; // Default
}

$match_duration = $current_match ? getMatchDuration($current_match['division_name']) : 5;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BJJ Tournament Scoreboard - Catch Invitational</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        body {
            margin: 0;
            padding: 0;
            font-family: 'Arial', sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            overflow: hidden;
        }

        .scoreboard-container {
            height: 100vh;
            display: flex;
            flex-direction: column;
        }

        .user-header {
            background: rgba(0, 0, 0, 0.3);
            padding: 20px;
            text-align: center;
            border-bottom: 2px solid rgba(255, 255, 255, 0.2);
        }

        .user-header h2 {
            font-size: 2rem;
            margin: 0;
            color: #fff;
        }

        .user-content {
            flex: 1;
            padding: 20px;
            padding-left: 240px; /* Account for fixed timer controls */
            overflow-y: auto;
        }

        .match-info {
            background: rgba(255, 255, 255, 0.1);
            padding: 20px;
            border-radius: 15px;
            margin-bottom: 20px;
            text-align: center;
        }

        .match-info h3 {
            color: #fff;
            margin-bottom: 10px;
        }

        .match-info p {
            color: #ddd;
            margin: 5px 0;
        }

        .scoring-section {
            background: rgba(255, 255, 255, 0.1);
            padding: 20px;
            border-radius: 15px;
            margin-bottom: 20px;
        }

        .scoring-section.competitor-green {
            background: linear-gradient(135deg, rgba(39, 174, 96, 0.2), rgba(46, 204, 113, 0.1));
            border: 2px solid rgba(39, 174, 96, 0.5);
        }

        .scoring-section.competitor-yellow {
            background: linear-gradient(135deg, rgba(241, 196, 15, 0.2), rgba(255, 193, 7, 0.1));
            border: 2px solid rgba(241, 196, 15, 0.5);
        }

        .scoring-section h4 {
            color: #fff;
            margin-bottom: 15px;
            text-align: center;
        }

        .scoring-section.competitor-green h4 {
            color: #27ae60;
            font-weight: bold;
            text-shadow: 1px 1px 2px rgba(0,0,0,0.3);
        }

        .scoring-section.competitor-yellow h4 {
            color: #f1c40f;
            font-weight: bold;
            text-shadow: 1px 1px 2px rgba(0,0,0,0.3);
        }

        .current-scores {
            display: flex;
            justify-content: space-around;
            margin-bottom: 20px;
            padding: 15px;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 10px;
            border: 2px solid rgba(255, 255, 255, 0.2);
        }

        .score-display {
            text-align: center;
        }

        .score-label {
            display: block;
            font-size: 0.9rem;
            color: #fff;
            margin-bottom: 5px;
            font-weight: bold;
        }

        .score-value {
            display: block;
            font-size: 2.5rem;
            font-weight: bold;
            color: #fff;
            text-shadow: 2px 2px 4px rgba(0,0,0,0.5);
        }

        .competitor-green .score-value {
            color: #27ae60;
        }

        .competitor-yellow .score-value {
            color: #f1c40f;
        }

        .score-buttons {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 10px;
            margin-bottom: 15px;
        }

        .score-btn {
            padding: 8px 12px;
            font-size: 1rem;
            font-weight: bold;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.3s ease;
            color: #fff;
        }

        .score-btn.points-2 { background: #28a745; }
        .score-btn.points-3 { background: #ffc107; }
        .score-btn.points-4 { background: #dc3545; }
        .score-btn.penalty { background: #6f42c1; }
        .score-btn.correction { background: #fd7e14; }

        .score-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.3);
        }

        .correction-buttons {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 10px;
            margin-bottom: 15px;
        }

        .timer-controls-top {
            background: rgba(255, 255, 255, 0.1);
            padding: 15px;
            border-radius: 15px;
            margin-bottom: 20px;
            text-align: center;
            position: fixed;
            top: 20px;
            left: 20px;
            width: 200px;
            z-index: 1000;
        }

        .timer-controls-top h4 {
            color: #fff;
            margin-bottom: 10px;
            font-size: 1rem;
        }

        .timer-buttons {
            display: flex;
            gap: 8px;
            justify-content: center;
            margin-bottom: 10px;
        }

        .timer-controls {
            background: rgba(255, 255, 255, 0.1);
            padding: 20px;
            border-radius: 15px;
            margin-bottom: 20px;
            text-align: center;
        }

        .timer-controls h4 {
            color: #fff;
            margin-bottom: 15px;
        }

        .control-btn {
            padding: 8px 12px;
            font-size: 0.9rem;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            transition: all 0.3s ease;
            color: #fff;
            font-weight: bold;
        }

        .control-btn.start { background: #28a745; }
        .control-btn.pause { background: #ffc107; }
        .control-btn.reset { background: #6c757d; }
        .control-btn.end-early { background: #dc3545; }

        .control-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.3);
        }

        .time-display {
            font-size: 2rem;
            font-weight: bold;
            color: #ffff00;
            text-shadow: 0 0 10px #ffff00;
        }

        .match-controls {
            background: rgba(255, 255, 255, 0.1);
            padding: 20px;
            border-radius: 15px;
            text-align: center;
        }

        .match-controls h4 {
            color: #fff;
            margin-bottom: 15px;
        }

        .match-btn {
            padding: 15px 25px;
            font-size: 1.1rem;
            border: none;
            border-radius: 10px;
            cursor: pointer;
            transition: all 0.3s ease;
            color: #fff;
            font-weight: bold;
            margin: 0 10px;
        }

        .match-btn.undo { background: #6c757d; }
        .match-btn.new-match { background: #17a2b8; }
        .match-btn.athlete-window { background: #fd7e14; }

        .match-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.3);
        }

        .winner-dialog, .early-end-dialog {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.8);
            z-index: 1000;
        }

        .dialog-content {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            background: #fff;
            padding: 30px;
            border-radius: 15px;
            text-align: center;
            max-width: 500px;
            width: 90%;
        }

        .dialog-content h3 {
            color: #333;
            margin-bottom: 20px;
        }

        .dialog-buttons {
            display: flex;
            gap: 10px;
            justify-content: center;
            margin-top: 20px;
        }

        .btn-primary {
            padding: 12px 20px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-weight: bold;
            color: #fff;
            background: #007bff;
        }

        .btn-secondary {
            padding: 12px 20px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-weight: bold;
            color: #fff;
            background: #6c757d;
        }

        .athlete-selection {
            margin-bottom: 20px;
        }

        .athlete-selection label {
            display: block;
            margin-bottom: 10px;
            color: #333;
            font-weight: bold;
        }

        .athlete-selection select {
            width: 100%;
            padding: 10px;
            border: 2px solid #ddd;
            border-radius: 8px;
            font-size: 1rem;
        }

        .score-animation {
            position: absolute;
            font-size: 3rem;
            font-weight: bold;
            color: #00ff00;
            text-shadow: 0 0 20px #00ff00;
            pointer-events: none;
            z-index: 100;
            animation: scoreFloat 1s ease-out forwards;
        }

        @keyframes scoreFloat {
            0% {
                opacity: 1;
                transform: translateY(0) scale(1);
            }
            100% {
                opacity: 0;
                transform: translateY(-50px) scale(1.2);
            }
        }

        .correction-animation {
            color: #ffff00;
            text-shadow: 0 0 20px #ffff00;
        }

        .round-indicator {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            padding: 4px 12px;
            border-radius: 15px;
            font-size: 0.9rem;
            font-weight: 600;
            margin-left: 10px;
        }

        .round-indicator.not-needed {
            background: linear-gradient(135deg, #a0aec0, #718096);
            color: white;
        }

        .no-match {
            text-align: center;
            padding: 60px 20px;
            color: #fff;
        }

        .no-match i {
            font-size: 4rem;
            color: #b0b0b0;
            margin-bottom: 20px;
        }

        .error {
            background: rgba(255, 107, 107, 0.1);
            border: 1px solid #ff6b6b;
            color: #ff6b6b;
            padding: 15px;
            border-radius: 10px;
            margin: 20px 0;
            text-align: center;
        }

        @media (max-width: 768px) {
            .score-buttons {
                grid-template-columns: repeat(2, 1fr);
            }
            
            .correction-buttons {
                grid-template-columns: repeat(2, 1fr);
            }
            
            .timer-controls-top {
                position: relative;
                top: auto;
                left: auto;
                width: auto;
                margin-bottom: 20px;
            }
            
            .user-content {
                padding-left: 20px;
            }
        }
    </style>
</head>
<body>
    <div class="scoreboard-container">
        <!-- User Side (Facing Operator) -->
        <div class="user-header">
            <h2>Catch Jiu Jitsu Invitational - Scoreboard Control Panel</h2>
        </div>
        <div class="user-content">
            <?php if (isset($error)): ?>
                <div class="error">
                    <i class="fas fa-exclamation-triangle"></i> <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>

            <?php if ($current_match): ?>
                <!-- Timer Controls - Top Left -->
                <div class="timer-controls-top">
                    <h4>Timer Controls</h4>
                    <div class="timer-buttons">
                        <button class="control-btn start" onclick="startTimer()">Start</button>
                        <button class="control-btn pause" onclick="pauseTimer()">Pause</button>
                        <button class="control-btn reset" onclick="resetTimer()">Reset</button>
                    </div>
                    <div class="time-display" id="user-time-display"><?php echo sprintf('%02d:00', $match_duration); ?></div>
                </div>

                <div class="match-info">
                    <h3>Match #<?php echo $current_match['match_number']; ?></h3>
                    <p><strong><?php echo htmlspecialchars($current_match['competitor1']); ?></strong> vs <strong><?php echo htmlspecialchars($current_match['competitor2']); ?></strong></p>
                    <p><?php echo htmlspecialchars($current_match['division_name']); ?>
                    <?php
                    // Get Best of 3 round information
                    if ($current_match['round_type'] === 'Best of 3 Series') {
                        $stmt = $pdo->prepare("
                            SELECT COUNT(*) as completed_count 
                            FROM tournament_matches 
                            WHERE division_id = ? 
                            AND competitor1 = ? 
                            AND competitor2 = ? 
                            AND status = 'completed'
                        ");
                        $stmt->execute([
                            $current_match['division_id'],
                            $current_match['competitor1'],
                            $current_match['competitor2']
                        ]);
                        $completedCount = $stmt->fetch(PDO::FETCH_ASSOC)['completed_count'];
                        
                        if ($completedCount == 0) {
                            echo '<span class="round-indicator">1 of 1</span>';
                        } elseif ($completedCount == 1) {
                            echo '<span class="round-indicator">1 of 2</span>';
                        } else {
                            echo '<span class="round-indicator">1 of 3 (if needed)</span>';
                        }
                    }
                    ?>
                    </p>
                    <p>Match Time: <span id="user-time"><?php echo sprintf('%02d:00', $match_duration); ?></span></p>
                </div>

                <div class="scoring-section competitor-green">
                    <h4>Scoring - <?php echo htmlspecialchars($current_match['competitor1']); ?></h4>
                    <div class="current-scores">
                        <div class="score-display">
                            <span class="score-label">Points:</span>
                            <span class="score-value" id="competitor1-points">0</span>
                        </div>
                        <div class="score-display">
                            <span class="score-label">Penalties:</span>
                            <span class="score-value" id="competitor1-penalties">0</span>
                        </div>
                    </div>
                    <div class="score-buttons">
                        <button class="score-btn points-2" onclick="addPoints(1, 2)">+2</button>
                        <button class="score-btn points-3" onclick="addPoints(1, 3)">+3</button>
                        <button class="score-btn points-4" onclick="addPoints(1, 4)">+4</button>
                    </div>
                    <div class="correction-buttons">
                        <button class="score-btn correction" onclick="subtractPoints(1, 2)">-2</button>
                        <button class="score-btn correction" onclick="subtractPoints(1, 3)">-3</button>
                        <button class="score-btn correction" onclick="subtractPoints(1, 4)">-4</button>
                    </div>
                    <button class="score-btn penalty" onclick="addPenalty(1)">Penalty +1</button>
                    <button class="score-btn correction" onclick="subtractPenalty(1)">Penalty -1</button>
                </div>

                <div class="scoring-section competitor-yellow">
                    <h4>Scoring - <?php echo htmlspecialchars($current_match['competitor2']); ?></h4>
                    <div class="current-scores">
                        <div class="score-display">
                            <span class="score-label">Points:</span>
                            <span class="score-value" id="competitor2-points">0</span>
                        </div>
                        <div class="score-display">
                            <span class="score-label">Penalties:</span>
                            <span class="score-value" id="competitor2-penalties">0</span>
                        </div>
                    </div>
                    <div class="score-buttons">
                        <button class="score-btn points-2" onclick="addPoints(2, 2)">+2</button>
                        <button class="score-btn points-3" onclick="addPoints(2, 3)">+3</button>
                        <button class="score-btn points-4" onclick="addPoints(2, 4)">+4</button>
                    </div>
                    <div class="correction-buttons">
                        <button class="score-btn correction" onclick="subtractPoints(2, 2)">-2</button>
                        <button class="score-btn correction" onclick="subtractPoints(2, 3)">-3</button>
                        <button class="score-btn correction" onclick="subtractPoints(2, 4)">-4</button>
                    </div>
                    <button class="score-btn penalty" onclick="addPenalty(2)">Penalty +1</button>
                    <button class="score-btn correction" onclick="subtractPenalty(2)">Penalty -1</button>
                </div>

                <div class="match-controls">
                    <h4>Match Controls</h4>
                    <button class="match-btn undo" onclick="undoLastAction()">Undo Last Action</button>
                    <button class="match-btn end-early" onclick="showEarlyEndDialog()">End Match Early</button>
                    <button class="match-btn athlete-window" onclick="openAthleteWindow()">Open Athlete Window</button>
                    <button class="match-btn" onclick="refreshAthleteWindow()" style="background: #17a2b8;">Refresh Athlete Window</button>
                    <a href="tournament_manager.html" class="match-btn new-match">Tournament Manager</a>
                </div>

            <?php else: ?>
                <div class="no-match">
                    <i class="fas fa-flag-checkered"></i>
                    <h2>Tournament Complete!</h2>
                    <p>All matches have been completed.</p>
                    <a href="tournament_manager.html" class="match-btn new-match" style="margin-top: 20px;">
                        <i class="fas fa-chart-bar"></i> View Results
                    </a>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Winner Selection Dialog -->
    <div class="winner-dialog" id="winnerDialog">
        <div class="dialog-content">
            <h3>Time's Up! Select Winner</h3>
            <div id="winnerOptions"></div>
            <div class="dialog-buttons">
                <button class="btn-secondary" onclick="closeWinnerDialog()">Cancel</button>
            </div>
        </div>
    </div>

    <!-- Early End Dialog -->
    <div class="early-end-dialog" id="earlyEndDialog">
        <div class="dialog-content">
            <h3>End Match Early</h3>
            <div class="athlete-selection">
                <label for="winnerSelect">Select Winner:</label>
                <select id="winnerSelect">
                    <option value="1"><?php echo htmlspecialchars($current_match['competitor1'] ?? ''); ?></option>
                    <option value="2"><?php echo htmlspecialchars($current_match['competitor2'] ?? ''); ?></option>
                </select>
            </div>
            <div class="dialog-buttons">
                <button class="btn-primary" onclick="endMatchEarly()">End Match</button>
                <button class="btn-secondary" onclick="closeEarlyEndDialog()">Cancel</button>
            </div>
        </div>
    </div>

    <script>
        let scores = [0, 0];
        let penalties = [0, 0];
        let timeLeft = <?php echo $match_duration * 60; ?>;
        let timerRunning = false;
        let timerInterval;
        let actionHistory = [];
        let matchEnded = false;
        let athleteWindow = null;

        const athleteNames = [
            '<?php echo addslashes($current_match['competitor1'] ?? ''); ?>',
            '<?php echo addslashes($current_match['competitor2'] ?? ''); ?>'
        ];

        function openAthleteWindow() {
            if (athleteWindow && !athleteWindow.closed) {
                athleteWindow.focus();
                return;
            }

            const width = 1000;
            const height = 700;
            const left = (screen.width - width) / 2;
            const top = (screen.height - height) / 2;

            athleteWindow = window.open('', 'athlete_window', 
                `width=${width},height=${height},left=${left},top=${top},resizable=yes,scrollbars=no,status=no,menubar=no,toolbar=no`
            );

            if (athleteWindow) {
                // Fetch profile pictures for current competitors
                fetchProfilePictures(athleteNames[0], athleteNames[1]);
                athleteWindow.document.write(`
                    <!DOCTYPE html>
                    <html>
                    <head>
                        <title>Catch Jiu Jitsu Invitational - Athlete Display</title>
                        <style>
                            body {
                                margin: 0;
                                padding: 0;
                                font-family: 'Arial', sans-serif;
                                background: #fff;
                                color: #333;
                                overflow: hidden;
                            }
                            .athlete-header {
                                background: linear-gradient(135deg, #2c3e50, #34495e);
                                padding: 20px 30px;
                                text-align: center;
                                border-bottom: 4px solid #e74c3c;
                                display: flex;
                                align-items: center;
                                justify-content: center;
                                gap: 16px;
                            }
                            .athlete-header img.logo {
                                height: 50px;
                                width: auto;
                                display: inline-block;
                                filter: drop-shadow(0 2px 4px rgba(0,0,0,0.4));
                            }
                            .athlete-header h1 {
                                font-size: 2.2rem;
                                margin: 0;
                                color: #fff;
                                font-weight: bold;
                                text-shadow: 2px 2px 4px rgba(0,0,0,0.5);
                            }
                            .athlete-content {
                                display: flex;
                                height: calc(100vh - 140px);
                                padding: 30px;
                                gap: 20px;
                            }
                            .athlete-panel {
                                flex: 1;
                                display: flex;
                                flex-direction: column;
                                align-items: center;
                                justify-content: center;
                                padding: 40px;
                                border: 4px solid #ddd;
                                margin: 0 10px;
                                background: #fff;
                                border-radius: 20px;
                                box-shadow: 0 10px 30px rgba(0,0,0,0.1);
                                position: relative;
                            }
                            .athlete-panel.green {
                                border-color: #27ae60;
                                background: linear-gradient(135deg, #f8fff8, #e8f5e8);
                            }
                            .athlete-panel.yellow {
                                border-color: #f39c12;
                                background: linear-gradient(135deg, #fffef8, #fef9e7);
                            }
                            .athlete-profile {
                                display: flex;
                                flex-direction: column;
                                align-items: center;
                                margin-bottom: 30px;
                            }
                            
                            .athlete-photo {
                                width: 120px;
                                height: 120px;
                                border-radius: 50%;
                                object-fit: cover;
                                border: 4px solid #fff;
                                box-shadow: 0 4px 15px rgba(0,0,0,0.2);
                                margin-bottom: 15px;
                            }
                            
                            .athlete-panel.green .athlete-photo {
                                border-color: #27ae60;
                            }
                            
                            .athlete-panel.yellow .athlete-photo {
                                border-color: #f39c12;
                            }
                            
                            .athlete-name {
                                font-size: 2.5rem;
                                font-weight: bold;
                                text-align: center;
                                color: #2c3e50;
                                text-shadow: 1px 1px 2px rgba(0,0,0,0.1);
                            }
                            .athlete-score {
                                font-size: 10rem;
                                font-weight: bold;
                                margin-bottom: 30px;
                                color: #27ae60;
                                text-shadow: 3px 3px 6px rgba(0,0,0,0.2);
                                border: 6px solid #27ae60;
                                border-radius: 20px;
                                padding: 20px 40px;
                                background: #fff;
                                min-width: 200px;
                                text-align: center;
                            }
                            .athlete-panel.yellow .athlete-score {
                                color: #f39c12;
                                border-color: #f39c12;
                            }
                            .athlete-penalties {
                                font-size: 4rem;
                                color: #e74c3c;
                                margin-bottom: 40px;
                                text-shadow: 2px 2px 4px rgba(0,0,0,0.2);
                                border: 4px solid #e74c3c;
                                border-radius: 15px;
                                padding: 15px 30px;
                                background: #fff;
                                min-width: 120px;
                                text-align: center;
                            }
                            .athlete-time {
                                position: absolute;
                                bottom: 30px;
                                left: 50%;
                                transform: translateX(-50%);
                                font-size: 5rem;
                                font-weight: bold;
                                color: #e74c3c;
                                text-shadow: 3px 3px 6px rgba(0,0,0,0.3);
                                background: #fff;
                                border: 6px solid #e74c3c;
                                border-radius: 20px;
                                padding: 20px 40px;
                                box-shadow: 0 10px 30px rgba(0,0,0,0.2);
                            }
                            .vs-divider {
                                position: absolute;
                                top: 50%;
                                left: 50%;
                                transform: translate(-50%, -50%);
                                font-size: 4rem;
                                font-weight: bold;
                                color: #e74c3c;
                                text-shadow: 2px 2px 4px rgba(0,0,0,0.3);
                                background: #fff;
                                border: 4px solid #e74c3c;
                                border-radius: 50%;
                                width: 100px;
                                height: 100px;
                                display: flex;
                                align-items: center;
                                justify-content: center;
                                z-index: 10;
                            }
                        </style>
                    </head>
                    <body>
                        <div class="athlete-header">
                            <img class="logo" src="../logo.png" alt="Catch Jiu Jitsu Invitational">
                            <h1>Catch Jiu Jitsu Invitational</h1>
                        </div>
                        <div class="athlete-content">
                            <div class="athlete-panel green">
                                <div class="athlete-profile">
                                    <img class="athlete-photo" id="athlete1-photo" src="data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iMTIwIiBoZWlnaHQ9IjEyMCIgdmlld0JveD0iMCAwIDEyMCAxMjAiIGZpbGw9Im5vbmUiIHhtbG5zPSJodHRwOi8vd3d3LnczLm9yZy8yMDAwL3N2ZyI+CjxyZWN0IHdpZHRoPSIxMjAiIGhlaWdodD0iMTIwIiBmaWxsPSIjRjVGNUY1Ii8+CjxjaXJjbGUgY3g9IjYwIiBjeT0iNDAiIHI9IjIwIiBmaWxsPSIjQ0NDQ0NDIi8+CjxwYXRoIGQ9Ik0zMCA5MEMzMCA3NS42NDE1IDQxLjY0MTUgNjQgNTYgNjRINjRDNzguMzU4NSA2NCA5MCA3NS42NDE1IDkwIDkwVjEwMEgzMFY5MFoiIGZpbGw9IiNDQ0NDQ0MiLz4KPC9zdmc+" alt="Athlete 1">
                                    <div class="athlete-name" id="athlete1-name">${athleteNames[0]}</div>
                                </div>
                                <div class="athlete-score" id="athlete1-score">0</div>
                                <div class="athlete-penalties" id="athlete1-penalties">0</div>
                            </div>
                            <div class="vs-divider">VS</div>
                            <div class="athlete-panel yellow">
                                <div class="athlete-profile">
                                    <img class="athlete-photo" id="athlete2-photo" src="data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iMTIwIiBoZWlnaHQ9IjEyMCIgdmlld0JveD0iMCAwIDEyMCAxMjAiIGZpbGw9Im5vbmUiIHhtbG5zPSJodHRwOi8vd3d3LnczLm9yZy8yMDAwL3N2ZyI+CjxyZWN0IHdpZHRoPSIxMjAiIGhlaWdodD0iMTIwIiBmaWxsPSIjRjVGNUY1Ii8+CjxjaXJjbGUgY3g9IjYwIiBjeT0iNDAiIHI9IjIwIiBmaWxsPSIjQ0NDQ0NDIi8+CjxwYXRoIGQ9Ik0zMCA5MEMzMCA3NS42NDE1IDQxLjY0MTUgNjQgNTYgNjRINjRDNzguMzU4NSA2NCA5MCA3NS42NDE1IDkwIDkwVjEwMEgzMFY5MFoiIGZpbGw9IiNDQ0NDQ0MiLz4KPC9zdmc+" alt="Athlete 2">
                                    <div class="athlete-name" id="athlete2-name">${athleteNames[1]}</div>
                                </div>
                                <div class="athlete-score" id="athlete2-score">0</div>
                                <div class="athlete-penalties" id="athlete2-penalties">0</div>
                            </div>
                        </div>
                        <div class="athlete-time" id="athlete-time"><?php echo sprintf('%02d:00', $match_duration); ?></div>
                    </body>
                    </html>
                `);
                athleteWindow.document.close();
                
                // Initial update to show current scores
                setTimeout(() => {
                    updateAthleteWindow();
                }, 100);
            }
        }

        function updateAthleteWindow() {
            if (athleteWindow && !athleteWindow.closed) {
                try {
                    // Wait for window to be ready
                    if (athleteWindow.document.readyState === 'loading') {
                        setTimeout(updateAthleteWindow, 100);
                        return;
                    }
                    
                    // Update scores
                    const score1El = athleteWindow.document.getElementById('athlete1-score');
                    const score2El = athleteWindow.document.getElementById('athlete2-score');
                    const penalty1El = athleteWindow.document.getElementById('athlete1-penalties');
                    const penalty2El = athleteWindow.document.getElementById('athlete2-penalties');
                    const timeEl = athleteWindow.document.getElementById('athlete-time');
                    
                    console.log('Updating athlete window - Scores:', scores, 'Penalties:', penalties, 'Time:', formatTime(timeLeft));
                    
                    if (score1El) {
                        score1El.textContent = scores[0];
                        console.log('Updated athlete1 score to:', scores[0]);
                    }
                    if (score2El) {
                        score2El.textContent = scores[1];
                        console.log('Updated athlete2 score to:', scores[1]);
                    }
                    if (penalty1El) {
                        penalty1El.textContent = penalties[0];
                        console.log('Updated athlete1 penalties to:', penalties[0]);
                    }
                    if (penalty2El) {
                        penalty2El.textContent = penalties[1];
                        console.log('Updated athlete2 penalties to:', penalties[1]);
                    }
                    if (timeEl) {
                        timeEl.textContent = formatTime(timeLeft);
                        console.log('Updated time to:', formatTime(timeLeft));
                    }
                } catch (e) {
                    console.log('Error updating athlete window:', e);
                    // If there's an error, try to refresh the athlete window
                    console.log('Attempting to refresh athlete window due to error');
                    refreshAthleteWindow();
                }
            }
        }

        function formatTime(seconds) {
            const minutes = Math.floor(seconds / 60);
            const secs = seconds % 60;
            return `${minutes.toString().padStart(2, '0')}:${secs.toString().padStart(2, '0')}`;
        }

        function addPoints(athlete, points) {
            if (matchEnded) return;
            
            console.log(`Adding ${points} points to athlete ${athlete}`);
            scores[athlete - 1] += points;
            console.log('Current scores:', scores);
            
            updateDisplay();
            updateAthleteWindow();
            addToHistory('addPoints', athlete, points);
            showScoreAnimation(athlete, '+' + points, false);
        }

        function subtractPoints(athlete, points) {
            if (matchEnded) return;
            
            console.log(`Subtracting ${points} points from athlete ${athlete}`);
            scores[athlete - 1] = Math.max(0, scores[athlete - 1] - points);
            console.log('Current scores:', scores);
            
            updateDisplay();
            updateAthleteWindow();
            addToHistory('subtractPoints', athlete, points);
            showScoreAnimation(athlete, '-' + points, true);
        }

        function addPenalty(athlete) {
            if (matchEnded) return;
            
            console.log(`Adding penalty to athlete ${athlete}`);
            penalties[athlete - 1]++;
            console.log('Current penalties:', penalties);
            
            updateDisplay();
            updateAthleteWindow();
            addToHistory('addPenalty', athlete, 1);
        }

        function subtractPenalty(athlete) {
            if (matchEnded) return;
            
            console.log(`Subtracting penalty from athlete ${athlete}`);
            penalties[athlete - 1] = Math.max(0, penalties[athlete - 1] - 1);
            console.log('Current penalties:', penalties);
            
            updateDisplay();
            updateAthleteWindow();
            addToHistory('subtractPenalty', athlete, 1);
        }

        function updateDisplay() {
            const timeString = formatTime(timeLeft);
            const userTimeEl = document.getElementById('user-time');
            const userTimeDisplayEl = document.getElementById('user-time-display');
            
            if (userTimeEl) userTimeEl.textContent = timeString;
            if (userTimeDisplayEl) userTimeDisplayEl.textContent = timeString;
            
            // Update control panel score displays
            const competitor1PointsEl = document.getElementById('competitor1-points');
            const competitor1PenaltiesEl = document.getElementById('competitor1-penalties');
            const competitor2PointsEl = document.getElementById('competitor2-points');
            const competitor2PenaltiesEl = document.getElementById('competitor2-penalties');
            
            if (competitor1PointsEl) competitor1PointsEl.textContent = scores[0];
            if (competitor1PenaltiesEl) competitor1PenaltiesEl.textContent = penalties[0];
            if (competitor2PointsEl) competitor2PointsEl.textContent = scores[1];
            if (competitor2PenaltiesEl) competitor2PenaltiesEl.textContent = penalties[1];
            
            console.log('Updated display - Time:', timeString, 'Scores:', scores, 'Penalties:', penalties);
        }

        function addToHistory(action, athlete, points) {
            actionHistory.push({
                action: action,
                athlete: athlete,
                points: points,
                timestamp: Date.now()
            });
        }

        function undoLastAction() {
            if (actionHistory.length === 0) return;
            
            const lastAction = actionHistory.pop();
            
            switch (lastAction.action) {
                case 'addPoints':
                    scores[lastAction.athlete - 1] -= lastAction.points;
                    break;
                case 'subtractPoints':
                    scores[lastAction.athlete - 1] += lastAction.points;
                    break;
                case 'addPenalty':
                    penalties[lastAction.athlete - 1]--;
                    break;
                case 'subtractPenalty':
                    penalties[lastAction.athlete - 1]++;
                    break;
            }
            
            updateDisplay();
            updateAthleteWindow();
        }

        function startTimer() {
            if (!timerRunning && timeLeft > 0) {
                timerRunning = true;
                timerInterval = setInterval(updateTimer, 1000);
            }
        }

        function pauseTimer() {
            timerRunning = false;
            clearInterval(timerInterval);
        }

        function resetTimer() {
            pauseTimer();
            timeLeft = <?php echo $match_duration * 60; ?>;
            console.log('Timer reset to:', timeLeft, 'seconds');
            updateTimerDisplay();
        }

        function updateTimer() {
            if (timeLeft > 0) {
                timeLeft--;
                updateTimerDisplay();
            } else {
                pauseTimer();
                showWinnerDialog();
            }
        }

        function updateTimerDisplay() {
            // Update both displays with the same time
            const timeString = formatTime(timeLeft);
            
            // Update control panel
            const userTimeEl = document.getElementById('user-time');
            const userTimeDisplayEl = document.getElementById('user-time-display');
            if (userTimeEl) userTimeEl.textContent = timeString;
            if (userTimeDisplayEl) userTimeDisplayEl.textContent = timeString;
            
            // Update athlete window
            updateAthleteWindow();
        }

        function showWinnerDialog() {
            matchEnded = true;
            const dialog = document.getElementById('winnerDialog');
            const options = document.getElementById('winnerOptions');
            
            let winnerHtml = '';
            if (scores[0] > scores[1]) {
                winnerHtml = `<button class="btn-primary" onclick="selectWinner(1)">${athleteNames[0]} Wins (${scores[0]}-${scores[1]})</button>`;
            } else if (scores[1] > scores[0]) {
                winnerHtml = `<button class="btn-primary" onclick="selectWinner(2)">${athleteNames[1]} Wins (${scores[1]}-${scores[0]})</button>`;
            } else {
                winnerHtml = `
                    <button class="btn-primary" onclick="selectWinner(1)">${athleteNames[0]} Wins (Tie-breaker)</button>
                    <button class="btn-primary" onclick="selectWinner(2)">${athleteNames[1]} Wins (Tie-breaker)</button>
                `;
            }
            
            options.innerHTML = winnerHtml;
            dialog.style.display = 'block';
        }

        function showEarlyEndDialog() {
            const dialog = document.getElementById('earlyEndDialog');
            dialog.style.display = 'block';
        }

        function closeWinnerDialog() {
            document.getElementById('winnerDialog').style.display = 'none';
        }

        function closeEarlyEndDialog() {
            document.getElementById('earlyEndDialog').style.display = 'none';
        }

        function selectWinner(athlete) {
            const winner = athleteNames[athlete - 1];
            if (confirm(`Are you sure ${winner} won this match?`)) {
                // Submit winner to server
                const form = document.createElement('form');
                form.method = 'POST';
                form.innerHTML = `
                    <input type="hidden" name="action" value="select_winner">
                    <input type="hidden" name="match_number" value="<?php echo $current_match['match_number'] ?? ''; ?>">
                    <input type="hidden" name="winner" value="${winner}">
                `;
                document.body.appendChild(form);
                form.submit();
            }
        }

        function endMatchEarly() {
            const winnerSelect = document.getElementById('winnerSelect');
            const winner = winnerSelect.value;
            selectWinner(parseInt(winner));
        }

        function showScoreAnimation(athlete, points, isCorrection) {
            const button = event.target;
            const rect = button.getBoundingClientRect();
            const animation = document.createElement('div');
            animation.className = `score-animation ${isCorrection ? 'correction-animation' : ''}`;
            animation.textContent = points;
            animation.style.left = rect.left + rect.width / 2 + 'px';
            animation.style.top = rect.top + 'px';
            document.body.appendChild(animation);
            
            setTimeout(() => {
                document.body.removeChild(animation);
            }, 1000);
        }

        // Update athlete window every second to keep it in sync
        setInterval(() => {
            updateAthleteWindow();
        }, 1000);

        // Check for new match every 2 seconds and update athlete window
        setInterval(() => {
            checkForNewMatch();
        }, 2000);

        // Also check when the page loads/refreshes
        window.addEventListener('load', () => {
            // Reset all variables to ensure clean state
            scores = [0, 0];
            penalties = [0, 0];
            matchEnded = false;
            actionHistory = [];
            timeLeft = <?php echo $match_duration * 60; ?>;
            
            console.log('Page loaded, resetting variables');
            setTimeout(checkForNewMatch, 1000);
        });

        function checkForNewMatch() {
            // If athlete window is open, check if we need to update it with new match data
            if (athleteWindow && !athleteWindow.closed) {
                // Get current match data from the page
                const currentMatchElement = document.querySelector('.match-info');
                if (currentMatchElement) {
                    const matchNumber = currentMatchElement.querySelector('.match-number')?.textContent;
                    const competitor1 = currentMatchElement.querySelector('p strong:first-child')?.textContent;
                    const competitor2 = currentMatchElement.querySelector('p strong:last-child')?.textContent;
                    
                    // Check if this is different from what's in the athlete window
                    const athlete1Name = athleteWindow.document.getElementById('athlete1-name')?.textContent;
                    const athlete2Name = athleteWindow.document.getElementById('athlete2-name')?.textContent;
                    
                    console.log('Checking match:', {
                        current: { competitor1, competitor2, matchNumber },
                        athlete: { athlete1Name, athlete2Name }
                    });
                    
                    if (competitor1 && competitor2 && 
                        (competitor1 !== athlete1Name || competitor2 !== athlete2Name)) {
                        console.log('New match detected, updating athlete window');
                        updateAthleteWindowWithNewMatch(competitor1, competitor2);
                    }
                }
            }
        }

        function updateAthleteWindowWithNewMatch(competitor1, competitor2) {
            if (athleteWindow && !athleteWindow.closed) {
                try {
                    // Reset scores and penalties for new match
                    scores = [0, 0];
                    penalties = [0, 0];
                    matchEnded = false;
                    actionHistory = [];
                    
                    // Update competitor names
                    const athlete1NameEl = athleteWindow.document.getElementById('athlete1-name');
                    const athlete2NameEl = athleteWindow.document.getElementById('athlete2-name');
                    
                    if (athlete1NameEl) athlete1NameEl.textContent = competitor1;
                    if (athlete2NameEl) athlete2NameEl.textContent = competitor2;
                    
                    // Fetch profile pictures for new competitors
                    fetchProfilePictures(competitor1, competitor2);
                    
                    // Update scores and penalties
                    updateAthleteWindow();
                    
                    // Reset timer to match duration
                    timeLeft = <?php echo $match_duration * 60; ?>;
                    updateTimerDisplay();
                    
                    // Update control panel displays
                    updateDisplay();
                    
                    console.log('Athlete window updated for new match:', competitor1, 'vs', competitor2);
                } catch (e) {
                    console.log('Error updating athlete window with new match:', e);
                }
            }
        }

        function refreshAthleteWindow() {
            if (athleteWindow && !athleteWindow.closed) {
                // Close the old window first
                athleteWindow.close();
                athleteWindow = null;
            }
            
            // Open a fresh athlete window
            console.log('Refreshing athlete window - opening fresh window');
            openAthleteWindow();
        }

        function fetchProfilePictures(competitor1, competitor2) {
            const formData = new FormData();
            formData.append('competitor1', competitor1);
            formData.append('competitor2', competitor2);
            
            fetch('get_profile_pictures.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    updateProfilePictures(data);
                } else {
                    console.log('Failed to fetch profile pictures:', data.error);
                }
            })
            .catch(error => {
                console.log('Error fetching profile pictures:', error);
            });
        }

        function updateProfilePictures(data) {
            if (athleteWindow && !athleteWindow.closed) {
                try {
                    // Update competitor 1 photo
                    const photo1El = athleteWindow.document.getElementById('athlete1-photo');
                    if (photo1El && data.competitor1.profile_picture) {
                        photo1El.src = '../' + data.competitor1.profile_picture;
                        console.log('Updated athlete 1 photo:', data.competitor1.profile_picture);
                    }
                    
                    // Update competitor 2 photo
                    const photo2El = athleteWindow.document.getElementById('athlete2-photo');
                    if (photo2El && data.competitor2.profile_picture) {
                        photo2El.src = '../' + data.competitor2.profile_picture;
                        console.log('Updated athlete 2 photo:', data.competitor2.profile_picture);
                    }
                } catch (e) {
                    console.log('Error updating profile pictures:', e);
                }
            }
        }
    </script>
</body>
</html>
