<?php
// Load PHPMailer
require_once __DIR__ . '/../../PHPMailer-master/src/Exception.php';
require_once __DIR__ . '/../../PHPMailer-master/src/PHPMailer.php';
require_once __DIR__ . '/../../PHPMailer-master/src/SMTP.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

function sendEmail($to, $subject, $message) {
    $mail = new PHPMailer(true);

    try {
        // Server settings
        $mail->isSMTP();
        $mail->Host       = 'smtp.gmail.com';
        $mail->SMTPAuth   = true;
        $mail->Username   = 'ssm07.tdec@gmail.com';
        $mail->Password   = 'oser lhgl epui cgqq';
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = 587;
        $mail->CharSet    = 'UTF-8';
        
        // Enable SMTP debug logging to file (set to 0 in production)
        $mail->SMTPDebug  = 2;
        $mail->Debugoutput = function($str, $level) {
            $logFile = __DIR__ . '/../../school-admin/uploads/email_debug.log';
            file_put_contents($logFile, date('Y-m-d H:i:s') . " [{$level}] {$str}", FILE_APPEND);
        };

        // Recipients
        $mail->setFrom('ssm07.tdec@gmail.com', 'ShalaHub Admin');
        $mail->addAddress($to);
        $mail->addReplyTo('ssm07.tdec@gmail.com', 'ShalaHub Support');

        // Content
        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body    = $message;
        $mail->AltBody = strip_tags($message);

        $mail->send();
        error_log("Email sent successfully to: {$to}");
        return true;
    } catch (Exception $e) {
        error_log("Email FAILED to {$to}. Mailer Error: {$mail->ErrorInfo}");
        return false;
    }
}
?>
