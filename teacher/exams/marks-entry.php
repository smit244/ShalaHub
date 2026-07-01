<?php
$page = 'exams';
$pageTitle = 'Enter Marks - SchoolOS';
$topbarTitle = 'Marks Entry';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';
require_once __DIR__ . '/../../Super admin/config/database.php';

$school_id = $_SESSION['school_id'] ?? 0;
$teacher_id = $_SESSION['teacher_id'] ?? 0;

$message = '';
$error = '';

$database = new Database();
$conn = $database->getConnection();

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
        $error = "Please fill in all required fields and enter marks.";
    }
}

$exams = [];
$classes = [];
$subjects = [];

if ($conn) {
    // Ensure is_published column exists
    try {
        $col_check = $conn->query("SHOW COLUMNS FROM exams LIKE 'is_published'");
        if ($col_check->rowCount() === 0) {
            $conn->exec("ALTER TABLE exams ADD is_published TINYINT(1) DEFAULT 0");
        }
    } catch (PDOException $e) {}

    // Only show exams that are NOT published yet, or we can show all. Let's show all.
    $stmt_exams = $conn->prepare("SELECT id, exam_name, is_published FROM exams WHERE school_id = :sid ORDER BY id DESC");
    $stmt_exams->execute([':sid' => $school_id]);
    $exams = $stmt_exams->fetchAll(PDO::FETCH_ASSOC);

    $stmt_classes = $conn->prepare("SELECT id, class_name FROM classes WHERE school_id = :sid ORDER BY class_name ASC");
    $stmt_classes->execute([':sid' => $school_id]);
    $classes = $stmt_classes->fetchAll(PDO::FETCH_ASSOC);

    $stmt_subs = $conn->prepare("
        SELECT s.id, s.subject_name, c.class_name 
        FROM subjects s 
        LEFT JOIN classes c ON s.class_id = c.id 
        WHERE s.school_id = :sid 
        ORDER BY c.class_name ASC, s.subject_name ASC
    ");
    $stmt_subs->execute([':sid' => $school_id]);
    $subjects = $stmt_subs->fetchAll(PDO::FETCH_ASSOC);
}

$selected_exam = isset($_GET['exam_id']) ? intval($_GET['exam_id']) : 0;
$selected_class = isset($_GET['class_id']) ? intval($_GET['class_id']) : 0;
$selected_subject = isset($_GET['subject_id']) ? intval($_GET['subject_id']) : 0;

$students = [];
$existing_marks = [];
$exam_subject_config = null;

if ($conn && $selected_exam && $selected_class && $selected_subject) {
    try {
        // Fetch Max Marks for validation
        $es_stmt = $conn->prepare("SELECT max_marks FROM exam_subjects WHERE exam_id = :eid AND class_id = :cid AND subject_id = :subid");
        $es_stmt->execute([':eid' => $selected_exam, ':cid' => $selected_class, ':subid' => $selected_subject]);
        $exam_subject_config = $es_stmt->fetch(PDO::FETCH_ASSOC);

        // Fetch Students
        $stmt_stu = $conn->prepare("SELECT id, roll_no, first_name, last_name, section_id FROM students WHERE school_id = :sid AND class_id = :cid AND status = 'active' ORDER BY roll_no ASC");
        $stmt_stu->execute([':sid' => $school_id, ':cid' => $selected_class]);
        $students = $stmt_stu->fetchAll(PDO::FETCH_ASSOC);

        if (!empty($students)) {
            // Fetch existing marks
            $stmt_marks = $conn->prepare("SELECT student_id, marks_obtained FROM marks WHERE exam_id = :eid AND subject_id = :subid");
            $stmt_marks->execute([':eid' => $selected_exam, ':subid' => $selected_subject]);
            while ($row = $stmt_marks->fetch(PDO::FETCH_ASSOC)) {
                $existing_marks[$row['student_id']] = $row['marks_obtained'];
            }
        }
        
        // Fetch Sections to map section names
        $sec_stmt = $conn->prepare("SELECT id, section_name FROM sections WHERE class_id = :cid");
        $sec_stmt->execute([':cid' => $selected_class]);
        $sections = [];
        while ($s = $sec_stmt->fetch(PDO::FETCH_ASSOC)) {
            $sections[$s['id']] = $s['section_name'];
        }

    } catch (PDOException $e) {
        $error = "Failed to load students.";
    }
}

// Check if selected exam is already published
$is_published = false;
foreach ($exams as $e) {
    if ($e['id'] == $selected_exam && $e['is_published'] == 1) {
        $is_published = true;
        break;
    }
}
?>

<main class="flex-1 overflow-x-hidden overflow-y-auto p-6 lg:p-8 bg-gray-50/50">
    <div class="mb-6 fade-up">
        <a href="exam-list.php" class="inline-flex items-center text-sm font-medium text-gray-500 hover:text-indigo-600 mb-2 transition-colors">
            <i class="fa-solid fa-arrow-left mr-2"></i> Back to Exams
        </a>
        <h1 class="text-2xl font-bold text-gray-900">Enter Student Marks</h1>
        <p class="text-sm text-gray-500 mt-1">Select the exam details below to load the student roster and enter their scores.</p>
    </div>

    <?php if ($message): ?>
    <div class="mb-6 p-4 bg-emerald-50 border border-emerald-100 rounded-xl flex items-start gap-3 fade-up">
        <i class="fa-solid fa-circle-check text-emerald-500 mt-0.5"></i>
        <div>
            <h4 class="text-sm font-bold text-emerald-800">Success</h4>
            <p class="text-xs text-emerald-600 mt-1"><?php echo htmlspecialchars($message); ?></p>
        </div>
    </div>
    <?php endif; ?>

    <?php if ($error): ?>
    <div class="mb-6 p-4 bg-rose-50 border border-rose-100 rounded-xl flex items-start gap-3 fade-up">
        <i class="fa-solid fa-circle-exclamation text-rose-500 mt-0.5"></i>
        <div>
            <h4 class="text-sm font-bold text-rose-800">Error</h4>
            <p class="text-xs text-rose-600 mt-1"><?php echo htmlspecialchars($error); ?></p>
        </div>
    </div>
    <?php endif; ?>

    <!-- Filter Panel -->
    <div class="panel p-6 mb-8 border border-gray-100 shadow-sm rounded-2xl bg-white fade-up fade-up-1">
        <form method="GET" action="" class="grid grid-cols-1 md:grid-cols-4 gap-6 items-end">
            <div>
                <label class="block text-sm font-bold text-gray-700 mb-2">Select Exam</label>
                <select name="exam_id" class="w-full rounded-lg border border-gray-300 p-3 text-sm focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 outline-none" required>
                    <option value="">-- Choose --</option>
                    <?php foreach ($exams as $exam): ?>
                        <option value="<?php echo $exam['id']; ?>" <?php echo $selected_exam == $exam['id'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($exam['exam_name']); ?> <?php echo ($exam['is_published'] ? '(Published)' : ''); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="block text-sm font-bold text-gray-700 mb-2">Select Class</label>
                <select name="class_id" class="w-full rounded-lg border border-gray-300 p-3 text-sm focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 outline-none" required>
                    <option value="">-- Choose --</option>
                    <?php foreach ($classes as $cls): ?>
                        <option value="<?php echo $cls['id']; ?>" <?php echo $selected_class == $cls['id'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($cls['class_name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="block text-sm font-bold text-gray-700 mb-2">Select Subject</label>
                <select name="subject_id" class="w-full rounded-lg border border-gray-300 p-3 text-sm focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 outline-none" required>
                    <option value="">-- Choose --</option>
                    <?php foreach ($subjects as $sub): ?>
                        <option value="<?php echo $sub['id']; ?>" <?php echo $selected_subject == $sub['id'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($sub['subject_name'] . ' (' . $sub['class_name'] . ')'); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <button type="submit" class="w-full py-3 bg-indigo-600 text-white text-sm font-bold rounded-lg shadow-sm hover:bg-indigo-700 transition-colors flex items-center justify-center">
                    <i class="fa-solid fa-magnifying-glass mr-2"></i> Load Roster
                </button>
            </div>
        </form>
    </div>

    <!-- Marks Entry Table -->
    <?php if ($selected_exam && $selected_class && $selected_subject): ?>
        <?php if (!$exam_subject_config): ?>
            <div class="panel p-8 text-center rounded-2xl shadow-sm border border-gray-100 bg-white">
                <div class="w-16 h-16 rounded-full bg-amber-50 text-amber-500 flex items-center justify-center mx-auto mb-4">
                    <i class="fa-solid fa-triangle-exclamation text-2xl"></i>
                </div>
                <h3 class="text-lg font-bold text-gray-900 mb-1">Subject Not Configured</h3>
                <p class="text-sm text-gray-500">The selected subject is not configured for this exam timetable. Please contact the school admin.</p>
            </div>
        <?php else: ?>
            <form method="POST" action="" class="panel p-0 rounded-2xl shadow-sm border border-gray-100 bg-white overflow-hidden fade-up fade-up-2">
            <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                <input type="hidden" name="exam_id" value="<?php echo $selected_exam; ?>">
                <input type="hidden" name="class_id" value="<?php echo $selected_class; ?>">
                <input type="hidden" name="subject_id" value="<?php echo $selected_subject; ?>">

                <div class="p-6 border-b border-gray-100 bg-gray-50/50 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                    <div>
                        <h3 class="font-bold text-gray-900"><i class="fa-solid fa-users text-indigo-500 mr-2"></i> Class Roster</h3>
                        <p class="text-xs text-gray-500 mt-1">Maximum Marks: <span class="font-bold text-gray-800"><?php echo $exam_subject_config['max_marks']; ?></span></p>
                    </div>
                    <?php if ($is_published): ?>
                        <span class="inline-flex items-center px-3 py-1.5 rounded-lg text-xs font-bold bg-amber-100 text-amber-800 border border-amber-200">
                            <i class="fa-solid fa-lock mr-2"></i> Exam Published (Read Only)
                        </span>
                    <?php else: ?>
                        <button type="submit" name="save_marks" class="py-2.5 px-6 bg-indigo-600 text-white text-sm font-bold rounded-lg shadow-sm hover:bg-indigo-700 transition-colors flex items-center justify-center">
                            <i class="fa-solid fa-floppy-disk mr-2"></i> Save All Marks
                        </button>
                    <?php endif; ?>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left">
                        <thead>
                            <tr class="bg-white border-b border-gray-100 text-[11px] uppercase tracking-wider text-gray-400 font-bold">
                                <th class="px-6 py-4 w-24">Roll No</th>
                                <th class="px-6 py-4">Student Name</th>
                                <th class="px-6 py-4 w-32">Section</th>
                                <th class="px-6 py-4 w-48 text-right">Marks Obtained</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-50">
                            <?php if (empty($students)): ?>
                                <tr>
                                    <td colspan="4" class="p-8 text-center text-gray-500 text-sm">No students found in this class.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($students as $student): ?>
                                    <?php 
                                        $sid = $student['id'];
                                        $mark = isset($existing_marks[$sid]) ? $existing_marks[$sid] : '';
                                    ?>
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
                                        <td class="px-6 py-4 text-right">
                                            <div class="flex items-center justify-end gap-2">
                                                <input type="number" step="0.01" min="0" max="<?php echo $exam_subject_config['max_marks']; ?>" 
                                                    name="marks[<?php echo $sid; ?>]" 
                                                    value="<?php echo htmlspecialchars($mark); ?>" 
                                                    class="w-24 text-center px-3 py-2 border border-gray-300 rounded-lg text-sm font-bold focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 disabled:bg-gray-100 disabled:text-gray-500"
                                                    <?php echo $is_published ? 'disabled' : ''; ?>>
                                                <span class="text-sm font-medium text-gray-400">/ <?php echo $exam_subject_config['max_marks']; ?></span>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </form>
        <?php endif; ?>
    <?php endif; ?>

</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
