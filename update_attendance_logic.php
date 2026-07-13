<?php
// Patch for mark-attendance.php
$file = 'd:\xammp\htdocs\SchoolOS\teacher\attendance\mark-attendance.php';
$content = file_get_contents($file);

// Replace array name and collection logic
$content = str_replace(
    "\$absent_student_ids = [];\n\n            foreach (\$attendance_data as \$student_id => \$status) {\n                \$insertStmt->execute(['sid' => \$student_id, 'adate' => \$attendance_date, 'status' => \$status]);\n                \n                if (\$status === 'Absent') {\n                    \$absent_student_ids[] = \$student_id;\n                }",
    "\$notify_students = [];\n\n            foreach (\$attendance_data as \$student_id => \$status) {\n                \$insertStmt->execute(['sid' => \$student_id, 'adate' => \$attendance_date, 'status' => \$status]);\n                \n                if (\$status === 'Absent' || \$status === 'Present') {\n                    \$notify_students[\$student_id] = \$status;\n                }",
    $content
);

// Replace empty check
$content = str_replace(
    "if (!empty(\$absent_student_ids)) {",
    "if (!empty(\$notify_students)) {",
    $content
);

// Replace placeholders query prep
$content = str_replace(
    "\$placeholders = implode(',', array_fill(0, count(\$absent_student_ids), '?'));\n                \$emailStmt = \$conn->prepare(\"SELECT email, CONCAT(first_name, ' ', last_name) as name FROM students WHERE id IN (\$placeholders)\");\n                \$emailStmt->execute(\$absent_student_ids);\n                \$absent_students = \$emailStmt->fetchAll(PDO::FETCH_ASSOC);",
    "\$student_ids = array_keys(\$notify_students);\n                \$placeholders = implode(',', array_fill(0, count(\$student_ids), '?'));\n                \$emailStmt = \$conn->prepare(\"SELECT id, email, CONCAT(first_name, ' ', last_name) as name FROM students WHERE id IN (\$placeholders)\");\n                \$emailStmt->execute(\$student_ids);\n                \$absent_students = \$emailStmt->fetchAll(PDO::FETCH_ASSOC);",
    $content
);

// Note: we kept the variable name $absent_students to minimize diff, let's just use it inside the loop.

// Replace the loop logic
$targetLoop = <<<'EOD'
                        foreach ($absent_students as $st) {
                            if (!empty($st['email'])) {
                                $mail->clearAddresses();
                                $mail->addAddress($st['email'], $st['name']);
                                $mail->Subject = $subject;
                                
                                $contentHtml = "<p>This is an automated notification from your school regarding your daily attendance.</p>";
                                $contentHtml .= "<div class=\"alert-box\">";
                                $contentHtml .= "<p>You have been marked <strong>Absent</strong> for your class on <strong>{$formatted_date}</strong>.</p>";
                                $contentHtml .= "</div>";
                                $contentHtml .= "<p>Regular attendance is crucial for your academic success. Please ensure you catch up with any missed coursework or assignments. If you believe this is an error, or if you need to provide a reason for your absence, please contact your teacher as soon as possible.</p>";
                                
                                $mail->Body = EmailTemplate::getTemplate(htmlspecialchars($st['name']), $contentHtml);
                                
                                $mail->send();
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
                            }
                        }
EOD;

