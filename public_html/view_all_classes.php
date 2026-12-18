<?php
// Enable error display for debugging
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Include database configuration
require_once 'db_config.php';
require_once __DIR__ . '/includes/class_show_helpers.php';

// Set timezone
date_default_timezone_set('Asia/Taipei');

// Fetch all classes (active and inactive) with coach information
$visibleSql = classes_public_visible_sql($link, 'c');
$sql = "
    SELECT 
        c.id,
        c.name,
        c.name_zh,
        c.day_of_week,
        c.start_time,
        c.end_time,
        c.is_active,
        CONCAT(u.first_name, ' ', u.last_name) as coach_name
    FROM classes c
    LEFT JOIN users u ON c.coach_id = u.id
    WHERE {$visibleSql}
    ORDER BY 
        FIELD(c.day_of_week, 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'),
        c.start_time
";

$classes_raw = [];
if ($result = mysqli_query($link, $sql)) {
    while ($row = mysqli_fetch_assoc($result)) {
        // Format times
        $row['start_time_formatted'] = date('H:i', strtotime($row['start_time']));
        $row['end_time_formatted'] = date('H:i', strtotime($row['end_time']));
        // Clean up coach name and convert to uppercase
        $row['coach_name'] = trim($row['coach_name']) ?: '';
        if ($row['coach_name']) {
            $row['coach_name'] = 'COACH ' . strtoupper($row['coach_name']);
        }
        $classes_raw[] = $row;
    }
    mysqli_free_result($result);
} else {
    $error = "Error fetching classes: " . mysqli_error($link);
}

mysqli_close($link);

// Group classes by day
$classes_by_day = [
    'Monday' => [],
    'Tuesday' => [],
    'Wednesday' => [],
    'Thursday' => [],
    'Friday' => [],
    'Saturday' => [],
    'Sunday' => []
];

foreach ($classes_raw as $class) {
    $day = $class['day_of_week'];
    if (isset($classes_by_day[$day])) {
        $classes_by_day[$day][] = $class;
    }
}

// Day configuration with Chinese characters
$days_config = [
    'Monday' => ['init' => 'M', 'zh' => ''],
    'Tuesday' => ['init' => 'T', 'zh' => ''],
    'Wednesday' => ['init' => 'W', 'zh' => ''],
    'Thursday' => ['init' => 'T', 'zh' => '四'],
    'Friday' => ['init' => 'F', 'zh' => '五'],
    'Saturday' => ['init' => 'S', 'zh' => '六'],
    'Sunday' => ['init' => 'S', 'zh' => '日']
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CATCH JIU JITSU ACADEMY - Class Timetable</title>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js"></script>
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
        }
        
        /* Download Button */
        .download-container {
            position: fixed;
            top: 20px;
            right: 20px;
            z-index: 1000;
        }
        
        .download-btn {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            padding: 14px 28px;
            font-size: 16px;
            font-weight: 600;
            border-radius: 8px;
            cursor: pointer;
            box-shadow: 0 4px 15px rgba(102, 126, 234, 0.4);
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 10px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .download-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(102, 126, 234, 0.5);
        }
        
        .download-btn:active {
            transform: translateY(0);
        }
        
        .download-btn.loading {
            opacity: 0.7;
            cursor: wait;
        }
        
        /* Timetable Container - Optimized for A3 Landscape */
        .timetable-wrapper {
            max-width: 1400px;
            margin: 0 auto;
            background: white;
            box-shadow: 0 0 30px rgba(0, 0, 0, 0.1);
        }
        
        /* Header Section - White Background */
        .header-section {
            background: white;
            padding: 40px 50px;
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            border-bottom: 2px solid #e8e8e8;
        }
        
        .header-left {
            display: flex;
            flex-direction: column;
            gap: 20px;
        }
        
        .catch-logo-box {
            display: flex;
            align-items: center;
            border: 2px solid #000;
            padding: 8px 18px;
            width: fit-content;
            background: white;
        }
        
        .catch-logo-box .catch-text {
            font-size: 16px;
            font-weight: 500;
            text-transform: lowercase;
            margin-right: 10px;
            letter-spacing: 0.5px;
        }
        
        .catch-logo-box .triangle {
            width: 0;
            height: 0;
            border-top: 10px solid transparent;
            border-bottom: 10px solid transparent;
            border-right: 10px solid #000;
        }
        
        .academy-name {
            display: flex;
            align-items: center;
            gap: 15px;
        }
        
        .academy-icon {
            width: 40px;
            height: 40px;
            background: #000;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 24px;
            font-weight: 300;
            border-radius: 2px;
        }
        
        .academy-text {
            font-size: 22px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 2px;
            color: #000;
        }
        
        .header-right {
            display: flex;
            flex-direction: column;
            align-items: flex-end;
            gap: 15px;
        }
        
        .header-title-box {
            background: #282420;
            padding: 25px 35px;
            text-align: right;
            border-radius: 4px;
        }
        
        .header-title-box h1 {
            color: white;
            font-size: 42px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 3px;
            margin-bottom: 8px;
            line-height: 1;
        }
        
        .header-title-box .subtitle {
            color: #B8A17B;
            font-size: 16px;
            text-transform: uppercase;
            letter-spacing: 2px;
            font-weight: 500;
        }
        
        .schedule-box {
            border: 2px solid #000;
            padding: 10px 25px;
            display: inline-flex;
            align-items: center;
            gap: 20px;
            background: white;
        }
        
        .schedule-text {
            font-size: 15px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        
        .menu-icon {
            display: flex;
            flex-direction: column;
            gap: 4px;
        }
        
        .menu-icon span {
            width: 24px;
            height: 3px;
            background: #000;
        }
        
        /* Main Timetable Section - Dark Brown */
        .timetable-section {
            background: #282420;
            padding: 50px 40px;
            min-height: 500px;
        }
        
        .timetable-grid {
            display: grid;
            grid-template-columns: repeat(7, 1fr);
            gap: 0;
            margin-top: 20px;
        }
        
        .day-column {
            display: flex;
            flex-direction: column;
            min-height: 450px;
            padding: 0 20px;
            position: relative;
        }
        
        .day-column:not(:last-child)::after {
            content: '';
            position: absolute;
            right: 0;
            top: 0;
            bottom: 0;
            width: 2px;
            background: #B8A17B;
            opacity: 0.6;
        }
        
        .day-header {
            text-align: center;
            padding-bottom: 20px;
            border-bottom: 3px solid #B8A17B;
            margin-bottom: 25px;
        }
        
        .day-name {
            color: white;
            font-size: 18px;
            font-weight: 600;
            margin-bottom: 12px;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        
        .day-init-container {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 8px;
            margin-top: 15px;
        }
        
        .day-zh {
            color: #B8A17B;
            font-size: 22px;
            font-weight: 700;
            line-height: 1;
        }
        
        .day-init {
            color: #B8A17B;
            font-size: 48px;
            font-weight: 800;
            line-height: 1;
        }
        
        .day-classes {
            display: flex;
            flex-direction: column;
            gap: 25px;
            padding-top: 15px;
        }
        
        .class-entry {
            color: #B8A17B;
            font-size: 14px;
            line-height: 1.8;
            padding: 12px;
            background: rgba(184, 161, 123, 0.05);
            border-left: 3px solid #B8A17B;
            border-radius: 3px;
            transition: all 0.2s ease;
        }
        
        .class-entry:hover {
            background: rgba(184, 161, 123, 0.1);
            transform: translateX(3px);
        }
        
        .class-name-en {
            font-weight: 700;
            text-transform: uppercase;
            margin-bottom: 6px;
            font-size: 15px;
            letter-spacing: 0.5px;
        }
        
        .class-name-zh {
            font-size: 13px;
            margin-bottom: 8px;
            font-weight: 500;
        }
        
        .class-time {
            font-size: 13px;
            margin-bottom: 6px;
            font-weight: 600;
            font-family: 'Courier New', monospace;
            color: #D4C4A8;
        }
        
        .class-coach {
            font-size: 12px;
            font-weight: 700;
            text-transform: uppercase;
            margin-top: 8px;
            color: #D4C4A8;
            letter-spacing: 0.5px;
        }
        
        /* Bottom Timetable Section - Sandy Gold */
        .timetable-bottom {
            background: #B8A17B;
            padding: 50px 40px;
            min-height: 350px;
        }
        
        .timetable-bottom .timetable-grid {
            margin-top: 0;
        }
        
        .timetable-bottom .day-header {
            border-bottom: 3px solid #282420;
        }
        
        .timetable-bottom .day-name {
            color: #282420;
        }
        
        .timetable-bottom .day-zh,
        .timetable-bottom .day-init {
            color: #282420;
        }
        
        .timetable-bottom .class-entry {
            color: #282420;
            background: rgba(40, 36, 32, 0.08);
            border-left: 3px solid #282420;
        }
        
        .timetable-bottom .class-entry:hover {
            background: rgba(40, 36, 32, 0.15);
        }
        
        .timetable-bottom .class-time,
        .timetable-bottom .class-coach {
            color: #1a1714;
        }
        
        .timetable-bottom .day-column:not(:last-child)::after {
            background: #282420;
            opacity: 0.4;
        }
        
        .error-message {
            background-color: #f8d7da;
            color: #721c24;
            padding: 25px;
            margin: 30px;
            border-left: 5px solid #dc3545;
            border-radius: 5px;
            text-align: center;
            font-size: 16px;
        }
        
        .no-data {
            text-align: center;
            padding: 80px 20px;
            color: #B8A17B;
        }
        
        .no-data h2 {
            font-size: 28px;
            margin-bottom: 15px;
        }
        
        @media print {
            .download-container {
                display: none;
            }
        }
        
        @media (max-width: 1400px) {
            .timetable-wrapper {
                margin: 0;
            }
        }
        
        @media (max-width: 1200px) {
            .timetable-grid {
                grid-template-columns: repeat(4, 1fr);
            }
            
            .header-section {
                flex-direction: column;
                gap: 25px;
                padding: 30px;
            }
            
            .header-right {
                align-items: flex-start;
            }
        }
        
        @media (max-width: 768px) {
            .download-btn {
                padding: 10px 20px;
                font-size: 14px;
            }
            
            .timetable-grid {
                grid-template-columns: repeat(2, 1fr);
            }
            
            .header-title-box h1 {
                font-size: 28px;
            }
            
            .timetable-section,
            .timetable-bottom {
                padding: 30px 20px;
            }
        }
    </style>
</head>
<body>
    <!-- Download Button -->
    <div class="download-container">
        <button class="download-btn" id="downloadBtn" onclick="downloadTimetable()">
            <span>📥</span>
            <span>Download A3 JPG</span>
        </button>
    </div>

    <!-- Timetable Container -->
    <div class="timetable-wrapper" id="timetableContainer">
        <!-- Header Section -->
        <div class="header-section">
            <div class="header-left">
                <div class="catch-logo-box">
                    <span class="catch-text">catch</span>
                    <div class="triangle"></div>
                </div>
                <div class="academy-name">
                    <div class="academy-icon">+</div>
                    <div class="academy-text">CATCH JIU JITSU ACADEMY</div>
                </div>
            </div>
            <div class="header-right">
                <div class="header-title-box">
                    <h1>CATCH</h1>
                    <div class="subtitle">CLASS TIMETABLE</div>
                </div>
                <div class="schedule-box">
                    <span class="schedule-text">SCHEDULE</span>
                    <div class="menu-icon">
                        <span></span>
                        <span></span>
                        <span></span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Main Timetable Section -->
        <div class="timetable-section">
            <?php if (isset($error)): ?>
                <div class="error-message">
                    <strong>Error:</strong> <?php echo htmlspecialchars($error); ?>
                </div>
            <?php elseif (empty($classes_raw)): ?>
                <div class="no-data">
                    <h2>No classes found</h2>
                    <p>There are no classes in the database.</p>
                </div>
            <?php else: ?>
                <div class="timetable-grid">
                    <?php 
                    foreach ($days_config as $day_name => $day_config): 
                        $classes_for_day = $classes_by_day[$day_name] ?? [];
                    ?>
                        <div class="day-column">
                            <div class="day-header">
                                <div class="day-name"><?php echo htmlspecialchars($day_name); ?></div>
                                <div class="day-init-container">
                                    <?php if ($day_config['zh']): ?>
                                        <div class="day-zh"><?php echo htmlspecialchars($day_config['zh']); ?></div>
                                    <?php endif; ?>
                                    <div class="day-init"><?php echo htmlspecialchars($day_config['init']); ?></div>
                                </div>
                            </div>
                            <div class="day-classes">
                                <?php 
                                // Show morning/afternoon classes (before 19:00) in the main section
                                foreach ($classes_for_day as $class): 
                                    $start_hour = (int)date('H', strtotime($class['start_time']));
                                    if ($start_hour < 19):
                                ?>
                                    <div class="class-entry"<?php echo class_row_is_shown_inactive($class) ? ' style="opacity:0.45;filter:grayscale(0.85);"' : ''; ?>>
                                        <div class="class-name-en"><?php echo htmlspecialchars($class['name']); ?></div>
                                        <?php if (class_row_is_shown_inactive($class)): ?>
                                            <div class="class-off" style="font-size:11px;font-weight:700;color:#6b7280;">Off this week / 暫停</div>
                                        <?php endif; ?>
                                        <?php if ($class['name_zh']): ?>
                                            <div class="class-name-zh"><?php echo htmlspecialchars($class['name_zh']); ?></div>
                                        <?php endif; ?>
                                        <div class="class-time">
                                            <?php echo htmlspecialchars($class['start_time_formatted'] . '-' . $class['end_time_formatted']); ?>
                                        </div>
                                        <?php if ($class['coach_name']): ?>
                                            <div class="class-coach"><?php echo htmlspecialchars($class['coach_name']); ?></div>
                                        <?php endif; ?>
                                    </div>
                                <?php 
                                    endif;
                                endforeach; 
                                ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <!-- Bottom Timetable Section -->
        <div class="timetable-bottom">
            <div class="timetable-grid">
                <?php 
                foreach ($days_config as $day_name => $day_config): 
                    $classes_for_day = $classes_by_day[$day_name] ?? [];
                ?>
                    <div class="day-column">
                        <div class="day-header">
                            <div class="day-name"><?php echo htmlspecialchars($day_name); ?></div>
                            <div class="day-init-container">
                                <?php if ($day_config['zh']): ?>
                                    <div class="day-zh"><?php echo htmlspecialchars($day_config['zh']); ?></div>
                                <?php endif; ?>
                                <div class="day-init"><?php echo htmlspecialchars($day_config['init']); ?></div>
                            </div>
                        </div>
                        <div class="day-classes">
                            <?php 
                            // Show evening classes (starting at or after 19:00) in the bottom section
                            foreach ($classes_for_day as $class): 
                                $start_hour = (int)date('H', strtotime($class['start_time']));
                                if ($start_hour >= 19):
                            ?>
                                <div class="class-entry"<?php echo class_row_is_shown_inactive($class) ? ' style="opacity:0.45;filter:grayscale(0.85);"' : ''; ?>>
                                    <div class="class-name-en"><?php echo htmlspecialchars($class['name']); ?></div>
                                        <?php if (class_row_is_shown_inactive($class)): ?>
                                            <div class="class-off" style="font-size:11px;font-weight:700;color:#6b7280;">Off this week / 暫停</div>
                                        <?php endif; ?>
                                    <?php if ($class['name_zh']): ?>
                                        <div class="class-name-zh"><?php echo htmlspecialchars($class['name_zh']); ?></div>
                                    <?php endif; ?>
                                    <div class="class-time">
                                        <?php echo htmlspecialchars($class['start_time_formatted'] . '-' . $class['end_time_formatted']); ?>
                                    </div>
                                    <?php if ($class['coach_name']): ?>
                                        <div class="class-coach"><?php echo htmlspecialchars($class['coach_name']); ?></div>
                                    <?php endif; ?>
                                </div>
                            <?php 
                                endif;
                            endforeach; 
                            ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <script>
        async function downloadTimetable() {
            const btn = document.getElementById('downloadBtn');
            const originalText = btn.innerHTML;
            
            // Show loading state
            btn.classList.add('loading');
            btn.innerHTML = '<span>⏳</span><span>Generating...</span>';
            
            try {
                const element = document.getElementById('timetableContainer');
                
                // A3 Landscape dimensions at 300 DPI
                // A3: 420mm x 297mm (landscape)
                // At 300 DPI: 4961px x 3508px
                // For web, we'll use a scale factor to maintain quality
                const scale = 3; // Higher scale for better quality
                const width = element.scrollWidth * scale;
                const height = element.scrollHeight * scale;
                
                const canvas = await html2canvas(element, {
                    scale: scale,
                    width: width,
                    height: height,
                    useCORS: true,
                    backgroundColor: '#ffffff',
                    logging: false,
                    windowWidth: element.scrollWidth,
                    windowHeight: element.scrollHeight,
                    onclone: function(clonedDoc) {
                        // Hide download button in cloned document
                        const clonedBtn = clonedDoc.getElementById('downloadBtn');
                        if (clonedBtn) {
                            clonedBtn.style.display = 'none';
                        }
                    }
                });
                
                // Convert canvas to blob
                canvas.toBlob(function(blob) {
                    // Create download link
                    const url = URL.createObjectURL(blob);
                    const link = document.createElement('a');
                    link.download = 'CATCH-Timetable-A3-' + new Date().toISOString().split('T')[0] + '.jpg';
                    link.href = url;
                    link.click();
                    
                    // Clean up
                    setTimeout(() => {
                        URL.revokeObjectURL(url);
                        btn.classList.remove('loading');
                        btn.innerHTML = originalText;
                    }, 100);
                }, 'image/jpeg', 0.95); // 95% quality for good file size/quality balance
                
            } catch (error) {
                console.error('Error generating image:', error);
                alert('Error generating image. Please try again.');
                btn.classList.remove('loading');
                btn.innerHTML = originalText;
            }
        }
    </script>
</body>
</html>
