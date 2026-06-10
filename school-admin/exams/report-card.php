<?php
$page = 'exams';
$pageTitle = 'Report Card - Shalahub';
$topbarTitle = 'Student Report Card';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';
require_once __DIR__ . '/../../Super admin/config/database.php';
require_once __DIR__ . '/../helpers/send_result_email.php';

$school_id = $_SESSION['school_id'] ?? 0;
$error = '';

$database = new Database();
$conn = $database->getConnection();

$school_name = "ShalaHub School";
$exams = [];
$classes = [];

if ($conn) {
    try {
        $stmt_sch = $conn->prepare("SELECT school_name FROM schools WHERE id = :id");
        $stmt_sch->execute([':id' => $school_id]);
        $sch = $stmt_sch->fetch(PDO::FETCH_ASSOC);
        if ($sch) $school_name = $sch['school_name'];

        $stmt_exams = $conn->query("SELECT id, exam_name FROM exams WHERE school_id = $school_id ORDER BY id DESC");
        $exams = $stmt_exams->fetchAll(PDO::FETCH_ASSOC);

        $stmt_classes = $conn->query("SELECT id, class_name FROM classes WHERE school_id = $school_id ORDER BY class_name ASC");
        if ($stmt_classes) $classes = $stmt_classes->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        $error = "Failed to load data.";
    }
}

$selected_exam = isset($_GET['exam_id']) ? intval($_GET['exam_id']) : 0;
$selected_class = isset($_GET['class_id']) ? intval($_GET['class_id']) : 0;
$student_id = isset($_GET['student_id']) ? intval($_GET['student_id']) : 0;

$students = [];
if ($conn && $selected_exam && $selected_class && !$student_id) {
    try {
        $stmt = $conn->prepare("SELECT id, roll_no, first_name, last_name FROM students WHERE school_id = :sid AND class_id = :cid AND status = 'active' ORDER BY roll_no ASC");
        $stmt->execute([':sid' => $school_id, ':cid' => $selected_class]);
        $students = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        $error = "Error loading students.";
    }
}

