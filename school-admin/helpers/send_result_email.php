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
        $mail->Password = 'lrnu cbzp ojfb mjfq';

        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port = 587;

        $mail->setFrom('ssm07.tdec@gmail.com', 'ShalaHub ERP');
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

        $mail->Body = "
        <div style='font-family: Arial, sans-serif; color: #333;'>
            <h2 style='color: #2563eb;'>Result Declared: {$exam_name}</h2>
            <p>Dear {$student_name},</p>
            <p>Your exam result has been published. Please find your report card below:</p>
            
            {$table}
            
            <div style='background-color: #f8fafc; padding: 15px; border-radius: 8px; margin-top: 20px; max-width: 600px; border-left: 4px solid #2563eb;'>
                <p style='margin: 5px 0;'><b>Total Marks:</b> {$obtained_marks} / {$total_marks}</p>
                <p style='margin: 5px 0;'><b>Percentage:</b> {$percentage}%</p>
                <p style='margin: 5px 0;'><b>Final Result:</b> <strong>{$grade}</strong></p>
            </div>
            
            <p style='margin-top: 20px; color: #666;'>Best of Luck,<br><b>ShalaHub ERP</b></p>
        </div>
        ";

        $mail->send();

        return true;

    } catch (Exception $e) {

        error_log($mail->ErrorInfo);
        return false;
    }
}
