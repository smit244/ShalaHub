<?php

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require_once __DIR__ . '/../../PHPMailer-master/src/Exception.php';
require_once __DIR__ . '/../../PHPMailer-master/src/PHPMailer.php';
require_once __DIR__ . '/../../PHPMailer-master/src/SMTP.php';
require_once __DIR__ . '/../../includes/EmailTemplate.php';
require_once __DIR__ . '/../../libs/fpdf/fpdf.php';

function sendAssignmentEmail($student, $assignment) {
    $student_name = $student['first_name'] . ' ' . $student['last_name'];
    $mail = new PHPMailer(true);

    try {
        // Load SMTP config if not defined
        if (!defined('SMTP_HOST')) {
            require_once __DIR__ . '/../../Super admin/config/smtp.php';
        }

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
        $mail->addAddress($student['email']);

        $mail->isHTML(true);
        $mail->Subject = 'New Assignment Published: ' . $assignment['title'];

        // Generate PDF attachment using FPDF
        $pdf = new FPDF();
        $pdf->AddPage();
        
        $pdf->SetFont('Arial', 'B', 16);
        $pdf->Cell(0, 10, 'New Assignment: ' . $assignment['title'], 0, 1, 'C');
        $pdf->Ln(10);
        
        $pdf->SetFont('Arial', 'B', 12);
        $pdf->Cell(40, 10, 'Subject: ');
        $pdf->SetFont('Arial', '', 12);
        $pdf->Cell(0, 10, $assignment['subject_name'], 0, 1);
        
        $pdf->SetFont('Arial', 'B', 12);
        $pdf->Cell(40, 10, 'Type: ');
        $pdf->SetFont('Arial', '', 12);
        $pdf->Cell(0, 10, $assignment['type'], 0, 1);
        
        $pdf->SetFont('Arial', 'B', 12);
        $pdf->Cell(40, 10, 'Due Date: ');
        $pdf->SetFont('Arial', '', 12);
        $pdf->Cell(0, 10, date('M d, Y h:i A', strtotime($assignment['due_date'])), 0, 1);
        
        $pdf->SetFont('Arial', 'B', 12);
        $pdf->Cell(40, 10, 'Total Marks: ');
        $pdf->SetFont('Arial', '', 12);
        $pdf->Cell(0, 10, $assignment['total_marks'], 0, 1);
        
        $pdf->Ln(10);
        $pdf->SetFont('Arial', 'I', 10);
        $pdf->Cell(0, 10, 'Log in to your student portal to view full instructions and submit your work.', 0, 1, 'C');

        $pdfContent = $pdf->Output('S');
        $mail->addStringAttachment($pdfContent, 'Assignment_Details.pdf');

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

function sendAssignmentResultEmail($student, $assignment, $submission) {
    $student_name = $student['first_name'] . ' ' . $student['last_name'];
    $mail = new PHPMailer(true);

    try {
        // Load SMTP config if not defined
        if (!defined('SMTP_HOST')) {
            require_once __DIR__ . '/../../Super admin/config/smtp.php';
        }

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
        $mail->addAddress($student['email']);

        $mail->isHTML(true);
        $mail->Subject = 'Assignment Result Published: ' . $assignment['title'];

        $marks = isset($submission['marks_obtained']) ? floatval($submission['marks_obtained']) : 0;

        // Generate PDF attachment using FPDF
        $pdf = new FPDF();
        $pdf->AddPage();
        
        $pdf->SetFont('Arial', 'B', 16);
        $pdf->Cell(0, 10, 'Assignment Evaluated: ' . $assignment['title'], 0, 1, 'C');
        $pdf->Ln(10);
        
        $pdf->SetFont('Arial', 'B', 12);
        $pdf->Cell(45, 10, 'Subject: ');
        $pdf->SetFont('Arial', '', 12);
        $pdf->Cell(0, 10, $assignment['subject_name'], 0, 1);
        
        $pdf->SetFont('Arial', 'B', 12);
        $pdf->Cell(45, 10, 'Marks Obtained: ');
        $pdf->SetFont('Arial', '', 12);
        $pdf->Cell(0, 10, $marks . ' / ' . $assignment['total_marks'], 0, 1);
        
        if (!empty($submission['teacher_feedback'])) {
            $pdf->Ln(5);
            $pdf->SetFont('Arial', 'B', 12);
            $pdf->Cell(0, 10, 'Teacher Feedback: ', 0, 1);
            $pdf->SetFont('Arial', 'I', 12);
            $pdf->MultiCell(0, 10, '"' . strip_tags($submission['teacher_feedback']) . '"');
        }

        $pdfContent = $pdf->Output('S');
        $mail->addStringAttachment($pdfContent, 'Assignment_Result.pdf');

        $contentHtml = "<div class=\"info-box\"><p>Assignment Evaluated: {$assignment['title']}</p></div>";
        $contentHtml .= "<p>Your assignment has been evaluated. Please find your result details below:</p>";
        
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
