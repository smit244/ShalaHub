<?php
$page = 'exams';
$pageTitle = 'Report Card - Schoolos';
$topbarTitle = 'Student Report Card';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';
require_once __DIR__ . '/../../Super admin/config/database.php';
require_once __DIR__ . '/../../school-admin/helpers/send_result_email.php';

$school_id = $_SESSION['school_id'] ?? 0;
$error = '';

$database = new Database();
$conn = $database->getConnection();

$school_name = "SchoolOS School";
$exams = [];
$classes = [];

if ($conn) {
    try {
        $stmt_sch = $conn->prepare("SELECT school_name, address, phone, email, logo FROM schools WHERE id = :id");
        $stmt_sch->execute([':id' => $school_id]);
        $sch = $stmt_sch->fetch(PDO::FETCH_ASSOC);
        if ($sch) $school_name = $sch['school_name'];

        $stmt_exams = $conn->query("SELECT id, exam_name FROM exams WHERE school_id = $school_id ORDER BY id DESC");
        $exams = $stmt_exams->fetchAll(PDO::FETCH_ASSOC);

        $stmt_classes = $conn->query("SELECT id, class_name FROM classes WHERE school_id = $school_id ORDER BY class_name ASC");
        if ($stmt_classes) $classes = $stmt_classes->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        $error = "Failed to load data.";
    }
}

$selected_exam = isset($_GET['exam_id']) ? intval($_GET['exam_id']) : 0;
$selected_class = isset($_GET['class_id']) ? intval($_GET['class_id']) : 0;
$student_id = isset($_GET['student_id']) ? intval($_GET['student_id']) : 0;

$students = [];
if ($conn && $selected_exam && $selected_class && !$student_id) {
    try {
        $stmt = $conn->prepare("SELECT id, roll_no, first_name, last_name FROM students WHERE school_id = :sid AND class_id = :cid AND status = 'active' ORDER BY roll_no ASC");
        $stmt->execute([':sid' => $school_id, ':cid' => $selected_class]);
        $students = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        $error = "Error loading students.";
    }
}

