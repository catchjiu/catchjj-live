<?php
// THE FIX: Include the database config FIRST.
require_once "../db_config.php";

// Now that the settings are loaded, start the session.
session_start();
 
// Check if the user is logged in and is an admin or coach.
if(!isset($_SESSION["admin_loggedin"]) || $_SESSION["admin_loggedin"] !== true || !in_array($_SESSION["role"], ['admin', 'coach'])){
    // FIX: Corrected the relative path to the login page.
    header("location: ../admin_login.html");
    exit;
}

$user_id = $_SESSION['id'];


// --- Week Navigation Logic ---
$week_offset = isset($_GET['week']) ? (int)$_GET['week'] : 0;
$today = new DateTime();

// Calculate the target week's Monday
$start_of_week = (clone $today)->modify('monday this week');
if ($week_offset !== 0) {
    $start_of_week->modify(($week_offset > 0 ? '+' : '') . $week_offset . ' weeks');
}
$end_of_week = (clone $start_of_week)->modify('+6 days');


// --- Fetch all classes and their attendance counts for the selected week ---
// Calculate the specific date for each day of the week
$days_of_week_numeric = [
    'Monday' => 0,
    'Tuesday' => 1,
    'Wednesday' => 2,
    'Thursday' => 3,
    'Friday' => 4,
    'Saturday' => 5,
    'Sunday' => 6
];

$schedule = [];
$total_weekly_attendance = 0;

// Get all classes
$classes_sql = "SELECT id, name, day_of_week, start_time FROM classes ORDER BY start_time";
$classes_result = mysqli_query($link, $classes_sql);

$start_date_str = $start_of_week->format('Y-m-d');
$end_date_str = $end_of_week->format('Y-m-d');

while($class_row = mysqli_fetch_assoc($classes_result)) {
    $day = $class_row['day_of_week'];
    $class_id = $class_row['id'];
    
    if (!isset($schedule[$day])) {
        $schedule[$day] = [];
    }
    
    // Calculate the specific date for this class in the selected week
    $day_offset = $days_of_week_numeric[$day];
    $class_date = (clone $start_of_week)->modify('+' . $day_offset . ' days');
    $class_date_str = $class_date->format('Y-m-d');
    
    // Calculate attendance for this class on the specific date in the week
    $attendance_sql = "SELECT COUNT(*) as attendance_count 
                       FROM bookings 
                       WHERE class_id = ? 
                       AND booking_date = ? 
                       AND attended = 1";
    
    $attendance_count = 0;
    if ($stmt_att = mysqli_prepare($link, $attendance_sql)) {
        mysqli_stmt_bind_param($stmt_att, "is", $class_id, $class_date_str);
        mysqli_stmt_execute($stmt_att);
        $att_result = mysqli_stmt_get_result($stmt_att);
        if ($att_row = mysqli_fetch_assoc($att_result)) {
            $attendance_count = (int)$att_row['attendance_count'];
        }
        mysqli_stmt_close($stmt_att);
    }
    
    $schedule[$day][] = [
        'class_id' => $class_id,
        'name' => $class_row['name'],
        'day_of_week' => $day,
        'start_time' => $class_row['start_time'],
        'attendance_count' => $attendance_count,
        'class_date' => $class_date_str
    ];
    
    $total_weekly_attendance += $attendance_count;
}

mysqli_close($link);

$days_of_week = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Class Attendance - Admin Portal</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style> 
        body { font-family: 'Inter', sans-serif; } 
        .modal { transition: opacity 0.25s ease; }
    </style>
