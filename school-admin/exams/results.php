<?php
$page = 'exams';
$pageTitle = 'Consolidated Results - Schoolos';
$topbarTitle = 'View Results';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';
require_once __DIR__ . '/../../Super admin/config/database.php';

$school_id = $_SESSION['school_id'] ?? 0;
$error = '';

$database = new Database();
$conn = $database->getConnection();

$exams = [];
$classes = [];
if ($conn) {
    $stmt_exams = $conn->query("SELECT id, exam_name FROM exams WHERE school_id = $school_id ORDER BY id DESC");
    $exams = $stmt_exams->fetchAll(PDO::FETCH_ASSOC);

    $stmt_classes = $conn->query("SELECT id, class_name FROM classes WHERE school_id = $school_id ORDER BY class_name ASC");
    if ($stmt_classes) $classes = $stmt_classes->fetchAll(PDO::FETCH_ASSOC);
}

$selected_exam = isset($_GET['exam_id']) ? intval($_GET['exam_id']) : 0;
$selected_class = isset($_GET['class_id']) ? intval($_GET['class_id']) : 0;

$configured_subjects = [];
$students = [];
$student_marks = [];
$total_exam_max = 0;

if ($conn && $selected_exam && $selected_class) {
    try {
        // 1. Fetch Subjects configured for this exam and class
        $sub_q = $conn->prepare("
            SELECT sub.id, sub.subject_name, es.max_marks, es.passing_marks 
            FROM exam_subjects es 
            JOIN subjects sub ON es.subject_id = sub.id 
            WHERE es.exam_id = :eid AND es.class_id = :cid
            ORDER BY sub.subject_name ASC
        ");
        $sub_q->execute([':eid' => $selected_exam, ':cid' => $selected_class]);
        while ($row = $sub_q->fetch(PDO::FETCH_ASSOC)) {
            $configured_subjects[$row['id']] = $row;
            $total_exam_max += $row['max_marks'];
        }

        // 2. Fetch Students
        $st_q = $conn->prepare("SELECT id, roll_no, first_name, last_name FROM students WHERE school_id = :sid AND class_id = :cid AND status = 'active' ORDER BY roll_no ASC");
        $st_q->execute([':sid' => $school_id, ':cid' => $selected_class]);
        while ($row = $st_q->fetch(PDO::FETCH_ASSOC)) {
            $students[] = $row;
            $student_marks[$row['id']] = [];
        }

        // 3. Fetch Marks
        if (!empty($students) && !empty($configured_subjects)) {
            $marks_q = $conn->prepare("SELECT student_id, subject_id, marks_obtained FROM marks WHERE exam_id = :eid");
            $marks_q->execute([':eid' => $selected_exam]);
            
            while ($row = $marks_q->fetch(PDO::FETCH_ASSOC)) {
                if (isset($student_marks[$row['student_id']])) {
                    $student_marks[$row['student_id']][$row['subject_id']] = $row['marks_obtained'];
                }
            }
        }
    } catch (PDOException $e) {
        $error = "Error loading results: " . $e->getMessage();
    }
}
?>

<main class="flex-1 overflow-x-hidden overflow-y-auto bg-gray-50 p-6">
    <div class="max-w-7xl mx-auto">
        
        <div class="flex items-center justify-between mb-6 print:hidden">
            <div>
                <a href="exam-list.php" class="text-sm text-blue-600 hover:underline mb-2 inline-block"><i class="fa-solid fa-arrow-left mr-1"></i> Back to Exams</a>
                <h1 class="text-2xl font-bold text-gray-900">Consolidated Class Results</h1>
                <p class="text-sm text-gray-500 mt-1">View performance analytics across all subjects.</p>
            </div>
            <?php if (count($students) > 0 && count($configured_subjects) > 0): ?>
                <button onclick="window.print()" class="bg-indigo-600 text-white px-4 py-2 rounded-lg font-medium hover:bg-indigo-700 transition-colors shadow-sm flex items-center">
                    <i class="fa-solid fa-print mr-2"></i> Print Sheet
                </button>
            <?php endif; ?>
        </div>

        <?php if ($error): ?>
            <div class="bg-red-50 border-l-4 border-red-500 text-red-700 p-4 mb-6 rounded shadow-sm print:hidden">
                <?php echo $error; ?>
            </div>
        <?php endif; ?>

        <!-- Filter Form -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 mb-6 print:hidden">
            <form method="GET" action="" class="grid grid-cols-1 md:grid-cols-3 gap-6 items-end">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Select Exam</label>
                    <select name="exam_id" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500" required>
                        <option value="">-- Select Exam --</option>
                        <?php foreach ($exams as $exam): ?>
                            <option value="<?php echo $exam['id']; ?>" <?php echo $selected_exam == $exam['id'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($exam['exam_name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Select Class</label>
                    <select name="class_id" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500" required>
                        <option value="">-- Select Class --</option>
                        <?php foreach ($classes as $cls): ?>
                            <option value="<?php echo $cls['id']; ?>" <?php echo $selected_class == $cls['id'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($cls['class_name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <button type="submit" class="w-full bg-blue-600 text-white px-6 py-2 rounded-lg font-medium hover:bg-blue-700 transition-colors shadow-sm">
                        View Consolidated Result
                    </button>
                </div>
            </form>
        </div>

        <!-- Results Table -->
        <?php if ($selected_exam && $selected_class): ?>
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden print:border-none print:shadow-none">
                <?php if (count($configured_subjects) == 0): ?>
                    <div class="p-6">
                        <div class="bg-yellow-50 border-l-4 border-yellow-500 text-yellow-700 p-4 rounded shadow-sm">
                            No subjects have been configured for this exam and class yet. Please <a href="exam-subjects.php?exam_id=<?php echo $selected_exam; ?>&class_id=<?php echo $selected_class; ?>" class="underline font-medium">configure subjects</a> first.
                        </div>
                    </div>
                <?php elseif (count($students) == 0): ?>
                    <div class="p-6">
                        <div class="bg-blue-50 border-l-4 border-blue-500 text-blue-700 p-4 rounded shadow-sm">
                            No active students found in this class.
                        </div>
                    </div>
                <?php else: ?>
                    <div class="overflow-x-auto max-h-[70vh]">
                        <table class="w-full text-center border-collapse">
                            <thead class="sticky top-0 bg-gray-800 text-white z-10 print:bg-transparent print:text-black print:static">
                                <tr>
                                    <th class="p-3 border-b border-r border-gray-700 min-w-[80px] print:border-gray-300">Roll No</th>
                                    <th class="p-3 border-b border-r border-gray-700 text-left min-w-[200px] print:border-gray-300">Student Name</th>
                                    
                                    <?php foreach ($configured_subjects as $sub): ?>
                                        <th class="p-3 border-b border-r border-gray-700 min-w-[120px] print:border-gray-300">
                                            <?php echo htmlspecialchars($sub['subject_name']); ?><br>
                                            <span class="text-xs text-gray-300 font-normal print:text-gray-600">(Max: <?php echo $sub['max_marks']; ?>)</span>
                                        </th>
                                    <?php endforeach; ?>
                                    
                                    <th class="p-3 border-b border-r border-gray-700 min-w-[100px] print:border-gray-300">
                                        Total<br><span class="text-xs text-gray-300 font-normal print:text-gray-600">(/<?php echo $total_exam_max; ?>)</span>
                                    </th>
                                    <th class="p-3 border-b border-r border-gray-700 min-w-[100px] print:border-gray-300">%</th>
                                    <th class="p-3 border-b border-gray-700 min-w-[100px] print:border-gray-300">Result</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 print:divide-gray-300">
                                <?php foreach ($students as $st): ?>
                                    <?php 
                                        $sid = $st['id'];
                                        $student_total = 0;
                                        $is_fail = false;
                                        $marks_entered = false;
                                    ?>
                                    <tr class="hover:bg-gray-50 transition-colors group">
                                        <td class="p-3 border-r border-gray-100 text-gray-600 print:border-gray-300">
                                            <?php echo htmlspecialchars($st['roll_no'] ?: '-'); ?>
                                        </td>
                                        <td class="p-3 border-r border-gray-100 text-left font-bold text-gray-900 print:border-gray-300">
                                            <?php echo htmlspecialchars($st['first_name'] . ' ' . $st['last_name']); ?>
                                        </td>
                                        
                                        <?php foreach ($configured_subjects as $sub_id => $sub): ?>
                                            <?php 
                                                $mark = isset($student_marks[$sid][$sub_id]) ? $student_marks[$sid][$sub_id] : null;
                                                if ($mark !== null) {
                                                    $marks_entered = true;
                                                    $mark_val = floatval($mark);
                                                    $student_total += $mark_val;
                                                    if ($mark_val < $sub['passing_marks']) {
                                                        $is_fail = true;
                                                        echo "<td class='p-3 border-r border-gray-100 font-bold text-red-600 bg-red-50/50 print:border-gray-300'>" . $mark_val . "</td>";
                                                    } else {
                                                        echo "<td class='p-3 border-r border-gray-100 print:border-gray-300'>" . $mark_val . "</td>";
                                                    }
                                                } else {
                                                    echo "<td class='p-3 border-r border-gray-100 text-gray-400 print:border-gray-300'>-</td>";
                                                }
                                            ?>
                                        <?php endforeach; ?>
                                        
                                        <?php if ($marks_entered): ?>
                                            <td class="p-3 border-r border-gray-100 font-bold print:border-gray-300"><?php echo $student_total; ?></td>
                                            <td class="p-3 border-r border-gray-100 font-bold text-blue-600 print:border-gray-300">
                                                <?php echo ($total_exam_max > 0) ? round(($student_total / $total_exam_max) * 100, 2) : 0; ?>%
                                            </td>
                                            <td class="p-3 font-bold print:border-gray-300">
                                                <?php if ($is_fail): ?>
                                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded text-xs font-medium bg-red-100 text-red-800">FAIL</span>
                                                <?php else: ?>
                                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded text-xs font-medium bg-green-100 text-green-800">PASS</span>
                                                <?php endif; ?>
                                            </td>
                                        <?php else: ?>
                                            <td class="p-3 border-r border-gray-100 text-gray-400 print:border-gray-300">-</td>
                                            <td class="p-3 border-r border-gray-100 text-gray-400 print:border-gray-300">-</td>
                                            <td class="p-3 print:border-gray-300"><span class="inline-flex items-center px-2.5 py-0.5 rounded text-xs font-medium bg-gray-100 text-gray-800">N/A</span></td>
                                        <?php endif; ?>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        <?php endif; ?>
        
    </div>
</main>

<style>
    @media print {
        body { background-color: white !important; }
        main { overflow: visible !important; }
        .max-h-\[70vh\] { max-height: none !important; }
        table { width: 100% !important; border-collapse: collapse !important; }
        th, td { border: 1px solid #ddd !important; }
        .bg-red-50\/50 { background-color: #fee2e2 !important; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        .bg-red-100 { background-color: #fee2e2 !important; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        .bg-green-100 { background-color: #dcfce3 !important; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        .bg-gray-100 { background-color: #f3f4f6 !important; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
    }
</style>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
