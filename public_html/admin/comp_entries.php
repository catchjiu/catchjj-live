<?php
// Competition Entries Listing Page
session_start();
require_once __DIR__ . '/../db_config.php';

// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Check if user is logged in and has admin permissions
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

$competition_id = $_GET['competition_id'] ?? null;

if (!$competition_id) {
    // If no competition specified, show list of competitions
    $stmt = $link->prepare("SELECT id, name, date, location, status FROM competitions ORDER BY date DESC");
    $stmt->execute();
    $competitions = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Competition Entries - Select Competition</title>
        <style>
            body { font-family: Arial, sans-serif; margin: 20px; background-color: #f5f5f5; }
            .container { max-width: 800px; margin: 0 auto; background: white; padding: 20px; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
            h1 { color: #333; text-align: center; margin-bottom: 30px; }
            .competition-list { list-style: none; padding: 0; }
            .competition-item { 
                background: #f8f9fa; 
                margin: 10px 0; 
                padding: 15px; 
                border-radius: 5px; 
                border-left: 4px solid #007bff;
                transition: background-color 0.3s;
            }
            .competition-item:hover { background: #e9ecef; }
            .competition-item a { 
                text-decoration: none; 
                color: #333; 
                display: block; 
            }
            .competition-name { font-weight: bold; font-size: 1.1em; margin-bottom: 5px; }
            .competition-details { color: #666; font-size: 0.9em; }
            .status { 
                display: inline-block; 
                padding: 2px 8px; 
                border-radius: 12px; 
                font-size: 0.8em; 
                font-weight: bold;
                text-transform: uppercase;
            }
            .status-upcoming { background: #fff3cd; color: #856404; }
            .status-active { background: #d4edda; color: #155724; }
            .status-completed { background: #d1ecf1; color: #0c5460; }
            .status-cancelled { background: #f8d7da; color: #721c24; }
        </style>
    </head>
    <body>
        <div class="container">
            <h1>Select Competition</h1>
            <ul class="competition-list">
                <?php foreach ($competitions as $comp): ?>
                <li class="competition-item">
                    <a href="?competition_id=<?= htmlspecialchars($comp['id']) ?>">
                        <div class="competition-name"><?= htmlspecialchars($comp['name']) ?></div>
                        <div class="competition-details">
                            Date: <?= htmlspecialchars($comp['date']) ?> | 
                            Location: <?= htmlspecialchars($comp['location'] ?? 'TBD') ?> | 
                            Status: <span class="status status-<?= htmlspecialchars($comp['status']) ?>"><?= htmlspecialchars($comp['status']) ?></span>
                        </div>
                    </a>
                </li>
                <?php endforeach; ?>
            </ul>
        </div>
    </body>
    </html>
    <?php
    exit();
}

// Get competition details
$stmt = $link->prepare("SELECT id, name, date, location, status FROM competitions WHERE id = ?");
$stmt->bind_param("i", $competition_id);
$stmt->execute();
$result = $stmt->get_result();
if ($result->num_rows == 0) {
    die("Competition not found.");
}
$competition = $result->fetch_assoc();

// Get all confirmed competition entries grouped by division
$stmt = $link->prepare("
    SELECT 
        ce.id, ce.user_id, ce.belt_level, ce.age_division, ce.weight_class, ce.gender,
        ce.registration_status, ce.payment_status, ce.registration_date,
        u.first_name, u.last_name, u.profile_picture_url,
        a.id as academy_id, a.name as academy_name, a.logo_url
    FROM competition_entries ce
    JOIN users u ON ce.user_id = u.id
    LEFT JOIN academies a ON ce.academy_id = a.id
    WHERE ce.competition_id = ? AND ce.registration_status = 'confirmed'
    ORDER BY ce.age_division, ce.weight_class, ce.belt_level, ce.gender, u.last_name, u.first_name
");
$stmt->bind_param("i", $competition_id);
$stmt->execute();
$result = $stmt->get_result();

$entries = [];
$divisions = [];
$lonely_entries = []; // Entries that are the only ones in their division

while ($row = $result->fetch_assoc()) {
    $entries[] = $row;
    
    // Create division key
    $division_key = $row['age_division'] . '_' . $row['weight_class'] . '_' . $row['belt_level'] . '_' . $row['gender'];
    
    if (!isset($divisions[$division_key])) {
        $divisions[$division_key] = [];
    }
    $divisions[$division_key][] = $row;
}

// Find entries that are alone in their division
foreach ($divisions as $division_key => $division_entries) {
    if (count($division_entries) == 1) {
        $lonely_entries = array_merge($lonely_entries, $division_entries);
        unset($divisions[$division_key]);
    }
}

// Sort divisions by age, then weight, then belt, then gender
function sortDivisions($a, $b) {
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
    
    $belt_order = [
        'White' => 1, 'WHITE' => 1,
        'Blue' => 2, 'BLUE' => 2,
        'Purple' => 3, 'PURPLE' => 3,
        'Brown' => 4, 'BROWN' => 4,
        'Black' => 5, 'BLACK' => 5
    ];
    
    $gender_order = ['Male' => 1, 'MALE' => 1, 'Female' => 2, 'FEMALE' => 2];
    
    $a_parts = explode('_', $a);
    $b_parts = explode('_', $b);
    
    $a_age = $age_order[$a_parts[0]] ?? 10;
    $b_age = $age_order[$b_parts[0]] ?? 10;
    
    if ($a_age != $b_age) return $a_age - $b_age;
    
    $a_belt = $belt_order[$a_parts[2]] ?? 10;
    $b_belt = $belt_order[$b_parts[2]] ?? 10;
    
    if ($a_belt != $b_belt) return $a_belt - $b_belt;
    
    $a_gender = $gender_order[$a_parts[3]] ?? 10;
    $b_gender = $gender_order[$b_parts[3]] ?? 10;
    
    if ($a_gender != $b_gender) return $a_gender - $b_gender;
    
    return strcmp($a_parts[1], $b_parts[1]); // Sort by weight class alphabetically
}

uksort($divisions, 'sortDivisions');

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Competition Entries - <?= htmlspecialchars($competition['name']) ?></title>
    <style>
        body { 
            font-family: Arial, sans-serif; 
            margin: 0; 
            padding: 20px; 
            background-color: #f5f5f5; 
            line-height: 1.6;
        }
        .container { 
            max-width: 1200px; 
            margin: 0 auto; 
            background: white; 
            padding: 20px; 
            border-radius: 8px; 
            box-shadow: 0 2px 10px rgba(0,0,0,0.1); 
        }
        .header { 
            text-align: center; 
            margin-bottom: 30px; 
            padding-bottom: 20px; 
            border-bottom: 2px solid #007bff;
        }
        .header h1 { 
            color: #333; 
            margin: 0 0 10px 0; 
            font-size: 2.2em;
        }
        .competition-info { 
            color: #666; 
            font-size: 1.1em; 
        }
        .division { 
            margin-bottom: 30px; 
            border: 1px solid #ddd; 
            border-radius: 8px; 
            overflow: hidden;
        }
        .division-header { 
            background: linear-gradient(135deg, #007bff, #0056b3); 
            color: white; 
            padding: 15px 20px; 
            font-weight: bold; 
            font-size: 1.2em;
        }
        .division-content { 
            padding: 0; 
        }
        .competitor { 
            display: flex; 
            align-items: center; 
            padding: 12px 20px; 
            border-bottom: 1px solid #eee; 
            transition: background-color 0.3s;
        }
        .competitor:hover { 
            background-color: #f8f9fa; 
        }
        .competitor:last-child { 
            border-bottom: none; 
        }
        .competitor-info { 
            flex: 1; 
            display: flex; 
            align-items: center;
        }
        .profile-pic { 
            width: 40px; 
            height: 40px; 
            border-radius: 50%; 
            margin-right: 15px; 
            object-fit: cover;
            border: 2px solid #ddd;
        }
        .competitor-details { 
            flex: 1; 
        }
        .competitor-name { 
            font-weight: bold; 
            color: #333; 
            margin-bottom: 2px;
        }
        .academy-name { 
            color: #666; 
            font-size: 0.9em; 
        }
        .competitor-stats { 
            display: flex; 
            gap: 20px; 
            color: #666; 
            font-size: 0.9em;
        }
        .stat { 
            display: flex; 
            flex-direction: column; 
            align-items: center;
        }
        .stat-label { 
            font-size: 0.8em; 
            color: #999; 
            margin-bottom: 2px;
        }
        .stat-value { 
            font-weight: bold; 
            color: #333;
        }
        .lonely-entries { 
            margin-top: 40px; 
            padding-top: 20px; 
            border-top: 2px solid #ffc107;
        }
        .lonely-entries h2 { 
            color: #856404; 
            margin-bottom: 20px; 
            font-size: 1.5em;
        }
        .lonely-entry { 
            background: #fff3cd; 
            border: 1px solid #ffeaa7; 
            border-radius: 5px; 
            padding: 15px; 
            margin-bottom: 10px; 
            display: flex; 
            align-items: center;
        }
        .lonely-entry .competitor-info { 
            flex: 1; 
        }
        .lonely-entry .division-info { 
            color: #856404; 
            font-weight: bold; 
            margin-left: 20px;
        }
        .no-entries { 
            text-align: center; 
            color: #666; 
            font-style: italic; 
            padding: 40px;
        }
        .back-link { 
            display: inline-block; 
            margin-bottom: 20px; 
            color: #007bff; 
            text-decoration: none; 
            font-weight: bold;
        }
        .back-link:hover { 
            text-decoration: underline; 
        }
        @media (max-width: 768px) {
            .competitor { 
                flex-direction: column; 
                align-items: flex-start; 
                gap: 10px;
            }
            .competitor-stats { 
                flex-wrap: wrap; 
                gap: 10px;
            }
            .lonely-entry { 
                flex-direction: column; 
                align-items: flex-start; 
                gap: 10px;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <a href="competition_planner.php" class="back-link">← Back to Competition Planner</a>
        
        <div class="header">
            <h1>Competition Entries</h1>
            <div class="competition-info">
                <strong><?= htmlspecialchars($competition['name']) ?></strong><br>
                Date: <?= htmlspecialchars($competition['date']) ?> | 
                Location: <?= htmlspecialchars($competition['location'] ?? 'TBD') ?> | 
                Status: <?= htmlspecialchars($competition['status']) ?>
            </div>
        </div>

        <?php if (empty($divisions) && empty($lonely_entries)): ?>
            <div class="no-entries">
                <h2>No Confirmed Entries</h2>
                <p>There are no confirmed entries for this competition yet.</p>
            </div>
        <?php else: ?>

            <?php foreach ($divisions as $division_key => $division_entries): ?>
                <?php 
                $parts = explode('_', $division_key);
                $age_division = $parts[0];
                $weight_class = $parts[1];
                $belt_level = $parts[2];
                $gender = $parts[3];
                ?>
                <div class="division">
                    <div class="division-header">
                        <?= htmlspecialchars($age_division) ?> - <?= htmlspecialchars($weight_class) ?> - <?= htmlspecialchars($belt_level) ?> - <?= htmlspecialchars($gender) ?>
                        <span style="float: right; font-size: 0.9em; opacity: 0.9;">
                            <?= count($division_entries) ?> competitor<?= count($division_entries) != 1 ? 's' : '' ?>
                        </span>
                    </div>
                    <div class="division-content">
                        <?php foreach ($division_entries as $entry): ?>
                            <div class="competitor">
                                <div class="competitor-info">
                                    <img src="<?= htmlspecialchars($entry['profile_picture_url'] ?? '../uploads/default-avatar.png') ?>" 
                                         alt="Profile" class="profile-pic" 
                                         onerror="this.src='../uploads/default-avatar.png'">
                                    <div class="competitor-details">
                                        <div class="competitor-name">
                                            <?= htmlspecialchars($entry['first_name'] . ' ' . $entry['last_name']) ?>
                                        </div>
                                        <div class="academy-name">
                                            <?= htmlspecialchars($entry['academy_name'] ?? 'No Academy') ?>
                                        </div>
                                    </div>
                                </div>
                                <div class="competitor-stats">
                                    <div class="stat">
                                        <div class="stat-label">Weight</div>
                                        <div class="stat-value"><?= htmlspecialchars($entry['weight']) ?>kg</div>
                                    </div>
                                    <div class="stat">
                                        <div class="stat-label">Payment</div>
                                        <div class="stat-value" style="color: <?= $entry['payment_status'] == 'paid' ? '#28a745' : '#dc3545' ?>">
                                            <?= htmlspecialchars(ucfirst($entry['payment_status'])) ?>
                                        </div>
                                    </div>
                                    <div class="stat">
                                        <div class="stat-label">Registered</div>
                                        <div class="stat-value"><?= date('M j', strtotime($entry['registration_date'])) ?></div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endforeach; ?>

            <?php if (!empty($lonely_entries)): ?>
                <div class="lonely-entries">
                    <h2>⚠️ Entries Without Competitors</h2>
                    <p>The following entries are confirmed but don't have any competitors in their division:</p>
                    
                    <?php foreach ($lonely_entries as $entry): ?>
                        <div class="lonely-entry">
                            <div class="competitor-info">
                                <img src="<?= htmlspecialchars($entry['profile_picture_url'] ?? '../uploads/default-avatar.png') ?>" 
                                     alt="Profile" class="profile-pic" 
                                     onerror="this.src='../uploads/default-avatar.png'">
                                <div class="competitor-details">
                                    <div class="competitor-name">
                                        <?= htmlspecialchars($entry['first_name'] . ' ' . $entry['last_name']) ?>
                                    </div>
                                    <div class="academy-name">
                                        <?= htmlspecialchars($entry['academy_name'] ?? 'No Academy') ?>
                                    </div>
                                </div>
                            </div>
                            <div class="division-info">
                                <?= htmlspecialchars($entry['age_division']) ?> - <?= htmlspecialchars($entry['weight_class']) ?> - <?= htmlspecialchars($entry['belt_level']) ?> - <?= htmlspecialchars($entry['gender']) ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

        <?php endif; ?>
    </div>
</body>
</html>
