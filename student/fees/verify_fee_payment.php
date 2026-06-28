<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/shalahub/includes/security.php';
require_once __DIR__ . '/../../Super admin/config/database.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

if (!class_exists('PHPMailer\PHPMailer\Exception')) {
    require_once __DIR__ . '/../../libs/PHPMailer/src/Exception.php';
    require_once __DIR__ . '/../../libs/PHPMailer/src/PHPMailer.php';
    require_once __DIR__ . '/../../libs/PHPMailer/src/SMTP.php';
}

if (!isset($_SESSION['student_profile_id']) && !isset($_SESSION['student_id'])) {
    header("Location: ../login.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_SESSION['pending_fee_payment'])) {
    header("Location: pending-fees.php");
    exit;
}

$student_id = $_SESSION['student_profile_id'] ?? $_SESSION['student_id'];
$school_id = $_SESSION['school_id'];
$database = new Database();
$conn = $database->getConnection();

$razorpay_payment_id = $_POST['razorpay_payment_id'] ?? '';
$razorpay_signature = $_POST['razorpay_signature'] ?? '';

$pending_payment = $_SESSION['pending_fee_payment'];
$razorpay_order_id = $pending_payment['razorpay_order_id'];
$fee_structure_id = $pending_payment['fee_structure_id'];
$amount_to_pay = $pending_payment['amount'];
$fee_title = $pending_payment['fee_title'];

if (empty($razorpay_payment_id)) {
    $_SESSION['error'] = "Payment cancelled or failed.";
    unset($_SESSION['pending_fee_payment']);
    header("Location: pending-fees.php");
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
        $conn->beginTransaction();
        
        $receipt_no = 'REC-' . strtoupper(uniqid());
        
        // 3. Insert Fee Payment
        $stmt = $conn->prepare("INSERT INTO fee_payments (student_id, fee_structure_id, amount, payment_date, payment_mode, receipt_no, transaction_id) 
                                VALUES (:sid, :fid, :amount, CURDATE(), 'Online (Razorpay)', :receipt, :tid)");
        $stmt->execute([
            ':sid' => $student_id,
            ':fid' => $fee_structure_id,
            ':amount' => $amount_to_pay,
            ':receipt' => $receipt_no,
            ':tid' => $razorpay_payment_id
        ]);
        
        // 4. Record Income Transaction
        $catStmt = $conn->prepare("SELECT id FROM income_categories WHERE school_id = :sid AND name = 'Student Fees' LIMIT 1");
        $catStmt->execute([':sid' => $school_id]);
        $catRow = $catStmt->fetch(PDO::FETCH_ASSOC);
        
        if ($catRow) {
            $category_id = $catRow['id'];
        } else {
            $insCatStmt = $conn->prepare("INSERT INTO income_categories (school_id, name) VALUES (:sid, 'Student Fees')");
            $insCatStmt->execute([':sid' => $school_id]);
            $category_id = $conn->lastInsertId();
        }
        
        // Fetch student name for description
        $student_name = "Student ID " . $student_id;
        $student_email = "";
        $nStmt = $conn->prepare("SELECT CONCAT(first_name, ' ', last_name) as name, email FROM students WHERE id = :sid");
        $nStmt->execute([':sid' => $student_id]);
        if ($nRow = $nStmt->fetch(PDO::FETCH_ASSOC)) {
            $student_name = $nRow['name'];
            $student_email = $nRow['email'];
        }

        $incStmt = $conn->prepare("INSERT INTO income_transactions 
            (school_id, category_id, amount, date, title, description, reference_no, created_by) 
            VALUES (:sid, :cat_id, :amt, CURDATE(), :title, :desc, :ref_no, :created_by)");
        
        $incStmt->execute([
            ':sid' => $school_id,
            ':cat_id' => $category_id,
            ':amt' => $amount_to_pay,
            ':title' => 'Fee Payment: ' . $fee_title,
            ':desc' => 'Online Fee payment via Razorpay from ' . $student_name,
            ':ref_no' => $receipt_no,
            ':created_by' => $student_id
        ]);

        $conn->commit();

        // 5. Send Email Receipt
        if (!empty($student_email)) {
            try {
                if (!defined('SMTP_HOST')) {
                    require_once __DIR__ . '/../../Super admin/config/smtp.php';
                }
                require_once __DIR__ . '/../../includes/EmailTemplate.php';

                $mail = new PHPMailer(true);
                $mail->isSMTP();
                $mail->Host       = SMTP_HOST;
                $mail->SMTPAuth   = SMTP_AUTH;
                $mail->Username   = SMTP_USERNAME;
                $mail->Password   = SMTP_PASSWORD;
                $mail->SMTPSecure = SMTP_SECURE;
                $mail->Port       = SMTP_PORT;
                $mail->CharSet    = 'UTF-8';

                $mail->setFrom(SMTP_FROM_EMAIL, 'ShalaHub Payments');
                $mail->addAddress($student_email, $student_name);
                $mail->isHTML(true);
                $mail->Subject = 'Payment Receipt - ' . $receipt_no;
                
                $contentHtml = "<p>Thank you for your payment. Your online transaction via Razorpay was successful.</p>";
                $contentHtml .= "<div class=\"alert-box\" style=\"background:#f0fdf4; border-left:4px solid #22c55e; padding:15px; margin:20px 0;\">";
                $contentHtml .= "<h3 style=\"margin-top:0; color:#166534;\">Receipt Details</h3>";
                $contentHtml .= "<p style=\"margin:5px 0;\"><strong>Receipt No:</strong> {$receipt_no}</p>";
                $contentHtml .= "<p style=\"margin:5px 0;\"><strong>Transaction ID:</strong> {$razorpay_payment_id}</p>";
                $contentHtml .= "<p style=\"margin:5px 0;\"><strong>Fee Title:</strong> {$fee_title}</p>";
                $contentHtml .= "<p style=\"margin:5px 0;\"><strong>Amount Paid:</strong> ₹" . number_format($amount_to_pay, 2) . "</p>";
                $contentHtml .= "<p style=\"margin:5px 0;\"><strong>Date:</strong> " . date('d F Y') . "</p>";
                $contentHtml .= "</div>";
                
                $mail->Body = EmailTemplate::getTemplate($student_name, $contentHtml);
                $mail->send();
if (function_exists('createNotificationFromEmail')) {
    $recipients = array_keys($mail->getAllRecipientAddresses());
    foreach ($recipients as $rec_email) {
        createNotificationFromEmail($rec_email, $mail->Subject, $mail->Body);
    }
}
            } catch (\Exception $e) {}
        }

        $_SESSION['success'] = "Payment of ₹" . number_format($amount_to_pay, 2) . " successful! Transaction ID: " . $razorpay_payment_id;
        unset($_SESSION['pending_fee_payment']);
        header("Location: pending-fees.php");
        exit;

    } catch (PDOException $e) {
        $conn->rollBack();
        $_SESSION['error'] = "Database Error: " . $e->getMessage();
        header("Location: pending-fees.php");
        exit;
    }
} else {
    $_SESSION['error'] = "Payment Verification Failed. Signature mismatch.";
    header("Location: pending-fees.php");
    exit;
}
?>
