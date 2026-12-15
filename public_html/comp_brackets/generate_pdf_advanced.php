<?php
require_once '../db_config.php';

// Simple PDF generation using HTML with proper Chinese font support
function generatePDF($competitions) {
    $html = '
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <style>
        @page {
            margin: 20mm;
            size: A4 landscape;
        }
        body {
            font-family: "Microsoft YaHei", "SimSun", "Arial Unicode MS", Arial, sans-serif;
            font-size: 10px;
            line-height: 1.3;
            margin: 0;
            padding: 0;
            color: #333;
        }
        .header {
            text-align: center;
            margin-bottom: 20px;
            border-bottom: 2px solid #333;
            padding-bottom: 10px;
        }
        .header h1 {
            font-size: 18px;
            margin: 0;
            color: #333;
        }
        .header p {
            font-size: 12px;
            margin: 5px 0 0 0;
            color: #666;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
            page-break-inside: avoid;
        }
        th, td {
            border: 1px solid #333;
            padding: 4px;
            text-align: left;
            vertical-align: top;
            word-wrap: break-word;
        }
        th {
            background-color: #667eea;
            color: white;
            font-weight: bold;
            text-align: center;
            font-size: 9px;
        }
        tr:nth-child(even) {
            background-color: #f9f9f9;
        }
        .competition-title {
            background-color: #e9ecef;
            font-weight: bold;
            font-size: 11px;
            text-align: center;
        }
        .sub-header {
            background-color: #f8f9fa;
            font-weight: bold;
            font-size: 9px;
        }
        .weight-column {
            text-align: center;
            width: 60px;
        }
        .name-column {
            width: 80px;
        }
        .academy-column {
            width: 60px;
        }
        .belt-column {
            width: 40px;
        }
        .age-column {
            width: 50px;
        }
        .weight-class-column {
            width: 60px;
        }
        .payment-column {
            width: 50px;
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>Competitor List - Confirmed Entries</h1>
        <p>Generated on: ' . date('F j, Y') . '</p>
    </div>
';

    foreach ($competitions as $comp_name => $comp_competitors) {
        $html .= '<table>';
        $html .= '<tr class="competition-title"><td colspan="7">' . htmlspecialchars($comp_name) . '</td></tr>';
        $html .= '<tr class="sub-header">
            <td class="name-column">Name</td>
            <td class="academy-column">Academy</td>
            <td class="belt-column">Belt</td>
            <td class="age-column">Age Division</td>
            <td class="weight-class-column">Weight Class</td>
            <td class="weight-column">Weight (kg)</td>
            <td class="payment-column">Payment</td>
        </tr>';
        
        foreach ($comp_competitors as $competitor) {
            $html .= '<tr>
                <td class="name-column">' . htmlspecialchars($competitor['competitor_name']) . '</td>
                <td class="academy-column">' . htmlspecialchars($competitor['academy_name'] ?? 'N/A') . '</td>
                <td class="belt-column">' . htmlspecialchars($competitor['belt_level']) . '</td>
                <td class="age-column">' . htmlspecialchars($competitor['age_division']) . '</td>
                <td class="weight-class-column">' . htmlspecialchars($competitor['weight_class']) . '</td>
                <td class="weight-column"></td>
                <td class="payment-column">' . htmlspecialchars($competitor['payment_status']) . '</td>
            </tr>';
        }
        
        $html .= '</table>';
    }

    $html .= '</body></html>';
    
    return $html;
}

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

// Generate HTML
$html = generatePDF($competitions);

// Set headers for PDF download
header('Content-Type: text/html; charset=UTF-8');
header('Content-Disposition: inline; filename="competitor_list_' . date('Y-m-d') . '.html"');

// Output the HTML (can be printed to PDF by browser)
echo $html;

mysqli_close($link);
?>

