<?php
$page = 'assignments';
$pageTitle = 'Evaluate Assignment - SchoolOS';
$topbarTitle = 'Enter Marks & Results';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';
require_once __DIR__ . '/../../Super admin/config/database.php';

$database = new Database();
$conn = $database->getConnection();

$school_id = $_SESSION['school_id'] ?? 0;
$teacher_id = $_SESSION['teacher_id'] ?? 0;
$assignment_id = $_GET['id'] ?? 0;

$success_msg = '';
$error_msg = '';

$assignment = null;
$students = [];

if ($conn && $assignment_id) {
    // Fetch Assignment Details
    $stmt = $conn->prepare("SELECT a.*, sub.subject_name, c.class_name, sec.section_name 
                            FROM assignments a
                            LEFT JOIN subjects sub ON a.subject_id = sub.id
                            LEFT JOIN classes c ON a.class_id = c.id
                            LEFT JOIN sections sec ON a.section_id = sec.id
                            WHERE a.id = :id AND a.teacher_id = :tid AND a.school_id = :sid");
    $stmt->execute([':id' => $assignment_id, ':tid' => $teacher_id, ':sid' => $school_id]);
    $assignment = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$assignment) {
        echo "<script>window.location.href='index.php';</script>";
        exit;
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $action = $_POST['action'] ?? '';
        $marks_data = $_POST['marks'] ?? [];
        
        if ($action === 'Save' || $action === 'Publish') {
            try {
                $conn->beginTransaction();
                foreach ($marks_data as $student_id => $mark) {
                    if ($mark === '') continue; // Skip empty inputs
                    
                    // Check if submission exists
                    $chk = $conn->prepare("SELECT id FROM assignment_submissions WHERE assignment_id=:aid AND student_id=:stid");
                    $chk->execute([':aid' => $assignment_id, ':stid' => $student_id]);
                    $sub = $chk->fetch();

                    if ($sub) {
                        // Update
                        $upd = $conn->prepare("UPDATE assignment_submissions SET marks_obtained=:m, status='Evaluated' WHERE id=:id");
                        $upd->execute([':m' => $mark, ':id' => $sub['id']]);
                    } else {
                        // Insert a dummy submission evaluated by teacher directly
                        $ins = $conn->prepare("INSERT INTO assignment_submissions (assignment_id, student_id, marks_obtained, status) VALUES (:aid, :stid, :m, 'Evaluated')");
                        $ins->execute([':aid' => $assignment_id, ':stid' => $student_id, ':m' => $mark]);
                    }
                }
                $conn->commit();

                if ($action === 'Publish') {
                    require_once __DIR__ . '/../helpers/send_assignment_email.php';
                    $emails_sent = 0;
                    
                    // Fetch students to send email
                    $stu_stmt = $conn->prepare("SELECT st.first_name, st.last_name, st.email, s.marks_obtained, s.teacher_feedback 
                                                FROM students st 
                                                JOIN assignment_submissions s ON st.id = s.student_id
                                                WHERE st.class_id = :cid AND st.section_id = :secid AND st.school_id = :sid AND s.assignment_id = :aid AND st.email IS NOT NULL AND st.email != ''");
                    $stu_stmt->execute([
                        ':cid' => $assignment['class_id'], 
                        ':secid' => $assignment['section_id'], 
                        ':sid' => $school_id, 
                        ':aid' => $assignment_id
                    ]);
                    $students_to_email = $stu_stmt->fetchAll(PDO::FETCH_ASSOC);

                    foreach ($students_to_email as $student_data) {
                        if (sendAssignmentResultEmail($student_data, $assignment, $student_data)) {
                            $emails_sent++;
                        }
                    }
                    $success_msg = "Marks saved and results published ($emails_sent emails sent).";
                } else {
                    $success_msg = "Marks successfully saved!";
                }

            } catch (PDOException $e) {
                $conn->rollBack();
                $error_msg = "Database Error: " . $e->getMessage();
            }
        }
    }

    // Fetch Students & Submissions
    $query = "SELECT st.id, st.roll_no, st.first_name, st.last_name, st.email,
              s.marks_obtained, s.status, s.submitted_at 
              FROM students st
              LEFT JOIN assignment_submissions s ON st.id = s.student_id AND s.assignment_id = :aid
              WHERE st.class_id = :cid AND st.section_id = :secid AND st.school_id = :sid
              ORDER BY CAST(st.roll_no AS UNSIGNED) ASC";
    $st2 = $conn->prepare($query);
    $st2->execute([
        ':aid' => $assignment_id,
        ':cid' => $assignment['class_id'],
        ':secid' => $assignment['section_id'],
        ':sid' => $school_id
    ]);
    $students = $st2->fetchAll(PDO::FETCH_ASSOC);
}

// Calculate Report stats
$submitted_count = 0;
$total_students = count($students);
$total_marks_obtained = 0;
$highest = 0;

foreach ($students as $student) {
    if ($student['status']) {
        $submitted_count++;
        $marks = $student['marks_obtained'] ?? 0;
        $total_marks_obtained += $marks;
        if ($marks > $highest) $highest = $marks;
    }
}

$avg_marks = $submitted_count > 0 ? round($total_marks_obtained / $submitted_count, 1) : 0;
?>

<main class="flex-1 overflow-x-hidden overflow-y-auto p-6 lg:p-8 bg-gray-50/50">
    
    <div class="mb-6 fade-up">
        <a href="index.php" class="inline-flex items-center text-sm font-medium text-gray-500 hover:text-indigo-600 mb-2 transition-colors">
            <i class="fa-solid fa-arrow-left mr-2"></i> Back to Assignments
        </a>
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold text-gray-900">Evaluate: <?php echo htmlspecialchars($assignment['title']); ?></h1>
                <p class="text-sm text-gray-500 mt-1"><?php echo htmlspecialchars($assignment['subject_name']); ?> &bull; <?php echo htmlspecialchars($assignment['class_name'] . ($assignment['section_name'] ? ' - '.$assignment['section_name'] : '')); ?></p>
            </div>
            <div class="flex items-center gap-3 bg-white px-4 py-2 rounded-lg border border-gray-200">
                <span class="text-sm font-bold text-gray-500">Total Marks:</span>
                <span class="text-lg font-bold text-indigo-600"><?php echo $assignment['total_marks']; ?></span>
            </div>
        </div>
    </div>

    <?php if ($success_msg): ?>
    <div class="mb-6 p-4 bg-emerald-50 border border-emerald-100 rounded-xl flex items-start gap-3 fade-up">
        <i class="fa-solid fa-circle-check text-emerald-500 mt-0.5"></i>
        <div>
            <h4 class="text-sm font-bold text-emerald-800">Action Successful</h4>
            <p class="text-xs text-emerald-600 mt-1"><?php echo htmlspecialchars($success_msg); ?></p>
        </div>
    </div>
    <?php endif; ?>

    <?php if ($error_msg): ?>
    <div class="mb-6 p-4 bg-rose-50 border border-rose-100 rounded-xl flex items-start gap-3 fade-up">
        <i class="fa-solid fa-circle-exclamation text-rose-500 mt-0.5"></i>
        <div>
            <h4 class="text-sm font-bold text-rose-800">Error</h4>
            <p class="text-xs text-rose-600 mt-1"><?php echo htmlspecialchars($error_msg); ?></p>
        </div>
    </div>
    <?php endif; ?>

    <!-- Result Report Summary -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-6 fade-up fade-up-1">
        <div class="panel p-5 flex items-center gap-4">
            <div class="w-12 h-12 rounded-xl bg-indigo-50 text-indigo-500 flex items-center justify-center">
                <i class="fa-solid fa-file-signature text-xl"></i>
            </div>
            <div>
                <p class="text-xs font-bold text-gray-400 uppercase">Submissions</p>
                <h3 class="text-xl font-bold text-gray-900 mt-1"><?php echo $submitted_count; ?> <span class="text-sm text-gray-400 font-normal">/ <?php echo $total_students; ?></span></h3>
            </div>
        </div>
        <div class="panel p-5 flex items-center gap-4">
            <div class="w-12 h-12 rounded-xl bg-emerald-50 text-emerald-500 flex items-center justify-center">
                <i class="fa-solid fa-chart-pie text-xl"></i>
            </div>
            <div>
                <p class="text-xs font-bold text-gray-400 uppercase">Class Average</p>
                <h3 class="text-xl font-bold text-gray-900 mt-1"><?php echo $avg_marks; ?></h3>
            </div>
        </div>
        <div class="panel p-5 flex items-center gap-4">
            <div class="w-12 h-12 rounded-xl bg-amber-50 text-amber-500 flex items-center justify-center">
                <i class="fa-solid fa-trophy text-xl"></i>
            </div>
            <div>
                <p class="text-xs font-bold text-gray-400 uppercase">Highest Score</p>
                <h3 class="text-xl font-bold text-gray-900 mt-1"><?php echo $highest; ?></h3>
            </div>
        </div>
    </div>

    <!-- Marks Entry Table -->
    <form method="POST" action="" class="panel overflow-hidden fade-up fade-up-2">
            <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
        <div class="p-5 border-b border-gray-100 flex flex-col sm:flex-row gap-4 items-center justify-between bg-white">
            <h3 class="text-lg font-bold text-gray-900">Enter Student Marks</h3>
            <div class="flex gap-3 w-full sm:w-auto">
                <button type="submit" name="action" value="Save" class="flex-1 sm:flex-none px-4 py-2 bg-white border border-gray-200 text-gray-700 text-sm font-bold rounded-lg hover:bg-gray-50 transition-colors text-center">
                    Save Marks
                </button>
                <button type="submit" name="action" value="Publish" class="flex-1 sm:flex-none px-4 py-2 bg-indigo-600 text-white text-sm font-bold rounded-lg shadow-sm hover:bg-indigo-700 transition-colors flex items-center justify-center">
                    <i class="fa-solid fa-paper-plane mr-2"></i> Publish
                </button>
            </div>
        </div>
        
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-gray-50/80 border-b border-gray-100">
                        <th class="px-6 py-4 text-xs font-bold text-gray-500 uppercase tracking-wider w-20">Roll</th>
                        <th class="px-6 py-4 text-xs font-bold text-gray-500 uppercase tracking-wider">Student Name</th>
                        <th class="px-6 py-4 text-xs font-bold text-gray-500 uppercase tracking-wider">Status</th>
                        <th class="px-6 py-4 text-xs font-bold text-gray-500 uppercase tracking-wider text-right">Review Submission</th>
                        <th class="px-6 py-4 text-xs font-bold text-gray-500 uppercase tracking-wider w-48 text-right">Marks Obtained</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <?php foreach($students as $student): ?>
                    <tr class="hover:bg-gray-50/50 transition-colors">
                        <td class="px-6 py-4 font-semibold text-gray-600"><?php echo htmlspecialchars($student['roll_no']); ?></td>
                        <td class="px-6 py-4 font-bold text-gray-900"><?php echo htmlspecialchars($student['first_name'] . ' ' . $student['last_name']); ?></td>
                        <td class="px-6 py-4">
                            <?php 
                                $status = $student['status'] ?: 'Not Submitted';
                                if($status == 'Submitted' || $status == 'Evaluated') $badge = 'bg-emerald-100 text-emerald-700';
                                else $badge = 'bg-gray-100 text-gray-600';
                            ?>
                            <span class="px-2.5 py-1 text-xs font-bold rounded-md <?php echo $badge; ?>">
                                <?php echo htmlspecialchars($status); ?>
                            </span>
                        </td>
                        <td class="px-6 py-4 text-right">
                            <?php if ($student['status']): ?>
                            <a href="evaluate.php?assignment_id=<?php echo $assignment_id; ?>&student_id=<?php echo $student['id']; ?>" class="text-sm font-bold text-indigo-600 hover:text-indigo-800">
                                View File <i class="fa-solid fa-arrow-up-right-from-square ml-1"></i>
                            </a>
                            <?php else: ?>
                            <span class="text-xs text-gray-400 italic">No file</span>
                            <?php endif; ?>
                        </td>
                        <td class="px-6 py-4 text-right">
                            <div class="flex items-center justify-end gap-2">
                                <input type="number" name="marks[<?php echo $student['id']; ?>]" 
                                       value="<?php echo htmlspecialchars($student['marks_obtained']); ?>" 
                                       min="0" max="<?php echo $assignment['total_marks']; ?>"
                                       class="w-20 rounded-md border border-gray-300 p-2 text-center text-sm focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 outline-none bg-white">
                                <span class="text-sm font-bold text-gray-400">/ <?php echo $assignment['total_marks']; ?></span>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    
                    <?php if (empty($students)): ?>
                    <tr>
                        <td colspan="5" class="px-6 py-8 text-center text-gray-500 text-sm">No students found in this class/section.</td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </form>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
