<?php
/**
 * Test Bracket Display
 * Simple test version without database dependency
 */

error_reporting(E_ALL);
ini_set('display_errors', 1);

// Mock data for testing
$competition = [
    'name' => 'Test Competition',
    'start_time' => '11:00:00'
];

$division_display = "KID 2 - FEATHER (~27.2kg) - White - female";

$bracket_data = [
    'winners_bracket' => [
        'matches' => [
            [
                'round' => 1,
                'match_number' => 18,
                'competitor1' => [
                    'id' => 1,
                    'name' => 'D\'amico Claudio',
                    'academy_name' => 'Shuraba Mma',
                    'profile_picture_url' => 'https://via.placeholder.com/40x40?text=DC',
                    'flag_url' => 'https://via.placeholder.com/24x16?text=ITA'
                ],
                'competitor2' => [
                    'id' => 2,
                    'name' => 'Yang Ming-hsien',
                    'academy_name' => 'Taiwan BJJ Linkou',
                    'profile_picture_url' => 'https://via.placeholder.com/40x40?text=YM',
                    'flag_url' => 'https://via.placeholder.com/24x16?text=TAI'
                ]
            ],
            [
                'round' => 1,
                'match_number' => 19,
                'competitor1' => [
                    'id' => 3,
                    'name' => 'Xue Jung Rui',
                    'academy_name' => 'Straight Jiu Jitsu',
                    'profile_picture_url' => 'https://via.placeholder.com/40x40?text=XJ',
                    'flag_url' => 'https://via.placeholder.com/24x16?text=TAI'
                ],
                'competitor2' => [
                    'id' => 4,
                    'name' => 'Chen Jheng Ci',
                    'academy_name' => 'Ufc Gym Taiwan',
                    'profile_picture_url' => 'https://via.placeholder.com/40x40?text=CC',
                    'flag_url' => 'https://via.placeholder.com/24x16?text=TAI'
                ]
            ],
            [
                'round' => 2,
                'match_number' => 24,
                'competitor1' => null,
                'competitor2' => [
                    'id' => 5,
                    'name' => 'Cho Kai-yi',
                    'academy_name' => 'Genghis Khan Fitness Club',
                    'profile_picture_url' => 'https://via.placeholder.com/40x40?text=CK',
                    'flag_url' => 'https://via.placeholder.com/24x16?text=TAI'
                ]
            ]
        ]
    ]
];

$match_schedule = [
    18 => ['start_time_minutes' => 660, 'mat_number' => 1],
    19 => ['start_time_minutes' => 660, 'mat_number' => 1],
    24 => ['start_time_minutes' => 672, 'mat_number' => 1]
];

