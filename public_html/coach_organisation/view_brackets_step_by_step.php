<?php
// Step-by-step view_brackets to find the exact issue
session_start();
require_once '../db_config.php';

// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h2>Step-by-Step Brackets View</h2>";

// Step 1: Authentication
echo "<h3>Step 1: Authentication</h3>";
if ((!isset($_SESSION["admin_loggedin"]) || $_SESSION["admin_loggedin"] !== true) && 
    (!isset($_SESSION["id"]) || !in_array($_SESSION["role"], ['admin', 'coach']))) {
    echo "❌ Not authenticated<br>";
    exit;
}
if (!isset($_SESSION["admin_loggedin"]) && isset($_SESSION["id"]) && in_array($_SESSION["role"], ['admin', 'coach'])) {
    $_SESSION["admin_loggedin"] = true;
}
echo "✅ Authenticated<br>";

// Step 2: Get competition
echo "<h3>Step 2: Get Competition</h3>";
$competition_id = 3;
$competition = null;
$stmt = $link->prepare("SELECT id, name, date, location, status, start_time FROM competitions WHERE id = ?");
$stmt->bind_param("i", $competition_id);
$stmt->execute();
$result = $stmt->get_result();
if ($result->num_rows > 0) {
    $competition = $result->fetch_assoc();
}
echo "✅ Competition: " . htmlspecialchars($competition['name']) . "<br>";

// Step 3: Get brackets
echo "<h3>Step 3: Get Brackets</h3>";
$brackets = [];
$stmt = $link->prepare("SELECT division_key, bracket_data FROM competition_brackets WHERE competition_id = ?");
$stmt->bind_param("i", $competition_id);
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $brackets[$row['division_key']] = json_decode($row['bracket_data'], true);
}
echo "✅ Found " . count($brackets) . " brackets<br>";

// Step 4: Get match schedule
echo "<h3>Step 4: Get Match Schedule</h3>";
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
echo "✅ Found " . count($match_schedule) . " scheduled matches<br>";

// Step 5: Test helper functions
echo "<h3>Step 5: Test Helper Functions</h3>";

// Test formatMatchTime function
function formatMatchTime($competition_start_time, $offset_minutes) {
    if (!$competition_start_time) {
        $hours = floor($offset_minutes / 60);
        $minutes = $offset_minutes % 60;
        return sprintf('%02d:%02d', $hours, $minutes);
    }
    
    $start_time = new DateTime($competition_start_time);
    $start_time->add(new DateInterval('PT' . $offset_minutes . 'M'));
    return $start_time->format('H:i');
}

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

echo "✅ Helper functions defined<br>";

// Step 6: Test competitor details query
echo "<h3>Step 6: Test Competitor Details</h3>";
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
echo "✅ Found " . count($competitor_details) . " competitor details<br>";

// Step 7: Test HTML generation
echo "<h3>Step 7: Test HTML Generation</h3>";
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bracket View - <?php echo htmlspecialchars($competition['name']); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<body>
    <div class="container my-5">
        <h1><?php echo htmlspecialchars($competition['name']); ?></h1>
        
        <div class="alert alert-info">
            <h4>Debug Info</h4>
            <p><strong>Found <?php echo count($brackets); ?> bracket(s) for this competition.</p>
            <p><strong>Bracket keys:</strong> <?php echo implode(', ', array_keys($brackets)); ?></p>
        </div>
        
        <?php
        $bracket_counter = 0;
        foreach ($brackets as $division_key => $division_brackets): 
            $bracket_counter++;
            
            // Get matches based on bracket type
            $matches = [];
            if (isset($division_brackets['type']) && $division_brackets['type'] === 'double') {
                $matches = $division_brackets['winners_bracket']['matches'] ?? [];
            } else {
                $matches = $division_brackets['matches'] ?? [];
            }
            
            echo "<!-- Processing bracket $bracket_counter: $division_key -->";
        ?>
            <div class="card mb-3">
                <div class="card-header bg-primary text-white">
                    <h4 class="mb-0">
                        <i class="fas fa-trophy me-2"></i>
                        <?php 
                        $parts = explode('_', $division_key);
                        echo htmlspecialchars(implode(' - ', $parts));
                        ?>
                    </h4>
                </div>
                <div class="card-body">
                    <p><strong>Type:</strong> <?php echo isset($division_brackets['type']) && $division_brackets['type'] === 'double' ? 'Double Elimination' : 'Single Elimination'; ?></p>
                    <p><strong>Matches:</strong> <?php echo count($matches); ?></p>
                    
                    <?php if (!empty($matches)): ?>
                        <h5>Matches:</h5>
                        <ul>
                            <?php foreach (array_slice($matches, 0, 3) as $match): ?>
                                <li>
                                    Match <?php echo $match['match_number']; ?> - Round <?php echo $match['round']; ?>
                                    <?php if (isset($match['competitor1'])): ?>
                                        - <?php echo htmlspecialchars($match['competitor1']['first_name'] . ' ' . $match['competitor1']['last_name']); ?>
                                    <?php endif; ?>
                                    <?php if (isset($match['competitor2'])): ?>
                                        vs <?php echo htmlspecialchars($match['competitor2']['first_name'] . ' ' . $match['competitor2']['last_name']); ?>
                                    <?php endif; ?>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                    
                    <a href="view_individual_bracket.php?competition_id=<?php echo $competition_id; ?>&division_key=<?php echo urlencode($division_key); ?>" class="btn btn-primary">
                        <i class="fas fa-eye me-2"></i>View Bracket
                    </a>
                </div>
            </div>
        <?php endforeach; ?>
        
        <div class="alert alert-success">
            <p><strong>Bracket count in loop:</strong> <?php echo $bracket_counter; ?></p>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
