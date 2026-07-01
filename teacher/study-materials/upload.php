<?php
$page = 'study-materials';
$pageTitle = 'Upload Material - SchoolOS';
$topbarTitle = 'Upload Study Material';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';
require_once __DIR__ . '/../../Super admin/config/database.php';
require_once __DIR__ . '/../../includes/EmailTemplate.php';
require_once __DIR__ . '/../../PHPMailer-master/src/Exception.php';
require_once __DIR__ . '/../../PHPMailer-master/src/PHPMailer.php';
require_once __DIR__ . '/../../PHPMailer-master/src/SMTP.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

$school_id = $_SESSION['school_id'] ?? 0;
$teacher_id = $_SESSION['teacher_id'] ?? 0;

$database = new Database();
$conn = $database->getConnection();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $class_id = intval($_POST['class_id']);
    $section_id = intval($_POST['section_id']);
    $subject_id = intval($_POST['subject_id']);
    $title = trim($_POST['title']);
    $description = trim($_POST['description']);
    
    if (empty($class_id) || empty($section_id) || empty($subject_id) || empty($title) || empty($_FILES['material_file']['name'])) {
        $_SESSION['error'] = "All required fields must be filled.";
        echo "<script>window.location.href='index.php';</script>";
        exit;
    }

    $upload_dir = __DIR__ . '/../../uploads/study_materials/';
    if (!is_dir($upload_dir)) {
        mkdir($upload_dir, 0755, true);
    }

    $file_extension = strtolower(pathinfo($_FILES['material_file']['name'], PATHINFO_EXTENSION));
    $file_size = $_FILES['material_file']['size'];
    $max_size = 10 * 1024 * 1024; // 10MB

    if ($file_size > $max_size) {
        $_SESSION['error'] = "File size exceeds the 10MB limit.";
        echo "<script>window.location.href='index.php';</script>";
        exit;
    }

    $file_name = time() . '_' . uniqid() . '.' . $file_extension;
    $target_file = $upload_dir . $file_name;

    if (move_uploaded_file($_FILES['material_file']['tmp_name'], $target_file)) {
        try {
            // Ensure table schema is correct
            $col_check = $conn->query("SHOW COLUMNS FROM study_materials LIKE 'school_id'");
            if ($col_check && $col_check->rowCount() === 0) {
                $conn->exec("DROP TABLE IF EXISTS study_materials");
                $conn->exec("CREATE TABLE `study_materials` (
                    `id` int(11) NOT NULL AUTO_INCREMENT,
                    `school_id` int(11) NOT NULL,
                    `teacher_id` int(11) NOT NULL,
                    `class_id` int(11) NOT NULL,
                    `section_id` int(11) NOT NULL,
                    `subject_id` int(11) NOT NULL,
                    `title` varchar(255) NOT NULL,
                    `description` text,
                    `file_path` varchar(255) NOT NULL,
                    `file_type` varchar(50) DEFAULT NULL,
                    `uploaded_at` timestamp DEFAULT CURRENT_TIMESTAMP,
                    PRIMARY KEY (`id`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");
            }

            $conn->beginTransaction();

            $stmt = $conn->prepare("
                INSERT INTO study_materials (school_id, teacher_id, class_id, section_id, subject_id, title, description, file_path, file_type) 
                VALUES (:sid, :tid, :cid, :secid, :subid, :title, :desc, :fpath, :ftype)
            ");
            $stmt->execute([
                ':sid' => $school_id,
                ':tid' => $teacher_id,
                ':cid' => $class_id,
                ':secid' => $section_id,
                ':subid' => $subject_id,
                ':title' => $title,
                ':desc' => $description,
                ':fpath' => $file_name,
                ':ftype' => $file_extension
            ]);

            // Fetch subject and class names for email
            $stmt_info = $conn->prepare("SELECT subject_name FROM subjects WHERE id = :subid");
            $stmt_info->execute([':subid' => $subject_id]);
            $subject_name = $stmt_info->fetchColumn();

            // Send Emails to Students
            $stmt_stu = $conn->prepare("SELECT email, first_name, last_name FROM students WHERE class_id = :cid AND section_id = :secid AND status = 'active'");
            $stmt_stu->execute([':cid' => $class_id, ':secid' => $section_id]);
            $students = $stmt_stu->fetchAll(PDO::FETCH_ASSOC);

            if (!empty($students)) {
                // Load SMTP config if not defined
                if (!defined('SMTP_HOST')) {
                    require_once __DIR__ . '/../../Super admin/config/smtp.php';
                }

                $mail = new PHPMailer(true);
                $mail->isSMTP();
                $mail->Host = SMTP_HOST;
                $mail->SMTPAuth = SMTP_AUTH;
                $mail->Username = SMTP_USERNAME;
                $mail->Password = SMTP_PASSWORD;
                $mail->SMTPSecure = SMTP_SECURE;
                $mail->Port = SMTP_PORT;
                $mail->CharSet = 'UTF-8';

                // Anti-Spam Headers
                $mail->addCustomHeader('X-Mailer', 'PHP/' . phpversion());
                $mail->addCustomHeader('X-Auto-Response-Suppress', 'All');
                $mail->addCustomHeader('Auto-Submitted', 'auto-generated');

                $schoolName = isset($_SESSION['school_name']) ? $_SESSION['school_name'] : 'School Administration';
                $mail->setFrom(SMTP_FROM_EMAIL, $schoolName);
                $mail->isHTML(true);
                $mail->Subject = "New Study Material Uploaded: " . $subject_name;

                $emailTemplate = new EmailTemplate();

                foreach ($students as $student) {
                    if (empty($student['email'])) continue;
                    
                    try {
                        $mail->clearAddresses();
                        $mail->addAddress($student['email'], $student['first_name'] . ' ' . $student['last_name']);

                        $studentName = $student['first_name'] . ' ' . $student['last_name'];
                        
                        $contentHtml = "
                            <p style='color:#555;font-size:15px;line-height:1.6;'>A new study material for <strong>" . htmlspecialchars($subject_name) . "</strong> has been uploaded to your portal.</p>
                            <div style='background-color:#f8fafc;padding:20px;border-radius:8px;margin:20px 0;border-left:4px solid #4f46e5;'>
                                <p style='margin:0 0 10px 0;font-size:16px;'><strong>Title:</strong> " . htmlspecialchars($title) . "</p>
                                <p style='margin:0;color:#666;font-size:14px;'><strong>Description:</strong> " . htmlspecialchars($description) . "</p>
                            </div>
                            <p style='color:#555;font-size:15px;line-height:1.6;'>Please log in to your student portal to download and review the material.</p>
                            <div style='text-align:center;margin-top:30px;'>
                                <a href='http://localhost/schoolos/student/login.php' style='display:inline-block;padding:12px 25px;background-color:#4f46e5;color:#ffffff;text-decoration:none;border-radius:6px;font-weight:bold;'>View Study Material</a>
                            </div>
                        ";

                        $mail->Body = EmailTemplate::getTemplate($studentName, $contentHtml);
                        $mail->send();
if (function_exists('createNotificationFromEmail')) {
    $recipients = array_keys($mail->getAllRecipientAddresses());
    foreach ($recipients as $rec_email) {
        createNotificationFromEmail($rec_email, $mail->Subject, $mail->Body);
    }
}
                    } catch (Exception $e) {}
                }
            }

            $conn->commit();
            $_SESSION['message'] = "Study material uploaded and students notified successfully!";

        } catch (Exception $e) {
            $conn->rollBack();
            $_SESSION['error'] = "Database error: " . $e->getMessage();
        }
    } else {
        $_SESSION['error'] = "Failed to upload file.";
    }
    echo "<script>window.location.href='index.php';</script>";
    exit;
}

// Fetch classes assigned to teacher
$classes = [];
$subjects = [];
if ($conn) {
    $stmt_cls = $conn->prepare("
        SELECT DISTINCT c.id as class_id, c.class_name, s.id as section_id, s.section_name 
        FROM classes c
        LEFT JOIN sections s ON s.class_id = c.id
        LEFT JOIN class_teachers ct ON c.id = ct.class_id AND ct.teacher_id = :tid
        WHERE c.school_id = :sid AND (
            ct.teacher_id IS NOT NULL OR 
            EXISTS (SELECT 1 FROM teacher_subjects ts WHERE ts.teacher_id = :tid2 AND ts.class_id = c.id)
        )
    ");
    $stmt_cls->execute([':tid' => $teacher_id, ':sid' => $school_id, ':tid2' => $teacher_id]);
    $classes = $stmt_cls->fetchAll(PDO::FETCH_ASSOC);

    $stmt_sub = $conn->prepare("
        SELECT DISTINCT sub.id, sub.subject_name 
        FROM teacher_subjects ts
        JOIN subjects sub ON ts.subject_id = sub.id
        WHERE ts.teacher_id = :tid
    ");
    $stmt_sub->execute([':tid' => $teacher_id]);
    $subjects = $stmt_sub->fetchAll(PDO::FETCH_ASSOC);
}
?>

<main class="flex-1 overflow-x-hidden overflow-y-auto p-6 lg:p-8 bg-gray-50/50">
    <div class="mb-6 fade-up">
        <a href="index.php" class="inline-flex items-center text-sm font-medium text-gray-500 hover:text-indigo-600 mb-2 transition-colors">
            <i class="fa-solid fa-arrow-left mr-2"></i> Back to Materials
        </a>
        <h1 class="text-2xl font-bold text-gray-900">Upload Study Material</h1>
        <p class="text-sm text-gray-500 mt-1">Upload files and notify your students instantly.</p>
    </div>

    <div class="max-w-3xl">
        <form action="" method="POST" enctype="multipart/form-data" class="panel p-6 sm:p-8 border border-gray-100 shadow-sm rounded-2xl bg-white fade-up fade-up-1">
            <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
            
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
                <div>
                    <label class="block text-sm font-bold text-gray-700 mb-2">Select Class & Section <span class="text-rose-500">*</span></label>
                    <select name="class_section" id="class_section" class="w-full rounded-lg border border-gray-300 p-3 text-sm focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 outline-none transition-shadow" required onchange="updateClassSection()">
                        <option value="">-- Choose Class & Section --</option>
                        <?php foreach ($classes as $cls): ?>
                            <option value="<?php echo $cls['class_id'] . '-' . ($cls['section_id'] ?: '0'); ?>">
                                <?php echo htmlspecialchars($cls['class_name'] . ($cls['section_name'] ? ' - ' . $cls['section_name'] : ' - All Sections')); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <input type="hidden" name="class_id" id="hidden_class_id">
                    <input type="hidden" name="section_id" id="hidden_section_id">
                </div>
                
                <div>
                    <label class="block text-sm font-bold text-gray-700 mb-2">Select Subject <span class="text-rose-500">*</span></label>
                    <select name="subject_id" class="w-full rounded-lg border border-gray-300 p-3 text-sm focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 outline-none transition-shadow" required>
                        <option value="">-- Choose Subject --</option>
                        <?php foreach ($subjects as $sub): ?>
                            <option value="<?php echo $sub['id']; ?>">
                                <?php echo htmlspecialchars($sub['subject_name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="mb-6">
                <label class="block text-sm font-bold text-gray-700 mb-2">Material Title <span class="text-rose-500">*</span></label>
                <input type="text" name="title" required placeholder="e.g. Chapter 1 Notes: Introduction to Physics" class="w-full rounded-lg border border-gray-300 p-3 text-sm focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 outline-none transition-shadow">
            </div>

            <div class="mb-6">
                <label class="block text-sm font-bold text-gray-700 mb-2">Description / Instructions</label>
                <textarea name="description" rows="3" placeholder="Add any details or instructions about this material..." class="w-full rounded-lg border border-gray-300 p-3 text-sm focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 outline-none transition-shadow"></textarea>
            </div>

            <div class="mb-8">
                <label class="block text-sm font-bold text-gray-700 mb-2">File Upload <span class="text-rose-500">*</span></label>
                <div class="mt-1 flex justify-center px-6 pt-5 pb-6 border-2 border-gray-300 border-dashed rounded-xl hover:border-indigo-500 transition-colors bg-gray-50/50">
                    <div class="space-y-1 text-center">
                        <i class="fa-solid fa-cloud-arrow-up text-4xl text-gray-400 mb-3"></i>
                        <div class="flex text-sm text-gray-600 justify-center">
                            <label for="file-upload" class="relative cursor-pointer bg-white rounded-md font-medium text-indigo-600 hover:text-indigo-500 focus-within:outline-none focus-within:ring-2 focus-within:ring-offset-2 focus-within:ring-indigo-500 px-2 py-1">
                                <span>Upload a file</span>
                                <input id="file-upload" name="material_file" type="file" class="sr-only" required onchange="document.getElementById('file-name').textContent = this.files[0].name">
                            </label>
                        </div>
                        <p id="file-name" class="text-xs text-gray-500 mt-2">PDF, DOC, PPT, XLS, ZIP, or Image files allowed.</p>
                    </div>
                </div>
            </div>

            <div class="pt-5 border-t border-gray-100 flex items-center justify-end">
                <button type="submit" class="px-6 py-3 bg-indigo-600 text-white text-sm font-bold rounded-lg shadow-sm hover:bg-indigo-700 transition-colors flex items-center">
                    <i class="fa-solid fa-paper-plane mr-2"></i> Upload & Notify Students
                </button>
            </div>
        </form>
    </div>
</main>

<script>
function updateClassSection() {
    const val = document.getElementById('class_section').value;
    if(val) {
        const parts = val.split('-');
        document.getElementById('hidden_class_id').value = parts[0];
        document.getElementById('hidden_section_id').value = parts[1];
    } else {
        document.getElementById('hidden_class_id').value = '';
        document.getElementById('hidden_section_id').value = '';
    }
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
