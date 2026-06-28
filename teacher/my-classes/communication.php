<?php
$page = 'my-classes';
$pageTitle = 'Class Communication - ShalaHub';
$topbarTitle = 'Communication Hub';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';
require_once __DIR__ . '/../../Super admin/config/database.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require_once __DIR__ . '/../../libs/PHPMailer/src/Exception.php';
require_once __DIR__ . '/../../libs/PHPMailer/src/PHPMailer.php';
require_once __DIR__ . '/../../libs/PHPMailer/src/SMTP.php';

$database = new Database();
$conn = $database->getConnection();
$class_id = $_GET['id'] ?? 0;
$school_id = $_SESSION['school_id'] ?? 0;

$students = [];
if ($conn && $class_id) {
    $stmt = $conn->prepare("
        SELECT id, CONCAT(first_name, ' ', last_name) as name, roll_no, email 
        FROM students 
        WHERE class_id = :cid AND school_id = :sid AND status = 'active'
        ORDER BY roll_no ASC
    ");
    $stmt->bindParam(':cid', $class_id);
    $stmt->bindParam(':sid', $school_id);
    $stmt->execute();
    $students = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

$success_msg = '';
$error_msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $target = $_POST['target'] ?? 'class';
    $message = $_POST['message'] ?? '';
    
    require_once __DIR__ . '/../../includes/EmailTemplate.php';
    
    if (!empty($message)) {
        $subject = ($target === 'class') ? "Class Announcement from Teacher" : "Personal Message from Teacher";
        $headers = "From: noreply@shalahub.com\r\n";
        $headers .= "Reply-To: noreply@shalahub.com\r\n";
        $headers .= "Content-Type: text/html; charset=UTF-8\r\n";

        $sent_count = 0;

        if ($target === 'class') {
            try {
                $mail = new PHPMailer(true);
                $mail->isSMTP();
                // Load SMTP config if not defined
                if (!defined('SMTP_HOST')) {
                    require_once __DIR__ . '/../../Super admin/config/smtp.php';
                }

                $mail->Host       = SMTP_HOST;
                $mail->SMTPAuth   = SMTP_AUTH;
                $mail->Username   = SMTP_USERNAME;
                $mail->Password   = SMTP_PASSWORD;
                $mail->SMTPSecure = SMTP_SECURE;
                $mail->Port       = SMTP_PORT;
                $mail->CharSet    = 'UTF-8';

                // Anti-Spam Headers
                $mail->addCustomHeader('X-Mailer', 'PHP/' . phpversion());
                $mail->addCustomHeader('X-Auto-Response-Suppress', 'All');
                $mail->addCustomHeader('Auto-Submitted', 'auto-generated');

                $mail->setFrom(SMTP_FROM_EMAIL, 'ShalaHub Teacher');
                $mail->isHTML(true);

                if (isset($_FILES['attachment']) && $_FILES['attachment']['error'] === UPLOAD_ERR_OK) {
                    $mail->addAttachment($_FILES['attachment']['tmp_name'], $_FILES['attachment']['name']);
                }

                foreach ($students as $st) {
                    if (!empty($st['email'])) {
                        $mail->clearAddresses();
                        $mail->addAddress($st['email'], $st['name']);
                        $mail->Subject = $subject;
                        
                        $contentHtml = "<p>" . nl2br(htmlspecialchars($message)) . "</p>";
                        $mail->Body = EmailTemplate::getTemplate(htmlspecialchars($st['name']), $contentHtml);
                        
                        if ($mail->send()) {
    if (function_exists('createNotificationFromEmail')) {
        $recipients = array_keys($mail->getAllRecipientAddresses());
        foreach ($recipients as $rec_email) {
            createNotificationFromEmail($rec_email, $mail->Subject, $mail->Body);
        }
    }
                            $sent_count++;
                        }
                    }
                }
            } catch (Exception $e) {
                // Ignore exception to let it continue if partial fail
            }

            if ($sent_count > 0) {
                try {
                    $logStmt = $conn->prepare("INSERT INTO email_logs (school_id, subject, message) VALUES (:sid, :subj, :msg)");
                    $logStmt->execute([
                        ':sid' => $school_id,
                        ':subj' => $subject,
                        ':msg' => "Sent to $sent_count students: " . $message
                    ]);
                } catch(PDOException $e) {}

                $success_msg = "Announcement successfully sent to $sent_count student(s)!";
            } else {
                $error_msg = "Failed to send emails or no students have valid email addresses.";
            }

        } else {
            $student_id = $_POST['student_id'] ?? '';
            $selected_email = '';
            $selected_name = '';

            foreach ($students as $st) {
                if ($st['id'] == $student_id) {
                    $selected_email = $st['email'];
                    $selected_name = $st['name'];
                    break;
                }
            }

            if (!empty($selected_email)) {
                try {
                    $mail = new PHPMailer(true);
                    $mail->isSMTP();
                    // Load SMTP config if not defined
                    if (!defined('SMTP_HOST')) {
                        require_once __DIR__ . '/../../Super admin/config/smtp.php';
                    }

                    $mail->Host       = SMTP_HOST;
                    $mail->SMTPAuth   = SMTP_AUTH;
                    $mail->Username   = SMTP_USERNAME;
                    $mail->Password   = SMTP_PASSWORD;
                    $mail->SMTPSecure = SMTP_SECURE;
                    $mail->Port       = SMTP_PORT;
                    $mail->CharSet    = 'UTF-8';

                    // Anti-Spam Headers
                    $mail->addCustomHeader('X-Mailer', 'PHP/' . phpversion());
                    $mail->addCustomHeader('X-Auto-Response-Suppress', 'All');
                    $mail->addCustomHeader('Auto-Submitted', 'auto-generated');

                    $mail->setFrom(SMTP_FROM_EMAIL, 'ShalaHub Teacher');
                    $mail->isHTML(true);

                    if (isset($_FILES['attachment']) && $_FILES['attachment']['error'] === UPLOAD_ERR_OK) {
                        $mail->addAttachment($_FILES['attachment']['tmp_name'], $_FILES['attachment']['name']);
                    }

                    $mail->addAddress($selected_email, $selected_name);
                    $mail->Subject = $subject;
                    
                    $contentHtml = "<p>" . nl2br(htmlspecialchars($message)) . "</p>";
                    $mail->Body = EmailTemplate::getTemplate(htmlspecialchars($selected_name), $contentHtml);
                    
                    if ($mail->send()) {
    if (function_exists('createNotificationFromEmail')) {
        $recipients = array_keys($mail->getAllRecipientAddresses());
        foreach ($recipients as $rec_email) {
            createNotificationFromEmail($rec_email, $mail->Subject, $mail->Body);
        }
    }
                        try {
                            $logStmt = $conn->prepare("INSERT INTO email_logs (school_id, subject, message) VALUES (:sid, :subj, :msg)");
                            $logStmt->execute([
                                ':sid' => $school_id,
                                ':subj' => $subject,
                                ':msg' => "Sent to " . $selected_name . ": " . $message
                            ]);
                        } catch(PDOException $e) {}

                        $success_msg = "Personal Message successfully sent to " . htmlspecialchars($selected_name) . "!";
                    }
                } catch (Exception $e) {
                    $error_msg = "Failed to send message: {$mail->ErrorInfo}";
                }
            } else {
                $error_msg = "Selected student does not have a valid email address.";
            }
        }
    } else {
        $error_msg = "Message cannot be empty.";
    }
}

// Fetch recent announcements
$recent_announcements = [];
if ($conn && $school_id) {
    try {
        $stmt = $conn->prepare("SELECT subject, message, sent_at FROM email_logs WHERE school_id = :sid ORDER BY sent_at DESC LIMIT 5");
        $stmt->bindParam(':sid', $school_id);
        $stmt->execute();
        $recent_announcements = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {}
}
?>

<main class="flex-1 overflow-x-hidden overflow-y-auto p-6 lg:p-8 bg-gray-50/50">
    
    <div class="mb-6 flex items-center justify-between fade-up">
        <div>
            <a href="class-details.php?id=<?php echo $class_id; ?>" class="inline-flex items-center text-sm font-medium text-gray-500 hover:text-indigo-600 mb-2 transition-colors">
                <i class="fa-solid fa-arrow-left mr-2"></i> Back to Class Details
            </a>
            <h1 class="text-2xl font-bold text-gray-900">Communication Hub</h1>
            <p class="text-sm text-gray-500 mt-1">Send messages, announcements, and notices</p>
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

    <div class="grid grid-cols-1 lg: grid-cols-1 md:grid-cols-3  gap-6 fade-up fade-up-1">
        
        <!-- Composer Form -->
        <div class="lg:col-span-2">
            <div class="panel p-6">
                <h3 class="text-lg font-bold text-gray-900 mb-4 border-b border-gray-100 pb-3">New Message / Notice</h3>
                
                <form method="POST" action="" class="space-y-5" enctype="multipart/form-data">
            <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                    
                    <!-- Target Selection -->
                    <div>
                        <label class="block text-sm font-bold text-gray-700 mb-2">Message Type</label>
                        <div class="grid  grid-cols-1 md:grid-cols-2  gap-4">
                            <label class="cursor-pointer">
                                <input type="radio" name="target" value="class" class="peer sr-only" onchange="toggleStudentSelect(false)" checked>
                                <div class="p-4 rounded-xl border border-gray-200 bg-white peer-checked:border-indigo-500 peer-checked:bg-indigo-50 peer-checked:text-indigo-700 hover:bg-gray-50 transition-all flex flex-col items-center justify-center text-center">
                                    <i class="fa-solid fa-bullhorn mb-2 text-xl text-gray-400 peer-checked:text-indigo-500"></i>
                                    <span class="text-sm font-bold">Class Announcement</span>
                                </div>
                            </label>
                            
                            <label class="cursor-pointer">
                                <input type="radio" name="target" value="personal" class="peer sr-only" onchange="toggleStudentSelect(true)">
                                <div class="p-4 rounded-xl border border-gray-200 bg-white peer-checked:border-indigo-500 peer-checked:bg-indigo-50 peer-checked:text-indigo-700 hover:bg-gray-50 transition-all flex flex-col items-center justify-center text-center">
                                    <i class="fa-solid fa-user mb-2 text-xl text-gray-400 peer-checked:text-indigo-500"></i>
                                    <span class="text-sm font-bold">Personal Message</span>
                                </div>
                            </label>
                        </div>
                    </div>

                    <!-- Specific Student Selection (Hidden by default) -->
                    <div id="student_select_div" class="hidden">
                        <label class="block text-sm font-bold text-gray-700 mb-2">Select Student</label>
                        <select name="student_id" class="w-full rounded-xl border border-gray-300 p-3 text-sm focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 outline-none transition-all bg-white">
                            <option value="">-- Select a Student --</option>
                            <?php foreach($students as $st): ?>
                                <option value="<?php echo htmlspecialchars($st['id']); ?>">Roll No: <?php echo htmlspecialchars($st['roll_no']); ?> - <?php echo htmlspecialchars($st['name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <!-- Message Body -->
                    <div>
                        <label class="block text-sm font-bold text-gray-700 mb-2">Message Content</label>
                        <textarea name="message" rows="6" required placeholder="Type your message, announcement, or notice here..." class="w-full rounded-xl border border-gray-300 p-4 text-sm focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 outline-none transition-all"></textarea>
                    </div>

                    <!-- Attachment -->
                    <div>
                        <label class="block text-sm font-bold text-gray-700 mb-2">Attachment (Optional)</label>
                        <div class="relative border-2 border-dashed border-gray-300 rounded-xl p-6 flex flex-col items-center justify-center text-center hover:bg-gray-50 transition-colors cursor-pointer" onclick="document.getElementById('attachment_input').click()">
                            <i class="fa-solid fa-cloud-arrow-up text-2xl text-indigo-400 mb-2"></i>
                            <span class="text-sm font-medium text-gray-600" id="file_name_display">Click to upload or drag and drop</span>
                            <span class="text-xs text-gray-400 mt-1">PDF, DOCX, JPG (Max 5MB)</span>
                            <input type="file" name="attachment" id="attachment_input" class="hidden" accept=".pdf,.docx,.jpg,.jpeg" onchange="document.getElementById('file_name_display').textContent = this.files[0] ? this.files[0].name : 'Click to upload or drag and drop'">
                        </div>
                    </div>

                    <div class="flex justify-end pt-4 border-t border-gray-100">
                        <button type="submit" class="px-6 py-2.5 bg-indigo-600 text-white font-bold rounded-lg hover:bg-indigo-700 shadow-sm transition-colors flex items-center">
                            <i class="fa-solid fa-paper-plane mr-2"></i> Send Message
                        </button>
                    </div>

                </form>
            </div>
        </div>

        <!-- Recent Announcements -->
        <div class="lg:col-span-1 space-y-6">
            <div class="panel">
                <div class="p-5 border-b border-gray-100 flex items-center justify-between bg-gray-50/50">
                    <h3 class="text-sm font-bold text-gray-900">Recent Announcements</h3>
                </div>
                <div class="p-5 space-y-5">
                    
                    <?php if (empty($recent_announcements)): ?>
                        <p class="text-sm text-gray-500">No recent announcements found.</p>
                    <?php else: ?>
                        <?php foreach($recent_announcements as $index => $ann): ?>
                        <div class="relative pl-6 border-l-2 <?php echo ($index == 0) ? 'border-indigo-100' : 'border-gray-100'; ?> pb-4 last:border-transparent last:pb-0">
                            <div class="absolute -left-[9px] top-0 w-4 h-4 rounded-full <?php echo ($index == 0) ? 'bg-indigo-500' : 'bg-gray-300'; ?> border-4 border-white shadow-sm"></div>
                            <p class="text-xs font-bold <?php echo ($index == 0) ? 'text-indigo-500' : 'text-gray-500'; ?> mb-1">
                                <?php echo date('M d, Y h:i A', strtotime($ann['sent_at'])); ?>
                            </p>
                            <h4 class="text-sm font-bold text-gray-900"><?php echo htmlspecialchars($ann['subject']); ?></h4>
                            <p class="text-xs text-gray-500 mt-1 line-clamp-2"><?php echo htmlspecialchars($ann['message']); ?></p>
                        </div>
                        <?php endforeach; ?>
                    <?php endif; ?>

                </div>
            </div>
        </div>

    </div>
</main>

<script>
function toggleStudentSelect(show) {
    const div = document.getElementById('student_select_div');
    if (show) {
        div.classList.remove('hidden');
    } else {
        div.classList.add('hidden');
    }
}

// Ensure proper initial state
document.addEventListener('DOMContentLoaded', () => {
    const personalRadio = document.querySelector('input[name="target"][value="personal"]');
    if (personalRadio && personalRadio.checked) {
        toggleStudentSelect(true);
    }
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>


