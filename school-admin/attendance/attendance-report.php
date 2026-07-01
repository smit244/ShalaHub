<?php
$page = 'attendance';
$pageTitle = 'Attendance Report - Schoolos';
$topbarTitle = 'Daily Attendance Report';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';
require_once __DIR__ . '/../../Super admin/config/database.php';

$school_id = $_SESSION['school_id'] ?? 0;
$database = new Database();
$conn = $database->getConnection();

$selected_date = $_GET['date'] ?? date('Y-m-d');
$report_type = $_GET['type'] ?? 'student'; // 'student' or 'teacher'

$classes = [];
$report_data = [];

if ($conn) {
    if ($report_type === 'student') {
        // Fetch class-wise attendance summary
        try {
            $query = "
                SELECT 
                    c.id as class_id, 
                    c.class_name,
                    COUNT(s.id) as total_students,
                    SUM(CASE WHEN att.status = 'Present' THEN 1 ELSE 0 END) as present_count,
                    SUM(CASE WHEN att.status = 'Absent' THEN 1 ELSE 0 END) as absent_count,
                    SUM(CASE WHEN att.status = 'Leave' THEN 1 ELSE 0 END) as leave_count,
                    SUM(CASE WHEN att.id IS NULL THEN 1 ELSE 0 END) as not_marked
                FROM classes c
                LEFT JOIN students s ON c.id = s.class_id AND s.school_id = :sid AND s.status = 'active'
                LEFT JOIN attendance_students att ON s.id = att.student_id AND att.attendance_date = :adate
                WHERE c.school_id = :sid2
                GROUP BY c.id, c.class_name
                ORDER BY c.class_name ASC
            ";
            $stmt = $conn->prepare($query);
            $stmt->bindParam(':sid', $school_id);
            $stmt->bindParam(':adate', $selected_date);
            $stmt->bindParam(':sid2', $school_id);
            $stmt->execute();
            $report_data = $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {}
    } else {
        // Fetch teacher attendance summary
        try {
            $query = "
                SELECT 
                    'Teachers' as group_name,
                    COUNT(t.id) as total_teachers,
                    SUM(CASE WHEN att.status = 'Present' THEN 1 ELSE 0 END) as present_count,
                    SUM(CASE WHEN att.status = 'Absent' THEN 1 ELSE 0 END) as absent_count,
                    SUM(CASE WHEN att.status = 'Leave' THEN 1 ELSE 0 END) as leave_count,
                    SUM(CASE WHEN att.id IS NULL THEN 1 ELSE 0 END) as not_marked
                FROM teachers t
                LEFT JOIN attendance_teachers att ON t.id = att.teacher_id AND att.attendance_date = :adate
                WHERE t.school_id = :sid AND t.status = 'active'
            ";
            $stmt = $conn->prepare($query);
            $stmt->bindParam(':sid', $school_id);
            $stmt->bindParam(':adate', $selected_date);
            $stmt->execute();
            $report_data = $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {}
    }
}
?>

<main class="flex-1 overflow-x-hidden overflow-y-auto bg-gray-50 p-6">
    <div class="max-w-7xl mx-auto flex flex-col md:flex-row justify-between items-center mb-6">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Attendance Report</h1>
            <p class="text-sm text-gray-500 mt-1">View daily attendance summaries.</p>
        </div>
        <div class="mt-4 md:mt-0 flex gap-3">
            <a href="monthly-report.php" class="bg-white text-gray-700 px-4 py-2 rounded-lg font-medium border border-gray-200 hover:bg-gray-50 transition-colors shadow-sm flex items-center">
                <i class="fa-regular fa-calendar-days mr-2 text-gray-400"></i> Monthly View
            </a>
            <a href="export.php?date=<?php echo htmlspecialchars($selected_date); ?>&type=<?php echo htmlspecialchars($report_type); ?>" class="bg-blue-600 text-white px-4 py-2 rounded-lg font-medium hover:bg-blue-700 transition-colors shadow-sm flex items-center">
                <i class="fa-solid fa-download mr-2"></i> Export CSV
            </a>
        </div>
    </div>

    <!-- Filter Bar -->
    <div class="bg-white p-5 rounded-xl shadow-sm border border-gray-100 mb-6">
        <form action="attendance-report.php" method="GET" class="flex flex-col md:flex-row gap-4 items-end">
            <div class="w-full md:w-64">
                <label class="block text-sm font-medium text-gray-700 mb-1">Report Type</label>
                <select name="type" required class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500">
                    <option value="student" <?php echo $report_type === 'student' ? 'selected' : ''; ?>>Student Attendance</option>
                    <option value="teacher" <?php echo $report_type === 'teacher' ? 'selected' : ''; ?>>Teacher Attendance</option>
                </select>
            </div>
            <div class="w-full md:w-48">
                <label class="block text-sm font-medium text-gray-700 mb-1">Date</label>
                <input type="date" name="date" value="<?php echo htmlspecialchars($selected_date); ?>" required class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500">
            </div>
            <button type="submit" class="bg-gray-900 text-white px-6 py-2 rounded-lg font-medium hover:bg-black transition-colors shadow-sm">
                <i class="fa-solid fa-filter mr-1.5"></i> Generate Report
            </button>
        </form>
    </div>

    <!-- Data Table -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-100 bg-gray-50/50 flex justify-between items-center">
            <h3 class="text-base font-bold text-gray-800">
                <i class="fa-solid fa-chart-pie text-blue-500 mr-2"></i> 
                Summary for <?php echo date('d M Y', strtotime($selected_date)); ?>
            </h3>
        </div>
        
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="border-b border-gray-100 text-xs uppercase tracking-wider text-gray-500 font-semibold bg-white">
                        <th class="p-4"><?php echo $report_type === 'student' ? 'Class Name' : 'Group'; ?></th>
                        <th class="p-4 text-center">Total Enrolled</th>
                        <th class="p-4 text-center text-green-600">Present</th>
                        <th class="p-4 text-center text-red-600">Absent</th>
                        <th class="p-4 text-center text-amber-500">Leave</th>
                        <th class="p-4 text-center text-gray-400">Not Marked</th>
                        <th class="p-4 text-right">Attendance %</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-50">
                    <?php if (empty($report_data)): ?>
                        <tr>
                            <td colspan="7" class="p-8 text-center text-gray-500">No data available for this date.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach($report_data as $row): 
                            $total = $report_type === 'student' ? ($row['total_students'] ?? 0) : ($row['total_teachers'] ?? 0);
                            $present = $row['present_count'] ?? 0;
                            $absent = $row['absent_count'] ?? 0;
                            $leave = $row['leave_count'] ?? 0;
                            $not_marked = $row['not_marked'] ?? 0;
                            $name = $report_type === 'student' ? ($row['class_name'] ?? 'Unknown') : ($row['group_name'] ?? 'Teachers');
                            
                            $percentage = 0;
                            if ($total > 0 && ($total - $not_marked) > 0) {
                                // Percentage based on marked attendance, or total enrolled. Usually based on total enrolled.
                                $percentage = round(($present / $total) * 100, 1);
                            }
                        ?>
                        <tr class="hover:bg-gray-50/50 transition-colors">
                            <td class="p-4 font-bold text-gray-800"><?php echo htmlspecialchars($name); ?></td>
                            <td class="p-4 text-center font-medium text-gray-600"><?php echo $total; ?></td>
                            <td class="p-4 text-center font-bold text-green-600"><?php echo $present; ?></td>
                            <td class="p-4 text-center font-bold text-red-600"><?php echo $absent; ?></td>
                            <td class="p-4 text-center font-bold text-amber-500"><?php echo $leave; ?></td>
                            <td class="p-4 text-center font-medium text-gray-400"><?php echo $not_marked; ?></td>
                            <td class="p-4 text-right">
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold <?php echo $percentage >= 80 ? 'bg-green-100 text-green-800' : ($percentage >= 50 ? 'bg-amber-100 text-amber-800' : 'bg-red-100 text-red-800'); ?>">
                                    <?php echo $percentage; ?>%
                                </span>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
