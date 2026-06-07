<?php
$page = 'assignments';
$pageTitle = 'Evaluate Assignment - ShalaHub';
$topbarTitle = 'Enter Marks & Results';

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

$assignment_id = $_GET['id'] ?? 1;

// Mock Data
$assignment = [
    'title' => 'Quadratic Equations Worksheet',
    'subject' => 'Mathematics',
    'class' => 'Class 10 - A',
    'total_marks' => 20,
    'passing_marks' => 8
];

$students = [
    ['id' => 101, 'roll_no' => '1', 'name' => 'Aarav Patel', 'status' => 'Submitted', 'marks_obtained' => 18, 'email' => 'aarav@example.com'],
    ['id' => 102, 'roll_no' => '2', 'name' => 'Diya Sharma', 'status' => 'Submitted', 'marks_obtained' => 20, 'email' => 'diya@example.com'],
    ['id' => 103, 'roll_no' => '3', 'name' => 'Rohan Singh', 'status' => 'Late', 'marks_obtained' => 12, 'email' => 'rohan@example.com'],
    ['id' => 104, 'roll_no' => '4', 'name' => 'Kavya Gupta', 'status' => 'Not Submitted', 'marks_obtained' => null, 'email' => 'kavya@example.com'],
];

$success_msg = '';
$error_msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    // Save Marks logic would go here
    if ($action === 'Save') {
        $success_msg = "Marks successfully saved!";
    }
    
    // Publish Results & Send Email
    if ($action === 'Publish') {
        require_once __DIR__ . '/../../includes/EmailTemplate.php';
        $mail = new PHPMailer(true);
        try {
            // Server settings (Placeholder)
            /*
            $mail->isSMTP();
            $mail->Host       = 'smtp.gmail.com';
            $mail->SMTPAuth   = true;
            $mail->Username   = 'ssm07.tdec@gmail.com';
            $mail->Password   = 'appccckyjoutdjzn';
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            $mail->Port       = 587;
            */
            
            // Loop through students to send emails
            foreach ($students as $student) {
                if ($student['status'] !== 'Not Submitted') {
                    // $mail->clearAddresses();
                    // $mail->addAddress($student['email']);
                    // $mail->Subject = "Result: " . $assignment['title'];
                    
                    // $contentHtml = "<div class=\"info-box\"><p>Your assignment has been graded.</p></div>";
                    // $contentHtml .= "<p><strong>Assignment:</strong> {$assignment['title']}</p>";
                    // $contentHtml .= "<h3>Your Score: <span style=\"color: #4f46e5;\">{$student['marks_obtained']}</span> / {$assignment['total_marks']}</h3>";
                    
                    // $mail->Body = EmailTemplate::getTemplate($student['name'], $contentHtml);
                    // $mail->send();
                }
            }

            $success_msg = "Results Published! Email reports successfully sent to all students who submitted.";
        } catch (Exception $e) {
            $error_msg = "Marks saved, but email dispatch failed. Error: {$mail->ErrorInfo}";
        }
    }
}

// Calculate Report stats
$submitted_count = 3;
$avg_marks = 16.6;
$highest = 20;
?>

<main class="flex-1 overflow-x-hidden overflow-y-auto p-6 lg:p-8 bg-gray-50/50">
    
    <div class="mb-6 fade-up">
        <a href="index.php" class="inline-flex items-center text-sm font-medium text-gray-500 hover:text-indigo-600 mb-2 transition-colors">
            <i class="fa-solid fa-arrow-left mr-2"></i> Back to Assignments
        </a>
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold text-gray-900">Evaluate: <?php echo htmlspecialchars($assignment['title']); ?></h1>
                <p class="text-sm text-gray-500 mt-1"><?php echo htmlspecialchars($assignment['subject']); ?> &bull; <?php echo htmlspecialchars($assignment['class']); ?></p>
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

    <!-- Result Report Summary -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-6 fade-up fade-up-1">
        <div class="panel p-5 flex items-center gap-4">
            <div class="w-12 h-12 rounded-xl bg-indigo-50 text-indigo-500 flex items-center justify-center">
                <i class="fa-solid fa-file-signature text-xl"></i>
            </div>
            <div>
                <p class="text-xs font-bold text-gray-400 uppercase">Submissions</p>
                <h3 class="text-xl font-bold text-gray-900 mt-1"><?php echo $submitted_count; ?> <span class="text-sm text-gray-400 font-normal">/ 4</span></h3>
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
        <div class="p-5 border-b border-gray-100 flex items-center justify-between bg-white">
            <h3 class="text-lg font-bold text-gray-900">Enter Student Marks</h3>
            <div class="flex gap-3">
                <button type="submit" name="action" value="Save" class="px-4 py-2 bg-white border border-gray-200 text-gray-700 text-sm font-bold rounded-lg hover:bg-gray-50 transition-colors">
                    Save Draft
                </button>
                <button type="submit" name="action" value="Publish" class="px-4 py-2 bg-indigo-600 text-white text-sm font-bold rounded-lg shadow-sm hover:bg-indigo-700 transition-colors flex items-center">
                    <i class="fa-solid fa-paper-plane mr-2"></i> Publish & Email Results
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
                        <th class="px-6 py-4 text-xs font-bold text-gray-500 uppercase tracking-wider w-48 text-right">Marks Obtained</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <?php foreach($students as $student): ?>
                    <tr class="hover:bg-gray-50/50 transition-colors">
                        <td class="px-6 py-4 font-semibold text-gray-600"><?php echo htmlspecialchars($student['roll_no']); ?></td>
                        <td class="px-6 py-4 font-bold text-gray-900"><?php echo htmlspecialchars($student['name']); ?></td>
                        <td class="px-6 py-4">
                            <?php 
                                if($student['status'] == 'Submitted') $badge = 'bg-emerald-100 text-emerald-700';
                                else if($student['status'] == 'Late') $badge = 'bg-amber-100 text-amber-700';
                                else $badge = 'bg-rose-100 text-rose-700';
                            ?>
                            <span class="px-2.5 py-1 text-xs font-bold rounded-md <?php echo $badge; ?>">
                                <?php echo htmlspecialchars($student['status']); ?>
                            </span>
                        </td>
                        <td class="px-6 py-4 text-right">
                            <div class="flex items-center justify-end gap-2">
                                <input type="number" name="marks[<?php echo $student['id']; ?>]" 
                                       value="<?php echo htmlspecialchars($student['marks_obtained']); ?>" 
                                       <?php echo $student['status'] == 'Not Submitted' ? 'disabled' : ''; ?>
                                       class="w-20 rounded-md border border-gray-300 p-2 text-center text-sm focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 outline-none <?php echo $student['status'] == 'Not Submitted' ? 'bg-gray-100' : 'bg-white'; ?>">
                                <span class="text-sm font-bold text-gray-400">/ <?php echo $assignment['total_marks']; ?></span>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </form>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
