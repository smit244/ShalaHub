<?php
$page = 'attendance';
$pageTitle = 'Attendance History - SchoolOS';
$topbarTitle = 'Attendance History';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';
require_once __DIR__ . '/../../Super admin/config/database.php';

$database = new Database();
$conn = $database->getConnection();

$class_id = $_GET['id'] ?? 0;
$school_id = $_SESSION['school_id'] ?? 0;

$month_year = $_GET['month'] ?? date('Y-m'); // Format: YYYY-MM
$selected_timestamp = strtotime($month_year . '-01');
$days_in_month = date('t', $selected_timestamp);
$month_name = date('F Y', $selected_timestamp);

$className = "Unknown Class";
if ($conn && $class_id) {
    $stmt = $conn->prepare("SELECT class_name FROM classes WHERE id = :cid AND school_id = :sid");
    $stmt->execute(['cid' => $class_id, 'sid' => $school_id]);
    $className = $stmt->fetchColumn();
}

$students = [];
$attendance_records = [];

if ($conn && $class_id) {
    try {
        // Fetch students
        $stmt = $conn->prepare("
            SELECT id, roll_no, CONCAT(first_name, ' ', last_name) as name
            FROM students
            WHERE class_id = :cid AND school_id = :sid AND status = 'active'
            ORDER BY CAST(roll_no AS UNSIGNED) ASC
        ");
        $stmt->bindParam(':cid', $class_id);
        $stmt->bindParam(':sid', $school_id);
        $stmt->execute();
        $students = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Fetch attendance for the month
        $start_date = $month_year . '-01';
        $end_date = $month_year . '-' . $days_in_month;
        
        $attStmt = $conn->prepare("
            SELECT a.student_id, DAY(a.attendance_date) as day, a.status
            FROM attendance_students a
            JOIN students s ON a.student_id = s.id
            WHERE s.class_id = :cid AND a.attendance_date BETWEEN :sdate AND :edate
        ");
        $attStmt->execute(['cid' => $class_id, 'sdate' => $start_date, 'edate' => $end_date]);
        $records = $attStmt->fetchAll(PDO::FETCH_ASSOC);
        
        foreach ($records as $rec) {
            $attendance_records[$rec['student_id']][$rec['day']] = $rec['status'];
        }

    } catch (PDOException $e) {
        // Handle error silently
    }
}
?>

<main class="flex-1 overflow-x-hidden overflow-y-auto p-6 lg:p-8 bg-gray-50/50 relative">
    
    <div class="mb-6 flex items-center justify-between fade-up">
        <div>
            <a href="index.php" class="inline-flex items-center text-sm font-medium text-gray-500 hover:text-indigo-600 mb-2 transition-colors">
                <i class="fa-solid fa-arrow-left mr-2"></i> Back to Classes
            </a>
            <h1 class="text-2xl font-bold text-gray-900">Attendance History: <?php echo htmlspecialchars($className); ?></h1>
            <p class="text-sm text-gray-500 mt-1">Monthly attendance overview</p>
        </div>
        <div>
            <button onclick="window.print()" class="px-4 py-2 bg-white border border-gray-200 text-gray-700 text-sm font-medium rounded-lg shadow-sm hover:bg-gray-50 transition-colors">
                <i class="fa-solid fa-print mr-2"></i> Print Report
            </button>
        </div>
    </div>

    <div class="panel p-6 mb-6 fade-up fade-up-1">
        <form method="GET" class="flex flex-col sm:flex-row items-end gap-4">
            <input type="hidden" name="id" value="<?php echo $class_id; ?>">
            <div class="flex-1 max-w-xs">
                <label class="block text-sm font-bold text-gray-700 mb-2">Select Month</label>
                <input type="month" name="month" value="<?php echo htmlspecialchars($month_year); ?>" class="w-full rounded-xl border border-gray-300 p-3 text-sm focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 outline-none transition-all">
            </div>
            <button type="submit" class="px-5 py-3 bg-gray-900 text-white font-bold rounded-xl hover:bg-gray-800 transition-colors shadow-sm">
                View History
            </button>
        </form>
    </div>

    <?php if (!empty($students)): ?>
    <div class="panel overflow-hidden fade-up fade-up-2 mb-6">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse whitespace-nowrap">
                <thead>
                    <tr class="bg-gray-50/80 border-b border-gray-100">
                        <th class="px-4 py-3 text-xs font-bold text-gray-500 uppercase tracking-wider sticky left-0 z-10 bg-gray-50/80">Student</th>
                        <?php for($d = 1; $d <= $days_in_month; $d++): ?>
                            <th class="px-2 py-3 text-xs font-bold text-gray-500 uppercase tracking-wider text-center w-8">
                                <?php echo $d; ?>
                            </th>
                        <?php endfor; ?>
                        <th class="px-4 py-3 text-xs font-bold text-gray-500 uppercase tracking-wider text-center">Summary</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <?php foreach($students as $student): 
                        $present = 0;
                        $absent = 0;
                        $leave = 0;
                    ?>
                    <tr class="hover:bg-gray-50/50 transition-colors">
                        <td class="px-4 py-3 sticky left-0 z-10 bg-white">
                            <div class="font-bold text-gray-900 text-sm"><?php echo htmlspecialchars($student['name']); ?></div>
                            <div class="text-xs text-gray-500">Roll: <?php echo htmlspecialchars($student['roll_no']); ?></div>
                        </td>
                        <?php for($d = 1; $d <= $days_in_month; $d++): 
                            $status = $attendance_records[$student['id']][$d] ?? '-';
                            $statusClass = 'text-gray-300';
                            $statusChar = '-';
                            
                            if ($status === 'Present') {
                                $statusClass = 'text-emerald-500 font-bold';
                                $statusChar = 'P';
                                $present++;
                            } elseif ($status === 'Absent') {
                                $statusClass = 'text-rose-500 font-bold';
                                $statusChar = 'A';
                                $absent++;
                            } elseif ($status === 'Leave') {
                                $statusClass = 'text-amber-500 font-bold';
                                $statusChar = 'L';
                                $leave++;
                            }
                        ?>
                            <td class="px-2 py-3 text-center text-xs <?php echo $statusClass; ?>">
                                <?php echo $statusChar; ?>
                            </td>
                        <?php endfor; ?>
                        <td class="px-4 py-3 text-center">
                            <div class="flex items-center justify-center gap-2 text-xs font-bold">
                                <span class="text-emerald-500" title="Present"><?php echo $present; ?>P</span>
                                <span class="text-rose-500" title="Absent"><?php echo $absent; ?>A</span>
                                <span class="text-amber-500" title="Leave"><?php echo $leave; ?>L</span>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php elseif ($class_id): ?>
        <div class="panel p-10 text-center fade-up fade-up-2">
            <div class="w-16 h-16 bg-gray-100 rounded-full flex items-center justify-center mx-auto mb-4">
                <i class="fa-solid fa-users-slash text-2xl text-gray-400"></i>
            </div>
            <h3 class="text-lg font-bold text-gray-900">No Students Found</h3>
            <p class="text-sm text-gray-500 mt-1">There are no active students in this class.</p>
        </div>
    <?php endif; ?>
</main>

<style>
/* Add styling to handle the sticky first column in print mode correctly */
@media print {
    body { background: white; }
    .panel { box-shadow: none !important; border: 1px solid #eee; }
    table { page-break-inside: auto; }
    tr { page-break-inside: avoid; page-break-after: auto; }
    .sticky { position: static !important; }
}
</style>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
