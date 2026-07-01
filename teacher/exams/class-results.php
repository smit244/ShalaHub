<?php
$page = 'exams';
$pageTitle = 'Class Results - SchoolOS';
$topbarTitle = 'Class Performance';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';
require_once __DIR__ . '/../../Super admin/config/database.php';

$school_id = $_SESSION['school_id'] ?? 0;
$teacher_id = $_SESSION['teacher_id'] ?? 0;

$database = new Database();
$conn = $database->getConnection();

$exams = [];
$classes = [];

if ($conn) {
    // Ensure is_published column exists
    try {
        $col_check = $conn->query("SHOW COLUMNS FROM exams LIKE 'is_published'");
        if ($col_check->rowCount() === 0) {
            $conn->exec("ALTER TABLE exams ADD is_published TINYINT(1) DEFAULT 0");
        }
    } catch (PDOException $e) {}

    $stmt_exams = $conn->prepare("SELECT id, exam_name, is_published FROM exams WHERE school_id = :sid ORDER BY id DESC");
    $stmt_exams->execute([':sid' => $school_id]);
    $exams = $stmt_exams->fetchAll(PDO::FETCH_ASSOC);

    $stmt_classes = $conn->prepare("SELECT id, class_name FROM classes WHERE school_id = :sid ORDER BY class_name ASC");
    $stmt_classes->execute([':sid' => $school_id]);
    $classes = $stmt_classes->fetchAll(PDO::FETCH_ASSOC);
}

$selected_exam = isset($_GET['exam_id']) ? intval($_GET['exam_id']) : 0;
$selected_class = isset($_GET['class_id']) ? intval($_GET['class_id']) : 0;

$students = [];
$class_stats = [
    'total_students' => 0,
    'passed' => 0,
    'failed' => 0,
    'avg_percentage' => 0
];

