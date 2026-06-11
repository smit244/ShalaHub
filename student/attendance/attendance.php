<?php
$page = 'attendance';
$pageTitle = 'My Attendance - Shalahub';
$topbarTitle = 'My Attendance';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';
require_once __DIR__ . '/../../Super admin/config/database.php';

$database = new Database();
$conn = $database->getConnection();
$student_id = $_SESSION['student_profile_id'] ?? 0;

$present = 0;
$absent = 0;
$leave = 0;
$total = 0;
$attendance_records = [];

$month = isset($_GET['month']) ? (int)$_GET['month'] : date('n');
$year = isset($_GET['year']) ? (int)$_GET['year'] : date('Y');

if ($month < 1 || $month > 12) {
    $month = date('n');
}
if ($year < 2000 || $year > 2100) {
    $year = date('Y');
}

$firstDayOfMonth = mktime(0, 0, 0, $month, 1, $year);
$daysInMonth = date('t', $firstDayOfMonth);
$dayOfWeek = date('w', $firstDayOfMonth); // 0 (Sun) to 6 (Sat)
$monthName = date('F', $firstDayOfMonth);

$prevMonth = $month - 1;
$prevYear = $year;
if ($prevMonth < 1) {
    $prevMonth = 12;
    $prevYear--;
}

$nextMonth = $month + 1;
$nextYear = $year;
if ($nextMonth > 12) {
    $nextMonth = 1;
    $nextYear++;
}

// Store attendance in an associative array keyed by day for the calendar
$calendar_attendance = [];