$replacementLoop = <<<'EOD'
                        foreach ($absent_students as $st) {
                            $status = $notify_students[$st['id']];
                            if (!empty($st['email'])) {
                                $mail->clearAddresses();
                                $mail->addAddress($st['email'], $st['name']);
                                
                                if ($status === 'Absent') {
                                    $mail->Subject = "Absence Notification - " . date('d M Y', strtotime($attendance_date));
                                    $contentHtml = "<p>This is an automated notification from your school regarding your daily attendance.</p>";
                                    $contentHtml .= "<div class=\"alert-box\">";
                                    $contentHtml .= "<p>You have been marked <strong>Absent</strong> for your class on <strong>{$formatted_date}</strong>.</p>";
                                    $contentHtml .= "</div>";
                                    $contentHtml .= "<p>Regular attendance is crucial for your academic success. Please ensure you catch up with any missed coursework or assignments. If you believe this is an error, or if you need to provide a reason for your absence, please contact your teacher as soon as possible.</p>";
                                } else {
                                    $mail->Subject = "Attendance Update - " . date('d M Y', strtotime($attendance_date));
                                    $contentHtml = "<p>This is an automated notification from your school regarding your daily attendance.</p>";
                                    $contentHtml .= "<div class=\"info-box\" style=\"background-color: #dcfce7; color: #166534; padding: 10px; border-radius: 5px;\">";
                                    $contentHtml .= "<p>You have been marked <strong>Present</strong> for your class on <strong>{$formatted_date}</strong>.</p>";
                                    $contentHtml .= "</div>";
                                }
                                
                                $mail->Body = EmailTemplate::getTemplate(htmlspecialchars($st['name']), $contentHtml);
                                
                                if ($status === 'Absent') {
                                    $mail->send();
                                }
                                
                                if (!function_exists('createNotificationFromEmail')) {
                                    $smtp_path = $_SERVER['DOCUMENT_ROOT'] . '/schoolos/Super admin/config/smtp.php';
                                    if (file_exists($smtp_path)) require_once $smtp_path;
                                }
                                if (function_exists('createNotificationFromEmail')) {
                                    createNotificationFromEmail($st['email'], $mail->Subject, $mail->Body);
                                }
                            }
                        }
EOD;

$content = str_replace($targetLoop, $replacementLoop, $content);
file_put_contents($file, $content);
echo "Patched mark-attendance.php\n";

// Patch for student-attendance.php
$file2 = 'd:\xammp\htdocs\SchoolOS\office-executive\attendance\student-attendance.php';
$content2 = file_get_contents($file2);

$targetLogic2 = <<<'EOD'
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
EOD;

$replacementLogic2 = <<<'EOD'
        if (($status === 'Absent' || $status === 'Present') && !$was_absent) {
                file_put_contents('debug_mail.txt', date('Y-m-d H:i:s') . " - Processing $status for ID $std_id\n", FILE_APPEND);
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
                        
                        require_once __DIR__ . '/../../includes/EmailTemplate.php';
                        $formattedDate = date('d M, Y', strtotime($post_date));
                        
                        if ($status === 'Absent') {
                            $mail->Subject = 'Absent Alert: ' . $student['first_name'] . ' ' . $student['last_name'];
                            $contentHtml = "<div class=\"alert-box\"><p>Attendance Alert</p></div>";
                            $contentHtml .= "<p>This is to inform you that your child, <strong>" . htmlspecialchars($student['first_name'] . ' ' . $student['last_name']) . "</strong>, was marked <strong>Absent</strong> today (<strong>{$formattedDate}</strong>).</p>";
                            $contentHtml .= "<p>If you have any questions or concerns, please contact the school office.</p>";
                        } else {
                            $mail->Subject = 'Attendance Update: ' . $student['first_name'] . ' ' . $student['last_name'];
                            $contentHtml = "<div class=\"info-box\" style=\"background-color: #dcfce7; color: #166534; padding: 10px; border-radius: 5px;\"><p>Attendance Alert</p></div>";
                            $contentHtml .= "<p>This is to inform you that your child, <strong>" . htmlspecialchars($student['first_name'] . ' ' . $student['last_name']) . "</strong>, is marked <strong>Present</strong> today (<strong>{$formattedDate}</strong>).</p>";
                        }
                        
                        $mail->Body = EmailTemplate::getTemplate(htmlspecialchars($student['parent_name'] ?? 'Parent'), $contentHtml);
                        
                        if ($status === 'Absent') {
                            $mail->send();
                        }
                        file_put_contents('debug_mail.txt', date('Y-m-d H:i:s') . " - Notification created for " . $student['email'] . "\n", FILE_APPEND);
if (!function_exists('createNotificationFromEmail')) {
    $smtp_path = $_SERVER['DOCUMENT_ROOT'] . '/schoolos/Super admin/config/smtp.php';
    if (file_exists($smtp_path)) require_once $smtp_path;
}
if (function_exists('createNotificationFromEmail')) {
    createNotificationFromEmail($student['email'], $mail->Subject, $mail->Body);
}
EOD;

$content2 = str_replace($targetLogic2, $replacementLogic2, $content2);
file_put_contents($file2, $content2);
echo "Patched student-attendance.php\n";
