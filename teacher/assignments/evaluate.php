<?php
$page = 'assignments';
$pageTitle = 'Evaluate Submission - SchoolOS';
$topbarTitle = 'Submission Review';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';
require_once __DIR__ . '/../../Super admin/config/database.php';

$database = new Database();
$conn = $database->getConnection();

$school_id = $_SESSION['school_id'] ?? 0;
$teacher_id = $_SESSION['teacher_id'] ?? 0;
$assignment_id = $_GET['assignment_id'] ?? 0;
$student_id = $_GET['student_id'] ?? 0;

$success_msg = '';
$error_msg = '';

$assignment = null;
$student = null;
$submission = null;

if ($conn && $assignment_id && $student_id) {
    // Check if assignment belongs to teacher
    $stmt = $conn->prepare("SELECT a.*, c.class_name, sec.section_name 
                            FROM assignments a
                            LEFT JOIN classes c ON a.class_id = c.id
                            LEFT JOIN sections sec ON a.section_id = sec.id
                            WHERE a.id = :id AND a.teacher_id = :tid AND a.school_id = :sid");
    $stmt->execute([':id' => $assignment_id, ':tid' => $teacher_id, ':sid' => $school_id]);
    $assignment = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$assignment) {
        echo "<script>window.location.href='index.php';</script>";
        exit;
    }

    // Get student details
    $st_stmt = $conn->prepare("SELECT first_name, last_name, roll_no FROM students WHERE id = :stid AND school_id = :sid");
    $st_stmt->execute([':stid' => $student_id, ':sid' => $school_id]);
    $student = $st_stmt->fetch(PDO::FETCH_ASSOC);

    // Get submission
    $sub_stmt = $conn->prepare("SELECT * FROM assignment_submissions WHERE assignment_id = :aid AND student_id = :stid");
    $sub_stmt->execute([':aid' => $assignment_id, ':stid' => $student_id]);
    $submission = $sub_stmt->fetch(PDO::FETCH_ASSOC);

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $score = $_POST['score'] ?? 0;
        $feedback = $_POST['feedback'] ?? '';
        
        try {
            if ($submission) {
                $upd = $conn->prepare("UPDATE assignment_submissions SET marks_obtained=:m, teacher_feedback=:f, status='Evaluated' WHERE id=:id");
                $upd->execute([':m' => $score, ':f' => $feedback, ':id' => $submission['id']]);
            } else {
                // If they evaluate without submission
                $ins = $conn->prepare("INSERT INTO assignment_submissions (assignment_id, student_id, marks_obtained, teacher_feedback, status) VALUES (:aid, :stid, :m, :f, 'Evaluated')");
                $ins->execute([':aid' => $assignment_id, ':stid' => $student_id, ':m' => $score, ':f' => $feedback]);
            }
            $success_msg = "Evaluation saved! Score: $score/{$assignment['total_marks']}";
            
            // Refresh submission
            $sub_stmt->execute([':aid' => $assignment_id, ':stid' => $student_id]);
            $submission = $sub_stmt->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            $error_msg = "Database Error: " . $e->getMessage();
        }
    }
}
?>

