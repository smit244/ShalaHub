<?php
$page = 'attendance';
$pageTitle = 'Attendance Reports - Shalahub';
$topbarTitle = 'Attendance Reports';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';
require_once __DIR__ . '/../../Super admin/config/database.php';

$database = new Database();
$conn = $database->getConnection();
$school_id = $_SESSION['school_id'] ?? 0;

$date = $_GET['date'] ?? date('Y-m-d');
$class_id = $_GET['class_id'] ?? '';

// Fetch Classes
$classes = [];
if ($conn) {
    $stmt = $conn->prepare("SELECT id, class_name FROM classes WHERE school_id = :sid ORDER BY class_name ASC");
    $stmt->execute([':sid' => $school_id]);
    $classes = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Fetch Metrics & Absentees
$total_students = 0;
$present_count = 0;
$absent_count = 0;
$leave_count = 0;
$absentees = [];

if ($class_id) {
    // Total Active Students in this class
    $stmt = $conn->prepare("SELECT COUNT(id) as total FROM students WHERE school_id = :sid AND class_id = :cid AND status = 'active'");
    $stmt->execute([':sid' => $school_id, ':cid' => $class_id]);
    $total_students = $stmt->fetch(PDO::FETCH_ASSOC)['total'] ?? 0;

    // Attendance records for this class & date
    $query = "SELECT a.status, s.id, s.first_name, s.last_name, s.admission_no, s.roll_no, s.parent_name, s.parent_mobile 
              FROM attendance_students a 
              JOIN students s ON a.student_id = s.id 
              WHERE a.attendance_date = :dt AND s.school_id = :sid AND s.class_id = :cid AND s.status = 'active'";
    $stmt = $conn->prepare($query);
    $stmt->execute([':dt' => $date, ':sid' => $school_id, ':cid' => $class_id]);
    $records = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($records as $r) {
        if ($r['status'] == 'Present') $present_count++;
        if ($r['status'] == 'Absent') {
            $absent_count++;
            $absentees[] = $r;
        }
        if ($r['status'] == 'Leave') $leave_count++;
    }
}
$attendance_percentage = $total_students > 0 ? round(($present_count / $total_students) * 100, 1) : 0;
$unmarked_count = max(0, $total_students - ($present_count + $absent_count + $leave_count));
?>

<main class="flex-1 overflow-x-hidden overflow-y-auto bg-gray-50 p-6">
    <div class="max-w-7xl mx-auto">
        <div class="flex flex-col md:flex-row justify-between items-center mb-6">
            <div class="flex items-center">
                <a href="student-attendance.php" class="text-gray-500 hover:text-blue-600 transition-colors mr-3">
                    <i class="fa-solid fa-arrow-left"></i>
                </a>
                <div>
                    <h1 class="text-2xl font-bold text-gray-900">Attendance Reports</h1>
                    <p class="text-sm text-gray-500 mt-1">View attendance metrics and absentees for a specific day.</p>
                </div>
            </div>
            <div class="mt-4 md:mt-0 flex gap-3">
                <button onclick="window.print()" class="bg-white text-gray-700 px-4 py-2 rounded-lg font-medium border border-gray-200 hover:bg-gray-50 transition-colors shadow-sm flex items-center">
                    <i class="fa-solid fa-print mr-2 text-blue-500"></i> Print Report
                </button>
            </div>
        </div>

        <!-- Filters -->
        <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-100 mb-6 print:hidden">
            <form method="GET" action="reports.php" class="grid grid-cols-1 md:grid-cols-3 gap-4 items-end">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Select Date</label>
                    <input type="date" name="date" value="<?php echo htmlspecialchars($date); ?>" max="<?php echo date('Y-m-d'); ?>" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500" required>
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
                        Generate Report
                    </button>
                </div>
            </form>
        </div>

        <?php if ($class_id): ?>
            <!-- Metrics Cards -->
            <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-6">
                <!-- Total Present -->
                <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 flex items-center relative overflow-hidden">
                    <div class="absolute right-0 top-0 bottom-0 w-2 bg-green-500"></div>
                    <div class="w-12 h-12 rounded-full bg-green-50 text-green-500 flex items-center justify-center text-xl mr-4">
                        <i class="fa-solid fa-user-check"></i>
                    </div>
                    <div>
                        <p class="text-sm text-gray-500 font-medium uppercase tracking-wide">Present</p>
                        <p class="text-2xl font-bold text-gray-900"><?php echo $present_count; ?></p>
                    </div>
                </div>

                <!-- Total Absent -->
                <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 flex items-center relative overflow-hidden">
                    <div class="absolute right-0 top-0 bottom-0 w-2 bg-red-500"></div>
                    <div class="w-12 h-12 rounded-full bg-red-50 text-red-500 flex items-center justify-center text-xl mr-4">
                        <i class="fa-solid fa-user-xmark"></i>
                    </div>
                    <div>
                        <p class="text-sm text-gray-500 font-medium uppercase tracking-wide">Absent</p>
                        <p class="text-2xl font-bold text-gray-900"><?php echo $absent_count; ?></p>
                    </div>
                </div>

                <!-- Total Leave -->
                <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 flex items-center relative overflow-hidden">
                    <div class="absolute right-0 top-0 bottom-0 w-2 bg-yellow-500"></div>
                    <div class="w-12 h-12 rounded-full bg-yellow-50 text-yellow-600 flex items-center justify-center text-xl mr-4">
                        <i class="fa-solid fa-user-clock"></i>
                    </div>
                    <div>
                        <p class="text-sm text-gray-500 font-medium uppercase tracking-wide">Leave</p>
                        <p class="text-2xl font-bold text-gray-900"><?php echo $leave_count; ?></p>
                    </div>
                </div>

                <!-- Attendance Percentage -->
                <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 flex items-center relative overflow-hidden">
                    <div class="absolute right-0 top-0 bottom-0 w-2 bg-blue-500"></div>
                    <div class="w-12 h-12 rounded-full bg-blue-50 text-blue-500 flex items-center justify-center text-xl mr-4">
                        <i class="fa-solid fa-chart-line"></i>
                    </div>
                    <div>
                        <p class="text-sm text-gray-500 font-medium uppercase tracking-wide">Attendance %</p>
                        <p class="text-2xl font-bold text-gray-900"><?php echo $attendance_percentage; ?>%</p>
                    </div>
                </div>
            </div>

            <?php if ($unmarked_count > 0): ?>
                <div class="bg-yellow-50 border-l-4 border-yellow-500 text-yellow-800 p-4 mb-6 rounded shadow-sm text-sm print:hidden">
                    <i class="fa-solid fa-triangle-exclamation mr-2"></i> <strong>Incomplete Data:</strong> <?php echo $unmarked_count; ?> students out of <?php echo $total_students; ?> have not been marked for this date.
                </div>
            <?php endif; ?>

            <!-- Absentees Table -->
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
                <div class="p-4 bg-gray-50 border-b border-gray-100 flex justify-between items-center">
                    <h3 class="font-semibold text-gray-800"><i class="fa-solid fa-users-slash text-red-500 mr-2"></i> Absent Students List</h3>
                    <span class="text-xs bg-gray-200 text-gray-700 px-2 py-1 rounded font-mono">Date: <?php echo date('d M Y', strtotime($date)); ?></span>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="bg-gray-50 border-b border-gray-100 text-xs uppercase tracking-wider text-gray-500 font-semibold">
                                <th class="p-4">Roll No</th>
                                <th class="p-4">Student Name</th>
                                <th class="p-4">Admission No</th>
                                <th class="p-4">Parent Name</th>
                                <th class="p-4">Parent Mobile</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            <?php if (empty($absentees)): ?>
                                <tr>
                                    <td colspan="5" class="p-8 text-center text-gray-500">
                                        <i class="fa-regular fa-face-smile text-4xl mb-3 text-green-400"></i>
                                        <p>Great! No absent students on this date.</p>
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach($absentees as $ab): ?>
                                    <tr class="hover:bg-gray-50 transition-colors">
                                        <td class="p-4 text-sm font-mono text-gray-600"><?php echo htmlspecialchars($ab['roll_no'] ?? '-'); ?></td>
                                        <td class="p-4 font-medium text-gray-900"><?php echo htmlspecialchars($ab['first_name'] . ' ' . $ab['last_name']); ?></td>
                                        <td class="p-4 text-sm text-gray-600 uppercase"><?php echo htmlspecialchars($ab['admission_no'] ?? '-'); ?></td>
                                        <td class="p-4 text-sm text-gray-600"><?php echo htmlspecialchars($ab['parent_name'] ?? '-'); ?></td>
                                        <td class="p-4 text-sm text-gray-600">
                                            <?php if(!empty($ab['parent_mobile'])): ?>
                                                <a href="tel:<?php echo htmlspecialchars($ab['parent_mobile']); ?>" class="text-blue-600 hover:underline"><i class="fa-solid fa-phone text-xs mr-1"></i> <?php echo htmlspecialchars($ab['parent_mobile']); ?></a>
                                            <?php else: ?>
                                                -
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        <?php else: ?>
            <div class="bg-white p-12 rounded-xl shadow-sm border border-gray-100 text-center">
                <i class="fa-solid fa-magnifying-glass-chart text-5xl text-gray-300 mb-4"></i>
                <h3 class="text-lg font-medium text-gray-900">Select a class and date</h3>
                <p class="text-gray-500 mt-1">Use the filters above to generate an attendance report.</p>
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
