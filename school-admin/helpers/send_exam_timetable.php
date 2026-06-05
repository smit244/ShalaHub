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
            $mail->Password = 'lrnu cbzp ojfb mjfq';

            $mail->SMTPSecure = 'tls';
            $mail->Port = 587;

            $mail->setFrom('ssm07.tdec@gmail.com','ShalaHub ERP');

            $mail->addAddress($student['email']);

            $mail->isHTML(true);

            $mail->Subject = 'Exam Timetable Published';

            $student_name = $student['first_name'] . ' ' . $student['last_name'];

            $mail->Body = "
            <h3>Dear {$student_name}</h3>
            <p>Your Exam Timetable has been published.</p>

            <table border='1' cellpadding='8'>
                <tr>
                    <th>Subject</th>
                    <th>Date</th>
                    <th>Start Time</th>
                    <th>End Time</th>
                </tr>
                $table
            </table>

            <br>
            Best of Luck
            <br>
            ShalaHub ERP
            ";

            $mail->send();

        } catch(Exception $e){
        }
    }
}