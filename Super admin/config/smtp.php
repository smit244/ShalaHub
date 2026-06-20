<?php
// Load PHPMailer
require_once __DIR__ . '/../../PHPMailer-master/src/Exception.php';
require_once __DIR__ . '/../../PHPMailer-master/src/PHPMailer.php';
require_once __DIR__ . '/../../PHPMailer-master/src/SMTP.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

// Centralized SMTP Server Configuration (User can edit these to change the sender email)
if (!defined('SMTP_HOST')) define('SMTP_HOST', 'smtp.gmail.com');
if (!defined('SMTP_PORT')) define('SMTP_PORT', 587);
if (!defined('SMTP_AUTH')) define('SMTP_AUTH', true);
if (!defined('SMTP_USERNAME')) define('SMTP_USERNAME', 'ssm07.tdec@gmail.com');
if (!defined('SMTP_PASSWORD')) define('SMTP_PASSWORD', 'wnkwpzzrukmcgoxw');
if (!defined('SMTP_SECURE')) define('SMTP_SECURE', PHPMailer::ENCRYPTION_STARTTLS);
if (!defined('SMTP_FROM_EMAIL')) define('SMTP_FROM_EMAIL', 'ssm07.tdec@gmail.com');
if (!defined('SMTP_FROM_NAME')) define('SMTP_FROM_NAME', 'ShalaHub Admin');

function sendEmail($to, $subject, $message, $fromName = null, $replyTo = null) {
    $mail = new PHPMailer(true);

    try {
        // Server settings
        $mail->isSMTP();
        $mail->Host       = SMTP_HOST;
        $mail->SMTPAuth   = SMTP_AUTH;
        $mail->Username   = SMTP_USERNAME;
        $mail->Password   = SMTP_PASSWORD;
        $mail->SMTPSecure = SMTP_SECURE;
        $mail->Port       = SMTP_PORT;
        $mail->CharSet    = 'UTF-8';
        
        // Anti-Spam Headers to avoid landing in Spam folder
        $mail->addCustomHeader('X-Mailer', 'PHP/' . phpversion());
        $mail->addCustomHeader('X-Auto-Response-Suppress', 'All');
        $mail->addCustomHeader('Auto-Submitted', 'auto-generated');
        
        // Enable SMTP debug logging to file (set to 0 in production)
        $mail->SMTPDebug  = 0;
        $mail->Debugoutput = function($str, $level) {
            $logFile = __DIR__ . '/../../school-admin/uploads/email_debug.log';
            file_put_contents($logFile, date('Y-m-d H:i:s') . " [{$level}] {$str}", FILE_APPEND);
        };

        // Recipients
        $actualFromName = $fromName ?: SMTP_FROM_NAME;
        $mail->setFrom(SMTP_FROM_EMAIL, $actualFromName);
        $mail->addAddress($to);
        
        if ($replyTo) {
            $mail->addReplyTo($replyTo);
        } else {
            $mail->addReplyTo(SMTP_FROM_EMAIL, $actualFromName);
        }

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
