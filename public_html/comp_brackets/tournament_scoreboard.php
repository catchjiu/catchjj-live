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
            header('Location: tournament_scoreboard.php');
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
            
            header('Location: tournament_scoreboard.php');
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
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tournament Scoreboard - Catch Invitational</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(135deg, #1a1a2e 0%, #16213e 50%, #0f3460 100%);
            min-height: 100vh;
            color: #fff;
            overflow-x: hidden;
        }

        .scoreboard-container {
            display: flex;
            flex-direction: column;
            min-height: 100vh;
            position: relative;
        }

        .header {
            background: rgba(0, 0, 0, 0.8);
            backdrop-filter: blur(10px);
            padding: 20px 40px;
            border-bottom: 2px solid #00d4ff;
            text-align: center;
            position: sticky;
            top: 0;
            z-index: 100;
        }

        .header h1 {
            font-size: 3rem;
            font-weight: 900;
            background: linear-gradient(45deg, #00d4ff, #ff6b6b, #4ecdc4);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            margin-bottom: 10px;
            text-shadow: 0 0 30px rgba(0, 212, 255, 0.5);
        }

        .header p {
            font-size: 1.2rem;
            color: #b0b0b0;
            font-weight: 300;
        }

        .main-content {
            flex: 1;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 40px 20px;
            position: relative;
        }

        .match-card {
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(20px);
            border: 2px solid rgba(0, 212, 255, 0.3);
            border-radius: 20px;
            padding: 40px;
            max-width: 1200px;
            width: 100%;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.3);
            position: relative;
            overflow: hidden;
        }

        .match-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, #00d4ff, #ff6b6b, #4ecdc4, #45b7d1);
            animation: shimmer 3s ease-in-out infinite;
        }

        @keyframes shimmer {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.5; }
        }

        .match-info {
            text-align: center;
            margin-bottom: 40px;
        }

        .match-number {
            font-size: 2.5rem;
            font-weight: 800;
            color: #00d4ff;
            margin-bottom: 10px;
            text-shadow: 0 0 20px rgba(0, 212, 255, 0.5);
        }

        .match-division {
            font-size: 1.5rem;
            font-weight: 600;
            color: #fff;
            margin-bottom: 10px;
        }

        .match-round {
            font-size: 1.2rem;
            color: #b0b0b0;
            margin-bottom: 20px;
        }

        .match-time {
            font-size: 1.1rem;
            color: #4ecdc4;
            background: rgba(78, 205, 196, 0.1);
            padding: 8px 16px;
            border-radius: 20px;
            display: inline-block;
        }

        .competitors-container {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin: 40px 0;
            gap: 40px;
        }

        .competitor {
            flex: 1;
            background: rgba(255, 255, 255, 0.05);
            border: 2px solid rgba(255, 255, 255, 0.1);
            border-radius: 15px;
            padding: 30px;
            text-align: center;
            transition: all 0.3s ease;
            cursor: pointer;
            position: relative;
            overflow: hidden;
        }

        .competitor:hover {
            transform: translateY(-5px);
            border-color: #00d4ff;
            box-shadow: 0 10px 30px rgba(0, 212, 255, 0.3);
        }

        .competitor.winner {
            border-color: #4ecdc4;
            background: rgba(78, 205, 196, 0.1);
            box-shadow: 0 10px 30px rgba(78, 205, 196, 0.3);
        }

        .competitor h3 {
            font-size: 2rem;
            font-weight: 700;
            margin-bottom: 10px;
            color: #fff;
        }

        .competitor.winner h3 {
            color: #4ecdc4;
        }

        .vs-divider {
            font-size: 3rem;
            font-weight: 900;
            color: #ff6b6b;
            text-shadow: 0 0 20px rgba(255, 107, 107, 0.5);
            animation: pulse 2s ease-in-out infinite;
        }

        @keyframes pulse {
            0%, 100% { transform: scale(1); }
            50% { transform: scale(1.1); }
        }

        .action-buttons {
            display: flex;
            justify-content: center;
            gap: 20px;
            margin-top: 40px;
        }

        .btn {
            padding: 15px 30px;
            border: none;
            border-radius: 10px;
            font-size: 1.1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .btn-start {
            background: linear-gradient(45deg, #4ecdc4, #44a08d);
            color: white;
            box-shadow: 0 5px 15px rgba(78, 205, 196, 0.3);
        }

        .btn-start:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(78, 205, 196, 0.4);
        }

        .btn-winner {
            background: linear-gradient(45deg, #ff6b6b, #ee5a52);
            color: white;
            box-shadow: 0 5px 15px rgba(255, 107, 107, 0.3);
        }

        .btn-winner:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(255, 107, 107, 0.4);
        }

        .btn-secondary {
            background: rgba(255, 255, 255, 0.1);
            color: #b0b0b0;
            border: 2px solid rgba(255, 255, 255, 0.2);
        }

        .btn-secondary:hover {
            background: rgba(255, 255, 255, 0.2);
            color: #fff;
        }

        .next-match {
            margin-top: 40px;
            padding: 20px;
            background: rgba(0, 0, 0, 0.3);
            border-radius: 15px;
            text-align: center;
            border: 1px solid rgba(255, 255, 255, 0.1);
        }

        .next-match h3 {
            color: #4ecdc4;
            margin-bottom: 10px;
        }

        .next-match p {
            color: #b0b0b0;
        }

        .status-indicator {
            position: absolute;
            top: 20px;
            right: 20px;
            padding: 8px 16px;
            border-radius: 20px;
            font-size: 0.9rem;
            font-weight: 600;
            text-transform: uppercase;
        }

        .status-pending {
            background: rgba(255, 193, 7, 0.2);
            color: #ffc107;
            border: 1px solid #ffc107;
        }

        .status-in-progress {
            background: rgba(0, 212, 255, 0.2);
            color: #00d4ff;
            border: 1px solid #00d4ff;
            animation: blink 1s ease-in-out infinite;
        }

        @keyframes blink {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.5; }
        }

        .status-completed {
            background: rgba(78, 205, 196, 0.2);
            color: #4ecdc4;
            border: 1px solid #4ecdc4;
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
        }

        .no-match i {
            font-size: 4rem;
            color: #b0b0b0;
            margin-bottom: 20px;
        }

        .no-match h2 {
            color: #b0b0b0;
            margin-bottom: 10px;
        }

        .no-match p {
            color: #666;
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
            .competitors-container {
                flex-direction: column;
                gap: 20px;
            }

            .vs-divider {
                transform: rotate(90deg);
                font-size: 2rem;
            }

            .header h1 {
                font-size: 2rem;
            }

            .match-card {
                padding: 20px;
            }

            .competitor h3 {
                font-size: 1.5rem;
            }
        }
    </style>
