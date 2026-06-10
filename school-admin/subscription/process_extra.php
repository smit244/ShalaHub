<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/shalahub/includes/security.php';
require_once __DIR__ . '/../../Super admin/config/database.php';
require_once __DIR__ . '/../../Super admin/config/smtp.php';

if (!isset($_SESSION['school_admin_id'])) {
    header("Location: ../login.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $subscription_id = $_POST['subscription_id'] ?? 0;
    $qty_students = (int)($_POST['qty_students'] ?? 0);
    $qty_teachers = (int)($_POST['qty_teachers'] ?? 0);
    $total_amount = (float)($_POST['total_amount'] ?? 0);
    $school_id = $_SESSION['school_id'];
    
    if (!$subscription_id || ($qty_students == 0 && $qty_teachers == 0)) {
        header("Location: buy_extra.php");
        exit;
    }

    $database = new Database();
    $conn = $database->getConnection();

    try {
        $conn->beginTransaction();

        // 1. Create Invoice for Add-ons
        $invoiceNum = 'INV-EXT-' . strtoupper(uniqid());
        $invQuery = "INSERT INTO school_invoices (school_id, subscription_id, amount, status, payment_date, due_date, invoice_number) 
                     VALUES (:sid, :subid, :amt, 'paid', CURDATE(), CURDATE(), :invnum)";
        $invStmt = $conn->prepare($invQuery);
        $invStmt->bindParam(':sid', $school_id);
        $invStmt->bindParam(':subid', $subscription_id);
        $invStmt->bindParam(':amt', $total_amount);
        $invStmt->bindParam(':invnum', $invoiceNum);
        $invStmt->execute();
        
        // 2. Update Subscription
        $subQuery = "UPDATE subscriptions SET extra_students = extra_students + :estu, extra_teachers = extra_teachers + :etea WHERE id = :id AND school_id = :sid";
        $subStmt = $conn->prepare($subQuery);
        $subStmt->bindParam(':estu', $qty_students);
        $subStmt->bindParam(':etea', $qty_teachers);
        $subStmt->bindParam(':id', $subscription_id);
        $subStmt->bindParam(':sid', $school_id);
        $subStmt->execute();

        $conn->commit();
        
        // 3. Send Email Notification
        $schoolEmail = '';
        $stmt = $conn->prepare("SELECT email, school_name FROM schools WHERE id = :id");
        $stmt->bindParam(':id', $school_id);
        $stmt->execute();
        $schoolData = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($schoolData && !empty($schoolData['email'])) {
            $to = $schoolData['email'];
            $subject = "Receipt: Extra Capacity Purchase - ShalaHub";
            
            $emailBody = "
            <div style='font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto; padding: 20px; border: 1px solid #e5e7eb; border-radius: 8px;'>
                <div style='text-align: center; margin-bottom: 20px;'>
                    <h1 style='color: #2563eb; margin: 0;'>ShalaHub</h1>
                    <p style='color: #6b7280; margin: 5px 0 0 0;'>Add-on Receipt</p>
                </div>
                <h2 style='color: #1f2937;'>Hello {$schoolData['school_name']},</h2>
                <p style='color: #4b5563; line-height: 1.6;'>Thank you for purchasing extra capacity for your ShalaHub subscription.</p>
                
                <div style='background: #f8fafc; padding: 20px; border-radius: 8px; margin: 20px 0; border: 1px solid #e2e8f0;'>
                    <p style='margin: 0 0 10px 0; font-size: 15px;'><b>Invoice Number:</b> {$invoiceNum}</p>
                    <p style='margin: 0 0 10px 0; font-size: 15px;'><b>Extra Students:</b> +{$qty_students}</p>
                    <p style='margin: 0 0 10px 0; font-size: 15px;'><b>Extra Teachers:</b> +{$qty_teachers}</p>
                    <p style='margin: 0; font-size: 15px;'><b>Amount Paid:</b> Rs. " . number_format($total_amount, 2) . "</p>
                </div>
                
                <p style='color: #4b5563;'>Your new limits are now active.</p>
                <hr style='border: none; border-top: 1px solid #e5e7eb; margin: 20px 0;'>
                <p style='color: #9ca3af; font-size: 12px; text-align: center;'>This is an automated message from ShalaHub. Please do not reply to this email.</p>
            </div>";
            
            sendEmail($to, $subject, $emailBody);
        }

        $_SESSION['success'] = "Purchase successful! Added $qty_students students and $qty_teachers teachers to your plan.";
        header("Location: index.php");
        exit;

    } catch (PDOException $e) {
        $conn->rollBack();
        $_SESSION['error'] = "Purchase failed: " . $e->getMessage();
        header("Location: buy_extra.php");
        exit;
    }
} else {
    header("Location: buy_extra.php");
    exit;
}
?>
