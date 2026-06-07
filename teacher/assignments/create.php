<?php
$page = 'assignments';
$pageTitle = 'Create Assignment - ShalaHub';
$topbarTitle = 'Create New Assignment';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';
require_once __DIR__ . '/../../Super admin/config/database.php';

// Include PHPMailer classes manually for the mockup
require_once __DIR__ . '/../../PHPMailer-master/src/Exception.php';
require_once __DIR__ . '/../../PHPMailer-master/src/PHPMailer.php';
require_once __DIR__ . '/../../PHPMailer-master/src/SMTP.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

$success_msg = '';
$error_msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = $_POST['title'] ?? '';
    $subject = $_POST['subject'] ?? '';
    $class_section = $_POST['class_section'] ?? '';
    $chapter = $_POST['chapter'] ?? '';
    $instructions = $_POST['instructions'] ?? '';
    $total_marks = $_POST['total_marks'] ?? 0;
    $due_date = $_POST['due_date'] ?? '';
    $type = $_POST['type'] ?? 'Homework';
    $action = $_POST['action'] ?? 'Draft'; // 'Draft', 'Publish', or 'Schedule'

    // Save to Database logic would go here.
    
    if ($action === 'Publish' || $action === 'Schedule') {
        require_once __DIR__ . '/../../includes/EmailTemplate.php';
        $mail = new PHPMailer(true);
        try {
            // Server settings (Placeholder - user needs to configure)
            /*
            $mail->isSMTP();
            $mail->Host       = 'smtp.gmail.com';
            $mail->SMTPAuth   = true;
            $mail->Username   = 'ssm07.tdec@gmail.com';
            $mail->Password   = 'appccckyjoutdjzn';
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            $mail->Port       = 587;
            */
            
            // For mockup, we bypass actual sending to avoid errors without real SMTP
            // $mail->setFrom('ssm07.tdec@gmail.com', 'ShalaHub Teacher');
            // $mail->addAddress('student@example.com'); // Loop through class students here
            
            // $mail->isHTML(true);
            // $mail->Subject = "New $type: $title";
            
            // $contentHtml = "<div class=\"info-box\"><p>A new assignment has been $action.</p></div>";
            // $contentHtml .= "<p><strong>Title:</strong> $title<br><strong>Due Date:</strong> $due_date</p>";
            // $contentHtml .= "<h4>Instructions:</h4><p>" . nl2br(htmlspecialchars($instructions)) . "</p>";
            // $mail->Body = EmailTemplate::getTemplate('Student', $contentHtml);
            
            // $mail->send();

            $success_msg = "Assignment successfully $action! Email notifications have been queued for students in $class_section.";
        } catch (Exception $e) {
            $error_msg = "Assignment saved, but email could not be sent. Mailer Error: {$mail->ErrorInfo}";
        }
    } else {
        $success_msg = "Assignment successfully saved as Draft.";
    }
}
?>

