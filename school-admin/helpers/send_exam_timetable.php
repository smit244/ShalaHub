<?php

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require_once __DIR__ . '/../../PHPMailer-master/src/Exception.php';
require_once __DIR__ . '/../../PHPMailer-master/src/PHPMailer.php';
require_once __DIR__ . '/../../PHPMailer-master/src/SMTP.php';

function sendExamTimetableMail($conn, $class_id, $exam_id)
{
    $students = $conn->query("
    SELECT first_name,last_name,email
    FROM students
    WHERE class_id='$class_id'
");

    $timetable = $conn->query("
        SELECT
        s.subject_name,
        es.exam_date,
        es.start_time,
        es.end_time
        FROM exam_subjects es
        LEFT JOIN subjects s ON s.id=es.subject_id
        WHERE es.exam_id='$exam_id'
        ORDER BY es.exam_date ASC
    ");

    $rows = $timetable->fetchAll(PDO::FETCH_ASSOC);

    $table = '';

    foreach($rows as $row)
    {
        $table .= "
        <tr>
            <td>{$row['subject_name']}</td>
            <td>{$row['exam_date']}</td>
            <td>{$row['start_time']}</td>
            <td>{$row['end_time']}</td>
        </tr>";
    }

    while($student = $students->fetch(PDO::FETCH_ASSOC))
    {
        $mail = new PHPMailer(true);

        try{

            $mail->isSMTP();
            $mail->Host = 'smtp.gmail.com';
            $mail->SMTPAuth = true;

            $mail->Username = 'ssm07.tdec@gmail.com';
            $mail->Password = 'wnkwpzzrukmcgoxw';

            $mail->SMTPSecure = 'tls';
            $mail->Port = 587;

            $schoolName = isset($_SESSION['school_name']) ? $_SESSION['school_name'] : 'School Administration';
            $mail->setFrom('ssm07.tdec@gmail.com', $schoolName);

            $mail->addAddress($student['email']);

            $mail->isHTML(true);

            $mail->Subject = 'Exam Timetable Published';

            $student_name = $student['first_name'] . ' ' . $student['last_name'];

            require_once __DIR__ . '/../../includes/EmailTemplate.php';
            
            $contentHtml = "<div class=\"info-box\"><p>Your Exam Timetable has been published.</p></div>";
            $contentHtml .= "<table border='1' cellpadding='8' style='border-collapse: collapse; width: 100%;'>
                <tr style='background-color: #f3f4f6;'>
                    <th>Subject</th>
                    <th>Date</th>
                    <th>Start Time</th>
                    <th>End Time</th>
                </tr>
                $table
            </table>";
            $contentHtml .= "<p style='margin-top: 20px;'>Best of Luck for your exams!</p>";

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

        } catch(Exception $e){
        }
    }
}