<?php
$page = 'attendance';
$pageTitle = 'Monthly Attendance Summary - Shalahub';
$topbarTitle = 'Monthly Attendance Summary';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';
require_once __DIR__ . '/../../Super admin/config/database.php';

$database = new Database();
$conn = $database->getConnection();
$school_id = $_SESSION['school_id'] ?? 0;

$month_year = $_GET['month_year'] ?? date('Y-m'); // format YYYY-MM
$class_id = $_GET['class_id'] ?? '';

// Fetch Classes
$classes = [];
if ($conn) {
    $stmt = $conn->prepare("SELECT id, class_name FROM classes WHERE school_id = :sid ORDER BY class_name ASC");
    $stmt->execute([':sid' => $school_id]);
    $classes = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

$students = [];
$attendance_data = []; // [student_id][day] => status
$days_in_month = date('t', strtotime($month_year . '-01'));

if ($class_id) {
    // Fetch students
    $stmt = $conn->prepare("SELECT id, first_name, last_name, roll_no FROM students WHERE school_id = :sid AND class_id = :cid AND status = 'active' ORDER BY roll_no ASC, first_name ASC");
    $stmt->execute([':sid' => $school_id, ':cid' => $class_id]);
    $students = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Fetch attendance for the month
    $start_date = $month_year . '-01';
    $end_date = $month_year . '-' . $days_in_month;
    
    $query = "SELECT student_id, attendance_date, status 
              FROM attendance_students 
              WHERE attendance_date BETWEEN :start AND :end 
              AND student_id IN (SELECT id FROM students WHERE class_id = :cid AND school_id = :sid)";
    $stmt = $conn->prepare($query);
    $stmt->execute([':start' => $start_date, ':end' => $end_date, ':cid' => $class_id, ':sid' => $school_id]);
    $records = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($records as $r) {
        $day = (int)date('d', strtotime($r['attendance_date']));
        $attendance_data[$r['student_id']][$day] = $r['status'];
    }
}
?>

<main class="flex-1 overflow-x-hidden overflow-y-auto bg-gray-50 p-6">
    <div class="max-w-full mx-auto">
        <div class="flex flex-col md:flex-row justify-between items-center mb-6">
            <div class="flex items-center">
                <a href="student-attendance.php" class="text-gray-500 hover:text-blue-600 transition-colors mr-3">
                    <i class="fa-solid fa-arrow-left"></i>
                </a>
                <div>
                    <h1 class="text-2xl font-bold text-gray-900">Monthly Attendance Summary</h1>
                    <p class="text-sm text-gray-500 mt-1">View the complete attendance grid for a selected month.</p>
                </div>
            </div>
            <div class="mt-4 md:mt-0 flex gap-3">
                <button onclick="window.print()" class="bg-white text-gray-700 px-4 py-2 rounded-lg font-medium border border-gray-200 hover:bg-gray-50 transition-colors shadow-sm flex items-center">
                    <i class="fa-solid fa-print mr-2 text-blue-500"></i> Print Summary
                </button>
            </div>
        </div>

        <!-- Filters -->
        <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-100 mb-6 print:hidden">
            <form method="GET" action="monthly-summary.php" class="grid grid-cols-1 md:grid-cols-3 gap-4 items-end">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Select Month</label>
                    <input type="month" name="month_year" value="<?php echo htmlspecialchars($month_year); ?>" max="<?php echo date('Y-m'); ?>" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500" required>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Select Class</label>
                    <select name="class_id" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500" required>
                        <option value="">-- Choose Class --</option>
                        <?php foreach($classes as $c): ?>
                            <option value="<?php echo $c['id']; ?>" <?php echo $class_id == $c['id'] ? 'selected' : ''; ?>><?php echo htmlspecialchars($c['class_name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <button type="submit" class="w-full bg-blue-600 text-white px-4 py-2 rounded-lg font-medium hover:bg-blue-700 transition-colors shadow-sm">
                        Load Summary
                    </button>
                </div>
            </form>
        </div>

        <?php if ($class_id): ?>
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
                <div class="p-4 bg-gray-50 border-b border-gray-100 flex justify-between items-center">
                    <h3 class="font-semibold text-gray-800"><i class="fa-solid fa-calendar-days text-blue-500 mr-2"></i> Attendance Grid (<?php echo date('F Y', strtotime($month_year . '-01')); ?>)</h3>
                    <div class="flex gap-4 text-xs font-medium text-gray-600">
                        <span class="flex items-center"><span class="w-3 h-3 rounded-full bg-green-500 mr-1"></span> P - Present</span>
                        <span class="flex items-center"><span class="w-3 h-3 rounded-full bg-red-500 mr-1"></span> A - Absent</span>
                        <span class="flex items-center"><span class="w-3 h-3 rounded-full bg-yellow-500 mr-1"></span> L - Leave</span>
                    </div>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse border border-gray-200">
                        <thead>
                            <tr class="bg-gray-100 border-b border-gray-200 text-[10px] uppercase tracking-wider text-gray-600 font-semibold text-center">
                                <th class="p-2 border-r border-gray-200 sticky left-0 bg-gray-100 z-10 w-48 text-left">Student Name</th>
                                <?php for($i = 1; $i <= $days_in_month; $i++): ?>
                                    <th class="p-1 border-r border-gray-200 w-8"><?php echo $i; ?></th>
                                <?php endfor; ?>
                                <th class="p-1 border-gray-200 text-green-600">Total P</th>
                                <th class="p-1 border-gray-200 text-red-600">Total A</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 text-sm">
                            <?php if (empty($students)): ?>
                                <tr>
                                    <td colspan="<?php echo $days_in_month + 3; ?>" class="p-8 text-center text-gray-500">
                                        No students found in this class.
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach($students as $student): 
                                    $student_total_p = 0;
                                    $student_total_a = 0;
                                    $student_total_l = 0;
                                ?>
                                    <tr class="hover:bg-gray-50 text-center">
                                        <td class="p-2 border-r border-gray-200 sticky left-0 bg-white group-hover:bg-gray-50 text-left font-medium text-gray-900 truncate max-w-[200px]">
                                            <span class="text-xs text-gray-400 font-mono mr-1"><?php echo htmlspecialchars($student['roll_no'] ?? '-'); ?></span> 
                                            <?php echo htmlspecialchars($student['first_name'] . ' ' . $student['last_name']); ?>
                                        </td>
                                        <?php for($i = 1; $i <= $days_in_month; $i++): 
                                            $status = $attendance_data[$student['id']][$i] ?? '';
                                            $cell_class = '';
                                            $label = '-';
                                            
                                            if ($status == 'Present') {
                                                $cell_class = 'bg-green-100 text-green-700 font-bold';
                                                $label = 'P';
                                                $student_total_p++;
                                            } else if ($status == 'Absent') {
                                                $cell_class = 'bg-red-100 text-red-700 font-bold';
                                                $label = 'A';
                                                $student_total_a++;
                                            } else if ($status == 'Leave') {
                                                $cell_class = 'bg-yellow-100 text-yellow-700 font-bold';
                                                $label = 'L';
                                                $student_total_l++;
                                            }
                                        ?>
                                            <td class="p-1 border-r border-gray-200 text-xs <?php echo $cell_class; ?>">
                                                <?php echo $label; ?>
                                            </td>
                                        <?php endfor; ?>
                                        <td class="p-1 border-r border-gray-200 font-bold text-green-600 bg-green-50"><?php echo $student_total_p; ?></td>
                                        <td class="p-1 font-bold text-red-600 bg-red-50"><?php echo $student_total_a; ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        <?php else: ?>
            <div class="bg-white p-12 rounded-xl shadow-sm border border-gray-100 text-center">
                <i class="fa-regular fa-calendar text-5xl text-gray-300 mb-4"></i>
                <h3 class="text-lg font-medium text-gray-900">Select a class and month</h3>
                <p class="text-gray-500 mt-1">Use the filters above to generate the monthly attendance grid.</p>
            </div>
        <?php endif; ?>
    </div>
</main>

<style>
@media print {
    body { background-color: white !important; }
    .sidebar-scroll, .topbar, nav, header { display: none !important; }
    main { padding: 0 !important; margin: 0 !important; overflow: visible !important; }
    .print\:hidden { display: none !important; }
    .shadow-sm { box-shadow: none !important; border: 1px solid #ddd !important; }
}
</style>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
