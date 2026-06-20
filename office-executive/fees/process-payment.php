<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/shalahub/includes/security.php';
require_once __DIR__ . '/../../Super admin/config/database.php';

// Include PHPMailer
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require_once __DIR__ . '/../../PHPMailer-master/src/Exception.php';
require_once __DIR__ . '/../../PHPMailer-master/src/PHPMailer.php';
require_once __DIR__ . '/../../PHPMailer-master/src/SMTP.php';

// Check if user is logged in
if (!isset($_SESSION['office_executive_id']) || !isset($_SESSION['school_id'])) {
    header("Location: ../../index.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $student_id = $_POST['student_id'] ?? 0;
    $amount = $_POST['amount'] ?? 0;
    $payment_mode = $_POST['payment_method'] ?? 'Cash';
    
    if (empty($student_id) || empty($amount) || $amount <= 0) {
        $_SESSION['error'] = "Invalid payment details.";
        header("Location: fee-collection.php");
        exit();
    }
    
    $database = new Database();
    $conn = $database->getConnection();
    
    if ($conn) {
        try {
            $receipt_no = 'REC-' . strtoupper(uniqid());
            $payment_date = date('Y-m-d');
            
            // Validate that amount doesn't exceed due amount
            // Calculate Total Fee
            $fee_stmt = $conn->prepare("SELECT SUM(amount) FROM fee_structure WHERE school_id = :sid AND (class_id = :cid OR class_id = 0 OR class_id IS NULL) AND status = 'active'");
            
            // Get student class and school
            $stu_stmt = $conn->prepare("SELECT school_id, class_id FROM students WHERE id = :stid");
            $stu_stmt->execute([':stid' => $student_id]);
            $stu_data = $stu_stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$stu_data) {
                $_SESSION['error'] = "Student not found.";
                header("Location: fee-collection.php");
                exit();
            }
            
            $fee_stmt->execute([':sid' => $stu_data['school_id'], ':cid' => $stu_data['class_id']]);
            $total_fee = $fee_stmt->fetchColumn() ?: 0;
            
            // Calculate Paid
            $paid_stmt = $conn->prepare("SELECT SUM(amount) FROM fee_payments WHERE student_id = :stid");
            $paid_stmt->execute([':stid' => $student_id]);
            $paid_amount = $paid_stmt->fetchColumn() ?: 0;
            
            $due_amount = max(0, $total_fee - $paid_amount);
            
            if ($amount > $due_amount) {
                $_SESSION['error'] = "Amount exceeds the due balance (₹" . number_format($due_amount, 2) . ").";
                header("Location: fee-collection.php");
                exit();
            }

            // Prevent duplicate payments (same student, same amount, same date, same mode)
            $dup_stmt = $conn->prepare("SELECT id FROM fee_payments WHERE student_id = :stid AND amount = :amt AND payment_date = :pdate AND payment_mode = :pmode");
            $dup_stmt->execute([
                ':stid' => $student_id,
                ':amt' => $amount,
                ':pdate' => $payment_date,
                ':pmode' => $payment_mode
            ]);
            
            if ($dup_stmt->rowCount() > 0) {
                $_SESSION['error'] = "A payment of ₹" . number_format($amount, 2) . " via " . $payment_mode . " was already recorded today for this student.";
                header("Location: fee-collection.php");
                exit();
            }

            
            // Insert Payment
            $query = "INSERT INTO fee_payments (student_id, amount, payment_date, payment_mode, receipt_no) 
                      VALUES (:student_id, :amount, :payment_date, :payment_mode, :receipt_no)";
            $stmt = $conn->prepare($query);
            $stmt->bindParam(':student_id', $student_id);
            $stmt->bindParam(':amount', $amount);
            $stmt->bindParam(':payment_date', $payment_date);
            $stmt->bindParam(':payment_mode', $payment_mode);
            $stmt->bindParam(':receipt_no', $receipt_no);
            
            if ($stmt->execute()) {
                $_SESSION['success'] = "Payment of ₹" . number_format($amount, 2) . " successfully processed.";
                
                // Fetch student details for email
                $student_stmt = $conn->prepare("SELECT first_name, last_name, email FROM students WHERE id = :id");
                $student_stmt->execute([':id' => $student_id]);
                $student = $student_stmt->fetch(PDO::FETCH_ASSOC);
                
                if ($student && !empty($student['email'])) {
                    $student_name = $student['first_name'] . ' ' . $student['last_name'];
                    $student_email = $student['email'];
                    
                    // HTML Email Body
                    require_once __DIR__ . '/../../includes/EmailTemplate.php';
                    
                    $contentHtml = "<div class=\"info-box\"><p>We have successfully received your fee payment.</p></div>";
                    $contentHtml .= "<p style='font-size: 15px; color: #4b5563;'>Below are your receipt details:</p>";
                    
                    $contentHtml .= "<div class='overflow-x-auto'>
<table style='width: 100%; border-collapse: collapse; margin-top: 20px;'>
                                <tr>
                                    <td style='padding: 10px; border-bottom: 1px solid #e5e7eb; color: #6b7280; font-weight: bold;'>Receipt No:</td>
                                    <td style='padding: 10px; border-bottom: 1px solid #e5e7eb; color: #111827; text-align: right;'>{$receipt_no}</td>
                                </tr>
                                <tr>
                                    <td style='padding: 10px; border-bottom: 1px solid #e5e7eb; color: #6b7280; font-weight: bold;'>Date:</td>
                                    <td style='padding: 10px; border-bottom: 1px solid #e5e7eb; color: #111827; text-align: right;'>{$payment_date}</td>
                                </tr>
                                <tr>
                                    <td style='padding: 10px; border-bottom: 1px solid #e5e7eb; color: #6b7280; font-weight: bold;'>Amount Paid:</td>
                                    <td style='padding: 10px; border-bottom: 1px solid #e5e7eb; color: #111827; text-align: right; font-weight: bold;'>₹" . number_format($amount, 2) . "</td>
                                </tr>
                                <tr>
                                    <td style='padding: 10px; border-bottom: 1px solid #e5e7eb; color: #6b7280; font-weight: bold;'>Payment Method:</td>
                                    <td style='padding: 10px; border-bottom: 1px solid #e5e7eb; color: #111827; text-align: right;'>{$payment_mode}</td>
                                </tr>
                            </table>
</div>";
                    $contentHtml .= "<p style='margin-top: 30px; font-size: 14px; color: #6b7280; text-align: center;'>Thank you for your payment.</p>";
                    
                    $email_body = EmailTemplate::getTemplate($student_name, $contentHtml);

                    // Send Email using native PHP mail()
                    $mail = new PHPMailer(true);
                    try {
                        // SMTP Configuration
                        $mail->isSMTP();
                        $mail->Host       = SMTP_HOST; 
                        $mail->SMTPAuth   = SMTP_AUTH;
                        $mail->Username   = SMTP_USERNAME; 
                        $mail->Password   = SMTP_PASSWORD; 
                        $mail->SMTPSecure = SMTP_SECURE;
                        $mail->Port       = SMTP_PORT;
                        $mail->CharSet    = 'UTF-8';
                        
                        // Anti-Spam Headers
                        $mail->addCustomHeader('X-Mailer', 'PHP/' . phpversion());
                        $mail->addCustomHeader('X-Auto-Response-Suppress', 'All');
                        $mail->addCustomHeader('Auto-Submitted', 'auto-generated');
                        
                        $schoolName = isset($_SESSION['school_name']) ? $_SESSION['school_name'] : 'School Administration';
                        $mail->setFrom(SMTP_FROM_EMAIL, $schoolName);
                        $mail->addAddress($student_email, $student_name);
                        
                        $mail->isHTML(true);
                        $mail->Subject = "Fee Payment Receipt - $receipt_no";
                        $mail->Body = $email_body;
                        
                        if($mail->send()) {
                            // Email sent successfully
                            // (We don't need to append anything here, it will just work silently)
                        }
                    } catch (Exception $e) {
                        // Ignore
                    }
                }
                
                // Redirect directly to the generated receipt view page
                header("Location: view-receipt.php?id=" . $receipt_no);
                exit();
                
            } else {
                $_SESSION['error'] = "Failed to process payment.";
            }
        } catch (PDOException $e) {
            $_SESSION['error'] = "Database error: " . $e->getMessage();
        }
    } else {
        $_SESSION['error'] = "Database connection failed.";
    }
    
    header("Location: fee-collection.php");
    exit();
} else {
    // If accessed directly
    header("Location: fee-collection.php");
    exit();
}
?>


