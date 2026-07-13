<?php
ob_start();
$page = 'attendance';
$pageTitle = 'Student Attendance - Schoolos';
$topbarTitle = 'Student Attendance Entry';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';
require_once __DIR__ . '/../../Super admin/config/database.php';
require_once __DIR__ . '/../../PHPMailer-master/src/Exception.php';
require_once __DIR__ . '/../../PHPMailer-master/src/PHPMailer.php';
require_once __DIR__ . '/../../PHPMailer-master/src/SMTP.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

$database = new Database();
$conn = $database->getConnection();
$school_id = $_SESSION['school_id'] ?? 0;
$schoolName = $_SESSION['school_name'] ?? 'School';

$date = $_GET['date'] ?? date('Y-m-d');
$class_id = $_GET['class_id'] ?? '';
$section_id = $_GET['section_id'] ?? '';

// Fetch Classes
$classes = [];
if ($conn) {
    $stmt = $conn->prepare("SELECT id, class_name FROM classes WHERE school_id = :sid ORDER BY class_name ASC");
    $stmt->execute([':sid' => $school_id]);
    $classes = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Fetch Sections if Class is selected
$sections = [];
if ($class_id) {
    $stmt = $conn->prepare("SELECT id, section_name FROM sections WHERE class_id = :cid ORDER BY section_name ASC");
    $stmt->execute([':cid' => $class_id]);
    $sections = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Handle POST request to save attendance
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_attendance'])) {
    $post_date = $_POST['date'];
    $post_class_id = $_POST['class_id'];
    $post_section_id = $_POST['section_id'];
    $attendance_data = $_POST['attendance'] ?? []; // student_id => status

    $successCount = 0;
    $mailErrors = 0;

    foreach ($attendance_data as $std_id => $status) {
        // Check if record exists
        $stmt = $conn->prepare("SELECT id, status FROM attendance_students WHERE student_id = :std_id AND attendance_date = :dt");
        $stmt->execute([':std_id' => $std_id, ':dt' => $post_date]);
        $existing = $stmt->fetch(PDO::FETCH_ASSOC);

        $stmt = $conn->prepare("INSERT INTO attendance_students (student_id, attendance_date, status) VALUES (:std_id, :dt, :status) ON DUPLICATE KEY UPDATE status = :status_update");
        $stmt->execute([':std_id' => $std_id, ':dt' => $post_date, ':status' => $status, ':status_update' => $status]);
        
        // If marked Absent, check if it was already absent today so we don't spam emails
        // Wait, to avoid spamming we can check if they were already absent in the session data, or just fetch the current state before updating.
        $was_absent = false;
        // TEMPORARY: Bypassed duplicate check so user can test emails easily.
        // if (is_array($existing) && isset($existing['status']) && $existing['status'] === 'Absent') {
        //     $was_absent = true;
        // }

        if ($status === 'Absent' && !$was_absent) {
                file_put_contents('debug_mail.txt', date('Y-m-d H:i:s') . " - Processing Absent for ID $std_id\n", FILE_APPEND);
                $stmt = $conn->prepare("SELECT first_name, last_name, parent_name, email FROM students WHERE id = :id");
                $stmt->execute([':id' => $std_id]);
                $student = $stmt->fetch(PDO::FETCH_ASSOC);

                if ($student && !empty($student['email'])) {
                    file_put_contents('debug_mail.txt', date('Y-m-d H:i:s') . " - Student has email: " . $student['email'] . "\n", FILE_APPEND);
                    $mail = new PHPMailer(true);
                    try {
                        $mail->isSMTP();
                        $mail->Host       = 'smtp.gmail.com'; 
                        $mail->SMTPAuth   = true;
                        $mail->Username = 'ssm07.tdec@gmail.com'; 
                        $mail->Password = 'wnkwpzzrukmcgoxw'; 
                        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
                        $mail->Port       = 587;

                        $mail->setFrom('ssm07.tdec@gmail.com', 'SchoolOS Attendance');
                        $mail->addAddress($student['email'], $student['parent_name'] ?? 'Parent');

                        $mail->isHTML(true);
                        $mail->Subject = 'Absent Alert: ' . $student['first_name'] . ' ' . $student['last_name'];
                        
                        require_once __DIR__ . '/../../includes/EmailTemplate.php';
                        
                        $formattedDate = date('d M, Y', strtotime($post_date));
                        
                        $contentHtml = "<div class=\"alert-box\"><p>Attendance Alert</p></div>";
                        $contentHtml .= "<p>This is to inform you that your child, <strong>" . htmlspecialchars($student['first_name'] . ' ' . $student['last_name']) . "</strong>, was marked <strong>Absent</strong> today (<strong>{$formattedDate}</strong>).</p>";
                        $contentHtml .= "<p>If you have any questions or concerns, please contact the school office.</p>";
                        
                        $mail->Body = EmailTemplate::getTemplate(htmlspecialchars($student['parent_name'] ?? 'Parent'), $contentHtml);
                        $mail->send();
                        file_put_contents('debug_mail.txt', date('Y-m-d H:i:s') . " - Mail sent successfully to " . $student['email'] . "\n", FILE_APPEND);
if (!function_exists('createNotificationFromEmail')) {
    $smtp_path = $_SERVER['DOCUMENT_ROOT'] . '/schoolos/Super admin/config/smtp.php';
    if (file_exists($smtp_path)) require_once $smtp_path;
}
if (function_exists('createNotificationFromEmail')) {
    $recipients = array_keys($mail->getAllRecipientAddresses());
    foreach ($recipients as $rec_email) {
        createNotificationFromEmail($rec_email, $mail->Subject, $mail->Body);
    }
}
                    } catch (Exception $e) {
                        $mailErrors++;
                        file_put_contents('debug_mail.txt', date('Y-m-d H:i:s') . " - Mail ERROR: " . $mail->ErrorInfo . " | " . $e->getMessage() . "\n", FILE_APPEND);
                        error_log("PHPMailer Error (Student ID: $std_id): " . $mail->ErrorInfo);
                        error_log("Exception: " . $e->getMessage());
                    }
                }
            }
        $successCount++;
    }

    $_SESSION['success'] = "Attendance saved successfully for $successCount students." . ($mailErrors > 0 ? " ($mailErrors email alerts failed)." : "");
    header("Location: student-attendance.php?date=$post_date&class_id=$post_class_id&section_id=$post_section_id");
    exit;
}

// Fetch Students if Class & Section selected
$students = [];
$attendance_map = [];
if ($class_id && $section_id) {
    // Get students
    $stmt = $conn->prepare("SELECT id, admission_no, first_name, last_name, roll_no, photo FROM students WHERE school_id = :sid AND class_id = :cid AND section_id = :secid AND status = 'active' ORDER BY first_name ASC");
    $stmt->execute([':sid' => $school_id, ':cid' => $class_id, ':secid' => $section_id]);
    $students = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Get existing attendance for this date
    $stmt = $conn->prepare("SELECT student_id, status FROM attendance_students WHERE attendance_date = :dt");
    $stmt->execute([':dt' => $date]);
    $records = $stmt->fetchAll(PDO::FETCH_ASSOC);
    foreach ($records as $r) {
        $attendance_map[$r['student_id']] = $r['status'];
    }
}
?>

<main class="flex-1 overflow-x-hidden overflow-y-auto bg-gray-50 p-6">
    <div class="max-w-6xl mx-auto">
        <div class="flex flex-col md:flex-row justify-between items-center mb-6">
            <div>
                <h1 class="text-2xl font-bold text-gray-900">Student Attendance Entry</h1>
                <p class="text-sm text-gray-500 mt-1">Mark daily attendance and automatically notify parents of absentees.</p>
            </div>
            <div class="mt-4 md:mt-0 flex gap-3">
                <a href="reports.php" class="bg-white text-gray-700 px-4 py-2 rounded-lg font-medium border border-gray-200 hover:bg-gray-50 transition-colors shadow-sm flex items-center">
                    <i class="fa-solid fa-chart-pie mr-2 text-blue-500"></i> View Reports
                </a>
                <a href="monthly-summary.php" class="bg-white text-gray-700 px-4 py-2 rounded-lg font-medium border border-gray-200 hover:bg-gray-50 transition-colors shadow-sm flex items-center">
                    <i class="fa-regular fa-calendar-days mr-2 text-blue-500"></i> Monthly Summary
                </a>
            </div>
        </div>

        <?php if (isset($_SESSION['success'])): ?>
            <div class="bg-green-50 border-l-4 border-green-500 text-green-700 p-4 mb-6 rounded shadow-sm">
                <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
            </div>
        <?php endif; ?>

        <!-- Selection Filters -->
        <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-100 mb-6">
            <form method="GET" action="student-attendance.php" class="grid grid-cols-1 md:grid-cols-4 gap-4 items-end">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Attendance Date</label>
                    <input type="date" name="date" value="<?php echo htmlspecialchars($date); ?>" max="<?php echo date('Y-m-d'); ?>" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500" required>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Class</label>
                    <select name="class_id" id="classSelect" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500" required onchange="this.form.submit()">
                        <option value="">Select Class</option>
                        <?php foreach($classes as $c): ?>
                            <option value="<?php echo $c['id']; ?>" <?php echo $class_id == $c['id'] ? 'selected' : ''; ?>><?php echo htmlspecialchars($c['class_name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Section</label>
                    <select name="section_id" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500" required <?php echo empty($class_id) ? 'disabled' : ''; ?>>
                        <option value="">Select Section</option>
                        <?php foreach($sections as $s): ?>
                            <option value="<?php echo $s['id']; ?>" <?php echo $section_id == $s['id'] ? 'selected' : ''; ?>><?php echo htmlspecialchars($s['section_name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <button type="submit" class="w-full bg-blue-600 text-white px-4 py-2 rounded-lg font-medium hover:bg-blue-700 transition-colors shadow-sm">
                        Load Students
                    </button>
                </div>
            </form>
        </div>

        <!-- Student List -->
        <?php if ($class_id && $section_id): ?>
            <?php if (empty($students)): ?>
                <div class="bg-white p-12 rounded-xl shadow-sm border border-gray-100 text-center">
                    <i class="fa-solid fa-users-slash text-5xl text-gray-300 mb-4"></i>
                    <h3 class="text-lg font-medium text-gray-900">No Students Found</h3>
                    <p class="text-gray-500 mt-1">There are no active students in this class and section.</p>
                </div>
            <?php else: ?>
                <form method="POST" action="student-attendance.php">
            <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                    <input type="hidden" name="save_attendance" value="1">
                    <input type="hidden" name="date" value="<?php echo htmlspecialchars($date); ?>">
                    <input type="hidden" name="class_id" value="<?php echo htmlspecialchars($class_id); ?>">
                    <input type="hidden" name="section_id" value="<?php echo htmlspecialchars($section_id); ?>">
                    
                    <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden mb-6">
                        <div class="p-4 bg-gray-50 border-b border-gray-100 flex justify-between items-center">
                            <h3 class="font-semibold text-gray-800"><i class="fa-regular fa-calendar-check text-blue-500 mr-2"></i> Attendance Sheet (<?php echo date('d M Y', strtotime($date)); ?>)</h3>
                            <div class="flex gap-2">
                                <button type="button" onclick="markAll('Present')" class="text-xs px-3 py-1 bg-green-100 text-green-700 rounded-full hover:bg-green-200 transition-colors font-medium">Mark All Present</button>
                                <button type="button" onclick="markAll('Absent')" class="text-xs px-3 py-1 bg-red-100 text-red-700 rounded-full hover:bg-red-200 transition-colors font-medium">Mark All Absent</button>
                            </div>
                        </div>
                        <div class="overflow-x-auto">
                            <table class="w-full text-left border-collapse">
                                <thead>
                                    <tr class="bg-gray-50 border-b border-gray-100 text-xs uppercase tracking-wider text-gray-500 font-semibold">
                                        <th class="p-4 w-16 text-center">Roll No</th>
                                        <th class="p-4">Student Details</th>
                                        <th class="p-4 text-center">Attendance Status</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-100">
                                    <?php foreach($students as $student): 
                                        $status = $attendance_map[$student['id']] ?? 'Present'; // Default to Present
                                    ?>
                                        <tr class="hover:bg-gray-50 transition-colors group">
                                            <td class="p-4 text-center font-mono text-gray-600 text-sm">
                                                <?php echo htmlspecialchars($student['roll_no'] ?? '-'); ?>
                                            </td>
                                            <td class="p-4">
                                                <div class="flex items-center">
                                                    <?php if (!empty($student['photo']) && file_exists(__DIR__ . '/../../uploads/school_' . $school_id . '/students/' . $student['photo'])): ?>
                                                        <img src="/schoolos/uploads/school_<?php echo $school_id; ?>/students/<?php echo htmlspecialchars($student['photo']); ?>" class="w-10 h-10 rounded-full object-cover mr-3 border border-gray-200">
                                                    <?php else: ?>
                                                        <div class="w-10 h-10 rounded-full bg-blue-100 text-blue-600 flex items-center justify-center mr-3 font-bold text-sm border border-blue-200">
                                                            <?php echo strtoupper(substr($student['first_name'], 0, 1)); ?>
                                                        </div>
                                                    <?php endif; ?>
                                                    <div>
                                                        <p class="font-medium text-gray-900"><?php echo htmlspecialchars($student['first_name'] . ' ' . $student['last_name']); ?></p>
                                                        <p class="text-[11px] text-gray-500 uppercase tracking-wide">Adm No: <?php echo htmlspecialchars($student['admission_no'] ?? 'N/A'); ?></p>
                                                    </div>
                                                </div>
                                            </td>
                                            <td class="p-4 text-center">
                                                <div class="inline-flex rounded-md shadow-sm" role="group">
                                                    <label class="px-4 py-2 text-sm font-medium border border-gray-200 rounded-l-lg cursor-pointer transition-colors <?php echo $status == 'Present' ? 'bg-green-500 text-white border-green-500' : 'bg-white text-gray-900 hover:bg-gray-100'; ?>">
                                                        <input type="radio" name="attendance[<?php echo $student['id']; ?>]" value="Present" class="hidden att-radio" <?php echo $status == 'Present' ? 'checked' : ''; ?> onchange="updateRowColor(this)"> Present
                                                    </label>
                                                    <label class="px-4 py-2 text-sm font-medium border-t border-b border-r border-gray-200 cursor-pointer transition-colors <?php echo $status == 'Absent' ? 'bg-red-500 text-white border-red-500' : 'bg-white text-gray-900 hover:bg-gray-100'; ?>">
                                                        <input type="radio" name="attendance[<?php echo $student['id']; ?>]" value="Absent" class="hidden att-radio" <?php echo $status == 'Absent' ? 'checked' : ''; ?> onchange="updateRowColor(this)"> Absent
                                                    </label>
                                                    <label class="px-4 py-2 text-sm font-medium border-t border-b border-r border-gray-200 rounded-r-lg cursor-pointer transition-colors <?php echo $status == 'Leave' ? 'bg-yellow-500 text-white border-yellow-500' : 'bg-white text-gray-900 hover:bg-gray-100'; ?>">
                                                        <input type="radio" name="attendance[<?php echo $student['id']; ?>]" value="Leave" class="hidden att-radio" <?php echo $status == 'Leave' ? 'checked' : ''; ?> onchange="updateRowColor(this)"> Leave
                                                    </label>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                    
                    <div class="flex justify-end sticky bottom-6">
                        <button type="submit" class="bg-blue-600 text-white px-8 py-3 rounded-xl font-medium hover:bg-blue-700 transition-colors shadow-lg flex items-center text-lg">
                            <i class="fa-solid fa-floppy-disk mr-2"></i> Save Attendance
                        </button>
                    </div>
                </form>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</main>

<style>
/* Add smooth transition to labels */
label { transition: all 0.2s ease-in-out; }
</style>

<script>
function updateRowColor(radio) {
    let group = radio.closest('.inline-flex');
    let labels = group.querySelectorAll('label');
    
    // Reset all labels in this group
    labels.forEach(l => {
        l.className = l.className.replace(/bg-(green|red|yellow)-500 text-white border-(green|red|yellow)-500/g, 'bg-white text-gray-900 hover:bg-gray-100');
    });
    
    // Set active class based on value
    let parentLabel = radio.closest('label');
    if(radio.value === 'Present') {
        parentLabel.className = parentLabel.className.replace('bg-white text-gray-900 hover:bg-gray-100', 'bg-green-500 text-white border-green-500');
    } else if(radio.value === 'Absent') {
        parentLabel.className = parentLabel.className.replace('bg-white text-gray-900 hover:bg-gray-100', 'bg-red-500 text-white border-red-500');
    } else if(radio.value === 'Leave') {
        parentLabel.className = parentLabel.className.replace('bg-white text-gray-900 hover:bg-gray-100', 'bg-yellow-500 text-white border-yellow-500');
    }
}

function markAll(status) {
    let radios = document.querySelectorAll('input[value="' + status + '"]');
    radios.forEach(r => {
        r.checked = true;
        updateRowColor(r);
    });
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
