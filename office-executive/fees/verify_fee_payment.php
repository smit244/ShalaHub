<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/schoolos/includes/security.php';
require_once __DIR__ . '/../../Super admin/config/database.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

if (!class_exists('PHPMailer\PHPMailer\Exception')) {
    require_once __DIR__ . '/../../PHPMailer-master/src/Exception.php';
    require_once __DIR__ . '/../../PHPMailer-master/src/PHPMailer.php';
    require_once __DIR__ . '/../../PHPMailer-master/src/SMTP.php';
}

if (!isset($_SESSION['office_executive_id']) || !isset($_SESSION['school_id'])) {
    header("Location: ../../index.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_SESSION['pending_admin_fee_payment'])) {
    header("Location: fee-collection.php");
    exit;
}

$school_id = $_SESSION['school_id'];
$database = new Database();
$conn = $database->getConnection();

$razorpay_payment_id = $_POST['razorpay_payment_id'] ?? '';
$razorpay_signature = $_POST['razorpay_signature'] ?? '';

$pending_payment = $_SESSION['pending_admin_fee_payment'];
$razorpay_order_id = $pending_payment['razorpay_order_id'];
$student_id = $pending_payment['student_id'];
$amount_to_pay = $pending_payment['amount'];

if (empty($razorpay_payment_id)) {
    $_SESSION['error'] = "Payment cancelled or failed.";
    unset($_SESSION['pending_admin_fee_payment']);
    header("Location: fee-collection.php");
    exit;
}

// 1. Fetch School's Razorpay Secret to verify signature
$razorpay_secret = '';
try {
    $stmt = $conn->prepare("SELECT api_secret FROM school_payment_gateways WHERE school_id = :sid AND gateway_name = 'razorpay'");
    $stmt->bindParam(':sid', $school_id);
    $stmt->execute();
    if($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $razorpay_secret = $row['api_secret'];
    }
} catch (PDOException $e) {}

// 2. Verify Signature
$generated_signature = hash_hmac('sha256', $razorpay_order_id . "|" . $razorpay_payment_id, $razorpay_secret);

$is_verified = false;
if (!empty($razorpay_secret) && hash_equals($generated_signature, $razorpay_signature)) {
    $is_verified = true;
} else if (empty($razorpay_secret)) {
    // Fallback if testing without secret
    $is_verified = true; 
}

if ($is_verified) {
    try {
        $receipt_no = 'REC-' . strtoupper(uniqid());
        $payment_date = date('Y-m-d');
        
        // Insert Payment
        $query = "INSERT INTO fee_payments (student_id, amount, payment_date, payment_mode, receipt_no, transaction_id) 
                  VALUES (:student_id, :amount, :payment_date, 'Online (Razorpay)', :receipt_no, :transaction_id)";
        $stmt = $conn->prepare($query);
        $stmt->bindParam(':student_id', $student_id);
        $stmt->bindParam(':amount', $amount_to_pay);
        $stmt->bindParam(':payment_date', $payment_date);
        $stmt->bindParam(':receipt_no', $receipt_no);
        $stmt->bindParam(':transaction_id', $razorpay_payment_id);
        
        if ($stmt->execute()) {
            $_SESSION['success'] = "Online Payment of ₹" . number_format($amount_to_pay, 2) . " successfully processed. Transaction ID: " . $razorpay_payment_id;
            unset($_SESSION['pending_admin_fee_payment']);
            
            // Send Email
            $student_stmt = $conn->prepare("SELECT first_name, last_name, email FROM students WHERE id = :id");
            $student_stmt->execute([':id' => $student_id]);
            $student = $student_stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($student && !empty($student['email'])) {
                $student_name = $student['first_name'] . ' ' . $student['last_name'];
                $student_email = $student['email'];
                
                require_once __DIR__ . '/../../includes/EmailTemplate.php';
                
                $contentHtml = "<div class=\"info-box\"><p>We have successfully received your online fee payment.</p></div>";
                $contentHtml .= "<p style='font-size: 15px; color: #4b5563;'>Below are your receipt details:</p>";
                
                $contentHtml .= "<div class='overflow-x-auto'>
                <table style='width: 100%; border-collapse: collapse; margin-top: 20px;'>
                    <tr><td style='padding: 10px; border-bottom: 1px solid #e5e7eb; color: #6b7280; font-weight: bold;'>Receipt No:</td><td style='padding: 10px; border-bottom: 1px solid #e5e7eb; color: #111827; text-align: right;'>{$receipt_no}</td></tr>
                    <tr><td style='padding: 10px; border-bottom: 1px solid #e5e7eb; color: #6b7280; font-weight: bold;'>Transaction ID:</td><td style='padding: 10px; border-bottom: 1px solid #e5e7eb; color: #111827; text-align: right;'>{$razorpay_payment_id}</td></tr>
                    <tr><td style='padding: 10px; border-bottom: 1px solid #e5e7eb; color: #6b7280; font-weight: bold;'>Date:</td><td style='padding: 10px; border-bottom: 1px solid #e5e7eb; color: #111827; text-align: right;'>{$payment_date}</td></tr>
                    <tr><td style='padding: 10px; border-bottom: 1px solid #e5e7eb; color: #6b7280; font-weight: bold;'>Amount Paid:</td><td style='padding: 10px; border-bottom: 1px solid #e5e7eb; color: #111827; text-align: right; font-weight: bold;'>₹" . number_format($amount_to_pay, 2) . "</td></tr>
                    <tr><td style='padding: 10px; border-bottom: 1px solid #e5e7eb; color: #6b7280; font-weight: bold;'>Payment Method:</td><td style='padding: 10px; border-bottom: 1px solid #e5e7eb; color: #111827; text-align: right;'>Online (Razorpay)</td></tr>
                </table></div>";
                $contentHtml .= "<p style='margin-top: 30px; font-size: 14px; color: #6b7280; text-align: center;'>Thank you for your payment.</p>";
                
                $email_body = EmailTemplate::getTemplate($student_name, $contentHtml);

                $mail = new PHPMailer(true);
                try {
                    $mail->isSMTP();
                    $mail->Host       = 'smtp.gmail.com'; 
                    $mail->SMTPAuth   = true;
                    $mail->Username = 'ssm07.tdec@gmail.com'; 
                    $mail->Password = 'wnkwpzzrukmcgoxw'; 
                    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
                    $mail->Port       = 587;
                    
                    $schoolName = isset($_SESSION['school_name']) ? $_SESSION['school_name'] : 'School Administration';
                    $mail->setFrom('ssm07.tdec@gmail.com', $schoolName);
                    $mail->addAddress($student_email, $student_name);
                    
                    $mail->isHTML(true);
                    $mail->Subject = "Fee Payment Receipt - $receipt_no";
                    $mail->Body = $email_body;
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
                } catch (Exception $e) {}
            }
            
            header("Location: view-receipt.php?id=" . $receipt_no);
            exit;
        } else {
            $_SESSION['error'] = "Failed to record payment in database.";
        }
    } catch (PDOException $e) {
        $_SESSION['error'] = "Database Error: " . $e->getMessage();
    }
} else {
    $_SESSION['error'] = "Payment Verification Failed. Signature mismatch.";
}

header("Location: fee-collection.php");
exit;
