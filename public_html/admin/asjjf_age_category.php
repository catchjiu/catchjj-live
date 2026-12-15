<?php
/**
 * ASJJF Age Category Overview
 * Lists all child members with their belt level and ASJJF age division
 */

require_once '../db_config.php';
require_once 'admin_auth.php';

requireAdminAccess(['admin', 'coach']);

date_default_timezone_set('Asia/Taipei');

$age_categories = [
    'Kid 1' => ['start_year' => 2021, 'end_year' => 2022],
    'Kid 2' => ['start_year' => 2019, 'end_year' => 2020],
    'Kid 3' => ['start_year' => 2017, 'end_year' => 2018],
    'Kid 4' => ['start_year' => 2015, 'end_year' => 2016],
    'Kid 5' => ['start_year' => 2013, 'end_year' => 2014],
    'Kid 6' => ['start_year' => 2011, 'end_year' => 2012]
];

$category_order = array_keys($age_categories);
$category_order[] = 'Outside Range';
$category_order[] = 'No DOB';

function determineAgeCategory(?string $dob, array $categories): string
{
    if (empty($dob) || $dob === '0000-00-00') {
        return 'No DOB';
    }

    $timestamp = strtotime($dob);
    if ($timestamp === false) {
        return 'No DOB';
    }

    $year = (int)date('Y', $timestamp);

    foreach ($categories as $label => $range) {
        if ($year >= $range['start_year'] && $year <= $range['end_year']) {
            return $label;
        }
    }

    return 'Outside Range';
}

function calculateAge(?string $dob): ?int
{
    if (empty($dob) || $dob === '0000-00-00') {
        return null;
    }

    try {
        $dobDate = new DateTime($dob);
        $today = new DateTime();
        $diff = $dobDate->diff($today);
        if ($diff->invert === 1) {
            return null; // Future date supplied
        }
        return $diff->y;
    } catch (Exception $e) {
        return null;
    }
}

function normalizeBelt(?string $belt_raw): string
{
    if (empty($belt_raw)) {
        return '';
    }

    $belt = trim($belt_raw);
    $belt = preg_replace('/\s*Belt$/i', '', $belt);
    return ucfirst(strtolower($belt));
}

function getBeltClass(string $belt): string
{
    switch (strtolower($belt)) {
        case 'white':
            return 'belt-white';
        case 'yellow':
            return 'belt-yellow';
        case 'orange':
            return 'belt-orange';
        case 'green':
            return 'belt-green';
        case 'blue':
            return 'belt-blue';
        case 'purple':
            return 'belt-purple';
        case 'brown':
            return 'belt-brown';
        case 'black':
            return 'belt-black';
        case 'grey':
            return 'belt-grey';
        default:
            return 'belt-default';
    }
}

$category_index = array_flip($category_order);

$category_filter = isset($_GET['category']) ? trim($_GET['category']) : '';
if ($category_filter !== '' && !isset($category_index[$category_filter])) {
    $category_filter = '';
}

$category_counts = array_fill_keys($category_order, 0);
$children = [];

$sql = "SELECT id, first_name, last_name, profile_picture_url, belt_color, dob
        FROM users
        WHERE role = 'member' AND LOWER(member_type) = 'child'";

if ($result = mysqli_query($link, $sql)) {
    while ($row = mysqli_fetch_assoc($result)) {
        $category = determineAgeCategory($row['dob'] ?? '', $age_categories);

        if (!isset($category_counts[$category])) {
            $category_counts[$category] = 0;
            $category_order[] = $category;
        }
        $category_counts[$category]++;

        if ($category_filter !== '' && $category !== $category_filter) {
            continue;
        }

        $belt_clean = normalizeBelt($row['belt_color'] ?? '');
        $belt_display = $belt_clean !== '' ? $belt_clean . ' Belt' : 'Belt Not Set';
        $belt_class = getBeltClass($belt_clean);

        $age = calculateAge($row['dob'] ?? '');

        $dob_formatted = '';
        if (!empty($row['dob']) && strtotime($row['dob'])) {
            $dob_formatted = date('F j, Y', strtotime($row['dob']));
        }

        $image_url = '';
        if (!empty($row['profile_picture_url'])) {
            $normalized_path = ltrim($row['profile_picture_url'], '/');
            $full_path = __DIR__ . '/../' . $normalized_path;
            if (file_exists($full_path)) {
                $image_url = '../' . $normalized_path;
            }
        }

        $children[] = [
            'id' => (int)$row['id'],
            'first_name' => $row['first_name'] ?? '',
            'last_name' => $row['last_name'] ?? '',
            'full_name' => trim(($row['first_name'] ?? '') . ' ' . ($row['last_name'] ?? '')),
            'belt_display' => $belt_display,
            'belt_class' => $belt_class,
            'category' => $category,
            'age' => $age,
            'dob' => $row['dob'] ?? '',
            'dob_formatted' => $dob_formatted,
            'image_url' => $image_url
        ];
    }
    mysqli_free_result($result);
} else {
    $error = 'Error fetching members: ' . mysqli_error($link);
}

