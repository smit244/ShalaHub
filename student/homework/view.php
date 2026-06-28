<?php
$page = 'homework';
$pageTitle = 'View Homework - Shalahub';
$topbarTitle = 'Homework Details';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';
require_once __DIR__ . '/../../Super admin/config/database.php';

$database = new Database();
$conn = $database->getConnection();
$student_id = $_SESSION['student_profile_id'] ?? $_SESSION['student_id'] ?? 0;
$class_id = $_SESSION['class_id'] ?? 0;
$section_id = $_SESSION['section_id'] ?? 0;

$homework_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$homework = null;
$submission = null;

if ($conn && $homework_id) {
    try {
        // Fetch homework details
        $stmt = $conn->prepare("
            SELECT h.*, s.subject_name, CONCAT(t.first_name, ' ', t.last_name) as teacher_name
            FROM homework h 
            LEFT JOIN subjects s ON h.subject_id = s.id
            LEFT JOIN teachers t ON h.teacher_id = t.id
            WHERE h.id = :id AND h.class_id = :class_id AND (h.section_id = :section_id OR h.section_id IS NULL OR h.section_id = 0 OR h.section_id = '')
        ");
        $stmt->execute([':id' => $homework_id, ':class_id' => $class_id, ':section_id' => $section_id]);
        $homework = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($homework) {
            // Fetch submission details if any
            $stmt2 = $conn->prepare("SELECT * FROM homework_submissions WHERE homework_id = :hid AND student_id = :sid");
            $stmt2->execute([':hid' => $homework_id, ':sid' => $student_id]);
            $submission = $stmt2->fetch(PDO::FETCH_ASSOC);
        }

    } catch (PDOException $e) {}
}

if (!$homework) {
    echo "<div class='p-8'><div class='bg-red-50 text-red-700 p-4 rounded-xl border border-red-100'>Homework not found or unauthorized access. <a href='index.php' class='underline'>Go back</a></div></div>";
    require_once __DIR__ . '/../includes/footer.php';
    exit;
}
?>

<main class="flex-1 overflow-x-hidden overflow-y-auto p-6 md:p-8 bg-gray-50">
    <div class="mb-6">
        <a href="index.php" class="inline-flex items-center text-sm text-gray-500 hover:text-gray-700 font-medium mb-4">
            <i class="fa-solid fa-arrow-left mr-2"></i> Back to Homework
        </a>
        <div class="flex justify-between items-start">
            <div>
                <h1 class="text-2xl font-bold text-gray-900"><?php echo htmlspecialchars($homework['title']); ?></h1>
                <p class="text-sm font-medium text-indigo-600 mt-1 uppercase tracking-wider"><?php echo htmlspecialchars($homework['subject_name']); ?></p>
            </div>
            <?php if ($submission): ?>
                <?php if ($submission['status'] === 'graded'): ?>
                    <span class="px-4 py-1.5 rounded-full text-sm font-bold bg-green-100 text-green-800 border border-green-200 shadow-sm">Graded</span>
                <?php else: ?>
                    <span class="px-4 py-1.5 rounded-full text-sm font-bold bg-blue-100 text-blue-800 border border-blue-200 shadow-sm">Submitted</span>
                <?php endif; ?>
            <?php else: ?>
                <span class="px-4 py-1.5 rounded-full text-sm font-bold bg-amber-100 text-amber-800 border border-amber-200 shadow-sm">Pending</span>
            <?php endif; ?>
        </div>
    </div>

    <?php if (isset($_SESSION['success'])): ?>
    <div class="mb-6 bg-green-50 text-green-700 p-4 rounded-xl flex items-center border border-green-100">
        <i class="fa-solid fa-check-circle mr-3 text-lg"></i>
        <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
    </div>
    <?php endif; ?>
    <?php if (isset($_SESSION['error'])): ?>
    <div class="mb-6 bg-red-50 text-red-700 p-4 rounded-xl flex items-center border border-red-100">
        <i class="fa-solid fa-triangle-exclamation mr-3 text-lg"></i>
        <?php echo $_SESSION['error']; unset($_SESSION['error']); ?>
    </div>
    <?php endif; ?>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        
        <!-- Homework Details (Left Col) -->
        <div class="lg:col-span-2 space-y-6">
            <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
                <div class="p-5 border-b border-gray-100 bg-gray-50/50 flex justify-between items-center">
                    <h3 class="font-bold text-gray-800"><i class="fa-solid fa-circle-info text-indigo-500 mr-2"></i> Instructions</h3>
                </div>
                <div class="p-6">
                    <div class="prose prose-sm max-w-none text-gray-700 mb-6">
                        <?php echo nl2br(htmlspecialchars($homework['description'])); ?>
                    </div>
                    
                    <div class="grid grid-cols-2 md:grid-cols-3 gap-4 border-t border-gray-100 pt-6 mt-6">
                        <div>
                            <p class="text-xs font-semibold text-gray-400 uppercase tracking-wider mb-1">Assigned By</p>
                            <p class="text-sm font-medium text-gray-800"><?php echo htmlspecialchars($homework['teacher_name'] ?? 'Teacher'); ?></p>
                        </div>
                        <div>
                            <p class="text-xs font-semibold text-gray-400 uppercase tracking-wider mb-1">Due Date</p>
                            <p class="text-sm font-bold text-gray-900"><?php echo date('M d, Y', strtotime($homework['due_date'])); ?></p>
                        </div>
                        <div>
                            <p class="text-xs font-semibold text-gray-400 uppercase tracking-wider mb-1">Date Assigned</p>
                            <p class="text-sm font-medium text-gray-800"><?php echo date('M d, Y', strtotime($homework['created_at'])); ?></p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Grading & Feedback Section (Only visible if graded) -->
            <?php if ($submission && $submission['status'] === 'graded'): ?>
            <div class="bg-gradient-to-br from-green-50 to-emerald-50 rounded-2xl shadow-sm border border-green-100 overflow-hidden">
                <div class="p-5 border-b border-green-100/50 flex justify-between items-center">
                    <h3 class="font-bold text-green-900"><i class="fa-solid fa-award text-emerald-500 mr-2"></i> Teacher Evaluation</h3>
                    <div class="bg-white px-3 py-1 rounded-lg shadow-sm">
                        <span class="text-xs font-bold text-gray-500 uppercase">Marks:</span>
                        <span class="text-lg font-black text-emerald-600 ml-1"><?php echo floatval($submission['marks_obtained']); ?></span>
                    </div>
                </div>
                <div class="p-6">
                    <p class="text-xs font-bold text-green-800 uppercase tracking-wider mb-2">Remarks / Feedback</p>
                    <div class="bg-white/60 p-4 rounded-xl border border-green-100 text-green-900 text-sm">
                        <?php echo !empty($submission['teacher_remarks']) ? nl2br(htmlspecialchars($submission['teacher_remarks'])) : '<span class="italic text-green-700/60">No specific remarks provided.</span>'; ?>
                    </div>
                </div>
            </div>
            <?php endif; ?>
        </div>

        <!-- Right Col: Submission Area -->
        <div class="lg:col-span-1">
            <?php if (!$submission): ?>
                <!-- Not Submitted -> Show Upload Form -->
                <div class="bg-white rounded-2xl shadow-sm border border-indigo-100 overflow-hidden relative">
                    <div class="absolute top-0 left-0 w-full h-1 bg-indigo-500"></div>
                    <div class="p-5 border-b border-gray-100">
                        <h3 class="font-bold text-gray-900"><i class="fa-solid fa-cloud-arrow-up text-indigo-500 mr-2"></i> Submit Homework</h3>
                    </div>
                    <div class="p-5 bg-indigo-50/30">
                        <form action="submit.php" method="POST" enctype="multipart/form-data" class="space-y-4">
            <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                            <input type="hidden" name="homework_id" value="<?php echo $homework['id']; ?>">
                            
                            <div>
                                <label class="block text-sm font-semibold text-gray-700 mb-2">Attach File <span class="text-red-500">*</span></label>
                                <div class="relative border-2 border-dashed border-indigo-200 rounded-xl p-6 text-center hover:bg-indigo-50 transition-colors bg-white">
                                    <input type="file" name="homework_file" required class="absolute inset-0 w-full h-full opacity-0 cursor-pointer">
                                    <i class="fa-solid fa-file-arrow-up text-3xl text-indigo-400 mb-2"></i>
                                    <p class="text-sm font-medium text-indigo-600">Click to upload file</p>
                                    <p class="text-xs text-gray-400 mt-1">PDF, DOCX, JPG, PNG (Max 5MB)</p>
                                </div>
                            </div>

                            <div>
                                <label class="block text-sm font-semibold text-gray-700 mb-2">Notes for Teacher (Optional)</label>
                                <textarea name="student_notes" rows="4" class="w-full px-3 py-2 border border-gray-200 rounded-xl focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 text-sm" placeholder="Any comments about your submission..."></textarea>
                            </div>

                            <button type="submit" class="w-full bg-indigo-600 text-white py-3 rounded-xl font-bold shadow-sm shadow-indigo-200 hover:bg-indigo-700 transition-colors">
                                Submit Work
                            </button>
                        </form>
                    </div>
                </div>
            <?php else: ?>
                <!-- Submitted -> Show Details -->
                <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
                    <div class="p-5 border-b border-gray-100 bg-gray-50 flex justify-between items-center">
                        <h3 class="font-bold text-gray-900"><i class="fa-solid fa-check-double text-blue-500 mr-2"></i> Your Submission</h3>
                    </div>
                    <div class="p-5 space-y-5">
                        
                        <div>
                            <p class="text-xs font-semibold text-gray-400 uppercase tracking-wider mb-1">Submitted On</p>
                            <p class="text-sm font-medium text-gray-900"><?php echo date('M d, Y \a\t h:i A', strtotime($submission['submitted_at'])); ?></p>
                        </div>

                        <?php if (!empty($submission['file_path'])): ?>
                        <div>
                            <p class="text-xs font-semibold text-gray-400 uppercase tracking-wider mb-2">Attached File</p>
                            <a href="<?php echo htmlspecialchars($submission['file_path']); ?>" target="_blank" class="flex items-center p-3 border border-gray-200 rounded-xl hover:bg-gray-50 transition-colors group">
                                <div class="w-10 h-10 rounded bg-blue-100 text-blue-600 flex items-center justify-center mr-3 group-hover:bg-blue-600 group-hover:text-white transition-colors">
                                    <i class="fa-solid fa-file"></i>
                                </div>
                                <div class="flex-1 min-w-0">
                                    <p class="text-sm font-medium text-gray-900 truncate">View Submission</p>
                                    <p class="text-xs text-gray-500">Click to open</p>
                                </div>
                                <i class="fa-solid fa-arrow-up-right-from-square text-gray-400"></i>
                            </a>
                        </div>
                        <?php endif; ?>

                        <?php if (!empty($submission['student_notes'])): ?>
                        <div>
                            <p class="text-xs font-semibold text-gray-400 uppercase tracking-wider mb-1">Your Notes</p>
                            <div class="bg-gray-50 p-3 rounded-lg text-sm text-gray-700 border border-gray-100">
                                <?php echo nl2br(htmlspecialchars($submission['student_notes'])); ?>
                            </div>
                        </div>
                        <?php endif; ?>

                    </div>
                </div>
            <?php endif; ?>
        </div>

    </div>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
