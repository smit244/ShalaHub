<?php
$page = 'assignments';
$pageTitle = 'View Assignment - SchoolOS';
$topbarTitle = 'Assignment Details';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';
require_once __DIR__ . '/../../Super admin/config/database.php';

$database = new Database();
$conn = $database->getConnection();

$school_id = $_SESSION['school_id'] ?? 0;
$student_profile_id = $_SESSION['student_profile_id'] ?? 0;
$class_id = $_SESSION['class_id'] ?? 0;
$section_id = $_SESSION['section_id'] ?? 0;
$assignment_id = $_GET['id'] ?? 0;

$success_msg = '';
$error_msg = '';

$assignment = null;
$submission = null;

if ($conn && $student_profile_id && $assignment_id) {
    // Get assignment details
    $stmt = $conn->prepare("SELECT a.*, sub.subject_name, tch.first_name, tch.last_name 
                            FROM assignments a
                            LEFT JOIN subjects sub ON a.subject_id = sub.id
                            LEFT JOIN teachers tch ON a.teacher_id = tch.id
                            WHERE a.id = :id AND a.class_id = :cid AND (a.section_id = :secid OR a.section_id IS NULL OR a.section_id = 0 OR a.section_id = '') AND a.school_id = :sid AND a.status = 'Published'");
    $stmt->execute([
        ':id' => $assignment_id,
        ':cid' => $class_id,
        ':secid' => $section_id,
        ':sid' => $school_id
    ]);
    $assignment = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$assignment) {
        echo "<script>window.location.href='index.php';</script>";
        exit;
    }

    // Get submission if exists
    $sub_stmt = $conn->prepare("SELECT * FROM assignment_submissions WHERE assignment_id = :aid AND student_id = :stid");
    $sub_stmt->execute([':aid' => $assignment_id, ':stid' => $student_profile_id]);
    $submission = $sub_stmt->fetch(PDO::FETCH_ASSOC);

    // Handle form submission
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$submission && strtotime($assignment['due_date']) >= time()) {
        $student_notes = $_POST['notes'] ?? '';
        $file_path = null;

        if (isset($_FILES['submission_file']) && $_FILES['submission_file']['error'] === UPLOAD_ERR_OK) {
            $upload_dir = __DIR__ . '/../../uploads/school_' . $school_id . '/submissions/';
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }
            
            $file_extension = strtolower(pathinfo($_FILES['submission_file']['name'], PATHINFO_EXTENSION));
            $allowed_extensions = ['pdf', 'doc', 'docx', 'jpg', 'jpeg', 'png'];
            
            if (in_array($file_extension, $allowed_extensions)) {
                $new_filename = uniqid('sub_') . '_' . $student_profile_id . '.' . $file_extension;
                if (move_uploaded_file($_FILES['submission_file']['tmp_name'], $upload_dir . $new_filename)) {
                    $file_path = $new_filename;
                } else {
                    $error_msg = "Failed to upload the file.";
                }
            } else {
                $error_msg = "Invalid file type. Allowed types: PDF, DOC, DOCX, JPG, PNG.";
            }
        } else {
            $error_msg = "Please upload a file for your assignment.";
        }

        if (empty($error_msg) && $file_path) {
            try {
                $ins = $conn->prepare("INSERT INTO assignment_submissions (assignment_id, student_id, file_path, student_notes, status) VALUES (:aid, :stid, :file, :notes, 'Submitted')");
                $ins->execute([
                    ':aid' => $assignment_id,
                    ':stid' => $student_profile_id,
                    ':file' => $file_path,
                    ':notes' => $student_notes
                ]);
                $success_msg = "Assignment successfully submitted!";
                
                // Refresh submission
                $sub_stmt->execute([':aid' => $assignment_id, ':stid' => $student_profile_id]);
                $submission = $sub_stmt->fetch(PDO::FETCH_ASSOC);
            } catch (PDOException $e) {
                $error_msg = "Database Error: " . $e->getMessage();
                // delete uploaded file if db failed
                if (file_exists($upload_dir . $file_path)) unlink($upload_dir . $file_path);
            }
        }
    }
}

