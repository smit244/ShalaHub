<?php

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require_once __DIR__ . '/../../PHPMailer-master/src/Exception.php';
require_once __DIR__ . '/../../PHPMailer-master/src/PHPMailer.php';
require_once __DIR__ . '/../../PHPMailer-master/src/SMTP.php';
function sendResultEmail($student, $exam_name, $total_marks, $obtained_marks, $percentage, $grade, $marks_list = [])
{
    $student_name = $student['first_name'].' '.$student['last_name'];

    $mail = new PHPMailer(true);

    try {

        $mail->isSMTP();
        $mail->Host = 'smtp.gmail.com';
        $mail->SMTPAuth = true;

        $mail->Username = 'ssm07.tdec@gmail.com';
        $mail->Password = 'wnkwpzzrukmcgoxw';

        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port = 587;

        $schoolName = isset($_SESSION['school_name']) ? $_SESSION['school_name'] : 'School Administration';
        $mail->setFrom('ssm07.tdec@gmail.com', $schoolName);
        $mail->addAddress($student['email']);

        $mail->isHTML(true);

        $mail->Subject = 'Exam Result Published - Report Card';

        $table = '';
        if (!empty($marks_list)) {
            $table .= "<table border='1' cellpadding='8' style='border-collapse: collapse; width: 100%; max-width: 600px;'>
                <tr style='background-color: #f3f4f6;'>
                    <th>Subject</th>
                    <th>Max Marks</th>
                    <th>Passing Marks</th>
                    <th>Marks Obtained</th>
                    <th>Status</th>
                </tr>";
            
            foreach ($marks_list as $row) {
                $obt = $row['marks_obtained'] !== null ? floatval($row['marks_obtained']) : 'N/A';
                $status = ($obt !== 'N/A' && $obt >= $row['passing_marks']) ? '<span style="color: green;">Pass</span>' : '<span style="color: red;">Fail</span>';
                if ($obt === 'N/A') $status = '-';
                
                $table .= "
                <tr>
                    <td>{$row['subject_name']}</td>
                    <td style='text-align: center;'>{$row['max_marks']}</td>
                    <td style='text-align: center;'>{$row['passing_marks']}</td>
                    <td style='text-align: center; font-weight: bold;'>{$obt}</td>
                    <td style='text-align: center;'>{$status}</td>
                </tr>";
            }
            $table .= "</table>";
        }

        require_once __DIR__ . '/../../includes/EmailTemplate.php';
        
        $contentHtml = "<div class=\"info-box\"><p>Result Declared: {$exam_name}</p></div>";
        $contentHtml .= "<p>Your exam result has been published. Please find your report card below:</p>";
        $contentHtml .= $table;
        
        $contentHtml .= "<div style=\"background-color: #f8fafc; padding: 15px; border-radius: 8px; margin-top: 20px; max-width: 600px; border: 1px solid #e2e8f0;\">";
        $contentHtml .= "<p style=\"margin: 5px 0;\"><b>Total Marks:</b> {$obtained_marks} / {$total_marks}</p>";
        $contentHtml .= "<p style=\"margin: 5px 0;\"><b>Percentage:</b> {$percentage}%</p>";
        $contentHtml .= "<p style=\"margin: 5px 0;\"><b>Final Result:</b> <strong>{$grade}</strong></p>";
        $contentHtml .= "</div>";
        
        $mail->Body = EmailTemplate::getTemplate($student_name, $contentHtml);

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

        return true;

    } catch (Exception $e) {

        error_log($mail->ErrorInfo);
        return false;
    }
}