function formatMatchTime($competition_start_time, $offset_minutes) {
    if (!$competition_start_time) {
        $hours = floor($offset_minutes / 60);
        $minutes = $offset_minutes % 60;
        return sprintf('%02d:%02d', $hours, $minutes);
    }
    
    $start_time_parts = explode(':', $competition_start_time);
    $competition_start_minutes = ($start_time_parts[0] * 60) + $start_time_parts[1];
    
    if ($offset_minutes > $competition_start_minutes) {
        $offset_minutes = $offset_minutes - $competition_start_minutes;
    }
    
    $start_time = new DateTime($competition_start_time);
    $start_time->add(new DateInterval('PT' . $offset_minutes . 'M'));
    return $start_time->format('H:i');
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Test Bracket - <?php echo htmlspecialchars($division_display); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        .bracket-container {
            background: white;
            border-radius: 15px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.1);
            overflow: hidden;
            margin: 20px 0;
        }
        
        .bracket-header {
            background: linear-gradient(135deg, #2c3e50 0%, #34495e 100%);
            color: white;
            padding: 20px;
            text-align: center;
        }
        
        .bracket-header h1 {
            margin: 0;
            font-size: 1.8rem;
            font-weight: 300;
        }
        
        .bracket-header .subtitle {
            margin-top: 5px;
            opacity: 0.8;
            font-size: 0.9rem;
        }
        
        .bracket-content {
            padding: 30px;
        }
        
        .match-box {
            background: #f8f9fa;
            border: 2px solid #e9ecef;
            border-radius: 12px;
            margin: 15px 0;
            transition: all 0.3s ease;
            position: relative;
            min-height: 120px;
        }
        
        .match-box:hover {
            border-color: #007bff;
            box-shadow: 0 5px 15px rgba(0,123,255,0.2);
            transform: translateY(-2px);
        }
        
        .match-box.dragging {
            opacity: 0.5;
            transform: rotate(5deg);
        }
        
        .match-box.drag-over {
            border-color: #28a745;
            background: #d4edda;
        }
        
        .match-header {
            background: linear-gradient(135deg, #6c757d 0%, #495057 100%);
            color: white;
            padding: 10px 15px;
            border-radius: 10px 10px 0 0;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .match-number {
            font-weight: bold;
            font-size: 1.1rem;
        }
        
        .match-time {
            font-size: 0.9rem;
            opacity: 0.9;
        }
        
        .competitor {
            padding: 15px;
            border-bottom: 1px solid #e9ecef;
            display: flex;
            align-items: center;
            cursor: move;
            transition: background 0.2s ease;
        }
        
        .competitor:hover {
            background: #e3f2fd;
        }
        
        .competitor:last-child {
            border-bottom: none;
        }
        
        .competitor.dragging {
            opacity: 0.5;
        }
        
        .competitor-photo {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            object-fit: cover;
            margin-right: 15px;
            border: 2px solid #dee2e6;
        }
        
        .competitor-info {
            flex: 1;
        }
        
        .competitor-name {
            font-weight: 600;
            color: #2c3e50;
            margin-bottom: 2px;
        }
        
        .competitor-academy {
            font-size: 0.85rem;
            color: #6c757d;
        }
        
        .competitor-flag {
            width: 24px;
            height: 16px;
            margin-left: 10px;
        }
        
        .vs-divider {
            text-align: center;
            padding: 10px;
            font-weight: bold;
            color: #6c757d;
            background: #f8f9fa;
        }
        
        .bracket-rounds {
            display: flex;
            gap: 30px;
            overflow-x: auto;
            padding: 20px 0;
        }
        
        .bracket-round {
            min-width: 280px;
            flex-shrink: 0;
        }
        
        .round-title {
            text-align: center;
            font-weight: 600;
            color: #495057;
            margin-bottom: 20px;
            padding: 10px;
            background: #e9ecef;
            border-radius: 8px;
        }
        
        .drag-handle {
            cursor: move;
            color: #6c757d;
            margin-right: 10px;
        }
        
        .drag-handle:hover {
            color: #007bff;
        }
        
        .tbd-competitor {
            color: #6c757d;
            font-style: italic;
            text-align: center;
            padding: 20px;
        }
        
        @media (max-width: 768px) {
            .bracket-rounds {
                flex-direction: column;
            }
            
            .bracket-round {
                min-width: 100%;
            }
        }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="bracket-container">
            <div class="bracket-header">
                <h1><i class="fas fa-trophy me-2"></i><?php echo htmlspecialchars($division_display); ?></h1>
                <div class="subtitle"><?php echo htmlspecialchars($competition['name']); ?> - <?php echo $competition['start_time'] ? formatMatchTime($competition['start_time'], 0) : 'TBD'; ?></div>
            </div>
            
            <div class="bracket-content">
                <div class="bracket-rounds" id="bracketRounds">
                    <?php
                    // Display winners bracket
                    if (isset($bracket_data['winners_bracket']['matches'])) {
                        $winners_matches = $bracket_data['winners_bracket']['matches'];
                        $rounds = [];
                        
                        // Group matches by round
                        foreach ($winners_matches as $match) {
                            $round = $match['round'];
                            if (!isset($rounds[$round])) {
                                $rounds[$round] = [];
                            }
                            $rounds[$round][] = $match;
                        }
                        
                        // Display each round
                        foreach ($rounds as $round_num => $round_matches) {
                            echo "<div class='bracket-round'>";
                            echo "<div class='round-title'>Round $round_num</div>";
                            
                            foreach ($round_matches as $match) {
                                $match_info = $match_schedule[$match['match_number']] ?? null;
                                $start_time = $match_info ? formatMatchTime($competition['start_time'], $match_info['start_time_minutes']) : 'TBD';
                                $mat_number = $match_info['mat_number'] ?? 1;
                                
                                echo "<div class='match-box' data-match-id='{$match['match_number']}' data-round='$round_num'>";
                                echo "<div class='match-header'>";
                                echo "<div class='match-number'>Fight {$match['match_number']}</div>";
                                echo "<div class='match-time'>Mat $mat_number • $start_time</div>";
                                echo "</div>";
                                
                                // Competitor 1
                                if (isset($match['competitor1']) && $match['competitor1']) {
                                    echo "<div class='competitor' draggable='true' data-competitor-id='{$match['competitor1']['id']}'>";
                                    echo "<i class='fas fa-grip-vertical drag-handle'></i>";
                                    echo "<img src='{$match['competitor1']['profile_picture_url']}' class='competitor-photo' alt='Photo'>";
                                    echo "<div class='competitor-info'>";
                                    echo "<div class='competitor-name'>{$match['competitor1']['name']}</div>";
                                    echo "<div class='competitor-academy'>{$match['competitor1']['academy_name']}</div>";
                                    echo "</div>";
                                    echo "<img src='{$match['competitor1']['flag_url']}' class='competitor-flag' alt='Flag'>";
                                    echo "</div>";
                                } else {
                                    echo "<div class='tbd-competitor'>TBD</div>";
                                }
                                
                                echo "<div class='vs-divider'>VS</div>";
                                
                                // Competitor 2
                                if (isset($match['competitor2']) && $match['competitor2']) {
                                    echo "<div class='competitor' draggable='true' data-competitor-id='{$match['competitor2']['id']}'>";
                                    echo "<i class='fas fa-grip-vertical drag-handle'></i>";
                                    echo "<img src='{$match['competitor2']['profile_picture_url']}' class='competitor-photo' alt='Photo'>";
                                    echo "<div class='competitor-info'>";
                                    echo "<div class='competitor-name'>{$match['competitor2']['name']}</div>";
                                    echo "<div class='competitor-academy'>{$match['competitor2']['academy_name']}</div>";
                                    echo "</div>";
                                    echo "<img src='{$match['competitor2']['flag_url']}' class='competitor-flag' alt='Flag'>";
                                    echo "</div>";
                                } else {
                                    echo "<div class='tbd-competitor'>TBD</div>";
                                }
                                
                                echo "</div>";
                            }
                            
                            echo "</div>";
                        }
                    }
                    ?>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Drag and Drop functionality
        let draggedElement = null;
        let draggedParent = null;

        document.addEventListener('DOMContentLoaded', function() {
            const competitors = document.querySelectorAll('.competitor[draggable="true"]');
            
            competitors.forEach(competitor => {
                competitor.addEventListener('dragstart', handleDragStart);
                competitor.addEventListener('dragend', handleDragEnd);
            });
            
            const matchBoxes = document.querySelectorAll('.match-box');
            matchBoxes.forEach(matchBox => {
                matchBox.addEventListener('dragover', handleDragOver);
                matchBox.addEventListener('drop', handleDrop);
                matchBox.addEventListener('dragenter', handleDragEnter);
                matchBox.addEventListener('dragleave', handleDragLeave);
            });
        });

        function handleDragStart(e) {
            draggedElement = e.target;
            draggedParent = e.target.parentElement;
            e.target.classList.add('dragging');
            e.dataTransfer.effectAllowed = 'move';
            e.dataTransfer.setData('text/html', e.target.outerHTML);
        }

        function handleDragEnd(e) {
            e.target.classList.remove('dragging');
            draggedElement = null;
            draggedParent = null;
        }

        function handleDragOver(e) {
            e.preventDefault();
            e.dataTransfer.dropEffect = 'move';
        }

        function handleDragEnter(e) {
            e.preventDefault();
            if (e.target.classList.contains('match-box')) {
                e.target.classList.add('drag-over');
            }
        }

        function handleDragLeave(e) {
            if (e.target.classList.contains('match-box')) {
                e.target.classList.remove('drag-over');
            }
        }

        function handleDrop(e) {
            e.preventDefault();
            e.target.classList.remove('drag-over');
            
            if (e.target.classList.contains('match-box') && draggedElement) {
                const targetMatchBox = e.target;
                const sourceMatchBox = draggedParent;
                
                // Only allow dropping in different match boxes
                if (targetMatchBox !== sourceMatchBox) {
                    // Find TBD slots in target match box
                    const tbdSlots = targetMatchBox.querySelectorAll('.tbd-competitor');
                    
                    if (tbdSlots.length > 0) {
                        // Replace first TBD slot with dragged competitor
                        const firstTbdSlot = tbdSlots[0];
                        firstTbdSlot.parentNode.replaceChild(draggedElement, firstTbdSlot);
                        
                        // Add TBD slot to source match box
                        const newTbdSlot = document.createElement('div');
                        newTbdSlot.className = 'tbd-competitor';
                        newTbdSlot.textContent = 'TBD';
                        sourceMatchBox.appendChild(newTbdSlot);
                        
                        // Show success message
                        showNotification('Competitor moved successfully!', 'success');
                    } else {
                        showNotification('No available slots in this match', 'warning');
                    }
                }
            }
        }

        function showNotification(message, type) {
            // Create notification element
            const notification = document.createElement('div');
            notification.className = `alert alert-${type} alert-dismissible fade show position-fixed`;
            notification.style.cssText = 'top: 20px; right: 20px; z-index: 9999; min-width: 300px;';
            notification.innerHTML = `
                <i class="fas fa-${type === 'success' ? 'check-circle' : 'exclamation-triangle'} me-2"></i>
                ${message}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            `;
            
            document.body.appendChild(notification);
            
            // Auto-remove after 3 seconds
            setTimeout(() => {
                if (notification.parentNode) {
                    notification.parentNode.removeChild(notification);
                }
            }, 3000);
        }
    </script>
</body>
</html>

