<?php

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require_once __DIR__ . '/../../PHPMailer-master/src/Exception.php';
require_once __DIR__ . '/../../PHPMailer-master/src/PHPMailer.php';
require_once __DIR__ . '/../../PHPMailer-master/src/SMTP.php';
require_once __DIR__ . '/../../includes/EmailTemplate.php';

function sendAssignmentEmail($student, $assignment) {
    $student_name = $student['first_name'] . ' ' . $student['last_name'];
    $mail = new PHPMailer(true);

    try {
        $mail->isSMTP();
        $mail->Host = 'smtp.gmail.com';
        $mail->SMTPAuth = true;
        $mail->Username = 'ssm07.tdec@gmail.com';
        $mail->Password = 'lrnu cbzp ojfb mjfq'; // From school-admin/helpers/send_result_email.php
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port = 587;

        $schoolName = isset($_SESSION['school_name']) ? $_SESSION['school_name'] : 'School Administration';
        $mail->setFrom('ssm07.tdec@gmail.com', $schoolName);
        $mail->addAddress($student['email']);

        $mail->isHTML(true);
        $mail->Subject = 'New Assignment Published: ' . $assignment['title'];

        $contentHtml = "<div class=\"info-box\"><p>New Assignment: {$assignment['title']}</p></div>";
        $contentHtml .= "<p>A new assignment has been published for your class. Please review the details below:</p>";
        $contentHtml .= "<div style=\"background-color: #f8fafc; padding: 15px; border-radius: 8px; margin-top: 20px; border: 1px solid #e2e8f0;\">";
        $contentHtml .= "<p style=\"margin: 5px 0;\"><b>Subject:</b> {$assignment['subject_name']}</p>";
        $contentHtml .= "<p style=\"margin: 5px 0;\"><b>Type:</b> {$assignment['type']}</p>";
        $contentHtml .= "<p style=\"margin: 5px 0;\"><b>Due Date:</b> " . date('M d, Y h:i A', strtotime($assignment['due_date'])) . "</p>";
        $contentHtml .= "<p style=\"margin: 5px 0;\"><b>Total Marks:</b> {$assignment['total_marks']}</p>";
        $contentHtml .= "</div>";
        $contentHtml .= "<p style=\"margin-top: 20px;\">Log in to your student portal to view full instructions and submit your work.</p>";

        $mail->Body = EmailTemplate::getTemplate($student_name, $contentHtml);
        $mail->send();
        return true;
    } catch (Exception $e) {
        error_log($mail->ErrorInfo);
        return false;
    }
}

function sendAssignmentResultEmail($student, $assignment, $submission) {
    $student_name = $student['first_name'] . ' ' . $student['last_name'];
    $mail = new PHPMailer(true);

    try {
        $mail->isSMTP();
        $mail->Host = 'smtp.gmail.com';
        $mail->SMTPAuth = true;
        $mail->Username = 'ssm07.tdec@gmail.com';
        $mail->Password = 'lrnu cbzp ojfb mjfq';
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port = 587;

        $schoolName = isset($_SESSION['school_name']) ? $_SESSION['school_name'] : 'School Administration';
        $mail->setFrom('ssm07.tdec@gmail.com', $schoolName);
        $mail->addAddress($student['email']);

        $mail->isHTML(true);
        $mail->Subject = 'Assignment Result Published: ' . $assignment['title'];

        $contentHtml = "<div class=\"info-box\"><p>Assignment Evaluated: {$assignment['title']}</p></div>";
        $contentHtml .= "<p>Your assignment has been evaluated. Please find your result details below:</p>";
        
        $marks = isset($submission['marks_obtained']) ? floatval($submission['marks_obtained']) : 0;
        
        $contentHtml .= "<div style=\"background-color: #f8fafc; padding: 15px; border-radius: 8px; margin-top: 20px; border: 1px solid #e2e8f0;\">";
        $contentHtml .= "<p style=\"margin: 5px 0;\"><b>Subject:</b> {$assignment['subject_name']}</p>";
        $contentHtml .= "<p style=\"margin: 5px 0;\"><b>Marks Obtained:</b> <strong>{$marks}</strong> / {$assignment['total_marks']}</p>";
        
        if (!empty($submission['teacher_feedback'])) {
            $contentHtml .= "<p style=\"margin: 15px 0 5px 0;\"><b>Teacher Feedback:</b></p>";
            $contentHtml .= "<p style=\"margin: 0; font-style: italic; color: #4b5563;\">\"" . nl2br(htmlspecialchars($submission['teacher_feedback'])) . "\"</p>";
        }
        $contentHtml .= "</div>";

        $mail->Body = EmailTemplate::getTemplate($student_name, $contentHtml);
        $mail->send();
        return true;
    } catch (Exception $e) {
        error_log($mail->ErrorInfo);
        return false;
    }
}
