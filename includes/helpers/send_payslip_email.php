<?php

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require_once __DIR__ . '/../../PHPMailer-master/src/Exception.php';
require_once __DIR__ . '/../../PHPMailer-master/src/PHPMailer.php';
require_once __DIR__ . '/../../PHPMailer-master/src/SMTP.php';

function sendPayslipEmail($teacher, $payslip, $base_url_for_link = '/shalahub/')
{
    $teacher_name = $teacher['name'];
    $monthName = date('F', mktime(0, 0, 0, $payslip['month'], 10));
    $year = $payslip['year'];
    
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
        $mail->addAddress($teacher['email']);

        $mail->isHTML(true);

        $mail->Subject = "Salary Payslip - {$monthName} {$year}";

        require_once __DIR__ . '/../EmailTemplate.php';
        
        $net_salary = number_format($payslip['net_salary'], 2);
        
        $contentHtml = "<div class=\"info-box\"><p>Salary Processed for {$monthName} {$year}</p></div>";
        $contentHtml .= "<p>Your monthly salary has been successfully processed and paid.</p>";
        
        $contentHtml .= "<table border='1' cellpadding='8' style='border-collapse: collapse; width: 100%; max-width: 600px; margin-top: 20px;'>
            <tr style='background-color: #f3f4f6;'>
                <th colspan='2' style='text-align: left;'>Salary Summary</th>
            </tr>
            <tr>
                <td>Basic Salary</td>
                <td style='text-align: right; font-weight: bold;'>₹" . number_format($payslip['basic_salary'], 2) . "</td>
            </tr>
            <tr>
                <td>Total Allowances</td>
                <td style='text-align: right; font-weight: bold;'>₹" . number_format($payslip['allowances'] + $payslip['bonus'], 2) . "</td>
            </tr>
            <tr>
                <td>Total Deductions</td>
                <td style='text-align: right; font-weight: bold;'>₹" . number_format($payslip['deductions'] + $payslip['pf_deduction'] + $payslip['esic_deduction'] + $payslip['tax_deduction'] + $payslip['unpaid_leave_deduction'], 2) . "</td>
            </tr>
            <tr style='background-color: #eff6ff;'>
                <td style='color: #1e40af; font-weight: bold;'>Net Payable</td>
                <td style='text-align: right; color: #1e40af; font-weight: bold; font-size: 18px;'>₹{$net_salary}</td>
            </tr>
            <tr>
                <td>Payment Mode</td>
                <td style='text-align: right; font-weight: bold;'>" . htmlspecialchars($payslip['payment_method']) . "</td>
            </tr>
        </table>";
        
        $loginUrl = "http://" . $_SERVER['HTTP_HOST'] . $base_url_for_link;
        
        $contentHtml .= "<p style='margin-top: 25px;'>To view or download your detailed payslip, please log in to your portal and visit the <b>My HR</b> section.</p>";
        $contentHtml .= "<a href='{$loginUrl}' class='btn' style='background: #4f46e5; color: #ffffff; text-decoration: none; padding: 12px 25px; border-radius: 6px; font-weight: bold; display: inline-block; margin-top: 10px;'>Login to Portal</a>";
        
        $mail->Body = EmailTemplate::getTemplate($teacher_name, $contentHtml);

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
