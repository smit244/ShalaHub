<?php
$page = 'attendance';
$pageTitle = 'Monthly Attendance Report - Shalahub';
$topbarTitle = 'Monthly Attendance';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';
require_once __DIR__ . '/../../Super admin/config/database.php';

$school_id = $_SESSION['school_id'] ?? 0;
$database = new Database();
$conn = $database->getConnection();

$classes = [];
if ($conn) {
    try {
        $stmt = $conn->prepare("SELECT id, class_name FROM classes WHERE school_id = :sid ORDER BY class_name ASC");
        $stmt->bindParam(':sid', $school_id);
        $stmt->execute();
        $classes = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {}
}

$selected_class_id = $_GET['class_id'] ?? '';
$selected_month = $_GET['month'] ?? date('Y-m'); // format YYYY-MM

$students = [];
$attendance_matrix = [];
$days_in_month = cal_days_in_month(CAL_GREGORIAN, date('m', strtotime($selected_month)), date('Y', strtotime($selected_month)));

if ($conn && $selected_class_id && $selected_month) {
    try {
        // Fetch active students for the class
        $stmt = $conn->prepare("SELECT id, roll_no, first_name, last_name FROM students WHERE school_id = :sid AND class_id = :cid AND status = 'active' ORDER BY first_name ASC");
        $stmt->bindParam(':sid', $school_id);
        $stmt->bindParam(':cid', $selected_class_id);
        $stmt->execute();
        $students = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        if (!empty($students)) {
            $student_ids = array_column($students, 'id');
            $placeholders = implode(',', array_fill(0, count($student_ids), '?'));
            $start_date = $selected_month . '-01';
            $end_date = $selected_month . '-' . $days_in_month;
            
            $query = "SELECT student_id, attendance_date, status FROM attendance_students WHERE attendance_date BETWEEN ? AND ? AND student_id IN ($placeholders)";
            
            $params = array_merge([$start_date, $end_date], $student_ids);
            $attStmt = $conn->prepare($query);
            $attStmt->execute($params);
            
            while ($row = $attStmt->fetch(PDO::FETCH_ASSOC)) {
                $day = (int)date('d', strtotime($row['attendance_date']));
                $attendance_matrix[$row['student_id']][$day] = $row['status'];
            }
        }
    } catch (PDOException $e) {}
}
?>

<main class="flex-1 overflow-x-hidden overflow-y-auto bg-gray-50 p-6">
    <div class="max-w-full mx-auto flex flex-col md:flex-row justify-between items-center mb-6">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Monthly Attendance</h1>
            <p class="text-sm text-gray-500 mt-1">View student attendance for the entire month.</p>
        </div>
        <div class="mt-4 md:mt-0 flex gap-3">
            <a href="attendance-report.php" class="bg-white text-gray-700 px-4 py-2 rounded-lg font-medium border border-gray-200 hover:bg-gray-50 transition-colors shadow-sm flex items-center">
                <i class="fa-solid fa-arrow-left mr-2 text-gray-400"></i> Back to Daily
            </a>
        </div>
    </div>

    <!-- Filter Bar -->
    <div class="bg-white p-5 rounded-xl shadow-sm border border-gray-100 mb-6">
        <form action="monthly-report.php" method="GET" class="flex flex-col md:flex-row gap-4 items-end">
            <div class="w-full md:w-64">
                <label class="block text-sm font-medium text-gray-700 mb-1">Select Class *</label>
                <select name="class_id" required class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500">
                    <option value="">-- Choose Class --</option>
                    <?php foreach($classes as $cls): ?>
                        <option value="<?php echo $cls['id']; ?>" <?php echo $selected_class_id == $cls['id'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($cls['class_name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="w-full md:w-48">
                <label class="block text-sm font-medium text-gray-700 mb-1">Month *</label>
                <input type="month" name="month" value="<?php echo htmlspecialchars($selected_month); ?>" required class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500">
            </div>
            <button type="submit" class="bg-gray-900 text-white px-6 py-2 rounded-lg font-medium hover:bg-black transition-colors shadow-sm">
                <i class="fa-solid fa-magnifying-glass mr-1.5"></i> Load Report
            </button>
        </form>
    </div>

    <?php if ($selected_class_id): ?>
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
            <div class="px-6 py-4 border-b border-gray-100 bg-gray-50/50 flex justify-between items-center">
                <h3 class="text-base font-bold text-gray-800">
                    <i class="fa-regular fa-calendar-days text-blue-500 mr-2"></i> 
                    Attendance for <?php echo date('F Y', strtotime($selected_month . '-01')); ?>
                </h3>
                <div class="flex items-center gap-4 text-xs font-medium text-gray-500">
                    <span class="flex items-center"><div class="w-2 h-2 rounded-full bg-green-500 mr-1.5"></div> Present</span>
                    <span class="flex items-center"><div class="w-2 h-2 rounded-full bg-red-500 mr-1.5"></div> Absent</span>
                    <span class="flex items-center"><div class="w-2 h-2 rounded-full bg-amber-500 mr-1.5"></div> Leave</span>
                </div>
            </div>

            <?php if (empty($students)): ?>
                <div class="p-12 text-center text-gray-500">No active students in this class.</div>
            <?php else: ?>
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse text-xs">
                        <thead>
                            <tr class="border-b border-gray-100 uppercase tracking-wider text-gray-500 font-semibold bg-gray-50">
                                <th class="p-3 sticky left-0 bg-gray-50 border-r border-gray-100 min-w-[200px] z-10">Student Name</th>
                                <?php for($i=1; $i<=$days_in_month; $i++): ?>
                                    <th class="p-2 text-center min-w-[32px]"><?php echo $i; ?></th>
                                <?php endfor; ?>
                                <th class="p-3 text-center bg-green-50 border-l border-gray-100 text-green-700">P</th>
                                <th class="p-3 text-center bg-red-50 text-red-700">A</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            <?php foreach($students as $student): 
                                $sid = $student['id'];
                                $totalP = 0;
                                $totalA = 0;
                            ?>
                            <tr class="hover:bg-gray-50/50 transition-colors">
                                <td class="p-3 sticky left-0 bg-white border-r border-gray-100 font-medium text-gray-900 z-10">
                                    <span class="text-gray-400 mr-1"><?php echo htmlspecialchars($student['roll_no']); ?></span>
                                    <?php echo htmlspecialchars($student['first_name'] . ' ' . $student['last_name']); ?>
                                </td>
                                
                                <?php for($i=1; $i<=$days_in_month; $i++): 
                                    $status = $attendance_matrix[$sid][$i] ?? '';
                                    $bgClass = '';
                                    $text = '-';
                                    if ($status === 'Present') { $bgClass = 'bg-green-100 text-green-700'; $text = 'P'; $totalP++; }
                                    elseif ($status === 'Absent') { $bgClass = 'bg-red-100 text-red-700'; $text = 'A'; $totalA++; }
                                    elseif ($status === 'Leave') { $bgClass = 'bg-amber-100 text-amber-700'; $text = 'L'; }
                                ?>
                                    <td class="p-1 text-center border-r border-gray-50">
                                        <?php if($text !== '-'): ?>
                                            <div class="w-6 h-6 mx-auto rounded flex items-center justify-center font-bold <?php echo $bgClass; ?>"><?php echo $text; ?></div>
                                        <?php else: ?>
                                            <div class="w-6 h-6 mx-auto flex items-center justify-center text-gray-300">-</div>
                                        <?php endif; ?>
                                    </td>
                                <?php endfor; ?>
                                
                                <td class="p-3 text-center font-bold text-green-600 bg-green-50/30 border-l border-gray-100"><?php echo $totalP; ?></td>
                                <td class="p-3 text-center font-bold text-red-600 bg-red-50/30"><?php echo $totalA; ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
