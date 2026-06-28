<?php
$page = 'complaints';
$pageTitle = 'File Complaint - Teacher Portal';
$topbarTitle = 'File Complaint';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';
require_once __DIR__ . '/../../Super admin/config/database.php';
// Include PHPMailer
require_once __DIR__ . '/../../PHPMailer-master/src/Exception.php';
require_once __DIR__ . '/../../PHPMailer-master/src/PHPMailer.php';
require_once __DIR__ . '/../../PHPMailer-master/src/SMTP.php';
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

$teacher_id = $_SESSION['teacher_id'] ?? 0;
$school_id = $_SESSION['school_id'] ?? 0;

$database = new Database();
$conn = $database->getConnection();

$classes = [];
if ($conn) {
    try {
        $stmt = $conn->prepare("SELECT id, class_name FROM classes WHERE school_id = :school_id ORDER BY class_name ASC");
        $stmt->execute([':school_id' => $school_id]);
        $classes = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch(PDOException $e) {}
}

$selected_class_id = $_GET['class_id'] ?? '';
$students = [];

if ($conn && $selected_class_id) {
    try {
        $stmt = $conn->prepare("SELECT id, first_name, last_name, admission_no, email FROM students WHERE school_id = :school_id AND class_id = :class_id AND status = 'active' ORDER BY first_name ASC");
        $stmt->execute([':school_id' => $school_id, ':class_id' => $selected_class_id]);
        $students = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch(PDOException $e) {}
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_complaint'])) {
    $student_id = $_POST['student_id'] ?? 0;
    $subject = trim($_POST['subject'] ?? '');
    $description = trim($_POST['description'] ?? '');
    
    if ($student_id && !empty($subject) && !empty($description)) {
        try {
            // Save to DB
            $stmt = $conn->prepare("INSERT INTO student_complaints (school_id, teacher_id, student_id, subject, description) VALUES (:school_id, :teacher_id, :student_id, :subject, :description)");
            $stmt->execute([
                ':school_id' => $school_id,
                ':teacher_id' => $teacher_id,
                ':student_id' => $student_id,
                ':subject' => $subject,
                ':description' => $description
            ]);
            
            // Get Student Email
            $emailStmt = $conn->prepare("SELECT email, first_name, last_name FROM students WHERE id = :id");
            $emailStmt->execute([':id' => $student_id]);
            $student_data = $emailStmt->fetch(PDO::FETCH_ASSOC);
            
            // Get Teacher Name
            $teacher_name = $_SESSION['teacher_name'] ?? 'A Teacher';
            
            // Send Email
            if (!empty($student_data['email'])) {
                // Load SMTP config if not defined
                if (!defined('SMTP_HOST')) {
                    require_once __DIR__ . '/../../Super admin/config/smtp.php';
                }
                
                $mail = new PHPMailer(true);
                try {
                    $mail->isSMTP();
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
                    
                    $mail->isHTML(true);
                    $mail->setFrom(SMTP_FROM_EMAIL, 'Shalahub School System');
                    $mail->addAddress($student_data['email'], $student_data['first_name'] . ' ' . $student_data['last_name']);
                    
                    $mail->Subject = "Disciplinary Notice: " . $subject;
                    $mail->Body    = "
                        <h3>Disciplinary Notice / Complaint</h3>
                        <p>Dear {$student_data['first_name']},</p>
                        <p>A new complaint has been filed against you by <strong>{$teacher_name}</strong>.</p>
                        <p><strong>Subject:</strong> {$subject}</p>
                        <p><strong>Description:</strong><br/>" . nl2br(htmlspecialchars($description)) . "</p>
                        <p>Please log in to your Student Portal to view this and address it immediately.</p>
                        <br/>
                        <p>Regards,<br/>School Administration</p>
                    ";
                    
                    // We catch exceptions to prevent breaking if SMTP isn't configured locally
                    @$mail->send();
if (function_exists('createNotificationFromEmail')) {
    $recipients = array_keys($mail->getAllRecipientAddresses());
    foreach ($recipients as $rec_email) {
        createNotificationFromEmail($rec_email, $mail->Subject, $mail->Body);
    }
}
if (function_exists('createNotificationFromEmail')) {
    $recipients = array_keys($mail->getAllRecipientAddresses());
    foreach ($recipients as $rec_email) {
        createNotificationFromEmail($rec_email, $mail->Subject, $mail->Body);
    }
}
                } catch (Exception $e) {
                    // Email failed to send, but we still logged the complaint
                }
            }
            
            $_SESSION['success'] = "Complaint filed successfully.";
            echo "<script>window.location.href='index.php';</script>";
            exit;
            
        } catch(PDOException $e) {
            $error = "Failed to file complaint. Database error.";
        }
    } else {
        $error = "Please fill in all required fields.";
    }
}
?>

<main class="flex-1 overflow-x-hidden overflow-y-auto bg-gray-50 p-6">
    <div class="max-w-4xl mx-auto">
        <div class="flex items-center mb-6">
            <a href="index.php" class="text-gray-500 hover:text-indigo-600 transition-colors mr-3">
                <i class="fa-solid fa-arrow-left"></i>
            </a>
            <div>
                <h1 class="text-2xl font-bold text-gray-900">File a Complaint</h1>
                <p class="text-sm text-gray-500 mt-1">Submit a disciplinary report against a student</p>
            </div>
        </div>

        <?php if (isset($error)): ?>
            <div class="mb-6 bg-red-50 text-red-700 p-4 rounded-xl flex items-center border border-red-100">
                <i class="fa-solid fa-circle-exclamation mr-3"></i>
                <?php echo $error; ?>
            </div>
        <?php endif; ?>

        <!-- Class Selection Form -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 mb-6">
            <h2 class="text-lg font-bold text-gray-800 mb-4">Select Student</h2>
            <form action="create.php" method="GET" class="flex flex-col md:flex-row gap-4 items-end">
                <div class="flex-1">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Class *</label>
                    <select name="class_id" required class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-indigo-500 focus:border-indigo-500">
                        <option value="">-- Choose Class --</option>
                        <?php foreach($classes as $cls): ?>
                            <option value="<?php echo $cls['id']; ?>" <?php echo $selected_class_id == $cls['id'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($cls['class_name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <button type="submit" class="bg-gray-900 text-white px-6 py-2 rounded-lg font-medium hover:bg-black transition-colors shadow-sm">
                    Load Students
                </button>
            </form>
        </div>

        <?php if ($selected_class_id): ?>
        <form action="create.php?class_id=<?php echo htmlspecialchars($selected_class_id); ?>" method="POST" class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
            <div class="p-6">
                
                <div class="mb-5">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Student *</label>
                    <select name="student_id" required class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-indigo-500 focus:border-indigo-500">
                        <option value="">-- Select Student --</option>
                        <?php foreach($students as $std): ?>
                            <option value="<?php echo $std['id']; ?>">
                                <?php echo htmlspecialchars($std['first_name'] . ' ' . $std['last_name'] . ' (' . ($std['admission_no'] ?: 'No Adm No') . ')'); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <?php if(empty($students)): ?>
                        <p class="text-xs text-red-500 mt-1">No active students found in this class.</p>
                    <?php endif; ?>
                </div>

                <div class="mb-5">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Complaint Subject *</label>
                    <input type="text" name="subject" required placeholder="E.g., Disruptive Behavior, Homework Not Submitted" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-indigo-500 focus:border-indigo-500">
                </div>

                <div class="mb-5">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Complaint Description *</label>
                    <textarea name="description" required rows="5" placeholder="Provide detailed information about the incident or issue..." class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-indigo-500 focus:border-indigo-500"></textarea>
                    <p class="text-xs text-gray-500 mt-1">This description will be visible to the student and sent to their registered email address.</p>
                </div>

            </div>
            <div class="bg-gray-50 px-6 py-4 border-t border-gray-100 flex justify-end">
                <a href="index.php" class="px-6 py-2 border border-gray-300 rounded-lg text-gray-700 font-medium hover:bg-gray-100 transition-colors mr-3">Cancel</a>
                <button type="submit" name="submit_complaint" class="bg-red-600 text-white px-6 py-2 rounded-lg font-medium hover:bg-red-700 transition-colors shadow-sm">
                    File Complaint
                </button>
            </div>
        </form>
        <?php endif; ?>

    </div>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