$report_data = null;
if ($conn && $selected_exam && $selected_class && $student_id) {
    try {
        // 1. Student Info
        $st_q = $conn->prepare("SELECT s.*, c.class_name FROM students s LEFT JOIN classes c ON s.class_id = c.id WHERE s.id = :id");
        $st_q->execute([':id' => $student_id]);
        $student_info = $st_q->fetch(PDO::FETCH_ASSOC);

        // 2. Exam Info
        $ex_q = $conn->prepare("SELECT exam_name FROM exams WHERE id = :id");
        $ex_q->execute([':id' => $selected_exam]);
        $exam_info = $ex_q->fetch(PDO::FETCH_ASSOC);

        // 3. Marks and Subjects
        $marks_q = $conn->prepare("
            SELECT sub.subject_name, es.max_marks, es.passing_marks, m.marks_obtained 
            FROM exam_subjects es 
            JOIN subjects sub ON es.subject_id = sub.id 
            LEFT JOIN marks m ON m.subject_id = es.subject_id AND m.exam_id = es.exam_id AND m.student_id = :sid 
            WHERE es.exam_id = :eid AND es.class_id = :cid
        ");
        $marks_q->execute([
            ':sid' => $student_id,
            ':eid' => $selected_exam,
            ':cid' => $selected_class
        ]);
        
        $marks_list = [];
        $total_max = 0;
        $total_obtained = 0;
        $is_pass = true;

        while ($row = $marks_q->fetch(PDO::FETCH_ASSOC)) {
            $marks_list[] = $row;
            $total_max += $row['max_marks'];
            $obtained = $row['marks_obtained'] !== null ? floatval($row['marks_obtained']) : 0;
            $total_obtained += $obtained;
            
            if ($obtained < $row['passing_marks']) {
                $is_pass = false;
            }
        }
        
        $percentage = $total_max > 0 ? ($total_obtained / $total_max) * 100 : 0;
        
        if ($student_info && $exam_info) {
            $report_data = [
                'student' => $student_info,
                'exam' => $exam_info,
                'marks' => $marks_list,
                'total_max' => $total_max,
                'total_obtained' => $total_obtained,
                'percentage' => round($percentage, 2),
                'result' => $is_pass ? 'PASS' : 'FAIL'
            ];

            // Handle email result action
            if (isset($_GET['action']) && $_GET['action'] === 'email_result') {
                $grade = $is_pass ? 'PASS' : 'FAIL';
                $emailSent = sendResultEmail($student_info, $exam_info['exam_name'], $total_max, $total_obtained, round($percentage, 2), $grade, $marks_list);
                if ($emailSent) {
                    $error = "<div class='text-green-700'>Result emailed successfully to " . htmlspecialchars($student_info['email']) . "!</div>";
                } else {
                    $error = "Failed to send email to " . htmlspecialchars($student_info['email']) . ".";
                }
            }
        }
    } catch (PDOException $e) {
        $error = "Failed to generate report card: " . $e->getMessage();
    }
}

// IF rendering the report card, fetch custom template and process shortcodes
$custom_html = '';
$custom_css = '';
if ($student_id && $report_data) {
    try {
        $stmt = $conn->prepare("SELECT html_content, css_content FROM school_template_settings WHERE school_id = ? AND template_id = 'report_card'");
        $stmt->execute([$school_id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($row && !empty($row['html_content'])) {
            $custom_html = $row['html_content'];
            $custom_css = $row['css_content'];
            
            // Build Marks Table HTML
            $marks_html = '<div class="overflow-x-auto">
<table style="width: 100%; text-align: center; border-collapse: collapse; border: 2px solid #333; margin-bottom: 20px;">
                <thead style="background: #f3f4f6;">
                    <tr>
                        <th style="padding: 12px; border: 1px solid #333; text-align: left; text-transform: uppercase; font-size: 14px; font-weight: bold; color: #374151;">Subject</th>
                        <th style="padding: 12px; border: 1px solid #333; text-transform: uppercase; font-size: 14px; font-weight: bold; color: #374151;">Max Marks</th>
                        <th style="padding: 12px; border: 1px solid #333; text-transform: uppercase; font-size: 14px; font-weight: bold; color: #374151;">Passing Marks</th>
                        <th style="padding: 12px; border: 1px solid #333; text-transform: uppercase; font-size: 14px; font-weight: bold; color: #374151;">Marks Obtained</th>
                        <th style="padding: 12px; border: 1px solid #333; text-transform: uppercase; font-size: 14px; font-weight: bold; color: #374151;">Remarks</th>
                    </tr>
                </thead>
                <tbody>';
            if (count($report_data['marks']) > 0) {
                foreach ($report_data['marks'] as $m) {
                    $obt = $m['marks_obtained'] !== null ? floatval($m['marks_obtained']) : 'N/A';
                    $remark = ($obt !== 'N/A' && $obt >= $m['passing_marks']) ? '<span style="color: #16a34a; font-weight: bold;">Pass</span>' : '<span style="color: #dc2626; font-weight: bold;">Fail</span>';
                    if ($obt === 'N/A') $remark = '<span style="color: #9ca3af;">-</span>';
                    
                    $marks_html .= '<tr>
                        <td style="padding: 12px; border: 1px solid #333; text-align: left; font-weight: bold; color: #1f2937;">' . htmlspecialchars($m['subject_name']) . '</td>
                        <td style="padding: 12px; border: 1px solid #333; color: #374151;">' . htmlspecialchars($m['max_marks']) . '</td>
                        <td style="padding: 12px; border: 1px solid #333; color: #374151;">' . htmlspecialchars($m['passing_marks']) . '</td>
                        <td style="padding: 12px; border: 1px solid #333; font-weight: bold; color: #111827;">' . htmlspecialchars($obt) . '</td>
                        <td style="padding: 12px; border: 1px solid #333;">' . $remark . '</td>
                    </tr>';
                }
                $marks_html .= '<tr style="background: #f9fafb;">
                    <td style="padding: 12px; border: 1px solid #333; text-align: right; font-weight: 900; text-transform: uppercase; color: #374151;">Grand Total:</td>
                    <td style="padding: 12px; border: 1px solid #333; font-weight: 900; color: #111827;">' . $report_data['total_max'] . '</td>
                    <td style="padding: 12px; border: 1px solid #333; color: #9ca3af;">-</td>
                    <td style="padding: 12px; border: 1px solid #333; font-weight: 900; color: #111827;">' . $report_data['total_obtained'] . '</td>
                    <td style="padding: 12px; border: 1px solid #333; color: #9ca3af;">-</td>
                </tr>';
            } else {
                $marks_html .= '<tr><td colspan="5" style="padding: 24px; color: #6b7280;">No subjects configured for this exam.</td></tr>';
            }
            $marks_html .= '</tbody></table>
</div>';

            $photoPath = !empty($report_data['student']['doc_passport']) ? "/schoolos/" . htmlspecialchars($report_data['student']['doc_passport']) : "/schoolos/assets/images/default-avatar.png";
            $photoHtml = '<img src="' . $photoPath . '" alt="Student Photo" style="width: 100px; height: 100px; object-fit: cover; border-radius: 4px;">';

            $verifyString = "marksheet-" . $student_id . "-" . $selected_exam;
            $verifyHash = hash_hmac('sha256', $verifyString, APP_SECRET);
            $verifyUrl = "http://" . $_SERVER['HTTP_HOST'] . "/schoolos/verify.php?type=marksheet&student_id=" . $student_id . "&exam_id=" . $selected_exam . "&hash=" . $verifyHash;
            $qrCodeUrl = "https://api.qrserver.com/v1/create-qr-code/?size=150x150&data=" . urlencode($verifyUrl);
            $qrCodeHtml = '<img src="' . htmlspecialchars($qrCodeUrl, ENT_QUOTES, 'UTF-8') . '" alt="Verify QR Code" style="width: 100px; height: 100px; mix-blend-mode: multiply;">';

            $schoolLogoPath = (!empty($sch) && !empty($sch['logo'])) ? "/schoolos/uploads/school_" . $school_id . "/logos/" . htmlspecialchars($sch['logo']) : "";
            $schoolLogoHtml = $schoolLogoPath ? '<img src="' . $schoolLogoPath . '" alt="School Logo" style="max-height: 100px; width: auto; object-fit: contain;">' : '';

            $replacements = [
                '[school_name]' => htmlspecialchars($school_name),
                '[school_address]' => htmlspecialchars($sch['address'] ?? ''),
                '[school_phone]' => htmlspecialchars($sch['phone'] ?? ''),
                '[school_email]' => htmlspecialchars($sch['email'] ?? ''),
                '[school_logo]' => $schoolLogoHtml,
                '[student_name]' => htmlspecialchars($report_data['student']['first_name'] . ' ' . $report_data['student']['last_name']),
                '[class]' => htmlspecialchars($report_data['student']['class_name']),
                '[roll_no]' => htmlspecialchars($report_data['student']['roll_no'] ?: '-'),
                '[exam_name]' => htmlspecialchars($report_data['exam']['exam_name']),
                '[marks_table]' => $marks_html,
                '[total_max]' => $report_data['total_max'],
                '[total_obtained]' => $report_data['total_obtained'],
                '[percentage]' => $report_data['percentage'] . '%',
                '[result]' => $report_data['result'],
                '[date]' => date('d M, Y'),
                '[student_photo]' => $photoHtml,
                '[qr_code]' => $qrCodeHtml
            ];

            $custom_html = str_replace(array_keys($replacements), array_values($replacements), $custom_html);
        }
    } catch (PDOException $e) {}
}
?>

<style>
    @media print {
        .print-hidden { display: none !important; }
        body { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
    }
    <?php echo $custom_css; ?>
</style>

<main class="flex-1 overflow-x-hidden overflow-y-auto bg-gray-50 p-6 print:p-0 print:bg-white">
    <div class="max-w-6xl mx-auto">
        
        <!-- Top Action Bar -->
        <div class="flex justify-between align-items-center mb-6 print-hidden">
            <div>
                <?php if ($student_id): ?>
                    <a href="?exam_id=<?php echo $selected_exam; ?>&class_id=<?php echo $selected_class; ?>" class="text-sm text-blue-600 hover:underline mb-2 inline-block"><i class="fa-solid fa-arrow-left mr-1"></i> Back to Student List</a>
                    <h1 class="text-2xl font-bold text-gray-900">Student Report Card</h1>
                <?php else: ?>
                    <a href="publish-result.php" class="text-sm text-blue-600 hover:underline mb-2 inline-block"><i class="fa-solid fa-arrow-left mr-1"></i> Back to Publish Results</a>
                    <h1 class="text-2xl font-bold text-gray-900">Generate Report Cards</h1>
                    <p class="text-sm text-gray-500 mt-1">Select class to view and print student report cards.</p>
                <?php endif; ?>
            </div>
            
            <?php if ($student_id && $report_data): ?>
                <div class="flex space-x-2">
                    <a href="?action=email_result&exam_id=<?php echo $selected_exam; ?>&class_id=<?php echo $selected_class; ?>&student_id=<?php echo $student_id; ?>" class="bg-amber-500 text-white px-4 py-2 rounded-lg font-medium hover:bg-amber-600 transition-colors shadow-sm flex items-center">
                        <i class="fa-solid fa-envelope mr-2"></i> Email Result
                    </a>
                    <button onclick="window.print()" class="bg-indigo-600 text-white px-4 py-2 rounded-lg font-medium hover:bg-indigo-700 transition-colors shadow-sm flex items-center">
                        <i class="fa-solid fa-print mr-2"></i> Print Report Card
                    </button>
                </div>
            <?php endif; ?>
        </div>

        <?php if ($error): ?>
            <div class="bg-red-50 border-l-4 border-red-500 text-red-700 p-4 mb-6 rounded shadow-sm print-hidden">
                <?php echo $error; ?>
            </div>
        <?php endif; ?>

        <?php if (!$student_id): ?>
            <!-- Filter Form -->
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 mb-6 print-hidden">
                <form method="GET" action="" class="grid grid-cols-1 md:grid-cols-3 gap-6 items-end">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Select Exam</label>
                        <select name="exam_id" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500" required>
                            <option value="">-- Select Exam --</option>
                            <?php foreach ($exams as $exam): ?>
                                <option value="<?php echo $exam['id']; ?>" <?php echo $selected_exam == $exam['id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($exam['exam_name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Select Class</label>
                        <select name="class_id" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500" required>
                            <option value="">-- Select Class --</option>
                            <?php foreach ($classes as $cls): ?>
                                <option value="<?php echo $cls['id']; ?>" <?php echo $selected_class == $cls['id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($cls['class_name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <button type="submit" class="w-full bg-blue-600 text-white px-6 py-2 rounded-lg font-medium hover:bg-blue-700 transition-colors shadow-sm">
                            Get Students
                        </button>
                    </div>
                </form>
            </div>

            <!-- Student List -->
            <?php if ($selected_exam && $selected_class): ?>
                <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden print-hidden">
                    <?php if (count($students) > 0): ?>
                        <div class="overflow-x-auto">
                            <div class="overflow-x-auto">
<table class="w-full text-left border-collapse">
                                <thead>
                                    <tr class="bg-gray-50 border-b border-gray-100 text-xs uppercase tracking-wider text-gray-500 font-semibold">
                                        <th class="p-4 w-24">Roll No</th>
                                        <th class="p-4">Student Name</th>
                                        <th class="p-4 w-48 text-right">Action</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-100">
                                    <?php foreach ($students as $st): ?>
                                        <tr class="hover:bg-gray-50 transition-colors">
                                            <td class="p-4 font-medium text-gray-600"><?php echo htmlspecialchars($st['roll_no'] ?: '-'); ?></td>
                                            <td class="p-4 font-bold text-gray-900"><?php echo htmlspecialchars($st['first_name'] . ' ' . $st['last_name']); ?></td>
                                            <td class="p-4 text-right">
                                                <a href="?exam_id=<?php echo $selected_exam; ?>&class_id=<?php echo $selected_class; ?>&student_id=<?php echo $st['id']; ?>" class="inline-flex items-center bg-blue-50 text-blue-700 px-3 py-1.5 rounded text-sm font-medium hover:bg-blue-100 transition-colors">
                                                    <i class="fa-solid fa-file-invoice mr-2"></i> View Report Card
                                                </a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
</div>
                        </div>
                    <?php else: ?>
                        <div class="p-6">
                            <div class="bg-yellow-50 border-l-4 border-yellow-500 text-yellow-700 p-4 rounded shadow-sm">
                                No active students found in this class.
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        <?php endif; ?>

        <!-- Printable Report Card View -->
        <?php if ($student_id && $report_data): ?>
            <?php if (!empty($custom_html)): ?>
                <?php echo $custom_html; ?>
            <?php else: ?>
                <div style="padding:40px;text-align:center;background:white;border-radius:8px;" class="print-hidden border border-gray-200 shadow-sm mt-8">
                    <h2 class="text-xl font-bold text-red-600 mb-2"><i class="fa-solid fa-triangle-exclamation mr-2"></i>Template Not Found</h2>
                    <p class="text-gray-600">Please go to the Template Builder and design a layout for the <strong>Report Card</strong> first.</p>
                </div>
            <?php endif; ?>
        <?php endif; ?>

    </div>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

