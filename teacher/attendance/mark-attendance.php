<?php
$page = 'attendance';
$pageTitle = 'Mark Attendance - ShalaHub';
$topbarTitle = 'Mark Attendance';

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

$date = $_GET['date'] ?? date('Y-m-d');

$className = "Unknown Class";
if ($conn && $class_id) {
    $stmt = $conn->prepare("SELECT class_name FROM classes WHERE id = :cid AND school_id = :sid");
    $stmt->execute(['cid' => $class_id, 'sid' => $school_id]);
    $className = $stmt->fetchColumn();
}

$success_msg = '';
$error_msg = '';

// Handle Form Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_attendance'])) {
    $attendance_date = $_POST['attendance_date'] ?? date('Y-m-d');
    $attendance_data = $_POST['attendance'] ?? []; // student_id => status

    if (!empty($attendance_data)) {
        try {
            $conn->beginTransaction();

            $checkStmt = $conn->prepare("SELECT id FROM attendance_students WHERE student_id = :sid AND attendance_date = :adate");
            $updateStmt = $conn->prepare("UPDATE attendance_students SET status = :status WHERE id = :id");
            $insertStmt = $conn->prepare("INSERT INTO attendance_students (student_id, attendance_date, status) VALUES (:sid, :adate, :status)");

            $absent_student_ids = [];

            foreach ($attendance_data as $student_id => $status) {
                $checkStmt->execute(['sid' => $student_id, 'adate' => $attendance_date]);
                $existing = $checkStmt->fetch(PDO::FETCH_ASSOC);

                if ($existing) {
                    $updateStmt->execute(['status' => $status, 'id' => $existing['id']]);
                } else {
                    $insertStmt->execute(['sid' => $student_id, 'adate' => $attendance_date, 'status' => $status]);
                }
                
                if ($status === 'Absent') {
                    $absent_student_ids[] = $student_id;
                }
            }

            $conn->commit();

            // Send absent emails
            if (!empty($absent_student_ids)) {
                $placeholders = implode(',', array_fill(0, count($absent_student_ids), '?'));
                $emailStmt = $conn->prepare("SELECT email, CONCAT(first_name, ' ', last_name) as name FROM students WHERE id IN ($placeholders)");
                $emailStmt->execute($absent_student_ids);
                $absent_students = $emailStmt->fetchAll(PDO::FETCH_ASSOC);
                
                if (!empty($absent_students)) {
                    try {
                        $mail = new PHPMailer(true);
                        $mail->isSMTP();
                        $mail->Host       = 'smtp.gmail.com';
                        $mail->SMTPAuth   = true;
                        $mail->Username   = 'ssm07.tdec@gmail.com';
                        $mail->Password   = 'appccckyjoutdjzn';
                        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
                        $mail->Port       = 587;
                        $mail->setFrom('ssm07.tdec@gmail.com', 'ShalaHub Attendance');
                        $mail->isHTML(true);
                        
                        $subject = "Absence Notification - " . date('d M Y', strtotime($attendance_date));
                        $formatted_date = date('d F Y', strtotime($attendance_date));
                        $year = date('Y');

                        // Modern HTML Email Template
                        $emailTemplate = <<<HTML
<!DOCTYPE html>
<html>
<head>
    <style>
        body { font-family: 'Inter', 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background-color: #f9fafb; margin: 0; padding: 0; }
        .container { max-width: 600px; margin: 40px auto; background: #ffffff; border-radius: 12px; overflow: hidden; box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06); }
        .header { background: linear-gradient(135deg, #6366f1 0%, #4f46e5 100%); padding: 30px; text-align: center; }
        .header h1 { color: #ffffff; margin: 0; font-size: 24px; font-weight: 800; letter-spacing: -0.5px; }
        .content { padding: 40px 30px; color: #374151; line-height: 1.6; }
        .content h3 { color: #111827; margin-top: 0; font-size: 20px; font-weight: 700; }
        .alert-box { background: #fef2f2; border-left: 4px solid #ef4444; padding: 16px 20px; margin: 24px 0; border-radius: 0 8px 8px 0; }
        .alert-box p { margin: 0; color: #991b1b; font-weight: 600; font-size: 15px; }
        .footer { background: #f3f4f6; padding: 20px; text-align: center; font-size: 13px; color: #6b7280; border-top: 1px solid #e5e7eb; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>ShalaHub Academy</h1>
        </div>
        <div class="content">
            <h3>Hello {{NAME}},</h3>
            <p>This is an automated notification from your school regarding your daily attendance.</p>
            
            <div class="alert-box">
                <p>You have been marked <strong>Absent</strong> for your class on <strong>{{DATE}}</strong>.</p>
            </div>
            
            <p>Regular attendance is crucial for your academic success. Please ensure you catch up with any missed coursework or assignments. If you believe this is an error, or if you need to provide a reason for your absence, please contact your teacher as soon as possible.</p>
            
            <p>Best regards,<br><strong style="color: #4f46e5;">ShalaHub Administration</strong></p>
        </div>
        <div class="footer">
            &copy; {$year} ShalaHub School Management System. All rights reserved.<br>
            Please do not reply directly to this automated email.
        </div>
    </div>
</body>
</html>
HTML;

                        foreach ($absent_students as $st) {
                            if (!empty($st['email'])) {
                                $mail->clearAddresses();
                                $mail->addAddress($st['email'], $st['name']);
                                $mail->Subject = $subject;
                                
                                // Replace placeholders with actual student data
                                $body = str_replace('{{NAME}}', htmlspecialchars($st['name']), $emailTemplate);
                                $body = str_replace('{{DATE}}', $formatted_date, $body);
                                
                                $mail->Body = $body;
                                
                                $mail->send();
                            }
                        }
                    } catch (Exception $e) {
                        // Silently fail email sending if config is wrong
                    }
                }
            }

            $success_msg = "Attendance saved successfully for " . date('d M Y', strtotime($attendance_date));
            $date = $attendance_date; // Keep selected date
        } catch (PDOException $e) {
            $conn->rollBack();
            $error_msg = "Error saving attendance: " . $e->getMessage();
        }
    }
}

// Fetch Students and current attendance
$students = [];
if ($conn && $class_id) {
    try {
        $stmt = $conn->prepare("
            SELECT s.id, s.roll_no, CONCAT(s.first_name, ' ', s.last_name) as name, s.photo as avatar,
                   COALESCE(a.status, 'Present') as current_status
            FROM students s
            LEFT JOIN attendance_students a ON s.id = a.student_id AND a.attendance_date = :adate
            WHERE s.class_id = :cid AND s.school_id = :sid AND s.status = 'active'
            ORDER BY CAST(s.roll_no AS UNSIGNED) ASC
        ");
        $stmt->bindParam(':cid', $class_id);
        $stmt->bindParam(':sid', $school_id);
        $stmt->bindParam(':adate', $date);
        $stmt->execute();
        $students = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        foreach ($students as &$st) {
            if (empty($st['avatar'])) {
                $st['avatar'] = 'https://ui-avatars.com/api/?name=' . urlencode($st['name']) . '&background=random';
            }
        }
    } catch (PDOException $e) {
        $error_msg = "Error fetching students.";
    }
}
?>

<main class="flex-1 overflow-x-hidden overflow-y-auto p-6 lg:p-8 bg-gray-50/50">
    <div class="mb-6 flex items-center justify-between fade-up">
        <div>
            <a href="index.php" class="inline-flex items-center text-sm font-medium text-gray-500 hover:text-indigo-600 mb-2 transition-colors">
                <i class="fa-solid fa-arrow-left mr-2"></i> Back to Classes
            </a>
            <h1 class="text-2xl font-bold text-gray-900">Mark Attendance: <?php echo htmlspecialchars($className); ?></h1>
            <p class="text-sm text-gray-500 mt-1">Record daily attendance for students</p>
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

    <div class="panel p-6 mb-6 fade-up fade-up-1">
        <form method="GET" class="flex flex-col sm:flex-row items-end gap-4">
            <input type="hidden" name="id" value="<?php echo $class_id; ?>">
            <div class="flex-1 max-w-xs">
                <label class="block text-sm font-bold text-gray-700 mb-2">Select Date</label>
                <input type="date" name="date" value="<?php echo htmlspecialchars($date); ?>" class="w-full rounded-xl border border-gray-300 p-3 text-sm focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 outline-none transition-all">
            </div>
            <button type="submit" class="px-5 py-3 bg-gray-900 text-white font-bold rounded-xl hover:bg-gray-800 transition-colors shadow-sm">
                Load Roster
            </button>
        </form>
    </div>

    <?php if (!empty($students)): ?>
    <form method="POST" action="">
        <input type="hidden" name="attendance_date" value="<?php echo htmlspecialchars($date); ?>">
        
        <div class="panel overflow-hidden fade-up fade-up-2 mb-6">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-gray-50/80 border-b border-gray-100">
                            <th class="px-6 py-4 text-xs font-bold text-gray-500 uppercase tracking-wider w-20">Roll No</th>
                            <th class="px-6 py-4 text-xs font-bold text-gray-500 uppercase tracking-wider">Student Profile</th>
                            <th class="px-6 py-4 text-xs font-bold text-gray-500 uppercase tracking-wider w-64 text-center">Attendance Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        <?php foreach($students as $student): ?>
                        <tr class="hover:bg-gray-50/50 transition-colors">
                            <td class="px-6 py-4">
                                <span class="inline-flex items-center justify-center w-8 h-8 rounded-full bg-indigo-50 text-indigo-600 font-bold text-sm">
                                    <?php echo htmlspecialchars($student['roll_no']); ?>
                                </span>
                            </td>
                            <td class="px-6 py-4">
                                <div class="flex items-center gap-3">
                                    <img src="<?php echo htmlspecialchars($student['avatar']); ?>" alt="Avatar" class="w-10 h-10 rounded-full border border-gray-200">
                                    <div>
                                        <p class="text-sm font-bold text-gray-900"><?php echo htmlspecialchars($student['name']); ?></p>
                                    </div>
                                </div>
                            </td>
                            <td class="px-6 py-4">
                                <div class="flex items-center justify-center gap-2">
                                    <label class="cursor-pointer group">
                                        <input type="radio" name="attendance[<?php echo $student['id']; ?>]" value="Present" class="peer sr-only" <?php echo $student['current_status'] === 'Present' ? 'checked' : ''; ?>>
                                        <div class="px-3 py-1.5 rounded-lg border border-gray-200 text-xs font-bold text-gray-500 peer-checked:bg-emerald-500 peer-checked:text-white peer-checked:border-emerald-500 transition-all">P</div>
                                    </label>
                                    <label class="cursor-pointer group">
                                        <input type="radio" name="attendance[<?php echo $student['id']; ?>]" value="Absent" class="peer sr-only" <?php echo $student['current_status'] === 'Absent' ? 'checked' : ''; ?>>
                                        <div class="px-3 py-1.5 rounded-lg border border-gray-200 text-xs font-bold text-gray-500 peer-checked:bg-rose-500 peer-checked:text-white peer-checked:border-rose-500 transition-all">A</div>
                                    </label>
                                    <label class="cursor-pointer group">
                                        <input type="radio" name="attendance[<?php echo $student['id']; ?>]" value="Leave" class="peer sr-only" <?php echo $student['current_status'] === 'Leave' ? 'checked' : ''; ?>>
                                        <div class="px-3 py-1.5 rounded-lg border border-gray-200 text-xs font-bold text-gray-500 peer-checked:bg-amber-500 peer-checked:text-white peer-checked:border-amber-500 transition-all">L</div>
                                    </label>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="flex justify-end mb-10 fade-up fade-up-2">
            <button type="submit" name="save_attendance" class="px-8 py-3 bg-indigo-600 text-white font-bold rounded-xl hover:bg-indigo-700 shadow-sm transition-colors flex items-center">
                <i class="fa-solid fa-save mr-2"></i> Save Attendance
            </button>
        </div>
    </form>
    <?php elseif ($class_id): ?>
        <div class="panel p-10 text-center fade-up fade-up-2">
            <div class="w-16 h-16 bg-gray-100 rounded-full flex items-center justify-center mx-auto mb-4">
                <i class="fa-solid fa-users-slash text-2xl text-gray-400"></i>
            </div>
            <h3 class="text-lg font-bold text-gray-900">No Students Found</h3>
            <p class="text-sm text-gray-500 mt-1">There are no active students in this class.</p>
        </div>
    <?php endif; ?>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
