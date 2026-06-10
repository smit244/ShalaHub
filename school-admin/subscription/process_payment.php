<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/shalahub/includes/security.php';
require_once __DIR__ . '/../../Super admin/config/database.php';
require_once __DIR__ . '/../../Super admin/config/smtp.php';

if (!isset($_SESSION['school_admin_id'])) {
    header("Location: ../login.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $plan_id = $_POST['plan_id'] ?? 0;
    $amount = $_POST['amount'] ?? 0;
    $plan_name = $_POST['plan_name'] ?? '';
    $school_id = $_SESSION['school_id'];
    
    if (!$plan_id) {
        header("Location: upgrade.php");
        exit;
    }

    $database = new Database();
    $conn = $database->getConnection();

    try {
        $conn->beginTransaction();

        // 1. Create Invoice
        $invoiceNum = 'INV-' . strtoupper(uniqid());
        $invQuery = "INSERT INTO school_invoices (school_id, amount, status, payment_date, due_date, invoice_number) 
                     VALUES (:sid, :amt, 'paid', CURDATE(), CURDATE(), :invnum)";
        $invStmt = $conn->prepare($invQuery);
        $invStmt->bindParam(':sid', $school_id);
        $invStmt->bindParam(':amt', $amount);
        $invStmt->bindParam(':invnum', $invoiceNum);
        $invStmt->execute();
        
        $invoice_id = $conn->lastInsertId();

        // 2. Create Subscription
        // 30 days from now
        $endDate = date('Y-m-d', strtotime('+30 days'));
        
        $subQuery = "INSERT INTO subscriptions (school_id, plan_name, amount, start_date, end_date, status) 
                     VALUES (:sid, :pname, :amt, CURDATE(), :endd, 'active')";
        $subStmt = $conn->prepare($subQuery);
        $subStmt->bindParam(':sid', $school_id);
        $subStmt->bindParam(':pname', $plan_name);
        $subStmt->bindParam(':amt', $amount);
        $subStmt->bindParam(':endd', $endDate);
        $subStmt->execute();

        $sub_id = $conn->lastInsertId();

        // Update invoice with sub_id
        $updInv = $conn->prepare("UPDATE school_invoices SET subscription_id = :subid WHERE id = :invid");
        $updInv->bindParam(':subid', $sub_id);
        $updInv->bindParam(':invid', $invoice_id);
        $updInv->execute();

        // 3. Make sure school status is active and trial is extended or ignored since they have a sub
        $updSchool = $conn->prepare("UPDATE schools SET status = 'active', trial_ends_at = :endd WHERE id = :sid");
        $updSchool->bindParam(':endd', $endDate);
        $updSchool->bindParam(':sid', $school_id);
        $updSchool->execute();
        
        // Update Session
        $_SESSION['trial_ends_at'] = $endDate;

        $conn->commit();
        
        // 4. Send Email Notification
        $schoolEmail = '';
        $stmt = $conn->prepare("SELECT email, school_name FROM schools WHERE id = :id");
        $stmt->bindParam(':id', $school_id);
        $stmt->execute();
        $schoolData = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($schoolData && !empty($schoolData['email'])) {
            $to = $schoolData['email'];
            $subject = "Receipt: Subscription Purchase - ShalaHub";
            
            $emailBody = "
            <div style='font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto; padding: 20px; border: 1px solid #e5e7eb; border-radius: 8px;'>
                <div style='text-align: center; margin-bottom: 20px;'>
                    <h1 style='color: #2563eb; margin: 0;'>ShalaHub</h1>
                    <p style='color: #6b7280; margin: 5px 0 0 0;'>Subscription Receipt</p>
                </div>
                <h2 style='color: #1f2937;'>Hello {$schoolData['school_name']},</h2>
                <p style='color: #4b5563; line-height: 1.6;'>Thank you for purchasing the <b>{$plan_name}</b> subscription plan.</p>
                
                <div style='background: #f8fafc; padding: 20px; border-radius: 8px; margin: 20px 0; border: 1px solid #e2e8f0;'>
                    <p style='margin: 0 0 10px 0; font-size: 15px;'><b>Invoice Number:</b> {$invoiceNum}</p>
                    <p style='margin: 0 0 10px 0; font-size: 15px;'><b>Amount Paid:</b> Rs. " . number_format($amount, 2) . "</p>
                    <p style='margin: 0; font-size: 15px;'><b>Valid Until:</b> " . date('d M, Y', strtotime($endDate)) . "</p>
                </div>
                
                <p style='color: #4b5563;'>You can now enjoy the full features of your plan.</p>
                <hr style='border: none; border-top: 1px solid #e5e7eb; margin: 20px 0;'>
                <p style='color: #9ca3af; font-size: 12px; text-align: center;'>This is an automated message from ShalaHub. Please do not reply to this email.</p>
            </div>";
            
            sendEmail($to, $subject, $emailBody);
        }
        
        $_SESSION['success'] = "Payment successful! You are now subscribed to the $plan_name plan.";
        header("Location: index.php");
        exit;

    } catch (PDOException $e) {
        $conn->rollBack();
        $_SESSION['error'] = "Payment failed: " . $e->getMessage();
        header("Location: upgrade.php");
        exit;
    }
} else {
    header("Location: upgrade.php");
    exit;
}
?>
