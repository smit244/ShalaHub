<?php
$page = 'reports';
$pageTitle = 'Attendance Report - Schoolos';
$topbarTitle = 'Attendance Report';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';
require_once __DIR__ . '/../../Super admin/config/database.php';
require_once __DIR__ . '/../../includes/helpers/fetch_classes_sections.php';

$database = new Database();
$conn = $database->getConnection();
$school_id = $_SESSION['school_id'] ?? 0;

$filter_class = $_GET['class_id'] ?? '';
$date_from = $_GET['date_from'] ?? date('Y-m-01');
$date_to = $_GET['date_to'] ?? date('Y-m-d');

$classes = [];
$class_attendance = [];
$overall_present = 0;
$overall_absent = 0;
$overall_leave = 0;
$student_attendance = [];

if ($conn) {
    try {
        $stmt = $conn->prepare("SELECT id, class_name FROM classes WHERE school_id = :sid ORDER BY class_name");
        $stmt->execute([':sid' => $school_id]);
        $classes = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Class-wise attendance summary
        $query = "SELECT c.class_name,
                  COUNT(CASE WHEN a.status = 'Present' THEN 1 END) as present_count,
                  COUNT(CASE WHEN a.status = 'Absent' THEN 1 END) as absent_count,
                  COUNT(CASE WHEN a.status = 'Leave' THEN 1 END) as leave_count,
                  COUNT(*) as total
                  FROM classes c
                  LEFT JOIN students s ON c.id = s.class_id AND s.school_id = :sid
                  LEFT JOIN attendance_students a ON s.id = a.student_id AND a.attendance_date BETWEEN :d1 AND :d2
                  WHERE c.school_id = :sid2
                  GROUP BY c.id, c.class_name ORDER BY c.class_name";
        $stmt = $conn->prepare($query);
        $stmt->execute([':sid' => $school_id, ':sid2' => $school_id, ':d1' => $date_from, ':d2' => $date_to]);
        $class_attendance = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($class_attendance as $ca) {
            $overall_present += $ca['present_count'];
            $overall_absent += $ca['absent_count'];
            $overall_leave += $ca['leave_count'];
        }

        // Individual student attendance (filtered by class if selected)
        $s_query = "SELECT s.first_name, s.last_name, c.class_name,
                    COUNT(CASE WHEN a.status = 'Present' THEN 1 END) as present_count,
                    COUNT(CASE WHEN a.status = 'Absent' THEN 1 END) as absent_count,
                    COUNT(CASE WHEN a.status = 'Leave' THEN 1 END) as leave_count,
                    COUNT(a.id) as total_days
                    FROM students s
                    LEFT JOIN classes c ON s.class_id = c.id
                    LEFT JOIN attendance_students a ON s.id = a.student_id AND a.attendance_date BETWEEN :d1 AND :d2
                    WHERE s.school_id = :sid";
        $params = [':sid' => $school_id, ':d1' => $date_from, ':d2' => $date_to];
        if ($filter_class) {
            $s_query .= " AND s.class_id = :cid";
            $params[':cid'] = $filter_class;
        }
        $s_query .= " GROUP BY s.id, s.first_name, s.last_name, c.class_name ORDER BY s.first_name";
        $stmt = $conn->prepare($s_query);
        $stmt->execute($params);
        $student_attendance = $stmt->fetchAll(PDO::FETCH_ASSOC);

    } catch (PDOException $e) {}
}

$total_records = $overall_present + $overall_absent + $overall_leave;
$present_pct = ($total_records > 0) ? round(($overall_present / $total_records) * 100, 1) : 0;
$absent_pct = ($total_records > 0) ? round(($overall_absent / $total_records) * 100, 1) : 0;
$leave_pct = ($total_records > 0) ? round(($overall_leave / $total_records) * 100, 1) : 0;
?>

