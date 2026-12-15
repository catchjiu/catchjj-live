<?php
/**
 * Drag & Drop Bracket View
 * Modern bracket display with drag-and-drop functionality
 */

error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once '../db_config.php';

$competition_id = $_GET['competition_id'] ?? 1;
$division_key = $_GET['division_key'] ?? '';

if (!$division_key) {
    die("Division key required");
}

try {
    $link = new mysqli(DB_SERVER, DB_USERNAME, DB_PASSWORD, DB_NAME);
    
    if ($link->connect_error) {
        throw new Exception("Database connection failed: " . $link->connect_error);
    }
    
    // Get competition details
    $stmt = $link->prepare("SELECT name, start_time FROM competitions WHERE id = ?");
    $stmt->bind_param("i", $competition_id);
    $stmt->execute();
    $competition = $stmt->get_result()->fetch_assoc();
    
    if (!$competition) {
        throw new Exception("Competition not found with ID: $competition_id");
    }
    
    // Get bracket data
    $stmt = $link->prepare("SELECT bracket_data FROM competition_brackets WHERE competition_id = ? AND division_key = ?");
    $stmt->bind_param("is", $competition_id, $division_key);
    $stmt->execute();
    $bracket_result = $stmt->get_result();
    
    if ($bracket_result->num_rows === 0) {
        throw new Exception("No bracket data found for division: $division_key");
    }
    
    $bracket_data = json_decode($bracket_result->fetch_assoc()['bracket_data'], true);
    
    if (!$bracket_data) {
        throw new Exception("Failed to parse bracket data for division: $division_key");
    }
    
    // Get match schedule
    $stmt = $link->prepare("SELECT match_number, start_time_minutes FROM competition_match_schedule WHERE competition_id = ? ORDER BY match_number ASC");
    $stmt->bind_param("i", $competition_id);
    $stmt->execute();
    $schedule_result = $stmt->get_result();
    
    $match_schedule = [];
    while ($row = $schedule_result->fetch_assoc()) {
        $match_schedule[$row['match_number']] = $row;
    }
    
    // Get competitor details for the division
    // Parse division key to get individual components
    $parts = explode('_', $division_key);
    $age_division = $parts[0];
    $weight_class = $parts[1];
    $belt_level = $parts[2];
    $gender = $parts[3];
    
    $stmt = $link->prepare("
        SELECT ce.id, ce.user_id, u.first_name, u.last_name, u.profile_picture_url, 
               a.name as academy_name, a.logo_url as academy_logo
        FROM competition_entries ce
        LEFT JOIN users u ON ce.user_id = u.id
        LEFT JOIN academies a ON ce.academy_id = a.id
        WHERE ce.competition_id = ? AND ce.age_division = ? AND ce.weight_class = ? AND ce.belt_level = ? AND ce.gender = ?
    ");
    $stmt->bind_param("issss", $competition_id, $age_division, $weight_class, $belt_level, $gender);
    $stmt->execute();
    $competitors_result = $stmt->get_result();
    
    $competitor_details = [];
    if ($competitors_result) {
        while ($row = $competitors_result->fetch_assoc()) {
            $competitor_details[$row['id']] = [
                'id' => $row['id'],
                'name' => $row['first_name'] . ' ' . $row['last_name'],
                'academy_name' => $row['academy_name'] ?: 'Unknown Academy',
                'profile_picture_url' => $row['profile_picture_url'] ?: 'https://via.placeholder.com/40x40?text=' . substr($row['first_name'], 0, 1),
                'academy_logo' => $row['academy_logo'] ?: 'https://via.placeholder.com/24x16?text=FLAG',
                'flag_url' => 'https://via.placeholder.com/24x16?text=FLAG' // Default flag since countries table doesn't exist
            ];
        }
    }
    
    $link->close();
    
} catch (Exception $e) {
    // If database fails, show error page with instructions
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Database Error</title>
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    </head>
    <body class="bg-light">
        <div class="container mt-5">
            <div class="row justify-content-center">
                <div class="col-md-8">
                    <div class="card">
                        <div class="card-header bg-danger text-white">
                            <h4 class="mb-0"><i class="fas fa-exclamation-triangle me-2"></i>Database Connection Error</h4>
                        </div>
                        <div class="card-body">
                            <p class="lead">Unable to connect to the database.</p>
                            <p><strong>Error:</strong> <?php echo htmlspecialchars($e->getMessage()); ?></p>
                            
                            <h5>Possible Solutions:</h5>
                            <ul>
                                <li>Make sure MAMP is running</li>
                                <li>Check that MySQL service is started</li>
                                <li>Verify database credentials in <code>db_config.php</code></li>
                                <li>Ensure the database exists and is accessible</li>
                            </ul>
                            
                            <div class="mt-4">
                                <a href="view_brackets.php?competition_id=<?php echo $competition_id; ?>" class="btn btn-primary">
                                    <i class="fas fa-arrow-left me-2"></i>Back to Brackets
                                </a>
                                <a href="test_bracket_display.php" class="btn btn-secondary">
                                    <i class="fas fa-eye me-2"></i>View Test Bracket
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </body>
    </html>
    <?php
    exit;
}

// Parse division key
$parts = explode('_', $division_key);
$age_division = $parts[0] ?? '';
$weight_class = $parts[1] ?? '';
$belt_level = $parts[2] ?? '';
$gender = $parts[3] ?? '';

$division_display = "$age_division - " . strtoupper($weight_class) . " (~" . getWeightDisplay($weight_class) . "kg) - " . ucfirst($belt_level) . " - " . ucfirst($gender);

function getWeightDisplay($weight_class) {
    $weights = [
        'FEATHER' => '27.2',
        'LIGHT' => '30.5',
        'MIDDLE' => '34.0',
        'HEAVY' => '37.2',
        'SUPER_HEAVY' => '40.8'
    ];
    return $weights[$weight_class] ?? '0';
}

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
    <title>Bracket - <?php echo htmlspecialchars($division_display); ?></title>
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
            transform: rotate(5deg);
            box-shadow: 0 4px 8px rgba(0,0,0,0.2);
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
        
        .bracket-lines {
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            pointer-events: none;
            z-index: 1;
        }
        
        .bracket-line {
            position: absolute;
            background: #6c757d;
            z-index: 1;
        }
        
        .bracket-line.horizontal {
            height: 2px;
        }
        
        .bracket-line.vertical {
            width: 2px;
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
        
        .winner-highlight {
            background: linear-gradient(135deg, #d4edda 0%, #c3e6cb 100%);
            border-color: #28a745;
        }
        
        .winner-highlight .competitor-name {
            color: #155724;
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
                                $mat_number = 1; // Default to mat 1 since mat_number column doesn't exist in live DB
                                
                                echo "<div class='match-box' data-match-id='{$match['match_number']}' data-round='$round_num'>";
                                echo "<div class='match-header'>";
                                echo "<div class='match-number'>Fight {$match['match_number']}</div>";
                                echo "<div class='match-time'>Mat $mat_number • $start_time</div>";
                                echo "</div>";
                                
                                // Competitor 1
                                if (isset($match['competitor1']) && $match['competitor1'] && !empty($match['competitor1']['id'])) {
                                    $comp1 = $match['competitor1'];
                                    $comp1_name = $comp1['first_name'] . ' ' . $comp1['last_name'];
                                    $comp1_photo = $comp1['profile_picture_url'] ?? 'https://via.placeholder.com/40x40?text=IMG';
                                    $comp1_academy = $comp1['academy_name'] ?? 'Unknown Academy';
                                    $comp1_logo = $comp1['logo_url'] ?? 'https://via.placeholder.com/20x20?text=LOGO';
                                    
                                    echo "<div class='competitor' draggable='true' data-competitor-id='{$comp1['id']}'>";
                                    echo "<i class='fas fa-grip-vertical drag-handle'></i>";
                                    echo "<img src='$comp1_photo' class='competitor-photo' alt='Photo'>";
                                    echo "<div class='competitor-info'>";
                                    echo "<div class='competitor-name'>$comp1_name</div>";
                                    echo "<div class='competitor-academy'>$comp1_academy</div>";
                                    echo "</div>";
                                    echo "<img src='https://via.placeholder.com/24x16?text=FLAG' class='competitor-flag' alt='Flag'>";
                                    echo "</div>";
                                } else {
                                    echo "<div class='tbd-competitor'>TBD</div>";
                                }
                                
                                echo "<div class='vs-divider'>VS</div>";
                                
                                // Competitor 2
                                if (isset($match['competitor2']) && $match['competitor2'] && !empty($match['competitor2']['id'])) {
                                    $comp2 = $match['competitor2'];
                                    $comp2_name = $comp2['first_name'] . ' ' . $comp2['last_name'];
                                    $comp2_photo = $comp2['profile_picture_url'] ?? 'https://via.placeholder.com/40x40?text=IMG';
                                    $comp2_academy = $comp2['academy_name'] ?? 'Unknown Academy';
                                    $comp2_logo = $comp2['logo_url'] ?? 'https://via.placeholder.com/20x20?text=LOGO';
                                    
                                    echo "<div class='competitor' draggable='true' data-competitor-id='{$comp2['id']}'>";
                                    echo "<i class='fas fa-grip-vertical drag-handle'></i>";
                                    echo "<img src='$comp2_photo' class='competitor-photo' alt='Photo'>";
                                    echo "<div class='competitor-info'>";
                                    echo "<div class='competitor-name'>$comp2_name</div>";
                                    echo "<div class='competitor-academy'>$comp2_academy</div>";
                                    echo "</div>";
                                    echo "<img src='https://via.placeholder.com/24x16?text=FLAG' class='competitor-flag' alt='Flag'>";
                                    echo "</div>";
                                } else {
                                    echo "<div class='tbd-competitor'>TBD</div>";
                                }
                                
                                echo "</div>";
                            }
                            
                            echo "</div>";
                        }
                    } else {
                        // No bracket data found
                        echo "<div class='alert alert-warning'>";
                        echo "<h4>No Bracket Data Found</h4>";
                        echo "<p>This division doesn't have any bracket data yet. Please generate brackets first.</p>";
                        echo "<p><a href='view_brackets.php?competition_id=$competition_id' class='btn btn-primary'>Back to Brackets</a></p>";
                        echo "</div>";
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
            console.log('Setting up drag and drop...');
            
            const competitors = document.querySelectorAll('.competitor[draggable="true"]');
            console.log('Found ' + competitors.length + ' draggable competitors');
            
            competitors.forEach((competitor, index) => {
                console.log('Setting up competitor ' + index + ':', competitor);
                competitor.addEventListener('dragstart', handleDragStart);
                competitor.addEventListener('dragend', handleDragEnd);
            });
            
            const matchBoxes = document.querySelectorAll('.match-box');
            console.log('Found ' + matchBoxes.length + ' match boxes');
            
            matchBoxes.forEach((matchBox, index) => {
                console.log('Setting up match box ' + index + ':', matchBox);
                matchBox.addEventListener('dragover', handleDragOver);
                matchBox.addEventListener('drop', handleDrop);
                matchBox.addEventListener('dragenter', handleDragEnter);
                matchBox.addEventListener('dragleave', handleDragLeave);
            });
        });

        function handleDragStart(e) {
            console.log('Drag started on:', e.target);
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
            console.log('Drag over:', e.target);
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
            console.log('Drop on:', e.target, 'Dragged element:', draggedElement);
            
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
                        
                        // Save changes to server
                        saveBracketChanges();
                    } else {
                        // Check if target match has empty slots (less than 2 competitors)
                        const existingCompetitors = targetMatchBox.querySelectorAll('.competitor[draggable="true"]');
                        if (existingCompetitors.length < 2) {
                            // Add competitor to target match
                            targetMatchBox.appendChild(draggedElement);
                            
                            // Add TBD slot to source match box
                            const newTbdSlot = document.createElement('div');
                            newTbdSlot.className = 'tbd-competitor';
                            newTbdSlot.textContent = 'TBD';
                            sourceMatchBox.appendChild(newTbdSlot);
                            
                            // Show success message
                            showNotification('Competitor moved successfully!', 'success');
                            
                            // Save changes to server
                            saveBracketChanges();
                        } else {
                            showNotification('This match is already full (2 competitors)', 'warning');
                        }
                    }
                } else {
                    showNotification('Cannot move competitor to the same match', 'warning');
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

        function saveBracketChanges() {
            // Collect all match data
            const matches = [];
            const matchBoxes = document.querySelectorAll('.match-box');
            
            matchBoxes.forEach(matchBox => {
                const matchId = matchBox.dataset.matchId;
                const competitors = matchBox.querySelectorAll('.competitor[draggable="true"]');
                
                const matchData = {
                    match_id: matchId,
                    competitor1: null,
                    competitor2: null
                };
                
                if (competitors.length >= 1) {
                    matchData.competitor1 = {
                        id: competitors[0].dataset.competitorId,
                        name: competitors[0].querySelector('.competitor-name').textContent,
                        academy: competitors[0].querySelector('.competitor-academy').textContent
                    };
                }
                
                if (competitors.length >= 2) {
                    matchData.competitor2 = {
                        id: competitors[1].dataset.competitorId,
                        name: competitors[1].querySelector('.competitor-name').textContent,
                        academy: competitors[1].querySelector('.competitor-academy').textContent
                    };
                }
                
                matches.push(matchData);
            });
            
            // Send to server
            fetch('save_bracket_changes.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    competition_id: <?php echo $competition_id; ?>,
                    division_key: '<?php echo $division_key; ?>',
                    matches: matches
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    console.log('Bracket changes saved successfully');
                } else {
                    showNotification('Failed to save changes: ' + data.message, 'danger');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showNotification('Error saving changes', 'danger');
            });
        }
    </script>
</body>
</html>
