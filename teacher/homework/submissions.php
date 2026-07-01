<?php
if (session_status() === PHP_SESSION_NONE) {
    require_once $_SERVER['DOCUMENT_ROOT'] . '/schoolos/includes/security.php';
}
require_once __DIR__ . '/../../Super admin/config/database.php';

$database = new Database();
$conn = $database->getConnection();
$teacher_id = $_SESSION['teacher_id'] ?? 0;
$homework_id = $_GET['id'] ?? 0;

// Handle Grading
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['grade_submission'])) {
    $sid = $_POST['student_id'];
    $marks = $_POST['marks'];
    $remarks = $_POST['remarks'];
    $hid = $_POST['homework_id'];
    
    $stmt = $conn->prepare("SELECT id FROM homework_submissions WHERE homework_id = :hid AND student_id = :sid");
    $stmt->execute([':hid' => $hid, ':sid' => $sid]);
    if ($stmt->rowCount() > 0) {
        $stmt = $conn->prepare("UPDATE homework_submissions SET marks_obtained = :marks, teacher_remarks = :remarks, status = 'graded' WHERE homework_id = :hid AND student_id = :sid");
        $stmt->execute([':marks' => $marks, ':remarks' => $remarks, ':hid' => $hid, ':sid' => $sid]);
    } else {
        $stmt = $conn->prepare("INSERT INTO homework_submissions (homework_id, student_id, marks_obtained, teacher_remarks, status) VALUES (:hid, :sid, :marks, :remarks, 'graded')");
        $stmt->execute([':marks' => $marks, ':remarks' => $remarks, ':hid' => $hid, ':sid' => $sid]);
    }
    $_SESSION['success'] = "Graded successfully.";
    header("Location: submissions.php?id=" . $hid);
    exit;
}

$page = 'homework';
$pageTitle = 'Homework Submissions - Teacher Portal';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';

$homework = null;
$students = [];

