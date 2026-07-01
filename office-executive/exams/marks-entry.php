<?php
$page = 'exams';
$pageTitle = 'Marks Entry - Schoolos';
$topbarTitle = 'Enter Marks';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';
require_once __DIR__ . '/../../Super admin/config/database.php';

$school_id = $_SESSION['school_id'] ?? 0;
$message = '';
$error = '';

$database = new Database();
$conn = $database->getConnection();

// Ensure marks table exists
if ($conn) {
    try {
        $conn->exec("CREATE TABLE IF NOT EXISTS `marks` (
            `id` int(11) NOT NULL AUTO_INCREMENT,
            `exam_id` int(11) NOT NULL,
            `student_id` int(11) NOT NULL,
            `subject_id` int(11) NOT NULL,
            `marks_obtained` decimal(5,2) DEFAULT NULL,
            PRIMARY KEY (`id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");
    } catch (PDOException $e) {}
}

if ($conn && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_marks'])) {
    $exam_id = intval($_POST['exam_id']);
    $class_id = intval($_POST['class_id']);
    $subject_id = intval($_POST['subject_id']);
    $marks_data = $_POST['marks'] ?? [];

    if ($exam_id && $class_id && $subject_id && !empty($marks_data)) {
        try {
            $conn->beginTransaction();
            
            $stmt_check = $conn->prepare("SELECT id FROM marks WHERE exam_id = :eid AND student_id = :stuid AND subject_id = :subid");
            $stmt_up = $conn->prepare("UPDATE marks SET marks_obtained = :mark WHERE id = :id");
            $stmt_in = $conn->prepare("INSERT INTO marks (exam_id, student_id, subject_id, marks_obtained) VALUES (:eid, :stuid, :subid, :mark)");
            $stmt_del = $conn->prepare("DELETE FROM marks WHERE id = :id");
            
            foreach ($marks_data as $student_id => $mark_obtained) {
                $student_id = intval($student_id);
                $stmt_check->execute([':eid' => $exam_id, ':stuid' => $student_id, ':subid' => $subject_id]);
                $row = $stmt_check->fetch(PDO::FETCH_ASSOC);

                if ($mark_obtained !== '') {
                    $mark_val = floatval($mark_obtained);
                    if ($row) {
                        $stmt_up->execute([':mark' => $mark_val, ':id' => $row['id']]);
                    } else {
                        $stmt_in->execute([
                            ':eid' => $exam_id,
                            ':stuid' => $student_id,
                            ':subid' => $subject_id,
                            ':mark' => $mark_val
                        ]);
                    }
                } else {
                    if ($row) {
                        $stmt_del->execute([':id' => $row['id']]);
                    }
                }
            }
            $conn->commit();
            $message = "Marks saved successfully!";
        } catch (PDOException $e) {
            $conn->rollBack();
            $error = "Database error while saving marks: " . $e->getMessage();
        }
    } else {
        $error = "Please select exam, class, subject and enter marks.";
    }
}

$exams = [];
$classes = [];
$subjects = [];

if ($conn) {
    $stmt_exams = $conn->query("SELECT id, exam_name FROM exams WHERE school_id = $school_id ORDER BY id DESC");
    $exams = $stmt_exams->fetchAll(PDO::FETCH_ASSOC);

    $stmt_classes = $conn->query("SELECT id, class_name FROM classes WHERE school_id = $school_id ORDER BY class_name ASC");
    if ($stmt_classes) $classes = $stmt_classes->fetchAll(PDO::FETCH_ASSOC);

    $stmt_subs = $conn->query("
        SELECT s.id, s.subject_name, c.class_name 
        FROM subjects s 
        LEFT JOIN classes c ON s.class_id = c.id 
        WHERE s.school_id = $school_id 
        ORDER BY c.class_name ASC, s.subject_name ASC
    ");
    if ($stmt_subs) $subjects = $stmt_subs->fetchAll(PDO::FETCH_ASSOC);
}

$selected_exam = isset($_GET['exam_id']) ? intval($_GET['exam_id']) : 0;
$selected_class = isset($_GET['class_id']) ? intval($_GET['class_id']) : 0;
$selected_subject = isset($_GET['subject_id']) ? intval($_GET['subject_id']) : 0;

$students = [];
$existing_marks = [];

if ($conn && $selected_exam && $selected_class && $selected_subject) {
    try {
        $stmt_stu = $conn->prepare("SELECT id, roll_no, first_name, last_name FROM students WHERE school_id = :sid AND class_id = :cid AND status = 'active' ORDER BY roll_no ASC, first_name ASC");
        $stmt_stu->execute([':sid' => $school_id, ':cid' => $selected_class]);
        $students = $stmt_stu->fetchAll(PDO::FETCH_ASSOC);

        if (!empty($students)) {
            $stmt_marks = $conn->prepare("SELECT student_id, marks_obtained FROM marks WHERE exam_id = :eid AND subject_id = :subid");
            $stmt_marks->execute([':eid' => $selected_exam, ':subid' => $selected_subject]);
            while ($row = $stmt_marks->fetch(PDO::FETCH_ASSOC)) {
                $existing_marks[$row['student_id']] = $row['marks_obtained'];
            }
        }
    } catch (PDOException $e) {
        $error = "Failed to load students or marks.";
    }
}
?>

<main class="flex-1 overflow-x-hidden overflow-y-auto bg-gray-50 p-6">
    <div class="max-w-6xl mx-auto">
        
        <div class="flex items-center justify-between mb-6">
            <div>
                <a href="exam-list.php" class="text-sm text-blue-600 hover:underline mb-2 inline-block"><i class="fa-solid fa-arrow-left mr-1"></i> Back to Exams</a>
                <h1 class="text-2xl font-bold text-gray-900">Marks Entry</h1>
            </div>
        </div>

        <?php if ($message): ?>
            <div class="bg-green-50 border-l-4 border-green-500 text-green-700 p-4 mb-6 rounded shadow-sm flex items-center">
                <i class="fa-solid fa-circle-check mr-2"></i> <?php echo $message; ?>
            </div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="bg-red-50 border-l-4 border-red-500 text-red-700 p-4 mb-6 rounded shadow-sm">
                <?php echo $error; ?>
            </div>
        <?php endif; ?>

        <!-- Filter Form -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 mb-6">
            <form method="GET" action="" class="grid grid-cols-1 md:grid-cols-4 gap-6 items-end">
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
                    <label class="block text-sm font-medium text-gray-700 mb-1">Select Subject</label>
                    <select name="subject_id" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500" required>
                        <option value="">-- Select Subject --</option>
                        <?php foreach ($subjects as $sub): ?>
                            <option value="<?php echo $sub['id']; ?>" <?php echo $selected_subject == $sub['id'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($sub['subject_name'] . ' (' . $sub['class_name'] . ')'); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <button type="submit" class="w-full bg-indigo-600 text-white px-6 py-2 rounded-lg font-medium hover:bg-indigo-700 transition-colors shadow-sm">
                        Search Students
                    </button>
                </div>
            </form>
        </div>

        <!-- Marks Entry Form -->
        <?php if ($selected_exam && $selected_class && $selected_subject): ?>
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
                <div class="p-6 border-b border-gray-100 bg-gray-50 flex items-center justify-between">
                    <h3 class="font-bold text-gray-800"><i class="fa-solid fa-marker text-blue-500 mr-2"></i> Enter Student Marks</h3>
                </div>
                
                <div class="p-0">
                    <?php if (count($students) > 0): ?>
                        <form method="POST" action="" class="p-6">
            <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                            <input type="hidden" name="exam_id" value="<?php echo $selected_exam; ?>">
                            <input type="hidden" name="class_id" value="<?php echo $selected_class; ?>">
                            <input type="hidden" name="subject_id" value="<?php echo $selected_subject; ?>">
                            
                            <div class="overflow-x-auto">
                                <table class="w-full text-left border-collapse">
                                    <thead>
                                        <tr class="bg-gray-50 border-b border-gray-100 text-xs uppercase tracking-wider text-gray-500 font-semibold">
                                            <th class="p-4 w-24">Roll No</th>
                                            <th class="p-4">Student Name</th>
                                            <th class="p-4 w-64 text-right">Marks Obtained</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-gray-100">
                                        <?php foreach ($students as $student): ?>
                                            <?php 
                                                $sid = $student['id'];
                                                $mark = isset($existing_marks[$sid]) ? $existing_marks[$sid] : '';
                                            ?>
                                            <tr class="hover:bg-gray-50 transition-colors">
                                                <td class="p-4 font-medium text-gray-600">
                                                    <?php echo htmlspecialchars($student['roll_no'] ?: '-'); ?>
                                                </td>
                                                <td class="p-4 font-medium text-gray-900">
                                                    <?php echo htmlspecialchars($student['first_name'] . ' ' . $student['last_name']); ?>
                                                </td>
                                                <td class="p-4 text-right">
                                                    <input type="number" step="0.01" class="w-full max-w-[150px] px-3 py-2 text-right border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500" name="marks[<?php echo $sid; ?>]" value="<?php echo htmlspecialchars($mark); ?>" placeholder="Enter score">
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                            
                            <div class="mt-6 flex justify-end">
                                <button type="submit" name="save_marks" class="bg-blue-600 text-white px-8 py-2.5 rounded-lg font-medium hover:bg-blue-700 transition-colors shadow-sm flex items-center">
                                    <i class="fa-solid fa-floppy-disk mr-2"></i> Save Marks
                                </button>
                            </div>
                        </form>
                    <?php else: ?>
                        <div class="p-6">
                            <div class="bg-yellow-50 border-l-4 border-yellow-500 text-yellow-700 p-4 rounded shadow-sm">
                                No active students found in this class.
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>
        
    </div>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