<main class="flex-1 overflow-x-hidden overflow-y-auto bg-gray-50 p-6">
    <div class="max-w-7xl mx-auto fade-up">

        <div class="mb-6">
            <a href="index.php" class="text-xs font-semibold text-indigo-500 hover:text-indigo-700 transition-colors uppercase tracking-wider mb-2 inline-flex items-center"><i class="fa-solid fa-arrow-left mr-1"></i> Back to Reports</a>
            <h1 class="text-2xl font-bold text-gray-900">Attendance Report</h1>
            <p class="text-sm text-gray-500 mt-1">Student attendance rate by class and date range.</p>
        </div>

        <!-- Date Filter -->
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6 mb-8">
            <form method="GET" class="flex flex-col md:flex-row gap-5 items-end">
                <div class="flex-1">
                    <label class="block text-[11px] font-bold text-gray-400 uppercase tracking-wider mb-1.5">Class</label>
                    <select name="class_id" class="w-full px-4 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-sm focus:ring-indigo-500 focus:border-indigo-500">
                        <option value="">All Classes</option>
                        <?php foreach ($classes as $c): ?>
                            <option value="<?php echo $c['id']; ?>" <?php echo ($filter_class == $c['id']) ? 'selected' : ''; ?>><?php echo htmlspecialchars($c['class_name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="flex-1">
                    <label class="block text-[11px] font-bold text-gray-400 uppercase tracking-wider mb-1.5">From Date</label>
                    <input type="date" name="date_from" value="<?php echo $date_from; ?>" class="w-full px-4 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-sm focus:ring-indigo-500 focus:border-indigo-500">
                </div>
                <div class="flex-1">
                    <label class="block text-[11px] font-bold text-gray-400 uppercase tracking-wider mb-1.5">To Date</label>
                    <input type="date" name="date_to" value="<?php echo $date_to; ?>" class="w-full px-4 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-sm focus:ring-indigo-500 focus:border-indigo-500">
                </div>
                <div>
                    <button type="submit" class="bg-gray-800 text-white px-8 py-2.5 rounded-xl text-sm font-semibold hover:bg-gray-900 transition-colors shadow-sm">
                        <i class="fa-solid fa-filter mr-2"></i> Apply
                    </button>
                </div>
            </form>
        </div>

        <!-- Overall Stats -->
        <div class="grid grid-cols-1 md:grid-cols-4 gap-5 mb-8">
            <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-5">
                <p class="text-[11px] font-bold text-gray-400 uppercase tracking-wider">Total Records</p>
                <p class="text-3xl font-extrabold text-gray-900 mt-1"><?php echo number_format($total_records); ?></p>
            </div>
            <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-5">
                <p class="text-[11px] font-bold text-gray-400 uppercase tracking-wider">Present (<?php echo $present_pct; ?>%)</p>
                <p class="text-3xl font-extrabold text-emerald-600 mt-1"><?php echo number_format($overall_present); ?></p>
            </div>
            <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-5">
                <p class="text-[11px] font-bold text-gray-400 uppercase tracking-wider">Absent (<?php echo $absent_pct; ?>%)</p>
                <p class="text-3xl font-extrabold text-rose-500 mt-1"><?php echo number_format($overall_absent); ?></p>
            </div>
            <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-5">
                <p class="text-[11px] font-bold text-gray-400 uppercase tracking-wider">Leave (<?php echo $leave_pct; ?>%)</p>
                <p class="text-3xl font-extrabold text-amber-500 mt-1"><?php echo number_format($overall_leave); ?></p>
            </div>
        </div>

        <!-- Class-wise Attendance -->
        <?php if (!empty($class_attendance)): ?>
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden mb-8">
            <div class="px-6 py-4 border-b border-gray-100 bg-gray-50/50">
                <h3 class="font-bold text-gray-900 flex items-center"><i class="fa-solid fa-layer-group text-sky-500 mr-2"></i> Class-wise Attendance Summary</h3>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-gray-50 border-b border-gray-100 text-xs uppercase tracking-wider text-gray-500 font-semibold">
                            <th class="p-4">Class</th>
                            <th class="p-4 text-center">Present</th>
                            <th class="p-4 text-center">Absent</th>
                            <th class="p-4 text-center">Leave</th>
                            <th class="p-4 text-center">Rate</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        <?php foreach ($class_attendance as $ca): ?>
                        <?php $rate = ($ca['total'] > 0) ? round(($ca['present_count'] / $ca['total']) * 100, 1) : 0; ?>
                        <tr class="hover:bg-gray-50/50 transition-colors">
                            <td class="p-4 font-semibold text-gray-900"><?php echo htmlspecialchars($ca['class_name']); ?></td>
                            <td class="p-4 text-center"><span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold bg-emerald-50 text-emerald-600"><?php echo $ca['present_count']; ?></span></td>
                            <td class="p-4 text-center"><span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold bg-rose-50 text-rose-600"><?php echo $ca['absent_count']; ?></span></td>
                            <td class="p-4 text-center"><span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold bg-amber-50 text-amber-600"><?php echo $ca['leave_count']; ?></span></td>
                            <td class="p-4 text-center">
                                <div class="flex items-center justify-center gap-2">
                                    <div class="w-16 bg-gray-100 rounded-full h-2 overflow-hidden">
                                        <div class="h-full bg-emerald-500 rounded-full" style="width: <?php echo $rate; ?>%"></div>
                                    </div>
                                    <span class="text-xs font-bold text-gray-600"><?php echo $rate; ?>%</span>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php endif; ?>

        <!-- Student-wise Attendance -->
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
            <div class="px-6 py-4 border-b border-gray-100 bg-gray-50/50">
                <h3 class="font-bold text-gray-900 flex items-center"><i class="fa-solid fa-user-check text-indigo-500 mr-2"></i> Student-wise Breakdown</h3>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-gray-50 border-b border-gray-100 text-xs uppercase tracking-wider text-gray-500 font-semibold">
                            <th class="p-4">#</th>
                            <th class="p-4">Student</th>
                            <th class="p-4">Class</th>
                            <th class="p-4 text-center">Present</th>
                            <th class="p-4 text-center">Absent</th>
                            <th class="p-4 text-center">Leave</th>
                            <th class="p-4 text-center">Rate</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        <?php if (empty($student_attendance)): ?>
                            <tr><td colspan="7" class="p-8 text-center text-gray-400"><p>No attendance data found for this period.</p></td></tr>
                        <?php else: ?>
                            <?php foreach ($student_attendance as $i => $sa): ?>
                            <?php $rate = ($sa['total_days'] > 0) ? round(($sa['present_count'] / $sa['total_days']) * 100, 1) : 0; ?>
                            <tr class="hover:bg-gray-50/50 transition-colors">
                                <td class="p-4 text-sm text-gray-400"><?php echo $i + 1; ?></td>
                                <td class="p-4 font-semibold text-gray-900"><?php echo htmlspecialchars($sa['first_name'] . ' ' . $sa['last_name']); ?></td>
                                <td class="p-4 text-sm text-gray-500"><?php echo htmlspecialchars($sa['class_name'] ?? '-'); ?></td>
                                <td class="p-4 text-center text-sm font-bold text-emerald-600"><?php echo $sa['present_count']; ?></td>
                                <td class="p-4 text-center text-sm font-bold text-rose-500"><?php echo $sa['absent_count']; ?></td>
                                <td class="p-4 text-center text-sm font-bold text-amber-500"><?php echo $sa['leave_count']; ?></td>
                                <td class="p-4 text-center">
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold <?php echo ($rate >= 75) ? 'bg-emerald-50 text-emerald-600' : (($rate >= 50) ? 'bg-amber-50 text-amber-600' : 'bg-rose-50 text-rose-600'); ?>">
                                        <?php echo $rate; ?>%
                                    </span>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

    </div>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
