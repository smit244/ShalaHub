<?php
$page = 'exams';
$pageTitle = 'Configure Exam Subjects - Shalahub';
$topbarTitle = 'Exam Subjects';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';
require_once __DIR__ . '/../../Super admin/config/database.php';

$school_id = $_SESSION['school_id'] ?? 0;
$message = '';
$error = '';

$database = new Database();
$conn = $database->getConnection();

// Create exam_subjects table if it doesn't exist
if ($conn) {
    try {
        $conn->exec("CREATE TABLE IF NOT EXISTS `exam_subjects` (
            `id` int(11) NOT NULL AUTO_INCREMENT,
            `exam_id` int(11) NOT NULL,
            `class_id` int(11) NOT NULL,
            `subject_id` int(11) NOT NULL,
            `max_marks` int(11) NOT NULL DEFAULT 100,
            `passing_marks` int(11) NOT NULL DEFAULT 35,
            PRIMARY KEY (`id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");
    } catch (PDOException $e) {}
}

if ($conn && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_exam_subjects'])) {
    $exam_id = intval($_POST['exam_id']);
    $class_id = intval($_POST['class_id']);
    $subjects_data = $_POST['subjects'] ?? [];

    if ($exam_id && $class_id) {
        try {
            $stmt_ex = $conn->prepare("SELECT id, subject_id FROM exam_subjects WHERE exam_id = :eid AND class_id = :cid");
            $stmt_ex->execute([':eid' => $exam_id, ':cid' => $class_id]);
            $existing_subjects = [];
            while ($row = $stmt_ex->fetch(PDO::FETCH_ASSOC)) {
                $existing_subjects[$row['subject_id']] = $row['id'];
            }

            foreach ($subjects_data as $sub_id => $data) {
                if (isset($data['selected']) && $data['selected'] == '1') {
                    $max_m = intval($data['max_marks']);
                    $pass_m = intval($data['passing_marks']);
                    $s_id = intval($sub_id);

                    if (array_key_exists($s_id, $existing_subjects)) {
                        $rec_id = $existing_subjects[$s_id];
                        $stmt_up = $conn->prepare("UPDATE exam_subjects SET max_marks = :mm, passing_marks = :pm WHERE id = :id");
                        $stmt_up->execute([':mm' => $max_m, ':pm' => $pass_m, ':id' => $rec_id]);
                        unset($existing_subjects[$s_id]);
                    } else {
                        $stmt_in = $conn->prepare("INSERT INTO exam_subjects (exam_id, class_id, subject_id, max_marks, passing_marks) VALUES (:eid, :cid, :sid, :mm, :pm)");
                        $stmt_in->execute([
                            ':eid' => $exam_id,
                            ':cid' => $class_id,
                            ':sid' => $s_id,
                            ':mm' => $max_m,
                            ':pm' => $pass_m
                        ]);
                    }
                }
            }

            foreach ($existing_subjects as $s_id => $rec_id) {
                $stmt_del = $conn->prepare("DELETE FROM exam_subjects WHERE id = :id");
                $stmt_del->execute([':id' => $rec_id]);
            }

            $message = "Exam subjects configured successfully!";
        } catch (PDOException $e) {
            $error = "Database error: " . $e->getMessage();
        }
    } else {
        $error = "Please select Exam and Class.";
    }
}

// Fetch lists for dropdowns
$exams = [];
$classes = [];
$subjects_list = [];

if ($conn) {
    $stmt_exams = $conn->query("SELECT id, exam_name FROM exams WHERE school_id = $school_id ORDER BY id DESC");
    $exams = $stmt_exams->fetchAll(PDO::FETCH_ASSOC);

    $stmt_classes = $conn->query("SELECT id, class_name FROM classes WHERE school_id = $school_id ORDER BY class_name ASC");
    if ($stmt_classes) $classes = $stmt_classes->fetchAll(PDO::FETCH_ASSOC);

    $stmt_subs = $conn->query("SELECT id, subject_name, subject_code FROM subjects WHERE school_id = $school_id ORDER BY subject_name ASC");
    if ($stmt_subs) $subjects_list = $stmt_subs->fetchAll(PDO::FETCH_ASSOC);
}

$selected_exam = isset($_GET['exam_id']) ? intval($_GET['exam_id']) : 0;
$selected_class = isset($_GET['class_id']) ? intval($_GET['class_id']) : 0;

$configured_subjects = [];
if ($conn && $selected_exam && $selected_class) {
    $stmt_conf = $conn->prepare("SELECT subject_id, max_marks, passing_marks FROM exam_subjects WHERE exam_id = :eid AND class_id = :cid");
    $stmt_conf->execute([':eid' => $selected_exam, ':cid' => $selected_class]);
    while ($row = $stmt_conf->fetch(PDO::FETCH_ASSOC)) {
        $configured_subjects[$row['subject_id']] = $row;
    }
}
?>

<main class="flex-1 overflow-x-hidden overflow-y-auto bg-gray-50 p-6">
    <div class="max-w-6xl mx-auto">
        
        <div class="flex items-center justify-between mb-6">
            <div>
                <a href="exam-list.php" class="text-sm text-blue-600 hover:underline mb-2 inline-block"><i class="fa-solid fa-arrow-left mr-1"></i> Back to Exams</a>
                <h1 class="text-2xl font-bold text-gray-900">Configure Exam Subjects</h1>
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
                    <button type="submit" class="w-full bg-indigo-600 text-white px-6 py-2 rounded-lg font-medium hover:bg-indigo-700 transition-colors shadow-sm">
                        Load Subjects
                    </button>
                </div>
            </form>
        </div>

        <!-- Subjects Config Form -->
        <?php if ($selected_exam && $selected_class): ?>
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
                <div class="p-6 border-b border-gray-100 bg-gray-50 flex items-center">
                    <h3 class="font-bold text-gray-800"><i class="fa-solid fa-list-check text-blue-500 mr-2"></i> Assign Subjects & Marks</h3>
                </div>
                
                <div class="p-6">
                    <?php if (count($subjects_list) > 0): ?>
                        <form method="POST" action="">
                            <input type="hidden" name="exam_id" value="<?php echo $selected_exam; ?>">
                            <input type="hidden" name="class_id" value="<?php echo $selected_class; ?>">
                            
                            <div class="overflow-x-auto">
                                <table class="w-full text-left border-collapse">
                                    <thead>
                                        <tr class="bg-gray-50 border-b border-gray-100 text-xs uppercase tracking-wider text-gray-500 font-semibold">
                                            <th class="p-4 w-16 text-center">Select</th>
                                            <th class="p-4">Subject Name (Code)</th>
                                            <th class="p-4 w-48">Max Marks</th>
                                            <th class="p-4 w-48">Passing Marks</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-gray-100">
                                        <?php foreach ($subjects_list as $subject): ?>
                                            <?php 
                                                $sid = $subject['id'];
                                                $is_selected = isset($configured_subjects[$sid]);
                                                $max_m = $is_selected ? $configured_subjects[$sid]['max_marks'] : '';
                                                $pass_m = $is_selected ? $configured_subjects[$sid]['passing_marks'] : '';
                                            ?>
                                            <tr class="hover:bg-gray-50 transition-colors">
                                                <td class="p-4 text-center">
                                                    <input class="w-4 h-4 text-blue-600 border-gray-300 rounded focus:ring-blue-500 cursor-pointer" type="checkbox" name="subjects[<?php echo $sid; ?>][selected]" value="1" <?php echo $is_selected ? 'checked' : ''; ?> onchange="toggleInputs(this, <?php echo $sid; ?>)">
                                                </td>
                                                <td class="p-4 font-medium text-gray-800">
                                                    <?php echo htmlspecialchars($subject['subject_name']); ?> 
                                                    <span class="text-sm text-gray-500 font-normal ml-2">(<?php echo htmlspecialchars($subject['subject_code']); ?>)</span>
                                                </td>
                                                <td class="p-4">
                                                    <input type="number" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500 disabled:bg-gray-100 disabled:text-gray-400" id="max_marks_<?php echo $sid; ?>" name="subjects[<?php echo $sid; ?>][max_marks]" value="<?php echo $max_m; ?>" placeholder="100" <?php echo $is_selected ? 'required' : 'disabled'; ?>>
                                                </td>
                                                <td class="p-4">
                                                    <input type="number" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500 disabled:bg-gray-100 disabled:text-gray-400" id="pass_marks_<?php echo $sid; ?>" name="subjects[<?php echo $sid; ?>][passing_marks]" value="<?php echo $pass_m; ?>" placeholder="35" <?php echo $is_selected ? 'required' : 'disabled'; ?>>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                            
                            <div class="mt-6 flex justify-end">
                                <button type="submit" name="save_exam_subjects" class="bg-blue-600 text-white px-8 py-2.5 rounded-lg font-medium hover:bg-blue-700 transition-colors shadow-sm flex items-center">
                                    <i class="fa-solid fa-floppy-disk mr-2"></i> Save Configuration
                                </button>
                            </div>
                        </form>
                    <?php else: ?>
                        <div class="bg-yellow-50 border-l-4 border-yellow-500 text-yellow-700 p-4 rounded shadow-sm">
                            No subjects found in the database. Please add subjects first.
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>
        
    </div>
</main>

<script>
    function toggleInputs(checkbox, subjectId) {
        const maxMarksInput = document.getElementById('max_marks_' + subjectId);
        const passMarksInput = document.getElementById('pass_marks_' + subjectId);
        
        if (checkbox.checked) {
            maxMarksInput.disabled = false;
            maxMarksInput.required = true;
            passMarksInput.disabled = false;
            passMarksInput.required = true;
            if(!maxMarksInput.value) maxMarksInput.value = 100;
            if(!passMarksInput.value) passMarksInput.value = 35;
        } else {
            maxMarksInput.disabled = true;
            maxMarksInput.required = false;
            maxMarksInput.value = '';
            passMarksInput.disabled = true;
            passMarksInput.required = false;
            passMarksInput.value = '';
        }
    }
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