$is_overdue = strtotime($assignment['due_date']) < time() && !$submission;
?>

<main class="flex-1 overflow-x-hidden overflow-y-auto p-6 lg:p-8 bg-gray-50/50">
    <div class="mb-6 fade-up">
        <a href="index.php" class="inline-flex items-center text-sm font-medium text-gray-500 hover:text-blue-600 mb-2 transition-colors">
            <i class="fa-solid fa-arrow-left mr-2"></i> Back to Assignments
        </a>
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mt-2">
            <div>
                <h1 class="text-2xl font-bold text-gray-900"><?php echo htmlspecialchars($assignment['title']); ?></h1>
                <p class="text-sm text-gray-500 mt-1"><?php echo htmlspecialchars($assignment['subject_name']); ?> &bull; By <?php echo htmlspecialchars($assignment['first_name'] . ' ' . $assignment['last_name']); ?></p>
            </div>
            <div>
                <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-bold bg-gray-100 text-gray-600 border border-gray-200 shadow-sm">
                    <?php echo htmlspecialchars($assignment['type']); ?>
                </span>
            </div>
        </div>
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
        
        <!-- Assignment Details -->
        <div class="lg:col-span-2 space-y-6">
            <div class="panel p-6 bg-white rounded-xl shadow-sm border border-gray-100">
                <h3 class="text-lg font-bold text-gray-900 mb-4 border-b border-gray-100 pb-3">Instructions</h3>
                <div class="prose prose-sm max-w-none text-gray-700">
                    <?php echo nl2br(htmlspecialchars($assignment['description'] ?: 'No additional instructions provided.')); ?>
                </div>

                <?php if (!empty($assignment['file_path'])): ?>
                <div class="mt-6 pt-6 border-t border-gray-100">
                    <h4 class="text-sm font-bold text-gray-900 mb-3">Reference Material</h4>
                    <a href="../../uploads/assignments/<?php echo $assignment['file_path']; ?>" target="_blank" download class="inline-flex items-center px-4 py-3 bg-gray-50 border border-gray-200 rounded-lg hover:bg-gray-100 transition-colors group">
                        <div class="w-10 h-10 rounded-lg bg-blue-100 text-blue-600 flex items-center justify-center mr-3 group-hover:bg-blue-600 group-hover:text-white transition-colors">
                            <i class="fa-solid fa-file-arrow-down text-lg"></i>
                        </div>
                        <div>
                            <p class="text-sm font-bold text-gray-800"><?php echo htmlspecialchars(basename($assignment['file_path'])); ?></p>
                            <p class="text-xs text-gray-500 mt-0.5">Click to download</p>
                        </div>
                    </a>
                </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Submission Panel -->
        <div class="space-y-6">
            <div class="panel p-6 bg-white rounded-xl shadow-sm border border-gray-100">
                <h3 class="text-lg font-bold text-gray-900 mb-4 border-b border-gray-100 pb-3">Submission Details</h3>
                
                <div class="space-y-4 mb-6">
                    <div class="flex justify-between items-center text-sm">
                        <span class="text-gray-500">Status</span>
                        <?php if ($submission): ?>
                            <?php if ($submission['status'] == 'Evaluated'): ?>
                                <span class="font-bold text-emerald-600 bg-emerald-50 px-2 py-1 rounded">Evaluated</span>
                            <?php else: ?>
                                <span class="font-bold text-blue-600 bg-blue-50 px-2 py-1 rounded">Submitted</span>
                            <?php endif; ?>
                        <?php else: ?>
                            <span class="font-bold <?php echo ($is_overdue) ? 'text-rose-600' : 'text-amber-600'; ?> bg-gray-50 px-2 py-1 rounded">
                                <?php echo ($is_overdue) ? 'Overdue' : 'Pending'; ?>
                            </span>
                        <?php endif; ?>
                    </div>
                    
                    <div class="flex justify-between items-center text-sm">
                        <span class="text-gray-500">Due Date</span>
                        <span class="font-bold <?php echo ($is_overdue) ? 'text-rose-600' : 'text-gray-900'; ?>">
                            <?php echo date('M d, Y h:i A', strtotime($assignment['due_date'])); ?>
                        </span>
                    </div>

                    <?php if ($submission && $submission['status'] == 'Evaluated'): ?>
                    <div class="flex justify-between items-center text-sm pt-4 border-t border-gray-100">
                        <span class="text-gray-500">Marks Obtained</span>
                        <span class="font-bold text-lg text-emerald-600">
                            <?php echo $submission['marks_obtained']; ?> <span class="text-sm text-gray-400">/ <?php echo $assignment['total_marks']; ?></span>
                        </span>
                    </div>
                    <?php endif; ?>
                </div>

                <?php if (!$submission): ?>
                    <?php if ($is_overdue): ?>
                        <div class="p-4 bg-rose-50 border border-rose-100 rounded-lg text-center">
                            <i class="fa-solid fa-clock-rotate-left text-rose-500 text-2xl mb-2"></i>
                            <p class="text-sm font-bold text-rose-800">Submission Closed</p>
                            <p class="text-xs text-rose-600 mt-1">The due date for this assignment has passed.</p>
                        </div>
                    <?php else: ?>
                        <form method="POST" action="" enctype="multipart/form-data" class="pt-4 border-t border-gray-100">
            <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                            <div class="mb-4">
                                <label class="block text-sm font-bold text-gray-700 mb-2">Upload Your Work <span class="text-rose-500">*</span></label>
                                <input type="file" name="submission_file" required accept=".pdf,.doc,.docx,.jpg,.jpeg,.png" class="w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-sm file:font-semibold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100 border border-gray-200 p-2 rounded-lg">
                                <p class="text-xs text-gray-400 mt-1">PDF, DOCX, or Images</p>
                            </div>
                            <div class="mb-4">
                                <label class="block text-sm font-bold text-gray-700 mb-2">Notes (Optional)</label>
                                <textarea name="notes" rows="3" placeholder="Any comments for your teacher..." class="w-full rounded-lg border border-gray-300 p-3 text-sm focus:ring-2 focus:ring-blue-500 focus:border-blue-500 outline-none"></textarea>
                            </div>
                            <button type="submit" class="w-full py-3 bg-blue-600 text-white text-sm font-bold rounded-lg shadow-sm hover:bg-blue-700 transition-colors flex items-center justify-center">
                                <i class="fa-solid fa-cloud-arrow-up mr-2"></i> Submit Assignment
                            </button>
                        </form>
                    <?php endif; ?>
                <?php else: ?>
                    <div class="pt-4 border-t border-gray-100">
                        <h4 class="text-sm font-bold text-gray-900 mb-3">Your Uploaded File</h4>
                        <a href="../../uploads/submissions/<?php echo $submission['file_path']; ?>" target="_blank" download class="inline-flex items-center px-4 py-3 w-full bg-blue-50 border border-blue-100 rounded-lg hover:bg-blue-100 transition-colors">
                            <i class="fa-solid fa-file-check text-blue-600 text-xl mr-3"></i>
                            <span class="text-sm font-bold text-blue-800">View My Submission</span>
                        </a>
                        
                        <?php if (!empty($submission['teacher_feedback'])): ?>
                        <div class="mt-6 p-4 bg-amber-50 border border-amber-100 rounded-lg">
                            <h4 class="text-sm font-bold text-amber-900 mb-2"><i class="fa-regular fa-comment-dots mr-1"></i> Teacher Feedback</h4>
                            <p class="text-sm text-amber-800 italic">"<?php echo nl2br(htmlspecialchars($submission['teacher_feedback'])); ?>"</p>
                        </div>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