if ($conn && $student_id) {
    try {
        // Get Summary Overall
        $stmt = $conn->prepare("SELECT 
            COUNT(CASE WHEN status = 'Present' THEN 1 END) as present_count,
            COUNT(CASE WHEN status = 'Absent' THEN 1 END) as absent_count,
            COUNT(CASE WHEN status = 'Leave' THEN 1 END) as leave_count,
            COUNT(*) as total_count
            FROM attendance_students 
            WHERE student_id = :st_id");
        $stmt->execute([':st_id' => $student_id]);
        $summary = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($summary) {
            $present = $summary['present_count'];
            $absent = $summary['absent_count'];
            $leave = $summary['leave_count'];
            $total = $summary['total_count'];
        }

        // Get Recent Records (Text wise)
        $stmt = $conn->prepare("SELECT attendance_date, status 
                                FROM attendance_students 
                                WHERE student_id = :st_id 
                                ORDER BY attendance_date DESC LIMIT 30");
        $stmt->execute([':st_id' => $student_id]);
        $attendance_records = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Get Month Records (Calendar)
        $monthStart = sprintf('%04d-%02d-01', $year, $month);
        $monthEnd = sprintf('%04d-%02d-%02d', $year, $month, $daysInMonth);

        $stmt = $conn->prepare("SELECT attendance_date, status 
                                FROM attendance_students 
                                WHERE student_id = :st_id 
                                AND attendance_date >= :ms AND attendance_date <= :me");
        $stmt->execute([':st_id' => $student_id, ':ms' => $monthStart, ':me' => $monthEnd]);
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $day = (int)date('j', strtotime($row['attendance_date']));
            $calendar_attendance[$day] = $row['status'];
        }
        
    } catch (PDOException $e) {}
}

$present_pct = ($total > 0) ? round(($present / $total) * 100, 1) : 0;
?>

<main class="flex-1 overflow-x-hidden overflow-y-auto bg-gray-50 p-6 md:p-8">
    <div class="max-w-5xl mx-auto fade-up">
        
        <div class="mb-8">
            <h1 class="text-2xl font-bold text-gray-900">My Attendance</h1>
            <p class="text-sm text-gray-500 mt-1">View your attendance records and statistics.</p>
        </div>

        <!-- KPI Row -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
            <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6 flex items-center">
                <div class="w-14 h-14 rounded-full bg-blue-100 flex items-center justify-center text-blue-600 text-2xl mr-4 flex-shrink-0">
                    <i class="fa-solid fa-chart-pie"></i>
                </div>
                <div>
                    <p class="text-[11px] font-bold text-gray-400 uppercase tracking-wider">Attendance %</p>
                    <h3 class="text-2xl font-bold text-gray-900 mt-1"><?php echo $present_pct; ?>%</h3>
                </div>
            </div>
            <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6 flex items-center">
                <div class="w-14 h-14 rounded-full bg-emerald-100 flex items-center justify-center text-emerald-600 text-2xl mr-4 flex-shrink-0">
                    <i class="fa-solid fa-check"></i>
                </div>
                <div>
                    <p class="text-[11px] font-bold text-gray-400 uppercase tracking-wider">Total Present</p>
                    <h3 class="text-2xl font-bold text-gray-900 mt-1"><?php echo $present; ?></h3>
                </div>
            </div>
            <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6 flex items-center">
                <div class="w-14 h-14 rounded-full bg-rose-100 flex items-center justify-center text-rose-600 text-2xl mr-4 flex-shrink-0">
                    <i class="fa-solid fa-xmark"></i>
                </div>
                <div>
                    <p class="text-[11px] font-bold text-gray-400 uppercase tracking-wider">Total Absent</p>
                    <h3 class="text-2xl font-bold text-gray-900 mt-1"><?php echo $absent; ?></h3>
                </div>
            </div>
            <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6 flex items-center">
                <div class="w-14 h-14 rounded-full bg-amber-100 flex items-center justify-center text-amber-600 text-2xl mr-4 flex-shrink-0">
                    <i class="fa-solid fa-person-walking-arrow-right"></i>
                </div>
                <div>
                    <p class="text-[11px] font-bold text-gray-400 uppercase tracking-wider">Total Leave</p>
                    <h3 class="text-2xl font-bold text-gray-900 mt-1"><?php echo $leave; ?></h3>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-8 mb-8">
            <!-- Calendar View -->
            <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
                <div class="px-6 py-5 border-b border-gray-100 bg-gray-50/50 flex justify-between items-center">
                    <h3 class="font-bold text-gray-900 flex items-center"><i class="fa-regular fa-calendar text-blue-500 mr-2"></i> Attendance Calendar</h3>
                    <div class="flex gap-2">
                        <a href="?month=<?php echo $prevMonth; ?>&year=<?php echo $prevYear; ?>" class="w-8 h-8 rounded-lg border border-gray-200 flex items-center justify-center text-gray-500 hover:bg-gray-50 transition-colors"><i class="fa-solid fa-angle-left"></i></a>
                        <span class="px-3 py-1 bg-gray-100 rounded-lg text-sm font-semibold text-gray-700"><?php echo $monthName . ' ' . $year; ?></span>
                        <a href="?month=<?php echo $nextMonth; ?>&year=<?php echo $nextYear; ?>" class="w-8 h-8 rounded-lg border border-gray-200 flex items-center justify-center text-gray-500 hover:bg-gray-50 transition-colors"><i class="fa-solid fa-angle-right"></i></a>
                    </div>
                </div>
                <div class="p-6">
                    <div class="grid grid-cols-7 gap-1 text-center mb-2">
                        <div class="text-xs font-bold text-gray-400 uppercase tracking-wider py-2">Sun</div>
                        <div class="text-xs font-bold text-gray-400 uppercase tracking-wider py-2">Mon</div>
                        <div class="text-xs font-bold text-gray-400 uppercase tracking-wider py-2">Tue</div>
                        <div class="text-xs font-bold text-gray-400 uppercase tracking-wider py-2">Wed</div>
                        <div class="text-xs font-bold text-gray-400 uppercase tracking-wider py-2">Thu</div>
                        <div class="text-xs font-bold text-gray-400 uppercase tracking-wider py-2">Fri</div>
                        <div class="text-xs font-bold text-gray-400 uppercase tracking-wider py-2">Sat</div>
                    </div>
                    <div class="grid grid-cols-7 gap-1">
                        <?php
                        // Empty cells before the first day of the month
                        for ($i = 0; $i < $dayOfWeek; $i++) {
                            echo '<div class="h-10"></div>';
                        }
                        
                        // Days of the month
                        for ($day = 1; $day <= $daysInMonth; $day++) {
                            $status = $calendar_attendance[$day] ?? '';
                            $bgClass = 'bg-gray-50 text-gray-600 hover:bg-gray-100 border border-transparent';
                            $icon = '';
                            
                            if ($status === 'Present') {
                                $bgClass = 'bg-emerald-50 text-emerald-700 border-emerald-200';
                                $icon = '<i class="fa-solid fa-check absolute bottom-1 right-1 text-[8px] opacity-50"></i>';
                            } elseif ($status === 'Absent') {
                                $bgClass = 'bg-rose-50 text-rose-700 border-rose-200';
                                $icon = '<i class="fa-solid fa-xmark absolute bottom-1 right-1 text-[8px] opacity-50"></i>';
                            } elseif ($status === 'Leave') {
                                $bgClass = 'bg-amber-50 text-amber-700 border-amber-200';
                                $icon = '<i class="fa-solid fa-L absolute bottom-1 right-1 text-[8px] opacity-50"></i>';
                            }

                            $todayClass = ($day == date('j') && $month == date('n') && $year == date('Y')) ? 'ring-2 ring-indigo-500 ring-offset-1 font-bold' : 'font-medium';

                            echo '<div class="h-10 rounded-lg flex items-center justify-center text-sm relative transition-colors cursor-default ' . $bgClass . ' ' . $todayClass . '">';
                            echo $day;
                            echo $icon;
                            echo '</div>';
                        }
                        ?>
                    </div>
                    <div class="mt-6 flex justify-center gap-4 border-t border-gray-100 pt-4">
                        <div class="flex items-center text-xs text-gray-500"><span class="w-3 h-3 rounded bg-emerald-100 border border-emerald-200 mr-1.5"></span> Present</div>
                        <div class="flex items-center text-xs text-gray-500"><span class="w-3 h-3 rounded bg-rose-100 border border-rose-200 mr-1.5"></span> Absent</div>
                        <div class="flex items-center text-xs text-gray-500"><span class="w-3 h-3 rounded bg-amber-100 border border-amber-200 mr-1.5"></span> Leave</div>
                    </div>
                </div>
            </div>

            <!-- Recent Records Table (Text Wise) -->
            <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden flex flex-col h-full">
                <div class="px-6 py-5 border-b border-gray-100 bg-gray-50/50 flex justify-between items-center shrink-0">
                    <h3 class="font-bold text-gray-900 flex items-center"><i class="fa-solid fa-list-ul text-indigo-500 mr-2"></i> Text-Wise Attendance</h3>
                </div>
                <div class="overflow-y-auto flex-1 p-0" style="max-height: 400px;">
                    <div class="overflow-x-auto">`r`n<table class="w-full text-left border-collapse">
                        <thead class="sticky top-0 bg-white">
                            <tr class="border-b border-gray-100 text-[11px] uppercase tracking-wider text-gray-400 font-bold">
                                <th class="p-4 pl-6">Date</th>
                                <th class="p-4 text-right pr-6">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            <?php if(empty($attendance_records)): ?>
                                <tr>
                                    <td colspan="2" class="p-8 text-center text-gray-400">
                                        <p>No attendance records found.</p>
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach($attendance_records as $record): ?>
                                <tr class="hover:bg-gray-50/50 transition-colors">
                                    <td class="p-4 pl-6 text-sm font-semibold text-gray-900">
                                        <?php echo date('d M Y, l', strtotime($record['attendance_date'])); ?>
                                    </td>
                                    <td class="p-4 text-right pr-6">
                                        <?php 
                                            if ($record['status'] === 'Present') {
                                                echo '<span class="inline-flex items-center px-2.5 py-1 rounded-lg text-xs font-bold bg-emerald-50 text-emerald-600 border border-emerald-100">Present</span>';
                                            } elseif ($record['status'] === 'Absent') {
                                                echo '<span class="inline-flex items-center px-2.5 py-1 rounded-lg text-xs font-bold bg-rose-50 text-rose-600 border border-rose-100">Absent</span>';
                                            } else {
                                                echo '<span class="inline-flex items-center px-2.5 py-1 rounded-lg text-xs font-bold bg-amber-50 text-amber-600 border border-amber-100">Leave</span>';
                                            }
                                        ?>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>`r`n</div>
                </div>
            </div>
        </div>

    </div>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

