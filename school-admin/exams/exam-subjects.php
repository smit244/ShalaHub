<?php
$page = 'exams';
$pageTitle = 'Configure Exam Timetable & Subjects - Schoolos';
$topbarTitle = 'Exam Timetable';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';
require_once __DIR__ . '/../../Super admin/config/database.php';
require_once '../helpers/send_exam_timetable.php';

$school_id = $_SESSION['school_id'] ?? 0;
$message = '';
$error = '';

$database = new Database();
$conn = $database->getConnection();

if ($conn) {
    // Ensure table and new timetable columns exist
    try {
        $conn->exec("CREATE TABLE IF NOT EXISTS `exam_subjects` (
            `id` int(11) NOT NULL AUTO_INCREMENT,
            `exam_id` int(11) NOT NULL,
            `class_id` int(11) NOT NULL,
            `subject_id` int(11) NOT NULL,
            `max_marks` int(11) NOT NULL DEFAULT 100,
            `passing_marks` int(11) NOT NULL DEFAULT 35,
            `exam_date` date DEFAULT NULL,
            `start_time` time DEFAULT NULL,
            `end_time` time DEFAULT NULL,
            PRIMARY KEY (`id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");
        
        try { $conn->exec("ALTER TABLE exam_subjects ADD COLUMN exam_date DATE DEFAULT NULL"); } catch(Exception $e) {}
        try { $conn->exec("ALTER TABLE exam_subjects ADD COLUMN start_time TIME DEFAULT NULL"); } catch(Exception $e) {}
        try { $conn->exec("ALTER TABLE exam_subjects ADD COLUMN end_time TIME DEFAULT NULL"); } catch(Exception $e) {}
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
                    $e_date = !empty($data['exam_date']) ? $data['exam_date'] : null;
                    $s_time = !empty($data['start_time']) ? $data['start_time'] : null;
                    $e_time = !empty($data['end_time']) ? $data['end_time'] : null;
                    $s_id = intval($sub_id);

                    if (array_key_exists($s_id, $existing_subjects)) {
                        $rec_id = $existing_subjects[$s_id];
                        $stmt_up = $conn->prepare("UPDATE exam_subjects SET max_marks = :mm, passing_marks = :pm, exam_date = :ed, start_time = :st, end_time = :et WHERE id = :id");
                        $stmt_up->execute([':mm' => $max_m, ':pm' => $pass_m, ':ed' => $e_date, ':st' => $s_time, ':et' => $e_time, ':id' => $rec_id]);
                        unset($existing_subjects[$s_id]);
                    } else {
                        $stmt_in = $conn->prepare("INSERT INTO exam_subjects (exam_id, class_id, subject_id, max_marks, passing_marks, exam_date, start_time, end_time) VALUES (:eid, :cid, :sid, :mm, :pm, :ed, :st, :et)");
                        $stmt_in->execute([
                            ':eid' => $exam_id, ':cid' => $class_id, ':sid' => $s_id, 
                            ':mm' => $max_m, ':pm' => $pass_m,
                            ':ed' => $e_date, ':st' => $s_time, ':et' => $e_time
                        ]);
                    }
                }
            }

            foreach ($existing_subjects as $s_id => $rec_id) {
                $stmt_del = $conn->prepare("DELETE FROM exam_subjects WHERE id = :id");
                $stmt_del->execute([':id' => $rec_id]);
            }

            sendExamTimetableMail($conn, $class_id, $exam_id);

            $message = "Timetable & Subjects configured successfully!";
        } catch (PDOException $e) {
            $error = "Database error: " . $e->getMessage();
        }
    } else {
        $error = "Please select Exam and Class.";
    }
}

$exams = [];
$classes = [];
$subjects_list = [];

$selected_exam = isset($_GET['exam_id']) ? intval($_GET['exam_id']) : 0;
$selected_class = isset($_GET['class_id']) ? intval($_GET['class_id']) : 0;

if ($conn) {
    $stmt_exams = $conn->query("SELECT id, exam_name FROM exams WHERE school_id = $school_id ORDER BY id DESC");
    if($stmt_exams) $exams = $stmt_exams->fetchAll(PDO::FETCH_ASSOC);

    $stmt_classes = $conn->query("SELECT id, class_name FROM classes WHERE school_id = $school_id ORDER BY class_name ASC");
    if ($stmt_classes) $classes = $stmt_classes->fetchAll(PDO::FETCH_ASSOC);

    if ($selected_class) {
        $stmt_subs = $conn->prepare("SELECT id, subject_name, subject_code FROM subjects WHERE school_id = :sid AND class_id = :cid ORDER BY subject_name ASC");
        $stmt_subs->execute([':sid' => $school_id, ':cid' => $selected_class]);
        $subjects_list = $stmt_subs->fetchAll(PDO::FETCH_ASSOC);
    }
}

$configured_subjects = [];
if ($conn && $selected_exam && $selected_class) {
    $stmt_conf = $conn->prepare("SELECT subject_id, max_marks, passing_marks, exam_date, start_time, end_time FROM exam_subjects WHERE exam_id = :eid AND class_id = :cid");
    $stmt_conf->execute([':eid' => $selected_exam, ':cid' => $selected_class]);
    while ($row = $stmt_conf->fetch(PDO::FETCH_ASSOC)) {
        $configured_subjects[$row['subject_id']] = $row;
    }
}
?>

<main class="flex-1 overflow-x-hidden overflow-y-auto p-6 lg:p-8">
    <div class="max-w-7xl mx-auto fade-up">
        
        <div class="flex items-center justify-between mb-7">
            <div>
                <a href="exam-list.php" class="text-xs font-semibold text-indigo-500 hover:text-indigo-700 transition-colors uppercase tracking-wider mb-2 inline-flex items-center"><i class="fa-solid fa-arrow-left mr-1"></i> Back to Exams</a>
                <h1 class="text-2xl font-bold text-gray-900">Exam Timetable Setup</h1>
            </div>
        </div>

        <?php if ($message): ?>
            <div class="bg-emerald-50 border border-emerald-100 text-emerald-700 p-4 mb-6 rounded-xl shadow-sm flex items-center">
                <i class="fa-solid fa-circle-check text-emerald-500 mr-3 text-lg"></i> <span class="font-medium text-sm"><?php echo $message; ?></span>
            </div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="bg-rose-50 border border-rose-100 text-rose-700 p-4 mb-6 rounded-xl shadow-sm flex items-center">
                <i class="fa-solid fa-circle-exclamation text-rose-500 mr-3 text-lg"></i> <span class="font-medium text-sm"><?php echo $error; ?></span>
            </div>
        <?php endif; ?>

        <!-- Filter Form -->
        <div class="panel p-6 mb-7 border border-gray-100 shadow-sm rounded-2xl">
            <form method="GET" action="" class="grid grid-cols-1 md:grid-cols-3 gap-6 items-end">
                <div>
                    <label class="block text-[11px] font-bold text-gray-400 uppercase tracking-wider mb-1.5">Select Exam</label>
                    <select name="exam_id" class="w-full px-4 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-sm focus:ring-indigo-500 focus:border-indigo-500 transition-colors" required>
                        <option value="">-- Select Exam --</option>
                        <?php foreach ($exams as $exam): ?>
                            <option value="<?php echo $exam['id']; ?>" <?php echo $selected_exam == $exam['id'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($exam['exam_name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block text-[11px] font-bold text-gray-400 uppercase tracking-wider mb-1.5">Select Class</label>
                    <select name="class_id" class="w-full px-4 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-sm focus:ring-indigo-500 focus:border-indigo-500 transition-colors" required>
                        <option value="">-- Select Class --</option>
                        <?php foreach ($classes as $cls): ?>
                            <option value="<?php echo $cls['id']; ?>" <?php echo $selected_class == $cls['id'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($cls['class_name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <button type="submit" class="w-full bg-indigo-600 text-white px-6 py-2.5 rounded-xl text-sm font-semibold hover:bg-indigo-700 transition-colors shadow-sm shadow-indigo-600/20">
                        Load Timetable
                    </button>
                </div>
            </form>
        </div>

        <!-- Subjects Config Form -->
        <?php if ($selected_exam && $selected_class): ?>
            <div class="panel border border-gray-100 shadow-sm rounded-2xl overflow-hidden">
                <div class="px-6 py-5 border-b border-gray-100 bg-white flex items-center">
                    <div class="w-8 h-8 rounded-lg bg-indigo-50 flex items-center justify-center text-indigo-600 mr-3">
                        <i class="fa-solid fa-calendar-check text-sm"></i>
                    </div>
                    <h3 class="font-bold text-gray-900">Assign Subjects & Schedule</h3>
                </div>
                
                <div class="p-0">
                    <?php if (count($subjects_list) > 0): ?>
                        <form method="POST" action="">
            <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                            <input type="hidden" name="exam_id" value="<?php echo $selected_exam; ?>">
                            <input type="hidden" name="class_id" value="<?php echo $selected_class; ?>">
                            
                            <div class="overflow-x-auto">
                                <table class="w-full text-left">
                                    <thead>
                                        <tr class="bg-gray-50/50 border-b border-gray-100 text-[11px] uppercase tracking-wider text-gray-400 font-bold">
                                            <th class="px-6 py-4 w-16 text-center">Inc</th>
                                            <th class="px-6 py-4">Subject</th>
                                            <th class="px-6 py-4 w-40">Exam Date</th>
                                            <th class="px-6 py-4 w-32">Start Time</th>
                                            <th class="px-6 py-4 w-32">End Time</th>
                                            <th class="px-6 py-4 w-32 text-center">Max Marks</th>
                                            <th class="px-6 py-4 w-32 text-center">Pass Marks</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-gray-50">
                                        <?php foreach ($subjects_list as $subject): ?>
                                            <?php 
                                                $sid = $subject['id'];
                                                $is_selected = isset($configured_subjects[$sid]);
                                                $max_m = $is_selected ? $configured_subjects[$sid]['max_marks'] : '';
                                                $pass_m = $is_selected ? $configured_subjects[$sid]['passing_marks'] : '';
                                                $e_date = $is_selected ? $configured_subjects[$sid]['exam_date'] : '';
                                                $s_time = $is_selected ? $configured_subjects[$sid]['start_time'] : '';
                                                $e_time = $is_selected ? $configured_subjects[$sid]['end_time'] : '';
                                            ?>
                                            <tr class="hover:bg-gray-50/50 transition-colors group">
                                                <td class="px-6 py-4 text-center">
                                                    <input class="w-4 h-4 text-indigo-600 border-gray-300 rounded focus:ring-indigo-500 cursor-pointer" type="checkbox" name="subjects[<?php echo $sid; ?>][selected]" value="1" <?php echo $is_selected ? 'checked' : ''; ?> onchange="toggleInputs(this, <?php echo $sid; ?>)">
                                                </td>
                                                <td class="px-6 py-4">
                                                    <p class="font-semibold text-sm text-gray-800"><?php echo htmlspecialchars($subject['subject_name']); ?></p>
                                                    <p class="text-[10px] text-gray-400 font-medium uppercase tracking-wider mt-0.5"><?php echo htmlspecialchars($subject['subject_code']); ?></p>
                                                </td>
                                                <td class="px-6 py-4">
                                                    <input type="date" class="w-full px-3 py-1.5 text-sm bg-white border border-gray-200 rounded-lg focus:ring-indigo-500 focus:border-indigo-500 disabled:bg-gray-50 disabled:text-gray-400 transition-all" id="exam_date_<?php echo $sid; ?>" name="subjects[<?php echo $sid; ?>][exam_date]" value="<?php echo $e_date; ?>" <?php echo $is_selected ? '' : 'disabled'; ?>>
                                                </td>
                                                <td class="px-6 py-4">
                                                    <input type="time" class="w-full px-3 py-1.5 text-sm bg-white border border-gray-200 rounded-lg focus:ring-indigo-500 focus:border-indigo-500 disabled:bg-gray-50 disabled:text-gray-400 transition-all" id="start_time_<?php echo $sid; ?>" name="subjects[<?php echo $sid; ?>][start_time]" value="<?php echo $s_time; ?>" <?php echo $is_selected ? '' : 'disabled'; ?>>
                                                </td>
                                                <td class="px-6 py-4">
                                                    <input type="time" class="w-full px-3 py-1.5 text-sm bg-white border border-gray-200 rounded-lg focus:ring-indigo-500 focus:border-indigo-500 disabled:bg-gray-50 disabled:text-gray-400 transition-all" id="end_time_<?php echo $sid; ?>" name="subjects[<?php echo $sid; ?>][end_time]" value="<?php echo $e_time; ?>" <?php echo $is_selected ? '' : 'disabled'; ?>>
                                                </td>
                                                <td class="px-6 py-4">
                                                    <input type="number" class="w-full px-3 py-1.5 text-sm text-center bg-white border border-gray-200 rounded-lg focus:ring-indigo-500 focus:border-indigo-500 disabled:bg-gray-50 disabled:text-gray-400 transition-all" id="max_marks_<?php echo $sid; ?>" name="subjects[<?php echo $sid; ?>][max_marks]" value="<?php echo $max_m; ?>" placeholder="100" <?php echo $is_selected ? 'required' : 'disabled'; ?>>
                                                </td>
                                                <td class="px-6 py-4">
                                                    <input type="number" class="w-full px-3 py-1.5 text-sm text-center bg-white border border-gray-200 rounded-lg focus:ring-indigo-500 focus:border-indigo-500 disabled:bg-gray-50 disabled:text-gray-400 transition-all" id="pass_marks_<?php echo $sid; ?>" name="subjects[<?php echo $sid; ?>][passing_marks]" value="<?php echo $pass_m; ?>" placeholder="35" <?php echo $is_selected ? 'required' : 'disabled'; ?>>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                            
                            <div class="p-6 bg-gray-50/50 border-t border-gray-100 flex justify-end">
                                <button type="submit" name="save_exam_subjects" class="bg-indigo-600 text-white px-8 py-2.5 rounded-xl text-sm font-semibold hover:bg-indigo-700 transition-colors shadow-sm shadow-indigo-600/20 flex items-center">
                                    <i class="fa-solid fa-floppy-disk mr-2"></i> Save Timetable
                                </button>
                            </div>
                        </form>
                    <?php else: ?>
                        <div class="p-8 text-center">
                            <div class="w-12 h-12 rounded-full bg-amber-50 flex items-center justify-center mx-auto mb-3">
                                <i class="fa-solid fa-triangle-exclamation text-amber-500 text-lg"></i>
                            </div>
                            <p class="text-sm font-medium text-gray-800">No subjects found in the database.</p>
                            <p class="text-[11px] text-gray-500 mt-1">Please add subjects in the Academics section first.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        <?php else: ?>
            <div class="panel border border-gray-100 shadow-sm rounded-2xl p-12 text-center flex flex-col items-center justify-center">
                <div class="w-16 h-16 rounded-full bg-indigo-50 flex items-center justify-center mb-4">
                    <i class="fa-solid fa-list-check text-2xl text-indigo-400"></i>
                </div>
                <h3 class="text-lg font-bold text-gray-800 mb-1">Select a Class to View Timetable</h3>
                <p class="text-sm text-gray-400 max-w-sm mx-auto">Please select an Exam and a Class from the filters above and click "Load Timetable" to assign subjects and set dates.</p>
            </div>
        <?php endif; ?>
        
    </div>
</main>

<script>
    function toggleInputs(checkbox, subjectId) {
        const fields = ['max_marks', 'pass_marks', 'exam_date', 'start_time', 'end_time'];
        
        if (checkbox.checked) {
            fields.forEach(f => {
                const el = document.getElementById(f + '_' + subjectId);
                if(el) el.disabled = false;
            });
            document.getElementById('max_marks_' + subjectId).required = true;
            document.getElementById('pass_marks_' + subjectId).required = true;
            
            if(!document.getElementById('max_marks_' + subjectId).value) document.getElementById('max_marks_' + subjectId).value = 100;
            if(!document.getElementById('pass_marks_' + subjectId).value) document.getElementById('pass_marks_' + subjectId).value = 35;
        } else {
            fields.forEach(f => {
                const el = document.getElementById(f + '_' + subjectId);
                if(el) {
                    el.disabled = true;
                    if(f === 'max_marks' || f === 'pass_marks') el.required = false;
                    el.value = '';
                }
            });
        }
    }
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
