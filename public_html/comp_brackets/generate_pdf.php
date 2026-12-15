<?php
require_once '../db_config.php';

// Set content type for PDF
header('Content-Type: application/pdf');
header('Content-Disposition: attachment; filename="competitor_list_' . date('Y-m-d') . '.pdf"');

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

// Create HTML for PDF generation
$html = '
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <style>
        body {
            font-family: "Microsoft YaHei", "SimSun", Arial, sans-serif;
            font-size: 12px;
            line-height: 1.4;
            margin: 0;
            padding: 20px;
        }
        .header {
            text-align: center;
            margin-bottom: 30px;
            border-bottom: 2px solid #333;
            padding-bottom: 10px;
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
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 30px;
        }
        th, td {
            border: 1px solid #ddd;
            padding: 8px;
            text-align: left;
            vertical-align: top;
        }
        th {
            background-color: #667eea;
            color: white;
            font-weight: bold;
            text-align: center;
        }
        tr:nth-child(even) {
            background-color: #f9f9f9;
        }
        .competition-title {
            background-color: #e9ecef;
            font-weight: bold;
            font-size: 14px;
            text-align: center;
        }
        .sub-header {
            background-color: #f8f9fa;
            font-weight: bold;
        }
        .weight-column {
            text-align: center;
            width: 80px;
        }
        .page-break {
            page-break-before: always;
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
    $html .= '<tr class="competition-title"><td colspan="8">' . htmlspecialchars($comp_name) . '</td></tr>';
    $html .= '<tr class="sub-header">
        <td>Name</td>
        <td>Academy</td>
        <td>Belt</td>
        <td>Age Division</td>
        <td>Weight Class</td>
        <td class="weight-column">Weight (kg)</td>
        <td>Payment</td>
    </tr>';
    
    foreach ($comp_competitors as $competitor) {
        $html .= '<tr>
            <td>' . htmlspecialchars($competitor['competitor_name']) . '</td>
            <td>' . htmlspecialchars($competitor['academy_name'] ?? 'N/A') . '</td>
            <td>' . htmlspecialchars($competitor['belt_level']) . '</td>
            <td>' . htmlspecialchars($competitor['age_division']) . '</td>
            <td>' . htmlspecialchars($competitor['weight_class']) . '</td>
            <td class="weight-column"></td>
            <td>' . htmlspecialchars($competitor['payment_status']) . '</td>
        </tr>';
    }
    
    $html .= '</table>';
}

$html .= '</body></html>';

// Use a simple HTML to PDF conversion approach
// For better Chinese support, you might want to use a library like mPDF or TCPDF
echo $html;

mysqli_close($link);
?>

