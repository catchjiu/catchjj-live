<?php
require_once '../db_config.php';

// Set content type and charset
header('Content-Type: text/html; charset=utf-8');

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
$total_competitors = count($competitors);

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
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Competitor List - Confirmed Entries</title>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf-autotable/3.5.31/jspdf.plugin.autotable.min.js"></script>
    <script src="https://unpkg.com/html2canvas@1.4.1/dist/html2canvas.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            margin: 0;
            padding: 20px;
            background-color: #f5f5f5;
            color: #333;
        }
        
        .container {
            max-width: 1200px;
            margin: 0 auto;
            background: white;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            overflow: hidden;
        }
        
        .header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 30px;
            text-align: center;
        }
        
        .header h1 {
            margin: 0;
            font-size: 2.5em;
            font-weight: 300;
        }
        
        .stats {
            background: #f8f9fa;
            padding: 20px;
            border-bottom: 1px solid #dee2e6;
            display: flex;
            justify-content: space-around;
            flex-wrap: wrap;
        }
        
        .stat-item {
            text-align: center;
            margin: 10px;
        }
        
        .stat-number {
            font-size: 2em;
            font-weight: bold;
            color: #667eea;
        }
        
        .stat-label {
            color: #6c757d;
            font-size: 0.9em;
        }
        
        .competition-section {
            margin: 30px;
        }
        
        .competition-title {
            background: #e9ecef;
            padding: 15px 20px;
            margin: 20px 0 10px 0;
            border-left: 4px solid #667eea;
            font-size: 1.3em;
            font-weight: 600;
            color: #495057;
        }
        
        .competitors-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 30px;
            background: white;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
        }
        
        .competitors-table th {
            background: #667eea;
            color: white;
            padding: 15px 12px;
            text-align: left;
            font-weight: 600;
            font-size: 0.9em;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .competitors-table td {
            padding: 12px;
            border-bottom: 1px solid #f1f3f4;
            vertical-align: middle;
        }
        
        .competitors-table tr:hover {
            background-color: #f8f9fa;
        }
        
        .competitors-table tr:nth-child(even) {
            background-color: #fafbfc;
        }
        
        .competitors-table tr:nth-child(even):hover {
            background-color: #f8f9fa;
        }
        
        .belt-level {
            display: inline-block;
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 0.8em;
            font-weight: 600;
            text-transform: uppercase;
        }
        
        .belt-white { background: #f8f9fa; color: #6c757d; border: 1px solid #dee2e6; }
        .belt-blue { background: #e3f2fd; color: #1976d2; border: 1px solid #bbdefb; }
        .belt-purple { background: #f3e5f5; color: #7b1fa2; border: 1px solid #ce93d8; }
        .belt-brown { background: #efebe9; color: #5d4037; border: 1px solid #bcaaa4; }
        .belt-black { background: #424242; color: white; border: 1px solid #616161; }
        
        .payment-status {
            display: inline-block;
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 0.8em;
            font-weight: 600;
        }
        
        .payment-pending { background: #fff3cd; color: #856404; border: 1px solid #ffeaa7; }
        .payment-paid { background: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
        .payment-refunded { background: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }
        
        .weight-input {
            width: 80px !important;
            padding: 4px 8px !important;
            border: 1px solid #ddd !important;
            border-radius: 4px !important;
            text-align: center;
            font-size: 0.9em;
            transition: border-color 0.3s;
        }
        
        .weight-input:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 2px rgba(102, 126, 234, 0.2);
        }
        
        .btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 10px 20px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 14px;
            font-weight: 500;
            transition: all 0.3s;
            text-decoration: none;
        }
        
        .btn:hover {
            transform: translateY(-1px);
            box-shadow: 0 4px 8px rgba(0,0,0,0.2);
        }
        
        .no-data {
            text-align: center;
            padding: 60px 20px;
            color: #6c757d;
            font-size: 1.1em;
        }
        
        .no-data i {
            font-size: 3em;
            margin-bottom: 20px;
            color: #dee2e6;
        }
        
        .back-link {
            display: inline-block;
            margin: 20px 0;
            padding: 10px 20px;
            background: #6c757d;
            color: white;
            text-decoration: none;
            border-radius: 4px;
            transition: background 0.3s;
        }
        
        .back-link:hover {
            background: #5a6268;
            color: white;
            text-decoration: none;
        }
        
        @media (max-width: 768px) {
            .container {
                margin: 10px;
                border-radius: 0;
            }
            
            .header {
                padding: 20px;
            }
            
            .header h1 {
                font-size: 2em;
            }
            
            .stats {
                flex-direction: column;
            }
            
            .competition-section {
                margin: 20px 10px;
            }
            
            .competitors-table {
                font-size: 0.9em;
            }
            
            .competitors-table th,
            .competitors-table td {
                padding: 8px 6px;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>Competitor List</h1>
            <p>Confirmed Competition Entries</p>
        </div>
        
        <div class="stats">
            <div class="stat-item">
                <div class="stat-number"><?php echo $total_competitors; ?></div>
                <div class="stat-label">Total Competitors</div>
            </div>
            <div class="stat-item">
                <div class="stat-number"><?php echo count($competitions); ?></div>
                <div class="stat-label">Competitions</div>
            </div>
        </div>
        
        <div class="controls" style="background: white; padding: 20px; margin: 20px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1);">
            <div style="display: flex; gap: 15px; align-items: center; flex-wrap: wrap;">
                <button id="updateWeights" class="btn" style="background: #28a745; color: white; border: none; padding: 10px 20px; border-radius: 4px; cursor: pointer;">
                    <i class="fas fa-save"></i> Update Weights
                </button>
                <button id="exportPDF" class="btn" style="background: #dc3545; color: white; border: none; padding: 10px 20px; border-radius: 4px; cursor: pointer;">
                    <i class="fas fa-file-pdf"></i> Export to PDF
                </button>
                <button id="exportPDFImage" class="btn" style="background: #e83e8c; color: white; border: none; padding: 10px 20px; border-radius: 4px; cursor: pointer;">
                    <i class="fas fa-image"></i> Export as Image PDF
                </button>
                <a href="generate_pdf_chinese.php" class="btn" style="background: #6f42c1; color: white; text-decoration: none; padding: 10px 20px; border-radius: 4px;">
                    <i class="fas fa-print"></i> Chinese PDF
                </a>
                <a href="generate_pdf_advanced.php" class="btn" style="background: #6c757d; color: white; text-decoration: none; padding: 10px 20px; border-radius: 4px;">
                    <i class="fas fa-file-alt"></i> HTML Version
                </a>
                <a href="test_pdf_export.html" class="btn" style="background: #6c757d; color: white; text-decoration: none; padding: 10px 20px; border-radius: 4px;">
                    <i class="fas fa-bug"></i> Test PDF
                </a>
                <a href="debug_competitions.php" class="btn" style="background: #17a2b8; color: white; text-decoration: none; padding: 10px 20px; border-radius: 4px;">
                    <i class="fas fa-info"></i> Debug Data
                </a>
                <div id="updateStatus" style="color: #28a745; font-weight: 500;"></div>
            </div>
        </div>
        
        <div class="competition-section">
            <?php if (empty($competitors)): ?>
                <div class="no-data">
                    <i>📋</i>
                    <h3>No Confirmed Competitors</h3>
                    <p>There are currently no confirmed competition entries.</p>
                </div>
            <?php else: ?>
                <?php foreach ($competitions as $comp_name => $comp_competitors): ?>
                    <div class="competition-title">
                        <?php echo htmlspecialchars($comp_name); ?>
                        <span style="float: right; font-size: 0.8em; font-weight: normal;">
                            <?php echo count($comp_competitors); ?> competitors
                        </span>
                    </div>
                    
                    <table class="competitors-table">
                        <thead>
                            <tr>
                                <th>Name</th>
                                <th>Academy</th>
                                <th>Belt Level</th>
                                <th>Age Division</th>
                                <th>Weight Class</th>
                                <th>Weight (kg)</th>
                                <th>Payment Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($comp_competitors as $competitor): ?>
                                <tr>
                                    <td><strong><?php echo htmlspecialchars($competitor['competitor_name']); ?></strong></td>
                                    <td><?php echo htmlspecialchars($competitor['academy_name'] ?? 'N/A'); ?></td>
                                    <td>
                                        <span class="belt-level belt-<?php echo strtolower(str_replace(' ', '', $competitor['belt_level'])); ?>">
                                            <?php echo htmlspecialchars($competitor['belt_level']); ?>
                                        </span>
                                    </td>
                                    <td><?php echo htmlspecialchars($competitor['age_division']); ?></td>
                                    <td><?php echo htmlspecialchars($competitor['weight_class']); ?></td>
                                    <td>
                                        <input type="number" 
                                               class="weight-input" 
                                               value="<?php echo htmlspecialchars($competitor['weight']); ?>" 
                                               data-entry-id="<?php echo $competitor['entry_id']; ?>"
                                               step="0.1" 
                                               min="0" 
                                               max="200">
                                    </td>
                                    <td>
                                        <span class="payment-status payment-<?php echo $competitor['payment_status']; ?>">
                                            <?php echo ucfirst($competitor['payment_status']); ?>
                                        </span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
        
        <div style="text-align: center; padding: 20px;">
            <a href="tournament_manager.html" class="back-link">← Back to Tournament Manager</a>
        </div>
    </div>

    <script>
        // Update weights functionality
        document.getElementById('updateWeights').addEventListener('click', function() {
            const weightInputs = document.querySelectorAll('.weight-input');
            const updates = [];
            
            weightInputs.forEach(input => {
                const entryId = input.dataset.entryId;
                const weight = input.value;
                if (weight && weight > 0) {
                    updates.push({ entryId: entryId, weight: weight });
                }
            });
            
            if (updates.length === 0) {
                alert('Please enter valid weights for at least one competitor.');
                return;
            }
            
            // Send AJAX request to update weights
            fetch('update_weights.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({ updates: updates })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    document.getElementById('updateStatus').textContent = `✓ Updated ${data.updated} competitor weights successfully!`;
                    document.getElementById('updateStatus').style.color = '#28a745';
                    setTimeout(() => {
                        document.getElementById('updateStatus').textContent = '';
                    }, 3000);
                } else {
                    document.getElementById('updateStatus').textContent = '✗ Error updating weights: ' + data.message;
                    document.getElementById('updateStatus').style.color = '#dc3545';
                }
            })
            .catch(error => {
                document.getElementById('updateStatus').textContent = '✗ Error updating weights: ' + error.message;
                document.getElementById('updateStatus').style.color = '#dc3545';
            });
        });
        
        // Function to convert Chinese text to a format that works in PDF
        function convertTextForPDF(text) {
            if (!text) return 'N/A';
            // For now, we'll keep the text as is and let jsPDF handle it
            // In the future, we could implement proper Chinese font loading
            return text;
        }
        
        // Export to PDF functionality with better Chinese text support
        document.getElementById('exportPDF').addEventListener('click', function() {
            try {
                // Check if jsPDF is available
                if (typeof window.jspdf === 'undefined') {
                    alert('PDF library not loaded. Please refresh the page and try again.');
                    return;
                }
                
                const { jsPDF } = window.jspdf;
                const doc = new jsPDF('l', 'mm', 'a4'); // Landscape orientation for better table display
                
                // Add title
                doc.setFontSize(16);
                doc.text('Competitor List - Confirmed Entries', 14, 22);
                
                // Add date
                doc.setFontSize(10);
                doc.text('Generated on: ' + new Date().toLocaleDateString(), 14, 30);
                
                // Prepare table data
                const tableData = [];
                const competitions = <?php echo json_encode($competitions); ?>;
                
                console.log('Competitions data:', competitions); // Debug log
                
                // Check if competitions data exists
                if (!competitions || Object.keys(competitions).length === 0) {
                    alert('No competitor data available for export.');
                    return;
                }
                
                // Process competitions data
                Object.keys(competitions).forEach(compName => {
                    const competitors = competitions[compName];
                    
                    // Add competition header
                    tableData.push([compName, '', '', '', '', '', '']);
                    tableData.push(['Name', 'Academy', 'Belt', 'Age Division', 'Weight Class', 'Weight (kg)', 'Payment']);
                    
                    competitors.forEach(competitor => {
                        tableData.push([
                            competitor.competitor_name || 'N/A',
                            competitor.academy_name || 'N/A',
                            competitor.belt_level || 'N/A',
                            competitor.age_division || 'N/A',
                            competitor.weight_class || 'N/A',
                            '', // Empty weight for PDF
                            competitor.payment_status || 'N/A'
                        ]);
                    });
                    
                    // Add empty row between competitions
                    tableData.push(['', '', '', '', '', '', '']);
                });
                
                console.log('Table data prepared:', tableData); // Debug log
                
                // Generate PDF table with settings optimized for Chinese text
                doc.autoTable({
                    head: [['Competition', 'Name', 'Academy', 'Belt', 'Age Division', 'Weight Class', 'Weight (kg)', 'Payment']],
                    body: tableData,
                    startY: 40,
                    styles: { 
                        fontSize: 8,
                        cellPadding: 3,
                        overflow: 'linebreak',
                        halign: 'left',
                        valign: 'middle'
                    },
                    headStyles: { 
                        fillColor: [102, 126, 234],
                        textColor: [255, 255, 255],
                        fontSize: 9,
                        halign: 'center',
                        valign: 'middle'
                    },
                    alternateRowStyles: { fillColor: [248, 249, 250] },
                    margin: { left: 8, right: 8 },
                    tableWidth: 'wrap',
                    columnStyles: {
                        0: { cellWidth: 35, halign: 'center' }, // Competition
                        1: { cellWidth: 40, halign: 'left' },   // Name
                        2: { cellWidth: 35, halign: 'left' },   // Academy
                        3: { cellWidth: 20, halign: 'center' }, // Belt
                        4: { cellWidth: 30, halign: 'center' }, // Age Division
                        5: { cellWidth: 30, halign: 'center' }, // Weight Class
                        6: { cellWidth: 25, halign: 'center' }, // Weight
                        7: { cellWidth: 25, halign: 'center' }  // Payment
                    },
                    didDrawPage: function (data) {
                        // Add page numbers
                        const pageCount = doc.internal.getNumberOfPages();
                        const pageSize = doc.internal.pageSize;
                        doc.setFontSize(8);
                        doc.text('Page ' + data.pageNumber + ' of ' + pageCount, 
                                pageSize.width - 30, pageSize.height - 10);
                    }
                });
                
                // Save the PDF
                doc.save('competitor_list_' + new Date().toISOString().split('T')[0] + '.pdf');
                
            } catch (error) {
                console.error('PDF Export Error:', error);
                alert('Error generating PDF: ' + error.message + '\n\nTry using the "Print Version" button instead for better Chinese text support.');
            }
        });
        
        // Export to PDF as Image (preserves Chinese text rendering)
        document.getElementById('exportPDFImage').addEventListener('click', function() {
            try {
                // Check if html2canvas is available
                if (typeof html2canvas === 'undefined') {
                    alert('Image capture library not loaded. Please refresh the page and try again.');
                    return;
                }
                
                // Show loading message
                const statusDiv = document.getElementById('updateStatus');
                statusDiv.textContent = 'Capturing table as image...';
                statusDiv.style.color = '#17a2b8';
                
                // Find all competition sections
                const competitionSections = document.querySelectorAll('.competition-section > div');
                
                if (competitionSections.length === 0) {
                    alert('No competitor data available for export.');
                    return;
                }
                
                // Create a temporary container for PDF generation
                const tempContainer = document.createElement('div');
                tempContainer.style.position = 'absolute';
                tempContainer.style.left = '-9999px';
                tempContainer.style.top = '0';
                tempContainer.style.width = '1200px';
                tempContainer.style.backgroundColor = 'white';
                tempContainer.style.padding = '20px';
                tempContainer.style.fontFamily = 'Arial, sans-serif';
                
                // Add header
                const header = document.createElement('div');
                header.innerHTML = '<h1 style="text-align: center; margin-bottom: 20px; color: #333;">Competitor List - Confirmed Entries</h1><p style="text-align: center; color: #666;">Generated on: ' + new Date().toLocaleDateString() + '</p>';
                tempContainer.appendChild(header);
                
                // Clone and add each competition section
                competitionSections.forEach(section => {
                    const clonedSection = section.cloneNode(true);
                    // Remove the competition title row and add it as a proper header
                    const titleRow = clonedSection.querySelector('.competition-title');
                    if (titleRow) {
                        const titleText = titleRow.textContent.trim();
                        const titleDiv = document.createElement('div');
                        titleDiv.style.cssText = 'background: #e9ecef; padding: 10px; margin: 20px 0 10px 0; border-left: 4px solid #667eea; font-size: 16px; font-weight: bold; color: #495057;';
                        titleDiv.textContent = titleText;
                        tempContainer.appendChild(titleDiv);
                        titleRow.remove();
                    }
                    tempContainer.appendChild(clonedSection);
                });
                
                document.body.appendChild(tempContainer);
                
                // Capture as image
                html2canvas(tempContainer, {
                    scale: 2,
                    useCORS: true,
                    allowTaint: true,
                    backgroundColor: '#ffffff'
                }).then(canvas => {
                    // Remove temporary container
                    document.body.removeChild(tempContainer);
                    
                    // Create PDF
                    const { jsPDF } = window.jspdf;
                    const imgData = canvas.toDataURL('image/png');
                    const pdf = new jsPDF('l', 'mm', 'a4');
                    
                    const imgWidth = 297; // A4 landscape width in mm
                    const pageHeight = 210; // A4 landscape height in mm
                    const imgHeight = (canvas.height * imgWidth) / canvas.width;
                    let heightLeft = imgHeight;
                    
                    let position = 0;
                    
                    pdf.addImage(imgData, 'PNG', 0, position, imgWidth, imgHeight);
                    heightLeft -= pageHeight;
                    
                    while (heightLeft >= 0) {
                        position = heightLeft - imgHeight;
                        pdf.addPage();
                        pdf.addImage(imgData, 'PNG', 0, position, imgWidth, imgHeight);
                        heightLeft -= pageHeight;
                    }
                    
                    // Save PDF
                    pdf.save('competitor_list_' + new Date().toISOString().split('T')[0] + '.pdf');
                    
                    statusDiv.textContent = '✓ PDF with Chinese text exported successfully!';
                    statusDiv.style.color = '#28a745';
                    setTimeout(() => {
                        statusDiv.textContent = '';
                    }, 3000);
                    
                }).catch(error => {
                    document.body.removeChild(tempContainer);
                    console.error('Image capture error:', error);
                    statusDiv.textContent = '✗ Error capturing image: ' + error.message;
                    statusDiv.style.color = '#dc3545';
                });
                
            } catch (error) {
                console.error('PDF Export Error:', error);
                alert('Error generating PDF: ' + error.message);
            }
        });
    </script>
</body>
</html>

<?php
mysqli_close($link);
?>