</head>
<body class="bg-gray-100">

    <!-- Header -->
    <nav class="bg-white shadow-md">
        <div class="container mx-auto px-6 py-4 flex justify-between items-center">
            <div>
                <a href="admin_dashboard.php" class="text-sm text-blue-600 hover:underline">&larr; <span data-en="Back to Admin Dashboard" data-zh="返回管理仪表盘">Back to Admin Dashboard</span></a>
                <span class="font-bold text-xl text-gray-800 ml-4" data-en="Admin Portal" data-zh="管理门户">Admin Portal</span>
            </div>
            <div class="flex items-center gap-3">
                <button onclick="CatchI18n.toggle()" class="i18n-toggle-btn bg-gray-100 text-gray-700 px-4 py-2 rounded-lg hover:bg-gray-200 transition font-medium text-sm">中文</button>
                <a href="../logout.php" class="bg-purple-600 text-white font-bold py-2 px-4 rounded-lg hover:bg-purple-700 transition" data-en="Logout" data-zh="退出登录">Logout</a>
            </div>
        </div>
    </nav>

    <!-- Page Content -->
    <div class="container mx-auto px-6 py-12">
        <div class="md:flex justify-between items-center">
            <div>
                <h1 class="text-4xl font-black text-gray-800" data-en="Class Attendance" data-zh="课程出勤">Class Attendance</h1>
                <p class="mt-2 text-lg text-gray-600">
                    <span data-en="Showing attendance for:" data-zh="显示出勤情况：">Showing attendance for:</span> <strong><?php echo $start_of_week->format('M j, Y'); ?> &ndash; <?php echo $end_of_week->format('M j, Y'); ?></strong>
                </p>
                <p class="mt-1 text-sm text-gray-500" data-en="View who has checked in for each class" data-zh="查看每节课的签到人员">View who has checked in for each class</p>
            </div>
            <div class="mt-4 md:mt-0 flex items-center space-x-2">
                <a href="?week=<?php echo $week_offset - 1; ?>" class="bg-white text-gray-700 font-bold py-2 px-4 rounded-lg hover:bg-gray-100 transition shadow-sm">&larr; <span data-en="Previous Week" data-zh="上一周">Previous Week</span></a>
                <a href="?week=0" class="bg-white text-gray-700 font-bold py-2 px-4 rounded-lg hover:bg-gray-100 transition shadow-sm" data-en="This Week" data-zh="本周">This Week</a>
                <a href="?week=<?php echo $week_offset + 1; ?>" class="bg-white text-gray-700 font-bold py-2 px-4 rounded-lg hover:bg-gray-100 transition shadow-sm"><span data-en="Next Week" data-zh="下一周">Next Week</span> &rarr;</a>
            </div>
        </div>
        
        <!-- Weekly Stats -->
        <div class="mt-6 bg-gradient-to-r from-green-500 to-emerald-600 text-white p-6 rounded-2xl shadow-lg">
            <p class="text-lg font-semibold">Total Attendance This Week</p>
            <p class="text-5xl font-black"><?php echo $total_weekly_attendance; ?></p>
            <p class="text-sm text-green-100 mt-2">Members who checked in via the check-in module</p>
        </div>

        <div class="mt-8 bg-white rounded-2xl shadow-lg overflow-hidden">
            <div class="grid grid-cols-7">
                <!-- Day Headers -->
                <?php foreach ($days_of_week as $day): ?>
                    <div class="text-center font-bold p-4 border-b border-r bg-gray-50"><?php echo $day; ?></div>
                <?php endforeach; ?>
                
                <!-- Schedule Grid -->
                <?php foreach ($days_of_week as $day): ?>
                    <div class="border-r p-2 space-y-2 min-h-[60vh]">
                        <?php if (isset($schedule[$day])): ?>
                            <?php foreach ($schedule[$day] as $class): ?>
                                <button class="w-full text-left p-3 rounded-lg shadow-sm class-item <?php echo $class['attendance_count'] > 0 ? 'bg-green-100 hover:bg-green-200' : 'bg-gray-100 text-gray-500'; ?>" 
                                        data-class-id="<?php echo $class['class_id']; ?>" 
                                        data-class-name="<?php echo htmlspecialchars($class['name']); ?>"
                                        data-day-of-week="<?php echo $day; ?>"
                                        data-week-offset="<?php echo $week_offset; ?>">
                                    <p class="font-semibold text-sm"><?php echo htmlspecialchars($class['name']); ?></p>
                                    <p class="text-xs"><?php echo date("g:i A", strtotime($class['start_time'])); ?></p>
                                    <p class="text-xs mt-1 font-bold <?php echo $class['attendance_count'] > 0 ? 'text-green-700' : 'text-gray-500'; ?>">
                                        <i class="fas fa-users mr-1"></i><?php echo $class['attendance_count']; ?> checked in
                                    </p>
                                </button>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <!-- Attendance Modal -->
    <div id="attendance-modal" class="modal fixed inset-0 z-50 flex items-center justify-center bg-black bg-opacity-75 p-4 hidden">
        <div class="bg-white rounded-lg shadow-2xl w-full max-w-3xl max-h-[90vh] flex flex-col">
            <div class="p-4 border-b flex justify-between items-center">
                <h3 id="modal-title" class="text-lg font-bold text-gray-900">Class Attendance</h3>
                <button id="close-modal-btn" class="text-gray-500 hover:text-gray-800 text-2xl">&times;</button>
            </div>
            <div id="modal-body" class="p-6 overflow-y-auto">
                <p class="text-center text-gray-500">Loading attendance...</p>
            </div>
        </div>
    </div>

    <script>
    document.addEventListener('DOMContentLoaded', function() {
        const modal = document.getElementById('attendance-modal');
        const modalTitle = document.getElementById('modal-title');
        const modalBody = document.getElementById('modal-body');
        const closeModalBtn = document.getElementById('close-modal-btn');

        document.querySelectorAll('.class-item').forEach(item => {
            item.addEventListener('click', async function() {
                const classId = this.dataset.classId;
                const className = this.dataset.className;
                const dayOfWeek = this.dataset.dayOfWeek;
                const weekOffset = parseInt(this.dataset.weekOffset);
                
                // Calculate the specific date for the class clicked
                const today = new Date();
                const dayIndex = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'].indexOf(dayOfWeek);
                // Adjust for week offset
                today.setDate(today.getDate() + (weekOffset * 7));
                // Find monday of that week
                const monday = new Date(today);
                monday.setDate(monday.getDate() - (monday.getDay() + 6) % 7);
                // Find the target date
                const classDate = new Date(monday);
                classDate.setDate(monday.getDate() + (dayIndex === 0 ? 6 : dayIndex - 1));
                
                const yr = classDate.getFullYear();
                const mo = String(classDate.getMonth() + 1).padStart(2, '0');
                const dy = String(classDate.getDate()).padStart(2, '0');
                const classDateString = `${yr}-${mo}-${dy}`;

                modalTitle.textContent = `Attendance for ${className} on ${dayOfWeek} (${classDate.toLocaleDateString()})`;
                modalBody.innerHTML = '<p class="text-center text-gray-500">Loading attendance...</p>';
                modal.classList.remove('hidden');

                try {
                    const response = await fetch(`get_attendance.php?class_id=${classId}&date=${classDateString}`);
                    const attendance = await response.json();
                    
                    if (attendance.status === 'success') {
                        renderAttendance(attendance.data);
                    } else {
                        modalBody.innerHTML = `<p class="text-center text-red-500">${attendance.message}</p>`;
                    }
                } catch (error) {
                    modalBody.innerHTML = '<p class="text-center text-red-500">Failed to load attendance.</p>';
                }
            });
        });

        function renderAttendance(attendance) {
            if (attendance.length === 0) {
                modalBody.innerHTML = '<p class="text-center text-gray-500">No one is signed up for this class on the selected date.</p>';
                return;
            }

            const checkedIn = attendance.filter(m => m.member_type === 'regular' && m.attended == 1).length;
            const total     = attendance.length;

            let tableHtml = `<p class="text-sm text-gray-500 mb-3">${checkedIn} of ${total} checked in</p>
                             <table class="w-full text-left">
                                <thead><tr class="border-b bg-gray-50">
                                    <th class="py-2 px-4 text-gray-600 font-semibold">Member</th>
                                    <th class="py-2 px-4 text-gray-600 font-semibold">Status</th>
                                </tr></thead>
                                <tbody>`;
            attendance.forEach(member => {
                let badge;
                if (member.member_type === 'trial') {
                    badge = `<span class="px-2 py-1 text-xs font-semibold rounded-full bg-yellow-200 text-yellow-800">🎯 Trial</span>`;
                } else if (member.attended == 1) {
                    badge = `<span class="px-2 py-1 text-xs font-semibold rounded-full bg-green-200 text-green-800">✅ Checked In</span>`;
                } else {
                    badge = `<span class="px-2 py-1 text-xs font-semibold rounded-full bg-blue-100 text-blue-700">📋 Booked</span>`;
                }
                const rowCls = member.member_type === 'trial' ? 'bg-yellow-50' : (member.attended == 1 ? '' : 'opacity-70');
                tableHtml += `<tr class="border-b hover:bg-gray-50 ${rowCls}">
                                <td class="py-2 px-4 flex items-center gap-3">
                                    <img src="${member.profile_picture_url}" class="w-9 h-9 rounded-full object-cover border-2 border-gray-200 flex-shrink-0" onerror="this.onerror=null;this.src='https://placehold.co/40x40/e2e8f0/333333?text=?';">
                                    <span class="font-medium text-gray-800">${member.member_name}</span>
                                </td>
                                <td class="py-2 px-4">${badge}</td>
                              </tr>`;
            });
            tableHtml += `</tbody></table>`;
            modalBody.innerHTML = tableHtml;
        }

        const closeModal = () => modal.classList.add('hidden');
        closeModalBtn.addEventListener('click', closeModal);
        modal.addEventListener('click', (e) => {
            if (e.target === modal) closeModal();
        });
    });
    </script>
<script src="admin_i18n.js"></script>
</body>
</html>