<main class="flex-1 overflow-x-hidden overflow-y-auto p-6 lg:p-8 bg-gray-50/50">
    <div class="mb-6 fade-up">
        <a href="marks.php?id=<?php echo $assignment_id; ?>" class="inline-flex items-center text-sm font-medium text-gray-500 hover:text-indigo-600 mb-2 transition-colors">
            <i class="fa-solid fa-arrow-left mr-2"></i> Back to Grading List
        </a>
        <h1 class="text-2xl font-bold text-gray-900">Evaluate Submission</h1>
    </div>

    <?php if ($success_msg): ?>
    <div class="mb-6 p-4 bg-emerald-50 border border-emerald-100 rounded-xl flex items-start gap-3 fade-up">
        <i class="fa-solid fa-circle-check text-emerald-500 mt-0.5"></i>
        <div>
            <h4 class="text-sm font-bold text-emerald-800">Success</h4>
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

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 fade-up fade-up-1">
        <!-- Document Viewer (Left 2/3) -->
        <div class="lg:col-span-2">
            <div class="panel h-[600px] flex flex-col items-center justify-center bg-gray-100 border border-gray-200 border-dashed rounded-xl overflow-hidden relative">
                <?php if ($submission && !empty($submission['file_path'])): ?>
                    <?php 
                    $file_ext = strtolower(pathinfo($submission['file_path'], PATHINFO_EXTENSION));
                    $is_image = in_array($file_ext, ['jpg', 'jpeg', 'png', 'gif']);
                    $is_pdf = ($file_ext === 'pdf');
                    ?>
                    
                    <?php if ($is_image): ?>
                        <div class="w-full h-full p-4 overflow-auto flex items-center justify-center bg-gray-200">
                            <img src="../../uploads/submissions/<?php echo $submission['file_path']; ?>" class="max-w-full max-h-full shadow-md">
                        </div>
                    <?php elseif ($is_pdf): ?>
                        <iframe src="../../uploads/submissions/<?php echo $submission['file_path']; ?>" class="w-full h-full" frameborder="0"></iframe>
                    <?php else: ?>
                        <div class="absolute inset-0 bg-white/50 backdrop-blur-sm z-10 flex flex-col items-center justify-center">
                            <i class="fa-solid fa-file-arrow-down text-6xl text-indigo-500 mb-4 shadow-sm bg-white rounded-xl p-4"></i>
                            <h3 class="text-lg font-bold text-gray-800"><?php echo htmlspecialchars($submission['file_path']); ?></h3>
                            <p class="text-sm text-gray-500 mt-1">Uploaded <?php echo date('M d, Y h:i A', strtotime($submission['submitted_at'])); ?></p>
                            <a href="../../uploads/submissions/<?php echo $submission['file_path']; ?>" target="_blank" download class="mt-4 px-5 py-2.5 bg-indigo-600 text-white text-sm font-bold rounded-lg shadow-sm hover:bg-indigo-700 transition-colors">
                                Download File
                            </a>
                        </div>
                    <?php endif; ?>
                <?php else: ?>
                    <div class="flex flex-col items-center text-gray-400">
                        <i class="fa-solid fa-file-excel text-6xl mb-4"></i>
                        <p class="font-medium text-gray-500">No file attached to this submission.</p>
                    </div>
                <?php endif; ?>
            </div>
            <?php if ($submission && !empty($submission['student_notes'])): ?>
            <div class="mt-4 p-5 bg-white border border-gray-200 rounded-xl shadow-sm">
                <h4 class="text-sm font-bold text-gray-900 mb-2">Student Notes:</h4>
                <p class="text-sm text-gray-600 italic">"<?php echo nl2br(htmlspecialchars($submission['student_notes'])); ?>"</p>
            </div>
            <?php endif; ?>
        </div>

        <!-- Grading Panel (Right 1/3) -->
        <div class="space-y-6">
            <div class="panel p-6 bg-white border border-gray-100 rounded-xl shadow-sm">
                <div class="flex items-start gap-4 mb-5 pb-5 border-b border-gray-100">
                    <div class="w-12 h-12 rounded-full bg-indigo-50 flex items-center justify-center text-indigo-600 font-bold text-lg flex-shrink-0">
                        <?php echo htmlspecialchars($student['roll_no']); ?>
                    </div>
                    <div>
                        <h3 class="text-lg font-bold text-gray-900"><?php echo htmlspecialchars($student['first_name'] . ' ' . $student['last_name']); ?></h3>
                        <p class="text-sm text-gray-500 mt-0.5"><?php echo htmlspecialchars($assignment['class_name'] . ($assignment['section_name'] ? ' - '.$assignment['section_name'] : '')); ?></p>
                        <span class="inline-block mt-2 px-2 py-0.5 <?php echo ($submission) ? 'bg-emerald-100 text-emerald-700' : 'bg-gray-100 text-gray-600'; ?> text-xs font-bold rounded">
                            <?php echo ($submission) ? htmlspecialchars($submission['status']) : 'Not Submitted'; ?>
                        </span>
                    </div>
                </div>

                <form method="POST" action="">
            <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                    <div class="space-y-5">
                        <div>
                            <label class="block text-sm font-bold text-gray-700 mb-2">Score</label>
                            <div class="flex items-center gap-3">
                                <input type="number" name="score" min="0" max="<?php echo $assignment['total_marks']; ?>" required value="<?php echo htmlspecialchars($submission['marks_obtained'] ?? ''); ?>" class="w-24 rounded-lg border border-gray-300 p-3 text-center text-lg font-bold focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 outline-none bg-white">
                                <span class="text-gray-500 font-medium">/ <?php echo $assignment['total_marks']; ?></span>
                            </div>
                        </div>

                        <div>
                            <label class="block text-sm font-bold text-gray-700 mb-2">Feedback / Comments</label>
                            <textarea name="feedback" rows="5" placeholder="Add constructive feedback..." class="w-full rounded-lg border border-gray-300 p-3 text-sm focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 outline-none bg-white"><?php echo htmlspecialchars($submission['teacher_feedback'] ?? ''); ?></textarea>
                        </div>

                        <button type="submit" class="w-full py-3 bg-indigo-600 text-white text-sm font-bold rounded-lg shadow-sm hover:bg-indigo-700 transition-colors flex items-center justify-center">
                            <i class="fa-solid fa-check mr-2"></i> Save Evaluation
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