$report_data = null;
if ($conn && $selected_exam && $selected_class && $student_id) {
    try {
        // 1. Student Info
        $st_q = $conn->prepare("SELECT s.*, c.class_name FROM students s LEFT JOIN classes c ON s.class_id = c.id WHERE s.id = :id");
        $st_q->execute([':id' => $student_id]);
        $student_info = $st_q->fetch(PDO::FETCH_ASSOC);

        // 2. Exam Info
        $ex_q = $conn->prepare("SELECT exam_name FROM exams WHERE id = :id");
        $ex_q->execute([':id' => $selected_exam]);
        $exam_info = $ex_q->fetch(PDO::FETCH_ASSOC);

        // 3. Marks and Subjects
        $marks_q = $conn->prepare("
            SELECT sub.subject_name, es.max_marks, es.passing_marks, m.marks_obtained 
            FROM exam_subjects es 
            JOIN subjects sub ON es.subject_id = sub.id 
            LEFT JOIN marks m ON m.subject_id = es.subject_id AND m.exam_id = es.exam_id AND m.student_id = :sid 
            WHERE es.exam_id = :eid AND es.class_id = :cid
        ");
        $marks_q->execute([
            ':sid' => $student_id,
            ':eid' => $selected_exam,
            ':cid' => $selected_class
        ]);
        
        $marks_list = [];
        $total_max = 0;
        $total_obtained = 0;
        $is_pass = true;

        while ($row = $marks_q->fetch(PDO::FETCH_ASSOC)) {
            $marks_list[] = $row;
            $total_max += $row['max_marks'];
            $obtained = $row['marks_obtained'] !== null ? floatval($row['marks_obtained']) : 0;
            $total_obtained += $obtained;
            
            if ($obtained < $row['passing_marks']) {
                $is_pass = false;
            }
        }
        
        $percentage = $total_max > 0 ? ($total_obtained / $total_max) * 100 : 0;
        
        if ($student_info && $exam_info) {
            $report_data = [
                'student' => $student_info,
                'exam' => $exam_info,
                'marks' => $marks_list,
                'total_max' => $total_max,
                'total_obtained' => $total_obtained,
                'percentage' => round($percentage, 2),
                'result' => $is_pass ? 'PASS' : 'FAIL'
            ];

            // Handle email result action
            if (isset($_GET['action']) && $_GET['action'] === 'email_result') {
                $grade = $is_pass ? 'PASS' : 'FAIL';
                $emailSent = sendResultEmail($student_info, $exam_info['exam_name'], $total_max, $total_obtained, round($percentage, 2), $grade, $marks_list);
                if ($emailSent) {
                    $error = "<div class='text-green-700'>Result emailed successfully to " . htmlspecialchars($student_info['email']) . "!</div>";
                } else {
                    $error = "Failed to send email to " . htmlspecialchars($student_info['email']) . ".";
                }
            }
        }
    } catch (PDOException $e) {
        $error = "Failed to generate report card: " . $e->getMessage();
    }
}
?>

<main class="flex-1 overflow-x-hidden overflow-y-auto bg-gray-50 p-6 print:p-0 print:bg-white">
    <div class="max-w-6xl mx-auto">
        
        <!-- Top Action Bar (Hidden on Print) -->
        <div class="flex justify-between align-items-center mb-6 print:hidden">
            <div>
                <?php if ($student_id): ?>
                    <a href="?exam_id=<?php echo $selected_exam; ?>&class_id=<?php echo $selected_class; ?>" class="text-sm text-blue-600 hover:underline mb-2 inline-block"><i class="fa-solid fa-arrow-left mr-1"></i> Back to Student List</a>
                    <h1 class="text-2xl font-bold text-gray-900">Student Report Card</h1>
                <?php else: ?>
                    <a href="publish-result.php" class="text-sm text-blue-600 hover:underline mb-2 inline-block"><i class="fa-solid fa-arrow-left mr-1"></i> Back to Publish Results</a>
                    <h1 class="text-2xl font-bold text-gray-900">Generate Report Cards</h1>
                    <p class="text-sm text-gray-500 mt-1">Select class to view and print student report cards.</p>
                <?php endif; ?>
            </div>
            
            <?php if ($student_id): ?>
                <div class="flex space-x-2">
                    <a href="?action=email_result&exam_id=<?php echo $selected_exam; ?>&class_id=<?php echo $selected_class; ?>&student_id=<?php echo $student_id; ?>" class="bg-amber-500 text-white px-4 py-2 rounded-lg font-medium hover:bg-amber-600 transition-colors shadow-sm flex items-center">
                        <i class="fa-solid fa-envelope mr-2"></i> Email Result
                    </a>
                    <button onclick="window.print()" class="bg-indigo-600 text-white px-4 py-2 rounded-lg font-medium hover:bg-indigo-700 transition-colors shadow-sm flex items-center">
                        <i class="fa-solid fa-print mr-2"></i> Print Report Card
                    </button>
                </div>
            <?php endif; ?>
        </div>

        <?php if ($error): ?>
            <div class="bg-red-50 border-l-4 border-red-500 text-red-700 p-4 mb-6 rounded shadow-sm print:hidden">
                <?php echo $error; ?>
            </div>
        <?php endif; ?>

        <?php if (!$student_id): ?>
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
                            Get Students
                        </button>
                    </div>
                </form>
            </div>

            <!-- Student List -->
            <?php if ($selected_exam && $selected_class): ?>
                <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden print:hidden">
                    <?php if (count($students) > 0): ?>
                        <div class="overflow-x-auto">
                            <table class="w-full text-left border-collapse">
                                <thead>
                                    <tr class="bg-gray-50 border-b border-gray-100 text-xs uppercase tracking-wider text-gray-500 font-semibold">
                                        <th class="p-4 w-24">Roll No</th>
                                        <th class="p-4">Student Name</th>
                                        <th class="p-4 w-48 text-right">Action</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-100">
                                    <?php foreach ($students as $st): ?>
                                        <tr class="hover:bg-gray-50 transition-colors">
                                            <td class="p-4 font-medium text-gray-600"><?php echo htmlspecialchars($st['roll_no'] ?: '-'); ?></td>
                                            <td class="p-4 font-bold text-gray-900"><?php echo htmlspecialchars($st['first_name'] . ' ' . $st['last_name']); ?></td>
                                            <td class="p-4 text-right">
                                                <a href="?exam_id=<?php echo $selected_exam; ?>&class_id=<?php echo $selected_class; ?>&student_id=<?php echo $st['id']; ?>" class="inline-flex items-center bg-blue-50 text-blue-700 px-3 py-1.5 rounded text-sm font-medium hover:bg-blue-100 transition-colors">
                                                    <i class="fa-solid fa-file-invoice mr-2"></i> View Report Card
                                                </a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <div class="p-6">
                            <div class="bg-yellow-50 border-l-4 border-yellow-500 text-yellow-700 p-4 rounded shadow-sm">
                                No active students found in this class.
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        <?php endif; ?>

        <!-- Printable Report Card View -->
        <?php if ($student_id && $report_data): ?>
            <div class="print-area bg-white rounded-2xl shadow-xl overflow-hidden border border-gray-100 p-10 max-w-4xl mx-auto relative print:shadow-none print:border-none print:p-0">
                
                <!-- Watermark -->
                <div class="absolute inset-0 flex items-center justify-center opacity-[0.03] pointer-events-none z-0 print-hide">
                    <i class="fa-solid fa-graduation-cap text-[300px]"></i>
                </div>

                <div class="relative z-10">
                    <!-- Header -->
                    <div class="flex justify-between items-start border-b border-gray-200 pb-8 mb-8">
                        <div class="flex items-center gap-4">
                            <div class="w-16 h-16 bg-indigo-600 rounded-2xl flex items-center justify-center text-white text-3xl shadow-lg shadow-indigo-200 print:bg-gray-800 print:shadow-none">
                                <i class="fa-solid fa-graduation-cap"></i>
                            </div>
                            <div>
                                <h1 class="text-2xl font-extrabold text-gray-900 tracking-tight"><?php echo htmlspecialchars($school_name); ?></h1>
                                <p class="text-sm text-gray-500 mt-1"><i class="fa-solid fa-clipboard-user mr-1"></i> Student Report Card</p>
                            </div>
                        </div>
                        <div class="text-right">
                            <h2 class="text-3xl font-black text-gray-200 uppercase tracking-widest print:text-gray-400">Report Card</h2>
                            <p class="text-sm font-bold text-indigo-600 mt-2"><?php echo htmlspecialchars($report_data['exam']['exam_name']); ?></p>
                            <p class="text-xs text-gray-500 font-medium mt-1">Date: <?php echo date('d M, Y'); ?></p>
                        </div>
                    </div>
                    
                    <!-- Student Details -->
                    <div class="bg-gray-50 rounded-xl p-6 mb-8 border border-gray-100">
                        <h3 class="text-[11px] font-bold text-gray-400 uppercase tracking-wider mb-4">Student Details</h3>
                        <div class="grid grid-cols-3 gap-x-8 gap-y-4">
                            <div>
                                <p class="text-xs text-gray-500 mb-1">Student Name</p>
                                <p class="text-base font-bold text-gray-900"><?php echo htmlspecialchars($report_data['student']['first_name'] . ' ' . $report_data['student']['last_name']); ?></p>
                            </div>
                            <div>
                                <p class="text-xs text-gray-500 mb-1">Class & Section</p>
                                <p class="text-base font-bold text-gray-900"><?php echo htmlspecialchars($report_data['student']['class_name']); ?></p>
                            </div>
                            <div>
                                <p class="text-xs text-gray-500 mb-1">Roll No</p>
                                <p class="text-base font-bold text-gray-900 font-mono"><?php echo htmlspecialchars($report_data['student']['roll_no'] ?: '-'); ?></p>
                            </div>
                        </div>
                    </div>

                    <!-- Marks Table -->
                    <div class="mb-8 border border-gray-200 rounded-xl overflow-hidden bg-white">
                        <table class="w-full text-center">
                            <thead class="bg-gray-50 border-b border-gray-200">
                                <tr>
                                    <th class="p-4 text-left uppercase text-xs font-bold text-gray-500 tracking-wider">Subject</th>
                                    <th class="p-4 uppercase text-xs font-bold text-gray-500 tracking-wider w-32">Max Marks</th>
                                    <th class="p-4 uppercase text-xs font-bold text-gray-500 tracking-wider w-32">Passing Marks</th>
                                    <th class="p-4 uppercase text-xs font-bold text-gray-500 tracking-wider w-32">Marks Obtained</th>
                                    <th class="p-4 uppercase text-xs font-bold text-gray-500 tracking-wider w-32">Remarks</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100">
                                <?php if (count($report_data['marks']) > 0): ?>
                                    <?php foreach ($report_data['marks'] as $m): ?>
                                        <tr>
                                            <td class="p-4 text-left font-bold text-gray-900"><?php echo htmlspecialchars($m['subject_name']); ?></td>
                                            <td class="p-4 text-gray-600 font-medium"><?php echo htmlspecialchars($m['max_marks']); ?></td>
                                            <td class="p-4 text-gray-600 font-medium"><?php echo htmlspecialchars($m['passing_marks']); ?></td>
                                            <?php 
                                                $obt = $m['marks_obtained'] !== null ? floatval($m['marks_obtained']) : 'N/A';
                                            ?>
                                            <td class="p-4 font-black text-gray-900 text-lg"><?php echo htmlspecialchars($obt); ?></td>
                                            <td class="p-4 font-bold">
                                                <?php if ($obt !== 'N/A'): ?>
                                                    <?php echo ($obt >= $m['passing_marks']) ? '<span class="text-emerald-600 bg-emerald-50 px-2 py-1 rounded text-xs print:bg-transparent print:p-0">PASS</span>' : '<span class="text-rose-600 bg-rose-50 px-2 py-1 rounded text-xs print:bg-transparent print:p-0">FAIL</span>'; ?>
                                                <?php else: ?>
                                                    <span class="text-gray-400">-</span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                    
                                    <!-- Totals Row -->
                                    <tr class="bg-gray-50 border-t border-gray-200">
                                        <td class="p-4 text-right font-bold uppercase tracking-wider text-gray-500 text-xs">Grand Total</td>
                                        <td class="p-4 font-black text-gray-900 text-lg"><?php echo $report_data['total_max']; ?></td>
                                        <td class="p-4 text-gray-400">-</td>
                                        <td class="p-4 font-black text-indigo-600 text-xl"><?php echo $report_data['total_obtained']; ?></td>
                                        <td class="p-4 text-gray-400">-</td>
                                    </tr>
                                <?php else: ?>
                                    <tr><td colspan="5" class="p-6 text-gray-500">No subjects configured for this exam.</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>

                    <!-- Result Summary & Signatures -->
                    <div class="grid grid-cols-3 gap-8 mt-12 mb-8 px-4">
                        <div class="text-center">
                            <div class="inline-block border border-gray-200 rounded-xl p-5 bg-white shadow-sm min-w-[160px]">
                                <p class="text-xs font-bold text-gray-400 uppercase tracking-wider mb-2">Percentage</p>
                                <p class="text-4xl font-black text-indigo-600"><?php echo $report_data['percentage']; ?>%</p>
                            </div>
                        </div>
                        <div class="text-center">
                            <div class="inline-block border border-gray-200 rounded-xl p-5 bg-white shadow-sm min-w-[160px]">
                                <p class="text-xs font-bold text-gray-400 uppercase tracking-wider mb-2">Final Result</p>
                                <?php if ($report_data['result'] === 'PASS'): ?>
                                    <p class="text-4xl font-black text-emerald-600">PASS</p>
                                <?php else: ?>
                                    <p class="text-4xl font-black text-rose-600">FAIL</p>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="text-center flex flex-col justify-end">
                            <div class="border-b-2 border-gray-300 w-48 mx-auto mb-3"></div>
                            <p class="font-bold text-gray-500 text-xs uppercase tracking-wider">Principal / Class Teacher</p>
                        </div>
                    </div>
                    
                    <div class="text-center mt-12 text-[10px] text-gray-400 uppercase tracking-widest border-t border-gray-100 pt-6">
                        Generated by ShalaHub Management System on <?php echo date('Y-m-d H:i:s'); ?>
                    </div>
                    
                </div>
            </div>
        <?php endif; ?>

    </div>
</main>

<style>
    @media print {
        body { background-color: white !important; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        main { overflow: visible !important; }
        nav, header, aside, .print\:hidden { display: none !important; }
        .print\:border-none { border: none !important; }
        .print\:p-0 { padding: 0 !important; }
        .print\:bg-white { background-color: white !important; }
        .print\:bg-transparent { background-color: transparent !important; }
        .print\:text-black { color: black !important; }
        @page { margin: 1cm; size: A4 portrait; }
    }
</style>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