</head>
<body>
    <div class="scoreboard-container">
        <div class="header">
            <h1><i class="fas fa-trophy"></i> Tournament Scoreboard</h1>
            <p>Catch Invitational - Live Match Control</p>
        </div>

        <div class="main-content">
            <?php if (isset($error)): ?>
                <div class="error">
                    <i class="fas fa-exclamation-triangle"></i> <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>

            <?php if ($current_match): ?>
                <div class="match-card">
                    <div class="status-indicator status-<?php echo $current_match['status']; ?>">
                        <?php echo str_replace('_', ' ', $current_match['status']); ?>
                    </div>

                    <div class="match-info">
                        <div class="match-number">Match #<?php echo $current_match['match_number']; ?></div>
                        <div class="match-division">
                            <?php echo htmlspecialchars($current_match['division_name']); ?>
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
                        </div>
                        <div class="match-round"><?php echo htmlspecialchars($current_match['round_type']); ?></div>
                        <div class="match-time">
                            <i class="fas fa-clock"></i> <?php echo $current_match['start_time']; ?> | 
                            <i class="fas fa-stopwatch"></i> <?php echo $current_match['duration_minutes']; ?> min
                        </div>
                    </div>

                    <div class="competitors-container">
                        <div class="competitor" onclick="selectWinner('<?php echo htmlspecialchars($current_match['competitor1']); ?>')">
                            <h3><?php echo htmlspecialchars($current_match['competitor1']); ?></h3>
                        </div>
                        <div class="vs-divider">VS</div>
                        <div class="competitor" onclick="selectWinner('<?php echo htmlspecialchars($current_match['competitor2']); ?>')">
                            <h3><?php echo htmlspecialchars($current_match['competitor2']); ?></h3>
                        </div>
                    </div>

                    <div class="action-buttons">
                        <?php if ($current_match['status'] === 'pending'): ?>
                            <form method="POST" style="display: inline;">
                                <input type="hidden" name="action" value="start_match">
                                <input type="hidden" name="match_number" value="<?php echo $current_match['match_number']; ?>">
                                <button type="submit" class="btn btn-start">
                                    <i class="fas fa-play"></i> Start Match
                                </button>
                            </form>
                        <?php elseif ($current_match['status'] === 'in_progress'): ?>
                            <button onclick="selectWinner('<?php echo htmlspecialchars($current_match['competitor1']); ?>')" class="btn btn-winner">
                                <i class="fas fa-trophy"></i> <?php echo explode(' ', $current_match['competitor1'])[0]; ?> Wins
                            </button>
                            <button onclick="selectWinner('<?php echo htmlspecialchars($current_match['competitor2']); ?>')" class="btn btn-winner">
                                <i class="fas fa-trophy"></i> <?php echo explode(' ', $current_match['competitor2'])[0]; ?> Wins
                            </button>
                        <?php endif; ?>
                        
                        <a href="tournament_manager.html" class="btn btn-secondary">
                            <i class="fas fa-cog"></i> Tournament Manager
                        </a>
                    </div>
                </div>

                <?php if ($next_match): ?>
                    <div class="next-match">
                        <h3><i class="fas fa-forward"></i> Next Match</h3>
                        <p><strong>Match #<?php echo $next_match['match_number']; ?>:</strong> 
                           <?php echo htmlspecialchars($next_match['competitor1']); ?> vs 
                           <?php echo htmlspecialchars($next_match['competitor2']); ?></p>
                        <p><?php echo htmlspecialchars($next_match['division_name']); ?> - 
                           <?php echo $next_match['start_time']; ?></p>
                    </div>
                <?php endif; ?>

            <?php else: ?>
                <div class="no-match">
                    <i class="fas fa-flag-checkered"></i>
                    <h2>Tournament Complete!</h2>
                    <p>All matches have been completed.</p>
                    <a href="tournament_manager.html" class="btn btn-secondary" style="margin-top: 20px;">
                        <i class="fas fa-chart-bar"></i> View Results
                    </a>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <script>
        function selectWinner(winner) {
            if (confirm(`Are you sure ${winner} won this match?`)) {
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

        // Auto-refresh every 30 seconds
        setTimeout(() => {
            location.reload();
        }, 30000);
    </script>
</body>
</html>