if ($conn && $selected_exam && $selected_class) {
    // Get students in this class
    $stmt_stu = $conn->prepare("SELECT id, roll_no, first_name, last_name, section_id FROM students WHERE school_id = :sid AND class_id = :cid AND status = 'active' ORDER BY roll_no ASC");
    $stmt_stu->execute([':sid' => $school_id, ':cid' => $selected_class]);
    $students_list = $stmt_stu->fetchAll(PDO::FETCH_ASSOC);

    // Get Sections map
    $sec_stmt = $conn->prepare("SELECT id, section_name FROM sections WHERE class_id = :cid");
    $sec_stmt->execute([':cid' => $selected_class]);
    $sections = [];
    while ($s = $sec_stmt->fetch(PDO::FETCH_ASSOC)) {
        $sections[$s['id']] = $s['section_name'];
    }

    $total_percentage_sum = 0;
    
    foreach ($students_list as $student) {
        $student_id = $student['id'];
        
        // Fetch all marks for this student for this exam
        $marks_q = $conn->prepare("
            SELECT es.max_marks, es.passing_marks, m.marks_obtained 
            FROM exam_subjects es 
            LEFT JOIN marks m ON m.subject_id = es.subject_id AND m.exam_id = es.exam_id AND m.student_id = :sid 
            WHERE es.exam_id = :eid AND es.class_id = :cid
        ");
        $marks_q->execute([
            ':sid' => $student_id,
            ':eid' => $selected_exam,
            ':cid' => $selected_class
        ]);
        
        $total_max = 0;
        $total_obtained = 0;
        $is_pass = true;
        $has_any_marks = false;

        while ($row = $marks_q->fetch(PDO::FETCH_ASSOC)) {
            $total_max += $row['max_marks'];
            $obtained = $row['marks_obtained'] !== null ? floatval($row['marks_obtained']) : 0;
            if ($row['marks_obtained'] !== null) $has_any_marks = true;
            $total_obtained += $obtained;
            
            if ($obtained < $row['passing_marks']) {
                $is_pass = false;
            }
        }
        
        if ($total_max > 0) {
            $percentage = ($total_obtained / $total_max) * 100;
            $grade = $is_pass ? 'Pass' : 'Fail';
            
            if ($has_any_marks) {
                $class_stats['total_students']++;
                if ($is_pass) $class_stats['passed']++;
                else $class_stats['failed']++;
                
                $total_percentage_sum += $percentage;
            }
            
            $student['total_max'] = $total_max;
            $student['total_obtained'] = $total_obtained;
            $student['percentage'] = round($percentage, 2);
            $student['grade'] = $grade;
            $student['has_marks'] = $has_any_marks;
            $students[] = $student;
        }
    }
    
    if ($class_stats['total_students'] > 0) {
        $class_stats['avg_percentage'] = round($total_percentage_sum / $class_stats['total_students'], 2);
    }
}
?>

<main class="flex-1 overflow-x-hidden overflow-y-auto p-6 lg:p-8 bg-gray-50/50">
    <div class="mb-6 fade-up">
        <a href="exam-list.php" class="inline-flex items-center text-sm font-medium text-gray-500 hover:text-indigo-600 mb-2 transition-colors">
            <i class="fa-solid fa-arrow-left mr-2"></i> Back to Exams
        </a>
        <h1 class="text-2xl font-bold text-gray-900">Class Performance Overview</h1>
        <p class="text-sm text-gray-500 mt-1">Review the overall exam performance of a specific class.</p>
    </div>

    <!-- Filter Panel -->
    <div class="panel p-6 mb-8 border border-gray-100 shadow-sm rounded-2xl bg-white fade-up fade-up-1">
        <form method="GET" action="" class="grid grid-cols-1 md:grid-cols-3 gap-6 items-end">
            <div>
                <label class="block text-sm font-bold text-gray-700 mb-2">Select Exam</label>
                <select name="exam_id" class="w-full rounded-lg border border-gray-300 p-3 text-sm focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 outline-none" required>
                    <option value="">-- Choose Exam --</option>
                    <?php foreach ($exams as $exam): ?>
                        <option value="<?php echo $exam['id']; ?>" <?php echo $selected_exam == $exam['id'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($exam['exam_name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="block text-sm font-bold text-gray-700 mb-2">Select Class</label>
                <select name="class_id" class="w-full rounded-lg border border-gray-300 p-3 text-sm focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 outline-none" required>
                    <option value="">-- Choose Class --</option>
                    <?php foreach ($classes as $cls): ?>
                        <option value="<?php echo $cls['id']; ?>" <?php echo $selected_class == $cls['id'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($cls['class_name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <button type="submit" class="w-full py-3 bg-indigo-600 text-white text-sm font-bold rounded-lg shadow-sm hover:bg-indigo-700 transition-colors flex items-center justify-center">
                    <i class="fa-solid fa-chart-line mr-2"></i> View Results
                </button>
            </div>
        </form>
    </div>

    <?php if ($selected_exam && $selected_class): ?>
        <?php if (empty($students)): ?>
            <div class="panel p-8 text-center rounded-2xl shadow-sm border border-gray-100 bg-white">
                <div class="w-16 h-16 rounded-full bg-gray-50 flex items-center justify-center mx-auto mb-4 border border-gray-100">
                    <i class="fa-solid fa-file-excel text-2xl text-gray-400"></i>
                </div>
                <h3 class="text-lg font-bold text-gray-900 mb-1">No Timetable Configured</h3>
                <p class="text-sm text-gray-500">There are no subjects configured for this class in this exam.</p>
            </div>
        <?php else: ?>
            
            <!-- Statistics Cards -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6 mb-8 fade-up fade-up-2">
                <div class="panel p-6 rounded-2xl shadow-sm border border-gray-100 bg-white flex items-center justify-between">
                    <div>
                        <p class="text-sm font-bold text-gray-500 uppercase tracking-wider mb-1">Students Graded</p>
                        <h3 class="text-2xl font-black text-gray-900"><?php echo $class_stats['total_students']; ?></h3>
                    </div>
                    <div class="w-12 h-12 rounded-full bg-blue-50 text-blue-600 flex items-center justify-center text-xl">
                        <i class="fa-solid fa-users"></i>
                    </div>
                </div>
                <div class="panel p-6 rounded-2xl shadow-sm border border-gray-100 bg-white flex items-center justify-between">
                    <div>
                        <p class="text-sm font-bold text-gray-500 uppercase tracking-wider mb-1">Passed</p>
                        <h3 class="text-2xl font-black text-emerald-600"><?php echo $class_stats['passed']; ?></h3>
                    </div>
                    <div class="w-12 h-12 rounded-full bg-emerald-50 text-emerald-600 flex items-center justify-center text-xl">
                        <i class="fa-solid fa-check"></i>
                    </div>
                </div>
                <div class="panel p-6 rounded-2xl shadow-sm border border-gray-100 bg-white flex items-center justify-between">
                    <div>
                        <p class="text-sm font-bold text-gray-500 uppercase tracking-wider mb-1">Failed</p>
                        <h3 class="text-2xl font-black text-rose-600"><?php echo $class_stats['failed']; ?></h3>
                    </div>
                    <div class="w-12 h-12 rounded-full bg-rose-50 text-rose-600 flex items-center justify-center text-xl">
                        <i class="fa-solid fa-xmark"></i>
                    </div>
                </div>
                <div class="panel p-6 rounded-2xl shadow-sm border border-gray-100 bg-white flex items-center justify-between">
                    <div>
                        <p class="text-sm font-bold text-gray-500 uppercase tracking-wider mb-1">Class Average</p>
                        <h3 class="text-2xl font-black text-indigo-600"><?php echo $class_stats['avg_percentage']; ?>%</h3>
                    </div>
                    <div class="w-12 h-12 rounded-full bg-indigo-50 text-indigo-600 flex items-center justify-center text-xl">
                        <i class="fa-solid fa-percent"></i>
                    </div>
                </div>
            </div>

            <!-- Student Results Table -->
            <div class="panel border border-gray-100 shadow-sm rounded-2xl overflow-hidden bg-white fade-up fade-up-3">
                <div class="px-6 py-5 border-b border-gray-100 bg-gray-50/50 flex items-center justify-between">
                    <h3 class="font-bold text-gray-800"><i class="fa-solid fa-clipboard-list text-indigo-500 mr-2"></i> Detailed Roster</h3>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left">
                        <thead>
                            <tr class="bg-white border-b border-gray-100 text-[11px] uppercase tracking-wider text-gray-400 font-bold">
                                <th class="px-6 py-4 w-24">Roll No</th>
                                <th class="px-6 py-4">Student Name</th>
                                <th class="px-6 py-4 w-32">Section</th>
                                <th class="px-6 py-4 text-center">Score</th>
                                <th class="px-6 py-4 text-center">Percentage</th>
                                <th class="px-6 py-4 text-center">Final Result</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-50">
                            <?php foreach ($students as $student): ?>
                                <tr class="hover:bg-gray-50/50 transition-colors">
                                    <td class="px-6 py-4 font-semibold text-gray-600">
                                        <?php echo htmlspecialchars($student['roll_no'] ?: '-'); ?>
                                    </td>
                                    <td class="px-6 py-4 font-bold text-gray-900">
                                        <?php echo htmlspecialchars($student['first_name'] . ' ' . $student['last_name']); ?>
                                    </td>
                                    <td class="px-6 py-4 text-sm text-gray-500">
                                        <?php echo isset($sections[$student['section_id']]) ? htmlspecialchars($sections[$student['section_id']]) : '-'; ?>
                                    </td>
                                    <td class="px-6 py-4 text-center">
                                        <?php if ($student['has_marks']): ?>
                                            <span class="font-bold text-gray-900"><?php echo $student['total_obtained']; ?></span>
                                            <span class="text-xs text-gray-400">/ <?php echo $student['total_max']; ?></span>
                                        <?php else: ?>
                                            <span class="text-xs text-gray-400">Not Graded</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="px-6 py-4 text-center">
                                        <?php if ($student['has_marks']): ?>
                                            <span class="font-bold text-gray-900"><?php echo $student['percentage']; ?>%</span>
                                        <?php else: ?>
                                            <span class="text-xs text-gray-400">-</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="px-6 py-4 text-center">
                                        <?php if ($student['has_marks']): ?>
                                            <?php if ($student['grade'] === 'Pass'): ?>
                                                <span class="inline-flex items-center px-2.5 py-1 rounded-md text-xs font-bold bg-emerald-50 text-emerald-600 border border-emerald-100">PASS</span>
                                            <?php else: ?>
                                                <span class="inline-flex items-center px-2.5 py-1 rounded-md text-xs font-bold bg-rose-50 text-rose-600 border border-rose-100">FAIL</span>
                                            <?php endif; ?>
                                        <?php else: ?>
                                            <span class="text-xs text-gray-400">-</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        <?php endif; ?>
    <?php endif; ?>

</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
