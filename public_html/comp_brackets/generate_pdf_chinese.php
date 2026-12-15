<?php
require_once '../db_config.php';

// Set content type for PDF
header('Content-Type: text/html; charset=UTF-8');
header('Content-Disposition: inline; filename="competitor_list_' . date('Y-m-d') . '.html"');

// Query to get all confirmed competitors with their details
$sql = "
    SELECT 
        ce.id as entry_id,
        CONCAT(u.first_name, ' ', u.last_name) as competitor_name,
        a.name as academy_name,
        ce.belt_level,
        ce.age_division,
        ce.weight_class,
        ce.payment_status,
        c.name as competition_name,
        ce.weight
    FROM competition_entries ce
    JOIN users u ON ce.user_id = u.id
    LEFT JOIN academies a ON u.academy_id = a.id
    JOIN competitions c ON ce.competition_id = c.id
    WHERE ce.registration_status = 'confirmed'
    ORDER BY c.name, ce.age_division, ce.weight_class, ce.belt_level, competitor_name
";

$result = mysqli_query($link, $sql);

if (!$result) {
    die("Error: " . mysqli_error($link));
}

$competitors = mysqli_fetch_all($result, MYSQLI_ASSOC);

// Group competitors by competition
$competitions = [];
foreach ($competitors as $competitor) {
    $comp_name = $competitor['competition_name'];
    if (!isset($competitions[$comp_name])) {
        $competitions[$comp_name] = [];
    }
    $competitions[$comp_name][] = $competitor;
}

?>
<!DOCTYPE html>
<html lang="zh-TW">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Competitor List - Confirmed Entries</title>
    <style>
        @media print {
            @page {
                margin: 15mm;
                size: A4 landscape;
            }
            body {
                font-size: 10px;
                line-height: 1.2;
            }
            .no-print {
                display: none;
            }
            .page-break {
                page-break-before: always;
            }
        }
        
        body {
            font-family: "Microsoft YaHei", "SimSun", "Arial Unicode MS", Arial, sans-serif;
            font-size: 12px;
            line-height: 1.4;
            margin: 0;
            padding: 20px;
            background-color: white;
            color: #333;
        }
        
        .header {
            text-align: center;
            margin-bottom: 30px;
            border-bottom: 2px solid #333;
            padding-bottom: 15px;
        }
        
        .header h1 {
            font-size: 24px;
            margin: 0;
            color: #333;
        }
        
        .header p {
            font-size: 14px;
            margin: 5px 0 0 0;
            color: #666;
        }
        
        .competition-section {
            margin-bottom: 30px;
        }
        
        .competition-title {
            background: #e9ecef;
            padding: 12px 15px;
            margin: 20px 0 10px 0;
            border-left: 4px solid #667eea;
            font-size: 16px;
            font-weight: bold;
            color: #495057;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
            background: white;
        }
        
        th, td {
            border: 1px solid #333;
            padding: 6px 8px;
            text-align: left;
            vertical-align: top;
            word-wrap: break-word;
        }
        
        th {
            background-color: #667eea;
            color: white;
            font-weight: bold;
            text-align: center;
            font-size: 11px;
        }
        
        tr:nth-child(even) {
            background-color: #f9f9f9;
        }
        
        .weight-column {
            text-align: center;
            width: 80px;
        }
        
        .name-column {
            width: 120px;
        }
        
        .academy-column {
            width: 100px;
        }
        
        .belt-column {
            width: 60px;
        }
        
        .age-column {
            width: 80px;
        }
        
        .weight-class-column {
            width: 100px;
        }
        
        .payment-column {
            width: 80px;
        }
        
        .print-button {
            position: fixed;
            top: 20px;
            right: 20px;
            background: #dc3545;
            color: white;
            border: none;
            padding: 12px 24px;
            border-radius: 4px;
            cursor: pointer;
            font-size: 14px;
            z-index: 1000;
        }
        
        .print-button:hover {
            background: #c82333;
        }
    </style>
</head>
<body>
    <button class="print-button no-print" onclick="window.print()">
        🖨️ Print to PDF
    </button>
    
    <div class="header">
        <h1>Competitor List - Confirmed Entries</h1>
        <p>Generated on: <?php echo date('F j, Y'); ?></p>
    </div>
    
    <?php if (empty($competitions)): ?>
        <div style="text-align: center; padding: 60px 20px; color: #6c757d;">
            <h3>No Confirmed Competitors</h3>
            <p>There are currently no confirmed competition entries.</p>
        </div>
    <?php else: ?>
        <?php foreach ($competitions as $comp_name => $comp_competitors): ?>
            <div class="competition-section">
                <div class="competition-title">
                    <?php echo htmlspecialchars($comp_name); ?>
                    <span style="float: right; font-size: 0.8em; font-weight: normal;">
                        <?php echo count($comp_competitors); ?> competitors
                    </span>
                </div>
                
                <table>
                    <thead>
                        <tr>
                            <th class="name-column">Name</th>
                            <th class="academy-column">Academy</th>
                            <th class="belt-column">Belt</th>
                            <th class="age-column">Age Division</th>
                            <th class="weight-class-column">Weight Class</th>
                            <th class="weight-column">Weight (kg)</th>
                            <th class="payment-column">Payment</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($comp_competitors as $competitor): ?>
                            <tr>
                                <td class="name-column"><?php echo htmlspecialchars($competitor['competitor_name']); ?></td>
                                <td class="academy-column"><?php echo htmlspecialchars($competitor['academy_name'] ?? 'N/A'); ?></td>
                                <td class="belt-column"><?php echo htmlspecialchars($competitor['belt_level']); ?></td>
                                <td class="age-column"><?php echo htmlspecialchars($competitor['age_division']); ?></td>
                                <td class="weight-class-column"><?php echo htmlspecialchars($competitor['weight_class']); ?></td>
                                <td class="weight-column"></td>
                                <td class="payment-column"><?php echo htmlspecialchars($competitor['payment_status']); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
    
    <script>
        // Auto-print when page loads (optional)
        // window.onload = function() { window.print(); }
    </script>
</body>
</html>

<?php
mysqli_close($link);
?>