if ($conn && $homework_id) {
    try {
        // Get homework details
        $stmt = $conn->prepare("SELECT h.*, c.class_name, s.section_name, sub.subject_name 
                                FROM homework h 
                                JOIN classes c ON h.class_id = c.id 
                                LEFT JOIN sections s ON h.section_id = s.id 
                                JOIN subjects sub ON h.subject_id = sub.id 
                                WHERE h.id = :id AND h.teacher_id = :tid");
        $stmt->bindParam(':id', $homework_id);
        $stmt->bindParam(':tid', $teacher_id);
        $stmt->execute();
        $homework = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($homework) {
            // Get all students in that class/section and their submissions
            $query = "SELECT st.id, st.admission_no, st.first_name, st.last_name, st.roll_no,
                             hs.file_path, hs.student_notes, hs.status as submission_status, hs.marks_obtained, hs.teacher_remarks, hs.submitted_at
                      FROM students st
                      LEFT JOIN homework_submissions hs ON st.id = hs.student_id AND hs.homework_id = :hid
                      WHERE st.class_id = :cid AND st.status = 'active'";
            if (!empty($homework['section_id'])) {
                $query .= " AND st.section_id = :sid";
            }
            $query .= " ORDER BY st.first_name ASC";
            
            $stmt = $conn->prepare($query);
            $stmt->bindParam(':hid', $homework_id);
            $stmt->bindParam(':cid', $homework['class_id']);
            if (!empty($homework['section_id'])) {
                $stmt->bindParam(':sid', $homework['section_id']);
            }
            $stmt->execute();
            $students = $stmt->fetchAll(PDO::FETCH_ASSOC);
        }
    } catch(PDOException $e) {}
}

if (!$homework) {
    echo "<script>alert('Homework not found.'); window.location.href='index.php';</script>";
    exit;
}
?>

<main class="flex-1 overflow-x-hidden overflow-y-auto p-6 lg:p-8">
    <div class="flex items-center justify-between mb-7 fade-up">
        <div class="flex items-center gap-3">
            <a href="index.php" class="w-8 h-8 rounded-lg bg-white border border-gray-200 flex items-center justify-center text-gray-500 hover:bg-gray-50 transition-colors">
                <i class="fa-solid fa-arrow-left text-sm"></i>
            </a>
            <div>
                <h1 class="text-2xl font-bold text-gray-900">Submissions</h1>
                <p class="text-sm text-gray-400 mt-1"><?php echo htmlspecialchars($homework['title']); ?> - <?php echo htmlspecialchars($homework['subject_name']); ?></p>
            </div>
        </div>
    </div>

    <?php if (isset($_SESSION['success'])): ?>
    <div class="mb-6 bg-green-50 text-green-700 p-4 rounded-xl flex items-center border border-green-100">
        <i class="fa-solid fa-check-circle mr-3 text-lg"></i>
        <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
    </div>
    <?php endif; ?>

    <!-- Homework Summary -->
    <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6 fade-up fade-up-1">
        <div class="panel p-4 flex items-center gap-4">
            <div class="w-10 h-10 rounded-lg bg-indigo-50 flex items-center justify-center flex-shrink-0 text-indigo-500">
                <i class="fa-solid fa-users"></i>
            </div>
            <div>
                <p class="text-[11px] font-bold text-gray-400 uppercase">Assigned To</p>
                <p class="text-sm font-semibold text-gray-800">Class <?php echo htmlspecialchars($homework['class_name'] . ($homework['section_name'] ? ' - '.$homework['section_name'] : '')); ?></p>
            </div>
        </div>
        <div class="panel p-4 flex items-center gap-4">
            <div class="w-10 h-10 rounded-lg bg-emerald-50 flex items-center justify-center flex-shrink-0 text-emerald-500">
                <i class="fa-regular fa-calendar-check"></i>
            </div>
            <div>
                <p class="text-[11px] font-bold text-gray-400 uppercase">Due Date</p>
                <p class="text-sm font-semibold text-gray-800"><?php echo date('M d, Y', strtotime($homework['due_date'])); ?></p>
            </div>
        </div>
        <div class="panel p-4 flex items-center gap-4">
            <div class="w-10 h-10 rounded-lg bg-amber-50 flex items-center justify-center flex-shrink-0 text-amber-500">
                <i class="fa-solid fa-user-graduate"></i>
            </div>
            <div>
                <p class="text-[11px] font-bold text-gray-400 uppercase">Total Students</p>
                <p class="text-sm font-semibold text-gray-800"><?php echo count($students); ?></p>
            </div>
        </div>
        <div class="panel p-4 flex items-center gap-4">
            <div class="w-10 h-10 rounded-lg bg-cyan-50 flex items-center justify-center flex-shrink-0 text-cyan-500">
                <i class="fa-solid fa-clipboard-check"></i>
            </div>
            <div>
                <p class="text-[11px] font-bold text-gray-400 uppercase">Status</p>
                <p class="text-sm font-semibold text-gray-800"><?php echo (strtotime($homework['due_date']) >= time()) ? 'Active' : 'Past Due'; ?></p>
            </div>
        </div>
    </div>

    <!-- Student List -->
    <div class="panel overflow-hidden fade-up fade-up-2">
        <div class="px-5 py-4 border-b border-gray-50 flex justify-between items-center bg-gray-50/50">
            <h3 class="text-sm font-bold text-gray-800">Student Roster & Grading</h3>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead>
                    <tr class="border-b border-gray-100 text-[11px] font-bold text-gray-500 uppercase tracking-wider">
                        <th class="px-6 py-4 text-left">Student</th>
                        <th class="px-6 py-4 text-left">File & Notes</th>
                        <th class="px-6 py-4 text-left">Status</th>
                        <th class="px-6 py-4 text-left">Marks & Remarks</th>
                        <th class="px-6 py-4 text-right">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <?php if (!empty($students)): ?>
                        <?php foreach($students as $idx => $stu): ?>
                        <tr class="hover:bg-gray-50/50 transition-colors">
                            <td class="px-6 py-3">
                                <div class="flex items-center gap-3">
                                    <div class="w-8 h-8 rounded-full bg-indigo-100 text-indigo-600 flex items-center justify-center text-xs font-bold flex-shrink-0">
                                        <?php echo strtoupper(substr($stu['first_name'],0,1)); ?>
                                    </div>
                                    <div>
                                        <span class="text-sm font-semibold text-gray-800 block"><?php echo htmlspecialchars($stu['first_name'] . ' ' . $stu['last_name']); ?></span>
                                        <span class="text-xs text-gray-500">Roll: <?php echo htmlspecialchars($stu['roll_no'] ?: '-'); ?></span>
                                    </div>
                                </div>
                            </td>
                            <td class="px-6 py-3 text-sm">
                                <?php if (!empty($stu['file_path'])): ?>
                                    <a href="<?php echo htmlspecialchars($stu['file_path']); ?>" target="_blank" class="text-indigo-600 hover:underline font-medium text-xs"><i class="fa-solid fa-paperclip mr-1"></i> View File</a>
                                <?php else: ?>
                                    <span class="text-gray-400 text-xs italic">No file</span>
                                <?php endif; ?>
                                
                                <?php if (!empty($stu['student_notes'])): ?>
                                    <p class="text-xs text-gray-600 mt-1 truncate max-w-[150px]" title="<?php echo htmlspecialchars($stu['student_notes']); ?>">"<?php echo htmlspecialchars($stu['student_notes']); ?>"</p>
                                <?php endif; ?>
                            </td>
                            <td class="px-6 py-3">
                                <?php if ($stu['submission_status'] === 'graded'): ?>
                                    <span class="px-2 py-1 bg-green-100 text-green-800 text-[10px] font-bold uppercase rounded">Graded</span>
                                <?php elseif ($stu['submission_status'] === 'submitted'): ?>
                                    <span class="px-2 py-1 bg-blue-100 text-blue-800 text-[10px] font-bold uppercase rounded">Submitted</span>
                                <?php else: ?>
                                    <span class="px-2 py-1 bg-gray-100 text-gray-600 text-[10px] font-bold uppercase rounded">Pending</span>
                                <?php endif; ?>
                            </td>
                            
                            <form method="POST">
            <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                                <input type="hidden" name="grade_submission" value="1">
                                <input type="hidden" name="student_id" value="<?php echo $stu['id']; ?>">
                                <input type="hidden" name="homework_id" value="<?php echo $homework['id']; ?>">
                                <td class="px-6 py-3">
                                    <div class="flex gap-2">
                                        <input type="number" step="0.5" name="marks" value="<?php echo htmlspecialchars($stu['marks_obtained'] ?? ''); ?>" placeholder="Marks" class="w-20 text-xs font-semibold px-2 py-1.5 rounded-md border border-gray-200 focus:outline-none focus:border-indigo-500 bg-white" required>
                                        <input type="text" name="remarks" value="<?php echo htmlspecialchars($stu['teacher_remarks'] ?? ''); ?>" placeholder="Remarks" class="flex-1 min-w-[120px] text-xs font-medium px-2 py-1.5 rounded-md border border-gray-200 focus:outline-none focus:border-indigo-500 bg-white">
                                    </div>
                                </td>
                                <td class="px-6 py-3 text-right">
                                    <button type="submit" class="text-xs font-bold text-white bg-indigo-600 px-3 py-1.5 rounded-lg hover:bg-indigo-700 transition-colors">
                                        <?php echo ($stu['submission_status'] === 'graded') ? 'Update' : 'Grade / Done'; ?>
                                    </button>
                                </td>
                            </form>

                        </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="5" class="px-6 py-8 text-center text-sm text-gray-500">
                                No students found in this class.
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