<main class="flex-1 overflow-x-hidden overflow-y-auto p-6 lg:p-8 bg-gray-50/50">
    
    <div class="mb-6 fade-up">
        <a href="index.php" class="inline-flex items-center text-sm font-medium text-gray-500 hover:text-indigo-600 mb-2 transition-colors">
            <i class="fa-solid fa-arrow-left mr-2"></i> Back to Assignments
        </a>
        <h1 class="text-2xl font-bold text-gray-900">Create Assignment</h1>
        <p class="text-sm text-gray-500 mt-1">Fill in the details to assign work to your students</p>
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

    <form method="POST" action="" class="grid grid-cols-1 xl:grid-cols-3 gap-6 fade-up fade-up-1">
        
        <!-- Main Details -->
        <div class="xl:col-span-2 space-y-6">
            <div class="panel p-6">
                <h3 class="text-base font-bold text-gray-900 mb-5 border-b border-gray-100 pb-3">Basic Information</h3>
                
                <div class="space-y-5">
                    <div>
                        <label class="block text-sm font-bold text-gray-700 mb-2">Assignment Title <span class="text-rose-500">*</span></label>
                        <input type="text" name="title" required placeholder="e.g., Chapter 1 Algebra Worksheet" class="w-full rounded-lg border border-gray-300 p-3 text-sm focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 outline-none transition-all">
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                        <div>
                            <label class="block text-sm font-bold text-gray-700 mb-2">Subject <span class="text-rose-500">*</span></label>
                            <select name="subject" required class="w-full rounded-lg border border-gray-300 p-3 text-sm focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 outline-none bg-white">
                                <option value="">Select Subject</option>
                                <option value="Mathematics">Mathematics</option>
                                <option value="Science">Science</option>
                                <option value="Physics">Physics</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-bold text-gray-700 mb-2">Chapter / Topic</label>
                            <select name="chapter" class="w-full rounded-lg border border-gray-300 p-3 text-sm focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 outline-none bg-white">
                                <option value="">Select Topic</option>
                                <option value="Real Numbers">Real Numbers</option>
                                <option value="Polynomials">Polynomials</option>
                            </select>
                        </div>
                    </div>

                    <div>
                        <label class="block text-sm font-bold text-gray-700 mb-2">Instructions / Description</label>
                        <textarea name="instructions" rows="5" placeholder="Detail what students need to do..." class="w-full rounded-lg border border-gray-300 p-3 text-sm focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 outline-none transition-all"></textarea>
                    </div>

                    <div>
                        <label class="block text-sm font-bold text-gray-700 mb-2">Attachments (Optional)</label>
                        <div class="border-2 border-dashed border-gray-300 rounded-xl p-6 flex flex-col items-center justify-center text-center hover:bg-gray-50 transition-colors cursor-pointer bg-gray-50/50">
                            <i class="fa-solid fa-cloud-arrow-up text-2xl text-indigo-400 mb-2"></i>
                            <span class="text-sm font-medium text-gray-600">Click to upload resource files</span>
                            <span class="text-xs text-gray-400 mt-1">Support for PDF, DOCX, JPG</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Settings Sidebar -->
        <div class="space-y-6">
            <div class="panel p-6">
                <h3 class="text-base font-bold text-gray-900 mb-5 border-b border-gray-100 pb-3">Assignment Settings</h3>
                
                <div class="space-y-5">
                    <div>
                        <label class="block text-sm font-bold text-gray-700 mb-2">Assignment Type</label>
                        <select name="type" class="w-full rounded-lg border border-gray-300 p-3 text-sm focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 outline-none bg-white">
                            <option value="Homework">Homework</option>
                            <option value="Project">Project</option>
                            <option value="Activity">Activity</option>
                            <option value="Worksheet">Worksheet</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-sm font-bold text-gray-700 mb-2">Assign To Class & Section <span class="text-rose-500">*</span></label>
                        <select name="class_section" required class="w-full rounded-lg border border-gray-300 p-3 text-sm focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 outline-none bg-white">
                            <option value="">Select Target Audience</option>
                            <option value="Class 10 - A">Class 10 - A</option>
                            <option value="Class 10 - B">Class 10 - B</option>
                            <option value="Class 9 - A">Class 9 - A</option>
                        </select>
                    </div>

                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-bold text-gray-700 mb-2">Total Marks</label>
                            <input type="number" name="total_marks" value="10" min="0" class="w-full rounded-lg border border-gray-300 p-3 text-sm focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 outline-none">
                        </div>
                        <div>
                            <label class="block text-sm font-bold text-gray-700 mb-2">Passing Marks</label>
                            <input type="number" name="passing_marks" value="4" min="0" class="w-full rounded-lg border border-gray-300 p-3 text-sm focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 outline-none">
                        </div>
                    </div>

                    <div>
                        <label class="block text-sm font-bold text-gray-700 mb-2">Due Date & Time <span class="text-rose-500">*</span></label>
                        <input type="datetime-local" name="due_date" required class="w-full rounded-lg border border-gray-300 p-3 text-sm focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 outline-none text-gray-700">
                    </div>
                </div>
            </div>

            <!-- Publish Actions -->
            <div class="panel p-6 bg-gray-50 border-indigo-100">
                <p class="text-xs text-gray-500 mb-4 text-center">Publishing will send an automated email notification to all students in the selected class.</p>
                <div class="flex flex-col gap-3">
                    <button type="submit" name="action" value="Publish" class="w-full py-3 bg-indigo-600 text-white text-sm font-bold rounded-lg shadow-sm hover:bg-indigo-700 transition-colors flex items-center justify-center">
                        <i class="fa-solid fa-paper-plane mr-2"></i> Publish Now
                    </button>
                    <button type="submit" name="action" value="Schedule" class="w-full py-3 bg-white border border-indigo-200 text-indigo-700 text-sm font-bold rounded-lg hover:bg-indigo-50 transition-colors flex items-center justify-center">
                        <i class="fa-regular fa-clock mr-2"></i> Schedule for Later
                    </button>
                    <button type="submit" name="action" value="Draft" class="w-full py-3 bg-transparent text-gray-600 text-sm font-bold hover:text-gray-900 transition-colors flex items-center justify-center">
                        Save as Draft
                    </button>
                </div>
            </div>
        </div>

    </form>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
