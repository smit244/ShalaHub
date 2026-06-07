<?php
$page = 'my-classes';
$pageTitle = 'Student Performance - ShalaHub';
$topbarTitle = 'Performance Overview';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';
require_once __DIR__ . '/../../Super admin/config/database.php';

$database = new Database();
$conn = $database->getConnection();

$class_id = $_GET['id'] ?? 0;
$school_id = $_SESSION['school_id'] ?? 0;

$performances = [];
if ($conn && $class_id) {
    try {
        $stmt = $conn->prepare("
            SELECT id, roll_no, CONCAT(first_name, ' ', last_name) as name
            FROM students
            WHERE class_id = :cid AND school_id = :sid AND status = 'active'
            ORDER BY roll_no ASC
        ");
        $stmt->bindParam(':cid', $class_id);
        $stmt->bindParam(':sid', $school_id);
        $stmt->execute();
        $students = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($students as $st) {
            // Placeholder: currently no complex marks/attendance calculation
            // Generating mock data for the real student until tables are populated
            $performances[] = [
                'roll_no' => $st['roll_no'],
                'name' => $st['name'],
                'attendance' => rand(70, 100), 
                'assignment_score' => rand(60, 100), 
                'midterm' => rand(50, 100),
                'grade' => 'N/A'
            ];
        }
        
        foreach ($performances as &$perf) {
            $avg = ($perf['assignment_score'] + $perf['midterm']) / 2;
            if ($avg >= 90) $perf['grade'] = 'A+';
            elseif ($avg >= 80) $perf['grade'] = 'A';
            elseif ($avg >= 70) $perf['grade'] = 'B+';
            elseif ($avg >= 60) $perf['grade'] = 'B';
            elseif ($avg >= 50) $perf['grade'] = 'C';
            else $perf['grade'] = 'D';
        }
    } catch (PDOException $e) {
    }
}

function getGradeColor($grade) {
    if (strpos($grade, 'A') !== false) return 'bg-emerald-100 text-emerald-700';
    if (strpos($grade, 'B') !== false) return 'bg-indigo-100 text-indigo-700';
    if (strpos($grade, 'C') !== false) return 'bg-amber-100 text-amber-700';
    return 'bg-rose-100 text-rose-700';
}
function getProgressColor($val) {
    if ($val >= 90) return 'bg-emerald-500';
    if ($val >= 75) return 'bg-indigo-500';
    if ($val >= 60) return 'bg-amber-500';
    return 'bg-rose-500';
}
?>

<main class="flex-1 overflow-x-hidden overflow-y-auto p-6 lg:p-8 bg-gray-50/50">
    
    <div class="mb-6 flex items-center justify-between fade-up">
        <div>
            <a href="class-details.php?id=<?php echo $class_id; ?>" class="inline-flex items-center text-sm font-medium text-gray-500 hover:text-indigo-600 mb-2 transition-colors">
                <i class="fa-solid fa-arrow-left mr-2"></i> Back to Class Details
            </a>
            <h1 class="text-2xl font-bold text-gray-900">Student Performance</h1>
            <p class="text-sm text-gray-500 mt-1">Track attendance, assignments, and exam scores</p>
        </div>
        <div>
            <a href="../exams/index.php" class="px-4 py-2 bg-indigo-600 text-white text-sm font-semibold rounded-lg shadow-sm hover:bg-indigo-700 transition-colors">
                <i class="fa-solid fa-pen mr-2"></i> Update Marks
            </a>
        </div>
    </div>

    <!-- Analytics Summary Cards -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8 fade-up fade-up-1">
        <div class="panel p-5 flex items-center gap-4">
            <div class="w-12 h-12 rounded-xl bg-emerald-50 text-emerald-500 flex items-center justify-center">
                <i class="fa-solid fa-calendar-check text-xl"></i>
            </div>
            <div>
                <p class="text-xs font-bold text-gray-400 uppercase">Avg Attendance</p>
                <h3 class="text-2xl font-bold text-gray-900 mt-1">88.2%</h3>
            </div>
        </div>
        <div class="panel p-5 flex items-center gap-4">
            <div class="w-12 h-12 rounded-xl bg-indigo-50 text-indigo-500 flex items-center justify-center">
                <i class="fa-solid fa-clipboard-check text-xl"></i>
            </div>
            <div>
                <p class="text-xs font-bold text-gray-400 uppercase">Avg Assignment Score</p>
                <h3 class="text-2xl font-bold text-gray-900 mt-1">80.0%</h3>
            </div>
        </div>
        <div class="panel p-5 flex items-center gap-4">
            <div class="w-12 h-12 rounded-xl bg-amber-50 text-amber-500 flex items-center justify-center">
                <i class="fa-solid fa-award text-xl"></i>
            </div>
            <div>
                <p class="text-xs font-bold text-gray-400 uppercase">Top Grade</p>
                <h3 class="text-2xl font-bold text-gray-900 mt-1">A+</h3>
            </div>
        </div>
    </div>

    <!-- Performance Table -->
    <div class="panel overflow-hidden fade-up fade-up-2">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-gray-50/80 border-b border-gray-100">
                        <th class="px-6 py-4 text-xs font-bold text-gray-500 uppercase tracking-wider w-20">Roll</th>
                        <th class="px-6 py-4 text-xs font-bold text-gray-500 uppercase tracking-wider">Student Name</th>
                        <th class="px-6 py-4 text-xs font-bold text-gray-500 uppercase tracking-wider w-48">Attendance</th>
                        <th class="px-6 py-4 text-xs font-bold text-gray-500 uppercase tracking-wider text-center">Assignments (%)</th>
                        <th class="px-6 py-4 text-xs font-bold text-gray-500 uppercase tracking-wider text-center">Midterm (%)</th>
                        <th class="px-6 py-4 text-xs font-bold text-gray-500 uppercase tracking-wider text-center">Overall Grade</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <?php foreach($performances as $perf): ?>
                    <tr class="hover:bg-gray-50/50 transition-colors">
                        <td class="px-6 py-4 font-semibold text-gray-600"><?php echo htmlspecialchars($perf['roll_no']); ?></td>
                        <td class="px-6 py-4 font-bold text-gray-900"><?php echo htmlspecialchars($perf['name']); ?></td>
                        <td class="px-6 py-4">
                            <div class="flex items-center gap-3">
                                <div class="flex-1 h-2 bg-gray-100 rounded-full overflow-hidden">
                                    <div class="h-full rounded-full <?php echo getProgressColor($perf['attendance']); ?>" style="width: <?php echo $perf['attendance']; ?>%"></div>
                                </div>
                                <span class="text-xs font-bold text-gray-600 w-8"><?php echo $perf['attendance']; ?>%</span>
                            </div>
                        </td>
                        <td class="px-6 py-4 text-center font-medium text-gray-700"><?php echo $perf['assignment_score']; ?></td>
                        <td class="px-6 py-4 text-center font-medium text-gray-700"><?php echo $perf['midterm']; ?></td>
                        <td class="px-6 py-4 text-center">
                            <span class="inline-flex items-center justify-center px-2.5 py-1 text-xs font-bold rounded-md <?php echo getGradeColor($perf['grade']); ?>">
                                <?php echo htmlspecialchars($perf['grade']); ?>
                            </span>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