mysqli_close($link);

$category_index = array_flip($category_order);
$total_children = array_sum($category_counts);
$visible_count = count($children);

usort($children, function (array $a, array $b) use ($category_index) {
    $catA = $category_index[$a['category']] ?? PHP_INT_MAX;
    $catB = $category_index[$b['category']] ?? PHP_INT_MAX;

    if ($catA === $catB) {
        $last_cmp = strcasecmp($a['last_name'], $b['last_name']);
        if ($last_cmp !== 0) {
            return $last_cmp;
        }
        return strcasecmp($a['first_name'], $b['first_name']);
    }

    return $catA <=> $catB;
});

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ASJJF Age Categories - Catch Jiu Jitsu Admin</title>
    <link rel="icon" type="image/png" href="../favicon.png">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif;
            background: #f8f9fa;
            color: #000;
            line-height: 1.6;
            min-height: 100vh;
        }

        .header-section {
            background: linear-gradient(135deg, #282420 0%, #1a1714 100%);
            padding: 70px 40px 50px 40px;
            text-align: center;
            position: relative;
            overflow: hidden;
        }

        .header-section::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100"><defs><pattern id="grid" width="10" height="10" patternUnits="userSpaceOnUse"><path d="M 10 0 L 0 0 0 10" fill="none" stroke="%23B8A17B" stroke-width="0.5" opacity="0.08"/></pattern></defs><rect width="100" height="100" fill="url(%23grid)"/></svg>');
            opacity: 0.4;
        }

        .header-content {
            position: relative;
            z-index: 1;
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 18px;
        }

        .catch-logo-box {
            display: inline-flex;
            align-items: center;
            border: 2px solid #B8A17B;
            padding: 6px 16px;
            background: rgba(40, 36, 32, 0.8);
            border-radius: 999px;
            text-transform: uppercase;
            letter-spacing: 2px;
            font-size: 12px;
            color: #B8A17B;
        }

        .header-title {
            color: white;
            font-size: 50px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 4px;
        }

        .header-subtitle {
            color: #B8A17B;
            font-size: 16px;
            text-transform: uppercase;
            letter-spacing: 3px;
            font-weight: 500;
        }

        .container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 60px 30px 80px 30px;
        }

        .back-link {
            display: inline-block;
            margin-bottom: 20px;
            color: #282420;
            text-decoration: none;
            font-weight: 600;
            padding: 10px 20px;
            border: 2px solid #282420;
            border-radius: 8px;
            transition: all 0.3s;
        }

        .back-link:hover {
            background: #282420;
            color: #fff;
        }

        .filter-section {
            background: white;
            padding: 25px 30px;
            border-radius: 12px;
            box-shadow: 0 4px 18px rgba(40, 36, 32, 0.1);
            margin-bottom: 25px;
            display: flex;
            flex-wrap: wrap;
            gap: 18px;
            align-items: center;
        }

        .filter-section label {
            font-weight: 600;
            color: #282420;
            font-size: 16px;
        }

        .filter-section select {
            padding: 10px 18px;
            border: 2px solid #e8e8e8;
            border-radius: 8px;
            font-size: 16px;
            min-width: 220px;
            background: white;
            transition: all 0.3s;
        }

        .filter-section select:focus {
            outline: none;
            border-color: #282420;
            box-shadow: 0 0 0 3px rgba(40, 36, 32, 0.1);
        }

        .filter-buttons {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
        }

        .filter-btn {
            padding: 10px 18px;
            border: 2px solid #282420;
            border-radius: 999px;
            background: white;
            color: #282420;
            font-weight: 600;
            text-decoration: none;
            transition: all 0.3s;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .filter-btn .badge {
            background: #282420;
            color: white;
            border-radius: 999px;
            padding: 2px 9px;
            font-size: 12px;
            font-weight: 600;
        }

        .filter-btn:hover,
        .filter-btn.active {
            background: #282420;
            color: white;
        }

        .filter-btn.active .badge {
            background: white;
            color: #282420;
        }

        .summary-bar {
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
            align-items: center;
            margin-bottom: 25px;
            font-size: 15px;
            color: #4a4540;
        }

        .summary-bar strong {
            font-size: 18px;
            color: #282420;
        }

        .summary-filter {
            background: rgba(40, 36, 32, 0.08);
            padding: 6px 12px;
            border-radius: 999px;
            font-weight: 600;
            color: #282420;
        }

        .clear-filter {
            color: #b45309;
            text-decoration: none;
            font-weight: 600;
        }

        .clear-filter:hover {
            text-decoration: underline;
        }

        .members-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(360px, 1fr));
            gap: 35px;
        }

        .member-card {
            background: white;
            border-radius: 14px;
            overflow: hidden;
            box-shadow: 0 8px 28px rgba(40, 36, 32, 0.12);
            display: flex;
            flex-direction: column;
            transition: all 0.35s cubic-bezier(0.175, 0.885, 0.32, 1.275);
        }

        .member-card:hover {
            transform: translateY(-6px);
            box-shadow: 0 16px 40px rgba(40, 36, 32, 0.22);
        }

        .member-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, #282420 0%, #B8A17B 50%, #282420 100%);
        }

        .member-portrait {
            width: 100%;
            padding-top: 150%;
            position: relative;
            background: linear-gradient(135deg, #f1f1f1 0%, #e2e2e2 100%);
            overflow: hidden;
        }

        .member-portrait img {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.4s ease;
        }

        .member-card:hover .member-portrait img {
            transform: scale(1.05);
        }

        .member-portrait-placeholder {
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            color: #B8A17B;
            background: linear-gradient(135deg, #282420 0%, #1a1714 100%);
            gap: 6px;
            font-size: 46px;
        }

        .member-portrait-placeholder span {
            font-size: 13px;
            color: rgba(255, 255, 255, 0.75);
            letter-spacing: 1px;
        }

        .member-info {
            padding: 28px 26px;
            display: flex;
            flex-direction: column;
            gap: 16px;
        }

        .member-top {
            display: flex;
            align-items: center;
            gap: 12px;
            flex-wrap: wrap;
        }

        .category-badge {
            background: #B8A17B;
            color: #282420;
            padding: 6px 14px;
            border-radius: 999px;
            font-weight: 700;
            font-size: 13px;
            letter-spacing: 1px;
            text-transform: uppercase;
        }

        .age-pill {
            background: rgba(40, 36, 32, 0.08);
            color: #282420;
            padding: 5px 12px;
            border-radius: 999px;
            font-weight: 600;
            font-size: 13px;
        }

        .member-name {
            font-size: 26px;
            font-weight: 700;
            color: #1f1b17;
            letter-spacing: 0.5px;
        }

        .belt-badge {
            display: inline-block;
            padding: 7px 18px;
            border-radius: 999px;
            font-weight: 600;
            letter-spacing: 0.8px;
            text-transform: uppercase;
            font-size: 13px;
            color: #fff;
        }

        .belt-white { background: linear-gradient(135deg, #f3f4f6 0%, #e5e7eb 100%); color: #1f2937; }
        .belt-yellow { background: linear-gradient(135deg, #facc15 0%, #eab308 100%); }
        .belt-orange { background: linear-gradient(135deg, #f97316 0%, #ea580c 100%); }
        .belt-green { background: linear-gradient(135deg, #22c55e 0%, #16a34a 100%); }
        .belt-blue { background: linear-gradient(135deg, #3b82f6 0%, #2563eb 100%); }
        .belt-purple { background: linear-gradient(135deg, #8b5cf6 0%, #7c3aed 100%); }
        .belt-brown { background: linear-gradient(135deg, #92400e 0%, #78350f 100%); }
        .belt-black { background: linear-gradient(135deg, #111827 0%, #000000 100%); }
        .belt-grey { background: linear-gradient(135deg, #9ca3af 0%, #6b7280 100%); }
        .belt-default { background: linear-gradient(135deg, #6b7280 0%, #4b5563 100%); }

        .member-meta {
            display: flex;
            flex-direction: column;
            gap: 6px;
            font-size: 14px;
            color: #4b4b4b;
        }

        .member-meta strong {
            color: #282420;
        }

        .member-meta .muted {
            color: #9ca3af;
            font-style: italic;
        }

        .error-message {
            background: #f8d7da;
            color: #721c24;
            padding: 25px;
            border-left: 5px solid #dc3545;
            border-radius: 8px;
            margin: 30px 0;
        }

        .empty-state {
            background: white;
            border-radius: 12px;
            padding: 80px 30px;
            text-align: center;
            box-shadow: 0 8px 25px rgba(40, 36, 32, 0.1);
            color: #4a4a4a;
        }

        .empty-state-icon {
            font-size: 70px;
            margin-bottom: 20px;
            opacity: 0.4;
        }

        @media (max-width: 1024px) {
            .members-grid {
                grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            }
        }

        @media (max-width: 768px) {
            .header-title {
                font-size: 36px;
            }

            .container {
                padding: 40px 20px;
            }

            .filter-section {
                flex-direction: column;
                align-items: stretch;
            }

            .filter-buttons {
                justify-content: flex-start;
            }
        }
    </style>
</head>
<body>
    <div class="header-section">
        <div class="header-content">
            <div class="catch-logo-box">Catch Admin</div>
            <h1 class="header-title">ASJJF Age Categories</h1>
            <p class="header-subtitle">Child members · age divisions · belt levels</p>
        </div>
    </div>

    <div class="container">
        <a href="admin_dashboard.php" class="back-link">← Back to Dashboard</a>

        <div class="filter-section">
            <label for="category_filter">Filter by Age Division:</label>
            <select id="category_filter" onchange="window.location.href = this.value ? 'asjjf_age_category.php?category=' + encodeURIComponent(this.value) : 'asjjf_age_category.php';">
                <option value="" <?php echo $category_filter === '' ? 'selected' : ''; ?>>All Categories (<?php echo $total_children; ?>)</option>
                <?php foreach ($category_order as $label): ?>
                    <option value="<?php echo htmlspecialchars($label); ?>" <?php echo $category_filter === $label ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($label); ?> (<?php echo $category_counts[$label] ?? 0; ?>)
                    </option>
                <?php endforeach; ?>
            </select>
            <div class="filter-buttons">
                <a href="asjjf_age_category.php" class="filter-btn <?php echo $category_filter === '' ? 'active' : ''; ?>">
                    Show All
                    <span class="badge"><?php echo $total_children; ?></span>
                </a>
                <?php foreach ($category_order as $label): ?>
                    <a href="asjjf_age_category.php?category=<?php echo urlencode($label); ?>" class="filter-btn <?php echo $category_filter === $label ? 'active' : ''; ?>">
                        <?php echo htmlspecialchars($label); ?>
                        <span class="badge"><?php echo $category_counts[$label] ?? 0; ?></span>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="summary-bar">
            <span><strong><?php echo $visible_count; ?></strong> <?php echo $visible_count === 1 ? 'child' : 'children'; ?> shown</span>
            <?php if ($category_filter !== ''): ?>
                <span class="summary-filter">Category: <?php echo htmlspecialchars($category_filter); ?></span>
                <a class="clear-filter" href="asjjf_age_category.php">Clear filter</a>
            <?php endif; ?>
        </div>

        <?php if (isset($error)): ?>
            <div class="error-message">
                ❌ <?php echo htmlspecialchars($error); ?>
            </div>
        <?php elseif (empty($children)): ?>
            <div class="empty-state">
                <div class="empty-state-icon">🥋</div>
                <h2>No child members found</h2>
                <p><?php echo $category_filter ? 'No members match the ' . htmlspecialchars($category_filter) . ' division.' : 'Add child members to see them listed here.'; ?></p>
                <?php if ($category_filter): ?>
                    <br>
                    <a href="asjjf_age_category.php" class="clear-filter">Show all categories</a>
                <?php endif; ?>
            </div>
        <?php else: ?>
            <div class="members-grid">
                <?php foreach ($children as $child): ?>
                    <div class="member-card">
                        <div class="member-portrait">
                            <?php if (!empty($child['image_url'])): ?>
                                <img src="<?php echo htmlspecialchars($child['image_url']); ?>" alt="<?php echo htmlspecialchars($child['full_name']); ?>">
                            <?php else: ?>
                                <div class="member-portrait-placeholder">
                                    🥋
                                    <span>No Photo</span>
                                </div>
                            <?php endif; ?>
                        </div>
                        <div class="member-info">
                            <div class="member-top">
                                <span class="category-badge"><?php echo htmlspecialchars($child['category']); ?></span>
                                <?php if ($child['age'] !== null): ?>
                                    <span class="age-pill"><?php echo $child['age']; ?> yrs</span>
                                <?php endif; ?>
                            </div>
                            <h2 class="member-name"><?php echo htmlspecialchars($child['full_name']); ?></h2>
                            <span class="belt-badge <?php echo htmlspecialchars($child['belt_class']); ?>"><?php echo htmlspecialchars($child['belt_display']); ?></span>
                            <div class="member-meta">
                                <strong>Date of Birth:</strong>
                                <?php if ($child['dob_formatted']): ?>
                                    <span><?php echo htmlspecialchars($child['dob_formatted']); ?></span>
                                <?php else: ?>
                                    <span class="muted">Not provided</span>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>

